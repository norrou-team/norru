<?php
ob_start();
session_start();
include("style/admin/inc/config.php");
include("style/admin/inc/functions.php");
include("style/admin/inc/CSRF_Protect.php");
$csrf = new CSRF_Protect();

// Récupération des filtres AJAX
$search = $_GET['search'] ?? '';
$type = $_GET['type_boutique'] ?? '';
$pays = $_GET['pays'] ?? '';
$ville = $_GET['ville'] ?? '';
$orderby = $_GET['orderby'] ?? 'new-old';

// Requête SQL principale avec jointures
$sql = "
SELECT 
    b.*, 
    c.cust_name, c.cust_email, c.cust_phone, c.cust_city, c.cust_country, c.cust_address,
    t.country_name,
    tb.type_boutique_nom
FROM tbl_boutiques b
JOIN tbl_customer c ON b.id_proprietaire = c.cust_id
LEFT JOIN tbl_country t ON c.cust_country = t.country_id
LEFT JOIN type_boutique tb ON b.type_boutique = tb.id
WHERE b.actif = 1
";

// Filtres dynamiques
$params = [];

if ($search !== '') {
    $sql .= " AND b.nom_boutique LIKE :search";
    $params[':search'] = "%$search%";
}

if ($type !== '') {
    $sql .= " AND b.type_boutique = :type";
    $params[':type'] = $type;
}

if ($pays !== '') {
    $sql .= " AND t.country_id = :pays";
    $params[':pays'] = $pays;
}

if ($ville !== '') {
    $sql .= " AND c.cust_city LIKE :ville";
    $params[':ville'] = "%$ville%";
}

// Tri dynamique
switch ($orderby) {
    case 'old-new':
        $sql .= " ORDER BY b.date_creation ASC";
        break;
    case 'new-old':
        $sql .= " ORDER BY b.date_creation DESC";
        break;
    case 'a-z':
        $sql .= " ORDER BY b.nom_boutique ASC";
        break;
    case 'z-a':
        $sql .= " ORDER BY b.nom_boutique DESC";
        break;
    default:
        $sql .= " ORDER BY b.date_creation DESC";
}

// Exécution
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$boutiques = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fonction pour formater le nombre d'articles
function formatProductCount($count) {
    if ($count >= 1000) {
        return round($count / 1000, 1) . 'K';
    }
    return $count;
}

// ====== AFFICHAGE ======
if (count($boutiques) > 0):
    foreach ($boutiques as $b):
        $logo = "uploads/boutiques/{$b['id']}.jpg";
        if (!file_exists($logo)) {
            $logo = "assets/images/vendor/dokan/default.jpg";
        }
?>

<?php 
$boutique_id = $b['id'];
$is_logged_in = isset($_SESSION['customer']['cust_id']);
$cust_id = $is_logged_in ? $_SESSION['customer']['cust_id'] : null;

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
    SELECT r.*, c.cust_name, c.photo_profil 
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

// Slider : première image disponible
    $stmtSlider = $pdo->prepare("SELECT photo FROM tbl_slider WHERE nom_boutique = ? ORDER BY position ASC LIMIT 1");
    $stmtSlider->execute([$b['nom_boutique']]);
    $slider = $stmtSlider->fetch(PDO::FETCH_ASSOC);
    $slider_photo = $slider['photo'] ?? 'assets/images/vendor/dokan/default.jpg';


    // Slider : première image disponible
    $stmtSlider = $pdo->prepare("SELECT logo FROM tbl_settings WHERE nom_boutique = ?  LIMIT 1");
    $stmtSlider->execute([$b['nom_boutique']]);
    $slider = $stmtSlider->fetch(PDO::FETCH_ASSOC);
    $logo_photo = $slider['logo'] ?? 'assets/images/vendor/dokan/default.jpg';

    // Compter le nombre de produits actifs de la boutique
    $stmtProducts = $pdo->prepare("SELECT COUNT(*) FROM tbl_product WHERE nom_boutique = ? AND p_is_active = 1");
    $stmtProducts->execute([$b['nom_boutique']]);
    $product_count = (int)$stmtProducts->fetchColumn();
    $product_display = formatProductCount($product_count);

