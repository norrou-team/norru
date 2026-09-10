ALTER TABLE tbl_payment
  ADD COLUMN IF NOT EXISTS delivery_type VARCHAR(32) NOT NULL DEFAULT 'HOME_DELIVERY',
  ADD COLUMN IF NOT EXISTS pickup_status VARCHAR(32) NULL,
  ADD COLUMN IF NOT EXISTS pickup_ready_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS pickup_arrived_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS pickup_confirmed_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS pickup_boutique_id INT NULL,
  ADD COLUMN IF NOT EXISTS pickup_validated_by INT NULL,
  ADD COLUMN IF NOT EXISTS pickup_qr_public_id VARCHAR(64) NULL;

ALTER TABLE tbl_payment_boutique
  ADD COLUMN IF NOT EXISTS delivery_type VARCHAR(32) NOT NULL DEFAULT 'HOME_DELIVERY',
  ADD COLUMN IF NOT EXISTS pickup_status VARCHAR(32) NULL,
  ADD COLUMN IF NOT EXISTS pickup_ready_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS pickup_arrived_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS pickup_confirmed_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS pickup_validated_by INT NULL;

CREATE TABLE IF NOT EXISTS nouru_store_pickups (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  payment_id VARCHAR(64) NOT NULL,
  customer_id INT NOT NULL,
  boutique_id INT NOT NULL,
  delivery_type VARCHAR(32) NOT NULL DEFAULT 'STORE_PICKUP',
  status ENUM('pending_payment','paid','ready','client_arrived','confirmed','completed','cancelled','expired') NOT NULL DEFAULT 'pending_payment',
  public_id VARCHAR(64) NOT NULL,
  token_hash VARCHAR(255) NOT NULL,
  code_hash VARCHAR(255) NOT NULL,
  code_cipher TEXT NULL,
  expires_at DATETIME NOT NULL,
  ready_at DATETIME NULL,
  arrived_at DATETIME NULL,
  confirmed_at DATETIME NULL,
  validated_by INT NULL,
  attempts INT NOT NULL DEFAULT 0,
  last_attempt_at DATETIME NULL,
  store_name VARCHAR(255) NULL,
  store_address TEXT NULL,
  store_phone VARCHAR(80) NULL,
  payload_json LONGTEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_nouru_pickup_payment_boutique (payment_id, boutique_id),
  UNIQUE KEY uq_nouru_pickup_public_id (public_id),
  KEY idx_nouru_pickup_customer_status (customer_id, status),
  KEY idx_nouru_pickup_boutique_status (boutique_id, status),
  KEY idx_nouru_pickup_expiry (status, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_store_pickup_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  pickup_id BIGINT UNSIGNED NOT NULL,
  payment_id VARCHAR(64) NOT NULL,
  boutique_id INT NOT NULL,
  actor_cust_id INT NULL,
  event_type VARCHAR(80) NOT NULL,
  details_json LONGTEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_nouru_pickup_event_pickup (pickup_id),
  KEY idx_nouru_pickup_event_payment (payment_id),
  KEY idx_nouru_pickup_event_boutique (boutique_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


ALTER TABLE nouru_store_pickups ADD COLUMN IF NOT EXISTS token_cipher TEXT NULL AFTER code_hash;
