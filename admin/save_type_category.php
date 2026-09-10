<?php
ob_start();
session_start();
include("inc/config.php");
include("inc/functions.php");
include("inc/CSRF_Protect.php");
$csrf = new CSRF_Protect();
$error_message = '';
$success_message = '';
$error_message1 = '';
$success_message1 = '';

// Check if the user is logged in or not
if(!isset($_SESSION['user'])) {
	header('location: login.php');
	exit;
}

header('Content-Type: application/json');

try {
    $boutique_type_id = $_POST['boutique_type_id'] ?? 0;
    $actif = isset($_POST['actif']) ? 1 : 0;
    $ecat_ids = $_POST['ecat_ids'] ?? [];

    if($boutique_type_id == 0){
        echo json_encode(['success' => false, 'message' => 'Type de boutique non spécifié']);
        exit;
    }

    // Décocher toutes les anciennes d'abord
    $pdo->prepare("UPDATE tbl_boutique_type_category SET actif=0 WHERE boutique_type_id=?")->execute([$boutique_type_id]);

    $count = 0;
    foreach($ecat_ids as $ecat){
        $stmt = $pdo->prepare("
            SELECT m.mcat_id, t.tcat_id 
            FROM tbl_end_category e
            JOIN tbl_mid_category m ON e.mcat_id = m.mcat_id
            JOIN tbl_top_category t ON t.tcat_id = m.tcat_id
            WHERE e.ecat_id = ?
        ");
        $stmt->execute([$ecat]);
        $row = $stmt->fetch();

        if($row){
            $insert = $pdo->prepare("
                INSERT INTO tbl_boutique_type_category
                (boutique_type_id, tcat_id, mcat_id, ecat_id, actif, date_creation)
                VALUES (?,?,?,?,?,NOW())
                ON DUPLICATE KEY UPDATE actif=VALUES(actif)
            ");
            $insert->execute([$boutique_type_id, $row['tcat_id'], $row['mcat_id'], $ecat, $actif]);
            $count++;
        }
    }

    echo json_encode([
        'success' => true, 
        'message' => "$count catégorie(s) associée(s) avec succès au type de boutique"
    ]);

} catch(Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
