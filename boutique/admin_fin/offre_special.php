<?php require_once('header_.php'); ?>

<?php
if(isset($_POST['form1'])) {
	$valid = 1;
	$error_message = '';

    if(empty($_POST['tcat_id'])) {
        $valid = 0;
        $error_message .= "Vous devez sélectionner une catégorie de niveau supérieur";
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
        $error_message .= "La quantité ne peut pas être vide";
    }

    $path = $_FILES['p_featured_photo']['name'];
    $path_tmp = $_FILES['p_featured_photo']['tmp_name'];

    if($path!='') {
        $ext = pathinfo($path, PATHINFO_EXTENSION);
        if( $ext!='jpg' && $ext!='png' && $ext!='jpeg' && $ext!='gif' ) {
            $valid = 0;
            $error_message .= 'Vous devez télécharger un fichier jpg, jpeg, gif ou png<br>';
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

        $statement = $pdo->prepare("INSERT INTO tbl_product (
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
			mcat_id,
			
			start_date,
			end_date,
			offre_speciale
		) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $statement->execute(array(
            $get_boutique,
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
            $_POST['mcat_id'],
            $_POST['start_date'],
            $_POST['end_date'],
            $_POST['special_offer']

        ));

        if(isset($_POST['size'])) {
            foreach($_POST['size'] as $value) {
                $statement = $pdo->prepare("INSERT INTO tbl_product_size (size_id, p_id) VALUES (?,?)");
                $statement->execute(array($value, $ai_id));
            }
        }

        if(isset($_POST['color'])) {
            foreach($_POST['color'] as $value) {
                $statement = $pdo->prepare("INSERT INTO tbl_product_color (color_id, p_id) VALUES (?,?)");
                $statement->execute(array($value, $ai_id));
            }
        }

        $success_message = 'Le produit a été ajouté avec succès.';
    }
}
?>
<style>
    /* VARIABLES DE COULEUR ET TYPOGRAPHIE */
    :root {
        --primary: #007bff; /* Bleu d'action */
        --primary-hover: #0056b3;
        --success: #28a745; /* Vert pour l'ajout */
        --danger: #dc3545;
        --border-color: #e9ecef;
        --card-bg: #ffffff;
        --shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        --font-color: #343a40;
    }

    /* EN-TÊTE DE PAGE */
    .content-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-bottom: 20px;
        margin-bottom: 30px;
        border-bottom: 1px solid var(--border-color);
    }
    .content-header h1 {
        font-size: 26px;
        font-weight: 600;
        color: var(--font-color);
        margin: 0;
    }

    /* CONTENEUR PRINCIPAL (CARDS) */
    .product-form-container {
        display: flex;
        flex-direction: column;
        gap: 25px;
    }
    .form-section-card {
        background: var(--card-bg);
        border-radius: 12px;
        box-shadow: var(--shadow);
        padding: 30px;
        border: 1px solid var(--border-color);
    }
    .form-section-card h3 {
        font-size: 18px;
        font-weight: 700;
        color: var(--primary);
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 1px solid var(--border-color);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    /* CHAMPS DE FORMULAIRE */
    .form-group-modern {
        margin-bottom: 20px;
    }

    .form-label-modern {
        font-size: 14px;
        font-weight: 600;
        color: var(--font-color);
        display: block;
        margin-bottom: 5px;
    }
    .form-label-modern span {
        color: var(--danger);
        margin-left: 2px;
    }
    .label-hint {
        font-size: 12px;
        font-weight: normal;
        color: #6c757d;
    }

    .form-control-modern, .form-control-select {
        width: 100%;
        padding: 10px 15px;
        border: 1px solid var(--border-color);
        border-radius: 6px;
        font-size: 15px;
        color: var(--font-color);
        background-color: #f8f9fa;
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    .form-control-modern:focus, .form-control-select:focus, textarea:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        outline: none;
        background-color: white;
    }
    
    /* VARIATIONS (Couleur/Taille) */
    .select2-container .select2-selection--multiple {
        border-color: var(--border-color) !important;
    }

    /* CHAMPS PHOTO ET AJOUT MULTIPLE */
    #ProductTable {
        width: 100%;
        margin-bottom: 15px;
    }
    #ProductTable .upload-btn input[type="file"] {
        padding: 5px;
        border: 1px dashed #ced4da;
        border-radius: 6px;
        width: 100%;
    }
    #btnAddNew {
        background: var(--primary);
        color: white;
        font-size: 14px;
        border-radius: 6px;
        padding: 8px 12px;
        border: none;
        transition: background 0.2s;
    }
    #btnAddNew:hover {
        background: var(--primary-hover);
    }
    .Delete {
        background: var(--danger);
        color: white;
        border-radius: 4px;
        padding: 4px 8px;
        text-decoration: none;
        display: inline-block;
    }

    /* BOUTON DE SOUMISSION */
    .btn-submit {
        background: var(--success);
        color: white;
        font-size: 16px;
        font-weight: 700;
        padding: 12px 30px;
        border-radius: 8px;
        border: none;
        cursor: pointer;
        transition: background 0.2s;
        box-shadow: 0 4px 8px rgba(40, 167, 69, 0.2);
    }
    .btn-submit:hover {
        background: #1e7e34;
    }
    
    /* CACHE LES CHAMPS D'OFFRE PAR DÉFAUT */
    .special-offer-fields {
        display: none; 
        padding-top: 15px;
        border-top: 1px dashed var(--border-color);
        margin-top: 20px;
    }
