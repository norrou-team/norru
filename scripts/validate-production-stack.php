<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$checks = [];

$easPath = $root . '/eas.json';
$easRaw = is_file($easPath) ? (string)file_get_contents($easPath) : '';
$eas = $easRaw !== '' ? json_decode($easRaw, true) : [];
$easBuildProfiles = is_array($eas['build'] ?? null) ? $eas['build'] : [];

$easBuildEnvValue = static function (string $key) use ($easBuildProfiles): string {
    foreach (['production', 'preview', 'development'] as $profile) {
        $value = trim((string)($easBuildProfiles[$profile]['env'][$key] ?? ''));
        if ($value !== '') return $value;
    }
    return '';
};

$envPaths = [$root . '/.env', dirname($root) . '/.env'];
$env = [];
foreach ($envPaths as $path) {
    if (!is_file($path)) continue;
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
        [$key, $value] = explode('=', $line, 2);
        $env[trim($key)] = trim($value, " \t\n\r\0\x0B\"'");
    }
}

$envValue = static function (string $key) use ($env, $easBuildEnvValue): string {
    $value = getenv($key);
    if (is_string($value) && trim($value) !== '') return trim($value);
    $local = trim((string)($env[$key] ?? ''));
    if ($local !== '') return $local;
    if (strpos($key, 'EXPO_PUBLIC_') === 0) return $easBuildEnvValue($key);
    return '';
};

$requiredEnv = [
    'MAXICASH_MERCHANT_ID',
    'MAXICASH_MERCHANT_PASSWORD',
    'NOURU_MAXICASH_WEBHOOK_SECRET',
    'FLW_SECRET_KEY',
    'FLW_SECRET_HASH',
    'LIVEKIT_WS_URL',
    'LIVEKIT_API_KEY',
    'LIVEKIT_API_SECRET',
    'EXPO_PUBLIC_API_BASE_URL',
    'EXPO_PUBLIC_DEV_API_BASE_URL',
];

foreach ($requiredEnv as $key) {
    $value = $envValue($key);
    $checks[] = [
        'type' => 'env',
        'name' => $key,
        'ok' => $value !== '' && stripos($value, 'your_') === false && stripos($value, 'placeholder') === false,
    ];
}

$files = [
    $root . '/google-services.json' => 'GOOGLE_SERVICES_JSON_BASE64',
    $root . '/google-services-key.json' => 'GOOGLE_SERVICE_ACCOUNT_JSON_BASE64',
    $root . '/GoogleService-Info.plist' => 'GOOGLE_SERVICE_INFO_PLIST_BASE64',
];
foreach ($files as $file => $envKey) {
    $checks[] = [
        'type' => 'file',
        'name' => basename($file),
        'ok' => is_file($file) || $envValue($envKey) !== '',
    ];
}
$submitIos = is_array($eas['submit']['production']['ios'] ?? null) ? $eas['submit']['production']['ios'] : [];
$checks[] = [
    'type' => 'config',
    'name' => 'eas-submit-ios-placeholders',
    'ok' => $easRaw !== ''
        && stripos($easRaw, 'your-apple-id@example.com') === false
        && stripos($easRaw, 'YOUR_APP_STORE_CONNECT_APP_ID') === false
        && stripos($easRaw, 'YOUR_TEAM_ID') === false,
];

$checks[] = [
    'type' => 'config',
    'name' => 'eas-submit-ios-minimum-config',
    'ok' => trim((string)($submitIos['ascAppId'] ?? '')) !== ''
    || trim((string)($submitIos['ascApiKeyPath'] ?? '')) !== ''
        || trim((string)($submitIos['ascApiKeyId'] ?? '')) !== ''
    || ($envValue('EXPO_ASC_API_KEY_ID') !== '' && $envValue('EXPO_ASC_API_KEY_ISSUER_ID') !== '' && $envValue('EXPO_ASC_API_KEY_P8_BASE64') !== '')
        || $envValue('EXPO_APPLE_ID') !== '',
];

$checks[] = [
    'type' => 'config',
    'name' => 'https-api-base-url',
    'ok' => str_starts_with($envValue('EXPO_PUBLIC_API_BASE_URL'), 'https://'),
];


$scanPhpFiles = static function (string $dir): array {
    if (!is_dir($dir)) return [];
    $items = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') continue;
        $path = str_replace('\\', '/', $file->getPathname());
        if (strpos($path, '/migrations/') !== false) continue;
        $items[] = $file->getPathname();
    }
    return $items;
};

$wildcardCorsFiles = [];
$runtimeDdlFiles = [];
foreach ($scanPhpFiles($root . '/api_php') as $file) {
    $raw = (string)file_get_contents($file);
    if (preg_match('/Access-Control-Allow-Origin\s*:\s*\*/i', $raw)) $wildcardCorsFiles[] = basename($file);
    if (preg_match('/\b(CREATE\s+TABLE|ALTER\s+TABLE)\b/i', $raw)) $runtimeDdlFiles[] = basename($file);
}

$checks[] = [
    'type' => 'security',
    'name' => 'cors-wildcard-api-php',
    'ok' => count($wildcardCorsFiles) === 0,
    'detail' => count($wildcardCorsFiles) . ' fichier(s): ' . implode(', ', array_slice($wildcardCorsFiles, 0, 12)),
];
$checks[] = [
    'type' => 'security',
    'name' => 'runtime-ddl-disabled',
    'ok' => $envValue('NOURU_ALLOW_RUNTIME_DDL') !== '1',
];
$checks[] = [
    'type' => 'security',
    'name' => 'runtime-ddl-files-to-migrate',
    'ok' => count($runtimeDdlFiles) === 0,
    'detail' => count($runtimeDdlFiles) . ' fichier(s): ' . implode(', ', array_slice($runtimeDdlFiles, 0, 12)),
];
$checks[] = [
    'type' => 'ops',
    'name' => 'health-endpoint',
    'ok' => is_file($root . '/api_php/health.php'),
];
$checks[] = [
    'type' => 'ops',
    'name' => 'mysql-backup-script',
    'ok' => is_file($root . '/scripts/backup-mysql.php'),
];
$checks[] = [
    'type' => 'release',
    'name' => 'easignore-present',
    'ok' => is_file($root . '/.easignore'),
];
$checks[] = [
    'type' => 'monitoring',
    'name' => 'sentry-dsn-configured',
    'ok' => $envValue('SENTRY_DSN') !== '' || $envValue('EXPO_PUBLIC_SENTRY_DSN') !== '',
];
$checks[] = [
    'type' => 'uploads',
    'name' => 'allowed-upload-mimes-configured',
    'ok' => $envValue('NOURU_ALLOWED_UPLOAD_MIMES') !== '',
];

$failed = array_values(array_filter($checks, static fn(array $check): bool => !$check['ok']));
echo json_encode([
    'success' => count($failed) === 0,
    'checks' => $checks,
    'failed_count' => count($failed),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;

exit(count($failed) === 0 ? 0 : 1);
