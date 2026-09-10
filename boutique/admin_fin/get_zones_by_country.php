<?php
require_once '../header.php';
// Minimal endpoint to return zones for a given country_id
header('Content-Type: application/json; charset=utf-8');
$country_id = isset($_GET['country_id']) ? (int)$_GET['country_id'] : 0;
if (!$country_id) { echo json_encode([]); exit; }
try {
    // Expect tbl_shipping_zone.country_id column to exist; if not, return empty array
    $stmt = $pdo->prepare('SELECT zone_id, zone_name FROM tbl_shipping_zone WHERE country_id = ? ORDER BY zone_name');
    $stmt->execute([$country_id]);
    $zones = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($zones);
} catch (Exception $e) {
    echo json_encode([]);
}
