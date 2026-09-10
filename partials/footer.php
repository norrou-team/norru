<script>
setInterval(() => {
  fetch('update_activity.php')
}, 30000);
</script>
<script>
setInterval(() => {
    fetch('cleanup_active_users.php');
}, 5 * 60 * 1000); // 5 minutes
</script>


 <!-- Start of Footer #f4442c-->
        <footer class="footer appear-animate" data-animation-options="{
            'name': 'fadeIn'
        }">
            <div class="footer-newsletter bg-primarys" >
                <div class="container" >
                    <div class="row justify-content-center align-items-center">
                        <div class="col-xl-5 col-lg-6" >
                            <div class="icon-box icon-box-side text-white" >
                                <div class="icon-box-icon d-inline-flex">
                                    <i class="w-icon-envelop3"></i>
                                </div>
                                <div class="icon-box-content">
                                    <h4 class="icon-box-title text-white text-uppercase font-weight-bold">Abonnez-vous à notre newsletter </h4>
                                    <p class="text-white">Obtenez toutes les dernières informations sur les événements, les ventes et les offres.
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-7 col-lg-6 col-md-9 mt-4 mt-lg-0 ">
                            <!-- Cart/mini-cart script: loaded outside of the newsletter form to avoid malformed HTML -->
                            <script>
    (function(){
        // Load real cart contents by fetching `mini_cart.php` and extracting the dropdown fragment.
        var cartCache = { html: null, ts: 0 };
        function setCartLoading(show){
            var panel = document.querySelector('.cart-dropdown .dropdown-box');
            if(!panel) return;
            if(show){
                panel.dataset.loading = '1';
                panel.style.opacity = '0.6';
            } else {
                delete panel.dataset.loading;
                panel.style.opacity = '';
            }
        }

        function updateStickyCartBadge(count){
            try{
                var badge = document.querySelector('.sticky-footer .cart-count-badge');
                if(!badge) return;
                var n = Number(count) || 0;
                if(n > 0){ badge.textContent = String(n); badge.style.display = 'inline-block'; }
                else { badge.style.display = 'none'; }
            }catch(e){}
        }

        function replaceCartFragment(html){
            try{
                var parser = new DOMParser();
                var doc = parser.parseFromString(html, 'text/html');
                var frag = doc.querySelector('.cart-dropdown .dropdown-box') || doc.querySelector('.dropdown-box') || doc.querySelector('.cart-dropdown .products');
                var target = document.querySelector('.cart-dropdown .dropdown-box');
                if(frag && target){
                    target.innerHTML = frag.innerHTML;
                    try{
                        var count = 0;
                        var headerSpan = target.querySelector('.cart-header span');
                        if(headerSpan){
                            var digits = headerSpan.textContent.replace(/[^0-9]/g,'');
                            count = digits ? parseInt(digits,10) : 0;
                        } else {
                            count = target.querySelectorAll('.product.product-cart').length;
                        }
                        if(typeof updateStickyCartBadge === 'function') updateStickyCartBadge(count);
                    }catch(e){}
                }
            }catch(e){ console && console.warn && console.warn('replaceCartFragment', e); }
        }

        function fetchCartIfNeeded(){
            var now = Date.now();
            // cache for 20 seconds
            if(cartCache.html && (now - cartCache.ts) < 20000){
                replaceCartFragment(cartCache.html);
                return Promise.resolve();
            }
            console.debug && console.debug('fetchCartIfNeeded: requesting mini_cart.php');
            setCartLoading(true);
            return fetch('mini_cart.php', { credentials: 'same-origin' })
                .then(function(r){ return r.text(); })
                .then(function(html){ cartCache.html = html; cartCache.ts = Date.now(); replaceCartFragment(html); })
                .catch(function(err){ console && console.error && console.error('fetchCartIfNeeded', err); })
                .finally(function(){ setCartLoading(false); });
        }

        // Desktop: on hover (mouseenter) over .cart-dropdown, load and show the real cart
        document.addEventListener('mouseover', function(e){
            try{
                var node = e.target.closest && e.target.closest('.cart-dropdown');
                if(!node) return;
                if(window.matchMedia && window.matchMedia('(min-width: 768px)').matches){
                    // load cart content
                    fetchCartIfNeeded();
                }
            }catch(e){}
        }, true);

        // Also load when clicking the cart link (mobile handled earlier toggle)
        document.addEventListener('click', function(e){
            try{
                var cartToggle = e.target.closest && e.target.closest('.cart-dropdown > a.sticky-link, .cart-dropdown .sticky-link');
                if(!cartToggle) return;
                // Always fetch latest when user explicitly opens/taps
                fetchCartIfNeeded();
            }catch(e){}
        });

        // Force an initial load on DOM ready so static demo content is replaced
        if(document.readyState === 'loading'){
            document.addEventListener('DOMContentLoaded', function(){ fetchCartIfNeeded().catch(function(){}); });
        } else {
            // already ready
            fetchCartIfNeeded().catch(function(){});
        }

        // Delegate remove-from-cart buttons inside the mini-cart
        document.addEventListener('click', function(e){
            try{
                var btn = e.target.closest && e.target.closest('.remove-from-cart');
                if(!btn) return;
                e.preventDefault();
                var productId = btn.getAttribute('data-id');
                var key = btn.getAttribute('data-key');
                btn.disabled = true;
                var payload = {};
                if(productId !== null) payload.id = productId;
                if(key !== null) payload.item_key = key;

                fetch('remove_from_cart_ajax.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json; charset=UTF-8' },
                    body: JSON.stringify(payload)
                }).then(function(r){ return r.json(); }).then(function(json){
                    if(json && json.status === 'success'){
                        fetchCartIfNeeded();
                        if(typeof updateCartCount === 'function') try{ updateCartCount(); }catch(e){}
                        if(typeof updateStickyCartBadge === 'function' && typeof json.cart_count !== 'undefined') try{ updateStickyCartBadge(json.cart_count); }catch(e){}
                        if(typeof showToast === 'function') showToast('success', json.message || 'Produit retiré du panier.');
                    } else {
                        if(typeof showToast === 'function') showToast('warning', (json && json.message) || 'Impossible de retirer le produit.');
                    }
                }).catch(function(){ if(typeof showToast === 'function') showToast('error','Erreur serveur.'); })
                .finally(function(){ btn.disabled = false; });
            }catch(e){}
        });

        // Close button inside mini-cart panel
        document.addEventListener('click', function(e){
            try{
                var closeBtn = e.target.closest && e.target.closest('.cart-dropdown .dropdown-box .btn-close');
                if(!closeBtn) return;
                var panel = closeBtn.closest('.dropdown-box');
                if(panel) panel.classList.remove('mobile-open');
            }catch(e){}
        });
        // Expose refresh function so other scripts can refresh the mini-cart without reloading
        try{
            window.refreshMiniCart = fetchCartIfNeeded;
            window.updateStickyCartBadge = updateStickyCartBadge;
            document.addEventListener('kimrah:cart-changed', function(ev){
                try{
                    fetchCartIfNeeded();
                    if(ev && ev.detail && typeof ev.detail.count !== 'undefined') updateStickyCartBadge(ev.detail.count);
                }catch(e){}
            });
        }catch(e){}
    })();
    </script>

                            <form action="#" method="get" class="input-wrapper input-wrapper-inline input-wrapper-rounded">
                                <input type="email" class="form-control mr-2 bg-white" name="email" id="email"
                                    placeholder="Votre adresse e-mail" />
                                <button class="btn btn-dark btn-rounded" type="submit">S'abonner<i
                                        class="w-icon-long-arrow-right"></i></button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>



            <div class="container">
                <div class="footer-top">
                    <div class="row">
                        <div class="col-lg-4 col-sm-6">
                            <div class="widget widget-about">
                                <a href="demo1.html" class="logo-footer">
                                    <img src="assets/images/demos/demo14/footer_logo.png" alt="logo-footer" width="144"
                                        height="45" />
                                </a>
                                <div class="widget-body">
                                    <p class="widget-about-title">Service client
