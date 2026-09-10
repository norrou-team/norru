<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/style/admin/inc/config.php';
require_once dirname(__DIR__) . '/api_php/_commerce_finance.php';

function fl_assert(bool $condition, string $message, array $details = []): void {
    if ($condition) {
        echo "[OK] {$message}" . PHP_EOL;
        return;
    }
    throw new RuntimeException($message . ($details ? ' ' . json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : ''));
}

$requiredTables = ['nouru_wallets', 'nouru_wallet_transactions'];
foreach ($requiredTables as $table) {
    fl_assert(nf_table_exists($pdo, $table), "Table comptable disponible: {$table}");
}

$customerId = 2147483000;
$currency = 'CDF';
$idempotencyKey = 'test:finance:pending:v1';

try {
    $pdo->beginTransaction();

    $first = nf_wallet_post(
        $pdo,
        $customerId,
        $currency,
        'affiliate_commission',
        'pending',
        0,
        1250,
        'test',
        'ledger',
        $idempotencyKey,
        'Test comptable réversible'
    );
    $second = nf_wallet_post(
        $pdo,
        $customerId,
        $currency,
        'affiliate_commission',
        'pending',
        0,
        1250,
        'test',
        'ledger',
        $idempotencyKey,
        'Test comptable réversible'
    );

    fl_assert((int)$first['id'] === (int)$second['id'], 'Une même clé idempotence ne crée pas de double écriture');
    $wallet = nf_wallet($pdo, $customerId, $currency);
    fl_assert((float)$wallet['pending_balance'] === 1250.0 && (float)$wallet['available_balance'] === 0.0, 'Une commission pending reste indisponible');
    $count = $pdo->query("SELECT COUNT(*) FROM nouru_wallet_transactions WHERE cust_id = {$customerId}")->fetchColumn();
    fl_assert((int)$count === 1, 'Le ledger ne contient qu une ligne pending');

    $settled = nf_wallet_post(
        $pdo,
        $customerId,
        $currency,
        'affiliate_commission',
        'available',
        1250,
        -1250,
        'test',
        'ledger',
        'test:finance:settle:v1',
        'Test passage disponible'
    );
    fl_assert((float)$settled['available_balance_after'] === 1250.0 && (float)$settled['pending_balance_after'] === 0.0, 'Le règlement transfère pending vers available');

    $reversed = nf_wallet_post(
        $pdo,
        $customerId,
        $currency,
        'affiliate_commission',
        'reversed',
        -1250,
        0,
        'test',
        'ledger',
        'test:finance:reverse:v1',
        'Test annulation'
    );
    fl_assert((float)$reversed['available_balance_after'] === 0.0 && (float)$reversed['pending_balance_after'] === 0.0, 'Une annulation restitue un solde nul');

    $rejected = false;
    try {
        nf_wallet_post(
            $pdo,
            $customerId,
            $currency,
            'withdrawal',
            'failed',
            -1,
            0,
            'test',
            'ledger',
            'test:finance:negative:v1'
        );
    } catch (Throwable $error) {
        $rejected = $error->getMessage() === 'wallet_insufficient_balance';
    }
    fl_assert($rejected, 'Un débit supérieur au solde est refusé');

    $pdo->rollBack();
    echo json_encode(['success' => true, 'rolled_back' => true], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, json_encode(['success' => false, 'error' => $error->getMessage()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL);
    exit(1);
}
