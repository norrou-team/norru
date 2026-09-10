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
                                            <li><a href="#account-orders" class="link-to-tab">commandes</a></li>
                                            <li><a href="#account-downloads" class="link-to-tab">Notifications</a></li>
                                            <li><a href="#account-addresses" class="link-to-tab">Adresses</a></li>
                                            <li><a href="#account-details" class="link-to-tab">Détails du compte</a></li>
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


                        
                            <?php

$cust_id = $_SESSION['customer']['cust_id'] ?? 0;

// Récupérer toutes les boutiques de l'utilisateur connecté
$stmt = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE id_proprietaire = ? ORDER BY date_creation DESC");
$stmt->execute([$cust_id]);
$boutiques = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($boutiques as $boutique):

    // Slider : première image disponible
    $stmtSlider = $pdo->prepare("SELECT photo FROM tbl_slider WHERE nom_boutique = ? ORDER BY position ASC LIMIT 1");
    $stmtSlider->execute([$boutique['nom_boutique']]);
    $slider = $stmtSlider->fetch(PDO::FETCH_ASSOC);
    $slider_photo = $slider['photo'] ?? 'assets/images/vendor/dokan/default.jpg';

    // Photo propriétaire / marque
    $stmtOwner = $pdo->prepare("SELECT photo_profil, cust_b_name, cust_phone, cust_address, cust_city, cust_country FROM tbl_customer WHERE cust_id = ?");
    $stmtOwner->execute([$cust_id]);
    $owner = $stmtOwner->fetch(PDO::FETCH_ASSOC);
    $owner_photo = $owner['photo_profil'] ?? 'assets/images/vendor/brand/default.jpg';

    // Moyenne des notes et nombre d'avis
    $stmtRating = $pdo->prepare("
        SELECT AVG((feature_rating + variety_rating + flexibility_rating + delivery_rating + support_rating)/5)
        FROM tbl_boutique_reviews
        WHERE boutique_id = ?
    ");
    $stmtRating->execute([$boutique['id']]);
    $avg_rating = round($stmtRating->fetchColumn() ?? 0, 2);

    $stmtReviews = $pdo->prepare("SELECT COUNT(*) FROM tbl_boutique_reviews WHERE boutique_id = ?");
    $stmtReviews->execute([$boutique['id']]);
    $num_reviews = $stmtReviews->fetchColumn() ?? 0;

    // Réseaux sociaux
    $stmtSocial = $pdo->prepare("SELECT social_name, social_url, social_icon FROM tbl_social WHERE boutique_id = ?");
    $stmtSocial->execute([$boutique['id']]);
    $socials = $stmtSocial->fetchAll(PDO::FETCH_ASSOC);
?> 
 <div class="store store-banner mb-4">
   <style>
    .seller-brand.rounded-photo {
    width: 90px;
    height: 90px;
     border-radius: 50%;
    overflow: hidden;
    border: 4px solid #fff; /* bordure élégante blanche */
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
     background-color: #f5f5f5;
    display: flex;
    
}
.seller-brand.rounded-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover; /* ajuste l’image sans déformer */
    border-radius: 50%;
    transition: transform 0.3s ease;
}
.seller-brand.rounded-photo:hover img {
    transform: scale(1.05); /* effet zoom léger au survol */
}

   </style>
                                <figure class="store-media">
                                    <img src="boutique/admin_fin/assets/uploads/<?= htmlspecialchars($boutique['nom_boutique']) ?>/<?= htmlspecialchars($slider_photo) ?>" alt="Profil" width="930" height="446"
                                        style="background-color: #414960;" />
                                </figure>
                                <div class="store-content">
                                    <figure class="seller-brandS seller-brand rounded-photo">
                                        <img src="assets/uploads/profil/<?= htmlspecialchars($owner_photo) ?>" alt="slider" width="180"
                                            height="180" />
                                    </figure>
                                    <h4 class="store-title"><?= $nom_complet; ?> </h4>
                                    <ul class="seller-info-list list-style-none mb-6">
                                         <li class="store-address">
                <i class="w-icon-map-marker"></i>
                <?= htmlspecialchars($owner['cust_address'] . ', ' . $owner['cust_city'] . ', ' . $owner['cust_country']) ?>
            </li>
                                        <li class="store-phone">
                <a href="tel:<?= htmlspecialchars($owner['cust_phone']) ?>">
                    <i class="w-icon-phone"></i>
                    <?= htmlspecialchars($owner['cust_phone']) ?>
                </a>
            </li>
                                         <li class="store-rating">
                <i class="w-icon-star-full"></i>
                <?= $avg_rating ?> note de <?= $num_reviews ?> Avi<?= $num_reviews > 1 ? 's' : '' ?>
            </li>
                                       <!-- <li class="store-open">
                                            <i class="w-icon-cart"></i>
                                            <?= htmlspecialchars($boutique['nom_boutique']) ?> 
                                        </li>-->
                                        <li class="store-open">
                                           <a href=""><i class="w-icon-cart"></i>
                                            (457K de folowers)
                                        </li></a> 
                                    </ul>
                                    <div class="social-icons social-no-color border-thin">
            <?php foreach ($socials as $s): ?>
                <a href="<?= htmlspecialchars($s['social_url']) ?>" target="_blank" class="social-icon <?= htmlspecialchars($s['social_icon']) ?>"></a>
            <?php endforeach; ?>
        </div>
                                </div>
                            </div>
