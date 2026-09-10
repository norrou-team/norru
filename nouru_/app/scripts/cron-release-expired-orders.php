<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/style/admin/inc/config.php';
require_once dirname(__DIR__) . '/api_php/_commerce_finance.php';

try {
    nf_require_schema($pdo);
    $result = nf_expire_unpaid_orders($pdo);
    echo json_encode([
        'success' => true,
        'ran_at' => date('c'),
        'result' => $result,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, json_encode([
        'success' => false,
        'error' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL);
    exit(1);
}
