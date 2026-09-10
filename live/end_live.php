<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once(__DIR__ . '/../boutique/admin_fin/inc/config.php');

// Expect POST: live_id, seller_id
$live_id = isset($_POST['live_id']) ? intval($_POST['live_id']) : 0;
$seller_id = isset($_POST['seller_id']) ? intval($_POST['seller_id']) : 0;

if($live_id <= 0 || $seller_id <= 0){ echo json_encode(['ok'=>0,'error'=>'Paramètres manquants']); exit; }

if(!isset($_SESSION['customer']) || !isset($_SESSION['customer']['cust_id'])){ echo json_encode(['ok'=>0,'error'=>'Utilisateur non connecté']); exit; }
$custId = intval($_SESSION['customer']['cust_id']);

try{
    $stmt = $pdo->prepare("SELECT id_proprietaire FROM tbl_boutiques WHERE id = ? LIMIT 1");
    $stmt->execute([$seller_id]);
    $b = $stmt->fetch(PDO::FETCH_ASSOC);
    if(!$b || intval($b['id_proprietaire']) !== $custId){ echo json_encode(['ok'=>0,'error'=>'Accès refusé']); exit; }

    $u = $pdo->prepare("UPDATE tbl_lives SET status = 'ended', ended_at = NOW() WHERE live_id = ? AND seller_id = ? LIMIT 1");
    $ok = $u->execute([$live_id, $seller_id]);
    if($ok){ echo json_encode(['ok'=>1]); exit; }
    echo json_encode(['ok'=>0,'error'=>'Impossible de terminer le live']);
} catch(PDOException $ex){ error_log('live/end_live.php: '.$ex->getMessage()); echo json_encode(['ok'=>0,'error'=>'Erreur serveur']); }
