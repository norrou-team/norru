<?php
/**
 * Debug des spectateurs d'interventions
 */
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');

// Essayer différents chemins
$configPaths = [
    __DIR__ . '/../../config.php',
    __DIR__ . '/../config.php',
    __DIR__ . '/../../boutique/admin_fin/inc/config.php'
];

$configLoaded = false;
foreach($configPaths as $path) {
    if(file_exists($path)) {
        require_once $path;
        $configLoaded = true;
        break;
    }
}

if(!$configLoaded) {
    echo json_encode([
        'success' => false,
        'error' => 'Config file not found',
        'tried_paths' => $configPaths
    ]);
    exit;
}

try {
    // Utiliser $pdo si disponible, sinon créer une connexion
    if(!isset($pdo)) {
        echo json_encode([
            'success' => false,
            'error' => 'PDO connection not available',
            'config_loaded' => $configLoaded
        ]);
        exit;
    }
    $conn = $pdo;
    
    // Vérifier si la table existe
    $tables = $conn->query("SHOW TABLES LIKE 'tbl_intervention_viewers'")->fetchAll();
    $tableExists = count($tables) > 0;
    
    $response = [
        'table_exists' => $tableExists,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    if($tableExists) {
        // Compter les entrées totales
        $total = $conn->query("SELECT COUNT(*) as count FROM tbl_intervention_viewers")->fetch(PDO::FETCH_ASSOC);
        $response['total_records'] = intval($total['count']);
        
        // Spectateurs actuellement en train de regarder
        $watching = $conn->query("
            SELECT COUNT(*) as count 
            FROM tbl_intervention_viewers 
            WHERE is_watching = 1
        ")->fetch(PDO::FETCH_ASSOC);
        $response['currently_watching'] = intval($watching['count']);
        
        // Dernières entrées
        $recent = $conn->query("
            SELECT 
                iv.*,
                c.cust_name as viewer_name,
                ls.live_id,
                ls.status as session_status
            FROM tbl_intervention_viewers iv
            LEFT JOIN tbl_customer c ON c.cust_id = iv.viewer_id
            LEFT JOIN tbl_live_sessions ls ON ls.session_id = iv.session_id
            ORDER BY iv.last_activity DESC
            LIMIT 10
        ")->fetchAll(PDO::FETCH_ASSOC);
        $response['recent_viewers'] = $recent;
        
        // Stats par session
        $sessions = $conn->query("
            SELECT 
                session_id,
                COUNT(*) as viewer_count,
                SUM(is_watching) as currently_watching,
                MAX(last_activity) as last_activity
            FROM tbl_intervention_viewers
            GROUP BY session_id
            ORDER BY last_activity DESC
            LIMIT 5
        ")->fetchAll(PDO::FETCH_ASSOC);
        $response['sessions_stats'] = $sessions;
    }
    
    echo json_encode($response, JSON_PRETTY_PRINT);
    
} catch(Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
?>
