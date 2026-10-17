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
require_once dirname(__FILE__, 4) . '/livekit/_admin_api.php';
require_once __DIR__ . '/_live_pro.php';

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
    if (preg_match('#^https?://#i', $path)) {
        // Photos enregistrées avec l'adresse IP d'un ancien poste (10.x, 192.168.x…) : introuvables depuis le
        // téléphone. On les sert depuis le serveur courant (même règle que la fiche produit).
        $host = (string)(parse_url($path, PHP_URL_HOST) ?: '');
        $urlPath = (string)(parse_url($path, PHP_URL_PATH) ?: '');
        $private = $host === 'localhost' || preg_match('/^(10\.|127\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)/', $host);
        $marker = stripos($urlPath, 'nouru_/app/') !== false ? stripos($urlPath, 'nouru_/app/') : stripos($urlPath, 'boutique/admin_fin/');
        if ($private && $marker !== false) {
            // Segments réencodés ; « 40toteka » (ancien encodage cassé de « @toteka ») est réparé.
            $rel = ltrim(substr($urlPath, $marker), "/");
            $rel = implode("/", array_map(static fn($seg) => rawurlencode(preg_replace("/^[ +]40/", "@", rawurldecode($seg))), explode("/", $rel)));
            return lc_base_url() . "/" . $rel;
        }
        return $path;
    }
    $clean = ltrim(str_replace(['..\\', '../', '\\'], ['', '', '/'], $path), '/');
    if (strpos($clean, 'uploads/') === 0 || strpos($clean, 'boutique/') === 0) {
        return lc_base_url() . '/' . str_replace(' ', '%20', $clean);
    }
    return lc_base_url() . '/boutique/admin_fin/assets/uploads/' . str_replace(' ', '%20', $clean);
}

/** Photo de profil d'un client : les fichiers sont dans assets/uploads/profil (et non dans les images boutique). */
function lc_avatar_url(?string $photo): string {
    $photo = lc_str($photo);
    if ($photo === '') return '';
    if (preg_match('#^https?://#i', $photo)) return $photo;
    $clean = ltrim(str_replace(['..\\', '../', '\\'], ['', '', '/'], $photo), '/');
    if (strpos($clean, '/') !== false) return lc_asset_url($clean);
    return lc_base_url() . '/assets/uploads/profil/' . rawurlencode($clean);
}

/** Nom et logo de la boutique du live (en-tête façon TikTok : vraie photo plutôt qu'une initiale). */
function lc_boutique_brand(PDO $pdo, int $boutiqueId): array {
    static $cache = [];
    if (isset($cache[$boutiqueId])) return $cache[$boutiqueId];
    $name = '';
    $logo = '';
    try {
        $st = $pdo->prepare('SELECT nom_boutique FROM tbl_boutiques WHERE id = ? LIMIT 1');
        $st->execute([$boutiqueId]);
        $name = (string)($st->fetchColumn() ?: '');
        if ($name !== '' && lc_table_exists($pdo, 'tbl_settings') && lc_column_exists($pdo, 'tbl_settings', 'logo')) {
            $st = $pdo->prepare("SELECT logo FROM tbl_settings WHERE nom_boutique = ? AND logo <> '' LIMIT 1");
            $st->execute([$name]);
            $file = (string)($st->fetchColumn() ?: '');
            if ($file !== '') {
                $disk = dirname(__DIR__, 3) . '/boutique/admin_fin/assets/uploads/logo/' . $name . '/' . $file;
                if (is_file($disk)) $logo = lc_base_url() . '/boutique/admin_fin/assets/uploads/logo/' . rawurlencode($name) . '/' . rawurlencode($file);
            }
        }
    } catch (Throwable $e) { /* en-tête simple */ }
    return $cache[$boutiqueId] = ['name' => $name, 'logo_url' => $logo];
}

/** Réglages publics du programme ambassadeur d'un live. */
function lc_ambassador_settings(array $row): array {
    return [
        'enabled' => (int)($row['ambassador_enabled'] ?? 0) === 1,
        'discount_percent' => (float)($row['ambassador_discount'] ?? 5),
        'commission_percent' => (float)($row['ambassador_commission'] ?? 5),
    ];
}

function lc_column_exists(PDO $pdo, string $table, string $column): bool {
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) return $cache[$key];
    require_once __DIR__ . '/_schema_cache.php';
    $known = nouru_schema_has_column($pdo, $table, $column);
    if ($known !== null) return $cache[$key] = $known;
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
    require_once __DIR__ . '/_schema_cache.php';
    $known = nouru_schema_has_table($pdo, $table);
    if ($known !== null) return $cache[$table] = $known;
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
    if ((int)($coupon['affiliate_cust_id'] ?? 0) > 0 && (int)$coupon['affiliate_cust_id'] === $customerId) throw new RuntimeException('Ce code est le votre : partagez-le avec vos proches.');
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

