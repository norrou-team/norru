<?php
require_once('header.php');

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    header('Location: Live.php'); exit;
}

$live_id = isset($_POST['live_id']) ? intval($_POST['live_id']) : 0;
$seller_id = isset($_POST['seller_id']) ? intval($_POST['seller_id']) : 0;

if($live_id <= 0 || $seller_id <= 0){
    header('Location: Live.php?error=1'); exit;
}

try{
    $pdo->beginTransaction();

    // delete variants joined to products belonging to this live
    $delVariants = $pdo->prepare("DELETE v FROM tbl_live_product_variants v JOIN tbl_live_products p ON v.live_product_id = p.id WHERE p.live_id = ?");
    $delVariants->execute([$live_id]);

    // delete live products
    $delProducts = $pdo->prepare("DELETE FROM tbl_live_products WHERE live_id = ?");
    $delProducts->execute([$live_id]);

    // delete the live itself (restrict by seller)
    $delLive = $pdo->prepare("DELETE FROM tbl_lives WHERE live_id = ? AND seller_id = ?");
    $delLive->execute([$live_id, $seller_id]);

    $pdo->commit();
    header('Location: Live.php?id=' . intval($seller_id) . '&live_deleted=1'); exit;

}catch(Exception $e){
    if($pdo->inTransaction()) $pdo->rollBack();
    error_log('remove_live error: '. $e->getMessage());
    header('Location: Live.php?id=' . intval($seller_id) . '&live_deleted=0'); exit;
}

?>
