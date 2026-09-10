<?php require_once('header_.php'); ?>

<?php

function analyzeProduct(int $product_id) {
    global $pdo;

    try {
        // 1️⃣ Récupérer les données COMPLÈTES du produit
        $stmt = $pdo->prepare("
            SELECT 
                p.p_id,
                p.p_name,
                p.p_description,
                p.p_feature,
                p.nom_boutique,
                tb.type_boutique,
                ec.ecat_name,
                mc.mcat_name,
                tc.tcat_name
            FROM tbl_product p
            LEFT JOIN tbl_boutiques b 
                ON b.nom_boutique = p.nom_boutique
            LEFT JOIN tbl_boutiques tb 
                ON tb.id = b.type_boutique
            LEFT JOIN tbl_end_category ec 
                ON ec.ecat_id = p.ecat_id
            LEFT JOIN tbl_mid_category mc 
                ON mc.mcat_id = p.mcat_id
            LEFT JOIN tbl_top_category tc
                ON tc.tcat_id = p.tcat_id
            WHERE p.p_id = ?
            LIMIT 1
        ");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            echo "❌ Produit ID $product_id introuvable dans la base de données\n";
            return false;
        }

        echo "📊 Données produit récupérées : " . json_encode($product, JSON_UNESCAPED_UNICODE) . "\n";

        // 2️⃣ Payload conforme à l'API FastAPI
        $payload = json_encode([
            'product_id'     => (int)$product['p_id'],
            'p_name'         => $product['p_name'] ?? '',
            'p_description'  => $product['p_description'] ?? '',
            'p_feature'      => $product['p_feature'] ?? '',
            'nom_boutique'   => $product['nom_boutique'] ?? '',
            'type_boutique'  => $product['type_boutique_nom'] ?? '',
            'ecat_name'      => $product['ecat_name'] ?? null,
            'mcat_name'      => $product['mcat_name'] ?? null
        ], JSON_UNESCAPED_UNICODE);
        
        echo "📤 Payload envoyé : " . $payload . "\n";

        // 3️⃣ Appel API FastAPI avec gestion d'erreurs améliorée
        $context = stream_context_create([
            'http' => [
                'method'  => 'POST',
                'header'  => "Content-Type: application/json\r\n",
                'content' => $payload,
                'timeout' => 30,
                'ignore_errors' => true
            ]
        ]);

        echo "🔄 Appel de l'API FastAPI...\n";
        $response = @file_get_contents("http://127.0.0.1:8000/analyze-product", false, $context);
        
        if ($response === false) {
            $error = error_get_last();
            echo "❌ Impossible de contacter l'API FastAPI\n";
            echo "💡 Assurez-vous que le serveur Python est démarré : python -m uvicorn analyse-product:app --reload\n";
            if ($error) {
                echo "🔍 Erreur technique : " . $error['message'] . "\n";
            }
            return false;
        }

        echo "📥 Réponse reçue de l'API\n";

        // 4️⃣ Décoder et valider la réponse JSON
        $result = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            echo "❌ Erreur de décodage JSON: " . json_last_error_msg() . "\n";
            echo "📥 Réponse brute : " . substr($response, 0, 500) . "...\n";
            return false;
        }

        // 5️⃣ Vérifier le statut de la réponse
        if (!isset($result['status'])) {
            echo "❌ Réponse invalide : clé 'status' manquante\n";
            echo "📋 Contenu reçu : " . json_encode($result) . "\n";
            return false;
        }

        if (stripos($result['status'], 'OK') === false && stripos($result['status'], 'success') === false) {
            echo "❌ Analyse IA échouée : " . $result['status'] . "\n";
            if (isset($result['message'])) {
                echo "💬 Message : " . $result['message'] . "\n";
            }
            return false;
        }

        echo "✅ API a répondu avec succès : " . $result['status'] . "\n";
        return $result;
        
    } catch (Exception $e) {
        echo "❌ Exception PHP : " . $e->getMessage() . "\n";
        return false;
    }
}
// ===================================================
// Fonction pour enregistrer les attributs et dictionnaire
// ===================================================
function saveProductAttributes($product_id) {
    global $pdo;

    try {
        echo "🔍 Démarrage de l'analyse du produit ID: $product_id\n";

        $result = analyzeProduct($product_id);
        
        if (!$result) {
            echo "❌ L'API n'a retourné aucune donnée valide\n";
            return false;
        }
        
        echo "📋 Réponse de l'API : " . json_encode($result, JSON_UNESCAPED_UNICODE) . "\n";
        
        // Vérifier la présence des attributs
        if (!isset($result['attributes'])) {
            echo "❌ Clé 'attributes' manquante dans la réponse\n";
            echo "🔍 Clés disponibles : " . implode(', ', array_keys($result)) . "\n";
            return false;
        }
        
        $attributes = $result['attributes'];
        
        if (empty($attributes)) {
            echo "⚠️ Aucun attribut extrait (tableau vide)\n";
            echo "💡 Cela peut être normal si le produit ne contient pas de mots-clés reconnus\n";
            return true; // Pas une erreur, juste aucun attribut trouvé
        }
        
        echo "🔢 Nombre d'attributs reçus : " . count($attributes) . "\n";
        
        // Préparer les requêtes d'insertion
        $insertAttr = $pdo->prepare("
            INSERT INTO tbl_product_attributes (product_id, attr_name, attr_value, created_at)
            VALUES (?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE 
                attr_value = VALUES(attr_value), 
                updated_at = NOW()
        ");
        
        $insertDict = $pdo->prepare("
            INSERT INTO tbl_search_dictionary (term, normalized_term, term_type, frequency, created_at)
            VALUES (?, ?, ?, 1, NOW())
            ON DUPLICATE KEY UPDATE 
                frequency = frequency + 1,
                updated_at = NOW()
        ");
        
        // Insérer les attributs dans les tables
        $success_count = 0;
        foreach ($attributes as $attr) {
            if (!isset($attr['attr_name']) || !isset($attr['attr_value'])) {
                echo "⚠️ Attribut invalide ignoré : " . json_encode($attr) . "\n";
                continue;
            }
            
            // Insertion dans tbl_product_attributes
            $insertAttr->execute([
                $product_id,
                $attr['attr_name'],
                $attr['attr_value']
            ]);
            
            // Insertion dans tbl_search_dictionary
            $insertDict->execute([
                $attr['attr_value'],
                strtolower(trim($attr['attr_value'])),
                $attr['attr_name']
            ]);
            
            $success_count++;
            echo "  ✓ {$attr['attr_name']}: {$attr['attr_value']}\n";
        }
        
        echo "✅ $success_count attributs enregistrés avec succès dans la base de données\n";
        return true;
        
    } catch (Exception $e) {
        echo "❌ Exception lors de l'enregistrement : " . $e->getMessage() . "\n";
        return false;
    }
}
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

    	// Préparer un nom temporaire pour la photo featured
    	$temp_featured_name = 'product-featured-temp-'.uniqid().'.'.$ext;
        move_uploaded_file( $path_tmp, 'assets/uploads/'.$temp_featured_name );

		// Traitement de la vidéo (facultatif) - nom temporaire
		$temp_video_name = '';
		$video_ext = '';
		if(isset($_FILES['p_video']) && $_FILES['p_video']['name'] != '') {
		    $video_path = $_FILES['p_video']['name'];
		    $video_tmp = $_FILES['p_video']['tmp_name'];
		    $video_ext = strtolower(pathinfo($video_path, PATHINFO_EXTENSION));
		    
		    // Vérifier les extensions vidéo autorisées
		    if(in_array($video_ext, ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm'])) {
		        $temp_video_name = 'product-video-temp-'.uniqid().'.'.$video_ext;
		        
		        // Créer le dossier vidéos s'il n'existe pas
		        $video_dir = "assets/uploads/product_videos/$get_boutique";
		        if(!is_dir($video_dir)) {
		            mkdir($video_dir, 0755, true);
		        }
		        
		        move_uploaded_file($video_tmp, "assets/uploads/".$temp_video_name);
		    }
		}

		//Saving data into the main table tbl_product
		$statement = $pdo->prepare("INSERT INTO tbl_product(
			                            nom_boutique,
										
										p_name,
										 sku,
										p_old_price,
										p_current_price,
										p_qty,
										p_featured_photo,
										p_video,
										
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
										 
									) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
		$statement->execute(array(      $_GET['boutique'],
		
										$_POST['p_name'],
										$_POST['sku'],
										$_POST['p_old_price'],
										$_POST['p_current_price'],
										$_POST['p_qty'],
										$temp_featured_name,
										$temp_video_name,
										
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

		// Récupérer l'ID réel du produit inséré
		$product_id = $pdo->lastInsertId();
		
		if($product_id > 0) {
			// Renommer la photo featured avec le bon ID
			$final_name = 'product-featured-'.$product_id.'.'.$ext;
			rename('assets/uploads/'.$temp_featured_name, 'assets/uploads/'.$final_name);
			
			// Mettre à jour le nom de la photo dans la base
			$stmt_update = $pdo->prepare("UPDATE tbl_product SET p_featured_photo = ? WHERE p_id = ?");
			$stmt_update->execute(array($final_name, $product_id));
			
			// Renommer la vidéo avec le bon ID si elle existe
			if($temp_video_name != '') {
				$video_name = 'product-video-'.$product_id.'.'.$video_ext;
				$video_dir = "assets/uploads/product_videos/$get_boutique";
				rename('assets/uploads/'.$temp_video_name, "$video_dir/".$video_name);
				
				// Mettre à jour le nom de la vidéo dans la base
				$stmt_update_video = $pdo->prepare("UPDATE tbl_product SET p_video = ? WHERE p_id = ?");
				$stmt_update_video->execute(array("$video_dir/".$video_name, $product_id));
			}
			
			// Maintenant traiter les photos supplémentaires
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
			        	$statement->execute(array($final_name1[$i],$product_id));
			        }
	            }            
	        }
		}

		

        if(isset($_POST['size'])) {
			foreach($_POST['size'] as $value) {
				$statement = $pdo->prepare("INSERT INTO tbl_product_size (size_id,p_id) VALUES (?,?)");
				$statement->execute(array($value,$product_id));
			}
		}

		if(isset($_POST['color'])) {
			foreach($_POST['color'] as $value) {
				$statement = $pdo->prepare("INSERT INTO tbl_product_color (color_id,p_id) VALUES (?,?)");
				$statement->execute(array($value,$product_id));
			}
		}

		// Affichage de l'ID pour confirmation
		echo "✅ Produit inséré avec ID: $product_id\n";

		// Appel de l'analyse automatique
		saveProductAttributes($product_id);
		
		$success_message = 'Le produit a été ajouté avec succès.';
	} else {
		$error_message = "❌ Erreur lors de l'insertion du produit dans la base de données.";
	}
    }

?>
<style>
    /* --- VARIABLES GLOBALES (Design Épuré) --- */
    :root {
        --primary: #4c66ff; /* Bleu profond */
        --primary-hover: #3650d4;
        --secondary-btn: #f0f4f8; /* Gris très clair pour les boutons secondaires */
        --danger: #ff5757;
        --success: #10b981; /* Vert moderne */
        --warning: #f59e0b;
        --dark: #1f2937; /* Texte principal */
        --muted: #6b7280; /* Texte secondaire / labels */
        --border: #e5e7eb; 
        --card-bg: #ffffff;
        --shadow: 0 10px 30px rgba(0, 0, 0, 0.05); /* Ombre douce et diffuse */
    }

    /* --- EN-TÊTE DE PAGE --- */
    .content-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-bottom: 25px;
        margin-bottom: 30px;
        border-bottom: 1px solid var(--border);
    }
    .content-header h1 {
        font-size: 28px;
        font-weight: 900;
        color: var(--dark);
        margin: 0;
    }

    /* --- BOUTONS D'ACTION (TOP RIGHT) --- */
    .btn-action-primary, .btn-action-secondary {
        padding: 10px 20px;
        border-radius: 10px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s;
        border: none;
    }
    .btn-action-primary {
        background: var(--primary);
        color: white;
        box-shadow: 0 4px 12px rgba(76, 102, 255, 0.4);
    }
    .btn-action-primary:hover {
        background: var(--primary-hover);
        transform: translateY(-1px);
    }
    .btn-action-secondary {
        background: var(--secondary-btn);
        color: var(--dark);
        border: 1px solid var(--border);
        margin-left: 10px;
    }
    .btn-action-secondary:hover {
        background: var(--border);
    }

    /* --- CONTENEUR PRINCIPAL (CARDS) --- */
    .box-container {
        display: flex;
        flex-direction: column;
        gap: 30px;
    }
    .box-card {
        background: var(--card-bg);
        border-radius: 16px;
        box-shadow: var(--shadow);
        padding: 30px;
        border: 1px solid var(--border);
    }
    .box-card h3 {
        font-size: 20px;
        font-weight: 700;
        color: var(--dark);
        margin-bottom: 25px;
        padding-bottom: 10px;
        border-bottom: 1px solid var(--border);
    }

    /* --- FORMULAIRE ET CHAMPS --- */
    .form-group-custom {
        margin-bottom: 25px;
        display: flex;
        flex-direction: column;
    }

    .form-label {
        font-size: 14px;
        font-weight: 600;
        color: var(--muted);
        margin-bottom: 8px;
        display: block;
    }
    .form-label span {
        color: var(--danger);
        font-weight: 700;
        margin-left: 4px;
    }

    .form-control-custom, .form-control-select {
        width: 100%;
        padding: 10px 15px;
        border: 1px solid var(--border);
        border-radius: 8px;
        font-size: 15px;
        color: var(--dark);
        background-color: #f9fafb;
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    .form-control-custom:focus, .form-control-select:focus, textarea:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 2px var(--primary-light);
        outline: none;
        background-color: white;
    }

    .input-addon-price { /* Pour l'icône $ / € */
        position: relative;
    }
    .input-addon-price i {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--muted);
        font-size: 14px;
    }
    .input-addon-price input {
        padding-left: 40px !important;
    }
    
    /* --- TEXTAREA (Description) --- */
    textarea.form-control-custom {
        min-height: 120px;
        resize: vertical;
    }
    
    /* --- SECTION PHOTOS MULTIPLES (UX améliorée) --- */
    #ProductTable {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0 10px;
    }
    #ProductTable td {
        padding: 0;
        vertical-align: top;
    }
    .upload-btn input[type="file"] {
        padding: 5px 0;
        width: 100%;
        border: 1px dashed var(--border);
        padding: 8px;
        border-radius: 8px;
        background: #fcfcfd;
    }
    #btnAddNew {
        background: var(--warning);
        color: white;
        font-weight: 600;
        padding: 8px 15px;
        border-radius: 8px;
    }
    .Delete {
        background: var(--danger);
        color: white;
        border-radius: 6px;
        width: 30px;
        height: 30px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        margin-left: 10px;
    }

    /* --- CHAMPS SIMPLE SELECT (Oui/Non) --- */
    .form-group-inline {
        display: flex;
        align-items: center;
        gap: 20px;
    }
    .form-group-inline select {
        width: auto !important;
    }
    
    /* --- BOUTON DE SOUMISSION --- */
    .btn-submit {
        background: var(--success);
        color: white;
        font-size: 16px;
        font-weight: 700;
        padding: 12px 30px;
        border-radius: 10px;
        border: none;
        transition: background 0.2s;
        box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
    }
    .btn-submit:hover {
        background: #0d9472;
    }

    /* --- RESPONSIVE MOBILE --- */
    @media (max-width: 768px) {
        .content-header { flex-direction: column; align-items: flex-start; gap: 15px; }
        .content-header h1 { font-size: 24px; }
        .box-card { padding: 20px; }
        .form-group-inline { flex-direction: column; align-items: flex-start; gap: 10px; }
        .btn-action-primary, .btn-action-secondary { margin-left: 0; margin-top: 5px; }
    }
