<?php 

$error_message = '';
$success_message = '';
$error_message1 = '';
$success_message1 = '';

$statement = $pdo->prepare("SELECT * FROM tbl_settings WHERE id=1");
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
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlentities($get_boutique);?></title>



















<!-- Mobile Specific -->
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">

<!-- CSS Style 
-->

  <!--
    - favicon
  -->
  <link rel="shortcut icon" href="./assets/images/logo/favicon.ico" type="image/x-icon">

  <!--
    - custom css link
  -->
  <link rel="stylesheet" href="./assets/css/style-prefixs_.css">

  <!--
    - google font link
  -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap"
    rel="stylesheet">



    <link rel="stylesheet" type="text/css" href="css/internal.css">


<!--<link rel="stylesheet" type="text/css" href="css/styles.css" media="all">






<link rel="stylesheet" type="text/css" href="css/internal.css">
<link rel="stylesheet" type="text/css" href="css/bootstrap.min.css">

-->


    <link href="cat/lib/ionicons/css/ionicons.min.css" rel="stylesheet">
     <link rel="stylesheet" href="css/font-awesome.min.css">
    <link rel="stylesheet" href="css/themify-icons.css">
    <link rel="stylesheet" href="css/animate.css"/>  
    <link rel="stylesheet" href="css/datepicker3.css">
    <link rel="stylesheet" href="css/all.css">


<style>
/*--------- 13. Breadcrumbs --------- */
.breadcrumbs {
  padding: 0px;
  margin: auto;
  font-size: 12px;
  background: #fff;
  color: #fff;
  margin-top: 25px;
  letter-spacing:1px
}
.breadcrumb {
  list-style: none;
  overflow: hidden;
  font-size: 12px;
  padding: 0px;
  margin: 0px;
  background: none;
  border-radius:0
}
.breadcrumb li {
  float: left;
}
.breadcrumb li a {
  color: #666;
  text-decoration: none;
  padding: 6px 0 6px 55px;
  background: brown;                   /* fallback color */
  background: #f4f4f4;
  position: relative;
  display: block;
  float: left;
}
.breadcrumb>li+li:before {
  padding: 0px;
  display: none
}
.breadcrumb li a:after {
  content: " ";
  display: block;
  width: 0;
  height: 0;
  border-top: 50px solid transparent;           /* Go big on the size, and let overflow hide */
  border-bottom: 50px solid transparent;
  border-left: 30px solid #f4f4f4;
  position: absolute;
  top: 50%;
  margin-top: -50px;
  left: 100%;
  z-index: 2;
}
.breadcrumb li a:before {
  content: " ";
  display: block;
  width: 0;
  height: 0;
  border-top: 50px solid transparent;
  border-bottom: 50px solid transparent;
  border-left: 30px solid white;
  position: absolute;
  top: 50%;
  margin-top: -50px;
  margin-left: 4px;
  left: 100%;
  z-index: 1;
}
.breadcrumb li:first-child a {
  padding-left: 15px;
}
.breadcrumb li:last-child a {
  background: transparent !important;
  color: #333;
  pointer-events: none;
  cursor: default;
  font-size: 13px;
  padding-top: 4px;
  padding-bottom: 4px;
  font-weight: 700;
  padding-left: 40px
}
.breadcrumb li:last-child a:after {
  border: 0;
}
  </style>



</head>

