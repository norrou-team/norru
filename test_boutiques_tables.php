<?php
/**
 * Test des nouvelles tables tbl_boutiques et type_boutique
 */
require_once('admin/inc/config.php');

header('Content-Type: text/html; charset=utf-8');

echo "<style>
    body { font-family: Arial; max-width: 1000px; margin: 30px auto; padding: 20px; }
    table { width: 100%; border-collapse: collapse; margin: 20px 0; }
    th, td { padding: 10px; text-align: left; border: 1px solid #ddd; }
    th { background: #4CAF50; color: white; }
    tr:nth-child(even) { background: #f9f9f9; }
    .success { color: green; font-weight: bold; }
    .error { color: red; font-weight: bold; }
    .section { margin: 30px 0; padding: 20px; border: 2px solid #ddd; border-radius: 10px; }
</style>";

echo "<h1>🔍 Test Tables Boutiques</h1>";

// 1. Test tbl_boutiques
echo "<div class='section'>";
echo "<h2>1. Table tbl_boutiques</h2>";

try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'tbl_boutiques'");
    if ($stmt->rowCount() > 0) {
        echo "<p class='success'>✅ Table tbl_boutiques existe</p>";
        
        // Compter les boutiques
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM tbl_boutiques");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "<p>Total de boutiques : <strong>{$row['total']}</strong></p>";
        
        // Compter les boutiques actives
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM tbl_boutiques WHERE actif = 1");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "<p>Boutiques actives : <strong>{$row['total']}</strong></p>";
        
        // Afficher quelques boutiques
        $stmt = $pdo->query("
            SELECT b.*, tb.type_boutique_nom 
            FROM tbl_boutiques b
            LEFT JOIN type_boutique tb ON b.type_boutique = tb.id
            WHERE b.actif = 1
            LIMIT 10
        ");
        
        echo "<h3>Aperçu des boutiques :</h3>";
        echo "<table>";
        echo "<tr><th>ID</th><th>Nom</th><th>Type</th><th>Email</th><th>Téléphone</th><th>Date création</th></tr>";
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "<tr>";
            echo "<td>{$row['id']}</td>";
            echo "<td><strong>{$row['nom_boutique']}</strong></td>";
            echo "<td>{$row['type_boutique_nom']}</td>";
            echo "<td>{$row['email']}</td>";
            echo "<td>{$row['numero_telephone']}</td>";
            echo "<td>{$row['date_creation']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
    } else {
        echo "<p class='error'>❌ Table tbl_boutiques n'existe pas</p>";
    }
} catch (PDOException $e) {
    echo "<p class='error'>❌ Erreur : " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "</div>";

// 2. Test type_boutique
echo "<div class='section'>";
echo "<h2>2. Table type_boutique</h2>";

try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'type_boutique'");
    if ($stmt->rowCount() > 0) {
        echo "<p class='success'>✅ Table type_boutique existe</p>";
        
        // Compter les types
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM type_boutique");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "<p>Total de types : <strong>{$row['total']}</strong></p>";
        
        // Afficher les types avec compteurs
        $stmt = $pdo->query("
            SELECT 
                tb.id,
                tb.type_boutique_nom,
                COUNT(DISTINCT b.id) as boutique_count,
                COUNT(DISTINCT p.p_id) as product_count
            FROM type_boutique tb
            LEFT JOIN tbl_boutiques b ON tb.id = b.type_boutique AND b.actif = 1
            LEFT JOIN tbl_product p ON b.nom_boutique = p.nom_boutique AND p.p_is_active = 1
            GROUP BY tb.id
            ORDER BY boutique_count DESC
        ");
        
        echo "<h3>Types de boutiques avec statistiques :</h3>";
        echo "<table>";
        echo "<tr><th>ID</th><th>Type</th><th>Boutiques</th><th>Produits</th></tr>";
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "<tr>";
            echo "<td>{$row['id']}</td>";
            echo "<td><strong>{$row['type_boutique_nom']}</strong></td>";
            echo "<td>{$row['boutique_count']}</td>";
            echo "<td>{$row['product_count']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
    } else {
        echo "<p class='error'>❌ Table type_boutique n'existe pas</p>";
    }
} catch (PDOException $e) {
    echo "<p class='error'>❌ Erreur : " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "</div>";

// 3. Test recherche
echo "<div class='section'>";
echo "<h2>3. Test Recherche Autocomplétion</h2>";

$test_terms = ['mode', 'boutique', 'shop', 'store'];

foreach ($test_terms as $term) {
    echo "<h3>Recherche : \"$term\"</h3>";
    
    $term_escaped = '%' . $term . '%';
    
    // Test boutiques
    try {
        $stmt = $pdo->prepare("
            SELECT 
                b.nom_boutique,
                tb.type_boutique_nom,
                COUNT(DISTINCT p.p_id) as product_count
            FROM tbl_boutiques b
            LEFT JOIN type_boutique tb ON b.type_boutique = tb.id
            LEFT JOIN tbl_product p ON b.nom_boutique = p.nom_boutique AND p.p_is_active = 1
            WHERE (b.nom_boutique LIKE ? OR b.description_boutique LIKE ?)
            AND b.actif = 1
            GROUP BY b.id
            LIMIT 5
        ");
        $stmt->execute([$term_escaped, $term_escaped]);
        
        $count = 0;
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($count == 0) echo "<p><strong>🏪 Boutiques trouvées :</strong></p><ul>";
            echo "<li>{$row['nom_boutique']} ({$row['type_boutique_nom']}) - {$row['product_count']} produits</li>";
            $count++;
        }
        if ($count > 0) echo "</ul>"; else echo "<p>Aucune boutique</p>";
        
    } catch (PDOException $e) {
        echo "<p class='error'>Erreur boutiques: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    
    // Test types
    try {
        $stmt = $pdo->prepare("
            SELECT 
                tb.type_boutique_nom,
                COUNT(DISTINCT b.id) as boutique_count
            FROM type_boutique tb
            LEFT JOIN tbl_boutiques b ON tb.id = b.type_boutique AND b.actif = 1
            WHERE tb.type_boutique_nom LIKE ?
            GROUP BY tb.id
            HAVING boutique_count > 0
            LIMIT 3
        ");
        $stmt->execute([$term_escaped]);
        
        $count = 0;
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($count == 0) echo "<p><strong>🏢 Types de boutiques trouvés :</strong></p><ul>";
            echo "<li>{$row['type_boutique_nom']} - {$row['boutique_count']} boutiques</li>";
            $count++;
        }
        if ($count > 0) echo "</ul>"; else echo "<p>Aucun type</p>";
        
    } catch (PDOException $e) {
        echo "<p class='error'>Erreur types: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    
    echo "<hr>";
}

echo "</div>";

// 4. Test API directement
echo "<div class='section'>";
echo "<h2>4. Test API Autocomplétion</h2>";
echo "<p>Testez l'API directement :</p>";
echo "<ul>";
echo "<li><a href='ajax_autocomplete_simple.php?term=mode' target='_blank'>ajax_autocomplete_simple.php?term=mode</a></li>";
echo "<li><a href='ajax_autocomplete_simple.php?term=boutique' target='_blank'>ajax_autocomplete_simple.php?term=boutique</a></li>";
echo "<li><a href='ajax_autocomplete_simple.php?term=shop' target='_blank'>ajax_autocomplete_simple.php?term=shop</a></li>";
echo "</ul>";
echo "</div>";

?>
