<?php
session_start();
include("style/admin/inc/config.php");

// Compression GZIP si supportée
if(!ob_start("ob_gzhandler")) ob_start();

header('Content-Type: application/json; charset=utf-8');

// Logs de debug - DÉSACTIVÉ pour performance
$debug = false;
function debug_log($message) {
    global $debug;
    if($debug) {
        error_log("[FILTRAGE DEBUG] " . $message);
    }
}

try {
    debug_log("=== DEBUT REQUETE AJAX ===");
    debug_log("POST data: " . json_encode($_POST));
    $id_boutique = intval($_POST['id_boutique'] ?? 0);
    $cust_id = intval($_POST['cust_id'] ?? ($_SESSION['customer']['cust_id'] ?? 0));
    $categorie = trim($_POST['categorie'] ?? '');
    $tri = trim($_POST['tri'] ?? '');
    $recherche = trim($_POST['recherche'] ?? '');
    $offre = $_POST['offre'] ?? '';
    $recommande = trim($_POST['recommande'] ?? '');
    $page = max(1, intval($_POST['page'] ?? 1));
    $limit = 20;
    $offset = ($page - 1) * $limit;
    
    debug_log("Parametres recus:");
    debug_log("  - id_boutique: $id_boutique");
    debug_log("  - categorie: '$categorie' (type: " . gettype($categorie) . ")");
    debug_log("  - tri: '$tri'");
    debug_log("  - recherche: '$recherche'");
    debug_log("  - offre: '$offre'");
    debug_log("  - recommande: '$recommande'");
    debug_log("  - page: $page, limit: $limit, offset: $offset");

    if (!$id_boutique) {
        echo json_encode(['status' => 'error', 'message' => 'Boutique non spécifiée', 'html' => "<div class='col-12 text-center text-danger'>Boutique non spécifiée</div>", 'has_more' => false, 'rows_count' => 0, 'total' => 0]);
        exit;
    }

    // Cache de la boutique en session pour éviter requête répétée
    $cache_key = 'boutique_name_' . $id_boutique;
    if (isset($_SESSION[$cache_key])) {
        $nom_boutique = $_SESSION[$cache_key];
        debug_log("Boutique recuperee du cache: $nom_boutique");
    } else {
        $stmt = $pdo->prepare("SELECT nom_boutique FROM tbl_boutiques WHERE id = ?");
        $stmt->execute([$id_boutique]);
        $nom_boutique = $stmt->fetchColumn();
        if (!$nom_boutique) {
            debug_log("ERREUR: Boutique introuvable (ID: $id_boutique)");
            echo json_encode(['status' => 'error', 'message' => 'Boutique introuvable', 'html' => "<div class='col-12 text-center text-danger'>Boutique introuvable</div>", 'has_more' => false, 'rows_count' => 0, 'total' => 0]);
            exit;
        }
        $_SESSION[$cache_key] = $nom_boutique;
        debug_log("Boutique mise en cache: $nom_boutique");
    }

    // ===== Fonction carte produit optimisée (génération HTML minifiée) =====
    function product_card_html($p, $ratingsCache)
    {
        global $debug; // Déclaration de la variable globale
        
        $photo = htmlspecialchars($p['p_featured_photo'] ?: 'default.jpg', ENT_QUOTES);
        $name = htmlspecialchars($p['p_name'], ENT_QUOTES);
        $p_id = (int)$p['p_id'];
        $current_price = floatval($p['p_current_price'] ?? 0);
        $old_price = floatval($p['p_old_price'] ?? 0);
        $offre_speciale = intval($p['offre_speciale'] ?? 0);
        $end_date = $p['end_date'] ?? null;
        
        // Vérifier si l'offre est encore valide (end_date dans le futur)
        $offre_active = false;
        if ($offre_speciale == 1 && !empty($end_date)) {
            $timestamp_fin = strtotime($end_date);
            $offre_active = ($timestamp_fin && $timestamp_fin > time());
        }
        
        $badge = $offre_active ? '<span class="badge bg-danger ms-1">Offre</span>' : '';

        // Affichage des prix : afficher les 2 prix si old_price existe et est différent
        $price_html = '';
        
        // Si old_price existe ET est différent de current_price, afficher les 2 prix
        if ($old_price > 0 && $old_price != $current_price) {
            // DEUX PRIX : prix barré (old) + prix actuel (current) en rouge
            $formatted_old_price = number_format($old_price, 0, ',', ' ');
            $formatted_current_price = number_format($current_price, 0, ',', ' ');
            $price_html = '<del class="old-price">$' . $formatted_old_price . '</del> <span class="new-price">$' . $formatted_current_price . '</span>';
            
            if ($debug) {
                error_log("✅ Produit #$p_id DEUX PRIX: old_price=$old_price (barré) → current_price=$current_price (rouge)");
            }
        } else {
            // UN SEUL PRIX : afficher uniquement current_price
            $formatted_current_price = number_format($current_price, 0, ',', ' ');
            $price_html = '<span class="single-price">$' . $formatted_current_price . '</span>';
            
            if ($debug) {
                error_log("⚪ Produit #$p_id UN SEUL PRIX: $current_price (old_price=$old_price)");
            }
        }

        // Récupération des ratings depuis le cache
        $avg_rating = $ratingsCache[$p_id]['avg'] ?? 0;
        $review_count = $ratingsCache[$p_id]['count'] ?? 0;
        $rating_percent = ($avg_rating / 5) * 100;

        // Countdown HTML (optimisé avec séparation des unités)
        $countdown_html = '';
        if (!empty($p['end_date']) && $p['offre_speciale'] == 1) {
            $ts = strtotime($p['end_date']);
            // Ne générer le countdown que si l'offre n'est pas encore expirée
            if ($ts && $ts > time()) {
                $until = date('Y/m/d H:i:s', $ts);
                $countdown_html = '<div class="product-countdown-container"><div class="product-countdown" data-until="' . htmlspecialchars($until, ENT_QUOTES) . '" data-product-id="' . $p_id . '"><span class="countdown-icon">⏱</span><div class="countdown-units"><span class="countdown-unit"><span class="countdown-value" data-type="days">00</span><span class="countdown-label">j</span></span><span class="countdown-separator">:</span><span class="countdown-unit"><span class="countdown-value" data-type="hours">00</span><span class="countdown-label">h</span></span><span class="countdown-separator">:</span><span class="countdown-unit"><span class="countdown-value" data-type="mins">00</span><span class="countdown-label">m</span></span><span class="countdown-separator">:</span><span class="countdown-unit"><span class="countdown-value" data-type="secs">00</span><span class="countdown-label">s</span></span></div></div></div>';
                
                // Log de debug (peut être retiré en production)
                if($debug) {
                    debug_log("Countdown généré pour produit #$p_id: end_date={$p['end_date']}, until=$until");
                }
            } else {
                // Offre expirée : ne pas afficher de countdown
                if($debug) {
                    debug_log("Countdown NON généré pour produit #$p_id: offre expirée (ts=$ts, time=".time().")");
                }
            }
        }

        // HTML minifié pour réduire la bande passante
        return '<div class="product-wrap"><div class="product product-simple text-center"><figure class="product-media"><a href="cart.php?id=' . $p_id . '"><img src="boutique/admin_fin/assets/uploads/' . $photo . '" alt="' . $name . '" width="300" height="338" loading="lazy"/></a>' . $countdown_html . '<div class="product-action-vertical"><a href="#" class="btn-product-icon btn-wishlist w-icon-heart" data-product-id="' . $p_id . '"></a><a href="#" class="btn-product-icon btn-compare w-icon-compare" data-product-id="' . $p_id . '"></a></div><div class="product-action"><a href="#" class="btn-product btn-quickview" data-product-id="' . $p_id . '" title="Aperçu rapide">Aperçu</a></div></figure><div class="product-details"><h4 class="product-name"><a href="cart.php?id=' . $p_id . '">' . $name . '</a> ' . $badge . '</h4><div class="ratings-container"><div class="ratings-full"><span class="ratings" style="width:' . $rating_percent . '%"></span><span class="tooltiptext tooltip-top">' . $avg_rating . '</span></div><a href="cart.php?id=' . $p_id . '" class="rating-reviews">(' . $review_count . ')</a></div><div class="product-pa-wrapper"><div class="product-price">' . $price_html . '</div><div class="product-action"><button type="button" data-id="' . $p_id . '" class="btn-add-to-cart btn-cart btn-product btn-link">Ajouter</button></div></div></div></div></div>';
    }

    // ===== Traitement ajout au panier (si appelé via ce endpoint) =====
    // IMPORTANT: si tu veux un endpoint séparé pour add_to_cart, je te le fournis.
    if (isset($_POST['form_add_to_cart'])) {

        $p_id = (int)($_REQUEST['id'] ?? 0);
        $p_qty = max(1, intval($_POST['p_qty'] ?? 1));
        $nom_boutique_from_request = $_GET['boutique'] ?? '';

        // Vérification du produit et du stock
        $stmtProd = $pdo->prepare("SELECT p_qty, p_name, p_featured_photo FROM tbl_product WHERE p_id = ?");
        $stmtProd->execute([$p_id]);
        $product = $stmtProd->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            echo json_encode(['status' => 'error', 'message' => 'Produit introuvable.']);
            exit;
        }

        $current_p_qty = (int)$product['p_qty'];
        if ($p_qty > $current_p_qty) {
            echo json_encode(['status' => 'error', 'message' => "Désolé ! Il n'y a que $current_p_qty article(s) en stock."]);
            exit;
        }

        // Initialiser le panier en session si nécessaire
        if (!isset($_SESSION['cart_p_id']) || !is_array($_SESSION['cart_p_id'])) {
            $_SESSION['cart_p_id'] = [];
            $_SESSION['cart_size_id'] = [];
            $_SESSION['cart_size_name'] = [];
            $_SESSION['cart_color_id'] = [];
            $_SESSION['cart_color_name'] = [];
            $_SESSION['cart_p_qty'] = [];
            $_SESSION['cart_p_current_price'] = [];
            $_SESSION['cart_p_name'] = [];
            $_SESSION['cart_p_featured_photo'] = [];
            $_SESSION['cart_p_boutiques'] = [];
        }

        $size_id = intval($_POST['size_id'] ?? 0);
        $color_id = intval($_POST['color_id'] ?? 0);

        // Vérifier doublon
        foreach ($_SESSION['cart_p_id'] as $idx => $id) {
            if ($id == $p_id && ($_SESSION['cart_size_id'][$idx] ?? 0) == $size_id && ($_SESSION['cart_color_id'][$idx] ?? 0) == $color_id) {
                echo json_encode(['status' => 'error', 'message' => 'Ce produit est déjà ajouté au panier.']);
                exit;
            }
        }

        // Récupérer noms taille/couleur (si présent)
        $size_name = '';
        $color_name = '';
        if ($size_id) {
            $s = $pdo->prepare("SELECT size_name FROM tbl_size WHERE size_id = ?");
            $s->execute([$size_id]);
            $size_name = $s->fetchColumn() ?: '';
        }
        if ($color_id) {
            $c = $pdo->prepare("SELECT color_name FROM tbl_color WHERE color_id = ?");
            $c->execute([$color_id]);
            $color_name = $c->fetchColumn() ?: '';
        }

        // Ajouter au panier
        $_SESSION['cart_p_id'][] = $p_id;
        $_SESSION['cart_size_id'][] = $size_id;
        $_SESSION['cart_size_name'][] = $size_name;
        $_SESSION['cart_color_id'][] = $color_id;
        $_SESSION['cart_color_name'][] = $color_name;
        $_SESSION['cart_p_qty'][] = $p_qty;
        $_SESSION['cart_p_current_price'][] = $_POST['p_current_price'] ?? 0;
        $_SESSION['cart_p_name'][] = $_POST['p_name'] ?? $product['p_name'] ?? '';
        $_SESSION['cart_p_featured_photo'][] = $_POST['p_featured_photo'] ?? $product['p_featured_photo'] ?? '';
        $_SESSION['cart_p_boutiques'][] = $nom_boutique_from_request;

        echo json_encode(['status' => 'success', 'message' => 'Le produit a été ajouté au panier avec succès !']);
        exit;
    }

    // ===== Nettoyage automatique des offres expirées AVANT d'afficher les produits =====
    try {
        $cleanupStmt = $pdo->prepare("
            UPDATE tbl_product 
            SET offre_speciale = 0, 
                p_current_price = CASE WHEN p_old_price > 0 THEN p_old_price ELSE p_current_price END,
                p_old_price = 0,
                pourcentage_promo = 0
            WHERE nom_boutique = :boutique 
            AND offre_speciale = 1 
            AND end_date <= NOW()
        ");
        $cleanupStmt->execute([':boutique' => $nom_boutique]);
        $cleaned_count = $cleanupStmt->rowCount();
        
        if ($cleaned_count > 0) {
            debug_log("✅ Nettoyage automatique: $cleaned_count offre(s) expirée(s) restaurée(s)");
        }
    } catch (Exception $e) {
        debug_log("⚠️ Erreur lors du nettoyage automatique: " . $e->getMessage());
    }

    // ===== Construire requête principale (ultra-simplifiée pour éviter les timeouts) =====
    $sql = "SELECT p.* FROM tbl_product p WHERE p.nom_boutique = :boutique AND p.p_is_active = 1";
    $params = [':boutique' => $nom_boutique];
    
    debug_log("Construction requete SQL...");

    // Filtrage par catégorie
    if (!empty($categorie) && $categorie !== '0' && $categorie !== 'null') { 
        $sql .= " AND p.tcat_id = :cat"; 
        $params[':cat'] = intval($categorie);
        debug_log("Filtre categorie applique: " . intval($categorie));
    } else {
        debug_log("Pas de filtre categorie (valeur vide ou 'Toutes')");
    }
    
    // Filtrage par offres
    if ($offre !== '' && $offre !== null && $offre !== 'null') { 
        $sql .= " AND p.offre_speciale = :offre"; 
        $params[':offre'] = intval($offre);
        debug_log("Filtre offre applique: " . intval($offre));
    }
    
    // Filtrage par type (recommandé/populaire/nouveaux)
    if (!empty($recommande)) {
        if ($recommande === '1') {
            // Produits recommandés (is_featured = 1)
            $sql .= " AND p.is_featured = 1";
            debug_log("Filtre recommande applique");
        } elseif ($recommande === 'populaire') {
            // Produits populaires (tri par nombre de ventes/vues)
            // On utilisera le tri plus tard
            debug_log("Filtre populaire applique");
        } elseif ($recommande === 'nouveaux') {
            // Nouveautés (produits des 30 derniers jours)
            $sql .= " AND p.date_publication >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            debug_log("Filtre nouveaux applique");
        }
    }
    
    // Recherche par nom
    if (!empty($recherche)) { 
        $sql .= " AND p.p_name LIKE :q"; 
        $params[':q'] = "%" . $recherche . "%";
        debug_log("Recherche appliquee: $recherche");
    }

    // Tri optimisé
    if (!empty($recommande) && $recommande === 'populaire') {
        // Pour populaires, trier par nombre de vues ou ventes (simuler avec p_id DESC)
        $sql .= " ORDER BY p.p_total_view DESC, p.p_id DESC";
    } else {
        switch ($tri) {
            case 'recent': $sql .= " ORDER BY p.p_id DESC"; break;
            case 'prix_asc': $sql .= " ORDER BY p.p_current_price ASC"; break;
            case 'prix_desc': $sql .= " ORDER BY p.p_current_price DESC"; break;
            default: $sql .= " ORDER BY p.p_id DESC"; break;
        }
    }
    debug_log("Tri applique: " . ($tri ?: 'par defaut'));

    // ===== Total produits (requête simplifiée) =====
    $countSql = "SELECT COUNT(DISTINCT p.p_id) FROM tbl_product p WHERE p.nom_boutique = :boutique AND p.p_is_active = 1";
    $countParams = [':boutique' => $nom_boutique];
    
    if (!empty($categorie) && $categorie !== '0' && $categorie !== 'null') {
        $countSql .= " AND p.tcat_id = :cat";
        $countParams[':cat'] = intval($categorie);
    }
    if ($offre !== '' && $offre !== null && $offre !== 'null') {
        $countSql .= " AND p.offre_speciale = :offre";
        $countParams[':offre'] = intval($offre);
    }
    if (!empty($recommande)) {
        if ($recommande === '1') {
            $countSql .= " AND p.is_featured = 1";
        } elseif ($recommande === 'nouveaux') {
            $countSql .= " AND p.date_publication >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        }
    }
    if (!empty($recherche)) {
        $countSql .= " AND p.p_name LIKE :q";
        $countParams[':q'] = "%" . $recherche . "%";
    }

    $stmtCount = $pdo->prepare($countSql);
    $stmtCount->execute($countParams);
    $total = (int)$stmtCount->fetchColumn();
    
    debug_log("Total produits trouves: $total");
    debug_log("SQL COUNT: $countSql");
    debug_log("Params COUNT: " . json_encode($countParams));

    // ===== Pagination =====
    $sql .= " LIMIT :offset, :limit";
    $stmt = $pdo->prepare($sql);

    // binder les paramètres nommés
    foreach ($params as $k => $v) {
        if(is_int($v)) {
            $stmt->bindValue($k, $v, PDO::PARAM_INT);
        } else {
            $stmt->bindValue($k, $v);
        }
    }
    // binder offset/limit en INT
    $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);

    if(!$stmt->execute()){
        debug_log("ERREUR SQL: " . print_r($stmt->errorInfo(), true));
        error_log('SQL Error: ' . print_r($stmt->errorInfo(), true));
        throw new Exception('Erreur lors de l\'exécution de la requête SQL');
    }
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    debug_log("Produits recuperes: " . count($rows));
    debug_log("SQL: $sql");
    debug_log("Params: " . json_encode($params));

    // ===== Pré-chargement des ratings pour tous les produits (1 seule requête) =====
    $ratingsCache = [];
    if(!empty($rows)){
        $productIds = array_column($rows, 'p_id');
        $placeholders = str_repeat('?,', count($productIds) - 1) . '?';
        $ratingStmt = $pdo->prepare("
            SELECT p_id, AVG(rating) as avg, COUNT(*) as cnt 
            FROM tbl_rating 
            WHERE p_id IN ($placeholders) 
            GROUP BY p_id
        ");
        $ratingStmt->execute($productIds);
        while($row = $ratingStmt->fetch(PDO::FETCH_ASSOC)){
            $ratingsCache[$row['p_id']] = [
                'avg' => round($row['avg'], 1),
                'count' => (int)$row['cnt']
            ];
        }
    }

    // ===== Génération du HTML (optimisée avec buffer) =====
    ob_start();
    foreach ($rows as $p) {
        echo product_card_html($p, $ratingsCache);
    }
    $html = ob_get_clean();

    $rows_count = count($rows);
    $has_more = ($offset + $limit) < $total;
    
    if ($total === 0) {
        $html = "<div class='col-12 text-center text-muted py-4'>Aucun produit trouvé.</div>";
    }

    // Compression du JSON pour réduire la bande passante
    $response = [
        'status' => 'success',
        'html' => $html,
        'has_more' => $has_more,
        'total' => $total,
        'rows_count' => $rows_count
    ];
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;

} catch (Exception $e) {
    http_response_code(500);
    error_log('Erreur ajax_filtre_boutique: ' . $e->getMessage());
    echo json_encode([
        'status' => 'error', 
        'message' => 'Erreur serveur. Veuillez réessayer.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
?>
