<?php require('partials/headers.php'); ?>
<?php
// Check if the customer is logged in or not
if(!isset($_SESSION['customer'])) {
    header('location: '.BASE_URL.'register.php');
    exit;
} else {
    // If customer is logged in, but admin make him inactive, then force logout this user.
    $statement = $pdo->prepare("SELECT * FROM tbl_customer WHERE cust_id=? AND cust_status=?");
    $statement->execute(array($_SESSION['customer']['cust_id'],0));
    $total = $statement->rowCount();
    if($total) {
        header('location: '.BASE_URL.'register.php');
        exit;
    }
}
?>
<?php
//define('DB_SERVER','localhost');
//define('DB_USER','root');
//define('DB_PASS' ,'');
//define('DB_NAME', 'ecommerceweb');
//$cons = mysqli_connect(DB_SERVER,DB_USER,DB_PASS,DB_NAME);
// Check connection
//if (mysqli_connect_errno())
//{
 //echo "Failed to connect to MySQL: " . mysqli_connect_error();
//}
?>

<style type="text/css">
   .heading-rights{
    overflow: hidden;
   } 
   .heading-rights ul{
     background: #40403E;
  border-bottom: 1px solid #3399ff;
  list-style: none outside none;
  margin: 0 0 30px;
  padding: 0;
  color: white;
  width: 100%;
   }
.heading-rights .nav-pills  li .nav-link{
  border: 0 none;
  border-radius: 0;
  color: #fff;
  display: block;
 padding: 10;
  font-size: 14px;
  text-transform: uppercase;
   float: right;
  
}
.heading-rights .nav-pills  .nav-link a:hover{
  background:#3399ff;
  color:#fff;
}

.nav-pills .nav-item a.active 
{
-moz-border-bottom-colors: none;
  -moz-border-left-colors: none;
  -moz-border-right-colors: none;
  -moz-border-top-colors: none;
  background-color: #3399ff;
  border:0px;
  color: #FFFFFF;
  cursor: default;
  margin-right:0;
  margin-left:0;
} 


  .nav-pills a.active  a:hover,.nav-pills a.active  a:focus {
  -moz-border-bottom-colors: none;
  -moz-border-left-colors: none;
  -moz-border-right-colors: none;
  -moz-border-top-colors: none;
  background-color: #3399ff;
  border:0px;
  color: #FFFFFF;
  cursor: default;
  margin-right:0;
  margin-left:0;
}

.nav-tabs  li  a {
  border: 1px solid rgba(0, 0, 0, 0);
  border-radius: 4px 4px 0 0;
  line-height: 1.42857;
  margin-right:0;
  color: white;
}


.section-title .title {
  display: inline-block;
  
  margin: 0px;
}
.section-title {
  position: relative;
  margin-bottom: 30px;
}
.section-nav {
  overflow: hidden;
}
.section-nav  ul {
  background: #40403E;
  border-bottom: 1px solid #3399ff;
  list-style: none outside none;
  margin: 0 0 30px;
  padding: 0;
  width: 100%;

}
.section-nav .nav-tabs li button {
  border: 0 none;
  border-radius: 0;
  color: #B3AFA8;
  display: block;
 
  font-size: 14px;
  text-transform: uppercase;
   float: right;
  
}
.section-nav .nav-tabs li button:hover{
  background:#3399ff
  color:#fff;
}
.nav-tabs .nav-item button.active 
{
-moz-border-bottom-colors: none;
  -moz-border-left-colors: none;
  -moz-border-right-colors: none;
  -moz-border-top-colors: none;
  background-color: #3399ff;
  border:0px;
  color: #FFFFFF;
  cursor: default;
  margin-right:0;
  margin-left:0;
} 


  .nav-tabs button.active  button:hover,.nav-tabs button.active  button:focus {
  -moz-border-bottom-colors: none;
  -moz-border-left-colors: none;
  -moz-border-right-colors: none;
  -moz-border-top-colors: none;
  background-color: #3399ff;
  border:0px;
  color: #FFFFFF;
  cursor: default;
  margin-right:0;
  margin-left:0;
}

.nav-tabs  li  button {
  border: 1px solid rgba(0, 0, 0, 0);
  border-radius: 4px 4px 0 0;
  line-height: 1.42857;
  margin-right:0;
}






.profil-post img{
      border-radius: 100%;
      height: 70px;
      width: 72px;
      border: 7px solid #0084ff;
      box-shadow: 0px 0px 10px rgba(0,0,0,.2);
    }
 .profil-posts img{
      border-radius: 100%;
      height: 50px;
      width: 150px;
      border: 3px solid #0084ff;
      box-shadow: 0px 0px 10px rgba(0,0,0,.2);
    }

   .over-headers{
    margin-top: 110px;
  }
  .head-profil{
    border-right: 5px solid #E9E9E9;
  }
     .card {
    box-shadow: 0 4px 8px 0 rgba(0, 0, 0, 0.2);
    margin: auto;
    text-align: center;
    widths: 105%;
     margin-lefts: -15px;
    height: 150px;
    border:none;
}
.profile-header img{
  height: 120px;
  width: 120px;
  border-radius: 100%;
  border: solid 3px #0084ff;;
  margin-top: -135px;
}

