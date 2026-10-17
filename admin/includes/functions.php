<?php
declare(strict_types=1);

function e(?string $v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function flash(string $k, ?string $v = null): ?string {
    if ($v !== null) { $_SESSION['flash'][$k] = $v; return null; }
    $m = $_SESSION['flash'][$k] ?? null;
    if ($m !== null) unset($_SESSION['flash'][$k]);
    return $m;
}
function redirect(string $url): void { header('Location: ' . $url); exit; }

function admin_log(PDO $pdo, string $action, ?string $entityType = null, ?string $entityId = null, ?string $details = null): void {
    try {
        $pdo->prepare('INSERT INTO admin_activity_log (admin_id, action, entity_type, entity_id, details, ip_address, user_agent) VALUES (?,?,?,?,?,?,?)')
            ->execute([
                $_SESSION['admin_id'] ?? null,
                $action, $entityType, $entityId, $details,
                $_SERVER['REMOTE_ADDR'] ?? null,
                substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
            ]);
    } catch (Throwable $e) { /* silent */ }
}

function table_exists(PDO $pdo, string $table): bool {
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];
    try {
        $st = $pdo->prepare('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1');
        $st->execute([$table]);
        return $cache[$table] = (bool)$st->fetchColumn();
    } catch (Throwable $e) { return $cache[$table] = false; }
}

function column_exists(PDO $pdo, string $table, string $col): bool {
    static $cache = [];
    $k = "$table.$col";
    if (isset($cache[$k])) return $cache[$k];
    try {
        $st = $pdo->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1');
        $st->execute([$table, $col]);
        return $cache[$k] = (bool)$st->fetchColumn();
    } catch (Throwable $e) { return $cache[$k] = false; }
}

/**
 * Détection adaptative des tables Nouru.
 * Essaie plusieurs noms candidats et renvoie le premier qui existe.
 */
function detect_table(PDO $pdo, array $candidates): ?string {
    foreach ($candidates as $c) {
        if (table_exists($pdo, $c)) return $c;
    }
    return null;
}

function fmt_money($v): string {
    return number_format((float)$v, 0, ',', ' ') . ' FC';
}
function fmt_date(?string $d): string {
    if (!$d) return '—';
    $ts = strtotime($d);
    return $ts ? date('d/m/Y H:i', $ts) : e($d);
}
function fmt_ago(?string $d): string {
    if (!$d) return '—';
    $ts = strtotime($d); if (!$ts) return e($d);
    $diff = time() - $ts;
    if ($diff < 60) return 'à l\'instant';
    if ($diff < 3600) return floor($diff / 60) . ' min';
    if ($diff < 86400) return floor($diff / 3600) . ' h';
    if ($diff < 2592000) return floor($diff / 86400) . ' j';
    return date('d/m/Y', $ts);
}

function badge(string $status): string {
    $s = strtolower(trim($status));
    $colors = [
        'active' => 'green', 'approved' => 'green', 'completed' => 'green', 'paid' => 'green', 'success' => 'green',
        'pending' => 'yellow', 'processing' => 'yellow', 'in_progress' => 'yellow', 'waiting' => 'yellow',
        'suspended' => 'red', 'cancelled' => 'red', 'canceled' => 'red', 'rejected' => 'red', 'failed' => 'red', 'inactive' => 'red',
        'delivered' => 'blue', 'shipped' => 'blue', 'live' => 'purple',
    ];
    $c = $colors[$s] ?? 'gray';
    return '<span class="badge badge-' . $c . '">' . e($status) . '</span>';
}

/**
 * Récupère la 1ère valeur numérique d'une requête, 0 sur erreur.
 */
function scalar_safe(PDO $pdo, string $sql, array $params = []): int {
    try {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        return (int)($st->fetchColumn() ?: 0);
    } catch (Throwable $e) { return 0; }
}
function scalar_safe_float(PDO $pdo, string $sql, array $params = []): float {
    try {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        return (float)($st->fetchColumn() ?: 0);
    } catch (Throwable $e) { return 0.0; }
}
function rows_safe(PDO $pdo, string $sql, array $params = []): array {
    try {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll() ?: [];
    } catch (Throwable $e) { return []; }
}
