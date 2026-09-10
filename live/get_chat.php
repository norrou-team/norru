<?php
session_start();
header('Content-Type: application/json');

include("../style/admin/inc/config.php");
include("../style/admin/inc/functions.php");

$live_id = intval($_GET['live_id'] ?? 0);
if($live_id <= 0){
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT lc.id, lc.message, lc.cust_id, c.cust_name
    FROM tbl_live_chat lc
    LEFT JOIN tbl_customer c ON lc.cust_id = c.cust_id
    WHERE lc.live_id = ?
    ORDER BY lc.id ASC
");
$stmt->execute([$live_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

$output = [];
foreach($messages as $msg){
    $output[] = [
        'id' => $msg['id'],
        'user' => $msg['cust_id'] ? $msg['cust_name'] : 'Visiteur',
        'message' => $msg['message']
    ];
}

echo json_encode($output);
