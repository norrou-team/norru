<?php
// Test countdown - vérification des dates dans la base
session_start();
include("style/admin/inc/config.php");

// Récupérer quelques produits avec leurs dates
$stmt = $pdo->prepare("SELECT p_id, p_name, start_date, end_date, offre_speciale FROM tbl_product LIMIT 10");
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h2>Test Countdown - Vérification des dates</h2>";
echo "<style>table{border-collapse:collapse;width:100%}td,th{border:1px solid #ddd;padding:8px}th{background:#4CAF50;color:white}</style>";
echo "<table>";
echo "<tr><th>ID</th><th>Produit</th><th>Start Date</th><th>End Date</th><th>Offre?</th><th>Status</th><th>Format pour JS</th></tr>";

foreach($products as $p) {
    $p_id = $p['p_id'];
    $name = htmlspecialchars($p['p_name']);
    $start = $p['start_date'];
    $end = $p['end_date'];
    $offre = $p['offre_speciale'];
    
    $status = '';
    $js_format = '';
    
    if (!empty($end)) {
        $ts = strtotime($end);
        if ($ts !== false) {
            if ($ts > time()) {
                $status = '<span style="color:green">✓ Date future valide</span>';
                $js_format = date('Y/m/d H:i:s', $ts);
            } else {
                $status = '<span style="color:orange">⚠ Date passée</span>';
            }
        } else {
            $status = '<span style="color:red">✗ Format invalide</span>';
        }
    } else {
        $status = '<span style="color:gray">- Pas de date</span>';
    }
    
    echo "<tr>";
    echo "<td>$p_id</td>";
    echo "<td>$name</td>";
    echo "<td>$start</td>";
    echo "<td>$end</td>";
    echo "<td>" . ($offre ? 'Oui' : 'Non') . "</td>";
    echo "<td>$status</td>";
    echo "<td>$js_format</td>";
    echo "</tr>";
}

echo "</table>";
echo "<br><p><strong>Note:</strong> Pour que le countdown s'affiche, il faut une <code>end_date</code> future valide.</p>";
echo "<p>Temps serveur actuel: " . date('Y-m-d H:i:s') . "</p>";
?>
