<?php
/**
 * Récupérer les demandes d'intervention en attente pour un live
 * Pour le fournisseur/provider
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
    
    $live_id = $_GET['live_id'] ?? null;
    $provider_id = $_GET['provider_id'] ?? null;
    
    if(!$live_id){
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'live_id requis']);
        exit;
    }
    
    // Récupérer les sessions en attente (pending)
    $stmt = $pdo->prepare("
        SELECT 
            s.session_id,
            s.live_id,
            s.client_id,
            s.provider_id,
            s.room_name,
            s.status,
            s.created_at,
            c.cust_name as client_name,
            c.photo_profil as client_photo,
            TIMESTAMPDIFF(SECOND, s.created_at, NOW()) as waiting_seconds
        FROM tbl_live_sessions s
        LEFT JOIN tbl_customer c ON c.cust_id = s.client_id
        WHERE s.live_id = :live_id
        AND s.status = 'pending'
        AND s.created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)
        ORDER BY s.created_at ASC
    ");
    
    $stmt->execute([':live_id' => $live_id]);
    $pending = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer aussi les événements récents (dernières 2 minutes)
    $eventsStmt = $pdo->prepare("
        SELECT 
            e.id,
            e.live_id,
            e.cust_id,
            e.event_type,
            e.event_action,
            e.event_data,
            e.created_at,
            c.cust_name,
            c.photo_profil
        FROM tbl_live_events e
        LEFT JOIN tbl_customer c ON c.cust_id = e.cust_id
        WHERE e.live_id = :live_id
        AND e.event_action IN ('request_intervene', 'intervention_waiting')
        AND e.created_at > DATE_SUB(NOW(), INTERVAL 2 MINUTE)
        ORDER BY e.created_at DESC
        LIMIT 20
    ");
    
    $eventsStmt->execute([':live_id' => $live_id]);
    $recentEvents = $eventsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    ob_end_clean();
    echo json_encode([
        'success' => true,
        'pending_requests' => $pending,
        'count' => count($pending),
        'recent_events' => $recentEvents
    ]);
    
} catch(Exception $e) {
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
