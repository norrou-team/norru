<?php require('partials/headers_.php'); ?>
<!-- SweetAlert2 - Required for cart functionality -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php
$statement = $pdo->prepare("SELECT * FROM tbl_settings ");
$statement->execute();
$result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
foreach ($result as $row) {
    $banner_cart = $row['banner_cart'];
} 
?>

<?php
/*
|--------------------------------------------------------------------------
| Server: Handle deletion via POST
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_item') {

    // Prefer index if provided (safe). Otherwise use product_id match.
    if (isset($_POST['index'])) {
        $index = (int)$_POST['index'];
    } else {
        $index = null;
        $pid = isset($_POST['product_id']) ? (int)$_POST['product_id'] : null;
        if ($pid !== null && isset($_SESSION['cart_p_id'])) {
            foreach ($_SESSION['cart_p_id'] as $k => $v) {
                if ((int)$v === $pid) { $index = $k; break; }
            }
        }
    }

    if ($index === null || !isset($_SESSION['cart_p_id'][$index])) {
        $_SESSION['message_error'] = 'Produit introuvable dans le panier.';
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    // remove consistent entries
    $keys_to_unset = [
        'cart_p_id','cart_p_qty','cart_p_current_price','cart_p_name','cart_p_featured_photo','cart_p_boutiques',
        'cart_size_id','cart_size_name','cart_color_id','cart_color_name'
    ];
    foreach ($keys_to_unset as $k) {
        if (isset($_SESSION[$k][$index])) unset($_SESSION[$k][$index]);
    }

    // reindex arrays to keep zero-based contiguous keys
    foreach ($keys_to_unset as $k) {
        if (isset($_SESSION[$k]) && is_array($_SESSION[$k])) {
            $_SESSION[$k] = array_values($_SESSION[$k]);
        }
    }

    $_SESSION['message_success'] = 'Produit supprimé du panier.';
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

/*
|--------------------------------------------------------------------------
| Server: Handle empty cart (POST)
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart_action']) && $_POST['update_cart_action'] === 'empty_cart') {

    $keys = ['cart_p_id','cart_size_id','cart_size_name','cart_color_id','cart_color_name','cart_p_qty','cart_p_current_price','cart_p_boutiques','cart_p_name','cart_p_featured_photo'];
    foreach ($keys as $k) {
        unset($_SESSION[$k]);
    }
    $_SESSION['message_success'] = 'Panier vidé.';
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

/*
|--------------------------------------------------------------------------
| Render page (GET or fallback)
|--------------------------------------------------------------------------
*/
?>
<!-- Loader overlay -->
<style>
#cart-loader {
    position: fixed;
    inset: 0;
    background: rgba(255,255,255,0.6);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 9999;
}
#cart-loader .spinner {
    width: 64px;
    height: 64px;
    border: 6px solid rgba(0,0,0,0.1);
    border-top-color: rgba(0,0,0,0.6);
    border-radius: 50%;
    animation: spin 0.9s linear infinite;
    box-shadow: 0 6px 18px rgba(0,0,0,0.08);
}
@keyframes spin { to { transform: rotate(360deg); } }

