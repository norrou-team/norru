<?php
ob_start();
session_start();
include("style/admin/inc/config.php");
include("style/admin/inc/functions.php");
include("style/admin/inc/CSRF_Protect.php");
$categorie_p = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE  nom_boutique = ?");
$categorie_p->execute(array($get_boutique));
$boutique_info = $categorie_p->fetch();

 if(isset($_SESSION['customer'])) {
$getid = intval($_GET['id']);
 $isfollowingnot = $pdo->prepare("SELECT * FROM follow WHERE id_follower = ? AND id_following = ?" );  
 $isfollowingnot->execute(array($_SESSION['customer']['cust_id'],$getid));   
 $isfollowingnot= $isfollowingnot->rowCount();
}

require_once('partials/headers.php'); ?>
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
$statement->execute(array($_REQUEST['id'], $_SESSION['customer']['cust_id']));
$total = $statement->rowCount();

$rating = isset($_POST['rating']) ? $_POST['rating'] : '';
$comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';

if ($total) {
    $error_message = 'Vous avez déjà évalué ce produit.'; 
} else {
    if (empty($rating) && empty($comment)) {
        $error_message = 'Veuillez sélectionner une note et écrire un commentaire avant de soumettre.';
    } elseif (empty($rating)) {
        $error_message = 'Veuillez sélectionner une note avant de soumettre votre commentaire.';
    } elseif (empty($comment)) {
        $error_message = 'Veuillez écrire un commentaire avant de soumettre.';
    } else {
        $image_paths = [];
        if (isset($_FILES['images']) && count($_FILES['images']['name']) > 0) {
            $target_dir = "uploads/";
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

            foreach ($_FILES['images']['name'] as $key => $name) {
                $file_tmp = $_FILES['images']['tmp_name'][$key];
                $file_name = basename($name);
                $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                if (in_array($file_extension, $allowed_extensions)) {
                    $new_file_name = uniqid() . '.' . $file_extension;
                    $target_file = $target_dir . $new_file_name;

                    if (move_uploaded_file($file_tmp, $target_file)) {
                        $image_paths[] = $target_file;
                    }
                }
            }
        }

        $statement = $pdo->prepare("INSERT INTO tbl_rating (p_id, cust_id, comment, rating) VALUES (?, ?, ?, ?)");
        $statement->execute(array($_REQUEST['id'], $_SESSION['customer']['cust_id'], $comment, $rating));

        $rt_id = $pdo->lastInsertId();

        if (!empty($image_paths)) {
            $image_statement = $pdo->prepare("INSERT INTO tbl_rating_images (rt_id, image_path) VALUES (?, ?)");
            foreach ($image_paths as $image_path) {
                $image_statement->execute([$rt_id, $image_path]);
            }
        }

        $success_message = 'Commentaire postés avec succès'; 
    }
}

 // Afficher les notifications avec Notyf
    if (!empty($error_message)) {
        echo "<script>
            document.addEventListener('DOMContentLoaded', function () {
                const notyf = new Notyf();
                notyf.error('$error_message');
            });
        </script>";
    } elseif (!empty($success_message)) {
        echo "<script>
            document.addEventListener('DOMContentLoaded', function () {
                const notyf = new Notyf();
                notyf.success('$success_message');
            });
        </script>";
    }
    
  /*  $statement = $pdo->prepare("SELECT * FROM tbl_rating WHERE p_id=? AND cust_id=?");
    $statement->execute(array($_REQUEST['id'],$_SESSION['customer']['cust_id']));
    $total = $statement->rowCount();
    
    if($total) {
        $error_message = 'LANG_VALUE_68'; 
    } else {




$image_paths = [];
    if (isset($_FILES['images']) && count($_FILES['images']['name']) > 0) {
        $target_dir = "uploads/";  // Dossier où les images seront stockées
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif']; // Extensions autorisées

        foreach ($_FILES['images']['name'] as $key => $name) {
            $file_tmp = $_FILES['images']['tmp_name'][$key];
            $file_name = basename($name);
            $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            // Vérifier l'extension du fichier
            if (in_array($file_extension, $allowed_extensions)) {
                $new_file_name = uniqid() . '.' . $file_extension;
                $target_file = $target_dir . $new_file_name;

                if (move_uploaded_file($file_tmp, $target_file)) {
                    $image_paths[] = $target_file; // Ajouter le chemin de l'image à la liste
                }
            }
        }
    }


    $statement = $pdo->prepare("INSERT INTO tbl_rating (p_id, cust_id, comment, rating) VALUES (?, ?, ?, ?)");
    $statement->execute(array($_REQUEST['id'],$_SESSION['customer']['cust_id'],$_POST['comment'],$_POST['rating']));
    
    // Récupérer l'ID de la note insérée
    $rt_id = $pdo->lastInsertId();

    // Si des images ont été uploadées, les enregistrer dans la table tbl_rating_images
    if (!empty($image_paths)) {
        $image_statement = $pdo->prepare("INSERT INTO tbl_rating_images (rt_id, image_path) VALUES (?, ?)");
        foreach ($image_paths as $image_path) {
            $image_statement->execute([$rt_id, $image_path]);
        }
    }

    $success_message = 'Commentaire et images postés avec succès'; 
    } */
    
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

if(isset($_POST['form_add_to_cart'])) {

    // getting the currect stock of this product
    $statement = $pdo->prepare("SELECT * FROM tbl_product WHERE p_id=?");
    $statement->execute(array($_REQUEST['id']));
    $result = $statement->fetchAll(PDO::FETCH_ASSOC);                           
    foreach ($result as $row) {
        $current_p_qty = $row['p_qty'];
    }
    if ($_POST['p_qty'] > $current_p_qty):
    $temp_msg = "Désolé ! Il n'y a que $current_p_qty article(s) en stock.";
    ?>
        <script>
        document.addEventListener("DOMContentLoaded", function() {
            const notyf = new Notyf({
                duration: 4000,
                position: { x: 'right', y: 'top' },
                ripple: true
            });
            notyf.error("<?= htmlspecialchars($temp_msg, ENT_QUOTES, 'UTF-8') ?>");
        });
    </script>
     <?php
    else:
    if(isset($_SESSION['cart_p_id']))
    {
        $arr_cart_p_id = array();
        $arr_cart_size_id = array();
        $arr_cart_color_id = array();
        $arr_cart_p_qty = array();
        $arr_cart_p_boutique = array();
        $arr_cart_p_current_price = array();


        $i=0;
        foreach($_SESSION['cart_p_id'] as $key => $value) 
        {
            $i++;
            $arr_cart_p_id[$i] = $value;
        }

        $i=0;
        foreach($_SESSION['cart_size_id'] as $key => $value) 
        {
            $i++;
            $arr_cart_size_id[$i] = $value;
        }

        $i=0;
        foreach($_SESSION['cart_color_id'] as $key => $value) 
        {
            $i++;
            $arr_cart_color_id[$i] = $value;
        }


        $added = 0;
        if(!isset($_POST['size_id'])) {
            $size_id = 0;
        } else {
            $size_id = $_POST['size_id'];
        }
        if(!isset($_POST['color_id'])) {
            $color_id = 0;
        } else {
            $color_id = $_POST['color_id'];
        }
        for($i=1;$i<=count($arr_cart_p_id);$i++) {
            if( ($arr_cart_p_id[$i]==$_REQUEST['id']) && ($arr_cart_size_id[$i]==$size_id) && ($arr_cart_color_id[$i]==$color_id) ) {
                $added = 1;
                break;
            }
        }
        if($added == 1) {
           $error_message1 = 'Ce produit est déjà ajouté au panier.';
        } else {

            $i=0;
            foreach($_SESSION['cart_p_id'] as $key => $res) 
            {
                $i++;
            }
            $new_key = $i+1;

            if(isset($_POST['size_id'])) {

                $size_id = $_POST['size_id'];

                $statement = $pdo->prepare("SELECT * FROM tbl_size WHERE size_id=?");
                $statement->execute(array($size_id));
                $result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
                foreach ($result as $row) {
                    $size_name = $row['size_name'];
                }
            } else {
                $size_id = 0;
                $size_name = '';
            }
            
            if(isset($_POST['color_id'])) {
                $color_id = $_POST['color_id'];
                $statement = $pdo->prepare("SELECT * FROM tbl_color WHERE color_id=?");
                $statement->execute(array($color_id));
                $result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
                foreach ($result as $row) {
                    $color_name = $row['color_name'];
                }
            } else {
                $color_id = 0;
                $color_name = '';
            }
          
            $_SESSION['cart_p_boutiques'][$new_key] = ($_GET['boutique']);
            $_SESSION['cart_p_id'][$new_key] = $_REQUEST['id'];
            $_SESSION['cart_size_id'][$new_key] = $size_id;
            $_SESSION['cart_size_name'][$new_key] = $size_name;
            $_SESSION['cart_color_id'][$new_key] = $color_id;
            $_SESSION['cart_color_name'][$new_key] = $color_name;
            $_SESSION['cart_p_qty'][$new_key] = $_POST['p_qty'];
           // $_SESSION['cart_p_boutiques'][$new_key] =$_POST['nom_boutique'];
            $_SESSION['cart_p_current_price'][$new_key] = $_POST['p_current_price'];
            $_SESSION['cart_p_name'][$new_key] = $_POST['p_name'];
            $_SESSION['cart_p_featured_photo'][$new_key] = $_POST['p_featured_photo'];

            $success_message1 = 'Le produit a été ajouté au panier avec succès!';
        }
        
    }
    else
    {

        if(isset($_POST['size_id'])) {

            $size_id = $_POST['size_id'];

            $statement = $pdo->prepare("SELECT * FROM tbl_size WHERE size_id=?");
            $statement->execute(array($size_id));
            $result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
            foreach ($result as $row) {
                $size_name = $row['size_name'];
            }
        } else {
            $size_id = 0;
            $size_name = '';
        }
        
        if(isset($_POST['color_id'])) {
            $color_id = $_POST['color_id'];
            $statement = $pdo->prepare("SELECT * FROM tbl_color WHERE color_id=?");
            $statement->execute(array($color_id));
            $result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
            foreach ($result as $row) {
                $color_name = $row['color_name'];
            }
        } else {
            $color_id = 0;
            $color_name = '';
        }
        
         $_SESSION['cart_p_boutiques'][1] = $_GET['boutique'];
        $_SESSION['cart_p_id'][1] = $_REQUEST['id'];
        $_SESSION['cart_size_id'][1] = $size_id;
        $_SESSION['cart_size_name'][1] = $size_name;
        $_SESSION['cart_color_id'][1] = $color_id;
        $_SESSION['cart_color_name'][1] = $color_name;
         //$_SESSION['cart_p_boutiques'][1] =$_POST['nom_boutique'];
        $_SESSION['cart_p_qty'][1] = $_POST['p_qty'];
        $_SESSION['cart_p_current_price'][1] = $_POST['p_current_price'];
        $_SESSION['cart_p_name'][1] = $_POST['p_name'];
        $_SESSION['cart_p_featured_photo'][1] = $_POST['p_featured_photo'];

        $success_message1 = 'Le produit a été ajouté au panier avec succès';
    }
    endif;
}
?>
<!--
<?php
if($error_message1 != '') {
    echo "<script>alert('".$error_message1."')</script>";
}
if($success_message1 != '') {

      //header("location:profil.php?id=".$_SESSION['id']);


    echo "<script>alert('".$success_message1."')</script>";
    header('location: detail.php?id='.$_REQUEST['id'].'&boutique='.$_GET['boutique'].'' );
}
?>  -->


