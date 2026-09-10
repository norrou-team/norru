 <?php
ob_start();
session_start();

include("style/admin/inc/config.php");
include("style/admin/inc/functions.php");
include("style/admin/inc/CSRF_Protect.php"); 
// Check if the customer is logged in or not
//$getid = intval($_GET['id']);
$get_boutique = ($_GET['boutique']);
$_SESSION['boutique'] = $_GET['boutique'];

$get_boutique_id = ($_GET['id']); 
$categorie_p = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE  nom_boutique = ?");
$categorie_p->execute(array($get_boutique));
$boutique_info = $categorie_p->fetch();
 if(isset($_SESSION['customer'])) {
//$getid = intval($_GET['id']);
 $isfollowingnot = $pdo->prepare("SELECT * FROM follow WHERE id_follower = ? AND id_following = ?" );  
 $isfollowingnot->execute(array($_SESSION['customer']['cust_id'],$getid));   
 $isfollowingnot= $isfollowingnot->rowCount();
}
?>

<?php
$statement = $pdo->prepare("SELECT * FROM tbl_settings WHERE nom_boutique='$get_boutique'");
$statement->execute();
$result = $statement->fetchAll(PDO::FETCH_ASSOC);
foreach ($result as $row)
{
    $cta_title = $row['cta_title'];
    $cta_content = $row['cta_content'];
    $cta_read_more_text = $row['cta_read_more_text'];
    $cta_read_more_url = $row['cta_read_more_url'];
    $cta_photo = $row['cta_photo'];
    $featured_product_title = $row['featured_product_title'];
    $featured_product_subtitle = $row['featured_product_subtitle'];
    $latest_product_title = $row['latest_product_title'];
    $latest_product_subtitle = $row['latest_product_subtitle'];
    $popular_product_title = $row['popular_product_title'];
    $popular_product_subtitle = $row['popular_product_subtitle'];
    $total_featured_product_home = $row['total_featured_product_home'];
    $total_latest_product_home = $row['total_latest_product_home'];
    $total_popular_product_home = $row['total_popular_product_home'];
    $home_service_on_off = $row['home_service_on_off'];
    $home_welcome_on_off = $row['home_welcome_on_off'];
    $home_featured_product_on_off = $row['home_featured_product_on_off'];
    $home_latest_product_on_off = $row['home_latest_product_on_off'];
    $home_popular_product_on_off = $row['home_popular_product_on_off'];

}
?>


<?php 
if(isset($_GET['action']) && $_GET['action']=="add"){
  $id=intval($_GET['id']);
  if(isset($_SESSION['panier'][$id])){
    $_SESSION['panier'][$id]['quantite']++;
  }else{
    $sql_ps="SELECT * FROM tbl_produits_boutique WHERE id={$id}";
    $query_ps=mysqli_query($con,$sql_ps);
    if(mysqli_num_rows($query_ps)!=0){
      $row_p=mysqli_fetch_array($query_ps);
      $_SESSION['panier'][$row_p['id']]=array("quantite" => 1, "prix" => $row_p['prixproduit']);
      header('location:index.php');
    }else{
      $message="l'identifiant du Produit ne pas valide";
    }
  }
}
//$pid=intval($_GET['pid']);
if(isset($_GET['pid']) && $_GET['action']=="favories" ){
  if(strlen($_SESSION['login'])==0)
    {   
header('location:index.php');
}
else
{
mysqli_query($con,"insert into favories(id_client,id_produit) values('".$_SESSION['id']."','$pid')");
echo "<script>alert('Produit ajouter dans vos  favories');</script>";
header('location:index.php');

}
}
require('partials/headers.php');

 ?>
















      
































      
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carousel avec Animations</title>
   <!-- <link href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
