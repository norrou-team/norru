<?php require('partials/headers_.php'); ?>

   






        <main class="main">
            <!-- Start of Breadcrumb -->
            <nav class="breadcrumb-nav">
                <div class="container">
                    <ul class="breadcrumb bb-no">
                        <li><a href="demo1.html">Home</a></li>
                        <li><a href="shop-banner-sidebar.html">Shop</a></li>
                        <li>Ajax</li>
                    </ul>
                </div>
            </nav>
            <!-- End of Breadcrumb -->

            <!-- Start of Page Content -->
            <div class="page-content">
                <div class="container">
                    <!-- Start of Shop Banner -->
                    <div class="shop-default-banner banner d-flex align-items-center mb-5 br-xs"
                        style="background-image: url(assets/images/shop/banner1.jpg); background-color: #FFC74E;">
                        <div class="banner-content">
                            <h4 class="banner-subtitle font-weight-bold">Accessories Collection</h4>
                            <h3 class="banner-title text-white text-uppercase font-weight-bolder ls-normal">Smart Wrist
                                Watches</h3>
                            <a href="shop-banner-sidebar.html" class="btn btn-dark btn-rounded btn-icon-right">Discover
                                Now<i class="w-icon-long-arrow-right"></i></a>
                        </div>
                    </div>
                    <!-- End of Shop Banner -->















                    <div class="shop-content pb-10">
                        <!-- Start of Shop Main Content -->
                        <div class="main-content">
                            <nav class="toolbox sticky-toolbox sticky-content fix-top">
                                <div class="toolbox-left">
                                    <a href="#" class="btn btn-primary btn-outline btn-rounded left-sidebar-toggle 
                                        btn-icon-left"><i class="w-icon-category"></i><span>Filters</span></a>
                                    <div class="toolbox-item toolbox-sort select-box text-dark">
                                        <label>Sort By :</label>
                                        <select name="orderby" class="form-control">
                                            <option value="default" selected="selected">Default sorting</option>
                                            <option value="popularity">Sort by popularity</option>
                                            <option value="rating">Sort by average rating</option>
                                            <option value="date">Sort by latest</option>
                                            <option value="price-low">Sort by pric: low to high</option>
                                            <option value="price-high">Sort by price: high to low</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="toolbox-right">
                                    <div class="toolbox-item toolbox-show select-box">
                                        <select name="count" class="form-control">
                                            <option value="9">Show 9</option>
                                            <option value="12" selected="selected">Show 12</option>
                                            <option value="24">Show 24</option>
                                            <option value="36">Show 36</option>
                                        </select>
                                    </div>
                                    <div class="toolbox-item toolbox-layout">
                                        <a href="shop-infinite-scroll.html" class="icon-mode-grid btn-layout active">
                                            <i class="w-icon-grid"></i>
                                        </a>
                                        <a href="shop-list.html" class="icon-mode-list btn-layout">
                                            <i class="w-icon-list"></i>
                                        </a>
                                    </div>
                                </div>
                            </nav>


