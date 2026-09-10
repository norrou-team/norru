<?php
/**
 * Enregistrer un ICE candidate (provider, client ou spectateur)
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
    $candidate = isset($input['candidate']) ? $input['candidate'] : null;
    $role = isset($input['role']) ? $input['role'] : 'spectator'; // provider, client, spectator
    
    if(!$session_id || !$candidate) {
        throw new Exception('Paramètres manquants');
    }
    
    // Enregistrer le candidate
    $stmt = $pdo->prepare("
        INSERT INTO tbl_ice_candidates (session_id, cust_id, role, candidate_data, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([
        $session_id,
        $cust_id,
        $role,
        json_encode($candidate)
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'ICE candidate enregistré',
        'candidate_id' => $pdo->lastInsertId()
    ]);
    
} catch(Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
