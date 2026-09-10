ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS cust_firstname VARCHAR(120) NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS cust_lastname VARCHAR(120) NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS cust_b_name VARCHAR(191) NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS photo_profil VARCHAR(255) NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS delivery_country VARCHAR(120) NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS delivery_city VARCHAR(120) NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS delivery_commune VARCHAR(120) NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS delivery_quartier VARCHAR(120) NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS delivery_avenue VARCHAR(160) NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS delivery_number VARCHAR(60) NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS billing_country VARCHAR(120) NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS billing_city VARCHAR(120) NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS billing_commune VARCHAR(120) NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS billing_quartier VARCHAR(120) NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS billing_avenue VARCHAR(160) NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS billing_number VARCHAR(60) NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS push_enabled TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS low_data_mode TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS biometric_preference TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS buyer_mode TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS privacy_mode VARCHAR(40) NULL DEFAULT 'standard';
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS preferred_language VARCHAR(20) NULL DEFAULT 'fr';
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS preferred_currency VARCHAR(12) NULL DEFAULT 'FC';
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS account_status VARCHAR(20) NOT NULL DEFAULT 'active';
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS date_of_birth DATE NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS kyc_status VARCHAR(40) NULL DEFAULT 'pending';
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS identity_document_status VARCHAR(40) NULL DEFAULT 'missing';
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS email_verified TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS phone_verified TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS verification_code VARCHAR(255) NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS verification_code_created_at DATETIME NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS verification_code_expires_at DATETIME NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS verification_attempts INT NOT NULL DEFAULT 0;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS verification_resend_count INT NOT NULL DEFAULT 0;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS verification_resend_window_start DATETIME NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS auth_methods TEXT NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS last_login_at DATETIME NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS google_id VARCHAR(191) NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS facebook_id VARCHAR(191) NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS apple_id VARCHAR(191) NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS auth_provider VARCHAR(32) NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS avatar TEXT NULL;
ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS last_login DATETIME NULL;

ALTER TABLE tbl_live_shares ADD COLUMN IF NOT EXISTS share_text TEXT NULL;
ALTER TABLE tbl_boutique_country ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1;

ALTER TABLE tbl_coupons ADD COLUMN IF NOT EXISTS target_group VARCHAR(40) NOT NULL DEFAULT 'all';
ALTER TABLE tbl_coupons ADD COLUMN IF NOT EXISTS discount_type VARCHAR(30) NULL;
ALTER TABLE tbl_coupons ADD COLUMN IF NOT EXISTS min_order_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00;
ALTER TABLE tbl_coupons ADD COLUMN IF NOT EXISTS start_date DATETIME NULL;
ALTER TABLE tbl_coupons ADD COLUMN IF NOT EXISTS end_date DATETIME NULL;
ALTER TABLE tbl_coupons ADD COLUMN IF NOT EXISTS is_automatic TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE tbl_coupons ADD COLUMN IF NOT EXISTS status TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE tbl_coupons ADD COLUMN IF NOT EXISTS per_user_limit INT NULL;
ALTER TABLE tbl_coupons ADD COLUMN IF NOT EXISTS usage_limit INT NULL;

