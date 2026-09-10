<?php
/**
 * Récupérer l'offre SDP pour qu'un spectateur puisse voir une intervention
 */
session_start();
require_once '../../admin/inc/config.php';
header('Content-Type: application/json');

try {
    // Vérifier la connexion
    if(!isset($_SESSION['customer']) || !$_SESSION['customer']['cust_id']) {
        throw new Exception('Non authentifié');
    }
    
    $cust_id = (int)$_SESSION['customer']['cust_id'];
    
    // Créer les tables si elles n'existent pas
    $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_webrtc_signaling (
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
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_spectator_connections (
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
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_ice_candidates (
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
    
    // Récupérer les données de la requête
    $input = json_decode(file_get_contents('php://input'), true);
    $session_id = isset($input['session_id']) ? $input['session_id'] : null;
    $spectator_id = isset($input['spectator_id']) ? $input['spectator_id'] : null;
    $action = isset($input['action']) ? $input['action'] : '';
    
    if(!$session_id || !$spectator_id) {
        throw new Exception('Paramètres manquants');
    }
    
    // Vérifier que la session d'intervention existe et est active
    $stmt = $pdo->prepare("
        SELECT ls.*, l.live_id, l.seller_id as boutique_id
        FROM tbl_live_sessions ls
        INNER JOIN tbl_lives l ON ls.live_id = l.live_id
        WHERE ls.session_id = ? AND ls.status = 'active'
    ");
    $stmt->execute([$session_id]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$session) {
        throw new Exception('Session d\'intervention non trouvée ou inactive');
    }
    
    // Récupérer l'offre SDP stockée pour cette session (du provider ou du client qui intervient)
    // Dans un vrai système WebRTC, il faut que le provider ou le client ait déjà créé son offre
    // Pour simplifier, on va récupérer l'offre stockée dans la table tbl_webrtc_signaling
    
    $stmt = $pdo->prepare("
        SELECT sdp_offer, sdp_type 
        FROM tbl_webrtc_signaling 
        WHERE session_id = ? AND sdp_offer IS NOT NULL 
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$session_id]);
    $signaling = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($signaling && $signaling['sdp_offer']) {
        // Enregistrer que ce spectateur demande le stream
        $stmt = $pdo->prepare("
            INSERT INTO tbl_spectator_connections (session_id, spectator_id, cust_id, created_at)
            VALUES (?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE created_at = NOW()
        ");
        $stmt->execute([$session_id, $spectator_id, $cust_id]);
        
        echo json_encode([
            'success' => true,
            'offer' => [
                'type' => 'offer',
                'sdp' => $signaling['sdp_offer']
            ],
            'session' => [
                'session_id' => $session_id,
                'live_id' => $session['live_id'],
                'client_id' => $session['client_id']
            ]
        ]);
    } else {
        // Pas d'offre disponible - demander au provider/client de créer une
        echo json_encode([
            'success' => false,
            'error' => 'Aucune offre SDP disponible pour cette session',
            'action_needed' => 'wait_for_offer'
        ]);
    }
    
} catch(Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
