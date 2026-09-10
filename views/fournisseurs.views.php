<?php require('partials/headers_.php'); ?>

        <!-- End of Header -->


        <!-- Start of Main -->
        <main class="main">
            <!-- Start of Page Header
            <div class="page-header" style="height: 181px;">
                <div class="container">
                    <h1 class="page-title">Fournisseurs</h1>
                    
                </div>
            </div> -->
            <!-- End of Page Header -->

            <!-- Start of Breadcrumb -->
            <nav class="breadcrumb-nav mb-10 pb-1">
                <div class="container">
                    <ul class="breadcrumb">
                        <li><a href="index.php">Accuiel</a></li>
                        <li>Fournisseurs</li>
                    </ul>
                </div>
            </nav>
            <!-- End of Breadcrumb -->

            <!-- Start of Page Content -->
            <div class="page-content vendor-page-content">
                <div class="container">
                                        <!-- End of Default Section -->

                    <section class="info-head-section mb-10 mb-lg-7">
                        <h2 class="title title-center mb-5" style="margin-top: 2px;"></h2>
                        <div class="swiper-container swiper-theme show-code-action" data-swiper-options="{
                            'spaceBetween': 20,
                            'slidesPerView': 1,
                            'breakpoints': {
                                '576': {
                                    'slidesPerView': 2
                                },
                                '992': {
                                    'slidesPerView': 3
                                }
                            }
                        }">
                           <div class="swiper-wrapper row cols-lg-3 cols-sm-2 cols-1">
<?php

// =============================
// Identification utilisateur
// =============================
$is_logged_in = isset($_SESSION['customer']['cust_id']);
$cust_id = $is_logged_in ? $_SESSION['customer']['cust_id'] : null;
$session_id = session_id();
$ip_address = $_SERVER['REMOTE_ADDR'];

