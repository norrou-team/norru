<?php require_once('header.php');
// Vérifier que l'utilisateur est connecté et est un fournisseur
if(!isset($_GET['id'])){
    die("Accès refusé");
}

$seller_id = $_GET['id'];
$live_id = intval($_POST['live_id'] ?? 0);

if($live_id <= 0){
    die("Live invalide");
}

// 1️⃣ Terminer l'éventuel live actif du fournisseur
$stmt = $pdo->prepare("UPDATE tbl_lives SET status = 'ended', ended_at = NOW() WHERE seller_id = ? AND status = 'live'");
$stmt->execute([$seller_id]);

// 2️⃣ Démarrer le live sélectionné
$stmt2 = $pdo->prepare("UPDATE tbl_lives SET status = 'live', started_at = NOW() WHERE live_id = ? AND seller_id = ?");
$stmt2->execute([$live_id, $seller_id]);

// 3️⃣ Redirection vers la page publique du live (root /live/index.php)
// use relative path from admin_fin to site root
header("Location: ../../live/index.php?live_id=".intval($live_id)."&seller_id=".intval($seller_id)."&live_started=1");
exit;
