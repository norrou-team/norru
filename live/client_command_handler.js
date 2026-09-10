/**
 * SYSTÈME DE COMMANDES CLIENT
 * Le client reçoit et exécute les commandes du fournisseur
 */

class ClientCommandHandler {
    constructor() {
        this.sessionId = null;
        this.liveId = null;
        this.pollInterval = null;
        this.cameraEnabled = true;
        this.micEnabled = true;
    }

    /**
     * Démarrer le polling des commandes
     */
    start(sessionId, liveId) {
        this.sessionId = sessionId;
        this.liveId = liveId;

        console.log('👂 ClientCommandHandler démarré', { sessionId, liveId });

        // ⭐ AFFICHER le bouton "Terminer mon intervention"
        try {
            const cbtn = document.getElementById('client-end-intervention-btn');
            if(cbtn) {
                cbtn.style.display = 'inline-flex';
                console.log('✅ Bouton "Terminer mon intervention" rendu visible');
            }
        } catch(e) {
            console.warn('⚠️ Erreur affichage bouton:', e);
        }

        // Commencer le polling chaque 500ms
        this.pollInterval = setInterval(() => this.checkCommands(), 500);
        
        // Premier check immédiat
        console.log('🔍 Premier check immédiat...');
        this.checkCommands();
    }

    /**
     * Vérifier les commandes du fournisseur
     */
    async checkCommands() {
        if(!this.sessionId || !this.liveId) return;

        try {
            const url = `../livekite/get_client_commands.php?session_id=${this.sessionId}&live_id=${this.liveId}`;
            const response = await fetch(url);
            const data = await response.json();

            if(!data.success) {
                console.warn('⚠️ Polling échoué:', data.error);
                return;
            }

            if(!data.commands || data.commands.length === 0) {
                // Pas de log ici pour éviter le spam de console
                return;
            }

            console.log('✅ Commandes reçues:', data.commands.length, data.commands);

            // Traiter les commandes
            data.commands.forEach((cmd, index) => {
                // ⭐ La commande peut être dans:
                // 1. cmd.command (direct)
                // 2. cmd.event_data (JSON string)
                // 3. cmd.event_action (fallback)
                
                let command = cmd.command;
                
                // Si command est vide, chercher dans event_data
                if(!command && cmd.event_data) {
                    try {
                        const eventData = typeof cmd.event_data === 'string' 
                            ? JSON.parse(cmd.event_data) 
                            : cmd.event_data;
                        command = eventData.command;
                    } catch(e) {
                        console.warn('⚠️ Erreur parsing event_data:', e);
                    }
                }
                
                // Fallback final
                if(!command) {
                    command = cmd.event_action;
                }
                
                console.log('📨 Exécution commande:', command);
                this.executeCommand(command);
            });

        } catch(e) {
            console.warn('⚠️ Erreur polling commandes:', e.message);
        }
    }

    /**
     * Exécuter une commande
     */
    executeCommand(command) {
        switch(command) {
            case 'camera_off':
                this.disableCamera();
                break;
            case 'camera_on':
                this.enableCamera();
                break;
            case 'mic_off':
                this.disableMic();
                break;
            case 'mic_on':
                this.enableMic();
                break;
            case 'intervention_end':
                this.endIntervention();
                break;
            default:
                console.warn('⚠️ Commande inconnue:', command);
        }
    }

    /**
     * Désactiver la caméra
     */
    disableCamera() {
        if(this.cameraEnabled) {
            console.log('📹 Désactivation caméra par fournisseur');
            this.cameraEnabled = false;

            // Arrêter les tracks vidéo
            if(window.LiveVideoSystem && window.LiveVideoSystem.localStream) {
                window.LiveVideoSystem.localStream.getVideoTracks().forEach(track => {
                    track.enabled = false;
                });
            }

            // Feedback visuel
            if(typeof showToast === 'function') {
                showToast('warning', '📹❌ Fournisseur a désactivé votre caméra');
            }

            // Ajouter indicateur visuel
            this.addCameraDisabledIndicator();
        }
    }

    /**
     * Réactiver la caméra
     */
    enableCamera() {
        if(!this.cameraEnabled) {
            console.log('📹 Réactivation caméra');
            this.cameraEnabled = true;

            // Réactiver les tracks vidéo
            if(window.LiveVideoSystem && window.LiveVideoSystem.localStream) {
                window.LiveVideoSystem.localStream.getVideoTracks().forEach(track => {
                    track.enabled = true;
                });
            }

            if(typeof showToast === 'function') {
                showToast('success', '📹 Caméra réactivée');
            }

            this.removeCameraDisabledIndicator();
        }
    }

