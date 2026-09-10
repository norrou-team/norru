<?php
ob_start();
session_start();
// Les includes devraient être absolus ou relatifs à la racine de l'application
require_once(__DIR__ . "/inc/config.php");
require_once(__DIR__ . "/inc/functions.php");
require_once(__DIR__ . "/inc/CSRF_Protect.php");

$csrf = new CSRF_Protect();

// ------------------------------------------------
// 1. GESTION DE SÉCURITÉ ET DE SESSION
// ------------------------------------------------

if (!isset($_SESSION['customer']) || !isset($_SESSION['customer']['cust_id'])) {
    // Redirection sécurisée si pas de session client
    header('Location: ' . BASE_URL . '../../register.php');
    exit;
}
$get_boutique = ($_GET['boutique']);
$customer_id = $_SESSION['customer']['cust_id'];

// Vérification statut actif et existence du client
$statement = $pdo->prepare("SELECT cust_status, cust_name, photo_profil FROM tbl_customer WHERE cust_id=? LIMIT 1");
$statement->execute([$customer_id]);
$result = $statement->fetch(PDO::FETCH_ASSOC);

if (!$result || $result['cust_status'] == 0) {
    unset($_SESSION['customer']);
    header('Location: ' . BASE_URL . '../../register.php');
    exit;
}

// Mise à jour de la session avec les données fraiches (Sécurité/Actualisation)
$_SESSION['customer']['cust_name'] = $result['cust_name'];
$_SESSION['customer']['photo_profil'] = $result['photo_profil'];

// ------------------------------------------------
// 2. GESTION DES PARAMÈTRES ET URL
// ------------------------------------------------

// Nettoyage et sécurisation des entrées GET (Nommage plus clair)
$shop_id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_NUMBER_INT) ?: 0;
$owner_name = filter_input(INPUT_GET, 'proprietaire', FILTER_SANITIZE_SPECIAL_CHARS) ?: '';
$shop_name = filter_input(INPUT_GET, 'boutique', FILTER_SANITIZE_SPECIAL_CHARS) ?: 'Administration';

// Création d'une chaine de requête réutilisable pour les liens
$url_params = "?id={$shop_id}&proprietaire={$owner_name}&boutique={$shop_name}";

// Fonction pour gérer la classe 'active' du menu (Optimisée)
$current_page = basename($_SERVER['SCRIPT_NAME']);

function isActive($pages) {
    global $current_page;
    if(is_array($pages)) {
        return in_array($current_page, $pages) ? 'active' : '';
    }
    return ($current_page === $pages) ? 'active' : '';
}
?>
<?php
// ... (Logic PHP from previous step remains the same) ...
// The PHP logic for security, session, and URL parameters is kept as improved.
?>

