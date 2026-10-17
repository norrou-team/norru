<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/style/admin/inc/config.php';
require_once dirname(__DIR__) . '/api_php/_commerce_finance.php';

function tg_assert(bool $ok, string $message, array $details = []): void {
    if ($ok) {
        echo "[OK] {$message}" . PHP_EOL;
        return;
    }
    fwrite(STDERR, "[FAIL] {$message}" . ($details ? ' ' . json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '') . PHP_EOL);
    exit(1);
}

try {
    nf_require_schema($pdo);
    $result = nf_expire_unpaid_orders($pdo);
    tg_assert(is_array($result), 'Le cron d expiration retourne bien un tableau');
    tg_assert(array_key_exists('expired_orders', $result), 'Le resultat contient expired_orders', $result);
    tg_assert(array_key_exists('released_stock', $result), 'Le resultat contient released_stock', $result);
    tg_assert(array_key_exists('released_coupons', $result), 'Le resultat contient released_coupons', $result);
    $invoicePdf = nf_simple_pdf(['NOURU test facture', 'Commande de verification']);
    tg_assert(str_starts_with($invoicePdf, '%PDF-1.4'), 'Le generateur PDF renvoie bien un PDF');
    echo json_encode(['success' => true, 'result' => $result], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL);
    exit(1);
}
