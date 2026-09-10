<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_apply_api_cors('GET, OPTIONS');
nouru_apply_security_headers();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }

$root = dirname(__DIR__);
$checks = [];
$checks['php'] = ['ok' => PHP_VERSION_ID >= 80000, 'version' => PHP_VERSION];
$checks['storage'] = ['ok' => is_writable($root) && (is_dir($root . '/storage') || @mkdir($root . '/storage', 0775, true))];

try {
    require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
    $pdo->query('SELECT 1');
    $checks['database'] = ['ok' => true];
} catch (Throwable $e) {
    $checks['database'] = ['ok' => false, 'error' => nouru_public_error($e, 'database_unavailable')];
}

$required = [
    'MAXICASH_MERCHANT_ID',
    'MAXICASH_MERCHANT_PASSWORD',
    'NOURU_MAXICASH_WEBHOOK_SECRET',
    'NOURU_JWT_SECRET',
    'EXPO_PUBLIC_API_BASE_URL',
];
$env = [];
foreach ($required as $key) {
    $value = nouru_env($key);
    $env[$key] = $value !== '' && stripos($value, 'placeholder') === false && stripos($value, 'your_') === false;
}
$checks['env'] = $env;

$ok = !in_array(false, array_map(static fn($check) => is_array($check) ? (bool)($check['ok'] ?? !in_array(false, $check, true)) : (bool)$check, $checks), true);
http_response_code($ok ? 200 : 503);
echo json_encode(['success' => $ok, 'service' => 'nouru-api', 'checked_at' => date('c'), 'checks' => $checks], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
