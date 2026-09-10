<?php
// Simple test runner for coupon validation helpers
require_once __DIR__ . '/../inc/coupon_helpers.php';
try { $pdo = new PDO('mysql:host=localhost;dbname=kimrah','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]); }
catch (Exception $e){ echo "DB error\n"; exit(1); }

function assert_eq($a,$b,$msg){ if ($a !== $b) { echo "FAIL: $msg - got: ".var_export($a,true)." expected: ".var_export($b,true)."\n"; } else echo "OK: $msg\n"; }

// Test 1: end before start
$input = ['start_date'=>'2025-11-20 10:00:00','end_date'=>'2025-11-19 10:00:00','discount_type'=>'percentage','discount_value'=>10,'type'=>'code','code'=>'TST','boutique_id'=>1,'nom_boutique'=>''];
$r = validate_coupon_input($pdo,$input,['check_unique'=>false]);
assert_eq(count($r['errors'])>0,true,'end_date before start_date should error');

// Test 2: duration > 90 days
$input['start_date'] = '2025-01-01 00:00:00'; $input['end_date'] = '2025-07-01 00:00:00';
$r = validate_coupon_input($pdo,$input,['check_unique'=>false]);
assert_eq(count($r['errors'])>0,true,'duration > 90 days should error');

// Test 3: percentage > 80
$input = ['discount_type'=>'percentage','discount_value'=>90,'type'=>'code','code'=>'TST2','boutique_id'=>1,'nom_boutique'=>''];
$r = validate_coupon_input($pdo,$input,['check_unique'=>false]);
assert_eq(count($r['errors'])>0,true,'percentage >80 should error');

echo "Tests finished.\n";
