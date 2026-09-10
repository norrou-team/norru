<?php require_once('header.php'); ?>

<section class="content-header">
	<div class="content-header-left">
		<h1>Afficher les curseurs</h1>
	</div>
	<div class="content-header-right">
		<a href="slider-add.php?id=<?= $_GET['id']?>&proprietaire=<?php echo $_GET['proprietaire'];?>&&boutique=<?php echo htmlentities($get_boutique);?>&&boutique=<?php echo htmlentities($get_boutique);?>" class="btn btn-primary btn-sm">Ajouter une dioapositive</a>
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
								<th>Photo</th>
								<th>Titre</th>
								<th>contenu</th>
								<th>Text du Button </th>
								<th>URL du Button </th>
								<th>Position</th>
								<th width="140">Action</th>
							</tr>
						</thead>
						<tbody>
							<?php
							$i=0;
							$statement = $pdo->prepare("SELECT
														
														id,
														photo,
														heading,
														content,
														button_text,
														button_url,
														position

							                           	FROM tbl_slider where nom_boutique='$get_boutique'
							                           	
							                           	");
							$statement->execute();
							$result = $statement->fetchAll(PDO::FETCH_ASSOC);							
							foreach ($result as $row) {
								$i++;
								?>
								<tr>
									<td><?php echo $i; ?></td>
									<td style="width:150px;"><img src="assets/uploads/<?php echo $get_boutique; ?>/<?php echo $row['photo']; ?>" alt="<?php echo $row['heading']; ?>" style="width:140px;"></td>
									<td><?php echo $row['heading']; ?></td>
									<td><?php echo $row['content']; ?></td>
									<td><?php echo $row['button_text']; ?></td>
									<td><?php echo $row['button_url']; ?></td>
									<td><?php echo $row['position']; ?></td>
									<td>										
										<a href="slider-edit.php?id=<?= $_GET['id']?>&proprietaire=<?php echo $_GET['proprietaire'];?>&&boutique=<?php echo htmlentities($get_boutique);?>&&boutique=<?php echo htmlentities($get_boutique);?>&id=<?php echo $row['id']; ?>" class="btn btn-primary btn-xs">Modifier</a>
										<a href="#" class="btn btn-danger btn-xs" data-href="slider-delete.php?boutique=<?php echo htmlentities($get_boutique);?>&id=<?php echo $row['id']; ?>" data-toggle="modal" data-target="#confirm-delete">Supprimer</a>  
									</td>
								</tr>
								<?php
							}
							?>							
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
</section>


<div class="modal fade" id="confirm-delete" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
   <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                <h4 class="modal-title" id="myModalLabel">Confirmation de suppression</h4>
            </div>
            <div class="modal-body">
                Etes-vous sûr de vouloir supprimer cet élément ?
            </div>
                        <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
                <a class="btn btn-danger btn-ok">Supprimer</a>
            </div>
        </div>
    </div>
</div>

<?php require_once('footer.php'); ?>
