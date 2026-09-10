<?php
/**
 * Demande au client de créer une offre WebRTC pour un spectateur
 */
header('Content-Type: application/json');
ob_start();
require_once '../../admin/inc/config.php';
ob_end_clean();

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $session_id = $input['session_id'] ?? '';
    $client_id = $input['client_id'] ?? '';
    $spectator_id = $input['spectator_id'] ?? '';
    $spectator_cust_id = $input['spectator_cust_id'] ?? '';
    
    if(!$session_id || !$client_id || !$spectator_id) {
        throw new Exception('Paramètres manquants');
    }
    
    // Créer la table des demandes spectateurs si n'existe pas
    $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_spectator_requests (
        id INT PRIMARY KEY AUTO_INCREMENT,
        session_id VARCHAR(100),
        client_id INT,
        spectator_id VARCHAR(100),
        spectator_cust_id INT,
        status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_session(session_id),
        INDEX idx_spectator(spectator_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // Enregistrer la demande
    $stmt = $pdo->prepare("
        INSERT INTO tbl_spectator_requests 
        (session_id, client_id, spectator_id, spectator_cust_id, status)
        VALUES (?, ?, ?, ?, 'pending')
    ");
    
    $stmt->execute([$session_id, $client_id, $spectator_id, $spectator_cust_id]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Demande enregistrée',
        'spectator_id' => $spectator_id
    ]);
    
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>