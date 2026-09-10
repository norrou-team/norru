<?php
session_start();
include("style/admin/inc/config.php");


$boutique_id = $_POST['boutique_id'] ?? 0;
$client_id = $_POST['client_id'] ?? 0;
$message = trim($_POST['message'] ?? '');
if(!$boutique_id || !$client_id || !$message) exit('error');

$stmt = $pdo->prepare("INSERT INTO tbl_messages (conv_id, sender_id, receiver_id, message, vus, lu, created_at) 
VALUES ((SELECT IFNULL(MAX(conv_id)+1,1) FROM tbl_messages), ?, ?, ?, 0,0,NOW())");
$stmt->execute([$boutique_id,$client_id,$message]);
echo 'ok';
