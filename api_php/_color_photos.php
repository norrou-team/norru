<?php
declare(strict_types=1);

/**
 * Photos par couleur d'un produit : le vendeur ajoute des photos nommées par couleur (« Noir », « Rouge »…) ;
 * sur la fiche, choisir une couleur affiche ses photos en image principale.
 * Table créée à la première publication qui en contient (même principe que les autres tables nouru_*).
 */

const NOURU_COLOR_PHOTOS_MAX_COLORS = 12;
const NOURU_COLOR_PHOTOS_MAX_PER_COLOR = 6;

function ncp_table_exists(PDO $pdo): bool {
    try {
        $st = $pdo->query("SHOW TABLES LIKE 'nouru_product_color_photos'");
        return (bool)($st && $st->fetchColumn());
    } catch (Throwable $e) {
        return false;
    }
}

function ncp_ensure_table(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS nouru_product_color_photos (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        p_id INT NOT NULL,
        color_name VARCHAR(80) NOT NULL,
        photo VARCHAR(500) NOT NULL,
        sort_order INT NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_color_photos_product (p_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

/** Nettoie l'entrée [{color, photos: [url…]}] : noms courts, URL http(s) ou chemins relatifs, limites. */
function ncp_clean_groups($raw): array {
    if (is_string($raw)) $raw = json_decode($raw, true);
    if (!is_array($raw)) return [];
    $out = [];
    foreach ($raw as $group) {
        if (!is_array($group) || count($out) >= NOURU_COLOR_PHOTOS_MAX_COLORS) continue;
        $color = trim(preg_replace('/\s+/u', ' ', (string)($group['color'] ?? '')) ?? '');
        if ($color === '' || mb_strlen($color) > 80) continue;
        $photos = [];
        foreach ((array)($group['photos'] ?? []) as $photo) {
            $photo = trim((string)$photo);
            if ($photo === '' || strlen($photo) > 500 || str_contains($photo, '..')) continue;
            if (!preg_match('#^(https?://|src/uploads/|uploads/|boutique/)#i', $photo)) continue;
            $photos[$photo] = $photo;
            if (count($photos) >= NOURU_COLOR_PHOTOS_MAX_PER_COLOR) break;
        }
        $key = mb_strtolower($color);
        if ($photos && !isset($out[$key])) $out[$key] = ['color' => $color, 'photos' => array_values($photos)];
    }
    return array_values($out);
}

/** Remplace les photos par couleur du produit (liste vide = suppression). */
function ncp_save(PDO $pdo, int $productId, $raw): void {
    if ($productId <= 0) return;
    $groups = ncp_clean_groups($raw);
    if (!$groups && !ncp_table_exists($pdo)) return;
    ncp_ensure_table($pdo);
    $pdo->prepare('DELETE FROM nouru_product_color_photos WHERE p_id = ?')->execute([$productId]);
    $ins = $pdo->prepare('INSERT INTO nouru_product_color_photos (p_id, color_name, photo, sort_order) VALUES (?, ?, ?, ?)');
    $order = 0;
    foreach ($groups as $g) {
        foreach ($g['photos'] as $photo) $ins->execute([$productId, $g['color'], $photo, $order++]);
    }
}

/** [{color, photos: [url…]}] dans l'ordre saisi ; $toUrl rend chaque photo affichable. */
function ncp_load(PDO $pdo, int $productId, ?callable $toUrl = null): array {
    if ($productId <= 0 || !ncp_table_exists($pdo)) return [];
    $st = $pdo->prepare('SELECT color_name, photo FROM nouru_product_color_photos WHERE p_id = ? ORDER BY sort_order ASC, id ASC');
    $st->execute([$productId]);
    $groups = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
        $key = mb_strtolower((string)$r['color_name']);
        if (!isset($groups[$key])) $groups[$key] = ['color' => (string)$r['color_name'], 'photos' => []];
        $url = $toUrl ? $toUrl((string)$r['photo']) : (string)$r['photo'];
        if ($url) $groups[$key]['photos'][] = $url;
    }
    return array_values(array_filter($groups, static fn($g) => $g['photos']));
}
