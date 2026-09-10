/**
 * SYSTÈME WEBRTC SIMPLIFIÉ - Fonctionne SANS serveur externe
 * Communication peer-to-peer directe via base de données pour signaling
 * Interface professionnelle style TikTok Live
 */

// Configuration globale
window.SimpleWebRTC = {
    peerConnection: null,
    localStream: null,
    remoteStream: null,
    signalingInterval: null,
    role: null, // 'client' ou 'provider'
    liveId: null,
    sessionId: null
};

/**
 * Démarrer la caméra et le micro
 */
async function startCamera() {
    console.log('🎥 Démarrage de la caméra...');
    
    try {
        const constraints = {
            video: {
                width: { ideal: 1280 },
                height: { ideal: 720 },
                facingMode: 'user'
            },
            audio: {
                echoCancellation: true,
                noiseSuppression: true,
                autoGainControl: true
            }
        };
        
        const stream = await navigator.mediaDevices.getUserMedia(constraints);
        window.SimpleWebRTC.localStream = stream;
        
        console.log('✅ Caméra et micro activés');
        console.log('📹 Tracks:', stream.getTracks().map(t => t.kind));
        
        return stream;
    } catch (error) {
        console.error('❌ Erreur caméra:', error);
        
        if (error.name === 'NotAllowedError') {
            showError('❌ Autorisation caméra refusée.\nVeuillez autoriser l\'accès à la caméra.');
        } else if (error.name === 'NotFoundError') {
            showError('❌ Aucune caméra trouvée sur cet appareil.');
        } else {
            showError('❌ Erreur: ' + error.message);
        }
        
        throw error;
    }
}

/**
 * Afficher la vidéo locale dans l'interface
 */
function displayLocalVideo(stream, containerId) {
    const container = document.getElementById(containerId);
    if (!container) {
        console.error('❌ Container non trouvé:', containerId);
        return;
    }
    
    // Afficher le conteneur
    container.style.display = 'block';
    
    // Créer ou récupérer l'élément vidéo
    let video = container.querySelector('video');
    if (!video) {
        video = document.createElement('video');
        video.autoplay = true;
        video.playsInline = true;
        video.muted = true; // Mute local pour éviter l'écho
        video.style.cssText = 'width:100%;height:100%;object-fit:cover;';
        container.appendChild(video);
    }
    
    video.srcObject = stream;
    console.log('✅ Vidéo locale affichée dans', containerId);
}

/**
 * Créer la connexion WebRTC peer-to-peer
 */
async function createPeerConnection(role, liveId, sessionId) {
    console.log('🔗 Création connexion WebRTC...', { role, liveId, sessionId });
    
    const config = {
        iceServers: [
            { urls: 'stun:stun.l.google.com:19302' },
            { urls: 'stun:stun1.l.google.com:19302' },
            { urls: 'stun:stun2.l.google.com:19302' }
        ]
    };
    
    const pc = new RTCPeerConnection(config);
    window.SimpleWebRTC.peerConnection = pc;
    window.SimpleWebRTC.role = role;
    window.SimpleWebRTC.liveId = liveId;
    window.SimpleWebRTC.sessionId = sessionId;
    
    // Ajouter les tracks locaux
    if (window.SimpleWebRTC.localStream) {
        window.SimpleWebRTC.localStream.getTracks().forEach(track => {
            pc.addTrack(track, window.SimpleWebRTC.localStream);
            console.log('➕ Track ajouté:', track.kind);
        });
    }
    
    // Écouter les tracks distants
    pc.ontrack = (event) => {
        console.log('📥 Track reçu:', event.track.kind);
        
        if (!window.SimpleWebRTC.remoteStream) {
            window.SimpleWebRTC.remoteStream = new MediaStream();
        }
        
        window.SimpleWebRTC.remoteStream.addTrack(event.track);
        
        // Afficher la vidéo distante
        displayRemoteVideo(window.SimpleWebRTC.remoteStream);
    };
    
    // Gérer les candidats ICE
    pc.onicecandidate = async (event) => {
        if (event.candidate) {
            console.log('🧊 Nouveau ICE candidate');
            await sendSignal({
                type: 'ice-candidate',
                candidate: event.candidate,
                role: role,
                liveId: liveId,
                sessionId: sessionId
            });
        }
    };
    
    // Surveiller l'état de la connexion
    pc.onconnectionstatechange = () => {
        console.log('🔌 État connexion:', pc.connectionState);
        updateConnectionStatus(pc.connectionState);
        
        // 🔥 DÉTECTION AUTOMATIQUE DE DÉCONNEXION - INSTANTANÉ
        if (pc.connectionState === 'disconnected' || pc.connectionState === 'failed') {
            console.error('%c⚠️ CONNEXION PERDUE - LE FOURNISSEUR A RACCROCHÉ !', 'background: #f00; color: #fff; font-size: 20px; font-weight: bold;');
            // Appeler endIntervention IMMÉDIATEMENT (pas de setTimeout)
            if (typeof window.endIntervention === 'function') {
                console.log('📞 Appel IMMÉDIAT de endIntervention()...');
                window.endIntervention();
            }
        }
    };
    
    pc.oniceconnectionstatechange = () => {
        console.log('🧊 État ICE:', pc.iceConnectionState);
    };
    
    return pc;
}