?>
   <div class="store-wrap mb-5 col-lg-4 col-md-6 col-sm-12">
    <div class="store-card-ultra">
        
        <div class="ultra-visual">
            <a href="boutique.php?id=<?php echo $b['id']; ?>" class="visual-link">
                <div class="banner-frame">
                    <?php 
                    $bannerPath = "boutique/admin_fin/assets/uploads/" . htmlspecialchars($b['nom_boutique']) . "/" . htmlspecialchars($slider_photo);
                    $bannerSrc = (!empty($slider_photo) && file_exists($bannerPath)) ? $bannerPath : 'assets/images/default-banner-luxe.jpg';
                    ?>
                    <img src="<?= $bannerSrc ?>" alt="Bannière" class="banner-img">
                    <div class="banner-gradient"></div>
                </div>
            </a>

            <div class="floating-badges">
                <?php if(isset($b['is_verified']) && $b['is_verified']): ?>
                    <span class="badge-verified"><i class="fas fa-check"></i> Vérifié</span>
                <?php endif; ?>
                <button class="btn-like"><i class="far fa-heart"></i></button>
            </div>

            <div class="logo-avatar-frame">
                <div class="logo-inner-glow"></div>
                <div class="logo-rotating-border"></div>
                <?php 
                $logoPath = "assets/uploads/" . htmlspecialchars($logo_photo);
                $logoSrc = (!empty($logo_photo) && file_exists($logoPath)) ? $logoPath : 'assets/images/default-avatar.png';
                ?>
                <div class="logo-image-container">
                    <img src="<?= $logoSrc ?>" alt="Logo <?= htmlspecialchars($b['nom_boutique']) ?>" class="logo-image">
                    <div class="logo-shine-effect"></div>
                </div>
                <div class="logo-quality-badge">
                    <i class="fas fa-shield-alt"></i>
                </div>
            </div>
        </div>

        <div class="ultra-content">
            
            <div class="content-header-row">
                <h3 class="store-name">
                    <a href="boutique.php?id=<?php echo $b['id']; ?>"><?= htmlspecialchars($b['nom_boutique']) ?></a>
                </h3>
                <div class="rating-pill">
                    <i class="fas fa-star"></i>
                    <span><?= number_format($average_global, 1) ?></span>
                </div>
            </div>

            <div class="meta-row">
                <div class="meta-item">
                    <i class="fas fa-map-marker-alt"></i>
                    <span><?= htmlspecialchars($b['cust_city']) ?></span>
                </div>
                <div class="meta-dot"></div>
                <div class="meta-item">
                    <i class="fas fa-shopping-bag"></i>
                    <span><?= $product_display ?> Article<?= $product_count > 1 ? 's' : '' ?></span>
                </div>
            </div>

            <div class="ultra-footer">
                <?php if(isset($_SESSION['customer']['cust_id'])): ?>
                    <a href="contact_vendeur.php?id=<?php echo $_SESSION['customer']['cust_id']; ?>&&send=<?php echo $b['id']; ?>" class="btn-ultra btn-secondary">
                        <i class="far fa-comment-alt"></i>
                    </a>
                <?php else: ?>
                    <a href="login.php" class="btn-ultra btn-secondary"><i class="far fa-comment-alt"></i></a>
                <?php endif; ?>

                <a href="boutique.php?id=<?php echo $b['id']; ?>" class="btn-ultra btn-primary">
                    Visiter la Boutique
                </a>
            </div>

        </div>
    </div>