support@nouru.net
</p>
                                    <a href="" class="widget-about-call">24/24</a>
                                    <p class="widget-about-desc">Nouru — une nouvelle façon d’acheter.
                                    </p>

                                    <div class="social-icons social-icons-colored">
                                        <a href="#" class="social-icon social-facebook w-icon-facebook"></a>
                                        <a href="#" class="social-icon social-twitter w-icon-twitter"></a>
                                        <a href="#" class="social-icon social-instagram w-icon-instagram"></a>
                                        <a href="#" class="social-icon social-youtube w-icon-youtube"></a>
                                        <a href="#" class="social-icon social-pinterest w-icon-pinterest"></a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-2 col-sm-6">
                            <div class="widget">
                                <h3 class="widget-title">Entreprise</h3>
                                <ul class="widget-body">
                                    <li><a href="about-us.html">À propos</a></li>
                                    <li><a href="#">Contact</a></li>
                                    <li><a href="#">Devenir vendeur</a></li>
                                    
                                </ul>
                            </div>
                        </div>

                          <div class="col-lg-2 col-sm-6">
                            <div class="widget">
                                <h3 class="widget-title">Mon compte</h3>
                                <ul class="widget-body">
                                    <li><a href="about-us.html">Se connecter</a></li>
                                    <li><a href="#">Mon panier</a></li>
                                    <li><a href="#">Mes favoris</a></li>
                                    <li><a href="contact-us.html">Suivre ma commande</a></li>
                                   
                                </ul>
                            </div>
                        </div>
                        <div class="col-lg-2 col-sm-6">
                            <div class="widget">
                                <h4 class="widget-title">Service client</h4>
                                <ul class="widget-body">
                                    <li><a href="#">Centre d’aide</a></li>
                                    <li><a href="cart.html">Livraison</a></li>
                                    <li><a href="login.html">Retours & remboursement</a></li>
                                    <li><a href="#">Modes de paiement</a></li>
                                   
                                </ul>
                            </div>
                        </div>
                        <div class="col-lg-2 col-sm-6">
                            <div class="widget">
                                <h4 class="widget-title">Informations légales</h4>
                                <ul class="widget-body">
                                    <li><a href="#">CGU</a></li>
                                    <li><a href="#">Confidentialité</a></li>
                                    <li><a href="#">Mentions légales je garde ça sur mon footer jajoute plus rien</a></li>
                                    
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="footer-middle">
                    <div class="widget widget-category">
                        <?php 
