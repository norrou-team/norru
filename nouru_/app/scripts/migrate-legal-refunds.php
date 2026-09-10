<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/style/admin/inc/config.php';

function column_exists(PDO $pdo, string $table, string $column): bool {
    $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
    $st->execute([$column]);
    return (bool)$st->fetchColumn();
}

function add_column(PDO $pdo, string $table, string $column, string $definition): void {
    if (column_exists($pdo, $table, $column)) return;
    $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
}

$pdo->exec("
    CREATE TABLE IF NOT EXISTS nouru_account_deletions (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      cust_id INT NOT NULL,
      email VARCHAR(191) NULL,
      phone VARCHAR(80) NULL,
      reason TEXT NULL,
      ip_address VARCHAR(80) NULL,
      user_agent TEXT NULL,
      requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      processed_at DATETIME NULL,
      INDEX idx_nouru_account_deletions_customer (cust_id),
      INDEX idx_nouru_account_deletions_requested (requested_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS nouru_return_requests (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      payment_id VARCHAR(64) NOT NULL,
      customer_id INT NOT NULL,
      boutique_id INT NULL,
      order_line_id INT NULL,
      product_id INT NULL,
      request_type ENUM('return','refund') NOT NULL DEFAULT 'return',
      status ENUM('requested','review','approved','rejected','completed','cancelled') NOT NULL DEFAULT 'requested',
      amount DECIMAL(16,2) NOT NULL DEFAULT 0,
      currency VARCHAR(10) NOT NULL DEFAULT 'CDF',
      reason TEXT NULL,
      evidence_json LONGTEXT NULL,
      decision_note TEXT NULL,
      requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      decided_at DATETIME NULL,
      completed_at DATETIME NULL,
      UNIQUE KEY uq_nouru_return_line_type (payment_id, customer_id, request_type, order_line_id),
      INDEX idx_nouru_return_payment (payment_id),
      INDEX idx_nouru_return_customer (customer_id, status),
      INDEX idx_nouru_return_boutique (boutique_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

add_column($pdo, 'tbl_customer', 'deleted_at', 'DATETIME NULL');
add_column($pdo, 'tbl_payment', 'refund_status', 'VARCHAR(40) NULL');
add_column($pdo, 'tbl_payment', 'return_status', 'VARCHAR(40) NULL');
add_column($pdo, 'tbl_payment', 'cod_confirmed_at', 'DATETIME NULL');
add_column($pdo, 'tbl_payment_boutique', 'refund_status', 'VARCHAR(40) NULL');
add_column($pdo, 'tbl_payment_boutique', 'return_status', 'VARCHAR(40) NULL');
add_column($pdo, 'tbl_payment_boutique', 'cod_confirmed_at', 'DATETIME NULL');

echo json_encode(['success' => true, 'migration' => 'legal-refunds'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;

