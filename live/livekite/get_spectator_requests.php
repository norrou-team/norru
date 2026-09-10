<?php
/**
 * Récupérer les demandes de spectateurs en attente
 */
header('Content-Type: application/json');
ob_start();
require_once '../../admin/inc/config.php';
ob_end_clean();

try {
    $session_id = $_GET['session_id'] ?? '';
    
    if(!$session_id) {
        throw new Exception('session_id manquant');
    }
    
    // Créer la table si n'existe pas
    $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_spectator_requests (
        id INT PRIMARY KEY AUTO_INCREMENT,
        session_id VARCHAR(100),
        client_id INT,
        spectator_id VARCHAR(100),
        spectator_cust_id INT,
        status ENUM('pending', 'processing', 'completed', 'failed') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_session(session_id),
        INDEX idx_spectator(spectator_id),
        INDEX idx_status(status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // Récupérer demandes pending
    $stmt = $pdo->prepare("
        SELECT spectator_id, client_id, spectator_cust_id, created_at
        FROM tbl_spectator_requests
        WHERE session_id = ? AND status = 'pending'
        ORDER BY created_at ASC
    ");
    
    $stmt->execute([$session_id]);
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Marquer comme "en cours"
    if(!empty($requests)) {
        $spectatorIds = array_column($requests, 'spectator_id');
        $placeholders = implode(',', array_fill(0, count($spectatorIds), '?'));
        
        $updateStmt = $pdo->prepare("
            UPDATE tbl_spectator_requests
            SET status = 'processing'
            WHERE spectator_id IN ($placeholders) AND session_id = ?
        ");
        
        $updateStmt->execute(array_merge($spectatorIds, [$session_id]));
    }
    
    echo json_encode([
        'success' => true,
        'requests' => $requests
    ]);
    
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>