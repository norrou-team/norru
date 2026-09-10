<?php
session_start();
include("style/admin/inc/config.php");

if (isset($_SESSION['customer']['cust_id'])) {
    $cust_id = $_SESSION['customer']['cust_id'];
    $stmt = $pdo->prepare("UPDATE tbl_customer SET last_activity = NOW() WHERE cust_id = ?");
    $stmt->execute([$cust_id]);
}

if (isset($_SESSION['boutique']['id'])) {
    $boutique_id = $_SESSION['boutique']['id'];
    $stmt = $pdo->prepare("UPDATE tbl_boutiques SET last_activity = NOW() WHERE id = ?");
    $stmt->execute([$boutique_id]);
}