<?php endforeach; ?>

                            <!-- End of Store Banner -->

                            <h2 class="title vendor-product-title mb-4"><a href="profil_fournisseur.php">Tableau de bord</a></h2>























                        <div class="tab-content mb-6">
                            <div class="tab-pane active in" id="account-dashboard">
        <?php
// Affichage initial côté serveur
date_default_timezone_set('Africa/Kinshasa');
$hour_server = date('H');
if ($hour_server >= 5 && $hour_server < 12) {
    $greeting_server = 'Bonjour';
} elseif ($hour_server >= 12 && $hour_server < 18) {
    $greeting_server = 'Bon après-midi';
} elseif ($hour_server >= 18 && $hour_server < 22) {
    $greeting_server = 'Bonsoir';
} else {
    $greeting_server = 'Bonne nuit';
}
?>

<p class="greeting" id="greeting">
  
    <span class="text-dark font-weight-bold"><?= $nom_complet; ?></span>
    (
    <a href="deconnexion.php" class="text-primary">Se déconnecter</a>)
</p>

<script>
    function updateGreeting() {
        const now = new Date();
        const hour = now.getHours();
        let greeting = '';

        if(hour >= 5 && hour < 12) {
            greeting = 'Bonjour';
        } else if(hour >= 12 && hour < 18) {
            greeting = 'Bon après-midi';
        } else if(hour >= 18 && hour < 22) {
            greeting = 'Bonsoir';
        } else {
            greeting = 'Bonne nuit';
        }

        const greetingElem = document.getElementById('greeting');
        const nameAndLogout = greetingElem.innerHTML.replace(/^(Bonjour|Bon après-midi|Bonsoir|Bonne nuit)\s/, '');
        greetingElem.innerHTML = greeting + ' ' + nameAndLogout;
    }

    // Mise à jour immédiate
    updateGreeting();

    // Vérifie toutes les minutes si le message doit changer
    setInterval(updateGreeting, 60000);
</script>


                                <?php
// Récupération de la boutique du propriétaire connecté
$statement = $pdo->prepare('SELECT * FROM tbl_boutiques WHERE id_proprietaire = ? LIMIT 1');
$statement->execute([$_SESSION['customer']['cust_id']]);
$boutique = $statement->fetch(PDO::FETCH_ASSOC);
?>

<?php if ($boutique && $boutique['actif'] == 1): ?>
    <!-- ✅ Boutique active -->
    <p class="mb-4">
        Depuis le tableau de bord de votre compte, vous pouvez consulter vos 
        <a href="#account-orders" class="text-primary link-to-tab">commandes récentes</a>, 
        gérer vos 
        <a href="#account-addresses" class="text-primary link-to-tab">adresses d’expédition et de facturation</a>, 
        et 
        <a href="#account-details" class="text-primary link-to-tab">modifier votre mot de passe et les détails de votre compte</a>.
    </p>

