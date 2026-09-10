<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
$php = escapeshellarg(PHP_BINARY);

function phase_a_run(string $php, string $scriptPath): array
{
    $command = $php . ' ' . escapeshellarg($scriptPath) . ' 2>&1';
    $output = [];
    $code = 0;
    exec($command, $output, $code);
    return [
        'script' => basename($scriptPath),
        'code' => $code,
        'output' => implode(PHP_EOL, $output),
    ];
}

$sequence = [
    $root . '/scripts/backup-mysql.php',
    $root . '/scripts/apply-2026-06-12-upgrade.php',
    $root . '/scripts/migrate-payment-amount-decimal.php',
    $root . '/scripts/migrate-conversation-integrity.php',
    $root . '/scripts/migrate-commerce-guardrails.php',
    $root . '/scripts/migrate-store-pickup.php',
    $root . '/scripts/migrate-legal-refunds.php',
    $root . '/scripts/migrate-smart-home.php',
    $root . '/scripts/migrate-runtime-schema-remediation.php',
];

$results = [];
foreach ($sequence as $scriptPath) {
    $result = phase_a_run($php, $scriptPath);
    $results[] = $result;
    if ($result['code'] !== 0) {
        echo json_encode([
            'success' => false,
            'failed_script' => basename($scriptPath),
            'results' => $results,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
        exit($result['code']);
    }
}

echo json_encode([
    'success' => true,
    'results' => $results,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;