<body>


  <div class="overlay" data-overlay></div>

  <!--
    - MODAL
  -->

  <div class="modal" data-modal>

    <div class="modal-close-overlay" data-modal-overlay></div>

    <div class="modal-content">

      <button class="modal-close-btn" data-modal-close>
        <ion-icon name="close-outline"></ion-icon>
      </button>

      <div class="newsletter-img">
        <img src="./assets/images/newsletter.png" alt="subscribe newsletter" width="400" height="400">
      </div>

      <div class="newsletter">

        <form action="#">

          <div class="newsletter-header">

            <h3 class="newsletter-title">Subscribe Newsletter.</h3>

            <p class="newsletter-desc">
              Subscribe the <b>Anon</b> to get latest products and discount update.
            </p>

          </div>

          <input type="email" name="email" class="email-field" placeholder="Email Address" required>

          <button type="submit" class="btn-newsletter">Subscribe</button>

        </form>

      </div>

    </div>

  </div>





  <!--
    - NOTIFICATION TOAST
  -->

  <div class="notification-toast" data-toast>

    <button class="toast-close-btn" data-toast-close>
      <ion-icon name="close-outline"></ion-icon>
    </button>

    <div class="toast-banner">
      <img src="./assets/images/products/jewellery-1.jpg" alt="Rose Gold Earrings" width="80" height="70">
    </div>

    <div class="toast-detail">

      <p class="toast-message">
        Someone in new just bought
      </p>

      <p class="toast-title">
        Rose Gold Earrings
      </p>

      <p class="toast-meta">
        <time datetime="PT2M">2 Minutes</time> ago
      </p>

    </div>

  </div>





  <!--
    - HEADER
  -->

  <header>

    <div class="header-top">

      <div class="container">

        <ul class="header-social-container">

          <li>
            <a href="#" class="social-link">
              <ion-icon name="logo-facebook"></ion-icon>
            </a>
          </li>

          <li>
            <a href="#" class="social-link">
              <ion-icon name="logo-twitter"></ion-icon>
            </a>
          </li>

          <li>
            <a href="#" class="social-link">
              <ion-icon name="logo-instagram"></ion-icon>
            </a>
          </li>

          <li>
            <a href="#" class="social-link">
              <ion-icon name="logo-linkedin"></ion-icon>
            </a>
          </li>

        </ul>

       <!-- <div class="header-alert-news">
          <p>
            <b>Bienvenue sur <?php echo htmlentities($get_boutique);?> </b>
           , commande supérieure à 55$ optenez 33% de reduction
          </p>
        </div>-->
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Annonce Dynamique</title>
    <style>
        /* Conteneur de l’annonce */
        .header-alert-news {
            background: linear-gradient(90deg, #ff6b6b, #ff8e53);
            color: white;
            font-weight: bold;
            padding: 6px 12px;
            text-align: center;
            font-size: 14px;
            border-radius: 4px;
            box-shadow: 0px 3px 8px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            max-width: 100%;
            width: 85%;
            margin: 8px auto;
            animation: fadeIn 1s ease-in-out;
        }

        /* Texte animé */
        .header-alert-news p {
            display: inline-block;
            white-space: nowrap;
            overflow: hidden;
            font-size: 13px;
            padding: 5px;
        }

        /* Curseur animé */
        .typing::after {
            content: "|";
            display: inline-block;
            animation: blink 0.6s infinite alternate;
        }

        /* Animation du curseur */
        @keyframes blink {
            from { opacity: 1; }
            to { opacity: 0; }
        }

        /* Animation de fondu */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Responsiveness */
        @media (min-width: 768px) {
            .header-alert-news {
                font-size: 16px;
                width: 75%;
            }
            .header-alert-news p {
                font-size: 14px;
            }
        }

        @media (min-width: 1024px) {
            .header-alert-news {
                font-size: 18px;
                width: 65%;
            }
            .header-alert-news p {
                font-size: 16px;
            }
        }
    </style>
</head>
<body>

<div class="header-alert-news">
    <p id="announcement" class="typing"></p>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function () {
      let text = "Bienvenue sur <?php echo htmlentities($get_boutique); ?> - 33% offerts dès 55$ d'achat !";

        let index = 0;
        let speed = 50; // Vitesse d'affichage
        let delayBeforeRestart = 1500; // Délai avant redémarrage
        let announcementElement = document.getElementById("announcement");

        function typeWriter() {
            if (index < text.length) {
                announcementElement.innerHTML = text.substring(0, index + 1);
                index++;
                setTimeout(typeWriter, speed);
            } else {
                setTimeout(() => {
                    announcementElement.innerHTML = ""; // Efface le texte
                    index = 0;
                    typeWriter(); // Redémarre l'animation
                }, delayBeforeRestart);
            }
        }

        typeWriter(); // Démarrer l'animation
    });
