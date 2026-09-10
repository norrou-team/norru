<?php
/**
 * Récupérer l'offre WebRTC créée par le client pour un spectateur
 */
header('Content-Type: application/json');
ob_start();
require_once '../../admin/inc/config.php';
ob_end_clean();

try {
    $spectator_id = $_GET['spectator_id'] ?? '';
    $session_id = $_GET['session_id'] ?? '';
    
    if(!$spectator_id || !$session_id) {
        throw new Exception('Paramètres manquants');
    }
    
    // Créer la table si n'existe pas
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
    
    // Chercher l'offre créée par le client
    $stmt = $pdo->prepare("
        SELECT offer_sdp, offer_type
        FROM tbl_spectator_offers
        WHERE spectator_id = ? AND session_id = ?
        ORDER BY created_at DESC
        LIMIT 1
    ");
    
    $stmt->execute([$spectator_id, $session_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($row && $row['offer_sdp']) {
        echo json_encode([
            'success' => true,
            'has_offer' => true,
            'offer' => [
                'type' => $row['offer_type'] ?? 'offer',
                'sdp' => $row['offer_sdp']
            ]
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'has_offer' => false,
            'message' => 'Offre pas encore disponible'
        ]);
    }
    
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>