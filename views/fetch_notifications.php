<?php
session_start();
include("style/admin/inc/config.php");

$id_session = $_SESSION['customer']['cust_id'];

// Notifications follow
$followStmt = $pdo->prepare("
    SELECT f.*, c.cust_name, c.cust_phone
    FROM follow f
    JOIN tbl_customer c ON f.id_follower = c.cust_id
    WHERE f.id_following = :id_session
    ORDER BY f.date_du_suiveur DESC
");
$followStmt->execute(['id_session' => $id_session]);
$followNotifs = $followStmt->fetchAll(PDO::FETCH_ASSOC);

// Notifications produits publiés
$productStmt = $pdo->prepare("
    SELECT n.*, b.nom_boutique
    FROM notification n
    JOIN tbl_boutiques b ON n.id_boutique = b.id
    WHERE n.id_follower = :id_session
    ORDER BY n.date_du_suiveur DESC
");
$productStmt->execute(['id_session' => $id_session]);
$productNotifs = $productStmt->fetchAll(PDO::FETCH_ASSOC);

// Compter non-lues
$unreadFollow = count(array_filter($followNotifs, fn($n)=> !$n['vues']));
$unreadProduct = count(array_filter($productNotifs, fn($n)=> !$n['vues']));
$totalUnread = $unreadFollow + $unreadProduct;

// Dernière notification
$lastNotif = null;
if(!empty($followNotifs) && !empty($productNotifs)) {
    $lastNotif = strtotime($followNotifs[0]['date_du_suiveur']) > strtotime($productNotifs[0]['date_du_suiveur'])
                 ? $followNotifs[0] : $productNotifs[0];
} elseif(!empty($followNotifs)) {
    $lastNotif = $followNotifs[0];
} elseif(!empty($productNotifs)) {
    $lastNotif = $productNotifs[0];
}

// Retour JSON
echo json_encode([
    'lastNotif' => $lastNotif,
    'totalUnread' => $totalUnread
]);
