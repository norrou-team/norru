<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$projectRoot = dirname(__DIR__);
$workspaceRoot = dirname($projectRoot, 2);

require $workspaceRoot . '/style/admin/inc/config.php';

$schemaPath = $projectRoot . '/api_php/nouru_smart_home_schema.sql';
$schema = file_get_contents($schemaPath);
if ($schema === false || trim($schema) === '') {
    fwrite(STDERR, "Schema smart home introuvable.\n");
    exit(1);
}

$pdo->exec($schema);

function ensureColumn(PDO $pdo, string $table, string $column, string $definition): void
{
    $statement = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
    $statement->execute([$column]);
    if (!$statement->fetchColumn()) {
        $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
    }
}

ensureColumn($pdo, 'nouru_user_interest_profiles', 'profile_level', "ENUM('new','active') NOT NULL DEFAULT 'new' AFTER cust_id");
ensureColumn($pdo, 'nouru_user_interest_profiles', 'signal_count', 'INT NOT NULL DEFAULT 0 AFTER profile_level');
ensureColumn($pdo, 'nouru_user_interest_profiles', 'preferred_search_terms', 'LONGTEXT NULL AFTER preferred_brands');
ensureColumn($pdo, 'nouru_user_interest_profiles', 'preferred_price_band', 'VARCHAR(40) NULL AFTER preferred_search_terms');
ensureColumn($pdo, 'nouru_user_interest_profiles', 'country', 'VARCHAR(100) NULL AFTER abandonment_risk');
ensureColumn($pdo, 'nouru_user_interest_profiles', 'province', 'VARCHAR(120) NULL AFTER country');
ensureColumn($pdo, 'nouru_user_interest_profiles', 'city', 'VARCHAR(120) NULL AFTER province');

$tables = [
    'nouru_user_interest_profiles',
    'nouru_home_payload_cache',
    'nouru_user_product_scores',
    'nouru_product_similarity',
    'nouru_recommendation_jobs',
    'nouru_recommendation_cache',
    'nouru_search_queries',
    'nouru_fraud_signals',
    'nouru_trending_snapshots',
    'nouru_ai_recommendation_metrics',
    'nouru_ai_recommendation_events',
];

foreach ($tables as $table) {
    $statement = $pdo->prepare('SHOW TABLES LIKE ?');
    $statement->execute([$table]);
    $status = $statement->fetchColumn() ? 'ok' : 'missing';
    fwrite(STDOUT, $table . '=' . $status . PHP_EOL);
}
