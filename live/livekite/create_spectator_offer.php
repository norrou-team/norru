<?php
/**
 * Créer l'offre WebRTC pour les spectateurs (appelé par le CLIENT)
 */
header('Content-Type: application/json');
ob_start();
require_once '../../admin/inc/config.php';
ob_end_clean();

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $session_id = $input['session_id'] ?? '';
    $spectator_id = $input['spectator_id'] ?? '';
    $offer = $input['offer'] ?? null;
    
    if(!$session_id || !$spectator_id || !$offer) {
        throw new Exception('Paramètres manquants');
    }
    
    // Créer table des offres si n'existe pas
    $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_spectator_offers (
        id INT PRIMARY KEY AUTO_INCREMENT,
        session_id VARCHAR(100),
        spectator_id VARCHAR(100),
        offer_sdp TEXT,
        offer_type VARCHAR(20),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_session(session_id),
        INDEX idx_spectator(spectator_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // Enregistrer l'offre
    $stmt = $pdo->prepare("
        INSERT INTO tbl_spectator_offers 
        (session_id, spectator_id, offer_sdp, offer_type)
        VALUES (?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $session_id,
        $spectator_id,
        $offer['sdp'],
        $offer['type'] ?? 'offer'
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Offre enregistrée'
    ]);
    
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>