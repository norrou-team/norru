<?php
require_once __DIR__ . '/_security_bootstrap.php'; // compression gzip des réponses
/**
 * Avis produits — API mobile
 * GET  action=list&product_id=        → avis + résumé + mon avis + droit d'écrire
 * POST action=save   (multipart)      → créer ou modifier MON avis (un seul par produit), photos/vidéos
 * POST action=delete rt_id            → supprimer mon avis
 * POST action=vote   rt_id, vote_type → « utile » / « pas utile » (un vote par avis, annulable)
 *
 * Règle : seul un client ayant reçu le produit (réception confirmée ou retrait validé) peut publier un avis.
 */
header('Content-Type: application/json; charset=utf-8');
$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? ($_GET['session_id'] ?? null));
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', trim($sid))) session_id(trim($sid));
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_order_fulfillment.php';

const RV_MAX_FILES = 5;
const RV_MAX_IMAGE_BYTES = 8 * 1024 * 1024;
const RV_MAX_VIDEO_BYTES = 30 * 1024 * 1024;
const RV_IMAGE_EXT = ['jpg', 'jpeg', 'png', 'webp'];
const RV_VIDEO_EXT = ['mp4', 'mov', 'm4v', '3gp'];

function rv_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function rv_customer_id(): int {
    $c = $_SESSION['customer'] ?? null;
    return is_array($c) ? (int)($c['cust_id'] ?? $c['id'] ?? 0) : 0;
}

/** URL web de la racine du projet (là où se trouve /uploads). */
function rv_web_root(): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $pos = strpos($script, '/nouru_/app/api_php/');
    $root = $pos !== false ? substr($script, 0, $pos) : '';
    return $scheme . '://' . $host . rtrim($root, '/');
}

function rv_project_dir(): string {
    return dirname(__DIR__, 3);
}

function rv_media_list(string $raw): array {
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) return [];
    $out = [];
    foreach ($decoded as $item) {
        $path = is_array($item) ? (string)($item['path'] ?? '') : (string)$item;
        $path = ltrim(str_replace('\\', '/', $path), '/');
        if ($path === '' || strpos($path, '..') !== false) continue;
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $out[] = ['path' => $path, 'type' => in_array($ext, RV_VIDEO_EXT, true) ? 'video' : 'image'];
    }
    return $out;
}

function rv_media_public(array $media): array {
    $root = rv_web_root();
    return array_map(static fn($m) => $m + ['url' => preg_match('#^https?:#i', $m['path']) ? $m['path'] : $root . '/' . $m['path']], $media);
}

/** Achat vérifié : le client a une commande contenant ce produit, réception confirmée (ou retrait validé). */
function rv_verified_purchase(PDO $pdo, int $custId, int $productId): bool {
    if ($custId <= 0 || $productId <= 0) return false;
    try {
        $st = $pdo->prepare('SELECT DISTINCT o.payment_id, o.nom_boutique FROM tbl_order o JOIN tbl_payment p ON p.payment_id = o.payment_id WHERE p.customer_id = ? AND o.product_id = ?');
        $st->execute([$custId, $productId]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $received = of_received_shops(of_history($pdo, (string)$row['payment_id']));
            if (array_key_exists((string)$row['nom_boutique'], $received)) return true;
        }
    } catch (Throwable $e) {}
    return false;
}

function rv_review_row(PDO $pdo, array $r, int $me): array {
    $media = rv_media_public(rv_media_list((string)($r['images'] ?? '')));
    $avatar = trim((string)($r['avatar'] ?? ''));
    return [
        'id' => (int)$r['rt_id'],
        'product_id' => (int)$r['p_id'],
        'customer_id' => (int)$r['cust_id'],
        'name' => trim((string)($r['cust_name'] ?? '')) ?: 'Client Nourú',
        'avatar_url' => $avatar !== '' ? (preg_match('#^https?:#i', $avatar) ? $avatar : rv_web_root() . '/assets/uploads/profil/' . rawurlencode($avatar)) : null,
        'rating' => max(1, min(5, (int)$r['rating'])),
        'comment' => (string)($r['comment'] ?? ''),
        'date' => (string)($r['date_post'] ?? ''),
        'media' => $media,
        'likes' => (int)($r['likes'] ?? 0),
        'dislikes' => (int)($r['dislikes'] ?? 0),
        'user_vote' => $r['user_vote'] ?? null,
        'is_mine' => $me > 0 && (int)$r['cust_id'] === $me,
        'verified' => true,
    ];
}