/**
 * CLIENT: Démarrer l'intervention (offre)
 */
async function clientStartIntervention(liveId, sessionId) {
    console.log('🚀 CLIENT: Démarrage intervention...', { liveId, sessionId });
    
    try {
        // 1. Démarrer la caméra
        showStatusMessage('📹 Activation de la caméra...');
        const stream = await startCamera();
        displayLocalVideo(stream, 'client-video-preview');
        
        // 2. Créer la connexion
        showStatusMessage('🔗 Création de la connexion...');
        const pc = await createPeerConnection('client', liveId, sessionId);
        
        // 3. Créer l'offre
        showStatusMessage('📤 Envoi de l\'invitation...');
        const offer = await pc.createOffer();
        await pc.setLocalDescription(offer);
        
        // 4. Envoyer l'offre au serveur
        await sendSignal({
            type: 'offer',
            offer: pc.localDescription,
            role: 'client',
            liveId: liveId,
            sessionId: sessionId
        });
        
        console.log('✅ Offre envoyée, attente du fournisseur...');
        showStatusMessage('⏳ Attente du fournisseur...');
        
        // 5. Démarrer l'écoute des signaux
        startSignalingLoop('client', liveId, sessionId);
        
        // 6. Masquer le bouton "Activer caméra/micro"
        hideClientStartButton();
        
        return true;
    } catch (error) {
        console.error('❌ Erreur démarrage client:', error);
        showError('❌ Erreur: ' + error.message);
        return false;
    }
}

/**
 * FOURNISSEUR: Accepter l'intervention (réponse)
 */
async function providerAcceptIntervention(liveId, sessionId) {
    console.log('🚀 FOURNISSEUR: Acceptation intervention...', { liveId, sessionId });
    
    try {
        // 1. Créer la connexion (sans caméra pour le fournisseur - il regarde seulement)
        showStatusMessage('🔗 Connexion au client...');
        const pc = await createPeerConnection('provider', liveId, sessionId);
        
        // 2. Récupérer l'offre du client
        const signals = await fetchSignals(liveId, sessionId);
        const offerSignal = signals.find(s => s.type === 'offer' && s.role === 'client');
        
        if (!offerSignal) {
            throw new Error('Aucune offre trouvée du client');
        }
        
        console.log('📥 Offre reçue du client');
        
        // 3. Définir la description distante
        await pc.setRemoteDescription(new RTCSessionDescription(offerSignal.offer));
        
        // 4. Créer la réponse
        showStatusMessage('📤 Envoi de l\'acceptation...');
        const answer = await pc.createAnswer();
        await pc.setLocalDescription(answer);
        
        // 5. Envoyer la réponse
        await sendSignal({
            type: 'answer',
            answer: pc.localDescription,
            role: 'provider',
            liveId: liveId,
            sessionId: sessionId
        });
        
        console.log('✅ Réponse envoyée');
        showStatusMessage('✅ Connexion établie!');
        
        // 6. Démarrer l'écoute des candidats ICE
        startSignalingLoop('provider', liveId, sessionId);
        
        // 7. Afficher l'interface d'intervention
        showProviderInterventionUI();
        
        return true;
    } catch (error) {
        console.error('❌ Erreur acceptation fournisseur:', error);
        showError('❌ Erreur: ' + error.message);
        return false;
    }
}