<?php
// Stocker les messages pour un affichage asynchrone
$error_message1 = !empty($error_message1) ? htmlspecialchars($error_message1, ENT_QUOTES, 'UTF-8') : null;
$success_message1 = !empty($success_message1) ? htmlspecialchars($success_message1, ENT_QUOTES, 'UTF-8') : null;
$redirect_url = isset($_REQUEST['id'], $_GET['boutique']) ? 'detail.php?id='.urlencode($_REQUEST['id']).'&boutique='.urlencode($_GET['boutique']) : null;
?>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const notyf = new Notyf({
            duration: 4000,
            position: { x: 'right', y: 'top' },
            ripple: true
        });

        <?php if (!empty($error_message1)) : ?>
            notyf.error('<?= $error_message1 ?>');
        <?php endif; ?>

        <?php if (!empty($success_message1) && !empty($redirect_url)) : ?>
            notyf.success('<?= $success_message1 ?>');
            setTimeout(() => {
                window.location.href = '<?= $redirect_url ?>';
            }, 2000);
        <?php endif; ?>
    });
</script>















      






<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">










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

<div class="container">


  <div class="breadcrumbs">
    <div class="container">
      <div class="row">
        <div class="col-xs-12">
          <ul class="breadcrumb">
            <li><a href="index.php?id=<?php echo $getid;?>&proprietaire=<?php echo $get_proprietaire;?>&boutique=<?php echo $get_boutique;?>">Accuiel</a></li>
            <li><a href="#"><?php echo $ecat_name; ?></a></li>
            <li><a href="#"><?php echo $p_name; ?></a></li>
            <!--<li><a href="#">Jeans</a></li>
            <li><a href="#">Retis lapen casen</a></li>-->
          </ul>
        </div>
      </div>
   <!--
            - PRODUCT FEATURED
          -->

          <div class="product-featured" style="margin-top:20px;">

            <div class="showcase-wrapper has-scrollbar">


<!--
            - PRODUCT 
          -->



              <div class="showcase-container">
    <div class="showcase">
      <div class="showcase-banner">
        <img id="main-image" src="admin_fin/assets/uploads/<?php echo $p_featured_photo; ?>" alt="shampoo, conditioner & facewash packs" class="showcase-img">

         <!-- Miniatures -->
      <div class="thumbnail-containers">
        <?php
                                $statement = $pdo->prepare("SELECT * FROM tbl_product_photo WHERE p_id=? LIMIT 1");
                                $statement->execute(array($_REQUEST['id']));
                                $result = $statement->fetchAll(PDO::FETCH_ASSOC);

                                $_p = $pdo->prepare("SELECT * FROM tbl_product WHERE  p_id = ?");
                                $_p->execute(array($_REQUEST['id']));
                                $_id = $_p->fetch();
                               //   $_SESSION['nom_boutique'][$new_key] = $_id['nom_boutique'];


                                foreach ($result as $row) {
                                    ?>
                                     <img src="admin_fin/assets/uploads/<?php echo $p_featured_photo; ?>" alt="Thumbnail 1" class="thumbnail">
  <?php
                                }
                                ?>





           <?php
                                $i=1;
                                $statement = $pdo->prepare("SELECT * FROM tbl_product_photo WHERE p_id=?");
                                $statement->execute(array($_REQUEST['id']));
                                $result = $statement->fetchAll(PDO::FETCH_ASSOC);

                                 $_p = $pdo->prepare("SELECT * FROM tbl_product WHERE  p_id = ?");
                                $_p->execute(array($_REQUEST['id']));
                                $_id = $_p->fetch();
                                foreach ($result as $row) {
                                    ?>

        <img src="admin_fin/assets/uploads/product_photos/<?php echo $_id['nom_boutique']; ?>/<?php echo $row['photo']; ?>" alt="Thumbnail 1" class="thumbnail">
              <?php
                                    $i++;
                                }
                                ?>
      </div>

      </div>
      
     
      <div class="showcase-content" >


<?php if ($tot_rating > 0): ?>
  <div class="showcase-rating" style="display: flex; align-items: center; gap: 8px;">
    <!-- Affichage des étoiles -->
    <div style="display: flex; align-items: center;">
      <?php
        $fullStars = floor($avg_rating);
        $halfStar = ($avg_rating - $fullStars) >= 0.5;
        $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);

        for ($i = 0; $i < $fullStars; $i++) {
          echo '<ion-icon name="star"></ion-icon>';
        }
        
        if ($halfStar) {
          echo '<ion-icon name="star-half-outline"></ion-icon>';
        }

        for ($i = 0; $i < $emptyStars; $i++) {
          echo '<ion-icon name="star-outline"></ion-icon>';
        }
      ?>
    </div>

    <!-- Affichage du nombre d'avis et du lien -->
    <p class="rating-links" style="margin: 0; font-size: 14px; display: flex; align-items: center; gap: 5px;">
      <a href="#">(<?php echo $tot_rating; ?> Avis)</a>
      <span class="separator">|</span>
      <a href="#">Ajoutez votre avis</a>
    </p>
  </div>
<?php endif; ?>



        
       

        <a href="#"> 
          <h3 class="showcase-title"><?php echo $p_name; ?></h3>
        </a>

        <p class="showcase-desc">
          <?php echo $p_short_description; ?> 
        </p>

        <div class="price-box">
          <p class="price">$<?php echo $p_current_price; ?></p>
          <?php if($p_old_price!=''): ?>
              <del>$ <?php echo $p_old_price; ?></del>
          <?php endif; ?>
        
        </div>












                                          <form action="" method="post">
                                            <div class="p-quantity">
    <div class="row align-items-center">
        <?php if(isset($size)): ?>
        <div class="col-md-6 d-flex align-items-center mb-2">
            <label class="form-label me-2">Taille :</label>
            <select name="size_id" class="form-control custom-select flex-grow-1">
                <?php
                $statement = $pdo->prepare("SELECT * FROM tbl_size");
                $statement->execute();
                $result = $statement->fetchAll(PDO::FETCH_ASSOC);
                foreach ($result as $row) {
                    if(in_array($row['size_id'],$size)) {
                        ?>
                        <option value="<?php echo $row['size_id']; ?>"><?php echo $row['size_name']; ?></option>
                        <?php
                    }
                }
                ?>
            </select>
        </div>
        <?php endif; ?>

        <?php if(isset($color)): ?>
        <div class="col-md-6 d-flex align-items-center mb-2">
            <label class="form-label me-2">Couleur :</label>
            <select name="color_id" class="form-control custom-select flex-grow-1">
                <?php
                $statement = $pdo->prepare("SELECT * FROM tbl_color");
                $statement->execute();
                $result = $statement->fetchAll(PDO::FETCH_ASSOC);
                foreach ($result as $row) {
                    if(in_array($row['color_id'],$color)) {
                        ?>
                        <option value="<?php echo $row['color_id']; ?>"><?php echo $row['color_name']; ?></option>
                        <?php
                    }
                }
                ?>
            </select>
        </div>
        <?php endif; ?>
    </div>
</div>

                            
                            <input type="hidden" name="p_current_price" value="<?php echo $p_current_price; ?>">
                            <input type="hidden" name="p_name" value="<?php echo $p_name; ?>">
                            <input type="hidden" name="p_featured_photo" value="<?php echo $p_featured_photo; ?>">
                            <!-- Quantité -->
        <!-- Quantité -->
        <div class="col-md-4 d-flex align-items-center mb-2">
            <label class="form-label label-fixed">Quantité :</label>
            <input type="number" class="form-control qty-input" step="1" min="1" name="p_qty" value="1" pattern="[0-9]*" inputmode="numeric" style="width: 81px;">
        </div>
                            <div class="btn-cart btn-cart1 product-details-action">
                                  <button type="submit" name="form_add_to_cart" class="add-cart-btn" style="margin-top: 20px;">Ajouter au panier</button>
                            </div>
                            </form>
        
        <div class="showcase-status">
          <div class="wrapper">
            <p>déjà vendu: <b>20</b></p>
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
                    </span>  En stock: $product_qty disponibles</p>";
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






            <!--<p>available: <b>40</b></p>-->
          </div>
          <div class="showcase-status-bar"></div>
        </div>
     <style type="text/css"> 

      .product-featured .showcase-status-bar {
  background: var(--cultured);
  position: relative;
  height: 10px;
  -webkit-border-radius: 5px;
          border-radius: 5px;
}

.product-featured .showcase-status-bar::before {
  position: absolute;
  content: '';
  top: 3px;
  left: 3px;
  height: 4px;
  width: 70%;
  background: var(--salmon-pink);
  -webkit-border-radius: 4px;
          border-radius: 4px;
}

</style>

        <div class="countdown-box">
          <p class="countdown-desc">Dépêche-toi! L'offre se termine dans:</p>
          <div class="countdown">
            <div class="countdown-content">
              <p class="display-number">360</p>
              <p class="display-text">Days</p>
            </div>
            <div class="countdown-content">
              <p class="display-number">24</p>
              <p class="display-text">Hours</p>
            </div>
            <div class="countdown-content">
              <p class="display-number">59</p>
              <p class="display-text">Min</p>
            </div>
            <div class="countdown-content">
              <p class="display-number">00</p>
              <p class="display-text">Sec</p>
            </div>
          </div>


        </div>

      </div>

    </div>
  </div>
              
 <!--
            - PRODUCT 
          -->


            </div>

          </div>



          <!--
            - PRODUCT GRID
          -->
