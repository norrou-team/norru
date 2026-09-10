<?php
/**
 * api_conversation_archive.php
 * POST JSON {conv_id, perspective: "client"|"vendor", archived: 0|1}
 * Sets archived_by_cust or archived_by_vendor on tbl_conversations.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_conversation_archive');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function _resolve_session_id_arch(): ?string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? null;
    if (!is_string($sid) || trim($sid) === '') {
        $sid = $_SERVER['HTTP_X_SESSION_ID'] ?? null;
    }
    if (!is_string($sid)) return null;
    $sid = trim($sid);
    return $sid === '' ? null : $sid;
}

$sid = _resolve_session_id_arch();
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid)) {
    session_id($sid);
}
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

$me = 0;
if (isset($_SESSION['customer']) && is_array($_SESSION['customer'])) {
    $me = (int)($_SESSION['customer']['cust_id'] ?? 0);
}
if ($me <= 0) {
    echo json_encode(['success' => false, 'error' => 'not_logged_in']);
    exit;
}

$raw = file_get_contents('php://input');
$body = json_decode((string)$raw, true);
if (!is_array($body)) $body = [];
$convId      = (int)($body['conv_id']    ?? $_POST['conv_id']    ?? 0);
$perspective = (string)($body['perspective'] ?? $_POST['perspective'] ?? 'client');
$archived    = (int)($body['archived']   ?? $_POST['archived']   ?? 0) === 1 ? 1 : 0;

if ($convId <= 0) {
    echo json_encode(['success' => false, 'error' => 'invalid_conv_id']);
    exit;
}
if ($perspective !== 'client' && $perspective !== 'vendor') {
    echo json_encode(['success' => false, 'error' => 'invalid_perspective']);
    exit;
}

try {
    // Verify ownership
    $stmt = $pdo->prepare('SELECT cust_id, boutique_id FROM tbl_conversations WHERE conv_id = ? LIMIT 1');
    $stmt->execute([$convId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        echo json_encode(['success' => false, 'error' => 'not_found']);
        exit;
    }

    if ($perspective === 'client') {
        if ((int)$row['cust_id'] !== $me) {
            echo json_encode(['success' => false, 'error' => 'forbidden']);
            exit;
        }
        $up = $pdo->prepare('UPDATE tbl_conversations SET archived_by_cust = ? WHERE conv_id = ?');
        $up->execute([$archived, $convId]);
    } else {
        // vendor — must own the boutique
        $own = $pdo->prepare('SELECT 1 FROM tbl_boutiques WHERE id = ? AND id_proprietaire = ? LIMIT 1');
        $own->execute([(int)$row['boutique_id'], $me]);
        if (!$own->fetchColumn()) {
            echo json_encode(['success' => false, 'error' => 'forbidden']);
            exit;
        }
        $up = $pdo->prepare('UPDATE tbl_conversations SET archived_by_vendor = ? WHERE conv_id = ?');
        $up->execute([$archived, $convId]);
    }

    echo json_encode(['success' => true, 'conv_id' => $convId, 'archived' => (bool)$archived]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => 'server_error']);
}
