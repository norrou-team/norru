<?php require('partials/headers_.php'); ?>

<!-- Start of Main -->
<main class="main checkout">
    <!-- Start of Breadcrumb -->
    <nav class="breadcrumb-nav">
        <div class="container">
            <ul class="breadcrumb shop-breadcrumb bb-no">
                <li><a href="cart.php">Panier</a></li>
                <li class="active"><a href="checkout.php">Paiement</a></li>
            </ul>
        </div>
    </nav>
    <!-- End of Breadcrumb -->

    <!-- Start of PageContent -->
    <div class="page-content">
        <div class="container">
            <div class="login-toggle">
                <form class="login-content">
                </form>
                <div class="coupon-toggle">
                    <div class="coupon-content mb-4">
                        <?php if(isset($_SESSION['coupon_error'])): ?>
                        <p class="text-danger mt-2"><?= $_SESSION['coupon_error'] ?></p>
                        <?php unset($_SESSION['coupon_error']); endif; ?>
                    </div>
                    <form class="form checkout-form" action="#" method="post">
                        <div class="row mb-9">
                            <div class="col-lg-7 pr-lg-4 mb-4">
                                <table class="shop-table cart-table">
                                    <thead>
                                        <tr>
                                            <th class="product-name"><span>Produit</span></th>
                                            <th></th>
                                            <th class="product-subtotal"><span>Quantité</span></th>
                                            <th class="product-subtotal"><span>Prix</span></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $table_total_price = 0;

                                        // Préparation des données du panier
                                        $arr_cart_p_id = array_values($_SESSION['cart_p_id']);
                                        $arr_cart_size_name = array_values($_SESSION['cart_size_name']);
                                        $arr_cart_color_name = array_values($_SESSION['cart_color_name']);
                                        $arr_cart_p_qty = array_values($_SESSION['cart_p_qty']);
                                        $arr_cart_p_current_price = array_values($_SESSION['cart_p_current_price']);
                                        $arr_cart_p_name = array_values($_SESSION['cart_p_name']);
                                        $arr_cart_p_featured_photo = array_values($_SESSION['cart_p_featured_photo']);
                                        $arr_nom_boutique = array_values($_SESSION['cart_p_boutiques']);

                                        for ($i = 0; $i < count($arr_cart_p_id); $i++):
                                            $sub_total = $arr_cart_p_current_price[$i] * $arr_cart_p_qty[$i];
                                            $table_total_price += $sub_total;
                                        ?>
                                        <tr>
                                            <td class="product-thumbnail">
                                                <img src="<?= $arr_cart_p_featured_photo[$i] ?>" alt="<?= $arr_cart_p_name[$i] ?>">
                                            </td>
                                            <td class="product-name">
                                                <h4><?= $arr_cart_p_name[$i] ?></h4>
                                                <p>Size: <?= $arr_cart_size_name[$i] ?>, Color: <?= $arr_cart_color_name[$i] ?></p>
                                            </td>
                                            <td class="product-subtotal">
                                                <input type="number" value="<?= $arr_cart_p_qty[$i] ?>" min="1" max="10">
                                            </td>
                                            <td class="product-subtotal">
                                                <?= number_format($sub_total, 2) ?> €
                                            </td>
                                        </tr>
                                        <?php endfor; ?>
                                    </tbody>
                                </table>

                                <h3 class="title billing-title text-uppercase ls-10 pt-1 pb-3 mb-0">
                                    Détails de facturation
                                </h3>
                                <div class="form-group">
                                    <label>Nom de l'entreprise (facultatif)</label>
                                    <input type="text" class="form-control form-control-md" name="company-name">
                                </div>
                                <div class="form-group">
                                    <label>Pays / Région *</label>
                                    <div class="select-box">
                                        <select name="country" required>
                                            <option value="">Sélectionnez un pays</option>
                                            <!-- Add country options here -->
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Adresse *</label>
                                    <input type="text" placeholder="Numéro de maison et nom de rue" class="form-control form-control-md mb-2" name="street-address-1" required>
                                    <input type="text" placeholder="Appartement, suite, unité, etc. (facultatif)">
                                </div>
                                <div class="form-group mb-7">
                                    <label>Adresse e-mail *</label>
                                    <input type="email" class="form-control form-control-md" name="email" required>
                                </div>
                                <div class="form-group mt-3">
                                    <label for="order-notes">Notes de commande (facultatif)</label>
                                    <textarea class="form-control mb-0" id="order-notes" name="order-notes" cols="30"></textarea>
                                </div>
                            </div>

                            <div class="col-lg-5 mb-4 sticky-sidebar-wrapper">
                                <div class="order-summary-wrapper sticky-sidebar">
                                    <h4>Résumé de la commande</h4>
                                    <p>Total: <?= number_format($table_total_price, 2) ?> €</p>
                                    <p>Frais de livraison: <span id="shipping-cost">0.00 €</span></p>
                                    <p>Total final: <b id="final-total"><?= number_format($table_total_price, 2) ?> €</b></p>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <!-- End of PageContent -->
</main>
<!-- End of Main -->

<?php require('partials/footer.php'); ?>

<!-- Plugin JS File -->
<script src="assets/vendor/jquery/jquery.min.js"></script>
<script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
<script src="assets/vendor/magnific-popup/jquery.magnific-popup.min.js"></script>
<script src="assets/js/checkout-handlers.js"></script>
<script src="assets/js/main.min.js"></script>
</body>
</html>