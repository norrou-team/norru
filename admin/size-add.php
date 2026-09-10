<?php require_once('header.php'); ?>

<?php
if(isset($_POST['form1'])) {
	$valid = 1;

    if(empty($_POST['size_name'])) {
        $valid = 0;
        $error_message .= "Size Name can not be empty<br>";
    } else {
    	// Duplicate Category checking
    	$statement = $pdo->prepare("SELECT * FROM tbl_size WHERE size_name=?");
    	$statement->execute(array($_POST['size_name']));
    	$total = $statement->rowCount();
    	if($total)
    	{
    		$valid = 0;
        	$error_message .= "Size Name already exists<br>";
    	}
    }

    if($valid == 1) {

		// Saving data into the main table tbl_size
		$statement = $pdo->prepare("INSERT INTO tbl_size (size_name) VALUES (?)");
		$statement->execute(array($_POST['size_name']));
	
    	$success_message = 'Size is added successfully.';
    }
}
?>

<section class="content-header">
	<div class="content-header-left">
		<h1>Ajouter une taille</h1>
	</div>
	<div class="content-header-right">
		<a href="size.php" class="btn btn-primary btn-sm">Voir tout</a>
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
							<label for="" class="col-sm-2 control-label">Nom de la taille <span>*</span></label>
							<div class="col-sm-4">
								<input type="text" class="form-control" name="size_name">
							</div>
						</div>
						<div class="form-group">
							<label for="" class="col-sm-2 control-label"></label>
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