/**
 * Boucle de signaling (polling pour les messages WebRTC)
 */
function startSignalingLoop(role, liveId, sessionId) {
    console.log('🔄 Démarrage boucle signaling...');
    
    // Arrêter toute boucle existante
    if (window.SimpleWebRTC.signalingInterval) {
        clearInterval(window.SimpleWebRTC.signalingInterval);
    }
    
    window.SimpleWebRTC.signalingInterval = setInterval(async () => {
        try {
            const signals = await fetchSignals(liveId, sessionId);
            
            for (const signal of signals) {
                // Ignorer ses propres signaux
                if (signal.role === role) continue;
                
                const pc = window.SimpleWebRTC.peerConnection;
                if (!pc) continue;
                
                // Traiter selon le type
                if (signal.type === 'answer' && role === 'client') {
                    // Client reçoit la réponse du fournisseur
                    console.log('📥 Réponse reçue du fournisseur');
                    await pc.setRemoteDescription(new RTCSessionDescription(signal.answer));
                    showStatusMessage('✅ Connexion établie!');
                }
                else if (signal.type === 'ice-candidate') {
                    // Ajouter le candidat ICE
                    if (signal.candidate) {
                        console.log('🧊 Ajout ICE candidate');
                        await pc.addIceCandidate(new RTCIceCandidate(signal.candidate));
                    }
                }
            }
        } catch (error) {
            console.error('❌ Erreur signaling loop:', error);
        }
    }, 2000); // Polling toutes les 2 secondes
}

/**
 * Envoyer un signal au serveur (via AJAX)
 */
async function sendSignal(signal) {
    console.log('📤 Envoi signal:', signal.type);
    
    const response = await fetch('../livekite/webrtc_signal.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(signal)
    });
    
    const data = await response.json();
    
    if (!data.success) {
        throw new Error(data.message || 'Erreur envoi signal');
    }
    
    return data;
}

/**
 * Récupérer les signaux du serveur
 */
async function fetchSignals(liveId, sessionId) {
    const response = await fetch(`../livekite/webrtc_signal.php?live_id=${liveId}&session_id=${sessionId}`);
    const data = await response.json();
    
    if (!data.success) {
        throw new Error(data.message || 'Erreur récupération signaux');
    }
    
    return data.signals || [];
}

/**
 * Afficher la vidéo distante
 */
function displayRemoteVideo(stream) {
    console.log('📺 Affichage vidéo distante...');
    
    // Pour le fournisseur: afficher dans l'overlay
    const overlay = document.getElementById('intervention-video-overlay');
    if (overlay) {
        const wrapper = overlay.querySelector('div');
        if (wrapper) {
            let video = wrapper.querySelector('video.remote-video');
            if (!video) {
                video = document.createElement('video');
                video.className = 'remote-video';
                video.autoplay = true;
                video.playsInline = true;
                video.style.cssText = 'width:100%;height:100%;object-fit:contain;position:absolute;top:0;left:0;';
                wrapper.appendChild(video);
            }
            video.srcObject = stream;
            console.log('✅ Vidéo distante affichée (fournisseur)');
        }
    }
    
    // Pour le client: afficher en grand
    const clientContainer = document.getElementById('client-remote-video');
    if (clientContainer) {
        clientContainer.style.display = 'block'; // Afficher le conteneur
        let video = clientContainer.querySelector('video');
        if (!video) {
            video = document.createElement('video');
            video.autoplay = true;
            video.playsInline = true;
            video.style.cssText = 'width:100%;height:100%;object-fit:cover;';
            clientContainer.appendChild(video);
        }
        video.srcObject = stream;
        console.log('✅ Vidéo distante affichée (client)');
    }
}

