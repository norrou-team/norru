<?php
declare(strict_types=1);

/**
 * One-time migration extracted from API request paths.
 * Run from the app root: php scripts/migrations/002-runtime-schema-profile-push-vendor.php
 */
require_once dirname(__DIR__, 3) . '/style/admin/inc/config.php';

function table_exists(PDO $pdo, string $table): bool {
    $statement = $pdo->prepare('SHOW TABLES LIKE ?');
    $statement->execute([$table]);
    return (bool)$statement->fetchColumn();
}

function column_exists(PDO $pdo, string $table, string $column): bool {
    $statement = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
    $statement->execute([$column]);
    return (bool)$statement->fetchColumn();
}

function add_column_if_missing(PDO $pdo, string $table, string $column, string $definition): void {
    if (!table_exists($pdo, $table) || column_exists($pdo, $table, $column)) return;
    $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
}

$profileColumns = [
    'cust_firstname' => 'VARCHAR(120) NULL',
    'cust_lastname' => 'VARCHAR(120) NULL',
    'cust_b_name' => 'VARCHAR(191) NULL',
    'photo_profil' => 'VARCHAR(255) NULL',
    'delivery_country' => 'VARCHAR(120) NULL',
    'delivery_city' => 'VARCHAR(120) NULL',
    'delivery_commune' => 'VARCHAR(120) NULL',
    'delivery_quartier' => 'VARCHAR(120) NULL',
    'delivery_avenue' => 'VARCHAR(160) NULL',
    'delivery_number' => 'VARCHAR(60) NULL',
    'billing_country' => 'VARCHAR(120) NULL',
    'billing_city' => 'VARCHAR(120) NULL',
    'billing_commune' => 'VARCHAR(120) NULL',
    'billing_quartier' => 'VARCHAR(120) NULL',
    'billing_avenue' => 'VARCHAR(160) NULL',
    'billing_number' => 'VARCHAR(60) NULL',
    'push_enabled' => 'TINYINT(1) NOT NULL DEFAULT 1',
    'low_data_mode' => 'TINYINT(1) NOT NULL DEFAULT 1',
    'biometric_preference' => 'TINYINT(1) NOT NULL DEFAULT 0',
    'buyer_mode' => 'TINYINT(1) NOT NULL DEFAULT 0',
    'privacy_mode' => "VARCHAR(40) NULL DEFAULT 'standard'",
    'preferred_language' => "VARCHAR(20) NULL DEFAULT 'fr'",
    'preferred_currency' => "VARCHAR(12) NULL DEFAULT 'FC'",
    'account_status' => "VARCHAR(20) NOT NULL DEFAULT 'active'",
    'date_of_birth' => 'DATE NULL',
    'kyc_status' => "VARCHAR(40) NULL DEFAULT 'pending'",
    'identity_document_status' => "VARCHAR(40) NULL DEFAULT 'missing'",
];

foreach ($profileColumns as $column => $definition) {
    add_column_if_missing($pdo, 'tbl_customer', $column, $definition);
}

$pdo->exec('CREATE TABLE IF NOT EXISTS push_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(255) NOT NULL,
    platform VARCHAR(40) NULL,
    device_id VARCHAR(120) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_push_token (token),
    INDEX idx_push_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

add_column_if_missing($pdo, 'tbl_live_shares', 'share_text', 'TEXT NULL');
add_column_if_missing($pdo, 'tbl_boutique_country', 'is_active', 'TINYINT(1) NOT NULL DEFAULT 1');

$couponColumns = [
    'target_group' => "VARCHAR(40) NOT NULL DEFAULT 'all'",
    'discount_type' => 'VARCHAR(30) NULL',
    'min_order_amount' => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00',
    'start_date' => 'DATETIME NULL',
    'end_date' => 'DATETIME NULL',
    'is_automatic' => 'TINYINT(1) NOT NULL DEFAULT 0',
    'status' => 'TINYINT(1) NOT NULL DEFAULT 1',
];
foreach ($couponColumns as $column => $definition) {
    add_column_if_missing($pdo, 'tbl_coupons', $column, $definition);
}

$pdo->exec('CREATE TABLE IF NOT EXISTS tbl_coupon_products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    coupon_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY coupon_product_unique (coupon_id, product_id),
    INDEX (coupon_id),
    INDEX (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

echo json_encode([
    'success' => true,
    'migration' => basename(__FILE__),
    'profile_columns_checked' => count($profileColumns),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
