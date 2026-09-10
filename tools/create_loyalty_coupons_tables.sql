-- SQL to create loyalty & coupon related tables (run in a safe maintenance window)

CREATE TABLE IF NOT EXISTS tbl_loyalty_programs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  boutique_id INT NOT NULL,
  points_per_currency INT DEFAULT 10,
  welcome_bonus INT DEFAULT 0,
  min_order_for_points DECIMAL(12,2) DEFAULT 0,
  max_points_per_order INT DEFAULT NULL,
  birthday_bonus INT DEFAULT 0,
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (boutique_id)
);

CREATE TABLE IF NOT EXISTS tbl_coupons (
  id INT AUTO_INCREMENT PRIMARY KEY,
  boutique_id INT DEFAULT NULL,
  code VARCHAR(64) DEFAULT NULL,
  discount_type ENUM('percentage','fixed') NOT NULL,
  discount_value DECIMAL(12,2) NOT NULL,
  min_order_amount DECIMAL(12,2) DEFAULT 0,
  max_discount DECIMAL(12,2) DEFAULT NULL,
  start_date DATETIME DEFAULT NULL,
  end_date DATETIME DEFAULT NULL,
  is_automatic TINYINT(1) DEFAULT 0,
  is_global TINYINT(1) DEFAULT 0,
  usage_limit INT DEFAULT NULL,
  used_count INT DEFAULT 0,
  per_user_limit INT DEFAULT 1,
  target_group ENUM('all','followers','new_customers','birthday') DEFAULT 'all',
  status TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (boutique_id),
  INDEX (code),
  INDEX (is_automatic),
  INDEX (start_date, end_date)
);

CREATE TABLE IF NOT EXISTS tbl_customer_points (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cust_id INT NOT NULL,
  boutique_id INT NOT NULL,
  total_points INT DEFAULT 0,
  used_points INT DEFAULT 0,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY ux_cust_boutique (cust_id, boutique_id),
  INDEX (cust_id),
  INDEX (boutique_id)
);

CREATE TABLE IF NOT EXISTS tbl_points_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cust_id INT NOT NULL,
  boutique_id INT NOT NULL,
  order_id INT DEFAULT NULL,
  change_type ENUM('earn','use','expire','bonus','birthday') NOT NULL,
  points INT NOT NULL,
  description VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (cust_id),
  INDEX (boutique_id),
  INDEX (order_id)
);

CREATE TABLE IF NOT EXISTS tbl_coupon_usage (
  id INT AUTO_INCREMENT PRIMARY KEY,
  coupon_id INT NOT NULL,
  cust_id INT NOT NULL,
  order_id INT NOT NULL,
  discount_applied DECIMAL(12,2) NOT NULL,
  used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (coupon_id),
  INDEX (cust_id),
  INDEX (order_id)
);

-- Optional FK constraints are left commented; enable them if you want stricter integrity and have the referenced tables
-- ALTER TABLE tbl_loyalty_programs ADD FOREIGN KEY (boutique_id) REFERENCES tbl_boutiques(boutique_id) ON DELETE CASCADE;
-- ALTER TABLE tbl_coupons ADD FOREIGN KEY (boutique_id) REFERENCES tbl_boutiques(boutique_id) ON DELETE SET NULL;
-- ALTER TABLE tbl_customer_points ADD FOREIGN KEY (cust_id) REFERENCES tbl_customer(cust_id) ON DELETE CASCADE;
-- ALTER TABLE tbl_points_history ADD FOREIGN KEY (cust_id) REFERENCES tbl_customer(cust_id) ON DELETE CASCADE;
-- ALTER TABLE tbl_coupon_usage ADD FOREIGN KEY (coupon_id) REFERENCES tbl_coupons(id) ON DELETE CASCADE;