.reseau ul{
    list-style: none;
    
  }
  .reseau ul li{
     display: inline-block;
  }
   .reseau .fb{
     background: #3B5A98;
     padding: 4px;
     color: #fff;
     border-radius: 100%;
  }
   .reseau .tw{
     background: #55AEEE;
     padding: 4px;
     color: #fff;
     border-radius: 100%;
  }
     .reseau .wt{
     background: #00E73D;
     padding: 4px;
     color: #fff;
     border-radius: 100%;
  }
   .reseau .em{
     background: #D64337;
     padding: 4px;
     color: #fff;
     border-radius: 100%;
  }

  .separateur{
    border-top: 5px solid #E9E9E9;
    margin-left: -15px;
    width: 105%; 
  }
  .separateurs{
    border-top: 5px solid #E9E9E9;
    margin-left: -15px;
    width: 115%; 
  }
 .profil-font img{
  height: 150px;
  opacity: 0.4;

 }

 .enligne-membres img{
  border-radius: 100%;
  height: 60px;
  width: 60px;
  box-shadow: 0px 0px 10px #30E3C5; 
 }

  .status
  {
    background: #fff;
    padding: 5px;

  }
  .statuts
  {
    background: #fff;
  

  }
  .status-post{
        border: 1px solid #e3e3e3;
        background-color: #fff;
    }
    .status-post textarea{
        border: none;
        
    }
     .status-post textarea:focus{
        box-shadow: none;
        
    }
    .status-post-submit{
        border-top: 1px solid #e9e9e9;
        padding: 0.5em 1em;
        overflow: hidden;
        margin-bottom: 0;
    }
     .status-post-submit .btn{
       float: right;
    }
    .statut-poster{
      background: #fff;
    }
   
    .boutique1{
      margin-top: 10px; 
      margin-right: -14px;
      margin-left: 7px;  
    }
   .boutique2{
      margin-top: 10px; 
      margin-left: -14px; 
      margin-right: 7px;     

   }

   .statut-poste p {
 
  line-height: 24px;
  font-size: 14px;

  font-weight: normal;
  
 }
 .sabonner img{
  height: 50px;
  width: 60px;
  border-radius: 100%;
  border: solid 3px #fff;
  border-radius: 100%;
 }























   
    
         body{
    background: #E9E9E9;
  }
 

</style>
     <div class="container mt-3">

        <div class="row">
            <div class="col-md-12 mb-3">

<?php
                            include('partials/_flash.php');
                            include('partials/_errors.php');
                            ?>



           <?php include('views/nav.php'); ?>










                         <style type="text/css">
               nav .nav-item  a{
                    color: #3d464d;
                }
            </style>


               





                 <!--   <nav class="breadcrumb  mb-3 p-3 " style="color:black; background: #fff;">

                <li class="nav-item">
                   <a class="nav-link " href="profil.php">Profil </a>
                 </li>
                
                 <li class="nav-item">
                   <a class="nav-link " href="message.php"><span class="icon-envelope-os"></span>Push message</a>

</li>

                                
        
   <div class="nav-item dropdown">
            <a href="#" class="nav-link " data-toggle="dropdown">Infos </a>
                  <div class="dropdown-menu bg-primary rounded-0 border-0 m-0">
                    <a href="creation_boutique.php" class="dropdown-item">Creez votre boutique</a>
                    <a href="suivre_commnde.php" class="dropdown-item">Historique des commandes</a>
                    <a href="Adress-de-livraison.php" class="dropdown-item">Address de livraison / facturation</a>
                    <a href="paiement-en-attente-de-commande.php" class="dropdown-item">Paiement en attente de commande</a>
                     <a href="paramettre.php" class="dropdown-item">Paramettres</a>

                </div>
    </div>

    </nav>-->
            </div>
        </div>
         <div class="row">
             <div class="col-md-8">



     <div class="">







       <div class="card  text-dark bg-white profil-font">
            <?php
        if(isset( $_SESSION['customer']['photo']) AND !empty( $_SESSION['customer']['photo']))
        {
         ?>
     <img src="membres/Avatar/default/logo.png">
 <?php 
        }
    else
    {
        ?>
    <img src="images/category/logo.png">
  <?php
    }
    ?>
            <div class="overlay"></div>
  <div class="card-img-overlay" >
    <div class="row mt-5">
      <div class="col-md-3">
      </div>
      <div class="col-md-5 col-6" >
        <p class="card-text float-left text-bark" style="margin-left: ; color: #000;">
 
    

<?php 
$requser = $pdo->prepare("SELECT * FROM tbl_customer WHERE   cust_id = ?");
$requser->execute(array($_SESSION['customer']['cust_id']));
$user_infos = $requser->fetch();
?>
 <!--<?php echo $_SESSION['customer']['cust_name']; ?>-->
 <?php echo $user_infos['cust_name']; ?>
        </p><br>
        <p class="card-text float-left text-dark " style="margin-left: ; color: #898989;">
<?php echo $user_infos['cust_city']; ?> &nbsp;
<?php echo $user_infos['cust_b_address']; ?>
    </p>
      </div>

 
   
    

      <div class="col-md-4 col-6 mt-4">

         <p class="card-text float-right text-white  text">
         <a href="customer-profile-update.php" class="btn btn-primary btn-sm text-white">Editer mon profil</a> <br> 
            
         </p> 


      
        
                    <p class="card-text float-right text-white  text">
                 <br>
           
                <br>
   
             <p class="card-text float-right text-white  text">
<span class="badge badge-primary badge-pill" style="color: #fff; background:;">(0)</span> Produit(s) publier </p>
           
      
          
         </p>

      </div>













    </div>
  </div>
</div>
 <div class="col-md-12 news statuts">
    <div class="row">
      <div class="col-md-5">
        <div class="row">
          <div class="col-md-5 col-6">
            <div class="profile-header">
             <?php
  if(isset( $_SESSION['customer']['photo']) AND !empty( $_SESSION['customer']['photo']))
        {
         ?>
   
    <div class="pro">
    <a href="assets/uploads/profil/<?php echo $_SESSION['customer']['photo']; ?>" target="download">
    <img src="assets/uploads/profil/<?php echo $_SESSION['customer']['photo']; ?>"  class="card-img-top pro" alt="profil">
    </a>
  </div>
    
 <?php 
        }
    else
    {
        ?> 
                        
      <div class="pro">
    <a href="membres/Avatar/default/link-default.jpg" target="download">
    <img src="membres/Avatar/default/link-default.jpg"  class="card-img-top pro" alt="profil">
    </a>
  </div>
        
                            
   
  <?php
    }
    ?>
            </div>
          </div>
         <!-- <div class="col-md-12 col-6 mt-1 ml-2">
           <div class="reseau">
                 <ul class="contact-utilisateur">
                   <li>
