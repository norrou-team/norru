<?php
// ajax_logout_customer.php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('ajax_logout_customer');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');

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

if (session_status() === PHP_SESSION_NONE) session_start();

unset($_SESSION['customer']);
// Le panier appartenait à ce compte : il ne doit pas réapparaître pour le prochain compte connecté sur ce téléphone.
foreach (['cart_p_id','cart_variant_id','cart_size_id','cart_size_name','cart_color_id','cart_color_name','cart_p_qty','cart_p_current_price','cart_p_currency','cart_p_name','cart_p_featured_photo','cart_p_boutiques','cart_live_ids'] as $k) unset($_SESSION[$k]);

echo json_encode(['success' => true]);
