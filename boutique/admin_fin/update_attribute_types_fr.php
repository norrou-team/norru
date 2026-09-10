<?php
require_once('header_.php');

echo "<h2>🇫🇷 Mise à jour des types d'attributs en FRANÇAIS</h2>";

try {
    // Vider et recréer la table tbl_attribute_types avec des noms français
    $pdo->exec("DELETE FROM tbl_attribute_types");
    
    $types_fr = [
        ['couleur', 'Attribut de couleur du produit (Noir, Blanc, Rouge, etc.)'],
        ['marque', 'Marque ou fabricant du produit'],
        ['genre', 'Genre ou cible démographique (Homme, Femme, Unisexe, etc.)'],
        ['type', 'Type ou catégorie de produit (Sac, Chaussure, Vêtement, etc.)'],
        ['matériau', 'Matériau de fabrication (Cuir, Coton, Métal, etc.)'],
        ['taille', 'Taille du produit (S, M, L, XL, etc.)'],
        ['style', 'Style ou design du produit (Moderne, Classique, Sportif, etc.)'],
        ['occasion', 'Occasion d\'utilisation (Casual, Formel, Sport, etc.)'],
        ['saison', 'Saison appropriée (Été, Hiver, Automne, Printemps)'],
        ['prix_gamme', 'Gamme de prix (Économique, Moyen, Premium, Luxe)']
    ];
    
    $stmt = $pdo->prepare("
        INSERT INTO tbl_attribute_types (type_name, type_description, created_at)
        VALUES (?, ?, NOW())
    ");
    
    $count = 0;
    foreach ($types_fr as $type) {
        $stmt->execute([$type[0], $type[1]]);
        $count++;
        echo "<p>✅ Type ajouté : <strong>{$type[0]}</strong> - {$type[1]}</p>";
    }
    
    echo "<hr>";
    echo "<h3>🎉 {$count} types d'attributs en français ont été ajoutés !</h3>";
    
    // Afficher le contenu de la table
    echo "<h3>📋 Liste complète des types d'attributs :</h3>";
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
    echo "<tr style='background: #f0f0f0;'><th>ID</th><th>Nom</th><th>Description</th></tr>";
    
    $result = $pdo->query("SELECT * FROM tbl_attribute_types ORDER BY id");
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td><strong>{$row['type_name']}</strong></td>";
        echo "<td>{$row['type_description']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<br><br>";
    echo "<a href='product-add.php' style='padding:10px 20px; background:#28a745; color:white; text-decoration:none; border-radius:5px;'>➕ Ajouter un produit</a>";
    
} catch (PDOException $e) {
    echo "<p style='color:red;'>❌ Erreur : " . $e->getMessage() . "</p>";
}
?>
