<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

function admin_is_logged(): bool {
    return !empty($_SESSION['admin_id']);
}
function admin_current(): ?array {
    global $pdo;
    if (!admin_is_logged()) return null;
    static $cache = null;
    if ($cache !== null) return $cache;
    try {
        $st = $pdo->prepare('SELECT id, username, email, full_name, role, status, last_login_at FROM admin_users WHERE id = ?');
        $st->execute([(int)$_SESSION['admin_id']]);
        $cache = $st->fetch() ?: null;
        if ($cache && $cache['status'] !== 'active') { admin_logout(); return null; }
        return $cache;
    } catch (Throwable $e) { return null; }
}
function admin_require(): void {
    if (!admin_is_logged() || !admin_current()) {
        redirect(ADMIN_URL . '/login.php');
    }
    // Idle timeout : 2h
    if (isset($_SESSION['admin_last']) && (time() - (int)$_SESSION['admin_last']) > 7200) {
        admin_logout(); redirect(ADMIN_URL . '/login.php?expired=1');
    }
    $_SESSION['admin_last'] = time();
}
function admin_login(array $admin, string $ip): void {
    global $pdo;
    $_SESSION['admin_id'] = (int)$admin['id'];
    $_SESSION['admin_last'] = time();
    session_regenerate_id(true);
    try {
        $pdo->prepare('UPDATE admin_users SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?')
            ->execute([$ip, (int)$admin['id']]);
    } catch (Throwable $e) { /* ignore */ }
    admin_log($pdo, 'login');
}
function admin_logout(): void {
    global $pdo;
    if (!empty($_SESSION['admin_id'])) admin_log($pdo, 'logout');
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool)$p['secure'], (bool)$p['httponly']);
    }
    session_destroy();
}
function admin_role_at_least(string $need): bool {
    $me = admin_current(); if (!$me) return false;
    $levels = ['viewer' => 1, 'moderator' => 2, 'admin' => 3, 'superadmin' => 4];
    return ($levels[$me['role']] ?? 0) >= ($levels[$need] ?? 99);
}
