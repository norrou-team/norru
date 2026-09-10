<?php
session_start();
include("style/admin/inc/config.php");

header('Content-Type: application/json; charset=utf-8');

$user_id = $_SESSION['customer']['cust_id'] ?? ($_SESSION['admin'] ?? 0);
$msg_id = isset($_POST['msg_id']) ? (int)$_POST['msg_id'] : 0;
if (!$user_id || !$msg_id) {
	echo json_encode(['success'=>false, 'error'=>'Paramètres manquants']);
	exit;
}

$stmt = $pdo->prepare("SELECT deleted_for FROM tbl_messages WHERE msg_id = ?");
$stmt->execute([$msg_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) {
	echo json_encode(['success'=>false, 'error'=>'Message introuvable']);
	exit;
}

$deleted = $row['deleted_for'];
// Essaye JSON
$arr = @json_decode($deleted, true);
if (!is_array($arr)) {
	// Sinon, essaie CSV
	$arr = array_filter(array_map('trim', explode(',', $deleted)));
}
if (!in_array($user_id, $arr)) {
	$arr[] = $user_id;
}
$new_deleted = json_encode($arr);

$stmt = $pdo->prepare("UPDATE tbl_messages SET deleted_for = ? WHERE msg_id = ?");
if ($stmt->execute([$new_deleted, $msg_id])) {
	echo json_encode(['success'=>true, 'deleted_for'=>$new_deleted]);
} else {
	echo json_encode(['success'=>false, 'error'=>'Erreur SQL']);
}