</div>


    <!--
      - PRODUCT
    -->

    <div class="product-container">


      <div class="container">





        <!--
          - SIDEBAR
        -->

<?php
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
$query->execute([$product_id]);
$ratings_data = $query->fetch();

// Initialiser les données des évaluations
$total_ratings = $ratings_data['total_ratings'];
$average_rating = $ratings_data['average_rating'];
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

// Calculer le nombre d'étoiles à afficher
$average_rating = isset($average_rating) && is_numeric($average_rating) ? (float) $average_rating : 0.0;
$full_stars = floor($average_rating);

//echo $full_stars;


//$full_stars = floor($average_rating);
$half_star = ($average_rating - $full_stars >= 0.5) ? true : false;
$empty_stars = 5 - $full_stars - ($half_star ? 1 : 0);

// HTML pour afficher les étoiles et les évaluations
?>

        <?php
// Fetch total number of ratings and counts for each rating level
$query = $pdo->prepare("SELECT 
  COUNT(*) AS total_ratings, 
  AVG(rating) AS average_rating,
  SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) AS count_1,
  SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) AS count_2,
  SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) AS count_3,
  SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) AS count_4,
  SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) AS count_5
  FROM tbl_rating WHERE p_id = ?");
$query->execute([$product_id]);
$ratings_data = $query->fetch();

// Initialize rating counts and percentages
$total_ratings = $ratings_data['total_ratings'];
$average_rating = $ratings_data['average_rating'];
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
?>

        <div class="sidebar  has-scrollbar" data-mobile-menu>



<style type="text/css"> 

.sidebar-category .showcase-status-bar {
  background: var(--cultured);
  position: relative;
  height: 10px;
  -webkit-border-radius: 5px;
          border-radius: 5px;
}

.sidebar-category .showcase-status-bar::before {
  position: absolute;
  content: '';
  top: 3px;
  left: 3px;
  height: 4px;
  width: 70%;
  background: var(--salmon-pink);
  -webkit-border-radius: 4px;
          border-radius: 4px;
}

</style>


          <div class="sidebar-category">
 <div class="col-12 col-sm-6" style="background-colors:#f4f4f4;paddings:10px; display: flex; justify-content: center; align-items: center; text-align: center;">
         <div class="rating-summary">
            <h6 class="average-rating" style="font-size: 24px; font-weight: bold; color: #f19f53;">
                <?php echo number_format($average_rating ?? 0, 1); ?> / 5
            </h6>
           <div class="showcase-rating">
    <?php
    for ($i = 0; $i < 5; $i++) {
        if ($i < $full_stars) {
            echo '<ion-icon name="star"></ion-icon>';
        } elseif ($i == $full_stars && $half_star) {
            echo '<ion-icon name="star-half"></ion-icon>';
        } else {
            echo '<ion-icon name="star-outline"></ion-icon>';
        }
    }
    ?>
</div>
            <span class="total-reviews" style="margin-top: 10px; font-size: 14px; color: #666; display: block;">
                <?php echo $total_ratings; ?> avis clients
            </span>
        </div>
    </div>

 <div class="col-12 col-sm-6">
        <div class="rating-distribution">
            <?php
            foreach ([5, 4, 3, 2, 1] as $star) {
                $percentage = ${"percentage_$star"} ?? 0;
                echo '<div class="rating-bar-container">
                        <div class="rating-stars showcase-rating">';
                
                for ($i = 0; $i < 5; $i++) {
                    echo '<ion-icon name="' . ($i < $star ? "star" : "star-outline") . '"></ion-icon>';
                }

                echo '</div>';
                
                echo '<div class="showcase-status-bar" style="width: ' . $percentage . '%;"></div>';

                echo '<span class="rating-percentage">' . number_format($percentage, 1) . '%</span>
                </div>';
            }
            ?>
        </div>
    </div>
           








    

          </div>




    

          <div class="product-showcase">

            <h3 class="showcase-heading">Meilleures Ventes</h3>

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
<!-- FIN PAGE DETAILS RAVIS -->




<div class="faq">
  <!-- Section 1: Foire aux questions -->
  <div class="faq-section">
    <div class="faq-item">
  <div class="faq-heading">
    <span class="faq-text" onclick="toggleFAQ(1)">Description produit</span>
    <a href="javascript:void(0);" class="faq-toggle" onclick="toggleFAQ(1)"></a>
  </div>
  <div id="question1" class="faq-body">
    <p> Ajoutez des produits pour profiter d'une expérience d'achat exceptionnelle.Ajoutez des produits pour profiter d'une expérience d'achat exceptionnelle.Ajoutez des produits pour profiter d'une expérience d'achat exceptionnelle.Ajoutez des produits pour profiter d'une expérience d'achat exceptionnelle.
    </p>
  </div>
</div>
    
    <div class="faq-item">
      <div class="faq-heading">
        <span class="faq-text" onclick="toggleFAQ(2)">Caractéristiques</span>
        <a href="javascript:void(0);" class="faq-toggle" onclick="toggleFAQ(2)"></a>
      </div>
      <div id="question2" class="faq-body">
        <p>

          Ajoutez des produits pour profiter d'une expérience d'achat exceptionnelle.Ajoutez des produits pour profiter d'une expérience d'achat exceptionnelle.Ajoutez des produits pour profiter d'une expérience d'achat exceptionnelle.Ajoutez des produits pour profiter d'une expérience d'achat exceptionnelle.

        </p>
      </div>
    </div>
  </div>
</div>

  <!-- Breadcrumbs End --> 

    <!-- AVIS CLIENT  --> 


<div class="title-container">
    <h3 class="mb-0">Avis des clients</h3>
      <?php if(isset($_SESSION['customer'])): ?>
                <?php

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['customer']['cust_id'])) {
    die("Erreur : Aucun utilisateur connecté.");
}

$customer_id = $_SESSION['customer']['cust_id'];

// Vérifier si un `id` (product_id) est passé en GET
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Erreur : ID du produit invalide.");
}

$product_id = intval($_GET['id']);

try {
    // Requête SQL pour vérifier si l'utilisateur a acheté ce produit
    $query = "SELECT COUNT(*) 
              FROM tbl_order o
              JOIN tbl_product p ON o.product_id = p.p_id
              JOIN tbl_boutiques b ON p.nom_boutique = b.nom_boutique
              JOIN tbl_payment pay ON o.payment_id = pay.payment_id
              WHERE o.user_id = :customer_id 
              AND o.product_id = :product_id";

    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":customer_id", $customer_id, PDO::PARAM_INT);
    $stmt->bindParam(":product_id", $product_id, PDO::PARAM_INT);
    $stmt->execute();
    $hasOrdered = $stmt->fetchColumn();

    if ($hasOrdered) {?>


<?php
$query = "SELECT COUNT(*) 
          FROM tbl_rating 
          WHERE p_id = :product_id 
          AND cust_id = :customer_id";

$stmt = $pdo->prepare($query);
$stmt->bindParam(":customer_id", $customer_id, PDO::PARAM_INT);
$stmt->bindParam(":product_id", $product_id, PDO::PARAM_INT);
$stmt->execute();
$hasCommented = $stmt->fetchColumn();

if ($hasCommented > 0) {
    // Si l'utilisateur a déjà commenté, afficher un bouton désactivé
    echo "<button class='btn btn-secondary btn-review add-cart-btn_avis' id='alreadyCommentedBtn' onclick='showAlreadyCommented()'>Déjà commenté</button>";
} else {
    // Si l'utilisateur n'a jamais commenté, afficher un bouton actif
    echo "<button class='btn btn-primary btn-review add-cart-btn_avis' onclick='toggleForm()'>Laisser un avis</button>";
}
?>




     <?php  } else {
        //echo "<p style='color:red; font-weight:bold;'>Vous n'avez pas acheté ce produit.</p>";
    }
} catch (PDOException $e) {
    echo "Erreur de base de données : " . $e->getMessage();
}
?>

<?php else: ?>
 <!-- <h6 style="background: #dd4b39; color: #fff; padding: 10px 20px; display: flex; align-items: center;">
      <i class="fa fa-exclamation-circle" style="margin-right: 8px;"></i> NB : Vous devez vous connecter pour donner un avis.<p class="error" style="display: flex; align-items: center;">
     
       <a href="../../register.php" style="color:#ffffff;text-decoration: underlines;"> <i class="fa fa-sign-in-alt" style="margin-right: 5px;"></i> connexion</a>
 </p>
  </h6>-->
 
<?php endif; ?>
</div>
<hr class="title-container">



    <div class="container  review-container" style="padding:0;">

        <div id="review-form" style="margin-bottom:20px;">

             <?php if(isset($_SESSION['customer'])): ?>
            <?php
            

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['customer']['cust_id'])) {
    die("Erreur : Aucun utilisateur connecté.");
}

$customer_id = $_SESSION['customer']['cust_id'];

// Vérifier si un `id` (product_id) est passé en GET
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Erreur : ID du produit invalide.");
}

$product_id = intval($_GET['id']);

