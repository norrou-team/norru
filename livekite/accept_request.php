<?php
include("../style/admin/inc/config.php");
include 'livekit_helper.php';

$session_id = $_POST['session_id'] ?? null;

if(!$session_id){
    echo json_encode(['success'=>false,'message'=>'session_id manquant']);
    exit;
}

try {
    // Récupérer la session
    $result = $db->query("SELECT * FROM tbl_live_sessions WHERE session_id=$session_id");
    if(!$result || $result->num_rows == 0){
        echo json_encode(['success'=>false,'message'=>'Session non trouvée']);
        exit;
    }
    
    $session = $result->fetch_assoc();
    $live_id = $session['live_id'];
    $client_id = $session['client_id'];
    $provider_id = $session['provider_id'];
    $roomName = "live_$live_id";

    // Vérifier qu'il n'y a pas déjà une intervention active pour ce live
    $activeCheck = $db->query("SELECT * FROM tbl_live_sessions 
                               WHERE live_id=$live_id 
                               AND status='active'
                               AND session_id != $session_id");

    if($activeCheck && $activeCheck->num_rows > 0){
        echo json_encode(['success'=>false,'message'=>'Un client est déjà en intervention']);
        exit;
    }

    // Générer le token LiveKit
    $token = generateLiveKitToken($client_id, $roomName, LIVEKIT_API_KEY, LIVEKIT_API_SECRET);

    // Récupérer les infos du client pour le broadcast
    $clientInfo = $db->query("SELECT cust_name, photo_profil FROM tbl_customer WHERE cust_id=$client_id");
    $client = $clientInfo ? $clientInfo->fetch_assoc() : null;
    $clientName = $client['cust_name'] ?? 'Client';
    $clientPhoto = $client['photo_profil'] ?? '';

    // Mettre à jour la session
    $db->query("UPDATE tbl_live_sessions 
               SET status='active', started_at=NOW() 
               WHERE session_id=$session_id");

    // Enregistrer l'événement intervention_accepted dans tbl_live_events
    $eventData = [
        'session_id' => $session_id,
        'provider_id' => $provider_id,
        'client_id' => $client_id,
        'client_name' => $clientName,
        'client_photo' => $clientPhoto,
        'room_name' => $roomName,
        'notification_type' => 'client_joined',
        'message' => "$clientName a rejoint le live"
    ];
    
    $eventQuery = "INSERT INTO tbl_live_events (live_id, event_type, event_action, event_data, created_at) 
                   VALUES ($live_id, 'intervention', 'intervention_accepted', '" . 
                   json_encode($eventData) . 
                   "', NOW())";
    
    $db->query($eventQuery);

    echo json_encode([
        'success'=>true,
        'token'=>$token,
        'roomName'=>$roomName,
        'session_id'=>$session_id
    ]);
} catch(Exception $e) {
    echo json_encode(['success'=>false,'message'=>'Erreur serveur: '.$e->getMessage()]);
}
