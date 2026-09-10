<?php
/**
 * Envoyer une commande au client (activer/désactiver caméra, micro, etc.)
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
    
    $session_id = $_POST['session_id'] ?? null;
    $live_id = $_POST['live_id'] ?? null;
    $command = $_POST['command'] ?? null; // 'camera_on', 'camera_off', 'mic_on', 'mic_off'
    $provider_id = $_POST['provider_id'] ?? null;
    
    if(!$session_id || !$live_id || !$command || !$provider_id){
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'Paramètres manquants']);
        exit;
    }
    
    $live_id = intval($live_id);
    $provider_id = intval($provider_id);
    
    // Vérifier que la session existe et est active
    $checkStmt = $pdo->prepare("SELECT * FROM tbl_live_sessions WHERE session_id = :session_id AND live_id = :live_id AND status = 'active'");
    $checkStmt->execute([':session_id' => $session_id, ':live_id' => $live_id]);
    $session = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$session){
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'Session non active']);
        exit;
    }
    
    // Vérifier que c'est bien le fournisseur
    if($session['provider_id'] != $provider_id){
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'Non autorisé']);
        exit;
    }
    
    // Enregistrer la commande dans un endpoint qu'on pourra poller
    $commandData = json_encode([
        'command' => $command,
        'sent_by' => 'provider',
        'sent_at' => date('Y-m-d H:i:s')
    ]);
    
    $eventStmt = $pdo->prepare("
        INSERT INTO tbl_live_events (live_id, cust_id, event_type, event_action, event_data, created_at)
        VALUES (:live_id, :cust_id, 'command', :command, :event_data, NOW())
    ");
    
    $eventStmt->execute([
        ':live_id' => $live_id,
        ':cust_id' => $provider_id,
        ':command' => $command,
        ':event_data' => $commandData
    ]);
    
    ob_end_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Commande envoyée',
        'command' => $command,
        'session_id' => $session_id
    ]);
    
} catch(Exception $e) {
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
