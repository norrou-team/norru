<?php
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

$count = 0;
if (isset($_SESSION['compare']) && is_array($_SESSION['compare'])) {
    $count = count($_SESSION['compare']);
}

echo json_encode(['count' => $count]);