</style>

<script>
    // SCRIPT POUR AFFICHER/MASQUER LES CHAMPS D'OFFRE SPÉCIALE
    document.addEventListener('DOMContentLoaded', function() {
        const selectOffer = document.querySelector('select[name="special_offer"]');
        const offerFields = document.querySelector('.special-offer-fields');

        function toggleOfferFields() {
            if (selectOffer.value === '1') {
                offerFields.style.display = 'block';
                // Rendre les champs de date obligatoires seulement s'ils sont affichés
                document.getElementById('start_date').required = true;
                document.getElementById('end_date').required = true;
            } else {
                offerFields.style.display = 'none';
                document.getElementById('start_date').required = false;
                document.getElementById('end_date').required = false;
            }
        }

        // Écouter le changement et l'exécuter au chargement
        selectOffer.addEventListener('change', toggleOfferFields);
        toggleOfferFields(); 
    });
</script>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />


<section class="content-header">
    <div class="content-header-left">
        <h1>Ajouter un Produit</h1>
    </div>
    <div class="content-header-right">
        <a href="product.php?id=<?= $_GET['id']?>&proprietaire=<?php echo $_GET['proprietaire'];?>&boutique=<?php echo htmlentities($get_boutique);?>" class="btn btn-primary btn-sm">
            <i class="fas fa-eye"></i> Voir tous les produits
        </a>
    </div>
</section>

