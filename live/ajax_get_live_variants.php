<?php
// Lightweight JSON endpoint to return variants for a given live_product_id
header('Content-Type: application/json; charset=utf-8');
$out = ['success' => false, 'variants' => []];
$live_product_id = isset($_GET['live_product_id']) ? intval($_GET['live_product_id']) : 0;
if($live_product_id <= 0){ echo json_encode($out); exit; }

$cfgPath = __DIR__ . '/../boutique/admin_fin/inc/config.php';
if(!file_exists($cfgPath)){
    echo json_encode($out); exit;
}
require_once($cfgPath);
try{
        $sql = "SELECT v.id as variant_id, v.live_product_id, v.color_id, c.color_name, c.color_code, v.size_id, s.size_name, v.stock_live, v.price_live, v.active
            FROM tbl_live_product_variants v
            LEFT JOIN tbl_color c ON c.color_id = v.color_id
            LEFT JOIN tbl_size s ON s.size_id = v.size_id
            WHERE v.live_product_id = ? AND v.active = 1 AND NOT (v.stock_live = 0 AND v.price_live IS NULL)
            ORDER BY v.id ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$live_product_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $out['success'] = true;
    $out['variants'] = $rows ?: [];
    echo json_encode($out);
}catch(Exception $e){
    // fail silently but return an empty array
    echo json_encode($out);
}

?>
