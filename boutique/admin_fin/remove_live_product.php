<?php require_once('header.php');

$live_product_id = isset($_REQUEST['live_product_id']) ? intval($_REQUEST['live_product_id']) : 0;
$live_id = isset($_REQUEST['live_id']) ? intval($_REQUEST['live_id']) : 0;

if($live_product_id <= 0){
  if($live_id>0) header('Location: manage_variants.php?live_id='.intval($live_id)); else header('Location: manage_live.php');
  exit;
}

$removed_name = '';
try{
  $s = $pdo->prepare("SELECT p.p_name FROM tbl_live_products lp LEFT JOIN tbl_product p ON p.p_id = lp.product_id WHERE lp.id = ? LIMIT 1");
  $s->execute([$live_product_id]);
  $r = $s->fetch(PDO::FETCH_ASSOC);
  if($r && !empty($r['p_name'])) $removed_name = $r['p_name'];

  // delete variants first, then the live_product row (transactional)
  if($pdo->inTransaction() !== true) $pdo->beginTransaction();
  try{
    $dv = $pdo->prepare("DELETE FROM tbl_live_product_variants WHERE live_product_id = ?");
    $dv->execute([$live_product_id]);
    $d = $pdo->prepare("DELETE FROM tbl_live_products WHERE id = ? LIMIT 1");
    $d->execute([$live_product_id]);
    $pdo->commit();
  }catch(Exception $ex){
    try{ $pdo->rollBack(); }catch(Exception $__){}
    throw $ex;
  }
}catch(Exception $e){
  // ignore
}

// redirect back with a friendly message
if($live_id>0){
  $url = 'manage_variants.php?live_id=' . intval($live_id);
  if($removed_name !== '') $url .= '&removed_name=' . urlencode($removed_name);
  else $url .= '&removed=1';
  header('Location: ' . $url);
}else{
  header('Location: manage_live.php');
}
exit;
