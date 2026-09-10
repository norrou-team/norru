<?php
require('partials/headers_.php');

$p_id = intval($_GET['id'] ?? 0);
?>
<?php
if(!isset($_REQUEST['id']) AND isset($_GET['boutique'])) {
    header('location: index.php');
    exit;
} else {
    // Check the id is valid or not
    $statement = $pdo->prepare("SELECT * FROM tbl_product WHERE p_id=?");
    $statement->execute(array($_REQUEST['id']));
    $total = $statement->rowCount();
    $result = $statement->fetchAll(PDO::FETCH_ASSOC);
    if( $total == 0 ) {
        header('location: index.php');
        exit;
    }
}

foreach($result as $row) {
    $p_nom_boutique = $row['nom_boutique'];
    $p_name = $row['p_name'];
    $p_old_price = $row['p_old_price'];
    $p_current_price = $row['p_current_price'];
    $p_qty = $row['p_qty'];
    $p_featured_photo = $row['p_featured_photo'];
    $p_description = $row['p_description'];
    $p_short_description = $row['p_short_description'];
    $p_feature = $row['p_feature'];
    $p_condition = $row['p_condition'];
    $p_return_policy = $row['p_return_policy'];
    $p_total_view = $row['p_total_view'];
    $p_is_featured = $row['p_is_featured'];
    $p_is_active = $row['p_is_active'];
    $ecat_id = $row['ecat_id'];
}

// Getting all categories name for breadcrumb
$statement = $pdo->prepare("SELECT
                        t1.ecat_id,
                        t1.ecat_name,
                        t1.mcat_id,

                        t2.mcat_id,
                        t2.mcat_name,
                        t2.tcat_id,

                        t3.tcat_id,
                        t3.tcat_name

                        FROM tbl_end_category t1
                        JOIN tbl_mid_category t2
                        ON t1.mcat_id = t2.mcat_id
                        JOIN tbl_top_category t3
                        ON t2.tcat_id = t3.tcat_id
                        WHERE t1.ecat_id=?");
$statement->execute(array($ecat_id));
$total = $statement->rowCount();
$result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
foreach ($result as $row) {
    $ecat_name = $row['ecat_name'];
    $mcat_id = $row['mcat_id'];
    $mcat_name = $row['mcat_name'];
    $tcat_id = $row['tcat_id'];
    $tcat_name = $row['tcat_name'];
}


$p_total_view = $p_total_view + 1;

$statement = $pdo->prepare("UPDATE tbl_product SET p_total_view=? WHERE p_id=?");
$statement->execute(array($p_total_view,$_REQUEST['id']));


$statement = $pdo->prepare("SELECT * FROM tbl_product WHERE p_id=?");
$statement->execute(array($_REQUEST['id']));
$result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
foreach ($result as $row) {
    $nom_boutique= $row['nom_boutique'];
}

$statement = $pdo->prepare("SELECT * FROM tbl_product_size WHERE p_id=?");
$statement->execute(array($_REQUEST['id']));
$result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
foreach ($result as $row) {
    $size[] = $row['size_id'];
}

$statement = $pdo->prepare("SELECT * FROM tbl_product_color WHERE p_id=?");
$statement->execute(array($_REQUEST['id']));
$result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
foreach ($result as $row) {
    $color[] = $row['color_id'];
}


if(isset($_POST['form_review'])) {
    
    $statement = $pdo->prepare("SELECT * FROM tbl_rating WHERE p_id=? AND cust_id=?");
    $statement->execute(array($_REQUEST['id'],$_SESSION['customer']['cust_id']));
    $total = $statement->rowCount();
    
    if($total) {
        $error_message = LANG_VALUE_68; 
    } else {
        $statement = $pdo->prepare("INSERT INTO tbl_rating (p_id,cust_id,comment,rating) VALUES (?,?,?,?)");
        $statement->execute(array($_REQUEST['id'],$_SESSION['customer']['cust_id'],$_POST['comment'],$_POST['rating']));
        $success_message = LANG_VALUE_163;    
    }
    
}

// Getting the average rating for this product
$t_rating = 0;
$statement = $pdo->prepare("SELECT * FROM tbl_rating WHERE p_id=?");
$statement->execute(array($_REQUEST['id']));
$tot_rating = $statement->rowCount();
if($tot_rating == 0) {
    $avg_rating = 0;
} else {
    $result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
    foreach ($result as $row) {
        $t_rating = $t_rating + $row['rating'];
    }
    $avg_rating = $t_rating / $tot_rating;
}
//echo  $_SESSION['product_id'];

  
if(isset($_GET['pid']) && $_GET['action']=="favories" ){
 $pid=intval($_GET['pid']);
  if(($_SESSION['customer'])==0)
    {   
header('location:Mes-favories.php');
}
else 
{
        $statement = $pdo->prepare("SELECT * FROM favories WHERE id_produit=?");
            $statement->execute(array($pid));
            $total = $statement->rowCount();                            
            if($total) {
                $valid = 0;
                $error_message ='Le produit existe déjà dans vos vavories';
    }else{

   $statements = $pdo->prepare("INSERT INTO favories (id_client,id_produit) VALUES (?,?)");
   $statements->execute(array($_SESSION['customer']['cust_id'],$pid));
  $totals = $statements->rowCount();  
 $success_message ='Produit ajouter dans vos  favories';
header('location:Mes-favories.php');
    }

  

}
}
?>


<input type="hidden" id="product-id" value="<?= $p_id ?>">
<input type="hidden" id="nom-boutique" value="<?= htmlspecialchars($nom_boutique) ?>">

<script>
function trackActivity(productId, activity, boutique) {
    fetch('track_activity.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: new URLSearchParams({
            product_id: productId,
            activity: activity,
            nom_boutique: boutique
        })
    })
    .then(r => r.json())
    .then(data => console.log("Activity saved:", data))
    .catch(err => console.error("Error:", err));
}

document.addEventListener('DOMContentLoaded', function() {
    const pid = document.getElementById('product-id').value;
    const boutique = document.getElementById('nom-boutique').value;
    trackActivity(pid, 'click', boutique);
    try {
        if (typeof EVANTO_Analytics !== 'undefined') {
            EVANTO_Analytics.track({
                boutique_id: boutique || null,
                product_id: pid ? parseInt(pid, 10) : null,
                event_type: 'product_view',
                event_value: { product_id: pid },
                unload: true
            });
        }
    } catch (e) {
        console.error('analytics product_view error', e);
    }
});
</script>



<?php
$error_message = '';
$success_message = '';

if (isset($_POST['form_add_to_cart'])) {
    ob_start();

    // 1️⃣ Sécurité & Validation
    $product_id = intval($_REQUEST['id'] ?? 0);
    $boutique = htmlspecialchars($_GET['boutique'] ?? '', ENT_QUOTES, 'UTF-8');
    $qty = max(1, intval($_POST['p_qty'] ?? 1));
    $p_nom_boutique = $row['nom_boutique'];

    if ($product_id <= 0) {
        $error_message = 'Requête invalide.';
    } else {
        // 2️⃣ Vérification produit
        $stmt = $pdo->prepare("SELECT p_name,nom_boutique, p_current_price, p_featured_photo, p_qty FROM tbl_product WHERE p_id=? AND p_is_active=1");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            $error_message = 'Ce produit n’existe plus ou a été désactivé.';
        } else {
            $current_stock = intval($product['p_qty']);
            if ($qty > $current_stock) {
                $error_message = "Il ne reste que {$current_stock} article(s) disponibles.";
            }
        }
    }

    // 3️⃣ Taille & couleur
    $size_id = intval($_POST['size_id'] ?? 0);
    $color_id = intval($_POST['color_id'] ?? 0);

    $size_name = '';
    $color_name = '';

    if ($size_id > 0) {
        $stmt = $pdo->prepare("SELECT size_name FROM tbl_size WHERE size_id=?");
        $stmt->execute([$size_id]);
        $size_name = $stmt->fetchColumn() ?: '';
    }

    if ($color_id > 0) {
        $stmt = $pdo->prepare("SELECT color_name FROM tbl_color WHERE color_id=?");
        $stmt->execute([$color_id]);
        $color_name = $stmt->fetchColumn() ?: '';
    }

    // 4️⃣ Initialisation du panier si pas d'erreur
    if (!$error_message) {
        $cart_keys = [
            'cart_p_id', 'cart_size_id', 'cart_size_name', 'cart_color_id', 'cart_color_name',
            'cart_p_qty', 'cart_p_current_price', 'cart_p_name', 'cart_p_featured_photo', 'cart_p_boutiques'
        ];
        foreach ($cart_keys as $key) {
            if (!isset($_SESSION[$key])) $_SESSION[$key] = [];
        }

        // 5️⃣ Vérifie si le produit existe déjà
        $exists = false;
        foreach ($_SESSION['cart_p_id'] as $key => $val) {
            if ($val == $product_id &&
                $_SESSION['cart_size_id'][$key] == $size_id &&
                $_SESSION['cart_color_id'][$key] == $color_id) {
                $exists = true;
                break;
            }
        }

        // 6️⃣ Ajout ou message d’erreur
        if ($exists) {
            $error_message = 'Ce produit avec cette combinaison existe déjà dans votre panier.';
        } else {
            $_SESSION['cart_p_boutiques'][] = $boutique;
            $_SESSION['cart_p_id'][] = $product_id;
            $_SESSION['cart_size_id'][] = $size_id;
            $_SESSION['cart_size_name'][] = $size_name;
            $_SESSION['cart_color_id'][] = $color_id;
            $_SESSION['cart_color_name'][] = $color_name;
            $_SESSION['cart_p_qty'][] = $qty;
            $_SESSION['cart_p_current_price'][] = $product['p_current_price'];
            $_SESSION['cart_p_name'][] = $product['p_name'];
            $_SESSION['cart_p_featured_photo'][] = $product['p_featured_photo'];

            $success_message = 'Le produit a été ajouté à votre panier avec succès.';
        }
    }

    ob_end_flush();
}
?>

<?php if (!empty($success_message)): ?>
<script>
    (function(){
        try {
            var pid = document.getElementById('product-id') ? document.getElementById('product-id').value : null;
            var qty = <?php echo isset($_POST['p_qty']) ? (int)$_POST['p_qty'] : 1; ?>;
            var price = <?php echo isset($product) && isset($product['p_current_price']) ? (float)$product['p_current_price'] : (isset($_POST['price']) ? (float)$_POST['price'] : 0); ?>;
            if (typeof EVANTO_Analytics !== 'undefined') {
                EVANTO_Analytics.track({
                    boutique_id: (document.getElementById('nom-boutique') ? document.getElementById('nom-boutique').value : null) || null,
                    product_id: pid ? parseInt(pid,10) : null,
                    event_type: 'add_to_cart',
                    event_value: { qty: qty, price: price },
                });
            }
        } catch (e) { console.error('analytics add_to_cart error', e); }
    })();
</script>
<?php endif; ?>

<!-- 🔔 Affichage des messages -->
<?php  require('./gestion_erreur.php');?>

<?php 
// Récupération de l’ID du produit courant
$current_product_id = intval($_GET['id'] ?? 0);

// Récupère les infos du produit courant
$stmt = $pdo->prepare("SELECT p_id, p_name, nom_boutique, ecat_id, mcat_id, tcat_id FROM tbl_product WHERE p_id = ?");
$stmt->execute([$current_product_id]);
$current_product = $stmt->fetch(PDO::FETCH_ASSOC);

// Si le produit n’existe pas, on sort
if (!$current_product) {
    echo "<p>Produit introuvable.</p>";
    exit;
}

// Produit précédent (même boutique)
$stmt_prev = $pdo->prepare("
    SELECT p_id, p_name, sku, p_featured_photo 
    FROM tbl_product 
    WHERE p_id < ? 
      AND nom_boutique = ? 
      AND p_is_active = 1
    ORDER BY p_id DESC 
    LIMIT 1
");
$stmt_prev->execute([$current_product_id, $current_product['nom_boutique']]);
$product_prev = $stmt_prev->fetch(PDO::FETCH_ASSOC);

// Produit suivant (même boutique)
$stmt_next = $pdo->prepare("
    SELECT p_id, p_name, p_featured_photo 
    FROM tbl_product 
    WHERE p_id > ? 
      AND nom_boutique = ? 
      AND p_is_active = 1
    ORDER BY p_id ASC 
    LIMIT 1
");
$stmt_next->execute([$current_product_id, $current_product['nom_boutique']]);
$product_next = $stmt_next->fetch(PDO::FETCH_ASSOC);

// Configuration des clés de catégories
$categoryKeys = [
    'tbl_top_category' => 'tcat_id',
    'tbl_mid_category' => 'mcat_id',
    'tbl_end_category' => 'ecat_id'
];

// Fonction pour récupérer le nom d’une catégorie
function getCategoryName($pdo, $table, $id, $nameColumn, $categoryKeys) {
    if (!isset($categoryKeys[$table]) || !$id) {
        return '';
    }

    $idColumn = $categoryKeys[$table];
    $stmt = $pdo->prepare("SELECT $nameColumn FROM $table WHERE $idColumn = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? $row[$nameColumn] : '';
}

// ✅ Récupération des catégories du produit courant
$tcat = getCategoryName($pdo, 'tbl_top_category', $current_product['tcat_id'] ?? null, 'tcat_name', $categoryKeys);
$mcat = getCategoryName($pdo, 'tbl_mid_category', $current_product['mcat_id'] ?? null, 'mcat_name', $categoryKeys);
$ecat = getCategoryName($pdo, 'tbl_end_category', $current_product['ecat_id'] ?? null, 'ecat_name', $categoryKeys);
?>

<!-- Start of Main -->
<main class="main mb-10 pb-1">
    <!-- Start of Breadcrumb -->
    <nav class="breadcrumb-nav container">
        <!-- Fil d'Ariane -->
        <ul class="breadcrumb bb-no">
            <li><a href="index.php">Accueil</a></li>
            <?php if (!empty($tcat)): ?><li><a href="#"><?php echo htmlspecialchars($tcat); ?></a></li><?php endif; ?>
            <?php if (!empty($mcat)): ?><li><a href="#"><?php echo htmlspecialchars($mcat); ?></a></li><?php endif; ?>
            <?php if (!empty($ecat)): ?><li><a href="#"><?php echo htmlspecialchars($ecat); ?></a></li><?php endif; ?>
            <li class="active"><?php echo htmlspecialchars($current_product['p_name']); ?></li>
        </ul>

        <!-- Navigation produit précédent / suivant -->
        <ul class="product-nav list-style-none">
            <!-- Produit précédent -->
            <li class="product-nav-prev <?php echo $product_prev ? '' : 'disabled'; ?>">
                <?php if ($product_prev): ?>
                <a href="cart.php?id=<?php echo $product_prev['p_id']; ?>" title="Produit précédent">
                    <i class="w-icon-angle-left"></i>
                </a>
                <span class="product-nav-popup">
                    <img src="boutique/admin_fin/assets/uploads/<?php echo htmlspecialchars($product_prev['p_featured_photo']); ?>" alt="Produit précédent" width="110" height="110" />
                    <span class="product-name"><?php echo htmlspecialchars($product_prev['p_name']); ?></span>
                </span>
                <?php else: ?>
                <span class="disabled-icon"><i class="w-icon-angle-left"></i></span>
                <?php endif; ?>
            </li>

            <!-- Produit suivant -->
            <li class="product-nav-next <?php echo $product_next ? '' : 'disabled'; ?>">
                <?php if ($product_next): ?>
                <a href="cart.php?id=<?php echo $product_next['p_id']; ?>" title="Produit suivant">
                    <i class="w-icon-angle-right"></i>
                </a>
                <span class="product-nav-popup">
                    <img src="boutique/admin_fin/assets/uploads/<?php echo htmlspecialchars($product_next['p_featured_photo']); ?>" alt="Produit suivant" width="110" height="110" />
                    <span class="product-name"><?php echo htmlspecialchars($product_next['p_name']); ?></span>
                </span>
                <?php else: ?>
                <span class="disabled-icon"><i class="w-icon-angle-right"></i></span>
                <?php endif; ?>
            </li>
        </ul>
    </nav>
</main>

            <!-- End of Breadcrumb -->

            <!-- Start of Page Content -->
            <div class="page-content">
                <div class="container">
                    <div class="row gutter-lg">
                        <div class="main-content">
                            <div class="product product-single row">

















                          













                                <div class="col-md-6 mb-6">
                                    <div class="product-gallery product-gallery-sticky">
                                        <div class="swiper-container product-single-swiper swiper-theme nav-inner" data-swiper-options="{
                                            'navigation': {
                                                'nextEl': '.swiper-button-next',
                                                'prevEl': '.swiper-button-prev'
                                            }
                                        }">
                                            <div class="swiper-wrapper row cols-1 gutter-no">
                                                <div class="swiper-slide">
                                                    <figure class="product-image">
                                                        <img src="boutique/admin_fin/assets/uploads/<?php echo $p_featured_photo; ?>"
                                                            data-zoom-image="boutique/admin_fin/assets/uploads/<?php echo $p_featured_photo; ?>"
                                                            alt="<?php echo $p_name; ?>" width="800" height="900">
                                                    </figure>
                                                </div>
                                                 <?php
            $statement = $pdo->prepare("SELECT * FROM tbl_product_photo WHERE p_id=?");
            $statement->execute(array($_REQUEST['id']));
            $result = $statement->fetchAll(PDO::FETCH_ASSOC);

            $_p = $pdo->prepare("SELECT * FROM tbl_product WHERE p_id = ?");
            $_p->execute(array($_REQUEST['id']));
            $_id = $_p->fetch();

            foreach ($result as $row) {
                ?>
                                                <div class="swiper-slide">
                                                    <figure class="product-image">
                                                        <img src="boutique/admin_fin/assets/uploads/product_photos/<?php echo $_id['nom_boutique']; ?>/<?php echo $row['photo']; ?>"
                                                            data-zoom-image="boutique/admin_fin/assets/uploads/product_photos/<?php echo $_id['nom_boutique']; ?>/<?php echo $row['photo']; ?>"
                                                            alt="Electronics Black Wrist Watch" width="488" height="549">
                                                    </figure>
                                                </div>
                                                 <?php
            }
            ?> 
                                               
                                               
                                               
                                               
                                            </div>
                                            <button class="swiper-button-next"></button>
                                            <button class="swiper-button-prev"></button>
                                            <a href="#" class="product-gallery-btn product-image-full"><i class="w-icon-zoom"></i></a>
                                        </div>
                                        <div class="product-thumbs-wrap swiper-container" data-swiper-options="{
                                            'navigation': {
                                                'nextEl': '.swiper-button-next',
                                                'prevEl': '.swiper-button-prev'
                                            }
                                        }">
                                            <div class="product-thumbs swiper-wrapper row cols-4 gutter-sm">
                                                                <div class="product-thumb swiper-slide">
                                                    <img src="boutique/admin_fin/assets/uploads/<?php echo $p_featured_photo; ?>"
                                                        alt="Product Thumb" width="800" height="900">
                                                </div>

                                                  <?php
            $statement = $pdo->prepare("SELECT * FROM tbl_product_photo WHERE p_id=?");
            $statement->execute(array($_REQUEST['id']));
            $result = $statement->fetchAll(PDO::FETCH_ASSOC);

            $_p = $pdo->prepare("SELECT * FROM tbl_product WHERE p_id = ?");
            $_p->execute(array($_REQUEST['id']));
            $_id = $_p->fetch();

            foreach ($result as $row) {
                ?>
                                                <div class="product-thumb swiper-slide">
                                                    <img src="boutique/admin_fin/assets/uploads/product_photos/<?php echo $_id['nom_boutique']; ?>/<?php echo $row['photo']; ?>"
                                                        alt="Product Thumb" width="800" height="900">
                                                </div>
                                                     <?php
            }
            ?> 
                                               
                                            </div>
                                            <button class="swiper-button-next"></button>
                                            <button class="swiper-button-prev"></button>
                                        </div>
                                    </div>
                                </div>





























                                <div class="col-md-6 mb-4 mb-md-6">
                                    <div class="product-details" data-sticky-options="{'minWidth': 767}">
                                        <h1 class="product-title"><?php echo $p_name; ?></h1>
                                        <div class="product-bm-wrapper">
                                            <figure class="brand">
                                                <?php
                                                // Récupérer le logo de la boutique depuis tbl_settings
                                                $boutique_logo = 'assets/images/products/brand/brand-1.jpg'; // Valeur par défaut
                                                try {
                                                    $stmt_logo = $pdo->prepare("SELECT logo FROM tbl_settings WHERE nom_boutique = ? LIMIT 1");
                                                    $stmt_logo->execute([$nom_boutique]);
                                                    $logo_result = $stmt_logo->fetchColumn();
                                                    if (!empty($logo_result)) {
                                                        $boutique_logo = 'boutique/admin_fin/assets/uploads/logo/' . htmlspecialchars($nom_boutique, ENT_QUOTES, 'UTF-8') . '/' . htmlspecialchars($logo_result, ENT_QUOTES, 'UTF-8');
                                                    }
                                                } catch (Exception $e) {
                                                    // En cas d'erreur, utiliser le logo par défaut
                                                }
                                                ?>
                                                
                                                <img src="<?php echo $boutique_logo; ?>" alt="<?php echo htmlspecialchars($nom_boutique, ENT_QUOTES, 'UTF-8'); ?>"
                                                    style="max-width: 102px; max-height: 48px; width: auto; height: auto; object-fit: contain;" />
                                            </figure>
                                            <div class="product-meta">
                                                <div class="product-categories">
                                                    Categorie:
                                                    <span class="product-category"><a href="#">Electronics</a></span>
                                                </div>
                                                <div class="product-sku">
                                                    SKU: <span><?php echo htmlspecialchars($_id['sku']); ?></span>
                                                </div>
                                            </div>


                                            
                                        </div>

<?php
// Premium offer partial (centralisé)
//include __DIR__ . 'partials/premium_offer.php';
require('partials/premium_offer.php');
?>




                                       <?php if ($_id['offre_speciale'] == 1 && !empty($_id['end_date'])): ?>
<div class="countdown-section text-center my-5">
    <h4 id="offer-title" class="offer-title">
        🔥 Offre spéciale — se termine dans :
    </h4>

    <div class="countdown-wrapper" 
         data-until="<?= date('Y/m/d H:i:s', strtotime($_id['end_date'])) ?>">
        <div class="countdown">
            <div class="time-box"><span class="num">00</span><span class="label">Jours</span></div>
            <span class="sep">|</span>
            <div class="time-box"><span class="num">00</span><span class="label">Heures</span></div>
            <span class="sep">|</span>
            <div class="time-box"><span class="num">00</span><span class="label">Minutes</span></div>
            <span class="sep">|</span>
            <div class="time-box"><span class="num">00</span><span class="label">Secondes</span></div>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="assets/js/jquery.countdown.min.js"></script>
<script>
$(function() {
    $('.countdown-wrapper').each(function() {
        const $this = $(this);
        const until = new Date($this.data('until'));

        if (!isNaN(until)) {
            // sauvegarder l'état initial pour pouvoir le restaurer si l'offre expire
            const originalHtml = $this.find('.countdown').html();
            const originalTitle = $('#offer-title').text();

            const timer = setInterval(function() {
                const now = new Date().getTime();
                const distance = until - now;

                if (distance <= 0) {
                    clearInterval(timer);
                    // When the offer expires, hide the countdown section and title (show nothing)
                    try {
                        $this.closest('.countdown-section').hide();
                        $('#offer-title').hide();
                    } catch (e) {
                        // silent fallback
                    }
                    return;
                }

                const days = Math.floor(distance / (1000 * 60 * 60 * 24));
                const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);

                const boxes = $this.find('.time-box');
                $(boxes[0]).find('.num').text(days.toString().padStart(2, '0'));
                $(boxes[1]).find('.num').text(hours.toString().padStart(2, '0'));
                $(boxes[2]).find('.num').text(minutes.toString().padStart(2, '0'));
                $(boxes[3]).find('.num').text(seconds.toString().padStart(2, '0'));

                const totalSecs = (days*86400)+(hours*3600)+(minutes*60)+seconds;
                if (totalSecs < 3600) $('#offer-title').addClass('pulse');
                else $('#offer-title').removeClass('pulse');
            }, 1000);
        }
    });
});
</script>

