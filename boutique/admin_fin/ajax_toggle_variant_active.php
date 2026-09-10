<?php
require_once('header.php');

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['ok'=>0,'message'=>'Method not allowed']);
  exit;
}

$live_product_id = isset($_POST['live_product_id']) ? intval($_POST['live_product_id']) : 0;
$color_id = isset($_POST['color_id']) ? intval($_POST['color_id']) : 0;
$size_id = isset($_POST['size_id']) ? intval($_POST['size_id']) : 0;
$active = isset($_POST['active']) ? intval($_POST['active']) : 0;

header('Content-Type: application/json; charset=utf-8');
if($live_product_id <= 0){
  echo json_encode(['ok'=>0,'message'=>'Paramètre manquant']); exit;
}

try{
  // try to find existing variant row
  $stmt = $pdo->prepare("SELECT id FROM tbl_live_product_variants WHERE live_product_id = ? AND COALESCE(color_id,0)=? AND COALESCE(size_id,0)=? LIMIT 1");
  $stmt->execute([$live_product_id, $color_id, $size_id]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  if($row){
    $upd = $pdo->prepare("UPDATE tbl_live_product_variants SET active = ? WHERE id = ?");
    $upd->execute([$active ? 1 : 0, intval($row['id'])]);
    echo json_encode(['ok'=>1,'message'=>'Mise à jour enregistrée']);
    exit;
  }

  // if enabling and no row exists, insert a placeholder row
  if($active){
    $ins = $pdo->prepare("INSERT INTO tbl_live_product_variants (live_product_id, color_id, size_id, stock_live, price_live, active) VALUES (?, ?, ?, 0, NULL, 1)");
    $ins->execute([$live_product_id, $color_id > 0 ? $color_id : null, $size_id > 0 ? $size_id : null]);
    echo json_encode(['ok'=>1,'message'=>'Activé']);
    exit;
  }

  // disabling when no row exists is a no-op
  echo json_encode(['ok'=>1,'message'=>'Aucune action requise']);
  exit;

}catch(Exception $e){
  error_log('ajax_toggle_variant_active error: '.$e->getMessage());
  echo json_encode(['ok'=>0,'message'=>'Erreur serveur']); exit;
}

?>
