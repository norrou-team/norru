<?php
declare(strict_types=1);

/**
 * Vérification des boutiques avant leur mise en ligne.
 *
 * Vendeur (sa boutique) :
 *   GET  ?action=status                     → normes, progression, statut (draft | submitted | approved | rejected)
 *   POST action=upload_id (multipart file)  → pièce d'identité (dossier privé)
 *   POST {action: "submit"}                 → demande de vérification (seulement si toutes les normes sont remplies)
 * Administrateur :
 *   GET  ?action=admin_list                 → boutiques en attente
 *   GET  ?action=admin_document&boutique_id → pièce d'identité (affichage réservé)
 *   POST {action: "approve", boutique_id}   → mise en ligne (actif = 1) si les normes sont toujours remplies
 *   POST {action: "reject", boutique_id, reason}
 */
require_once __DIR__ . '/_security_bootstrap.php';
require_once __DIR__ . '/_commerce_finance.php';
require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_shop_readiness.php';

header('Content-Type: application/json; charset=utf-8');
nouru_apply_api_cors();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }
nf_start_session();

function sv_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function sv_input(): array {
    $raw = file_get_contents('php://input');
    $json = is_string($raw) && trim($raw) !== '' && stripos((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'json') !== false ? json_decode($raw, true) : [];
    return array_merge($_GET ?: [], $_POST ?: [], is_array($json) ? $json : []);
}

try {
    $actorId = nf_customer_id(true);
    $isAdmin = nf_customer_type() === 'admin';
    $input = sv_input();
    $action = strtolower(nf_s($input['action'] ?? 'status'));

    $ownShop = static function () use ($pdo, $actorId): int {
        $st = $pdo->prepare('SELECT id FROM tbl_boutiques WHERE id_proprietaire = ? ORDER BY id DESC LIMIT 1');
        $st->execute([$actorId]);
        return (int)($st->fetchColumn() ?: 0);
    };

    if ($action === 'status') {
        $bid = $isAdmin && (int)($input['boutique_id'] ?? 0) > 0 ? (int)$input['boutique_id'] : $ownShop();
        if ($bid <= 0) sv_json(['success' => false, 'error' => 'Aucune boutique pour ce compte.'], 404);
        sv_json(['success' => true] + nouru_shop_readiness($pdo, $bid));
    }

    if ($action === 'upload_id') {
        $bid = $ownShop();
        if ($bid <= 0) sv_json(['success' => false, 'error' => 'Aucune boutique pour ce compte.'], 404);
        $file = $_FILES['file'] ?? null;
        if (!$file || (int)($file['error'] ?? 1) !== UPLOAD_ERR_OK) sv_json(['success' => false, 'error' => 'Document non reçu.'], 422);
        if ((int)$file['size'] > 8 * 1024 * 1024) sv_json(['success' => false, 'error' => 'Document trop lourd (8 Mo au plus).'], 422);
        $mime = (string)(function_exists('mime_content_type') ? mime_content_type($file['tmp_name']) : ($file['type'] ?? ''));
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'][$mime] ?? null;
        if ($ext === null) sv_json(['success' => false, 'error' => 'Format accepté : photo (JPG, PNG, WebP) ou PDF.'], 422);
        $name = 'shop' . $bid . '_' . bin2hex(random_bytes(12)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], nouru_shop_kyc_dir() . '/' . $name)) sv_json(['success' => false, 'error' => 'Enregistrement impossible.'], 500);
        $old = nouru_shop_verification_row($pdo, $bid);
        $pdo->prepare("INSERT INTO nouru_shop_verifications (boutique_id, status, id_document, id_document_uploaded_at) VALUES (?, 'draft', ?, NOW())
            ON DUPLICATE KEY UPDATE id_document = VALUES(id_document), id_document_uploaded_at = NOW(), status = IF(status = 'approved', 'approved', 'draft'), reject_reason = NULL")
            ->execute([$bid, $name]);
        if (!empty($old['id_document'])) @unlink(nouru_shop_kyc_dir() . '/' . basename((string)$old['id_document']));
        sv_json(['success' => true] + nouru_shop_readiness($pdo, $bid));
    }

    if ($action === 'submit') {
        $bid = $ownShop();
        $state = nouru_shop_readiness($pdo, $bid);
        if (empty($state['found'])) sv_json(['success' => false, 'error' => 'Aucune boutique pour ce compte.'], 404);
        if (empty($state['ready'])) sv_json(['success' => false, 'error' => 'Toutes les normes doivent être remplies avant la demande de vérification.'] + $state, 422);
        $pdo->prepare("INSERT INTO nouru_shop_verifications (boutique_id, status, submitted_at) VALUES (?, 'submitted', NOW())
            ON DUPLICATE KEY UPDATE status = IF(status = 'approved', 'approved', 'submitted'), submitted_at = NOW(), reject_reason = NULL")->execute([$bid]);
        sv_json(['success' => true, 'message' => 'Demande envoyée : l\'équipe Nourú vérifie votre boutique.'] + nouru_shop_readiness($pdo, $bid));
    }

    // ── Administrateur ──
    if (!$isAdmin) sv_json(['success' => false, 'error' => 'Action réservée à l\'administration.'], 403);

    if ($action === 'admin_list') {
        nouru_shop_verification_table($pdo);
        $rows = $pdo->query("SELECT b.id FROM tbl_boutiques b LEFT JOIN nouru_shop_verifications v ON v.boutique_id = b.id
            WHERE b.actif = 0 OR v.status = 'submitted' ORDER BY (v.status = 'submitted') DESC, v.submitted_at DESC, b.id DESC LIMIT 100")->fetchAll(PDO::FETCH_COLUMN) ?: [];
        sv_json(['success' => true, 'shops' => array_map(static fn($id) => nouru_shop_readiness($pdo, (int)$id), $rows)]);
    }

    $bid = (int)($input['boutique_id'] ?? 0);
    if ($bid <= 0) sv_json(['success' => false, 'error' => 'boutique_id requis'], 422);

    if ($action === 'admin_document') {
        $row = nouru_shop_verification_row($pdo, $bid);
        $path = nouru_shop_kyc_dir() . '/' . basename((string)($row['id_document'] ?? ''));
        if (empty($row['id_document']) || !is_file($path)) sv_json(['success' => false, 'error' => 'Aucun document.'], 404);
        while (ob_get_level() > 0) ob_end_clean();
        header('Content-Type: ' . (str_ends_with($path, '.pdf') ? 'application/pdf' : (mime_content_type($path) ?: 'application/octet-stream')));
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }

    if ($action === 'approve') {
        $state = nouru_shop_readiness($pdo, $bid);
        if (empty($state['found'])) sv_json(['success' => false, 'error' => 'Boutique introuvable.'], 404);
        if (empty($state['ready'])) sv_json(['success' => false, 'error' => 'Normes non remplies : la boutique ne peut pas être mise en ligne.'] + $state, 422);
        $pdo->prepare("INSERT INTO nouru_shop_verifications (boutique_id, status, reviewed_at, reviewed_by) VALUES (?, 'approved', NOW(), ?)
            ON DUPLICATE KEY UPDATE status = 'approved', reviewed_at = NOW(), reviewed_by = VALUES(reviewed_by), reject_reason = NULL")->execute([$bid, $actorId]);
        // Seule mise en ligne d'une boutique : après vérification, par un administrateur.
        $pdo->prepare('UPDATE tbl_boutiques SET actif = 1 WHERE id = ?')->execute([$bid]);
        sv_json(['success' => true, 'message' => 'Boutique vérifiée et mise en ligne.'] + nouru_shop_readiness($pdo, $bid));
    }

    if ($action === 'reject') {
        $reason = mb_substr(trim((string)($input['reason'] ?? '')), 0, 500);
        if ($reason === '') sv_json(['success' => false, 'error' => 'Indiquez le motif pour que le vendeur puisse corriger.'], 422);
        $pdo->prepare("INSERT INTO nouru_shop_verifications (boutique_id, status, reviewed_at, reviewed_by, reject_reason) VALUES (?, 'rejected', NOW(), ?, ?)
            ON DUPLICATE KEY UPDATE status = 'rejected', reviewed_at = NOW(), reviewed_by = VALUES(reviewed_by), reject_reason = VALUES(reject_reason)")->execute([$bid, $actorId, $reason]);
        sv_json(['success' => true] + nouru_shop_readiness($pdo, $bid));
    }

    sv_json(['success' => false, 'error' => 'unknown_action'], 400);
} catch (Throwable $e) {
    sv_json(['success' => false, 'error' => nouru_public_error($e, 'server_error')], 500);
}
