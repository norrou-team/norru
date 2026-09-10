<?php
require_once __DIR__ . '/../vendor/autoload.php';
use Firebase\JWT\JWT;

define('LIVEKIT_API_KEY','devkey');
define('LIVEKIT_API_SECRET','secret1234567890123456789012345678');

function generateLiveKitToken($identity, $roomName, $apiKey, $apiSecret, $permissions = null){
    $now = time();
    
    // Permissions par défaut ou personnalisées
    if(is_array($permissions)) {
        $canPublish = $permissions['canPublish'] ?? true;
        $canSubscribe = $permissions['canSubscribe'] ?? true;
        $canPublishData = $permissions['canPublishData'] ?? true;
    } else {
        // Ancien comportement: $permissions est un booléen pour canPublish
        $canPublish = is_bool($permissions) ? $permissions : true;
        $canSubscribe = true;
        $canPublishData = true;
    }
    
    $payload = [
        'iss' => $apiKey,
        'sub' => (string)$identity,  // CRITICAL: identity must be a string
        'nbf' => $now,
        'exp' => $now + 3600,
        'video' => [
            'room' => $roomName,
            'roomJoin' => true,
            'canPublish' => (bool)$canPublish,
            'canSubscribe' => (bool)$canSubscribe,
            'canPublishData' => (bool)$canPublishData
        ]
    ];
    return JWT::encode($payload, $apiSecret, 'HS256');
}
?>