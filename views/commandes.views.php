<?php require('partials/headers_.php'); ?>
<?php
// Check if the customer is logged in or not
if(!isset($_SESSION['customer'])) {
    header('location: '.BASE_URL.'login.php');
    exit;
} else {
    // If customer is logged in, but admin make him inactive, then force logout this user.
    $statement = $pdo->prepare("SELECT * FROM tbl_customer WHERE cust_id=? AND cust_status=?");
    $statement->execute(array($_SESSION['customer']['cust_id'],0));
    $total = $statement->rowCount();
    if($total) {
        header('location: '.BASE_URL.'login.php');
        exit;
    }
}
?>
    




























    



        <!-- Start of Main -->
        <main class="main">
            <!-- Start of Breadcrumb -->
            <nav class="breadcrumb-nav">
                <div class="container">
                    <ul class="breadcrumb bb-no">
                        <li><a href="demo1.html">Home</a></li>
                        <li><a href="#">Vendor</a></li>
                        <li><a href="#">Dokan</a></li>
                        <li>Store</li>
                    </ul>
                </div>
            </nav>
            <!-- End of Breadcrumb -->

            <!-- Start of Pgae Contetn -->
            <div class="page-content mb-8">
                <div class="container">
                    <div class="row gutter-lg">
                        <aside class="sidebar left-sidebar vendor-sidebar sticky-sidebar-wrapper sidebar-fixed">
                            <!-- Start of Sidebar Overlay -->
                            <div class="sidebar-overlay"></div>
                            <a class="sidebar-close" href="#"><i class="close-icon"></i></a>
                            <a href="#" class="sidebar-toggle"><i class="fas fa-chevron-right"></i></a>
                            <div class="sidebar-content">
                                <div class="sticky-sidebar">
                                    <div class="widget widget-collapsible widget-categories">
                                        <h3 class="widget-title"><span>Menu</span></h3>
                                        <ul class="widget-body filter-items search-ul">
                                            <li><a href="profil_fournisseur.php">Tableau de bord</a></li>
                                             <li><a href="inactif.php">Inactif</a></li>
                                            <li><a href="commandes.php">commandes</a></li>
                                            <li><a href="Notifications.php">Notifications</a></li>
                                            <li><a href="Adresses.php">Adresses</a></li>
                                            <li><a href="Détails_du_compte.php">Détails du compte</a></li>
                                            <li><a href="Deconnexion.php">Déconnexion</a></li>
                                           
                                        </ul>
                                    </div>
                                    
                                    <!-- End of Widget -->
                                    
                                    <div class="widget widget-collapsible widget-products">
                                        <h3 class="widget-title"><span>Meilleure vente</span></h3>
                                        <div class="widget-body">
                                            <div class="product product-widget">
                                                <figure class="product-media">
                                                    <a href="product-default.html">
                                                        <img src="assets/images/shop/1.jpg" alt="Product" width="100"
                                                            height="106" />
                                                    </a>
                                                </figure>
                                                <div class="product-details">
                                                    <h4 class="product-name">
                                                        <a href="product-default.html">3D Television</a>
                                                    </h4>
                                                    <div class="ratings-container">
                                                        <div class="ratings-full">
                                                            <span class="ratings" style="width: 80%;"></span>
                                                            <span class="tooltiptext tooltip-top"></span>
                                                        </div>
                                                    </div>
                                                    <div class="product-price">$220.00</div>
                                                </div>
                                            </div>
                                            <div class="product product-widget">
                                                <figure class="product-media">
                                                    <a href="product-default.html">
                                                        <img src="assets/images/shop/2-1.jpg" alt="Product" width="100"
                                                            height="106" />
                                                    </a>
                                                </figure>
                                                <div class="product-details">
                                                    <h4 class="product-name">
                                                        <a href="product-default.html">Alarm Clock With Lamp</a>
                                                    </h4>
                                                    <div class="ratings-container">
                                                        <div class="ratings-full">
                                                            <span class="ratings" style="width: 80%;"></span>
                                                            <span class="tooltiptext tooltip-top"></span>
                                                        </div>
                                                    </div>
                                                    <div class="product-price">
                                                        <ins class="new-price">$30.00</ins><del
                                                            class="old-price">$60.00</del>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="product product-widget">
                                                <figure class="product-media">
                                                    <a href="product-default.html">
                                                        <img src="assets/images/shop/3.jpg" alt="Product" width="100"
                                                            height="106" />
                                                    </a>
                                                </figure>
                                                <div class="product-details">
                                                    <h4 class="product-name">
                                                        <a href="product-default.html">Apple Laptop</a>
                                                    </h4>
                                                    <div class="ratings-container">
                                                        <div class="ratings-full">
                                                            <span class="ratings" style="width: 60%;"></span>
                                                            <span class="tooltiptext tooltip-top"></span>
                                                        </div>
                                                    </div>
                                                    <div class="product-price">$1,000.00</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- End of Widget -->
                                    <div class="widget widget-collapsible widget-products">
                                        <h3 class="widget-title"><span>Les mieux notés</span></h3>
                                        <div class="widget-body">
                                            <div class="product product-widget">
                                                <figure class="product-media">
                                                    <a href="product-default.html">
                                                        <img src="assets/images/shop/12.jpg" alt="Product" width="100"
                                                            height="106" />
                                                    </a>
                                                </figure>
                                                <div class="product-details">
                                                    <h4 class="product-name">
                                                        <a href="product-default.html">Classic Simple Backpack</a>
                                                    </h4>
                                                    <div class="ratings-container">
                                                        <div class="ratings-full">
                                                            <span class="ratings" style="width: 100%;"></span>
                                                            <span class="tooltiptext tooltip-top"></span>
                                                        </div>
                                                    </div>
                                                    <div class="product-price">$85.00</div>
                                                </div>
                                            </div>
                                            <div class="product product-widget">
                                                <figure class="product-media">
                                                    <a href="product-default.html">
                                                        <img src="assets/images/shop/13.jpg" alt="Product" width="100"
                                                            height="106" />
                                                    </a>
                                                </figure>
                                                <div class="product-details">
                                                    <h4 class="product-name">
                                                        <a href="product-default.html">Smart Watch</a>
                                                    </h4>
                                                    <div class="ratings-container">
                                                        <div class="ratings-full">
                                                            <span class="ratings" style="width: 100%;"></span>
                                                            <span class="tooltiptext tooltip-top"></span>
                                                        </div>
                                                    </div>
                                                    <div class="product-price">$90.00</div>
                                                </div>
                                            </div>
                                            <div class="product product-widget">
                                                <figure class="product-media">
                                                    <a href="product-default.html">
                                                        <img src="assets/images/shop/20.jpg" alt="Product" width="100"
                                                            height="106" />
                                                    </a>
                                                </figure>
                                                <div class="product-details">
                                                    <h4 class="product-name">
                                                        <a href="product-default.html">Pencil Case</a>
                                                    </h4>
                                                    <div class="ratings-container">
                                                        <div class="ratings-full">
                                                            <span class="ratings" style="width: 100%;"></span>
                                                            <span class="tooltiptext tooltip-top"></span>
                                                        </div>
                                                    </div>
                                                    <div class="product-price">$54.00</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- End of Widget -->
                                </div>
                            </div>
                        </aside>
                        <!-- End of Sidebar -->

                        <div class="main-content">


                        
                            <div class="store store-banner mb-4">
                                <figure class="store-media">
                                    <img src="assets/images/vendor/dokan/1.jpg" alt="Vendor" width="930" height="446"
                                        style="background-color: #414960;" />
                                </figure>
                                <div class="store-content">
                                    <figure class="seller-brand">
                                        <img src="assets/images/vendor/brand/1.jpg" alt="Brand" width="80"
                                            height="80" />
                                    </figure>
                                    <h4 class="store-title">Vendor 1</h4>
                                    <ul class="seller-info-list list-style-none mb-6">
                                        <li class="store-address">
                                            <i class="w-icon-map-marker"></i>
                                            Steven Street, El Carjon
                                            California, United States (US)
                                        </li>
                                        <li class="store-phone">
                                            <a href="tel:1234567890">
                                                <i class="w-icon-phone"></i>
                                                1234567890
                                            </a>
                                        </li>
                                        <li class="store-rating">
                                            <i class="w-icon-star-full"></i>
                                            4.33 rating from 3 reviews
                                        </li>
                                        <li class="store-open">
                                            <i class="w-icon-cart"></i>
                                            Store Open
                                        </li>
                                    </ul>
                                    <div class="social-icons social-no-color border-thin">
                                        <a href="#" class="social-icon social-facebook w-icon-facebook"></a>
                                        <a href="#" class="social-icon social-google w-icon-google"></a>
                                        <a href="#" class="social-icon social-twitter w-icon-twitter"></a>
                                        <a href="#" class="social-icon social-pinterest w-icon-pinterest"></a>
                                        <a href="#" class="social-icon social-youtube w-icon-youtube"></a>
                                        <a href="#" class="social-icon social-instagram w-icon-instagram"></a>
                                    </div>
                                </div>
                            </div>
                            <!-- End of Store Banner -->

                            <h2 class="title vendor-product-title mb-4"><a href="profil_fournisseur.php">Tableau de bord</a></h2>















  <div class="tab-pane mb-4" id="account-orders">
                                <div class="icon-box icon-box-side icon-box-light">
        <span class="icon-box-icon icon-orders">
            <i class="w-icon-orders"></i>
        </span>
        <div class="icon-box-content">
            <h4 class="icon-box-title text-capitalize ls-normal mb-0">Paiements</h4>
        </div>
    </div>

                                <table class="shop-table account-orders-table mb-6">
        <thead>
            <tr>
                <th>Boutique</th>
                <th>Date Paiement</th>
                <th>Transaction ID</th>
                <th>Montant</th>
                <th>Méthode</th>
                <th>Statut Paiement</th>
                <th>Statut Livraison</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php
        if(isset($_SESSION['customer']['cust_id'])){
            $cust_id = $_SESSION['customer']['cust_id'];

            // Récupérer les paiements liés à l'utilisateur
            $stmt = $pdo->prepare("SELECT * FROM tbl_payment_boutique WHERE customer_id = ? ORDER BY payment_date DESC");
            $stmt->execute([$cust_id]);
            $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if($payments){
                foreach($payments as $payment){
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($payment['nom_boutique']); ?></td>
                        <td><?= date('F d, Y H:i', strtotime($payment['payment_date'])); ?></td>
                        <td><?= htmlspecialchars($payment['txnid']); ?></td>
                        <td>$<?= number_format($payment['paid_amount'], 2); ?></td>
                        <td><?= htmlspecialchars($payment['payment_method']); ?></td>
                        <td><?= htmlspecialchars($payment['payment_status']); ?></td>
                        <td><?= htmlspecialchars($payment['shipping_status']); ?></td>
                        <td>
                            <a href="payment_view.php?id=<?= $payment['id']; ?>" 
                               class="btn btn-outline btn-default btn-block btn-sm btn-rounded">Voir</a>
                        </td>
                    </tr>
                    <?php
                }
            } else {
                echo '<tr><td colspan="8" class="text-center">Aucun paiement trouvé.</td></tr>';
            }
        }
        ?>
        </tbody>
    </table>

    <a href="shop-banner-sidebar.html" class="btn btn-dark btn-rounded btn-icon-right">Go Shop
        <i class="w-icon-long-arrow-right"></i>
    </a>
                            </div>



















                                <div class="row">
                                  

                                    <div class="col-lg-4 col-md-6 col-sm-4 col-xs-6 mb-4">
    
                    </div>
                </div>
            </div>
            <!-- End of PageContent -->















                            <div class="product-wrapper row cols-md-3 cols-sm-2 cols-2">
                               














































                            
                            </div>
                        </div>
                        <!-- End of Main Content -->
                    </div>
                </div>
            </div>
            <!-- End of Page Content -->
        </main>
        <!-- End of Main -->





















         <?php  require('partials/footer.php');?>

    <!-- Plugin JS File -->
    <script src="assets/vendor/jquery/jquery.min.js"></script>
    <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
    <script src="assets/vendor/magnific-popup/jquery.magnific-popup.min.js"></script>
    <script src="assets/js/main.min.js"></script>
</body>

</html>