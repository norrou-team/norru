<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Test Complet Système Spectateurs</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #1e1e1e; color: #d4d4d4; }
        .section { background: #2d2d2d; padding: 20px; margin: 15px 0; border-radius: 8px; border-left: 4px solid #007acc; }
        .success { border-left-color: #4ec9b0; }
        .error { border-left-color: #f48771; }
        .warning { border-left-color: #dcdcaa; }
        button { padding: 12px 24px; background: #007acc; color: white; border: none; cursor: pointer; margin: 5px; border-radius: 4px; font-weight: bold; }
        button:hover { background: #005a9e; }
        button:disabled { background: #555; cursor: not-allowed; }
        pre { background: #1e1e1e; padding: 10px; overflow-x: auto; border: 1px solid #3e3e3e; border-radius: 4px; font-size: 13px; }
        .log { background: #000; color: #0f0; padding: 10px; height: 300px; overflow-y: auto; font-size: 12px; font-family: 'Consolas', monospace; }
        .log .error { color: #ff5555; }
        .log .success { color: #55ff55; }
        .log .warning { color: #ffff55; }
        .log .info { color: #55ffff; }
        h2 { color: #569cd6; margin-top: 0; }
        .status { display: inline-block; padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: bold; margin-left: 10px; }
        .status.ok { background: #4ec9b0; color: #000; }
        .status.pending { background: #dcdcaa; color: #000; }
        .status.fail { background: #f48771; color: #000; }
        input { padding: 8px; margin: 5px; border: 1px solid #555; background: #1e1e1e; color: #d4d4d4; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>🧪 Test Complet - Système Spectateurs WebRTC</h1>
    
    <div class="section">
        <h2>📊 État du Système</h2>
        <button onclick="checkSystem()">🔍 Vérifier État</button>
        <div id="system-status" style="margin-top: 10px;"></div>
    </div>
    
    <div class="section">
        <h2>🎬 Simuler CLIENT (qui intervient)</h2>
        <p>Session ID: <input type="text" id="client-session-id" value="test_session_<?php echo time(); ?>" style="width: 300px;"></p>
        <p>Client ID: <input type="number" id="client-id" value="999"></p>
        <button onclick="simulateClientStartPolling()" id="btn-client-start">🚀 Démarrer Surveillance Spectateurs</button>
        <button onclick="stopClientPolling()" id="btn-client-stop" disabled>⏹️ Arrêter</button>
        <div id="client-status"></div>
    </div>
    
    <div class="section">
        <h2>👁️ Simuler SPECTATEUR</h2>
        <p>Spectateur ID: <input type="number" id="spectator-cust-id" value="1"></p>
        <button onclick="simulateSpectatorRequest()" id="btn-spectator">📤 Demander Stream</button>
        <button onclick="simulateSpectatorConnect()" id="btn-spectator-connect" disabled>🔗 Connexion WebRTC</button>
        <div id="spectator-status"></div>
    </div>
    
    <div class="section">
        <h2>📋 Tables MySQL</h2>
        <button onclick="checkTables()">🗄️ Vérifier Tables</button>
        <button onclick="viewRequests()">👁️ Voir Demandes</button>
        <button onclick="viewOffers()">📦 Voir Offres</button>
        <button onclick="clearAllData()">🗑️ Tout Effacer</button>
        <div id="tables-status"></div>
    </div>
    
    <div class="section">
        <h2>📝 Logs en Direct</h2>
        <button onclick="clearLogs()">🗑️ Effacer Logs</button>
        <div class="log" id="logs"></div>
    </div>
    
    <script>
        let clientPollingInterval = null;
        let currentSessionId = null;
        let currentSpectatorId = null;
        
        const log = (msg, type = 'info') => {
            const logsDiv = document.getElementById('logs');
            const time = new Date().toLocaleTimeString();
            logsDiv.innerHTML += `<div class="${type}">[${time}] ${msg}</div>`;
            logsDiv.scrollTop = logsDiv.scrollHeight;
        };
        
        const clearLogs = () => {
            document.getElementById('logs').innerHTML = '';
            log('🔄 Logs effacés', 'info');
        };
        
        async function checkSystem() {
            const statusDiv = document.getElementById('system-status');
            statusDiv.innerHTML = '<p>⏳ Vérification...</p>';
            log('🔍 Vérification du système...', 'info');
            
            try {
                const response = await fetch('livekite/diagnostic_spectateur.php');
                const data = await response.json();
                
                if(data.success) {
                    statusDiv.innerHTML = `
                        <div style="color: #4ec9b0;">✅ Système OK</div>
                        <pre>${JSON.stringify(data, null, 2)}</pre>
                    `;
                    log('✅ Système opérationnel', 'success');
                } else {
                    statusDiv.innerHTML = `
                        <div style="color: #f48771;">❌ Erreur: ${data.error}</div>
                        <pre>${JSON.stringify(data, null, 2)}</pre>
                    `;
                    log(`❌ Erreur système: ${data.error}`, 'error');
                }
            } catch(e) {
                statusDiv.innerHTML = `<div style="color: #f48771;">❌ ${e.message}</div>`;
                log(`❌ Exception: ${e.message}`, 'error');
            }
        }
        
        async function simulateClientStartPolling() {
            const sessionId = document.getElementById('client-session-id').value;
            const clientId = document.getElementById('client-id').value;
            
            if(!sessionId || !clientId) {
                alert('Session ID et Client ID requis');
                return;
            }
            
            currentSessionId = sessionId;
            
            log(`🎬 CLIENT: Démarrage surveillance pour session ${sessionId}`, 'info');
            document.getElementById('btn-client-start').disabled = true;
            document.getElementById('btn-client-stop').disabled = false;
            
            // Simuler le polling du client
            clientPollingInterval = setInterval(async () => {
                try {
                    const response = await fetch(`livekite/get_spectator_requests.php?session_id=${sessionId}`);
                    const data = await response.json();
                    
                    if(data.success && data.requests && data.requests.length > 0) {
                        log(`📥 CLIENT: ${data.requests.length} demande(s) trouvée(s)!`, 'success');
                        document.getElementById('client-status').innerHTML = `
                            <div style="color: #4ec9b0; margin-top: 10px;">
                                ✅ ${data.requests.length} demande(s) en attente
                                <pre>${JSON.stringify(data.requests, null, 2)}</pre>
                            </div>
                        `;
                        
                        // Auto-créer offres (simulation)
                        for(const req of data.requests) {
                            await createOfferForRequest(req, sessionId);
                        }
                    } else {
                        log(`⏳ CLIENT: Aucune demande (polling...)`, 'info');
                    }
                } catch(e) {
                    log(`❌ CLIENT: Erreur polling: ${e.message}`, 'error');
                }
            }, 2000);
            
            log('✅ CLIENT: Surveillance active (toutes les 2s)', 'success');
        }
        
        async function createOfferForRequest(request, sessionId) {
            try {
                // Simuler création d'une offre SDP
                const fakeOffer = {
                    type: 'offer',
                    sdp: 'v=0\r\no=- ' + Date.now() + ' 2 IN IP4 127.0.0.1\r\ns=-\r\nt=0 0\r\n...(fake SDP)'
                };
                
                const response = await fetch('livekite/create_spectator_offer.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        session_id: sessionId,
                        spectator_id: request.spectator_id,
                        offer: fakeOffer
                    })
                });
                
                const data = await response.json();
                if(data.success) {
                    log(`✅ CLIENT: Offre créée pour ${request.spectator_id}`, 'success');
                } else {
                    log(`❌ CLIENT: Erreur offre: ${data.error}`, 'error');
                }
            } catch(e) {
                log(`❌ CLIENT: Exception offre: ${e.message}`, 'error');
            }
        }
        
        function stopClientPolling() {
            if(clientPollingInterval) {
                clearInterval(clientPollingInterval);
                clientPollingInterval = null;
                log('⏹️ CLIENT: Surveillance arrêtée', 'warning');
                document.getElementById('btn-client-start').disabled = false;
                document.getElementById('btn-client-stop').disabled = true;
            }
        }
        
        async function simulateSpectatorRequest() {
            const sessionId = document.getElementById('client-session-id').value;
            const clientId = document.getElementById('client-id').value;
            const spectatorCustId = document.getElementById('spectator-cust-id').value;
            
            if(!sessionId) {
                alert('Démarrez d\'abord le CLIENT');
                return;
            }
            
            currentSpectatorId = `spectator_${spectatorCustId}_${Date.now()}`;
            
            log(`👁️ SPECTATEUR: Demande stream pour session ${sessionId}`, 'info');
            
            try {
                const response = await fetch('livekite/request_spectator_stream.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        session_id: sessionId,
                        client_id: parseInt(clientId),
                        spectator_id: currentSpectatorId,
                        spectator_cust_id: parseInt(spectatorCustId)
                    })
                });
                
                const data = await response.json();
                if(data.success) {
                    log(`✅ SPECTATEUR: Demande enregistrée (${currentSpectatorId})`, 'success');
                    document.getElementById('spectator-status').innerHTML = `
                        <div style="color: #4ec9b0; margin-top: 10px;">
                            ✅ Demande envoyée<br>
                            Spectator ID: ${currentSpectatorId}<br>
                            <small>Le CLIENT doit détecter cette demande et créer une offre</small>
                        </div>
                    `;
                    document.getElementById('btn-spectator-connect').disabled = false;
                } else {
                    log(`❌ SPECTATEUR: Erreur: ${data.error}`, 'error');
                }
            } catch(e) {
                log(`❌ SPECTATEUR: Exception: ${e.message}`, 'error');
            }
        }
        
        async function simulateSpectatorConnect() {
            if(!currentSpectatorId || !currentSessionId) {
                alert('Demandez d\'abord le stream');
                return;
            }
            
            log(`🔗 SPECTATEUR: Polling pour l'offre...`, 'info');
            
            let attempts = 0;
            const maxAttempts = 10;
            
            const pollOffer = async () => {
                attempts++;
                
                try {
                    const response = await fetch(`livekite/get_spectator_offer.php?spectator_id=${currentSpectatorId}&session_id=${currentSessionId}`);
                    const data = await response.json();
                    
                    if(data.success && data.has_offer && data.offer) {
                        log(`✅ SPECTATEUR: Offre trouvée! (après ${attempts} tentatives)`, 'success');
                        document.getElementById('spectator-status').innerHTML += `
                            <div style="color: #4ec9b0; margin-top: 10px;">
                                ✅ Offre SDP reçue du CLIENT!<br>
                                <pre>${JSON.stringify(data.offer, null, 2).substring(0, 200)}...</pre>
                                <small>Dans le vrai système, WebRTC se connecterait maintenant</small>
                            </div>
                        `;
                    } else if(attempts < maxAttempts) {
                        log(`⏳ SPECTATEUR: Poll #${attempts} - pas d'offre encore`, 'info');
                        setTimeout(pollOffer, 1000);
                    } else {
                        log(`❌ SPECTATEUR: Timeout - aucune offre après ${maxAttempts}s`, 'error');
                    }
                } catch(e) {
                    log(`❌ SPECTATEUR: Erreur poll: ${e.message}`, 'error');
                }
            };
            
            pollOffer();
        }
        
        async function checkTables() {
            log('🗄️ Vérification des tables...', 'info');
            // Utilise diagnostic
            await checkSystem();
        }
        
        async function viewRequests() {
            const sessionId = document.getElementById('client-session-id').value;
            log(`📋 Lecture tbl_spectator_requests pour session ${sessionId}`, 'info');
            
            try {
                const response = await fetch(`livekite/get_spectator_requests.php?session_id=${sessionId}`);
                const data = await response.json();
                
                document.getElementById('tables-status').innerHTML = `
                    <h3>Demandes Spectateurs</h3>
                    <pre>${JSON.stringify(data, null, 2)}</pre>
                `;
                log(`✅ ${data.requests ? data.requests.length : 0} demande(s) trouvée(s)`, 'success');
            } catch(e) {
                log(`❌ Erreur: ${e.message}`, 'error');
            }
        }
        
        async function viewOffers() {
            if(!currentSpectatorId) {
                alert('Aucun spectateur actif');
                return;
            }
            
            const sessionId = document.getElementById('client-session-id').value;
            log(`📦 Lecture tbl_spectator_offers pour ${currentSpectatorId}`, 'info');
            
            try {
                const response = await fetch(`livekite/get_spectator_offer.php?spectator_id=${currentSpectatorId}&session_id=${sessionId}`);
                const data = await response.json();
                
                document.getElementById('tables-status').innerHTML = `
                    <h3>Offres Spectateurs</h3>
                    <pre>${JSON.stringify(data, null, 2)}</pre>
                `;
                log(`✅ Offre: ${data.has_offer ? 'OUI' : 'NON'}`, data.has_offer ? 'success' : 'warning');
            } catch(e) {
                log(`❌ Erreur: ${e.message}`, 'error');
            }
        }
        
        async function clearAllData() {
            if(!confirm('Effacer toutes les données de test?')) return;
            
            log('🗑️ Nettoyage des données...', 'warning');
            // TODO: Créer un endpoint de nettoyage
            alert('Feature à implémenter: créer cleanup_test_data.php');
        }
        
        // Auto-check au chargement
        window.addEventListener('load', () => {
            log('🚀 Page chargée', 'info');
            checkSystem();
        });
    </script>
</body>
</html>