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
            <!-- Start of Breadcrumb (localised) 
            <nav class="breadcrumb-nav">
                <div class="container">
                    <ul class="breadcrumb bb-no">
                        <li><a href="index.php">Accueil</a></li>
                        <li><a href="">Mon compte</a></li>
                        <li><a href="profil_fournisseur.php">Profil fournisseur</a></li>
                        <li class="active"><?= isset($nom_complet) ? htmlspecialchars($nom_complet) : 'Boutique' ?></li>
                    </ul>
                </div>
            </nav>
            End of Breadcrumb -->

            <!-- Start of Pgae Contetn -->
            <div class="page-content mb-8 mt-4">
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
                                    
                                </div>
                            </div>
                        </aside>
                        <!-- End of Sidebar -->

                        <div class="main-content">

                      <?php

$cust_id = $_SESSION['customer']['cust_id'] ?? 0;

// Récupérer toutes les boutiques de l'utilisateur connecté
$stmt = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE id_proprietaire = ? ORDER BY date_creation DESC LIMIT 1");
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

    // Nombre d'abonnés (followers)
    $stmtFollowers = $pdo->prepare("SELECT COUNT(*) FROM follow WHERE id_following = ?");
    $stmtFollowers->execute([$cust_id]);
    $followers_count = (int)$stmtFollowers->fetchColumn();
    
    // Formater le nombre d'abonnés (K, M)
    function formatFollowers($count) {
        if ($count >= 1000000) {
            return round($count / 1000000, 1) . 'M';
        } elseif ($count >= 1000) {
            return round($count / 1000, 1) . 'K';
        }
        return $count;
    }
    $followers_display = formatFollowers($followers_count);

    // Réseaux sociaux
    $stmtSocial = $pdo->prepare("SELECT social_name, social_url, social_icon FROM tbl_social WHERE boutique_id = ?");
    $stmtSocial->execute([$boutique['id']]);
    $socials = $stmtSocial->fetchAll(PDO::FETCH_ASSOC);
