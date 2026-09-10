/**
 * SYSTÈME PROFESSIONNEL DE VIDÉO - Style Instagram/TikTok/Telegram
 * Interface moderne avec animations fluides et design épuré
 */

// ==================== CONFIGURATION GLOBALE ====================
window.LiveVideoSystem = {
    session_id: null,
    live_id: null,
    user_id: null,
    role: null, // 'client' ou 'provider'
    peerConnection: null,
    localStream: null,
    remoteStream: null,
    signalingInterval: null,
    isConnected: false
};

// ==================== INTERFACE UTILISATEUR ====================

/**
 * Créer l'interface professionnelle pour le client
 */
function createClientInterface() {
    // Conteneur principal plein écran
    const mainContainer = document.createElement('div');
    mainContainer.id = 'live-video-interface';
    mainContainer.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: transparent;
        z-index: 999999;
        display: block;
        overflow: hidden;
    `;
    
    // Vidéo distante (fournisseur) - Plein écran
    const remoteVideo = document.createElement('video');
    remoteVideo.id = 'remote-video-main';
    remoteVideo.autoplay = true;
    remoteVideo.playsInline = true;
    remoteVideo.style.cssText = `
        width: 100%;
        height: 100%;
        object-fit: cover;
        position: absolute;
        top: 0;
        left: 0;
    `;
    mainContainer.appendChild(remoteVideo);
    
    // Overlay avec dégradé pour meilleure lisibilité
    const overlay = document.createElement('div');
    overlay.style.cssText = `
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(180deg, rgba(0,0,0,0.4) 0%, transparent 20%, transparent 80%, rgba(0,0,0,0.6) 100%);
        pointer-events: none;
    `;
    mainContainer.appendChild(overlay);
    
    // Indicateur LIVE en haut à gauche
    const liveIndicator = document.createElement('div');
    liveIndicator.innerHTML = '<span style="display:inline-block;width:8px;height:8px;background:#ff0000;border-radius:50%;margin-right:6px;animation:pulse 1.5s ease-in-out infinite;"></span>LIVE';
    liveIndicator.style.cssText = `
        position: absolute;
        top: 20px;
        left: 20px;
        background: rgba(0,0,0,0.8);
        color: #fff;
        padding: 8px 16px;
        border-radius: 20px;
        font-weight: 800;
        font-size: 14px;
        backdrop-filter: blur(10px);
        display: flex;
        align-items: center;
        z-index: 10;
    `;
    mainContainer.appendChild(liveIndicator);
    
    // Vidéo locale (client) - Petit coin en haut à droite
    const localVideoContainer = document.createElement('div');
    localVideoContainer.id = 'local-video-container';
    localVideoContainer.style.cssText = `
        position: absolute;
        top: 20px;
        right: 20px;
        width: 120px;
        height: 160px;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 8px 32px rgba(0,0,0,0.4);
        border: 3px solid rgba(255,255,255,0.2);
        z-index: 10;
        transition: all 0.3s ease;
    `;
    
    const localVideo = document.createElement('video');
    localVideo.id = 'local-video-main';
    localVideo.autoplay = true;
    localVideo.playsInline = true;
    localVideo.muted = true;
    localVideo.style.cssText = `
        width: 100%;
        height: 100%;
        object-fit: cover;
        transform: scaleX(-1);
    `;
    localVideoContainer.appendChild(localVideo);
    mainContainer.appendChild(localVideoContainer);
    
    // Barre d'outils en bas
    const toolbar = document.createElement('div');
    toolbar.style.cssText = `
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        padding: 20px;
        display: flex;
        justify-content: center;
        gap: 16px;
        z-index: 10;
    `;
    
    // Bouton microphone
    const micBtn = createToolbarButton('🎤', 'Micro', () => toggleMicrophone());
    toolbar.appendChild(micBtn);
    
    // Bouton caméra
    const camBtn = createToolbarButton('📹', 'Caméra', () => toggleCamera());
    toolbar.appendChild(camBtn);
    
    // Bouton retourner caméra
    const flipBtn = createToolbarButton('🔄', 'Retourner', () => flipCamera());
    toolbar.appendChild(flipBtn);
    
    // Bouton raccrocher (rouge)
    const hangupBtn = createToolbarButton('📞', 'Terminer', () => endCall(), '#ef4444');
    toolbar.appendChild(hangupBtn);
    
    mainContainer.appendChild(toolbar);
    
    // Message de connexion - Transparent avec blur - MASQUÉ PAR DÉFAUT
    const connectingMsg = document.createElement('div');
    connectingMsg.id = 'connecting-message';
    connectingMsg.innerHTML = `
        <div style="text-align:center;">
            <div style="width:60px;height:60px;border:4px solid rgba(255,255,255,0.3);border-top-color:#fff;border-radius:50%;margin:0 auto 20px;animation:spin 1s linear infinite;"></div>
            <div style="font-size:18px;font-weight:600;margin-bottom:8px;">En attente du fournisseur...</div>
            <div style="font-size:14px;opacity:0.7;margin-bottom:20px;">Patientez quelques instants</div>
            <button onclick="document.getElementById('live-video-interface').style.display='none';" style="padding:10px 20px;background:rgba(255,255,255,0.1);border:1px solid rgba(255,255,255,0.3);color:#fff;border-radius:8px;cursor:pointer;font-weight:600;transition:all 0.2s ease;" onmouseover="this.style.background='rgba(255,255,255,0.2)'" onmouseout="this.style.background='rgba(255,255,255,0.1)'">← Retour au Live</button>
        </div>
    `;
    connectingMsg.style.cssText = `
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: rgba(0,0,0,0.4);
        color: #fff;
        padding: 40px;
        border-radius: 20px;
        backdrop-filter: blur(40px);
        z-index: 20;
        border: 1px solid rgba(255,255,255,0.2);
        display: none !important;
    `;
    mainContainer.appendChild(connectingMsg);
    
    document.body.appendChild(mainContainer);
    
    // Ajouter les animations CSS
    addAnimationStyles();
}

/**
 * Créer l'interface professionnelle pour le fournisseur
 */
function createProviderInterface() {
    const mainContainer = document.createElement('div');
    mainContainer.id = 'provider-video-interface';
    mainContainer.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: #000;
        z-index: 999999;
        display: block;
    `;
    
    // Vidéo du client - Plein écran
    const clientVideo = document.createElement('video');
    clientVideo.id = 'provider-remote-video';
    clientVideo.autoplay = true;
    clientVideo.playsInline = true;
    clientVideo.style.cssText = `
        width: 100%;
        height: 100%;
        object-fit: contain;
    `;
    mainContainer.appendChild(clientVideo);
    
    // Header avec infos
    const header = document.createElement('div');
    header.style.cssText = `
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        padding: 20px;
        background: linear-gradient(180deg, rgba(0,0,0,0.8) 0%, transparent 100%);
        display: flex;
        justify-content: space-between;
        align-items: center;
        z-index: 10;
    `;
    
    // Indicateur LIVE
    const liveIndicator = document.createElement('div');
    liveIndicator.innerHTML = '<span style="display:inline-block;width:10px;height:10px;background:#ff0000;border-radius:50%;margin-right:8px;animation:pulse 1.5s ease-in-out infinite;"></span>EN DIRECT';
    liveIndicator.style.cssText = `
        background: rgba(255,0,0,0.9);
        color: #fff;
        padding: 10px 20px;
        border-radius: 24px;
        font-weight: 800;
        font-size: 16px;
        display: flex;
        align-items: center;
        backdrop-filter: blur(10px);
    `;
    header.appendChild(liveIndicator);
    
    // Bouton fermer
    const closeBtn = document.createElement('button');
    closeBtn.innerHTML = '✕';
    closeBtn.style.cssText = `
        background: rgba(255,255,255,0.2);
        color: #fff;
        border: none;
        width: 48px;
        height: 48px;
        border-radius: 50%;
        font-size: 24px;
        cursor: pointer;
        backdrop-filter: blur(10px);
        transition: all 0.3s ease;
    `;
    closeBtn.onmouseover = () => closeBtn.style.background = 'rgba(255,59,48,0.9)';
    closeBtn.onmouseout = () => closeBtn.style.background = 'rgba(255,255,255,0.2)';
    closeBtn.onclick = () => endCall();
    header.appendChild(closeBtn);
    
    mainContainer.appendChild(header);
    
    // Message de connexion
    const connectingMsg = document.createElement('div');
    connectingMsg.id = 'provider-connecting-message';
    connectingMsg.innerHTML = `
        <div style="text-align:center;">
            <div style="width:80px;height:80px;border:5px solid rgba(255,255,255,0.3);border-top-color:#fff;border-radius:50%;margin:0 auto 30px;animation:spin 1s linear infinite;"></div>
            <div style="font-size:24px;font-weight:700;margin-bottom:12px;">Connexion au client...</div>
            <div style="font-size:16px;opacity:0.8;">La vidéo apparaîtra dans quelques secondes</div>
            <div style="font-size:12px;opacity:0.6;margin-top:20px;">État: <span id="provider-connection-state">En attente</span></div>
        </div>
    `;
    connectingMsg.style.cssText = `
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        color: #fff;
        z-index: 20;
    `;
    mainContainer.appendChild(connectingMsg);
    
    document.body.appendChild(mainContainer);
    
    addAnimationStyles();
}

