<?php 
ob_start();
session_start();
include("style/admin/inc/config.php");
include("style/admin/inc/functions.php");
include("style/admin/inc/CSRF_Protect.php");
$csrf = new CSRF_Protect();
$error_message = '';
$success_message = '';
$error_message1 = '';
$success_message1 = '';

// Getting all language variables into array as global variable
$i=1;
$statement = $pdo->prepare("SELECT * FROM tbl_language");
$statement->execute();
$result = $statement->fetchAll(PDO::FETCH_ASSOC);                           
foreach ($result as $row) {
    define('LANG_VALUE_'.$i,$row['lang_value']);
    $i++;
}

$statement = $pdo->prepare("SELECT * FROM tbl_settings WHERE id=16");
$statement->execute();
$result = $statement->fetchAll(PDO::FETCH_ASSOC);
foreach ($result as $row)
{
    $logo = $row['logo'];
    $favicon = $row['favicon'];
    $contact_email = $row['contact_email'];
    $contact_phone = $row['contact_phone'];
    $meta_title_home = $row['meta_title_home'];
    $meta_keyword_home = $row['meta_keyword_home'];
    $meta_description_home = $row['meta_description_home'];
    $before_head = $row['before_head'];
    $after_body = $row['after_body'];
}

// Checking the order table and removing the pending transaction that are 24 hours+ old. Very important
$current_date_time = date('Y-m-d H:i:s');
$statement = $pdo->prepare("SELECT * FROM tbl_payment WHERE payment_status=?");
$statement->execute(array('Pending'));
$result = $statement->fetchAll(PDO::FETCH_ASSOC);                           
foreach ($result as $row) {
    $ts1 = strtotime($row['payment_date']);
    $ts2 = strtotime($current_date_time);     
    $diff = $ts2 - $ts1;
    $time = $diff/(3600);
    if($time>24) {

        // Return back the stock amount
        $statement1 = $pdo->prepare("SELECT * FROM tbl_order WHERE payment_id=?");
        $statement1->execute(array($row['payment_id']));
        $result1 = $statement1->fetchAll(PDO::FETCH_ASSOC);
        foreach ($result1 as $row1) {
            $statement2 = $pdo->prepare("SELECT * FROM tbl_product WHERE p_id=?");
            $statement2->execute(array($row1['product_id']));
            $result2 = $statement2->fetchAll(PDO::FETCH_ASSOC);                         
            foreach ($result2 as $row2) {
                $p_qty = $row2['p_qty'];
            }
            $final = $p_qty+$row1['quantity'];

            $statement = $pdo->prepare("UPDATE tbl_product SET p_qty=? WHERE p_id=?");
            $statement->execute(array($final,$row1['product_id']));
        }
        
        // Deleting data from table
        $statement1 = $pdo->prepare("DELETE FROM tbl_order WHERE payment_id=?");
        $statement1->execute(array($row['payment_id']));

        $statement1 = $pdo->prepare("DELETE FROM tbl_payment WHERE id=?");
        $statement1->execute(array($row['id']));
    }
}

 if(isset($_Get['action'])){
        if(!empty($_SESSION['panier'])){
        foreach($_POST['quantite'] as $key => $val){
            if($val==0){
                unset($_SESSION['panier'][$key]);
            }else{
                $_SESSION['panier'][$key]['quantite']=$val;
            }
        }
        }
    }

?>
<?php
$statement = $pdo->prepare("SELECT * FROM tbl_settings WHERE id=16");
$statement->execute();
$result = $statement->fetchAll(PDO::FETCH_ASSOC);
foreach ($result as $row)
{
    $footer_about = $row['footer_about'];
    $contact_email = $row['contact_email'];
    $contact_phone = $row['contact_phone'];
    $contact_address = $row['contact_address'];
    $footer_copyright = $row['footer_copyright'];
    $total_recent_post_footer = $row['total_recent_post_footer'];
    $total_popular_post_footer = $row['total_popular_post_footer'];
    $newsletter_on_off = $row['newsletter_on_off'];
    $before_body = $row['before_body'];
}
?>


<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0">

    <title>KIMRAH</title>

    <meta name="keywords" content="Nuru" />
    <meta name="author" content="D-THEMES">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/icons/kimrah.png">

    <!-- WebFont.js -->
    <script>
        WebFontConfig = {
            google: { families: ['Poppins:400,500,600,700,800'] }
        };
        (function (d) {
            var wf = d.createElement('script'), s = d.scripts[0];
            wf.src = 'assets/js/webfont.js';
            wf.async = true;
            s.parentNode.insertBefore(wf, s);
        })(document);
    </script>

    <link rel="preload" href="./assets/vendor/fontawesome-free/webfonts/fa-regular-400.woff2" as="font" type="font/woff2"
        crossorigin="anonymous">
    <link rel="preload" href="./assets/vendor/fontawesome-free/webfonts/fa-solid-900.woff2" as="font" type="font/woff2"
        crossorigin="anonymous">
    <link rel="preload" href="./assets/vendor/fontawesome-free/webfonts/fa-brands-400.woff2" as="font" type="font/woff2"
        crossorigin="anonymous">
    <link rel="preload" href="./assets/fonts/wolmart.woff?png09e" as="font" type="font/woff" crossorigin="anonymous">

    <!-- Vendor CSS -->
    <link rel="stylesheet" type="text/css" href="./assets/vendor/fontawesome-free/css/all.min.css">

    <!-- Plugins CSS -->
    <!-- <link rel="stylesheet" href="assets/vendor/swiper/swiper-bundle.min.css"> -->
    <link rel="stylesheet" type="text/css" href="./assets/vendor/animate/animate.min.css">
    <link rel="stylesheet" type="text/css" href="./assets/vendor/magnific-popup/magnific-popup.min.css">
    <!-- Link Swiper's CSS -->
    <link rel="stylesheet" href="./assets/vendor/swiper/swiper-bundle.min.css">

    <!-- Default CSS -->
    <link rel="stylesheet" type="text/css" href="./assets/css/demos1.min.css">

<link rel="stylesheet" type="text/css" href="./assets/css/demo14s.min.css">
<link rel="stylesheet" type="text/css" href="./assets/css/style.css">
<link rel="stylesheet" type="text/css" href="./assets/css/style.min.css">
    <!-- Checkout custom styles -->
    <link rel="stylesheet" type="text/css" href="./dassets/css/checkout.css">

    <!-- Evanto analytics helper -->
    <script src="/assets/js/analytics.js"></script>

</head>



