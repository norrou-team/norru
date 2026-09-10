<?php
/**
 * Générer un token LiveKit pour qu'un spectateur puisse voir l'intervention
 */
error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Charger la config
$configPaths = [
    __DIR__ . '/../boutique/admin_fin/inc/config.php',
    __DIR__ . '/../style/admin/inc/config.php'
];

foreach($configPaths as $path) {
    if(file_exists($path)) {
        require_once $path;
        break;
    }
}

// Récupérer les données
$data = json_decode(file_get_contents('php://input'), true);

if(!$data) {
    echo json_encode([
        'success' => false,
        'error' => 'Données manquantes'
    ]);
    exit;
}

$live_id = intval($data['live_id'] ?? 0);
$session_id = intval($data['session_id'] ?? 0);
$spectator_id = $data['spectator_id'] ?? 'spectator_' . time();

if(!$live_id || !$session_id) {
    echo json_encode([
        'success' => false,
        'error' => 'live_id et session_id requis'
    ]);
    exit;
}

try {
    // Charger le helper LiveKit
    require_once __DIR__ . '/livekit_helper.php';
    
    // Nom de la room
    $roomName = "live_$live_id";
    
    // Générer le token avec permissions de spectateur (view only)
    $token = generateLiveKitToken(
        $spectator_id, 
        $roomName, 
        LIVEKIT_API_KEY, 
        LIVEKIT_API_SECRET,
        [
            'canPublish' => false,      // Ne peut pas publier
            'canSubscribe' => true,     // Peut recevoir les streams
            'canPublishData' => false   // Ne peut pas envoyer de données
        ]
    );
    
    echo json_encode([
        'success' => true,
        'token' => $token,
        'roomName' => $roomName,
        'spectator_id' => $spectator_id,
        'permissions' => 'view-only'
    ]);
    
} catch(Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
