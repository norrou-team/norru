<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_chat_thread');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: GET, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function _thread_load_env(): void {
    foreach ([dirname(__DIR__) . '/.env', dirname(__FILE__, 4) . '/.env'] as $path) {
        if (!is_file($path) || !is_readable($path)) continue;
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            if ($value !== '' && (($value[0] === '"' && substr($value, -1) === '"') || ($value[0] === "'" && substr($value, -1) === "'"))) {
                $value = substr($value, 1, -1);
            }
            if ($key !== '' && getenv($key) === false) putenv($key . '=' . $value);
        }
    }
}

function _thread_realtime_token(int $userId, int $convId): ?string {
    if ($userId <= 0 || $convId <= 0) return null;
    $secret = trim((string)(getenv('NOURU_REALTIME_TOKEN_SECRET') ?: getenv('NOURU_REALTIME_INTERNAL_SECRET')));
    if ($secret === '') return null;
    $claims = [
        'user_id' => $userId,
        'chat_conv_id' => $convId,
        'scope' => 'chat',
        'exp' => time() + 900,
    ];
    $encoded = rtrim(strtr(base64_encode(json_encode($claims, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');
    $signature = rtrim(strtr(base64_encode(hash_hmac('sha256', $encoded, $secret, true)), '+/', '-_'), '=');
    return $encoded . '.' . $signature;
}

_thread_load_env();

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
    $s = str_replace('\\', '/', trim((string)($_SERVER['SCRIPT_NAME'] ?? '')));
    $projectPath = '';
    foreach (['/nouru_/app/api_php/', '/api_php/', '/api/endpoints/php/'] as $marker) {
        $p = strpos($s, $marker);
        if ($p !== false) {
            $projectPath = rtrim(substr($s, 0, $p), '/');
            break;
        }
    }
    $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') return $projectPath;
    $https = trim((string)($_SERVER['HTTPS'] ?? ''));
    $scheme = ($https !== '' && strtolower($https) !== 'off') ? 'https' : 'http';
    return $scheme . '://' . $host . $projectPath;
}

function _thread_decode_reply_message(string $message): array {
    if (strpos($message, '[[auto_reply]]') === 0) {
        $message = preg_replace('/^\[\[auto_reply\]\]\n?/s', '', $message) ?? $message;
    }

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
        $boutiqueId = $chatTargetId;
        $ownerStmt = $pdo->prepare('SELECT id_proprietaire FROM tbl_boutiques WHERE id = ? LIMIT 1');
        $ownerStmt->execute([$boutiqueId]);
        $ownerId = (int)($ownerStmt->fetchColumn() ?: 0);
        $ownedByMe = $ownerId === $me;

        if ($ownedByMe && $receiverId > 0) {
            $stmt = $pdo->prepare("\n                SELECT conv_id, cust_id, boutique_id\n                FROM tbl_conversations\n                WHERE cust_id = ? AND boutique_id = ?\n                LIMIT 1\n            ");
            $stmt->execute([$receiverId, $boutiqueId]);
        } else {
            $stmt = $pdo->prepare("\n                SELECT conv_id, cust_id, boutique_id\n                FROM tbl_conversations\n                WHERE cust_id = ? AND boutique_id = ?\n                LIMIT 1\n            ");
            $stmt->execute([$me, $boutiqueId]);
        }
        $conversation = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($conversation) {
            $convId = (int)($conversation['conv_id'] ?? 0);
            $boutiqueId = (int)($conversation['boutique_id'] ?? 0);
        }
    }

    if ($convId <= 0) {
        echo json_encode(['success' => true, 'messages' => [], 'conversation' => ['conv_id' => 0, 'boutique_id' => $boutiqueId], 'realtime_token' => null]);
        exit;
    }

    $threadStmt = $pdo->prepare('SELECT msg_id, conv_id, sender_id, receiver_id, message, created_at, media, vus, lu FROM tbl_messages WHERE conv_id = ? ORDER BY created_at ASC, msg_id ASC');
    $threadStmt->execute([$convId]);
    $rows = $threadStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $conversationCustId = (int)($conversation['cust_id'] ?? 0);
    if ($ownedByMe) {
        $markStmt = $pdo->prepare('UPDATE tbl_messages SET vus = 1, lu = 1 WHERE conv_id = ? AND (receiver_id = ? OR receiver_id = ?) AND (vus = 0 OR lu = 0)');
        $markStmt->execute([$convId, $me, $boutiqueId]);
    } else {
        $markStmt = $pdo->prepare('UPDATE tbl_messages SET vus = 1, lu = 1 WHERE conv_id = ? AND receiver_id = ? AND (vus = 0 OR lu = 0)');
        $markStmt->execute([$convId, $me]);
    }

    $messages = array_map(static function ($row) use ($me, $baseUrl, $boutiqueId, $ownerId) {
        $mediaUrls = array_values(array_filter(array_map(static function ($p) use ($baseUrl) {
            return _thread_to_media_url((string)$p, $baseUrl);
        }, _thread_parse_media_json($row['media'] ?? null))));
        $decoded = _thread_decode_reply_message((string)($row['message'] ?? ''));
        $senderId = (int)($row['sender_id'] ?? 0);
        $receiverId = (int)($row['receiver_id'] ?? 0);
        $effectiveSenderId = ($senderId === $boutiqueId && $ownerId > 0) ? $ownerId : $senderId;
        $effectiveReceiverId = ($receiverId === $boutiqueId && $ownerId > 0) ? $ownerId : $receiverId;
        return [
            'id' => (int)($row['msg_id'] ?? 0),
            'sender_id' => $effectiveSenderId,
            'receiver_id' => $effectiveReceiverId,
            'message' => (string)$decoded['message'],
            'created_at' => (string)($row['created_at'] ?? ''),
            'vus' => (int)($row['vus'] ?? 0),
            'lu' => (int)($row['lu'] ?? 0),
            'is_read' => (int)($row['lu'] ?? 0) === 1 || (int)($row['vus'] ?? 0) === 1,
            'media_urls' => $mediaUrls,
            'is_mine' => $effectiveSenderId === $me,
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
        'realtime_token' => _thread_realtime_token($me, $convId),
    ]);
} catch (Throwable $e) {
    error_log('api_chat_thread: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
}
