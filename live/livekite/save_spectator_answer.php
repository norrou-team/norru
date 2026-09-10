<?php
/**
 * Enregistrer l'answer du spectateur
 */
header('Content-Type: application/json');
ob_start();
require_once '../../admin/inc/config.php';
ob_end_clean();

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $session_id = $input['session_id'] ?? '';
    $spectator_id = $input['spectator_id'] ?? '';
    $answer = $input['answer'] ?? null;
    
    if(!$session_id || !$spectator_id || !$answer) {
        throw new Exception('Paramètres manquants');
    }
    
    // Créer table des answers si n'existe pas
    $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_spectator_answers (
        id INT PRIMARY KEY AUTO_INCREMENT,
        session_id VARCHAR(100),
        spectator_id VARCHAR(100),
        answer_sdp TEXT,
        answer_type VARCHAR(20),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_session(session_id),
        INDEX idx_spectator(spectator_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // Enregistrer l'answer
    $stmt = $pdo->prepare("
        INSERT INTO tbl_spectator_answers 
        (session_id, spectator_id, answer_sdp, answer_type)
        VALUES (?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $session_id,
        $spectator_id,
        $answer['sdp'],
        $answer['type'] ?? 'answer'
    ]);
    
    // Marquer la demande comme complétée
    $pdo->prepare("
        UPDATE tbl_spectator_requests 
        SET status = 'completed'
        WHERE spectator_id = ? AND session_id = ?
    ")->execute([$spectator_id, $session_id]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Answer enregistrée'
    ]);
    
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>