<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/_security_bootstrap.php';
nouru_bootstrap_api('auth_refresh', 40, 60);
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Session-Id, X-Device-Id, X-Device-Name');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$raw = file_get_contents('php://input');
$json = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : [];
if (!is_array($json)) $json = [];
$_POST = array_merge($_POST ?: [], $json, ['action' => 'refresh_token']);

require_once dirname(__DIR__) . '/api_mobile_auth.php';