/**
 * Afficher l'interface d'intervention pour le fournisseur
 */
function showProviderInterventionUI() {
    let overlay = document.getElementById('intervention-video-overlay');
    
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'intervention-video-overlay';
        overlay.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.95);z-index:2147483647;display:flex;align-items:center;justify-content:center;';
        
        const wrapper = document.createElement('div');
        wrapper.style.cssText = 'position:relative;width:90%;max-width:1200px;height:80vh;background:#000;border-radius:16px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,0.8);';
        
        // Bouton fermer
        const closeBtn = document.createElement('button');
        closeBtn.innerHTML = '✕ Fermer';
        closeBtn.style.cssText = 'position:absolute;top:20px;right:20px;background:rgba(255,59,48,0.9);color:#fff;border:none;padding:12px 20px;border-radius:8px;font-weight:800;cursor:pointer;z-index:10;font-size:16px;backdrop-filter:blur(10px);';
        closeBtn.onclick = () => {
            endIntervention();
        };
        wrapper.appendChild(closeBtn);
        
        // Titre
        const titleBar = document.createElement('div');
        titleBar.innerHTML = '🔴 LIVE - Intervention en cours';
        titleBar.style.cssText = 'position:absolute;top:20px;left:20px;background:rgba(255,0,0,0.9);color:#fff;padding:12px 20px;border-radius:8px;font-weight:800;font-size:18px;z-index:10;backdrop-filter:blur(10px);animation:pulse 2s infinite;';
        wrapper.appendChild(titleBar);
        
        // Message en attente
        const waitMsg = document.createElement('div');
        waitMsg.className = 'wait-message';
        waitMsg.innerHTML = '⏳ Connexion au client...<br><small>La vidéo apparaîtra dans quelques secondes</small>';
        waitMsg.style.cssText = 'position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);color:#fff;text-align:center;font-size:24px;z-index:5;';
        wrapper.appendChild(waitMsg);
        
        overlay.appendChild(wrapper);
        document.body.appendChild(overlay);
    }
    
    // Supprimer le message d'attente après 10 secondes
    setTimeout(() => {
        const waitMsg = overlay.querySelector('.wait-message');
        if (waitMsg) waitMsg.remove();
    }, 10000);
}

/**
 * Terminer l'intervention
 */
async function endIntervention() {
    console.log('🛑 Fin de l\'intervention - NETTOYAGE IMMÉDIAT...');
    
    try {
        // 🔥 Suppression IMMÉDIATE - pas de boucle qui ralentit
        if(typeof window.removeConnectionToast === 'function') {
            window.removeConnectionToast();
        }
        
        // 🔥 SUPPRIMER TOUS LES TOASTS ET MESSAGES IMMÉDIATEMENT
        console.log('🧹 Suppression de tous les toasts et messages...');
        document.querySelectorAll('.toast, .Toastify__toast, .status-message, .wait-message, [class*="toast"], [class*="message"]').forEach(el => {
            el.remove();
        });
        
        // 🎯 Cibler SPÉCIFIQUEMENT le conteneur de toasts
        const toastContainer = document.getElementById('toast-container');
        if(toastContainer) toastContainer.remove();
        
        // Arrêter la boucle de signaling
        if (window.SimpleWebRTC.signalingInterval) {
            clearInterval(window.SimpleWebRTC.signalingInterval);
            window.SimpleWebRTC.signalingInterval = null;
        }

        // Fermer la connexion peer
        if (window.SimpleWebRTC.peerConnection) {
            window.SimpleWebRTC.peerConnection.close();
            window.SimpleWebRTC.peerConnection = null;
        }

        // Arrêter les streams
        if (window.SimpleWebRTC.localStream) {
            window.SimpleWebRTC.localStream.getTracks().forEach(track => track.stop());
            window.SimpleWebRTC.localStream = null;
        }

        if (window.SimpleWebRTC.remoteStream) {
            window.SimpleWebRTC.remoteStream.getTracks().forEach(track => track.stop());
            window.SimpleWebRTC.remoteStream = null;
        }

        // Supprimer l'overlay
        const overlay = document.getElementById('intervention-video-overlay');
        if (overlay) overlay.remove();

        // Nettoyer les vidéos
        document.querySelectorAll('video').forEach(v => {
            v.srcObject = null;
            v.load();
        });

        console.log('✅ Intervention terminée - Rechargement immédiat');

        // 🔥 ENVOYER LES NOTIFICATIONS EN ARRIÈRE-PLAN (sans await)
        // Ne pas attendre les réponses pour éviter les délais
        if (window.SimpleWebRTC.sessionId) {
            fetch('../livekite/end_intervention.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `session_id=${window.SimpleWebRTC.sessionId}`
            }).catch(e => console.warn('Notification serveur ignorée:', e));
        }

        if (window.SimpleWebRTC.liveId && window.SimpleWebRTC.sessionId && window.SimpleWebRTC.role === 'client') {
            fetch('../livekite/send_event.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `live_id=${window.SimpleWebRTC.liveId}&session_id=${window.SimpleWebRTC.sessionId}&event_action=intervention_ended&event_source=client`
            }).catch(e => console.warn('Événement ignoré:', e));
        }

        // Réinitialiser
        window.SimpleWebRTC = {
            peerConnection: null,
            localStream: null,
            remoteStream: null,
            signalingInterval: null,
            role: null,
            liveId: null,
            sessionId: null
        };

        // ⚡ RECHARGEMENT IMMÉDIAT
        window.location.href = window.location.href;

    } catch (error) {
        console.error('❌ Erreur:', error);
        window.location.href = window.location.href;
    }
}

