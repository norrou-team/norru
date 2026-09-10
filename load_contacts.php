<?php
session_start();
include("style/admin/inc/config.php");
header('Content-Type: application/json; charset=utf-8');


$my_id = $_SESSION['customer']['cust_id'] ?? 0;
if (!$my_id) exit;

// Récupérer toutes les conversations de l'utilisateur
$stmt = $pdo->prepare("
    SELECT 
        conv_id, 
        CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END AS contact_id,
        COUNT(*) AS total_messages,
        MAX(created_at) AS last_msg_time
    FROM tbl_messages
    WHERE sender_id = ? OR receiver_id = ?
    GROUP BY contact_id
    ORDER BY last_msg_time DESC
");
$stmt->execute([$my_id, $my_id, $my_id]);
$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Générer HTML
foreach($contacts as $c){
    // Ici tu peux récupérer le nom/avatar du contact depuis tbl_customer ou tbl_boutiques
    $stmt2 = $pdo->prepare("SELECT cust_name, photo_profil FROM tbl_customer WHERE cust_id=?");
    $stmt2->execute([$c['contact_id']]);
    $user = $stmt2->fetch();

    echo '<li class="contact" 
        data-name="'.htmlspecialchars($user['cust_name']).'" 
        data-avatar="'.htmlspecialchars($user['photo_profil']).'" 
        data-status="En ligne • '.$c['total_messages'].' messages" 
        data-conv-id="'.$c['conv_id'].'" 
        data-user-id="'.$c['contact_id'].'">
        <div class="d-flex align-items-center contact-item">
            <div class="img_cont">
                <img src="'.$user['photo_profil'].'" class="rounded-circle user_img" alt="User">
                <span class="online_icon"></span>
            </div>
            <div class="user_info">
                <span>'.$user['cust_name'].'</span>
                <p>En ligne</p>
            </div>
        </div>
    </li>';
}
