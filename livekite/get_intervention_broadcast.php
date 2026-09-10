<?php
/**
 * Récupérer les sessions d'intervention active pour diffuser aux spectateurs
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
    
    // Récupérer toutes les interventions actives
    $stmt = $pdo->prepare("
        SELECT 
            s.session_id,
            s.live_id,
            s.client_id,
            s.provider_id,
            s.status,
            s.created_at,
            s.started_at,
            c.cust_name as client_name,
            c.photo_profil as client_photo,
            c.cust_city as client_city,
            l.viewers as live_viewers,
            TIMESTAMPDIFF(SECOND, s.started_at, NOW()) as duration_seconds
        FROM tbl_live_sessions s
        LEFT JOIN tbl_customer c ON c.cust_id = s.client_id
        LEFT JOIN tbl_lives l ON l.live_id = s.live_id
        WHERE s.status = 'active'
        AND s.started_at IS NOT NULL
        AND s.started_at > DATE_SUB(NOW(), INTERVAL 30 MINUTE)
        ORDER BY s.started_at DESC
        LIMIT 10
    ");
    
    $stmt->execute();
    $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    ob_end_clean();
    echo json_encode([
        'success' => true,
        'active_sessions' => $sessions,
        'count' => count($sessions),
        'viewer_count' => !empty($sessions) ? (int)$sessions[0]['live_viewers'] : 0,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch(Exception $e) {
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
