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

<style>
@media (max-width:575px){.banner{font-size:0.8rem}.title-link-wrapper a{margin-top:0.7rem}}

/* Badge counters next to wishlist / compare icons */
.badge-counter{position:absolute;top:-6px;right:-8px;min-width:1.7rem;height:1.7rem;padding:0 0.35rem;border-radius:50%;background:#F4442C;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:1rem;font-weight:600;line-height:1}
.icon.favoris,.icon.comparer{position:relative}

</style>


<body class="home">
    <script>
        WebFontConfig = {
            google: { families: ['Poppins:400,500,600,700,800'] }
        };
        (function (d) {
            var wf = d.createElement('script'), s = d.scripts[0];
            wf.src = './assets/js/webfont.js';
            wf.async = true;
            s.parentNode.insertBefore(wf, s);
        })(document);
    </script>

        <script>
        /* Live badge updater: listens to AJAX responses for wishlist/compare and updates the badge without reload */
        (function(){
            function setBadgeFor(selector, count){
                var container = document.querySelector(selector);
                if(!container) return;
                var badge = container.querySelector('.badge-counter');
                if(count && parseInt(count) > 0){
                    if(!badge){
                        badge = document.createElement('span');
                        badge.className = 'badge badge-counter';
                        container.appendChild(badge);
                    }
                    badge.textContent = String(count);
                } else {
                    if(badge) badge.remove();
                }
            }

            // fetch helpers
            function fetchJSON(url){
                return fetch(url, { credentials: 'same-origin' }).then(function(r){ if(!r.ok) throw new Error('network'); return r.json(); });
            }

            function fetchWishlistCount(){
                fetchJSON('./get_wishlist_count.php').then(function(data){
                    if(data && typeof data.count !== 'undefined') setBadgeFor('.icon.favoris', data.count);
                }).catch(function(){});
            }

            function fetchCompareCount(){
                fetchJSON('./get_compare_count.php').then(function(data){
                    if(data && typeof data.count !== 'undefined') setBadgeFor('.icon.comparer', data.count);
                }).catch(function(){});
            }

            function fetchNotifyCount(){
                fetchJSON('./get_notify_count.php').then(function(data){
                    if(data && typeof data.count !== 'undefined') setBadgeFor('#notification-link', data.count);
                }).catch(function(){});
            }

            // Long-poll implementation for near-instant updates:
            var _notifyLongPollAbort = false;
            function startNotifyLongPoll(lastKnown){
                if(!('fetch' in window)) return;
                _notifyLongPollAbort = false;
                var url = './get_notify_longpoll.php?last=' + (typeof lastKnown === 'number' ? lastKnown : -1) + '&_=' + Date.now();
                fetch(url, { credentials: 'same-origin', cache: 'no-store' }).then(function(r){
                    if(!r.ok) throw new Error('network');
                    return r.json();
                }).then(function(data){
                    if(_notifyLongPollAbort) return; // aborted while waiting
                    if(data && typeof data.count !== 'undefined'){
                        var newCount = parseInt(data.count) || 0;
                        setBadgeFor('#notification-link', newCount);
                        // reconnect immediately using received value
                        startNotifyLongPoll(newCount);
                    } else {
                        // reconnect after short delay
                        setTimeout(function(){ startNotifyLongPoll(lastKnown || -1); }, 1000);
                    }
                }).catch(function(){
                    // error or timeout - retry after a short backoff
                    if(_notifyLongPollAbort) return;
                    setTimeout(function(){ startNotifyLongPoll(lastKnown || -1); }, 3000);
                });
            }

            // Allow stopping long poll on unload
            window.addEventListener('beforeunload', function(){ _notifyLongPollAbort = true; });

            // expose helpers
            window.updateWishlistBadge = function(n){ setBadgeFor('.icon.favoris', n); };
            window.updateCompareBadge = function(n){ setBadgeFor('.icon.comparer', n); };
            window.updateNotificationBadge = function(n){ setBadgeFor('#notification-link', n); };
            window.fetchWishlistCount = fetchWishlistCount;
            window.fetchCompareCount = fetchCompareCount;
            window.fetchNotifyCount = fetchNotifyCount;

            // initialize badges on load
            if('fetch' in window){
                try{ fetchWishlistCount(); }catch(e){}
                try{ fetchCompareCount(); }catch(e){}
                try{ fetchNotifyCount(); }catch(e){}
                // start the long-poll for near instant notify updates
                try{ startNotifyLongPoll(); }catch(e){}
            }

            // If jQuery is present, hook into ajaxSuccess and update when relevant endpoints respond
            if(window.jQuery){
                jQuery(document).ajaxSuccess(function(event, xhr, settings){
                    try{
                        var url = (settings && settings.url) ? settings.url : settings;
                        if(typeof url !== 'string') return;
                        // compare endpoint responded: try using returned count, otherwise poll
                        if(url.indexOf('add_to_compare_ajax.php') !== -1){
                            var data = {};
                            try{ data = JSON.parse(xhr.responseText || xhr.responseTextText || '{}'); }catch(e){}
                            if(data && typeof data.count !== 'undefined'){
                                setBadgeFor('.icon.comparer', data.count);
                            } else {
                                fetchCompareCount();
                            }
                                }
                                // detect notification/message endpoints in fetch flows and refresh notify count
                                try{
                                    if(urlStr.indexOf('mark_as_read') !== -1 || urlStr.indexOf('mark_notification_read') !== -1 || urlStr.indexOf('send_message') !== -1 || urlStr.indexOf('ajax_load_messages') !== -1 || urlStr.indexOf('notification') !== -1){
                                        fetchNotifyCount();
                                    }
                                }catch(e){}
                        // wishlist endpoint responded: try using returned count, otherwise poll
                        if(url.indexOf('add_to_wishlist_ajax.php') !== -1){
                            var data = {};
                            try{ data = JSON.parse(xhr.responseText || xhr.responseTextText || '{}'); }catch(e){}
                            if(data && typeof data.count !== 'undefined'){
                                setBadgeFor('.icon.favoris', data.count);
                            } else {
                                fetchWishlistCount();
                            }
                        }
                        // notification/message related endpoints — refresh notify count
                        if(url.indexOf('mark_as_read') !== -1 || url.indexOf('mark_notification_read') !== -1 || url.indexOf('send_message') !== -1 || url.indexOf('ajax_load_messages') !== -1 || url.indexOf('notification') !== -1){
                            try{ fetchNotifyCount(); }catch(e){}
                        }
                    }catch(e){ console && console.error && console.error(e); }
                });
            }

            // Intercept fetch() calls too (for modules that don't use jQuery) and update badges when relevant endpoints respond
            try{
                if(window.fetch){
                    var _origFetch = window.fetch.bind(window);
                    window.fetch = function(resource, init){
                        return _origFetch(resource, init).then(function(response){
                            try{
                                var urlStr = '';
                                if(typeof resource === 'string') urlStr = resource;
                                else if(resource && resource.url) urlStr = resource.url;
                                if(urlStr.indexOf('add_to_wishlist_ajax.php') !== -1 || urlStr.indexOf('add_to_compare_ajax.php') !== -1){
                                    var clone = response.clone();
                                    clone.json().then(function(data){
                                        if(urlStr.indexOf('add_to_wishlist_ajax.php') !== -1){
                                            if(data && typeof data.count !== 'undefined') setBadgeFor('.icon.favoris', data.count);
                                            else fetchWishlistCount();
                                        }
                                        if(urlStr.indexOf('add_to_compare_ajax.php') !== -1){
                                            if(data && typeof data.count !== 'undefined') setBadgeFor('.icon.comparer', data.count);
                                            else fetchCompareCount();
                                        }
                                    }).catch(function(){
                                        if(urlStr.indexOf('add_to_wishlist_ajax.php') !== -1) fetchWishlistCount();
                                        if(urlStr.indexOf('add_to_compare_ajax.php') !== -1) fetchCompareCount();
                                    });
                                }
                            }catch(e){}
                            return response;
                        });
                    };
                }
            }catch(e){}

            // Fallback: poll every 30s to keep badges in sync (low frequency)
            try{ setInterval(function(){ fetchWishlistCount(); fetchCompareCount(); fetchNotifyCount(); }, 30000); }catch(e){}
        })();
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

</head>



<style>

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
        <h1 class="d-none">NURU</h1>
        <!-- Start of Header -->
        <header class="header">
            <div class="header-top">
                <div class="container">
                    <div class="header-left">
                        <p class="welcome-msg">Bienvenue sur NURU – achetez, vendez, et profitez des meilleures offres.</p>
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
                            <img src="assets/images/demos/demo14/NU.png" alt="logo" width="125" height="120" />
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

                        <?php
                        // Compute wishlist & compare counts for badges
                        $wishlist_count = 0;
                        $compare_count = 0;
                        $unread_messages_count = 0;
                        $notifications_count = 0;
                        if ($is_logged_in && isset($_SESSION['customer']['cust_id'])) {
                            try {
                                $stmt_w = $pdo->prepare("SELECT COUNT(*) FROM favories WHERE id_client = ?");
                                $stmt_w->execute([$_SESSION['customer']['cust_id']]);
                                $wishlist_count = (int) $stmt_w->fetchColumn();
                            } catch (Exception $e) {
                                $wishlist_count = 0;
                            }
                            // Get unread messages count (simple total of messages where current user is receiver and not viewed)
                            try {
                                $stmt_m = $pdo->prepare("SELECT COUNT(*) FROM tbl_messages WHERE receiver_id = ? AND vus = 0");
                                $stmt_m->execute([$_SESSION['customer']['cust_id']]);
                                $unread_messages_count = (int) $stmt_m->fetchColumn();
                            } catch (Exception $e) {
                                $unread_messages_count = 0;
                            }
                            // Get notifications count for current follower
                            try {
                                $stmt_n = $pdo->prepare("SELECT COUNT(*) FROM notification WHERE id_follower = ?");
                                $stmt_n->execute([$_SESSION['customer']['cust_id']]);
                                $notifications_count = (int) $stmt_n->fetchColumn();
                            } catch (Exception $e) {
                                $notifications_count = 0;
                            }
                        }
                        if (isset($_SESSION['compare']) && is_array($_SESSION['compare'])) {
                            $compare_count = count($_SESSION['compare']);
                        }
                        ?>

                        <a href="<?php echo $is_logged_in ? BASE_URL.'wishlist.php' : '#'; ?>" 
                           class="icon favoris wishlist label-down link d-xs-show" data-error="Vous devez être connecté pour accéder à Favoris.">
                            <i class="w-icon-heart"></i>
                            <?php if ($wishlist_count > 0): ?>
                                <span class="badge badge-counter wishlist-badge"><?php echo $wishlist_count; ?></span>
                            <?php endif; ?>
                            <span>Favoris</span>
                        </a>

                        <a href="<?php echo $is_logged_in ? BASE_URL.'compare.php' : '#'; ?>" 
                           class="icon comparer compare label-down link d-xs-show" data-error="Vous devez être connecté pour accéder à Comparer.">
                            <i class="w-icon-compare"></i>
                            <?php if ($compare_count > 0): ?>
                                <span class="badge badge-counter compare-badge"><?php echo $compare_count; ?></span>
                            <?php endif; ?>
                            <span>Comparer</span>
                        </a>
                        <?php if ($is_logged_in): ?>
                            <a id="notification-link" class="icon comparer compare label-down link d-xs-show" href="<?php echo BASE_URL . 'notifications.php'; ?>">
                                <?php
                                    $notify_sum = intval($unread_messages_count) + intval($notifications_count);
                                    if ($notify_sum > 0):
                                ?>
                                    <span class="badge badge-counter notification-badge"><?php echo $notify_sum; ?></span>
                                <?php endif; ?>
                            <i class="w-icon-reports"></i>
                                
                                <span class="compare-label d-lg-show">Pulse</span>
                                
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

<script>
// Provide a small client-side fallback to update badges dynamically
document.addEventListener('DOMContentLoaded', function(){
    // fetch counts via AJAX endpoints if you prefer live updates (optional)
    // For now we rely on server-rendered counts. This stub allows future enhancement.
    // Example: fetch('get_wishlist_count.php').then(r=>r.json()).then(d=>{ if(d.count>0) document.querySelector('.wishlist-badge').textContent = d.count });
});
</script>


                        <div class="dropdown cart-dropdown cart-offcanvas mr-0 mr-lg-2">
                            <div class="cart-overlay"></div>





 <!-- <a href="#" class="cart-toggle label-down link" id="cart-link">
    <i class="w-icon-cart">
        <span class="cart-count"><?php //echo !empty($_SESSION['cart_p_id']) ? array_sum($_SESSION['cart_p_qty']) : 0; ?></span>
    </i>
    <span class="cart-label">Panier</span>
</a> -->                     
      <a href="#" class="cart-toggle label-down link" id="cart-link">    
<i class="w-icon-cart">
<span class="cart-count">
    <?php echo !empty($_SESSION['cart_p_id']) ? array_sum($_SESSION['cart_p_qty']) : 0; ?>
</span>
  </i>
   <span class="cart-label">Panier</span>
</a>













<div id="mini-cart-container">
    <?php include('mini_cart.php'); ?>
</div>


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




















<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search</title>

    
    <style>
        .autocomplete-image {
            width: 50px;
            margin-right: 10px;
        }
        /* Styles professionnels pour l'autocomplete (jQuery UI) */
        .ui-autocomplete {
            max-height: 250px;
            max-width: 560px;
            overflow-y: auto; /* vertical scroll */
            overflow-x: hidden;
            box-shadow: 0 10px 30px rgba(2,6,23,0.2);
            border-radius: 10px;
            border: 1px solid #e6e9ef;
            background: #fff;
            padding: 6px 6px;
            z-index: 99999 !important;
        }
        /* Make the menu items nicer */
        .ui-autocomplete .ui-menu-item { list-style: none; margin: 0; padding: 0; }
        .ui-autocomplete .ui-menu-item a {
            display: flex;
            gap: 10px;
            align-items: center;
            padding: 8px 10px;
            color: #222;
            text-decoration: none;
            border-radius: 6px;
        }
        .ui-autocomplete .ui-menu-item a:hover,
        .ui-autocomplete .ui-menu-item a.ui-state-focus,
        .ui-autocomplete .ui-menu-item a.ui-state-active {
            background: #f3f9ff;
            color: #0b5ed7;
        }
        /* Hide default list-style bullets */
        .ui-autocomplete { list-style: none; margin: 0; padding: 6px; }
        /* Custom scrollbar for webkit browsers */
        .ui-autocomplete::-webkit-scrollbar { width: 10px; }
        .ui-autocomplete::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 10px; }
        .ui-autocomplete::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        .ui-autocomplete::-webkit-scrollbar-thumb:hover { background: #a0aec0; }
        /* Ensure the search form container can be anchor for appendTo */
        #searchForm { position: relative; }
    </style>
</head>
<body>
    <!--<form id="searchForm" action="search-results.php" method="GET">
        <input type="text" id="q" name="keyword" placeholder="Search..." class="form-control">
        <button type="submit" class="btn btn-primary">Search</button>
    </form>-->

   
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    <script>
    $(document).ready(function() {
    // diagnostics: ensure jQuery UI is loaded
    if (!$.ui || !$.ui.autocomplete) {
        console.error('jQuery UI autocomplete not found. Make sure jQuery UI is included after jQuery.');
    }
    $("#searchForm").on("submit", function(event) {
        event.preventDefault(); // Empêche la soumission par défaut du formulaire
        var keyword = $("#q").val();
        if (keyword) {
            window.location.href = 'search-results.php?keyword=' + encodeURIComponent(keyword);
        }
    });
    // initialize autocomplete; if jQuery UI not available, load it dynamically then init
    function initAutocomplete() {
        if (typeof $.fn.autocomplete !== 'function') {
            console.warn('initAutocomplete: $.fn.autocomplete not available');
            return;
        }
        $("#q").autocomplete({
            source: function(request, response) {
                $.ajax({
                    url: "autocomplete.php",
                    dataType: "json",
                    data: { keyword: request.term },
                    success: function(data) { console.log("Données retournées :", data); response(data); },
                    error: function(xhr, status, err) { console.error('Erreur autocomplete AJAX:', status, err, xhr.responseText); response([]); }
                });
            },
            minLength: 2,
            select: function(event, ui) {
                const item = ui.item; let url = '';
                if (!item) return;
                try {
                    if (item.type === 'product') {
                        url = 'boutique/detail.php?id=' + (item.id || '') +
                              '&proprietaire=' + (item.boutique || '') +
                              '&boutique=' + encodeURIComponent(item.boutique || '') +
                              '&id=' + (item.id || '');
                    } else if (item.type === 'sub_category') { url = 'sub-category-details.php?id=' + item.id; }
                    else if (item.type === 'category') { url = 'category-details.php?id=' + item.id; }
                    else if (item.type === 'top_category') { url = 'top-category-details.php?id=' + item.id; }
                    else if (item.type === 'boutique') { url = 'boutique-details.php?id=' + item.id; }
                    if (url) window.location.href = url;
                    else console.error('URL non définie pour l\'élément sélectionné:', item);
                } catch (ex) { console.error('Erreur lors de la sélection autocomplete:', ex, item); }
            },
            focus: function(event, ui) { event.preventDefault(); }
        }).autocomplete("instance")._renderItem = function(ul, item) {
        var image;
        switch (item.type) {
            case 'product':
                image = item.image ? '<img src="boutique/admin_fin/assets/uploads//' + item.image + '" class="autocomplete-image">' : '';
                break;
            case 'sub_category':
                image = item.image ? '<img src="boutique/admin_fin/assets/uploads/sub_categories/' + item.image + '" class="autocomplete-image">' : '';
                break;
            case 'category':
                image = item.image ? '<img src="boutique/admin_fin/assets/uploads/image_mid_cat/' + item.image + '" class="autocomplete-image">' : '';
                break;
            case 'top_category':
                image = item.image ? '<img src="boutique/admin_fin/assets/uploads/' +item.label +'/' + item.image + '" class="autocomplete-image">' : '';
                break;
            case 'boutique':
                image = item.image ? '<img src="boutique/admin_fin/assets/uploads/logo/' +item.label +'/' + item.image + '" class="autocomplete-image">' : '';
                break;
            default:
                image = '';
        }

        var url;

         var url;
        

        if (item.type === 'product') {
             url = 'boutique/detail.php?id=' + (item.boutique_id || '') +
                  '&proprietaire=' + (item.id_proprietaire || '') +
                  '&boutique=' + encodeURIComponent(item.nom_boutique || '') +
                  '&id=' + (item.id || '');
        } else if (item.type === 'sub_category') {
            url = 'sub-category-details.php?id=' + item.id;
        } else if (item.type === 'category') {
            url = 'category-details.php?id=' + item.id;
        } else if (item.type === 'top_category') {
            url = 'top-category-details.php?id=' + item.id;
        } else if (item.type === 'boutique') {
            url = 'boutique-details.php?id=' + item.id;
        }

        // ensure item.label exists
        const label = item.label || item.value || '';
        return $("<li>").append("<div><a href='" + url + "'>" + image + "<span>" + label + "</span></a></div>").appendTo(ul);
    };
    }

    // If autocomplete is ready, init immediately; otherwise try to load jQuery UI dynamically
    if (typeof $.fn.autocomplete === 'function') {
        initAutocomplete();
    } else {
        console.warn('jQuery UI not present; attempting to load dynamically');
        // ensure CSS is present
        if (!document.querySelector('link[href*="jquery-ui"]')) {
            var link = document.createElement('link'); link.rel = 'stylesheet'; link.href = 'https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css'; document.head.appendChild(link);
        }
        $.getScript('https://code.jquery.com/ui/1.12.1/jquery-ui.min.js')
          .done(function(){ console.log('jQuery UI loaded dynamically'); initAutocomplete(); })
          .fail(function(){ console.error('Failed to load jQuery UI dynamically'); });
    }

});

    </script>
</body>
</html>
        
        <form id="searchForm" action="search-results.php" method="GET" class="header-search hs-expanded hs-round bg-white br-xs d-md-flex input-wrapper mr-4 ml-4">

          <input type="text" id="q" name="keyword" class="search-field form-control text-light border-no" placeholder="Que cherchez vous......">

          <button class="btn btn-search border-no" type="submit"><i class="w-icon-search"></i></button>
        </form>















































                        </div>
                        <div class="header-right ml-4">
                             <?php if ($is_logged_in): ?>
                            <a href="Suivire_ma_commande.php" class="d-xl-show"><i class="w-icon-map-marker"></i>Suivi de la commande</a>
                             <?php endif; ?>
                            <a href="Offres_du_jour.php"><i class="w-icon-sale"></i>Offres du jour</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>
        <!-- End of Header -->

         <?php  require('./gestion_erreur.php');?>