<section class="content">
    <div class="row">
        <div class="col-md-12">
            <?php require('gestion_erreur.php');?>

            <form class="form-horizontal" action="" method="post" enctype="multipart/form-data">
                
                <div class="product-form-container">

                    <div class="form-section-card">
                        <h3><i class="fas fa-list-alt"></i> Détails d'Identification et Catégories</h3>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group-modern">
                                    <label for="tcat_id" class="form-label-modern">Catégorie Supérieure<span>*</span></label>
                                    <select name="tcat_id" class="form-control-select select2 top-cat">
                                        <option value="">Sélectionner...</option>
                                        <?php
                                        // LOGIQUE PHP POUR TCAT_ID
                                        $statement = $pdo->prepare("SELECT * FROM tbl_top_category ORDER BY tcat_name ASC");
                                        $statement->execute();
                                        $result = $statement->fetchAll(PDO::FETCH_ASSOC);
                                        foreach ($result as $row) {
                                            echo '<option value="'.$row['tcat_id'].'">'.$row['tcat_name'].'</option>';
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group-modern">
                                    <label for="mcat_id" class="form-label-modern">Catégorie Intermédiaire<span>*</span></label>
                                    <select name="mcat_id" class="form-control-select select2 mid-cat">
                                        <option value="">Sélectionner...</option>
                                        </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group-modern">
                                    <label for="ecat_id" class="form-label-modern">Catégorie Finale<span>*</span></label>
                                    <select name="ecat_id" class="form-control-select select2 end-cat">
                                        <option value="">Sélectionner...</option>
                                        </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group-modern">
                                    <label for="sku" class="form-label-modern">SKU (Référence produit)<span>*</span></label>
                                    <input type="text" name="sku" class="form-control-modern" value="<?php echo 'MS'.rand(10000000,99999999); ?>" readonly>
                                    <span class="label-hint">Généré automatiquement.</span>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="form-group-modern">
                                    <label for="p_name" class="form-label-modern">Nom du Produit<span>*</span></label>
                                    <input type="text" name="p_name" class="form-control-modern">
                                </div>
                            </div>
                        </div>
                    </div>


                    <div class="form-section-card">
                        <h3><i class="fas fa-dollar-sign"></i> Tarification et Gestion du Stock</h3>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group-modern">
                                    <label for="p_current_price" class="form-label-modern">Prix Actuel<span>*</span></label>
                                    <input type="text" name="p_current_price" class="form-control-modern" placeholder="Ex: 49.99">
                                    <span class="label-hint">(En USD)</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group-modern">
                                    <label for="p_old_price" class="form-label-modern">Ancien Prix</label>
                                    <input type="text" name="p_old_price" class="form-control-modern" placeholder="Laissez vide si pas en promo">
                                    <span class="label-hint">(En USD) - Pour afficher une réduction.</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group-modern">
                                    <label for="p_qty" class="form-label-modern">Quantité en Stock<span>*</span></label>
                                    <input type="number" name="p_qty" class="form-control-modern" value="1" min="0">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-modern">
                                    <label for="size[]" class="form-label-modern">Sélectionnez la/les Taille(s)</label>
                                    <select name="size[]" class="form-control-select select2" multiple="multiple">
                                        <?php
                                        // LOGIQUE PHP POUR TAILLES
                                        $statement = $pdo->prepare("SELECT * FROM tbl_size ORDER BY size_id ASC");
                                        $statement->execute();
                                        $result = $statement->fetchAll(PDO::FETCH_ASSOC);
                                        foreach ($result as $row) {
                                            echo '<option value="'.$row['size_id'].'">'.$row['size_name'].'</option>';
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group-modern">
                                    <label for="color[]" class="form-label-modern">Sélectionnez la/les Couleur(s)</label>
                                    <select name="color[]" class="form-control-select select2" multiple="multiple">
                                        <?php
                                        // LOGIQUE PHP POUR COULEURS
                                        $statement = $pdo->prepare("SELECT * FROM tbl_color ORDER BY color_id ASC");
                                        $statement->execute();
                                        $result = $statement->fetchAll(PDO::FETCH_ASSOC);
                                        foreach ($result as $row) {
                                            echo '<option value="'.$row['color_id'].'">'.$row['color_name'].'</option>';
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>


                    <div class="form-section-card">
                        <h3><i class="fas fa-images"></i> Gestion des Photos</h3>

                        <div class="form-group-modern">
                            <label for="p_featured_photo" class="form-label-modern">Photo Principale (Vedette)<span>*</span></label>
                            <input type="file" name="p_featured_photo">
                            <span class="label-hint">Image principale du produit (format recommandé: JPG/PNG, ratio 1:1).</span>
                        </div>

                        <div class="form-group-modern">
                            <label for="" class="form-label-modern">Autres Photos de la Galerie</label>
                            <div class="row">
                                <div class="col-sm-8">
                                    <table id="ProductTable" style="width:100%;">
                                        <tbody>
                                            <tr>
                                                <td style="padding-right: 10px;">
                                                    <div class="upload-btn">
                                                        <input type="file" name="photo[]" style="margin-bottom:5px;">
                                                    </div>
                                                </td>
                                                <td style="width:40px;">
                                                    <a href="javascript:void(0)" class="Delete btn btn-danger btn-xs">X</a>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="col-sm-4">
                                    <input type="button" id="btnAddNew" value="+ Ajouter une photo" style="margin-top: 5px;" class="btn btn-warning btn-sm">
                                </div>
                            </div>
                        </div>
                    </div>


                    <div class="form-section-card">
                        <h3><i class="fas fa-file-alt"></i> Descriptions et Contenu Détaillé</h3>
                        
                        <div class="form-group-modern">
                            <label for="p_short_description" class="form-label-modern">Courte Description</label>
                            <textarea name="p_short_description" class="form-control-modern" cols="30" rows="5" id="editor2"></textarea>
                            <span class="label-hint">Aperçu rapide du produit (souvent utilisé sur les listes ou au-dessus du prix).</span>
                        </div>

                        <div class="form-group-modern">
                            <label for="p_description" class="form-label-modern">Description Complète du Produit</label>
                            <textarea name="p_description" class="form-control-modern" cols="30" rows="10" id="editor1"></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-modern">
                                    <label for="p_feature" class="form-label-modern">Fonctionnalités Clés</label>
                                    <textarea name="p_feature" class="form-control-modern" cols="30" rows="5" id="editor3"></textarea>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group-modern">
                                    <label for="p_condition" class="form-label-modern">Conditions d'Utilisation / Garantie</label>
                                    <textarea name="p_condition" class="form-control-modern" cols="30" rows="5" id="editor4"></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group-modern">
                            <label for="p_return_policy" class="form-label-modern">Politique de Retour</label>
                            <textarea name="p_return_policy" class="form-control-modern" cols="30" rows="5" id="editor5"></textarea>
                        </div>
                    </div>

                    <div class="form-section-card">
                        <h3><i class="fas fa-cogs"></i> Statut et Options d'Affichage</h3>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group-modern">
                                    <label for="p_is_featured" class="form-label-modern">Produit en vedette ?</label>
                                    <select name="p_is_featured" class="form-control-select" style="width:auto;">
                                        <option value="0">Non</option>
                                        <option value="1">Oui</option>
                                    </select>
                                    <span class="label-hint">Affiche le produit sur la page d'accueil.</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group-modern">
                                    <label for="p_is_active" class="form-label-modern">Statut de Publication<span>*</span></label>
                                    <select name="p_is_active" class="form-control-select" style="width:auto;">
                                        <option value="0">Inactif (Brouillon)</option>
                                        <option value="1">Actif (Publié)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group-modern">
                                    <label for="special_offer" class="form-label-modern">Faire une Offre Spéciale ?</label>
                                    <select name="special_offer" class="form-control-select" style="width:auto;">
                                        <option value="0">Non</option>
                                        <option value="1">Oui</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="special-offer-fields">
                            <h4><i class="fas fa-tag"></i> Détails de l'Offre</h4>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group-modern">
                                        <label for="start_date" class="form-label-modern">Date de Début de l'Offre</label>
                                        <input type="datetime-local" id="start_date" name="start_date" class="form-control-modern">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group-modern">
                                        <label for="end_date" class="form-label-modern">Date de Fin de l'Offre</label>
                                        <input type="datetime-local" id="end_date" name="end_date" class="form-control-modern">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>


                    <div class="form-group" style="margin-top: 15px;">
                        <button type="submit" class="btn-submit" name="form1">
                            <i class="fas fa-save"></i> Ajouter le Produit
                        </button>
                    </div>

                </div> </form>
        </div>
    </div>
</section>

<?php require_once('footer.php'); ?>
