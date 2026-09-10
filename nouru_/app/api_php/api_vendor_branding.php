<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_vendor_branding');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }

$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', trim($sid))) session_id(trim($sid));
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

function vb_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function vb_base(): string {
    $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    $https = trim((string)($_SERVER['HTTPS'] ?? ''));
    return $host === '' ? '' : (($https !== '' && strtolower($https) !== 'off') ? 'https' : 'http') . '://' . $host;
}

$customer = $_SESSION['customer'] ?? null;
$uid = is_array($customer) ? (int)($customer['cust_id'] ?? $customer['id'] ?? 0) : 0;
if ($uid <= 0) vb_json(['success' => false, 'error' => 'Session requise.'], 401);

$boutiqueId = (int)($_POST['boutique_id'] ?? 0);
$st = $boutiqueId > 0
    ? $pdo->prepare('SELECT id, nom_boutique, id_proprietaire FROM tbl_boutiques WHERE id = ? LIMIT 1')
    : $pdo->prepare('SELECT id, nom_boutique, id_proprietaire FROM tbl_boutiques WHERE id_proprietaire = ? ORDER BY actif DESC, id DESC LIMIT 1');
$st->execute([$boutiqueId > 0 ? $boutiqueId : $uid]);
$boutique = $st->fetch(PDO::FETCH_ASSOC);
if (!$boutique || (int)$boutique['id_proprietaire'] !== $uid) vb_json(['success' => false, 'error' => 'Boutique introuvable.'], 403);

$target = strtolower(trim((string)($_POST['target'] ?? 'logo')));
if (!in_array($target, ['logo', 'banner', 'slider'], true)) vb_json(['success' => false, 'error' => 'Type image invalide.'], 422);
if (empty($_FILES['file']['tmp_name']) || !is_uploaded_file($_FILES['file']['tmp_name'])) vb_json(['success' => false, 'error' => 'Image requise.'], 422);

$maxBytes = 8 * 1024 * 1024;
if ((int)($_FILES['file']['size'] ?? 0) > $maxBytes) vb_json(['success' => false, 'error' => 'Image trop volumineuse (8 Mo maximum).'], 422);
$mime = strtolower((string)(new finfo(FILEINFO_MIME_TYPE))->file($_FILES['file']['tmp_name']));
$extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
if (!isset($extensions[$mime])) vb_json(['success' => false, 'error' => 'Format autorise: JPG, PNG ou WebP.'], 422);

$shop = trim((string)$boutique['nom_boutique']);
$safeShop = preg_replace('/[^\pL\pN@._ -]+/u', '_', $shop) ?: ('boutique-' . (int)$boutique['id']);
$fileName = $target . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(5)) . '.' . $extensions[$mime];
$root = dirname(__FILE__, 4);
$relativeDir = $target === 'logo'
    ? '/boutique/admin_fin/assets/uploads/logo/' . $safeShop
    : '/boutique/admin_fin/assets/uploads/' . $safeShop;
$directory = $root . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir);
if (!is_dir($directory) && !@mkdir($directory, 0775, true)) vb_json(['success' => false, 'error' => 'Stockage image indisponible.'], 500);
if (!@move_uploaded_file($_FILES['file']['tmp_name'], $directory . DIRECTORY_SEPARATOR . $fileName)) vb_json(['success' => false, 'error' => 'Enregistrement image impossible.'], 500);
@chmod($directory . DIRECTORY_SEPARATOR . $fileName, 0644);

if ($target === 'logo') {
    $update = $pdo->prepare('UPDATE tbl_settings SET logo = ? WHERE nom_boutique = ?');
    $update->execute([$fileName, $shop]);
    if ($update->rowCount() === 0) vb_json(['success' => false, 'error' => 'Configuration boutique introuvable.'], 404);
} elseif ($target === 'banner') {
    $find = $pdo->prepare('SELECT id FROM tbl_slider WHERE nom_boutique = ? ORDER BY id ASC LIMIT 1');
    $find->execute([$shop]);
    $sliderId = (int)($find->fetchColumn() ?: 0);
    if ($sliderId > 0) {
        $pdo->prepare('UPDATE tbl_slider SET photo = ? WHERE id = ? AND nom_boutique = ?')->execute([$fileName, $sliderId, $shop]);
    } else {
        $pdo->prepare("INSERT INTO tbl_slider (nom_boutique, photo, heading, content, button_text, button_url, position, h1_color, p_color, h3_color, button_color) VALUES (?, ?, ?, '', '', '', 'Center', '#FFFFFF', '#FFFFFF', '#FFFFFF', '#7C3AED')")
            ->execute([$shop, $fileName, $shop]);
    }
}

$urlDir = $target === 'logo'
    ? '/boutique/admin_fin/assets/uploads/logo/' . rawurlencode($safeShop)
    : '/boutique/admin_fin/assets/uploads/' . rawurlencode($safeShop);
$url = rtrim(vb_base(), '/') . $urlDir . '/' . rawurlencode($fileName);
vb_json(['success' => true, 'target' => $target, 'file' => $fileName, 'url' => $url, 'boutique_id' => (int)$boutique['id']]);
