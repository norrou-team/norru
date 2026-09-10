<?php require('partials/headers_.php'); ?>

<style>
/* ========================================
   🎨 WISHLIST PAGE - ULTRA HAUTE GAMME MOBILE
======================================== */

@media (max-width: 767px) {
    /* Page Header & Breadcrumb - Premium Mobile */
    .wishlist-page .breadcrumb-nav {
        padding: 16px 0;
        background: linear-gradient(180deg, #fafbfc 0%, #ffffff 100%);
    }
    
    .wishlist-page .breadcrumb {
        font-size: 13px;
        padding: 0 16px;
    }
    
    .wishlist-page .breadcrumb li {
        color: #6b7280;
    }
    
    .wishlist-page .breadcrumb li a {
        color: #f77034;
        font-weight: 500;
    }

    /* Title Section - Elegant */
    .wishlist-page .page-content .container {
        padding: 0 16px 24px;
    }
    
    .wishlist-page .wishlist-title {
        font-size: 24px;
        font-weight: 700;
        color: #111827;
        margin: 24px 0 20px;
        padding-bottom: 16px;
        border-bottom: 2px solid #f77034;
        background: linear-gradient(90deg, #f77034 0%, #ff8c52 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        letter-spacing: -0.5px;
    }

    /* Hide Desktop Table */
    .wishlist-page .wishlist-table {
        display: none !important;
    }

    /* Mobile Wishlist Cards Container */
    .mobile-wishlist-container {
        display: flex;
        flex-direction: column;
        gap: 16px;
        padding: 0;
    }

    /* Individual Wishlist Card - Ultra Premium */
    .mobile-wishlist-item {
        background: linear-gradient(145deg, #ffffff 0%, #fafbfc 100%);
        border-radius: 16px;
        padding: 16px;
        position: relative;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06),
                    0 8px 24px rgba(0, 0, 0, 0.04),
                    0 16px 48px rgba(0, 0, 0, 0.03);
        border: 1px solid rgba(0, 0, 0, 0.06);
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        overflow: hidden;
    }
    
    .mobile-wishlist-item::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: linear-gradient(90deg, #f77034 0%, #ff8c52 100%);
        opacity: 0;
        transition: opacity 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .mobile-wishlist-item:active {
        transform: scale(0.98);
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08),
                    0 4px 12px rgba(0, 0, 0, 0.06);
    }
    
    .mobile-wishlist-item:active::before {
        opacity: 1;
    }

    /* Card Layout - Two Column Design */
    .mobile-wishlist-content {
        display: flex;
        gap: 16px;
        margin-bottom: 16px;
    }

    /* Product Image Section - Premium */
    .mobile-wishlist-image {
        flex-shrink: 0;
        width: 110px;
        height: 110px;
        border-radius: 12px;
        overflow: hidden;
        background: linear-gradient(145deg, #f9fafb 0%, #ffffff 100%);
        border: 1px solid rgba(0, 0, 0, 0.08);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06),
                    0 2px 6px rgba(0, 0, 0, 0.04);
        position: relative;
    }
    
    .mobile-wishlist-image::after {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(135deg, 
            rgba(255, 255, 255, 0.4) 0%, 
            transparent 50%, 
            rgba(0, 0, 0, 0.02) 100%);
        pointer-events: none;
    }
    
    .mobile-wishlist-image a {
        display: block;
        width: 100%;
        height: 100%;
    }
    
    .mobile-wishlist-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .mobile-wishlist-item:active .mobile-wishlist-image img {
        transform: scale(1.05);
    }

    /* Product Info Section */
    .mobile-wishlist-info {
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-width: 0;
    }

    /* Product Name - Premium Typography */
    .mobile-wishlist-name {
        font-size: 15px;
        font-weight: 600;
        color: #111827;
        line-height: 1.4;
        margin-bottom: 8px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
        letter-spacing: -0.2px;
    }
    
    .mobile-wishlist-name a {
        color: inherit;
        text-decoration: none;
        transition: color 0.3s ease;
    }
    
    .mobile-wishlist-name a:active {
        color: #f77034;
    }

    /* Price Display - Elegant Orange */
    .mobile-wishlist-price {
        font-size: 20px;
        font-weight: 700;
        color: #f77034;
        margin-bottom: 6px;
        text-shadow: 0 1px 2px rgba(247, 112, 52, 0.15);
        letter-spacing: -0.3px;
    }

    /* Stock Status - Modern Badge */
    .mobile-wishlist-stock {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 6px;
        width: fit-content;
        letter-spacing: 0.3px;
        text-transform: uppercase;
    }
    
    .mobile-wishlist-stock.in-stock {
        background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
        color: #065f46;
        border: 1px solid rgba(6, 95, 70, 0.15);
    }
    
    .mobile-wishlist-stock.in-stock::before {
        content: '●';
        font-size: 8px;
        color: #059669;
    }
    
    .mobile-wishlist-stock.out-of-stock {
        background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
        color: #991b1b;
        border: 1px solid rgba(153, 27, 27, 0.15);
    }
    
    .mobile-wishlist-stock.out-of-stock::before {
        content: '●';
        font-size: 8px;
        color: #dc2626;
    }

    /* Remove Button - Elegant X */
    .mobile-wishlist-remove {
        position: absolute;
        top: 12px;
        right: 12px;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: linear-gradient(145deg, #ffffff 0%, #f9fafb 100%);
        border: 1px solid rgba(0, 0, 0, 0.1);
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08),
                    0 4px 12px rgba(0, 0, 0, 0.05);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        z-index: 10;
    }
    
    .mobile-wishlist-remove i {
        font-size: 14px;
        color: #6b7280;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .mobile-wishlist-remove:active {
        transform: scale(0.92);
        background: linear-gradient(145deg, #fee2e2 0%, #fecaca 100%);
        border-color: rgba(220, 38, 38, 0.3);
        box-shadow: 0 1px 3px rgba(220, 38, 38, 0.15);
    }
    
    .mobile-wishlist-remove:active i {
        color: #dc2626;
        transform: rotate(90deg);
    }

    /* Action Buttons Row - Premium Design */
    .mobile-wishlist-actions {
        display: flex;
        gap: 10px;
        margin-top: 12px;
        padding-top: 12px;
        border-top: 1px solid rgba(0, 0, 0, 0.06);
    }

    /* Quickview Button - Outline Style */
    .mobile-wishlist-quickview {
        flex: 1;
        height: 44px;
        border-radius: 10px;
        background: transparent;
        border: 1.5px solid #e5e7eb;
        color: #374151;
        font-size: 14px;
        font-weight: 600;
        letter-spacing: 0.3px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
    }
    
    .mobile-wishlist-quickview::before {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    
    .mobile-wishlist-quickview span {
        position: relative;
        z-index: 1;
    }
    
    .mobile-wishlist-quickview:active {
        transform: scale(0.96);
        border-color: #d1d5db;
    }
    
    .mobile-wishlist-quickview:active::before {
        opacity: 1;
    }

    /* Add to Cart Button - Premium Orange */
    .mobile-wishlist-add-cart {
        flex: 1;
        height: 44px;
        border-radius: 10px;
        background: linear-gradient(135deg, #f77034 0%, #ff8c52 100%);
        border: none;
        color: #ffffff;
        font-size: 14px;
        font-weight: 600;
        letter-spacing: 0.3px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(247, 112, 52, 0.3),
                    0 2px 6px rgba(247, 112, 52, 0.2);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
    }
    
    .mobile-wishlist-add-cart::before {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(135deg, 
            rgba(255, 255, 255, 0.2) 0%, 
            transparent 50%, 
            rgba(0, 0, 0, 0.1) 100%);
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    
    .mobile-wishlist-add-cart span {
        position: relative;
        z-index: 1;
    }
    
    .mobile-wishlist-add-cart:active {
        transform: scale(0.96);
        box-shadow: 0 2px 6px rgba(247, 112, 52, 0.4),
                    0 1px 3px rgba(247, 112, 52, 0.3);
    }
    
    .mobile-wishlist-add-cart:active::before {
        opacity: 1;
    }

    /* Empty State - Elegant Message */
    .mobile-wishlist-empty {
        text-align: center;
        padding: 60px 20px;
        background: linear-gradient(145deg, #ffffff 0%, #fafbfc 100%);
        border-radius: 20px;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.04);
        border: 1px solid rgba(0, 0, 0, 0.06);
    }
    
    .mobile-wishlist-empty-icon {
        font-size: 64px;
        color: #d1d5db;
        margin-bottom: 20px;
        opacity: 0.6;
    }
    
    .mobile-wishlist-empty-text {
        font-size: 16px;
        font-weight: 600;
        color: #6b7280;
        margin-bottom: 12px;
    }
    
    .mobile-wishlist-empty-subtext {
        font-size: 14px;
        color: #9ca3af;
        line-height: 1.6;
    }

    /* Loading State */
    .mobile-wishlist-item.loading {
        opacity: 0.6;
        pointer-events: none;
    }
    
    .mobile-wishlist-item.loading::after {
        content: '';
        position: absolute;
        inset: 0;
        background: rgba(255, 255, 255, 0.8);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* Button Disabled State */
    .mobile-wishlist-quickview:disabled,
    .mobile-wishlist-add-cart:disabled {
        opacity: 0.5;
        cursor: not-allowed;
        transform: none !important;
    }

    /* Animations */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .mobile-wishlist-item {
        animation: fadeInUp 0.5s cubic-bezier(0.4, 0, 0.2, 1) backwards;
    }
    
    .mobile-wishlist-item:nth-child(1) { animation-delay: 0.05s; }
    .mobile-wishlist-item:nth-child(2) { animation-delay: 0.1s; }
    .mobile-wishlist-item:nth-child(3) { animation-delay: 0.15s; }
    .mobile-wishlist-item:nth-child(4) { animation-delay: 0.2s; }
    .mobile-wishlist-item:nth-child(5) { animation-delay: 0.25s; }

    /* Reduce motion for accessibility */
    @media (prefers-reduced-motion: reduce) {
        .mobile-wishlist-item,
        .mobile-wishlist-image img,
        .mobile-wishlist-remove,
        .mobile-wishlist-quickview,
        .mobile-wishlist-add-cart {
            animation: none !important;
            transition: none !important;
        }
    }
}
</style>



        <!-- Start of Main -->
        <main class="main wishlist-page">
            <!-- Start of Page Header 
            <div class="page-header">
                <div class="container">
                    <h1 class="page-title mb-0">Liste de souhaits</h1>
                </div>
            </div>-->
            <!-- End of Page Header -->

            <!-- Start of Breadcrumb
            <nav class="breadcrumb-nav mb-10">
                <div class="container">
                    <ul class="breadcrumb">
                        <li><a href="index.php">Accueil</a></li>
                        <li>Liste de souhaits</li>
                    </ul>
                </div>
            </nav> -->
            <!-- End of Breadcrumb -->

            <!-- Start of PageContent -->
            <div class="page-content">
                <div class="container">
                    <h3 class="wishlist-title">Ma liste de souhaits</h3>
                    <table class="shop-table wishlist-table">
                        <thead>
                            <tr>
                                <th class="product-name"><span>Produit</span></th>
                                <th></th>
                                <th class="product-price"><span>Prix</span></th>
                                <th class="product-stock-status"><span>État des stocks</span></th>
                                <th class="wishlist-action">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        // Fetch user's favorites from database
                        if (isset($_SESSION['customer']['cust_id'])) {
                            $cust_id = (int) $_SESSION['customer']['cust_id'];
                            try {
                                $stmt = $pdo->prepare("SELECT f.id_produit AS p_id, p.p_name, p.p_current_price, p.p_featured_photo, p.p_qty, p.nom_boutique FROM favories f JOIN tbl_product p ON p.p_id = f.id_produit WHERE f.id_client = ? AND p.p_is_active = 1 ORDER BY f.id DESC");
                                $stmt->execute([$cust_id]);
                                $favs = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            } catch (Exception $e) {
                                $favs = [];
                            }
                        } else {
                            $favs = [];
                        }

                        if (empty($favs)) {
                            echo '<tr><td colspan="5">Votre liste de souhaits est vide.</td></tr>';
                        } else {
                            foreach ($favs as $prod) {
                                $p_id = (int) $prod['p_id'];
                                $p_name = htmlspecialchars($prod['p_name']);
                                $p_price = number_format((float)$prod['p_current_price'], 2, '.', ' ');
                                $p_photo = htmlspecialchars($prod['p_featured_photo']);
                                $p_qty = (int) $prod['p_qty'];
                                $p_boutique = htmlspecialchars($prod['nom_boutique'] ?? '');
                                echo "<tr data-product-id=\"{$p_id}\">";
                                echo "<td class=\"product-thumbnail\"><div class=\"p-relative\"><a href=\"cart.php?id={$p_id}\"><figure><img src=\"boutique/admin_fin/assets/uploads/{$p_photo}\" alt=\"{$p_name}\" width=\"100\" height=\"120\"></figure></a><button type=\"button\" class=\"btn btn-close wishlist-remove\" data-product-id=\"{$p_id}\"><i class=\"fas fa-times\"></i></button></div></td>";
                                echo "<td class=\"product-name\"><a href=\"cart.php?id={$p_id}\">{$p_name}</a></td>";
                                echo "<td class=\"product-price\"><ins class=\"new-price\">{$p_price} </ins></td>";
                                echo "<td class=\"product-stock-status\">";
                                if ($p_qty > 0) echo "<span class=\"wishlist-in-stock\">En stock</span>"; else echo "<span class=\"wishlist-out-of-stock\">Rupture</span>";
                                echo "</td>";
                                echo "<td class=\"wishlist-action\"><div class=\"d-lg-flex\"><button class=\"btn btn-quickview btn-outline btn-default btn-rounded btn-sm mb-2 mb-lg-0 quickview-btn\" data-product-id=\"{$p_id}\">Aperçu </button>";
                              
                                //echo "<button class=\"btn btn-dark btn-rounded btn-sm ml-lg-2 btn-add-to-cart\" data-product-id=\"{$p_id}\" data-boutique=\"{$p_boutique}\">Ajouter au panier</button></div></td>";
                                echo "</tr>";
                            }
                        }
                        ?>
                        </tbody>
                    </table>
                    
                    <!-- Mobile Wishlist Cards (Hidden on Desktop) -->
                    <div class="mobile-wishlist-container" style="display: none;">
                        <?php
                        if (empty($favs)) {
                            echo '<div class="mobile-wishlist-empty">';
                            echo '<div class="mobile-wishlist-empty-icon"><i class="w-icon-heart"></i></div>';
                            echo '<div class="mobile-wishlist-empty-text">Votre liste de souhaits est vide</div>';
                            echo '<div class="mobile-wishlist-empty-subtext">Ajoutez vos produits préférés pour les retrouver facilement</div>';
                            echo '</div>';
                        } else {
                            foreach ($favs as $prod) {
                                $p_id = (int) $prod['p_id'];
                                $p_name = htmlspecialchars($prod['p_name']);
                                $p_price = number_format((float)$prod['p_current_price'], 2, '.', ' ');
                                $p_photo = htmlspecialchars($prod['p_featured_photo']);
                                $p_qty = (int) $prod['p_qty'];
                                $p_boutique = htmlspecialchars($prod['nom_boutique'] ?? '');
                                $stock_class = $p_qty > 0 ? 'in-stock' : 'out-of-stock';
                                $stock_text = $p_qty > 0 ? 'En stock' : 'Rupture';
                                
                                echo '<div class="mobile-wishlist-item" data-product-id="' . $p_id . '">';
                                
                                // Remove button
                                echo '<button type="button" class="mobile-wishlist-remove wishlist-remove" data-product-id="' . $p_id . '">';
                                echo '<i class="fas fa-times"></i>';
                                echo '</button>';
                                
                                // Content area
                                echo '<div class="mobile-wishlist-content">';
                                
                                // Image
                                echo '<div class="mobile-wishlist-image">';
                                echo '<a href="cart.php?id=' . $p_id . '">';
                                echo '<img src="boutique/admin_fin/assets/uploads/' . $p_photo . '" alt="' . $p_name . '">';
                                echo '</a>';
                                echo '</div>';
                                
                                // Info
                                echo '<div class="mobile-wishlist-info">';
                                echo '<div class="mobile-wishlist-name">';
                                echo '<a href="cart.php?id=' . $p_id . '">' . $p_name . '</a>';
                                echo '</div>';
                                echo '<div class="mobile-wishlist-price">' . $p_price . ' CFA</div>';
                                echo '<div class="mobile-wishlist-stock ' . $stock_class . '">' . $stock_text . '</div>';
                                echo '</div>';
                                
                                echo '</div>'; // end mobile-wishlist-content
                                
                                // Actions
                                echo '<div class="mobile-wishlist-actions">';
                                echo '<button class="mobile-wishlist-quickview quickview-btn" data-product-id="' . $p_id . '">';
                                echo '<span>Aperçu</span>';
                                echo '</button>';
                                // Uncomment if you want add to cart functionality
                                // echo '<button class="mobile-wishlist-add-cart btn-add-to-cart" data-product-id="' . $p_id . '" data-boutique="' . $p_boutique . '">';
                                // echo '<span>Ajouter au panier</span>';
                                // echo '</button>';
                                echo '</div>';
                                
                                echo '</div>'; // end mobile-wishlist-item
                            }
                        }
                        ?>
                    </div>
                    
                    <script>
                    // Show mobile cards on mobile, table on desktop
                    (function(){
                        function updateWishlistLayout(){
                            var isMobile = window.matchMedia('(max-width: 767px)').matches;
                            var table = document.querySelector('.wishlist-table');
                            var mobileContainer = document.querySelector('.mobile-wishlist-container');
                            
                            if(table && mobileContainer){
                                if(isMobile){
                                    table.style.display = 'none';
                                    mobileContainer.style.display = 'flex';
                                } else {
                                    table.style.display = '';
                                    mobileContainer.style.display = 'none';
                                }
                            }
                        }
                        
                        updateWishlistLayout();
                        window.addEventListener('resize', updateWishlistLayout);
                    })();
                    </script>
                    
                    <script>
                    (function(){
                        // Delegate remove from wishlist
                        document.addEventListener('click', function(e){
                            var btn = e.target.closest('.wishlist-remove');
                            if(!btn) return;
                            e.preventDefault();
                            var productId = btn.getAttribute('data-product-id');
                            if(!productId) return;
                            btn.disabled = true;
                            fetch('add_to_wishlist_ajax.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                                body: new URLSearchParams({ product_id: productId })
                            }).then(function(r){ return r.json(); }).then(function(json){
                                if(json.status === 'login'){
                                    if(typeof showToast === 'function') showToast('warning','Veuillez vous connecter pour gérer vos favoris.');
                                    else alert('Veuillez vous connecter.');
                                    return;
                                }
                                if(json.status === 'success'){
                                    if(json.action === 'removed'){
                                        // remove table row
                                        var tr = btn.closest('tr'); if(tr) tr.parentNode.removeChild(tr);
                                        // update wishlist badge if available
                                        if(typeof window.updateWishlistBadge === 'function') window.updateWishlistBadge(json.count);
                                        if(typeof showToast === 'function') showToast('success','Produit retiré des favoris.');
                                    } else if(json.action === 'added'){
                                        if(typeof window.updateWishlistBadge === 'function') window.updateWishlistBadge(json.count);
                                        if(typeof showToast === 'function') showToast('success','Produit ajouté aux favoris.');
                                    }
                                } else {
                                    if(typeof showToast === 'function') showToast('error', json.message || 'Erreur serveur.');
                                    else alert(json.message || 'Erreur serveur.');
                                }
                            }).catch(function(){ if(typeof showToast === 'function') showToast('error','Erreur serveur.'); else alert('Erreur serveur.'); })
                            .finally(function(){ btn.disabled = false; });
                        });

                        // Delegate add to cart from wishlist
                        document.addEventListener('click', function(e){
                            var btn = e.target.closest('.btn-add-to-cart');
                            if(!btn) return;
                            e.preventDefault();
                            var productId = btn.getAttribute('data-product-id');
                            var boutique = btn.getAttribute('data-boutique') || '';
                            if(!productId) return;
                            btn.disabled = true;
                            var body = new URLSearchParams();
                            body.append('form_add_to_cart', '1');
                            body.append('id', productId);
                            body.append('boutique', boutique);
                            body.append('p_qty', '1');
                            fetch('add_to_cart_ajax.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                                body: body
                            }).then(function(r){ return r.json(); }).then(function(json){
                                if(json.status === 'success'){
                                    if(typeof refreshMiniCart === 'function') try{ refreshMiniCart(); }catch(e){}
                                    if(typeof updateCartCount === 'function') try{ updateCartCount(); }catch(e){}
                                    if(typeof showToast === 'function') showToast('success', json.message || 'Produit ajouté au panier.');
                                } else {
                                    if(typeof showToast === 'function') showToast('warning', json.message || 'Erreur');
                                    else alert(json.message || 'Erreur');
                                }
                            }).catch(function(){ if(typeof showToast === 'function') showToast('error','Erreur serveur.'); else alert('Erreur serveur.'); })
                            .finally(function(){ btn.disabled = false; });
                        });
                        // Quickview: fetch real product page and show product-single fragment in the popup
                        // Use capture-phase so this runs before theme delegated handlers which use a static template
                        document.addEventListener('click', function capt(ev){
                            try{
                                var btn = ev.target.closest && ev.target.closest('.quickview-btn, .btn-quickview');
                                if(!btn) return;
                                // Prevent theme's default quickview from running
                                if(ev.preventDefault) ev.preventDefault();
                                if(ev.stopPropagation) ev.stopPropagation();

                                var id = btn.getAttribute('data-product-id');
                                if(!id) return;

                                // Fetch cart.php and extract .product-single
                                fetch('cart.php?id=' + encodeURIComponent(id), { credentials: 'same-origin' })
                                .then(function(r){ return r.text(); })
                                .then(function(html){
                                    try{
                                        var parser = new DOMParser();
                                        var doc = parser.parseFromString(html, 'text/html');
                                        // look for product-single or product-popup inside the product page
                                        var fragment = doc.querySelector('.product.product-single') || doc.querySelector('.product.product-single.product-popup');
                                        if(!fragment){
                                            // fallback: fragment not found in fetched HTML — open full product page instead
                                            if(typeof console !== 'undefined') console.warn('Quickview: product fragment not found, opening product page instead.');
                                            window.open('cart.php?id=' + encodeURIComponent(id), '_blank');
                                            return;
                                        }
                                        var content = fragment.outerHTML;
                                        // Open Wolmart popup if available, else fallback to opening product page
                                        if(window.Wolmart && typeof Wolmart.popup === 'function'){
                                            Wolmart.popup({ items: { src: content }, callbacks: { open: function(){ Wolmart.productSingle(document.querySelector('.mfp-product .product-single')); }, close: function(){ try{ var s = document.querySelector('.mfp-product .swiper-container'); if(s && s.dataset && s.dataset.slider){ /* nothing */ } }catch(e){} } } }, 'quickview');
                                        } else {
                                            // fallback: open product page in new window
                                            window.open('cart.php?id=' + encodeURIComponent(id), '_blank');
                                        }
                                    }catch(e){ if(typeof console !== 'undefined') console.error(e); }
                                }).catch(function(err){ if(typeof console !== 'undefined') console.error('Quickview fetch error', err); });

                            }catch(e){}
                        }, true);
                    })();
                    </script>
                  <!--  <div class="social-links">
                        <label>Partager sur:</label>
                        <div class="social-icons social-no-color border-thin">
                            <a href="#" class="social-icon social-facebook w-icon-facebook"></a>
                            <a href="#" class="social-icon social-twitter w-icon-twitter"></a>
                            <a href="#" class="social-icon social-pinterest w-icon-pinterest"></a>
                            <a href="#" class="social-icon social-email far fa-envelope"></a>
                            <a href="#" class="social-icon social-whatsapp fab fa-whatsapp"></a>
                        </div>
                    </div>
                </div>
            </div>
             End of PageContent -->
        </main>
        <!-- End of Main -->

      <?php  require('partials/footer.php');?>
