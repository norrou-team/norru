-- Livraison professionnelle : zones, délais, adresses enregistrées, expéditions par boutique.

-- 1) tbl_shipping_rules : l'identifiant n'était pas auto-incrémenté (plusieurs lignes à id = 0, modification impossible).
SET @n := (SELECT COALESCE(MAX(id), 0) FROM tbl_shipping_rules);
UPDATE tbl_shipping_rules SET id = (@n := @n + 1) WHERE id = 0;
ALTER TABLE tbl_shipping_rules ADD PRIMARY KEY (id);
ALTER TABLE tbl_shipping_rules MODIFY id INT UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE tbl_shipping_rules
  ADD COLUMN zone_scope VARCHAR(20) NULL AFTER country_id,
  ADD COLUMN zone_title VARCHAR(160) NULL AFTER zone_scope,
  ADD COLUMN delivery_mode VARCHAR(20) NOT NULL DEFAULT 'shop' AFTER rule_type,
  ADD COLUMN free_always TINYINT(1) NOT NULL DEFAULT 0 AFTER free_shipping_min,
  ADD COLUMN updated_at TIMESTAMP NULL DEFAULT NULL;

-- 2) Réglages de livraison par boutique
CREATE TABLE IF NOT EXISTS nouru_shop_delivery_settings (
  boutique_id INT NOT NULL PRIMARY KEY,
  delivery_enabled TINYINT(1) NOT NULL DEFAULT 1,
  pickup_enabled TINYINT(1) NOT NULL DEFAULT 1,
  prep_days_min INT NOT NULL DEFAULT 0,
  prep_days_max INT NOT NULL DEFAULT 0,
  free_shipping_min DECIMAL(12,2) NULL,
  free_shipping_currency VARCHAR(10) NOT NULL DEFAULT 'USD',
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3) Adresses enregistrées des clients
CREATE TABLE IF NOT EXISTS nouru_customer_addresses (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  label VARCHAR(60) NOT NULL DEFAULT 'Maison',
  recipient_name VARCHAR(160) NOT NULL DEFAULT '',
  phone VARCHAR(40) NOT NULL DEFAULT '',
  country VARCHAR(120) NOT NULL DEFAULT '',
  province VARCHAR(120) NOT NULL DEFAULT '',
  city VARCHAR(120) NOT NULL DEFAULT '',
  commune VARCHAR(120) NOT NULL DEFAULT '',
  quartier VARCHAR(120) NOT NULL DEFAULT '',
  avenue VARCHAR(160) NOT NULL DEFAULT '',
  number VARCHAR(30) NOT NULL DEFAULT '',
  landmark VARCHAR(255) NOT NULL DEFAULT '',
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  instructions VARCHAR(500) NOT NULL DEFAULT '',
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_nca_customer (customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4) Expéditions : une par commande boutique (tbl_payment_boutique)
CREATE TABLE IF NOT EXISTS nouru_shipments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  payment_id VARCHAR(64) NOT NULL,
  boutique_id INT NOT NULL,
  customer_id INT NOT NULL,
  delivery_type VARCHAR(32) NOT NULL DEFAULT 'HOME_DELIVERY',
  courier_type VARCHAR(20) NOT NULL DEFAULT 'shop',
  rule_id INT NULL,
  zone_label VARCHAR(255) NOT NULL DEFAULT '',
  zone_scope VARCHAR(20) NOT NULL DEFAULT '',
  amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  currency VARCHAR(10) NOT NULL DEFAULT 'CDF',
  is_free TINYINT(1) NOT NULL DEFAULT 0,
  eta_min_days INT NULL,
  eta_max_days INT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'PENDING_PAYMENT',
  recipient_name VARCHAR(160) NOT NULL DEFAULT '',
  recipient_phone VARCHAR(40) NOT NULL DEFAULT '',
  address_json LONGTEXT NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  handoff_token_hash CHAR(64) NULL,
  handoff_token_cipher TEXT NULL,
  handoff_expires_at DATETIME NULL,
  handed_at DATETIME NULL,
  handed_by INT NULL,
  courier_name VARCHAR(160) NULL,
  courier_phone VARCHAR(40) NULL,
  delivered_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_shipment_payment_boutique (payment_id, boutique_id),
  UNIQUE KEY uq_shipment_token (handoff_token_hash),
  KEY idx_shipment_boutique (boutique_id, status),
  KEY idx_shipment_customer (customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS nouru_shipment_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  shipment_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL,
  note VARCHAR(255) NOT NULL DEFAULT '',
  actor_type VARCHAR(20) NOT NULL DEFAULT 'system',
  actor_id INT NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_se_shipment (shipment_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