</style>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

<section class="content-header">
    <div class="content-header-left">
        <h1><i class="fas fa-plus-circle" style="color: var(--primary); margin-right: 10px;"></i> Ajout d'un Nouveau Produit</h1>
    </div>
    
    <div class="content-header-right">
        <a href="product.php?id=<?= $_GET['id']?>&proprietaire=<?php echo $_GET['proprietaire'];?>&boutique=<?php echo htmlentities($get_boutique);?>" class="btn-action-secondary">
            <i class="fas fa-eye"></i> Voir tous les produits
        </a>
        <a href="offre_special.php?id=<?= $_GET['id']?>&proprietaire=<?php echo $_GET['proprietaire'];?>&boutique=<?php echo htmlentities($get_boutique);?>" class="btn-action-primary">
            <i class="fas fa-tag"></i> Ajouter une Offre Spéciale
        </a>
    </div>
</section>

<section class="content">
    <div class="row">
        <div class="col-md-12">
            <?php require('gestion_erreur.php');?>

            <form class="form-horizontal" action="" method="post" enctype="multipart/form-data">
                
                <div class="box-container">

                    <div class="box-card">
                        <h3><i class="fas fa-list-alt" style="color: var(--primary); margin-right: 10px;"></i> Catégories et Identification</h3>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group-custom">
                                    <label for="tcat_id" class="form-label">Catégorie Principale (Niveau 1)<span>*</span></label>
                                    <select name="tcat_id" class="form-control-select select2 top-cat">
                                        <option value="">Sélectionner la Catégorie Principale</option>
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
                            <div class="col-md-4">
                                <div class="form-group-custom">
                                    <label for="mcat_id" class="form-label">Catégorie Intermédiaire (Niveau 2)<span>*</span></label>
                                    <select name="mcat_id" class="form-control-select select2 mid-cat">
                                        <option value="">Sélectionner la Catégorie Intermédiaire</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group-custom">
                                    <label for="ecat_id" class="form-label">Catégorie Finale (Niveau 3)<span>*</span></label>
                                    <select name="ecat_id" class="form-control-select select2 end-cat">
                                        <option value="">Sélectionner la Catégorie Finale</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="sku" class="form-label">SKU (Référence Produit)<span>*</span></label>
                                    <input type="text" name="sku" class="form-control-custom" value="<?php echo 'MS'.rand(10000000,99999999); ?>" readonly>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="p_name" class="form-label">Nom du Produit<span>*</span></label>
                                    <input type="text" name="p_name" class="form-control-custom">
                                </div>
                            </div>
                        </div>
                    </div>


                    <div class="box-card">
                        <h3><i class="fas fa-dollar-sign" style="color: var(--primary); margin-right: 10px;"></i> Gestion des Prix et Stock</h3>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group-custom">
                                    <label for="p_current_price" class="form-label">Prix Actuel (Net)<span>*</span></label>
                                    <div class="input-addon-price">
                                        <i class="fas fa-euro-sign"></i> 
                                        <input type="text" name="p_current_price" class="form-control-custom" placeholder="Ex: 49.99">
                                    </div>
                                    <small class="text-muted" style="margin-top: 5px;">Prix affiché en ligne.</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group-custom">
                                    <label for="p_old_price" class="form-label">Ancien Prix (Optionnel)</label>
                                    <div class="input-addon-price">
                                        <i class="fas fa-euro-sign"></i> 
                                        <input type="text" name="p_old_price" class="form-control-custom" placeholder="Ex: 59.99">
                                    </div>
                                    <small class="text-muted" style="margin-top: 5px;">Laisse vide si pas de promotion.</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group-custom">
                                    <label for="p_qty" class="form-label">Quantité en Stock<span>*</span></label>
                                    <input type="number" name="p_qty" class="form-control-custom" min="0" value="1">
                                    <small class="text-muted" style="margin-top: 5px;">Nombre d'unités disponibles.</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="size[]" class="form-label">Tailles Disponibles</label>
                                    <select name="size[]" class="form-control-select select2" multiple="multiple">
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
                                    <small class="text-muted" style="margin-top: 5px;">Sélectionnez toutes les tailles disponibles pour ce produit.</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="color[]" class="form-label">Couleurs Disponibles</label>
                                    <select name="color[]" class="form-control-select select2" multiple="multiple">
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
                                    <small class="text-muted" style="margin-top: 5px;">Sélectionnez toutes les couleurs disponibles pour ce produit.</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="box-card">
                        <h3><i class="fas fa-camera" style="color: var(--primary); margin-right: 10px;"></i> Médias et Photos</h3>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="p_featured_photo" class="form-label">Photo Principale (Vedette)<span>*</span></label>
                                    <input type="file" name="p_featured_photo" class="form-control-custom">
                                    <small class="text-muted" style="margin-top: 5px;">Cette image sera la principale photo de la fiche produit.</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="p_video" class="form-label">Vidéo du Produit <span style="color: var(--muted); font-weight: normal;">(Facultatif)</span></label>
                                    <input type="file" name="p_video" class="form-control-custom" accept="video/mp4,video/avi,video/mov,video/wmv,video/flv,video/webm">
                                    <small class="text-muted" style="margin-top: 5px;">Téléchargez une vidéo de démonstration (MP4, AVI, MOV, WMV, FLV, WEBM).</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-12">
                            <div class="col-md-12">
                                <div class="form-group-custom">
                                    <label for="" class="form-label">Photos Additionnelles (Galerie)</label>
                                    <div class="row">
                                        <div class="col-xs-10">
                                            <table id="ProductTable" style="width:100%;">
                                                <tbody>
                                                    <tr>
                                                        <td>
                                                            <div class="upload-btn">
                                                                <input type="file" name="photo[]">
                                                            </div>
                                                        </td>
                                                        <td style="width:40px;">
                                                            <a href="javascript:void()" class="Delete btn btn-danger btn-xs">X</a>
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="col-xs-2">
                                            <input type="button" id="btnAddNew" value="+ Ajouter" class="btn-action-primary" style="margin-top: 0;">
                                        </div>
                                    </div>
                                    <small class="text-muted" style="margin-top: 5px;">Ajoutez des images supplémentaires pour la galerie.</small>
                                </div>
                            </div>
                        </div>
                    </div>


                    <div class="box-card">
                        <h3><i class="fas fa-file-alt" style="color: var(--primary); margin-right: 10px;"></i> Descriptions et Spécifications</h3>
                        
                        <div class="form-group-custom">
                            <label for="p_short_description" class="form-label">Brève Description (Pour aperçu)<span>*</span></label>
                            <textarea name="p_short_description" class="form-control-custom" id="editor2" rows="6"></textarea>
                        </div>

                        <div class="form-group-custom">
                            <label for="p_description" class="form-label">Description Complète</label>
                            <textarea name="p_description" class="form-control-custom" id="editor1" rows="10"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="p_feature" class="form-label">Caractéristiques (Points clés)</label>
                                    <textarea name="p_feature" class="form-control-custom" id="editor3" rows="6"></textarea>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label for="p_condition" class="form-label">Conditions d'Utilisation / Garantie</label>
                                    <textarea name="p_condition" class="form-control-custom" id="editor4" rows="6"></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group-custom">
                            <label for="p_return_policy" class="form-label">Politique de Retour</label>
                            <textarea name="p_return_policy" class="form-control-custom" id="editor5" rows="6"></textarea>
                        </div>

                    </div>


                    <div class="box-card">
                        <h3><i class="fas fa-globe" style="color: var(--primary); margin-right: 10px;"></i> Options de Publication</h3>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-inline">
                                    <label for="p_is_featured" class="form-label" style="width: 150px;">Mis en Avant (Featured)?</label>
                                    <select name="p_is_featured" class="form-control-select" style="width:auto;">
                                        <option value="0">Non</option>
                                        <option value="1">Oui</option>
                                    </select> 
                                </div>
                                <small class="text-muted" style="margin-left: 170px;">Afficher sur la page d'accueil ou dans les sections spéciales.</small>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group-inline">
                                    <label for="p_is_active" class="form-label" style="width: 150px;">Statut (Actif/Inactif)?</label>
                                    <select name="p_is_active" class="form-control-select" style="width:auto;">
                                        <option value="0">Non (Brouillon)</option>
                                        <option value="1">Oui (Publié)</option>
                                    </select> 
                                </div>
                                <small class="text-muted" style="margin-left: 170px;">Définit si le produit est visible par les clients.</small>
                            </div>
                        </div>

                    </div>


                    <div class="form-group" style="padding-top: 10px;">
                        <button type="submit" class="btn-submit" name="form1">
                            <i class="fas fa-upload" style="margin-right: 8px;"></i> Publier le Produit
                        </button>
                    </div>

                </div> </form>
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