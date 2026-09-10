<?php
/**
 * Récupérer les lives actifs
 */
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json');

try {
    $configPath = __DIR__ . '/config.php';
    
    if(!file_exists($configPath)) {
        echo json_encode([
            'success' => false,
            'error' => 'Config file not found',
            'path' => $configPath
        ]);
        exit;
    }
    
    require_once $configPath;
    
    if(!isset($pdo)) {
        echo json_encode([
            'success' => false,
            'error' => 'PDO not available'
        ]);
        exit;
    }
    
    // Récupérer les lives actifs
    $stmt = $pdo->prepare("
        SELECT 
            l.live_id,
            l.seller_id,
            l.title,
            l.status,
            l.created_at,
            l.viewers,
            b.nom_boutique as boutique_name
        FROM tbl_lives l
        LEFT JOIN tbl_boutiques b ON b.id = l.seller_id
        WHERE l.status = 'live'
        ORDER BY l.created_at DESC
        LIMIT 10
    ");
    
    $stmt->execute();
    $lives = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Compter les interventions actives
    $interventions = $pdo->query("
        SELECT COUNT(*) as count 
        FROM tbl_live_sessions 
        WHERE status = 'active'
    ")->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'lives' => $lives,
        'total_lives' => count($lives),
        'active_interventions' => intval($interventions['count']),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch(Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}
?>
