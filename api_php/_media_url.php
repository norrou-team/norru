<?php
/**
 * Adresse publique d'une photo produit, fiable quel que soit le format enregistré :
 *  - adresse complète d'un ancien poste (10.x, 192.168.x…) → servie depuis le serveur courant ;
 *  - « @shop » abîmé en « 40shop » par un ancien encodage → réparé ;
 *  - simple nom de fichier → on cherche SUR LE DISQUE le dossier qui le contient vraiment
 *    (photos de la boutique, uploads de l'app, uploads historiques) au lieu de supposer un dossier.
 */
if (defined('NOURU_MEDIA_URL')) return;
define('NOURU_MEDIA_URL', true);

function nouru_media_root(): string {
    return dirname(__DIR__, 3); // …/KIMRAH
}

function nouru_media_encode(string $rel): string {
    return implode('/', array_map(static fn($seg) => rawurlencode(preg_replace('/^[ +]40/', '@', rawurldecode($seg))), explode('/', ltrim($rel, '/'))));
}

/** Base web du projet (http://hôte/…/KIMRAH) déduite du script appelé. */
function nouru_web_base(): string {
    $script = trim((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $pos = strpos($script, '/nouru_/app/api_php/');
    $projectPath = $pos === false ? '' : rtrim(substr($script, 0, $pos), '/');
    $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') return $projectPath;
    $https = trim((string)($_SERVER['HTTPS'] ?? ''));
    return (($https !== '' && strtolower($https) !== 'off') ? 'https' : 'http') . '://' . $host . $projectPath;
}

function nouru_media_url(?string $value, ?string $shop, string $base): ?string {
    $value = trim((string)$value);
    if ($value === '') return null;
    $base = rtrim($base, '/');
    if (preg_match('#^data:#i', $value)) return $value;
    if (preg_match('#^https?://#i', $value)) {
        $host = (string)(parse_url($value, PHP_URL_HOST) ?: '');
        $path = (string)(parse_url($value, PHP_URL_PATH) ?: '');
        $private = $host === 'localhost' || preg_match('/^(10\.|127\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)/', $host);
        $marker = stripos($path, 'nouru_/app/') !== false ? stripos($path, 'nouru_/app/') : stripos($path, 'boutique/admin_fin/');
        if ($private && $marker !== false) return $base . '/' . nouru_media_encode(substr($path, $marker));
        return $value;
    }
    $rel = ltrim(str_replace(['\\', '../', '..\\'], ['/', '', ''], $value), '/');
    if (strpos($rel, '/') !== false) return $base . '/' . nouru_media_encode($rel);
    $root = nouru_media_root();
    $shopName = trim((string)$shop);
    $candidates = [];
    if ($shopName !== '') $candidates[] = 'nouru_/app/src/uploads/product_photos/' . $shopName . '/' . $rel;
    $candidates[] = 'boutique/admin_fin/assets/uploads/' . $rel;
    $candidates[] = 'nouru_/app/src/uploads/' . $rel;
    if ($shopName !== '') $candidates[] = 'boutique/admin_fin/assets/uploads/product_photos/' . $shopName . '/' . $rel;
    foreach ($candidates as $candidate) {
        if (is_file($root . '/' . $candidate)) return $base . '/' . nouru_media_encode($candidate);
    }
    return $base . '/' . nouru_media_encode($candidates[0]);
}
