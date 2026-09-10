<?php
session_start();
include("style/admin/inc/config.php");
header('Content-Type: application/json; charset=utf-8');

$conv_id = $_GET['conv_id'] ?? 0;
$client_id = $_GET['client_id'] ?? 0;
$boutique_id = $_GET['boutique_id'] ?? 0;

if(!$conv_id) exit;

// Récupérer messages
$stmt = $pdo->prepare("
    SELECT m.*, c.photo_profil, c.cust_name
    FROM tbl_messages m
    JOIN tbl_customer c ON m.sender_id = c.cust_id
    WHERE m.conv_id = ?
    ORDER BY m.created_at ASC
");
$stmt->execute([$conv_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach($messages as $msg){
    $isMe = $msg['sender_id'] == $client_id;
    echo '<div class="message '.($isMe ? 'from-me' : 'from-them').'">';
    if(!$isMe){
        echo '<img src="'.$msg['photo_profil'].'" alt="profil">';
        echo '<strong>'.$msg['cust_name'].'</strong><br>';
    }
    echo htmlspecialchars($msg['message']);
    echo '</div>';

    // Marquer comme vus si destinataire est le client et non lu
    if(!$isMe && !$msg['vus']){
        $stmt2 = $pdo->prepare("UPDATE tbl_messages SET vus=1 WHERE msg_id=?");
        $stmt2->execute([$msg['msg_id']]);
    }
}
