-- NOURU commerce guardrails: stock reservations, coupon/loyalty reservations, invoices and payment webhook idempotency.
-- Run with: php scripts/migrate-commerce-guardrails.php

CREATE TABLE IF NOT EXISTS nouru_order_reservations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  payment_id VARCHAR(64) NOT NULL,
  customer_id INT NOT NULL,
  boutique_id INT NULL,
  order_line_id INT NULL,
  product_id INT NOT NULL,
  reserved_qty INT NOT NULL DEFAULT 0,
  unit_price DECIMAL(16,2) NOT NULL DEFAULT 0,
  currency VARCHAR(10) NOT NULL DEFAULT 'CDF',
  status ENUM('reserved','consumed','released','expired') NOT NULL DEFAULT 'reserved',
  release_reason VARCHAR(120) NULL,
  reserved_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NOT NULL,
  consumed_at DATETIME NULL,
  released_at DATETIME NULL,
  metadata_json LONGTEXT NULL,
  KEY idx_nouru_order_reservation_payment (payment_id),
  KEY idx_nouru_order_reservation_status (status, expires_at),
  KEY idx_nouru_order_reservation_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_coupon_reservations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  payment_id VARCHAR(64) NOT NULL,
  coupon_id INT NOT NULL,
  customer_id INT NOT NULL,
  discount_amount DECIMAL(16,2) NOT NULL DEFAULT 0,
  status ENUM('reserved','consumed','released','expired') NOT NULL DEFAULT 'reserved',
  release_reason VARCHAR(120) NULL,
  reserved_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NOT NULL,
  consumed_at DATETIME NULL,
  released_at DATETIME NULL,
  metadata_json LONGTEXT NULL,
  UNIQUE KEY uq_nouru_coupon_reservation_payment (payment_id, coupon_id),
  KEY idx_nouru_coupon_reservation_status (status, expires_at),
  KEY idx_nouru_coupon_reservation_customer (customer_id, coupon_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_loyalty_point_reservations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  payment_id VARCHAR(64) NOT NULL,
  customer_id INT NOT NULL,
  boutique_id INT NOT NULL,
  reserved_points INT NOT NULL DEFAULT 0,
  discount_amount DECIMAL(16,2) NOT NULL DEFAULT 0,
  status ENUM('reserved','consumed','released','expired') NOT NULL DEFAULT 'reserved',
  release_reason VARCHAR(120) NULL,
  reserved_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NOT NULL,
  consumed_at DATETIME NULL,
  released_at DATETIME NULL,
  metadata_json LONGTEXT NULL,
  UNIQUE KEY uq_nouru_loyalty_payment_boutique (payment_id, boutique_id),
  KEY idx_nouru_loyalty_status (status, expires_at),
  KEY idx_nouru_loyalty_customer (customer_id, boutique_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_payment_invoices (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  payment_id VARCHAR(64) NOT NULL,
  invoice_number VARCHAR(64) NOT NULL,
  currency VARCHAR(10) NOT NULL DEFAULT 'CDF',
  total_amount DECIMAL(16,2) NOT NULL DEFAULT 0,
  pdf_path VARCHAR(255) NULL,
  payload_json LONGTEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_nouru_payment_invoice_payment (payment_id),
  UNIQUE KEY uq_nouru_payment_invoice_number (invoice_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE nouru_payment_intents
  ADD COLUMN IF NOT EXISTS last_webhook_event_id VARCHAR(120) NULL AFTER provider_reference,
  ADD COLUMN IF NOT EXISTS last_status_at DATETIME NULL AFTER paid_at,
  ADD COLUMN IF NOT EXISTS checkout_snapshot_json LONGTEXT NULL AFTER response_json;

ALTER TABLE nouru_payment_webhook_events
  ADD COLUMN IF NOT EXISTS processed_at DATETIME NULL;
