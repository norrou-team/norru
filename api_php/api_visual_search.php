<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_visual_search');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id, X-Device-Id');
header('Access-Control-Allow-Methods: POST, OPTIONS');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }

$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', trim($sid))) session_id(trim($sid));
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_recommendation_engine.php';
require_once __DIR__ . '/_ai_service.php';

function visual_search_public_url(string $path): string {
    $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') return $path;
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $marker = '/nouru_/app/api_php/';
    $position = strpos($script, $marker);
    if ($position === false) return $path;
    $projectPath = rtrim(substr($script, 0, $position), '/');
    $https = trim((string)($_SERVER['HTTPS'] ?? ''));
    $scheme = ($https !== '' && strtolower($https) !== 'off') ? 'https' : 'http';
    return $scheme . '://' . $host . $projectPath
        . '/nouru_/app/src/uploads/search/' . rawurlencode(basename($path));
}

$path = '';
try {
    $file = $_FILES['image'] ?? null;
    if (!is_array($file) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('image_required');
    }
    if ((int)($file['size'] ?? 0) > 8 * 1024 * 1024) throw new RuntimeException('image_too_large');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string)$file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) throw new RuntimeException('invalid_image_type');

    $dir = dirname(__DIR__) . '/src/uploads/search';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException('upload_directory_unavailable');
    // Photos temporaires laissées par une requête interrompue (serveur arrêté pendant l'analyse) : supprimées après 1 h.
    foreach (glob($dir . '/search-*') ?: [] as $old) { if (is_file($old) && filemtime($old) < time() - 3600) @unlink($old); }
    $path = $dir . '/search-' . bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
    if (!move_uploaded_file((string)$file['tmp_name'], $path)) throw new RuntimeException('upload_failed');

    $aiConfig = [];
    $aiEnvPath = dirname(__DIR__) . '/ai_services/.env';
    if (is_file($aiEnvPath)) {
        foreach (file($aiEnvPath, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
            [$key, $value] = array_map('trim', explode('=', $line, 2));
            if ($key !== '') $aiConfig[$key] = trim($value, "\"'");
        }
    }
    $host = getenv('NOURU_API_HOST') ?: ($aiConfig['NOURU_API_HOST'] ?? '127.0.0.1');
    $port = getenv('NOURU_API_PORT') ?: ($aiConfig['NOURU_API_PORT'] ?? '8088');
    $token = getenv('NOURU_API_TOKEN') ?: ($aiConfig['NOURU_API_TOKEN'] ?? '');
    $source = visual_search_public_url($path);
    $call = static function () use ($host, $port, $source, $token): array {
        $ch = curl_init("http://{$host}:{$port}/search/image");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode(['source' => $source, 'top_k' => 30]),
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_HTTPHEADER => array_values(array_filter(['Content-Type: application/json', $token ? "X-Api-Token: {$token}" : null])),
        ]);
        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        return [$raw, $status, $err];
    };
    [$raw, $status, $curlError] = $call();
    // Service arrêté (redémarrage du poste…) : on le relance nous-mêmes et on réessaie, au lieu d'afficher une erreur.
    if ($raw === false && nouru_ai_wait_until_ready(35)) {
        [$raw, $status, $curlError] = $call();
    }
    if ($raw === false || $status >= 400) {
        error_log('api_visual_search unavailable: ' . ($curlError ?: 'ai_service_unavailable'));
        http_response_code(503);
        echo json_encode([
            'success' => false,
            'degraded' => true,
            // « ai_starting » : le service démarre (chargement du modèle) — l'app réessaie automatiquement.
            'error' => $raw === false ? 'ai_starting' : 'ai_service_unavailable',
            'retry_after' => 10,
            'products' => [],
            'count' => 0,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    $ai = json_decode((string)$raw, true) ?: [];
    // Seuil : similarité image–image CLIP ≥ 0,70 et à moins de 0,25 du meilleur résultat (au-delà : produits sans rapport,
    // mesuré sur des photos du catalogue le 10/10/2026). Les produits sont relus dans les tables principales (visibilité).
    $rows = array_values(array_filter($ai['results'] ?? [], static fn($r) => (int)($r['product_id'] ?? 0) > 0));
    $top = $rows ? (float)($rows[0]['score'] ?? 0) : 0.0;
    $rows = array_filter($rows, static fn($r) => (float)($r['score'] ?? 0) >= max(0.70, $top - 0.25));
    $ids = array_values(array_map(static fn(array $row): int => (int)$row['product_id'], $rows));
    $dataset = $ids ? shr_products($pdo, shr_customer_id(), '', 500, [], [], $ids) : ['products' => []];
    $products = shr_by_ids($dataset['products'], $ids, 30);
    echo json_encode(['success' => true, 'products' => $products, 'count' => count($products)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    error_log('api_visual_search: ' . $e->getMessage());
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage(), 'products' => []]);
} finally {
    if ($path !== '') @unlink($path);
}
