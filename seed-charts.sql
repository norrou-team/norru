-- Seed data for charts: orders, coupons, coupon usage, points
-- Run: mysql -u root -p kimrah < seed-charts.sql

-- Orders (tbl_payment_boutique)
-- Orders (tbl_payment_boutique) — adapted to your schema
INSERT INTO tbl_payment_boutique
  (nom_boutique, customer_id, customer_name, customer_email, payment_date, txnid, paid_amount, payment_method, payment_status, shipping_status, payment_id, vues, date, tracking_number)
VALUES
  ('BoutiqueDemo', 101, 'Alice Demo', 'alice@example.test', '2025-11-21 10:15:00', 'TXN-1001', 49.99, 'card', 'Completed', 'Completed', 'PMT-1001', 0, '2025-11-21', 'TRACK-1001'),
  ('BoutiqueDemo', 102, 'Bob Demo', 'bob@example.test',   '2025-11-20 14:30:00', 'TXN-1002', 120.00,'card','Completed','Completed','PMT-1002',0,'2025-11-20','TRACK-1002'),
  ('BoutiqueDemo', 103, 'Charlie Demo','charlie@example.test','2025-11-19 09:20:00','TXN-1003',75.50,'card','Pending','Pending','PMT-1003',0,'2025-11-19','TRACK-1003');

-- Coupons table (tbl_coupons) — use your schema
CREATE TABLE IF NOT EXISTS tbl_coupons (
  id INT AUTO_INCREMENT PRIMARY KEY,
  boutique_id INT,
  code VARCHAR(64) NOT NULL,
  discount_type VARCHAR(20) DEFAULT 'fixed',
  discount_value DECIMAL(10,2) DEFAULT 0,
  min_order_amount DECIMAL(10,2) DEFAULT 0,
  max_discount DECIMAL(10,2) DEFAULT NULL,
  start_date DATE,
  end_date DATE,
  is_automatic TINYINT(1) DEFAULT 0,
  is_global TINYINT(1) DEFAULT 0,
  usage_limit INT NULL,
  used_count INT DEFAULT 0,
  per_user_limit INT DEFAULT 1,
  target_group VARCHAR(64) DEFAULT 'all',
  status TINYINT(1) DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  description TEXT
);

INSERT INTO tbl_coupons (boutique_id, code, discount_type, discount_value, min_order_amount, max_discount, start_date, end_date, is_automatic, is_global, usage_limit, used_count, per_user_limit, target_group, status, description)
VALUES
  (1, 'WELCOME10','percent',10.00,0.00, NULL,'2025-01-01','2026-01-01',0,0,NULL,1,1,'all',1,'Welcome promo 10%'),
  (1, 'SUMMER5','fixed',5.00,0.00, 50.00,'2025-06-01','2025-12-31',0,0,100,2,1,'all',1,'Summer fixed 5 EUR');

-- Coupon usage (tbl_coupon_usage) — according to your schema
CREATE TABLE IF NOT EXISTS tbl_coupon_usage (
  id INT AUTO_INCREMENT PRIMARY KEY,
  coupon_id INT,
  cust_id INT,
  order_id VARCHAR(64),
  discount_applied DECIMAL(10,2) DEFAULT 0,
  used_at DATETIME
);

-- Map coupon codes to coupon_id: get ids (we assume coupons inserted above have id 1 and 2; adjust if different)
INSERT INTO tbl_coupon_usage (coupon_id, cust_id, order_id, discount_applied, used_at)
VALUES
  (1, 101, 'TXN-1001', 5.00, '2025-11-21 10:15:00'),
  (2, 102, 'TXN-1002', 6.00, '2025-11-20 14:30:00');

-- Customer points snapshot table (tbl_customer_points)
CREATE TABLE IF NOT EXISTS tbl_customer_points (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cust_id INT,
  boutique_id INT,
  total_points INT DEFAULT 0,
  used_points INT DEFAULT 0,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO tbl_customer_points (cust_id, boutique_id, total_points, used_points, updated_at)
VALUES
  (101, 1, 10, 0, '2025-11-21 10:16:00'),
  (102, 1, 12, 5, '2025-11-20 14:40:00');