function rv_fetch(PDO $pdo, int $productId, int $me, ?int $onlyId = null, int $limit = 50, int $offset = 0): array {
    $sql = "SELECT r.*, c.cust_name, c.photo_profil AS avatar,
              (SELECT COUNT(*) FROM tbl_rating_votes v WHERE v.rt_id = r.rt_id AND v.vote_type = 'like') AS likes,
              (SELECT COUNT(*) FROM tbl_rating_votes v WHERE v.rt_id = r.rt_id AND v.vote_type = 'dislike') AS dislikes,
              (SELECT v.vote_type FROM tbl_rating_votes v WHERE v.rt_id = r.rt_id AND v.cust_id = ? LIMIT 1) AS user_vote
            FROM tbl_rating r LEFT JOIN tbl_customer c ON c.cust_id = r.cust_id
            WHERE " . ($onlyId ? 'r.rt_id = ?' : 'r.p_id = ?') . "
            ORDER BY (r.cust_id = ?) DESC, likes DESC, r.date_post DESC
            LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
    $st = $pdo->prepare($sql);
    $st->execute([$me, $onlyId ?: $productId, $me]);
    return array_map(static fn($r) => rv_review_row($pdo, $r, $me), $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
}

function rv_store_uploads(): array {
    $files = $_FILES['media'] ?? null;
    if (!$files || !is_array($files['name'] ?? null)) return [];
    $dir = rv_project_dir() . '/uploads/reviews';
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) throw new RuntimeException('Dossier des avis inaccessible.');
    $saved = [];
    foreach ($files['name'] as $i => $name) {
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
        $tmp = (string)$files['tmp_name'][$i];
        $ext = strtolower(pathinfo((string)$name, PATHINFO_EXTENSION));
        $size = (int)($files['size'][$i] ?? 0);
        $isImage = in_array($ext, RV_IMAGE_EXT, true);
        $isVideo = in_array($ext, RV_VIDEO_EXT, true);
        if (!$isImage && !$isVideo) throw new RuntimeException('Format non accepté : photos JPG/PNG/WEBP ou vidéos MP4/MOV.');
        if ($isImage && ($size > RV_MAX_IMAGE_BYTES || !@getimagesize($tmp))) throw new RuntimeException('Photo invalide ou trop lourde (8 Mo maximum).');
        if ($isVideo && $size > RV_MAX_VIDEO_BYTES) throw new RuntimeException('Vidéo trop lourde (30 Mo maximum).');
        $file = 'rv_' . date('Ymd') . '_' . bin2hex(random_bytes(6)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        if (!move_uploaded_file($tmp, $dir . '/' . $file)) throw new RuntimeException('Envoi du fichier impossible.');
        $saved[] = 'uploads/reviews/' . $file;
    }
    return $saved;
}

function rv_delete_files(array $paths): void {
    foreach ($paths as $p) {
        $p = ltrim(str_replace('\\', '/', (string)$p), '/');
        if (strpos($p, 'uploads/reviews/') !== 0 || strpos($p, '..') !== false) continue;
        $full = rv_project_dir() . '/' . $p;
        if (is_file($full)) @unlink($full);
    }
}

function rv_notify_vendor(PDO $pdo, int $productId, string $message): void {
    try {
        $st = $pdo->prepare('SELECT b.id_proprietaire FROM tbl_product p JOIN tbl_boutiques b ON b.nom_boutique = p.nom_boutique WHERE p.p_id = ? LIMIT 1');
        $st->execute([$productId]);
        $owner = (int)($st->fetchColumn() ?: 0);
        if ($owner > 0) of_notify_user($pdo, $owner, $message);
    } catch (Throwable $e) {}
}

$input = $_POST ?: (json_decode((string)file_get_contents('php://input'), true) ?: []);
$action = strtolower(trim((string)($input['action'] ?? $_GET['action'] ?? 'list')));
$me = rv_customer_id();

try {
    if ($action === 'list') {
        $productId = (int)($_GET['product_id'] ?? $input['product_id'] ?? 0);
        if ($productId <= 0) rv_json(['success' => false, 'error' => 'Produit invalide.'], 422);
        $limit = max(1, min(50, (int)($_GET['limit'] ?? 30)));
        $offset = max(0, (int)($_GET['offset'] ?? 0));
        $sum = $pdo->prepare('SELECT COUNT(*) n, COALESCE(AVG(rating),0) avg, SUM(rating=5) r5, SUM(rating=4) r4, SUM(rating=3) r3, SUM(rating=2) r2, SUM(rating=1) r1, SUM(images <> \'\' AND images <> \'[]\') with_media FROM tbl_rating WHERE p_id = ?');
        $sum->execute([$productId]);
        $s = $sum->fetch(PDO::FETCH_ASSOC) ?: [];
        $mine = null;
        if ($me > 0) {
            $m = $pdo->prepare('SELECT rt_id FROM tbl_rating WHERE p_id = ? AND cust_id = ? LIMIT 1');
            $m->execute([$productId, $me]);
            $myId = (int)($m->fetchColumn() ?: 0);
            if ($myId > 0) $mine = rv_fetch($pdo, $productId, $me, $myId)[0] ?? null;
        }
        $verified = $me > 0 && rv_verified_purchase($pdo, $me, $productId);
        rv_json([
            'success' => true,
            'summary' => [
                'count' => (int)($s['n'] ?? 0),
                'average' => round((float)($s['avg'] ?? 0), 1),
                'distribution' => [5 => (int)($s['r5'] ?? 0), 4 => (int)($s['r4'] ?? 0), 3 => (int)($s['r3'] ?? 0), 2 => (int)($s['r2'] ?? 0), 1 => (int)($s['r1'] ?? 0)],
                'with_media' => (int)($s['with_media'] ?? 0),
            ],
            'reviews' => rv_fetch($pdo, $productId, $me, null, $limit, $offset),
            'my_review' => $mine,
            'can_review' => $mine !== null || $verified,
            'review_hint' => $me <= 0
                ? 'Connectez-vous pour donner votre avis.'
                : ($mine !== null ? '' : ($verified ? '' : 'Seuls les clients ayant reçu ce produit peuvent publier un avis.')),
        ]);
    }

    if ($me <= 0) rv_json(['success' => false, 'error' => 'Connectez-vous pour continuer.'], 401);

    if ($action === 'save') {
        $productId = (int)($input['product_id'] ?? 0);
        $rating = (int)($input['rating'] ?? 0);
        $comment = mb_substr(trim(strip_tags((string)($input['comment'] ?? ''))), 0, 1500);
        if ($productId <= 0) rv_json(['success' => false, 'error' => 'Produit invalide.'], 422);
        if ($rating < 1 || $rating > 5) rv_json(['success' => false, 'error' => 'Choisissez une note de 1 à 5 étoiles.'], 422);
        $cur = $pdo->prepare('SELECT * FROM tbl_rating WHERE p_id = ? AND cust_id = ? LIMIT 1');
        $cur->execute([$productId, $me]);
        $existing = $cur->fetch(PDO::FETCH_ASSOC) ?: null;
        if (!$existing && !rv_verified_purchase($pdo, $me, $productId)) {
            rv_json(['success' => false, 'error' => 'Seuls les clients ayant reçu ce produit peuvent publier un avis. Confirmez d\'abord la réception de votre commande.'], 403);
        }
        // Médias conservés (parmi les anciens) + nouveaux fichiers
        $oldMedia = $existing ? array_map(static fn($m) => $m['path'], rv_media_list((string)$existing['images'])) : [];
        $keepRaw = json_decode((string)($input['keep'] ?? '[]'), true);
        $keep = array_values(array_intersect($oldMedia, is_array($keepRaw) ? array_map('strval', $keepRaw) : []));
        $new = rv_store_uploads();
        $all = array_slice(array_merge($keep, $new), 0, RV_MAX_FILES);
        if (count($keep) + count($new) > RV_MAX_FILES) {
            rv_delete_files(array_slice($new, max(0, RV_MAX_FILES - count($keep))));
        }
        $json = json_encode($all, JSON_UNESCAPED_SLASHES);
        if ($existing) {
            $pdo->prepare('UPDATE tbl_rating SET rating = ?, comment = ?, images = ?, date_post = NOW() WHERE rt_id = ? AND cust_id = ?')
                ->execute([$rating, $comment, $json, (int)$existing['rt_id'], $me]);
            rv_delete_files(array_diff($oldMedia, $keep));
            $id = (int)$existing['rt_id'];
        } else {
            $pdo->prepare('INSERT INTO tbl_rating (p_id, cust_id, rating, comment, images, date_post) VALUES (?,?,?,?,?,NOW())')
                ->execute([$productId, $me, $rating, $comment, $json]);
            $id = (int)$pdo->lastInsertId();
            rv_notify_vendor($pdo, $productId, "Nouvel avis vérifié · $rating/5" . ($comment !== '' ? ' · « ' . mb_strimwidth($comment, 0, 80, '…') . ' »' : ''));
        }
        rv_json(['success' => true, 'updated' => (bool)$existing, 'review' => rv_fetch($pdo, $productId, $me, $id)[0] ?? null]);
    }

    if ($action === 'delete') {
        $id = (int)($input['rt_id'] ?? 0);
        $st = $pdo->prepare('SELECT * FROM tbl_rating WHERE rt_id = ? AND cust_id = ? LIMIT 1');
        $st->execute([$id, $me]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) rv_json(['success' => false, 'error' => 'Avis introuvable.'], 404);
        $pdo->prepare('DELETE FROM tbl_rating_votes WHERE rt_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM tbl_rating WHERE rt_id = ? AND cust_id = ?')->execute([$id, $me]);
        rv_delete_files(array_map(static fn($m) => $m['path'], rv_media_list((string)$row['images'])));
        rv_json(['success' => true]);
    }

    if ($action === 'vote') {
        $id = (int)($input['rt_id'] ?? 0);
        $type = (string)($input['vote_type'] ?? '');
        if ($id <= 0 || !in_array($type, ['like', 'dislike'], true)) rv_json(['success' => false, 'error' => 'Vote invalide.'], 422);
        $own = $pdo->prepare('SELECT cust_id FROM tbl_rating WHERE rt_id = ? LIMIT 1');
        $own->execute([$id]);
        $author = $own->fetchColumn();
        if ($author === false) rv_json(['success' => false, 'error' => 'Avis introuvable.'], 404);
        if ((int)$author === $me) rv_json(['success' => false, 'error' => 'Vous ne pouvez pas voter pour votre propre avis.'], 422);
        $cur = $pdo->prepare('SELECT vote_type FROM tbl_rating_votes WHERE rt_id = ? AND cust_id = ? LIMIT 1');
        $cur->execute([$id, $me]);
        $existing = $cur->fetchColumn();
        if ($existing === $type) {
            $pdo->prepare('DELETE FROM tbl_rating_votes WHERE rt_id = ? AND cust_id = ?')->execute([$id, $me]);
            $userVote = null;
        } elseif ($existing) {
            $pdo->prepare('UPDATE tbl_rating_votes SET vote_type = ?, vote_time = NOW() WHERE rt_id = ? AND cust_id = ?')->execute([$type, $id, $me]);
            $userVote = $type;
        } else {
            $pdo->prepare('INSERT INTO tbl_rating_votes (rt_id, cust_id, vote_type) VALUES (?,?,?)')->execute([$id, $me, $type]);
            $userVote = $type;
        }
        $c = $pdo->prepare("SELECT SUM(vote_type='like') l, SUM(vote_type='dislike') d FROM tbl_rating_votes WHERE rt_id = ?");
        $c->execute([$id]);
        $counts = $c->fetch(PDO::FETCH_ASSOC) ?: [];
        $likes = (int)($counts['l'] ?? 0);
        $dislikes = (int)($counts['d'] ?? 0);
        $pdo->prepare('UPDATE tbl_rating SET like_count = ?, dislike_count = ? WHERE rt_id = ?')->execute([$likes, $dislikes, $id]);
        rv_json(['success' => true, 'likes' => $likes, 'dislikes' => $dislikes, 'user_vote' => $userVote]);
    }

    rv_json(['success' => false, 'error' => 'Action inconnue.'], 400);
} catch (Throwable $e) {
    error_log('api_reviews: ' . $e->getMessage());
    rv_json(['success' => false, 'error' => $e instanceof RuntimeException ? $e->getMessage() : 'Erreur serveur.'], 500);
}