try {
    // Requête SQL pour vérifier si l'utilisateur a acheté ce produit
    $query = "SELECT COUNT(*) 
              FROM tbl_order o
              JOIN tbl_product p ON o.product_id = p.p_id
              JOIN tbl_boutiques b ON p.nom_boutique = b.nom_boutique
              JOIN tbl_payment pay ON o.payment_id = pay.payment_id
              WHERE o.user_id = :customer_id 
              AND o.product_id = :product_id";

    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":customer_id", $customer_id, PDO::PARAM_INT);
    $stmt->bindParam(":product_id", $product_id, PDO::PARAM_INT);
    $stmt->execute();
    $hasOrdered = $stmt->fetchColumn();

    if ($hasOrdered) {?>
        <p style='color:green; font-weight:bold;'>Vous avez acheté ce produit.</p>



  <?php if(isset($_SESSION['customer'])): ?>

<?php
$statement = $pdo->prepare("SELECT * 
                  FROM tbl_rating
                  WHERE p_id=? AND cust_id=?");
$statement->execute(array($_REQUEST['id'],$_SESSION['customer']['cust_id']));
$total = $statement->rowCount();
?>
<?php if($total==0): ?>


    <form action="" method="post" enctype="multipart/form-data">

        <?php if (isset($error_message)) : ?>
    <div style="color: red; font-weight: bold;"><?php echo $error_message; ?></div>
<?php endif; ?>

<?php if (isset($success_message)) : ?>
    <div style="color: green; font-weight: bold;"><?php echo $success_message; ?></div>
<?php endif; ?>

  <div class="rating-section">
    <div class="title-container">
      <h3 class="mb-0">Sélection : <span id="rating-value"><?php echo isset($_POST['rating']) ? $_POST['rating'] : '0'; ?></span> étoile(s)</h3>
    </div>

     <div class="rating-group">
      <?php for ($i = 1; $i <= 5; $i++) : ?>
        <input type="radio" name="rating" class="rating" id="rating-<?php echo $i; ?>" value="<?php echo $i; ?>" 
          <?php echo (isset($_POST['rating']) && $_POST['rating'] == $i) ? 'checked' : ''; ?>>
        <label for="rating-<?php echo $i; ?>" class="rating-label" data-value="<?php echo $i; ?>">&#9733;</label>
      <?php endfor; ?>
    </div>
  </div>

  <div class="form-group">
    <textarea name="comment" class="form-control" cols="30" rows="10" placeholder="Veuillez écrire votre commentaire..." style="height:100px;"><?php echo isset($_POST['comment']) ? htmlspecialchars($_POST['comment']) : ''; ?></textarea>
  </div>
<style type="text/css">
    .form-control {
  border: none;
  background: #f3f3f3; }
  .form-control:active, .form-control:focus {
    outline: none;
    -webkit-box-shadow: none;
    box-shadow: none;
    border-color: #000;
    background: #f3f3f3; }

</style>
  

  <!-- Zone d'ajout d'images -->
  <div class="form-group">
  <label for="image-upload" style="color:black;">
        <span class="upload-icon" >📷</span> Choisir des images
    </label>
    <input type="file" id="image-upload" name="images[]" multiple accept="image/*" class="image-input" />
    <div id="image-preview" class="image-preview"></div>
    <small id="image-warning" style="color: red; display: none;">Vous pouvez télécharger uniquement 2 images.</small>
  </div>

  <input type="submit" class="add-cart-btn_avis" name="form_review" value="commenter" style="margin-top:10px;margin-bottom:10px;">

</form>
<button  class="add-cart-btn_avis" style="background-color:#000;" onclick="toggleForm()">Annuler</button>
<?php else: ?>
  <span style="color:red;"></span>

  <h6 style="background: #dd4b39; color: #fff; padding: 10px 20px; display: flex; align-items: center;">
      <i class="fa fa-check-circle" style="margin-right: 8px;"></i> NBS : Vous avez déjà donné une note.
  </h6>
<?php endif; ?>
<?php else: ?>
 <!-- <h6 style="background: #dd4b39; color: #fff; padding: 10px 20px; display: flex; align-items: center;">
      <i class="fa fa-exclamation-circle" style="margin-right: 8px;"></i> NB : Vous devez vous connecter pour donner un avis.<p class="error" style="display: flex; align-items: center;">
     
       <a href="../../register.php" style="color:#ffffff;text-decoration: underlines;"> <i class="fa fa-sign-in-alt" style="margin-right: 5px;"></i> connexion</a>
 </p>
  </h6>-->
 
<?php endif; ?>
  <?php } else {
        echo "<p style='color:red; font-weight:bold;'>Vous n'avez pas acheté ce produit.</p>";
    }
} catch (PDOException $e) {
    echo "Erreur de base de données : " . $e->getMessage();
}
?>

<?php endif; ?>
        </div>

        <!--modif -->
 

        <!-- modif -->


    </div>


      <!-- AVIS CLIENT End --> 
         <!-- AVIS  --> 

                           
<?php
$statement = $pdo->prepare("SELECT * 
FROM tbl_rating t1 
JOIN tbl_customer t2 ON t1.cust_id = t2.cust_id 
WHERE t1.p_id=? 
ORDER BY t1.rt_id DESC 
LIMIT 3;
");
$statement->execute(array($_REQUEST['id']));
$total = $statement->rowCount();
?>

<?php
if ($total) {
    $j = 0;
    $result = $statement->fetchAll(PDO::FETCH_ASSOC);
    foreach ($result as $row) {
        $j++;
        ?>
        <div class="section sidebars sidebar-category">
             <div class="review-cards">
            <div class="review-header">
                <div class="d-flex align-items-center">
                      <?php if(isset($row['photo_profil']) && !empty($row['photo_profil'])) { ?>
                    <img src="../assets/uploads/profil/<?php echo $row['photo_profil']; ?>" alt="Profil">
                     <?php } else { ?>
                    <img src="membres/Avatar/default/link-default.jpg" alt="Profil">
                     <?php } ?>
                    <div>
                        <strong style="color:#000;"><?php echo $row['cust_name']; ?></strong><br>
                        <small style="color:#000;" class="text-muted">
                            <?php
                            if (!function_exists('time_elapsed_string')) {
    function time_elapsed_string($datetime, $full = false) {
        if (empty($datetime) || $datetime == '0000-00-00 00:00:00') {
            return 'Date invalide';
        }

        date_default_timezone_set('Europe/Paris');

        try {
            $now = new DateTime();
            $ago = new DateTime($datetime);
            $diff = $now->diff($ago);
        } catch (Exception $e) {
            return 'Erreur de date';
        }

        $string = [
            'y' => 'an',
            'm' => 'mois',
            'd' => 'jour',
            'h' => 'heure',
            'i' => 'minute',
            's' => 'seconde',
        ];
        $result = [];

        foreach ($string as $k => $v) {
            if ($diff->$k) {
                $result[] = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
            }
        }

        if (!$full) {
            $result = array_slice($result, 0, 1);
        }

        return $result ? 'Il y a ' . implode(', ', $result) : 'À l’instant';
    }
}
if (isset($row['date_post'])) {
    echo time_elapsed_string($row['date_post']);
}

?></small>
                    </div>
                </div>

<?php if(isset($_SESSION['customer'])): ?>
<?php
$statement = $pdo->prepare("
    SELECT *  
    FROM tbl_rating t1 
    JOIN tbl_customer t2 ON t1.cust_id = t2.cust_id 
    WHERE t1.rt_id = ? AND t1.cust_id = ?
    ORDER BY t1.rt_id DESC 
    LIMIT 3
");
$statement->execute([$row['rt_id'], $_SESSION['customer']['cust_id']]);
$ratings = $statement->fetchAll(PDO::FETCH_ASSOC);

if (count($ratings) > 0) {
    foreach ($ratings as $rating) {?>
       
        <div class="review-actions">
           <span class="edit-btns" onclick="toggleReviewForm()">
    <i class="fa fa-edit"></i>
</span>

                     <a href="#" class="delete-comment" data-id="<?php echo $row['rt_id']; ?>">
    <span class="delete-btn"><i class="fa fa-trash"></i></span>
</a>

                </div>

   <?php }
} else {
  }
?>
  <?php endif; ?>             
                
            </div>

            <div class="stars">

<?php
// Vérifier si la fonction n'a pas déjà été déclarée
if (!function_exists('displayStars')) {
    function displayStars($rating) {
        $fullStars = floor($rating); // Nombre d'étoiles pleines
        $emptyStars = 5 - $fullStars; // Étoiles vides

        $stars = str_repeat('⭐', $fullStars); // Ajouter les étoiles pleines
        $stars .= str_repeat('☆', $emptyStars); // Ajouter les étoiles vides

        return $stars;
    }
}

// Définir les pourcentages associés aux notes
$ratingPercentages = [
    1 => '15%',
    2 => '30%',
    3 => '45%',
    4 => '75%',
    5 => '95%'
];

// Récupérer la note depuis la base de données
$rating = $row['rating'] ?? 0;
$width = $ratingPercentages[$rating] ?? '0%';
?>

<div class="ratings-val" style="width: <?php echo $width; ?>;"></div>
<div class="stars">

<?php
$ratings = [
    1 => 'Très mauvaise',
    2 => 'Mauvaise',
    3 => 'Moyenne',
    4 => 'Bon',
    5 => 'Excellent'
];

echo $ratings[$row['rating']] ?? 'Non noté';
?>

    <?php echo displayStars($rating); ?></div>



</div>
            <div class="review-body">
                <p style="color:#000;"><?php echo $row['comment']; ?></p>
 <?php
$p_id = isset($_REQUEST['id']) ? intval($_REQUEST['id']) : 0;
$cust_id = $_SESSION['customer']['cust_id'];

// Vérifier si l'utilisateur a un avis sur ce produit
$stmt = $pdo->prepare("SELECT * FROM tbl_rating WHERE p_id = ? AND cust_id = ?");
$stmt->execute([$p_id, $cust_id]);
$review = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$review) {
    die("Aucun avis trouvé !");
}

echo $rt_id = $review['rt_id'];

// Récupérer les images associées
$image_stmt = $pdo->prepare("SELECT image_id, image_path FROM tbl_rating_images WHERE rt_id = ?");
$image_stmt->execute([$rt_id]);
$review_images = $image_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Affichage des miniatures -->
<?php if (!empty($review_images)): ?>
    <div class="review-images">
        <?php foreach ($review_images as $image): ?>
            <a href="<?= htmlspecialchars($image['image_path']) ?>" class="review-img">
                <img src="<?= htmlspecialchars($image['image_path']) ?>" alt="Image de l'avis">
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<style>
/* Conteneur des miniatures */
.review-images {
    display: flex;
    gap: 10px;
    margin-top: 10px;
}

/* Style des miniatures */
.review-img img {
    width: 100px;
    height: 100px;
    object-fit: cover;
    border-radius: 5px;
    border: 1px solid #ddd;
    cursor: pointer;
    transition: transform 0.2s ease-in-out;
}

/* Effet zoom au survol */
.review-img img:hover {
    transform: scale(1.1);
}

/* Effet CSS pour agrandir l'image */
.review-img:focus img,
.review-img:active img {
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%) scale(2);
    max-width: 90vw;
    max-height: 90vh;
    z-index: 1000;
    border-radius: 10px;
    box-shadow: 0 0 20px rgba(0, 0, 0, 0.5);
}
</style>


























            <!--    <img src="assets/images/products/2.jpg" alt="Image du produit"> -->
            </div>
            <div class="review-feedback">
                <?php

if (isset($_SESSION['customer']['cust_id'])) {
  // User is logged in
  $cust_id = $_SESSION['customer']['cust_id'];
  
  $query = $pdo->prepare("SELECT 
      COALESCE(SUM(CASE WHEN vote_type = 'like' THEN 1 ELSE 0 END), 0) AS likes, 
      COALESCE(SUM(CASE WHEN vote_type = 'dislike' THEN 1 ELSE 0 END), 0) AS dislikes,
      (SELECT vote_type FROM tbl_rating_votes WHERE rt_id = ? AND cust_id = ?) AS user_vote
      FROM tbl_rating_votes WHERE rt_id = ?");
  $query->execute([$row['rt_id'], $cust_id, $row['rt_id']]);
  $votes = $query->fetch();

  $like_class = ($votes['user_vote'] === 'like') ? 'highlight' : '';
  $dislike_class = ($votes['user_vote'] === 'dislike') ? 'highlight' : '';
  ?>



<a href="jaime.php?id_rating=<?php echo $row['rt_id']; ?>" data-id="1"><span><i class="fa fa-thumbs-up <?php echo $like_class; ?>"></i> <?php echo $votes['likes']; ?></span></a>
<a href="jaimepas.php?id_rating=<?php echo $row['rt_id']; ?>" data-id="1"><span><i class="fa fa-thumbs-down <?php echo $dislike_class; ?>"></i> <?php echo $votes['dislikes']; ?></span></a>

  <?php
} else {
  // User is not logged in, show only the counts
  $query = $pdo->prepare("SELECT 
      COALESCE(SUM(CASE WHEN vote_type = 'like' THEN 1 ELSE 0 END), 0) AS likes, 
      COALESCE(SUM(CASE WHEN vote_type = 'dislike' THEN 1 ELSE 0 END), 0) AS dislikes
      FROM tbl_rating_votes WHERE rt_id = ?");
  $query->execute([$row['rt_id']]);
  $votes = $query->fetch();
  ?>



<span><i class="fa fa-thumbs-up"></i> <?php echo $votes['likes']; ?></span>
<a href="zz"><span><i class="fa fa-thumbs-down"></i> <?php echo $votes['dislikes']; ?></span></a>

  <?php
}
?>
       
            </div>
        </div>        
        </div>








   <div id="review-form_modif" style="display: none; margin-bottom: 20px;">


             <?php if(isset($_SESSION['customer'])): ?>
            <?php
            

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['customer']['cust_id'])) {
    die("Erreur : Aucun utilisateur connecté.");
}

$customer_id = $_SESSION['customer']['cust_id'];

// Vérifier si un `id` (product_id) est passé en GET
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Erreur : ID du produit invalide.");
}

$product_id = intval($_GET['id']);

try {
    // Requête SQL pour vérifier si l'utilisateur a acheté ce produit
    $query = "SELECT COUNT(*) 
              FROM tbl_order o
              JOIN tbl_product p ON o.product_id = p.p_id
              JOIN tbl_boutiques b ON p.nom_boutique = b.nom_boutique
              JOIN tbl_payment pay ON o.payment_id = pay.payment_id
              WHERE o.user_id = :customer_id 
              AND o.product_id = :product_id";

    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":customer_id", $customer_id, PDO::PARAM_INT);
    $stmt->bindParam(":product_id", $product_id, PDO::PARAM_INT);
    $stmt->execute();
    $hasOrdered = $stmt->fetchColumn();

    if ($hasOrdered) {?>
        <p style='color:green; font-weight:bold;'>Vous avez acheté ce produit.</p>

<script>
function changeImage(image_id) {
    var form = document.getElementById('changeImageForm_' + image_id);
    form.style.display = 'block'; // Affiche le formulaire de changement d'image
}
</script>

<?php 
if (!isset($_SESSION['customer']['cust_id'])) {
    die("Accès refusé !");
}

$p_id = isset($_REQUEST['id']) ? intval($_REQUEST['id']) : 0;
$cust_id = $_SESSION['customer']['cust_id'];

// Vérifier si l'utilisateur a un avis sur ce produit
$stmt = $pdo->prepare("SELECT * FROM tbl_rating WHERE p_id = ? AND cust_id = ?");
$stmt->execute([$p_id, $cust_id]);
$review = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$review) {
    die("Aucun avis trouvé !");
}

$rt_id = $review['rt_id'];

// Récupérer les images associées
$image_stmt = $pdo->prepare("SELECT image_id, image_path FROM tbl_rating_images WHERE rt_id = ?");
$image_stmt->execute([$rt_id]);
$review_images = $image_stmt->fetchAll(PDO::FETCH_ASSOC);
$image_count = count($review_images);

// Vérifier si l'utilisateur a déjà 2 images
if ($image_count >= 2) {
    $message = "Vous avez déjà ajouté 2 images. Veuillez supprmier une image existante avant d'ajouter de nouvelles photos.";
    $show_input = false; // Empêche l'affichage de l'input de fichier
} else {
    $show_input = true; // Permet d'afficher l'input de fichier
}

// Suppression ou modification d'une image existante
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_image'])) {
    $image_id = intval($_POST['delete_image']);

    $stmt = $pdo->prepare("SELECT image_path FROM tbl_rating_images WHERE image_id = ?");
    $stmt->execute([$image_id]);
    $image = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($image) {
        $image_path = "uploads/" . $image['image_path'];
        if (file_exists($image_path)) {
            unlink($image_path);
        }

        // Supprimer l'image en BDD
        $stmt = $pdo->prepare("DELETE FROM tbl_rating_images WHERE image_id = ?");
        $stmt->execute([$image_id]);

        // Redirection pour rafraîchir la page
        header("Location: edit_review.php?id=" . $p_id);
        exit();
    }
}

// Mise à jour de l'avis
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_review'])) {
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : null;
    $comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';

    if ($rating === null || empty($comment)) {
        $error_message = "Veuillez remplir tous les champs.";
    } else {
        // Mise à jour de l'avis
        $stmt = $pdo->prepare("UPDATE tbl_rating SET rating = ?, comment = ? WHERE rt_id = ?");
        if (!$stmt->execute([$rating, htmlspecialchars($comment), $rt_id])) {
            print_r($stmt->errorInfo()); // Affiche les erreurs SQL
            exit();
        }

        // Vérification du nombre d'images existantes
        $image_stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_rating_images WHERE rt_id = ?");
        $image_stmt->execute([$rt_id]);
        $image_count = $image_stmt->fetchColumn();

        // Si l'utilisateur a déjà 2 images, empêcher l'ajout de nouvelles images
        if ($image_count >= 2) {
            $error_message = "Vous avez déjà atteint la limite de 2 images. Supprimez une image avant d'ajouter de nouvelles photos.";
        } else {
            // Vérifier si des images sont envoyées
            if (!empty($_FILES['images']['name'][0])) {
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                $uploaded_count = 0;

                foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                    // Vérifier s'il reste de la place pour ajouter des images
                    if ($uploaded_count >= 2 - $image_count) break;

                    $file_name = $_FILES['images']['name'][$key];
                    $file_tmp = $_FILES['images']['tmp_name'][$key];
                    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                    if (in_array($file_ext, $allowed_extensions)) {
                        $target_dirs ="uploads/";
                        $new_image_name = uniqid() . "_" . basename($file_name);
                        $target_files = $target_dirs . $new_image_name;

                        if (move_uploaded_file($file_tmp, $target_files)) {
                            // Vérifier si l'image est déjà présente avant l'ajout
                            $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_rating_images WHERE rt_id = ? AND image_path = ?");
                            $check_stmt->execute([$rt_id, $target_files]);
                            $image_exists = $check_stmt->fetchColumn();

                            if (!$image_exists) {
                                $stmt = $pdo->prepare("INSERT INTO tbl_rating_images (rt_id, image_path) VALUES (?, ?)");
                                $stmt->execute([$rt_id, $target_files]);
                                $uploaded_count++;
                            }
                        }
                    }
                }
            }
        }

        header("Location: edit_review.php?id=" . $p_id);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier mon avis</title>
</head>
<body>

<h2>Modifier mon avis</h2>

<?php if (isset($error_message)): ?>
    <p style="color: red;"><?php echo htmlspecialchars($error_message); ?></p>
<?php endif; ?>

<?php if (isset($message)): ?>
    <p style="color: red;"><?php echo htmlspecialchars($message); ?></p>
<?php endif; ?>

<form action="" method="post" enctype="multipart/form-data">
    <label>Note :</label>
    <select name="rating">
        <?php for ($i = 1; $i <= 5; $i++): ?>
            <option value="<?= $i ?>" <?= ($review['rating'] == $i) ? 'selected' : ''; ?>><?= $i ?> étoiles</option>
        <?php endfor; ?>
    </select>

    <label>Commentaire :</label>
    <textarea name="comment"><?php echo htmlspecialchars($review['comment']); ?></textarea>

    <h3>Images existantes :</h3>
    <?php foreach ($review_images as $image) : ?>
        <div style="display: inline-block; margin: 10px; text-align: center;">
            <img src="<?php echo htmlspecialchars($image['image_path']); ?>" width="100" style="cursor: pointer;" onclick="changeImage(<?= $image['image_id']; ?>)">
            <br>
            <button type="submit" name="delete_image" value="<?= $image['image_id']; ?>">Supprimer</button>
        </div>
    <?php endforeach; ?>

    <?php if ($show_input): ?>
        <label>Ajouter de nouvelles images (Max: 2) :</label>
        <input type="file" name="images[]" id="imageInput" multiple accept="image/*">
        <div id="imagePreviews"></div>
    <?php else: ?>
        <p style="color: red;">Vous devez supprimer une image existante avant d'ajouter de nouvelles images.</p>
    <?php endif; ?>

    <button type="submit" name="update_review">Mettre à jour</button>
</form>

<script>
   document.addEventListener("DOMContentLoaded", function () {
    const form = document.querySelector('form');
    const fileInput = document.getElementById("imageInput");
    const previewContainer = document.getElementById("imagePreviews");
    const maxImages = 2;

    form.addEventListener("submit", function (event) {
        const files = fileInput.files;

        // Vérifier si le nombre d'images dépasse la limite
        if (files.length > maxImages) {
            alert("Vous ne pouvez télécharger que " + maxImages + " images maximum.");
            event.preventDefault(); // Empêcher l'envoi du formulaire
            return;
        }
    });

    fileInput.addEventListener("change", function () {
        const files = fileInput.files;

        // Vérifier si le nombre d'images dépasse la limite
        if (files.length > maxImages) {
            alert("Vous ne pouvez télécharger que " + maxImages + " images maximum.");
            fileInput.value = ""; // Réinitialiser l'input file
            previewContainer.innerHTML = ""; // Réinitialiser l'aperçu
            return;
        }

        // Réinitialiser l'aperçu à chaque nouvelle sélection
        previewContainer.innerHTML = "";

        // Ajouter les images sélectionnées à l'aperçu
        for (let i = 0; i < files.length; i++) {
            const reader = new FileReader();

            reader.onload = function (e) {
                const img = document.createElement("img");
                img.src = e.target.result;
                img.width = 100;
                img.style.margin = "5px";

                // Ajouter l'image à l'aperçu si elle n'existe pas déjà
                const existingImages = previewContainer.getElementsByTagName("img");
                let isDuplicate = false;
                for (let j = 0; j < existingImages.length; j++) {
                    if (existingImages[j].src === img.src) {
                        isDuplicate = true;
                        break;
                    }
                }

                if (!isDuplicate) {
                    previewContainer.appendChild(img); // Ajouter l'image si elle n'est pas un doublon
                }
            };

            reader.readAsDataURL(files[i]);
        }
    });
});
</script>

</body>
</html>


</body>
</html>



</body>
</html>





  <?php } else {
        echo "<p style='color:red; font-weight:bold;'>Vous n'avez pas acheté ce produit.</p>";
    }
} catch (PDOException $e) {
    echo "Erreur de base de données : " . $e->getMessage();
}
?>

