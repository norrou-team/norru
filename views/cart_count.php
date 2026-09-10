<?php
session_start();
header('Content-Type: application/json');

$total_qty = !empty($_SESSION['cart_p_qty']) ? array_sum($_SESSION['cart_p_qty']) : 0;

// Retour JSON
echo json_encode([
    'total_qty' => $total_qty,
    'status' => isset($error_message) && $error_message ? 'error' : 'success',
    'message' => $error_message ?: $success_message
]);
