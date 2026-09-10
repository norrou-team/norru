<?php
// tools/test_track_event.php - simple tester for ajax_track_event.php
if ($argc < 2) {
    echo "Usage: php test_track_event.php <boutique_id>\n";
    exit(1);
}
$boutique = (int)$argv[1];
$payload = [
    'boutique_id' => $boutique,
    'event_type' => 'purchase',
    'event_value' => ['order_id'=>rand(1000,9999),'order_total'=>rand(10,500)],
    'cust_id' => 0,
    'session_id' => 'test-session-'.uniqid(),
    'user_agent' => 'test-agent',
];
$opts = [
    'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\n",
        'content' => json_encode($payload),
        'timeout' => 30
    ]
];
$context = stream_context_create($opts);
$url = 'http://localhost/EVANTO/KIMRAH/ajax_track_event.php';
echo "Posting to $url\n";
$res = file_get_contents($url, false, $context);
echo "Response:\n";
var_export($res);