<a href="//facebook.com/'.$userinfo['facebook'].'" class="btn-floating btn-fb " style="background: #3b5998;color: #fff; ; border-radius: 100%;"><i class="icon-facebook fb"></i></a>
                  </li>
                  <li>
<a href="//twitter.com/'.$userinfo['twitter'].'" class="btn-floating btn-tw mx-1"style="background: #55acee;color: #fff; border-radius: 100%;"><span class="icon-twitter tw"></span></a>
                 </li>
                 <li>
<a href="mailto:'.$userinfo['telephone'].'" class="btn-floating btn-dribbble mx-1" style="background: #D64637;color: #fff; border-radius: 100%;"><span class="icon-whatsapp wt"></span></a>

   <li>
<a href="mailto:'.$userinfo['email'].'" class="btn-floating btn-dribbble mx-1" style="background: #D64637;color: #fff; border-radius: 100%;"><span class="icon-envelope em"></span></a>
                 </li>
                </ul>
            </div>
          </div>-->
        </div>
      </div>
      <div class="col-md-7 col-12 mt-1">
           <?php
$statement = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE   id_proprietaire =".$_SESSION['customer']['cust_id']);
$statement->execute();
$total_top_boutique = $statement->rowCount();


$requser = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE   id_proprietaire = ?");
$requser->execute(array($_SESSION['customer']['cust_id']));
$userinfos = $requser->fetch();

        if(isset($userinfos['id_proprietaire']) AND !empty($userinfos['id_proprietaire']))
        {
         ?>
           
                    <p class="card-text float-left text-dark  text">
<span class="badge badge-primary badge-pill" style="color: #fff; background:;">(<?php echo $total_top_boutique?>)</span> <a href="mes_boutique.php"  style="color: #000;"> Boutiques </a> </p> 

                                <?php 
        }
    else
    {
        ?>                     
   
  <?php
    }
    ?>


<?php 

