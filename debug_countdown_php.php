<?php
/**
 * Script de debug pour tester la génération du compte à rebours
 */
session_start();
include("style/admin/inc/config.php");

// Activer le mode debug
$debug = true;

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Debug Countdown PHP</title>";
echo "<style>body{font-family:Arial;padding:20px;background:#f5f5f5;}pre{background:white;padding:15px;border-radius:4px;overflow:auto;}</style>";
echo "</head><body>";
echo "<h1>🔍 Debug Génération Compte à Rebours</h1>";

// Test 1: Créer un produit fictif avec offre spéciale
echo "<h2>Test 1: Produit avec offre dans 2 heures</h2>";
$test_product_1 = [
    'p_id' => 999,
    'p_name' => 'Produit Test 1',
    'p_featured_photo' => 'test.jpg',
    'p_current_price' => 5000,
    'offre_speciale' => 1,
    'end_date' => date('Y-m-d H:i:s', time() + 7200) // +2 heures
];

echo "<h3>Données du produit:</h3>";
echo "<pre>" . print_r($test_product_1, true) . "</pre>";

// Simuler la génération du countdown HTML
$p = $test_product_1;
$p_id = $p['p_id'];
$countdown_html = '';

if (!empty($p['end_date']) && $p['offre_speciale'] == 1) {
    echo "<h3>✅ Conditions remplies (end_date rempli ET offre_speciale = 1)</h3>";
    
    $ts = strtotime($p['end_date']);
    echo "<p><strong>Timestamp:</strong> $ts</p>";
    echo "<p><strong>Current time:</strong> " . time() . "</p>";
    echo "<p><strong>Difference:</strong> " . ($ts - time()) . " secondes</p>";
    
    if ($ts && $ts > time()) {
        echo "<p style='color:green;'><strong>✅ Date valide et dans le futur</strong></p>";
        $until = date('Y/m/d H:i:s', $ts);
        echo "<p><strong>Format until:</strong> $until</p>";
        
        $countdown_html = '<div class="product-countdown-container"><div class="product-countdown" data-until="' . htmlspecialchars($until, ENT_QUOTES) . '" data-product-id="' . $p_id . '">00:00:00:00</div></div>';
        
        echo "<h3>HTML généré:</h3>";
        echo "<pre>" . htmlspecialchars($countdown_html) . "</pre>";
        
        echo "<h3>Rendu HTML:</h3>";
        echo $countdown_html;
    } else {
        echo "<p style='color:red;'><strong>❌ Date invalide ou expirée</strong></p>";
    }
} else {
    echo "<h3>❌ Conditions non remplies</h3>";
    echo "<p>end_date vide: " . (empty($p['end_date']) ? 'OUI' : 'NON') . "</p>";
    echo "<p>offre_speciale: " . $p['offre_speciale'] . "</p>";
}

echo "<hr>";

// Test 2: Produit avec offre expirée
echo "<h2>Test 2: Produit avec offre expirée (dans le passé)</h2>";
$test_product_2 = [
    'p_id' => 998,
    'p_name' => 'Produit Test 2 (Expiré)',
    'offre_speciale' => 1,
    'end_date' => date('Y-m-d H:i:s', time() - 3600) // -1 heure (passé)
];

echo "<h3>Données du produit:</h3>";
echo "<pre>" . print_r($test_product_2, true) . "</pre>";

$p = $test_product_2;
$p_id = $p['p_id'];
$countdown_html = '';

if (!empty($p['end_date']) && $p['offre_speciale'] == 1) {
    $ts = strtotime($p['end_date']);
    echo "<p><strong>Timestamp:</strong> $ts</p>";
    echo "<p><strong>Current time:</strong> " . time() . "</p>";
    echo "<p><strong>Difference:</strong> " . ($ts - time()) . " secondes</p>";
    
    if ($ts && $ts > time()) {
        echo "<p style='color:green;'><strong>✅ Date dans le futur</strong></p>";
        $countdown_html = "HTML généré...";
    } else {
        echo "<p style='color:orange;'><strong>⚠️ Date expirée - Countdown NOT généré (normal)</strong></p>";
    }
}

