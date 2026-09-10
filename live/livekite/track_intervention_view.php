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

// Vérifier les paramètres
$data = json_decode(file_get_contents('php://input'), true);
if(!$data) {
    // Essayer avec POST classique
    $data = $_POST;
}

if (!isset($data['session_id']) || !isset($data['viewer_id'])) {
    echo json_encode([
        'success' => false,
        'error' => 'Paramètres manquants',
        'received' => $data
    ]);
    exit;
}

$session_id = intval($data['session_id']);
$viewer_id = intval($data['viewer_id']);
$action = $data['action'] ?? 'view'; // 'view' ou 'hide'

try {
    $conn = $pdo;
    
    // Créer la table si elle n'existe pas
    $createTable = "CREATE TABLE IF NOT EXISTS tbl_intervention_viewers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        session_id INT NOT NULL,
        viewer_id INT NOT NULL,
        started_watching_at DATETIME NOT NULL,
        stopped_watching_at DATETIME DEFAULT NULL,
        last_activity DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        is_watching TINYINT(1) DEFAULT 1,
        INDEX idx_session_viewer (session_id, viewer_id),
        INDEX idx_session_watching (session_id, is_watching),
        INDEX idx_last_activity (last_activity),
        UNIQUE KEY unique_session_viewer (session_id, viewer_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $conn->exec($createTable);
    
    if ($action === 'view') {
        // Enregistrer que ce spectateur regarde l'intervention
        $stmt = $conn->prepare("
            INSERT INTO tbl_intervention_viewers (session_id, viewer_id, started_watching_at, is_watching)
            VALUES (?, ?, NOW(), 1)
            ON DUPLICATE KEY UPDATE 
                last_activity = NOW(),
                is_watching = 1,
                stopped_watching_at = NULL
        ");
        $stmt->execute([$session_id, $viewer_id]);
        
        $message = 'Spectateur enregistré comme regardant';
        
    } else if ($action === 'hide') {
        // Marquer que le spectateur ne regarde plus
        $stmt = $conn->prepare("
            UPDATE tbl_intervention_viewers 
            SET is_watching = 0,
                stopped_watching_at = NOW(),
                last_activity = NOW()
            WHERE session_id = ? AND viewer_id = ?
        ");
        $stmt->execute([$session_id, $viewer_id]);
        
        $message = 'Spectateur marqué comme ne regardant plus';
    }
    
    // Compter combien de spectateurs regardent actuellement
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count 
        FROM tbl_intervention_viewers 
        WHERE session_id = ? AND is_watching = 1
    ");
    $stmt->execute([$session_id]);
    $count = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'action' => $action,
        'message' => $message,
        'watching_count' => intval($count['count']),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    error_log("Erreur track_intervention_view: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Erreur serveur: ' . $e->getMessage()
    ]);
}
?>
