<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('ajax_products_admin');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? null;
if (is_string($sid)) {
    $sid = trim($sid);
    if ($sid !== '' && preg_match('/^[a-zA-Z0-9,-]{16,128}$/', $sid)) {
        session_id($sid);
    }
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_catalog_sync.php';
require_once __DIR__ . '/_product_search.php';

/** Les déclencheurs SQL ont mis le produit en file d'indexation : on la traite tout de suite (budget court, jamais bloquant). */
function ap_search_refresh(PDO $pdo): void {
    try { nouru_search_run_jobs($pdo, 3, 0.3); } catch (Throwable $e) { error_log('ap_search_refresh: ' . $e->getMessage()); }
}

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$action = trim((string)($input['action'] ?? 'list'));

function products_admin_column_exists(PDO $pdo, string $table, string $column): bool {
    // Structure lue depuis le cache (_schema_cache.php) : plus de SHOW … à chaque requête.
    require_once __DIR__ . '/_schema_cache.php';
    $__known = nouru_schema_has_column($pdo, (string)$table, (string)$column);
    if ($__known !== null) return $__known;
    try {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $stmt->execute([$column]);
        return (bool)$stmt->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

$custId = (int)($_SESSION['customer']['cust_id'] ?? 0);
if ($custId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Utilisateur non connecte']);
    exit;
}

function resolveSellerProd(PDO $pdo, int $custId, int $requestedSellerId = 0): ?array {
    if ($requestedSellerId > 0) {
        $stmt = $pdo->prepare('SELECT id, nom_boutique FROM tbl_boutiques WHERE id = ? AND id_proprietaire = ? LIMIT 1');
        $stmt->execute([$requestedSellerId, $custId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return ['id' => (int)$row['id'], 'name' => (string)($row['nom_boutique'] ?? '')];
        }
    }
    $stmt = $pdo->prepare('SELECT id, nom_boutique FROM tbl_boutiques WHERE id_proprietaire = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$custId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) return null;
    return ['id' => (int)$row['id'], 'name' => (string)($row['nom_boutique'] ?? '')];
}

switch ($action) {

    case 'list':
        $seller = resolveSellerProd($pdo, $custId, (int)($input['seller_id'] ?? 0));
        if (!$seller) {
            echo json_encode(['success' => false, 'error' => 'Boutique introuvable']);
            exit;
        }
        $currencyExpr = products_admin_column_exists($pdo, 'tbl_product', 'product_currency')
            ? 'p.product_currency'
            : "'CDF'";
        $stmt = $pdo->prepare("
            SELECT p.p_id, p.p_name, p.sku, p.p_old_price, p.p_current_price, p.p_qty,
                   $currencyExpr AS product_currency,
                   p.p_featured_photo, p.p_video, p.p_description, p.p_short_description,
                   p.p_feature, p.p_condition, p.p_return_policy,
                   p.p_is_featured, p.p_is_active, p.p_is_new, p.p_total_view,
                   p.offre_speciale, p.pourcentage_promo, p.date_publication,
                   p.start_date, p.end_date, p.actif,
                   p.ecat_id, p.mcat_id, p.tcat_id,
                   ce.nom AS ecat_name, cm.nom AS mcat_name, ct.nom AS tcat_name
            FROM tbl_product p
            LEFT JOIN categories ce ON ce.id = p.ecat_id
            LEFT JOIN categories cm ON cm.id = p.mcat_id
            LEFT JOIN categories ct ON ct.id = p.tcat_id
            WHERE p.nom_boutique = ?
            ORDER BY p.p_id DESC
        ");
        $stmt->execute([$seller['name']]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($rows as &$r) {
            $r['p_id']             = (int)$r['p_id'];
            $r['p_current_price']  = (float)$r['p_current_price'];
            $r['p_old_price']      = (float)$r['p_old_price'];
            $r['p_qty']            = (int)$r['p_qty'];
            $currency = strtoupper(trim((string)($r['product_currency'] ?? 'CDF')));
            $r['product_currency'] = in_array($currency, ['CDF', 'USD', 'EUR'], true) ? $currency : 'CDF';
            $r['p_is_featured']    = (int)$r['p_is_featured'];
            $r['p_is_active']      = ((int)$r['p_is_active'] === 1 || (int)($r['actif'] ?? 0) === 1) ? 1 : 0;
            $r['p_is_new']         = (int)($r['p_is_new'] ?? 0);
            $r['p_total_view']     = (int)($r['p_total_view'] ?? 0);
            $r['offre_speciale']   = (int)($r['offre_speciale'] ?? 0);
            $r['pourcentage_promo']= (float)($r['pourcentage_promo'] ?? 0);
            $r['actif']            = (int)($r['actif'] ?? 1);
            $r['ecat_id']          = (int)$r['ecat_id'];
            $r['mcat_id']          = (int)$r['mcat_id'];
            $r['tcat_id']          = (int)$r['tcat_id'];
        }
        unset($r);
        echo json_encode(['success' => true, 'products' => $rows, 'boutique' => $seller['name'], 'boutique_id' => $seller['id']]);
        break;

    case 'categories':
        $top = $pdo->query("SELECT tcat_id AS id, tcat_name AS name FROM tbl_top_category ORDER BY tcat_name")->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $mid = $pdo->query("SELECT mcat_id AS id, mcat_name AS name, tcat_id AS parent_id FROM tbl_mid_category ORDER BY mcat_name")->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $end = $pdo->query("SELECT ecat_id AS id, ecat_name AS name, mcat_id AS parent_id FROM tbl_end_category ORDER BY ecat_name")->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($top as &$r) { $r['id'] = (int)$r['id']; }
        foreach ($mid as &$r) { $r['id'] = (int)$r['id']; $r['parent_id'] = (int)$r['parent_id']; }
        foreach ($end as &$r) { $r['id'] = (int)$r['id']; $r['parent_id'] = (int)$r['parent_id']; }
        unset($r);
        echo json_encode(['success' => true, 'top_cats' => $top, 'mid_cats' => $mid, 'end_cats' => $end]);
        break;

    case 'sizes_colors':
        $sizes = $pdo->query("SELECT size_id AS id, size_name AS name FROM tbl_size ORDER BY size_id")->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $colors = $pdo->query("SELECT color_id AS id, color_name AS name FROM tbl_color ORDER BY color_id")->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($sizes as &$r) { $r['id'] = (int)$r['id']; }
        foreach ($colors as &$r) { $r['id'] = (int)$r['id']; }
        unset($r);
        echo json_encode(['success' => true, 'sizes' => $sizes, 'colors' => $colors]);
        break;

    case 'add':
        $seller = resolveSellerProd($pdo, $custId, (int)($input['seller_id'] ?? 0));
        if (!$seller) {
            echo json_encode(['success' => false, 'error' => 'Boutique introuvable']);
            exit;
        }
        $pName         = trim($input['p_name'] ?? '');
        $sku           = trim($input['sku'] ?? '');
        $pOldPrice     = (float)str_replace(',', '.', $input['p_old_price'] ?? 0);
        $pCurrentPrice = (float)str_replace(',', '.', $input['p_current_price'] ?? 0);
        $productCurrency = strtoupper(trim((string)($input['product_currency'] ?? 'CDF')));
        if (!in_array($productCurrency, ['CDF', 'USD', 'EUR'], true)) $productCurrency = 'CDF';
        $pQty          = (int)($input['p_qty'] ?? 0);
        $tcatId        = (int)($input['tcat_id'] ?? 0);
        $mcatId        = (int)($input['mcat_id'] ?? 0);
        $ecatId        = (int)($input['ecat_id'] ?? 0);
        $pDesc         = trim($input['p_description'] ?? '');
        $pShortDesc    = trim($input['p_short_description'] ?? '');
        $pFeature      = trim($input['p_feature'] ?? '');
        $pCondition    = trim($input['p_condition'] ?? '');
        $pReturnPolicy = trim($input['p_return_policy'] ?? '');
        $pIsFeatured   = (int)($input['p_is_featured'] ?? 0);
        $pIsActive     = (int)($input['p_is_active'] ?? 1);
        $photoBase64   = $input['photo_base64'] ?? '';
        $sizes         = array_map('intval', (array)($input['sizes'] ?? []));
        $colors        = array_map('intval', (array)($input['colors'] ?? []));

        if (!$pName) {
            echo json_encode(['success' => false, 'error' => 'Le nom du produit est obligatoire']);
            exit;
        }
        if (!$pCurrentPrice) {
            echo json_encode(['success' => false, 'error' => 'Le prix actuel est obligatoire']);
            exit;
        }
        if (!$pQty) {
            echo json_encode(['success' => false, 'error' => 'La quantite est obligatoire']);
            exit;
        }
        if (!$ecatId) {
            echo json_encode(['success' => false, 'error' => 'La categorie finale est obligatoire']);
            exit;
        }

        // Handle photo upload from base64
        $featuredPhoto = '';
        if ($photoBase64) {
            $imgData = base64_decode(preg_replace('/^data:image\/\w+;base64,/', '', $photoBase64));
            if ($imgData !== false && strlen($imgData) > 100) {
                $photoTemp = 'product-featured-temp-' . uniqid() . '.jpg';
                $uploadDir = __DIR__ . '/boutique/admin_fin/assets/uploads/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                file_put_contents($uploadDir . $photoTemp, $imgData);
                $featuredPhoto = $photoTemp;
            }
        }

        $stmt = $pdo->prepare("
            INSERT INTO tbl_product
                (nom_boutique, p_name, sku, p_old_price, p_current_price, p_qty,
                 product_currency,
                 p_featured_photo, p_description, p_short_description, p_feature,
                 p_condition, p_return_policy, p_total_view, p_is_featured, p_is_active,
                 ecat_id, tcat_id, mcat_id)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,0,?,?,?,?,?)
        ");
        $stmt->execute([
            $seller['name'], $pName, $sku, $pOldPrice, $pCurrentPrice, $pQty, $productCurrency,
            $featuredPhoto, $pDesc, $pShortDesc, $pFeature,
            $pCondition, $pReturnPolicy, $pIsFeatured, $pIsActive,
            $ecatId, $tcatId, $mcatId
        ]);

        $productId = (int)$pdo->lastInsertId();

        // Rename photo with actual product ID
        if ($featuredPhoto && $productId > 0) {
            $uploadDir = __DIR__ . '/boutique/admin_fin/assets/uploads/';
            $newPhotoName = 'product-featured-' . $productId . '.jpg';
            if (file_exists($uploadDir . $featuredPhoto)) {
                rename($uploadDir . $featuredPhoto, $uploadDir . $newPhotoName);
            }
            $pdo->prepare("UPDATE tbl_product SET p_featured_photo = ? WHERE p_id = ?")->execute([$newPhotoName, $productId]);
        }

        // Insert sizes
        foreach ($sizes as $sizeId) {
            if ($sizeId > 0) {
                $pdo->prepare("INSERT IGNORE INTO tbl_product_size (size_id, p_id) VALUES (?,?)")->execute([$sizeId, $productId]);
            }
        }

        // Insert colors
        foreach ($colors as $colorId) {
            if ($colorId > 0) {
                $pdo->prepare("INSERT IGNORE INTO tbl_product_color (color_id, p_id) VALUES (?,?)")->execute([$colorId, $productId]);
            }
        }

        echo json_encode(['success' => true, 'product_id' => $productId]);
        break;

    case 'get':
        $seller = resolveSellerProd($pdo, $custId, (int)($input['seller_id'] ?? 0));
        if (!$seller) {
            echo json_encode(['success' => false, 'error' => 'Boutique introuvable']);
            exit;
        }
        $productId = (int)($input['product_id'] ?? 0);
        $st = $pdo->prepare('SELECT * FROM tbl_product WHERE p_id = ? AND nom_boutique = ? LIMIT 1');
        $st->execute([$productId, $seller['name']]);
        $p = $st->fetch(PDO::FETCH_ASSOC);
        if (!$p) {
            echo json_encode(['success' => false, 'error' => 'Produit introuvable ou non autorise']);
            exit;
        }
        // Médias/variantes : p_media_json, repli sur l'ancien JSON stocké dans p_condition.
        $cond = json_decode((string)($p['p_media_json'] ?? ''), true);
        if (!is_array($cond)) $cond = json_decode((string)($p['p_condition'] ?? ''), true);
        if (!is_array($cond)) $cond = [];
        // Chemin de la catégorie finale (mcat_id = feuille)
        $leaf = (int)($p['mcat_id'] ?? 0);
        $path = [];
        $guard = 0;
        $cid = $leaf;
        while ($cid > 0 && $guard++ < 8) {
            $q = $pdo->prepare('SELECT id, parent_id, nom FROM categories WHERE id = ? LIMIT 1');
            $q->execute([$cid]);
            $c = $q->fetch(PDO::FETCH_ASSOC);
            if (!$c) break;
            array_unshift($path, ['id' => (int)$c['id'], 'nom' => (string)$c['nom']]);
            $cid = (int)($c['parent_id'] ?? 0);
        }
        $aff = null;
        try {
            $a = $pdo->prepare('SELECT * FROM nouru_affiliate_product_rates WHERE boutique_id = ? AND product_id = ? LIMIT 1');
            $a->execute([$seller['id'], $productId]);
            $aff = $a->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) { $aff = null; }
        $hasActif = array_key_exists('actif', $p);
        $currency = strtoupper(trim((string)($p['product_currency'] ?? $cond['currency'] ?? 'CDF')));
        echo json_encode([
            'success' => true,
            'product' => [
                'id' => (int)$p['p_id'],
                'name' => (string)$p['p_name'],
                'sku' => (string)($p['sku'] ?? ''),
                'price' => (float)$p['p_current_price'],
                'old_price' => (float)$p['p_old_price'],
                'currency' => in_array($currency, ['CDF', 'USD', 'EUR'], true) ? $currency : 'CDF',
                'qty' => (int)$p['p_qty'],
                'description' => (string)($p['p_description'] ?? ''),
                'features' => (string)($p['p_feature'] ?? ''),
                'return_policy' => (string)($p['p_return_policy'] ?? ''),
                'image' => (string)($p['p_featured_photo'] ?? ''),
                'video' => (string)($p['p_video'] ?? ''),
                'thumb' => (string)($cond['thumb'] ?? ''),
                'gallery' => array_values(array_filter(array_map('strval', (array)($cond['gallery'] ?? [])))),
                'sizes' => array_values(array_filter(array_map('strval', (array)($cond['sizes'] ?? [])))),
                'colors' => array_values(array_filter(array_map('strval', (array)($cond['colors'] ?? [])))),
                'color_photos' => (static function () use ($pdo, $p) { require_once __DIR__ . '/_color_photos.php'; return ncp_load($pdo, (int)$p['p_id']); })(),
                'online' => ((int)($p['p_is_active'] ?? 0) === 1 || ($hasActif && (int)$p['actif'] === 1)),
                'offer' => [
                    'active' => (int)($p['offre_speciale'] ?? 0) === 1,
                    'pct' => (float)($p['pourcentage_promo'] ?? 0),
                    'start' => (string)($p['start_date'] ?? ''),
                    'end' => (string)($p['end_date'] ?? ''),
                ],
                'wholesale' => [
                    'active' => (int)($p['offre_gros'] ?? 0) === 1,
                    'min_qty' => (int)($p['quantite_min_gros'] ?? 0),
                    'price' => (float)($p['prix_gros'] ?? 0),
                    'discount' => (int)($p['pourcentage_gros'] ?? 0),
                ],
                'affiliate' => $aff ? [
                    'active' => (int)($aff['active'] ?? 0) === 1,
                    'type' => (string)($aff['commission_type'] ?? 'percent'),
                    'standard' => (float)($aff['standard_commission'] ?? 0),
                    'ambassador' => (float)($aff['ambassador_commission'] ?? 0),
                    'coupons' => (int)($aff['allow_affiliate_coupons'] ?? 1) === 1,
                    'ambassador_coupons' => (int)($aff['allow_ambassador_coupons'] ?? 1) === 1,
                ] : null,
                'category' => ['id' => $leaf, 'path' => $path],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        break;

    case 'delete':
        $seller = resolveSellerProd($pdo, $custId, (int)($input['seller_id'] ?? 0));
        if (!$seller) {
            echo json_encode(['success' => false, 'error' => 'Boutique introuvable']);
            exit;
        }
        $productId = (int)($input['product_id'] ?? 0);
        if (!$productId) {
            echo json_encode(['success' => false, 'error' => 'ID produit manquant']);
            exit;
        }
        // Verify ownership
        $stmt = $pdo->prepare("SELECT p_id FROM tbl_product WHERE p_id = ? AND nom_boutique = ?");
        $stmt->execute([$productId, $seller['name']]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Produit introuvable ou non autorise']);
            exit;
        }
        $pdo->prepare("DELETE FROM tbl_product_size WHERE p_id = ?")->execute([$productId]);
        $pdo->prepare("DELETE FROM tbl_product_color WHERE p_id = ?")->execute([$productId]);
        $pdo->prepare("DELETE FROM tbl_product_photo WHERE p_id = ?")->execute([$productId]);
        $pdo->prepare("DELETE FROM tbl_product WHERE p_id = ? AND nom_boutique = ?")->execute([$productId, $seller['name']]);
        catalog_log_change($pdo, $productId, (int)$seller['id'], false);
        ap_search_refresh($pdo);
        echo json_encode(['success' => true]);
        break;

    case 'toggle_featured':
        $seller = resolveSellerProd($pdo, $custId, (int)($input['seller_id'] ?? 0));
        if (!$seller) {
            echo json_encode(['success' => false, 'error' => 'Boutique introuvable']);
            exit;
        }
        $productId = (int)($input['product_id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE tbl_product SET p_is_featured = 1 - p_is_featured WHERE p_id = ? AND nom_boutique = ?");
        $stmt->execute([$productId, $seller['name']]);
        echo json_encode(['success' => $stmt->rowCount() > 0]);
        break;

    case 'toggle_active':
        $seller = resolveSellerProd($pdo, $custId, (int)($input['seller_id'] ?? 0));
        if (!$seller) {
            echo json_encode(['success' => false, 'error' => 'Boutique introuvable']);
            exit;
        }
        $productId = (int)($input['product_id'] ?? 0);
        $hasActif = products_admin_column_exists($pdo, 'tbl_product', 'actif');
        $cur = $pdo->prepare('SELECT p_is_active' . ($hasActif ? ', actif' : ', 0 AS actif') . ' FROM tbl_product WHERE p_id = ? AND nom_boutique = ? LIMIT 1');
        $cur->execute([$productId, $seller['name']]);
        $row = $cur->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            echo json_encode(['success' => false, 'error' => 'Produit introuvable ou non autorise']);
            exit;
        }
        $online = ((int)$row['p_is_active'] === 1 || (int)$row['actif'] === 1);
        if (array_key_exists('active', $input)) $next = !empty($input['active']) ? 1 : 0;
        else $next = $online ? 0 : 1;
        $stmt = $pdo->prepare('UPDATE tbl_product SET p_is_active = ?' . ($hasActif ? ', actif = ?' : '') . ' WHERE p_id = ? AND nom_boutique = ?');
        $stmt->execute($hasActif ? [$next, $next, $productId, $seller['name']] : [$next, $productId, $seller['name']]);
        catalog_log_change($pdo, $productId, (int)$seller['id'], $next === 1);
        ap_search_refresh($pdo);
        echo json_encode(['success' => true, 'active' => $next === 1]);
        break;

    case 'update':
        $seller = resolveSellerProd($pdo, $custId, (int)($input['seller_id'] ?? 0));
        if (!$seller) {
            echo json_encode(['success' => false, 'error' => 'Boutique introuvable']);
            exit;
        }
        $productId = (int)($input['product_id'] ?? 0);
        if ($productId <= 0) {
            echo json_encode(['success' => false, 'error' => 'ID produit manquant']);
            exit;
        }
        $check = $pdo->prepare("SELECT p_id FROM tbl_product WHERE p_id = ? AND nom_boutique = ?");
        $check->execute([$productId, $seller['name']]);
        if (!$check->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Produit introuvable ou non autorise']);
            exit;
        }

        $sets = [];
        $params = [];
        $allowed = [
            'p_name'              => 'string',
            'p_old_price'         => 'price',
            'p_current_price'     => 'price',
            'product_currency'   => 'currency',
            'p_qty'               => 'int',
            'p_description'       => 'string',
            'p_short_description' => 'string',
            'p_feature'           => 'string',
            'p_return_policy'     => 'string',
            'p_featured_photo'    => 'string',
            'p_video'             => 'string',
            'p_is_featured'       => 'int',
            'p_is_active'         => 'int',
            'offre_speciale'      => 'int',
        ];
        foreach ($allowed as $field => $type) {
            if (!array_key_exists($field, $input)) continue;
            $val = $input[$field];
            if ($type === 'int') $val = (int)$val;
            elseif ($type === 'price') $val = (float)str_replace(',', '.', (string)$val);
            elseif ($type === 'currency') {
                $val = strtoupper(trim((string)$val));
                if (!in_array($val, ['CDF', 'USD', 'EUR'], true)) $val = 'CDF';
            }
            else $val = trim((string)$val);
            $sets[] = "$field = ?";
            $params[] = $val;
        }
        if (!$sets) {
            echo json_encode(['success' => false, 'error' => 'Aucun champ a mettre a jour']);
            exit;
        }
        if (array_key_exists('p_is_active', $input) && products_admin_column_exists($pdo, 'tbl_product', 'actif')) {
            $sets[] = 'actif = ?';
            $params[] = (int)$input['p_is_active'];
        }
        // recompute pourcentage_promo if both prices provided
        if (isset($input['p_old_price']) && isset($input['p_current_price'])) {
            $old = (float)str_replace(',', '.', (string)$input['p_old_price']);
            $cur = (float)str_replace(',', '.', (string)$input['p_current_price']);
            $promo = ($old > 0 && $cur < $old) ? round((($old - $cur) / $old) * 100, 2) : 0;
            $sets[] = 'pourcentage_promo = ?';
            $params[] = $promo;
        }
        $params[] = $productId;
        $params[] = $seller['name'];
        $sql = 'UPDATE tbl_product SET ' . implode(', ', $sets) . ' WHERE p_id = ? AND nom_boutique = ?';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        if (array_key_exists('p_is_active', $input)) catalog_log_change($pdo, $productId, (int)$seller['id'], (int)$input['p_is_active'] === 1);
        ap_search_refresh($pdo);
        echo json_encode(['success' => true, 'updated' => $stmt->rowCount()]);
        break;

    default:
        echo json_encode(['success' => false, 'error' => 'Action inconnue: ' . $action]);
        break;
}
