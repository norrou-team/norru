<?php require('partials/headers_.php'); ?>
        <!-- End of Header -->
<?php
$id_boutique = intval($_GET['id'] ?? 0);
// Récupération de la boutique avec le type
$stmt = $pdo->prepare("
    SELECT b.*, tb.type_boutique_nom 
    FROM tbl_boutiques b 
    LEFT JOIN type_boutique tb ON b.id = tb.id 
    WHERE b.id=?
");
$stmt->execute([$id_boutique]);
$boutique = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$boutique) { 
    echo "<div class='alert alert-danger text-center m-4'>Boutique introuvable</div>"; 
    exit; 
}
$nom_boutique = $boutique['nom_boutique'];
$type_boutique_nom = $boutique['type_boutique_nom'] ?? 'Boutique';


?>
<?php 
// Normalise l'ID de la boutique
$boutique_id = (int)($id_boutique ?? ($_GET['id'] ?? 0));
$is_logged_in = isset($_SESSION['customer']['cust_id']);
$cust_id = $is_logged_in ? (int)$_SESSION['customer']['cust_id'] : null;

// Critères
$criteria = [
    'feature_rating'     => 'Feature',
    'variety_rating'     => 'Variety',
    'flexibility_rating' => 'Flexibility',
    'delivery_rating'    => 'Delivery',
    'support_rating'     => 'Support'
];

