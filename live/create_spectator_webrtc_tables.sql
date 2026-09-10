-- Tables pour la signalisation WebRTC des spectateurs

-- Table pour stocker les connexions des spectateurs
CREATE TABLE IF NOT EXISTS tbl_spectator_connections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(50) NOT NULL,
    spectator_id VARCHAR(100) NOT NULL,
    cust_id INT NOT NULL,
    sdp_answer TEXT NULL,
    sdp_type VARCHAR(20) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_spectator (session_id, spectator_id),
    KEY idx_session (session_id),
    KEY idx_cust (cust_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table pour stocker les ICE candidates
CREATE TABLE IF NOT EXISTS tbl_ice_candidates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(50) NOT NULL,
    cust_id INT NOT NULL,
    role VARCHAR(20) NOT NULL, -- provider, client, spectator
    candidate_data TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    KEY idx_session (session_id),
    KEY idx_role (role),
    KEY idx_session_role (session_id, role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table pour stocker les offres/réponses SDP (si pas déjà existante)
CREATE TABLE IF NOT EXISTS tbl_webrtc_signaling (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(50) NOT NULL,
    cust_id INT NOT NULL,
    role VARCHAR(20) NOT NULL, -- provider, client
    sdp_offer TEXT NULL,
    sdp_answer TEXT NULL,
    sdp_type VARCHAR(20) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_session (session_id),
    KEY idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
