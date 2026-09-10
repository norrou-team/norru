<?php
// ===============================
// CONFIGURATION DB AMÉLIORÉE
// ===============================
require_once('admin/inc/config.php');



// ===============================
// PONDÉRATION DES EVENTS
// ===============================
$eventScores = [
    'product_view' => 1,
    'wishlist_add' => 3,
    'compare_add'  => 4,
    'add_to_cart'  => 6,
    'purchase'     => 12,
       'visit'        => 1,
    'page_view'    => 2
];

// Batch size pour le traitement par lots
define('BATCH_SIZE', 500);
define('MAX_EXECUTION_TIME', 25); // secondes

$startTime = time();
$totalProcessed = 0;

// ===============================
// RÉCUPÉRER EVENTS NON TRAITÉS (avec index optimisé)
// ===============================
try {
    $pdo->beginTransaction();
    // Afficher base et utilisateur pour vérifier le contexte de connexion
    try {
        $currentDb = $pdo->query('SELECT DATABASE()')->fetchColumn();
        $currentUser = $pdo->query('SELECT CURRENT_USER()')->fetchColumn();
        echo "Connected DB: $currentDb, MySQL user: $currentUser\n";
    } catch (Exception $e) {
        echo "Unable to read DB/user: " . $e->getMessage() . "\n";
    }
    
    $stmt = $pdo->prepare("
        SELECT 
            ae.event_id, 
            ae.cust_id, 
            ae.session_id, 
            ae.product_id, 
            ae.boutique_id,
            ae.event_type,
            p.tcat_id,
            p.mcat_id,
            p.ecat_id
        FROM tbl_analytics_events ae
        INNER JOIN tbl_product p ON ae.product_id = p.p_id
        WHERE ae.processed = 0
        AND ae.event_type IN ('product_view', 'wishlist_add', 'compare_add', 'add_to_cart', 'purchase','visit','page_view')
        ORDER BY ae.created_at ASC
        LIMIT :batch_size
        FOR UPDATE
    ");
    
    $stmt->bindValue(':batch_size', BATCH_SIZE, PDO::PARAM_INT);
    $stmt->execute();
    $events = $stmt->fetchAll();
    
    if (!$events) {
        $pdo->rollBack();
        echo "Aucun nouvel event à traiter\n";
        exit;
    }
    
    echo "Traitement de " . count($events) . " events...\n";

// ===============================
// PRÉPARATION DES REQUÊTES OPTIMISÉES
// ===============================
$upsertStats = $pdo->prepare("INSERT INTO tbl_user_category_stats
    (cust_id, session_id, tcat_id, mcat_id, ecat_id, boutique_id, score, last_event_at, updated_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
    ON DUPLICATE KEY UPDATE
        score = score + VALUES(score),
        last_event_at = GREATEST(last_event_at, NOW()),
        updated_at = NOW()");

$markProcessed = $pdo->prepare("UPDATE tbl_analytics_events
    SET processed = 1, processed_at = NOW()
    WHERE event_id = ?");

// ===============================
// TRAITEMENT DES EVENTS PAR BATCH
// ===============================
$processedCount = 0;
$errorCount = 0;
$eventIds = [];
$_debugShown = 0;

foreach ($events as $event) {
    // Vérifier le temps d'exécution
    if ((time() - $startTime) > MAX_EXECUTION_TIME) {
        echo "Limite de temps atteinte, arrêt du traitement\n";
        break;
    }

    if (!isset($eventScores[$event['event_type']])) {
        $errorCount++;
        continue;
    }

    $points = $eventScores[$event['event_type']];

    // Vérifier que les catégories existent
    if (empty($event['tcat_id']) || empty($event['mcat_id']) || empty($event['ecat_id'])) {
        $errorCount++;
        $eventIds[] = $event['event_id'];
        continue;
    }

    try {
        // Mise à jour stats catégorie utilisateur
        $upsertParams = [
            $event['cust_id'] ?: null,
            $event['session_id'] ?: null,
            $event['tcat_id'],
            $event['mcat_id'],
            $event['ecat_id'],
            $event['boutique_id'],
            $points
        ];
        $upsertStats->execute($upsertParams);
        // Vérifier erreurs d'upsert et nombre de lignes affectées
        $upsertErr = $upsertStats->errorInfo();
        $upsertAffected = $upsertStats->rowCount();
        echo "UPSERT event_id=" . var_export($event['event_id'], true) . " affected=" . $upsertAffected . " err=" . var_export($upsertErr, true) . "\n";
        if ($upsertErr[0] !== '00000') {
            error_log("Upsert failed for event_id " . var_export($event['event_id'], true) . ": " . var_export($upsertErr, true));
        }

        // Diagnostic: vérifier l'état actuel du champ `processed`
        $checkStmt = $pdo->prepare("SELECT processed, event_id FROM tbl_analytics_events WHERE event_id = ?");
        $checkStmt->execute([$event['event_id']]);
        $row = $checkStmt->fetch();
        $currentProcessed = $row ? $row['processed'] : false;
        $fetchedEventId = $row ? $row['event_id'] : null;
        if ($currentProcessed === false) {
            error_log("Event non trouvé dans tbl_analytics_events: event_id " . var_export($event['event_id'], true));
        } else {
            error_log("Avant UPDATE: event_id=" . var_export($event['event_id'], true) . " (fetched event_id=" . var_export($fetchedEventId, true) . ") processed=" . var_export($currentProcessed, true));
        }

        // Marquer event comme traité
        if (is_numeric($event['event_id'])) {
            $markProcessed->bindValue(1, (int)$event['event_id'], PDO::PARAM_INT);
            $paramDesc = 'INT';
        } else {
            $markProcessed->bindValue(1, $event['event_id'], PDO::PARAM_STR);
            $paramDesc = 'STR';
        }
        $markProcessed->execute();

        if ($markProcessed->rowCount() === 0) {
            error_log("Échec marquage event traité pour event_id " . var_export($event['event_id'], true) . "; affected rows=0; paramType={$paramDesc}");
            $err = $markProcessed->errorInfo();
            error_log("PDO errorInfo (markProcessed): " . var_export($err, true));
            $checkStmt->execute([$event['event_id']]);
            $afterRow = $checkStmt->fetch();
            $afterProcessed = $afterRow ? $afterRow['processed'] : null;
            error_log("Après UPDATE: event_id=" . var_export($event['event_id'], true) . " processed=" . var_export($afterProcessed, true) . " fetched_event_id=" . var_export($afterRow['event_id'] ?? null, true));
            $errorCount++;
        } else {
            // Commit immédiat pour persister chaque événement traité
            try {
                $pdo->commit();
                $pdo->beginTransaction();
            } catch (Exception $e) {
                error_log('Commit error after processing event ' . var_export($event['event_id'], true) . ': ' . $e->getMessage());
            }
            $processedCount++;
            $eventIds[] = $event['event_id'];
        }

    } catch (PDOException $e) {
        $msg = "Erreur traitement event " . var_export($event['event_id'], true) . ": " . $e->getMessage();
        error_log($msg);
        echo $msg . "\n";
        $upsertInfo = $upsertStats->errorInfo();
        error_log("Upsert errorInfo: " . var_export($upsertInfo, true));
        echo "Upsert errorInfo: " . var_export($upsertInfo, true) . "\n";
        error_log("Event data: " . var_export($event, true));
        echo "Event data: " . var_export($event, true) . "\n";
        $errorCount++;
        // Stopper pour debug
        break;
    }
}

// Commit la transaction
$pdo->commit();
$totalProcessed += $processedCount;

echo "\n=== RÉSUMÉ ===\n";
echo "Events traités avec succès: $processedCount\n";
echo "Events en erreur: $errorCount\n";
echo "Durée d'exécution: " . (time() - $startTime) . " secondes\n";

// ===============================
// NETTOYAGE DES ANCIENNES STATS (optionnel)
// ===============================
if ($processedCount > 0) {
    try {
        // Supprimer les stats inactives depuis plus de 90 jours
        $deleted = $pdo->exec("
            DELETE FROM tbl_user_category_stats
            WHERE last_event_at < DATE_SUB(NOW(), INTERVAL 90 DAY)
            LIMIT 1000
        ");
        
        if ($deleted > 0) {
            echo "Stats anciennes nettoyées: $deleted\n";
        }
    } catch (PDOException $e) {
        error_log("Erreur nettoyage stats: " . $e->getMessage());
    }
}

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Erreur critique cron_update_user_category_stats: " . $e->getMessage());
    echo "Erreur: " . $e->getMessage() . "\n";
    exit(1);
}
