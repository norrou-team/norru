<?php require_once('header.php');

// Expect arrays: selected[] (product ids), price_live[product_id], stock_live[product_id]
if($_SERVER['REQUEST_METHOD'] !== 'POST'){
  header('Location: manage_live.php'); exit;
}

$live_id = isset($_POST['live_id']) ? intval($_POST['live_id']) : 0;
$selected = isset($_POST['selected']) && is_array($_POST['selected']) ? $_POST['selected'] : [];
if(!$live_id || empty($selected)){
  header('Location: manage_live.php?live_id=' . $live_id);
  exit;
}

try{
  $pdo->beginTransaction();
  $stmt = $pdo->prepare("INSERT INTO tbl_live_products (live_id, product_id, price_live, stock_live, is_pinned) VALUES (?, ?, ?, ?, 0)");
  $firstInserted = 0;
  foreach($selected as $pid){
    $pid = intval($pid);
    if($pid <= 0) continue;
    $price = isset($_POST['price_live'][$pid]) && $_POST['price_live'][$pid] !== '' ? floatval($_POST['price_live'][$pid]) : 0.0;
    $stock = isset($_POST['stock_live'][$pid]) && $_POST['stock_live'][$pid] !== '' ? intval($_POST['stock_live'][$pid]) : 0;
    $stmt->execute([$live_id, $pid, $price, $stock]);
    if(!$firstInserted) $firstInserted = $pdo->lastInsertId();
  }
  $pdo->commit();
  if($firstInserted){
    header('Location: manage_variants.php?live_product_id=' . $firstInserted);
  } else {
    header('Location: manage_live.php?live_id=' . $live_id);
  }
  exit;
}catch(Exception $e){
  try{ $pdo->rollBack(); }catch(Exception $_){}
  error_log('add_live_products.php error: ' . $e->getMessage());
  header('Location: manage_live.php?live_id=' . $live_id . '&error=1');
  exit;
}
