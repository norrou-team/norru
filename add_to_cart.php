<?php
session_start();
include("style/admin/inc/config.php");


header('Content-Type: application/json; charset=utf-8');

// 1️⃣ Vérifications de base
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Requête invalide.']);
    exit;
}

$product_id = intval($_POST['id'] ?? 0);
$qty = max(1, intval($_POST['p_qty'] ?? 1));
$boutique = htmlspecialchars($_POST['boutique'] ?? '', ENT_QUOTES, 'UTF-8');
$size_id = intval($_POST['size_id'] ?? 0);
$color_id = intval($_POST['color_id'] ?? 0);

if ($product_id <= 0 || $qty <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Données invalides.']);
    exit;
}

// 2️⃣ Récupération produit
$stmt = $pdo->prepare("SELECT p_name, p_current_price, p_featured_photo, p_qty FROM tbl_product WHERE p_id=? AND p_is_active=1");
$stmt->execute([$product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    echo json_encode(['status' => 'error', 'message' => 'Produit introuvable.']);
    exit;
}

$current_stock = intval($product['p_qty']);
if ($qty > $current_stock) {
    echo json_encode(['status' => 'error', 'message' => "Stock insuffisant : il reste $current_stock article(s)."]);
    exit;
}

// 3️⃣ Taille / Couleur
$size_name = '';
$color_name = '';

if ($size_id > 0) {
    $stmt = $pdo->prepare("SELECT size_name FROM tbl_size WHERE size_id=?");
    $stmt->execute([$size_id]);
    $size_name = $stmt->fetchColumn() ?: '';
}

if ($color_id > 0) {
    $stmt = $pdo->prepare("SELECT color_name FROM tbl_color WHERE color_id=?");
    $stmt->execute([$color_id]);
    $color_name = $stmt->fetchColumn() ?: '';
}

// 4️⃣ Initialisation panier
$cart_keys = [
    'cart_p_id', 'cart_size_id', 'cart_size_name', 'cart_color_id', 'cart_color_name',
    'cart_p_qty', 'cart_p_current_price', 'cart_p_name', 'cart_p_featured_photo', 'cart_p_boutiques'
];
foreach ($cart_keys as $key) {
    if (!isset($_SESSION[$key])) $_SESSION[$key] = [];
}

// 5️⃣ Vérification si le produit existe déjà
$existing_key = null;
foreach ($_SESSION['cart_p_id'] as $key => $val) {
    if (
        $val == $product_id &&
        $_SESSION['cart_size_id'][$key] == $size_id &&
        $_SESSION['cart_color_id'][$key] == $color_id
    ) {
        $existing_key = $key;
        break;
    }
}

// 6️⃣ Fusion ou ajout
if ($existing_key !== null) {
    $new_qty = $_SESSION['cart_p_qty'][$existing_key] + $qty;
    if ($new_qty > $current_stock) {
        echo json_encode(['status' => 'warning', 'message' => "Stock limité. Vous avez déjà $current_stock articles."]);
        exit;
    }

    $_SESSION['cart_p_qty'][$existing_key] = $new_qty;
    echo json_encode(['status' => 'success', 'message' => 'Quantité mise à jour dans le panier.']);
} else {
    $new_key = count($_SESSION['cart_p_id']);
    $_SESSION['cart_p_boutiques'][$new_key] = $boutique;
    $_SESSION['cart_p_id'][$new_key] = $product_id;
    $_SESSION['cart_size_id'][$new_key] = $size_id;
    $_SESSION['cart_size_name'][$new_key] = $size_name;
    $_SESSION['cart_color_id'][$new_key] = $color_id;
    $_SESSION['cart_color_name'][$new_key] = $color_name;
    $_SESSION['cart_p_qty'][$new_key] = $qty;
    $_SESSION['cart_p_current_price'][$new_key] = $product['p_current_price'];
    $_SESSION['cart_p_name'][$new_key] = $product['p_name'];
    $_SESSION['cart_p_featured_photo'][$new_key] = $product['p_featured_photo'];

    echo json_encode(['status' => 'success', 'message' => 'Produit ajouté au panier avec succès.']);
}
?>
