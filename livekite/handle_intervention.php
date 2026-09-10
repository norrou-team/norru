<?php
/**
 * Accepter ou refuser une demande d'intervention
 * Pour le fournisseur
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
    
    $action = $_POST['action'] ?? null; // 'accept' ou 'refuse'
    $session_id = $_POST['session_id'] ?? null;
    $provider_id = $_POST['provider_id'] ?? null;
    $live_id = $_POST['live_id'] ?? null;
    
    if(!$action || !$session_id || !$provider_id || !$live_id){
        ob_end_clean();
        echo json_encode([
            'success'=>false,
            'error'=>'Paramètres manquants',
            'received'=>['action'=>$action,'session_id'=>$session_id,'provider_id'=>$provider_id,'live_id'=>$live_id]
        ]);
        exit;
    }
    
    $live_id = intval($live_id);
    $session_id = intval($session_id);
    $provider_id = intval($provider_id);
    
    // Vérifier que la session existe
    $checkStmt = $pdo->prepare("SELECT * FROM tbl_live_sessions WHERE session_id = :session_id");
    $checkStmt->execute([':session_id' => $session_id]);
    $session = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$session){
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'Session introuvable']);
        exit;
    }
    
    // Vérifier que le live existe
    $verifyStmt = $pdo->prepare("SELECT live_id FROM tbl_lives WHERE live_id = :live_id");
    $verifyStmt->execute([':live_id' => $live_id]);
    $liveData = $verifyStmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$liveData){
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'Live introuvable']);
        exit;
    }
    
    $newStatus = null;
    $eventAction = null;
    
    if($action === 'accept'){
        $newStatus = 'active';
        $eventAction = 'intervention_accepted';
    } else if($action === 'refuse'){
        $newStatus = 'refused';
        $eventAction = 'intervention_refused';
    } else {
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'Action inconnue: '.$action]);
        exit;
    }
    
    // Mettre à jour la session
    $updateStmt = $pdo->prepare("
        UPDATE tbl_live_sessions 
        SET status = :status,
            provider_id = :provider_id,
            started_at = CASE WHEN :status = 'active' THEN NOW() ELSE started_at END
        WHERE session_id = :session_id
    ");
    
    $updateStmt->execute([
        ':status' => $newStatus,
        ':provider_id' => $provider_id,
        ':session_id' => $session_id
    ]);
    
    // Enregistrer l'événement
    $eventData = json_encode([
        'session_id' => $session_id,
        'provider_id' => $provider_id,
        'client_id' => $session['client_id'],
        'room_name' => $session['room_name'],
        'action' => $action
    ]);
    
    $eventStmt = $pdo->prepare("
        INSERT INTO tbl_live_events (live_id, cust_id, event_type, event_action, event_data, created_at)
        VALUES (:live_id, :cust_id, 'intervention', :event_action, :event_data, NOW())
    ");
    
    $eventStmt->execute([
        ':live_id' => $live_id,
        ':cust_id' => $provider_id,
        ':event_action' => $eventAction,
        ':event_data' => $eventData
    ]);
    
    ob_end_clean();
    echo json_encode([
        'success' => true,
        'message' => $action === 'accept' ? 'Intervention acceptée' : 'Intervention refusée',
        'new_status' => $newStatus,
        'session_id' => $session_id
    ]);
    
} catch(Exception $e) {
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