<?php elseif ($boutique && $boutique['actif'] == 0): ?>
    <!-- ⚠️ Boutique inactive -->
    <div class="alert alert-warning p-4 rounded-3 shadow-sm border-start border-4 border-danger">
        <h5 class="fw-bold text-danger mb-2">
            ⚠️ Votre boutique « <?= htmlspecialchars($boutique['nom_boutique']); ?> » est actuellement inactive.
        </h5>
        <p class="mb-2">
            Il semble que certaines étapes de configuration ne soient pas encore terminées.  
            Pour que votre boutique soit **visible et accessible aux clients**, veuillez compléter les étapes suivantes :
        </p>
        <ul class="mb-3">
            <li>✔️ Remplir toutes les informations de votre profil boutique (description, adresse, type, etc.)</li>
            <li>✔️ Ajouter au moins un produit à votre boutique</li>
            <li>💳 <strong>Effectuer le paiement d’activation</strong> pour valider votre compte boutique</li>
        </ul>
        <p class="mb-0">
            👉 Une fois le paiement effectué, votre boutique sera automatiquement activée.  
            <a href="inactif.php" class="btn btn-danger btn-sm rounded-pill px-3 ms-2">
                Finaliser l’activation
            </a>
        </p>
    </div>

<?php else: ?>
    <!-- ❌ Aucun boutique trouvée -->
    <div class="alert alert-info p-3 rounded-3 shadow-sm" >
        <p class="mb-0">
            Vous n’avez pas encore de boutique enregistrée.  
            <a href="creer_boutique.php" class="text-primary fw-bold">Créez votre boutique maintenant</a> pour commencer à vendre.
        </p>
    </div>
<?php endif; ?>

  




                                <div class="row">
                                  

                                   









<main class="main my-5">
<div class="container mt-4 mb-5">
    <h4 class="fw-bold mb-4 text-center">Boutiques inactives</h4>

    <div id="boutiques-container" class="text-center">
        <div class="spinner-border text-danger" role="status">
            <span class="visually-hidden">Chargement...</span>
        </div>
        <p class="text-muted mt-2">Chargement des boutiques...</p>
    </div>
</div>

