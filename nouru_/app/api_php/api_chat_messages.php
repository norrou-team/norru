<?php
/**
 * api_chat_messages.php
 * GET ?receiver_id=<cust_id>&boutique_id=<id>
 * Returns JSON messages between current user and receiver.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_chat_messages');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: GET, OPTIONS');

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
    if (!is_string($sid)) {
        return null;
    }
    $sid = trim($sid);
    if ($sid === '') return null;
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

function _resolve_customer_id_from_session(): int {
    $customer = $_SESSION['customer'] ?? null;
    if (!is_array($customer)) {
        return 0;
    }

    $raw = $customer['cust_id'] ?? $customer['id'] ?? $customer['customer_id'] ?? 0;
    return (int)$raw;
}

$senderId = _resolve_customer_id_from_session();
if ($senderId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Utilisateur non connecté (session invalide)']);
    exit;
}

$receiverId = (int)($_GET['receiver_id'] ?? 0);
$boutiqueId = (int)($_GET['boutique_id'] ?? 0);
$chatTargetId = $receiverId;
if ($boutiqueId <= 0 && $chatTargetId <= 0) {
    echo json_encode(['success' => false, 'error' => 'receiver_id invalide']);
    exit;
}

try {
    $baseUrl = _web_base();
    $ownerId = 0;
    $convId = 0;

    if ($boutiqueId > 0) {
        $ownerStmt = $pdo->prepare('SELECT id_proprietaire FROM tbl_boutiques WHERE id = ? LIMIT 1');
        $ownerStmt->execute([$boutiqueId]);
        $ownerId = (int)($ownerStmt->fetchColumn() ?: 0);
        $ownedByMe = $ownerId === $senderId;
        $chatTargetId = $ownedByMe ? $receiverId : $ownerId;
        $conversationCustId = $ownedByMe ? $receiverId : $senderId;

        if ($chatTargetId <= 0 || $conversationCustId <= 0) {
            echo json_encode(['success' => true, 'messages' => []]);
            exit;
        }

        $convStmt = $pdo->prepare('SELECT conv_id FROM tbl_conversations WHERE cust_id = ? AND boutique_id = ? LIMIT 1');
        $convStmt->execute([$conversationCustId, $boutiqueId]);
        $convId = (int)($convStmt->fetchColumn() ?: 0);
    }

    if ($convId > 0) {
        $stmt = $pdo->prepare("\n            SELECT msg_id, conv_id, sender_id, receiver_id, message, created_at, media, vus, lu\n            FROM tbl_messages\n            WHERE conv_id = ?\n            ORDER BY created_at ASC, msg_id ASC\n        ");
        $stmt->execute([$convId]);
    } else {
        $stmt = $pdo->prepare("\n            SELECT msg_id, conv_id, sender_id, receiver_id, message, created_at, media, vus, lu\n            FROM tbl_messages\n            WHERE (sender_id = :sender AND receiver_id = :receiver)\n               OR (sender_id = :receiver AND receiver_id = :sender)\n            ORDER BY created_at ASC, msg_id ASC\n        ");
        $stmt->execute([
            'sender' => $senderId,
            'receiver' => $chatTargetId,
        ]);
    }

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    // Mark incoming messages as read for current user.
    $markStmt = $pdo->prepare('UPDATE tbl_messages SET vus = 1, lu = 1 WHERE sender_id = ? AND receiver_id = ? AND (vus = 0 OR lu = 0)');
    $markStmt->execute([$chatTargetId, $senderId]);

    $messages = array_map(static function ($row) use ($senderId, $baseUrl, $boutiqueId, $ownerId) {
        $mediaUrls = array_values(array_filter(array_map(static function ($p) use ($baseUrl) {
            return _to_media_url((string)$p, $baseUrl);
        }, _parse_media_json($row['media'] ?? null))));
        $decodedMessage = _decode_reply_message((string)($row['message'] ?? ''));
        $rawSenderId = (int)($row['sender_id'] ?? 0);
        $rawReceiverId = (int)($row['receiver_id'] ?? 0);
        $effectiveSenderId = ($rawSenderId === $boutiqueId && $ownerId > 0) ? $ownerId : $rawSenderId;
        $effectiveReceiverId = ($rawReceiverId === $boutiqueId && $ownerId > 0) ? $ownerId : $rawReceiverId;
        return [
            'id' => (int)($row['msg_id'] ?? 0),
            'sender_id' => $effectiveSenderId,
            'receiver_id' => $effectiveReceiverId,
            'message' => (string)$decodedMessage['message'],
            'created_at' => (string)($row['created_at'] ?? ''),
            'vus' => (int)($row['vus'] ?? 0),
            'lu' => (int)($row['lu'] ?? 0),
            'media' => $row['media'] ?? null,
            'media_urls' => $mediaUrls,
            'is_mine' => $effectiveSenderId === $senderId,
            'reply_to_id' => $decodedMessage['reply_to_id'],
            'reply_preview' => $decodedMessage['reply_preview'],
            'reply_has_media' => $decodedMessage['reply_has_media'],
        ];
    }, $rows);

    echo json_encode([
        'success' => true,
        'messages' => $messages,
    ]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
}
