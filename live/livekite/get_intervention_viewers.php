<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');

// Charger la config
$configPaths = [
    __DIR__ . '/../../boutique/admin_fin/inc/config.php',
    __DIR__ . '/../config.php'
];

foreach($configPaths as $path) {
    if(file_exists($path)) {
        require_once $path;
        break;
    }
}

if(!isset($pdo)) {
    echo json_encode([
        'success' => false,
        'error' => 'Database connection not available'
    ]);
    exit;
}

if (!isset($_GET['session_id'])) {
    echo json_encode([
        'success' => false,
        'error' => 'Session ID requis'
    ]);
    exit;
}

$session_id = intval($_GET['session_id']);

try {
    $conn = $pdo;
    
    // Récupérer le live_id associé à cette session
    $stmt = $conn->prepare("
        SELECT live_id 
        FROM tbl_live_sessions 
        WHERE session_id = ? AND status = 'active'
    ");
    $stmt->execute([$session_id]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$session) {
        echo json_encode([
            'success' => true,
            'viewer_count' => 0,
            'message' => 'Session non active'
        ]);
        exit;
    }
    
    $live_id = $session['live_id'];
    
    // Compter les spectateurs qui regardent cette intervention
    // depuis la table tbl_intervention_viewers
    $stmt = $conn->prepare("
        SELECT COUNT(*) as viewer_count
        FROM tbl_intervention_viewers
        WHERE session_id = ?
        AND is_watching = 1
        AND last_activity >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)
    ");
    $stmt->execute([$session_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $viewer_count = $result['viewer_count'] ?? 0;
    
    echo json_encode([
        'success' => true,
        'viewer_count' => intval($viewer_count),
        'live_id' => $live_id,
        'session_id' => $session_id,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    error_log("Erreur get_intervention_viewers: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Erreur serveur',
        'viewer_count' => 0
    ]);
}
?>
