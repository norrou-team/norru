<?php
// create_coupon.php
// Simple coupon creation form for boutique owners/admins
session_start();
$dbhost = 'localhost';
$dbname = 'kimrah';
$dbuser = 'root';
$dbpass = '';
try { $pdo = new PDO("mysql:host={$dbhost};dbname={$dbname}", $dbuser, $dbpass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]); }
catch (Exception $e) { http_response_code(500); echo json_encode(['error'=>'DB error']); exit; }

// CSRF helper
include __DIR__ . '/inc/CSRF_Protect.php';
$csrf = new CSRF_Protect();
$nom_boutique= ($_GET['boutique']) ? trim($_GET['boutique']) : '';
// Verify boutique id
$boutiqueId = intval($_GET['id'] ?? 0);
if ($boutiqueId <= 0) { http_response_code(400); echo json_encode(['error'=>'Boutique invalide']); exit; }

// CSRF
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
    http_response_code(400); echo json_encode(['error'=>'Token CSRF invalide']); exit;
}

// Read inputs (sanitized)
$type = $_POST['type'] ?? 'code';
$code = trim($_POST['code'] ?? '');
$discount_type = $_POST['discount_type'] ?? 'percentage';
$discount_value = isset($_POST['discount_value']) ? floatval($_POST['discount_value']) : 0;
$max_discount = isset($_POST['max_discount']) && $_POST['max_discount'] !== '' ? floatval($_POST['max_discount']) : null;
$min_order_amount = isset($_POST['min_order_amount']) ? floatval($_POST['min_order_amount']) : 0;
$start_date = !empty($_POST['start_date']) ? date('Y-m-d H:i:s', strtotime($_POST['start_date'])) : null;
$end_date = !empty($_POST['end_date']) ? date('Y-m-d H:i:s', strtotime($_POST['end_date'])) : null;
$is_automatic = isset($_POST['is_automatic']) && $_POST['is_automatic'] == '1' ? 1 : 0;
$usage_limit = isset($_POST['usage_limit']) && $_POST['usage_limit'] !== '' ? intval($_POST['usage_limit']) : null;
$per_user_limit = isset($_POST['per_user_limit']) ? max(1,intval($_POST['per_user_limit'])) : 1;
$target_group = in_array($_POST['target_group'] ?? 'all', ['all','followers','new_customers','birthday']) ? $_POST['target_group'] : 'all';
$apply_on = $_POST['apply_on'] ?? 'all';
$product_ids = isset($_POST['product_ids']) && is_array($_POST['product_ids']) ? array_map('intval', $_POST['product_ids']) : [];
$category_id = isset($_POST['category_id']) ? intval($_POST['category_id']) : 0; // optional
$description = trim($_POST['description'] ?? '');

$alerts = [];
$errors = [];

// Mandatory fields
if ($type === 'code' && $code === '') $errors[] = "Le code est requis pour un coupon de type 'code'.";
if (!in_array($discount_type, ['percentage','fixed'])) $errors[] = "Type de réduction invalide.";
if ($discount_value <= 0) $errors[] = "Valeur de réduction invalide.";
if ($apply_on === 'products' && count($product_ids) === 0) $errors[] = "Sélectionne au moins un produit si le coupon s'applique sur des produits précis.";

// Date validations: end_date must be strictly greater than start_date and max duration 90 days
if ($start_date && $end_date) {
    $startTs = strtotime($start_date);
    $endTs = strtotime($end_date);
    if ($endTs <= $startTs) {
        $errors[] = "La date de fin doit être supérieure à la date de début.";
    } else {
        $maxDurationSeconds = 90 * 24 * 60 * 60; // 90 days
        if (($endTs - $startTs) > $maxDurationSeconds) {
            $errors[] = "La durée maximale d'un coupon est de 90 jours.";
        }
    }
}

// Platform rules: max 80% discount overall
if ($discount_type === 'percentage' && $discount_value > 80) {
    $errors[] = "La valeur de réduction ne peut dépasser 80% (règle plateforme).";
}

