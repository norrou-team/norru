<?php
session_start();
include("style/admin/inc/config.php");
header('Content-Type: application/json; charset=utf-8');



$conv_id = $_POST['conv_id'] ?? 0;
$sender_id = $_POST['sender_id'] ?? 0;
$receiver_id = $_POST['receiver_id'] ?? 0;
$message = trim($_POST['message'] ?? '');

if($conv_id && $sender_id && $receiver_id && $message){
    try{
        $stmt = $pdo->prepare("INSERT INTO tbl_messages (conv_id, receiver_id, sender_id, message) VALUES (?, ?, ?, ?)");
        $stmt->execute([$conv_id,$receiver_id ,$sender_id, $message]);

        // Mettre à jour last_update dans la conversation
        $stmt2 = $pdo->prepare("UPDATE tbl_conversations SET last_update=NOW() WHERE conv_id=?");
        $stmt2->execute([$conv_id]);

        echo "ok";
    } catch(Exception $e){
        echo "Erreur SQL: ".$e->getMessage();
    }
} else {
    echo "Données manquantes";
}
