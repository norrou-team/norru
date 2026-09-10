<?php
/**
 * Provider: Vérifier si le client a terminé l'intervention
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
    
    $session_id = $_GET['session_id'] ?? null;
    $live_id = $_GET['live_id'] ?? null;
    
    if(!$session_id || !$live_id) {
        ob_end_clean();
        echo json_encode(['success' => false, 'error' => 'Paramètres manquants']);
        exit;
    }
    
    $live_id = intval($live_id);
    
    // 🔍 DEBUG: Log pour vérifier la requête
    error_log("CHECK_CLIENT_STATUS: session_id=$session_id, live_id=$live_id");
    
    // Vérifier si l'événement "client_ended" existe pour ce live
    $stmt = $pdo->prepare("
        SELECT id, event_data, created_at FROM tbl_live_events 
        WHERE live_id = :live_id 
        AND event_type = 'intervention'
        AND event_action = 'client_ended'
        ORDER BY created_at DESC
        LIMIT 1
    ");
    
    $stmt->execute([':live_id' => $live_id]);
    $clientEndedEvent = $stmt->fetch(PDO::FETCH_ASSOC);
    
    error_log("CHECK_CLIENT_STATUS RESULT: " . ($clientEndedEvent ? "FOUND EVENT" : "NO EVENT"));
    
    ob_end_clean();
    echo json_encode([
        'success' => true,
        'session_id' => $session_id,
        'live_id' => $live_id,
        'client_ended' => !empty($clientEndedEvent),
        'event' => $clientEndedEvent,
        'message' => $clientEndedEvent ? 'Client has ended' : 'Client still connected'
    ]);
    
} catch(Exception $e) {
    ob_end_clean();
    error_log("CHECK_CLIENT_STATUS ERROR: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
