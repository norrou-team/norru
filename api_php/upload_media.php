<?php
/**
 * api/endpoints/php/upload_media.php
 * Upload images/vidéo pour publication produit. Retourne l'URL publique.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('upload_media');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Session-Id, X-Device-Id, X-Device-Name');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }

$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? null;
if (is_string($sid)) {
    $sid = trim($sid);
    if ($sid !== '' && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid)) session_id($sid);
}
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_product_ai_studio.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success'=>false,'error'=>'method_not_allowed']); exit; }

$customer = $_SESSION['customer'] ?? null;
if (!$customer || empty($customer['cust_id'])) {
    echo json_encode(['success' => false, 'error' => 'unauthorized']); exit;
}

$MAX_IMAGE = 8 * 1024 * 1024;
$MAX_VIDEO = 80 * 1024 * 1024;
$IMAGE_MIMES = [
    'image/jpeg'=>'jpg','image/jpg'=>'jpg','image/png'=>'png','image/webp'=>'webp',
    'image/gif'=>'gif','image/heic'=>'heic','image/heif'=>'heif',
];
$VIDEO_MIMES = [
    'video/mp4'=>'mp4','video/quicktime'=>'mov','video/x-m4v'=>'m4v','video/webm'=>'webm','video/3gpp'=>'3gp',
];
$ALLOWED_MIME_SET = [];
$allowedMimeEnv = trim((string)getenv('NOURU_ALLOWED_UPLOAD_MIMES'));
if ($allowedMimeEnv !== '') {
    foreach (explode(',', $allowedMimeEnv) as $mimeAllowed) {
        $mimeAllowed = strtolower(trim($mimeAllowed));
        if ($mimeAllowed !== '') $ALLOWED_MIME_SET[$mimeAllowed] = true;
    }
}

$boutique_id = isset($_POST['boutique_id']) ? (int)$_POST['boutique_id'] : 0;
$kindHint    = isset($_POST['kind']) ? strtolower((string)$_POST['kind']) : '';
$studioMode  = isset($_POST['studio_mode']) ? strtolower((string)$_POST['studio_mode']) : 'auto';
$productName = trim((string)($_POST['product_name'] ?? ''));
$ownerId = (int)($customer['cust_id'] ?? 0);

$boutiqueName = $boutique_id > 0 ? ('b' . $boutique_id) : 'boutique';
if ($boutique_id > 0) {
    try {
        $st = $pdo->prepare('SELECT id, nom_boutique, id_proprietaire FROM tbl_boutiques WHERE id = ? LIMIT 1');
        $st->execute([$boutique_id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) { echo json_encode(['success'=>false,'error'=>'boutique_not_found']); exit; }
        if (!empty($row['id_proprietaire']) && (int)$row['id_proprietaire'] !== $ownerId) {
            echo json_encode(['success'=>false,'error'=>'boutique_not_owned']); exit;
        }
        $boutiqueName = (string)($row['nom_boutique'] ?? $boutiqueName);
    } catch (Throwable $e) {
        error_log('upload_media boutique lookup: ' . $e->getMessage());
    }
}

$shopFolder = nouru_studio_safe_folder($boutiqueName, $boutique_id > 0 ? ('b' . $boutique_id) : 'boutique');
$appRoot = dirname(__FILE__, 2);
$uploadsRoot = $appRoot . '/src/uploads';
$imageDir = $uploadsRoot . '/product_photos/' . $shopFolder;
$videoDir = $uploadsRoot . '/product_videos/' . $shopFolder;
$studioRoot = $uploadsRoot . '/ai_studio/' . $shopFolder;
foreach ([$imageDir, $videoDir, $studioRoot] as $dir) {
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
        echo json_encode(['success'=>false,'error'=>'mkdir_failed']); exit;
    }
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptName = str_replace('\\','/', $_SERVER['SCRIPT_NAME'] ?? '/nouru_/app/api_php/upload_media.php');
$appWeb = preg_replace('#/api_php/[^/]+$#', '', $scriptName);
$imagePublicBase = $scheme . '://' . $host . $appWeb . '/src/uploads/product_photos/' . rawurlencode($shopFolder);
$videoPublicBase = $scheme . '://' . $host . $appWeb . '/src/uploads/product_videos/' . rawurlencode($shopFolder);
$studioPublicBaseRoot = $scheme . '://' . $host . $appWeb . '/src/uploads/ai_studio/' . rawurlencode($shopFolder);

$saveOne = function (array $f) use (
    $IMAGE_MIMES,
    $VIDEO_MIMES,
    $ALLOWED_MIME_SET,
    $MAX_IMAGE,
    $MAX_VIDEO,
    $kindHint,
    $imageDir,
    $videoDir,
    $imagePublicBase,
    $videoPublicBase,
    $studioRoot,
    $studioPublicBaseRoot,
    $studioMode,
    $productName,
    $boutiqueName,
    $shopFolder
) {
    $uploadErrors = [
        UPLOAD_ERR_INI_SIZE => 'Le fichier depasse upload_max_filesize du serveur PHP.',
        UPLOAD_ERR_FORM_SIZE => 'Le fichier depasse la taille autorisee par le formulaire.',
        UPLOAD_ERR_PARTIAL => 'Le fichier a ete envoye partiellement. Reessayez avec une meilleure connexion.',
        UPLOAD_ERR_NO_FILE => 'Aucun fichier recu par le serveur.',
        UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire PHP indisponible.',
        UPLOAD_ERR_CANT_WRITE => 'Impossible d ecrire le fichier sur le disque.',
        UPLOAD_ERR_EXTENSION => 'Une extension PHP a bloque l upload.',
    ];
    if (!isset($f['error']) || $f['error'] !== UPLOAD_ERR_OK) {
        $code = (int)($f['error'] ?? -1);
        return [
            'ok' => false,
            'error' => 'upload_error_' . ($f['error'] ?? 'unknown'),
            'message' => $uploadErrors[$code] ?? 'Upload refuse par le serveur.',
            'limits' => [
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size' => ini_get('post_max_size'),
            ],
        ];
    }
    if (!is_uploaded_file($f['tmp_name'])) return ['ok'=>false,'error'=>'not_uploaded_file'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = strtolower((string)$finfo->file($f['tmp_name']));
    $size  = (int)($f['size'] ?? 0);
    if (!empty($ALLOWED_MIME_SET) && !isset($ALLOWED_MIME_SET[$mime])) {
        return ['ok'=>false,'error'=>'invalid_type','detail'=>$mime];
    }
    $ext = null; $kind = null;
    if (isset($IMAGE_MIMES[$mime])) {
        $ext = $IMAGE_MIMES[$mime]; $kind = 'image';
        if ($size > $MAX_IMAGE) return ['ok'=>false,'error'=>'image_too_large'];
    } elseif (isset($VIDEO_MIMES[$mime])) {
        $ext = $VIDEO_MIMES[$mime]; $kind = 'video';
        if ($size > $MAX_VIDEO) return ['ok'=>false,'error'=>'video_too_large'];
    } else {
        return ['ok'=>false,'error'=>'invalid_type','detail'=>$mime];
    }
    if ($kindHint && $kindHint !== $kind) return ['ok'=>false,'error'=>'kind_mismatch','detail'=>"$kindHint vs $kind"];
    $rand = bin2hex(random_bytes(8));
    $prefix = $kind === 'image' ? 'product-featured' : 'product-video';
    $fname = $prefix . '-' . time() . '-' . $rand . '.' . $ext;
    $destDir = $kind === 'image' ? $imageDir : $videoDir;
    $publicBase = $kind === 'image' ? $imagePublicBase : $videoPublicBase;
    $destPath = $destDir . '/' . $fname;
    if (!@move_uploaded_file($f['tmp_name'], $destPath)) return ['ok'=>false,'error'=>'move_failed'];
    @chmod($destPath, 0644);
    $url = rtrim($publicBase, '/') . '/' . rawurlencode($fname);
    $payload = ['ok'=>true,'url'=>$url,'original_url'=>$url,'kind'=>$kind,'mime'=>$mime,'size'=>$size];

    if ($kind === 'image') {
        try {
            $batch = 'studio_' . date('YmdHis') . '_' . $rand;
            $studioDir = $studioRoot . '/' . $batch;
            $studioPublicBase = rtrim($studioPublicBaseRoot, '/') . '/' . rawurlencode($batch);
            $ai = nouru_product_ai_studio_process_image($destPath, $mime, $studioDir, $studioPublicBase, [
                'product_name' => $productName,
                'boutique_name' => $boutiqueName,
                'studio_mode' => $studioMode,
            ]);
            $payload['ai'] = $ai;
            $payload['storage'] = [
                'shop_folder' => $shopFolder,
                'original_folder' => 'src/uploads/product_photos',
                'studio_folder' => 'src/uploads/ai_studio',
            ];
            if (!empty($ai['variants']['catalogue']['url'])) {
                $payload['url'] = (string)$ai['variants']['catalogue']['url'];
            }
        } catch (Throwable $e) {
            error_log('upload_media ai studio fallback: ' . $e->getMessage());
            $payload['ai'] = [
                'enabled' => false,
                'mode' => 'upload_only',
                'warning' => 'ai_studio_unavailable',
                'suggestions' => ['Photo enregistree. Le Studio IA pourra etre relance plus tard.'],
                'variants' => [],
            ];
        }
    }
    // Miniature 640 px pour les grilles de l'app (photo d'origine et variantes du Studio IA).
    if ($kind === 'image') {
        require_once __DIR__ . '/_thumbnails.php';
        nouru_make_thumbnails(array_merge([$destPath], isset($studioDir) && is_dir($studioDir) ? preg_grep('/.(jpe?g|png|webp)$/i', glob($studioDir . '/*') ?: []) : []));
    }
    return $payload;
};

try {
    if (!empty($_FILES['files']) && is_array($_FILES['files']['name'])) {
        $urls = []; $media = []; $errors = [];
        $count = count($_FILES['files']['name']);
        for ($i = 0; $i < $count; $i++) {
            $one = [
                'name'=>$_FILES['files']['name'][$i] ?? '',
                'type'=>$_FILES['files']['type'][$i] ?? '',
                'tmp_name'=>$_FILES['files']['tmp_name'][$i] ?? '',
                'error'=>$_FILES['files']['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size'=>$_FILES['files']['size'][$i] ?? 0,
            ];
            $r = $saveOne($one);
            if ($r['ok']) { $urls[] = $r['url']; $media[] = $r; } else $errors[] = $r;
        }
        echo json_encode(['success'=>count($urls)>0,'urls'=>$urls,'media'=>$media,'errors'=>$errors], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    if (!empty($_FILES['file']) && !empty($_FILES['file']['tmp_name'])) {
        $r = $saveOne($_FILES['file']);
        if (!$r['ok']) { echo json_encode(['success'=>false]+$r); exit; }
        echo json_encode(['success'=>true,'url'=>$r['url'],'original_url'=>$r['original_url'] ?? $r['url'],'kind'=>$r['kind'],'mime'=>$r['mime'],'size'=>$r['size'],'ai'=>$r['ai'] ?? null,'storage'=>$r['storage'] ?? null], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    $contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    echo json_encode([
        'success' => false,
        'error' => 'no_file',
        'message' => $contentLength > 0
            ? 'Aucun fichier exploitable recu. Si la photo est lourde, augmentez upload_max_filesize/post_max_size ou choisissez une image plus legere.'
            : 'Aucun fichier recu par le serveur.',
        'limits' => [
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
            'content_length' => $contentLength,
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    error_log('upload_media error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'server_error',
        'message' => nouru_public_error($e, 'Erreur serveur pendant l upload.'),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
