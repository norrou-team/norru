<?php require_once('header.php'); ?>

<?php

 




if(isset($_POST['form1'])) {
	$valid = 1;

    if(empty($_POST['tcat_id'])) {
        $valid = 0;
        $error_message .= "Vous devez sélectionner une catégorie de niveau supérieur<br>";
    }

    if(empty($_POST['mcat_id'])) {
        $valid = 0;
        $error_message .= "Vous devez sélectionner une catégorie de niveau intermédiaire";
    }

    if(empty($_POST['ecat_id'])) {
        $valid = 0;
        $error_message .= "Vous devez sélectionner une catégorie de niveau final";
    }

    if(empty($_POST['p_name'])) {
        $valid = 0;
        $error_message .= "Le nom du produit ne peut pas être vide.";
    }

    if(empty($_POST['p_current_price'])) {
        $valid = 0;
        $error_message .= "Le prix actuel ne peut pas être vide.";
    }

    if(empty($_POST['p_qty'])) {
        $valid = 0;
        $error_message .= "Le champ Quantité ne peut pas être vide.";
    }

    $path = $_FILES['p_featured_photo']['name'];
    $path_tmp = $_FILES['p_featured_photo']['tmp_name'];

    if($path!='') {
        $ext = pathinfo( $path, PATHINFO_EXTENSION );
        $file_name = basename( $path, '.' . $ext );
        if( $ext!='jpg' && $ext!='png' && $ext!='jpeg' && $ext!='gif' ) {
            $valid = 0;
            $error_message .= 'Vous devez télécharger un fichier jpg, jpeg, gif ou png';
        }
    } else {
    	$valid = 0;
        $error_message .= 'Vous devez sélectionner une photo mise en avant';
    }
  
    if($valid == 1) {

    	$statement = $pdo->prepare("SHOW TABLE STATUS LIKE 'tbl_product'");
$statement->execute();
$row = $statement->fetch(PDO::FETCH_ASSOC);
$ai_id = $row['Auto_increment'] ?? null;


// Vérification des valeurs envoyées pour débogage

    	if( isset($_FILES['photo']["name"]) && isset($_FILES['photo']["tmp_name"]) )
        {
        	$photo = array();
            $photo = $_FILES['photo']["name"];
            $photo = array_values(array_filter($photo));

        	$photo_temp = array();
            $photo_temp = $_FILES['photo']["tmp_name"];
            $photo_temp = array_values(array_filter($photo_temp));

        	$statement = $pdo->prepare("SHOW TABLE STATUS LIKE 'tbl_product_photo'");
$statement->execute();
$row = $statement->fetch(PDO::FETCH_ASSOC);
$next_id1 = $row['Auto_increment'] ?? null;

			$z = $next_id1;

            $m=0;
            for($i=0;$i<count($photo);$i++)
            {
                $my_ext1 = pathinfo( $photo[$i], PATHINFO_EXTENSION );
		        if( $my_ext1=='jpg' || $my_ext1=='png' || $my_ext1=='jpeg' || $my_ext1=='gif' ) {
		            $final_name1[$m] = $z.'.'.$my_ext1;


  $dir="assets/uploads/product_photos/$get_boutique";


  if(!is_dir($dir)){
    mkdir("assets/uploads/product_photos/".$get_boutique);
  }

		

                    move_uploaded_file($photo_temp[$i],"assets/uploads/product_photos/$get_boutique/".$final_name1[$m]);
                    $m++;
                    $z++;
		        }
            }

            if(isset($final_name1)) {
            	for($i=0;$i<count($final_name1);$i++)
		        {
		        	$statement = $pdo->prepare("INSERT INTO tbl_product_photo (photo,p_id) VALUES (?,?)");
		        	$statement->execute(array($final_name1[$i],$ai_id));
		        }
            }            
        }

		$final_name = 'product-featured-'.$ai_id.'.'.$ext;
        move_uploaded_file( $path_tmp, 'assets/uploads/'.$final_name );

		//Saving data into the main table tbl_product
		$statement = $pdo->prepare("INSERT INTO tbl_product(
			                            nom_boutique,
										
										p_name,
										 sku,
										p_old_price,
										p_current_price,
										p_qty,
										p_featured_photo,
										
										p_description,
										p_short_description,
										p_feature,
										p_condition,
										p_return_policy,
										p_total_view,
										p_is_featured,
										p_is_active,
										ecat_id,
										tcat_id,
										mcat_id
										 
									) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
		$statement->execute(array(      $get_boutique,
		
										$_POST['p_name'],
										$_POST['sku'],
										$_POST['p_old_price'],
										$_POST['p_current_price'],
										$_POST['p_qty'],
										$final_name,
										
										$_POST['p_description'],
										$_POST['p_short_description'],
										$_POST['p_feature'],
										$_POST['p_condition'],
										$_POST['p_return_policy'],
										0,
										$_POST['p_is_featured'],
										$_POST['p_is_active'],
										$_POST['ecat_id'],
										$_POST['tcat_id'],
										$_POST['mcat_id']
									
										 
									));

		

        if(isset($_POST['size'])) {
			foreach($_POST['size'] as $value) {
				$statement = $pdo->prepare("INSERT INTO tbl_product_size (size_id,p_id) VALUES (?,?)");
				$statement->execute(array($value,$ai_id));
			}
		}

		if(isset($_POST['color'])) {
			foreach($_POST['color'] as $value) {
				$statement = $pdo->prepare("INSERT INTO tbl_product_color (color_id,p_id) VALUES (?,?)");
				$statement->execute(array($value,$ai_id));
			}
		}
	
    	$success_message = 'Le produit a été ajouté avec succès.';
    }
}
?>

