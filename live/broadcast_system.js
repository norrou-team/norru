/**
 * SYSTÈME BROADCASTING PROFESSIONNEL - YouTube Live / TikTok Live
 * Interface hyper puissante avec synchronisation en temps réel
 */

class ProfessionalBroadcastSystem {
    constructor() {
        this.liveId = null;
        this.sessionId = null;
        this.providerId = null;
        this.clientStream = null;
        this.isActive = false;
        this.viewers = new Set();
        
        // État des contrôles
        this.cameraEnabled = true;   // Assume caméra ON au départ
        this.micEnabled = true;      // Assume micro ON au départ
    }

    /**
     * INITIALISER LE SYSTÈME DE BROADCASTING
     */
    async init(liveId, sessionId, providerId) {
        this.liveId = liveId;
        this.sessionId = sessionId;
        this.providerId = providerId;

        console.log('🎬 Initialisation du système de broadcasting professionnel', {
            liveId: this.liveId,
            sessionId: this.sessionId,
            providerId: this.providerId
        });

        // Créer les interfaces pour tous les rôles
        this.createBroadcastOverlay();
        this.setupRealtimeSync();
    }

    /**
     * CRÉER UN OVERLAY DE BROADCASTING PROFESSIONNEL
     */
    createBroadcastOverlay() {
        // Vérifier s'il existe déjà
        if (document.getElementById('broadcast-system-overlay')) {
            return;
        }

        const overlay = document.createElement('div');
        overlay.id = 'broadcast-system-overlay';
        overlay.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.1);
            z-index: 999990;
            display: none;
            pointer-events: none;
        `;

        // Conteneur PiP principal (YouTube-like)
        const pipContainer = document.createElement('div');
        pipContainer.id = 'pip-container-main';
        pipContainer.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 320px;
            height: 420px;
            background: #000;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 12px 48px rgba(0,0,0,0.8);
            border: 3px solid rgba(255,255,255,0.15);
            z-index: 999991;
            display: none;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            backdrop-filter: blur(20px);
        `;

        // Vidéo du client
        const video = document.createElement('video');
        video.id = 'intervention-video-main';
        video.autoplay = true;
        video.playsInline = true;
        video.muted = false;
        video.style.cssText = `
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        `;
        pipContainer.appendChild(video);

        // Header avec infos
        const header = document.createElement('div');
        header.style.cssText = `
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            padding: 12px;
            background: linear-gradient(180deg, rgba(0,0,0,0.8) 0%, transparent 100%);
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 10;
        `;

        // Badge LIVE
        const liveBadge = document.createElement('div');
        liveBadge.style.cssText = `
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(239, 68, 68, 0.9);
            color: #fff;
            padding: 8px 12px;
            border-radius: 12px;
            font-weight: 800;
            font-size: 12px;
            backdrop-filter: blur(10px);
        `;
        liveBadge.innerHTML = '<span style="display:inline-block;width:8px;height:8px;background:#fff;border-radius:50%;animation:pulse 1s infinite;"></span>LIVE';
        header.appendChild(liveBadge);

        // Compteur de spectateurs
        const viewerCount = document.createElement('div');
        viewerCount.id = 'viewer-count-badge';
        viewerCount.style.cssText = `
            background: rgba(0,0,0,0.6);
            color: #fff;
            padding: 6px 10px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: 600;
            backdrop-filter: blur(10px);
        `;
        viewerCount.textContent = '👁️ 0';
        header.appendChild(viewerCount);

        pipContainer.appendChild(header);

        // Footer avec infos du client
        const footer = document.createElement('div');
        footer.style.cssText = `
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 12px;
            background: linear-gradient(0deg, rgba(0,0,0,0.9) 0%, transparent 100%);
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 10;
        `;

        // Avatar client
        const avatar = document.createElement('img');
        avatar.id = 'intervention-client-avatar';
        avatar.style.cssText = `
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: 2px solid rgba(255,255,255,0.3);
            object-fit: cover;
        `;
        footer.appendChild(avatar);

