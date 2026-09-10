<?php
// Expire coupons whose end_date is in the past. Run via cron daily: php expire_coupons.php
date_default_timezone_set('UTC');
try {
    $pdo = new PDO('mysql:host=localhost;dbname=kimrah','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
} catch (Exception $e){ echo "DB connection failed\n"; exit(1); }

$log = __DIR__ . '/../analytics_debug.log';

try{
    $stmt = $pdo->prepare('SELECT id, code FROM tbl_coupons WHERE end_date IS NOT NULL AND end_date < NOW() AND status = 1');
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($rows) === 0) { echo "No coupons to expire.\n"; exit(0); }
    $ids = array_column($rows, 'id');
    $in = implode(',', array_fill(0,count($ids),'?'));
    $upd = $pdo->prepare("UPDATE tbl_coupons SET status = 0 WHERE id IN ($in)");
    $upd->execute($ids);
    $msg = date('c')." - Expired coupons: " . implode(',', $ids) . "\n";
    file_put_contents($log, $msg, FILE_APPEND);
    echo "Expired coupons: " . implode(',', $ids) . "\n";
} catch (Exception $e){ echo "Error: ".$e->getMessage()."\n"; }