$statements = $pdo->prepare('SELECT DISTINCT `id_follower`,`id_following`,`date_du_suiveur` FROM `follow` WHERE 
id_follower="'.$_SESSION['customer']['cust_id'].'"  ORDER BY `date_du_suiveur` DESC ');
$statements->execute();
$total_order_completeds = $statements->rowCount();

$user_ps = $statements->fetch();

/*echo $user_ps['id_following'];

$categorie_p = $pdo->prepare("SELECT * FROM tbl_product WHERE  ecat_id = ?");
$categorie_p->execute(array($row1['ecat_id']));
$categorie_id = $categorie_p->fetch();
*/


  //$statement = $pdo->prepare("SELECT DiSTINCT ecat_id FROM tbl_product WHERE nom_boutique='$get_boutique'");
     //   $statement->execute();
     //   $result = $statement->fetchAll(PDO::FETCH_ASSOC);     


//$sql1='SELECT DISTINCT `id_follower`,`id_following`,`date_du_suiveur` FROM `follow` WHERE 
//id_following="'.$_SESSION['customer']['cust_id'].'"  ORDER BY `date_du_suiveur` DESC '; 
//$result=mysqli_query($cont, $sql1);
//$abonner=mysqli_num_rows($result);
?>

<?php 
 if($total_order_completeds>0) 
    { ?>
<p class="card-text float-left text-dark  text"> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
<span class="badge badge-primary badge-pill" style="color: #fff; background:;">(<?php echo$total_order_completeds; ?>)</span> <a href="abonnement_boutique.php"  style="color: #000;"> Abonnements boutique </a></p>&nbsp;&nbsp;&nbsp;&nbsp;
 <?php  }else{ ?>
<p class="card-text float-left text-dark  text"> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
<span class="badge badge-primary badge-pill" style="color: #fff; background:;">(0)</span> Abonnements boutiques </p>&nbsp;&nbsp;&nbsp;&nbsp;
    <?php }
    ?>





      </div>
    </div>
    </div>
<div class="row">
 
  </div>
</div>

<!---formation boutique -->
















<div class="headings heading-flexs heading-borders mt-3 text-white p-0">
                      
                       <div class="heading-rights  text-white">
                            <ul class="nav nav-pills nav-border-anim justify-content-centers p-0" role="tablist">
                                <li class="nav-item p-0">
                                    <a class="nav-link active text-white"   href="profil.php" role="tab" >Fortement recommandé</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link text-white" href="actualite.php" >Actualites</a>
                                </li>
                              
                            </ul>
                       </div><!-- End .heading-right -->
                    </div><!-- End .heading -->



                    <div class="tab-content tab-content-carousel">
                        <div class="tab-pane p-0 fade show active" id="hot-all-tab" role="tabpanel" aria-labelledby="hot-all-link">

                            <div class="row">
                                  <?php

       $statement = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE id_proprietaire!=".$_SESSION['customer']['cust_id']."");
       $statement->execute();
        $result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
     foreach ($result as $rowz) 

      {

       $statementb = $pdo->prepare("SELECT * FROM tbl_product WHERE nom_boutique=? order by rand() ");
       $statementb->execute(array($rowz['nom_boutique']));
       $total_order_completedb = $statementb->rowCount();
       $resultb = $statementb->fetchAll(PDO::FETCH_ASSOC);                            
     foreach ($resultb as $rowb) 

      {?>
                                <div class="col-md-3 col-6">
                                    
                                <div class="product">
                                   <figure class="product-media">
                                        <span class="product-label label-sale">vente</span>
                                        <a href="detail.php?id=<?php echo $rowb['p_id']; ?>&boutique=<?php echo $rowb['nom_boutique']; ?>">
                                            <img src="boutiques/admin_fin/assets/uploads/<?php echo $rowb['p_featured_photo']; ?>" alt="Product image" class="product-image" style="height: 200px; width:100%;">
                                        </a>

                                        <div class="product-action-vertical">
                                            <a href="index.php?pid=<?php echo htmlentities($rowb['p_id'])?>&&action=favories" class="btn-product-icon btn-wishlist btn-expandable"><span>Ajouter favories</span></a>
                                           
                                        </div><!-- End .product-action-vertical -->

                                        <div class="product-action">
                                            <a href="detail.php?id=<?php echo $rowb['p_id']; ?>&boutique=<?php echo $rowb['nom_boutique']; ?>" class="btn-product btn-cart" title="Add to cart"><span>Panier</span></a>
                                        </div><!-- End .product-action -->
                                    </figure><!-- End .product-media -->

                                    




   <div class="product-body">
<?php
$categorie_p = $pdo->prepare("SELECT * FROM tbl_end_category WHERE  ecat_id = ?");
$categorie_p->execute(array($rowb['ecat_id']));
$categorie_id = $categorie_p->fetch();

$id_boutique = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE  nom_boutique = ?");
$id_boutique->execute(array($rowz['nom_boutique']));
$id_row = $id_boutique->fetch();
 $_SESSION['id_num']=$id_row['id'];
?>
                                        <div class="product-cat">
                                            <a href="boutiques/shop/index.php?id=<?php echo  $_SESSION['id_num'];?>&boutique=<?php echo $rowb['nom_boutique']; ?>"><?php echo $rowb['nom_boutique'];?></a><br>
                                             <a href="boutiques/admin_fin/assets/uploads/<?php echo $rowb['p_featured_photo']; ?>"><?php echo $categorie_id['ecat_name'];?></a>
                                        </div><!-- End .product-cat -->
                                    
                                        <h3 class="product-title"><a href="detail.php?id=<?php echo $rowb['p_id']; ?>&boutique=<?php echo $rowb['nom_boutique']; ?>"><?php echo $rowb['p_name']; ?></a></h3><!-- End .product-title -->
                                        <div class="product-price">
                                              <span class="new-price">$<?php echo $rowb['p_current_price']; ?></span>
                                 
                                    <?php if($rowb['p_old_price'] != ''): ?>
                                        <span class="old-price">était $<?php echo $rowb['p_old_price']; ?></span>
                                   
                                    <?php endif; ?>
                                          
                                            
                                        </div><!-- End .product-price -->
                                        <div class="rating">
                                    <?php
                                    $t_rating = 0;
                                    $statement1 = $pdo->prepare("SELECT * FROM tbl_rating WHERE p_id=?");
                                    $statement1->execute(array($rowb['p_id']));
                                    $tot_rating = $statement1->rowCount();
                                    if($tot_rating == 0) {
                                         $avg_rating = 0;
                                    } else {
                                        $result1 = $statement1->fetchAll(PDO::FETCH_ASSOC);
                                        foreach ($result1 as $row1) {
                                            $t_rating = $t_rating + $row1['rating'];
                                        }
                                        $avg_rating = $t_rating / $tot_rating;
                                    }
                                    ?>
                                    <?php
                                    if($avg_rating == 0) {
                                        echo '';
                                    }
                                    elseif($avg_rating == 1.5) {
                                        echo '
                                            <i class="fa fa-star" style="color:#fcb941;"></i>
                                            <i class="fa fa-star-half-o" style="color:#cccccc"></i>
                                            <i class="fa fa-star-o" style="color:#cccccc"></i>
                                            <i class="fa fa-star-o" style="color:#cccccc"></i>
                                            <i class="fa fa-star-o" style="color:#cccccc"></i>
                                        ';
                                    } 
                                    elseif($avg_rating == 2.5) {
                                        echo '
                                            <i class="fa fa-star" style="color:#fcb941;"></i>
                                            <i class="fa fa-star" style="color:#fcb941;"></i>
                                            <i class="fa fa-star-half-o" style="color:#cccccc"></i>
                                            <i class="fa fa-star-o" style="color:#cccccc"></i>
                                            <i class="fa fa-star-o" style="color:#cccccc"></i>
                                        ';
                                    }
                                    elseif($avg_rating == 3.5) {
                                        echo '
                                            <i class="fa fa-star" style="color:#fcb941;"></i>
                                            <i class="fa fa-star" style="color:#fcb941;"></i>
                                            <i class="fa fa-star" style="color:#fcb941;"></i>
                                            <i class="fa fa-star-half-o" style="color:#cccccc"></i>
                                            <i class="fa fa-star-o" style="color:#cccccc"></i>
                                        ';
                                    }
                                    elseif($avg_rating == 4.5) {
                                        echo '
                                            <i class="fa fa-star" style="color:#fcb941;"></i>
                                            <i class="fa fa-star" style="color:#fcb941;"></i>
                                            <i class="fa fa-star" style="color:#fcb941;"></i>
                                            <i class="fa fa-star" style="color:#fcb941;"></i>
                                            <i class="fa fa-star-half-o" style="color:#cccccc"></i>
                                        ';
                                    }
                                    else {
                                        for($i=1;$i<=5;$i++) {
                                            ?>
                                            <?php if($i>$avg_rating): ?>
                                                <i class="fa fa-star-o" style="color:#cccccc"></i>
                                            <?php else: ?>
                                                <i class="fa fa-star" style="color:#fcb941;"></i>
                                            <?php endif; ?>
                                            <?php
                                        }
                                    }                                    
                                    ?>
                                </div>
                                    </div><!-- End .product-body -->

                                </div><!-- End .product -->
                                </div>

      <?php

 }
}?>

                          
                            </div>







                            <div class="owl-carousel owl-simple carousel-equal-height carousel-with-shadow" data-toggle="owl" 
                                data-owl-options='{
                                    "nav": false, 
                                    "dots": true,
                                    "margin": 20,
                                    "loop": false,
                                    "responsive": {
                                        "0": {
                                            "items":2
                                        },
                                        "480": {
                                            "items":2
                                        },
                                        "768": {
                                            "items":3
                                        },
                                        "992": {
                                            "items":4
                                        },
                                        "1280": {
                                            "items":4,
                                            "nav": true
                                        }
                                    }
                                }'>
                            


                        

                          

                            </div><!-- End .owl-carousel -->
                        </div><!-- .End .tab-pane -->
                        <div class="tab-pane p-0 fade" id="hot-elec-tab" role="tabpanel" aria-labelledby="hot-elec-link">



    <div class="row">
