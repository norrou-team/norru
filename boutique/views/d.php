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
    $statement->execute(array($_REQUEST['id'],$_SESSION['customer']['cust_id']));
    $total = $statement->rowCount();
    
    if($total) {
        $error_message = 'LANG_VALUE_68'; 
    } else {
        $statement = $pdo->prepare("INSERT INTO tbl_rating (p_id,cust_id,comment,rating) VALUES (?,?,?,?)");
        $statement->execute(array($_REQUEST['id'],$_SESSION['customer']['cust_id'],$_POST['comment'],$_POST['rating']));
        $success_message = 'poster';    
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

if(isset($_POST['form_add_to_cart'])) {

    // getting the currect stock of this product
    $statement = $pdo->prepare("SELECT * FROM tbl_product WHERE p_id=?");
    $statement->execute(array($_REQUEST['id']));
    $result = $statement->fetchAll(PDO::FETCH_ASSOC);                           
    foreach ($result as $row) {
        $current_p_qty = $row['p_qty'];
    }
    if($_POST['p_qty'] > $current_p_qty):
        $temp_msg = 'Sorry! There are only '.$current_p_qty.' item(s) in stock';
        ?>
        <script type="text/javascript">alert('<?php echo $temp_msg; ?>');</script>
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
           $error_message1 = 'This product is already added to the shopping cart.';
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

            $success_message1 = 'Product is added to the cart successfully!';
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

        $success_message1 = 'Product is added to the cart successfully!';
    }
    endif;
}
?>

