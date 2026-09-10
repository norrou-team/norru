<?php
// Allow session binding from mobile clients (send X-Session-Id header)
$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
if (is_string($sid)) {
    $sid = trim($sid);
    if ($sid !== '' && preg_match('/^[a-zA-Z0-9,-]{16,128}$/', $sid)) {
        session_id($sid);
    }
}
if (session_status() === PHP_SESSION_NONE) session_start();
include("style/admin/inc/config.php");


header('Content-Type: application/json');
$response=['success'=>false,'error'=>''];

if(!isset($_SESSION['customer']['cust_id'])){ $response['error']="Vous devez être connecté"; echo json_encode($response); exit; }

$cust_id=$_SESSION['customer']['cust_id'];
$product_id=$_POST['product_id'] ?? 0;

try{
    // supprimer les images du serveur
    $stmt=$pdo->prepare("SELECT images FROM tbl_rating WHERE p_id=? AND cust_id=?");
    $stmt->execute([$product_id,$cust_id]);
    $row=$stmt->fetch(PDO::FETCH_ASSOC);
    if($row && !empty($row['images'])){
        $imgs=json_decode($row['images'],true);
        foreach($imgs as $img){ if(file_exists($img)) unlink($img); }
    }

    // supprimer l'avis
    $stmt=$pdo->prepare("DELETE FROM tbl_rating WHERE p_id=? AND cust_id=?");
    $stmt->execute([$product_id,$cust_id]);
    $response['success']=true;

}catch(PDOException $e){ $response['error']="Erreur BDD : ".$e->getMessage(); }

echo json_encode($response);
