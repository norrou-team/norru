<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function lk_session_id_from_request(): ?string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
    if (!is_string($sid) || trim($sid) === '') $sid = $_GET['session_id'] ?? $_POST['session_id'] ?? null;
    if (!is_string($sid)) return null;
    $sid = trim($sid);
    return preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid) ? $sid : null;
}

$sid = lk_session_id_from_request();
if ($sid) session_id($sid);
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 2) . '/style/admin/inc/config.php';

function lk_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function lk_input(): array {
    $raw = file_get_contents('php://input');
    $json = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : [];
    return array_merge($_POST ?: [], is_array($json) ? $json : []);
}

function lk_s($value): string { return trim((string)($value ?? '')); }

function lk_user_id(): int {
    $c = $_SESSION['customer'] ?? null;
    return is_array($c) ? (int)($c['cust_id'] ?? $c['id'] ?? 0) : 0;
}

function lk_user_type(): string {
    $c = $_SESSION['customer'] ?? null;
    return is_array($c) ? strtolower((string)($c['type_user'] ?? '')) : '';
}

function lk_user_name(): string {
    $c = $_SESSION['customer'] ?? null;
    if (!is_array($c)) return 'guest';
    return lk_s($c['cust_name'] ?? $c['name'] ?? $c['email'] ?? 'user');
}

function lk_column_exists(PDO $pdo, string $table, string $column): bool {
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) return $cache[$key];
    try {
        $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $st->execute([$column]);
        return $cache[$key] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$key] = false;
    }
}

function lk_add_column(PDO $pdo, string $table, string $column, string $definition): void {
    if (!lk_column_exists($pdo, $table, $column)) {
        try { $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition"); } catch (Throwable $e) {}
    }
}

function lk_bootstrap(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS nouru_live_events (
        id INT AUTO_INCREMENT PRIMARY KEY,
        boutique_id INT NULL,
        owner_customer_id INT NULL,
        title VARCHAR(180) NOT NULL,
        description TEXT NULL,
        category VARCHAR(120) NULL,
        cover_url TEXT NULL,
        visibility VARCHAR(20) NOT NULL DEFAULT 'public',
        status VARCHAR(20) NOT NULL DEFAULT 'draft',
        scheduled_start DATETIME NULL,
        estimated_duration_minutes INT NULL,
        stream_room VARCHAR(160) NULL,
        stream_url TEXT NULL,
        playback_url TEXT NULL,
        ingest_url TEXT NULL,
        replay_url TEXT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        started_at DATETIME NULL,
        ended_at DATETIME NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL,
        INDEX idx_status (status),
        INDEX idx_boutique (boutique_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    lk_add_column($pdo, 'nouru_live_events', 'stream_room', 'VARCHAR(160) NULL');
    lk_add_column($pdo, 'nouru_live_events', 'replay_url', 'TEXT NULL');
    lk_add_column($pdo, 'nouru_live_events', 'updated_at', 'DATETIME NULL');
}

function lk_live(PDO $pdo, int $liveId): ?array {
    lk_bootstrap($pdo);
    $st = $pdo->prepare('SELECT * FROM nouru_live_events WHERE id = ? LIMIT 1');
    $st->execute([$liveId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function lk_can_publish(array $live, string $role): bool {
    if ($role === 'viewer') return false;
    if (lk_user_type() === 'admin') return true;
    return lk_user_id() > 0 && (int)($live['owner_customer_id'] ?? 0) === lk_user_id();
}

function lk_room_name(array $live): string {
    $room = lk_s($live['stream_room'] ?? '');
    return $room !== '' ? $room : 'nouru-live-' . (int)$live['id'];
}

function lk_config(): array {
    $key = getenv('LIVEKIT_API_KEY') ?: ($_ENV['LIVEKIT_API_KEY'] ?? '');
    $secret = getenv('LIVEKIT_API_SECRET') ?: ($_ENV['LIVEKIT_API_SECRET'] ?? '');
    $ws = getenv('LIVEKIT_WS_URL') ?: ($_ENV['LIVEKIT_WS_URL'] ?? '');
    return [
        'api_key' => lk_s($key),
        'api_secret' => lk_s($secret),
        'ws_url' => lk_s($ws),
    ];
}

function lk_b64url(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function lk_jwt(array $payload, string $apiKey, string $secret): string {
    $header = ['alg' => 'HS256', 'typ' => 'JWT'];
    $segments = [
        lk_b64url(json_encode($header, JSON_UNESCAPED_SLASHES)),
        lk_b64url(json_encode($payload, JSON_UNESCAPED_SLASHES)),
    ];
    $signature = hash_hmac('sha256', implode('.', $segments), $secret, true);
    $segments[] = lk_b64url($signature);
    return implode('.', $segments);
}

function lk_stats(PDO $pdo, int $liveId): array {
    $viewers = 0; $likes = 0; $comments = 0;
    try {
        $st = $pdo->prepare("SELECT COUNT(*) FROM nouru_live_viewers WHERE live_id = ? AND last_seen >= (NOW() - INTERVAL 45 SECOND) AND left_at IS NULL");
        $st->execute([$liveId]); $viewers = (int)$st->fetchColumn();
    } catch (Throwable $e) {}
    try {
        $st = $pdo->prepare('SELECT COUNT(*) FROM nouru_live_reactions WHERE live_id = ?');
        $st->execute([$liveId]); $likes = (int)$st->fetchColumn();
    } catch (Throwable $e) {}
    try {
        $st = $pdo->prepare("SELECT COUNT(*) FROM nouru_live_comments WHERE live_id = ? AND status = 'visible'");
        $st->execute([$liveId]); $comments = (int)$st->fetchColumn();
    } catch (Throwable $e) {}
    return ['viewers' => $viewers, 'likes' => $likes, 'comments' => $comments];
}
