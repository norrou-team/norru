<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_save_push_token');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function _push_table_exists(PDO $pdo, string $table): bool {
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

function _push_table_column_exists(PDO $pdo, string $table, string $column): bool {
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

function _push_resolve_session_id(): ?string {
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
    return $sid === '' ? null : $sid;
}

$sid = _push_resolve_session_id();
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid)) {
    session_id($sid);
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

$customer = $_SESSION['customer'] ?? null;
$me = is_array($customer) ? (int)($customer['cust_id'] ?? $customer['id'] ?? $customer['customer_id'] ?? 0) : 0;
if ($me <= 0) {
    echo json_encode(['success' => false, 'error' => 'Utilisateur non connecté']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$token = trim((string)($input['token'] ?? $_POST['token'] ?? ''));
if ($token === '') {
    echo json_encode(['success' => false, 'error' => 'Token manquant']);
    exit;
}

try {
    if (!_push_table_exists($pdo, 'push_tokens')) {
        echo json_encode(['success' => false, 'error' => 'Migration push_tokens requise.', 'migration' => 'scripts/migrations/2026_07_18_push_tokens.sql']);
        exit;
    }
    $platform = trim((string)($input['platform'] ?? $_POST['platform'] ?? ''));
    $deviceId = trim((string)($input['device_id'] ?? $_POST['device_id'] ?? ''));
    $columns = ['user_id', 'token', 'updated_at'];
    $values = [$me, $token, date('Y-m-d H:i:s')];
    if (_push_table_column_exists($pdo, 'push_tokens', 'platform')) { $columns[] = 'platform'; $values[] = $platform !== '' ? $platform : null; }
    if (_push_table_column_exists($pdo, 'push_tokens', 'device_id')) { $columns[] = 'device_id'; $values[] = $deviceId !== '' ? $deviceId : null; }
    $placeholders = implode(',', array_fill(0, count($columns), '?'));
    $updates = 'user_id = VALUES(user_id), updated_at = NOW()';
    if (in_array('platform', $columns, true)) $updates .= ', platform = VALUES(platform)';
    if (in_array('device_id', $columns, true)) $updates .= ', device_id = VALUES(device_id)';
    $stmt = $pdo->prepare('INSERT INTO push_tokens (`' . implode('`,`', $columns) . '`) VALUES (' . $placeholders . ') ON DUPLICATE KEY UPDATE ' . $updates);
    $stmt->execute($values);
    echo json_encode(['success' => true]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
}
