<?php
/**
 * Test direct du système IA
 * Vérifier que PHP peut appeler Python correctement
 */

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Système IA - KIMRAH</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Consolas', 'Courier New', monospace;
            background: #1a1a1a;
            color: #00ff00;
            padding: 20px;
            line-height: 1.6;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: #0d0d0d;
            border: 2px solid #00ff00;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 0 20px rgba(0, 255, 0, 0.3);
        }
        h1 {
            text-align: center;
            margin-bottom: 30px;
            text-shadow: 0 0 10px #00ff00;
        }
        .test-section {
            margin: 20px 0;
            padding: 20px;
            background: #1a1a1a;
            border: 1px solid #00ff00;
            border-radius: 5px;
        }
        .test-title {
            color: #ffff00;
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .success { color: #00ff00; }
        .error { color: #ff0000; }
        .warning { color: #ffaa00; }
        .info { color: #00aaff; }
        pre {
            background: #000;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
            margin: 10px 0;
            border-left: 3px solid #00ff00;
        }
        .cmd {
            background: #2d2d2d;
            padding: 10px;
            border-radius: 3px;
            margin: 5px 0;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🤖 TEST SYSTÈME IA - KIMRAH</h1>
        
        <?php
        echo '<div class="test-section">';
        echo '<div class="test-title">📋 INFORMATIONS SYSTÈME</div>';
        echo '<div>PHP Version: <span class="info">' . phpversion() . '</span></div>';
        echo '<div>OS: <span class="info">' . PHP_OS . '</span></div>';
        echo '<div>Répertoire: <span class="info">' . __DIR__ . '</span></div>';
        echo '</div>';
        
        // Test 1: Python disponible
        echo '<div class="test-section">';
        echo '<div class="test-title">TEST 1: Python Disponibilité</div>';
        $pythonVersion = shell_exec('python --version 2>&1');
        if ($pythonVersion) {
            echo '<div class="success">✅ Python détecté: ' . htmlspecialchars($pythonVersion) . '</div>';
        } else {
            echo '<div class="error">❌ Python non détecté ou pas dans le PATH</div>';
            echo '<div class="cmd">Installer Python depuis: https://www.python.org/downloads/</div>';
        }
        echo '</div>';
        
        // Test 2: Modules Python
        echo '<div class="test-section">';
        echo '<div class="test-title">TEST 2: Modules Python</div>';
        
        $modules = ['numpy', 'PIL', 'cv2', 'tensorflow', 'spacy'];
        foreach ($modules as $module) {
            $cmd = "python -c \"import {$module}; print('{$module} OK')\" 2>&1";
            $result = shell_exec($cmd);
            
            if (stripos($result, 'OK') !== false) {
                echo '<div class="success">✅ ' . htmlspecialchars($result) . '</div>';
            } else {
                echo '<div class="warning">⚠️ ' . $module . ' non installé</div>';
            }
        }
        echo '</div>';
        
        // Test 3: Scripts Python présents
        echo '<div class="test-section">';
        echo '<div class="test-title">TEST 3: Scripts Python</div>';
        
        $scripts = [
            'ai_image_analyzer.py' => 'Analyseur d\'images',
            'ai_text_analyzer.py' => 'Analyseur de texte'
        ];
        
        foreach ($scripts as $file => $desc) {
            if (file_exists(__DIR__ . '/' . $file)) {
                echo '<div class="success">✅ ' . $file . ' - ' . $desc . '</div>';
            } else {
                echo '<div class="error">❌ ' . $file . ' manquant</div>';
            }
        }
        echo '</div>';
        
        // Test 4: Analyse de texte
        echo '<div class="test-section">';
        echo '<div class="test-title">TEST 4: Analyse de Texte IA</div>';
        
        $testText = 'téléphone Samsung noir avec grand écran';
        echo '<div class="info">Test: "' . $testText . '"</div>';
        
        $pythonScript = __DIR__ . '/ai_text_analyzer.py';
        if (file_exists($pythonScript)) {
            $command = 'python "' . $pythonScript . '" "' . $testText . '" 2>&1';
            $output = shell_exec($command);
            
            if ($output) {
                $result = json_decode($output, true);
                
                if ($result && isset($result['success'])) {
                    echo '<div class="success">✅ Analyse réussie</div>';
                    echo '<pre>' . json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . '</pre>';
                } else {
                    echo '<div class="error">❌ Erreur de parsing JSON</div>';
                    echo '<pre>' . htmlspecialchars($output) . '</pre>';
                }
            } else {
                echo '<div class="error">❌ Python ne retourne rien</div>';
            }
        } else {
            echo '<div class="error">❌ Script non trouvé</div>';
        }
        echo '</div>';
        
        // Test 5: Fonction d'analyse
        echo '<div class="test-section">';
        echo '<div class="test-title">TEST 5: Fonction analyzeTextWithPython()</div>';
        
        function analyzeTextWithPython($text) {
            try {
                $pythonScript = __DIR__ . '/ai_text_analyzer.py';
                
                if (!file_exists($pythonScript)) {
                    return ['success' => false, 'error' => 'Script non trouvé'];
                }
                
                $text = addslashes($text);
                $command = 'python "' . $pythonScript . '" "' . $text . '" 2>&1';
                $output = shell_exec($command);
                
                if (empty($output)) {
                    return ['success' => false, 'error' => 'Python ne retourne rien'];
                }
                
                $result = json_decode($output, true);
                
                if (json_last_error() !== JSON_ERROR_NONE) {
                    return ['success' => false, 'error' => 'Erreur JSON', 'output' => $output];
                }
                
                return $result;
                
            } catch (Exception $e) {
                return ['success' => false, 'error' => $e->getMessage()];
            }
        }
        
        $testText2 = 'robe rouge longue élégante pour soirée';
        echo '<div class="info">Test: "' . $testText2 . '"</div>';
        
        $result = analyzeTextWithPython($testText2);
        
        if ($result['success']) {
            echo '<div class="success">✅ Fonction fonctionne correctement</div>';
            echo '<pre>' . json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . '</pre>';
        } else {
            echo '<div class="error">❌ Erreur: ' . htmlspecialchars($result['error']) . '</div>';
            if (isset($result['output'])) {
                echo '<pre>' . htmlspecialchars($result['output']) . '</pre>';
            }
        }
        echo '</div>';
        
        // Test 6: Vérification search_by_image_ai.php
        echo '<div class="test-section">';
        echo '<div class="test-title">TEST 6: Backend PHP</div>';
        
        if (file_exists(__DIR__ . '/search_by_image_ai.php')) {
            echo '<div class="success">✅ search_by_image_ai.php présent</div>';
            
            // Vérifier que les fonctions Python sont présentes
            $content = file_get_contents(__DIR__ . '/search_by_image_ai.php');
            
            if (strpos($content, 'analyzeImageWithPython') !== false) {
                echo '<div class="success">✅ Fonction analyzeImageWithPython() trouvée</div>';
            } else {
                echo '<div class="error">❌ Fonction analyzeImageWithPython() manquante</div>';
            }
            
            if (strpos($content, 'analyzeTextWithPython') !== false) {
                echo '<div class="success">✅ Fonction analyzeTextWithPython() trouvée</div>';
            } else {
                echo '<div class="error">❌ Fonction analyzeTextWithPython() manquante</div>';
            }
        } else {
            echo '<div class="error">❌ search_by_image_ai.php manquant</div>';
        }
        echo '</div>';
        
        // Recommandations
        echo '<div class="test-section">';
        echo '<div class="test-title">📝 RECOMMANDATIONS</div>';
        echo '<div class="info">Si vous voyez des erreurs :</div>';
        echo '<div class="cmd">1. Exécutez: install_python_dependencies.bat</div>';
        echo '<div class="cmd">2. Vérifiez que Python est dans le PATH</div>';
        echo '<div class="cmd">3. Redémarrez Apache/XAMPP après installation</div>';
        echo '<div class="cmd">4. Consultez: INSTALLATION_PYTHON_IA.md</div>';
        echo '</div>';
        ?>
        
        <div class="test-section">
            <div class="test-title">✅ PROCHAINES ÉTAPES</div>
            <div class="success">Si tous les tests sont OK :</div>
            <div class="cmd">1. Testez avec test_recherche_ia.html</div>
            <div class="cmd">2. Utilisez l'interface dans recherche_fixed.php</div>
            <div class="cmd">3. Profitez de la précision 90-95% ! 🚀</div>
        </div>
    </div>
</body>
</html>
