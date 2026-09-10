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
<style type="text/css">

   .heading-rights{
    ;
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
.profile-headers img{
  height: 120px;
  width: 120px;
  border-radius: 100%;
  border: solid 3px #0084ff;;
  margin-top: -135px;
}
.profile-header img{
  height: 70px;
  width: 70px;
  border-radius: 100%;
  border: solid 3px #0084ff;;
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

</style>
<style type="text/css">
 
#services .icon {
  margin: 0 auto 15px auto;
  padding-top: 12px;
  display: inline-block;
  text-align: center;
  border-radius: 50%;
  width: 60px;
  height: 60px;
}

#services .icon i {
  font-size: 36px;
  line-height: 1;
}

#services .title {
  font-weight: 700;
  margin-bottom: 15px;
  font-size: 18px;

}

#services .title a {
  color: #111;
}

#services .box:hover .title a {
  color: #0084ff;
  text-decoration: none;
}
#services .description {
  font-size: 14px;
  line-height: 28px;
  margin-bottom: 0;
  text-align: left;
}
.box p{
  color: #000;
}

         body{
    background: #E9E9E9;
  }
 #services .box {
  padding: 30px;
  position: relative;
  overflow: hidden;
  border-radius: 10px;
  margin: 0 0px 40px 0px;
  background: #fff;
  box-shadow: 0 10px 29px 0 rgba(68, 88, 144, 0.1);
  transition: all 0.3s ease-in-out;
  text-aligns: center;
}

</style>
     <div class="container mt-3">

        <div class="row">
            <div class="col-md-12 mb-3">
                  <?php include('views/nav.php'); ?>

            </div>
        </div>         
<?php

