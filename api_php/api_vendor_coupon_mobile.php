<?php
/**
 * Mobile vendor coupon API.
 * Mirrors boutique/admin_fin/coupon_form.php + create_coupon.php for Expo.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_vendor_coupon_mobile');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function vcm_resolve_session_id(): ?string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
    if (!is_string($sid) || trim($sid) === '') $sid = $_GET['session_id'] ?? $_POST['session_id'] ?? null;
    if (!is_string($sid)) return null;
    $sid = trim($sid);
    return $sid === '' ? null : $sid;
}

$sid = vcm_resolve_session_id();
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid)) session_id($sid);
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

function vcm_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function vcm_input(): array {
    $raw = file_get_contents('php://input');
    $json = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : [];
    if (!is_array($json)) $json = [];
    return array_merge($_POST ?: [], $json);
}

function vcm_user_id(): int {
    $c = $_SESSION['customer'] ?? null;
    return is_array($c) ? (int)($c['cust_id'] ?? $c['id'] ?? $c['customer_id'] ?? 0) : 0;
}

function vcm_user_type(): string {
    $c = $_SESSION['customer'] ?? null;
    return is_array($c) ? strtolower((string)($c['type_user'] ?? '')) : '';
}

function vcm_table_exists(PDO $pdo, string $table): bool {
    // Structure lue depuis le cache (_schema_cache.php) : plus de SHOW … à chaque requête.
    require_once __DIR__ . '/_schema_cache.php';
    $__known = nouru_schema_has_table($pdo, (string)$table);
    if ($__known !== null) return $__known;
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];
    try {
        $st = $pdo->prepare('SHOW TABLES LIKE ?');
        $st->execute([$table]);
        return $cache[$table] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$table] = false;
    }
}

function vcm_column_exists(PDO $pdo, string $table, string $column): bool {
    // Structure lue depuis le cache (_schema_cache.php) : plus de SHOW … à chaque requête.
    require_once __DIR__ . '/_schema_cache.php';
    $__known = nouru_schema_has_column($pdo, (string)$table, (string)$column);
    if ($__known !== null) return $__known;
    global $vcmColumnExistsCache;
    if (!isset($vcmColumnExistsCache) || !is_array($vcmColumnExistsCache)) $vcmColumnExistsCache = [];
    $key = $table . '.' . $column;
    if (isset($vcmColumnExistsCache[$key])) return $vcmColumnExistsCache[$key];
    try {
        $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $st->execute([$column]);
        return $vcmColumnExistsCache[$key] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $vcmColumnExistsCache[$key] = false;
    }
}

function vcm_column_type(PDO $pdo, string $table, string $column): string {
    static $cache = [];
    $key = $table . '.' . $column;
    if (isset($cache[$key])) return $cache[$key];
    try {
        $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $st->execute([$column]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $cache[$key] = (string)($row['Type'] ?? '');
    } catch (Throwable $e) {
        return $cache[$key] = '';
    }
}

function vcm_coupon_schema_ready(PDO $pdo): bool {
    if (!vcm_table_exists($pdo, 'tbl_coupons') || !vcm_table_exists($pdo, 'tbl_coupon_products')) return false;
    foreach (['target_group', 'discount_type', 'min_order_amount', 'start_date', 'end_date', 'is_automatic', 'status', 'per_user_limit', 'usage_limit'] as $column) {
        if (!vcm_column_exists($pdo, 'tbl_coupons', $column)) return false;
    }
    return true;
}

function vcm_require_coupon_schema(PDO $pdo): void {
    if (vcm_coupon_schema_ready($pdo)) return;
    vcm_json([
        'success' => false,
        'error' => 'Migration coupons requise.',
        'migration' => 'php scripts/migrate-runtime-schema-remediation.php',
    ], 503);
}

function vcm_money($value): float {
    return round((float)str_replace(',', '.', (string)($value ?? 0)), 2);
}

function vcm_bool($value): int {
    if (is_bool($value)) return $value ? 1 : 0;
    return in_array(strtolower(trim((string)$value)), ['1', 'true', 'yes', 'on', 'active'], true) ? 1 : 0;
}

function vcm_date_or_null($value): ?string {
    $raw = trim((string)($value ?? ''));
    if ($raw === '') return null;
    if (preg_match('/^(\d{1,2})-(\d{1,2})-(\d{4})(?:\s+(\d{1,2}):(\d{2}))?$/', $raw, $m)) {
        $hour = isset($m[4]) ? (int)$m[4] : 0;
        $minute = isset($m[5]) ? (int)$m[5] : 0;
        if (checkdate((int)$m[2], (int)$m[1], (int)$m[3])) {
            return sprintf('%04d-%02d-%02d %02d:%02d:00', (int)$m[3], (int)$m[2], (int)$m[1], $hour, $minute);
        }
    }
    $ts = strtotime($raw);
    return $ts ? date('Y-m-d H:i:s', $ts) : null;
}

function vcm_array_ints($value): array {
    if (!is_array($value)) return [];
    $out = [];
    foreach ($value as $v) {
        $id = (int)$v;
        if ($id > 0) $out[$id] = $id;
    }
    return array_values($out);
}

function vcm_insert_row(PDO $pdo, string $table, array $values): int {
    $filtered = [];
    foreach ($values as $column => $value) {
        if (vcm_column_exists($pdo, $table, (string)$column)) $filtered[$column] = $value;
    }
    if (!$filtered) throw new RuntimeException('no_columns_for_insert');
    $cols = array_keys($filtered);
    $placeholders = array_map(static fn($c) => ':' . $c, $cols);
    $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (' . implode(',', $placeholders) . ')';
    $st = $pdo->prepare($sql);
    foreach ($filtered as $column => $value) $st->bindValue(':' . $column, $value);
    $st->execute();
    return (int)$pdo->lastInsertId();
}

function vcm_update_row(PDO $pdo, string $table, array $values, string $where, array $whereParams): void {
    $filtered = [];
    foreach ($values as $column => $value) {
        if (vcm_column_exists($pdo, $table, (string)$column)) $filtered[$column] = $value;
    }
    if (!$filtered) return;
    $sets = array_map(static fn($c) => '`' . $c . '` = :' . $c, array_keys($filtered));
    $sql = 'UPDATE `' . $table . '` SET ' . implode(', ', $sets) . ' WHERE ' . $where;
    $st = $pdo->prepare($sql);
    foreach ($filtered as $column => $value) $st->bindValue(':' . $column, $value);
    foreach ($whereParams as $key => $value) $st->bindValue(':' . ltrim((string)$key, ':'), $value);
    $st->execute();
}

function vcm_resolve_boutique(PDO $pdo, int $requestedId, int $uid): array {
    if ($uid <= 0) vcm_json(['success' => false, 'error' => 'unauthorized'], 401);
    if ($requestedId > 0) {
        $st = $pdo->prepare('SELECT id, nom_boutique, id_proprietaire, actif FROM tbl_boutiques WHERE id = ? LIMIT 1');
        $st->execute([$requestedId]);
    } else {
        $st = $pdo->prepare('SELECT id, nom_boutique, id_proprietaire, actif FROM tbl_boutiques WHERE id_proprietaire = ? ORDER BY actif DESC, id DESC LIMIT 1');
        $st->execute([$uid]);
    }
    $b = $st->fetch(PDO::FETCH_ASSOC);
    if (!$b) vcm_json(['success' => false, 'error' => 'no_boutique'], 404);
    $isOwner = (int)($b['id_proprietaire'] ?? 0) === $uid;
    $isAdmin = in_array(vcm_user_type(), ['admin', 'administrateur'], true);
    if (!$isOwner && !$isAdmin) vcm_json(['success' => false, 'error' => 'forbidden'], 403);
    return [
        'id' => (int)$b['id'],
        'name' => (string)($b['nom_boutique'] ?? ''),
        'active' => (int)($b['actif'] ?? 0),
        'owner_id' => (int)($b['id_proprietaire'] ?? 0),
    ];
}

function vcm_products(PDO $pdo, array $boutique): array {
    if (!vcm_table_exists($pdo, 'tbl_product')) return [];
    $shop = (string)$boutique['name'];
    $hasActif = vcm_column_exists($pdo, 'tbl_product', 'actif');
    $hasPublicActive = vcm_column_exists($pdo, 'tbl_product', 'p_is_active');
    $priceExpr = vcm_column_exists($pdo, 'tbl_product', 'p_current_price') ? '`p_current_price`' : '0';
    $oldExpr = vcm_column_exists($pdo, 'tbl_product', 'p_old_price') ? '`p_old_price`' : '0';
    $activeWhere = $hasActif && $hasPublicActive
        ? ' AND (`actif` = 1 OR `p_is_active` = 1)'
        : ($hasActif ? ' AND `actif` = 1' : ($hasPublicActive ? ' AND `p_is_active` = 1' : ''));
    $curExpr = vcm_column_exists($pdo, 'tbl_product', 'product_currency') ? '`product_currency`' : "'CDF'";
    $photoExpr = vcm_column_exists($pdo, 'tbl_product', 'p_featured_photo') ? '`p_featured_photo`' : "''";
    $sql = "SELECT p_id, p_name, $priceExpr AS current_price, $oldExpr AS old_price, $curExpr AS currency, $photoExpr AS photo FROM tbl_product WHERE nom_boutique = ? $activeWhere ORDER BY p_name ASC LIMIT 500";
    require_once __DIR__ . '/_media_url.php';
    $script = (string)($_SERVER['SCRIPT_NAME'] ?? '');
    $pos = strpos($script, '/nouru_/app/api_php/');
    $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    $https = (string)($_SERVER['HTTPS'] ?? '');
    $base = ($host !== '' ? (($https !== '' && strtolower($https) !== 'off') ? 'https' : 'http') . '://' . $host : '') . ($pos === false ? '' : rtrim(substr($script, 0, $pos), '/'));
    $st = $pdo->prepare($sql);
    $st->execute([$shop]);
    $products = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
        $products[] = [
            'id' => (int)$r['p_id'],
            'name' => (string)($r['p_name'] ?? 'Produit'),
            'price' => vcm_money($r['current_price'] ?? 0),
            'old_price' => vcm_money($r['old_price'] ?? 0),
            'currency' => strtoupper((string)($r['currency'] ?? 'CDF')) === 'USD' ? 'USD' : 'CDF',
            'image' => nouru_media_url((string)($r['photo'] ?? ''), $shop, $base),
            // Déjà vendu à prix barré : un coupon ne peut pas s'y ajouter (pas de double réduction).
            'on_sale' => vcm_money($r['old_price'] ?? 0) > vcm_money($r['current_price'] ?? 0) && vcm_money($r['current_price'] ?? 0) > 0,
        ];
    }
    return $products;
}

function vcm_coupon_product_ids(PDO $pdo, int $couponId): array {
    if ($couponId <= 0 || !vcm_table_exists($pdo, 'tbl_coupon_products')) return [];
    $st = $pdo->prepare('SELECT product_id FROM tbl_coupon_products WHERE coupon_id = ?');
    $st->execute([$couponId]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN) ?: []);
}

function vcm_form_payload(PDO $pdo, array $boutique): array {
    return [
        'success' => true,
        'boutique' => $boutique,
        'products' => vcm_products($pdo, $boutique),
        'discount_types' => [
            ['value' => 'percentage', 'label' => 'Pourcentage (%)'],
            ['value' => 'fixed', 'label' => 'Montant fixe'],
        ],
        'target_groups' => [
            ['value' => 'all', 'label' => 'Tous'],
            ['value' => 'followers', 'label' => 'Followers'],
            ['value' => 'new_customers', 'label' => 'Nouveaux clients'],
            ['value' => 'birthday', 'label' => 'Anniversaire'],
        ],
        'apply_options' => [
            ['value' => 'all', 'label' => 'Toute la boutique'],
            ['value' => 'products', 'label' => 'Produits precis'],
        ],
        'coupon_categories' => [
            ['value' => 'public', 'label' => 'Coupon public'],
            ['value' => 'live', 'label' => 'Coupon live'],
            ['value' => 'influencer', 'label' => 'Coupon influenceur'],
            ['value' => 'personalized', 'label' => 'Coupon personnalisé'],
        ],
    ];
}

function vcm_save_coupon(PDO $pdo, array $boutique, array $input): array {
    if (!vcm_table_exists($pdo, 'tbl_coupons')) return ['success' => false, 'error' => 'missing_coupon_table'];
    vcm_require_coupon_schema($pdo);
    $bid = (int)$boutique['id'];
    $shop = (string)$boutique['name'];
    $couponId = (int)($input['coupon_id'] ?? $input['id'] ?? 0);
    $type = (string)($input['type'] ?? $input['coupon_type'] ?? 'code');
    if (!in_array($type, ['code', 'automatic'], true)) $type = 'code';
    $codeCol = vcm_column_exists($pdo, 'tbl_coupons', 'code') ? 'code' : 'coupon_code';
    $code = strtoupper(substr(trim((string)($input['code'] ?? '')), 0, 64));
    $discountType = (string)($input['discount_type'] ?? 'percentage');
    $discountValue = vcm_money($input['discount_value'] ?? 0);
    $maxDiscount = ($input['max_discount'] ?? '') === '' ? null : vcm_money($input['max_discount']);
    $minOrder = vcm_money($input['min_order_amount'] ?? 0);
    $startDate = vcm_date_or_null($input['start_date'] ?? null);
    $endDate = vcm_date_or_null($input['end_date'] ?? null);
    $isAutomatic = $type === 'automatic' ? 1 : vcm_bool($input['is_automatic'] ?? 0);
    $usageLimit = ($input['usage_limit'] ?? '') === '' ? null : max(1, (int)$input['usage_limit']);
    $perUserLimit = max(1, (int)($input['per_user_limit'] ?? 1));
    $targetGroup = (string)($input['target_group'] ?? 'all');
    $applyOn = (string)($input['apply_on'] ?? 'all');
    $productIds = vcm_array_ints($input['product_ids'] ?? []);
    $description = trim((string)($input['description'] ?? ''));
    $couponCategory = strtolower(trim((string)($input['coupon_category'] ?? 'public')));
    if (!in_array($couponCategory, ['public', 'live', 'influencer', 'personalized'], true)) $couponCategory = 'public';
    $affiliateCustId = max(0, (int)($input['affiliate_cust_id'] ?? 0));
    $liveId = max(0, (int)($input['live_id'] ?? 0));
    $targetCustomerId = max(0, (int)($input['target_customer_id'] ?? 0));
    $targetSegment = trim((string)($input['target_segment'] ?? ''));
    $affiliateCommissionRate = ($input['affiliate_commission_rate'] ?? '') === '' ? null : min(50, max(0, (float)$input['affiliate_commission_rate']));
    $liveQuantityLimit = ($input['live_quantity_limit'] ?? '') === '' ? null : max(1, (int)$input['live_quantity_limit']);
    $errors = [];

    if ($type === 'code' && $code === '') $errors[] = "Le code est requis pour un coupon de type code.";
    if (!in_array($discountType, ['percentage', 'fixed'], true)) $errors[] = "Type de réduction invalide.";
    if ($discountValue <= 0) $errors[] = "Valeur de réduction invalide.";
    if ($discountType === 'percentage' && ($discountValue < 1 || $discountValue > 80)) $errors[] = "Le pourcentage doit être entre 1 et 80.";
    if ($minOrder < 0) $errors[] = "Le montant minimum doit être positif.";
    if (!in_array($targetGroup, ['all', 'followers', 'new_customers', 'birthday'], true)) $targetGroup = 'all';
    if (!in_array($applyOn, ['all', 'products'], true)) $applyOn = 'all';
    if ($applyOn === 'products' && count($productIds) === 0) $errors[] = "Sélectionne au moins un produit.";
    if ($couponCategory === 'influencer' && $affiliateCustId <= 0) $errors[] = "Sélectionnez l'influenceur associé au coupon.";
    if ($couponCategory === 'live' && $liveId <= 0) $errors[] = "Sélectionnez le live associé au coupon.";
    if ($couponCategory === 'personalized' && $targetCustomerId <= 0 && $targetSegment === '') $errors[] = "Sélectionnez un client ou un segment cible.";

    if ($startDate && $endDate) {
        $startTs = strtotime($startDate);
        $endTs = strtotime($endDate);
        if ($endTs <= $startTs) $errors[] = "La date de fin doit être supérieure à la date de début.";
        if (($endTs - $startTs) > 90 * 24 * 60 * 60) $errors[] = "La durée maximale d'un coupon est de 90 jours.";
    }

    if ($type === 'automatic' && $code === '') {
        $prefix = preg_replace('/[^A-Z0-9]/', '', strtoupper(substr($shop, 0, 10)));
        $code = 'AUTO-' . ($prefix ?: 'SHOP') . '-' . time();
    }

    if ($code !== '') {
        $u = $pdo->prepare("SELECT COUNT(*) FROM tbl_coupons WHERE boutique_id = ? AND `$codeCol` = ? AND id <> ?");
        $u->execute([$bid, $code, $couponId]);
        if ((int)$u->fetchColumn() > 0) $errors[] = "Un coupon avec ce code existe déjà pour cette boutique.";
    }

    if ($couponId <= 0 && vcm_column_exists($pdo, 'tbl_coupons', 'created_at')) {
        $monthStart = date('Y-m-01 00:00:00');
        $monthCountStmt = $pdo->prepare('SELECT COUNT(*) FROM tbl_coupons WHERE boutique_id = ? AND created_at >= ?');
        $monthCountStmt->execute([$bid, $monthStart]);
        if ((int)$monthCountStmt->fetchColumn() >= 20) $errors[] = "Limite mensuelle de création de coupons atteinte.";
    }

    if ($applyOn === 'products' && $productIds) {
        $priceExpr = vcm_column_exists($pdo, 'tbl_product', 'p_current_price') ? '`p_current_price`' : '0';
        $oldExpr = vcm_column_exists($pdo, 'tbl_product', 'p_old_price') ? '`p_old_price`' : '0';
        $check = $pdo->prepare("SELECT p_id, p_name, $priceExpr AS p_current_price, $oldExpr AS p_old_price FROM tbl_product WHERE p_id = ? AND nom_boutique = ? LIMIT 1");
        foreach ($productIds as $pid) {
            $check->execute([$pid, $shop]);
            $prod = $check->fetch(PDO::FETCH_ASSOC);
            if (!$prod) {
                $errors[] = "Produit #{$pid} introuvable ou hors boutique.";
                continue;
            }
            $price = vcm_money($prod['p_current_price'] ?? 0);
            $old = vcm_money($prod['p_old_price'] ?? 0);
            if ($old > 0 && $price > 0 && $price < $old) $errors[] = "Le produit \"{$prod['p_name']}\" est déjà en promotion.";
            if ($discountType === 'fixed' && $price > 0 && $discountValue > ($price * 0.8)) {
                $errors[] = "La réduction fixe dépasse 80% du prix du produit \"{$prod['p_name']}\".";
            }
        }
    }

    if ($applyOn === 'all' && $discountType === 'fixed') {
        try {
            $priceCol = vcm_column_exists($pdo, 'tbl_product', 'p_current_price') ? 'p_current_price' : '';
            $activeCol = vcm_column_exists($pdo, 'tbl_product', 'actif') ? 'actif' : (vcm_column_exists($pdo, 'tbl_product', 'p_is_active') ? 'p_is_active' : '');
            if ($priceCol === '') throw new RuntimeException('missing_price_column');
            $activeWhere = $activeCol !== '' ? " AND `$activeCol` = 1" : '';
            $minPriceStmt = $pdo->prepare("SELECT MIN(`$priceCol`) FROM tbl_product WHERE nom_boutique = ? AND `$priceCol` > 0 $activeWhere");
            $minPriceStmt->execute([$shop]);
            $minPrice = vcm_money($minPriceStmt->fetchColumn() ?: 0);
            if ($minPrice > 0 && $discountValue > ($minPrice * 0.8)) $errors[] = "La réduction fixe dépasse 80% du produit le moins cher.";
        } catch (Throwable $e) {
            // Best effort only, same spirit as the legacy page.
        }
    }

    if ($errors) {
        return ['success' => false, 'error' => $errors[0], 'alerts' => array_map(static fn($m) => ['type' => 'error', 'message' => $m], $errors)];
    }

    $couponType = $discountType;
    $couponTypeSpec = vcm_column_type($pdo, 'tbl_coupons', 'coupon_type');
    if ($discountType === 'percentage' && stripos($couponTypeSpec, "'percent'") !== false && stripos($couponTypeSpec, "'percentage'") === false) {
        $couponType = 'percent';
    }

    $values = [
        'boutique_id' => $bid,
        $codeCol => $code ?: null,
        'coupon_type' => $couponType,
        'discount_type' => $discountType,
        'discount_value' => $discountValue,
        'min_order_amount' => $minOrder,
        'min_purchase' => $minOrder,
        'max_discount' => $maxDiscount,
        'start_date' => $startDate,
        'valid_from' => $startDate,
        'end_date' => $endDate,
        'valid_until' => $endDate,
        'is_automatic' => $isAutomatic,
        'auto_apply' => $isAutomatic,
        'is_global' => $applyOn === 'all' ? 1 : 0,
        'applies_to' => $applyOn === 'products' ? 'products' : 'all',
        'target_ids' => $applyOn === 'products' ? json_encode($productIds, JSON_UNESCAPED_UNICODE) : null,
        'usage_limit' => $usageLimit,
        'max_uses' => $usageLimit,
        'per_user_limit' => $perUserLimit,
        'max_uses_per_customer' => $perUserLimit,
        'target_group' => $targetGroup,
        'status' => 1,
        'is_active' => 1,
        'description' => $description,
        'updated_at' => date('Y-m-d H:i:s'),
    ];

    $pdo->beginTransaction();
    try {
        if ($couponId > 0) {
            vcm_update_row($pdo, 'tbl_coupons', $values, 'id = :id AND boutique_id = :bid', ['id' => $couponId, 'bid' => $bid]);
        } else {
            $values['created_at'] = date('Y-m-d H:i:s');
            $couponId = vcm_insert_row($pdo, 'tbl_coupons', $values);
        }

        if (vcm_table_exists($pdo, 'tbl_coupon_products')) {
            $pdo->prepare('DELETE FROM tbl_coupon_products WHERE coupon_id = ?')->execute([$couponId]);
            if ($applyOn === 'products' && $productIds) {
                $ins = $pdo->prepare('INSERT INTO tbl_coupon_products (coupon_id, product_id) VALUES (?, ?)');
                foreach ($productIds as $pid) $ins->execute([$couponId, $pid]);
            }
        }
        if (vcm_table_exists($pdo, 'nouru_coupon_extensions')) {
            $extension = $pdo->prepare('INSERT INTO nouru_coupon_extensions (coupon_id, coupon_category, affiliate_cust_id, live_id, target_customer_id, target_segment, affiliate_commission_rate, live_quantity_limit) VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE coupon_category=VALUES(coupon_category), affiliate_cust_id=VALUES(affiliate_cust_id), live_id=VALUES(live_id), target_customer_id=VALUES(target_customer_id), target_segment=VALUES(target_segment), affiliate_commission_rate=VALUES(affiliate_commission_rate), live_quantity_limit=VALUES(live_quantity_limit)');
            $extension->execute([$couponId, $couponCategory, $affiliateCustId ?: null, $liveId ?: null, $targetCustomerId ?: null, $targetSegment ?: null, $affiliateCommissionRate, $liveQuantityLimit]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    return [
        'success' => true,
        'coupon_id' => $couponId,
        'code' => $code,
        'apply_on' => $applyOn,
        'product_ids' => $applyOn === 'products' ? $productIds : [],
        'coupon_category' => $couponCategory,
        'alerts' => [
            ['type' => 'success', 'message' => 'Coupon créé avec succès.'],
            ['type' => 'info', 'message' => 'Code du coupon: ' . $code],
        ],
    ];
}

function vcm_set_coupon_status(PDO $pdo, array $boutique, array $input): array {
    if (!vcm_table_exists($pdo, 'tbl_coupons')) return ['success' => false, 'error' => 'missing_coupon_table'];
    $bid = (int)$boutique['id'];
    $couponId = (int)($input['coupon_id'] ?? $input['id'] ?? 0);
    if ($couponId <= 0) return ['success' => false, 'error' => 'coupon_id_required'];
    $active = vcm_bool($input['active'] ?? $input['status'] ?? 0);
    vcm_update_row($pdo, 'tbl_coupons', [
        'status' => $active ? 1 : 0,
        'is_active' => $active ? 1 : 0,
        'updated_at' => date('Y-m-d H:i:s'),
    ], 'id = :id AND boutique_id = :bid', ['id' => $couponId, 'bid' => $bid]);
    return ['success' => true, 'coupon_id' => $couponId, 'active' => (bool)$active];
}

function vcm_delete_coupon(PDO $pdo, array $boutique, array $input): array {
    if (!vcm_table_exists($pdo, 'tbl_coupons')) return ['success' => false, 'error' => 'missing_coupon_table'];
    $bid = (int)$boutique['id'];
    $couponId = (int)($input['coupon_id'] ?? $input['id'] ?? 0);
    if ($couponId <= 0) return ['success' => false, 'error' => 'coupon_id_required'];
    $pdo->beginTransaction();
    try {
        if (vcm_table_exists($pdo, 'tbl_coupon_products')) {
            $pdo->prepare('DELETE FROM tbl_coupon_products WHERE coupon_id = ?')->execute([$couponId]);
        }
        if (vcm_table_exists($pdo, 'nouru_coupon_extensions')) {
            $pdo->prepare('DELETE FROM nouru_coupon_extensions WHERE coupon_id = ?')->execute([$couponId]);
        }
        $pdo->prepare('DELETE FROM tbl_coupons WHERE id = ? AND boutique_id = ?')->execute([$couponId, $bid]);
        $pdo->commit();
        return ['success' => true, 'coupon_id' => $couponId];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

$input = vcm_input();
$uid = vcm_user_id();
$requestedBoutiqueId = (int)($input['boutique_id'] ?? $_GET['boutique_id'] ?? $_GET['id'] ?? 0);
$boutique = vcm_resolve_boutique($pdo, $requestedBoutiqueId, $uid);

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $action = (string)($input['action'] ?? 'save_coupon');
        if ($action === 'save_coupon') vcm_json(vcm_save_coupon($pdo, $boutique, $input));
        if ($action === 'set_status') vcm_json(vcm_set_coupon_status($pdo, $boutique, $input));
        if ($action === 'delete_coupon') vcm_json(vcm_delete_coupon($pdo, $boutique, $input));
        vcm_json(['success' => false, 'error' => 'unknown_action'], 400);
    }
    vcm_json(vcm_form_payload($pdo, $boutique));
} catch (Throwable $e) {
    error_log('api_vendor_coupon_mobile: ' . $e->getMessage());
    vcm_json(['success' => false, 'error' => 'server_error'], 500);
}