<?php
/*if($error_message1 != '') {
    echo "<script>alert('".$error_message1."')</script>";
}
if($success_message1 != '') {
    echo "<script>alert('".$success_message1."')</script>";
    header('location: detail.php?id='.$_REQUEST['id'].'&boutique='.$_GET['boutique'].'' );
}*/
?>  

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
    </div>
  </div>
  <!-- Breadcrumbs End --> 
  <!-- Main Container -->
  <section class="main-container col1-layout wow bounceInUp animated">
    <div class="main container">
      <div class="col-main">
        <div class="row">
          <div class="product-view">
            <div class="product-next-prev"> <a class="product-next" href="#"><span></span></a> <a class="product-prev" href="#"><span></span></a> </div>
            <div class="product-essential">
              <form action="#" method="post" id="product_addtocart_form">
                <input name="form_key" value="6UbXroakyQlbfQzK" type="hidden">
                <div class="product-img-box col-sm-4 col-xs-12">
                  <div class="new-label new-top-left"> New </div>
                  <div class="product-image">
                    <div class="large-image"> <a href="admin_fin/assets/uploads/<?php echo $p_featured_photo; ?>" class="cloud-zoom" id="zoom1"> <img src="admin_fin/assets/uploads/<?php echo $p_featured_photo; ?>" alt="product image"> </a> </div>
                    <div class="flexslider flexslider-thumb">
                      <ul class="previews-list slides">
                        
                        <?php
            $statement = $pdo->prepare("SELECT * FROM tbl_product_photo WHERE p_id=?");
            $statement->execute(array($_REQUEST['id']));
            $result = $statement->fetchAll(PDO::FETCH_ASSOC);

            $_p = $pdo->prepare("SELECT * FROM tbl_product WHERE p_id = ?");
            $_p->execute(array($_REQUEST['id']));
            $_id = $_p->fetch();

            foreach ($result as $row) {
                ?>
                
                        <li><a href="admin_fin/assets/uploads/product_photos/<?php echo $_id['nom_boutique']; ?>/<?php echo $row['photo']; ?>" class='cloud-zoom-gallery' rel="useZoom: 'zoom1', smallImage: 'admin_fin/assets/uploads/product_photos/<?php echo $_id['nom_boutique']; ?>/<?php echo $row['photo']; ?>' "><img src="admin_fin/assets/uploads/product_photos/<?php echo $_id['nom_boutique']; ?>/<?php echo $row['photo']; ?>" alt = "Thumbnail 1"/></a></li>
                          <?php
            }
            ?> 
                      </ul>
                    </div>
                  </div>
                  <!-- end: more-images --> 
                </div>
                <div class="product-shop col-sm-8 col-xs-12">
                  <div class="product-name">
                    <h1><?php echo $p_name; ?></h1>
                  </div>

                  <?php if ($tot_rating > 0): ?>
                  <div class="ratings">
                    <div class="rating-box">
                      <div style="width:<?php echo ($avg_rating / 5) * 100; ?>%;" class="rating"></div>
                    </div>
                    <p class="rating-links"> <a href="#">(<?php echo $tot_rating; ?> Avis)</a> <span class="separator">|</span> <a href="#">Ajoutez votre avis</a> </p>
                  </div>
                  <?php endif; ?>

                  <div class="price-block">
                    <div class="price-box">
                      <p class="special-price"> <span class="price-label">Special Price</span> <span id="product-price-48" class="price"> $<?php echo $p_current_price; ?> </span> </p>
                      <?php if($p_old_price!=''): ?>
                      <p class="old-price"> <span class="price-label">Regular Price:</span> <span class="price">$ <?php echo $p_old_price; ?></span> </p>
                      <?php endif; ?>
                    </div>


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



                    <!--<p class="availability out-of-stock unités pull-right"><span>In Stock</span></p>-->
                  </div>

                  <div class="short-description">
                    <h2>Aperçu rapide</h2>
                    <p><?php echo $p_short_description; ?> </p>
                  </div>
                  <div class="add-to-box">
                    <div class="add-to-cart">






                      <div class="pull-left">
                        <div class="custom pull-left">
                          <button onClick="var result = document.getElementById('qty'); var qty = result.value; if( !isNaN( qty ) &amp;&amp; qty &gt; 0 ) result.value--;return false;" class="reduced items-count" type="button"><i class="fa fa-minus">&nbsp;</i></button>
                          <input type="text" class="input-text qty" title="Qty" value="1" maxlength="12" id="qty" name="qty">
                          <button onClick="var result = document.getElementById('qty'); var qty = result.value; if( !isNaN( qty )) result.value++;return false;" class="increase items-count" type="button"><i class="fa fa-plus">&nbsp;</i></button>
                        </div>
                      </div>






                      <button onClick="productAddToCartForm.submit(this)" class="button btn-cart" title="Add to Cart" type="button"><span>Add to Cart</span></button>
                    </div>
                    <div class="email-addto-box">
                      <p class="email-friend"><a href="#" class=""><span>Email to a Friend</span></a></p>
                      <ul class="add-to-links">
                        <li> <a class="link-wishlist" href="#"><span>Add to Wishlist</span></a></li>
                        <li><span class="separator">|</span> <a class="link-compare" href="#"><span>Add to Compare</span></a></li>
                      </ul>
                    </div>
                  </div>
                                  </div>
              </form>
            </div>
            <div class="product-collateral col-lg-12 col-sm-12 col-xs-12 bounceInUp animated">
              
















              <div class="add_info">
                <ul id="product-detail-tab" class="nav nav-tabs product-tabs">
                  <li class="active"> <a href="#product_tabs_description" data-toggle="tab"> Description produit </a> </li>
                  <li><a href="#product_tabs_tags" data-toggle="tab">Caractéristiques </a></li>
                  <li> <a href="#reviews_tabs" data-toggle="tab">Avis</a> </li>
                  <li> <a href="#product_tabs_custom" data-toggle="tab">Custom Tab</a> </li>
                  <li> <a href="#product_tabs_custom1" data-toggle="tab">Custom Tab1</a> </li>
                </ul>
                <div id="productTabContent" class="tab-content">
                  <div class="tab-pane fade in active" id="product_tabs_description">
                    <div class="std">
                      <p>
                        <?php
                         if($p_description == '') {
                                          
                          } else {
                            echo $p_description;
                          }
                           ?>
                        </p>

                    </div>
                  </div>
                  <div class="tab-pane fade" id="product_tabs_tags">
                  <?php
                                        if($p_feature == '') {
                                           
                                        } else {
                                            echo $p_feature;
                                        }
                                        ?>
                                        <?php /*
                                        if($p_return_policy == '') {
                                          
                                        } else {
                                            echo $p_return_policy;
                                        }*/
                                        ?>
                  </div>
                  <div class="tab-pane fade" id="reviews_tabs">
                    <div class="box-collateral box-reviews" id="customer-reviews">
                      <div class="box-reviews1">
                        <div class="form-add">
                          <form id="review-form" method="post" action="http://www.thmcommerce.com/review/product/post/id/176/">
                            <h3>Write Your Own Review</h3>
                            <fieldset>
                              <h4>How do you rate this product? <em class="required">*</em></h4>
                              <span id="input-message-box"></span>
                              <table id="product-review-table" class="data-table">
                                
                                <thead>
                                  <tr class="first last">
                                    <th>&nbsp;</th>
                                    <th><span class="nobr">1 *</span></th>
                                    <th><span class="nobr">2 *</span></th>
                                    <th><span class="nobr">3 *</span></th>
                                    <th><span class="nobr">4 *</span></th>
                                    <th><span class="nobr">5 *</span></th>
                                  </tr>
                                </thead>
                                <tbody>
                                  <tr class="first odd">
                                    <th>Price</th>
                                    <td class="value"><input type="radio" class="radio" value="11" id="Price_1" name="ratings[3]"></td>
                                    <td class="value"><input type="radio" class="radio" value="12" id="Price_2" name="ratings[3]"></td>
                                    <td class="value"><input type="radio" class="radio" value="13" id="Price_3" name="ratings[3]"></td>
                                    <td class="value"><input type="radio" class="radio" value="14" id="Price_4" name="ratings[3]"></td>
                                    <td class="value last"><input type="radio" class="radio" value="15" id="Price_5" name="ratings[3]"></td>
                                  </tr>
                                  <tr class="even">
                                    <th>Value</th>
                                    <td class="value"><input type="radio" class="radio" value="6" id="Value_1" name="ratings[2]"></td>
                                    <td class="value"><input type="radio" class="radio" value="7" id="Value_2" name="ratings[2]"></td>
                                    <td class="value"><input type="radio" class="radio" value="8" id="Value_3" name="ratings[2]"></td>
                                    <td class="value"><input type="radio" class="radio" value="9" id="Value_4" name="ratings[2]"></td>
                                    <td class="value last"><input type="radio" class="radio" value="10" id="Value_5" name="ratings[2]"></td>
                                  </tr>
                                  <tr class="last odd">
                                    <th>Quality</th>
                                    <td class="value"><input type="radio" class="radio" value="1" id="Quality_1" name="ratings[1]"></td>
                                    <td class="value"><input type="radio" class="radio" value="2" id="Quality_2" name="ratings[1]"></td>
                                    <td class="value"><input type="radio" class="radio" value="3" id="Quality_3" name="ratings[1]"></td>
                                    <td class="value"><input type="radio" class="radio" value="4" id="Quality_4" name="ratings[1]"></td>
                                    <td class="value last"><input type="radio" class="radio" value="5" id="Quality_5" name="ratings[1]"></td>
                                  </tr>
                                </tbody>
                              </table>
                              <input type="hidden" value="" class="validate-rating" name="validate_rating">
                              <div class="review1">
                                <ul class="form-list">
                                  <li>
                                    <label class="required" for="nickname_field">Nickname<em>*</em></label>
                                    <div class="input-box">
                                      <input type="text" class="input-text" id="nickname_field" name="nickname">
                                    </div>
                                  </li>
                                  <li>
                                    <label class="required" for="summary_field">Summary<em>*</em></label>
                                    <div class="input-box">
                                      <input type="text" class="input-text" id="summary_field" name="title">
                                    </div>
                                  </li>
                                </ul>
                              </div>
                              <div class="review2">
                                <ul>
                                  <li>
                                    <label class="required " for="review_field">Review<em>*</em></label>
                                    <div class="input-box">
                                      <textarea rows="3" cols="5" id="review_field" name="detail"></textarea>
                                    </div>
                                  </li>
                                </ul>
                                <div class="buttons-set">
                                  <button class="button submit" title="Submit Review" type="submit"><span>Submit Review</span></button>
                                </div>
                              </div>
                            </fieldset>
                          </form>
                        </div>
                      </div>
                      <div class="box-reviews2">
                        <h3>Customer Reviews</h3>
                        <div class="box visible">
                          <ul>
                            <li>
                              <table class="ratings-table">
                                <colgroup>
                                <col width="1">
                                <col>
                                </colgroup>
                                <tbody>
                                  <tr>
                                    <th>Value</th>
                                    <td><div class="rating-box">
                                        <div class="rating" style="width:100%;"></div>
                                      </div></td>
                                  </tr>
                                  <tr>
                                    <th>Quality</th>
                                    <td><div class="rating-box">
                                        <div class="rating" style="width:100%;"></div>
                                      </div></td>
                                  </tr>
                                  <tr>
                                    <th>Price</th>
                                    <td><div class="rating-box">
                                        <div class="rating" style="width:100%;"></div>
                                      </div></td>
                                  </tr>
                                </tbody>
                              </table>
                              <div class="review">
                                <h6><a href="#">Excellent</a></h6>
                                <small>Review by <span>Leslie Prichard </span>on 1/3/2014 </small>
                                <div class="review-txt"> I have purchased shirts from Minimalism a few times and am never disappointed. The quality is excellent and the shipping is amazing. It seems like it's at your front door the minute you get off your pc. I have received my purchases within two days - amazing.</div>
                              </div>
                            </li>
                            <li class="even">
                              <table class="ratings-table">
                                <colgroup>
                                <col width="1">
                                <col>
                                </colgroup>
                                <tbody>
                                  <tr>
                                    <th>Value</th>
                                    <td><div class="rating-box">
                                        <div class="rating" style="width:100%;"></div>
                                      </div></td>
                                  </tr>
                                  <tr>
                                    <th>Quality</th>
                                    <td><div class="rating-box">
                                        <div class="rating" style="width:100%;"></div>
                                      </div></td>
                                  </tr>
                                  <tr>
                                    <th>Price</th>
                                    <td><div class="rating-box">
                                        <div class="rating" style="width:80%;"></div>
                                      </div></td>
                                  </tr>
                                </tbody>
                              </table>
                              <div class="review">
                                <h6><a href="#/catalog/product/view/id/60/">Amazing</a></h6>
                                <small>Review by <span>Sandra Parker</span>on 1/3/2014 </small>
                                <div class="review-txt"> Minimalism is the online ! </div>
                              </div>
                            </li>
                            <li>
                              <table class="ratings-table">
                                <colgroup>
                                <col width="1">
                                <col>
                                </colgroup>
                                <tbody>
                                  <tr>
                                    <th>Value</th>
                                    <td><div class="rating-box">
                                        <div class="rating" style="width:100%;"></div>
                                      </div></td>
                                  </tr>
                                  <tr>
                                    <th>Quality</th>
                                    <td><div class="rating-box">
                                        <div class="rating" style="width:100%;"></div>
                                      </div></td>
                                  </tr>
                                  <tr>
                                    <th>Price</th>
                                    <td><div class="rating-box">
                                        <div class="rating" style="width:80%;"></div>
                                      </div></td>
                                  </tr>
                                </tbody>
                              </table>
                              <div class="review">
                                <h6><a href="#/catalog/product/view/id/59/">Nicely</a></h6>
                                <small>Review by <span>Anthony  Lewis</span>on 1/3/2014 </small>
                                <div class="review-txt"> Unbeatable service and selection. This store has the best business model I have seen on the net. They are true to their word, and go the extra mile for their customers. I felt like a purchasing partner more than a customer. You have a lifetime client in me. </div>
                              </div>
                            </li>
                          </ul>
                        </div>
                        <div class="actions"> <a class="button view-all" id="revies-button" href="#"><span><span>View all</span></span></a> </div>
                      </div>
                      <div class="clear"></div>
                    </div>
                  </div>
                  <div class="tab-pane fade" id="product_tabs_custom">
                    <div class="product-tabs-content-inner clearfix">
                      <p><strong>Lorem Ipsum</strong><span>&nbsp;is
                        simply dummy text of the printing and typesetting industry. Lorem Ipsum
                        has been the industry's standard dummy text ever since the 1500s, when 
                        an unknown printer took a galley of type and scrambled it to make a type
                        specimen book. It has survived not only five centuries, but also the 
                        leap into electronic typesetting, remaining essentially unchanged. It 
                        was popularised in the 1960s with the release of Letraset sheets 
                        containing Lorem Ipsum passages, and more recently with desktop 
                        publishing software like Aldus PageMaker including versions of Lorem 
                        Ipsum.</span></p>
                    </div>
                  </div>
                  <div class="tab-pane fade" id="product_tabs_custom1">
                    <div class="product-tabs-content-inner clearfix">
                      <p> <strong> Comfortable </strong><span>&nbsp;preshrunk shirts. Highest Quality Printing.  6.1 oz. 100% preshrunk heavyweight cotton Shoulder-to-shoulder taping Double-needle sleeves and bottom hem     
                        
                        Lorem Ipsumis
                        simply dummy text of the printing and typesetting industry. Lorem Ipsum
                        has been the industry's standard dummy text ever since the 1500s, when 
                        an unknown printer took a galley of type and scrambled it to make a type
                        specimen book. It has survived not only five centuries, but also the 
                        leap into electronic typesetting, remaining essentially unchanged. It 
                        was popularised in the 1960s with the release of Letraset sheets 
                        containing Lorem Ipsum passages, and more recently with desktop 
                        publishing software like Aldus PageMaker including versions of Lorem 
                        Ipsum.</span></p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
  <!-- Main Container End -->
   
  <style>
    .titles {
	border-bottom: none;
	color: #333;
	margin-right: 0px;
	text-decoration: none;
	text-transform: uppercase;
	font-size: 13px;
	font-weight: normal;
	transition: color 300ms ease-in-out 0s, background-color 300ms ease-in-out 0s, background-position 300ms ease-in-out 0s;
	padding: 0 0px;
}

