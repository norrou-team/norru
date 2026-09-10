<?php
session_start();
include("style/admin/inc/config.php");
require_once __DIR__ . '/analytics_helper.php';
header('Content-Type: application/json');

// Récupération des produits envoyés depuis le front
$data = json_decode(file_get_contents('php://input'), true);
$products = $data['products'] ?? [];

$error_message = '';
$success_message = '';
$response = ['status'=>'error','message'=>'Aucun produit sélectionné','cart_count'=>0];

if(!empty($products)) {

    // Initialisation des tableaux de session si nécessaire
    foreach([
        'cart_p_boutiques','cart_p_id','cart_size_id','cart_size_name',
        'cart_color_id','cart_color_name','cart_p_qty','cart_p_current_price','cart_p_name','cart_p_featured_photo','cart_keys'
    ] as $key){
        if(!isset($_SESSION[$key])) $_SESSION[$key] = [];
    }

    $already_in_cart = [];
    $added_products = [];

    foreach($products as $prod){
        $product_id = intval($prod['id']);
        $qty = max(1, intval($prod['qty']));
        $boutique = trim($prod['boutique'] ?? '');

        // read variant ids from payload (may be empty)
        $size_id = isset($prod['size_id']) ? trim($prod['size_id']) : '';
        $color_id = isset($prod['color_id']) ? trim($prod['color_id']) : '';
        $size_name = '';
        $color_name = '';

        // build a unique key for this cart row (product + size + color)
        $item_key = $product_id . '|' . ($size_id !== '' ? $size_id : '0') . '|' . ($color_id !== '' ? $color_id : '0');

        // Vérifie si déjà dans le panier (même combinaison)
        if(in_array($item_key, $_SESSION['cart_keys'])){
            $already_in_cart[] = $item_key;
            continue;
        }

        // Récupère le produit actif
        $stmt = $pdo->prepare("SELECT p_name, p_current_price, p_featured_photo 
                               FROM tbl_product 
                               WHERE p_id=? AND p_is_active=1");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        if(!$product) continue;

        // If size_id provided, attempt to fetch readable name
        if($size_id !== ''){
            $stmtSz = $pdo->prepare("SELECT size_name FROM tbl_size WHERE size_id = ?");
            $stmtSz->execute([$size_id]);
            $sr = $stmtSz->fetch(PDO::FETCH_ASSOC);
            if($sr) $size_name = $sr['size_name'];
        }
        // If color_id provided, attempt to fetch readable name
        if($color_id !== ''){
            $stmtCl = $pdo->prepare("SELECT color_name FROM tbl_color WHERE color_id = ?");
            $stmtCl->execute([$color_id]);
            $cr = $stmtCl->fetch(PDO::FETCH_ASSOC);
            if($cr) $color_name = $cr['color_name'];
        }

        // Ajout au panier
        $_SESSION['cart_p_boutiques'][] = $boutique;
        $_SESSION['cart_p_id'][] = $product_id;
        $_SESSION['cart_size_id'][] = $size_id;
        $_SESSION['cart_size_name'][] = $size_name;
        $_SESSION['cart_color_id'][] = $color_id;
        $_SESSION['cart_color_name'][] = $color_name;
        $_SESSION['cart_p_qty'][] = $qty;
        $_SESSION['cart_p_current_price'][] = $product['p_current_price'];
        $_SESSION['cart_p_name'][] = $product['p_name'];
        $_SESSION['cart_p_featured_photo'][] = $product['p_featured_photo'];
        // store item key for uniqueness
        $_SESSION['cart_keys'][] = $item_key;

        // Track add_to_cart analytics event
        try {
            // Get boutique_id from boutique name
            $stmt_boutique = $pdo->prepare("SELECT id FROM tbl_boutiques WHERE nom_boutique = ?");
            $stmt_boutique->execute([$boutique]);
            $boutique_data = $stmt_boutique->fetch(PDO::FETCH_ASSOC);
            $boutique_id = $boutique_data ? (int)$boutique_data['id'] : null;
            
            if ($boutique_id) {
                track_analytics_event($pdo, [
                    'event_type' => 'add_to_cart',
                    'boutique_id' => $boutique_id,
                    'product_id' => $product_id,
                    'cust_id' => $_SESSION['customer']['cust_id'] ?? null,
                    'page' => 'cart',
                    'event_value' => json_encode(['qty' => $qty, 'size' => $size_name, 'color' => $color_name])
                ]);
            }
        } catch (Exception $e) {
            // Log error but don't fail the cart operation
            error_log('Analytics tracking error in add_to_cart_f: ' . $e->getMessage());
        }

        $added_products[] = $product_id;
    }

    $cart_count = array_sum($_SESSION['cart_p_qty'] ?? []);

    // Build friendly messages. Map item_key back to readable product names when possible
    $already_msgs = [];
    foreach($already_in_cart as $ak){
        // ak stored as either product id or item_key
        if(strpos($ak,'|') !== false){
            list($pid,$sz,$cl) = explode('|',$ak);
            $pname = '(produit #' . $pid . ')';
            // try to fetch product name
            $st = $pdo->prepare("SELECT p_name FROM tbl_product WHERE p_id = ?"); $st->execute([$pid]); $pr = $st->fetch(PDO::FETCH_ASSOC);
            if($pr) $pname = $pr['p_name'];
            $already_msgs[] = $pname . ' (combinaison déjà dans le panier)';
        } else {
            $pid = intval($ak);
            $st = $pdo->prepare("SELECT p_name FROM tbl_product WHERE p_id = ?"); $st->execute([$pid]); $pr = $st->fetch(PDO::FETCH_ASSOC);
            $already_msgs[] = $pr ? $pr['p_name'] . ' (déjà dans le panier)' : 'Produit #' . $pid . ' (déjà dans le panier)';
        }
    }

    if(!empty($added_products) && empty($already_in_cart)){
        $success_message = "🛒 Tous les produits ont été ajoutés avec succès !";
        $response = ['status'=>'success','message'=>$success_message,'cart_count'=>$cart_count];
    }
    elseif(!empty($added_products) && !empty($already_in_cart)){
        $success_message = "⚠️ Certains produits n'ont pas été ajoutés car la combinaison existe déjà : " . implode(', ', $already_msgs);
        $response = ['status'=>'success','message'=>$success_message,'cart_count'=>$cart_count];
    }
    elseif(empty($added_products) && !empty($already_in_cart)){
        $error_message = "✅ La/les combinaison(s) sélectionnée(s) existent déjà dans votre panier : " . implode(', ', $already_msgs);
        $response = ['status'=>'error','message'=>$error_message,'cart_count'=>$cart_count];
    }

} else {
    $error_message = "Aucun produit sélectionné ❌";
    $response = ['status'=>'error','message'=>$error_message,'cart_count'=>0];
}

// Retour JSON
echo json_encode($response);