.highlight-total {
    animation: highlightTotal 1s ease;
}
@keyframes highlightTotal {
    0% { background: #fff3cd; transform: scale(1.02); }
    50% { background: transparent; transform: scale(1); }
    100% { background: transparent; transform: scale(1); }
}
.shake {
    animation: shake 0.6s;
}
@keyframes shake {
  10%, 90% { transform: translateX(-1px); }
  20%, 80% { transform: translateX(2px); }
  30%, 50%, 70% { transform: translateX(-4px); }
  40%, 60% { transform: translateX(4px); }
}

/* Styles Mobile Optimisés pour Panier */
@media (max-width: 767px) {
    /* Masquer le tableau sur mobile */
    .shop-table.cart-table {
        display: none !important;
    }
    
    /* Container mobile des produits */
    .mobile-cart-items {
        display: block;
    }
    
    /* Carte produit mobile */
    .mobile-cart-item {
        background: #ffffff;
        border-radius: 12px;
        padding: 16px;
        margin-bottom: 16px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        border: 1px solid #e5e7eb;
        position: relative;
    }
    
    /* Header avec image et infos */
    .mobile-cart-item .item-header {
        display: flex;
        gap: 14px;
        margin-bottom: 14px;
        padding-bottom: 14px;
        border-bottom: 1px solid #f3f4f6;
    }
    
    .mobile-cart-item .item-image {
        flex: 0 0 100px;
        width: 100px;
        height: 100px;
        border-radius: 10px;
        overflow: hidden;
        background: #f9fafb;
        border: 1px solid #e5e7eb;
    }
    
    .mobile-cart-item .item-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .mobile-cart-item .item-info {
        flex: 1;
        min-width: 0;
    }
    
    .mobile-cart-item .item-name {
        font-size: 15px;
        font-weight: 600;
        color: #111827;
        margin: 0 0 6px 0;
        line-height: 1.3;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    .mobile-cart-item .item-boutique {
        font-size: 12px;
        color: #6b7280;
        margin-bottom: 4px;
    }
    
    .mobile-cart-item .item-options {
        font-size: 12px;
        color: #9ca3af;
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }
    
    .mobile-cart-item .item-option {
        background: #f3f4f6;
        padding: 3px 8px;
        border-radius: 4px;
    }
    
    /* Détails prix et quantité */
    .mobile-cart-item .item-details {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    
    .mobile-cart-item .detail-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .mobile-cart-item .detail-label {
        font-size: 13px;
        color: #6b7280;
        font-weight: 500;
    }
    
    .mobile-cart-item .detail-value {
        font-size: 14px;
        color: #1f2937;
        font-weight: 600;
    }
    
    .mobile-cart-item .item-price {
        font-size: 16px;
        color: #f77034;
        font-weight: 700;
    }
    
    /* Quantité */
    .mobile-cart-item .quantity-control {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .mobile-cart-item .quantity-input {
        width: 70px;
        height: 38px;
        border: 1.5px solid #e5e7eb;
        border-radius: 8px;
        text-align: center;
        font-size: 15px;
        font-weight: 600;
        color: #1f2937;
    }
    
    .mobile-cart-item .quantity-input:focus {
        outline: none;
        border-color: #f77034;
    }
    
    /* Total de la ligne */
    .mobile-cart-item .item-total {
        margin-top: 12px;
        padding-top: 12px;
        border-top: 1px solid #f3f4f6;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .mobile-cart-item .total-label {
        font-size: 14px;
        font-weight: 600;
        color: #374151;
    }
    
    .mobile-cart-item .total-value {
        font-size: 18px;
        font-weight: 700;
        color: #f77034;
    }
    
    /* Bouton supprimer */
    .mobile-cart-item .btn-delete-item {
        position: absolute;
        top: 12px;
        right: 12px;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #ffffff;
        border: 1px solid #e5e7eb;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ef4444;
        font-size: 14px;
        padding: 0;
        box-shadow: 0 2px 4px rgba(0,0,0,0.08);
        transition: all 0.2s ease;
    }
    
    .mobile-cart-item .btn-delete-item:hover {
        background: #fee2e2;
        border-color: #f87171;
        transform: scale(1.05);
    }
    
    /* Boutons d'action mobile */
    .cart-action {
        flex-direction: column !important;
        gap: 10px !important;
    }
    
    .cart-action .btn {
        width: 100% !important;
        margin: 0 !important;
        padding: 12px 16px;
        font-size: 14px;
    }
    
    /* Résumé mobile */
    .sticky-sidebar-wrapper {
        margin-top: 20px;
    }
    
    .cart-summary {
        position: relative;
        background: #ffffff;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        border: 1px solid #e5e7eb;
    }
    
    .cart-summary .cart-title {
        font-size: 16px;
        font-weight: 700;
        margin-bottom: 16px;
        color: #111827;
    }
    
    .cart-summary .cart-subtotal,
    .cart-summary .order-total {
        font-size: 14px;
        padding: 8px 0;
    }
    
    .cart-summary .order-total {
        font-size: 16px;
        font-weight: 700;
        color: #111827;
    }
    
    .cart-summary .order-total span {
        font-size: 20px;
        color: #f77034;
    }
    
    .cart-summary .btn-checkout {
        font-size: 15px;
        font-weight: 600;
        padding: 14px;
        border-radius: 10px;
    }
}

/* Desktop: afficher le tableau */
@media (min-width: 768px) {
    .mobile-cart-items {
        display: none !important;
    }
}
</style>

<div id="cart-loader"><div class="spinner" aria-hidden="true"></div></div>

<!-- Breadcrumb -->
<nav class="breadcrumb-nav">
    <div class="container">
        <ul class="breadcrumb shop-breadcrumb bb-no">
            <li class="active"><a href="cart.php">Panier</a></li>
            <li><a href="checkout.php">Paiement</a></li>
        </ul>
    </div>
</nav>

<!-- Flash messages -->
<?php if (!empty($_SESSION['message_success'])): ?>
    <script>Swal.fire({icon:'success',title:'Succès',text:<?= json_encode($_SESSION['message_success']) ?>});</script>
    <?php unset($_SESSION['message_success']); ?>
<?php endif; ?>
<?php if (!empty($_SESSION['message_error'])): ?>
    <script>Swal.fire({icon:'error',title:'Erreur',text:<?= json_encode($_SESSION['message_error']) ?>});</script>
    <?php unset($_SESSION['message_error']); ?>
<?php endif; ?>

<?php if (empty($_SESSION['cart_p_id'])): ?>
    <?php include("panier-vide.php"); ?>
<?php else: ?>

<div class="page-content">
    <div class="container">
        <div class="row gutter-lg mb-10">
            <!-- LEFT: Cart items -->
            <div class="col-lg-8 pr-lg-4 mb-6">

                <form id="cart-form" method="post" action="<?= htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES) ?>">
                    <input type="hidden" name="ajax" value="0" id="ajax_flag">

                    <table class="shop-table cart-table" id="cart-table">
                        <thead>
                            <tr>
                                <th>Produit</th>
                                <th></th>
                                <th>Prix</th>
                                <th>Quantité</th>
                                <th>Total</th>
                                <th>&nbsp;</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        $table_total_price = 0.0;
                        foreach ($_SESSION['cart_p_id'] as $index => $p_id):
                            $unit_price = (float)($_SESSION['cart_p_current_price'][$index] ?? 0);
                            $qty = (int)($_SESSION['cart_p_qty'][$index] ?? 1);
                            $row_total = $unit_price * $qty;
                            $table_total_price += $row_total;

                            $photo = $_SESSION['cart_p_featured_photo'][$index] ?? '';
                            $name = htmlspecialchars($_SESSION['cart_p_name'][$index] ?? '', ENT_QUOTES);
                            $boutique = htmlspecialchars($_SESSION['cart_p_boutiques'][$index] ?? '', ENT_QUOTES);
                            $size_name = htmlspecialchars($_SESSION['cart_size_name'][$index] ?? '', ENT_QUOTES);
                            $color_name = htmlspecialchars($_SESSION['cart_color_name'][$index] ?? '', ENT_QUOTES);
                        ?>
                            <tr data-session-index="<?= $index ?>" data-product-id="<?= (int)$p_id ?>">
                                <td class="product-thumbnail">
                                    <div class="p-relative">
                                        <figure>
                                            <img src="boutique/admin_fin/assets/uploads/<?= rawurlencode($photo) ?>" width="90" alt="">
                                        </figure>
                                    </div>
                                </td>

                                <td class="product-name">
                                    <strong><?= $name ?></strong>
                                    <p class="text-muted small">
                                        Boutique : <strong><?= $boutique ?></strong><br>
                                        <?= $size_name ?> / <?= $color_name ?>
                                    </p>

                                    <input type="hidden" name="product_id[]" value="<?= (int)$p_id ?>">
                                    <input type="hidden" name="product_name[]" value="<?= $name ?>">
                                </td>

                                <td class="product-price" data-unit-price="<?= number_format($unit_price,2,'.','') ?>">
                                    <?= (defined('LANG_VALUE_1') ? LANG_VALUE_1 : '$') ?><?= number_format($unit_price, 2, '.', '') ?>
                                </td>

                                <td class="product-quantity">
                                    <input type="number"
                                           name="quantity[]"
                                           class="quantity-input form-control"
                                           min="1"
                                           value="<?= $qty ?>"
                                           data-index="<?= $index ?>">
                                </td>

                                <td class="product-subtotal">
                                    <?= (defined('LANG_VALUE_1') ? LANG_VALUE_1 : '$') ?> <span class="row-total"><?= number_format($row_total, 2, '.', '') ?></span>
                                </td>

                                <td>
                                    <!-- Delete: will submit a POST form via JS -->
                                    <form method="post" class="delete-item-form d-inline" style="display:inline-block;">
                                        <input type="hidden" name="action" value="delete_item">
                                        <input type="hidden" name="index" value="<?= $index ?>">
                                        <button type="button" class="btn btn-sm btn-link text-danger btn-delete-item" data-index="<?= $index ?>" title="Supprimer"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>

                    <!-- Version Mobile: Cartes -->
                    <div class="mobile-cart-items">
                        <?php
                        $table_total_price_mobile = 0.0;
                        foreach ($_SESSION['cart_p_id'] as $index => $p_id):
                            $unit_price = (float)($_SESSION['cart_p_current_price'][$index] ?? 0);
                            $qty = (int)($_SESSION['cart_p_qty'][$index] ?? 1);
                            $row_total = $unit_price * $qty;
                            $table_total_price_mobile += $row_total;

                            $photo = $_SESSION['cart_p_featured_photo'][$index] ?? '';
                            $name = htmlspecialchars($_SESSION['cart_p_name'][$index] ?? '', ENT_QUOTES);
                            $boutique = htmlspecialchars($_SESSION['cart_p_boutiques'][$index] ?? '', ENT_QUOTES);
                            $size_name = htmlspecialchars($_SESSION['cart_size_name'][$index] ?? '', ENT_QUOTES);
                            $color_name = htmlspecialchars($_SESSION['cart_color_name'][$index] ?? '', ENT_QUOTES);
                        ?>
                            <div class="mobile-cart-item" data-session-index="<?= $index ?>" data-product-id="<?= (int)$p_id ?>">
                                <!-- Bouton supprimer -->
                                <form method="post" class="delete-item-form" style="display:inline;">
                                    <input type="hidden" name="action" value="delete_item">
                                    <input type="hidden" name="index" value="<?= $index ?>">
                                    <button type="button" class="btn btn-delete-item" data-index="<?= $index ?>" title="Supprimer">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                                
                                <div class="item-header">
                                    <div class="item-image">
                                        <img src="boutique/admin_fin/assets/uploads/<?= rawurlencode($photo) ?>" alt="<?= $name ?>">
                                    </div>
                                    <div class="item-info">
                                        <h4 class="item-name"><?= $name ?></h4>
                                        <p class="item-boutique"><strong><?= $boutique ?></strong></p>
                                        <div class="item-options">
                                            <?php if($size_name): ?><span class="item-option"><?= $size_name ?></span><?php endif; ?>
                                            <?php if($color_name): ?><span class="item-option"><?= $color_name ?></span><?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="item-details">
                                    <div class="detail-row">
                                        <span class="detail-label">Prix unitaire</span>
                                        <span class="detail-value item-price" data-unit-price="<?= number_format($unit_price,2,'.','') ?>">
                                            <?= (defined('LANG_VALUE_1') ? LANG_VALUE_1 : '$') ?><?= number_format($unit_price, 2, '.', '') ?>
                                        </span>
                                    </div>
                                    
                                    <div class="detail-row">
                                        <span class="detail-label">Quantité</span>
                                        <div class="quantity-control">
                                            <input type="number"
                                                   name="quantity[]"
                                                   class="quantity-input form-control"
                                                   min="1"
                                                   value="<?= $qty ?>"
                                                   data-index="<?= $index ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="item-total">
                                    <span class="total-label">Total</span>
                                    <span class="total-value row-total">
                                        <?= (defined('LANG_VALUE_1') ? LANG_VALUE_1 : '$') ?><?= number_format($row_total, 2, '.', '') ?>
                                    </span>
                                </div>
                                
                                <!-- Hidden inputs pour le formulaire -->
                                <input type="hidden" name="product_id[]" value="<?= (int)$p_id ?>">
                                <input type="hidden" name="product_name[]" value="<?= $name ?>">
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="cart-action mb-6 d-flex gap-2">
                        <a href="index.php" class="btn btn-dark btn-rounded btn-icon-left btn-shopping mr-auto">
                            <i class="w-icon-long-arrow-left"></i> Continuer vos achats
                        </a>

                        <button type="button" id="btn-update-ajax" class="btn btn-rounded btn-update">
                            Mettre à jour 
                        </button>

                        <button type="submit" name="update_cart_action" value="empty_cart" class="btn btn-rounded btn-default">
                            Vider le panier
                        </button>
                    </div>
                </form>

            </div>

            <!-- RIGHT: Summary -->
            <div class="col-lg-4 sticky-sidebar-wrapper">
                <div class="sticky-sidebar">
                    <div class="cart-summary mb-4" id="cart-summary-block">
                        <h3 class="cart-title text-uppercase">Total du panier</h3>

                        <div class="cart-subtotal d-flex justify-content-between">
                            <label>Sous-total</label>
                            <span id="table-total"><?= (defined('LANG_VALUE_1') ? LANG_VALUE_1 : '$') . number_format($table_total_price, 2, '.', '') ?></span>
                        </div>

                        <hr>

                        <div class="order-total d-flex justify-content-between">
                            <label>Total</label>
                            <span id="order-total"><?= (defined('LANG_VALUE_1') ? LANG_VALUE_1 : '$') . number_format($table_total_price, 2, '.', '') ?></span>
                        </div>

                        <a href="checkout.php" class="btn btn-block btn-dark btn-rounded btn-checkout mt-3">
                            Procéder au paiement <i class="w-icon-long-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- JS: AJAX update, delete via POST, loader, animations -->
<script>
(function(){
    console.log('Cart script loaded');
    
    // Check if SweetAlert2 is available
    if (typeof Swal === 'undefined') {
        console.error('SweetAlert2 not loaded! Cart functionality will be limited.');
        return;
    }
    
    const cartForm = document.getElementById('cart-form');
    const btnUpdateAjax = document.getElementById('btn-update-ajax');
    const quantityInputs = document.querySelectorAll('.quantity-input');
    const tableTotalEl = document.getElementById('table-total');
    const orderTotalEl = document.getElementById('order-total');
    const loader = document.getElementById('cart-loader');
    const cartSummaryBlock = document.getElementById('cart-summary-block');

    console.log('Elements found:', {
        cartForm: !!cartForm,
        btnUpdateAjax: !!btnUpdateAjax,
        quantityInputs: quantityInputs.length,
        loader: !!loader
    });

    function showLoader() { loader.style.display = 'flex'; }
    function hideLoader() { loader.style.display = 'none'; }

    // debounce helper
    function debounce(fn, wait) {
        let t;
        return function(...args) { clearTimeout(t); t = setTimeout(() => fn.apply(this, args), wait); };
    }

    // gather payload from DOM
    function buildPayload() {
        const ids = Array.from(document.querySelectorAll('input[name="product_id[]"]')).map(i=>i.value);
        const names = Array.from(document.querySelectorAll('input[name="product_name[]"]')).map(i=>i.value);
        const qtys = Array.from(document.querySelectorAll('input[name="quantity[]"]')).map(i=>i.value);
        return { product_id: ids, product_name: names, quantity: qtys };
    }

    // apply server returned updates to DOM
    function applyServerUpdate(resp) {
        if (!resp) return;
        if (resp.updated && resp.updated.length) {
            resp.updated.forEach(u => {
                // find row by product id (first occurrence)
                const row = document.querySelector('tr[data-product-id="'+u.product_id+'"]');
                if (row) {
                    const rowTotalEl = row.querySelector('.row-total');
                    if (rowTotalEl) rowTotalEl.textContent = Number(u.row_total).toFixed(2);
                    const unitCell = row.querySelector('[data-unit-price]');
                    if (unitCell) unitCell.textContent = '<?= (defined('LANG_VALUE_1') ? LANG_VALUE_1 : '$') ?>' + Number(u.unit_price).toFixed(2);
                }
            });
        }
        // update totals
        const total = Number(resp.table_total || 0).toFixed(2);
        tableTotalEl.textContent = '<?= (defined('LANG_VALUE_1') ? LANG_VALUE_1 : '$') ?>' + total;
        orderTotalEl.textContent = '<?= (defined('LANG_VALUE_1') ? LANG_VALUE_1 : '$') ?>' + total;

        // highlight animation
        cartSummaryBlock.classList.remove('highlight-total');
        void cartSummaryBlock.offsetWidth;
        cartSummaryBlock.classList.add('highlight-total');
    }

    async function sendUpdate() {
        console.log('sendUpdate called');
        const payload = buildPayload();
        console.log('Payload:', payload);
        
        const formData = new FormData();
        formData.append('ajax', '1');
        payload.product_id.forEach(v => formData.append('product_id[]', v));
        payload.product_name.forEach(v => formData.append('product_name[]', v));
        payload.quantity.forEach(v => formData.append('quantity[]', v));

        try {
            showLoader();
            console.log('Sending request to: ajax_update_cart.php');
            const res = await fetch('ajax_update_cart.php', { method: 'POST', credentials: 'same-origin', body: formData });
            console.log('Response status:', res.status);
            const data = await res.json();
            console.log('Response data:', data);
            
            if (data.success) {
                applyServerUpdate(data);
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'success', title: 'Mis à jour', text: 'Panier mis à jour avec succès.' });
                }
            } else {
                applyServerUpdate(data); // partial success may update totals/rows
                const message = (data.errors && data.errors.length) ? data.errors.join('\n') : 'Une erreur est survenue.';
                // shake table on error
                const table = document.getElementById('cart-table');
                if (table) {
                    table.classList.remove('shake');
                    void table.offsetWidth;
                    table.classList.add('shake');
                }
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'error', title: 'Erreur', html: message.replace(/\n/g, '<br>') });
                } else {
                    alert(message);
                }
            }
        } catch (err) {
            console.error('Update error:', err);
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'error', title: 'Erreur', text: 'Échec de la requête.' });
            } else {
                alert('Échec de la requête.');
            }
        } finally {
            hideLoader();
        }
    }

    const debouncedSend = debounce(sendUpdate, 300);

    // auto update on quantity change (debounced)
    quantityInputs.forEach(inp => {
        inp.addEventListener('input', e => {
            console.log('Quantity changed:', e.target.value);
            const v = parseInt(e.target.value, 10);
            if (isNaN(v) || v < 1) { 
                e.target.value = 1; 
                return; 
            }
            console.log('Triggering debounced update...');
            debouncedSend();
        });
    });

    btnUpdateAjax.addEventListener('click', function(e){
        e.preventDefault();
        sendUpdate();
    });

    // Delete item: intercept button, send POST by submitting neighboring form (safe with CSRF)
    document.querySelectorAll('.btn-delete-item').forEach(btn => {
        btn.addEventListener('click', function(e){
            e.preventDefault();
            console.log('Delete button clicked');
            const index = this.getAttribute('data-index');
            console.log('Item index to delete:', index);
            
            if (typeof Swal === 'undefined') {
                console.error('SweetAlert2 not available, using native confirm');
                if (confirm('Supprimer cet article ?')) {
                    const form = this.closest('.delete-item-form');
                    if (form) {
                        showLoader();
                        form.submit();
                    }
                }
                return;
            }
            
            Swal.fire({
                title: 'Supprimer cet article ?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Oui, supprimer',
                cancelButtonText: 'Annuler'
            }).then(result => {
                console.log('Swal result:', result);
                if (result.isConfirmed) {
                    // submit the form adjacent to the button (the form is the parent)
                    const form = this.closest('.delete-item-form');
                    console.log('Form found:', !!form);
                    if (form) {
                        showLoader();
                        form.submit();
                    }
                }
            });
        });
    });

})();
</script>

<?php endif; ?> 









         <?php  require('partials/footer.php');?>

    <!-- Plugin JS File -->
    <script src="assets/vendor/jquery/jquery.min.js"></script>
    <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
    <script src="assets/vendor/magnific-popup/jquery.magnific-popup.min.js"></script>
    <script src="assets/js/main.min.js"></script>
</body>

</html>