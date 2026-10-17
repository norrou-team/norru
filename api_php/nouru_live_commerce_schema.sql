-- Nouru Live Commerce schema
-- Execute this once in MySQL, or let api_live_commerce.php create the tables lazily.

CREATE TABLE IF NOT EXISTS nouru_live_events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  boutique_id INT NOT NULL,
  owner_customer_id INT NOT NULL,
  title VARCHAR(160) NOT NULL,
  description TEXT NULL,
  category VARCHAR(120) NULL,
  cover_url TEXT NULL,
  visibility ENUM('public','private') NOT NULL DEFAULT 'public',
  status ENUM('draft','scheduled','live','ended','cancelled') NOT NULL DEFAULT 'draft',
  scheduled_start DATETIME NULL,
  estimated_duration_minutes INT NOT NULL DEFAULT 45,
  started_at DATETIME NULL,
  ended_at DATETIME NULL,
  stream_provider VARCHAR(40) NOT NULL DEFAULT 'livekit',
  stream_room VARCHAR(120) NULL,
  stream_url TEXT NULL,
  playback_url TEXT NULL,
  ingest_url TEXT NULL,
  stream_key_hash VARCHAR(128) NULL,
  replay_url TEXT NULL,
  record_replay TINYINT(1) NOT NULL DEFAULT 1,
  notify_followers TINYINT(1) NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  pinned_product_id INT NULL,
  moderation_enabled TINYINT(1) NOT NULL DEFAULT 1,
  allow_comments TINYINT(1) NOT NULL DEFAULT 1,
  allow_reactions TINYINT(1) NOT NULL DEFAULT 1,
  allow_video_guests TINYINT(1) NOT NULL DEFAULT 1,
  coupons_enabled TINYINT(1) NOT NULL DEFAULT 1,
  flash_promotions_enabled TINYINT(1) NOT NULL DEFAULT 1,
  auto_recording TINYINT(1) NOT NULL DEFAULT 1,
  low_data_mode TINYINT(1) NOT NULL DEFAULT 0,
  stream_quality VARCHAR(24) NOT NULL DEFAULT 'adaptive',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_live_status (status, is_active),
  INDEX idx_live_boutique (boutique_id, status),
  INDEX idx_live_schedule (scheduled_start)
);

CREATE TABLE IF NOT EXISTS nouru_live_products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  live_id INT NOT NULL,
  product_id INT NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  price_live DECIMAL(12,2) NULL,
  stock_live INT NULL,
  promo_price DECIMAL(12,2) NULL,
  coupon_code VARCHAR(60) NULL,
  is_pinned TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_live_product (live_id, product_id),
  INDEX idx_live_products_live (live_id)
);

CREATE TABLE IF NOT EXISTS nouru_live_product_variants (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  live_product_id INT NOT NULL,
  live_id INT NOT NULL,
  product_id INT NOT NULL,
  color_id INT NOT NULL DEFAULT 0,
  size_id INT NOT NULL DEFAULT 0,
  stock_live INT NULL,
  price_live DECIMAL(12,2) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_live_variant (live_product_id, color_id, size_id),
  INDEX idx_live_variant_live (live_id, product_id, active)
);

CREATE TABLE IF NOT EXISTS nouru_live_comments (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  live_id INT NOT NULL,
  user_id INT NOT NULL,
  message TEXT NOT NULL,
  status ENUM('visible','deleted','spam','banned') NOT NULL DEFAULT 'visible',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_live_comments_live (live_id, status, created_at)
);

CREATE TABLE IF NOT EXISTS nouru_live_reactions (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  live_id INT NOT NULL,
  user_id INT NULL,
  reaction VARCHAR(32) NOT NULL DEFAULT 'like',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_live_reactions_live (live_id, reaction, created_at)
);

CREATE TABLE IF NOT EXISTS nouru_live_viewers (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  live_id INT NOT NULL,
  session_key VARCHAR(120) NOT NULL,
  user_id INT NULL,
  joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_seen DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  left_at DATETIME NULL,
  UNIQUE KEY uniq_live_session (live_id, session_key),
  INDEX idx_live_viewers_live (live_id, last_seen)
);

CREATE TABLE IF NOT EXISTS nouru_live_moderation (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  live_id INT NOT NULL,
  target_user_id INT NOT NULL,
  moderator_user_id INT NOT NULL,
  action ENUM('ban','unban','delete_message') NOT NULL,
  reason VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_live_mod_live (live_id, target_user_id)
);

CREATE TABLE IF NOT EXISTS nouru_live_interventions (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  live_id INT NOT NULL,
  requester_user_id INT NOT NULL,
  status ENUM('pending','waiting','accepted','refused','removed') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_live_interventions_live (live_id, status, updated_at),
  INDEX idx_live_interventions_user (requester_user_id, live_id)
);

CREATE TABLE IF NOT EXISTS nouru_live_activity (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  live_id INT NOT NULL,
  user_id INT NULL,
  event_type VARCHAR(40) NOT NULL,
  product_id INT NULL,
  value DECIMAL(12,2) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_live_activity_live (live_id, event_type, created_at)
);

CREATE TABLE IF NOT EXISTS nouru_live_clips (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  live_id INT NOT NULL,
  creator_user_id INT NULL,
  title VARCHAR(160) NOT NULL,
  clip_url TEXT NULL,
  replay_url TEXT NULL,
  start_offset_seconds INT NOT NULL DEFAULT 0,
  duration_seconds INT NOT NULL DEFAULT 30,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_live_clips_live (live_id, created_at)
);

CREATE TABLE IF NOT EXISTS nouru_live_flash_drops (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  live_id INT NOT NULL,
  product_id INT NULL,
  coupon_code VARCHAR(60) NULL,
  discount_label VARCHAR(80) NOT NULL DEFAULT 'DROP LIVE',
  starts_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ends_at DATETIME NULL,
  status ENUM('scheduled','active','ended') NOT NULL DEFAULT 'active',
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_live_drops_live (live_id, status, ends_at)
);

CREATE TABLE IF NOT EXISTS nouru_live_effects (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  live_id INT NOT NULL,
  user_id INT NULL,
  effect_type VARCHAR(40) NOT NULL,
  effect_key VARCHAR(80) NOT NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  payload TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_live_effects_live (live_id, effect_type, created_at)
);