<style>

    .welcome-logo {
        display: inline-block;
        max-height: 28px;
        width: auto;
        vertical-align: middle;
    }

    .mobile-menu-container .tab-pane {
        display: none;
    }

    .mobile-menu-container .tab-pane.active {
        display: block;
    }

    .mobile-tab-link {
        cursor: pointer;
    }

    .mobile-categories-wrap {
        background: #fff;
        border-radius: 6px;
        padding: 0.8rem 0;
    }

    .mobile-categories-wrap .category-menu {
        background: #fff;
    }

    /* Afficher l'icône de recherche sur mobile */
    @media (max-width: 479px) {
        .header-middle .header-right {
            display: flex !important;
        }
        
        /* Masquer les autres éléments sauf la recherche sur mobile */
        .header-middle .header-right .account,
        .header-middle .header-right .divider,
        .header-middle .header-right .wishlist,
        .header-middle .header-right .compare,
        .header-middle .header-right .compare.label-down {
            display: none !important;
        }
        
        /* Afficher uniquement l'icône de recherche */
        .header-middle .header-right .search-toggle {
            display: flex !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        
        /* Style de l'icône de recherche sur mobile */
        .search-toggle i {
            font-size: 24px;
            color: #ffffff;
        }
        
        .search-toggle span {
            display: none !important;
        }
    }

    .header-bottom,.header-middle,.header-top{display:flex}.header-center,.header-left,.header-right{display:flex;align-items:center}.header-right{margin-left:auto}.has-center .header-right{flex:1}.has-center .header-right{justify-content:flex-end}.has-center .header-center{margin-left:2rem;margin-right:2rem}
    .header-top{background:#132A36;font-size:1.1rem;letter-spacing:-0.03em;text-transform:none;color:#ccc}
    .header-top .header-right{padding-right:0.2rem}
    .header-top .header-right>.dropdown:first-child{margin-left:0}
    .header-top .header-right>.dropdown:hover .dropdown-box:before{visibility:visible;opacity:1;top:auto;bottom:100%}
    .header-top .header-right .dropdown-box:before{content:"";position:absolute;z-index:1002;left:50%;top:-9999px;transform:translateX(-50%);border:11px solid transparent;border-bottom:11px solid #fff;transition:opacity 0.2s ease-out,transform 0.2s ease-out;visibility:hidden;opacity:0;cursor:pointer;pointer-events:none}
    .header-top .header-right a{display:flex;align-items:center}
    .header-top .header-right i{margin-right:0.5rem;font-size:1.5rem;margin-left:0.2rem}
    .header-top .header-right>*{margin-left:2rem}

    .header-top .header-right .delimiter{margin:0 0.3rem;color:#aaa}
    .header-top .header-right .divider{width:1px;height:1.5rem;background-color:#ccc}
    .logo{min-width:14.4rem;margin-right:2rem}.logo img{display:block}
    .header h1{line-height:0;margin-bottom:0}
    .header-bottom{color:#fff;background:#183544;font-size:1.4rem;font-weight:600;letter-spacing:-0.025em}.header-bottom .main-nav{margin-left:2.1rem}.header-bottom .header-right{padding-right:0.2rem}.header-bottom .header-right>a{display:flex;align-items:center;padding:1.4rem 0 1.3rem}.header-bottom .header-right>a i{vertical-align:middle}.header-bottom .header-right>a i.w-icon-map-marker{font-size:2.2rem;margin-top:-0.5rem}.header-bottom .header-right>a i.w-icon-sale{font-size:2.4rem;margin-right:0.8rem}.header-bottom .header-right>a:first-child{margin-right:3.2rem}.header-bottom:not(.fixed) .show-dropdown .dropdown-box{opacity:1;visibility:visible;transform:none;box-shadow:none!important;margin-top:2rem}.welcome-msg{margin:0;font-size:inherit;font-weight:inherit;letter-spacing:-0.022em;line-height:1.5;white-space:nowrap;padding:14px 0;text-transform:uppercase}.header-middle{padding-top:3.2rem;padding-bottom:3.2rem;color:#fff;background:#183544;font-size:1.2rem;border-bottom:1px solid rgba(153,153,153,0.2);padding:2.9rem 0 2.8rem}.header-middle .header-left{flex:1}.account{display:flex;margin-right:2rem}.account .login{font-size:1.3rem;line-height:1.5em;color:#999;transition:color 0.3s}.account .w-icon-account{color:white;width:5.3rem;height:5.3rem;border:1px solid rgba(238,238,238,0.5);font-size:2.6rem;transition:border-color 0.3s,color 0.3s}.account span{color:#ccc;transition:color 0.3s}.account b{color:white;font-size:1.5rem;transition:color 0.3s}.account:hover .login,.account:hover b,.account:hover span{color:#F4442C}.account:hover .w-icon-account{color:#F4442C;border-color:#F4442C}.header-search{position:relative;width:100%;max-width:38rem}.header-search input.form-control{flex:1;min-width:40px;padding:0.9rem;border:2px solid #F4442C;border-right:0;font-size:1.2rem;letter-spacing:0;font-family:Poppins,sans-serif}.header-search input.form-control::placeholder{color:inherit}.header-search .btn-search{margin:0;padding:0;min-width:4.5rem;color:#333;border-left:0;border-color:#F4442C;font-size:1.5rem;font-weight:normal;letter-spacing:-0.025em;text-transform:none}.header-search .btn-search i{font-size:1.7rem;line-height:1;letter-spacing:-0.01em;font-weight:500}.header-search .btn-search:active,.header-search .btn-search:focus,.header-search .btn-search:hover{color:#F4442C;background-color:transparent}.header-search .select-box:before{right:1.2rem;margin-top:-0.1rem;font-weight:400}.header-search .select-box select{position:relative;padding:0 2rem 0 1.5rem;border:0;font-weight:400;z-index:1}.header-search.hs-toggle .input-wrapper{position:absolute;display:flex;right:-2.5rem;top:100%;min-width:30rem;padding:1.5rem;height:auto;background-color:#fff;box-shadow:0 2px 35px rgba(0,0,0,0.1);visibility:hidden;opacity:0;transform:translate3d(0,20px,0);z-index:100;transition:transform 0.3s,visibility 0.3s,opacity 0.3s}.header-search.hs-toggle:hover{color:#F4442C}.header-search.hs-toggle .form-control{padding:1.4rem 2rem;font-size:1.3rem;color:#777;background-color:#f4f4f4;border:none;height:5rem}.header-search.hs-toggle .btn-search{background-color:#f4f4f4;min-width:5rem;font-size:1.8rem;color:#222;border:none}.header-search.hs-toggle .btn-search i{margin-bottom:0.3rem;font-size:inherit}.header-search.hs-toggle.show .input-wrapper{opacity:1;visibility:visible;transform:translate3d(0,0,0)}.header-search.hs-toggle.show .search-toggle:after{opacity:1;visibility:visible;transform:translate(50%,0)}.header-search.hs-expanded{flex:1;margin:0 auto;min-width:auto;max-width:75.3rem;height:4.8rem}.header-search.hs-expanded .select-box{width:14.6rem;border:2px solid #F4442C;border-right:none;color:#666666}.header-search.hs-expanded .select-box:after{content:"";height:35px;width:1px;background:#e5e5e5;position:absolute;right:0;top:50%;transform:translateY(-50%)}.header-search.hs-expanded input.form-control{color:#666;border-right:none;border-left:none}.header-search.hs-expanded .btn-search{display:flex;align-items:center;justify-content:center;transition:opacity 0.4s,color 0.4s}.header-search.hs-expanded .btn-search i{margin:0}.header-search.hs-expanded .btn-search span{margin-right:0.5rem;letter-spacing:-0.03em}.header-search.hs-simple{min-width:35rem}.header-search.hs-simple .input-wrapper{height:4.8rem}.header-search.hs-simple input.form-control{border:none;background-color:#f5f5f5}.header-search.hs-simple .btn-search{position:absolute;right:0;height:100%;min-width:4.5rem;background:transparent;color:#666}.header-search.hs-rounded .form-control,.header-search.hs-rounded .select-box{border-radius:0.5rem 0 0 0.5rem}.header-search.hs-rounded .btn-search{border-radius:0 0.5rem 0.5rem 0}.header-search.hs-rounded.hs-simple input.form-control{border-radius:5rem}.header-search.hs-rounded.hs-expanded .form-control{border-radius:0}.header-search.hs-round .form-control,.header-search.hs-round .select-box{border-radius:0.3rem 0 0 0.3rem}.header-search.hs-round .btn-search{border-radius:0 0.3rem 0.3rem 0}.header-search.hs-round.hs-simple input.form-control{border-radius:3rem}.header-search.hs-round.hs-expanded .form-control{border-radius:0}.dir-up.hs-toggle .input-wrapper{top:auto;bottom:100%;margin-bottom:2rem}.main-nav{margin-left:5.1rem}.main-nav .menu>.has-submenu{padding-right:1.5rem}.mobile-menu-toggle{display:none;font-size:2.4rem;line-height:1}.compare{display:flex;align-items:center;margin:-0.3rem 2.8rem 0 0;color:#333}.compare span.compare-label{cursor:pointer;margin-top:0.1rem;font-weight:inherit;color:inherit}.compare i{font-size:3.3rem;color:inherit}.compare:hover{color:#F4442C}.wishlist{display:inline-flex;align-items:center;transition:color 0.3s;margin-right:2.4rem;color:#333;margin-top:0.1rem}.wishlist span{margin-top:0.3rem;font-weight:inherit;color:inherit;cursor:pointer}.wishlist i{font-size:2.7rem;color:inherit}.wishlist:hover{color:#F4442C}.header-call{position:relative;margin-right:6.1rem}.header-call .w-icon-call{margin:0 0.6rem 0.2rem 0;font-size:3rem}.header-call .call-info{margin-top:0.4rem}.header-call .phone-number{font-size:1.6rem;line-height:1.7;font-weight:600}.header-call .chat a{color:#333}.header-call .chat a:hover{color:#F4442C}.header-call:hover .phone-number,.header-call:hover .w-icon-call{color:#F4442C}.header-call:after{position:absolute;content:"";top:50%;transform:translateY(-50%);right:-2.5rem;width:1px;height:4.1rem;background-color:#e5e5e5}.cart-dropdown{color:#fff}.cart-dropdown>a i{font-size:2.6rem;color:inherit}.label-down{display:flex;align-items:center;flex-direction:column}.label-down i{display:inline-block}.label-down span{display:block}.label-down i+span{margin-top:0.3rem;letter-spacing:-0.03em;line-height:1}.header-border .header-bottom{border-bottom:1px solid #eee}@media (max-width:991px){.header .main-nav{display:none}.header .sticky-content-wrapper{display:none}
        .header-top .header-left{margin-right:2rem}.header-middle .header-right>:not(:last-child){margin-right:2rem}.header-bottom{display:none}.mobile-menu-toggle{display:block}.header-call{margin-right:1rem!important}.header-call:after{content:none}}@media (max-width:991px) and (min-width:480px){.header-middle .logo{margin-left:2rem}}
    @media (max-width:479px){.header-top .header-left{position:relative;overflow:hidden}.welcome-msg{transform:translateX(0);animation:6s linear 2s 1 showMsgFirst,12s linear 8s infinite showMsg}.header-middle .logo{margin:0 auto}.header-middle .header-right{margin-left:0!important}}.dropdown{position:relative}.dropdown.show .dropdown-box,.dropdown:hover .dropdown-box{visibility:visible;opacity:1;top:100%}.dropdown.show:after,.dropdown:hover:after{visibility:visible;opacity:1;top:calc(100% - 20px);transform:translate3d(50%,0,0)}.dropdown.show .dropdown-box,.dropdown:hover .dropdown-box{transform:translate3d(0,0,0)}.dropdown.show>a,.dropdown:hover>a{color:#F4442C}.dropdown a{display:flex;align-items:center}.dropdown a .dropdown-image{max-width:1.4rem;margin-right:0.6rem;margin-top:-1px;height:auto}.dropdown>a{line-height:1.1;padding:11px 0}.dropdown>a:after{display:inline-block;margin-left:6px;content:"";font-family:"Font Awesome 5 Free";font-size:8px;font-weight:900}.dropdown li.active>a,.dropdown li:hover>a{color:#F4442C}.dropdown-box{position:absolute;right:0;top:-9999px;padding:0.5rem 0;color:#666;background-color:#fff;box-shadow:0 4px 20px -8px rgba(0,0,0,0.3);z-index:1000;visibility:hidden;opacity:0;transition:transform 0.2s ease-out;transform:translate3d(0,-10px,0)}.dropdown-box a{padding:0.6rem 1rem;font-size:inherit;line-height:1.1}.cart-dropdown .cart-toggle{padding:0}.cart-dropdown .cart-toggle:after{content:none}.cart-dropdown .cart-label{display:block;margin:0.5rem 0 0;font-weight:inherit;letter-spacing:-0.025em}.cart-dropdown .cart-count{position:absolute;width:1.9rem;height:1.9rem;border-radius:50%;font-style:normal;z-index:1;right:-8px;top:-5px;font-family:Poppins,sans-serif;font-size:1.1rem;font-weight:400;line-height:1.8rem;background:#F4442C;color:#fff;text-align:center}.cart-dropdown .cart-header{display:flex;align-items:center;justify-content:space-between;text-transform:uppercase;margin-bottom:1.4rem}.cart-dropdown .cart-header span{font-size:1.6rem;font-weight:bold;line-height:1;color:#333}.cart-dropdown .cart-header a{padding:0;font-size:1.4rem;font-weight:400;color:#666;text-transform:capitalize}.cart-dropdown .cart-header i{margin-left:0.6rem;font-size:1.8rem}.cart-dropdown .cart-action{display:flex}.cart-dropdown .cart-action .btn{width:50%;justify-content:center;font-size:1.3rem;line-height:1;padding:1rem}.cart-dropdown .cart-action .btn:last-child{margin-left:1rem}.cart-dropdown .cart-action .btn-dark:active,.cart-dropdown .cart-action .btn-dark:focus,.cart-dropdown .cart-action .btn-dark:hover{border-color:#F4442C;background-color:#F4442C;color:#fff}.cart-dropdown .cart-total{display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;padding:1.8rem 0;font-size:1.4rem;font-weight:600;color:#333333;line-height:1;text-transform:capitalize;letter-spacing:-0.025em}.cart-dropdown .cart-total .price{font-size:1.6rem}.cart-dropdown .dropdown-box{padding:1rem 3rem 3rem;min-width:30rem;margin-top:0.5rem}.cart-dropdown .product-price{color:#F4442C;overflow:visible}.cart-dropdown .products{max-height:28rem;border-bottom:1px solid #eee;padding-bottom:2.1rem}.cart-dropdown.cart-offcanvas .dropdown-box{position:fixed;top:0;right:-34rem;max-width:34rem;margin-top:0;padding:2.4rem 2rem 2rem;width:100%;height:110vh;min-width:auto;padding:2.9rem 3rem;opacity:1;visibility:visible;transition:right 0.3s;transform:none;z-index:2499;box-shadow:none}.cart-dropdown.cart-offcanvas .products{border-top:1px solid #eee}.cart-dropdown.cart-offcanvas.opened .dropdown-box{right:0}.cart-dropdown.cart-offcanvas.opened .cart-overlay{opacity:1;visibility:visible}.cart-dropdown .cart-overlay{position:fixed;left:0;width:100vw;top:-10vh;height:120vh;background:rgba(0,0,0,0.3);z-index:2498;opacity:0;visibility:hidden;transition:opacity 0.3s}.product.product-cart{display:flex;align-items:center;position:relative;padding:2rem 0 0}.product.product-cart .product-media{max-width:8rem;flex:0 0 8rem}.product.product-cart .product-media a{display:block;padding:0}.product.product-cart .product-detail{flex:1}.product.product-cart .product-name{white-space:normal;padding:0;font-size:1.4rem;line-height:1.4;margin-bottom:1rem}.product.product-cart .price-box{display:flex;align-items:center}.product.product-cart .product-quantity{margin-right:0.7rem;font-size:1.6rem;font-weight:400;color:#999}.product.product-cart .product-quantity:after{content:"x";font-size:1.8rem;font-weight:400;margin-left:0.7rem;text-transform:none;line-height:0}.product.product-cart .btn-close{position:absolute;top:0.9rem;right:-1rem;width:2rem;height:2rem;border-radius:50%;box-shadow:0px 3px 5px 2px rgba(0,0,0,0.2);color:#333;background-color:#fff;padding-bottom:0}.product.product-cart .btn-close:hover{color:#F4442C}.product.product-cart .btn-close i{font-size:1.2rem;font-weight:600;margin:0;line-height:1.7rem}.category-dropdown>a{background:#F4442C;min-width:28rem;padding:2.4rem 2.3rem 2.4rem 2.5rem;letter-spacing:-0.01em;transition:all 0.3s;text-transform:capitalize}.category-dropdown>a i{margin-bottom:0.1rem;font-size:1.7rem;line-height:0}.category-dropdown>a span{flex:1;margin-left:0.7rem}.category-dropdown>a:after{font-family:"wolmart";content:"";font-weight:600;font-size:0.9rem}.category-dropdown>a:not(.btn):hover{color:#fff}.category-dropdown.show>a,.category-dropdown:hover>a{color:#fff;background-color:#F4442C}.category-dropdown .dropdown-box{padding:0;left:0;min-width:24rem;color:#333;box-shadow:0 2px 10px rgba(0,0,0,0.1);background-color:#fff;transition:z-index 0.3s,transform 0.3s;visibility:hidden;opacity:0;transform:translate3d(0,-1rem,0);top:100%}.category-dropdown:after,.category-dropdown:before{left:25px;transform:translate3d(50%,0,0)}.category-dropdown:after{border-bottom-color:#f4f4f4;visibility:hidden;opacity:0;top:calc(100% - 20px)}.category-dropdown.menu-fixed .dropdown-box,.category-dropdown.menu-fixed:after{visibility:hidden;opacity:0}.category-dropdown.dropdown.show .dropdown-box{box-shadow:0 2px 10px rgba(0,0,0,0.1)}.category-dropdown.dropdown.show .dropdown-box,.category-dropdown.dropdown.show:after{visibility:visible;opacity:1}.category-dropdown.has-border .category-toggle{border-left:1px solid #eee;border-right:1px solid #eee}.category-dropdown.show-dropdown .dropdown-box{border-radius:0.5rem}.category-dropdown.show-dropdown .dropdown-box:before{content:"";position:absolute;bottom:100%;left:1.7rem;border:10px solid transparent;border-bottom:10px solid #f5f5f5}.category-dropdown.show-dropdown .dropdown-box .category-menu{background-color:#f5f5f5;border-radius:0.5rem}@media (max-width:1199px){.category-dropdown>a{min-width:24rem}}@media (max-width:991px){.cart-dropdown .cart-label{display:none}}@media (max-width:479px){.cart-dropdown.cart-offcanvas .dropdown-box{max-width:28rem}}.menu{display:flex;align-items:center}.menu a{display:inline-block;color:inherit}.menu a:hover{color:#F4442C}.menu .menu-title{margin-bottom:2rem;font-size:1.4rem;font-weight:600;line-height:1;letter-spacing:-0.025em;text-transform:uppercase}.menu .submenu{padding:2rem 0;background:#fff;font-family:Poppins,sans-serif;font-size:1.4rem;font-weight:400;line-height:1;letter-spacing:0;color:#666666}.menu .submenu .has-submenu>a:after{content:"";font-weight:600;font-size:0.9rem;transform:translateY(-50%)}.menu li{position:relative;line-height:1}.menu li a{padding:0.7rem 0 0.8rem 0}.menu li .megamenu,.menu li ul{position:absolute;top:-9999px;left:100%;margin:0;box-shadow:0 2px 35px rgba(0,0,0,0.1);z-index:1001;visibility:hidden;opacity:1;transition:transform 0.3s ease-out;transform:translate3d(0,-10px,0)}.menu li .megamenu{padding:0 1rem}.menu li>.submenu{min-width:21.5rem}.menu li>.submenu li{padding:0 1.9rem}.menu .show .megamenu,.menu .show>.submenu,.menu li:hover .megamenu,.menu li:hover>.submenu{visibility:visible;top:-2rem;transform:translate3d(0,0,0)}.menu>li{margin-right:3rem}.menu>li:last-child{margin-right:0}.menu>li>a{position:relative;padding:1.8rem 0;font-weight:600;font-size:1.4rem;letter-spacing:-0.009em;line-height:1.1;text-transform:capitalize}.menu>li>a:after{margin-left:0.6rem}.menu>li .megamenu,.menu>li>.submenu{left:-1.5rem}.menu>li.active>a:not(.menu-title),.menu>li:hover>a:not(.menu-title){color:#F4442C}.menu>li.show .megamenu,.menu>li.show>.submenu,.menu>li:hover .megamenu,.menu>li:hover>.submenu{top:100%}.menu .has-submenu>a{display:block;position:relative}.menu>.has-submenu>a:after{margin-top:1px;right:-16px}.menu.no-arrow>li>a:after{content:none}.menu .megamenu ul{position:static;box-shadow:none;visibility:visible;opacity:1}.active-underline>li>a:before{content:"";position:absolute;left:0;margin-top:17px;width:100%;border-top:3px solid;border-color:inherit;transform-origin:right center;transform:scale(0,1);transition:transform 0.3s ease}.active-underline>li.active>a:before,.active-underline>li:hover>a:before{transform-origin:left center;transform:scale(1,1)}.has-submenu>a:after{display:inline-block;position:absolute;right:0;top:50%;line-height:0;vertical-align:middle;font-family:"Font Awesome 5 Free";font-size:1rem;color:inherit;content:""}.megamenu{display:flex;min-width:80rem;background:#fff}.megamenu>li{flex:1;padding:2.7rem 1rem 0}.megamenu>li.row:last-child{padding:0 2rem 2rem 0}.megamenu ul{font-size:1.4rem;font-weight:400;color:#666;padding:0;letter-spacing:0}.megamenu ul:last-child{margin-bottom:1rem}.megamenu-sm{min-width:40rem}.megamenu .menu-banner{height:calc(100% + 2.7rem);margin:-2.7rem -1rem 0;overflow:hidden}.megamenu .menu-banner figure{height:100%}.megamenu .menu-banner img{height:100%;object-fit:cover}.megamenu .menu-banner .btn:not(.btn-outline){padding:0;letter-spacing:0.005em}.menu-banner1 .banner-content{left:10%;bottom:5%}.menu-banner1 .banner-subtitle{font-size:7.187rem;letter-spacing:-0.05em;transform:rotateZ(-90deg) translate(2%,-50%);margin-bottom:35px}.menu-banner1 .banner-title{position:relative;margin-bottom:1.1rem;font-size:2.4rem;letter-spacing:-0.05em;line-height:1.3}.menu-banner1 .banner-title span{display:block;font-size:2.6rem;color:#547ca5}.menu-banner2 .banner-content{top:8%;left:12.7%}.menu-banner2 .banner-price-info{font-weight:500}.menu-banner2 .banner-title{font-size:2.5rem;line-height:1.2;margin-bottom:1.4rem}.menu-banner3 .banner-content{bottom:2.8rem;left:12.8%}.menu-banner3 .banner-subtitle{font-size:1.6rem}.menu-banner3 .banner-title{margin-bottom:0.1rem;font-size:2.4rem;line-height:1.25}.menu-banner3 .banner-price-info{margin-bottom:2.3rem;font-size:2rem}.menu-banner4 .banner-content{top:6.9%;left:12.7%}.menu-banner4 .banner-subtitle{margin-bottom:1.1rem;font-size:1.4rem;color:#ccc}.menu-banner4 .banner-title{margin-bottom:0.3rem;font-size:2.2rem;line-height:1.1}.menu-banner4 .banner-price-info{margin-bottom:1.6rem;font-size:2.2rem}.menu-banner4 .btn-outline{padding:0.75em 1.45em;letter-spacing:0}.menu-banner4 .btn-outline:active,.menu-banner4 .btn-outline:focus,.menu-banner4 .btn-outline:hover{color:#F4442C;background-color:#fff;border-color:#fff}.menu-banner5 .banner-content{margin-top:-0.2rem;left:2rem}.menu-banner5 .banner-content.text-right{right:2rem}.menu-banner5 .banner-subtitle{font-size:1.3rem;margin-bottom:0.4rem}.menu-banner5 .banner-title{margin-bottom:1.4rem;font-size:2rem}.menu-banner5 .banner-price-info{font-size:1.3rem}.tip{display:inline-block;position:relative;top:-1px;left:7px;padding:0.3rem 0.5rem 0.2rem;border-radius:0.2rem;font-size:1rem;font-weight:600;line-height:1;color:#fff;text-transform:uppercase}.tip.tip-new{background-color:#F4442C}.tip.tip-hot{background-color:#ff9742}.mobile-menu-wrapper{visibility:hidden;position:fixed;top:0;left:0;right:0;bottom:0;z-index:2400;font-family:Poppins,sans-serif;transition:visibility 0.4s}.mobile-menu-container{max-width:296px;padding:2rem 1.5rem;width:100%;height:100%;overflow-y:auto;background:#222;box-shadow:1px 0 5px rgba(0,0,0,0.5);transform:translateX(-296px);transition:transform 0.4s}.mobile-menu-container .input-wrapper{display:flex;margin-bottom:3rem;align-items:center}.mobile-menu-container .input-wrapper .form-control{min-height:4rem;padding-top:0.9rem;padding-bottom:0.8rem;color:#777;border:1px solid;border-color:#333;border-right:0;background-color:transparent;font-size:1.2rem;border-radius:0.3rem 0 0 0.3rem}.mobile-menu-container .input-wrapper .btn-search{padding:0;min-width:4.8rem;background-color:transparent;color:#fff;font-size:2rem;align-self:stretch;border:1px solid #333;border-left:0;border-radius:0 0.3rem 0.3rem 0}.mobile-menu-container .input-wrapper .btn-search i{margin:0 0 0.4rem 0}.mobile-menu-container .mobile-menu{margin-top:0.4rem;margin-bottom:0.5rem;background:#222}.mobile-menu-container .tab-content{background-color:transparent}.mobile-menu-container .nav{border:none;flex-wrap:nowrap}.mobile-menu-container .nav .nav-item{margin:0;width:50%}.mobile-menu-container .nav-link{margin-bottom:-2px;padding:1rem;font-size:1.3rem;color:#fff;border-bottom:2px solid}.mobile-menu-container .nav-item .nav-link.active,.mobile-menu-container .nav-item.show .nav-link{color:#F4442C;border-color:#F4442C}.mobile-menu-container.scrollable::-webkit-scrollbar-thumb,.mobile-menu-container .sidebar-content::-webkit-scrollbar-thumb{margin-right:2px;background:rgba(255,255,255,0.1);border-radius:7px;cursor:pointer}.mobile-menu-container .tab-pane{font-size:1.2rem;font-weight:400;color:#fff}.mobile-menu{line-height:1.5;color:#eeeeee;text-transform:capitalize;font-size:1.2rem;font-weight:400;line-height:1.5}.mobile-menu ul{display:none;width:100%}.mobile-menu>li a{display:flex;align-items:center}.mobile-menu>li a svg{width:15px;height:15px;margin-right:10px;stroke:#fff;fill:#fff;vertical-align:middle;transition:color 0.3s}.mobile-menu>li.active svg,.mobile-menu>li:hover svg{stroke:#666;fill:#666}.mobile-menu>li:last-child{padding-bottom:0.5rem}.mobile-menu>li:not(:last-child){border-bottom:1px solid #2E3237}.mobile-menu li a{display:block;position:relative;padding:1.3rem 0.6rem 1.3rem 1rem;color:inherit;transition:color 0.3s}.mobile-menu li i{display:inline-block;margin-top:-0.3rem;margin-right:1rem;font-size:1.8rem;line-height:0;vertical-align:middle}.mobile-menu li li a{padding-left:2.4rem}.mobile-menu li li li a{padding-left:3.6rem}.mobile-menu li.expanded>a,.mobile-menu li.show>a,.mobile-menu li:hover>a{color:#F4442C}.mobile-menu-title{margin-bottom:0.5rem;text-transform:uppercase;font-size:1.4rem;font-weight:600;color:#fff}.mobile-menu-overlay{position:fixed;left:0;top:0;bottom:0;right:0;background:#000;opacity:0;transition:opacity 0.4s}.mobile-menu-close{position:fixed;left:calc(100vw - 35px);top:25px;transition:opacity 0.3s;opacity:0;z-index:1}.mobile-menu-close i{font-size:2.8rem;color:#e1e1e1}.mmenu-active{overflow:hidden}.mmenu-active .mmenu-anim,.mmenu-active .mmenu-anim>li{opacity:1;transform:translateY(0)}.mmenu-active .page-wrapper{margin-left:296px;margin-right:-296px}.mmenu-active .mobile-menu-wrapper{visibility:visible}.mmenu-active .mobile-menu-container{transform:translateX(0)}.mmenu-active .mobile-menu-overlay{opacity:0.5}.mmenu-active .mobile-menu-close{opacity:1}.toggle-btn{display:block;position:absolute;padding:6px;right:0;top:50%;transform:translateY(-50%);opacity:0.6}.toggle-btn:before{content:"";display:block;font-size:0.8rem;font-weight:600;font-family:"wolmart";line-height:1;transition:transform 0.5s}.show>a .toggle-btn:before{transform:rotate(630deg)}.category-menu{padding:1rem 0 0.8rem;background:#fff}.category-menu i{display:inline-block;vertical-align:middle;line-height:0;margin-right:0.7rem;font-size:1.7rem;width:1.7rem}.category-menu>li>a{display:block;padding:1.5rem 1rem 1.4rem 1.1rem;text-transform:capitalize;font-size:1.4rem;font-weight:400;line-height:14px;letter-spacing:-0.007em;color:#666666}.category-menu>li>a:before{content:none}.category-menu>li:not(:last-child)>a{border-bottom:1px solid #e1e1e1}.category-menu>li:last-child>a i{margin:0 0 0 0.4rem;font-size:1.2rem;font-weight:600}.category-menu li .megamenu{padding:0 0 0 2rem}.category-menu li:last-child{flex:none}.category-menu li:hover>a:not(.menu-title){color:#F4442C}.category-menu li:hover>a:not(.menu-title) i{color:inherit}.category-menu>.has-submenu:hover>a:after{right:0.5rem}.category-menu .megamenu{min-width:68.5rem}.category-menu .megamenu>li:not(:last-child){padding:2.8rem 2rem 0 0rem}.category-menu .megamenu .menu-title{font-size:1.4rem;margin-bottom:1.3rem}.category-menu .megamenu .divider{border:1px solid #eeeeee;border-bottom:0px;margin:0.5rem 0 2rem}.category-menu .megamenu li a:not(.btn){padding-top:0.8rem}.category-menu .megamenu.type2{display:block}.category-menu .megamenu.type2 figure{text-align:center}.vertical-menu{display:block;min-width:24rem}.vertical-menu i.w-icon-electronics,.vertical-menu i.w-icon-furniture{font-size:1.5rem;text-align:center}.vertical-menu>li{margin-right:0;padding:0 1rem}.vertical-menu>li .megamenu,.vertical-menu>li>ul{transform:translate3d(-15px,0,0)}.vertical-menu>li>a{display:block}.vertical-menu>li>a:after{content:none}.vertical-menu>li.active .megamenu,.vertical-menu>li.active>ul,.vertical-menu>li:hover .megamenu,.vertical-menu>li:hover>ul{left:100%;top:0rem}.vertical-menu>li:first-child.active .megamenu,.vertical-menu>li:first-child.active>ul,.vertical-menu>li:first-child:hover .megamenu,.vertical-menu>li:first-child:hover>ul{top:-1rem}.vertical-menu>.has-submenu>a:after{content:"";position:absolute;right:1rem;line-height:0;font-weight:600;font-size:1.2rem;transition:right 0.3s}.horizontal-menu{width:100%;padding:1rem 3.2rem;background-color:#333;border-radius:0.5rem;color:#fff;overflow-x:auto}.horizontal-menu>li{flex:1;margin-right:3.05rem;text-align:center}.horizontal-menu>li:not(:last-child)>a{border-bottom:none}.horizontal-menu>li>a{padding:0.8rem 1rem;font-size:1.2rem;font-weight:400;letter-spacing:0}.horizontal-menu>li:hover i{transform:translateY(-0.5rem)}.horizontal-menu>li:last-child>a i{margin:0 0 0.9rem;font-size:3rem;font-weight:400}.horizontal-menu i{display:block;width:auto;height:3rem;margin:0 0 0.9rem;font-size:3rem;line-height:inherit;transition:transform 0.3s}.horizontal-menu::-webkit-scrollbar{width:7px;height:7px}.horizontal-menu::-webkit-scrollbar-thumb{background:rgba(255,255,255,0.2);border-radius:10px}@media (min-width:1200px){.category-menu .megamenu.type2{min-width:88rem}}@media (max-width:1199px){.main-nav .menu .megamenu{left:-18rem}.category-menu .megamenu.type2{min-width:70rem}}.footer{font-family:Poppins,sans-serif;font-size:1.3rem;background:#f8f8f8}.footer a{color:#666}.footer a.active,.footer a:active,.footer a:hover{color:#F4442C}.footer.footer-dark a.active,.footer.footer-dark a:active,.footer.footer-dark a:hover{color:#fff}.footer p{font-size:inherit}.footer .category-name{font-weight:600;font-size:1.4rem;color:#666;line-height:1;letter-spacing:0;padding-right:2rem;margin-bottom:1rem;flex-shrink:0}.footer .category-box{flex-wrap:wrap;display:inline-flex;align-items:center}.footer .category-box:not(:last-child){margin-bottom:1.4rem}.footer .category-box a{font-weight:normal;font-size:1.3rem;letter-spacing:0;color:#666;line-height:1;margin-bottom:1rem;position:relative}.footer .category-box a:active,.footer .category-box a:focus,.footer .category-box a:hover{color:#F4442C}.footer .category-box a:last-child:before{width:100%}.footer .category-box a:after{content:"";display:inline-block;width:1px;height:13px;border-left:1px solid #ccc;margin:0px 0.9rem 0 1rem;vertical-align:bottom}.footer .category-box a:last-child:after{content:none}.footer .social-icons-colored .social-icon{color:#fff}.logo-footer,.logo-footer img{display:block}.footer-newsletter{padding:2.8rem 0}.footer-newsletter .icon-box-side{justify-content:left}.footer-newsletter .icon-box-title{margin-bottom:0.2rem;font-size:1.6rem}.footer-newsletter .icon-box-icon{margin-right:2rem;margin-bottom:0.4rem}.footer-newsletter .icon-box-icon i{font-size:4.7rem}.footer-newsletter .icon-box-content p{line-height:1.6}.footer-newsletter .input-wrapper-inline{max-width:100%}.footer-newsletter .btn{padding:0.93em 1.85em}.footer-newsletter .btn i{margin:-0.2rem 0 0 0.9rem;font-size:1.6rem}.footer-top{padding:6.8rem 0 0.8rem;border-bottom:1px solid #eee;padding-top:6rem}.footer-top .widget{margin-bottom:4rem}.footer-top .widget-title{padding:0 0 0.6rem 0;margin-bottom:2rem;font-family:inherit;font-size:1.4rem;font-weight:600;letter-spacing:0;line-height:1;text-transform:uppercase;color:#333;border:none;cursor:text}.footer-top .widget-body{padding:0;color:#666}.footer-top .widget-body li{line-height:1.2;margin-bottom:1.5rem}.footer-middle{padding:2.7rem 0 1.7rem;border-bottom:1px solid #eee;color:#666}.footer-bottom{padding:3rem 0;color:#666}.footer-bottom,.footer-bottom .container,.footer-bottom .container-fluid{display:flex;align-items:center}.footer-bottom .footer-left,.footer-bottom .footer-right{display:flex;align-items:center}.footer-bottom .footer-right{justify-content:flex-end;flex:1}.footer .widget-about{margin-top:0.2rem}.footer .widget-about .logo-footer{margin-bottom:2rem}.footer .widget-about .widget-about-title{line-height:2.1;margin-bottom:1rem;color:#333;font-weight:500}.footer .widget-about .widget-about-call{display:block;color:#333;font-size:1.8rem;font-weight:600;line-height:1;margin-bottom:0.8rem}.footer .widget-about .widget-about-call:hover{color:#F4442C}.footer .widget-about .widget-about-desc{line-height:2.15;margin-bottom:2.1rem;max-width:28rem}.footer .copyright{font-size:1.3rem;line-height:1.92;margin-bottom:0;text-align:center}.payment img{display:block}.payment-label{margin-right:2rem}.sticky-footer{display:flex;align-items:center;padding:0 4rem;background:#fff}.sticky-footer>*{flex:1}.sticky-footer .cart-dropdown{position:relative}.sticky-footer .cart-dropdown .dropdown-box{top:auto;bottom:100%;right:0;min-width:34rem;padding:2rem 3rem 3rem;margin-bottom:2.1rem;transform:translateY(20px);transition:transform 0.3s,opacity 0.3s,visibility 0.3s}.sticky-footer .cart-dropdown:hover .dropdown-box{transform:translateY(0);opacity:1;visibility:visible}.sticky-footer .products{border:none}.sticky-footer .product-name a{padding:0}.sticky-footer .cart-total{padding-top:1rem}.sticky-link{display:flex;flex-direction:column;align-items:center;color:#666;margin:1.4rem 0 1.3rem}.cart-dropdown .sticky-link i,.sticky-link i{font-size:2.3rem;color:#666}.sticky-link p{margin-top:0.9rem;margin-bottom:0;font-size:1rem;line-height:1;letter-spacing:0.025em;text-transform:uppercase}.sticky-link.search-toggle p{margin-top:1rem}.sticky-link:hover{color:#F4442C}.sticky-link:hover i{color:inherit}.footer-dark{background-color:#222}.footer-dark .category-box a:after,.footer-dark .footer-middle,.footer-dark .footer-top{border-color:#454545}.footer-dark .category-name,.footer-dark .widget-about .widget-about-title,.footer-dark a{color:#999}.footer-dark .widget-about .widget-about-call,.footer-dark .widget-title{color:#fff}@media (min-width:992px){.footer-top .col-lg-3{flex:0 0 22.22%;max-width:22.22%}}@media (min-width:768px){.sticky-footer{display:none}}@media (max-width:991px){.footer-top{padding-bottom:2.7rem}.footer-middle .category-box a:first-child{margin-left:0}.footer-newsletter .icon-box-side{justify-content:center}}@media (max-width:767px){.footer-newsletter .icon-box-icon{margin-right:0}.footer-bottom,.footer-bottom>.container{display:block}.footer-bottom .footer-left,.footer-bottom .footer-right{justify-content:center}.footer-bottom .footer-left{margin-bottom:0.2rem}.footer-bottom .footer-right{flex-direction:column}.footer-bottom .payment-label{margin:0 0 1rem 0}}@media (max-width:479px){.sticky-footer{padding:0}.sticky-footer .hs-toggle .input-wrapper{right:1rem}.sticky-footer .cart-dropdown .dropdown-box{min-width:30rem;right:-5.4rem}.footer-newsletter .icon-box-side{flex-direction:column}.footer-newsletter .icon-box-icon{margin:0 0 2rem}.footer-newsletter .icon-box-content{text-align:center}.footer-newsletter .form-control{text-align:center}.footer-newsletter .input-wrapper-inline{display:block;text-align:center}.footer-newsletter .btn{margin-top:2rem}}
    .header-top i.w-icon-exclamation-circle{font-size:1.6rem}
    .header-top .header-right .divider{background-color:rgba(153,153,153,0.2)}
    .header-top .dropdown>a:after{margin-top:0.1rem}.header-middle .has-submenu a:after{margin-top:0}.header-middle .divider{margin-left:1.1rem;background:rgba(153,153,153,0.2);height:4.1rem;width:1px}.header-search.hs-expanded .select-box,.header-search.hs-expanded select{width:15.1rem}.header-search.hs-expanded .select-box:before,.header-search.hs-expanded select:before{margin-top:0.1rem;right:1rem}.header-bottom .header-right a{padding-bottom:1.4rem}.header-bottom .header-right a i.w-icon-map-marker{font-size:2.1rem;margin:-0.4rem 0.7rem 0 0}.header-bottom .dropdown{margin-top:-0.1rem}.vertical-menu>.has-submenu>a:after{font-size:1.4rem}.category-dropdown.show-dropdown .dropdown-box .category-menu{background:#F5F5F5;padding-bottom:1.1rem;border-radius:0}.category-menu>li:last-child>a i{font-size:1.4rem;margin-bottom:0.1rem;font-weight:400}.category-dropdown .dropdown-box{color:#666}.category-dropdown .dropdown-box i{margin:-0.4rem 1.1rem 0 0;font-size:1.8rem}.category-dropdown .dropdown-box .view-all-cats{font-size:1.5rem}.intro-wrapper{margin:0 0 0.9rem 30rem}.intro-wrapper .category img{height:239px}.intro-wrapper .swiper-pagination{bottom:2rem}.intro-wrapper .swiper-pagination-bullet{border-color:rgba(255,255,255,0.4);background-color:rgba(255,255,255,0.4)}.intro-wrapper .swiper-pagination-bullet:hover{border-color:#183544;background-color:#183544}.intro-wrapper .swiper-pagination .swiper-pagination-bullet-active{border-color:#183544;background-color:#183544}.intro-wrapper .btn i{margin-left:0.3rem;font-size:1.8rem}.intro-slide{min-height:504px}.intro-slide1 .banner-content{left:5.6%;margin-top:-0.2rem}.intro-slide1 .banner-title{font-size:1.8em;margin-bottom:0.9rem}.intro-slide1 .banner-subtitle{font-size:4em;line-height:1.05em;margin-bottom:2.8rem}.intro-slide1 .btn{padding:1.22em 2.3em}.intro-slide2 .banner-content{left:6.9%;margin-top:-0.2rem}.intro-slide2 .banner-subtitle{font-size:2em}.intro-slide2 .banner-title{font-size:4.2em;margin-left:-0.1rem}.intro-slide2 .banner-price-info{margin:0 0 1.9rem 0.1rem;font-size:1.8em;letter-spacing:-0.45px}.intro-slide2 .banner-price-info span{font-size:1.33em}.intro-slide2 .btn{font-size:1.3rem;padding:1.7rem 3.3rem;margin-left:0.2rem}.intro-slide3 .banner-content{left:5.8%;margin-top:-0.1rem}.intro-slide3 .banner-subtitle{font-size:1.8em;margin-bottom:0.8rem}.intro-slide3 .banner-title{font-size:3.6em;line-height:1.13em;margin-bottom:0.7rem}.intro-slide3 .banner-price-info{font-size:1.6em;margin-bottom:0.3rem}.intro-slide3 .banner-price{font-size:2.7em;margin-bottom:2.4rem}.intro-slide3 .btn{font-size:1.4rem;padding:1.22em 2.3em}.intro-banner img{height:242px}.intro-banner .banner-content{left:3rem;top:1.7rem}.intro-banner .banner-subtitle{font-size:1.4rem}.intro-banner .banner-title{font-size:2.4em;margin-bottom:1.8rem}.intro-banner.overlay-dark:hover figure:after{opacity:0.3}.icon-box-wrapper{border:1px solid #eee}.icon-box-wrapper .icon-box-side{padding:2.5rem 0 2.4rem}.icon-box-wrapper .icon-box-side:after{content:"";position:absolute;width:1px;height:3.2rem;top:50%;transform:translateY(-50%);left:0;background-color:#eee}.icon-box-wrapper .icon-box-side .icon-box-title{margin-bottom:0.6rem}.icon-box-wrapper .icon-box-side .icon-payment{margin-top:0.2rem}.icon-box-wrapper .icon-box-side .w-icon-bag{font-size:3.6rem}.icon-box-wrapper .icon-box-side .icon-chat{margin-right:2.3rem}.icon-box-wrapper .icon-box-side .icon-money{margin-right:1.8rem}.product-deals-wrapper{margin-bottom:2.9rem}.product-deals-wrapper .ratings-container{margin-bottom:0.6rem}.product-deals-wrapper .ratings-container .rating-reviews{margin-bottom:0}.title-deals .title{margin:0.8rem 2rem 0.4rem 0;font-size:2rem}.title-deals a i{font-size:1.9rem;margin-left:0.3rem}.product-countdown-container{padding:0.4rem 0.8rem}.banner-grid .height-x1{height:31rem}.banner-grid .height-x2{height:62rem}.banner-grid .grid-item1 .banner-content{left:6.8%;padding:0.2rem 0 0 0;background:transparent}.banner-grid .grid-item1 .banner-subtitle{color:rgba(238,238,238,0.6);font-size:1.8em;font-weight:500;margin-bottom:0.6rem}.banner-grid .grid-item1 .banner-title{font-size:3.4em;margin-bottom:0.4rem}.banner-grid .grid-item1 .banner-price-info{font-size:2.6em;margin-bottom:3.1rem}.banner-grid .grid-item1 i{margin-left:0.3rem;font-size:1.3em;vertical-align:-0.15em}.banner-grid .grid-item2 .banner-content{width:100%;padding:0 2rem;background:transparent}.banner-grid .grid-item2 .banner-subtitle{font-size:1.8em;margin-bottom:0.9rem}.banner-grid .grid-item2 .banner-title{font-size:4.5em}.banner-grid .grid-item2 p{font-size:1.6em;color:#ccc;margin-bottom:2.7rem}.banner-grid .grid-item2 .btn{padding:1.3rem 2.7rem}.banner-grid .grid-item3 .banner-content{left:8.7%;bottom:5.2%;background:transparent}.banner-grid .grid-item3 .banner-subtitle{font-size:1.8em;margin-bottom:0.3rem}.banner-grid .grid-item3 .banner-title{font-size:3.4em}.banner-grid .grid-item3 .banner-price-info{font-size:2.6em;margin-bottom:3.1rem}.banner-grid .grid-item3 i{margin-left:0.3rem;font-size:1.8rem}.banner-grid .grid-item4 .banner-content{left:8.8%;top:11.7%;background:transparent}.banner-grid .grid-item4 .banner-subtitle{font-size:1.6em;margin-bottom:0.1rem}.banner-grid .grid-item4 .banner-title{font-size:2.6em;margin-bottom:1.9rem}.banner-grid .grid-item4 i{margin-left:0.3rem;font-size:1.8rem}.month-category{margin-top:1.2rem;background-color:#f8f8f8;padding-bottom:6rem}.month-category .icon-category-wrapper{position:relative;padding:2.5rem 3rem 0 3rem}.month-category .icon-category-wrapper .swiper-container{border-bottom:1px solid #eee}.month-category .icon-category-wrapper:before{content:"";position:absolute;bottom:2rem;width:2px;height:10rem;background-color:white;left:3rem;z-index:2}.month-category .icon-category-wrapper:after{content:"";position:absolute;bottom:2rem;width:2px;height:10rem;background-color:white;right:3rem;z-index:1}.month-category i{display:flex;justify-content:center;margin:0.5rem auto 1.4rem auto;font-size:5rem}.month-category i.w-icon-sofa{font-size:6rem;margin:0 auto 0.9rem}.month-category i.w-icon-rice-cooker{font-size:5.6rem;margin:0.2rem auto 1.1rem}.month-category .category-icon{padding:0;padding-bottom:2.7rem}.month-category .category-icon.active:after,.month-category .category-icon:hover:after{transform:scaleX(1);transform-origin:left center}.month-category .category-icon:after{position:absolute;content:"";bottom:0;width:100%;height:5px;background:#F4442C;transform:scaleX(0);transform-origin:right center;transition:transform 0.3s}.month-category .category-icon:not(:last-child):before{position:absolute;content:"";right:0;top:5%;width:1px;height:7.5rem;background:#eee}.month-category .product-wrapper{padding:0 3rem 1.5rem 3rem}.vendor-wrapper .vendor-details{padding-bottom:2rem}.vendor-wrapper .product-media{border-radius:0}.product-section{margin-bottom:1.9rem}.product-section .title{padding-top:0.7rem}.product-section .product-details{background:#F4F4F4;padding-top:0;padding-bottom:2.3rem;margin-top:-0.2rem}.product-section .product-details .rating-reviews,.product-section .product-details .ratings-full{font-size:1.3rem}.product-section .product-details .product-price{padding-top:0.2rem;font-size:1.7rem}.product-section .swiper-button-next,.product-section .swiper-button-prev{font-size:3.4rem;top:41.4%;color:#333;border:none}.product-section .swiper-button-next:not(.swiper-button-disabled):active,.product-section .swiper-button-next:not(.swiper-button-disabled):focus,.product-section .swiper-button-prev:not(.swiper-button-disabled):active,.product-section .swiper-button-prev:not(.swiper-button-disabled):focus{color:#333;background-color:transparent}.product-section .swiper-button-next:not(.swiper-button-disabled):hover,.product-section .swiper-button-prev:not(.swiper-button-disabled):hover{color:#F4442C;background-color:transparent}.product-section .swiper-button-next{right:2.8%}.product-section .swiper-button-prev{left:2.4%}.special-offer{padding:4.2rem 0 6rem 0;background-color:#f8f8f8}.special-offer .bg-white{padding:1rem 3rem}.special-offer .banner-wrapper img{min-height:20rem}.special-offer .banner-content{left:9%;margin-top:-2px}.special-offer .banner-content .banner-title{margin-bottom:0.4rem;font-size:2.6em;line-height:1.17em}.special-offer .banner-content .banner-price-info{font-size:2.6em;margin-bottom:0.2rem}.special-offer .banner-content p{font-size:1.4em;margin-bottom:1.8rem;color:rgba(238,238,238,0.7)}.brands-wrapper{border:1px solid #e5e5e5}.title-post .title{padding:0.6rem 0}.title-post a i{font-size:1.7rem;margin:0 0 0.3rem 0.3rem}.post-meta{font-weight:400;margin-bottom:0.2rem}.post-meta a{font-size:1.4rem}.post-details .post-title{overflow:hidden;margin-bottom:1.3rem;font-size:1.5rem;letter-spacing:-0.025em;white-space:nowrap;text-overflow:ellipsis}.post-details .btn{font-weight:400}.post-details .btn i{font-size:1.6rem}.recent-view .title{padding-top:1.1rem;letter-spacing:0.5px}.recent-view a{margin-bottom:-0.4rem}.footer-newsletter{padding-bottom:2.7rem;background-color:#183544}.footer-newsletter .btn i{font-size:1.8rem;margin-left:0.4rem}.shop-default-banner{min-height:30rem;padding:0}.shop-default-banner .banner-content{left:6.2%;margin-top:-0.2rem}.shop-default-banner .banner-subtitle{font-size:2.4em;margin-bottom:0.7rem}.shop-default-banner .banner-title{font-size:4.2em;line-height:1em;margin-bottom:2.9rem}.shop-default-banner .btn{font-size:1.4em;margin-left:0.1rem;padding:1.22em 2.3em 1.22em 2.3em}.shop-default-banner .btn i{font-size:1.9rem;margin-left:0.7rem}@media (max-width:1199px){.intro-wrapper{margin:0 0 0.9rem 26rem}.nav-links li:not(:last-child){margin-right:1.2rem}}@media (min-width:992px){.intro-wrapper .intro-slide-wrapper{max-width:68.1%;flex:0 0 68.1%}.intro-wrapper .intro-banner-wrapper{max-width:31.9%;flex:0 0 31.9%}}@media (max-width:991px){.intro-wrapper{margin-left:0}}@media (min-width:768px){.icon-box-wrapper .icon-box-icon{margin-right:2rem}}@media (max-width:767px){.banner-grid .height-x1,.banner-grid .height-x2{height:25rem}.banner-grid .grid-item3 .banner-content{bottom:10%}.special-offer .bg-white{padding:1rem}.month-category .icon-category-wrapper,.month-category .product-wrapper{padding-left:1rem;padding-right:1rem}.month-category .icon-category-wrapper:before{left:1rem}.month-category .icon-category-wrapper:after{right:1rem}.icon-box-wrapper .icon-box-side .icon-box-icon{margin-right:0}}@media (max-width:575px){.banner{font-size:0.8rem}.title-link-wrapper a{margin-top:0.7rem}}
</style>


<body class="home">
    <div class="page-wrapper">
        <h1 class="d-none">KIMRAH</h1>
        <!-- Start of Header -->
        <header class="header">
            <div class="header-top">
                <div class="container">
                    <div class="header-left">
                        <p class="welcome-msg">Bienvenue sur Nuru – achetez, vendez, et profitez des meilleures offres.</p>
                    </div>
                    <div class="header-right">
                        <div class="dropdown">
                            <a href="#currency">USD</a>
                            <div class="dropdown-box">
                                <a href="#USD">USD</a>
                                <a href="#EUR">EUR</a>
                            </div>
                        </div>
                        <!-- End of DropDown Menu -->

                        <div class="dropdown">
                            <a href="#language"><img src="assets/images/flags/eng.png" alt="ENG Flag" width="14"
                                height="8" class="dropdown-image" /> ENG
                            </a>
                            <div class="dropdown-box">
                                <a href="#ENG">
                                    <img src="assets/images/flags/eng.png" alt="ENG Flag" width="14" height="8" class="dropdown-image" />
                                    ENG
                                </a>
                                <a href="#FRA">
                                    <img src="assets/images/flags/fra.png" alt="FRA Flag" width="14" height="8" class="dropdown-image" />
                                    FRA
                                </a>
                            </div>
                        </div>
                        <!-- End of Dropdown Menu -->
                        <span class="divider d-lg-show"></span>
                        <a href="blog.html" class="d-lg-show">Blog</a>
                        <a href="Devenir_vendeur.php" class="d-lg-show">Devenez vendeur</a>
                        <a href="about-us.php" class="d-lg-show">À propos de nous</a>
                        <a href="documentation.php" class="d-lg-show">
                            <i class="w-icon-exclamation-circle"></i>
                            Besoin d'aide
                        </a>
                        <?php if (isset($_SESSION['customer'])): ?>
                         <a href="Deconnexion.php" class="d-lg-show">
                            <i class="w-icon-logout d-flex align-items-center justify-content-center br-50" style="color: #ffffff;"></i>
                            Deconnexion
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <!-- End of Header Top -->

            <div class="header-middle">
                <div class="container">
                    <div class="header-left mr-md-4">
                        <a href="#" class="mobile-menu-toggle  w-icon-hamburger">
                        </a>
                        <a href="demo14.html" class="logo ml-lg-0">
                            <img src="assets/images/demos/demo14/headers_logo.png" alt="logo" width="150" height="60" style="max-width: 150px; height: auto; object-fit: contain;" />
                        </a>
                        <nav class="main-nav">
                            <ul class="menu">
                                <li class="active">
                                    <a href="index.php">ACCUEIL</a>
                                </li>




                                 <li >
                                    <a href="Magasins.php">MAGASINS</a>
                                </li>
                                 <li >
                                    <a href="Fournisseurs.php">FOURNISSEURS</a>
                                </li>
                               
                                
                                <li>
                                    <a href="faq.php">FAQs</a>
                                    
                                </li>
                                <li >
                                    <a href="contact-us.php">SUPPORT</a>
                                </li>
                                <!-- <li>
                                    <a href="Profil.php">PROFIL</a>
                                    
                                </li>-->


                               
                            </ul>
                        </nav>
                    </div>
                    <div class="header-right ml-4">
                        <div class="account align-items-center d-sm-show">
                           <?php
                           $is_logged_in = isset($_SESSION['customer']);
if (isset($_SESSION['customer'])) {
    $user = $_SESSION['customer'];
    $nom_complet = htmlspecialchars($user['cust_name'] ?? 'Utilisateur');
    $type_user = $user['type_user'] ?? 'client'; // Assure-toi que ce champ existe dans ta session

    // Détermine le lien du profil selon le type d'utilisateur
    if ($type_user === 'fournisseur') {
        $lien_profil = BASE_URL . 'profil_fournisseur.php';
    } else {
        $lien_profil = BASE_URL . 'profil.php';
    }
    ?>
    
    <a class="login inline-type d-flex ls-normal" href="<?php echo $lien_profil; ?>">
        <i class="w-icon-account d-flex align-items-center justify-content-center br-50" style="color: #ffffff;"></i>
        <span class="d-flex flex-column justify-content-center ml-3 d-xl-show">
            <?php echo $nom_complet; ?>
            <b class="d-block font-weight-bold ls-25">Profil</b>
        </span>
    </a>

<?php
} else {
    ?>
    <a class="login inline-type d-flex ls-normal" href="login.php">
        <i class="w-icon-account d-flex align-items-center justify-content-center br-50" style="color: #ffffff;"></i>
        <span class="d-flex flex-column justify-content-center ml-3 d-xl-show">
            Connexion
            <b class="d-block font-weight-bold ls-25">Compte</b>
        </span>
    </a>
<?php
}
?>

                        </div>
                        <span class="divider mr-6 d-xl-show"></span>
                      
                        <a href="<?php echo $is_logged_in ? BASE_URL.'wishlist.php' : '#'; ?>" 
       class="icon favoris wishlist label-down link d-xs-show" data-error="Vous devez être connecté pour accéder à Favoris.">
        <i class="w-icon-heart"></i>
        <span>Favoris</span>
    </a>
                       

                         <a href="<?php echo $is_logged_in ? BASE_URL.'compare.php' : '#'; ?>" 
       class="icon comparer compare label-down link d-xs-show" data-error="Vous devez être connecté pour accéder à Comparer.">
        <i class="w-icon-compare"></i>
        <span>Comparer</span>
    </a>
                        <?php if ($is_logged_in): ?>
                        <?php
                        // Compter les notifications non lues
                        $notification_count = 0;
                        if(isset($_SESSION['customer']['cust_id'])){
                            try{
                                $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM notifications WHERE user_id = ? AND is_read = 0");
                                $stmt->execute([(int)$_SESSION['customer']['cust_id']]);
                                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                                $notification_count = (int)($result['total'] ?? 0);
                            }catch(Exception $e){
                                $notification_count = 0;
                            }
                        }
                        $notification_display = $notification_count > 9 ? '9+' : $notification_count;
                        ?>
                       <a class="icon-notification label-down link position-relative" href="<?php echo BASE_URL.'notifications.php'; ?>" style="display: flex !important;">
                            <i class="fa fa-bell" style="font-size: 2.4rem;"></i>
                            <?php if($notification_count > 0): ?>
                            <span class="notification-badge" style="position: absolute; top: -5px; right: -8px; background: #F4442C; color: #fff; border-radius: 50%; width: 1.9rem; height: 1.9rem; font-size: 1.1rem; font-weight: 600; display: flex; align-items: center; justify-content: center; text-align: center; line-height: 1;"><?php echo $notification_display; ?></span>
                            <?php endif; ?>
                            <span class="compare-label d-none d-lg-block">Notifications</span>
                        </a>
                         <?php endif; ?>
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>                 
<script>
$(document).ready(function() {
    $('.icon.favoris, .icon.comparer').click(function(e){
        var isLoggedIn = <?php echo $is_logged_in ? 'true' : 'false'; ?>;
        if(!isLoggedIn) {
            e.preventDefault();
            var message = $(this).data('error');

            // Envoie le message au serveur pour le stocker dans $error_message
            $.post('flash_message.php', { error_message: message }, function(){
                location.reload(); // Recharge la page pour afficher le message
            });
        }
    });
});
</script>
<?php
if(isset($_SESSION['error_message'])){
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}
?>


<div class="user-icons d-flex align-items-center">

    <!-- Favoris -->
    

    <!-- Comparer -->
   

</div>


                        <div class="dropdown cart-dropdown cart-offcanvas mr-0 mr-lg-2">
                            <div class="cart-overlay"></div>





 <!-- <a href="#" class="cart-toggle label-down link" id="cart-link">
    <i class="w-icon-cart">
        <span class="cart-count"><?php //echo !empty($_SESSION['cart_p_id']) ? array_sum($_SESSION['cart_p_qty']) : 0; ?></span>
    </i>
    <span class="cart-label">Panier</span>
</a> -->                     
      <a href="#" class="search-toggle label-down link" id="search-toggle-btn">    
<i class="w-icon-search"></i>
<span class="d-lg-show">Rechercher</span>
</a>













<!-- Barre de recherche professionnelle -->
<div id="professional-search-overlay" class="search-overlay">
    <div class="search-container size-full">
        <button class="search-close" id="search-close-btn">
            <i class="w-icon-times"></i>
        </button>
        <div class="search-grid">
            <div class="search-main">
                <div class="search-wrapper">
                    <h3 class="search-title">Trouvez les bons produits, instantanément</h3>
                    <p class="search-subtitle">Recherche multi-modale : Texte • Image • Voix</p>
                    <form action="search-results.php" method="GET" class="search-form">
                        <div class="search-input-wrapper">
                            <i class="w-icon-search search-icon"></i>
                            <input 
                                type="text" 
                                name="q" 
                                id="search-input" 
                                class="search-input" 
                                placeholder="Rechercher des produits, marques, catégories..." 
                                autocomplete="off"
                                required
                            />
                            <div class="input-icons">
                                <button type="button" class="icon-btn mic-btn" title="Recherche vocale"><i class="w-icon-microphone"></i></button>
                                <button type="button" class="icon-btn camera-btn" id="imageBtn" title="Recherche par image"><i class="w-icon-camera"></i></button>
                            </div>
                            <button type="button" class="clear-search" id="clear-search-btn" style="display: none;">
                                <i class="w-icon-times-circle"></i>
                            </button>
                            <input type="file" id="imageInput" accept="image/*" style="display:none" />
                        </div>
                        <button type="submit" class="search-submit-btn">
                            <i class="w-icon-search"></i>
                            <span>Rechercher</span>
                        </button>
                    </form>
                    <div class="search-suggestions" id="search-suggestions">
                        <!-- Les suggestions de recherche s'afficheront ici via AJAX -->
                    </div>
                </div>
            </div>
            <aside class="search-side">
                <div class="filters-container">
                    <h4 class="filters-title">Filtres</h4>
                    <div class="filters-grid">
                        <div class="filter-group filter-price">
                            <label class="filter-label">Prix</label>
                            <div class="price-inputs">
                                <input type="number" name="price_min" placeholder="Min" class="filter-input price-min" />
                                <span class="price-sep">—</span>
                                <input type="number" name="price_max" placeholder="Max" class="filter-input price-max" />
                            </div>
                            <input type="range" min="0" max="1000" value="0" class="price-range" />
                        </div>

                        <div class="filter-group filter-category">
                            <label class="filter-label">Catégorie</label>
                            <div class="filter-checkbox-list">
                                <label><input type="checkbox" name="cat[]" value="electronics" /> Électronique</label>
                                <label><input type="checkbox" name="cat[]" value="fashion" /> Mode</label>
                                <label><input type="checkbox" name="cat[]" value="home" /> Maison</label>
                                <label><input type="checkbox" name="cat[]" value="beauty" /> Beauté</label>
                            </div>
                        </div>

                        <div class="filter-group filter-shop">
                            <label class="filter-label">Boutique</label>
                            <select name="shop" class="filter-input filter-select">
                                <option value="">Toutes les boutiques</option>
                                <option value="vendor1">Boutique A</option>
                                <option value="vendor2">Boutique B</option>
                                <option value="vendor3">Boutique C</option>
                            </select>
                        </div>

                        <div class="filter-group filter-sort">
                            <label class="filter-label">Trier par</label>
                            <select name="sort" class="filter-input filter-select">
                                <option value="relevance">Pertinence</option>
                                <option value="price_asc">Prix : bas → haut</option>
                                <option value="price_desc">Prix : haut → bas</option>
                                <option value="newest">Nouveautés</option>
                            </select>
                        </div>
                    </div>
                    <div class="filter-actions">
                        <button type="button" class="btn btn-apply">Appliquer</button>
                        <button type="button" class="btn btn-clear">Réinitialiser</button>
                    </div>
                </div>

                <div class="popular-searches">
                    <h4>Recherches populaires</h4>
                    <div class="popular-tags">
                        <a href="search-results.php?q=smartphone" class="tag">Smartphone</a>
                        <a href="search-results.php?q=laptop" class="tag">Laptop</a>
                        <a href="search-results.php?q=montre" class="tag">Montre</a>
                        <a href="search-results.php?q=écouteurs" class="tag">Écouteurs</a>
                        <a href="search-results.php?q=vêtements" class="tag">Vêtements</a>
                        <a href="search-results.php?q=chaussures" class="tag">Chaussures</a>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</div>

<style>
/* Overlay de recherche professionnelle */
.search-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.75);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    z-index: 10000;
    display: none;
    opacity: 0;
    transition: opacity 0.4s cubic-bezier(0.19, 1, 0.22, 1);
}

.search-overlay.active {
    display: flex;
    align-items: flex-start;
    justify-content: center;
    padding-top: 8vh;
    opacity: 1;
}

.search-container {
    background: linear-gradient(180deg, #ffffff 0%, #fafafa 100%);
    border-radius: 18px;
    box-shadow: 0 30px 100px rgba(0, 0, 0, 0.35),
                0 12px 48px rgba(0, 0, 0, 0.22);
    max-width: 1400px;
    width: 92%;
    max-height: 94vh;
    overflow: auto;
    position: relative;
    transform: translateY(-18px);
    transition: transform 0.36s cubic-bezier(0.19, 1, 0.22, 1);
}

.search-overlay.active .search-container {
    transform: translateY(0);
}

.search-close {
    position: absolute;
    top: 20px;
    right: 20px;
    background: rgba(0, 0, 0, 0.05);
    border: none;
    width: 42px;
    height: 42px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    z-index: 10;
}

.search-close:hover {
    background: #f77034;
    transform: rotate(90deg) scale(1.1);
}

.search-close i {
    font-size: 20px;
    color: #333;
    transition: color 0.3s ease;
}

.search-close:hover i {
    color: #ffffff;
}

.search-wrapper {
    padding: 56px 48px 40px;
}

/* Ensure relative positioning so absolute suggestions and icons anchor correctly */
.search-wrapper { position: relative; }

.search-title {
    font-size: 36px;
    font-weight: 700;
    color: #111827;
    margin-bottom: 18px;
    text-align: center;
    letter-spacing: -0.5px;
    line-height: 1.05;
}

/* Icons inside input */
.input-icons{
    position:absolute;
    right:18px; /* keep icons visually inside the input */
    top:50%;
    transform:translateY(-50%);
    display:flex;
    gap:8px;
    z-index:3;
    pointer-events:auto;
}
.icon-btn{
    width:40px;
    height:40px;
    border-radius:50%;
    border:none;
    background:#f25f2f;
    color:#ffffff;
    display:flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    box-shadow:0 4px 12px rgba(0,0,0,0.07);
    transition:all 0.18s ease;
}
.icon-btn i{font-size:16px}
.icon-btn:hover{background:#ffffff;color:#f25f2f;transform:translateY(-2px)}

.camera-btn.active{background:#f25f2f;color:#ffffff}

.search-form {
    margin-bottom: 35px;
}

.search-input-wrapper {
    position: relative;
    margin-bottom: 20px;
}

.search-icon {
    position: absolute;
    left: 22px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 22px;
    color: #666;
    pointer-events: none;
    z-index: 1;
}

    .search-input {
    width: 100%;
    height: 60px;
    /* increase right padding so input appears longer while keeping icons inside */
    padding: 0 140px 0 60px;
    border: 2px solid #e5e5e5;
    border-radius: 50px;
    font-size: 16px;
    color: #333;
    background: #ffffff;
    transition: all 0.3s cubic-bezier(0.19, 1, 0.22, 1);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.search-input:focus {
    outline: none;
    border-color: #f77034;
    box-shadow: 0 0 0 4px rgba(247, 112, 52, 0.1),
                0 8px 24px rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
}

.clear-search {
    position: absolute;
    right: 22px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    cursor: pointer;
    padding: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.clear-search i {
    font-size: 20px;
    color: #999;
    transition: color 0.3s ease;
}

.clear-search:hover i {
    color: #f77034;
}

.search-submit-btn {
    width: 100%;
    height: 56px;
    background: linear-gradient(135deg, #f77034 0%, #ff8c5a 100%);
    color: #ffffff;
    border: none;
    border-radius: 50px;
    font-size: 18px;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    transition: all 0.4s cubic-bezier(0.19, 1, 0.22, 1);
    box-shadow: 0 8px 24px rgba(247, 112, 52, 0.35);
}

.search-submit-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 32px rgba(247, 112, 52, 0.45);
    background: linear-gradient(135deg, #ff8c5a 0%, #f77034 100%);
}

.search-submit-btn:active {
    transform: translateY(0);
}

.search-submit-btn i {
    font-size: 20px;
}

.search-suggestions {
    margin: 25px 0;
    padding: 0;
    background: #ffffff;
    border-radius: 16px;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
    max-height: 300px;
    overflow-y: auto;
    display: none;
}

.search-suggestions.active {
    display: block;
}

/* Position suggestions absolutely under the search area and above other content */
.search-wrapper .search-suggestions {
    position: absolute;
    left: 50%;
    transform: translateX(-50%);
    top: calc(100% + 12px);
    width: calc(100% - 6vw);
    max-width: 1400px;
    z-index: 300000;
    display: none; /* controlled via .active */
}
.search-wrapper .search-suggestions.active { display: block; }

/* Desktop: allow suggestions to overflow container and be fully visible */
@media (min-width: 992px) {
    .search-overlay.active .search-container { overflow: visible !important; }
    .search-wrapper .search-suggestions { width: calc(100% - 8vw); }
    .clear-search { right: 110px !important; }
}

.suggestion-item {
    padding: 15px 20px;
    border-bottom: 1px solid #f0f0f0;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 12px;
    transition: all 0.3s ease;
}

.suggestion-item:last-child {
    border-bottom: none;
}

.suggestion-item:hover {
    background: #f9f9f9;
    padding-left: 25px;
}

.suggestion-item i {
    color: #999;
    font-size: 16px;
}

.suggestion-item span {
    color: #333;
    font-size: 15px;
}

.popular-searches {
    margin-top: 30px;
    padding-top: 30px;
    border-top: 1px solid #e5e5e5;
}

.popular-searches h4 {
    font-size: 16px;
    font-weight: 700;
    color: #333;
    margin-bottom: 15px;
    letter-spacing: 0.3px;
}

.popular-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.popular-tags .tag {
    padding: 10px 20px;
    background: #f5f5f5;
    color: #666;
    border-radius: 50px;
    font-size: 14px;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.3s cubic-bezier(0.19, 1, 0.22, 1);
    border: 2px solid transparent;
}

.popular-tags .tag:hover {
    background: #f77034;
    color: #ffffff;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(247, 112, 52, 0.3);
}

/* Responsive */
@media (max-width: 768px) {
    .search-container {
        width: 95%;
        max-height: 90vh;
        border-radius: 16px;
    }
    
    .search-wrapper {
        padding: 40px 25px 30px;
    }
    
    .search-title {
        font-size: 22px;
        margin-bottom: 25px;
    }
    
    .search-input {
        height: 52px;
        font-size: 15px;
        padding: 0 50px 0 50px;
    }
    
    .search-submit-btn {
        height: 50px;
        font-size: 16px;
    }
    
    .search-close {
        width: 38px;
        height: 38px;
        top: 15px;
        right: 15px;
    }
}

/* Animation d'entrée */
@keyframes slideInDown {
    from {
        opacity: 0;
        transform: translateY(-30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.search-overlay.active .search-container {
    animation: slideInDown 0.4s cubic-bezier(0.19, 1, 0.22, 1);
}

/* Fullscreen-like modal on larger screens to display entire area */
@media (min-width: 992px) {
    .search-overlay.active { align-items: center; justify-content: center; padding-top: 0; }
    .search-overlay.active .search-container {
        width: 96vw !important;
        max-width: none !important;
        height: 92vh !important;
        max-height: none !important;
        border-radius: 12px !important;
        padding: 6vh 5vw !important;
        box-sizing: border-box;
        transform: translateY(0) !important;
    }
}

/* Desktop very large: nearly full viewport */
@media (min-width: 1200px) {
    .search-overlay.active { align-items: center; justify-content: center; }
    .search-overlay.active .search-container {
        width: 100vw !important;
        height: 96vh !important;
        max-width: none !important;
        max-height: none !important;
        border-radius: 6px !important;
        padding: 3vh 2vw !important;
    }
    .search-wrapper { padding: 48px 36px 36px !important; }
    .search-title { font-size: 64px !important; }
    .search-input { height: 88px !important; font-size: 22px !important; padding: 0 120px 0 90px !important; }
    .icon-btn{ width:64px !important; height:64px !important; }
}

/* Larger modal and responsive tweaks for bigger screens */
@media (min-width: 1200px) {
    .search-container { max-width: 1200px; width: 88%; }
    .search-wrapper { padding: 64px 56px 48px; }
    .search-title { font-size: 44px; }
    .search-input { height: 68px; font-size: 18px; padding: 0 76px 0 64px; }
    .icon-btn{ width:46px; height:46px; }
}

@media (min-width: 1600px) {
    .search-container { max-width: 1400px; width: 78%; }
    .search-wrapper { padding: 84px 80px 56px; }
    .search-title { font-size: 52px; }
    .search-input { height: 76px; font-size: 20px; padding: 0 96px 0 72px; }
    .icon-btn{ width:52px; height:52px; }
}

/* Scoped container for injected search page */
.injected-search-container {
    display: flex;
    align-items: flex-start;
    justify-content: center;
    padding: 30px 20px;
}

.injected-search-container .container-main {
    width: 100%;
    max-width: 1200px;
    max-height: calc(88vh - 80px);
    overflow: auto;
    border-radius: 18px;
    box-shadow: 0 28px 100px rgba(0,0,0,0.28);
    background: #fff !important;
    padding: 36px !important;
}

.injected-search-container .autocomplete-dropdown {
    z-index: 12000 !important;
}

/* Override any purple/gradient applied to the injected container (keep modal white) */
.injected-search-container {
    background: transparent !important;
}

/* Large title & subtitle overrides to ensure prominent, responsive text */
.search-subtitle {
    text-align: center;
    color: #444;
    margin: 0 0 22px 0;
    font-size: 22px !important;
    font-weight: 600;
    opacity: 0.98;
}

/* Base override for search title (ensure larger on most screens) */
.search-title {
    font-size: 44px !important;
    line-height: 1.02 !important;
}

@media (min-width: 768px) {
    .search-title { font-size: 56px !important; }
    .search-subtitle { font-size: 28px !important; }
}

@media (min-width: 992px) {
    .search-title { font-size: 72px !important; }
    .search-subtitle { font-size: 34px !important; }
}

@media (min-width: 1200px) {
    .search-title { font-size: 84px !important; }
    .search-subtitle { font-size: 40px !important; }
}
/* Final override: make modal very large on desktop but keep icons small and responsive */
@media (min-width: 992px) {
    .search-overlay.active {
        align-items: stretch;
        justify-content: center;
        padding: 0;
    }
    .search-overlay.active .search-container {
        position: fixed !important;
        inset: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        max-width: none !important;
        max-height: none !important;
        border-radius: 0 !important;
        padding: 4vh 4vw !important;
        margin: 0 !important;
        box-sizing: border-box !important;
        overflow: auto !important;
        z-index: 99999 !important;
    }
    /* keep title and inputs large */
    .search-wrapper { padding: 4vh 4vw 3vh !important; }
    .search-title { font-size: 88px !important; }
    .search-subtitle { font-size: 36px !important; }
    .search-input { height: 88px !important; font-size: 22px !important; }
    .search-submit-btn { height: 80px !important; font-size: 20px !important; }
    /* Force icons to remain small on desktop */
    .icon-btn { width: 40px !important; height: 40px !important; }
    .icon-btn i { font-size: 16px !important; }
}

@media (min-width: 1600px) {
    .search-title { font-size: 100px !important; }
    .search-subtitle { font-size: 42px !important; }
    .search-input { height: 100px !important; font-size: 24px !important; }
    /* keep icons small even on very large screens */
    .icon-btn { width: 40px !important; height: 40px !important; }
    .icon-btn i { font-size: 16px !important; }
}

</style>

<style>
/* Additional final overrides: fullscreen modal, long input, icons inside and small */
@media (min-width: 992px) {
    .search-overlay.active .search-container {
        position: fixed !important;
        inset: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        max-width: none !important;
        max-height: none !important;
        border-radius: 0 !important;
        padding: 3vh 4vw !important;
        margin: 0 !important;
        box-sizing: border-box !important;
        overflow: auto !important;
        z-index: 220000 !important;
        background: linear-gradient(180deg, #ffffff 0%, #fafafa 100%) !important;
    }

    /* Make the input visually long by increasing right padding (space for icons inside) */
    .search-input {
        /* shorter height, wider usable area for content; reserve enough space for 3 icons */
        padding: 0 220px 0 64px !important; /* larger right padding to fit 3 icons */
        width: 100% !important;
        height: 64px !important; /* reduced height */
        font-size: 18px !important;
    }

    /* Keep icons inside input and small; allow room for three icons */
    .input-icons { right: 24px !important; top: 50% !important; transform: translateY(-50%) !important; gap:10px !important; }
    .icon-btn { width: 30px !important; height: 30px !important; }
    .icon-btn i { font-size: 13px !important; }
}

@media (min-width: 1200px) {
    .search-input { padding: 0 300px 0 72px !important; height: 72px !important; font-size: 20px !important; }
}

@media (min-width: 1600px) {
    .search-input { padding: 0 380px 0 80px !important; height: 80px !important; font-size: 22px !important; }
    .input-icons { right: 36px !important; }
}
/* Final corrective overrides for the search input and icons */
/* Base: compact height, enough right padding to host 3 icons inside */
.search-input {
    height: 56px !important;
    padding: 0 140px 0 60px !important;
    font-size: 16px !important;
}
.input-icons { right: 18px !important; top: 50% !important; transform: translateY(-50%) !important; gap: 8px !important; }
.icon-btn { width: 32px !important; height: 32px !important; }
.icon-btn i { font-size: 14px !important; }

@media (min-width: 992px) {
    .search-input { padding: 0 220px 0 64px !important; height: 56px !important; font-size: 18px !important; }
    .input-icons { right: 24px !important; }
}

@media (min-width: 1200px) {
    .search-input { padding: 0 300px 0 64px !important; height: 60px !important; font-size: 18px !important; }
    .input-icons { right: 30px !important; }
}

@media (min-width: 1600px) {
    .search-input { padding: 0 380px 0 72px !important; height: 64px !important; font-size: 20px !important; }
    .input-icons { right: 36px !important; }
}
/* Strong fixes: ensure the input, icons and suggestions are fully visible and positioned correctly */
/* Anchor wrapper and center the input with a clear max-width */
.search-input-wrapper { position: relative !important; max-width: 2000px !important; margin: 0 auto !important; box-sizing: border-box !important; }

/* Input: full width of wrapper, reduced height, ample right padding for 3 icons */
.search-input { width: 100% !important; box-sizing: border-box !important; padding: 0 220px 0 60px !important; height: 56px !important; font-size: 16px !important; }

/* Icons: absolutely positioned inside the wrapper on the right */
.input-icons { position: absolute !important; right: 18px !important; top: 50% !important; transform: translateY(-50%) !important; display: flex !important; gap: 8px !important; z-index: 50 !important; }
.icon-btn { width: 34px !important; height: 34px !important; }
.icon-btn i { font-size: 14px !important; }

/* Clear button should sit left of icons */
.clear-search { position: absolute !important; right: calc(18px + 3 * 34px + 24px) !important; top: 50% !important; transform: translateY(-50%) !important; z-index: 48 !important; }

/* Suggestions: absolute under the input wrapper and fully visible */
.search-wrapper .search-suggestions { position: absolute !important; left: 0 !important; top: calc(100% + 8px) !important; width: 100% !important; max-width: 100% !important; box-sizing: border-box !important; z-index: 300000 !important; display: none !important; }
.search-wrapper .search-suggestions.active { display: block !important; }

/* Ensure modal container allows overflow so suggestions aren't clipped */
.search-overlay.active .search-container { overflow: visible !important; }

/* Responsive increases for larger screens */
@media (min-width: 992px) {
    .search-input-wrapper { max-width: 2200px !important; }
    .search-input { padding: 0 300px 0 64px !important; height: 64px !important; font-size: 18px !important; }
    .clear-search { right: calc(18px + 3 * 34px + 28px) !important; }
}

@media (min-width: 1600px) {
    .search-input-wrapper { max-width: 2600px !important; }
    .search-input { padding: 0 420px 0 72px !important; height: 72px !important; font-size: 20px !important; }
    .clear-search { right: calc(18px + 3 * 34px + 32px) !important; }
}

/* Modal size utility classes - apply one of these to `.search-container` */
.search-container.size-small { max-width: 680px !important; width: 92% !important; padding: 28px !important; }
.search-container.size-medium { max-width: 1000px !important; width: 92% !important; padding: 40px !important; }
.search-container.size-large { max-width: 2600px !important; width: 96vw !important; padding: 7vh 5vw !important; }
.search-container.size-full {
    position: fixed !important;
    inset: 0 !important;
    width: 98vw !important;
    min-height: 96vh !important;
    height: auto !important;
    max-width: none !important;
    max-height: none !important;
    border-radius: 0 !important;
    padding: 6.5vh 6vw !important;
    background: linear-gradient(180deg, #ffffff 0%, #fafafa 100%) !important;
    box-shadow: none !important;
    overflow: auto !important;
}

/* Enforce very large title/input inside full modal */
.search-container.size-full .search-title {
    font-size: 120px !important;
    line-height: 1.02 !important;
    font-weight: 800 !important;
}
.search-container.size-full .search-subtitle {
    font-size: 44px !important;
    font-weight: 600 !important;
}
.search-container.size-full .search-input {
    height: 120px !important;
    font-size: 26px !important;
    padding: 0 160px 0 96px !important; /* keep icons inside but give lots of typing room */
    border-radius: 64px !important;
}
.search-container.size-full .search-submit-btn {
    height: 96px !important;
    font-size: 20px !important;
}
.search-container.size-full .input-icons { right: 28px !important; }
.search-container.size-full .icon-btn { width: 42px !important; height: 42px !important; }
.search-container.size-full .icon-btn i { font-size: 18px !important; }

/* CSS variable helper for a custom max-width: set `--modal-max-width` on the element */
.search-container { --modal-max-width: 1200px; }
.search-container.size-custom { max-width: var(--modal-max-width) !important; }

/* Grid layout for desktop: main + sidebar */
@media (min-width: 992px) {
    .search-container.size-full .search-grid {
        display: grid;
        grid-template-columns: 2fr 1fr; /* main area twice the side */
        gap: 32px;
        align-items: start;
    }
    .search-container.size-full .search-main { padding-right: 24px; }
    .search-container.size-full .search-side { padding-left: 24px; }
    .search-side .popular-searches { position: sticky; top: 28px; }
}

@media (min-width: 1400px) {
    .search-container.size-full .search-grid { grid-template-columns: 3fr 1fr; gap: 48px; }
    .search-container.size-full .search-title { font-size: 140px !important; }
    .search-container.size-full .search-subtitle { font-size: 48px !important; }
    .search-container.size-full .search-input { height: 140px !important; font-size: 32px !important; padding: 0 200px 0 120px !important; }
}

/* Filters styling (sidebar) */
.filters-container {
    background: #fff;
    border-radius: 12px;
    padding: 18px;
    box-shadow: 0 6px 22px rgba(0,0,0,0.06);
    margin-bottom: 20px;
}
.filters-title { font-size: 18px; font-weight: 700; margin-bottom: 12px; }
.filters-grid { display: grid; grid-template-columns: 1fr; gap: 12px; }
.filter-group { display: block; }
.filter-label { display:block; font-weight:700; margin-bottom:8px; color:#333; }
.price-inputs { display:flex; gap:8px; align-items:center; }
.price-inputs .filter-input { width: 50%; }
.price-sep { color:#777; }
.price-range { width:100%; margin-top:8px; }
.filter-checkbox-list { display:grid; grid-template-columns: 1fr; gap:6px; }
.filter-checkbox-list label { font-size:14px; color:#444; }
.filter-input { width:100%; padding:8px 10px; border:1px solid #e5e7eb; border-radius:6px; }
.filter-select { appearance:none; -webkit-appearance:none; background:#fff url(assets/images/icons/chevron-down.svg) no-repeat right 12px center; background-size:12px; }
.filter-actions { display:flex; gap:10px; margin-top:12px; }
.btn { padding:10px 14px; border-radius:8px; cursor:pointer; border:0; }
.btn-apply { background: linear-gradient(135deg,#667eea,#764ba2); color:#fff; }
.btn-clear { background:#f4f4f4; color:#333; }

@media (min-width: 1200px) {
    .filters-grid { grid-template-columns: repeat(1, 1fr); }
}

@media (min-width: 1600px) {
    .filters-grid { grid-template-columns: repeat(1, 1fr); }
}

/* Mobile: keep two-by-two layout for filter items and compact sizes */
@media (max-width: 767px) {
    /* Stack main and side but keep filter items in two columns */
    .search-container.size-full .search-grid {
        display: block;
    }
    .search-main, .search-side { width: 100%; padding: 16px !important; }
    .search-wrapper { padding: 20px 12px !important; }
    .search-title { font-size: 22px !important; }
    .search-subtitle { font-size: 14px !important; }
    .search-input { height: 44px !important; font-size: 15px !important; padding: 0 70px 0 40px !important; }

    /* Filters: two columns grid for items */
    .filters-grid { display: grid !important; grid-template-columns: repeat(2, 1fr) !important; gap: 10px !important; }
    .filter-group { padding: 8px; }
    .filter-label { font-size: 13px; }
    .filter-input { padding: 8px 10px; font-size: 14px; }
    .filter-checkbox-list { grid-template-columns: 1fr; }
    .price-inputs { gap:6px; }
    .price-inputs .filter-input { width: 100%; }

    /* Make sidebar elements compact and flow under main search */
    .search-side .popular-searches { margin-top: 12px; }
    .filters-container { padding: 12px; }
    .filter-actions { gap: 8px; }
    .btn { padding: 8px 10px; font-size: 14px; }
}

/* Final high-priority overrides to increase usable input width */
/* Reduce right padding so typed text has more space while keeping icons visible inside */
.search-overlay.active .search-container .search-input,
.search-container.size-large .search-input,
.search-input {
    padding: 0 100px 0 60px !important; /* main override: smaller right padding */
    width: 100% !important;
}

/* adjust clear button and icons to match the new padding */
.search-overlay.active .search-container .clear-search,
.search-container.size-large .clear-search,
.clear-search {
    right: 110px !important; /* sit left of icons */
}
.search-overlay.active .search-container .input-icons,
.search-container.size-large .input-icons,
.input-icons {
    right: 18px !important;
}

@media (min-width: 1200px) {
    .search-overlay.active .search-container .search-input,
    .search-container.size-large .search-input {
        padding: 0 120px 0 64px !important;
    }
    .clear-search { right: 130px !important; }
}

@media (max-width: 991px) {
    .search-input { padding: 0 70px 0 40px !important; height: 48px !important; }
    .clear-search { right: 72px !important; }
    .input-icons { right: 12px !important; }
}

</style>

<script>
// Script de gestion de la barre de recherche professionnelle
(function() {
    const searchToggleBtn = document.getElementById('search-toggle-btn');
    const searchOverlay = document.getElementById('professional-search-overlay');
    const searchCloseBtn = document.getElementById('search-close-btn');
    const searchInput = document.getElementById('search-input');
    const clearSearchBtn = document.getElementById('clear-search-btn');
    const searchSuggestions = document.getElementById('search-suggestions');
    
    // Ouvrir la barre de recherche (charge dynamiquement `search_ai.php` dans la modal)
    async function loadSearchFromPage() {
        try {
            const res = await fetch('search_ai.php');
            if (!res.ok) throw new Error('Network error while fetching search_ai.php');
            const html = await res.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');

            // Import stylesheet links if missing
            doc.querySelectorAll('link[rel="stylesheet"]').forEach(link => {
                try {
                    const href = link.getAttribute('href') || link.href;
                    if (href && !document.querySelector('link[rel="stylesheet"][href="' + href + '"]')) {
                        const nl = document.createElement('link');
                        nl.rel = 'stylesheet';
                        nl.href = href;
                        document.head.appendChild(nl);
                    }
                } catch (e) {
                    // ignore malformed links
                }
            });

            // Import and scope inline <style> blocks so they apply only inside the injected container
            const inlineStyles = Array.from(doc.querySelectorAll('style'));
            inlineStyles.forEach(s => {
                try {
                    let css = s.textContent || '';
                    // Scope global selectors to injected container to avoid overriding host page
                    css = css.replace(/:root/g, '.injected-search-container');
                    css = css.replace(/\bbody\b/g, '.injected-search-container');
                    css = css.replace(/\bhtml\b/g, '.injected-search-container');

                    const ns = document.createElement('style');
                    ns.type = 'text/css';
                    ns.appendChild(document.createTextNode(css));
                    document.head.appendChild(ns);
                } catch (e) {
                    // ignore
                }
            });

            // Determine the best container to import (prefer full `.container-main`)
            const fetchedContainer = doc.querySelector('.container-main') || doc.querySelector('.search-container') || doc.querySelector('.search-wrapper') || doc.body;
            const professionalOverlay = document.getElementById('professional-search-overlay');
            const overlayContainer = professionalOverlay ? professionalOverlay.querySelector('.search-container') : null;

            if (fetchedContainer && professionalOverlay) {
                // Replace overlay content with fetched `.container-main` while keeping a close button
                // Clear existing content
                professionalOverlay.innerHTML = '';

                // Create close button
                const closeBtn = document.createElement('button');
                closeBtn.className = 'search-close';
                closeBtn.id = 'search-close-btn';
                closeBtn.innerHTML = '<i class="w-icon-times"></i>';
                closeBtn.addEventListener('click', function() {
                    professionalOverlay.classList.remove('active');
                    document.body.style.overflow = '';
                });

                // Insert fetched container (clone to import nodes)
                const imported = document.createElement('div');
                imported.className = 'injected-search-container';
                imported.innerHTML = fetchedContainer.outerHTML || fetchedContainer.innerHTML;

                professionalOverlay.appendChild(closeBtn);
                professionalOverlay.appendChild(imported);
            }

            // Inject scripts from fetched page (avoid duplicates for externals)
            const scripts = Array.from(doc.querySelectorAll('script'));
            for (const s of scripts) {
                if (s.src) {
                    const src = s.getAttribute('src') || s.src;
                    if (src && !document.querySelector('script[src="' + src + '"]')) {
                        await new Promise((resolve, reject) => {
                            const ns = document.createElement('script');
                            ns.src = src;
                            ns.async = false;
                            ns.onload = resolve;
                            ns.onerror = resolve; // resolve even on error to continue
                            document.body.appendChild(ns);
                        });
                    }
                } else if (s.textContent && s.textContent.trim().length > 0) {
                    const ni = document.createElement('script');
                    ni.text = s.textContent;
                    document.body.appendChild(ni);
                }
            }

            // After scripts/styles injected, ensure overlay is visible and init bindings
            const professionalOverlay2 = document.getElementById('professional-search-overlay');
            if (professionalOverlay2) {
                professionalOverlay2.classList.add('active');
                document.body.style.overflow = 'hidden';

                // Move focus to the injected search input if present
                setTimeout(() => {
                    const si = professionalOverlay2.querySelector('#searchInput, #search-input');
                    if (si) si.focus();
                    // Bind basic events for injected content
                    bindSearchEvents();
                    // Close on overlay click outside injected container
                    professionalOverlay2.addEventListener('click', function(e) {
                        if (e.target === professionalOverlay2) {
                            professionalOverlay2.classList.remove('active');
                            document.body.style.overflow = '';
                        }
                    });

                    // Close on Escape key
                    document.addEventListener('keydown', function escHandler(ev) {
                        if (ev.key === 'Escape' && professionalOverlay2.classList.contains('active')) {
                            professionalOverlay2.classList.remove('active');
                            document.body.style.overflow = '';
                        }
                    });
                }, 300);
            }
            
            // Remove injected purple gradient by forcing transparent container and ensuring .container-main is white
            const overrideCss = `
                .injected-search-container { background: transparent !important; }
                .injected-search-container .container-main { background: #fff !important; }
                .injected-search-container .header-section h1 { background: none !important; -webkit-text-fill-color: initial !important; color: #111 !important; }
            `;
            const ostyle = document.createElement('style');
            ostyle.type = 'text/css';
            ostyle.appendChild(document.createTextNode(overrideCss));
            document.head.appendChild(ostyle);

            // Ensure there's a visible image selector if the injected UI lacks one
            setTimeout(() => {
                const injected = document.querySelector('.injected-search-container');
                    if (injected) {
                        const hasImageBtn = injected.querySelector('#imageBtn') || injected.querySelector('.icon-btn');
                        const hasImageInput = injected.querySelector('#imageInput');
                        if (!hasImageInput) {
                            // create a hidden file input only (no visible "Choisir une image" button)
                            const fileInput = document.createElement('input');
                            fileInput.type = 'file';
                            fileInput.accept = 'image/*';
                            fileInput.id = 'imageInput';
                            fileInput.style.display = 'none';
                            injected.insertBefore(fileInput, injected.firstChild);

                            // wire fallback preview / handler
                            fileInput.addEventListener('change', function(e){
                                try { handleImage(e); } catch (err) {
                                    const file = e.target.files && e.target.files[0];
                                    if (!file) return;
                                    const reader = new FileReader();
                                    reader.onload = function(r) {
                                        try { window.selectedImage = r.target.result; } catch (e) {}
                                    };
                                    reader.readAsDataURL(file);
                                }
                                // remove the input element after selection to match "supprimer quand on selection la photo"
                                try { fileInput.parentNode && fileInput.parentNode.removeChild(fileInput); } catch(e){}
                            });

                        } else if (hasImageInput && !hasImageBtn) {
                            const input = injected.querySelector('#imageInput');
                            const dummyBtn = injected.querySelector('.icon-btn');
                            if (dummyBtn && input) dummyBtn.addEventListener('click', () => input.click());
                        }
                    }
            }, 350);

        } catch (err) {
            console.error('Failed to load search_ai.php:', err);
        }
    }

    function bindSearchEvents() {
        const si = document.querySelector('#searchInput, #search-input');
        const clearBtn = document.querySelector('#clear-search-btn, #clearImageBtn, .clear-search');
        const suggestions = document.querySelector('#search-suggestions, #autocompleteDropdown, #autocompleteDropdown');

        // bind camera / mic icons inside main overlay
        const camBtn = document.querySelector('#imageBtn');
        const micBtn = document.querySelector('.mic-btn');
        const imgInputMain = document.querySelector('#imageInput');
        if (camBtn && imgInputMain && !camBtn.dataset.bound) {
            camBtn.dataset.bound = '1';
            camBtn.addEventListener('click', function(){ imgInputMain.click(); });
        }
        if (imgInputMain && !imgInputMain.dataset.bound) {
            imgInputMain.dataset.bound = '1';
            imgInputMain.addEventListener('change', function(e){
                if (typeof handleImage === 'function') {
                    try { handleImage(e); } catch(err){ console.error(err); }
                } else {
                    const file = e.target.files && e.target.files[0];
                    if (file) {
                        const reader = new FileReader();
                        reader.onload = function(ev){ try{ window.selectedImage = ev.target.result; }catch(e){} };
                        reader.readAsDataURL(file);
                    }
                }
                // remove input after selection
                try { imgInputMain.parentNode && imgInputMain.parentNode.removeChild(imgInputMain); } catch(e){}
            });
        }
        if (micBtn && !micBtn.dataset.bound) {
            micBtn.dataset.bound = '1';
            micBtn.addEventListener('click', function(){ /* placeholder: voice search hook */ });
        }

        // Prevent double-binding
        if (si && !si.dataset.bound) {
            si.dataset.bound = '1';
            si.addEventListener('input', function() {
                if (this.value.length > 0) {
                    if (clearBtn) clearBtn.style.display = 'flex';
                    // Prefer injected page's suggestion handler
                    if (typeof loadSuggestions === 'function') {
                        loadSuggestions(this.value);
                    } else if (typeof showSuggestions === 'function') {
                        showSuggestions(this.value);
                    }
                } else {
                    if (clearBtn) clearBtn.style.display = 'none';
                    if (suggestions) suggestions.classList.remove('active');
                }
            });
        }

        if (clearBtn && !clearBtn.dataset.bound) {
            clearBtn.dataset.bound = '1';
            clearBtn.addEventListener('click', function() {
                const si2 = document.querySelector('#searchInput, #search-input');
                const suggestions2 = document.querySelector('#search-suggestions, #autocompleteDropdown');
                if (si2) si2.value = '';
                this.style.display = 'none';
                if (suggestions2) suggestions2.classList.remove('active');
                if (si2) si2.focus();
            });
        }

        // Bind search/submit button
        const searchBtn = document.querySelector('#searchBtn, .search-submit-btn, button[title="Lancer la recherche"]');
        if (searchBtn && !searchBtn.dataset.bound) {
            searchBtn.dataset.bound = '1';
            searchBtn.addEventListener('click', function(e) {
                e.preventDefault();
                if (typeof search === 'function') search();
                else {
                    const si2 = document.querySelector('#searchInput, #search-input');
                    if (si2) {
                        const ev = new Event('change');
                        si2.dispatchEvent(ev);
                    }
                }
            });
        }

        // Ensure image input/button bindings exist
        const imageBtn = document.querySelector('#imageBtn');
        const imageInput = document.querySelector('#imageInput');
        if (imageBtn && imageInput && !imageBtn.dataset.bound) {
            imageBtn.dataset.bound = '1';
            imageBtn.addEventListener('click', function() { imageInput.click(); });
        }

        // Image input change - call injected handler if present, otherwise fallback to simple preview
        const imgInput = document.querySelector('#imageInput');
        if (imgInput && !imgInput.dataset.bound) {
            imgInput.dataset.bound = '1';
            imgInput.addEventListener('change', function(e) {
                if (typeof handleImage === 'function') {
                    try { handleImage(e); } catch (err) { console.error(err); }
                    return;
                }

                const file = e.target.files && e.target.files[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = function(ev) {
                    // fallback: set a global selectedImage and show preview if present
                    try { window.selectedImage = ev.target.result; } catch (e) {}
                    const previewImg = document.querySelector('#previewImg');
                    const imagePreview = document.querySelector('#imagePreview');
                    const imageBtnEl = document.querySelector('#imageBtn');
                    if (previewImg) previewImg.src = ev.target.result;
                    if (imagePreview) imagePreview.style.display = 'block';
                    if (imageBtnEl) imageBtnEl.classList.add('active');
                };
                reader.readAsDataURL(file);
            });
        }
    }

    function closeSearch() {
        searchOverlay.classList.remove('active');
        document.body.style.overflow = '';
        const si = document.getElementById('search-input');
        const clearBtn = document.getElementById('clear-search-btn');
        const suggestions = document.getElementById('search-suggestions');
        if (si) si.value = '';
        if (clearBtn) clearBtn.style.display = 'none';
        if (suggestions) suggestions.classList.remove('active');
    }
    
    if (searchCloseBtn) {
        searchCloseBtn.addEventListener('click', closeSearch);
    }
    
    // Fermer en cliquant sur l'overlay
    if (searchOverlay) {
        searchOverlay.addEventListener('click', function(e) {
            if (e.target === searchOverlay) {
                closeSearch();
            }
        });
    }
    
    // Fermer avec la touche Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && searchOverlay.classList.contains('active')) {
            closeSearch();
        }
    });
    
    // Bind events on initial static elements (if present)
    bindSearchEvents();

    // Ouvrir la barre de recherche en chargeant le contenu distant, utilisé par plusieurs boutons
    function openSearchOverlay(e) {
        if (e) e.preventDefault();
        loadSearchFromPage().finally(function() {
            searchOverlay.classList.add('active');
            document.body.style.overflow = 'hidden';
            setTimeout(function() {
                bindSearchEvents();
                const si = document.getElementById('search-input');
                if (si) si.focus();
            }, 400);
        });
    }

    if (searchToggleBtn) {
        searchToggleBtn.addEventListener('click', openSearchOverlay);
    }

    // Associer également le lien "compare / Recherche" pour ouvrir la modal
    document.querySelectorAll('a.compare').forEach(function(el) {
        el.addEventListener('click', function(e) {
            e.preventDefault();
            openSearchOverlay();
        });
    });
    
    // Fonction pour afficher les suggestions (exemple basique)
    function showSuggestions(query) {
        if (query.length < 2) {
            searchSuggestions.classList.remove('active');
            return;
        }
        
        // Ici vous pouvez implémenter un appel AJAX pour récupérer les vraies suggestions
        // Exemple basique de suggestions statiques :
        const suggestions = [
            'Smartphone Samsung Galaxy',
            'Laptop HP Pavilion',
            'Montre intelligente',
            'Écouteurs sans fil',
            'T-shirt homme'
        ];
        
        const filteredSuggestions = suggestions.filter(s => 
            s.toLowerCase().includes(query.toLowerCase())
        );
        
        if (filteredSuggestions.length > 0) {
            let html = '';
            filteredSuggestions.forEach(suggestion => {
                html += `
                    <div class="suggestion-item" onclick="document.getElementById('search-input').value='${suggestion}'; document.getElementById('search-suggestions').classList.remove('active');">
                        <i class="w-icon-search"></i>
                        <span>${suggestion}</span>
                    </div>
                `;
            });
            searchSuggestions.innerHTML = html;
            searchSuggestions.classList.add('active');
        } else {
            searchSuggestions.classList.remove('active');
        }
    }
})();
</script>


<!-- Conteneur pour les notifications toast -->
<div id="toast-container" style="position: fixed; top: 20px; right: 20px; z-index: 9999;"></div>















                            
                            <!-- End of Dropdown Box -->
                        </div>
                    </div>
                </div>
            </div>
            <!-- End of Header Middle -->

            <div class="header-bottom sticky-content fix-top sticky-header has-dropdown">
                <div class="container">
                    <div class="inner-wrap">



                        <div class="header-left flex-1">

                            
                             <div class="dropdown category-dropdown has-borders" data-visible="true">
                                <a href="#" class="category-toggle" role="button" data-toggle="dropdown"
                                    aria-haspopup="true" aria-expanded="true" data-display="static"
                                    title="Browse Categories">
                                    <i class="w-icon-category"></i>
                                    <span>Parcourir les Categories</span>
                                </a>

                             
                         <link rel="stylesheet" href="assets/css/menu_style.css">
<?php include('menu_categories.php'); ?>

                            </div>





                            <form method="get" action="#" class="header-search hs-expanded hs-round bg-white br-xs d-md-flex input-wrapper mr-4 ml-4">
                                
                                <input type="text" class="form-control text-light border-no" name="search" id="search" placeholder="Recherche dans..." required />
                                <button class="btn btn-search border-no" type="submit"><i class="w-icon-search"></i></button>
                            </form>
                        </div>
                        <div class="header-right ml-4">
                             <?php if ($is_logged_in): ?>
                            <a href="#" class="d-xl-show"><i class="w-icon-map-marker"></i>Suivi de la commande</a>
                             <?php endif; ?>
                            <a href="#"><i class="w-icon-sale"></i>Offres du jour</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>
        <!-- End of Header -->

        <script>
        // Fix pour le menu des catégories sur mobile
        jQuery(document).ready(function($) {
            $('.mobile-menu-toggle').on('click', function(e) {
                e.preventDefault();
                $('body').addClass('mmenu-active');
            });

            $('.mobile-menu-overlay, .mobile-menu-close').on('click', function(e) {
                e.preventDefault();
                $('body').removeClass('mmenu-active');
            });

            $('.mobile-tab-link').on('click', function(e) {
                e.preventDefault();
                var tabId = $(this).data('tab');
                $('.mobile-tab-link').removeClass('active');
                $(this).addClass('active');
                $('.mobile-menu-container .tab-pane').removeClass('active');
                $('#' + tabId).addClass('active');
            });

            // Sur mobile, gérer le clic sur category-toggle
            $('.category-toggle').on('click', function(e) {
                if (window.innerWidth < 992) {
                    e.preventDefault();
                    var $dropdown = $(this).closest('.category-dropdown');
                    $dropdown.toggleClass('show');
                }
            });

            // Fermer le menu quand on clique en dehors
            $(document).on('click', function(e) {
                if (window.innerWidth < 992) {
                    if (!$(e.target).closest('.category-dropdown').length) {
                        $('.category-dropdown').removeClass('show');
                    }
                }
            });

            // Empêcher la propagation du clic dans le dropdown
            $('.category-dropdown .dropdown-box').on('click', function(e) {
                e.stopPropagation();
            });
        });
        </script>

         <?php  require('./gestion_erreur.php');?>