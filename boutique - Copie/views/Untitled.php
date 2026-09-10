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
















      



































































































<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carousel avec Animations et PHP</title>

    <!-- Owl Carousel 2 CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.theme.default.min.css" rel="stylesheet">

    <!-- Animate.css -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">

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
    </style>
</head>
<body>
<div class="intro-slider-container">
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


<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- Owl Carousel 2 JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js"></script>

<script>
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
</script>
</body>
</html>







 






    







  
  <?php require_once('partials/footer.php'); ?>