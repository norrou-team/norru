-- SQL scaffold for tbl_coupons
-- MySQL / MariaDB compatible

CREATE TABLE IF NOT EXISTS `tbl_coupons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `coupon_code` VARCHAR(100) NOT NULL,
  `boutique_id` INT NULL DEFAULT NULL, -- NULL = global, otherwise boutique-specific
  `coupon_type` ENUM('percent','fixed') NOT NULL DEFAULT 'fixed',
  `discount_value` DECIMAL(10,2) NOT NULL DEFAULT 0.00, -- percent or fixed value depending on coupon_type
  `max_discount` DECIMAL(10,2) NULL DEFAULT NULL, -- ceiling on discount amount (NULL = no ceiling)
  `min_purchase` DECIMAL(10,2) NOT NULL DEFAULT 0.00, -- minimum subtotal required to apply coupon
  `max_uses` INT NULL DEFAULT NULL, -- NULL = unlimited
  `uses_count` INT NOT NULL DEFAULT 0, -- total times coupon has been used
  `max_uses_per_customer` INT NULL DEFAULT NULL,
  `applies_to` ENUM('all','products','categories') NOT NULL DEFAULT 'all',
  `target_ids` JSON NULL DEFAULT NULL, -- JSON array of product or category ids when applies_to != 'all'
  `stackable` TINYINT(1) NOT NULL DEFAULT 0, -- 1 = can be stacked with other coupons
  `combinable_with_points` TINYINT(1) NOT NULL DEFAULT 0, -- 1 = can combine with loyalty points
  `auto_apply` TINYINT(1) NOT NULL DEFAULT 0, -- 1 = coupon auto-applies when conditions met
  `description` TEXT NULL,
  `terms_conditions` TEXT NULL,
  `valid_from` DATETIME NULL DEFAULT NULL,
  `valid_until` DATETIME NULL DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by` INT NULL DEFAULT NULL, -- user id of vendor/admin who created
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_coupon_code` (`coupon_code`),
  KEY `idx_boutique_id` (`boutique_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Example inserts
-- INSERT INTO `tbl_coupons` (coupon_code, boutique_id, coupon_type, discount_value, min_purchase, auto_apply, description)
-- VALUES ('WELCOME10', NULL, 'percent', 10.00, 0.00, 0, '10% off site-wide for new customers');

-- Notes:
-- - `target_ids` should contain a JSON array of integers, e.g. '[1,23,45]'.
-- - When `applies_to` = 'products', the ids in `target_ids` are product IDs.
-- - When `applies_to` = 'categories', the ids are category IDs.
-- - Use `max_uses` and `max_uses_per_customer` to limit usages.
-- - `uses_count` should be incremented atomically when a coupon is committed at order finalization.
-- - `auto_apply` coupons should be looked up by boutique and matched against cart subtotals and items.