        // Nom et statut
        const info = document.createElement('div');
        info.id = 'intervention-client-info';
        info.style.cssText = `
            flex: 1;
            min-width: 0;
        `;
        info.innerHTML = `
            <div style="color:#fff;font-weight:700;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" id="intervention-client-name">Client Intervenant</div>
            <div style="color:#aaa;font-size:11px;white-space:nowrap;" id="intervention-client-status">En direct</div>
        `;
        footer.appendChild(info);

        // Bouton full screen
        const fsBtn = document.createElement('button');
        fsBtn.innerHTML = '⛶';
        fsBtn.style.cssText = `
            background: rgba(255,255,255,0.1);
            color: #fff;
            border: none;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.2s;
            backdrop-filter: blur(10px);
        `;
        fsBtn.onmouseover = () => fsBtn.style.background = 'rgba(255,255,255,0.2)';
        fsBtn.onmouseout = () => fsBtn.style.background = 'rgba(255,255,255,0.1)';
        fsBtn.onclick = () => this.openFullscreen(video);
        footer.appendChild(fsBtn);

        pipContainer.appendChild(footer);

        // Boutons de contrôle (bas-gauche pour fournisseur)
        const controls = document.createElement('div');
        controls.id = 'broadcast-controls';
        controls.style.cssText = `
            position: fixed;
            bottom: 30px;
            left: 30px;
            display: flex;
            gap: 12px;
            z-index: 999991;
            flex-wrap: wrap;
            width: 200px;
        `;

        // Bouton caméra client (ON/OFF)
        const cameraBtn = document.createElement('button');
        cameraBtn.id = 'control-camera-btn';
        cameraBtn.innerHTML = '📹';
        cameraBtn.title = 'Caméra client (ON/OFF)';
        cameraBtn.style.cssText = `
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: rgba(16, 185, 129, 0.8);
            color: #fff;
            border: none;
            cursor: pointer;
            font-size: 18px;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
            transition: all 0.2s;
            font-weight: bold;
        `;
        cameraBtn.onmouseover = () => cameraBtn.style.transform = 'scale(1.1)';
        cameraBtn.onmouseout = () => cameraBtn.style.transform = 'scale(1)';
        // Sauvegarder 'this' pour utilisation dans le handler
        const broadcastSystem = this;
        // Toggle caméra: si ON envoyer OFF, si OFF envoyer ON
        cameraBtn.onclick = () => {
            const command = broadcastSystem.cameraEnabled ? 'camera_off' : 'camera_on';
            broadcastSystem.sendClientCommand(command);
        };
        controls.appendChild(cameraBtn);

        // Bouton micro client (ON/OFF)
        const micBtn = document.createElement('button');
        micBtn.id = 'control-mic-btn';
        micBtn.innerHTML = '🎤';
        micBtn.title = 'Micro client (ON/OFF)';
        micBtn.style.cssText = `
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: rgba(59, 130, 246, 0.8);
            color: #fff;
            border: none;
            cursor: pointer;
            font-size: 18px;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
            transition: all 0.2s;
            font-weight: bold;
        `;
        micBtn.onmouseover = () => micBtn.style.transform = 'scale(1.1)';
        micBtn.onmouseout = () => micBtn.style.transform = 'scale(1)';
        // Toggle micro: si ON envoyer OFF, si OFF envoyer ON
        micBtn.onclick = () => {
            const command = broadcastSystem.micEnabled ? 'mic_off' : 'mic_on';
            broadcastSystem.sendClientCommand(command);
        };
        controls.appendChild(micBtn);

        // Bouton terminer intervention
        const endBtn = document.createElement('button');
        endBtn.innerHTML = '📞';
        endBtn.title = 'Terminer intervention';
        endBtn.style.cssText = `
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: #ef4444;
            color: #fff;
            border: none;
            cursor: pointer;
            font-size: 20px;
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
            transition: all 0.2s;
            font-weight: bold;
        `;
        endBtn.onmouseover = () => endBtn.style.transform = 'scale(1.1)';
        endBtn.onmouseout = () => endBtn.style.transform = 'scale(1)';
        endBtn.onclick = () => broadcastSystem.endIntervention();
        controls.appendChild(endBtn);

