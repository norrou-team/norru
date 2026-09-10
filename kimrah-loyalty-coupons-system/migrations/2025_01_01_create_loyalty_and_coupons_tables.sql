-- SQL Migration for Creating Loyalty and Coupons Tables
-- This file creates the necessary tables for the loyalty and coupon system

-- Table for Loyalty Programs
CREATE TABLE IF NOT EXISTS tbl_loyalty_programs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    boutique_id INT NOT NULL,
    program_name VARCHAR(100) NOT NULL,
    points_per_dollar DECIMAL(10,2) DEFAULT 1.00,
    welcome_bonus INT DEFAULT 0,
    min_order_for_points DECIMAL(10,2) DEFAULT 0.00,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (boutique_id) REFERENCES tbl_boutiques(id) ON DELETE CASCADE
);

-- Table for Loyalty Points
CREATE TABLE IF NOT EXISTS tbl_loyalty_points (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    boutique_id INT NOT NULL,
    points_balance INT DEFAULT 0,
    points_earned INT DEFAULT 0,
    points_spent INT DEFAULT 0,
    points_expired INT DEFAULT 0,
    tier_level ENUM('bronze', 'silver', 'gold', 'platinum') DEFAULT 'bronze',
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES tbl_customer(cust_id) ON DELETE CASCADE,
    FOREIGN KEY (boutique_id) REFERENCES tbl_boutiques(id) ON DELETE CASCADE,
    UNIQUE KEY unique_customer_boutique (customer_id, boutique_id)
);

-- Table for Loyalty Transactions
CREATE TABLE IF NOT EXISTS tbl_loyalty_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    boutique_id INT NOT NULL,
    order_id INT NULL,
    transaction_type ENUM('earn', 'spend', 'expire', 'refund', 'bonus', 'adjustment') NOT NULL,
    points INT NOT NULL,
    points_balance_after INT NOT NULL,
    description TEXT,
    reference_code VARCHAR(50),
    expires_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES tbl_customer(cust_id) ON DELETE CASCADE,
    FOREIGN KEY (boutique_id) REFERENCES tbl_boutiques(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES tbl_order(id) ON DELETE SET NULL
);

-- Table for Coupons
CREATE TABLE IF NOT EXISTS tbl_coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    coupon_code VARCHAR(50) UNIQUE NOT NULL,
    boutique_id INT NULL,
    coupon_type ENUM('percentage', 'fixed', 'free_shipping', 'buy_x_get_y', 'points_multiplier') NOT NULL,
    discount_value DECIMAL(10,2) DEFAULT 0,
    max_discount DECIMAL(10,2) NULL,
    min_purchase DECIMAL(10,2) DEFAULT 0,
    max_uses INT NULL,
    uses_count INT DEFAULT 0,
    max_uses_per_customer INT DEFAULT 1,
    applies_to ENUM('all', 'specific_products', 'specific_categories', 'specific_boutique') DEFAULT 'all',
    target_ids TEXT,
    stackable TINYINT(1) DEFAULT 0,
    combinable_with_points TINYINT(1) DEFAULT 1,
    auto_apply TINYINT(1) DEFAULT 0,
    description TEXT,
    terms_conditions TEXT,
    valid_from TIMESTAMP NULL,
    valid_until TIMESTAMP NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (boutique_id) REFERENCES tbl_boutiques(id) ON DELETE CASCADE
);

-- Table for Coupon Usage
CREATE TABLE IF NOT EXISTS tbl_coupon_usage (
    id INT AUTO_INCREMENT PRIMARY KEY,
    coupon_id INT NOT NULL,
    customer_id INT NOT NULL,
    order_id INT NULL,
    boutique_id INT NULL,
    discount_amount DECIMAL(10,2) NOT NULL,
    order_total DECIMAL(10,2) NOT NULL,
    used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (coupon_id) REFERENCES tbl_coupons(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES tbl_customer(cust_id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES tbl_order(id) ON DELETE SET NULL,
    FOREIGN KEY (boutique_id) REFERENCES tbl_boutiques(id) ON DELETE SET NULL
);