<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>🔧 Diagnostic Rapide</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #1e1e1e; color: #fff; }
        .box { background: #2d2d2d; padding: 15px; margin: 10px 0; border-left: 4px solid #4CAF50; }
        .error { border-left-color: #f44336; }
        .warning { border-left-color: #ff9800; }
        .success { border-left-color: #4CAF50; }
        h2 { margin: 0 0 10px 0; }
        pre { background: #000; padding: 10px; overflow-x: auto; }
        a { color: #4CAF50; }
    </style>
</head>
<body>
    <h1>🔧 Diagnostic du Système</h1>
    
    <?php
    session_start();
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    
    echo '<div class="box">';
    echo '<h2>📋 Session</h2>';
    echo '<pre>';
    echo 'Session active: ' . (isset($_SESSION['customer']) ? 'OUI ✅' : 'NON ❌') . "\n";
    if(isset($_SESSION['customer'])) {
        echo 'Customer ID: ' . (isset($_SESSION['customer']['cust_id']) ? $_SESSION['customer']['cust_id'] : 'N/A') . "\n";
        echo 'Customer data: ' . print_r($_SESSION['customer'], true);
    }
    echo '</pre>';
    echo '</div>';
    
    echo '<div class="box">';
    echo '<h2>🔗 URL Parameters</h2>';
    echo '<pre>';
    echo 'live_id: ' . ($_GET['live_id'] ?? 'NON DÉFINI ❌') . "\n";
    echo 'seller_id: ' . ($_GET['seller_id'] ?? 'NON DÉFINI ❌') . "\n";
    echo 'Full URL: ' . $_SERVER['REQUEST_URI'] . "\n";
    echo '</pre>';
    echo '</div>';
    
    // Test connexion DB
    echo '<div class="box">';
    echo '<h2>💾 Base de Données</h2>';
    echo '<pre>';
    
    $configPath = __DIR__ . '/../boutique/admin_fin/inc/config.php';
    if(file_exists($configPath)) {
        echo "Config trouvé: $configPath ✅\n";
        require_once $configPath;
        
        if(isset($pdo)) {
            echo "PDO disponible: OUI ✅\n";
            
            try {
                // Test table lives
                $lives = $pdo->query("SELECT COUNT(*) as count FROM tbl_lives WHERE status='live'")->fetch();
                echo "Lives actifs: " . $lives['count'] . "\n";
                
                // Test table sessions
                $sessions = $pdo->query("SELECT COUNT(*) as count FROM tbl_live_sessions WHERE status='active'")->fetch();
                echo "Interventions actives: " . $sessions['count'] . "\n";
                
                // Test table viewers
                try {
                    $viewers = $pdo->query("SELECT COUNT(*) as count FROM tbl_intervention_viewers")->fetch();
                    echo "Entrées viewers: " . $viewers['count'] . " ✅\n";
                } catch(Exception $e) {
                    echo "Table tbl_intervention_viewers: N'EXISTE PAS ❌\n";
                    echo "Erreur: " . $e->getMessage() . "\n";
                }
                
            } catch(Exception $e) {
                echo "Erreur requête: " . $e->getMessage() . " ❌\n";
            }
            
        } else {
            echo "PDO disponible: NON ❌\n";
        }
    } else {
        echo "Config NOT FOUND: $configPath ❌\n";
    }
    echo '</pre>';
    echo '</div>';
    
    // Test fichiers
    echo '<div class="box">';
    echo '<h2>📁 Fichiers Système</h2>';
    echo '<pre>';
    
    $files = [
        'livekite/get_intervention_broadcast.php',
        'livekite/track_intervention_view.php',
        'livekite/debug_intervention_viewers.php',
        'livekite/get_intervention_viewers.php'
    ];
    
    foreach($files as $file) {
        $path = __DIR__ . '/' . $file;
        echo $file . ': ';
        if(file_exists($path)) {
            echo '✅ (' . filesize($path) . ' bytes)';
        } else {
            echo '❌ NOT FOUND';
        }
        echo "\n";
    }
    echo '</pre>';
    echo '</div>';
    
    // Liens rapides
    echo '<div class="box success">';
    echo '<h2>🔗 Liens Rapides</h2>';
    
    if(isset($pdo)) {
        try {
            $live = $pdo->query("SELECT live_id, seller_id FROM tbl_lives WHERE status='live' ORDER BY created_at DESC LIMIT 1")->fetch();
            if($live) {
                echo '<p>✅ Live trouvé!</p>';
                echo '<p><a href="index.php?live_id=' . $live['live_id'] . '&seller_id=' . $live['seller_id'] . '" target="_blank">';
                echo '▶️ Ouvrir le live (ID: ' . $live['live_id'] . ')</a></p>';
            } else {
                echo '<p>❌ Aucun live actif</p>';
            }
        } catch(Exception $e) {
            echo '<p>❌ Erreur: ' . $e->getMessage() . '</p>';
        }
    }
    
    echo '<p><a href="test_spectateurs.php">🧪 Test Spectateurs</a></p>';
    echo '<p><a href="livekite/debug_intervention_viewers.php" target="_blank">📊 Debug Viewers (JSON)</a></p>';
    echo '<p><a href="../livekite/get_intervention_broadcast.php" target="_blank">📡 Broadcast (JSON)</a></p>';
    echo '</div>';
    
    // Instructions
    echo '<div class="box warning">';
    echo '<h2>📝 Instructions</h2>';
    echo '<p><strong>Si LIVE_ID = 0:</strong></p>';
    echo '<ol>';
    echo '<li>Vérifier qu\'il y a un live actif (Lives actifs > 0)</li>';
    echo '<li>Cliquer sur le lien "Ouvrir le live" ci-dessus</li>';
    echo '<li>Ou ajouter manuellement <code>?live_id=X&seller_id=Y</code> dans l\'URL</li>';
    echo '</ol>';
    
    echo '<p><strong>Si Session non active:</strong></p>';
    echo '<ol>';
    echo '<li>Se connecter sur le site principal</li>';
    echo '<li>Puis revenir sur cette page</li>';
    echo '</ol>';
    echo '</div>';
    ?>
    
</body>
</html>