<?php
$statement = $pdo->prepare("SELECT * FROM follow WHERE   id_follower =".$_SESSION['customer']['cust_id']);
$statement->execute();
$total_top_category = $statement->rowCount();


//echo $total_top_category;

if ($total_top_category > 0) {

 $statement = $pdo->prepare("SELECT * FROM follow WHERE   id_follower =".$_SESSION['customer']['cust_id']);
                                    $statement->execute();
                                    $result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
                                    foreach ($result as $row) {

 $statement = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE   id =".$row['id_following']);
                                    $statement->execute();
                                    $result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
                                    foreach ($result as $rows) {
$boutique = $rows['nom_boutique'];

$statements = $pdo->prepare("SELECT * FROM tbl_product  WHERE  nom_boutique ='$boutique'  order by rand()");
                                    $statements->execute();
                                    $results = $statements->fetchAll(PDO::FETCH_ASSOC);                            
                               foreach ($results as $row1) {?>
                            
                                <div class="col-md-3 col-6">
       <div class="product">
                                    <figure class="product-media">
                                        <span class="product-label label-sale">vente</span>
                                        <a href="detail.php?id=<?php echo $row1['p_id']; ?>&boutique=<?php echo $row1['nom_boutique']; ?>">
                                            <img src="boutiques/admin_fin/assets/uploads/<?php echo $row1['p_featured_photo']; ?>" alt="Product image" class="product-image" style="height: 200px; width:100%;">
                                        </a>

                                        <div class="product-action-vertical">
                                            <a href="index.php?pid=<?php echo htmlentities($row1['p_id'])?>&&action=favories" class="btn-product-icon btn-wishlist btn-expandable"><span>Ajouter favories</span></a>
                                           
                                        </div><!-- End .product-action-vertical -->

                                        <div class="product-action">
                                            <a href="detail.php?id=<?php echo $row1['p_id']; ?>&boutique=<?php echo $row1['nom_boutique']; ?>" class="btn-product btn-cart" title="Add to cart"><span>Panier</span></a>
                                        </div><!-- End .product-action -->
                                    </figure><!-- End .product-media -->

                                    <div class="product-body">
                                                                                                          <?php


$categorie_p = $pdo->prepare("SELECT * FROM tbl_end_category WHERE  ecat_id = ?");
$categorie_p->execute(array($row1['ecat_id']));
$categorie_id = $categorie_p->fetch();

$id_boutique = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE  nom_boutique = ?");
$id_boutique->execute(array($row1['nom_boutique']));
$id_row = $id_boutique->fetch();
 $_SESSION['id_num']=$id_row['id'];
?>
                                        <div class="product-cat">
                                            <a href="boutiques/shop/index.php?id=<?php echo  $_SESSION['id_num'];?>&boutique=<?php echo $row1['nom_boutique']; ?>"><?php echo $row1['nom_boutique'];?></a><br>
                                             <a href="boutiques/admin_fin/assets/uploads/<?php echo $row1['p_featured_photo']; ?>"><?php echo $categorie_id['ecat_name'];?></a>
                                        </div><!-- End .product-cat -->
                                    
                                        <h3 class="product-title"><a href="detail.php?id=<?php echo $row1['p_id']; ?>&boutique=<?php echo $row1['nom_boutique']; ?>"><?php echo $row1['p_name']; ?></a></h3><!-- End .product-title -->
                                        <div class="product-price">
                                              <span class="new-price">$<?php echo $row1['p_current_price']; ?></span>
                                 
                                    <?php if($row1['p_old_price'] != ''): ?>
                                        <span class="old-price">était $<?php echo $row1['p_old_price']; ?></span>
                                   
                                    <?php endif; ?>
                                          
                                            
                                        </div><!-- End .product-price -->
                                        <div class="rating">
                                    <?php
                                    $t_rating = 0;
                                    $statement1 = $pdo->prepare("SELECT * FROM tbl_rating WHERE p_id=?");
                                    $statement1->execute(array($row1['p_id']));
                                    $tot_rating = $statement1->rowCount();
                                    if($tot_rating == 0) {
                                         $avg_rating = 0;
                                    } else {
                                        $result1 = $statement1->fetchAll(PDO::FETCH_ASSOC);
                                        foreach ($result1 as $row1) {
                                            $t_rating = $t_rating + $row1['rating'];
                                        }
                                        $avg_rating = $t_rating / $tot_rating;
                                    }
                                    ?>
                                    <?php
                                    if($avg_rating == 0) {
                                        echo '';
                                    }
                                    elseif($avg_rating == 1.5) {
                                        echo '
                                            <i class="fa fa-star" style="color:#fcb941;"></i>
                                            <i class="fa fa-star-half-o" style="color:#cccccc"></i>
                                            <i class="fa fa-star-o" style="color:#cccccc"></i>
                                            <i class="fa fa-star-o" style="color:#cccccc"></i>
                                            <i class="fa fa-star-o" style="color:#cccccc"></i>
                                        ';
                                    } 
                                    elseif($avg_rating == 2.5) {
                                        echo '
                                            <i class="fa fa-star" style="color:#fcb941;"></i>
                                            <i class="fa fa-star" style="color:#fcb941;"></i>
                                            <i class="fa fa-star-half-o" style="color:#cccccc"></i>
                                            <i class="fa fa-star-o" style="color:#cccccc"></i>
                                            <i class="fa fa-star-o" style="color:#cccccc"></i>
                                        ';
                                    }
                                    elseif($avg_rating == 3.5) {
                                        echo '
                                            <i class="fa fa-star" style="color:#fcb941;"></i>
                                            <i class="fa fa-star" style="color:#fcb941;"></i>
                                            <i class="fa fa-star" style="color:#fcb941;"></i>
                                            <i class="fa fa-star-half-o" style="color:#cccccc"></i>
                                            <i class="fa fa-star-o" style="color:#cccccc"></i>
                                        ';
                                    }
                                    elseif($avg_rating == 4.5) {
                                        echo '
                                            <i class="fa fa-star" style="color:#fcb941;"></i>
                                            <i class="fa fa-star" style="color:#fcb941;"></i>
                                            <i class="fa fa-star" style="color:#fcb941;"></i>
                                            <i class="fa fa-star" style="color:#fcb941;"></i>
                                            <i class="fa fa-star-half-o" style="color:#cccccc"></i>
                                        ';
                                    }
                                    else {
                                        for($i=1;$i<=5;$i++) {
                                            ?>
                                            <?php if($i>$avg_rating): ?>
                                                <i class="fa fa-star-o" style="color:#cccccc"></i>
                                            <?php else: ?>
                                                <i class="fa fa-star" style="color:#fcb941;"></i>
                                            <?php endif; ?>
                                            <?php
                                        }
                                    }                                    
                                    ?>
                                </div>
                                    </div><!-- End .product-body -->
                                </div><!-- End .product -->
                            </div>

                                 <?php   }

                                        }
                                    }
}
else{
echo 'Aucune actualité';
}
    ?>

   </div>












































































                        </div><!-- .End .tab-pane -->
                    </div>







             </div>
                <div class="col-md-4">
                        <div class="row">
                <div class="col-md-12">
                       <div class="section-nav ">
                <ul class="nav nav-tabs" id="myTab" role="tablist">
                 <li class="nav-item " role="presentation">
                  <button class="nav-link active text-white" id="home-tab" data-bs-toggle="tab" data-bs-target="#home-tab-pane" type="button" role="tab" aria-controls="home-tab-pane" aria-selected="true">Abonnez vous </button>
                </li>
              </ul>
             </div>





       <div class="owl-carousel owl-simple carousel-equal-height carousel-with-shadow sticky-top" data-toggle="owl" 
                                data-owl-options='{
                                    "nav": false, 
                                    "dots": true,
                                    "margin": 20,
                                    "loop": false,
                                    "responsive": {
                                        "0": {
                                            "items":2
                                        },
                                        "480": {
                                            "items":2
                                        },
                                        "768": {
                                            "items":2
                                        },
                                        "992": {
                                            "items":2
                                        },
                                        "1280": {
                                            "items":2,
                                            "nav": true
                                        }
                                    }
                                }'>



