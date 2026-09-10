<?php
require_once('admin/inc/config.php');

echo "🚀 Migration des tables pour l'extraction d'attributs\n\n";

try {
    // Désactiver les contraintes de clés étrangères temporairement
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    // Supprimer les anciennes tables
    echo "1️⃣ Suppression des anciennes tables...\n";
    $pdo->exec("DROP TABLE IF EXISTS tbl_product_attributes");
    $pdo->exec("DROP TABLE IF EXISTS tbl_search_dictionary");
    $pdo->exec("DROP TABLE IF EXISTS tbl_attribute_types");
    echo "   ✅ Anciennes tables supprimées\n\n";
    
    // Créer tbl_product_attributes
    echo "2️⃣ Création de tbl_product_attributes...\n";
    $pdo->exec("
        CREATE TABLE tbl_product_attributes (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            product_id INT UNSIGNED NOT NULL,
            attr_name VARCHAR(100) NOT NULL,
            attr_value TEXT NOT NULL,
            attr_score DECIMAL(3,2) DEFAULT 1.00,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            INDEX idx_product_id (product_id),
            INDEX idx_attr_name (attr_name),
            INDEX idx_attr_value (attr_value(100)),
            INDEX idx_created_at (created_at),
            
            UNIQUE KEY unique_attr (product_id, attr_name, attr_value(255))
            
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "   ✅ Table tbl_product_attributes créée\n\n";
    
    // Créer tbl_search_dictionary
    echo "3️⃣ Création de tbl_search_dictionary...\n";
    $pdo->exec("
        CREATE TABLE tbl_search_dictionary (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            term VARCHAR(255) NOT NULL,
            normalized_term VARCHAR(255) NOT NULL,
            term_type VARCHAR(50) NOT NULL,
            language VARCHAR(5) DEFAULT 'fr',
            frequency INT UNSIGNED DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            INDEX idx_term (term),
            INDEX idx_normalized_term (normalized_term),
            INDEX idx_term_type (term_type),
            INDEX idx_frequency (frequency),
            FULLTEXT INDEX ft_term (term, normalized_term),
            
            UNIQUE KEY unique_term (term, term_type)
            
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "   ✅ Table tbl_search_dictionary créée\n\n";
    
    // Créer tbl_attribute_types
    echo "4️⃣ Création de tbl_attribute_types...\n";
    $pdo->exec("
        CREATE TABLE tbl_attribute_types (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            type_name VARCHAR(50) NOT NULL UNIQUE,
            type_label VARCHAR(100),
            type_description TEXT,
            is_active TINYINT(1) DEFAULT 1,
            display_order INT DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            
            INDEX idx_type_name (type_name),
            INDEX idx_is_active (is_active)
            
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "   ✅ Table tbl_attribute_types créée\n\n";
    
    // Insérer les types d'attributs par défaut
    echo "5️⃣ Insertion des types d'attributs par défaut...\n";
    $stmt = $pdo->prepare("
        INSERT INTO tbl_attribute_types (type_name, type_label, type_description, display_order) 
        VALUES (?, ?, ?, ?)
    ");
    
    $types = [
        ['brand', 'Marque', 'Nom de la marque du produit', 1],
        ['type', 'Type', 'Type ou catégorie de produit', 2],
        ['color', 'Couleur', 'Couleur principale du produit', 3],
        ['material', 'Matériau', 'Matériau de fabrication', 4],
        ['gender', 'Genre', 'Genre ciblé (homme, femme, unisexe)', 5],
        ['size', 'Taille', 'Taille du produit', 6],
        ['style', 'Style', 'Style ou design du produit', 7],
        ['season', 'Saison', 'Saison appropriée', 8],
        ['occasion', 'Occasion', 'Occasion d\'utilisation', 9],
        ['feature', 'Caractéristique', 'Caractéristique spéciale', 10]
    ];
    
    foreach ($types as $type) {
        $stmt->execute($type);
        echo "   ➤ {$type[1]} ({$type[0]})\n";
    }
    echo "   ✅ {$stmt->rowCount()} types insérés\n\n";
    
    // Réactiver les contraintes
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    // Vérifier les tables créées
    echo "6️⃣ Vérification finale...\n";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM tbl_product_attributes");
    $count1 = $stmt->fetch()['count'];
    echo "   • tbl_product_attributes: $count1 enregistrements\n";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM tbl_search_dictionary");
    $count2 = $stmt->fetch()['count'];
    echo "   • tbl_search_dictionary: $count2 enregistrements\n";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM tbl_attribute_types");
    $count3 = $stmt->fetch()['count'];
    echo "   • tbl_attribute_types: $count3 enregistrements\n\n";
    
    echo "🎉 Migration terminée avec succès !\n";
    echo "✅ Vous pouvez maintenant ajouter des produits avec extraction d'attributs.\n";
    
} catch (PDOException $e) {
    echo "❌ ERREUR : " . $e->getMessage() . "\n";
    echo "Code: " . $e->getCode() . "\n";
    exit(1);
}
?>
