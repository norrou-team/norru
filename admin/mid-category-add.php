<?php require_once('header.php'); ?>

<?php
if(isset($_POST['form1'])) {
	$valid = 1;

    if(empty($_POST['tcat_id'])) {
        $valid = 0;
        $error_message .= "Vous devez sélectionner une catégorie de niveau supérieur";
    }

    if(empty($_POST['mcat_name'])) {
        $valid = 0;
        $error_message .= "Le nom de la catégorie de niveau intermédiaire ne peut pas être vide";
    }

    if($valid == 1) {

		// Saving data into the main table tbl_mid_category
		$statement = $pdo->prepare("INSERT INTO tbl_mid_category (mcat_name,tcat_id) VALUES (?,?)");
		$statement->execute(array($_POST['mcat_name'],$_POST['tcat_id']));
	
    	$success_message = 'La catégorie de niveau intermédiaire a été ajoutée avec succès.';
    }
}
?>

<section class="content-header">
	<div class="content-header-left">
		<h1>Ajouter une categorie de niveau intermédiaire</h1>
	</div>
	<div class="content-header-right">
		<a href="mid-category.php" class="btn btn-primary btn-sm">Voir tout</a>
	</div>
</section>
<link rel="stylesheet" href="tuto/sweet/sweetalert2.min.css">


     <script src="tuto/assets/js/jquery.min.js"></script>
         <script src="tuto/sweet/sweetalert2.min.js"></script>


<script src="app.js"></script>
<section class="content" style="min-height:auto;margin-bottom: -30px;">
    <div class="row">
        <div class="col-md-12">

             <?php
                                if($error_message != '') {
                                     echo "<script>
                                     Swal.fire({
  icon: 'error',
  title: 'Erreur',
  text: '".$error_message." ',

})</script>";
                                }
                                if($success_message != '') {

                                        echo "<script>
                                     Swal.fire({
  icon: 'success',
  title: 'success',
  text: ' ".$success_message."',

})</script>";




                                   
                                }
                                ?>

        </div>
    </div>
</section>


<section class="content">

	<div class="row">
		<div class="col-md-12">

	
			<form class="form-horizontal" action="" method="post">

				<div class="box box-info">
					<div class="box-body">
						<div class="form-group">
							<label for="" class="col-sm-3 control-label">Nom de la categorie de niveau supérieur <span>*</span></label>
							<div class="col-sm-4">
								<select name="tcat_id" class="form-control select2">
									<option value="">Sélectionner la catégorie de niveau supérieur</option>
									<?php
									$statement = $pdo->prepare("SELECT * FROM tbl_top_category ORDER BY tcat_name ASC");
									$statement->execute();
									$result = $statement->fetchAll(PDO::FETCH_ASSOC);	
									foreach ($result as $row) {
										?>
										<option value="<?php echo $row['tcat_id']; ?>"><?php echo $row['tcat_name']; ?></option>
										<?php
									}
									?>
								</select>
							</div>
						</div>
						<div class="form-group">
							<label for="" class="col-sm-3 control-label">Nom de la categorie de niveau intermédiaire <span>*</span></label>
							<div class="col-sm-4">
								<input type="text" class="form-control" name="mcat_name">
							</div>
						</div>
						
						<div class="form-group">
							<label for="" class="col-sm-3 control-label"></label>
							<div class="col-sm-6">
								<button type="submit" class="btn btn-success pull-left" name="form1">Submit</button>
							</div>
						</div>
					</div>
				</div>

			</form>


		</div>
	</div>

</section>

<?php require_once('footer.php'); ?>