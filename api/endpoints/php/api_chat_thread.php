<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: GET, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function _thread_resolve_session_id(): ?string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? null;
    if (!is_string($sid) || trim($sid) === '') {
        $sid = $_SERVER['HTTP_X_SESSION_ID'] ?? null;
    }
    if (!is_string($sid) || trim($sid) === '') {
        $sid = $_GET['session_id'] ?? null;
    }
    if (!is_string($sid)) {
        return null;
    }
    $sid = trim($sid);
    return $sid === '' ? null : $sid;
}

function _thread_parse_media_json($raw): array {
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

function _thread_to_media_url(string $path, string $base): string {
    $p = str_replace('\\', '/', trim($path));
    if ($p === '') return '';
    if (preg_match('#^https?://#i', $p)) return $p;
    if ($base === '') return $p;
    if ($p[0] === '/') return $base . $p;
    return $base . '/' . ltrim($p, '/');
}

function _thread_web_base(): string {
    $s = trim((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $p = strpos($s, '/api/endpoints/php/');
    $projectPath = $p === false ? '' : rtrim(substr($s, 0, $p), '/');
    if ($projectPath === '') return '';
    $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') return $projectPath;
    $https = trim((string)($_SERVER['HTTPS'] ?? ''));
    $scheme = ($https !== '' && strtolower($https) !== 'off') ? 'https' : 'http';
    return $scheme . '://' . $host . $projectPath;
}

function _thread_decode_reply_message(string $message): array {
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

$sid = _thread_resolve_session_id();
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid)) {
    session_id($sid);
}
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

$customer = $_SESSION['customer'] ?? null;
$me = is_array($customer) ? (int)($customer['cust_id'] ?? $customer['id'] ?? $customer['customer_id'] ?? 0) : 0;
if ($me <= 0) {
    echo json_encode(['success' => false, 'error' => 'Utilisateur non connecté']);
    exit;
}

$convId = (int)($_GET['conv_id'] ?? 0);
$boutiqueId = (int)($_GET['boutique_id'] ?? 0);
$receiverId = (int)($_GET['receiver_id'] ?? 0);

try {
    $baseUrl = _thread_web_base();
    $conversation = null;
    $ownedByMe = false;
    $ownerId = 0;

    if ($convId > 0) {
        $convStmt = $pdo->prepare('SELECT conv_id, cust_id, boutique_id FROM tbl_conversations WHERE conv_id = ? LIMIT 1');
        $convStmt->execute([$convId]);
        $conversation = $convStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if (!$conversation) {
            echo json_encode(['success' => false, 'error' => 'Conversation introuvable']);
            exit;
        }
        $boutiqueId = (int)($conversation['boutique_id'] ?? 0);
        $ownerStmt = $pdo->prepare('SELECT id_proprietaire FROM tbl_boutiques WHERE id = ? LIMIT 1');
        $ownerStmt->execute([$boutiqueId]);
        $ownerId = (int)($ownerStmt->fetchColumn() ?: 0);
        $ownedByMe = $ownerId === $me;
        $isClient = (int)($conversation['cust_id'] ?? 0) === $me;
        if (!$isClient && !$ownedByMe) {
            echo json_encode(['success' => false, 'error' => 'Accès refusé']);
            exit;
        }
    }

    if ($convId <= 0) {
        $chatTargetId = $boutiqueId > 0 ? $boutiqueId : $receiverId;
        if ($chatTargetId <= 0) {
            echo json_encode(['success' => false, 'error' => 'Conversation invalide']);
            exit;
        }
        $stmt = $pdo->prepare("\n            SELECT conv_id, cust_id, boutique_id\n            FROM tbl_conversations\n            WHERE cust_id = ? AND boutique_id = ?\n            LIMIT 1\n        ");
        $stmt->execute([$me, $chatTargetId]);
        $conversation = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($conversation) {
            $convId = (int)($conversation['conv_id'] ?? 0);
            $boutiqueId = (int)($conversation['boutique_id'] ?? 0);
        }
    }

    if ($convId <= 0) {
        echo json_encode(['success' => true, 'messages' => [], 'conversation' => ['conv_id' => 0, 'boutique_id' => $boutiqueId]]);
        exit;
    }

    $threadStmt = $pdo->prepare('SELECT msg_id, conv_id, sender_id, receiver_id, message, created_at, media, vus, lu FROM tbl_messages WHERE conv_id = ? ORDER BY created_at ASC, msg_id ASC');
    $threadStmt->execute([$convId]);
    $rows = $threadStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $conversationCustId = (int)($conversation['cust_id'] ?? 0);
    if ($ownedByMe) {
        $markStmt = $pdo->prepare('UPDATE tbl_messages SET vus = 1, lu = 1 WHERE conv_id = ? AND sender_id = ? AND receiver_id = ? AND (vus = 0 OR lu = 0)');
        $markStmt->execute([$convId, $conversationCustId, $boutiqueId]);
    } else {
        $markStmt = $pdo->prepare('UPDATE tbl_messages SET vus = 1, lu = 1 WHERE conv_id = ? AND sender_id = ? AND receiver_id = ? AND (vus = 0 OR lu = 0)');
        $markStmt->execute([$convId, $boutiqueId, $me]);
    }

    $messages = array_map(static function ($row) use ($me, $ownedByMe, $boutiqueId, $baseUrl) {
        $mediaUrls = array_values(array_filter(array_map(static function ($p) use ($baseUrl) {
            return _thread_to_media_url((string)$p, $baseUrl);
        }, _thread_parse_media_json($row['media'] ?? null))));
        $decoded = _thread_decode_reply_message((string)($row['message'] ?? ''));
        $senderId = (int)($row['sender_id'] ?? 0);
        $isMine = $ownedByMe ? ($senderId === $boutiqueId || $senderId === $me) : ($senderId === $me);
        return [
            'id' => (int)($row['msg_id'] ?? 0),
            'sender_id' => $senderId,
            'receiver_id' => (int)($row['receiver_id'] ?? 0),
            'message' => (string)$decoded['message'],
            'created_at' => (string)($row['created_at'] ?? ''),
            'vus' => (int)($row['vus'] ?? 0),
            'lu' => (int)($row['lu'] ?? 0),
            'media_urls' => $mediaUrls,
            'is_mine' => $isMine,
            'reply_to_id' => $decoded['reply_to_id'],
            'reply_preview' => $decoded['reply_preview'],
            'reply_has_media' => $decoded['reply_has_media'],
        ];
    }, $rows);

    echo json_encode([
        'success' => true,
        'conversation' => [
            'conv_id' => $convId,
            'cust_id' => $conversationCustId,
            'boutique_id' => $boutiqueId,
            'is_vendor_owner' => $ownedByMe,
        ],
        'messages' => $messages,
    ]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
}