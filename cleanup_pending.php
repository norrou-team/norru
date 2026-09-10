<?php
// cleanup_pending.php
// CLI script: restore stock and remove orders/payments where payment_status='Pending' older than 24 hours.
// Usage (Windows Task Scheduler): C:\xampp\php\php.exe c:\xampp\htdocs\EVANTO\KIMRAH\cleanup_pending.php

// change working dir if needed
chdir(__DIR__);

require_once __DIR__ . '/style/admin/inc/config.php';

$lockFile = __DIR__ . '/tmp/cleanup_pending.lock';
$lockFp = fopen($lockFile, 'c');
if (!$lockFp) {
    // cannot open lock file
    exit(1);
}
if (!flock($lockFp, LOCK_EX | LOCK_NB)) {
    // another instance running
    fclose($lockFp);
    exit(0);
}

$logFile = __DIR__ . '/tmp/cleanup_pending.log';
function logMsg($msg) {
    global $logFile;
    $ts = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$ts] $msg\n", FILE_APPEND);
}

try {
    $current_date_time = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare("SELECT * FROM tbl_payment WHERE payment_status = ?");
    $stmt->execute(['Pending']);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($payments as $p) {
        $ts1 = strtotime($p['payment_date']);
        $ts2 = strtotime($current_date_time);
        $diff = $ts2 - $ts1;
        $hours = $diff / 3600.0;
        if ($hours > 24) {
            // Restore stock for each order line
            $stmt1 = $pdo->prepare("SELECT * FROM tbl_order WHERE payment_id = ?");
            $stmt1->execute([$p['payment_id']]);
            $orderLines = $stmt1->fetchAll(PDO::FETCH_ASSOC);
            foreach ($orderLines as $ol) {
                $stmt2 = $pdo->prepare("SELECT p_qty FROM tbl_product WHERE p_id = ?");
                $stmt2->execute([$ol['product_id']]);
                $row = $stmt2->fetch(PDO::FETCH_ASSOC);
                $p_qty = (int)($row['p_qty'] ?? 0);
                $final = $p_qty + (int)$ol['quantity'];
                $stmtUp = $pdo->prepare("UPDATE tbl_product SET p_qty = ? WHERE p_id = ?");
                $stmtUp->execute([$final, $ol['product_id']]);
            }
            // delete order lines and payment
            $stmtDel1 = $pdo->prepare("DELETE FROM tbl_order WHERE payment_id = ?");
            $stmtDel1->execute([$p['payment_id']]);
            $stmtDel2 = $pdo->prepare("DELETE FROM tbl_payment WHERE id = ?");
            $stmtDel2->execute([$p['id']]);

            logMsg("Cleaned pending payment id=" . ($p['id'] ?? 'NULL') . " payment_id=" . ($p['payment_id'] ?? 'NULL'));
        }
    }
} catch (Exception $e) {
    logMsg('ERROR: ' . $e->getMessage());
}

// release lock
flock($lockFp, LOCK_UN);
fclose($lockFp);

exit(0);