<section class="content-header">
	<div class="content-header-left">
		<h1>Ajouter un produit</h1>
	</div>
	
	<div class="content-header-right">
		<a href="product.php?id=<?= $_GET['id']?>&proprietaire=<?php echo $_GET['proprietaire'];?>&boutique=<?php echo htmlentities($get_boutique);?>" class="btn btn-primary btn-sm">Voir tout</a>
	</div>
</section>


<section class="content">
<div class="content-header-right">
		<a href="offre_special.php?id=<?= $_GET['id']?>&proprietaire=<?php echo $_GET['proprietaire'];?>&boutique=<?php echo htmlentities($get_boutique);?>" class="btn btn-primary btn-sm">Ajouter un offre special</a>
	</div> <br>
	<div class="row">
		<div class="col-md-12">

			<?php  require('gestion_erreur.php');?>

			<form class="form-horizontal" action="" method="post" enctype="multipart/form-data">

				<div class="box box-info">
					<div class="box-body">
						<div class="form-group">
							<label for="" class="col-sm-3 control-label">Nom de categorie de niveau superieur<span>*</span></label>
							<div class="col-sm-4">
								<select name="tcat_id" class="form-control select2 top-cat">
									<option value="">Selectionner la Categorie de niveau superieur</option>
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
							<label for="" class="col-sm-3 control-label">Categorie intermediare <span>*</span></label>
							<div class="col-sm-4">
								<select name="mcat_id" class="form-control select2 mid-cat">
									<option value="">Selectionner la Categorie de niveau intermediaire</option>
								</select>
							</div>
						</div>
						<div class="form-group">
							<label for="" class="col-sm-3 control-label">Nom de categorie de niveau final <span>*</span></label>
							<div class="col-sm-4">
								<select name="ecat_id" class="form-control select2 end-cat">
									<option value="">Selectionner la Categorie de niveau final</option>
								</select>
							</div>
						</div>




						<div class="form-group">
    <label for="" class="col-sm-3 control-label">SKU (Référence produit)<span>*</span></label>
    <div class="col-sm-4">
        <input type="text" name="sku" class="form-control" value="<?php echo 'MS'.rand(10000000,99999999); ?>" readonly>
    </div>