.titles {
	margin-right: 30px
}

</style>
  <div class="container">
    <div class="row">
      <div class="col-lg-8 col-sm-12 col-xs-12">
      <div class="cart wow bounceInUp animated">
        <div class="panel-group accordion-faq" id="faq-accordion">
          
          <div class="panel">
            <div class="panel-heading"> <a data-toggle="collapse" data-parent="#faq-accordion" href="#question3" class="collapsed"> 
              <span class="arrow-down">+</span> <span class="arrow-up">&#8211;</span>
              <h2 class="titles">Description produit </h2>
            </a>
             </div>
            <div id="question3" class="panel-collapse collapse">
              <div class="panel-body">
              <?php
                         if($p_description == '') {
                                          
                          } else {
                            echo $p_description;
                          }
                           ?>
                        </p> 
              </div>
            </div>
          </div>
          <div class="panel">
            <div class="panel-heading"> <a data-toggle="collapse" data-parent="#faq-accordion" href="#question2" class="collapsed"> <span class="arrow-down">+</span> <span class="arrow-up">&#8211;</span>
            <h2 class="titles">Caractéristiques</h2>
          </a> </div>
            <div id="question2" class="panel-collapse collapse">
              <div class="panel-body"> 
              <?php
                                        if($p_feature == '') {
                                           
                                        } else {
                                            echo $p_feature;
                                        }
                                        ?>
                                        <?php /*
                                        if($p_return_policy == '') {
                                          
                                        } else {
                                            echo $p_return_policy;
                                        }*/
                                        ?>
            </div>
            </div>
          </div>
          <div class="panel">
            <div class="panel-heading"> <a data-toggle="collapse" data-parent="#faq-accordion" href="#question5" class="collapsed"> 
              <span class="arrow-down">+</span> <span class="arrow-up">&#8211;</span> 
              <h2 class="titles">Avis</h2>
            </a> </div>
            <div id="question5" class="panel-collapse collapse">
              <div class="panel-body"> Vestibulum justo. Nulla mauris ipsum, convallis ut, vestibulum eu, tincidunt vel, nisi. Curabitur molestie euismod erat. Proin eros odio, mattis rutrum, pulvinar et, egestas vitae, magna. Integer semper, velit ut interdum malesuada, diam dolor pellentesque lacus, vitae commodo orci nisi et sem. Pellentesque adipiscing nisi. Nulla facilisi. Mauris lacinia lectus sit amet felis. Aliquam erat volutpat. Nulla porttitor tortor at nisl. Nam lectus nulla, bibendum pretium, dictum a, mattis nec, dolor. Nullam id justo sed diam aliquam tincidunt. Duis sollicitudin, dui ac commodo iaculis, mi risus sagittis odio, vel ultrices enim sem ut pede. Aenean quam. Nulla neque purus, ullamcorper nec, eleifend at, fermentum ut, turpis. Mauris et ligula quis erat dignissim imperdiet. Integer ligula magna, dictum et, pulvinar non, ultricies ac, nibh. </div>
            </div>
          </div>
         
          
        </div>
      </div>
 
      </div>
    </div>
  </div>



  

  
   
  <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produits Similaires</title>
    <link rel="stylesheet" href="path_to_your_css_file.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.11.2/jquery.min.js"></script>
</head>

<style>
#produit_similaire .slider-items .item-img img {
  width: 100%;
  height: 200px;
  object-fit: cover;
}

.item-img-info {
  flex-grow: 1;
}

.thumbnail-container {
  display: flex;
  justify-content: space-between;
  margin-top: 10px;
}

.thumbnail {
  width: 60px;
  height: 60px;
  object-fit: cover;
  cursor: pointer;
  margin-right: 5px;
}

.thumbnail:hover {
  border: 2px solid #ddd;
}
#produit_similaire .slider-items .item {
    box-sizing: border-box;
    padding: 0px; /* Adjust padding as needed */
    border: 1px solid #ddd; /* Optional: border for better visibility */
}
#produit_similaire .slider-items .item-img img {
  width: 100%; /* Adapt the image to the container width */
      height: 200px; /* Fixe la hauteur à 200px pour toutes les images */
      object-fit: cover; /* Remplit le conteneur en recouvrant tout l'espace disponible */
  }

  .item-img-info {
    flex-grow: 1; /* Allows image to take up available space */
}
.thumbnail-nav {
    display: flex;
    justify-content: center; /* Center the thumbnails horizontally */
    flex-wrap: wrap; /* Allow wrapping if there are more than 3 thumbnails */
    margin-top: 10px;
}

.thumbnail-nav a {
    display: inline-block;
    width: 60px; /* Set the width of the thumbnail */
    height: 60px; /* Set the height of the thumbnail */
    overflow: hidden;
    margin: 0 5px; /* Margin on both sides to space out thumbnails */
    border: 1px solid #ddd; /* Add border */
    box-sizing: border-box;
    position: relative; /* Ensure thumbnails are properly positioned */
}

.thumbnail-nav img {
    width: 100%;
    height: 100%;
    object-fit: cover; /* Ensures the image covers the square without distortion */
}

.thumbnail-nav a.active {
    border-color: #ddd; /* Highlight the active thumbnail */
}

.thumbnail-nav a:last-child {
    margin-right: 0; /* Remove margin on the right of the last thumbnail */
}

</style>
 <!-- Section des produits connexes -->
 <section class="related-pro wow bounceInUp animated">
        <div class="container">
            <div class="slider-items-products">
                <div class="new_title center">
                    <h2>Produits connexes</h2>
                </div>
                <div id="produit_similaire" class="product-flexslider hidden-buttons">
                  <div class="slider-items owl-carousel slider-width-col4 products-grid">
                     <!-- Similar products will be loaded here -->
                  </div>
              </div>
        </div>
    </section>


