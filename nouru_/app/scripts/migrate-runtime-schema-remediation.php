<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/style/admin/inc/config.php';

function runtime_apply_sql_file(PDO $pdo, string $sqlPath): int
{
    $sql = (string)file_get_contents($sqlPath);
    if (trim($sql) === '') {
        throw new RuntimeException('Migration introuvable ou vide: ' . $sqlPath);
    }

    $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql) ?? $sql;
    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    $statements = array_values(array_filter(
        array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: []),
        static fn(string $stmt): bool => $stmt !== ''
    ));

    $ran = 0;
    foreach ($statements as $statement) {
        $pdo->exec($statement);
        $ran++;
    }

    return $ran;
}

$files = [
    dirname(__DIR__) . '/scripts/migrations/2026_07_18_push_tokens.sql',
    dirname(__DIR__) . '/api_php/migrations/2026_07_16_nouru_ai_assistant.sql',
    dirname(__DIR__) . '/api_php/nouru_live_commerce_schema.sql',
    dirname(__DIR__) . '/api_php/migrations/2026_08_12_runtime_schema_remediation.sql',
];

$results = [];
foreach ($files as $file) {
    $results[] = [
        'file' => basename($file),
        'statements' => runtime_apply_sql_file($pdo, $file),
    ];
}

echo json_encode([
    'success' => true,
    'migration' => 'runtime-schema-remediation',
    'files' => $results,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;