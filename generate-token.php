<?php
require __DIR__ . '/vendor/autoload.php';

use Firebase\JWT\JWT;

$apiKey = "mykey";
$apiSecret = "my_super_long_secret_key_1234567890_ABCDEF";

$roomName = $_GET['room'] ?? 'room1';
$username = $_GET['user'] ?? 'john';

$payload = [
    'iss' => $apiKey,
    'sub' => $username,
    'exp' => time() + 3600,

    'video' => [
        'room' => $roomName,
        'roomJoin' => true,
        'canPublish' => true,
        'canSubscribe' => true
    ]
];

$jwt = JWT::encode($payload, $apiSecret, 'HS256');

header('Content-Type: application/json');
echo json_encode(['token' => $jwt]);