<div class="shop-content pb-10">
    <div class="main-content">
        <!-- Barre d'outils avec tri et affichage -->
        <nav class="toolbox sticky-toolbox sticky-content fix-top">
            <div class="toolbox-left">
                <a href="#" class="btn btn-primary btn-outline btn-rounded left-sidebar-toggle btn-icon-left">
                    <i class="w-icon-category"></i><span>Filtres</span>
                </a>
                <div class="toolbox-item toolbox-sort select-box text-dark">
                    <label>Trier par :</label>
                    <select name="orderby" id="orderby" class="form-control">
                        <option value="default" selected>Tri par défaut</option>
                        <option value="popularity">Popularité</option>
                        <option value="rating">Évaluation</option>
                        <option value="date">Date</option>
                        <option value="price-low">Prix croissant</option>
                        <option value="price-high">Prix décroissant</option>
                    </select>
                </div>
            </div>
            <div class="toolbox-right">
                <div class="toolbox-item toolbox-show select-box">
                    <select name="count" id="count" class="form-control">
                        <option value="9">Afficher 9</option>
                        <option value="12" selected>Afficher 12</option>
                        <option value="24">Afficher 24</option>
                        <option value="36">Afficher 36</option>
                    </select>
                </div>
                <div class="toolbox-item toolbox-layout">
                    <a href="shop-infinite-scroll.html" class="icon-mode-grid btn-layout active"><i class="w-icon-grid"></i></a>
                    <a href="shop-list.html" class="icon-mode-list btn-layout"><i class="w-icon-list"></i></a>
                </div>
            </div>
        </nav>

        <div id="product-container" class="product-wrapper row cols-md-4 cols-sm-3 cols-2 scroll-load">
            <!-- Produits chargés via AJAX ici -->
        </div>

        <div id="loading" class="text-center mt-4" style="display:none;">
            <i class="fas fa-spinner fa-spin fa-2x"></i>
        </div>
    </div>

    <!-- Sidebar des filtres -->
    <?php include 'sidebar-shop.php'; ?>
