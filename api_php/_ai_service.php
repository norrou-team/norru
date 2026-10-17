<?php
/**
 * Service IA Python (recherche par photo, embeddings) : vérification et démarrage automatique.
 *
 * Le service tourne sur 127.0.0.1 uniquement. S'il est arrêté (redémarrage du poste, fermeture d'une session),
 * le serveur PHP le relance lui-même via ai_services/start-ai.ps1 (une tentative au plus toutes les 2 minutes,
 * verrou fichier), au lieu d'afficher « lancez le service IA » à l'utilisateur.
 */
if (defined('NOURU_AI_SERVICE')) return;
define('NOURU_AI_SERVICE', true);

function nouru_ai_config(): array {
    static $cfg = null;
    if ($cfg !== null) return $cfg;
    $env = [];
    $file = dirname(__DIR__) . '/ai_services/.env';
    if (is_file($file)) {
        foreach (file($file, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
            [$k, $v] = array_map('trim', explode('=', $line, 2));
            if ($k !== '') $env[$k] = trim($v, "\"'");
        }
    }
    return $cfg = [
        'host' => getenv('NOURU_API_HOST') ?: ($env['NOURU_API_HOST'] ?? '127.0.0.1'),
        'port' => (int)(getenv('NOURU_API_PORT') ?: ($env['NOURU_API_PORT'] ?? '8088')),
        'token' => getenv('NOURU_API_TOKEN') ?: ($env['NOURU_API_TOKEN'] ?? ''),
    ];
}

/** Le service répond-il ? (délai court : ne ralentit jamais une page). */
function nouru_ai_healthy(int $timeoutMs = 600): bool {
    $c = nouru_ai_config();
    $ch = curl_init("http://{$c['host']}:{$c['port']}/health");
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT_MS => min(400, $timeoutMs), CURLOPT_TIMEOUT_MS => $timeoutMs]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $raw !== false && $code === 200 && strpos((string)$raw, '"ok":true') !== false;
}

/**
 * Lance le service s'il est arrêté. Retourne 'running', 'starting' (lancement demandé ou en cours) ou 'unavailable'.
 * Non bloquant : le démarrage (chargement du modèle) prend 15 à 60 secondes.
 */
function nouru_ai_ensure_running(): string {
    if (nouru_ai_healthy()) return 'running';
    $script = dirname(__DIR__) . '/ai_services/start-ai.ps1';
    if (stripos(PHP_OS, 'WIN') !== 0 || !is_file($script)) return 'unavailable';
    $lock = __DIR__ . '/cache/ai_service_start.lock';
    if (!is_dir(dirname($lock))) @mkdir(dirname($lock), 0775, true);
    if (is_file($lock) && time() - (int)@filemtime($lock) < 120) return 'starting';
    @touch($lock);
    // Processus détaché : la requête HTTP n'attend pas et le service survit à la fin du script.
    $cmd = 'start "" /B powershell.exe -NoProfile -WindowStyle Hidden -ExecutionPolicy Bypass -File "' . str_replace('/', '\\', $script) . '"';
    $h = @popen($cmd, 'r');
    if ($h === false) return 'unavailable';
    @pclose($h);
    error_log('nouru_ai_ensure_running: démarrage du service IA demandé');
    return 'starting';
}

/** Attend que le service réponde (au plus $seconds), en le lançant si besoin. */
function nouru_ai_wait_until_ready(int $seconds = 20): bool {
    if (nouru_ai_ensure_running() === 'running') return true;
    $deadline = microtime(true) + $seconds;
    while (microtime(true) < $deadline) {
        usleep(1000000);
        if (nouru_ai_healthy(800)) return true;
    }
    return false;
}

/** Réveil discret depuis l'accueil : au plus une vérification par minute. */
function nouru_ai_warmup(): void {
    $stamp = __DIR__ . '/cache/ai_service_check.stamp';
    if (is_file($stamp) && time() - (int)@filemtime($stamp) < 60) return;
    @touch($stamp);
    nouru_ai_ensure_running();
}

/**
 * Produits proches d'un produit selon le service Python (image + texte, corrigé des « produits aimants »).
 * Retourne [product_id => ['score' => float, 'image' => ?float, 'text' => ?float]].
 * Cache fichier 15 min ; délai court (≤ 700 ms) et aucun démarrage bloquant : sans service, tableau vide
 * et la fiche produit garde le classement PHP habituel.
 */
function nouru_ai_related(int $productId, int $topK = 40): array {
    if ($productId <= 0 || defined('NOURU_NO_AI_SERVICE')) return [];
    $dir = __DIR__ . '/cache/related';
    $file = $dir . '/' . $productId . '.json';
    if (is_file($file) && time() - (int)@filemtime($file) < 900) {
        $cached = json_decode((string)@file_get_contents($file), true);
        if (is_array($cached)) return $cached;
    }
    $c = nouru_ai_config();
    $ch = curl_init("http://{$c['host']}:{$c['port']}/related/{$productId}?top_k=" . max(1, min(100, $topK)));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT_MS => 250,
        CURLOPT_TIMEOUT_MS => 700,
        CURLOPT_HTTPHEADER => $c['token'] !== '' ? ['X-Api-Token: ' . $c['token']] : [],
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false || $code !== 200) {
        // Service arrêté : relance en arrière-plan (au plus une vérification par minute), réponse immédiate.
        if ($raw === false) nouru_ai_warmup();
        return [];
    }
    $out = [];
    foreach ((json_decode((string)$raw, true)['results'] ?? []) as $r) {
        $pid = (int)($r['product_id'] ?? 0);
        if ($pid <= 0) continue;
        $out[$pid] = [
            'score' => (float)($r['score'] ?? 0),
            'image' => isset($r['image']) ? (float)$r['image'] : null,
            'text' => isset($r['text']) ? (float)$r['text'] : null,
        ];
    }
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    @file_put_contents($file, json_encode($out), LOCK_EX);
    return $out;
}
