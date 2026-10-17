<?php
require_once __DIR__ . '/_security_bootstrap.php'; // compression gzip des réponses
/**
 * Cart List API — Mobile
 * GET — returns the current session cart as a list of lines.
 * POST — supports actions: update_qty {p_id, qty}, remove {p_id}, clear, toggle {p_id, selected}
 */

function _ct_allowed_origin(): string {
    $origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
    $allowed = array_filter(array_map('trim', preg_split('/\s*,\s*/', (string)getenv('NOURU_ALLOWED_ORIGINS')) ?: []));
    $fallback = ['http://localhost', 'http://127.0.0.1', 'http://192.168.', 'http://10.', 'http://172.'];
    foreach (array_merge($allowed, $fallback) as $candidate) {
        if ($origin !== '' && stripos($origin, $candidate) === 0) return $origin;
    }
    return $fallback[0];
}

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: ' . _ct_allowed_origin());
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Session-Id, X-Device-Id, X-Device-Name');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Vary: Origin');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$_apiHeaders = function_exists('getallheaders') ? getallheaders() : [];
$_apiSid = $_apiHeaders['X-Session-Id'] ?? $_apiHeaders['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
if (is_string($_apiSid)) {
    $_apiSid = trim($_apiSid);
    if ($_apiSid !== '' && preg_match('/^[a-zA-Z0-9,-]{16,128}$/', $_apiSid)) {
        session_id($_apiSid);
    }
}
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

function _ct_str($v): string { return $v === null ? '' : trim((string)$v); }

function _ct_table_exists(PDO $pdo, string $table): bool {
    // Structure lue depuis le cache (_schema_cache.php) : plus de SHOW … à chaque requête.
    require_once __DIR__ . '/_schema_cache.php';
    $__known = nouru_schema_has_table($pdo, (string)$table);
    if ($__known !== null) return $__known;
    try {
        $st = $pdo->prepare('SHOW TABLES LIKE ?');
        $st->execute([$table]);
        return (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function _ct_column_exists(PDO $pdo, string $table, string $column): bool {
    // Structure lue depuis le cache (_schema_cache.php) : plus de SHOW … à chaque requête.
    require_once __DIR__ . '/_schema_cache.php';
    $__known = nouru_schema_has_column($pdo, (string)$table, (string)$column);
    if ($__known !== null) return $__known;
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

function _ct_web_base(): string {
    $scriptName = str_replace('\\', '/', _ct_str($_SERVER['SCRIPT_NAME'] ?? ''));
    $projectPath = '';
    foreach (['/nouru_/app/api_php/', '/api_php/', '/api/endpoints/php/'] as $marker) {
        $pos = strpos($scriptName, $marker);
        if ($pos !== false) { $projectPath = rtrim(substr($scriptName, 0, $pos), '/'); break; }
    }
    $host = _ct_str($_SERVER['HTTP_HOST'] ?? '');
    if ($host === '') return $projectPath;
    $https = _ct_str($_SERVER['HTTPS'] ?? '');
    $scheme = ($https !== '' && strtolower($https) !== 'off') ? 'https' : 'http';
    return $scheme . '://' . $host . $projectPath;
}

$baseWeb = _ct_web_base();

function _ct_encode_url_path(string $path): string {
    $parts = array_values(array_filter(explode('/', str_replace('\\', '/', $path)), static fn($part) => $part !== ''));
    return implode('/', array_map('rawurlencode', $parts));
}

function _ct_product_media_url(string $raw, string $shop, string $baseWeb): string {
    $value = trim(str_replace('\\', '/', html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    if ($value === '' || $baseWeb === '') return '';

    if (preg_match('#^https?://#i', $value)) {
        $path = (string)(parse_url($value, PHP_URL_PATH) ?: '');
        $marker = '/00/htdocs/EVANTO/KIMRAH/';
        $markerPos = stripos($path, $marker);
        if ($markerPos === false) return $value;
        $value = substr($path, $markerPos + strlen($marker));
    }

    $value = rawurldecode(preg_replace('/[?#].*$/', '', $value) ?? $value);
    $value = ltrim(str_replace(['../', '..\\'], '', $value), '/');
    $root = dirname(__FILE__, 4);
    $shop = trim($shop);
    $basename = basename($value);
    $candidates = [];

    if (preg_match('#^(nouru_/app/src/uploads|boutique/admin_fin/assets/uploads)/#i', $value)) {
        $candidates[] = $value;
    } elseif (preg_match('#^src/uploads/#i', $value)) {
        $candidates[] = 'nouru_/app/' . $value;
    } elseif (preg_match('#^uploads/#i', $value)) {
        $candidates[] = 'nouru_/app/src/' . $value;
    } elseif (strpos($value, '/') !== false) {
        $candidates[] = $value;
        $candidates[] = 'nouru_/app/src/uploads/' . $value;
        $candidates[] = 'boutique/admin_fin/assets/uploads/' . $value;
    }

    if ($basename !== '') {
        if ($shop !== '') {
            $candidates[] = 'nouru_/app/src/uploads/product_photos/' . $shop . '/' . $basename;
            $candidates[] = 'boutique/admin_fin/assets/uploads/product_photos/' . $shop . '/' . $basename;
        }
        $candidates[] = 'nouru_/app/src/uploads/' . $basename;
        $candidates[] = 'nouru_/app/src/uploads/product_photos/' . $basename;
        $candidates[] = 'boutique/admin_fin/assets/uploads/' . $basename;
    }

    foreach (array_values(array_unique($candidates)) as $relative) {
        $relative = ltrim(str_replace('\\', '/', $relative), '/');
        if ($relative === '' || strpos($relative, '..') !== false) continue;
        if (is_file($root . '/' . $relative)) {
            return rtrim($baseWeb, '/') . '/' . _ct_encode_url_path($relative);
        }
    }

    if (preg_match('#^(nouru_/app/src/uploads|boutique/admin_fin/assets/uploads)/#i', $value)) {
        return rtrim($baseWeb, '/') . '/' . _ct_encode_url_path($value);
    }
    return $basename !== ''
        ? rtrim($baseWeb, '/') . '/boutique/admin_fin/assets/uploads/' . rawurlencode($basename)
        : '';
}

$cart_keys = ['cart_p_id','cart_variant_id','cart_size_id','cart_size_name','cart_color_id','cart_color_name','cart_p_qty','cart_p_current_price','cart_p_currency','cart_p_name','cart_p_featured_photo','cart_p_boutiques'];
foreach ($cart_keys as $k) if (!isset($_SESSION[$k]) || !is_array($_SESSION[$k])) $_SESSION[$k] = [];

// --- POST actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = _ct_str($_POST['action'] ?? '');
    $p_id = (int)($_POST['p_id'] ?? 0);
    if ($action === 'clear') {
        foreach ($cart_keys as $k) $_SESSION[$k] = [];
        echo json_encode(['success' => true, 'cleared' => true, 'count' => 0]);
        exit;
    }
    if ($p_id <= 0) { echo json_encode(['success' => false, 'error' => 'missing_p_id']); exit; }
    $idx = -1;
    foreach ($_SESSION['cart_p_id'] as $i => $v) { if ((int)$v === $p_id) { $idx = $i; break; } }
    if ($idx === -1) { echo json_encode(['success' => false, 'error' => 'not_in_cart']); exit; }

    if ($action === 'remove') {
        foreach ($cart_keys as $k) array_splice($_SESSION[$k], $idx, 1);
        echo json_encode(['success' => true, 'removed' => true, 'count' => count($_SESSION['cart_p_id'])]);
        exit;
    }
    if ($action === 'update_qty') {
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        $_SESSION['cart_p_qty'][$idx] = $qty;
        echo json_encode(['success' => true, 'updated' => true, 'qty' => $qty]);
        exit;
    }
    echo json_encode(['success' => false, 'error' => 'unknown_action']);
    exit;
}

// --- GET listing ---
try {
    require_once __DIR__ . '/_cart_offers.php';
    $cartCustomerId = (int)($_SESSION['customer']['cust_id'] ?? $_SESSION['customer']['id'] ?? 0);
    // Instantané du panier : la boutique voit quels clients ont ses produits en panier.
    nco_snapshot_sync($pdo, $cartCustomerId);
    $shopIdSt = $pdo->prepare('SELECT id FROM tbl_boutiques WHERE nom_boutique = ? LIMIT 1');
    $items = [];
    $count = count($_SESSION['cart_p_id']);
    for ($i = 0; $i < $count; $i++) {
        $pid = (int)($_SESSION['cart_p_id'][$i] ?? 0);
        if ($pid <= 0) continue;
        $qty = max(1, (int)($_SESSION['cart_p_qty'][$i] ?? 1));
        $dbProduct = [];
        try {
            $currencySelect = _ct_column_exists($pdo, 'tbl_product', 'product_currency') ? 'product_currency' : "'CDF' AS product_currency";
            $st = $pdo->prepare("SELECT p_name, p_current_price, p_old_price, p_featured_photo, nom_boutique, $currencySelect, p_qty FROM tbl_product WHERE p_id = ? LIMIT 1");
            $st->execute([$pid]);
            $dbProduct = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {}
        if (!$dbProduct) continue;
        $name = _ct_str($dbProduct['p_name'] ?? '');
        $price = (float)($dbProduct['p_current_price'] ?? 0);
        $boutique = _ct_str($dbProduct['nom_boutique'] ?? '');
        $photo = _ct_str($dbProduct['p_featured_photo'] ?? '');
        if ($photo === '' && _ct_table_exists($pdo, 'tbl_product_photo')) {
            $photoColumn = _ct_column_exists($pdo, 'tbl_product_photo', 'photo')
                ? 'photo'
                : (_ct_column_exists($pdo, 'tbl_product_photo', 'photo_name')
                    ? 'photo_name'
                    : (_ct_column_exists($pdo, 'tbl_product_photo', 'photo_url') ? 'photo_url' : ''));
            $productColumn = _ct_column_exists($pdo, 'tbl_product_photo', 'p_id')
                ? 'p_id'
                : (_ct_column_exists($pdo, 'tbl_product_photo', 'product_id') ? 'product_id' : '');
            if ($photoColumn !== '' && $productColumn !== '') {
                try {
                    $photoSt = $pdo->prepare("SELECT `$photoColumn` FROM tbl_product_photo WHERE `$productColumn` = ? LIMIT 1");
                    $photoSt->execute([$pid]);
                    $photo = _ct_str($photoSt->fetchColumn() ?: '');
                } catch (Throwable $e) {}
            }
        }
        $image_url = _ct_product_media_url($photo, $boutique, $baseWeb);
        $old_price = (float)($dbProduct['p_old_price'] ?? 0);
        $size_name = _ct_str($_SESSION['cart_size_name'][$i] ?? '');
        $color_name = _ct_str($_SESSION['cart_color_name'][$i] ?? '');
        $shopIdSt->execute([$boutique]);
        $boutiqueId = (int)($shopIdSt->fetchColumn() ?: 0);
        // Réduction personnelle de la boutique : prix réduit affiché, appliqué ensuite par le serveur au paiement.
        $offer = nco_active_offer($pdo, $cartCustomerId, $pid);
        if ($offer && (int)$offer['boutique_id'] !== $boutiqueId) $offer = null;
        $items[] = [
            'product_id' => $pid,
            'name' => $name,
            'price' => $offer ? nco_apply($price, $offer) : $price,
            'list_price' => $price,
            'offer' => $offer ? nco_offer_payload($offer, $price) : null,
            'boutique_id' => $boutiqueId,
            'old_price' => $old_price,
            'qty' => $qty,
            'boutique_name' => $boutique,
            'image_url' => $image_url,
            'size_name' => $size_name,
            'color_name' => $color_name,
            'currency' => strtoupper(_ct_str($dbProduct['product_currency'] ?? 'CDF')) ?: 'CDF',
            'stock' => (int)($dbProduct['p_qty'] ?? 0),
        ];
    }
    echo json_encode([
        'success' => true,
        'items' => $items,
        'count' => count($items),
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    error_log('ajax_cart_list error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'server_error', 'items' => [], 'count' => 0]);
}
