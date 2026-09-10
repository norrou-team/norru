<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
if (is_string($sid)) {
    $sid = trim($sid);
    if ($sid !== '' && preg_match('/^[a-zA-Z0-9,-]{16,128}$/', $sid)) {
        session_id($sid);
    }
}
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__) . '/../style/admin/inc/config.php';

function lk_json(array $payload, int $code = 200): void {
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function lk_input(): array {
    $json = json_decode(file_get_contents('php://input'), true);
    return is_array($json) ? $json : ($_POST ?: []);
}

function lk_env(string $key, string $fallback = ''): string {
    static $dotenv = null;
    if ($dotenv === null) {
        $dotenv = [];
        foreach ([dirname(__FILE__) . '/../.env', dirname(__FILE__) . '/../nouru_/app/.env'] as $file) {
            if (!is_file($file)) continue;
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
                [$k, $v] = explode('=', $line, 2);
                $dotenv[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
            }
        }
    }
    $value = getenv($key);
    if (is_string($value) && trim($value) !== '') return trim($value);
    return $dotenv[$key] ?? $fallback;
}

function lk_b64url(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function lk_jwt(array $claims, string $apiKey, string $apiSecret): string {
    $header = lk_b64url(json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_UNESCAPED_SLASHES));
    $payload = lk_b64url(json_encode($claims, JSON_UNESCAPED_SLASHES));
    $signature = lk_b64url(hash_hmac('sha256', $header . '.' . $payload, $apiSecret, true));
    return $header . '.' . $payload . '.' . $signature;
}

try {
    $input = lk_input();
    $liveId = (int)($input['live_id'] ?? 0);
    if ($liveId <= 0) lk_json(['success' => false, 'error' => 'missing_live_id'], 400);

    $st = $pdo->prepare('SELECT id, owner_customer_id, title, status, stream_room, started_at, ended_at FROM nouru_live_events WHERE id = ? LIMIT 1');
    $st->execute([$liveId]);
    $live = $st->fetch(PDO::FETCH_ASSOC);
    if (!$live) lk_json(['success' => false, 'error' => 'live_not_found'], 404);

    $role = preg_replace('/[^a-z_]/i', '', (string)($input['role'] ?? 'viewer')) ?: 'viewer';
    if (!in_array($role, ['viewer', 'vendor', 'admin'], true)) $role = 'viewer';
    $uid = (int)($_SESSION['customer']['cust_id'] ?? 0);
    $canPublish = false;
    if ($role === 'vendor' || $role === 'admin') {
        if ($uid <= 0 || (int)$live['owner_customer_id'] !== $uid) {
            lk_json(['success' => false, 'error' => 'forbidden_live_owner'], 403);
        }
        $canPublish = true;
    } elseif ($uid > 0) {
        $guest = $pdo->prepare("SELECT 1 FROM nouru_live_interventions WHERE live_id = ? AND requester_user_id = ? AND status = 'accepted' LIMIT 1");
        $guest->execute([$liveId, $uid]);
        $canPublish = (bool)$guest->fetchColumn();
    }

    $apiKey = lk_env('LIVEKIT_API_KEY', lk_env('EXPO_PUBLIC_LIVEKIT_API_KEY'));
    $apiSecret = lk_env('LIVEKIT_API_SECRET');
    $wsUrl = lk_env('LIVEKIT_WS_URL', lk_env('EXPO_PUBLIC_LIVEKIT_URL'));
    if ($apiKey === '' || $apiSecret === '' || $wsUrl === '') {
        lk_json([
            'success' => false,
            'error' => 'livekit_not_configured',
            'detail' => 'Configurez LIVEKIT_WS_URL, LIVEKIT_API_KEY et LIVEKIT_API_SECRET cote serveur.',
        ], 503);
    }

    $room = trim((string)($live['stream_room'] ?? ''));
    if ($room === '') {
        $room = 'nouru-live-' . $liveId;
        $up = $pdo->prepare('UPDATE nouru_live_events SET stream_room = ?, stream_url = ? WHERE id = ?');
        $up->execute([$room, $wsUrl, $liveId]);
    }

    $identity = trim((string)($input['identity'] ?? ''));
    if ($identity === '') $identity = $uid > 0 ? ('u-' . $uid) : ('guest-' . substr(session_id() ?: bin2hex(random_bytes(8)), 0, 18));
    $ttl = 60 * 60 * 4;
    $now = time();
    $claims = [
        'iss' => $apiKey,
        'sub' => $identity,
        'nbf' => $now - 10,
        'exp' => $now + $ttl,
        'name' => $role === 'vendor' ? 'Fournisseur' : 'Spectateur',
        'video' => [
            'room' => $room,
            'roomJoin' => true,
            'canSubscribe' => true,
            'canPublish' => $canPublish,
            'canPublishData' => true,
        ],
        'metadata' => json_encode(['live_id' => $liveId, 'role' => $role, 'user_id' => $uid], JSON_UNESCAPED_SLASHES),
    ];

    lk_json([
        'success' => true,
        'token' => lk_jwt($claims, $apiKey, $apiSecret),
        'ws_url' => $wsUrl,
        'room' => $room,
        'identity' => $identity,
        'can_publish' => $canPublish,
        'adaptive_stream' => true,
        'dynacast' => true,
        'low_bandwidth' => !empty($input['low_bandwidth']),
        'audio_only' => !empty($input['audio_only']),
        'ttl' => $ttl,
        'live' => [
            'id' => (int)$live['id'],
            'title' => (string)$live['title'],
            'status' => (string)$live['status'],
            'room' => $room,
            'started_at' => $live['started_at'],
            'ended_at' => $live['ended_at'],
        ],
    ]);
} catch (Throwable $e) {
    error_log('livekit token-service error: ' . $e->getMessage());
    lk_json(['success' => false, 'error' => 'server_error', 'detail' => $e->getMessage()], 500);
}
