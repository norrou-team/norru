<?php
session_start();
include("style/admin/inc/config.php");

// Accept multiple possible parameter names for compatibility
$store_id = isset($_POST['store_id']) ? (int)$_POST['store_id'] : (isset($_POST['boutique_id']) ? (int)$_POST['boutique_id'] : 0);
$client_id = isset($_POST['client_id']) ? (int)$_POST['client_id'] : (isset($_POST['cust_id']) ? (int)$_POST['cust_id'] : 0);

if ($store_id > 0 && $client_id > 0) {
    // Mark messages that were sent by the client to the store as seen by the store
    // (receiver_id = store, sender_id = client)
    $stmt = $pdo->prepare("UPDATE tbl_messages SET vus = 1 WHERE receiver_id = ? AND sender_id = ? AND vus = 0");
    $stmt->execute([$store_id, $client_id]);
    echo json_encode(['success' => true, 'updated' => $stmt->rowCount()]);
} else {
    // Invalid parameters
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'missing_parameters']);
}
?>
