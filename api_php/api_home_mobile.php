<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_home_mobile');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id, X-Device-Id');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Cache-Control: private, max-age=60');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', trim($sid))) session_id(trim($sid));
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_recommendation_engine.php';
require_once __DIR__ . '/_ai_service.php';

try {
    $startedAt = microtime(true);
    $search = shr_s($_GET['search'] ?? '');
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(30, max(4, (int)($_GET['limit'] ?? 12)));
    $location = [
        'country' => shr_s($_GET['country'] ?? ''),
        'province' => shr_s($_GET['province'] ?? ''),
        'city' => shr_s($_GET['city'] ?? ''),
    ];
    $fresh = (int)($_GET['fresh'] ?? 0) === 1;
    $payload = shr_home_payload($pdo, shr_customer_id(), $search, $limit, $location, $fresh);
    $payload['pagination'] = [
        'page' => $page,
        'per_page' => $limit,
        'count' => is_array($payload['products'] ?? null) ? count($payload['products']) : 0,
        'has_more' => is_array($payload['products'] ?? null) && count($payload['products']) >= $limit,
    ];
    try {
        if (shr_table_exists($pdo, 'nouru_ai_recommendation_metrics')) {
            $latencyMs = (int)round((microtime(true) - $startedAt) * 1000);
            $productsCount = is_array($payload['products'] ?? null) ? count($payload['products']) : 0;
            $cacheMode = (string)($payload['cache'] ?? 'miss') === 'hit' ? 'hit' : 'miss';
            $profileLevel = (string)($payload['profile']['level'] ?? ($payload['profile_level'] ?? 'anonymous'));
            $pdo->prepare("INSERT INTO nouru_ai_recommendation_metrics
                (metric_date, source, model_version, total_requests, cache_hits, cache_misses, anonymous_requests, active_user_requests, avg_products_returned, avg_latency_ms)
                VALUES (CURDATE(), 'home', 'hybrid-v2', 1, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    total_requests = total_requests + 1,
                    cache_hits = cache_hits + VALUES(cache_hits),
                    cache_misses = cache_misses + VALUES(cache_misses),
                    anonymous_requests = anonymous_requests + VALUES(anonymous_requests),
                    active_user_requests = active_user_requests + VALUES(active_user_requests),
                    avg_products_returned = ((avg_products_returned * GREATEST(total_requests - 1, 0)) + VALUES(avg_products_returned)) / GREATEST(total_requests, 1),
                    avg_latency_ms = ((avg_latency_ms * GREATEST(total_requests - 1, 0)) + VALUES(avg_latency_ms)) / GREATEST(total_requests, 1)")
                ->execute([$cacheMode === 'hit' ? 1 : 0, $cacheMode === 'hit' ? 0 : 1, $profileLevel === 'anonymous' ? 1 : 0, $profileLevel === 'active' ? 1 : 0, $productsCount, $latencyMs]);
        }
    } catch (Throwable $metricError) {
        error_log('api_home_mobile metrics: ' . $metricError->getMessage());
    }
    $payload = shr_slim_list_payload($payload);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    // Réveil du service IA (recherche par photo) avant que le client en ait besoin : au plus une vérification par minute,
    // après l'envoi de la réponse.
    @ob_flush();
    @flush();
    nouru_ai_warmup();
} catch (Throwable $e) {
    try {
        if (isset($pdo) && shr_table_exists($pdo, 'nouru_ai_recommendation_metrics')) {
            $latencyMs = isset($startedAt) ? (int)round((microtime(true) - $startedAt) * 1000) : 0;
            $pdo->prepare("INSERT INTO nouru_ai_recommendation_metrics
                (metric_date, source, model_version, total_requests, cache_misses, avg_latency_ms, error_count, last_error)
                VALUES (CURDATE(), 'home', 'hybrid-v2', 1, 1, ?, 1, ?)
                ON DUPLICATE KEY UPDATE total_requests = total_requests + 1, cache_misses = cache_misses + 1, error_count = error_count + 1, avg_latency_ms = VALUES(avg_latency_ms), last_error = VALUES(last_error)")
                ->execute([$latencyMs, substr($e->getMessage(), 0, 500)]);
        }
    } catch (Throwable $metricError) {}
    error_log('api_home_mobile error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'server_error',
        'message' => 'La page d’accueil intelligente est momentanément indisponible.',
        'banners' => [],
        'categories' => [],
        'sections' => [],
        'products' => [],
        'suppliers' => [],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