$sql0 = $pdo->prepare('SELECT * FROM `tbl_payment_boutique` WHERE vues =0 AND
  customer_id="'.$_SESSION['customer']['cust_id'].'" ORDER BY `date` DESC ');
$sql0->execute();
$tbl_payment_boutique = $sql0->rowCount();


$sql0 = $pdo->prepare('SELECT * FROM `tbl_customer_message_privee` WHERE vues =0 AND
  cust_id="'.$_SESSION['customer']['cust_id'].'" ORDER BY `date` DESC ');
$sql0->execute();
$tbl_customer_message = $sql0->rowCount();

 $final_totals = $tbl_payment_boutique+$tbl_customer_message;

 ?>

<?php


$sql1 = $pdo->prepare('SELECT * FROM `tbl_payment_boutique` WHERE vues =0 AND
  customer_id="'.$_SESSION['customer']['cust_id'].'" ORDER BY `date` DESC ');
$sql1->execute();
$follow = $sql1->rowCount();

?>
<section id="services" class="section-bg">
<div class="row">
     
  <div class="col-md-8 wow bounceInUp" data-wow-delay="0.1s" data-wow-duration="1.4s">
    <div class="row">
      <div class="col-md-12">
         <div class="comment entry-author-details ">
                  <figure class="comment-media">
                      <a href="boutiques/shop/admin_fin/assets/uploads/logo/<?php echo $boutique_idt;?>/<?php echo $boutique_lg; ?>" target>
                        <!--<div class="icon" style="background: #0082ff;"><i class="ion-android-notifications-none" style="color: #fff;"></i></div>-->
                        <div class="icon" style="background: #0082ff;"><i class="ion-ios-chatboxes-outline" style="color: #fff;"></i></div>
                      </a>
                  </figure>

                <div class="comment-body ">
                     <a href="Notification.php" class="comment-reply">
                                voir  

  <?php if ($totals>0) {
  # code...
  echo '<span class="wishlist-count" style="color:#fff;background-color:#3399ff; border-radius:50%;padding: 3px;
  font-weight:400;font-size:1rem;margin: 3px ;">'.$totals.'</span>' ;
} else {
  # code...
}?>

 </a>
                    <div class="comment-user">
                        <h4><a href="#" style="font-weight: 700;margin-bottom: 15px;font-size: 18px;">Notification</a></h4>
                       
                    </div>

                    <div class="comment-content">
                        <p> <?php if ($totals>1) {
  # code...
  echo 'Vous avez des notifications veiller consulter la liste pour plus de details' ;
}elseif ($totals==1) {
  echo 'Vous avez une notifications veiller consulter la liste pour plus de details' ;
} else {
  echo 'Aucune nouvelle notifications ' ;
}?> </p>
                      <!--  <i> <span class="comment-date">il y a deux minutes</span></i>-->
                    </div>
                </div>
            </div>  
 <?php
                    $statement = $pdo->prepare('SELECT * FROM `notification` WHERE id_follower="'.$_SESSION['customer']['cust_id'].'"  ORDER BY `date_du_suiveur` DESC ');
                    $statement->execute();
                    $total = $statement->rowCount();

                    //echo $total ;
                    $result = $statement->fetchAll(PDO::FETCH_ASSOC); 
                    if ($total > 0) {                        // code...
                                                                    
                    foreach ($result as $row) { 
                        ?>

        <div class="comment entry-author-details mt-1">
                  <figure class="comment-media">
                      <a href="boutiques/shop/admin_fin/assets/uploads/logo/<?php echo $boutique_idt;?>/<?php echo $boutique_lg; ?>" target>
                        <div class="icon" style="background: #0082ff;"><i class="ion-ios-bell-outline" style="color: #fff;"></i></div>
                        <!--<div class="icon" style="background: #0082ff;"><i class="ion-ios-chatboxes-outline" style="color: #fff;"></i></div>
                        <div class="icon" style="background: #0082ff;"><i class="ion-ios-photos" style="color: #fff;"></i></div>-->
                      </a>
                  </figure>

                <div class="comment-body ">
                     <a href="publication.php" class="comment-reply">
                   voir  

  <?php if ($totaln>0) {
  # code...
  echo '<span class="wishlist-count" style="color:#fff;background-color:#3399ff; border-radius:50%;padding: 3px;
  font-weight:400;font-size:1rem;margin: 3px ;">'.$totaln.'</span>' ;
} else {
 
}?>
                      </a>
                    <div class="comment-user">
                        <h4><a href="#" style="font-weight: 700;margin-bottom: 15px;font-size: 18px;">Nouvelle Publication</a></h4>
                       
                    </div>

                    <div class="comment-content">
                        <p> <?php echo $row['notification'];?> </p>
                         <div class="entry-content">
                 <a href="publication.php" class="read-more">Voir les notifications</a> 
                </div>
                       <i> <span class="comment-date timeago" title="<?php echo $row['date_du_suiveur']; ?>"><?php echo $row['date_du_suiveur'];?></span></i>
                    </div>
                </div>
            </div>
                  <?php   } }else{

                   // echo "pas dinfo";
                  }?>


 




        </div>
        <div class="col-md-12">
            <div class="tab-content tab-content-carousel">
                        <div class="tab-pane p-0 fade show active" id="hot-all-tab" role="tabpanel" aria-labelledby="hot-all-link">


<?php
  $msg = $pdo->prepare('SELECT DISTINCT `destinateur_get`,`expediteur_session` FROM `tbl_message_privee` WHERE expediteur_session="'.$_SESSION['customer']['cust_id'].'" OR destinateur_get="'.$_SESSION['customer']['cust_id'].'" ORDER BY `customer_message_privee_id` DESC ');
   $msg->execute();
   $msg_nbr= $msg->rowCount();
   if ( $msg_nbr > 0) {
        $counter = 0;
        $ajouter_membre = array();
        while ( $m = $msg->fetch()) {
              $expediteur_session = $m['expediteur_session'];
              $destinateur_get = $m['destinateur_get'];
             //echo($destinateur_get = $m['id_boutique']);
        
             if ($_SESSION['customer']['cust_id'] == $expediteur_session) {  
                if (in_array($destinateur_get, $ajouter_membre)) {      
                }else{
                    ?>

<?php


           $message_resultat = $pdo->prepare('SELECT DISTINCT `destinateur_get`,`expediteur_session`,`message_privee`,`date`  FROM `tbl_message_privee` WHERE expediteur_session="'.$destinateur_get.'" OR destinateur_get="'. $destinateur_get.'" ORDER BY `date` DESC ');
   $message_resultat->execute();
  $message_resultat = $message_resultat->fetch(); 

  $dernier_message_d= $message_resultat['message_privee'];
  $dernier_date_d= $message_resultat['date'];
//echo $destinateur_get;
//echo $expediteur_session;
//echo $_SESSION['customer']['cust_id'];


             $message_b = $pdo->prepare('SELECT * FROM tbl_message_privee WHERE destinateur_get = "'.$destinateur_get.'" ORDER BY `date` DESC'); 
             $message_b->execute(); 
             $message_b = $message_b->fetch();
             $message_bs = $message_b['message_privee'];
             $message_bt = $message_b['date'];
             $message_bid = $message_b['customer_message_privee_id'];
             $message_id_bout = $message_b['id_boutique'];
             $message_destinateur = $message_b['destinateur_get'];


             $tbl_customer = $pdo->prepare('SELECT * FROM tbl_customer WHERE cust_id = "'.$destinateur_get.'" ORDER BY `cust_datetime` DESC'); 
             $tbl_customer->execute(); 
             $tbl_customer = $tbl_customer->fetch();
             $tbl_customer_nom = $tbl_customer['cust_name'];
               $tbl_customer_nom_desti_photo = $tbl_customer['photo_profil'];
             /*$message_bt = $tbl_customer['date'];
             $message_bid = $tbl_customer['customer_message_privee_id'];
             $message_id_bout = $tbl_customer['id_boutique'];
             $message_destinateur = $tbl_customer['destinateur_get'];*/


            $boutique_ = $pdo->prepare('SELECT * FROM tbl_boutiques WHERE id ="'.$message_id_bout.'"'); 
             $boutique_->execute(); 
             $boutique_ = $boutique_->fetch(); 
             $boutique_idt = $boutique_['nom_boutique'];


             $boutique_logo = $pdo->prepare('SELECT * FROM tbl_settings WHERE nom_boutique ="'.$boutique_idt.'"'); 
             $boutique_logo->execute(); 
             $boutique_logo = $boutique_logo->fetch(); 
             $boutique_lg = $boutique_logo['logo'];






             $statements = $pdo->prepare('SELECT DISTINCT `cust_id`,`boutique_id` FROM `tbl_customer_message_privee` WHERE 
cust_id="'.$_SESSION['customer']['cust_id'].'"  AND vues="'.$vues.'" ORDER BY `date` DESC ');
$statements->execute();
$sommes_message = $statements->rowCount();











/*
     $message_user = $pdo->prepare('SELECT * FROM tbl_message_privee WHERE cust_id = "'.$_SESSION['customer']['cust_id'].'" ORDER BY `date` DESC'); 
             $message_user->execute(); 
             $message_user = $message_user->fetch();
             $message_u = $message_user['message_privee'];
             $message_date_u = $message_user['date'];
             $message_date_uid = $message_user['customer_message_privee_id'];
             $message_boutique_id = $message_user['cust_id'];
           $message_cust_id = $message_user['boutique_id'];
*/
//echo $boutique_id;
//SELECT *, COUNT(*) AS numrow FROM tbl_customer_message_privee WHERE cust_id=6 AND boutique_id=11 AND vues=0



$nombres_res = $pdo->prepare('SELECT *, COUNT(*) AS numrow FROM tbl_message_privee WHERE  destinateur_get="'.$_SESSION['customer']['cust_id'].'" AND expediteur_session="'.$message_destinateur.'" AND vues=0');
$nombres_res->execute();
$row_res = $nombres_res->fetch();
             ?>

                     <div class="comment entry-author-details mt-2 mb-2">

 <div class="profile-header">
             <?php
  if(isset( $tbl_customer_nom_desti_photo) AND !empty( $tbl_customer_nom_desti_photo))
        {
         ?>
   
    <div class="pro">
    <a href="assets/uploads/profil/<?php echo  $tbl_customer_nom_desti_photo; ?>" target="download">
    <img src="assets/uploads/profil/<?php echo  $tbl_customer_nom_desti_photo; ?>"  class="card-img-top pro" alt="profil">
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












                  <figure class="comment-media">
                      <a href="boutiques/shop/admin_fin/assets/uploads/logo/<?php echo $boutique_idt;?>/<?php echo $boutique_lg; ?>" target>
                        <img src="boutiques/shop/admin_fin/assets/uploads/logo/<?php echo $boutique_idt;?>/<?php echo $boutique_lg; ?>" alt="User name">
                      </a>
                  </figure>

                <div class="comment-body ">
                    <a href="message_privee.php?id=<?php echo $message_id_bout?>&proprietaire=<?php echo $message_destinateur?>&boutique=<?php  echo $boutique_idt; ?>" class="comment-reply">Répondre <?php if ($row_res['numrow']>0) {?>
                     <span class="wishlist-count" style="color:#fff;background-color:#3399ff; border-radius:50%;padding: 3px;
  font-weight:400;font-size:1rem;margin: 3px ;"> <?php echo $row_res['numrow']; ?></span>
                   <?php } else {
                      # code...
                    }?></a>
                 



                       <div class="comment-user">
            
                        <h4><a href="#"><?php  echo $boutique_idt; echo  $tbl_customer_nom;?></a></h4>
                       <!-- <span class="comment-date"><?php echo $message_date_u ?></span>-->
                    </div>

                    <div class="comment-content">
                        <p><?php echo(strlen($dernier_message_d)>20) ? $msg_b= substr($dernier_message_d, 0,100) . '...' : $msg_b=$dernier_message_d; ?></p>
                    </div>
                    <i> <span class="comment-date timeago" >Message provenant de Gutu kimbindu destiner pour votre boutique @Lk mode</span></i><br>
                    <i> <span class="comment-date timeago" title="<?php echo $dernier_date_d; ?>"><?php echo $dernier_date_d;?></span></i>
                </div>
            </div>

             <?php  
               $ajouter_membre = array($counter =>$destinateur_get );
               $counter++;
              }
             }elseif ($_SESSION['customer']['cust_id'] ==  $destinateur_get) {

                if (in_array($expediteur_session, $ajouter_membre)) {
                }else{
                    ?>

<?php
        $message_resultat = $pdo->prepare('SELECT DISTINCT `destinateur_get`,`expediteur_session`,`message_privee`,`date`  FROM `tbl_message_privee` WHERE destinateur_get ="'.$expediteur_session.'" OR expediteur_session="'. $expediteur_session.'" ORDER BY `date` DESC ');
   $message_resultat->execute();
  $message_resultat = $message_resultat->fetch(); 

  $dernier_message= $message_resultat['message_privee'];
  $dernier_date= $message_resultat['date'];
//echo $destinateur_get;
//echo $expediteur_session;


 $message_resultat = $pdo->prepare('SELECT DISTINCT `destinateur_get`,`expediteur_session`,`message_privee`,`date`  FROM `tbl_message_privee` WHERE expediteur_session="'.$destinateur_get.'" OR destinateur_get="'.$expediteur_session.'" ORDER BY `date` DESC ');
   $message_resultat->execute();
  $message_resultat = $message_resultat->fetch(); 

  // $dernier_message= $message_resultat['message_privee'];
  //$dernier_date= $message_resultat['date'];

     
//echo $destinateur_get;
//echo $expediteur_session;
//echo $_SESSION['customer']['cust_id'];


             $message_user = $pdo->prepare('SELECT * FROM tbl_message_privee WHERE expediteur_session = "'.$expediteur_session.'" ORDER BY `date` DESC'); 
             $message_user->execute(); 
             $message_user = $message_user->fetch();
             $message_u = $message_user['message_privee'];
             $message_date_u = $message_user['date'];
             $message_date_uid = $message_user['customer_message_privee_id'];
              $message_boutique_id = $message_user['expediteur_session'];
             $message_cust_id = $message_user['destinateur_get'];
             $message_id_boutique = $message_user['id_boutique'];


              $tbl_customer = $pdo->prepare('SELECT * FROM tbl_customer WHERE cust_id = "'.$expediteur_session.'" ORDER BY `cust_datetime` DESC'); 
             $tbl_customer->execute(); 
             $tbl_customer = $tbl_customer->fetch();
             $tbl_customer_nom_expedi = $tbl_customer['cust_name'];
              $tbl_customer_nom_expedi_photo = $tbl_customer['photo_profil'];


//SELECT *, COUNT(*) AS numrow FROM tbl_customer_message_privee WHERE cust_id=6 AND boutique_id=11 AND vues=0
  $boutique_id = $pdo->prepare('SELECT * FROM tbl_boutiques WHERE id ="'.$message_id_boutique.'"'); 
             $boutique_id->execute(); 
             $boutique_id = $boutique_id->fetch(); 
             $boutique_ids = $boutique_id['nom_boutique'];


             $boutique_logos = $pdo->prepare('SELECT * FROM tbl_settings WHERE nom_boutique ="'.$boutique_ids.'"'); 
             $boutique_logos->execute(); 
             $boutique_logos = $boutique_logos->fetch(); 
             $boutique_lgs = $boutique_logos['logo'];



$nombres_res = $pdo->prepare('SELECT *, COUNT(*) AS numrow FROM tbl_message_privee WHERE expediteur_session="'.$message_boutique_id.'" AND destinateur_get="'.$_SESSION['customer']['cust_id'].'" AND vues=0');
$nombres_res->execute();
$row_res = $nombres_res->fetch();
//echo $row_res['numrow'];
//echo $_SESSION['customer']['cust_id'];
//echo $message_cust_id;
//echo $message_boutique_id;
//echo $cust_id ;
//echo($_SESSION['customer']['cust_id']);
//echo($message_boutique_id);
             ?>

 <div class="comment entry-author-details mt-2 mb-2">



   <div class="profile-header">
             <?php
  if(isset( $tbl_customer_nom_expedi_photo) AND !empty( $tbl_customer_nom_expedi_photo))
        {
         ?>
   
    <div class="pro">
    <a href="assets/uploads/profil/<?php echo $tbl_customer_nom_expedi_photo; ?>" target="download">
    <img src="assets/uploads/profil/<?php echo $tbl_customer_nom_expedi_photo; ?>"  class="card-img-top pro" alt="profil">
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





















                  <figure class="comment-media">
                      <a href="boutiques/shop/admin_fin/assets/uploads/logo/<?php echo $boutique_ids;?>/<?php echo $boutique_lgs; ?>" target>
                        <img src="boutiques/shop/admin_fin/assets/uploads/logo/<?php echo $boutique_ids;?>/<?php echo $boutique_lgs; ?>" alt="User name">
                      </a>
                  </figure>

                <div class="comment-body ">
                    <a href="message_privee.php?id=<?php echo $message_id_boutique?>&proprietaire=<?php echo $message_boutique_id?>&boutique=<?php echo $boutique_ids?>" class="comment-reply">Répondre <?php if ($row_res['numrow']>0) {?>
                     <span class="wishlist-count" style="color:#fff;background-color:#3399ff; border-radius:50%;padding: 3px;
  font-weight:400;font-size:1rem;margin: 3px ;"> <?php echo $row_res['numrow']; //echo  $expediteur_session;?></span>
                   <?php } else {
                      # code...
                    }?>
                    <!-- <span class="wishlist-count" style="color:#fff;background-color:#3399ff; border-radius:50%;padding: 3px;
  font-weight:400;font-size:1rem;margin: 3px ;"> <?php echo $row_res['numrow']; ?></span>--></a>
                    <div class="comment-user">
                        <h4><a href="#"><?php echo $boutique_ids?> <?php echo $tbl_customer_nom_expedi?></a></h4>
                       <!-- <span class="comment-date"><?php echo $message_date_u ?></span>-->
                    </div>

                    <div class="comment-content">
                        <p><?php echo(strlen($dernier_message)>20) ? $msg_b= substr($dernier_message, 0,100) . '...' : $msg_b=$dernier_message; ?></p>
                    </div>
                     <i> <span class="comment-date timeago" >Message provenant de la boutique @Lk mode</span></i><br>
                    <i> <span class="comment-date timeago" title="<?php echo $dernier_date; ?>"><?php echo $dernier_date;?></span></i>
                </div>
            </div>

             <?php  
               $ajouter_membre = array($counter =>$expediteur_session );
              $counter++;
              }
             }
        }
   }
   else{
        echo "Vous avez aucun message pour le moment ";
    }

?>







</div></div></div></div>
        </div> 
       


  <div class="col-md-4">
    

 <div class="widget widget-deals mb-0 ">
  <div class="section-nav ">
    <ul class="nav nav-tabs" id="myTab" role="tablist">
        <li class="nav-item " role="presentation">
           <button class="nav-link active text-white" id="home-tab" data-bs-toggle="tab" data-bs-target="#home-tab-pane" type="button" role="tab" aria-controls="home-tab-pane" aria-selected="true">Vos offres d'actualités  </button>
        </li>
    </ul>
 </div>
  <aside class=" bg-light p-2">
                      <div class="sidebar ">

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

</div>


  </div>
</div>
</section>




























 <script type="text/javascript">
  $(document).ready(function(){


  group_chat_historyst();

  setInterval(function(){
    update_last_activity();
    fetch_user();
    update_chat_history_data();
    fetch_group_chat_history();
    group_chat_historyst();
  }, 5000);

  setInterval(function(){
    var id = $(this).attr('id');
    $.ajax({
      url:"chat.php",
      method:"POST",
      success:function(data){
        $('#group_chat_historys').html(data);
      }
    })
  }, 5000);
   setInterval(function(){
    $.ajax({
      url:"fuction.php",
      method:"POST",
      success:function(data){
        $('#group_chat_historys').html(data);
      }
    })
  }, 5000);

  
    function group_chat_historyst()
  {
    $.ajax({
      url:"chat.php",
      method:"POST",
      success:function(data){
        $('#group_chat_historys').html(data);
      }
    })
  }
  function update_chat_history_data()
  {
    $('.chat_history').each(function(){
      var boutique_id = $(this).data('touserid');
      fetch_user_chat_history(boutique_id);
    });
  }

  $('#send_group_chat').click(function(){
    var chat_message = $.trim($('#group_chat_message').html());
    var action = 'insert_data';
    if(chat_message != '')
    {
      $.ajax({
        url:"group_chats.php",
        method:"POST",
        data:{chat_message:chat_message, action:action},
        success:function(data){
          $('#group_chat_message').html('');
          $('#group_chat_historys').html(data);
        }
      })
    }
    else
    {
      alert('Type something');
    }
  });


  function fetch_group_chat_history()
  {
    var group_chat_dialog_active = $('#is_active_group_chat_window').val();
    var action = "fetch_data";
    if(group_chat_dialog_active == 'yes')
    {
      $.ajax({
        url:"group_chats.php",
        method:"POST",
        data:{action:action},
        success:function(data)
        {
          $('#group_chat_historys').html(data);
        }
      })
    }
  }

$('#uploadFile').on('change', function(){
    $('#uploadImage').ajaxSubmit({
      target: "#group_chat_message",
      resetForm: true
    });
  });
$(document).on('click', '.remove_chat', function(){
    var customer_message_privee_id = $(this).attr('id');
    if(confirm("Are you sure you want to remove this chat?"))
    {
      $.ajax({
        url:"remove_chats.php",
        method:"POST",
        data:{customer_message_privee_id:customer_message_privee_id},
        success:function(data)
        {
          update_chat_history_data();
        }
      })
    }
  });
  
  
});
</script>


</div>
<script type="text/javascript"></script>



 <?php  require('partials/footer.php');?>
                   