// Ensure coupon code uniqueness per boutique (if type code)
if ($type === 'code' && $code !== ''){
    $u = $pdo->prepare('SELECT COUNT(*) FROM tbl_coupons WHERE boutique_id = ? AND code = ?');
    $u->execute([$boutiqueId, $code]);
    if ($u->fetchColumn() > 0) $errors[] = "Un coupon avec ce code existe déjà pour cette boutique.";
}

// Optional monthly creation limit per boutique (configurable)
$monthly_limit = 20; // default max coupons per boutique per month
$monthStart = date('Y-m-01 00:00:00');
$monthCountStmt = $pdo->prepare('SELECT COUNT(*) FROM tbl_coupons WHERE boutique_id = ? AND created_at >= ?');
$monthCountStmt->execute([$boutiqueId, $monthStart]);
if ($monthCountStmt->fetchColumn() >= $monthly_limit) {
    $errors[] = "Limite mensuelle de création de coupons atteinte (max {$monthly_limit}).";
}

// If apply_on products, enforce product-level rules (no promo, check price cap)
if ($apply_on === 'products' && count($product_ids) > 0) {
    $checkProduct = $pdo->prepare('SELECT p_id, p_name, p_current_price, p_old_price FROM tbl_product WHERE p_id = ? AND nom_boutique = ? LIMIT 1');
    foreach ($product_ids as $pid) {
        $checkProduct->execute([$pid, $nom_boutique]);
        $prod = $checkProduct->fetch(PDO::FETCH_ASSOC);
        if (!$prod) { $errors[] = "Produit #{$pid} introuvable ou n'appartient pas à la boutique."; continue; }
        $price = floatval($prod['p_current_price'] ?? 0);
        $old = floatval($prod['p_old_price'] ?? 0);
        // If product is on promotion (price < old price) block coupon
        if ($old > 0 && $price < $old) {
            $errors[] = "Le produit '{$prod['p_name']}' est déjà en promotion — coupon non autorisé sur ce produit.";
        }
        // For fixed discounts, ensure not >80% of product price
        if ($discount_type === 'fixed' && $price > 0 && $discount_value > ($price * 0.8)) {
            $errors[] = "La réduction fixe ({$discount_value}) dépasse 80% du prix du produit '{$prod['p_name']}'.";
        }
    }
}

// If apply_on is category, attempt to validate category products (best-effort)
if ($apply_on === 'category' && $category_id > 0) {
    $catStmt = $pdo->prepare('SELECT p_id, p_name, p_current_price, p_old_price FROM tbl_product WHERE category_id = ? AND nom_boutique = ?');
    try {
        $catStmt->execute([$category_id, $nom_boutique]);
        $rows = $catStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $prod) {
            $price = floatval($prod['p_current_price'] ?? 0);
            $old = floatval($prod['p_old_price'] ?? 0);
            if ($old > 0 && $price < $old) {
                $errors[] = "La catégorie contient le produit '{$prod['p_name']}' en promotion — coupon non autorisé sur les produits en promotion."; break;
            }
            if ($discount_type === 'fixed' && $price > 0 && $discount_value > ($price * 0.8)) {
                $errors[] = "La réduction fixe dépasse 80% sur certains produits de la catégorie."; break;
            }
        }
    } catch (Exception $e) {
        // If category schema not present, skip but warn
        $alerts[] = ['type'=>'warning','message'=>'Impossible de valider entièrement la catégorie (contrôle partiel).'];
    }
}

// If apply_on is all (boutique), perform a light check: ensure discount not absurd relative to shop prices when fixed
if ($apply_on === 'all' && $discount_type === 'fixed') {
    try {
        $minPriceStmt = $pdo->prepare('SELECT MIN(p_current_price) FROM tbl_product WHERE nom_boutique = ? AND p_current_price > 0 AND actif = 1');
        $minPriceStmt->execute([$nom_boutique]);
        $minPrice = floatval($minPriceStmt->fetchColumn() ?: 0);
        if ($minPrice > 0 && $discount_value > ($minPrice * 0.8)) {
            $errors[] = "La réduction fixe dépasse 80% du produit le moins cher de la boutique ({$minPrice}).";
        }
    } catch (Exception $e) { /* ignore */ }
}

