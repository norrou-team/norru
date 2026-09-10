<?php
/**
 * Index des outils et documentation LiveKit
 * Accueil centralisé pour tous les diagnostics et guides
 */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎥 LiveKit Tools & Documentation</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        .container { max-width: 1200px; margin: 0 auto; }
        h1 { color: #fff; text-align: center; margin-bottom: 10px; font-size: 36px; }
        .subtitle { color: rgba(255,255,255,0.8); text-align: center; margin-bottom: 40px; font-size: 16px; }
        
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
        
        .card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
            display: flex;
            flex-direction: column;
        }
        .card:hover { transform: translateY(-5px); box-shadow: 0 15px 50px rgba(0,0,0,0.3); }
        
        .card-header { 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            margin-bottom: 12px;
        }
        .card-icon { font-size: 28px; }
        .card-title { font-size: 18px; font-weight: 600; color: #333; }
        .card-desc { font-size: 14px; color: #666; flex: 1; }
        
        .card-meta {
            display: flex;
            gap: 8px;
            margin-top: 12px;
            flex-wrap: wrap;
        }
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-doc { background: #e3f2fd; color: #1976d2; }
        .badge-tool { background: #f3e5f5; color: #7b1fa2; }
        .badge-script { background: #e8f5e9; color: #388e3c; }
        .badge-quick { background: #fff3e0; color: #f57c00; }
        
        .section-title {
            color: #fff;
            font-size: 24px;
            font-weight: 600;
            margin-top: 40px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid rgba(255,255,255,0.3);
        }
        
        .button {
            display: inline-block;
            padding: 10px 16px;
            background: #667eea;
            color: white;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: background 0.3s;
            margin-top: 12px;
            text-align: center;
        }
        .button:hover { background: #764ba2; }
        .button-secondary {
            background: #f0f0f0;
            color: #333;
        }
        .button-secondary:hover { background: #e0e0e0; }
        
        .alert {
            background: white;
            border-left: 4px solid #ff9800;
            padding: 16px;
            border-radius: 6px;
            margin-bottom: 20px;
            color: #333;
        }
        .alert-icon { font-size: 20px; margin-right: 8px; }
        .alert-title { font-weight: 600; }
        .alert-text { margin-top: 4px; font-size: 14px; color: #666; }
        
        footer {
            text-align: center;
            color: rgba(255,255,255,0.8);
            margin-top: 60px;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.2);
            font-size: 14px;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>🎥 LiveKit Tools & Documentation</h1>
    <p class="subtitle">Outils et guides pour configurer et diagnostiquer la vidéo en direct</p>
    
    <div class="alert">
        <div><span class="alert-icon">⚡</span><span class="alert-title">DÉMARRAGE RAPIDE</span></div>
        <div class="alert-text">
            Si c'est la première fois, commencez par <strong>README_QUICK_START.md</strong> 
            (5 minutes) pour démarrer et faire fonctionner la vidéo rapidement.
        </div>
    </div>
    
    <div class="section-title">📚 Documentation</div>
    <div class="grid">
        <a href="../README_QUICK_START.md" class="card">
            <div class="card-header">
                <span class="card-icon">⚡</span>
                <span class="card-title">Quick Start</span>
            </div>
            <div class="card-desc">Guide ultra-rapide (5 min) pour lancer la vidéo maintenant</div>
            <div class="card-meta">
                <span class="badge badge-quick">⏱️ 5 min</span>
                <span class="badge badge-doc">Guide</span>
            </div>
            <a href="../README_QUICK_START.md" class="button">Lire →</a>
        </a>
        
        <a href="../ACTION_RAPIDE.md" class="card">
            <div class="card-header">
                <span class="card-icon">🎯</span>
                <span class="card-title">Plan d'action</span>
            </div>
            <div class="card-desc">3 étapes avec commandes prêtes à copier/coller</div>
            <div class="card-meta">
                <span class="badge badge-quick">⏱️ 15 min</span>
                <span class="badge badge-doc">Guide</span>
            </div>
            <a href="../ACTION_RAPIDE.md" class="button">Lire →</a>
        </a>
        
        <a href="../SETUP_VIDEO_FIX.md" class="card">
            <div class="card-header">
                <span class="card-icon">🔧</span>
                <span class="card-title">Guide Complet</span>
            </div>
            <div class="card-desc">Documentation détaillée avec toutes les options et scénarios</div>
            <div class="card-meta">
                <span class="badge badge-doc">Guide</span>
                <span class="badge badge-doc">Détaillé</span>
            </div>
            <a href="../SETUP_VIDEO_FIX.md" class="button">Lire →</a>
        </a>
        
        <a href="../DIAGNOSTIC_VIDEO_ISSUE.md" class="card">
            <div class="card-header">
                <span class="card-icon">🔍</span>
                <span class="card-title">Diagnostic</span>
            </div>
            <div class="card-desc">Analyse technique du problème et causes identifiées</div>
            <div class="card-meta">
                <span class="badge badge-doc">Guide</span>
                <span class="badge badge-doc">Technique</span>
            </div>
            <a href="../DIAGNOSTIC_VIDEO_ISSUE.md" class="button">Lire →</a>
        </a>
        
        <a href="../MODIFICATIONS_SUMMARY.md" class="card">
            <div class="card-header">
                <span class="card-icon">📝</span>
                <span class="card-title">Résumé des modifications</span>
            </div>
            <div class="card-desc">Description technique de tous les changements apportés</div>
            <div class="card-meta">
                <span class="badge badge-doc">Technique</span>
                <span class="badge badge-doc">Résumé</span>
            </div>
            <a href="../MODIFICATIONS_SUMMARY.md" class="button">Lire →</a>
        </a>
        
        <a href="../README_SOLUTION_COMPLETE.md" class="card">
            <div class="card-header">
                <span class="card-icon">✅</span>
                <span class="card-title">Solution Complète</span>
            </div>
            <div class="card-desc">Vue d'ensemble de la solution et prochaines étapes</div>
            <div class="card-meta">
                <span class="badge badge-doc">Guide</span>
                <span class="badge badge-doc">Complet</span>
            </div>
            <a href="../README_SOLUTION_COMPLETE.md" class="button">Lire →</a>
        </a>
    </div>
    
    <div class="section-title">🧪 Outils de Diagnostic</div>
    <div class="grid">
        <a href="test_livekit_connection.php" class="card">
            <div class="card-header">
                <span class="card-icon">🔗</span>
                <span class="card-title">Test WebSocket</span>
            </div>
            <div class="card-desc">Tester la connexion WebSocket au serveur LiveKit</div>
            <div class="card-meta">
                <span class="badge badge-tool">Outil</span>
                <span class="badge badge-quick">Rapide</span>
            </div>
            <a href="test_livekit_connection.php" class="button">Lancer →</a>
        </a>
        
        <a href="check_livekit_db.php" class="card">
            <div class="card-header">
                <span class="card-icon">💾</span>
                <span class="card-title">Vérification DB</span>
            </div>
            <div class="card-desc">Vérifier la base de données et les sessions LiveKit</div>
            <div class="card-meta">
                <span class="badge badge-tool">Outil</span>
                <span class="badge badge-quick">Rapide</span>
            </div>
            <a href="check_livekit_db.php" class="button">Lancer →</a>
        </a>
    </div>
    
    <div class="section-title">🚀 Outils d'Installation</div>
    <div class="grid">
        <div class="card">
            <div class="card-header">
                <span class="card-icon">🐳</span>
                <span class="card-title">Démarrer LiveKit (Docker)</span>
            </div>
            <div class="card-desc">Lanceur automatique pour démarrer le serveur LiveKit</div>
            <div class="card-meta">
                <span class="badge badge-script">Script</span>
                <span class="badge badge-doc">Windows</span>
            </div>
            <a href="#" onclick="alert('Fichier: live/START_LIVEKIT_SERVER.bat\n\nDouble-cliquez le fichier BAT pour lancer automatiquement.'); return false;" class="button button-secondary">Info →</a>
        </div>
        
        <div class="card">
            <div class="card-header">
                <span class="card-icon">⚙️</span>
                <span class="card-title">Configuration LiveKit</span>
            </div>
            <div class="card-desc">Fichier de configuration flexible pour l'URL du serveur</div>
            <div class="card-meta">
                <span class="badge badge-doc">Config</span>
                <span class="badge badge-doc">JavaScript</span>
            </div>
            <a href="#" onclick="alert('Fichier: live/config_livekit.js\n\nModifier ce fichier pour configurer l\'URL du serveur LiveKit'); return false;" class="button button-secondary">Info →</a>
        </div>
    </div>
    
    <div class="section-title">🎯 Plan d'action rapide</div>
    <div style="background: white; border-radius: 12px; padding: 20px; color: #333;">
        <ol style="margin-left: 20px; line-height: 1.8;">
            <li><strong>Installer Docker</strong> (5 min)
                <div style="color: #666; font-size: 14px; margin-top: 4px;">https://www.docker.com/products/docker-desktop</div>
            </li>
            <li><strong>Démarrer LiveKit</strong> (1 min)
                <div style="color: #666; font-size: 14px; margin-top: 4px;">Double-cliquer START_LIVEKIT_SERVER.bat</div>
            </li>
            <li><strong>Configurer l'URL</strong> (2 min)
                <div style="color: #666; font-size: 14px; margin-top: 4px;">Modifier config_livekit.js avec votre IP (si nécessaire)</div>
            </li>
            <li><strong>Tester</strong> (2 min)
                <div style="color: #666; font-size: 14px; margin-top: 4px;">Utiliser test_livekit_connection.php</div>
            </li>
            <li><strong>Tester le flux complet</strong> (5 min)
                <div style="color: #666; font-size: 14px; margin-top: 4px;">PC + Téléphone, demander intervention</div>
            </li>
        </ol>
        <div style="margin-top: 20px; padding: 12px; background: #e8f5e9; border-radius: 6px; border-left: 4px solid #4caf50;">
            <strong style="color: #2e7d32;">✅ Durée totale: 15 minutes</strong>
        </div>
    </div>
    
    <footer>
        <p>🎥 LiveKit Video Tools - Tous les outils pour configurer et tester la vidéo en direct</p>
        <p style="margin-top: 10px; font-size: 12px; color: rgba(255,255,255,0.6);">Créé: 2026-02-21 | Version: 1.0</p>
    </footer>
</div>
</body>
</html>
