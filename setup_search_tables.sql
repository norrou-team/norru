-- ============================================
-- KIMRAH SMART SEARCH ENGINE - DATABASE SETUP
-- ============================================
-- Exécuter ce script dans phpMyAdmin ou MySQL
-- ============================================

USE kimrah;

-- ============================================
-- 1. TABLE DICTIONNAIRE DE RECHERCHE SÉMANTIQUE
-- ============================================
CREATE TABLE IF NOT EXISTS tbl_search_dictionary (
    id INT AUTO_INCREMENT PRIMARY KEY,
    term VARCHAR(255) NOT NULL COMMENT 'Terme original',
    normalized_term VARCHAR(255) NOT NULL COMMENT 'Terme normalisé (lowercase, sans accents)',
    frequency INT DEFAULT 1 COMMENT 'Nombre de fois recherché',
    category VARCHAR(100) DEFAULT NULL COMMENT 'Catégorie du terme',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_normalized (normalized_term),
    INDEX idx_frequency (frequency DESC),
    INDEX idx_category (category),
    UNIQUE KEY unique_normalized (normalized_term)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Dictionnaire sémantique pour suggestions de recherche';

-- ============================================
-- 2. TABLE ATTRIBUTS DE PRODUITS (IA)
-- ============================================
CREATE TABLE IF NOT EXISTS tbl_product_attributes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL COMMENT 'Référence vers tbl_product',
    attr_name VARCHAR(100) NOT NULL COMMENT 'Nom de l\'attribut (couleur, marque, etc)',
    attr_value TEXT NOT NULL COMMENT 'Valeur de l\'attribut',
    confidence FLOAT DEFAULT 1.0 COMMENT 'Score de confiance (0-1)',
    source ENUM('manual', 'ai', 'extracted') DEFAULT 'manual' COMMENT 'Source de l\'attribut',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_product (product_id),
    INDEX idx_attr_name (attr_name),
    INDEX idx_attr_value (attr_value(100)),
    INDEX idx_confidence (confidence DESC),
    
    FOREIGN KEY (product_id) REFERENCES tbl_product(p_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Attributs intelligents des produits pour recherche avancée';

-- ============================================
-- 3. TABLE VECTEURS DE PRODUITS (EMBEDDINGS)
-- ============================================
CREATE TABLE IF NOT EXISTS tbl_product_vectors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL UNIQUE COMMENT 'Référence unique vers tbl_product',
    feature_vector JSON NOT NULL COMMENT 'Vecteur d\'embedding texte (384 dimensions)',
    image_vector JSON DEFAULT NULL COMMENT 'Vecteur d\'embedding image (512 dimensions)',
    model_version VARCHAR(50) DEFAULT 'MiniLM_v1' COMMENT 'Version du modèle utilisé',
    vector_quality FLOAT DEFAULT 1.0 COMMENT 'Score de qualité du vecteur',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_product (product_id),
    INDEX idx_model (model_version),
    INDEX idx_quality (vector_quality DESC),
    
    FOREIGN KEY (product_id) REFERENCES tbl_product(p_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Vecteurs d\'embedding pour recherche sémantique et par image';

-- ============================================
-- 4. TABLE HISTORIQUE DE RECHERCHE (Analytics)
-- ============================================
CREATE TABLE IF NOT EXISTS tbl_search_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL COMMENT 'ID utilisateur (NULL si anonyme)',
    search_query TEXT NOT NULL COMMENT 'Requête de recherche',
    search_type ENUM('text', 'image', 'voice', 'semantic') DEFAULT 'text',
    results_count INT DEFAULT 0 COMMENT 'Nombre de résultats',
    response_time INT DEFAULT 0 COMMENT 'Temps de réponse en ms',
    clicked_product_id INT DEFAULT NULL COMMENT 'Produit cliqué (si applicable)',
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_user (user_id),
    INDEX idx_query (search_query(100)),
    INDEX idx_type (search_type),
    INDEX idx_date (created_at),
    INDEX idx_clicked (clicked_product_id),
    
    FOREIGN KEY (clicked_product_id) REFERENCES tbl_product(p_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Historique et analytics des recherches';

-- ============================================
-- 5. TABLE SYNONYMES (Pour améliorer la recherche)
-- ============================================
CREATE TABLE IF NOT EXISTS tbl_search_synonyms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    word VARCHAR(255) NOT NULL,
    synonym VARCHAR(255) NOT NULL,
    weight FLOAT DEFAULT 1.0 COMMENT 'Poids du synonyme (0-1)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_word (word),
    INDEX idx_synonym (synonym),
    UNIQUE KEY unique_pair (word, synonym)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Synonymes pour améliorer la recherche';

-- ============================================
-- 6. TABLE POPULARITÉ DES PRODUITS (Cache)
-- ============================================
CREATE TABLE IF NOT EXISTS tbl_product_popularity (
    product_id INT PRIMARY KEY,
    view_count INT DEFAULT 0 COMMENT 'Nombre de vues',
    search_count INT DEFAULT 0 COMMENT 'Nombre de fois dans résultats',
    click_count INT DEFAULT 0 COMMENT 'Nombre de clics',
    purchase_count INT DEFAULT 0 COMMENT 'Nombre d\'achats',
    popularity_score FLOAT DEFAULT 0 COMMENT 'Score calculé',
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_score (popularity_score DESC),
    FOREIGN KEY (product_id) REFERENCES tbl_product(p_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Scores de popularité pour classement des résultats';

-- ============================================
-- DONNÉES DE DÉMONSTRATION
-- ============================================

-- Synonymes de base
INSERT IGNORE INTO tbl_search_synonyms (word, synonym, weight) VALUES
('téléphone', 'smartphone', 1.0),
('smartphone', 'mobile', 0.9),
('ordinateur', 'pc', 1.0),
('ordinateur', 'laptop', 0.9),
('vêtement', 'habit', 1.0),
('chaussure', 'soulier', 0.9),
('rouge', 'écarlate', 0.8),
('bleu', 'azur', 0.8);

-- Termes populaires
INSERT IGNORE INTO tbl_search_dictionary (term, normalized_term, frequency, category) VALUES
('iPhone', 'iphone', 1500, 'Électronique'),
('Samsung Galaxy', 'samsung galaxy', 1200, 'Électronique'),
('Nike', 'nike', 900, 'Sport'),
('Adidas', 'adidas', 850, 'Sport'),
('Robe', 'robe', 750, 'Mode'),
('Chemise', 'chemise', 700, 'Mode'),
('MacBook', 'macbook', 650, 'Électronique'),
('PlayStation', 'playstation', 600, 'Gaming');

-- ============================================
-- PROCÉDURE STOCKÉE : Mise à jour popularité
-- ============================================
DELIMITER //

CREATE PROCEDURE IF NOT EXISTS update_product_popularity(
    IN p_product_id INT,
    IN p_event_type ENUM('view', 'search', 'click', 'purchase')
)
BEGIN
    INSERT INTO tbl_product_popularity (product_id, view_count, search_count, click_count, purchase_count)
    VALUES (
        p_product_id,
        CASE WHEN p_event_type = 'view' THEN 1 ELSE 0 END,
        CASE WHEN p_event_type = 'search' THEN 1 ELSE 0 END,
        CASE WHEN p_event_type = 'click' THEN 1 ELSE 0 END,
        CASE WHEN p_event_type = 'purchase' THEN 1 ELSE 0 END
    )
    ON DUPLICATE KEY UPDATE
        view_count = view_count + CASE WHEN p_event_type = 'view' THEN 1 ELSE 0 END,
        search_count = search_count + CASE WHEN p_event_type = 'search' THEN 1 ELSE 0 END,
        click_count = click_count + CASE WHEN p_event_type = 'click' THEN 1 ELSE 0 END,
        purchase_count = purchase_count + CASE WHEN p_event_type = 'purchase' THEN 1 ELSE 0 END,
        popularity_score = (
            (view_count * 1) + 
            (search_count * 2) + 
            (click_count * 5) + 
            (purchase_count * 10)
        );
END//

DELIMITER ;

-- ============================================
-- VUE : Statistiques de recherche
-- ============================================
CREATE OR REPLACE VIEW vw_search_stats AS
SELECT 
    DATE(created_at) as search_date,
    COUNT(*) as total_searches,
    COUNT(DISTINCT user_id) as unique_users,
    AVG(results_count) as avg_results,
    AVG(response_time) as avg_response_time,
    COUNT(clicked_product_id) as total_clicks,
    search_type
FROM tbl_search_history
GROUP BY DATE(created_at), search_type;

-- ============================================
-- VUE : Top recherches
-- ============================================
CREATE OR REPLACE VIEW vw_top_searches AS
SELECT 
    search_query,
    COUNT(*) as search_count,
    AVG(results_count) as avg_results,
    COUNT(clicked_product_id) / COUNT(*) * 100 as click_through_rate
FROM tbl_search_history
WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
GROUP BY search_query
ORDER BY search_count DESC
LIMIT 100;

-- ============================================
-- VUE : Produits les plus populaires
-- ============================================
CREATE OR REPLACE VIEW vw_popular_products AS
SELECT 
    p.p_id,
    p.p_name,
    p.p_current_price,
    pop.popularity_score,
    pop.view_count,
    pop.click_count,
    pop.purchase_count
FROM tbl_product p
INNER JOIN tbl_product_popularity pop ON p.p_id = pop.product_id
ORDER BY pop.popularity_score DESC
LIMIT 50;

-- ============================================
-- ÉVÉNEMENTS (MAINTENANCE AUTOMATIQUE)
-- ============================================

-- Nettoyage de l'historique ancien (> 90 jours)
CREATE EVENT IF NOT EXISTS cleanup_old_search_history
ON SCHEDULE EVERY 1 DAY
DO
    DELETE FROM tbl_search_history 
    WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY);

-- Recalcul des scores de popularité
CREATE EVENT IF NOT EXISTS recalculate_popularity_scores
ON SCHEDULE EVERY 1 HOUR
DO
    UPDATE tbl_product_popularity
    SET popularity_score = (
        (view_count * 1) + 
        (search_count * 2) + 
        (click_count * 5) + 
        (purchase_count * 10)
    );

-- ============================================
-- INDEX FULLTEXT pour recherche rapide
-- ============================================
ALTER TABLE tbl_product 
ADD FULLTEXT INDEX ft_product_search (p_name, p_description);

-- ============================================
-- TRIGGERS
-- ============================================

-- Trigger : Incrémenter fréquence dans dictionnaire
DELIMITER //

CREATE TRIGGER IF NOT EXISTS after_search_insert
AFTER INSERT ON tbl_search_history
FOR EACH ROW
BEGIN
    INSERT INTO tbl_search_dictionary (term, normalized_term, frequency)
    VALUES (NEW.search_query, LOWER(TRIM(NEW.search_query)), 1)
    ON DUPLICATE KEY UPDATE 
        frequency = frequency + 1,
        updated_at = CURRENT_TIMESTAMP;
END//

DELIMITER ;

-- ============================================
-- AFFICHAGE DES STATISTIQUES
-- ============================================
SELECT 
    'Dictionnaire' as table_name, 
    COUNT(*) as row_count 
FROM tbl_search_dictionary
UNION ALL
SELECT 
    'Attributs produits', 
    COUNT(*) 
FROM tbl_product_attributes
UNION ALL
SELECT 
    'Vecteurs produits', 
    COUNT(*) 
FROM tbl_product_vectors
UNION ALL
SELECT 
    'Historique recherche', 
    COUNT(*) 
FROM tbl_search_history
UNION ALL
SELECT 
    'Synonymes', 
    COUNT(*) 
FROM tbl_search_synonyms
UNION ALL
SELECT 
    'Popularité produits', 
    COUNT(*) 
FROM tbl_product_popularity;

-- ============================================
-- FIN DU SCRIPT
-- ============================================
SELECT '✅ Installation terminée avec succès!' as status;
