-- SQL: create_tbl_live_events.sql
-- Creates a table to store live events (likes, reactions, shares, add-to-cart, buys, low-stock notices)

CREATE TABLE IF NOT EXISTS `tbl_live_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `live_id` BIGINT UNSIGNED NOT NULL,
  `cust_id` BIGINT UNSIGNED DEFAULT NULL,
  `event_type` VARCHAR(64) NOT NULL COMMENT 'reaction|activity|system',
  `event_action` VARCHAR(64) DEFAULT NULL COMMENT 'like|share|add_to_cart|buy|low_stock|reaction',
  `product_id` BIGINT UNSIGNED DEFAULT NULL,
  `payload` JSON DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_live` (`live_id`),
  KEY `idx_cust` (`cust_id`),
  KEY `idx_event_type` (`event_type`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
