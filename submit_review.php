<?php
session_start();
include("style/admin/inc/config.php");


if(!isset($_SESSION['customer']['cust_id'])){
    echo json_encode(['success'=>false,'error'=>'You must be logged in to review.']);
    exit;
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $cust_id = $_SESSION['customer']['cust_id'];
    $p_id = intval($_POST['p_id']);
    $rating = intval($_POST['rating']);
    $comment = trim($_POST['comment']);

    if(!$rating || !$comment){
        echo json_encode(['success'=>false,'error'=>'Rating and comment are required.']);
        exit;
    }

    // Vérifier achat
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_orders WHERE cust_id=? AND p_id=?");
    $stmt->execute([$cust_id, $p_id]);
    if($stmt->fetchColumn() == 0){
        echo json_encode(['success'=>false,'error'=>'Only customers who bought this product can leave a review.']);
        exit;
    }

    // Image
    $imagePath = null;
    if(isset($_FILES['review_image']) && $_FILES['review_image']['error'] == 0){
        $ext = pathinfo($_FILES['review_image']['name'], PATHINFO_EXTENSION);
        $newName = uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['review_image']['tmp_name'], 'uploads/reviews/' . $newName);
        $imagePath = 'uploads/reviews/' . $newName;
    }

    $stmt = $pdo->prepare("INSERT INTO tbl_rating (p_id, cust_id, comment, rating, review_image, date_post) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$p_id, $cust_id, $comment, $rating, $imagePath]);

    echo json_encode(['success'=>true]);
}
