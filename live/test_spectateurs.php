<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Test Système Spectateurs</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f0f0f0; }
        .section { background: white; padding: 20px; margin: 10px 0; border-radius: 8px; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .info { color: blue; }
        button { padding: 10px 20px; margin: 5px; cursor: pointer; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 4px; overflow-x: auto; }
        .log { background: #000; color: #0f0; padding: 10px; border-radius: 4px; font-family: monospace; height: 300px; overflow-y: auto; }
        .log div { margin: 2px 0; }
    </style>
</head>
<body>
    <h1>🧪 Test Système Spectateurs d'Intervention</h1>
    
    <div class="section">
        <h2>📊 État du Système</h2>
        <div id="system-status">Chargement...</div>
        <button onclick="findActiveLives()" style="background: #4CAF50; color: white;">🔍 Trouver Lives Actifs</button>
    </div>
    
    <div class="section">
        <h2>🎯 Tests Rapides</h2>
        <button onclick="testTracking()">Test Tracking View</button>
        <button onclick="testBroadcast()">Test Get Broadcast</button>
        <button onclick="testDebug()">Test Debug Info</button>
        <button onclick="testVariables()">Test Variables JS</button>
        <button onclick="clearLogs()">Effacer Logs</button>
        <div id="test-results"></div>
    </div>
    
    <div class="section">
        <h2>📝 Logs en Direct</h2>
        <div class="log" id="logs"></div>
    </div>
    
    <script>
        const log = (msg, type = 'info') => {
            const logsDiv = document.getElementById('logs');
            const time = new Date().toLocaleTimeString();
            const color = type === 'error' ? '#ff5555' : type === 'success' ? '#55ff55' : '#00ffff';
            logsDiv.innerHTML += `<div style="color: ${color}">[${time}] ${msg}</div>`;
            logsDiv.scrollTop = logsDiv.scrollHeight;
        };
        
        const clearLogs = () => {
            document.getElementById('logs').innerHTML = '';
            log('Logs effacés', 'info');
        };
        
        // Test variables JS
        async function testVariables() {
            log('🔍 Test des variables JavaScript...', 'info');
            const results = document.getElementById('test-results');
            
            // Simuler les variables comme dans index.php
            const CURRENT_CUST_ID = <?php 
                session_start();
                echo isset($_SESSION['customer']) ? intval($_SESSION['customer']['cust_id'] ?? $_SESSION['customer']['id'] ?? $_SESSION['customer']['customer_id'] ?? 0) : 0;
            ?>;
            const LIVE_ID = <?php echo isset($_GET['live_id']) ? intval($_GET['live_id']) : 0; ?>;
            const IS_OWNER = <?php 
                $custId = isset($_SESSION['customer']) ? intval($_SESSION['customer']['cust_id'] ?? $_SESSION['customer']['id'] ?? 0) : 0;
                $seller_id = isset($_GET['seller_id']) ? intval($_GET['seller_id']) : 0;
                $isOwner = false;
                echo $isOwner ? 'true' : 'false'; 
            ?>;
            
            const info = {
                CURRENT_CUST_ID,
                LIVE_ID,
                IS_OWNER,
                IS_LOGGED_IN: CURRENT_CUST_ID > 0,
                URL_PARAMS: window.location.search
            };
            
            results.innerHTML = `<pre>${JSON.stringify(info, null, 2)}</pre>`;
            log('✅ Variables: ' + JSON.stringify(info), 'success');
            
            if(CURRENT_CUST_ID === 0) {
                log('⚠️ CURRENT_CUST_ID = 0 - Vous n\'êtes pas connecté!', 'error');
            }
            if(LIVE_ID === 0) {
                log('⚠️ LIVE_ID = 0 - Aucun live spécifié!', 'error');
            }
        }
        
        // Test tracking
        async function testTracking() {
            log('🧪 Test tracking view...', 'info');
            
            try {
                const data = {
                    session_id: 1,
                    viewer_id: 123,
                    action: 'view'
                };
                
                log('📤 Envoi: ' + JSON.stringify(data), 'info');
                
                const response = await fetch('livekite/track_intervention_view.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                log('📥 Réponse: ' + JSON.stringify(result), result.success ? 'success' : 'error');
                
                document.getElementById('test-results').innerHTML = `<pre>${JSON.stringify(result, null, 2)}</pre>`;
                
            } catch(error) {
                log('❌ Erreur: ' + error.message, 'error');
            }
        }
        
        // Test broadcast
        async function testBroadcast() {
            log('🧪 Test get broadcast...', 'info');
            
            try {
                const response = await fetch('../livekite/get_intervention_broadcast.php');
                const text = await response.text();
                
                log('📥 Response brute broadcast: ' + text.substring(0, 200), 'info');
                
                let result;
                try {
                    result = JSON.parse(text);
                } catch(e) {
                    log('❌ Erreur parse JSON. Réponse: ' + text, 'error');
                    document.getElementById('test-results').innerHTML = `<pre>ERREUR JSON:\n${text}</pre>`;
                    return;
                }
                
                log('📥 Broadcast: ' + JSON.stringify(result), result.success ? 'success' : 'error');
                document.getElementById('test-results').innerHTML = `<pre>${JSON.stringify(result, null, 2)}</pre>`;
                
                if(result.active_sessions && result.active_sessions.length > 0) {
                    log('✅ ' + result.active_sessions.length + ' intervention(s) active(s)', 'success');
                } else {
                    log('ℹ️ Aucune intervention active', 'info');
                }
                
            } catch(error) {
                log('❌ Erreur: ' + error.message, 'error');
            }
        }
        
        // Test debug
        async function testDebug() {
            log('🧪 Test debug viewers...', 'info');
            
            try {
                const response = await fetch('livekite/debug_intervention_viewers.php');
                const text = await response.text();
                
                log('📥 Response brute: ' + text.substring(0, 200), 'info');
                
                let result;
                try {
                    result = JSON.parse(text);
                } catch(e) {
                    log('❌ Erreur parse JSON. Réponse: ' + text, 'error');
                    document.getElementById('test-results').innerHTML = `<pre>ERREUR JSON:\n${text}</pre>`;
                    return;
                }
                
                log('📥 Debug: ' + JSON.stringify(result), 'info');
                document.getElementById('test-results').innerHTML = `<pre>${JSON.stringify(result, null, 2)}</pre>`;
                
                if(result.table_exists) {
                    log('✅ Table existe avec ' + result.total_records + ' entrées', 'success');
                    log('👁️ ' + result.currently_watching + ' spectateur(s) en train de regarder', 'info');
                } else {
                    log('⚠️ Table n\'existe pas encore', 'error');
                }
                
            } catch(error) {
                log('❌ Erreur: ' + error.message, 'error');
            }
        }
        
        // Trouver les lives actifs
        async function findActiveLives() {
            log('🔍 Recherche des lives actifs...', 'info');
            
            try {
                const response = await fetch('../boutique/admin_fin/inc/get_active_lives.php');
                const result = await response.json();
                
                log('📥 Lives actifs: ' + JSON.stringify(result), 'info');
                document.getElementById('system-status').innerHTML = `<pre>${JSON.stringify(result, null, 2)}</pre>`;
                
                if(result.lives && result.lives.length > 0) {
                    const live = result.lives[0];
                    log('✅ Live trouvé! ID: ' + live.live_id, 'success');
                    log('💡 URL suggérée: index.php?live_id=' + live.live_id + '&seller_id=' + live.seller_id, 'info');
                } else {
                    log('⚠️ Aucun live actif trouvé', 'error');
                }
                
            } catch(error) {
                log('❌ Erreur: ' + error.message, 'error');
            }
        }
        
        // Check au chargement
        window.addEventListener('load', () => {
            log('🚀 Page chargée - Début des tests automatiques', 'info');
            testVariables();
            setTimeout(() => testDebug(), 500);
            setTimeout(() => testBroadcast(), 1000);
        });
    </script>
</body>
</html>
