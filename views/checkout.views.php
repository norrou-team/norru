<?php require('partials/headers_.php'); ?>

<style>
/* ===== STYLES MOBILE ULTRA HAUTE GAMME POUR CHECKOUT ===== */
@media (max-width: 767px) {
    /* Container principal */
    .page-content {
        background: linear-gradient(180deg, #fafbfc 0%, #ffffff 100%);
        padding: 20px 0;
    }
    
    .container {
        padding: 0 16px;
    }
    
    /* Toggles login/coupon */
    .login-toggle,
    .coupon-toggle {
        background: linear-gradient(135deg, #ffffff 0%, #f9fafb 100%);
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 16px;
        border: 1px solid #e5e7eb;
        box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        font-size: 14px;
        color: #374151;
    }
    
    .login-toggle a,
    .coupon-toggle a {
        color: #f77034;
        font-weight: 600;
        font-size: 14px;
    }
    
    /* Section coupon */
    .coupon-content {
        background: #ffffff;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
        border: 1px solid #e5e7eb;
        box-shadow: 0 4px 12px rgba(0,0,0,0.06);
    }
    
    .coupon-content p {
        font-size: 13px;
        color: #6b7280;
        line-height: 1.6;
        margin-bottom: 16px;
    }
    
    .input-wrapper-inline {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    
    .input-wrapper-inline input {
        width: 100% !important;
        height: 46px;
        border-radius: 10px;
        border: 1.5px solid #e5e7eb;
        padding: 0 16px;
        font-size: 14px;
        transition: all 0.3s ease;
    }
    
    .input-wrapper-inline input:focus {
        outline: none;
        border-color: #f77034;
        box-shadow: 0 0 0 3px rgba(247,112,52,0.1);
    }
    
    .input-wrapper-inline button {
        width: 100% !important;
        height: 46px;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .btn-coupon {
        background: linear-gradient(135deg, #f77034 0%, #ff8c5a 100%);
        border: none;
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(247,112,52,0.3);
    }
    
    .btn-coupon:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(247,112,52,0.4);
    }
    
    /* Points fidélité */
    .coupon-content label {
        font-size: 13px;
        font-weight: 600;
        color: #374151;
        margin-bottom: 10px;
        display: block;
    }
    
    .coupon-content label strong {
        color: #f77034;
    }
    
    /* Masquer le tableau desktop */
    .shop-table.cart-table {
        display: none !important;
    }
    
    /* Cartes produits mobiles */
    .mobile-checkout-items {
        display: block;
        margin-bottom: 24px;
    }
    
    .mobile-checkout-item {
        background: #ffffff;
        border-radius: 14px;
        padding: 16px;
        margin-bottom: 14px;
        border: 1px solid #e5e7eb;
        box-shadow: 0 3px 10px rgba(0,0,0,0.06);
    }
    
    .mobile-checkout-item .item-header {
        display: flex;
        gap: 12px;
        margin-bottom: 12px;
    }
    
    .mobile-checkout-item .item-image {
        flex: 0 0 80px;
        width: 80px;
        height: 80px;
        border-radius: 10px;
        overflow: hidden;
        background: #f9fafb;
        border: 1px solid #e5e7eb;
    }
    
    .mobile-checkout-item .item-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .mobile-checkout-item .item-info {
        flex: 1;
        min-width: 0;
    }
    
    .mobile-checkout-item .item-name {
        font-size: 14px;
        font-weight: 600;
        color: #111827;
        margin: 0 0 6px 0;
        line-height: 1.3;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    .mobile-checkout-item .item-meta {
        font-size: 11px;
        color: #9ca3af;
        line-height: 1.4;
    }
    
    .mobile-checkout-item .item-meta strong {
        color: #6b7280;
    }
    
    .mobile-checkout-item .item-details {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: 10px;
        border-top: 1px solid #f3f4f6;
    }
    
    .mobile-checkout-item .item-qty {
        font-size: 13px;
        color: #6b7280;
    }
    
    .mobile-checkout-item .item-qty strong {
        color: #374151;
        font-weight: 600;
    }
    
    .mobile-checkout-item .item-price {
        font-size: 16px;
        font-weight: 700;
        color: #f77034;
    }
    
    /* Section facturation */
    .billing-title {
        font-size: 16px;
        font-weight: 700;
        color: #111827;
        margin: 24px 0 16px 0;
        padding-bottom: 12px;
        border-bottom: 2px solid #f3f4f6;
    }
    
    .form-group {
        margin-bottom: 16px;
    }
    
    .form-group label {
        font-size: 13px;
        font-weight: 600;
        color: #374151;
        margin-bottom: 8px;
        display: block;
    }
    
    .form-control {
        width: 100%;
        height: 46px;
        border-radius: 10px;
        border: 1.5px solid #e5e7eb;
        padding: 0 16px;
        font-size: 14px;
        transition: all 0.3s ease;
    }
    
    .form-control:focus {
        outline: none;
        border-color: #f77034;
        box-shadow: 0 0 0 3px rgba(247,112,52,0.1);
    }
    
    textarea.form-control {
        height: auto;
        padding: 12px 16px;
        resize: vertical;
    }
    
    /* Résumé de commande */
    .order-summary-wrapper {
        background: linear-gradient(145deg, #ffffff 0%, #fafbfc 100%);
        border-radius: 16px;
        padding: 24px 20px;
        margin-top: 24px;
        border: 1.5px solid #e5e7eb;
        box-shadow: 0 6px 20px rgba(0,0,0,0.08);
    }
    
    .order-summary-wrapper .title {
        font-size: 18px;
        font-weight: 700;
        color: #111827;
        margin-bottom: 20px;
        padding-bottom: 12px;
        border-bottom: 2px solid #f77034;
        text-align: center;
    }
    
    .order-table {
        width: 100%;
        margin-bottom: 20px;
        table-layout: fixed;
    }
    
    .order-table thead th {
        font-size: 14px;
        font-weight: 700;
        color: #374151;
        padding-bottom: 12px;
        border-bottom: 1px solid #e5e7eb;
    }
    
    .order-table tbody tr {
        border-bottom: 1px solid #f3f4f6;
    }
    
    .order-table tbody td {
        padding: 12px 4px;
        font-size: 12px;
        color: #6b7280;
        vertical-align: top;
        word-wrap: break-word;
    }
    
    .order-table tbody td:first-child {
        width: 60%;
        padding-right: 8px;
    }
    
    .order-table tbody td:last-child {
        width: 40%;
        text-align: right;
        padding-left: 8px;
    }
    
    .order-table .product-name {
        font-weight: 500;
        color: #374151;
        font-size: 13px;
        line-height: 1.4;
        display: block;
        word-break: break-word;
    }
    
    .order-table .product-quantity {
        color: #9ca3af;
        font-size: 11px;
        margin-left: 4px;
    }
    
    .order-table .product-total {
        font-weight: 600;
        color: #1f2937;
        text-align: right;
        font-size: 13px;
        white-space: nowrap;
    }
    
    .order-table .cart-subtotal td {
        padding: 14px 4px;
        font-size: 13px;
        font-weight: 600;
    }
    
    .order-table .cart-subtotal td:first-child {
        color: #374151;
    }
    
    .order-table .cart-subtotal td:last-child {
        color: #1f2937;
    }
    
    .order-table tfoot {
        border-top: 2px solid #f77034;
    }
    
    .order-table .order-total th,
    .order-table .order-total td {
        padding: 16px 4px;
        font-size: 16px;
        font-weight: 700;
        color: #111827;
        vertical-align: middle;
    }
    
    .order-table .order-total th {
        width: 50%;
    }
    
    .order-table .order-total td {
        color: #f77034;
        text-align: right;
        font-size: 20px;
        width: 50%;
        white-space: nowrap;
    }
    
    /* Moyens de paiement */
    .payment-methods {
        margin: 24px 0;
    }
    
    .payment-methods .title {
        font-size: 15px;
        font-weight: 700;
        color: #111827;
        margin-bottom: 12px;
    }
    
    .payment-accordion .card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        margin-bottom: 10px;
        overflow: hidden;
    }
    
    .payment-accordion .card-header {
        padding: 14px 16px;
        background: #f9fafb;
        border-bottom: 1px solid #e5e7eb;
    }
    
    .payment-accordion .card-header a {
        font-size: 14px;
        font-weight: 600;
        color: #374151;
        text-decoration: none;
    }
    
    .payment-accordion .card-body {
        padding: 14px 16px;
        font-size: 13px;
        color: #6b7280;
        line-height: 1.5;
    }
    
    /* Bouton commander */
    .place-order {
        margin-top: 24px;
    }
    
    .place-order .btn {
        height: 54px;
        font-size: 16px;
        font-weight: 700;
        border-radius: 12px;
        background: linear-gradient(135deg, #1f2937 0%, #111827 100%);
        border: none;
        color: #ffffff;
        box-shadow: 0 6px 20px rgba(31,41,55,0.25);
        transition: all 0.3s ease;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .place-order .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(31,41,55,0.35);
    }
    
    /* Coupons appliqués */
    .mt-3 {
        margin-top: 16px;
    }
    
    .mt-3 ul {
        list-style: none;
        padding: 0;
        margin: 10px 0 0 0;
    }
    
    .mt-3 ul li {
        background: #f0fdf4;
        border: 1px solid #86efac;
        border-radius: 8px;
        padding: 10px 12px;
        margin-bottom: 8px;
        font-size: 12px;
        color: #16a34a;
        font-weight: 500;
    }
    
    /* Responsive inputs */
    .row.gutter-sm {
        margin-left: -6px;
        margin-right: -6px;
    }
    
    .row.gutter-sm > [class*="col-"] {
        padding-left: 6px;
        padding-right: 6px;
    }
    
    /* Sticky sidebar désactivé sur mobile */
    .sticky-sidebar-wrapper {
        position: relative !important;
    }
    
    .sticky-sidebar {
        position: relative !important;
        top: auto !important;
    }
}

/* Desktop: afficher le tableau */
@media (min-width: 768px) {
    .mobile-checkout-items {
        display: none !important;
    }
}
</style>





        <!-- Start of Main -->
        <main class="main checkout">
            <!-- Start of Breadcrumb -->
            <!-- Breadcrumb -->
<nav class="breadcrumb-nav">
    <div class="container">
        <ul class="breadcrumb shop-breadcrumb bb-no">
            <li ><a href="cart.php">Panier</a></li>
            <li class="active"><a href="checkout.php">Paiement</a></li>
        </ul>
    </div>
</nav>
            <!-- End of Breadcrumb -->

<?php
// checkout.php - version corrigée & améliorée
// >>> Démarrage session et protections
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Protect against missing $pdo
if (!isset($pdo)) {
    // Si tu inclus ce fichier depuis un contrôleur, assure-toi que $pdo est déclaré avant.
    // Sinon, décommenter et ajuster la ligne ci-dessous pour inclure la connexion.
    // require_once __DIR__ . '/../config/db.php';
    throw new Exception('PDO non défini : inclure la connexion à la base de données avant ce fichier.');
}

// Includes managers
require_once __DIR__ . '/../includes/LoyaltyManager.php';
require_once __DIR__ . '/../includes/CouponManager.php';

// Fonctions utilitaires
function safe_get_session_array($key) {
    return isset($_SESSION[$key]) && is_array($_SESSION[$key]) ? array_values($_SESSION[$key]) : [];
}
function h($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

// >>> POST handling : envoi de la commande (simplifié)
// Si tu veux gérer réellement la commande, ajoute validation, sauvegarde en DB, paiement, etc.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    // Exemple minimal : on récupère les champs cachés et on valide
    $applied_coupon_code = trim($_POST['applied_coupon_code'] ?? '');
    // Only accept applied points from logged-in users
    $applied_points = 0;
    if ($customerId) {
        $applied_points = (int) ($_POST['applied_points'] ?? 0);
    }
    // TODO : créer la commande en DB, vérifier la validité du coupon et des points côté serveur
    $_SESSION['order_success'] = 'Commande reçue (simulation).';
    // redirection pour éviter double-soumission
    header('Location: ' . $_SERVER['REQUEST_URI']);
    exit;
}

// >>> Récupération et calculs (défensive)
$customerId = $_SESSION['customer']['cust_id'] ?? null;
$customer_country = $_SESSION['customer']['cust_country'] ?? null;

// Points & conversion
$customer_points = 0;
$conversion = 0.01; // valeur par point (par défaut)
try {
    $lMgr = new LoyaltyManager($pdo);
    if ($customerId) {
        $customer_points = (int)$lMgr->getPoints($customerId, null);
    }
    $conversion = floatval($lMgr->getConversionRate()) ?: $conversion;
} catch (Exception $e) {
    // silent fail - garde valeurs par défaut
    $customer_points = $customer_points ?? 0;
}

// Chargement panier (défensif)
$arr_cart_p_id = safe_get_session_array('cart_p_id');
$arr_cart_p_name = safe_get_session_array('cart_p_name');
$arr_cart_p_current_price = safe_get_session_array('cart_p_current_price');
$arr_cart_p_qty = safe_get_session_array('cart_p_qty');
$arr_cart_p_featured_photo = safe_get_session_array('cart_p_featured_photo');
$arr_cart_size_name = safe_get_session_array('cart_size_name');
$arr_cart_color_name = safe_get_session_array('cart_color_name');
$arr_nom_boutique = safe_get_session_array('cart_p_boutiques');

$item_count = count($arr_cart_p_id);

// Si panier vide -> message
if ($item_count === 0) {
    // tu peux rediriger vers la page panier si tu veux
    // header('Location: cart.php'); exit;
}

// Totaux init
$table_total_price = 0.0;

// Calcul du sous-total
$cart_items = [];
for ($i = 0; $i < $item_count; $i++) {
    $price = floatval($arr_cart_p_current_price[$i] ?? 0.0);
    $qty = max(0, (int)($arr_cart_p_qty[$i] ?? 0));
    $sub_total = round($price * $qty, 2);
    $table_total_price += $sub_total;

    $cart_items[] = [
        'p_id' => $arr_cart_p_id[$i] ?? null,
        'name' => $arr_cart_p_name[$i] ?? '',
        'price' => $price,
        'qty' => $qty,
        'subtotal' => $sub_total,
        'photo' => $arr_cart_p_featured_photo[$i] ?? '',
        'size' => $arr_cart_size_name[$i] ?? '',
        'color' => $arr_cart_color_name[$i] ?? '',
        'boutique' => $arr_nom_boutique[$i] ?? '',
    ];
}

// >>> Shipping cost : récupère frais par pays sinon fallback global
$shipping_cost = 0.0;
try {
    $stmt = $pdo->prepare("SELECT * FROM tbl_shipping_cost WHERE country_id = ?");
    $stmt->execute([$customer_country]);
    if ($stmt->rowCount()) {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $shipping_cost = floatval($row['amount'] ?? 0.0);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM tbl_shipping_cost_all WHERE sca_id = 1 LIMIT 1");
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $shipping_cost = floatval($row['amount'] ?? 0.0);
    }
} catch (Exception $e) {
    $shipping_cost = 0.0;
}

// >>> Coupon automatique par boutique
$auto_coupon_total_discount = 0.0;
$applied_coupons = []; // list of applied coupon info
try {
    $cMgr = new CouponManager($pdo);
    // On parcourt chaque boutique et on applique son coupon s'il existe et actif
    $boutiques = array_unique(array_map(function($it){ return $it['boutique']; }, $cart_items));
    foreach ($boutiques as $boutique) {
        if (!$boutique) continue;
        // >>> ATTENTION : j'appelle une méthode proposée getActiveCouponForBoutique()
        // -> adapte si le nom est différent dans ton CouponManager
        $coupon = $cMgr->getActiveCouponForBoutique($boutique); // doit retourner null ou tableau ['code','type'=>'percent'|'fixed','value']
        if ($coupon && isset($coupon['code'])) {
            // calculer l'impact du coupon sur les items de cette boutique
            $boutique_subtotal = 0.0;
            foreach ($cart_items as $it) {
                if ($it['boutique'] === $boutique) $boutique_subtotal += $it['subtotal'];
            }
            if ($boutique_subtotal <= 0) continue;
            if ($coupon['type'] === 'percent') {
                $discount = round($boutique_subtotal * (floatval($coupon['value']) / 100.0), 2);
            } else { // fixed
                $discount = min($boutique_subtotal, floatval($coupon['value']));
            }
            if ($discount > 0) {
                $auto_coupon_total_discount += $discount;
                $applied_coupons[] = [
                    'boutique' => $boutique,
                    'code' => $coupon['code'],
                    'discount' => $discount,
                    'type' => $coupon['type'],
                    'value' => $coupon['value']
                ];
            }
        }
    }
} catch (Exception $e) {
    // ne casse pas checkout
    $auto_coupon_total_discount = 0.0;
    $applied_coupons = [];
}

// >>> Points application par défaut : aucun, utilisateur peut appliquer via UI
$applied_points = 0;
$applied_points_deduction = 0.0; // montant en monnaie

// Si l'utilisateur a soumis quelque chose via hidden fields (ex: JS)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Only accept applied points for authenticated customers
    if ($customerId) {
        $applied_points = max(0, (int)($_POST['applied_points'] ?? 0));
    } else {
        $applied_points = 0;
    }
    // Cap points au solde disponible
    if ($applied_points > $customer_points) $applied_points = $customer_points;
    $applied_points_deduction = round($applied_points * $conversion, 2);
    // On ne dépasse pas le total hors shipping
    $max_deductable = max(0, $table_total_price - $auto_coupon_total_discount);
    if ($applied_points_deduction > $max_deductable) {
        // réduire les points utilisés
        $applied_points_deduction = $max_deductable;
        $applied_points = (int) floor($applied_points_deduction / $conversion);
    }
}

// >>> Calcul final
$subtotal = round($table_total_price, 2);
$coupon_discount = round($auto_coupon_total_discount, 2);
$after_coupon = max(0, $subtotal - $coupon_discount);
$points_deduction = round($applied_points_deduction, 2);
$after_points = max(0, $after_coupon - $points_deduction);
$final_total = round($after_points + $shipping_cost, 2);

?>

<?php
// Compute per-boutique subtotals to help frontend/backend apply boutique-specific coupons correctly
$boutique_subtotals = [];
foreach ($cart_items as $it) {
    $b = $it['boutique'] ?? '';
    if ($b === '') continue;
    if (!isset($boutique_subtotals[$b])) $boutique_subtotals[$b] = 0.0;
    $boutique_subtotals[$b] += floatval($it['subtotal']);
}
// Normalize values
foreach ($boutique_subtotals as $k => $v) $boutique_subtotals[$k] = round($v, 2);

// Try to resolve boutique names to IDs from `tbl_boutiques` so backend can match by id or name.
$cart_boutique_payload = [];
try {
    $unique_names = array_keys($boutique_subtotals);
    $name_to_id = [];
    if (!empty($unique_names)) {
        // Prepare an IN() query safely
        $placeholders = implode(',', array_fill(0, count($unique_names), '?'));
        $stmt = $pdo->prepare("SELECT boutique_id, boutique_name FROM tbl_boutiques WHERE boutique_name IN ($placeholders)");
        $stmt->execute($unique_names);
        while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $name_to_id[$r['boutique_name']] = isset($r['boutique_id']) ? (int)$r['boutique_id'] : null;
        }
    }
    foreach ($boutique_subtotals as $name => $amt) {
        $cart_boutique_payload[] = [
            'id' => $name_to_id[$name] ?? null,
            'name' => $name,
            'subtotal' => round($amt, 2)
        ];
    }
} catch (Exception $e) {
    // On any error, fallback to name-only payload
    foreach ($boutique_subtotals as $name => $amt) {
        $cart_boutique_payload[] = ['id' => null, 'name' => $name, 'subtotal' => round($amt, 2)];
    }
}
?>


    <div class="page-content">
        <div class="container">
            <!-- Login / Coupon toggles -->
            <div class="login-toggle">
                Client déjà enregistré ? <a href="#" class="show-login font-weight-bold text-uppercase text-dark">Se connecter</a>
            </div>

            <form class="login-content" style="display:none;">
                <p>Si vous avez déjà commandé chez nous, entrez vos informations ci-dessous.</p>
                <div class="row">
                    <div class="col-xs-6">
                        <div class="form-group">
                            <label>Nom d'utilisateur ou e-mail *</label>
                            <input type="text" class="form-control form-control-md" name="name" required>
                        </div>
                    </div>
                    <div class="col-xs-6">
                        <div class="form-group">
                            <label>Mot de passe *</label>
                            <input type="password" class="form-control form-control-md" name="password" required>
                        </div>
                    </div>
                </div>
                <div class="form-group checkbox">
                    <input type="checkbox" class="custom-checkbox" id="remember" name="remember">
                    <label for="remember" class="mb-0 lh-2">Se souvenir de moi</label>
                    <a href="#" class="ml-3">Mot de passe oublié ?</a>
                </div>
                <button class="btn btn-rounded btn-login">Se connecter</button>
            </form>

            <div class="coupon-toggle">
                Vous avez un coupon ? <a href="#" class="show-coupon font-weight-bold text-uppercase text-dark">Entrez le code</a>
            </div>

            <div class="coupon-content mb-4" style="display:block;">
                <p>Si vous avez un code promo, appliquez-le ci-dessous. Les coupons de boutique sont appliqués automatiquement si disponibles.</p>

                <div class="coupon-form mt-3">
                    <div class="input-wrapper-inline">
                        <input class="form-control form-control-md mr-1 mb-2" type="text" name="coupon_code" id="coupon" placeholder="Entrez votre coupon">
                        <button type="button" id="apply-coupon-btn" class="btn button btn-rounded btn-coupon mb-2">Appliquer</button>
                    </div>

                    <?php if ($customerId): ?>
                    <div class="mt-2">
                        <label>Utiliser des points fidélité (Solde : <strong><?= (int)$customer_points ?> pts</strong> — Valeur : <?= LANG_VALUE_1 ?><?= number_format($customer_points * $conversion,2) ?>)</label>
                        <div class="input-wrapper-inline">
                            <input type="number" id="use-points" class="form-control form-control-md mr-1" min="0" max="<?= (int)$customer_points ?>" value="<?= (int)$applied_points ?>" placeholder="Points à utiliser">
                            <button type="button" id="apply-points-btn" class="btn btn-outline-secondary">Appliquer les points</button>
                        </div>
                        <small class="form-text text-muted">Les points ne peuvent pas dépasser le total hors frais de port.</small>
                    </div>
                    <?php else: ?>
                    <div class="mt-2">
                        <p class="text-muted">Connectez-vous pour utiliser vos points fidélité.</p>
                        <a href="login.php" class="btn btn-sm btn-primary">Se connecter</a>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if(isset($_SESSION['coupon_error'])): ?>
                    <p class="text-danger mt-2"><?= h($_SESSION['coupon_error']) ?></p>
                    <?php unset($_SESSION['coupon_error']); endif; ?>
            </div>

            <?php if ($customerId): ?>
            <div class="mb-3">
                <strong>Points fidélité :</strong> <?= (int)$customer_points ?>
                (Valeur estimée : <?= LANG_VALUE_1 ?><?= number_format($customer_points * $conversion,2) ?>)
            </div>
            <?php else: ?>
            <div class="mb-3 text-muted">
                <strong>Points fidélité :</strong> <em>Connectez-vous pour voir votre solde</em>
            </div>
            <?php endif; ?>

            <form class="form checkout-form" action="" method="post" id="checkout-form">
                <!-- Champs cachés -->
                <input type="hidden" name="applied_coupon_code" id="applied_coupon_code" value="">
                <input type="hidden" name="applied_coupon_discount" id="applied_coupon_discount" value="<?= number_format(0,2) ?>">
                <input type="hidden" name="applied_points" id="applied_points" value="<?= (int)$applied_points ?>">
                <input type="hidden" name="applied_points_deduction" id="applied_points_deduction" value="<?= number_format($applied_points_deduction,2) ?>">
                <input type="hidden" id="cart_boutique_subtotals" value='<?= h(json_encode($cart_boutique_payload)) ?>'>
                <input type="hidden" name="place_order" value="1">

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
                                <?php foreach ($cart_items as $it): ?>
                                    <tr>
                                        <td class="product-thumbnail">
                                            <div class="p-relative">
                                                <a href="#">
                                                    <figure>
                                                        <img src="boutique/admin_fin/assets/uploads/<?= h($it['photo']) ?>" alt="<?= h($it['name']) ?>" width="120" height="120">
                                                    </figure>
                                                </a>
                                            </div>
                                        </td>
                                        <td class="product-name">
                                            <strong><?= h($it['name']) ?></strong>
                                            <p class="text-muted small">
                                                Boutique : <strong><?= h($it['boutique']) ?></strong><br>
                                                Taille : <?= h($it['size']) ?><br>
                                                Couleur : <?= h($it['color']) ?>
                                            </p>
                                            <input type="hidden" name="product_id[]" value="<?= h($it['p_id']) ?>">
                                            <input type="hidden" name="product_name[]" value="<?= h($it['name']) ?>">
                                        </td>
                                        <td class="product-subtotal">
                                            <span class="amount"><?= (int)$it['qty'] ?></span>
                                        </td>
                                        <td class="product-subtotal">
                                            <span class="amount"><?= LANG_VALUE_1 ?><?= number_format($it['subtotal'],2) ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                        <!-- Version Mobile: Cartes produits -->
                        <div class="mobile-checkout-items">
                            <?php foreach ($cart_items as $it): ?>
                                <div class="mobile-checkout-item">
                                    <div class="item-header">
                                        <div class="item-image">
                                            <img src="boutique/admin_fin/assets/uploads/<?= h($it['photo']) ?>" alt="<?= h($it['name']) ?>">
                                        </div>
                                        <div class="item-info">
                                            <h4 class="item-name"><?= h($it['name']) ?></h4>
                                            <p class="item-meta">
                                                <strong><?= h($it['boutique']) ?></strong><br>
                                                <?= h($it['size']) ?> / <?= h($it['color']) ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="item-details">
                                        <span class="item-qty">Quantité: <strong><?= (int)$it['qty'] ?></strong></span>
                                        <span class="item-price"><?= LANG_VALUE_1 ?><?= number_format($it['subtotal'],2) ?></span>
                                    </div>
                                    <input type="hidden" name="product_id[]" value="<?= h($it['p_id']) ?>">
                                    <input type="hidden" name="product_name[]" value="<?= h($it['name']) ?>">
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <h3 class="title billing-title text-uppercase ls-10 pt-1 pb-3 mb-0">Détails de facturation</h3>

                        <!-- Billing fields (inchangés : adapte selon besoin) -->
                        <div class="row gutter-sm">
                            <div class="col-xs-6">
                                <div class="form-group">
                                    <label>Prénom *</label>
                                    <input type="text" class="form-control form-control-md" name="firstname" required>
                                </div>
                            </div>
                            <div class="col-xs-6">
                                <div class="form-group">
                                    <label>Nom *</label>
                                    <input type="text" class="form-control form-control-md" name="lastname" required>
                                </div>
                            </div>
                        </div>

                        <!-- ... reste du formulaire de facturation (inchangé) ... -->
                        <div class="form-group mt-3">
                            <label for="order-notes">Notes commande (optionnel)</label>
                            <textarea class="form-control mb-0" id="order-notes" name="order-notes" cols="30" rows="4" placeholder="Notes sur votre commande, ex: instructions de livraison"></textarea>
                        </div>
                    </div>

                    <div class="col-lg-5 mb-4 sticky-sidebar-wrapper">
                        <div class="order-summary-wrapper sticky-sidebar">
                            <h3 class="title text-uppercase ls-10">Votre commande</h3>
                            <div class="order-summary">
                                <table class="order-table">
                                    <thead>
                                        <tr><th colspan="2"><b>Produit</b></th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($cart_items as $it): ?>
                                            <tr class="bb-no">
                                                <td class="product-name"><?= h($it['name']) ?> <span class="product-quantity">×<?= (int)$it['qty'] ?></span></td>
                                                <td class="product-total"><?= LANG_VALUE_1 ?><?= number_format($it['subtotal'],2) ?></td>
                                            </tr>
                                        <?php endforeach; ?>

                                        <tr class="cart-subtotal bb-no">
                                            <td><b>Sous-total</b></td>
                                            <td><b id="subtotal_amount"><?= LANG_VALUE_1 ?><?= number_format($subtotal,2) ?></b></td>
                                        </tr>

                                        <tr class="cart-subtotal bb-no">
                                            <td><b>Remise coupons (automatique)</b></td>
                                            <td><b id="coupon_discount_amount">- <?= LANG_VALUE_1 ?><?= number_format($coupon_discount,2) ?></b></td>
                                        </tr>

                                        <tr class="cart-subtotal bb-no">
                                            <td><b>Déduction points</b></td>
                                            <td><b id="points_deduction_amount">- <?= LANG_VALUE_1 ?><?= number_format($points_deduction,2) ?></b></td>
                                        </tr>

                                        <tr class="cart-subtotal bb-no">
                                            <td><b>Frais de port</b></td>
                                            <td><b id="shipping_cost_amount"><?= LANG_VALUE_1 ?><?= number_format($shipping_cost,2) ?></b></td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr class="order-total">
                                            <th><b>Total</b></th>
                                            <td><b id="final_total_amount"><?= LANG_VALUE_1 ?><?= number_format($final_total,2) ?></b></td>
                                        </tr>
                                    </tfoot>
                                </table>

                                <div class="payment-methods" id="payment_method">
                                    <h4 class="title font-weight-bold ls-25 pb-0 mb-1">Moyens de paiement</h4>
                                    <div class="accordion payment-accordion">
                                        <!-- Cards accordion simplified -->
                                        <div class="card">
                                            <div class="card-header"><a href="#bank" class="collapse">Virement bancaire</a></div>
                                            <div id="bank" class="card-body expanded">
                                                <p>Effectuez le virement sur notre compte et utilisez l'ID de commande en référence.</p>
                                            </div>
                                        </div>
                                        <div class="card">
                                            <div class="card-header"><a href="#cod" class="expand">Paiement à la livraison</a></div>
                                            <div id="cod" class="card-body collapsed"><p>Payer en espèces lors de la livraison.</p></div>
                                        </div>
                                        <div class="card p-relative">
                                            <div class="card-header"><a href="#paypal" class="expand">PayPal</a></div>
                                            <div id="paypal" class="card-body collapsed">
                                                <p>Payer via PayPal. Vous pouvez régler par carte si vous n'avez pas de compte.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group place-order pt-6">
                                    <button type="submit" class="btn btn-dark btn-block btn-rounded">Passer la commande</button>
                                </div>

                                <?php if (!empty($applied_coupons)): ?>
                                    <div class="mt-3">
                                        <strong>Coupons appliqués automatiquement :</strong>
                                        <ul>
                                            <?php foreach ($applied_coupons as $ac): ?>
                                                <li><?= h($ac['boutique']) ?> — <?= h($ac['code']) ?> : -<?= LANG_VALUE_1 ?><?= number_format($ac['discount'],2) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>

                            </div>
                        </div>
                    </div>

                </div>
            </form>

        </div>
    </div>
</main>







<script></script>
<script>
// expose customer id to frontend JS (null for guests)
window.CUSTOMER_ID = <?= json_encode($customerId !== null ? (int)$customerId : null) ?>;
</script>

<?php require('partials/footer.php'); ?>

<!-- Plugin JS Files -->
<script src="assets/vendor/jquery/jquery.min.js"></script>
<script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
<script src="assets/vendor/magnific-popup/jquery.magnific-popup.min.js"></script>
<script src="assets/js/checkout-handlers.js"></script>
<script src="assets/js/main.min.js"></script>
</body>
</html>