</div>







                            
                            <div class="product-wrapper row cols-md-4 cols-sm-3 cols-2 scroll-load">
                                <div class="product-wrap">
                                    <div class="product text-center">
                                        <figure class="product-media">
                                            <a href="product-default.html">
                                                <img src="assets/images/shop/1.jpg" alt="Product" width="300"
                                                    height="338" />
                                            </a>
                                            <div class="product-action-horizontal">
                                                <a href="#" class="btn-product-icon btn-cart w-icon-cart"
                                                    title="Add to cart"></a>
                                                <a href="#" class="btn-product-icon btn-wishlist w-icon-heart"
                                                    title="Wishlist"></a>
                                                <a href="#" class="btn-product-icon btn-compare w-icon-compare"
                                                    title="Compare"></a>
                                                <a href="#" class="btn-product-icon btn-quickview w-icon-search"
                                                    title="Quick View"></a>
                                            </div>
                                             <div class="product-label-group">
                                            <label class="product-label label-discount">-15%</label>
                                        </div>
                                        </figure>
                                        <div class="product-details">
                                            <div class="product-cat">
                                                <a href="#">Electronics</a>
                                            </div>
                                            <h3 class="product-name">
                                                <a href="product-default.html">3D Television</a>
                                            </h3>
                                            <div class="ratings-container">
                                                <div class="ratings-full">
                                                    <span class="ratings" style="width: 100%;"></span>
                                                    <span class="tooltiptext tooltip-top"></span>
                                                </div>
                                                <a href="product-default.html" class="rating-reviews">(3 reviews)</a>
                                            </div>
                                            <div class="product-pa-wrapper">
                                                <div class="product-price">
                                                    $220.00 - $230.00
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="product-wrap">
                                    <div class="product text-center">
                                        <figure class="product-media">
                                            <a href="product-default.html">
                                                <img src="assets/images/shop/2-1.jpg" alt="Product" width="300"
                                                    height="338" />
                                                <img src="assets/images/shop/2-2.jpg" alt="Product" width="300"
                                                    height="338" />
                                            </a>
                                            <div class="product-countdown-container">
                                                <div class="product-countdown countdown-compact" data-until="2021, 9, 9"
                                                    data-format="DHMS" data-compact="false"
                                                    data-labels-short="Days, Hours, Mins, Secs">
                                                    00:00:00:00</div>
                                            </div>
                                            <div class="product-action-horizontal">
                                                <a href="#" class="btn-product-icon btn-cart w-icon-cart"
                                                    title="Add to cart"></a>
                                                <a href="#" class="btn-product-icon btn-wishlist w-icon-heart"
                                                    title="Wishlist"></a>
                                                <a href="#" class="btn-product-icon btn-compare w-icon-compare"
                                                    title="Compare"></a>
                                                <a href="#" class="btn-product-icon btn-quickview w-icon-search"
                                                    title="Quick View"></a>
                                            </div>
                                            <div class="product-label-group">
                                            <label class="product-label label-discount">7% Off</label>
                                        </div>
                                        </figure>
                                        <div class="product-details">
                                            <div class="product-cat">
                                                <a href="#">Electronics</a>
                                            </div>
                                            <h3 class="product-name">
                                                <a href="product-default.html">Alarm Clock With Lamp</a>
                                            </h3>
                                            <div class="ratings-container">
                                                <div class="ratings-full">
                                                    <span class="ratings" style="width: 100%;"></span>
                                                    <span class="tooltiptext tooltip-top"></span>
                                                </div>
                                                <a href="product-default.html" class="rating-reviews">(10 reviews)</a>
                                            </div>
                                            <div class="product-pa-wrapper">
                                                <div class="product-price">
                                                    <ins class="new-price">$30.00</ins><del
                                                        class="old-price">$60.00</del>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>













                            </div>
                        </div>
                        <!-- End of Shop Main Content -->







                        <!-- Start of Sidebar, Shop Sidebar -->
                        <aside class="sidebar shop-sidebar left-sidebar sticky-sidebar-wrapper">
                            <!-- Start of Sidebar Overlay -->
                            <div class="sidebar-overlay"></div>
                            <a class="sidebar-close" href="#"><i class="close-icon"></i></a>
                            <!-- Start of Sidebar Content -->
                            <div class="sidebar-content scrollable">
                                <div class="filter-actions">
                                    <label>Filter :</label>
                                    <a href="#" class="btn btn-dark btn-link filter-clean">Clean All</a>
                                </div>
                                <!-- Start of Collapsible widget -->
                                <div class="widget widget-collapsible">
                                    <h3 class="widget-title"><span>All Categories</span></h3>
                                    <ul class="widget-body filter-items search-ul">
                                        <li><a href="#">Accessories</a></li>
                                        <li><a href="#">Babies</a></li>
                                        <li><a href="#">Beauty</a></li>
                                        <li><a href="#">Decoration</a></li>
                                        <li><a href="#">Electronics</a></li>
                                        <li><a href="#">Fashion</a></li>
                                        <li><a href="#">Food</a></li>
                                        <li><a href="#">Furniture</a></li>
                                        <li><a href="#">Kitchen</a></li>
                                        <li><a href="#">Medical</a></li>
                                        <li><a href="#">Sports</a></li>
                                        <li><a href="#">Watches</a></li>
                                    </ul>
                                </div>
                                <!-- End of Collapsible Widget -->

                                <!-- Start of Collapsible Widget -->
                                <div class="widget widget-collapsible">
                                    <h3 class="widget-title"><span>Price</span></h3>
                                    <div class="widget-body">
                                        <ul class="filter-items search-ul">
                                            <li><a href="#">$0.00 - $100.00</a></li>
                                            <li><a href="#">$100.00 - $200.00</a></li>
                                            <li><a href="#">$200.00 - $300.00</a></li>
                                            <li><a href="#">$300.00 - $500.00</a></li>
                                            <li><a href="#">$500.00+</a></li>
                                        </ul>
                                        <form class="price-range">
                                            <input type="number" name="min_price" class="min_price text-center"
                                                placeholder="$min"><span class="delimiter">-</span><input type="number"
                                                name="max_price" class="max_price text-center" placeholder="$max"><a
                                                href="#" class="btn btn-primary btn-rounded">Go</a>
                                        </form>
                                    </div>
                                </div>
                                <!-- End of Collapsible Widget -->

                                <!-- Start of Collapsible Widget -->
                                <div class="widget widget-collapsible">
                                    <h3 class="widget-title"><span>Size</span></h3>
                                    <ul class="widget-body filter-items item-check mt-1">
                                        <li><a href="#">Extra Large</a></li>
                                        <li><a href="#">Large</a></li>
                                        <li><a href="#">Medium</a></li>
                                        <li><a href="#">Small</a></li>
                                    </ul>
                                </div>
                                <!-- End of Collapsible Widget -->

                                <!-- Start of Collapsible Widget -->
                                <div class="widget widget-collapsible">
                                    <h3 class="widget-title"><span>Brand</span></h3>
                                    <ul class="widget-body filter-items item-check mt-1">
                                        <li><a href="#">Elegant Auto Group</a></li>
                                        <li><a href="#">Green Grass</a></li>
                                        <li><a href="#">Node Js</a></li>
                                        <li><a href="#">NS8</a></li>
                                        <li><a href="#">Red</a></li>
                                        <li><a href="#">Skysuite Tech</a></li>
                                        <li><a href="#">Sterling</a></li>
                                    </ul>
                                </div>
                                <!-- End of Collapsible Widget -->

                                <!-- Start of Collapsible Widget -->
                                <div class="widget widget-collapsible">
                                    <h3 class="widget-title"><span>Color</span></h3>
                                    <ul class="widget-body filter-items item-check">
                                        <li><a href="#">Black</a></li>
                                        <li><a href="#">Blue</a></li>
                                        <li><a href="#">Brown</a></li>
                                        <li><a href="#">Green</a></li>
                                        <li><a href="#">Grey</a></li>
                                        <li><a href="#">Orange</a></li>
                                        <li><a href="#">Yellow</a></li>
                                    </ul>
                                </div>
                                <!-- End of Collapsible Widget -->
                            </div>
                            <!-- End of Sidebar Content -->
                        </aside>








                        
                        <!-- End of Shop Sidebar -->
                    </div>
                    <!-- End of Shop Content -->
                </div>
            </div>
            <!-- End of Page Content -->
        </main>
        <!-- End of Main -->
         
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
   // shop.js (requires jQuery)