CREATE TABLE IF NOT EXISTS tbl_coupon_products (
	id INT AUTO_INCREMENT PRIMARY KEY,
	coupon_id INT NOT NULL,
	product_id INT NOT NULL,
	created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
	UNIQUE KEY coupon_product_unique (coupon_id, product_id),
	INDEX idx_coupon_products_coupon (coupon_id),
	INDEX idx_coupon_products_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_auth_identities (
	id BIGINT AUTO_INCREMENT PRIMARY KEY,
	cust_id INT NOT NULL,
	provider VARCHAR(32) NOT NULL,
	provider_user_id VARCHAR(191) NULL,
	email VARCHAR(191) NULL,
	phone VARCHAR(60) NULL,
	photo_url TEXT NULL,
	profile_json TEXT NULL,
	verified_email TINYINT(1) NOT NULL DEFAULT 0,
	verified_phone TINYINT(1) NOT NULL DEFAULT 0,
	created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
	updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	UNIQUE KEY uniq_provider_user (provider, provider_user_id),
	INDEX idx_identity_customer (cust_id),
	INDEX idx_identity_email (email),
	INDEX idx_identity_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_phone_otps (
	id BIGINT AUTO_INCREMENT PRIMARY KEY,
	phone VARCHAR(60) NOT NULL,
	cust_id INT NULL,
	code_hash VARCHAR(128) NOT NULL,
	expires_at DATETIME NOT NULL,
	attempts INT NOT NULL DEFAULT 0,
	used_at DATETIME NULL,
	created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
	INDEX idx_phone_active (phone, used_at, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_email_verifications (
	id BIGINT AUTO_INCREMENT PRIMARY KEY,
	cust_id INT NOT NULL,
	email VARCHAR(191) NOT NULL,
	token_hash VARCHAR(128) NOT NULL,
	expires_at DATETIME NOT NULL,
	attempts INT NOT NULL DEFAULT 0,
	used_at DATETIME NULL,
	created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
	INDEX idx_email_token (token_hash),
	INDEX idx_email_customer (cust_id, email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_boutique_types (
	boutique_id INT NOT NULL,
	type_boutique_id INT NOT NULL,
	created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY (boutique_id, type_boutique_id),
	INDEX idx_nbt_type (type_boutique_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_email_otps (
	id BIGINT AUTO_INCREMENT PRIMARY KEY,
	email VARCHAR(191) NOT NULL,
	cust_id INT NULL,
	code_hash VARCHAR(128) NOT NULL,
	expires_at DATETIME NOT NULL,
	attempts INT NOT NULL DEFAULT 0,
	used_at DATETIME NULL,
	created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
	INDEX idx_email_otp_active (email, used_at, expires_at),
	INDEX idx_email_otp_customer (cust_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_sensitive_otps (
	id BIGINT AUTO_INCREMENT PRIMARY KEY,
	cust_id INT NOT NULL,
	channel VARCHAR(20) NOT NULL,
	target VARCHAR(191) NOT NULL,
	purpose VARCHAR(64) NOT NULL,
	code_hash VARCHAR(128) NOT NULL,
	expires_at DATETIME NOT NULL,
	attempts INT NOT NULL DEFAULT 0,
	used_at DATETIME NULL,
	created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
	INDEX idx_sensitive_customer (cust_id, purpose, used_at, expires_at),
	INDEX idx_sensitive_target (target, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_login_history (
	id BIGINT AUTO_INCREMENT PRIMARY KEY,
	cust_id INT NOT NULL,
	session_id VARCHAR(128) NOT NULL,
	method VARCHAR(32) NOT NULL,
	device_label VARCHAR(160) NULL,
	ip_address VARCHAR(80) NULL,
	user_agent TEXT NULL,
	created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
	last_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
	INDEX idx_login_customer (cust_id, created_at),
	INDEX idx_login_session (session_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tbl_user_sessions (
	session_id VARCHAR(128) PRIMARY KEY,
	cust_id INT NOT NULL,
	device_id VARCHAR(191) NULL,
	device_name VARCHAR(191) NULL,
	os VARCHAR(80) NULL,
	ip_address VARCHAR(80) NULL,
	access_token TEXT NULL,
	refresh_token TEXT NULL,
	access_token_hash VARCHAR(128) NULL,
	refresh_token_hash VARCHAR(128) NULL,
	refresh_expires_at DATETIME NOT NULL,
	created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
	last_activity DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
	revoked_at DATETIME NULL,
	is_active TINYINT(1) NOT NULL DEFAULT 1,
	INDEX idx_sessions_customer (cust_id, is_active),
	INDEX idx_sessions_device (device_id),
	INDEX idx_sessions_refresh (refresh_token_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tbl_auth_logs (
	log_id BIGINT AUTO_INCREMENT PRIMARY KEY,
	cust_id INT NULL,
	action VARCHAR(64) NOT NULL,
	provider VARCHAR(32) NULL,
	ip VARCHAR(80) NULL,
	device_id VARCHAR(191) NULL,
	account_key VARCHAR(191) NULL,
	country VARCHAR(80) NULL,
	device VARCHAR(191) NULL,
	status VARCHAR(32) NOT NULL,
	details TEXT NULL,
	created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
	INDEX idx_auth_logs_customer (cust_id, created_at),
	INDEX idx_auth_logs_ip_action (ip, action, created_at),
	INDEX idx_auth_logs_device_action (device_id, action, created_at),
	INDEX idx_auth_logs_account_action (account_key, action, created_at),
	INDEX idx_auth_logs_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE tbl_auth_logs ADD COLUMN IF NOT EXISTS device_id VARCHAR(191) NULL;
ALTER TABLE tbl_auth_logs ADD COLUMN IF NOT EXISTS account_key VARCHAR(191) NULL;

CREATE TABLE IF NOT EXISTS tbl_token_blacklist (
	token_hash VARCHAR(128) PRIMARY KEY,
	token_type VARCHAR(32) NOT NULL DEFAULT 'refresh',
	cust_id INT NULL,
	session_id VARCHAR(128) NULL,
	reason VARCHAR(120) NULL,
	expires_at DATETIME NOT NULL,
	created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
	INDEX idx_token_blacklist_customer (cust_id, created_at),
	INDEX idx_token_blacklist_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_password_resets (
	id INT AUTO_INCREMENT PRIMARY KEY,
	cust_id INT NOT NULL,
	token_hash VARCHAR(128) NOT NULL,
	expires_at DATETIME NOT NULL,
	used_at DATETIME NULL,
	created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
	INDEX idx_password_reset_token_hash (token_hash),
	INDEX idx_password_reset_customer (cust_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE nouru_live_events ADD COLUMN IF NOT EXISTS moderation_enabled TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE nouru_live_events ADD COLUMN IF NOT EXISTS allow_comments TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE nouru_live_events ADD COLUMN IF NOT EXISTS allow_reactions TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE nouru_live_events ADD COLUMN IF NOT EXISTS allow_video_guests TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE nouru_live_events ADD COLUMN IF NOT EXISTS coupons_enabled TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE nouru_live_events ADD COLUMN IF NOT EXISTS flash_promotions_enabled TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE nouru_live_events ADD COLUMN IF NOT EXISTS auto_recording TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE nouru_live_events ADD COLUMN IF NOT EXISTS low_data_mode TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE nouru_live_events ADD COLUMN IF NOT EXISTS stream_quality VARCHAR(24) NOT NULL DEFAULT 'adaptive';

ALTER TABLE nouru_live_products ADD COLUMN IF NOT EXISTS price_live DECIMAL(12,2) NULL;
ALTER TABLE nouru_live_products ADD COLUMN IF NOT EXISTS stock_live INT NULL;

ALTER TABLE nouru_live_comments ADD COLUMN IF NOT EXISTS user_id INT NOT NULL DEFAULT 0;
ALTER TABLE nouru_live_comments ADD COLUMN IF NOT EXISTS message TEXT NULL;
ALTER TABLE nouru_live_comments ADD COLUMN IF NOT EXISTS status ENUM('visible','deleted','spam','banned') NOT NULL DEFAULT 'visible';

ALTER TABLE nouru_live_interventions ADD COLUMN IF NOT EXISTS requester_user_id INT NOT NULL DEFAULT 0;
ALTER TABLE nouru_live_interventions ADD COLUMN IF NOT EXISTS status VARCHAR(24) NOT NULL DEFAULT 'pending';
ALTER TABLE nouru_live_interventions ADD COLUMN IF NOT EXISTS created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE nouru_live_interventions ADD COLUMN IF NOT EXISTS updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE nouru_live_interventions MODIFY COLUMN status ENUM('pending','waiting','accepted','refused','removed') NOT NULL DEFAULT 'pending';