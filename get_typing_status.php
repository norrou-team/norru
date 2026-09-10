<?php
session_start();
include("style/admin/inc/config.php");

$cust_id = $_SESSION['customer']['cust_id'] ?? 0;
$contact_id = $_GET['contact_id'] ?? 0;

$stmt = $pdo->prepare("
    SELECT is_typing 
    FROM tbl_typing_status 
    WHERE sender_id = ? AND receiver_id = ? 
      AND last_update >= NOW() - INTERVAL 5 SECOND
");
$stmt->execute([$contact_id, $cust_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

echo json_encode(['is_typing' => $row ? (bool)$row['is_typing'] : false]);

