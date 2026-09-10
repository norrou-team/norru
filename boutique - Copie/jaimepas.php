<?php
session_start();
include("style/admin/inc/config.php"); // Include your database connection

if (!isset($_SESSION['customer']['cust_id'])) {
    die('Vous devez être connecté pour voter.');
}

$cust_id = $_SESSION['customer']['cust_id'];
$rt_id = isset($_GET['id_rating']) ? intval($_GET['id_rating']) : 0;

if ($rt_id > 0) {
    $query = $pdo->prepare("SELECT * FROM tbl_rating_votes WHERE rt_id = ? AND cust_id = ?");
    $query->execute([$rt_id, $cust_id]);
    $vote = $query->fetch();

    if ($vote) {
        if ($vote['vote_type'] === 'dislike') {
            // If the user has already disliked, remove the dislike
            $delete = $pdo->prepare("DELETE FROM tbl_rating_votes WHERE vote_id = ?");
            $delete->execute([$vote['vote_id']]);
        } else {
            // If the user liked, update to dislike
            $update = $pdo->prepare("UPDATE tbl_rating_votes SET vote_type = 'dislike', vote_time = NOW() WHERE vote_id = ?");
            $update->execute([$vote['vote_id']]);
        }
    } else {
        // If no vote exists, insert a new dislike vote
        $insert = $pdo->prepare("INSERT INTO tbl_rating_votes (rt_id, cust_id, vote_type, vote_time) VALUES (?, ?, 'dislike', NOW())");
        $insert->execute([$rt_id, $cust_id]);
    }
}

header('Location: ' . $_SERVER['HTTP_REFERER']);
exit();
?>
