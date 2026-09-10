<?php
session_start();
include("style/admin/inc/config.php");
header('Content-Type: application/json; charset=utf-8');

$conv_id = $_POST['conv_id'];
$sender_id = $_POST['sender_id'];
$receiver_id = $_POST['receiver_id'];
$message = $_POST['message'];

if($conv_id && $sender_id && $receiver_id && $message){
    $stmt = $pdo->prepare("INSERT INTO tbl_messages (conv_id, sender_id, receiver_id, message, vus, lu) VALUES (?, ?, ?, ?, 0, 0)");
    $stmt->execute([$conv_id, $sender_id, $receiver_id, $message]);

    // Mettre à jour last_update dans la conversation
    $stmt2 = $pdo->prepare("UPDATE tbl_conversations SET last_update=NOW() WHERE conv_id=?");
    $stmt2->execute([$conv_id]);

    echo "ok";
}