?>
                            <div class="store store-hero mb-4" style="background-image:url('boutique/admin_fin/assets/uploads/<?= htmlspecialchars($boutique['nom_boutique']) ?>/<?= htmlspecialchars($slider_photo) ?>');">
                                <div class="store-hero-overlay" aria-hidden="true"></div>
                                <div class="store-hero-inner container">
                                    <div class="store-hero-content">
                                        <div class="store-title-row" style="display:flex;align-items:center;gap:12px">
                                            <div class="store-hero-avatar" aria-hidden="false">
                                                <img src="assets/uploads/profil/<?= htmlspecialchars($owner_photo) ?>" alt="Photo profil" />
                                            </div>
                                            <div style="display:flex;flex-direction:column">
                                                <h2 class="store-hero-title"><?= htmlspecialchars($nom_complet) ?></h2>
                                                <span class="verified-badge" title="Boutique vérifiée"><i class="fa fa-check-circle" aria-hidden="true"></i> Boutique vérifiée</span>
                                                    
                                                    <?php if(isset($boutique['verified']) && $boutique['verified']): ?>
                                                        <span class="verified-badge" title="Boutique vérifiée"><i class="fa fa-check-circle" aria-hidden="true"></i> Boutique vérifiée</span>
                                                    <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="store-hero-meta">
                                            <div class="store-rating"><i class="w-icon-star-full"></i>
                                                <strong><?= $avg_rating ?></strong>
                                                <span class="muted">(<?= $num_reviews ?> avis)</span>
                                            </div>
                                            <a href="#followers-section" class="followers-pill"> 
                                                <i class="fa fa-users"></i>
                                                <span class="followers-count"><?= $followers_display ?></span>
                                                <span class="followers-text">abonné<?= $followers_count > 1 ? 's' : '' ?></span>
                                            </a>
                                        </div>
                                        <p class="store-hero-desc">Gérez votre boutique, consultez vos performances et accédez rapidement aux actions importantes.</p>
                                        <div class="store-hero-actions">
                                            <a href="#account-orders" class="btn btn-ghost">Commandes</a>
                                            <a href="#account-addresses" class="btn btn-ghost">Adresses</a>
                                            <a href="#account-details" class="btn btn-primary">Détails</a>
                                        </div>
                                    </div>
                                    <div class="store-hero-socials" aria-hidden="true">
                                        <?php foreach ($socials as $s): ?>
                                            <a href="<?= htmlspecialchars($s['social_url']) ?>" target="_blank" class="social-icon <?= htmlspecialchars($s['social_icon']) ?>" aria-label="<?= htmlspecialchars($s['social_name']) ?>"></a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <style>
                            /* Polished store hero */
                            .store-hero{background-size:cover;background-position:center;border-radius:12px;position:relative;overflow:hidden;color:#fff}
                            .store-hero-overlay{position:absolute;inset:0;background:linear-gradient(180deg,rgba(6,10,15,0.45),rgba(6,10,15,0.6));mix-blend-mode:multiply}
                            .store-hero-inner{position:relative;padding:28px 20px;display:flex;align-items:center;justify-content:space-between;gap:18px}
                            .store-hero-content{max-width:740px}
                            .store-hero-title{font-size:1.6rem;margin:0 0 6px 0;font-weight:800;color:#fff;text-shadow:0 2px 14px rgba(0,0,0,0.45);display:inline-block;padding:6px 10px;border-radius:8px}
                                .store-hero-title{font-size:1.6rem;margin:0 0 6px 0;font-weight:800;color:#fff;text-shadow:0 2px 14px rgba(0,0,0,0.45);display:block;padding:6px 10px;border-radius:6px}
                            .store-hero-meta{display:flex;gap:12px;align-items:center;margin-bottom:8px}
                            .store-rating{display:flex;gap:8px;align-items:center;color:#fff}
                            .store-rating .muted{opacity:0.9;color:#e6e7ea;font-weight:500}
                            .followers-pill{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;background:rgba(255,255,255,0.08);border-radius:999px;color:#fff;text-decoration:none}
                            .followers-pill i{font-size:16px}
                            .store-hero-desc{margin:6px 0 14px;color:rgba(255,255,255,0.92);max-width:70%}
                            .store-hero-actions{display:flex;gap:10px;flex-wrap:wrap}
                            .btn{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border-radius:10px;border:1px solid transparent;text-decoration:none}
                            .btn-ghost{background:rgba(255,255,255,0.06);color:#fff;border-color:rgba(255,255,255,0.08)}
                            .btn-primary{background:linear-gradient(135deg,#667eea,#764ba2);color:#fff}
                            .store-hero-avatar{width:88px;height:88px;border-radius:12px;overflow:hidden;flex-shrink:0;box-shadow:0 8px 28px rgba(2,6,23,0.35);border:2px solid rgba(255,255,255,0.08)}
                            .store-hero-avatar img{width:100%;height:100%;object-fit:cover;display:block}
                            .verified-badge{display:inline-flex;align-items:center;gap:8px;margin-top:6px;background:linear-gradient(90deg,#10b981,#059669);color:#fff;padding:6px 10px;border-radius:999px;font-size:0.82rem;box-shadow:0 6px 18px rgba(5,150,105,0.18)}
                            .verified-badge i{color:#fff;font-size:1rem}
                            .store-hero-socials{display:flex;gap:8px;align-items:center}
                                .store-hero-socials{display:flex;gap:10px;align-items:center}
                                .store-hero-socials .social-icon{width:40px;height:40px;border-radius:10px;background:rgba(255,255,255,0.06);display:inline-flex;align-items:center;justify-content:center;color:#fff;text-decoration:none;transition:transform .18s ease,background .18s ease,box-shadow .18s ease}
                                .store-hero-socials .social-icon:hover{transform:translateY(-4px) scale(1.05);background:linear-gradient(135deg,#667eea,#4facfe);box-shadow:0 8px 24px rgba(50,70,200,0.18)}
                                .store-hero-socials .social-icon i{font-size:16px}
                                /* Slightly color common networks if class names include keywords */
                                .social-icon.facebook{background:linear-gradient(135deg,#3b5998,#4c68a1)}
                                .social-icon.twitter{background:linear-gradient(135deg,#1da1f2,#0d95e8)}
                                .social-icon.instagram{background:linear-gradient(135deg,#f58529,#dd2a7b)}
                                .social-icon.youtube{background:linear-gradient(135deg,#ff0000,#cc0000)}

                            /* Responsive: mobile-first adjustments */
                            @media (max-width:767px){
                                .store-hero-inner{flex-direction:column;align-items:flex-start;padding:16px}
                                .store-hero-avatar{width:64px;height:64px;border-radius:10px;margin-bottom:8px}
                                .verified-badge{font-size:0.75rem;padding:3px 7px}
                                .store-hero-title{font-size:1.125rem;padding:6px 8px}
                                .store-hero-desc{max-width:100%;font-size:0.95rem}
                                .store-hero-actions{width:100%;display:flex;flex-direction:column}
                                .store-hero-actions .btn{width:100%;padding:10px;border-radius:8px}
                                .store-hero-socials{margin-top:10px}
                            }

                            /* Small polish */
                            .store-hero .btn:focus{outline:2px solid rgba(255,255,255,0.12)}
                            </style>

<?php endforeach; ?>

                            <!-- End of Store Banner -->

                            <style>
                            /* Scoped account-hero header (avatar removed) */
                            .account-hero-top{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:1rem}
                            .account-hero-top .title{font-size:1.25rem;font-weight:700;margin:0}
                            .account-hero-card{display:flex;gap:14px;align-items:center;background:linear-gradient(180deg,#fff,#fbfbfd);padding:12px;border-radius:12px;border:1px solid rgba(15,23,42,0.04);box-shadow:0 6px 22px rgba(8,15,30,0.04);width:100%}
                            .account-hero-card .meta{min-width:0;flex:1}
                            .account-hero-card .meta .greeting{font-weight:700;color:#0f1724;margin-bottom:3px}
                            .account-hero-card .meta .sub{color:#6b7280;font-size:.95rem}
                            .account-hero-actions{display:flex;gap:8px;flex-wrap:wrap;margin-left:12px}
                            .account-hero-actions a{padding:8px 10px;border-radius:999px;border:1px solid rgba(0,0,0,0.06);background:#fff;color:#333;text-decoration:none;font-size:0.9rem;display:inline-flex;align-items:center;justify-content:center}
                            .account-hero-actions a.primary{background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;border-color:transparent;box-shadow:0 6px 18px rgba(102,126,234,0.18)}
                            @media(max-width:767px){.account-hero-top{flex-direction:column;align-items:stretch}.account-hero-card{flex-direction:column;align-items:flex-start}.account-hero-actions{width:100%;margin-left:0}.account-hero-actions a{flex:1 1 auto;padding:10px;text-align:center}}
                            </style>

                            <div class="account-hero-top">
                                <h2 class="title vendor-product-title mb-0"><a href="profil_fournisseur.php">Dashboard
</a></h2>
                                <div class="account-hero-card" role="region" aria-label="En-tête du compte">
                                    <div class="meta">
                                        <div id="local-greeting" class="greeting">Bonjour, <span class="name"><?= htmlspecialchars($nom_complet ?? 'Utilisateur') ?></span></div>
                                        <div class="sub">Consultez vos commandes, gérez vos adresses et les détails du compte.</div>
                                    </div>
                                    <div class="account-hero-actions" role="toolbar" aria-label="Actions rapides du compte">
                                        <a href="#account-orders" class="link-to-tab">Commandes</a>
                                        <a href="#account-addresses" class="link-to-tab">Adresses</a>
                                        <a href="#account-details" class="primary link-to-tab">Détails</a>
                                    </div>
                                </div>
                            </div>























                        <div class="tab-content mb-6">
                            <div class="tab-pane active in" id="account-dashboard">
                                <?php
                                // Server-side fallback greeting (for first paint)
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

                                <style>
                                /* Small adjustments for the description */
                                .account-intro{color:#374151;font-size:0.98rem;line-height:1.5;margin-top:0.6rem}
                                .account-intro a{color:#2563eb;text-decoration:underline}
                                </style>

                                <script>
                                (function(){
                                    function localGreeting(){
                                        var h = new Date().getHours();
                                        if(h>=5 && h<12) return 'Bonjour';
                                        if(h>=12 && h<18) return 'Bon après-midi';
                                        if(h>=18 && h<22) return 'Bonsoir';
                                        return 'Bonne nuit';
                                    }

                                    // Update greeting element text preserving the name
                                    function applyGreeting(){
                                        var el = document.getElementById('local-greeting');
                                        if(!el) return;
                                        var nameEl = el.querySelector('.name');
                                        var name = nameEl ? nameEl.textContent.trim() : 'Utilisateur';
                                        el.textContent = localGreeting() + ', ';
                                        var span = document.createElement('span'); span.className='name'; span.textContent = name;
                                        el.appendChild(span);
                                    }

                                    // initial and update at minute boundary
                                    applyGreeting();
                                    var now = new Date();
                                    setTimeout(function(){ applyGreeting(); setInterval(applyGreeting,60000); }, (60 - now.getSeconds())*1000);

                                    // highlight quick action links when hash changes
                                    function highlightActions(){
                                        var h = (location.hash||'').replace('#','');
                                        document.querySelectorAll('.account-hero-actions a').forEach(function(a){
                                            a.classList.toggle('active', a.getAttribute('href') === ('#'+h));
                                        });
                                    }
                                    window.addEventListener('hashchange', highlightActions);
                                    document.addEventListener('DOMContentLoaded', highlightActions);
                                })();
                                </script>

                                <p class="account-intro mb-4">
                                    Depuis votre tableau de bord, accédez rapidement à vos <a href="#account-orders" class="link-to-tab">commandes</a>,
                                    gérez vos <a href="#account-addresses" class="link-to-tab">adresses d'expédition et facturation</a>, et
                                    <a href="#account-details" class="link-to-tab">mettez à jour vos informations personnelles</a>.
                                </p>
  




                                <div class="row">
                                  

                                    <div class="col-6 col-sm-6 col-md-6 col-lg-4 mb-4">
    <?php
    if (isset($_SESSION['customer']['cust_id'])) {
        $cust_id = $_SESSION['customer']['cust_id'];

        $statement = $pdo->prepare('SELECT * FROM tbl_boutiques WHERE id_proprietaire = ? LIMIT 1');
        $statement->execute([$cust_id]);
        $result = $statement->fetchAll(PDO::FETCH_ASSOC);

        foreach ($result as $row) {
            // Vérifier si le propriétaire correspond et si la boutique est active
            if ($row['id_proprietaire'] == $cust_id) {
                $link = ($row['actif'] == 1) 
                    ? "boutique/admin_fin/index.php?id={$row['id']}&proprietaire={$row['id_proprietaire']}&boutique={$row['nom_boutique']}" 
                    : "inactif.php";
                ?>
                <a href="<?= $link ?>" class="link-to-tabs">
                    <div class="icon-box text-center">
                        <span class="icon-box-icon icon-orders">
                            <i class="w-icon-home"></i>
                        </span>
                        <div class="icon-box-content">
                            <p class="text-uppercase mb-0" title="Gestion boutique">Dashboard</p>
                        </div>
                    </div>
                </a>
                <?php
            }
        }
    }
    ?>
</div>



                                    <div class="col-6 col-sm-6 col-md-6 col-lg-4 mb-4">
                                        <a href="#account-orders" class="link-to-tab">
                                            <div class="icon-box text-center">
                                                <span class="icon-box-icon icon-orders">
                                                    <i class="w-icon-orders"></i>
                                                </span>
                                                <div class="icon-box-content">
                                                    <p class="text-uppercase mb-0" title="Commandes">Commandes</p>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="col-6 col-sm-6 col-md-6 col-lg-4 mb-4">
                                        <a href="#account-downloads" class="link-to-tab">
                                            <div class="icon-box text-center">
                                                <span class="icon-box-icon icon-download">
                                                    <i class="w-icon-download"></i>
                                                </span>
                                                <div class="icon-box-content">
                                                    <p class="text-uppercase mb-0" title="Notifications">Notifications</p>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="col-6 col-sm-6 col-md-6 col-lg-4 mb-4">
                                        <a href="#account-addresses" class="link-to-tab">
                                            <div class="icon-box text-center">
                                                <span class="icon-box-icon icon-address">
                                                    <i class="w-icon-map-marker"></i>
                                                </span>
                                                <div class="icon-box-content">
                                                    <p class="text-uppercase mb-0" title="Adresses">Adresses</p>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="col-6 col-sm-6 col-md-6 col-lg-4 mb-4">
                                        <a href="#account-details" class="link-to-tab">
                                            <div class="icon-box text-center">
                                                <span class="icon-box-icon icon-account">
                                                    <i class="w-icon-user"></i>
                                                </span>
                                                <div class="icon-box-content">
                                                    <p class="text-uppercase mb-0" title="Détails du compte">Détails</p>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                    
                                    <div class="col-6 col-sm-6 col-md-6 col-lg-4 mb-4">
                                        <a href="Deconnexion.php" class="link-to-tab">
                                            <div class="icon-box text-center">
                                                <span class="icon-box-icon icon-logout">
                                                    <i class="w-icon-logout"></i>
                                                </span>
                                                <div class="icon-box-content">
                                                    <p class="text-uppercase mb-0" title="Déconnexion">Déconnexion</p>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                </div>
                            </div>
                            
                            <style>
                            /* === Dashboard Icon Boxes - Design Ultra Professionnel === */
                            .row .icon-box {
                                background: #fff;
                                border-radius: 16px;
                                padding: 30px 20px;
                                transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
                                position: relative;
                                overflow: hidden;
                                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
                                border: 1px solid rgba(0, 0, 0, 0.05);
                                height: 100%;
                            }
                            
                            .row .icon-box::before {
                                content: '';
                                position: absolute;
                                top: 0;
                                left: -100%;
                                width: 100%;
                                height: 100%;
                                background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
                                transition: left 0.5s;
                            }
                            
                            .row a:hover .icon-box::before {
                                left: 100%;
                            }
                            
                            .row a:hover .icon-box {
                                transform: translateY(-8px) scale(1.02);
                                box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
                                border-color: transparent;
                            }
                            
                            .row .icon-box-icon {
                                width: 70px;
                                height: 70px;
                                display: inline-flex;
                                align-items: center;
                                justify-content: center;
                                border-radius: 50%;
                                margin-bottom: 15px;
                                position: relative;
                                transition: all 0.4s ease;
                            }
                            
                            .row .icon-box-icon i {
                                font-size: 32px;
                                color: #fff;
                                transition: transform 0.4s ease;
                            }
                            
                            .row a:hover .icon-box-icon {
                                transform: rotate(360deg) scale(1.1);
                            }
                            
                            .row a:hover .icon-box-icon i {
                                transform: scale(1.2);
                            }
                            
                            /* Couleurs spécifiques pour chaque icône */
                            .icon-box-icon.icon-orders:first-of-type {
                                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                                box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
                            }
                            
                            .row a:hover .icon-box-icon.icon-orders:first-of-type {
                                box-shadow: 0 12px 30px rgba(102, 126, 234, 0.6);
                            }
                            
                            .icon-orders {
                                background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
                                box-shadow: 0 8px 20px rgba(240, 147, 251, 0.4);
                            }
                            
                            .row a:hover .icon-orders {
                                box-shadow: 0 12px 30px rgba(240, 147, 251, 0.6);
                            }
                            
                            .icon-download {
                                background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
                                box-shadow: 0 8px 20px rgba(79, 172, 254, 0.4);
                            }
                            
                            .row a:hover .icon-download {
                                box-shadow: 0 12px 30px rgba(79, 172, 254, 0.6);
                            }
                            
                            .icon-address {
                                background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
                                box-shadow: 0 8px 20px rgba(67, 233, 123, 0.4);
                            }
                            
                            .row a:hover .icon-address {
                                box-shadow: 0 12px 30px rgba(67, 233, 123, 0.6);
                            }
                            
                            .icon-account {
                                background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
                                box-shadow: 0 8px 20px rgba(250, 112, 154, 0.4);
                            }
                            
                            .row a:hover .icon-account {
                                box-shadow: 0 12px 30px rgba(250, 112, 154, 0.6);
                            }
                            
                            .icon-logout {
                                background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%);
                                box-shadow: 0 8px 20px rgba(255, 107, 107, 0.4);
                            }
                            
                            .row a:hover .icon-logout {
                                box-shadow: 0 12px 30px rgba(255, 107, 107, 0.6);
                            }
                            
                            .row .icon-box-content p {
                                font-size: 13px;
                                font-weight: 700;
                                letter-spacing: 0.5px;
                                color: #333;
                                margin: 0;
                                transition: color 0.3s ease;
                                /* keep titles on one line and gracefully truncate */
                                white-space: nowrap;
                                overflow: hidden;
                                text-overflow: ellipsis;
                                max-width: 100%;
                                display: block;
                            }
                            
                            .row a:hover .icon-box-content p {
                                color: #000;
                            }
                            
                            /* Animations d'entrée */
                            @keyframes slideInUp {
                                from {
                                    opacity: 0;
                                    transform: translateY(30px);
                                }
                                to {
                                    opacity: 1;
                                    transform: translateY(0);
                                }
                            }
                            
                            .row > div {
                                animation: slideInUp 0.6s ease-out backwards;
                            }
                            
                            .row > div:nth-child(1) { animation-delay: 0.1s; }
                            .row > div:nth-child(2) { animation-delay: 0.2s; }
                            .row > div:nth-child(3) { animation-delay: 0.3s; }
                            .row > div:nth-child(4) { animation-delay: 0.4s; }
                            .row > div:nth-child(5) { animation-delay: 0.5s; }
                            .row > div:nth-child(6) { animation-delay: 0.6s; }
                            
                            /* Version Mobile */
                            @media (max-width: 767px) {
                                .row .icon-box {
                                    padding: 25px 15px;
                                    border-radius: 14px;
                                }
                                
                                .row .icon-box-icon {
                                    width: 60px;
                                    height: 60px;
                                    margin-bottom: 12px;
                                }
                                
                                .row .icon-box-icon i {
                                    font-size: 28px;
                                }
                                
                                .row .icon-box-content p {
                                    font-size: 12px;
                                }
                                
                                .row a:hover .icon-box {
                                    transform: translateY(-5px) scale(1.01);
                                }
                            }
                            
                            /* Tablettes */
                            @media (min-width: 768px) and (max-width: 991px) {
                                .row .icon-box {
                                    padding: 28px 18px;
                                }
                                
                                .row .icon-box-icon {
                                    width: 65px;
                                    height: 65px;
                                }
                                
                                .row .icon-box-icon i {
                                    font-size: 30px;
                                }
                            }
                            
                            /* Effet de pulsation sur l'icône Notifications */
                            @keyframes pulse {
                                0%, 100% { transform: scale(1); }
                                50% { transform: scale(1.05); }
                            }
                            
                            .icon-download {
                                animation: pulse 2s infinite;
                            }
                            
                            .row a:hover .icon-download {
                                animation: none;
                            }
                            </style>
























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
                                        <h4 class="icon-box-title mb-0 ls-normal">Détails du compte</h4>
                                    </div>
                                </div>

                                <div id="profile-alert" style="display:none;" class="alert" role="alert"></div>

                                <form id="profile-form" class="form account-details-form" action="#" method="post" novalidate>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="firstname">Prénom *</label>
                                                <input type="text" id="firstname" name="firstname" placeholder="Prénom"
                                                    class="form-control form-control-md" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="lastname">Nom *</label>
                                                <input type="text" id="lastname" name="lastname" placeholder="Nom"
                                                    class="form-control form-control-md" required>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group mb-3">
                                        <label for="display-name">Nom affiché *</label>
                                        <input type="text" id="display-name" name="display_name" placeholder="Nom affiché"
                                            class="form-control form-control-md mb-0" required>
                                        <p>Ce nom sera affiché dans la section du compte et dans les avis</p>
                                    </div>

                                    <div class="form-group mb-6">
                                        <label for="email_1">Adresse email *</label>
                                        <input type="email" id="email_1" name="email_1"
                                            class="form-control form-control-md" required>
                                    </div>

                                    <h4 class="title title-password ls-25 font-weight-bold">Changer le mot de passe</h4>
                                    <div class="form-group">
                                        <label class="text-dark" for="cur-password">Mot de passe actuel (laisser vide pour ne pas modifier)</label>
                                        <input type="password" class="form-control form-control-md"
                                            id="cur-password" name="cur_password">
                                    </div>
                                    <div class="form-group">
                                        <label class="text-dark" for="new-password">Nouveau mot de passe (laisser vide pour ne pas modifier)</label>
                                        <input type="password" class="form-control form-control-md"
                                            id="new-password" name="new_password">
                                    </div>
                                    <div class="form-group mb-10">
                                        <label class="text-dark" for="conf-password">Confirmer le nouveau mot de passe</label>
                                        <input type="password" class="form-control form-control-md"
                                            id="conf-password" name="conf_password">
                                    </div>

                                    <button id="profile-submit" type="submit" class="btn btn-dark btn-rounded btn-sm mb-4">Enregistrer les modifications</button>
                                </form>

                                <script>
                                (function(){
                                    const alertEl = document.getElementById('profile-alert');
                                    const form = document.getElementById('profile-form');
                                    const submitBtn = document.getElementById('profile-submit');

                                    function showAlert(message, type='success'){
                                        alertEl.className = 'alert alert-' + (type === 'success' ? 'success' : 'danger');
                                        alertEl.textContent = message;
                                        alertEl.style.display = 'block';
                                        setTimeout(()=>{ alertEl.style.display = 'none'; }, 5000);
                                    }

                                    // Load profile via AJAX
                                    async function loadProfile(){
                                        try{
                                            const res = await fetch('ajax_get_profile.php', { credentials: 'same-origin' });
                                            const json = await res.json();
                                            if(json.success){
                                                const u = json.user;
                                                document.getElementById('firstname').value = u.firstname || '';
                                                document.getElementById('lastname').value = u.lastname || '';
                                                document.getElementById('display-name').value = u.display_name || u.full_name || '';
                                                document.getElementById('email_1').value = u.email || '';
                                            } else {
                                                showAlert(json.error || 'Impossible de charger le profil', 'error');
                                            }
                                        }catch(err){
                                            console.error(err);
                                            showAlert('Erreur réseau lors du chargement du profil', 'error');
                                        }
                                    }

                                    // Basic client-side validation
                                    function validate(values){
                                        if(!values.firstname || values.firstname.trim().length < 2) return 'Prénom invalide';
                                        if(!values.lastname || values.lastname.trim().length < 2) return 'Nom invalide';
                                        if(!values.display_name || values.display_name.trim().length < 2) return 'Nom affiché invalide';
                                        const emailRe = /^[^@\s]+@[^@\s]+\.[^@\s]+$/;
                                        if(!emailRe.test(values.email)) return 'Email invalide';
                                        if(values.new_password){
                                            if(values.new_password.length < 6) return 'Le nouveau mot de passe doit contenir au moins 6 caractères';
                                            if(values.new_password !== values.conf_password) return 'Les mots de passe ne correspondent pas';
                                        }
                                        return null;
                                    }

                                    form.addEventListener('submit', async function(e){
                                        e.preventDefault();
                                        const values = {
                                            firstname: document.getElementById('firstname').value.trim(),
                                            lastname: document.getElementById('lastname').value.trim(),
                                            display_name: document.getElementById('display-name').value.trim(),
                                            email: document.getElementById('email_1').value.trim(),
                                            cur_password: document.getElementById('cur-password').value,
                                            new_password: document.getElementById('new-password').value,
                                            conf_password: document.getElementById('conf-password').value
                                        };

                                        const vErr = validate(values);
                                        if(vErr){ showAlert(vErr, 'error'); return; }

                                        submitBtn.disabled = true;
                                        submitBtn.textContent = 'Enregistrement...';

                                        try{
                                            const res = await fetch('ajax_update_profile.php', {
                                                method: 'POST',
                                                credentials: 'same-origin',
                                                headers: { 'Content-Type': 'application/json' },
                                                body: JSON.stringify(values)
                                            });
                                            const json = await res.json();
                                            if(json.success){
                                                showAlert(json.message || 'Profil mis à jour', 'success');
                                                // Update greeting name on page if present
                                                const greetingName = document.querySelector('#greeting .text-dark.font-weight-bold');
                                                if(greetingName){ greetingName.textContent = json.user.display_name || (values.firstname + ' ' + values.lastname); }
                                                // clear password fields
                                                document.getElementById('cur-password').value = '';
                                                document.getElementById('new-password').value = '';
                                                document.getElementById('conf-password').value = '';
                                            } else {
                                                showAlert(json.error || 'Erreur lors de la mise à jour', 'error');
                                            }
                                        }catch(err){
                                            console.error(err);
                                            showAlert('Erreur réseau lors de la mise à jour', 'error');
                                        }finally{
                                            submitBtn.disabled = false;
                                            submitBtn.textContent = 'Enregistrer les modifications';
                                        }
                                    });

                                    // initial load
                                    document.addEventListener('DOMContentLoaded', loadProfile);
                                })();
                                </script>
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