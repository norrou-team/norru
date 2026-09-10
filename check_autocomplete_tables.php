<?php
/**
 * Vérification des tables requises pour l'autocomplétion
 */

require_once('admin/inc/config.php');

header('Content-Type: text/html; charset=utf-8');

echo "<h2>Vérification des Tables de la Base de Données</h2>";

$tables_to_check = [
    'tbl_product',
    'tbl_product_attributes',
    'tbl_product_vectors',
    'tbl_search_dictionary',
    'tbl_analytics_events',
    'type_boutique',
    'tbl_end_category',
    'tbl_mid_category',
    'tbl_top_category'
];

echo "<table border='1' cellpadding='10' style='border-collapse:collapse;'>";
echo "<tr><th>Table</th><th>Existe</th><th>Nombre de lignes</th></tr>";

foreach ($tables_to_check as $table) {
    try {
        // Vérifier si la table existe
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        $exists = $stmt->rowCount() > 0;
        
        if ($exists) {
            // Compter les lignes
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $count = $row['count'];
            
            $color = $count > 0 ? '#d4edda' : '#fff3cd';
            echo "<tr style='background:$color'>";
            echo "<td><strong>$table</strong></td>";
            echo "<td>✅ Oui</td>";
            echo "<td>$count lignes</td>";
            echo "</tr>";
        } else {
            echo "<tr style='background:#f8d7da'>";
            echo "<td><strong>$table</strong></td>";
            echo "<td>❌ Non</td>";
            echo "<td>-</td>";
            echo "</tr>";
        }
    } catch (PDOException $e) {
        echo "<tr style='background:#f8d7da'>";
        echo "<td><strong>$table</strong></td>";
        echo "<td>❌ Erreur</td>";
        echo "<td>" . htmlspecialchars($e->getMessage()) . "</td>";
        echo "</tr>";
    }
}

echo "</table>";

// Test rapide de recherche
echo "<hr><h3>Test Rapide : Recherche 'shirt'</h3>";

try {
    $stmt = $pdo->prepare("SELECT p_id, p_name FROM tbl_product WHERE p_name LIKE ? LIMIT 5");
    $stmt->execute(['%shirt%']);
    
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($results) > 0) {
        echo "<p style='color:green'>✅ " . count($results) . " produits trouvés :</p>";
        echo "<ul>";
        foreach ($results as $row) {
            echo "<li>{$row['p_id']} - {$row['p_name']}</li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color:orange'>⚠️ Aucun produit ne contient 'shirt'</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color:red'>❌ Erreur : " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Tester les tables spéciales
echo "<hr><h3>Vérification des Données Analytics</h3>";
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM tbl_analytics_events WHERE event_type = 'search' LIMIT 1");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Recherches enregistrées : <strong>{$row['count']}</strong></p>";
} catch (PDOException $e) {
    echo "<p style='color:red'>❌ Table tbl_analytics_events non accessible</p>";
}

echo "<hr><h3>Vérification Search Dictionary</h3>";
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM tbl_search_dictionary LIMIT 1");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Termes dans le dictionnaire : <strong>{$row['count']}</strong></p>";
    
    if ($row['count'] == 0) {
        echo "<p style='background:#fff3cd;padding:10px;border:1px solid #ffc107'>";
        echo "⚠️ <strong>ATTENTION :</strong> Le dictionnaire est vide !<br>";
        echo "Exécutez : <code>php enrich_search_dictionary.php</code>";
        echo "</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color:red'>❌ Table tbl_search_dictionary non accessible</p>";
    echo "<p>Erreur : " . htmlspecialchars($e->getMessage()) . "</p>";
}

?>