$(function(){
    // état des filtres
    let filters = {
        top_ids: [],    // tableau d'IDs top selected
        mid_ids: [],    // tableau d'IDs mid selected
        end_ids: [],    // tableau d'IDs end selected
        min_price: null,
        max_price: null,
        sizes: [],      // tableau
        brands: [],     // tableau
        colors: [],     // tableau
        orderby: 'default',
        count: 12,
        page: 1
    };
    let loading = false;
    let noMore = false;

    // toggle mid/ends display
    $('.cat-toggle').on('click', function(e){
        e.preventDefault();
        $(this).siblings('.mid-list').slideToggle(160);
    });
    $('.mid-link').on('click', function(e){
        e.preventDefault();
        $(this).siblings('.end-list').slideToggle(160);
    });

    // helper to toggle value in array
    function toggleArr(arr, val){
        const idx = arr.indexOf(val);
        if(idx === -1) arr.push(val);
        else arr.splice(idx,1);
    }

    // Top / Mid / End selection (support multi-select)
    $(document).on('click', '.top-link', function(e){
        e.preventDefault();
        const id = $(this).data('tcat').toString();
        $(this).toggleClass('active');
        toggleArr(filters.top_ids, id);
        // optional: clear mid/end when top deselected? keep as-is
        loadProducts(true);
    });

    $(document).on('click', '.mid-link', function(e){
        e.preventDefault();
        const id = $(this).data('mcat').toString();
        $(this).toggleClass('active');
        toggleArr(filters.mid_ids, id);
        loadProducts(true);
    });

    $(document).on('click', '.end-link', function(e){
        e.preventDefault();
        const id = $(this).data('ecat').toString();
        $(this).toggleClass('active');
        toggleArr(filters.end_ids, id);
        loadProducts(true);
    });

    // Quick price buttons
    $(document).on('click', '.price-quick', function(e){
        e.preventDefault();
        filters.min_price = $(this).data('min');
        filters.max_price = $(this).data('max');
        loadProducts(true);
    });

    // Price form
    $(document).on('submit', '#price-filter', function(e){
        e.preventDefault();
        filters.min_price = $('input[name="min_price"]').val() || null;
        filters.max_price = $('input[name="max_price"]').val() || null;
        loadProducts(true);
    });

    // Size, Brand, Color (multi-select)
    $(document).on('click', '.filter-size', function(e){
        e.preventDefault();
        const v = $(this).data('size');
        $(this).toggleClass('active');
        toggleArr(filters.sizes, v);
        loadProducts(true);
    });
    $(document).on('click', '.filter-brand', function(e){
        e.preventDefault();
        const v = $(this).data('brand');
        $(this).toggleClass('active');
        toggleArr(filters.brands, v);
        loadProducts(true);
    });
    $(document).on('click', '.filter-color', function(e){
        e.preventDefault();
        const v = $(this).data('color');
        $(this).toggleClass('active');
        toggleArr(filters.colors, v);
        loadProducts(true);
    });

    // Sort & count
    $(document).on('change', '#orderby', function(){
        filters.orderby = $(this).val();
        loadProducts(true);
    });
    $(document).on('change', '#count', function(){
        filters.count = parseInt($(this).val(), 10) || 12;
        loadProducts(true);
    });

    // Clean all
    $(document).on('click', '.filter-clean', function(e){
        e.preventDefault();
        // reset filters object
        filters = {
            top_ids: [], mid_ids: [], end_ids: [],
            min_price: null, max_price: null,
            sizes: [], brands: [], colors: [],
            orderby: 'default', count: 12, page: 1
        };
        // remove active classes from UI
        $('.filter-items a.active').removeClass('active');
        $('input[name="min_price"], input[name="max_price"]').val('');
        $('#orderby').val('default');
        $('#count').val('12');
        loadProducts(true);
    });

    // Infinite scroll
    $(window).on('scroll', function(){
        if(loading || noMore) return;
        if($(window).scrollTop() + $(window).height() > $(document).height() - 300) {
            loadProducts(false);
        }
    });

    // core AJAX loader
    function loadProducts(reset=false){
        if(loading) return;
        if(reset){
            filters.page = 1;
            noMore = false;
        }
        loading = true;
        $('#loading').show();
        // prepare POST data; send arrays as JSON strings for safety
        const postData = {
            top_ids: JSON.stringify(filters.top_ids),
            mid_ids: JSON.stringify(filters.mid_ids),
            end_ids: JSON.stringify(filters.end_ids),
            min_price: filters.min_price,
            max_price: filters.max_price,
            sizes: JSON.stringify(filters.sizes),
            brands: JSON.stringify(filters.brands),
            colors: JSON.stringify(filters.colors),
            orderby: filters.orderby,
            count: filters.count,
            page: filters.page
        };

        $.ajax({
            url: 'ajax_load_products.php',
            method: 'POST',
            data: postData,
            dataType: 'html',
            success: function(html){
                if(reset){
                    $('#product-container').html(html);
                } else {
                    if($.trim(html) === '') {
                        noMore = true;
                    } else {
                        $('#product-container').append(html);
                    }
                }
                filters.page++;
            },
            error: function(xhr, status, err){
                console.error('ajax error', xhr.responseText || status);
            },
            complete: function(){
                loading = false;
                $('#loading').hide();
            }
        });
    }

    // initial load
    loadProducts(true);
});

</script>
 <?php  require('partials/footer.php');?>




































    <!-- Plugin JS File -->
    <script src="assets/vendor/jquery/jquery.min.js"></script>
    <script src="assets/vendor/sticky/sticky.js"></script>
    <script src="assets/vendor//jquery.plugin/jquery.plugin.min.js"></script>
    <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
    <script src="assets/vendor/nouislider/nouislider.min.js"></script>
    <script src="assets/vendor/jquery.countdown/jquery.countdown.min.js"></script>
    <script src="assets/vendor/imagesloaded/imagesloaded.pkgd.min.js"></script>
    <script src="assets/vendor/zoom/jquery.zoom.js"></script>
    <script src="assets/vendor/magnific-popup/jquery.magnific-popup.min.js"></script>

    <!-- Main JS -->
    <script src="assets/js/main.min.js"></script>
</body>

</html>