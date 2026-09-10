         <!-- Section produits récemment consultés (masquée si aucun produit)   <h2 class="title title-underline mb-4 ls-normal appear-animate"></h2>-->
                <div id="recent-products-section" style="display: block;">
                  
                    <h2 class="title title-brands text-left title-client font-secondary pt-3 pb-1 mt-1 mb-1 appear-animate">
                 </h2>
  <div class="title-link-wrapperS appear-animate mb-4">
                    <h2 class="title title-link pt-1"> Récemment vus</h2>
                  <!--  <a href="shop-boxed-banner.html">categories<i class="w-icon-long-arrow-right"></i></a> -->
                </div>
                    <!-- Skeleton loader pendant le chargement -->
                    <div id="recent-products-loader" class="swiper-container swiper-theme shadow-swiper appear-animate pb-4 mb-8">
                        <div class="swiper-wrapper row cols-xl-8 cols-lg-6 cols-md-4 cols-2">
                            <div class="swiper-slide product-wrap mb-0" v-for="i in 8">
                                <div class="product text-center product-absolute skeleton-loading" style="height: 100%; display: flex; flex-direction: column;">
                                    <div class="skeleton-image" style="width: 100%; height: 200px; background: #f0f0f0;"></div>
                                    <div class="skeleton-text" style="width: 80%; height: 48px; background: #f0f0f0; margin: 10px auto;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Container pour les produits chargés dynamiquement -->
                    <div id="recent-products-container" class="swiper-container swiper-theme shadow-swiper appear-animate pb-4 mb-8" style="display: none;" data-swiper-options="{
                        'spaceBetween': 20,
                        'slidesPerView': 2,
                        'breakpoints': {
                            '576': {
                                'slidesPerView': 3
                            },
                            '768': {
                                'slidesPerView': 5
                            },
                            '992': {
                                'slidesPerView': 6
                            },
                            '1200': {
                                'slidesPerView': 8
                            }
                        }
                     }">
                        <div class="swiper-wrapper row cols-xl-8 cols-lg-6 cols-md-4 cols-2" id="recent-products-wrapper">
                            <!-- Les produits seront insérés ici dynamiquement -->
                        </div>
                        <div class="swiper-pagination"></div>
                    </div>
                </div>

<script>
(function() {
    'use strict';
    
    let isLoading = false;
    let currentProductsHash = '';
    
    // Charger les produits récemment consultés
    function loadRecentProducts(silent = false) {
        if (isLoading) return; // Éviter les requêtes multiples
        isLoading = true;
        
        fetch('ajax_recent_products.php?limit=8', {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            const section = document.getElementById('recent-products-section');
            const loader = document.getElementById('recent-products-loader');
            const container = document.getElementById('recent-products-container');
            const wrapper = document.getElementById('recent-products-wrapper');
            
            // Cacher le loader
            if (loader && !silent) loader.style.display = 'none';
            
            if (data.success && data.products && data.products.length > 0) {
                // Créer un hash des produits pour détecter les changements
                const newHash = data.products.map(p => p.p_id).join('-');
                
                // Mettre à jour seulement si les produits ont changé
                if (newHash !== currentProductsHash) {
                    currentProductsHash = newHash;
                    
                    // Construire le HTML des produits
                    let productsHtml = '';
                    data.products.forEach(product => {
                        const hasDiscount = product.p_old_price && parseFloat(product.p_old_price) > parseFloat(product.p_current_price);
                        const imageUrl = product.p_featured_photo.startsWith('http') 
                            ? product.p_featured_photo 
                            : 'boutique/admin_fin/assets/uploads/' + product.p_featured_photo;
                        
                        productsHtml += `
                            <div class="swiper-slide product-wrap mb-0">
                                <div class="product text-center product-absolute" style="height: 100%; display: flex; flex-direction: column;">
                                    <figure class="product-media" style="height: 200px; width: 100%; position: relative; overflow: hidden; margin: 0;">
                                        <a href="product.php?id=${product.p_id}" style="display: block; height: 100%; width: 100%;">
                                            <img src="${imageUrl}" alt="${product.p_name}"
                                                style="width: 100%; height: 100%; object-fit: cover; background-color: #fff;"
                                                loading="lazy" />
                                        </a>
                                        ${product.p_qty <= 0 ? '<span class="product-label label-out-stock">Rupture de stock</span>' : ''}
                                        ${hasDiscount ? '<span class="product-label label-sale">Promo</span>' : ''}
                                    </figure>
                                    <h4 class="product-name" style="min-height: 48px; display: flex; align-items: center; justify-content: center; padding: 10px 5px; margin: 0;">
                                        <a href="cart.php?id=${product.p_id}" title="${product.p_name}">
                                            ${product.p_name.length > 40 ? product.p_name.substring(0, 40) + '...' : product.p_name}
                                        </a>
                                    </h4>
                                  
                                </div>
                            </div>
                        `;
                    });
                    
                    // Insérer les produits dans le wrapper
                    wrapper.innerHTML = productsHtml;
                    
                    // Afficher le container
                    if (container) container.style.display = 'block';
                    if (section) section.style.display = 'block';
                    
                    // Réinitialiser Swiper
                    const existingSwiper = container.swiper;
                    if (existingSwiper) {
                        existingSwiper.destroy(true, true);
                    }
                    
                    // Initialiser Swiper
                    if (typeof Swiper !== 'undefined') {
                        setTimeout(() => {
                            new Swiper('#recent-products-container', JSON.parse(container.dataset.swiperOptions));
                        }, 100);
                    }
                }
            } else {
                // Aucun produit : masquer toute la section
                if (section) section.style.display = 'none';
            }
            
            isLoading = false;
        })
        .catch(error => {
            console.error('Erreur chargement produits récents:', error);
            const section = document.getElementById('recent-products-section');
            if (section && !silent) section.style.display = 'none';
            isLoading = false;
        });
    }
    
    // Charger au démarrage
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => loadRecentProducts(false));
    } else {
        loadRecentProducts(false);
    }
    
    // Actualisation automatique toutes les 30 secondes (en arrière-plan, silencieux)
    setInterval(() => {
        loadRecentProducts(true);
    }, 30000);
    
    // Écouter l'événement personnalisé de consultation de produit
    document.addEventListener('productViewed', function(e) {
        // Attendre 1 seconde pour que l'événement soit enregistré en base
        setTimeout(() => {
            loadRecentProducts(true);
        }, 1000);
    });
    
    // Écouter les changements localStorage (synchronisation multi-onglets)
    window.addEventListener('storage', function(e) {
        if (e.key === 'lastProductViewed' && e.newValue) {
            try {
                const data = JSON.parse(e.newValue);
                // Actualiser seulement si c'est récent (moins de 5 secondes)
                if (Date.now() - data.timestamp < 5000) {
                    setTimeout(() => {
                        loadRecentProducts(true);
                    }, 1000);
                }
            } catch (err) {
                // Ignorer les erreurs de parsing
            }
        }
    });
    
    // Rendre la fonction accessible globalement
    window.refreshRecentProducts = function() {
        loadRecentProducts(true);
    };
})();
</script>