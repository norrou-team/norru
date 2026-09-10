<?php require_once('header.php'); ?>

<?php
if(isset($_POST['form1'])) {
	$valid = 1;

    if(empty($_POST['tcat_name'])) {
        $valid = 0;
        $error_message .= "Le nom de la catégorie supérieure ne peut pas être vide";
    } else {
    	// Duplicate Category checking
    	$statement = $pdo->prepare("SELECT * FROM tbl_top_category WHERE tcat_name=?");
    	$statement->execute(array($_POST['tcat_name']));
    	$total = $statement->rowCount();
    	if($total)
    	{
    		$valid = 0;
        	$error_message .= "Le nom de la catégorie supérieure existe déjà";
    	}
    }

    $path = $_FILES['photo']['name'];
    $path_tmp = $_FILES['photo']['tmp_name'];

    if($path!='') {
        $ext = pathinfo( $path, PATHINFO_EXTENSION );
        $file_name = basename( $path, '.' . $ext );
        if( $ext!='jpg' && $ext!='png' && $ext!='jpeg' && $ext!='gif' ) {
            $valid = 0;
            $error_message .= 'Vous devez télécharger un fichier jpg, jpeg, gif ou png';
        }
    } else {
    	$valid = 0;
        $error_message .= 'Vous devez obligatoirement sélectionner une photo';
    }




    if($valid == 1) {

    	$nom_categorie =$_POST['tcat_name'];

    	$dir="assets/uploads/$nom_categorie";


  if(!is_dir($dir)){
    mkdir("assets/uploads/".$nom_categorie);
  }
$ai_id = '';
		$final_name = 'slider-'.$ai_id.'.'.$ext;
        move_uploaded_file($path_tmp,"assets/uploads/$nom_categorie/".$final_name );




		// Saving data into the main table tbl_top_category
		$statement = $pdo->prepare("INSERT INTO tbl_top_category (image_categorie,tcat_name,show_on_menu) VALUES (?,?,?)");
		$statement->execute(array($final_name,$_POST['tcat_name'],$_POST['show_on_menu']));
	
    	$success_message = 'La catégorie supérieure a été ajoutée avec succès.';
    }
}
?>

<section class="content-header">
	<div class="content-header-left">
		<h1>Ajouter une catégorie de niveau supérieur</h1>
	</div>
	<div class="content-header-right">
		<a href="top-category.php?boutique=<?php echo htmlentities($get_boutique);?>" class="btn btn-primary btn-sm">Voir tout</a>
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


			<form class="form-horizontal" action="" method="post" enctype="multipart/form-data">

				<div class="box box-info">
					<div class="box-body">
						<div class="form-group">
							<label for="" class="col-sm-2 control-label">Nom de la categorie superieure <span>*</span></label>
							<div class="col-sm-4">
								<input type="text" class="form-control" name="tcat_name">
							</div>
						</div>
						<div class="form-group">
							<label for="" class="col-sm-2 control-label">Photo <span>*</span></label>
							<div class="col-sm-9" style="padding-top:5px">
								<input type="file" name="photo">(Only jpg, jpeg, gif and png are allowed)
							</div>
						</div>
						<div class="form-group">
							<label for="" class="col-sm-2 control-label">Afficher au Menu? <span>*</span></label>
							<div class="col-sm-4">
								<select name="show_on_menu" class="form-control" style="width:auto;">
									<option value="0">Non</option>
									<option value="1">Oui</option>
								</select>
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