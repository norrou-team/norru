-- =====================================================
-- Amélioration des tables pour l'extraction d'attributs
-- =====================================================

-- Supprimer les anciennes tables si elles existent (ATTENTION: perte de données)
-- Commentez ces lignes si vous voulez garder les données existantes
DROP TABLE IF EXISTS tbl_product_attributes;
DROP TABLE IF EXISTS tbl_search_dictionary;

-- =====================================================
-- Table tbl_product_attributes - Version améliorée
-- =====================================================
CREATE TABLE IF NOT EXISTS tbl_product_attributes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    attr_name VARCHAR(100) NOT NULL,
    attr_value TEXT NOT NULL,  -- Changé de VARCHAR(255) à TEXT pour plus de flexibilité
    attr_score DECIMAL(3,2) DEFAULT 1.00,  -- Score de confiance (optionnel, pour IA future)
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Index pour performances
    INDEX idx_product_id (product_id),
    INDEX idx_attr_name (attr_name),
    INDEX idx_attr_value (attr_value(100)),  -- Index partiel pour TEXT
    INDEX idx_created_at (created_at),
    
    -- Clé unique pour éviter les doublons
    UNIQUE KEY unique_attr (product_id, attr_name, attr_value(255)),
    
    -- Clé étrangère (si la table tbl_product existe)
    FOREIGN KEY (product_id) REFERENCES tbl_product(p_id) ON DELETE CASCADE
    
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table tbl_search_dictionary - Version améliorée
-- =====================================================
CREATE TABLE IF NOT EXISTS tbl_search_dictionary (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    term VARCHAR(255) NOT NULL,
    normalized_term VARCHAR(255) NOT NULL,
    term_type VARCHAR(50) NOT NULL,  -- Changé de ENUM à VARCHAR pour flexibilité totale
    language VARCHAR(5) DEFAULT 'fr',  -- Langue du terme (fr, en, etc.)
    frequency INT UNSIGNED DEFAULT 1,  -- Nombre d'occurrences
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Index pour performances
    INDEX idx_term (term),
    INDEX idx_normalized_term (normalized_term),
    INDEX idx_term_type (term_type),
    INDEX idx_frequency (frequency),
    FULLTEXT INDEX ft_term (term, normalized_term),  -- Index FULLTEXT pour recherche rapide
    
    -- Clé unique pour éviter les doublons
    UNIQUE KEY unique_term (term, term_type)
    
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table optionnelle : tbl_attribute_types
-- Pour gérer dynamiquement les types d'attributs
-- =====================================================
CREATE TABLE IF NOT EXISTS tbl_attribute_types (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type_name VARCHAR(50) NOT NULL UNIQUE,
    type_label VARCHAR(100),
    type_description TEXT,
    is_active TINYINT(1) DEFAULT 1,
    display_order INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_type_name (type_name),
    INDEX idx_is_active (is_active)
    
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insérer les types d'attributs par défaut
INSERT INTO tbl_attribute_types (type_name, type_label, type_description, display_order) VALUES
('brand', 'Marque', 'Nom de la marque du produit', 1),
('type', 'Type', 'Type ou catégorie de produit', 2),
('color', 'Couleur', 'Couleur principale du produit', 3),
('material', 'Matériau', 'Matériau de fabrication', 4),
('gender', 'Genre', 'Genre ciblé (homme, femme, unisexe)', 5),
('size', 'Taille', 'Taille du produit', 6),
('style', 'Style', 'Style ou design du produit', 7),
('season', 'Saison', 'Saison appropriée', 8),
('occasion', 'Occasion', 'Occasion d\'utilisation', 9),
('feature', 'Caractéristique', 'Caractéristique spéciale', 10)
ON DUPLICATE KEY UPDATE type_label = VALUES(type_label);

-- =====================================================
-- Vues utiles pour les requêtes courantes
-- =====================================================

-- Vue : Attributs par produit avec comptage
CREATE OR REPLACE VIEW v_product_attributes_summary AS
SELECT 
    p.p_id,
    p.p_name,
    COUNT(pa.id) as total_attributes,
    GROUP_CONCAT(DISTINCT pa.attr_name) as attribute_types,
    MAX(pa.created_at) as last_updated
FROM tbl_product p
LEFT JOIN tbl_product_attributes pa ON p.p_id = pa.product_id
GROUP BY p.p_id, p.p_name;

-- Vue : Dictionnaire enrichi avec statistiques
CREATE OR REPLACE VIEW v_search_dictionary_stats AS
SELECT 
    sd.term,
    sd.normalized_term,
    sd.term_type,
    sd.frequency,
    COUNT(DISTINCT pa.product_id) as products_count
FROM tbl_search_dictionary sd
LEFT JOIN tbl_product_attributes pa ON 
    sd.term = pa.attr_value AND sd.term_type = pa.attr_name
GROUP BY sd.term, sd.normalized_term, sd.term_type, sd.frequency;

-- =====================================================
-- Procedures stockées utiles
-- =====================================================

-- Procedure : Nettoyer les attributs orphelins
DELIMITER //
CREATE PROCEDURE sp_cleanup_orphan_attributes()
BEGIN
    DELETE FROM tbl_product_attributes 
    WHERE product_id NOT IN (SELECT p_id FROM tbl_product);
    
    SELECT ROW_COUNT() as deleted_records;
END //
DELIMITER ;

-- Procedure : Obtenir les attributs d'un produit
DELIMITER //
CREATE PROCEDURE sp_get_product_attributes(IN prod_id INT)
BEGIN
    SELECT 
        attr_name,
        attr_value,
        attr_score,
        created_at
    FROM tbl_product_attributes
    WHERE product_id = prod_id
    ORDER BY attr_name, attr_score DESC;
END //
DELIMITER ;

-- =====================================================
-- Triggers pour maintenir la cohérence
-- =====================================================

-- Trigger : Mettre à jour la fréquence dans le dictionnaire
DELIMITER //
CREATE TRIGGER trg_update_dictionary_frequency
AFTER INSERT ON tbl_product_attributes
FOR EACH ROW
BEGIN
    INSERT INTO tbl_search_dictionary (term, normalized_term, term_type, frequency)
    VALUES (
        NEW.attr_value, 
        LOWER(TRIM(NEW.attr_value)), 
        NEW.attr_name, 
        1
    )
    ON DUPLICATE KEY UPDATE 
        frequency = frequency + 1,
        updated_at = CURRENT_TIMESTAMP;
END //
DELIMITER ;

-- =====================================================
-- Index de performance supplémentaires
-- =====================================================

-- Analyser et optimiser les tables
ANALYZE TABLE tbl_product_attributes;
ANALYZE TABLE tbl_search_dictionary;
ANALYZE TABLE tbl_attribute_types;

-- =====================================================
-- FIN DU SCRIPT
-- =====================================================
SELECT '✅ Tables créées/mises à jour avec succès !' as status;
SELECT '📊 Vérification des tables :' as info;

SELECT 
    TABLE_NAME as 'Table',
    TABLE_ROWS as 'Lignes',
    ROUND(DATA_LENGTH / 1024, 2) as 'Taille (KB)',
    ENGINE as 'Moteur'
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
AND TABLE_NAME IN ('tbl_product_attributes', 'tbl_search_dictionary', 'tbl_attribute_types')
ORDER BY TABLE_NAME;