    /**
     * Désactiver le micro
     */
    disableMic() {
        if(this.micEnabled) {
            console.log('🎤 Désactivation micro par fournisseur');
            this.micEnabled = false;

            // Arrêter les tracks audio
            if(window.LiveVideoSystem && window.LiveVideoSystem.localStream) {
                window.LiveVideoSystem.localStream.getAudioTracks().forEach(track => {
                    track.enabled = false;
                });
            }

            if(typeof showToast === 'function') {
                showToast('warning', '🎤❌ Fournisseur a désactivé votre micro');
            }

            this.addMicDisabledIndicator();
        }
    }

    /**
     * Réactiver le micro
     */
    enableMic() {
        if(!this.micEnabled) {
            console.log('🎤 Réactivation micro');
            this.micEnabled = true;

            // Réactiver les tracks audio
            if(window.LiveVideoSystem && window.LiveVideoSystem.localStream) {
                window.LiveVideoSystem.localStream.getAudioTracks().forEach(track => {
                    track.enabled = true;
                });
            }

            if(typeof showToast === 'function') {
                showToast('success', '🎤 Micro réactivé');
            }

            this.removeMicDisabledIndicator();
        }
    }

    /**
     * Terminer l'intervention
     */
    async endIntervention() {
        console.log('%c📞 INTERVENTION TERMINÉE - Nettoyage total immédiat', 'background: #f00; color: #fff; font-size: 18px; font-weight: bold;');
        
        // SUPPRIMER IMMÉDIATEMENT TOUS LES TOASTS ET MESSAGES DE STATUT
        try {
            document.querySelectorAll('[class*="toast"], [id*="toast"], [class*="status"], [id*="status-message"], .bubble').forEach(el => {
                el.remove();
            });
        } catch(e) {
            console.error('Erreur suppression toasts:', e);
        }
        
        // Nettoyage universel instantané côté client
        if(typeof window.fullLiveCleanup === 'function') window.fullLiveCleanup();
        
        this.stop();
    }

    /**
     * Ajouter un badge "Caméra désactivée"
     */
    addCameraDisabledIndicator() {
        if(!document.getElementById('camera-disabled-indicator')) {
            const indicator = document.createElement('div');
            indicator.id = 'camera-disabled-indicator';
            indicator.innerHTML = '📹❌ Caméra désactivée par le fournisseur';
            indicator.style.cssText = `
                position: fixed;
                top: 20px;
                left: 50%;
                transform: translateX(-50%);
                background: rgba(239, 68, 68, 0.9);
                color: #fff;
                padding: 12px 20px;
                border-radius: 8px;
                font-weight: 600;
                z-index: 999999;
                animation: slideDown 0.3s ease;
            `;
            document.body.appendChild(indicator);
        }
    }

    /**
     * Enlever le badge "Caméra désactivée"
     */
    removeCameraDisabledIndicator() {
        const indicator = document.getElementById('camera-disabled-indicator');
        if(indicator) indicator.remove();
    }

    /**
     * Ajouter un badge "Micro désactivé"
     */
    addMicDisabledIndicator() {
        if(!document.getElementById('mic-disabled-indicator')) {
            const indicator = document.createElement('div');
            indicator.id = 'mic-disabled-indicator';
            indicator.innerHTML = '🎤❌ Micro désactivé par le fournisseur';
            indicator.style.cssText = `
                position: fixed;
                top: 70px;
                left: 50%;
                transform: translateX(-50%);
                background: rgba(239, 68, 68, 0.9);
                color: #fff;
                padding: 12px 20px;
                border-radius: 8px;
                font-weight: 600;
                z-index: 999999;
                animation: slideDown 0.3s ease;
            `;
            document.body.appendChild(indicator);
        }
    }

    /**
     * Enlever le badge "Micro désactivé"
     */
    removeMicDisabledIndicator() {
        const indicator = document.getElementById('mic-disabled-indicator');
        if(indicator) indicator.remove();
    }

    /**
     * Arrêter le polling
     */
    stop() {
        if(this.pollInterval) {
            clearInterval(this.pollInterval);
            console.log('👂 ClientCommandHandler stoppé');
        }
    }
}

// Instance globale
window.ClientCommandHandler = new ClientCommandHandler();

// Ajouter styles CSS
if(!document.getElementById('client-command-styles')) {
    const style = document.createElement('style');
    style.id = 'client-command-styles';
    style.textContent = `
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateX(-50%) translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(-50%) translateY(0);
            }
        }
    `;
    document.head.appendChild(style);
}
