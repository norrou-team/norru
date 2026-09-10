<?php
/**
 * SCRIPT D'ENRICHISSEMENT DU DICTIONNAIRE DE RECHERCHE
 * Analyse les recherches et attributs pour améliorer l'autocomplétion
 */
require_once('admin/inc/config.php');

echo "🚀 Enrichissement du dictionnaire de recherche...\n\n";

// 1. Créer la table si elle n'existe pas
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tbl_search_dictionary (
            id INT AUTO_INCREMENT PRIMARY KEY,
            term VARCHAR(255) NOT NULL,
            normalized_term VARCHAR(255) NOT NULL,
            term_type ENUM('product', 'category', 'attribute', 'phrase', 'brand', 'boutique') NOT NULL,
            frequency INT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_term (term, term_type),
            INDEX idx_term (term),
            INDEX idx_normalized (normalized_term),
            INDEX idx_frequency (frequency)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✅ Table tbl_search_dictionary créée/vérifiée\n";
} catch (PDOException $e) {
    echo "❌ Erreur création table: " . $e->getMessage() . "\n";
}

// 2. Extraire les noms de produits
echo "\n📦 Extraction des noms de produits...\n";
try {
    $stmt = $pdo->query("
        SELECT DISTINCT p_name 
        FROM tbl_product 
        WHERE p_is_active = 1 
        AND p_name IS NOT NULL 
        AND LENGTH(p_name) >= 3
    ");
    
    $count = 0;
    while ($row = $stmt->fetch()) {
        $term = trim($row['p_name']);
        $normalized = strtolower(preg_replace('/[^a-zA-Z0-9\s]/', '', $term));
        
        $insert = $pdo->prepare("
            INSERT INTO tbl_search_dictionary (term, normalized_term, term_type, frequency)
            VALUES (?, ?, 'product', 1)
            ON DUPLICATE KEY UPDATE frequency = frequency + 1
        ");
        $insert->execute([$term, $normalized]);
        $count++;
    }
    echo "✅ $count produits ajoutés au dictionnaire\n";
} catch (PDOException $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}

// 3. Extraire les catégories
echo "\n📁 Extraction des catégories...\n";
try {
    $categories = [];
    
    // Top categories
    $stmt = $pdo->query("SELECT tcat_name FROM tbl_top_category");
    while ($row = $stmt->fetch()) {
        $categories[] = $row['tcat_name'];
    }
    
    // Mid categories
    $stmt = $pdo->query("SELECT mcat_name FROM tbl_mid_category");
    while ($row = $stmt->fetch()) {
        $categories[] = $row['mcat_name'];
    }
    
    // End categories
    $stmt = $pdo->query("SELECT ecat_name FROM tbl_end_category");
    while ($row = $stmt->fetch()) {
        $categories[] = $row['ecat_name'];
    }
    
    $count = 0;
    foreach ($categories as $term) {
        $normalized = strtolower(preg_replace('/[^a-zA-Z0-9\s]/', '', $term));
        
        $insert = $pdo->prepare("
            INSERT INTO tbl_search_dictionary (term, normalized_term, term_type, frequency)
            VALUES (?, ?, 'category', 5)
            ON DUPLICATE KEY UPDATE frequency = frequency + 5
        ");
        $insert->execute([$term, $normalized]);
        $count++;
    }
    echo "✅ $count catégories ajoutées au dictionnaire\n";
} catch (PDOException $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}

// 4. Extraire les attributs produits
echo "\n🔍 Extraction des attributs...\n";
try {
    $stmt = $pdo->query("
        SELECT DISTINCT attr_name, attr_value 
        FROM tbl_product_attributes 
        WHERE confidence > 0.5
        AND LENGTH(attr_value) >= 2
    ");
    
    $count = 0;
    while ($row = $stmt->fetch()) {
        $term = trim($row['attr_value']);
        $normalized = strtolower(preg_replace('/[^a-zA-Z0-9\s]/', '', $term));
        
        if (strlen($term) >= 2) {
            $insert = $pdo->prepare("
                INSERT INTO tbl_search_dictionary (term, normalized_term, term_type, frequency)
                VALUES (?, ?, 'attribute', 3)
                ON DUPLICATE KEY UPDATE frequency = frequency + 3
            ");
            $insert->execute([$term, $normalized]);
            $count++;
        }
    }
    echo "✅ $count attributs ajoutés au dictionnaire\n";
} catch (PDOException $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}

// 5. Extraire les boutiques
echo "\n🏪 Extraction des boutiques...\n";
try {
    $stmt = $pdo->query("
        SELECT DISTINCT nom_boutique 
        FROM tbl_product 
        WHERE nom_boutique IS NOT NULL 
        AND nom_boutique != ''
    ");
    
    $count = 0;
    while ($row = $stmt->fetch()) {
        $term = trim($row['nom_boutique']);
        $normalized = strtolower(preg_replace('/[^a-zA-Z0-9\s]/', '', $term));
        
        $insert = $pdo->prepare("
            INSERT INTO tbl_search_dictionary (term, normalized_term, term_type, frequency)
            VALUES (?, ?, 'boutique', 4)
            ON DUPLICATE KEY UPDATE frequency = frequency + 4
        ");
        $insert->execute([$term, $normalized]);
        $count++;
    }
    echo "✅ $count boutiques ajoutées au dictionnaire\n";
} catch (PDOException $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}

// 6. Générer des phrases contextuelles
echo "\n💭 Génération de phrases suggérées...\n";
try {
    $phrases = [
        // Catégorie + action
        "chaussures pas cher",
        "t-shirt homme tendance",
        "smartphone dernière génération",
        "ordinateur portable gamer",
        "montre homme luxe",
        "sac à dos étudiant",
        "vêtements femme élégant",
        "accessoires mode",
        "électronique promo",
        "nouveautés cette semaine",
        
        // Qualité
        "produits haute qualité",
        "meilleur rapport qualité prix",
        "articles en promotion",
        "bestsellers du moment",
        
        // Marques populaires
        "nike air max",
        "adidas ultraboost",
        "samsung galaxy",
        "apple iphone",
        "sony playstation",
        
        // Occasions
        "cadeau anniversaire",
        "cadeau saint valentin",
        "rentrée scolaire",
        "fête des mères",
        "noël idées cadeaux"
    ];
    
    $count = 0;
    foreach ($phrases as $term) {
        $normalized = strtolower(preg_replace('/[^a-zA-Z0-9\s]/', '', $term));
        
        $insert = $pdo->prepare("
            INSERT INTO tbl_search_dictionary (term, normalized_term, term_type, frequency)
            VALUES (?, ?, 'phrase', 10)
            ON DUPLICATE KEY UPDATE frequency = frequency + 2
        ");
        $insert->execute([$term, $normalized]);
        $count++;
    }
    echo "✅ $count phrases suggérées ajoutées au dictionnaire\n";
} catch (PDOException $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}

// 7. Statistiques finales
echo "\n📊 STATISTIQUES DU DICTIONNAIRE:\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

try {
    $stats = $pdo->query("
        SELECT 
            term_type,
            COUNT(*) as count,
            AVG(frequency) as avg_freq,
            MAX(frequency) as max_freq
        FROM tbl_search_dictionary
        GROUP BY term_type
        ORDER BY count DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($stats as $stat) {
        printf("%-15s : %5d termes | Freq. moy: %5.1f | Max: %5d\n",
            ucfirst($stat['term_type']),
            $stat['count'],
            $stat['avg_freq'],
            $stat['max_freq']
        );
    }
    
    $total = $pdo->query("SELECT COUNT(*) as total FROM tbl_search_dictionary")->fetch();
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "TOTAL: " . $total['total'] . " termes dans le dictionnaire\n";
    
} catch (PDOException $e) {
    echo "❌ Erreur stats: " . $e->getMessage() . "\n";
}

echo "\n✅ Enrichissement terminé avec succès!\n";
echo "🎯 Le système d'autocomplétion est maintenant ultra-intelligent!\n";
