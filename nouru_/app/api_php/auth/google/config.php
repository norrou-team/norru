<?php

declare(strict_types=1);

require_once __DIR__ . '/_oauth_common.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$clientId = nouru_google_client_id();
$clientSecret = nouru_google_client_secret();

echo json_encode([
    'success' => true,
    'configured' => $clientId !== '' && $clientSecret !== '',
    'has_client_id' => $clientId !== '',
    'has_client_secret' => $clientSecret !== '',
    'callback_url' => nouru_google_callback_url(),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
