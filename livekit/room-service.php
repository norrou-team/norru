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

function lkr_json(array $payload, int $code = 200): void {
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function lkr_input(): array {
    $json = json_decode(file_get_contents('php://input'), true);
    return is_array($json) ? $json : ($_POST ?: []);
}

function lkr_env(string $key, string $fallback = ''): string {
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

function lkr_user_id(): int {
    return (int)($_SESSION['customer']['cust_id'] ?? 0);
}

function lkr_stats(PDO $pdo, int $liveId): array {
    $viewers = $pdo->prepare("SELECT COUNT(*) FROM nouru_live_viewers WHERE live_id = ? AND left_at IS NULL AND last_seen >= (NOW() - INTERVAL 45 SECOND)");
    $viewers->execute([$liveId]);
    $likes = $pdo->prepare("SELECT COUNT(*) FROM nouru_live_reactions WHERE live_id = ?");
    $likes->execute([$liveId]);
    $comments = $pdo->prepare("SELECT COUNT(*) FROM nouru_live_comments WHERE live_id = ? AND status = 'visible'");
    $comments->execute([$liveId]);
    $activity = ['purchase' => 0, 'share' => 0, 'cart_add' => 0, 'product_click' => 0, 'coupon_used' => 0, 'follow' => 0];
    $act = $pdo->prepare("SELECT event_type, COUNT(*) qty, COALESCE(SUM(value),0) total FROM nouru_live_activity WHERE live_id = ? GROUP BY event_type");
    $act->execute([$liveId]);
    $revenue = 0.0;
    foreach ($act->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
        $type = (string)$row['event_type'];
        if (array_key_exists($type, $activity)) $activity[$type] = (int)$row['qty'];
        if ($type === 'purchase') $revenue = (float)$row['total'];
    }
    return [
        'viewers' => (int)$viewers->fetchColumn(),
        'likes' => (int)$likes->fetchColumn(),
        'comments' => (int)$comments->fetchColumn(),
        'sales' => $revenue,
        'orders' => $activity['purchase'],
        'conversion_rate' => 0,
        'revenue' => $revenue,
        'shares' => $activity['share'],
        'cart_adds' => $activity['cart_add'],
        'product_clicks' => $activity['product_click'],
        'coupons_used' => $activity['coupon_used'],
        'follows' => $activity['follow'],
    ];
}

try {
    $input = lkr_input();
    $action = preg_replace('/[^a-z_]/i', '', (string)($input['action'] ?? 'get_live_status')) ?: 'get_live_status';
    $liveId = (int)($input['live_id'] ?? 0);
    if ($liveId <= 0) lkr_json(['success' => false, 'error' => 'missing_live_id'], 400);

    $st = $pdo->prepare('SELECT id, owner_customer_id, title, status, stream_room, started_at, ended_at FROM nouru_live_events WHERE id = ? LIMIT 1');
    $st->execute([$liveId]);
    $live = $st->fetch(PDO::FETCH_ASSOC);
    if (!$live) lkr_json(['success' => false, 'error' => 'live_not_found'], 404);

    $uid = lkr_user_id();
    $room = trim((string)($live['stream_room'] ?? '')) ?: ('nouru-live-' . $liveId);
    $wsUrl = lkr_env('LIVEKIT_WS_URL', lkr_env('EXPO_PUBLIC_LIVEKIT_URL'));

    if ($action === 'create_live_room') {
        if ($uid <= 0 || (int)$live['owner_customer_id'] !== $uid) lkr_json(['success' => false, 'error' => 'forbidden_live_owner'], 403);
        $pdo->prepare("UPDATE nouru_live_events SET stream_room = ?, stream_url = ?, status = IF(status='draft','scheduled',status) WHERE id = ?")->execute([$room, $wsUrl, $liveId]);
    }

    if ($action === 'end_live_session') {
        if ($uid <= 0 || (int)$live['owner_customer_id'] !== $uid) lkr_json(['success' => false, 'error' => 'forbidden_live_owner'], 403);
        $replay = trim((string)($input['replay_url'] ?? ''));
        $pdo->prepare("UPDATE nouru_live_events SET status='ended', ended_at=COALESCE(ended_at,NOW()), replay_url = COALESCE(NULLIF(?,''), replay_url) WHERE id = ?")->execute([$replay, $liveId]);
    }

    $st = $pdo->prepare('SELECT id, owner_customer_id, title, status, stream_room, started_at, ended_at FROM nouru_live_events WHERE id = ? LIMIT 1');
    $st->execute([$liveId]);
    $live = $st->fetch(PDO::FETCH_ASSOC);
    lkr_json([
        'success' => true,
        'room' => $room,
        'live' => [
            'id' => (int)$live['id'],
            'title' => (string)$live['title'],
            'status' => (string)$live['status'],
            'room' => $room,
            'started_at' => $live['started_at'],
            'ended_at' => $live['ended_at'],
        ],
        'stats' => lkr_stats($pdo, $liveId),
    ]);
} catch (Throwable $e) {
    error_log('livekit room-service error: ' . $e->getMessage());
    lkr_json(['success' => false, 'error' => 'server_error', 'detail' => $e->getMessage()], 500);
}
