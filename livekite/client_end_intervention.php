<?php
/**
 * Client: Terminer l'intervention
 * Le client notifie qu'il a terminé l'intervention
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
ob_start();

try {
    require_once('../style/admin/inc/config.php');
    
    if(!isset($pdo)) {
        ob_end_clean();
        echo json_encode(['success' => false, 'error' => 'PDO non disponible']);
        exit;
    }
    
    $session_id = $_POST['session_id'] ?? null;
    $live_id = $_POST['live_id'] ?? null;
    $client_id = $_POST['client_id'] ?? null;
    
    if(!$session_id || !$live_id) {
        ob_end_clean();
        echo json_encode(['success' => false, 'error' => 'Paramètres manquants']);
        exit;
    }
    
    $live_id = intval($live_id);
    
    // 1. Récupérer la session pour trouver le provider_id
    $stmt = $pdo->prepare("
        SELECT provider_id FROM tbl_live_sessions 
        WHERE session_id = :session_id AND live_id = :live_id
    ");
    $stmt->execute([
        ':session_id' => $session_id,
        ':live_id' => $live_id
    ]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $provider_id = $session ? $session['provider_id'] : null;
    
    // 2. Enregistrer l'événement "client a terminé" (important pour le polling du provider!)
    $stmt = $pdo->prepare("
        INSERT INTO tbl_live_events 
        (live_id, cust_id, event_type, event_action, event_data, created_at)
        VALUES 
        (:live_id, :cust_id, 'intervention', 'client_ended', :event_data, NOW())
    ");
    
    $event_data = json_encode([
        'session_id' => $session_id,
        'client_id' => $client_id,
        'provider_id' => $provider_id,
        'action' => 'client_ended',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
    $stmt->execute([
        ':live_id' => $live_id,
        ':cust_id' => intval($client_id),
        ':event_data' => $event_data
    ]);
    
    error_log("CLIENT_END_INTERVENTION: live_id=$live_id, session_id=$session_id, provider_id=$provider_id");
    
    // 3. Mettre à jour le statut de la session
    $stmt = $pdo->prepare("
        UPDATE tbl_live_sessions 
        SET status = 'ended', ended_at = NOW()
        WHERE session_id = :session_id AND live_id = :live_id
    ");
    
    $stmt->execute([
        ':session_id' => $session_id,
        ':live_id' => $live_id
    ]);
    
    ob_end_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Intervention terminée par le client',
        'session_id' => $session_id,
        'live_id' => $live_id,
        'provider_id' => $provider_id
    ]);
    
} catch(Exception $e) {
    ob_end_clean();
    error_log("CLIENT_END_INTERVENTION ERROR: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>

