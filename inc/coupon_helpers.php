<?php
// Helper functions for coupon validation and usage
function validate_coupon_input(PDO $pdo, array $input, array $opts = []){
    $errors = [];
    $alerts = [];

    $type = $input['type'] ?? 'code';
    $code = trim($input['code'] ?? '');
    $discount_type = $input['discount_type'] ?? 'percentage';
    $discount_value = isset($input['discount_value']) ? floatval($input['discount_value']) : 0;
    $apply_on = $input['apply_on'] ?? 'all';
    $product_ids = isset($input['product_ids']) && is_array($input['product_ids']) ? array_map('intval', $input['product_ids']) : [];
    $category_id = isset($input['category_id']) ? intval($input['category_id']) : 0;
    $nom_boutique = trim($input['nom_boutique'] ?? '');
    $boutiqueId = intval($input['boutique_id'] ?? 0);
    $start_date = !empty($input['start_date']) ? strtotime($input['start_date']) : null;
    $end_date = !empty($input['end_date']) ? strtotime($input['end_date']) : null;

    if ($type === 'code' && $code === '') $errors[] = "Le code est requis pour un coupon de type 'code'.";
    if (!in_array($discount_type, ['percentage','fixed'])) $errors[] = "Type de réduction invalide.";
    if ($discount_value <= 0) $errors[] = "Valeur de réduction invalide.";
    if ($apply_on === 'products' && count($product_ids) === 0) $errors[] = "Sélectionne au moins un produit si le coupon s'applique sur des produits précis.";

    // Date rules
    if ($start_date && $end_date) {
        if ($end_date <= $start_date) $errors[] = "La date de fin doit être supérieure à la date de début.";
        if (($end_date - $start_date) > 90*24*60*60) $errors[] = "La durée maximale d'un coupon est de 90 jours.";
    }

    // Platform rules
    if ($discount_type === 'percentage' && $discount_value > 80) $errors[] = "La valeur de réduction ne peut dépasser 80% (règle plateforme).";

    // uniqueness check if required
    if (($opts['check_unique'] ?? true) && $type === 'code' && $code !== '' && $boutiqueId) {
        $u = $pdo->prepare('SELECT COUNT(*) FROM tbl_coupons WHERE boutique_id = ? AND code = ?');
        $u->execute([$boutiqueId, $code]);
        if ($u->fetchColumn() > 0) $errors[] = "Un coupon avec ce code existe déjà pour cette boutique.";
    }

    // product-level checks (best-effort)
    if ($apply_on === 'products' && count($product_ids) > 0 && $nom_boutique !== ''){
        $check = $pdo->prepare('SELECT p_id, p_name, p_current_price, p_old_price FROM tbl_product WHERE p_id = ? AND nom_boutique = ? LIMIT 1');
        foreach ($product_ids as $pid){
            $check->execute([$pid, $nom_boutique]);
            $p = $check->fetch(PDO::FETCH_ASSOC);
            if (!$p) { $errors[] = "Produit #{$pid} introuvable ou n'appartient pas à la boutique."; continue; }
            $cur = floatval($p['p_current_price'] ?? 0);
            $old = floatval($p['p_old_price'] ?? 0);
            if ($old > 0 && $cur < $old) $errors[] = "Le produit '{$p['p_name']}' est déjà en promotion — coupon non autorisé.";
            if ($discount_type === 'fixed' && $cur > 0 && $discount_value > ($cur * 0.8)) $errors[] = "La réduction fixe dépasse 80% du produit '{$p['p_name']}'.";
        }
    }

    return ['errors'=>$errors,'alerts'=>$alerts];
}

function ensure_coupon_usage_table(PDO $pdo){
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
}

function coupon_is_used(PDO $pdo, int $couponId){
    $s = $pdo->prepare('SELECT COUNT(*) FROM tbl_coupon_usage WHERE coupon_id = ?');
    $s->execute([$couponId]);
    return ($s->fetchColumn() > 0);
}

function record_coupon_usage(PDO $pdo, int $couponId, ?int $userId, ?int $orderId, ?string $ip=null, ?string $note=null){
    $s = $pdo->prepare('INSERT INTO tbl_coupon_usage (coupon_id, user_id, order_id, ip_address, note) VALUES (?, ?, ?, ?, ?)');
    $s->execute([$couponId, $userId, $orderId, $ip, $note]);
}

function add_unique_coupon_index(PDO $pdo){
    // Try to add unique index if not exists
    try{
        // check if index exists
        $stmt = $pdo->query("SHOW INDEX FROM tbl_coupons WHERE Key_name = 'uq_coupon_code_boutique'");
        $exists = $stmt->fetch();
        if (!$exists){
            $pdo->exec("ALTER TABLE tbl_coupons ADD UNIQUE INDEX uq_coupon_code_boutique (boutique_id, code(191))");
        }
    } catch (Exception $e){ /* ignore */ }
}
