<?php
/**
 * Proxy entre l'app NOURU et le micro-service Python.
 * Une recherche locale n'est pas une recherche IA : une panne du service
 * doit donc rester visible pour l'interface et l'exploitation.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_ai_search');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id, X-Device-Id');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }

$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', trim($sid))) session_id(trim($sid));
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

function nouru_ai_proxy_config(): array {
    $env = [];
    $envPath = dirname(__DIR__) . '/ai_services/.env';
    if (is_file($envPath)) {
        foreach (file($envPath, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
            [$key, $value] = array_map('trim', explode('=', $line, 2));
            if ($key !== '') $env[$key] = trim($value, "\"'");
        }
    }
    return [
        'host' => getenv('NOURU_API_HOST') ?: ($env['NOURU_API_HOST'] ?? '127.0.0.1'),
        'port' => getenv('NOURU_API_PORT') ?: ($env['NOURU_API_PORT'] ?? '8088'),
        'token' => getenv('NOURU_API_TOKEN') ?: ($env['NOURU_API_TOKEN'] ?? ''),
    ];
}

try {
    $mode = (string)($_GET['mode'] ?? 'text');
    $raw = file_get_contents('php://input') ?: '{}';
    $body = json_decode($raw, true);
    if (!is_array($body)) $body = [];

    $productId = 0;
    $top = (int)($body['top_k'] ?? ($_GET['top_k'] ?? 20));
    $config = nouru_ai_proxy_config();

    switch ($mode) {
        case 'text':
            $url = "http://{$config['host']}:{$config['port']}/search/text";
            $method = 'POST';
            break;
        case 'image':
            // Fermé : une adresse d'image libre envoyée par le client faisait télécharger n'importe quelle URL au service IA.
            // La recherche par photo passe par api_visual_search.php (fichier envoyé, type et taille vérifiés).
            http_response_code(410);
            echo json_encode(['results' => [], 'success' => false, 'error' => 'use_api_visual_search']);
            exit;
        case 'similar':
            $productId = (int)($_GET['product_id'] ?? 0);
            $top = (int)($_GET['top_k'] ?? $top);
            if ($productId <= 0) {
                echo json_encode(['results' => [], 'success' => false, 'error' => 'missing_product_id']);
                exit;
            }
            $url = "http://{$config['host']}:{$config['port']}/similar/{$productId}?top_k=" . max(1, min(100, $top));
            $method = 'GET';
            break;
        default:
            echo json_encode(['results' => [], 'success' => false, 'error' => 'invalid_mode']);
            exit;
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_HTTPHEADER => array_values(array_filter([
            'Content-Type: application/json',
            $config['token'] ? "X-Api-Token: {$config['token']}" : null,
        ])),
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $raw);
    }
    $response = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($response !== false && $code > 0 && $code < 500) {
        http_response_code($code);
        echo $response;
        exit;
    }

    if ($response === false || $code >= 500) {
        error_log('api_ai_search unavailable: ' . ($err ?: 'ai_service_unavailable'));
    }
    http_response_code(503);
    echo json_encode([
        'success' => false,
        'degraded' => true,
        'error' => 'ai_service_unavailable',
        'results' => [],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    error_log('api_ai_search error: ' . $e->getMessage());
    http_response_code(503);
    echo json_encode([
        'success' => false,
        'degraded' => true,
        'error' => 'ai_service_unavailable',
        'results' => [],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
