<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id, X-LiveKit-Signature, X-LiveKit-Webhook-Secret');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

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

$configLoaded = false;
foreach ([__DIR__ . '/../style/admin/inc/config.php', __DIR__ . '/../boutique/admin_fin/inc/config.php'] as $configPath) {
    if (file_exists($configPath)) {
        require_once $configPath;
        $configLoaded = true;
        break;
    }
}

function lk_json(array $payload, int $code = 200): void {
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (!$configLoaded || !isset($pdo) || !$pdo instanceof PDO) {
    lk_json(['success' => false, 'error' => 'db_config_missing'], 500);
}

function lk_input(): array {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') return $_GET;
    $raw = file_get_contents('php://input');
    $json = json_decode($raw ?: '', true);
    if (is_array($json)) return $json;
    return $_POST ?: [];
}

function lk_env(string $key, string $fallback = ''): string {
    $value = getenv($key);
    if (is_string($value) && trim($value) !== '') return trim($value);
    if (array_key_exists($key, $_ENV) && is_string($_ENV[$key]) && trim($_ENV[$key]) !== '') return trim($_ENV[$key]);
    if (array_key_exists($key, $_SERVER) && is_string($_SERVER[$key]) && trim($_SERVER[$key]) !== '') return trim($_SERVER[$key]);
    return $fallback;
}

function lk_api_key(): string {
    return lk_env('LIVEKIT_API_KEY', defined('LIVEKIT_API_KEY') ? (string)LIVEKIT_API_KEY : 'devkey');
}

function lk_api_secret(): string {
    return lk_env('LIVEKIT_API_SECRET', defined('LIVEKIT_API_SECRET') ? (string)LIVEKIT_API_SECRET : 'secret1234567890123456789012345678');
}

function lk_ws_url(): string {
    return rtrim(lk_env('LIVEKIT_WS_URL', lk_env('LIVEKIT_URL', 'wss://nouru-live.local')), '/');
}

function lk_user_id(): int {
    return (int)($_SESSION['customer']['cust_id'] ?? $_SESSION['cust_id'] ?? $_SESSION['user_id'] ?? 0);
}

function lk_is_admin(): bool {
    return !empty($_SESSION['admin']) || !empty($_SESSION['admin_id']) || !empty($_SESSION['user']['is_admin']);
}

function lk_str($value): string {
    return trim((string)($value ?? ''));
}

function lk_bool($value): bool {
    if (is_bool($value)) return $value;
    return in_array(strtolower(trim((string)$value)), ['1', 'true', 'yes', 'on', 'active'], true);
}

function lk_table_exists(PDO $pdo, string $table): bool {
    static $cache = [];
    if (array_key_exists($table, $cache)) return $cache[$table];
    try {
        $st = $pdo->prepare('SHOW TABLES LIKE ?');
        $st->execute([$table]);
        return $cache[$table] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$table] = false;
    }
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

function lk_add_column_if_missing(PDO $pdo, string $table, string $column, string $definition): void {
    if (!lk_table_exists($pdo, $table) || lk_column_exists($pdo, $table, $column)) return;
    try {
        $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
    } catch (Throwable $e) {
        error_log('livekit schema column error: ' . $table . '.' . $column . ' ' . $e->getMessage());
    }
}

function lk_ensure_schema(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS nouru_live_events (
        id INT AUTO_INCREMENT PRIMARY KEY,
        boutique_id INT NOT NULL DEFAULT 0,
        owner_customer_id INT NOT NULL DEFAULT 0,
        title VARCHAR(160) NOT NULL DEFAULT '',
        description TEXT NULL,
        category VARCHAR(120) NULL,
        cover_url TEXT NULL,
        visibility ENUM('public','private') NOT NULL DEFAULT 'public',
        status ENUM('draft','scheduled','live','ended','cancelled') NOT NULL DEFAULT 'draft',
        scheduled_start DATETIME NULL,
        estimated_duration_minutes INT NOT NULL DEFAULT 45,
        started_at DATETIME NULL,
        ended_at DATETIME NULL,
        stream_provider VARCHAR(40) NOT NULL DEFAULT 'livekit',
        stream_room VARCHAR(120) NULL,
        stream_url TEXT NULL,
        playback_url TEXT NULL,
        ingest_url TEXT NULL,
        replay_url TEXT NULL,
        record_replay TINYINT(1) NOT NULL DEFAULT 1,
        notify_followers TINYINT(1) NOT NULL DEFAULT 1,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        pinned_product_id INT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_live_status (status, is_active),
        INDEX idx_live_room (stream_room),
        INDEX idx_live_owner (owner_customer_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    foreach ([
        'stream_provider' => "VARCHAR(40) NOT NULL DEFAULT 'livekit'",
        'stream_room' => 'VARCHAR(120) NULL',
        'stream_url' => 'TEXT NULL',
        'playback_url' => 'TEXT NULL',
        'ingest_url' => 'TEXT NULL',
        'replay_url' => 'TEXT NULL',
        'is_active' => 'TINYINT(1) NOT NULL DEFAULT 1',
    ] as $column => $definition) {
        lk_add_column_if_missing($pdo, 'nouru_live_events', $column, $definition);
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS nouru_livekit_events (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        live_id INT NULL,
        room_name VARCHAR(160) NULL,
        event_name VARCHAR(80) NOT NULL,
        participant_identity VARCHAR(160) NULL,
        payload_json JSON NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_lk_event_live (live_id, event_name, created_at),
        INDEX idx_lk_event_room (room_name, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS nouru_live_viewers (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        live_id INT NOT NULL,
        session_key VARCHAR(120) NOT NULL,
        user_id INT NULL,
        joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        last_seen DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        left_at DATETIME NULL,
        UNIQUE KEY uniq_live_session (live_id, session_key),
        INDEX idx_live_viewers_live (live_id, last_seen)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function lk_base64url(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function lk_generate_token(string $identity, string $roomName, array $grants, array $metadata = [], int $ttl = 3600): string {
    $now = time();
    $payload = [
        'iss' => lk_api_key(),
        'sub' => $identity,
        'nbf' => $now - 5,
        'exp' => $now + $ttl,
        'video' => [
            'room' => $roomName,
            'roomJoin' => true,
            'canPublish' => (bool)($grants['canPublish'] ?? false),
            'canSubscribe' => (bool)($grants['canSubscribe'] ?? true),
            'canPublishData' => (bool)($grants['canPublishData'] ?? true),
            'canUpdateOwnMetadata' => true,
        ],
        'metadata' => json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ];
    $header = ['alg' => 'HS256', 'typ' => 'JWT'];
    $segments = [
        lk_base64url(json_encode($header, JSON_UNESCAPED_SLASHES)),
        lk_base64url(json_encode($payload, JSON_UNESCAPED_SLASHES)),
    ];
    $signature = hash_hmac('sha256', implode('.', $segments), lk_api_secret(), true);
    $segments[] = lk_base64url($signature);
    return implode('.', $segments);
}

function lk_live(PDO $pdo, int $liveId): ?array {
    $st = $pdo->prepare('SELECT * FROM nouru_live_events WHERE id = ? LIMIT 1');
    $st->execute([$liveId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function lk_live_by_room(PDO $pdo, string $roomName): ?array {
    $st = $pdo->prepare('SELECT * FROM nouru_live_events WHERE stream_room = ? LIMIT 1');
    $st->execute([$roomName]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function lk_room_name(array $live): string {
    $room = lk_str($live['stream_room'] ?? '');
    if ($room !== '' && preg_match('/^[a-zA-Z0-9_-]{3,120}$/', $room)) return $room;
    return 'nouru-live-' . (int)$live['id'];
}

function lk_live_summary(array $live): array {
    return [
        'id' => (int)$live['id'],
        'title' => (string)($live['title'] ?? ''),
        'status' => (string)($live['status'] ?? ''),
        'room' => lk_room_name($live),
        'started_at' => $live['started_at'] ?? null,
        'ended_at' => $live['ended_at'] ?? null,
    ];
}

function lk_can_publish(array $live, int $userId, string $role): bool {
    if ($role === 'viewer') return false;
    if ($role === 'admin') return lk_is_admin();
    return $userId > 0 && (int)($live['owner_customer_id'] ?? 0) === $userId;
}

function lk_identity(string $role, int $userId, string $requested = ''): string {
    $requested = preg_replace('/[^a-zA-Z0-9_-]/', '', $requested);
    if ($requested !== '') return substr($requested, 0, 80);
    if ($userId > 0) return $role . '_' . $userId;
    return $role . '_' . substr(hash('sha256', session_id() ?: (string)microtime(true)), 0, 16);
}

function lk_stats(PDO $pdo, int $liveId): array {
    $viewers = 0;
    if (lk_table_exists($pdo, 'nouru_live_viewers')) {
        $st = $pdo->prepare("SELECT COUNT(*) FROM nouru_live_viewers WHERE live_id = ? AND last_seen >= (NOW() - INTERVAL 45 SECOND) AND left_at IS NULL");
        $st->execute([$liveId]);
        $viewers = (int)$st->fetchColumn();
    }
    $likes = 0;
    if (lk_table_exists($pdo, 'nouru_live_reactions')) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM nouru_live_reactions WHERE live_id = ?');
        $st->execute([$liveId]);
        $likes = (int)$st->fetchColumn();
    }
    $comments = 0;
    if (lk_table_exists($pdo, 'nouru_live_comments')) {
        $st = $pdo->prepare("SELECT COUNT(*) FROM nouru_live_comments WHERE live_id = ? AND status = 'visible'");
        $st->execute([$liveId]);
        $comments = (int)$st->fetchColumn();
    }
    return [
        'viewers' => $viewers,
        'likes' => $likes,
        'comments' => $comments,
        'sales' => 0,
        'orders' => 0,
        'conversion_rate' => 0,
    ];
}

function lk_products(PDO $pdo, int $liveId): array {
    if (!lk_table_exists($pdo, 'nouru_live_products') || !lk_table_exists($pdo, 'tbl_product')) return [];
    $st = $pdo->prepare("
        SELECT lp.id AS live_product_id, lp.product_id, lp.price_live, lp.stock_live, lp.promo_price, lp.coupon_code, lp.is_pinned,
               p.p_name, p.p_current_price, p.p_old_price, p.p_qty, p.p_featured_photo
        FROM nouru_live_products lp
        INNER JOIN tbl_product p ON p.p_id = lp.product_id
        WHERE lp.live_id = ?
        ORDER BY lp.is_pinned DESC, lp.id ASC
        LIMIT 80
    ");
    $st->execute([$liveId]);
    return array_map(static function (array $row): array {
        return [
            'live_product_id' => (int)$row['live_product_id'],
            'id' => (int)$row['product_id'],
            'title' => (string)$row['p_name'],
            'price' => (float)$row['p_current_price'],
            'old_price' => $row['p_old_price'] !== null ? (float)$row['p_old_price'] : null,
            'stock' => (int)$row['p_qty'],
            'price_live' => $row['price_live'] !== null ? (float)$row['price_live'] : null,
            'stock_live' => $row['stock_live'] !== null ? (int)$row['stock_live'] : null,
            'promo_price' => $row['promo_price'] !== null ? (float)$row['promo_price'] : null,
            'coupon_code' => $row['coupon_code'] ?? null,
            'is_pinned' => (bool)$row['is_pinned'],
            'image_url' => (string)($row['p_featured_photo'] ?? ''),
        ];
    }, $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
}

