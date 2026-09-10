<?php
/**
 * AUTOCOMPLETION ULTRA-INTELLIGENTE V3 - HAUTE GAMME
 * Utilise: Analytics, Vectors, Attributs, Dictionnaire, Types Boutiques
 */
require_once('admin/inc/config.php');

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');


$term = isset($_GET['term']) ? trim($_GET['term']) : '';

// Nouvelle intégration : si le paramètre 'ai' est présent, utiliser l'API Python avancée
if (isset($_GET['ai']) && $_GET['ai'] === '1' && strlen($term) > 0) {
    // Appel API Python (FastAPI) — essayer plusieurs hôtes et toujours renvoyer du JSON
    $hosts = [
        'http://127.0.0.1:8000/search',
        'http://localhost:8000/search'
    ];
    $payload = json_encode(['keyword' => $term]);
    $lastError = '';
    $response = false;

    foreach ($hosts as $api_url) {
        $ch = curl_init($api_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        // timeouts courts pour ne pas bloquer l'UI
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 3);
        $resp = curl_exec($ch);
        $errno = curl_errno($ch);
        $err = curl_error($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($resp !== false && $http_code >= 200 && $http_code < 300) {
            // vérifier que la réponse est bien du JSON
            $dec = json_decode($resp, true);
            if ($dec !== null) {
                // Réordonner pour mettre corrections/synonymes/suggestions contextuelles en haut
                $priority_types = ['correction', 'synonyme', 'promotion', 'nouveaute'];
                $prioritaires = [];
                $autres = [];
                foreach ($dec as $item) {
                    if (isset($item['type']) && in_array($item['type'], $priority_types)) {
                        $prioritaires[] = $item;
                    } else {
                        $autres[] = $item;
                    }
                }
                $final = array_merge($prioritaires, $autres);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode($final, JSON_UNESCAPED_UNICODE);
                exit;
            } else {
                $lastError = 'Invalid JSON from AI (' . $api_url . ')';
                error_log($lastError . ' - resp: ' . substr($resp, 0, 200));
            }
        } else {
            $lastError = 'CURL ' . $errno . ' from ' . $api_url . ' - ' . $err . ' - HTTP ' . $http_code;
            error_log($lastError);
        }
    }

    // Si on arrive ici, aucune réponse AI valable — renvoyer JSON d'erreur clair
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'API IA non disponible', 'detail' => $lastError], JSON_UNESCAPED_UNICODE);
    exit;
}


$results = [];

// Helper debug tracker (use &debug=1 to see counts per section)
$debug = [];
function dbg_record($name, $beforeCount) {
    global $results, $debug;
    $debug[$name] = count($results) - $beforeCount;
}

// 1. CONSEILLER COMMERCIAL INTELLIGENT - Suggestion personnalisée enrichie
if (isset($_GET['cust_id']) && $_GET['cust_id']) {
    $cust_id = $_GET['cust_id'];
    // Analyse des intentions et préférences récentes
    $stmt = $pdo->prepare("
        SELECT event_type, event_value, COUNT(*) as freq
        FROM tbl_analytics_events
        WHERE cust_id = ? AND DATE(created_at) >= DATE_SUB(NOW(), INTERVAL 90 DAY)
        GROUP BY event_type, event_value
        ORDER BY freq DESC
        LIMIT 1
    ");
    $stmt->execute([$cust_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $intent = $row['event_type'];
        $last_value = $row['event_value'];
        $results[] = [
            'label' => '🤖 Conseil IA: Vous cherchez souvent "' . $last_value . '" (' . $intent . ')',
            'value' => $last_value,
            'type' => 'advisor',
            'info' => 'Suggestion basée sur votre activité récente',
            'icon' => '🤖',
            'priority' => 1200,
            'url' => 'products.php?search=' . urlencode($last_value)
        ];
    }
    // Feedback implicite : produits les plus cliqués/ajoutés au panier
    $stmt = $pdo->prepare("
        SELECT p.p_id, p.p_name, COUNT(*) as freq
        FROM tbl_analytics_events e
        JOIN tbl_product p ON e.p_id = p.p_id
        WHERE e.cust_id = ? AND e.event_type IN ('click', 'add_to_cart')
        GROUP BY p.p_id, p.p_name
        ORDER BY freq DESC
        LIMIT 3
    ");
    $stmt->execute([$cust_id]);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $results[] = [
            'label' => '⭐ Produit populaire pour vous : ' . $row['p_name'],
            'value' => $row['p_name'],
            'type' => 'popular',
            'icon' => '⭐',
            'priority' => 1250,
            'url' => 'products.php?id=' . $row['p_id']
        ];
    }
}

// 1bis. Recherche populaire globale (affichée en haut)
$popular_searches = [];
$stmt = $pdo->prepare("
    SELECT event_value as term, COUNT(*) as frequency
    FROM tbl_analytics_events
    WHERE event_type = 'search' AND LENGTH(event_value) > 2
    AND DATE(created_at) >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY event_value
    ORDER BY frequency DESC
    LIMIT 5
");
$stmt->execute();
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $popular_searches[] = [
        'label' => '🔥 Recherche populaire : ' . $row['term'],
        'value' => $row['term'],
        'type' => 'trending',
        'icon' => '🔥',
        'priority' => 1400,
        'url' => 'products.php?search=' . urlencode($row['term'])
    ];
}
// On affiche les recherches populaires en premier
$results = array_merge($popular_searches, $results);



$term_escaped = '%' . $term . '%';
$term_start = $term . '%';
$term_normalized = strtolower(preg_replace('/[^a-zA-Z0-9\s]/', '', $term));

// Normalisation sans accents (PHP-side) pour fallback
function remove_accents_php($str) {
    $out = $str;
    // Try iconv transliteration first
    if (function_exists('iconv')) {
        $tmp = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $str);
        if ($tmp !== false) $out = $tmp;
    }
    // Fallback replacements
    $out = preg_replace('/[^A-Za-z0-9\s]/', '', $out);
    return $out;
}

$term_noaccent = remove_accents_php($term);
$term_noaccent_escaped = '%' . $term_noaccent . '%';

// Clean term: remove non-letter/number characters (handles @, #, punctuation)
$term_clean = preg_replace('/[^\p{L}\p{N}\s]/u', '', $term);
$term_clean_escaped = '%' . $term_clean . '%';
$term_clean_start = $term_clean . '%';

// Build SQL expression that lower-cases and replaces common accented characters
function build_unaccent_sql($col) {
    $expr = "LOWER($col)";
    $repl = [
        'é' => 'e','è' => 'e','ê' => 'e','ë' => 'e',
        'à' => 'a','á' => 'a','â' => 'a','ã' => 'a','ä' => 'a','å' => 'a',
        'î' => 'i','ï' => 'i','ì' => 'i','í' => 'i',
        'ô' => 'o','ö' => 'o','ò' => 'o','ó' => 'o','õ' => 'o',
        'ù' => 'u','ú' => 'u','û' => 'u','ü' => 'u',
        'ç' => 'c','ñ' => 'n','ÿ' => 'y','œ' => 'oe','æ' => 'ae'
    ];
    foreach ($repl as $k => $v) {
        $expr = "REPLACE($expr, '$k', '$v')";
    }
    return $expr;
}

// Correction orthographique et suggestion de phrase
function correct_phrase($input) {
    // Corrections simples (peu coûteuses, à enrichir selon besoins)
    $corrections = [
        'montre femmee' => 'montre femme',
        'montre famme' => 'montre femme',
        'montre famne' => 'montre femme',
        'cadeu' => 'cadeau',
        'cadeauxx' => 'cadeau',
        'aniversaire' => 'anniversaire',
        'anniveraire' => 'anniversaire',
        'hommme' => 'homme',
        'hommme' => 'homme',
        'enfantte' => 'enfant',
        'enfent' => 'enfant',
        'prommo' => 'promo',
        'promoo' => 'promo',
        'luxxe' => 'luxe',
        'lux' => 'luxe',
        'sportt' => 'sport',
        'spor' => 'sport',
        'fet' => 'fête',
        'fete' => 'fête',
        'accéssoire' => 'accessoire',
        'accessoir' => 'accessoire',
        'boitte' => 'boîte',
        'boite' => 'boîte',
        'bijou' => 'bijoux',
        'bijouxx' => 'bijoux',
        'collier' => 'colliers',
        'bracelet' => 'bracelets',
        'valentin' => 'Saint-Valentin',
        'noel' => 'Noël',
        'nouvel an' => 'Nouvel An',
        'ete' => 'été',
        'hiver' => 'hiver',
        'printemp' => 'printemps',
        'automnne' => 'automne',
    ];
    foreach ($corrections as $wrong => $right) {
        if (stripos($input, $wrong) !== false) {
            return str_ireplace($wrong, $right, $input);
        }
    }
    return $input;
}

$corrected_term = correct_phrase($term);
if ($corrected_term !== $term) {
    $results[] = [
        'label' => '🔎 Correction : "' . $corrected_term . '"',
        'value' => $corrected_term,
        'type' => 'correction',
        'icon' => '🔎',
        'priority' => 1500,
        'url' => 'products.php?search=' . urlencode($corrected_term)
    ];
}

// Suggestions et corrections toujours affichées
if (strlen($term) > 0) {
    // Correction orthographique simple
    $corrections = [
        'montre famme' => 'montre femme',
        'parfumm' => 'parfum',
        'chaussurre' => 'chaussure',
        'robee' => 'robe',
        'sacc' => 'sac',
        'iphonne' => 'iphone',
        'samsong' => 'samsung',
        'beute' => 'beauté',
        'vetement' => 'vêtement',
        'maisonn' => 'maison'
    ];
    $term_lower = strtolower($term);
    foreach ($corrections as $wrong => $right) {
        if (strpos($term_lower, $wrong) !== false) {
            $results[] = [
                'label' => '🔎 Correction : "' . $right . '"',
                'value' => $right,
                'type' => 'correction',
                'icon' => '🔎',
                'priority' => 1700,
                'url' => 'products.php?search=' . urlencode($right)
            ];
        }
    }
    // Suggestions tendances et catégories
    $results[] = [
        'label' => '🔥 Promotions et Soldes',
        'value' => 'promotions',
        'type' => 'suggestion',
        'icon' => '🔥',
        'priority' => 1600,
        'url' => 'products.php?tag=promo'
    ];
    $results[] = [
        'label' => '🆕 Nouveautés',
        'value' => 'nouveautés',
        'type' => 'suggestion',
        'icon' => '🆕',
        'priority' => 1590,
        'url' => 'products.php?tag=nouveau'
    ];
    $results[] = [
        'label' => '⭐ Best-sellers',
        'value' => 'best-sellers',
        'type' => 'suggestion',
        'icon' => '⭐',
        'priority' => 1580,
        'url' => 'products.php?tag=best'
    ];
    $results[] = [
        'label' => '👗 Mode & Vêtements',
        'value' => 'mode',
        'type' => 'suggestion',
        'icon' => '👗',
        'priority' => 1570,
        'url' => 'products.php?category=Mode'
    ];
    $results[] = [
        'label' => '💄 Beauté & Bien-être',
        'value' => 'beauté',
        'type' => 'suggestion',
        'icon' => '💄',
        'priority' => 1560,
        'url' => 'products.php?category=Beauté'
    ];
    $results[] = [
        'label' => '🏠 Maison & Déco',
        'value' => 'maison',
        'type' => 'suggestion',
        'icon' => '🏠',
        'priority' => 1550,
        'url' => 'products.php?category=Maison'
    ];
    // Suggestions synonymes
    $synonymes = [
        'chaussure' => ['basket', 'sneaker', 'running'],
        'robe' => ['robe longue', 'robe soirée'],
        'montre' => ['montre homme', 'montre femme'],
        'parfum' => ['eau de parfum', 'fragrance'],
        'sac' => ['sac à main', 'sac à dos'],
        'phone' => ['smartphone', 'iphone', 'samsung']
    ];
    foreach ($synonymes as $key => $sugs) {
        if (strpos($term_lower, $key) !== false) {
            foreach ($sugs as $sug) {
                $results[] = [
                    'label' => '💡 ' . $sug,
                    'value' => $sug,
                    'type' => 'suggestion',
                    'icon' => '💡',
                    'priority' => 1540,
                    'url' => 'products.php?search=' . urlencode($sug)
                ];
            }
        }
    }
}

// 2. INTENTION & CONTEXTE enrichie (budget, saison, etc.)
$intent_map = [
    'femme' => [
        'regex' => '/montre.*femme|femme.*montre|cadeau.*femme|pour ma femme|accessoire.*femme/i',
        'search_kw' => '%montre%'
    ],
    'homme' => [
        'regex' => '/montre.*homme|homme.*montre|cadeau.*homme|pour mon homme|accessoire.*homme/i',
        'search_kw' => '%montre%'
    ],
    'enfant' => [
        'regex' => '/montre.*enfant|enfant.*montre|cadeau.*enfant|pour mon enfant|accessoire.*enfant/i',
        'search_kw' => '%montre%'
    ],
    'anniversaire' => [
        'regex' => '/anniversaire|fête|cadeau anniversaire/i',
        'search_kw' => '%cadeau%'
    ],
    'sport' => [
        'regex' => '/sport|montre sport|accessoire sport/i',
        'search_kw' => '%sport%'
    ],
    'luxe' => [
        'regex' => '/luxe|montre luxe|accessoire luxe|haut de gamme/i',
        'search_kw' => '%luxe%'
    ],
    'promo' => [
        'regex' => '/promo|promotion|réduction|soldes/i',
        'search_kw' => '%montre%'
    ]
];
// Détection du budget
$budget = null;
if (preg_match('/(\d{2,6})\s*(fcfa|eur|usd|dh|mad|cfa)/i', $term, $matches)) {
    $budget = intval($matches[1]);
}
// Détection de la saison
$season = null;
if (preg_match('/(hiver|été|printemps|automne)/i', $term, $matches)) {
    $season = strtolower($matches[1]);
}

// Multi-intention : détecter toutes les intentions présentes
$detected_intents = [];
foreach ($intent_map as $intent => $data) {
    if (preg_match($data['regex'], $term)) {
        $detected_intents[] = $intent;
    }
}
if (count($detected_intents) > 0) {
    // Construire une requête qui combine toutes les intentions détectées
    $where_intents = [];
    $params = [$term_escaped, $term_escaped, $term_escaped];
    foreach ($detected_intents as $intent) {
        $where_intents[] = "(p.p_gender = ? OR p.p_name LIKE ? OR p.p_description LIKE ?)";
        $params[] = $intent;
        $params[] = "%$intent%";
        $params[] = "%$intent%";
    }
    $sql = "SELECT p.p_id as id, p.p_name as label, p.p_current_price as price, p.p_featured_photo as image, p.nom_boutique as boutique
            FROM tbl_product p
            LEFT JOIN tbl_end_category ec ON p.ecat_id = ec.ecat_id
            LEFT JOIN tbl_mid_category mc ON ec.mcat_id = mc.mcat_id
            LEFT JOIN tbl_top_category tc ON mc.tcat_id = tc.tcat_id
            WHERE (p.p_name LIKE ? OR p.p_description LIKE ? OR ec.ecat_name LIKE ?) ";
    if (count($where_intents) > 0) {
        $sql .= " AND (" . implode(" OR ", $where_intents) . ") ";
    }
    if ($budget) {
        $sql .= " AND p.p_current_price <= ? ";
        $params[] = $budget;
    }
    if ($season) {
        $sql .= " AND (p.p_name LIKE ? OR p.p_description LIKE ?) ";
        $params[] = "%$season%";
        $params[] = "%$season%";
    }
    $sql .= " AND p.p_is_active = 1 ORDER BY p.p_is_featured DESC, p.p_qty DESC, p.p_current_price DESC LIMIT 8 ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $product_ids = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $results[] = [
            'label' => '🎁 Idée cadeau : ' . $row['label'],
            'value' => $row['label'],
            'type' => 'gift',
            'price' => $row['price'],
            'image' => $row['image'] ? "boutique/admin_fin/assets/uploads/{$row['image']}" : '',
            'boutique' => $row['boutique'] ?: 'N/A',
            'icon' => '🎁',
            'priority' => 1300,
            'url' => 'products.php?id=' . $row['id']
        ];
        $product_ids[] = $row['id'];
    }
    // Suggestions complémentaires (accessoires, boîte cadeau)
    if (!empty($product_ids)) {
        $in_ids = implode(',', array_map('intval', $product_ids));
        $sql_acc = "SELECT p.p_id, p.p_name, p.p_current_price, p.p_featured_photo FROM tbl_product p WHERE p.p_id IN ($in_ids) AND (p.p_name LIKE '%accessoire%' OR p.p_name LIKE '%boîte%' OR p.p_description LIKE '%accessoire%' OR p.p_description LIKE '%boîte%') LIMIT 3";
        $stmt_acc = $pdo->query($sql_acc);
        while ($row = $stmt_acc->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'label' => '➕ Complétez avec : ' . $row['p_name'],
                'value' => $row['p_name'],
                'type' => 'complement',
                'price' => $row['p_current_price'],
                'image' => $row['p_featured_photo'] ? "boutique/admin_fin/assets/uploads/{$row['p_featured_photo']}" : '',
                'icon' => '➕',
                'priority' => 1280,
                'url' => 'products.php?id=' . $row['p_id']
            ];
        }
    }
    // Best-sellers
    $stmt_best = $pdo->prepare("SELECT p.p_id, p.p_name, SUM(ae.event_type = 'click') as clicks FROM tbl_product p JOIN tbl_analytics_events ae ON p.p_id = ae.p_id WHERE ae.event_type = 'click' GROUP BY p.p_id, p.p_name ORDER BY clicks DESC LIMIT 2");
    $stmt_best->execute();
    while ($row = $stmt_best->fetch(PDO::FETCH_ASSOC)) {
        $results[] = [
            'label' => '🏆 Best-seller : ' . $row['p_name'],
            'value' => $row['p_name'],
            'type' => 'bestseller',
            'icon' => '🏆',
            'priority' => 1270,
            'url' => 'products.php?id=' . $row['p_id']
        ];
    }
    // Avis clients
    foreach ($product_ids as $pid) {
        $stmt_review = $pdo->prepare("SELECT AVG(r.rating) as avg_rating, COUNT(*) as total FROM tbl_reviews r WHERE r.p_id = ?");
        $stmt_review->execute([$pid]);
        $review = $stmt_review->fetch(PDO::FETCH_ASSOC);
        if ($review && $review['total'] > 0) {
            $results[] = [
                'label' => '🗣️ Avis clients : ' . round($review['avg_rating'], 1) . '/5 (' . $review['total'] . ' avis)',
                'value' => 'avis ' . $pid,
                'type' => 'review',
                'icon' => '🗣️',
                'priority' => 1260,
                'url' => 'product_reviews.php?id=' . $pid
            ];
        }
    }
    // Suggestion IA explicite
    $results[] = [
        'label' => '🤖 Conseil IA: Vous cherchez un cadeau pour ' . implode(' et ', $detected_intents) .
            ($budget ? ' (budget ' . $budget . ')' : '') .
            ($season ? ' (' . ucfirst($season) . ')' : '') .
            ' ? Voici des produits et accessoires recommandés.',
        'value' => 'cadeau ' . implode(' ', $detected_intents),
        'type' => 'advisor',
        'info' => 'Suggestion IA basée sur votre intention',
        'icon' => '🤖',
        'priority' => 1350,
        'url' => 'products.php?search=cadeau+' . implode('+', $detected_intents) . ($budget ? '+budget+' . $budget : '') . ($season ? '+' . $season : '')
    ];
}

