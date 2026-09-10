-- ═══════════════════════════════════════════════════════════════
-- VÉRIFICATION ET CORRECTION DES COLONNES
-- ═══════════════════════════════════════════════════════════════

USE kimrah;

-- ───────────────────────────────────────────────────────────────
-- 1. Vérifier/créer tbl_product_attributes
-- ───────────────────────────────────────────────────────────────

-- Si la table utilise 'product_id', créer avec 'p_id'
CREATE TABLE IF NOT EXISTS tbl_product_attributes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    p_id INT NOT NULL,
    attr_name VARCHAR(100),
    attr_value TEXT,
    confidence FLOAT DEFAULT 1.0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_p_id (p_id),
    INDEX idx_attr_value (attr_value(100)),
    FOREIGN KEY (p_id) REFERENCES tbl_product(p_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ───────────────────────────────────────────────────────────────
-- 2. Vérifier/créer tbl_product_vectors
-- ───────────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS tbl_product_vectors (
    p_id INT PRIMARY KEY,
    feature_vector JSON,
    image_vector JSON,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (p_id) REFERENCES tbl_product(p_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ───────────────────────────────────────────────────────────────
-- 3. Vérifier/créer tbl_analytics_events
-- ───────────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS tbl_analytics_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    p_id INT,
    event_type ENUM('view','click','purchase','search','add_to_cart') NOT NULL,
    user_id INT NULL,
    session_id VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_p_id (p_id),
    INDEX idx_event_type (event_type),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (p_id) REFERENCES tbl_product(p_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ───────────────────────────────────────────────────────────────
-- 4. Vérifier/créer tbl_search_dictionary
-- ───────────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS tbl_search_dictionary (
    id INT AUTO_INCREMENT PRIMARY KEY,
    term VARCHAR(255) NOT NULL,
    normalized_term VARCHAR(255) NOT NULL,
    frequency INT DEFAULT 1,
    last_used TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY idx_normalized_term (normalized_term),
    INDEX idx_frequency (frequency)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ───────────────────────────────────────────────────────────────
-- 5. SI LES TABLES EXISTENT AVEC product_id, LES RENOMMER
-- ───────────────────────────────────────────────────────────────

-- Décommenter ces lignes SI vos tables utilisent product_id au lieu de p_id

-- ALTER TABLE tbl_product_attributes 
-- CHANGE COLUMN product_id p_id INT NOT NULL;

-- ALTER TABLE tbl_product_vectors 
-- CHANGE COLUMN product_id p_id INT NOT NULL;

-- ALTER TABLE tbl_analytics_events 
-- CHANGE COLUMN product_id p_id INT;

-- ───────────────────────────────────────────────────────────────
-- 6. VÉRIFICATION
-- ───────────────────────────────────────────────────────────────

-- Afficher la structure des tables
DESCRIBE tbl_product_attributes;
DESCRIBE tbl_product_vectors;
DESCRIBE tbl_analytics_events;
DESCRIBE tbl_search_dictionary;

-- Compter les enregistrements
SELECT 'tbl_product_attributes' AS table_name, COUNT(*) AS count FROM tbl_product_attributes
UNION ALL
SELECT 'tbl_product_vectors', COUNT(*) FROM tbl_product_vectors
UNION ALL
SELECT 'tbl_analytics_events', COUNT(*) FROM tbl_analytics_events
UNION ALL
SELECT 'tbl_search_dictionary', COUNT(*) FROM tbl_search_dictionary;
