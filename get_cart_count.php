<?php
session_start();
header('Content-Type: application/json');
$count = !empty($_SESSION['cart_p_id']) ? array_sum($_SESSION['cart_p_qty']) : 0;
echo json_encode(['count' => $count]);
?>
