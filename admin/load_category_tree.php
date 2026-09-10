<?php
ob_start();
session_start();
include("inc/config.php");
include("inc/functions.php");
include("inc/CSRF_Protect.php");
$csrf = new CSRF_Protect();

// Check if the user is logged in or not
if(!isset($_SESSION['user'])) {
    header('location: login.php');
    exit;
}

$boutique_type_id = $_POST['boutique_type_id'] ?? 0;

if($boutique_type_id == 0) {
    echo '<p style="color:red;">Type de boutique invalide</p>';
    exit;
}

// Récupérer les END déjà enregistrées pour ce type de boutique
$stmt = $pdo->prepare("SELECT ecat_id FROM tbl_boutique_type_category WHERE boutique_type_id=? AND actif=1");
$stmt->execute([$boutique_type_id]);
$selected_ecats = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Charger Top → Mid → End
$tops = $pdo->query("SELECT tcat_id, tcat_name FROM tbl_top_category ORDER BY tcat_name")->fetchAll();

if(count($tops) == 0){
    echo '<p style="color:red;">Aucune catégorie disponible</p>';
    exit;
}

foreach($tops as $top){
    echo "<div class='top-category'>";
    echo "<label><input type='checkbox' class='top-checkbox' data-top='{$top['tcat_id']}'> <strong>{$top['tcat_name']}</strong></label>";

    $mids = $pdo->prepare("SELECT mcat_id, mcat_name FROM tbl_mid_category WHERE tcat_id=? ORDER BY mcat_name");
    $mids->execute([$top['tcat_id']]);
    
    echo "<div class='mid-category' style='margin-left:20px;'>";
    while($mid = $mids->fetch()){
        echo "<label><input type='checkbox' class='mid-checkbox' data-mid='{$mid['mcat_id']}' data-top='{$top['tcat_id']}'> {$mid['mcat_name']}</label><br>";

        $ends = $pdo->prepare("SELECT ecat_id, ecat_name FROM tbl_end_category WHERE mcat_id=? ORDER BY ecat_name");
        $ends->execute([$mid['mcat_id']]);
        
        echo "<div class='end-category' style='margin-left:20px;'>";
        while($end = $ends->fetch()){
            $checked = in_array($end['ecat_id'], $selected_ecats) ? 'checked' : '';
            echo "<label><input type='checkbox' class='end-checkbox' data-mid='{$mid['mcat_id']}' data-top='{$top['tcat_id']}' name='ecat_ids[]' value='{$end['ecat_id']}' $checked> {$end['ecat_name']}</label><br>";
        }
        echo "</div>";
    }
    echo "</div></div><hr>";
}
?>