/** Coupon réel et actif derrière un code affiché sur un produit du live (sinon null : un code inventé n'est jamais montré). */
function lc_live_coupon_info(PDO $pdo, string $code, float $price): ?array {
    static $cache = [];
    $code = strtoupper(trim($code));
    if ($code === '') return null;
    if (!array_key_exists($code, $cache)) {
        $st = $pdo->prepare("SELECT id, code, discount_type, discount_value, max_discount, end_date FROM tbl_coupons
            WHERE UPPER(code) = ? AND status = 1 AND (start_date IS NULL OR start_date <= NOW()) AND (end_date IS NULL OR end_date >= NOW()) LIMIT 1");
        $st->execute([$code]);
        $cache[$code] = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    $c = $cache[$code];
    if (!$c) return null;
    $percent = strtolower((string)$c['discount_type']) === 'percentage';
    $value = (float)$c['discount_value'];
    $discount = $percent ? $price * $value / 100 : $value;
    if ((float)$c['max_discount'] > 0) $discount = min($discount, (float)$c['max_discount']);
    return [
        'code' => (string)$c['code'],
        'type' => $percent ? 'percent' : 'fixed',
        'value' => $value,
        'label' => $percent ? '-' . rtrim(rtrim(number_format($value, 1, ',', ''), '0'), ',') . ' %' : '-' . rtrim(rtrim(number_format($value, 2, ',', ' '), '0'), ','),
        'price_after' => round(max(0, $price - $discount), 2),
        'ends_at' => (string)($c['end_date'] ?? ''),
    ];
}

function lc_live_coupon_code(PDO $pdo, int $liveId): string {
    for ($i = 0; $i < 6; $i++) {
        $code = 'LIVE' . $liveId . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
        $st = $pdo->prepare('SELECT 1 FROM tbl_coupons WHERE UPPER(code) = ? LIMIT 1');
        $st->execute([$code]);
        if (!$st->fetchColumn()) return $code;
    }
    return 'LIVE' . $liveId . strtoupper(bin2hex(random_bytes(4)));
}
/** Animateurs du live (co-présentateurs) : table créée à la première nomination. */
function lc_animator_table(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    $pdo->exec("CREATE TABLE IF NOT EXISTS nouru_live_animators (
        live_id INT NOT NULL,
        user_id INT NOT NULL,
        created_by INT NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (live_id, user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $done = true;
}

function lc_animator_table_exists(PDO $pdo): bool {
    static $found = false;
    if ($found) return true;
    try {
        $st = $pdo->query("SHOW TABLES LIKE 'nouru_live_animators'");
        $found = (bool)($st && $st->fetchColumn());
    } catch (Throwable $e) {}
    return $found;
}

function lc_is_animator(PDO $pdo, int $liveId, int $userId): bool {
    if ($userId <= 0 || !lc_animator_table_exists($pdo)) return false;
    $st = $pdo->prepare('SELECT 1 FROM nouru_live_animators WHERE live_id = ? AND user_id = ? LIMIT 1');
    $st->execute([$liveId, $userId]);
    return (bool)$st->fetchColumn();
}

function lc_live_animators(PDO $pdo, int $liveId): array {
    if (!lc_animator_table_exists($pdo)) return [];
    $st = $pdo->prepare('SELECT a.user_id, cu.cust_name FROM nouru_live_animators a LEFT JOIN tbl_customer cu ON cu.cust_id = a.user_id WHERE a.live_id = ? ORDER BY a.created_at');
    $st->execute([$liveId]);
    return array_map(static fn($r) => ['user_id' => (int)$r['user_id'], 'name' => (string)($r['cust_name'] ?: 'Animateur')], $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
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

function lc_products(PDO $pdo, int $liveId, bool $onlyOnline = false): array {
    $currencyCol = lc_column_exists($pdo, 'tbl_product', 'product_currency') ? 'p.product_currency' : "'CDF'";
    // « En ligne » = l'interrupteur du vendeur (p_is_active OU actif), comme dans Mes produits.
    $onlineParts = [];
    if (lc_column_exists($pdo, 'tbl_product', 'p_is_active')) $onlineParts[] = 'p.p_is_active = 1';
    if (lc_column_exists($pdo, 'tbl_product', 'actif')) $onlineParts[] = 'p.actif = 1';
    $onlineExpr = $onlineParts ? implode(' OR ', $onlineParts) : '1';
    $onlineSql = '';
    if ($onlyOnline) {
        $parts = [];
        if (lc_column_exists($pdo, 'tbl_product', 'p_is_active')) $parts[] = 'p.p_is_active = 1';
        if (lc_column_exists($pdo, 'tbl_product', 'actif')) $parts[] = 'p.actif = 1';
        if ($parts) $onlineSql = ' AND (' . implode(' OR ', $parts) . ')';
        $onlineSql .= ' AND NOT EXISTS (SELECT 1 FROM tbl_boutiques bv WHERE bv.nom_boutique = p.nom_boutique AND bv.actif = 0)';
    }
    $st = $pdo->prepare("
        SELECT lp.id AS live_product_id, lp.product_id, lp.sort_order, lp.price_live, lp.stock_live, lp.promo_price, lp.coupon_code, lp.is_pinned,
               p.p_name, p.p_current_price, p.p_old_price, p.p_qty, p.p_featured_photo, $currencyCol AS product_currency,
               ($onlineExpr) AS is_online,
               COALESCE(e.ecat_name, m.mcat_name, t.tcat_name, '') AS category
        FROM nouru_live_products lp
        INNER JOIN tbl_product p ON p.p_id = lp.product_id
        LEFT JOIN tbl_top_category t ON t.tcat_id = p.tcat_id
        LEFT JOIN tbl_mid_category m ON m.mcat_id = p.mcat_id
        LEFT JOIN tbl_end_category e ON e.ecat_id = p.ecat_id
        WHERE lp.live_id = ?$onlineSql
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
            'currency' => in_array(strtoupper((string)($r['product_currency'] ?? 'CDF')), ['CDF', 'USD', 'EUR'], true) ? strtoupper((string)$r['product_currency']) : 'CDF',
            'category' => (string)($r['category'] ?? ''),
            'price_live' => $r['price_live'] !== null ? (float)$r['price_live'] : null,
            'stock_live' => $r['stock_live'] !== null ? (int)$r['stock_live'] : null,
            'promo_price' => $r['promo_price'] !== null ? (float)$r['promo_price'] : ($r['price_live'] !== null ? (float)$r['price_live'] : null),
            'coupon_code' => $r['coupon_code'] ?: null,
            'coupon' => $r['coupon_code'] ? lc_live_coupon_info($pdo, (string)$r['coupon_code'], (float)($r['price_live'] ?? $r['p_current_price'])) : null,
            'is_pinned' => (int)$r['is_pinned'] === 1,
            'online' => (int)($r['is_online'] ?? 1) === 1,
            'image_url' => lc_asset_url($r['p_featured_photo'] ?? ''),
        ];
        if ($onlyOnline) {
            // Côté spectateur : jamais plus que le stock réel de la boutique (les commandes passent par le panier central).
            $real = (int)$r['p_qty'];
            if ($product['stock_live'] !== null) $product['stock_live'] = min($product['stock_live'], $real);
            $product['variants'] = array_map(static function ($v) use ($real) {
                if (isset($v['stock_live']) && $v['stock_live'] !== null) $v['stock_live'] = min((int)$v['stock_live'], $real);
                return $v;
            }, lc_variant_rows($pdo, $product));
        } else {
            $product['variants'] = lc_variant_rows($pdo, $product);
        }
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
               CASE WHEN c.user_id = l.owner_customer_id THEN 'Fournisseur' WHEN md.user_id IS NOT NULL THEN 'Moderateur' ELSE 'Client' END AS role
        FROM nouru_live_comments c
        INNER JOIN nouru_live_events l ON l.id = c.live_id
        LEFT JOIN tbl_customer cu ON cu.cust_id = c.user_id
        LEFT JOIN nouru_live_moderators md ON md.live_id = c.live_id AND md.user_id = c.user_id
        WHERE c.live_id = ? AND c.status = 'visible'
        ORDER BY c.id DESC
        LIMIT " . max(1, min(100, $limit))
    );
    $st->execute([$liveId]);
    $rows = array_reverse($st->fetchAll(PDO::FETCH_ASSOC) ?: []);
    // Messages de l'animateur repérables dans le chat.
    $animatorIds = array_flip(array_map(static fn($a) => $a['user_id'], lc_live_animators($pdo, $liveId)));
    foreach ($rows as &$row) if (isset($animatorIds[(int)$row['user_id']]) && ($row['role'] ?? '') !== 'Fournisseur') $row['role'] = 'Animateur';
    unset($row);
    return array_map(static function ($r) {
        return [
            'id' => (string)$r['id'],
            'user_id' => (int)$r['user_id'],
            'user' => (string)($r['cust_name'] ?: 'Client'),
            'message' => (string)$r['message'],
            'created_at' => (string)$r['created_at'],
            'avatar_url' => lc_avatar_url($r['photo_profil'] ?? ''),
            'role' => (string)($r['role'] ?? 'Client'),
            'badge' => (string)($r['role'] ?? 'Client'),
        ];
    }, $rows);
}

function lp_list_moderators(PDO $pdo, int $liveId): array {
    $st = $pdo->prepare('SELECT m.user_id, cu.cust_name FROM nouru_live_moderators m LEFT JOIN tbl_customer cu ON cu.cust_id = m.user_id WHERE m.live_id = ? ORDER BY m.id');
    $st->execute([$liveId]);
    return array_map(static fn($r) => ['user_id' => (int)$r['user_id'], 'name' => (string)($r['cust_name'] ?: 'Modérateur')], $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
}

function lp_pinned_comment(PDO $pdo, array $live): ?array {
    $id = (int)($live['pinned_comment_id'] ?? 0);
    if ($id <= 0) return null;
    $st = $pdo->prepare("SELECT c.id, c.user_id, c.message, cu.cust_name FROM nouru_live_comments c LEFT JOIN tbl_customer cu ON cu.cust_id = c.user_id WHERE c.id = ? AND c.live_id = ? AND c.status = 'visible' LIMIT 1");
    $st->execute([$id, (int)$live['id']]);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    return $r ? ['id' => (string)$r['id'], 'user' => (string)($r['cust_name'] ?: 'Client'), 'message' => (string)$r['message']] : null;
}

function lc_stats(PDO $pdo, int $liveId): array {
    $viewers = $pdo->prepare("SELECT COUNT(*) FROM nouru_live_viewers WHERE live_id = ? AND last_seen >= (NOW() - INTERVAL 45 SECOND) AND left_at IS NULL");
    $viewers->execute([$liveId]);
    $likes = $pdo->prepare("SELECT COUNT(*) FROM nouru_live_reactions WHERE live_id = ?");
    $likes->execute([$liveId]);
    $comments = $pdo->prepare("SELECT COUNT(*) FROM nouru_live_comments WHERE live_id = ? AND status = 'visible' AND message <> 'a rejoint le live'");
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
    $orderTotals = lp_order_totals($pdo, $liveId);
    $revenueCurrency = 'CDF';
    $revenue = 0.0;
    foreach ($orderTotals['revenue_confirmed'] as $cur => $amount) {
        if ($amount >= $revenue) { $revenue = (float)$amount; $revenueCurrency = (string)$cur; }
    }
    $viewerCount = (int)$viewers->fetchColumn();
    lp_note_peak($pdo, $liveId, $viewerCount);
    return [
        'viewers' => $viewerCount,
        'likes' => (int)$likes->fetchColumn(),
        'comments' => (int)$comments->fetchColumn(),
        'sales' => (float)$revenue,
        'orders' => (int)$orderTotals['created'],
        'orders_paid' => (int)$orderTotals['paid'],
        'conversion_rate' => 0,
        'revenue' => (float)$revenue,
        'revenue_currency' => $revenueCurrency,
        'shares' => (int)$activity['share'],
        'cart_adds' => (int)$activity['cart_add'],
        'product_clicks' => (int)$activity['product_click'],
        'coupons_used' => (int)$activity['coupon_used'],
        'follows' => (int)$activity['follow'],
    ];
}

function lc_interventions(PDO $pdo, int $liveId): array {
    try {
        $hasMedia = lc_column_exists($pdo, 'nouru_live_interventions', 'cam_allowed');
        $mediaSql = $hasMedia ? 'i.cam_allowed, i.mic_allowed,' : '1 AS cam_allowed, 1 AS mic_allowed,';
        $st = $pdo->prepare("
            SELECT i.id, i.live_id, i.requester_user_id, i.status, i.created_at, i.updated_at, $mediaSql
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
                'avatar_url' => lc_avatar_url($r['photo_profil'] ?? ''),
                'status' => (string)$r['status'],
                'cam_allowed' => (int)$r['cam_allowed'] === 1,
                'mic_allowed' => (int)$r['mic_allowed'] === 1,
                'created_at' => (string)$r['created_at'],
                'updated_at' => (string)$r['updated_at'],
            ];
        }, $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
    } catch (Throwable $e) {
        return [];
    }
}

function lc_live_room(array $live): string {
    $room = trim((string)($live['stream_room'] ?? ''));
    return $room !== '' ? $room : 'nouru-live-' . (int)($live['id'] ?? 0);
}

/** Répercute sur LiveKit ce que le vendeur autorise à un invité (caméra, micro, ou plus rien). */
function lc_sync_guest_media(PDO $pdo, array $live, int $requesterId, string $status, bool $cam, bool $mic): bool {
    $allowed = $status === 'accepted';
    return lkadm_sync_guest(lc_live_room($live), $requesterId, $cam, $mic, $allowed);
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

/**
 * Classement des lives en cours, propre à chaque client :
 * activité récente (spectateurs, réactions et commentaires des 10 dernières minutes, partages, paniers, commandes)
 * + boutique suivie + boutique déjà regardée par ce client. Les lives programmés ou terminés restent après.
 */
function lc_rank_lives(PDO $pdo, array $lives, int $customerId): array {
    $liveIds = array_values(array_filter(array_map(static fn($l) => $l['status'] === 'live' ? (int)$l['id'] : 0, $lives)));
    if (!$liveIds) return $lives;
    $marks = implode(',', array_fill(0, count($liveIds), '?'));
    $recent = [];
    try {
        foreach ([['nouru_live_reactions', 'r'], ['nouru_live_comments', 'c']] as [$table, $key]) {
            $st = $pdo->prepare("SELECT live_id, COUNT(*) n FROM `$table` WHERE live_id IN ($marks) AND created_at >= (NOW() - INTERVAL 10 MINUTE) GROUP BY live_id");
            $st->execute($liveIds);
            foreach ($st->fetchAll(PDO::FETCH_NUM) as [$id, $n]) $recent[(int)$id][$key] = (int)$n;
        }
    } catch (Throwable $e) { /* signaux facultatifs */ }
    $followed = [];
    $seenShops = [];
    if ($customerId > 0) {
        try {
            $st = $pdo->prepare('SELECT id_following FROM follow WHERE id_follower = ?');
            $st->execute([$customerId]);
            $followed = array_fill_keys(array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN)), true);
        } catch (Throwable $e) {}
        try {
            $st = $pdo->prepare("SELECT b.id, COUNT(*) n FROM tbl_analytics_events e JOIN tbl_product p ON p.p_id = e.product_id JOIN tbl_boutiques b ON b.nom_boutique = p.nom_boutique
                                 WHERE e.customer_id = ? AND e.created_at >= (NOW() - INTERVAL 60 DAY) GROUP BY b.id");
            $st->execute([$customerId]);
            foreach ($st->fetchAll(PDO::FETCH_NUM) as [$bid, $n]) $seenShops[(int)$bid] = (int)$n;
        } catch (Throwable $e) {}
    }
    foreach ($lives as $i => &$l) {
        $stats = $l['stats'] ?? [];
        $id = (int)$l['id'];
        $score = 0.0;
        if ($l['status'] === 'live') {
            $score = 100
                + (float)($stats['viewers'] ?? 0) * 4
                + log(1 + ($recent[$id]['r'] ?? 0)) * 6
                + log(1 + ($recent[$id]['c'] ?? 0)) * 8
                + log(1 + (float)($stats['shares'] ?? 0)) * 5
                + log(1 + (float)($stats['cart_adds'] ?? 0)) * 6
                + log(1 + (float)($stats['orders'] ?? 0)) * 9
                + (isset($followed[(int)$l['boutique_id']]) ? 30 : 0)
                + log(1 + ($seenShops[(int)$l['boutique_id']] ?? 0)) * 6
                + (($l['ambassador']['enabled'] ?? false) ? 2 : 0);
        } elseif ($l['status'] === 'scheduled') {
            $score = 20 + (isset($followed[(int)$l['boutique_id']]) ? 10 : 0);
        }
        $l['activity_score'] = round($score, 2);
        $l['_order'] = $i;
    }
    unset($l);
    usort($lives, static fn($a, $b) => [$b['activity_score'], $a['_order']] <=> [$a['activity_score'], $b['_order']]);
    return array_map(static function ($l) { unset($l['_order']); return $l; }, $lives);
}

function lc_live_payload(PDO $pdo, array $row): array {
    $liveId = (int)$row['id'];
    $stats = lc_stats($pdo, $liveId);
    return [
        'id' => $liveId,
        'boutique_id' => (int)$row['boutique_id'],
        'boutique_name' => lc_boutique_brand($pdo, (int)$row['boutique_id'])['name'],
        'boutique_logo_url' => lc_boutique_brand($pdo, (int)$row['boutique_id'])['logo_url'],
        'ambassador' => lc_ambassador_settings($row),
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
        'products' => lc_products($pdo, $liveId, lc_user_id() !== (int)($row['owner_customer_id'] ?? 0)),
        'comments' => lc_comments($pdo, $liveId, 30),
        'pinned_comment' => lp_pinned_comment($pdo, $row),
        'my_role' => lc_user_id() === (int)($row['owner_customer_id'] ?? 0) ? 'owner' : (lc_is_animator($pdo, $liveId, lc_user_id()) ? 'animator' : (lp_is_moderator($pdo, $liveId, lc_user_id()) ? 'moderator' : 'viewer')),
        'animators' => lc_live_animators($pdo, $liveId),
        'peak_viewers' => (int)($row['peak_viewers'] ?? 0),
        'stats' => $stats,
        'created_at' => $row['created_at'],
        'updated_at' => $row['updated_at'],
    ];
}

try {
    lc_require_schema($pdo);
    lp_ensure_schema($pdo);
    $input = lc_input();
    $action = lc_str($input['action'] ?? 'list');
    if ($action === 'list' || $action === 'detail') lp_close_stale_lives($pdo);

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
        if (!$mine) $lives = lc_rank_lives($pdo, $lives, lc_user_id());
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
                   " . (lc_column_exists($pdo, 'tbl_product', 'product_currency') ? 'p.product_currency' : "'CDF'") . " AS product_currency,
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
                'currency' => strtoupper((string)($r['product_currency'] ?? 'CDF')) === 'USD' ? 'USD' : 'CDF',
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
        if ($row['status'] === 'ended') lc_json(['success' => false, 'error' => 'live_already_ended'], 409);
        // Une boutique pas encore vérifiée (actif = 0) n'est pas visible : elle ne peut pas passer en direct.
        $online = $pdo->prepare('SELECT actif FROM tbl_boutiques WHERE id = ? LIMIT 1');
        $online->execute([(int)$row['boutique_id']]);
        if ((int)$online->fetchColumn() !== 1) {
            lc_json(['success' => false, 'error' => 'shop_not_verified', 'message' => 'Votre boutique doit être vérifiée par Nourú avant de lancer un live.'], 403);
        }
        $room = $row['stream_room'] ?: ('nouru-live-' . $liveId);
        $pdo->prepare("UPDATE nouru_live_events SET status='live', started_at=COALESCE(started_at,NOW()), stream_room=?, last_vendor_ping=NOW(), end_reason=NULL WHERE id=?")->execute([$room, $liveId]);
        try {
            // Le produit du live est visible chez les spectateurs dès le premier instant.
            $pinned = $pdo->prepare('SELECT pinned_product_id FROM nouru_live_events WHERE id = ?');
            $pinned->execute([$liveId]);
            if (!$pinned->fetchColumn()) {
                $first = $pdo->prepare('SELECT id, product_id FROM nouru_live_products WHERE live_id = ? ORDER BY is_pinned DESC, sort_order ASC, id ASC LIMIT 1');
                $first->execute([$liveId]);
                $fp = $first->fetch(PDO::FETCH_ASSOC);
                if ($fp) {
                    $pdo->prepare('UPDATE nouru_live_products SET is_pinned = IF(id = ?, 1, 0) WHERE live_id = ?')->execute([(int)$fp['id'], $liveId]);
                    $pdo->prepare('UPDATE nouru_live_events SET pinned_product_id = ? WHERE id = ?')->execute([(int)$fp['product_id'], $liveId]);
                }
            }
        } catch (Throwable $e) { error_log('live auto pin: ' . $e->getMessage()); }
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
        $live = lc_live_owned($pdo, $liveId, $uid);
        $replay = lc_str($input['replay_url'] ?? '');
        if ($replay !== '') $pdo->prepare('UPDATE nouru_live_events SET replay_url = ? WHERE id = ?')->execute([$replay, $liveId]);
        lp_end_live($pdo, $live, 'vendor');
        $fresh = $pdo->prepare('SELECT * FROM nouru_live_events WHERE id = ? LIMIT 1');
        $fresh->execute([$liveId]);
        lc_json(['success' => true, 'stats' => lc_stats($pdo, $liveId), 'report' => lp_report($pdo, $fresh->fetch(PDO::FETCH_ASSOC))]);
    }

    // Le vendeur signale qu'il est toujours là : sans signal pendant 4 minutes, le live est fermé proprement.
    if ($action === 'vendor_ping') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        $live = lc_live_owned($pdo, $liveId, $uid);
        if ($live['status'] === 'live') $pdo->prepare('UPDATE nouru_live_events SET last_vendor_ping = NOW() WHERE id = ?')->execute([$liveId]);
        lc_json(['success' => true, 'status' => $live['status'], 'stats' => lc_stats($pdo, $liveId), 'intervention_requests' => lc_interventions($pdo, $liveId)]);
    }

    // Bilan du live (vendeur propriétaire, ou administrateur).
    if ($action === 'live_report') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        $st = $pdo->prepare('SELECT * FROM nouru_live_events WHERE id = ? LIMIT 1');
        $st->execute([$liveId]);
        $live = $st->fetch(PDO::FETCH_ASSOC);
        if (!$live) lc_json(['success' => false, 'error' => 'live_not_found'], 404);
        $isAdmin = strtolower((string)($_SESSION['customer']['type_user'] ?? '')) === 'admin';
        if ((int)$live['owner_customer_id'] !== $uid && !$isAdmin) lc_json(['success' => false, 'error' => 'live_not_owned'], 403);
        lc_json(['success' => true, 'report' => lp_report($pdo, $live)]);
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
        $uid = lc_user_id() ?: null;
        // Une personne = une ligne : la clé vient du serveur (compte connecté ou session), jamais du téléphone.
        $sessionKey = $uid ? ('u' . $uid) : ('a' . (session_id() ?: bin2hex(random_bytes(8))));
        $liveCheck = $pdo->prepare('SELECT status FROM nouru_live_events WHERE id = ?');
        $liveCheck->execute([$liveId]);
        $liveStatus = $liveCheck->fetchColumn();
        if ($liveStatus === false) lc_json(['success' => false, 'error' => 'live_not_found'], 404);
        if ($liveStatus !== 'live') lc_json(['success' => false, 'error' => 'live_not_active', 'status' => (string)$liveStatus], 409);
        $st = $pdo->prepare("INSERT INTO nouru_live_viewers (live_id, session_key, user_id, last_seen) VALUES (?,?,?,NOW()) ON DUPLICATE KEY UPDATE user_id=VALUES(user_id), last_seen=NOW(), left_at=NULL");
        $st->execute([$liveId, $sessionKey, $uid]);
        // Message du système : « X a rejoint le live » (une seule fois par personne et par période).
        if ($uid) {
            try {
                $own = $pdo->prepare('SELECT owner_customer_id FROM nouru_live_events WHERE id = ?');
                $own->execute([$liveId]);
                if ((int)$own->fetchColumn() !== (int)$uid) {
                    $seen = $pdo->prepare("SELECT COUNT(*) FROM nouru_live_comments WHERE live_id = ? AND user_id = ? AND message = 'a rejoint le live' AND created_at >= (NOW() - INTERVAL 6 HOUR)");
                    $seen->execute([$liveId, $uid]);
                    if ((int)$seen->fetchColumn() === 0) {
                        $pdo->prepare("INSERT INTO nouru_live_comments (live_id, user_id, message) VALUES (?,?,'a rejoint le live')")->execute([$liveId, $uid]);
                    }
                }
            } catch (Throwable $e) { error_log('live join message: ' . $e->getMessage()); }
        }
        lc_json(['success' => true, 'session_key' => $sessionKey, 'stats' => lc_stats($pdo, $liveId), 'comments' => lc_comments($pdo, $liveId, 40), 'intervention_requests' => lc_interventions($pdo, $liveId)]);
    }

    if ($action === 'viewer_leave') {
        $liveId = (int)($input['live_id'] ?? 0);
        $uid = lc_user_id() ?: null;
        $sessionKey = $uid ? ('u' . $uid) : ('a' . (session_id() ?: ''));
        if ($liveId > 0) $pdo->prepare('UPDATE nouru_live_viewers SET left_at = NOW() WHERE live_id = ? AND session_key = ?')->execute([$liveId, $sessionKey]);
        lc_json(['success' => true]);
    }

    // Commentaires paginés (anciens messages à la demande).
    if ($action === 'comments') {
        $liveId = (int)($input['live_id'] ?? 0);
        $beforeId = (int)($input['before_id'] ?? 0);
        $limit = max(1, min(60, (int)($input['limit'] ?? 30)));
        if ($liveId <= 0) lc_json(['success' => false, 'error' => 'missing_live_id'], 400);
        $sql = "SELECT c.id, c.user_id, c.message, c.created_at, cu.cust_name, cu.photo_profil,
                       CASE WHEN c.user_id = l.owner_customer_id THEN 'Fournisseur' ELSE 'Client' END AS role
                FROM nouru_live_comments c INNER JOIN nouru_live_events l ON l.id = c.live_id
                LEFT JOIN tbl_customer cu ON cu.cust_id = c.user_id
                WHERE c.live_id = ? AND c.status = 'visible'" . ($beforeId > 0 ? ' AND c.id < ?' : '') . ' ORDER BY c.id DESC LIMIT ' . $limit;
        $st = $pdo->prepare($sql);
        $st->execute($beforeId > 0 ? [$liveId, $beforeId] : [$liveId]);
        $rows = array_reverse($st->fetchAll(PDO::FETCH_ASSOC) ?: []);
        lc_json(['success' => true, 'has_more' => count($rows) === $limit, 'comments' => array_map(static fn($r) => [
            'id' => (string)$r['id'], 'user_id' => (int)$r['user_id'], 'user' => (string)($r['cust_name'] ?: 'Client'),
            'message' => (string)$r['message'], 'created_at' => (string)$r['created_at'],
            'avatar_url' => lc_avatar_url($r['photo_profil'] ?? ''), 'role' => (string)$r['role'], 'badge' => (string)$r['role'],
        ], $rows)]);
    }

    if ($action === 'comment') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        $message = mb_substr(lc_str($input['message'] ?? ''), 0, 500);
        if ($liveId <= 0 || $message === '') lc_json(['success' => false, 'error' => 'invalid_comment'], 400);
        $liveCheck = $pdo->prepare('SELECT status, allow_comments, owner_customer_id FROM nouru_live_events WHERE id = ?');
        $liveCheck->execute([$liveId]);
        $liveInfo = $liveCheck->fetch(PDO::FETCH_ASSOC);
        if (!$liveInfo) lc_json(['success' => false, 'error' => 'live_not_found'], 404);
        if ($liveInfo['status'] !== 'live') lc_json(['success' => false, 'error' => 'live_not_active'], 409);
        // Le vendeur et ses modérateurs écrivent toujours ; les autres seulement si les commentaires sont ouverts.
        if ((int)$liveInfo['allow_comments'] !== 1 && (int)$liveInfo['owner_customer_id'] !== $uid && !lp_is_moderator($pdo, $liveId, $uid)) {
            lc_json(['success' => false, 'error' => 'comments_disabled'], 403);
        }
        $lastMod = $pdo->prepare("SELECT action FROM nouru_live_moderation WHERE live_id=? AND target_user_id=? AND action IN ('ban','unban') ORDER BY id DESC LIMIT 1");
        $lastMod->execute([$liveId, $uid]);
        if ($lastMod->fetchColumn() === 'ban') lc_json(['success' => false, 'error' => 'user_banned'], 403);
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
        $liveCheck = $pdo->prepare('SELECT status, allow_reactions FROM nouru_live_events WHERE id = ?');
        $liveCheck->execute([$liveId]);
        $liveInfo = $liveCheck->fetch(PDO::FETCH_ASSOC);
        if (!$liveInfo || $liveInfo['status'] !== 'live') lc_json(['success' => false, 'error' => 'live_not_active'], 409);
        if ((int)$liveInfo['allow_reactions'] !== 1) lc_json(['success' => false, 'error' => 'reactions_disabled'], 403);
        if (lp_rate_limited('react:' . $liveId, 12, 10)) lc_json(['success' => false, 'error' => 'rate_limited'], 429);
        $reaction = preg_replace('/[^a-z0-9_:-]/i', '', lc_str($input['reaction'] ?? 'like')) ?: 'like';
        $uid = lc_user_id();
        // Tapotements groupés par le téléphone : chaque tapotement compte, au plus 15 par envoi.
        $count = max(1, min(15, (int)($input['count'] ?? 1)));
        $firstLike = false;
        if ($uid > 0) {
            $had = $pdo->prepare('SELECT 1 FROM nouru_live_reactions WHERE live_id = ? AND user_id = ? LIMIT 1');
            $had->execute([$liveId, $uid]);
            $firstLike = !$had->fetchColumn();
        }
        $values = implode(',', array_fill(0, $count, '(?,?,?)'));
        $params = [];
        for ($k = 0; $k < $count; $k++) array_push($params, $liveId, $uid ?: null, $reaction);
        $pdo->prepare("INSERT INTO nouru_live_reactions (live_id, user_id, reaction) VALUES $values")->execute($params);
        // Un seul message « a aimé le live » par personne (les rafales ne remplissent plus le chat).
        if ($uid > 0 && $firstLike) {
            lc_insert_live_message($pdo, $liveId, $uid, lc_customer_name($pdo, $uid) . " a aime le live.");
        }
        lc_json(['success' => true, 'stats' => lc_stats($pdo, $liveId), 'comments' => lc_comments($pdo, $liveId, 50), 'intervention_requests' => lc_interventions($pdo, $liveId)]);
    }

    // Réglage du programme ambassadeur par le vendeur (désactivé par défaut).
    if ($action === 'save_ambassador') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        if ($liveId <= 0) lc_json(['success' => false, 'error' => 'missing_live_id'], 400);
        lc_live_owned($pdo, $liveId, $uid);
        $enabled = lc_bool($input['enabled'] ?? 0);
        $discount = round(max(1, min(50, (float)($input['discount_percent'] ?? 5))), 2);
        $commission = round(max(0, min(30, (float)($input['commission_percent'] ?? 5))), 2);
        $wasEnabled = $pdo->prepare('SELECT ambassador_enabled FROM nouru_live_events WHERE id = ?');
        $wasEnabled->execute([$liveId]);
        $was = (int)$wasEnabled->fetchColumn() === 1;
        $pdo->prepare('UPDATE nouru_live_events SET ambassador_enabled = ?, ambassador_discount = ?, ambassador_commission = ? WHERE id = ?')
            ->execute([$enabled, $discount, $commission, $liveId]);
        // Les codes déjà distribués suivent les nouveaux réglages (réduction, commission, activation).
        if (nf_table_exists($pdo, 'nouru_coupon_extensions')) {
            $pdo->prepare("UPDATE tbl_coupons c JOIN nouru_coupon_extensions e ON e.coupon_id = c.id
                            SET c.discount_value = ?, c.status = ?, e.affiliate_commission_rate = ?
                            WHERE e.live_id = ? AND e.coupon_category = 'influencer' AND e.affiliate_cust_id IS NOT NULL")
                ->execute([$discount, $enabled, $commission, $liveId]);
        }
        if ($enabled && !$was) {
            $pct = rtrim(rtrim(number_format($discount, 2, '.', ''), '0'), '.');
            lc_insert_live_message($pdo, $liveId, $uid, "Le fournisseur a ouvert le programme ambassadeur : partagez votre code, vos proches ont -$pct %.");
        }
        $st = $pdo->prepare('SELECT * FROM nouru_live_events WHERE id = ? LIMIT 1');
        $st->execute([$liveId]);
        lc_json(['success' => true, 'ambassador' => lc_ambassador_settings($st->fetch(PDO::FETCH_ASSOC) ?: [])]);
    }

    // Code ambassadeur d'un spectateur : créé à la première demande, le même ensuite.
    if ($action === 'ambassador_coupon') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        if ($liveId <= 0) lc_json(['success' => false, 'error' => 'missing_live_id'], 400);
        $st = $pdo->prepare('SELECT * FROM nouru_live_events WHERE id = ? LIMIT 1');
        $st->execute([$liveId]);
        $live = $st->fetch(PDO::FETCH_ASSOC);
        if (!$live) lc_json(['success' => false, 'error' => 'live_not_found'], 404);
        $settings = lc_ambassador_settings($live);
        if (!$settings['enabled']) lc_json(['success' => false, 'error' => 'ambassador_disabled'], 409);
        if ((int)$live['owner_customer_id'] === $uid) lc_json(['success' => false, 'error' => 'owner_cannot_request'], 403);
        if (!nf_table_exists($pdo, 'nouru_coupon_extensions')) lc_json(['success' => false, 'error' => 'coupons_unavailable'], 503);
        $find = $pdo->prepare("SELECT c.* FROM tbl_coupons c JOIN nouru_coupon_extensions e ON e.coupon_id = c.id
                               WHERE e.live_id = ? AND e.affiliate_cust_id = ? AND e.coupon_category = 'influencer' ORDER BY c.id DESC LIMIT 1");
        $find->execute([$liveId, $uid]);
        $coupon = $find->fetch(PDO::FETCH_ASSOC);
        if (!$coupon) {
            $pdo->beginTransaction();
            try {
                nf_activate_affiliate($pdo, $uid);
                $code = '';
                for ($k = 0; $k < 8 && $code === ''; $k++) {
                    $try = 'L' . strtoupper(base_convert((string)$liveId, 10, 36)) . strtoupper(base_convert((string)$uid, 10, 36)) . strtoupper(bin2hex(random_bytes(2)));
                    $dupe = $pdo->prepare('SELECT 1 FROM tbl_coupons WHERE UPPER(code) = ? LIMIT 1');
                    $dupe->execute([$try]);
                    if (!$dupe->fetchColumn()) $code = $try;
                }
                if ($code === '') throw new RuntimeException('code_generation_failed');
                $pdo->prepare("INSERT INTO tbl_coupons (boutique_id, code, discount_type, discount_value, min_order_amount, max_discount, start_date, end_date, is_automatic, is_global, usage_limit, used_count, per_user_limit, target_group, status, description)
                                VALUES (?, ?, 'percentage', ?, 0, NULL, NOW(), (NOW() + INTERVAL 7 DAY), 0, 0, NULL, 0, 1, 'all', 1, ?)")
                    ->execute([(int)$live['boutique_id'], $code, $settings['discount_percent'], 'Code ambassadeur du live #' . $liveId]);
                $couponId = (int)$pdo->lastInsertId();
                $pdo->prepare("INSERT INTO nouru_coupon_extensions (coupon_id, coupon_category, affiliate_cust_id, live_id, affiliate_commission_rate) VALUES (?, 'influencer', ?, ?, ?)")
                    ->execute([$couponId, $uid, $liveId, $settings['commission_percent']]);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('ambassador_coupon: ' . $e->getMessage());
                lc_json(['success' => false, 'error' => 'coupon_creation_failed'], 500);
            }
            $find->execute([$liveId, $uid]);
            $coupon = $find->fetch(PDO::FETCH_ASSOC);
            lc_insert_live_message($pdo, $liveId, $uid, lc_customer_name($pdo, $uid) . ' est devenu ambassadeur du live.');
        }
        $earned = [];
        if (nf_table_exists($pdo, 'nouru_affiliate_commissions')) {
            $e = $pdo->prepare("SELECT currency, SUM(commission_amount) total, COUNT(*) n FROM nouru_affiliate_commissions WHERE coupon_id = ? AND status <> 'reversed' GROUP BY currency");
            $e->execute([(int)$coupon['id']]);
            foreach ($e->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) $earned[] = ['currency' => (string)$r['currency'], 'amount' => (float)$r['total'], 'orders' => (int)$r['n']];
        }
        $shop = lc_boutique_brand($pdo, (int)$live['boutique_id'])['name'];
        $pct = rtrim(rtrim(number_format($settings['discount_percent'], 2, '.', ''), '0'), '.');
        lc_json([
            'success' => true,
            'code' => (string)$coupon['code'],
            'discount_percent' => $settings['discount_percent'],
            'commission_percent' => $settings['commission_percent'],
            'expires_at' => (string)($coupon['end_date'] ?? ''),
            'uses' => (int)($coupon['used_count'] ?? 0),
            'earned' => $earned,
            'share_text' => 'Je suis en live avec ' . ($shop !== '' ? $shop : 'une boutique') . ' sur Nourú. Avec mon code ' . $coupon['code'] . ' vous avez -' . $pct . ' % sur vos achats.',
        ]);
    }

    if ($action === 'pin_product') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        $productId = (int)($input['product_id'] ?? 0);
        if (!lc_is_animator($pdo, $liveId, $uid)) lc_live_owned($pdo, $liveId, $uid);
        $pdo->prepare('UPDATE nouru_live_products SET is_pinned = 0 WHERE live_id = ?')->execute([$liveId]);
        $pdo->prepare('UPDATE nouru_live_products SET is_pinned = 1 WHERE live_id = ? AND product_id = ?')->execute([$liveId, $productId]);
        $pdo->prepare('UPDATE nouru_live_events SET pinned_product_id = ? WHERE id = ?')->execute([$productId ?: null, $liveId]);
        lc_json(['success' => true, 'products' => lc_products($pdo, $liveId)]);
    }

    // Coupon du live : créé ici (pas un simple texte), valable dans le panier pour les produits ciblés.
    if ($action === 'create_live_coupon') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        $live = lc_live_owned($pdo, $liveId, $uid);
        $scope = lc_str($input['scope'] ?? 'product') === 'all' ? 'all' : 'product';
        $type = lc_str($input['discount_type'] ?? 'percentage') === 'fixed' ? 'fixed' : 'percentage';
        $value = round((float)str_replace(',', '.', (string)($input['discount_value'] ?? 0)), 2);
        $hours = max(1, min(72, (int)($input['hours'] ?? 24)));
        $limit = max(0, min(10000, (int)($input['usage_limit'] ?? 0)));
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', lc_str($input['code'] ?? '')));
        if ($code !== '' && (strlen($code) < 4 || strlen($code) > 20)) lc_json(['success' => false, 'error' => 'Code de 4 à 20 lettres ou chiffres.'], 422);

        $rows = $pdo->prepare('SELECT lp.id, lp.product_id, COALESCE(lp.price_live, p.p_current_price) AS price FROM nouru_live_products lp JOIN tbl_product p ON p.p_id = lp.product_id WHERE lp.live_id = ?' . ($scope === 'product' ? ' AND lp.product_id = ?' : ''));
        $rows->execute($scope === 'product' ? [$liveId, (int)($input['product_id'] ?? 0)] : [$liveId]);
        $targets = $rows->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if (!$targets) lc_json(['success' => false, 'error' => $scope === 'product' ? 'Ce produit n\'est pas dans le live.' : 'Ajoutez d\'abord des produits au live.'], 422);
        $minPrice = min(array_map(static fn($r) => (float)$r['price'], $targets));
        if ($type === 'percentage' && ($value < 1 || $value > 90)) lc_json(['success' => false, 'error' => 'Réduction entre 1 et 90 %.'], 422);
        if ($type === 'fixed' && ($value <= 0 || $value >= $minPrice)) lc_json(['success' => false, 'error' => 'Le montant doit être inférieur au prix du produit le moins cher ciblé.'], 422);
        if ($code !== '') {
            $dup = $pdo->prepare('SELECT 1 FROM tbl_coupons WHERE UPPER(code) = ? LIMIT 1');
            $dup->execute([$code]);
            if ($dup->fetchColumn()) lc_json(['success' => false, 'error' => 'Ce code existe déjà : choisissez-en un autre.'], 409);
        } else {
            $code = lc_live_coupon_code($pdo, $liveId);
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare("INSERT INTO tbl_coupons (boutique_id, code, discount_type, discount_value, min_order_amount, max_discount, start_date, end_date, is_automatic, is_global, usage_limit, used_count, per_user_limit, target_group, status, created_at, description)
                VALUES (?, ?, ?, ?, 0, 0, NOW(), DATE_ADD(NOW(), INTERVAL ? HOUR), 0, 0, ?, 0, 1, 'all', 1, NOW(), ?)")
                ->execute([(int)$live['boutique_id'], $code, $type, $value, $hours, $limit, 'Coupon du live #' . $liveId]);
            $couponId = (int)$pdo->lastInsertId();
            $pdo->prepare("INSERT INTO nouru_coupon_extensions (coupon_id, coupon_category, live_id) VALUES (?, 'live', ?)")->execute([$couponId, $liveId]);
            $link = $pdo->prepare('INSERT INTO tbl_coupon_products (coupon_id, product_id) VALUES (?, ?)');
            $tag = $pdo->prepare('UPDATE nouru_live_products SET coupon_code = ? WHERE id = ?');
            foreach ($targets as $t) {
                $link->execute([$couponId, (int)$t['product_id']]);
                $tag->execute([$code, (int)$t['id']]);
            }
            $label = $type === 'percentage' ? '-' . rtrim(rtrim(number_format($value, 1, ',', ''), '0'), ',') . ' %' : '-' . rtrim(rtrim(number_format($value, 2, ',', ' '), '0'), ',');
            $what = $scope === 'all' ? 'tous les produits du live' : (string)($pdo->query('SELECT p_name FROM tbl_product WHERE p_id = ' . (int)$targets[0]['product_id'])->fetchColumn() ?: 'ce produit');
            lc_insert_live_message($pdo, $liveId, $uid, '🎟 Coupon ' . $code . ' : ' . $label . ' sur ' . $what . ' (à saisir dans le panier).');
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
        lc_json(['success' => true, 'coupon' => ['id' => $couponId, 'code' => $code, 'label' => $label, 'scope' => $scope, 'products' => count($targets)], 'products' => lc_products($pdo, $liveId), 'comments' => lc_comments($pdo, $liveId, 50)]);
    }

    if ($action === 'remove_live_coupon') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        lc_live_owned($pdo, $liveId, $uid);
        $code = strtoupper(lc_str($input['code'] ?? ''));
        if ($code === '') lc_json(['success' => false, 'error' => 'missing_code'], 422);
        // Seuls les coupons de CE live sont désactivés ; un code de Promotions reste intact (il est juste retiré du produit).
        $pdo->prepare("UPDATE tbl_coupons c JOIN nouru_coupon_extensions e ON e.coupon_id = c.id SET c.status = 0 WHERE UPPER(c.code) = ? AND e.live_id = ?")->execute([$code, $liveId]);
        $pdo->prepare('UPDATE nouru_live_products SET coupon_code = NULL WHERE live_id = ? AND UPPER(coupon_code) = ?')->execute([$liveId, $code]);
        lc_json(['success' => true, 'products' => lc_products($pdo, $liveId)]);
    }

    if ($action === 'track_event') {
        $liveId = (int)($input['live_id'] ?? 0);
        if ($liveId <= 0) lc_json(['success' => false, 'error' => 'missing_live_id'], 400);
        $eventType = preg_replace('/[^a-z0-9_]/i', '', lc_str($input['event_type'] ?? ''));
        // « purchase » est écrit uniquement par le serveur à partir des vraies commandes : jamais par le téléphone.
        if (!in_array($eventType, ['share','cart_add','product_click','coupon_used','follow'], true)) {
            lc_json(['success' => false, 'error' => 'invalid_event_type'], 400);
        }
        if (lp_rate_limited('track:' . $liveId, 40, 60)) lc_json(['success' => false, 'error' => 'rate_limited'], 429);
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
            if ($eventType === 'cart_add') lc_insert_live_message($pdo, $liveId, $uid, $name . ' a ajouté ' . $productName . ' au panier' . nouru_live_stock_phrase($pdo, $liveId, $productId) . '.');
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

    if ($action === 'create_live_checkout' || $action === 'purchase_live_product') {
        // Ces deux chemins acceptaient un prix venant du téléphone et ne passaient pas par une commande réelle.
        lc_json(['success' => false, 'error' => 'use_central_cart', 'message' => 'Ajoutez le produit au panier : le paiement du live passe par le panier NOURU.'], 410);
    }

    if ($action === 'live_quote') {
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
        $liveSt = $pdo->prepare('SELECT * FROM nouru_live_events WHERE id = ? LIMIT 1');
        $liveSt->execute([$liveId]);
        $liveRow = $liveSt->fetch(PDO::FETCH_ASSOC);
        if (!$liveRow || $liveRow['status'] !== 'live') lc_json(['success' => false, 'error' => 'live_not_active'], 409);
        if ((int)$liveRow['owner_customer_id'] === $uid) lc_json(['success' => false, 'error' => 'owner_cannot_request'], 400);
        if (isset($liveRow['allow_video_guests']) && (int)$liveRow['allow_video_guests'] !== 1) {
            lc_json(['success' => false, 'error' => 'guests_disabled'], 403);
        }
        // Une seule ligne par spectateur et par live : une nouvelle demande réactive l'ancienne, sans doublon.
        $st = $pdo->prepare('SELECT id, status FROM nouru_live_interventions WHERE live_id = ? AND requester_user_id = ? ORDER BY id DESC LIMIT 1');
        $st->execute([$liveId, $uid]);
        $existing = $st->fetch(PDO::FETCH_ASSOC);
        $announce = true;
        if ($existing) {
            $requestId = (int)$existing['id'];
            if ($existing['status'] === 'accepted') {
                $announce = false; // déjà accepté : on garde l'acceptation
            } else {
                $pdo->prepare("UPDATE nouru_live_interventions SET status='pending', updated_at=NOW() WHERE id=?")->execute([$requestId]);
            }
        } else {
            $pdo->prepare('INSERT INTO nouru_live_interventions (live_id, user_id, requester_user_id, status) VALUES (?,?,?,?)')->execute([$liveId, $uid, $uid, 'pending']);
            $requestId = (int)$pdo->lastInsertId();
        }
        if ($announce) lc_insert_live_message($pdo, $liveId, $uid, 'demande a intervenir en video.');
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

    // L'invité arrête lui-même son intervention (sa caméra et son micro sont coupés côté serveur).
    if ($action === 'intervention_stop') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        if ($liveId <= 0) lc_json(['success' => false, 'error' => 'missing_live_id'], 400);
        $pdo->prepare("UPDATE nouru_live_interventions SET status='removed', updated_at=NOW() WHERE live_id = ? AND requester_user_id = ? AND status IN ('pending','waiting','accepted')")->execute([$liveId, $uid]);
        $liveSt = $pdo->prepare('SELECT * FROM nouru_live_events WHERE id = ? LIMIT 1');
        $liveSt->execute([$liveId]);
        $liveRow = $liveSt->fetch(PDO::FETCH_ASSOC);
        if ($liveRow) lc_sync_guest_media($pdo, $liveRow, $uid, 'removed', false, false);
        lc_json(['success' => true, 'requests' => lc_interventions($pdo, $liveId), 'stats' => lc_stats($pdo, $liveId), 'comments' => lc_comments($pdo, $liveId, 50)]);
    }

    // Le vendeur active ou désactive la caméra / le micro d'un invité accepté.
    if ($action === 'intervention_media') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        $requestId = (int)($input['request_id'] ?? 0);
        if ($liveId <= 0 || $requestId <= 0) lc_json(['success' => false, 'error' => 'missing_intervention'], 400);
        $live = lc_live_owned($pdo, $liveId, $uid);
        $st = $pdo->prepare('SELECT * FROM nouru_live_interventions WHERE id = ? AND live_id = ? LIMIT 1');
        $st->execute([$requestId, $liveId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) lc_json(['success' => false, 'error' => 'intervention_not_found'], 404);
        $cam = array_key_exists('camera', $input) ? (!empty($input['camera']) ? 1 : 0) : (int)($row['cam_allowed'] ?? 1);
        $mic = array_key_exists('microphone', $input) ? (!empty($input['microphone']) ? 1 : 0) : (int)($row['mic_allowed'] ?? 1);
        $pdo->prepare('UPDATE nouru_live_interventions SET cam_allowed = ?, mic_allowed = ?, updated_at = NOW() WHERE id = ?')->execute([$cam, $mic, $requestId]);
        $synced = lc_sync_guest_media($pdo, $live, (int)$row['requester_user_id'], (string)$row['status'], $cam === 1, $mic === 1);
        lc_json(['success' => true, 'synced' => $synced, 'requests' => lc_interventions($pdo, $liveId)]);
    }

    if ($action === 'intervention_action') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        $requestId = (int)($input['request_id'] ?? 0);
        $status = lc_str($input['status'] ?? 'waiting');
        if (!in_array($status, ['waiting','accepted','refused','removed'], true)) $status = 'waiting';
        if ($liveId <= 0 || $requestId <= 0) lc_json(['success' => false, 'error' => 'missing_intervention'], 400);
        $live = lc_live_owned($pdo, $liveId, $uid);
        if ($status === 'accepted') {
            $count = $pdo->prepare("SELECT COUNT(*) FROM nouru_live_interventions WHERE live_id = ? AND status = 'accepted' AND id <> ?");
            $count->execute([$liveId, $requestId]);
            if ((int)$count->fetchColumn() >= 3) lc_json(['success' => false, 'error' => 'guest_limit_reached'], 409);
        }
        // Une acceptation repart toujours avec caméra et micro autorisés.
        $reset = ($status === 'accepted') ? ', cam_allowed = 1, mic_allowed = 1' : '';
        $pdo->prepare('UPDATE nouru_live_interventions SET status = ?' . $reset . ', updated_at = NOW() WHERE id = ? AND live_id = ?')->execute([$status, $requestId, $liveId]);
        $requesterName = 'le client';
        $requester = $pdo->prepare('SELECT requester_user_id FROM nouru_live_interventions WHERE id = ? AND live_id = ? LIMIT 1');
        $requester->execute([$requestId, $liveId]);
        $requesterId = (int)$requester->fetchColumn();
        if ($requesterId > 0) {
            $requesterName = lc_customer_name($pdo, $requesterId);
            if ($status !== 'accepted') lc_sync_guest_media($pdo, $live, $requesterId, $status, false, false);
        }
        lc_insert_live_message($pdo, $liveId, $uid, lc_intervention_status_message($status, $requesterName));
        lc_json([
            'success' => true,
            'requests' => lc_interventions($pdo, $liveId),
            'stats' => lc_stats($pdo, $liveId),
            'comments' => lc_comments($pdo, $liveId, 50),
        ]);
    }

    // Modération : le vendeur et ses modérateurs désignés. Le serveur vérifie le rôle à chaque action.
    if ($action === 'moderate') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        [$liveRow, $role] = lp_require_moderation_role($pdo, $liveId, $uid);
        $moderation = lc_str($input['moderation'] ?? 'delete_message');
        $targetUser = (int)($input['target_user_id'] ?? 0);
        $commentId = (int)($input['comment_id'] ?? 0);
        if ($moderation === 'delete_message' && $commentId > 0) {
            $pdo->prepare("UPDATE nouru_live_comments SET status='deleted' WHERE id=? AND live_id=?")->execute([$commentId, $liveId]);
            if ((int)($liveRow['pinned_comment_id'] ?? 0) === $commentId) $pdo->prepare('UPDATE nouru_live_events SET pinned_comment_id = NULL WHERE id = ?')->execute([$liveId]);
        } elseif (($moderation === 'ban' || $moderation === 'unban') && $targetUser > 0) {
            if ($targetUser === (int)$liveRow['owner_customer_id'] || $targetUser === $uid || lp_is_moderator($pdo, $liveId, $targetUser)) {
                lc_json(['success' => false, 'error' => 'cannot_moderate_target'], 403);
            }
            if ($moderation === 'ban') {
                $pdo->prepare("UPDATE nouru_live_comments SET status='deleted' WHERE live_id=? AND user_id=? AND status='visible'")->execute([$liveId, $targetUser]);
            }
            $pdo->prepare("INSERT INTO nouru_live_moderation (live_id, target_user_id, moderator_user_id, action, reason) VALUES (?,?,?,?,?)")->execute([$liveId, $targetUser, $uid, $moderation, lc_str($input['reason'] ?? '')]);
            if ($moderation === 'ban') {
                // Un utilisateur exclu ne peut plus apparaître à l'écran.
                $pdo->prepare("UPDATE nouru_live_interventions SET status='removed', updated_at=NOW() WHERE live_id=? AND requester_user_id=? AND status IN ('pending','waiting','accepted')")->execute([$liveId, $targetUser]);
                lc_sync_guest_media($pdo, $liveRow, $targetUser, 'removed', false, false);
            }
        } elseif ($moderation === 'pin_comment' && $commentId > 0) {
            $ok = $pdo->prepare("SELECT COUNT(*) FROM nouru_live_comments WHERE id = ? AND live_id = ? AND status = 'visible'");
            $ok->execute([$commentId, $liveId]);
            if ((int)$ok->fetchColumn() === 0) lc_json(['success' => false, 'error' => 'comment_not_found'], 404);
            $pdo->prepare('UPDATE nouru_live_events SET pinned_comment_id = ? WHERE id = ?')->execute([$commentId, $liveId]);
        } elseif ($moderation === 'restore_message' && $commentId > 0) {
            $pdo->prepare("UPDATE nouru_live_comments SET status='visible' WHERE id=? AND live_id=? AND status='spam'")->execute([$commentId, $liveId]);
            $pdo->prepare('DELETE FROM nouru_live_comment_reports WHERE comment_id = ?')->execute([$commentId]);
        } elseif ($moderation === 'unpin_comment') {
            $pdo->prepare('UPDATE nouru_live_events SET pinned_comment_id = NULL WHERE id = ?')->execute([$liveId]);
        } else {
            lc_json(['success' => false, 'error' => 'invalid_moderation'], 400);
        }
        $fresh = $pdo->prepare('SELECT * FROM nouru_live_events WHERE id = ? LIMIT 1');
        $fresh->execute([$liveId]);
        lc_json(['success' => true, 'role' => $role, 'comments' => lc_comments($pdo, $liveId, 50), 'pinned_comment' => lp_pinned_comment($pdo, $fresh->fetch(PDO::FETCH_ASSOC))]);
    }

    // Animateur : le vendeur nomme (ou retire) une personne présente comme co-présentatrice.
    // Elle passe à l'écran (caméra et micro autorisés), présente les produits et répond au chat.
    if ($action === 'set_animator') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        $target = (int)($input['target_user_id'] ?? 0);
        $live = lc_live_owned($pdo, $liveId, $uid);
        if ($target <= 0 || $target === $uid) lc_json(['success' => false, 'error' => 'invalid_target'], 400);
        lc_animator_table($pdo);
        $name = lc_customer_name($pdo, $target);
        if (!empty($input['enabled'])) {
            $present = $pdo->prepare('SELECT 1 FROM nouru_live_viewers WHERE live_id = ? AND user_id = ? AND last_seen >= (NOW() - INTERVAL 10 MINUTE) LIMIT 1');
            $present->execute([$liveId, $target]);
            if (!$present->fetchColumn()) lc_json(['success' => false, 'error' => 'target_not_in_live'], 409);
            $count = $pdo->prepare('SELECT COUNT(*) FROM nouru_live_animators WHERE live_id = ?');
            $count->execute([$liveId]);
            if ((int)$count->fetchColumn() >= 2) lc_json(['success' => false, 'error' => 'animator_limit_reached'], 409);
            // À l'écran : même place qu'un invité accepté (3 au plus en même temps).
            $onScreen = $pdo->prepare("SELECT COUNT(*) FROM nouru_live_interventions WHERE live_id = ? AND status = 'accepted' AND requester_user_id <> ?");
            $onScreen->execute([$liveId, $target]);
            if ((int)$onScreen->fetchColumn() >= 3) lc_json(['success' => false, 'error' => 'guest_limit_reached'], 409);
            $pdo->prepare('INSERT IGNORE INTO nouru_live_animators (live_id, user_id, created_by) VALUES (?,?,?)')->execute([$liveId, $target, $uid]);
            $req = $pdo->prepare('SELECT id FROM nouru_live_interventions WHERE live_id = ? AND requester_user_id = ? ORDER BY id DESC LIMIT 1');
            $req->execute([$liveId, $target]);
            $reqId = (int)($req->fetchColumn() ?: 0);
            if ($reqId > 0) $pdo->prepare("UPDATE nouru_live_interventions SET status = 'accepted', cam_allowed = 1, mic_allowed = 1, updated_at = NOW() WHERE id = ?")->execute([$reqId]);
            else $pdo->prepare("INSERT INTO nouru_live_interventions (live_id, user_id, requester_user_id, status) VALUES (?,?,?, 'accepted')")->execute([$liveId, $target, $target]);
            lc_insert_live_message($pdo, $liveId, $uid, '🎙 ' . $name . ' anime le live avec le vendeur : posez-lui vos questions sur les produits.');
        } else {
            $pdo->prepare('DELETE FROM nouru_live_animators WHERE live_id = ? AND user_id = ?')->execute([$liveId, $target]);
            $pdo->prepare("UPDATE nouru_live_interventions SET status = 'removed', updated_at = NOW() WHERE live_id = ? AND requester_user_id = ? AND status IN ('pending','waiting','accepted')")->execute([$liveId, $target]);
            lc_sync_guest_media($pdo, $live, $target, 'removed', false, false);
            lc_insert_live_message($pdo, $liveId, $uid, $name . ' n\'anime plus le live. Merci !');
        }
        lc_json(['success' => true, 'animators' => lc_live_animators($pdo, $liveId), 'requests' => lc_interventions($pdo, $liveId), 'comments' => lc_comments($pdo, $liveId, 50)]);
    }

    // Fiche de l'animateur : questions du chat à traiter, produits (chiffres du live) et statistiques.
    if ($action === 'animator_brief') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        $liveSt = $pdo->prepare('SELECT * FROM nouru_live_events WHERE id = ? LIMIT 1');
        $liveSt->execute([$liveId]);
        $liveRow = $liveSt->fetch(PDO::FETCH_ASSOC);
        if (!$liveRow) lc_json(['success' => false, 'error' => 'live_not_found'], 404);
        $isOwner = (int)$liveRow['owner_customer_id'] === $uid;
        if (!$isOwner && !lc_is_animator($pdo, $liveId, $uid)) lc_json(['success' => false, 'error' => 'not_animator'], 403);
        // Questions : messages de spectateurs avec « ? » ou un mot d'achat, des 20 dernières minutes.
        $q = $pdo->prepare("SELECT c.id, c.user_id, c.message, c.created_at, cu.cust_name FROM nouru_live_comments c LEFT JOIN tbl_customer cu ON cu.cust_id = c.user_id
            WHERE c.live_id = ? AND c.status = 'visible' AND c.user_id <> ? AND c.created_at >= (NOW() - INTERVAL 20 MINUTE)
              AND (c.message LIKE '%?%' OR c.message REGEXP '(prix|combien|taille|couleur|dispo|stock|livr|retrait|paiement|reduc|promo|code)')
              AND c.message NOT REGEXP '(a ajout|vient de commander|vient d.acheter|suit maintenant|a partag|a aim|a vote|demande a intervenir|programme ambassadeur|est devenu ambassadeur|Coupon [A-Z0-9]+ :|est maintenant mod|anime le live|n.anime plus)'
            ORDER BY c.id DESC LIMIT 25");
        $q->execute([$liveId, (int)$liveRow['owner_customer_id']]);
        $questions = array_map(static fn($r) => ['id' => (string)$r['id'], 'user_id' => (int)$r['user_id'], 'user' => (string)($r['cust_name'] ?: 'Client'), 'message' => (string)$r['message'], 'created_at' => (string)$r['created_at']], $q->fetchAll(PDO::FETCH_ASSOC) ?: []);
        $perProduct = [];
        try {
            $pp = $pdo->prepare("SELECT product_id, SUM(event_type = 'cart_add') AS carts, SUM(event_type = 'purchase') AS orders, SUM(event_type = 'product_click') AS clicks FROM nouru_live_activity WHERE live_id = ? AND product_id IS NOT NULL GROUP BY product_id");
            $pp->execute([$liveId]);
            foreach ($pp->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) $perProduct[(int)$r['product_id']] = ['carts' => (int)$r['carts'], 'orders' => (int)$r['orders'], 'clicks' => (int)$r['clicks']];
        } catch (Throwable $e) {}
        $products = array_map(static function ($p) use ($perProduct) {
            return $p + ['live_stats' => $perProduct[(int)$p['product_id']] ?? ['carts' => 0, 'orders' => 0, 'clicks' => 0]];
        }, lc_products($pdo, $liveId, true));
        lc_json(['success' => true, 'role' => $isOwner ? 'owner' : 'animator', 'questions' => $questions, 'products' => $products, 'pinned_product_id' => (int)($liveRow['pinned_product_id'] ?? 0), 'stats' => lc_stats($pdo, $liveId), 'animators' => lc_live_animators($pdo, $liveId)]);
    }

    // File de modération (vendeur ou modérateur) : signalements d'abord, puis messages récents et personnes exclues.
    if ($action === 'moderation_queue') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        [, $role] = lp_require_moderation_role($pdo, $liveId, $uid);
        $reported = [];
        try {
            $st = $pdo->prepare("SELECT c.id, c.user_id, c.message, c.status, c.created_at, cu.cust_name, COUNT(r.id) AS reports, GROUP_CONCAT(DISTINCT r.reason SEPARATOR ', ') AS reasons
                FROM nouru_live_comment_reports r JOIN nouru_live_comments c ON c.id = r.comment_id LEFT JOIN tbl_customer cu ON cu.cust_id = c.user_id
                WHERE r.live_id = ? AND c.status IN ('visible','spam') GROUP BY c.id ORDER BY reports DESC, c.id DESC LIMIT 30");
            $st->execute([$liveId]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
                $reported[] = ['id' => (string)$r['id'], 'user_id' => (int)$r['user_id'], 'user' => (string)($r['cust_name'] ?: 'Client'), 'message' => (string)$r['message'], 'hidden' => $r['status'] === 'spam', 'reports' => (int)$r['reports'], 'reasons' => (string)$r['reasons'], 'created_at' => (string)$r['created_at']];
            }
        } catch (Throwable $e) {}
        $banned = [];
        try {
            $st = $pdo->prepare("SELECT m.target_user_id, cu.cust_name, MAX(m.id) AS last_id FROM nouru_live_moderation m LEFT JOIN tbl_customer cu ON cu.cust_id = m.target_user_id
                WHERE m.live_id = ? AND m.action IN ('ban','unban') GROUP BY m.target_user_id");
            $st->execute([$liveId]);
            $last = $pdo->prepare('SELECT action FROM nouru_live_moderation WHERE id = ?');
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
                $last->execute([(int)$r['last_id']]);
                if ($last->fetchColumn() === 'ban') $banned[] = ['user_id' => (int)$r['target_user_id'], 'user' => (string)($r['cust_name'] ?: 'Client')];
            }
        } catch (Throwable $e) {}
        lc_json(['success' => true, 'role' => $role, 'reported' => $reported, 'recent' => lc_comments($pdo, $liveId, 40), 'banned' => $banned, 'moderators' => lp_list_moderators($pdo, $liveId)]);
    }

    // Le vendeur désigne (ou retire) un modérateur parmi les personnes présentes dans son live.
    if ($action === 'set_moderator') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        $target = (int)($input['target_user_id'] ?? 0);
        [$liveRow] = lp_require_moderation_role($pdo, $liveId, $uid, true);
        if ($target <= 0 || $target === (int)$liveRow['owner_customer_id']) lc_json(['success' => false, 'error' => 'invalid_target'], 400);
        if (!empty($input['enabled'])) {
            $present = $pdo->prepare('SELECT 1 FROM nouru_live_viewers WHERE live_id = ? AND user_id = ? LIMIT 1');
            $present->execute([$liveId, $target]);
            if (!$present->fetchColumn()) lc_json(['success' => false, 'error' => 'target_not_in_live'], 409);
            $count = $pdo->prepare('SELECT COUNT(*) FROM nouru_live_moderators WHERE live_id = ?');
            $count->execute([$liveId]);
            if ((int)$count->fetchColumn() >= 5) lc_json(['success' => false, 'error' => 'moderator_limit_reached'], 409);
            $ins = $pdo->prepare('INSERT IGNORE INTO nouru_live_moderators (live_id, user_id, created_by) VALUES (?,?,?)');
            $ins->execute([$liveId, $target, $uid]);
            if ($ins->rowCount() > 0) lc_insert_live_message($pdo, $liveId, $uid, '🛡 ' . lc_customer_name($pdo, $target) . ' est maintenant modérateur du live.');
        } else {
            $del = $pdo->prepare('DELETE FROM nouru_live_moderators WHERE live_id = ? AND user_id = ?');
            $del->execute([$liveId, $target]);
            if ($del->rowCount() > 0) lc_insert_live_message($pdo, $liveId, $uid, lc_customer_name($pdo, $target) . ' n\'est plus modérateur.');
        }
        lc_json(['success' => true, 'moderators' => lp_list_moderators($pdo, $liveId)]);
    }

    if ($action === 'list_moderators') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        lp_require_moderation_role($pdo, $liveId, $uid, true);
        $people = $pdo->prepare("SELECT DISTINCT v.user_id, cu.cust_name FROM nouru_live_viewers v LEFT JOIN tbl_customer cu ON cu.cust_id = v.user_id
            WHERE v.live_id = ? AND v.user_id IS NOT NULL AND v.last_seen >= (NOW() - INTERVAL 10 MINUTE) LIMIT 40");
        $people->execute([$liveId]);
        lc_json(['success' => true, 'moderators' => lp_list_moderators($pdo, $liveId), 'animators' => lc_live_animators($pdo, $liveId), 'present' => array_map(static fn($r) => ['user_id' => (int)$r['user_id'], 'name' => (string)($r['cust_name'] ?: 'Spectateur')], $people->fetchAll(PDO::FETCH_ASSOC) ?: [])]);
    }

    // Signalement d'un commentaire par un spectateur (3 signalements masquent le message en attendant le vendeur).
    if ($action === 'report_comment') {
        $uid = lc_require_user();
        $liveId = (int)($input['live_id'] ?? 0);
        $commentId = (int)($input['comment_id'] ?? 0);
        if ($liveId <= 0 || $commentId <= 0) lc_json(['success' => false, 'error' => 'invalid_report'], 400);
        if (lp_rate_limited('report', 6, 60)) lc_json(['success' => false, 'error' => 'rate_limited'], 429);
        $own = $pdo->prepare("SELECT user_id FROM nouru_live_comments WHERE id = ? AND live_id = ? AND status = 'visible'");
        $own->execute([$commentId, $liveId]);
        $author = $own->fetchColumn();
        if ($author === false) lc_json(['success' => false, 'error' => 'comment_not_found'], 404);
        if ((int)$author === $uid) lc_json(['success' => false, 'error' => 'cannot_report_self'], 400);
        $pdo->prepare('INSERT IGNORE INTO nouru_live_comment_reports (live_id, comment_id, reporter_user_id, reason) VALUES (?,?,?,?)')->execute([$liveId, $commentId, $uid, mb_substr(lc_str($input['reason'] ?? 'abus'), 0, 120) ?: 'abus']);
        $n = $pdo->prepare('SELECT COUNT(*) FROM nouru_live_comment_reports WHERE comment_id = ?');
        $n->execute([$commentId]);
        if ((int)$n->fetchColumn() >= 3) $pdo->prepare("UPDATE nouru_live_comments SET status='spam' WHERE id = ? AND status = 'visible'")->execute([$commentId]);
        lc_json(['success' => true]);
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
