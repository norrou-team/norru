<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_recommendation_monitoring', 80, 60);
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id, X-Device-Id');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }

$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', trim($sid))) session_id(trim($sid));
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_recommendation_engine.php';

function rm_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function rm_has_table(PDO $pdo, string $table): bool {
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

try {
    $action = strtolower(trim((string)($_GET['action'] ?? $_POST['action'] ?? 'health')));
    if (!rm_has_table($pdo, 'nouru_ai_recommendation_metrics')) {
        rm_json(['success' => false, 'error' => 'Migration IA requise.', 'migration' => 'php scripts/migrate-smart-home.php'], 503);
    }

    if ($action === 'record') {
        $raw = file_get_contents('php://input');
        $input = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : [];
        if (!is_array($input)) $input = [];
        $source = substr(preg_replace('/[^a-z0-9_:-]/i', '', (string)($input['source'] ?? 'home')), 0, 64) ?: 'home';
        $model = substr(preg_replace('/[^a-z0-9_.:-]/i', '', (string)($input['model_version'] ?? 'hybrid-v2')), 0, 64) ?: 'hybrid-v2';
        $latency = max(0, (int)($input['latency_ms'] ?? 0));
        $count = max(0, (int)($input['products_count'] ?? 0));
        $cache = strtolower((string)($input['cache'] ?? 'miss')) === 'hit' ? 'hit' : 'miss';
        $level = strtolower((string)($input['profile_level'] ?? 'anonymous'));
        $error = trim((string)($input['error'] ?? ''));
        $pdo->prepare("INSERT INTO nouru_ai_recommendation_metrics
            (metric_date, source, model_version, total_requests, cache_hits, cache_misses, anonymous_requests, active_user_requests, avg_products_returned, avg_latency_ms, error_count, last_error)
            VALUES (CURDATE(), ?, ?, 1, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
              total_requests = total_requests + 1,
              cache_hits = cache_hits + VALUES(cache_hits),
              cache_misses = cache_misses + VALUES(cache_misses),
              anonymous_requests = anonymous_requests + VALUES(anonymous_requests),
              active_user_requests = active_user_requests + VALUES(active_user_requests),
              avg_products_returned = ((avg_products_returned * GREATEST(total_requests - 1, 0)) + VALUES(avg_products_returned)) / GREATEST(total_requests, 1),
              avg_latency_ms = ((avg_latency_ms * GREATEST(total_requests - 1, 0)) + VALUES(avg_latency_ms)) / GREATEST(total_requests, 1),
              error_count = error_count + VALUES(error_count),
              last_error = COALESCE(VALUES(last_error), last_error)")
            ->execute([$source, $model, $cache === 'hit' ? 1 : 0, $cache === 'hit' ? 0 : 1, $level === 'anonymous' ? 1 : 0, $level === 'active' ? 1 : 0, $count, $latency, $error !== '' ? 1 : 0, $error !== '' ? $error : null]);
        rm_json(['success' => true]);
    }

    $days = min(90, max(1, (int)($_GET['days'] ?? 7)));
    $summary = $pdo->prepare('SELECT source, model_version, SUM(total_requests) total_requests, SUM(cache_hits) cache_hits, SUM(cache_misses) cache_misses, SUM(error_count) errors, ROUND(AVG(avg_latency_ms),2) avg_latency_ms, ROUND(AVG(avg_products_returned),2) avg_products_returned FROM nouru_ai_recommendation_metrics WHERE metric_date >= (CURDATE() - INTERVAL ? DAY) GROUP BY source, model_version ORDER BY total_requests DESC');
    $summary->execute([$days]);
    $rows = $summary->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $jobs = [];
    if (rm_has_table($pdo, 'nouru_recommendation_jobs')) {
        $jobs = $pdo->query("SELECT status, COUNT(*) count FROM nouru_recommendation_jobs GROUP BY status")->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
    $cacheRows = [];
    if (rm_has_table($pdo, 'nouru_home_payload_cache')) {
        $cacheRows = $pdo->query("SELECT COUNT(*) total, SUM(expires_at > NOW()) active FROM nouru_home_payload_cache")->fetch(PDO::FETCH_ASSOC) ?: [];
    }
    rm_json(['success' => true, 'days' => $days, 'summary' => $rows, 'jobs' => $jobs, 'cache' => $cacheRows]);
} catch (Throwable $e) {
    error_log('api_recommendation_monitoring error: ' . $e->getMessage());
    rm_json(['success' => false, 'error' => nouru_public_error($e, 'server_error')], 500);
}
