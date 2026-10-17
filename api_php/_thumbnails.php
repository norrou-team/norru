<?php
declare(strict_types=1);

/**
 * Miniatures automatiques des photos produits (640 px), dès l'envoi ou la publication d'une photo.
 *
 * Même convention que scripts/make_thumbnails.py : la miniature est rangée dans un dossier `_thumbs` à la racine
 * du dossier d'uploads, avec le même chemin relatif. L'app (ProductThumb) l'utilise et revient à l'original si
 * elle n'existe pas encore.
 *
 *  - avec l'extension GD (cas habituel d'un serveur) : miniature créée tout de suite, en PHP ;
 *  - sans GD (XAMPP de développement) : le script Python est lancé en arrière-plan pour ces seules photos ;
 *  - sinon : rien (l'original reste affiché), jamais d'erreur pour l'utilisateur.
 */

const NOURU_THUMB_MAX = 640;

/** Dossiers d'uploads concernés (chemins absolus, barres « / »). */
function nouru_thumb_roots(): array {
    $root = str_replace('\\', '/', dirname(__DIR__, 3)); // .../KIMRAH
    return [$root . '/nouru_/app/src/uploads', $root . '/boutique/admin_fin/assets/uploads'];
}

/** Chemin de la miniature d'un fichier d'upload, ou null s'il n'est pas dans un dossier d'uploads. */
function nouru_thumb_path(string $absPath): ?string {
    $path = str_replace('\\', '/', $absPath);
    if (strpos($path, '/_thumbs/') !== false) return null;
    foreach (nouru_thumb_roots() as $base) {
        if (stripos($path, $base . '/') === 0) return $base . '/_thumbs/' . substr($path, strlen($base) + 1);
    }
    return null;
}

/** Crée la miniature avec GD. Retourne true si une miniature à jour existe ensuite. */
function nouru_thumb_gd(string $src, string $dst): bool {
    if (is_file($dst) && filemtime($dst) >= filemtime($src)) return true;
    $info = @getimagesize($src);
    if (!$info) return false;
    [$w, $h, $type] = $info;
    $img = match ($type) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($src),
        IMAGETYPE_PNG => @imagecreatefrompng($src),
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($src) : false,
        default => false,
    };
    if (!$img) return false;
    // Orientation EXIF des photos de téléphone (sinon la miniature peut être couchée).
    if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($src);
        $angle = [3 => 180, 6 => -90, 8 => 90][(int)($exif['Orientation'] ?? 1)] ?? 0;
        if ($angle) { $rot = imagerotate($img, $angle, 0); if ($rot) { imagedestroy($img); $img = $rot; [$w, $h] = [imagesx($img), imagesy($img)]; } }
    }
    $scale = min(1, NOURU_THUMB_MAX / max($w, $h));
    $nw = max(1, (int)round($w * $scale));
    $nh = max(1, (int)round($h * $scale));
    $out = imagecreatetruecolor($nw, $nh);
    if ($type !== IMAGETYPE_JPEG) { imagealphablending($out, false); imagesavealpha($out, true); }
    imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
    @mkdir(dirname($dst), 0775, true);
    $ok = match ($type) {
        IMAGETYPE_JPEG => imagejpeg($out, $dst, 78),
        IMAGETYPE_PNG => imagepng($out, $dst, 7),
        IMAGETYPE_WEBP => function_exists('imagewebp') ? imagewebp($out, $dst, 78) : false,
        default => false,
    };
    imagedestroy($img);
    imagedestroy($out);
    return (bool)$ok;
}

/** Miniatures des fichiers donnés (chemins absolus). Ne lève jamais d'exception. */
function nouru_make_thumbnails(array $absPaths): void {
    $todo = [];
    foreach ($absPaths as $p) {
        $p = (string)$p;
        if ($p === '' || !is_file($p) || !preg_match('/\.(jpe?g|png|webp)$/i', $p)) continue;
        $dst = nouru_thumb_path($p);
        if ($dst !== null) $todo[$p] = $dst;
    }
    if (!$todo) return;
    try {
        if (extension_loaded('gd')) {
            foreach ($todo as $src => $dst) {
                if (!nouru_thumb_gd($src, $dst)) error_log('miniature non créée : ' . $src);
            }
            return;
        }
        // Sans GD : script Python du projet, en arrière-plan (la réponse à l'app n'attend pas).
        $appDir = dirname(__DIR__);
        $script = $appDir . '/scripts/make_thumbnails.py';
        $python = null;
        foreach ([$appDir . '/ai_services/.venv/Scripts/python.exe', $appDir . '/ai_services/.venv/bin/python'] as $candidate) {
            if (is_file($candidate)) { $python = $candidate; break; }
        }
        if ($python === null || !is_file($script)) return;
        $args = implode(' ', array_map('escapeshellarg', array_keys($todo)));
        $cmd = escapeshellarg($python) . ' ' . escapeshellarg($script) . ' --files ' . $args;
        if (DIRECTORY_SEPARATOR === '\\') {
            pclose(popen('start "" /B ' . $cmd . ' > NUL 2>&1', 'r'));
        } else {
            exec($cmd . ' > /dev/null 2>&1 &');
        }
    } catch (Throwable $e) {
        error_log('miniatures : ' . $e->getMessage());
    }
}