</div>




						<div class="form-group">
							<label for="" class="col-sm-3 control-label">Nom produit<span>*</span></label>
							<div class="col-sm-4">
								<input type="text" name="p_name" class="form-control">
							</div>
						</div>	
						<div class="form-group">
							<label for="" class="col-sm-3 control-label">Ancien prix <br><span style="font-size:10px;font-weight:normal;">(En USD)</span></label>
							<div class="col-sm-4">
								<input type="text" name="p_old_price" class="form-control">
							</div>
						</div>
						<div class="form-group">
							<label for="" class="col-sm-3 control-label">Prix actuel<span>*</span><br><span style="font-size:10px;font-weight:normal;">(En USD)</span></label>
							<div class="col-sm-4">
								<input type="text" name="p_current_price" class="form-control">
							</div>
						</div>	
						<div class="form-group">
							<label for="" class="col-sm-3 control-label">Quantite <span>*</span></label>
							<div class="col-sm-4">
								<input type="text" name="p_qty" class="form-control">
							</div>
						</div>
						
						<div class="form-group">
							<label for="" class="col-sm-3 control-label">Selectionnez la taille</label>
							<div class="col-sm-4">
								<select name="size[]" class="form-control select2" multiple="multiple">
									<?php
									$statement = $pdo->prepare("SELECT * FROM tbl_size ORDER BY size_id ASC");
									$statement->execute();
									$result = $statement->fetchAll(PDO::FETCH_ASSOC);			
									foreach ($result as $row) {
										?>
										<option value="<?php echo $row['size_id']; ?>"><?php echo $row['size_name']; ?></option>
										<?php
									}
									?>
								</select>
							</div>
						</div>
						<div class="form-group">
							<label for="" class="col-sm-3 control-label">Selectionnez la couleur</label>
							<div class="col-sm-4">
								<select name="color[]" class="form-control select2" multiple="multiple">
									<?php
									$statement = $pdo->prepare("SELECT * FROM tbl_color ORDER BY color_id ASC");
									$statement->execute();
									$result = $statement->fetchAll(PDO::FETCH_ASSOC);			
									foreach ($result as $row) {
										?>
										<option value="<?php echo $row['color_id']; ?>"><?php echo $row['color_name']; ?></option>
										<?php
									}
									?>
								</select>
							</div>
						</div>
						<div class="form-group">
							<label for="" class="col-sm-3 control-label">Photo en vedette<span>*</span></label>
							<div class="col-sm-4" style="padding-top:4px;">
								<input type="file" name="p_featured_photo">
							</div>
						</div>
						<div class="form-group">
							<label for="" class="col-sm-3 control-label">Autre Photos</label>
							<div class="col-sm-4" style="padding-top:4px;">
								<table id="ProductTable" style="width:100%;">
			                        <tbody>
			                            <tr>
			                                <td>
			                                    <div class="upload-btn">
			                                        <input type="file" name="photo[]" style="margin-bottom:5px;">
			                                    </div>
			                                </td>
			                                <td style="width:28px;"><a href="javascript:void()" class="Delete btn btn-danger btn-xs">X</a></td>
			                            </tr>
			                        </tbody>
			                    </table>
							</div>
							<div class="col-sm-2">
			                    <input type="button" id="btnAddNew" value="Ajouter une zone" style="margin-top: 5px;margin-bottom:10px;border:0;color: #fff;font-size: 14px;border-radius:3px;" class="btn btn-warning btn-xs">
			                </div>
						</div>
						<div class="form-group">
							<label for="" class="col-sm-3 control-label">Description</label>
							<div class="col-sm-8">
								<textarea name="p_description" class="form-control" cols="30" rows="10" id="editor1"></textarea>
							</div>
						</div>
						<div class="form-group">
							<label for="" class="col-sm-3 control-label">Breve Description</label>
							<div class="col-sm-8">
								<textarea name="p_short_description" class="form-control" cols="30" rows="10" id="editor2"></textarea>
							</div>
						</div>
						<div class="form-group">
							<label for="" class="col-sm-3 control-label">Caracteristique</label>
							<div class="col-sm-8">
								<textarea name="p_feature" class="form-control" cols="30" rows="10" id="editor3"></textarea>
							</div>
						</div>
						<div class="form-group">
							<label for="" class="col-sm-3 control-label">Conditions</label>
							<div class="col-sm-8">
								<textarea name="p_condition" class="form-control" cols="30" rows="10" id="editor4"></textarea>
							</div>
						</div>
						<div class="form-group">
							<label for="" class="col-sm-3 control-label">Politique de retour</label>
							<div class="col-sm-8">
								<textarea name="p_return_policy" class="form-control" cols="30" rows="10" id="editor5"></textarea>
							</div>
						</div>
						<div class="form-group">
							<label for="" class="col-sm-3 control-label">est en vedette?</label>
							<div class="col-sm-8">
								<select name="p_is_featured" class="form-control" style="width:auto;">
									<option value="0">Non</option>
									<option value="1">oui</option>
								</select> 
							</div>
						</div>
						<div class="form-group">
							<label for="" class="col-sm-3 control-label">c'est actif?</label>
							<div class="col-sm-8">
								<select name="p_is_active" class="form-control" style="width:auto;">
									<option value="0">Non</option>
									<option value="1">oui</option>
								</select> 
							</div>
						</div>
						<div class="form-group">
							<label for="" class="col-sm-3 control-label"></label>
							<div class="col-sm-6">
								<button type="submit" class="btn btn-success pull-left" name="form1">Ajouter un Produit</button>
							</div>
						</div>
					</div>
				</div>

			</form>


		</div>
	</div>

</section>
<script>
document.addEventListener("DOMContentLoaded", function() {
    const checkboxes = document.querySelectorAll('input[name="p_is_new"], input[name="aucun_badge"]');
    const pourcentagePromo = document.querySelector('input[name="pourcentage_promo"]');

    function disableOthers() {
        if (this.checked) {
            checkboxes.forEach(cb => { if (cb !== this) cb.checked = false; });
            if (this.name === "aucun_badge") {
                pourcentagePromo.value = "";
                pourcentagePromo.disabled = true;
            } else {
                pourcentagePromo.disabled = this.name === "p_is_new";
            }
        } else {
            const isChecked = [...checkboxes].some(cb => cb.checked);
            if (!isChecked) {
                pourcentagePromo.disabled = false;
            }
        }
    }

    checkboxes.forEach(cb => cb.addEventListener("change", disableOthers));
    pourcentagePromo.addEventListener("input", function() {
        if (this.value > 0) {
            checkboxes.forEach(cb => cb.checked = false);
            document.getElementById("aucun_badge").checked = false;
        }
    });
});
</script>

<?php require_once('footer.php'); ?>