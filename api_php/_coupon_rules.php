<?php
declare(strict_types=1);

/**
 * Règles de calcul des coupons, communes au devis et à la commande (api_mobile_orders.php).
 *
 *  - Un coupon de boutique ne réduit QUE les articles de cette boutique (avant : tout le panier, y compris
 *    les produits d'autres vendeurs, qui ne financent pas la réduction).
 *  - Un coupon limité à des produits (is_global = 0 + tbl_coupon_products) ne réduit que ces produits.
 *  - Le montant minimum se vérifie sur ces mêmes articles.
 *  - Pas de double réduction : un article déjà vendu à prix barré n'entre pas dans la base d'un coupon
 *    (sauf coupon d'un live, conçu pour les prix du live).
 *  - Les coupons « automatiques » de la boutique s'appliquent sans code ; le plus avantageux est retenu.
 */

/** Articles concernés par le coupon et leur total (prix déjà dans la devise de la commande). */
function cr_coupon_base(PDO $pdo, array $coupon, array $items): array {
    $boutiqueId = (int)($coupon['boutique_id'] ?? 0);
    $restrict = [];
    if (array_key_exists('is_global', $coupon) && (int)$coupon['is_global'] === 0 && (int)($coupon['id'] ?? 0) > 0) {
        try {
            $st = $pdo->prepare('SELECT product_id FROM tbl_coupon_products WHERE coupon_id = ?');
            $st->execute([(int)$coupon['id']]);
            $restrict = array_fill_keys(array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN) ?: []), true);
        } catch (Throwable $e) {
            $restrict = [];
        }
    }
    $base = 0.0;
    $eligible = [];
    $isLive = strtolower((string)($coupon['coupon_category'] ?? '')) === 'live' || (int)($coupon['live_id'] ?? 0) > 0;
    $onSale = [];
    if (!$isLive) {
        $pids = array_values(array_unique(array_filter(array_map(static fn($i) => (int)($i['product_id'] ?? 0), $items))));
        if ($pids) {
            try {
                $st = $pdo->prepare('SELECT p_id FROM tbl_product WHERE p_id IN (' . implode(',', array_fill(0, count($pids), '?')) . ') AND CAST(p_old_price AS DECIMAL(14,2)) > CAST(p_current_price AS DECIMAL(14,2)) AND CAST(p_current_price AS DECIMAL(14,2)) > 0');
                $st->execute($pids);
                $onSale = array_fill_keys(array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN) ?: []), true);
            } catch (Throwable $e) {
                $onSale = [];
            }
        }
    }
    foreach ($items as $item) {
        $pid = (int)($item['product_id'] ?? 0);
        if (isset($onSale[$pid])) continue;
        if ($boutiqueId > 0) {
            $itemShop = (int)($item['boutique_id'] ?? 0);
            if ($itemShop <= 0 && $pid > 0 && function_exists('nf_product_boutique')) $itemShop = (int)((nf_product_boutique($pdo, $pid) ?? [])['boutique_id'] ?? 0);
            if ($itemShop !== $boutiqueId) continue;
        }
        if ($restrict && !isset($restrict[$pid])) continue;
        $eligible[] = $item;
        $base += (float)($item['unit_price'] ?? 0) * max(0, (int)($item['quantity'] ?? 0));
    }
    return ['base' => round($base, 2), 'items' => $eligible];
}

/** Réduction d'un coupon sur une base donnée (pourcentage plafonné, ou montant fixe), jamais plus que la base. */
function cr_coupon_discount(array $coupon, float $base): float {
    if ($base <= 0) return 0.0;
    $value = (float)($coupon['discount_value'] ?? 0);
    $discount = strtolower((string)($coupon['discount_type'] ?? '')) === 'percentage' ? $base * ($value / 100) : $value;
    $max = (float)($coupon['max_discount'] ?? 0);
    if ($max > 0) $discount = min($discount, $max);
    return round(min($base, max(0.0, $discount)), 2);
}

/**
 * L'application automatique n'existait pas avant cette date : les coupons « automatiques » créés avant ne
 * réduisaient aucun paiement (anciens essais sans date de fin). Ils restent sans effet pour ne pas changer
 * les prix du jour au lendemain ; le vendeur crée un nouveau coupon automatique pour en profiter.
 */
const CR_AUTO_APPLY_SINCE = '2026-10-15 00:00:00';

/** Codes des coupons automatiques actifs des boutiques du panier (validité vérifiée ensuite par mo_coupon). */
function cr_auto_coupon_codes(PDO $pdo, array $boutiqueIds): array {
    $ids = array_values(array_unique(array_filter(array_map('intval', $boutiqueIds))));
    if (!$ids) return [];
    try {
        $st = $pdo->prepare('SELECT code FROM tbl_coupons WHERE is_automatic = 1 AND status = 1 AND boutique_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')
                             AND (start_date IS NULL OR start_date <= NOW()) AND (end_date IS NULL OR end_date >= NOW()) AND code <> \'\' AND created_at >= ?
                             ORDER BY id DESC LIMIT 20');
        $st->execute(array_merge($ids, [CR_AUTO_APPLY_SINCE]));
        return array_values(array_filter(array_map('strval', $st->fetchAll(PDO::FETCH_COLUMN) ?: [])));
    } catch (Throwable $e) {
        return [];
    }
}
