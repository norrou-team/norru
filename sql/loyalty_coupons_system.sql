-- ============================================================================
-- Système de Coupons et Fidélité Multi-Boutiques pour KIMRAH
-- Compatible Amazon-style avec gestion par boutique
-- ============================================================================

-- Table des programmes de fidélité par boutique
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
    FOREIGN KEY (boutique_id) REFERENCES tbl_boutiques(id) ON DELETE CASCADE,
    INDEX idx_boutique (boutique_id),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des points de fidélité par client et boutique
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
    UNIQUE KEY unique_customer_boutique (customer_id, boutique_id),
    INDEX idx_customer (customer_id),
    INDEX idx_boutique (boutique_id),
    INDEX idx_tier (tier_level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table historique des transactions de points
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
    FOREIGN KEY (order_id) REFERENCES tbl_order(id) ON DELETE SET NULL,
    INDEX idx_customer (customer_id),
    INDEX idx_boutique (boutique_id),
    INDEX idx_order (order_id),
    INDEX idx_type (transaction_type),
    INDEX idx_expires (expires_at),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des coupons (globaux et par boutique)
CREATE TABLE IF NOT EXISTS tbl_coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    coupon_code VARCHAR(50) UNIQUE NOT NULL,
    boutique_id INT NULL COMMENT 'NULL = global, sinon spécifique boutique',
    coupon_type ENUM('percentage', 'fixed', 'free_shipping', 'buy_x_get_y', 'points_multiplier') NOT NULL,
    discount_value DECIMAL(10,2) DEFAULT 0,
    max_discount DECIMAL(10,2) NULL COMMENT 'Plafond de réduction',
    min_purchase DECIMAL(10,2) DEFAULT 0,
    max_uses INT NULL COMMENT 'NULL = illimité',
    uses_count INT DEFAULT 0,
    max_uses_per_customer INT DEFAULT 1,
    applies_to ENUM('all', 'specific_products', 'specific_categories', 'specific_boutique') DEFAULT 'all',
    target_ids TEXT COMMENT 'JSON array of product/category IDs',
    stackable TINYINT(1) DEFAULT 0 COMMENT 'Cumulable avec autres coupons',
    combinable_with_points TINYINT(1) DEFAULT 1,
    auto_apply TINYINT(1) DEFAULT 0 COMMENT 'Application automatique',
    description TEXT,
    terms_conditions TEXT,
    valid_from TIMESTAMP NULL,
    valid_until TIMESTAMP NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_by INT NULL COMMENT 'ID vendeur/admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (boutique_id) REFERENCES tbl_boutiques(id) ON DELETE CASCADE,
    INDEX idx_code (coupon_code),
    INDEX idx_boutique (boutique_id),
    INDEX idx_type (coupon_type),
    INDEX idx_active (is_active),
    INDEX idx_dates (valid_from, valid_until),
    INDEX idx_auto_apply (auto_apply)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table utilisation des coupons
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
    FOREIGN KEY (boutique_id) REFERENCES tbl_boutiques(id) ON DELETE SET NULL,
    INDEX idx_coupon (coupon_id),
    INDEX idx_customer (customer_id),
    INDEX idx_order (order_id),
    INDEX idx_boutique (boutique_id),
    INDEX idx_used (used_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table niveaux de fidélité (tiers)
CREATE TABLE IF NOT EXISTS tbl_loyalty_tiers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    boutique_id INT NULL COMMENT 'NULL = configuration globale par défaut',
    tier_name VARCHAR(50) NOT NULL,
    tier_level ENUM('bronze', 'silver', 'gold', 'platinum') NOT NULL,
    min_points INT NOT NULL,
    points_multiplier DECIMAL(5,2) DEFAULT 1.00,
    discount_percentage DECIMAL(5,2) DEFAULT 0.00,
    free_shipping TINYINT(1) DEFAULT 0,
    early_access TINYINT(1) DEFAULT 0,
    birthday_bonus INT DEFAULT 0,
    benefits JSON COMMENT 'Avantages additionnels en JSON',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (boutique_id) REFERENCES tbl_boutiques(id) ON DELETE CASCADE,
    INDEX idx_boutique (boutique_id),
    INDEX idx_tier (tier_level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table notifications des avantages fidélité
CREATE TABLE IF NOT EXISTS tbl_loyalty_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    boutique_id INT NULL,
    notification_type ENUM('points_earned', 'tier_upgrade', 'points_expiring', 'coupon_available', 'special_offer') NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    action_url VARCHAR(255),
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES tbl_customer(cust_id) ON DELETE CASCADE,
    FOREIGN KEY (boutique_id) REFERENCES tbl_boutiques(id) ON DELETE CASCADE,
    INDEX idx_customer (customer_id),
    INDEX idx_boutique (boutique_id),
    INDEX idx_read (is_read),
    INDEX idx_type (notification_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des récompenses échangeables
CREATE TABLE IF NOT EXISTS tbl_loyalty_rewards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    boutique_id INT NULL COMMENT 'NULL = récompense globale',
    reward_name VARCHAR(200) NOT NULL,
    reward_type ENUM('discount_coupon', 'free_product', 'free_shipping', 'gift_card', 'exclusive_access') NOT NULL,
    points_cost INT NOT NULL,
    reward_value DECIMAL(10,2),
    stock_quantity INT NULL COMMENT 'NULL = illimité',
    redeemed_count INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    image_url VARCHAR(255),
    description TEXT,
    terms TEXT,
    valid_days INT DEFAULT 30 COMMENT 'Validité en jours après échange',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (boutique_id) REFERENCES tbl_boutiques(id) ON DELETE CASCADE,
    INDEX idx_boutique (boutique_id),
    INDEX idx_type (reward_type),
    INDEX idx_active (is_active),
    INDEX idx_points (points_cost)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table historique des échanges de récompenses
CREATE TABLE IF NOT EXISTS tbl_reward_redemptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    reward_id INT NOT NULL,
    boutique_id INT NULL,
    points_spent INT NOT NULL,
    coupon_code VARCHAR(50) NULL COMMENT 'Code généré si reward_type = discount_coupon',
    status ENUM('pending', 'active', 'used', 'expired', 'cancelled') DEFAULT 'active',
    redeemed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NULL,
    used_at TIMESTAMP NULL,
    FOREIGN KEY (customer_id) REFERENCES tbl_customer(cust_id) ON DELETE CASCADE,
    FOREIGN KEY (reward_id) REFERENCES tbl_loyalty_rewards(id) ON DELETE CASCADE,
    FOREIGN KEY (boutique_id) REFERENCES tbl_boutiques(id) ON DELETE SET NULL,
    INDEX idx_customer (customer_id),
    INDEX idx_reward (reward_id),
    INDEX idx_status (status),
    INDEX idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Données initiales
-- ============================================================================

-- Configuration tiers par défaut (utilisée si boutique n'a pas de config custom)
INSERT INTO tbl_loyalty_tiers (boutique_id, tier_name, tier_level, min_points, points_multiplier, discount_percentage, free_shipping) VALUES
(NULL, 'Bronze', 'bronze', 0, 1.00, 0.00, 0),
(NULL, 'Silver', 'silver', 500, 1.25, 5.00, 0),
(NULL, 'Gold', 'gold', 2000, 1.50, 10.00, 1),
(NULL, 'Platinum', 'platinum', 5000, 2.00, 15.00, 1);

-- Exemples de coupons globaux
INSERT INTO tbl_coupons (coupon_code, boutique_id, coupon_type, discount_value, min_purchase, max_uses, description, valid_from, valid_until, is_active) VALUES
('WELCOME10', NULL, 'percentage', 10.00, 50.00, NULL, 'Bienvenue - 10% de réduction sur votre première commande', NOW(), DATE_ADD(NOW(), INTERVAL 1 YEAR), 1),
('FREESHIP50', NULL, 'free_shipping', 0.00, 50.00, NULL, 'Livraison gratuite dès 50€ d\'achat', NOW(), DATE_ADD(NOW(), INTERVAL 6 MONTH), 1),
('SAVE20', NULL, 'fixed', 20.00, 100.00, NULL, '20€ de réduction dès 100€ d\'achat', NOW(), DATE_ADD(NOW(), INTERVAL 3 MONTH), 1);

-- ============================================================================
-- Index additionnels pour performance
-- ============================================================================
ALTER TABLE tbl_order ADD INDEX idx_customer_date (cust_id, order_date);
ALTER TABLE tbl_order ADD INDEX idx_boutique (nom_boutique);
ALTER TABLE tbl_product ADD INDEX idx_boutique_active (nom_boutique, p_is_active); 