<?php endif; ?>
        </div>










        




 <?php
                                          }




                                      } else {
                                          echo '<div class="no-comments">';
                                          echo '<i class="fa fa-comment-slash"></i>'; // Updated icon for no comments
                                          echo '<span>pas de commentaire pour c\'est produit</span>';
                                          echo '</div>';
                                      }
                                      
                                      ?>

<?php
// Fetch the total number of comments to know if there's more to display
$statement = $pdo->prepare("SELECT * FROM tbl_rating WHERE p_id=?");
$statement->execute(array($_REQUEST['id']));
$total_comments = $statement->rowCount();

// Display the "See More" button only if there are more than 3 comments
if ($total_comments > 3) {
    echo '<a href="all_comments.php?product_id=' . $_REQUEST['id'] . '" id="see-more-btn" ><button class="add-cart-btn_avis">Voir plus</button></a>';
}
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">

            <!-- AVIS End --> 










  <h2 class="title">Produits connexes</h2>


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





























</body>
</html>







 






    







  
  <?php require_once('partials/footer.php'); ?>
  <script src="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.js"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
function toggleReviewForm() {
    var reviewForm = document.getElementById('review-form_modif');
    if (reviewForm.style.display === 'none' || reviewForm.style.display === '') {
        reviewForm.style.display = 'block';
    } else {
        reviewForm.style.display = 'none';
    }
}