echo "<hr>";

// Test 3: Vérifier un vrai produit de la base
echo "<h2>Test 3: Vérifier un produit réel de la base de données</h2>";

try {
    $stmt = $pdo->query("SELECT p_id, p_name, offre_speciale, end_date FROM tbl_product WHERE offre_speciale = 1 LIMIT 5");
    $real_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($real_products) > 0) {
        echo "<p><strong>Trouvé " . count($real_products) . " produit(s) en offre:</strong></p>";
        
        foreach ($real_products as $rp) {
            echo "<div style='background:white;padding:15px;margin:10px 0;border-radius:4px;'>";
            echo "<h4>Produit #{$rp['p_id']}: {$rp['p_name']}</h4>";
            echo "<p><strong>offre_speciale:</strong> {$rp['offre_speciale']}</p>";
            echo "<p><strong>end_date:</strong> {$rp['end_date']}</p>";
            
            if (!empty($rp['end_date'])) {
                $ts = strtotime($rp['end_date']);
                $now = time();
                $diff = $ts - $now;
                
                echo "<p><strong>Timestamp:</strong> $ts</p>";
                echo "<p><strong>Difference:</strong> $diff secondes";
                
                if ($diff > 0) {
                    echo " (" . floor($diff / 3600) . " heures restantes)";
                    echo " <span style='color:green;'>✅ VALIDE</span>";
                    
                    $until = date('Y/m/d H:i:s', $ts);
                    echo "</p><p><strong>Format until:</strong> $until</p>";
                    
                    $countdown_html = '<div class="product-countdown" data-until="' . htmlspecialchars($until, ENT_QUOTES) . '" data-product-id="' . $rp['p_id'] . '">00:00:00:00</div>';
                    echo "<p><strong>HTML:</strong></p>";
                    echo "<pre>" . htmlspecialchars($countdown_html) . "</pre>";
                    echo "<div style='background:#333;padding:10px;'>" . $countdown_html . "</div>";
                } else {
                    echo " <span style='color:red;'>❌ EXPIRÉ</span></p>";
                }
            } else {
                echo "<p style='color:red;'>⚠️ end_date vide</p>";
            }
            
            echo "</div>";
        }
    } else {
        echo "<p style='color:orange;'>⚠️ Aucun produit avec offre_speciale = 1 trouvé dans la base</p>";
        echo "<p>Pour tester, créez un produit avec:</p>";
        echo "<ul>";
        echo "<li>offre_speciale = 1</li>";
        echo "<li>end_date = " . date('Y-m-d H:i:s', time() + 3600) . " (dans 1 heure)</li>";
        echo "</ul>";
        
        // Afficher quelques produits pour référence
        $stmt = $pdo->query("SELECT p_id, p_name, offre_speciale, end_date FROM tbl_product LIMIT 5");
        $some_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<h4>Premiers produits de la base:</h4>";
        echo "<pre>" . print_r($some_products, true) . "</pre>";
    }
} catch (Exception $e) {
    echo "<p style='color:red;'>❌ Erreur: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h2>🧪 Instructions de Test</h2>";
echo "<ol>";
echo "<li>Vérifiez que les produits en base ont bien <code>end_date</code> renseigné</li>";
echo "<li>Vérifiez que <code>end_date</code> est dans le futur</li>";
echo "<li>Vérifiez que <code>offre_speciale = 1</code></li>";
echo "<li>Le format de date doit être: YYYY-MM-DD HH:MM:SS</li>";
echo "<li>Ouvrez <code>debug_countdown.html</code> pour tester le JavaScript</li>";
echo "</ol>";

echo "</body></html>";
?>