</script>

</body>
</html>


        <div class="header-top-actions">

          <select name="currency">

            <option value="usd">USD &dollar;</option>
            <option value="eur">EUR &euro;</option>

          </select>

          <select name="language">

            <option value="en-US">English</option>
            <option value="es-ES">Espa&ntilde;ol</option>
            <option value="fr">Fran&ccedil;ais</option>

          </select>
 <a href="register.php">Deconnexion</a> 
        </div>

      </div>

    </div>

    <div class="header-main">

      <div class="container">

        <a href="#" class="header-logo">
          <img src="./assets/images/logo/logo.svg" alt="Anon's logo" width="120" height="36">
        </a>

        <div class="header-search-container">

          <input type="search" name="search" class="search-field" placeholder="Enter your product name...">

          <button class="search-btn">
            <ion-icon name="search-outline"></ion-icon>
          </button>

        </div>

        <div class="header-user-actions">
    <?php
                    if(isset($_SESSION['customer'])) {
                        ?>
          <button class="action-btn" >
           <a href="../profil.php"><ion-icon name="person-outline"></ion-icon></a> 
            <span class="count"></span>
          </button>
              <?php
                    } else {
                        ?>
                        <button class="action-btn" >
           <a href="register.php"><ion-icon name="person-outline"></ion-icon></a> 
          </button>
          <?php   
                    }
                    ?>


          <button class="action-btn">
           <a href="panier.php"> <ion-icon name="heart-outline"></ion-icon></a>
            <span class="count">0</span>
          </button>

          <button class="action-btn">
            <?php
                    if(isset($_SESSION['cart_p_id'])) {
                        $table_total_price = 0;
                        $i=0;
                         $table_total_qty = 0;
                        $i=0;
                        foreach($_SESSION['cart_p_qty'] as $key => $value) 
                        {
                            $i++;
                            $arr_cart_p_qty[$i] = $value;
                        } 
                         for($i=1;$i<=count($arr_cart_p_qty);$i++) {
                            $row_total_qty = $arr_cart_p_qty[$i] + $table_total_qty;
                            /*+$arr_cart_p_qty[$i];*/
                            $table_total_qty =  $row_total_qty;
                        }?>
          <a href="../panier.php">  <ion-icon name="bag-handle-outline"></ion-icon></a>
            <span class="count"><?php  echo $table_total_qty;$i=0; ?></span>
            <?php  foreach($_SESSION['cart_p_current_price'] as $key => $value) 
                        {
                            $i++;
                            $arr_cart_p_current_price[$i] = $value;
                        }
                        for($i=1;$i<=count($arr_cart_p_qty);$i++) {
                            $row_total_price = $arr_cart_p_current_price[$i]*$arr_cart_p_qty[$i];
                            $table_total_price = $table_total_price + $row_total_price;
                        }
                        //echo $table_total_price;
                    } else {?>
<a href="../panier.php"><ion-icon name="bag-handle-outline"></ion-icon></a>
            <span class="count">0</span>
                       <?php  }
                    ?>
          </button>

        </div>

      </div>

    </div>

    <nav class="desktop-navigation-menu">

      <div class="container">

        <ul class="desktop-menu-category-list">

          <li class="menu-category">
            <a href="index.php?id=<?= $_GET['id']?>&proprietaire=<?= $_GET['proprietaire']?>&boutique=<?php echo htmlentities($get_boutique);?>" class="menu-title">Accueil</a>
          </li>
          <!-- <li class="menu-category">
            <a href="#" class="menu-title">Categories</a>

            <ul class="dropdown-list">
   <?php
              $statement = $pdo->prepare("SELECT * FROM type_boutique ");
              $statement->execute();
              $result = $statement->fetchAll(PDO::FETCH_ASSOC);
              foreach ($result as $row) {
                ?>
              <li class="dropdown-item">
                <a href="sorte_boutique.php?id=<?php echo $row['id']; ?>&&type=<?php echo $row['type_boutique_nom']; ?>"><?php echo $row['type_boutique_nom']; ?></a>
              </li>
              <?php
              }
              ?>
                  
            </ul>
          </li>-->
