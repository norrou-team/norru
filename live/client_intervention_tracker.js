/**
 * Client: Suivi de la demande d'intervention
 * Poll pour savoir si le fournisseur a accepté/refusé
 */

const ClientInterventionTracker = {
    sessionId: null,
    liveId: null,
    pollInterval: null,
    isWaiting: false,
    
    start(sessionId, liveId) {
        this.sessionId = sessionId;
        this.liveId = liveId;
        this.isWaiting = true;
        
        console.log('📞 Client suivi demande:', { sessionId, liveId });
        
        // Afficher le status widget
        this.createStatusUI();
        
        // Afficher le message d'attente après 3 secondes seulement
        setTimeout(() => {
            if(this.isWaiting) {
                const connectingMsg = document.getElementById('connecting-message');
                if(connectingMsg) {
                    console.log('⏳ Affichage du message d\'attente après 3s');
                    connectingMsg.style.display = 'block';
                }
            }
        }, 3000);
        
        // Commencer le polling
        this.startPolling();
    },
    
    createStatusUI() {
        // Créer un widget montrant le statut
        const widget = document.createElement('div');
        widget.id = 'client-intervention-status';
        widget.innerHTML = `
            <style>
                #client-intervention-status {
                    position: fixed;
                    bottom: 20px;
                    left: 20px;
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    border-radius: 15px;
                    padding: 15px;
                    color: white;
                    z-index: 9998;
                    min-width: 250px;
                    box-shadow: 0 8px 32px rgba(0,0,0,0.3);
                    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                }
                
                .status-title {
                    font-size: 14px;
                    font-weight: bold;
                    margin-bottom: 8px;
                }
                
                .status-message {
                    font-size: 16px;
                    font-weight: 600;
                    margin-bottom: 8px;
                }
                
                .status-timer {
                    font-size: 12px;
                    opacity: 0.8;
                }
                
                .status-actions {
                    display: flex;
                    gap: 8px;
                    margin-top: 12px;
                }
                
                .btn-cancel, .btn-continue {
                    flex: 1;
                    padding: 8px;
                    border: none;
                    border-radius: 6px;
                    font-size: 12px;
                    font-weight: bold;
                    cursor: pointer;
                    transition: all 0.3s;
                }
                
                .btn-cancel {
                    background: rgba(255, 255, 255, 0.2);
                    color: white;
                }
                
                .btn-cancel:hover {
                    background: #ff6b6b;
                }
                
                .btn-continue {
                    background: #10b981;
                    color: white;
                }
                
                .btn-continue:hover {
                    background: #059669;
                }
                
                .spinner {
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
                
                .status-pending { color: #fbbf24; }
                .status-accepted { color: #10b981; }
                .status-refused { color: #ef4444; }
            </style>
            
            <div class="status-title">📞 Demande d'intervention</div>
            <div class="status-message" id="status-message">
                <span class="spinner"></span>En attente...
            </div>
            <div class="status-timer" id="status-timer">⏳ 0s</div>
            <div class="status-actions" id="status-actions"></div>
        `;
        
        document.body.appendChild(widget);
    },
    
    startPolling() {
        // Poller toutes les 1 seconde
        this.pollInterval = setInterval(() => this.checkStatus(), 1000);
        
        // Première vérification immédiate
        this.checkStatus();
    },
    
    async checkStatus() {
        if(!this.isWaiting) return;
        
        try {
            const url = `../livekite/check_intervention_status.php?session_id=${this.sessionId}&live_id=${this.liveId}`;
            console.log('🔍 Polling statut:', url);
            
            const response = await fetch(url);
            const data = await response.json();
            
            console.log('📊 Statut reçu:', data);
            
            if(!data.success) {
                console.error('❌ Erreur vérification:', data.error);
                return;
            }
            
            console.log('📍 Status:', data.status, 'next_action:', data.next_action);
            
            this.updateUI(data);
            
            // Gérer les changements de statut
            if(data.next_action === 'connect') {
                console.log('✅ ACCEPTÉ DÉTECTÉ - Masquage du message');
                this.onAccepted(data.session);
            } else if(data.next_action === 'cancel' || data.next_action === 'end') {
                this.onRefused(data);
            }
            
        } catch(error) {
            console.error('❌ Erreur polling:', error);
        }
    },
    
    updateUI(data) {
        const message = document.getElementById('status-message');
        const timer = document.getElementById('status-timer');
        const actions = document.getElementById('status-actions');
        
        // MASQUER LE MESSAGE D'ATTENTE QUAND STATUS EST ACTIVE
        if(data.status === 'active') {
            const connectingMsg = document.getElementById('connecting-message');
            if (connectingMsg) {
                console.log('✅ Masquage forcé du message d\'attente (status=active)');
                connectingMsg.style.display = 'none !important';
                connectingMsg.style.visibility = 'hidden';
                connectingMsg.style.opacity = '0';
                connectingMsg.style.pointerEvents = 'none';
                
                // Forcer le masquage avec une classe CSS
                connectingMsg.classList.add('hidden');
            }
        }
        
        // Mettre à jour le message
        if(data.status === 'pending') {
            message.innerHTML = `<span class="spinner"></span><span class="status-pending">⏳ ${data.message}</span>`;
        } else if(data.status === 'active') {
            message.innerHTML = `<span class="status-accepted">✅ ${data.message}</span>`;
        } else if(data.status === 'refused') {
            message.innerHTML = `<span class="status-refused">❌ ${data.message}</span>`;
        }
        
        // Mettre à jour le timer
        timer.textContent = `⏳ ${data.waiting_seconds}s d'attente`;
        
        // Afficher les actions selon le statut
        if(data.status === 'pending') {
            actions.innerHTML = `
                <button class="btn-cancel" onclick="ClientInterventionTracker.cancel()">❌ Annuler</button>
                <button class="btn-continue" onclick="ClientInterventionTracker.continueWaiting()">⏳ Patienter</button>
            `;
        } else if(data.status === 'refused') {
            actions.innerHTML = `
                <button class="btn-cancel" onclick="ClientInterventionTracker.close()">Fermer</button>
            `;
        } else if(data.status === 'active') {
            actions.innerHTML = `
                <button class="btn-continue" onclick="ClientInterventionTracker.startConnection()">🎬 Commencer</button>
            `;
        }
    },
    
    onAccepted(session) {
        console.log('✅ Intervention acceptée!', session);
        this.isWaiting = false;
        
        // MASQUER LE MESSAGE D'ATTENTE
        const connectingMsg = document.getElementById('connecting-message');
        if (connectingMsg) {
            console.log('✅ Masquage du message d\'attente');
            connectingMsg.style.display = 'none';
        }
        
        if(typeof showToast === 'function') {
            showToast('success', '✅ Intervention acceptée! Démarrage caméra...');
        }
        
        // Rester sur le status pour que l'utilisateur clique sur "Commencer"
    },
    
    onRefused(data) {
        console.log('❌ Intervention refusée ou annulée');
        this.isWaiting = false;
        
        if(typeof showToast === 'function') {
            showToast('error', data.message);
        }
    },
    
    async cancel() {
        if(!confirm('Êtes-vous sûr de vouloir annuler votre demande?')) {
            return;
        }
        
        try {
            const formData = new URLSearchParams();
            formData.append('session_id', this.sessionId);
            formData.append('live_id', this.liveId);
            formData.append('client_id', typeof CURRENT_CUST_ID !== 'undefined' ? CURRENT_CUST_ID : '');
            
            const response = await fetch('../livekite/cancel_intervention.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if(!data.success) {
                alert('❌ Erreur: ' + data.error);
                return;
            }
            
            this.close();
            
        } catch(error) {
            console.error('❌ Erreur annulation:', error);
            alert('❌ Erreur: ' + error.message);
        }
    },
    
    continueWaiting() {
        console.log('⏳ Continuation attente...');
        // Rien à faire, le polling continue
    },
    
    async startConnection() {
        console.log('🎬 Démarrage connexion...', { sessionId: this.sessionId, liveId: this.liveId });
        this.isWaiting = false;
        
        // ⭐ CRUCIAL: Démarrer le polling des commandes IMMÉDIATEMENT
        // C'est la partie qui était manquante!
        console.log('👂 ACTIVATION POLLING COMMANDES:', { session: this.sessionId, live: this.liveId });
        if(typeof ClientCommandHandler !== 'undefined' && typeof ClientCommandHandler.start === 'function') {
            try {
                ClientCommandHandler.start(this.sessionId, this.liveId);
                console.log('✅ Polling commandes démarré!');
            } catch(error) {
                console.error('❌ Erreur démarrage polling:', error);
            }
        } else {
            console.warn('⚠️ ClientCommandHandler non disponible');
        }
        
        // Passer la session_id existante pour éviter de créer une nouvelle session
        if(typeof clientStartWebRTCWithExistingSession === 'function') {
            try {
                // Démarrer la connexion WebRTC avec la session existante
                await clientStartWebRTCWithExistingSession(this.liveId, CURRENT_CUST_ID, this.sessionId);
            } catch(error) {
                console.error('❌ Erreur démarrage:', error);
            }
        } else {
            console.warn('⚠️ clientStartWebRTCWithExistingSession non trouvée');
        }
    },
    
    close() {
        this.stop();
        const widget = document.getElementById('client-intervention-status');
        if(widget) {
            widget.remove();
        }
    },
    
    stop() {
        this.isWaiting = false;
        if(this.pollInterval) {
            clearInterval(this.pollInterval);
            this.pollInterval = null;
        }
    }
};
