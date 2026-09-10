<?php
// Script pour créer une offre spéciale sur un produit
include("style/admin/inc/config.php");

// Récupérer le premier produit actif
$stmt = $pdo->query("SELECT p_id, p_name, p_current_price, p_old_price, offre_speciale FROM tbl_product WHERE p_is_active = 1 LIMIT 1");
$produit = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$produit) {
    die("Aucun produit trouvé dans la base de données");
}

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Créer Offre Test</title></head><body>";
echo "<h1>Créer une Offre Spéciale de Test</h1>";

// Si formulaire soumis
if (isset($_POST['creer_offre'])) {
    $p_id = (int)$_POST['p_id'];
    $prix_promo = (float)$_POST['prix_promo'];
    $minutes = (int)$_POST['minutes'];
    
    // Date de fin = maintenant + X minutes
    $end_date = date('Y-m-d H:i:s', time() + ($minutes * 60));
    
    // Mettre à jour le produit
    $update = $pdo->prepare("
        UPDATE tbl_product SET
            p_old_price = p_current_price,
            p_current_price = ?,
            offre_speciale = 1,
            end_date = ?,
            pourcentage_promo = ROUND(((p_current_price - ?) / p_current_price) * 100)
        WHERE p_id = ?
    ");
    
    if ($update->execute([$prix_promo, $end_date, $prix_promo, $p_id])) {
        echo "<div style='background:#d4edda;color:#155724;padding:15px;border-radius:5px;margin:20px 0;'>";
        echo "✅ <strong>OFFRE CRÉÉE AVEC SUCCÈS!</strong><br>";
        echo "Produit #$p_id mis en offre jusqu'à $end_date<br>";
        echo "<a href='boutique.php' style='color:#155724;text-decoration:underline;'>→ Voir la boutique</a>";
        echo "</div>";
        
        // Recharger les données
        $stmt = $pdo->prepare("SELECT p_id, p_name, p_current_price, p_old_price, offre_speciale, end_date FROM tbl_product WHERE p_id = ?");
        $stmt->execute([$p_id]);
        $produit = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        echo "<div style='background:#f8d7da;color:#721c24;padding:15px;border-radius:5px;margin:20px 0;'>";
        echo "❌ Erreur lors de la création de l'offre";
        echo "</div>";
    }
}

// Afficher les infos du produit
echo "<div style='background:#f8f9fa;padding:20px;border-radius:5px;margin:20px 0;'>";
echo "<h2>Produit sélectionné:</h2>";
echo "<p><strong>ID:</strong> {$produit['p_id']}</p>";
echo "<p><strong>Nom:</strong> " . htmlspecialchars($produit['p_name']) . "</p>";
echo "<p><strong>Prix actuel:</strong> \${$produit['p_current_price']}</p>";
echo "<p><strong>Ancien prix:</strong> \${$produit['p_old_price']}</p>";
echo "<p><strong>Offre spéciale:</strong> " . ($produit['offre_speciale'] == 1 ? '✅ OUI' : '❌ NON') . "</p>";
if (isset($produit['end_date'])) {
    echo "<p><strong>Date fin:</strong> {$produit['end_date']}</p>";
}
echo "</div>";

// Formulaire
echo "<form method='POST' style='background:#fff;padding:20px;border:2px solid #007bff;border-radius:5px;'>";
echo "<h3>Créer une offre spéciale de test</h3>";
echo "<input type='hidden' name='p_id' value='{$produit['p_id']}'>";
echo "<div style='margin:15px 0;'>";
echo "<label style='display:block;margin-bottom:5px;'><strong>Prix promotionnel (\$):</strong></label>";
echo "<input type='number' name='prix_promo' value='" . round($produit['p_current_price'] * 0.7) . "' step='0.01' required style='padding:8px;width:200px;border:1px solid #ccc;border-radius:3px;'>";
echo "<small style='display:block;color:#666;margin-top:5px;'>Suggestion: " . round($produit['p_current_price'] * 0.7) . " (30% de réduction)</small>";
echo "</div>";
echo "<div style='margin:15px 0;'>";
echo "<label style='display:block;margin-bottom:5px;'><strong>Durée de l'offre (minutes):</strong></label>";
echo "<input type='number' name='minutes' value='5' min='1' required style='padding:8px;width:200px;border:1px solid #ccc;border-radius:3px;'>";
echo "<small style='display:block;color:#666;margin-top:5px;'>L'offre expirera dans X minutes</small>";
echo "</div>";
echo "<button type='submit' name='creer_offre' style='background:#007bff;color:white;padding:10px 30px;border:none;border-radius:5px;cursor:pointer;font-size:16px;'>🔥 Créer l'offre</button>";
echo "</form>";

echo "<div style='margin-top:30px;padding:15px;background:#fff3cd;border-left:4px solid #ffc107;'>";
echo "<h3>📝 Instructions:</h3>";
echo "<ol>";
echo "<li>Définissez le prix promotionnel (inférieur au prix actuel)</li>";
echo "<li>Choisissez la durée en minutes</li>";
echo "<li>Cliquez sur 'Créer l'offre'</li>";
echo "<li>Allez sur la page boutique pour voir le compte à rebours et les prix</li>";
echo "</ol>";
echo "</div>";

echo "</body></html>";
?>
