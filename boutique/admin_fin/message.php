<?php require_once('header.php'); ?>

<section class="content-header">
	<div class="content-header-left">
		<h1>Vos message </h1>
	</div>

</section>



<?php
$_GET['message_exp'] ='';
  $boutique_id = $_SESSION['boutique_id'] = $_GET['message_exp'];
  $cust_id= $_SESSION['cust_id'] = $_GET['id'];
            ?>












              <!--  <?php

    $message = $pdo->prepare("SELECT DISTINCT `cust_id`,`boutique_id` 
    FROM `tbl_customer_message_privee` WHERE  boutique_id=? OR cust_id=? ");
    $message->execute(array($_GET['id'],$_GET['id']));
    $total = $message->rowCount();
    if ($total==0) {
    echo "pas des message_privee";
    }else{
        echo "vous qvew des ;essqge";
    }?>-->
<section class="content">
	<div class="row">
		<div class="col-md-12">
			<div class="box box-info">
				<div class="box-body table-responsive">
					<table id="example1" class="table table-bordered table-hover table-striped">
					<thead class="thead-dark">
							<tr>
								
								<th>Profil</th>
								<th width="160">Nom compet</th>
								<th width="60">Message</th>
								<th width="60">Heure</th>
								<th width="80">Action</th>
							</tr>
						</thead>
						<tbody>






<?php
  $msg = $pdo->prepare('SELECT DISTINCT `boutique_id`,`cust_id` FROM `tbl_customer_message_privee` WHERE cust_id="'.$_GET['id'].'" OR boutique_id="'.$_GET['id'].'" ORDER BY `date` DESC ');
   $msg->execute();
   $msg_nbr= $msg->rowCount();
   if ( $msg_nbr > 0) {
        $counter = 0;
        $ajouter_membre = array();
        while ( $m = $msg->fetch()) {
             $cust_id = $m['cust_id'];
             $boutique_id = $m['boutique_id'];
             
        
             if ($_GET['id'] == $cust_id) {  
                if (in_array($boutique_id, $ajouter_membre)) {      
                }else{
                    ?>
                   <!-- <div class="shadow-none bg-light rounded mt-1 mr-1 p-2 ">
                     <div class="grey-message">
                       <div class="chip">
  <a href="message.pv.php?envoie=<?php echo $boutique_id ?>"><img src="membres/Avatar/<?php echo $vid['avatar']; ?>" alt="Person" width="96" height="96">
   <small style="color: #898989;"><?php  echo $boutique_id; ?></small></a>
  
 </a>
</div >
                      <p></p>
                     </div> 
                   </div>-->

<?php


             $boutique_ = $pdo->prepare('SELECT * FROM tbl_boutiques WHERE id ="'.$boutique_id.'"'); 
             $boutique_->execute(); 
             $boutique_ = $boutique_->fetch(); 
             $boutique_idt = $boutique_['nom_boutique'];


             $boutique_logo = $pdo->prepare('SELECT * FROM tbl_settings WHERE nom_boutique ="'.$boutique_idt.'"'); 
             $boutique_logo->execute(); 
             $boutique_logo = $boutique_logo->fetch(); 
             $boutique_lg = $boutique_logo['logo'];


             $message_b = $pdo->prepare('SELECT * FROM tbl_customer_message_privee WHERE boutique_id = "'.$boutique_id.'" ORDER BY `date` DESC'); 
             $message_b->execute(); 
             $message_b = $message_b->fetch();
             $message_bs = $message_b['message_privee'];
             $message_bts = $message_b['date'];
             $message_bt = $message_b['cust_id'];

    $user_identif = $pdo->prepare('SELECT * FROM tbl_customer WHERE cust_id =? ');
$user_identif->execute(array($message_b['boutique_id']));
$user_s = $user_identif->fetch();


$nom_expt = $user_s['cust_name'];
$id_expt = $user_s['cust_id'];
$profil_photot = $user_s['photo_profil'];
$avatar_expt = $user_s['cust_address'];


             ?>


          
 <tr>
                                 
                    <td>                                                           <?php
  if(isset( $profil_photot) AND !empty( $profil_photot))
        {
         ?>
   
    <div class="pro">
    <a href="../../../assets/uploads/profil/<?php echo $profil_photot; ?>" target="download" style="widths:35px;">
    <img src="../../../assets/uploads/profil/<?php echo $profil_photot; ?>"  class="card-img-top pro" alt="profil" style="width:35px;">
    </a>
  </div>
    
 <?php 
        }
    else
    {
        ?> 
                        
      <div class="pro">
    <a href="../../../membres/Avatar/default/link-default.jpg" target="download" style="width:30px;">
    <img src="../../../membres/Avatar/default/link-default.jpg"  class="card-img-top pro" alt="profil" style="width:30px;">
    </a>
  </div>
        
                            
   
  <?php
    }
    ?>
</td>
                                    
                                    <td><?php echo  $nom_expt;?></td>
                                    <td><?php echo  $message_bs;?></td>
                                    <td><?php echo $message_bts;?></td>
                                    
                                    <td>                                        
                                        <a href="message_privee.php?id=<?= $_GET['id']?>&&message_exp=<?php echo htmlentities($id_expt);?>&&boutique=<?php echo htmlentities($get_boutique);?>" class="btn btn-primary btn-xs">Repondre</a>
                                        <a href="#" class="btn btn-danger btn-xs" data-href="product-delete.php?id=" data-toggle="modal" data-target="#confirm-delete">Supprimer</a>  
                                    </td>
                                </tr>


<?php
$_GET['message_exp'] ='';
 $boutique_idss = $_SESSION['boutique_id'] = $id_expt;
 $cust_idsss= $_SESSION['cust_id'] = $_GET['id'];
            ?>



                    <!-- <div class="comment entry-author-details mt-2 mb-2">
                  <figure class="comment-media">
                      <a href="#">
                        <img src="boutiques/shop/admin_fin/assets/uploads/logo/<?php echo $boutique_idt;?>/<?php echo $boutique_lg; ?>" alt="User name">
                      </a>
                  </figure>

                <div class="comment-body ">
                    <a href="message.pv.php?id=<?php echo $boutique_id?>" class="comment-reply">Répondre</a>
                    <div class="comment-user">
                        <h4><a href="#"><?php  echo $boutique_idt; ?></a></h4>
                        <span class="comment-date"><?php echo $message_bt;?></span>
                    </div>

                    <div class="comment-content">
                        <p><?php echo  $message_bs;?> </p>
                    </div>
                </div>
            </div>-->










             <?php  
               $ajouter_membre = array($counter =>$boutique_id );
               $counter++;
              }
             }elseif ($_GET['id'] ==  $boutique_id) {

                if (in_array($cust_id, $ajouter_membre)) {
                }else{
                    ?>
                  <!--  <div class="shadow-none bg-light rounded mt-1 mr-1 p-2 ">
                     <div class="grey-message">
                       <div class="chip">
  <a href="message.pv.php?envoie=<?php echo $cust_id ?>"><img src="membres/Avatar/<?php echo $vid['avatar']; ?>" alt="Person" width="96" height="96">
  <small style="color: #898989;"><?php  echo $cust_id; ?></small></a>
 
  
</div >
                      
                     </div>
                   </div>-->


<?php
             $boutique_id = $pdo->prepare('SELECT * FROM tbl_boutiques WHERE id ="'.$cust_id.'"'); 
             $boutique_id->execute(); 
             $boutique_id = $boutique_id->fetch(); 
             $boutique_ids = $boutique_id['nom_boutique'];


             $boutique_logos = $pdo->prepare('SELECT * FROM tbl_settings WHERE nom_boutique ="'.$boutique_ids.'"'); 
             $boutique_logos->execute(); 
             $boutique_logos = $boutique_logos->fetch(); 
             $boutique_lgs = $boutique_logos['logo'];





             $message_user = $pdo->prepare('SELECT * FROM tbl_customer_message_privee WHERE cust_id = "'.$cust_id.'" ORDER BY `date` DESC'); 
             $message_user->execute(); 
             $message_user = $message_user->fetch();
             $message_u = $message_user['message_privee'];
             $message_date_u = $message_user['date'];


               $user_identif = $pdo->prepare('SELECT * FROM tbl_customer WHERE cust_id =? ');
$user_identif->execute(array($message_user['cust_id']));
$users = $user_identif->fetch();


$nom_exp = $users['cust_name'];
$id_exp = $users['cust_id'];
$profil_photo = $users['photo_profil'];
$avatar_exp = $users['cust_address'];


             ?>



                <tr>
                                 
                                    <td style="width:82px;">
                                                 <?php
  if(isset( $profil_photo) AND !empty( $profil_photo))
        {
         ?>
   
    <div class="pro">
    <a href="../../../assets/uploads/profil/<?php echo $profil_photo; ?>" target="download" style="widths:35px;">
    <img src="../../../assets/uploads/profil/<?php echo $profil_photo; ?>"  class="card-img-top pro" alt="profil" style="width:35px;">
    </a>
  </div>
    
 <?php 
        }
    else
    {
        ?> 
                        
      <div class="pro">
    <a href="../../../membres/Avatar/default/link-default.jpg" target="download" style="width:30px;">
    <img src="../../../membres/Avatar/default/link-default.jpg"  class="card-img-top pro" alt="profil" style="width:30px;">
    </a>
  </div>
        
                            
   
  <?php
    }
    ?>





















                                  </td>
                                    <td><?php echo $nom_exp?></td>
                                    <td><?php echo $message_u ?></td>
                                    <td><?php echo $message_date_u ?></td>
                                    
                                    <td>                                        
                                        <a href="message_privee.php?id=<?= $_GET['id']?>&&message_exp=<?php echo htmlentities($id_exp);?>&&boutique=<?php echo htmlentities($get_boutique);?>" class="btn btn-primary btn-xs">Repondre</a>
                                        <a href="#" class="btn btn-danger btn-xs" data-href="product-delete.php?id=" data-toggle="modal" data-target="#confirm-delete">Supprimer</a>  
                                    </td>
                                </tr>

   <!--<tr>
                                 
                                    <td style="width:82px;">  <img src="boutiques/shop/admin_fin/assets/uploads/logo/<?php echo $boutique_ids;?>/<?php echo $boutique_lgs; ?>" alt="User name"></td>
                                    <td><?php echo $boutique_ids?><td>
                                    <td><?php echo $message_u ?></td>
                                    <td><?php echo $message_date_u ?></td>
                                    
                                    <td>                                        
                                        <a href="message_privee.php?id=<?= $_GET['id']?>&&message_exp=<?php echo htmlentities($id_exp);?>&&boutique=<?php echo htmlentities($get_boutique);?>" class="btn btn-primary btn-xs">Repondre</a>
                                        <a href="#" class="btn btn-danger btn-xs" data-href="product-delete.php?id=" data-toggle="modal" data-target="#confirm-delete">Supprimer</a>  
                                    </td>
                                </tr>



<div class="comment entry-author-details mt-2 mb-2">
                  <figure class="comment-media">
                      <a href="#">
                       
                      </a>
                  </figure>

                <div class="comment-body ">
                    <a href="message.pv.php?id=<?php echo $cust_id ?>" class="comment-reply">Répondre</a>
                    <div class="comment-user">
                        <h4><a href="#"><?php echo $boutique_ids?></a></h4>
                        <span class="comment-date"><?php echo $message_date_u ?></span>
                    </div>

                    <div class="comment-content">
                        <p><?php echo $message_u ?></p>
                    </div>
                </div>
            </div>-->











             <?php  
               $ajouter_membre = array($counter =>$cust_id );
              $counter++;
              }
             }
        }
   }
   else{
        echo "Vous avez aucun message pour le moment ";
    }

?>















						<!--	<?php

    $message = $pdo->prepare("SELECT DISTINCT `cust_id`,`boutique_id` 
    FROM `tbl_customer_message_privee` WHERE  boutique_id=? OR cust_id=? ");
    $message->execute(array($_GET['id'],$_GET['id']));
    $total = $message->rowCount();
    $result = $message->fetchAll(PDO::FETCH_ASSOC);

    if ($total > 0) {
      $counter = 0;
      $ajouter_membre = array();
      foreach ($result as $row) {
          $boutique_id = $row['boutique_id'];
          $cust_id = $row['cust_id'];

          //echo  $cust_id ;


          if ($_GET['id'] == $boutique_id) {
             if (in_array($cust_id, $ajouter_membre)){

            }
            else{
              ?> 
            <?php
$requser = $pdo->prepare('SELECT * FROM tbl_customer WHERE cust_id =? ');
$requser->execute(array($_GET['id']));
$user = $requser->fetch();
$nom_exp = $user['cust_name'];
$avatar_exp = $user['cust_address'];

                    ?>

                    <?php
             $boutique_id = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE id = ?"); 
             $boutique_id->execute(array($row['boutique_id'])); 
             $boutique_id = $boutique_id->fetch(); 
             $boutique_id = $boutique_id['nom_boutique'];


             $cust_ids = $pdo->prepare("SELECT * FROM tbl_customer_message_privee WHERE cust_id = ? ORDER BY `date` DESC"); 
             $cust_ids->execute(array($cust_id)); 
             $cust_ids = $cust_ids->fetch(); 

             $user_identif = $pdo->prepare('SELECT * FROM tbl_customer WHERE cust_id =? ');
$user_identif->execute(array($cust_ids['cust_id']));
$users = $user_identif->fetch();
$nom_exp = $users['cust_name'];
$id_exp = $users['cust_id'];
$avatar_exp = $users['cust_address'];



             $logo_img = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE id = ?"); 
             $logo_img->execute(array($row['boutique_id'])); 
             $logo_img = $logo_img->fetch(); 
             $logo_img = $logo_img['nom_boutique'];



              $_SESSION['id_boutique']=$_GET['id'];
              $_SESSION['id']=$id_exp;
             ?>

                <tr>
                                 
                                    <td style="width:82px;"> <img src="assets/images/blog/comments/1.jpg" alt="User name" alt="profil" style="width:80px;"></td>
                                    <td><?php echo $nom_exp ?>////<? echo $id_exp;?></td>
                                    <td><?php echo $cust_ids['message_privee'];?></td>
                                    <td><?php echo $cust_ids['date'];?></td>
                                    
                                    <td>                                        
                                        <a href="message_privee.php?id=<?= $_GET['id']?>&&message_exp=<?php echo htmlentities($id_exp);?>&&boutique=<?php echo htmlentities($get_boutique);?>" class="btn btn-primary btn-xs">Repondre</a>
                                        <a href="#" class="btn btn-danger btn-xs" data-href="product-delete.php?id=" data-toggle="modal" data-target="#confirm-delete">Supprimer</a>  
                                    </td>
                                </tr>


               
              <?php
              $ajouter_membre = array($counter =>$cust_id );
              $counter++;
            }
          }elseif ($_GET['id'] == $cust_id) {
             if (in_array($boutique_id, $ajouter_membre)){

            }
            else{
              ?> 
              <?php
             $boutique_id = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE id = ?"); 
             $boutique_id->execute(array($row['boutique_id'])); 
             $boutique_id = $boutique_id->fetch(); 
             $boutique_id = $boutique_id['nom_boutique'];


             $boutique_ids = $pdo->prepare("SELECT * FROM tbl_customer_message_privee WHERE boutique_id = ?"); 
             $boutique_ids->execute(array($row['boutique_id'])); 
             $boutique_ids = $boutique_ids->fetch(); 
         $boutique_id_user = $boutique_ids['boutique_id'];

              $user_identif = $pdo->prepare('SELECT * FROM tbl_customer WHERE cust_id =? ');
$user_identif->execute(array($boutique_ids['boutique_id']));
$users = $user_identif->fetch();
$nom_exp = $users['cust_name'];
$id_exp = $users['cust_id'];
$avatar_exp = $users['cust_address'];


             $logo_img = $pdo->prepare("SELECT * FROM tbl_settings WHERE nom_boutique  = ?"); 
             $logo_img->execute(array($boutique_id)); 
             $logo_img = $logo_img->fetch(); 

             ?>

              <tr>



                                    
                                    <td style="width:82px;"> <img src="assets/images/blog/comments/1.jpg" alt="User name" alt="profil" style="width:80px;"></td>
                                    <td><?php echo $nom_exp ?>////<? echo $id_exp;?></td>
                                    <td><?php echo $boutique_ids['message_privee'];?> </td>
                                    <td><?php echo $boutique_ids['date'];?></td>
                                    
                                    <td>                                        
                                        <a href="message_privee.php?id=<?= $_GET['id']?>&&message_exp=<?php echo htmlentities($id_exp);?>&&boutique=<?php echo htmlentities($get_boutique);?>" class="btn btn-primary btn-xs">Repondre</a>
                                        <a href="#" class="btn btn-danger btn-xs" data-href="product-delete.php?id=" data-toggle="modal" data-target="#confirm-delete">Supprimer</a>  
                                    </td>
                                </tr>



            <div class="comment entry-author-details">
                  <figure class="comment-media">
                      <a href="#">
                        <img src="assets/images/blog/comments/1.jpg" alt="User name">
                      </a>
                  </figure>

                <div class="comment-body ">
                    <a href="message.pv.php?id=<?php echo $boutique_ids['boutique_id']?>" class="comment-reply">Répondre<?php echo $boutique_ids['boutique_id'];?></a>
                    <div class="comment-user">
                        <h4><a href="#"><?php  echo $boutique_id; ?></a></h4>
                        <span class="comment-date"><?php echo $boutique_ids['date'];?></span>
                    </div>

                    <div class="comment-content">
                        <p><?php echo $boutique_ids['message_privee'];?> </p>
                    </div>
                </div>
            </div>



               <br>
               
              <?php
              $ajouter_membre = array($counter =>$boutique_id );
              $counter++;
            }
          }
     
         }
    } else{
      echo "Vous avez aucun message pour le moment ";
     }
 




?>

</div></div></div></div>


-->
















						
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
</section>
<!--
<?php
  $msg = $pdo->prepare('SELECT DISTINCT `boutique_id`,`cust_id` FROM `tbl_customer_message_privee` WHERE cust_id="'.$_SESSION['customer']['cust_id'].'" OR boutique_id="'.$_SESSION['customer']['cust_id'].'" ORDER BY `date` DESC ');
   $msg->execute();
   $msg_nbr= $msg->rowCount();
   if ( $msg_nbr > 0) {
        $counter = 0;
        $ajouter_membre = array();
        while ( $m = $msg->fetch()) {
             $cust_id = $m['cust_id'];
             $boutique_id = $m['boutique_id'];
             
        
             if ($_SESSION['customer']['cust_id'] == $cust_id) {  
                if (in_array($boutique_id, $ajouter_membre)) {      
                }else{
                    ?>
           

<?php


             $boutique_ = $pdo->prepare('SELECT * FROM tbl_boutiques WHERE id ="'.$boutique_id.'"'); 
             $boutique_->execute(); 
             $boutique_ = $boutique_->fetch(); 
             $boutique_idt = $boutique_['nom_boutique'];


             $boutique_logo = $pdo->prepare('SELECT * FROM tbl_settings WHERE nom_boutique ="'.$boutique_idt.'"'); 
             $boutique_logo->execute(); 
             $boutique_logo = $boutique_logo->fetch(); 
             $boutique_lg = $boutique_logo['logo'];


             $message_b = $pdo->prepare('SELECT * FROM tbl_customer_message_privee WHERE boutique_id = "'.$boutique_id.'" ORDER BY `date` DESC'); 
             $message_b->execute(); 
             $message_b = $message_b->fetch();
             $message_bs = $message_b['message_privee'];
             $message_bt = $message_b['date'];

             ?>

                     <div class="comment entry-author-details mt-2 mb-2">
                  <figure class="comment-media">
                      <a href="#">
                        <img src="boutiques/shop/admin_fin/assets/uploads/logo/<?php echo $boutique_idt;?>/<?php echo $boutique_lg; ?>" alt="User name">
                      </a>
                  </figure>

                <div class="comment-body ">
                    <a href="message.pv.php?id=<?php echo $boutique_id?>" class="comment-reply">Répondre</a>
                    <div class="comment-user">
                        <h4><a href="#"><?php  echo $boutique_idt; ?></a></h4>
                        <span class="comment-date"><?php echo $message_bt;?></span>
                    </div>

                    <div class="comment-content">
                        <p><?php echo  $message_bs;?> </p>
                    </div>
                </div>
            </div>










             <?php  
               $ajouter_membre = array($counter =>$boutique_id );
               $counter++;
              }
             }elseif ($_SESSION['customer']['cust_id'] ==  $boutique_id) {

                if (in_array($cust_id, $ajouter_membre)) {
                }else{
                    ?>
         

<?php
             $boutique_id = $pdo->prepare('SELECT * FROM tbl_boutiques WHERE id ="'.$cust_id.'"'); 
             $boutique_id->execute(); 
             $boutique_id = $boutique_id->fetch(); 
             $boutique_ids = $boutique_id['nom_boutique'];


             $boutique_logos = $pdo->prepare('SELECT * FROM tbl_settings WHERE nom_boutique ="'.$boutique_ids.'"'); 
             $boutique_logos->execute(); 
             $boutique_logos = $boutique_logos->fetch(); 
             $boutique_lgs = $boutique_logos['logo'];





             $message_user = $pdo->prepare('SELECT * FROM tbl_customer_message_privee WHERE cust_id = "'.$cust_id.'" ORDER BY `date` DESC'); 
             $message_user->execute(); 
             $message_user = $message_user->fetch();
             $message_u = $message_user['message_privee'];
             $message_date_u = $message_user['date'];


             ?>

 <div class="comment entry-author-details mt-2 mb-2">
                  <figure class="comment-media">
                      <a href="#">
                        <img src="boutiques/shop/admin_fin/assets/uploads/logo/<?php echo $boutique_ids;?>/<?php echo $boutique_lgs; ?>" alt="User name">
                      </a>
                  </figure>

                <div class="comment-body ">
                    <a href="message.pv.php?id=<?php echo $cust_id ?>" class="comment-reply">Répondre</a>
                    <div class="comment-user">
                        <h4><a href="#"><?php echo $boutique_ids?></a></h4>
                        <span class="comment-date"><?php echo $message_date_u ?></span>
                    </div>

                    <div class="comment-content">
                        <p><?php echo $message_u ?></p>
                    </div>
                </div>
            </div>











             <?php  
               $ajouter_membre = array($counter =>$cust_id );
              $counter++;
              }
             }
        }
   }
   else{
        echo "Vous avez aucun message pour le moment ";
    }

?>
-->


<div class="modal fade" id="confirm-delete" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                <h4 class="modal-title" id="myModalLabel">Delete Confirmation</h4>
            </div>
            <div class="modal-body">
                <p>Are you sure want to delete this item?</p>
                <p style="color:red;">Be careful! This product will be deleted from the order table, payment table, size table, color table and rating table also.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <a class="btn btn-danger btn-ok">Delete</a>
            </div>
        </div>
    </div>
</div>

<!--<?php require_once('footer.php'); ?>-->