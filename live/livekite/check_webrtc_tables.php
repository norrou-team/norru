<?php
/**
 * Vérifier que toutes les tables WebRTC existent
 */
session_start();
require_once '../../admin/inc/config.php';
header('Content-Type: application/json');

try {
    $tables = [
        'tbl_webrtc_signals',
        'tbl_webrtc_signaling',
        'tbl_spectator_connections',
        'tbl_ice_candidates'
    ];
    
    $existingTables = [];
    $missingTables = [];
    
    foreach($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if($stmt->rowCount() > 0) {
            $existingTables[] = $table;
        } else {
            $missingTables[] = $table;
        }
    }
    
    if(count($missingTables) > 0) {
        // Créer les tables manquantes automatiquement
        
        // tbl_webrtc_signaling
        if(in_array('tbl_webrtc_signaling', $missingTables)) {
            $pdo->exec("CREATE TABLE tbl_webrtc_signaling (
                id INT AUTO_INCREMENT PRIMARY KEY,
                session_id VARCHAR(50) NOT NULL,
                cust_id INT NOT NULL DEFAULT 0,
                role VARCHAR(20) NOT NULL,
                sdp_offer TEXT NULL,
                sdp_answer TEXT NULL,
                sdp_type VARCHAR(20) NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY idx_session (session_id),
                KEY idx_role (role)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $existingTables[] = 'tbl_webrtc_signaling';
        }
        
        // tbl_spectator_connections
        if(in_array('tbl_spectator_connections', $missingTables)) {
            $pdo->exec("CREATE TABLE tbl_spectator_connections (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $existingTables[] = 'tbl_spectator_connections';
        }
        
        // tbl_ice_candidates
        if(in_array('tbl_ice_candidates', $missingTables)) {
            $pdo->exec("CREATE TABLE tbl_ice_candidates (
                id INT AUTO_INCREMENT PRIMARY KEY,
                session_id VARCHAR(50) NOT NULL,
                cust_id INT NOT NULL,
                role VARCHAR(20) NOT NULL,
                candidate_data TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                KEY idx_session (session_id),
                KEY idx_role (role),
                KEY idx_session_role (session_id, role)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $existingTables[] = 'tbl_ice_candidates';
        }
    }
    
    echo json_encode([
        'success' => true,
        'tables' => $existingTables,
        'created' => array_diff($existingTables, array_diff($tables, $missingTables)),
        'message' => count($missingTables) > 0 ? 'Tables créées automatiquement' : 'Toutes les tables existent'
    ]);
    
} catch(Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
