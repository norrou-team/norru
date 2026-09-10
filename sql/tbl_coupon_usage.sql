-- SQL scaffold for tbl_coupon_usage
-- MySQL / MariaDB compatible

CREATE TABLE IF NOT EXISTS `tbl_coupon_usage` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `coupon_id` INT NOT NULL,
  `customer_id` INT NULL DEFAULT NULL,
  `order_id` VARCHAR(100) NULL DEFAULT NULL,
  `boutique_id` INT NULL DEFAULT NULL,
  `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `order_total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `used_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_coupon_id` (`coupon_id`),
  KEY `idx_customer_id` (`customer_id`),
  KEY `idx_order_id` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notes:
-- - `order_id` is a flexible field storing your internal payment/order reference (e.g., payment_id or order number).
-- - Make sure application increments `tbl_coupons.uses_count` atomically (see commitCouponUsageAtomic()).
-- - Consider adding foreign keys if your schema uses strict FK enforcement.
