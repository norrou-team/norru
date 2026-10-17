<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/style/admin/inc/config.php';

$sqlPath = dirname(__DIR__) . '/api_php/migrations/2026_07_07_commerce_guardrails.sql';
$sql = (string)file_get_contents($sqlPath);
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

echo json_encode(['success' => true, 'migration' => basename($sqlPath), 'statements' => $ran], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;