-->
<style>
        .intro-slider-container {
            position: relative;
            overflow: hidden;
        }

        .intro-slide {
            height: 500px;
            background-size: cover;
            background-position: center;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .slide_style_left {
            text-align: left;
            padding-left: 15%;
        }

        .slide_style_center {
            text-align: center;
        }

        .slide_style_right {
            text-align: right;
            padding-right: 15%;
        }

        .owl-nav button {
            background: transparent;
            border: none;
            font-size: 20px;
        }

        .owl-dots .owl-dot span {
            width: 10px;
            height: 10px;
            margin: 5px;
            background: #ccc;
            border-radius: 50%;
        }

        .owl-dots .owl-dot.active span {
            background: #333;
        }

        .intro-slider-container {
            position: relative;
            overflow: hidden;
        }




        .intro-slide {
            height: 500px;
            background-size: cover;
            background-position: center;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }




        .content {
            color: white;
            text-aligns: center;
            text-shadow: 2px 2px 5px rgba(0, 0, 0, 0.7);
        }

        .carousel-title {
            position: absolute;
            top: 10px;
            left: 15px;
            font-size: 24px;
            color: white;
            font-weight: bold;
            text-shadow: 2px 2px 5px rgba(0, 0, 0, 0.7);
        }


         /* Custom styling for the carousel dots (indicators) */
         .owl-dots {
            position: absolute;
            bottom: 20px; /* Position the dots near the bottom */
            width: 100%;
            display: flex;
            justify-content: center;
            z-index: 10;
        }

        .owl-dots .owl-dot {
            display: inline-block;
            margin: 0 5px;
            cursor: pointer;
        }

        .owl-dots .owl-dot img {
            width: 20px; /* Adjust size of image indicator */
            height: 20px;
            border-radius: 50%;
            transition: transform 0.3s ease;
        }

        .owl-dots .owl-dot.active img {
            transform: scale(1.2); /* Enlarge active image indicator */
        }

        .owl-dots .owl-dot:hover img {
            transform: scale(1.3); /* Hover effect for images */
        }

        .buttons a {
            display: inline-block;
            padding: 12px 30px;
            background-color: #ff5722;
            color: #fff;
            font-size: 16px;
            text-transform: uppercase;
            font-weight: bold;
            border-radius: 30px;
            text-decoration: none;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .buttons a:hover {
            background-color: #e64a19;
            color: #fff;
            border-color: #e64a19;
            transform: scale(1.05);
        }

        .buttons a:focus {
            outline: none;
            box-shadow: 0 0 10px rgba(255, 87, 34, 0.7);
        }

        .dot-image {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    object-fit: cover;
    margin: 5px;
    cursor: pointer;
    transition: transform 0.3s ease, border 0.3s ease;
}

.dot-image:hover {
    transform: scale(1.1);
}

.owl-dot.active .dot-image {
    border: 3px solid white;
    transform: scale(1.1);
}


    </style>
</head>
<body>
<!--<main class="main">
    <div class="intro-slider-container mb-5">
        <div class="intro-slider owl-carousel owl-theme owl-nav-inside owl-light">
            <?php
            $statement = $pdo->prepare("SELECT * FROM tbl_slider WHERE nom_boutique=?");
            $statement->execute([$get_boutique]);
            $result = $statement->fetchAll(PDO::FETCH_ASSOC);

            foreach ($result as $row): ?>
                <div class="intro-slide" style="background-image: url('admin_fin/assets/uploads/<?php echo $row['nom_boutique']; ?>/<?php echo $row['photo']; ?>');">
                    <div class="content <?php echo 'slide_style_' . strtolower($row['position']); ?>">
                        <h1 class="intro-title animate__animated" style="color: <?php echo $row['h1_color']; ?>;">
                            <?php echo $row['heading']; ?>
                        </h1>
                        <h3 class="intro-subtitle animate__animated" style="color: <?php echo $row['h3_color']; ?>;">
                            <?php echo nl2br($row['content']); ?>
                        </h3>
                        <?php if (!empty($row['button_url']) && !empty($row['button_text'])): ?>
                            <div class="buttons">
                                <a href="<?php echo $row['button_url']; ?>" 
                                   class="btn btn-primary btn-round animate__animated" 
                                   style="background-color: <?php echo $row['button_color']; ?>; 
                                          border-color: <?php echo $row['button_color']; ?>;">
                                    <?php echo $row['button_text']; ?> <i class="icon-long-arrow-right"></i>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <span class="slider-loader"></span>
    </div>
</main>-->

<main class="main"> 
    <div class="intro-slider-container mb-5">
        <div class="intro-slider owl-carousel owl-theme owl-nav-inside owl-light" id="animated-carousel">
            <?php
            // Récupérer les données des sliders pour la boutique spécifique
            $statement = $pdo->prepare("SELECT * FROM tbl_slider WHERE nom_boutique=?");
            $statement->execute([$get_boutique]);
            $result = $statement->fetchAll(PDO::FETCH_ASSOC);

            // Préparer les chemins des images pour les indicateurs
            $imagePaths = [];
            foreach ($result as $row):
             $imagePaths[] = "admin_fin/assets/uploads/" . $row['nom_boutique'] . "/" . $row['photo'];
           
           ?>
                <div class="intro-slide" style="background-image: url('<?php echo $imagePaths[count($imagePaths) - 1]; ?>');">
                    <div class="content <?php echo 'slide_style_' . strtolower($row['position']); ?>">
                        <h1 class="intro-title animate__animated" style="color: <?php echo $row['h1_color']; ?>;">
                            <?php echo $row['heading']; ?>
                        </h1>
                        <h3 class="intro-subtitle animate__animated" style="color: <?php echo $row['h3_color']; ?>;">
                            <?php echo nl2br($row['content']); ?>
                        </h3>
                        <?php if (!empty($row['button_url']) && !empty($row['button_text'])): ?>
                            <div class="buttons">
                                <a href="<?php echo $row['button_url']; ?>" 
                                   class="btn btn-primary btn-round animate__animated" 
                                   style="background-color: <?php echo $row['button_color']; ?>; 
                                          border-color: <?php echo $row['button_color']; ?>;">
                                    <?php echo $row['button_text']; ?> <i class="icon-long-arrow-right"></i>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <span class="slider-loader"></span>
    </div>
</main>


<!--<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"></script>-->
<script>
    $(document).ready(function () {
        const owl = $('.owl-carousel');

        owl.owlCarousel({
            items: 1,
            loop: true,
            margin: 10,
            autoplay: true,
            autoplayTimeout: 5000,
            autoplayHoverPause: true,
            animateOut: 'fadeOut',
            animateIn: 'fadeIn',
            dots: true,
            nav: true,
            navText: ['<i class="icon-angle-left"></i>', '<i class="icon-angle-right"></i>']
        });

        // Animation lors du changement de slide
        owl.on('changed.owl.carousel', function (event) {
            const currentItem = $(event.target).find(".owl-item").eq(event.item.index).find(".content");

            // Ajouter des classes d'animation
            currentItem.find('.intro-title').addClass('animate__fadeInDown').one('animationend', function () {
                $(this).removeClass('animate__fadeInDown');
            });

            currentItem.find('.intro-subtitle').addClass('animate__fadeInUp').one('animationend', function () {
                $(this).removeClass('animate__fadeInUp');
            });

            currentItem.find('.button a').addClass('animate__fadeInRight').one('animationend', function () {
                $(this).removeClass('animate__fadeInRight');
            });
        });
    });
</script>
</body>
</html>
<style>


</style>

<!--

<style>
        .intro-slider-container {
            position: relative;
            overflow: hidden;
        }

        .intro-slide {
            height: 500px;
            background-size: cover;
            background-position: center;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .content {
            color: white;
            text-align: center;
            text-shadow: 2px 2px 5px rgba(0, 0, 0, 0.7);
        }

        .carousel-title {
            position: absolute;
            top: 10px;
            left: 15px;
            font-size: 24px;
            color: white;
            font-weight: bold;
            text-shadow: 2px 2px 5px rgba(0, 0, 0, 0.7);
        }

        /* Custom styling for the carousel dots (indicators) */
        .owl-dots {
            position: absolute;
            bottom: 20px; /* Position the dots near the bottom */
            width: 100%;
            display: flex;
            justify-content: center;
            z-index: 10;
        }

        .owl-dots .owl-dot {
            display: inline-block;
            margin: 0 5px;
            cursor: pointer;
        }

        .owl-dots .owl-dot img {
            width: 20px; /* Adjust size of image indicator */
            height: 20px;
            border-radius: 50%;
            transition: transform 0.3s ease;
        }

        .owl-dots .owl-dot.active img {
            transform: scale(1.2); /* Enlarge active image indicator */
        }

        .owl-dots .owl-dot:hover img {
            transform: scale(1.3); /* Hover effect for images */
        }

        .button a {
            display: inline-block;
            padding: 12px 30px;
            background-color: #ff5722;
            color: #fff;
            font-size: 16px;
            text-transform: uppercase;
            font-weight: bold;
            border-radius: 30px;
            text-decoration: none;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .button a:hover {
            background-color: #e64a19;
            color: #fff;
            border-color: #e64a19;
            transform: scale(1.05);
        }

        .button a:focus {
            outline: none;
            box-shadow: 0 0 10px rgba(255, 87, 34, 0.7);
        }
    </style>-->









<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carousel avec Animations et PHP</title>


    <link href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.theme.default.min.css" rel="stylesheet">

    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">

   
</head>
<body>
<!--<div class="intro-slider-container">
    <div class="intro-slider owl-carousel owl-theme" id="animated-carousel">
        <?php
            // Assuming PDO connection ($pdo) is already set up
            $statement = $pdo->prepare("SELECT * FROM tbl_slider WHERE nom_boutique=?");
            $statement->execute([$get_boutique]);
            $result = $statement->fetchAll(PDO::FETCH_ASSOC);

            foreach ($result as $row):
        ?>
            <div class="intro-slide" style="background-image: url('admin_fin/assets/uploads/<?php echo $row['nom_boutique']; ?>/<?php echo $row['photo']; ?>');">
                <div class="content animate__animated <?php echo 'slide_style_' . strtolower($row['position']); ?>" data-animation="animate__fadeIn">
                    <h1 class="intro-title" style="color: <?php echo $row['h1_color']; ?>;">
                        <?php echo $row['heading']; ?>
                    </h1>
                    <h3 class="intro-subtitle" style="color: <?php echo $row['h3_color']; ?>;">
                        <?php echo nl2br($row['content']); ?>
                    </h3>
                    <?php if (!empty($row['button_url']) && !empty($row['button_text'])): ?>
                        <div class="button">
                            <a href="<?php echo $row['button_url']; ?>" 
                               class="btn btn-primary btn-round" 
                               style="background-color: <?php echo $row['button_color']; ?>; 
                                      border-color: <?php echo $row['button_color']; ?>;">
                                <?php echo $row['button_text']; ?> <i class="icon-long-arrow-right"></i>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="carousel-title">Carousel Slide</div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
                    -->


<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>


<script src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js"></script>

<script>
    $(document).ready(function () {
        // Récupération des chemins des images pour les indicateurs
        let imagePaths = <?php echo json_encode($imagePaths); ?>;

        // Initialisation du carousel Owl
        $('#animated-carousel').owlCarousel({
            items: 1,
            loop: true,
            margin: 10,
            autoplay: true,
            autoplayTimeout: 5000,
            autoplayHoverPause: true,
            dots: true,
            nav: true,
            navText: ['<i class="icon-angle-left"></i>', '<i class="icon-angle-right"></i>'],
            animateIn: 'animate__fadeIn',
            animateOut: 'animate__fadeOut',
            onTranslate: function () {
                $('.animate__animated').removeClass('animate__fadeIn animate__fadeOut');
            },
            onTranslated: function () {
                let current = $('.owl-item.active .content');
                let animation = current.data('animation');
                current.addClass(animation);
            }
        });

        // Remplacement des points par des images
        $('.owl-dots .owl-dot').each(function(index) {
            if (imagePaths[index]) {
                $(this).html('<img src="' + imagePaths[index] + '" alt="Slide ' + (index + 1) + '" class="dot-image">');
            }
        });

        // Ajout de l'animation sur le premier slide au chargement initial
        $('.owl-item.active .content').addClass('animate__fadeIn');
    });
</script>







<!--<script>
    $(document).ready(function () {
        // Récupération des chemins des images pour les indicateurs
        let imagePaths = <?php echo json_encode($imagePaths); ?>;

        // Initialisation du carousel Owl
        $('#animated-carousel').owlCarousel({
            items: 1,
            loop: true,
            margin: 10,
            autoplay: true,
            autoplayTimeout: 5000,
            autoplayHoverPause: true,
            dots: true,
            nav: true,
            navText: ['<i class="icon-angle-left"></i>', '<i class="icon-angle-right"></i>'],
            animateIn: 'animate__fadeIn',
            animateOut: 'animate__fadeOut',
            onTranslate: function () {
                $('.animate__animated').removeClass('animate__fadeIn animate__fadeOut');
            },
            onTranslated: function () {
                let current = $('.owl-item.active .content');
                let animation = current.data('animation');
                current.addClass(animation);
            }
        });

        // Remplacement des points par des images
        $('.owl-dots .owl-dot').each(function(index) {
            if (imagePaths[index]) {
                $(this).html('<img src="' + imagePaths[index] + '" alt="Slide ' + (index + 1) + '" class="dot-image">');
            }
        });

        // Ajout de l'animation sur le premier slide au chargement initial
        $('.owl-item.active .content').addClass('animate__fadeIn');
    });
</script>-->

<!--<script>
    $(document).ready(function () {
        $('#animated-carousel').owlCarousel({
            items: 1,
            loop: true,
            margin: 10,
            autoplay: true,
            autoplayTimeout: 5000,
            autoplayHoverPause: true,
            dots: true,
            nav: true,
            navText: ['<i class="icon-angle-left"></i>', '<i class="icon-angle-right"></i>'],
            animateIn: 'animate__fadeIn',
            animateOut: 'animate__fadeOut',
            onTranslate: function () {
                $('.animate__animated').removeClass('animate__fadeIn animate__fadeOut');
            },
            onTranslated: function () {
                let current = $('.owl-item.active .content');
                let animation = current.data('animation');
                current.addClass(animation);
            }
        });

        // Replace default dots with image indicators
        $('.owl-dots .owl-dot').each(function(index) {
            $(this).html('<img src="path/to/your/image' + (index + 1) + '.jpg" >');
        });

        // Applique l'animation au premier slide lors du chargement initial
        $('.owl-item.active .content').addClass('animate__fadeIn');
    });
</script>-->
























































































  <main>

    <!--
      - BANNER
    -->

   



    <!--
      - CATEGORY
    -->

   
<style type="text/css">
    .product-container{
        margin-top: 30px;
    }
    .sidebar-category{
        margin-top: 30px;
    }
    .has-scrollbars{
        margin-top:30px;
    }
    
</style>




    <!--
      - PRODUCT
    -->

    <div class="product-container">



      <div class="container">





        <!--
          - SIDEBAR
        -->

        <div class="sidebar  has-scrollbar" data-mobile-menu>





          <div class="sidebar-category">

            <div class="sidebar-top">
              <h2 class="sidebar-title">Category</h2>

              <button class="sidebar-close-btn" data-mobile-menu-close-btn>
                <ion-icon name="close-outline"></ion-icon>
              </button>
            </div>

            <ul class="sidebar-menu-category-list">

              <li class="sidebar-menu-category">

                <button class="sidebar-accordion-menu" data-accordion-btn>

                  <div class="menu-title-flex">
                    <img src="./assets/images/icons/dress.svg" alt="clothes" width="20" height="20"
                      class="menu-title-img">

                    <p class="menu-title">Clothes</p>
                  </div>

                  <div>
                    <ion-icon name="add-outline" class="add-icon"></ion-icon>
                    <ion-icon name="remove-outline" class="remove-icon"></ion-icon>
                  </div>

                </button>

                <ul class="sidebar-submenu-category-list" data-accordion>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">Shirt</p>
                      <data value="300" class="stock" title="Available Stock">300</data>
                    </a>
                  </li>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">shorts & jeans</p>
                      <data value="60" class="stock" title="Available Stock">60</data>
                    </a>
                  </li>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">jacket</p>
                      <data value="50" class="stock" title="Available Stock">50</data>
                    </a>
                  </li>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">dress & frock</p>
                      <data value="87" class="stock" title="Available Stock">87</data>
                    </a>
                  </li>

                </ul>

              </li>

              <li class="sidebar-menu-category">

                <button class="sidebar-accordion-menu" data-accordion-btn>

                  <div class="menu-title-flex">
                    <img src="./assets/images/icons/shoes.svg" alt="footwear" class="menu-title-img" width="20"
                      height="20">

                    <p class="menu-title">Footwear</p>
                  </div>

                  <div>
                    <ion-icon name="add-outline" class="add-icon"></ion-icon>
                    <ion-icon name="remove-outline" class="remove-icon"></ion-icon>
                  </div>

                </button>

                <ul class="sidebar-submenu-category-list" data-accordion>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">Sports</p>
                      <data value="45" class="stock" title="Available Stock">45</data>
                    </a>
                  </li>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">Formal</p>
                      <data value="75" class="stock" title="Available Stock">75</data>
                    </a>
                  </li>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">Casual</p>
                      <data value="35" class="stock" title="Available Stock">35</data>
                    </a>
                  </li>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">Safety Shoes</p>
                      <data value="26" class="stock" title="Available Stock">26</data>
                    </a>
                  </li>

                </ul>

              </li>

              <li class="sidebar-menu-category">

                <button class="sidebar-accordion-menu" data-accordion-btn>

                  <div class="menu-title-flex">
                    <img src="./assets/images/icons/jewelry.svg" alt="clothes" class="menu-title-img" width="20"
                      height="20">

                    <p class="menu-title">Jewelry</p>
                  </div>

                  <div>
                    <ion-icon name="add-outline" class="add-icon"></ion-icon>
                    <ion-icon name="remove-outline" class="remove-icon"></ion-icon>
                  </div>

                </button>

                <ul class="sidebar-submenu-category-list" data-accordion>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">Earrings</p>
                      <data value="46" class="stock" title="Available Stock">46</data>
                    </a>
                  </li>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">Couple Rings</p>
                      <data value="73" class="stock" title="Available Stock">73</data>
                    </a>
                  </li>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">Necklace</p>
                      <data value="61" class="stock" title="Available Stock">61</data>
                    </a>
                  </li>

                </ul>

              </li>

              <li class="sidebar-menu-category">

                <button class="sidebar-accordion-menu" data-accordion-btn>

                  <div class="menu-title-flex">
                    <img src="./assets/images/icons/perfume.svg" alt="perfume" class="menu-title-img" width="20"
                      height="20">

                    <p class="menu-title">Perfume</p>
                  </div>

                  <div>
                    <ion-icon name="add-outline" class="add-icon"></ion-icon>
                    <ion-icon name="remove-outline" class="remove-icon"></ion-icon>
                  </div>

                </button>

                <ul class="sidebar-submenu-category-list" data-accordion>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">Clothes Perfume</p>
                      <data value="12" class="stock" title="Available Stock">12 pcs</data>
                    </a>
                  </li>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">Deodorant</p>
                      <data value="60" class="stock" title="Available Stock">60 pcs</data>
                    </a>
                  </li>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">jacket</p>
                      <data value="50" class="stock" title="Available Stock">50 pcs</data>
                    </a>
                  </li>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">dress & frock</p>
                      <data value="87" class="stock" title="Available Stock">87 pcs</data>
                    </a>
                  </li>

                </ul>

              </li>

              <li class="sidebar-menu-category">

                <button class="sidebar-accordion-menu" data-accordion-btn>

                  <div class="menu-title-flex">
                    <img src="./assets/images/icons/cosmetics.svg" alt="cosmetics" class="menu-title-img" width="20"
                      height="20">

                    <p class="menu-title">Cosmetics</p>
                  </div>

                  <div>
                    <ion-icon name="add-outline" class="add-icon"></ion-icon>
                    <ion-icon name="remove-outline" class="remove-icon"></ion-icon>
                  </div>

                </button>

                <ul class="sidebar-submenu-category-list" data-accordion>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">Shampoo</p>
                      <data value="68" class="stock" title="Available Stock">68</data>
                    </a>
                  </li>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">Sunscreen</p>
                      <data value="46" class="stock" title="Available Stock">46</data>
                    </a>
                  </li>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">Body Wash</p>
                      <data value="79" class="stock" title="Available Stock">79</data>
                    </a>
                  </li>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">Makeup Kit</p>
                      <data value="23" class="stock" title="Available Stock">23</data>
                    </a>
                  </li>

                </ul>

              </li>

              <li class="sidebar-menu-category">

                <button class="sidebar-accordion-menu" data-accordion-btn>

                  <div class="menu-title-flex">
                    <img src="./assets/images/icons/glasses.svg" alt="glasses" class="menu-title-img" width="20"
                      height="20">

                    <p class="menu-title">Glasses</p>
                  </div>

                  <div>
                    <ion-icon name="add-outline" class="add-icon"></ion-icon>
                    <ion-icon name="remove-outline" class="remove-icon"></ion-icon>
                  </div>

                </button>

                <ul class="sidebar-submenu-category-list" data-accordion>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">Sunglasses</p>
                      <data value="50" class="stock" title="Available Stock">50</data>
                    </a>
                  </li>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">Lenses</p>
                      <data value="48" class="stock" title="Available Stock">48</data>
                    </a>
                  </li>

                </ul>

              </li>

              <li class="sidebar-menu-category">

                <button class="sidebar-accordion-menu" data-accordion-btn>

                  <div class="menu-title-flex">
                    <img src="./assets/images/icons/bag.svg" alt="bags" class="menu-title-img" width="20" height="20">

                    <p class="menu-title">Bags</p>
                  </div>

                  <div>
                    <ion-icon name="add-outline" class="add-icon"></ion-icon>
                    <ion-icon name="remove-outline" class="remove-icon"></ion-icon>
                  </div>

                </button>

                <ul class="sidebar-submenu-category-list" data-accordion>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">Shopping Bag</p>
                      <data value="62" class="stock" title="Available Stock">62</data>
                    </a>
                  </li>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">Gym Backpack</p>
                      <data value="35" class="stock" title="Available Stock">35</data>
                    </a>
                  </li>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">Purse</p>
                      <data value="80" class="stock" title="Available Stock">80</data>
                    </a>
                  </li>

                  <li class="sidebar-submenu-category">
                    <a href="#" class="sidebar-submenu-title">
                      <p class="product-name">Wallet</p>
                      <data value="75" class="stock" title="Available Stock">75</data>
                    </a>
                  </li>

                </ul>

              </li>

            </ul>

          </div>




    

          <div class="product-showcase">

            <h3 class="showcase-heading">best sellers</h3>

            <div class="showcase-wrapper">

              <div class="showcase-container">

                <div class="showcase">

                  <a href="#" class="showcase-img-box">
                    <img src="./assets/images/products/1.jpg" alt="baby fabric shoes" width="75" height="75"
                      class="showcase-img">
                  </a>

                  <div class="showcase-content">

                    <a href="#">
                      <h4 class="showcase-title">baby fabric shoes</h4>
                    </a>

                    <div class="showcase-rating">
                      <ion-icon name="star"></ion-icon>
                      <ion-icon name="star"></ion-icon>
                      <ion-icon name="star"></ion-icon>
                      <ion-icon name="star"></ion-icon>
                      <ion-icon name="star"></ion-icon>
                    </div>

                    <div class="price-box">
                      <del>$5.00</del>
                      <p class="price">$4.00</p>
                    </div>

                  </div>

                </div>

                <div class="showcase">

                  <a href="#" class="showcase-img-box">
                    <img src="./assets/images/products/2.jpg" alt="men's hoodies t-shirt" class="showcase-img"
                      width="75" height="75">
                  </a>

                  <div class="showcase-content">

                    <a href="#">
                      <h4 class="showcase-title">men's hoodies t-shirt</h4>
                    </a>
                    <div class="showcase-rating">
                      <ion-icon name="star"></ion-icon>
                      <ion-icon name="star"></ion-icon>
                      <ion-icon name="star"></ion-icon>
                      <ion-icon name="star"></ion-icon>
                      <ion-icon name="star-half-outline"></ion-icon>
                    </div>

                    <div class="price-box">
                      <del>$17.00</del>
                      <p class="price">$7.00</p>
                    </div>

                  </div>

                </div>

                <div class="showcase">

                  <a href="#" class="showcase-img-box">
                    <img src="./assets/images/products/3.jpg" alt="girls t-shirt" class="showcase-img" width="75"
                      height="75">
                  </a>

                  <div class="showcase-content">

                    <a href="#">
                      <h4 class="showcase-title">girls t-shirt</h4>
                    </a>
                    <div class="showcase-rating">
                      <ion-icon name="star"></ion-icon>
                      <ion-icon name="star"></ion-icon>
                      <ion-icon name="star"></ion-icon>
                      <ion-icon name="star"></ion-icon>
                      <ion-icon name="star-half-outline"></ion-icon>
                    </div>

                    <div class="price-box">
                      <del>$5.00</del>
                      <p class="price">$3.00</p>
                    </div>

                  </div>

                </div>

                <div class="showcase">

                  <a href="#" class="showcase-img-box">
                    <img src="./assets/images/products/4.jpg" alt="woolen hat for men" class="showcase-img" width="75"
                      height="75">
                  </a>

                  <div class="showcase-content">

                    <a href="#">
                      <h4 class="showcase-title">woolen hat for men</h4>
                    </a>
                    <div class="showcase-rating">
                      <ion-icon name="star"></ion-icon>
                      <ion-icon name="star"></ion-icon>
                      <ion-icon name="star"></ion-icon>
                      <ion-icon name="star"></ion-icon>
                      <ion-icon name="star"></ion-icon>
                    </div>

                    <div class="price-box">
                      <del>$15.00</del>
                      <p class="price">$12.00</p>
                    </div>

                  </div>

                </div>

              </div>

            </div>

          </div>

        </div>



        <div class="product-box">

          <!--
            - PRODUCT MINIMAL
          -->


          <!--
            - PRODUCT GRID
          -->

          <div class="product-main">


            <!-- Breadcrumbs -->
<div class="breadcrumbs" style="margin-bottom:20px;">
    <div class="containers">
      <div class="row">
        <div class="col-xs-12">

      <ul class="breadcrumb">
  <li><a href="index.php">Accueil</a></li>
  <li><a href="#">Vos produit</a></li>
    <li><a href="#">(33) En stock</a></li>
</ul>
        </div>
      </div>
    </div>
  </div>
  <!-- Breadcrumbs End --> 

            <div class="product-grid">

              <div class="showcase">

                <div class="showcase-banner">

                  <img src="./assets/images/products/jacket-3.jpg" alt="Mens Winter Leathers Jackets" width="300" class="product-img default">
                  <img src="./assets/images/products/jacket-4.jpg" alt="Mens Winter Leathers Jackets" width="300" class="product-img hover">

                  <p class="showcase-badge">15%</p>

                  <div class="showcase-actions">

                   <a href=""> <button class="btn-action">
                      <ion-icon name="heart-outline"></ion-icon>
                    </button></a>

                    <button class="btn-action">
                      <ion-icon name="eye-outline"></ion-icon>
                    </button>

                    <button class="btn-action">
                      <ion-icon name="repeat-outline"></ion-icon>
                    </button>

                    <button class="btn-action">
                      <ion-icon name="bag-add-outline"></ion-icon>
                    </button>

                  </div>

                </div>

                <div class="showcase-content">

                  <a href="detail.php?id=2&proprietaire=10&boutique=@toteka&id=126" class="showcase-category">jacket</a>

                  <a href="detail.php?id=2&proprietaire=10&boutique=@toteka&id=126">
                    <h3 class="showcase-title">Mens Winter Leathers Jackets</h3>
                  </a>

                  <div class="showcase-rating">
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star-outline"></ion-icon>
                    <ion-icon name="star-outline"></ion-icon>
                  </div>

                  <div class="price-box">
                    <p class="price">$48.00</p>
                    <del>$75.00</del>
                  </div>

                </div>

              </div>

              <div class="showcase">
              
                <div class="showcase-banner">
                  <img src="./assets/images/products/shirt-1.jpg" alt="Pure Garment Dyed Cotton Shirt" class="product-img default"
                    width="300">
                  <img src="./assets/images/products/shirt-2.jpg" alt="Pure Garment Dyed Cotton Shirt" class="product-img hover"
                    width="300">
              
                  <p class="showcase-badge angle black">sale</p>
              
                  <div class="showcase-actions">
                    <button class="btn-action">
                      <ion-icon name="heart-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="eye-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="repeat-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="bag-add-outline"></ion-icon>
                    </button>
                  </div>
                </div>
              
                <div class="showcase-content">
                  <a href="#" class="showcase-category">shirt</a>
              
                  <h3>
                    <a href="#" class="showcase-title">Pure Garment Dyed Cotton Shirt</a>
                  </h3>
              
                  <div class="showcase-rating">
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star-outline"></ion-icon>
                    <ion-icon name="star-outline"></ion-icon>
                  </div>
              
                  <div class="price-box">
                    <p class="price">$45.00</p>
                    <del>$56.00</del>
                  </div>
              
                </div>
              
              </div>

              <div class="showcase">
              
                <div class="showcase-banner">
                  <img src="./assets/images/products/jacket-5.jpg" alt="MEN Yarn Fleece Full-Zip Jacket" class="product-img default"
                    width="300">
                  <img src="./assets/images/products/jacket-6.jpg" alt="MEN Yarn Fleece Full-Zip Jacket" class="product-img hover"
                    width="300">
              
                  <div class="showcase-actions">
                    <button class="btn-action">
                      <ion-icon name="heart-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="eye-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="repeat-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="bag-add-outline"></ion-icon>
                    </button>
                  </div>
                </div>
              
                <div class="showcase-content">
                  <a href="#" class="showcase-category">Jacket</a>
              
                  <h3>
                    <a href="#" class="showcase-title">MEN Yarn Fleece Full-Zip Jacket</a>
                  </h3>
              
                  <div class="showcase-rating">
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star-outline"></ion-icon>
                    <ion-icon name="star-outline"></ion-icon>
                  </div>
              
                  <div class="price-box">
                    <p class="price">$58.00</p>
                    <del>$65.00</del>
                  </div>
              
                </div>
              
              </div>

              <div class="showcase">
              
                <div class="showcase-banner">
                  <img src="./assets/images/products/clothes-3.jpg" alt="Black Floral Wrap Midi Skirt" class="product-img default"
                    width="300">
                  <img src="./assets/images/products/clothes-4.jpg" alt="Black Floral Wrap Midi Skirt" class="product-img hover"
                    width="300">
              
                  <p class="showcase-badge angle pink">new</p>
              
                  <div class="showcase-actions">
                    <button class="btn-action">
                      <ion-icon name="heart-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="eye-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="repeat-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="bag-add-outline"></ion-icon>
                    </button>
                  </div>
                </div>
              
                <div class="showcase-content">
                  <a href="#" class="showcase-category">skirt</a>
              
                  <h3>
                    <a href="#" class="showcase-title">Black Floral Wrap Midi Skirt</a>
                  </h3>
              
                  <div class="showcase-rating">
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                  </div>
              
                  <div class="price-box">
                    <p class="price">$25.00</p>
                    <del>$35.00</del>
                  </div>
              
                </div>
              
              </div>

              <div class="showcase">
              
                <div class="showcase-banner">
                  <img src="./assets/images/products/shoe-2.jpg" alt="Casual Men's Brown shoes" class="product-img default"
                    width="300">
                  <img src="./assets/images/products/shoe-2_1.jpg" alt="Casual Men's Brown shoes" class="product-img hover"
                    width="300">
              
                  <div class="showcase-actions">
                    <button class="btn-action">
                      <ion-icon name="heart-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="eye-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="repeat-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="bag-add-outline"></ion-icon>
                    </button>
                  </div>
                </div>
              
                <div class="showcase-content">
                  <a href="#" class="showcase-category">casual</a>
              
                  <h3>
                    <a href="#" class="showcase-title">Casual Men's Brown shoes</a>
                  </h3>
              
                  <div class="showcase-rating">
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                  </div>
              
                  <div class="price-box">
                    <p class="price">$99.00</p>
                    <del>$105.00</del>
                  </div>
              
                </div>
              
              </div>

              <div class="showcase">
              
                <div class="showcase-banner">
                  <img src="./assets/images/products/watch-3.jpg" alt="Pocket Watch Leather Pouch" class="product-img default"
                    width="300">
                  <img src="./assets/images/products/watch-4.jpg" alt="Pocket Watch Leather Pouch" class="product-img hover"
                    width="300">
              
                  <p class="showcase-badge angle black">sale</p>
              
                  <div class="showcase-actions">
                    <button class="btn-action">
                      <ion-icon name="heart-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="eye-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="repeat-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="bag-add-outline"></ion-icon>
                    </button>
                  </div>
                </div>
              
                <div class="showcase-content">
                  <a href="#" class="showcase-category">watches</a>
              
                  <h3>
                    <a href="#" class="showcase-title">Pocket Watch Leather Pouch</a>
                  </h3>
              
                  <div class="showcase-rating">
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star-outline"></ion-icon>
                    <ion-icon name="star-outline"></ion-icon>
                  </div>
              
                  <div class="price-box">
                    <p class="price">$150.00</p>
                    <del>$170.00</del>
                  </div>
              
                </div>
              
              </div>

              <div class="showcase">
              
                <div class="showcase-banner">
                  <img src="./assets/images/products/watch-1.jpg" alt="Smart watche Vital Plus" class="product-img default"
                    width="300">
                  <img src="./assets/images/products/watch-2.jpg" alt="Smart watche Vital Plus" class="product-img hover" width="300">
              
                  <div class="showcase-actions">
                    <button class="btn-action">
                      <ion-icon name="heart-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="eye-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="repeat-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="bag-add-outline"></ion-icon>
                    </button>
                  </div>
                </div>
              
                <div class="showcase-content">
                  <a href="#" class="showcase-category">watches</a>
              
                  <h3>
                    <a href="#" class="showcase-title">Smart watche Vital Plus</a>
                  </h3>
              
                  <div class="showcase-rating">
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star-outline"></ion-icon>
                  </div>
              
                  <div class="price-box">
                    <p class="price">$100.00</p>
                    <del>$120.00</del>
                  </div>
              
                </div>
              
              </div>

              <div class="showcase">
              
                <div class="showcase-banner">
                  <img src="./assets/images/products/party-wear-1.jpg" alt="Womens Party Wear Shoes" class="product-img default"
                    width="300">
                  <img src="./assets/images/products/party-wear-2.jpg" alt="Womens Party Wear Shoes" class="product-img hover"
                    width="300">
              
                  <p class="showcase-badge angle black">sale</p>
              
                  <div class="showcase-actions">
                    <button class="btn-action">
                      <ion-icon name="heart-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="eye-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="repeat-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="bag-add-outline"></ion-icon>
                    </button>
                  </div>
                </div>
              
                <div class="showcase-content">
                  <a href="#" class="showcase-category">party wear</a>
              
                  <h3>
                    <a href="#" class="showcase-title">Womens Party Wear Shoes</a>
                  </h3>
              
                  <div class="showcase-rating">
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star-outline"></ion-icon>
                    <ion-icon name="star-outline"></ion-icon>
                  </div>
              
                  <div class="price-box">
                    <p class="price">$25.00</p>
                    <del>$30.00</del>
                  </div>
              
                </div>
              
              </div>

              <div class="showcase">
              
                <div class="showcase-banner">
                  <img src="./assets/images/products/jacket-1.jpg" alt="Mens Winter Leathers Jackets" class="product-img default"
                    width="300">
                  <img src="./assets/images/products/jacket-2.jpg" alt="Mens Winter Leathers Jackets" class="product-img hover"
                    width="300">
              
                  <div class="showcase-actions">
                    <button class="btn-action">
                      <ion-icon name="heart-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="eye-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="repeat-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="bag-add-outline"></ion-icon>
                    </button>
                  </div>
                </div>
              
                <div class="showcase-content">
                  <a href="#" class="showcase-category">jacket</a>
              
                  <h3>
                    <a href="#" class="showcase-title">Mens Winter Leathers Jackets</a>
                  </h3>
              
                  <div class="showcase-rating">
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star-outline"></ion-icon>
                  </div>
              
                  <div class="price-box">
                    <p class="price">$32.00</p>
                    <del>$45.00</del>
                  </div>
              
                </div>
              
              </div>

              <div class="showcase">
              
                <div class="showcase-banner">
                  <img src="./assets/images/products/sports-2.jpg" alt="Trekking & Running Shoes - black" class="product-img default"
                    width="300">
                  <img src="./assets/images/products/sports-4.jpg" alt="Trekking & Running Shoes - black" class="product-img hover"
                    width="300">
              
                  <p class="showcase-badge angle black">sale</p>
              
                  <div class="showcase-actions">
                    <button class="btn-action">
                      <ion-icon name="heart-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="eye-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="repeat-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="bag-add-outline"></ion-icon>
                    </button>
                  </div>
                </div>
              
                <div class="showcase-content">
                  <a href="#" class="showcase-category">sports</a>
              
                  <h3>
                    <a href="#" class="showcase-title">Trekking & Running Shoes - black</a>
                  </h3>
              
                  <div class="showcase-rating">
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star-outline"></ion-icon>
                    <ion-icon name="star-outline"></ion-icon>
                  </div>
              
                  <div class="price-box">
                    <p class="price">$58.00</p>
                    <del>$64.00</del>
                  </div>
              
                </div>
              
              </div>

              <div class="showcase">
              
                <div class="showcase-banner">
                  <img src="./assets/images/products/shoe-1.jpg" alt="Men's Leather Formal Wear shoes" class="product-img default"
                    width="300">
                  <img src="./assets/images/products/shoe-1_1.jpg" alt="Men's Leather Formal Wear shoes" class="product-img hover"
                    width="300">
              
                  <div class="showcase-actions">
                    <button class="btn-action">
                      <ion-icon name="heart-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="eye-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="repeat-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="bag-add-outline"></ion-icon>
                    </button>
                  </div>
                </div>
              
                <div class="showcase-content">
                  <a href="#" class="showcase-category">formal</a>
              
                  <h3>
                    <a href="#" class="showcase-title">Men's Leather Formal Wear shoes</a>
                  </h3>
              
                  <div class="showcase-rating">
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star-outline"></ion-icon>
                  </div>
              
                  <div class="price-box">
                    <p class="price">$50.00</p>
                    <del>$65.00</del>
                  </div>
              
                </div>
              
              </div>

              <div class="showcase">
              
                <div class="showcase-banner">
                  <img src="./assets/images/products/shorts-1.jpg" alt="Better Basics French Terry Sweatshorts"
                    class="product-img default" width="300">
                  <img src="./assets/images/products/shorts-2.jpg" alt="Better Basics French Terry Sweatshorts"
                    class="product-img hover" width="300">
              
                  <p class="showcase-badge angle black">sale</p>
              
                  <div class="showcase-actions">
                    <button class="btn-action">
                      <ion-icon name="heart-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="eye-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="repeat-outline"></ion-icon>
                    </button>
              
                    <button class="btn-action">
                      <ion-icon name="bag-add-outline"></ion-icon>
                    </button>
                  </div>
                </div>
              
                <div class="showcase-content">
                  <a href="#" class="showcase-category">shorts</a>
              
                  <h3>
                    <a href="#" class="showcase-title">Better Basics French Terry Sweatshorts</a>
                  </h3>
              
                  <div class="showcase-rating">
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star"></ion-icon>
                    <ion-icon name="star-outline"></ion-icon>
                    <ion-icon name="star-outline"></ion-icon>
                  </div>
              
                  <div class="price-box">
                    <p class="price">$78.00</p>
                    <del>$85.00</del>
                  </div>
              
                </div>
              
              </div>

            </div>

          </div>

        </div>

      </div>

    </div>





    <!--
      - TESTIMONIALS, CTA & SERVICE
    -->

    <div>
















  

    </div>





    <!--
      - BLOG
    -->

  </main>



























<article class="col-main container">
    <div class="page-title">
        <h1>Produits Fars</h1>
    </div>
    <div class="toolbar">
        <!-- Sort By -->
        <div id="sort-by">
            <label class="left">Trier par: </label>
            <ul>
                <li><a href="#" class="sort-option" data-sort="name">Nom<span class="right-arrow"></span></a>
                    <ul>
                        <li><a href="#" class="sort-option" data-sort="price">Prix</a></li>
                        <li><a href="#" class="sort-option" data-sort="position">Position</a></li>
                    </ul>
                </li>
            </ul>
            <a class="button-asc left" href="#" title="Set Descending Direction"><span class="top_arrow"></span></a>
        </div>
        <!-- Pager -->
        <div class="pager">
            <!-- Limiter -->
            <div id="limiter">
                <label>Voir: </label>
                <ul>
                    <li><a href="#" class="limit-option" data-limit="4">4<span class="right-arrow"></span></a>
                        <ul>
                            <li><a href="#"class="limit-option" data-limit="8">8</a></li>
                            <li><a href="#"class="limit-option" data-limit="12">12</a></li>
                            <li><a href="#"class="limit-option" data-limit="16">16</a></li>
                        </ul>
                    </li>
                </ul>
            </div>

            <!-- Pagination -->
            <div class="pages">
                <label></label>
                <ul class="pagination">
                    <!-- Les liens de pagination seront insérés ici par JavaScript -->
                </ul>
            </div>
        </div>
    </div>


    






  <article class="col-main">
    <div class="row">
       <div class="category-products" id="get_products">
         <ul class="products-grid slider-items">

    
          </ul>
        </div>
      </div>
  </article>

  </article>
    <!-- Conteneur des produits   </ul> -->













</body>
</html>







 






    







  
  <?php require_once('partials/footer.php'); ?>
  <script>
var boutiqueName = <?php echo json_encode($_GET['boutique']); ?>;
var limit = 8; // Nombre de produits par page
var currentPage = 1; // Page actuelle
var sortBy = 'position'; // Critère de tri par défaut
var direction = 'asc'; // Direction de tri par défaut

$(document).ready(function() {
    loadSimilarProductsT(boutiqueName, sortBy, direction, limit, currentPage);

    // Gestion du changement d'image principale lorsque l'on survole une miniature
    $(document).on('mouseenter', '.thumbnail-image', function() {
        var thumbnailSrc = $(this).attr('src'); // Récupère la source de la miniature survolée
        var mainImage = $(this).closest('.item-img-info').find('.main-image'); // Récupère l'image principale
        mainImage.data('original-src', mainImage.attr('src')); // Sauvegarde la source d'origine dans les données de l'image principale
        mainImage.attr('src', thumbnailSrc); // Change l'image principale avec celle de la miniature survolée
    });

    // Restauration de l'image principale d'origine lorsque l'utilisateur quitte la zone de la miniature
    $(document).on('mouseleave', '.thumbnail-image', function() {
        var mainImage = $(this).closest('.item-img-info').find('.main-image'); // Récupère l'image principale
        var originalImageSrc = mainImage.data('original-src'); // Récupère la source de l'image originale sauvegardée
        if (originalImageSrc) {
            mainImage.attr('src', originalImageSrc); // Restaure l'image principale
        }
    });

    // Charger les produits similaires
    function loadSimilarProductsT(boutiqueName, sortBy = 'position', direction = 'asc', limit = 4, page = 1) {
        $.ajax({
            url: 'get_products.php',
            type: 'GET',
            data: {
                boutique: boutiqueName,
                sort_by: sortBy,
                direction: direction,
                limit: limit,
                page: page
            },
            dataType: 'json',
            success: function(response) {
                var container = $('#get_products .slider-items');
                container.empty();

                if (response.error) {
                    container.append("<p>" + response.error + "</p>");
                    return;
                }

                if (Array.isArray(response.products) && response.products.length > 0) {
                    // Traitement des produits
                    response.products.forEach(function(product) {
                        var thumbnailsHtml = '';
                        if (product.p_thumb_images) {
                            var thumbnails = product.p_thumb_images.split(',');
                            thumbnails.slice(0, 3).forEach(function(thumb, index) {
                                var parts = thumb.split(':');
                                var id = parts[0];
                                var photo = parts[1];
                                thumbnailsHtml += `
                                   <div class="thumbnail-preview">
    <a href="#" data-id="${id}" class="${index === 0 ? 'active' : ''}">
        <img src="admin_fin/assets/uploads/product_photos/${product.nom_boutique}/${photo}" alt="product thumbnail" class="thumbnail-image">
    </a>
</div>

                                `;
                            });
                        }

                        var ratingPercentage = product.avg_rating ? (product.avg_rating / 5) * 100 : 0;
                        var reviewsText = product.num_reviews ? `(${product.num_reviews} Avis)` : '(0 Avis)';

                        var specialOfferLabel = '';
                        if (product.offre_speciale == 1 && product.time_remaining_seconds > 0) {
                            specialOfferLabel = '<span class="product-label label-sale">Offre spéciale</span>';
                        }

                        var productHTML = `
             <div class="col-md-3 col-6 col-xs-6 col-sm-6">
                                    
                                <div class="product">
                                    <figure class="product-media">
                                        <span class="product-label label-new">New</span>
                                        <a href="product.html">
                                            <img src="admin_fin/assets/uploads/${product.p_featured_photo}" alt="Product image" class="product-image">
                                        </a>

                                        <div class="product-action-vertical">
                                            <a href="#" class="btn-product-icon btn-wishlist btn-expandable"><span>add to wishlist</span></a>
                                            <a href="#" class="btn-product-icon btn-compare" title="Compare"><span>Compare</span></a>
                                            <a href="popup/quickView.html" class="btn-product-icon btn-quickview" title="Quick view"><span>Quick view</span></a>
                                        </div><!-- End .product-action-vertical -->

                                        <div class="product-action">
                                            <a href="#" class="btn-product btn-cart" title="Add to cart"><span>Ajouter au panier</span></a>
                                        </div><!-- End .product-action -->
                                    </figure><!-- End .product-media -->

                                    <div class="product-body">
                                        <div class="product-cat">
                                            <a href="#">Appliances</a>
                                        </div><!-- End .product-cat -->
                                        <h3 class="product-title"><a href="product.html">${product.p_name}</a></h3><!-- End .product-title -->
                                        <div class="product-price">
                                            ${product.p_current_price}$
                                        </div><!-- End .product-price -->
                                        <div class="ratings-container">
                                            <div class="ratings">
                                                <div class="ratings-val" style="width: 80%;"></div><!-- End .ratings-val -->
                                            </div><!-- End .ratings -->
                                            <span class="ratings-text">( 12 Reviews )</span>
                                        </div><!-- End .rating-container -->
                                    </div><!-- End .product-body -->
                                </div><!-- End .product -->
                                </div>

                        `;

                        container.append(productHTML);
                    });

                    // Gestion de la pagination (si nécessaire)
                    updatePagination(response.total_products, limit, page);
                } else {
                    container.append("<p>Aucun produit trouvé.</p>");
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                $('#get_products').html("<p>Erreur lors du chargement des produits: " + errorThrown + "</p>");
            }
        });
    }

    function updatePagination(totalProducts, limit, currentPage) {
        var totalPages = Math.ceil(totalProducts / limit);
        var paginationContainer = $('.pagination');
        paginationContainer.empty();

        if (totalPages > 1) {
            if (currentPage > 1) {
                paginationContainer.append('<li><a href="#" data-page="' + (currentPage - 1) + '">&laquo;</a></li>');
            }

            for (var i = 1; i <= totalPages; i++) {
                var activeClass = (i === currentPage) ? 'active' : '';
                paginationContainer.append('<li class="' + activeClass + '"><a href="#" data-page="' + i + '">' + i + '</a></li>');
            }

            if (currentPage < totalPages) {
                paginationContainer.append('<li><a href="#" data-page="' + (currentPage + 1) + '">&raquo;</a></li>');
            }

            $('.pagination a').off('click').on('click', function(e) {
                e.preventDefault();
                var newPage = $(this).data('page');
                loadSimilarProductsT(boutiqueName, sortBy, direction, limit, newPage);
            });
        }
    }
});


</script>

