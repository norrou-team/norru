<?php
/**
 * DEBUG: Voir toutes les sessions dans la base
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
    
    // Récupérer TOUTES les sessions
    $stmt = $pdo->query("SELECT * FROM tbl_live_sessions ORDER BY created_at DESC LIMIT 20");
    $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Compter par statut
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM tbl_live_sessions GROUP BY status");
    $counts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    ob_end_clean();
    echo json_encode([
        'success'=>true,
        'sessions'=>$sessions,
        'counts'=>$counts,
        'total'=>count($sessions)
    ]);
    
} catch(Exception $e) {
    ob_end_clean();
    echo json_encode([
        'success'=>false,
        'error'=>$e->getMessage()
    ]);
}
