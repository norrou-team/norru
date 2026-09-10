/**
 * Gestion des demandes d'intervention pour le FOURNISSEUR
 * Affiche les demandes en attente et permet d'accepter/refuser
 */

const ProviderInterventionManager = {
    liveId: null,
    providerId: null,
    pollInterval: null,
    pendingRequests: [],
    errorCount: 0,
    

    eventPollInterval: null,

    init(liveId, providerId) {
        this.liveId = liveId;
        this.providerId = providerId;
        
        console.log('🔔 Initialisation gestionnaire demandes:', { liveId, providerId });
        
        // Créer l'UI pour les demandes
        this.createRequestsUI();
        
        // Commencer à poller les demandes
        this.startPolling();

        // Commencer à poller les événements de fin d'intervention
        this.startEventPolling();
    },

    startEventPolling() {
        // ⚠️ DÉSACTIVÉ: Polling automatique qui causait des déconnexions intempestives
        // La fin d'intervention doit être déclenchée uniquement par une action explicite
        // this.eventPollInterval = setInterval(() => this.checkEndEvents(), 2000);
        // this.checkEndEvents();
        console.log('⚠️ Polling automatique de fin désactivé - Fin uniquement sur action explicite');
    },

    async checkEndEvents() {
        try {
            const url = `../livekite/get_live_events.php?live_id=${this.liveId}&provider_id=${this.providerId}`;
            const response = await fetch(url);
            const text = await response.text();
            let data;
            try {
                data = JSON.parse(text);
            } catch(e) {
                console.error('❌ JSON parse error (events):', e);
                return;
            }
            if(!data.success || !data.events) return;
            // Chercher un événement de fin d'intervention
            const found = data.events.find(ev => ev.event_action === 'intervention_end' || ev.event_action === 'intervention_ended');
            if(found) {
                console.log('%c⚠️ FIN INTERVENTION DÉTECTÉE (Provider) - NETTOYAGE TOTAL', 'background: #f00; color: #fff; font-size: 20px; font-weight: bold;');
                
                // SUPPRIMER IMMÉDIATEMENT TOUS LES TOASTS ET MESSAGES
                try {
                    document.querySelectorAll('[class*="toast"], [id*="toast"], [class*="status"], [id*="status-message"], .bubble').forEach(el => {
                        el.remove();
                    });
                } catch(e) {
                    console.error('Erreur suppression toasts:', e);
                }
                
                // Nettoyage total UI vidéo côté fournisseur
                if(typeof window.fullLiveCleanup === 'function') window.fullLiveCleanup();
                
                clearInterval(this.eventPollInterval);
            }
        } catch(e) {
            console.error('❌ Erreur polling événements:', e);
        }
    },
    
    createRequestsUI() {
        // Créer un panneau en haut à droite pour les demandes
        const panel = document.createElement('div');
        panel.id = 'provider-requests-panel';
        panel.innerHTML = `
            <style>
                #provider-requests-panel {
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    border-radius: 15px;
                    padding: 15px;
                    box-shadow: 0 8px 32px rgba(0,0,0,0.3);
                    z-index: 9999;
                    max-width: 380px;
                    color: white;
                    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                }
                
                .requests-header {
                    font-size: 16px;
                    font-weight: bold;
                    margin-bottom: 12px;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                }
                
                .request-badge {
                    background: #ff6b6b;
                    color: white;
                    padding: 2px 8px;
                    border-radius: 20px;
                    font-size: 12px;
                    font-weight: bold;
                }
                
                .requests-list {
                    max-height: 500px;
                    overflow-y: auto;
                }
                
                .request-item {
                    background: rgba(255, 255, 255, 0.1);
                    backdrop-filter: blur(10px);
                    border-radius: 10px;
                    padding: 12px;
                    margin-bottom: 10px;
                    border-left: 4px solid #10b981;
                    animation: slideIn 0.3s ease-out;
                }
                
                @keyframes slideIn {
                    from { transform: translateX(20px); opacity: 0; }
                    to { transform: translateX(0); opacity: 1; }
                }
                
                .request-client {
                    display: flex;
                    align-items: center;
                    margin-bottom: 8px;
                }
                
                .request-avatar {
                    width: 32px;
                    height: 32px;
                    border-radius: 50%;
                    object-fit: cover;
                    margin-right: 10px;
                    background: rgba(255, 255, 255, 0.2);
                    flex-shrink: 0;
                }
                
                .request-info {
                    flex: 1;
                    min-width: 0;
                }
                
                .request-name {
                    font-weight: bold;
                    font-size: 14px;
                    white-space: nowrap;
                    overflow: hidden;
                    text-overflow: ellipsis;
                }
                
                .request-waiting {
                    font-size: 12px;
                    opacity: 0.8;
                    margin-top: 2px;
                }
                
                .request-actions {
                    display: flex;
                    gap: 8px;
                    margin-top: 8px;
                }
                
                .btn-accept, .btn-refuse {
                    flex: 1;
                    padding: 8px;
                    border: none;
                    border-radius: 6px;
                    font-size: 12px;
                    font-weight: bold;
                    cursor: pointer;
                    transition: all 0.3s;
                }
                
                .btn-accept {
                    background: #10b981;
                    color: white;
                }
                
                .btn-accept:hover:not(:disabled) {
                    background: #059669;
                    transform: scale(1.05);
                }
                
                .btn-accept:disabled {
                    background: #6b7280;
                    cursor: not-allowed;
                    opacity: 0.6;
                }
                
                .btn-refuse {
                    background: rgba(255, 255, 255, 0.2);
                    color: white;
                }
                
                .btn-refuse:hover:not(:disabled) {
                    background: #ff6b6b;
                    transform: scale(1.05);
                }
                
                .btn-refuse:disabled {
                    background: #6b7280;
                    cursor: not-allowed;
                    opacity: 0.6;
                }
                
                .no-requests {
                    text-align: center;
                    opacity: 0.7;
                    padding: 20px;
                    font-size: 14px;
                }
                
                .loading-indicator {
                    display: inline-block;
                    width: 12px;
                    height: 12px;
                    border: 2px solid rgba(255,255,255,0.3);
                    border-radius: 50%;
                    border-top-color: white;
                    animation: spin 0.8s linear infinite;
                    margin-right: 8px;
                }
                
                @keyframes spin {
                    to { transform: rotate(360deg); }
                }
                
                .error-message {
                    background: rgba(239, 68, 68, 0.2);
                    border-left: 4px solid #ef4444;
                    padding: 10px;
                    border-radius: 5px;
                    font-size: 12px;
                    margin-bottom: 10px;
                    display: none;
                }
                
                .debug-info {
                    font-size: 11px;
                    opacity: 0.6;
                    padding: 8px;
                    background: rgba(0,0,0,0.2);
                    border-radius: 5px;
                    margin-top: 10px;
                    font-family: monospace;
                }
            </style>
            
            <div class="requests-header">
                <span>📞 Demandes</span>
                <span class="request-badge" id="request-count">0</span>
            </div>
            <div class="error-message" id="error-message"></div>
            <div class="requests-list" id="requests-container">
                <div class="no-requests"><span class="loading-indicator"></span>Chargement...</div>
            </div>
            <div class="debug-info" id="debug-info">
                Live: <span id="debug-live">-</span> | Provider: <span id="debug-provider">-</span>
            </div>
        `;
        
        document.body.appendChild(panel);
        
        // Remplir les infos de debug
        document.getElementById('debug-live').textContent = this.liveId;
        document.getElementById('debug-provider').textContent = this.providerId;
    },
    
    startPolling() {
        // Poller toutes les 2 secondes
        this.pollInterval = setInterval(() => this.checkRequests(), 2000);
        
        // Première vérification immédiate
        this.checkRequests();
    },
    
    async checkRequests() {
        try {
            console.log('🔍 Poll demandes...', { live: this.liveId, provider: this.providerId });
            
            const url = `../livekite/get_intervention_requests.php?live_id=${this.liveId}&provider_id=${this.providerId}`;
            const response = await fetch(url);
            const text = await response.text();
            
            console.log('📥 Réponse brute:', text.substring(0, 200));
            
            let data;
            try {
                data = JSON.parse(text);
            } catch(e) {
                console.error('❌ JSON parse error:', e);
                console.error('Response:', text);
                throw new Error('Invalid JSON: ' + text.substring(0, 100));
            }
            
            if(!data.success) {
                console.error('❌ Erreur API:', data.error);
                this.showError('Erreur: ' + data.error);
                this.errorCount++;
                return;
            }
            
            this.errorCount = 0;
            
            const requests = data.pending_requests || [];
            console.log('✅ Demandes reçues:', requests.length);
            
            // Mettre à jour le badge
            const badge = document.getElementById('request-count');
            badge.textContent = requests.length;
            badge.style.opacity = requests.length > 0 ? '1' : '0.5';
            
            // Afficher les demandes
            this.displayRequests(requests);
            
        } catch(error) {
            console.error('❌ Erreur polling:', error);
            this.errorCount++;
            
            if(this.errorCount > 3) {
                this.showError('Erreur connexion (essais: ' + this.errorCount + ')');
            }
        }
    },
    
    showError(message) {
        const errorDiv = document.getElementById('error-message');
        errorDiv.textContent = '⚠️ ' + message;
        errorDiv.style.display = 'block';
        
        setTimeout(() => {
            errorDiv.style.display = 'none';
        }, 5000);
    },
    
    displayRequests(requests) {
        const container = document.getElementById('requests-container');
        
        if(requests.length === 0) {
            container.innerHTML = '<div class="no-requests">Aucune demande en attente</div>';
            return;
        }
        
        container.innerHTML = requests.map((req, idx) => {
            const clientName = req.client_name || 'Client #' + req.client_id;
            const avatar = req.client_photo ? 
                `<img src="${req.client_photo}" alt="${clientName}" class="request-avatar">` :
                `<div class="request-avatar" style="display:flex;align-items:center;justify-content:center;font-size:16px;background:rgba(255,255,255,0.3);">👤</div>`;
            
            return `
                <div class="request-item">
                    <div class="request-client">
                        ${avatar}
                        <div class="request-info">
                            <div class="request-name">${clientName}</div>
                            <div class="request-waiting">⏳ ${req.waiting_seconds}s d'attente</div>
                            <div style="font-size:11px;opacity:0.6;">Session: ${req.session_id}</div>
                        </div>
                    </div>
                    <div class="request-actions">
                        <button class="btn-accept" onclick="ProviderInterventionManager.acceptRequest(${req.session_id})">
                            ✅ Accepter
                        </button>
                        <button class="btn-refuse" onclick="ProviderInterventionManager.refuseRequest(${req.session_id})">
                            ❌ Refuser
                        </button>
                    </div>
                </div>
            `;
        }).join('');
    },
    
    async acceptRequest(sessionId) {
        console.log('✅ Acceptation demande:', sessionId);
        
        // Désactiver les boutons
        const buttons = document.querySelectorAll('.btn-accept, .btn-refuse');
        buttons.forEach(btn => btn.disabled = true);
        
        try {
            const formData = new URLSearchParams();
            formData.append('action', 'accept');
            formData.append('session_id', sessionId);
            formData.append('provider_id', this.providerId);
            formData.append('live_id', this.liveId);
            
            console.log('📤 Envoi acceptation...', { sessionId, provider: this.providerId, live: this.liveId });
            
            const response = await fetch('../livekite/handle_intervention.php', {
                method: 'POST',
                body: formData
            });
            
            const text = await response.text();
            console.log('📥 Réponse:', text.substring(0, 200));
            
            let data;
            try {
                data = JSON.parse(text);
            } catch(e) {
                console.error('❌ JSON parse error:', e);
                throw new Error('Invalid JSON response');
            }
            
            if(!data.success) {
                alert('❌ Erreur: ' + data.error);
                buttons.forEach(btn => btn.disabled = false);
                return;
            }
            
            console.log('✅ Intervention acceptée!', data);
            
            // Afficher une notification
            if(typeof showToast === 'function') {
                showToast('success', '✅ Intervention acceptée! Connexion caméra...');
            }
            
            // Démarrer la connexion WebRTC
            if(typeof providerAcceptAndConnect === 'function') {
                console.log('🎬 Démarrage WebRTC...');
                await providerAcceptAndConnect(this.liveId, sessionId, this.providerId);
            } else {
                console.error('❌ Fonction providerAcceptAndConnect non disponible');
                alert('❌ Erreur: Fonction WebRTC non chargée');
            }
            
            // Actualiser la liste
            this.checkRequests();
            
        } catch(error) {
            console.error('❌ Erreur acceptation:', error);
            alert('❌ Erreur: ' + error.message);
        } finally {
            buttons.forEach(btn => btn.disabled = false);
        }
    },
    
    async refuseRequest(sessionId) {
        if(!confirm('Êtes-vous sûr de refuser cette demande?')) {
            return;
        }
        
        console.log('❌ Refus demande:', sessionId);
        
        // Désactiver les boutons
        const buttons = document.querySelectorAll('.btn-accept, .btn-refuse');
        buttons.forEach(btn => btn.disabled = true);
        
        try {
            const formData = new URLSearchParams();
            formData.append('action', 'refuse');
            formData.append('session_id', sessionId);
            formData.append('provider_id', this.providerId);
            formData.append('live_id', this.liveId);
            
            const response = await fetch('../livekite/handle_intervention.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if(!data.success) {
                alert('❌ Erreur: ' + data.error);
                return;
            }
            
            console.log('❌ Intervention refusée', data);
            
            if(typeof showToast === 'function') {
                showToast('info', '❌ Demande refusée');
            }
            
            // Actualiser la liste
            this.checkRequests();
            
        } catch(error) {
            console.error('❌ Erreur refus:', error);
            alert('❌ Erreur: ' + error.message);
        } finally {
            buttons.forEach(btn => btn.disabled = false);
        }
    },
    
    stop() {
        if(this.pollInterval) {
            clearInterval(this.pollInterval);
            this.pollInterval = null;
        }
        if(this.eventPollInterval) {
            clearInterval(this.eventPollInterval);
            this.eventPollInterval = null;
        }
    }
};
