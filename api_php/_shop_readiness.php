<?php
declare(strict_types=1);

/**
 * Normes de mise en ligne d'une boutique : une boutique n'apparaît sur Nourú (tbl_boutiques.actif = 1)
 * qu'une fois ces normes remplies ET la vérification approuvée par un administrateur.
 *
 *  1. Logo                          5. Au moins NOURU_SHOP_MIN_PRODUCTS produits complets (photo, prix, stock)
 *  2. Description (≥ 80 caractères) 6. Livraison ou retrait en boutique configuré
 *  3. Téléphone de contact          7. Pièce d'identité du responsable envoyée
 *  4. Ville
 */

const NOURU_SHOP_MIN_PRODUCTS = 5;
const NOURU_SHOP_MIN_DESCRIPTION = 80;

function nouru_shop_verification_table(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    $pdo->exec("CREATE TABLE IF NOT EXISTS nouru_shop_verifications (
        boutique_id INT NOT NULL PRIMARY KEY,
        status VARCHAR(20) NOT NULL DEFAULT 'draft',
        id_document VARCHAR(255) NULL,
        id_document_uploaded_at DATETIME NULL,
        submitted_at DATETIME NULL,
        reviewed_at DATETIME NULL,
        reviewed_by INT NULL,
        reject_reason VARCHAR(500) NULL,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $done = true;
}

function nouru_shop_verification_row(PDO $pdo, int $boutiqueId): array {
    nouru_shop_verification_table($pdo);
    $st = $pdo->prepare('SELECT * FROM nouru_shop_verifications WHERE boutique_id = ? LIMIT 1');
    $st->execute([$boutiqueId]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: ['boutique_id' => $boutiqueId, 'status' => 'draft', 'id_document' => null];
}

/** Dossier privé des pièces d'identité (jamais servi publiquement). */
function nouru_shop_kyc_dir(): string {
    $dir = dirname(__DIR__, 3) . '/private_uploads/kyc';
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    $deny = dirname($dir) . '/.htaccess';
    if (!is_file($deny)) @file_put_contents($deny, "Require all denied\nDeny from all\n");
    return $dir;
}

/** État des normes : chaque point avec son explication, et si la boutique peut être soumise / publiée. */
function nouru_shop_readiness(PDO $pdo, int $boutiqueId): array {
    $st = $pdo->prepare('SELECT id, nom_boutique, description_boutique, numero_telephone, ville, adress_physique, actif FROM tbl_boutiques WHERE id = ? LIMIT 1');
    $st->execute([$boutiqueId]);
    $shop = $st->fetch(PDO::FETCH_ASSOC);
    if (!$shop) return ['found' => false];
    $name = (string)$shop['nom_boutique'];

    // Logo : renseigné ET présent sur le disque
    $logo = '';
    try {
        $l = $pdo->prepare('SELECT logo FROM tbl_settings WHERE nom_boutique = ? LIMIT 1');
        $l->execute([$name]);
        $logo = trim((string)($l->fetchColumn() ?: ''));
    } catch (Throwable $e) {}
    // Même règle que la fiche boutique : le fichier des réglages, une URL, ou une image déposée dans le dossier du logo.
    $logoDir = dirname(__DIR__, 3) . '/boutique/admin_fin/assets/uploads/logo/' . $name;
    $logoOk = ($logo !== '' && (preg_match('#^https?://#i', $logo) || is_file($logoDir . '/' . basename($logo))))
        || (is_dir($logoDir) && (glob($logoDir . '/*.{jpg,jpeg,png,webp,JPG,JPEG,PNG,WEBP}', GLOB_BRACE) ?: []) !== []);

    // Description sans le texte ajouté automatiquement à l'inscription
    $description = trim(preg_replace('/Boutique (vérifiée depuis l\'application mobile|sans point physique déclaré)[^.]*\.?/u', '', (string)$shop['description_boutique']) ?? '');
    $description = trim(preg_replace('/Pièce KYC:[^.]*\.|Ville:[^.]*\.|Adresse:[^.]*\./u', '', $description) ?? '');
    $descLen = mb_strlen($description);

    // Produits complets et en ligne
    $products = 0;
    try {
        $p = $pdo->prepare("SELECT COUNT(*) FROM tbl_product WHERE nom_boutique = ? AND (p_is_active = 1 OR actif = 1)
            AND COALESCE(p_featured_photo, '') <> '' AND CAST(p_current_price AS DECIMAL(14,2)) > 0 AND CAST(p_qty AS SIGNED) > 0");
        $p->execute([$name]);
        $products = (int)$p->fetchColumn();
    } catch (Throwable $e) {}

    // Livraison : au moins une zone, ou retrait en boutique avec une adresse physique
    $zones = 0;
    $pickup = true;
    try {
        $z = $pdo->prepare('SELECT COUNT(*) FROM tbl_shipping_rules WHERE boutique_id = ? AND is_active = 1');
        $z->execute([$boutiqueId]);
        $zones = (int)$z->fetchColumn();
    } catch (Throwable $e) {}
    try {
        $s = $pdo->prepare('SELECT pickup_enabled FROM nouru_shop_delivery_settings WHERE boutique_id = ? LIMIT 1');
        $s->execute([$boutiqueId]);
        $v = $s->fetchColumn();
        if ($v !== false) $pickup = (int)$v === 1;
    } catch (Throwable $e) {}
    $address = trim((string)$shop['adress_physique']);
    $deliveryOk = $zones > 0 || ($pickup && $address !== '');

    $verification = nouru_shop_verification_row($pdo, $boutiqueId);
    $docOk = !empty($verification['id_document']) && is_file(nouru_shop_kyc_dir() . '/' . basename((string)$verification['id_document']));

    $checks = [
        ['key' => 'logo', 'ok' => $logoOk, 'title' => 'Logo de la boutique', 'detail' => $logoOk ? 'Logo ajouté.' : 'Ajoutez un logo net et carré (Configuration › Boutique).', 'section' => 'config'],
        ['key' => 'description', 'ok' => $descLen >= NOURU_SHOP_MIN_DESCRIPTION, 'title' => 'Description', 'detail' => $descLen >= NOURU_SHOP_MIN_DESCRIPTION ? 'Description complète.' : 'Présentez la boutique en ' . NOURU_SHOP_MIN_DESCRIPTION . ' caractères au moins (' . $descLen . ' actuellement).', 'section' => 'config'],
        ['key' => 'phone', 'ok' => trim((string)$shop['numero_telephone']) !== '', 'title' => 'Téléphone de contact', 'detail' => trim((string)$shop['numero_telephone']) !== '' ? 'Téléphone renseigné.' : 'Ajoutez un numéro joignable par les clients.', 'section' => 'config'],
        ['key' => 'city', 'ok' => trim((string)$shop['ville']) !== '', 'title' => 'Ville', 'detail' => trim((string)$shop['ville']) !== '' ? 'Ville renseignée.' : 'Indiquez la ville de la boutique.', 'section' => 'config'],
        ['key' => 'products', 'ok' => $products >= NOURU_SHOP_MIN_PRODUCTS, 'title' => NOURU_SHOP_MIN_PRODUCTS . ' produits complets', 'detail' => $products . '/' . NOURU_SHOP_MIN_PRODUCTS . ' produits avec photo, prix et stock.', 'section' => 'products', 'progress' => min(1, $products / NOURU_SHOP_MIN_PRODUCTS)],
        ['key' => 'delivery', 'ok' => $deliveryOk, 'title' => 'Livraison ou retrait', 'detail' => $deliveryOk ? ($zones > 0 ? $zones . ' zone(s) de livraison.' : 'Retrait en boutique à l\'adresse indiquée.') : 'Ajoutez une zone de livraison ou une adresse pour le retrait.', 'section' => 'delivery'],
        ['key' => 'identity', 'ok' => $docOk, 'title' => 'Pièce d\'identité', 'detail' => $docOk ? 'Document reçu, vu uniquement par l\'équipe Nourú.' : 'Envoyez la pièce d\'identité du responsable de la boutique.', 'section' => 'verification'],
    ];
    $done = count(array_filter($checks, static fn($c) => $c['ok']));
    return [
        'found' => true,
        'boutique_id' => $boutiqueId,
        'name' => $name,
        'online' => (int)$shop['actif'] === 1,
        'checks' => $checks,
        'done' => $done,
        'total' => count($checks),
        'ready' => $done === count($checks),
        'status' => (string)($verification['status'] ?? 'draft'),
        'reject_reason' => (string)($verification['reject_reason'] ?? ''),
        'submitted_at' => (string)($verification['submitted_at'] ?? ''),
    ];
}
