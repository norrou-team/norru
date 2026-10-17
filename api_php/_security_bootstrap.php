<?php
declare(strict_types=1);

function nouru_load_env_once(): void {
    static $done = false;
    if ($done) return;
    $done = true;
    $paths = [dirname(__DIR__) . '/.env', dirname(__DIR__, 2) . '/.env', dirname(__DIR__, 4) . '/.env'];
    foreach ($paths as $path) {
        if (!is_file($path) || !is_readable($path)) continue;
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            if ($value !== '' && (($value[0] === '"' && substr($value, -1) === '"') || ($value[0] === "'" && substr($value, -1) === "'"))) {
                $value = substr($value, 1, -1);
            }
            if ($key !== '' && getenv($key) === false) putenv($key . '=' . $value);
        }
    }
}

function nouru_env(string $key, string $default = ''): string {
    nouru_load_env_once();
    $value = getenv($key);
    return is_string($value) && $value !== '' ? trim($value) : $default;
}

function nouru_is_production(): bool {
    $env = strtolower(nouru_env('EXPO_PUBLIC_APP_ENV', nouru_env('APP_ENV', 'development')));
    return in_array($env, ['production', 'prod'], true);
}

function nouru_normalize_origin(string $origin): string {
    $parts = parse_url(trim($origin));
    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    $host = strtolower((string)($parts['host'] ?? ''));
    $port = isset($parts['port']) ? ':' . (int)$parts['port'] : '';
    if (!in_array($scheme, ['http', 'https'], true) || $host === '') return '';
    return $scheme . '://' . $host . $port;
}

function nouru_is_private_development_host(string $host): bool {
    $normalized = strtolower(trim($host, '[]'));
    if (in_array($normalized, ['localhost', '127.0.0.1', '::1'], true)) return true;
    return filter_var($normalized, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false
        && filter_var($normalized, FILTER_VALIDATE_IP) !== false;
}

function nouru_is_allowed_origin(string $origin): bool {
    $normalizedOrigin = nouru_normalize_origin($origin);
    if ($normalizedOrigin === '') return false;
    $allowed = array_values(array_filter(array_map(
        'nouru_normalize_origin',
        preg_split('/\s*,\s*/', nouru_env('NOURU_ALLOWED_ORIGINS')) ?: []
    )));
    if (in_array($normalizedOrigin, $allowed, true)) return true;
    if (nouru_is_production()) return false;

    $host = (string)(parse_url($normalizedOrigin, PHP_URL_HOST) ?? '');
    return nouru_is_private_development_host($host);
}

function nouru_allowed_origin(): string {
    $origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
    return nouru_is_allowed_origin($origin) ? nouru_normalize_origin($origin) : 'null';
}

function nouru_apply_api_cors(string $methods = 'GET, POST, OPTIONS', string $headers = 'Content-Type, Authorization, X-Session-Id, X-Device-Id, X-Device-Name, X-Nouru-Signature, Flutterwave-Signature, Verif-Hash'): void {
    nouru_load_env_once();
    header('Access-Control-Allow-Origin: ' . nouru_allowed_origin());
    header('Vary: Origin');
    header('Access-Control-Allow-Headers: ' . $headers);
    header('Access-Control-Allow-Methods: ' . $methods);
}

function nouru_apply_security_headers(): void {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(self)');
    if (nouru_is_production()) header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https: http:; media-src 'self' data: https: http:; connect-src 'self' https: http: ws: wss:; frame-ancestors 'self'");
}

function nouru_rate_limit(string $bucket = 'api', int $max = 120, int $windowSeconds = 60): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') return;
    $ip = trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'local'))[0]);
    $identity = hash('sha256', $bucket . '|' . $ip . '|' . (string)($_SERVER['HTTP_X_DEVICE_ID'] ?? '') . '|' . date('YmdHi', (int)(floor(time() / $windowSeconds) * $windowSeconds)));
    $dir = dirname(__DIR__) . '/storage/rate_limit';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $file = $dir . '/' . $identity . '.json';
    $now = time();
    $payload = ['count' => 0, 'reset' => $now + $windowSeconds];
    $fh = @fopen($file, 'c+');
    if (!$fh) return;
    try {
        flock($fh, LOCK_EX);
        $raw = stream_get_contents($fh);
        $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        if (is_array($decoded) && (int)($decoded['reset'] ?? 0) > $now) $payload = $decoded;
        $payload['count'] = (int)($payload['count'] ?? 0) + 1;
        if ($payload['count'] > $max) {
            http_response_code(429);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => 'rate_limited', 'message' => 'Trop de requetes. Veuillez patienter quelques instants.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($payload));
    } finally {
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

function nouru_bootstrap_api(string $bucket = 'api', int $max = 120, int $windowSeconds = 60): void {
    nouru_apply_api_cors();
    nouru_apply_security_headers();
    header('Content-Type: application/json; charset=utf-8');
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
    nouru_rate_limit($bucket, $max, $windowSeconds);
}

function nouru_public_error(Throwable $e, string $fallback = 'server_error'): string {
    if (!nouru_is_production() && nouru_env('EXPO_PUBLIC_DEBUG_MODE') === 'true') {
        return $e->getMessage() ?: $fallback;
    }
    return $fallback;
}

/**
 * Compression gzip des réponses JSON (Apache n'a pas mod_deflate ici) : 70 à 90 % d'octets en moins,
 * décisif sur les connexions mobiles lentes. L'app (OkHttp / NSURLSession) envoie « Accept-Encoding: gzip »
 * et décompresse d'elle-même. Exclu : ligne de commande, fichiers binaires qui fixent leur Content-Length.
 */
function nouru_enable_response_compression(): void {
    if (PHP_SAPI === 'cli' || headers_sent() || !extension_loaded('zlib')) return;
    if (filter_var(ini_get('zlib.output_compression'), FILTER_VALIDATE_BOOLEAN)) return;
    if (stripos((string)($_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''), 'gzip') === false) return;
    $script = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    if (in_array($script, ['api_invoice_pdf.php', 'upload_media.php'], true)) return;
    static $started = false;
    if ($started) return;
    $started = true;
    ob_start('ob_gzhandler');
}
nouru_enable_response_compression();
