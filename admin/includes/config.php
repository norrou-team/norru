<?php
// ============================================================================
// Nouru Admin Panel — Configuration
// ============================================================================
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_name('nouru_admin_sid');
    session_start();
}

date_default_timezone_set('Africa/Kinshasa');
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Connexion directe à la base Nouru. L'ancien fichier style/admin/inc/config.php
// définit des constantes d'URL relatives qui cassent les pages imbriquées du panel.
$dbhost = getenv('NOURU_DB_HOST') ?: 'localhost';
$dbname = getenv('NOURU_DB_NAME') ?: 'kimrah';
$dbuser = getenv('NOURU_DB_USER') ?: 'root';
$dbpass = getenv('NOURU_DB_PASS') ?: '';
try {
    $pdo = new PDO("mysql:host=$dbhost;dbname=$dbname;charset=utf8mb4", $dbuser, $dbpass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
    ]);
} catch (PDOException $e) {
    http_response_code(503);
    die('<h2 style="font-family:system-ui">Connexion MySQL indisponible</h2><p>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>');
}

defined('ADMIN_ROOT')   || define('ADMIN_ROOT', dirname(__DIR__));
$scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
$adminUrl = '/admin';
if (preg_match('~^(.*?/admin)(?:/|$)~i', $scriptName, $match)) {
    $adminUrl = $match[1];
}
defined('ADMIN_URL')    || define('ADMIN_URL', rtrim($adminUrl, '/'));
defined('APP_NAME')     || define('APP_NAME', 'Nouru Admin');
defined('APP_VERSION')  || define('APP_VERSION', '1.0.0');

// Auto-init des tables admin si manquantes
if (!isset($GLOBALS['__nouru_admin_init'])) {
    $GLOBALS['__nouru_admin_init'] = true;
    try {
        $pdo->query('SELECT 1 FROM admin_users LIMIT 1');
    } catch (Throwable $e) {
        $initSql = ADMIN_ROOT . '/sql/admin_init.sql';
        if (is_file($initSql)) {
            $sql = file_get_contents($initSql);
            foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
                if ($stmt === '') continue;
                try { $pdo->exec($stmt); } catch (Throwable $ex) { /* ignore seed conflicts */ }
            }
            // S'assurer que le compte admin par défaut existe avec un hash valide
            $check = $pdo->query("SELECT COUNT(*) FROM admin_users WHERE username='admin'")->fetchColumn();
            if ((int)$check === 0) {
                $hash = password_hash('Nouru@2026', PASSWORD_DEFAULT);
                $pdo->prepare('INSERT INTO admin_users (username, email, password_hash, full_name, role, status) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute(['admin', 'admin@nouru.local', $hash, 'Super Admin Nouru', 'superadmin', 'active']);
            } else {
                // Toujours ré-ancrer le mot de passe par défaut au cas où le hash seed est invalide
                $pdo->prepare('UPDATE admin_users SET password_hash=? WHERE username="admin" AND password_hash NOT LIKE "$2y$%"')
                    ->execute([password_hash('Nouru@2026', PASSWORD_DEFAULT)]);
            }
        }
    }
}

// Correction du hash seed invalide (SQL statique ne peut pas appeler password_hash).
// S'exécute une seule fois par session ; ne touche que le hash exact du fichier SQL seed.
if (empty($_SESSION['__hash_ok'])) {
    $_SESSION['__hash_ok'] = true;
    $FAKE_HASH = '$2y$10$T3qV8rqF6QmG9fBqY1x5X.vJ8aXZ3qK9z1Jc8l7KJ4Z2wG6rN0M5e';
    try {
        $r = $pdo->query("SELECT id, password_hash FROM admin_users WHERE username='admin' LIMIT 1")->fetch();
        if ($r && $r['password_hash'] === $FAKE_HASH) {
            $pdo->prepare('UPDATE admin_users SET password_hash=? WHERE id=?')
                ->execute([password_hash('Nouru@2026', PASSWORD_DEFAULT), (int)$r['id']]);
        }
    } catch (Throwable $e) { /* table peut ne pas encore exister */ }
    unset($FAKE_HASH);
}

// CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
function csrf_token(): string { return $_SESSION['csrf_token'] ?? ''; }
function csrf_check(?string $t): bool { return is_string($t) && hash_equals($_SESSION['csrf_token'] ?? '', $t); }
function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">'; }