<?php



$req_membre = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE id_proprietaire!=".$_SESSION['customer']['cust_id']."");
$req_membre->execute();
$_total = $req_membre->rowCount();

//var_dump($_total);

?>


  <?php
                      while ($tbl_boutiques=$req_membre->fetch()) {


                      //  echo  $tbl_boutiques['id_proprietaire'];
//




                        $req_follow = $pdo->prepare("SELECT * FROM follow WHERE id_follower=".$_SESSION['customer']['cust_id']." AND id_following=".$tbl_boutiques['id']." ");
                        $req_follow->execute();
                        $follow = $req_follow->rowCount();

                        //var_dump($follow);




                       // $req_follow= $bdd->query("SELECT * FROM follow WHERE id_follower=".$_SESSION['id']." AND id_following=".$membres['id']." ");
                      // $follow= $req_follow->rowCount(); ?>

                      
                       
                           
                                <?php  if ($follow==0) {?>


                        
                   <div class="product">
                                      <figure class="product-media">
    

         <?php
   // echo  $tbl_boutiques['type_boutique'];
$type_b = $pdo->prepare("SELECT * FROM type_boutique WHERE id = ?");
$type_b->execute(array($tbl_boutiques['type_boutique']));
$type = $type_b->fetch();

 $cat_c = $pdo->prepare("SELECT * FROM type_boutique ");
 $cat_c->execute();
 $catc_p = $cat_c->fetch();


                 if ($type['type_boutique_nom'] == "Boutique d'habillement") {?>
                        <section id="services" class="section-bg">
  <div class=" wow bounceInUp" data-wow-duration="1.4s">
            <div class="box">
              <div class="icon" style="background: #3399ff;"><i class="flaticon-clothes" style="color: #fff;"></i></div>
       
            </div>
          </div>
      </section>
                   
                 <?php }elseif($type['type_boutique_nom'] == "Boutique de téléphone et Accessoires"){?>

                            <section id="services" class="section-bg">
  <div class=" wow bounceInUp" data-wow-duration="1.4s">
            <div class="box">
              <div class="icon" style="background: #3399ff;"><i class="ion-android-microphone-off" style="color: #fff;"></i></div>
       
            </div>
          </div>
      </section>

                <?php }elseif($type['type_boutique_nom'] == "Boutique quincaillerie"){?>

                             <section id="services" class="section-bg">
  <div class=" wow bounceInUp" data-wow-duration="1.4s">
            <div class="box">
              <div class="icon" style="background: #3399ff;"><i class="flaticon-clothes" style="color: #fff;"></i></div>
       
            </div>
          </div>
      </section>

               <?php  }elseif($type['type_boutique_nom'] == "Boutique des beautés et mèche"){?>

                             <section id="services" class="section-bg">
  <div class=" wow bounceInUp" data-wow-duration="1.4s">
            <div class="box">
              <div class="icon" style="background: #3399ff;"><i class="ion-coffee" style="color: #fff;"></i></div>
       
            </div>
          </div>
      </section>

                <?php }elseif($type['type_boutique_nom'] == "Boutique électronique"){?>

                             <section id="services" class="section-bg">
  <div class=" wow bounceInUp" data-wow-duration="1.4s">
            <div class="box">
              <div class="icon" style="background: #3399ff;"><i class="flaticon-clothes" style="color: #fff;"></i></div>
       
            </div>
          </div>
      </section>

               <?php  }elseif($type['type_boutique_nom'] == "Boutique électrique"){?>
         <section id="services" class="section-bg">
  <div class=" wow bounceInUp" data-wow-duration="1.4s">
            <div class="box">
              <div class="icon" style="background: #3399ff;"><i class="flaticon-clothes" style="color: #fff;"></i></div>
       
            </div>
          </div>
      </section>

             <?php    }elseif($type['type_boutique_nom'] == "Boutique informatique"){?>

                            <section id="services" class="section-bg">
  <div class=" wow bounceInUp" data-wow-duration="1.4s">
            <div class="box">
              <div class="icon" style="background: #3399ff;"><i class="ion-android-laptop" style="color: #fff;"></i></div>
       
            </div>
          </div>
      </section>

             <?php    }elseif($type['type_boutique_nom'] == "Boutique produits cosmetique"){?>

                            <section id="services" class="section-bg">
  <div class=" wow bounceInUp" data-wow-duration="1.4s">
            <div class="box">
              <div class="icon" style="background: #3399ff;"><i class="flaticon-clothes" style="color: #fff;"></i></div>
       
            </div>
          </div>
      </section>
             <?php    }elseif($type['type_boutique_nom'] == "Boutique mixte"){?>

                            <section id="services" class="section-bg">
  <div class=" wow bounceInUp" data-wow-duration="1.4s">
            <div class="box">
              <div class="icon" style="background: #3399ff;"><i class="ion-ios-shuffle" style="color: #fff;"></i></div>
       
            </div>
          </div>
      </section>

             <?php    }
//$nom = $row2['nom_boutique'];
 $bouti = $pdo->prepare("SELECT * FROM tbl_settings WHERE nom_boutique=?");
 $bouti->execute(array($tbl_boutiques['nom_boutique']));
 $bout = $bouti->fetch();

          ?>

            
                                     
                        <div class="product-image">
                              <img src="boutiques/shop/admin_fin/assets/uploads/logo/<?php echo $bout['nom_boutique'];?>/<?php echo $bout['logo']; ?>" class="img-fluid" alt="" style="width: 50px;height:50px; border-radius: 50%;margin-top: -35px;  margin-left: 10px; border: 2px solid #fff;">   

                 
                           <!-- <div class="button">
                                <a href="product-details.html" class="btn">Voir la boutique</a>
                            </div>-->

                        </div>
                 
                                                                  <?php

//$nom = $row2['nom_boutique'];

       $statement = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE id_proprietaire!=".$_SESSION['customer']['cust_id']."");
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


                       <div class="product-action">
                                            <a href="follow.php?followedid=<?php echo $tbl_boutiques['id'];?>" class="btn-product " title="S'abonner"><span>S'abonner</span></a>
                                        </div><!-- End .product-action -->
                        <?php }else{?>

                             <div class="product-action">
                                            <a href="follow.php?followedid=<?php echo $tbl_boutiques['id'];?>" class="btn-product " title="S'abonner"><span>S'abonner</span></a>
                                        </div><!-- End .product-action -->
                              <?php }?>

                                   
                                     <?php endif; ?> 
                                                                                         <?php
                          }
                          ?> 



                                    </figure><!-- End .product-media -->
                                      <div class="product-body">
                                        <div class="product-cat">
                                            <a href="sorte_boutique.php?id=<?php echo $catc_p['id']; ?>&&type=<?php echo $catc_p['type_boutique_nom']; ?>"><?php echo $type['type_boutique_nom']; ?></a>
                                        </div><!-- End .product-cat -->
                                        <h3 class="product-title"><a href="boutiques/shop/index.php?id=<?php echo $tbl_boutiques['id'];?>&boutique=<?php echo $tbl_boutiques['nom_boutique']; ?>"><?php echo $tbl_boutiques['nom_boutique']; ?></a></h3><!-- End .product-title -->
                                                                         
