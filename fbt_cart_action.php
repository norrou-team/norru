<?php
session_start();
include("style/admin/inc/config.php");

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['customer']['cust_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Veuillez vous connecter.']);
    exit;
}

$action = $_POST['action'] ?? '';
$customer_id = $_SESSION['customer']['cust_id'];

try {
    if ($action === 'add') {
        $product_id = intval($_POST['product_id']);
        $boutique = $_POST['nom_boutique'] ?? '';

        // Vérifie si déjà au panier
        $stmt = $pdo->prepare("SELECT * FROM tbl_order WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$customer_id, $product_id]);

        if ($stmt->rowCount() > 0) {
            echo json_encode(['status' => 'error', 'message' => 'Ce produit est déjà dans votre panier.']);
            exit;
        }

        // Récupération des infos du produit
        $p = $pdo->prepare("SELECT * FROM tbl_product WHERE p_id = ?");
        $p->execute([$product_id]);
        $prod = $p->fetch(PDO::FETCH_ASSOC);

        if (!$prod) {
            echo json_encode(['status' => 'error', 'message' => 'Produit introuvable.']);
            exit;
        }

        // Ajout dans tbl_order
        $ins = $pdo->prepare("INSERT INTO tbl_order (user_id, nom_boutique, product_id, product_name, quantity, unit_price) VALUES (?, ?, ?, ?, 1, ?)");
        $ins->execute([$customer_id, $boutique, $product_id, $prod['p_name'], $prod['p_current_price']]);

        echo json_encode(['status' => 'success', 'message' => 'Produit ajouté au panier.']);
        exit;
    }

    if ($action === 'remove') {
        $product_id = intval($_POST['product_id']);
        $del = $pdo->prepare("DELETE FROM tbl_order WHERE user_id = ? AND product_id = ?");
        $del->execute([$customer_id, $product_id]);

        echo json_encode(['status' => 'success', 'message' => 'Produit retiré du panier.']);
        exit;
    }

    if ($action === 'add_all') {
        $products = $_POST['products'] ?? [];
        $added = 0;

        foreach ($products as $p) {
            $pid = intval($p['id']);
            $boutique = $p['boutique'] ?? '';

            $check = $pdo->prepare("SELECT * FROM tbl_order WHERE user_id = ? AND product_id = ?");
            $check->execute([$customer_id, $pid]);
            if ($check->rowCount() > 0) continue;

            $stmt = $pdo->prepare("SELECT * FROM tbl_product WHERE p_id = ?");
            $stmt->execute([$pid]);
            $prod = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($prod) {
                $ins = $pdo->prepare("INSERT INTO tbl_order (user_id, nom_boutique, product_id, product_name, quantity, unit_price) VALUES (?, ?, ?, ?, 1, ?)");
                $ins->execute([$customer_id, $boutique, $pid, $prod['p_name'], $prod['p_current_price']]);
                $added++;
            }
        }

        echo json_encode(['status' => 'success', 'message' => "$added produit(s) ajouté(s) au panier."]);
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Action invalide.']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Erreur: ' . $e->getMessage()]);
}