/**
 * Afficher un message de statut
 */
function showStatusMessage(message) {
    console.log('📢', message);
    
    // Créer ou mettre à jour le message
    let statusDiv = document.getElementById('webrtc-status-message');
    if (!statusDiv) {
        statusDiv = document.createElement('div');
        statusDiv.id = 'webrtc-status-message';
        statusDiv.style.cssText = 'position:fixed;top:20px;left:50%;transform:translateX(-50%);background:rgba(0,0,0,0.9);color:#fff;padding:16px 24px;border-radius:12px;z-index:2147483648;font-weight:600;font-size:16px;backdrop-filter:blur(10px);box-shadow:0 8px 30px rgba(0,0,0,0.5);';
        document.body.appendChild(statusDiv);
    }
    
    statusDiv.textContent = message;
    statusDiv.style.display = 'block';
    
    // Masquer après 3 secondes (sauf pour les messages d'attente)
    if (!message.includes('⏳') && !message.includes('Attente')) {
        setTimeout(() => {
            if (statusDiv) statusDiv.style.display = 'none';
        }, 3000);
    }
}

/**
 * Afficher une erreur
 */
function showError(message) {
    console.error('❌', message);
    alert(message);
}

/**
 * Mettre à jour l'état de la connexion
 */
function updateConnectionStatus(state) {
    const stateMessages = {
        'new': '🔗 Nouvelle connexion...',
        'connecting': '🔗 Connexion en cours...',
        'connected': '✅ Connecté!',
        'disconnected': '⚠️ Déconnecté',
        'failed': '❌ Échec de connexion',
        'closed': '🔴 Connexion fermée'
    };
    
    const message = stateMessages[state] || state;
    showStatusMessage(message);
    
    if (state === 'connected') {
        // Masquer le message d'attente
        const waitMsg = document.querySelector('.wait-message');
        if (waitMsg) waitMsg.remove();
    }
}

/**
 * Masquer le bouton de démarrage client
 */
function hideClientStartButton() {
    const btn = document.getElementById('client-start-intervention-btn');
    if (btn) btn.style.display = 'none';
}

// Exposer endIntervention globalement
window.endIntervention = endIntervention;

// Ajouter le style d'animation
const style = document.createElement('style');
style.textContent = `
@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.7; }
}
`;
document.head.appendChild(style);

console.log('✅ Simple WebRTC système chargé');
console.log('✅ endIntervention() exposé globalement');
