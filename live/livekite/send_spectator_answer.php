<?php
/**
 * Enregistrer la réponse SDP d'un spectateur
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
    
    // Récupérer les données
    $input = json_decode(file_get_contents('php://input'), true);
    $session_id = isset($input['session_id']) ? $input['session_id'] : null;
    $spectator_id = isset($input['spectator_id']) ? $input['spectator_id'] : null;
    $answer = isset($input['answer']) ? $input['answer'] : null;
    
    if(!$session_id || !$spectator_id || !$answer) {
        throw new Exception('Paramètres manquants');
    }
    
    // Enregistrer la réponse SDP
    $stmt = $pdo->prepare("
        UPDATE tbl_spectator_connections 
        SET sdp_answer = ?, sdp_type = 'answer', updated_at = NOW()
        WHERE session_id = ? AND spectator_id = ? AND cust_id = ?
    ");
    
    $stmt->execute([
        json_encode($answer),
        $session_id,
        $spectator_id,
        $cust_id
    ]);
    
    if($stmt->rowCount() > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Réponse SDP enregistrée'
        ]);
    } else {
        throw new Exception('Impossible d\'enregistrer la réponse');
    }
    
} catch(Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
