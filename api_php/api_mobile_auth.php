<?php
/**
 * Mobile Auth API
 * Actions: register, request_reset, confirm_reset, social_login, create_boutique.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_mobile_auth');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Session-Id, X-Device-Id, X-Device-Name, X-Device-Label');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function ma_session_id_from_request(): ?string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
    if (!is_string($sid) || trim($sid) === '') $sid = $_GET['session_id'] ?? $_POST['session_id'] ?? null;
    if (!is_string($sid)) return null;
    $sid = trim($sid);
    return preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid) ? $sid : null;
}

$sid = ma_session_id_from_request();
if ($sid) session_id($sid);
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

function ma_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function ma_input(): array {
    $raw = file_get_contents('php://input');
    $json = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : [];
    return array_merge($_POST ?: [], is_array($json) ? $json : []);
}

function ma_s($value): string { return trim((string)($value ?? '')); }

function ma_local_env(): array {
    static $env = null;
    if (is_array($env)) return $env;
    $env = [];
    $paths = [
        dirname(__FILE__) . '/../.env',
        dirname(__FILE__, 4) . '/.env',
    ];
    foreach ($paths as $path) {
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
            if ($key !== '') $env[$key] = $value;
        }
    }
    return $env;
}

function ma_env($names, string $default = ''): string {
    $keys = is_array($names) ? $names : [$names];
    $local = ma_local_env();
    foreach ($keys as $key) {
        $value = getenv($key);
        if ($value === false && isset($_ENV[$key])) $value = $_ENV[$key];
        if ($value === false && array_key_exists($key, $local)) $value = $local[$key];
        $value = ma_s($value === false ? '' : $value);
        if ($value === '') continue;
        $lower = strtolower($value);
        if (strpos($value, 'YOUR_') === 0 || $lower === 'mail.example.com' || $lower === 'from@example.com' || $lower === 'your_email@example.com') continue;
        return $value;
    }
    return $default;
}

function ma_set_mail_error(string $message): void {
    $GLOBALS['MA_LAST_MAIL_ERROR'] = $message;
    error_log('mobile auth mail: ' . $message);
}

function ma_last_mail_error(): string {
    return ma_s($GLOBALS['MA_LAST_MAIL_ERROR'] ?? '');
}

function ma_header_value(string $name): string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    foreach ($headers as $key => $value) {
        if (strtolower((string)$key) === strtolower($name)) return ma_s($value);
    }
    $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
    return ma_s($_SERVER[$serverKey] ?? '');
}

function ma_device_id(): string {
    global $input;
    $id = ma_s(($input ?? [])['device_id'] ?? ma_header_value('X-Device-Id'));
    if ($id === '') $id = ma_s(ma_header_value('X-Session-Id') ?: session_id());
    $id = preg_replace('/[^A-Za-z0-9._:-]/', '', $id);
    return $id !== '' ? substr($id, 0, 120) : bin2hex(random_bytes(12));
}

function ma_device_name(): string {
    global $input;
    $name = ma_s(($input ?? [])['device_name'] ?? ma_header_value('X-Device-Name') ?: ma_header_value('X-Device-Label'));
    if ($name === '') $name = ma_s($_SERVER['HTTP_USER_AGENT'] ?? 'Appareil NOURU');
    return substr($name, 0, 180);
}

function ma_request_os(): string {
    $ua = strtolower(ma_s($_SERVER['HTTP_USER_AGENT'] ?? ''));
    if (strpos($ua, 'android') !== false) return 'Android';
    if (strpos($ua, 'iphone') !== false || strpos($ua, 'ipad') !== false || strpos($ua, 'ios') !== false) return 'iOS';
    if (strpos($ua, 'windows') !== false) return 'Windows';
    if (strpos($ua, 'mac') !== false) return 'macOS';
    if (strpos($ua, 'linux') !== false) return 'Linux';
    return 'Mobile/Web';
}

function ma_verify_customer_password(string $password, string $stored): array {
    $stored = trim($stored);
    if ($password === '' || $stored === '') return ['ok' => false, 'needs_rehash' => false];

    $info = password_get_info($stored);
    if (!empty($info['algo'])) {
        $ok = password_verify($password, $stored);
        return [
            'ok' => $ok,
            'needs_rehash' => $ok && password_needs_rehash($stored, PASSWORD_DEFAULT),
        ];
    }

    // Compatibilite avec les anciens comptes NOURU crees par le backoffice legacy.
    if (preg_match('/^[a-f0-9]{32}$/i', $stored)) {
        return [
            'ok' => hash_equals(strtolower($stored), md5($password)),
            'needs_rehash' => true,
        ];
    }

    // Dernier filet pour de tres anciennes donnees locales en clair.
    return [
        'ok' => hash_equals($stored, $password),
        'needs_rehash' => true,
    ];
}

function ma_column_exists(PDO $pdo, string $table, string $column): bool {
    // Structure lue depuis le cache (_schema_cache.php) : plus de SHOW … à chaque requête.
    require_once __DIR__ . '/_schema_cache.php';
    $__known = nouru_schema_has_column($pdo, (string)$table, (string)$column);
    if ($__known !== null) return $__known;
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

function ma_table_exists(PDO $pdo, string $table): bool {
    // Structure lue depuis le cache (_schema_cache.php) : plus de SHOW … à chaque requête.
    require_once __DIR__ . '/_schema_cache.php';
    $__known = nouru_schema_has_table($pdo, (string)$table);
    if ($__known !== null) return $__known;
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

function ma_table_has_columns(PDO $pdo, string $table, array $columns): bool {
    if (!ma_table_exists($pdo, $table)) return false;
    foreach ($columns as $column) {
        if (!ma_column_exists($pdo, $table, $column)) return false;
    }
    return true;
}

function ma_schema_ready(PDO $pdo): bool {
    if (!ma_table_has_columns($pdo, 'tbl_customer', [
        'email_verified', 'phone_verified', 'account_status', 'verification_code',
        'verification_code_created_at', 'verification_code_expires_at', 'verification_attempts',
        'verification_resend_count', 'verification_resend_window_start', 'auth_methods',
        'last_login_at', 'google_id', 'facebook_id', 'apple_id', 'auth_provider', 'avatar', 'last_login',
    ])) {
        return false;
    }

    $tables = [
        'nouru_auth_identities' => ['provider', 'provider_user_id', 'email', 'phone'],
        'nouru_phone_otps' => ['phone', 'code_hash', 'expires_at'],
        'nouru_email_verifications' => ['email', 'token_hash', 'expires_at', 'attempts'],
        'nouru_boutique_types' => ['boutique_id', 'type_boutique_id'],
        'nouru_email_otps' => ['email', 'code_hash', 'expires_at'],
        'nouru_sensitive_otps' => ['cust_id', 'channel', 'target', 'purpose', 'code_hash', 'expires_at'],
        'nouru_login_history' => ['cust_id', 'session_id', 'method', 'device_label'],
        'tbl_user_sessions' => ['session_id', 'cust_id', 'device_id', 'refresh_token_hash', 'refresh_expires_at', 'is_active'],
        'tbl_auth_logs' => ['action', 'provider', 'device_id', 'account_key', 'status'],
        'tbl_token_blacklist' => ['token_hash', 'token_type', 'expires_at'],
        'nouru_password_resets' => ['cust_id', 'token_hash', 'expires_at'],
    ];

    foreach ($tables as $table => $columns) {
        if (!ma_table_has_columns($pdo, $table, $columns)) return false;
    }

    return true;
}

function ma_require_schema(PDO $pdo): void {
    if (ma_schema_ready($pdo)) return;
    ma_json([
        'success' => false,
        'error' => 'Migration auth requise.',
        'migration' => 'php scripts/migrate-runtime-schema-remediation.php',
    ], 503);
}

function ma_base64url(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function ma_jwt(array $payload, int $ttlSeconds = 900, string $type = 'access'): string {
    $secret = getenv('NOURU_JWT_SECRET') ?: getenv('JWT_SECRET') ?: 'nouru-local-dev-secret-change-me';
    $header = ['typ' => 'JWT', 'alg' => 'HS256'];
    $now = time();
    $payload = array_merge([
        'iat' => $now,
        'exp' => $now + $ttlSeconds,
        'iss' => 'nouru-mobile',
        'type' => $type,
        'jti' => bin2hex(random_bytes(12)),
    ], $payload);
    $segments = [ma_base64url(json_encode($header)), ma_base64url(json_encode($payload))];
    $signature = hash_hmac('sha256', implode('.', $segments), $secret, true);
    $segments[] = ma_base64url($signature);
    return implode('.', $segments);
}

function ma_request_ip(): string {
    return ma_s($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '');
}

function ma_log_auth_event(PDO $pdo, ?int $custId, string $action, string $provider, string $status, array $details = []): void {
    try {
        $pdo->prepare('INSERT INTO tbl_auth_logs (cust_id, action, provider, ip, device_id, account_key, country, device, status, details) VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute([
                $custId ?: null,
                substr($action, 0, 64),
                substr($provider, 0, 32),
                ma_request_ip(),
                ma_device_id(),
                substr(ma_s($details['account_key'] ?? $details['identifier'] ?? $details['email'] ?? $details['phone'] ?? ''), 0, 191),
                ma_s($details['country'] ?? ''),
                ma_device_name(),
                substr($status, 0, 32),
                $details ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            ]);
    } catch (Throwable $e) {
        error_log('mobile auth log event: ' . $e->getMessage());
    }
}

function ma_rate_limit_or_fail(PDO $pdo, string $action, int $limit = 18, int $windowSeconds = 600, string $accountKey = ''): void {
    try {
        $since = date('Y-m-d H:i:s', time() - $windowSeconds);
        $deviceId = ma_device_id();
        $accountKey = substr(strtolower(trim($accountKey)), 0, 191);
        $sql = "SELECT COUNT(*) FROM tbl_auth_logs
            WHERE action = ?
              AND status = 'failed'
              AND created_at >= ?
              AND (ip = ? OR device_id = ?" . ($accountKey !== '' ? " OR account_key = ?" : "") . ")";
        $params = [$action, $since, ma_request_ip(), $deviceId];
        if ($accountKey !== '') $params[] = $accountKey;
        $st = $pdo->prepare($sql);
        $st->execute($params);
        if ((int)$st->fetchColumn() >= $limit) {
            ma_json(['success' => false, 'error' => 'Trop de tentatives. Reessayez dans quelques minutes.'], 429);
        }
    } catch (Throwable $e) {
        // Le rate limiting ne doit jamais bloquer l'API si la table de logs est indisponible.
    }
}

function ma_email_verification_ttl_seconds(): int {
    return 900;
}

function ma_email_verification_resend_delay_seconds(): int {
    return 60;
}

function ma_email_verification_hash(string $code): string {
    return password_hash($code, PASSWORD_DEFAULT);
}

function ma_email_verification_matches(string $storedHash, string $code): bool {
    $storedHash = trim($storedHash);
    if ($storedHash === '' || $code === '') return false;
    $info = password_get_info($storedHash);
    if (!empty($info['algo'])) return password_verify($code, $storedHash);
    return hash_equals($storedHash, hash('sha256', $code));
}

function ma_mask_email(string $email): string {
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return '';
    [$local, $domain] = explode('@', $email, 2);
    $prefix = substr($local, 0, min(3, max(1, strlen($local))));
    return $prefix . '***@' . $domain;
}

function ma_customer_needs_email_activation(array $row): bool {
    $accountStatus = strtolower(ma_s($row['account_status'] ?? ''));
    return (int)($row['email_verified'] ?? 0) !== 1
        || $accountStatus === 'pending'
        || $accountStatus === 'verification_pending';
}

function ma_email_verification_timing(PDO $pdo, int $custId): array {
    try {
        $st = $pdo->prepare("SELECT
            TIMESTAMPDIFF(SECOND, verification_code_created_at, NOW()) AS code_age_seconds,
            TIMESTAMPDIFF(SECOND, NOW(), verification_code_expires_at) AS expires_in_seconds,
            TIMESTAMPDIFF(SECOND, verification_resend_window_start, NOW()) AS resend_window_age_seconds,
            TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(verification_resend_window_start, INTERVAL 1 HOUR)) AS resend_window_remaining_seconds,
            verification_resend_count
            FROM tbl_customer WHERE cust_id = ? LIMIT 1");
        $st->execute([$custId]);
        $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        return [
            'code_age_seconds' => isset($row['code_age_seconds']) ? (int)$row['code_age_seconds'] : null,
            'expires_in_seconds' => isset($row['expires_in_seconds']) ? (int)$row['expires_in_seconds'] : null,
            'resend_window_age_seconds' => isset($row['resend_window_age_seconds']) ? (int)$row['resend_window_age_seconds'] : null,
            'resend_window_remaining_seconds' => isset($row['resend_window_remaining_seconds']) ? (int)$row['resend_window_remaining_seconds'] : null,
            'verification_resend_count' => (int)($row['verification_resend_count'] ?? 0),
        ];
    } catch (Throwable $e) {
        return [
            'code_age_seconds' => null,
            'expires_in_seconds' => null,
            'resend_window_age_seconds' => null,
            'resend_window_remaining_seconds' => null,
            'verification_resend_count' => 0,
        ];
    }
}

function ma_prepare_email_verification_code(PDO $pdo, int $custId, string $email, bool $countAsResend = true): array {
    $email = strtolower(trim($email));
    if ($custId <= 0 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Compte ou adresse e-mail invalide.'];
    }

    $timing = ma_email_verification_timing($pdo, $custId);
    $nextResendCount = 0;
    $resetWindow = true;
    if ($countAsResend) {
        $age = $timing['code_age_seconds'];
        if ($age !== null && $age >= 0 && $age < ma_email_verification_resend_delay_seconds()) {
            return [
                'ok' => false,
                'error' => 'Un code vient deja d etre envoye. Patientez avant de recommencer.',
                'retry_after' => ma_email_verification_resend_delay_seconds() - $age,
            ];
        }
        $windowAge = $timing['resend_window_age_seconds'];
        $resetWindow = $windowAge === null || $windowAge < 0 || $windowAge >= 3600;
        $currentCount = $resetWindow ? 0 : (int)$timing['verification_resend_count'];
        if ($currentCount >= 5) {
            return [
                'ok' => false,
                'error' => 'Nombre maximal de tentatives atteint. Veuillez reessayer dans quelques minutes.',
                'retry_after' => max(60, (int)($timing['resend_window_remaining_seconds'] ?? 300)),
            ];
        }
        $nextResendCount = $currentCount + 1;
    }

    $code = (string)random_int(100000, 999999);
    $hash = ma_email_verification_hash($code);

    $sql = "UPDATE tbl_customer SET
            verification_code = ?,
            verification_code_created_at = NOW(),
            verification_code_expires_at = DATE_ADD(NOW(), INTERVAL 15 MINUTE),
            verification_attempts = 0,
            account_status = 'pending',
            email_verified = 0,
            cust_status = 0";
    $params = [$hash];
    if ($countAsResend) {
        $sql .= ", verification_resend_count = ?, verification_resend_window_start = " . ($resetWindow ? "NOW()" : "COALESCE(verification_resend_window_start, NOW())");
        $params[] = $nextResendCount;
    } else {
        $sql .= ", verification_resend_count = 0, verification_resend_window_start = NULL";
    }
    $sql .= " WHERE cust_id = ?";
    $params[] = $custId;
    $pdo->prepare($sql)->execute($params);

    $pdo->prepare('UPDATE nouru_email_verifications SET used_at = NOW() WHERE cust_id = ? AND email = ? AND used_at IS NULL')
        ->execute([$custId, $email]);
    $pdo->prepare('INSERT INTO nouru_email_verifications (cust_id, email, token_hash, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))')
        ->execute([$custId, $email, $hash]);

    return [
        'ok' => true,
        'code' => $code,
        'email' => $email,
        'masked_email' => ma_mask_email($email),
        'expires_in' => ma_email_verification_ttl_seconds(),
        'retry_after' => ma_email_verification_resend_delay_seconds(),
    ];
}

function ma_send_prepared_email_verification(array $prepared): array {
    if (empty($prepared['ok'])) return $prepared;
    $email = (string)($prepared['email'] ?? '');
    $code = (string)($prepared['code'] ?? '');
    $sent = $email !== '' && $code !== '' && ma_send_email_verification($email, $code);
    if (!$sent) {
        return array_merge($prepared, [
            'ok' => false,
            'email_sent' => false,
            'error' => 'L envoi du code par e-mail a echoue.',
            'mail_error' => ma_last_mail_error(),
        ]);
    }
    unset($prepared['code']);
    return array_merge($prepared, ['email_sent' => true]);
}

function ma_create_and_send_email_verification(PDO $pdo, int $custId, string $email, bool $countAsResend = true): array {
    return ma_send_prepared_email_verification(ma_prepare_email_verification_code($pdo, $custId, $email, $countAsResend));
}

function ma_blacklist_token(PDO $pdo, string $token, string $type, ?int $custId, ?string $sessionId, string $reason, int $ttlSeconds): void {
    if ($token === '') return;
    try {
        $pdo->prepare('INSERT IGNORE INTO tbl_token_blacklist (token_hash, token_type, cust_id, session_id, reason, expires_at) VALUES (?,?,?,?,?,?)')
            ->execute([
                hash('sha256', $token),
                substr($type, 0, 32),
                $custId ?: null,
                $sessionId ?: null,
                substr($reason, 0, 120),
                date('Y-m-d H:i:s', time() + max(60, $ttlSeconds)),
            ]);
    } catch (Throwable $e) {
        error_log('mobile auth blacklist: ' . $e->getMessage());
    }
}

function ma_token_is_blacklisted(PDO $pdo, string $token): bool {
    if ($token === '') return false;
    try {
        $st = $pdo->prepare('SELECT 1 FROM tbl_token_blacklist WHERE token_hash = ? AND expires_at > NOW() LIMIT 1');
        $st->execute([hash('sha256', $token)]);
        return (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function ma_issue_token_pair(PDO $pdo, int $custId, string $role, string $method, ?string $sessionIdOverride = null): array {
    $sessionId = $sessionIdOverride ?: session_id();
    if (!is_string($sessionId) || $sessionId === '') $sessionId = bin2hex(random_bytes(24));
    $deviceId = ma_device_id();
    $accessTtl = 900;
    $refreshTtl = 86400 * 30;
    $basePayload = [
        'sub' => $custId,
        'sid' => $sessionId,
        'role' => $role ?: 'client',
        'device_id' => $deviceId,
    ];
    $accessToken = ma_jwt($basePayload, $accessTtl, 'access');
    $refreshToken = ma_jwt($basePayload, $refreshTtl, 'refresh');
    $accessHash = hash('sha256', $accessToken);
    $refreshHash = hash('sha256', $refreshToken);
    $refreshExpiresAt = date('Y-m-d H:i:s', time() + $refreshTtl);

    $pdo->prepare("INSERT INTO tbl_user_sessions (
            session_id, cust_id, device_id, device_name, os, ip_address,
            access_token, refresh_token, access_token_hash, refresh_token_hash,
            refresh_expires_at, created_at, last_activity, revoked_at, is_active
        ) VALUES (?,?,?,?,?,?,NULL,NULL,?,?,?,NOW(),NOW(),NULL,1)
        ON DUPLICATE KEY UPDATE
            cust_id = VALUES(cust_id),
            device_id = VALUES(device_id),
            device_name = VALUES(device_name),
            os = VALUES(os),
            ip_address = VALUES(ip_address),
            access_token = NULL,
            refresh_token = NULL,
            access_token_hash = VALUES(access_token_hash),
            refresh_token_hash = VALUES(refresh_token_hash),
            refresh_expires_at = VALUES(refresh_expires_at),
            last_activity = NOW(),
            revoked_at = NULL,
            is_active = 1")
        ->execute([
            $sessionId,
            $custId,
            $deviceId,
            ma_device_name(),
            ma_request_os(),
            ma_request_ip(),
            $accessHash,
            $refreshHash,
            $refreshExpiresAt,
        ]);

    ma_log_auth_event($pdo, $custId, $method, $method, 'success', ['session_id' => $sessionId, 'device_id' => $deviceId]);

    return [
        'sessionId' => $sessionId,
        'accessToken' => $accessToken,
        'refreshToken' => $refreshToken,
        'expiresIn' => $accessTtl,
        'refreshExpiresIn' => $refreshTtl,
    ];
}

function ma_log_login(PDO $pdo, int $custId, string $method): void {
    try {
        $device = ma_s($_SERVER['HTTP_X_DEVICE_LABEL'] ?? '');
        $ua = ma_s($_SERVER['HTTP_USER_AGENT'] ?? '');
        $pdo->prepare('INSERT INTO nouru_login_history (cust_id, session_id, method, device_label, ip_address, user_agent) VALUES (?,?,?,?,?,?)')
            ->execute([$custId, session_id(), $method, $device, ma_request_ip(), $ua]);
        ma_update($pdo, 'tbl_customer', ['last_login_at' => date('Y-m-d H:i:s')], 'cust_id = ?', [$custId]);
    } catch (Throwable $e) {
        error_log('mobile auth login history: ' . $e->getMessage());
    }
}

function ma_auth_methods(PDO $pdo, int $custId): array {
    $methods = [];
    try {
        $st = $pdo->prepare('SELECT DISTINCT provider FROM nouru_auth_identities WHERE cust_id = ? ORDER BY provider');
        $st->execute([$custId]);
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) ?: [] as $provider) {
            if ($provider) $methods[] = (string)$provider;
        }
    } catch (Throwable $e) {
        // ignore
    }
    if (!in_array('email', $methods, true)) $methods[] = 'email';
    return array_values(array_unique($methods));
}

function ma_link_identity(PDO $pdo, int $custId, string $provider, array $profile): void {
    $providerUserId = ma_s($profile['provider_user_id'] ?? $profile['id'] ?? '');
    $email = strtolower(ma_s($profile['email'] ?? ''));
    $phone = ma_s($profile['phone'] ?? '');
    $photo = ma_s($profile['photo'] ?? $profile['picture'] ?? '');
    $verifiedEmail = !empty($profile['email_verified']) ? 1 : 0;
    $verifiedPhone = !empty($profile['phone_verified']) ? 1 : 0;
    $json = json_encode($profile, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $pdo->prepare("INSERT INTO nouru_auth_identities (cust_id, provider, provider_user_id, email, phone, photo_url, profile_json, verified_email, verified_phone)
        VALUES (?,?,?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE cust_id=VALUES(cust_id), email=VALUES(email), phone=VALUES(phone), photo_url=VALUES(photo_url), profile_json=VALUES(profile_json), verified_email=VALUES(verified_email), verified_phone=VALUES(verified_phone)")
        ->execute([$custId, $provider, $providerUserId ?: null, $email ?: null, $phone ?: null, $photo ?: null, $json, $verifiedEmail, $verifiedPhone]);

    $methods = ma_auth_methods($pdo, $custId);
    $customerUpdates = ['auth_methods' => json_encode($methods, JSON_UNESCAPED_UNICODE)];
    if ($verifiedEmail) $customerUpdates['email_verified'] = 1;
    if ($verifiedPhone) $customerUpdates['phone_verified'] = 1;
    ma_update($pdo, 'tbl_customer', $customerUpdates, 'cust_id = ?', [$custId]);
}

function ma_fetch_json(string $url, array $headers = []): ?array {
    $opts = ['http' => ['timeout' => 8, 'ignore_errors' => true, 'header' => implode("\r\n", $headers)]];
    $ctx = stream_context_create($opts);
    $raw = @file_get_contents($url, false, $ctx);
    if (!is_string($raw) || trim($raw) === '') return null;
    $json = json_decode($raw, true);
    return is_array($json) ? $json : null;
}

function ma_decode_jwt_payload(string $jwt): array {
    $parts = explode('.', $jwt);
    if (count($parts) < 2) return [];
    $payload = strtr($parts[1], '-_', '+/');
    $payload .= str_repeat('=', (4 - strlen($payload) % 4) % 4);
    $raw = base64_decode($payload, true);
    if (!is_string($raw) || $raw === '') return [];
    $json = json_decode($raw, true);
    return is_array($json) ? $json : [];
}

function ma_send_sms_otp(string $phone, string $otp): bool {
    $webhook = ma_env(['NOURU_SMS_WEBHOOK_URL', 'SMS_WEBHOOK_URL']);
    if ($webhook === '') return false;
    $payload = json_encode(['phone' => $phone, 'message' => "Votre code Nouru est $otp. Il expire dans 10 minutes.", 'otp' => $otp], JSON_UNESCAPED_UNICODE);
    $opts = [
        'http' => [
            'method' => 'POST',
            'timeout' => 8,
            'ignore_errors' => true,
            'header' => "Content-Type: application/json\r\n",
            'content' => $payload,
        ],
    ];
    $raw = @file_get_contents($webhook, false, stream_context_create($opts));
    return is_string($raw);
}

function ma_smtp_read($socket): string {
    $response = '';
    while (is_resource($socket) && ($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (strlen($line) >= 4 && $line[3] === ' ') break;
    }
    return $response;
}

function ma_smtp_ok(string $response, array $codes): bool {
    $code = substr(trim($response), 0, 3);
    return in_array($code, array_map('strval', $codes), true);
}

function ma_smtp_public_error(string $response, string $command): string {
    $raw = strtolower($response . ' ' . $command);
    if (strpos($raw, '535') !== false || strpos($raw, 'badcredentials') !== false || strpos($raw, 'username and password not accepted') !== false) {
        return 'Gmail a refuse les identifiants SMTP. Utilisez un mot de passe d application Google, pas le mot de passe normal du compte.';
    }
    if (strpos($raw, '534') !== false || strpos($raw, 'application-specific password') !== false) {
        return 'Gmail demande un mot de passe d application. Activez la validation en deux etapes puis generee un mot de passe d application.';
    }
    if (preg_match('/^[A-Za-z0-9+\/=]{12,}$/', trim($command))) {
        $command = '[valeur SMTP masquee]';
    }
    return 'Commande SMTP refusee: ' . preg_replace('/\s+/', ' ', $command) . ' => ' . trim($response);
}

function ma_smtp_command($socket, string $command, array $codes): bool {
    fwrite($socket, $command . "\r\n");
    $response = ma_smtp_read($socket);
    if (!ma_smtp_ok($response, $codes)) {
        ma_set_mail_error(ma_smtp_public_error($response, $command));
        return false;
    }
    return true;
}

function ma_send_smtp_email(string $to, string $subject, string $html, string $text): bool {
    $host = ma_env(['NOURU_SMTP_HOST', 'MAIL_HOST', 'SMTP_HOST']);
    if ($host === '') {
        ma_set_mail_error('SMTP non configure: NOURU_SMTP_HOST est vide dans .env.');
        return false;
    }
    $port = (int)ma_env(['NOURU_SMTP_PORT', 'MAIL_PORT', 'SMTP_PORT'], '587');
    if ($port <= 0) $port = 587;
    $encryption = strtolower(ma_env(['NOURU_SMTP_ENCRYPTION', 'MAIL_ENCRYPTION', 'SMTP_ENCRYPTION'], 'tls'));
    $username = ma_env(['NOURU_SMTP_USERNAME', 'MAIL_USERNAME', 'SMTP_USERNAME']);
    $password = ma_env(['NOURU_SMTP_PASSWORD', 'MAIL_PASSWORD', 'SMTP_PASSWORD']);
    if ($username === '' || $password === '') {
        ma_set_mail_error('SMTP non configure: NOURU_SMTP_USERNAME ou NOURU_SMTP_PASSWORD est vide dans .env.');
        return false;
    }
    $from = ma_env(['NOURU_MAIL_FROM', 'MAIL_FROM', 'MAIL_FROM_ADDRESS'], $username ?: 'noreply@nouru.local');
    $fromName = ma_env(['NOURU_MAIL_FROM_NAME', 'MAIL_FROM_NAME'], 'NOURU');
    $remote = ($encryption === 'ssl' || $encryption === 'smtps' ? 'ssl://' : '') . $host . ':' . $port;
    $socket = @stream_socket_client($remote, $errno, $errstr, 12, STREAM_CLIENT_CONNECT);
    if (!is_resource($socket)) {
        ma_set_mail_error("Connexion SMTP impossible: $host:$port $errstr");
        return false;
    }
    stream_set_timeout($socket, 12);
    if (!ma_smtp_ok(ma_smtp_read($socket), [220])) {
        fclose($socket);
        return false;
    }
    $serverName = preg_replace('/[^A-Za-z0-9.-]/', '', ma_s($_SERVER['SERVER_NAME'] ?? 'localhost')) ?: 'localhost';
    if (!ma_smtp_command($socket, 'EHLO ' . $serverName, [250])) {
        fclose($socket);
        return false;
    }
    if ($encryption === 'tls' || $encryption === 'starttls') {
        if (!ma_smtp_command($socket, 'STARTTLS', [220])) {
            fclose($socket);
            return false;
        }
        if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            ma_set_mail_error('Connexion SMTP STARTTLS impossible. Verifiez NOURU_SMTP_ENCRYPTION/PORT.');
            fclose($socket);
            return false;
        }
        if (!ma_smtp_command($socket, 'EHLO ' . $serverName, [250])) {
            fclose($socket);
            return false;
        }
    }
    if ($username !== '' || $password !== '') {
        if (!ma_smtp_command($socket, 'AUTH LOGIN', [334])) {
            fclose($socket);
            return false;
        }
        if (!ma_smtp_command($socket, base64_encode($username), [334])) {
            fclose($socket);
            return false;
        }
        if (!ma_smtp_command($socket, base64_encode($password), [235])) {
            fclose($socket);
            return false;
        }
    }
    if (!ma_smtp_command($socket, 'MAIL FROM:<' . $from . '>', [250])) {
        fclose($socket);
        return false;
    }
    if (!ma_smtp_command($socket, 'RCPT TO:<' . $to . '>', [250, 251])) {
        fclose($socket);
        return false;
    }
    if (!ma_smtp_command($socket, 'DATA', [354])) {
        fclose($socket);
        return false;
    }
    $boundary = 'nouru-' . bin2hex(random_bytes(8));
    $safeFromName = str_replace(['<', '>', "\r", "\n"], '', $fromName);
    $body = "From: {$safeFromName} <{$from}>\r\n"
        . "To: <{$to}>\r\n"
        . "Subject: {$subject}\r\n"
        . "MIME-Version: 1.0\r\n"
        . "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n\r\n"
        . "--{$boundary}\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n\r\n"
        . $text . "\r\n\r\n"
        . "--{$boundary}\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n\r\n"
        . $html . "\r\n\r\n"
        . "--{$boundary}--\r\n";
    $body = preg_replace("/\r\n|\r|\n/", "\r\n", $body);
    $body = preg_replace('/^\./m', '..', $body);
    fwrite($socket, $body . "\r\n.\r\n");
    $ok = ma_smtp_ok(ma_smtp_read($socket), [250]);
    ma_smtp_command($socket, 'QUIT', [221, 250]);
    fclose($socket);
    if (!$ok) ma_set_mail_error('SMTP a refuse le contenu du message pour ' . $to);
    return $ok;
}

function ma_send_email_verification(string $email, string $token): bool {
    $GLOBALS['MA_LAST_MAIL_ERROR'] = '';
    $webhook = ma_env(['NOURU_EMAIL_WEBHOOK_URL', 'EMAIL_WEBHOOK_URL']);
    $subject = 'Code de verification NOURU';
    $plainMessage = "Verifiez votre adresse email\n\nNous avons envoye un code de verification a 6 chiffres a votre adresse email.\n\nCode NOURU : $token\n\nCe code expire dans 10 minutes.";
    $safeCode = htmlspecialchars($token, ENT_QUOTES, 'UTF-8');
    $html = '<div style="font-family:Arial,sans-serif;background:#f8fafc;padding:28px;color:#0f172a">'
        . '<div style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:18px;padding:28px;border:1px solid #e2e8f0">'
        . '<h2 style="margin:0 0 12px;font-size:22px">Verifiez votre adresse email</h2>'
        . '<p style="font-size:15px;line-height:22px">Nous avons envoye un code de verification a 6 chiffres a votre adresse email.</p>'
        . '<div style="font-size:34px;letter-spacing:10px;font-weight:800;background:#111827;color:#ffffff;border-radius:14px;padding:18px 20px;text-align:center;margin:22px 0">' . $safeCode . '</div>'
        . '<p style="font-size:14px;color:#64748b">Saisissez le code dans NOURU pour activer votre compte. Ce code expire dans 10 minutes.</p>'
        . '</div></div>';
    if ($webhook !== '') {
        $payload = json_encode([
            'email' => $email,
            'subject' => $subject,
            'token' => $token,
            'message' => $plainMessage,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $opts = [
            'http' => [
                'method' => 'POST',
                'timeout' => 8,
                'ignore_errors' => true,
                'header' => "Content-Type: application/json\r\n",
                'content' => $payload,
            ],
        ];
        $raw = @file_get_contents($webhook, false, stream_context_create($opts));
        if (is_string($raw)) return true;
        ma_set_mail_error('Webhook e-mail configure mais appel echoue pour ' . $email);
    }

    if (ma_send_smtp_email($email, $subject, $html, $plainMessage)) return true;
    $smtpError = ma_last_mail_error();

    if (!function_exists('mail')) {
        ma_set_mail_error($smtpError !== '' ? $smtpError : 'php mail() indisponible.');
        return false;
    }

    $from = ma_env(['NOURU_MAIL_FROM', 'MAIL_FROM', 'MAIL_FROM_ADDRESS'], 'noreply@nouru.local');
    $fromName = ma_env(['NOURU_MAIL_FROM_NAME', 'MAIL_FROM_NAME'], 'NOURU');
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . $fromName . ' <' . $from . '>',
        'Reply-To: ' . $from,
    ];
    $sent = @mail($email, $subject, $html, implode("\r\n", $headers));
    if (!$sent) ma_set_mail_error(($smtpError !== '' ? $smtpError . ' Fallback mail(): ' : '') . 'mail() PHP a echoue pour ' . $email . ' depuis ' . $from . '.');
    return (bool)$sent;
}

function ma_verify_social_profile(string $provider, string $token): ?array {
    if ($token === '') return null;
    if ($provider === 'google') {
        $profile = ma_fetch_json('https://www.googleapis.com/oauth2/v3/userinfo', ['Authorization: Bearer ' . $token]);
        if ((!$profile || empty($profile['sub'])) && substr_count($token, '.') === 2) {
            $profile = ma_fetch_json('https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($token));
        }
        if ((!$profile || empty($profile['sub'])) && strlen($token) > 16) {
            $profile = ma_fetch_json('https://oauth2.googleapis.com/tokeninfo?access_token=' . rawurlencode($token));
        }
        if (!$profile || empty($profile['sub'])) return null;
        return [
            'provider_user_id' => (string)$profile['sub'],
            'email' => (string)($profile['email'] ?? ''),
            'email_verified' => !empty($profile['email_verified']),
            'name' => (string)($profile['name'] ?? trim((string)($profile['given_name'] ?? '') . ' ' . (string)($profile['family_name'] ?? ''))),
            'first_name' => (string)($profile['given_name'] ?? ''),
            'last_name' => (string)($profile['family_name'] ?? ''),
            'photo' => (string)($profile['picture'] ?? ''),
        ];
    }
    if ($provider === 'facebook') {
        $profile = ma_fetch_json('https://graph.facebook.com/me?fields=id,name,email,picture.type(large)&access_token=' . rawurlencode($token));
        if (!$profile || empty($profile['id'])) return null;
        return [
            'provider_user_id' => (string)$profile['id'],
            'email' => (string)($profile['email'] ?? ''),
            'email_verified' => !empty($profile['email']),
            'name' => (string)($profile['name'] ?? ''),
            'photo' => (string)($profile['picture']['data']['url'] ?? ''),
        ];
    }
    if ($provider === 'apple') {
        $profile = ma_decode_jwt_payload($token);
        if (!$profile || empty($profile['sub'])) return null;
        $aud = (string)($profile['aud'] ?? '');
        $expectedAud = getenv('NOURU_APPLE_CLIENT_ID') ?: getenv('EXPO_PUBLIC_APPLE_CLIENT_ID') ?: '';
        if ($expectedAud !== '' && $aud !== $expectedAud) return null;
        return [
            'provider_user_id' => (string)$profile['sub'],
            'email' => (string)($profile['email'] ?? ''),
            'email_verified' => !empty($profile['email_verified']) && (string)$profile['email_verified'] !== 'false',
            'name' => (string)($profile['name'] ?? 'Utilisateur Apple'),
            'photo' => '',
        ];
    }
    return null;
}

function ma_insert(PDO $pdo, string $table, array $values): int {
    $cols = [];
    $params = [];
    foreach ($values as $col => $value) {
        if (ma_column_exists($pdo, $table, $col)) {
            $cols[] = "`$col`";
            $params[] = $value;
        }
    }
    if (!$cols) throw new Exception("no_columns_for_$table");
    $placeholders = implode(',', array_fill(0, count($cols), '?'));
    $sql = "INSERT INTO `$table` (" . implode(',', $cols) . ") VALUES ($placeholders)";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return (int)$pdo->lastInsertId();
}

function ma_update(PDO $pdo, string $table, array $values, string $where, array $whereParams): void {
    $sets = [];
    $params = [];
    foreach ($values as $col => $value) {
        if (ma_column_exists($pdo, $table, $col)) {
            $sets[] = "`$col` = ?";
            $params[] = $value;
        }
    }
    if (!$sets) return;
    $st = $pdo->prepare("UPDATE `$table` SET " . implode(', ', $sets) . " WHERE $where");
    $st->execute(array_merge($params, $whereParams));
}

function ma_private_host(): bool {
    $host = ma_s($_SERVER['HTTP_HOST'] ?? '');
    return preg_match('/^(localhost|127\.0\.0\.1|10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)/i', $host) === 1;
}

function ma_session_payload(array $user, ?array $boutique = null): array {
    $type = strtolower(ma_s($user['type_user'] ?? 'client'));
    if (!in_array($type, ['client', 'fournisseur', 'admin'], true)) $type = 'client';
    $sessionCustomer = [
        'cust_id' => (int)$user['cust_id'],
        'cust_name' => $user['cust_name'] ?? '',
        'cust_email' => $user['cust_email'] ?? '',
        'photo_profil' => $user['photo_profil'] ?? null,
        'photo' => $user['photo_profil'] ?? null,
        'type_user' => $type,
        'display_name' => $user['cust_name'] ?? '',
        'name' => $user['cust_name'] ?? '',
        'email' => $user['cust_email'] ?? '',
    ];
    if ($type === 'fournisseur' && $boutique) {
        $sessionCustomer = array_merge($sessionCustomer, $boutique);
    }
    // Changement de compte sur le même téléphone : le panier du compte précédent ne passe pas au nouveau
    // (un panier de visiteur non connecté, lui, est conservé).
    $previousId = (int)($_SESSION['customer']['cust_id'] ?? 0);
    if ($previousId > 0 && $previousId !== (int)$user['cust_id']) {
        foreach (['cart_p_id','cart_variant_id','cart_size_id','cart_size_name','cart_color_id','cart_color_name','cart_p_qty','cart_p_current_price','cart_p_currency','cart_p_name','cart_p_featured_photo','cart_p_boutiques','cart_live_ids'] as $k) unset($_SESSION[$k]);
    }
    $_SESSION['customer'] = $sessionCustomer;
    return array_merge([
        'id' => (int)$user['cust_id'],
        'name' => (string)($user['cust_name'] ?? ''),
        'email' => (string)($user['cust_email'] ?? ''),
        'phone' => (string)($user['cust_phone'] ?? ''),
        'photo' => $user['photo_profil'] ?? null,
        'type_user' => $type,
        'email_verified' => (int)($user['email_verified'] ?? 0) === 1,
        'phone_verified' => (int)($user['phone_verified'] ?? 0) === 1,
    ], $boutique ?: []);
}

function ma_find_boutique(PDO $pdo, int $ownerId): ?array {
    try {
        $st = $pdo->prepare('SELECT id, nom_boutique, type_boutique, description_boutique, actif FROM tbl_boutiques WHERE id_proprietaire = ? ORDER BY actif DESC, id DESC LIMIT 1');
        $st->execute([$ownerId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) return null;
        $typeIds = [(int)($row['type_boutique'] ?? 0)];
        if (ma_table_exists($pdo, 'nouru_boutique_types')) {
            $typeSt = $pdo->prepare('SELECT type_boutique_id FROM nouru_boutique_types WHERE boutique_id = ? ORDER BY type_boutique_id ASC');
            $typeSt->execute([(int)$row['id']]);
            $linked = array_map('intval', $typeSt->fetchAll(PDO::FETCH_COLUMN) ?: []);
            if ($linked) $typeIds = $linked;
        }
        $typeIds = array_values(array_filter(array_unique($typeIds)));
        return [
            'boutique_id' => (int)$row['id'],
            'nom_boutique' => (string)$row['nom_boutique'],
            'type_boutique_id' => (int)($row['type_boutique'] ?? 0),
            'type_boutique_ids' => $typeIds,
            'description_boutique' => (string)($row['description_boutique'] ?? ''),
            'boutique_actif' => (int)($row['actif'] ?? 0) === 1,
        ];
    } catch (Throwable $e) {
        return null;
    }
}

function ma_parse_shop_type_ids(array $input): array {
    $raw = $input['type_boutique_ids'] ?? $input['types_boutique'] ?? $input['type_boutique'] ?? $input['type_boutique_id'] ?? [];
    if (is_string($raw)) {
        $raw = preg_split('/[\s,;|]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }
    if (!is_array($raw)) $raw = [$raw];
    $ids = [];
    foreach ($raw as $value) {
        if (is_array($value)) $value = $value['id'] ?? $value['type_boutique_id'] ?? null;
        $id = (int)$value;
        if ($id > 0) $ids[$id] = $id;
    }
    return array_values($ids);
}

function ma_validate_shop_type_ids(PDO $pdo, array $ids): void {
    if (!$ids) throw new Exception('Choisissez au moins un type de boutique.');
    if (!ma_table_exists($pdo, 'type_boutique')) return;
    $check = $pdo->prepare('SELECT id FROM type_boutique WHERE id = ? LIMIT 1');
    foreach ($ids as $id) {
        $check->execute([(int)$id]);
        if (!$check->fetchColumn()) throw new Exception('Type de boutique introuvable.');
    }
}

function ma_sync_boutique_type_links(PDO $pdo, int $boutiqueId, array $typeIds): void {
    if ($boutiqueId <= 0 || !$typeIds) return;
    $pdo->prepare('DELETE FROM nouru_boutique_types WHERE boutique_id = ?')->execute([$boutiqueId]);
    $insert = $pdo->prepare('INSERT IGNORE INTO nouru_boutique_types (boutique_id, type_boutique_id) VALUES (?, ?)');
    foreach ($typeIds as $typeId) {
        $insert->execute([$boutiqueId, (int)$typeId]);
    }
}

function ma_create_boutique(PDO $pdo, int $ownerId, array $input): ?array {
    $rawName = ma_s($input['shop_name'] ?? $input['nom_boutique'] ?? '');
    if ($rawName === '') return null;
    $name = $rawName[0] === '@' ? $rawName : '@' . preg_replace('/\s+/', '', $rawName);
    if (!preg_match('/^@[A-Za-z0-9._-]{3,40}$/', $name)) {
        throw new Exception('Le nom boutique doit commencer par @ et contenir uniquement lettres, chiffres, . _ -');
    }
    $check = $pdo->prepare('SELECT id FROM tbl_boutiques WHERE nom_boutique = ? LIMIT 1');
    $check->execute([$name]);
    if ($check->fetchColumn()) throw new Exception('Ce nom de boutique existe déjà.');

    $typeIds = ma_parse_shop_type_ids($input);
    ma_validate_shop_type_ids($pdo, $typeIds);
    $type = (string)$typeIds[0];
    $description = ma_s($input['description'] ?? $input['description_boutique'] ?? 'Boutique créée depuis l’application NOURU.');
    $city = ma_s($input['city'] ?? $input['shop_city'] ?? '');
    $physicalRaw = $input['has_physical_shop'] ?? $input['physical_shop'] ?? $input['boutique_physique'] ?? false;
    $hasPhysicalShop = filter_var($physicalRaw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    if ($hasPhysicalShop === null) {
        $hasPhysicalShop = in_array(strtolower((string)$physicalRaw), ['1', 'oui', 'yes', 'on'], true);
    }
    $address = $hasPhysicalShop ? ma_s($input['address'] ?? $input['shop_address'] ?? '') : '';
    if (!$hasPhysicalShop && stripos($description, 'point physique') === false) {
        $description .= ' Boutique sans point physique déclaré.';
    }
    $phone = ma_s($input['phone'] ?? $input['shop_phone'] ?? '');
    $email = ma_s($input['email'] ?? '');

    $id = ma_insert($pdo, 'tbl_boutiques', [
        'id_proprietaire' => $ownerId,
        'nom_boutique' => $name,
        'type_boutique' => $type,
        'description_boutique' => $description,
        'email' => $email,
        'adress_physique' => $address,
        'ville' => $city,
        'numero_telephone' => $phone,
        // Nouvelle boutique : en attente jusqu'à la vérification (normes + pièce d'identité, voir api_shop_verification.php).
        'actif' => 0,
        'date_creation' => date('Y-m-d H:i:s'),
        'created_at' => date('Y-m-d H:i:s'),
        'kyc_status' => 'pending',
    ]);
    ma_sync_boutique_type_links($pdo, $id, $typeIds);
    return ['boutique_id' => $id, 'nom_boutique' => $name, 'type_boutique_id' => (int)$type, 'type_boutique_ids' => $typeIds];
}

function ma_login_response(PDO $pdo, int $custId, string $method = 'session', ?array $issuedTokens = null, ?string $sessionIdOverride = null): void {
    $st = $pdo->prepare('SELECT cust_id, cust_name, cust_email, cust_phone, photo_profil, type_user, email_verified, phone_verified FROM tbl_customer WHERE cust_id = ? LIMIT 1');
    $st->execute([$custId]);
    $user = $st->fetch(PDO::FETCH_ASSOC);
    if (!$user) ma_json(['success' => false, 'error' => 'Compte introuvable'], 404);
    $boutique = strtolower(ma_s($user['type_user'] ?? '')) === 'fournisseur' ? ma_find_boutique($pdo, (int)$user['cust_id']) : null;
    ma_log_login($pdo, $custId, $method);
    $methods = ma_auth_methods($pdo, $custId);
    $role = strtolower(ma_s($user['type_user'] ?? 'client'));
    $tokens = $issuedTokens ?: ma_issue_token_pair($pdo, $custId, $role, $method, $sessionIdOverride);
    ma_json([
        'success' => true,
        'session_id' => $tokens['sessionId'] ?? ($sessionIdOverride ?: session_id()),
        'jwt' => $tokens['accessToken'] ?? '',
        'accessToken' => $tokens['accessToken'] ?? '',
        'refreshToken' => $tokens['refreshToken'] ?? '',
        'expiresIn' => $tokens['expiresIn'] ?? 900,
        'refreshExpiresIn' => $tokens['refreshExpiresIn'] ?? (86400 * 30),
        'email_verification_required' => (int)($user['email_verified'] ?? 0) !== 1,
        'auth_methods' => $methods,
        'user' => array_merge(ma_session_payload($user, $boutique), ['auth_methods' => $methods]),
    ]);
}

$input = ma_input();
$action = strtolower(ma_s($input['action'] ?? $_GET['action'] ?? ''));
if ($action === '') ma_json(['success' => false, 'error' => 'missing_action'], 400);

try {
    ma_require_schema($pdo);

    if ($action === 'session') {
        $customer = $_SESSION['customer'] ?? null;
        if (!is_array($customer) || empty($customer['cust_id'])) ma_json(['success' => false, 'error' => 'unauthorized'], 401);
        ma_login_response($pdo, (int)$customer['cust_id'], 'session_refresh');
    }

    if ($action === 'shop_types') {
        if (!ma_table_exists($pdo, 'type_boutique')) {
            ma_json(['success' => true, 'types' => []]);
        }
        $st = $pdo->query('SELECT id, type_boutique_nom FROM type_boutique ORDER BY type_boutique_nom ASC');
        $types = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $types[] = [
                'id' => (int)($row['id'] ?? 0),
                'name' => ma_s($row['type_boutique_nom'] ?? ''),
            ];
        }
        ma_json(['success' => true, 'types' => $types]);
    }

    if ($action === 'mail_diagnostics') {
        ma_json([
            'success' => true,
            'smtp' => [
                'host_configured' => ma_env(['NOURU_SMTP_HOST', 'MAIL_HOST', 'SMTP_HOST']) !== '',
                'username_configured' => ma_env(['NOURU_SMTP_USERNAME', 'MAIL_USERNAME', 'SMTP_USERNAME']) !== '',
                'password_configured' => ma_env(['NOURU_SMTP_PASSWORD', 'MAIL_PASSWORD', 'SMTP_PASSWORD']) !== '',
                'from_configured' => ma_env(['NOURU_MAIL_FROM', 'MAIL_FROM', 'MAIL_FROM_ADDRESS']) !== '',
                'port' => ma_env(['NOURU_SMTP_PORT', 'MAIL_PORT', 'SMTP_PORT'], '587'),
                'encryption' => ma_env(['NOURU_SMTP_ENCRYPTION', 'MAIL_ENCRYPTION', 'SMTP_ENCRYPTION'], 'tls'),
            ],
            'php_mail' => [
                'available' => function_exists('mail'),
                'SMTP' => ini_get('SMTP') ?: '',
                'smtp_port' => ini_get('smtp_port') ?: '',
                'sendmail_path' => ini_get('sendmail_path') ?: '',
            ],
        ]);
    }

    if ($action === 'refresh_token') {
        $refreshToken = ma_s($input['refresh_token'] ?? $input['refreshToken'] ?? '');
        if ($refreshToken === '') {
            ma_log_auth_event($pdo, null, 'refresh_token', 'jwt', 'failed', ['reason' => 'missing_refresh_token']);
            ma_json(['success' => false, 'error' => 'Refresh token requis.'], 422);
        }
        if (ma_token_is_blacklisted($pdo, $refreshToken)) {
            ma_log_auth_event($pdo, null, 'refresh_token', 'jwt', 'failed', ['reason' => 'blacklisted']);
            ma_json(['success' => false, 'error' => 'Session revoquee. Reconnectez-vous.'], 401);
        }
        $hash = hash('sha256', $refreshToken);
        $st = $pdo->prepare("SELECT s.session_id, s.cust_id, c.type_user
            FROM tbl_user_sessions s
            JOIN tbl_customer c ON c.cust_id = s.cust_id
            WHERE s.refresh_token_hash = ?
              AND s.is_active = 1
              AND s.revoked_at IS NULL
              AND s.refresh_expires_at > NOW()
            LIMIT 1");
        $st->execute([$hash]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            ma_log_auth_event($pdo, null, 'refresh_token', 'jwt', 'failed', ['reason' => 'invalid_or_expired']);
            ma_json(['success' => false, 'error' => 'Session expiree. Reconnectez-vous.'], 401);
        }
        $role = strtolower(ma_s($row['type_user'] ?? 'client'));
        $tokens = ma_issue_token_pair($pdo, (int)$row['cust_id'], $role, 'refresh_token', (string)$row['session_id']);
        ma_login_response($pdo, (int)$row['cust_id'], 'refresh_token', $tokens, (string)$row['session_id']);
    }

    if ($action === 'logout_device') {
        $refreshToken = ma_s($input['refresh_token'] ?? $input['refreshToken'] ?? '');
        $currentSessionId = ma_s($input['session_id'] ?? ma_header_value('X-Session-Id') ?: session_id());
        $affectedCustId = null;
        if ($refreshToken !== '') {
            $hash = hash('sha256', $refreshToken);
            $lookup = $pdo->prepare('SELECT cust_id FROM tbl_user_sessions WHERE refresh_token_hash = ? LIMIT 1');
            $lookup->execute([$hash]);
            $affectedCustId = (int)($lookup->fetchColumn() ?: 0) ?: null;
            ma_blacklist_token($pdo, $refreshToken, 'refresh', $affectedCustId, $currentSessionId, 'logout_device', 86400 * 30);
            $pdo->prepare('UPDATE tbl_user_sessions SET is_active = 0, revoked_at = NOW(), last_activity = NOW() WHERE refresh_token_hash = ?')
                ->execute([$hash]);
        } elseif ($currentSessionId !== '') {
            $lookup = $pdo->prepare('SELECT cust_id FROM tbl_user_sessions WHERE session_id = ? LIMIT 1');
            $lookup->execute([$currentSessionId]);
            $affectedCustId = (int)($lookup->fetchColumn() ?: 0) ?: null;
            $pdo->prepare('UPDATE tbl_user_sessions SET is_active = 0, revoked_at = NOW(), last_activity = NOW() WHERE session_id = ?')
                ->execute([$currentSessionId]);
        }
        ma_log_auth_event($pdo, $affectedCustId, 'logout_device', 'jwt', 'success');
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) @session_destroy();
        ma_json(['success' => true]);
    }

    if ($action === 'revoke_session') {
        $customer = $_SESSION['customer'] ?? null;
        if (!is_array($customer) || empty($customer['cust_id'])) ma_json(['success' => false, 'error' => 'Session requise'], 401);
        $custId = (int)$customer['cust_id'];
        $targetSessionId = ma_s($input['target_session_id'] ?? $input['session_id'] ?? '');
        if ($targetSessionId === '') ma_json(['success' => false, 'error' => 'Session cible requise'], 422);
        if ($targetSessionId === session_id()) ma_json(['success' => false, 'error' => 'Utilisez deconnexion pour fermer cet appareil.'], 422);
        $st = $pdo->prepare('SELECT session_id FROM tbl_user_sessions WHERE cust_id = ? AND session_id = ? LIMIT 1');
        $st->execute([$custId, $targetSessionId]);
        if (!$st->fetchColumn()) ma_json(['success' => false, 'error' => 'Appareil introuvable'], 404);
        $pdo->prepare('UPDATE tbl_user_sessions SET is_active = 0, revoked_at = NOW(), last_activity = NOW() WHERE cust_id = ? AND session_id = ?')
            ->execute([$custId, $targetSessionId]);
        ma_log_auth_event($pdo, $custId, 'revoke_session', 'jwt', 'success', ['target_session_id' => $targetSessionId]);
        ma_json(['success' => true]);
    }

    if ($action === 'logout_all') {
        $customer = $_SESSION['customer'] ?? null;
        $custId = (int)($customer['cust_id'] ?? 0);
        if ($custId <= 0) ma_json(['success' => false, 'error' => 'Session requise'], 401);
        $pdo->prepare('UPDATE tbl_user_sessions SET is_active = 0, revoked_at = NOW(), last_activity = NOW() WHERE cust_id = ?')
            ->execute([$custId]);
        ma_log_auth_event($pdo, $custId, 'logout_all', 'jwt', 'success');
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) @session_destroy();
        ma_json(['success' => true]);
    }

    if ($action === 'email_login') {
        $identifier = strtolower(ma_s($input['identifier'] ?? $input['email'] ?? $input['phone'] ?? ''));
        ma_rate_limit_or_fail($pdo, 'email_login', 18, 600, $identifier);
        $password = (string)($input['password'] ?? '');
        if ($identifier === '' || $password === '') ma_json(['success' => false, 'error' => 'E-mail/telephone et mot de passe requis.'], 422);
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            $email = $identifier;
            $st = $pdo->prepare('SELECT cust_id, cust_email, cust_password, cust_status, email_verified, account_status FROM tbl_customer WHERE cust_email = ? LIMIT 1');
            $st->execute([$email]);
        } else {
            $email = '';
            $phoneDigits = preg_replace('/\D+/', '', $identifier);
            $st = $pdo->prepare('SELECT cust_id, cust_email, cust_password, cust_status, email_verified, account_status FROM tbl_customer WHERE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(cust_phone, " ", ""), "-", ""), ".", ""), "+", ""), "(", ""), ")", "") = ? LIMIT 1');
            $st->execute([$phoneDigits]);
        }
        $row = $st->fetch(PDO::FETCH_ASSOC);
        $passwordCheck = $row ? ma_verify_customer_password($password, (string)$row['cust_password']) : ['ok' => false, 'needs_rehash' => false];
        if (!$row || empty($passwordCheck['ok'])) {
            ma_log_auth_event($pdo, $row ? (int)$row['cust_id'] : null, 'email_login', $email !== '' ? 'email' : 'phone', 'failed', ['identifier' => $identifier]);
            ma_json(['success' => false, 'error' => 'Identifiants incorrects.'], 401);
        }
        if (ma_customer_needs_email_activation($row)) {
            $targetEmail = strtolower(ma_s($row['cust_email'] ?? $email));
            if (!filter_var($targetEmail, FILTER_VALIDATE_EMAIL)) {
                ma_json(['success' => false, 'error' => 'Votre compte est en attente, mais aucune adresse e-mail valide n est disponible.'], 422);
            }
            $sent = ma_create_and_send_email_verification($pdo, (int)$row['cust_id'], $targetEmail, true);
            ma_log_auth_event($pdo, (int)$row['cust_id'], 'email_login_activation_required', 'email', !empty($sent['email_sent']) ? 'success' : 'failed', ['email' => $targetEmail]);
            ma_json([
                'success' => false,
                'email_verification_required' => true,
                'email_sent' => !empty($sent['email_sent']),
                'mail_error' => !empty($sent['email_sent']) ? '' : ma_s($sent['mail_error'] ?? $sent['error'] ?? ''),
                'pending_email' => $targetEmail,
                'masked_email' => ma_mask_email($targetEmail),
                'expires_in' => (int)($sent['expires_in'] ?? ma_email_verification_ttl_seconds()),
                'retry_after' => (int)($sent['retry_after'] ?? ma_email_verification_resend_delay_seconds()),
                'message' => !empty($sent['email_sent'])
                    ? 'Votre compte n est pas encore active. Un nouveau code de verification vient d etre envoye a votre adresse e-mail.'
                    : 'Votre compte n est pas encore active. Le code n a pas pu etre envoye par e-mail.',
                'error' => !empty($sent['email_sent'])
                    ? 'Votre compte n est pas encore active. Un nouveau code de verification vient d etre envoye a votre adresse e-mail.'
                    : ma_s($sent['mail_error'] ?? $sent['error'] ?? 'Votre compte n est pas encore active.'),
            ]);
        }
        if ((int)($row['cust_status'] ?? 1) !== 1) {
            ma_log_auth_event($pdo, (int)$row['cust_id'], 'email_login', $email !== '' ? 'email' : 'phone', 'failed', ['reason' => 'inactive']);
            ma_json(['success' => false, 'error' => 'Compte inactif ou en attente de validation.'], 403);
        }
        if ((int)($row['email_verified'] ?? 0) !== 1) {
            ma_log_auth_event($pdo, (int)$row['cust_id'], 'email_login', $email !== '' ? 'email' : 'phone', 'failed', ['reason' => 'email_not_verified']);
            ma_json(['success' => false, 'error' => 'Confirmez votre e-mail avec le code a 6 chiffres avant de vous connecter.'], 403);
        }
        if (!empty($passwordCheck['needs_rehash'])) {
            ma_update($pdo, 'tbl_customer', ['cust_password' => password_hash($password, PASSWORD_DEFAULT)], 'cust_id = ?', [(int)$row['cust_id']]);
        }
        if ($email !== '') {
            ma_link_identity($pdo, (int)$row['cust_id'], 'email', ['provider_user_id' => 'email:' . $email, 'email' => $email, 'email_verified' => (int)($row['cust_status'] ?? 1) === 1]);
        }
        ma_login_response($pdo, (int)$row['cust_id'], 'email');
    }

    if ($action === 'register') {
        $name = ma_s($input['name'] ?? $input['full_name'] ?? '');
        $email = strtolower(ma_s($input['email'] ?? ''));
        $password = (string)($input['password'] ?? '');
        $role = strtolower(ma_s($input['role'] ?? 'client')) === 'fournisseur' ? 'fournisseur' : 'client';
        $phone = ma_s($input['phone'] ?? '');
        $country = ma_s($input['country'] ?? '');
        $phoneDigits = preg_replace('/\D+/', '', $phone);
        $shopTypeIds = [];

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            ma_json(['success' => false, 'error' => 'Nom, e-mail valide et mot de passe 8+ caracteres requis.'], 422);
        }
        $st = $pdo->prepare('SELECT cust_id FROM tbl_customer WHERE cust_email = ? LIMIT 1');
        $st->execute([$email]);
        if ($st->fetchColumn()) ma_json(['success' => false, 'error' => 'Un compte existe déjà avec cet e-mail.'], 409);

        if ($phoneDigits === '' || strlen($phoneDigits) < 8) {
            ma_json(['success' => false, 'error' => 'Numero de telephone valide requis.'], 422);
        }
        $phoneCheck = $pdo->prepare('SELECT cust_id FROM tbl_customer WHERE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(cust_phone, " ", ""), "-", ""), ".", ""), "+", ""), "(", ""), ")", "") = ? LIMIT 1');
        $phoneCheck->execute([$phoneDigits]);
        if ($phoneCheck->fetchColumn()) ma_json(['success' => false, 'error' => 'Un compte existe deja avec ce numero de telephone.'], 409);
        if ($role === 'fournisseur') {
            $shopTypeIds = ma_parse_shop_type_ids($input);
            if (!$shopTypeIds) ma_json(['success' => false, 'error' => 'Choisissez au moins un type de boutique.'], 422);
            try {
                ma_validate_shop_type_ids($pdo, $shopTypeIds);
            } catch (Throwable $e) {
                ma_json(['success' => false, 'error' => $e->getMessage()], 422);
            }
        }

        $pdo->beginTransaction();
        $customerId = ma_insert($pdo, 'tbl_customer', [
            'cust_name' => $name,
            'cust_cname' => '',
            'cust_email' => $email,
            'cust_phone' => $phone,
            'cust_country' => $country,
            'cust_address' => ma_s($input['address'] ?? ''),
            'cust_city' => ma_s($input['city'] ?? ''),
            'cust_state' => '',
            'cust_zip' => '',
            'cust_b_name' => '',
            'cust_b_cname' => '',
            'cust_b_phone' => '',
            'cust_b_country' => '',
            'cust_b_address' => '',
            'cust_b_city' => '',
            'cust_b_state' => '',
            'cust_b_zip' => '',
            'cust_s_name' => '',
            'cust_s_cname' => '',
            'cust_s_phone' => '',
            'cust_s_country' => '',
            'cust_s_address' => '',
            'cust_s_city' => '',
            'cust_s_state' => '',
            'cust_s_zip' => '',
            'cust_password' => password_hash($password, PASSWORD_DEFAULT),
            'cust_token' => bin2hex(random_bytes(16)),
            'cust_datetime' => date('Y-m-d H:i:s'),
            'cust_timestamp' => time(),
            'cust_status' => 0,
            'account_status' => 'pending',
            'type_user' => $role,
        ]);
        if ($role === 'fournisseur') {
            $shopInput = $input;
            $shopInput['email'] = $email;
            $shopInput['phone'] = $phone;
            ma_create_boutique($pdo, $customerId, $shopInput);
        }
        ma_link_identity($pdo, $customerId, 'email', ['provider_user_id' => 'email:' . $email, 'email' => $email, 'email_verified' => false]);
        if ($phone !== '') ma_link_identity($pdo, $customerId, 'phone', ['provider_user_id' => 'phone:' . preg_replace('/\D+/', '', $phone), 'phone' => $phone, 'phone_verified' => false]);
        $preparedActivation = ma_prepare_email_verification_code($pdo, $customerId, $email, false);
        $pdo->commit();
        $sentActivation = ma_send_prepared_email_verification($preparedActivation);
        $emailSent = !empty($sentActivation['email_sent']);
        ma_json([
            'success' => true,
            'email_verification_required' => true,
            'email_sent' => $emailSent,
            'mail_error' => $emailSent ? '' : ma_s($sentActivation['mail_error'] ?? $sentActivation['error'] ?? ma_last_mail_error()),
            'pending_email' => $email,
            'masked_email' => ma_mask_email($email),
            'expires_in' => ma_email_verification_ttl_seconds(),
            'retry_after' => ma_email_verification_resend_delay_seconds(),
            'message' => $emailSent ? 'Code envoye avec succes.' : 'Compte cree, mais l envoi du code par e-mail a echoue. Verifiez la configuration mail du serveur.',
        ]);
    }

    if ($action === 'create_boutique') {
        $customer = $_SESSION['customer'] ?? null;
        if (!is_array($customer)) ma_json(['success' => false, 'error' => 'Session requise'], 401);
        $ownerId = (int)($customer['cust_id'] ?? 0);
        if ($ownerId <= 0) ma_json(['success' => false, 'error' => 'Session invalide'], 401);
        $pdo->beginTransaction();
        ma_update($pdo, 'tbl_customer', ['type_user' => 'fournisseur'], 'cust_id = ?', [$ownerId]);
        $boutique = ma_create_boutique($pdo, $ownerId, $input);
        $pdo->commit();
        ma_login_response($pdo, $ownerId, 'create_boutique');
    }

    if ($action === 'request_reset') {
        $email = strtolower(ma_s($input['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) ma_json(['success' => false, 'error' => 'Adresse e-mail invalide.'], 422);
        $st = $pdo->prepare('SELECT cust_id FROM tbl_customer WHERE cust_email = ? LIMIT 1');
        $st->execute([$email]);
        $custId = (int)($st->fetchColumn() ?: 0);
        $token = bin2hex(random_bytes(24));
        if ($custId > 0) {
            $hash = hash('sha256', $token);
            $pdo->prepare('INSERT INTO nouru_password_resets (cust_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))')
                ->execute([$custId, $hash]);
        }
        $payload = ['success' => true, 'message' => 'Si le compte existe, un lien de réinitialisation a été préparé.'];
        ma_json($payload);
    }

    if ($action === 'request_email_verification') {
        $customer = $_SESSION['customer'] ?? null;
        $emailInput = strtolower(ma_s($input['email'] ?? ''));
        $custId = is_array($customer) && !empty($customer['cust_id']) ? (int)$customer['cust_id'] : 0;
        if ($custId <= 0) {
            if (!filter_var($emailInput, FILTER_VALIDATE_EMAIL)) ma_json(['success' => false, 'error' => 'Adresse e-mail requise pour renvoyer le code.'], 422);
            $lookup = $pdo->prepare('SELECT cust_id FROM tbl_customer WHERE cust_email = ? LIMIT 1');
            $lookup->execute([$emailInput]);
            $custId = (int)($lookup->fetchColumn() ?: 0);
            if ($custId <= 0) ma_json(['success' => false, 'error' => 'Compte introuvable.'], 404);
        }
        $st = $pdo->prepare('SELECT cust_email, email_verified, cust_status, account_status FROM tbl_customer WHERE cust_id = ? LIMIT 1');
        $st->execute([$custId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row || !filter_var((string)$row['cust_email'], FILTER_VALIDATE_EMAIL)) ma_json(['success' => false, 'error' => 'Adresse e-mail introuvable.'], 422);
        if (!ma_customer_needs_email_activation($row) && (int)($row['cust_status'] ?? 0) === 1) {
            ma_json(['success' => true, 'message' => 'E-mail deja verifie.', 'email_sent' => false]);
        }
        $emailTarget = strtolower((string)$row['cust_email']);
        $sent = ma_create_and_send_email_verification($pdo, $custId, $emailTarget, true);
        if (empty($sent['ok']) || empty($sent['email_sent'])) ma_json([
            'success' => false,
            'error' => ma_s($sent['error'] ?? 'L envoi du code par e-mail a echoue.'),
            'mail_error' => ma_s($sent['mail_error'] ?? ''),
            'retry_after' => (int)($sent['retry_after'] ?? ma_email_verification_resend_delay_seconds()),
        ]);
        $payload = [
            'success' => true,
            'message' => 'Un nouveau code de verification a ete envoye a votre adresse e-mail.',
            'expires_in' => ma_email_verification_ttl_seconds(),
            'retry_after' => ma_email_verification_resend_delay_seconds(),
            'email_sent' => true,
            'masked_email' => ma_mask_email($emailTarget),
        ];
        ma_json($payload);
    }

    if ($action === 'confirm_email_verification') {
        $customer = $_SESSION['customer'] ?? null;
        $custId = is_array($customer) && !empty($customer['cust_id']) ? (int)$customer['cust_id'] : 0;
        $emailInput = strtolower(ma_s($input['email'] ?? ''));
        if ($custId <= 0) {
            if (!filter_var($emailInput, FILTER_VALIDATE_EMAIL)) ma_json(['success' => false, 'error' => 'E-mail requis pour activer le compte.'], 422);
            $lookup = $pdo->prepare('SELECT cust_id FROM tbl_customer WHERE cust_email = ? LIMIT 1');
            $lookup->execute([$emailInput]);
            $custId = (int)($lookup->fetchColumn() ?: 0);
            if ($custId <= 0) ma_json(['success' => false, 'error' => 'Compte introuvable.'], 404);
        }
        $token = preg_replace('/\D+/', '', ma_s($input['token'] ?? $input['code'] ?? ''));
        if (strlen($token) !== 6) ma_json(['success' => false, 'error' => 'Code de verification e-mail requis.'], 422);

        $st = $pdo->prepare("SELECT
                cust_id, cust_email, cust_status, email_verified, account_status,
                verification_code, verification_code_expires_at, verification_attempts,
                TIMESTAMPDIFF(SECOND, NOW(), verification_code_expires_at) AS verification_expires_in
            FROM tbl_customer WHERE cust_id = ? LIMIT 1");
        $st->execute([$custId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) ma_json(['success' => false, 'error' => 'Compte introuvable.'], 404);
        $rowEmail = strtolower(ma_s($row['cust_email'] ?? ''));
        if (filter_var($emailInput, FILTER_VALIDATE_EMAIL) && $rowEmail !== $emailInput) {
            ma_json(['success' => false, 'error' => 'Ce code ne correspond pas a ce compte. Demandez un nouveau code.'], 422);
        }
        if (!ma_customer_needs_email_activation($row) && (int)($row['cust_status'] ?? 0) === 1) {
            ma_login_response($pdo, $custId, 'email_verify');
        }
        $storedHash = ma_s($row['verification_code'] ?? '');
        if ($storedHash === '') {
            ma_json(['success' => false, 'error' => 'Votre code de verification a expire. Cliquez sur Renvoyer un nouveau code.', 'code_status' => 'expired'], 422);
        }
        if ((int)($row['verification_attempts'] ?? 0) >= 5) {
            ma_json(['success' => false, 'error' => 'Nombre maximal de tentatives atteint. Veuillez reessayer dans quelques minutes.', 'code_status' => 'locked'], 429);
        }
        if (!ma_email_verification_matches($storedHash, $token)) {
            $pdo->prepare('UPDATE tbl_customer SET verification_attempts = verification_attempts + 1 WHERE cust_id = ?')->execute([$custId]);
            $pdo->prepare('UPDATE nouru_email_verifications SET attempts = attempts + 1 WHERE cust_id = ? AND email = ? AND used_at IS NULL ORDER BY id DESC LIMIT 1')
                ->execute([$custId, $rowEmail]);
            ma_log_auth_event($pdo, $custId, 'confirm_email_verification', 'email', 'failed', ['reason' => 'invalid_code', 'email' => $rowEmail]);
            ma_json(['success' => false, 'error' => 'Le code saisi est incorrect. Veuillez verifier le code recu par e-mail.', 'code_status' => 'incorrect'], 422);
        }
        if ((int)($row['verification_expires_in'] ?? 0) <= 0) {
            ma_json(['success' => false, 'error' => 'Votre code de verification a expire. Cliquez sur Renvoyer un nouveau code.', 'code_status' => 'expired'], 422);
        }

        $pdo->beginTransaction();
        ma_update($pdo, 'tbl_customer', [
            'email_verified' => 1,
            'cust_status' => 1,
            'account_status' => 'active',
            'verification_code' => null,
            'verification_code_created_at' => null,
            'verification_code_expires_at' => null,
            'verification_attempts' => 0,
            'verification_resend_count' => 0,
            'verification_resend_window_start' => null,
        ], 'cust_id = ?', [$custId]);
        $pdo->prepare('UPDATE nouru_auth_identities SET verified_email = 1 WHERE cust_id = ? AND (provider = ? OR email = ?)')
            ->execute([$custId, 'email', $rowEmail]);
        $pdo->prepare('UPDATE nouru_email_verifications SET used_at = NOW() WHERE cust_id = ? AND email = ? AND used_at IS NULL')
            ->execute([$custId, $rowEmail]);
        $pdo->commit();
        ma_log_auth_event($pdo, $custId, 'confirm_email_verification', 'email', 'success', ['email' => $rowEmail]);
        ma_login_response($pdo, $custId, 'email_verify');
    }

    if ($action === 'request_sensitive_otp') {
        $customer = $_SESSION['customer'] ?? null;
        if (!is_array($customer) || empty($customer['cust_id'])) ma_json(['success' => false, 'error' => 'Session requise'], 401);
        $custId = (int)$customer['cust_id'];
        $purpose = preg_replace('/[^a-z0-9_-]/i', '', ma_s($input['purpose'] ?? 'sensitive_action')) ?: 'sensitive_action';
        ma_rate_limit_or_fail($pdo, 'request_sensitive_otp', 8, 600, (string)$custId . ':' . $purpose);
        $st = $pdo->prepare('SELECT cust_email, cust_phone, email_verified, phone_verified FROM tbl_customer WHERE cust_id = ? LIMIT 1');
        $st->execute([$custId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) ma_json(['success' => false, 'error' => 'Compte introuvable'], 404);
        $email = strtolower(ma_s($row['cust_email'] ?? ''));
        $phone = ma_s($row['cust_phone'] ?? '');
        $channel = '';
        $target = '';
        if ((int)($row['email_verified'] ?? 0) === 1 && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $channel = 'email';
            $target = $email;
        } elseif ((int)($row['phone_verified'] ?? 0) === 1 && $phone !== '') {
            $channel = 'phone';
            $target = $phone;
        } else {
            ma_json(['success' => false, 'error' => 'Aucun e-mail ou telephone verifie disponible.'], 422);
        }
        $recent = $pdo->prepare('SELECT id FROM nouru_sensitive_otps WHERE cust_id = ? AND purpose = ? AND used_at IS NULL AND created_at > DATE_SUB(NOW(), INTERVAL 60 SECOND) ORDER BY id DESC LIMIT 1');
        $recent->execute([$custId, $purpose]);
        if ($recent->fetchColumn()) ma_json(['success' => false, 'error' => 'Un code vient deja d etre envoye. Patientez avant de recommencer.', 'retry_after' => 60], 429);

        $otp = (string)random_int(100000, 999999);
        $pdo->prepare('INSERT INTO nouru_sensitive_otps (cust_id, channel, target, purpose, code_hash, expires_at) VALUES (?,?,?,?,?,DATE_ADD(NOW(), INTERVAL 10 MINUTE))')
            ->execute([$custId, $channel, $target, $purpose, password_hash($otp, PASSWORD_DEFAULT)]);
        if ($channel === 'email') ma_send_email_verification($target, $otp);
        else ma_send_sms_otp($target, $otp);
        ma_log_auth_event($pdo, $custId, 'request_sensitive_otp', $channel, 'success', ['purpose' => $purpose]);
        ma_json(['success' => true, 'message' => 'Code de confirmation envoye.', 'expires_in' => 600, 'channel' => $channel]);
    }

    if ($action === 'verify_sensitive_otp') {
        $customer = $_SESSION['customer'] ?? null;
        if (!is_array($customer) || empty($customer['cust_id'])) ma_json(['success' => false, 'error' => 'Session requise'], 401);
        $custId = (int)$customer['cust_id'];
        $purpose = preg_replace('/[^a-z0-9_-]/i', '', ma_s($input['purpose'] ?? 'sensitive_action')) ?: 'sensitive_action';
        $code = preg_replace('/\D+/', '', ma_s($input['code'] ?? ''));
        if (strlen($code) !== 6) ma_json(['success' => false, 'error' => 'Code de confirmation requis.'], 422);
        $st = $pdo->prepare('SELECT * FROM nouru_sensitive_otps WHERE cust_id = ? AND purpose = ? AND used_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1');
        $st->execute([$custId, $purpose]);
        $otpRow = $st->fetch(PDO::FETCH_ASSOC);
        if (!$otpRow) ma_json(['success' => false, 'error' => 'Code expire ou introuvable.'], 422);
        if ((int)($otpRow['attempts'] ?? 0) >= 5) ma_json(['success' => false, 'error' => 'Trop de tentatives. Demandez un nouveau code.'], 429);
        if (!password_verify($code, (string)$otpRow['code_hash'])) {
            $pdo->prepare('UPDATE nouru_sensitive_otps SET attempts = attempts + 1 WHERE id = ?')->execute([(int)$otpRow['id']]);
            ma_log_auth_event($pdo, $custId, 'verify_sensitive_otp', (string)$otpRow['channel'], 'failed', ['purpose' => $purpose]);
            ma_json(['success' => false, 'error' => 'Code incorrect.'], 422);
        }
        $pdo->prepare('UPDATE nouru_sensitive_otps SET used_at = NOW() WHERE id = ?')->execute([(int)$otpRow['id']]);
        ma_log_auth_event($pdo, $custId, 'verify_sensitive_otp', (string)$otpRow['channel'], 'success', ['purpose' => $purpose]);
        ma_json(['success' => true, 'message' => 'Verification confirmee.']);
    }

    if ($action === 'confirm_reset') {
        $token = ma_s($input['token'] ?? '');
        $password = (string)($input['password'] ?? '');
        if ($token === '' || strlen($password) < 8) ma_json(['success' => false, 'error' => 'Token et mot de passe 8+ caracteres requis.'], 422);
        if (!ma_table_exists($pdo, 'nouru_password_resets')) ma_json(['success' => false, 'error' => 'Token invalide ou expiré.'], 422);
        $hash = hash('sha256', $token);
        $st = $pdo->prepare('SELECT id, cust_id FROM nouru_password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1');
        $st->execute([$hash]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) ma_json(['success' => false, 'error' => 'Token invalide ou expiré.'], 422);
        $pdo->beginTransaction();
        ma_update($pdo, 'tbl_customer', ['cust_password' => password_hash($password, PASSWORD_DEFAULT)], 'cust_id = ?', [(int)$row['cust_id']]);
        $pdo->prepare('UPDATE nouru_password_resets SET used_at = NOW() WHERE id = ?')->execute([(int)$row['id']]);
        $pdo->commit();
        ma_login_response($pdo, (int)$row['cust_id'], 'password_reset');
    }

    if ($action === 'request_email_otp') {
        $email = strtolower(ma_s($input['email'] ?? ''));
        ma_rate_limit_or_fail($pdo, 'request_email_otp', 10, 600, $email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) ma_json(['success' => false, 'error' => 'Adresse e-mail invalide.'], 422);
        $st = $pdo->prepare('SELECT cust_id, cust_status, email_verified FROM tbl_customer WHERE cust_email = ? LIMIT 1');
        $st->execute([$email]);
        $customerRow = $st->fetch(PDO::FETCH_ASSOC);
        $custId = (int)($customerRow['cust_id'] ?? 0);
        if ($custId <= 0) ma_json(['success' => false, 'error' => 'Aucun compte n existe avec cette adresse e-mail. Creez d abord votre compte.'], 404);

        $recent = $pdo->prepare('SELECT created_at FROM nouru_email_otps WHERE email = ? AND used_at IS NULL AND created_at > DATE_SUB(NOW(), INTERVAL 60 SECOND) ORDER BY id DESC LIMIT 1');
        $recent->execute([$email]);
        if ($recent->fetchColumn()) {
            ma_json(['success' => false, 'error' => 'Un code vient deja d etre envoye. Patientez avant de recommencer.', 'retry_after' => 60], 429);
        }
        $otp = (string)random_int(100000, 999999);
        $pdo->prepare('INSERT INTO nouru_email_otps (email, cust_id, code_hash, expires_at) VALUES (?,?,?,DATE_ADD(NOW(), INTERVAL 10 MINUTE))')
            ->execute([$email, $custId, password_hash($otp, PASSWORD_DEFAULT)]);
        $otpId = (int)$pdo->lastInsertId();
        $emailSent = ma_send_email_verification($email, $otp);
        if (!$emailSent) {
            if ($otpId > 0) $pdo->prepare('UPDATE nouru_email_otps SET used_at = NOW() WHERE id = ?')->execute([$otpId]);
            ma_json([
                'success' => false,
                'error' => 'L envoi du code par e-mail a echoue.',
                'mail_error' => ma_last_mail_error(),
            ], 503);
        }
        $purpose = ((int)($customerRow['email_verified'] ?? 0) !== 1 || (int)($customerRow['cust_status'] ?? 0) !== 1) ? 'activation' : 'login';
        ma_log_auth_event($pdo, $custId, 'request_email_otp', 'email_otp', 'success', ['email' => $email, 'purpose' => $purpose]);
        $payload = [
            'success' => true,
            'message' => $purpose === 'activation' ? 'Code d activation envoye par e-mail.' : 'Code OTP envoye par e-mail.',
            'expires_in' => 600,
            'otp_purpose' => $purpose,
            'activation_required' => $purpose === 'activation',
            'email_sent' => true,
        ];
        ma_json($payload);
    }

    if ($action === 'verify_email_otp') {
        $email = strtolower(ma_s($input['email'] ?? ''));
        $code = preg_replace('/\D+/', '', ma_s($input['code'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($code) !== 6) ma_json(['success' => false, 'error' => 'E-mail et code OTP requis.'], 422);
        $st = $pdo->prepare("SELECT * FROM nouru_email_otps WHERE email = ? AND used_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1");
        $st->execute([$email]);
        $otpRow = $st->fetch(PDO::FETCH_ASSOC);
        if (!$otpRow) {
            ma_log_auth_event($pdo, null, 'verify_email_otp', 'email_otp', 'failed', ['reason' => 'missing_or_expired', 'email' => $email]);
            ma_json(['success' => false, 'error' => 'Code expire ou introuvable. Demandez un nouveau code.', 'code_status' => 'expired'], 422);
        }
        $attempts = (int)($otpRow['attempts'] ?? 0);
        if ($attempts >= 5) ma_json(['success' => false, 'error' => 'Trop de tentatives. Demandez un nouveau code.'], 429);
        if (!password_verify($code, (string)$otpRow['code_hash'])) {
            $pdo->prepare('UPDATE nouru_email_otps SET attempts = attempts + 1 WHERE id = ?')->execute([(int)$otpRow['id']]);
            ma_log_auth_event($pdo, (int)($otpRow['cust_id'] ?? 0) ?: null, 'verify_email_otp', 'email_otp', 'failed', ['reason' => 'invalid_code', 'email' => $email]);
            ma_json(['success' => false, 'error' => 'Code OTP incorrect.'], 422);
        }
        $custId = (int)($otpRow['cust_id'] ?? 0);
        if ($custId <= 0) {
            $lookup = $pdo->prepare('SELECT cust_id FROM tbl_customer WHERE cust_email = ? LIMIT 1');
            $lookup->execute([$email]);
            $custId = (int)($lookup->fetchColumn() ?: 0);
        }
        if ($custId <= 0) {
            ma_json(['success' => false, 'error' => 'Compte introuvable. Creez d abord votre compte.'], 404);
        }
        $customerCheck = $pdo->prepare('SELECT cust_id FROM tbl_customer WHERE cust_id = ? AND cust_email = ? LIMIT 1');
        $customerCheck->execute([$custId, $email]);
        if (!$customerCheck->fetchColumn()) ma_json(['success' => false, 'error' => 'Ce code ne correspond pas a ce compte. Demandez un nouveau code.'], 422);
        $pdo->prepare('UPDATE nouru_email_otps SET used_at = NOW() WHERE id = ?')->execute([(int)$otpRow['id']]);
        ma_update($pdo, 'tbl_customer', [
            'email_verified' => 1,
            'cust_status' => 1,
            'account_status' => 'active',
            'verification_code' => null,
            'verification_code_created_at' => null,
            'verification_code_expires_at' => null,
            'verification_attempts' => 0,
            'verification_resend_count' => 0,
            'verification_resend_window_start' => null,
        ], 'cust_id = ?', [$custId]);
        $pdo->prepare('UPDATE nouru_email_verifications SET used_at = NOW() WHERE cust_id = ? AND email = ? AND used_at IS NULL')
            ->execute([$custId, $email]);
        ma_link_identity($pdo, $custId, 'email_otp', ['provider_user_id' => 'email_otp:' . $email, 'email' => $email, 'email_verified' => true]);
        ma_link_identity($pdo, $custId, 'email', ['provider_user_id' => 'email:' . $email, 'email' => $email, 'email_verified' => true]);
        ma_login_response($pdo, $custId, 'email_otp');
    }

    if ($action === 'request_phone_otp') {
        $phone = preg_replace('/[^\d+]/', '', ma_s($input['phone'] ?? ''));
        ma_rate_limit_or_fail($pdo, 'request_phone_otp', 10, 600, $phone);
        if ($phone === '' || strlen(preg_replace('/\D+/', '', $phone)) < 8) ma_json(['success' => false, 'error' => 'Numero de telephone invalide.'], 422);
        $sessionCustId = (int)($_SESSION['customer']['cust_id'] ?? $_SESSION['customer']['id'] ?? 0);
        $recent = $pdo->prepare('SELECT created_at FROM nouru_phone_otps WHERE phone = ? AND used_at IS NULL AND created_at > DATE_SUB(NOW(), INTERVAL 60 SECOND) ORDER BY id DESC LIMIT 1');
        $recent->execute([$phone]);
        if ($recent->fetchColumn()) {
            ma_json(['success' => false, 'error' => 'Un code vient deja d etre envoye. Patientez avant de recommencer.', 'retry_after' => 60], 429);
        }
        $otp = (string)random_int(100000, 999999);
        $custId = null;
        $st = $pdo->prepare('SELECT cust_id FROM tbl_customer WHERE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(cust_phone, " ", ""), "-", ""), ".", ""), "+", ""), "(", ""), ")", "") = ? LIMIT 1');
        $st->execute([preg_replace('/\D+/', '', $phone)]);
        $found = (int)($st->fetchColumn() ?: 0);
        if ($sessionCustId > 0 && $found > 0 && $found !== $sessionCustId) {
            ma_json(['success' => false, 'error' => 'Ce numero est deja lie a un autre compte NOURU.'], 409);
        }
        if ($sessionCustId > 0) {
            $custId = $sessionCustId;
        } elseif ($found > 0) {
            $custId = $found;
        }
        $pdo->prepare('INSERT INTO nouru_phone_otps (phone, cust_id, code_hash, expires_at) VALUES (?,?,?,DATE_ADD(NOW(), INTERVAL 10 MINUTE))')
            ->execute([$phone, $custId, password_hash($otp, PASSWORD_DEFAULT)]);
        ma_send_sms_otp($phone, $otp);
        ma_log_auth_event($pdo, $custId ? (int)$custId : null, 'request_phone_otp', 'phone_otp', 'success', ['phone' => $phone]);
        $payload = ['success' => true, 'message' => 'Code OTP envoye si le numero est joignable.', 'expires_in' => 600];
        ma_json($payload);
    }

    if ($action === 'verify_phone_otp') {
        $phone = preg_replace('/[^\d+]/', '', ma_s($input['phone'] ?? ''));
        $code = preg_replace('/\D+/', '', ma_s($input['code'] ?? ''));
        $sessionCustId = (int)($_SESSION['customer']['cust_id'] ?? $_SESSION['customer']['id'] ?? 0);
        if ($phone === '' || strlen($code) !== 6) ma_json(['success' => false, 'error' => 'Numero et code OTP requis.'], 422);
        $st = $pdo->prepare("SELECT * FROM nouru_phone_otps WHERE phone = ? AND used_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1");
        $st->execute([$phone]);
        $otpRow = $st->fetch(PDO::FETCH_ASSOC);
        if (!$otpRow) {
            ma_log_auth_event($pdo, null, 'verify_phone_otp', 'phone_otp', 'failed', ['reason' => 'missing_or_expired', 'phone' => $phone]);
            ma_json(['success' => false, 'error' => 'Code expire ou introuvable.'], 422);
        }
        $attempts = (int)($otpRow['attempts'] ?? 0);
        if ($attempts >= 5) ma_json(['success' => false, 'error' => 'Trop de tentatives. Demandez un nouveau code.'], 429);
        if (!password_verify($code, (string)$otpRow['code_hash'])) {
            $pdo->prepare('UPDATE nouru_phone_otps SET attempts = attempts + 1 WHERE id = ?')->execute([(int)$otpRow['id']]);
            ma_log_auth_event($pdo, (int)($otpRow['cust_id'] ?? 0) ?: null, 'verify_phone_otp', 'phone_otp', 'failed', ['reason' => 'invalid_code', 'phone' => $phone]);
            ma_json(['success' => false, 'error' => 'Code OTP incorrect.'], 422);
        }
        $otpCustId = (int)($otpRow['cust_id'] ?? 0);
        if ($sessionCustId > 0 && $otpCustId > 0 && $otpCustId !== $sessionCustId) {
            ma_json(['success' => false, 'error' => 'Ce code OTP ne correspond pas a votre session.'], 403);
        }
        $custId = $sessionCustId > 0 ? $sessionCustId : $otpCustId;
        if ($sessionCustId > 0) {
            $lookup = $pdo->prepare('SELECT cust_id FROM tbl_customer WHERE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(cust_phone, " ", ""), "-", ""), ".", ""), "+", ""), "(", ""), ")", "") = ? AND cust_id <> ? LIMIT 1');
            $lookup->execute([preg_replace('/\D+/', '', $phone), $sessionCustId]);
            if ($lookup->fetchColumn()) ma_json(['success' => false, 'error' => 'Ce numero est deja lie a un autre compte NOURU.'], 409);
        }
        if ($custId <= 0) {
            $lookup = $pdo->prepare('SELECT cust_id FROM tbl_customer WHERE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(cust_phone, " ", ""), "-", ""), ".", ""), "+", ""), "(", ""), ")", "") = ? LIMIT 1');
            $lookup->execute([preg_replace('/\D+/', '', $phone)]);
            $custId = (int)($lookup->fetchColumn() ?: 0);
        }
        if ($custId <= 0) {
            $name = ma_s($input['name'] ?? 'Client Nouru');
            $email = strtolower(ma_s($input['email'] ?? ''));
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $email = '';
            $custId = ma_insert($pdo, 'tbl_customer', [
                'cust_name' => $name ?: 'Client Nouru',
                'cust_email' => $email ?: ('phone_' . preg_replace('/\D+/', '', $phone) . '@nouru.local'),
                'cust_phone' => $phone,
                'cust_password' => password_hash(bin2hex(random_bytes(18)), PASSWORD_DEFAULT),
                'cust_token' => bin2hex(random_bytes(16)),
                'cust_datetime' => date('Y-m-d H:i:s'),
                'cust_timestamp' => time(),
                'cust_status' => 1,
                'type_user' => 'client',
                'phone_verified' => 1,
            ]);
        }
        $pdo->prepare('UPDATE nouru_phone_otps SET used_at = NOW() WHERE id = ?')->execute([(int)$otpRow['id']]);
        ma_update($pdo, 'tbl_customer', ['cust_phone' => $phone, 'phone_verified' => 1], 'cust_id = ?', [$custId]);
        ma_link_identity($pdo, $custId, 'phone', ['provider_user_id' => 'phone:' . preg_replace('/\D+/', '', $phone), 'phone' => $phone, 'phone_verified' => true]);
        ma_login_response($pdo, $custId, 'phone_otp');
    }

    if ($action === 'social_login') {
        $provider = strtolower(ma_s($input['provider'] ?? ''));
        $token = ma_s($input['provider_token'] ?? $input['access_token'] ?? '');
        if (!in_array($provider, ['google', 'facebook', 'apple'], true)) ma_json(['success' => false, 'error' => 'provider_invalid'], 422);

        $verifiedProfile = ma_verify_social_profile($provider, $token);
        if ($token !== '' && !$verifiedProfile) ma_json(['success' => false, 'error' => 'Impossible de verifier le compte ' . ucfirst($provider) . '.'], 401);

        $providerUserId = ma_s($verifiedProfile['provider_user_id'] ?? $input['provider_user_id'] ?? '');
        $email = strtolower(ma_s($verifiedProfile['email'] ?? $input['email'] ?? ''));
        $name = ma_s($verifiedProfile['name'] ?? $input['name'] ?? ucfirst($provider) . ' User');
        $firstName = ma_s($verifiedProfile['first_name'] ?? $input['first_name'] ?? '');
        $lastName = ma_s($verifiedProfile['last_name'] ?? $input['last_name'] ?? '');
        $photo = ma_s($verifiedProfile['photo'] ?? $input['photo'] ?? '');
        $phone = ma_s($input['phone'] ?? '');
        $emailVerified = !empty($verifiedProfile['email_verified']) || (ma_private_host() && !empty($input['email_verified']));

        if ($token === '' && !ma_private_host()) ma_json(['success' => false, 'error' => 'Token OAuth requis.'], 422);
        if ($provider === 'apple' && !$verifiedProfile && !ma_private_host()) ma_json(['success' => false, 'error' => 'Token Apple requis.'], 422);
        if ($providerUserId === '') $providerUserId = $email !== '' ? $email : bin2hex(random_bytes(8));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) ma_json(['success' => false, 'error' => 'Adresse e-mail sociale invalide.'], 422);

        $custId = 0;
        $identity = $pdo->prepare('SELECT cust_id FROM nouru_auth_identities WHERE provider = ? AND provider_user_id = ? LIMIT 1');
        $identity->execute([$provider, $providerUserId]);
        $custId = (int)($identity->fetchColumn() ?: 0);
        if ($custId <= 0 && $email !== '') {
            $st = $pdo->prepare('SELECT cust_id FROM tbl_customer WHERE cust_email = ? LIMIT 1');
            $st->execute([$email]);
            $custId = (int)($st->fetchColumn() ?: 0);
        }
        if ($custId <= 0 && $phone !== '') {
            $st = $pdo->prepare('SELECT cust_id FROM tbl_customer WHERE cust_phone = ? LIMIT 1');
            $st->execute([$phone]);
            $custId = (int)($st->fetchColumn() ?: 0);
        }
        if ($custId <= 0) {
            $custId = ma_insert($pdo, 'tbl_customer', [
                'cust_name' => $name,
                'cust_email' => $email ?: ($provider . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $providerUserId) . '@nouru.local'),
                'cust_phone' => $phone,
                'photo_profil' => $photo,
                'avatar' => $photo,
                'cust_password' => password_hash(bin2hex(random_bytes(18)), PASSWORD_DEFAULT),
                'cust_token' => bin2hex(random_bytes(16)),
                'cust_datetime' => date('Y-m-d H:i:s'),
                'cust_timestamp' => time(),
                'cust_status' => 1,
                'type_user' => 'client',
                'email_verified' => $emailVerified ? 1 : 0,
                'google_id' => $provider === 'google' ? $providerUserId : null,
                'facebook_id' => $provider === 'facebook' ? $providerUserId : null,
                'apple_id' => $provider === 'apple' ? $providerUserId : null,
                'auth_provider' => $provider,
                'last_login' => date('Y-m-d H:i:s'),
            ]);
        } else {
            $customerUpdates = [
                'cust_name' => $name,
                'photo_profil' => $photo,
                'avatar' => $photo,
                'auth_provider' => $provider,
                'last_login' => date('Y-m-d H:i:s'),
            ];
            if ($emailVerified) $customerUpdates['email_verified'] = 1;
            if ($provider === 'google') $customerUpdates['google_id'] = $providerUserId;
            if ($provider === 'facebook') $customerUpdates['facebook_id'] = $providerUserId;
            if ($provider === 'apple') $customerUpdates['apple_id'] = $providerUserId;
            ma_update($pdo, 'tbl_customer', $customerUpdates, 'cust_id = ?', [$custId]);
        }
        ma_link_identity($pdo, $custId, $provider, [
            'provider_user_id' => $providerUserId,
            'email' => $email,
            'phone' => $phone,
            'photo' => $photo,
            'name' => $name,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email_verified' => $emailVerified,
        ]);
        ma_login_response($pdo, $custId, $provider);
    }

    ma_json(['success' => false, 'error' => 'unknown_action'], 400);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('api_mobile_auth error: ' . $e->getMessage());
    ma_json(['success' => false, 'error' => ma_private_host() ? $e->getMessage() : 'Erreur serveur. Reessayez plus tard.'], 500);
}
