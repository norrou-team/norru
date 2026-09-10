<?php require_once('header.php'); ?>

<section class="content-header">
	<div class="content-header-left">
		<h1>Tes Abonnés</h1>
	</div>
	<div class="content-header-right">
		<!--<a href="subscriber-remove.php" class="btn btn-primary btn-sm">Supprimer les abonnés</a>-->
		<a href="subscriber-csv.php" class="btn btn-primary btn-sm">Exporter en cv</a>
	</div>
</section>


<section class="content">
  <div class="row">
    <div class="col-md-12">
      <div class="box box-info">        
        <div class="box-body table-responsive">
          <table id="example1" class="table table-bordered table-hover table-striped">
			<thead>
			    <tr>
			        <th>#</th>
					<th>Profil</th>
					<th>Nom</th>
			        <th>E-mail de l'abonné</th>
			        <th>Action</th>
			    </tr>
			</thead>
            <tbody>
            	<?php
				    $get_boutique= $_GET['boutique'];			
					$i=0;
					$statements = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE nom_boutique='$get_boutique'");
				    $statements->execute();
                    $boutique = $statements->fetch();
					

					$statements = $pdo->prepare("SELECT * FROM follow WHERE id_following=?");
				    $statements->execute([$boutique['id']]);
                    $follow = $statements->fetchAll(PDO::FETCH_ASSOC);
				    foreach ($follow as $row) {

					$user = $pdo->prepare("SELECT * FROM tbl_customer WHERE cust_id =?");
                    $user->execute([$row['id_follower']]);
                    $user_ = $user->fetch();
					$i++;
            		?>
					<tr>
	                    <td><?php echo $i; ?></td>
						<td><a href="../../../assets/uploads/profil/<?php echo $user_['photo_profil']; ?>"><img style="width: 50px;" src="../../../assets/uploads/profil/<?php echo $user_['photo_profil']; ?>"></a></td>
	                    <td><?php echo $user_['cust_name']; ?></td>
						<td><?php echo $user_['cust_email']; ?></td>
	                    <td><a href="#" class="btn btn-danger btn-xs" data-href="follow.php?followedid=<?php echo $row['id_follower'] ?>" data-toggle="modal" data-target="#confirm-delete">Supprimer</a>
						<a href="#" class="btn btn-primary btn-xs" data-href="subscriber-delete.php?id=<?php echo $row['id_follower']; ?>" data-toggle="modal" data-target="#confirm-delete">Contacter</a>
					</td>
	                </tr>
            		<?php
            	}
			
            	?>
            </tbody>
          </table>
        </div>
      </div>
  

</section>


<div class="modal fade" id="confirm-delete" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                <h4 class="modal-title" id="myModalLabel"> Confirmation</h4>
            </div>
            <div class="modal-body">
                Voulez vraiment retirer cette abonné
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
                <a class="btn btn-danger btn-ok">Retirer</a>
            </div>
        </div>
    </div>
</div>


<?php require_once('footer.php'); ?>