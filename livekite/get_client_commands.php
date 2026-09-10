<?php
/**
 * Client: Récupérer les commandes du fournisseur
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
ob_start();

try {
    require_once('../style/admin/inc/config.php');
    
    if(!isset($pdo)){
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'PDO non disponible']);
        exit;
    }
    
    $session_id = $_GET['session_id'] ?? null;
    $live_id = $_GET['live_id'] ?? null;
    
    if(!$session_id || !$live_id){
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'Paramètres manquants']);
        exit;
    }
    
    $live_id = intval($live_id);
    
    // Récupérer les commandes non traitées depuis 10 secondes
    $stmt = $pdo->prepare("
        SELECT 
            event_action as command,
            event_data,
            created_at
        FROM tbl_live_events
        WHERE live_id = :live_id
        AND event_type = 'command'
        AND created_at > DATE_SUB(NOW(), INTERVAL 10 SECOND)
        ORDER BY created_at DESC
        LIMIT 5
    ");
    
    $stmt->execute([':live_id' => $live_id]);
    $commands = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Debug log
    error_log("get_client_commands: live_id=$live_id, session_id=$session_id, found=" . count($commands));
    
    ob_end_clean();
    echo json_encode([
        'success' => true,
        'commands' => $commands,
        'count' => count($commands),
        'query_debug' => [
            'live_id' => $live_id,
            'session_id' => $session_id,
            'commands_found' => count($commands)
        ]
    ]);
    
} catch(Exception $e) {
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
