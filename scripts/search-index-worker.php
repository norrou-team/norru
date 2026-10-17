<?php
declare(strict_types=1);

/**
 * Traite la file d'indexation (jobs 'search_index' de tbl_ai_jobs).
 *
 *   php search-index-worker.php --once          traite ce qui est en attente puis s'arrête (planificateur Windows / cron)
 *   php search-index-worker.php                 boucle continue (service)
 */
require_once dirname(__DIR__, 3) . '/style/admin/inc/config.php';
require_once dirname(__DIR__) . '/api_php/_product_search.php';

if (!nouru_search_ready($pdo)) { fwrite(STDERR, "Migration absente.\n"); exit(2); }
$once = in_array('--once', $argv, true);
do {
    $stats = nouru_search_run_jobs($pdo, 200, 50.0);
    if ($stats['done'] + $stats['retry'] + $stats['failed'] > 0) echo date('c') . ' ' . json_encode($stats) . "\n";
    if (!$once) sleep(3);
} while (!$once);
