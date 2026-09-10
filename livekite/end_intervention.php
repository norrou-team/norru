<?php
/**
 * Terminer l'intervention
 * Appelé par le client OU le fournisseur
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
    
    if(!$session_id){
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'session_id manquant']);
        exit;
    }
    
    // Récupérer la session
    $stmt = $pdo->prepare("SELECT * FROM tbl_live_sessions WHERE session_id = :session_id");
    $stmt->execute([':session_id' => $session_id]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$session){
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'Session non trouvée']);
        exit;
    }
    
    $live_id = $session['live_id'];
    $provider_id = $session['provider_id'];
    $client_id = $session['client_id'];
    
    // Mettre à jour la session: status = 'ended'
    $updateStmt = $pdo->prepare("
        UPDATE tbl_live_sessions 
        SET status = 'ended', ended_at = NOW() 
        WHERE session_id = :session_id
    ");
    
    $updateStmt->execute([':session_id' => $session_id]);
    
    // CRÉER UN ÉVÉNEMENT UNIVERSEL QUE LES DEUX CÔTÉS PEUVENT VOIR
    // Event 1: Pour le CLIENT
    $eventStmt = $pdo->prepare("
        INSERT INTO tbl_live_events (live_id, cust_id, event_type, event_action, event_data, created_at)
        VALUES (:live_id, :cust_id, 'intervention', 'intervention_ended', :event_data, NOW())
    ");
    
    $eventStmt->execute([
        ':live_id' => $live_id,
        ':cust_id' => $client_id,
        ':event_data' => json_encode([
            'session_id' => $session_id,
            'provider_id' => $provider_id,
            'client_id' => $client_id,
            'ended_at' => date('Y-m-d H:i:s'),
            'reason' => 'intervention_ended'
        ])
    ]);
    
    // Event 2: Pour le PROVIDER
    $eventStmt2 = $pdo->prepare("
        INSERT INTO tbl_live_events (live_id, cust_id, event_type, event_action, event_data, created_at)
        VALUES (:live_id, :cust_id, 'intervention', 'intervention_ended', :event_data, NOW())
    ");
    
    $eventStmt2->execute([
        ':live_id' => $live_id,
        ':cust_id' => $provider_id,
        ':event_data' => json_encode([
            'session_id' => $session_id,
            'provider_id' => $provider_id,
            'client_id' => $client_id,
            'ended_at' => date('Y-m-d H:i:s'),
            'reason' => 'intervention_ended'
        ])
    ]);
    
    // Event 3: COMMANDE intervention_end pour compatibilité avec l'ancien système
    $cmdStmt = $pdo->prepare("
        INSERT INTO tbl_live_events (live_id, cust_id, event_type, event_action, event_data, created_at)
        VALUES (:live_id, :cust_id, 'command', 'intervention_end', :event_data, NOW())
    ");
    
    $cmdStmt->execute([
        ':live_id' => $live_id,
        ':cust_id' => $client_id,
        ':event_data' => json_encode([
            'session_id' => $session_id,
            'reason' => 'hangup',
            'timestamp' => date('Y-m-d H:i:s')
        ])
    ]);
    
    // Event 4: COMMANDE intervention_end AUSSI pour le provider
    $cmdStmt2 = $pdo->prepare("
        INSERT INTO tbl_live_events (live_id, cust_id, event_type, event_action, event_data, created_at)
        VALUES (:live_id, :cust_id, 'command', 'intervention_end', :event_data, NOW())
    ");
    
    $cmdStmt2->execute([
        ':live_id' => $live_id,
        ':cust_id' => $provider_id,
        ':event_data' => json_encode([
            'session_id' => $session_id,
            'reason' => 'hangup',
            'timestamp' => date('Y-m-d H:i:s')
        ])
    ]);
    
    ob_end_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Intervention terminée',
        'session_id' => $session_id
    ]);
    
} catch(Exception $e) {
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'error' => 'Erreur serveur: ' . $e->getMessage()
    ]);
}