        document.body.appendChild(overlay);
        document.body.appendChild(pipContainer);
        document.body.appendChild(controls);

        this.pipContainer = pipContainer;
        this.controls = controls;
        this.video = video;
        this.cameraBtn = cameraBtn;
        this.micBtn = micBtn;

        // Ajouter styles d'animation
        this.addAnimationStyles();
    }

    /**
     * AFFICHER LE SYSTEM DE BROADCASTING
     */
    show() {
        if (this.pipContainer) {
            this.pipContainer.style.display = 'block';
            this.controls.style.display = 'flex';
            this.isActive = true;
            
            // Animation d'entrée
            setTimeout(() => {
                this.pipContainer.style.transform = 'scale(1)';
                this.pipContainer.style.opacity = '1';
            }, 10);

            // Diffuser aux spectateurs
            this.broadcastToViewers('intervention-started');
        }
    }

    /**
     * MASQUER LE SYSTEM
     */
    hide() {
        if (this.pipContainer) {
            this.pipContainer.style.display = 'none';
            this.controls.style.display = 'none';
            this.isActive = false;
        }
    }

    /**
     * ATTACHER LE STREAM DU CLIENT
     */
    setClientStream(stream) {
        if (!this.pipContainer) {
            this.createBroadcastOverlay();
        }

        this.clientStream = stream;
        this.video.srcObject = stream;
        this.show();

        console.log('✅ Stream du client attaché au PiP professionnel');
    }

    /**
     * METTRE À JOUR LES INFOS DU CLIENT
     */
    updateClientInfo(name, photo) {
        const nameEl = document.getElementById('intervention-client-name');
        const avatarEl = document.getElementById('intervention-client-avatar');

        if (nameEl) nameEl.textContent = name || 'Client Intervenant';
        if (avatarEl && photo) avatarEl.src = photo;
    }

    /**
     * METTRE À JOUR LE COMPTEUR DE SPECTATEURS
     */
    updateViewerCount(count) {
        const badge = document.getElementById('viewer-count-badge');
        if (badge) {
            badge.textContent = `👁️ ${Math.max(0, count)}`;
        }
    }

    /**
     * PLEIN ÉCRAN
     */
    openFullscreen(elem) {
        if (elem.requestFullscreen) {
            elem.requestFullscreen();
        } else if (elem.webkitRequestFullscreen) {
            elem.webkitRequestFullscreen();
        }
    }

    /**
     * SYNCHRONISATION EN TEMPS RÉEL
     */
    setupRealtimeSync() {
        // Poll toutes les secondes pour synchroniser avec les spectateurs
        setInterval(() => {
            if (this.isActive) {
                this.syncWithViewers();
            }
        }, 1000);
        
        // ⚠️ DÉSACTIVÉ: Polling automatique qui causait des déconnexions intempestives
        // La connexion ne se termine maintenant QUE sur action explicite du client ou du fournisseur
        // this.clientEndCheckInterval = setInterval(() => {
        //     if (this.isActive && this.sessionId && this.liveId) {
        //         console.log('🔍 Checking client status... session=' + this.sessionId + ', live=' + this.liveId);
        //         this.checkIfClientEnded();
        //     }
        // }, 1000);
        console.log('✅ Mode intervention actif - Pas de déconnexion automatique');
    }

    /**
     * ⭐ VÉRIFIER SI LE CLIENT A TERMINÉ L'INTERVENTION
     */
    async checkIfClientEnded() {
        try {
            const url = `../livekite/check_client_status.php?session_id=${this.sessionId}&live_id=${this.liveId}`;
            
            const response = await fetch(url, {
                method: 'GET'
            });

            const data = await response.json();
            
            console.log('📊 Client status check:', { 
                success: data.success, 
                client_ended: data.client_ended,
                url: url
            });
            
            if(data.success && data.client_ended) {
                console.log('🔴 CLIENT HAS ENDED THE INTERVENTION!');
                console.log('📞 Le client a terminé l\'intervention!');
                
                if(typeof showToast === 'function') {
                    showToast('warning', '📞 Le client a terminé l\'intervention');
                }
                
                // Fermer la WebRTC connection
                if(window.peerConnection) {
                    window.peerConnection.close();
                    window.peerConnection = null;
                }
                
                // Masquer l'interface vidéo
                this.hide();
                
                // Revenir au live normal après 1 seconde
                setTimeout(() => {
                    // Masquer le overlay de broadcast
                    const overlay = document.getElementById('broadcast-system-overlay');
                    if(overlay) {
                        overlay.style.display = 'none';
                        console.log('✅ Overlay masqué');
                    }
                    
                    // Afficher le live à nouveau
                    const liveDiv = document.querySelector('[data-live-id="' + this.liveId + '"]');
                    if(liveDiv) {
                        liveDiv.style.display = 'block';
                        console.log('✅ Live affiché');
                    }
                    
                    console.log('✅ Retour au live normal');
                }, 1000);
                
                // Arrêter le polling (désactivé car polling désactivé)
                // if(this.clientEndCheckInterval) {
                //     clearInterval(this.clientEndCheckInterval);
                //     console.log('🛑 Polling arrêté');
                // }
            }
        } catch(e) {
            console.warn('⚠️ Erreur check client status:', e.message);
        }
    }

    /**
     * SYNCHRONISER AVEC LES SPECTATEURS
     */
    async syncWithViewers() {
        try {
            const response = await fetch('../livekite/get_intervention_broadcast.php', {
                method: 'GET'
            });

            const data = await response.json();
            if (data.success && data.active_sessions) {
                this.updateViewerCount(data.viewer_count || 0);
            }
        } catch (e) {
            console.warn('⚠️ Erreur sync spectateurs:', e.message);
        }
    }

    /**
     * ENVOYER UNE COMMANDE AU CLIENT
     */
    async sendClientCommand(command) {
        try {
            // Vérifier que les variables sont bien initialisées
            if(!this.sessionId || !this.liveId || !this.providerId) {
                console.error('❌ Erreur commande: Variables non initialisées', {
                    sessionId: this.sessionId,
                    liveId: this.liveId,
                    providerId: this.providerId
                });
                alert('❌ Erreur: Système pas correctement initialisé\nVeuillez actualiser la page');
                return;
            }

            const formData = new URLSearchParams();
            formData.append('session_id', this.sessionId);
            formData.append('live_id', this.liveId);
            formData.append('command', command);
            formData.append('provider_id', this.providerId);

            console.log('📤 Envoi commande:', command, {sessionId: this.sessionId, liveId: this.liveId, providerId: this.providerId});

            const response = await fetch('../livekite/send_client_command.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if(!data.success) {
                console.error('❌ Erreur commande:', data.error);
                return;
            }

            console.log('✅ Commande envoyée:', command);

            // Mettre à jour l'état ET le bouton visuellement
            if(command === 'camera_off') {
                this.cameraEnabled = false;
                if(this.cameraBtn) {
                    this.cameraBtn.style.background = 'rgba(239, 68, 68, 0.8)';
                    this.cameraBtn.innerHTML = '📹❌';
                }
            } else if(command === 'camera_on') {
                this.cameraEnabled = true;
                if(this.cameraBtn) {
                    this.cameraBtn.style.background = 'rgba(16, 185, 129, 0.8)';
                    this.cameraBtn.innerHTML = '📹';
                }
            } else if(command === 'mic_off') {
                this.micEnabled = false;
                if(this.micBtn) {
                    this.micBtn.style.background = 'rgba(239, 68, 68, 0.8)';
                    this.micBtn.innerHTML = '🎤❌';
                }
            } else if(command === 'mic_on') {
                this.micEnabled = true;
                if(this.micBtn) {
                    this.micBtn.style.background = 'rgba(59, 130, 246, 0.8)';
                    this.micBtn.innerHTML = '🎤';
                }
            }

        } catch(e) {
            console.error('❌ Erreur envoi commande:', e.message);
        }
    }

    /**
     * TERMINER L'INTERVENTION
     */
    async endIntervention() {
        if(!confirm('Êtes-vous sûr de vouloir terminer l\'intervention?')) {
            return;
        }

        try {
            // 1. Envoyer la commande "intervention_end" au client
            console.log('📤 Envoi commande intervention_end au client');
            await this.sendClientCommand('intervention_end');
            
            // 2. Attendre un peu que le client reçoive
            await new Promise(resolve => setTimeout(resolve, 500));
            
            // 3. Fermer la WebRTC connection
            if(window.peerConnection) {
                window.peerConnection.close();
                window.peerConnection = null;
                console.log('🔌 WebRTC fermée côté provider');
            }
            
            // 4. Arrêter les tracks locaux
            if(this.clientStream) {
                this.clientStream.getTracks().forEach(track => track.stop());
                this.clientStream = null;
                console.log('🛑 Streams fermés côté provider');
            }
            
            // 5. Terminer côté provider
            const formData = new URLSearchParams();
            formData.append('session_id', this.sessionId);
            formData.append('live_id', this.liveId);
            formData.append('user_id', window.SELLER_ID || 0);
            formData.append('user_role', 'provider');

            console.log('📞 Terminaison de l\'intervention');

            const response = await fetch('../livekite/end_intervention.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if(!data.success) {
                console.error('❌ Erreur terminaison:', data.error);
                if(typeof showToast === 'function') {
                    showToast('error', 'Erreur: ' + data.error);
                }
                return;
            }

            console.log('✅ Intervention terminée');

            // 6. Masquer le PiP et les contrôles
            this.hide();
            
            // 7. Masquer l'overlay et revenir au live après 1 seconde
            setTimeout(() => {
                const overlay = document.getElementById('broadcast-system-overlay');
                if(overlay) {
                    overlay.style.display = 'none';
                    console.log('✅ Overlay masqué - retour au live');
                }
            }, 1000);

            if(typeof showToast === 'function') {
                showToast('success', '✅ Intervention terminée');
            }

        } catch(e) {
            console.error('❌ Erreur terminaison:', e.message);
            if(typeof showToast === 'function') {
                showToast('error', '❌ Erreur: ' + e.message);
            }
        }
    }

    /**
     * DIFFUSER AUX SPECTATEURS
     */
    broadcastToViewers(eventType) {
        try {
            const event = new CustomEvent('broadcast-update', {
                detail: {
                    eventType,
                    sessionId: this.sessionId,
                    liveId: this.liveId,
                    timestamp: Date.now()
                }
            });
            window.dispatchEvent(event);
        } catch (e) {
            console.warn('⚠️ Erreur diffusion:', e.message);
        }
    }

    /**
     * AJOUTER LES STYLES D'ANIMATION
     */
    addAnimationStyles() {
        if (document.getElementById('broadcast-animations')) return;

        const style = document.createElement('style');
        style.id = 'broadcast-animations';
        style.textContent = `
            @keyframes pulse {
                0%, 100% { opacity: 1; }
                50% { opacity: 0.5; }
            }

            @keyframes slideInUp {
                from {
                    opacity: 0;
                    transform: translateY(20px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            @keyframes slideInDown {
                from {
                    opacity: 0;
                    transform: translateY(-20px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            #pip-container-main {
                animation: slideInUp 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            }

            #pip-container-main:hover {
                box-shadow: 0 16px 64px rgba(239, 68, 68, 0.3);
                border-color: rgba(239, 68, 68, 0.4);
            }

            #broadcast-controls button {
                box-shadow: 0 8px 24px rgba(0,0,0,0.3);
            }

            #broadcast-controls button:active {
                transform: scale(0.95) !important;
            }
        `;
        document.head.appendChild(style);
    }
}

// Instance globale
window.BroadcastSystem = new ProfessionalBroadcastSystem();
