<?php
/**
 * api_chat_send_message.php
 * POST JSON: { receiver_id, boutique_id, message }
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_chat_send_message');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function _resolve_session_id(): ?string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? null;
    if (!is_string($sid) || trim($sid) === '') {
        $sid = $_SERVER['HTTP_X_SESSION_ID'] ?? null;
    }
    if (!is_string($sid) || trim($sid) === '') {
        $sid = $_POST['session_id'] ?? $_GET['session_id'] ?? null;
    }
    if (!is_string($sid) || trim($sid) === '') {
        $raw = json_decode(file_get_contents('php://input'), true) ?: [];
        $sid = $raw['session_id'] ?? null;
    }
    if (!is_string($sid)) {
        return null;
    }
    $sid = trim($sid);
    if ($sid === '') {
        return null;
    }
    return $sid;
}

$sid = _resolve_session_id();
if (is_string($sid)) {
    $sid = trim($sid);
    if ($sid !== '' && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid)) {
        session_id($sid);
    }
}
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

function _web_base(): string {
    $s = str_replace('\\', '/', trim((string)($_SERVER['SCRIPT_NAME'] ?? '')));
    $projectPath = '';
    foreach (['/nouru_/app/api_php/', '/api_php/', '/api/endpoints/php/'] as $marker) {
        $p = strpos($s, $marker);
        if ($p !== false) { $projectPath = rtrim(substr($s, 0, $p), '/'); break; }
    }
    if ($projectPath === '') return '';

    $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') return $projectPath;

    $https = trim((string)($_SERVER['HTTPS'] ?? ''));
    $scheme = ($https !== '' && strtolower($https) !== 'off') ? 'https' : 'http';
    return $scheme . '://' . $host . $projectPath;
}

function _parse_media_json($raw): array {
    if ($raw === null) return [];
    if (is_array($raw)) return array_values(array_filter(array_map('strval', $raw)));
    $s = trim((string)$raw);
    if ($s === '') return [];

    $decoded = json_decode($s, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        return array_values(array_filter(array_map('strval', $decoded)));
    }

    return [$s];
}

function _to_media_url(string $path, string $base): string {
    $p = str_replace('\\', '/', trim($path));
    if ($p === '') return '';
    if (preg_match('#^https?://#i', $p)) return $p;
    if ($base === '') return $p;
    if ($p[0] === '/') return $base . $p;
    return $base . '/' . ltrim($p, '/');
}

function _encode_reply_message(string $message, int $replyToId, string $replyPreview, bool $replyHasMedia): string {
    if ($replyToId <= 0) {
        return $message;
    }

    $encodedPreview = rtrim(strtr(base64_encode($replyPreview), '+/', '-_'), '=');
    return sprintf('[[reply:%d:%d:%s]]\n%s', $replyToId, $replyHasMedia ? 1 : 0, $encodedPreview, $message);
}

function _decode_reply_message(string $message): array {
    if (preg_match('/^\[\[reply:(\d+):(\d):([A-Za-z0-9\-_]*)\]\]\n?(.*)$/s', $message, $matches)) {
        $encoded = (string)$matches[3];
        $padding = strlen($encoded) % 4;
        if ($padding > 0) {
            $encoded .= str_repeat('=', 4 - $padding);
        }
        $preview = base64_decode(strtr($encoded, '-_', '+/'), true);
        return [
            'message' => (string)$matches[4],
            'reply_to_id' => (int)$matches[1],
            'reply_has_media' => (bool)((int)$matches[2]),
            'reply_preview' => is_string($preview) ? $preview : '',
        ];
    }

    return [
        'message' => $message,
        'reply_to_id' => null,
        'reply_has_media' => false,
        'reply_preview' => null,
    ];
}

function _media_summary_label(array $mediaPaths): string {
    if (count($mediaPaths) === 0) {
        return 'Média';
    }

    $allVideo = true;
    $allImage = true;
    foreach ($mediaPaths as $path) {
        $isVideo = (bool)preg_match('/\.(mp4|mov|webm|m4v)$/i', (string)$path);
        $allVideo = $allVideo && $isVideo;
        $allImage = $allImage && !$isVideo;
    }

    if ($allVideo) {
        return count($mediaPaths) > 1 ? 'Vidéos' : 'Vidéo';
    }
    if ($allImage) {
        return count($mediaPaths) > 1 ? 'Photos' : 'Photo';
    }
    return 'Média';
}

function _resolve_customer_id_from_session(): int {
    $customer = $_SESSION['customer'] ?? null;
    if (!is_array($customer)) {
        return 0;
    }

    $raw = $customer['cust_id'] ?? $customer['id'] ?? $customer['customer_id'] ?? 0;
    return (int)$raw;
}

// DEBUG: Log session and request info
error_log('[CHAT_DEBUG] Session info: ' . json_encode([
    'has_customer' => isset($_SESSION['customer']),
    'customer_keys' => isset($_SESSION['customer']) ? array_keys($_SESSION['customer']) : [],
    'sid' => $sid ?? 'null',
    'content_type' => $_SERVER['CONTENT_TYPE'] ?? 'null',
], JSON_UNESCAPED_UNICODE));

$senderId = _resolve_customer_id_from_session();
if ($senderId <= 0) {
    error_log('[CHAT_DEBUG] Auth failed: senderId=' . $senderId);
    echo json_encode(['success' => false, 'error' => 'Utilisateur non connecté (session invalide)', '_debug_sender_id' => $senderId]);
    exit;
}

$contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
$isJson = strpos($contentType, 'application/json') !== false;
$baseUrl = _web_base();

$receiverId = 0;
$boutiqueId = 0;
$message = '';
$mediaPaths = [];
$replyToId = 0;
$replyPreview = '';
$replyHasMedia = false;

if ($isJson) {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $receiverId = (int)($input['receiver_id'] ?? 0);
    $boutiqueId = (int)($input['boutique_id'] ?? 0);
    $message = trim((string)($input['message'] ?? ''));
    $replyToId = (int)($input['reply_to_id'] ?? 0);
    $replyPreview = trim((string)($input['reply_preview'] ?? ''));
    $replyHasMedia = in_array((string)($input['reply_has_media'] ?? ''), ['1', 'true', 'yes'], true);
} else {
    $receiverId = (int)($_POST['receiver_id'] ?? 0);
    $boutiqueId = (int)($_POST['boutique_id'] ?? 0);
    $message = trim((string)($_POST['message'] ?? ''));
    $replyToId = (int)($_POST['reply_to_id'] ?? 0);
    $replyPreview = trim((string)($_POST['reply_preview'] ?? ''));
    $replyHasMedia = in_array((string)($_POST['reply_has_media'] ?? ''), ['1', 'true', 'yes'], true);

    $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4', 'mov', 'webm', 'm4v'];
    $uploadDir = dirname(__FILE__, 4) . '/uploads/chat';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0775, true);
    }

    if (isset($_FILES['media']) || isset($_FILES['media[]'])) {
        $filesData = isset($_FILES['media[]']) ? $_FILES['media[]'] : $_FILES['media'];
        $names = $filesData['name'] ?? [];
        $tmps = $filesData['tmp_name'] ?? [];
        $errors = $filesData['error'] ?? [];

        if (!is_array($names)) {
            $names = [$names];
            $tmps = [$_FILES['media']['tmp_name'] ?? ''];
            $errors = [$_FILES['media']['error'] ?? UPLOAD_ERR_NO_FILE];
        }

        for ($i = 0; $i < count($names); $i++) {
            $name = (string)($names[$i] ?? '');
            $tmp = (string)($tmps[$i] ?? '');
            $err = (int)($errors[$i] ?? UPLOAD_ERR_NO_FILE);
            if ($name === '' || $tmp === '' || $err !== UPLOAD_ERR_OK) {
                continue;
            }

            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt, true)) {
                continue;
            }

            $targetFile = 'chat_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $targetAbs = $uploadDir . '/' . $targetFile;
            if (@move_uploaded_file($tmp, $targetAbs)) {
                $mediaPaths[] = 'uploads/chat/' . $targetFile;
            }
        }
    }
}

if ($message === '' && count($mediaPaths) === 0) {
    echo json_encode(['success' => false, 'error' => 'Message ou fichier requis']);
    exit;
}

try {
    if ($boutiqueId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Boutique invalide']);
        exit;
    }

    $ownerStmt = $pdo->prepare('SELECT id_proprietaire FROM tbl_boutiques WHERE id = ? LIMIT 1');
    $ownerStmt->execute([$boutiqueId]);
    $ownerId = (int)($ownerStmt->fetchColumn() ?: 0);
    if ($ownerId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Proprietaire boutique introuvable']);
        exit;
    }

    $isVendorOwner = $ownerId === $senderId;
    $customerId = $isVendorOwner ? $receiverId : $senderId;
    $targetReceiverId = $isVendorOwner ? $customerId : $ownerId;

    if ($customerId <= 0 || $targetReceiverId <= 0 || $targetReceiverId === $senderId) {
        echo json_encode(['success' => false, 'error' => 'Conversation invalide']);
        exit;
    }

    $pdo->beginTransaction();

    $convStmt = $pdo->prepare("\n        INSERT INTO tbl_conversations (cust_id, boutique_id, last_message, last_update, status)\n        VALUES (:cust_id, :boutique_id, :last_message, NOW(), 'active')\n        ON DUPLICATE KEY UPDATE\n            last_message = VALUES(last_message),\n            last_update = NOW(),\n            conv_id = LAST_INSERT_ID(conv_id)\n    ");
    $lastMessage = $message !== '' ? $message : _media_summary_label($mediaPaths);
    $convStmt->execute([
        'cust_id' => $customerId,
        'boutique_id' => $boutiqueId,
        'last_message' => $lastMessage,
    ]);

    $convId = (int)$pdo->lastInsertId();
    if ($convId === 0) {
        $fallbackStmt = $pdo->prepare('SELECT conv_id FROM tbl_conversations WHERE cust_id = ? AND boutique_id = ? LIMIT 1');
        $fallbackStmt->execute([$customerId, $boutiqueId]);
        $convId = (int)($fallbackStmt->fetchColumn() ?: 0);
    }

    $msgMediaJson = count($mediaPaths) > 0 ? json_encode($mediaPaths, JSON_UNESCAPED_SLASHES) : null;
    $msgText = $message;
    $storedMessage = _encode_reply_message($msgText, $replyToId, $replyPreview, $replyHasMedia);
    $msgStmt = $pdo->prepare('INSERT INTO tbl_messages (conv_id, sender_id, receiver_id, message, vus, lu, created_at, media) VALUES (?, ?, ?, ?, 0, 0, NOW(), ?)');
    $msgStmt->execute([$convId, $senderId, $targetReceiverId, $storedMessage, $msgMediaJson]);
    $msgId = (int)$pdo->lastInsertId();

    $pdo->commit();

    $mediaUrls = array_values(array_filter(array_map(static function ($p) use ($baseUrl) {
        return _to_media_url((string)$p, $baseUrl);
    }, _parse_media_json($msgMediaJson))));
    $decodedMessage = _decode_reply_message($storedMessage);

    echo json_encode([
        'success' => true,
        'message_item' => [
            'id' => $msgId,
            'sender_id' => $senderId,
            'receiver_id' => $targetReceiverId,
            'message' => (string)$decodedMessage['message'],
            'created_at' => date('Y-m-d H:i:s'),
            'is_mine' => true,
            'vus' => 0,
            'lu' => 0,
            'media_urls' => $mediaUrls,
            'reply_to_id' => $decodedMessage['reply_to_id'],
            'reply_preview' => $decodedMessage['reply_preview'],
            'reply_has_media' => $decodedMessage['reply_has_media'],
        ],
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
}
