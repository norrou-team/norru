<?php

declare(strict_types=1);

require_once __DIR__ . '/_security_bootstrap.php'; // compression gzip des réponses
header('Content-Type: application/json; charset=utf-8');

function da_allowed_origin(): string {
    $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($origin === '') return '*';
    $host = strtolower((string)(parse_url($origin, PHP_URL_HOST) ?: ''));
    $allowed = ['localhost', '127.0.0.1'];
    $env = trim((string)(getenv('NOURU_ALLOWED_ORIGINS') ?: ''));
    foreach (array_filter(array_map('trim', explode(',', $env))) as $url) {
        $h = strtolower((string)(parse_url($url, PHP_URL_HOST) ?: $url));
        if ($h !== '') $allowed[] = $h;
    }
    if (in_array($host, $allowed, true) || preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[01])\.)/', $host)) return $origin;
    return 'null';
}

header('Access-Control-Allow-Origin: ' . da_allowed_origin());
header('Vary: Origin');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Session-Id');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

function da_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function da_s($value): string {
    return trim((string)($value ?? ''));
}

function da_input(): array {
    $raw = file_get_contents('php://input');
    $json = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : [];
    return array_merge($_POST ?: [], is_array($json) ? $json : []);
}

function da_session_id_from_request(): ?string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
    if (!is_string($sid) || trim($sid) === '') $sid = $_POST['session_id'] ?? $_GET['session_id'] ?? null;
    if (!is_string($sid)) return null;
    $sid = trim($sid);
    return preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid) ? $sid : null;
}

function da_table_exists(PDO $pdo, string $table): bool {
    // Structure lue depuis le cache (_schema_cache.php) : plus de SHOW … à chaque requête.
    require_once __DIR__ . '/_schema_cache.php';
    $__known = nouru_schema_has_table($pdo, (string)$table);
    if ($__known !== null) return $__known;
    try {
        $st = $pdo->prepare('SHOW TABLES LIKE ?');
        $st->execute([$table]);
        return (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function da_column_exists(PDO $pdo, string $table, string $column): bool {
    // Structure lue depuis le cache (_schema_cache.php) : plus de SHOW … à chaque requête.
    require_once __DIR__ . '/_schema_cache.php';
    $__known = nouru_schema_has_column($pdo, (string)$table, (string)$column);
    if ($__known !== null) return $__known;
    try {
        $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $st->execute([$column]);
        return (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function da_update_existing(PDO $pdo, string $table, array $values, string $where, array $whereParams): void {
    if (!da_table_exists($pdo, $table)) return;
    $sets = [];
    $params = [];
    foreach ($values as $column => $value) {
        if (!da_column_exists($pdo, $table, $column)) continue;
        $sets[] = "`$column` = ?";
        $params[] = $value;
    }
    if (!$sets) return;
    $sql = "UPDATE `$table` SET " . implode(', ', $sets) . " WHERE $where";
    $st = $pdo->prepare($sql);
    $st->execute(array_merge($params, $whereParams));
}

$sid = da_session_id_from_request();
if ($sid && session_status() === PHP_SESSION_NONE) session_id($sid);
if (session_status() === PHP_SESSION_NONE) session_start();

$custId = (int)($_SESSION['customer']['cust_id'] ?? $_SESSION['customer']['id'] ?? 0);
if ($custId <= 0) da_json(['success' => false, 'error' => 'Session requise.'], 401);

$input = da_input();
if (strtoupper(da_s($input['confirmation'] ?? '')) !== 'SUPPRIMER') {
    da_json(['success' => false, 'error' => 'Confirmation requise.'], 422);
}

$reason = substr(da_s($input['reason'] ?? ''), 0, 500);
$now = date('Y-m-d H:i:s');
$maskedEmail = 'deleted_' . $custId . '_' . time() . '@deleted.nouru.local';
$maskedPhone = 'deleted_' . $custId;

try {
    $pdo->beginTransaction();

    $st = $pdo->prepare('SELECT * FROM tbl_customer WHERE cust_id = ? LIMIT 1 FOR UPDATE');
    $st->execute([$custId]);
    $customer = $st->fetch(PDO::FETCH_ASSOC);
    if (!$customer) {
        $pdo->rollBack();
        da_json(['success' => false, 'error' => 'Compte introuvable.'], 404);
    }

    if (da_table_exists($pdo, 'nouru_account_deletions')) {
        $log = $pdo->prepare('INSERT INTO nouru_account_deletions (cust_id, email, phone, reason, ip_address, user_agent, requested_at) VALUES (?,?,?,?,?,?,?)');
        $log->execute([
            $custId,
            da_s($customer['cust_email'] ?? $customer['email'] ?? ''),
            da_s($customer['cust_phone'] ?? $customer['phone'] ?? ''),
            $reason,
            da_s($_SERVER['REMOTE_ADDR'] ?? ''),
            da_s($_SERVER['HTTP_USER_AGENT'] ?? ''),
            $now,
        ]);
    }

    da_update_existing($pdo, 'tbl_customer', [
        'account_status' => 'deleted',
        'actif' => 0,
        'is_active' => 0,
        'cust_status' => 'deleted',
        'cust_name' => 'Compte supprimé',
        'cust_b_name' => 'Compte supprimé',
        'cust_firstname' => 'Compte',
        'cust_lastname' => 'supprimé',
        'cust_email' => $maskedEmail,
        'email' => $maskedEmail,
        'cust_phone' => $maskedPhone,
        'phone' => $maskedPhone,
        'photo_profil' => null,
        'avatar' => null,
        'push_enabled' => 0,
        'biometric_preference' => 0,
        'deleted_at' => $now,
        'date_modification' => $now,
    ], 'cust_id = ?', [$custId]);

    da_update_existing($pdo, 'tbl_user_sessions', [
        'is_active' => 0,
        'revoked_at' => $now,
        'last_activity' => $now,
    ], 'cust_id = ?', [$custId]);

    if (da_table_exists($pdo, 'tbl_boutiques')) {
        da_update_existing($pdo, 'tbl_boutiques', [
            'is_active' => 0,
            'actif' => 0,
            'status' => 'owner_deleted',
            'date_modification' => $now,
        ], 'id_proprietaire = ?', [$custId]);
    }

    if (da_table_exists($pdo, 'tbl_push_tokens')) {
        da_update_existing($pdo, 'tbl_push_tokens', [
            'is_active' => 0,
            'revoked_at' => $now,
        ], 'cust_id = ?', [$custId]);
    }

    $pdo->commit();

    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }

    da_json([
        'success' => true,
        'message' => 'Votre compte NOURU a été désactivé. Les historiques légaux liés aux commandes restent conservés.',
        'deleted_at' => $now,
    ]);
} catch (Throwable $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    error_log('api_delete_account: ' . $e->getMessage());
    da_json(['success' => false, 'error' => 'Suppression impossible pour le moment.'], 500);
}

