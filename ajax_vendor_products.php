<?php
session_start();
include("style/admin/inc/config.php");
header('Content-Type: application/json; charset=utf-8');



// Lecture des IDs envoyés via fetch
$input = json_decode(file_get_contents('php://input'), true);
$productIds = $input['ids'] ?? [];

if (empty($productIds)) {
    echo json_encode([]);
    exit;
}

// Préparer les placeholders pour PDO
$placeholders = implode(',', array_fill(0, count($productIds), '?'));

// Requête sécurisée
$sql = "
    SELECT 
        p.p_id, 
        p.p_current_price, 
        p.p_old_price, 
        IFNULL(AVG(r.rating),0) AS avg_rating,
        COUNT(r.rt_id) AS total_reviews
    FROM tbl_product p
    LEFT JOIN tbl_rating r ON p.p_id = r.p_id
    WHERE p.p_id IN ($placeholders) AND p.p_is_active = 1
    GROUP BY p.p_id
";
$stmt = $pdo->prepare($sql);
$stmt->execute($productIds);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Convertir les prix en float
foreach ($products as &$p) {
    $p['p_current_price'] = (float)$p['p_current_price'];
    $p['p_old_price'] = isset($p['p_old_price']) ? (float)$p['p_old_price'] : null;
    $p['avg_rating'] = (float)$p['avg_rating'];
    $p['total_reviews'] = (int)$p['total_reviews'];
}

echo json_encode($products);
