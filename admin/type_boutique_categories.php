<?php require_once('header.php'); ?>

<?php
$error_message = '';
$success_message = '';
?>
<section class="content-header">
	<div class="content-header-left">
		<h1>Gérer les catégories par type de boutique</h1>
	</div>
	<div class="content-header-right">
		<a href="type_boutique.php" class="btn btn-primary btn-sm">Voir tous les types</a>
	</div>
</section>
<link rel="stylesheet" href="tuto/sweet/sweetalert2.min.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="tuto/sweet/sweetalert2.min.js"></script>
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
			<div class="box box-info">
				<div class="box-body">
					<form id="type-category-tree-form">
						<div class="form-group">
							<label>Type de boutique <span style="color:red;">*</span></label>
							<select name="boutique_type_id" id="boutique_type_id" class="form-control" required>
								<option value="">-- Choisir un type de boutique --</option>
								<?php
									$types = $pdo->query("SELECT id,type_boutique_nom FROM type_boutique ORDER BY type_boutique_nom");
									while($t = $types->fetch()){
										echo "<option value='{$t['id']}'>{$t['type_boutique_nom']}</option>";
									}
								?>
							</select>
						</div>

						<div id="category-tree" class="form-group">
							<!-- Arborescence chargée via AJAX -->
						</div>

						<div class="form-group">
							<label>
								<input type="checkbox" name="actif" id="actif" value="1" checked>
								Actif
							</label>
						</div>

						<button type="submit" class="btn btn-success">Enregistrer les associations</button>
					</form>
					<div id="status" style="margin-top: 15px;"></div>
				</div>
			</div>



		</div>
	</div>

</section>

<?php require_once('footer.php'); ?>

<style>
.top-category {
    margin-bottom: 15px;
    padding: 10px;
    background: #f9f9f9;
    border-left: 3px solid #3c8dbc;
}
.mid-category {
    margin-left: 20px;
    margin-top: 10px;
}
.end-category {
    margin-left: 20px;
    margin-top: 5px;
}
.top-category label, .mid-category label, .end-category label {
    font-weight: normal;
    cursor: pointer;
}
.top-category > label {
    font-weight: bold;
    color: #3c8dbc;
}
</style>

<script>
$(document).ready(function(){

    // Charger arborescence quand on change le type de boutique
    $('#boutique_type_id').change(function(){
        let type_id = $(this).val();
        if(type_id){
            $.post('load_category_tree.php',{boutique_type_id:type_id}, function(data){
                $('#category-tree').html(data);
            });
        } else {
            $('#category-tree').html('');
        }
    });

    // Gestion Top → Mid → End (delegation)
    $('#category-tree').on('change','.top-checkbox', function(){
        let top_id = $(this).data('top');
        let checked = $(this).is(':checked');
        $('.mid-checkbox[data-top="'+top_id+'"]').prop('checked', checked).trigger('change');
    });

    $('#category-tree').on('change','.mid-checkbox', function(){
        let mid_id = $(this).data('mid');
        let checked = $(this).is(':checked');
        $('.end-checkbox[data-mid="'+mid_id+'"]').prop('checked', checked);
    });

    // Décocher parent si enfant décoché
    $('#category-tree').on('change','.mid-checkbox', function(){
        let top_id = $(this).data('top');
        if(!$(this).is(':checked')){
            $('.top-checkbox[data-top="'+top_id+'"]').prop('checked', false);
        }
    });

    $('#category-tree').on('change','.end-checkbox', function(){
        let mid_id = $(this).data('mid');
        if(!$(this).is(':checked')){
            $('.mid-checkbox[data-mid="'+mid_id+'"]').prop('checked', false).trigger('change');
        }
    });

    // Enregistrement via AJAX
    $('#type-category-tree-form').submit(function(e){
        e.preventDefault();
        let formData = $(this).serialize();
        $('#status').html('<span style="color:blue;">Enregistrement en cours...</span>');
        $.post('save_type_category.php', formData, function(resp){
            if(resp.success){
                Swal.fire({
                    icon: 'success',
                    title: 'Succès',
                    text: resp.message || 'Associations enregistrées avec succès'
                });
                $('#status').html('<span style="color:green;">'+resp.message+'</span>');
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur',
                    text: resp.message || 'Erreur lors de l\'enregistrement'
                });
                $('#status').html('<span style="color:red;">'+resp.message+'</span>');
            }
        }, 'json').fail(function(){
            Swal.fire({
                icon: 'error',
                title: 'Erreur',
                text: 'Erreur de communication avec le serveur'
            });
            $('#status').html('<span style="color:red;">Erreur de communication avec le serveur</span>');
        });
    });

});
</script>