<style>
.countdown-section {
    font-family: 'Poppins', sans-serif;
}
.offer-title {
    color: #b71c1c;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 1.5rem;
    transition: all 0.3s ease;
}
.countdown-wrapper {
    display: inline-block;
    background: linear-gradient(135deg, #000000, #2c2c2c);
    border-radius: 18px;
    padding: 20px 35px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.4);
}
.countdown {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 15px;
}
.time-box {
    display: flex;
    flex-direction: column;
    align-items: center;
    min-width: 70px;
}
.time-box .num {
    font-size: 2.3rem;
    font-weight: 700;
    color: #fff;
    background: linear-gradient(180deg, #ff3b3b, #ff833b);
    padding: 12px 18px;
    border-radius: 12px;
    box-shadow: 0 4px 10px rgba(255,65,65,0.3);
    text-shadow: 0 1px 2px rgba(0,0,0,0.3);
}
.time-box .label {
    margin-top: 6px;
    font-size: 0.85rem;
    text-transform: uppercase;
    color: #eee;
    letter-spacing: 0.5px;
}
.sep {
    color: #ff833b;
    font-size: 1.5rem;
    font-weight: 700;
}

/* Animation URGENCE */
@keyframes urgentPulse {
    0%,100% { color: #ff3b3b; transform: scale(1); }
    50% { color: #ffd43b; transform: scale(1.06); }
}
.pulse {
    animation: urgentPulse 1.2s infinite ease-in-out;
}

/* Offre expirée */
.expired {
    font-size: 1.3rem;
    font-weight: 600;
    color: #999;
    background: #f5f5f5;
    border-radius: 12px;
    padding: 20px 30px;
    box-shadow: inset 0 0 8px rgba(0,0,0,0.1);
}

/* Responsive */
@media (max-width: 768px) {
    .countdown {
        flex-wrap: wrap;
        gap: 10px;
    }
    .time-box .num {
        font-size: 1.7rem;
        padding: 10px 12px;
    }
}
</style>








                                        <hr class="product-divider">
                                     <div class="product-price">
    <span class="new-price">
        $<?php echo number_format((float)$p_current_price, 2); ?>
    </span>

    <?php if($p_old_price != '' && $p_old_price != null): ?>
        <?php 
            $old_price_float = (float)$p_old_price;
            $current_price_float = (float)$p_current_price;
        ?>
        <span class="old-price">
            $<?php echo number_format($old_price_float, 2); ?>
        </span>
        <span class="discount-badge">
            -<?php echo ($old_price_float > 0) ? round((($old_price_float - $current_price_float) / $old_price_float) * 100) : 0; ?>%
        </span>
    <?php endif; ?>
</div>

<style>
/* --- Base Styling --- */
.product-price {
    display: flex;
    align-items: center;
    gap: 10px;
    font-family: 'Inter', 'Poppins', sans-serif;
    flex-wrap: wrap;
}

/* --- New Price (current) --- */
.new-price {
    font-size: 1.8rem;
    font-weight: 700;
    color: #1a1a1a;
    letter-spacing: -0.5px;
    transition: all 0.3s ease;
}

.new-price::before {
    content: " ";
    display: inline-block;
    width: 5px;
    height: 5px;
    background-color: #e63946;
    border-radius: 50%;
    margin-right: 6px;
}

.product-price:hover .new-price {
    color: #e63946;
    transform: scale(1.05);
}

/* --- Old Price (crossed) --- */
.old-price {
    font-size: 1.1rem;
    color: #9a9a9a;
    text-decoration: line-through;
    position: relative;
    top: 1px;
    opacity: 0.9;
    transition: opacity 0.3s ease, transform 0.3s ease;
}

.product-price:hover .old-price {
    opacity: 0.7;
    transform: translateY(-2px);
}

/* --- Discount Badge --- */
.discount-badge {
    background: linear-gradient(135deg, #ff5858, #f09819);
    color: #fff;
    font-size: 0.85rem;
    font-weight: 600;
    padding: 3px 10px;
    border-radius: 30px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    box-shadow: 0 2px 8px rgba(240, 152, 25, 0.3);
    animation: pulseBadge 1.2s infinite ease-in-out alternate;
}

/* --- Animation for the discount badge --- */
@keyframes pulseBadge {
    from { transform: scale(1); opacity: 0.95; }
    to { transform: scale(1.08); opacity: 1; }
}

/* --- Optional: Dark Mode Adaptation --- */
@media (prefers-color-scheme: dark) {
    .new-price {
        color: #fff;
    }
    .old-price {
        color: #777;
    }
    .discount-badge {
        background: linear-gradient(135deg, #16a085, #27ae60);
        box-shadow: 0 2px 8px rgba(22, 160, 133, 0.4);
    }
}
</style>


                                       
                                          <?php if ($tot_rating > 0): ?>
                                        <div class="ratings-container">
                                            
                                            <div class="ratings-full">
                                                <span class="ratings" style="width: <?php echo ($avg_rating / 5) * 100; ?>%;"></span>
                                                <span class="tooltiptext tooltip-top"></span>
                                            </div>
                                            <a href="#product-tab-reviews" class="rating-reviews scroll-to">(<?php echo $tot_rating; ?>
                                                Avis)</a>
                                        </div>
                                         <?php endif; ?>

                                        <div class="product-short-desc">
                                            <?php
                                            // Build a clean list of product highlights (strip HTML + decode entities):
                                            $bullets = [];

                                            // Helper to clean text
                                            $clean = function($s) {
                                                if (empty($s)) return '';
                                                // Decode HTML entities, remove tags, normalize whitespace
                                                $decoded = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                                                $noTags = strip_tags($decoded);
                                                $noTags = preg_replace('/[\t\r\n]+/', "\n", $noTags);
                                                $noTags = preg_replace('/\s{2,}/', ' ', $noTags);
                                                return trim($noTags);
                                            };

                                            // 1) Short description (newline-separated)
                                            $short = $clean($p_short_description ?? '');
                                            if ($short !== '') {
                                                $lines = preg_split('/\n+/', $short);
                                                foreach ($lines as $ln) {
                                                    $t = trim($ln);
                                                    if ($t !== '') $bullets[] = $t;
                                                }
                                            }

                                            // 2) Features (comma/semicolon-separated)
                                            if (empty($bullets)) {
                                                $feat = $clean($p_feature ?? '');
                                                if ($feat !== '') {
                                                    $parts = preg_split('/[,;]\s*/', $feat);
                                                    foreach ($parts as $pt) {
                                                        $t = trim($pt);
                                                        if ($t !== '') $bullets[] = $t;
                                                    }
                                                }
                                            }

                                            // 3) Fallback: first 3 sentences of description
                                            if (empty($bullets)) {
                                                $desc = $clean($p_description ?? '');
                                                if ($desc !== '') {
                                                    $sentences = preg_split('/(?<=[.?!])\s+/', $desc);
                                                    $count = 0;
                                                    foreach ($sentences as $s) {
                                                        $t = trim($s);
                                                        if ($t !== '') { $bullets[] = $t; $count++; }
                                                        if ($count >= 3) break;
                                                    }
                                                }
                                            }

                                            if (!empty($bullets)) {
                                                echo '<ul class="list-type-check list-style-none">';
                                                foreach ($bullets as $b) {
                                                    echo '<li>' . htmlspecialchars($b, ENT_QUOTES, 'UTF-8') . '</li>';
                                                }
                                                echo '</ul>';
                                            } else {
                                                echo '<p>Aucune description succincte disponible pour ce produit.</p>';
                                            }
                                            ?>
                                            <?php

// Assuming you have a product ID from a GET request or another source
$product_id = $_GET['id'];

try {
    // Fetch the product data based on the product ID
    $statement = $pdo->prepare("SELECT p_name, p_qty FROM tbl_product WHERE p_id = :product_id");
    $statement->execute(['product_id' => $product_id]);
    $product = $statement->fetch(PDO::FETCH_ASSOC);
    if ($product) {
        $product_name = $product['p_name'];
        $product_qty = $product['p_qty'];

        if ($product_qty > 0) {
            echo "<p class='availability in-stock pull-right' style='color: green;'>
              <span style='display: inline-block; width: 20px; height: 20px; background-color: green; color: white; border-radius: 50%; text-align: center; line-height: 20px; margin-right: 5px;'>
                        &#10004;
                    </span> Produit en stock: $product_qty disponibles</p>";
        } else {
            echo "<p class='availability out-of-stock pull-right' style='color: red;'>
                    <span style='display: inline-block; width: 24px; height: 24px; background-color: red; color: white; border-radius: 50%; text-align: center; line-height: 24px; margin-right: 5px;'>
                        
                    </span>
                    Rupture de stock
                  </p>";
        }
    } else {
        echo "<p>Produit non trouvé.</p>";
    }
} catch (PDOException $exception) {
    echo "Error: " . $exception->getMessage();
}
?>
                                        </div>




<?php
$current_product_id = intval($_GET['id'] ?? 0);

// Récupérer le produit
$stmt = $pdo->prepare("SELECT p_id, p_name, p_qty FROM tbl_product WHERE p_id = ?");
$stmt->execute([$current_product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    echo "<p>Produit introuvable.</p>";
    return;
}

$stock = (int)$product['p_qty'];

// Calcul des ventes
$stmt_sold = $pdo->prepare("SELECT SUM(quantity) as sold FROM tbl_order WHERE product_id = ?");
$stmt_sold->execute([$current_product_id]);
$sold_result = $stmt_sold->fetch(PDO::FETCH_ASSOC);
$sold = (int)($sold_result['sold'] ?? 0);

// Pourcentage
$stock = (int)$stock; // S'assurer que stock est un entier
$percent = ($stock > 0 || $sold > 0) ? ($sold / ($stock + $sold)) * 100 : 0;
if ($percent > 100) $percent = 100;

// Couleur dynamique
if ($percent < 50) $barColor = '#52c41a';      // vert
elseif ($percent < 80) $barColor = '#faad14';  // orange
else $barColor = '#ff4d4f';                    // rouge

// Stock faible (ex: moins de 10)
$lowStock = $stock - $sold;
$lowStockMessage = '';
if ($lowStock > 0 && $lowStock <= 10) {
    $lowStockMessage = "⚠ Plus que $lowStock en stock !";
}
?>

<div class="product-sales-bar">
    <div class="sales-info">
        <span class="sold-text"><?php echo $sold; ?> vendus</span> / 
        <span class="stock-text"><?php echo $stock; ?> en stock</span>
        <?php if ($lowStockMessage): ?>
        <span class="low-stock"><?php echo $lowStockMessage; ?></span>
        <?php endif; ?>
        <span class="percent-text"><?php echo round($percent); ?>%</span>
    </div>
    <div class="showcase-status-bar">
        <div class="showcase-status-fill" style="width: 0; background: linear-gradient(90deg, <?php echo $barColor; ?>, #ffbb96);"></div>
    </div>
</div>

<style>
.product-sales-bar { margin: 15px 0; font-family: Arial, sans-serif; }
.sales-info { display: flex; justify-content: space-between; font-size: 14px; margin-bottom: 5px; font-weight: 500; flex-wrap: wrap; gap: 10px; }
.low-stock { color: #ff4d4f; font-weight: 600; animation: pulse 1.2s infinite; }
@keyframes pulse { 0%, 100% {opacity: 1;} 50% {opacity: 0.5;} }
.showcase-status-bar {
    background: #f0f0f0;
    height: 14px;
    border-radius: 7px;
    overflow: hidden;
}
.showcase-status-fill {
    height: 100%;
    width: 0;
    border-radius: 7px;
    transition: width 1s ease-in-out;
}
</style>

<script>
function updateSalesBar(sold, stock) {
    const fill = document.querySelector('.showcase-status-fill');
    const soldText = document.querySelector('.sold-text');
    const stockText = document.querySelector('.stock-text');
    const lowStockElem = document.querySelector('.low-stock');
    const total = sold + stock;
    const percent = (total > 0) ? (sold / total) * 100 : 0;
    fill.style.width = percent + '%';
    soldText.textContent = sold + ' vendus';
    stockText.textContent = total + ' en stock';
    
    if (stock <= 10 && stock > 0) {
        if (!lowStockElem) {
            const span = document.createElement('span');
            span.className = 'low-stock';
            span.textContent = '⚠ Plus que ' + stock + ' en stock !';
            document.querySelector('.sales-info').appendChild(span);
        } else {
            lowStockElem.textContent = '⚠ Plus que ' + stock + ' en stock !';
        }
    } else if (lowStockElem) {
        lowStockElem.remove();
    }
}

// Exemple de mise à jour dynamique toutes les 5s (ou après ajout au panier)
setInterval(() => {
    fetch('ajax_get_product_sales.php?id=<?php echo $current_product_id; ?>')
    .then(res => res.json())
    .then(data => {
        updateSalesBar(data.sold, data.stock);
    });
}, 5000);

// Animation initiale
document.addEventListener('DOMContentLoaded', function() {
    updateSalesBar(<?php echo $sold; ?>, <?php echo $stock - $sold; ?>);
});
</script>



                                        <hr class="product-divider">
                                        
                                        














<form id="addToCartForm" method="post" style="position:relative;">

    <!-- COULEURS -->
    <?php if(isset($color)): ?>
    <div class="product-form product-variation-form product-color-swatch">
        <label>Color:</label>
        <div class="d-flex align-items-center product-variations flex-wrap">
            <?php
            $statement = $pdo->prepare("SELECT * FROM tbl_color");
            $statement->execute();
            $result = $statement->fetchAll(PDO::FETCH_ASSOC);
            foreach ($result as $row) {
                if(in_array($row['color_id'], $color)) {
                    ?>
                    <a href="#" 
                       class="color" 
                       data-color-id="<?php echo $row['color_id']; ?>" 
                       title="<?php echo htmlspecialchars($row['color_name']); ?>"
                       style="background-color: <?php echo htmlspecialchars($row['color_code']); ?>;">
                    </a>
                    <?php
                }
            }
            ?>
        </div>
    </div>
    <input type="hidden" name="color_id" id="selectedColor">
    <?php endif; ?>

    <!-- TAILLES -->
    <?php if(isset($size)): ?>
    <div class="product-form product-variation-form product-size-swatch">
        <label class="mb-1">Size:</label>
        <div class="flex-wrap d-flex align-items-center product-variations">
            <?php
            $statement = $pdo->prepare("SELECT * FROM tbl_size");
            $statement->execute();
            $result = $statement->fetchAll(PDO::FETCH_ASSOC);
            foreach ($result as $row) {
                if(in_array($row['size_id'], $size)) {
                    ?>
                    <a href="#" 
                       class="size" 
                       data-size-id="<?php echo $row['size_id']; ?>">
                       <?php echo htmlspecialchars($row['size_name']); ?>
                    </a>
                    <?php
                }
            }
            ?>
        </div>
        <a href="#" class="product-variation-clean">Tout nettoyer</a>
    </div>
    <input type="hidden" name="size_id" id="selectedSize">
    <?php endif; ?>

    <!-- Quantité -->
    <div class="product-variation-price"><span></span></div>

    <!-- Champs cachés -->
    <input type="hidden" name="p_current_price" value="<?php echo $p_current_price; ?>">
    <input type="hidden" name="p_name" value="<?php echo $p_name; ?>">
    <input type="hidden" name="p_featured_photo" value="<?php echo $p_featured_photo; ?>">
    <input type="hidden" name="id" value="<?php echo $p_id; ?>">
    <!-- Ensure boutique is always submitted with the form (server-side fallback) -->
    <input type="hidden" name="boutique" value="<?php echo htmlspecialchars($nom_boutique ?? '', ENT_QUOTES, 'UTF-8'); ?>">
    <input type="hidden" name="form_add_to_cart" value="1">

    <!-- Bouton -->
    <div class="fix-bottom product-sticky-content sticky-content">
        <div class="product-form container">
            <div class="product-qty-form">
                <div class="input-group">
                    <input class="quantity form-control" type="number" min="1" name="p_qty" value="1">
                    <button type="button" class="quantity-plus w-icon-plus"></button>
                    <button type="button" class="quantity-minus w-icon-minus"></button>
                </div>
            </div>

            <button type="button" id="btnAddToCartLocal" class="btn btn-primary btn-cart disabled" disabled>
                <i class="w-icon-cart"></i>
                <span>Ajouter au panier</span>
            </button>

            <div class="cart-warning-badge" role="status" aria-live="polite" tabindex="0">
                <i class="w-icon-info"></i>
                <span class="cart-warning-text"></span>
                <button type="button" class="cart-badge-close" aria-label="Fermer">&times;</button>
            </div>
        </div>
    </div>
</form>


<script>
// Sélection
const form = document.getElementById('addToCartForm');
const btnAdd = document.querySelector('.btn-cart');
const badge = document.querySelector('.cart-warning-badge');
const badgeText = document.querySelector('.cart-warning-text');
// Badge behavior config
// Set to `false` to require manual dismissal (click × or code calling hideBadge()).
// Set to `true` to auto-hide after BADGE_DURATION ms (default 9000).
const BADGE_AUTO_HIDE = false;
const BADGE_DURATION = 9000; // ms, used only if BADGE_AUTO_HIDE === true
const selColor = document.getElementById('selectedColor');
const selSize = document.getElementById('selectedSize');
const cartCount = document.querySelector('.cart-count');
let badgeTimeout = null;

// 🧠 Fonction d’activation du bouton
function updateCartButton() {
    let enable = true;
    let message = '';

    if(selColor && selSize) {
        if(!selColor.value && !selSize.value){
            enable = false; message = 'Veuillez sélectionner une couleur et une taille.';
        } else if(!selColor.value){
            enable = false; message = 'Veuillez sélectionner une couleur.';
        } else if(!selSize.value){
            enable = false; message = 'Veuillez sélectionner une taille.';
        }
    } else if(selColor){
        if(!selColor.value){ enable = false; message = 'Veuillez sélectionner une couleur.'; }
    } else if(selSize){
        if(!selSize.value){ enable = false; message = 'Veuillez sélectionner une taille.'; }
    }

    if(enable){
        btnAdd.disabled = false;
        btnAdd.classList.remove('disabled');
        hideBadge();
    } else {
        btnAdd.disabled = true;
        btnAdd.classList.add('disabled');
        showBadge(message);
    }
}

function showBadge(message){
    const DURATION = BADGE_DURATION; // ms - controlled by BADGE_AUTO_HIDE/BADGE_DURATION
    badgeText.textContent = message;
    badge.classList.add('show', 'shake');

    // Attach hover/close/keyboard handlers once
    if (!badge._handlersAttached) {
        badge.addEventListener('mouseenter', function(){
            // Pause timeout while hovered
            if (badge._timeout) {
                clearTimeout(badge._timeout);
                badge._remaining = Math.max(0, (badge._expire || 0) - Date.now());
            }
        });
        badge.addEventListener('mouseleave', function(){
            // Resume timeout with remaining time
            var rem = (badge._remaining && badge._remaining > 0) ? badge._remaining : DURATION;
            badge._expire = Date.now() + rem;
            badge._timeout = setTimeout(function(){ hideBadge(); }, rem);
        });
        var closeBtn = badge.querySelector('.cart-badge-close');
        if (closeBtn) closeBtn.addEventListener('click', function(ev){ ev.preventDefault(); hideBadge(); });
        // badge-level keyboard support (when focused)
        badge.addEventListener('keydown', function(ev){
            if (ev.key === 'Escape' || ev.key === 'Esc') hideBadge();
        });
        // document-level Escape handler while badge visible
        badge._docKeyHandler = function(ev){ if (ev.key === 'Escape' || ev.key === 'Esc') hideBadge(); };
        badge._handlersAttached = true;
    }

    // Reset any previous timeout and schedule removal only if auto-hide enabled
    if (badge._timeout) clearTimeout(badge._timeout);
    if (BADGE_AUTO_HIDE) {
        badge._expire = Date.now() + DURATION;
        badge._timeout = setTimeout(function(){ hideBadge(); }, DURATION);
        // attach global escape handler while visible
        document.addEventListener('keydown', badge._docKeyHandler);
    } else {
        // ensure no global escape handler is attached by default for manual mode
        try { document.removeEventListener('keydown', badge._docKeyHandler); } catch(_){}
    }
}

function hideBadge(){
    badge.classList.remove('show', 'shake');
    if (badge._timeout) { clearTimeout(badge._timeout); badge._timeout = null; }
    badge._remaining = 0;
    // remove global key listener if present
    if (badge._docKeyHandler) { document.removeEventListener('keydown', badge._docKeyHandler); }
}

// Clic couleur
document.querySelectorAll('.color').forEach(c => c.addEventListener('click', e => {
    e.preventDefault();
    document.querySelectorAll('.color').forEach(x => x.classList.remove('active'));
    c.classList.add('active');
    selColor.value = c.dataset.colorId;
    // Reset any "already added" marker when selection changes
    try { btnAdd.removeAttribute('data-added'); } catch(_){}
    updateCartButton();
}));

// Clic taille
document.querySelectorAll('.size').forEach(s => s.addEventListener('click', e => {
    e.preventDefault();
    document.querySelectorAll('.size').forEach(x => x.classList.remove('active'));
    s.classList.add('active');
    selSize.value = s.dataset.sizeId;
    // Reset any "already added" marker when selection changes
    try { btnAdd.removeAttribute('data-added'); } catch(_){}
    updateCartButton();
}));

// Nettoyer
document.querySelector('.product-variation-clean')?.addEventListener('click', e => {
    e.preventDefault();
    if(selColor) selColor.value = '';
    if(selSize) selSize.value = '';
    document.querySelectorAll('.color, .size').forEach(el => el.classList.remove('active'));
    // Clear any added flag
    try { btnAdd.removeAttribute('data-added'); } catch(_){}
    updateCartButton();
});

// Quantité
document.querySelectorAll('.quantity-plus').forEach(btn => btn.addEventListener('click', () => {
    const input = btn.parentElement.querySelector('.quantity');
    input.value = parseInt(input.value) + 1;
}));
document.querySelectorAll('.quantity-minus').forEach(btn => btn.addEventListener('click', () => {
    const input = btn.parentElement.querySelector('.quantity');
    input.value = Math.max(1, parseInt(input.value) - 1);
}));

// 🧩 Soumission AJAX
form.addEventListener('submit', function(e){
    e.preventDefault();

    const formData = new FormData(form);
    // Include boutique name in the POST body as well (fallback/compatibility)
    try{
        var _boutiqueInput = document.getElementById('nom-boutique');
        var _boutiqueVal = (_boutiqueInput && _boutiqueInput.value) ? _boutiqueInput.value : '';
        if(_boutiqueVal) formData.append('boutique', _boutiqueVal);
    }catch(_){ }
    fetch('add_to_cart_ajax.php?boutique=<?php echo urlencode($nom_boutique ?? ''); ?>', {
        method: 'POST',
        body: formData
    })
    .then(res => res.text())
    .then(data => {
        try {
            const json = JSON.parse(data);
            if (json.status === 'success') {
                cartCount.textContent = json.cart_count;
                showBadge(json.message);
                badge.style.backgroundColor = '#d4edda';
                badge.style.color = '#155724';
            } else {
                showBadge(json.message || 'Erreur.');
                badge.style.backgroundColor = '#fff3cd';
                badge.style.color = '#856404';
            }
        } catch(e){
            console.error('Réponse invalide:', data);
            showBadge('Erreur de communication.');
        }
    })
    .catch(err => {
        console.error(err);
        showBadge('Une erreur est survenue.');
    });
});

updateCartButton();

// --- Capture-phase Add-to-cart handler to avoid theme interference ---
// This runs before bubble-phase delegated handlers in the theme bundle.
document.getElementById('btnAddToCartLocal')?.addEventListener('click', function(e){
    // Use capture-phase protection by stopping propagation early
    // (listener registered without capture here, but we immediately stop propagation)
    e.preventDefault();
    e.stopImmediatePropagation && e.stopImmediatePropagation();
    e.stopPropagation && e.stopPropagation();

    // If a previous add was recorded for this exact combo, block it on client-side
    if (this.dataset.added === '1') {
        showBadge('Ce produit est déjà dans votre panier (même combinaison).');
        return;
    }

    // Validate selections
    if (selColor && selSize) {
        if(!selColor.value && !selSize.value){ showBadge('Veuillez sélectionner une couleur et une taille.'); return; }
        if(!selColor.value){ showBadge('Veuillez sélectionner une couleur.'); return; }
        if(!selSize.value){ showBadge('Veuillez sélectionner une taille.'); return; }
    } else if (selColor) {
        if(!selColor.value){ showBadge('Veuillez sélectionner une couleur.'); return; }
    } else if (selSize) {
        if(!selSize.value){ showBadge('Veuillez sélectionner une taille.'); return; }
    }

    // Build form data and send AJAX (same endpoint as existing form handler)
    const fd = new FormData(form);
    // also include boutique name in POST body for server compatibility
    try{
        var _bout = document.getElementById('nom-boutique');
        var _bval = (_bout && _bout.value) ? _bout.value : '';
        if(_bval) fd.append('boutique', _bval);
    }catch(_){ }
    fetch('add_to_cart_ajax.php?boutique=<?php echo urlencode($nom_boutique ?? ''); ?>', {
        method: 'POST',
        body: fd
    })
    .then(res => res.text())
    .then(data => {
        try {
            const json = JSON.parse(data);
            if (json.status === 'success') {
                // Update header cart count & show success
                if (cartCount) cartCount.textContent = json.cart_count;
                showBadge(json.message || 'Ajouté au panier.');
                badge.style.backgroundColor = '#d4edda';
                badge.style.color = '#155724';
                // Mark as added for this combo so user can't accidentally add again
                document.getElementById('btnAddToCartLocal').dataset.added = '1';
                // Optionally refresh mini cart
                try { refreshMiniCart(); updateCartCount(); } catch(_){}
            } else {
                // If server says item already exists, mark it client-side as well
                if (json.status === 'exists') {
                    showBadge(json.message || 'Produit déjà dans le panier.');
                    document.getElementById('btnAddToCartLocal').dataset.added = '1';
                } else {
                    showBadge(json.message || 'Erreur.');
                }
                badge.style.backgroundColor = '#fff3cd';
                badge.style.color = '#856404';
            }
        } catch(err){
            console.error('Réponse invalide:', data);
            showBadge('Erreur de communication.');
        }
    })
    .catch(err => {
        console.error(err);
        showBadge('Une erreur est survenue.');
    });

}, {capture: true});
</script>

<!-- STYLE -->
<style>
.product-variations .color {
    width: 28px; height: 28px;
    border-radius: 50%;
    display: inline-block;
    margin-right: 8px;
    border: 2px solid #ddd;
    transition: all 0.2s ease;
}
.product-variations .color.active {
    border: 3px solid #007bff;
}
.product-variations .size {
    display: inline-block;
    border: 1px solid #ccc;
    padding: 5px 10px;
    margin-right: 8px;
    border-radius: 5px;
    transition: all 0.2s ease;
}
.product-variations .size.active {
    background-color: #007bff;
    color: #fff;
    border-color: #007bff;
}
.btn-cart.disabled {
    opacity: 0.5;
    cursor: not-allowed;
    pointer-events: none;
}
.cart-warning-badge {
    display: flex;
    align-items: center;
    gap: 5px;
    position: absolute;
    right: 0;
    top: -35px;
    background-color: #fff3cd;
    color: #856404;
    border: 1px solid #ffeeba;
    border-radius: 5px;
    padding: 5px 10px;
    font-size: 13px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    opacity: 0;
    pointer-events: none;
    transition: all 0.3s ease;
}
/* Shake effect pour le badge */
@keyframes shake-badge {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-4px); }
    50% { transform: translateX(4px); }
    75% { transform: translateX(-4px); }
}
.cart-warning-badge.show.shake {
    animation: shake-badge 0.3s;
    opacity: 1;
    pointer-events: auto;
}

/* Close button inside badge */
.cart-badge-close {
    background: transparent;
    border: none;
    color: inherit;
    font-size: 16px;
    line-height: 1;
    margin-left: 8px;
    cursor: pointer;
    padding: 2px 6px;
    border-radius: 6px;
    transition: background .12s ease, transform .08s ease;
}
.cart-badge-close:hover{ background: rgba(0,0,0,0.04); transform: translateY(-1px); }
</style>

<!-- JS -->
<!-- JS -->



<!-- STYLE -->
<style>
/* Shake effect sur le badge */
@keyframes shake-badge {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-4px); }
    50% { transform: translateX(4px); }
    75% { transform: translateX(-4px); }
}
.cart-warning-badge.show.shake {
    animation: shake-badge 0.3s;
    opacity: 1;
    pointer-events: auto;
}

/* Shake effect sur le bouton Ajouter au panier */
@keyframes shake-btn {
    0%, 100% { transform: translateX(0); }
    20%, 60% { transform: translateX(-4px); }
    40%, 80% { transform: translateX(4px); }
}
.btn-cart.shake {
    animation: shake-btn 0.5s;
}
</style>





                                        
                                    









                

                                       
                                        
                                        <div class="social-links-wrapper">
                                 <div class="social-links-wrapper">
    <div class="social-icons premium-share">

        <a href="https://api.whatsapp.com/send?text=<?= urlencode($p_name.' '.$product_url); ?>"
           class="share-btn whatsapp"
           title="Partager sur WhatsApp">
            <i class="fab fa-whatsapp"></i>
        </a>

        <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($product_url); ?>"
           class="share-btn facebook"
           title="Partager sur Facebook">
            <i class="fab fa-facebook-f"></i>
        </a>

        <a href="https://www.facebook.com/dialog/send?link=<?= urlencode($product_url); ?>&redirect_uri=<?= urlencode($product_url); ?>"
           class="share-btn messenger"
           title="Partager sur Messenger">
            <i class="fab fa-facebook-messenger"></i>
        </a>

        <a href="https://t.me/share/url?url=<?= urlencode($product_url); ?>&text=<?= urlencode($p_name); ?>"
           class="share-btn telegram"
           title="Partager sur Telegram">
            <i class="fab fa-telegram-plane"></i>
        </a>

        <button class="share-btn copy"
                onclick="copyProductLink('<?= $product_url; ?>')"
                title="Copier le lien">
            <i class="fas fa-link"></i>
        </button>

    </div>
</div>
<style>
/* ========================================================
   PREMIUM SOCIAL SHARE BUTTONS - ULTRA PROFESSIONAL
======================================================== */

/* Container with Glassmorphism */
.premium-share {
    display: flex;
    gap: 14px;
    padding: 10px 16px;
    background: linear-gradient(135deg, 
        rgba(255, 255, 255, 0.9) 0%, 
        rgba(248, 250, 252, 0.85) 100%);
    backdrop-filter: blur(12px) saturate(180%);
    border-radius: 50px;
    box-shadow:
        0 12px 40px rgba(0, 0, 0, 0.1),
        0 4px 12px rgba(0, 0, 0, 0.06),
        inset 0 1px 0 rgba(255, 255, 255, 0.8),
        inset 0 -1px 3px rgba(0, 0, 0, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.4);
    position: relative;
    overflow: hidden;
    transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
}

/* Shimmer Effect on Container */
.premium-share::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: linear-gradient(
        45deg,
        transparent 30%,
        rgba(255, 255, 255, 0.3) 50%,
        transparent 70%
    );
    animation: shimmer 3s infinite;
}

@keyframes shimmer {
    0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
    100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
}

.premium-share:hover {
    box-shadow:
        0 16px 56px rgba(0, 0, 0, 0.14),
        0 6px 20px rgba(0, 0, 0, 0.08),
        inset 0 2px 0 rgba(255, 255, 255, 1);
    transform: translateY(-2px);
}

/* ========================================================
   BASE BUTTON STYLING
======================================================== */

.share-btn {
    position: relative;
    width: 48px;
    height: 48px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    border: none;
    cursor: pointer;
    transition: all 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
    box-shadow: 
        0 4px 14px rgba(0, 0, 0, 0.1),
        0 2px 6px rgba(0, 0, 0, 0.06),
        inset 0 -2px 5px rgba(0, 0, 0, 0.05);
    overflow: visible;
    z-index: 1;
}

/* Ripple Effect Base */
.share-btn::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 0;
    height: 0;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.4);
    transform: translate(-50%, -50%);
    transition: width 0.6s ease, height 0.6s ease, opacity 0.6s ease;
    opacity: 0;
    z-index: -1;
}

