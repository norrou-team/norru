<?php
session_start();
include("style/admin/inc/config.php");
header('Content-Type: application/json; charset=utf-8');

// Récupérer l'id produit depuis GET
$product_id = intval($_GET['id'] ?? 0);

if (!$product_id) {
    echo json_encode(['error' => 'ID produit invalide']);
    exit;
}

// Récupérer les infos produit
$stmt = $pdo->prepare("SELECT p_name, p_current_price, p_old_price, p_qty, pourcentage_promo FROM tbl_product WHERE p_id = ? AND p_is_active = 1");
$stmt->execute([$product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    echo json_encode(['error' => 'Produit introuvable ou inactif']);
    exit;
}

// Calculer le nombre total de ventes pour ce produit
$stmt = $pdo->prepare("SELECT SUM(quantity) as total_sold FROM tbl_order WHERE product_id = ?");
$stmt->execute([$product_id]);
$totalSold = (int)$stmt->fetchColumn();

// Stock restant
$stock = (int)$product['p_qty'];

// Pourcentage de stock restant
$stock_percent = $product['p_qty'] > 0 ? round(($stock / $product['p_qty']) * 100) : 0;

// Retourner les données JSON
echo json_encode([
    'sold' => $totalSold,
    'stock' => $stock,
    'stock_percent' => $stock_percent,
    'current_price' => number_format($product['p_current_price'], 2),
    'old_price' => number_format($product['p_old_price'], 2),
    'promo_percent' => (int)$product['pourcentage_promo']
]);
