<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/style/admin/inc/config.php';

$statements = [
    "ALTER TABLE tbl_payment MODIFY paid_amount DECIMAL(16,2) NOT NULL DEFAULT 0",
    "ALTER TABLE tbl_payment_boutique MODIFY paid_amount DECIMAL(16,2) NOT NULL DEFAULT 0",
];

foreach ($statements as $sql) {
    try {
        $pdo->exec($sql);
        echo "OK: $sql\n";
    } catch (Throwable $e) {
        echo "SKIP: $sql => " . $e->getMessage() . "\n";
    }
}

