<?php
/**
 * TEST DIRECT de request_intervene.php
 * Exécutez ce fichier directement dans le navigateur: http://localhost/livekite/test_request.php
 */

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Request Intervene</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #1a1a1a; color: #0f0; }
        .success { color: #0f0; }
        .error { color: #f00; }
        .info { color: #0af; }
        pre { background: #000; padding: 15px; border-radius: 5px; overflow: auto; }
        button { background: #0f0; color: #000; border: none; padding: 10px 20px; cursor: pointer; font-size: 16px; margin: 5px; }
        button:hover { background: #0af; }
    </style>
</head>
<body>
    <h1>🧪 Test Request Intervene API</h1>
    
    <button onclick="testWithFormData()">Test avec FormData (user_id=1, live_id=1)</button>
    <button onclick="testCheckConfig()">Vérifier Config PDO</button>
    <button onclick="testCheckTables()">Vérifier Tables</button>
    <button onclick="debugSessions()">🔍 Voir Sessions</button>
    <button onclick="cleanupSessions()">🧹 Nettoyer Vieilles Sessions</button>
    
    <div id="result"></div>
    
    <script>
        async function testWithFormData() {
            const result = document.getElementById('result');
            result.innerHTML = '<pre class="info">⏳ Test en cours...</pre>';
            
            try {
                const formData = new URLSearchParams();
                formData.append('live_id', '1');
                formData.append('user_id', '1');
                
                console.log('📤 Envoi à: ../livekite/request_intervene.php');
                console.log('📤 Données:', formData.toString());
                
                const response = await fetch('request_intervene.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: formData.toString()
                });
                
                console.log('📥 Status:', response.status);
                console.log('📥 Headers:', [...response.headers.entries()]);
                
                const text = await response.text();
                console.log('📥 Texte brut:', text);
                
                // Essayer de parser en JSON
                try {
                    const data = JSON.parse(text);
                    result.innerHTML = `
                        <h3 class="success">✅ Réponse JSON valide!</h3>
                        <pre class="success">${JSON.stringify(data, null, 2)}</pre>
                    `;
                } catch(e) {
                    result.innerHTML = `
                        <h3 class="error">❌ Réponse n'est PAS du JSON!</h3>
                        <p class="error">Erreur: ${e.message}</p>
                        <h4>Texte brut reçu:</h4>
                        <pre class="error">${text.substring(0, 1000)}</pre>
                    `;
                }
            } catch(error) {
                result.innerHTML = `
                    <h3 class="error">❌ Erreur réseau</h3>
                    <pre class="error">${error.message}</pre>
                `;
            }
        }
        
        async function testCheckConfig() {
            const result = document.getElementById('result');
            result.innerHTML = '<pre class="info">⏳ Vérification config...</pre>';
            
            try {
                const response = await fetch('check_config.php');
                const text = await response.text();
                
                try {
                    const data = JSON.parse(text);
                    result.innerHTML = `
                        <h3 class="success">✅ Config OK</h3>
                        <pre class="success">${JSON.stringify(data, null, 2)}</pre>
                    `;
                } catch(e) {
                    result.innerHTML = `
                        <h3 class="error">❌ Config ERROR</h3>
                        <pre class="error">${text.substring(0, 500)}</pre>
                    `;
                }
            } catch(error) {
                result.innerHTML = `<pre class="error">❌ ${error.message}</pre>`;
            }
        }
        
        async function debugSessions() {
            const result = document.getElementById('result');
            result.innerHTML = '<pre class="info">⏳ Chargement sessions...</pre>';
            
            try {
                const response = await fetch('debug_sessions.php');
                const text = await response.text();
                
                try {
                    const data = JSON.parse(text);
                    if(data.success) {
                        let html = '<h3 class="success">✅ Sessions trouvées: ' + data.total + '</h3>';
                        
                        // Comptes par statut
                        html += '<h4>Statuts:</h4><pre class="info">';
                        data.counts.forEach(c => {
                            html += c.status + ': ' + c.count + '\n';
                        });
                        html += '</pre>';
                        
                        // Liste des sessions
                        html += '<h4>Dernières 20 sessions:</h4><pre class="success">';
                        data.sessions.forEach(s => {
                            html += `ID: ${s.session_id} | Live: ${s.live_id} | Client: ${s.client_id} | Status: ${s.status} | Créé: ${s.created_at}\n`;
                        });
                        html += '</pre>';
                        
                        result.innerHTML = html;
                    } else {
                        result.innerHTML = `<pre class="error">❌ ${data.error}</pre>`;
                    }
                } catch(e) {
                    result.innerHTML = `<pre class="error">❌ ${e.message}\n${text.substring(0, 500)}</pre>`;
                }
            } catch(error) {
                result.innerHTML = `<pre class="error">❌ ${error.message}</pre>`;
            }
        }
        
        async function cleanupSessions() {
            const result = document.getElementById('result');
            result.innerHTML = '<pre class="info">⏳ Nettoyage en cours...</pre>';
            
            try {
                const response = await fetch('cleanup_sessions.php');
                const text = await response.text();
                
                try {
                    const data = JSON.parse(text);
                    if(data.success) {
                        result.innerHTML = `
                            <h3 class="success">✅ ${data.message}</h3>
                            <pre class="success">
Sessions pending supprimées: ${data.deleted_pending}
Sessions actives terminées: ${data.ended_active}
                            </pre>
                        `;
                    } else {
                        result.innerHTML = `<pre class="error">❌ ${data.error}</pre>`;
                    }
                } catch(e) {
                    result.innerHTML = `<pre class="error">❌ ${e.message}\n${text.substring(0, 500)}</pre>`;
                }
            } catch(error) {
                result.innerHTML = `<pre class="error">❌ ${error.message}</pre>`;
            }
        }
        
        async function testCheckTables() {
            const result = document.getElementById('result');
            result.innerHTML = '<pre class="info">⏳ Vérification tables...</pre>';
            
            try {
                const response = await fetch('check_tables.php');
                const text = await response.text();
                
                try {
                    const data = JSON.parse(text);
                    result.innerHTML = `
                        <h3 class="success">✅ Tables vérifiées</h3>
                        <pre class="success">${JSON.stringify(data, null, 2)}</pre>
                    `;
                } catch(e) {
                    result.innerHTML = `
                        <h3 class="error">❌ Tables ERROR</h3>
                        <pre class="error">${text.substring(0, 500)}</pre>
                    `;
                }
            } catch(error) {
                result.innerHTML = `<pre class="error">❌ ${error.message}</pre>`;
            }
        }
        
        // Test automatique au chargement
        setTimeout(testWithFormData, 500);
    </script>
</body>
</html>
