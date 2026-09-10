<?php
/**
 * upload_media.php
 * Upload d'un (ou plusieurs) fichier(s) média (image / vidéo) pour la
 * publication d'un produit. Retourne l'URL publique.
 *
 * Auth : session PHP (X-Session-Id ou cookie). Le fournisseur doit être connecté.
 *
 * Entrée (multipart/form-data) :
 *   - file        : un fichier unique  (champ "file")
 *   - files[]     : plusieurs fichiers (champ "files[]")
 *   - kind        : "image" | "video"  (optionnel, déduit du MIME)
 *   - boutique_id : (optionnel) pour ranger les médias par boutique
 *
 * Sortie JSON :
 *   { success: true, url: "https://.../uploads/...jpg" }                (single)
 *   { success: true, urls: ["...", "..."] }                              (multi)
 *   { success: false, error: 'unauthorized'|'no_file'|'invalid_type'|... }
 */
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? null;
if (is_string($sid)) {
    $sid = trim($sid);
    if ($sid !== '' && preg_match('/^[a-zA-Z0-9,-]{16,128}$/', $sid)) {
        session_id($sid);
    }
}
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/style/admin/inc/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'method_not_allowed']);
    exit;
}

$customer = $_SESSION['customer'] ?? null;
if (!$customer || empty($customer['cust_id'])) {
    echo json_encode(['success' => false, 'error' => 'unauthorized']);
    exit;
}

// --- Limites & types acceptés -------------------------------------------
$MAX_IMAGE = 8 * 1024 * 1024;    // 8 Mo
$MAX_VIDEO = 80 * 1024 * 1024;   // 80 Mo

$IMAGE_MIMES = [
    'image/jpeg' => 'jpg',
    'image/jpg'  => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
    'image/heic' => 'heic',
    'image/heif' => 'heif',
];
$VIDEO_MIMES = [
    'video/mp4'       => 'mp4',
    'video/quicktime' => 'mov',
    'video/x-m4v'     => 'm4v',
    'video/webm'      => 'webm',
    'video/3gpp'      => '3gp',
];

$boutique_id = isset($_POST['boutique_id']) ? (int)$_POST['boutique_id'] : 0;
$kindHint    = isset($_POST['kind']) ? strtolower((string)$_POST['kind']) : '';

// --- Préparation dossier -------------------------------------------------
$baseDir = __DIR__ . '/uploads/products';
if ($boutique_id > 0) {
    $baseDir .= '/b' . $boutique_id;
}
$dateDir = date('Y/m');
$targetDir = $baseDir . '/' . $dateDir;
if (!is_dir($targetDir) && !@mkdir($targetDir, 0775, true)) {
    echo json_encode(['success' => false, 'error' => 'mkdir_failed']);
    exit;
}

// --- Construire URL publique de base ------------------------------------
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$publicBase = $scheme . '://' . $host . $scriptDir . '/uploads/products'
            . ($boutique_id > 0 ? ('/b' . $boutique_id) : '')
            . '/' . $dateDir;

// --- Helper d'enregistrement d'un fichier -------------------------------
$saveOne = function (array $f) use ($IMAGE_MIMES, $VIDEO_MIMES, $MAX_IMAGE, $MAX_VIDEO, $kindHint, $targetDir, $publicBase) {
    if (!isset($f['error']) || $f['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'upload_error_' . ($f['error'] ?? 'unknown')];
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        return ['ok' => false, 'error' => 'not_uploaded_file'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = strtolower((string)$finfo->file($f['tmp_name']));
    $size  = (int)($f['size'] ?? 0);

    $ext = null;
    $kind = null;
    if (isset($IMAGE_MIMES[$mime])) {
        $ext = $IMAGE_MIMES[$mime];
        $kind = 'image';
        if ($size > $MAX_IMAGE) return ['ok' => false, 'error' => 'image_too_large'];
    } elseif (isset($VIDEO_MIMES[$mime])) {
        $ext = $VIDEO_MIMES[$mime];
        $kind = 'video';
        if ($size > $MAX_VIDEO) return ['ok' => false, 'error' => 'video_too_large'];
    } else {
        return ['ok' => false, 'error' => 'invalid_type', 'detail' => $mime];
    }

    if ($kindHint && $kindHint !== $kind) {
        return ['ok' => false, 'error' => 'kind_mismatch', 'detail' => "$kindHint vs $kind"];
    }

    $rand = bin2hex(random_bytes(8));
    $fname = $kind . '_' . time() . '_' . $rand . '.' . $ext;
    $destPath = $targetDir . '/' . $fname;
    if (!@move_uploaded_file($f['tmp_name'], $destPath)) {
        return ['ok' => false, 'error' => 'move_failed'];
    }
    @chmod($destPath, 0644);

    return [
        'ok'   => true,
        'url'  => $publicBase . '/' . $fname,
        'kind' => $kind,
        'mime' => $mime,
        'size' => $size,
    ];
};

// --- Traitement ----------------------------------------------------------
try {
    // Cas multi: champ "files[]"
    if (!empty($_FILES['files']) && is_array($_FILES['files']['name'])) {
        $urls = [];
        $errors = [];
        $count = count($_FILES['files']['name']);
        for ($i = 0; $i < $count; $i++) {
            $one = [
                'name'     => $_FILES['files']['name'][$i]     ?? '',
                'type'     => $_FILES['files']['type'][$i]     ?? '',
                'tmp_name' => $_FILES['files']['tmp_name'][$i] ?? '',
                'error'    => $_FILES['files']['error'][$i]    ?? UPLOAD_ERR_NO_FILE,
                'size'     => $_FILES['files']['size'][$i]     ?? 0,
            ];
            $r = $saveOne($one);
            if ($r['ok']) $urls[] = $r['url'];
            else $errors[] = $r;
        }
        echo json_encode([
            'success' => count($urls) > 0,
            'urls'    => $urls,
            'errors'  => $errors,
        ]);
        exit;
    }

    // Cas mono: champ "file"
    if (!empty($_FILES['file']) && !empty($_FILES['file']['tmp_name'])) {
        $r = $saveOne($_FILES['file']);
        if (!$r['ok']) {
            echo json_encode(['success' => false] + $r);
            exit;
        }
        echo json_encode([
            'success' => true,
            'url'     => $r['url'],
            'kind'    => $r['kind'],
            'mime'    => $r['mime'],
            'size'    => $r['size'],
        ]);
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'no_file']);
} catch (Throwable $e) {
    error_log('upload_media error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'server_error']);
}