// Vérifie si le client a acheté ici
$has_purchase = false;
if ($is_logged_in) {
    $check_purchase = $pdo->prepare("
        SELECT COUNT(*) 
        FROM tbl_payment_boutique pb
        JOIN tbl_order o ON pb.payment_id = o.payment_id
        WHERE pb.customer_id = ? 
        AND o.nom_boutique = (SELECT nom_boutique FROM tbl_boutiques WHERE id = ?)
        AND pb.payment_status = 'terminer'
    ");
    $check_purchase->execute([$cust_id, $boutique_id]);
    $has_purchase = $check_purchase->fetchColumn() > 0;
}

// Vérifie s’il a déjà noté
$user_review = null;
if ($is_logged_in) {
    $stmt = $pdo->prepare("SELECT * FROM tbl_boutique_reviews WHERE boutique_id=? AND cust_id=?");
    $stmt->execute([$boutique_id, $cust_id]);
    $user_review = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Récupère les avis existants
$stmt = $pdo->prepare("
    SELECT r.*, c.cust_name, c.photo_profil, c.cust_city, c.cust_country, c.cust_address
    FROM tbl_boutique_reviews r
    JOIN tbl_customer c ON r.cust_id = c.cust_id
    WHERE r.boutique_id = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$boutique_id]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calcul des moyennes
$total_reviews = count($reviews);
$avg_ratings = array_fill_keys(array_keys($criteria), 0);
if ($total_reviews > 0) {
    foreach ($reviews as $rev) {
        foreach ($criteria as $key => $label) {
            $avg_ratings[$key] += $rev[$key] ?? 0;
        }
    }
    foreach ($avg_ratings as $key => $val) {
        $avg_ratings[$key] = round($val / $total_reviews, 1);
    }
    $average_global = round(array_sum($avg_ratings) / count($avg_ratings), 1);
} else {
    $average_global = 0;
}


// Slider / Logo: récupérer et normaliser les chemins
    $stmtSlider = $pdo->prepare("SELECT photo FROM tbl_slider WHERE nom_boutique = ? ORDER BY position ASC LIMIT 1");
    $stmtSlider->execute([$nom_boutique]);
    $slider = $stmtSlider->fetch(PDO::FETCH_ASSOC);
    $slider_photo = $slider['photo'] ?? 'assets/images/vendor/dokan/default.jpg';

    $stmtLogo = $pdo->prepare("SELECT logo FROM tbl_settings WHERE nom_boutique = ? LIMIT 1");
    $stmtLogo->execute([$nom_boutique]);
    $logoRow = $stmtLogo->fetch(PDO::FETCH_ASSOC);
    $logo_photo = $logoRow['logo'] ?? 'assets/images/vendor/dokan/default.jpg';

    // Définit des sources sûres: si la valeur est déjà un chemin 'assets/' ou une URL, on l'utilise, sinon on compose le chemin dans le dossier uploads de la boutique
    $slider_src = (preg_match('#^(https?://|assets/)#i', $slider_photo))
        ? $slider_photo
        : ('boutique/admin_fin/assets/uploads/' . $nom_boutique . '/' . $slider_photo);

    $logo_src = (preg_match('#^(https?://|assets/)#i', $logo_photo))
        ? $logo_photo
        : ('boutique/admin_fin/assets/uploads/logo/' . $nom_boutique . '/' . $logo_photo);

    // Adresse du magasin: priorise un champ dans la table boutiques, puis utilise la première review si présente
    $store_address = '';
    if (!empty($boutique['adresse'])) {
        $store_address = $boutique['adresse'];
    } elseif (!empty($reviews[0]['cust_address'])) {
        $store_address = trim(($reviews[0]['cust_address'] ?? '') . ', ' . ($reviews[0]['cust_city'] ?? '') . ', ' . ($reviews[0]['cust_country'] ?? ''));
    }

    // Téléphone / email du magasin (fallbacks)
    $store_phone = $boutique['phone'] ?? $boutique['telephone'] ?? '0(800)123-456';
    $store_email = $boutique['email'] ?? 'wc@vendor.com';

    // Compte des abonnés
    $fcount_stmt = $pdo->prepare('SELECT COUNT(*) FROM follow WHERE id_following = ?');
    $fcount_stmt->execute([$boutique_id]);
    $followers_count = (int)$fcount_stmt->fetchColumn();
?>
<style>
/* === Skeleton Loader Amélioré === */
.skeleton-loader {
    animation: fadeIn 0.3s ease-in;
}

/* Masquer toute barre de progression horizontale */
#nprogress,
.nprogress-container,
.pace,
.pace-progress,
progress[value]::-webkit-progress-bar,
progress[value]::-moz-progress-bar,
progress[value],
.progress-bar-container,
body > div[style*="position: fixed"][style*="top: 0"] {
    display: none !important;
    opacity: 0 !important;
    visibility: hidden !important;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.skeleton-card {
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    position: relative;
    overflow: hidden;
    padding: 15px;
    min-height: 320px;
}

/* Effet shimmer moderne */
.skeleton-card::before {
    content: "";
    position: absolute;
    top: 0;
    left: -150%;
    width: 150%;
    height: 100%;
    background: linear-gradient(
        90deg,
        transparent 0%,
        rgba(255, 255, 255, 0.6) 50%,
        transparent 100%
    );
    animation: shimmer 2s infinite;
    z-index: 1;
}

@keyframes shimmer {
    0% { left: -150%; }
    100% { left: 150%; }
}

.skeleton-img {
    height: 220px;
    background: linear-gradient(110deg, #ececec 8%, #f5f5f5 18%, #ececec 33%);
    background-size: 200% 100%;
    animation: shimmerBg 1.5s linear infinite;
    border-radius: 8px;
    margin-bottom: 15px;
}

@keyframes shimmerBg {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}

.skeleton-text {
    height: 14px;
    background: linear-gradient(110deg, #ececec 8%, #f5f5f5 18%, #ececec 33%);
    background-size: 200% 100%;
    animation: shimmerBg 1.5s linear infinite;
    margin: 12px 0;
    border-radius: 6px;
}

.skeleton-text:nth-child(2) {
    animation-delay: 0.1s;
}

.skeleton-text:nth-child(3) {
    animation-delay: 0.2s;
    width: 70%;
}

/* Pas d'overlay de loading - uniquement skeleton cards */
#produits-resultats.loading {
    /* Pas de styles visuels - skeleton suffit */
}

/* === Countdown styles améliorés === */
.product-countdown-container{
    position:absolute;
    bottom:10px;
    left:10px;
    z-index:10;
    transition:all 0.3s ease;
}

/* === Styles des prix === */
.product-price{
    display:flex;
    align-items:center;
    gap:8px;
    justify-content:center;
    flex-wrap:wrap;
}

.old-price{
    color:#999;
    font-size:14px;
    text-decoration:line-through;
    font-weight:400;
}

.new-price{
    color:#e74c3c;
    font-size:18px;
    font-weight:700;
}

.single-price{
    color:#333;
    font-size:18px;
    font-weight:700;
}

.product-countdown{
    background: rgba(30,30,40,0.95);
    color:#fff;
    padding:12px 20px;
    border-radius:28px;
    font-size:14px;
    font-weight:700;
    transition:all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    backdrop-filter:blur(12px);
    display:inline-flex;
    align-items:center;
    gap:10px;
    font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

.countdown-icon{
    font-size:18px;
    transition:all 0.3s ease;
    flex-shrink:0;
}

.countdown-units{
    display:flex;
    align-items:center;
    gap:6px;
    font-variant-numeric:tabular-nums;
    font-feature-settings:'tnum';
}

.countdown-unit{
    display:inline-flex;
    flex-direction:column;
    align-items:center;
    gap:2px;
}

.countdown-value{
    font-size:18px;
    font-weight:900;
    line-height:1;
    letter-spacing:0.5px;
    min-width:26px;
    text-align:center;
}

.countdown-label{
    font-size:9px;
    font-weight:600;
    text-transform:uppercase;
    opacity:0.75;
    letter-spacing:0.5px;
    line-height:1;
}

.countdown-separator{
    font-size:16px;
    font-weight:700;
    opacity:0.5;
    margin:0 -2px;
    align-self:flex-start;
    padding-top:2px;
}

/* États du countdown selon l'urgence */
.product-countdown.normal{
    background: rgba(30,30,40,0.95);
}

.product-countdown.normal .countdown-icon{
    content:"⏱";
}

.product-countdown.normal .countdown-value{
    color:#fff;
}

.product-countdown.warning{
    background: rgba(30,30,40,0.95);
}

.product-countdown.warning .countdown-icon{
    content:"⚡";
    animation:iconBounce 1.3s ease-in-out infinite;
}

.product-countdown.warning .countdown-value{
    color:#fff;
}

.product-countdown.critical{
    background: rgba(30,30,40,0.95);
    padding:14px 22px;
}

.product-countdown.critical .countdown-icon{
    content:"🔥";
    animation:fireWave 0.6s ease-in-out infinite;
    font-size:20px;
}

.product-countdown.critical .countdown-value{
    font-size:20px;
    color:#fff;
}

.product-countdown.final{
    background: rgba(30,30,40,0.95);
    padding:16px 26px;
}

.product-countdown.final .countdown-icon{
    content:"💥";
    animation:iconExplode 0.45s ease-in-out infinite;
    font-size:22px;
}

.product-countdown.final .countdown-value{
    font-size:22px;
    font-weight:900;
    color:#fff;
}

.product-countdown.final .countdown-separator{
    opacity:0.8;
    animation:separatorPulse 0.5s ease-in-out infinite;
}

@keyframes separatorPulse {
    0%, 100% { opacity:0.8; transform:scale(1); }
    50% { opacity:1; transform:scale(1.2); }
}

/* Animations fluides et modernes */
@keyframes iconBounce {
    0%, 100% { transform: translateY(0) scale(1); }
    50% { transform: translateY(-4px) scale(1.1); }
}

@keyframes fireWave {
    0%, 100% { 
        transform: scale(1) rotate(0deg); 
        opacity:1; 
    }
    25% { 
        transform: scale(1.15) rotate(-8deg); 
        opacity:0.88; 
    }
    75% { 
        transform: scale(1.2) rotate(8deg); 
        opacity:0.94; 
    }
}

@keyframes iconExplode {
    0%, 100% { 
        transform: scale(1) rotate(0deg); 
    }
    50% { 
        transform: scale(1.35) rotate(180deg); 
    }
}

@keyframes warmGlow {
    0%, 100% { 
        transform: scale(1);
    }
    50% { 
        transform: scale(1.03);
    }
}

@keyframes intenseBeat {
    0%, 100% { 
        transform: scale(1);
    }
    50% { 
        transform: scale(1.05);
    }
}

@keyframes finalShake {
    0% { 
        transform: translate(0, 0) rotate(0deg) scale(1);
    }
    20% {
        transform: translate(-2px, -2px) rotate(-2deg) scale(1.04);
    }
    40% { 
        transform: translate(2px, 2px) rotate(2deg) scale(1.06);
    }
    60% {
        transform: translate(-2px, 2px) rotate(-1deg) scale(1.04);
    }
    80% {
        transform: translate(2px, -2px) rotate(1deg) scale(1.02);
    }
    100% {
        transform: translate(0, 0) rotate(0deg) scale(1);
    }
}

/* Badge offre expirée amélioré */
.offer-expired-badge {
    background: linear-gradient(135deg, rgba(108,117,125,0.98), rgba(73,80,87,0.98));
    color:#fff;
    padding:12px 20px;
    border-radius:20px;
    font-size:14px;
    font-weight:700;
    box-shadow:0 6px 16px rgba(0,0,0,0.4);
    border:2px solid rgba(255,255,255,0.2);
    animation: slideInBounce 0.5s ease;
    backdrop-filter:blur(8px);
}

@keyframes slideInBounce {
    0% {
        opacity: 0;
        transform: translateY(-30px) scale(0.8);
    }
    60% {
        opacity: 1;
        transform: translateY(5px) scale(1.1);
    }
    80% {
        transform: translateY(-2px) scale(0.95);
    }
    100% {
        transform: translateY(0) scale(1);
    }
}

/* Effet de glow sur le produit quand l'offre est urgente */
.product-wrap.urgent-offer {
    /* Classe pour tracking interne, sans effets visuels */
}

.product-wrap.urgent-offer .product-media {
    position:relative;
}

/* Effet de chargement des produits */
#produits-resultats.loading {
    opacity: 0.7;
    pointer-events: none;
    filter:blur(1px);
    transition:all 0.3s ease;
}

/* Recherche mobile responsive */
#filtre-recherche {
    min-width: 200px;
}

@media (max-width: 767px) {
    .toolbox-item.toolbox-show {
        width: 100% !important;
        flex: 1 1 100% !important;
        max-width: 100% !important;
    }
    
    #filtre-recherche {
        width: 100% !important;
        min-width: 100% !important;
    }
    
    .toolbox-right {
        width: 100%;
    }
}

/* === Styles professionnels pour les icônes sociales === */
.social-icons .social-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 42px;
    height: 42px;
    border-radius: 50%;
    margin: 0 6px;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.social-icons .social-icon i {
    font-size: 18px;
    transition: all 0.3s ease;
    z-index: 2;
    position: relative;
}

/* Effet de fond au survol */
.social-icons .social-icon::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(255,255,255,0.2);
    transform: scale(0);
    transition: transform 0.3s ease;
    border-radius: 50%;
    z-index: 1;
}

.social-icons .social-icon:hover::before {
    transform: scale(1);
}

.social-icons .social-icon:hover {
    transform: translateY(-3px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
}

/* Facebook */
.social-icons .social-icon i.fab.fa-facebook-f,
.social-icons .social-icon i.fab.fa-facebook {
    color: #fff;
}

.social-icons .social-icon:has(i.fab.fa-facebook-f),
.social-icons .social-icon:has(i.fab.fa-facebook) {
    background: linear-gradient(135deg, #1877f2 0%, #0c63d4 100%);
}

/* Twitter / X */
.social-icons .social-icon i.fab.fa-twitter,
.social-icons .social-icon i.fab.fa-x-twitter {
    color: #fff;
}

.social-icons .social-icon:has(i.fab.fa-twitter) {
    background: linear-gradient(135deg, #1da1f2 0%, #0d8bd9 100%);
}

.social-icons .social-icon:has(i.fab.fa-x-twitter) {
    background: linear-gradient(135deg, #000000 0%, #1a1a1a 100%);
}

/* Instagram */
.social-icons .social-icon i.fab.fa-instagram {
    color: #fff;
}

.social-icons .social-icon:has(i.fab.fa-instagram) {
    background: linear-gradient(135deg, #833ab4 0%, #fd1d1d 50%, #fcb045 100%);
}

/* WhatsApp */
.social-icons .social-icon i.fab.fa-whatsapp {
    color: #fff;
}

.social-icons .social-icon:has(i.fab.fa-whatsapp) {
    background: linear-gradient(135deg, #25d366 0%, #20b858 100%);
}

/* YouTube */
.social-icons .social-icon i.fab.fa-youtube {
    color: #fff;
}

.social-icons .social-icon:has(i.fab.fa-youtube) {
    background: linear-gradient(135deg, #ff0000 0%, #cc0000 100%);
}

/* LinkedIn */
.social-icons .social-icon i.fab.fa-linkedin-in,
.social-icons .social-icon i.fab.fa-linkedin {
    color: #fff;
}

.social-icons .social-icon:has(i.fab.fa-linkedin-in),
.social-icons .social-icon:has(i.fab.fa-linkedin) {
    background: linear-gradient(135deg, #0077b5 0%, #005885 100%);
}

/* Pinterest */
.social-icons .social-icon i.fab.fa-pinterest-p,
.social-icons .social-icon i.fab.fa-pinterest {
    color: #fff;
}

.social-icons .social-icon:has(i.fab.fa-pinterest-p),
.social-icons .social-icon:has(i.fab.fa-pinterest) {
    background: linear-gradient(135deg, #e60023 0%, #bd001c 100%);
}

/* TikTok */
.social-icons .social-icon i.fab.fa-tiktok {
    color: #fff;
}

.social-icons .social-icon:has(i.fab.fa-tiktok) {
    background: linear-gradient(135deg, #000000 0%, #ee1d52 50%, #69c9d0 100%);
}

/* Snapchat */
.social-icons .social-icon i.fab.fa-snapchat {
    color: #000;
}

.social-icons .social-icon:has(i.fab.fa-snapchat) {
    background: linear-gradient(135deg, #fffc00 0%, #f5e500 100%);
}

/* Telegram */
.social-icons .social-icon i.fab.fa-telegram {
    color: #fff;
}

.social-icons .social-icon:has(i.fab.fa-telegram) {
    background: linear-gradient(135deg, #0088cc 0%, #006699 100%);
}

/* Reddit */
.social-icons .social-icon i.fab.fa-reddit {
    color: #fff;
}

.social-icons .social-icon:has(i.fab.fa-reddit) {
    background: linear-gradient(135deg, #ff4500 0%, #cc3700 100%);
}

/* Icône par défaut (partage) */
.social-icons .social-icon i.fas.fa-share-alt {
    color: #fff;
}

.social-icons .social-icon:has(i.fas.fa-share-alt) {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

/* Animation de pulsation au survol */
@keyframes socialPulse {
    0%, 100% {
        transform: translateY(-3px) scale(1);
    }
    50% {
        transform: translateY(-3px) scale(1.05);
    }
}

.social-icons .social-icon:hover {
    animation: socialPulse 0.6s ease-in-out;
}
</style>

      <!-- Start of Main -->
        <main class="main">
            <!-- Start of Breadcrumb -->
            <nav class="breadcrumb-nav">
                <div class="container">
                    <ul class="breadcrumb bb-no">
                        <li><a href="index.php">Accueil</a></li>
                        <li><a href="Magasins.php">Boutiques</a></li>
                        <?php if(!empty($type_boutique_nom)): ?>
                        <li><a href="Magasins.php?type=<?=urlencode($boutique['id'] ?? '')?>"><?=htmlspecialchars($type_boutique_nom)?></a></li>
                        <?php endif; ?>
                        <li><?=htmlspecialchars($nom_boutique)?></li>
                    </ul>
                </div>
            </nav>
            <!-- End of Breadcrumb -->

            <!-- Start of Pgae Contetn -->
            <div class="page-content mb-8">
                <div class="container">
                    <div class="store store-wcfm-banner">
                        <figure class="store-media">
                            <img src="<?= htmlspecialchars($slider_src) ?>" alt="Vendor" width="1240" height="460" style="background-color: #40475e;" />
                        </figure>
                        <div class="store-content">
                            <div class="store-content-left mr-auto">
                                <div class="personal-info">
                                    <figure class="seller-brand">
                                      
                                        <img src="<?= htmlspecialchars($logo_src) ?>" alt="Brand" width="100" height="100" />
                                    </figure>
                                    <div class="ratings-container">
                                        <div class="ratings-full">
                                           <span class="ratings" style="width: <?= $average_global * 20 ?>%;"></span>
                                            <span class="tooltiptext tooltip-top"></span>
                                        </div>
                                        <span class="rating-average" style="font-size: 14px; color: #fffdfdff; margin-left: 8px;">
                                            <strong><?= number_format($average_global, 1) ?></strong>/5
                                        </span>
                                    </div>
                                </div>
                                <div class="address-info">
                                    <h4 class="store-title"><?=htmlspecialchars($nom_boutique)?></h4>
                                    <ul class="seller-info-list list-style-none">
                                         
                                        <li class="store-open">
                                           <a href="#"><i class="w-icon-cart"></i>
                                            <?= htmlspecialchars(number_format($followers_count, 0, ',', ' ') . ' abonnés') ?></a>
                                        </li>
                                        <li class="store-email">
                                            <a href="mailto:<?= htmlspecialchars($store_email) ?>">
                                                <i class="far fa-envelope"></i>
                                                Chat instantané · En ligne
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            <div class="store-content-right">
                             
                                    <?php
                                    // Afficher des actions uniquement si l'utilisateur est connecté
                                    if (!empty($_SESSION['customer']['cust_id'])) {
                                        $currentUserId = (int)$_SESSION['customer']['cust_id'];
                                        $boutiqueId = (int)($boutique['id'] ?? 0);
                                        $ownerId = (int)($boutique['id_proprietaire'] ?? 0);

                                        // Lien gestion boutique pour le propriétaire
                                        if ($currentUserId === $ownerId) {
                                            $manageUrl = 'boutique/admin_fin/index.php?id=' . urlencode($boutiqueId)
                                                . '&proprietaire=' . urlencode($ownerId)
                                                . '&boutique=' . urlencode($nom_boutique);
                                                echo '<div class="btn btn-white btn-rounded btn-icon-left btn-inquiry">';
                                            echo '<a href="' . htmlspecialchars($manageUrl, ENT_QUOTES) . '"> <i class="fa fa-home"></i> Gestion boutique</a>';
                                        } else {
                                            // Vérifier si l'utilisateur suit déjà la boutique
                                            $fstmt = $pdo->prepare('SELECT 1 FROM follow WHERE id_follower = ? AND id_following = ? LIMIT 1');
                                            $fstmt->execute([$currentUserId, $boutiqueId]);
                                            $isFollowing = (bool)$fstmt->fetchColumn();

                                            $followUrl = 'follow.php?followedid=' . urlencode($boutiqueId);
                                            if ($isFollowing) {
                                                echo '<a href="' . htmlspecialchars($followUrl, ENT_QUOTES) . '"> <i class="fa fa-user-check"></i> suivi(e)</a>';
                                            } else {
                                                echo '<a href="' . htmlspecialchars($followUrl, ENT_QUOTES) . '"> <i class="fa fa-user-plus"></i> suivre</a>';
                                            }
                                        }
                                         echo  '</div>';
                                    }
                                    ?>
                              
                                <div class="social-icons social-icons-colored border-thin">
                                    <?php
                                    // Render dynamic social links for this boutique with smart icon mapping
                                    $sstmt = $pdo->prepare("SELECT * FROM tbl_social WHERE boutique_id = ?");
                                    $sstmt->execute([$boutique_id]);
                                    $srows = $sstmt->fetchAll(PDO::FETCH_ASSOC);
                                    
                                    // Icon mapping for common social networks
                                    $iconMap = [
                                        'facebook' => 'fab fa-facebook-f',
                                        'twitter' => 'fab fa-twitter',
                                        'x' => 'fab fa-x-twitter',
                                        'instagram' => 'fab fa-instagram',
                                        'whatsapp' => 'fab fa-whatsapp',
                                        'youtube' => 'fab fa-youtube',
                                        'linkedin' => 'fab fa-linkedin-in',
                                        'pinterest' => 'fab fa-pinterest-p',
                                        'tiktok' => 'fab fa-tiktok',
                                        'snapchat' => 'fab fa-snapchat',
                                        'telegram' => 'fab fa-telegram',
                                        'reddit' => 'fab fa-reddit',
                                    ];
                                    
                                    foreach($srows as $ss){
                                        $sname = $ss['social_name'] ?? '';
                                        $sicon = $ss['social_icon'] ?? '';
                                        $sval  = trim($ss['social_url'] ?? '');
                                        if($sval === '') continue;

                                        $href = '';
                                        // If it's already a URL
                                        if (preg_match('#^https?://#i', $sval)) {
                                            $href = $sval;
                                        } elseif (preg_match('/whatsapp/i', $sname)) {
                                            $digits = preg_replace('/\D+/', '', $sval);
                                            if ($digits !== '') {
                                                $href = 'https://wa.me/' . $digits;
                                            } else {
                                                $href = 'https://' . $sval;
                                            }
                                        } elseif (preg_match('/twitter|x/i', $sname)) {
                                            $username = preg_replace('/^@+/', '', $sval);
                                            $href = 'https://x.com/' . $username;
                                        } else {
                                            $href = 'https://' . ltrim($sval, '/');
                                        }

                                        // Smart icon class detection
                                        $iconClass = '';
                                        if (!empty($sicon)) {
                                            // Use the provided icon class
                                            $iconClass = $sicon;
                                        } else {
                                            // Auto-detect icon from social name
                                            $snameKey = strtolower(trim($sname));
                                            foreach ($iconMap as $key => $icon) {
                                                if (strpos($snameKey, $key) !== false) {
                                                    $iconClass = $icon;
                                                    break;
                                                }
                                            }
                                            // Fallback icon
                                            if (empty($iconClass)) {
                                                $iconClass = 'fas fa-share-alt';
                                            }
                                        }

                                        $iconClassSafe = htmlspecialchars($iconClass, ENT_QUOTES);
                                        $label = htmlspecialchars($sname, ENT_QUOTES);
                                        $safeHref = htmlspecialchars($href, ENT_QUOTES);
                                        echo '<a href="' . $safeHref . '" class="social-icon" title="' . $label . '" target="_blank" rel="noopener noreferrer">';
                                        echo '<i class="' . $iconClassSafe . '"></i>';
                                        echo '</a>';
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- End of Store WCMP Banner -->

                    <div class="row gutter-lg">
                        <aside class="sidebar left-sidebar vendor-sidebar sticky-sidebar-wrapper sidebar-fixed">
                            <!-- Start of Sidebar Overlay -->
                            <div class="sidebar-overlay"></div>
                            <a class="sidebar-close" href="#"><i class="close-icon"></i></a>
                            <a href="#" class="sidebar-toggle"><i class="w-icon-angle-right"></i></a>
                            <div class="sidebar-content">
                                <div class="sticky-sidebar">
                                     <div class="widget widget-collapsible widget-categories">
                                        <h3 class="widget-title"><span>Filtrer les Produits</span></h3>
                                        <ul class="widget-body filter-items search-ul">
                                            <?php
                                            // Récupérer les catégories des produits de cette boutique
                                            $catStmt = $pdo->prepare("
                                                SELECT DISTINCT tc.tcat_id, tc.tcat_name, COUNT(p.p_id) as product_count
                                                FROM tbl_product p
                                                INNER JOIN tbl_top_category tc ON p.tcat_id = tc.tcat_id
                                                WHERE p.nom_boutique = ? AND p.p_is_active = 1
                                                GROUP BY tc.tcat_id, tc.tcat_name
                                                ORDER BY tc.tcat_name ASC
                                            ");
                                            $catStmt->execute([$nom_boutique]);
                                            $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);
                                            
                                            if (count($categories) > 0):
                                               // echo '<li><a href="#" class="category-filter" data-category="">Toutes (' . array_sum(array_column($categories, 'product_count')) . ')</a></li>';
                                                foreach ($categories as $cat):
                                            ?>
                                                <!-- <li>
                                                    <a href="#" class="category-filter" data-category="<?= $cat['tcat_id'] ?>">
                                                        <?= htmlspecialchars($cat['tcat_name']) ?> (<?= $cat['product_count'] ?>)
                                                    </a>
                                                </li>-->
                                            <?php 
                                                endforeach;
                                            else:
                                            ?>
                                               <!-- <li class="text-muted">Aucune catégorie disponible</li>-->
                                            <?php endif; ?>
                                             <div class="toolbox-left">
                                                <div class="toolbox-item toolbox-sort select-box text-dark ml-2">
                                                   
                                                    <select id="filtre-categorie" class="form-control">
                                                        <option value="">Toutes catégories</option>
                                                        <?php 
                                                        // Réutiliser les catégories déjà chargées pour la sidebar
                                                        if (isset($categories) && count($categories) > 0):
                                                            foreach ($categories as $cat):
                                                        ?>
                                                            <option value="<?= $cat['tcat_id'] ?>">
                                                                <?= htmlspecialchars($cat['tcat_name']) ?> (<?= $cat['product_count'] ?>)
                                                            </option>
                                                        <?php 
                                                            endforeach;
                                                        endif;
                                                        ?>
                                                    </select>
                                                </div>
                                                
                                                <div class="toolbox-item toolbox-sort select-box text-dark ml-2">
                                                   
                                                    <select id="filtre-tri" class="form-control">
                                                        <option value="">Trier par</option>
                                                        <option value="recent">Plus récents</option>
                                                        <option value="prix_asc">Prix croissant</option>
                                                        <option value="prix_desc">Prix décroissant</option>
                                                    </select>
                                                </div>
                                                
                                                <div class="toolbox-item toolbox-sort select-box text-dark ml-2">
                                                   
                                                    <select id="filtre-offre" class="form-control">
                                                        <option value="">Tous les produits</option>
                                                        <option value="1">⚡ Offres spéciales</option>
                                                    </select>
                                                </div>
                                                
                                                <div class="toolbox-item toolbox-sort select-box text-dark ml-2">
                                                   
                                                    <select id="filtre-recommande" class="form-control">
                                                        <option value="">Tous</option>
                                                        <option value="1">⭐ Recommandés</option>
                                                        <option value="populaire">🔥 Populaires</option>
                                                        <option value="nouveaux">🆕 Nouveautés</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </ul>
                                    </div>
                                    
                                    <!-- Widget: Offres Spéciales -->
                                   <!-- <div class="widget widget-collapsible widget-offers">
                                        <h3 class="widget-title"><span><i class="w-icon-sale"></i> Offres Spéciales</span></h3>
                                        <ul class="widget-body filter-items">
                                            <li><a href="#" class="offer-filter active" data-offre="" data-name="Tous">Tous les produits</a></li>
                                            <li><a href="#" class="offer-filter" data-offre="1" data-name="Offres">⚡ Produits en offre</a></li>
                                        </ul>
                                    </div> -->
                                     
                                    <?php
                                    // Widget: coupons (show only if found)
                                    $couponStmt = $pdo->prepare("SELECT id, title, expires_at, short_desc FROM tbl_coupons WHERE boutique_id = ? AND active = 1 ORDER BY expires_at ASC LIMIT 1");
                                    try { $couponStmt->execute([$boutique_id]); } catch (Exception $e) { $coupon = null; }
                                    $coupon = $couponStmt->fetch(PDO::FETCH_ASSOC);

                                    if ($coupon): ?>
                                    <div class="widget widget-collapsible widget-coupons">
                                        <h3 class="widget-title"><span>Coupon</span></h3>
                                        <div class="widget-body small">
                                            <strong><?= htmlspecialchars($coupon['title']) ?></strong>
                                            <?php if (!empty($coupon['short_desc'])): ?><div><?= htmlspecialchars($coupon['short_desc']) ?></div><?php endif; ?>
                                            <?php if (!empty($coupon['expires_at'])): ?><div class="text-muted">Expire: <?= date('d/m/Y', strtotime($coupon['expires_at'])) ?></div><?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>

                                    <?php
                                    // Widget: opening hours (compact)
                                    $hours = $boutique['opening_hours'] ?? $boutique['hours'] ?? '';
                                    if ($hours): ?>
                                    <div class="widget widget-collapsible widget-time">
                                        <h3 class="widget-title"><span><i class="far fa-clock"></i> Horaires</span></h3>
                                        <div class="widget-body small">
                                            <?= nl2br(htmlspecialchars($hours)) ?>
                                        </div>
                                    </div>
                                    <?php else: ?>
                                    <div class="widget widget-collapsible widget-time">
                                        <h3 class="widget-title"><span><i class="far fa-clock"></i> Horaires</span></h3>
                                        <div class="widget-body small text-muted mt-2">🕒 Commandes en ligne 24h/24</div>
                                    </div>
                                    <?php endif; ?>

                                    <?php
                                    // Widget: delivery rules (compact)
                                    $delivery = $boutique['delivery_rules'] ?? $boutique['delivery_time'] ?? '';
                                    ?>
                                    <div class="widget widget-collapsible">
                                        <h3 class="widget-title"><span><i class="w-icon-truck"></i> Livraison</span></h3>
                                        <div class="widget-body small text-muted">
                                            🚚 Livraison disponible<br>
                                            📦 Expédition selon destination<br>
                                            🚚 Délais variables selon la zone
                                              </div>
                                    </div>

                                    <?php
                                    // Widget: location/map - show map only when we have an address
                                    if (!empty($store_address)): ?>
                                    <!--<div class="widget widget-collapsible widget-location">
                                        <h3 class="widget-title"><span>Emplacement</span></h3>
                                        <div class="widget-body small">
                                            <div class="text-muted mb-2"><?= htmlspecialchars($store_address) ?></div>
                                           
                                        </div>
                                    </div>-->
                                    <?php endif; ?>
                                    <!-- End of Widget -->
                                    <div class="widget widget-collapsible widget-products">
                                        <h3 class="widget-title"><span> Meilleures ventes</span></h3>
                                        <div class="widget-body">
                                          
  
   
    <div class="row best-sellers" data-id-boutique="<?php echo $id_boutique; ?>">
      <p>Chargement des meilleures ventes...</p>
    </div>


                                           
                                            
                                        </div>
                                    </div>
                                    <!-- End of Widget -->
                                </div>
                            </div>
                        </aside>
                        <!-- End of Sidebar -->




                        <div class="main-content">
                            <div class="tab tab-nav-underline tab-nav-boxed tab-vendor-wcfm">
                                <ul class="nav nav-tabs">
                                    <li class="nav-item">
                                        <a href="#tab-1" class="nav-link active">Produits</a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="#tab-2" class="nav-link">À propos</a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="#tab-3" class="nav-link">Politiques</a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="#tab-4" class="nav-link">Avis(<?= $total_reviews ?>)

                                        </a>
                                    </li>
                                </ul>

                                 <!-- Start of Vendor Search Wrapper -->
                    <div class="vendor-search-wrapper">
                        <form class="vendor-search-form">
                            <input type="email" class="form-control mr-4 bg-white" name="vendor" id="vendor"
                                placeholder="Search Vendors" />
                            <button class="btn btn-primary btn-rounded" type="submit">Apply</button>
                        </form>
                        <!-- End of Vendor Search Form -->
                    </div>
                    <!-- End of Vendor Search Wrapper -->
                                <div class="tab-content">
                                    <div class="tab-pane active" id="tab-1">
                                        <nav class="toolbox sticky-toolbox sticky-content fix-top">
                                       
                                            <div class="toolbox-right">
                                                <div class="toolbox-item toolbox-show ">
                                                    <input id="filtre-recherche" class="form-control" placeholder="Rechercher un produit...">
                                                </div>
                                               <!-- <div class="toolbox-item toolbox-layout">
                                                    <a href="vendor-wcfm-store-product-grid.html"
                                                        class="icon-mode-grid btn-layout active">
                                                        <i class="w-icon-grid"></i>
                                                    </a>
                                                    <a href="vendor-wcfm-store-product-list.html"
                                                        class="icon-mode-list btn-layout">
                                                        <i class="w-icon-list"></i>
                                                    </a>
                                                </div>-->
                                            </div>
                                        </nav>
                                        <div  id="produits-resultats" class="product-wrapper row cols-md-3 cols-sm-2 cols-2">

                                        <!-- ====== Info + Résultats ====== -->
<div id="info-produits" class="mb-2 text-muted small" role="status" aria-live="polite"></div>
<div class="row srow" aria-hidden="false">
    <!-- Skeleton initial (removed by AJAX: .skeleton-loader) -->
    <?php for($i=0;$i<8;$i++): ?>
    <div class="col-md-3 col-sm-6 col-6 mb-4 skeleton-loader" aria-hidden="true">
        <div class="skeleton-card" role="presentation">
            <div class="skeleton-img" aria-hidden="true"></div>
            <div class="skeleton-text" style="width: 85%; margin-top: 12px;" aria-hidden="true"></div>
            <div class="skeleton-text" style="width: 60%;" aria-hidden="true"></div>
            <div class="skeleton-text" style="width: 40%; margin-top: 8px;" aria-hidden="true"></div>
            <span class="visually-hidden">Chargement du produit...</span>
        </div>
    </div>
    <?php endfor; ?>
</div>
<div id="pagination-container" class="text-center mt-4" role="navigation" aria-label="Pagination"></div>
                             
                                           
                                        </div>
                                    </div>
                                    <div class="tab-pane" id="tab-2">
                                        <p class="mb-4"><strong>L</strong>orem ipsum dolor sit amet, consectetur
                                            adipiscing elit,
                                            sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.
                                            Venenatis tellus in metus vulputate eu scelerisque felis. Vel
                                            pretium lectus quam id leo in vitae turpis massa. Nunc id cursus
                                            metus aliquam. Libero id faucibus nisl tincidunt eget. Aliquam
                                            id diam maecenas ultricies mi eget mauris.</p>
                                        <p><strong>L</strong>orem ipsum dolor sit amet, consectetur adipiscing elit,
                                            sed do eiusmod tempor incididunt tellus in metus vulputate eu scelerisque
                                            felis. Vel pretium lectus quam id leo. id faucibus nisl tincidunt eget.
                                            Aliquam id diam maecenas ultricies mi eget mauris. ut labore et dolore magna
                                            aliqua. Venenatis.</p>
                                    </div>
                                    <div class="tab-pane" id="tab-3">
                                        <div class="policies-area">
                                            <h3 class="title">Shipping Policy</h3>
                                            <p><strong>L</strong>orem ipsum dolor sit amet, consectetur adipiscing elit,
                                                sed do eiusmod tempor incididunt arcu cursus. Sagittis id consectetur
                                                purus
                                                ut. Tellus rutrum tellus pelle.</p>
                                        </div>
                                        <div class="policies-area">
                                            <h3 class="title">Refund Policy</h3>
                                            <p><strong>L</strong>orem ipsum dolor sit amet, consectetur adipiscing elit,
                                                sed do eiusmod tempor incididunt arcu cursus. Sagittis id consectetur
                                                purus ut. Tellus rutrum tellus pelle.</p>
                                        </div>
                                        <div class="policies-area">
                                            <h3 class="title text-left">Cancellation / Return / Exchange Policy</h3>
                                            <p><strong>L</strong>orem ipsum dolor sit amet, consectetur adipiscing elit,
                                                sed do eiusmod tempor incididunt arcu cursus. Sagittis id consectetur
                                                purus ut. Tellus rutrum tellus pelle.</p>
                                        </div>
                                    </div>










                                    <div class="tab-pane" id="tab-4">

                                    


<!-- ============================= -->
<!-- SECTION AVIS BOUTIQUE -->
<!-- ============================= -->
<div class="container my-5">

    <h3 class="fw-bold mb-3">Avis sur cette boutique</h3>

    

    <?php if ($is_logged_in && $has_purchase): ?>
        <?php if (!$user_review): ?>
            <!-- FORMULAIRE D’AJOUT -->
            <form id="reviewForm" data-action="add">
                <input type="hidden" name="boutique_id" id="boutique_id" value="<?= $boutique_id ?>">
                <?php foreach ($criteria as $key => $label): ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold"><?= $label ?></label>
                        <div class="stars-container stars-<?= $key ?>">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="star fa fa-star" data-value="<?= $i ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <input type="hidden" name="<?= $key ?>" value="0">
                    </div>
                <?php endforeach; ?>
                <textarea class="form-control mb-3" name="review_text" placeholder="Partagez votre expérience..." rows="3"></textarea>
                <button type="submit" class="btn btn-primary w-100">Publier</button>
            </form>
        <?php else: ?>
            
            <!-- FORMULAIRE DE MODIFICATION -->
            <form id="reviewForm" data-action="edit" style="display:none;">
                <input type="hidden" id="review_id" name="review_id" value="<?= $user_review['review_id'] ?>">
                <input type="hidden" name="boutique_id" value="<?= $boutique_id ?>">
                <?php foreach ($criteria as $key => $label): 
                    $val = isset($user_review[$key]) ? (int)$user_review[$key] : 0;
                ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold"><?= $label ?></label>
                        <div class="stars-container stars-<?= $key ?>">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="star fa fa-star <?= ($i <= $val ? 'selected' : '') ?>" data-value="<?= $i ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <input type="hidden" name="<?= $key ?>" value="<?= $val ?>">
                    </div>
                <?php endforeach; ?>
                <textarea class="form-control mb-3" name="review_text"><?= htmlspecialchars($user_review['review_text']) ?></textarea>
                <button type="submit" class="btn btn-primary w-100">Mettre à jour</button>
            </form>

            <div id="editDeleteButtons" class="d-flex gap-2">
                <button class="btn btn-warning w-50" id="editReview">Modifier</button>
                <button class="btn btn-danger w-50" id="deleteReview">Supprimer</button>
            </div>
        <?php endif; ?>
    <?php elseif ($is_logged_in): ?>
        <div class="alert alert-info">⚠️ Vous devez avoir acheté dans cette boutique pour laisser un avis.</div>
    <?php else: ?>
        <div class="alert alert-warning">Connectez-vous pour donner votre avis.</div>
    <?php endif; ?>

    <!-- ============================= -->
    <!-- LISTE DES AVIS EXISTANTS -->
    <!-- ============================= -->
<!-- ============================= -->
<!-- SECTION AVIS BOUTIQUE <h3 class="title font-weight-bold mb-5">Reviewsuuuuuuuuuu</h3> -->
<!-- ============================= -->
<div class="review-areas mt-5">

    

    <?php if ($total_reviews > 0): ?>

        <!-- ============================= -->
        <!-- Moyenne globale et critères -->
        <!-- ============================= -->
       

        <!-- ============================= -->
        <!-- Liste des avis utilisateurs -->
        <!-- ============================= -->
        <div id="reviewsList">
             <div class="review-ratings mb-5">
            <div class="review-ratings-left mr-auto">
                <?php foreach ($criteria as $key => $label): ?>
                    <div class="ratings-container">
                        <div class="ratings-full">
                            <span class="ratings" style="width: <?= $avg_ratings[$key] * 20 ?>%;"></span>
                        </div>
                        <label><?= number_format($avg_ratings[$key], 1) ?> <?= htmlspecialchars($label) ?></label>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="review-ratings-right">
                <div class="average-rating">
                    <?= $average_global ?><sub>/5</sub>
                </div>
                <div class="ratings-container">
                    <div class="ratings-full mr-0">
                        <span class="ratings" style="width: <?= $average_global * 20 ?>%;"></span>
                    </div>
                </div>
            </div>
        </div>

            <?php foreach ($reviews as $rev): ?>
                <?php
                    $photo = !empty($rev['photo_profil'])
                        ? "assets/uploads/profil/{$rev['photo_profil']}"
                        : "assets/images/vendor/wcfm/avatar.png";

                    $global_user = round((
                        ($rev['feature_rating'] ?? 0) +
                        ($rev['variety_rating'] ?? 0) +
                        ($rev['flexibility_rating'] ?? 0) +
                        ($rev['delivery_rating'] ?? 0) +
                        ($rev['support_rating'] ?? 0)
                    ) / 5, 1);
                ?>

                <div class="user-wrap border-top pt-4 mt-4">
                    <div class="user-photo">
                        <figure>
                            <img src="<?= htmlspecialchars($photo) ?>" alt="Avatar" width="113" height="112" />
                        </figure>
                        <div class="rated text-center">
                            <label>Note</label>
                            <span class="score"><?= $global_user ?></span>
                        </div>
                    </div>

                    <div class="user-info">
                        <h4 class="user-name"><?= htmlspecialchars($rev['cust_name']) ?></h4>
                        <div class="user-date mb-3">
                            <span><?= date('d/m/Y H:i', strtotime($rev['created_at'])) ?></span>
                        </div>
                        <p><?= nl2br(htmlspecialchars($rev['review_text'])) ?></p>
                    </div>

                    <div class="review-ratings">
                        <?php foreach ($criteria as $key => $label): ?>
                            <div class="ratings-container">
                                <div class="ratings-full">
                                    <span class="ratings" style="width: <?= ($rev[$key] ?? 0) * 20 ?>%;"></span>
                                </div>
                                <label><?= number_format($rev[$key], 1) ?> <?= htmlspecialchars($label) ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>
        <p class="text-muted text-center py-3">Aucun avis n’a encore été publié pour cette boutique.</p>
    <?php endif; ?>
</div>




</div>

<!-- ============================= -->
<!-- Styles et JS -->
<!-- ============================= -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/filtrage-optimise.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
.star {
    font-size: 22px;
    color: #ccc;
    cursor: pointer;
    transition: color 0.2s;
}
.
.category-filter.active {
    font-weight: bold;
    color: #336699;
}star.selected,
.star:hover,
.star:hover ~ .star {
    color: #f8ce0b;
}
</style>

<script>
$(document).ready(function() {
    // 🌟 Sélection des étoiles
    $(document).on('click', '.star', function() {
        const val = $(this).data('value');
        const container = $(this).closest('.stars-container');

        container.find('.star').removeClass('selected');
        $(this).addClass('selected').prevAll().addClass('selected');

        container.next('input[type="hidden"]').val(val);
    });

    // 📝 Soumission du formulaire (ajout / modification)
    $('#reviewForm').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const action = form.data('action');
        const formData = form.serialize() + '&action=' + action;

        $.ajax({
            url: 'ajax_boutique_review.php',
            method: 'POST',
            data: formData,
            dataType: 'json',
            beforeSend: function() {
                Swal.fire({
                    title: 'Traitement...',
                    text: 'Veuillez patienter',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });
            },
            success: function(resp) {
                Swal.close();
                if(resp.success){
                    Swal.fire('✅ Succès', resp.message, 'success');

                    // Mise à jour dynamique
                    $('#reviewsList').html(resp.html);
                    $('#avgRating').text(resp.avg_rating);
                    $('#totalReviews').text(resp.total_reviews);

                    if(action==='add'){
                        form.hide();
                        $('#editDeleteButtons').show();
                    } else {
                        form.hide();
                        $('#editDeleteButtons').show();
                    }

                    // Réinitialiser les étoiles et le texte
                    $('.star').removeClass('selected');
                    $('input[type="hidden"][name$="_rating"]').val(0);
                    $('textarea[name="review_text"]').val('');
                } else {
                    Swal.fire('❌ Erreur', resp.message, 'error');
                }
            },
            error: function(xhr){
                Swal.close();
                console.error(xhr.responseText);
                Swal.fire('🚨 Erreur serveur', 'Vérifiez la console pour plus de détails.', 'error');
            }
        });
    });

    // ✏️ Bouton modifier avis
    $(document).on('click', '#editReview', function() {
        $('#reviewForm').show().data('action', 'edit');
        $('#editDeleteButtons').hide();
        $('html, body').animate({scrollTop: $('#reviewForm').offset().top - 100}, 500);
    });

    // 🗑️ Bouton supprimer avis
    $(document).on('click', '#deleteReview', function() {
        const reviewId = $('#review_id').val();
        const boutiqueId = $('#boutique_id').val();

        Swal.fire({
            title: 'Confirmer la suppression ?',
            text: "Cette action est irréversible.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Oui, supprimer',
            cancelButtonText: 'Annuler'
        }).then((result) => {
            if(!result.isConfirmed) return;

            $.ajax({
                url: 'ajax_boutique_review.php',
                type: 'POST',
                data: { action: 'delete', review_id: reviewId, boutique_id: boutiqueId },
                dataType: 'json',
                beforeSend: function(){
                    Swal.fire({
                        title:'Suppression...',
                        text:'Veuillez patienter',
                        allowOutsideClick:false,
                        didOpen: () => Swal.showLoading()
                    });
                },
                success: function(resp){
                    Swal.close();
                    if(resp.success){
                        Swal.fire('🗑️ Supprimé', resp.message, 'success');

                        // Réinitialiser le formulaire
                        $('#reviewForm').data('action','add').show();
                        $('#editDeleteButtons').hide();
                        $('#reviewsList').html(resp.html);
                        $('#avgRating').text(resp.avg_rating);
                        $('#totalReviews').text(resp.total_reviews);

                        $('.star').removeClass('selected');
                        $('input[type="hidden"][name$="_rating"]').val(0);
                        $('textarea[name="review_text"]').val('');
                    } else {
                        Swal.fire('❌ Erreur', resp.message, 'error');
                    }
                },
                error: function(xhr){
                    Swal.close();
                    console.error(xhr.responseText);
                    Swal.fire('🚨 Erreur serveur', 'Vérifiez la console.', 'error');
                }
            });
        });
    });
});
</script>
<script>
// Send visit + page_view events for this boutique page
(function(){
    try {
        var BID = <?= json_encode($id_boutique) ?>;
        if (!BID) return;
        
        // 1. Track visit (once per session) - MUST include page field
        var visitPayload = {
            event_type: 'visit',
            boutique_id: BID,
            page: 'boutique',
            event_value: { path: location.pathname, ref: document.referrer }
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
        
        // 2. Track page_view
        var payload = {
            event_type: 'page_view',
            boutique_id: BID,
            page: 'boutique',
            event_value: { path: location.pathname, ref: document.referrer }
        };

        console.log('Analytics: Sending page_view', payload);

        if (typeof EVANTO_Analytics !== 'undefined' && EVANTO_Analytics.track) {
            EVANTO_Analytics.track(payload)
                .then(function(res){ console.log('Page_view response:', res); })
                .catch(function(err){ console.error('Page_view error:', err); });
        } else {
            fetch('ajax_track_event.php', { 
                method: 'POST', 
                headers: { 'Content-Type': 'application/json' }, 
                body: JSON.stringify(payload),
                keepalive: true 
            })
            .then(function(r){ return r.json(); })
            .then(function(json){ console.log('Page_view response:', json); })
            .catch(function(err){ console.error('Page_view error:', err); });
        }
    } catch (e) {
        console.error('Analytics exception:', e);
    }
})();
</script>






                                    
                                    
                                      

                                      


                                        
                                        <!-- End of Reveiw Area -->
                                    </div>












                                </div>
                            </div>
                        </div>
                        <!-- End of Main Content -->
                    </div>
                </div>
            </div>
            <!-- End of Page Content -->
        </main>
        <!-- End of Main -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    const bestSellerSection = document.querySelector(".best-sellers");
    const idBoutique = bestSellerSection.dataset.idBoutique || 0;

    fetchBestSellers(idBoutique);
});

function fetchBestSellers(idBoutique) {
    fetch("best_sellers.php", {
        method: "POST",
        headers: {"Content-Type": "application/x-www-form-urlencoded"},
        body: "id_boutique=" + encodeURIComponent(idBoutique)
    })
    .then(response => response.json())
    .then(data => {
        console.log("Données reçues :", data);
        displayBestSellers(data);
    })
    .catch(error => {
        console.error("Erreur lors du chargement :", error);
        document.querySelector(".best-sellers").innerHTML = "<p>Erreur de chargement des produits.</p>";
    });
}

function displayBestSellers(products) {
    const container = document.querySelector(".best-sellers");
    container.innerHTML = "";

    if (!products || products.length === 0 || products.error) {
        container.innerHTML = "<p>Aucune vente enregistrée pour cette boutique.</p>";
        return;
    }

    products.forEach(product => {
        const rating = Math.round(product.avg_rating || 0);
        const imageUrl = product.image_url || (product.p_featured_photo ? `boutique/admin_fin/assets/uploads/${product.p_featured_photo}` : "assets/images/shop/default.jpg");
        let stars = "";
        for (let i = 1; i <= 5; i++) {
            stars += i <= rating
                ? '<i class="fas fa-star text-warning"></i>'
                : '<i class="far fa-star text-muted"></i>';
        }

        const productHTML = `
            <div class="product product-widget">
                                                <figure class="product-media">
                                                    <a href="cart.php?id=${product.p_id}">
                                                        <img src="${imageUrl}" alt="${product.p_name}" width="100"
                                                            height="106" />
                                                    </a>
                                                </figure>
                                                <div class="product-details">
                                                    <h4 class="product-name">
                                                        <a href="cart.php?id=${product.p_id}">${product.p_name}</a>
                                                    </h4>
                                                    <div class="ratings-container">
                                                         ${stars}
                                                    </div>
                                                    <div class="product-price">${product.p_current_price} ${product.devise || 'FC'}</div>
                                                    ${product.p_old_price && product.p_old_price > product.p_current_price
                                                     ? `<small class="text-decoration-line-through text-muted">${product.p_old_price} ${product.devise || 'FC'}</small>` : ""}
                                                </div>
                                            </div>
        `;
        container.innerHTML += productHTML;
    });
}
</script>
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
const BOUTIQUE_ID = <?= json_encode($id_boutique) ?>;
let page = 1, loading=false, has_more=true, currentXHR=null;

// ========== FONCTIONS UTILITAIRES POUR LA FLUIDITÉ ==========

// Feedback visuel rapide lors du filtrage
function showFilterFeedback(message, duration = 1500) {
    const feedback = $('<div class="filter-feedback show"></div>').text(message);
    $('body').append(feedback);
    setTimeout(() => {
        feedback.removeClass('show');
        setTimeout(() => feedback.remove(), 300);
    }, duration);
}

// Smooth scroll vers les résultats
function scrollToResults() {
    const resultsTop = $('#produits-resultats').offset().top - 100;
    $('html, body').animate({ scrollTop: resultsTop }, 300);
}

// Mise à jour du compteur de produits
function updateProductCount(current, total) {
    const text = total > 0 
        ? `Affichage de ${current} sur ${total} produit${total > 1 ? 's' : ''}`
        : 'Aucun produit trouvé';
    $('#info-produits').html(`<i class="w-icon-list"></i> ${text}`).fadeIn(200);
}

function loaderHTML(){ return ''; }

function chargerProduits(reset=false){
    if(loading && currentXHR) currentXHR.abort();
    if(reset){ 
        page=1; 
        has_more=true; 
        // Afficher skeleton pendant le chargement
        let skeletons = '';
        for(let i = 0; i < 8; i++) {
            skeletons += '<div class="col-md-3 col-sm-6 col-6 mb-4 skeleton-loader"><div class="skeleton-card"><div class="skeleton-img"></div><div class="skeleton-text" style="width:85%"></div><div class="skeleton-text" style="width:60%"></div><div class="skeleton-text" style="width:40%"></div></div></div>';
        }
        $('#produits-resultats').html(skeletons); 
    }

    if(!has_more) return;
    loading=true;

    const payload = {
        id_boutique: BOUTIQUE_ID,
        cust_id: <?= json_encode($_SESSION['customer']['cust_id'] ?? 0) ?>,
        categorie: $('#filtre-categorie').val() || '',
        tri: $('#filtre-tri').val() || '',
        recherche: $.trim($('#filtre-recherche').val()) || '',
        offre: $('#filtre-offre').val() || '',
        recommande: $('#filtre-recommande').val() || '',
        page: page
    };

    console.log('Chargement produits:', payload);
    
    currentXHR = $.ajax({
        url: 'ajax_filtre_boutique.php',
        method: 'POST',
        data: payload,
        timeout: 15000,
        dataType: 'json',
        beforeSend: function() {
            // Ajouter skeleton si première page
            if(page === 1 && $('#produits-resultats .skeleton-loader').length === 0) {
                let skeletons = '';
                for(let i = 0; i < 8; i++) {
                    skeletons += '<div class="col-md-3 col-sm-6 col-6 mb-4 skeleton-loader"><div class="skeleton-card"><div class="skeleton-img"></div><div class="skeleton-text" style="width:85%"></div><div class="skeleton-text" style="width:60%"></div><div class="skeleton-text" style="width:40%"></div></div></div>';
                }
                $('#produits-resultats').html(skeletons);
            }
        },
        success: function(res){
            console.log('Réponse AJAX:', res);
            $('#produits-resultats').removeClass('loading');
            $('#produits-resultats .skeleton-loader').remove();
            
            if(!res || res.status === 'error'){
                $('#produits-resultats').html("<div class='col-12 text-center text-danger'>" + (res.message || 'Erreur inconnue') + "</div>");
                loading=false;
                return;
            }

            const rowsLoaded = res.rows_count || 0;
            if(page===1) {
                $('#produits-resultats').html(res.html);
                // Feedback visuel pour le premier chargement
                if(reset) {
                    showFilterFeedback(`✓ ${res.total} produit${res.total > 1 ? 's' : ''} trouvé${res.total > 1 ? 's' : ''}`);
                    scrollToResults();
                }
            }
            else $('#produits-resultats').append(res.html);

            // ====== IMPORTANT: Initialiser les compteurs après insertion HTML ======
            console.log('🔄 Initialisation des compteurs après chargement AJAX...');
            initCountdowns();

            // ====== Calcul correct de debut/fin ======
            const totalDisplayed = $('#produits-resultats .product-wrap').length;
            updateProductCount(totalDisplayed, res.total);

            has_more = res.has_more;
            page++;
            loading=false;
        },
        error: function(xhr,status,error){
            console.error('Erreur AJAX:', status, error);
            if(status!=='abort'){
                $('#produits-resultats .skeleton-loader').remove();
                let errorMsg = 'Erreur lors du chargement des produits.';
                if(status === 'timeout') errorMsg = 'Le serveur met trop de temps à répondre. Veuillez réduire vos critères de recherche ou réessayer.';
                if(xhr.responseText) {
                    try {
                        const errJson = JSON.parse(xhr.responseText);
                        errorMsg = errJson.message || errorMsg;
                    } catch(e) {}
                }
                $('#produits-resultats').html("<div class='col-12 text-center text-danger'>" + errorMsg + "</div>");
                loading=false;
            }
        }
    });
}

// ====== Filtre par catégorie (sidebar) - IMMEDIAT ======
$(document).on('click', '.category-filter', function(e){
    e.preventDefault();
    e.stopPropagation();
    
    const $this = $(this);
    const categoryId = $this.attr('data-category') || '';
    const categoryName = $this.text();
    
    log('=== CLIC CATÉGORIE ===');
    log('Categorie ID:', categoryId, '(type:', typeof categoryId, ')');
    log('Nom:', categoryName);
    
    // Feedback visuel sidebar
    $('.category-filter').removeClass('active');
    $this.addClass('active');
    
    // Mise à jour du select toolbar (synchronisation)
    $('#filtre-categorie').val(categoryId);
    log('Select filtre-categorie synchronisé:', $('#filtre-categorie').val());
    
    // Exécution IMMEDIATE
    chargerProduits(true);
    
    return false;
});

// ====== Filtre par offres spéciales (sidebar) - IMMEDIAT ======
$(document).on('click', '.offer-filter', function(e){
    e.preventDefault();
    e.stopPropagation();
    
    const $this = $(this);
    const offerValue = $this.attr('data-offre') || '';
    const offerName = $this.text();
    
    log('=== CLIC OFFRE ===');
    log('Offre:', offerValue, '(type:', typeof offerValue, ')');
    log('Nom:', offerName);
    
    // Feedback visuel
    $('.offer-filter').removeClass('active');
    $this.addClass('active');
    
    // Mise à jour du select
    $('#filtre-offre').val(offerValue);
    log('Select filtre-offre mis à jour:', $('#filtre-offre').val());
    
    // Exécution IMMEDIATE
    chargerProduits(true);
    
    return false;
});

// ====== Scroll infini - OPTIMISÉ ======
let scrollTimeout;
$(window).on('scroll', function(){
    if(loading || !has_more) return;
    clearTimeout(scrollTimeout);
    // Délai réduit à 150ms pour plus de réactivité
    scrollTimeout = setTimeout(() => {
        if($(window).scrollTop() + $(window).height() > $(document).height() - 250){
            chargerProduits();
        }
    }, 150);
});

// ====== Premier chargement et initialisation ======
$(document).ready(function(){
    console.log('🎬 Page chargée, initialisation des filtres...');
    
    // Vérifier que tous les selects existent
    console.log('📋 Selects trouvés:');
    console.log('  - filtre-categorie:', $('#filtre-categorie').length);
    console.log('  - filtre-tri:', $('#filtre-tri').length);
    console.log('  - filtre-offre:', $('#filtre-offre').length);
    console.log('  - filtre-recommande:', $('#filtre-recommande').length);
    
    // ====== Gestion filtres - RÉPONSE IMMÉDIATE ======
    $('#filtre-categorie, #filtre-tri, #filtre-offre, #filtre-recommande').on('change', function(){
        console.log('🔥 FILTRE CHANGÉ:', this.id, '=', $(this).val());
        
        // Si changement de catégorie, synchroniser la sidebar
        if(this.id === 'filtre-categorie') {
            const categoryId = $(this).val();
            $('.category-filter').removeClass('active');
            $('.category-filter[data-category="' + categoryId + '"]').addClass('active');
            console.log('✅ Catégorie:', categoryId);
        }
        
        // Si changement d'offre, synchroniser la sidebar
        if(this.id === 'filtre-offre') {
            const offerValue = $(this).val();
            $('.offer-filter').removeClass('active');
            $('.offer-filter[data-offre="' + offerValue + '"]').addClass('active');
            console.log('✅ Offre:', offerValue);
        }
        
        // Feedback visuel
        $(this).css('opacity', '0.6');
        setTimeout(() => $(this).css('opacity', '1'), 150);
        
        console.log('🚀 Chargement IMMÉDIAT...');
        chargerProduits(true);
    });
    
    // ====== Recherche instantanée ======
    let searchTimeout;
    $('#filtre-recherche').on('keyup input', function(){
        clearTimeout(searchTimeout);
        const val = $.trim($(this).val());
        if(val.length === 0 || val.length >= 2){
            searchTimeout = setTimeout(() => chargerProduits(true), 0);
        }
    });
    
    // ====== Aperçu rapide produit ======
    $(document).on('click', '.btn-quickview', function(e){
        e.preventDefault();
        const productId = $(this).data('product-id');
        
        if(!productId) {
            console.error('ID produit manquant pour l\'aperçu');
            return;
        }
        
        console.log('🔍 Aperçu rapide du produit:', productId);
        
        // Ouvrir dans un nouvel onglet ou modal
        window.open('cart.php?id=' + productId, '_blank');
    });
    
    // Premier chargement des produits
    console.log('🚀 Chargement initial des produits...');
    chargerProduits(true);
    // Note: initCountdowns() sera appelé automatiquement après le chargement AJAX
});

// ====== Countdown initializer (for AJAX-inserted product cards) ======
function startCountdownElem(el){
    const $el = $(el);
    
    // Si déjà initialisé, arrêter l'ancien interval et réinitialiser
    if($el.data('countdown-initialized')) {
        const oldInterval = $el.data('countdown-interval');
        if(oldInterval) clearInterval(oldInterval);
    }
    
    let until = $el.data('until');
    console.log('🕐 Countdown init for:', until, 'Element:', el);
    
    if(!until) {
        console.warn('⚠️ No until date found');
        return;
    }
    
    // Normaliser le format de date
    until = String(until).replace(/-/g,'/');
    const target = new Date(until);
    
    console.log('🎯 Target date:', target, 'Now:', new Date());
    
    if(isNaN(target.getTime())) {
        console.error('❌ Invalid date:', until);
        return;
    }

    const productId = $el.data('product-id');
    const $productWrap = $el.closest('.product-wrap');
    let interval = null;
    let lastState = 'normal'; // Suivre l'état pour éviter les changements répétitifs

    function tick(){
        const now = new Date();
        let diff = Math.max(0, Math.floor((target - now)/1000));
        
        // Si le temps est écoulé (diff <= 0)
        if(diff <= 0) {
            clearInterval(interval);
            console.log('⏰ Countdown expired for product #' + productId);
            
            // Retirer la classe urgent-offer
            $productWrap.removeClass('urgent-offer');
            
            // Animation de disparition du countdown
            $el.closest('.product-countdown-container').fadeOut(400, function(){
                $(this).remove();
            });
            
            // Retire le badge "Offre spéciale" du produit avec animation
            $productWrap.find('.badge.bg-danger').fadeOut(300, function(){
                $(this).remove();
            });
            
            // Transformer l'affichage des prix : l'ancien prix (old-price) devient le prix actif
            const $priceContainer = $productWrap.find('.product-price');
            const $oldPrice = $priceContainer.find('.old-price');
            const $newPrice = $priceContainer.find('.new-price');
            
            if($oldPrice.length > 0 && $newPrice.length > 0) {
                // Récupérer l'ancien prix (prix d'origine avant promotion)
                const originalPrice = $oldPrice.text().trim();
                
                // Animer la transition des prix
                $priceContainer.fadeOut(300, function(){
                    // Remplacer par le prix d'origine seul (sans rouge, prix normal)
                    $(this).html(originalPrice).css({
                        'color': '#333',
                        'font-size': '18px',
                        'font-weight': '700'
                    }).fadeIn(400);
                });
                
                console.log('💰 Prix mis à jour: prix promo supprimé, prix d\'origine restauré:', originalPrice);
            }
            
            // Afficher un message temporaire "Offre expirée"
            const $productMedia = $productWrap.find('.product-media');
            $productMedia.append('<div class="offer-expired-badge" style="position:absolute;top:10px;right:10px;background:rgba(108,117,125,0.95);color:#fff;padding:8px 15px;border-radius:6px;font-size:13px;font-weight:700;z-index:10;">✓ Offre expirée</div>');
            
            // Retirer le message après 3 secondes
            setTimeout(function(){
                $productWrap.find('.offer-expired-badge').fadeOut(300, function(){
                    $(this).remove();
                });
            }, 3000);
            
            // Appel AJAX pour mettre à jour côté serveur
            if(productId) {
                fetch('ajax_expire_offer.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'product_id=' + encodeURIComponent(productId)
                }).then(function(response){
                    return response.json();
                }).then(function(data){
                    if(data.status === 'success') {
                        console.log('✅ Offre expirée mise à jour côté serveur pour produit #' + productId);
                    }
                }).catch(function(e){ 
                    console.log('⚠️ Expiration update failed:', e); 
                });
            }
            
            return; // Arrêter la fonction
        }
        
        // Calculer les jours, heures, minutes, secondes
        const days = Math.floor(diff/86400); 
        diff %= 86400;
        const hours = Math.floor(diff/3600); 
        diff %= 3600;
        const mins = Math.floor(diff/60); 
        const secs = diff % 60;
        
        // Mise à jour des unités séparées
        $el.find('[data-type="days"]').text(String(days).padStart(2,'0'));
        $el.find('[data-type="hours"]').text(String(hours).padStart(2,'0'));
        $el.find('[data-type="mins"]').text(String(mins).padStart(2,'0'));
        $el.find('[data-type="secs"]').text(String(secs).padStart(2,'0'));
        
        // ===== SYSTÈME D'ÉTATS VISUELS AMÉLIORÉ =====
        let newState = 'normal';
        const $icon = $el.find('.countdown-icon');
        
        // État FINAL: Moins de 1 minute (60 secondes)
        if(days === 0 && hours === 0 && mins === 0 && secs < 60) {
            newState = 'final';
            if(lastState !== 'final') {
                $el.removeClass('normal warning critical').addClass('final');
                $icon.text('💥');
                $productWrap.addClass('urgent-offer');
                console.log('🚨 FINAL: Moins de 1 minute pour produit #' + productId);
            }
        }
        // État CRITICAL: Moins de 5 minutes
        else if(days === 0 && hours === 0 && mins < 5) {
            newState = 'critical';
            if(lastState !== 'critical') {
                $el.removeClass('normal warning final').addClass('critical');
                $icon.text('🔥');
                $productWrap.addClass('urgent-offer');
                console.log('🔥 CRITICAL: Moins de 5 minutes pour produit #' + productId);
            }
        }
        // État WARNING: Moins de 1 heure
        else if(days === 0 && hours === 0 && mins < 60) {
            newState = 'warning';
            if(lastState !== 'warning') {
                $el.removeClass('normal critical final').addClass('warning');
                $icon.text('⚡');
                $productWrap.removeClass('urgent-offer');
                console.log('⚠️ WARNING: Moins de 1 heure pour produit #' + productId);
            }
        }
        // État WARNING aussi: Moins de 6 heures
        else if(days === 0 && hours < 6) {
            newState = 'warning';
            if(lastState !== 'warning') {
                $el.removeClass('normal critical final').addClass('warning');
                $icon.text('⚡');
                $productWrap.removeClass('urgent-offer');
                console.log('⚠️ WARNING: Moins de 6 heures pour produit #' + productId);
            }
        }
        // État NORMAL: Plus de 6 heures
        else {
            newState = 'normal';
            if(lastState !== 'normal') {
                $el.removeClass('warning critical final').addClass('normal');
                $icon.text('⏱');
                $productWrap.removeClass('urgent-offer');
            }
        }
        
        lastState = newState;
    }
    
    // Premier tick immédiat pour afficher le temps restant
    tick();
    
    // Mettre à jour chaque seconde
    interval = setInterval(tick, 1000);
    
    // Sauvegarder l'état
    $el.data('countdown-initialized', true);
    $el.data('countdown-interval', interval);
    
    console.log('✅ Countdown started for product #' + productId);
}

function initCountdowns(){
    const countdowns = $('.product-countdown');
    console.log('🔍 Found ' + countdowns.length + ' countdown(s) to init');
    countdowns.each(function(){ 
        startCountdownElem(this); 
    });
}
</script>

<!-- Active users ping: envoie un heartbeat au serveur pour mettre à jour tbl_active_users -->
<script>
(function(){
    var BID = <?= json_encode($id_boutique) ?>;
    if (!BID) return;
    var PAGE = 'boutique'; // ou 'product' / 'categories' selon la page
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


         <?php  require('partials/footer.php');?>
         <!-- Plugin JS File -->
    <script src="assets/vendor/jquery/jquery.min.js"></script>
    <script src="assets/vendor/jquery.plugin/jquery.plugin.min.js"></script>
    <script src="assets/vendor/sticky/sticky.min.js"></script>
    <script src="assets/vendor/imagesloaded/imagesloaded.pkgd.min.js"></script>
    <script src="assets/vendor/jquery.countdown/jquery.countdown.min.js"></script>
    <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
    <script src="assets/vendor/magnific-popup/jquery.magnific-popup.min.js"></script>
    <script src="assets/vendor/jquery.gmap/jquery.gmap.min.js"></script>

    <!-- Main JS -->
    <script src="assets/js/main.min.js"></script>
    <script src="assets/js/analytics.js"></script>

    <script src="https://maps.googleapis.com/maps/api/js?key="></script>
    <script>

        /*
        Map Settings

            Find the Latitude and Longitude of your address:
                - https://www.latlong.net/
                - http://www.findlatitudeandlongitude.com/find-address-from-latitude-and-longitude/

        */

        // Map Markers
        var mapMarkers = [{
            address: "New York, NY 10017",
            html: "<strong>New York Office<\/strong><br>New York, NY 10017",
            popup: true
        }];

        // Map Initial Location
        var initLatitude = 40.75198;
        var initLongitude = -73.96978;

        // Map Extended Settings
        var mapSettings = {
            controls: {
                draggable: !window.Wolmart.isMobile,
                panControl: true,
                zoomControl: true,
                mapTypeControl: true,
                scaleControl: true,
                streetViewControl: true,
                overviewMapControl: true
            },
            scrollwheel: false,
            markers: mapMarkers,
            latitude: initLatitude,
            longitude: initLongitude,
            zoom: 11
        };

        var map = $('#googlemaps').gMap(mapSettings);

        // Map text-center At
        var mapCenterAt = function (options, e) {
            e.preventDefault();
            $('#googlemaps').gMap("centerAt", options);
        }

    </script>
</body>

</html>