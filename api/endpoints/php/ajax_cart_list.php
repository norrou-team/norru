<?php
/**
 * Cart List API — Mobile
 * GET — returns the current session cart as a list of lines.
 * POST — supports actions: update_qty {p_id, qty}, remove {p_id}, clear, toggle {p_id, selected}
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

function _ct_str($v): string { return $v === null ? '' : trim((string)$v); }

function _ct_web_base(): string {
    $scriptName = _ct_str($_SERVER['SCRIPT_NAME'] ?? '');
    $needle = '/api/endpoints/php/';
    $pos = strpos($scriptName, $needle);
    if ($pos === false) return '';
    $projectPath = rtrim(substr($scriptName, 0, $pos), '/');
    if ($projectPath === '') return '';
    $host = _ct_str($_SERVER['HTTP_HOST'] ?? '');
    if ($host === '') return $projectPath;
    $https = _ct_str($_SERVER['HTTPS'] ?? '');
    $scheme = ($https !== '' && strtolower($https) !== 'off') ? 'https' : 'http';
    return $scheme . '://' . $host . $projectPath;
}

$baseWeb = _ct_web_base();

$cart_keys = ['cart_p_id','cart_variant_id','cart_size_id','cart_size_name','cart_color_id','cart_color_name','cart_p_qty','cart_p_current_price','cart_p_name','cart_p_featured_photo','cart_p_boutiques'];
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
    $items = [];
    $count = count($_SESSION['cart_p_id']);
    for ($i = 0; $i < $count; $i++) {
        $pid = (int)($_SESSION['cart_p_id'][$i] ?? 0);
        if ($pid <= 0) continue;
        $name = _ct_str($_SESSION['cart_p_name'][$i] ?? '');
        $price = (float)($_SESSION['cart_p_current_price'][$i] ?? 0);
        $qty = max(1, (int)($_SESSION['cart_p_qty'][$i] ?? 1));
        $boutique = _ct_str($_SESSION['cart_p_boutiques'][$i] ?? '');
        $photo = _ct_str($_SESSION['cart_p_featured_photo'][$i] ?? '');
        $photo = ltrim(str_replace(['..\\', '../'], '', str_replace('\\', '/', $photo)), '/');
        $image_url = '';
        if ($photo !== '' && $baseWeb !== '') {
            $image_url = $baseWeb . '/boutique/admin_fin/assets/uploads/' . str_replace(' ', '%20', $photo);
        }
        // Optional: get old_price for promo display
        $old_price = 0.0;
        try {
            $st = $pdo->prepare('SELECT p_old_price FROM tbl_product WHERE p_id = ? LIMIT 1');
            $st->execute([$pid]);
            $old_price = (float)$st->fetchColumn();
        } catch (Exception $e) {}
        $size_name = _ct_str($_SESSION['cart_size_name'][$i] ?? '');
        $color_name = _ct_str($_SESSION['cart_color_name'][$i] ?? '');
        $items[] = [
            'product_id' => $pid,
            'name' => $name,
            'price' => $price,
            'old_price' => $old_price,
            'qty' => $qty,
            'boutique_name' => $boutique,
            'image_url' => $image_url,
            'size_name' => $size_name,
            'color_name' => $color_name,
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
