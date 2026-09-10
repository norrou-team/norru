<?php
// For AJAX endpoint we include only config to avoid rendering full header.php which emits HTML
require_once(__DIR__ . '/inc/config.php');
header('Content-Type: application/json; charset=utf-8');

// Expect POST: live_id, title
$live_id = isset($_POST['live_id']) ? intval($_POST['live_id']) : 0;
$title = isset($_POST['title']) ? trim($_POST['title']) : '';
$seller_id = isset($_POST['seller_id']) ? intval($_POST['seller_id']) : null; // optional

if($live_id <= 0){ echo json_encode(['ok' => 0, 'error' => 'Identifiant du live manquant']); exit; }
if($title === ''){ echo json_encode(['ok' => 0, 'error' => 'Le titre ne peut pas être vide']); exit; }

try{
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    if($seller_id){
        $stmt = $pdo->prepare("UPDATE tbl_lives SET title = ? WHERE live_id = ? AND seller_id = ? LIMIT 1");
        $ok = $stmt->execute([$title, $live_id, $seller_id]);
    } else {
        $stmt = $pdo->prepare("UPDATE tbl_lives SET title = ? WHERE live_id = ? LIMIT 1");
        $ok = $stmt->execute([$title, $live_id]);
    }
    if($ok){ echo json_encode(['ok' => 1, 'title' => $title]); exit; }
    echo json_encode(['ok' => 0, 'error' => 'Aucune modification effectuée']);
} catch(PDOException $ex){
    error_log('update_live.php: ' . $ex->getMessage());
    echo json_encode(['ok' => 0, 'error' => 'Erreur base de données']);
}
