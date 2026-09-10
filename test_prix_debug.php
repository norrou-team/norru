<?php
// Script de diagnostic pour vérifier les prix des produits
include("style/admin/inc/config.php");

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Diagnostic Prix</title>";
echo "<style>table{border-collapse:collapse;width:100%;} th,td{border:1px solid #ddd;padding:8px;text-align:left;} th{background:#333;color:white;} .offre{background:#ffe6e6;} .no-old{background:#fff3cd;}</style></head><body>";
echo "<h1>Diagnostic des Prix des Produits</h1>";

// Récupérer tous les produits avec offre_speciale = 1
$stmt = $pdo->query("SELECT p_id, p_name, p_current_price, p_old_price, offre_speciale, end_date, nom_boutique FROM tbl_product ORDER BY offre_speciale DESC, p_id DESC LIMIT 20");

echo "<table>";
echo "<tr><th>ID</th><th>Nom</th><th>Prix Current</th><th>Prix Old</th><th>Offre</th><th>End Date</th><th>Boutique</th><th>Status</th></tr>";

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $class = '';
    $status = '';
    
    if ($row['offre_speciale'] == 1) {
        $class = 'offre';
        if ($row['p_old_price'] <= 0) {
            $class .= ' no-old';
            $status = '⚠️ PROBLÈME: offre=1 mais p_old_price=0';
        } else {
            $status = '✅ OK: affichera les 2 prix';
        }
    } else {
        $status = 'Normal (1 seul prix)';
    }
    
    echo "<tr class='$class'>";
    echo "<td>{$row['p_id']}</td>";
    echo "<td>" . htmlspecialchars($row['p_name']) . "</td>";
    echo "<td>\${$row['p_current_price']}</td>";
    echo "<td>\${$row['p_old_price']}</td>";
    echo "<td>" . ($row['offre_speciale'] == 1 ? '✅ OUI' : '❌ NON') . "</td>";
    echo "<td>{$row['end_date']}</td>";
    echo "<td>" . htmlspecialchars($row['nom_boutique']) . "</td>";
    echo "<td><strong>$status</strong></td>";
    echo "</tr>";
}

echo "</table>";

echo "<br><h2>Comment créer une offre spéciale correctement:</h2>";
echo "<pre style='background:#f5f5f5;padding:15px;border-radius:5px;'>";
echo "UPDATE tbl_product SET\n";
echo "  p_old_price = p_current_price,  -- Sauvegarder le prix actuel comme ancien prix\n";
echo "  p_current_price = 199,          -- Nouveau prix réduit\n";
echo "  offre_speciale = 1,\n";
echo "  end_date = '2025-12-31 23:59:59'\n";
echo "WHERE p_id = 123;";
echo "</pre>";

echo "</body></html>";
?>