<?php 

$statements = $pdo->prepare('SELECT DISTINCT `id_follower`,`id_following`,`date_du_suiveur` FROM `follow` WHERE 
id_following="'.$row['id'].'"  ORDER BY `date_du_suiveur` DESC ');
$statements->execute();
$total_order_completeds = $statements->rowCount();



  //$statement = $pdo->prepare("SELECT DiSTINCT ecat_id FROM tbl_product WHERE nom_boutique='$get_boutique'");
     //   $statement->execute();
     //   $result = $statement->fetchAll(PDO::FETCH_ASSOC);     


//$sql1='SELECT DISTINCT `id_follower`,`id_following`,`date_du_suiveur` FROM `follow` WHERE 
//id_following="'.$_SESSION['customer']['cust_id'].'"  ORDER BY `date_du_suiveur` DESC '; 
//$result=mysqli_query($cont, $sql1);
//$abonner=mysqli_num_rows($result);
?>

<?php 
 if($total_order_completeds>0) 
    { ?>
<p class="card-text float-left text-dark  text"> 
<span class="badge badge-primary badge-pill" style="color: #fff; background:;">(<?php echo$total_order_completeds; ?>)</span> <a href="z"  style="color: #000;"> Abonner </a></p>
 <?php  }else{ ?>
<p class="card-text float-left text-dark  text"> 
<span class="badge badge-primary badge-pill" style="color: #fff; background:;">(0)</span> Abonner </p>
    <?php }
    ?>


                                    </div><!-- End .product-body -->
                                </div><!-- End .product -->
                

     

                                  <?php }?>
                              
                                
                           
                         
                    <?php }?>
                
















                            </div><!-- End .owl-carousel -->




 <div class="widget widget-deals mb-0 mt-2">
  <div class="section-nav ">
    <ul class="nav nav-tabs" id="myTab" role="tablist">
        <li class="nav-item " role="presentation">
           <button class="nav-link active text-white" id="home-tab" data-bs-toggle="tab" data-bs-target="#home-tab-pane" type="button" role="tab" aria-controls="home-tab-pane" aria-selected="true">Produits Populaires  </button>
        </li>
    </ul>
 </div>
  <aside class=" bg-light p-2">
                      <div class="sidebar ">
                     

                              <!-- <div class="widget widget-cats">
                                    <h3 class="widget-title">Categories</h3>

                                    <ul>
                                        <li><a href="#">Lifestyle<span>3</span></a></li>
                                        <li><a href="#">Shopping<span>3</span></a></li>
                                        <li><a href="#">Fashion<span>1</span></a></li>
                                        <li><a href="#">Travel<span>3</span></a></li>
                                        <li><a href="#">Hobbies<span>2</span></a></li>
                                    </ul>
                                </div>  End .widget -->

                                <div class="widget">
                                    <h3 class="widget-title"></h3><!-- End .widget-title -->

                                      <?php
                $i=0;
                $statement = $pdo->prepare("SELECT * FROM tbl_payment_boutique  order by rand() ");
                $statement->execute();
                $total = $statement->rowCount();
                $result = $statement->fetchAll(PDO::FETCH_ASSOC);   

                foreach ($result as $row) {
                    $i++;
                    ?>

                         <?php
                           $statement1 = $pdo->prepare("SELECT * FROM tbl_order WHERE payment_id=?");
                           $statement1->execute(array($row['payment_id']));
                           $result1 = $statement1->fetchAll(PDO::FETCH_ASSOC);
                           foreach ($result1 as $row1) {?>

                               <?php

                             
                           $statement1 = $pdo->prepare("SELECT * FROM tbl_product WHERE p_id=? AND actif='1'");
                           $statement1->execute(array($row1['product_id']));
                           $result1 = $statement1->fetchAll(PDO::FETCH_ASSOC);
                             $total = $statement1->rowCount();
       if ( $total >0) {
                             foreach ($result1 as $row2) {?>


                                    <ul class="posts-list">
                                        <li>
                                            <figure>
                                                <a href="#">
                                                    <img src="assets/images/blog/sidebar/post-1.jpg" alt="post">
                                                </a>
                                            </figure>

                                            <div>
                                                <span>Nov 22, 2018</span>
                                                <h4><a href="#">Aliquam tincidunt mauris eurisus.</a></h4>
                                            </div>
                                        </li>
                                    
                                    </ul><!-- End .posts-list -->


    <?php

         }
       }
     }
                        
                }     
                ?>
                                </div><!-- End .widget -->

                                <div class="widget widget-banner-sidebar">
                                    <div class="banner-sidebar-title">ad box 280 x 280</div><!-- End .ad-title -->
                                    
                                    <div class="banner-sidebar banner-overlay">
                                        <a href="#">
                                            <img src="assets/images/blog/sidebar/banner.jpg" alt="banner">
                                        </a>
                                    </div><!-- End .banner-ad -->
                                </div><!-- End .widget -->

                               
                      </div><!-- End .sidebar -->
                    </aside><!-- End .col-lg-3 -->
