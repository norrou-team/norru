-- Table pour stocker les signaux WebRTC (signaling)
-- Permet l'échange d'offres/réponses/candidats ICE via la base de données

CREATE TABLE IF NOT EXISTS tbl_webrtc_signals (
    signal_id INT AUTO_INCREMENT PRIMARY KEY,
    live_id INT NOT NULL,
    session_id VARCHAR(100) NOT NULL,
    signal_type VARCHAR(50) NOT NULL COMMENT 'offer, answer, ice-candidate',
    signal_data TEXT NOT NULL COMMENT 'JSON data',
    sender_role VARCHAR(20) NOT NULL COMMENT 'client ou provider',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    KEY idx_live_session (live_id, session_id),
    KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Signaux WebRTC pour communication peer-to-peer';

-- Index pour les requêtes fréquentes
CREATE INDEX idx_session_time ON tbl_webrtc_signals(session_id, created_at);

-- Nettoyer automatiquement les vieux signaux (optionnel - event scheduler)
-- DELIMITER $$
-- CREATE EVENT IF NOT EXISTS cleanup_webrtc_signals
-- ON SCHEDULE EVERY 10 MINUTE
-- DO
-- BEGIN
--     DELETE FROM tbl_webrtc_signals 
--     WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 MINUTE);
-- END$$
-- DELIMITER ;
