<?php
/**
 * Mobile vendor loyalty API.
 * Mirrors boutique/admin_fin/loyalty_form.php + save_loyalty.php for Expo.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_vendor_loyalty_mobile');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function vlm_resolve_session_id(): ?string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
    if (!is_string($sid) || trim($sid) === '') $sid = $_GET['session_id'] ?? $_POST['session_id'] ?? null;
    if (!is_string($sid)) return null;
    $sid = trim($sid);
    return $sid === '' ? null : $sid;
}

$sid = vlm_resolve_session_id();
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid)) session_id($sid);
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

function vlm_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function vlm_input(): array {
    $raw = file_get_contents('php://input');
    $json = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : [];
    if (!is_array($json)) $json = [];
    return array_merge($_POST ?: [], $json);
}

function vlm_user_id(): int {
    $c = $_SESSION['customer'] ?? null;
    return is_array($c) ? (int)($c['cust_id'] ?? $c['id'] ?? $c['customer_id'] ?? 0) : 0;
}

function vlm_user_type(): string {
    $c = $_SESSION['customer'] ?? null;
    return is_array($c) ? strtolower((string)($c['type_user'] ?? '')) : '';
}

function vlm_table_exists(PDO $pdo, string $table): bool {
    // Structure lue depuis le cache (_schema_cache.php) : plus de SHOW … à chaque requête.
    require_once __DIR__ . '/_schema_cache.php';
    $__known = nouru_schema_has_table($pdo, (string)$table);
    if ($__known !== null) return $__known;
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];
    try {
        $st = $pdo->prepare('SHOW TABLES LIKE ?');
        $st->execute([$table]);
        return $cache[$table] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$table] = false;
    }
}

function vlm_column_exists(PDO $pdo, string $table, string $column): bool {
    // Structure lue depuis le cache (_schema_cache.php) : plus de SHOW … à chaque requête.
    require_once __DIR__ . '/_schema_cache.php';
    $__known = nouru_schema_has_column($pdo, (string)$table, (string)$column);
    if ($__known !== null) return $__known;
    static $cache = [];
    $key = $table . '.' . $column;
    if (isset($cache[$key])) return $cache[$key];
    try {
        $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $st->execute([$column]);
        return $cache[$key] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$key] = false;
    }
}

function vlm_insert_row(PDO $pdo, string $table, array $values): int {
    $filtered = [];
    foreach ($values as $column => $value) {
        if (vlm_column_exists($pdo, $table, (string)$column)) $filtered[$column] = $value;
    }
    if (!$filtered) throw new RuntimeException('no_columns_for_insert');
    $cols = array_keys($filtered);
    $placeholders = array_map(static fn($c) => ':' . $c, $cols);
    $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (' . implode(',', $placeholders) . ')';
    $st = $pdo->prepare($sql);
    foreach ($filtered as $column => $value) $st->bindValue(':' . $column, $value);
    $st->execute();
    return (int)$pdo->lastInsertId();
}

function vlm_update_row(PDO $pdo, string $table, array $values, string $where, array $whereParams): void {
    $filtered = [];
    foreach ($values as $column => $value) {
        if (vlm_column_exists($pdo, $table, (string)$column)) $filtered[$column] = $value;
    }
    if (!$filtered) return;
    $sets = array_map(static fn($c) => '`' . $c . '` = :' . $c, array_keys($filtered));
    $sql = 'UPDATE `' . $table . '` SET ' . implode(', ', $sets) . ' WHERE ' . $where;
    $st = $pdo->prepare($sql);
    foreach ($filtered as $column => $value) $st->bindValue(':' . $column, $value);
    foreach ($whereParams as $key => $value) $st->bindValue(':' . ltrim((string)$key, ':'), $value);
    $st->execute();
}

function vlm_resolve_boutique(PDO $pdo, int $requestedId, int $uid): array {
    if ($uid <= 0) vlm_json(['success' => false, 'error' => 'unauthorized'], 401);
    if ($requestedId > 0) {
        $st = $pdo->prepare('SELECT id, nom_boutique, id_proprietaire, actif FROM tbl_boutiques WHERE id = ? LIMIT 1');
        $st->execute([$requestedId]);
    } else {
        $st = $pdo->prepare('SELECT id, nom_boutique, id_proprietaire, actif FROM tbl_boutiques WHERE id_proprietaire = ? ORDER BY actif DESC, id DESC LIMIT 1');
        $st->execute([$uid]);
    }
    $b = $st->fetch(PDO::FETCH_ASSOC);
    if (!$b) vlm_json(['success' => false, 'error' => 'no_boutique'], 404);
    $isOwner = (int)($b['id_proprietaire'] ?? 0) === $uid;
    $isAdmin = in_array(vlm_user_type(), ['admin', 'administrateur'], true);
    if (!$isOwner && !$isAdmin) vlm_json(['success' => false, 'error' => 'forbidden'], 403);
    return [
        'id' => (int)$b['id'],
        'name' => (string)($b['nom_boutique'] ?? ''),
        'active' => (int)($b['actif'] ?? 0),
        'owner_id' => (int)($b['id_proprietaire'] ?? 0),
    ];
}

function vlm_program(PDO $pdo, array $boutique): ?array {
    if (!vlm_table_exists($pdo, 'tbl_loyalty_programs')) return null;
    $st = $pdo->prepare('SELECT * FROM tbl_loyalty_programs WHERE boutique_id = ? LIMIT 1');
    $st->execute([(int)$boutique['id']]);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    if (!$r) return null;
    return [
        'id' => (int)($r['id'] ?? 0),
        'points_per_currency' => (int)($r['points_per_currency'] ?? $r['points_per_dollar'] ?? 10),
        'welcome_bonus' => (int)($r['welcome_bonus'] ?? 0),
        'birthday_bonus' => (int)($r['birthday_bonus'] ?? 0),
        'min_order_for_points' => round((float)($r['min_order_for_points'] ?? 0), 2),
        'max_points_per_order' => isset($r['max_points_per_order']) && $r['max_points_per_order'] !== null ? (int)$r['max_points_per_order'] : null,
        'active' => (int)($r['is_active'] ?? 0) === 1,
    ];
}

function vlm_save(PDO $pdo, array $boutique, array $input): array {
    if (!vlm_table_exists($pdo, 'tbl_loyalty_programs')) return ['success' => false, 'error' => 'missing_loyalty_table'];
    $bid = (int)$boutique['id'];
    $points = max(0, (int)($input['points_per_currency'] ?? 10));
    $welcome = max(0, (int)($input['welcome_bonus'] ?? 0));
    $birthday = max(0, (int)($input['birthday_bonus'] ?? 0));
    $minOrder = round((float)str_replace(',', '.', (string)($input['min_order_for_points'] ?? 0)), 2);
    $maxPoints = ($input['max_points_per_order'] ?? '') === '' ? null : (int)$input['max_points_per_order'];
    $active = !empty($input['is_active']) || !empty($input['active']) ? 1 : 0;

    $errors = [];
    if ($points <= 0) $errors[] = 'Le ratio "points par unité" doit être supérieur à 0.';
    if ($minOrder < 0) $errors[] = 'Le montant minimum doit être positif.';
    if ($maxPoints !== null && $maxPoints <= 0) $errors[] = 'Le nombre maximum de points par commande doit être supérieur à 0 ou vide.';
    if ($errors) {
        return ['success' => false, 'error' => $errors[0], 'alerts' => array_map(static fn($m) => ['type' => 'error', 'message' => $m], $errors)];
    }

    $st = $pdo->prepare('SELECT id FROM tbl_loyalty_programs WHERE boutique_id = ? LIMIT 1');
    $st->execute([$bid]);
    $id = (int)$st->fetchColumn();
    $values = [
        'boutique_id' => $bid,
        'program_name' => 'Programme de fidelite',
        'points_per_currency' => $points,
        'points_per_dollar' => $points,
        'welcome_bonus' => $welcome,
        'min_order_for_points' => $minOrder,
        'max_points_per_order' => $maxPoints,
        'birthday_bonus' => $birthday,
        'is_active' => $active,
        'updated_at' => date('Y-m-d H:i:s'),
    ];
    if ($id > 0) {
        vlm_update_row($pdo, 'tbl_loyalty_programs', $values, 'boutique_id = :bid', ['bid' => $bid]);
    } else {
        $values['created_at'] = date('Y-m-d H:i:s');
        $id = vlm_insert_row($pdo, 'tbl_loyalty_programs', $values);
    }
    return [
        'success' => true,
        'loyalty_id' => $id,
        'program' => vlm_program($pdo, $boutique),
        'alerts' => [
            ['type' => 'success', 'message' => 'Le programme de fidélité a été enregistré.'],
            ['type' => 'info', 'message' => 'Les modifications prennent effet immédiatement.'],
        ],
    ];
}

$input = vlm_input();
$uid = vlm_user_id();
$requestedBoutiqueId = (int)($input['boutique_id'] ?? $_GET['boutique_id'] ?? $_GET['id'] ?? 0);
$boutique = vlm_resolve_boutique($pdo, $requestedBoutiqueId, $uid);

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        vlm_json(vlm_save($pdo, $boutique, $input));
    }
    vlm_json(['success' => true, 'boutique' => $boutique, 'program' => vlm_program($pdo, $boutique)]);
} catch (Throwable $e) {
    error_log('api_vendor_loyalty_mobile: ' . $e->getMessage());
    vlm_json(['success' => false, 'error' => 'server_error'], 500);
}