<?php
// ... (Logic PHP from previous step remains the same for security, session, and URL parameters) ...
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Gérance Boutique | <?php echo $shop_name; ?></title>
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/ionicons.min.css">
    <link rel="stylesheet" href="css/AdminLTE.min.css">
    <link rel="stylesheet" href="css/skins/skin-black.min.css"> 
    <link rel="stylesheet" href="style.css">

    <style>
        /* ================================================= */
        /* === 1. VARIABLES & CONFIGURATION GLOBALE === */
        /* ================================================= */
        :root {
            /* Palette Généraliste */
            --color-accent: #007bff; /* Ancien Accent */
            --color-content-bg: #f5f5f5; 
            
            /* Nouvelle Palette Pro */
            --sidebar-bg: #1e1e2d; /* Bleu nuit profond (SaaS moderne) */
            --sidebar-hover: #2b2b40;
            --sidebar-text: #a2a3b7;
            --sidebar-text-active: #ffffff;
            --accent-color: #3699ff; /* Bleu électrique (Nouveau Accent) */
            --danger-color: #f64e60;
            --success-color: #1bc5bd;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background-color: var(--color-content-bg);
        }

        /* Réinitialisation AdminLTE de base */
        .main-sidebar, .left-side { background-color: var(--sidebar-bg); }
        .skin-black .main-header .navbar { background-color: var(--color-accent); box-shadow: 0 1px 3px rgba(0,0,0,0.15); border-bottom: none; }
        
        /* ================================================= */
        /* === 2. STYLE DU HEADER (LOGO & NAVBAR) === */
        /* ================================================= */
        .main-header .logo { 
            background-color: var(--sidebar-bg) !important; 
            height: 50px; 
            line-height: 50px;
            border-bottom: none; 
            box-shadow: 0 1px 3px rgba(0,0,0,0.15);
            font-size: 18px;
            font-weight: 600; 
            letter-spacing: 0.5px;
            overflow: hidden;
            white-space: nowrap;
        }

        .main-header .logo .logo-lg {
            font-weight: 700;
            color: #fff;
        }
        
        /* ================================================= */
        /* === 3. STYLE DE LA SIDEBAR (Menu Pro Dark) === */
        /* ================================================= */
        .main-sidebar {
            box-shadow: 0 0 20px rgba(0,0,0,0.2);
        }

        /* Panneau Utilisateur */
        .user-panel {
            padding: 20px 25px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }
        .user-panel .image img {
            width: 45px; height: 45px;
            border-radius: 8px; 
            border: 2px solid rgba(255,255,255,0.1);
            object-fit: cover;
        }
        .user-panel .info { padding-left: 15px; }
        .user-panel .info p { font-weight: 600; margin-bottom: 2px; color: #fff; font-size: 14px; }
        .user-panel .info a { font-size: 11px; color: var(--success-color); font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; }

        /* Menu de Navigation */
        .sidebar-menu { margin-top: 10px; }
        .sidebar-menu > li.header {
            color: #5d5f75;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 15px 25px 5px 25px;
            letter-spacing: 1px;
        }
        .sidebar-menu > li > a {
            padding: 12px 25px;
            color: var(--sidebar-text);
            font-weight: 500;
            font-size: 13.5px;
            border-left: 3px solid transparent;
            transition: all 0.2s ease;
        }
        .sidebar-menu > li > a > i {
            width: 25px;
            text-align: center;
            font-size: 16px;
            margin-right: 5px;
            color: #494b74; 
            transition: color 0.2s;
        }
        .sidebar-menu > li:hover > a { background-color: var(--sidebar-hover); color: var(--sidebar-text-active); }
        .sidebar-menu > li:hover > a > i { color: var(--accent-color); }

        .sidebar-menu > li.active > a {
            background-color: var(--sidebar-hover);
            color: var(--sidebar-text-active);
            border-left-color: var(--accent-color);
        }
        .sidebar-menu > li.active > a > i { color: var(--accent-color); }
        
        /* Sous-menus (Treeview) */
        .sidebar-menu .treeview-menu { background-color: #151521; padding-left: 0; }
        .sidebar-menu .treeview-menu > li > a { 
            padding: 10px 25px 10px 55px;
            color: var(--sidebar-text);
            font-size: 13px;
            opacity: 0.8;
        }
        .sidebar-menu .treeview-menu > li > a:hover,
        .sidebar-menu .treeview-menu > li.active > a { color: var(--sidebar-text-active); opacity: 1; background: transparent; }
        .sidebar-menu .treeview-menu > li > a > i { font-size: 6px; margin-right: 10px; vertical-align: middle; width: auto; }

        /* ================================================= */
        /* === 4. DASHBOARD CARDS (HAUTE GAMME & MOBILE) === */
        /* ================================================= */
        .content-header { margin-bottom: 25px; }
        
        .section-title {
            font-size: 16px; font-weight: 700; color: #64748b;
            text-transform: uppercase; letter-spacing: 1px;
            margin-bottom: 20px; margin-top: 10px;
            border-left: 3px solid var(--accent-color);
            padding-left: 10px;
        }

        .dash-card {
            background: #fff; border-radius: 12px;
            padding: 20px; margin-bottom: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.03);
            border: 1px solid rgba(0,0,0,0.02);
            display: flex; flex-direction: column;
            justify-content: space-between;
            transition: transform 0.2s, box-shadow 0.2s;
            height: 100%; min-height: 130px;
        }
        .dash-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(54, 153, 255, 0.15);
        }

        .dash-icon {
            width: 45px; height: 45px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px;
        }
        .bg-blue-light { background: rgba(54, 153, 255, 0.1); color: #3699ff; }
        .bg-green-light { background: rgba(27, 197, 189, 0.1); color: #1bc5bd; }
        .bg-red-light { background: rgba(246, 78, 96, 0.1); color: #f64e60; }
        .bg-purple-light { background: rgba(137, 80, 252, 0.1); color: #8950fc; }
        .bg-warning-light { background: rgba(255, 168, 0, 0.1); color: #ffa800; }

        .dash-info h3 { margin: 5px 0; font-size: 28px; font-weight: 800; color: #1e1e2d; }
        .dash-info p { margin: 0; color: #b5b5c3; font-size: 13px; font-weight: 500; }


        /* RÈGLES SPÉCIFIQUES POUR MOBILE (2 PAR LIGNE : col-xs-6) */
        @media (max-width: 768px) {
            /* Compenser le padding par défaut de Bootstrap pour un meilleur ajustement 2-col */
            .col-xs-6 {
                padding-left: 5px;
                padding-right: 5px;
            }
            
            .dash-card {
                padding: 15px;
                min-height: 110px;
                margin-bottom: 10px;
            }

            .dash-icon {
                width: 35px; height: 35px; font-size: 16px; border-radius: 8px;
            }

            .dash-info h3 { font-size: 20px; }
            .dash-info p {
                font-size: 11px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis; 
            }
        }

        /* ================================================= */
/* === HEADER STYLE - DARK MODE PREMIUM (#1e1e2d) === */
/* ================================================= */

/* 1. Logo Zone */
.main-header .logo {
    background-color: #1e1e2d !important; /* Même couleur que la sidebar */
    color: #ffffff;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05); /* Séparation très subtile */
    height: 60px; /* Un peu plus haut pour l'élégance */
    line-height: 60px;
    font-family: 'Inter', sans-serif;
    transition: width 0.3s ease-in-out;
}

.main-header .logo .logo-lg {
    font-size: 18px;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
    background: linear-gradient(90deg, #fff, #a2a3b7); /* Effet texte métallique subtil */
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

/* 2. Navbar (Barre de navigation supérieure) */
.skin-black .main-header .navbar {
    background-color: #1e1e2d; /* Fond sombre unifié */
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    min-height: 60px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2); /* Ombre portée pour la profondeur */
    transition: margin-left 0.3s ease-in-out;
}

/* 3. Bouton Sidebar Toggle (Hamburger) */
.main-header .sidebar-toggle {
    color: #a2a3b7; /* Couleur icône inactive */
    font-size: 18px;
    padding: 20px 20px; /* Centrage vertical (60px height) */
    transition: all 0.3s;
    border-right: 1px solid rgba(255, 255, 255, 0.02);
}

.main-header .sidebar-toggle:hover {
    background-color: #2b2b40; /* Couleur hover sidebar */
    color: #3699ff; /* Accent bleu au survol */
}

/* 4. Menu Utilisateur (Dropdown) */
.navbar-custom-menu > .navbar-nav > li > a {
    color: #a2a3b7;
    font-weight: 500;
    padding-top: 20px;
    padding-bottom: 20px;
    transition: all 0.3s;
    display: flex;
    align-items: center;
}

.navbar-custom-menu > .navbar-nav > li > a:hover,
.navbar-custom-menu > .navbar-nav > li > a:focus,
.navbar-custom-menu > .navbar-nav > li.open > a {
    background-color: #2b2b40;
    color: #ffffff;
}

/* Image utilisateur dans la navbar */
.navbar-nav > .user-menu > .dropdown-toggle > img {
    width: 36px;
    height: 36px;
    border-radius: 8px; /* Carré arrondi moderne */
    border: 2px solid rgba(54, 153, 255, 0.3); /* Bordure accent subtile */
    margin-right: 10px;
    float: none; /* Reset AdminLTE */
}

.navbar-nav > .user-menu > .dropdown-toggle > span {
    font-size: 14px;
    font-weight: 600;
    letter-spacing: 0.3px;
}

/* 5. Dropdown Menu (Le panneau qui s'ouvre) */
.navbar-nav > .user-menu > .dropdown-menu {
    border-radius: 8px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.4);
    background-color: #1e1e2d; /* Fond sombre */
    border: 1px solid rgba(255, 255, 255, 0.05);
    width: 280px;
    margin-top: 10px;
    padding: 0;
    animation: fadeInDown 0.2s ease-out;
}

/* En-tête du dropdown (Avatar large) */
.navbar-nav > .user-menu > .dropdown-menu > li.user-header {
    background-color: #2b2b40; /* Légèrement plus clair */
    height: auto;
    padding: 25px 15px;
    border-top-left-radius: 8px;
    border-top-right-radius: 8px;
}

.navbar-nav > .user-menu > .dropdown-menu > li.user-header > img {
    border-radius: 12px;
    border: 3px solid #3699ff; /* Accent fort */
    width: 80px;
    height: 80px;
}

.navbar-nav > .user-menu > .dropdown-menu > li.user-header > p {
    color: #ffffff;
    font-size: 16px;
    font-weight: 700;
    margin-top: 10px;
}

.navbar-nav > .user-menu > .dropdown-menu > li.user-header > p > small {
    display: block;
    font-size: 12px;
    color: #a2a3b7;
    margin-top: 5px;
    font-weight: 500;
}

/* Pied du dropdown (Boutons) */
.navbar-nav > .user-menu > .dropdown-menu > li.user-footer {
    background-color: #1e1e2d;
    padding: 15px 20px;
    border-bottom-left-radius: 8px;
    border-bottom-right-radius: 8px;
    border-top: 1px solid rgba(255, 255, 255, 0.05);
    display: flex;
    justify-content: space-between;
}

.navbar-nav > .user-menu > .dropdown-menu > li.user-footer .btn-default {
    background-color: transparent;
    color: #a2a3b7;
    border: 1px solid #3f4254;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    transition: all 0.3s;
    padding: 8px 16px;
}

.navbar-nav > .user-menu > .dropdown-menu > li.user-footer .btn-default:hover {
    background-color: #3699ff;
    color: #fff;
    border-color: #3699ff;
    box-shadow: 0 4px 12px rgba(54, 153, 255, 0.3);
}

@keyframes fadeInDown {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}
    </style>
</head>

<body class="hold-transition skin-black sidebar-mini fixed">
    <div class="wrapper">
    <header class="main-header">
    <a href="index.php<?php echo $url_params; ?>" class="logo">
        <span class="logo-mini"><b><?php echo strtoupper(substr($shop_name, 0, 1)); ?></b></span>
        <span class="logo-lg"><b><?php echo htmlspecialchars($shop_name); ?></b></span>
    </a>

    <nav class="navbar navbar-static-top">
        <a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button">
            <span class="sr-only">Navigation</span>
            <i class="fas fa-bars"></i> </a>

        <div class="navbar-custom-menu">
            <ul class="nav navbar-nav">
                <li class="dropdown user user-menu">
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                        <?php 
                        $photo = !empty($_SESSION['customer']['photo_profil']) ? $_SESSION['customer']['photo_profil'] : 'default.png';
                        // Utilisez une URL absolue ou relative correcte
                        // Astuce Pro : Utilisez une image par défaut externe jolie si pas d'image
                        $photoUrl = !empty($_SESSION['customer']['photo_profil']) 
                            ? "../../assets/uploads/profil/" . $photo 
                            : "https://ui-avatars.com/api/?name=" . urlencode($_SESSION['customer']['cust_name']) . "&background=3699ff&color=fff&size=128&rounded=true";
                        ?>
                        <img src="<?php echo $photoUrl; ?>" class="user-image" alt="User Image">
                        <span class="hidden-xs"><?php echo htmlspecialchars($_SESSION['customer']['cust_name']); ?></span>
                        <i class="fas fa-angle-down" style="font-size: 12px; margin-left: 5px; opacity: 0.5;"></i>
                    </a>
                    
                    <ul class="dropdown-menu">
                        <li class="user-header">
                            <img src="<?php echo $photoUrl; ?>" alt="User Image">
                            <p>
                                <?php echo htmlspecialchars($_SESSION['customer']['cust_name']); ?>
                                <small>Gérant de Boutique</small>
                            </p>
                        </li>
                        
                        <li class="user-footer">
                            <div class="pull-left">
                                <a href="profile-edit.php" class="btn btn-default btn-flat">
                                    <i class="fas fa-user-cog"></i> Profil
                                </a>
                            </div>
                            <div class="pull-right">
                                <a href="logout.php" class="btn btn-default btn-flat">
                                    <i class="fas fa-sign-out-alt"></i> Sortir
                                </a>
                            </div>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </nav>
</header>
       

        <aside class="main-sidebar">
            <section class="sidebar">
                
                <div class="user-panel">
                    <div class="pull-left image">
                        <img src="<?php echo !empty($_SESSION['customer']['photo_profil']) ? '../../assets/uploads/profil/'.$_SESSION['customer']['photo_profil'] : 'https://ui-avatars.com/api/?name='.urlencode($_SESSION['customer']['cust_name']).'&background=3699ff&color=fff&size=45'; ?>" class="img-circle" alt="User Image">
                    </div>
                    <div class="pull-left info">
                        <p><?php echo substr($_SESSION['customer']['cust_name'], 0, 18); ?></p>
                        <a href="#"><i class="fa fa-circle text-success"></i> En Ligne</a>
                    </div>
                </div>

                <ul class="sidebar-menu" data-widget="tree">
                    
                    <li class="header">TABLEAU DE BORD</li>
                    
                    <li class="<?php echo isActive('index.php'); ?>">
                        <a href="index.php<?php echo $url_params; ?>">
                            <i class="fas fa-chart-pie"></i> <span>Vue d'ensemble</span>
                        </a>
                    </li>
                    
                    <li class="<?php echo isActive('order.php'); ?>">
                        <a href="order.php<?php echo $url_params; ?>">
                            <i class="fas fa-shopping-bag"></i> <span>Commandes</span>
                            <span class="pull-right-container">
                                <small class="label pull-right bg-green">New</small>
                            </span>
                        </a>
                    </li>
                    <li class="<?php echo isActive('Live.php'); ?>">
                        <a href="Live.php<?php echo $url_params; ?>">
                            <i class="fas fa-shopping-bag"></i> <span>Live</span>
                            <span class="pull-right-container">
                                <small class="label pull-right bg-green">New</small>
                            </span>
                        </a>
                    </li>

                    <li class="header">CATALOGUE</li>

                    <li class="treeview <?php echo isActive(['product.php', 'product-add.php', 'product-edit.php']); ?>">
                        <a href="#">
                            <i class="fas fa-box-open"></i> <span>Gestion Produits</span>
                            <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            <li class="<?php echo isActive('product.php'); ?>"><a href="product.php<?php echo $url_params; ?>"><i class="fas fa-circle"></i> Liste des Produits</a></li>
                            <li class="<?php echo isActive('product-add.php'); ?>"><a href="product-add.php<?php echo $url_params; ?>"><i class="fas fa-circle"></i> Ajouter un Produit</a></li>
                        </ul>
                    </li>

                    <li class="treeview <?php echo isActive(['top-category.php', 'mid-category.php', 'end-category.php']); ?>">
                        <a href="#">
                            <i class="fas fa-layer-group"></i> <span>Catégories</span>
                            <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            <li class="<?php echo isActive('top-category.php'); ?>"><a href="top-category.php<?php echo $url_params; ?>"><i class="fas fa-circle"></i> Principales</a></li>
                            <li class="<?php echo isActive('mid-category.php'); ?>"><a href="mid-category.php<?php echo $url_params; ?>"><i class="fas fa-circle"></i> Sous-catégories</a></li>
                            <li class="<?php echo isActive('end-category.php'); ?>"><a href="end-category.php<?php echo $url_params; ?>"><i class="fas fa-circle"></i> Finales</a></li>
                        </ul>
                    </li>
                    
                    <li class="treeview <?php echo isActive(['size.php', 'color.php']); ?>">
                        <a href="#">
                            <i class="fas fa-swatchbook"></i> <span>Attributs</span>
                            <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            <li><a href="size.php<?php echo $url_params; ?>"><i class="fas fa-circle"></i> Tailles</a></li>
                            <li><a href="color.php<?php echo $url_params; ?>"><i class="fas fa-circle"></i> Couleurs</a></li>
                        </ul>
                    </li>

                    <li class="header">CLIENTS & MARKETING</li>

                    <li class="treeview <?php echo isActive(['coupon_form.php', 'loyalty_form.php']); ?>">
                        <a href="#">
                            <i class="fas fa-percent"></i> <span>Promotions</span>
                            <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            <li><a href="coupon_form.php<?php echo $url_params; ?>"><i class="fas fa-circle"></i> Coupons</a></li>
                            <li><a href="loyalty_form.php<?php echo $url_params; ?>"><i class="fas fa-circle"></i> Fidélité</a></li>
                        </ul>
                    </li>

                    <li class="treeview <?php echo isActive(['subscriber.php', 'social-media.php', 'slider.php']); ?>">
                        <a href="#">
                            <i class="fas fa-bullhorn"></i> <span>Marketing</span>
                            <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            <li><a href="subscriber.php<?php echo $url_params; ?>"><i class="fas fa-circle"></i> Abonnés</a></li>
                            <li><a href="social-media.php<?php echo $url_params; ?>"><i class="fas fa-circle"></i> Réseaux Sociaux</a></li>
                            <li><a href="slider.php<?php echo $url_params; ?>"><i class="fas fa-circle"></i> Bannières (Sliders)</a></li>
                        </ul>
                    </li>
                    
                    <li class="<?php echo isActive(['message.php', 'message_.php']); ?>">
                        <a href="message.php<?php echo $url_params; ?>">
                            <i class="fab fa-facebook-messenger"></i> <span>Messagerie</span>
                            <span class="pull-right-container">
                                <small class="label pull-right bg-blue">Hot</small>
                            </span>
                        </a>
                    </li>

                    <li class="header">SYSTÈME</li>
                    
                    <li class="<?php echo isActive('settings.php'); ?>">
                        <a href="settings.php<?php echo $url_params; ?>">
                            <i class="fas fa-cogs"></i> <span>Configuration</span>
                        </a>
                    </li>

                    <li class="treeview <?php echo isActive(['shipping-cost.php', 'country.php']); ?>">
                        <a href="#">
                            <i class="fas fa-truck-loading"></i> <span>Livraison</span>
                            <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            <li><a href="country.php<?php echo $url_params; ?>"><i class="fas fa-circle"></i> Zones (Pays)</a></li>
                            <li><a href="shipping-cost.php<?php echo $url_params; ?>"><i class="fas fa-circle"></i> Frais de Port</a></li>
                              <li><a href="save_policy.php<?php echo $url_params; ?>"><i class="fas fa-circle"></i> politique</a></li>
                       
                        </ul>
                    </li>

                </ul>
            </section>
        </aside>

        
      
   
        <div class="content-wrapper">
            
               