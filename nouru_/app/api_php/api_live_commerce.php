<?php
/**
 * Nouru Live Commerce API.
 *
 * Actions:
 * GET  list, detail, stats, vendor_products
 * POST save_live, start, end, viewer_ping, comment, react, pin_product, moderate
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_live_commerce');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
if (is_string($sid)) {
    $sid = trim($sid);
    if ($sid !== '' && preg_match('/^[a-zA-Z0-9,-]{16,128}$/', $sid)) {
        session_id($sid);
    }
}
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_commerce_finance.php';

function lc_json(array $payload, int $code = 200): void {
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function lc_str($value): string {
    return trim((string)($value ?? ''));
}

function lc_input(): array {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') return $_GET;
    $json = json_decode(file_get_contents('php://input'), true);
    if (is_array($json)) return $json;
    return $_POST ?: [];
}

function lc_user_id(): int {
    return (int)($_SESSION['customer']['cust_id'] ?? 0);
}

function lc_require_user(): int {
    $id = lc_user_id();
    if ($id <= 0) lc_json(['success' => false, 'error' => 'unauthorized'], 401);
    return $id;
}

function lc_base_url(): string {
    $scheme = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $pos = strpos($script, '/nouru_/app/api_php/');
    $rootPath = $pos === false ? dirname(dirname(dirname($script))) : substr($script, 0, $pos);
    return rtrim($scheme . '://' . $host . $rootPath, '/');
}

function lc_asset_url(?string $path): string {
    $path = lc_str($path);
    if ($path === '') return '';
    if (preg_match('#^https?://#i', $path)) return $path;
    $clean = ltrim(str_replace(['..\\', '../', '\\'], ['', '', '/'], $path), '/');
    if (strpos($clean, 'uploads/') === 0 || strpos($clean, 'boutique/') === 0) {
        return lc_base_url() . '/' . str_replace(' ', '%20', $clean);
    }
    return lc_base_url() . '/boutique/admin_fin/assets/uploads/' . str_replace(' ', '%20', $clean);
}

function lc_column_exists(PDO $pdo, string $table, string $column): bool {
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) return $cache[$key];
    try {
        $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $st->execute([$column]);
        return $cache[$key] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$key] = false;
    }
}

function lc_table_exists(PDO $pdo, string $table): bool {
    static $cache = [];
    if (array_key_exists($table, $cache)) return $cache[$table];
    try {
        $st = $pdo->prepare("SHOW TABLES LIKE ?");
        $st->execute([$table]);
        return $cache[$table] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$table] = false;
    }
}

function lc_schema_ready(PDO $pdo): bool {
    $tables = [
        'nouru_live_events',
        'nouru_live_products',
        'nouru_live_product_variants',
        'nouru_live_comments',
        'nouru_live_reactions',
        'nouru_live_viewers',
        'nouru_live_moderation',
        'nouru_live_interventions',
        'nouru_live_activity',
        'nouru_live_clips',
        'nouru_live_flash_drops',
        'nouru_live_effects',
    ];
    foreach ($tables as $table) {
        if (!lc_table_exists($pdo, $table)) return false;
    }

    $columns = [
        'nouru_live_events' => [
            'title', 'description', 'category', 'cover_url', 'visibility', 'status', 'scheduled_start',
            'estimated_duration_minutes', 'stream_room', 'stream_url', 'playback_url', 'ingest_url',
            'stream_key_hash', 'record_replay', 'notify_followers', 'allow_comments', 'allow_reactions',
            'moderation_enabled', 'allow_video_guests', 'coupons_enabled', 'flash_promotions_enabled',
            'auto_recording', 'low_data_mode', 'stream_quality',
        ],
        'nouru_live_products' => ['sort_order', 'price_live', 'stock_live', 'promo_price', 'coupon_code', 'is_pinned'],
        'nouru_live_product_variants' => ['stock_live', 'price_live', 'active'],
        'nouru_live_comments' => ['user_id', 'message', 'status'],
        'nouru_live_interventions' => ['requester_user_id', 'status', 'created_at', 'updated_at'],
    ];

    foreach ($columns as $table => $required) {
        foreach ($required as $column) {
            if (!lc_column_exists($pdo, $table, $column)) return false;
        }
    }

    return true;
}

function lc_require_schema(PDO $pdo): void {
    if (lc_schema_ready($pdo)) return;
    lc_json([
        'success' => false,
        'error' => 'Migration live commerce requise.',
        'migration' => 'php scripts/migrate-runtime-schema-remediation.php',
    ], 503);
}

function lc_customer_name(PDO $pdo, int $userId): string {
    if ($userId <= 0) return 'Un client';
    try {
        $st = $pdo->prepare('SELECT cust_name FROM tbl_customer WHERE cust_id = ? LIMIT 1');
        $st->execute([$userId]);
        $name = trim((string)($st->fetchColumn() ?: ''));
        return $name !== '' ? $name : 'Client #' . $userId;
    } catch (Throwable $e) {
        return 'Client #' . $userId;
    }
}

function lc_insert_live_message(PDO $pdo, int $liveId, int $userId, string $message): void {
    $message = mb_substr(trim($message), 0, 500);
    if ($liveId <= 0 || $message === '') return;
    $pdo->prepare('INSERT INTO nouru_live_comments (live_id, user_id, message) VALUES (?,?,?)')
        ->execute([$liveId, max(0, $userId), $message]);
}

function lc_intervention_status_message(string $status, string $requesterName): string {
    if ($status === 'accepted') return "Le fournisseur a accepte l'intervention video de " . $requesterName . ".";
    if ($status === 'refused') return "Le fournisseur a refuse l'intervention video de " . $requesterName . ".";
    if ($status === 'removed') return "Le fournisseur a retire " . $requesterName . " du live.";
    return "Le fournisseur a mis " . $requesterName . " en attente pour intervenir.";
}

function lc_ai_moderate_text(string $message): array {
    $text = mb_strtolower(trim($message));
    $blocked = ['pute', 'salope', 'connard', 'conasse', 'arnaque', 'spam', 'fuck', 'shit', 'bitch'];
    $flagged = [];
    foreach ($blocked as $word) {
        if ($word !== '' && mb_strpos($text, $word) !== false) $flagged[] = $word;
    }
    if (preg_match_all('#https?://#i', $message) >= 2) $flagged[] = 'liens_multiples';
    if (preg_match('/(.)\1{7,}/u', $message)) $flagged[] = 'repetition';
    if (mb_strlen($message) > 420) $flagged[] = 'trop_long';
    return [
        'allowed' => count($flagged) === 0,
        'flagged_words' => array_values(array_unique($flagged)),
    ];
}

function lc_live_product_info(PDO $pdo, int $liveId, int $productId = 0, int $liveProductId = 0): ?array {
    $where = $liveProductId > 0 ? 'lp.id = ?' : 'lp.product_id = ?';
    $param = $liveProductId > 0 ? $liveProductId : $productId;
    if ($param <= 0) return null;
    $st = $pdo->prepare("
        SELECT lp.id AS live_product_id, lp.product_id, lp.price_live, lp.stock_live, lp.promo_price, lp.coupon_code,
               p.p_name, p.p_current_price, p.p_qty
        FROM nouru_live_products lp
        INNER JOIN tbl_product p ON p.p_id = lp.product_id
        WHERE lp.live_id = ? AND $where
        LIMIT 1
    ");
    $st->execute([$liveId, $param]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function lc_money($value): float {
    return round((float)str_replace(',', '.', (string)($value ?? 0)), 2);
}

function lc_bool($value): int {
    if (is_bool($value)) return $value ? 1 : 0;
    $raw = strtolower(trim((string)$value));
    return in_array($raw, ['1', 'true', 'yes', 'on', 'active'], true) ? 1 : 0;
}

function lc_customer_type(): string {
    return strtolower((string)($_SESSION['customer']['type_user'] ?? 'client'));
}

function lc_vendor_can_buy(PDO $pdo, int $customerId): bool {
    if (lc_customer_type() !== 'fournisseur') return true;
    if ($customerId <= 0 || !lc_column_exists($pdo, 'tbl_customer', 'buyer_mode')) return false;
    try {
        $st = $pdo->prepare('SELECT buyer_mode FROM tbl_customer WHERE cust_id = ? LIMIT 1');
        $st->execute([$customerId]);
        return (int)($st->fetchColumn() ?: 0) === 1;
    } catch (Throwable $e) {
        return false;
    }
}

function lc_insert(PDO $pdo, string $table, array $values): int {
    $cols = [];
    $params = [];
    foreach ($values as $col => $value) {
        if (lc_column_exists($pdo, $table, $col)) {
            $cols[] = "`$col`";
            $params[] = $value;
        }
    }
    if (!$cols) throw new RuntimeException("no_columns_for_$table");
    $st = $pdo->prepare("INSERT INTO `$table` (" . implode(',', $cols) . ") VALUES (" . implode(',', array_fill(0, count($cols), '?')) . ")");
    $st->execute($params);
    return (int)$pdo->lastInsertId();
}

function lc_customer_profile(PDO $pdo, int $customerId): array {
    $st = $pdo->prepare('SELECT * FROM tbl_customer WHERE cust_id = ? LIMIT 1');
    $st->execute([$customerId]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: [];
}

function lc_normalize_location(string $value): string {
    $value = strtolower(trim($value));
    if ($value === '') return '';
    if (class_exists('Transliterator')) {
        $trans = Transliterator::create('Any-Latin; Latin-ASCII; Lower()');
        if ($trans) $value = (string)$trans->transliterate($value);
    }
    $value = trim((string)preg_replace('/[^a-z0-9]+/', ' ', $value));
    $aliases = ['republique democratique du congo' => 'rdc', 'democratic republic of the congo' => 'rdc', 'congo kinshasa' => 'rdc', 'dr congo' => 'rdc'];
    return $aliases[$value] ?? $value;
}

function lc_delivery_location(PDO $pdo, int $customerId): array {
    try {
        $st = $pdo->prepare('SELECT cust_address, cust_country, cust_city, delivery_country, delivery_city, delivery_commune, delivery_quartier, delivery_avenue, delivery_number FROM tbl_customer WHERE cust_id = ? LIMIT 1');
        $st->execute([$customerId]);
        $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        $country = lc_str($row['delivery_country'] ?? '') ?: lc_str($row['cust_country'] ?? '');
        if ($country !== '' && ctype_digit($country) && nf_table_exists($pdo, 'tbl_country')) {
            $countrySt = $pdo->prepare('SELECT country_name FROM tbl_country WHERE country_id = ? LIMIT 1');
            $countrySt->execute([(int)$country]);
            $country = lc_str($countrySt->fetchColumn() ?: '');
        }
        $addressParts = array_values(array_filter([
            lc_str($row['delivery_number'] ?? ''),
            lc_str($row['delivery_avenue'] ?? ''),
            lc_str($row['delivery_quartier'] ?? ''),
            lc_str($row['delivery_commune'] ?? ''),
            lc_str($row['delivery_city'] ?? ''),
            $country,
        ], static fn(string $part): bool => $part !== ''));
        return [
            'address' => $addressParts ? implode(', ', array_unique($addressParts)) : lc_str($row['cust_address'] ?? ''),
            'country' => $country,
            'city' => lc_str($row['delivery_city'] ?? '') ?: lc_str($row['cust_city'] ?? ''),
            'commune' => lc_str($row['delivery_commune'] ?? ''),
        ];
    } catch (Throwable $e) {
        return ['address' => '', 'country' => '', 'city' => '', 'commune' => ''];
    }
}

function lc_shipping_amount(array $rule): float {
    $type = strtolower(lc_str($rule['rule_type'] ?? 'fixed'));
    if ($type === 'zone') return max(0, (float)($rule['zone_amount'] ?? $rule['fixed_amount'] ?? 0));
    if ($type === 'weight') return max(0, (float)($rule['weight_amount'] ?? $rule['price_per_kg'] ?? 0));
    return max(0, (float)($rule['fixed_amount'] ?? $rule['zone_amount'] ?? 0));
}

function lc_shipping_rule_payload(array $shop, array $rule): array {
    $country = lc_str($rule['country_name'] ?? '');
    $city = lc_str($rule['city_name'] ?? '');
    $commune = lc_str($rule['commune_name'] ?? '');
    $parts = array_values(array_filter([$country, $city, $commune], static fn($part) => $part !== ''));
    $amount = lc_shipping_amount($rule);
    $freeMin = isset($rule['free_shipping_min']) ? (float)$rule['free_shipping_min'] : 0;
    if ($freeMin > 0 && (float)$shop['subtotal'] >= $freeMin) $amount = 0;
    return [
        'rule_id' => (int)($rule['id'] ?? 0),
        'label' => $parts ? implode(' / ', $parts) : ($shop['name'] . ' - retrait ou livraison'),
        'country' => $country,
        'city' => $city,
        'commune' => $commune,
        'currency' => strtoupper(lc_str($rule['currency'] ?? $shop['currency'])) ?: 'CDF',
        'amount' => lc_money($amount),
        'delivery_scope' => $commune !== '' ? 'commune' : ($city !== '' ? 'city' : ($country !== '' ? 'country' : 'pickup')),
    ];
}

function lc_shipping_placeholder_payload(array $shop, string $label = ''): array {
    $resolvedLabel = trim($label) !== '' ? $label : ($shop['name'] . ' - livraison a confirmer');
    return [
        'rule_id' => 0,
        'label' => $resolvedLabel,
        'country' => '',
        'city' => '',
        'commune' => '',
        'currency' => strtoupper(lc_str($shop['currency'] ?? 'CDF')) ?: 'CDF',
        'amount' => 0.0,
        'rule_type' => 'manual',
        'free_shipping_min' => null,
        'delivery_scope' => 'manual',
    ];
}

function lc_delivery_quote(PDO $pdo, int $customerId, array $items): array {
    $location = lc_delivery_location($pdo, $customerId);
    $shops = [];
    foreach ($items as $item) {
        $bid = (int)($item['boutique_id'] ?? 0);
        if ($bid <= 0) continue;
        if (!isset($shops[$bid])) $shops[$bid] = ['boutique_id' => $bid, 'name' => $item['nom_boutique'], 'subtotal' => 0.0, 'currency' => $item['currency'] ?? 'CDF'];
        $shops[$bid]['subtotal'] += (float)$item['unit_price'] * (int)$item['quantity'];
    }
    $total = 0.0;
    $details = [];
    foreach ($shops as $shop) {
        $st = $pdo->prepare("SELECT r.*, co.country_name, ci.city_name, cm.commune_name FROM tbl_shipping_rules r LEFT JOIN tbl_boutique_country co ON co.id = r.country_id LEFT JOIN tbl_boutique_city ci ON ci.id = r.city_id LEFT JOIN tbl_boutique_commune cm ON cm.id = r.commune_id WHERE r.boutique_id = ? AND r.is_active = 1 ORDER BY r.id DESC");
        $st->execute([(int)$shop['boutique_id']]);
        $rules = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if (!$rules) {
            $placeholder = lc_shipping_placeholder_payload($shop);
            $details[] = $shop + [
                'amount' => 0.0,
                'currency' => $placeholder['currency'],
                'rule_id' => 0,
                'zone_label' => $placeholder['label'],
                'delivery_scope' => 'manual',
                'selected_manually' => false,
                'choices' => [$placeholder],
            ];
            continue;
        }
        $country = lc_normalize_location((string)$location['country']);
        $city = lc_normalize_location((string)$location['city']);
        $commune = lc_normalize_location((string)$location['commune']);
        $matches = [];
        $fallbacks = [];
        foreach ($rules as $rule) {
            $ruleCountry = lc_normalize_location(lc_str($rule['country_name'] ?? ''));
            $ruleCity = lc_normalize_location(lc_str($rule['city_name'] ?? ''));
            $ruleCommune = lc_normalize_location(lc_str($rule['commune_name'] ?? ''));
            $compatible = true;
            $score = 0;
            if ($ruleCountry !== '') {
                if ($country !== '' && $country === $ruleCountry) $score += 100;
                elseif ($country !== '') $compatible = false;
                else $score += 10;
            }
            if ($ruleCity !== '') {
                if ($city !== '' && $city === $ruleCity) $score += 50;
                elseif ($city !== '') $compatible = false;
                else $score += 5;
            }
            if ($ruleCommune !== '') {
                if ($commune !== '' && $commune === $ruleCommune) $score += 25;
                elseif ($commune !== '') $compatible = false;
                else $score += 2;
            }
            $rule['_score'] = $score;
            $rule['_priority'] = ($ruleCountry !== '' ? 1 : 0) + ($ruleCity !== '' ? 1 : 0) + ($ruleCommune !== '' ? 1 : 0);
            $fallbacks[] = $rule;
            if (!$compatible) continue;
            $matches[] = $rule;
        }
        if (!$matches) $matches = $fallbacks;
        if (!$matches) {
            $placeholder = lc_shipping_placeholder_payload($shop);
            $details[] = $shop + [
                'amount' => 0.0,
                'currency' => $placeholder['currency'],
                'rule_id' => 0,
                'zone_label' => $placeholder['label'],
                'delivery_scope' => 'manual',
                'selected_manually' => false,
                'choices' => [$placeholder],
            ];
            continue;
        }
        usort($matches, static fn($a, $b) => ((int)$b['_score'] <=> (int)$a['_score']) ?: ((int)$a['_priority'] <=> (int)$b['_priority']) ?: ((int)$a['id'] <=> (int)$b['id']));
        $selectedPayload = lc_shipping_rule_payload($shop, $matches[0]);
        $amount = lc_money($selectedPayload['amount'] ?? 0);
        $total += $amount;
        $details[] = $shop + [
            'amount' => $amount,
            'currency' => $selectedPayload['currency'],
            'rule_id' => (int)$selectedPayload['rule_id'],
            'zone_label' => $selectedPayload['label'],
            'delivery_scope' => $selectedPayload['delivery_scope'],
            'choices' => array_values(array_map(static fn($rule) => lc_shipping_rule_payload($shop, $rule), $matches)),
        ];
    }
    $warningParts = [];
    if (lc_str($location['country'] ?? '') === '') {
        $warningParts[] = 'Pays de livraison manquant dans votre profil: une zone desservie a ete preselectionnee.';
    }
    foreach ($details as $shopDetail) {
        if (lc_str($shopDetail['delivery_scope'] ?? '') === 'manual') {
            $warningParts[] = 'Certaines boutiques n ont pas encore de zone detaillee: la livraison sera confirmee apres commande.';
            break;
        }
    }
    return ['ready' => true, 'code' => 'ok', 'error' => $warningParts ? implode(' ', array_unique($warningParts)) : null, 'amount' => lc_money($total), 'shops' => $details, 'location' => $location];
}

function lc_coupon(PDO $pdo, string $code, int $customerId, float $subtotal, array $items): ?array {
    $code = strtoupper(preg_replace('/[^A-Z0-9_-]/', '', $code));
    if ($code === '') return null;
    $codeColumn = nf_table_column_exists($pdo, 'tbl_coupons', 'code')
        ? 'code'
        : (nf_table_column_exists($pdo, 'tbl_coupons', 'coupon_code') ? 'coupon_code' : 'code');
    $where = ["UPPER(c.`$codeColumn`) = ?"];
    if (nf_table_column_exists($pdo, 'tbl_coupons', 'status')) {
        $where[] = 'c.status = 1';
    } elseif (nf_table_column_exists($pdo, 'tbl_coupons', 'is_active')) {
        $where[] = 'c.is_active = 1';
    }
    if (nf_table_column_exists($pdo, 'tbl_coupons', 'start_date')) $where[] = '(c.start_date IS NULL OR c.start_date <= NOW())';
    if (nf_table_column_exists($pdo, 'tbl_coupons', 'end_date')) $where[] = '(c.end_date IS NULL OR c.end_date >= NOW())';
    $extensionSql = nf_table_exists($pdo, 'nouru_coupon_extensions')
        ? 'LEFT JOIN nouru_coupon_extensions e ON e.coupon_id = c.id'
        : 'LEFT JOIN (SELECT NULL AS coupon_id, NULL AS coupon_category, NULL AS affiliate_cust_id, NULL AS live_id, NULL AS target_customer_id, NULL AS target_segment, NULL AS affiliate_commission_rate) e ON 1 = 0';
    $st = $pdo->prepare("SELECT c.*, e.coupon_category, e.affiliate_cust_id, e.live_id, e.target_customer_id, e.target_segment, e.affiliate_commission_rate
        FROM tbl_coupons c
        $extensionSql
        WHERE " . implode(' AND ', $where) . "
        LIMIT 1");
    $st->execute([$code]);
    $coupon = $st->fetch(PDO::FETCH_ASSOC);
    if (!$coupon) throw new RuntimeException('Coupon invalide ou expire.');
    $counterColumn = nf_coupon_counter_column($pdo);
    $usageCount = $counterColumn !== '' ? (int)($coupon[$counterColumn] ?? 0) : 0;
    if ((int)($coupon['usage_limit'] ?? 0) > 0 && $usageCount >= (int)$coupon['usage_limit']) throw new RuntimeException('Ce coupon a atteint sa limite globale.');
    $usageCustomerColumn = nf_coupon_usage_customer_column($pdo);
    $customerUsage = 0;
    if ($usageCustomerColumn !== '' && nf_table_exists($pdo, 'tbl_coupon_usage')) {
        $usageSt = $pdo->prepare("SELECT COUNT(*) FROM tbl_coupon_usage WHERE coupon_id = ? AND `$usageCustomerColumn` = ?");
        $usageSt->execute([(int)$coupon['id'], $customerId]);
        $customerUsage = (int)$usageSt->fetchColumn();
    }
    if ((int)($coupon['per_user_limit'] ?? 0) > 0 && $customerUsage >= (int)$coupon['per_user_limit']) throw new RuntimeException('Vous avez deja utilise ce coupon au maximum autorise.');
    if ((int)($coupon['target_customer_id'] ?? 0) > 0 && (int)$coupon['target_customer_id'] !== $customerId) throw new RuntimeException('Ce coupon est reserve a un autre client.');
    if ($subtotal < (float)($coupon['min_order_amount'] ?? 0)) throw new RuntimeException('Montant minimum du coupon non atteint.');
    $boutiqueId = (int)($coupon['boutique_id'] ?? 0);
    if ($boutiqueId > 0) {
        $eligible = false;
        foreach ($items as $item) {
            if ((int)($item['boutique_id'] ?? 0) === $boutiqueId) {
                $eligible = true;
                break;
            }
        }
        if (!$eligible) throw new RuntimeException('Ce coupon ne concerne pas les produits du live.');
    }
    $group = strtolower(nf_s($coupon['target_group'] ?? 'all'));
    if ($group === 'followers' && $boutiqueId > 0) {
        $follow = $pdo->prepare('SELECT 1 FROM follow WHERE id_follower = ? AND id_following = ? LIMIT 1');
        $follow->execute([$customerId, $boutiqueId]);
        if (!$follow->fetchColumn()) throw new RuntimeException('Ce coupon est reserve aux abonnes de la boutique.');
    }
    if ($group === 'birthday') {
        $birthday = $pdo->prepare('SELECT COALESCE(date_of_birth, birthday) FROM tbl_customer WHERE cust_id = ? LIMIT 1');
        $birthday->execute([$customerId]);
        $date = nf_s($birthday->fetchColumn());
        if ($date === '' || date('m-d', strtotime($date)) !== date('m-d')) throw new RuntimeException('Ce coupon est reserve a votre anniversaire.');
    }
    if ($group === 'new_customers') {
        $orders = $pdo->prepare("SELECT COUNT(*) FROM tbl_payment WHERE customer_id = ? AND payment_status IN ('Payé','Completed','Terminé')");
        $orders->execute([$customerId]);
        if ((int)$orders->fetchColumn() > 0) throw new RuntimeException('Ce coupon est reserve aux nouveaux clients.');
    }
    $discount = strtolower((string)($coupon['discount_type'] ?? 'fixed')) === 'percentage'
        ? $subtotal * ((float)($coupon['discount_value'] ?? 0) / 100)
        : (float)($coupon['discount_value'] ?? 0);
    $maxDiscount = (float)($coupon['max_discount'] ?? 0);
    if ($maxDiscount > 0) $discount = min($discount, $maxDiscount);
    $coupon['discount_applied'] = round(min($subtotal, max(0, $discount)), 2);
    return $coupon;
}

function lc_live_checkout_quote(PDO $pdo, int $customerId, array $item, string $couponCode = '', int $loyaltyPoints = 0): array {
    $items = [$item];
    $subtotal = lc_money((float)$item['unit_price'] * (int)$item['quantity']);
    $delivery = lc_delivery_quote($pdo, $customerId, $items);
    $coupon = null;
    $couponDiscount = 0.0;
    if ($couponCode !== '') {
        $coupon = lc_coupon($pdo, $couponCode, $customerId, $subtotal, $items);
        $couponDiscount = lc_money($coupon['discount_applied'] ?? 0);
    }
    $loyalty = (int)($item['boutique_id'] ?? 0) > 0
        ? nf_loyalty_preview($pdo, $customerId, (int)$item['boutique_id'], $subtotal, $loyaltyPoints)
        : ['boutique_id' => 0, 'available_points' => 0, 'points_to_use' => 0, 'discount_amount' => 0, 'points_per_currency' => 1];
    $loyaltyDiscount = lc_money($loyalty['discount_amount'] ?? 0);
    $shippingAmount = lc_money($delivery['amount'] ?? 0);
    $discountTotal = lc_money($couponDiscount + $loyaltyDiscount);
    $total = lc_money(max(0, $subtotal - $discountTotal) + $shippingAmount);
    return [
        'subtotal' => $subtotal,
        'currency' => strtoupper(lc_str($item['currency'] ?? 'CDF')) ?: 'CDF',
        'shipping' => $delivery,
        'shipping_amount' => $shippingAmount,
        'coupon' => $coupon ? [
            'id' => (int)($coupon['id'] ?? 0),
            'code' => $coupon['code'] ?? $coupon['coupon_code'] ?? $couponCode,
            'discount_amount' => $couponDiscount,
            'boutique_id' => (int)($coupon['boutique_id'] ?? 0),
            'target_group' => (string)($coupon['target_group'] ?? 'all'),
        ] : null,
        'loyalty' => $loyalty,
        'discount_total' => $discountTotal,
        'total' => $total,
    ];
}

function lc_live_options_from_input(array $input): array {
    $advanced = is_array($input['advanced_options'] ?? null) ? $input['advanced_options'] : [];
    $quality = lc_str($advanced['stream_quality'] ?? $input['stream_quality'] ?? 'adaptive');
    if (!in_array($quality, ['adaptive', 'hd', 'sd', 'audio_only'], true)) $quality = 'adaptive';
    return [
        'allow_comments' => lc_bool($advanced['allow_comments'] ?? $input['allow_comments'] ?? 1),
        'allow_reactions' => lc_bool($advanced['allow_reactions'] ?? $input['allow_reactions'] ?? 1),
        'moderation_enabled' => lc_bool($advanced['moderation_enabled'] ?? $input['moderation_enabled'] ?? 1),
        'allow_video_guests' => lc_bool($advanced['allow_video_guests'] ?? $input['allow_video_guests'] ?? 1),
        'coupons_enabled' => lc_bool($advanced['coupons_enabled'] ?? $input['coupons_enabled'] ?? 1),
        'flash_promotions_enabled' => lc_bool($advanced['flash_promotions_enabled'] ?? $input['flash_promotions_enabled'] ?? 1),
        'auto_recording' => lc_bool($advanced['auto_recording'] ?? $input['auto_recording'] ?? 1),
        'low_data_mode' => lc_bool($advanced['low_data_mode'] ?? $input['low_data_mode'] ?? 0),
        'stream_quality' => $quality,
    ];
}

function lc_resolve_boutique(PDO $pdo, int $customerId, int $requested = 0): array {
    if ($requested > 0) {
        $st = $pdo->prepare('SELECT id, nom_boutique, type_boutique FROM tbl_boutiques WHERE id = ? AND id_proprietaire = ? LIMIT 1');
        $st->execute([$requested, $customerId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if ($row) return $row;
    }
    $st = $pdo->prepare('SELECT id, nom_boutique, type_boutique FROM tbl_boutiques WHERE id_proprietaire = ? ORDER BY actif DESC, id DESC LIMIT 1');
    $st->execute([$customerId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) lc_json(['success' => false, 'error' => 'no_boutique'], 403);
    return $row;
}

function lc_live_owned(PDO $pdo, int $liveId, int $customerId): array {
    $st = $pdo->prepare('SELECT * FROM nouru_live_events WHERE id = ? AND owner_customer_id = ? LIMIT 1');
    $st->execute([$liveId, $customerId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) lc_json(['success' => false, 'error' => 'live_not_owned'], 403);
    return $row;
}

function lc_live_product_owned(PDO $pdo, int $liveProductId, int $customerId): array {
    $st = $pdo->prepare("
        SELECT lp.*, l.owner_customer_id
        FROM nouru_live_products lp
        INNER JOIN nouru_live_events l ON l.id = lp.live_id
        WHERE lp.id = ? AND l.owner_customer_id = ?
        LIMIT 1
    ");
    $st->execute([$liveProductId, $customerId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) lc_json(['success' => false, 'error' => 'live_product_not_owned'], 403);
    return $row;
}

function lc_products(PDO $pdo, int $liveId): array {
    $st = $pdo->prepare("
        SELECT lp.id AS live_product_id, lp.product_id, lp.sort_order, lp.price_live, lp.stock_live, lp.promo_price, lp.coupon_code, lp.is_pinned,
               p.p_name, p.p_current_price, p.p_old_price, p.p_qty, p.p_featured_photo,
               COALESCE(e.ecat_name, m.mcat_name, t.tcat_name, '') AS category
        FROM nouru_live_products lp
        INNER JOIN tbl_product p ON p.p_id = lp.product_id
        LEFT JOIN tbl_top_category t ON t.tcat_id = p.tcat_id
        LEFT JOIN tbl_mid_category m ON m.mcat_id = p.mcat_id
        LEFT JOIN tbl_end_category e ON e.ecat_id = p.ecat_id
        WHERE lp.live_id = ?
        ORDER BY lp.is_pinned DESC, lp.sort_order ASC, lp.id ASC
    ");
    $st->execute([$liveId]);
    $products = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
        $product = [
            'live_product_id' => (int)$r['live_product_id'],
            'id' => (int)$r['product_id'],
            'product_id' => (int)$r['product_id'],
            'title' => (string)$r['p_name'],
            'price' => (float)$r['p_current_price'],
            'old_price' => (float)$r['p_old_price'],
            'stock' => (int)$r['p_qty'],
            'category' => (string)($r['category'] ?? ''),
            'price_live' => $r['price_live'] !== null ? (float)$r['price_live'] : null,
            'stock_live' => $r['stock_live'] !== null ? (int)$r['stock_live'] : null,
            'promo_price' => $r['promo_price'] !== null ? (float)$r['promo_price'] : ($r['price_live'] !== null ? (float)$r['price_live'] : null),
            'coupon_code' => $r['coupon_code'] ?: null,
            'is_pinned' => (int)$r['is_pinned'] === 1,
            'image_url' => lc_asset_url($r['p_featured_photo'] ?? ''),
        ];
        $product['variants'] = lc_variant_rows($pdo, $product);
        $products[] = $product;
    }
    return $products;
}

function lc_product_variant_options(PDO $pdo, int $productId): array {
    $colors = [];
    $sizes = [];
    if (lc_column_exists($pdo, 'tbl_product_color', 'p_id')) {
        $st = $pdo->prepare("
            SELECT pc.color_id, COALESCE(c.color_name, CONCAT('Couleur ', pc.color_id)) AS color_name, COALESCE(c.color_code, '') AS color_code
            FROM tbl_product_color pc
            LEFT JOIN tbl_color c ON c.color_id = pc.color_id
            WHERE pc.p_id = ?
            ORDER BY color_name ASC
        ");
        $st->execute([$productId]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $colors[] = [
                'color_id' => (int)$row['color_id'],
                'color_name' => (string)$row['color_name'],
                'color_code' => (string)$row['color_code'],
            ];
        }
    }
    if (lc_column_exists($pdo, 'tbl_product_size', 'p_id')) {
        $st = $pdo->prepare("
            SELECT ps.size_id, COALESCE(s.size_name, CONCAT('Taille ', ps.size_id)) AS size_name
            FROM tbl_product_size ps
            LEFT JOIN tbl_size s ON s.size_id = ps.size_id
            WHERE ps.p_id = ?
            ORDER BY size_name ASC
        ");
        $st->execute([$productId]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $sizes[] = [
                'size_id' => (int)$row['size_id'],
                'size_name' => (string)$row['size_name'],
            ];
        }
    }
    return [$colors, $sizes];
}

function lc_variant_rows(PDO $pdo, array $liveProduct): array {
    $liveProductId = (int)$liveProduct['live_product_id'];
    $productId = (int)$liveProduct['product_id'];
    [$colors, $sizes] = lc_product_variant_options($pdo, $productId);

    $existing = [];
    $st = $pdo->prepare('SELECT color_id, size_id, stock_live, price_live, active FROM nouru_live_product_variants WHERE live_product_id = ?');
    $st->execute([$liveProductId]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
        $existing[(int)$row['color_id'] . ':' . (int)$row['size_id']] = $row;
    }

    $matrix = [];
    if ($colors && $sizes) {
        foreach ($colors as $color) {
            foreach ($sizes as $size) {
                $matrix[] = [$color, $size];
            }
        }
    } elseif ($colors) {
        foreach ($colors as $color) $matrix[] = [$color, ['size_id' => 0, 'size_name' => 'Standard']];
    } elseif ($sizes) {
        foreach ($sizes as $size) $matrix[] = [['color_id' => 0, 'color_name' => 'Standard', 'color_code' => ''], $size];
    } else {
        $matrix[] = [['color_id' => 0, 'color_name' => 'Standard', 'color_code' => ''], ['size_id' => 0, 'size_name' => 'Standard']];
    }

    $rows = [];
    foreach ($matrix as [$color, $size]) {
        $colorId = (int)$color['color_id'];
        $sizeId = (int)$size['size_id'];
        $key = $colorId . ':' . $sizeId;
        $saved = $existing[$key] ?? [];
        $rows[] = [
            'variant_key' => $key,
            'color_id' => $colorId,
            'color_name' => (string)$color['color_name'],
            'color_code' => (string)($color['color_code'] ?? ''),
            'size_id' => $sizeId,
            'size_name' => (string)$size['size_name'],
            'stock_live' => array_key_exists('stock_live', $saved) && $saved['stock_live'] !== null ? (int)$saved['stock_live'] : ($liveProduct['stock_live'] !== null ? (int)$liveProduct['stock_live'] : null),
            'price_live' => array_key_exists('price_live', $saved) && $saved['price_live'] !== null ? (float)$saved['price_live'] : ($liveProduct['price_live'] !== null ? (float)$liveProduct['price_live'] : null),
            'active' => array_key_exists('active', $saved) ? (int)$saved['active'] === 1 : true,
        ];
    }
    return $rows;
}

function lc_catalog_variant_rows(PDO $pdo, int $productId, int $limit = 80): array {
    [$colors, $sizes] = lc_product_variant_options($pdo, $productId);
    $matrix = [];
    if ($colors && $sizes) {
        foreach ($colors as $color) {
            foreach ($sizes as $size) {
                $matrix[] = [$color, $size];
            }
        }
    } elseif ($colors) {
        foreach ($colors as $color) $matrix[] = [$color, ['size_id' => 0, 'size_name' => 'Standard']];
    } elseif ($sizes) {
        foreach ($sizes as $size) $matrix[] = [['color_id' => 0, 'color_name' => 'Standard', 'color_code' => ''], $size];
    } else {
        return [];
    }
    $rows = [];
    foreach (array_slice($matrix, 0, max(1, $limit)) as [$color, $size]) {
        $colorId = (int)$color['color_id'];
        $sizeId = (int)$size['size_id'];
        $rows[] = [
            'variant_key' => $colorId . ':' . $sizeId,
            'color_id' => $colorId,
            'color_name' => (string)$color['color_name'],
            'color_code' => (string)($color['color_code'] ?? ''),
            'size_id' => $sizeId,
            'size_name' => (string)$size['size_name'],
            'stock_live' => null,
            'price_live' => null,
            'active' => true,
        ];
    }
    return $rows;
}

function lc_live_variants_payload(PDO $pdo, int $liveId): array {
    $st = $pdo->prepare("
        SELECT lp.id AS live_product_id, lp.live_id, lp.product_id, lp.price_live, lp.stock_live, lp.promo_price, lp.coupon_code, lp.is_pinned,
               p.p_name, p.p_current_price, p.p_old_price, p.p_qty, p.p_featured_photo
        FROM nouru_live_products lp
        INNER JOIN tbl_product p ON p.p_id = lp.product_id
        WHERE lp.live_id = ?
        ORDER BY lp.is_pinned DESC, lp.sort_order ASC, lp.id ASC
    ");
    $st->execute([$liveId]);
    $products = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
        $liveProduct = [
            'live_product_id' => (int)$row['live_product_id'],
            'product_id' => (int)$row['product_id'],
            'title' => (string)$row['p_name'],
            'image_url' => lc_asset_url($row['p_featured_photo'] ?? ''),
            'base_price' => (float)$row['p_current_price'],
            'old_price' => (float)$row['p_old_price'],
            'base_stock' => (int)$row['p_qty'],
            'price_live' => $row['price_live'] !== null ? (float)$row['price_live'] : ($row['promo_price'] !== null ? (float)$row['promo_price'] : null),
            'stock_live' => $row['stock_live'] !== null ? (int)$row['stock_live'] : null,
            'coupon_code' => $row['coupon_code'] ?: null,
            'is_pinned' => (int)$row['is_pinned'] === 1,
        ];
        $liveProduct['variants'] = lc_variant_rows($pdo, $liveProduct);
        $products[] = $liveProduct;
    }
    return $products;
}

function lc_comments(PDO $pdo, int $liveId, int $limit = 50): array {
    $st = $pdo->prepare("
        SELECT c.id, c.user_id, c.message, c.created_at, cu.cust_name, cu.photo_profil,
               CASE WHEN c.user_id = l.owner_customer_id THEN 'Fournisseur' ELSE 'Client' END AS role
        FROM nouru_live_comments c
        INNER JOIN nouru_live_events l ON l.id = c.live_id
        LEFT JOIN tbl_customer cu ON cu.cust_id = c.user_id
        WHERE c.live_id = ? AND c.status = 'visible'
        ORDER BY c.id DESC
        LIMIT " . max(1, min(100, $limit))
    );
    $st->execute([$liveId]);
    $rows = array_reverse($st->fetchAll(PDO::FETCH_ASSOC) ?: []);
    return array_map(static function ($r) {
        return [
            'id' => (string)$r['id'],
            'user_id' => (int)$r['user_id'],
            'user' => (string)($r['cust_name'] ?: 'Client'),
            'message' => (string)$r['message'],
            'created_at' => (string)$r['created_at'],
            'avatar_url' => lc_asset_url($r['photo_profil'] ?? ''),
            'role' => (string)($r['role'] ?? 'Client'),
            'badge' => (string)($r['role'] ?? 'Client'),
        ];
    }, $rows);
}

function lc_stats(PDO $pdo, int $liveId): array {
    $viewers = $pdo->prepare("SELECT COUNT(*) FROM nouru_live_viewers WHERE live_id = ? AND last_seen >= (NOW() - INTERVAL 45 SECOND) AND left_at IS NULL");
    $viewers->execute([$liveId]);
    $likes = $pdo->prepare("SELECT COUNT(*) FROM nouru_live_reactions WHERE live_id = ?");
    $likes->execute([$liveId]);
    $comments = $pdo->prepare("SELECT COUNT(*) FROM nouru_live_comments WHERE live_id = ? AND status = 'visible'");
    $comments->execute([$liveId]);
    $activity = ['share' => 0, 'cart_add' => 0, 'product_click' => 0, 'coupon_used' => 0, 'purchase' => 0, 'follow' => 0];
    $revenue = 0.0;
    try {
        $events = $pdo->prepare("SELECT event_type, COUNT(*) AS total, COALESCE(SUM(value),0) AS value_sum FROM nouru_live_activity WHERE live_id = ? GROUP BY event_type");
        $events->execute([$liveId]);
        foreach ($events->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $type = (string)$row['event_type'];
            if (array_key_exists($type, $activity)) $activity[$type] = (int)$row['total'];
            if ($type === 'purchase') $revenue = (float)$row['value_sum'];
        }
    } catch (Throwable $e) {
        // Older databases simply return the core counters.
    }
    return [
        'viewers' => (int)$viewers->fetchColumn(),
        'likes' => (int)$likes->fetchColumn(),
        'comments' => (int)$comments->fetchColumn(),
        'sales' => (float)$revenue,
        'orders' => (int)$activity['purchase'],
        'conversion_rate' => 0,
        'revenue' => (float)$revenue,
        'shares' => (int)$activity['share'],
        'cart_adds' => (int)$activity['cart_add'],
        'product_clicks' => (int)$activity['product_click'],
        'coupons_used' => (int)$activity['coupon_used'],
        'follows' => (int)$activity['follow'],
    ];
}

function lc_interventions(PDO $pdo, int $liveId): array {
    try {
        $st = $pdo->prepare("
            SELECT i.id, i.live_id, i.requester_user_id, i.status, i.created_at, i.updated_at,
                   cu.cust_name, cu.photo_profil
            FROM nouru_live_interventions i
            LEFT JOIN tbl_customer cu ON cu.cust_id = i.requester_user_id
            WHERE i.live_id = ?
            ORDER BY FIELD(i.status,'accepted','pending','waiting','refused','removed'), i.updated_at DESC
            LIMIT 30
        ");
        $st->execute([$liveId]);
        return array_map(static function ($r) {
            return [
                'id' => (int)$r['id'],
                'live_id' => (int)$r['live_id'],
                'requester_user_id' => (int)$r['requester_user_id'],
                'requester_name' => (string)($r['cust_name'] ?: 'Spectateur'),
                'avatar_url' => lc_asset_url($r['photo_profil'] ?? ''),
                'status' => (string)$r['status'],
                'created_at' => (string)$r['created_at'],
                'updated_at' => (string)$r['updated_at'],
            ];
        }, $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
    } catch (Throwable $e) {
        return [];
    }
}

function lc_live_clips(PDO $pdo, int $liveId = 0): array {
    $where = $liveId > 0 ? 'WHERE c.live_id = ?' : '';
    $st = $pdo->prepare("
        SELECT c.*
        FROM nouru_live_clips c
        $where
        ORDER BY c.created_at DESC
        LIMIT 80
    ");
    $st->execute($liveId > 0 ? [$liveId] : []);
    return array_map(static function ($r) {
        return [
            'id' => (int)$r['id'],
            'live_id' => (int)$r['live_id'],
            'creator_user_id' => $r['creator_user_id'] !== null ? (int)$r['creator_user_id'] : null,
            'title' => (string)$r['title'],
            'clip_url' => (string)($r['clip_url'] ?? ''),
            'replay_url' => (string)($r['replay_url'] ?? ''),
            'start_offset_seconds' => (int)$r['start_offset_seconds'],
            'duration_seconds' => (int)$r['duration_seconds'],
            'created_at' => (string)$r['created_at'],
        ];
    }, $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
}

function lc_live_drops(PDO $pdo, int $liveId): array {
    $st = $pdo->prepare("
        SELECT *
        FROM nouru_live_flash_drops
        WHERE live_id = ?
        ORDER BY FIELD(status,'active','scheduled','ended'), created_at DESC
        LIMIT 30
    ");
    $st->execute([$liveId]);
    return array_map(static function ($r) {
        return [
            'id' => (int)$r['id'],
            'live_id' => (int)$r['live_id'],
            'product_id' => $r['product_id'] !== null ? (int)$r['product_id'] : null,
            'coupon_code' => $r['coupon_code'] ?: null,
            'discount_label' => (string)$r['discount_label'],
            'starts_at' => (string)$r['starts_at'],
            'ends_at' => (string)($r['ends_at'] ?? ''),
            'status' => (string)$r['status'],
            'created_at' => (string)$r['created_at'],
        ];
    }, $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
}

function lc_live_payload(PDO $pdo, array $row): array {
    $liveId = (int)$row['id'];
    $stats = lc_stats($pdo, $liveId);
    return [
        'id' => $liveId,
        'boutique_id' => (int)$row['boutique_id'],
        'owner_customer_id' => (int)$row['owner_customer_id'],
        'title' => (string)$row['title'],
        'description' => (string)($row['description'] ?? ''),
        'category' => (string)($row['category'] ?? ''),
        'cover_url' => lc_asset_url($row['cover_url'] ?? ''),
        'visibility' => (string)$row['visibility'],
        'status' => (string)$row['status'],
        'scheduled_start' => $row['scheduled_start'],
        'estimated_duration_minutes' => (int)$row['estimated_duration_minutes'],
        'started_at' => $row['started_at'],
        'ended_at' => $row['ended_at'],
        'stream_provider' => (string)$row['stream_provider'],
        'stream_room' => (string)($row['stream_room'] ?? ''),
        'stream_url' => (string)($row['stream_url'] ?? ''),
        'playback_url' => (string)($row['playback_url'] ?? ''),
        'ingest_url' => (string)($row['ingest_url'] ?? ''),
        'replay_url' => (string)($row['replay_url'] ?? ''),
        'record_replay' => (int)$row['record_replay'] === 1,
        'notify_followers' => (int)$row['notify_followers'] === 1,
        'is_active' => (int)$row['is_active'] === 1,
        'pinned_product_id' => $row['pinned_product_id'] !== null ? (int)$row['pinned_product_id'] : null,
        'advanced_options' => [
            'allow_comments' => (int)($row['allow_comments'] ?? 1) === 1,
            'allow_reactions' => (int)($row['allow_reactions'] ?? 1) === 1,
            'moderation_enabled' => (int)($row['moderation_enabled'] ?? 1) === 1,
            'allow_video_guests' => (int)($row['allow_video_guests'] ?? 1) === 1,
            'coupons_enabled' => (int)($row['coupons_enabled'] ?? 1) === 1,
            'flash_promotions_enabled' => (int)($row['flash_promotions_enabled'] ?? 1) === 1,
            'auto_recording' => (int)($row['auto_recording'] ?? 1) === 1,
            'low_data_mode' => (int)($row['low_data_mode'] ?? 0) === 1,
            'stream_quality' => (string)($row['stream_quality'] ?? 'adaptive'),
        ],
        'intervention_requests' => lc_interventions($pdo, $liveId),
        'clips' => lc_live_clips($pdo, $liveId),
        'flash_drops' => lc_live_drops($pdo, $liveId),
        'products' => lc_products($pdo, $liveId),
        'comments' => lc_comments($pdo, $liveId, 30),
        'stats' => $stats,
        'created_at' => $row['created_at'],
        'updated_at' => $row['updated_at'],
    ];
}

try {
    lc_require_schema($pdo);
    $input = lc_input();
    $action = lc_str($input['action'] ?? 'list');

    if ($action === 'list') {
        $status = lc_str($input['status'] ?? '');
        $mine = !empty($input['mine']);
        $includeInactive = $mine && !empty($input['include_inactive']);
        $params = [];
        $where = [];
        if (!$includeInactive) $where[] = 'l.is_active = 1';
        if ($status !== '') {
            $where[] = 'l.status = ?';
            $params[] = $status;
        } elseif ($mine) {
            $where[] = "l.status IN ('draft','scheduled','live','ended','cancelled')";
        } else {
            $where[] = "l.status IN ('scheduled','live','ended')";
        }
        if ($mine) {
            $uid = lc_require_user();
            $where[] = 'l.owner_customer_id = ?';
            $params[] = $uid;
        } else {
            $where[] = "l.visibility = 'public'";
        }
        if (!$where) $where[] = '1 = 1';
        $sql = "SELECT l.* FROM nouru_live_events l WHERE " . implode(' AND ', $where) . " ORDER BY FIELD(l.status,'live','scheduled','draft','ended','cancelled'), COALESCE(l.started_at,l.scheduled_start,l.created_at) DESC LIMIT 80";
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $lives = array_map(fn($r) => lc_live_payload($pdo, $r), $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
        lc_json(['success' => true, 'lives' => $lives]);
    }

    if ($action === 'detail') {
        $liveId = (int)($input['live_id'] ?? 0);
        if ($liveId <= 0) lc_json(['success' => false, 'error' => 'missing_live_id'], 400);
        $st = $pdo->prepare('SELECT * FROM nouru_live_events WHERE id = ? LIMIT 1');
        $st->execute([$liveId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) lc_json(['success' => false, 'error' => 'live_not_found'], 404);
        lc_json(['success' => true, 'live' => lc_live_payload($pdo, $row)]);
    }

    if ($action === 'live_variants') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        if ($liveId <= 0) lc_json(['success' => false, 'error' => 'missing_live_id'], 400);
        $live = lc_live_owned($pdo, $liveId, $uid);
        lc_json([
            'success' => true,
            'live_id' => $liveId,
            'title' => (string)$live['title'],
            'products' => lc_live_variants_payload($pdo, $liveId),
        ]);
    }

    if ($action === 'save_live_variants') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        if ($liveId <= 0) lc_json(['success' => false, 'error' => 'missing_live_id'], 400);
        lc_live_owned($pdo, $liveId, $uid);
        $products = is_array($input['products'] ?? null) ? $input['products'] : [];
        $updatedNames = [];
        $pdo->beginTransaction();
        try {
            foreach ($products as $product) {
                if (!is_array($product)) continue;
                $liveProductId = (int)($product['live_product_id'] ?? 0);
                if ($liveProductId <= 0) continue;
                $owned = lc_live_product_owned($pdo, $liveProductId, $uid);
                if ((int)$owned['live_id'] !== $liveId) continue;
                $priceRaw = $product['price_live'] ?? null;
                $stockRaw = $product['stock_live'] ?? null;
                $price = ($priceRaw === null || $priceRaw === '') ? null : lc_money($priceRaw);
                $stock = ($stockRaw === null || $stockRaw === '') ? null : max(0, (int)$stockRaw);
                $couponCode = mb_strtoupper(mb_substr(preg_replace('/[^A-Z0-9_-]/i', '', lc_str($product['coupon_code'] ?? '')), 0, 60));
                $couponCode = $couponCode !== '' ? $couponCode : null;
                $pdo->prepare('UPDATE nouru_live_products SET price_live = ?, stock_live = ?, promo_price = ?, coupon_code = ? WHERE id = ? AND live_id = ?')
                    ->execute([$price, $stock, $price, $couponCode, $liveProductId, $liveId]);
                $info = lc_live_product_info($pdo, $liveId, 0, $liveProductId);
                if ($info) $updatedNames[] = (string)$info['p_name'];

                $variants = is_array($product['variants'] ?? null) ? $product['variants'] : [];
                foreach ($variants as $variant) {
                    if (!is_array($variant)) continue;
                    $colorId = max(0, (int)($variant['color_id'] ?? 0));
                    $sizeId = max(0, (int)($variant['size_id'] ?? 0));
                    $variantPriceRaw = $variant['price_live'] ?? null;
                    $variantStockRaw = $variant['stock_live'] ?? null;
                    $variantPrice = ($variantPriceRaw === null || $variantPriceRaw === '') ? null : lc_money($variantPriceRaw);
                    $variantStock = ($variantStockRaw === null || $variantStockRaw === '') ? null : max(0, (int)$variantStockRaw);
                    $active = lc_bool($variant['active'] ?? 1);
                    $pdo->prepare("
                        INSERT INTO nouru_live_product_variants
                            (live_product_id, live_id, product_id, color_id, size_id, stock_live, price_live, active)
                        VALUES (?,?,?,?,?,?,?,?)
                        ON DUPLICATE KEY UPDATE
                            stock_live = VALUES(stock_live),
                            price_live = VALUES(price_live),
                            active = VALUES(active),
                            updated_at = NOW()
                    ")->execute([
                        $liveProductId,
                        $liveId,
                        (int)$owned['product_id'],
                        $colorId,
                        $sizeId,
                        $variantStock,
                        $variantPrice,
                        $active,
                    ]);
                }
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        if ($updatedNames) {
            $label = implode(', ', array_slice(array_unique($updatedNames), 0, 2));
            lc_insert_live_message($pdo, $liveId, $uid, "Le fournisseur a mis a jour " . $label . " pendant le live.");
        }
        lc_json([
            'success' => true,
            'products' => lc_live_variants_payload($pdo, $liveId),
            'stats' => lc_stats($pdo, $liveId),
            'comments' => lc_comments($pdo, $liveId, 50),
        ]);
    }

    if ($action === 'remove_live_product') {
        $uid = lc_require_user();
        $liveProductId = (int)($input['live_product_id'] ?? 0);
        $liveId = (int)($input['live_id'] ?? 0);
        $productId = (int)($input['product_id'] ?? 0);
        if ($liveProductId <= 0 && ($liveId <= 0 || $productId <= 0)) {
            lc_json(['success' => false, 'error' => 'missing_live_product'], 400);
        }
        if ($liveProductId > 0) {
            $owned = lc_live_product_owned($pdo, $liveProductId, $uid);
            $liveId = (int)$owned['live_id'];
            $productId = (int)$owned['product_id'];
        } else {
            lc_live_owned($pdo, $liveId, $uid);
            $st = $pdo->prepare('SELECT id FROM nouru_live_products WHERE live_id = ? AND product_id = ? LIMIT 1');
            $st->execute([$liveId, $productId]);
            $liveProductId = (int)$st->fetchColumn();
            if ($liveProductId <= 0) lc_json(['success' => false, 'error' => 'live_product_not_found'], 404);
        }
        $pdo->prepare('DELETE FROM nouru_live_product_variants WHERE live_product_id = ?')->execute([$liveProductId]);
        $pdo->prepare('DELETE FROM nouru_live_products WHERE id = ?')->execute([$liveProductId]);
        $pdo->prepare('UPDATE nouru_live_events SET pinned_product_id = NULL WHERE id = ? AND pinned_product_id = ?')->execute([$liveId, $productId]);
        lc_json(['success' => true, 'live_id' => $liveId, 'live_product_id' => $liveProductId, 'products' => lc_live_variants_payload($pdo, $liveId)]);
    }

    if ($action === 'vendor_products') {
        $uid = lc_require_user();
        $boutique = lc_resolve_boutique($pdo, $uid, (int)($input['boutique_id'] ?? 0));
        $activeExpr = lc_column_exists($pdo, 'tbl_product', 'p_is_active') ? 'p.p_is_active' : (lc_column_exists($pdo, 'tbl_product', 'actif') ? 'p.actif' : '1');
        $activeOnly = !empty($input['active_only']);
        $includeVariants = !array_key_exists('include_variants', $input) || !empty($input['include_variants']);
        $limit = max(50, min(2000, (int)($input['limit'] ?? 1000)));
        $ownerWhere = ['p.nom_boutique = ?'];
        $params = [$boutique['nom_boutique']];
        foreach (['boutique_id', 'id_boutique', 'shop_id'] as $shopColumn) {
            if (lc_column_exists($pdo, 'tbl_product', $shopColumn)) {
                $ownerWhere[] = "p.`$shopColumn` = ?";
                $params[] = (int)$boutique['id'];
            }
        }
        foreach (['id_proprietaire', 'proprietaire', 'seller_id', 'customer_id'] as $ownerColumn) {
            if (lc_column_exists($pdo, 'tbl_product', $ownerColumn)) {
                $ownerWhere[] = "p.`$ownerColumn` = ?";
                $params[] = $uid;
            }
        }
        $where = ['(' . implode(' OR ', $ownerWhere) . ')'];
        if ($activeOnly) $where[] = "$activeExpr = 1";
        $st = $pdo->prepare("
            SELECT p.p_id, p.p_name, p.p_current_price, p.p_old_price, p.p_qty, p.p_featured_photo,
                   COALESCE(e.ecat_name, m.mcat_name, t.tcat_name, '') AS category,
                   $activeExpr AS is_active
            FROM tbl_product p
            LEFT JOIN tbl_top_category t ON t.tcat_id = p.tcat_id
            LEFT JOIN tbl_mid_category m ON m.mcat_id = p.mcat_id
            LEFT JOIN tbl_end_category e ON e.ecat_id = p.ecat_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY is_active DESC, p.p_id DESC
            LIMIT $limit
        ");
        $st->execute($params);
        $products = array_map(function ($r) use ($pdo, $includeVariants) {
            $variants = $includeVariants ? lc_catalog_variant_rows($pdo, (int)$r['p_id']) : [];
            $summaryLabels = array_values(array_unique(array_filter(array_map(static function ($variant) {
                $label = trim(($variant['color_name'] ?? '') . ' ' . ($variant['size_name'] ?? ''));
                return $label === 'Standard Standard' ? '' : $label;
            }, array_slice($variants, 0, 3)))));
            return [
                'id' => (int)$r['p_id'],
                'title' => (string)$r['p_name'],
                'price' => (float)$r['p_current_price'],
                'old_price' => (float)$r['p_old_price'],
                'stock' => (int)$r['p_qty'],
                'category' => (string)($r['category'] ?? ''),
                'is_active' => (int)($r['is_active'] ?? 1) === 1,
                'variants_count' => count($variants),
                'variant_summary' => $summaryLabels ? implode(' · ', $summaryLabels) : '',
                'variants' => $variants,
                'image_url' => lc_asset_url($r['p_featured_photo'] ?? ''),
            ];
        }, $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
        lc_json(['success' => true, 'products' => $products, 'boutique_id' => (int)$boutique['id']]);
    }

    if ($action === 'save_live') {
        $uid = lc_require_user();
        $boutique = lc_resolve_boutique($pdo, $uid, (int)($input['boutique_id'] ?? 0));
        $title = mb_substr(lc_str($input['title'] ?? ''), 0, 160);
        if ($title === '') lc_json(['success' => false, 'error' => 'missing_title'], 400);
        $liveId = (int)($input['live_id'] ?? 0);
        $visibility = lc_str($input['visibility'] ?? 'public') === 'private' ? 'private' : 'public';
        $status = lc_str($input['status'] ?? 'scheduled');
        if (!in_array($status, ['draft','scheduled','live'], true)) $status = 'scheduled';
        $scheduled = lc_str($input['scheduled_start'] ?? '');
        $scheduledSql = $scheduled !== '' ? $scheduled : null;
        $duration = max(5, min(600, (int)($input['estimated_duration_minutes'] ?? 45)));
        $recordReplay = !empty($input['record_replay']) ? 1 : 0;
        $notifyFollowers = !empty($input['notify_followers']) ? 1 : 0;
        $liveOptions = lc_live_options_from_input($input);
        $productIds = array_values(array_unique(array_filter(array_map('intval', (array)($input['product_ids'] ?? [])))));

        if ($liveId > 0) {
            lc_live_owned($pdo, $liveId, $uid);
            $st = $pdo->prepare("UPDATE nouru_live_events SET title=?, description=?, category=?, cover_url=?, visibility=?, status=?, scheduled_start=?, estimated_duration_minutes=?, record_replay=?, notify_followers=?, allow_comments=?, allow_reactions=?, moderation_enabled=?, allow_video_guests=?, coupons_enabled=?, flash_promotions_enabled=?, auto_recording=?, low_data_mode=?, stream_quality=? WHERE id=?");
            $st->execute([
                $title,
                lc_str($input['description'] ?? ''),
                lc_str($input['category'] ?? ''),
                lc_str($input['cover_url'] ?? ''),
                $visibility,
                $status,
                $scheduledSql,
                $duration,
                $recordReplay,
                $notifyFollowers,
                $liveOptions['allow_comments'],
                $liveOptions['allow_reactions'],
                $liveOptions['moderation_enabled'],
                $liveOptions['allow_video_guests'],
                $liveOptions['coupons_enabled'],
                $liveOptions['flash_promotions_enabled'],
                $liveOptions['auto_recording'],
                $liveOptions['low_data_mode'],
                $liveOptions['stream_quality'],
                $liveId,
            ]);
        } else {
            $room = 'nouru-live-' . strtolower(bin2hex(random_bytes(4)));
            $st = $pdo->prepare("INSERT INTO nouru_live_events (boutique_id, owner_customer_id, title, description, category, cover_url, visibility, status, scheduled_start, estimated_duration_minutes, stream_room, stream_url, playback_url, ingest_url, stream_key_hash, record_replay, notify_followers, allow_comments, allow_reactions, moderation_enabled, allow_video_guests, coupons_enabled, flash_promotions_enabled, auto_recording, low_data_mode, stream_quality) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $streamKey = bin2hex(random_bytes(18));
            $st->execute([
                (int)$boutique['id'],
                $uid,
                $title,
                lc_str($input['description'] ?? ''),
                lc_str($input['category'] ?? ''),
                lc_str($input['cover_url'] ?? ''),
                $visibility,
                $status,
                $scheduledSql,
                $duration,
                $room,
                lc_str(getenv('EXPO_PUBLIC_LIVEKIT_URL') ?: ''),
                '',
                '',
                hash('sha256', $streamKey),
                $recordReplay,
                $notifyFollowers,
                $liveOptions['allow_comments'],
                $liveOptions['allow_reactions'],
                $liveOptions['moderation_enabled'],
                $liveOptions['allow_video_guests'],
                $liveOptions['coupons_enabled'],
                $liveOptions['flash_promotions_enabled'],
                $liveOptions['auto_recording'],
                $liveOptions['low_data_mode'],
                $liveOptions['stream_quality'],
            ]);
            $liveId = (int)$pdo->lastInsertId();
        }

        $sort = 0;
        $keptProductIds = [];
        foreach ($productIds as $pid) {
            $ownerWhere = ['nom_boutique = ?'];
            $ownerParams = [$pid, $boutique['nom_boutique']];
            foreach (['boutique_id', 'id_boutique', 'shop_id'] as $shopColumn) {
                if (lc_column_exists($pdo, 'tbl_product', $shopColumn)) {
                    $ownerWhere[] = "`$shopColumn` = ?";
                    $ownerParams[] = (int)$boutique['id'];
                }
            }
            foreach (['id_proprietaire', 'proprietaire', 'seller_id', 'customer_id'] as $ownerColumn) {
                if (lc_column_exists($pdo, 'tbl_product', $ownerColumn)) {
                    $ownerWhere[] = "`$ownerColumn` = ?";
                    $ownerParams[] = $uid;
                }
            }
            $own = $pdo->prepare('SELECT p_id FROM tbl_product WHERE p_id = ? AND (' . implode(' OR ', $ownerWhere) . ') LIMIT 1');
            $own->execute($ownerParams);
            if (!$own->fetchColumn()) continue;
            $keptProductIds[] = $pid;
            $pdo->prepare('
                INSERT INTO nouru_live_products (live_id, product_id, sort_order)
                VALUES (?,?,?)
                ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order)
            ')->execute([$liveId, $pid, $sort++]);
        }
        if ($keptProductIds) {
            $placeholders = implode(',', array_fill(0, count($keptProductIds), '?'));
            $params = array_merge([$liveId], $keptProductIds);
            $pdo->prepare("DELETE FROM nouru_live_product_variants WHERE live_id = ? AND product_id NOT IN ($placeholders)")->execute($params);
            $pdo->prepare("DELETE FROM nouru_live_products WHERE live_id = ? AND product_id NOT IN ($placeholders)")->execute($params);
        } else {
            $pdo->prepare('DELETE FROM nouru_live_product_variants WHERE live_id = ?')->execute([$liveId]);
            $pdo->prepare('DELETE FROM nouru_live_products WHERE live_id = ?')->execute([$liveId]);
        }

        $st = $pdo->prepare('SELECT * FROM nouru_live_events WHERE id = ? LIMIT 1');
        $st->execute([$liveId]);
        lc_json(['success' => true, 'live' => lc_live_payload($pdo, $st->fetch(PDO::FETCH_ASSOC))]);
    }

    if ($action === 'save_options') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        if ($liveId <= 0) lc_json(['success' => false, 'error' => 'missing_live_id'], 400);
        lc_live_owned($pdo, $liveId, $uid);
        $liveOptions = lc_live_options_from_input($input);
        $pdo->prepare("UPDATE nouru_live_events SET allow_comments=?, allow_reactions=?, moderation_enabled=?, allow_video_guests=?, coupons_enabled=?, flash_promotions_enabled=?, auto_recording=?, low_data_mode=?, stream_quality=? WHERE id=?")
            ->execute([
                $liveOptions['allow_comments'],
                $liveOptions['allow_reactions'],
                $liveOptions['moderation_enabled'],
                $liveOptions['allow_video_guests'],
                $liveOptions['coupons_enabled'],
                $liveOptions['flash_promotions_enabled'],
                $liveOptions['auto_recording'],
                $liveOptions['low_data_mode'],
                $liveOptions['stream_quality'],
                $liveId,
            ]);
        $st = $pdo->prepare('SELECT * FROM nouru_live_events WHERE id = ? LIMIT 1');
        $st->execute([$liveId]);
        lc_json(['success' => true, 'live' => lc_live_payload($pdo, $st->fetch(PDO::FETCH_ASSOC))]);
    }

    if ($action === 'start') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        $row = lc_live_owned($pdo, $liveId, $uid);
        $room = $row['stream_room'] ?: ('nouru-live-' . $liveId);
        $pdo->prepare("UPDATE nouru_live_events SET status='live', started_at=COALESCE(started_at,NOW()), stream_room=? WHERE id=?")->execute([$room, $liveId]);
        $st = $pdo->prepare('SELECT * FROM nouru_live_events WHERE id = ? LIMIT 1');
        $st->execute([$liveId]);
        lc_json(['success' => true, 'live' => lc_live_payload($pdo, $st->fetch(PDO::FETCH_ASSOC)), 'stream' => [
            'provider' => 'livekit',
            'room' => $room,
            'ws_url' => getenv('EXPO_PUBLIC_LIVEKIT_URL') ?: '',
            'reconnect' => true,
            'low_latency' => true,
        ]]);
    }

    if ($action === 'end') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        lc_live_owned($pdo, $liveId, $uid);
        $replay = lc_str($input['replay_url'] ?? '');
        $pdo->prepare("UPDATE nouru_live_events SET status='ended', ended_at=NOW(), replay_url=? WHERE id=?")->execute([$replay, $liveId]);
        lc_json(['success' => true, 'stats' => lc_stats($pdo, $liveId)]);
    }

    if ($action === 'set_active') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        lc_live_owned($pdo, $liveId, $uid);
        $active = !empty($input['active']) ? 1 : 0;
        $pdo->prepare('UPDATE nouru_live_events SET is_active = ? WHERE id = ?')->execute([$active, $liveId]);
        $st = $pdo->prepare('SELECT * FROM nouru_live_events WHERE id = ? LIMIT 1');
        $st->execute([$liveId]);
        lc_json(['success' => true, 'live' => lc_live_payload($pdo, $st->fetch(PDO::FETCH_ASSOC))]);
    }

    if ($action === 'delete_live' || $action === 'delete') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        lc_live_owned($pdo, $liveId, $uid);
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM nouru_live_product_variants WHERE live_id = ?')->execute([$liveId]);
            $pdo->prepare('DELETE FROM nouru_live_products WHERE live_id = ?')->execute([$liveId]);
            $pdo->prepare('DELETE FROM nouru_live_comments WHERE live_id = ?')->execute([$liveId]);
            $pdo->prepare('DELETE FROM nouru_live_reactions WHERE live_id = ?')->execute([$liveId]);
            $pdo->prepare('DELETE FROM nouru_live_viewers WHERE live_id = ?')->execute([$liveId]);
            $pdo->prepare('DELETE FROM nouru_live_moderation WHERE live_id = ?')->execute([$liveId]);
            $pdo->prepare('DELETE FROM nouru_live_interventions WHERE live_id = ?')->execute([$liveId]);
            $pdo->prepare('DELETE FROM nouru_live_activity WHERE live_id = ?')->execute([$liveId]);
            $pdo->prepare('DELETE FROM nouru_live_clips WHERE live_id = ?')->execute([$liveId]);
            $pdo->prepare('DELETE FROM nouru_live_flash_drops WHERE live_id = ?')->execute([$liveId]);
            $pdo->prepare('DELETE FROM nouru_live_effects WHERE live_id = ?')->execute([$liveId]);
            $pdo->prepare('DELETE FROM nouru_live_events WHERE id = ? AND owner_customer_id = ?')->execute([$liveId, $uid]);
            $pdo->commit();
            lc_json(['success' => true, 'live_id' => $liveId]);
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    if ($action === 'viewer_ping') {
        $liveId = (int)($input['live_id'] ?? 0);
        if ($liveId <= 0) lc_json(['success' => false, 'error' => 'missing_live_id'], 400);
        $sessionKey = lc_str($input['session_key'] ?? '');
        if ($sessionKey === '') $sessionKey = session_id() ?: bin2hex(random_bytes(8));
        $uid = lc_user_id() ?: null;
        $st = $pdo->prepare("INSERT INTO nouru_live_viewers (live_id, session_key, user_id, last_seen) VALUES (?,?,?,NOW()) ON DUPLICATE KEY UPDATE user_id=VALUES(user_id), last_seen=NOW(), left_at=NULL");
        $st->execute([$liveId, $sessionKey, $uid]);
        lc_json(['success' => true, 'session_key' => $sessionKey, 'stats' => lc_stats($pdo, $liveId), 'intervention_requests' => lc_interventions($pdo, $liveId)]);
    }

    if ($action === 'comment') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        $message = mb_substr(lc_str($input['message'] ?? ''), 0, 500);
        if ($liveId <= 0 || $message === '') lc_json(['success' => false, 'error' => 'invalid_comment'], 400);
        $banned = $pdo->prepare("SELECT COUNT(*) FROM nouru_live_moderation WHERE live_id=? AND target_user_id=? AND action='ban'");
        $banned->execute([$liveId, $uid]);
        if ((int)$banned->fetchColumn() > 0) lc_json(['success' => false, 'error' => 'user_banned'], 403);
        $spam = $pdo->prepare("SELECT COUNT(*) FROM nouru_live_comments WHERE live_id=? AND user_id=? AND created_at >= (NOW() - INTERVAL 10 SECOND)");
        $spam->execute([$liveId, $uid]);
        if ((int)$spam->fetchColumn() >= 4) lc_json(['success' => false, 'error' => 'rate_limited'], 429);
        $moderation = lc_ai_moderate_text($message);
        if (!$moderation['allowed']) {
            $pdo->prepare("INSERT INTO nouru_live_comments (live_id, user_id, message, status) VALUES (?,?,?,'spam')")->execute([$liveId, $uid, $message]);
            lc_json([
                'success' => false,
                'error' => 'ai_moderation_blocked',
                'flagged_words' => $moderation['flagged_words'],
                'comments' => lc_comments($pdo, $liveId, 50),
                'stats' => lc_stats($pdo, $liveId),
                'intervention_requests' => lc_interventions($pdo, $liveId),
            ], 422);
        }
        $pdo->prepare('INSERT INTO nouru_live_comments (live_id, user_id, message) VALUES (?,?,?)')->execute([$liveId, $uid, $message]);
        lc_json(['success' => true, 'comments' => lc_comments($pdo, $liveId, 50), 'stats' => lc_stats($pdo, $liveId), 'intervention_requests' => lc_interventions($pdo, $liveId)]);
    }

    if ($action === 'react') {
        $liveId = (int)($input['live_id'] ?? 0);
        if ($liveId <= 0) lc_json(['success' => false, 'error' => 'missing_live_id'], 400);
        $reaction = preg_replace('/[^a-z0-9_:-]/i', '', lc_str($input['reaction'] ?? 'like')) ?: 'like';
        $uid = lc_user_id();
        $pdo->prepare('INSERT INTO nouru_live_reactions (live_id, user_id, reaction) VALUES (?,?,?)')->execute([$liveId, $uid ?: null, $reaction]);
        if ($uid > 0) {
            lc_insert_live_message($pdo, $liveId, $uid, lc_customer_name($pdo, $uid) . " a aime le live.");
        }
        lc_json(['success' => true, 'stats' => lc_stats($pdo, $liveId), 'comments' => lc_comments($pdo, $liveId, 50), 'intervention_requests' => lc_interventions($pdo, $liveId)]);
    }

    if ($action === 'pin_product') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        $productId = (int)($input['product_id'] ?? 0);
        lc_live_owned($pdo, $liveId, $uid);
        $pdo->prepare('UPDATE nouru_live_products SET is_pinned = 0 WHERE live_id = ?')->execute([$liveId]);
        $pdo->prepare('UPDATE nouru_live_products SET is_pinned = 1 WHERE live_id = ? AND product_id = ?')->execute([$liveId, $productId]);
        $pdo->prepare('UPDATE nouru_live_events SET pinned_product_id = ? WHERE id = ?')->execute([$productId ?: null, $liveId]);
        lc_json(['success' => true, 'products' => lc_products($pdo, $liveId)]);
    }

    if ($action === 'track_event') {
        $liveId = (int)($input['live_id'] ?? 0);
        if ($liveId <= 0) lc_json(['success' => false, 'error' => 'missing_live_id'], 400);
        $eventType = preg_replace('/[^a-z0-9_]/i', '', lc_str($input['event_type'] ?? ''));
        if (!in_array($eventType, ['share','cart_add','product_click','coupon_used','purchase','follow'], true)) {
            lc_json(['success' => false, 'error' => 'invalid_event_type'], 400);
        }
        $uid = lc_user_id();
        $productId = (int)($input['product_id'] ?? 0);
        $value = isset($input['value']) ? lc_money($input['value']) : null;
        $pdo->prepare('INSERT INTO nouru_live_activity (live_id, user_id, event_type, product_id, value) VALUES (?,?,?,?,?)')
            ->execute([$liveId, $uid ?: null, $eventType, $productId > 0 ? $productId : null, $value]);
        if ($uid > 0 && in_array($eventType, ['share','cart_add','purchase','follow'], true)) {
            $name = lc_customer_name($pdo, $uid);
            $product = $productId > 0 ? lc_live_product_info($pdo, $liveId, $productId, 0) : null;
            $productName = $product ? (string)$product['p_name'] : 'un produit';
            if ($eventType === 'share') lc_insert_live_message($pdo, $liveId, $uid, $name . " a partage le live.");
            if ($eventType === 'cart_add') lc_insert_live_message($pdo, $liveId, $uid, $name . " a ajoute " . $productName . " au panier live.");
            if ($eventType === 'purchase') lc_insert_live_message($pdo, $liveId, $uid, $name . " vient d'acheter " . $productName . " en direct.");
            if ($eventType === 'follow') lc_insert_live_message($pdo, $liveId, $uid, $name . " suit maintenant la boutique.");
        }
        lc_json(['success' => true, 'stats' => lc_stats($pdo, $liveId), 'comments' => lc_comments($pdo, $liveId, 50), 'intervention_requests' => lc_interventions($pdo, $liveId)]);
    }

    if ($action === 'follow_boutique') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        if ($liveId <= 0) lc_json(['success' => false, 'error' => 'missing_live_id'], 400);
        $st = $pdo->prepare('SELECT l.boutique_id, l.owner_customer_id, b.nom_boutique FROM nouru_live_events l LEFT JOIN tbl_boutiques b ON b.id = l.boutique_id WHERE l.id = ? LIMIT 1');
        $st->execute([$liveId]);
        $liveRow = $st->fetch(PDO::FETCH_ASSOC);
        if (!$liveRow) lc_json(['success' => false, 'error' => 'live_not_found'], 404);
        $boutiqueId = (int)$liveRow['boutique_id'];
        if ((int)$liveRow['owner_customer_id'] === $uid) lc_json(['success' => false, 'error' => 'own_boutique'], 400);
        if (!lc_table_exists($pdo, 'follow')) lc_json(['success' => false, 'error' => 'missing_follow_table'], 500);
        $check = $pdo->prepare('SELECT 1 FROM follow WHERE id_follower = ? AND id_following = ? LIMIT 1');
        $check->execute([$uid, $boutiqueId]);
        $already = (bool)$check->fetchColumn();
        if (!$already) {
            $notif = 'vous avez un nouveau abonner ' . lc_customer_name($pdo, $uid);
            $pdo->prepare('INSERT INTO follow (id_follower, id_following, notification) VALUES (?, ?, ?)')->execute([$uid, $boutiqueId, $notif]);
            $pdo->prepare('INSERT INTO nouru_live_activity (live_id, user_id, event_type) VALUES (?,?,?)')->execute([$liveId, $uid, 'follow']);
            lc_insert_live_message($pdo, $liveId, $uid, lc_customer_name($pdo, $uid) . " suit maintenant la boutique.");
        }
        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM follow WHERE id_following = ?');
        $countStmt->execute([$boutiqueId]);
        lc_json([
            'success' => true,
            'is_following' => true,
            'already_following' => $already,
            'followers_count' => (int)$countStmt->fetchColumn(),
            'event_message' => $already ? "Vous suivez deja cette boutique." : lc_customer_name($pdo, $uid) . " suit maintenant la boutique.",
            'stats' => lc_stats($pdo, $liveId),
            'comments' => lc_comments($pdo, $liveId, 50),
            'intervention_requests' => lc_interventions($pdo, $liveId),
        ]);
    }

    if ($action === 'live_quote' || $action === 'create_live_checkout') {
        $uid = lc_require_user();
        if ($action === 'create_live_checkout' && !lc_vendor_can_buy($pdo, $uid)) {
            lc_json(['success' => false, 'error' => 'Activez le mode achat dans votre profil fournisseur avant de passer une commande.'], 403);
        }
        $liveId = (int)($input['live_id'] ?? 0);
        $productId = (int)($input['product_id'] ?? 0);
        $liveProductId = (int)($input['live_product_id'] ?? 0);
        $quantity = max(1, min(20, (int)($input['quantity'] ?? 1)));
        if ($liveId <= 0 || ($productId <= 0 && $liveProductId <= 0)) lc_json(['success' => false, 'error' => 'missing_product'], 400);

        $liveSt = $pdo->prepare('SELECT l.*, b.nom_boutique FROM nouru_live_events l LEFT JOIN tbl_boutiques b ON b.id = l.boutique_id WHERE l.id = ? LIMIT 1');
        $liveSt->execute([$liveId]);
        $liveRow = $liveSt->fetch(PDO::FETCH_ASSOC);
        if (!$liveRow) lc_json(['success' => false, 'error' => 'live_not_found'], 404);

        $product = lc_live_product_info($pdo, $liveId, $productId, $liveProductId);
        if (!$product) lc_json(['success' => false, 'error' => 'live_product_not_found'], 404);
        $liveProductId = (int)$product['live_product_id'];
        $productId = (int)$product['product_id'];
        $variantKey = lc_str($input['variant_key'] ?? '');
        $variantColor = lc_str($input['color_name'] ?? '');
        $variantSize = lc_str($input['size_name'] ?? '');
        $priceValue = isset($input['value']) && (float)$input['value'] > 0
            ? lc_money($input['value'])
            : lc_money($product['promo_price'] ?? $product['price_live'] ?? $product['p_current_price'] ?? 0);
        $productCurrency = 'CDF';
        if (lc_column_exists($pdo, 'tbl_product', 'product_currency')) {
            $currencySt = $pdo->prepare('SELECT product_currency FROM tbl_product WHERE p_id = ? LIMIT 1');
            $currencySt->execute([$productId]);
            $productCurrency = strtoupper(lc_str($currencySt->fetchColumn() ?: 'CDF')) ?: 'CDF';
        }
        $stock = $product['stock_live'] !== null ? min((int)$product['stock_live'], (int)$product['p_qty']) : (int)$product['p_qty'];
        if ($stock < $quantity) lc_json(['success' => false, 'error' => 'Stock insuffisant pour ce produit live.'], 409);

        $item = [
            'product_id' => $productId,
            'product_name' => (string)($product['p_name'] ?? ''),
            'nom_boutique' => (string)($liveRow['nom_boutique'] ?? 'Boutique'),
            'boutique_id' => (int)($liveRow['boutique_id'] ?? 0),
            'currency' => $productCurrency,
            'size' => $variantSize,
            'color' => $variantColor,
            'quantity' => $quantity,
            'unit_price' => $priceValue,
            'stock' => $stock,
            'live_id' => $liveId,
            'live_product_id' => $liveProductId,
            'variant_key' => $variantKey,
        ];
        $couponCode = lc_str($input['coupon_code'] ?? '');
        $loyaltyPoints = max(0, (int)($input['loyalty_points'] ?? 0));
        $quote = lc_live_checkout_quote($pdo, $uid, $item, $couponCode, $loyaltyPoints);

        if ($action === 'live_quote') {
            lc_json(['success' => true, 'quote' => $quote]);
        }

        $delivery = $quote['shipping'] ?? [];
        if (empty($delivery['ready'])) {
            lc_json(['success' => false, 'error' => $delivery['error'] ?? 'Livraison indisponible.', 'code' => $delivery['code'] ?? 'delivery_unavailable', 'shipping' => $delivery], 422);
        }

        $customer = lc_customer_profile($pdo, $uid);
        $paymentId = time() . random_int(100, 999);
        $paymentDate = date('Y-m-d H:i:s');
        $method = lc_str($input['payment_method'] ?? 'MaxiCash');
        $transactionInfo = lc_str($input['transaction_info'] ?? 'Achat live NOURU');
        $shippingAddress = lc_str($input['shipping_address'] ?? $delivery['location']['address'] ?? $customer['cust_address'] ?? '');
        $coupon = $quote['coupon'] ?? null;
        $loyalty = $quote['loyalty'] ?? null;
        $subtotal = lc_money($quote['subtotal'] ?? 0);
        $discount = lc_money($quote['discount_total'] ?? 0);
        $shippingAmount = lc_money($quote['shipping_amount'] ?? 0);
        $total = lc_money($quote['total'] ?? 0);
        $reservationExpiresAt = nf_order_reservation_expiry();

        nf_ensure_commerce_runtime_schema($pdo);
        $pdo->beginTransaction();
        try {
            lc_insert($pdo, 'tbl_payment', [
                'customer_id' => $uid,
                'customer_name' => $customer['cust_name'] ?? '',
                'customer_email' => $customer['cust_email'] ?? '',
                'payment_date' => $paymentDate,
                'date' => $paymentDate,
                'txnid' => '',
                'paid_amount' => $total,
                'bank_transaction_info' => $transactionInfo,
                'payment_method' => $method,
                'payment_status' => 'En attente',
                'shipping_status' => 'En attente',
                'payment_id' => $paymentId,
                'shipping_address' => $shippingAddress,
            ]);
            $orderLineId = lc_insert($pdo, 'tbl_order', [
                'user_id' => $uid,
                'product_id' => $productId,
                'nom_boutique' => $item['nom_boutique'],
                'product_name' => $item['product_name'],
                'size' => $item['size'],
                'color' => $item['color'],
                'quantity' => $quantity,
                'unit_price' => $priceValue,
                'payment_id' => $paymentId,
            ]);
            nf_reserve_product_stock($pdo, (string)$paymentId, $uid, $item + ['order_line_id' => $orderLineId], $reservationExpiresAt, [
                'product_name' => $item['product_name'],
                'boutique_name' => $item['nom_boutique'],
                'live_id' => $liveId,
                'live_product_id' => $liveProductId,
                'variant_key' => $variantKey,
            ]);
            lc_insert($pdo, 'tbl_payment_boutique', [
                'boutique_id' => (int)$item['boutique_id'] ?: null,
                'nom_boutique' => $item['nom_boutique'],
                'customer_id' => $uid,
                'customer_name' => $customer['cust_name'] ?? '',
                'customer_email' => $customer['cust_email'] ?? '',
                'customer_phone' => $customer['cust_phone'] ?? '',
                'payment_date' => $paymentDate,
                'date' => $paymentDate,
                'txnid' => '',
                'paid_amount' => $total,
                'bank_transaction_info' => $transactionInfo,
                'payment_method' => $method,
                'payment_status' => 'En attente',
                'shipping_status' => 'En attente',
                'payment_id' => $paymentId,
                'shipping_address' => $shippingAddress,
                'order_id' => $paymentId,
            ]);
            if ($coupon && (int)($coupon['id'] ?? 0) > 0) {
                nf_reserve_coupon($pdo, (string)$paymentId, $uid, (int)$coupon['id'], (float)($coupon['discount_amount'] ?? 0), $reservationExpiresAt, [
                    'code' => $coupon['code'] ?? '',
                    'live_id' => $liveId,
                    'live_product_id' => $liveProductId,
                ]);
            }
            if ((int)($loyalty['points_to_use'] ?? 0) > 0 && (int)($loyalty['boutique_id'] ?? 0) > 0) {
                nf_reserve_loyalty_points(
                    $pdo,
                    (string)$paymentId,
                    $uid,
                    (int)$loyalty['boutique_id'],
                    (int)$loyalty['points_to_use'],
                    (float)($loyalty['discount_amount'] ?? 0),
                    $reservationExpiresAt,
                    ['live_id' => $liveId, 'live_product_id' => $liveProductId]
                );
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }

        lc_json([
            'success' => true,
            'order' => [
                'payment_id' => (string)$paymentId,
                'total' => $total,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping' => $shippingAmount,
                'coupon_code' => $coupon['code'] ?? null,
                'loyalty_points_used' => (int)($loyalty['points_to_use'] ?? 0),
                'items' => 1,
                'payment_status' => 'En attente',
                'shipping_status' => 'En attente',
                'reservation_expires_at' => $reservationExpiresAt,
            ],
            'quote' => $quote,
            'remaining_stock' => max(0, $stock - $quantity),
            'stats' => lc_stats($pdo, $liveId),
            'comments' => lc_comments($pdo, $liveId, 50),
            'intervention_requests' => lc_interventions($pdo, $liveId),
        ]);
    }

    if ($action === 'purchase_live_product') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        $productId = (int)($input['product_id'] ?? 0);
        $liveProductId = (int)($input['live_product_id'] ?? 0);
        $quantity = max(1, min(99, (int)($input['quantity'] ?? 1)));
        if ($liveId <= 0 || ($productId <= 0 && $liveProductId <= 0)) lc_json(['success' => false, 'error' => 'missing_product'], 400);
        $product = lc_live_product_info($pdo, $liveId, $productId, $liveProductId);
        if (!$product) lc_json(['success' => false, 'error' => 'live_product_not_found'], 404);
        $liveProductId = (int)$product['live_product_id'];
        $productId = (int)$product['product_id'];
        $variantKey = lc_str($input['variant_key'] ?? '');
        $price = isset($input['value']) ? lc_money($input['value']) : lc_money($product['promo_price'] ?? $product['price_live'] ?? $product['p_current_price'] ?? 0);
        $remaining = null;
        $pdo->beginTransaction();
        try {
            if ($variantKey !== '' && strpos($variantKey, ':') !== false) {
                [$colorId, $sizeId] = array_map('intval', explode(':', $variantKey, 2));
                $v = $pdo->prepare('SELECT id, stock_live FROM nouru_live_product_variants WHERE live_product_id = ? AND color_id = ? AND size_id = ? FOR UPDATE');
                $v->execute([$liveProductId, $colorId, $sizeId]);
                $variant = $v->fetch(PDO::FETCH_ASSOC);
                if ($variant && $variant['stock_live'] !== null) {
                    $stock = (int)$variant['stock_live'];
                    if ($stock < $quantity) {
                        $pdo->rollBack();
                        lc_json(['success' => false, 'error' => 'out_of_stock'], 409);
                    }
                    $remaining = $stock - $quantity;
                    $pdo->prepare('UPDATE nouru_live_product_variants SET stock_live = ? WHERE id = ?')->execute([$remaining, (int)$variant['id']]);
                }
            }
            $currentStock = $product['stock_live'] !== null ? (int)$product['stock_live'] : (int)$product['p_qty'];
            if ($currentStock < $quantity) {
                $pdo->rollBack();
                lc_json(['success' => false, 'error' => 'out_of_stock'], 409);
            }
            $remaining = $currentStock - $quantity;
            $pdo->prepare('UPDATE nouru_live_products SET stock_live = ? WHERE id = ? AND live_id = ?')->execute([$remaining, $liveProductId, $liveId]);
            $pdo->prepare('UPDATE tbl_product SET p_qty = GREATEST(p_qty - ?, 0) WHERE p_id = ?')->execute([$quantity, $productId]);
            $pdo->prepare('INSERT INTO nouru_live_activity (live_id, user_id, event_type, product_id, value) VALUES (?,?,?,?,?)')
                ->execute([$liveId, $uid, 'purchase', $productId, $price * $quantity]);
            lc_insert_live_message($pdo, $liveId, $uid, lc_customer_name($pdo, $uid) . " vient d'acheter " . (string)$product['p_name'] . " en direct.");
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
        lc_json([
            'success' => true,
            'remaining_stock' => $remaining,
            'stats' => lc_stats($pdo, $liveId),
            'comments' => lc_comments($pdo, $liveId, 50),
            'intervention_requests' => lc_interventions($pdo, $liveId),
        ]);
    }

    if ($action === 'request_intervention') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        if ($liveId <= 0) lc_json(['success' => false, 'error' => 'missing_live_id'], 400);
        $st = $pdo->prepare("SELECT id FROM nouru_live_interventions WHERE live_id = ? AND requester_user_id = ? AND status IN ('pending','waiting','accepted') ORDER BY id DESC LIMIT 1");
        $st->execute([$liveId, $uid]);
        $existingId = (int)$st->fetchColumn();
        if ($existingId > 0) {
            $pdo->prepare("UPDATE nouru_live_interventions SET status='pending', updated_at=NOW() WHERE id=?")->execute([$existingId]);
            $requestId = $existingId;
        } else {
            $pdo->prepare('INSERT INTO nouru_live_interventions (live_id, requester_user_id, status) VALUES (?,?,?)')->execute([$liveId, $uid, 'pending']);
            $requestId = (int)$pdo->lastInsertId();
        }
        lc_insert_live_message($pdo, $liveId, $uid, lc_customer_name($pdo, $uid) . " demande a intervenir en video.");
        $requests = lc_interventions($pdo, $liveId);
        $match = null;
        foreach ($requests as $request) {
            if ((int)$request['id'] === $requestId) {
                $match = $request;
                break;
            }
        }
        lc_json([
            'success' => true,
            'request' => $match,
            'requests' => $requests,
            'stats' => lc_stats($pdo, $liveId),
            'comments' => lc_comments($pdo, $liveId, 50),
        ]);
    }

    if ($action === 'intervention_action') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        $requestId = (int)($input['request_id'] ?? 0);
        $status = lc_str($input['status'] ?? 'waiting');
        if (!in_array($status, ['waiting','accepted','refused','removed'], true)) $status = 'waiting';
        if ($liveId <= 0 || $requestId <= 0) lc_json(['success' => false, 'error' => 'missing_intervention'], 400);
        lc_live_owned($pdo, $liveId, $uid);
        $pdo->prepare('UPDATE nouru_live_interventions SET status = ?, updated_at = NOW() WHERE id = ? AND live_id = ?')->execute([$status, $requestId, $liveId]);
        $requesterName = 'le client';
        $requester = $pdo->prepare('SELECT requester_user_id FROM nouru_live_interventions WHERE id = ? AND live_id = ? LIMIT 1');
        $requester->execute([$requestId, $liveId]);
        $requesterId = (int)$requester->fetchColumn();
        if ($requesterId > 0) $requesterName = lc_customer_name($pdo, $requesterId);
        lc_insert_live_message($pdo, $liveId, $uid, lc_intervention_status_message($status, $requesterName));
        lc_json([
            'success' => true,
            'requests' => lc_interventions($pdo, $liveId),
            'stats' => lc_stats($pdo, $liveId),
            'comments' => lc_comments($pdo, $liveId, 50),
        ]);
    }

    if ($action === 'moderate') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        lc_live_owned($pdo, $liveId, $uid);
        $moderation = lc_str($input['moderation'] ?? 'delete_message');
        $targetUser = (int)($input['target_user_id'] ?? 0);
        $commentId = (int)($input['comment_id'] ?? 0);
        if ($moderation === 'delete_message' && $commentId > 0) {
            $pdo->prepare("UPDATE nouru_live_comments SET status='deleted' WHERE id=? AND live_id=?")->execute([$commentId, $liveId]);
        }
        if ($moderation === 'ban' && $targetUser > 0) {
            $pdo->prepare("INSERT INTO nouru_live_moderation (live_id, target_user_id, moderator_user_id, action, reason) VALUES (?,?,?,?,?)")->execute([$liveId, $targetUser, $uid, 'ban', lc_str($input['reason'] ?? '')]);
        }
        lc_json(['success' => true, 'comments' => lc_comments($pdo, $liveId, 50)]);
    }

    if ($action === 'list_replays') {
        $st = $pdo->prepare("
            SELECT *
            FROM nouru_live_events
            WHERE status = 'ended' AND visibility = 'public' AND is_active = 1
            ORDER BY COALESCE(ended_at, updated_at, created_at) DESC
            LIMIT 40
        ");
        $st->execute();
        $replays = array_map(fn($r) => lc_live_payload($pdo, $r), $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
        lc_json(['success' => true, 'replays' => $replays, 'clips' => lc_live_clips($pdo, 0)]);
    }

    if ($action === 'create_clip') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        if ($liveId <= 0) lc_json(['success' => false, 'error' => 'missing_live_id'], 400);
        $st = $pdo->prepare('SELECT * FROM nouru_live_events WHERE id = ? LIMIT 1');
        $st->execute([$liveId]);
        $liveRow = $st->fetch(PDO::FETCH_ASSOC);
        if (!$liveRow) lc_json(['success' => false, 'error' => 'live_not_found'], 404);
        $title = mb_substr(lc_str($input['title'] ?? ('Clip live #' . $liveId)), 0, 150);
        $duration = max(8, min(120, (int)($input['duration_seconds'] ?? 30)));
        $offset = max(0, (int)($input['start_offset_seconds'] ?? 0));
        $replayUrl = lc_str($liveRow['replay_url'] ?? $liveRow['playback_url'] ?? '');
        $clipUrl = $replayUrl !== '' ? $replayUrl . (strpos($replayUrl, '?') === false ? '?' : '&') . 'clip_start=' . $offset . '&clip_duration=' . $duration : '';
        $pdo->prepare('INSERT INTO nouru_live_clips (live_id, creator_user_id, title, clip_url, replay_url, start_offset_seconds, duration_seconds) VALUES (?,?,?,?,?,?,?)')
            ->execute([$liveId, $uid, $title, $clipUrl, $replayUrl, $offset, $duration]);
        $clipId = (int)$pdo->lastInsertId();
        lc_insert_live_message($pdo, $liveId, $uid, lc_customer_name($pdo, $uid) . " a cree un clip live.");
        $clips = lc_live_clips($pdo, $liveId);
        $clip = null;
        foreach ($clips as $row) {
            if ((int)$row['id'] === $clipId) {
                $clip = $row;
                break;
            }
        }
        lc_json(['success' => true, 'clip' => $clip, 'clips' => $clips, 'stats' => lc_stats($pdo, $liveId), 'comments' => lc_comments($pdo, $liveId, 50)]);
    }

    if ($action === 'start_flash_drop') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        lc_live_owned($pdo, $liveId, $uid);
        $productId = (int)($input['product_id'] ?? 0);
        $coupon = mb_substr(strtoupper(preg_replace('/[^A-Z0-9_-]/i', '', lc_str($input['coupon_code'] ?? 'LIVE'))), 0, 60);
        $label = mb_substr(lc_str($input['discount_label'] ?? 'DROP LIVE'), 0, 80);
        $duration = max(30, min(7200, (int)($input['duration_seconds'] ?? 900)));
        $pdo->prepare("UPDATE nouru_live_flash_drops SET status='ended' WHERE live_id=? AND status='active'")->execute([$liveId]);
        $pdo->prepare("INSERT INTO nouru_live_flash_drops (live_id, product_id, coupon_code, discount_label, ends_at, status, created_by) VALUES (?,?,?,?,DATE_ADD(NOW(), INTERVAL ? SECOND),'active',?)")
            ->execute([$liveId, $productId > 0 ? $productId : null, $coupon ?: null, $label ?: 'DROP LIVE', $duration, $uid]);
        $dropId = (int)$pdo->lastInsertId();
        if ($productId > 0) {
            $pdo->prepare('UPDATE nouru_live_products SET coupon_code = COALESCE(NULLIF(?, ""), coupon_code), is_pinned = 1 WHERE live_id = ? AND product_id = ?')
                ->execute([$coupon, $liveId, $productId]);
            $pdo->prepare('UPDATE nouru_live_events SET pinned_product_id = ? WHERE id = ?')->execute([$productId, $liveId]);
        }
        lc_insert_live_message($pdo, $liveId, $uid, "Flash drop lance: " . ($label ?: 'DROP LIVE') . ($coupon ? " avec coupon " . $coupon : "") . ".");
        $drops = lc_live_drops($pdo, $liveId);
        $drop = null;
        foreach ($drops as $row) {
            if ((int)$row['id'] === $dropId) {
                $drop = $row;
                break;
            }
        }
        lc_json(['success' => true, 'drop' => $drop, 'drops' => $drops, 'stats' => lc_stats($pdo, $liveId), 'comments' => lc_comments($pdo, $liveId, 50)]);
    }

    if ($action === 'live_effect') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        lc_live_owned($pdo, $liveId, $uid);
        $effectType = preg_replace('/[^a-z0-9_]/i', '', lc_str($input['effect_type'] ?? 'sdk_bridge')) ?: 'sdk_bridge';
        $effectKey = preg_replace('/[^a-z0-9_:-]/i', '', lc_str($input['effect_key'] ?? 'beauty_soft')) ?: 'beauty_soft';
        $enabled = !array_key_exists('enabled', $input) || lc_bool($input['enabled']) === 1 ? 1 : 0;
        $payload = json_encode(['provider' => 'banuba_agora_bridge', 'native_dev_build_required' => true], JSON_UNESCAPED_SLASHES);
        $pdo->prepare('INSERT INTO nouru_live_effects (live_id, user_id, effect_type, effect_key, enabled, payload) VALUES (?,?,?,?,?,?)')
            ->execute([$liveId, $uid, $effectType, $effectKey, $enabled, $payload]);
        lc_insert_live_message($pdo, $liveId, $uid, "Effet live " . $effectKey . ($enabled ? " active." : " desactive."));
        lc_json([
            'success' => true,
            'effect' => ['effect_type' => $effectType, 'effect_key' => $effectKey, 'enabled' => $enabled === 1],
            'stats' => lc_stats($pdo, $liveId),
            'comments' => lc_comments($pdo, $liveId, 50),
            'intervention_requests' => lc_interventions($pdo, $liveId),
        ]);
    }

    if ($action === 'ai_moderation') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        lc_live_owned($pdo, $liveId, $uid);
        $st = $pdo->prepare("SELECT id, message FROM nouru_live_comments WHERE live_id=? AND status='visible' ORDER BY id DESC LIMIT 80");
        $st->execute([$liveId]);
        $checked = 0;
        $blocked = 0;
        $flaggedWords = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $checked++;
            $result = lc_ai_moderate_text((string)$row['message']);
            if (!$result['allowed']) {
                $blocked++;
                $flaggedWords = array_merge($flaggedWords, $result['flagged_words']);
                $pdo->prepare("UPDATE nouru_live_comments SET status='spam' WHERE id=? AND live_id=?")->execute([(int)$row['id'], $liveId]);
            }
        }
        if ($blocked > 0) lc_insert_live_message($pdo, $liveId, $uid, "Moderation IA: " . $blocked . " message(s) masques.");
        lc_json([
            'success' => true,
            'checked' => $checked,
            'blocked' => $blocked,
            'flagged_words' => array_values(array_unique($flaggedWords)),
            'comments' => lc_comments($pdo, $liveId, 50),
        ]);
    }

    if ($action === 'stats') {
        $liveId = (int)($input['live_id'] ?? 0);
        if ($liveId <= 0) lc_json(['success' => false, 'error' => 'missing_live_id'], 400);
        lc_json(['success' => true, 'stats' => lc_stats($pdo, $liveId), 'comments' => lc_comments($pdo, $liveId, 50), 'intervention_requests' => lc_interventions($pdo, $liveId)]);
    }

    lc_json(['success' => false, 'error' => 'unknown_action'], 400);
} catch (Throwable $e) {
    error_log('api_live_commerce error: ' . $e->getMessage());
    lc_json(['success' => false, 'error' => 'server_error', 'detail' => $e->getMessage()], 500);
}