<li class="menu-category">

    <a href="#" class="menu-title">Catégories</a>
    <ul class="dropdown-list">
        <?php
        // Récupérer les catégories principales (type_boutique)
        $statement = $pdo->prepare("SELECT * FROM type_boutique");
        $statement->execute();
        $result = $statement->fetchAll(PDO::FETCH_ASSOC);

        foreach ($result as $row) {
            ?>
            <li class="dropdown-item">
                <div class="menu-wrapper">
                    <a href="sorte_boutique.php?id=<?php echo $row['id']; ?>&type=<?php echo $row['type_boutique_nom']; ?>" class="menu-link">
                        <?php echo $row['type_boutique_nom']; ?>
                        <span class="arrow">▶</span> <!-- Flèche -->
                    </a>

                    <!-- Sous-catégories affichées en ligne avec le menu -->
                    <ul class="sub-dropdown">
                        <div class="sub-dropdown-columns">
                            <div class="column">
                                <li class="intermediate-category">
                                    <a href="#">Électronique</a>
                                    <ul class="sub-sub-dropdown">
                                        <li><a href="#">Téléphone</a></li>
                                        <li><a href="#">Ordinateurs</a></li>
                                        <li><a href="#">Accessoires</a></li>
                                    </ul>
                                </li>
                                <li class="intermediate-category">
                                    <a href="#">Mode</a>
                                    <ul class="sub-sub-dropdown">
                                        <li><a href="#">Homme</a></li>
                                        <li><a href="#">Femme</a></li>
                                        <li><a href="#">Enfant</a></li>
                                    </ul>
                                </li>
                            </div>
                            <div class="column">
                                <li class="intermediate-category">
                                    <a href="#">Maison & Jardin</a>
                                    <ul class="sub-sub-dropdown">
                                        <li><a href="#">Meubles</a></li>
                                        <li><a href="#">Décoration</a></li>
                                        <li><a href="#">Électroménager</a></li>
                                    </ul>
                                </li>
                                <li class="intermediate-category">
                                    <a href="#">Sport & Loisirs</a>
                                    <ul class="sub-sub-dropdown">
                                        <li><a href="#">Fitness</a></li>
                                        <li><a href="#">Jeux Vidéo</a></li>
                                        <li><a href="#">Camping</a></li>
                                    </ul>
                                </li>
                            </div>
                        </div>
                    </ul>
                </div>
            </li>
            <?php
        }
        ?>
    </ul>
</li>



<style>

 
/* Style du menu principal */
.menu-category {
    position: relative;
}

.dropdown-list {
    list-style: none;
    padding: 0;
    margin: 0;
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    background-color: white;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    min-width: 250px;
}

.menu-category:hover .dropdown-list {
    display: block;
}

/* Style des catégories principales */
.dropdown-item {
    position: relative;
    padding: 10px;
}

.dropdown-item a {
    display: flex;
    justify-content: space-between;
    align-items: center;
    text-decoration: none;
    color: #333;
    padding: 10px;
}

/* Ajout d'une flèche à droite */
.dropdown-item a .arrow {
    font-size: 14px;
    color: #777;
}

/* Style des sous-catégories */
.sub-dropdown {
    list-style: none;
    padding: 10px;
    margin: 0;
    display: none;
    background-color: white;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    min-width: 400px;
    position: absolute;
    left: 100%;
    top: 0;  /* Empêche l’espace au-dessus */
}

/* Afficher le menu dès qu'on survole */
.dropdown-item:hover .sub-dropdown {
    display: block;
}

/* Deux colonnes pour les sous-catégories */
.sub-dropdown-columns {
    display: flex;
    gap: 20px;
    padding: 10px;
    align-items: flex-start; /* Assurer l'alignement en haut */
}

/* Chaque colonne prend 50% */
.column {
    width: 50%;
}

/* Style des catégories intermédiaires en gris */
.intermediate-category > a {
    display: block;
    color: #666;
    font-weight: bold;
    background: #f5f5f5;
    padding: 8px 12px;
    text-decoration: none;
    border-bottom: 1px solid #ddd;
}

