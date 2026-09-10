<?php
session_start();
include("style/admin/inc/config.php");
header('Content-Type: application/json; charset=utf-8');


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'errors' => ['Méthode non autorisée']]);
    exit;
}

$product_ids = isset($_POST['product_id']) ? array_map('intval', $_POST['product_id']) : [];
$quantities  = isset($_POST['quantity']) ? array_map('intval', $_POST['quantity']) : [];
$names       = isset($_POST['product_name']) ? $_POST['product_name'] : [];

if (empty($product_ids)) {
    echo json_encode(['success' => false, 'errors' => ['Aucun produit envoyé.']]);
    exit;
}

// Fetch stocks for these product ids
$placeholders = implode(',', array_fill(0, count($product_ids), '?'));
$stmt = $pdo->prepare("SELECT p_id, p_qty FROM tbl_product WHERE p_id IN ($placeholders)");
$stmt->execute($product_ids);
$stocks = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$errors = [];
$updated = [];
$table_total = 0.0;

foreach ($product_ids as $idx => $pid) {
    $req = isset($quantities[$idx]) ? (int)$quantities[$idx] : 1;
    $name = $names[$idx] ?? '';

    if ($req < 1) {
        $errors[] = "Quantité invalide pour « $name ».";
        continue;
    }

    if (!isset($stocks[$pid])) {
        $errors[] = "Produit introuvable (ID: $pid).";
        continue;
    }

    $available = (int)$stocks[$pid];
    if ($req > $available) {
        $errors[] = "Stock insuffisant pour « $name » (Demandé: $req / Disponible: $available).";
        continue;
    }

    // Find in session
    $found_index = null;
    if (!empty($_SESSION['cart_p_id']) && is_array($_SESSION['cart_p_id'])) {
        foreach ($_SESSION['cart_p_id'] as $sidx => $sval) {
            if ((int)$sval === (int)$pid) {
                $found_index = $sidx;
                break;
            }
        }
    }

    if ($found_index === null) {
        $errors[] = "Impossible de localiser le produit dans la session : « $name ».";
        continue;
    }

    $_SESSION['cart_p_qty'][$found_index] = $req;
    $unit_price = isset($_SESSION['cart_p_current_price'][$found_index]) ? (float)$_SESSION['cart_p_current_price'][$found_index] : 0;
    $row_total = $unit_price * $req;
    $table_total += $row_total;

    $updated[] = [
        'session_index' => $found_index,
        'product_id' => $pid,
        'quantity' => $req,
        'row_total' => $row_total,
        'unit_price' => $unit_price,
        'name' => $name
    ];
}

echo json_encode([
    'success' => count($errors) === 0,
    'errors' => $errors,
    'updated' => $updated,
    'table_total' => $table_total
]);
