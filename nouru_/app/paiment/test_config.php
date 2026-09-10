<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Configuration MaxiCash</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 2rem;
            min-height: 100vh;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 {
            color: #2C3E50;
            margin-bottom: 0.5rem;
        }
        .subtitle {
            color: #7f8c8d;
            margin-bottom: 2rem;
        }
        .test-section {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
            margin: 1rem 0;
            border-left: 4px solid #667eea;
        }
        .test-section h2 {
            color: #2C3E50;
            font-size: 1.2rem;
            margin-bottom: 1rem;
        }
        .status {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: bold;
            margin: 0.5rem 0;
        }
        .status.success {
            background: #d4edda;
            color: #155724;
        }
        .status.warning {
            background: #fff3cd;
            color: #856404;
        }
        .status.error {
            background: #f8d7da;
            color: #721c24;
        }
        .info-box {
            background: #e7f3ff;
            border: 1px solid #b3d7ff;
            padding: 1rem;
            border-radius: 5px;
            margin: 1rem 0;
        }
        code {
            background: #2C3E50;
            color: #fff;
            padding: 0.2rem 0.5rem;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
        }
        .file-list {
            background: white;
            padding: 1rem;
            border-radius: 5px;
            margin: 1rem 0;
        }
        .file-item {
            padding: 0.5rem;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn {
            display: inline-block;
            padding: 1rem 2rem;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: bold;
            margin: 1rem 0.5rem 1rem 0;
            transition: transform 0.3s;
        }
        .btn:hover {
            transform: translateY(-2px);
        }
        .icon {
            font-size: 1.2rem;
        }
        ul {
            margin-left: 2rem;
            margin-top: 0.5rem;
        }
        li {
            margin: 0.5rem 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🧪 Test Configuration MaxiCash</h1>
        <p class="subtitle">Vérification de l'installation du système de paiement</p>

        <?php
        // Test 1: Vérification PHP
        $phpVersion = phpversion();
        $phpOk = version_compare($phpVersion, '7.4', '>=');
        ?>
        
        <div class="test-section">
            <h2>1️⃣ Version PHP</h2>
            <?php if ($phpOk): ?>
                <div class="status success">
                    <span class="icon">✅</span>
                    PHP <?php echo $phpVersion; ?> - Compatible
                </div>
            <?php else: ?>
                <div class="status error">
                    <span class="icon">❌</span>
                    PHP <?php echo $phpVersion; ?> - Mise à jour requise (minimum 7.4)
                </div>
            <?php endif; ?>
        </div>

        <?php
        // Test 2: Vérification des fichiers requis
        $requiredFiles = [
            'donation.html' => 'Formulaire de don',
            'prepare_payment.php' => 'Préparation paiement MaxiCash',
            'payment_success.php' => 'Page de confirmation',
            'payment_cancel.php' => 'Page d\'annulation',
            'payment_decline.php' => 'Page d\'échec',
            'payment_notify.php' => 'Notification serveur',
            'css/style.css' => 'Feuille de style',
            'js/donation.js' => 'Script de validation'
        ];

        $missingFiles = [];
        foreach ($requiredFiles as $file => $desc) {
            if (!file_exists($file)) {
                $missingFiles[] = $file;
            }
        }
        ?>

        <div class="test-section">
            <h2>2️⃣ Fichiers Requis</h2>
            <?php if (empty($missingFiles)): ?>
                <div class="status success">
                    <span class="icon">✅</span>
                    Tous les fichiers sont présents (<?php echo count($requiredFiles); ?>/<?php echo count($requiredFiles); ?>)
                </div>
                <div class="file-list">
                    <?php foreach ($requiredFiles as $file => $desc): ?>
                        <div class="file-item">
                            <span>📄 <?php echo $file; ?></span>
                            <small><?php echo $desc; ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="status error">
                    <span class="icon">❌</span>
                    Fichiers manquants: <?php echo count($missingFiles); ?>
                </div>
                <div class="info-box">
                    <strong>Fichiers manquants:</strong>
                    <ul>
                        <?php foreach ($missingFiles as $file): ?>
                            <li><?php echo $file; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>

        <?php
        // Test 3: Vérification configuration MaxiCash
        $configFile = 'prepare_payment.php';
        $merchantConfigured = false;
        
        if (file_exists($configFile)) {
            $content = file_get_contents($configFile);
            $hasMerchantID = preg_match('/\$merchantID\s*=\s*[\'"](?!VOTRE_MERCHANT_ID)[^\'"]+[\'"]/', $content);
            $hasMerchantPassword = preg_match('/\$merchantPassword\s*=\s*[\'"](?!VOTRE_MERCHANT_PASSWORD)[^\'"]+[\'"]/', $content);
            $merchantConfigured = $hasMerchantID && $hasMerchantPassword;
        }
        ?>

        <div class="test-section">
            <h2>3️⃣ Configuration MaxiCash</h2>
            <?php if ($merchantConfigured): ?>
                <div class="status success">
                    <span class="icon">✅</span>
                    Identifiants Merchant configurés
                </div>
                <div class="info-box">
                    <strong>✅ Étapes completées:</strong>
                    <ul>
                        <li>Merchant ID défini</li>
                        <li>Merchant Password défini</li>
                    </ul>
                </div>
            <?php else: ?>
                <div class="status warning">
                    <span class="icon">⚠️</span>
                    Configuration requise
                </div>
                <div class="info-box">
                    <strong>Action requise:</strong>
                    <ol>
                        <li>Ouvrir <code>prepare_payment.php</code></li>
                        <li>Remplacer <code>VOTRE_MERCHANT_ID</code> par votre Merchant ID</li>
                        <li>Remplacer <code>VOTRE_MERCHANT_PASSWORD</code> par votre Merchant Password</li>
                    </ol>
                    <p style="margin-top: 1rem;">📖 Consultez <strong>INSTALLATION_MAXICASH.md</strong> pour plus de détails</p>
                </div>
            <?php endif; ?>
        </div>

        <?php
        // Test 4: Permissions d'écriture
        $logFiles = ['donations_pending.txt', 'donations_success.txt', 'donations_declined.txt', 'maxicash_notifications.txt'];
        $canWrite = is_writable('.');
        ?>

        <div class="test-section">
            <h2>4️⃣ Permissions d'Écriture</h2>
            <?php if ($canWrite): ?>
                <div class="status success">
                    <span class="icon">✅</span>
                    Dossier accessible en écriture
                </div>
                <p>Les fichiers de log pourront être créés automatiquement.</p>
            <?php else: ?>
                <div class="status warning">
                    <span class="icon">⚠️</span>
                    Permissions limitées
                </div>
                <p>Assurez-vous que PHP peut écrire dans ce dossier pour créer les fichiers de log.</p>
            <?php endif; ?>
        </div>

        <?php
        // Test 5: Extensions PHP
        $extensions = ['curl', 'json', 'session'];
        $missingExt = [];
        foreach ($extensions as $ext) {
            if (!extension_loaded($ext)) {
                $missingExt[] = $ext;
            }
        }
        ?>

        <div class="test-section">
            <h2>5️⃣ Extensions PHP</h2>
            <?php if (empty($missingExt)): ?>
                <div class="status success">
                    <span class="icon">✅</span>
                    Toutes les extensions requises sont installées
                </div>
            <?php else: ?>
                <div class="status error">
                    <span class="icon">❌</span>
                    Extensions manquantes: <?php echo implode(', ', $missingExt); ?>
                </div>
            <?php endif; ?>
        </div>

        <?php
        // Test 6: URL de base
        $baseUrl = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']);
        $callbackUrls = [
            'Success' => $baseUrl . '/payment_success.php',
            'Cancel' => $baseUrl . '/payment_cancel.php',
            'Decline' => $baseUrl . '/payment_decline.php',
            'Notify' => $baseUrl . '/payment_notify.php'
        ];
        ?>

        <div class="test-section">
            <h2>6️⃣ URLs de Callback</h2>
            <div class="info-box">
                <strong>URLs configurées pour MaxiCash:</strong>
                <div class="file-list">
                    <?php foreach ($callbackUrls as $type => $url): ?>
                        <div class="file-item">
                            <span><?php echo $type; ?></span>
                            <code style="font-size: 0.8rem;"><?php echo $url; ?></code>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p style="margin-top: 1rem;"><strong>Note:</strong> Ces URLs doivent être accessibles publiquement en production.</p>
            </div>
        </div>

        <!-- Résumé global -->
        <?php
        $allGood = $phpOk && empty($missingFiles) && $merchantConfigured && $canWrite && empty($missingExt);
        ?>

        <div class="test-section" style="border-left-color: <?php echo $allGood ? '#28a745' : '#ffc107'; ?>;">
            <h2>📊 Résumé</h2>
            <?php if ($allGood): ?>
                <div class="status success">
                    <span class="icon">🎉</span>
                    Installation complète - Prêt pour les tests!
                </div>
                <p style="margin-top: 1rem;">Votre système est correctement configuré. Vous pouvez maintenant tester le formulaire de don.</p>
            <?php elseif (!$merchantConfigured): ?>
                <div class="status warning">
                    <span class="icon">⚙️</span>
                    Configuration en attente
                </div>
                <p style="margin-top: 1rem;">Configurez vos identifiants MaxiCash dans <code>prepare_payment.php</code> puis rechargez cette page.</p>
            <?php else: ?>
                <div class="status warning">
                    <span class="icon">⚠️</span>
                    Actions requises
                </div>
                <p style="margin-top: 1rem;">Corrigez les problèmes identifiés ci-dessus puis rechargez cette page.</p>
            <?php endif; ?>
        </div>

        <!-- Actions -->
        <div style="text-align: center; margin-top: 2rem;">
            <a href="donation.html" class="btn">🎁 Tester le Formulaire de Don</a>
            <a href="index.html" class="btn">🏠 Retour à l'Accueil</a>
        </div>

        <div style="text-align: center; margin-top: 2rem; color: #7f8c8d; font-size: 0.9rem;">
            <p>📖 Pour plus d'informations, consultez <strong>INSTALLATION_MAXICASH.md</strong></p>
        </div>
    </div>
</body>
</html>
