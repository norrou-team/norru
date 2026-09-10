<?php
// ===============================
// CONFIGURATION DB
// ===============================
$pdo = new PDO(
    "mysql:host=localhost;dbname=YOUR_DB;charset=utf8mb4",
    "DB_USER",
    "DB_PASS",
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]
);

// ===============================
// PONDÉRATION DES EVENTS
// ===============================
$eventScores = [
    'product_view' => 1,
    'wishlist_add' => 3,
    'compare_add'  => 4,
    'add_to_cart'  => 6,
    'purchase'     => 12
];

// ===============================
// RÉCUPÉRER EVENTS NON TRAITÉS
// ===============================
$events = $pdo->query("
    SELECT event_id, cust_id, session_id, product_id, event_type
    FROM tbl_analytics_events
    WHERE processed = 0
    AND event_type IN (
        'product_view',
        'wishlist_add',
        'compare_add',
        'add_to_cart',
        'purchase'
    )
    ORDER BY created_at ASC
    LIMIT 500
")->fetchAll();

if (!$events) {
    echo "Aucun nouvel event\n";
    exit;
}

// ===============================
// PRÉPARATION DES REQUÊTES
// ===============================
$getCategory = $pdo->prepare("
    SELECT tcat_id, mcat_id
    FROM tbl_product
    WHERE p_id = ?
");

$upsertStats = $pdo->prepare("
    INSERT INTO tbl_user_category_stats
    (cust_id, session_id, tcat_id, mcat_id, score, last_event_at, updated_at)
    VALUES (?, ?, ?, ?, ?, NOW(), NOW())
    ON DUPLICATE KEY UPDATE
        score = score + VALUES(score),
        last_event_at = NOW(),
        updated_at = NOW()
");

$markProcessed = $pdo->prepare("
    UPDATE tbl_analytics_events
    SET processed = 1
    WHERE event_id = ?
");

// ===============================
// TRAITEMENT DES EVENTS
// ===============================
foreach ($events as $event) {

    if (!isset($eventScores[$event['event_type']])) {
        continue;
    }

    $points = $eventScores[$event['event_type']];

    // Récupérer la catégorie du produit
    $getCategory->execute([$event['product_id']]);
    $category = $getCategory->fetch();

    if (!$category) {
        continue;
    }

    // Mise à jour stats catégorie utilisateur
    $upsertStats->execute([
        $event['cust_id'],
        $event['session_id'],
        $category['tcat_id'],
        $category['mcat_id'],
        $points
    ]);

    // Marquer event comme traité
    $markProcessed->execute([$event['event_id']]);
}

echo count($events) . " events traités avec succès\n";