/* Sous-catégories bien alignées */
.sub-sub-dropdown {
    list-style: none;
    padding: 5px;
    margin: 0;
}

.sub-sub-dropdown li a {
    display: block;
    padding: 5px 10px;
    color: #333;
    text-decoration: none;
}

.sub-sub-dropdown li a:hover {
    background: #ddd;
}



</style>



         





        
          <?php 
                    if(isset($_SESSION['customer'])) {
                        ?>
          <li class="menu-category">
            <a href="appropos.php?id=<?php echo $getid;?>&proprietaire=<?php echo $get_proprietaire;?>&boutique=<?php echo htmlentities($get_boutique);?>" class="menu-title">Profil De L'entreprise</a>
          </li>
            <?php
        $statement = $pdo->prepare("SELECT *  FROM tbl_boutiques WHERE nom_boutique='$get_boutique'");
        $statement->execute();
        $result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
     foreach ($result as $row) 

      {?>
      <?php if(isset($_SESSION['customer']['cust_id']) AND $row['id_proprietaire'] == $_SESSION['customer']['cust_id']):?>
          <li class="menu-category">
            <a href="admin_fin/index.php?id=<?= $_GET['id']?>&proprietaire=<?= $_GET['proprietaire']?>&boutique=<?php echo htmlentities($get_boutique);?>" class="menu-title">Admin</a>
          </li>
          <?php endif; ?>
      <?php
                          }
                          ?>









<?php
        $statement = $pdo->prepare("SELECT *  FROM tbl_boutiques WHERE nom_boutique='$get_boutique'");
        $statement->execute();
        $result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
       foreach ($result as $row) 

       {?>
  <?php if(isset($_SESSION['customer']['cust_id']) AND $_SESSION['customer']['cust_id'] !=$row['id_proprietaire']):?> 

  <?php 
      $statement = $pdo->prepare("SELECT * FROM follow WHERE id_follower = ? AND id_following = ?");
      $statement->execute(array($_SESSION['customer']['cust_id'],$row['id']));
      $total_order_completed = $statement->rowCount();

  ?> 
 <?php 
                  if( $total_order_completed == 1){
                      ?>
                      <li class="menu-category">
            <a href="message.php?id=<?php echo $getid;?>&proprietaire=<?php echo $get_proprietaire;?>&boutique=<?php echo htmlentities($get_boutique);?>" class="menu-title">Message</a>
          </li>

          <li class="menu-category">
            <a href="follow.php?followedid=<?php echo $row['id'] ?>" class="menu-title">suivi(e)</a>
          </li>
           <?php }else{?>


          <li class="menu-category">
            <a href="follow.php?followedid=<?php echo $row['id'] ?>" class="menu-title">suivre</a>
          </li>




          <?php }?>

                                   
                                     <?php endif; ?> 
                                                                                         <?php
                          }
                          ?>

        </ul>
         <?php
                    } else {
                        ?>



                         <li class="menu-category">
            <a href="appropos.php?id=<?php echo $getid;?>&proprietaire=<?php echo $get_proprietaire;?>&boutique=<?php echo htmlentities($get_boutique);?>" class="menu-title">Profil De L'entreprise</a>
          </li>

           <!-- <li class="menu-category">
            <a href="message.php?id=<?php echo $getid;?>&proprietaire=<?php echo $get_proprietaire;?>&boutique=<?php echo htmlentities($get_boutique);?>" class="menu-title">Message</a>
          </li>-->

      <?php
        $statement = $pdo->prepare("SELECT *  FROM tbl_boutiques WHERE nom_boutique='$get_boutique'");
        $statement->execute();
        $result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
     foreach ($result as $row) 

      {?>
      <?php if(isset($_SESSION['customer']['cust_id']) AND $row['id_proprietaire'] == $_SESSION['customer']['cust_id']):?>

        <li class="menu-category">
            <a href="admin_fin/index.php?id=<?= $_GET['id']?>&proprietaire=<?= $_GET['proprietaire']?>&boutique=<?php echo htmlentities($get_boutique);?>" class="menu-title">Admin</a>
          </li>


      <?php endif; ?>
      <?php
                          }
                          ?>


<?php
                     $statement = $pdo->prepare("SELECT *  FROM tbl_boutiques WHERE nom_boutique='$get_boutique'");
        $statement->execute();
        $result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
     foreach ($result as $row) 

      {?>
  <?php if(isset($_SESSION['customer']['cust_id']) AND $_SESSION['customer']['cust_id'] !=$row['id_proprietaire']):?> 

  <?php 
$statement = $pdo->prepare("SELECT * FROM follow WHERE id_follower = ? AND id_following = ?");
$statement->execute(array($_SESSION['customer']['cust_id'],$row['id']));
$total_order_completed = $statement->rowCount();



  ?> 
 <?php 
                  if( $total_order_completed == 1){
                      ?>

                      <li class="menu-category">
            <a href="follow.php?followedid=<?php echo $row['id'] ?>" class="menu-title">suivi(e)</a>
          </li>


      
                      
                        <?php }else{?>


          <li class="menu-category">
            <a href="follow.php?followedid=<?php echo $row['id'] ?>" class="menu-title">suivre</a>
          </li>

                 
                              <?php }?>

                                   
                                     <?php endif; ?> 
                                                                                         <?php
                          }
                          ?>
          </ul>
      <?php   
                    }
                    ?>

      </div>

    </nav>

    <div class="mobile-bottom-navigation">

      <button class="action-btn" data-mobile-menu-open-btn>
        <ion-icon name="menu-outline"></ion-icon>
      </button>

      <button class="action-btn">
        <ion-icon name="bag-handle-outline"></ion-icon>

        <span class="count">0</span>
      </button>

      <button class="action-btn">
        <ion-icon name="home-outline"></ion-icon>
      </button>

      <button class="action-btn">
        <ion-icon name="heart-outline"></ion-icon>

        <span class="count">0</span>
      </button>

      <button class="action-btn" data-mobile-menu-open-btn>
        <ion-icon name="grid-outline"></ion-icon>
      </button>

    </div>

    <nav class="mobile-navigation-menu  has-scrollbar" data-mobile-menu>

      <div class="menu-top">
        <h2 class="menu-title">Menu</h2>

        <button class="menu-close-btn" data-mobile-menu-close-btn>
          <ion-icon name="close-outline"></ion-icon>
        </button>
      </div>

      <ul class="mobile-menu-category-list">

        <li class="menu-category">
          <a href="#" class="menu-title">Home</a>
        </li>

        <li class="menu-category">

          <button class="accordion-menu" data-accordion-btn>
            <p class="menu-title">Men's</p>

            <div>
              <ion-icon name="add-outline" class="add-icon"></ion-icon>
              <ion-icon name="remove-outline" class="remove-icon"></ion-icon>
            </div>
          </button>

          <ul class="submenu-category-list" data-accordion>

            <li class="submenu-category">
              <a href="#" class="submenu-title">Shirt</a>
            </li>

            <li class="submenu-category">
              <a href="#" class="submenu-title">Shorts & Jeans</a>
            </li>

            <li class="submenu-category">
              <a href="#" class="submenu-title">Safety Shoes</a>
            </li>

            <li class="submenu-category">
              <a href="#" class="submenu-title">Wallet</a>
            </li>

          </ul>

        </li>

        <li class="menu-category">

          <button class="accordion-menu" data-accordion-btn>
            <p class="menu-title">Women's</p>

            <div>
              <ion-icon name="add-outline" class="add-icon"></ion-icon>
              <ion-icon name="remove-outline" class="remove-icon"></ion-icon>
            </div>
          </button>

          <ul class="submenu-category-list" data-accordion>

            <li class="submenu-category">
              <a href="#" class="submenu-title">Dress & Frock</a>
            </li>

            <li class="submenu-category">
              <a href="#" class="submenu-title">Earrings</a>
            </li>

            <li class="submenu-category">
              <a href="#" class="submenu-title">Necklace</a>
            </li>

            <li class="submenu-category">
              <a href="#" class="submenu-title">Makeup Kit</a>
            </li>

          </ul>

        </li>

        <li class="menu-category">

          <button class="accordion-menu" data-accordion-btn>
            <p class="menu-title">Jewelry</p>

            <div>
              <ion-icon name="add-outline" class="add-icon"></ion-icon>
              <ion-icon name="remove-outline" class="remove-icon"></ion-icon>
            </div>
          </button>

          <ul class="submenu-category-list" data-accordion>

            <li class="submenu-category">
              <a href="#" class="submenu-title">Earrings</a>
            </li>

            <li class="submenu-category">
              <a href="#" class="submenu-title">Couple Rings</a>
            </li>

            <li class="submenu-category">
              <a href="#" class="submenu-title">Necklace</a>
            </li>

            <li class="submenu-category">
              <a href="#" class="submenu-title">Bracelets</a>
            </li>

          </ul>

        </li>

        <li class="menu-category">

          <button class="accordion-menu" data-accordion-btn>
            <p class="menu-title">Perfume</p>

            <div>
              <ion-icon name="add-outline" class="add-icon"></ion-icon>
              <ion-icon name="remove-outline" class="remove-icon"></ion-icon>
            </div>
          </button>

          <ul class="submenu-category-list" data-accordion>

            <li class="submenu-category">
              <a href="#" class="submenu-title">Clothes Perfume</a>
            </li>

            <li class="submenu-category">
              <a href="#" class="submenu-title">Deodorant</a>
            </li>

            <li class="submenu-category">
              <a href="#" class="submenu-title">Flower Fragrance</a>
            </li>

            <li class="submenu-category">
              <a href="#" class="submenu-title">Air Freshener</a>
            </li>

          </ul>

        </li>

        <li class="menu-category">
          <a href="#" class="menu-title">Blog</a>
        </li>

        <li class="menu-category">
          <a href="#" class="menu-title">Hot Offers</a>
        </li>
         <li class="menu-category">
            <a href="apropos.php" class="menu-title">À propos</a>
          </li>
          <li class="menu-category">
            <a href="faq.php" class="menu-title">FAQS</a>
          </li>
          <li class="menu-category">
            <a href="faq.php" class="menu-title">Admin</a>
          </li>



      </ul>

      <div class="menu-bottom">

        <ul class="menu-category-list">

          <li class="menu-category">

            <button class="accordion-menu" data-accordion-btn>
              <p class="menu-title">Language</p>

              <ion-icon name="caret-back-outline" class="caret-back"></ion-icon>
            </button>

            <ul class="submenu-category-list" data-accordion>

              <li class="submenu-category">
                <a href="#" class="submenu-title">English</a>
              </li>

              <li class="submenu-category">
                <a href="#" class="submenu-title">Espa&ntilde;ol</a>
              </li>

              <li class="submenu-category">
                <a href="#" class="submenu-title">Fren&ccedil;h</a>
              </li>

            </ul>

          </li>

          <li class="menu-category">
            <button class="accordion-menu" data-accordion-btn>
              <p class="menu-title">Currency</p>
              <ion-icon name="caret-back-outline" class="caret-back"></ion-icon>
            </button>

            <ul class="submenu-category-list" data-accordion>
              <li class="submenu-category">
                <a href="#" class="submenu-title">USD &dollar;</a>
              </li>

              <li class="submenu-category">
                <a href="#" class="submenu-title">EUR &euro;</a>
              </li>
            </ul>
          </li>

        </ul>

        <ul class="menu-social-container">

          <li>
            <a href="#" class="social-link">
              <ion-icon name="logo-facebook"></ion-icon>
            </a>
          </li>

          <li>
            <a href="#" class="social-link">
              <ion-icon name="logo-twitter"></ion-icon>
            </a>
          </li>

          <li>
            <a href="#" class="social-link">
              <ion-icon name="logo-instagram"></ion-icon>
            </a>
          </li>

          <li>
            <a href="#" class="social-link">
              <ion-icon name="logo-linkedin"></ion-icon>
            </a>
          </li>

        </ul>

      </div>

    </nav>

  </header>