// Si la connexion à la base de données a échoué, retourner un JSON vide sans erreur
if (!isset($pdo) || $pdo === null) {
    echo json_encode([]);
    exit;
}

try {
    // 0. RECHERCHES POPULAIRES - Depuis les analytics (haute pertinence)
    try {
        $stmt = $pdo->prepare("
            SELECT 
                event_value as term,
                COUNT(*) as frequency,
                COUNT(DISTINCT cust_id) as unique_users
            FROM tbl_analytics_events
            WHERE event_type = 'search'
              AND event_value LIKE ?
              AND DATE(created_at) >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY event_value
            ORDER BY frequency DESC
            LIMIT 5
        ");
        $stmt->execute([$term_escaped]);
        
        $before = count($results);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'label' => '🔥 "' . $row['term'] . '" (Tendance)',
                'value' => $row['term'],
                'type' => 'trending',
                'info' => 'Recherché ' . $row['frequency'] . ' fois par ' . $row['unique_users'] . ' personnes',
                'icon' => '🔥',
                'priority' => 1000,
                'url' => 'products.php?search=' . urlencode($row['term'])
            ];
        }
    } catch (PDOException $e) {
        error_log("Query error (analytics): " . $e->getMessage());
    }
    
    // 1. PHRASES DICTIONNAIRE - Avec langue
    try {
        $stmt = $pdo->prepare("
            SELECT 
                term as phrase,
                term_type,
                frequency,
                language
            FROM tbl_search_dictionary
            WHERE (
                term LIKE ? 
                OR normalized_term LIKE ?
            )
            AND (language = 'fr' OR language IS NULL)
            ORDER BY frequency DESC, LENGTH(term) ASC
            LIMIT 5
        ");
        $stmt->execute([$term_escaped, $term_escaped]);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'label' => '💬 "' . $row['phrase'] . '"',
                'value' => $row['phrase'],
                'type' => 'phrase',
                'info' => 'Recherché ' . $row['frequency'] . ' fois',
                'icon' => '💬',
                'priority' => 900,
                'url' => 'products.php?search=' . urlencode($row['phrase'])
            ];
        }
    } catch (PDOException $e) {
        error_log("Query error (search_dictionary): " . $e->getMessage());
    }
    
    // 2. PRODUITS AVEC VECTEURS & ATTRIBUTS - Scoring ultra-avancé
    try {
        $stmt = $pdo->prepare("
            SELECT DISTINCT
                p.p_id as id,
                p.p_name as label,
                p.p_current_price as price,
                p.p_old_price as old_price,
                p.p_featured_photo as image,
                p.nom_boutique as boutique,
                p.p_is_featured,
                ec.ecat_id as category_end_id,
                ec.ecat_name as category,
                ec.slug as category_end_slug,
                ec.image as category_end_image,
                mc.mcat_id as category_mid_id,
                mc.mcat_name as category_mid,
                mc.image_mid_cat as category_mid_image,
                tc.tcat_id as category_top_id,
                tc.tcat_name as category_top,
                tc.image_categorie as category_top_image,
                tc.icon_class as category_top_icon,
                tc.show_on_menu as category_top_show_on_menu,
                tb.id as type_boutique_id,
                tb.type_boutique_nom as boutique_type,
                tb.description as type_boutique_description,
                tb.date_creation as type_boutique_date_creation,
                tb.date_modification as type_boutique_date_modification,
                GROUP_CONCAT(DISTINCT CONCAT(pa.attr_name, ': ', pa.attr_value) SEPARATOR ' | ') as attributes,
                COUNT(DISTINCT ae.event_id) as view_count,
                (
                    CASE
                        WHEN p.p_name LIKE ? THEN 10000
                        WHEN p.p_name LIKE ? THEN 8000
                        WHEN LOWER(p.p_name) LIKE LOWER(?) THEN 6000
                        WHEN p.p_description LIKE ? THEN 4000
                        WHEN EXISTS(SELECT 1 FROM tbl_product_attributes WHERE p_id = p.p_id AND attr_value LIKE ?) THEN 3000
                        WHEN p.nom_boutique LIKE ? THEN 2000
                        ELSE 1000
                    END
                ) as base_score
            FROM tbl_product p
            LEFT JOIN tbl_end_category ec ON p.ecat_id = ec.ecat_id
            LEFT JOIN tbl_mid_category mc ON ec.mcat_id = mc.mcat_id
            LEFT JOIN tbl_top_category tc ON mc.tcat_id = tc.tcat_id
            LEFT JOIN tbl_product_attributes pa ON p.p_id = pa.p_id AND pa.confidence > 0.5
            LEFT JOIN tbl_product_vectors pv ON p.p_id = pv.p_id
            LEFT JOIN type_boutique tb ON p.type_boutique_id = tb.id
            LEFT JOIN tbl_analytics_events ae ON p.p_id = ae.p_id AND ae.event_type IN ('view', 'click') AND DATE(ae.created_at) >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            WHERE (
                p.p_name LIKE ? 
                OR p.p_description LIKE ?
                OR p.nom_boutique LIKE ?
                OR mc.mcat_name LIKE ?
                OR tc.tcat_name LIKE ?
                OR EXISTS(
                    SELECT 1 FROM tbl_product_attributes 
                    WHERE p_id = p.p_id 
                    AND (attr_name LIKE ? OR attr_value LIKE ?)
                )
            )
            AND p.p_is_active = 1
            GROUP BY p.p_id
            ORDER BY (base_score + (view_count * 10)) DESC, p.p_is_featured DESC, p.p_qty DESC
            LIMIT 8
        ");
        
        $stmt->execute([
            $term_start, $term_escaped, $term_escaped, $term_escaped, $term_escaped, $term_escaped,
            $term_escaped, $term_escaped, $term_escaped, $term_escaped, $term_escaped,
            $term_escaped, $term_escaped
        ]);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $price_formatted = number_format($row['price'], 0, ',', ' ') . ' FCFA';
            $img = $row['image'] ? "boutique/admin_fin/assets/uploads/{$row['image']}" : '';
            
            $badge = '';
            if ($row['p_is_featured']) $badge = '⭐ ';
            if ($row['old_price'] > $row['price']) $badge .= '🔥 Promo ';
            if ($row['view_count'] > 50) $badge .= '👁️ Populaire ';
            
            $attrs_display = '';
            if ($row['attributes']) {
                $attrs = explode(' | ', $row['attributes']);
                $attrs_display = implode(', ', array_slice($attrs, 0, 2));
            }
            
            $score = $row['base_score'] + ($row['view_count'] * 10);
            
            $results[] = [
                'id' => $row['id'],
                'label' => $row['label'],
                'value' => $row['label'],
                'type' => 'product',
                'price' => $price_formatted,
                'image' => $img,
                'boutique' => $row['boutique'] ?: 'N/A',
                'boutique_type' => $row['boutique_type'],
                'type_boutique' => [
                    'id' => $row['type_boutique_id'],
                    'name' => $row['boutique_type'],
                    'description' => $row['type_boutique_description'],
                    'date_creation' => $row['type_boutique_date_creation'],
                    'date_modification' => $row['type_boutique_date_modification']
                ],
                'category' => $row['category'],
                'category_end_id' => isset($row['category_end_id']) ? $row['category_end_id'] : null,
                'category_end_slug' => isset($row['category_end_slug']) ? $row['category_end_slug'] : '',
                'category_end_image' => isset($row['category_end_image']) ? $row['category_end_image'] : '',
                'category_mid_id' => isset($row['category_mid_id']) ? $row['category_mid_id'] : null,
                'category_mid' => isset($row['category_mid']) ? $row['category_mid'] : '',
                'category_mid_image' => isset($row['category_mid_image']) ? $row['category_mid_image'] : '',
                'category_top_id' => isset($row['category_top_id']) ? $row['category_top_id'] : null,
                'category_top' => isset($row['category_top']) ? $row['category_top'] : '',
                'category_top_image' => isset($row['category_top_image']) ? $row['category_top_image'] : '',
                'category_top_icon' => isset($row['category_top_icon']) ? $row['category_top_icon'] : '',
                'category_top_show_on_menu' => isset($row['category_top_show_on_menu']) ? $row['category_top_show_on_menu'] : 0,
                'featured' => (bool)$row['p_is_featured'],
                'badge' => trim($badge),
                'attributes' => $attrs_display,
                'views' => $row['view_count'],
                'score' => $score,
                'icon' => '🛍️',
                'priority' => 800,
                'url' => 'cart.php?id=' . $row['id']
            ];
        }
        dbg_record('products_advanced', $before);
    } catch (PDOException $e) {
        error_log("Query error (products_advanced): " . $e->getMessage());
    }
    
    
    // 3. TYPES DE BOUTIQUES - Nouveauté
    try {
        $stmt = $pdo->prepare("\n            SELECT \n                tb.id as type_id,\n                tb.type_boutique_nom,\n                tb.description as type_description,\n                tb.date_creation as type_date_creation,\n                tb.date_modification as type_date_modification,\n                COUNT(DISTINCT p.p_id) as product_count,\n                COUNT(DISTINCT b.id) as boutique_count\n            FROM type_boutique tb\n            LEFT JOIN tbl_boutique b ON tb.id = b.type_boutique AND b.actif = 1\n            LEFT JOIN tbl_product p ON b.nom_boutique = p.nom_boutique AND p.p_is_active = 1\n            WHERE tb.type_boutique_nom LIKE ?\n            GROUP BY tb.id\n            HAVING boutique_count > 0\n            ORDER BY boutique_count DESC, product_count DESC\n            LIMIT 3\n        ");
        $stmt->execute([$term_escaped]);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'id' => $row['type_id'],
                'label' => '🏢 Type: ' . $row['type_boutique_nom'],
                'value' => $row['type_boutique_nom'],
                'type' => 'boutique_type',
                'info' => $row['product_count'] . ' produits • ' . $row['boutique_count'] . ' boutiques',
                'icon' => '🏢',
                'type_boutique' => [
                    'id' => $row['type_id'],
                    'name' => $row['type_boutique_nom'],
                    'description' => $row['type_description'],
                    'date_creation' => $row['type_date_creation'],
                    'date_modification' => $row['type_date_modification']
                ],
                'priority' => 750,
                'url' => 'products.php?boutique_type=' . urlencode($row['type_boutique_nom'])
            ];
        }
    } catch (PDOException $e) {
        error_log("Query error (boutique_types): " . $e->getMessage());
    }
    
    // 3b. DÉTAILLÉ - Recherche dans type_boutique par id, nom, description et dates
    $before_tb_detailed = count($results);
    try {
        // Support exact id match when user types a numeric id
        $is_numeric = preg_match('/^\d+$/', $term);
        $sql_tb = "\n            SELECT id, type_boutique_nom, description, date_creation, date_modification\n            FROM type_boutique\n            WHERE (type_boutique_nom LIKE ? COLLATE utf8mb4_general_ci OR description LIKE ? COLLATE utf8mb4_general_ci OR CAST(id AS CHAR) LIKE ? OR " . build_unaccent_sql('type_boutique_nom') . " LIKE ? OR " . build_unaccent_sql('description') . " LIKE ?)\n        ";
        if ($is_numeric) {
            $sql_tb .= " OR id = ?";
        }
        $sql_tb .= "\n            ORDER BY date_creation DESC\n            LIMIT 6\n        ";
        $stmt = $pdo->prepare($sql_tb);
        $params_tb = [$term_escaped, $term_escaped, $term_start];
        if ($is_numeric) $params_tb[] = intval($term);
        // bind: original LIKEs then id then no-accent fallbacks
        $params_tb = [$term_escaped, $term_escaped, $term_start, $term_noaccent_escaped, $term_noaccent_escaped];
        if ($is_numeric) $params_tb[] = intval($term);
        $stmt->execute($params_tb);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $info = '';
            if (!empty($row['date_creation'])) $info .= 'Créé: ' . $row['date_creation'];
            if (!empty($row['date_modification'])) $info .= ($info ? ' • ' : '') . 'Modifié: ' . $row['date_modification'];
            $results[] = [
                'id' => $row['id'],
                'label' => '🏷️ Type boutique: ' . $row['type_boutique_nom'],
                'value' => $row['type_boutique_nom'],
                'type' => 'boutique_type_detailed',
                'info' => $info ?: 'Type boutique',
                'icon' => '🏷️',
                'type_boutique' => [
                    'id' => $row['id'],
                    'name' => $row['type_boutique_nom'],
                    'description' => isset($row['description']) ? $row['description'] : '',
                    'date_creation' => isset($row['date_creation']) ? $row['date_creation'] : null,
                    'date_modification' => isset($row['date_modification']) ? $row['date_modification'] : null
                ],
                'priority' => 740,
                'url' => 'products.php?type_boutique_id=' . $row['id']
            ];
        }
    } catch (PDOException $e) {
        error_log("Query error (type_boutique_detailed): " . $e->getMessage());
    }

    // debug marker after type_boutique_detailed
    dbg_record('type_boutique_detailed', $before_tb_detailed);

    // 3c. CATÉGORIES - Recherche par hiérarchie (top > mid > end) pour meilleure précision
    try {
        $stmt = $pdo->prepare("\n            SELECT ec.ecat_id as id,
                   ec.ecat_name as category_end,
                   ec.slug as category_end_slug,
                   ec.image as category_end_image,
                   mc.mcat_id as category_mid_id,
                   mc.mcat_name as category_mid,
                   mc.image_mid_cat as category_mid_image,
                   tc.tcat_id as category_top_id,
                   tc.tcat_name as category_top,
                   tc.image_categorie as category_top_image,
                   tc.icon_class as category_top_icon,
                   tc.show_on_menu as category_top_show_on_menu,
                   CONCAT(IFNULL(tc.tcat_name, ''), ' > ', IFNULL(mc.mcat_name, ''), ' > ', ec.ecat_name) as path,
                   COUNT(p.p_id) as product_count
            FROM tbl_end_category ec
            LEFT JOIN tbl_mid_category mc ON ec.mcat_id = mc.mcat_id
            LEFT JOIN tbl_top_category tc ON mc.tcat_id = tc.tcat_id
            LEFT JOIN tbl_product p ON p.ecat_id = ec.ecat_id AND p.p_is_active = 1
            WHERE (ec.ecat_name LIKE ? COLLATE utf8mb4_general_ci OR mc.mcat_name LIKE ? COLLATE utf8mb4_general_ci OR tc.tcat_name LIKE ? COLLATE utf8mb4_general_ci OR ec.description LIKE ? COLLATE utf8mb4_general_ci OR mc.description LIKE ? COLLATE utf8mb4_general_ci OR tc.description LIKE ? COLLATE utf8mb4_general_ci)
            GROUP BY ec.ecat_id
            HAVING product_count > 0
            ORDER BY product_count DESC
            LIMIT 6
        ");
        $stmt->execute([$term_escaped, $term_escaped, $term_escaped, $term_escaped, $term_escaped, $term_escaped]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'id' => $row['id'],
                'label' => '📚 ' . $row['path'] . ' (' . $row['product_count'] . ' produits)',
                'value' => $row['path'],
                'type' => 'category_hierarchy',
                'count' => $row['product_count'],
                'icon' => '📚',
                'priority' => 760,
                'category_top' => $row['category_top'],
                'category_top_id' => isset($row['category_top_id']) ? $row['category_top_id'] : null,
                'category_top_image' => isset($row['category_top_image']) ? $row['category_top_image'] : '',
                'category_top_icon' => isset($row['category_top_icon']) ? $row['category_top_icon'] : '',
                'category_top_show_on_menu' => isset($row['category_top_show_on_menu']) ? $row['category_top_show_on_menu'] : 0,
                'category_mid' => $row['category_mid'],
                'category_mid_id' => isset($row['category_mid_id']) ? $row['category_mid_id'] : null,
                'category_mid_image' => isset($row['category_mid_image']) ? $row['category_mid_image'] : '',
                'category_end' => $row['category_end'],
                'category_end_id' => isset($row['id']) ? $row['id'] : null,
                'category_end_slug' => isset($row['category_end_slug']) ? $row['category_end_slug'] : '',
                'category_end_image' => isset($row['category_end_image']) ? $row['category_end_image'] : '',
                'url' => 'products.php?category_path=' . urlencode($row['path'])
            ];
        }
    } catch (PDOException $e) {
        error_log("Query error (category_hierarchy): " . $e->getMessage());
    }
    
    // 4. PHRASES CONTEXTUELLES - Générées dynamiquement
    $phrase_suggestions = [];
    
    // Phrases basées sur les catégories trouvées
    try {
        $stmt = $pdo->prepare("
            SELECT DISTINCT
                CONCAT(?, ' dans ', ecat_name) as phrase,
                COUNT(p.p_id) as count
            FROM tbl_end_category ec
            INNER JOIN tbl_product p ON ec.ecat_id = p.ecat_id
            WHERE ecat_name LIKE ?
              AND p.p_is_active = 1
            GROUP BY ec.ecat_id
            HAVING count > 0
            LIMIT 3
        ");
        $stmt->execute([$term, $term_escaped]);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $phrase_suggestions[] = [
                'label' => '💭 ' . $row['phrase'],
                'value' => $row['phrase'],
                'type' => 'phrase_context',
                'info' => $row['count'] . ' résultats',
                'icon' => '💭',
                'url' => 'products.php?search=' . urlencode($row['phrase'])
            ];
        }
    } catch (PDOException $e) {
        error_log("Query error (phrase_categories): " . $e->getMessage());
    }
    
    // Phrases basées sur les attributs populaires
    try {
        $stmt = $pdo->prepare("
            SELECT DISTINCT
                CONCAT(?, ' ', attr_value) as phrase,
                COUNT(*) as count
            FROM tbl_product_attributes
            WHERE attr_value LIKE ?
            GROUP BY attr_value
            HAVING count >= 2
            ORDER BY count DESC
            LIMIT 3
        ");
        $stmt->execute([$term, $term_escaped]);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $phrase_suggestions[] = [
                'label' => '🎯 ' . $row['phrase'],
                'value' => $row['phrase'],
                'type' => 'phrase_attr',
                'info' => $row['count'] . ' produits',
                'icon' => '🎯',
                'url' => 'products.php?search=' . urlencode($row['phrase'])
            ];
        }
    } catch (PDOException $e) {
        error_log("Query error (phrase_attributes): " . $e->getMessage());
    }
    
    // Ajouter les suggestions de phrases
    $results = array_merge($results, $phrase_suggestions);
    
    // 2. RECHERCHE DANS LES CATEGORIES (3 NIVEAUX) - ajout demandé
    try {
        // Catégories de niveau final
        $stmt = $pdo->prepare("
            SELECT 
                ec.ecat_id as id,
                ec.ecat_name as label,
                COUNT(DISTINCT p.p_id) as product_count
            FROM tbl_end_category ec
            LEFT JOIN tbl_product p ON ec.ecat_id = p.ecat_id AND p.p_is_active = 1
            WHERE ec.ecat_name LIKE ?
            GROUP BY ec.ecat_id
            HAVING product_count > 0
            ORDER BY product_count DESC
            LIMIT 3
        ");
        $stmt->execute([$term_escaped]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'id' => $row['id'],
                'label' => '📂 ' . $row['label'],
                'value' => $row['label'],
                'type' => 'category_end',
                'info' => $row['product_count'] . ' produits',
                'icon' => '📂',
                'priority' => 700,
                'url' => 'products.php?category=' . urlencode($row['label'])
            ];
        }
        
        // Catégories de niveau moyen
        $stmt = $pdo->prepare("
            SELECT 
                mc.mcat_id as id,
                mc.mcat_name as label,
                COUNT(DISTINCT p.p_id) as product_count
            FROM tbl_mid_category mc
            LEFT JOIN tbl_end_category ec ON mc.mcat_id = ec.mcat_id
            LEFT JOIN tbl_product p ON ec.ecat_id = p.ecat_id AND p.p_is_active = 1
            WHERE mc.mcat_name LIKE ?
            GROUP BY mc.mcat_id
            HAVING product_count > 0
            ORDER BY product_count DESC
            LIMIT 2
        ");
        $stmt->execute([$term_escaped]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'id' => $row['id'],
                'label' => '📁 ' . $row['label'],
                'value' => $row['label'],
                'type' => 'category_mid',
                'info' => $row['product_count'] . ' produits',
                'icon' => '📁',
                'priority' => 690,
                'url' => 'products.php?category=' . urlencode($row['label'])
            ];
        }
        
        // Catégories de niveau supérieur
        $stmt = $pdo->prepare("
            SELECT 
                tc.tcat_id as id,
                tc.tcat_name as label,
                COUNT(DISTINCT p.p_id) as product_count
            FROM tbl_top_category tc
            LEFT JOIN tbl_mid_category mc ON tc.tcat_id = mc.tcat_id
            LEFT JOIN tbl_end_category ec ON mc.mcat_id = ec.mcat_id
            LEFT JOIN tbl_product p ON ec.ecat_id = p.ecat_id AND p.p_is_active = 1
            WHERE tc.tcat_name LIKE ?
            GROUP BY tc.tcat_id
            HAVING product_count > 0
            ORDER BY product_count DESC
            LIMIT 2
        ");
        $stmt->execute([$term_escaped]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'id' => $row['id'],
                'label' => '🗂️ ' . $row['label'],
                'value' => $row['label'],
                'type' => 'category_top',
                'info' => $row['product_count'] . ' produits',
                'icon' => '🗂️',
                'priority' => 680,
                'url' => 'products.php?category=' . urlencode($row['label'])
            ];
        }
        
        error_log("Found categories");
    } catch (PDOException $e) {
        error_log("Categories query error: " . $e->getMessage());
    }
    
    // HIGH PRIORITY: BOUTIQUES - correspondance exacte / début de nom (prioritaire)
    try {
        $stmt = $pdo->prepare("
            SELECT 
                b.id,
                b.nom_boutique as label,
                COALESCE(b.description, '') as description_boutique,
                tb.type_boutique_nom,
                COUNT(DISTINCT p.p_id) as product_count
            FROM tbl_boutique b
            LEFT JOIN type_boutique tb ON b.type_boutique = tb.id
            LEFT JOIN tbl_product p ON b.nom_boutique = p.nom_boutique AND p.p_is_active = 1
            WHERE (
                b.nom_boutique LIKE ? COLLATE utf8mb4_general_ci
                OR b.nom_boutique LIKE ? COLLATE utf8mb4_general_ci
           
                OR b.nom_boutique LIKE ? COLLATE utf8mb4_general_ci
                OR b.nom_boutique LIKE ? COLLATE utf8mb4_general_ci
            )
            AND b.actif = 1
            GROUP BY b.id, tb.type_boutique_nom
            ORDER BY product_count DESC
            LIMIT 6
        ");
        // prefer beginning matches first then contains, also try cleaned-term variants
        $stmt->execute([$term_start, $term_escaped, $term_clean_start, $term_clean_escaped]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $info = ($row['product_count'] ?: 0) . ' produits';
            if (!empty($row['type_boutique_nom'])) $info .= ' • ' . $row['type_boutique_nom'];
            $results[] = [
                'id' => $row['id'],
                'label' => '🏪 ' . $row['label'],
                'value' => $row['label'],
                'type' => 'boutique',
                'info' => $info,
                'icon' => '🏪',
                'priority' => 1000,
                'url' => 'products.php?boutique=' . urlencode($row['label'])
            ];
        }
    } catch (PDOException $e) {
        error_log("High-priority boutiques error: " . $e->getMessage());
    }

    // AGGREGATE: types related to matching boutiques (prioritize when boutique name matched)
    try {
        $before_agg = count($results);
        $stmt = $pdo->prepare("\n            SELECT tb.id as id, tb.type_boutique_nom as label, COUNT(DISTINCT b.id) as boutique_count, COUNT(DISTINCT p.p_id) as product_count\n            FROM tbl_boutique b\n            LEFT JOIN type_boutique tb ON b.type_boutique = tb.id\n            LEFT JOIN tbl_product p ON p.nom_boutique = b.nom_boutique AND p.p_is_active = 1\n            WHERE (b.nom_boutique LIKE ? COLLATE utf8mb4_general_ci OR b.nom_boutique LIKE ? COLLATE utf8mb4_general_ci OR b.nom_boutique LIKE ? COLLATE utf8mb4_general_ci OR b.nom_boutique LIKE ? COLLATE utf8mb4_general_ci)\n              AND b.actif = 1\n            GROUP BY tb.id, tb.type_boutique_nom\n            HAVING boutique_count > 0 AND tb.id IS NOT NULL\n            ORDER BY boutique_count DESC, product_count DESC\n            LIMIT 5\n        ");
        $stmt->execute([$term_start, $term_escaped, $term_clean_start, $term_clean_escaped]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'id' => $row['id'],
                'label' => '🏢 Type: ' . $row['label'],
                'value' => $row['label'],
                'type' => 'boutique_type',
                'info' => ($row['product_count'] ?: 0) . ' produits • ' . ($row['boutique_count'] ?: 0) . ' boutiques',
                'icon' => '🏢',
                'priority' => 990,
                'url' => 'products.php?boutique_type=' . urlencode($row['label'])
            ];
        }
        dbg_record('aggregate_types_boutiques', $before_agg);
    } catch (PDOException $e) {
        error_log('Aggregate types for boutiques error: ' . $e->getMessage());
    }

    // 3. RECHERCHE DANS LES BOUTIQUES (depuis tbl_boutique)
    try {
        $stmt = $pdo->prepare("
            SELECT 
                b.id,
                b.nom_boutique as label,
                COALESCE(b.description, '') as description_boutique,
                tb.type_boutique_nom,
                COUNT(DISTINCT p.p_id) as product_count
            FROM tbl_boutique b
            LEFT JOIN type_boutique tb ON b.type_boutique = tb.id
            LEFT JOIN tbl_product p ON b.nom_boutique = p.nom_boutique AND p.p_is_active = 1
            WHERE (
                b.nom_boutique LIKE ? COLLATE utf8mb4_general_ci
                OR b.description LIKE ? COLLATE utf8mb4_general_ci
            )
            AND b.actif = 1
            GROUP BY b.id
            ORDER BY product_count DESC
            LIMIT 4
        ");
        $stmt->execute([$term_escaped, $term_escaped]);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $info = $row['product_count'] . ' produits';
            if (!empty($row['type_boutique_nom'])) {
                $info .= ' • ' . $row['type_boutique_nom'];
            }
            
            $results[] = [
                'id' => $row['id'],
                'label' => '🏪 ' . $row['label'],
                'value' => $row['label'],
                'type' => 'boutique',
                'info' => $info,
                'icon' => '🏪',
                'priority' => 750,
                'url' => 'products.php?boutique=' . urlencode($row['label'])
            ];
        }
        
        error_log("Found boutiques from tbl_boutique");
    } catch (PDOException $e) {
        error_log("Boutiques query error: " . $e->getMessage());
    }
    
    // 4. RECHERCHE DANS LES TYPES DE BOUTIQUES (avec tbl_boutique)
    try {
        $stmt = $pdo->prepare("
            SELECT 
                tb.type_boutique_nom as label,
                tb.id,
                COUNT(DISTINCT b.id) as boutique_count,
                COUNT(DISTINCT p.p_id) as product_count
            FROM type_boutique tb
            LEFT JOIN tbl_boutique b ON tb.id = b.type_boutique AND b.actif = 1
            LEFT JOIN tbl_product p ON b.nom_boutique = p.nom_boutique AND p.p_is_active = 1
            WHERE tb.type_boutique_nom LIKE ? COLLATE utf8mb4_general_ci
            GROUP BY tb.id
            HAVING boutique_count > 0
            ORDER BY boutique_count DESC, product_count DESC
            LIMIT 3
        ");
        $stmt->execute([$term_escaped]);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'id' => $row['id'],
                'label' => '🏢 Type: ' . $row['label'],
                'value' => $row['label'],
                'type' => 'boutique_type',
                'info' => $row['product_count'] . ' produits • ' . $row['boutique_count'] . ' boutiques',
                'icon' => '🏢',
                'priority' => 740,
                'url' => 'products.php?boutique_type=' . urlencode($row['label'])
            ];
        }
        
        error_log("Found boutique types");
    } catch (PDOException $e) {
        error_log("Boutique types query error: " . $e->getMessage());
    }
    
    // 5. CATÉGORIES - Tous les niveaux (Top, Mid, End)
    try {
    $stmt = $pdo->prepare("
        SELECT 
            tcat_id as id,
            tcat_name as label,
            image_categorie as top_image,
            icon_class as top_icon,
            show_on_menu as top_show_on_menu,
            'category_top' as type,
            (SELECT COUNT(*) FROM tbl_product p 
             INNER JOIN tbl_end_category ec ON p.ecat_id = ec.ecat_id
             INNER JOIN tbl_mid_category mc ON ec.mcat_id = mc.mcat_id
             WHERE mc.tcat_id = tbl_top_category.tcat_id AND p.p_is_active = 1) as product_count
        FROM tbl_top_category
        WHERE tcat_name LIKE ? COLLATE utf8mb4_general_ci
        HAVING product_count > 0
        LIMIT 3
    ");
    $before_top = count($results);
    $stmt->execute([$term_escaped]);
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $results[] = [
            'id' => $row['id'],
            'label' => '📁 ' . $row['label'] . ' (' . $row['product_count'] . ' produits)',
            'value' => $row['label'],
            'type' => 'category_top',
            'count' => $row['product_count'],
            'icon' => '📁',
            'url' => 'products.php?category=' . urlencode($row['label']),
            'category_top' => $row['label'],
            'category_top_id' => $row['id'],
            'category_top_image' => isset($row['top_image']) ? $row['top_image'] : '',
            'category_top_icon' => isset($row['top_icon']) ? $row['top_icon'] : '',
            'category_top_show_on_menu' => isset($row['top_show_on_menu']) ? $row['top_show_on_menu'] : 0,
            'category_mid' => '',
            'category_end' => ''
        ];
    }
    dbg_record('category_top', $before_top);
    } catch (PDOException $e) {
        error_log("Query error (category_top): " . $e->getMessage());
    }
    
    // Catégories moyennes
    try {
    $stmt = $pdo->prepare("
        SELECT 
            mcat_id as id,
            mcat_name as label,
            (SELECT tcat_name FROM tbl_top_category tc WHERE tc.tcat_id = tbl_mid_category.tcat_id) as top_name,
            image_mid_cat as mid_image,
            (SELECT COUNT(*) FROM tbl_product p 
             INNER JOIN tbl_end_category ec ON p.ecat_id = ec.ecat_id
             WHERE ec.mcat_id = tbl_mid_category.mcat_id AND p.p_is_active = 1) as product_count
        FROM tbl_mid_category
        WHERE mcat_name LIKE ? COLLATE utf8mb4_general_ci
        HAVING product_count > 0
        LIMIT 3
    ");
    $before_mid = count($results);
    $stmt->execute([$term_escaped]);
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $results[] = [
            'id' => $row['id'],
            'label' => '📂 ' . $row['label'] . ' (' . $row['product_count'] . ')',
            'value' => $row['label'],
            'type' => 'category_mid',
            'count' => $row['product_count'],
            'icon' => '📂',
            'url' => 'products.php?category=' . urlencode($row['label']),
            'category_top' => isset($row['top_name']) ? $row['top_name'] : '',
            'category_mid' => $row['label'],
            'category_mid_id' => $row['id'],
            'category_mid_image' => isset($row['mid_image']) ? $row['mid_image'] : '',
            'category_end' => ''
        ];
    }
    dbg_record('category_mid', $before_mid);
    } catch (PDOException $e) {
        error_log("Query error (category_mid): " . $e->getMessage());
    }
    
    // Catégories finales
    try {
    $stmt = $pdo->prepare("
        SELECT 
            ec.ecat_id as id,
            ec.ecat_name as label,
            IFNULL(mc.mcat_name, '') as category_mid,
            IFNULL(tc.tcat_name, '') as category_top,
            COUNT(p.p_id) as product_count
        FROM tbl_end_category ec
        LEFT JOIN tbl_mid_category mc ON ec.mcat_id = mc.mcat_id
        LEFT JOIN tbl_top_category tc ON mc.tcat_id = tc.tcat_id
        LEFT JOIN tbl_product p ON ec.ecat_id = p.ecat_id AND p.p_is_active = 1
        WHERE ec.ecat_name LIKE ? COLLATE utf8mb4_general_ci
        GROUP BY ec.ecat_id
        HAVING product_count > 0
        ORDER BY product_count DESC
        LIMIT 5
    ");
    $before_end = count($results);
    $stmt->execute([$term_escaped]);
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $results[] = [
            'id' => $row['id'],
            'label' => '📋 ' . $row['label'] . ' (' . $row['product_count'] . ')',
            'value' => $row['label'],
            'type' => 'category_end',
            'count' => $row['product_count'],
            'icon' => '📋',
            'url' => 'products.php?category=' . urlencode($row['label']),
            'category_top' => $row['category_top'],
            'category_top_image' => isset($row['category_top_image']) ? $row['category_top_image'] : '',
            'category_mid' => $row['category_mid'],
            'category_mid_image' => isset($row['category_mid_image']) ? $row['category_mid_image'] : '',
            'category_end' => $row['label'],
            'category_end_image' => isset($row['category_end_image']) ? $row['category_end_image'] : ''
        ];
        }
        dbg_record('category_end', $before_end);
    } catch (PDOException $e) {
        error_log("Query error (category_end): " . $e->getMessage());
    }
    
    // 4. ATTRIBUTS PRODUITS - Recherche par caractéristiques
    try {
        $stmt = $pdo->prepare("
            SELECT DISTINCT
                CONCAT(pa.attr_name, ': ', pa.attr_value) as label,
                pa.attr_name,
                pa.attr_value,
                COUNT(DISTINCT pa.p_id) as product_count,
                AVG(pa.confidence) as avg_confidence
            FROM tbl_product_attributes pa
            INNER JOIN tbl_product p ON pa.p_id = p.p_id
            WHERE (
                pa.attr_name LIKE ?
                OR pa.attr_value LIKE ?
            )
            AND p.p_is_active = 1
            AND pa.confidence > 0.5
            GROUP BY pa.attr_name, pa.attr_value
            HAVING product_count >= 2
            ORDER BY avg_confidence DESC, product_count DESC
            LIMIT 5
        ");
        $stmt->execute([$term_escaped, $term_escaped]);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $confidence_percent = round($row['avg_confidence'] * 100);
            $results[] = [
                'label' => '🔍 ' . $row['label'],
                'value' => $row['attr_value'],
                'type' => 'attribute',
                'count' => $row['product_count'],
                'info' => $row['product_count'] . ' produits • ' . $confidence_percent . '% pertinence',
                'icon' => '🔍',
                'url' => 'products.php?search=' . urlencode($row['attr_value'])
            ];
        }
    } catch (PDOException $e) {
        error_log("Query error (attributes): " . $e->getMessage());
    }
    
    // 5. BOUTIQUES - Avec statistiques
    try {
    $stmt = $pdo->prepare("
        SELECT 
            nom_boutique as label,
            COUNT(*) as product_count,
            AVG(p_current_price) as avg_price,
            SUM(p_is_featured) as featured_count
        FROM tbl_product
        WHERE nom_boutique LIKE ?
          AND nom_boutique IS NOT NULL
          AND nom_boutique != ''
          AND p_is_active = 1
        GROUP BY nom_boutique
        ORDER BY product_count DESC
        LIMIT 5
    ");
    $stmt->execute([$term_escaped]);
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $info = $row['product_count'] . ' produits';
        if ($row['featured_count'] > 0) {
            $info .= ' • ' . $row['featured_count'] . ' ⭐';
        }
        
        $results[] = [
            'label' => '🏪 ' . $row['label'],
            'value' => $row['label'],
            'type' => 'boutique',
            'count' => $row['product_count'],
            'info' => $info,
            'icon' => '🏪',
            'url' => 'products.php?boutique=' . urlencode($row['label'])
        ];
    }
    } catch (PDOException $e) {
        error_log("Query error (boutiques): " . $e->getMessage());
    }

    // 5b. BOUTIQUES DÉTAILLÉES - Recherche par nom, description, type_boutique et dates
    try {
        $stmt = $pdo->prepare("\n            SELECT
                p.nom_boutique as boutique_name,
                COALESCE(b.description, '') as boutique_description,
                tb.id as type_id,
                tb.type_boutique_nom as type_name,
                tb.description as type_description,
                tb.date_creation as type_date_creation,
                tb.date_modification as type_date_modification,
                COUNT(p.p_id) as product_count,
                AVG(p.p_current_price) as avg_price
            FROM tbl_product p
            LEFT JOIN tbl_boutique b ON p.nom_boutique = b.nom_boutique
            LEFT JOIN type_boutique tb ON p.type_boutique_id = tb.id
            WHERE (p.nom_boutique LIKE ? OR p.p_description LIKE ? OR b.description LIKE ? OR tb.type_boutique_nom LIKE ? OR tb.description LIKE ?)
              AND p.p_is_active = 1
            GROUP BY p.nom_boutique, b.description, tb.id, tb.type_boutique_nom, tb.description, tb.date_creation, tb.date_modification
            ORDER BY product_count DESC
            LIMIT 6
        ");
        $stmt->execute([$term_escaped, $term_escaped, $term_escaped, $term_escaped, $term_escaped]);

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $info = $row['product_count'] . ' produits';
            if (!empty($row['type_name'])) $info .= ' • type: ' . $row['type_name'];
            if (!empty($row['type_date_creation'])) $info .= ' • créé: ' . $row['type_date_creation'];
            $results[] = [
                'label' => '🏬 Boutique: ' . $row['boutique_name'],
                'value' => $row['boutique_name'],
                'type' => 'boutique_detailed',
                'count' => $row['product_count'],
                'info' => $info,
                'icon' => '🏬',
                'boutique_description' => $row['boutique_description'],
                'type_boutique' => [
                    'id' => $row['type_id'],
                    'name' => $row['type_name'],
                    'description' => $row['type_description'],
                    'date_creation' => $row['type_date_creation'],
                    'date_modification' => $row['type_date_modification']
                ],
                'priority' => 730,
                'url' => 'products.php?boutique=' . urlencode($row['boutique_name'])
            ];
        }
    } catch (PDOException $e) {
        error_log("Query error (boutique_detailed): " . $e->getMessage());
    }
    
    // 4. RECHERCHE DANS LES TYPES DE BOUTIQUES (avec tbl_boutiques)
    try {
        $stmt = $pdo->prepare("\n            SELECT \n                tb.type_boutique_nom as label,\n                tb.id,\n                tb.description as tb_description,\n                tb.date_creation as tb_date_creation,\n                tb.date_modification as tb_date_modification,\n                COUNT(DISTINCT b.id) as boutique_count,\n                COUNT(DISTINCT p.p_id) as product_count\n            FROM type_boutique tb\n            LEFT JOIN tbl_boutique b ON tb.id = b.type_boutique AND b.actif = 1\n            LEFT JOIN tbl_product p ON b.nom_boutique = p.nom_boutique AND p.p_is_active = 1\n            WHERE tb.type_boutique_nom LIKE ?\n            GROUP BY tb.id\n            HAVING boutique_count > 0\n            ORDER BY boutique_count DESC, product_count DESC\n            LIMIT 3\n        ");
        $before_types = count($results);
        $stmt->execute([$term_escaped]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'id' => $row['id'],
                'label' => '🏢 Type Boutique: ' . $row['label'],
                'value' => $row['label'],
                'type' => 'boutique_type',
                'info' => $row['boutique_count'] . ' boutiques • ' . $row['product_count'] . ' produits',
                'icon' => '🏢',
                'type_boutique' => [
                    'id' => $row['id'],
                    'name' => $row['label'],
                    'description' => isset($row['tb_description']) ? $row['tb_description'] : '',
                    'date_creation' => isset($row['tb_date_creation']) ? $row['tb_date_creation'] : null,
                    'date_modification' => isset($row['tb_date_modification']) ? $row['tb_date_modification'] : null
                ],
                'priority' => 760,
                'url' => 'products.php?boutique_type=' . urlencode($row['label'])
            ];
        }
        dbg_record('types_boutiques', $before_types);
    } catch (PDOException $e) {
        error_log("Query error (types_boutiques_with_tbl_boutique): " . $e->getMessage());
    }
    
        // Fallback PHP-side (unaccented matching) for types, categories and boutiques
        try {
            $before_fallback = count($results);
            // Types de boutiques (PHP-side unaccented match)
            $stmt = $pdo->query("SELECT id, type_boutique_nom, description, date_creation, date_modification FROM type_boutique");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $name_norm = strtolower(remove_accents_php($row['type_boutique_nom'] ?? ''));
                $desc_norm = strtolower(remove_accents_php($row['description'] ?? ''));
                if ($term_noaccent !== '' && (strpos($name_norm, $term_noaccent) !== false || strpos($desc_norm, $term_noaccent) !== false)) {
                    $results[] = [
                        'id' => $row['id'],
                        'label' => '🏢 Type (fallback): ' . $row['type_boutique_nom'],
                        'value' => $row['type_boutique_nom'],
                        'type' => 'boutique_type_fallback',
                        'info' => 'Type boutique (recherche accent-insensible)',
                        'icon' => '🏢',
                        'type_boutique' => [
                            'id' => $row['id'],
                            'name' => $row['type_boutique_nom'],
                            'description' => $row['description'],
                            'date_creation' => $row['date_creation'],
                            'date_modification' => $row['date_modification']
                        ],
                        'priority' => 740,
                        'url' => 'products.php?boutique_type=' . urlencode($row['type_boutique_nom'])
                    ];
                }
            }

            // Categories top/mid/end fallback
            $cats = [
                ['table' => 'tbl_top_category', 'id' => 'tcat_id', 'name' => 'tcat_name'],
                ['table' => 'tbl_mid_category', 'id' => 'mcat_id', 'name' => 'mcat_name'],
                ['table' => 'tbl_end_category', 'id' => 'ecat_id', 'name' => 'ecat_name']
            ];
            foreach ($cats as $cdef) {
                $q = "SELECT " . $cdef['id'] . " as id, " . $cdef['name'] . " as name, COALESCE(description, '') as description FROM " . $cdef['table'];
                $stmt = $pdo->query($q);
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $name_norm = strtolower(remove_accents_php($row['name'] ?? ''));
                    $desc_norm = strtolower(remove_accents_php($row['description'] ?? ''));
                    if ($term_noaccent !== '' && (strpos($name_norm, $term_noaccent) !== false || strpos($desc_norm, $term_noaccent) !== false)) {
                        $results[] = [
                            'id' => $row['id'],
                            'label' => '📚 ' . $row['name'],
                            'value' => $row['name'],
                            'type' => 'category_fallback',
                            'info' => 'Catégorie (recherche accent-insensible)',
                            'icon' => '📚',
                            'priority' => 700,
                            'url' => 'products.php?category=' . urlencode($row['name'])
                        ];
                    }
                }
            }

            // Boutiques fallback
            $stmt = $pdo->query("SELECT id, nom_boutique, COALESCE(description, '') as description, actif FROM tbl_boutique");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                if (empty($row['actif'])) continue;
                $name_norm = strtolower(remove_accents_php($row['nom_boutique'] ?? ''));
                $desc_norm = strtolower(remove_accents_php($row['description'] ?? ''));
                if ($term_noaccent !== '' && (strpos($name_norm, $term_noaccent) !== false || strpos($desc_norm, $term_noaccent) !== false)) {
                    $results[] = [
                        'id' => $row['id'],
                        'label' => '🏪 ' . $row['nom_boutique'],
                        'value' => $row['nom_boutique'],
                        'type' => 'boutique_fallback',
                        'info' => 'Boutique (recherche accent-insensible)',
                        'icon' => '🏪',
                        'priority' => 750,
                        'url' => 'products.php?boutique=' . urlencode($row['nom_boutique'])
                    ];
                }
            }
            dbg_record('fallback_unaccent', $before_fallback);
        } catch (PDOException $e) {
            error_log('Fallback unaccented search error: ' . $e->getMessage());
        }
    // 3 (alt). RECHERCHE DANS LES BOUTIQUES (depuis tbl_boutique)
    try {
        $stmt = $pdo->prepare("\n            SELECT \n+                b.id,\n+                b.nom_boutique as label,\n+                COALESCE(b.description, '') as boutique_description,\n+                tb.id as tb_id,\n+                tb.type_boutique_nom as tb_name,\n+                COALESCE(tb.description, '') as tb_description,\n+                COUNT(DISTINCT p.p_id) as product_count\n+            FROM tbl_boutique b\n+            LEFT JOIN type_boutique tb ON b.type_boutique = tb.id\n+            LEFT JOIN tbl_product p ON b.nom_boutique = p.nom_boutique AND p.p_is_active = 1\n+            WHERE (\n+                b.nom_boutique LIKE ?\n+                OR b.description LIKE ?\n+            )\n+            AND b.actif = 1\n+            GROUP BY b.id, tb.id, tb.type_boutique_nom, tb.description\n+            ORDER BY product_count DESC\n+            LIMIT 4\n+        ");
        $before_boutique_tbl = count($results);
        $stmt->execute([$term_escaped, $term_escaped]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'id' => $row['id'],
                'label' => '🏬 ' . $row['label'],
                'value' => $row['label'],
                'type' => 'boutique_tbl',
                'count' => $row['product_count'],
                'info' => ($row['product_count'] ?: 0) . ' produits',
                'icon' => '🏬',
                'boutique_description' => $row['boutique_description'],
                'type_boutique' => [
                    'id' => $row['tb_id'],
                    'name' => $row['tb_name'],
                    'description' => isset($row['tb_description']) ? $row['tb_description'] : ''
                ],
                'priority' => 740,
                'url' => 'products.php?boutique=' . urlencode($row['label'])
            ];
        }
        dbg_record('tbl_boutique_search', $before_boutique_tbl);
    } catch (PDOException $e) {
        error_log("Query error (tbl_boutique_search): " . $e->getMessage());
    }

    // Catégories niveau supérieur / moyen / final (extraites depuis tbl_top_category / tbl_mid_category / tbl_end_category)
    try {
        // Top
        $stmt = $pdo->prepare("\n            SELECT \n                tc.tcat_id as id,\n                tc.tcat_name as label,\n                COUNT(DISTINCT p.p_id) as product_count\n            FROM tbl_top_category tc\n            LEFT JOIN tbl_mid_category mc ON tc.tcat_id = mc.tcat_id\n            LEFT JOIN tbl_end_category ec ON mc.mcat_id = ec.mcat_id\n            LEFT JOIN tbl_product p ON ec.ecat_id = p.ecat_id AND p.p_is_active = 1\n            WHERE tc.tcat_name LIKE ?\n            GROUP BY tc.tcat_id\n            HAVING product_count > 0\n            ORDER BY product_count DESC\n            LIMIT 2\n        ");
        $before_top2 = count($results);
        $stmt->execute([$term_escaped]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'id' => $row['id'],
                'label' => '📁 ' . $row['label'] . ' (' . $row['product_count'] . ' produits)',
                'value' => $row['label'],
                'type' => 'category_top',
                'count' => $row['product_count'],
                'icon' => '📁',
                'category_top' => $row['label'],
                'category_mid' => '',
                'category_end' => '',
                'url' => 'products.php?category=' . urlencode($row['label'])
            ];
        }
        dbg_record('category_top_2', $before_top2);

        // Mid
        $stmt = $pdo->prepare("\n            SELECT \n                mc.mcat_id as id,\n                mc.mcat_name as label,\n                COUNT(DISTINCT p.p_id) as product_count\n            FROM tbl_mid_category mc\n            LEFT JOIN tbl_end_category ec ON mc.mcat_id = ec.mcat_id\n            LEFT JOIN tbl_product p ON ec.ecat_id = p.ecat_id AND p.p_is_active = 1\n            WHERE mc.mcat_name LIKE ?\n            GROUP BY mc.mcat_id\n            HAVING product_count > 0\n            ORDER BY product_count DESC\n            LIMIT 2\n        ");
        $stmt->execute([$term_escaped]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'id' => $row['id'],
                'label' => '📂 ' . $row['label'] . ' (' . $row['product_count'] . ')',
                'value' => $row['label'],
                'type' => 'category_mid',
                'count' => $row['product_count'],
                'icon' => '📂',
                'category_top' => '',
                'category_mid' => $row['label'],
                'category_end' => '',
                'url' => 'products.php?category=' . urlencode($row['label'])
            ];
        }

        // End
        $stmt = $pdo->prepare("\n            SELECT \n                ec.ecat_id as id,\n                ec.ecat_name as label,\n                COUNT(DISTINCT p.p_id) as product_count\n            FROM tbl_end_category ec\n            LEFT JOIN tbl_product p ON ec.ecat_id = p.ecat_id AND p.p_is_active = 1\n            WHERE ec.ecat_name LIKE ?\n            GROUP BY ec.ecat_id\n            HAVING product_count > 0\n            ORDER BY product_count DESC\n            LIMIT 3\n        ");
        $stmt->execute([$term_escaped]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'id' => $row['id'],
                'label' => '📋 ' . $row['label'] . ' (' . $row['product_count'] . ')',
                'value' => $row['label'],
                'type' => 'category_end',
                'count' => $row['product_count'],
                'icon' => '📋',
                'category_top' => '',
                'category_mid' => '',
                'category_end' => $row['label'],
                'url' => 'products.php?category=' . urlencode($row['label'])
            ];
        }
    } catch (PDOException $e) {
        error_log("Query error (extra_categories_or_tbl_boutiques): " . $e->getMessage());
    }
    
    // 6. MARQUES EXTRAITES DES ATTRIBUTS (plus précis)
    try {
        $stmt = $pdo->prepare("
            SELECT DISTINCT
                pa.attr_value as brand,
                COUNT(DISTINCT pa.p_id) as count,
                AVG(pa.confidence) as confidence
            FROM tbl_product_attributes pa
            INNER JOIN tbl_product p ON pa.p_id = p.p_id
            WHERE pa.attr_name IN ('brand', 'marque', 'manufacturer')
              AND pa.attr_value LIKE ?
              AND p.p_is_active = 1
            GROUP BY pa.attr_value
            HAVING count >= 2
            ORDER BY confidence DESC, count DESC
            LIMIT 4
        ");
        $stmt->execute([$term_escaped]);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'label' => '🏷️ Marque: ' . $row['brand'],
                'value' => $row['brand'],
                'type' => 'brand',
                'count' => $row['count'],
                'info' => $row['count'] . ' produits',
                'icon' => '🏷️',
                'url' => 'products.php?search=' . urlencode($row['brand'])
            ];
        }
    } catch (PDOException $e) {
        error_log("Query error (brands_attributes): " . $e->getMessage());
    }
    
    // Fallback: Marques extraites du nom de produit
    if (count($results) < 15) {
        try {
            $stmt = $pdo->prepare("
                SELECT DISTINCT
                    SUBSTRING_INDEX(SUBSTRING_INDEX(p_name, ' ', 1), ' ', -1) as brand,
                    COUNT(*) as count
                FROM tbl_product
                WHERE p_name LIKE ?
                  AND p_is_active = 1
                GROUP BY brand
                HAVING count >= 2 AND LENGTH(brand) > 2
                ORDER BY count DESC
                LIMIT 3
            ");
            $stmt->execute([$term_escaped]);
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $brand = trim($row['brand']);
                if (strlen($brand) > 2) {
                    $results[] = [
                        'label' => '🏷️ Marque: ' . $brand,
                        'value' => $brand,
                        'type' => 'brand',
                        'count' => $row['count'],
                        'icon' => '🏷️',
                        'url' => 'products.php?search=' . urlencode($brand)
                    ];
                }
            }
        } catch (PDOException $e) {
            error_log("Query error (brands_fallback): " . $e->getMessage());
        }
    }
    
    // 7. SUGGESTIONS INTELLIGENTES - Dictionnaire étendu
    $synonymes = [
        // Chaussures
        'chau' => ['chaussure', 'basket', 'sneaker', 'running', 'sport'],
        'shoe' => ['chaussure nike', 'chaussure adidas', 'chaussure sport'],
        'nike' => ['nike air max', 'nike jordan', 'nike running'],
        'adidas' => ['adidas ultraboost', 'adidas superstar', 'adidas originals'],
        
        // Vêtements
        'tshi' => ['t-shirt', 'tee-shirt', 'polo', 'chemise'],
        'shirt' => ['t-shirt homme', 't-shirt femme', 'chemise'],
        'pant' => ['pantalon', 'jeans', 'jogging'],
        'jean' => ['jeans slim', 'jeans droit', 'denim'],
        'robe' => ['robe longue', 'robe courte', 'robe soirée'],
        
        // Électronique
        'phone' => ['smartphone', 'téléphone', 'iphone', 'samsung'],
        'iphone' => ['iphone 15', 'iphone 14', 'iphone pro'],
        'samsung' => ['samsung galaxy', 'samsung s24', 'samsung note'],
        'laptop' => ['ordinateur portable', 'pc portable', 'macbook'],
        'ordi' => ['ordinateur', 'pc', 'laptop'],
        
        // Accessoires
        'watch' => ['montre', 'smartwatch', 'apple watch'],
        'mont' => ['montre homme', 'montre femme', 'montre sport'],
        'sac' => ['sac à dos', 'sac à main', 'sacoche'],
        'bag' => ['sac', 'backpack', 'handbag'],
        
        // Beauté
        'parfum' => ['eau de parfum', 'fragrance', 'cologne'],
        'creme' => ['crème visage', 'crème corps', 'lotion'],
        
        // Sport
        'sport' => ['vêtement sport', 'équipement sport', 'fitness'],
        'gym' => ['fitness', 'musculation', 'sport'],
        
        // Mode
        'mode' => ['tendance', 'fashion', 'style'],
        'luxe' => ['premium', 'haut de gamme', 'designer']
    ];
    
    $term_lower = strtolower($term);
    foreach ($synonymes as $key => $suggestions) {
        if (strpos($term_lower, $key) !== false || strpos($key, $term_lower) !== false) {
            foreach ($suggestions as $sug) {
                $results[] = [
                    'label' => '💡 ' . $sug,
                    'value' => $sug,
                    'type' => 'suggestion',
                    'icon' => '💡',
                    'url' => 'products.php?search=' . urlencode($sug)
                ];
            }
            break;
        }
    }
    
    // 6. TAGS & TENDANCES
    $popular_tags = [
        'promo' => '🔥 Promotions',
        'solde' => '💰 Soldes',
        'nouveau' => '🆕 Nouveautés',
        'tend' => '📈 Tendances',
        'best' => '⭐ Best-sellers',
        'pas cher' => '💵 Pas cher',
        'quality' => '✨ Qualité premium',
        'feat' => '⭐ Mis en avant'
    ];
    
    foreach ($popular_tags as $key => $label) {
        if (strpos($term_lower, $key) !== false) {
            $results[] = [
                'label' => $label,
                'value' => $key,
                'type' => 'tag',
                'icon' => '🔥',
                'url' => 'products.php?tag=' . urlencode($key)
            ];
        }
    }
    
    // 7. Si peu de résultats, recherche floue (LIKE sur début de mots)
    if (count($results) < 5) {
        try {
            $stmt = $pdo->prepare("
                SELECT DISTINCT p_name as label
                FROM tbl_product
                WHERE p_name LIKE ?
                  AND p_is_active = 1
                LIMIT 3
            ");
            $stmt->execute([$term_start]);
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $results[] = [
                    'label' => '🔍 ' . $row['label'],
                    'value' => $row['label'],
                    'type' => 'fuzzy',
                    'icon' => '🔍',
                    'url' => 'products.php?search=' . urlencode($row['label'])
                ];
            }
        } catch (PDOException $e) {
            error_log("Query error (fuzzy): " . $e->getMessage());
        }
    }
    
    // Dédupliquer et trier par priorité
    $seen = [];
    $unique_results = [];
    
    // === ADDITIONAL: explicit searches returning full metadata for type_boutique and category tables ===
    try {
        // type_boutique direct search
        $before_tb = count($results);
        $stmt = $pdo->prepare("SELECT id, type_boutique_nom, description, date_creation, date_modification FROM type_boutique WHERE (type_boutique_nom LIKE ? COLLATE utf8mb4_general_ci OR description LIKE ? COLLATE utf8mb4_general_ci) ORDER BY date_creation DESC LIMIT 6");
        $stmt->execute([$term_escaped, $term_escaped]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'id' => $row['id'],
                'label' => '🏢 Type boutique: ' . $row['type_boutique_nom'],
                'value' => $row['type_boutique_nom'],
                'type' => 'type_boutique_direct',
                'type_boutique' => [
                    'id' => $row['id'],
                    'name' => $row['type_boutique_nom'],
                    'description' => $row['description'],
                    'date_creation' => $row['date_creation'],
                    'date_modification' => $row['date_modification']
                ],
                'info' => '',
                'icon' => '🏢',
                'priority' => 760,
                'url' => 'products.php?boutique_type=' . urlencode($row['type_boutique_nom'])
            ];
        }
        dbg_record('type_boutique_direct', $before_tb);
    } catch (PDOException $e) {
        error_log('Direct type_boutique query error: ' . $e->getMessage());
    }

    try {
        // end categories
        $before_end_meta = count($results);
        $stmt = $pdo->prepare("SELECT ecat_id, ecat_name, slug, mcat_id, image FROM tbl_end_category WHERE (ecat_name LIKE ? COLLATE utf8mb4_general_ci OR slug LIKE ? COLLATE utf8mb4_general_ci OR description LIKE ? COLLATE utf8mb4_general_ci) LIMIT 8");
        $stmt->execute([$term_escaped, $term_escaped, $term_escaped]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'id' => $row['ecat_id'],
                'label' => '📂 ' . $row['ecat_name'],
                'value' => $row['ecat_name'],
                'type' => 'category_end_meta',
                'category_end' => $row['ecat_name'],
                'category_end_id' => $row['ecat_id'],
                'category_end_slug' => $row['slug'],
                'category_end_image' => $row['image'],
                'mcat_id' => $row['mcat_id'],
                'icon' => '📂',
                'priority' => 720,
                'url' => 'products.php?category=' . urlencode($row['ecat_name'])
            ];
        }
        dbg_record('category_end_meta', $before_end_meta);
    } catch (PDOException $e) {
        error_log('End category meta query error: ' . $e->getMessage());
    }

    try {
        // mid categories
        $before_mid_meta = count($results);
        $stmt = $pdo->prepare("SELECT mcat_id, mcat_name, image_mid_cat, tcat_id FROM tbl_mid_category WHERE (mcat_name LIKE ? COLLATE utf8mb4_general_ci OR image_mid_cat LIKE ? COLLATE utf8mb4_general_ci OR description LIKE ? COLLATE utf8mb4_general_ci) LIMIT 6");
        $stmt->execute([$term_escaped, $term_escaped, $term_escaped]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'id' => $row['mcat_id'],
                'label' => '📁 ' . $row['mcat_name'],
                'value' => $row['mcat_name'],
                'type' => 'category_mid_meta',
                'category_mid' => $row['mcat_name'],
                'category_mid_id' => $row['mcat_id'],
                'category_mid_image' => $row['image_mid_cat'],
                'category_top_id' => $row['tcat_id'],
                'icon' => '📁',
                'priority' => 730,
                'url' => 'products.php?category=' . urlencode($row['mcat_name'])
            ];
        }
        dbg_record('category_mid_meta', $before_mid_meta);
    } catch (PDOException $e) {
        error_log('Mid category meta query error: ' . $e->getMessage());
    }

    try {
        // top categories
        $before_top_meta = count($results);
        $stmt = $pdo->prepare("SELECT tcat_id, tcat_name, image_categorie, icon_class, show_on_menu FROM tbl_top_category WHERE (tcat_name LIKE ? COLLATE utf8mb4_general_ci OR image_categorie LIKE ? COLLATE utf8mb4_general_ci OR icon_class LIKE ? COLLATE utf8mb4_general_ci OR description LIKE ? COLLATE utf8mb4_general_ci) LIMIT 6");
        $stmt->execute([$term_escaped, $term_escaped, $term_escaped, $term_escaped]);
        $rows_top = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows_top) && strlen($term_clean) > 0) { $stmt->execute([$term_clean_escaped]); $rows_top = $stmt->fetchAll(PDO::FETCH_ASSOC); }
        if (empty($rows_top) && strlen($term_noaccent) > 0) { $stmt->execute([$term_noaccent_escaped]); $rows_top = $stmt->fetchAll(PDO::FETCH_ASSOC); }
        foreach ($rows_top as $row) {
            $results[] = [
                'id' => $row['tcat_id'],
                'label' => '🗂️ ' . $row['tcat_name'],
                'value' => $row['tcat_name'],
                'type' => 'category_top_meta',
                'category_top' => $row['tcat_name'],
                'category_top_id' => $row['tcat_id'],
                'category_top_image' => $row['image_categorie'],
                'category_top_icon' => $row['icon_class'],
                'category_top_show_on_menu' => $row['show_on_menu'],
                'icon' => '🗂️',
                'priority' => 710,
                'url' => 'products.php?category=' . urlencode($row['tcat_name'])
            ];
        }
        dbg_record('category_top_meta', $before_top_meta);
    } catch (PDOException $e) {
        error_log('Top category meta query error: ' . $e->getMessage());
    }
    // --- USER REQUESTED: combined search + individual queries (products, categories, boutiques)
    try {
        $keyword = $term;
        $like = "%{$keyword}%";

        // Define small LIKE snippets for combined SQL interpolation
        $likeSqlProduct = "p_name LIKE :keyword OR p_description LIKE :keyword";
        $likeSqlEndCategory = "ecat_name LIKE :keyword";
        $likeSqlMidCategory = "mcat_name LIKE :keyword";
        $likeSqlTopCategory = "tcat_name LIKE :keyword";
        $likeSqlBoutique = "nom_boutique LIKE :keyword";

        $sql_combined_search = "
        SELECT p_id AS id, p_name AS label, '' AS label_boutique, p_featured_photo AS image, 'product' AS type 
        FROM tbl_product 
        WHERE $likeSqlProduct
        UNION
        SELECT ecat_id AS id, ecat_name AS label, '' AS label_boutique, '' AS image, 'sub_category' AS type 
        FROM tbl_end_category 
        WHERE $likeSqlEndCategory
        UNION
        SELECT mcat_id AS id, mcat_name AS label, '' AS label_boutique, image_mid_cat AS image, 'category' AS type 
        FROM tbl_mid_category 
        WHERE $likeSqlMidCategory
        UNION
        SELECT tcat_id AS id, tcat_name AS label, '' AS label_boutique, image_categorie AS image, 'top_category' AS type 
        FROM tbl_top_category 
        WHERE $likeSqlTopCategory
        UNION
        SELECT id AS id, nom_boutique AS label, '' AS label_boutique, logo AS image, 'boutique' AS type 
        FROM tbl_settings 
        WHERE $likeSqlBoutique
    ";

        // Individual SQL strings
        $sql_product = "
        SELECT p_id AS id,
               p_name AS label,
               nom_boutique AS label_boutique,
               p_featured_photo AS image,
               nom_boutique AS boutique,
               sku,
               p_old_price,
               p_current_price,
               p_qty,
               p_video,
               p_short_description,
               p_feature,
               p_condition,
               p_return_policy,
               p_total_view,
               p_is_featured,
               p_is_active,
               ecat_id,
               mcat_id,
               tcat_id,
               actif,
               date_publication,
               start_date,
               end_date,
               offre_speciale,
               pourcentage_promo,
               p_is_new,
               search_embedding,
               'product' AS type
        FROM tbl_product
        WHERE (
            p_name LIKE :keyword OR
            p_description LIKE :keyword OR
            p_short_description LIKE :keyword OR
            sku LIKE :keyword OR
            nom_boutique LIKE :keyword OR
            CAST(p_id AS CHAR) LIKE :keyword
        )
    ";

        $sql_sub_categories = "
        SELECT ecat_id AS id, ecat_name AS label, '' AS image, 'sub_category' AS type 
        FROM tbl_end_category 
        WHERE ecat_name LIKE :keyword
    ";

        $sql_categories = "
        SELECT mcat_id AS id, mcat_name AS label, image_mid_cat AS image, 'category' AS type 
        FROM tbl_mid_category 
        WHERE mcat_name LIKE :keyword
    ";

        $sql_top_categories = "
        SELECT tcat_id AS id, tcat_name AS label, image_categorie AS image, 'top_category' AS type 
        FROM tbl_top_category 
        WHERE tcat_name LIKE :keyword
    ";

        $sql_nom_boutique = "
        SELECT id AS id, nom_boutique AS label, logo AS image, 'boutique' AS type 
        FROM tbl_settings 
        WHERE nom_boutique LIKE :keyword
    ";

        $stmt_product = $pdo->prepare($sql_product);
        $stmt_sub_categories = $pdo->prepare($sql_sub_categories);
        $stmt_categories = $pdo->prepare($sql_categories);
        $stmt_top_categories = $pdo->prepare($sql_top_categories);
        $stmt_nom_boutique = $pdo->prepare($sql_nom_boutique);

        $stmt_product->execute(['keyword' => $like]);
        $products = $stmt_product->fetchAll(PDO::FETCH_ASSOC);
        if (empty($products) && strlen($term_clean) > 0) {
            // retry with cleaned term (removes symbols like @)
            $stmt_product->execute(['keyword' => $term_clean_escaped]);
            $products = $stmt_product->fetchAll(PDO::FETCH_ASSOC);
        }
        if (empty($products) && strlen($term_noaccent) > 0) {
            // retry with no-accent variant
            $stmt_product->execute(['keyword' => $term_noaccent_escaped]);
            $products = $stmt_product->fetchAll(PDO::FETCH_ASSOC);
        }

        $stmt_sub_categories->execute(['keyword' => $like]);
        $sub_categories = $stmt_sub_categories->fetchAll(PDO::FETCH_ASSOC);
        if (empty($sub_categories) && strlen($term_clean) > 0) {
            $stmt_sub_categories->execute(['keyword' => $term_clean_escaped]);
            $sub_categories = $stmt_sub_categories->fetchAll(PDO::FETCH_ASSOC);
        }
        if (empty($sub_categories) && strlen($term_noaccent) > 0) {
            $stmt_sub_categories->execute(['keyword' => $term_noaccent_escaped]);
            $sub_categories = $stmt_sub_categories->fetchAll(PDO::FETCH_ASSOC);
        }

        $stmt_categories->execute(['keyword' => $like]);
        $categories = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);
        if (empty($categories) && strlen($term_clean) > 0) {
            $stmt_categories->execute(['keyword' => $term_clean_escaped]);
            $categories = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);
        }
        if (empty($categories) && strlen($term_noaccent) > 0) {
            $stmt_categories->execute(['keyword' => $term_noaccent_escaped]);
            $categories = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);
        }

        $stmt_top_categories->execute(['keyword' => $like]);
        $top_categories = $stmt_top_categories->fetchAll(PDO::FETCH_ASSOC);
        if (empty($top_categories) && strlen($term_clean) > 0) {
            $stmt_top_categories->execute(['keyword' => $term_clean_escaped]);
            $top_categories = $stmt_top_categories->fetchAll(PDO::FETCH_ASSOC);
        }
        if (empty($top_categories) && strlen($term_noaccent) > 0) {
            $stmt_top_categories->execute(['keyword' => $term_noaccent_escaped]);
            $top_categories = $stmt_top_categories->fetchAll(PDO::FETCH_ASSOC);
        }

        $stmt_nom_boutique->execute(['keyword' => $like]);
        $nom_boutique = $stmt_nom_boutique->fetchAll(PDO::FETCH_ASSOC);
        // Fallback PHP-side pour boutiques (accent/symbol-insensitive)
        if (empty($nom_boutique) && strlen($term_noaccent) > 0) {
            $stmt = $pdo->query("SELECT id, nom_boutique, logo FROM tbl_settings");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $name_norm = strtolower(remove_accents_php($row['nom_boutique'] ?? ''));
                if (strpos($name_norm, $term_noaccent) !== false) {
                    $nom_boutique[] = $row;
                }
            }
        }
        if (empty($nom_boutique) && strlen($term_clean) > 0) {
            $stmt_nom_boutique->execute(['keyword' => $term_clean_escaped]);
            $nom_boutique = $stmt_nom_boutique->fetchAll(PDO::FETCH_ASSOC);
        }
        if (empty($nom_boutique) && strlen($term_noaccent) > 0) {
            $stmt_nom_boutique->execute(['keyword' => $term_noaccent_escaped]);
            $nom_boutique = $stmt_nom_boutique->fetchAll(PDO::FETCH_ASSOC);
        }

        // Fusionner les résultats fournis par l'utilisateur
        $results = array_merge($results, $products, $sub_categories, $categories, $top_categories, $nom_boutique);

        // Normalize: ensure every item has label and value and limit to 12 (non-destructive to existing flow)
        $normalized = [];
        foreach ($results as $r) {
            $label = $r['label'] ?? ($r['nom_boutique'] ?? '');
            if (!$label) continue;
            $normalized[] = [
                'id' => $r['id'] ?? null,
                'label' => $label,
                'value' => $label,
                'image' => $r['image'] ?? '',
                'type' => $r['type'] ?? 'product',
                'boutique' => $r['boutique'] ?? ($r['label_boutique'] ?? '')
            ];
            if (count($normalized) >= 12) break;
        }

        // If normalized has items, prefer to append them as higher-priority fallback
        if (!empty($normalized)) {
            foreach ($normalized as $nr) {
                $nr['priority'] = 600; // lower priority than advanced blocks
                $results[] = $nr;
            }
        }
    } catch (PDOException $e) {
        error_log('Combined/individual search block error: ' . $e->getMessage());
    }

    // === Additional explicit full-field queries requested by user ===
    try {
        // type_boutique full
        $before_type_full = count($results);
        $stmt = $pdo->prepare("SELECT id, type_boutique_nom, description, date_creation, date_modification FROM type_boutique WHERE type_boutique_nom LIKE ? OR description LIKE ? LIMIT 8");
        $stmt->execute([$term_escaped, $term_escaped]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows) && strlen($term_clean) > 0) { $stmt->execute([$term_clean_escaped, $term_clean_escaped]); $rows = $stmt->fetchAll(PDO::FETCH_ASSOC); }
        if (empty($rows) && strlen($term_noaccent) > 0) { $stmt->execute([$term_noaccent_escaped, $term_noaccent_escaped]); $rows = $stmt->fetchAll(PDO::FETCH_ASSOC); }
        foreach ($rows as $row) {
            $results[] = [
                'id' => $row['id'],
                'label' => '🏢 ' . $row['type_boutique_nom'],
                'value' => $row['type_boutique_nom'],
                'type' => 'type_boutique_full',
                'type_boutique_id' => $row['id'],
                'type_boutique_nom' => $row['type_boutique_nom'],
                'type_boutique_description' => $row['description'],
                'type_boutique_date_creation' => $row['date_creation'],
                'type_boutique_date_modification' => $row['date_modification'],
                'priority' => 780,
                'icon' => '🏢',
                'url' => 'products.php?boutique_type=' . urlencode($row['type_boutique_nom'])
            ];
        }
        dbg_record('type_boutique_full', $before_type_full);
    } catch (PDOException $e) {
        error_log('type_boutique_full error: ' . $e->getMessage());
    }

    try {
        // tbl_boutique full (complete fields)
        $before_boutique_full = count($results);
        $stmt = $pdo->prepare("SELECT id, id_proprietaire, nom_boutique, type_boutique, description AS description_boutique, email, adress_physique, numero_telephone, actif, date_creation, last_activity FROM tbl_boutique WHERE nom_boutique LIKE ? OR description LIKE ? OR email LIKE ? LIMIT 10");
        $stmt->execute([$term_escaped, $term_escaped, $term_escaped]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows) && strlen($term_clean) > 0) { $stmt->execute([$term_clean_escaped, $term_clean_escaped, $term_clean_escaped]); $rows = $stmt->fetchAll(PDO::FETCH_ASSOC); }
        if (empty($rows) && strlen($term_noaccent) > 0) { $stmt->execute([$term_noaccent_escaped, $term_noaccent_escaped, $term_noaccent_escaped]); $rows = $stmt->fetchAll(PDO::FETCH_ASSOC); }
        foreach ($rows as $row) {
            $results[] = [
                'id' => $row['id'],
                'label' => '🏪 ' . $row['nom_boutique'],
                'value' => $row['nom_boutique'],
                'type' => 'boutique_full',
                'id_proprietaire' => $row['id_proprietaire'],
                'nom_boutique' => $row['nom_boutique'],
                'type_boutique' => $row['type_boutique'],
                'description_boutique' => $row['description_boutique'],
                'email' => $row['email'],
                'adress_physique' => $row['adress_physique'],
                'numero_telephone' => $row['numero_telephone'],
                'actif' => $row['actif'],
                'date_creation' => $row['date_creation'],
                'last_activity' => $row['last_activity'],
                'priority' => 920,
                'icon' => '🏪',
                'url' => 'products.php?boutique=' . urlencode($row['nom_boutique'])
            ];
        }
        dbg_record('tbl_boutique_full', $before_boutique_full);
    } catch (PDOException $e) {
        error_log('tbl_boutique_full error: ' . $e->getMessage());
    }

    try {
        // tbl_mid_category full
        $before_mid_full = count($results);
        $stmt = $pdo->prepare("SELECT mcat_id, mcat_name, image_mid_cat, tcat_id FROM tbl_mid_category WHERE mcat_name LIKE ? OR image_mid_cat LIKE ? LIMIT 8");
        $stmt->execute([$term_escaped, $term_escaped]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows) && strlen($term_clean) > 0) { $stmt->execute([$term_clean_escaped, $term_clean_escaped]); $rows = $stmt->fetchAll(PDO::FETCH_ASSOC); }
        if (empty($rows) && strlen($term_noaccent) > 0) { $stmt->execute([$term_noaccent_escaped, $term_noaccent_escaped]); $rows = $stmt->fetchAll(PDO::FETCH_ASSOC); }
        foreach ($rows as $row) {
            $results[] = [
                'id' => $row['mcat_id'],
                'label' => '📂 ' . $row['mcat_name'],
                'value' => $row['mcat_name'],
                'type' => 'mid_category_full',
                'mcat_id' => $row['mcat_id'],
                'mcat_name' => $row['mcat_name'],
                'image_mid_cat' => $row['image_mid_cat'],
                'tcat_id' => $row['tcat_id'],
                'priority' => 700,
                'icon' => '📂',
                'url' => 'products.php?category=' . urlencode($row['mcat_name'])
            ];
        }
        dbg_record('mid_category_full', $before_mid_full);
    } catch (PDOException $e) {
        error_log('mid_category_full error: ' . $e->getMessage());
    }

    try {
        // tbl_end_category full
        $before_end_full = count($results);
        $stmt = $pdo->prepare("SELECT ecat_id, ecat_name, slug, mcat_id, image FROM tbl_end_category WHERE ecat_name LIKE ? OR slug LIKE ? LIMIT 10");
        $stmt->execute([$term_escaped, $term_escaped]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows) && strlen($term_clean) > 0) { $stmt->execute([$term_clean_escaped, $term_clean_escaped]); $rows = $stmt->fetchAll(PDO::FETCH_ASSOC); }
        if (empty($rows) && strlen($term_noaccent) > 0) { $stmt->execute([$term_noaccent_escaped, $term_noaccent_escaped]); $rows = $stmt->fetchAll(PDO::FETCH_ASSOC); }
        foreach ($rows as $row) {
            $results[] = [
                'id' => $row['ecat_id'],
                'label' => '📋 ' . $row['ecat_name'],
                'value' => $row['ecat_name'],
                'type' => 'end_category_full',
                'ecat_id' => $row['ecat_id'],
                'ecat_name' => $row['ecat_name'],
                'slug' => $row['slug'],
                'mcat_id' => $row['mcat_id'],
                'image' => $row['image'],
                'priority' => 700,
                'icon' => '📋',
                'url' => 'products.php?category=' . urlencode($row['ecat_name'])
            ];
        }
        dbg_record('end_category_full', $before_end_full);
    } catch (PDOException $e) {
        error_log('end_category_full error: ' . $e->getMessage());
    }

    try {
        // tbl_top_category full (again, ensure image/icon/show_on_menu)
        $before_top_full = count($results);
        $stmt = $pdo->prepare("SELECT tcat_id, image_categorie, tcat_name, icon_class, show_on_menu FROM tbl_top_category WHERE tcat_name LIKE ? OR icon_class LIKE ? LIMIT 8");
        $stmt->execute([$term_escaped, $term_escaped]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows) && strlen($term_clean) > 0) { $stmt->execute([$term_clean_escaped, $term_clean_escaped]); $rows = $stmt->fetchAll(PDO::FETCH_ASSOC); }
        if (empty($rows) && strlen($term_noaccent) > 0) { $stmt->execute([$term_noaccent_escaped, $term_noaccent_escaped]); $rows = $stmt->fetchAll(PDO::FETCH_ASSOC); }
        foreach ($rows as $row) {
            $results[] = [
                'id' => $row['tcat_id'],
                'label' => '📁 ' . $row['tcat_name'],
                'value' => $row['tcat_name'],
                'type' => 'top_category_full',
                'tcat_id' => $row['tcat_id'],
                'image_categorie' => $row['image_categorie'],
                'tcat_name' => $row['tcat_name'],
                'icon_class' => $row['icon_class'],
                'show_on_menu' => $row['show_on_menu'],
                'priority' => 710,
                'icon' => '📁',
                'url' => 'products.php?category=' . urlencode($row['tcat_name'])
            ];
        }
        dbg_record('top_category_full', $before_top_full);
    } catch (PDOException $e) {
        error_log('top_category_full error: ' . $e->getMessage());
    }

    // If boutiques matched, surface their categories and types (helps queries like @toteka)
    try {
        $boutique_names = [];
        foreach ($results as $r) {
            if (in_array($r['type'], ['boutique', 'boutique_tbl', 'boutique_full', 'boutique_detailed', 'boutique_fallback'])) {
                $name = $r['value'] ?? $r['label'] ?? null;
                if ($name) $boutique_names[] = $name;
            }
        }
        $boutique_names = array_values(array_unique($boutique_names));
        if (!empty($boutique_names)) {
            // Build placeholders
            $placeholders = implode(',', array_fill(0, count($boutique_names), '?'));
            // Find end categories from products of these boutiques
            $sql = "SELECT DISTINCT ec.ecat_id, ec.ecat_name, ec.slug, ec.mcat_id, ec.image FROM tbl_product p JOIN tbl_end_category ec ON p.ecat_id = ec.ecat_id WHERE p.nom_boutique IN ($placeholders) AND p.p_is_active = 1 LIMIT 8";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($boutique_names);
            $found_end = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($found_end as $row) {
                $results[] = [
                    'id' => $row['ecat_id'],
                    'label' => '📋 ' . $row['ecat_name'],
                    'value' => $row['ecat_name'],
                    'type' => 'category_end_from_boutique',
                    'ecat_id' => $row['ecat_id'],
                    'ecat_name' => $row['ecat_name'],
                    'slug' => $row['slug'],
                    'mcat_id' => $row['mcat_id'],
                    'image' => $row['image'],
                    'priority' => 740,
                    'icon' => '📋',
                    'url' => 'products.php?category=' . urlencode($row['ecat_name'])
                ];
            }

            // Find mid categories
            $mids = [];
            foreach ($found_end as $e) { if (!empty($e['mcat_id'])) $mids[] = $e['mcat_id']; }
            $mids = array_values(array_unique($mids));
            if (!empty($mids)) {
                $place = implode(',', array_fill(0, count($mids), '?'));
                $stmt = $pdo->prepare("SELECT mcat_id, mcat_name, image_mid_cat, tcat_id FROM tbl_mid_category WHERE mcat_id IN ($place) LIMIT 8");
                $stmt->execute($mids);
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $results[] = [
                        'id' => $row['mcat_id'],
                        'label' => '📁 ' . $row['mcat_name'],
                        'value' => $row['mcat_name'],
                        'type' => 'category_mid_from_boutique',
                        'mcat_id' => $row['mcat_id'],
                        'mcat_name' => $row['mcat_name'],
                        'image_mid_cat' => $row['image_mid_cat'],
                        'tcat_id' => $row['tcat_id'],
                        'priority' => 730,
                        'icon' => '📁',
                        'url' => 'products.php?category=' . urlencode($row['mcat_name'])
                    ];
                }
            }

            // Find top categories via mids
            $tids = [];
            foreach ($mids as $mid) {
                $stmt = $pdo->prepare('SELECT tcat_id FROM tbl_mid_category WHERE mcat_id = ?');
                $stmt->execute([$mid]);
                $r = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($r && !empty($r['tcat_id'])) $tids[] = $r['tcat_id'];
            }
            $tids = array_values(array_unique($tids));
            if (!empty($tids)) {
                $place = implode(',', array_fill(0, count($tids), '?'));
                $stmt = $pdo->prepare("SELECT tcat_id, tcat_name, image_categorie, icon_class, show_on_menu FROM tbl_top_category WHERE tcat_id IN ($place) LIMIT 8");
                $stmt->execute($tids);
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $results[] = [
                        'id' => $row['tcat_id'],
                        'label' => '🗂️ ' . $row['tcat_name'],
                        'value' => $row['tcat_name'],
                        'type' => 'category_top_from_boutique',
                        'tcat_id' => $row['tcat_id'],
                        'image_categorie' => $row['image_categorie'],
                        'tcat_name' => $row['tcat_name'],
                        'icon_class' => $row['icon_class'],
                        'show_on_menu' => $row['show_on_menu'],
                        'priority' => 720,
                        'icon' => '🗂️',
                        'url' => 'products.php?category=' . urlencode($row['tcat_name'])
                    ];
                }
            }

            // Find type_boutique ids from products of these boutiques
            $stmt = $pdo->prepare("SELECT DISTINCT p.type_boutique_id FROM tbl_product p WHERE p.nom_boutique IN ($placeholders) AND p.p_is_active = 1 AND p.type_boutique_id IS NOT NULL LIMIT 10");
            $stmt->execute($boutique_names);
            $type_ids = [];
            while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) { if (!empty($r['type_boutique_id'])) $type_ids[] = $r['type_boutique_id']; }
            $type_ids = array_values(array_unique($type_ids));
            if (!empty($type_ids)) {
                $place = implode(',', array_fill(0, count($type_ids), '?'));
                $stmt = $pdo->prepare("SELECT id, type_boutique_nom, description, date_creation, date_modification FROM type_boutique WHERE id IN ($place) LIMIT 8");
                $stmt->execute($type_ids);
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $results[] = [
                        'id' => $row['id'],
                        'label' => '🏢 ' . $row['type_boutique_nom'],
                        'value' => $row['type_boutique_nom'],
                        'type' => 'type_boutique_from_boutique',
                        'type_boutique' => [
                            'id' => $row['id'],
                            'name' => $row['type_boutique_nom'],
                            'description' => $row['description'],
                            'date_creation' => $row['date_creation'],
                            'date_modification' => $row['date_modification']
                        ],
                        'priority' => 800,
                        'icon' => '🏢',
                        'url' => 'products.php?boutique_type=' . urlencode($row['type_boutique_nom'])
                    ];
                }
            }
        }
    } catch (PDOException $e) {
        error_log('derive categories/types from boutiques error: ' . $e->getMessage());
    }

    foreach ($results as $r) {
        $key = $r['type'] . '_' . strtolower($r['label']);
        if (!isset($seen[$key])) {
            $seen[$key] = true;
            $unique_results[] = $r;
        }
    }
    
    // Trier par priorité (plus haute d'abord)
    usort($unique_results, function($a, $b) {
        $priority_a = isset($a['priority']) ? $a['priority'] : 500;
        $priority_b = isset($b['priority']) ? $b['priority'] : 500;
        return $priority_b - $priority_a;
    });
    
    // Limiter à 20 résultats max
    $unique_results = array_slice($unique_results, 0, 20);

    if (isset($_GET['debug']) && $_GET['debug'] == '1') {
        echo json_encode(['debug' => $debug, 'results' => $unique_results], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode($unique_results, JSON_UNESCAPED_UNICODE);
    }
    
} catch (Exception $e) {
    error_log("Autocomplete error: " . $e->getMessage());
    echo json_encode([
        [
            'label' => '⚠️ Erreur de recherche',
            'value' => $term,
            'type' => 'error',
            'icon' => '⚠️'
        ]
    ], JSON_UNESCAPED_UNICODE);
}
