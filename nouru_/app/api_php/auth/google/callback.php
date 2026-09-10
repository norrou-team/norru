<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/_oauth_common.php';

$returnUri = nouru_google_return_uri();

if (!empty($_GET['error'])) {
    nouru_google_error_page('Google a annulé ou refusé la demande: ' . (string)$_GET['error'], $returnUri);
}

$code = trim((string)($_GET['code'] ?? ''));
$state = trim((string)($_GET['state'] ?? ''));
$expectedState = trim((string)($_SESSION['nouru_google_oauth_state'] ?? ''));
if ($code === '' || $state === '' || $expectedState === '' || !hash_equals($expectedState, $state)) {
    nouru_google_error_page('Etat OAuth invalide. Veuillez recommencer la connexion Google.', $returnUri);
}

$clientId = nouru_google_client_id();
$clientSecret = nouru_google_client_secret();
if ($clientId === '' || $clientSecret === '') {
    nouru_google_error_page('Configuration Google OAuth incomplète côté serveur.', $returnUri);
}

$tokenExchange = nouru_google_http_post('https://oauth2.googleapis.com/token', [
    'code' => $code,
    'client_id' => $clientId,
    'client_secret' => $clientSecret,
    'redirect_uri' => nouru_google_callback_url(),
    'grant_type' => 'authorization_code',
]);

$tokenJson = json_decode($tokenExchange['raw'], true);
if (!is_array($tokenJson) || empty($tokenJson['access_token'])) {
    nouru_google_error_page('Google n a pas retourné de jeton valide.', $returnUri);
}

$accessToken = (string)$tokenJson['access_token'];
$idToken = (string)($tokenJson['id_token'] ?? '');
$userinfo = nouru_google_http_get_json('https://www.googleapis.com/oauth2/v3/userinfo', ['Authorization: Bearer ' . $accessToken]);
if ((!$userinfo || empty($userinfo['sub'])) && $idToken !== '') {
    $userinfo = nouru_google_http_get_json('https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($idToken));
}
if (!$userinfo || empty($userinfo['sub'])) {
    nouru_google_error_page('Impossible de récupérer le profil Google.', $returnUri);
}

$login = nouru_google_social_login([
    'provider_token' => $accessToken,
    'provider_user_id' => (string)$userinfo['sub'],
    'email' => (string)($userinfo['email'] ?? ''),
    'name' => (string)($userinfo['name'] ?? trim((string)($userinfo['given_name'] ?? '') . ' ' . (string)($userinfo['family_name'] ?? ''))),
    'first_name' => (string)($userinfo['given_name'] ?? ''),
    'last_name' => (string)($userinfo['family_name'] ?? ''),
    'photo' => (string)($userinfo['picture'] ?? ''),
    'email_verified' => !empty($userinfo['email_verified']),
]);

if (empty($login['success'])) {
    nouru_google_error_page((string)($login['error'] ?? 'Connexion NOURU impossible après validation Google.'), $returnUri);
}

unset($_SESSION['nouru_google_oauth_state'], $_SESSION['nouru_google_oauth_nonce']);
nouru_google_render_bridge([
    'oauth_status' => 'success',
    'session_id' => (string)($login['session_id'] ?? ''),
    'jwt' => (string)($login['jwt'] ?? ''),
    'access_token' => (string)($login['accessToken'] ?? $login['jwt'] ?? ''),
    'refresh_token' => (string)($login['refreshToken'] ?? ''),
    'expires_in' => (string)($login['expiresIn'] ?? '900'),
    'provider' => 'google',
    'user_id' => (string)($login['user']['id'] ?? ''),
    'email' => (string)($login['user']['email'] ?? ''),
    'name' => (string)($login['user']['name'] ?? ''),
    'photo' => (string)($login['user']['photo'] ?? ''),
    'user' => $login['user'] ?? null,
], $returnUri);
