<?php
session_start();
include("../style/admin/inc/config.php");
include __DIR__ . '/livekit_helper.php';

$live_id = isset($_POST['live_id']) ? intval($_POST['live_id']) : (isset($_GET['live_id']) ? intval($_GET['live_id']) : 0);
$identity = '';
if(isset($_SESSION['customer']['cust_id'])){
    $identity = 'user_' . intval($_SESSION['customer']['cust_id']);
} elseif(isset($_POST['guest_id'])){
    $identity = 'guest_' . preg_replace('/[^a-zA-Z0-9_\-]/','', $_POST['guest_id']);
} else {
    $identity = 'guest_' . substr(md5(session_id()), 0, 10);
}

if(!$live_id){
    echo json_encode(['success'=>false,'message'=>'live_id manquant']);
    exit;
}

try {
    $roomName = 'live_' . $live_id;
    $token = generateLiveKitToken($identity, $roomName, LIVEKIT_API_KEY, LIVEKIT_API_SECRET, false);

    echo json_encode([
        'success'=>true,
        'token'=>$token,
        'roomName'=>$roomName,
        'role'=>'viewer',
        'identity'=>$identity
    ]);
} catch(Exception $e){
    echo json_encode(['success'=>false,'message'=>'Erreur serveur: '.$e->getMessage()]);
}
