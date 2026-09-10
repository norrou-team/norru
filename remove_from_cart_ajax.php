<?php
session_start();
include("style/admin/inc/config.php");
header('Content-Type: application/json; charset=utf-8');

// Vérifie que la requête est bien en JSON
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!isset($data['id']) || empty($data['id'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Requête invalide : aucun produit spécifié.'
    ]);
    exit;
}

// Preferentially use an explicit item_key (product|size|color) if provided by the client.
$item_key = isset($data['item_key']) ? trim($data['item_key']) : null;
$product_id = isset($data['id']) ? intval($data['id']) : null;

// Vérifie si le panier existe (any of the arrays)
$hasCart = (isset($_SESSION['cart_p_id']) && !empty($_SESSION['cart_p_id'])) || (isset($_SESSION['cart_keys']) && !empty($_SESSION['cart_keys']));
if (!$hasCart) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Votre panier est déjà vide.'
    ]);
    exit;
}

$key = false;

// If client sent an item_key, try to locate by cart_keys (most accurate for variants)
if ($item_key && isset($_SESSION['cart_keys']) && is_array($_SESSION['cart_keys'])) {
    $key = array_search($item_key, $_SESSION['cart_keys']);
}

// Fallback: try to find by product id (first occurrence)
if ($key === false && $product_id !== null && isset($_SESSION['cart_p_id']) && is_array($_SESSION['cart_p_id'])) {
    $key = array_search($product_id, $_SESSION['cart_p_id']);
}

if ($key === false || $key === null) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Le produit n’est pas dans le panier.'
    ]);
    exit;
}

// Ensure all cart-related arrays exist (use the same keys as add endpoint)
$cartArrays = [
    'cart_p_boutiques','cart_p_id','cart_size_id','cart_size_name',
    'cart_color_id','cart_color_name','cart_p_qty','cart_p_current_price',
    'cart_p_name','cart_p_featured_photo','cart_keys'
];

foreach ($cartArrays as $arr) {
    if (!isset($_SESSION[$arr]) || !is_array($_SESSION[$arr])) $_SESSION[$arr] = [];
}

// Remove the item at the found index from all arrays (if present)
foreach ($cartArrays as $arr) {
    if (isset($_SESSION[$arr][$key])) unset($_SESSION[$arr][$key]);
}

// Reindex arrays
foreach ($cartArrays as $arr) {
    $_SESSION[$arr] = array_values($_SESSION[$arr]);
}

// Count remaining items (by quantity if available)
$cart_count = 0;
if (!empty($_SESSION['cart_p_qty'])) {
    $cart_count = array_sum($_SESSION['cart_p_qty']);
} else if (!empty($_SESSION['cart_p_id'])) {
    $cart_count = count($_SESSION['cart_p_id']);
}

echo json_encode([
    'status' => 'success',
    'message' => 'Produit retiré du panier avec succès.',
    'cart_count' => $cart_count
]);
exit;
