<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function _push_resolve_session_id(): ?string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? null;
    if (!is_string($sid) || trim($sid) === '') {
        $sid = $_SERVER['HTTP_X_SESSION_ID'] ?? null;
    }
    if (!is_string($sid) || trim($sid) === '') {
        $sid = $_POST['session_id'] ?? $_GET['session_id'] ?? null;
    }
    if (!is_string($sid)) {
        return null;
    }
    $sid = trim($sid);
    return $sid === '' ? null : $sid;
}

$sid = _push_resolve_session_id();
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid)) {
    session_id($sid);
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

$customer = $_SESSION['customer'] ?? null;
$me = is_array($customer) ? (int)($customer['cust_id'] ?? $customer['id'] ?? $customer['customer_id'] ?? 0) : 0;
if ($me <= 0) {
    echo json_encode(['success' => false, 'error' => 'Utilisateur non connecté']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$token = trim((string)($input['token'] ?? $_POST['token'] ?? ''));
if ($token === '') {
    echo json_encode(['success' => false, 'error' => 'Token manquant']);
    exit;
}

try {
    $stmt = $pdo->prepare('INSERT INTO push_tokens (user_id, token, updated_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE token = VALUES(token), updated_at = NOW()');
    $stmt->execute([$me, $token]);
    echo json_encode(['success' => true]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
}