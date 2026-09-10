-- NOURU Smart Home & Recommendation Engine
-- Compatible MySQL 5.7+ / MariaDB 10.3+

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS nouru_user_interest_profiles (
  cust_id INT NOT NULL,
  profile_level ENUM('new','active') NOT NULL DEFAULT 'new',
  signal_count INT NOT NULL DEFAULT 0,
  preferred_categories LONGTEXT NULL,
  preferred_shops LONGTEXT NULL,
  preferred_brands LONGTEXT NULL,
  preferred_search_terms LONGTEXT NULL,
  preferred_price_band VARCHAR(40) NULL,
  min_price DECIMAL(14,2) NULL,
  max_price DECIMAL(14,2) NULL,
  average_order_value DECIMAL(14,2) NULL,
  purchase_frequency DECIMAL(10,4) NOT NULL DEFAULT 0,
  live_affinity DECIMAL(10,4) NOT NULL DEFAULT 0,
  abandonment_risk DECIMAL(10,4) NOT NULL DEFAULT 0,
  country VARCHAR(100) NULL,
  province VARCHAR(120) NULL,
  city VARCHAR(120) NULL,
  profile_version INT NOT NULL DEFAULT 1,
  last_computed_at DATETIME NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (cust_id),
  KEY idx_interest_updated (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_home_payload_cache (
  cache_key VARCHAR(191) NOT NULL,
  cust_id INT NULL,
  session_key VARCHAR(128) NOT NULL,
  payload_json MEDIUMTEXT NOT NULL,
  model_version VARCHAR(64) NOT NULL DEFAULT 'hybrid-v2',
  expires_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (cache_key),
  KEY idx_home_cache_customer (cust_id, expires_at),
  KEY idx_home_cache_session (session_key, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_user_product_scores (
  cust_id INT NOT NULL,
  product_id INT NOT NULL,
  behavioral_score DECIMAL(14,6) NOT NULL DEFAULT 0,
  content_score DECIMAL(14,6) NOT NULL DEFAULT 0,
  collaborative_score DECIMAL(14,6) NOT NULL DEFAULT 0,
  geographic_score DECIMAL(14,6) NOT NULL DEFAULT 0,
  predictive_score DECIMAL(14,6) NOT NULL DEFAULT 0,
  final_score DECIMAL(14,6) NOT NULL DEFAULT 0,
  reasons LONGTEXT NULL,
  model_version VARCHAR(64) NOT NULL DEFAULT 'hybrid-v2',
  expires_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (cust_id, product_id),
  KEY idx_user_product_rank (cust_id, final_score),
  KEY idx_user_product_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_product_similarity (
  product_id INT NOT NULL,
  similar_product_id INT NOT NULL,
  content_score DECIMAL(14,6) NOT NULL DEFAULT 0,
  collaborative_score DECIMAL(14,6) NOT NULL DEFAULT 0,
  combined_score DECIMAL(14,6) NOT NULL DEFAULT 0,
  model_version VARCHAR(64) NOT NULL DEFAULT 'hybrid-v2',
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (product_id, similar_product_id),
  KEY idx_similarity_rank (product_id, combined_score)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_recommendation_jobs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  job_type VARCHAR(64) NOT NULL,
  entity_id INT NULL,
  payload LONGTEXT NULL,
  status ENUM('pending','running','completed','failed') NOT NULL DEFAULT 'pending',
  attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  available_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  locked_at DATETIME NULL,
  completed_at DATETIME NULL,
  last_error TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_recommendation_jobs (status, available_at, attempts)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_recommendation_cache (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  cust_id INT NULL,
  session_key VARCHAR(128) NOT NULL,
  section_key VARCHAR(64) NOT NULL,
  product_id INT NULL,
  boutique_id INT NULL,
  score DECIMAL(14,6) NOT NULL DEFAULT 0,
  reasons LONGTEXT NULL,
  model_version VARCHAR(64) NOT NULL DEFAULT 'hybrid-v1',
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_reco_customer_section (cust_id, section_key, score),
  KEY idx_reco_session_section (session_key, section_key, score),
  KEY idx_reco_expires (expires_at),
  UNIQUE KEY uk_reco_item (session_key, section_key, product_id, boutique_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_search_queries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  cust_id INT NULL,
  session_key VARCHAR(128) NULL,
  query_text VARCHAR(512) NOT NULL,
  normalized_query VARCHAR(512) NOT NULL,
  detected_intent VARCHAR(64) NULL,
  detected_category VARCHAR(128) NULL,
  min_price DECIMAL(14,2) NULL,
  max_price DECIMAL(14,2) NULL,
  country VARCHAR(100) NULL,
  city VARCHAR(120) NULL,
  results_count INT NOT NULL DEFAULT 0,
  clicked_product_id INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_search_customer_created (cust_id, created_at),
  KEY idx_search_normalized (normalized_query(191)),
  KEY idx_search_category_created (detected_category, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_fraud_signals (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  cust_id INT NULL,
  session_key VARCHAR(128) NULL,
  ip_address VARCHAR(45) NULL,
  device_fingerprint VARCHAR(191) NULL,
  signal_type VARCHAR(64) NOT NULL,
  entity_type VARCHAR(32) NULL,
  entity_id INT NULL,
  risk_score DECIMAL(6,3) NOT NULL DEFAULT 0,
  details LONGTEXT NULL,
  status ENUM('open','reviewed','ignored','blocked') NOT NULL DEFAULT 'open',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_fraud_actor_created (cust_id, session_key, created_at),
  KEY idx_fraud_signal_risk (signal_type, risk_score, created_at),
  KEY idx_fraud_entity (entity_type, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_trending_snapshots (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  scope_type ENUM('global','country','province','city') NOT NULL DEFAULT 'global',
  scope_value VARCHAR(120) NOT NULL DEFAULT '',
  window_hours SMALLINT UNSIGNED NOT NULL DEFAULT 24,
  product_id INT NOT NULL,
  score DECIMAL(14,6) NOT NULL DEFAULT 0,
  views INT NOT NULL DEFAULT 0,
  carts INT NOT NULL DEFAULT 0,
  purchases INT NOT NULL DEFAULT 0,
  shares INT NOT NULL DEFAULT 0,
  computed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_trend_scope_product (scope_type, scope_value, window_hours, product_id),
  KEY idx_trend_rank (scope_type, scope_value, window_hours, score)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS nouru_ai_recommendation_metrics (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  metric_date DATE NOT NULL,
  source VARCHAR(64) NOT NULL DEFAULT 'home',
  model_version VARCHAR(64) NOT NULL DEFAULT 'hybrid-v2',
  total_requests INT NOT NULL DEFAULT 0,
  cache_hits INT NOT NULL DEFAULT 0,
  cache_misses INT NOT NULL DEFAULT 0,
  anonymous_requests INT NOT NULL DEFAULT 0,
  active_user_requests INT NOT NULL DEFAULT 0,
  avg_products_returned DECIMAL(10,2) NOT NULL DEFAULT 0,
  avg_latency_ms DECIMAL(10,2) NOT NULL DEFAULT 0,
  error_count INT NOT NULL DEFAULT 0,
  last_error TEXT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_ai_metric_day_source_model (metric_date, source, model_version),
  KEY idx_ai_metric_updated (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_ai_recommendation_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  cust_id INT NULL,
  session_key VARCHAR(128) NULL,
  source VARCHAR(64) NOT NULL DEFAULT 'home',
  event_type VARCHAR(64) NOT NULL,
  product_id INT NULL,
  boutique_id INT NULL,
  score DECIMAL(14,6) NULL,
  latency_ms INT NULL,
  payload_hash CHAR(64) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ai_event_source_created (source, event_type, created_at),
  KEY idx_ai_event_customer_created (cust_id, created_at),
  KEY idx_ai_event_product_created (product_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
