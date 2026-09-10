<?php require_once('header.php'); ?>

<?php
if(isset($_POST['form1'])) {
	$valid = 1;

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

		// getting auto increment id
		$statement = $pdo->prepare("SHOW TABLE STATUS LIKE 'tbl_slider'");
		$statement->execute();
		$result = $statement->fetchAll();
		foreach($result as $row) {
			$ai_id=$row[10];
		}



  $dir="assets/uploads/Plateforme_tysmart/slider/";


  if(!is_dir($dir)){
    mkdir("assets/uploads/Plateforme_tysmart/slider/");
  }

		$final_name = 'slider-'.$ai_id.'.'.$ext;
        move_uploaded_file($path_tmp,"assets/uploads/Plateforme_tysmart/slider/".$final_name );

	     $get_boutique ='wenze';
	     
		$statement = $pdo->prepare("INSERT INTO tbl_slider (nom_boutique,photo,heading,content,button_text,button_url,position) VALUES (?,?,?,?,?,?,?)");
		$statement->execute(array($get_boutique,$final_name,$_POST['heading'],$_POST['content'],$_POST['button_text'],$_POST['button_url'],$_POST['position']));
			
		$success_message = 'Le curseur a été ajouté avec succès !';

		unset($_POST['heading']);
		unset($_POST['content']);
		unset($_POST['button_text']);
		unset($_POST['button_url']);
	}
}
?>

<section class="content-header">
	<div class="content-header-left">
		<h1>Ajouter une dioapositive</h1>
	</div>
	<div class="content-header-right">
		<a href="slider.php" class="btn btn-primary btn-sm">Voir tout</a>
	</div>
</section>


<section class="content">

	<div class="row">
		<div class="col-md-12">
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


			<form class="form-horizontal" action="" method="post" enctype="multipart/form-data">
				<div class="box box-info">
					<div class="box-body">
						<div class="form-group">
							<label for="" class="col-sm-2 control-label">Photo <span>*</span></label>
							<div class="col-sm-9" style="padding-top:5px">
								<input type="file" name="photo">(Only jpg, jpeg, gif and png are allowed)
							</div>
						</div>
						<div class="form-group">
							<label for="" class="col-sm-2 control-label">Titre </label>
							<div class="col-sm-6">
								<input type="text" autocomplete="off" class="form-control" name="heading" value="<?php if(isset($_POST['heading'])){echo $_POST['heading'];} ?>">
							</div>
						</div>
						<div class="form-group">
							<label for="" class="col-sm-2 control-label">Contenu </label>
							<div class="col-sm-6">
								<textarea class="form-control" name="content" style="height:140px;"><?php if(isset($_POST['content'])){echo $_POST['content'];} ?></textarea>
							</div>
						</div>
						<div class="form-group">
							<label for="" class="col-sm-2 control-label">Texte du bouton </label>
							<div class="col-sm-6">
								<input type="text" autocomplete="off" class="form-control" name="button_text" value="<?php if(isset($_POST['button_text'])){echo $_POST['button_text'];} ?>">
							</div>
						</div>
						<div class="form-group">
							<label for="" class="col-sm-2 control-label">URL du bouton </label>
							<div class="col-sm-6">
								<input type="text" autocomplete="off" class="form-control" name="button_url" value="<?php if(isset($_POST['button_url'])){echo $_POST['button_url'];} ?>">
							</div>
						</div>
						<div class="form-group">
							<label for="" class="col-sm-2 control-label">Position </label>
							<div class="col-sm-6">
								<select name="position" class="form-control">
									<option value="Gauche">Gauche</option>
									<option value="Centre">Centre</option>
									<option value="Droit">Droit</option>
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