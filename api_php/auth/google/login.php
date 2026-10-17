<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/_oauth_common.php';

$clientId = nouru_google_client_id();
if ($clientId === '') {
    nouru_google_error_page('Client ID Google manquant. Configurez GOOGLE_OAUTH_CLIENT_ID ou EXPO_PUBLIC_GOOGLE_WEB_CLIENT_ID.', nouru_google_return_uri());
}

$state = nouru_google_state();
$nonce = nouru_google_state();
$returnUri = nouru_google_return_uri();
$deviceId = trim((string)($_GET['device_id'] ?? ''));
$deviceName = trim((string)($_GET['device_name'] ?? ''));
$_SESSION['nouru_google_oauth_state'] = $state;
$_SESSION['nouru_google_oauth_nonce'] = $nonce;
$_SESSION['nouru_google_return_uri'] = $returnUri;

$params = [
    'client_id' => $clientId,
    'redirect_uri' => nouru_google_callback_url(),
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $state,
    'nonce' => $nonce,
    'prompt' => 'select_account',
    'access_type' => 'offline',
    'include_granted_scopes' => 'true',
];

if (nouru_google_callback_uses_private_host()) {
    if ($deviceId !== '') $params['device_id'] = $deviceId;
    if ($deviceName !== '') $params['device_name'] = $deviceName;
}

nouru_google_redirect('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
