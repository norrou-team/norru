<?php require_once('header.php');

$stmt = $pdo->prepare("
  INSERT INTO tbl_live_products
  (live_id, product_id, price_live, stock_live, is_pinned)
  VALUES (?, ?, ?, ?, 0)
");
$stmt->execute([
  $_POST['live_id'],
  $_POST['product_id'],
  $_POST['price_live'],
  $_POST['stock_live']
]);

header("Location: manage_variants.php?live_product_id=".$pdo->lastInsertId());
    