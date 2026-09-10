<?php
session_start();
include("style/admin/inc/config.php");
header('Content-Type: application/json; charset=utf-8');


$my_id = $_SESSION['customer']['cust_id'] ?? 0;
$conv_id = $_GET['conv_id'] ?? 0;
if (!$my_id || !$conv_id) exit;

// Récupérer tous les messages pour la conversation
$stmt = $pdo->prepare("
    SELECT * 
    FROM tbl_messages 
    WHERE conv_id = ? 
    ORDER BY created_at ASC
");
$stmt->execute([$conv_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach($messages as $msg){
    $sent = $msg['sender_id'] == $my_id;
    // Avatar de l'expéditeur
    if ($sent) $avatar = $_SESSION['customer']['photo_profil'];
    else {
        $stmt2 = $pdo->prepare("SELECT photo_profil FROM tbl_customer WHERE cust_id=?");
        $stmt2->execute([$msg['sender_id']]);
        $avatar = $stmt2->fetchColumn();
    }

    echo '<div class="message '.($sent?'sent':'received').' fade-in">
        <div class="msg-bubble">'.htmlspecialchars($msg['message']).'
            <span class="time">'.date('H:i', strtotime($msg['created_at'])).'</span>
        </div>
        <img src="'.$avatar.'" class="msg-avatar">
    </div>';
}