<!-- <div class="row">
<?php
$membre_reqs = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE id_proprietaire!=".$_SESSION['customer']['cust_id']." order by rand() LIMIT 2");
$membre_reqs->execute();
$membre_total = $membre_reqs->rowCount();

?>
  <?php 

  while ($result_membre=$membre_reqs->fetch()) 

   { ?>

 <?php
    $tbl_produit_ = $pdo->prepare("SELECT * FROM tbl_product WHERE nom_boutique = ?");
    $tbl_produit_->execute(array($result_membre['nom_boutique']));
    $type_ = $tbl_produit_->fetch();
    ?>   <?php echo $type_['p_name']; ?>
    <?php

       $prod = $pdo->prepare("SELECT * FROM tbl_product WHERE nom_boutique=?order by rand() LIMIT 2");
       $prod->execute(array($result_membre['nom_boutique']));
       $resultat = $prod->fetchAll(PDO::FETCH_ASSOC);  


     foreach ($resultat as $rowz) 

      { ?>

   <div class="col-sm-6 col-xl-6 col-6 mt-0">
     <?php echo $rowz['nom_boutique']; ?>
   </div>
  <?php  } }?>
 </div>  -->
</div>




















               <!--  <nav class="breadcrumb bg-light">
                   <a class="breadcrumb-item text-dark" href="Boutique.php">Abonnez vous </a>   
                  </nav>
                    <div class="abonner">
                     Et architecto provident deleniti facere repellat nobis iste.Et architecto provident deleniti facere repellat nobis iste.Et architecto provident deleniti facere repellat nobis iste.Et architecto provident deleniti facere repellat nobis iste.Et architecto provident deleniti facere repellat nobis iste.Et architecto provident deleniti facere repellat nobis iste.Et architecto provident deleniti facere repellat nobis iste.Et architecto provident deleniti facere repellat nobis iste.Et architecto provident deleniti facere repellat nobis iste.
                    </div>  

                          <div class="pub sticky-top">
                                <div class="mb-30 sticky-top" >
                   Et architecto provident deleniti facere repellat nobis iste.Et architecto provident deleniti facere repellat nobis iste.Et architecto provident deleniti facere repellat nobis iste.Et architecto provident deleniti facere repellat nobis iste.Et architecto provident deleniti facere repellat nobis iste.Et architecto provident deleniti facere repellat nobis iste.Et architecto provident deleniti facere repellat nobis iste.Et architecto provident deleniti facere repellat nobis iste.Et architecto provident deleniti facere repellat nobis iste.Et architecto provident deleniti facere repellat nobis iste.Et architecto provident deleniti facere repellat nobis iste.
                          </div>-->
                </div>
            </div>

             </div>
         </div>
     </div>






     <?php  require('partials/footer.php');?>