/**
 * Créer un bouton de barre d'outils
 */
function createToolbarButton(icon, label, onClick, color = '#6366f1') {
    const btn = document.createElement('button');
    btn.innerHTML = `<div style="font-size:24px;margin-bottom:4px;">${icon}</div><div style="font-size:11px;font-weight:600;">${label}</div>`;
    btn.style.cssText = `
        background: ${color};
        color: #fff;
        border: none;
        width: 72px;
        height: 72px;
        border-radius: 50%;
        cursor: pointer;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        box-shadow: 0 8px 24px rgba(0,0,0,0.3);
        transition: all 0.3s ease;
        backdrop-filter: blur(10px);
    `;
    btn.onmouseover = () => {
        btn.style.transform = 'scale(1.1)';
        btn.style.boxShadow = '0 12px 32px rgba(0,0,0,0.4)';
    };
    btn.onmouseout = () => {
        btn.style.transform = 'scale(1)';
        btn.style.boxShadow = '0 8px 24px rgba(0,0,0,0.3)';
    };
    btn.onclick = onClick;
    return btn;
}

/**
 * Ajouter les styles d'animation
 */
function addAnimationStyles() {
    if (document.getElementById('live-video-animations')) return;
    
    const style = document.createElement('style');
    style.id = 'live-video-animations';
    style.textContent = `
        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.8; transform: scale(1.1); }
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes slideUp {
            from { transform: translateY(100%); }
            to { transform: translateY(0); }
        }
        
        /* Masquer le message d'attente */
        #connecting-message.hidden {
            display: none !important;
            visibility: hidden !important;
            opacity: 0 !important;
            pointer-events: none !important;
        }
    `;
    document.head.appendChild(style);
}