// =============================
// Étape 1 : Récupérer les boutiques les plus visitées
// =============================
if ($is_logged_in) {
    $stmt = $pdo->prepare("
        SELECT nom_boutique, COUNT(*) as total 
        FROM tbl_user_activity 
        WHERE cust_id = ? 
        GROUP BY nom_boutique 
        ORDER BY total DESC 
        LIMIT 5
    ");
    $stmt->execute([$cust_id]);
} else {
    $stmt = $pdo->prepare("
        SELECT nom_boutique, COUNT(*) as total 
        FROM tbl_user_activity 
        WHERE session_id = ? OR ip_address = ? 
        GROUP BY nom_boutique 
        ORDER BY total DESC 
        LIMIT 5
    ");
    $stmt->execute([$session_id, $ip_address]);
}
$favorite_boutiques = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =============================
// Étape 2 : Récupération des boutiques recommandées
// =============================
if (!empty($favorite_boutiques)) {
    $boutique_names = array_column($favorite_boutiques, 'nom_boutique');
    $placeholders = str_repeat('?,', count($boutique_names) - 1) . '?';

    $stmt = $pdo->prepare("
        SELECT DISTINCT b.id, b.nom_boutique, b.id_proprietaire, b.type_boutique,
                        b.description_boutique, b.date_creation, s.logo
        FROM tbl_boutiques b
        LEFT JOIN tbl_settings s ON s.nom_boutique = b.nom_boutique
        WHERE b.actif = 1
        AND (
            b.nom_boutique IN ($placeholders)
            OR b.nom_boutique IN (
                SELECT DISTINCT p2.nom_boutique 
                FROM tbl_product p1
                JOIN tbl_product p2 ON p1.ecat_id = p2.ecat_id
                WHERE p1.nom_boutique IN ($placeholders)
            )
        )
        LIMIT 10
    ");
    $stmt->execute(array_merge($boutique_names, $boutique_names));
    $boutiques = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Aucun historique : afficher les boutiques actives par défaut
    $stmt = $pdo->query("
        SELECT b.id, b.nom_boutique, b.id_proprietaire, b.type_boutique,
               b.description_boutique, b.date_creation, s.logo
        FROM tbl_boutiques b
        LEFT JOIN tbl_settings s ON s.nom_boutique = b.nom_boutique
        WHERE b.actif = 1
        ORDER BY RAND()
        LIMIT 10
    ");
    $boutiques = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// =============================
// Étape 3 : Affichage des boutiques recommandées
// =============================
foreach ($boutiques as $boutique):

    // LOGO
    $logo = !empty($boutique['logo'])
        ? "assets/uploads/{$boutique['logo']}"
        : "assets/images/vendor/brand/default.png";

    // NOMBRE DE PRODUITS
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM tbl_product WHERE nom_boutique = ? AND p_is_active = 1");
    $stmtCount->execute([$boutique['nom_boutique']]);
    $product_count = $stmtCount->fetchColumn();

    // NOTE MOYENNE
    $stmtRating = $pdo->prepare("
        SELECT AVG((feature_rating + variety_rating + flexibility_rating + delivery_rating + support_rating)/5)
        FROM tbl_boutique_reviews r
        JOIN tbl_boutiques b ON b.id = r.boutique_id
        WHERE b.nom_boutique = ?
    ");
    $stmtRating->execute([$boutique['nom_boutique']]);
    $avg_rating = round($stmtRating->fetchColumn() ?? 0, 1);
    $rating_width = $avg_rating * 20;

    // PRODUITS RÉCENTS
    $stmtProd = $pdo->prepare("
        SELECT p_id, p_name, p_featured_photo 
        FROM tbl_product
        WHERE nom_boutique = ? AND p_is_active = 1
        ORDER BY date_publication DESC
        LIMIT 3
    ");
    $stmtProd->execute([$boutique['nom_boutique']]);
    $products = $stmtProd->fetchAll(PDO::FETCH_ASSOC);
?>
    <!-- ============================= -->
    <!-- BOUTIQUE RECOMMANDÉE -->
    <!-- ============================= -->
    <div class="swiper-slide vendor-widget">
        <div class="vendor-widget-2">
            <div class="vendor-details">
                <figure class="vendor-logo">
                    <a href="boutique.php?id=<?= urlencode($boutique['nom_boutique']) ?>">
                        <img src="<?= htmlspecialchars($logo) ?>" alt="Logo <?= htmlspecialchars($boutique['nom_boutique']) ?>" width="80" height="80">
                    </a>
                </figure>
                <div class="vendor-personal">
                    <h4 class="vendor-name">
                        <a href="boutique.php?boutique=<?= urlencode($boutique['nom_boutique']) ?>">
                            <?= htmlspecialchars($boutique['nom_boutique']) ?>
                        </a>
                    </h4>
                    <span class="vendor-product-count">(<?= $product_count ?> produits)</span>
                    <div class="ratings-container">
                        <div class="ratings-full">
                            <span class="ratings" style="width: <?= $rating_width ?>%;"></span>
                            <span class="tooltiptext tooltip-top"><?= $avg_rating ?>/5</span>
                        </div>
                        <?php if ($avg_rating == 0): ?>
                            <small class="text-muted ms-2">(Aucune note)</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="vendor-products row cols-3 gutter-sm">
                <?php if ($products): ?>
                    <?php foreach ($products as $prod): 
                        $photo = !empty($prod['p_featured_photo'])
                            ? "boutique/admin_fin/assets/uploads/{$prod['p_featured_photo']}"
                            : "assets/images/vendor/element/no-product.png";
                    ?>
                        <div class="vendor-product">
                            <figure class="product-media">
                                <a href="cart.php?id=<?= $prod['p_id'] ?>">
                                    <img src="<?= htmlspecialchars($photo) ?>" alt="<?= htmlspecialchars($prod['p_name']) ?>" width="300" height="338">
                                </a>
                            </figure>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted text-center w-100">Aucun produit disponible</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endforeach; ?>




                            
                            <div class="swiper-pagination"></div>
                        </div>
                    </section>
                    <!-- End of Info Head Section -->











                    <!-- Vendor Banner Section -->

                   
                    <!-- End of Ultimate Section -->
                </div>

                <section class="vendors-section pt-10 pb-2">
                    <div class="container mt-1">
                        <div class="row">


                        
                           <div class="col-lg-4 col-md-6 mb-6">
    <h4 class="title mb-2">Meilleures ventes</h4>
    <div class="vendor-widget-list show-code-action">
        <?php
        // =============================
        // Récupérer les boutiques les plus rentables
        // =============================
        $stmt = $pdo->query("
            SELECT 
                b.nom_boutique,
                b.id,
                s.logo AS boutique_logo,
                SUM(p.p_current_price * p.p_qty) AS total_ventes,
                COUNT(p.p_id) AS total_produits,
                AVG(r.rating) AS moyenne_note
            FROM tbl_boutiques b
            LEFT JOIN tbl_settings s ON s.nom_boutique = b.nom_boutique
            LEFT JOIN tbl_product p ON p.nom_boutique = b.nom_boutique
            LEFT JOIN tbl_rating r ON r.p_id = p.p_id
            WHERE b.actif = 1 AND p.p_is_active = 1
            GROUP BY  b.id, b.nom_boutique
            HAVING total_ventes IS NOT NULL
            ORDER BY total_ventes DESC
            LIMIT 3
        ");
        $best_sellers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($best_sellers) {
            foreach ($best_sellers as $b) {
                // Logo
                $logo = !empty($b['boutique_logo'])
                    ? 'assets/uploads/' . $b['boutique_logo']
                    : 'assets/images/vendor/brand/default.png';

                // Note moyenne
                $note = round($b['moyenne_note'], 1);
                $rating_width = ($note / 5) * 100;

                // Format du total des ventes
                $ventes = number_format($b['total_ventes'], 0, ',', ' ');
                ?>
                <div class="vendor-widget">
                    <div class="vendor-widget-3">
                        <div class="vendor-details d-flex align-items-center gap-3">
                            <figure class="vendor-logo mb-0">
                                <a href="boutique.php?id=<?= urlencode($b['id']) ?>">
                                    <img src="<?= htmlspecialchars($logo) ?>" alt="<?= htmlspecialchars($b['nom_boutique']) ?>"
                                         width="80" height="80" style="border-radius:50%; object-fit:cover;">
                                </a>
                            </figure>
                            <div class="vendor-personal">
                                <h4 class="vendor-name mb-1">
                                    <a href="boutique.php?id=<?= urlencode($b['id']) ?>">
                                        <?= htmlspecialchars($b['nom_boutique']) ?>
                                    </a>
                                </h4>
                                <span class="vendor-product-count text-muted">
                                    (<?= $b['total_produits'] ?> produits)
                                </span>
                                <div class="ratings-container mt-1">
                                    <div class="ratings-full">
                                        <span class="ratings" style="width: <?= $rating_width ?>%;"></span>
                                        <span class="tooltiptext tooltip-top">
                                           <small class="text-muted ms-2"><?= $boutique['avg_rating'] ?><?= $note ?>/5 ★</small>  
                                        </span>
                                    </div>
                                    
                                    
                                   
                                </div>
                                <span class="vendor-sale"><?= $ventes ?> FC gagnés</span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php
            }
        } else {
            echo '<p class="text-muted">Aucune vente enregistrée pour le moment.</p>';
        }
        ?>
    </div>
</div>







<?php

// =============================
// Identification utilisateur
// =============================
$is_logged_in = isset($_SESSION['customer']['cust_id']);
$cust_id = $is_logged_in ? $_SESSION['customer']['cust_id'] : null;
$session_id = session_id();
$ip_address = $_SERVER['REMOTE_ADDR'];

// =============================
// Étape 1 : Déterminer les boutiques liées à l’utilisateur
// =============================
if ($is_logged_in) {
    $stmt = $pdo->prepare("
        SELECT DISTINCT nom_boutique 
        FROM tbl_user_activity 
        WHERE cust_id = ? 
        ORDER BY activity_time DESC 
        LIMIT 10
    ");
    $stmt->execute([$cust_id]);
} else {
    $stmt = $pdo->prepare("
        SELECT DISTINCT nom_boutique 
        FROM tbl_user_activity 
        WHERE session_id = ? OR ip_address = ? 
        ORDER BY activity_time DESC 
        LIMIT 10
    ");
    $stmt->execute([$session_id, $ip_address]);
}
$user_boutiques = $stmt->fetchAll(PDO::FETCH_COLUMN);

// =============================
// Étape 2 : Récupérer les fournisseurs les mieux notés
// =============================
if (!empty($user_boutiques)) {
    $placeholders = str_repeat('?,', count($user_boutiques) - 1) . '?';

    $stmt = $pdo->prepare("
        SELECT b.id, b.nom_boutique, b.description_boutique, s.logo,
               COUNT(p.p_id) AS product_count,
               ROUND(AVG((r.feature_rating + r.variety_rating + r.flexibility_rating + r.delivery_rating + r.support_rating)/5), 1) AS avg_rating
        FROM tbl_boutiques b
        LEFT JOIN tbl_settings s ON s.nom_boutique = b.nom_boutique
        LEFT JOIN tbl_product p ON p.nom_boutique = b.nom_boutique AND p.p_is_active = 1
        LEFT JOIN tbl_boutique_reviews r ON r.boutique_id = b.id
        WHERE b.nom_boutique IN ($placeholders)
        GROUP BY b.id
        ORDER BY avg_rating DESC
        LIMIT 3
    ");
    $stmt->execute($user_boutiques);
    $top_boutiques = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Aucun historique : meilleurs fournisseurs globaux
    $stmt = $pdo->query("
        SELECT b.id, b.nom_boutique, b.description_boutique, s.logo,
               COUNT(p.p_id) AS product_count,
               ROUND(AVG((r.feature_rating + r.variety_rating + r.flexibility_rating + r.delivery_rating + r.support_rating)/5), 1) AS avg_rating
        FROM tbl_boutiques b
        LEFT JOIN tbl_settings s ON s.nom_boutique = b.nom_boutique
        LEFT JOIN tbl_product p ON p.nom_boutique = b.nom_boutique AND p.p_is_active = 1
        LEFT JOIN tbl_boutique_reviews r ON r.boutique_id = b.id
        WHERE b.actif = 1
        GROUP BY b.id
        HAVING avg_rating IS NOT NULL
        ORDER BY avg_rating DESC
        LIMIT 3
    ");
    $top_boutiques = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>


                 <div class="col-lg-4 col-md-6 mb-6">
    <h4 class="title mb-2">Fournisseurs les mieux notés</h4>
    <div class="vendor-widget-list show-code-action">

        <?php if (!empty($top_boutiques)): ?>
            <?php foreach ($top_boutiques as $boutique): 
                $logo = !empty($boutique['logo'])
                    ? "assets/uploads/{$boutique['logo']}"
                    : "assets/images/vendor/brand/default.png";
                $rating_width = ($boutique['avg_rating'] ?? 0) * 20;
            ?>
                <div class="vendor-widget">
                    <div class="vendor-widget-3">
                        <div class="vendor-details">
                            <figure class="vendor-logo">
                                <a href="boutique.php?id=<?= urlencode($boutique['id']) ?>">
                                    <img src="<?= htmlspecialchars($logo) ?>" 
                                         alt="Logo <?= htmlspecialchars($boutique['nom_boutique']) ?>" 
                                         width="80" height="80">
                                </a>
                            </figure>
                            <div class="vendor-personal">
                                <h4 class="vendor-name">
                                    <a href="boutique.php?id=<?= urlencode($boutique['id']) ?>">
                                        <?= htmlspecialchars($boutique['nom_boutique']) ?>
                                    </a>
                                </h4>
                                <span class="vendor-product-count">
                                    (<?= $boutique['product_count'] ?> produits)
                                </span>
                                <div class="ratings-container">
                                    <div class="ratings-full">
                                        <span class="ratings" style="width: <?= $rating_width ?>%;"></span>
                                        <span class="tooltiptext tooltip-top">
                                            <?= $boutique['avg_rating'] ?>/5
                                        </span>
                                    </div>
                                    <?php if ($boutique['avg_rating'] == 0): ?>
                                        <small class="text-muted ms-2">(Aucune note)</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="text-muted">Aucun fournisseur recommandé pour l’instant.</p>
        <?php endif; ?>
    </div>
</div>





<?php
// =============================
// Recommandations de boutiques
// =============================

// Identifier l'utilisateur (connecté ou non)
$is_logged_in = isset($_SESSION['customer']['cust_id']);
$cust_id = $is_logged_in ? $_SESSION['customer']['cust_id'] : null;
$session_id = session_id();
$ip_address = $_SERVER['REMOTE_ADDR'];

// Récupérer les activités récentes de l'utilisateur
$activitiesQuery = $pdo->prepare("
    SELECT DISTINCT nom_boutique
    FROM tbl_user_activity
    WHERE 
        (cust_id = :cust_id OR session_id = :session_id OR ip_address = :ip_address)
        AND nom_boutique IS NOT NULL
    ORDER BY activity_time DESC
    LIMIT 5
");
$activitiesQuery->execute([
    ':cust_id' => $cust_id,
    ':session_id' => $session_id,
    ':ip_address' => $ip_address
]);
$recentBoutiques = $activitiesQuery->fetchAll(PDO::FETCH_COLUMN);

// Si l’utilisateur a visité des boutiques récemment
// Récupération des boutiques recommandées
if ($recentBoutiques) {
    $placeholders = str_repeat('?,', count($recentBoutiques) - 1) . '?';
    $stmt = $pdo->prepare("
        SELECT 
            b.id,
            b.nom_boutique,
            s.logo,
            COUNT(p.p_id) AS total_products,
            COALESCE(AVG(r.rating), 0) AS avg_rating
        FROM tbl_boutiques b
        LEFT JOIN tbl_settings s ON s.nom_boutique = b.nom_boutique
        LEFT JOIN tbl_product p ON b.nom_boutique = p.nom_boutique
        LEFT JOIN tbl_rating r ON r.p_id = p.p_id
        WHERE b.nom_boutique IN ($placeholders)
        GROUP BY b.id, b.nom_boutique, s.logo
        ORDER BY avg_rating DESC, total_products DESC
        LIMIT 6
    ");
    $stmt->execute($recentBoutiques);
    $recommendedBoutiques = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $pdo->query("
        SELECT 
            b.id,
            b.nom_boutique,
            s.logo,
            COUNT(p.p_id) AS total_products,
            COALESCE(AVG(r.rating), 0) AS avg_rating
        FROM tbl_boutiques b
        LEFT JOIN tbl_settings s ON s.nom_boutique = b.nom_boutique
        LEFT JOIN tbl_product p ON b.nom_boutique = p.nom_boutique
        LEFT JOIN tbl_rating r ON r.p_id = p.p_id
        GROUP BY b.id, b.nom_boutique, s.logo
        ORDER BY total_products DESC
        LIMIT 6
    ");
    $recommendedBoutiques = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

?>

<!-- ============================= -->
<!-- SECTION : Boutiques recommandées -->
<!-- ============================= -->
<div class="col-lg-4 col-md-6 mb-6">
    <h4 class="title mb-2">Boutiques recommandées pour vous</h4>
    <div class="vendor-widget-list show-code-action">
        <?php foreach ($recommendedBoutiques as $boutique): ?>
            <div class="vendor-widget">
                <div class="vendor-widget-3">
                    <div class="vendor-details">
                        <figure class="vendor-logo">
                            <a href="boutique.php?id=<?= urlencode($boutique['id']) ?>">
                                <img src="uploads/boutiques/<?= htmlspecialchars($boutique['logo'] ?: 'default.jpg') ?>"
                                     alt="<?= htmlspecialchars($boutique['nom_boutique']) ?>"
                                     width="80" height="80" />
                            </a>
                        </figure>
                        <div class="vendor-personal">
                            <h4 class="vendor-name">
                                <a href="boutique.php?id=<?= urlencode($boutique['id']) ?>">
                                    <?= htmlspecialchars($boutique['nom_boutique']) ?>
                                </a>
                            </h4>
                            <span class="vendor-product-count">
                                (<?= (int)$boutique['total_products'] ?> Produits)
                            </span>
                            <div class="ratings-container">
                                <div class="ratings-full">
                                    <?php
                                    $ratingWidth = $boutique['avg_rating'] * 20;
                                    ?>
                                    <span class="ratings" style="width: <?= $ratingWidth ?>%;"></span>
                                    <span class="tooltiptext tooltip-top"><?= number_format($boutique['avg_rating'], 1) ?>/5</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- End of Vendor Widget 3 -->
            </div>
        <?php endforeach; ?>
    </div>
    <!-- End of Vendor Widget List -->
</div>






                        </div>
                    </div>
                </section>
                <!-- End of Vendorw Section -->












         
                <!-- End of Element Section -->

            </div>
            <!-- End of Page Content -->
        </main>
        <!-- End of Main -->

        <!-- Start of Footer -->
        <?php  require('partials/footer.php');?>

    <!-- End of Mobile Menu -->

    <!-- Plugin JS File -->
    <script src="assets/vendor/jquery/jquery.min.js"></script>
    <script src="assets/vendor/magnific-popup/jquery.magnific-popup.min.js"></script>
    <script src="assets/vendor/codemirror/codemirror.min.js"></script>
    <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
    <script src="assets/js/main.min.js"></script>
</body>

</html>