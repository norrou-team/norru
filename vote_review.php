<?php
session_start();
include("style/admin/inc/config.php");
header('Content-Type: application/json; charset=utf-8');

$data = json_decode(file_get_contents('php://input'), true);
$rt_id = intval($data['rt_id']);
$type = $data['type'];
$cust_id = $_SESSION['customer']['cust_id'] ?? 0;

if(!$cust_id){
    echo json_encode(['success'=>false,'error'=>'Login required.']);
    exit;
}

// Vérifier si déjà voté
$stmt = $pdo->prepare("SELECT vote_type FROM tbl_rating_votes WHERE rt_id=? AND cust_id=?");
$stmt->execute([$rt_id, $cust_id]);
$existing = $stmt->fetchColumn();

if($existing == $type){
    echo json_encode(['success'=>false,'error'=>'Already voted.']);
    exit;
} elseif($existing){
    // Changer le vote
    $stmt = $pdo->prepare("UPDATE tbl_rating_votes SET vote_type=? WHERE rt_id=? AND cust_id=?");
    $stmt->execute([$type, $rt_id, $cust_id]);
} else {
    // Nouveau vote
    $stmt = $pdo->prepare("INSERT INTO tbl_rating_votes (rt_id, cust_id, vote_type) VALUES (?, ?, ?)");
    $stmt->execute([$rt_id, $cust_id, $type]);
}

// Compter les votes
$stmt = $pdo->prepare("SELECT SUM(vote_type='like') as likes, SUM(vote_type='dislike') as dislikes FROM tbl_rating_votes WHERE rt_id=?");
$stmt->execute([$rt_id]);
$counts = $stmt->fetch(PDO::FETCH_ASSOC);

echo json_encode(['success'=>true,'count'=>$counts[$type]]);