function closeReviewForm() {
    document.getElementById('review-form_modif').style.display = 'none';
}
</script>


<script>
document.addEventListener("DOMContentLoaded", function () {
    const notyf = new Notyf({
        duration: 4000,
        position: { x: 'right', y: 'top' },
        ripple: true
    });

    document.querySelectorAll(".delete-comment").forEach(button => {
        button.addEventListener("click", function (e) {
            e.preventDefault();
            const commentId = this.getAttribute("data-id");
            const redirectUrl = encodeURIComponent(window.location.href); // Récupère l'URL actuelle

            Swal.fire({
                title: "Êtes-vous sûr ?",
                text: "Cette action est irréversible !",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#d33",
                cancelButtonColor: "#3085d6",
                confirmButtonText: "Oui, supprimer",
                cancelButtonText: "Annuler"
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch("supprimer.php", {
                        method: "POST",
                        headers: { "Content-Type": "application/x-www-form-urlencoded" },
                        body: `id_commentaire=${commentId}&redirect_url=${redirectUrl}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === "success") {
                            notyf.success(data.message);
                            setTimeout(() => {
                                window.location.href = data.redirect; // Redirection propre avec paramètres
                            }, 1000);
                        } else {
                            notyf.error(data.message);
                        }
                    })
                    .catch(error => {
                        notyf.error("Une erreur est survenue.");
                    });
                }
            });
        });
    });
});
</script>



<script>
    document.addEventListener("DOMContentLoaded", function () {
        const notyf = new Notyf({
            duration: 4000,
            position: { x: 'right', y: 'top' },
            ripple: true
        });

        // Vérifier si le bouton "Déjà commenté" existe
        const alreadyCommentedBtn = document.getElementById("alreadyCommentedBtn");
        if (alreadyCommentedBtn) {
            alreadyCommentedBtn.addEventListener("click", function () {
                notyf.error("Vous avez déjà commenté ce produit.");
            });
        }
    });
</script>
  
   <script>
        function toggleForm() {
            var form = document.getElementById('review-form');
            form.style.display = form.style.display === 'none' || form.style.display === '' ? 'block' : 'none';
        }

  

    </script>
<script>
  $(document).ready(function() {
  $('.like-btn, .dislike-btn').on('click', function(e) {
      e.preventDefault();
      var $this = $(this);
      var id = $this.data('id');
      var action = $this.hasClass('like-btn') ? 'like' : 'dislike';
      
      $.ajax({
          url: 'update_votes.php',
          type: 'POST',
          data: {
              id: id,
              action: action
          },
          success: function(response) {
              var data = JSON.parse(response);
              $('.like-count').text(data.likes);
              $('.dislike-count').text(data.dislikes);
          }
      });
  });
});

</script>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function() {
        $(".edit-btn").click(function() {
            var reviewCard = $(this).closest(".review-cards");
            var reviewerName = reviewCard.find("strong").text().trim();
            var ratingStars = reviewCard.find(".stars").text().trim();
            
            // Conversion des étoiles en une valeur numérique
            var ratingValue = ratingStars.length; // 5 étoiles => 5, 4 étoiles => 4, etc.

            // Ouvrir le formulaire et remplir les champs
            $("#review-form").show();
            $("#review-name").val(reviewerName);
            $("#review-rating").val(ratingValue);
        });

        $(".btn-secondary").click(function() {
            $("#review-form").hide();
        });

    });
</script>

<script>
  document.querySelectorAll('.color-circle').forEach(circle => {
    circle.addEventListener('click', function() {
      document.querySelectorAll('.color-circle').forEach(c => c.classList.remove('selected'));
      this.classList.add('selected');
    });
  });

  document.querySelectorAll('.thumbnail').forEach(thumbnail => {
    thumbnail.addEventListener('click', function() {
      let mainImage = document.getElementById('main-image');
      
      // Ajout d'un effet de transition fluide
      mainImage.style.opacity = '0';

      setTimeout(() => {
        mainImage.src = this.src;
        mainImage.style.opacity = '1';
      }, 300);

      document.querySelectorAll('.thumbnail').forEach(t => t.classList.remove('active'));
      this.classList.add('active');
    });
  });
</script>

<!-- JavaScript -->
<script>
  document.getElementById('image-upload').addEventListener('change', function(event) {
    let preview = document.getElementById('image-preview');
    let warning = document.getElementById('image-warning');
    preview.innerHTML = ''; // Efface l'aperçu précédent

    // Afficher un avertissement si plus de 2 images sont sélectionnées
    if (event.target.files.length > 2) {
      warning.style.display = 'block';
      event.target.value = '';  // Réinitialise le champ de sélection
      return;
    } else {
      warning.style.display = 'none';
    }

    // Afficher l'aperçu des images sélectionnées
    Array.from(event.target.files).forEach((file, index) => {
      let reader = new FileReader();
      reader.onload = function(e) {
        let imgContainer = document.createElement('div');
        imgContainer.style.position = 'relative';

        let img = document.createElement('img');
        img.src = e.target.result;
        imgContainer.appendChild(img);

        // Bouton de suppression
        let removeBtn = document.createElement('span');
        removeBtn.innerHTML = '&times;';
        removeBtn.classList.add('remove-image');
        removeBtn.onclick = function() {
          imgContainer.remove();
        };

        imgContainer.appendChild(removeBtn);
        preview.appendChild(imgContainer);
      };
      reader.readAsDataURL(file);
    });
  });
</script>

<script>
// Script pour mettre à jour la note sélectionnée et les étoiles
document.querySelectorAll('.rating').forEach((input) => {
  input.addEventListener('change', function() {
      // Mettre à jour le nombre d'étoiles sélectionnées
      document.getElementById('rating-value').textContent = this.value;

      // Mettre en surbrillance les étoiles sélectionnées et les précédentes
      document.querySelectorAll('.rating-label').forEach((label) => {
          label.classList.remove('highlighted');
          if (label.getAttribute('data-value') <= this.value) {
              label.classList.add('highlighted');
          }
      });
  });
});
</script>
 <script>
 function toggleFAQ(questionId) {
  var faqBody = document.getElementById('question' + questionId);
  var toggleButton = faqBody.previousElementSibling.querySelector('.faq-toggle');
  var faqText = faqBody.previousElementSibling.querySelector('.faq-text');

  // Toggle visibility of the answer with smooth transition
  if (faqBody.style.display === "block") {
    faqBody.style.display = "none";
    faqBody.classList.remove('open');
    toggleButton.classList.remove('open');
    faqText.classList.remove('open');
  } else {
    faqBody.style.display = "block";
    faqBody.classList.add('open');
    toggleButton.classList.add('open');
    faqText.classList.add('open');
  }
}


</script>
<style>
        .p-quantity {
    background: #ffffff; /* Fond blanc propre */
    paddings: 15px;
    border-radiuss: 8px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
}
.p-quantity label {
    font-weight: 700;
    font-size: 14px;
    color: #000; /* Noir */
    min-width: 80px;
    margin-bottom: 0;
}
.custom-select {
    border: 2px solid #ddd;
    border-radius: 6px;
    padding: 8px;
    width: 100%;
    transition: all 0.3s ease-in-out;
}
.custom-select:focus {
    border-color: #007bff;
    box-shadow: 0px 0px 5px rgba(0, 123, 255, 0.3);
}

.d-flex {
    display: flex;
    align-items: center;
}

.me-2 {
    margin-right: 10px;
}

.mb-2 {
    margin-bottom: 10px;
}

.flex-grow-1 {
    flex-grow: 1;
}

.p-quantity label {
    font-weight: 700;
    font-size: 14px;
    color: #000; /* Noir */
    min-width: 80px;
    margin-bottom: 0;
}

.custom-select,
.qty-input {
    border: 2px solid #ddd;
    border-radius: 6px;
    padding: 8px;
    width: 17.5%;
    transition: all 0.3s ease-in-out;
}

.custom-select:focus,
.qty-input:focus {
    border-color: #007bff;
    box-shadow: 0px 0px 5px rgba(0, 123, 255, 0.3);
}


.d-flex {
    display: flex;
    align-items: center;
}

.me-2 {
    margin-right: 10px;
}

.mb-2 {
    margin-bottom: 10px;
}


.flex-grow-1 {
    flex-grow: 1;
}

.label-fixed {
    font-weight: 700;
    font-size: 14px;
    color: #000; /* Noir */
     flex-shrink: 0; /* Empêche le rétrécissement */
      width: 90px; /* Largeur fixe pour aligner les labels */
    text-align: left;
}






.custom-select:focus,
.qty-input:focus {
    border-color: #007bff;
    box-shadow: 0px 0px 5px rgba(0, 123, 255, 0.3);
}

.d-flex {
    display: flex;
    align-items: center;
}

.mb-2 {
    margin-bottom: 10px;
}


.thumbnail-containers {
  display: flex;
  justify-content: center; /* Centre horizontalement */
  align-items: center; /* Aligne verticalement */
  gap: 10px; /* Espacement entre les miniatures */
  margin-top: 10px;
}

.thumbnail {
  width: 50px;
  height: 50px;
  cursor: pointer;
  border: 2px solid transparent;
  transition: transform 0.3s ease, border-color 0.3s ease;
}

.thumbnail:hover, .thumbnail.active {
  transform: scale(1.1); /* Zoom léger au survol */
  border-color: black;
}




  .thumbnail-container {
    display: flex;
    gap: 10px;
    margin-top: 10px;
  }
  .thumbnail {
    width: 50px;
    height: 50px;
    cursor: pointer;
    border: 2px solid transparent;
    transition: border 0.3s ease;
  }
  .thumbnail:hover, .thumbnail.active {
    border: 2px solid #ff8f9c;
  }
  .color-circle {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: inline-block;
    cursor: pointer;
    border: 2px solid #ccc;
  }
  .color-circle:hover, .color-circle.selected {
    border: 2px solid black;
  }
  .showcase-banner img {
    transition: opacity 0.3s ease-in-out;
  }



/* Style général pour la FAQ */
.faq {
  width: 100%;
  max-widths: 100%;
  font-family: "Poppins", sans-serif;
  line-height: 1.7;
  paddings: 10px;
}

/* Ajustement pour les petits écrans */
@media (min-width: 768px) {
  .faq {
    width: 100%;
  }
}


.faq-section {
  margin-bottom: 40px;
}

.faq-section-title {
  padding: 0px;
  margin: auto;
  font-size: 15px;
  background: #fff;
  color: #454545;
  margin-top: 25px;
  letter-spacing:1px;
  font-family:"Poppins", sans-serif;
  text-align: center;
  text-transform: uppercase;
  margin-bottom: 50px;

}

.faq-item {
  background-color: #fff;
  border-radius: 8px;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
  margin-bottom: 20px;
  overflow: hidden;
  transition: box-shadow 0.3s ease;
}

.faq-item:hover {
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
}

.faq-heading {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 15px;
  font-size: 20px;
  sfont-weight: bolds;
  color: #333;
  background-color: #f4f4f4;
  border-tops: 4px solid #007bff;
  cursor: pointer;
  transition: background-color 0.3s ease, color 0.3s ease;
}

.faq-headings:hover {
  background-color: #007bff;
  color: #fff;
}

.faq-text {
  flex-grow: 1;
}

.faq-toggle {
  font-size: 22px;
  color:#ff8f9c;
  font-weights: bolds;
  transition: transform 0.3s ease;
}

.faq-toggle::before {
  content: " +";
}

.faq-toggle.open::before {
  content: " −";
  color: #ff8f9c;
  transform: rotate(180deg);
}

.faq-body {
  display: none;
  padding: 15px;
  font-size: 16px;
  color: #555;
  background-color: #fafafa;
  border-left: 3px solid #ff8f9c;
  margin: 0;
  transition: max-height 0.4s ease-out, padding 0.4s ease-out;
}

.faq-body p {
  margin: 0;
}

.faq-body.open {
  display: block;
  max-height: 500px;
  padding: 15px;
  transition: max-height 0.5s ease-in;
}
.faq-text {
  cursor: pointer;
  font-size: 14px;
  color: #333;
  transition: color 0.3s ease;
}

.faq-text:hover {
  color:  #ff8f9c; /* Changer la couleur au survol pour plus d'interaction visuelle */
}




.title-bars {
    width: 50px;
    height: 3px;
    background-color: #ff8f9c;
    margin: 10px auto 0;
}




.faq-section-title {
   
    color: #454545;
    font-family: "Poppins", sans-serif;
    text-align: center;
    text-transform: uppercase;
    margin-bottom: 20px;
    position: relative;
}

.faq-section-title::after {
    content: "";
    display: block;
    width: 50px; /* Longueur du bar */
    height: 3px; /* Épaisseur du bar */
    background-color:  #ff8f9c; /* Couleur du bar */
    margin: 10px auto 0; /* Centrage et espacement */
}

.faq-body {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.4s ease-out, padding 0.4s ease-out;
    padding: 0 15px;
    background-color: #f9f9f9;
    
    
}


.faq-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    cursor: pointer;
    padding: 10px 15px;
    background-color: #eee;
    
}

.faq-body {
  max-height: 0;
  overflow: hidden;
  transition: max-height 0.5s ease-out, opacity 0.3s ease-in-out;
  opacity: 0;
}

.faq-body.open {
  max-height: 500px; /* Ajuste selon la taille du contenu */
  opacity: 1;
}




 .containers {
  display: grid;
  grid-template-columns: repeat(12, 1fr);
  gap: 20px;
  paddingS: 20px;
}

/* Style des colonnes */
.boxs {
  background-color: #f0f0f0;
  padding: 20px;
  text-align: center;
  border-radius: 8px;
}

/* Layout pour les grands écrans */
.box:first-child {
  grid-column: span 4; /* La première box occupe 4 colonnes */
}

.box:last-child {
  grid-column: span 8; /* La deuxième box occupe 8 colonnes */
}

/* Responsive : Maintenir 4/8 colonnes à 768px */
@media (max-width: 768px) {
  .containers {
    grid-template-columns: repeat(12, 1fr);
  }

  .box:first-child {
    grid-column: span 12; /* La première box prend 4 colonnes */
  }

  .box:last-child {
    grid-column: span 12; /* La deuxième box prend 8 colonnes */
  }
}



 .rating-summary {
  margin-top: 20px;
  font-family: Arial, sans-serif;
}

.rating-average {
  font-size: 20px; /* Increased font size for better visibility */
  font-weight: bold;
  color: #333;
  margin-bottom: 10px;
}

.average-rating {
  color: #f1c40f; /* Yellow color for the average rating */
  font-size: 22px; /* Increased font size for average rating */
}

.rating-distribution {
  margin-bottom: 20px;
}

.rating-bar-container {
  width: 100%;
  margin-bottom: 10px; /* Reduced margin for tighter spacing */
  display: flex;
  align-items: center; /* Align items vertically centered */
  position: relative;
}

.rating-starsT {
  font-size: 14px; /* Slightly smaller font size for stars */
  colors: #f1c40f; /* Yellow color for stars */
  margin-right: 10px; /* Space between stars and progress bar */
}

.rating-bar {
  width: 100%;
  background-color: #e0e0e0; /* Light gray for the background of the bar */
  border-radius: 5px;
  height: 10px; /* Smaller height for compact bars */
  position: relative;
}

.rating-bar-fill {
  height: 100%;
  background-color: #f1c40f; /* Yellow color for the filled part of the bar */
  border-radius: 5px;
  position: absolute;
  top: 0;
  left: 0;
}

.rating-comment-count {
  font-size: 12px;
  color: #333;
  margin-left: 10px; /* Space between progress bar and comment count */
}

.rating-percentage {
  font-size: 12px;
  color: #333;
  margin-left: auto; /* Push percentage to the far right */
}

.rating-overall {
  font-size: 16px; /* Increased font size for overall rating */
  font-weight: bold;
  color: #333;
  margin-top: 20px; /* Space above the total reviews section */
}

.total-reviews {
  font-size: 18px; /* Font size for total number of reviews */
  color: #333;
}

.row {
    display: flex;
    flex-wrap: wrap;
    gap: 10px; /* Ajoute un espace entre les colonnes */
}

.col-md-6 {
    width: 50%; /* Sur écrans larges */
}

/* Sur mobile (moins de 768px), chaque colonne prend toute la largeur */
@media (max-width: 767px) {
    .col-md-6 {
        width: 100%;
    }
}

 body {
            background-colors: #f8f9fa;
        }
        .review-container {
            max-widths: 700px;
            margin: auto;
        }
        .review-card {
            border: none;
            border-radius: 10px;
            padding: 15px;
            background: #fff;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 15px;
        }
        .review-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .review-header img {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            margin-right: 10px;
        }
        .review-body img {
            max-width: 60px;
            border-radius: 5px;
            margin-top: 10px;
        }
        .review-actions {
            display: flex;
            gap: 15px;
            justify-content: end;
        }
        .review-actions span {
            cursor: pointer;
            color: #6c757d;
            transition: color 0.3s;
        }
        .review-actions span:hover {
            color: #007bff;
        }
        .stars {
            color: #f1c40f;
            text-align: left;
        }
        .review-feedback {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
        .review-feedback span {
            cursor: pointer;
            color: #6c757d;
            transition: color 0.3s;
        }
        .review-feedback span:hover {
            color: #007bff;
        }
        #review-form {
            display: none;
            border-radius: 10px;
            width:100%;
            padding: 15px;
            background: #fff;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        /* Additional Styling */
        .title-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .btn-reviews {
            font-size: 16px;
        }


.add-cart-btn_avis {
  background: var(--salmon-pink);
  padding: 8px 15px;
  color: var(--white);
  font-weight: var(--fs-9);
  font-weight: var(--weight-700);
  text-transform: uppercase;
  -webkit-border-radius: var(--border-radius-md);
          border-radius: var(--border-radius-md);
  margin-bottoms: 15px;
  -webkit-transition: var(--transition-timing);
  -o-transition: var(--transition-timing);
  transition: var(--transition-timing);
}

.add-cart-btn_avis:hover {
  background: var(--eerie-black);
  color: var(--white);
}

        /* Horizontal line styling */
         hr {
            width: 100%;
            border: 1px solid #f0f0f0;
            margin-tops: 5px;
        }


.title-container h3 {
  color: var(--eerie-black);
  font-size: var(--fs-7);
  font-weight: var(--weight-600);
  text-transform: capitalize;
  white-space: nowrap;
  overflow: hidden;
  -o-text-overflow: ellipsis;
     text-overflow: ellipsis;
  margin-bottoms: 2px;
}
.no-comments {
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: #f9f9f9;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    padding: 15px;
    font-family: 'Arial', sans-serif;
    color: #555;
    font-size: 16px;
    max-width: 500px;
    margin: 20px auto;
}

.no-comments i {
    font-size: 24px;
    color: #f44336; /* Red color for the icon */
    margin-right: 10px;
}

.no-comments span {
    font-weight: bold;
    color: #333;
}

.image-input {
    display: none;
  }
  .image-label {
    background-color: #007bff;
    color: #fff;
    padding: 10px;
    border-radius: 5px;
    cursor: pointer;
    display: inline-block;
  }
  .image-preview {
    display: flex;
    gap: 15px;
    margin-top: 15px;
    flex-wrap: wrap;
  }
  .image-preview img {
    max-width: 100px;
    max-height: 100px;
    object-fit: cover;
    border-radius: 5px;
    margin-right: 5px;
    position: relative;
  }
  .remove-image {
    position: absolute;
    top: -5px;
    right: -5px;
    background-color: rgba(255, 0, 0, 0.7);
    color: white;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    text-align: center;
    line-height: 20px;
    cursor: pointer;
  }

   .rating-summary {
        text-align: center;
    }
    .average-rating {
        font-size: 28px;
        color: #fcb941;
        font-weight: bold;
        margin-bottom: 5px;
    }
    .rating-stars-container, .rating-stars {
        display: flex;
        justify-content: center;
    }
    .star {
        font-size: 14px;
        color: #fcb941;
        margin-right: 2px;
    }
    .star.empty {
        color: #ccc;
    }
    .total-reviews {
        font-size: 12px;
        color: #555;
    }
    .rating-label {
        font-weight: bold;
        display: block;
        margin-bottom: 5px;
    }
    .rating-bar-container {
        display: flex;
        align-items: center;
        margin-bottom: 3px;
    }
    .rating-bar {
        flex: 1;
        height: 2px;
        background-color: #e0e0e0;
        border-radius: 2px;
        overflow: hidden;
        max-width: 80px;
        margin-right: 6px;
        position: relative;
    }
    .rating-bar-fill {
        height: 100%;
        background-color: #fcb941;
        border-radius: 2px;
        transition: width 0.5s ease-in-out;
    }
    .rating-bar-placeholder {
        flex: 1;
        max-width: 80px;
        height: 2px;
        visibility: hidden;
    }
    .rating-percentage {
        font-size: 12px;
        font-weight: bold;
        color: #444;
        min-width: 28px;
    }
       .rating-bar {
    height: 2.5px !important;
    max-width: 100% !important;
}





.rating-summary {
  margin-top: 20px;
  font-family: Arial, sans-serif;
}

.rating-average {
  font-size: 16px;
  font-weight: bold;
  color: #333;
  margin-bottom: 10px;
}

.rating-distribution {
  margin-bottom: 20px;
}

.rating-bar-container {
  width: 100%;
  margin-bottom: 10px; /* Reduced margin for tighter spacing */
  display: flex;
  align-items: center; /* Align items vertically centered */
  position: relative;
}

.rating-starsT {
  font-size: 14px; /* Slightly smaller font size for stars */
  color: #f1c40f; /* Yellow color for stars */
  margin-right: 10px; /* Space between stars and progress bar */
}

.rating-bar {
  width: 100%;
  background-color: #e0e0e0; /* Light gray for the background of the bar */
  border-radius: 5px;
  height: 10px; /* Smaller height for compact bars */
  position: relative;
}

.rating-bar-fill {
  height: 100%;
  background-color: #f1c40f; /* Yellow color for the filled part of the bar */
  border-radius: 5px;
  position: absolute;
  top: 0;
  left: 0;
}

.rating-comment-count {
  font-size: 12px;
  color: #333;
  margin-left: 10px; /* Space between progress bar and comment count */
}

.rating-percentage {
  font-size: 12px;
  color: #333;
  margin-left: auto; /* Push percentage to the far right */
}

.rating-overall {
  font-size: 14px;
  font-weight: bold;
  color: #333;
}

 .comment-icon {
      margin-right: 5px;
      color: #007bff; /* La couleur de l'icône */
  }

  .images {
  text-align: center;
  margin-bottom: 15px;
}

.pro {
  display: inline-block;
  position: relative;
}

.pro img {
  height: 50px;
  width: 50px;
  margin-left: 35px;
  border-radius: 50%;
  object-fit: cover; /* Ensures the image is fully contained within the circle */
  box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1); /* Adds a subtle shadow for a professional look */
}

h4 {
  font-size: 18px;
  font-weight: bold;
  margin-top: 10px;
  color: #333;
  text-align: scenter;
}

h4 a {
  text-decoration: none;
  color: #333; /* Dark color for professionalism */
  transition: color 0.3s ease;
}

h4 a:hover {
  color: #007bff; /* Optional: Changes the color on hover for interactivity */
}

  .review-actiona {
  text-decoration: none;
  color: #333;
  margin-right: 15px;
}

.review-actionai {
  margin-right: 5px;
}

.review-actiona:hover {
  color: #007bff;
}

.review-action.like-count,
.review-action.dislike-count {
  font-weight: bold;
}

 .highlight {
  color: blue;
  font-weight: bold;
}
.no-comments {
  display: flex;
  align-items: center;
  font-size: 16px;
  color: #888; /* Gray color */
  margin-top: 10px;
}

.no-comments i {
  font-size: 20px;
  margin-right: 8px;
  color: #ff6666; /* Red color for the icon */
}

.no-comments span {
  font-weight: sbold;
}
/* Style pour masquer les boutons radio et afficher les étoiles jaunes */
.rating {
  display: none;
}

.rating-label {
  font-size: 24px; /* Réduire la taille des étoiles */
  color: #ccc;
  cursor: pointer;
}

.rating-label.highlighted {
  color: #ffcc00;
}

/* Style pour afficher la note sélectionnée */
.selected-rating {
  font-size: 18px;
  margin-bottom: 10px;
  font-weight: bold;
}

/* Style pour le champ textarea */
.form-control {
  width: 100%;
  padding: 10px;
  border: 1px solid #ddd;
  border-radius: 5px;
  font-size: 16px;
  color: #333;
}

.form-control:focus {
  border-color: #007bff;
  box-shadow: 0 0 8px rgba(0, 123, 255, 0.25);
}

/* Style pour le bouton submit */
.btn-default {
  background-color: #007bff;
  color: #fff;
  padding: 10px 20px;
  border: none;
  border-radius: 5px;
  font-size: 16px;
  cursor: pointer;
  transition: background-color 0.3s ease;
}

.btn-default:hover {
  background-color: #0056b3;
}

/* Style pour le label de description de la sélection des étoiles */
.rating-description {
  font-size: 16px;
  color: #333;
  margin-bottom: 10px;
  display: block;
  font-weight: bold;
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
 .rating-section {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.rating-group {
    display: flex;
    align-items: center;
    gap: 5px; /* Ajuste l'espacement entre les étoiles */
}

.rating-label {
    font-size: 24px; /* Taille des étoiles */
    cursor: pointer;
}

/* Cache les boutons radio */
.rating {
    display: none;
}

/* Style pour les étoiles lorsqu'elles sont sélectionnées */
.rating-label:hover,
.rating:checked + .rating-label {
    color: gold;
}


/* Styliser le textarea */
.form-group textarea {
    width: 100%; /* Prend toute la largeur disponible */
    max-width: 600px; /* Limite la largeur pour un meilleur affichage */
    height: 120px; /* Ajuste la hauteur */
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 16px;
    resize: none; /* Empêche le redimensionnement */
    outline: none;
    transition: border 0.3s ease-in-out;
}

.form-group textarea:focus {
    border-color: #007bff; /* Bleu Bootstrap */
    box-shadow: 0 0 5px rgba(0, 123, 255, 0.5);
}

/* Styliser le bouton de soumission */
.add-cart-btn_avis {
    display: block;
    width: 150px; /* Réduit la largeur */
   
    cursor: pointer;
    transition: background 0.3s ease-in-out;
}



.image-preview div {
    position: relative;
    display: inline-block;
}

.remove-image {
    position: absolute;
    top: 5px;
    right: 5px;
    background: red;
    color: white;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    text-align: center;
    cursor: pointer;
    font-weight: bold;
    line-height: 20px;
}

    /* Styliser l'input file */
.image-input {
    display: block;
    margin-top: 5px;
}

/* Zone d'aperçu des images */
.image-preview {
    display: flex;
    gap: 10px;
    margin-top: 10px;
    flex-wrap: wrap;
}

/* Miniatures des images */
.image-preview img {
    width: 80px;
    height: 80px;
    object-fit: cover;
    border-radius: 5px;
    border: 1px solid #ccc;
    padding: 2px;
}

/* Style pour masquer les boutons radio et afficher les étoiles jaunes */
.rating {
  display: none;
}

.rating-label {
  font-size: 24px; /* Réduire la taille des étoiles */
  color: #ccc;
  cursor: pointer;
}

.rating-label.highlighted {
  color: #ffcc00;
}

/* Style pour afficher la note sélectionnée */
.selected-rating {
  font-size: 18px;
  margin-bottom: 10px;
  font-weight: bold;
}

/* Style pour le champ textarea */
.form-control {
  width: 100%;
  padding: 10px;
  border: 1px solid #ddd;
  border-radius: 5px;
  font-size: 16px;
  color: #333;
}

.form-control:focus {
  border-color: #007bff;
  box-shadow: 0 0 8px rgba(0, 123, 255, 0.25);
}

/* Style pour le bouton submit */
.btn-default {
  background-color: #007bff;
  color: #fff;
  padding: 10px 20px;
  border: none;
  border-radius: 5px;
  font-size: 16px;
  cursor: pointer;
  transition: background-color 0.3s ease;
}

.btn-default:hover {
  background-color: #0056b3;
}

/* Style pour le label de description de la sélection des étoiles */
.rating-description {
  font-size: 16px;
  color: #333;
  margin-bottom: 10px;
  display: block;
  font-weight: bold;
}
</style>