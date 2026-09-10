<?php
/**
 * Nettoyer les vieilles sessions (plus de 10 minutes)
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
    
    // Supprimer les sessions pending de plus de 10 minutes
    $stmt = $pdo->prepare("DELETE FROM tbl_live_sessions 
                          WHERE status='pending' 
                          AND created_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
    $stmt->execute();
    $deletedPending = $stmt->rowCount();
    
    // Marquer les sessions actives de plus de 30 minutes comme terminées
    $stmt = $pdo->prepare("UPDATE tbl_live_sessions 
                          SET status='ended', ended_at=NOW() 
                          WHERE status='active' 
                          AND started_at < DATE_SUB(NOW(), INTERVAL 30 MINUTE)");
    $stmt->execute();
    $endedActive = $stmt->rowCount();
    
    ob_end_clean();
    echo json_encode([
        'success'=>true,
        'deleted_pending'=>$deletedPending,
        'ended_active'=>$endedActive,
        'message'=>"Nettoyage: $deletedPending pending supprimées, $endedActive actives terminées"
    ]);
    
} catch(Exception $e) {
    ob_end_clean();
    echo json_encode([
        'success'=>false,
        'error'=>$e->getMessage()
    ]);
}
