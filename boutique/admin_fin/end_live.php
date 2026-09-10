<?php
session_start();
include("../style/admin/inc/config.php"); 
include("../style/admin/inc/functions.php");

if(!isset($_SESSION['seller_id'])){
    die("Accès refusé");
}

$seller_id = $_SESSION['seller_id'];
$live_id = intval($_POST['live_id'] ?? 0);

if($live_id <= 0){
    die("Live invalide");
}

// Terminer le live
$stmt = $pdo->prepare("UPDATE tbl_lives SET status = 'ended', ended_at = NOW() WHERE live_id = ? AND seller_id = ?");
$stmt->execute([$live_id, $seller_id]);

// Redirection vers la page fournisseur
header("Location: create_live.php?live_ended=1");
exit;
