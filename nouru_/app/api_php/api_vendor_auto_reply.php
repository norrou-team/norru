<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_vendor_auto_reply');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function _auto_reply_session_id(): ?string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? null;
    if (!is_string($sid) || trim($sid) === '') {
        $sid = $_SERVER['HTTP_X_SESSION_ID'] ?? null;
    }
    if (!is_string($sid) || trim($sid) === '') {
        $sid = $_GET['session_id'] ?? $_POST['session_id'] ?? null;
    }
    if (!is_string($sid) || trim($sid) === '') {
        $raw = json_decode(file_get_contents('php://input'), true) ?: [];
        $sid = $raw['session_id'] ?? null;
    }
    if (!is_string($sid)) return null;
    $sid = trim($sid);
    return $sid === '' ? null : $sid;
}

function _auto_reply_me_id(): int {
    $c = $_SESSION['customer'] ?? null;
    if (!is_array($c)) return 0;
    return (int)($c['cust_id'] ?? $c['id'] ?? $c['customer_id'] ?? 0);
}

function _auto_reply_bootstrap(PDO $pdo): void {
    $exists = $pdo->prepare('SHOW TABLES LIKE ?');
    $exists->execute(['tbl_vendor_auto_replies']);
    if (!$exists->fetchColumn()) {
        throw new RuntimeException('migration_vendor_auto_reply_required');
    }
}

function _auto_reply_boutique(PDO $pdo, int $vendorId): ?array {
    $requested = (int)($_GET['boutique_id'] ?? $_POST['boutique_id'] ?? 0);
    if ($requested > 0) {
        $stmt = $pdo->prepare('SELECT id, nom_boutique FROM tbl_boutiques WHERE id = ? AND id_proprietaire = ? LIMIT 1');
        $stmt->execute([$requested, $vendorId]);
    } else {
        $stmt = $pdo->prepare('SELECT id, nom_boutique FROM tbl_boutiques WHERE id_proprietaire = ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$vendorId]);
    }
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    return $row ?: null;
}

$sid = _auto_reply_session_id();
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid)) {
    session_id($sid);
}
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

$me = _auto_reply_me_id();
if ($me <= 0) {
    echo json_encode(['success' => false, 'error' => 'Utilisateur non connecté']);
    exit;
}

try {
    _auto_reply_bootstrap($pdo);
    $boutique = _auto_reply_boutique($pdo, $me);
    if (!$boutique) {
        echo json_encode(['success' => false, 'error' => 'Boutique fournisseur introuvable']);
        exit;
    }

    $boutiqueId = (int)$boutique['id'];

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) $input = $_POST;
        $enabled = in_array((string)($input['enabled'] ?? '0'), ['1', 'true', 'yes', 'on'], true) ? 1 : 0;
        $message = trim((string)($input['message'] ?? ''));
        $messageLength = function_exists('mb_strlen') ? mb_strlen($message) : strlen($message);
        if ($messageLength > 1000) {
            $message = function_exists('mb_substr') ? mb_substr($message, 0, 1000) : substr($message, 0, 1000);
        }

        $stmt = $pdo->prepare("INSERT INTO tbl_vendor_auto_replies (boutique_id, vendor_id, enabled, message)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE vendor_id = VALUES(vendor_id), enabled = VALUES(enabled), message = VALUES(message), updated_at = NOW()");
        $stmt->execute([$boutiqueId, $me, $enabled, $message]);
    }

    $stmt = $pdo->prepare('SELECT enabled, message FROM tbl_vendor_auto_replies WHERE boutique_id = ? LIMIT 1');
    $stmt->execute([$boutiqueId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['enabled' => 0, 'message' => ''];

    echo json_encode([
        'success' => true,
        'boutique_id' => $boutiqueId,
        'enabled' => (int)($row['enabled'] ?? 0) === 1,
        'message' => (string)($row['message'] ?? ''),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => 'server_error']);
}