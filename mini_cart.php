<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$cart_items = $_SESSION['cart_p_id'] ?? [];
$cart_count = is_array($cart_items) ? count($cart_items) : 0;
$total = 0;
?>

<style>
/* Mini-cart: scrollable products area and fixed actions */
.dropdown-box.mini-cart{
    max-width:420px;
    width:100%;
    max-height:70vh;
    display:flex;
    flex-direction:column;
    border-radius:8px;
    box-shadow:0 10px 30px rgba(0,0,0,0.12);
    overflow:hidden;
    background:#fff;
}
.dropdown-box.mini-cart .cart-header{
    padding:10px 14px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    border-bottom:1px solid #eee;
}
.dropdown-box.mini-cart .products{
    padding:10px 12px;
    overflow:auto;
    flex:1 1 auto;
}
/*

.product.product-cart{display:flex;gap:12px;align-items:center;padding:10px 0;border-bottom:1px solid #f4f4f4}
.product .product-media img{width:90px;height:90px;object-fit:cover;border-radius:8px}
.product .product-detail{flex:1 1 auto;min-width:0}
.product .product-name{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-weight:600;color:#222;font-size:14px}
.price-box{margin-top:6px;color:#666}
.cart-total{padding:12px 14px;border-top:1px solid #eee;display:flex;justify-content:space-between;align-items:center;background:#fff}
.cart-action{padding:12px 14px;display:flex;gap:8px;background:#fff}
.cart-action .btn{flex:1}
.remove-from-cart{background:transparent;border:0;color:#b33;cursor:pointer;font-size:16px}

 Subtle scrollbar */
.products::-webkit-scrollbar{width:8px}
.products::-webkit-scrollbar-thumb{background:rgba(0,0,0,0.12);border-radius:8px}
.products{scrollbar-width:thin;scrollbar-color:rgba(0,0,0,0.12) transparent}
</style>

<div class="dropdown-box mini-cart">
    <div class="cart-header">
        <div>
            <strong>Panier</strong>
            <?php if($cart_count > 0): ?>
                <span style="color:#666;margin-left:8px;font-weight:600">(<?php echo $cart_count; ?>)</span>
            <?php endif; ?>
        </div>
        <a href="#" class="btn-close">Fermer <i class="w-icon-long-arrow-right"></i></a>
    </div>

    <div class="products" <?php if($cart_count > 4) echo 'style="max-height:280px;"'; ?> >
        <?php if(!empty($cart_items)): ?>
            <?php foreach($cart_items as $k => $product_id):
                $name  = $_SESSION['cart_p_name'][$k] ?? '';
                $qty   = $_SESSION['cart_p_qty'][$k] ?? 0;
                $price = $_SESSION['cart_p_current_price'][$k] ?? 0;
                $photo = $_SESSION['cart_p_featured_photo'][$k] ?? '';
                $subtotal = $qty * $price;
                $total += $subtotal;
            ?>
            <div class="product product-cart">
                <figure class="product-media">
                    <a href="product.php?id=<?php echo $product_id; ?>">
                        <img src="boutique/admin_fin/assets/uploads/<?php echo htmlspecialchars($photo); ?>" alt="<?php echo htmlspecialchars($name); ?>">
                    </a>
                </figure>
                <div class="product-detail">
                    <a href="product.php?id=<?php echo $product_id; ?>" class="product-name"><?php echo htmlspecialchars($name); ?></a>
                    <div class="price-box">
                        <span class="product-quantity">x<?php echo (int)$qty; ?></span>
                        <span class="product-price" style="margin-left:8px;font-weight:700">$<?php echo number_format($price,2); ?></span>
                    </div>
                </div>
                <button class="btn btn-link btn-close remove-from-cart" data-id="<?php echo $product_id; ?>" data-key="<?php echo $k; ?>" aria-label="Retirer">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="padding:12px 0;color:#666">Votre panier est vide.</p>
        <?php endif; ?>
    </div>

    <div class="cart-total">
        <label style="color:#666">Sous-total:</label>
        <span class="price" style="font-weight:700">$<?php echo number_format($total,2); ?></span>
    </div>

    <div class="cart-action">
        <a href="panier.php" class="btn btn-dark btn-outline btn-rounded">Voir le panier</a>
        <a href="checkout.php" class="btn btn-primary btn-rounded">Caisse</a>
    </div>
</div>
