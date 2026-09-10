<?php
// Script to add unique constraint + index for coupons. Run from CLI: php add_coupon_constraints.php
try {
    $pdo = new PDO('mysql:host=localhost;dbname=kimrah','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
} catch (Exception $e){ echo "DB connection failed\n"; exit(1); }

echo "Ensuring unique index uq_coupon_code_boutique exists...\n";
try{
    $stmt = $pdo->query("SHOW INDEX FROM tbl_coupons WHERE Key_name = 'uq_coupon_code_boutique'");
    $exists = $stmt->fetch();
    if ($exists) { echo "Index already exists.\n"; }
    else {
        // Add index (prefix for utf8mb4 compatibility)
        $pdo->exec("ALTER TABLE tbl_coupons ADD UNIQUE INDEX uq_coupon_code_boutique (boutique_id, code(191))");
        echo "Added unique index.\n";
    }
} catch (Exception $e){ echo "Error adding index: ".$e->getMessage()."\n"; }

// Add created_at index to speed monthly queries
try{
    $stmt = $pdo->query("SHOW INDEX FROM tbl_coupons WHERE Column_name = 'created_at'");
    $exists = $stmt->fetch();
    if ($exists) { echo "created_at index exists.\n"; }
    else { $pdo->exec("ALTER TABLE tbl_coupons ADD INDEX idx_coupons_created_at (created_at)"); echo "Added created_at index.\n"; }
} catch (Exception $e){ echo "Error adding created_at index: ".$e->getMessage()."\n"; }

echo "Done.\n";
