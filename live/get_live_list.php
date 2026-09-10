<?php
include("../style/admin/inc/config.php");

// Récupérer tous les lives actifs
$stmt = $pdo->prepare("SELECT l.live_id, l.title, l.started_at FROM tbl_lives l WHERE l.status='live' ORDER BY l.started_at DESC");
$stmt->execute();
$lives = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les produits de chaque live
foreach($lives as &$live){
        // First, try to fetch per-variant entries (prefer variants with stock and active)
        $stmt2 = $pdo->prepare(
            "SELECT v.id AS variant_id, lp.id AS live_product_id, lp.product_id, p.p_name, p.p_featured_photo, v.color_id, c.color_name, c.color_code, v.size_id, s.size_name, v.stock_live, v.price_live, lp.is_pinned
             FROM tbl_live_product_variants v
             JOIN tbl_live_products lp ON v.live_product_id = lp.id
             JOIN tbl_product p ON lp.product_id = p.p_id
             LEFT JOIN tbl_color c ON c.color_id = v.color_id
             LEFT JOIN tbl_size s ON s.size_id = v.size_id
             WHERE lp.live_id = ? AND v.active = 1 AND NOT (v.stock_live = 0 AND v.price_live IS NULL)
             ORDER BY lp.is_pinned DESC, lp.id ASC, v.id ASC"
        );
        $stmt2->execute([$live['live_id']]);
        $variants = $stmt2->fetchAll(PDO::FETCH_ASSOC);

        // If there are variants matching criteria, expose them as the products list (variant-first)
        if(!empty($variants)){
            // normalize keys expected by client (keep price_live/stock_live names)
            foreach($variants as &$v){
                $v['price_live'] = $v['price_live'];
                $v['stock_live'] = $v['stock_live'];
                // keep p_name and p_featured_photo
            }
            $live['products'] = $variants;
        } else {
            // Fallback: select live_products rows (no matching variants)
            $stmt3 = $pdo->prepare(
                "SELECT p.p_id AS product_id, p.p_name, p.p_featured_photo, lp.id AS live_product_id, lp.price_live, lp.stock_live, lp.is_pinned
                 FROM tbl_live_products lp
                 JOIN tbl_product p ON lp.product_id = p.p_id
                 WHERE lp.live_id = ? AND NOT (lp.stock_live = 0 AND lp.price_live IS NULL)
                 ORDER BY lp.is_pinned DESC, lp.id ASC"
            );
            $stmt3->execute([$live['live_id']]);
            $live['products'] = $stmt3->fetchAll(PDO::FETCH_ASSOC);
        }

    // add demo flags for promos/popularity when missing (replace with real logic)
    foreach($live['products'] as &$p){
        if(!isset($p['is_flash'])) $p['is_flash'] = rand(0,1); // placeholder
        if(!isset($p['popularity'])) $p['popularity'] = rand(0,100);
    }

    // Ajouter une vidéo pour chaque live (chemin relatif au dossier live/)
    $live['video'] = "assets/fake-live" . rand(1,4) . ".mp4"; // placeholder

    // Informations additionnelles pour l'UI
    $live['vendor_name'] = isset($live['vendor_name']) ? $live['vendor_name'] : 'Boutique';
    // viewer_count placeholder (à remplacer par métriques réelles)
    $live['viewer_count'] = rand(10,200);
    // durée en secondes depuis le démarrage (si disponible)
    $live['duration_seconds'] = isset($live['started_at']) ? (time() - strtotime($live['started_at'])) : 0;
}

header('Content-Type: application/json');
echo json_encode($lives);
