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

$response=['success'=>false,'message'=>'','error'=>''];

if(!isset($_SESSION['customer']['cust_id'])){
    $response['error']="Vous devez être connecté."; echo json_encode($response); exit;
}

$cust_id=$_SESSION['customer']['cust_id'];
$product_id=$_POST['product_id'] ?? 0;
$review_id=$_POST['review_id'] ?? null;
$rating=$_POST['rating'] ?? 0;
$review_text=$_POST['review_text'] ?? '';
$existing_images=json_decode($_POST['existing_images'] ?? '[]',true);

$upload_dir="uploads/reviews/";
if(!is_dir($upload_dir)) mkdir($upload_dir,0755,true);

$new_images_paths=[];
if(isset($_FILES['images'])){
    foreach($_FILES['images']['tmp_name'] as $i=>$tmp_name){
        $name=basename($_FILES['images']['name'][$i]);
        $ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));
        if(!in_array($ext,['jpg','jpeg','png','webp','gif'])) continue;
        $new_name=$upload_dir.time().'_'.$i.'.'.$ext;
        if(move_uploaded_file($tmp_name,$new_name)) $new_images_paths[]=$new_name;
    }
}

$final_images=array_merge($existing_images,$new_images_paths);
if(count($final_images)>2) $final_images=array_slice($final_images,0,2);
$final_images_json=json_encode($final_images);

try{
    if($review_id){
        $stmt=$pdo->prepare("UPDATE tbl_rating SET rating=?, comment=?, images=? WHERE rt_id=? AND cust_id=?");
        $stmt->execute([$rating,$review_text,$final_images_json,$review_id,$cust_id]);
        $response['success']=true;
        $response['message']="Votre avis a été mis à jour.";
    } else {
        $stmt=$pdo->prepare("INSERT INTO tbl_rating (p_id,cust_id,rating,comment,images,date_post) VALUES (?,?,?,?,?,NOW())");
        $stmt->execute([$product_id,$cust_id,$rating,$review_text,$final_images_json]);
        $response['success']=true;
        $response['message']="Votre avis a été publié.";
    }
}catch(PDOException $e){ $response['error']="Erreur BDD : ".$e->getMessage(); }

echo json_encode($response);