<script>
    function loadSimilarProducts(productId, boutiqueName) {
        $.ajax({
            url: 'get_similar_products.php',
            type: 'GET',
            data: {
                id: productId,
                boutique: boutiqueName
            },
            success: function(response) {
                console.log("Réponse reçue :", response);

                if (typeof response === 'string') {
                    try {
                        response = $.parseJSON(response);
                    } catch (e) {
                        console.error("Erreur lors du parsing JSON :", e);
                        return;
                    }
                }

                var container = $('#produit_similaire .slider-items');
                container.empty(); // Vide le conteneur existant

                if (Array.isArray(response) && response.length > 0) {
                    response.forEach(function(product) {
                        let thumbnailsHtml = '';
                        if (product.p_thumb_images) {
                            let thumbnails = product.p_thumb_images.split(',');
                            thumbnails.slice(0, 3).forEach(function(thumb, thumbIndex) { // Limite à 3 vignettes
                                let [id, photo] = thumb.split(':');
                                thumbnailsHtml += `
                                    <a href="#" data-id="${id}" class="${thumbIndex === 0 ? 'active' : ''}">
                                        <img src="admin_fin/assets/uploads/product_photos/${product.nom_boutique}/${photo}" alt="product thumbnail">
                                    </a>
                                `;
                            });
                        }

                        // Calcul du pourcentage de la note
                        let ratingPercentage = product.avg_rating ? (product.avg_rating / 5) * 100 : 0;
                        let reviewsText = product.num_reviews ? `(${product.num_reviews} Avis)` : '(0 Avis)';
                        let likesText = product.total_likes ? `${product.total_likes} <i class="icon-thumbs-up"></i>` : '0 <i class="icon-thumbs-up"></i>';
                        let dislikesText = product.total_dislikes ? `${product.total_dislikes} <i class="icon-thumbs-down"></i>` : '0 <i class="icon-thumbs-down"></i>';

                        container.append(
                            '<div class="item product">' +
                                '<div class="item-inner">' +
                                    '<div class="item-img product-media">' +
                                        '<div class="item-img-info">' +
                                            '<a href="detail.php?id=' + product.id_boutique + '&proprietaire=' + product.proprietaire + '&boutique=' + product.nom_boutique + '&id=' + product.p_id + '" title="' + product.p_name + '" class="product-image">' +
                                                '<img src="admin_fin/assets/uploads/' + product.p_featured_photo + '" alt="' + product.p_name + '" class="main-image original-image">' +
                                            '</a>' +
                                            '<div class="actions">' +
                                                '<div class="quick-view-btn">' +
                                                    '<a href="#" data-toggle="tooltip" data-placement="right" title="Quick View">' +
                                                        '<span>Quick View</span>' +
                                                    '</a>' +
                                                '</div>' +
                                                '<div class="link-wishlist">' +
                                                    '<a href="#" data-toggle="tooltip" data-placement="right" title="Wishlist">' +
                                                        '<span>Add to Wishlist</span>' +
                                                    '</a>' +
                                                '</div>' +
                                                '<div class="link-compare">' +
                                                    '<a href="#" data-toggle="tooltip" data-placement="right" title="Compare">' +
                                                        '<span>Add to Compare</span>' +
                                                    '</a>' +
                                                '</div>' +
                                                '<div class="add_cart">' +
                                                    '<button class="button btn-cart" type="button" data-toggle="tooltip" data-placement="right" title="Add to Cart">' +
                                                        '<span>Add to Cart</span>' +
                                                    '</button>' +
                                                '</div>' +
                                            '</div>' +
                                            '<div class="rating">' +
                                                '<div class="ratings">' +
                                                    '<div class="rating-box">' +
                                                        '<div class="rating" style="width:' + ratingPercentage + '%"></div>' +
                                                    '</div>' +
                                                    '<p class="rating-links">' +
                                                        '<a href="#">' + reviewsText + '</a>' +
                                                        '<span class="separator">|</span>' +
                                                        '<a href="#">Add Review</a>' +
                                                    '</p>' +
                                                '</div>' +
                                            '</div>' +
                                            
                                        '</div>' +
                                    '</div>' +
                                    '<div class="item-info">' +
                                        '<div class="info-inner">' +
                                            '<div class="item-title">' +
                                                '<span>' + product.ecat_name + '</span><br>' +
                                                '<a href="detail.php?id=' + product.id_boutique + '&proprietaire=' + product.proprietaire + '&boutique=' + product.nom_boutique + '&id=' + product.p_id + '" title="' + product.p_name + '">' + product.p_name + '</a>' +
                                            '</div>' +
                                            '<div class="item-price">' +
                                                    '<div class="price-box">' +
                                                        '<span class="regular-price">' +
                                                            '<span class="price">' + product.p_current_price + '$</span>' +
                                                        '</span>' +
                                                    '</div>' +
                                                '</div>' +
                                            '<div class="item-content">' +
                                                '<div class="thumbnail-nav">' +
                                                    thumbnailsHtml +
                                                '</div>' +
                                                '<div class="item-price">' +
                                                    '<div class="price-box">' +
                                                        '<span class="regular-price">' +
                                                           
                                                        '</span>' +
                                                    '</div>' +
                                                '</div>' +
                                               // '<div class="item-likes">' +
                                                //    '<span>' + likesText + '</span>' +
                                              //      '<span>' + dislikesText + '</span>' +
                                              //  '</div>' +
                                                // Display additional boutique information
                                                //'<div class="boutique-info">' +
                                                  //  '<p><strong>Boutique:</strong> ' + product.boutique_name + '</p>' +
                                                  //  '<p><strong>Description:</strong> ' + product.description_boutique + '</p>' +
                                                  //  '<p><strong>Email:</strong> ' + product.email + '</p>' +
                                                  //  '<p><strong>Address:</strong> ' + product.adress_physique + '</p>' +
                                                  //  '<p><strong>Phone:</strong> ' + product.numero_telephone + '</p>' +
                                                  //  '<p><strong>ID proprietaire:</strong> ' + product.proprietaire + '</p>' +
                                                 //   '<p><strong>ID boutique:</strong> ' + product.id_boutique + '</p>' +
                                                //'</div>' +
                                            '</div>' +
                                        '</div>' +
                                    '</div>' +
                                '</div>' +
                            '</div>'
                        );
                    });

                    // Gérer les événements de survol des vignettes
                    container.on('mouseenter', '.thumbnail-nav a', function(e) {
                        e.preventDefault();
                        var mainImage = $(this).closest('.product').find('.main-image');
                        var newSrc = $(this).find('img').attr('src');

                        mainImage.data('original-src', mainImage.attr('src')); // Stocker l'image d'origine
                        mainImage.attr('src', newSrc); // Changer l'image principale au survol
                        $(this).addClass('active').siblings().removeClass('active'); // Surligner la vignette active
                    });

                    // Remettre l'image principale originale lorsqu'on quitte l'ensemble des vignettes
                    container.on('mouseleave', '.thumbnail-nav', function(e) {
                        e.preventDefault();
                        var mainImage = $(this).closest('.product').find('.main-image');
                        var originalSrc = mainImage.data('original-src'); // Récupérer l'image d'origine stockée

                        mainImage.attr('src', originalSrc); // Remet l'image principale originale
                    });

                    // Initialiser OwlCarousel après le chargement des produits
                    jQuery("#produit_similaire .slider-items").owlCarousel({
                        items: 5, // 5 items au-dessus de 1000px de largeur de navigateur
                        itemsDesktop: [1024, 4], // 4 items entre 1024px et 901px
                        itemsDesktopSmall: [900, 3], // 3 items entre 900px et 601px
                        itemsTablet: [600, 2], // 2 items entre 600px et 0;
                        itemsMobile: [320, 1], // 1 item sur petits téléphones
                        navigation: true,
                        navigationText: ["<a class=\"flex-prev\"></a>", "<a class=\"flex-next\"></a>"],
                        slideSpeed: 500,
                        pagination: false
                    });

                } else {
                    container.append("<p>Aucun produit similaire trouvé.</p>");
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error('Erreur AJAX:', textStatus, errorThrown);
                $('#produit_similaire').html("<p>Une erreur est survenue lors du chargement des produits similaires.</p>");
            }
        });
    }

    $(document).ready(function() {
        var productId = <?php echo json_encode($_GET['id']); ?>;
        var boutiqueName = <?php echo json_encode($_GET['boutique']); ?>;

        // Charger les produits similaires au démarrage
        loadSimilarProducts(productId, boutiqueName);
    });
</script>



<!--<script>
    function loadSimilarProducts(productId, boutiqueName) {
        $.ajax({
            url: 'get_similar_products.php',
            type: 'GET',
            data: {
                id: productId,
                boutique: boutiqueName
            },
            success: function(response) {
                console.log("Réponse reçue :", response);

                if (typeof response === 'string') {
                    try {
                        response = $.parseJSON(response);
                    } catch (e) {
                        console.error("Erreur lors du parsing JSON :", e);
                        return;
                    }
                }

                var container = $('#produit_similaire .slider-items');
                container.empty(); // Empty existing container

                if (Array.isArray(response) && response.length > 0) {
                    response.forEach(function(product) {
                        let thumbnailsHtml = '';
                        if (product.p_thumb_images) {
                            let thumbnails = product.p_thumb_images.split(',');
                            thumbnails.slice(0, 3).forEach(function(thumb, thumbIndex) {
                                let [id, photo] = thumb.split(':');
                                thumbnailsHtml += `
                                    <a href="#" data-id="${id}" class="${thumbIndex === 0 ? 'active' : ''}">
                                        <img src="admin_fin/assets/uploads/product_photos/${product.nom_boutique}/${photo}" alt="product thumbnail">
                                    </a>
                                `;
                            });
                        }

                        // Calculate rating width as percentage
                        let ratingPercentage = product.avg_rating ? (product.avg_rating / 5) * 100 : 0;
                        let reviewsText = product.num_reviews ? `(${product.num_reviews} Avis)` : '(0 Avis)';
                        let likesText = product.total_likes ? `${product.total_likes} <i class="icon-thumbs-up"></i>` : '0 <i class="icon-thumbs-up"></i>';
                        let dislikesText = product.total_dislikes ? `${product.total_dislikes} <i class="icon-thumbs-down"></i>` : '0 <i class="icon-thumbs-down"></i>';

                        container.append(
                            '<div class="item product">' +
                                '<div class="item-inner">' +
                                    '<div class="item-img product-media">' +
                                        '<div class="item-img-info">' +
                                            '<a href="detail.php?id=' + product.p_id + '&proprietaire=' + product.p_id + '&boutique=' + product.nom_boutique + '&id=' + product.p_id + '" title="' + product.p_name + '" class="product-image">' +
                                                '<img src="admin_fin/assets/uploads/' + product.p_featured_photo + '" alt="' + product.p_name + '" class="main-image">' +
                                            '</a>' +
                                            '<div class="actions">' +
                                                '<div class="quick-view-btn">' +
                                                    '<a href="#" data-toggle="tooltip" data-placement="right" title="Quick View">' +
                                                        '<span>Quick View</span>' +
                                                    '</a>' +
                                                '</div>' +
                                                '<div class="link-wishlist">' +
                                                    '<a href="#" data-toggle="tooltip" data-placement="right" title="Wishlist">' +
                                                        '<span>Add to Wishlist</span>' +
                                                    '</a>' +
                                                '</div>' +
                                                '<div class="link-compare">' +
                                                    '<a href="#" data-toggle="tooltip" data-placement="right" title="Compare">' +
                                                        '<span>Add to Compare</span>' +
                                                    '</a>' +
                                                '</div>' +
                                                '<div class="add_cart">' +
                                                    '<button class="button btn-cart" type="button" data-toggle="tooltip" data-placement="right" title="Add to Cart">' +
                                                        '<span>Add to Cart</span>' +
                                                    '</button>' +
                                                '</div>' +
                                            '</div>' +
                                            '<div class="rating">' +
                                                '<div class="ratings">' +
                                                    '<div class="rating-box">' +
                                                        '<div class="rating" style="width:' + ratingPercentage + '%"></div>' +
                                                    '</div>' +
                                                    '<p class="rating-links">' +
                                                        '<a href="#">' + reviewsText + '</a>' +
                                                        '<span class="separator">|</span>' +
                                                        '<a href="#">Add Review</a>' +
                                                    '</p>' +
                                                '</div>' +
                                            '</div>' +
                                            '<div class="thumbnail-nav" style="height:50px;">' +
                                                thumbnailsHtml +
                                            '</div>' +
                                        '</div>' +
                                    '</div>' +
                                    '<div class="item-info">' +
                                        '<div class="info-inner">' +
                                            '<div class="item-title">' +
                                                '<span>' + product.ecat_name + '</span><br>' +
                                                '<a href="detail.php?id=' + product.p_id + '&proprietaire=' + product.p_id + '&boutique=' + product.p_id + '&id=' + product.p_id + '" title="' + product.p_name + '">' + product.p_name + '</a>' +
                                            '</div>' +
                                            '<div class="item-content">' +
                                                '<div class="item-price">' +
                                                    '<div class="price-box">' +
                                                        '<span class="regular-price">' +
                                                            '<span class="price">' + product.p_current_price + '$</span>' +
                                                        '</span>' +
                                                    '</div>' +
                                                '</div>' +
                                                '<div class="item-likes">' +
                                                    '<span>' + likesText + '</span>' +
                                                    '<span>' + dislikesText + '</span>' +
                                                '</div>' +
                                            '</div>' +
                                        '</div>' +
                                    '</div>' +
                                '</div>' +
                            '</div>'
                        );
                    });

                    // Handle thumbnail click and hover events
                    container.on('mouseenter', '.thumbnail-nav a', function(e) {
                        e.preventDefault();
                        var mainImage = $(this).closest('.product').find('.main-image');
                        var newSrc = $(this).find('img').attr('src');

                        mainImage.data('original-src', mainImage.attr('src')); // Store the original image src
                        mainImage.attr('src', newSrc); // Change the main image
                        $(this).addClass('active').siblings().removeClass('active'); // Highlight the active thumbnail
                    });

                    container.on('mouseleave', '.product-media', function() {
                        var mainImage = $(this).find('.main-image');
                        var originalSrc = mainImage.data('original-src');
                        if (originalSrc) {
                            mainImage.attr('src', originalSrc); // Revert to the original image
                        }
                    });

                    // Initialize OwlCarousel after loading products
                    jQuery("#produit_similaire .slider-items").owlCarousel({
                        items: 5, // 5 items above 1000px browser width
                        itemsDesktop: [1024, 4], // 4 items between 1024px & 901px
                        itemsDesktopSmall: [900, 3], // 3 items between 900px & 601px
                        itemsTablet: [600, 2], // 2 items between 600px & 0;
                        itemsMobile: [320, 1], // 1 item on small phones
                        navigation: true,
                        navigationText: ["<a class=\"flex-prev\"></a>", "<a class=\"flex-next\"></a>"],
                        slideSpeed: 500,
                        pagination: false
                    });

                } else {
                    container.append("<p>Aucun produit similaire trouvé.</p>");
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error('Erreur AJAX:', textStatus, errorThrown);
                $('#produit_similaire').html("<p>Une erreur est survenue lors du chargement des produits similaires.</p>");
            }
        });
    }

    $(document).ready(function() {
        var productId = <?php echo json_encode($_GET['id']); ?>;
        var boutiqueName = <?php echo json_encode($_GET['boutique']); ?>;

        // Load similar products on startup
        loadSimilarProducts(productId, boutiqueName);
    });
</script>-->


<!--<script>
function loadSimilarProducts(productId, boutiqueName) {
    $.ajax({
        url: 'get_similar_products.php',
        type: 'GET',
        data: {
            id: productId,
            boutique: boutiqueName
        },
        success: function(response) {
            console.log("Réponse reçue :", response);

            if (typeof response === 'string') {
                try {
                    response = $.parseJSON(response);
                } catch (e) {
                    console.error("Erreur lors du parsing JSON :", e);
                    return;
                }
            }

            var container = $('#produit_similaire .slider-items');
            container.empty(); // Vide le conteneur existant

            if ($.isArray(response) && response.length > 0) {
                $.each(response, function(index, product) {
                    var ratingPercentage = product.avg_rating ? (product.avg_rating / 5) * 100 : 0;
                    var reviewsText = product.num_reviews ? product.num_reviews + ' Review(s)' : '0 Review(s)';

                    container.append(
                        '<div class="item product">' +
                            '<div class="item-inner">' +
                                '<div class="item-img product-media">' +
                                    '<div class="item-img-info">' +
                                        '<a href="detail.php?id=' + product.p_id + '" title="' + product.p_name + '" class="product-image">' +
                                            '<img src="admin_fin/assets/uploads/' + product.p_featured_photo + '" alt="' + product.p_name + '" class="main-image">' +
                                        '</a>' +
                                        '<div class="actions">' +
                                            '<div class="quick-view-btn">' +
                                                '<a href="#" data-toggle="tooltip" data-placement="right" title="Quick View">' +
                                                    '<span>Quick View</span>' +
                                                '</a>' +
                                            '</div>' +
                                            '<div class="link-wishlist">' +
                                                '<a href="#" data-toggle="tooltip" data-placement="right" title="Wishlist">' +
                                                    '<span>Add to Wishlist</span>' +
                                                '</a>' +
                                            '</div>' +
                                            '<div class="link-compare">' +
                                                '<a href="#" data-toggle="tooltip" data-placement="right" title="Compare">' +
                                                    '<span>Add to Compare</span>' +
                                                '</a>' +
                                            '</div>' +
                                            '<div class="add_cart">' +
                                                '<button class="button btn-cart" type="button" data-toggle="tooltip" data-placement="right" title="Add to Cart">' +
                                                    '<span>Add to Cart</span>' +
                                                '</button>' +
                                            '</div>' +
                                        '</div>' +
                                        '<div class="rating">' +
                                            '<div class="ratings">' +
                                                '<div class="rating-box">' +
                                                    '<div class="rating" style="width:' + ratingPercentage + '%"></div>' +
                                                '</div>' +
                                                '<p class="rating-links">' +
                                                    '<a href="#">' + reviewsText + '</a>' +
                                                    '<span class="separator">|</span>' +
                                                    '<a href="#">Add Review</a>' +
                                                '</p>' +
                                            '</div>' +
                                        '</div>' +
                                    '</div>' +
                                '</div>' +
                                '<div class="item-info">' +
                                    '<div class="info-inner">' +
                                        '<div class="item-title">' +
                                            '<a href="detail.php?id=' + product.p_id + '" title="' + product.p_name + '">' + product.p_name + '</a>' +
                                        '</div>' +
                                        '<div class="item-content">' +
                                            '<div class="item-price">' +
                                                '<div class="price-box">' +
                                                    '<span class="regular-price">' +
                                                        '<span class="price">' + product.p_current_price + '$</span>' +
                                                    '</span>' +
                                                '</div>' +
                                            '</div>' +
                                        '</div>' +
                                    '</div>' +
                                '</div>' +
                            '</div>' +
                        '</div>'
                    );
                });

                // Initialiser OwlCarousel après le chargement des produits
                jQuery("#produit_similaire .slider-items").owlCarousel({
                    items : 5, // 5 items au-dessus de 1000px de largeur de navigateur
                    itemsDesktop : [1024,4], // 4 items entre 1024px et 901px
                    itemsDesktopSmall : [900,3], // 3 items entre 900px et 601px
                    itemsTablet: [600,2], // 2 items entre 600px et 0;
                    itemsMobile : [320,1], // 1 item sur les petits téléphones
                    navigation : true,
                    navigationText : ["<a class=\"flex-prev\"></a>","<a class=\"flex-next\"></a>"],
                    slideSpeed : 500,
                    pagination : false
                });

                // Handle thumbnail click events
                container.on('click', '.product-nav-thumbs a', function(e) {
                    e.preventDefault();
                    var mainImage = $(this).closest('.product').find('.main-image');
                    var newSrc = $(this).find('img').attr('src');

                    mainImage.attr('src', newSrc); // Change the main image
                    $(this).addClass('active').siblings().removeClass('active'); // Highlight the active thumbnail
                });

                // Handle hover events to change the main image and apply zoom
                container.on('mouseenter', '.product-media', function() {
                    var mainImage = $(this).find('.main-image');
                    var firstThumbnail = $(this).siblings('.product-body').find('.product-nav-thumbs a:first-child img');
                    if (firstThumbnail.length > 0) {
                        mainImage.data('original-src', mainImage.attr('src')); // Store the original image src
                        mainImage.attr('src', firstThumbnail.attr('src')); // Change main image on hover
                    }
                    mainImage.addClass('zoom'); // Apply zoom class
                });

                // Handle mouse leave events to revert to the original image
                container.on('mouseleave', '.product-media', function() {
                    var mainImage = $(this).find('.main-image');
                    mainImage.attr('src', mainImage.data('original-src')); // Revert to the original image
                    mainImage.removeClass('zoom'); // Remove zoom class
                });

            } else {
                container.append("<p>Aucun produit similaire trouvé.</p>");
            }
        },
        error: function(jqXHR, textStatus, errorThrown) {
            console.error('Erreur AJAX:', textStatus, errorThrown);
            $('#produit_similaire').html("<p>Une erreur est survenue lors du chargement des produits similaires.</p>");
        }
    });
}

$(document).ready(function() {
    var productId = <?php echo json_encode($_GET['id']); ?>;
    var boutiqueName = <?php echo json_encode($_GET['boutique']); ?>;

    // Charge les produits similaires au démarrage
    loadSimilarProducts(productId, boutiqueName);
});

</script>-->
</body>
</html>





  <!-- Upsell Product Slider -->
  <section class="upsell-pro wow bounceInUp animated">
    <div class="container">
      <div class="slider-items-products">
        <div class="new_title center">
          <h2>Produits de vente incitative</h2>
        </div>
        <div id="upsell-products-slider" class="product-flexslider hidden-buttons">
          <div class="slider-items slider-width-col4 products-grid">
            <div class="item">
              <div class="item-inner">
                <div class="item-img">
                  <div class="item-img-info"><a href="#" title="Retis lapen casen" class="product-image"><img src="products-images/product.jpg" alt="Retis lapen casen"></a>
                    
                    <div class="actions">
                      <div class="quick-view-btn"><a href="#" data-toggle="tooltip" data-placement="right" title="" data-original-title="Quick View"> <span>Quick View</span></a></div>
                      <div class="link-wishlist"><a href="#" data-toggle="tooltip" data-placement="right" title="" data-original-title="Wishlist"><span>Add to Wishlist</span></a></div>
                      <div class="link-compare"><a href="#" data-toggle="tooltip" data-placement="right" title="" data-original-title="Compare"><span>Add to Compare</span></a></div>
                      <div class="add_cart">
                        <button class="button btn-cart" type="button" data-toggle="tooltip" data-placement="right" title="" data-original-title="Add to Cart"><span>Add to Cart</span></button>
                      </div>
                    </div>
                    <div class="rating">
                      <div class="ratings">
                        <div class="rating-box">
                          <div class="rating" style="width:80%"></div>
                        </div>
                        <p class="rating-links"><a href="#">1 Review(s)</a> <span class="separator">|</span> <a href="#">Add Review</a> </p>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="item-info">
                  <div class="info-inner">
                    <div class="item-title"><a href="#" title="Retis lapen casen">Retis lapen casen</a> </div>
                    <div class="item-content">
                      <div class="item-price">
                        <div class="price-box"><span class="regular-price"><span class="price">$125.00</span> </span> </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Item -->
            <div class="item">
              <div class="item-inner">
                <div class="item-img">
                  <div class="item-img-info"><a href="#" title="Retis lapen casen" class="product-image"><img src="products-images/product.jpg" alt="Retis lapen casen"></a>
                    
                    <div class="actions">
                      <div class="quick-view-btn"><a href="#" data-toggle="tooltip" data-placement="right" title="" data-original-title="Quick View"> <span>Quick View</span></a></div>
                      <div class="link-wishlist"><a href="#" data-toggle="tooltip" data-placement="right" title="" data-original-title="Wishlist"><span>Add to Wishlist</span></a></div>
                      <div class="link-compare"><a href="#" data-toggle="tooltip" data-placement="right" title="" data-original-title="Compare"><span>Add to Compare</span></a></div>
                      <div class="add_cart">
                        <button class="button btn-cart" type="button" data-toggle="tooltip" data-placement="right" title="" data-original-title="Add to Cart"><span>Add to Cart</span></button>
                      </div>
                    </div>
                    <div class="rating">
                      <div class="ratings">
                        <div class="rating-box">
                          <div class="rating" style="width:80%"></div>
                        </div>
                        <p class="rating-links"><a href="#">1 Review(s)</a> <span class="separator">|</span> <a href="#">Add Review</a> </p>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="item-info">
                  <div class="info-inner">
                    <div class="item-title"><a href="#" title="Retis lapen casen">Retis lapen casen</a> </div>
                    <div class="item-content">
                      <div class="item-price">
                        <div class="price-box"><span class="regular-price"><span class="price">$125.00</span> </span> </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <!-- End Item --> 
            
            <!-- Item -->
            <div class="item">
              <div class="item-inner">
                <div class="item-img">
                  <div class="item-img-info"><a href="#" title="Retis lapen casen" class="product-image"><img src="products-images/product.jpg" alt="Retis lapen casen"></a>
                    
                    <div class="actions">
                      <div class="quick-view-btn"><a href="#" data-toggle="tooltip" data-placement="right" title="" data-original-title="Quick View"> <span>Quick View</span></a></div>
                      <div class="link-wishlist"><a href="#" data-toggle="tooltip" data-placement="right" title="" data-original-title="Wishlist"><span>Add to Wishlist</span></a></div>
                      <div class="link-compare"><a href="#" data-toggle="tooltip" data-placement="right" title="" data-original-title="Compare"><span>Add to Compare</span></a></div>
                      <div class="add_cart">
                        <button class="button btn-cart" type="button" data-toggle="tooltip" data-placement="right" title="" data-original-title="Add to Cart"><span>Add to Cart</span></button>
                      </div>
                    </div>
                    <div class="rating">
                      <div class="ratings">
                        <div class="rating-box">
                          <div class="rating" style="width:80%"></div>
                        </div>
                        <p class="rating-links"><a href="#">1 Review(s)</a> <span class="separator">|</span> <a href="#">Add Review</a> </p>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="item-info">
                  <div class="info-inner">
                    <div class="item-title"><a href="#" title="Retis lapen casen">Retis lapen casen</a> </div>
                    <div class="item-content">
                      <div class="item-price">
                        <div class="price-box"><span class="regular-price"><span class="price">$125.00</span> </span> </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <!-- End Item -->
            
            <div class="item">
              <div class="item-inner">
                <div class="item-img">
                  <div class="item-img-info"><a href="#" title="Retis lapen casen" class="product-image"><img src="products-images/product.jpg" alt="Retis lapen casen"></a>
                    
                    <div class="actions">
                      <div class="quick-view-btn"><a href="#" data-toggle="tooltip" data-placement="right" title="" data-original-title="Quick View"> <span>Quick View</span></a></div>
                      <div class="link-wishlist"><a href="#" data-toggle="tooltip" data-placement="right" title="" data-original-title="Wishlist"><span>Add to Wishlist</span></a></div>
                      <div class="link-compare"><a href="#" data-toggle="tooltip" data-placement="right" title="" data-original-title="Compare"><span>Add to Compare</span></a></div>
                      <div class="add_cart">
                        <button class="button btn-cart" type="button" data-toggle="tooltip" data-placement="right" title="" data-original-title="Add to Cart"><span>Add to Cart</span></button>
                      </div>
                    </div>
                    <div class="rating">
                      <div class="ratings">
                        <div class="rating-box">
                          <div class="rating" style="width:80%"></div>
                        </div>
                        <p class="rating-links"><a href="#">1 Review(s)</a> <span class="separator">|</span> <a href="#">Add Review</a> </p>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="item-info">
                  <div class="info-inner">
                    <div class="item-title"><a href="#" title="Retis lapen casen">Retis lapen casen</a> </div>
                    <div class="item-content">
                      <div class="item-price">
                        <div class="price-box"><span class="regular-price"><span class="price">$125.00</span> </span> </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Item -->
            <div class="item">
              <div class="item-inner">
                <div class="item-img">
                  <div class="item-img-info"><a href="#" title="Retis lapen casen" class="product-image"><img src="products-images/product.jpg" alt="Retis lapen casen"></a>
                    
                    <div class="actions">
                      <div class="quick-view-btn"><a href="#" data-toggle="tooltip" data-placement="right" title="" data-original-title="Quick View"> <span>Quick View</span></a></div>
                      <div class="link-wishlist"><a href="#" data-toggle="tooltip" data-placement="right" title="" data-original-title="Wishlist"><span>Add to Wishlist</span></a></div>
                      <div class="link-compare"><a href="#" data-toggle="tooltip" data-placement="right" title="" data-original-title="Compare"><span>Add to Compare</span></a></div>
                      <div class="add_cart">
                        <button class="button btn-cart" type="button" data-toggle="tooltip" data-placement="right" title="" data-original-title="Add to Cart"><span>Add to Cart</span></button>
                      </div>
                    </div>
                    <div class="rating">
                      <div class="ratings">
                        <div class="rating-box">
                          <div class="rating" style="width:80%"></div>
                        </div>
                        <p class="rating-links"><a href="#">1 Review(s)</a> <span class="separator">|</span> <a href="#">Add Review</a> </p>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="item-info">
                  <div class="info-inner">
                    <div class="item-title"><a href="#" title="Retis lapen casen">Retis lapen casen</a> </div>
                    <div class="item-content">
                      <div class="item-price">
                        <div class="price-box"><span class="regular-price"><span class="price">$125.00</span> </span> </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <!-- End Item -->
            <div class="item">
              <div class="item-inner">
                <div class="item-img">
                  <div class="item-img-info"><a href="#" title="Retis lapen casen" class="product-image"><img src="products-images/product.jpg" alt="Retis lapen casen"></a>
                    
                    <div class="actions">
                      <div class="quick-view-btn"><a href="#" data-toggle="tooltip" data-placement="right" title="" data-original-title="Quick View"> <span>Quick View</span></a></div>
                      <div class="link-wishlist"><a href="#" data-toggle="tooltip" data-placement="right" title="" data-original-title="Wishlist"><span>Add to Wishlist</span></a></div>
                      <div class="link-compare"><a href="#" data-toggle="tooltip" data-placement="right" title="" data-original-title="Compare"><span>Add to Compare</span></a></div>
                      <div class="add_cart">
                        <button class="button btn-cart" type="button" data-toggle="tooltip" data-placement="right" title="" data-original-title="Add to Cart"><span>Add to Cart</span></button>
                      </div>
                    </div>
                    <div class="rating">
                      <div class="ratings">
                        <div class="rating-box">
                          <div class="rating" style="width:80%"></div>
                        </div>
                        <p class="rating-links"><a href="#">1 Review(s)</a> <span class="separator">|</span> <a href="#">Add Review</a> </p>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="item-info">
                  <div class="info-inner">
                    <div class="item-title"><a href="#" title="Retis lapen casen">Retis lapen casen</a> </div>
                    <div class="item-content">
                      <div class="item-price">
                        <div class="price-box"><span class="regular-price"><span class="price">$125.00</span> </span> </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <!-- Item -->
            <div class="item">
              <div class="item-inner">
                <div class="item-img">
                  <div class="item-img-info"><a href="#" title="Retis lapen casen" class="product-image"><img src="products-images/product.jpg" alt="Retis lapen casen"></a>
                    
                    <div class="actions">
                      <div class="quick-view-btn"><a href="#" data-toggle="tooltip" data-placement="right" title="" data-original-title="Quick View"> <span>Quick View</span></a></div>
                      <div class="link-wishlist"><a href="#" data-toggle="tooltip" data-placement="right" title="" data-original-title="Wishlist"><span>Add to Wishlist</span></a></div>
                      <div class="link-compare"><a href="#" data-toggle="tooltip" data-placement="right" title="" data-original-title="Compare"><span>Add to Compare</span></a></div>
                      <div class="add_cart">
                        <button class="button btn-cart" type="button" data-toggle="tooltip" data-placement="right" title="" data-original-title="Add to Cart"><span>Add to Cart</span></button>
                      </div>
                    </div>
                    <div class="rating">
                      <div class="ratings">
                        <div class="rating-box">
                          <div class="rating" style="width:80%"></div>
                        </div>
                        <p class="rating-links"><a href="#">1 Review(s)</a> <span class="separator">|</span> <a href="#">Add Review</a> </p>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="item-info">
                  <div class="info-inner">
                    <div class="item-title"><a href="#" title="Retis lapen casen">Retis lapen casen</a> </div>
                    <div class="item-content">
                      <div class="item-price">
                        <div class="price-box"><span class="regular-price"><span class="price">$125.00</span> </span> </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <!-- End Item --> 
            
          </div>
        </div>
      </div>
    </div>
  </section>
  










































  <style>
  .new_titles h2 {
    font-size: 10px; /* Default font size */
    font-weight: bold; /* Make the text bold */
    position: relative;
    padding-bottom: 10px;
    color: #333; /* Adjust the color if necessary */
}

.new_title h2::after {
    content: '';
    width: 50px; /* Default width of the chocolate bar */
    height: 4px; /* Default thickness of the chocolate bar */
    background-color: #7b3f00; /* Chocolate color */
    display: block;
    margin: 8px 0 0 0; /* Align the bar to the left and add space from the text */
}

/* Media queries for different screen sizes */

@media (max-width: 1200px) {
    .new_title h2 {
        font-size: 22px; /* Slightly smaller font size for medium screens */
    }

    .new_title h2::after {
        width: 40px; /* Adjust width of the bar for medium screens */
    }
}

@media (max-width: 992px) {
    .new_title h2 {
        font-size: 20px; /* Smaller font size for tablets */
    }

    .new_title h2::after {
        width: 35px; /* Adjust width of the bar for tablets */
    }
}

@media (max-width: 768px) {
    .new_title h2 {
        font-size: 18px; /* Smaller font size for small screens */
    }

    .new_title h2::after {
        width: 30px; /* Adjust width of the bar for small screens */
    }
}

@media (max-width: 576px) {
    .new_title h2 {
        font-size: 16px; /* Even smaller font size for extra small screens */
    }

    .new_title h2::after {
        width: 25px; /* Adjust width of the bar for extra small screens */
    }
}
</style>



<style>
#filtrage_Collaboratif .slider-items .item-img img {
  width: 100%;
  height: 200px;
  object-fit: cover;
}

.item-img-info {
  flex-grow: 1;
}

.thumbnail-container {
  display: flex;
  justify-content: space-between;
  margin-top: 10px;
}

.thumbnail {
  width: 60px;
  height: 60px;
  object-fit: cover;
  cursor: pointer;
  margin-right: 5px;
}

.thumbnail:hover {
  border: 2px solid #ddd;
}
#filtrage_Collaboratif .slider-items .item {
    box-sizing: border-box;
    padding: 0px; /* Adjust padding as needed */
    borders: 1px solid #ddd; /* Optional: border for better visibility */
}
#filtrage_Collaboratif .slider-items .item-img img {
  width: 100%; /* Adapt the image to the container width */
      height: 200px; /* Fixe la hauteur à 200px pour toutes les images */
      object-fit: cover; /* Remplit le conteneur en recouvrant tout l'espace disponible */
  }

  .item-img-info {
    flex-grow: 1; /* Allows image to take up available space */
}
.thumbnail-nav {
    display: flex;
    justify-content: center; /* Center the thumbnails horizontally */
    flex-wrap: wrap; /* Allow wrapping if there are more than 3 thumbnails */
    margin-top: 10px;
}