</div>
<style>
    /* === VARIABLES ULTRA HAUTE GAMME === */
    :root {
        --luxe-noir: #000000;
        --luxe-dark: #0a0a0a;
        --luxe-darker: #020202;
        --luxe-gold: #c5a572;
        --luxe-gold-light: #e4d4b4;
        --luxe-gold-dark: #9d7f4c;
        --luxe-platinum: #e5e5e5;
        --luxe-champagne: #f7e7ce;
        --luxe-gray: #6b7280;
        --luxe-gray-light: #9ca3af;
        --luxe-bg: #ffffff;
        --luxe-bg-alt: #fafafa;
        --luxe-blue: #1e40af;
        --luxe-radius-xl: 32px;
        --luxe-radius: 28px;
        --luxe-radius-md: 20px;
        --luxe-radius-sm: 14px;
        --luxe-shadow-subtle: 0 4px 16px rgba(0, 0, 0, 0.03);
        --luxe-shadow: 0 24px 48px -8px rgba(0, 0, 0, 0.1);
        --luxe-shadow-xl: 0 32px 72px -12px rgba(0, 0, 0, 0.15);
        --luxe-shadow-inner: inset 0 2px 12px rgba(0, 0, 0, 0.04);
        --luxe-transition: all 0.6s cubic-bezier(0.16, 1, 0.3, 1);
        --luxe-transition-fast: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    }

    /* === CONTENEUR CARTE ULTRA HAUTE GAMME === */
    .store-card-ultra {
        background: linear-gradient(165deg, 
            rgba(255,255,255,1) 0%, 
            rgba(250,250,250,1) 50%,
            rgba(248,248,248,1) 100%);
        border-radius: var(--luxe-radius-xl);
        overflow: hidden;
        box-shadow: 
            var(--luxe-shadow),
            0 0 0 1px rgba(197,165,114,0.08),
            inset 0 1px 0 rgba(255,255,255,0.8);
        transition: var(--luxe-transition);
        position: relative;
        height: 100%;
        display: flex;
        flex-direction: column;
        transform-style: preserve-3d;
        perspective: 1200px;
        backdrop-filter: blur(20px);
        isolation: isolate;
    }

    .store-card-ultra::before {
        content: '';
        position: absolute;
        inset: -1px;
        border-radius: var(--luxe-radius-xl);
        padding: 1.5px;
        background: linear-gradient(145deg, 
            var(--luxe-gold) 0%, 
            var(--luxe-gold-light) 35%,
            var(--luxe-platinum) 50%,
            var(--luxe-gold-light) 65%,
            var(--luxe-gold) 100%);
        background-size: 200% 200%;
        -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
        -webkit-mask-composite: xor;
        mask-composite: exclude;
        opacity: 0;
        transition: var(--luxe-transition);
        animation: border-shimmer 4s ease infinite;
    }
    
    @keyframes border-shimmer {
        0%, 100% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
    }

    .store-card-ultra::after {
        content: '';
        position: absolute;
        inset: 0;
        background: radial-gradient(circle at 50% 0%, 
            rgba(197,165,114,0.05) 0%,
            transparent 60%);
        opacity: 0;
        transition: var(--luxe-transition);
        pointer-events: none;
    }

    .store-card-ultra:hover {
        transform: translateY(-16px) scale(1.02);
        box-shadow: 
            var(--luxe-shadow-xl),
            0 0 0 1px rgba(197,165,114,0.2),
            0 0 60px -10px rgba(197,165,114,0.3),
            inset 0 1px 0 rgba(255,255,255,1);
    }
    
    .store-card-ultra:hover::before {
        opacity: 1;
    }
    
    .store-card-ultra:hover::after {
        opacity: 1;
    }

    /* === ZONE VISUELLE PREMIUM === */
    .ultra-visual {
        position: relative;
        height: 260px;
        width: 100%;
        overflow: visible;
        isolation: isolate;
    }
    
    .ultra-visual::before {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg,
            rgba(0,0,0,0) 0%,
            rgba(0,0,0,0.02) 30%,
            rgba(0,0,0,0.05) 100%);
        z-index: 3;
        pointer-events: none;
    }

    .banner-frame {
        height: 100%;
        width: 100%;
        overflow: hidden;
        position: relative;
        border-radius: var(--luxe-radius-xl) var(--luxe-radius-xl) 0 0;
    }

    .banner-frame::after {
        content: '';
        position: absolute;
        inset: 0;
        background: radial-gradient(circle at 30% 40%, 
            rgba(197,165,114,0.18) 0%, 
            rgba(197,165,114,0.08) 40%,
            transparent 70%);
        opacity: 0;
        transition: opacity 0.8s cubic-bezier(0.16, 1, 0.3, 1);
        pointer-events: none;
        z-index: 2;
    }

    .store-card-ultra:hover .banner-frame::after {
        opacity: 1;
    }

    .banner-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: all 1.2s cubic-bezier(0.16, 1, 0.3, 1);
        filter: brightness(0.94) contrast(1.1) saturate(1.02) sepia(0.04);
        transform: scale(1.08);
    }
    
    .store-card-ultra:hover .banner-img {
        transform: scale(1.15) rotate(1.5deg);
        filter: brightness(1) contrast(1.12) saturate(1.08) sepia(0.02);
    }

    .banner-gradient {
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        background: linear-gradient(to bottom, 
            rgba(0,0,0,0) 0%,
            rgba(0,0,0,0.12) 35%, 
            rgba(0,0,0,0.48) 70%, 
            rgba(10,10,10,0.88) 100%);
        backdrop-filter: blur(1.5px);
        -webkit-backdrop-filter: blur(1.5px);
        pointer-events: none;
        z-index: 1;
        transition: backdrop-filter 0.6s ease;
    }
    
    .store-card-ultra:hover .banner-gradient {
        backdrop-filter: blur(2.5px);
        -webkit-backdrop-filter: blur(2.5px);
    }

    /* === BADGES GLASSMORPHISM HAUTE GAMME === */
    .floating-badges {
        position: absolute;
        top: 18px;
        left: 18px;
        right: 18px;
        display: flex;
        justify-content: space-between;
        z-index: 5;
        animation: fadeSlideIn 0.7s cubic-bezier(0.16, 1, 0.3, 1) 0.2s both;
    }

    @keyframes fadeSlideIn {
        from {
            opacity: 0;
            transform: translateY(-25px) scale(0.95);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    .badge-verified {
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(16px) saturate(180%);
        -webkit-backdrop-filter: blur(16px) saturate(180%);
        padding: 7px 14px;
        border-radius: 30px;
        font-size: 11px;
        font-weight: 800;
        color: var(--luxe-dark);
        box-shadow: 0 8px 24px rgba(59, 130, 246, 0.25), 0 0 0 1px rgba(255,255,255,0.5);
        display: flex;
        align-items: center;
        gap: 6px;
        transition: var(--luxe-transition-fast);
        letter-spacing: 0.3px;
        text-transform: uppercase;
    }
    
    .badge-verified:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 32px rgba(59, 130, 246, 0.35), 0 0 0 1px rgba(255,255,255,0.8);
    }
    
    .badge-verified i { 
        color: var(--luxe-gold); 
        font-size: 11px;
        filter: drop-shadow(0 2px 6px rgba(197,165,114,0.5));
        animation: icon-glow 3.5s ease-in-out infinite;
    }
    
    @keyframes icon-glow {
        0%, 100% { 
            transform: scale(1) rotate(0deg);
            filter: drop-shadow(0 2px 6px rgba(197,165,114,0.5));
        }
        50% { 
            transform: scale(1.15) rotate(-8deg);
            filter: drop-shadow(0 4px 12px rgba(197,165,114,0.7));
        }
    }

    .btn-like {
        width: 46px;
        height: 46px;
        border-radius: 50%;
        background: linear-gradient(135deg,
            rgba(255,255,255,0.98) 0%,
            rgba(250,250,250,0.96) 100%);
        backdrop-filter: blur(28px) saturate(200%);
        -webkit-backdrop-filter: blur(28px) saturate(200%);
        border: 1px solid rgba(197,165,114,0.12);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--luxe-noir);
        cursor: pointer;
        transition: var(--luxe-transition);
        box-shadow: 
            0 12px 40px rgba(0,0,0,0.08),
            0 0 0 1.5px rgba(255,255,255,0.95),
            inset 0 2px 0 rgba(255,255,255,1);
        font-size: 19px;
    }
    
    .btn-like:hover { 
        transform: scale(1.15) rotate(10deg);
        background: linear-gradient(135deg,
            rgba(254,242,242,0.98) 0%,
            rgba(252,231,243,0.96) 100%);
        color: #dc2626; 
        box-shadow: 
            0 16px 48px rgba(220,38,38,0.25),
            0 0 0 2px rgba(220,38,38,0.1),
            inset 0 2px 0 rgba(255,255,255,1);
        border-color: rgba(220,38,38,0.2);
    }
    
    .btn-like:active {
        transform: scale(0.88) rotate(10deg);
        box-shadow: 
            0 8px 24px rgba(220,38,38,0.2),
            0 0 0 1.5px rgba(220,38,38,0.15),
            inset 0 1px 0 rgba(255,255,255,1);
    }

    /* === LOGO AVATAR 3D PREMIUM === */
    .logo-avatar-frame {
        position: absolute;
        bottom: -18px;
        left: 24px;
        width: 84px;
        height: 84px;
        border-radius: 24px;
        padding: 0;
        background: linear-gradient(145deg, #ffffff 0%, #f9fafb 100%);
        box-shadow: 
            0 28px 80px rgba(0,0,0,0.3),
            0 16px 40px rgba(0,0,0,0.18),
            0 0 0 6px rgba(255,255,255,1),
            inset 0 3px 12px rgba(255,255,255,0.95);
        z-index: 150;
        transition: all 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
        transform-style: preserve-3d;
        overflow: visible;
    }
    
    /* Glow intérieur premium */
    .logo-inner-glow {
        position: absolute;
        inset: -2px;
        border-radius: 26px;
        background: radial-gradient(circle at 30% 30%, 
            rgba(212,175,55,0.15) 0%, 
            rgba(59,130,246,0.1) 50%,
            transparent 100%);
        opacity: 0.8;
        z-index: -1;
        transition: opacity 0.5s ease;
    }
    
    /* Bordure rotative professionnelle */
    .logo-rotating-border {
        position: absolute;
        inset: -4px;
        border-radius: 26px;
        background: conic-gradient(from 0deg at 50% 50%,
            var(--luxe-accent) 0deg,
            var(--luxe-blue) 120deg,
            #a855f7 240deg,
            var(--luxe-accent) 360deg);
        opacity: 0;
        transition: opacity 0.6s ease;
        z-index: -2;
        animation: logo-border-spin 8s linear infinite;
        filter: blur(6px);
    }
    
    @keyframes logo-border-spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    
    /* Container de l'image */
    .logo-image-container {
        position: relative;
        width: 100%;
        height: 100%;
        border-radius: 19px;
        overflow: hidden;
        background: linear-gradient(145deg, #fafafa 0%, #ffffff 100%);
        padding: 6px;
    }
    
    /* Interactions hover ultra premium */
    .store-card-ultra:hover .logo-avatar-frame {
        transform: translateY(-12px) scale(1.08) rotate(-4deg);
        box-shadow: 
            0 24px 72px rgba(0,0,0,0.25),
            0 12px 32px rgba(0,0,0,0.15),
            0 0 0 5px rgba(255,255,255,1),
            inset 0 2px 10px rgba(255,255,255,0.9);
    }
    
    .store-card-ultra:hover .logo-rotating-border {
        opacity: 1;
        filter: blur(8px);
    }
    
    .store-card-ultra:hover .logo-inner-glow {
        opacity: 1;
    }
    
    .store-card-ultra:hover .logo-image {
        transform: scale(1.1) rotate(3deg);
        filter: brightness(1.05) contrast(1.08) saturate(1.12);
    }
    
    .store-card-ultra:hover .logo-quality-badge {
        opacity: 1;
        transform: scale(1) rotate(0deg);
        animation: badge-pulse 2s ease-in-out infinite;
    }
    
    @keyframes badge-pulse {
        0%, 100% { 
            transform: scale(1) rotate(0deg);
            box-shadow: 
                0 4px 12px rgba(212,175,55,0.4),
                0 0 0 3px rgba(255,255,255,0.95),
                inset 0 1px 2px rgba(255,255,255,0.5);
        }
        50% { 
            transform: scale(1.15) rotate(10deg);
            box-shadow: 
                0 6px 20px rgba(212,175,55,0.6),
                0 0 0 4px rgba(255,255,255,1),
                inset 0 1px 3px rgba(255,255,255,0.7);
        }
    }

    /* Image du logo ultra professionnelle */
    .logo-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 14px;
        transition: all 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
        box-shadow: 
            0 4px 16px rgba(0,0,0,0.08),
            inset 0 0 0 1px rgba(255,255,255,0.5);
        filter: brightness(1.02) contrast(1.05) saturate(1.08);
        will-change: transform, filter;
        backface-visibility: hidden;
    }
    
    /* Effet shine professionnel */
    .logo-shine-effect {
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: linear-gradient(45deg,
            transparent 30%,
            rgba(255,255,255,0.3) 50%,
            transparent 70%);
        opacity: 0;
        transition: opacity 0.6s ease;
        pointer-events: none;
        animation: logo-shine 4s ease-in-out infinite;
    }
    
    @keyframes logo-shine {
        0%, 100% { 
            transform: translateX(-100%) translateY(-100%) rotate(45deg);
            opacity: 0;
        }
        50% {
            transform: translateX(100%) translateY(100%) rotate(45deg);
            opacity: 1;
        }
    }
    
    /* Badge de qualité */
    .logo-quality-badge {
        position: absolute;
        bottom: -6px;
        right: -6px;
        width: 26px;
        height: 26px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--luxe-accent) 0%, #f59e0b 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 
            0 4px 12px rgba(212,175,55,0.4),
            0 0 0 3px rgba(255,255,255,0.95),
            inset 0 1px 2px rgba(255,255,255,0.5);
        opacity: 0;
        transform: scale(0) rotate(-180deg);
        transition: all 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
        z-index: 5;
    }
    
    .logo-quality-badge i {
        font-size: 12px;
        color: #ffffff;
        filter: drop-shadow(0 1px 2px rgba(0,0,0,0.3));
    }

    /* --- ZONE CONTENU (BAS) --- */
    .ultra-content {
        padding: 45px 25px 25px 25px;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        position: relative;
        z-index: 5;
    }

    .content-header-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 8px;
        margin-top: 8px;
        position: relative;
        z-index: 1;
    }

    .store-name {
        margin: 0;
        font-size: 20px;
        font-weight: 900;
        line-height: 1.2;
        color: var(--luxe-noir);
        padding-right: 10px;
        letter-spacing: -0.6px;
    }
    
    .store-name a { 
        text-decoration: none;
        background: linear-gradient(145deg, 
            var(--luxe-noir) 0%, 
            var(--luxe-dark) 50%,
            var(--luxe-gold-dark) 100%);
        background-size: 200% 100%;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        transition: var(--luxe-transition);
        position: relative;
        animation: name-shimmer 6s ease-in-out infinite;
    }
    
    @keyframes name-shimmer {
        0%, 100% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
    }
    
    .store-name a::after {
        content: '';
        position: absolute;
        bottom: -3px;
        left: 0;
        width: 0;
        height: 2.5px;
        background: linear-gradient(90deg, 
            var(--luxe-gold) 0%, 
            var(--luxe-gold-light) 50%,
            var(--luxe-gold) 100%);
        box-shadow: 0 2px 8px rgba(197,165,114,0.4);
        transition: width 0.4s ease;
    }
    
    .store-name a:hover::after {
        width: 100%;
    }

    .rating-pill {
        display: flex;
        align-items: center;
        gap: 6px;
        background: linear-gradient(145deg, 
            #fffbeb 0%, 
            #fef3c7 50%,
            #fde68a 100%);
        padding: 8px 14px;
        border-radius: 16px;
        font-weight: 900;
        font-size: 13px;
        color: #78350f;
        box-shadow: 
            0 8px 24px rgba(251, 191, 36, 0.3),
            0 0 0 1px rgba(254, 243, 199, 0.5),
            inset 0 2px 4px rgba(255,255,255,0.7);
        transition: var(--luxe-transition);
        border: 1px solid rgba(251, 191, 36, 0.2);
    }
    
    .rating-pill:hover {
        transform: scale(1.08) translateY(-2px);
        box-shadow: 
            0 12px 32px rgba(251, 191, 36, 0.4),
            0 0 0 1.5px rgba(254, 243, 199, 0.7),
            inset 0 2px 4px rgba(255,255,255,0.8);
    }
    
    .rating-pill i { 
        color: #f59e0b; 
        font-size: 14px;
        filter: drop-shadow(0 2px 4px rgba(245, 158, 11, 0.6));
        animation: star-luxe 4s ease-in-out infinite;
    }
    
    @keyframes star-luxe {
        0%, 100% { 
            opacity: 1; 
            transform: scale(1) rotate(0deg); 
        }
        25% { 
            transform: scale(1.15) rotate(-8deg); 
        }
        75% { 
            transform: scale(1.15) rotate(8deg); 
        }
    }

    .meta-row {
        display: flex;
        align-items: center;
        font-size: 13px;
        color: var(--luxe-gray);
        margin-bottom: 25px;
    }
    .meta-dot {
        width: 3px; height: 3px; background: #cbd5e1; border-radius: 50%; margin: 0 8px;
    }
    .meta-item i { margin-right: 5px; opacity: 0.7; }

    /* --- FOOTER BOUTONS --- */
    .ultra-footer {
        margin-top: auto;
        display: flex;
        gap: 12px;
    }

    .btn-ultra {
        border-radius: 12px;
        font-weight: 600;
        font-size: 14px;
        text-decoration: none;
        display: flex; align-items: center; justify-content: center;
        transition: all 0.2s;
        padding: 12px 0;
    }

    .btn-secondary {
        width: 50px; /* Bouton carré */
        background: #f1f5f9;
        color: var(--luxe-dark);
        font-size: 18px;
    }
    .btn-secondary:hover { background: #e2e8f0; color: #000; }

    .btn-primary {
        flex-grow: 1; /* Prend le reste de la place */
        background: var(--luxe-primary);
        color: #fff;
        box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    }
    .btn-primary:hover {
        background: #222;
        transform: translateY(-2px);
        color: #fff;
    }

    /* === VERSION MOBILE ULTRA PREMIUM === */
    @media (max-width: 768px) {
        /* Container optimisé */
        .store-wrap { 
            padding: 0 !important;
            margin-bottom: 28px !important;
        }
        
        /* Carte avec effet 3D mobile */
        .store-card-ultra {
            border-radius: 28px;
            box-shadow: 
                0 16px 48px rgba(0,0,0,0.1),
                0 0 0 1px rgba(0,0,0,0.02),
                inset 0 1px 0 rgba(255,255,255,0.5);
            transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            background: linear-gradient(145deg, #ffffff 0%, #f9fafb 100%);
            border: 2px solid rgba(255,255,255,0.8);
            overflow: visible;
            transform-style: preserve-3d;
            position: relative;
        }
        
        /* Bordure animée mobile */
        .store-card-ultra::after {
            content: '';
            position: absolute;
            inset: -3px;
            border-radius: 30px;
            background: linear-gradient(135deg, 
                rgba(212,175,55,0.4) 0%, 
                rgba(59,130,246,0.4) 50%,
                rgba(168,85,247,0.4) 100%);
            opacity: 0;
            transition: opacity 0.4s ease;
            z-index: -1;
            filter: blur(8px);
        }
        
        .store-card-ultra:active::after {
            opacity: 1;
        }
        
        .store-card-ultra:active {
            transform: scale(0.96) translateY(4px);
            box-shadow: 
                0 8px 24px rgba(0,0,0,0.15),
                0 0 0 1px rgba(0,0,0,0.04);
        }
        
        /* Banner haute résolution mobile */
        .ultra-visual { 
            height: 220px;
            border-radius: 28px 28px 0 0;
            overflow: visible;
            position: relative;
        }
        
        .ultra-visual::before {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 50% 0%, rgba(212,175,55,0.15) 0%, transparent 60%);
            opacity: 0;
            transition: opacity 0.5s ease;
            z-index: 2;
            pointer-events: none;
        }
        
        .store-card-ultra:active .ultra-visual::before {
            opacity: 1;
        }
        
        .banner-img {
            object-position: center;
            filter: brightness(0.96) contrast(1.08) saturate(1.12);
            transition: all 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        
        .store-card-ultra:active .banner-img {
            transform: scale(1.08) rotate(1deg);
            filter: brightness(1) contrast(1.1) saturate(1.15);
        }
        
        /* Gradient renforcé mobile */
        .banner-gradient {
            background: linear-gradient(to bottom, 
                rgba(0,0,0,0) 45%, 
                rgba(0,0,0,0.35) 75%,
                rgba(0,0,0,0.75) 100%);
            backdrop-filter: blur(2px);
        }
        
        /* Badges glassmorphism mobile */
        .floating-badges {
            top: 16px;
            left: 16px;
            right: 16px;
            gap: 10px;
            animation: fadeSlideDown 0.6s cubic-bezier(0.34, 1.56, 0.64, 1) 0.2s both;
        }
        
        @keyframes fadeSlideDown {
            from {
                opacity: 0;
                transform: translateY(-30px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        
        .badge-verified {
            font-size: 10px;
            padding: 7px 13px;
            border-radius: 24px;
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            background: rgba(255, 255, 255, 0.95);
            font-weight: 900;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            box-shadow: 
                0 8px 24px rgba(59, 130, 246, 0.3),
                0 0 0 1px rgba(255,255,255,0.8),
                inset 0 1px 0 rgba(255,255,255,0.9);
        }
        
        .badge-verified i { 
            color: var(--luxe-blue); 
            font-size: 12px;
            filter: drop-shadow(0 2px 4px rgba(59, 130, 246, 0.4));
            animation: pulse-verified-mobile 2.5s ease-in-out infinite;
        }
        
        @keyframes pulse-verified-mobile {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.2); opacity: 0.8; }
        }
        
        .btn-like {
            width: 46px;
            height: 46px;
            font-size: 20px;
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 
                0 8px 24px rgba(0,0,0,0.15),
                0 0 0 1px rgba(255,255,255,0.8),
                inset 0 1px 0 rgba(255,255,255,0.9);
            transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
            border: 2px solid rgba(255,255,255,0.5);
        }
        
        .btn-like:active {
            transform: scale(0.8) rotate(-15deg);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
            background: rgba(254, 242, 242, 0.98);
            color: #ef4444;
        }
        
        /* Logo avatar premium mobile */
        .logo-avatar-frame {
            position: absolute;
            width: 88px; 
            height: 88px;
            bottom: -12px; 
            left: 18px;
            border-radius: 26px;
            padding: 0;
            box-shadow: 
                0 28px 80px rgba(0,0,0,0.35),
                0 16px 40px rgba(0,0,0,0.22),
                0 0 0 6px rgba(255,255,255,1),
                inset 0 3px 12px rgba(255,255,255,0.95);
            border: none;
            background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
            transition: all 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
            z-index: 200;
            overflow: visible;
            display: block;
        }
        
        /* Glow et bordure mobile */
        .logo-inner-glow {
            position: absolute;
            inset: -3px;
            border-radius: 29px;
            background: radial-gradient(circle at 30% 30%, 
                rgba(212,175,55,0.15) 0%, 
                rgba(59,130,246,0.1) 50%,
                transparent 100%);
            opacity: 0.8;
            z-index: -1;
            transition: opacity 0.5s ease;
        }
        
        .logo-rotating-border {
            position: absolute;
            inset: -5px;
            border-radius: 30px;
            background: conic-gradient(from 0deg at 50% 50%,
                var(--luxe-accent) 0deg,
                var(--luxe-blue) 120deg,
                #a855f7 240deg,
                var(--luxe-accent) 360deg);
            opacity: 0;
            transition: opacity 0.6s ease;
            z-index: -2;
            animation: logo-border-spin 8s linear infinite;
            filter: blur(8px);
        }
        
        .logo-image-container {
            position: relative;
            width: 100%;
            height: 100%;
            border-radius: 20px;
            overflow: hidden;
            background: linear-gradient(145deg, #fafafa 0%, #ffffff 100%);
            padding: 7px;
        }
        
        .logo-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 15px;
            transition: all 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
            box-shadow: 
                0 4px 16px rgba(0,0,0,0.08),
                inset 0 0 0 1px rgba(255,255,255,0.5);
            filter: brightness(1.02) contrast(1.05) saturate(1.08);
            will-change: transform, filter;
            backface-visibility: hidden;
        }
        
        .logo-shine-effect {
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg,
                transparent 30%,
                rgba(255,255,255,0.4) 50%,
                transparent 70%);
            opacity: 0;
            transition: opacity 0.6s ease;
            pointer-events: none;
            animation: logo-shine 4s ease-in-out infinite;
        }
        
        .logo-quality-badge {
            position: absolute;
            width: 28px;
            height: 28px;
            bottom: -7px;
            right: -7px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--luxe-accent) 0%, #f59e0b 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 
                0 6px 16px rgba(212,175,55,0.5),
                0 0 0 4px rgba(255,255,255,1),
                inset 0 1px 3px rgba(255,255,255,0.6);
            opacity: 0;
            transform: scale(0) rotate(-180deg);
            transition: all 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
            z-index: 5;
        }
        
        .logo-quality-badge i {
            font-size: 13px;
            color: #ffffff;
            filter: drop-shadow(0 1px 2px rgba(0,0,0,0.3));
        }
        
        /* Interactions tactiles premium mobile */
        .store-card-ultra:active .logo-avatar-frame {
            transform: translateY(-10px) scale(1.1) rotate(-6deg);
            box-shadow: 
                0 24px 72px rgba(0,0,0,0.3),
                0 12px 36px rgba(0,0,0,0.2),
                0 0 0 6px rgba(255,255,255,1),
                inset 0 2px 10px rgba(255,255,255,0.9);
        }
        
        .store-card-ultra:active .logo-rotating-border {
            opacity: 1;
            animation-duration: 4s;
        }
        
        .store-card-ultra:active .logo-inner-glow {
            opacity: 1;
        }
        
        .store-card-ultra:active .logo-image {
            transform: scale(1.15) rotate(6deg);
            filter: brightness(1.08) contrast(1.1) saturate(1.15);
        }
        
        .store-card-ultra:active .logo-quality-badge {
            opacity: 1;
            transform: scale(1.1) rotate(0deg);
        }
        
        /* Contenu ultra premium mobile */
        .ultra-content {
            padding: 58px 22px 26px 22px;
            background: linear-gradient(to bottom, 
                transparent 0%, 
                rgba(248,250,252,0.4) 50%,
                rgba(248,250,252,0.8) 100%);
            position: relative;
            z-index: 5;
        }
        
        .ultra-content::before {
            content: '';
            position: absolute;
            top: 0;
            left: 22px;
            right: 22px;
            height: 1px;
            background: linear-gradient(90deg, 
                transparent 0%,
                rgba(212,175,55,0.3) 50%,
                transparent 100%);
        }
        
        /* Typographie premium mobile */
        .store-name { 
            font-size: 19px;
            font-weight: 900;
            line-height: 1.2;
            letter-spacing: -0.4px;
            margin-bottom: 0;
        }
        
        .store-name a {
            background: linear-gradient(135deg, 
                var(--luxe-dark) 0%, 
                #1e293b 50%,
                var(--luxe-blue) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            background-size: 200% 100%;
            animation: gradient-shift 3s ease infinite;
        }
        
        @keyframes gradient-shift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }
        
        /* Rating ultra visible mobile */
        .rating-pill {
            padding: 7px 14px;
            font-size: 14px;
            border-radius: 14px;
            background: linear-gradient(135deg, #fef3c7 0%, #fde047 100%);
            box-shadow: 
                0 4px 16px rgba(251, 191, 36, 0.35),
                inset 0 1px 2px rgba(255,255,255,0.8);
            font-weight: 900;
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        
        .rating-pill:active {
            transform: scale(0.95);
        }
        
        .rating-pill i { 
            color: #f59e0b; 
            font-size: 14px;
            filter: drop-shadow(0 2px 4px rgba(245, 158, 11, 0.5));
            animation: star-pulse-mobile 2s ease-in-out infinite;
        }
        
        @keyframes star-pulse-mobile {
            0%, 100% { transform: scale(1) rotate(0deg); }
            25% { transform: scale(1.15) rotate(-5deg); }
            75% { transform: scale(1.15) rotate(5deg); }
        }
        
        .rating-pill span {
            color: #78350f;
            text-shadow: 0 1px 2px rgba(255,255,255,0.5);
        }
        
        /* Meta chips moderne mobile */
        .meta-row {
            font-size: 13px;
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 10px;
            line-height: 1.5;
        }
        
        .meta-item {
            white-space: nowrap;
            display: flex;
            align-items: center;
            background: linear-gradient(135deg, rgba(248, 250, 252, 0.9) 0%, rgba(241, 245, 249, 0.9) 100%);
            backdrop-filter: blur(10px);
            padding: 6px 12px;
            border-radius: 12px;
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            box-shadow: 
                0 2px 8px rgba(0,0,0,0.04),
                inset 0 1px 0 rgba(255,255,255,0.5);
            border: 1px solid rgba(255,255,255,0.8);
        }
        
        .meta-item:active {
            transform: scale(0.95);
            box-shadow: 0 1px 4px rgba(0,0,0,0.06);
        }
        
        .meta-item i { 
            margin-right: 7px; 
            opacity: 0.85;
            font-size: 13px;
            color: var(--luxe-gray);
        }
        
        .meta-dot {
            display: none;
        }
        
        /* Boutons tactiles premium */
        .btn-ultra { 
            padding: 18px 0;
            font-size: 15px;
            font-weight: 900;
            border-radius: 18px;
            transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
            overflow: hidden;
            letter-spacing: 0.3px;
        }
        
        .btn-ultra::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.4) 0%, transparent 70%);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        .btn-ultra:active::before {
            width: 400px;
            height: 400px;
        }
        
        .btn-secondary {
            width: 60px;
            font-size: 24px;
            background: linear-gradient(145deg, #f8fafc 0%, #e2e8f0 100%);
            box-shadow: 
                0 8px 20px rgba(0,0,0,0.1),
                inset 0 1px 0 rgba(255,255,255,0.8);
            border: 2px solid rgba(255,255,255,0.8);
        }
        
        .btn-secondary:active {
            transform: scale(0.9) rotate(-5deg);
            background: linear-gradient(145deg, #e2e8f0 0%, #cbd5e1 100%);
            box-shadow: 0 4px 12px rgba(0,0,0,0.12);
        }
        
        .btn-primary {
            letter-spacing: 0.8px;
            background: linear-gradient(145deg, #000000 0%, #1e293b 50%, #334155 100%);
            background-size: 200% 100%;
            box-shadow: 
                0 12px 32px rgba(0,0,0,0.3),
                inset 0 1px 0 rgba(255,255,255,0.1);
            text-transform: uppercase;
            font-size: 13px;
            border: 2px solid rgba(255,255,255,0.05);
            animation: shimmer-bg 3s ease infinite;
        }
        
        @keyframes shimmer-bg {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }
        
        .btn-primary:active {
            transform: scale(0.94) translateY(2px);
            box-shadow: 0 6px 16px rgba(0,0,0,0.35);
        }
        
        /* Footer optimisé */
        .ultra-footer {
            gap: 16px;
            margin-top: 20px;
        }
        
        /* Séparateur élégant */
        .content-header-row {
            margin-bottom: 14px;
            padding-bottom: 14px;
            border-bottom: 1px solid transparent;
            background: linear-gradient(90deg, 
                transparent 0%,
                rgba(212,175,55,0.1) 50%,
                transparent 100%) bottom/100% 1px no-repeat;
        }
        
        /* Performance optimale */
        .banner-img,
        .logo-avatar-frame img {
            will-change: transform;
            backface-visibility: hidden;
            -webkit-backface-visibility: hidden;
            transform: translateZ(0);
            -webkit-transform: translateZ(0);
        }
        
        /* Animation entrée fluide */
        @keyframes slideUpMobilePremium {
            from {
                opacity: 0;
                transform: translateY(40px) scale(0.95);
                filter: blur(4px);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
                filter: blur(0);
            }
        }
        
        .store-card-ultra {
            animation: slideUpMobilePremium 0.5s cubic-bezier(0.34, 1.56, 0.64, 1) backwards;
        }
        
        /* Staggered animation */
        .store-wrap:nth-child(1) .store-card-ultra { animation-delay: 0.05s; }
        .store-wrap:nth-child(2) .store-card-ultra { animation-delay: 0.10s; }
        .store-wrap:nth-child(3) .store-card-ultra { animation-delay: 0.15s; }
        .store-wrap:nth-child(4) .store-card-ultra { animation-delay: 0.20s; }
        .store-wrap:nth-child(5) .store-card-ultra { animation-delay: 0.25s; }
        .store-wrap:nth-child(6) .store-card-ultra { animation-delay: 0.30s; }
    }
    
    /* Très petits écrans */
    @media (max-width: 400px) {
        .ultra-visual { 
            height: 160px;
        }
        
        .logo-avatar-frame {
            width: 65px; 
            height: 65px;
            bottom: -24px;
        }
        
        .ultra-content {
            padding: 32px 16px 16px 16px;
        }
        
        .store-name { 
            font-size: 16px;
        }
        
        .rating-pill {
            font-size: 12px;
            padding: 4px 8px;
        }
        
        .meta-row {
            font-size: 11px;
        }
        
        .btn-ultra {
            padding: 12px 0;
            font-size: 13px;
        }
        
        .btn-secondary {
            width: 48px;
            font-size: 18px;
        }
    }
    
    /* Tablettes portrait */
    @media (min-width: 769px) and (max-width: 991px) {
        .store-wrap {
            padding: 0 8px !important;
        }
        
        .ultra-visual { 
            height: 200px;
        }
        
        .logo-avatar-frame {
            width: 85px;
            height: 85px;
        }
    }
    
    /* === ANIMATIONS ET MICRO-INTERACTIONS === */
    @keyframes heartbeat {
        0%, 100% { transform: scale(1); }
        25% { transform: scale(1.1); }
        50% { transform: scale(0.95); }
        75% { transform: scale(1.05); }
    }
    
    .btn-like:active {
        animation: heartbeat 0.4s ease;
    }
    
    @keyframes slideInCard {
        from {
            opacity: 0;
            transform: translateY(40px) scale(0.95);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }
    
    .store-card-ultra {
        animation: slideInCard 0.5s ease-out backwards;
    }
    
    /* Effet de chargement */
    .store-card-ultra.loading {
        pointer-events: none;
        opacity: 0.6;
    }
    
    .store-card-ultra.loading::after {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.5), transparent);
        animation: shimmer 1.5s infinite;
    }
    
    @keyframes shimmer {
        0% { transform: translateX(-100%); }
        100% { transform: translateX(100%); }
    }
    
    /* Touch feedback */
    @media (hover: none) and (pointer: coarse) {
        .store-card-ultra:active {
            transform: scale(0.97);
            transition: transform 0.1s;
        }
        
        .btn-ultra:active {
            transform: scale(0.95);
        }
    }
    
    /* Dark mode ready (optionnel) */
    @media (prefers-color-scheme: dark) {
        .store-card-ultra {
            background: #1e293b;
            border-color: rgba(255,255,255,0.05);
        }
        
        .store-name,
        .store-name a {
            color: #f1f5f9;
        }
        
        .meta-row {
            color: #94a3b8;
        }
        
        .rating-pill {
            background: #334155;
            color: #f1f5f9;
        }
    }
</style>
<?php
    endforeach;
else:
    echo '<p>Aucune boutique trouvée.</p>';
endif;
?>
