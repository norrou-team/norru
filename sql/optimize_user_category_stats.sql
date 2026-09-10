-- ===============================================
-- OPTIMISATION DE LA BASE DE DONNÉES
-- Système de statistiques utilisateur/catégorie
-- ===============================================

-- 1. TABLE tbl_analytics_events (optimisée)
-- ===============================================
ALTER TABLE tbl_analytics_events
ADD COLUMN IF NOT EXISTS processed_at DATETIME NULL AFTER processed,
ADD INDEX idx_processed_created (processed, created_at),
ADD INDEX idx_event_type_processed (event_type, processed),
ADD INDEX idx_product_id (product_id);

-- Optimiser la colonne processed (TINYINT au lieu de INT)
ALTER TABLE tbl_analytics_events 
MODIFY COLUMN processed TINYINT(1) DEFAULT 0;

-- 2. TABLE tbl_user_category_stats (structure optimisée)
-- ===============================================
CREATE TABLE IF NOT EXISTS tbl_user_category_stats (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cust_id INT UNSIGNED NULL,
    session_id VARCHAR(255) NULL,
    tcat_id INT UNSIGNED NOT NULL,
    mcat_id INT UNSIGNED NOT NULL,
    score INT UNSIGNED DEFAULT 0,
    last_event_at DATETIME NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Contraintes
    UNIQUE KEY unique_user_cat (cust_id, session_id, tcat_id, mcat_id),
    
    -- Index pour requêtes fréquentes
    INDEX idx_cust_score (cust_id, score DESC),
    INDEX idx_session_score (session_id, score DESC),
    INDEX idx_tcat_score (tcat_id, score DESC),
    INDEX idx_mcat_score (mcat_id, score DESC),
    INDEX idx_last_event (last_event_at),
    INDEX idx_updated_at (updated_at),
    
    -- Index composites pour recommandations
    INDEX idx_cust_tcat_score (cust_id, tcat_id, score DESC),
    INDEX idx_session_tcat_score (session_id, tcat_id, score DESC),
    
    -- Clés étrangères (optionnel, dépend de votre structure)
    FOREIGN KEY (tcat_id) REFERENCES tbl_top_category(tcat_id) ON DELETE CASCADE,
    FOREIGN KEY (mcat_id) REFERENCES tbl_mid_category(mcat_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
ROW_FORMAT=DYNAMIC;

-- 3. TABLE tbl_product (index optimisé)
-- ===============================================
ALTER TABLE tbl_product
ADD INDEX IF NOT EXISTS idx_categories (tcat_id, mcat_id);

-- 4. PROCÉDURE STOCKÉE pour mise à jour stats
-- ===============================================
DELIMITER $$

DROP PROCEDURE IF EXISTS sp_update_user_category_stats$$

CREATE PROCEDURE sp_update_user_category_stats(
    IN p_batch_size INT
)
BEGIN
    DECLARE v_processed_count INT DEFAULT 0;
    DECLARE v_error_count INT DEFAULT 0;
    
    -- Déclarer un handler pour les erreurs
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SELECT CONCAT('Erreur: ', v_error_count) AS result;
    END;
    
    START TRANSACTION;
    
    -- Mise à jour des stats en une seule requête
    INSERT INTO tbl_user_category_stats 
        (cust_id, session_id, tcat_id, mcat_id, score, last_event_at, updated_at)
    SELECT 
        ae.cust_id,
        ae.session_id,
        p.tcat_id,
        p.mcat_id,
        CASE ae.event_type
            WHEN 'product_view' THEN 1
            WHEN 'wishlist_add' THEN 3
            WHEN 'compare_add' THEN 4
            WHEN 'add_to_cart' THEN 6
            WHEN 'purchase' THEN 12
            ELSE 1
        END AS score,
        NOW() AS last_event_at,
        NOW() AS updated_at
    FROM tbl_analytics_events ae
    INNER JOIN tbl_product p ON ae.product_id = p.p_id
    WHERE ae.processed = 0
    AND ae.event_type IN ('product_view', 'wishlist_add', 'compare_add', 'add_to_cart', 'purchase')
    AND p.tcat_id IS NOT NULL
    AND p.mcat_id IS NOT NULL
    ORDER BY ae.created_at ASC
    LIMIT p_batch_size
    ON DUPLICATE KEY UPDATE
        score = score + VALUES(score),
        last_event_at = GREATEST(last_event_at, VALUES(last_event_at)),
        updated_at = VALUES(updated_at);
    
    SET v_processed_count = ROW_COUNT();
    
    -- Marquer les events comme traités
    UPDATE tbl_analytics_events ae
    INNER JOIN tbl_product p ON ae.product_id = p.p_id
    SET ae.processed = 1,
        ae.processed_at = NOW()
    WHERE ae.processed = 0
    AND ae.event_type IN ('product_view', 'wishlist_add', 'compare_add', 'add_to_cart', 'purchase')
    AND p.tcat_id IS NOT NULL
    AND p.mcat_id IS NOT NULL
    ORDER BY ae.created_at ASC
    LIMIT p_batch_size;
    
    COMMIT;
    
    SELECT v_processed_count AS events_processed;
END$$

DELIMITER ;

-- 5. TABLE DE CACHE pour recommandations
-- ===============================================
CREATE TABLE IF NOT EXISTS tbl_user_recommendations_cache (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cust_id INT UNSIGNED NULL,
    session_id VARCHAR(255) NULL,
    recommended_categories JSON NOT NULL,
    recommended_products JSON NULL,
    cache_expires_at DATETIME NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    UNIQUE KEY unique_user (cust_id, session_id),
    INDEX idx_expires (cache_expires_at),
    INDEX idx_cust_id (cust_id),
    INDEX idx_session_id (session_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. VUE MATÉRIALISÉE pour top catégories par utilisateur
-- ===============================================
CREATE OR REPLACE VIEW vw_user_top_categories AS
SELECT 
    cust_id,
    session_id,
    tcat_id,
    mcat_id,
    score,
    last_event_at,
    RANK() OVER (PARTITION BY COALESCE(cust_id, session_id) ORDER BY score DESC) as rank_score
FROM tbl_user_category_stats
WHERE last_event_at >= DATE_SUB(NOW(), INTERVAL 30 DAY);

-- 7. INDEX PARTIEL pour performance
-- ===============================================
-- Index pour events non traités uniquement (MySQL 8.0+)
-- ALTER TABLE tbl_analytics_events
-- ADD INDEX idx_unprocessed_events (created_at) WHERE processed = 0;

-- 8. NETTOYAGE AUTOMATIQUE des anciennes données
-- ===============================================
CREATE EVENT IF NOT EXISTS evt_cleanup_old_stats
ON SCHEDULE EVERY 1 DAY
STARTS CURRENT_TIMESTAMP
DO
BEGIN
    -- Supprimer les stats inactives depuis 90 jours
    DELETE FROM tbl_user_category_stats
    WHERE last_event_at < DATE_SUB(NOW(), INTERVAL 90 DAY)
    LIMIT 10000;
    
    -- Nettoyer le cache expiré
    DELETE FROM tbl_user_recommendations_cache
    WHERE cache_expires_at < NOW()
    LIMIT 5000;
    
    -- Archiver les anciens events traités
    DELETE FROM tbl_analytics_events
    WHERE processed = 1 
    AND processed_at < DATE_SUB(NOW(), INTERVAL 7 DAY)
    LIMIT 10000;
END;

-- 9. STATISTIQUES ET MONITORING
-- ===============================================
CREATE TABLE IF NOT EXISTS tbl_cron_execution_log (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cron_name VARCHAR(100) NOT NULL,
    events_processed INT DEFAULT 0,
    events_errors INT DEFAULT 0,
    execution_time_seconds DECIMAL(10,3),
    memory_usage_mb DECIMAL(10,2),
    status ENUM('success', 'error', 'timeout') DEFAULT 'success',
    error_message TEXT NULL,
    executed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_cron_name_date (cron_name, executed_at),
    INDEX idx_executed_at (executed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. FONCTION pour calculer le score de pertinence
-- ===============================================
DELIMITER $$

DROP FUNCTION IF EXISTS fn_calculate_category_relevance$$

CREATE FUNCTION fn_calculate_category_relevance(
    p_score INT,
    p_last_event_days_ago INT
) RETURNS DECIMAL(10,4)
DETERMINISTIC
BEGIN
    DECLARE v_time_decay DECIMAL(10,4);
    DECLARE v_relevance DECIMAL(10,4);
    
    -- Décroissance temporelle (plus c'est ancien, moins c'est pertinent)
    SET v_time_decay = POWER(0.95, p_last_event_days_ago);
    
    -- Score de pertinence = score * décroissance temporelle
    SET v_relevance = p_score * v_time_decay;
    
    RETURN v_relevance;
END$$

DELIMITER ;

-- ===============================================
-- OPTIMISATION DES TABLES EXISTANTES
-- ===============================================

-- Analyser et optimiser les tables
ANALYZE TABLE tbl_analytics_events;
ANALYZE TABLE tbl_user_category_stats;
ANALYZE TABLE tbl_product;

OPTIMIZE TABLE tbl_analytics_events;
OPTIMIZE TABLE tbl_user_category_stats;

-- ===============================================
-- REQUÊTES UTILES POUR MONITORING
-- ===============================================

/*
-- Vérifier les index utilisés
EXPLAIN SELECT * FROM tbl_analytics_events WHERE processed = 0 ORDER BY created_at LIMIT 500;

-- Statistiques des events
SELECT 
    event_type,
    COUNT(*) as total,
    SUM(CASE WHEN processed = 1 THEN 1 ELSE 0 END) as processed,
    SUM(CASE WHEN processed = 0 THEN 1 ELSE 0 END) as pending
FROM tbl_analytics_events
GROUP BY event_type;

-- Top catégories par utilisateur
SELECT 
    cust_id,
    tcat_id,
    mcat_id,
    score,
    last_event_at
FROM tbl_user_category_stats
WHERE cust_id = 123
ORDER BY score DESC
LIMIT 10;

-- Performance du cron
SELECT 
    DATE(executed_at) as date,
    COUNT(*) as executions,
    AVG(events_processed) as avg_processed,
    AVG(execution_time_seconds) as avg_time,
    SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) as errors
FROM tbl_cron_execution_log
WHERE cron_name = 'update_user_category_stats'
GROUP BY DATE(executed_at)
ORDER BY date DESC
LIMIT 30;
*/
