<?php
session_start();
include("../style/admin/inc/config.php");
include __DIR__ . '/livekit_helper.php';

$live_id = isset($_POST['live_id']) ? intval($_POST['live_id']) : 0;
$client_id = isset($_POST['client_id']) ? intval($_POST['client_id']) : 0;

// Vérifier que c'est bien le client qui fait la requête
if(!isset($_SESSION['customer']['cust_id']) || intval($_SESSION['customer']['cust_id']) !== $client_id) {
    echo json_encode(['success'=>false,'message'=>'Non autorisé']);
    exit;
}

if(!$live_id || !$client_id){
    echo json_encode(['success'=>false,'message'=>'Paramètres manquants']);
    exit;
}

try {
    $identity = 'client_' . $client_id;
    $roomName = 'live_' . $live_id;
    
    // Générer un token PUBLISHER (canPublish = true)
    $token = generateLiveKitToken($identity, $roomName, LIVEKIT_API_KEY, LIVEKIT_API_SECRET, true);

    echo json_encode([
        'success'=>true,
        'token'=>$token,
        'roomName'=>$roomName,
        'role'=>'publisher',
        'identity'=>$identity
    ]);
} catch(Exception $e){
    echo json_encode(['success'=>false,'message'=>'Erreur serveur: '.$e->getMessage()]);
}