// Ensure coupons are unique by name/code for the same boutique even for automatic ones (generate a unique code otherwise)
if ($type === 'automatic' && empty($code)) {
    // generate internal code prefixed by AUTO-<boutique>-timestamp
    $code = 'AUTO-'.preg_replace('/[^A-Z0-9]/','',strtoupper(substr($nom_boutique,0,10))).'-'.time();
}

// If any validation errors, return structured alerts
if (!empty($errors)){
    http_response_code(400);
    $out = ['success'=>false,'alerts'=>array_map(function($m){return ['type'=>'error','message'=>$m];}, $errors)];
    if (!empty($alerts)) $out['alerts'] = array_merge($out['alerts'],$alerts);
    echo json_encode($out);
    exit;
}

// Ensure coupon usage table exists (create if missing)
try{
    $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_coupon_usage (
        id INT AUTO_INCREMENT PRIMARY KEY,
        coupon_id INT NOT NULL,
        user_id INT DEFAULT NULL,
        order_id INT DEFAULT NULL,
        ip_address VARCHAR(45) DEFAULT NULL,
        note VARCHAR(255) DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX (coupon_id), INDEX (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Exception $e){ /* non-fatal */ }

// Insert coupon with transactional safety
try {
    $pdo->beginTransaction();

    // determine global flag: if applying on whole boutique, mark as global
    $is_global = ($apply_on === 'all') ? 1 : 0;

    $sql = "INSERT INTO tbl_coupons
        (boutique_id, code, discount_type, discount_value, min_order_amount, max_discount, start_date, end_date, is_automatic, is_global, usage_limit, per_user_limit, target_group, status, created_at, description)
        VALUES (:boutique_id, :code, :discount_type, :discount_value, :min_order_amount, :max_discount, :start_date, :end_date, :is_automatic, :is_global, :usage_limit, :per_user_limit, :target_group, 1, NOW(), :description)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':boutique_id' => $boutiqueId,
        ':code' => $code ?: null,
        ':discount_type' => $discount_type,
        ':discount_value' => $discount_value,
        ':min_order_amount' => $min_order_amount,
        ':max_discount' => $max_discount,
        ':start_date' => $start_date,
        ':end_date' => $end_date,
        ':is_automatic' => $is_automatic,
        ':is_global' => $is_global,
        ':usage_limit' => $usage_limit,
        ':per_user_limit' => $per_user_limit,
        ':target_group' => $target_group,
        ':description' => $description
    ]);
    $couponId = (int)$pdo->lastInsertId();

    // If apply on products, insert ties & verify ownership
    if ($apply_on === 'products' && count($product_ids) > 0) {
        $stmtProd = $pdo->prepare("INSERT INTO tbl_coupon_products (coupon_id, product_id) VALUES (:coupon_id, :product_id)");
        $check = $pdo->prepare("SELECT COUNT(*) FROM tbl_product WHERE p_id = :pid AND nom_boutique = :b");
        foreach ($product_ids as $pid) {
            $check->execute([':pid'=>$pid, ':b'=>$nom_boutique]);
            if ($check->fetchColumn() == 0) continue; // ignore products not belonging to boutique
            $stmtProd->execute([':coupon_id'=>$couponId, ':product_id'=>$pid]);
        }
    }

    $pdo->commit();

    $alerts[] = ['type'=>'success','message'=>"Coupon créé avec succès (ID: {$couponId})."];
    $alerts[] = ['type'=>'info','message'=>"Code du coupon: {$code}."];
    echo json_encode(['success'=>true,'coupon_id'=>$couponId,'alerts'=>$alerts]);
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success'=>false,'alerts'=>[['type'=>'error','message'=>'Erreur lors de la création: '.$e->getMessage()]]]);
    exit;
}
