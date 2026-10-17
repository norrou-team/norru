<?php

declare(strict_types=1);

function nouru_oauth_env(string $key, string $default = ''): string {
    static $env = null;
    if ($env === null) {
        $env = [];
        foreach ([dirname(__DIR__, 3) . '/.env', dirname(__DIR__, 6) . '/.env'] as $file) {
            if (!is_file($file)) continue;
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
                [$k, $v] = explode('=', $line, 2);
                $env[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
            }
        }
    }
    $value = getenv($key);
    if (is_string($value) && trim($value) !== '') return trim($value);
    return trim((string)($env[$key] ?? $default));
}

function nouru_oauth_scheme(): string {
    return (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
}

function nouru_oauth_base(): string {
    return nouru_oauth_scheme() . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

function nouru_google_callback_url(): string {
    $configured = rtrim(nouru_oauth_env('NOURU_GOOGLE_CALLBACK_URL'), '/');
    if ($configured !== '') return $configured;
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $dir = preg_replace('#/api_php/auth/google/[^/]+$#', '', $script);
    return nouru_oauth_base() . $dir . '/api_php/auth/google/callback.php';
}

function nouru_google_callback_host(): string {
    $host = (string)(parse_url(nouru_google_callback_url(), PHP_URL_HOST) ?? '');
    return trim($host);
}

function nouru_google_is_private_host(string $host): bool {
    $host = trim($host);
    if ($host === '' || strtolower($host) === 'localhost') return true;
    if (!filter_var($host, FILTER_VALIDATE_IP)) return false;
    if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
        return false;
    }
    return true;
}

function nouru_google_callback_uses_private_host(): bool {
    return nouru_google_is_private_host(nouru_google_callback_host());
}

function nouru_google_client_id(): string {
    return nouru_oauth_env('GOOGLE_OAUTH_CLIENT_ID', nouru_oauth_env('EXPO_PUBLIC_GOOGLE_WEB_CLIENT_ID', nouru_oauth_env('EXPO_PUBLIC_GOOGLE_CLIENT_ID')));
}

function nouru_google_client_secret(): string {
    return nouru_oauth_env('GOOGLE_OAUTH_CLIENT_SECRET');
}

function nouru_google_return_uri(): string {
    $returnUri = trim((string)($_GET['return_uri'] ?? $_POST['return_uri'] ?? $_SESSION['nouru_google_return_uri'] ?? ''));
    if ($returnUri === '') return 'nouru://oauth/google';
    if (preg_match('#^nouru://#i', $returnUri)) return $returnUri;
    if (preg_match('#^https?://#i', $returnUri)) return $returnUri;
    return 'nouru://oauth/google';
}

function nouru_google_state(): string {
    return bin2hex(random_bytes(24));
}

function nouru_google_redirect(string $url): never {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Location: ' . $url);
    exit;
}

function nouru_google_error_page(string $message, ?string $returnUri = null): never {
    $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    $safeReturn = $returnUri ? htmlspecialchars($returnUri, ENT_QUOTES, 'UTF-8') : '';
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>NOURU Auth</title><style>body{margin:0;background:#070b14;color:#fff;font-family:system-ui;display:grid;place-items:center;min-height:100vh;padding:24px}main{width:min(480px,100%);background:rgba(17,24,39,.96);border:1px solid rgba(255,255,255,.08);border-radius:24px;padding:24px;box-shadow:0 30px 80px rgba(0,0,0,.45)}h1{margin:0 0 12px;font-size:24px}p{color:#cbd5e1;line-height:1.55}a{display:inline-flex;margin-top:18px;padding:12px 16px;border-radius:14px;background:#4285F4;color:#fff;text-decoration:none;font-weight:800}</style></head><body><main><h1>Connexion Google impossible</h1><p>' . $safeMessage . '</p>' . ($safeReturn !== '' ? '<a href="' . $safeReturn . '">Retourner à NOURU</a>' : '') . '</main></body></html>';
    exit;
}

function nouru_google_http_post(string $url, array $payload): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        CURLOPT_POSTFIELDS => http_build_query($payload),
    ]);
    $raw = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    return ['status' => $status, 'raw' => is_string($raw) ? $raw : '', 'error' => $error];
}

function nouru_google_http_get_json(string $url, array $headers = []): ?array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => $headers,
    ]);
    $raw = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if (!is_string($raw) || $status < 200 || $status >= 300) return null;
    $json = json_decode($raw, true);
    return is_array($json) ? $json : null;
}

function nouru_google_social_login(array $profile): array {
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $apiPath = preg_replace('#/api_php/auth/google/[^/]+$#', '/api_php/api_mobile_auth.php', $script);
    $url = nouru_oauth_base() . $apiPath;
    $payload = [
        'action' => 'social_login',
        'provider' => 'google',
        'provider_token' => (string)($profile['provider_token'] ?? ''),
        'provider_user_id' => (string)($profile['provider_user_id'] ?? ''),
        'email' => (string)($profile['email'] ?? ''),
        'name' => (string)($profile['name'] ?? ''),
        'first_name' => (string)($profile['first_name'] ?? ''),
        'last_name' => (string)($profile['last_name'] ?? ''),
        'photo' => (string)($profile['photo'] ?? ''),
        'email_verified' => !empty($profile['email_verified']) ? '1' : '0',
    ];
    $result = nouru_google_http_post($url, $payload);
    if ($result['status'] < 200 || $result['status'] >= 300) {
        return ['success' => false, 'error' => $result['error'] ?: ('api_mobile_auth HTTP ' . $result['status'])];
    }
    $json = json_decode($result['raw'], true);
    return is_array($json) ? $json : ['success' => false, 'error' => 'Réponse OAuth locale invalide.'];
}

function nouru_google_render_bridge(array $payload, string $returnUri): never {
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>NOURU Auth</title><style>body{margin:0;background:#070b14;color:#fff;font-family:system-ui;display:grid;place-items:center;min-height:100vh;padding:24px}main{width:min(460px,100%);background:rgba(17,24,39,.96);border:1px solid rgba(255,255,255,.08);border-radius:24px;padding:24px;text-align:center}h1{margin:0 0 12px;font-size:24px}.spinner{width:38px;height:38px;margin:18px auto;border-radius:999px;border:3px solid rgba(255,255,255,.12);border-top-color:#4285F4;animation:s .8s linear infinite}@keyframes s{to{transform:rotate(360deg)}}p{color:#cbd5e1;line-height:1.55}</style></head><body><main><h1>Connexion Google securisee</h1><div class="spinner"></div><p>Connexion terminee. Nous vous reconnectons a NOURU...</p></main><script>const payload=' . $json . '; const target=' . json_encode($returnUri, JSON_UNESCAPED_SLASHES) . '; try{ if(window.opener && typeof window.opener.postMessage==="function"){ window.opener.postMessage({ source:"nouru-google-oauth", payload }, "*"); window.close(); } }catch(e){} const params=new URLSearchParams(); params.set("payload", JSON.stringify(payload)); if(target){ window.location.replace(target + (target.includes("?") ? "&" : "?") + params.toString()); }</script></body></html>';
    exit;
}
