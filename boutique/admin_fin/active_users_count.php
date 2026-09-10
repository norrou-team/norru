<?php
ob_start();
session_start();
include("inc/config.php");
include("inc/functions.php");
include("inc/CSRF_Protect.php");
$csrf = new CSRF_Protect();
$error_message = '';
$success_message = '';
$error_message1 = '';
$success_message1 = '';
header('Content-Type: application/json; charset=utf-8');

$boutique_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$boutique_id) { echo json_encode(['active' => 0]); exit; }

$stmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM tbl_active_users WHERE boutique_id = :b AND last_seen >= (NOW() - INTERVAL 5 MINUTE)");
$stmt->execute([':b' => $boutique_id]);
$cnt = (int)$stmt->fetchColumn();

echo json_encode(['active' => $cnt]);
