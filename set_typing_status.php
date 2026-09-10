<?php
session_start();
include("style/admin/inc/config.php");

$cust_id = $_SESSION['customer']['cust_id'] ?? 0;
$contact_id = $_POST['contact_id'] ?? 0;
$is_typing = isset($_POST['is_typing']) ? (int)$_POST['is_typing'] : 0;

if ($cust_id && $contact_id) {
    $stmt = $pdo->prepare("REPLACE INTO tbl_typing_status (sender_id, receiver_id, is_typing, last_update)
                           VALUES (?, ?, ?, NOW())");
    $stmt->execute([$cust_id, $contact_id, $is_typing]);
}
