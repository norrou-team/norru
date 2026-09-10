<?php 
ob_start();
session_start();
include("style/admin/inc/config.php");
include("style/admin/inc/functions.php");
include("style/admin/inc/CSRF_Protect.php");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST['id_commentaire'], $_POST['redirect_url'])) {
        $id_commentaire = intval($_POST['id_commentaire']);
        $redirect_url = filter_var($_POST['redirect_url'], FILTER_SANITIZE_URL); // Nettoie l'URL pour éviter les injections

        $query = "DELETE FROM tbl_rating WHERE rt_id = :id_commentaire";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':id_commentaire', $id_commentaire, PDO::PARAM_INT);

        if ($stmt->execute()) {
            echo json_encode(["status" => "success", "message" => "Commentaire supprimé avec succès.", "redirect" => $redirect_url]);
            exit;
        } else {
            echo json_encode(["status" => "error", "message" => "Erreur lors de la suppression."]);
            exit;
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Données manquantes."]);
        exit;
    }
} else {
    echo json_encode(["status" => "error", "message" => "Requête invalide."]);
    exit;
}
?>
