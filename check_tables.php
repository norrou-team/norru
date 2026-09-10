<?php
require_once('admin/inc/config.php');

echo "🔍 Vérification des tables de la base de données\n\n";

// Vérifier tbl_product_attributes
echo "1️⃣ Table : tbl_product_attributes\n";
try {
    $stmt = $pdo->query("DESCRIBE tbl_product_attributes");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "✅ Table existe avec " . count($columns) . " colonnes :\n";
    foreach ($columns as $col) {
        echo "   • {$col['Field']} ({$col['Type']})\n";
    }
    
    // Compter les enregistrements
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tbl_product_attributes");
    $count = $stmt->fetch()['total'];
    echo "📊 Nombre d'enregistrements : $count\n\n";
    
} catch (PDOException $e) {
    echo "❌ ERREUR : " . $e->getMessage() . "\n";
    echo "   La table n'existe peut-être pas. Créons-la :\n\n";
    
    echo "CREATE TABLE `tbl_product_attributes` (\n";
    echo "  `id` int(11) NOT NULL AUTO_INCREMENT,\n";
    echo "  `product_id` int(11) NOT NULL,\n";
    echo "  `attr_name` varchar(100) NOT NULL,\n";
    echo "  `attr_value` varchar(255) NOT NULL,\n";
    echo "  `created_at` datetime NOT NULL,\n";
    echo "  PRIMARY KEY (`id`),\n";
    echo "  KEY `product_id` (`product_id`),\n";
    echo "  KEY `attr_name` (`attr_name`)\n";
    echo ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;\n\n";
}

// Vérifier tbl_search_dictionary
echo "2️⃣ Table : tbl_search_dictionary\n";
try {
    $stmt = $pdo->query("DESCRIBE tbl_search_dictionary");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "✅ Table existe avec " . count($columns) . " colonnes :\n";
    foreach ($columns as $col) {
        echo "   • {$col['Field']} ({$col['Type']})\n";
    }
    
    // Compter les enregistrements
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tbl_search_dictionary");
    $count = $stmt->fetch()['total'];
    echo "📊 Nombre d'enregistrements : $count\n\n";
    
} catch (PDOException $e) {
    echo "❌ ERREUR : " . $e->getMessage() . "\n";
    echo "   La table n'existe peut-être pas. Créons-la :\n\n";
    
    echo "CREATE TABLE `tbl_search_dictionary` (\n";
    echo "  `id` int(11) NOT NULL AUTO_INCREMENT,\n";
    echo "  `term` varchar(255) NOT NULL,\n";
    echo "  `normalized_term` varchar(255) NOT NULL,\n";
    echo "  `term_type` varchar(50) NOT NULL,\n";
    echo "  PRIMARY KEY (`id`),\n";
    echo "  UNIQUE KEY `term` (`term`,`term_type`),\n";
    echo "  KEY `normalized_term` (`normalized_term`)\n";
    echo ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;\n\n";
}

echo "✅ Vérification terminée !\n";
?>
