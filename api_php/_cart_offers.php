<?php
declare(strict_types=1);

/**
 * Réductions personnelles négociées.
 *
 * - Le panier du client vit en session : à chaque ajout, modification ou consultation, un instantané est recopié
 *   dans nouru_cart_snapshots pour que le vendeur voie quels clients ont ses produits en panier.
 * - Le vendeur accorde une réduction à un client sur un produit (pourcentage ou montant fixe, durée limitée) :
 *   nouru_cart_offers. Le serveur l'applique lui-même au prix (devis et commande), jamais le téléphone.
 * - L'offre est consommée par la commande qui l'utilise (status = used, used_payment_id).
 * Tables créées à la première utilisation (même principe que les autres tables nouru_*).
 */

const NCO_MAX_PERCENT = 90;

function nco_tables(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    $pdo->exec("CREATE TABLE IF NOT EXISTS nouru_cart_snapshots (
        customer_id INT NOT NULL,
        product_id INT NOT NULL,
        boutique_id INT NOT NULL DEFAULT 0,
        size_name VARCHAR(80) NOT NULL DEFAULT '',
        color_name VARCHAR(80) NOT NULL DEFAULT '',
        qty INT NOT NULL DEFAULT 1,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (customer_id, product_id, size_name, color_name),
        KEY idx_snap_boutique (boutique_id, updated_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS nouru_cart_offers (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        boutique_id INT NOT NULL,
        customer_id INT NOT NULL,
        product_id INT NOT NULL,
        discount_type VARCHAR(10) NOT NULL DEFAULT 'percent',
        discount_value DECIMAL(14,2) NOT NULL DEFAULT 0,
        base_price DECIMAL(14,2) NOT NULL DEFAULT 0,
        currency VARCHAR(5) NOT NULL DEFAULT 'CDF',
        note VARCHAR(255) NULL,
        status VARCHAR(12) NOT NULL DEFAULT 'active',
        expires_at DATETIME NULL,
        used_payment_id VARCHAR(64) NULL,
        created_by INT NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_offer_customer (customer_id, status),
        KEY idx_offer_boutique (boutique_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $done = true;
}

function nco_has_tables(PDO $pdo): bool {
    static $cache = null;
    if ($cache !== null) return $cache;
    try {
        $st = $pdo->query("SHOW TABLES LIKE 'nouru_cart_offers'");
        $found = (bool)($st && $st->fetchColumn());
        // Seule la présence est mémorisée : les tables peuvent être créées plus loin dans la même requête.
        if ($found) $cache = true;
        return $found;
    } catch (Throwable $e) {
        return false;
    }
}

/** Recopie le panier de session du client (appelé après chaque changement ou consultation du panier). */
function nco_snapshot_sync(PDO $pdo, int $customerId): void {
    if ($customerId <= 0) return;
    try {
        nco_tables($pdo);
        $ids = (array)($_SESSION['cart_p_id'] ?? []);
        $pdo->prepare('DELETE FROM nouru_cart_snapshots WHERE customer_id = ?')->execute([$customerId]);
        if (!$ids) return;
        $shop = $pdo->prepare('SELECT b.id FROM tbl_product p JOIN tbl_boutiques b ON b.nom_boutique = p.nom_boutique WHERE p.p_id = ? LIMIT 1');
        $ins = $pdo->prepare('INSERT INTO nouru_cart_snapshots (customer_id, product_id, boutique_id, size_name, color_name, qty, updated_at) VALUES (?,?,?,?,?,?,NOW())
            ON DUPLICATE KEY UPDATE qty = VALUES(qty), updated_at = NOW()');
        foreach ($ids as $i => $pid) {
            $pid = (int)$pid;
            if ($pid <= 0) continue;
            $shop->execute([$pid]);
            $bid = (int)($shop->fetchColumn() ?: 0);
            $ins->execute([$customerId, $pid, $bid, mb_substr(trim((string)($_SESSION['cart_size_name'][$i] ?? '')), 0, 80), mb_substr(trim((string)($_SESSION['cart_color_name'][$i] ?? '')), 0, 80), max(1, (int)($_SESSION['cart_p_qty'][$i] ?? 1))]);
        }
    } catch (Throwable $e) {
        error_log('cart snapshot: ' . $e->getMessage());
    }
}

/** Offre active (non expirée) du client sur ce produit, ou null. */
function nco_active_offer(PDO $pdo, int $customerId, int $productId): ?array {
    if ($customerId <= 0 || $productId <= 0 || !nco_has_tables($pdo)) return null;
    $st = $pdo->prepare("SELECT * FROM nouru_cart_offers WHERE customer_id = ? AND product_id = ? AND status = 'active'
        AND (expires_at IS NULL OR expires_at > NOW()) ORDER BY id DESC LIMIT 1");
    $st->execute([$customerId, $productId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/** Prix après réduction (jamais négatif, jamais au-dessus du prix de départ). */
function nco_apply(float $price, array $offer): float {
    $value = (float)$offer['discount_value'];
    $out = ($offer['discount_type'] ?? 'percent') === 'fixed' ? $price - $value : $price * (1 - min(NCO_MAX_PERCENT, max(0, $value)) / 100);
    return round(max(0.0, min($price, $out)), 2);
}

/** Libellé court affiché au client : « -15 % » ou « -2 000 FC ». */
function nco_label(array $offer): string {
    if (($offer['discount_type'] ?? 'percent') === 'fixed') {
        $cur = strtoupper((string)($offer['currency'] ?? 'CDF'));
        $v = (float)$offer['discount_value'];
        return '-' . ($cur === 'USD' ? number_format($v, 2, ',', ' ') . ' USD' : number_format($v, 0, ',', ' ') . ' FC');
    }
    return '-' . rtrim(rtrim(number_format((float)$offer['discount_value'], 1, ',', ''), '0'), ',') . ' %';
}

/** Payload d'offre pour l'app. */
function nco_offer_payload(array $offer, float $price): array {
    return [
        'id' => (int)$offer['id'],
        'type' => (string)$offer['discount_type'],
        'value' => (float)$offer['discount_value'],
        'label' => nco_label($offer),
        'note' => (string)($offer['note'] ?? ''),
        'expires_at' => (string)($offer['expires_at'] ?? ''),
        'original_price' => round($price, 2),
        'price' => nco_apply($price, $offer),
    ];
}

/** La commande consomme les offres appliquées à ses lignes. */
function nco_mark_used(PDO $pdo, array $items, string $paymentId): void {
    if (!nco_has_tables($pdo)) return;
    $st = $pdo->prepare("UPDATE nouru_cart_offers SET status = 'used', used_payment_id = ? WHERE id = ? AND status = 'active'");
    foreach ($items as $it) {
        $offerId = (int)($it['offer_id'] ?? 0);
        if ($offerId > 0) $st->execute([$paymentId, $offerId]);
    }
}
