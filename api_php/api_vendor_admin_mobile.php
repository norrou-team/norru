<?php
/**
 * Mobile vendor dashboard API.
 * Bridges the legacy boutique/admin_fin business tables to the Expo app.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_vendor_admin_mobile');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}
require_once __DIR__ . '/_delivery_zones.php';

function vam_resolve_session_id(): ?string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
    if (!is_string($sid) || trim($sid) === '') {
        $sid = $_GET['session_id'] ?? $_POST['session_id'] ?? null;
    }
    if (!is_string($sid)) return null;
    $sid = trim($sid);
    return $sid === '' ? null : $sid;
}

$sid = vam_resolve_session_id();
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid)) {
    session_id($sid);
}
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

function vam_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function vam_input(): array {
    $raw = file_get_contents('php://input');
    $json = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : [];
    if (!is_array($json)) $json = [];
    return array_merge($_POST ?: [], $json);
}

function vam_user_id(): int {
    $c = $_SESSION['customer'] ?? null;
    if (!is_array($c)) return 0;
    return (int)($c['cust_id'] ?? $c['id'] ?? $c['customer_id'] ?? 0);
}

function vam_user_type(): string {
    $c = $_SESSION['customer'] ?? null;
    if (!is_array($c)) return '';
    return strtolower((string)($c['type_user'] ?? ''));
}

function vam_table_exists(PDO $pdo, string $table): bool {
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

function vam_column_exists(PDO $pdo, string $table, string $column): bool {
    // Structure lue depuis le cache (_schema_cache.php) : plus de SHOW … à chaque requête.
    require_once __DIR__ . '/_schema_cache.php';
    $__known = nouru_schema_has_column($pdo, (string)$table, (string)$column);
    if ($__known !== null) return $__known;
    static $cache = [];
    $key = $table . '.' . $column;
    if (isset($cache[$key])) return $cache[$key];
    try {
        $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $st->execute([$column]);
        return $cache[$key] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$key] = false;
    }
}

function vam_web_base(): string {
    $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    $https = trim((string)($_SERVER['HTTPS'] ?? ''));
    $scheme = ($https !== '' && strtolower($https) !== 'off') ? 'https' : 'http';
    return $host === '' ? '' : $scheme . '://' . $host;
}

function vam_photo_url(?string $photo, string $base): ?string {
    $value = trim((string)($photo ?? ''));
    if ($value === '') return null;
    if (preg_match('#^(https?:|data:)#i', $value)) return $value;
    if (preg_match('#^/#', $value)) return rtrim($base, '/') . $value;
    return rtrim($base, '/') . '/assets/uploads/profil/' . rawurlencode($value);
}

function vam_logo_url(?string $shop, ?string $logo, string $base): ?string {
    $name = trim((string)($shop ?? ''));
    $value = trim((string)($logo ?? ''));
    if ($name === '' || $value === '') return null;
    if (preg_match('#^(https?:|data:)#i', $value)) return $value;
    if (preg_match('#^/#', $value)) return rtrim($base, '/') . $value;
    return rtrim($base, '/') . '/boutique/admin_fin/assets/uploads/logo/' . rawurlencode($name) . '/' . rawurlencode($value);
}

function vam_slider_photo_url(?string $shop, ?string $photo, string $base): ?string {
    $name = trim((string)($shop ?? ''));
    $value = trim((string)($photo ?? ''));
    if ($value === '') return null;
    if (preg_match('#^(https?:|data:)#i', $value)) return $value;
    if (preg_match('#^/#', $value)) return rtrim($base, '/') . $value;
    return rtrim($base, '/') . '/boutique/admin_fin/assets/uploads/' . rawurlencode($name) . '/' . rawurlencode($value);
}

function vam_money($value): float {
    return round((float)str_replace(',', '.', (string)($value ?? 0)), 2);
}

function vam_bool($value): int {
    if (is_bool($value)) return $value ? 1 : 0;
    $raw = strtolower(trim((string)$value));
    return in_array($raw, ['1', 'true', 'yes', 'on', 'active'], true) ? 1 : 0;
}

function vam_truthy_db($value): bool {
    $raw = strtolower(trim((string)$value));
    if ($raw === '') return true;
    return in_array($raw, ['1', 'true', 'yes', 'on', 'active', 'enabled'], true);
}

function vam_country_active_column(PDO $pdo, bool $create = false): ?string {
    foreach (['is_active', 'active', 'actif', 'status'] as $column) {
        if (vam_column_exists($pdo, 'tbl_boutique_country', $column)) return $column;
    }
    return null;
}

function vam_country_status_value(string $column, int $active) {
    return $column === 'status' ? ($active ? 'active' : 'inactive') : $active;
}

function vam_nullable_int($value): ?int {
    if ($value === null || $value === '') return null;
    $int = (int)$value;
    return $int > 0 ? $int : null;
}

function vam_insert_row(PDO $pdo, string $table, array $values): int {
    $filtered = [];
    foreach ($values as $column => $value) {
        if (vam_column_exists($pdo, $table, (string)$column)) $filtered[$column] = $value;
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

function vam_update_row(PDO $pdo, string $table, array $values, string $where, array $whereParams): int {
    $filtered = [];
    foreach ($values as $column => $value) {
        if (vam_column_exists($pdo, $table, (string)$column)) $filtered[$column] = $value;
    }
    if (!$filtered) return 0;
    $sets = array_map(static fn($c) => '`' . $c . '` = :' . $c, array_keys($filtered));
    $sql = 'UPDATE `' . $table . '` SET ' . implode(', ', $sets) . ' WHERE ' . $where;
    $st = $pdo->prepare($sql);
    foreach ($filtered as $column => $value) $st->bindValue(':' . $column, $value);
    foreach ($whereParams as $key => $value) $st->bindValue(is_int($key) ? $key + 1 : ':' . ltrim((string)$key, ':'), $value);
    $st->execute();
    return $st->rowCount();
}

function vam_resolve_boutique(PDO $pdo, int $requestedId, int $uid): array {
    if ($uid <= 0) vam_json(['success' => false, 'error' => 'unauthorized'], 401);

    if ($requestedId > 0) {
        $st = $pdo->prepare('SELECT id, nom_boutique, id_proprietaire, actif FROM tbl_boutiques WHERE id = ? LIMIT 1');
        $st->execute([$requestedId]);
    } else {
        $st = $pdo->prepare('SELECT id, nom_boutique, id_proprietaire, actif FROM tbl_boutiques WHERE id_proprietaire = ? ORDER BY actif DESC, id DESC LIMIT 1');
        $st->execute([$uid]);
    }

    $b = $st->fetch(PDO::FETCH_ASSOC);
    if (!$b) vam_json(['success' => false, 'error' => 'no_boutique'], 404);

    $isOwner = (int)($b['id_proprietaire'] ?? 0) === $uid;
    $isAdmin = in_array(vam_user_type(), ['admin', 'administrateur'], true);
    if (!$isOwner && !$isAdmin) vam_json(['success' => false, 'error' => 'forbidden'], 403);

    return [
        'id' => (int)$b['id'],
        'name' => (string)($b['nom_boutique'] ?? 'Boutique'),
        'active' => (int)($b['actif'] ?? 0),
        'owner_id' => (int)($b['id_proprietaire'] ?? 0),
    ];
}

function vam_delivery(PDO $pdo, array $boutique): array {
    $bid = (int)$boutique['id'];
    $countries = [];
    $cities = [];
    $communes = [];
    $rules = [];
    $policies = [];

    if (vam_table_exists($pdo, 'tbl_boutique_country')) {
        $activeCol = vam_country_active_column($pdo);
        $activeSelect = $activeCol ? ", `$activeCol` AS country_active" : '';
        $st = $pdo->prepare("SELECT id, country_code, country_name $activeSelect FROM tbl_boutique_country WHERE boutique_id = ? ORDER BY country_name ASC");
        $st->execute([$bid]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $countries[] = [
                'id' => (int)$r['id'],
                'code' => (string)($r['country_code'] ?? ''),
                'name' => (string)($r['country_name'] ?? ''),
                'active' => $activeCol ? vam_truthy_db($r['country_active'] ?? 1) : true,
            ];
        }
    }

    if (vam_table_exists($pdo, 'tbl_boutique_city')) {
        $st = $pdo->prepare('SELECT id, country_id, city_name FROM tbl_boutique_city WHERE boutique_id = ? ORDER BY city_name ASC');
        $st->execute([$bid]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $cities[] = [
                'id' => (int)$r['id'],
                'country_id' => (int)$r['country_id'],
                'name' => (string)($r['city_name'] ?? ''),
            ];
        }
    }

    if (vam_table_exists($pdo, 'tbl_boutique_commune')) {
        $st = $pdo->prepare('SELECT id, city_id, commune_name FROM tbl_boutique_commune WHERE boutique_id = ? ORDER BY commune_name ASC');
        $st->execute([$bid]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $communes[] = [
                'id' => (int)$r['id'],
                'city_id' => (int)$r['city_id'],
                'name' => (string)($r['commune_name'] ?? ''),
            ];
        }
    }

    if (vam_table_exists($pdo, 'tbl_shipping_rules')) {
        $st = $pdo->prepare("
            SELECT r.*,
                   co.country_name,
                   ci.city_name,
                   cm.commune_name
            FROM tbl_shipping_rules r
            LEFT JOIN tbl_boutique_country co ON co.id = r.country_id
            LEFT JOIN tbl_boutique_city ci ON ci.id = r.city_id
            LEFT JOIN tbl_boutique_commune cm ON cm.id = r.commune_id
            WHERE r.boutique_id = ?
            ORDER BY co.country_name ASC, ci.city_name ASC, cm.commune_name ASC, r.id DESC
        ");
        $st->execute([$bid]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $amount = $r['rule_type'] === 'weight'
                ? vam_money($r['weight_amount'] ?? $r['price_per_kg'] ?? 0)
                : vam_money($r['fixed_amount'] ?? $r['zone_amount'] ?? 0);
            $rules[] = [
                'id' => (int)$r['id'],
                'country_id' => (int)($r['country_id'] ?? 0),
                'city_id' => (int)($r['city_id'] ?? 0),
                'commune_id' => (int)($r['commune_id'] ?? 0),
                'country' => (string)($r['country_name'] ?? ''),
                'city' => (string)($r['city_name'] ?? ''),
                'commune' => (string)($r['commune_name'] ?? ''),
                'rule_type' => (string)($r['rule_type'] ?? 'fixed'),
                'amount' => $amount,
                'currency' => (string)($r['currency'] ?? 'USD'),
                'weight_min' => isset($r['weight_min']) ? (float)$r['weight_min'] : null,
                'weight_max' => isset($r['weight_max']) ? (float)$r['weight_max'] : null,
                'price_per_kg' => vam_money($r['price_per_kg'] ?? 0),
                'free_shipping_min' => isset($r['free_shipping_min']) ? vam_money($r['free_shipping_min']) : null,
                'active' => (int)($r['is_active'] ?? 1) === 1,
            ];
        }
    }

    if (vam_table_exists($pdo, 'tbl_boutique_policies')) {
        $st = $pdo->prepare('SELECT policy_id, policy_type, title, description, is_active FROM tbl_boutique_policies WHERE boutique_id = ? ORDER BY policy_type ASC, policy_id DESC');
        $st->execute([$bid]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $policies[] = [
                'id' => (int)$r['policy_id'],
                'type' => (string)($r['policy_type'] ?? 'delivery'),
                'title' => (string)($r['title'] ?? ''),
                'description' => (string)($r['description'] ?? ''),
                'active' => (int)($r['is_active'] ?? 1) === 1,
            ];
        }
    }

    $activeRules = 0;
    foreach ($rules as $r) if (!empty($r['active'])) $activeRules++;

    $zones = dp_vendor_zones($pdo, $bid);
    $settings = dp_shop_settings($pdo, $bid);
    $activeZones = count(array_filter($zones, static fn($z) => !empty($z['active'])));
    return [
        'countries' => $countries,
        'cities' => $cities,
        'communes' => $communes,
        'rules' => $rules,
        'zones' => $zones,
        'settings' => $settings,
        'policies' => $policies,
        'stats' => [
            'countries' => count($countries),
            'cities' => count($cities),
            'communes' => count($communes),
            'rules' => count($rules),
            'active_rules' => $activeRules,
            'zones' => count($zones),
            'active_zones' => $activeZones,
        ],
    ];
}

function vam_social_defaults(): array {
    return [
        'Facebook' => 'fa fa-facebook',
        'Instagram' => 'fa fa-instagram',
        'WhatsApp' => 'fa fa-whatsapp',
        'YouTube' => 'fa fa-youtube-play',
    ];
}

function vam_social_key(string $name): string {
    $key = strtolower(preg_replace('/[^a-z0-9]+/i', '', $name));
    if ($key === 'youtubeplay') return 'youtube';
    return $key;
}

function vam_marketing(PDO $pdo, array $boutique): array {
    $bid = (int)$boutique['id'];
    $base = vam_web_base();
    $followers = [];
    $socials = [];
    $sliders = [];

    if (vam_table_exists($pdo, 'follow')) {
        $followedExpr = 'NOW()';
        if (vam_column_exists($pdo, 'follow', 'date_du_suiveur')) {
            $followedExpr = 'f.date_du_suiveur';
        } elseif (vam_column_exists($pdo, 'follow', 'created_at')) {
            $followedExpr = 'f.created_at';
        }
        $notificationExpr = vam_column_exists($pdo, 'follow', 'notification') ? 'f.notification' : '1';
        $customerJoin = vam_table_exists($pdo, 'tbl_customer')
            ? 'LEFT JOIN tbl_customer c ON c.cust_id = f.id_follower'
            : '';
        $customerCols = vam_table_exists($pdo, 'tbl_customer')
            ? 'c.cust_name, c.cust_email, c.photo_profil'
            : "'' AS cust_name, '' AS cust_email, '' AS photo_profil";
        $st = $pdo->prepare("
            SELECT f.id_follower,
                   $notificationExpr AS notification,
                   $followedExpr AS followed_at,
                   $customerCols
            FROM follow f
            $customerJoin
            WHERE f.id_following = ?
            ORDER BY followed_at DESC
        ");
        $st->execute([$bid]);
        $seenFollowers = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $followerId = (int)$r['id_follower'];
            if ($followerId <= 0 || isset($seenFollowers[$followerId])) continue;
            $seenFollowers[$followerId] = true;
            $name = trim((string)($r['cust_name'] ?? ''));
            if ($name === '') $name = trim((string)($r['cust_email'] ?? 'Client'));
            $followers[] = [
                'id' => $followerId,
                'name' => $name,
                'email' => (string)($r['cust_email'] ?? ''),
                'avatar_url' => vam_photo_url($r['photo_profil'] ?? null, $base),
                'since' => (string)($r['followed_at'] ?? ''),
                'segment' => 'Abonne',
                'active' => true,
            ];
        }
    }

    $socialRows = [];
    if (vam_table_exists($pdo, 'tbl_social')) {
        $st = $pdo->prepare('SELECT social_name, social_icon, social_url FROM tbl_social WHERE boutique_id = ? ORDER BY social_name ASC');
        $st->execute([$bid]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $url = trim((string)($r['social_url'] ?? ''));
            $socialRows[vam_social_key((string)($r['social_name'] ?? ''))] = [
                'url' => $url,
                'icon' => (string)($r['social_icon'] ?? ''),
            ];
        }
    }
    foreach (vam_social_defaults() as $name => $icon) {
        $row = $socialRows[vam_social_key($name)] ?? ['url' => '', 'icon' => $icon];
        $url = trim((string)($row['url'] ?? ''));
        $socials[] = [
            'name' => $name,
            'icon' => (string)($row['icon'] ?: $icon),
            'url' => $url,
            'active' => $url !== '',
            'clicks' => 0,
        ];
    }

    if (vam_table_exists($pdo, 'tbl_slider')) {
        $st = $pdo->prepare('SELECT * FROM tbl_slider WHERE nom_boutique = ? ORDER BY id DESC LIMIT 100');
        $st->execute([(string)$boutique['name']]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $sliders[] = [
                'id' => (int)($r['id'] ?? 0),
                'photo' => (string)($r['photo'] ?? ''),
                'photo_url' => vam_slider_photo_url((string)$boutique['name'], $r['photo'] ?? null, $base),
                'heading' => (string)($r['heading'] ?? ''),
                'content' => (string)($r['content'] ?? ''),
                'button_text' => (string)($r['button_text'] ?? ''),
                'button_url' => (string)($r['button_url'] ?? ''),
                'position' => (string)($r['position'] ?? 'Center'),
                'h1_color' => (string)($r['h1_color'] ?? '#FFFFFF'),
                'p_color' => (string)($r['p_color'] ?? '#FFFFFF'),
                'h3_color' => (string)($r['h3_color'] ?? '#FFFFFF'),
                'button_color' => (string)($r['button_color'] ?? '#7C3AED'),
            ];
        }
    }

    return [
        'followers' => $followers,
        'socials' => $socials,
        'sliders' => $sliders,
        'stats' => [
            'followers' => count($followers),
            'active_followers' => count($followers),
            'linked_socials' => count(array_filter($socials, static fn($s) => !empty($s['active']))),
            'sliders' => count($sliders),
        ],
    ];
}

function vam_promotions(PDO $pdo, array $boutique): array {
    $bid = (int)$boutique['id'];
    $coupons = [];
    $loyalty = null;
    $topMembers = [];

    if (vam_table_exists($pdo, 'tbl_coupons')) {
        $codeCol = vam_column_exists($pdo, 'tbl_coupons', 'code') ? 'code' : 'coupon_code';
        $statusCol = vam_column_exists($pdo, 'tbl_coupons', 'status') ? 'status' : (vam_column_exists($pdo, 'tbl_coupons', 'is_active') ? 'is_active' : '1');
        $orderCol = vam_column_exists($pdo, 'tbl_coupons', 'created_at')
            ? 'created_at'
            : (vam_column_exists($pdo, 'tbl_coupons', 'start_date')
                ? 'start_date'
                : (vam_column_exists($pdo, 'tbl_coupons', 'valid_from') ? 'valid_from' : 'id'));
        $st = $pdo->prepare("SELECT * FROM tbl_coupons WHERE boutique_id = ? ORDER BY `$orderCol` DESC LIMIT 150");
        $st->execute([$bid]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $statusRaw = (string)($r[$statusCol] ?? '1');
            $status = in_array($statusRaw, ['active', 'scheduled', 'expired', 'inactive'], true)
                ? $statusRaw
                : (((int)$statusRaw === 1) ? 'active' : 'inactive');
            if ($status !== 'inactive' && !empty($r['end_date']) && strtotime((string)$r['end_date']) > 0 && strtotime((string)$r['end_date']) < time()) {
                $status = 'expired';
            } elseif ($status !== 'inactive' && !empty($r['valid_until']) && strtotime((string)$r['valid_until']) > 0 && strtotime((string)$r['valid_until']) < time()) {
                $status = 'expired';
            } elseif ($status !== 'inactive' && !empty($r['start_date']) && strtotime((string)$r['start_date']) > time()) {
                $status = 'scheduled';
            } elseif ($status !== 'inactive' && !empty($r['valid_from']) && strtotime((string)$r['valid_from']) > time()) {
                $status = 'scheduled';
            }
            $couponId = (int)($r['id'] ?? $r['coupon_id'] ?? 0);
            $used = (int)($r['used_count'] ?? $r['uses_count'] ?? 0);
            $productIds = [];
            if ($couponId > 0 && vam_table_exists($pdo, 'tbl_coupon_usage')) {
                $usageCol = vam_column_exists($pdo, 'tbl_coupon_usage', 'coupon_id') ? 'coupon_id' : 'id_coupon';
                $ust = $pdo->prepare("SELECT COUNT(*) FROM tbl_coupon_usage WHERE `$usageCol` = ?");
                $ust->execute([$couponId]);
                $used = (int)$ust->fetchColumn();
            }
            if ($couponId > 0 && vam_table_exists($pdo, 'tbl_coupon_products')) {
                $pst = $pdo->prepare('SELECT product_id FROM tbl_coupon_products WHERE coupon_id = ?');
                $pst->execute([$couponId]);
                $productIds = array_map('intval', $pst->fetchAll(PDO::FETCH_COLUMN) ?: []);
            }
            if (!$productIds && !empty($r['target_ids'])) {
                $decodedTargets = json_decode((string)$r['target_ids'], true);
                if (is_array($decodedTargets)) $productIds = array_values(array_filter(array_map('intval', $decodedTargets)));
            }
            $extension = [];
            if ($couponId > 0 && vam_table_exists($pdo, 'nouru_coupon_extensions')) {
                $extensionSt = $pdo->prepare('SELECT coupon_category, affiliate_cust_id, live_id, target_customer_id, target_segment, affiliate_commission_rate, live_quantity_limit FROM nouru_coupon_extensions WHERE coupon_id = ? LIMIT 1');
                $extensionSt->execute([$couponId]);
                $extension = $extensionSt->fetch(PDO::FETCH_ASSOC) ?: [];
            }
            $discountType = (string)($r['discount_type'] ?? $r['coupon_type'] ?? 'percentage');
            if ($discountType === 'percent') $discountType = 'percentage';
            $coupons[] = [
                'id' => $couponId,
                'code' => (string)($r[$codeCol] ?? ''),
                'coupon_type' => (int)($r['is_automatic'] ?? $r['auto_apply'] ?? 0) === 1 ? 'automatic' : 'code',
                'discount_type' => $discountType,
                'discount_value' => vam_money($r['discount_value'] ?? 0),
                'min_order_amount' => vam_money($r['min_order_amount'] ?? $r['min_purchase'] ?? 0),
                'max_discount' => isset($r['max_discount']) ? vam_money($r['max_discount']) : null,
                'usage_limit' => isset($r['usage_limit']) ? (int)$r['usage_limit'] : (isset($r['max_uses']) ? (int)$r['max_uses'] : null),
                'per_user_limit' => isset($r['per_user_limit']) ? (int)$r['per_user_limit'] : (isset($r['max_uses_per_customer']) ? (int)$r['max_uses_per_customer'] : 1),
                'used' => $used,
                'target_group' => (string)($r['target_group'] ?? 'all'),
                'start_date' => (string)($r['start_date'] ?? $r['valid_from'] ?? ''),
                'end_date' => (string)($r['end_date'] ?? $r['valid_until'] ?? ''),
                'status' => $status,
                'description' => (string)($r['description'] ?? ''),
                'automatic' => (int)($r['is_automatic'] ?? $r['auto_apply'] ?? 0) === 1,
                'enabled' => $statusRaw === 'active' || (string)(int)$statusRaw === '1',
                'is_global' => (int)($r['is_global'] ?? 0) === 1 || (string)($r['applies_to'] ?? 'all') === 'all',
                'apply_on' => $productIds ? 'products' : ((string)($r['applies_to'] ?? 'all') === 'all' ? 'all' : 'products'),
                'product_ids' => $productIds,
                'coupon_category' => (string)($extension['coupon_category'] ?? 'public'),
                'affiliate_cust_id' => isset($extension['affiliate_cust_id']) ? (int)$extension['affiliate_cust_id'] : null,
                'live_id' => isset($extension['live_id']) ? (int)$extension['live_id'] : null,
                'target_customer_id' => isset($extension['target_customer_id']) ? (int)$extension['target_customer_id'] : null,
                'target_segment' => (string)($extension['target_segment'] ?? ''),
                'affiliate_commission_rate' => isset($extension['affiliate_commission_rate']) ? (float)$extension['affiliate_commission_rate'] : null,
                'live_quantity_limit' => isset($extension['live_quantity_limit']) ? (int)$extension['live_quantity_limit'] : null,
            ];
        }
    }

    if (vam_table_exists($pdo, 'tbl_loyalty_programs')) {
        $st = $pdo->prepare('SELECT * FROM tbl_loyalty_programs WHERE boutique_id = ? LIMIT 1');
        $st->execute([$bid]);
        $r = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($r) {
            $loyalty = [
                'id' => (int)($r['id'] ?? 0),
                'points_per_currency' => (int)($r['points_per_currency'] ?? $r['points_per_dollar'] ?? 10),
                'welcome_bonus' => (int)($r['welcome_bonus'] ?? 0),
                'birthday_bonus' => (int)($r['birthday_bonus'] ?? 0),
                'min_order_for_points' => vam_money($r['min_order_for_points'] ?? 0),
                'max_points_per_order' => isset($r['max_points_per_order']) ? (int)$r['max_points_per_order'] : null,
                'active' => (int)($r['is_active'] ?? 0) === 1,
            ];
        }
    }

    $loyaltyPointsTable = vam_table_exists($pdo, 'tbl_loyalty_points') ? 'tbl_loyalty_points' : (vam_table_exists($pdo, 'tbl_customer_points') ? 'tbl_customer_points' : '');
    if ($loyaltyPointsTable !== '') {
        $customerCol = vam_column_exists($pdo, $loyaltyPointsTable, 'customer_id') ? 'customer_id' : 'cust_id';
        $pointsExpr = vam_column_exists($pdo, $loyaltyPointsTable, 'points')
            ? 'SUM(lp.points)'
            : (vam_column_exists($pdo, $loyaltyPointsTable, 'points_balance')
                ? 'MAX(lp.points_balance)'
                : (vam_column_exists($pdo, $loyaltyPointsTable, 'total_points') ? 'MAX(lp.total_points)' : '0'));
        $st = $pdo->prepare("
            SELECT lp.`$customerCol` AS customer_id,
                   $pointsExpr AS points,
                   COALESCE(c.cust_name, c.cust_email, 'Client') AS name
            FROM `$loyaltyPointsTable` lp
            LEFT JOIN tbl_customer c ON c.cust_id = lp.`$customerCol`
            WHERE lp.boutique_id = ?
            GROUP BY lp.`$customerCol`, name
            ORDER BY points DESC
            LIMIT 20
        ");
        $st->execute([$bid]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $topMembers[] = [
                'customer_id' => (int)$r['customer_id'],
                'name' => (string)$r['name'],
                'points' => (int)$r['points'],
            ];
        }
    }

    $activeCoupons = 0;
    foreach ($coupons as $c) if ($c['status'] === 'active') $activeCoupons++;

    return [
        'coupons' => $coupons,
        'loyalty' => $loyalty,
        'top_members' => $topMembers,
        'stats' => [
            'coupons' => count($coupons),
            'active_coupons' => $activeCoupons,
            'coupon_uses' => array_sum(array_map(static fn($c) => (int)$c['used'], $coupons)),
            'loyalty_members' => count($topMembers),
        ],
    ];
}

function vam_ensure_country(PDO $pdo, int $bid, int $countryId): void {
    $st = $pdo->prepare('SELECT id FROM tbl_boutique_country WHERE id = ? AND boutique_id = ? LIMIT 1');
    $st->execute([$countryId, $bid]);
    if (!$st->fetchColumn()) vam_json(['success' => false, 'error' => 'invalid_country'], 400);
}

function vam_ensure_city(PDO $pdo, int $bid, int $cityId): array {
    $st = $pdo->prepare('SELECT id, country_id FROM tbl_boutique_city WHERE id = ? AND boutique_id = ? LIMIT 1');
    $st->execute([$cityId, $bid]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) vam_json(['success' => false, 'error' => 'invalid_city'], 400);
    return $row;
}

function vam_ensure_commune(PDO $pdo, int $bid, int $communeId): array {
    $st = $pdo->prepare('SELECT id, city_id FROM tbl_boutique_commune WHERE id = ? AND boutique_id = ? LIMIT 1');
    $st->execute([$communeId, $bid]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) vam_json(['success' => false, 'error' => 'invalid_commune'], 400);
    return $row;
}

function vam_save_country(PDO $pdo, array $boutique, array $input): array {
    $bid = (int)$boutique['id'];
    if (!vam_table_exists($pdo, 'tbl_boutique_country')) return ['success' => false, 'error' => 'missing_country_table'];
    $id = (int)($input['country_id'] ?? $input['id'] ?? 0);
    $code = strtoupper(trim((string)($input['country_code'] ?? $input['code'] ?? '')));
    $name = trim((string)($input['country_name'] ?? $input['name'] ?? ''));
    $hasActiveInput = array_key_exists('is_active', $input) || array_key_exists('active', $input);
    $activeValue = $hasActiveInput ? vam_bool($input['is_active'] ?? $input['active'] ?? 1) : 1;
    if ($code === '' || $name === '') return ['success' => false, 'error' => 'country_required'];

    $dup = $pdo->prepare('SELECT id FROM tbl_boutique_country WHERE boutique_id = ? AND UPPER(country_code) = ? AND id <> ? LIMIT 1');
    $dup->execute([$bid, $code, $id]);
    if ($dup->fetchColumn()) return ['success' => false, 'error' => 'country_exists'];

    if ($id > 0) {
        $values = [
            'country_code' => $code,
            'country_name' => $name,
        ];
        if ($hasActiveInput) {
            $activeCol = vam_country_active_column($pdo);
            if (!$activeCol) return ['success' => false, 'error' => 'country_status_unavailable'];
            $values[$activeCol] = vam_country_status_value($activeCol, $activeValue);
        }
        vam_update_row($pdo, 'tbl_boutique_country', $values, 'id = :id AND boutique_id = :bid', ['id' => $id, 'bid' => $bid]);
    } else {
        $activeCol = vam_country_active_column($pdo);
        if ($hasActiveInput && !$activeCol) return ['success' => false, 'error' => 'country_status_unavailable'];
        $values = [
            'boutique_id' => $bid,
            'country_code' => $code,
            'country_name' => $name,
            'created_at' => date('Y-m-d H:i:s'),
        ];
        if ($activeCol) $values[$activeCol] = vam_country_status_value($activeCol, $activeValue);
        $id = vam_insert_row($pdo, 'tbl_boutique_country', $values);
    }
    return ['success' => true, 'country_id' => $id];
}

function vam_set_country_status(PDO $pdo, array $boutique, array $input): array {
    $bid = (int)$boutique['id'];
    if (!vam_table_exists($pdo, 'tbl_boutique_country')) return ['success' => false, 'error' => 'missing_country_table'];
    $id = (int)($input['country_id'] ?? $input['id'] ?? 0);
    if ($id <= 0) return ['success' => false, 'error' => 'country_id_required'];
    vam_ensure_country($pdo, $bid, $id);
    $active = vam_bool($input['active'] ?? $input['is_active'] ?? 1);
    $activeCol = vam_country_active_column($pdo);
    if (!$activeCol) return ['success' => false, 'error' => 'country_status_unavailable'];
    $pdo->prepare("UPDATE tbl_boutique_country SET `$activeCol` = ? WHERE id = ? AND boutique_id = ?")
        ->execute([vam_country_status_value($activeCol, $active), $id, $bid]);
    return ['success' => true, 'country_id' => $id, 'active' => (bool)$active];
}

function vam_delete_country(PDO $pdo, array $boutique, array $input): array {
    $bid = (int)$boutique['id'];
    $id = (int)($input['country_id'] ?? $input['id'] ?? 0);
    if ($id <= 0) return ['success' => false, 'error' => 'country_id_required'];
    vam_ensure_country($pdo, $bid, $id);
    $pdo->beginTransaction();
    try {
        $cityIds = [];
        if (vam_table_exists($pdo, 'tbl_boutique_city')) {
            $st = $pdo->prepare('SELECT id FROM tbl_boutique_city WHERE boutique_id = ? AND country_id = ?');
            $st->execute([$bid, $id]);
            $cityIds = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN) ?: []);
        }
        if (vam_table_exists($pdo, 'tbl_shipping_rules')) {
            $pdo->prepare('DELETE FROM tbl_shipping_rules WHERE boutique_id = ? AND country_id = ?')->execute([$bid, $id]);
        }
        if ($cityIds && vam_table_exists($pdo, 'tbl_boutique_commune')) {
            $place = implode(',', array_fill(0, count($cityIds), '?'));
            $pdo->prepare("DELETE FROM tbl_boutique_commune WHERE boutique_id = ? AND city_id IN ($place)")->execute(array_merge([$bid], $cityIds));
        }
        if (vam_table_exists($pdo, 'tbl_boutique_city')) {
            $pdo->prepare('DELETE FROM tbl_boutique_city WHERE boutique_id = ? AND country_id = ?')->execute([$bid, $id]);
        }
        if (vam_table_exists($pdo, 'tbl_boutique_zone')) {
            $pdo->prepare('DELETE FROM tbl_boutique_zone WHERE boutique_id = ? AND country_id = ?')->execute([$bid, $id]);
        }
        $pdo->prepare('DELETE FROM tbl_boutique_country WHERE id = ? AND boutique_id = ?')->execute([$id, $bid]);
        $pdo->commit();
        return ['success' => true];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function vam_save_city(PDO $pdo, array $boutique, array $input): array {
    $bid = (int)$boutique['id'];
    if (!vam_table_exists($pdo, 'tbl_boutique_city')) return ['success' => false, 'error' => 'missing_city_table'];
    $id = (int)($input['city_id'] ?? $input['id'] ?? 0);
    $countryId = (int)($input['country_id'] ?? 0);
    $name = trim((string)($input['city_name'] ?? $input['name'] ?? ''));
    if ($countryId <= 0 || $name === '') return ['success' => false, 'error' => 'city_required'];
    vam_ensure_country($pdo, $bid, $countryId);
    if ($id > 0) vam_ensure_city($pdo, $bid, $id);

    $dup = $pdo->prepare('SELECT id FROM tbl_boutique_city WHERE boutique_id = ? AND country_id = ? AND LOWER(city_name) = LOWER(?) AND id <> ? LIMIT 1');
    $dup->execute([$bid, $countryId, $name, $id]);
    if ($dup->fetchColumn()) return ['success' => false, 'error' => 'city_exists'];

    if ($id > 0) {
        $st = $pdo->prepare('UPDATE tbl_boutique_city SET country_id = ?, city_name = ? WHERE id = ? AND boutique_id = ?');
        $st->execute([$countryId, $name, $id, $bid]);
    } else {
        $id = vam_insert_row($pdo, 'tbl_boutique_city', [
            'boutique_id' => $bid,
            'country_id' => $countryId,
            'city_name' => $name,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
    return ['success' => true, 'city_id' => $id];
}

function vam_delete_city(PDO $pdo, array $boutique, array $input): array {
    $bid = (int)$boutique['id'];
    $id = (int)($input['city_id'] ?? $input['id'] ?? 0);
    if ($id <= 0) return ['success' => false, 'error' => 'city_id_required'];
    vam_ensure_city($pdo, $bid, $id);
    $pdo->beginTransaction();
    try {
        if (vam_table_exists($pdo, 'tbl_shipping_rules')) {
            $pdo->prepare('DELETE FROM tbl_shipping_rules WHERE boutique_id = ? AND city_id = ?')->execute([$bid, $id]);
        }
        if (vam_table_exists($pdo, 'tbl_boutique_commune')) {
            $pdo->prepare('DELETE FROM tbl_boutique_commune WHERE boutique_id = ? AND city_id = ?')->execute([$bid, $id]);
        }
        $pdo->prepare('DELETE FROM tbl_boutique_city WHERE id = ? AND boutique_id = ?')->execute([$id, $bid]);
        $pdo->commit();
        return ['success' => true];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function vam_save_commune(PDO $pdo, array $boutique, array $input): array {
    $bid = (int)$boutique['id'];
    if (!vam_table_exists($pdo, 'tbl_boutique_commune')) return ['success' => false, 'error' => 'missing_commune_table'];
    $id = (int)($input['commune_id'] ?? $input['id'] ?? 0);
    $cityId = (int)($input['city_id'] ?? 0);
    $name = trim((string)($input['commune_name'] ?? $input['name'] ?? ''));
    if ($cityId <= 0 || $name === '') return ['success' => false, 'error' => 'commune_required'];
    vam_ensure_city($pdo, $bid, $cityId);
    if ($id > 0) vam_ensure_commune($pdo, $bid, $id);

    $dup = $pdo->prepare('SELECT id FROM tbl_boutique_commune WHERE boutique_id = ? AND city_id = ? AND LOWER(commune_name) = LOWER(?) AND id <> ? LIMIT 1');
    $dup->execute([$bid, $cityId, $name, $id]);
    if ($dup->fetchColumn()) return ['success' => false, 'error' => 'commune_exists'];

    if ($id > 0) {
        $st = $pdo->prepare('UPDATE tbl_boutique_commune SET city_id = ?, commune_name = ? WHERE id = ? AND boutique_id = ?');
        $st->execute([$cityId, $name, $id, $bid]);
    } else {
        $id = vam_insert_row($pdo, 'tbl_boutique_commune', [
            'boutique_id' => $bid,
            'city_id' => $cityId,
            'commune_name' => $name,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
    return ['success' => true, 'commune_id' => $id];
}

function vam_delete_commune(PDO $pdo, array $boutique, array $input): array {
    $bid = (int)$boutique['id'];
    $id = (int)($input['commune_id'] ?? $input['id'] ?? 0);
    if ($id <= 0) return ['success' => false, 'error' => 'commune_id_required'];
    vam_ensure_commune($pdo, $bid, $id);
    if (vam_table_exists($pdo, 'tbl_shipping_rules')) {
        $pdo->prepare('DELETE FROM tbl_shipping_rules WHERE boutique_id = ? AND commune_id = ?')->execute([$bid, $id]);
    }
    $pdo->prepare('DELETE FROM tbl_boutique_commune WHERE id = ? AND boutique_id = ?')->execute([$id, $bid]);
    return ['success' => true];
}

function vam_save_shipping_rule(PDO $pdo, array $boutique, array $input): array {
    $bid = (int)$boutique['id'];
    if (!vam_table_exists($pdo, 'tbl_shipping_rules')) return ['success' => false, 'error' => 'missing_shipping_table'];
    $id = (int)($input['rule_id'] ?? $input['id'] ?? 0);
    $countryId = (int)($input['country_id'] ?? 0);
    $cityId = vam_nullable_int($input['city_id'] ?? null);
    $communeId = vam_nullable_int($input['commune_id'] ?? null);
    $ruleType = trim((string)($input['rule_type'] ?? 'fixed'));
    $currency = strtoupper(trim((string)($input['currency'] ?? 'XAF')));
    if ($countryId <= 0 || !in_array($ruleType, ['fixed', 'zone', 'weight'], true)) {
        return ['success' => false, 'error' => 'shipping_rule_required'];
    }
    vam_ensure_country($pdo, $bid, $countryId);
    if ($cityId) vam_ensure_city($pdo, $bid, $cityId);
    if ($communeId) {
        $commune = vam_ensure_commune($pdo, $bid, $communeId);
        if (!$cityId) $cityId = (int)$commune['city_id'];
    }

    $fixedAmount = vam_money($input['fixed_amount'] ?? $input['amount'] ?? 0);
    $zoneAmount = vam_money($input['zone_amount'] ?? $input['amount'] ?? 0);
    $weightMinRaw = $input['weight_min'] ?? '';
    $weightMaxRaw = $input['weight_max'] ?? '';
    $weightAmountRaw = $input['weight_amount'] ?? '';
    $freeMinRaw = $input['free_shipping_min'] ?? '';
    $weightMin = $weightMinRaw === '' ? null : (float)$weightMinRaw;
    $weightMax = $weightMaxRaw === '' ? null : (float)$weightMaxRaw;
    $weightAmount = $weightAmountRaw === '' ? null : vam_money($weightAmountRaw);
    $pricePerKg = vam_money($input['price_per_kg'] ?? 0);
    $freeMin = $freeMinRaw === '' ? null : vam_money($freeMinRaw);

    if ($ruleType === 'fixed' && $fixedAmount <= 0) return ['success' => false, 'error' => 'fixed_amount_required'];
    if ($ruleType === 'zone' && !$cityId && !$communeId) return ['success' => false, 'error' => 'zone_required'];
    if ($ruleType === 'weight' && ($weightMin === null || $weightMax === null || $weightMin > $weightMax)) {
        return ['success' => false, 'error' => 'weight_range_invalid'];
    }

    $values = [
        'boutique_id' => $bid,
        'country_id' => $countryId,
        'city_id' => $cityId,
        'commune_id' => $communeId,
        'rule_type' => $ruleType,
        'fixed_amount' => $ruleType === 'fixed' ? $fixedAmount : null,
        'zone_amount' => $ruleType === 'zone' ? $zoneAmount : null,
        'weight_min' => $weightMin,
        'weight_max' => $weightMax,
        'weight_amount' => $ruleType === 'weight' ? $weightAmount : null,
        'price_per_kg' => $pricePerKg,
        'currency' => $currency !== '' ? $currency : 'XAF',
        'free_shipping_min' => $freeMin,
        'is_active' => vam_bool($input['is_active'] ?? 1),
        'updated_at' => date('Y-m-d H:i:s'),
    ];

    if ($id > 0) {
        vam_update_row($pdo, 'tbl_shipping_rules', $values, 'id = :id AND boutique_id = :bid', ['id' => $id, 'bid' => $bid]);
    } else {
        $dupSql = 'SELECT id FROM tbl_shipping_rules WHERE boutique_id = ? AND country_id = ? AND rule_type = ? AND ' . ($cityId ? 'city_id = ?' : 'city_id IS NULL') . ' AND ' . ($communeId ? 'commune_id = ?' : 'commune_id IS NULL') . ' LIMIT 1';
        $dupParams = [$bid, $countryId, $ruleType];
        if ($cityId) $dupParams[] = $cityId;
        if ($communeId) $dupParams[] = $communeId;
        $dup = $pdo->prepare($dupSql);
        $dup->execute($dupParams);
        if ($dup->fetchColumn()) return ['success' => false, 'error' => 'shipping_rule_exists'];
        $values['created_at'] = date('Y-m-d H:i:s');
        $id = vam_insert_row($pdo, 'tbl_shipping_rules', $values);
    }
    return ['success' => true, 'rule_id' => $id];
}

function vam_delete_shipping_rule(PDO $pdo, array $boutique, array $input): array {
    $bid = (int)$boutique['id'];
    $id = (int)($input['rule_id'] ?? $input['id'] ?? 0);
    if ($id <= 0) return ['success' => false, 'error' => 'rule_id_required'];
    $pdo->prepare('DELETE FROM tbl_shipping_rules WHERE id = ? AND boutique_id = ?')->execute([$id, $bid]);
    return ['success' => true];
}

function vam_save_coupon(PDO $pdo, array $boutique, array $input): array {
    $bid = (int)$boutique['id'];
    if (!vam_table_exists($pdo, 'tbl_coupons')) return ['success' => false, 'error' => 'missing_coupon_table'];
    $id = (int)($input['coupon_id'] ?? $input['id'] ?? 0);
    $codeCol = vam_column_exists($pdo, 'tbl_coupons', 'code') ? 'code' : 'coupon_code';
    $code = strtoupper(trim((string)($input['code'] ?? '')));
    $discountType = trim((string)($input['discount_type'] ?? 'percentage'));
    if (!in_array($discountType, ['percentage', 'fixed', 'free_shipping'], true)) return ['success' => false, 'error' => 'invalid_discount_type'];
    if ($code === '') $code = 'AUTO-' . $bid . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    $discountValue = $discountType === 'free_shipping' ? 0 : vam_money($input['discount_value'] ?? 0);
    if ($discountType !== 'free_shipping' && $discountValue <= 0) return ['success' => false, 'error' => 'discount_value_required'];
    if ($discountType === 'percentage' && $discountValue > 80) return ['success' => false, 'error' => 'discount_percentage_too_high'];

    $start = trim((string)($input['start_date'] ?? ''));
    $end = trim((string)($input['end_date'] ?? ''));
    $startDate = $start !== '' ? date('Y-m-d H:i:s', strtotime($start)) : null;
    $endDate = $end !== '' ? date('Y-m-d H:i:s', strtotime($end)) : null;
    if ($startDate && $endDate && strtotime($endDate) <= strtotime($startDate)) return ['success' => false, 'error' => 'invalid_dates'];

    $dup = $pdo->prepare("SELECT id FROM tbl_coupons WHERE boutique_id = ? AND `$codeCol` = ? AND id <> ? LIMIT 1");
    $dup->execute([$bid, $code, $id]);
    if ($dup->fetchColumn()) return ['success' => false, 'error' => 'coupon_exists'];

    $values = [
        'boutique_id' => $bid,
        $codeCol => $code,
        'discount_type' => $discountType,
        'discount_value' => $discountValue,
        'min_order_amount' => vam_money($input['min_order_amount'] ?? 0),
        'max_discount' => ($input['max_discount'] ?? '') === '' ? null : vam_money($input['max_discount']),
        'start_date' => $startDate,
        'end_date' => $endDate,
        'is_automatic' => vam_bool($input['is_automatic'] ?? 0),
        'is_global' => vam_bool($input['is_global'] ?? 1),
        'usage_limit' => ($input['usage_limit'] ?? '') === '' ? null : (int)$input['usage_limit'],
        'per_user_limit' => max(1, (int)($input['per_user_limit'] ?? 1)),
        'target_group' => trim((string)($input['target_group'] ?? 'all')),
        'status' => $input['status'] ?? 1,
        'description' => trim((string)($input['description'] ?? '')),
        'updated_at' => date('Y-m-d H:i:s'),
    ];

    if ($id > 0) {
        vam_update_row($pdo, 'tbl_coupons', $values, 'id = :id AND boutique_id = :bid', ['id' => $id, 'bid' => $bid]);
    } else {
        $values['created_at'] = date('Y-m-d H:i:s');
        $id = vam_insert_row($pdo, 'tbl_coupons', $values);
    }
    if (vam_table_exists($pdo, 'nouru_coupon_extensions')) {
        $category = strtolower(trim((string)($input['coupon_category'] ?? 'public')));
        if (!in_array($category, ['public', 'live', 'influencer', 'personalized'], true)) $category = 'public';
        $pdo->prepare('INSERT INTO nouru_coupon_extensions (coupon_id, coupon_category, affiliate_cust_id, live_id, target_customer_id, target_segment, affiliate_commission_rate, live_quantity_limit) VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE coupon_category=VALUES(coupon_category), affiliate_cust_id=VALUES(affiliate_cust_id), live_id=VALUES(live_id), target_customer_id=VALUES(target_customer_id), target_segment=VALUES(target_segment), affiliate_commission_rate=VALUES(affiliate_commission_rate), live_quantity_limit=VALUES(live_quantity_limit)')
            ->execute([
                $id,
                $category,
                (int)($input['affiliate_cust_id'] ?? 0) ?: null,
                (int)($input['live_id'] ?? 0) ?: null,
                (int)($input['target_customer_id'] ?? 0) ?: null,
                trim((string)($input['target_segment'] ?? '')) ?: null,
                ($input['affiliate_commission_rate'] ?? '') === '' ? null : min(50, max(0, (float)$input['affiliate_commission_rate'])),
                ($input['live_quantity_limit'] ?? '') === '' ? null : max(1, (int)$input['live_quantity_limit']),
            ]);
    }
    return ['success' => true, 'coupon_id' => $id, 'code' => $code];
}

function vam_delete_coupon(PDO $pdo, array $boutique, array $input): array {
    $bid = (int)$boutique['id'];
    $id = (int)($input['coupon_id'] ?? $input['id'] ?? 0);
    if ($id <= 0) return ['success' => false, 'error' => 'coupon_id_required'];
    if (vam_table_exists($pdo, 'tbl_coupon_products')) $pdo->prepare('DELETE FROM tbl_coupon_products WHERE coupon_id = ?')->execute([$id]);
    if (vam_table_exists($pdo, 'nouru_coupon_extensions')) $pdo->prepare('DELETE FROM nouru_coupon_extensions WHERE coupon_id = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM tbl_coupons WHERE id = ? AND boutique_id = ?')->execute([$id, $bid]);
    return ['success' => true];
}

function vam_save_loyalty(PDO $pdo, array $boutique, array $input): array {
    $bid = (int)$boutique['id'];
    if (!vam_table_exists($pdo, 'tbl_loyalty_programs')) return ['success' => false, 'error' => 'missing_loyalty_table'];
    $points = max(1, (int)($input['points_per_currency'] ?? 10));
    $welcome = max(0, (int)($input['welcome_bonus'] ?? 0));
    $birthday = max(0, (int)($input['birthday_bonus'] ?? 0));
    $minOrder = vam_money($input['min_order_for_points'] ?? 0);
    $maxPoints = ($input['max_points_per_order'] ?? '') === '' ? null : max(1, (int)$input['max_points_per_order']);
    $active = vam_bool($input['is_active'] ?? $input['active'] ?? 1);

    $values = [
        'boutique_id' => $bid,
        'points_per_currency' => $points,
        'welcome_bonus' => $welcome,
        'birthday_bonus' => $birthday,
        'min_order_for_points' => $minOrder,
        'max_points_per_order' => $maxPoints,
        'is_active' => $active,
        'updated_at' => date('Y-m-d H:i:s'),
    ];
    $st = $pdo->prepare('SELECT id FROM tbl_loyalty_programs WHERE boutique_id = ? LIMIT 1');
    $st->execute([$bid]);
    $id = (int)$st->fetchColumn();
    if ($id > 0) {
        vam_update_row($pdo, 'tbl_loyalty_programs', $values, 'id = :id AND boutique_id = :bid', ['id' => $id, 'bid' => $bid]);
    } else {
        $values['created_at'] = date('Y-m-d H:i:s');
        $id = vam_insert_row($pdo, 'tbl_loyalty_programs', $values);
    }
    return ['success' => true, 'loyalty_id' => $id];
}

function vam_save_social(PDO $pdo, array $boutique, array $input): array {
    $bid = (int)$boutique['id'];
    if (!vam_table_exists($pdo, 'tbl_social')) return ['success' => false, 'error' => 'missing_tbl_social'];
    $items = $input['socials'] ?? [];
    if (!is_array($items)) $items = [];

    $defaults = vam_social_defaults();
    $allowedByKey = [];
    foreach ($defaults as $name => $icon) $allowedByKey[vam_social_key($name)] = $name;
    $existingByKey = [];
    $existingSt = $pdo->prepare('SELECT social_name FROM tbl_social WHERE boutique_id = ?');
    $existingSt->execute([$bid]);
    foreach ($existingSt->fetchAll(PDO::FETCH_COLUMN) ?: [] as $existingName) {
        $existingByKey[vam_social_key((string)$existingName)] = (string)$existingName;
    }
    $ins = $pdo->prepare('INSERT INTO tbl_social (boutique_id, social_name, social_icon, social_url) VALUES (?, ?, ?, NULL)');
    foreach ($defaults as $name => $icon) {
        $key = vam_social_key($name);
        if (!isset($existingByKey[$key])) {
            $ins->execute([$bid, $name, $icon]);
            $existingByKey[$key] = $name;
        }
    }
    $upd = $pdo->prepare('UPDATE tbl_social SET social_url = ? WHERE boutique_id = ? AND social_name = ?');
    foreach ($items as $item) {
        if (!is_array($item)) continue;
        $name = trim((string)($item['name'] ?? ''));
        $key = vam_social_key($name);
        if ($name === '' || !isset($allowedByKey[$key])) continue;
        $targetName = $existingByKey[$key] ?? $allowedByKey[$key];
        $url = trim((string)($item['url'] ?? ''));
        if ($url !== '' && !preg_match('#^https?://#i', $url) && preg_match('/\./', $url)) $url = 'https://' . $url;
        if ($url !== '' && stripos($name, 'whatsapp') !== false && preg_match('/^\+?[0-9\s\-()]+$/', $url)) {
            $url = 'https://wa.me/' . preg_replace('/\D+/', '', $url);
        }
        $upd->execute([$url !== '' ? $url : null, $bid, $targetName]);
    }
    return ['success' => true, 'message' => 'social_saved'];
}

function vam_save_policy(PDO $pdo, array $boutique, array $input): array {
    $bid = (int)$boutique['id'];
    if (!vam_table_exists($pdo, 'tbl_boutique_policies')) return ['success' => false, 'error' => 'missing_policy_table'];
    $type = trim((string)($input['policy_type'] ?? 'delivery'));
    $title = trim((string)($input['title'] ?? ''));
    $description = trim((string)($input['description'] ?? ''));
    $active = !empty($input['is_active']) ? 1 : 0;
    $id = (int)($input['policy_id'] ?? 0);
    if ($title === '' || $description === '') return ['success' => false, 'error' => 'title_description_required'];
    if ($id > 0) {
        $st = $pdo->prepare('UPDATE tbl_boutique_policies SET policy_type = ?, title = ?, description = ?, is_active = ? WHERE policy_id = ? AND boutique_id = ?');
        $st->execute([$type, $title, $description, $active, $id, $bid]);
    } else {
        $st = $pdo->prepare('INSERT INTO tbl_boutique_policies (boutique_id, policy_type, title, description, is_active) VALUES (?, ?, ?, ?, ?)');
        $st->execute([$bid, $type, $title, $description, $active]);
        $id = (int)$pdo->lastInsertId();
    }
    return ['success' => true, 'policy_id' => $id];
}

$input = vam_input();
$uid = vam_user_id();
$requestedBoutiqueId = (int)($input['boutique_id'] ?? $_GET['boutique_id'] ?? 0);
$boutique = vam_resolve_boutique($pdo, $requestedBoutiqueId, $uid);

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $action = (string)($input['action'] ?? '');
        if ($action === 'save_social') vam_json(vam_save_social($pdo, $boutique, $input));
        if ($action === 'save_policy') vam_json(vam_save_policy($pdo, $boutique, $input));
        if ($action === 'save_country') vam_json(vam_save_country($pdo, $boutique, $input));
        if ($action === 'set_country_status') vam_json(vam_set_country_status($pdo, $boutique, $input));
        if ($action === 'delete_country') vam_json(vam_delete_country($pdo, $boutique, $input));
        if ($action === 'save_city') vam_json(vam_save_city($pdo, $boutique, $input));
        if ($action === 'delete_city') vam_json(vam_delete_city($pdo, $boutique, $input));
        if ($action === 'save_commune') vam_json(vam_save_commune($pdo, $boutique, $input));
        if ($action === 'delete_commune') vam_json(vam_delete_commune($pdo, $boutique, $input));
        if ($action === 'save_shipping_rule') vam_json(vam_save_shipping_rule($pdo, $boutique, $input));
        if ($action === 'delete_shipping_rule') vam_json(vam_delete_shipping_rule($pdo, $boutique, $input));
        if ($action === 'save_zone') {
            try { vam_json(dp_save_zone($pdo, (int)$boutique['id'], $input)); }
            catch (Throwable $e) { error_log('save_zone: ' . $e->getMessage()); vam_json(['success' => false, 'error' => 'Enregistrement impossible, réessayez.'], 500); }
        }
        if ($action === 'toggle_zone') vam_json(dp_set_zone_active($pdo, (int)$boutique['id'], (int)($input['id'] ?? 0), !empty($input['active'])));
        if ($action === 'delete_zone') vam_json(vam_delete_shipping_rule($pdo, $boutique, ['rule_id' => (int)($input['id'] ?? 0)]));
        if ($action === 'save_delivery_settings') vam_json(dp_save_settings($pdo, (int)$boutique['id'], $input));
        if ($action === 'save_coupon') vam_json(vam_save_coupon($pdo, $boutique, $input));
        if ($action === 'delete_coupon') vam_json(vam_delete_coupon($pdo, $boutique, $input));
        if ($action === 'save_loyalty') vam_json(vam_save_loyalty($pdo, $boutique, $input));
        vam_json(['success' => false, 'error' => 'unknown_action'], 400);
    }

    $section = (string)($_GET['section'] ?? $input['section'] ?? 'all');
    $payload = [
        'success' => true,
        'boutique' => $boutique,
        'generated_at' => date('c'),
    ];

    if ($section === 'delivery' || $section === 'all') $payload['delivery'] = vam_delivery($pdo, $boutique);
    if ($section === 'marketing' || $section === 'all') $payload['marketing'] = vam_marketing($pdo, $boutique);
    if ($section === 'promotions' || $section === 'all') $payload['promotions'] = vam_promotions($pdo, $boutique);

    vam_json($payload);
} catch (Throwable $e) {
    error_log('api_vendor_admin_mobile: ' . $e->getMessage());
    vam_json(['success' => false, 'error' => 'server_error'], 500);
}