.share-btn:hover::before {
    width: 140%;
    height: 140%;
    opacity: 1;
}

/* Glow Ring on Hover */
.share-btn::after {
    content: '';
    position: absolute;
    top: -3px;
    left: -3px;
    right: -3px;
    bottom: -3px;
    border-radius: 50%;
    opacity: 0;
    transition: opacity 0.4s ease;
    z-index: -1;
}

.share-btn:hover::after {
    opacity: 1;
}

.share-btn:hover {
    transform: translateY(-4px) scale(1.12);
    box-shadow: 
        0 10px 30px rgba(0, 0, 0, 0.18),
        0 6px 16px rgba(0, 0, 0, 0.12),
        inset 0 -3px 8px rgba(0, 0, 0, 0.08);
}

.share-btn:active {
    transform: translateY(-1px) scale(1.02);
    transition: transform 0.1s ease;
}

/* Icon Styling */
.share-btn i {
    position: relative;
    z-index: 2;
    transition: all 0.3s ease;
}

.share-btn:hover i {
    transform: scale(1.15) rotate(-5deg);
}

/* ========================================================
   INDIVIDUAL BUTTON COLORS & EFFECTS
======================================================== */

/* WhatsApp - Green */
.share-btn.whatsapp {
    background: linear-gradient(145deg, #25D366 0%, #20BA5A 50%, #1AA34A 100%);
    color: #ffffff;
}

.share-btn.whatsapp::after {
    background: radial-gradient(circle, rgba(37, 211, 102, 0.6), transparent 70%);
    box-shadow: 0 0 20px rgba(37, 211, 102, 0.5);
}

.share-btn.whatsapp:hover {
    background: linear-gradient(145deg, #2EE374 0%, #25D366 50%, #20BA5A 100%);
    box-shadow: 
        0 10px 35px rgba(37, 211, 102, 0.45),
        0 6px 16px rgba(37, 211, 102, 0.3),
        inset 0 1px 0 rgba(255, 255, 255, 0.3);
}

/* Facebook - Blue */
.share-btn.facebook {
    background: linear-gradient(145deg, #1877F2 0%, #1467D8 50%, #0F5BC4 100%);
    color: #ffffff;
}

.share-btn.facebook::after {
    background: radial-gradient(circle, rgba(24, 119, 242, 0.6), transparent 70%);
    box-shadow: 0 0 20px rgba(24, 119, 242, 0.5);
}

.share-btn.facebook:hover {
    background: linear-gradient(145deg, #3B8EF7 0%, #1877F2 50%, #1467D8 100%);
    box-shadow: 
        0 10px 35px rgba(24, 119, 242, 0.45),
        0 6px 16px rgba(24, 119, 242, 0.3),
        inset 0 1px 0 rgba(255, 255, 255, 0.3);
}

/* Messenger - Gradient Blue/Purple */
.share-btn.messenger {
    background: linear-gradient(145deg, #00B2FF 0%, #0084FF 35%, #006ADB 70%, #0052CC 100%);
    color: #ffffff;
}

.share-btn.messenger::after {
    background: radial-gradient(circle, rgba(0, 132, 255, 0.6), transparent 70%);
    box-shadow: 0 0 20px rgba(0, 132, 255, 0.5);
}

.share-btn.messenger:hover {
    background: linear-gradient(145deg, #33C1FF 0%, #00B2FF 35%, #0084FF 70%, #006ADB 100%);
    box-shadow: 
        0 10px 35px rgba(0, 132, 255, 0.45),
        0 6px 16px rgba(0, 132, 255, 0.3),
        inset 0 1px 0 rgba(255, 255, 255, 0.3);
}

/* Telegram - Light Blue */
.share-btn.telegram {
    background: linear-gradient(145deg, #2AABEE 0%, #229ED9 50%, #1A8AC4 100%);
    color: #ffffff;
}

.share-btn.telegram::after {
    background: radial-gradient(circle, rgba(34, 158, 217, 0.6), transparent 70%);
    box-shadow: 0 0 20px rgba(34, 158, 217, 0.5);
}

.share-btn.telegram:hover {
    background: linear-gradient(145deg, #4FBEF2 0%, #2AABEE 50%, #229ED9 100%);
    box-shadow: 
        0 10px 35px rgba(34, 158, 217, 0.45),
        0 6px 16px rgba(34, 158, 217, 0.3),
        inset 0 1px 0 rgba(255, 255, 255, 0.3);
}

/* Copy Link - Dark/Neutral */
.share-btn.copy {
    background: linear-gradient(145deg, #374151 0%, #1F2937 50%, #111827 100%);
    color: #ffffff;
}

.share-btn.copy::after {
    background: radial-gradient(circle, rgba(55, 65, 81, 0.6), transparent 70%);
    box-shadow: 0 0 20px rgba(55, 65, 81, 0.5);
}

.share-btn.copy:hover {
    background: linear-gradient(145deg, #4B5563 0%, #374151 50%, #1F2937 100%);
    box-shadow: 
        0 10px 35px rgba(17, 24, 39, 0.45),
        0 6px 16px rgba(17, 24, 39, 0.3),
        inset 0 1px 0 rgba(255, 255, 255, 0.2);
}

/* Copy Success State */
.share-btn.copy.copied {
    background: linear-gradient(145deg, #10B981 0%, #059669 50%, #047857 100%);
    animation: successPulse 0.6s ease;
}

@keyframes successPulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.15); }
}

/* ========================================================
   PREMIUM ANIMATIONS
======================================================== */

/* Bounce on Click */
@keyframes clickBounce {
    0%, 100% { transform: scale(1); }
    25% { transform: scale(0.92); }
    50% { transform: scale(1.08); }
    75% { transform: scale(0.98); }
}

.share-btn:active {
    animation: clickBounce 0.3s ease;
}

/* Floating Animation for Container */
@keyframes float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-3px); }
}

/* ========================================================
   RESPONSIVE DESIGN
======================================================== */

@media (max-width: 768px) {
    .premium-share {
        gap: 12px;
        padding: 8px 14px;
    }

    .share-btn {
        width: 44px;
        height: 44px;
        font-size: 18px;
    }
}

@media (max-width: 480px) {
    .premium-share {
        gap: 10px;
        padding: 6px 12px;
    }

    .share-btn {
        width: 40px;
        height: 40px;
        font-size: 17px;
    }
}

/* ========================================================
   ACCESSIBILITY & PERFORMANCE
======================================================== */

.share-btn:focus-visible {
    outline: 3px solid #3B82F6;
    outline-offset: 3px;
    box-shadow: 
        0 0 0 5px rgba(59, 130, 246, 0.2),
        0 10px 30px rgba(0, 0, 0, 0.18);
}

/* Reduce Motion Support */
@media (prefers-reduced-motion: reduce) {
    .share-btn,
    .premium-share,
    .share-btn::before,
    .share-btn::after,
    .premium-share::before {
        animation: none !important;
        transition: none !important;
    }
}

/* GPU Acceleration */
.share-btn,
.premium-share {
    will-change: transform;
    transform: translateZ(0);
    backface-visibility: hidden;
}

/* Dark Mode Support */
@media (prefers-color-scheme: dark) {
    .premium-share {
        background: linear-gradient(135deg, 
            rgba(30, 41, 59, 0.9) 0%, 
            rgba(15, 23, 42, 0.85) 100%);
        border-color: rgba(255, 255, 255, 0.1);
    }
}

</style>


                                            <span class="divider d-xs-show"></span>
                                            <?php
                                            // Détermine si le produit courant est dans les favoris de l'utilisateur connecté
                                            $is_favorite = false;
                                            if (isset($_SESSION['customer']['cust_id'])) {
                                                $stmt_fav = $pdo->prepare("SELECT COUNT(*) FROM favories WHERE id_produit = ? AND id_client = ?");
                                                $stmt_fav->execute([$p_id, $_SESSION['customer']['cust_id']]);
                                                $is_favorite = (bool) $stmt_fav->fetchColumn();
                                            }

                                            // Compare en session
                                            $in_compare = (isset($_SESSION['compare']) && in_array($p_id, $_SESSION['compare']));
                                            ?>

                                            <div class="product-actions-wrapper mt-3">
                                                <div class="product-action-buttons">
                                                    <button type="button" 
                                                            data-product-id="<?php echo $p_id; ?>"
                                                            class="btn-action btn-wishlist <?php echo $is_favorite ? 'active' : ''; ?>"
                                                            title="Ajouter aux favoris">
                                                        <i class="w-icon-heart"></i>
                                                        <span class="action-text">Favoris</span>
                                                    </button>
                                                    <button type="button"
                                                            data-product-id="<?php echo $p_id; ?>"
                                                            class="btn-action btn-compare <?php echo $in_compare ? 'active' : ''; ?>"
                                                            title="Comparer">
                                                        <i class="w-icon-compare"></i>
                                                        <span class="action-text">Comparer</span>
                                                    </button>
                                                </div>
                                            </div>

                                            <style>
                                            .product-actions-wrapper {
                                                margin-top: 1rem;
                                            }
                                            .product-action-buttons {
                                                display: flex;
                                                gap: 12px;
                                                align-items: center;
                                            }
                                            .btn-action {
                                                display: flex;
                                                align-items: center;
                                                gap: 8px;
                                                padding: 10px 18px;
                                                border: 2px solid #e1e1e1;
                                                background: #ffffff;
                                                border-radius: 8px;
                                                cursor: pointer;
                                                transition: all 0.3s ease;
                                                font-size: 14px;
                                                font-weight: 500;
                                                color: #666;
                                                flex: 1;
                                                justify-content: center;
                                            }
                                            .btn-action i {
                                                font-size: 18px;
                                                transition: transform 0.3s ease;
                                            }
                                            .btn-action:hover {
                                                border-color: #f4442c;
                                                color: #f4442c;
                                                transform: translateY(-2px);
                                                box-shadow: 0 4px 12px rgba(244, 68, 44, 0.15);
                                            }
                                            .btn-action:hover i {
                                                transform: scale(1.1);
                                            }
                                            .btn-action.active {
                                                background: linear-gradient(135deg, #f4442c 0%, #ff6b55 100%);
                                                border-color: #f4442c;
                                                color: #ffffff;
                                            }
                                            .btn-action.active:hover {
                                                background: linear-gradient(135deg, #d93a24 0%, #f4442c 100%);
                                                transform: translateY(-2px);
                                            }
                                            @media (max-width: 576px) {
                                                .btn-action .action-text {
                                                    display: none;
                                                }
                                                .btn-action {
                                                    padding: 10px;
                                                    justify-content: center;
                                                }
                                            }
                                            </style>

                                            <script>
                                            (function(){
                                                function handleFetch(url, params){
                                                    return fetch(url, {
                                                        method: 'POST',
                                                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                                        body: new URLSearchParams(params)
                                                    }).then(r => r.json());
                                                }

                                                // Wishlist
                                                document.querySelectorAll('.btn-wishlist').forEach(btn => {
                                                    btn.addEventListener('click', function(e){
                                                        e.preventDefault();
                                                        const pid = this.dataset.productId || document.getElementById('product-id').value;
                                                        handleFetch('add_to_wishlist_ajax.php', { product_id: pid })
                                                            .then(json => {
                                                                if(json.status === 'login'){
                                                                    showToast('warning', 'Veuillez vous connecter pour gérer vos favoris.');
                                                                    return;
                                                                }
                                                                if(json.action === 'added'){
                                                                    btn.classList.add('active');
                                                                    showToast('success', 'Produit ajouté aux favoris.');
                                                                } else if(json.action === 'removed'){
                                                                    btn.classList.remove('active');
                                                                    showToast('success', 'Produit retiré des favoris.');
                                                                }
                                                            }).catch(()=> showToast('error','Erreur serveur.'));
                                                    });
                                                });

                                                // Compare
                                                document.querySelectorAll('.btn-compare').forEach(btn => {
                                                    btn.addEventListener('click', function(e){
                                                        e.preventDefault();
                                                        const pid = this.dataset.productId || document.getElementById('product-id').value;
                                                        // Client-side guard: if there are already 3 compared products
                                                        const currentCompareActive = document.querySelectorAll('.btn-compare.active').length;
                                                        if(!btn.classList.contains('active') && currentCompareActive >= 3){
                                                            showToast('warning', 'Vous avez atteint la limite de 3 produits pour la comparaison.');
                                                            return;
                                                        }

                                                        handleFetch('add_to_compare_ajax.php', { product_id: pid })
                                                            .then(json => {
                                                                if(json.status === 'error' && json.message){ showToast('warning', json.message); return; }
                                                                if(json.action === 'added'){
                                                                    btn.classList.add('active');
                                                                    // If the count reached the limit (3), show a specific warning
                                                                    if(typeof json.count !== 'undefined' && Number(json.count) >= 3){
                                                                        showToast('warning', 'Vous avez atteint la limite de 3 produits pour la comparaison.');
                                                                    } else {
                                                                        showToast('success', 'Produit ajouté à la liste de comparaison. (' + json.count + ')');
                                                                    }
                                                                } else if(json.action === 'removed'){
                                                                    btn.classList.remove('active');
                                                                    showToast('success', 'Produit retiré de la comparaison. (' + json.count + ')');
                                                                }
                                                            }).catch(()=> showToast('error','Erreur serveur.'));
                                                    });
                                                });
                                            })();
                                            </script>
                                        </div>
                                    </div>
                                </div>
                            </div>


























<?php
$current_product_id = intval($p_id);

// Requête des produits fréquemment achetés ensemble
$stmt = $pdo->prepare("
    SELECT DISTINCT o2.product_id, o2.product_name, p.p_current_price, p.p_featured_photo, p.nom_boutique
    FROM tbl_order o1
    INNER JOIN tbl_order o2 
        ON o1.user_id = o2.user_id AND o1.product_id != o2.product_id
    INNER JOIN tbl_product p 
        ON p.p_id = o2.product_id
    WHERE o1.product_id = ? AND p.p_is_active = 1
    LIMIT 3
");
$stmt->execute([$current_product_id]);
$fbt_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Vérifie si déjà dans le panier
foreach ($fbt_products as $key => $prod) {
    $fbt_products[$key]['already_in_cart'] = isset($_SESSION['cart_p_id']) && in_array($prod['product_id'], $_SESSION['cart_p_id']);
}
?>

<?php if (!empty($fbt_products)): ?>
<div class="frequently-bought-together mt-5">
    <h2 class="title title-underline">
        
    
    <!-- Mini panier -->
<div id="mini-cart-container">
    <!-- Le contenu sera injecté ici par AJAX -->
</div>

<!-- Conteneur pour les notifications toast -->
<div id="toast-container" style="position: fixed; top: 20px; right: 20px; z-index: 9999;"></div>

    
    
    
    
    
    
    
    
    Fréquemment achetés ensemble</h2>
    <div class="bought-together-products row mt-8 pb-4">

        <?php foreach ($fbt_products as $idx => $prod): ?>
        <div class="product product-wrap text-center">
            <figure class="product-media position-relative">
                <img src="boutique/admin_fin/assets/uploads/<?php echo htmlspecialchars($prod['p_featured_photo']); ?>" 
                     alt="<?php echo htmlspecialchars($prod['product_name']); ?>" 
                     width="138" height="138" />
                <div class="product-checkbox position-absolute" style="top:10px; right:10px;">
                    <input type="checkbox"
                           class="custom-checkbox fbt-check"
                           data-id="<?php echo $prod['product_id']; ?>"
                           data-price="<?php echo $prod['p_current_price']; ?>"
                           data-boutique="<?php echo htmlspecialchars($prod['nom_boutique']); ?>"
                           id="product_check<?php echo $idx; ?>"
                           <?php echo $prod['already_in_cart'] ? 'checked' : ''; ?>>
                    <label for="product_check<?php echo $idx; ?>"></label>
                </div>
            </figure>
            <div class="product-details">
                <h4 class="product-name">
                    <a href="cart.php?id=<?php echo $prod['product_id']; ?>">
                        <?php echo htmlspecialchars($prod['product_name']); ?>
                    </a>
                </h4>
                <div class="product-price text-primary fw-bold">
                    $<?php echo number_format($prod['p_current_price'], 2); ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <div class="product-button text-center mt-4">
            <div class="bought-price font-weight-bolder text-primary ls-50">$0.00</div>
            <div class="bought-count">Pour <span id="fbt-count">0</span> article(s)</div>
            <button class="btn btn-dark btn-rounded" id="add-all-btn" disabled>Ajouter tout au panier</button>
        </div>
    </div>
</div>
<?php endif; ?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
#toast-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 999999;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.toast {
    display: flex;
    align-items: center;
    padding: 15px 18px;
    border-radius: 12px;
    color: #fff;
    font-weight: 500;
    font-size: 15px;
    min-width: 320px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.15);
    transform: translateX(120%);
    opacity: 0;
    animation: slideIn 0.4s ease forwards, fadeOut 0.4s ease 4s forwards;
}
.toast i { margin-right: 10px; font-size: 20px; }
.toast-success { background: linear-gradient(135deg, #28a745, #34ce57); }
.toast-warning { background: linear-gradient(135deg, #ffc107, #ffb300); }
.toast-error { background: linear-gradient(135deg, #dc3545, #e4606d); }
@keyframes slideIn { from { transform: translateX(120%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
@keyframes fadeOut { from { opacity: 1; transform: translateX(0); } to { opacity: 0; transform: translateX(120%); } }
</style>

<div id="toast-container"></div>

<script>
// === Toasts visuels ===
function showToast(type, message) {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    toast.classList.add('toast', `toast-${type}`);
    let icon = type === 'success' ? '<i class="fas fa-check-circle"></i>' :
               type === 'warning' ? '<i class="fas fa-exclamation-triangle"></i>' :
               '<i class="fas fa-times-circle"></i>';
    toast.innerHTML = `${icon} ${message}`;
    container.appendChild(toast);
    // Keep toasts visible longer (6.6s). Keep in sync with the CSS animation below.
    setTimeout(() => toast.remove(), 12600);
}

// === Mise à jour du total & du nombre de produits cochés ===
function updateFBT() {
    let total = 0;
    let count = 0;
    document.querySelectorAll('.fbt-check').forEach(chk => {
        if (chk.checked) {
            total += parseFloat(chk.dataset.price);
            count++;
        }
    });

    // Mise à jour du prix et compteur
    const priceElem = document.querySelector('.bought-price');
    const countElem = document.getElementById('fbt-count');

    if (priceElem) {
        priceElem.textContent = `$${total.toFixed(2)}`;
        priceElem.style.transition = 'transform 0.2s ease';
        priceElem.style.transform = 'scale(1.2)';
        setTimeout(() => priceElem.style.transform = 'scale(1)', 200);
    }
    if (countElem) countElem.textContent = count;

    // Activer/désactiver le bouton
    document.getElementById('add-all-btn').disabled = count === 0;
}

// === Mise à jour du compteur panier dans le header ===
function updateCartCount() {
    fetch('get_cart_count.php')
        .then(res => res.json())
        .then(data => {
            const countElem = document.querySelector('.cart-count');
            if (countElem) {
                countElem.textContent = data.count;
                countElem.style.transform = "scale(1.3)";
                setTimeout(() => countElem.style.transform = "scale(1)", 200);
            }
        })
        .catch(() => console.warn('Erreur de mise à jour du compteur panier.'));
}

// === Rafraîchissement mini-panier ===
function refreshMiniCart() {
    fetch('mini_cart.php')
        .then(res => res.text())
        .then(html => {
            const container = document.getElementById('mini-cart-container');
            if(container){
                container.innerHTML = html;
                attachRemoveMiniCart();
            }
        })
        .catch(() => console.warn('Erreur rafraîchissement mini-panier.'));
}

// === Gérer les boutons supprimer dans mini-panier ===
function attachRemoveMiniCart() {
    document.querySelectorAll('.remove-from-cart').forEach(btn => {
        btn.onclick = function() {
            const productId = this.dataset.id;
            removeFromCart(productId).then(data => {
                if(data.status === 'success'){
                    showToast('success', 'Produit retiré du panier.');
                } else {
                    showToast('warning', data.message || 'Erreur lors du retrait.');
                }
                refreshMiniCart();
                updateCartCount();
            });
        }
    });
}
// === Fonction AJAX pour ajout ===
function addToCart(product) {
    return fetch('add_to_cart_ajax_f.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ products: [product] })
    })
    .then(res => res.json())
    .catch(() => ({ status: 'error', message: 'Erreur réseau.' }));
}





// === Fonction AJAX pour retrait ===
function removeFromCart(productId) {
    return fetch('remove_from_cart_ajax.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: productId })
    })
    .then(res => {
        if (!res.ok) throw new Error('Erreur serveur');
        return res.json();
    })
    .catch(() => ({ status: 'error', message: 'Erreur de suppression.' }));
}

// === Gestion des cases à cocher (ajout / retrait) ===
document.querySelectorAll('.fbt-check').forEach(chk => {
    chk.addEventListener('change', function() {
        const product = { id: chk.dataset.id, qty: 1, boutique: chk.dataset.boutique };

        if (chk.checked) {
            // === AJOUT ===
            addToCart(product).then(data => {
                if (data.status === 'success') {
                    showToast('success', 'Produit ajouté au panier.');
                } else {
                    showToast('warning', data.message || 'Déjà dans le panier.');
                }
                updateFBT();
                updateCartCount();
                refreshMiniCart();
            });
        } else {
            // === RETRAIT ===
            removeFromCart(product.id).then(data => {
                if (data.status === 'success') {
                    showToast('success', 'Produit retiré du panier.');
                } else {
                    showToast('warning', data.message || 'Erreur lors du retrait.');
                }
                updateFBT();       // 🟢 le prix total se met à jour
                updateCartCount(); // 🟢 compteur panier mis à jour
                refreshMiniCart();
            });
        }
    });
});

// === Bouton "Ajouter tout" ===
document.getElementById('add-all-btn').addEventListener('click', function() {
    const products = [];
    document.querySelectorAll('.fbt-check:checked').forEach(chk => {
        products.push({ id: chk.dataset.id, qty: 1, boutique: chk.dataset.boutique });
    });

    if (products.length === 0) {
        showToast('warning', 'Sélectionnez au moins un produit.');
        return;
    }

    fetch('add_to_cart_ajax_f.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ products })
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            showToast('success', 'Tous les produits ont été ajoutés au panier.');
        } else {
            showToast('warning', data.message || 'Certains produits étaient déjà dans le panier.');
        }
        updateFBT();
        updateCartCount();
    })
    .catch(() => showToast('error','Erreur serveur.'));
});

// === Initialisation au chargement ===
updateFBT();
updateCartCount();
refreshMiniCart();
// === Initialisation ===
document.addEventListener('DOMContentLoaded', function(){
    refreshMiniCart();
    updateCartCount();
});
</script>

<!-- Quickview fetch handler: fetch product page and show inline fragment in popup -->
<script>
(function(){
    // Delegated handler for quickview links
    document.addEventListener('click', function(e){
        try{
            var a = e.target.closest && e.target.closest('.btn-quickview');
            if(!a) return;
            e.preventDefault();
            e.stopPropagation && e.stopPropagation();

            // Build URL: prefer href, else try product id data attr
            var href = a.getAttribute('href') || '';
            if(!href){
                var pid = a.dataset && a.dataset.productId;
                if(pid) href = 'product.php?id=' + encodeURIComponent(pid);
            }
            if(!href) return; // nothing to do

            fetch(href, { credentials: 'same-origin' })
                .then(function(res){ return res.text(); })
                .then(function(html){
                    try{
                        var parser = new DOMParser();
                        var doc = parser.parseFromString(html, 'text/html');

                        // Try multiple selectors to find the product fragment
                        var selectors = ['.product.product-single', '.product-popup', '.product.product-single.product-popup', '.product-single', '#product-popup', '.product'];
                        var fragment = null;
                        for(var i=0;i<selectors.length;i++){
                            fragment = doc.querySelector(selectors[i]);
                            if(fragment) break;
                        }

                        if(fragment){
                            // Use Magnific Popup if available, otherwise inject and open a simple modal
                            var contentHtml = fragment.outerHTML;

                            // helper to initialize variation controls inside the quickview content
                            function initQuickview(root){
                                if(!root) return;
                                try{
                                    // wire color picks
                                    root.querySelectorAll('.color').forEach(function(c){
                                        c.addEventListener('click', function(ev){
                                            ev.preventDefault();
                                            var parent = c.closest('.product-variations') || root;
                                            parent && parent.querySelectorAll('.color').forEach(function(x){ x.classList.remove('active'); });
                                            c.classList.add('active');
                                            var sel = root.querySelector('#selectedColor') || root.querySelector('input[name="selectedColor"]');
                                            if(sel) sel.value = c.dataset.colorId || '';
                                            if(typeof window.updateCartButton === 'function') try{ window.updateCartButton(); }catch(e){}
                                            syncAddButton();
                                        });
                                    });

                                    // wire size picks
                                    root.querySelectorAll('.size').forEach(function(s){
                                        s.addEventListener('click', function(ev){
                                            ev.preventDefault();
                                            var parent = s.closest('.product-variations') || root;
                                            parent && parent.querySelectorAll('.size').forEach(function(x){ x.classList.remove('active'); });
                                            s.classList.add('active');
                                            var sel = root.querySelector('#selectedSize') || root.querySelector('input[name="selectedSize"]');
                                            if(sel) sel.value = s.dataset.sizeId || '';
                                            if(typeof window.updateCartButton === 'function') try{ window.updateCartButton(); }catch(e){}
                                            syncAddButton();
                                        });
                                    });

                                    // wire clean link
                                    var clean = root.querySelector('.product-variation-clean');
                                    if(clean) clean.addEventListener('click', function(ev){ ev.preventDefault(); root.querySelectorAll('.color, .size').forEach(function(x){ x.classList.remove('active'); }); var selC = root.querySelector('#selectedColor'); if(selC) selC.value = ''; var selS = root.querySelector('#selectedSize'); if(selS) selS.value = ''; if(typeof window.updateCartButton === 'function') try{ window.updateCartButton(); }catch(e){}; syncAddButton(); });

                                    // quantity plus/minus
                                    root.querySelectorAll('.quantity-plus').forEach(function(btn){ btn.addEventListener('click', function(){ var input = btn.parentElement && btn.parentElement.querySelector('.quantity'); if(input) input.value = parseInt(input.value || 1) + 1; }); });
                                    root.querySelectorAll('.quantity-minus').forEach(function(btn){ btn.addEventListener('click', function(){ var input = btn.parentElement && btn.parentElement.querySelector('.quantity'); if(input) input.value = Math.max(1, parseInt(input.value || 1) - 1); }); });

                                    // sync add button state based on presence of required selections
                                    function syncAddButton(){
                                        var btn = root.querySelector('.btn-cart');
                                        if(!btn) return;
                                        var selC = root.querySelector('#selectedColor');
                                        var selS = root.querySelector('#selectedSize');
                                        var enable = true;
                                        if(selC && !selC.value) enable = false;
                                        if(selS && !selS.value) enable = false;
                                        btn.disabled = !enable;
                                        btn.classList.toggle('disabled', !enable);
                                    }

                                    // run once to set initial state
                                    syncAddButton();

                                }catch(e){ console.warn('initQuickview', e); }
                            }

                            // Attach add-to-cart behavior for quickview add button
                            function attachQuickviewAdd(root){
                                if(!root) return;
                                try{
                                    var btn = root.querySelector('.btn-cart');
                                    if(!btn) return;

                                    // avoid double-binding
                                    if(btn._quickviewBound) return; btn._quickviewBound = true;

                                    btn.addEventListener('click', function(ev){
                                        ev.preventDefault();
                                        try{
                                            // If already added for this combination, block
                                            if(btn.dataset.added === '1') return;

                                            // Find a form inside quickview or collect inputs
                                            var form = root.querySelector('form') || root.querySelector('#addToCartForm');
                                            var fd;
                                            if(form){ fd = new FormData(form); }
                                            else {
                                                fd = new FormData();
                                                root.querySelectorAll('input, select, textarea').forEach(function(inp){
                                                    if(!inp.name) return; if(inp.type === 'checkbox' || inp.type === 'radio'){ if(!inp.checked) return; }
                                                    fd.append(inp.name, inp.value);
                                                });
                                            }

                                            // Try to include boutique name from page if available
                                            try{ var b = window._boutiqueVal || '<?php echo addslashes($nom_boutique ?? ''); ?>'; if(b) fd.append('boutique', b); }catch(_){ }

                                            btn.disabled = true;
                                            var endpoint = 'add_to_cart_ajax.php?boutique=<?php echo urlencode($nom_boutique ?? ''); ?>';
                                            fetch(endpoint, { method: 'POST', body: fd, credentials: 'same-origin' })
                                                .then(function(res){ return res.text(); })
                                                .then(function(txt){
                                                    var data = null;
                                                    try{ data = JSON.parse(txt); }catch(e){ data = { status: 'success', message: 'Produit ajouté au panier.' }; }
                                                    if(data && (data.status === 'success' || data.success === true)){
                                                        try{ if(typeof showToast === 'function') showToast('success', data.message || 'Produit ajouté au panier.'); }catch(e){}
                                                        try{ window.refreshMiniCart && window.refreshMiniCart(); }catch(e){}
                                                        try{ if(typeof updateCartCount === 'function') updateCartCount(); }catch(e){}
                                                        // mark as added to prevent duplicate clicks
                                                        btn.dataset.added = '1';
                                                        // close quickview if using magnific
                                                        if(window.jQuery && jQuery.magnificPopup){ jQuery.magnificPopup.close(); }
                                                        // fallback overlay
                                                        var overlay = root.closest('.quickview-fallback-overlay'); if(overlay) { overlay.remove(); document.body.style.overflow = ''; }
                                                    } else {
                                                        try{ if(typeof showToast === 'function') showToast('warning', (data && (data.message||data.error)) || 'Impossible d\'ajouter au panier.'); }catch(e){}
                                                    }
                                                })
                                                .catch(function(){ try{ if(typeof showToast === 'function') showToast('error','Erreur serveur.'); }catch(e){} })
                                                .finally(function(){ btn.disabled = false; });

                                        }catch(e){ console.warn('quickview add error', e); }
                                    });
                                }catch(e){ console.warn('attachQuickviewAdd', e); }
                            }

                            if(window.jQuery && jQuery.magnificPopup){
                                jQuery.magnificPopup.open({
                                    items: { src: '<div class="mfp-quickview">'+contentHtml+'</div>' },
                                    type: 'inline',
                                    closeBtnInside: true,
                                    callbacks: {
                                        open: function(){
                                            // init after popup DOM is in place
                                            var root = document.querySelector('.mfp-quickview');
                                            initQuickview(root);
                                        }
                                    }
                                });
                            } else {
                                // Fallback: create a simple overlay
                                var wrap = document.createElement('div');
                                wrap.className = 'quickview-fallback-overlay';
                                wrap.innerHTML = '<div class="quickview-fallback">'+contentHtml+'<button class="quickview-close">×</button></div>';
                                document.body.appendChild(wrap);
                                document.body.style.overflow = 'hidden';
                                var rootEl = wrap.querySelector('.quickview-fallback');
                                // initialize behaviors
                                initQuickview(rootEl);
                                wrap.querySelector('.quickview-close').addEventListener('click', function(){ document.body.removeChild(wrap); document.body.style.overflow = ''; });
                            }
                        } else {
                            // Fragment not found - open the product page in a new tab as fallback
                            window.open(href, '_blank');
                        }
                    }catch(err){
                        console.warn('Quickview parse error', err);
                        window.open(href, '_blank');
                    }
                })
                .catch(function(err){
                    console.warn('Quickview fetch error', err);
                    window.open(href, '_blank');
                });

        }catch(e){ console.error(e); }
    }, false);
})();
</script>



















































                            
                            <div class="tab tab-nav-boxed tab-nav-underline product-tabs">
                                <ul class="nav nav-tabs" role="tablist">
                                    <li class="nav-item">
                                        <a href="#product-tab-description" class="nav-link active">Détails</a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="#product-tab-specification" class="nav-link">Caractéristiques</a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="#product-tab-vendor" class="nav-link">Vendeur</a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="#product-tab-reviews" class="nav-link">Avis


                                         <?php if ($tot_rating > 0): ?>
                                      (<?php echo $tot_rating; ?>)</a>
                                       
                                         <?php endif; ?>
                                        </a>
                                    </li>
                                </ul>
                                <div class="tab-content">
                                    <div class="tab-pane active" id="product-tab-description">
                                        <div class="row mb-4">
                                            <div class="col-md-6 mb-5">
                                                <h4 class="title tab-pane-title font-weight-bold mb-2">Détails du produit</h4>
                                                <?php
                                                // Helper pour nettoyer le texte
                                                $clean = function($s){
                                                    if (empty($s)) return '';
                                                    $decoded = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                                                    $noTags = strip_tags($decoded);
                                                    $noTags = preg_replace('/[\t\r\n]+/', "\n", $noTags);
                                                    $noTags = preg_replace('/\s{2,}/', ' ', $noTags);
                                                    return trim($noTags);
                                                };

                                                // Construire une liste de points à afficher
                                                $bullets = [];
                                                $short = $clean($p_short_description ?? '');
                                                if ($short !== '') {
                                                    $lines = preg_split('/\n+/', $short);
                                                    foreach ($lines as $ln) { $t = trim($ln); if ($t !== '') $bullets[] = $t; }
                                                }
                                                if (empty($bullets)) {
                                                    $feat = $clean($p_feature ?? '');
                                                    if ($feat !== '') {
                                                        $parts = preg_split('/[,;]\s*/', $feat);
                                                        foreach ($parts as $pt) { $t = trim($pt); if ($t !== '') $bullets[] = $t; }
                                                    }
                                                }
                                                if (empty($bullets)) {
                                                    $desc = $clean($p_description ?? '');
                                                    if ($desc !== '') {
                                                        $sentences = preg_split('/(?<=[.?!])\s+/', $desc);
                                                        $count = 0;
                                                        foreach ($sentences as $s) { $t = trim($s); if ($t !== '') { $bullets[] = $t; $count++; } if ($count >= 3) break; }
                                                    }
                                                }

                                                if (!empty($bullets)) {
                                                    echo '<ul class="list-type-check">';
                                                    foreach ($bullets as $b) echo '<li>' . htmlspecialchars($b, ENT_QUOTES, 'UTF-8') . '</li>';
                                                    echo '</ul>';
                                                } else {
                                                    // fallback: full description (cleaned, no HTML)
                                                        $fullDesc = $clean($p_description ?? '');
                                                        // Normaliser pour détecter précisément les libellés 'Offre expirée' (avec ou sans emoji)
                                                        $comp = mb_strtolower(trim(preg_replace('/[^\p{L}\p{N}\s]/u', '', $fullDesc)));
                                                        $isExpiredLabel = ($comp === 'offre expiree' || $comp === 'offre expirée' || $comp === 'offre expire' || $comp === 'offre expiree');
                                                        if ($isExpiredLabel) {
                                                            // Ne rien afficher si la description indique uniquement que l'offre est expirée
                                                            echo '<p>Aucune description disponible.</p>';
                                                        } else {
                                                            if ($fullDesc !== '') echo '<p>' . nl2br(htmlspecialchars($fullDesc, ENT_QUOTES, 'UTF-8')) . '</p>';
                                                            else echo '<p>Aucune description disponible.</p>';
                                                        }
                                                }

                                                // Stock
                                                $stock = isset($p_qty) ? (int)$p_qty : null;
                                                if ($stock !== null) {
                                                    if ($stock > 0) {
                                                        echo '<p class="availability text-success">En stock: ' . $stock . ' disponibles</p>';
                                                    } else {
                                                        echo '<p class="availability text-danger">Rupture de stock</p>';
                                                    }
                                                }

                                                // Condition & retours
                                                if (!empty($p_condition)) echo '<p><strong>État:</strong> ' . htmlspecialchars($clean($p_condition), ENT_QUOTES, 'UTF-8') . '</p>';
                                                if (!empty($p_return_policy)) echo '<p><strong>Politique de retour:</strong> ' . nl2br(htmlspecialchars($clean($p_return_policy), ENT_QUOTES, 'UTF-8')) . '</p>';
                                                ?>
                                            </div>
                                            <style>
                                                /* Conteneur vidéo produit */
.product-video {
    max-width: 420px;
}

/* Image miniature vidéo */
.product-video-thumb {
    width: 100%;
    height: 230px;
    object-fit: cover;
    border-radius: 8px;
}

/* Bouton play centré */
.product-video .btn-play-video {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 52px;
    height: 52px;
    background-size: contain;
}

/* Taille de la popup Fancybox - Version compacte et responsive */
.fancybox-content {
    max-width: 560px !important;
    max-height: 315px !important;
    margin: 20px auto !important;
}

.fancybox-slide--video .fancybox-content {
    width: 560px !important;
    height: 315px !important;
}

.fancybox-container {
    z-index: 99999 !important;
}

/* Responsive pour tablettes */
@media (max-width: 768px) {
    .fancybox-content {
        max-width: 90vw !important;
        max-height: 50vh !important;
    }
    
    .fancybox-slide--video .fancybox-content {
        width: 90vw !important;
        height: auto !important;
        aspect-ratio: 16/9;
    }
}

/* Responsive pour mobiles */
@media (max-width: 480px) {
    .fancybox-content {
        max-width: 95vw !important;
        max-height: 45vh !important;
    }
    
    .fancybox-slide--video .fancybox-content {
        width: 95vw !important;
        height: auto !important;
    }
}

/* Style du player vidéo dans la popup */
.fancybox-content video {
    max-width: 100% !important;
    max-height: 100% !important;
    width: 100% !important;
    height: auto !important;
}

                                            </style>
                                            <div class="col-md-6 mb-5">
                                                <?php
                                                // Récupérer l'URL vidéo si elle existe pour ce produit.
                                                $p_video = '';
                                                try {
                                                    $prodId = intval($_REQUEST['id'] ?? $p_id ?? 0);
                                                    if ($prodId > 0) {
                                                        $stmt_video = $pdo->prepare("SELECT p_video FROM tbl_product WHERE p_id = ? LIMIT 1");
                                                        $stmt_video->execute([$prodId]);
                                                        $pv = $stmt_video->fetchColumn();
                                                        if (!empty($pv)) $p_video = $pv;
                                                    }
                                                } catch (Exception $e) {
                                                    $p_video = '';
                                                }

                                                // Afficher le bloc vidéo seulement si p_video existe
                                                if (!empty($p_video)):
                                                    // Utiliser la photo à la une si définie, sinon une vignette par défaut
                                                    $thumb = isset($p_featured_photo) && $p_featured_photo !== '' ? $p_featured_photo : 'assets/images/products/video-banner-610x300.jpg';
                                                ?>
                                                <div class="banner banner-video product-video br-xs product-video-compact">
                                                    <figure class="banner-media">
                                                        <a href="boutique/admin_fin/<?php echo htmlspecialchars($p_video, ENT_QUOTES, 'UTF-8'); ?>" class="video-link" data-fancybox>
                                                            <img src="boutique/admin_fin/assets/uploads/<?php echo htmlspecialchars($thumb, ENT_QUOTES, 'UTF-8'); ?>"
                                                                 alt="banner" class="img-fluid"
                                                                 style="background-color: #bebebe; border-radius: 12px;">
                                                        </a>
                                                        <a class="btn-play-video btn-iframe" href="boutique/admin_fin/<?php echo htmlspecialchars($p_video, ENT_QUOTES, 'UTF-8'); ?>"></a>
                                                    </figure>
                                                </div>
                                                <style>
                                                .product-video-compact {
                                                    max-width: 320px;
                                                    margin: 0 auto;
                                                }
                                                .product-video-compact .banner-media {
                                                    position: relative;
                                                    overflow: hidden;
                                                    border-radius: 12px;
                                                    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
                                                }
                                                .product-video-compact img {
                                                    width: 100%;
                                                    height: auto;
                                                    max-height: 200px;
                                                    object-fit: cover;
                                                    display: block;
                                                }
                                                .product-video-compact .btn-play-video {
                                                    width: 50px;
                                                    height: 50px;
                                                }
                                                @media (max-width: 768px) {
                                                    .product-video-compact {
                                                        max-width: 280px;
                                                    }
                                                    .product-video-compact img {
                                                        max-height: 180px;
                                                    }
                                                }
                                                @media (max-width: 480px) {
                                                    .product-video-compact {
                                                        max-width: 250px;
                                                    }
                                                    .product-video-compact img {
                                                        max-height: 160px;
                                                    }
                                                    .product-video-compact .btn-play-video {
                                                        width: 40px;
                                                        height: 40px;
                                                    }
                                                }
                                                </style>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="row cols-md-3">
                                            
                                                <?php
                                         $nom_boutique = $current_product['nom_boutique'];

// Récupérer l'ID du propriétaire à partir du nom de la boutique
$stmt_boutique = $pdo->prepare("SELECT id_proprietaire, id, nom_boutique, adress_physique, numero_telephone,type_boutique,description_boutique FROM tbl_boutiques WHERE nom_boutique = ?");
$stmt_boutique->execute([$nom_boutique]);
$boutique = $stmt_boutique->fetch(PDO::FETCH_ASSOC);
$id_boutique = $boutique ? $boutique['id'] : null;

                                                  $stmt = $pdo->prepare("
    SELECT policy_type, title, description 
    FROM tbl_boutique_policies 
    WHERE boutique_id = ?
");
$stmt->execute([$id_boutique]);
$policies = $stmt->fetchAll(PDO::FETCH_GROUP);
?>
            








<?php if (!empty($policies['delivery'])): ?>
    <?php $i = 1; foreach ($policies['delivery'] as $policy): ?>
        <div class="mb-3">
            <h5 class="sub-title font-weight-bold">
                <span class="mr-3"><?= $i ?>.</span>
                <?= htmlspecialchars($policy['title']) ?>
            </h5>
            <p class="detail pl-5"><?= nl2br(htmlspecialchars($policy['description'])) ?></p>
        </div>
    <?php $i++; endforeach; ?>
<?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="tab-pane" id="product-tab-specification">
                                        <ul class="list-none">
                                            <?php
                                            // Model (SKU)
                                            $sku = null;
                                            try {
                                                $s = $pdo->prepare("SELECT sku FROM tbl_product WHERE p_id = ? LIMIT 1");
                                                $s->execute([intval($_GET['id'] ?? 0)]);
                                                $sku = $s->fetchColumn();
                                            } catch (Exception $e) { $sku = null; }
                                            if (!empty($sku)) {
                                                echo '<li><label>Model</label><p>' . htmlspecialchars($sku) . '</p></li>';
                                            }

                                            // Colors
                                            $colorNames = [];
                                            if (!empty($color) && is_array($color)) {
                                                $placeholders = implode(',', array_fill(0, count($color), '?'));
                                                $q = $pdo->prepare("SELECT color_name FROM tbl_color WHERE color_id IN ($placeholders)");
                                                $q->execute($color);
                                                $colorNames = $q->fetchAll(PDO::FETCH_COLUMN);
                                            }
                                            if (!empty($colorNames)) {
                                                echo '<li><label>Color</label><p>' . htmlspecialchars(implode(', ', $colorNames)) . '</p></li>';
                                            }

                                            // Sizes
                                            $sizeNames = [];
                                            if (!empty($size) && is_array($size)) {
                                                $placeholders = implode(',', array_fill(0, count($size), '?'));
                                                $q = $pdo->prepare("SELECT size_name FROM tbl_size WHERE size_id IN ($placeholders)");
                                                $q->execute($size);
                                                $sizeNames = $q->fetchAll(PDO::FETCH_COLUMN);
                                            }
                                            if (!empty($sizeNames)) {
                                                echo '<li><label>Size</label><p>' . htmlspecialchars(implode(', ', $sizeNames)) . '</p></li>';
                                            }

                                            // Guarantee / Warranty: try to detect in p_feature
                                            $warranty = '';
                                            if (!empty($p_feature)) {
                                                if (preg_match('/(warranty|guarantee|garantie)[:\s-]*([^;\.\n]+)/i', $p_feature, $m)) {
                                                    $warranty = trim($m[2]);
                                                }
                                            }
                                            if ($warranty !== '') {
                                                echo '<li><label>Guarantee Time</label><p>' . htmlspecialchars($warranty) . '</p></li>';
                                            }
                                            ?>
                                        </ul>
                                    </div>
                                     <div class="tab-pane" id="product-tab-vendor">
                                        <div class="row mb-3">
                                            <div class="col-md-6 mb-4">
                                                <figure class="vendor-banner br-sm">
                                                    <?php // Slider : première image disponible
    $stmtSlider = $pdo->prepare("SELECT photo FROM tbl_slider WHERE nom_boutique = ? ORDER BY position ASC LIMIT 1");
    $stmtSlider->execute([$nom_boutique]);
    $slider = $stmtSlider->fetch(PDO::FETCH_ASSOC);
    $slider_photo = $slider['photo'] ?? 'assets/images/vendor/dokan/default.jpg';
?>
                                                    <img src="boutique/admin_fin/assets/uploads/<?= htmlspecialchars($nom_boutique) ?>/<?= htmlspecialchars($slider_photo) ?>"
                                                        alt=" Banner" width="610" height="295"
                                                        style="background-color: #353B55;" />
                                                </figure>
                                            </div>
                                            <div class="col-md-6 pl-2 pl-md-6 mb-4">
                                                <div class="vendor-user">
                                                    <?php
                                                    // Determine vendor logo: priority tbl_settings -> tbl_boutiques -> fallback
                                                    $vendor_logo = 'assets/images/products/vendor-logo.jpg';
                                                    $vendor_alt = htmlspecialchars($store_name ?? $nom_boutique ?? 'Boutique', ENT_QUOTES);
                                                    try {
                                                        $s = $pdo->prepare("SELECT logo FROM tbl_settings WHERE nom_boutique = ? LIMIT 1");
                                                        $s->execute([$nom_boutique]);
                                                        $setting_logo = $s->fetchColumn();
                                                        if (!empty($setting_logo)) {
                                                            
                                                            $vendor_logo = 'boutique/admin_fin/assets/uploads/logo/'. htmlspecialchars($nom_boutique, ENT_QUOTES, 'UTF-8') . '/' .  $setting_logo;
                                                        }
                                                    } catch (Exception $e) {
                                                        // ignore and fallback
                                                    }
                                                    // fallback to tbl_boutiques.logo if available
                                                    if (!empty($boutique['logo'])) {
                                                        $vendor_logo = 'assets/uploads/' . $boutique['logo'];
                                                    } elseif (!empty($store_logo)) {
                                                        $vendor_logo = 'assets/uploads/' . $store_logo;
                                                    }
                                                    ?>
                                                    <figure class="vendor-logo mr-4">
                                                        <a href="#"> 
                                                            <img src="<?php echo htmlspecialchars($vendor_logo, ENT_QUOTES); ?>"
                                                                 alt="<?php echo $vendor_alt; ?>" width="80" height="80" />
                                                        </a>
                                                    </figure>
                                                    <div>
                                                        <div class="vendor-name"><a href="#"><?= htmlspecialchars($store_name ?? $nom_boutique ?? 'Boutique', ENT_QUOTES) ?></a></div>
                                                        <?php
                                                        // Récupérer moyennes et nombre d'avis depuis tbl_boutique_reviews
                                                        $review_count = 0;
                                                        $average_global = 0.0;
                                                        $avg_feature = $avg_variety = $avg_flexibility = $avg_delivery = $avg_support = 0.0;
                                                        try {
                                                            if (!empty($id_boutique)) {
                                                                $q = $pdo->prepare("SELECT COUNT(*) AS cnt, AVG(average_rating) AS avg_rating, AVG(feature_rating) AS avg_feature, AVG(variety_rating) AS avg_variety, AVG(flexibility_rating) AS avg_flexibility, AVG(delivery_rating) AS avg_delivery, AVG(support_rating) AS avg_support FROM tbl_boutique_reviews WHERE boutique_id = ?");
                                                                $q->execute([$id_boutique]);
                                                                $r = $q->fetch(PDO::FETCH_ASSOC);
                                                                if ($r) {
                                                                    $review_count = (int)($r['cnt'] ?? 0);
                                                                    $average_global = $r['avg_rating'] !== null ? round((float)$r['avg_rating'],1) : 0.0;
                                                                    $avg_feature = $r['avg_feature'] !== null ? round((float)$r['avg_feature'],1) : 0.0;
                                                                    $avg_variety = $r['avg_variety'] !== null ? round((float)$r['avg_variety'],1) : 0.0;
                                                                    $avg_flexibility = $r['avg_flexibility'] !== null ? round((float)$r['avg_flexibility'],1) : 0.0;
                                                                    $avg_delivery = $r['avg_delivery'] !== null ? round((float)$r['avg_delivery'],1) : 0.0;
                                                                    $avg_support = $r['avg_support'] !== null ? round((float)$r['avg_support'],1) : 0.0;
                                                                }
                                                            }
                                                            if ($review_count === 0 && !empty($nom_boutique)) {
                                                                $q = $pdo->prepare("SELECT COUNT(*) AS cnt, AVG(average_rating) AS avg_rating, AVG(feature_rating) AS avg_feature, AVG(variety_rating) AS avg_variety, AVG(flexibility_rating) AS avg_flexibility, AVG(delivery_rating) AS avg_delivery, AVG(support_rating) AS avg_support FROM tbl_boutique_reviews WHERE nom_boutique = ? OR boutique = ? OR boutique_name = ?");
                                                                $q->execute([$nom_boutique, $nom_boutique, $nom_boutique]);
                                                                $r = $q->fetch(PDO::FETCH_ASSOC);
                                                                if ($r) {
                                                                    $review_count = (int)($r['cnt'] ?? 0);
                                                                    $average_global = $r['avg_rating'] !== null ? round((float)$r['avg_rating'],1) : $average_global;
                                                                    $avg_feature = $r['avg_feature'] !== null ? round((float)$r['avg_feature'],1) : $avg_feature;
                                                                    $avg_variety = $r['avg_variety'] !== null ? round((float)$r['avg_variety'],1) : $avg_variety;
                                                                    $avg_flexibility = $r['avg_flexibility'] !== null ? round((float)$r['avg_flexibility'],1) : $avg_flexibility;
                                                                    $avg_delivery = $r['avg_delivery'] !== null ? round((float)$r['avg_delivery'],1) : $avg_delivery;
                                                                    $avg_support = $r['avg_support'] !== null ? round((float)$r['avg_support'],1) : $avg_support;
                                                                }
                                                            }
                                                            if (empty($average_global) && ($avg_feature || $avg_variety || $avg_flexibility || $avg_delivery || $avg_support)) {
                                                                $average_global = round(($avg_feature + $avg_variety + $avg_flexibility + $avg_delivery + $avg_support) / 5, 1);
                                                            }
                                                            if ($average_global < 0) $average_global = 0.0;
                                                            if ($average_global > 5) $average_global = 5.0;
                                                        } catch (Exception $e) {
                                                            // ignore
                                                        }
                                                        ?>
                                                        <div class="ratings-container">
                                                            <div class="ratings-full">
                                                                <span class="ratings" style="width: <?= htmlspecialchars($average_global * 20, ENT_QUOTES) ?>%;"></span>
                                                                <span class="tooltiptext tooltip-top"><?php
                                                                    if ($review_count > 0) {
                                                                        echo 'Produit: '.htmlspecialchars($avg_feature).' • ';
                                                                        echo 'Variété: '.htmlspecialchars($avg_variety).' • ';
                                                                        echo 'Flexibilité: '.htmlspecialchars($avg_flexibility).' • ';
                                                                        echo 'Livraison: '.htmlspecialchars($avg_delivery).' • ';
                                                                        echo 'Support: '.htmlspecialchars($avg_support);
                                                                    } else {
                                                                        echo 'Aucun avis';
                                                                    }
                                                                ?></span>
                                                            </div>
                                                            <a href="#product-tab-reviews" class="rating-reviews"><?= ($review_count > 0) ? '('.$review_count.' Avis)' : '(Aucun avis)' ?></a>
                                                        
                                                                                                                </div>
                                                                                                                   <div class="badge badge-basic">
<div class="badges-container">

    <!-- Badge Vendeur Vérifié -->
    <div class="badge badge-verified" title="Boutique vérifiée par la plateforme">
        <svg viewBox="0 0 24 24" fill="none">
            <path d="M9 12l2 2 4-4"
                  stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="12" cy="12" r="9"
                    stroke="currentColor" stroke-width="2"/>
        </svg>
        <span>Vendeur Vérifié</span>
    </div>  

    <!-- Badge Black Elite -->
    <div class="badge badge-elite" title="Vendeur d’excellence – Black Elite">
        <svg viewBox="0 0 24 24" fill="none">
            <path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4H6z"
                  stroke="currentColor" stroke-width="2"/>
        </svg>
        <span>Black Elite</span>
    </div>

</div>
<style>/* =========================
   CONTAINER
========================= */
.badges-container {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

/* =========================
   BASE BADGE
========================= */
.badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border-radius: 999px;
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 0.3px;
    white-space: nowrap;
    user-select: none;
    transition: all 0.25s ease;
}

.badge svg {
    width: 16px;
    height: 16px;
}

/* Hover subtil */
.badge:hover {
    transform: translateY(-1px);
}

/* =========================
   VENDEUR VÉRIFIÉ
========================= */
.badge-verified {
    background: linear-gradient(135deg, #3b82f6, #2563eb);
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.35);
}

.badge-verified svg {
    background: rgba(255,255,255,0.2);
    border-radius: 50%;
    padding: 2px;
}

/* =========================
   BLACK ELITE
========================= */
.badge-elite {
    background: linear-gradient(145deg, #1f1f1f, #000000);
    color: #facc15;
    border: 1px solid rgba(255, 215, 0, 0.35);
    box-shadow: 0 6px 20px rgba(0,0,0,0.45);
}

.badge-elite:hover {
    box-shadow: 0 8px 25px rgba(251, 191, 36, 0.35);
}

/* =========================
   RESPONSIVE
========================= */
@media (max-width: 480px) {
    .badge {
        font-size: 12px;
        padding: 5px 12px;
    }

    .badge svg {
        width: 14px;
        height: 14px;
    }
}
</style>
  </div>


                                                    </div>
                                                </div>
                                                <ul class="vendor-info list-style-none">
                                                    <li class="store-name">
                                                        <label>Secteur:</label>
                                                        <span class="detail">
                                                            <?php
                                                            // Afficher le type de boutique (ex: 'boutique d\'habillement')
                                                            $type_name = 'Non spécifié';
                                                            try {
                                                                if (!empty($boutique['type_boutique'])) {
                                                                    $stmt_type = $pdo->prepare("SELECT type_boutique_nom FROM type_boutique WHERE id = ? LIMIT 1");
                                                                    $stmt_type->execute([$boutique['type_boutique']]);
                                                                    $res = $stmt_type->fetchColumn();
                                                                    if ($res) $type_name = $res;
                                                                }
                                                            } catch (Exception $e) {
                                                                // silence - fallback value will be used
                                                            }
                                                            echo htmlspecialchars($type_name, ENT_QUOTES, 'UTF-8');
                                                            ?>
                                                        </span>
                                                    </li>
                                                    <li class="store-address">
                                                        <label>Localisation:</label>
                                                        <span class="detail"><?php echo nl2br(htmlspecialchars($boutique['adress_physique'] ?? '', ENT_QUOTES, 'UTF-8')); ?></span>
                                                    </li>
                                                    <?php
                                                    // Affiche le bouton de contact uniquement si l'utilisateur est connecté
                                                    // et n'est pas le propriétaire de la boutique.
                                                    if (isset($_SESSION['customer']['cust_id'])):
                                                        $cust_id = $_SESSION['customer']['cust_id'];
                                                        $owner_id = $boutique['id_proprietaire'] ?? null;
                                                        if ($owner_id === null || $cust_id != $owner_id):
                                                            // Utiliser l'id de la boutique comme paramètre `send`
                                                    ?>
                                                     <li class="store-address">
    <label>Discussion :</label>
    <span class="detail">
        <a href="contact_vendeur.php?id=<?php echo urlencode($boutique['id'] ?? ''); ?>" 
           class="btn-contact-premium">
            <span class="btn-icon-wrapper">
                <i class="far fa-comment-dots"></i>
            </span>
            <span class="btn-text">Discuter</span>
            <span class="btn-shine"></span>
        </a>
    </span>
</li>



                                                            
                                                            <style>
                                                            .btn-contact-premium {
                                                                position: relative;
                                                                display: inline-flex;
                                                                align-items: center;
                                                                gap: 6px;
                                                                padding: 8px 16px;
                                                                background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 50%, #d946ef 100%);
                                                                color: #fff;
                                                                font-weight: 600;
                                                                font-size: 13px;
                                                                text-decoration: none;
                                                                border-radius: 8px;
                                                                box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
                                                                overflow: hidden;
                                                                transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
                                                                border: 1.5px solid rgba(255, 255, 255, 0.25);
                                                                letter-spacing: 0.2px;
                                                            }
                                                            
                                                            .btn-contact-premium:hover {
                                                                transform: translateY(-1px) scale(1.02);
                                                                box-shadow: 0 8px 25px rgba(99, 102, 241, 0.4);
                                                                border-color: rgba(255, 255, 255, 0.45);
                                                                background: linear-gradient(135deg, #7c3aed 0%, #a855f7 50%, #ec4899 100%);
                                                            }
                                                            
                                                            .btn-contact-premium:active {
                                                                transform: translateY(0) scale(0.98);
                                                                box-shadow: 0 2px 10px rgba(99, 102, 241, 0.3);
                                                            }
                                                            
                                                            .btn-icon-wrapper {
                                                                display: flex;
                                                                align-items: center;
                                                                justify-content: center;
                                                                width: 24px;
                                                                height: 24px;
                                                                background: rgba(255, 255, 255, 0.18);
                                                                border-radius: 6px;
                                                                backdrop-filter: blur(8px);
                                                                transition: all 0.25s ease;
                                                            }
                                                            
                                                            .btn-icon-wrapper i {
                                                                font-size: 13px;
                                                                color: #fff;
                                                            }
                                                            
                                                            .btn-contact-premium:hover .btn-icon-wrapper {
                                                                background: rgba(255, 255, 255, 0.28);
                                                                transform: rotate(8deg) scale(1.08);
                                                            }
                                                            
                                                            .btn-text {
                                                                font-weight: 600;
                                                                position: relative;
                                                                z-index: 2;
                                                                white-space: nowrap;
                                                            }
                                                            
                                                            .btn-shine {
                                                                position: absolute;
                                                                top: -50%;
                                                                left: -100%;
                                                                width: 100%;
                                                                height: 200%;
                                                                background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.25), transparent);
                                                                transform: skewX(-15deg);
                                                                transition: left 0.6s ease;
                                                            }
                                                            
                                                            .btn-contact-premium:hover .btn-shine {
                                                                left: 200%;
                                                            }
                                                            
                                                            /* Effet de pulsation optimisé */
                                                            @keyframes pulse-ring {
                                                                0% {
                                                                    box-shadow: 0 0 0 0 rgba(99, 102, 241, 0.5);
                                                                }
                                                                70% {
                                                                    box-shadow: 0 0 0 6px rgba(99, 102, 241, 0);
                                                                }
                                                                100% {
                                                                    box-shadow: 0 0 0 0 rgba(99, 102, 241, 0);
                                                                }
                                                            }
                                                            
                                                            .btn-contact-premium::before {
                                                                content: '';
                                                                position: absolute;
                                                                inset: -1.5px;
                                                                border-radius: 8px;
                                                                background: linear-gradient(135deg, #6366f1, #8b5cf6);
                                                                z-index: -1;
                                                                animation: pulse-ring 2.5s infinite;
                                                            }
                                                            
                                                            /* Responsive tablette */
                                                            @media (max-width: 768px) {
                                                                .btn-contact-premium {
                                                                    padding: 7px 14px;
                                                                    font-size: 12px;
                                                                    gap: 5px;
                                                                    border-radius: 7px;
                                                                }
                                                                
                                                                .btn-icon-wrapper {
                                                                    width: 22px;
                                                                    height: 22px;
                                                                }
                                                                
                                                                .btn-icon-wrapper i {
                                                                    font-size: 12px;
                                                                }
                                                            }
                                                            
                                                            /* Responsive mobile */
                                                            @media (max-width: 576px) {
                                                                .btn-contact-premium {
                                                                    padding: 6px 12px;
                                                                    font-size: 11px;
                                                                    gap: 4px;
                                                                }
                                                                
                                                                .btn-text {
                                                                    font-size: 11px;
                                                                }
                                                                
                                                                .btn-icon-wrapper {
                                                                    width: 20px;
                                                                    height: 20px;
                                                                }
                                                                
                                                                .btn-icon-wrapper i {
                                                                    font-size: 11px;
                                                                }
                                                            }
                                                            
                                                            /* Très petits écrans */
                                                            @media (max-width: 400px) {
                                                                .btn-contact-premium {
                                                                    padding: 9px;
                                                                    border-radius: 50%;
                                                                    width: 38px;
                                                                    height: 38px;
                                                                    justify-content: center;
                                                                    gap: 0;
                                                                }
                                                                
                                                                .btn-text {
                                                                    display: none;
                                                                }
                                                                
                                                                .btn-icon-wrapper {
                                                                    background: transparent;
                                                                    width: auto;
                                                                    height: auto;
                                                                }
                                                                
                                                                .btn-icon-wrapper i {
                                                                    font-size: 15px;
                                                                }
                                                            }
                                                            </style>
                                                    <?php
                                                        endif;
                                                    else:
                                                        // Utilisateur non connecté -> inviter à se connecter pour discuter
                                                    ?>
                                                        <a href="login.php" class="btn-ultra btn-secondary">Connectez-vous pour discuter avec le vendeur</a>
                                                    <?php endif; ?>
                                                   
                                                </ul>
                                                <a href="boutique.php?id=<?php echo urlencode($id_boutique ?? ($boutique['id'] ?? '')); ?>"
                                                    class="btn btn-dark btn-link btn-underline btn-icon-right">Découvrir la boutique<i class="w-icon-long-arrow-right"></i></a>
                                            </div>
                                        </div>
                                        <p class="mb-5">
                                            <?php echo nl2br(htmlspecialchars($boutique['description_boutique'] ?? '', ENT_QUOTES, 'UTF-8')); ?>
                                        </p>
                                        
                                    </div>
                                    <div class="tab-pane" id="product-tab-reviews">
                                        <div class="row mb-4">
                                            <div class="col-xl-4 col-lg-5 mb-4">


















                                            

                                              <?php
$current_product_id = intval($_GET['id'] ?? 0);

// Requête pour récupérer les données des évaluations
$query = $pdo->prepare("SELECT 
  COUNT(*) AS total_ratings, 
  AVG(rating) AS average_rating,
  SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) AS count_1,
  SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) AS count_2,
  SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) AS count_3,
  SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) AS count_4,
  SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) AS count_5
  FROM tbl_rating WHERE p_id = ?");
$query->execute([$current_product_id]);
$ratings_data = $query->fetch();

// Initialiser les données
$total_ratings = $ratings_data['total_ratings'] ?? 0;
$average_rating = $ratings_data['average_rating'] ?? 0;
$count_1 = $ratings_data['count_1'] ?? 0;
$count_2 = $ratings_data['count_2'] ?? 0;
$count_3 = $ratings_data['count_3'] ?? 0;
$count_4 = $ratings_data['count_4'] ?? 0;
$count_5 = $ratings_data['count_5'] ?? 0;

$percentage_1 = ($total_ratings > 0) ? ($count_1 / $total_ratings) * 100 : 0;
$percentage_2 = ($total_ratings > 0) ? ($count_2 / $total_ratings) * 100 : 0;
$percentage_3 = ($total_ratings > 0) ? ($count_3 / $total_ratings) * 100 : 0;
$percentage_4 = ($total_ratings > 0) ? ($count_4 / $total_ratings) * 100 : 0;
$percentage_5 = ($total_ratings > 0) ? ($count_5 / $total_ratings) * 100 : 0;

$average_rating = round((float)$average_rating, 1);
?>

<div class="ratings-wrapper">
    <div class="avg-rating-container">
        <h4 class="avg-mark font-weight-bolder ls-50"><?= $average_rating ?></h4>
        <div class="avg-rating">
            <p class="text-dark mb-1">Note moyenne</p>
            <div class="ratings-container">
                <div class="ratings-full">
                    <span class="ratings" style="width: <?= ($average_rating / 5) * 100 ?>%;"></span>
                    <span class="tooltiptext tooltip-top"></span>
                </div>
                <a href="#" class="rating-reviews">(<?= $total_ratings ?> Avis)</a>
            </div>
        </div>
    </div>

    <div class="ratings-value d-flex align-items-center text-dark ls-25">
        <?php
        $recommended = $count_4 + $count_5; // Rating 4 & 5 = recommended
        $recommended_percentage = ($total_ratings > 0) ? ($recommended / $total_ratings) * 100 : 0;
        ?>
        <span class="text-dark font-weight-bold"><?= round($recommended_percentage, 1) ?>%</span> Recommandé
        <span class="count">(<?= $recommended ?> of <?= $total_ratings ?>)</span>
    </div>

    <div class="ratings-list">
        <?php
        // On boucle de 5 à 1 pour les étoiles
        foreach ([5,4,3,2,1] as $star) {
            $percentage = ${"percentage_$star"} ?? 0;
            echo '<div class="ratings-container">';
            echo '<div class="ratings-full"><span class="ratings" style="width: '.$percentage.'%;"></span><span class="tooltiptext tooltip-top"></span></div>';
            echo '<div class="progress-bar progress-bar-sm"><span></span></div>';
            echo '<div class="progress-value"><mark>'.round($percentage,1).'%</mark></div>';
            echo '</div>';
        }
        ?>
    </div>
</div> 















                                            </div>
                                            <div class="col-xl-8 col-lg-7 mb-4">



<?php
$is_logged_in = isset($_SESSION['customer']['cust_id']);
$can_review = false;
$has_reviewed = false;
$product_id = $_GET['id'] ?? 0;
$existing_review = null;

if ($is_logged_in) {
    $cust_id = $_SESSION['customer']['cust_id'];

    // Vérifie si le client a acheté le produit
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM tbl_order o
        JOIN tbl_payment_boutique p ON o.payment_id = p.payment_id
        WHERE o.product_id = ? AND p.customer_id = ? AND p.payment_status = 'terminer'
    ");
    $stmt->execute([$product_id, $cust_id]);
    $has_purchased = $stmt->fetchColumn();

    // Vérifie si le client a déjà posté un avis
    $stmt = $pdo->prepare("SELECT * FROM tbl_rating WHERE p_id=? AND cust_id=?");
    $stmt->execute([$product_id, $cust_id]);
    $existing_review = $stmt->fetch(PDO::FETCH_ASSOC);
    $has_reviewed = $existing_review ? true : false;

    if ($has_purchased > 0) $can_review = true;
}
?>

<div class="review-section mt-5">
   

    <?php if(!$is_logged_in): ?>
        <div class="alert alert-warning shadow-sm">
            🔒 <a href="login.php" class="text-primary fw-bold">Connectez-vous</a> pour laisser un avis.
        </div>
    <?php elseif(!$can_review): ?>
        <div class="alert alert-info shadow-sm">
            🛍️ Vous devez avoir acheté ce produit pour publier un avis.
        </div>
    <?php elseif($has_reviewed): ?>
        <div class="alert alert-secondary shadow-sm d-flex justify-content-between align-items-center">
            <span>✅ Vous avez déjà donné votre avis sur ce produit.</span>
            <div>
                <button class="btn btn-sm btn-outline-primary me-2" id="editReviewBtn">✏️ Modifier</button>
                <button class="btn btn-sm btn-outline-danger" id="deleteReviewBtn">🗑️ Supprimer</button>
            </div>
        </div>

        <!-- Formulaire modification -->
        <div id="editReviewForm" class="bg-light p-4 rounded shadow-sm mt-3" style="display:none;">
            <h5 class="fw-bold mb-3">Modifier votre avis</h5>
            <div id="reviewMessage"></div>
            <form id="reviewForm" enctype="multipart/form-data">
                <input type="hidden" name="review_id" value="<?= $existing_review['rt_id'] ?>">
                <input type="hidden" name="product_id" value="<?= htmlspecialchars($product_id) ?>">

                <div class="mb-3">
                    <label class="form-label fw-bold">Votre note :</label>
                    <select name="rating" class="form-select" required>
                        <option value="">Choisissez une note…</option>
                        <?php for($i=5;$i>=1;$i--): ?>
                            <option value="<?= $i ?>" <?= $existing_review['rating']==$i ? 'selected' : '' ?>>
                                <?= str_repeat('⭐',$i) ?> <?= ['','Très mauvais','Mauvais','Moyen','Bon','Excellent'][$i] ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Votre commentaire :</label>
                    <textarea name="review_text" rows="4" class="form-control" required><?= htmlspecialchars($existing_review['comment'] ?? '') ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Vos images (max 2) :</label>
                    <input type="file" id="reviewImages" accept="image/*" class="form-control" multiple>
                    <div id="previewImages" class="mt-2 d-flex gap-2 flex-wrap">
                        <?php
                        if(!empty($existing_review['images'])){
                            $images = json_decode($existing_review['images'], true);
                            foreach($images as $img): ?>
                                <div class="position-relative existing-image" data-src="<?= $img ?>">
                                    <img src="<?= $img ?>" style="width:80px;height:80px;object-fit:cover;border-radius:8px;border:1px solid #ddd;">
                                    <button type="button" class="btn-close position-absolute top-0 end-0 remove-existing-image"></button>
                                </div>
                        <?php endforeach; } ?>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">💾 Mettre à jour</button>
                <button type="button" id="cancelEdit" class="btn btn-secondary ms-2">Annuler</button>
            </form>
        </div>

    <?php else: ?>
        <!-- Nouveau avis -->
        <div class="review-form-wrapper bg-light p-4 rounded shadow-sm">
            <h4 class="fw-bold mb-3">Donnez votre avis</h4>
            <div id="reviewMessage"></div>
            <form id="reviewForm" enctype="multipart/form-data">
                <input type="hidden" name="product_id" value="<?= htmlspecialchars($product_id) ?>">

                <div class="mb-3">
                    <label class="form-label fw-bold">Votre note :</label>
                    <select name="rating" class="form-select" required>
                        <option value="">Choisissez une note…</option>
                        <?php for($i=5;$i>=1;$i--): ?>
                            <option value="<?= $i ?>"><?= str_repeat('⭐',$i) ?> <?= ['','Très mauvais','Mauvais','Moyen','Bon','Excellent'][$i] ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Votre commentaire :</label>
                    <textarea name="review_text" rows="4" class="form-control" required placeholder="Partagez votre expérience..."></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Ajouter des images (max 2) :</label>
                    <input type="file" id="reviewImages" accept="image/*" class="form-control" multiple>
                    <div id="previewImages" class="mt-2 d-flex gap-2 flex-wrap"></div>
                </div>

                <button type="submit" class="btn btn-success px-4">🚀 Publier mon avis</button>
            </form>
        </div>
    <?php endif; ?>
</div>



<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(function(){
    const MAX_IMAGES = 2;
    let selectedFiles = [];

    function showMessage(msg, type='success'){
        $('#reviewMessage').html(`<div class="alert alert-${type} alert-dismissible fade show">${msg}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`);
        setTimeout(()=>$('.alert').alert('close'),4000);
    }

    $('#reviewImages').on('change', function(){
        const newFiles = Array.from(this.files);
        if(selectedFiles.length + newFiles.length > MAX_IMAGES){
            showMessage('⚠️ Maximum 2 images.', 'warning'); this.value=''; return;
        }
        selectedFiles = selectedFiles.concat(newFiles);
        renderPreview(); this.value='';
    });

    function renderPreview(){
        const preview = $('#previewImages'); preview.empty();
        selectedFiles.forEach((file,i)=>{
            const reader = new FileReader();
            reader.onload = e=>{
                preview.append(`<div class="position-relative">
                    <img src="${e.target.result}" style="width:80px;height:80px;">
                    <button type="button" class="btn-close position-absolute top-0 end-0 remove-new" data-index="${i}"></button>
                </div>`);
            }; reader.readAsDataURL(file);
        });
    }

    $(document).on('click','.remove-new', function(){
        const idx = $(this).data('index'); selectedFiles.splice(idx,1); renderPreview();
    });
    $(document).on('click','.remove-existing-image', function(){ $(this).parent().remove(); });

    $('#reviewForm').on('submit', function(e){
        e.preventDefault();
        const formData = new FormData(this);
        selectedFiles.forEach(f=>formData.append('images[]', f));
        let existingImages = [];
        $('.existing-image').each(function(){ existingImages.push($(this).data('src')); });
        formData.append('existing_images', JSON.stringify(existingImages));

        $.ajax({
            url:'ajax_submit_review.php', type:'POST', data:formData,
            processData:false, contentType:false,
            beforeSend:()=>$('button[type=submit]').prop('disabled',true).text('⏳ Envoi...'),
            success:function(resp){
                const data=typeof resp==='string'?JSON.parse(resp):resp;
                if(data.success){ showMessage(data.message,'success'); setTimeout(()=>location.reload(),1500);}
                else showMessage(data.error || '❌ Erreur', 'danger');
            },
            error:()=>showMessage('❌ Erreur serveur','danger'),
            complete:()=>$('button[type=submit]').prop('disabled',false).text('🚀 Publier mon avis')
        });
    });

    $('#deleteReviewBtn').on('click', function(){
        if(!confirm('Voulez-vous vraiment supprimer votre avis ?')) return;
        $.post('ajax_delete_review.php',{product_id: <?= $product_id ?>}, function(resp){
            const data = typeof resp==='string'?JSON.parse(resp):resp;
            if(data.success){ showMessage('🗑️ Avis supprimé','success'); setTimeout(()=>location.reload(),1500);}
            else showMessage(data.error || '❌ Erreur', 'danger');
        });
    });

    $('#editReviewBtn').on('click', ()=>$('#editReviewForm').slideDown());
    $('#cancelEdit').on('click', ()=>$('#editReviewForm').slideUp());
});
</script>

<style>
/* Messages */
#reviewMessage .alert {
    font-weight: 500;
    font-size: 0.95rem;
    border-radius: 10px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.15);
}

/* Boutons premium */
.btn-outline-primary:hover, .btn-outline-danger:hover {
    transform: scale(1.05);
    transition: 0.2s;
}

#reviewForm button {
    border-radius: 6px;
    font-weight: 600;
    box-shadow: 0 2px 5px rgba(0,0,0,0.2);
}

/* Images review */
.review-img {
    width: 80px;
    height: 80px;
    object-fit: cover;
    border-radius: 8px;
    border: 1px solid #ddd;
    transition: transform 0.2s, box-shadow 0.2s;
}

.review-img:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 15px rgba(0,0,0,0.25);
}
</style>


























































                                            </div>
                                        </div>






















<?php $product_id = $_GET['id'] ?? 0; ?>

<div class="tab tab-nav-boxed tab-nav-outline tab-nav-center">
    <ul class="nav nav-tabs" role="tablist">
        <li class="nav-item"><a href="#show-all" class="nav-link active" data-filter="all" data-bs-toggle="tab">Afficher tout</a></li>
        <li class="nav-item"><a href="#helpful-positive" class="nav-link" data-filter="positive" data-bs-toggle="tab">Le plus utile Positif</a></li>
        <li class="nav-item"><a href="#helpful-negative" class="nav-link" data-filter="negative" data-bs-toggle="tab">Le plus utile Négatif</a></li>
        <li class="nav-item"><a href="#highest-rating" class="nav-link" data-filter="highest" data-bs-toggle="tab">Note la plus élevée</a></li>
        <li class="nav-item"><a href="#lowest-rating" class="nav-link" data-filter="lowest" data-bs-toggle="tab">Note la plus basse</a></li>
    </ul>

    <div class="tab-content" id="review-tabs-content">
        <div class="tab-pane fade show active" id="show-all">
            <ul class="comments list-style-none" id="reviews-all"></ul>
        </div>
        <div class="tab-pane fade" id="helpful-positive">
            <ul class="comments list-style-none" id="reviews-positive"></ul>
        </div>
        <div class="tab-pane fade" id="helpful-negative">
            <ul class="comments list-style-none" id="reviews-negative"></ul>
        </div>
        <div class="tab-pane fade" id="highest-rating">
            <ul class="comments list-style-none" id="reviews-highest"></ul>
        </div>
        <div class="tab-pane fade" id="lowest-rating">
            <ul class="comments list-style-none" id="reviews-lowest"></ul>
        </div>
    </div>
</div>



<script>
$(document).ready(function () {
    const productId = <?= intval($_GET['id'] ?? 0) ?>;

    // Charger par défaut "Afficher tout"
    loadReviews('all', '#reviews-all');

    // Quand on clique sur un onglet
    $('.nav-link').on('click', function (e) {
        e.preventDefault();
        const filter = $(this).data('filter');
        const targetList = '#reviews-' + filter;
        loadReviews(filter, targetList);
    });

    function loadReviews(filter, targetList) {
        $.ajax({
            url: 'ajax_load_reviews_.php',
            type: 'GET',
            data: { product_id: productId, filter: filter },
            beforeSend: function () {
                $(targetList).html('<li class="text-center py-3">Chargement des avis...</li>');
            },
            success: function (response) {
                $(targetList).html(response);
            },
            error: function () {
                $(targetList).html('<li class="text-center text-danger py-3">Erreur de chargement des avis.</li>');
            }
        });
    }
});
</script>

<style>
.vote-btn { cursor: pointer; transition: all .3s; text-decoration: none; border-radius: 8px; }
.vote-btn.active-vote { background-color: #007bff !important; color: #fff !important; font-weight: 600; }
.comment-avatar img, .review-images img { object-fit: cover; border-radius: 8px; }
.alert-success { background: #28a745; color: #fff; }
.alert-danger { background: #dc3545; color: #fff; }
.alert-warning { background: #ffc107; color: #000; }
</style>


<style>
.vote-btn { cursor: pointer; transition: color .3s; text-decoration: none; }
.vote-btn.active-vote { color: #007bff; font-weight: 600; }
.alert-success { background: #28a745; color: #fff; }
.alert-danger { background: #dc3545; color: #fff; }
.alert-warning { background: #ffc107; color: #000; }
.comment-avatar img { object-fit: cover; }
.comment-content p { margin-bottom: 0.5rem; }
.review-images img { object-fit: cover; }

@keyframes votePop {
    0% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.4); opacity: 0.7; }
    100% { transform: scale(1); opacity: 1; }
}

.vote-btn.animate {
    animation: votePop 0.4s ease;
}

</style>



<script>
$(document).on('click', '.vote-btn', function (e) {
    e.preventDefault();

    const btn = $(this);
    const comment = btn.closest('.comment');
    const rtId = comment.data('rt-id');
    const voteType = btn.data('vote');

    $.ajax({
        url: 'ajax_vote.php',
        method: 'POST',
        data: { rt_id: rtId, vote_type: voteType },
        dataType: 'json',
        success: function (res) {
            if (res.error === 'not_logged_in') {
                showVoteNotification('🔒 Veuillez vous connecter pour voter.', 'warning');
                return;
            }
            if (res.success) {
                comment.find('.like-count').text(res.likes);
                comment.find('.dislike-count').text(res.dislikes);

                // Réinitialiser les couleurs
                comment.find('.vote-btn').removeClass('text-primary').addClass('text-dark');

                // Appliquer la couleur bleue au bouton actif
                if (res.user_vote === voteType) {
                    btn.removeClass('text-dark').addClass('text-primary');

                    // Ajouter l'animation
                    btn.addClass('animate');
                    setTimeout(() => btn.removeClass('animate'), 400); // retirer après animation
                }
            }
        },
        error: function () {
            showVoteNotification('❌ Erreur réseau. Veuillez réessayer.', 'error');
        }
    });
});

// Fonction de notification stylisée pour les votes
function showVoteNotification(message, type = 'info') {
    // Créer le conteneur s'il n'existe pas
    let container = document.getElementById('vote-notifications');
    if (!container) {
        container = document.createElement('div');
        container.id = 'vote-notifications';
        container.style.cssText = 'position: fixed; top: 80px; right: 20px; z-index: 999999; display: flex; flex-direction: column; gap: 12px;';
        document.body.appendChild(container);
    }
    
    // Créer la notification
    const notification = document.createElement('div');
    notification.className = `vote-notification vote-notification-${type}`;
    
    const iconMap = {
        warning: '<i class="fas fa-exclamation-triangle"></i>',
        error: '<i class="fas fa-times-circle"></i>',
        success: '<i class="fas fa-check-circle"></i>',
        info: '<i class="fas fa-info-circle"></i>'
    };
    
    notification.innerHTML = `
        ${iconMap[type] || iconMap.info}
        <span class="vote-notification-message">${message}</span>
        <button class="vote-notification-close" onclick="this.parentElement.remove()">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    container.appendChild(notification);
    
    // Animation d'entrée
    setTimeout(() => notification.classList.add('vote-notification-show'), 10);
    
    // Auto-suppression après 5 secondes
    setTimeout(() => {
        notification.classList.remove('vote-notification-show');
        setTimeout(() => notification.remove(), 300);
    }, 5000);
}
</script>

<style>
.vote-notification {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px 20px;
    border-radius: 12px;
    color: #fff;
    font-weight: 500;
    font-size: 14px;
    min-width: 320px;
    max-width: 450px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
    transform: translateX(120%);
    opacity: 0;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.vote-notification::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    height: 100%;
    width: 4px;
    background: rgba(255, 255, 255, 0.5);
}

.vote-notification-show {
    transform: translateX(0);
    opacity: 1;
}

.vote-notification i {
    font-size: 20px;
    flex-shrink: 0;
}

.vote-notification-message {
    flex: 1;
    line-height: 1.4;
}

.vote-notification-close {
    background: rgba(255, 255, 255, 0.15);
    border: none;
    color: #fff;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
    flex-shrink: 0;
}

.vote-notification-close:hover {
    background: rgba(255, 255, 255, 0.25);
    transform: rotate(90deg);
}

.vote-notification-close i {
    font-size: 12px;
}

/* Types de notifications */
.vote-notification-warning {
    background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
}

.vote-notification-error {
    background: linear-gradient(135deg, #f44336 0%, #d32f2f 100%);
}

.vote-notification-success {
    background: linear-gradient(135deg, #4caf50 0%, #388e3c 100%);
}

.vote-notification-info {
    background: linear-gradient(135deg, #2196f3 0%, #1976d2 100%);
}

/* Animation de progression */
.vote-notification::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    height: 3px;
    width: 100%;
    background: rgba(255, 255, 255, 0.4);
    transform-origin: left;
    animation: progress 5s linear;
}

@keyframes progress {
    from { transform: scaleX(1); }
    to { transform: scaleX(0); }
}

/* Responsive */
@media (max-width: 576px) {
    .vote-notification {
        min-width: 280px;
        max-width: calc(100vw - 40px);
        padding: 14px 16px;
        font-size: 13px;
    }
    
    .vote-notification i {
        font-size: 18px;
    }
}

@media (max-width: 400px) {
    #vote-notifications {
        right: 10px !important;
        left: 10px !important;
        top: 70px !important;
    }
    
    .vote-notification {
        min-width: auto;
    }
}
</style>








                                    </div>
                                </div>
                            </div>



                         <?php
// 🔹 Produit courant

$current_product_id = intval($_GET['id'] ?? 0);

// Récupérer le produit courant
$stmt = $pdo->prepare("SELECT p_id, nom_boutique FROM tbl_product WHERE p_id = ?");
$stmt->execute([$current_product_id]);
$current_product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$current_product) {
    echo "<p>Produit introuvable.</p>";
    return;
}

$nom_boutique = $current_product['nom_boutique'];

// Récupérer l'ID du propriétaire à partir du nom de la boutique
 $stmt_boutique = $pdo->prepare("SELECT id_proprietaire, id, nom_boutique, adress_physique, numero_telephone FROM tbl_boutiques WHERE nom_boutique = ?");
 $stmt_boutique->execute([$nom_boutique]);
 $boutique = $stmt_boutique->fetch(PDO::FETCH_ASSOC);

if ($boutique) {
    $id_proprietaire = $boutique['id_proprietaire'];
    $nom_boutique = $boutique['nom_boutique']; // au cas où tu veux confirmer le nom
    $id_boutique = $boutique['id'];
    // Maintenant tu peux utiliser $id_proprietaire pour récupérer les produits de ce fournisseur
} else {
    echo "<p>Boutique introuvable.</p>";
    return;
}

// Exemple : récupérer les autres produits de ce fournisseur
$stmt_products = $pdo->prepare("SELECT * FROM tbl_product WHERE nom_boutique = ? AND p_id != ? AND p_is_active = 1 LIMIT 10");
$stmt_products->execute([$nom_boutique, $current_product_id]);
$products = $stmt_products->fetchAll(PDO::FETCH_ASSOC);



$stmt = $pdo->prepare("
    SELECT 
        p.p_id, 
        p.p_name, 
        p.p_current_price, 
        p.p_old_price, 
        p.p_featured_photo,
        IFNULL(AVG(r.rating),0) AS avg_rating,
        COUNT(r.rt_id) AS total_reviews,
        IFNULL(ae.views,0) AS views
    FROM tbl_product p
    LEFT JOIN tbl_rating r ON p.p_id = r.p_id
    LEFT JOIN (
        SELECT p_id, COUNT(*) AS views
        FROM tbl_analytics_events
        WHERE event_type = 'view' OR event_type = 'pageview' OR (event_type IS NULL AND page LIKE '%product%')
        GROUP BY p_id
    ) ae ON ae.p_id = p.p_id
    WHERE p.nom_boutique = ? AND p.p_id != ? AND p.p_is_active = 1
    GROUP BY p.p_id
    ORDER BY views DESC, avg_rating DESC, p.p_total_view DESC
    LIMIT 12
");
$stmt->execute([$nom_boutique, $current_product_id]);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<section class="vendor-product-section">
    <div class="title-link-wrapper mb-4">
        <h4 class="title text-left">Plus de produits de ce fournisseur</h4>
        <a href="boutique.php?id=<?php echo urlencode($id_boutique); ?>" class="btn btn-dark btn-link btn-slide-right btn-icon-right">
            Plus de produits <i class="w-icon-long-arrow-right"></i>
        </a>
    </div>

    <div class="swiper-container swiper-theme" data-swiper-options='{
        "spaceBetween": 20,
        "slidesPerView": 2,
        "breakpoints": {
            "576": {"slidesPerView": 3},
            "768": {"slidesPerView": 4},
            "992": {"slidesPerView": 3}
        }
    }'>
        <div class="swiper-wrapper row cols-lg-3 cols-md-4 cols-sm-3 cols-2" id="vendor-products-wrapper">
            <?php foreach ($products as $product): 
                $rating_percent = $product['avg_rating'] * 20;
            ?>
            <div class="swiper-slide product" data-id="<?php echo $product['p_id']; ?>">
                <figure class="product-media">
                    <a href="cart.php?id=<?php echo $product['p_id']; ?>">
                        <img src="boutique/admin_fin/assets/uploads/<?php echo htmlspecialchars($product['p_featured_photo']); ?>" 
                             alt="<?php echo htmlspecialchars($product['p_name']); ?>" width="300" height="338" />
                    </a>
                    <div class="product-action-vertical">
                        <a href="#" class="btn-product-icon btn-cart w-icon-cart" title="Ajouter au panier"></a>
                        <a href="#" class="btn-product-icon btn-wishlist w-icon-heart" title="Add to wishlist"></a>
                        <a href="#" class="btn-product-icon btn-compare w-icon-compare" title="Add to Compare"></a>
                    </div>
                    <div class="product-action">
                        <a href="product.php?id=<?php echo $product['p_id']; ?>" class="btn-product btn-quickview" data-product-id="<?php echo $product['p_id']; ?>" title="Aperçu">Aperçu</a>
                    </div>
                </figure>
                <div class="product-details">
                    <h4 class="product-name">
                        <a href="cart.php?id=<?php echo $product['p_id']; ?>"><?php echo htmlspecialchars($product['p_name']); ?></a>
                    </h4>
                    <div class="ratings-container">
                        <div class="ratings-full">
                            <span class="ratings" style="width: <?php echo $rating_percent; ?>%;"></span>
                            <span class="tooltiptext tooltip-top"><?php echo number_format($product['avg_rating'],1); ?>/5</span>
                        </div>
                        <a href="product.php?id=<?php echo $product['p_id']; ?>" class="rating-reviews">(<?php echo $product['total_reviews']; ?> avis)</a>
                    </div>
                    <div class="product-pa-wrapper">
                        <?php if (!empty($product['p_old_price'])): ?>
                            <ins class="new-price" data-price="<?php echo $product['p_current_price']; ?>"><?php echo number_format($product['p_current_price'],2,',',' '); ?> €</ins>
                            <del class="old-price text-muted" data-oldprice="<?php echo $product['p_old_price']; ?>"><?php echo number_format($product['p_old_price'],2,',',' '); ?> €</del>
                        <?php else: ?>
                            <div class="product-price" data-price="<?php echo $product['p_current_price']; ?>"><?php echo number_format($product['p_current_price'],2,',',' '); ?> €</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<script>
function updateVendorProducts() {
    const wrapper = document.getElementById('vendor-products-wrapper');
    const productIds = Array.from(wrapper.querySelectorAll('.swiper-slide')).map(p => p.dataset.id);

    fetch('ajax_vendor_products.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({ids: productIds})
    })
    .then(res => res.json())
    .then(data => {
        data.forEach(product => {
            const el = wrapper.querySelector(`.swiper-slide[data-id='${product.p_id}']`);
            if (!el) return;

            // Prix
            const priceEl = el.querySelector('[data-price]');
            if (priceEl) priceEl.textContent = product.p_current_price.toFixed(2) + ' €';
            
            const oldPriceEl = el.querySelector('[data-oldprice]');
            if (oldPriceEl) oldPriceEl.textContent = product.p_old_price.toFixed(2) + ' €';

            // Rating
            const ratingSpan = el.querySelector('.ratings');
            if (ratingSpan) ratingSpan.style.width = (product.avg_rating*20) + '%';
            const tooltip = el.querySelector('.tooltiptext');
            if (tooltip) tooltip.textContent = product.avg_rating.toFixed(1) + '/5';

            const reviewsLink = el.querySelector('.rating-reviews');
            if (reviewsLink) reviewsLink.textContent = `(${product.total_reviews} avis)`;
        });
    })
    .catch(err => console.warn(err));
}

// 🔹 Mise à jour toutes les 15 secondes
setInterval(updateVendorProducts, 15000);
</script>




                            <?php
// 🔹 Produit courant
$current_product_id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT p_id, ecat_id, mcat_id, tcat_id, nom_boutique FROM tbl_product WHERE p_id = ?");
$stmt->execute([$current_product_id]);
$current_product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$current_product) {
    echo "<p>Produit introuvable.</p>";
    return;
}

$stmt = $pdo->prepare("
    SELECT 
        p.p_id, 
        p.p_name, 
        p.p_current_price, 
        p.p_old_price, 
        p.p_featured_photo,
        IFNULL(AVG(r.rating),0) AS avg_rating,
        COUNT(r.rt_id) AS total_reviews,
        IFNULL(ae.views,0) AS views
    FROM tbl_product p
    LEFT JOIN tbl_rating r ON p.p_id = r.p_id
    LEFT JOIN (
        SELECT p_id, COUNT(*) AS views
        FROM tbl_analytics_events
        WHERE event_type = 'view' OR event_type = 'pageview' OR (event_type IS NULL AND page LIKE '%product%')
        GROUP BY p_id
    ) ae ON ae.p_id = p.p_id
    WHERE (p.ecat_id = ? OR p.mcat_id = ? OR p.tcat_id = ?)
      AND p.p_id != ? AND p.p_is_active = 1
    GROUP BY p.p_id
    ORDER BY views DESC, avg_rating DESC, p.p_total_view DESC
    LIMIT 12
");
$stmt->execute([
    $current_product['ecat_id'], 
    $current_product['mcat_id'], 
    $current_product['tcat_id'], 
    $current_product_id
]);
$related_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<section class="related-product-section">
    <div class="title-link-wrapper mb-4">
        <h4 class="title">Produits connexes</h4>
        <a href="shop.php?cat=<?php echo $current_product['ecat_id']; ?>" class="btn btn-dark btn-link btn-slide-right btn-icon-right">
            Plus de Produits <i class="w-icon-long-arrow-right"></i>
        </a>
    </div>

    <div class="swiper-container swiper-theme" data-swiper-options='{
        "spaceBetween": 20,
        "slidesPerView": 2,
        "breakpoints": {
            "576": {"slidesPerView": 3},
            "768": {"slidesPerView": 4},
            "992": {"slidesPerView": 3}
        }
    }'>
        <div class="swiper-wrapper row cols-lg-3 cols-md-4 cols-sm-3 cols-2" id="related-products-wrapper">
            <?php foreach ($related_products as $product):
                $rating_percent = $product['avg_rating'] * 20;
            ?>
            <div class="swiper-slide product" data-id="<?php echo $product['p_id']; ?>">
                <figure class="product-media">
                    <a href="cart.php?id=<?php echo $product['p_id']; ?>">
                        <img src="boutique/admin_fin/assets/uploads/<?php echo htmlspecialchars($product['p_featured_photo']); ?>" 
                             alt="<?php echo htmlspecialchars($product['p_name']); ?>" width="300" height="338" />
                    </a>
                    <div class="product-action-vertical">
                        <a href="#" class="btn-product-icon btn-cart w-icon-cart" title="Ajouter au panier"></a>
                        <a href="#" class="btn-product-icon btn-wishlist w-icon-heart" title="Add to wishlist"></a>
                        <a href="#" class="btn-product-icon btn-compare w-icon-compare" title="Add to Compare"></a>
                    </div>
                    <div class="product-action">
                        <a href="cart.php?id=<?php echo $product['p_id']; ?>" class="btn-product btn-quickview" title="Quick View">Rapide Voir</a>
                    </div>
                </figure>
                <div class="product-details">
                    <h4 class="product-name">
                        <a href="cart.php?id=<?php echo $product['p_id']; ?>"><?php echo htmlspecialchars($product['p_name']); ?></a>
                    </h4>
                    <div class="ratings-container">
                        <div class="ratings-full">
                            <span class="ratings" style="width: <?php echo $rating_percent; ?>%;"></span>
                            <span class="tooltiptext tooltip-top"><?php echo number_format($product['avg_rating'],1); ?>/5</span>
                        </div>
                        <a href="cart.php?id=<?php echo $product['p_id']; ?>" class="rating-reviews">(<?php echo $product['total_reviews']; ?> avis)</a>
                    </div>
                    <div class="product-pa-wrapper">
                        <?php if (!empty($product['p_old_price'])): ?>
                            <ins class="new-price" data-price="<?php echo $product['p_current_price']; ?>"><?php echo number_format($product['p_current_price'],2,',',' '); ?> €</ins>
                            <del class="old-price text-muted" data-oldprice="<?php echo $product['p_old_price']; ?>"><?php echo number_format($product['p_old_price'],2,',',' '); ?> €</del>
                        <?php else: ?>
                            <div class="product-price" data-price="<?php echo $product['p_current_price']; ?>"><?php echo number_format($product['p_current_price'],2,',',' '); ?> €</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<script>
function updateRelatedProducts() {
    const wrapper = document.getElementById('related-products-wrapper');
    const productIds = Array.from(wrapper.querySelectorAll('.swiper-slide')).map(p => p.dataset.id);

    fetch('ajax_related_products.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({ids: productIds})
    })
    .then(res => res.json())
    .then(data => {
        data.forEach(product => {
            const el = wrapper.querySelector(`.swiper-slide[data-id='${product.p_id}']`);
            if (!el) return;

            // Prix
            const priceEl = el.querySelector('[data-price]');
            if (priceEl) priceEl.textContent = product.p_current_price.toFixed(2) + ' €';
            
            const oldPriceEl = el.querySelector('[data-oldprice]');
            if (oldPriceEl) oldPriceEl.textContent = product.p_old_price.toFixed(2) + ' €';

            // Rating
            const ratingSpan = el.querySelector('.ratings');
            if (ratingSpan) ratingSpan.style.width = (product.avg_rating*20) + '%';
            const tooltip = el.querySelector('.tooltiptext');
            if (tooltip) tooltip.textContent = product.avg_rating.toFixed(1) + '/5';

            const reviewsLink = el.querySelector('.rating-reviews');
            if (reviewsLink) reviewsLink.textContent = `(${product.total_reviews} avis)`;
        });
    })
    .catch(err => console.warn(err));
}

// 🔹 Mise à jour toutes les 15 secondes
setInterval(updateRelatedProducts, 15000);
</script>









                        </div>
                        <!-- End of Main Content -->
                        <aside class="sidebar product-sidebar sidebar-fixed right-sidebar sticky-sidebar-wrapper">
                            <div class="sidebar-overlay"></div>
                            <a class="sidebar-close" href="#"><i class="close-icon"></i></a>
                            <a href="#" class="sidebar-toggle d-flex d-lg-none"><i class="fas fa-chevron-left"></i></a>
                            <div class="sidebar-content scrollable">





                                <div class="sticky-sidebar">

<?php 
function getTotal($pdo, $query) {
    $stmt = $pdo->query($query);
    $result = $stmt ? $stmt->fetchColumn() : 0;
    return $result ?: 0;
}

// Statistiques dynamiques
$total_commandes  = getTotal($pdo, "SELECT COUNT(*) FROM tbl_order");
$total_clients    = getTotal($pdo, "SELECT COUNT(*) FROM tbl_customer WHERE cust_status='Active'");
$total_boutiques  = getTotal($pdo, "SELECT COUNT(*) FROM tbl_boutiques WHERE actif=1");
$total_produits   = getTotal($pdo, "SELECT COUNT(*) FROM tbl_product WHERE p_is_active=1");
?>

<!-- ============================= -->
<!-- 🌍 Section premium RDC -->
<!-- ============================= -->
<div class="widget widget-icon-box mb-6 premium-features-rdc">
    <div class="icon-box icon-box-side" data-depth="0.2">
        <span class="icon-box-icon text-dark"><i class="w-icon-truck"></i></span>
        <div class="icon-box-content">
            <h4 class="icon-box-title">Total Commandes</h4>
            <p>Livraison rapide partout en RDC 🇨🇩</p>
            <div class="feature-counter" data-count="<?= (int)$total_commandes ?>">0</div>
            <canvas class="sparkle-canvas"></canvas>
        </div>
    </div>

    <div class="icon-box icon-box-side" data-depth="0.3">
        <span class="icon-box-icon text-dark"><i class="w-icon-bag"></i></span>
        <div class="icon-box-content">
            <h4 class="icon-box-title">Clients Actifs</h4>
            <p>La confiance de milliers d’acheteurs</p>
            <div class="feature-counter" data-count="<?= (int)$total_clients ?>">0</div>
            <canvas class="sparkle-canvas"></canvas>
        </div>
    </div>

    <div class="icon-box icon-box-side" data-depth="0.4">
        <span class="icon-box-icon text-dark"><i class="w-icon-store"></i></span>
        <div class="icon-box-content">
            <h4 class="icon-box-title">Boutiques Actives</h4>
            <p>Des vendeurs fiables et certifiés</p>
            <div class="feature-counter" data-count="<?= (int)$total_boutiques ?>">0</div>
            <canvas class="sparkle-canvas"></canvas>
        </div>
    </div>

    <div class="icon-box icon-box-side" data-depth="0.5">
        <span class="icon-box-icon text-dark"><i class="w-icon-products"></i></span>
        <div class="icon-box-content">
            <h4 class="icon-box-title">Produits Disponibles</h4>
            <p>Un large choix au meilleur prix</p>
            <div class="feature-counter" data-count="<?= (int)$total_produits ?>">0</div>
            <canvas class="sparkle-canvas"></canvas>
        </div>
    </div>
</div>

<!-- ============================= -->
<!-- 🎨 Styles modernes -->
<!-- ============================= -->
<style>
.premium-features-rdc {
.toast {
    display: flex;
    align-items: center;
    padding: 15px 18px;
    border-radius: 12px;
    color: #fff;
    font-weight: 500;
    font-size: 15px;
    min-width: 320px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.15);
    transform: translateX(120%);
    opacity: 0;
    /* slideIn then fadeOut; increase delay so toast stays longer (here ~6.6s visible) */
    animation: slideIn 0.4s ease forwards, fadeOut 0.4s ease 6.2s forwards;
}
    overflow: hidden;
    transition: all 0.6s ease;
    box-shadow: 0 15px 30px rgba(0,0,0,0.08);
}

.premium-features-rdc .icon-box:hover {
    transform: translateY(-10px) scale(1.02);
    box-shadow: 0 25px 45px rgba(0,0,0,0.15);
}

.premium-features-rdc .icon-box-icon {
    font-size: 50px;
    margin-right: 20px;
    color: #ff5722;
    transition: transform 0.6s ease, color 0.4s ease;
}

.premium-features-rdc .icon-box:hover .icon-box-icon {
    transform: rotate(20deg) scale(1.3);
    color: #e64a19;
}

.premium-features-rdc .icon-box-title {
    font-weight: 700;
    font-size: 1.25rem;
    color: #222;
    margin-bottom: 8px;
}

.premium-features-rdc p {
    color: #555;
    margin-bottom: 10px;
}

.premium-features-rdc .feature-counter {
    font-size: 2rem;
    font-weight: 700;
    color: #ff5722;
    margin-top: 5px;
    position: relative;
    z-index: 2;
}

.premium-features-rdc .sparkle-canvas {
    position: absolute;
    top:0;
    left:0;
    width:100%;
    height:100%;
    pointer-events:none;
    z-index:1;
}
</style>

<!-- ============================= -->
<!-- 💫 Scripts d’animation -->
<!-- ============================= -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/waypoints/4.0.1/jquery.waypoints.min.js"></script>

<script>


$(document).ready(function() {

    // Compteurs animés avec Waypoints
    $('.feature-counter').each(function() {
        var $el = $(this);
        var countTo = parseInt($el.data('count')) || 0;

        // Création du waypoint
        new Waypoint({
            element: $el[0],
            handler: function(direction) {
                if (!$el.hasClass('counted') && direction === 'down') {
                    $({ countNum: 0 }).animate(
                        { countNum: countTo },
                        {
                            duration: 2000,
                            easing: 'swing',
                            step: function() {
                                $el.text(Math.floor(this.countNum));
                            },
                            complete: function() {
                                $el.text(this.countNum + '+');
                            }
                        }
                    );
                    $el.addClass('counted');
                }
            },
            offset: '80%'
        });
    });

});

$(document).ready(function() {

   

    // =============================
    // Effet parallaxe selon la souris
    // =============================
    $(document).on('mousemove', function(e) {
        $('.premium-features-rdc .icon-box').each(function() {
            const depth = $(this).data('depth') || 0.3;
            const moveX = (e.pageX - $(window).width()/2) * depth / 100;
            const moveY = (e.pageY - $(window).height()/2) * depth / 100;
            $(this).css('transform', `translate(${moveX}px, ${moveY}px)`);
        });
    });

    // =============================
    // Effet Sparkle
    // =============================
    $('.sparkle-canvas').each(function() {
        const canvas = this;
        const ctx = canvas.getContext('2d');
        canvas.width = canvas.offsetWidth;
        canvas.height = canvas.offsetHeight;

        const particles = [];
        for(let i = 0; i < 50; i++){
            particles.push({
                x: Math.random()*canvas.width,
                y: Math.random()*canvas.height,
                r: Math.random()*2+1,
                alpha: Math.random(),
                dx: (Math.random()-0.5)*0.5,
                dy: (Math.random()-0.5)*0.5
            });
        }

        function animate() {
            ctx.clearRect(0,0,canvas.width,canvas.height);
            particles.forEach(p => {
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.r, 0, 2*Math.PI);
                ctx.fillStyle = `rgba(255,87,34,${p.alpha})`;
                ctx.fill();
                p.x += p.dx;
                p.y += p.dy;
                p.alpha += (Math.random()-0.5)*0.05;
                if(p.alpha>1) p.alpha=1;
                if(p.alpha<0) p.alpha=0;
                if(p.x<0) p.x=canvas.width;
                if(p.x>canvas.width) p.x=0;
                if(p.y<0) p.y=canvas.height;
                if(p.y>canvas.height) p.y=0;
            });
            requestAnimationFrame(animate);
        }
        animate();
    });

});
</script>






                                    
                                    <!-- End of Widget Icon Box -->

                                    <div class="widget widget-banner mb-9">
                                        <?php
                                        // Bannière dynamique : priorité produit -> boutique -> site settings
                                        $widget_banner = 'assets/images/shop/banner3.jpg';
                                        $widget_promo_title = 'Promotions';
                                        $widget_promo_percent = null;
                                        $widget_store_name = null;
                                        $widget_cta = null;

                                        // Charger settings généraux
                                        try {
                                            $st = $pdo->prepare("SELECT logo, site_promo_title FROM tbl_settings LIMIT 1");
                                            $st->execute();
                                            $siteSettings = $st->fetch(PDO::FETCH_ASSOC) ?: [];
                                        } catch (Exception $e) { $siteSettings = []; }

                                        $default_banner = !empty($siteSettings['logo']) ? $siteSettings['logo'] : 'assets/images/shop/banner3.jpg';
                                        $default_promo_title = !empty($siteSettings['site_promo_title']) ? $siteSettings['site_promo_title'] : 'Promotions';

                                        // Charger données produit si disponibles (colonnes réelles)
                                        $productData = [];
                                        if (!empty($p_id)) {
                                            try {
                                                $ps = $pdo->prepare("SELECT p_name, p_featured_photo, pourcentage_promo, offre_speciale, p_short_description FROM tbl_product WHERE p_id = ? LIMIT 1");
                                                $ps->execute([$p_id]);
                                                $productData = $ps->fetch(PDO::FETCH_ASSOC) ?: [];
                                            } catch (Exception $e) { $productData = []; }
                                        }

                                        // Charger boutique si disponible
                                        $boutiqueData = [];
                                        if (!empty($id_boutique)) {
                                            try {
                                                // tbl_boutiques ne contient pas de colonnes de promo/banner selon le schéma fourni
                                                $bs = $pdo->prepare("SELECT nom_boutique FROM tbl_boutiques WHERE id = ? LIMIT 1");
                                                $bs->execute([$id_boutique]);
                                                $boutiqueData = $bs->fetch(PDO::FETCH_ASSOC) ?: [];
                                            } catch (Exception $e) { $boutiqueData = []; }
                                        }

                                        // Déterminer la bannière :
                                        // Priorité souhaitée : 1) produit le plus vu de la même boutique (hors produit courant)
                                        //                      2) produit indiqué (si différent du courant)
                                        //                      3) boutique
                                        //                      4) settings (site)
                                        $is_current_product = (!empty($current_product_id) && !empty($p_id) && intval($current_product_id) === intval($p_id));

                                        $topProduct = null;
                                        if (!empty($id_boutique)) {
                                            try {
                                                $tp = $pdo->prepare("SELECT product_id, COUNT(*) AS views FROM tbl_analytics_events WHERE boutique_id = ? AND product_id IS NOT NULL AND product_id != ? GROUP BY product_id ORDER BY views DESC LIMIT 1");
                                                $tp->execute([$id_boutique, $current_product_id]);
                                                $topRow = $tp->fetch(PDO::FETCH_ASSOC);
                                                if ($topRow && !empty($topRow['product_id'])) {
                                                    $pstm = $pdo->prepare("SELECT p_id, p_name, p_featured_photo, pourcentage_promo, offre_speciale, p_short_description FROM tbl_product WHERE p_id = ? AND p_is_active = 1 LIMIT 1");
                                                    $pstm->execute([$topRow['product_id']]);
                                                    $topProduct = $pstm->fetch(PDO::FETCH_ASSOC) ?: null;
                                                }
                                            } catch (Exception $e) { /* ignore analytics failures */ $topProduct = null; }
                                        }

                                        // Use topProduct if available
                                        if (!empty($topProduct) && !empty($topProduct['p_featured_photo'])) {
                                            $widget_banner = 'boutique/admin_fin/assets/uploads/' . $topProduct['p_featured_photo'];
                                            $widget_promo_title = !empty($topProduct['offre_speciale']) ? ('Offre spéciale — ' . ($topProduct['p_name'] ?? $topProduct['p_short_description'] ?? $default_promo_title)) : ($boutiqueData['nom_boutique'] ? 'Promo ' . $boutiqueData['nom_boutique'] : $default_promo_title);
                                            $widget_promo_percent = $topProduct['pourcentage_promo'] ?? null;
                                            $widget_store_name = $boutiqueData['nom_boutique'] ?? null;
                                            $widget_cta = ['label' => 'Voir l’offre', 'href' => 'cart.php?id=' . urlencode($topProduct['p_id'])];
                                        }
                                        // Else, try productData if it's not the current product
                                        elseif (!empty($productData) && !$is_current_product && !empty($productData['p_featured_photo'])) {
                                            $widget_banner = 'boutique/admin_fin/assets/uploads/' . $productData['p_featured_photo'];
                                            $widget_promo_title = !empty($productData['offre_speciale']) ? ('Offre spéciale — ' . ($productData['p_name'] ?? $productData['p_short_description'] ?? $default_promo_title)) : ($boutiqueData['nom_boutique'] ? 'Promo ' . $boutiqueData['nom_boutique'] : $default_promo_title);
                                            $widget_promo_percent = $productData['pourcentage_promo'] ?? null;
                                            $widget_store_name = $boutiqueData['nom_boutique'] ?? null;
                                            $widget_cta = !empty($productData['offre_speciale']) ? ['label' => 'Voir l’offre', 'href' => 'cart.php?id=' . urlencode($p_id)] : null;
                                        }
                                        // Else, fall back to boutique or site settings
                                        else {
                                            $widget_banner = $default_banner;
                                            $widget_promo_title = !empty($boutiqueData['nom_boutique']) ? ('Promo ' . $boutiqueData['nom_boutique']) : $default_promo_title;
                                            $widget_promo_percent = null;
                                            $widget_store_name = $boutiqueData['nom_boutique'] ?? null;
                                            $widget_cta = !empty($id_boutique) ? ['label' => 'Visiter la boutique', 'href' => 'boutique.php?id=' . urlencode($id_boutique)] : null;
                                        }
                                        ?>

                                        <div class="banner banner-fixed br-sm">
                                            <figure>
                                                <img src="<?= htmlspecialchars($widget_banner) ?>" alt="<?= htmlspecialchars($productData['p_name'] ?? $widget_store_name ?? 'Promo') ?>" width="266" height="220" style="background-color: #1D2D44; object-fit: cover;" />
                                            </figure>
                                            <div class="banner-content">
                                                <?php if (!empty($widget_promo_percent)): ?>
                                                    <div class="banner-price-info font-weight-bolder text-white lh-1 ls-25">
                                                        <?= htmlspecialchars($widget_promo_percent) ?><sup class="font-weight-bold">%</sup><sub class="font-weight-bold text-uppercase ls-25">Off</sub>
                                                    </div>
                                                <?php endif; ?>
                                                <h4 class="banner-subtitle text-white font-weight-bolder text-uppercase mb-0"><?php echo htmlspecialchars($widget_promo_title); ?></h4>
                                                <?php if (!empty($productData['p_name'])): ?>
                                                    <div class="banner-product-name text-white small mt-1"><?php echo htmlspecialchars($productData['p_name']); ?></div>
                                                <?php endif; ?>
                                                <?php if (!empty($widget_cta)): ?>
                                                    <a href="<?= htmlspecialchars($widget_cta['href']) ?>" class="btn btn-sm btn-outline-light mt-2"><?= htmlspecialchars($widget_cta['label']) ?></a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- End of Widget Banner -->

                                   <div class="widget widget-products">
    <div class="title-link-wrapper mb-2">
        <h4 class="title title-link font-weight-bold">Produits les mieux notés</h4>
    </div>

    <div class="swiper nav-top">
        <div class="swiper-container swiper-theme nav-top" data-swiper-options='{
            "slidesPerView": 1,
            "spaceBetween": 20,
            "navigation": {
                "prevEl": ".swiper-button-prev",
                "nextEl": ".swiper-button-next"
            }
        }'>
            <div class="swiper-wrapper">
                <?php
                // 🔹 Sélection des produits dynamiques — priorise produits les plus vus (tbl_analytics_events)
                // Exclut le produit courant pour ne pas le ré-afficher
                $stmt = $pdo->prepare(
                    "SELECT 
                        p.p_id,
                        p.p_name,
                        p.p_current_price,
                        p.p_old_price,
                        p.p_featured_photo,
                        p.p_total_view,
                        IFNULL(AVG(r.rating), 0) AS avg_rating,
                        COUNT(r.rt_id) AS total_reviews,
                        IFNULL(ae.views, 0) AS views
                    FROM tbl_product p
                    LEFT JOIN tbl_rating r ON p.p_id = r.p_id
                    LEFT JOIN (
                        SELECT p_id, COUNT(*) AS views
                        FROM tbl_analytics_events
                        WHERE event_type = 'view' OR event_type = 'pageview' OR (event_type IS NULL AND page LIKE '%product%')
                        GROUP BY p_id
                    ) ae ON ae.p_id = p.p_id
                    WHERE p.p_is_active = 1 AND p.p_id != ?
                    GROUP BY p.p_id
                    ORDER BY views DESC, avg_rating DESC, p.p_total_view DESC
                    LIMIT 12"
                );
                $stmt->execute([$p_id]);
                $topRatedProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // 🔹 Découper les produits par 3 pour chaque slide du swiper
                $chunks = array_chunk($topRatedProducts, 3);

                foreach ($chunks as $group):
                ?>
                <div class="widget-col swiper-slide">
                    <?php foreach ($group as $product): 
                        $rating_percent = $product['avg_rating'] * 20; // 5★ = 100%
                    ?>
                        <div class="product product-widget">
                            <figure class="product-media">
                                <a href="cart.php?id=<?php echo $product['p_id']; ?>">
                                    <img src="boutique/admin_fin/assets/uploads/<?php echo htmlspecialchars($product['p_featured_photo']); ?>"
                                        alt="<?php echo htmlspecialchars($product['p_name']); ?>" width="100" height="113" />
                                </a>
                            </figure>
                            <div class="product-details">
                                <h4 class="product-name">
                                    <a href="cart.php?id=<?php echo $product['p_id']; ?>">
                                        <?php echo htmlspecialchars($product['p_name']); ?>
                                    </a>
                                </h4>
                                <div class="ratings-container">
                                    <div class="ratings-full">
                                        <span class="ratings" style="width: <?php echo $rating_percent; ?>%;"></span>
                                        <span class="tooltiptext tooltip-top">
                                            <?php echo number_format($product['avg_rating'], 1); ?>/5
                                        </span>
                                    </div>
                                    <span class="rating-count">(<?php echo $product['total_reviews']; ?> avis)</span>
                                </div>
                                <div class="product-price">
                                    <?php if (!empty($product['p_old_price'])): ?>
                                        <ins class="new-price"><?php echo number_format($product['p_current_price'], 2, ',', ' '); ?> €</ins>
                                        <del class="old-price"><?php echo number_format($product['p_old_price'], 2, ',', ' '); ?> €</del>
                                    <?php else: ?>
                                        <span class="price"><?php echo number_format($product['p_current_price'], 2, ',', ' '); ?> €</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>
            </div>

            <button class="swiper-button-next"></button>
            <button class="swiper-button-prev"></button>
        </div>
    </div>
</div>

                                </div>
                            </div>
                        </aside>
                        <!-- End of Sidebar -->
                    </div>
                </div>
            </div>
            <!-- End of Page Content -->
        </main>
        <!-- End of Main -->

       
    </div>
    <!-- End of Page Wrapper -->

    <!-- Start of Sticky Footer -->
    <div class="sticky-footer sticky-content fix-bottom">
        <a href="demo1.html" class="sticky-link active">
            <i class="w-icon-home"></i>
            <p>Home</p>
        </a>
        <a href="shop-banner-sidebar.html" class="sticky-link">
            <i class="w-icon-category"></i>
            <p>Shop</p>
        </a>
        <a href="my-account.html" class="sticky-link">
            <i class="w-icon-account"></i>
            <p>Account</p>
        </a>
        <div class="cart-dropdown dir-up">
            <a href="cart.html" class="sticky-link">
                <i class="w-icon-cart"></i>
                <p>Cart</p>
            </a>
            <div class="dropdown-box">
                <div class="products">
                    <div class="product product-cart">
                        <div class="product-detail">
                            <h3 class="product-name">
                                <a href="product-default.html">Beige knitted elas<br>tic
                                    runner shoes</a>
                            </h3>
                            <div class="price-box">
                                <span class="product-quantity">1</span>
                                <span class="product-price">$25.68</span>
                            </div>
                        </div>
                        <figure class="product-media">
                            <a href="#">
                                <img src="assets/images/cart/product-1.jpg" alt="product" height="84" width="94" />
                            </a>
                        </figure>
                        <button class="btn btn-link btn-close" aria-label="button">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    <div class="product product-cart">
                        <div class="product-detail">
                            <h3 class="product-name">
                                <a href="product.html">Blue utility pina<br>fore
                                    denim dress</a>
                            </h3>
                            <div class="price-box">
                                <span class="product-quantity">1</span>
                                <span class="product-price">$32.99</span>
                            </div>
                        </div>
                        <figure class="product-media">
                            <a href="#">
                                <img src="assets/images/cart/product-2.jpg" alt="product" width="84" height="94" />
                            </a>
                        </figure>
                        <button class="btn btn-link btn-close" aria-label="button">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>

                <div class="cart-total">
                    <label>Subtotal:</label>
                    <span class="price">$58.67</span>
                </div>

                <div class="cart-action">
                    <a href="cart.html" class="btn btn-dark btn-outline btn-rounded">View Cart</a>
                    <a href="checkout.html" class="btn btn-primary  btn-rounded">Checkout</a>
                </div>
            </div>
            <!-- End of Dropdown Box -->
        </div>

        <div class="header-search hs-toggle dir-up">
            <a href="#" class="search-toggle sticky-link">
                <i class="w-icon-search"></i>
                <p>Search</p>
            </a>
            <form action="#" class="input-wrapper">
                <input type="text" class="form-control" name="search" autocomplete="off" placeholder="Search"
                    required />
                <button class="btn btn-search" type="submit">
                    <i class="w-icon-search"></i>
                </button>
            </form>
        </div>
    </div>

    <!-- Start of Scroll Top -->
    <a id="scroll-top" class="scroll-top" href="#top" title="Top" role="button"> <i class="w-icon-angle-up"></i> <svg version="1.1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 70 70"> <circle id="progress-indicator" fill="transparent" stroke="#000000" stroke-miterlimit="10" cx="35" cy="35" r="34" style="stroke-dasharray: 16.4198, 400;"></circle> </svg> </a>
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
                        <a href="#main-menu" class="nav-link active">Main Menu</a>
                    </li>
                    <li class="nav-item">
                        <a href="#categories" class="nav-link">Categories</a>
                    </li>
                </ul>
            </div>
            <div class="tab-content">
                <div class="tab-pane active" id="main-menu">
                    <ul class="mobile-menu">
                        <li><a href="demo1.html">Home</a></li>
                        <li>
                            <a href="shop-banner-sidebar.html">Shop</a>
                            <ul>
                                <li>
                                    <a href="#">Shop Pages</a>
                                    <ul>
                                        <li><a href="shop-banner-sidebar.html">Banner With Sidebar</a></li>
                                        <li><a href="shop-boxed-banner.html">Boxed Banner</a></li>
                                        <li><a href="shop-fullwidth-banner.html">Full Width Banner</a></li>
                                        <li><a href="shop-horizontal-filter.html">Horizontal Filter<span
                                                    class="tip tip-hot">Hot</span></a></li>
                                        <li><a href="shop-off-canvas.html">Off Canvas Sidebar<span
                                                    class="tip tip-new">New</span></a></li>
                                        <li><a href="shop-infinite-scroll.html">Infinite Ajax Scroll</a></li>
                                        <li><a href="shop-right-sidebar.html">Right Sidebar</a></li>
                                        <li><a href="shop-both-sidebar.html">Both Sidebar</a></li>
                                    </ul>
                                </li>
                                <li>
                                    <a href="#">Shop Layouts</a>
                                    <ul>
                                        <li><a href="shop-grid-3cols.html">3 Columns Mode</a></li>
                                        <li><a href="shop-grid-4cols.html">4 Columns Mode</a></li>
                                        <li><a href="shop-grid-5cols.html">5 Columns Mode</a></li>
                                        <li><a href="shop-grid-6cols.html">6 Columns Mode</a></li>
                                        <li><a href="shop-grid-7cols.html">7 Columns Mode</a></li>
                                        <li><a href="shop-grid-8cols.html">8 Columns Mode</a></li>
                                        <li><a href="shop-list.html">List Mode</a></li>
                                        <li><a href="shop-list-sidebar.html">List Mode With Sidebar</a></li>
                                    </ul>
                                </li>
                                <li>
                                    <a href="#">Product Pages</a>
                                    <ul>
                                        <li><a href="product-variable.html">Variable Product</a></li>
                                        <li><a href="product-featured.html">Featured &amp; Sale</a></li>
                                        <li><a href="product-accordion.html">Data In Accordion</a></li>
                                        <li><a href="product-section.html">Data In Sections</a></li>
                                        <li><a href="product-swatch.html">Image Swatch</a></li>
                                        <li><a href="product-extended.html">Extended Info</a>
                                        </li>
                                        <li><a href="product-without-sidebar.html">Without Sidebar</a></li>
                                        <li><a href="product-video.html">360<sup>o</sup> &amp; Video<span
                                                    class="tip tip-new">New</span></a></li>
                                    </ul>
                                </li>
                                <li>
                                    <a href="#">Product Layouts</a>
                                    <ul>
                                        <li><a href="product-default.html">Default<span
                                                    class="tip tip-hot">Hot</span></a></li>
                                        <li><a href="product-vertical.html">Vertical Thumbs</a></li>
                                        <li><a href="product-grid.html">Grid Images</a></li>
                                        <li><a href="product-masonry.html">Masonry</a></li>
                                        <li><a href="product-gallery.html">Gallery</a></li>
                                        <li><a href="product-sticky-info.html">Sticky Info</a></li>
                                        <li><a href="product-sticky-thumb.html">Sticky Thumbs</a></li>
                                        <li><a href="product-sticky-both.html">Sticky Both</a></li>
                                    </ul>
                                </li>
                            </ul>
                        </li>
                        <li>
                            <a href="vendor-dokan-store.html">Vendor</a>
                            <ul>
                                <li>
                                    <a href="#">Store Listing</a>
                                    <ul>
                                        <li><a href="vendor-dokan-store-list.html">Store listing 1</a></li>
                                        <li><a href="vendor-wcfm-store-list.html">Store listing 2</a></li>
                                        <li><a href="vendor-wcmp-store-list.html">Store listing 3</a></li>
                                        <li><a href="vendor-wc-store-list.html">Store listing 4</a></li>
                                    </ul>
                                </li>
                                <li>
                                    <a href="#">Vendor Store</a>
                                    <ul>
                                        <li><a href="vendor-dokan-store.html">Vendor Store 1</a></li>
                                        <li><a href="vendor-wcfm-store-product-grid.html">Vendor Store 2</a></li>
                                        <li><a href="vendor-wcmp-store-product-grid.html">Vendor Store 3</a></li>
                                        <li><a href="vendor-wc-store-product-grid.html">Vendor Store 4</a></li>
                                    </ul>
                                </li>
                            </ul>
                        </li>
                        <li>
                            <a href="blog.html">Blog</a>
                            <ul>
                                <li><a href="blog.html">Classic</a></li>
                                <li><a href="blog-listing.html">Listing</a></li>
                                <li>
                                    <a href="blog-grid.html">Grid</a>
                                    <ul>
                                        <li><a href="blog-grid-2cols.html">Grid 2 columns</a></li>
                                        <li><a href="blog-grid-3cols.html">Grid 3 columns</a></li>
                                        <li><a href="blog-grid-4cols.html">Grid 4 columns</a></li>
                                        <li><a href="blog-grid-sidebar.html">Grid sidebar</a></li>
                                    </ul>
                                </li>
                                <li>
                                    <a href="#">Masonry</a>
                                    <ul>
                                        <li><a href="blog-masonry-2cols.html">Masonry 2 columns</a></li>
                                        <li><a href="blog-masonry-3cols.html">Masonry 3 columns</a></li>
                                        <li><a href="blog-masonry-4cols.html">Masonry 4 columns</a></li>
                                        <li><a href="blog-masonry-sidebar.html">Masonry sidebar</a></li>
                                    </ul>
                                </li>
                                <li>
                                    <a href="#">Mask</a>
                                    <ul>
                                        <li><a href="blog-mask-grid.html">Blog mask grid</a></li>
                                        <li><a href="blog-mask-masonry.html">Blog mask masonry</a></li>
                                    </ul>
                                </li>
                                <li>
                                    <a href="post-single.html">Single Post</a>
                                </li>
                            </ul>
                        </li>
                        <li>
                            <a href="about-us.html">Pages</a>
                            <ul>

                                <li><a href="about-us.html">About Us</a></li>
                                <li><a href="become-a-vendor.html">Become A Vendor</a></li>
                                <li><a href="contact-us.html">Contact Us</a></li>
                                <li><a href="login.html">Login</a></li>
                                <li><a href="faq.html">FAQs</a></li>
                                <li><a href="error-404.html">Error 404</a></li>
                                <li><a href="coming-soon.html">Coming Soon</a></li>
                                <li><a href="wishlist.html">Wishlist</a></li>
                                <li><a href="cart.html">Cart</a></li>
                                <li><a href="checkout.html">Checkout</a></li>
                                <li><a href="my-account.html">My Account</a></li>
                            </ul>
                        </li>
                        <li>
                            <a href="elements.html">Elements</a>
                            <ul>
                                <li><a href="element-products.html">Products</a></li>
                                <li><a href="element-titles.html">Titles</a></li>
                                <li><a href="element-typography.html">Typography</a></li>
                                <li><a href="element-categories.html">Product Category</a></li>
                                <li><a href="element-buttons.html">Buttons</a></li>
                                <li><a href="element-accordions.html">Accordions</a></li>
                                <li><a href="element-alerts.html">Alert &amp; Notification</a></li>
                                <li><a href="element-tabs.html">Tabs</a></li>
                                <li><a href="element-testimonials.html">Testimonials</a></li>
                                <li><a href="element-blog-posts.html">Blog Posts</a></li>
                                <li><a href="element-instagrams.html">Instagrams</a></li>
                                <li><a href="element-cta.html">Call to Action</a></li>
                                <li><a href="element-vendors.html">Vendors</a></li>
                                <li><a href="element-icon-boxes.html">Icon Boxes</a></li>
                                <li><a href="element-icons.html">Icons</a></li>
                            </ul>
                        </li>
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
                                        <li><a href="shop-fullwidth-banner.html">Sale</a></li>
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

    <!-- Root element of PhotoSwipe. Must have class pswp -->
    <div class="pswp" tabindex="-1" role="dialog" aria-hidden="true">

        <!-- Background of PhotoSwipe. It's a separate element as animating opacity is faster than rgba(). -->
        <div class="pswp__bg"></div>

        <!-- Slides wrapper with overflow:hidden. -->
        <div class="pswp__scroll-wrap">

            <!-- Container that holds slides.
			PhotoSwipe keeps only 3 of them in the DOM to save memory.
			Don't modify these 3 pswp__item elements, data is added later on. -->
            <div class="pswp__container">
                <div class="pswp__item"></div>
                <div class="pswp__item"></div>
                <div class="pswp__item"></div>
            </div>

            <!-- Default (PhotoSwipeUI_Default) interface on top of sliding area. Can be changed. -->
            <div class="pswp__ui pswp__ui--hidden">

                <div class="pswp__top-bar">

                    <!--  Controls are self-explanatory. Order can be changed. -->

                    <div class="pswp__counter"></div>

                    <button class="pswp__button pswp__button--close" aria-label="Close (Esc)"></button>
                    <button class="pswp__button pswp__button--zoom" aria-label="Zoom in/out"></button>

                    <div class="pswp__preloader">
                        <div class="loading-spin"></div>
                    </div>
                </div>

                <div class="pswp__share-modal pswp__share-modal--hidden pswp__single-tap">
                    <div class="pswp__share-tooltip"></div>
                </div>

                <button class="pswp__button--arrow--left" aria-label="Previous (arrow left)"></button>
                <button class="pswp__button--arrow--right" aria-label="Next (arrow right)"></button>

                <div class="pswp__caption">
                    <div class="pswp__caption__center"></div>
                </div>
            </div>
        </div>
    </div>
    <!-- End of PhotoSwipe -->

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
                        <a href="#" class="product-variation-clean">Tout nettoyer</a>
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
                            <span>Ajouter au panier</span>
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
   <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>


<!-- Active users ping: envoie un heartbeat au serveur pour mettre à jour tbl_active_users -->
<script>
(function(){
    var BID = <?= json_encode($id_boutique) ?>;
    if (!BID) return;
    var PAGE = 'product'; // page type
    var PROD = <?= isset($product_id) ? (int)$product_id : 'null' ?>; // si disponible

    function pingActive(){
        var url = 'active_users.php?boutique_id=' + encodeURIComponent(BID) + '&page=' + encodeURIComponent(PAGE);
        if (PROD) url += '&product_id=' + encodeURIComponent(PROD);
        fetch(url, {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { 'Accept': 'application/json' }
        })
        .then(function(res){ return res.json().catch(function(){ return null; }); })
        .then(function(json){ 
            if (json && json.error) {
                console.error('active_users error:', json.error);
            } else if (json) {
                console.debug('active_users:', json);
            }
        })
        .catch(function(err){ console.debug('active_users fetch error', err); });
    }

    try { pingActive(); } catch(e){}
    setInterval(pingActive, 20000);
})();
</script>
<script>
// Send visit + product_view events for this product page
(function(){
    try {
        var BID = <?= json_encode($id_boutique) ?>;
        var PROD = <?= json_encode($product_id) ?>;
        
        console.log('Analytics: BID=', BID, 'PROD=', PROD);
        
        if (!BID || !PROD) {
            console.warn('Analytics: Missing boutique_id or product_id');
            return;
        }
        
        // 1. Track visit (once per session)
        var visitPayload = {
            event_type: 'visit',
            boutique_id: BID,
            page: 'product',
            product_id: PROD,
            event_value: { path: location.pathname, ref: document.referrer, product_id: PROD }
        };
        
        console.log('Analytics: Sending visit', visitPayload);
        
        if (typeof EVANTO_Analytics !== 'undefined' && EVANTO_Analytics.track) {
            EVANTO_Analytics.track(visitPayload)
                .then(function(res){ console.log('Visit response:', res); })
                .catch(function(err){ console.error('Visit error:', err); });
        } else {
            fetch('ajax_track_event.php', { 
                method: 'POST', 
                headers: { 'Content-Type': 'application/json' }, 
                body: JSON.stringify(visitPayload),
                keepalive: true 
            })
            .then(function(r){ return r.json(); })
            .then(function(json){ console.log('Visit response:', json); })
            .catch(function(err){ console.error('Visit error:', err); });
        }
        
        // 2. Track product_view
        var payload = {
            event_type: 'product_view',
            boutique_id: BID,
            page: 'product',
            product_id: PROD,
            event_value: { path: location.pathname, ref: document.referrer }
        };

        console.log('Analytics: Sending product_view', payload);

        if (typeof EVANTO_Analytics !== 'undefined' && EVANTO_Analytics.track) {
            EVANTO_Analytics.track(payload)
                .then(function(res){ console.log('Product_view response:', res); })
                .catch(function(err){ console.error('Product_view error:', err); });
        } else {
            fetch('ajax_track_event.php', { 
                method: 'POST', 
                headers: { 'Content-Type': 'application/json' }, 
                body: JSON.stringify(payload),
                keepalive: true 
            })
            .then(function(r){ return r.json(); })
            .then(function(json){ console.log('Product_view response:', json); })
            .catch(function(err){ console.error('Product_view error:', err); });
        }
    } catch (e) {
        console.error('Analytics exception:', e);
    }
})();
</script>

    <!-- End of Quick view -->
  <?php  require('partials/footer.php');?>

    <!-- Plugin JS File -->
   
</body>

</html>