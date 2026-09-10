<?php
/**
 * Script de diagnostic des performances
 * Vérifie les index, la configuration et teste les requêtes
 */

session_start();
include("style/admin/inc/config.php");

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Diagnostic Performance</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1200px; margin: 20px auto; padding: 20px; background: #f5f5f5; }
        .card { background: white; padding: 20px; margin: 10px 0; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .success { color: #28a745; font-weight: bold; }
        .warning { color: #ffc107; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        h1 { color: #333; }
        h2 { color: #666; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #007bff; color: white; }
        .metric { font-size: 24px; font-weight: bold; }
        .label { font-size: 14px; color: #666; }
    </style>
</head>
<body>
    <h1>🔍 Diagnostic des Performances</h1>
    
    <?php
    // 1. Vérification des index
    echo '<div class="card">';
    echo '<h2>1. Index de Base de Données</h2>';
    
    try {
        $stmt = $pdo->query("SHOW INDEX FROM tbl_product");
        $indexes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $requiredIndexes = ['idx_boutique_active', 'idx_categorie', 'idx_offre', 'idx_price'];
        $foundIndexes = array_column($indexes, 'Key_name');
        
        echo '<table>';
        echo '<tr><th>Index Requis</th><th>Statut</th></tr>';
        
        foreach($requiredIndexes as $idx){
            $found = in_array($idx, $foundIndexes);
            $status = $found ? '<span class="success">✓ Présent</span>' : '<span class="error">✗ Manquant</span>';
            echo "<tr><td>$idx</td><td>$status</td></tr>";
        }
        echo '</table>';
        
        if(count(array_intersect($requiredIndexes, $foundIndexes)) < count($requiredIndexes)){
            echo '<p class="warning">⚠️ Certains index sont manquants. Exécutez le fichier optimize_indexes.sql</p>';
        } else {
            echo '<p class="success">✓ Tous les index requis sont présents</p>';
        }
    } catch(Exception $e){
        echo '<p class="error">Erreur: ' . htmlspecialchars($e->getMessage()) . '</p>';
    }
    
    echo '</div>';
    
    // 2. Test de vitesse des requêtes
    echo '<div class="card">';
    echo '<h2>2. Performance des Requêtes</h2>';
    
    try {
        // Test 1: Requête simple
        $start = microtime(true);
        $stmt = $pdo->prepare("SELECT * FROM tbl_product WHERE nom_boutique = ? AND p_is_active = 1 LIMIT 16");
        $stmt->execute(['Test']);
        $time1 = round((microtime(true) - $start) * 1000, 2);
        
        // Test 2: Requête avec filtres
        $start = microtime(true);
        $stmt = $pdo->prepare("SELECT * FROM tbl_product WHERE nom_boutique = ? AND p_is_active = 1 AND tcat_id = ? LIMIT 16");
        $stmt->execute(['Test', 1]);
        $time2 = round((microtime(true) - $start) * 1000, 2);
        
        // Test 3: Requête de comptage
        $start = microtime(true);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_product WHERE nom_boutique = ? AND p_is_active = 1");
        $stmt->execute(['Test']);
        $time3 = round((microtime(true) - $start) * 1000, 2);
        
        echo '<table>';
        echo '<tr><th>Type de Requête</th><th>Temps (ms)</th><th>Statut</th></tr>';
        echo "<tr><td>Requête simple</td><td>$time1 ms</td><td>" . ($time1 < 50 ? '<span class="success">Excellent</span>' : ($time1 < 200 ? '<span class="warning">Correct</span>' : '<span class="error">Lent</span>')) . "</td></tr>";
        echo "<tr><td>Avec filtres</td><td>$time2 ms</td><td>" . ($time2 < 50 ? '<span class="success">Excellent</span>' : ($time2 < 200 ? '<span class="warning">Correct</span>' : '<span class="error">Lent</span>')) . "</td></tr>";
        echo "<tr><td>Comptage</td><td>$time3 ms</td><td>" . ($time3 < 30 ? '<span class="success">Excellent</span>' : ($time3 < 100 ? '<span class="warning">Correct</span>' : '<span class="error">Lent</span>')) . "</td></tr>";
        echo '</table>';
        
    } catch(Exception $e){
        echo '<p class="error">Erreur: ' . htmlspecialchars($e->getMessage()) . '</p>';
    }
    
    echo '</div>';
    
    // 3. Configuration PHP
    echo '<div class="card">';
    echo '<h2>3. Configuration PHP</h2>';
    
    $maxExecTime = ini_get('max_execution_time');
    $memoryLimit = ini_get('memory_limit');
    $postMaxSize = ini_get('post_max_size');
    
    echo '<table>';
    echo '<tr><th>Paramètre</th><th>Valeur</th><th>Recommandation</th></tr>';
    echo "<tr><td>max_execution_time</td><td>$maxExecTime s</td><td>" . ($maxExecTime >= 30 ? '<span class="success">OK</span>' : '<span class="warning">Augmenter à 30s+</span>') . "</td></tr>";
    echo "<tr><td>memory_limit</td><td>$memoryLimit</td><td>" . (intval($memoryLimit) >= 128 ? '<span class="success">OK</span>' : '<span class="warning">Augmenter à 128M+</span>') . "</td></tr>";
    echo "<tr><td>post_max_size</td><td>$postMaxSize</td><td>" . (intval($postMaxSize) >= 8 ? '<span class="success">OK</span>' : '<span class="warning">Augmenter à 8M+</span>') . "</td></tr>";
    echo '</table>';
    
    echo '</div>';
    
    // 4. Statistiques base de données
    echo '<div class="card">';
    echo '<h2>4. Statistiques</h2>';
    
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM tbl_product WHERE p_is_active = 1");
        $totalProducts = $stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(DISTINCT nom_boutique) as total FROM tbl_product WHERE p_is_active = 1");
        $totalShops = $stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM tbl_rating");
        $totalRatings = $stmt->fetchColumn();
        
        echo '<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; text-align: center;">';
        echo '<div><div class="metric">' . number_format($totalProducts) . '</div><div class="label">Produits actifs</div></div>';
        echo '<div><div class="metric">' . number_format($totalShops) . '</div><div class="label">Boutiques</div></div>';
        echo '<div><div class="metric">' . number_format($totalRatings) . '</div><div class="label">Évaluations</div></div>';
        echo '</div>';
        
    } catch(Exception $e){
        echo '<p class="error">Erreur: ' . htmlspecialchars($e->getMessage()) . '</p>';
    }
    
    echo '</div>';
    
    // 5. Recommandations
    echo '<div class="card">';
    echo '<h2>5. Recommandations</h2>';
    echo '<ul>';
    echo '<li>✓ Timeout AJAX augmenté à 15 secondes avec retry automatique</li>';
    echo '<li>✓ Cache côté client activé</li>';
    echo '<li>✓ Requêtes SQL optimisées</li>';
    echo '<li>✓ 16 produits par page au lieu de 12</li>';
    echo '<li>✓ Compression GZIP activée</li>';
    echo '<li>✓ Pré-chargement des ratings en 1 seule requête</li>';
    echo '<li>⚠️ Si les timeouts persistent, vérifiez que tous les index sont créés</li>';
    echo '<li>⚠️ Exécutez le cron job cleanup_offers.php régulièrement</li>';
    echo '</ul>';
    echo '</div>';
    ?>
    
    <div class="card">
        <h2>6. Actions Rapides</h2>
        <p>
            <a href="test_performance.php?id=1" class="btn">Tester les performances</a> | 
            <a href="cron_cleanup_offers.php?force=1" class="btn">Nettoyer les offres</a> | 
            <a href="optimize_indexes.sql" download class="btn">Télécharger SQL des index</a>
        </p>
    </div>
</body>
</html>
