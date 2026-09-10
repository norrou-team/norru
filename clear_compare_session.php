<?php
session_start();
header('Content-Type: application/json');
// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Methode non autorisée']);
    exit;
}

// Clear compare session
if (isset($_SESSION['compare'])) {
    unset($_SESSION['compare']);
}

echo json_encode(['status' => 'success', 'message' => 'Comparaison vidée']);