/**
 * Afficher un toast moderne
 * Compatible avec la fonction showToast existante: showToast(type, message)
 */
function showToastVideo(type, message) {
    const colors = {
        'success': 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
        'error': 'linear-gradient(135deg, #ef4444 0%, #dc2626 100%)',
        'info': 'linear-gradient(135deg, #6366f1 0%, #4f46e5 100%)',
        'warning': 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)'
    };
    
    const toast = document.createElement('div');
    toast.textContent = message;
    toast.style.cssText = `
        position: fixed;
        top: 20px;
        left: 50%;
        transform: translateX(-50%) translateY(-100px);
        background: ${colors[type] || colors.info};
        color: #fff;
        padding: 16px 24px;
        border-radius: 12px;
        font-weight: 600;
        font-size: 15px;
        box-shadow: 0 12px 40px rgba(0,0,0,0.3);
        z-index: 10000000;
        backdrop-filter: blur(10px);
        animation: slideDown 0.5s ease forwards;
    `;
    
    // Animation
    const slideDownAnim = document.createElement('style');
    slideDownAnim.textContent = `
        @keyframes slideDown {
            to { transform: translateX(-50%) translateY(0); }
        }
    `;
    document.head.appendChild(slideDownAnim);
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideUp 0.5s ease forwards';
        setTimeout(() => toast.remove(), 500);
    }, 3000);
}

// ==================== FONCTIONS PRINCIPALES ====================

/**
 * Démarrer la caméra avec gestion d'erreurs améliorée
 */
