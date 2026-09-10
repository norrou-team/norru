<?php
/**
 * Script de vérification et création automatique des index
 * Exécuter ce script UNE SEULE FOIS pour optimiser la base de données
 */

include("style/admin/inc/config.php");

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Vérification & Optimisation des Index</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 3px solid #667eea; padding-bottom: 10px; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #28a745; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #dc3545; }
        .warning { background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #ffc107; }
        .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #17a2b8; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #667eea; color: white; }
        tr:hover { background: #f5f5f5; }
        .btn { display: inline-block; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 10px 5px; }
        .btn:hover { background: #764ba2; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Vérification et Optimisation des Index de Base de Données</h1>
        
        <?php
        try {
            // Fonction pour vérifier si un index existe
            function indexExists($pdo, $table, $indexName) {
                $stmt = $pdo->prepare("SHOW INDEX FROM $table WHERE Key_name = ?");
                $stmt->execute([$indexName]);
                return $stmt->rowCount() > 0;
            }
            
            // Fonction pour créer un index avec gestion d'erreur
            function createIndex($pdo, $sql, $indexName, $table) {
                try {
                    $pdo->exec($sql);
                    return ['success' => true, 'message' => "Index <code>$indexName</code> créé sur <code>$table</code>"];
                } catch (PDOException $e) {
                    if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
                        return ['success' => true, 'message' => "Index <code>$indexName</code> existe déjà sur <code>$table</code>"];
                    }
                    return ['success' => false, 'message' => "Erreur création <code>$indexName</code>: " . $e->getMessage()];
                }
            }
            
            echo '<div class="info"><strong>📊 Analyse en cours...</strong></div>';
            
            $results = [];
            
            // Index pour tbl_product
            $productIndexes = [
                ['name' => 'idx_boutique_active', 'sql' => 'ALTER TABLE tbl_product ADD INDEX idx_boutique_active (nom_boutique(50), p_is_active)'],
                ['name' => 'idx_categorie', 'sql' => 'ALTER TABLE tbl_product ADD INDEX idx_categorie (tcat_id)'],
                ['name' => 'idx_offre', 'sql' => 'ALTER TABLE tbl_product ADD INDEX idx_offre (offre_speciale)'],
                ['name' => 'idx_name_search', 'sql' => 'ALTER TABLE tbl_product ADD INDEX idx_name_search (p_name(50))'],
                ['name' => 'idx_price', 'sql' => 'ALTER TABLE tbl_product ADD INDEX idx_price (p_current_price)'],
            ];
            
            echo '<h2>🛍️ Table: tbl_product</h2>';
            foreach ($productIndexes as $idx) {
                $exists = indexExists($pdo, 'tbl_product', $idx['name']);
                if ($exists) {
                    echo '<div class="success">✅ Index <code>' . $idx['name'] . '</code> existe déjà</div>';
                } else {
                    $result = createIndex($pdo, $idx['sql'], $idx['name'], 'tbl_product');
                    if ($result['success']) {
                        echo '<div class="success">✅ ' . $result['message'] . '</div>';
                    } else {
                        echo '<div class="error">❌ ' . $result['message'] . '</div>';
                    }
                }
            }
            
            // Index pour tbl_rating
            echo '<h2>⭐ Table: tbl_rating</h2>';
            $ratingExists = indexExists($pdo, 'tbl_rating', 'idx_product_rating');
            if ($ratingExists) {
                echo '<div class="success">✅ Index <code>idx_product_rating</code> existe déjà</div>';
            } else {
                $result = createIndex($pdo, 'ALTER TABLE tbl_rating ADD INDEX idx_product_rating (p_id, rating)', 'idx_product_rating', 'tbl_rating');
                if ($result['success']) {
                    echo '<div class="success">✅ ' . $result['message'] . '</div>';
                } else {
                    echo '<div class="error">❌ ' . $result['message'] . '</div>';
                }
            }
            
            // Index pour tbl_boutiques
            echo '<h2>🏪 Table: tbl_boutiques</h2>';
            $boutiqueExists = indexExists($pdo, 'tbl_boutiques', 'idx_nom_boutique');
            if ($boutiqueExists) {
                echo '<div class="success">✅ Index <code>idx_nom_boutique</code> existe déjà</div>';
            } else {
                $result = createIndex($pdo, 'ALTER TABLE tbl_boutiques ADD INDEX idx_nom_boutique (nom_boutique(50))', 'idx_nom_boutique', 'tbl_boutiques');
                if ($result['success']) {
                    echo '<div class="success">✅ ' . $result['message'] . '</div>';
                } else {
                    echo '<div class="error">❌ ' . $result['message'] . '</div>';
                }
            }
            
            // Vérification des statistiques
            echo '<h2>📈 Statistiques de la base</h2>';
            
            $stats = [];
            
            // Nombre de produits
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM tbl_product WHERE p_is_active = 1");
            $stats['produits_actifs'] = $stmt->fetchColumn();
            
            // Nombre de boutiques
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM tbl_boutiques");
            $stats['boutiques'] = $stmt->fetchColumn();
            
            // Nombre de catégories
            $stmt = $pdo->query("SELECT COUNT(DISTINCT tcat_id) as total FROM tbl_product");
            $stats['categories'] = $stmt->fetchColumn();
            
            // Nombre de produits en offre
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM tbl_product WHERE offre_speciale = 1 AND p_is_active = 1");
            $stats['offres'] = $stmt->fetchColumn();
            
            echo '<table>';
            echo '<tr><th>Métrique</th><th>Valeur</th></tr>';
            echo '<tr><td>Produits actifs</td><td><strong>' . number_format($stats['produits_actifs']) . '</strong></td></tr>';
            echo '<tr><td>Boutiques</td><td><strong>' . number_format($stats['boutiques']) . '</strong></td></tr>';
            echo '<tr><td>Catégories</td><td><strong>' . number_format($stats['categories']) . '</strong></td></tr>';
            echo '<tr><td>Produits en offre</td><td><strong>' . number_format($stats['offres']) . '</strong></td></tr>';
            echo '</table>';
            
            // Test de performance
            echo '<h2>⚡ Test de Performance</h2>';
            
            $testStart = microtime(true);
            $stmt = $pdo->prepare("SELECT p.* FROM tbl_product p WHERE p.nom_boutique = ? AND p.p_is_active = 1 LIMIT 20");
            $stmt->execute(['test']);
            $testEnd = microtime(true);
            $testDuration = round(($testEnd - $testStart) * 1000, 2);
            
            if ($testDuration < 100) {
                echo '<div class="success">✅ Requête test exécutée en <strong>' . $testDuration . 'ms</strong> - Excellent!</div>';
            } elseif ($testDuration < 500) {
                echo '<div class="warning">⚠️ Requête test exécutée en <strong>' . $testDuration . 'ms</strong> - Acceptable</div>';
            } else {
                echo '<div class="error">❌ Requête test exécutée en <strong>' . $testDuration . 'ms</strong> - Trop lent!</div>';
            }
            
            echo '<div class="info">';
            echo '<h3>✅ Optimisation terminée!</h3>';
            echo '<p>Les index ont été créés ou vérifiés. Le système de filtrage devrait maintenant être plus rapide.</p>';
            echo '<p><strong>Recommandations:</strong></p>';
            echo '<ul>';
            echo '<li>Si les performances sont toujours lentes, vérifiez la configuration MySQL (my.ini)</li>';
            echo '<li>Augmentez <code>innodb_buffer_pool_size</code> dans my.ini</li>';
            echo '<li>Activez le cache de requêtes si possible</li>';
            echo '<li>Vérifiez que XAMPP a suffisamment de RAM allouée</li>';
            echo '</ul>';
            echo '</div>';
            
        } catch (Exception $e) {
            echo '<div class="error">❌ <strong>Erreur:</strong> ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        ?>
        
        <div style="margin-top: 30px; text-align: center;">
            <a href="boutique.php?id=1" class="btn">🏪 Tester une boutique</a>
            <a href="check_performance.php" class="btn">📊 Voir performance</a>
            <a href="javascript:location.reload()" class="btn">🔄 Recharger la page</a>
        </div>
    </div>
</body>
</html>
