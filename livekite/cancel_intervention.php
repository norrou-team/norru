<?php
/**
 * Client annule sa demande d'intervention (si elle est encore en attente)
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
ob_start();
error_reporting(0);

try {
    require_once('../style/admin/inc/config.php');
    
    if(!isset($pdo)){
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'PDO non disponible']);
        exit;
    }
    
    $session_id = $_POST['session_id'] ?? null;
    $live_id = $_POST['live_id'] ?? null;
    $client_id = $_POST['client_id'] ?? null;
    
    if(!$session_id || !$live_id){
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'Paramètres manquants']);
        exit;
    }
    
    $session_id = intval($session_id);
    $live_id = intval($live_id);
    $client_id = intval($client_id);
    
    // Vérifier que la session existe et est toujours pending
    $checkStmt = $pdo->prepare("SELECT * FROM tbl_live_sessions WHERE session_id = :session_id AND client_id = :client_id");
    $checkStmt->execute([':session_id' => $session_id, ':client_id' => $client_id]);
    $session = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$session){
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'Session introuvable']);
        exit;
    }
    
    if($session['status'] !== 'pending'){
        ob_end_clean();
        echo json_encode([
            'success'=>false,
            'error'=>'Impossible d\'annuler - statut: '.$session['status']
        ]);
        exit;
    }
    
    // Marquer comme cancelled
    $updateStmt = $pdo->prepare("
        UPDATE tbl_live_sessions 
        SET status = 'cancelled', ended_at = NOW()
        WHERE session_id = :session_id
    ");
    
    $updateStmt->execute([':session_id' => $session_id]);
    
    // Enregistrer l'événement
    $eventData = json_encode([
        'session_id' => $session_id,
        'client_id' => $client_id
    ]);
    
    $eventStmt = $pdo->prepare("
        INSERT INTO tbl_live_events (live_id, cust_id, event_type, event_action, event_data, created_at)
        VALUES (:live_id, :client_id, 'intervention', 'client_cancel_after_wait', :event_data, NOW())
    ");
    
    $eventStmt->execute([
        ':live_id' => $live_id,
        ':client_id' => $client_id,
        ':event_data' => $eventData
    ]);
    
    ob_end_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Demande annulée',
        'session_id' => $session_id
    ]);
    
} catch(Exception $e) {
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
