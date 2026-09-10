<?php
// test_coupon_preview.php
// Usage (from project root or anywhere with PHP CLI):
// php boutique/admin_fin/test_coupon_preview.php
// Or run from browser: http://localhost/EVANTO/KIMRAH/boutique/admin_fin/test_coupon_preview.php

function call_post($url, $data) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $res = curl_exec($ch);
    $err = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['http_code' => $code, 'error' => $err, 'body' => $res];
}

function call_get($url) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $res = curl_exec($ch);
    $err = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['http_code' => $code, 'error' => $err, 'body' => $res];
}

// Adjust host/path for your local setup if needed
$base = 'http://localhost/EVANTO/KIMRAH/boutique/admin_fin';

// Test parameters (change to match your boutique id and an existing coupon)
$boutique_id = isset($argv[1]) ? (int)$argv[1] : 1; // default boutique id 1
$test_coupon = isset($argv[2]) ? $argv[2] : 'WELCOME10';
$test_subtotal = isset($argv[3]) ? $argv[3] : '120.00';

echo "Testing boutique_id={$boutique_id}, coupon={$test_coupon}, subtotal={$test_subtotal}\n\n";

// Call coupon stats
echo "1) Fetching coupon stats...\n";
$statsUrl = $base . '/ajax_coupon_stats.php?boutique_id=' . urlencode($boutique_id);
$stats = call_get($statsUrl);
if ($stats['error']) {
    echo "Network error fetching stats: " . $stats['error'] . "\n";
} else {
    echo "HTTP {$stats['http_code']}\n";
    echo $stats['body'] . "\n\n";
}

// Call preview coupon
echo "2) Preview coupon...\n";
$previewUrl = $base . '/ajax_preview_coupon.php';
$post = [
    'coupon_code' => $test_coupon,
    'boutique_id' => $boutique_id,
    'subtotal' => $test_subtotal
];
$preview = call_post($previewUrl, $post);
if ($preview['error']) {
    echo "Network error preview: " . $preview['error'] . "\n";
} else {
    echo "HTTP {$preview['http_code']}\n";
    echo $preview['body'] . "\n\n";
}

// Helpful copy-paste curl commands as alternative
echo "\nIf you prefer curl directly from PowerShell, run:\n";
echo "curl -X GET '" . $statsUrl . "' -v\n";
echo "curl -X POST '" . $previewUrl . "' -d 'coupon_code=" . urlencode($test_coupon) . "' -d 'boutique_id=" . urlencode($boutique_id) . "' -d 'subtotal=" . urlencode($test_subtotal) . "' -v\n";

?>