$statement1 = $pdo->prepare("SELECT * FROM tbl_mid_category LIMIT 9");
$statement1->execute();
$result1 = $statement1->fetchAll(PDO::FETCH_ASSOC);
foreach ($result1 as $row1) { ?>
                        <div class="category-box">
                            <h6 class="category-name"><?php echo htmlspecialchars($row1['mcat_name']); ?> :</h6><br>
                            <?php
// Sélectionner les sous-catégories basées sur mcat_id
$statement2 = $pdo->prepare("SELECT * FROM tbl_end_category WHERE mcat_id = ?");
$statement2->execute(array($row1['mcat_id']));
$result2 = $statement2->fetchAll(PDO::FETCH_ASSOC);

// Vérifier si des sous-catégories existent
if (count($result2) > 0) {
    foreach ($result2 as $row2) {
        // Requête pour obtenir le nombre de produits dans chaque sous-catégorie
        $statement3 = $pdo->prepare("SELECT COUNT(p.p_id) AS product_count FROM tbl_product p WHERE p.ecat_id = ?");
        $statement3->execute(array($row2['ecat_id']));
        $productCount = $statement3->fetch(PDO::FETCH_ASSOC)['product_count'];
        ?>
          <a href="categorie_list.php?id=<?php echo $row2['ecat_id']; ?>&type=end-category" class="footer-category-link"><?php echo htmlspecialchars($row2['ecat_name']); ?></a>
    <?php }
} else { ?>
    <li class="sidebar-submenu-category">
        <p class="product-name">Aucune sous-catégorie disponible</p>
    </li>
<?php } ?>
                            
                        </div>
 <?php } ?>
                        
                        
                        
                        
                    </div>
                </div>
                <div class="footer-bottom">
                    <div class="footer-left">
                        <p class="copyright">Copyright &copy; <a href="#">nuru</a> tous droits réservés..</p>
                    </div>
                    <div class="footer-right">
                        <span class="payment-label mr-lg-8">Nous utilisons le paiement sécurisé pour</span>
                        <figure class="payment">
                            <img src="assets/images/payment.png" alt="payment" width="159" height="25" />
                        </figure>
                    </div>
                </div>
            </div>
        </footer>
        <!-- End of Footer -->
    </div>
    <!-- End of Page-wrapper-->

    <!-- Start of Sticky Footer -->
    <div class="sticky-footer sticky-content fix-bottom">
        <a href="index.php" class="sticky-link" data-page="home">
            <i class="w-icon-home"></i>
            <p>Accueil</p>
        </a>
        <a href="live/index.php" class="sticky-link" data-page="live">
            <i class="w-icon-camera"></i>
            <p>Live</p>
        </a>
        <?php
        $is_logged_in = isset($_SESSION['customer']);
        if (isset($_SESSION['customer'])) {
            $user = $_SESSION['customer'];
            $nom_complet = htmlspecialchars($user['cust_name'] ?? 'Utilisateur');
            $type_user = $user['type_user'] ?? 'client';

            // Détermine le lien du profil selon le type d'utilisateur
            if ($type_user === 'fournisseur') {
                $lien_profil = 'profil_fournisseur.php';
            } else {
                $lien_profil = 'customer_profile.php';
            }
            ?>
            <a href="<?php echo $lien_profil; ?>" class="sticky-link" data-page="account">
                <i class="w-icon-account"></i>
                <p>Profil</p>
            </a>
        <?php } else { ?>
            <a href="login.php" class="sticky-link" data-page="account">
                <i class="w-icon-account"></i>
                <p>Compte</p>
            </a>
        <?php } ?>
       <!--  <a href="compare.php" class="sticky-link" data-page="compare">
            <i class="w-icon-compare"></i>
            <?php 
            // S'assurer que c'est bien un tableau
            if(!isset($_SESSION['compare']) || !is_array($_SESSION['compare'])){
                $_SESSION['compare'] = [];
            }
            
            $compare_count = count($_SESSION['compare']);
            $compare_display = $compare_count > 9 ? '9+' : $compare_count;
            ?>
            <?php if($compare_count > 0): ?>
            <span id="sticky-compare-count" class="compare-count-badge" aria-live="polite" aria-atomic="true"><?php echo $compare_display; ?></span>
            <?php else: ?>
            <span id="sticky-compare-count" class="compare-count-badge" aria-live="polite" aria-atomic="true" style="display: none;">0</span>
            <?php endif; ?>
            <p>Comparer</p>
        </a>-->
        <?php if(isset($_SESSION['customer']) && !empty($_SESSION['customer'])): ?>
            <?php
            // Count wishlist items from database for logged-in users
            $wishlist_count = 0;
            if(isset($_SESSION['customer']['cust_id']) && !empty($_SESSION['customer']['cust_id'])){
                try{
                    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM favories WHERE id_client = ?");
                    $stmt->execute([(int)$_SESSION['customer']['cust_id']]);
                    $result = $stmt->fetch(PDO::FETCH_ASSOC);
                    $wishlist_count = (int)($result['total'] ?? 0);
                }catch(Exception $e){
                    $wishlist_count = 0;
                }
            }
            ?>
            <a href="wishlist.php" class="sticky-link" data-page="wishlist">
                <i class="w-icon-heart"></i>
                <?php if($wishlist_count > 0): ?>
                    <?php $wishlist_display = $wishlist_count > 9 ? '9+' : $wishlist_count; ?>
                    <span id="sticky-wishlist-count" class="wishlist-count-badge" aria-live="polite" aria-atomic="true"><?php echo $wishlist_display; ?></span>
                <?php endif; ?>
                <p>Favoris</p>
            </a>
        <?php endif; ?>
        <div class="cart-dropdown dir-up">
            
      
            <a href="panier.php" class="sticky-link" id="sticky-cart-link" data-page="cart" aria-haspopup="true" aria-expanded="false" aria-controls="mini-cart-dropdown">
                <i class="w-icon-cart" aria-hidden="true"></i>
                <?php 
                $cart_count = (int)(!empty($_SESSION['cart_p_id']) ? array_sum($_SESSION['cart_p_qty']) : 0);
                $cart_display = $cart_count > 9 ? '9+' : $cart_count;
                ?>
                <span id="sticky-cart-count" class="cart-count-badge cart-count" aria-live="polite" aria-atomic="true"><?php echo $cart_display; ?></span>
                <p>Panier</p>
            </a>
            <?php
            // Include server-generated mini cart markup so the dropdown shows real items.
            $miniPath = __DIR__ . '/../mini_cart.php';
            if (file_exists($miniPath)) {
                include $miniPath;
            } else {
                // Fallback: keep the static dropdown-box so layout doesn't break
                ?>
                <div class="dropdown-box">
                    <div class="products">
                        <p style="padding:12px 0;color:#666">Votre panier est vide.</p>
                    </div>
                </div>
                <?php
            }
            ?>
            <!-- End of Dropdown Box -->
        </div>

        <!-- Animated indicator (will be positioned by JS) -->
        <div class="sticky-indicator" aria-hidden="true"></div>

       <!--   <div class="header-search hs-toggle dir-up">
            <a href="#" class="search-toggle sticky-link" data-page="search">
                <i class="w-icon-search"></i>
                <p>Rechercher</p>
            </a>
            <form action="#" class="input-wrapper">
                <input type="text" class="form-control" name="search" autocomplete="off" placeholder="Rechercher"
                    required />
                <button class="btn btn-search" type="submit">
                    <i class="w-icon-search"></i>
                </button>
            </form>
        </div>-->

    </div>
    <!-- End of Sticky Footer -->

    <!-- Mobile: keep only sticky icons from newsletter downward -->
    <style>
    /* ========================================
       🎨 STICKY FOOTER - ULTRA HAUTE GAMME
    ======================================== */
    
    @media (max-width: 767px) {
        /* Hide the large footer and newsletter (blue area) on small screens to keep a compact mobile view */
        footer .container { display: none !important; }
        footer .footer-newsletter { display: none !important; }

        /* Sticky Footer - Design ultra luxe */
        .sticky-footer { 
            display: flex !important; 
            position: fixed !important; 
            left: 0 !important; 
            right: 0 !important; 
            bottom: 0 !important; 
            width: 100% !important;
            margin: 0 !important;
            z-index: 9999 !important; 
            background: linear-gradient(180deg, 
                rgba(255,255,255,0.98) 0%, 
                rgba(252,252,254,0.98) 50%,
                rgba(249,250,252,0.98) 100%);
            border-top: 0.5px solid rgba(0, 0, 0, 0.06);
            /* subtler, refined shadow and glass effect */
            box-shadow: 0 -6px 18px rgba(6, 18, 28, 0.06),
                        0 -1px 0 rgba(255, 255, 255, 0.5) inset;
            padding: 0;
            backdrop-filter: blur(18px) saturate(140%);
            -webkit-backdrop-filter: blur(18px) saturate(140%);
            transform: translate3d(0, 0, 0) !important;
            -webkit-transform: translate3d(0, 0, 0) !important;
            -webkit-backface-visibility: hidden;
            backface-visibility: hidden;
            -webkit-perspective: 1000;
            perspective: 1000;
            pointer-events: auto;
            touch-action: manipulation;
        }

        /* Sticky Links - Ultra Sophistication */
        .sticky-footer .sticky-link { 
            flex: 1 1 auto; 
            text-align: center; 
            /* slightly larger hit area while keeping compact look */
            padding: 10px 8px 8px;
            position: relative;
            transition: transform 160ms cubic-bezier(.2,.9,.2,1), background 160ms cubic-bezier(.2,.9,.2,1), color 160ms cubic-bezier(.2,.9,.2,1);
            will-change: transform, opacity;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            min-height: 60px;
            background: transparent;
            text-decoration: none;
            overflow: visible;
        }
        
        /* Effet de brillance subtile au repos */
        .sticky-footer .sticky-link::before {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(ellipse 60px 60px at center, rgba(255, 255, 255, 0.28) 0%, transparent 70%);
            opacity: 0;
            transition: opacity 220ms cubic-bezier(.2,.9,.2,1);
            pointer-events: none;
            z-index: 0;
        }

        /* Icônes - Simple & Élégant Mobile */
        .sticky-footer .sticky-link i { 
            font-size: 24px;
            display: block;
            color: #1f2937;
            transition: transform 220ms cubic-bezier(.2,.9,.2,1), color 220ms cubic-bezier(.2,.9,.2,1);
            font-weight: 400;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            line-height: 1;
            /* softer icon shadow for less contrast */
            filter: drop-shadow(0 1px 3px rgba(4, 8, 16, 0.06));
            position: relative;
            z-index: 1;
        }

        .sticky-footer .sticky-link:hover i { transform: translateY(-2px) scale(1.04); }

        /* Labels - Simple & Élégant */
        .sticky-footer .sticky-link p { 
            display: block;
            font-size: 10px;
            font-weight: 500;
            color: #4b5563;
            margin: 0;
            text-transform: capitalize;
            letter-spacing: 0.2px;
            transition: color 160ms cubic-bezier(.2,.9,.2,1), opacity 160ms cubic-bezier(.2,.9,.2,1);
            line-height: 1.1;
            opacity: 0.95;
            text-shadow: none;
        }

        /* État actif - Orange #f77034 ultra premium */
        .sticky-footer .sticky-link.active {
            /* Ensure active link content is perfectly centered and doesn't add top spacing */
            display: flex;
            align-items: center;
            justify-content: center;
            padding-top: 6px;
            padding-bottom: 6px;
            margin-top: 0;
            background: radial-gradient(ellipse 120px 80px at center, 
                rgba(247, 112, 52, 0.12) 0%, 
                rgba(247, 112, 52, 0.07) 40%,
                rgba(247, 112, 52, 0.02) 70%, 
                transparent 100%);
            transform: translateY(-1.6px);
        }
        
        /* Brillance active - Effet halo */
        .sticky-footer .sticky-link.active::before {
            /* reduced, non-animated halo for instantness */
            opacity: 0.85;
            background: radial-gradient(ellipse 70px 50px at center, 
                rgba(247, 112, 52, 0.18) 0%,
                rgba(247, 112, 52, 0.09) 40%, 
                rgba(247, 112, 52, 0.03) 70%, 
                transparent 100%);
            animation: none;
            pointer-events: none;
        }
        
        @keyframes haloPulse {
            /* left defined but not used to avoid continuous animation */
            0% { opacity: 1; }
            100% { opacity: 1; }
        }

        /* Indicateur actif (barre orange en bas) - Simple & Élégant */
        .sticky-footer .sticky-link.active::after {
            content: '';
            position: absolute;
            /* overlap bottom edge so no white gap appears */
            bottom: -1px;
            left: 50%;
            transform: translateX(-50%);
            /* indicator aligned under icon: relative width (responsive) */
            width: 40%;
            max-width: 64px;
            height: 3px;
            background: #f77034;
            border-radius: 3px 3px 0 0;
            /* very soft shadow */
            box-shadow: 0 -1px 4px rgba(247, 112, 52, 0.14);
            /* use scaleX + opacity for a snappy, non-layout-changing reveal */
            transition: transform 120ms cubic-bezier(.2,.9,.2,1), opacity 120ms cubic-bezier(.2,.9,.2,1);
            transform-origin: center center;
            opacity: 1;
            z-index: 2;
            pointer-events: none;
        }
        

        
        @keyframes fadeInScale {
            0% { transform: translateX(-50%) scaleX(0.6); opacity: 0; }
            100% { transform: translateX(-50%) scaleX(1); opacity: 1; }
        }

        /* Icône active - Simple & Élégant */
        .sticky-footer .sticky-link.active i {
            color: #f77034;
            transform: scale(1.12);
            font-weight: 500;
            filter: drop-shadow(0 4px 12px rgba(247, 112, 52, 0.3))
                    drop-shadow(0 2px 6px rgba(247, 112, 52, 0.2));
        }



        /* Label actif - Simple & Élégant */
        .sticky-footer .sticky-link.active p {
            color: #f77034;
            font-weight: 600;
            letter-spacing: 0.3px;
            opacity: 1;
            transform: none;
            text-shadow: none;
        }

        /* Ensure the icon and the label are centered inside the active zone */
        .sticky-footer .sticky-link.active i,
        .sticky-footer .sticky-link.active p {
            margin: 0;
            text-align: center;
        }

        /* Effet au tap - Micro-interaction premium (désactivé pour éviter mouvement) */
        .sticky-footer .sticky-link:active {
            opacity: 0.8;
            transition-duration: 0.15s;
        }

        .sticky-footer .sticky-link:active i {
            opacity: 0.7;
        }

        /* Badges des compteurs - Simple & Élégant */
        .sticky-footer .cart-count-badge,
        .sticky-footer .compare-count-badge,
        .sticky-footer .wishlist-count-badge {
            position: absolute;
            top: 5px;
            right: 50%;
            transform: translateX(16px);
            background: #f77034;
            color: #ffffff;
            border-radius: 11px;
            padding: 2px 6px;
            font-size: 10px;
            font-weight: 600;
            min-width: 21px;
            height: 21px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            box-shadow: 0 3px 8px rgba(247, 112, 52, 0.4),
                        0 1px 3px rgba(0, 0, 0, 0.15);
            line-height: 1;
            letter-spacing: 0;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
            z-index: 3;
        }
        

        
        /* Padding du body: keep only the iOS safe-area inset to avoid a large empty gap */
        body { 
            padding-bottom: env(safe-area-inset-bottom, 0px) !important; 
        }

        /* Remove residual bottom spacing from the last content element so the page sits flush
           with the sticky icons bar. This prevents an extra visual gap on pages. */
        .page-wrapper > *:last-child,
        main > *:last-child,
        .container > *:last-child {
            margin-bottom: 0 !important;
            padding-bottom: 0 !important;
        }

        /* Containers internes */
        .sticky-footer .cart-dropdown,
        .sticky-footer .header-search {
            flex: 1 1 auto;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Hover effect - Ultra Raffiné Premium */
        @media (hover: hover) {
            .sticky-footer .sticky-link:hover:not(.active) {
                background: radial-gradient(ellipse 115px 90px at center, 
                    rgba(0, 0, 0, 0.06) 0%, 
                    rgba(0, 0, 0, 0.03) 50%,
                    transparent 100%);
            }
            
            .sticky-footer .sticky-link:hover:not(.active) i {
                color: #111827;
                transform: scale(1.05);
                filter: drop-shadow(0 3px 8px rgba(0, 0, 0, 0.12));
            }
            
            .sticky-footer .sticky-link:hover:not(.active) p {
                color: #1f2937;
                opacity: 1;
            }

            /* Central animated indicator (single element) */
            .sticky-indicator {
                position: absolute;
                bottom: -1px;
                left: 0; /* fallback */
                height: 2.5px;
                width: 40px;
                background: linear-gradient(90deg, #ff8a50 0%, #f7602d 100%);
                border-radius: 3px 3px 0 0;
                box-shadow: 0 -6px 18px rgba(10,12,20,0.04), inset 0 1px 0 rgba(255,255,255,0.06);
                pointer-events: none;
                opacity: 0;
                /* Animate transform for best GPU performance */
                transition: transform 260ms cubic-bezier(.22,.98,.35,1), width 220ms cubic-bezier(.2,.9,.2,1), opacity 160ms ease;
                will-change: transform, width, opacity;
                z-index: 3;
                transform: translate3d(0,0,0);
            }

            /* gentle bounce for active icon */
            @keyframes stickyBounce {
                0% { transform: translateY(0) scale(1); }
                40% { transform: translateY(-6px) scale(1.08); }
                70% { transform: translateY(-2px) scale(1.03); }
                100% { transform: translateY(0) scale(1.06); }
            }

            .sticky-footer .sticky-link.active i {
                color: #f65b1e;
                filter: drop-shadow(0 6px 18px rgba(246,88,39,0.16));
                transform-origin: center bottom;
                animation: stickyBounce 360ms cubic-bezier(.2,.8,.2,1) both;
            }

            /* Respect reduced motion */
            @media (prefers-reduced-motion: reduce) {
                .sticky-indicator,
                .sticky-footer .sticky-link.active i { transition: none !important; animation: none !important; }
            }
        }

        /* Séparateurs premium - hidden to keep a compact seamless bar */
        .sticky-footer .sticky-link:not(:last-child)::after {
            display: none !important;
        }

        /* Optimisation performance */
        .sticky-footer,
        .sticky-footer * {
            -webkit-tap-highlight-color: transparent;
            -webkit-touch-callout: none;
            user-select: none;
        }
        
        /* Désactiver l'animation d'entrée pour éviter tout mouvement */
        .sticky-footer {
            animation: none !important;
            transform: translate3d(0, 0, 0) !important;
            -webkit-transform: translate3d(0, 0, 0) !important;
        }
    }

    /* Respect reduced motion preference */
    @media (prefers-reduced-motion: reduce) {
        .sticky-footer,
        .sticky-footer .sticky-link,
        .sticky-footer .sticky-link i,
        .sticky-footer .cart-count-badge { 
            transition: none !important; 
        }
    }
    
    /* Masquer les éléments sticky indésirables qui apparaissent au scroll en mobile */
    @media (max-width: 767px) {
        /* Masquer uniquement les éléments de navigation/header sticky, pas les boutons produit */
        .header-bottom.sticky-content.fixed,
        .header-top.sticky-content.fixed,
        .sticky-header.fixed,
        .compare-popup,
        .compare-overlay {
            display: none !important;
            visibility: hidden !important;
            opacity: 0 !important;
            pointer-events: none !important;
        }
        
        /* Garder visible le bouton d'ajout au panier sticky */
        .product-sticky-content.sticky-content {
            display: block !important;
            visibility: visible !important;
            opacity: 1 !important;
            pointer-events: auto !important;
        }
        
        /* S'assurer que la sticky-footer reste visible */
        .sticky-footer {
            display: flex !important;
            visibility: visible !important;
            opacity: 1 !important;
        }
    }
    </style>

    <script>
    (function(){
        // In some themes the sticky footer is hidden via JS/CSS on mobile; ensure it's visible when media query matches.
        function updateStickyVisibility(){
            try{
                if(window.matchMedia && window.matchMedia('(max-width: 767px)').matches){
                    var el = document.querySelector('.sticky-footer');
                    if(el) el.style.display = 'flex';
                } else {
                    // let theme control desktop visibility (no inline override)
                    var el = document.querySelector('.sticky-footer');
                    if(el) el.style.display = '';
                    document.body.style.paddingBottom = '';
                }
            }catch(e){/* ignore */}
        }
        if(window.matchMedia) {
            var mq = window.matchMedia('(max-width: 767px)');
            mq.addListener(updateStickyVisibility);
        }
        // Run once on load
        updateStickyVisibility();
    })();
    </script>

    <!-- Start of Scroll Top -->
    <a id="scroll-top" class="scroll-top" href="#top" title="Top" role="button"> <i class="w-icon-angle-up"></i> <svg
            version="1.1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 70 70">
            <circle id="progress-indicator" fill="transparent" stroke="#000000" stroke-miterlimit="10" cx="35" cy="35"
                r="34" style="stroke-dasharray: 16.4198, 400;"></circle>
        </svg> </a>
    <!-- End of Scroll Top -->

    <!-- Start of Mobile Menu -->
    <div class="mobile-menu-wrapper">
        <div class="mobile-menu-overlay"></div>
        <!-- End of .mobile-menu-overlay -->

        <a href="#" class="mobile-menu-close"><i class="close-icon"></i></a>
        <!-- End of .mobile-menu-close -->

        <div class="mobile-menu-container scrollable">
            <form action="#" method="get" class="input-wrapper">
                <input type="text" class="form-control" name="search" autocomplete="off" placeholder="Search"
                    required />
                <button class="btn btn-search" type="submit">
                    <i class="w-icon-search"></i>
                </button>
            </form>
            <!-- End of Search Form -->
            <div class="tab">
                <ul class="nav nav-tabs" role="tablist">
                    <li class="nav-item">
                        <a href="#main-menu" class="nav-link active"> Menu</a>
                    </li>
                    <li class="nav-item">
                        <a href="#categories" class="nav-link">Categories</a>
                    </li>
                </ul>
            </div> 







            <div class="tab-content">
                <div class="tab-pane active" id="main-menu">
                    <ul class="mobile-menu">
                        <li><a href="index.php">Accueil</a></li>
                        <li><a href="Magasins.php">Magasin</a></li>
                        <li><a href="Fournisseurs.php">Fournisseurs</a></li>
                        <li><a href="faq.php">FAQs</a></li>
                        <li><a href="contact-us.php">Support </a></li>
                        <li><a href="blog-grid-sidebar.html">Suivi de la commande</a></li>
                        <li><a href="blog-grid-sidebar.html">Offres du jour</a></li>
                             
                     
                        
                    </ul>
                </div>
                <div class="tab-pane" id="categories">
                    <ul class="mobile-menu">
                        <li>
                            <a href="shop-fullwidth-banner.html">
                                <i class="w-icon-tshirt2"></i>Fashion
                            </a>
                            <ul>
                                <li>
                                    <a href="#">Women</a>
                                    <ul>
                                        <li><a href="shop-fullwidth-banner.html">New Arrivals</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Best Sellers</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Trending</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Clothing</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Shoes</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Bags</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Accessories</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Jewlery &
                                                Watches</a></li>
                                    </ul>
                                </li>
                                <li>
                                    <a href="#">Men</a>
                                    <ul>
                                        <li><a href="shop-fullwidth-banner.html">New Arrivals</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Best Sellers</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Trending</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Clothing</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Shoes</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Bags</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Accessories</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Jewlery &
                                                Watches</a></li>
                                    </ul>
                                </li>
                            </ul>
                        </li>
                        <li>
                            <a href="shop-fullwidth-banner.html">
                                <i class="w-icon-home"></i>Home & Garden
                            </a>
                            <ul>
                                <li>
                                    <a href="#">Bedroom</a>
                                    <ul>
                                        <li><a href="shop-fullwidth-banner.html">Beds, Frames &
                                                Bases</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Dressers</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Nightstands</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Kid's Beds &
                                                Headboards</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Armoires</a></li>
                                    </ul>
                                </li>
                                <li>
                                    <a href="#">Living Room</a>
                                    <ul>
                                        <li><a href="shop-fullwidth-banner.html">Coffee Tables</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Chairs</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Tables</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Futons & Sofa
                                                Beds</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Cabinets &
                                                Chests</a></li>
                                    </ul>
                                </li>
                                <li>
                                    <a href="#">Office</a>
                                    <ul>
                                        <li><a href="shop-fullwidth-banner.html">Office Chairs</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Desks</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Bookcases</a></li>
                                        <li><a href="shop-fullwidth-banner.html">File Cabinets</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Breakroom
                                                Tables</a></li>
                                    </ul>
                                </li>
                                <li>
                                    <a href="#">Kitchen & Dining</a>
                                    <ul>
                                        <li><a href="shop-fullwidth-banner.html">Dining Sets</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Kitchen Storage
                                                Cabinets</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Bashers Racks</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Dining Chairs</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Dining Room
                                                Tables</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Bar Stools</a></li>
                                    </ul>
                                </li>
                            </ul>
                        </li>
                        <li>
                            <a href="shop-fullwidth-banner.html">
                                <i class="w-icon-electronics"></i>Electronics
                            </a>
                            <ul>
                                <li>
                                    <a href="#">Laptops &amp; Computers</a>
                                    <ul>
                                        <li><a href="shop-fullwidth-banner.html">Desktop
                                                Computers</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Monitors</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Laptops</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Hard Drives &amp;
                                                Storage</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Computer
                                                Accessories</a></li>
                                    </ul>
                                </li>
                                <li>
                                    <a href="#">TV &amp; Video</a>
                                    <ul>
                                        <li><a href="shop-fullwidth-banner.html">TVs</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Home Audio
                                                Speakers</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Projectors</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Media Streaming
                                                Devices</a></li>
                                    </ul>
                                </li>
                                <li>
                                    <a href="#">Digital Cameras</a>
                                    <ul>
                                        <li><a href="shop-fullwidth-banner.html">Digital SLR
                                                Cameras</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Sports & Action
                                                Cameras</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Camera Lenses</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Photo Printer</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Digital Memory
                                                Cards</a></li>
                                    </ul>
                                </li>
                                <li>
                                    <a href="#">Cell Phones</a>
                                    <ul>
                                        <li><a href="shop-fullwidth-banner.html">Carrier Phones</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Unlocked Phones</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Phone & Cellphone
                                                Cases</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Cellphone
                                                Chargers</a></li>
                                    </ul>
                                </li>
                            </ul>
                        </li>
                        <li>
                            <a href="shop-fullwidth-banner.html">
                                <i class="w-icon-furniture"></i>Furniture
                            </a>
                            <ul>
                                <li>
                                    <a href="#">Furniture</a>
                                    <ul>
                                        <li><a href="shop-fullwidth-banner.html">Sofas & Couches</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Armchairs</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Bed Frames</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Beside Tables</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Dressing Tables</a>
                                        </li>
                                    </ul>
                                </li>
                                <li>
                                    <a href="#">Lighting</a>
                                    <ul>
                                        <li><a href="shop-fullwidth-banner.html">Light Bulbs</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Lamps</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Celling Lights</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Wall Lights</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Bathroom
                                                Lighting</a></li>
                                    </ul>
                                </li>
                                <li>
                                    <a href="#">Home Accessories</a>
                                    <ul>
                                        <li><a href="shop-fullwidth-banner.html">Decorative
                                                Accessories</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Candals &
                                                Holders</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Home Fragrance</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Mirrors</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Clocks</a></li>
                                    </ul>
                                </li>
                                <li>
                                    <a href="#">Garden & Outdoors</a>
                                    <ul>
                                        <li><a href="shop-fullwidth-banner.html">Garden
                                                Furniture</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Lawn Mowers</a>
                                        </li>
                                        <li><a href="shop-fullwidth-banner.html">Pressure
                                                Washers</a></li>
                                        <li><a href="shop-fullwidth-banner.html">All Garden
                                                Tools</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Outdoor Dining</a>
                                        </li>
                                    </ul>
                                </li>
                            </ul>
                        </li>
                        <li>
                            <a href="shop-fullwidth-banner.html">
                                <i class="w-icon-heartbeat"></i>Healthy & Beauty
                            </a>
                        </li>
                        <li>
                            <a href="shop-fullwidth-banner.html">
                                <i class="w-icon-gift"></i>Gift Ideas
                            </a>
                        </li>
                        <li>
                            <a href="shop-fullwidth-banner.html">
                                <i class="w-icon-gamepad"></i>Toy & Games
                            </a>
                        </li>
                        <li>
                            <a href="shop-fullwidth-banner.html">
                                <i class="w-icon-ice-cream"></i>Cooking
                            </a>
                        </li>
                        <li>
                            <a href="shop-fullwidth-banner.html">
                                <i class="w-icon-ios"></i>Smart Phones
                            </a>
                        </li>
                        <li>
                            <a href="shop-fullwidth-banner.html">
                                <i class="w-icon-camera"></i>Cameras & Photo
                            </a>
                        </li>
                        <li>
                            <a href="shop-fullwidth-banner.html">
                                <i class="w-icon-ruby"></i>Accessories
                            </a>
                        </li>
                        <li>
                            <a href="shop-banner-sidebar.html"
                                class="font-weight-bold text-primary text-uppercase ls-25">
                                View All Categories<i class="w-icon-angle-right"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <!-- End of Mobile Menu -->

    <!-- Start of Newsletter popup -->
    <div class="newsletter-popup mfp-hide">
        <div class="newsletter-content">
            <h4 class="text-uppercase font-weight-normal ls-25">Profitez jusqu'à <span class="text-primary">25% de réduction</span></h4>
            <h2 class="ls-25">Inscrivez-vous à Nuru</h2>
            <p class="text-light ls-10">Abonnez-vous à la newsletter de Nuru pour recevoir nos offres spéciales, nouveautés et promotions.</p>
            <form action="#" method="get" class="input-wrapper input-wrapper-inline input-wrapper-round">
                <input type="email" class="form-control email font-size-md" name="email" id="email2"
                    placeholder="Votre adresse e-mail" required>
                <button class="btn btn-dark" type="submit">S'abonner</button>
            </form>
            <div class="form-checkbox d-flex align-items-center">
                <input type="checkbox" class="custom-checkbox" id="hide-newsletter-popup" name="hide-newsletter-popup">
                <label for="hide-newsletter-popup" class="font-size-sm text-light">Ne plus afficher ce message.</label>
            </div>
        </div>
    </div>
    <!-- End of Newsletter popup -->

    <!-- Start of Quick View -->
    <div class="product product-single product-popup">
        <div class="row gutter-lg">
            <div class="col-md-6 mb-4 mb-md-0">
                <div class="product-gallery product-gallery-sticky">
                    <div class="swiper-container product-single-swiper swiper-theme nav-inner">
                        <div class="swiper-wrapper row cols-1 gutter-no">
                            <div class="swiper-slide">
                                <figure class="product-image">
                                    <img src="assets/images/products/popup/1-440x494.jpg"
                                        data-zoom-image="assets/images/products/popup/1-800x900.jpg"
                                        alt="Water Boil Black Utensil" width="800" height="900">
                                </figure>
                            </div>
                            <div class="swiper-slide">
                                <figure class="product-image">
                                    <img src="assets/images/products/popup/2-440x494.jpg"
                                        data-zoom-image="assets/images/products/popup/2-800x900.jpg"
                                        alt="Water Boil Black Utensil" width="800" height="900">
                                </figure>
                            </div>
                            <div class="swiper-slide">
                                <figure class="product-image">
                                    <img src="assets/images/products/popup/3-440x494.jpg"
                                        data-zoom-image="assets/images/products/popup/3-800x900.jpg"
                                        alt="Water Boil Black Utensil" width="800" height="900">
                                </figure>
                            </div>
                            <div class="swiper-slide">
                                <figure class="product-image">
                                    <img src="assets/images/products/popup/4-440x494.jpg"
                                        data-zoom-image="assets/images/products/popup/4-800x900.jpg"
                                        alt="Water Boil Black Utensil" width="800" height="900">
                                </figure>
                            </div>
                        </div>
                        <button class="swiper-button-next"></button>
                        <button class="swiper-button-prev"></button>
                    </div>
                    <div class="product-thumbs-wrap swiper-container" data-swiper-options="{
                        'navigation': {
                            'nextEl': '.swiper-button-next',
                            'prevEl': '.swiper-button-prev'
                        }
                    }">
                        <div class="product-thumbs swiper-wrapper row cols-4 gutter-sm">
                            <div class="product-thumb swiper-slide">
                                <img src="assets/images/products/popup/1-103x116.jpg" alt="Product Thumb" width="103"
                                    height="116">
                            </div>
                            <div class="product-thumb swiper-slide">
                                <img src="assets/images/products/popup/2-103x116.jpg" alt="Product Thumb" width="103"
                                    height="116">
                            </div>
                            <div class="product-thumb swiper-slide">
                                <img src="assets/images/products/popup/3-103x116.jpg" alt="Product Thumb" width="103"
                                    height="116">
                            </div>
                            <div class="product-thumb swiper-slide">
                                <img src="assets/images/products/popup/4-103x116.jpg" alt="Product Thumb" width="103"
                                    height="116">
                            </div>
                        </div>
                        <button class="swiper-button-next"></button>
                        <button class="swiper-button-prev"></button>
                    </div>
                </div>
            </div>
            <div class="col-md-6 overflow-hidden p-relative">
                <div class="product-details scrollable pl-0">
                    <h2 class="product-title">Electronics Black Wrist Watch</h2>
                    <div class="product-bm-wrapper">
                        <figure class="brand">
                            <img src="assets/images/products/brand/brand-1.jpg" alt="Brand" width="102" height="48" />
                        </figure>
                        <div class="product-meta">
                            <div class="product-categories">
                                Category:
                                <span class="product-category"><a href="#">Electronics</a></span>
                            </div>
                            <div class="product-sku">
                                SKU: <span>MS46891340</span>
                            </div>
                        </div>
                    </div>

                    <hr class="product-divider">

                    <div class="product-price">$40.00</div>

                    <div class="ratings-container">
                        <div class="ratings-full">
                            <span class="ratings" style="width: 80%;"></span>
                            <span class="tooltiptext tooltip-top"></span>
                        </div>
                        <a href="#" class="rating-reviews">(3 Reviews)</a>
                    </div>

                    <div class="product-short-desc">
                        <ul class="list-type-check list-style-none">
                            <li>Ultrices eros in cursus turpis massa cursus mattis.</li>
                            <li>Volutpat ac tincidunt vitae semper quis lectus.</li>
                            <li>Aliquam id diam maecenas ultricies mi eget mauris.</li>
                        </ul>
                    </div>

                    <hr class="product-divider">

                    <div class="product-form product-variation-form product-color-swatch">
                        <label>Color:</label>
                        <div class="d-flex align-items-center product-variations">
                            <a href="#" class="color" style="background-color: #ffcc01"></a>
                            <a href="#" class="color" style="background-color: #ca6d00;"></a>
                            <a href="#" class="color" style="background-color: #1c93cb;"></a>
                            <a href="#" class="color" style="background-color: #ccc;"></a>
                            <a href="#" class="color" style="background-color: #333;"></a>
                        </div>
                    </div>
                    <div class="product-form product-variation-form product-size-swatch">
                        <label class="mb-1">Size:</label>
                        <div class="flex-wrap d-flex align-items-center product-variations">
                            <a href="#" class="size">Small</a>
                            <a href="#" class="size">Medium</a>
                            <a href="#" class="size">Large</a>
                            <a href="#" class="size">Extra Large</a>
                        </div>
                        <a href="#" class="product-variation-clean">Clean All</a>
                    </div>

                    <div class="product-variation-price">
                        <span></span>
                    </div>

                    <div class="product-form">
                        <div class="product-qty-form">
                            <div class="input-group">
                                <input class="quantity form-control" type="number" min="1" max="10000000">
                                <button class="quantity-plus w-icon-plus"></button>
                                <button class="quantity-minus w-icon-minus"></button>
                            </div>
                        </div>
                        <button class="btn btn-primary btn-cart">
                            <i class="w-icon-cart"></i>
                            <span>Add to Cart</span>
                        </button>
                    </div>

                    <div class="social-links-wrapper">
                        <div class="social-links">
                            <div class="social-icons social-no-color border-thin">
                                <a href="#" class="social-icon social-facebook w-icon-facebook"></a>
                                <a href="#" class="social-icon social-twitter w-icon-twitter"></a>
                                <a href="#" class="social-icon social-pinterest fab fa-pinterest-p"></a>
                                <a href="#" class="social-icon social-whatsapp fab fa-whatsapp"></a>
                                <a href="#" class="social-icon social-youtube fab fa-linkedin-in"></a>
                            </div>
                        </div>
                        <span class="divider d-xs-show"></span>
                        <div class="product-link-wrapper d-flex">
                            <a href="#" class="btn-product-icon btn-wishlist w-icon-heart"><span></span></a>
                            <a href="#"
                                class="btn-product-icon btn-compare btn-icon-left w-icon-compare"><span></span></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- End of Quick view -->
     <!-- Plugin JS File -->
      
    <script src="./assets/vendor/jquery/jquery.min.js"></script>
    <!-- jQuery UI pour autocomplete intelligent -->
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    <script src="./assets/vendor/jquery.count-to/jquery.count-to.min.js"></script>
    <script src="./assets/vendor/swiper/swiper-bundle.min.js"></script>
    <script src="./assets/vendor/magnific-popup/jquery.magnific-popup.min.js"></script>
    
    <!-- Compare Handler - Gestion des boutons de comparaison -->
    <script src="./assets/js/compare-handler.js"></script>
    
    <!-- Update all badges in real-time -->
    <script>
    // Helper function to format badge count (9+ if > 9)
    function formatBadgeCount(count){
        return count > 9 ? '9+' : count;
    }
    
    // Global function to update all badges (compare, wishlist, cart)
    window.updateAllBadges = function(){
        // Update compare badge
        fetch('get_compare_count.php')
            .then(r => r.json())
            .then(data => {
                var compareBadge = document.getElementById('sticky-compare-count');
                if(compareBadge){
                    var count = data.count || 0;
                    compareBadge.textContent = formatBadgeCount(count);
                    if(count > 0){
                        compareBadge.style.display = 'flex';
                    }else{
                        compareBadge.style.display = 'none';
                    }
                }
            })
            .catch(e => console.error('Error updating compare badge:', e));
        
        // Update wishlist badge (only if user is logged in)
        var wishlistBadge = document.getElementById('sticky-wishlist-count');
        if(wishlistBadge){
            fetch('get_wishlist_count.php')
                .then(r => r.json())
                .then(data => {
                    var count = data.count || 0;
                    wishlistBadge.textContent = formatBadgeCount(count);
                    if(count > 0){
                        wishlistBadge.style.display = 'flex';
                    }else{
                        wishlistBadge.style.display = 'none';
                    }
                })
                .catch(e => console.error('Error updating wishlist badge:', e));
        }
        
        // Update cart badge
        fetch('get_cart_count.php')
            .then(r => r.json())
            .then(data => {
                var cartBadge = document.getElementById('sticky-cart-count');
                if(cartBadge){
                    var count = data.count || 0;
                    cartBadge.textContent = formatBadgeCount(count);
                    if(count > 0){
                        cartBadge.style.display = 'flex';
                    }else{
                        cartBadge.style.display = 'none';
                    }
                }
            })
            .catch(e => console.error('Error updating cart badge:', e));
    };
    
    // Legacy function names for compatibility
    window.updateCompareCount = function(){ window.updateAllBadges(); };
    window.updateWishlistBadge = function(count){ 
        var badge = document.getElementById('sticky-wishlist-count');
        if(badge){
            badge.textContent = formatBadgeCount(count || 0);
            if(count > 0){
                badge.style.display = 'flex';
            }else{
                badge.style.display = 'none';
            }
        }
    };
    window.updateCartCount = function(){ window.updateAllBadges(); };
    </script>
    
    <!-- Auto-detect active sticky footer link - WhatsApp Style -->
    <script>
    (function(){
        try{
            var currentPage = window.location.pathname.split('/').pop().split('.')[0] || 'home';
            var pageMap = {
                'demo1': 'home',
                'index': 'home',
                '': 'home',
                'accueil': 'home',
                'home': 'home',
                'shop-banner-sidebar': 'live',
                'live': 'live',
                'camera': 'live',
                'video': 'live',
                'login': 'account',
                'account': 'account',
                'customer_profile': 'account',
                'profile': 'account',
                'profil_fournisseur': 'account',
                'profil': 'account',
                'dashboard': 'account',
                'mon-compte': 'account',
                'compte': 'account',
                'compare': 'compare',
                'comparer': 'compare',
                'comparaison': 'compare',
                'wishlist': 'wishlist',
                'favorites': 'wishlist',
                'favoris': 'wishlist',
                'wish-list': 'wishlist',
                'panier': 'cart',
                'cart': 'cart',
                'checkout': 'cart',
                'commande': 'cart'
            };
            var mappedPage = pageMap[currentPage] || currentPage;
            
            // Fonction pour mettre à jour l'état actif
            function setActivePage(page) {
                document.querySelectorAll('.sticky-footer .sticky-link').forEach(function(link){
                    link.classList.remove('active');
                    if(link.getAttribute('data-page') === page){
                        link.classList.add('active');
                    }
                });
                // After toggling active classes, move the animated indicator to the active link
                try{ moveIndicatorToActive(); }catch(e){}
            }

            // Create and control a single animated indicator for smooth movement
            var _stickyFooter = document.querySelector('.sticky-footer');
            var _stickyIndicator = null;
            function ensureIndicator(){
                if(!_stickyFooter) return null;
                _stickyIndicator = _stickyFooter.querySelector('.sticky-indicator');
                return _stickyIndicator;
            }

            function moveIndicatorToActive(){
                var indicator = ensureIndicator();
                if(!indicator) return;
                var active = _stickyFooter.querySelector('.sticky-link.active');
                if(!active){ indicator.style.opacity = '0'; return; }
                var f = _stickyFooter.getBoundingClientRect();
                var a = active.getBoundingClientRect();
                var targetWidth = Math.max(28, Math.min(72, Math.round(a.width * 0.46)));
                var center = (a.left + a.right) / 2 - f.left;
                var left = Math.round(center - targetWidth / 2);
                // Apply styles with hardware-accelerated properties using transform
                indicator.style.width = targetWidth + 'px';
                // Use translate3d for smooth GPU-accelerated motion
                indicator.style.transform = 'translate3d(' + left + 'px,0,0)';
                indicator.style.opacity = '1';
            }
            
            // Appliquer l'état actif au chargement
            setActivePage(mappedPage);
            
            // Écouter les clics pour mettre à jour visuellement (effet immédiat)
            document.querySelectorAll('.sticky-footer .sticky-link').forEach(function(link){
                link.addEventListener('click', function(e){
                    var targetPage = this.getAttribute('data-page');
                    if(targetPage){
                        // Retirer toutes les classes active
                        document.querySelectorAll('.sticky-footer .sticky-link').forEach(function(l){
                            l.classList.remove('active');
                        });
                        // Ajouter active au lien cliqué
                        this.classList.add('active');
                        try{ moveIndicatorToActive(); }catch(e){}
                    }
                });
            });

            // If page contains sections annotated with data-sticky-section, observe them
            var sections = document.querySelectorAll('[data-sticky-section]');
            if(sections && sections.length){
                /* trigger earlier and react faster for a snappier feel */
                var obsOptions = { root: null, rootMargin: '0px 0px -40% 0px', threshold: [0.2, 0.45] };
                var observer = new IntersectionObserver(function(entries){
                    entries.forEach(function(entry){
                        if(entry.isIntersecting){
                            var pageKey = entry.target.getAttribute('data-sticky-section');
                            if(pageKey){
                                setActivePage(pageKey);
                            }
                        }
                    });
                }, obsOptions);
                sections.forEach(function(sec){ observer.observe(sec); });
            }

            // Ensure active link stays in sync when history changes (back/forward)
            window.addEventListener('popstate', function(){
                var curr = window.location.pathname.split('/').pop().split('.')[0] || 'home';
                setActivePage(pageMap[curr] || curr);
                try{ moveIndicatorToActive(); }catch(e){}
            });

            // Reposition indicator on resize/rotation
            window.addEventListener('resize', function(){ try{ moveIndicatorToActive(); }catch(e){} });

            // Initial indicator position (delayed a tick so layout is stable)
            setTimeout(function(){ try{ moveIndicatorToActive(); }catch(e){} }, 60);
            
        }catch(e){console.error('Sticky footer active detection error:', e);}
    })();
    </script>
    <script>
    // Enhanced capture-phase shim:
    // - Prevent anchor href="#" from jumping to top
    // - Run the element's own click handlers (so page scripts still run)
    // - Stop the original event from bubbling to the theme's delegated handlers
    (function(){
        var selectors = [
            '#addToCartForm .btn-cart',
            '.product-variations a',
            '.product-variation-clean',
            '.quantity-plus',
            '.quantity-minus'
        ];

        function findMatch(el){
            if(!el) return null;
            for(var i=0;i<selectors.length;i++){
                try{
                    if(el.closest){
                        var m = el.closest(selectors[i]);
                        if(m) return m;
                    }
                }catch(e){/* ignore invalid selector */}
            }
            return null;
        }

        document.addEventListener('click', function(ev){
            try{
                // Skip events we ourselves created
                if(ev._fromShim) return;

                var tgt = ev.target;
                var el = findMatch(tgt);
                if(el){
                    // Prevent anchor default (href="#") which jumps to top
                    if(ev.preventDefault) ev.preventDefault();

                    // Run element-level handlers by dispatching a non-bubbling synthetic click
                    // so target listeners (both addEventListener and jQuery) still run,
                    // but the synthetic event won't bubble up to the theme's delegated handlers.

                    try{
                        // Create a bubbling synthetic click so delegated handlers on
                        // ancestors (your page's delegated handlers) will still run.
                        var evt = new MouseEvent('click', { bubbles: true, cancelable: true, view: window });
                        // mark synthetic event so the shim ignores it
                        evt._fromShim = true;

                        // Add a one-time body-level listener that will stop propagation
                        // when the synthetic event reaches <body>. This allows element
                        // handlers and delegated handlers on closer ancestors to run,
                        // but prevents theme-level delegated handlers attached on
                        // body/document from receiving the event.
                        var body = document.body || document.documentElement;
                        var stopper = function(bEv){
                            try{
                                if(bEv._fromShim){
                                    // prevent theme handlers on body from running
                                    bEv.stopPropagation();
                                    // remove stopper after first use
                                    body.removeEventListener('click', stopper, false);
                                }
                            }catch(ee){}
                        };
                        body.addEventListener('click', stopper, false);

                        // Dispatch the bubbling synthetic click from the matched element
                        el.dispatchEvent(evt);
                    }catch(e){
                        // Fallback: if MouseEvent construction fails, try jQuery trigger
                        // which will also run delegated handlers. Use trigger but ensure
                        // it runs only for this element (not bubble to theme handlers).
                        try{
                            if(window.jQuery){
                                // trigger a real bubbling click and then immediately stop
                                // propagation at body using the same stopper technique.
                                var body2 = document.body || document.documentElement;
                                var stopper2 = function(bEv){
                                    try{ if(bEv._fromShim){ bEv.stopPropagation(); body2.removeEventListener('click', stopper2, false); } }catch(ee){}
                                };
                                body2.addEventListener('click', stopper2, false);
                                // mark and trigger
                                var jqEv = jQuery.Event('click'); jqEv._fromShim = true;
                                jQuery(el).trigger(jqEv);
                            }
                        }catch(ee){}
                    }

                    // Stop the original event from reaching bubble-phase delegated handlers
                    if(ev.stopPropagation) ev.stopPropagation();
                }
            }catch(e){/* ignore */}
        }, true); // capture
    })();
    </script>
    <script src="./assets/js/js.js"></script>

    <!-- Quickfix: run product variation selection in capture phase so theme bundle can't block it -->
    <script>
    (function(){
        function handleVariationClick(ev){
            try{
                // ignore events coming from our own synthetic triggers
                if(ev._fromShim) return;

                var a = ev.target.closest && ev.target.closest('.product-variations a');
                if(!a) return;

                // run only for our product UI
                ev.preventDefault();

                // color
                if(a.classList.contains('color')){
                    // remove active on siblings
                    var parent = a.parentElement || a.closest('.product-variations');
                    parent && parent.querySelectorAll('.color').forEach(function(x){ x.classList.remove('active'); });
                    a.classList.add('active');
                    if(document.getElementById('selectedColor')) document.getElementById('selectedColor').value = a.dataset.colorId || '';
                    // call page updater if present
                    if(typeof updateCartButton === 'function') try{ updateCartButton(); }catch(e){}
                }

                // size
                if(a.classList.contains('size')){
                    var parent2 = a.parentElement || a.closest('.product-variations');
                    parent2 && parent2.querySelectorAll('.size').forEach(function(x){ x.classList.remove('active'); });
                    a.classList.add('active');
                    if(document.getElementById('selectedSize')) document.getElementById('selectedSize').value = a.dataset.sizeId || '';
                    if(typeof updateCartButton === 'function') try{ updateCartButton(); }catch(e){}
                }

                // Clean
                if(a.classList.contains('product-variation-clean')){
                    if(document.getElementById('selectedColor')) document.getElementById('selectedColor').value = '';
                    if(document.getElementById('selectedSize')) document.getElementById('selectedSize').value = '';
                    document.querySelectorAll('.color, .size').forEach(function(x){ x.classList.remove('active'); });
                    if(typeof updateCartButton === 'function') try{ updateCartButton(); }catch(e){}
                }

                // stop original event so theme handlers don't block
                ev.stopPropagation();
            }catch(e){/* ignore */}
        }

        // Use capture so this runs before bubble-phase delegated handlers in the theme bundle
        document.addEventListener('click', handleVariationClick, true);
    })();
    </script>

    <!-- Plugin JS File -->
    <script src="./assets/vendor/jquery/jquery.min.js"></script>
    <script src="./assets/vendor/jquery.plugin/jquery.plugin.min.js"></script>
    <script src="./assets/vendor/imagesloaded/imagesloaded.pkgd.min.js"></script>
    <script src="./assets/vendor/zoom/jquery.zoom.js"></script>
    <script src="./assets/vendor/jquery.countdown/jquery.countdown.min.js"></script>
    <script src="./assets/vendor/magnific-popup/jquery.magnific-popup.min.js"></script>
    <script src="./assets/vendor/skrollr/skrollr.min.js"></script>

    <!-- Swiper JS -->
    <script src="./assets/vendor/swiper/swiper-bundle.min.js"></script>

    <!-- Main JS -->
    <script src="./assets/js/wmain.min.js"></script>

    <!-- Toast container + showToast implementation requested by user -->
    <script>
    (function(){
        // create container if missing
        if(!document.getElementById('toast-container')){
            var cont = document.createElement('div');
            cont.id = 'toast-container';
            cont.setAttribute('aria-live','polite');
            cont.style.position = 'fixed';
            cont.style.right = '18px';
            cont.style.bottom = '18px';
            cont.style.zIndex = 99999;
            cont.style.display = 'flex';
            cont.style.flexDirection = 'column';
            cont.style.gap = '8px';
            document.body.appendChild(cont);
        }

        // inject CSS for toast classes (only once)
        if(!document.getElementById('toast-styles')){
            var css = "#toast-container .toast{display:flex;align-items:center;gap:10px;padding:10px 14px;border-radius:8px;color:#fff;box-shadow:0 6px 18px rgba(20,40,80,0.08);font-size:13px;max-width:360px;opacity:1;animation:toast-in .12s ease}\n"+
                      "#toast-container .toast i{margin-right:6px;font-size:16px}\n"+
                      "#toast-container .toast-success{background:#2f855a}\n"+
                      "#toast-container .toast-warning{background:#d69e2e;color:#fff}\n"+
                      "#toast-container .toast-error{background:#c53030}\n"+
                      "#toast-container .toast-info{background:#2b6cb0}\n"+
                      "@keyframes toast-in{from{transform:translateY(8px);opacity:0}to{transform:translateY(0);opacity:1}}";
            var style = document.createElement('style'); style.id = 'toast-styles'; style.appendChild(document.createTextNode(css)); document.head.appendChild(style);
        }

        // define showToast as the user requested (doesn't override if already present)
        if(typeof window.showToast !== 'function'){
            window.showToast = function(type, message){
                try{
                    var container = document.getElementById('toast-container');
                    if(!container) return;
                    var toast = document.createElement('div');
                    toast.classList.add('toast');
                    toast.classList.add('toast-' + (type || 'info'));
                    var icon = type === 'success' ? '<i class="fas fa-check-circle"></i>' :
                               type === 'warning' ? '<i class="fas fa-exclamation-triangle"></i>' :
                               '<i class="fas fa-times-circle"></i>';
                    toast.innerHTML = icon + ' ' + (message || '');
                    container.appendChild(toast);
                    setTimeout(function(){ try{ toast.remove(); }catch(e){} }, 4400);
                    return toast;
                }catch(e){ console.error('showToast error', e); }
            };
        }
    })();
    </script>
</body>

    <!-- Live Video System Scripts: Ensure video UI and WebRTC logic are loaded -->
    <script src="live/professional_video_ui.js"></script>
    <script src="live/webrtc_system.js"></script>
    <script src="live/client_command_handler.js"></script>
</html>