async function startCameraAndMic() {
    try {        // Vérifier si HTTPS sur mobile
        const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
        const isSecure = window.location.protocol === 'https:' || window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';
        
        if (isMobile && !isSecure) {
            showToastVideo('error', '⚠️ HTTPS requis sur mobile pour la caméra');
            
            // Afficher modal avec instructions
            if (confirm('⚠️ Sur mobile, la caméra nécessite HTTPS.\n\nVoulez-vous voir comment activer HTTPS?')) {
                window.open('mobile-camera-help.html', '_blank');
            }
            
            throw new Error('HTTPS required for camera access on mobile');
        }
        
        // Vérifier si getUserMedia est disponible
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showToastVideo('error', '❌ Votre navigateur ne supporte pas la caméra');
            throw new Error('getUserMedia not supported');
        }
                showToastVideo('info', '📹 Activation de la caméra...');
        
        const constraints = {
            video: {
                width: { ideal: 1280, max: 1920 },
                height: { ideal: 720, max: 1080 },
                facingMode: 'user',
                frameRate: { ideal: 30 }
            },
            audio: {
                echoCancellation: true,
                noiseSuppression: true,
                autoGainControl: true,
                sampleRate: 48000
            }
        };
        
        const stream = await navigator.mediaDevices.getUserMedia(constraints);
        window.LiveVideoSystem.localStream = stream;
        
        // Afficher dans l'interface
        const localVideo = document.getElementById('local-video-main');
        if (localVideo) {
            localVideo.srcObject = stream;
            // Correction : forcer le rechargement de la vidéo si elle ne démarre pas
            setTimeout(() => {
                if (localVideo.paused || localVideo.readyState < 2) {
                    localVideo.load();
                    localVideo.play().catch(()=>{});
                }
                localVideo.style.display = 'block';
            }, 200);
        }
        
        showToastVideo('success', '✅ Caméra et micro activés!');
        return stream;
        
    } catch (error) {
        console.error('❌ Erreur caméra:', error);
        
        let errorMsg = '❌ Impossible d\'activer la caméra';
        
        if (error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError') {
            errorMsg = '⛔ Vous devez autoriser l\'accès à la caméra et au micro';
        } else if (error.name === 'NotFoundError' || error.name === 'DevicesNotFoundError') {
            errorMsg = '❌ Aucune caméra/micro détecté';
        } else if (error.name === 'NotReadableError' || error.name === 'TrackStartError') {
            errorMsg = '❌ Caméra déjà utilisée par une autre app';
        } else if (error.name === 'OverconstrainedError') {
            errorMsg = '❌ Contraintes caméra non supportées';
        } else if (error.message && error.message.includes('HTTPS')) {
            errorMsg = '⚠️ Sur mobile, utilisez HTTPS: https://votre-domaine.com';
        } else if (error.name === 'SecurityError') {
            errorMsg = '🔒 Erreur de sécurité - vérifiez HTTPS';
        }
        
        showToastVideo('error', errorMsg);
        throw error;
    }
}

/**
 * Basculer le microphone
 */
function toggleMicrophone() {
    if (!window.LiveVideoSystem.localStream) return;
    
    const audioTrack = window.LiveVideoSystem.localStream.getAudioTracks()[0];
    if (audioTrack) {
        audioTrack.enabled = !audioTrack.enabled;
        const status = audioTrack.enabled ? '🎤 Micro activé' : '🔇 Micro coupé';
        showToastVideo(audioTrack.enabled ? 'success' : 'warning', status);
    }
}

/**
 * Basculer la caméra
 */
function toggleCamera() {
    if (!window.LiveVideoSystem.localStream) return;
    
    const videoTrack = window.LiveVideoSystem.localStream.getVideoTracks()[0];
    if (videoTrack) {
        videoTrack.enabled = !videoTrack.enabled;
        const status = videoTrack.enabled ? '📹 Caméra activée' : '📷 Caméra désactivée';
        showToastVideo(videoTrack.enabled ? 'success' : 'warning', status);
    }
}

/**
 * Retourner la caméra (front/back)
 */
async function flipCamera() {
    if (!window.LiveVideoSystem.localStream) return;
    
    try {
        const videoTrack = window.LiveVideoSystem.localStream.getVideoTracks()[0];
        const currentFacingMode = videoTrack.getSettings().facingMode || 'user';
        const newFacingMode = currentFacingMode === 'user' ? 'environment' : 'user';
        
        videoTrack.stop();
        
        const newStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: newFacingMode },
            audio: true
        });
        
        window.LiveVideoSystem.localStream = newStream;
        const localVideo = document.getElementById('local-video-main');
        if (localVideo) {
            localVideo.srcObject = newStream;
        }
        
        // Remplacer le track dans la peer connection
        if (window.LiveVideoSystem.peerConnection) {
            const sender = window.LiveVideoSystem.peerConnection.getSenders().find(s => s.track?.kind === 'video');
            if (sender) {
                sender.replaceTrack(newStream.getVideoTracks()[0]);
            }
        }
        
        showToastVideo('success', '🔄 Caméra retournée');
    } catch (error) {
        console.error('Erreur flip camera:', error);
        showToastVideo('error', '❌ Impossible de changer de caméra');
    }
}

/**
 * Terminer l'appel
 */

