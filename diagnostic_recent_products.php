<?php
/**
 * Script de diagnostic pour vérifier la configuration du système
 * de produits récemment consultés
 */

// Activer l'affichage des erreurs pour le diagnostic
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <title>Diagnostic Système</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        h1 { color: #333; border-bottom: 3px solid #007bff; padding-bottom: 10px; }
        .test { padding: 15px; margin: 10px 0; border-radius: 4px; }
        .success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
        .error { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
        .info { background: #d1ecf1; color: #0c5460; border-left: 4px solid #17a2b8; }
        .warning { background: #fff3cd; color: #856404; border-left: 4px solid #ffc107; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 4px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { padding: 8px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #007bff; color: white; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔍 Diagnostic Système - Produits Récemment Consultés</h1>";

// Test 1 : Configuration PHP
echo "<h2>1. Configuration PHP</h2>";
$phpVersion = phpversion();
$sessionStatus = session_status();
echo "<div class='test " . (version_compare($phpVersion, '7.0', '>=') ? "success" : "error") . "'>";
echo "✓ Version PHP : $phpVersion " . (version_compare($phpVersion, '7.0', '>=') ? "(OK)" : "(Mettre à jour)");
echo "</div>";

echo "<div class='test info'>";
echo "Session status : " . ($sessionStatus === PHP_SESSION_NONE ? "Aucune" : ($sessionStatus === PHP_SESSION_DISABLED ? "Désactivée" : "Active"));
echo "</div>";

// Test 2 : Connexion Base de données
echo "<h2>2. Connexion Base de Données</h2>";
try {
    if (file_exists(__DIR__ . '/style/admin/inc/config.php')) {
        require_once __DIR__ . '/style/admin/inc/config.php';
        echo "<div class='test success'>✓ Fichier config.php trouvé et chargé</div>";
        
        if (isset($pdo)) {
            echo "<div class='test success'>✓ Connexion PDO établie</div>";
            
            // Test 3 : Vérifier la table analytics
            echo "<h2>3. Table tbl_analytics_events</h2>";
            try {
                $stmt = $pdo->query("SHOW TABLES LIKE 'tbl_analytics_events'");
                if ($stmt->rowCount() > 0) {
                    echo "<div class='test success'>✓ Table tbl_analytics_events existe</div>";
                    
                    // Compter les événements
                    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tbl_analytics_events");
                    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                    echo "<div class='test info'>ℹ Nombre total d'événements : $total</div>";
                    
                    // Compter les événements view_product
                    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tbl_analytics_events WHERE event_type = 'view_product'");
                    $views = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                    echo "<div class='test info'>ℹ Événements 'view_product' : $views</div>";
                    
                    // Événements des 14 derniers jours
                    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tbl_analytics_events WHERE event_type = 'view_product' AND created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)");
                    $recent = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                    echo "<div class='test info'>ℹ Événements récents (14 jours) : $recent</div>";
                    
                    // Vérifier les index
                    echo "<h2>4. Index de Performance</h2>";
                    $stmt = $pdo->query("SHOW INDEX FROM tbl_analytics_events");
                    $indexes = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    $requiredIndexes = [
                        'idx_analytics_user_views',
                        'idx_analytics_session_views',
                        'idx_analytics_ip_views',
                        'idx_analytics_cleanup'
                    ];
                    
                    $foundIndexes = array_column($indexes, 'Key_name');
                    
                    echo "<table><tr><th>Index Requis</th><th>Status</th></tr>";
                    foreach ($requiredIndexes as $idx) {
                        $found = in_array($idx, $foundIndexes);
                        echo "<tr><td>$idx</td><td>" . ($found ? "✓ Présent" : "✗ Manquant") . "</td></tr>";
                    }
                    echo "</table>";
                    
                    $missingIndexes = array_diff($requiredIndexes, $foundIndexes);
                    if (count($missingIndexes) > 0) {
                        echo "<div class='test warning'>⚠ Il manque " . count($missingIndexes) . " index. Exécutez optimize_analytics_indexes.sql</div>";
                    } else {
                        echo "<div class='test success'>✓ Tous les index sont présents</div>";
                    }
                    
                    // Test 5 : Vérifier les produits
                    echo "<h2>5. Table tbl_product</h2>";
                    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tbl_product WHERE p_is_active = 1");
                    $activeProducts = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                    echo "<div class='test info'>ℹ Produits actifs : $activeProducts</div>";
                    
                    // Test 6 : Simuler une requête de produits récents
                    echo "<h2>6. Test de Requête</h2>";
                    $start = microtime(true);
                    $stmt = $pdo->prepare("
                        SELECT COUNT(*) as count
                        FROM tbl_analytics_events e
                        JOIN tbl_product p ON p.p_id = e.product_id
                        WHERE e.event_type = 'view_product'
                          AND e.created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
                          AND p.p_is_active = 1
                    ");
                    $stmt->execute();
                    $result = $stmt->fetch(PDO::FETCH_ASSOC);
                    $end = microtime(true);
                    $queryTime = ($end - $start) * 1000;
                    
                    echo "<div class='test " . ($queryTime < 100 ? "success" : ($queryTime < 300 ? "info" : "warning")) . "'>";
                    echo "Temps de requête : " . number_format($queryTime, 2) . " ms";
                    echo "<br>Produits trouvés : " . $result['count'];
                    echo "</div>";
                    
                    if ($queryTime > 300) {
                        echo "<div class='test warning'>⚠ La requête est lente. Vérifiez les index.</div>";
                    }
                    
                } else {
                    echo "<div class='test error'>✗ Table tbl_analytics_events n'existe pas</div>";
                }
            } catch (Exception $e) {
                echo "<div class='test error'>✗ Erreur : " . htmlspecialchars($e->getMessage()) . "</div>";
            }
            
        } else {
            echo "<div class='test error'>✗ Variable \$pdo non définie dans config.php</div>";
        }
    } else {
        echo "<div class='test error'>✗ Fichier config.php non trouvé</div>";
    }
} catch (Exception $e) {
    echo "<div class='test error'>✗ Erreur de connexion : " . htmlspecialchars($e->getMessage()) . "</div>";
}

// Test 7 : Vérifier les fichiers
echo "<h2>7. Fichiers du Système</h2>";
$requiredFiles = [
    'ajax_recent_products.php' => 'Endpoint AJAX',
    'cron_cleanup_old_analytics.php' => 'Script de nettoyage',
    'optimize_analytics_indexes.sql' => 'Script SQL',
    'assets/css/recent-products-loader.css' => 'CSS Loader',
    'logs/' => 'Dossier logs'
];

echo "<table><tr><th>Fichier/Dossier</th><th>Description</th><th>Status</th></tr>";
foreach ($requiredFiles as $file => $desc) {
    $exists = file_exists(__DIR__ . '/' . $file);
    $writable = is_writable(__DIR__ . '/' . $file);
    echo "<tr><td>$file</td><td>$desc</td><td>";
    if ($exists) {
        echo "✓ Présent";
        if ($file === 'logs/' && !$writable) {
            echo " <span style='color: orange;'>(Non accessible en écriture)</span>";
        }
    } else {
        echo "✗ Manquant";
    }
    echo "</td></tr>";
}
echo "</table>";

// Test 8 : Recommandations
echo "<h2>8. Recommandations</h2>";
$recommendations = [];

if ($queryTime > 300) {
    $recommendations[] = "Exécutez optimize_analytics_indexes.sql pour améliorer les performances";
}

if ($total > 100000) {
    $recommendations[] = "La table contient beaucoup d'événements. Configurez le CRON de nettoyage";
}

if (count($missingIndexes) > 0) {
    $recommendations[] = "Créez les index manquants avec optimize_analytics_indexes.sql";
}

if (!file_exists(__DIR__ . '/logs/')) {
    $recommendations[] = "Créez le dossier 'logs' avec les permissions d'écriture";
}

if (count($recommendations) > 0) {
    echo "<div class='test warning'>";
    echo "<strong>Actions recommandées :</strong><ul>";
    foreach ($recommendations as $rec) {
        echo "<li>$rec</li>";
    }
    echo "</ul></div>";
} else {
    echo "<div class='test success'>✓ Tout est bien configuré !</div>";
}

// Afficher un exemple de commande CRON
echo "<h2>9. Configuration CRON</h2>";
echo "<div class='test info'>";
echo "<strong>Linux/Unix :</strong>";
echo "<pre>0 2 * * * /usr/bin/php " . __DIR__ . "/cron_cleanup_old_analytics.php</pre>";
echo "<strong>Windows (Planificateur) :</strong>";
echo "<pre>Programme : " . PHP_BINARY . "\nArguments : " . __DIR__ . "\\cron_cleanup_old_analytics.php</pre>";
echo "</div>";

echo "</div></body></html>";
?>
