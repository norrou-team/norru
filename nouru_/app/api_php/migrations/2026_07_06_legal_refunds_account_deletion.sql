CREATE TABLE IF NOT EXISTS nouru_account_deletions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  cust_id INT NOT NULL,
  email VARCHAR(191) NULL,
  phone VARCHAR(80) NULL,
  reason TEXT NULL,
  ip_address VARCHAR(80) NULL,
  user_agent TEXT NULL,
  requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  processed_at DATETIME NULL,
  INDEX idx_nouru_account_deletions_customer (cust_id),
  INDEX idx_nouru_account_deletions_requested (requested_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_return_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  payment_id VARCHAR(64) NOT NULL,
  customer_id INT NOT NULL,
  boutique_id INT NULL,
  order_line_id INT NULL,
  product_id INT NULL,
  request_type ENUM('return','refund') NOT NULL DEFAULT 'return',
  status ENUM('requested','review','approved','rejected','completed','cancelled') NOT NULL DEFAULT 'requested',
  amount DECIMAL(16,2) NOT NULL DEFAULT 0,
  currency VARCHAR(10) NOT NULL DEFAULT 'CDF',
  reason TEXT NULL,
  evidence_json LONGTEXT NULL,
  decision_note TEXT NULL,
  requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_at DATETIME NULL,
  completed_at DATETIME NULL,
  UNIQUE KEY uq_nouru_return_line_type (payment_id, customer_id, request_type, order_line_id),
  INDEX idx_nouru_return_payment (payment_id),
  INDEX idx_nouru_return_customer (customer_id, status),
  INDEX idx_nouru_return_boutique (boutique_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE tbl_customer ADD COLUMN IF NOT EXISTS deleted_at DATETIME NULL;
ALTER TABLE tbl_payment ADD COLUMN IF NOT EXISTS refund_status VARCHAR(40) NULL;
ALTER TABLE tbl_payment ADD COLUMN IF NOT EXISTS return_status VARCHAR(40) NULL;
ALTER TABLE tbl_payment ADD COLUMN IF NOT EXISTS cod_confirmed_at DATETIME NULL;
ALTER TABLE tbl_payment_boutique ADD COLUMN IF NOT EXISTS refund_status VARCHAR(40) NULL;
ALTER TABLE tbl_payment_boutique ADD COLUMN IF NOT EXISTS return_status VARCHAR(40) NULL;
ALTER TABLE tbl_payment_boutique ADD COLUMN IF NOT EXISTS cod_confirmed_at DATETIME NULL;