.thumbnail-nav a {
    display: inline-block;
    width: 60px; /* Set the width of the thumbnail */
    height: 60px; /* Set the height of the thumbnail */
    overflow: hidden;
    margin: 0 5px; /* Margin on both sides to space out thumbnails */
    border: 1px solid #ddd; /* Add border */
    box-sizing: border-box;
    position: relative; /* Ensure thumbnails are properly positioned */
}

.thumbnail-nav img {
    width: 100%;
    height: 100%;
    object-fit: cover; /* Ensures the image covers the square without distortion */
}

.thumbnail-nav a.active {
    border-color: #ddd; /* Highlight the active thumbnail */
}

.thumbnail-nav a:last-child {
    margin-right: 0; /* Remove margin on the right of the last thumbnail */
}

</style>
 <!-- Section des produits connexes -->
 <section class="related-pro wow bounceInUp animated">
        <div class="container">
            <div class="slider-items-products">
                <div class="new_titles center">
                    <h2>Produits de vente incitative</h2>
                </div>
               <div id="filtrage_Collaboratif" class="product-flexslider hidden-buttons">
                  <div class="slider-items owl-carousel slider-width-col4 products-grid">
                    
                  </div>
              </div>
        </div>
    </section>




<script>
    function loadSimilarProducts_(productId, boutiqueName) {
        $.ajax({
            url: 'filtrage_Collaboratif.php',
            type: 'GET',
            data: {
                id: productId,
                boutique: boutiqueName
            },
            success: function(response) {
                console.log("Réponse reçue :", response);

                if (typeof response === 'string') {
                    try {
                        response = $.parseJSON(response);
                    } catch (e) {
                        console.error("Erreur lors du parsing JSON :", e);
                        return;
                    }
                }

                var container = $('#filtrage_Collaboratif .slider-items');
                container.empty(); // Vide le conteneur existant

                if (Array.isArray(response) && response.length > 0) {
                    response.forEach(function(product) {
                        let thumbnailsHtml = '';
                        if (product.p_thumb_images) {
                            let thumbnails = product.p_thumb_images.split(',');
                            thumbnails.slice(0, 3).forEach(function(thumb, thumbIndex) { // Limite à 3 vignettes
                                let [id, photo] = thumb.split(':');
                                thumbnailsHtml += `
                                    <a href="#" data-id="${id}" class="${thumbIndex === 0 ? 'active' : ''}">
                                        <img src="admin_fin/assets/uploads/product_photos/${product.nom_boutique}/${photo}" alt="product thumbnail">
                                    </a>
                                `;
                            });
                        }

                        // Calcul du pourcentage de la note
                        let ratingPercentage = product.avg_rating ? (product.avg_rating / 5) * 100 : 0;
                        let reviewsText = product.num_reviews ? `(${product.num_reviews} Avis)` : '(0 Avis)';
                        let likesText = product.total_likes ? `${product.total_likes} <i class="icon-thumbs-up"></i>` : '0 <i class="icon-thumbs-up"></i>';
                        let dislikesText = product.total_dislikes ? `${product.total_dislikes} <i class="icon-thumbs-down"></i>` : '0 <i class="icon-thumbs-down"></i>';

                        container.append(
                            '<div class="item product">' +
                                '<div class="item-inner">' +
                                    '<div class="item-img product-media">' +
                                        '<div class="item-img-info">' +
                                            '<a href="detail.php?id=' + product.id_boutique + '&proprietaire=' + product.proprietaire + '&boutique=' + product.nom_boutique + '&id=' + product.p_id + '" title="' + product.p_name + '" class="product-image">' +
                                                '<img src="admin_fin/assets/uploads/' + product.p_featured_photo + '" alt="' + product.p_name + '" class="main-image original-image">' +
                                            '</a>' +
                                            '<div class="actions">' +
                                                '<div class="quick-view-btn">' +
                                                    '<a href="#" data-toggle="tooltip" data-placement="right" title="Quick View">' +
                                                        '<span>Quick View</span>' +
                                                    '</a>' +
                                                '</div>' +
                                                '<div class="link-wishlist">' +
                                                    '<a href="#" data-toggle="tooltip" data-placement="right" title="Wishlist">' +
                                                        '<span>Add to Wishlist</span>' +
                                                    '</a>' +
                                                '</div>' +
                                                '<div class="link-compare">' +
                                                    '<a href="#" data-toggle="tooltip" data-placement="right" title="Compare">' +
                                                        '<span>Add to Compare</span>' +
                                                    '</a>' +
                                                '</div>' +
                                                '<div class="add_cart">' +
                                                    '<button class="button btn-cart" type="button" data-toggle="tooltip" data-placement="right" title="Add to Cart">' +
                                                        '<span>Add to Cart</span>' +
                                                    '</button>' +
                                                '</div>' +
                                            '</div>' +
                                            '<div class="rating">' +
                                                '<div class="ratings">' +
                                                    '<div class="rating-box">' +
                                                        '<div class="rating" style="width:' + ratingPercentage + '%"></div>' +
                                                    '</div>' +
                                                    '<p class="rating-links">' +
                                                        '<a href="#">' + reviewsText + '</a>' +
                                                        '<span class="separator">|</span>' +
                                                        '<a href="#">Add Review</a>' +
                                                    '</p>' +
                                                '</div>' +
                                            '</div>' +
                                            
                                        '</div>' +
                                    '</div>' +
                                    '<div class="item-info">' +
                                        '<div class="info-inner">' +
                                            '<div class="item-title">' +
                                               // '<span>' + product.ecat_name + '</span><br>' +
                                                '<a href="detail.php?id=' + product.id_boutique + '&proprietaire=' + product.proprietaire + '&boutique=' + product.nom_boutique + '&id=' + product.p_id + '" title="' + product.p_name + '">' + product.p_name + '</a>' +
                                            '</div>' +
                                            '<div class="item-price">' +
                                                    '<div class="price-box">' +
                                                        '<span class="regular-price">' +
                                                            '<span class="price">' + product.p_current_price + '$</span>' +
                                                        '</span>' +
                                                    '</div>' +
                                                '</div>' +
                                           // '<div class="item-content">' +
                                             //   '<div class="thumbnail-nav">' +
                                               //     thumbnailsHtml +
                                               // '</div>' +
                                                //'<div class="item-price">' +
                                                 //   '<div class="price-box">' +
                                                   //     '<span class="regular-price">' +
                                                     //      
                                                       // '</span>' +
                                                  //  '</div>' +
                                                //'</div>' +
                                               // '<div class="item-likes">' +
                                                //    '<span>' + likesText + '</span>' +
                                              //      '<span>' + dislikesText + '</span>' +
                                              //  '</div>' +
                                                // Display additional boutique information
                                                //'<div class="boutique-info">' +
                                                  //  '<p><strong>Boutique:</strong> ' + product.boutique_name + '</p>' +
                                                  //  '<p><strong>Description:</strong> ' + product.description_boutique + '</p>' +
                                                  //  '<p><strong>Email:</strong> ' + product.email + '</p>' +
                                                  //  '<p><strong>Address:</strong> ' + product.adress_physique + '</p>' +
                                                  //  '<p><strong>Phone:</strong> ' + product.numero_telephone + '</p>' +
                                                  //  '<p><strong>ID proprietaire:</strong> ' + product.proprietaire + '</p>' +
                                                 //   '<p><strong>ID boutique:</strong> ' + product.id_boutique + '</p>' +
                                                //'</div>' +
                                            '</div>' +
                                        '</div>' +
                                    '</div>' +
                                '</div>' +
                            '</div>'
                        );
                    });

                    // Gérer les événements de survol des vignettes
                    container.on('mouseenter', '.thumbnail-nav a', function(e) {
                        e.preventDefault();
                        var mainImage = $(this).closest('.product').find('.main-image');
                        var newSrc = $(this).find('img').attr('src');

                        mainImage.data('original-src', mainImage.attr('src')); // Stocker l'image d'origine
                        mainImage.attr('src', newSrc); // Changer l'image principale au survol
                        $(this).addClass('active').siblings().removeClass('active'); // Surligner la vignette active
                    });

                    // Remettre l'image principale originale lorsqu'on quitte l'ensemble des vignettes
                    container.on('mouseleave', '.thumbnail-nav', function(e) {
                        e.preventDefault();
                        var mainImage = $(this).closest('.product').find('.main-image');
                        var originalSrc = mainImage.data('original-src'); // Récupérer l'image d'origine stockée

                        mainImage.attr('src', originalSrc); // Remet l'image principale originale
                    });

                    // Initialiser OwlCarousel après le chargement des produits
                    jQuery("#filtrage_Collaboratif .slider-items").owlCarousel({
                        items: 5, // 5 items au-dessus de 1000px de largeur de navigateur
                        itemsDesktop: [1024, 4], // 4 items entre 1024px et 901px
                        itemsDesktopSmall: [900, 3], // 3 items entre 900px et 601px
                        itemsTablet: [600, 2], // 2 items entre 600px et 0;
                        itemsMobile: [320, 1], // 1 item sur petits téléphones
                        navigation: true,
                        navigationText: ["<a class=\"flex-prev\"></a>", "<a class=\"flex-next\"></a>"],
                        slideSpeed: 500,
                        pagination: false
                    });

                } else {
                    container.append("<p>Aucun produit similaire trouvé.</p>");
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error('Erreur AJAX:', textStatus, errorThrown);
                $('#filtrage_Collaboratif').html("<p>Une erreur est survenue lors du chargement des produits similaires.</p>");
            }
        });
    }

    $(document).ready(function() {
        var productId = <?php echo json_encode($_GET['id']); ?>;
        var boutiqueName = <?php echo json_encode($_GET['boutique']); ?>;

        // Charger les produits similaires au démarrage
        loadSimilarProducts_(productId, boutiqueName);
    });
</script>






    <section class="related-pro wow bounceInUp animated">
        <div class="container">
            <div class="slider-items-products">
                <div class="new_title center">
                    <h2>Produits connexes</h2>
                </div>
                <div id="filtrage_Collaboratif" class="product-flexslider hidden-buttons">
                  <div class="slider-items owl-carousel slider-width-col4 products-grid">
                     <!-- Similar products will be loaded here -->
                  </div>
              </div>
        </div>
    </section>











  <!-- Brand logo starts  -->
  <div class="brand-logo wow bounceInUp animated">
    <div class="container">
      <div class="slider-items-products">
        <div id="brand-logo-slider" class="product-flexslider hidden-buttons">
          <div class="slider-items slider-width-col6t"> 
            
            <!-- Item -->
            <div class="item"><a href="#"><img src="images/b-logo3.png" alt="Image"></a> </div>
            <!-- End Item --> 
            
            <!-- Item -->
            <div class="item"><a href="#"><img src="images/b-logo2.png" alt="Image"></a> </div>
            <!-- End Item --> 
            
            <!-- Item -->
            <div class="item"><a href="#"><img src="images/b-logo1.png" alt="Image"></a> </div>
            <!-- End Item --> 
            
            <!-- Item -->
            <div class="item"><a href="#"><img src="images/b-logo4.png" alt="Image"></a> </div>
            <!-- End Item --> 
            
            <!-- Item -->
            <div class="item"><a href="#"><img src="images/b-logo5.png" alt="Image"></a> </div>
            <!-- End Item --> 
            
            <!-- Item -->
            <div class="item"><a href="#"><img src="images/b-logo6.png" alt="Image"></a> </div>
            <!-- End Item --> 
            
            <!-- Item -->
            <div class="item"><a href="#"><img src="images/b-logo1.png" alt="Image"></a> </div>
            <!-- End Item --> 
            
            <!-- Item -->
            <div class="item"><a href="#"><img src="images/b-logo4.png" alt="Image"></a> </div>
            <!-- End Item --> 
            
          </div>
        </div>
      </div>
    </div>
  </div>
  <!-- Brand logo ends  --> 
  
  <?php require_once('partials/footer.php'); ?>