<script>
// 🔄 Chargement asynchrone du tableau (aucun blocage du slider)
document.addEventListener('DOMContentLoaded', async () => {
    try {
        const res = await fetch('ajax_boutiques_inactives.php');
        const html = await res.text();
        document.getElementById('boutiques-container').innerHTML = html;
    } catch (e) {
        document.getElementById('boutiques-container').innerHTML =
            "<p class='text-danger'>Erreur de chargement des données.</p>";
    }
});
</script>
</main>





















     
            




 















                                    
                                    
                                   
                                    
                                    
                                    
                                </div>
                            </div>
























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

                            <div class="tab-pane" id="account-downloads">
                                <div class="icon-box icon-box-side icon-box-light">
                                    <span class="icon-box-icon icon-downloads mr-2">
                                        <i class="w-icon-download"></i>
                                    </span>
                                    <div class="icon-box-content">
                                        <h4 class="icon-box-title ls-normal">Notifications</h4>
                                    </div>
                                </div>
                                <p>The following addresses will be used on the checkout page
                                    by default.</p><p>The following addresses will be used on the checkout page
                                    by default.</p><p>The following addresses will be used on the checkout page
                                    by default.</p><p>The following addresses will be used on the checkout page
                                    by default.</p><p>The following addresses will be used on the checkout page
                                    by default.</p><p>The following addresses will be used on the checkout page
                                    by default.</p><p>The following addresses will be used on the checkout page
                                    by default.</p><p>The following addresses will be used on the checkout page
                                    by default.</p><p>The following addresses will be used on the checkout page
                                    by default.</p><p>The following addresses will be used on the checkout page
                                    by default.</p><p>The following addresses will be used on the checkout page
                                    by default.</p><p>The following addresses will be used on the checkout page
                                    by default.</p><p>The following addresses will be used on the checkout page
                                    by default.</p><p>The following addresses will be used on the checkout page
                                    by default.</p><p>The following addresses will be used on the checkout page
                                    by default.</p><p>The following addresses will be used on the checkout page
                                    by default.</p><p>The following addresses will be used on the checkout page
                                    by default.</p><p>The following addresses will be used on the checkout page
                                    by default.</p><p>The following addresses will be used on the checkout page
                                    by default.</p><p>The following addresses will be used on the checkout page
                                    by default.</p><p>The following addresses will be used on the checkout page
                                    by default.</p><p>The following addresses will be used on the checkout page
                                    by default.</p>
                                <p class="mb-4">Aucun Notifications.</p>
                                <a href="shop-banner-sidebar.html" class="btn btn-dark btn-rounded btn-icon-right">Aller Boutique<i class="w-icon-long-arrow-right"></i></a>
                            </div>

                            <div class="tab-pane" id="account-addresses">
                                <div class="icon-box icon-box-side icon-box-light">
                                    <span class="icon-box-icon icon-map-marker">
                                        <i class="w-icon-map-marker"></i>
                                    </span>
                                    <div class="icon-box-content">
                                        <h4 class="icon-box-title mb-0 ls-normal">Addresses</h4>
                                    </div>
                                </div>
                                <p>The following addresses will be used on the checkout page
                                    by default.</p>
                                <div class="row">
                                    <div class="col-sm-6 mb-6">
                                        <div class="ecommerce-address billing-address pr-lg-8">
                                            <h4 class="title title-underline ls-25 font-weight-bold">Billing Address</h4>
                                            <address class="mb-4">
                                                <table class="address-table">
                                                    <tbody>
                                                        <tr>
                                                            <th>Name:</th>
                                                            <td>John Doe</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Company:</th>
                                                            <td>Conia</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Address:</th>
                                                            <td>Wall Street</td>
                                                        </tr>
                                                        <tr>
                                                            <th>City:</th>
                                                            <td>California</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Country:</th>
                                                            <td>United States (US)</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Postcode:</th>
                                                            <td>92020</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Phone:</th>
                                                            <td>1112223334</td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </address>
                                            <a href="#"
                                                class="btn btn-link btn-underline btn-icon-right text-primary">Edit
                                                your billing address<i class="w-icon-long-arrow-right"></i></a>
                                        </div>
                                    </div>
                                    <div class="col-sm-6 mb-6">
                                        <div class="ecommerce-address shipping-address pr-lg-8">
                                            <h4 class="title title-underline ls-25 font-weight-bold">Shipping Address</h4>
                                            <address class="mb-4">
                                                <table class="address-table">
                                                    <tbody>
                                                        <tr>
                                                            <th>Name:</th>
                                                            <td>John Doe</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Company:</th>
                                                            <td>Conia</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Address:</th>
                                                            <td>Wall Street</td>
                                                        </tr>
                                                        <tr>
                                                            <th>City:</th>
                                                            <td>California</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Country:</th>
                                                            <td>United States (US)</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Postcode:</th>
                                                            <td>92020</td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </address>
                                            <a href="#"
                                                class="btn btn-link btn-underline btn-icon-right text-primary">Edit your
                                                shipping address<i class="w-icon-long-arrow-right"></i></a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="tab-pane" id="account-details">
                                <div class="icon-box icon-box-side icon-box-light">
                                    <span class="icon-box-icon icon-account mr-2">
                                        <i class="w-icon-user"></i>
                                    </span>
                                    <div class="icon-box-content">
                                        <h4 class="icon-box-title mb-0 ls-normal">Account Details</h4>
                                    </div>
                                </div>
                                <form class="form account-details-form" action="#" method="post">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="firstname">First name *</label>
                                                <input type="text" id="firstname" name="firstname" placeholder="John"
                                                    class="form-control form-control-md">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="lastname">Last name *</label>
                                                <input type="text" id="lastname" name="lastname" placeholder="Doe"
                                                    class="form-control form-control-md">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group mb-3">
                                        <label for="display-name">Display name *</label>
                                        <input type="text" id="display-name" name="display_name" placeholder="John Doe"
                                            class="form-control form-control-md mb-0">
                                        <p>This will be how your name will be displayed in the account section and in reviews</p>
                                    </div>

                                    <div class="form-group mb-6">
                                        <label for="email_1">Email address *</label>
                                        <input type="email" id="email_1" name="email_1"
                                            class="form-control form-control-md">
                                    </div>
                                  
                                    <h4 class="title title-password ls-25 font-weight-bold">Password change</h4>
                                    <div class="form-group">
                                        <label class="text-dark" for="cur-password">Current Password leave blank to leave unchanged</label>
                                        <input type="password" class="form-control form-control-md"
                                            id="cur-password" name="cur_password">
                                    </div>
                                    <div class="form-group">
                                        <label class="text-dark" for="new-password">New Password leave blank to leave unchanged</label>
                                        <input type="password" class="form-control form-control-md"
                                            id="new-password" name="new_password">
                                    </div>
                                    <div class="form-group mb-10">
                                        <label class="text-dark" for="conf-password">Confirm Password</label>
                                        <input type="password" class="form-control form-control-md"
                                            id="conf-password" name="conf_password">
                                    </div>
                                    <button type="submit" class="btn btn-dark btn-rounded btn-sm mb-4">Save Changes</button>
                                </form>
                            </div>
                        </div>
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