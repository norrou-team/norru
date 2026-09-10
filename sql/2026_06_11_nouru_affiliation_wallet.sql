-- NOURU affiliation, influence, coupons, wallet and payment ledger.
-- Additive migration: affiliate levels are statuses attached to tbl_customer,
-- never new account types.

CREATE TABLE IF NOT EXISTS nouru_affiliate_profiles (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  cust_id INT NOT NULL,
  affiliate_code VARCHAR(32) NOT NULL,
  level ENUM('affiliate','ambassador','influencer') NOT NULL DEFAULT 'affiliate',
  status ENUM('active','suspended','pending_review') NOT NULL DEFAULT 'active',
  identity_verified TINYINT(1) NOT NULL DEFAULT 0,
  verified_at DATETIME NULL,
  total_clicks BIGINT UNSIGNED NOT NULL DEFAULT 0,
  total_sales BIGINT UNSIGNED NOT NULL DEFAULT 0,
  total_revenue DECIMAL(18,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_affiliate_customer (cust_id),
  UNIQUE KEY uq_affiliate_code (affiliate_code),
  KEY idx_affiliate_level_status (level, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_affiliate_shop_memberships (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  affiliate_cust_id INT NOT NULL,
  boutique_id INT NOT NULL,
  role ENUM('affiliate','ambassador') NOT NULL DEFAULT 'affiliate',
  status ENUM('invited','active','suspended','declined') NOT NULL DEFAULT 'active',
  commission_rate DECIMAL(7,4) NOT NULL DEFAULT 5.0000,
  invited_by INT NULL,
  promoted_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_affiliate_shop (affiliate_cust_id, boutique_id),
  KEY idx_shop_membership (boutique_id, role, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_affiliate_product_rates (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  boutique_id INT NOT NULL,
  product_id INT NOT NULL,
  commission_rate DECIMAL(7,4) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_product_rate (boutique_id, product_id),
  KEY idx_product_rate_active (product_id, active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_affiliate_clicks (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  affiliate_cust_id INT NOT NULL,
  affiliate_code VARCHAR(32) NOT NULL,
  visitor_cust_id INT NULL,
  boutique_id INT NULL,
  product_id INT NULL,
  session_key VARCHAR(128) NOT NULL,
  ip_hash CHAR(64) NULL,
  user_agent_hash CHAR(64) NULL,
  referrer VARCHAR(500) NULL,
  converted_payment_id VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_click_affiliate_date (affiliate_cust_id, created_at),
  KEY idx_click_product_date (product_id, created_at),
  KEY idx_click_session (session_key, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_affiliate_attributions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id INT NOT NULL,
  affiliate_cust_id INT NOT NULL,
  affiliate_code VARCHAR(32) NOT NULL,
  boutique_id INT NULL,
  product_id INT NULL,
  click_id BIGINT UNSIGNED NULL,
  attribution_token CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  consumed_payment_id VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_attribution_token (attribution_token),
  KEY idx_attribution_customer (customer_id, expires_at),
  KEY idx_attribution_affiliate (affiliate_cust_id, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_affiliate_commissions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  affiliate_cust_id INT NOT NULL,
  boutique_id INT NOT NULL,
  product_id INT NULL,
  order_id BIGINT NULL,
  payment_id VARCHAR(255) NOT NULL,
  coupon_id INT NULL,
  source ENUM('link','coupon','live','manual') NOT NULL DEFAULT 'link',
  order_amount DECIMAL(18,2) NOT NULL,
  commission_rate DECIMAL(7,4) NOT NULL,
  commission_amount DECIMAL(18,2) NOT NULL,
  currency VARCHAR(12) NOT NULL DEFAULT 'CDF',
  status ENUM('pending','available','reversed','paid') NOT NULL DEFAULT 'pending',
  available_at DATETIME NULL,
  reversed_at DATETIME NULL,
  reversal_reason VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_commission_once (payment_id, affiliate_cust_id, boutique_id),
  KEY idx_commission_affiliate_status (affiliate_cust_id, status, created_at),
  KEY idx_commission_payment (payment_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_wallets (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  cust_id INT NOT NULL,
  currency VARCHAR(12) NOT NULL DEFAULT 'CDF',
  available_balance DECIMAL(18,2) NOT NULL DEFAULT 0,
  pending_balance DECIMAL(18,2) NOT NULL DEFAULT 0,
  lifetime_credit DECIMAL(18,2) NOT NULL DEFAULT 0,
  locked TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_wallet_customer_currency (cust_id, currency)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_wallet_transactions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  wallet_id BIGINT UNSIGNED NOT NULL,
  cust_id INT NOT NULL,
  transaction_type ENUM('affiliate_commission','vendor_revenue','refund','cashback','bonus','withdrawal','adjustment') NOT NULL,
  status ENUM('pending','available','completed','reversed','failed') NOT NULL,
  available_delta DECIMAL(18,2) NOT NULL DEFAULT 0,
  pending_delta DECIMAL(18,2) NOT NULL DEFAULT 0,
  available_balance_after DECIMAL(18,2) NOT NULL DEFAULT 0,
  pending_balance_after DECIMAL(18,2) NOT NULL DEFAULT 0,
  currency VARCHAR(12) NOT NULL DEFAULT 'CDF',
  reference_type VARCHAR(50) NOT NULL,
  reference_id VARCHAR(255) NOT NULL,
  idempotency_key VARCHAR(190) NOT NULL,
  description VARCHAR(255) NULL,
  metadata_json LONGTEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_wallet_idempotency (idempotency_key),
  KEY idx_wallet_history (cust_id, created_at),
  KEY idx_wallet_reference (reference_type, reference_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_wallet_withdrawals (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  cust_id INT NOT NULL,
  wallet_id BIGINT UNSIGNED NOT NULL,
  provider ENUM('mpesa','airtel_money','orange_money') NOT NULL,
  phone VARCHAR(40) NOT NULL,
  amount DECIMAL(18,2) NOT NULL,
  fee_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
  currency VARCHAR(12) NOT NULL DEFAULT 'CDF',
  status ENUM('pending','approved','processing','paid','rejected','failed') NOT NULL DEFAULT 'pending',
  provider_reference VARCHAR(190) NULL,
  rejection_reason VARCHAR(255) NULL,
  reviewed_by INT NULL,
  reviewed_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_withdrawal_customer (cust_id, status, created_at),
  KEY idx_withdrawal_review (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_coupon_extensions (
  coupon_id INT NOT NULL,
  coupon_category ENUM('public','live','influencer','personalized') NOT NULL DEFAULT 'public',
  affiliate_cust_id INT NULL,
  live_id INT NULL,
  target_customer_id INT NULL,
  target_segment VARCHAR(80) NULL,
  affiliate_commission_rate DECIMAL(7,4) NULL,
  live_quantity_limit INT NULL,
  metadata_json LONGTEXT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (coupon_id),
  KEY idx_coupon_category (coupon_category, live_id),
  KEY idx_coupon_influencer (affiliate_cust_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_payment_intents (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  intent_ref VARCHAR(64) NOT NULL,
  public_token CHAR(64) NOT NULL,
  customer_id INT NOT NULL,
  payment_id VARCHAR(255) NOT NULL,
  provider ENUM('maxicash','flutterwave') NOT NULL,
  payment_method VARCHAR(40) NOT NULL,
  phone VARCHAR(40) NULL,
  amount DECIMAL(18,2) NOT NULL,
  currency VARCHAR(12) NOT NULL,
  status ENUM('created','pending','successful','failed','cancelled','refunded') NOT NULL DEFAULT 'created',
  provider_reference VARCHAR(190) NULL,
  checkout_url TEXT NULL,
  request_json LONGTEXT NULL,
  response_json LONGTEXT NULL,
  expires_at DATETIME NULL,
  paid_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_payment_intent_ref (intent_ref),
  UNIQUE KEY uq_payment_public_token (public_token),
  KEY idx_payment_order (payment_id, status),
  KEY idx_payment_customer (customer_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_payment_webhook_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  provider VARCHAR(30) NOT NULL,
  event_id VARCHAR(190) NOT NULL,
  event_type VARCHAR(100) NULL,
  signature_valid TINYINT(1) NOT NULL DEFAULT 0,
  payload_hash CHAR(64) NOT NULL,
  payload_json LONGTEXT NOT NULL,
  processed_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_provider_event (provider, event_id),
  KEY idx_webhook_processed (provider, processed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_finance_audit_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  actor_cust_id INT NULL,
  action VARCHAR(100) NOT NULL,
  entity_type VARCHAR(50) NOT NULL,
  entity_id VARCHAR(190) NULL,
  ip_hash CHAR(64) NULL,
  details_json LONGTEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_finance_audit_actor (actor_cust_id, created_at),
  KEY idx_finance_audit_entity (entity_type, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
