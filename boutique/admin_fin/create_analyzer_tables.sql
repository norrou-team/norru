-- ========================================
-- CRÉATION DES TABLES POUR L'ANALYSEUR IA
-- ========================================

-- Table pour stocker les attributs des produits
CREATE TABLE IF NOT EXISTS tbl_product_attributes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    attr_name VARCHAR(100) NOT NULL COMMENT 'Type d''attribut (couleur, marque, taille, etc.)',
    attr_value TEXT NOT NULL COMMENT 'Valeur de l''attribut',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Index pour performance
    INDEX idx_product_id (product_id),
    INDEX idx_attr_name (attr_name),
    
    -- Contrainte unique pour éviter les doublons
    UNIQUE KEY unique_product_attr (product_id, attr_name),
    
    -- Clé étrangère
    FOREIGN KEY (product_id) REFERENCES tbl_product(p_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Attributs extraits par l''IA pour chaque produit';

-- Table pour le dictionnaire de recherche
CREATE TABLE IF NOT EXISTS tbl_search_dictionary (
    id INT AUTO_INCREMENT PRIMARY KEY,
    term VARCHAR(255) NOT NULL COMMENT 'Terme original',
    normalized_term VARCHAR(255) NOT NULL COMMENT 'Terme normalisé (minuscules, sans accents)',
    term_type VARCHAR(50) NOT NULL COMMENT 'Type de terme (couleur, marque, catégorie, etc.)',
    frequency INT DEFAULT 1 COMMENT 'Nombre de fois que le terme apparaît',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Index pour performance
    INDEX idx_term (term),
    INDEX idx_normalized (normalized_term),
    INDEX idx_term_type (term_type),
    INDEX idx_frequency (frequency),
    
    -- Contrainte unique
    UNIQUE KEY unique_term_type (term, term_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Dictionnaire de termes pour la recherche IA';

-- Table pour les synonymes
CREATE TABLE IF NOT EXISTS tbl_search_synonyms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    term VARCHAR(255) NOT NULL,
    synonym VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_term (term),
    INDEX idx_synonym (synonym),
    UNIQUE KEY unique_synonym (term, synonym)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Synonymes pour améliorer la recherche';

-- Exemples de données pour les synonymes
INSERT IGNORE INTO tbl_search_synonyms (term, synonym) VALUES
-- Couleurs
('noir', 'black'),
('blanc', 'white'),
('rouge', 'red'),
('bleu', 'blue'),
('vert', 'green'),
('jaune', 'yellow'),
('rose', 'pink'),
('gris', 'gray'),
-- Électronique
('téléphone', 'smartphone'),
('téléphone', 'mobile'),
('ordinateur', 'laptop'),
('ordinateur', 'pc'),
-- Vêtements
('pantalon', 'jean'),
('pull', 'sweater'),
('chaussures', 'shoes'),
('baskets', 'sneakers');

-- Vue pour faciliter les recherches
CREATE OR REPLACE VIEW vw_product_search_data AS
SELECT 
    p.p_id,
    p.p_name,
    p.p_description,
    p.p_current_price,
    p.p_featured_photo,
    GROUP_CONCAT(DISTINCT pa.attr_name) AS attributes_names,
    GROUP_CONCAT(DISTINCT pa.attr_value) AS attributes_values,
    GROUP_CONCAT(DISTINCT sd.normalized_term) AS search_terms
FROM tbl_product p
LEFT JOIN tbl_product_attributes pa ON pa.product_id = p.p_id
LEFT JOIN tbl_search_dictionary sd ON sd.term = pa.attr_value
WHERE p.p_is_active = 1
GROUP BY p.p_id;

-- Afficher les tables créées
SELECT 
    TABLE_NAME, 
    TABLE_ROWS, 
    ROUND(DATA_LENGTH / 1024 / 1024, 2) AS 'Size (MB)',
    TABLE_COMMENT
FROM information_schema.TABLES 
WHERE TABLE_SCHEMA = 'kimrah' 
AND TABLE_NAME IN (
    'tbl_product_attributes', 
    'tbl_search_dictionary', 
    'tbl_search_synonyms'
);

-- ========================================
-- REQUÊTES UTILES POUR VÉRIFICATION
-- ========================================

-- Voir les attributs d'un produit
-- SELECT * FROM tbl_product_attributes WHERE product_id = 123;

-- Voir les termes les plus fréquents
-- SELECT term, term_type, frequency 
-- FROM tbl_search_dictionary 
-- ORDER BY frequency DESC 
-- LIMIT 20;

-- Rechercher un produit par attribut
-- SELECT p.p_name, pa.attr_name, pa.attr_value
-- FROM tbl_product p
-- JOIN tbl_product_attributes pa ON pa.product_id = p.p_id
-- WHERE pa.attr_value LIKE '%Samsung%';

-- Statistiques des attributs
-- SELECT 
--     attr_name, 
--     COUNT(*) as count,
--     COUNT(DISTINCT product_id) as products
-- FROM tbl_product_attributes 
-- GROUP BY attr_name 
-- ORDER BY count DESC;
