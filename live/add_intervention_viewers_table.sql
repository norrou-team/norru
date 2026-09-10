-- Table pour suivre quels spectateurs regardent les interventions
CREATE TABLE IF NOT EXISTS tbl_intervention_viewers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT NOT NULL,
    viewer_id INT NOT NULL,
    started_watching_at DATETIME NOT NULL,
    stopped_watching_at DATETIME DEFAULT NULL,
    last_activity DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_watching TINYINT(1) DEFAULT 1,
    
    -- Index pour les requêtes fréquentes
    INDEX idx_session_viewer (session_id, viewer_id),
    INDEX idx_session_watching (session_id, is_watching),
    INDEX idx_last_activity (last_activity),
    
    -- Contrainte pour éviter les doublons
    UNIQUE KEY unique_session_viewer (session_id, viewer_id),
    
    -- Clés étrangères
    FOREIGN KEY (session_id) REFERENCES tbl_live_sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (viewer_id) REFERENCES tbl_customer(customer_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Supprimer les anciennes entrées (plus de 24h)
CREATE EVENT IF NOT EXISTS cleanup_old_intervention_viewers
ON SCHEDULE EVERY 6 HOUR
DO
    DELETE FROM tbl_intervention_viewers 
    WHERE last_activity < DATE_SUB(NOW(), INTERVAL 24 HOUR);
