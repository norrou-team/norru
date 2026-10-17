<?php
require_once __DIR__ . '/_security_bootstrap.php'; // compression gzip des réponses
/**
 * Wishlist List API — Mobile
 * GET — returns the customer's wishlist (favorites).
 */

$_apiHeaders = function_exists('getallheaders') ? getallheaders() : [];
$_apiSid = $_apiHeaders['X-Session-Id'] ?? $_apiHeaders['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
if (is_string($_apiSid)) {
    $_apiSid = trim($_apiSid);
    if ($_apiSid !== '' && preg_match('/^[a-zA-Z0-9,-]{16,128}$/', $_apiSid)) {
        session_id($_apiSid);
    }
}
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

function _wl_str($v): string { return $v === null ? '' : trim((string)$v); }

function _wl_web_base(): string {
    $scriptName = _wl_str($_SERVER['SCRIPT_NAME'] ?? '');
    $scriptName = str_replace('\\', '/', $scriptName);
    $needles = ['/nouru_/app/api_php/', '/api/endpoints/php/'];
    $projectPath = '';
    foreach ($needles as $needle) {
        $pos = strpos($scriptName, $needle);
        if ($pos !== false) {
            $projectPath = rtrim(substr($scriptName, 0, $pos), '/');
            break;
        }
    }
    if ($projectPath === '') return '';
    $host = _wl_str($_SERVER['HTTP_HOST'] ?? '');
    if ($host === '') return $projectPath;
    $https = _wl_str($_SERVER['HTTPS'] ?? '');
    $scheme = ($https !== '' && strtolower($https) !== 'off') ? 'https' : 'http';
    return $scheme . '://' . $host . $projectPath;
}

function _wl_table_exists(PDO $pdo, string $table): bool {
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

function _wl_column_exists(PDO $pdo, string $table, string $column): bool {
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

if (!isset($_SESSION['customer']['cust_id'])) {
    echo json_encode(['success' => false, 'error' => 'not_logged_in', 'items' => [], 'count' => 0]);
    exit;
}

$cust_id = (int)$_SESSION['customer']['cust_id'];
$baseWeb = _wl_web_base();

try {
    $gallerySelect = '';
    if (_wl_table_exists($pdo, 'tbl_product_photo') && _wl_column_exists($pdo, 'tbl_product_photo', 'p_id')) {
        $photoCol = _wl_column_exists($pdo, 'tbl_product_photo', 'photo') ? 'photo' : (_wl_column_exists($pdo, 'tbl_product_photo', 'photo_url') ? 'photo_url' : '');
        if ($photoCol !== '') {
            $orderCol = _wl_column_exists($pdo, 'tbl_product_photo', 'id') ? 'pp.id ASC' : '1 ASC';
            $gallerySelect = ", (SELECT pp.`$photoCol` FROM tbl_product_photo pp WHERE pp.p_id = p.p_id ORDER BY $orderCol LIMIT 1) AS gallery_photo";
        }
    }
    $currencySelect = _wl_column_exists($pdo, 'tbl_product', 'product_currency') ? ', p.product_currency' : '';
    $stmt = $pdo->prepare(
        'SELECT f.id_produit AS p_id, p.p_name, p.p_current_price, p.p_old_price, p.p_featured_photo, p.p_qty, p.nom_boutique' . $currencySelect . $gallerySelect . '
         FROM favories f
         JOIN tbl_product p ON p.p_id = f.id_produit
         WHERE f.id_client = ? AND p.p_is_active = 1 AND NOT EXISTS (SELECT 1 FROM tbl_boutiques bv WHERE bv.nom_boutique = p.nom_boutique AND bv.actif = 0)
         ORDER BY f.id DESC'
    );
    $stmt->execute([$cust_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $items = [];
    foreach ($rows as $r) {
        $featured = _wl_str($r['p_featured_photo'] ?? '') ?: _wl_str($r['gallery_photo'] ?? '');
        $featured = ltrim(str_replace(['..\\', '../'], '', str_replace('\\', '/', $featured)), '/');
        $featured_url = '';
        if ($featured !== '' && $baseWeb !== '') {
            if (strpos($featured, '/') !== false) {
                $featured_url = $baseWeb . '/' . str_replace(' ', '%20', $featured);
            } else {
                $featured_url = $baseWeb . '/boutique/admin_fin/assets/uploads/' . rawurlencode($featured);
            }
        }
        $price = (float)($r['p_current_price'] ?? 0);
        $old_price = (float)($r['p_old_price'] ?? 0);
        $items[] = [
            'product_id' => (int)$r['p_id'],
            'name' => _wl_str($r['p_name'] ?? ''),
            'price' => $price,
            'old_price' => $old_price,
            'currency' => strtoupper(_wl_str($r['product_currency'] ?? 'CDF')) ?: 'CDF',
            'qty' => (int)($r['p_qty'] ?? 0),
            'boutique_name' => _wl_str($r['nom_boutique'] ?? ''),
            'image_url' => $featured_url,
        ];
    }

    echo json_encode([
        'success' => true,
        'items' => $items,
        'count' => count($items),
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    error_log('ajax_wishlist_list error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'server_error', 'items' => [], 'count' => 0]);
}
