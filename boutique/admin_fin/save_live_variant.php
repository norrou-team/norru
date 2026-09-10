<?php require_once('header.php');

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
  header('Location: manage_live.php'); exit;
}

$live_id = isset($_POST['live_id']) ? intval($_POST['live_id']) : 0;
$live_product_ids = isset($_POST['live_product_ids']) && is_array($_POST['live_product_ids']) ? $_POST['live_product_ids'] : [];

// if live_product_ids not provided, try to infer from stock/stock_simple keys
if(empty($live_product_ids)){
  if(!empty($_POST['stock']) && is_array($_POST['stock'])){
    $live_product_ids = array_keys($_POST['stock']);
  }elseif(!empty($_POST['stock_simple']) && is_array($_POST['stock_simple'])){
    $live_product_ids = array_keys($_POST['stock_simple']);
  }
}

$result = ['ok' => 0, 'message' => ''];
try{
  $insertStmt = $pdo->prepare(
    "INSERT INTO tbl_live_product_variants (live_product_id, color_id, size_id, stock_live, price_live, active) VALUES (?, ?, ?, ?, ?, ?)"
  );

  foreach($live_product_ids as $lpRaw){
    $lp = intval($lpRaw);
    if($lp <= 0) continue;

    // remove existing variants for this live product to simplify sync
    $del = $pdo->prepare("DELETE FROM tbl_live_product_variants WHERE live_product_id = ?");
    $del->execute([$lp]);

    // 1) simple stock/price (no variants)
    if(isset($_POST['stock_simple'][$lp]) || isset($_POST['price_simple'][$lp])){
      $stockRaw = isset($_POST['stock_simple'][$lp]) ? $_POST['stock_simple'][$lp] : '';
      $stock = ($stockRaw === '' ? null : intval($stockRaw));
      $price = isset($_POST['price_simple'][$lp]) && $_POST['price_simple'][$lp] !== '' ? floatval(str_replace(',', '.', $_POST['price_simple'][$lp])) : null;
      $active = isset($_POST['active_simple'][$lp]) ? 1 : 0;
      // Do not insert if stock is NULL (explicit requirement)
      if($stock !== null){
        $insertStmt->execute([$lp, null, null, $stock, $price, $active]);
      }
      continue;
    }

    // 2) structured variants in stock[lp][color][size] or stock[lp][color] or stock[lp][0][size]
    if(isset($_POST['stock'][$lp]) && is_array($_POST['stock'][$lp])){
      foreach($_POST['stock'][$lp] as $colorKey => $sizes){
        $colorId = intval($colorKey);
        if(is_array($sizes)){
          foreach($sizes as $sizeKey => $stockVal){
            $sizeId = intval($sizeKey);
            $stockRaw = $stockVal;
            $stock = ($stockRaw === '' ? null : intval($stockRaw));
            $price = null;
            $active = isset($_POST['active'][$lp][$colorKey][$sizeKey]) ? 1 : 0;
            if(isset($_POST['price'][$lp]) && is_array($_POST['price'][$lp])){
              // price may be nested [lp][color][size] or [lp][color]
              if(isset($_POST['price'][$lp][$colorKey]) && is_array($_POST['price'][$lp][$colorKey]) && isset($_POST['price'][$lp][$colorKey][$sizeKey])){
                $price = $_POST['price'][$lp][$colorKey][$sizeKey];
              }elseif(isset($_POST['price'][$lp][$colorKey]) && !is_array($_POST['price'][$lp][$colorKey])){
                $price = $_POST['price'][$lp][$colorKey];
              }
            }
            $price = $price === null || $price === '' ? null : floatval(str_replace(',', '.', $price));
            // Do not insert variants where stock is NULL
            if($stock !== null){
              $insertStmt->execute([$lp, $colorId > 0 ? $colorId : null, $sizeId > 0 ? $sizeId : null, $stock, $price, $active]);
            }
          }
        }else{
          // colors-only: sizes is scalar stock
          $stockRaw = $sizes;
          $stock = ($stockRaw === '' ? null : intval($stockRaw));
          $active = isset($_POST['active'][$lp][$colorKey]) ? 1 : 0;
          $price = isset($_POST['price'][$lp][$colorKey]) ? $_POST['price'][$lp][$colorKey] : null;
          $price = $price === null || $price === '' ? null : floatval(str_replace(',', '.', $price));
          // Do not insert variants where stock is NULL
          if($stock !== null){
            $insertStmt->execute([$lp, $colorId > 0 ? $colorId : null, null, $stock, $price, $active]);
          }
        }
      }
    }
  }

  $result['ok'] = 1;
  $result['message'] = 'Variantes enregistrées.';

}catch(Exception $e){
  error_log('save_live_variant error: ' . $e->getMessage());
  $result['ok'] = 0;
  $result['message'] = 'Erreur lors de l\'enregistrement.';
}

// detect AJAX / JSON requests
$isJson = false;
if(isset($_POST['ajax']) && $_POST['ajax']) $isJson = true;
if(!$isJson && isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) $isJson = true;
if(!$isJson && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') $isJson = true;

if($isJson){
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($result);
  exit;
}else{
  header('Location: manage_variants.php?live_id=' . intval($live_id) . '&saved=' . ($result['ok'] ? 1 : 0));
  exit;
}
