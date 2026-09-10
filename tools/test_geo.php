<?php
// Simple test script for geo_lookup
require __DIR__ . '/../ip_geo_lookup.php';
$ips = ['127.0.0.1', '1.1.1.1', '127.0.0.1', '8.8.8.8'];
foreach ($ips as $ip) {
    $r = geo_lookup($ip);
    echo "IP: $ip\n";
    echo "Result: " . print_r($r, true) . "\n";
}