async function endCall() {
    console.log('%c🔴 ENDCALL APPELÉ - NETTOYAGE IMMÉDIAT !', 'background: #f00; color: #fff; font-size: 24px; font-weight: bold;');
    
    try {
        // 🔥 Envoyer notification serveur en ARRIÈRE-PLAN (sans attendre)
        if (window.LiveVideoSystem && window.LiveVideoSystem.session_id) {
            console.log('📡 Notification serveur en arrière-plan...');
            
            fetch('../livekite/end_intervention.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `session_id=${window.LiveVideoSystem.session_id}`
            }).then(r => r.json())
              .then(result => console.log('✅ Serveur notifié:', result))
              .catch(e => console.warn('⚠️ Notification serveur ignorée:', e));
        }
        
        // Nettoyage IMMÉDIAT sans attendre le serveur
        console.log('🧹 Nettoyage immédiat...');
        if(typeof window.fullLiveCleanup === 'function') {
            window.fullLiveCleanup();
        } else {
            console.error('❌ fullLiveCleanup non trouvé - rechargement direct');
            window.location.reload(true);
        }
    } catch (error) {
        console.error('❌ Erreur:', error);
        // Forcer le nettoyage
        if(typeof window.fullLiveCleanup === 'function') {
            window.fullLiveCleanup();
        } else {
            window.location.reload(true);
        }
    }
}


// Nettoyage total de l'UI vidéo (fournisseur ou client)


function fullLiveCleanup() {
    try {
        console.log('🧹 FULL LIVE CLEANUP - Nettoyage IMMÉDIAT');
        
        // 🔥 Suppression immédiate - pas de boucle
        if(typeof window.removeConnectionToast === 'function') {
            window.removeConnectionToast();
        }
        
        // Supprimer le conteneur de toasts directement
        const toastContainer = document.getElementById('toast-container');
        if(toastContainer) toastContainer.remove();
        
        // 1. Arrêter tous les streams vidéo/audio
        if (window.LiveVideoSystem && window.LiveVideoSystem.localStream) {
            window.LiveVideoSystem.localStream.getTracks().forEach(track => track.stop());
        }
        if (window.LiveVideoSystem && window.LiveVideoSystem.remoteStream) {
            window.LiveVideoSystem.remoteStream.getTracks().forEach(track => track.stop());
        }
        
        // 2. Fermer toutes les connexions WebRTC
        if (window.LiveVideoSystem && window.LiveVideoSystem.peerConnection) {
            window.LiveVideoSystem.peerConnection.close();
        }
        
        // 3. Arrêter tous les intervalles de signaling/polling
        if (window.LiveVideoSystem && window.LiveVideoSystem.signalingInterval) {
            clearInterval(window.LiveVideoSystem.signalingInterval);
        }
        
        // 4. SUPPRIMER TOUS LES ÉLÉMENTS UI DE VIDÉO ET OVERLAYS
        const elementsToRemove = [
            'live-video-interface',
            'provider-video-interface', 
            'connecting-message',
            'provider-connecting-message',
            'client-video-preview',
            'client-remote-video',
            'camera-disabled-indicator',
            'mic-disabled-indicator',
            'provider-connection-state'
        ];
        
        elementsToRemove.forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.remove();
                console.log(`✅ Supprimé: ${id}`);
            }
        });
        
        // 5. SUPPRIMER TOUS LES TOASTS ET MESSAGES DE STATUT - AGRESSIF
        console.log('🗑️ Suppression AGRESSIVE de tous les toasts et messages...');
        document.querySelectorAll('.toast, .Toastify__toast, .status-message, .wait-message, [class*="toast"], [class*="Toast"], [id*="toast"], [class*="status"], [id*="status-message"], [class*="message"]').forEach(el => {
            console.log('🗑️ Suppression toast:', el.className);
            el.remove();
        });
        
        // 6. RÉINITIALISER LE STATE GLOBAL
        if (window.LiveVideoSystem) {
            window.LiveVideoSystem.session_id = null;
            window.LiveVideoSystem.isConnected = false;
        }
        
        console.log('✅ Nettoyage complet');
        
    } catch (error) {
        console.error('❌ Erreur nettoyage total:', error);
    } finally {        // ⚡ MASQUER L'UI IMMEDÏATEMENT (perception visuelle instantanée)
        document.querySelectorAll('video, [id*="video"], [id*="intervention"], [class*="overlay"]').forEach(el => {
            el.style.display = 'none';
        });
                // ⚡ RECHARGEMENT IMMÉDIAT
        window.location.href = window.location.href;
    }
}

// Rendre endCall et fullLiveCleanup accessibles globalement
window.endCall = endCall;
window.fullLiveCleanup = fullLiveCleanup;

console.log('✅ Système vidéo professionnel chargé');
