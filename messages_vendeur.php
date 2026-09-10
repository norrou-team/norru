<?php
session_start();
include("style/admin/inc/config.php");

$boutique_id = $_GET['boutique_id'] ?? 0;
$client_id = $_GET['client_id'] ?? 0;
if(!$boutique_id || !$client_id) exit;

$stmt = $pdo->prepare("
  SELECT * FROM tbl_messages
  WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?)
  ORDER BY created_at ASC
");
$stmt->execute([$client_id,$boutique_id,$boutique_id,$client_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach($messages as $msg){
    $sent = $msg['sender_id'] == $boutique_id;
    echo '<div class="message '.($sent?'sent':'received').'">
            '.htmlspecialchars($msg['message']).'
            <div style="font-size:10px;color:#666;">'.date('H:i',strtotime($msg['created_at'])).'</div>
          </div>';
}
