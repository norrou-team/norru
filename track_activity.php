<?php
require('partials/headers_.php');
include("style/admin/inc/config.php");
header('Content-Type: application/json');

$cust_id = $_SESSION['customer']['cust_id'] ?? null;
$session_id = session_id();
$ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$product_id = intval($_POST['product_id'] ?? 0);
$activity = in_array($_POST['activity'] ?? '', ['click', 'cart', 'purchase']) ? $_POST['activity'] : 'click';
$nom_boutique = $_POST['nom_boutique'] ?? '';

if ($product_id <= 0) {
    echo json_encode(['ok' => false, 'error' => 'no product id']);
    exit;
}

try {
    // Vérifier si une activité similaire existe déjà
    $stmt = $pdo->prepare("
        SELECT activity_id FROM tbl_user_activity 
        WHERE product_id = ? 
          AND activity_type = ? 
          AND (
              (cust_id IS NOT NULL AND cust_id = ?) 
              OR (cust_id IS NULL AND session_id = ?) 
              OR (cust_id IS NULL AND ip_address = ?)
          )
        LIMIT 1
    ");
    $stmt->execute([$product_id, $activity, $cust_id, $session_id, $ip_address]);
    $exists = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($exists) {
        // Si déjà existant → on met à jour la date
        $update = $pdo->prepare("UPDATE tbl_user_activity SET activity_time = NOW() WHERE activity_id = ?");
        $update->execute([$exists['activity_id']]);
        $response = ['ok' => true, 'updated' => true];
    } else {
        // Sinon → on insère une nouvelle activité
        $insert = $pdo->prepare("
            INSERT INTO tbl_user_activity 
            (cust_id, session_id, ip_address, product_id, activity_type, nom_boutique, activity_time)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $insert->execute([$cust_id, $session_id, $ip_address, $product_id, $activity, $nom_boutique]);
        $response = ['ok' => true, 'inserted' => true];
    }

    echo json_encode($response);
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
?>
