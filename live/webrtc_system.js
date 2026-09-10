/**
 * SYSTÈME WEBRTC PROFESSIONNEL
 * Connexion peer-to-peer avec signaling via serveur PHP
 */

// Configuration STUN/TURN
const ICE_SERVERS = {
    iceServers: [
        { urls: 'stun:stun.l.google.com:19302' },
        { urls: 'stun:stun1.l.google.com:19302' },
        { urls: 'stun:stun2.l.google.com:19302' },
        { urls: 'stun:stun3.l.google.com:19302' },
        { urls: 'stun:stun4.l.google.com:19302' }
    ],
    iceCandidatePoolSize: 10
};

/**
 * CLIENT: Demander et démarrer intervention avec la vidéo
 */
async function clientRequestAndStartIntervention(liveId, userId) {
    try {
        console.log('🎬 Client demande intervention:', { liveId, userId });
        // Utiliser la fonction showToast existante avec le bon ordre: showToast(type, message)
        if(typeof showToast === 'function'){
            showToast('info', '📤 Demande d\'intervention...');
        }
        
        // 1. Envoyer la demande d'intervention ET créer la session
        const response = await fetch('../livekite/request_intervene.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `live_id=${liveId}&user_id=${userId}`
        });
        
        const data = await response.json();
        console.log('📥 Réponse serveur:', data);
        
        if (!data.success || !data.session_id) {
            if(typeof showToast === 'function'){
                showToast('error', '❌ ' + (data.message || 'Erreur serveur'));
            }
            return false;
        }
        
        // 2. Stocker les informations
        window.LiveVideoSystem.session_id = data.session_id;
        window.LiveVideoSystem.live_id = liveId;
        window.LiveVideoSystem.user_id = userId;
        window.LiveVideoSystem.role = 'client';
        
        console.log('✅ Session créée:', data.session_id);
        if(typeof showToast === 'function'){
            showToast('success', '✅ Demande envoyée! Activation caméra...');
        }
        
        // TRACKER CLIENT: Démarrer le suivi de la demande
        if(typeof ClientInterventionTracker !== 'undefined') {
            ClientInterventionTracker.start(data.session_id, liveId);
        }
        
        // 3. Créer l'interface client
        if (!document.getElementById('live-video-interface')) {
            createClientInterface();
        }
        
        // 4. Afficher l'interface
        const videoInterface = document.getElementById('live-video-interface');
        if (videoInterface) {
            videoInterface.style.display = 'block';
        }
        
        // 5. Attendre 500ms puis démarrer la caméra
        await new Promise(resolve => setTimeout(resolve, 500));
        
        // 6. Démarrer la caméra et créer la peer connection
        const stream = await startCameraAndMic();
        
        // 7. Créer la connexion WebRTC
        await createClientPeerConnection(liveId, data.session_id, stream);
        
        if(typeof showToast === 'function'){
            showToast('info', '✅ En attente du fournisseur...');
        }
        
        return true;
        
    } catch (error) {
        console.error('❌ Erreur clientRequestAndStartIntervention:', error);
        if(typeof showToast === 'function'){
            showToast('error', '❌ Erreur: ' + error.message);
        }
        return false;
    }
}

/**
 * ⭐ DÉMARRER WEBRTC AVEC SESSION EXISTANTE (évite de créer une nouvelle session)
 * Appelé quand le client clique "Commencer" après que le fournisseur a accepté
 */
async function clientStartWebRTCWithExistingSession(liveId, userId, existingSessionId) {
    try {
        console.log('🎬 Client démarre WebRTC avec session existante:', { liveId, userId, sessionId: existingSessionId });
        
        if(typeof showToast === 'function'){
            showToast('info', '🎥 Activation caméra...');
        }
        
        // 1. Utiliser la session existante (PAS de appel à request_intervene.php)
        window.LiveVideoSystem.session_id = existingSessionId;
        window.LiveVideoSystem.live_id = liveId;
        window.LiveVideoSystem.user_id = userId;
        window.LiveVideoSystem.role = 'client';
        
        console.log('✅ Utilisation session existante:', existingSessionId);
        
        // 2. Créer l'interface client si nécessaire
        if (!document.getElementById('live-video-interface')) {
            createClientInterface();
        }
        
        // 3. Afficher l'interface
        const videoInterface = document.getElementById('live-video-interface');
        if (videoInterface) {
            videoInterface.style.display = 'block';
        }
        
        // 4. Attendre 300ms puis démarrer la caméra
        await new Promise(resolve => setTimeout(resolve, 300));
        
        // 5. Démarrer la caméra et créer la peer connection
        const stream = await startCameraAndMic();
        
        // 6. Créer la connexion WebRTC avec la session existante
        await createClientPeerConnection(liveId, existingSessionId, stream);
        
        // 7. Démarrer le polling des commandes du fournisseur
        if(typeof ClientCommandHandler !== 'undefined' && typeof ClientCommandHandler.start === 'function') {
            console.log('👂 Démarrage polling commandes avec session:', existingSessionId);
            ClientCommandHandler.start(existingSessionId, liveId);
        }
        
        if(typeof showToast === 'function'){
            showToast('success', '✅ Connecté! En attente du fournisseur...');
        }
        
        return true;
        
    } catch (error) {
        console.error('❌ Erreur clientStartWebRTCWithExistingSession:', error);
        if(typeof showToast === 'function'){
            showToast('error', '❌ Erreur: ' + error.message);
        }
        return false;
    }
}

/**
 * CRÉER LA CONNEXION WEBRTC CÔTÉ CLIENT
 */
async function createClientPeerConnection(liveId, sessionId, localStream) {
    try {
        console.log('🔗 Création peer connection client');
        
        // Créer la peer connection
        const pc = new RTCPeerConnection(ICE_SERVERS);
        window.LiveVideoSystem.peerConnection = pc;
        
        // Ajouter les tracks locaux
        localStream.getTracks().forEach(track => {
            console.log('➕ Ajout track:', track.kind);
            pc.addTrack(track, localStream);
        });
        
        // Gérer les ICE candidates
        pc.onicecandidate = async (event) => {
            if (event.candidate) {
                console.log('🧊 ICE candidate généré');
                await sendSignal(liveId, sessionId, 'ice-candidate', event.candidate, 'client');
            } else {
                console.log('✅ Tous les ICE candidates générés');
            }
        };
        
        // Gérer le stream distant
        pc.ontrack = (event) => {
            console.log('📺 Stream distant reçu:', event.streams[0]);
            window.LiveVideoSystem.remoteStream = event.streams[0];
            
            const remoteVideo = document.getElementById('remote-video-main');
            if (remoteVideo) {
                remoteVideo.srcObject = event.streams[0];
                
                // Masquer le message de connexion
                const connectingMsg = document.getElementById('connecting-message');
                if (connectingMsg) {
                    connectingMsg.style.display = 'none';
                }
                
                if(typeof showToast === 'function'){
                    showToast('success', '✅ Vidéo connectée!');
                }
            }
        };
        
        // Gérer l'état de connexion
        pc.onconnectionstatechange = () => {
            console.log('🔌 État connexion:', pc.connectionState);
            if (pc.connectionState === 'connected') {
                window.LiveVideoSystem.isConnected = true;
                if(typeof showToast === 'function'){
                    showToast('success', '✅ Connexion établie!');
                }
            } else if (pc.connectionState === 'failed' || pc.connectionState === 'disconnected') {
                if(typeof showToast === 'function'){
                    showToast('warning', '⚠️ Connexion perdue');
                }
            }
        };
        
        // Créer l'OFFER
        console.log('📤 Création de l\'offer...');
        const offer = await pc.createOffer({
            offerToReceiveVideo: true,
            offerToReceiveAudio: true
        });
        
        await pc.setLocalDescription(offer);
        console.log('✅ Local description définie');
        
        // Envoyer l'offer au serveur
        await sendSignal(liveId, sessionId, 'offer', offer, 'client');
        console.log('✅ Offer envoyé au serveur');
        
        // Démarrer la récupération des signaux (answer + ICE)
        startFetchingSignals(liveId, sessionId, 'client');
        
        // DÉMARRER L'ÉCOUTE DES COMMANDES DU FOURNISSEUR
        if(typeof ClientCommandHandler !== 'undefined' && window.ClientCommandHandler) {
            window.ClientCommandHandler.start(sessionId, liveId);
            console.log('👂 ClientCommandHandler démarré pour écouter les commandes');
        }
        
        // DÉMARRER L'ÉCOUTE DES DEMANDES SPECTATEURS
        startSpectatorRequestsPolling(sessionId, liveId, localStream);
        
    } catch (error) {
        console.error('❌ Erreur createClientPeerConnection:', error);
        if(typeof showToast === 'function'){
            showToast('error', '❌ Erreur connexion: ' + error.message);
        }
    }
}

/**
 * FOURNISSEUR: Accepter intervention et se connecter
 */
async function providerAcceptAndConnect(liveId, sessionId, providerId) {
    try {
        console.log('🎬 Fournisseur accepte intervention:', { liveId, sessionId, providerId });
        if(typeof showToast === 'function'){
            showToast('info', '📹 Activation du système de broadcasting...');
        }
        
        // 1. INITIALISER LE SYSTÈME DE BROADCASTING
        if (typeof BroadcastSystem !== 'undefined') {
            console.log('✅ BroadcastSystem trouvé, initialisation...', BroadcastSystem);
            await BroadcastSystem.init(liveId, sessionId, providerId);
            console.log('✅ Système de broadcasting initialisé', {
                liveId: BroadcastSystem.liveId,
                sessionId: BroadcastSystem.sessionId,
                providerId: BroadcastSystem.providerId
            });
        } else {
            console.error('❌ BroadcastSystem NOT trouvé!');
        }
        
        // 2. Stocker les informations
        window.LiveVideoSystem.session_id = sessionId;
        window.LiveVideoSystem.live_id = liveId;
        window.LiveVideoSystem.user_id = providerId;
        window.LiveVideoSystem.role = 'provider';
        
        // 3. Récupérer l'offer du client
        console.log('🔍 Récupération de l\'offer du client...');
        const signals = await fetchSignals(liveId, sessionId, 'provider');
        
        const offerSignal = signals.find(s => s.signal_type === 'offer' && s.sender_role === 'client');
        
        if (!offerSignal) {
            if(typeof showToast === 'function'){
                showToast('info', '⏳ En attente du client...');
            }
            // Réessayer dans 2 secondes
            setTimeout(() => providerAcceptAndConnect(liveId, sessionId, providerId), 2000);
            return;
        }
        
        console.log('✅ Offer reçu du client');
        
        // 4. Créer la peer connection
        await createProviderPeerConnection(liveId, sessionId, offerSignal.signal_data);
        
    } catch (error) {
        console.error('❌ Erreur providerAcceptAndConnect:', error);
        if(typeof showToast === 'function'){
            showToast('error', '❌ Erreur: ' + error.message);
        }
    }
}

/**
 * CRÉER LA CONNEXION WEBRTC CÔTÉ FOURNISSEUR
 */
async function createProviderPeerConnection(liveId, sessionId, offerData) {
    try {
        console.log('🔗 Création peer connection fournisseur');
        
        // Mettre à jour l'état
        const stateEl = document.getElementById('provider-connection-state');
        if(stateEl) stateEl.textContent = 'Création connexion...';
        
        // Créer la peer connection
        const pc = new RTCPeerConnection(ICE_SERVERS);
        window.LiveVideoSystem.peerConnection = pc;
        
        // Gérer les ICE candidates
        pc.onicecandidate = async (event) => {
            if (event.candidate) {
                console.log('🧊 ICE candidate généré');
                await sendSignal(liveId, sessionId, 'ice-candidate', event.candidate, 'provider');
            } else {
                console.log('✅ Tous les ICE candidates générés côté fournisseur');
            }
        };
        
        // IMPORTANT: Gérer le stream distant AVANT de traiter l'offer
        pc.ontrack = (event) => {
            console.log('📺 Track reçu du client:', event.track.kind);
            window.LiveVideoSystem.remoteStream = event.streams[0];
            
            // UTILISER LE NOUVEAU SYSTÈME DE BROADCASTING PROFESSIONNEL
            if (typeof BroadcastSystem !== 'undefined') {
                console.log('✅ Affichage professionnel du client via BroadcastSystem');
                BroadcastSystem.setClientStream(event.streams[0]);
                
                // Mettre à jour les infos du client
                const clientName = document.getElementById('client-name-display');
                const clientPhoto = document.getElementById('client-photo-display');
                if (clientName) {
                    BroadcastSystem.updateClientInfo(clientName.textContent);
                }
            }
            
            // Également afficher chez le client sa propre vidéo via la vidéo distante
            const remoteVideo = document.getElementById('remote-video-main');
            if (remoteVideo) {
                console.log('✅ Assignation du stream à la vidéo client...');
                remoteVideo.srcObject = event.streams[0];
                
                // Masquer le message de connexion
                const connectingMsg = document.getElementById('connecting-message');
                if (connectingMsg) {
                    console.log('✅ Masquage du message de connexion');
                    connectingMsg.style.display = 'none';
                }
                
                if(typeof showToast === 'function'){
                    showToast('success', '✅ Vidéo du fournisseur reçue!');
                }
            }
        };
        
        // Gérer l'état de connexion
        pc.onconnectionstatechange = () => {
            console.log('🔌 État connexion:', pc.connectionState);
            
            const stateEl = document.getElementById('provider-connection-state');
            if(stateEl) stateEl.textContent = pc.connectionState;
            
            if (pc.connectionState === 'connected') {
                window.LiveVideoSystem.isConnected = true;
                console.log('✅ Connexion WebRTC établie!');
                if(typeof showToast === 'function'){
                    showToast('success', '✅ Connexion WebRTC établie!');
                }
            } else if (pc.connectionState === 'failed') {
                console.error('❌ Connexion échouée');
                if(typeof showToast === 'function'){
                    showToast('error', '❌ Erreur de connexion');
                }
                // Connexion échouée = terminer l'appel
                console.log('%c❌ CONNEXION ÉCHOUÉE - TERMINAISON AUTO', 'background: #f00; color: #fff; font-size: 20px;');
                setTimeout(() => {
                    if(typeof window.endCall === 'function') window.endCall();
                }, 1000);
            } else if (pc.connectionState === 'disconnected') {
                console.log('%c⚠️ CONNEXION PERDUE - L\'AUTRE A RACCROCHÉ !', 'background: #f00; color: #fff; font-size: 20px; font-weight: bold;');
                
                // L'autre participant a raccroché = terminer immédiatement
                if(typeof window.endCall === 'function') {
                    console.log('📞 Appel de endCall() suite à déconnexion...');
                    window.endCall();
                } else {
                    console.error('❌ endCall() non trouvé - nettoyage direct');
                    if(typeof window.fullLiveCleanup === 'function') window.fullLiveCleanup();
                }
            }
        };
        
        // Écouter les changements d'état ICE
        pc.onicegatheringstatechange = () => {
            console.log('❄️ État ICE gathering:', pc.iceGatheringState);
        };
        
        pc.oniceconnectionstatechange = () => {
            console.log('🧊 État ICE connection:', pc.iceConnectionState);
        };
        
        // Définir la remote description (l'offer du client)
        console.log('📥 Application de l\'offer du client...');
        if(stateEl) stateEl.textContent = 'Réception offer...';
        
        await pc.setRemoteDescription(new RTCSessionDescription(offerData));
        console.log('✅ Offer appliqué');
        
        // Créer l'ANSWER
        console.log('📤 Création de l\'answer...');
        if(stateEl) stateEl.textContent = 'Création answer...';
        
        const answer = await pc.createAnswer();
        await pc.setLocalDescription(answer);
        
        console.log('✅ Answer créé, envoi au serveur...');
        
        // Envoyer l'answer au serveur
        await sendSignal(liveId, sessionId, 'answer', answer, 'provider');
        console.log('✅ Answer envoyé au serveur');
        
        if(stateEl) stateEl.textContent = 'Échange signaling...';
        
        // Démarrer la récupération des ICE candidates du client
        startFetchingSignals(liveId, sessionId, 'provider');
        
    } catch (error) {
        console.error('❌ Erreur createProviderPeerConnection:', error);
        
        const stateEl = document.getElementById('provider-connection-state');
        if(stateEl) stateEl.textContent = 'Erreur: ' + error.message.substring(0, 20);
        
        if(typeof showToast === 'function'){
            showToast('error', '❌ Erreur connexion: ' + error.message);
        }
    }
}

/**
 * ENVOYER UN SIGNAL AU SERVEUR
 */
async function sendSignal(liveId, sessionId, signalType, signalData, senderRole) {
    try {
        console.log(`📤 Envoi signal [${signalType}] de [${senderRole}]`);
        
        const response = await fetch('../livekite/webrtc_signal.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                live_id: liveId,
                session_id: sessionId,
                signal_type: signalType,
                signal_data: signalData,
                sender_role: senderRole
            })
        });
        
        const data = await response.json();
        if (!data.success) {
            console.error('❌ Erreur envoi signal:', data.message);
        }
        
        return data;
        
    } catch (error) {
        console.error('❌ Erreur sendSignal:', error);
        return { success: false, message: error.message };
    }
}

/**
 * RÉCUPÉRER LES SIGNAUX DU SERVEUR
 */
async function fetchSignals(liveId, sessionId, myRole) {
    try {
        const response = await fetch(`../livekite/webrtc_signal.php?live_id=${liveId}&session_id=${sessionId}&for_role=${myRole}`);
        const data = await response.json();
        
        if (data.success) {
            return data.signals || [];
        }
        
        return [];
        
    } catch (error) {
        console.error('❌ Erreur fetchSignals:', error);
        return [];
    }
}

/**
 * DÉMARRER LA RÉCUPÉRATION PÉRIODIQUE DES SIGNAUX
 */
function startFetchingSignals(liveId, sessionId, myRole) {
    console.log('🔄 Démarrage polling signaux...');
    
    // Arrêter l'ancien interval s'il existe
    if (window.LiveVideoSystem.signalingInterval) {
        clearInterval(window.LiveVideoSystem.signalingInterval);
    }
    
    // Créer un nouveau polling toutes les secondes
    window.LiveVideoSystem.signalingInterval = setInterval(async () => {
        try {
            const signals = await fetchSignals(liveId, sessionId, myRole);
            
            for (const signal of signals) {
                await processSignal(signal);
            }
            
        } catch (error) {
            console.error('❌ Erreur polling:', error);
        }
    }, 1000);
}

/**
 * TRAITER UN SIGNAL REÇU
 */
async function processSignal(signal) {
    try {
        const pc = window.LiveVideoSystem.peerConnection;
        if (!pc) return;
        
        console.log(`📥 Traitement signal [${signal.signal_type}] de [${signal.sender_role}]`);
        
        if (signal.signal_type === 'answer' && pc.signalingState === 'have-local-offer') {
            // Le client reçoit l'answer du fournisseur
            console.log('✅ Réception answer, application...');
            await pc.setRemoteDescription(new RTCSessionDescription(signal.signal_data));
            
        } else if (signal.signal_type === 'ice-candidate') {
            // Ajouter un ICE candidate
            if (pc.remoteDescription) {
                console.log('🧊 Ajout ICE candidate');
                await pc.addIceCandidate(new RTCIceCandidate(signal.signal_data));
            }
        }
        
    } catch (error) {
        console.error('❌ Erreur processSignal:', error);
    }
}

/**
 * ========================
 * SYSTÈME SPECTATEURS
 * ========================
 */

// Stockage des peer connections spectateurs
window.spectatorConnections = window.spectatorConnections || {};
let spectatorPollingInterval = null;

/**
 * Démarrer la surveillance des demandes spectateurs
 */
function startSpectatorRequestsPolling(sessionId, liveId, localStream) {
    console.log('👥 Démarrage surveillance demandes spectateurs');
    
    // Arrêter le polling précédent si existe
    if(spectatorPollingInterval) {
        clearInterval(spectatorPollingInterval);
    }
    
    // Vérifier toutes les 2 secondes
    spectatorPollingInterval = setInterval(async () => {
        try {
            const response = await fetch(`livekite/get_spectator_requests.php?session_id=${sessionId}`);
            const data = await response.json();
            
            if(data.success && data.requests && data.requests.length > 0) {
                console.log(`📥 ${data.requests.length} demande(s) spectateur(s)`);
                
                for(const request of data.requests) {
                    // Créer une offre pour ce spectateur
                    await createOfferForSpectator(request, sessionId, liveId, localStream);
                }
            }
        } catch(error) {
            console.error('❌ Erreur polling spectateurs:', error);
        }
    }, 2000);
    
    console.log('✅ Surveillance spectateurs active');
}

/**
 * Créer une offre WebRTC pour un spectateur
 */
async function createOfferForSpectator(request, sessionId, liveId, localStream) {
    try {
        const spectatorId = request.spectator_id;
        
        // Vérifier si on a déjà une connexion avec ce spectateur
        if(window.spectatorConnections[spectatorId]) {
            console.log(`ℹ️ Connexion déjà existante pour ${spectatorId}`);
            return;
        }
        
        console.log(`🎬 Création offre pour spectateur: ${spectatorId}`);
        
        // Créer une nouvelle peer connection pour ce spectateur
        const pc = new RTCPeerConnection(ICE_SERVERS);
        window.spectatorConnections[spectatorId] = pc;
        
        // Ajouter les tracks locaux
        localStream.getTracks().forEach(track => {
            pc.addTrack(track, localStream);
        });
        
        // Gérer ICE candidates
        pc.onicecandidate = async (event) => {
            if(event.candidate) {
                console.log(`🧊 ICE candidate pour spectateur ${spectatorId}`);
                // TODO: Envoyer ICE au serveur
            }
        };
        
        pc.onconnectionstatechange = () => {
            console.log(`🔌 Spectateur ${spectatorId}: ${pc.connectionState}`);
            if(pc.connectionState === 'connected') {
                console.log(`✅ Spectateur ${spectatorId} connecté!`);
            } else if(pc.connectionState === 'disconnected' || pc.connectionState === 'failed') {
                console.log(`❌ Spectateur ${spectatorId} déconnecté`);
                delete window.spectatorConnections[spectatorId];
            }
        };
        
        // Créer l'offre
        const offer = await pc.createOffer({
            offerToReceiveVideo: false, // Le spectateur ne REÇOIT que
            offerToReceiveAudio: false
        });
        
        await pc.setLocalDescription(offer);
        
        // Envoyer l'offre au serveur
        const response = await fetch('livekite/create_spectator_offer.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                session_id: sessionId,
                spectator_id: spectatorId,
                offer: offer
            })
        });
        
        const data = await response.json();
        if(data.success) {
            console.log(`✅ Offre créée pour spectateur ${spectatorId}`);
            
            // Démarrer l'écoute de l'answer du spectateur
            pollForSpectatorAnswer(spectatorId, sessionId, pc);
        }
        
    } catch(error) {
        console.error('❌ Erreur createOfferForSpectator:', error);
    }
}

/**
 * Surveiller l'answer du spectateur
 */
async function pollForSpectatorAnswer(spectatorId, sessionId, pc) {
    let attempts = 0;
    const maxAttempts = 15;
    
    const checkAnswer = async () => {
        attempts++;
        
        try {
            const response = await fetch(`livekite/get_spectator_answer.php?spectator_id=${spectatorId}&session_id=${sessionId}`);
            const data = await response.json();
            
            if(data.success && data.answer) {
                console.log(`✅ Answer reçue de spectateur ${spectatorId}`);
                await pc.setRemoteDescription(new RTCSessionDescription(data.answer));
                return; // Terminé!
            }
            
            if(attempts < maxAttempts) {
                setTimeout(checkAnswer, 1000);
            }
        } catch(error) {
            console.error('❌ Erreur poll answer:', error);
        }
    };
    
    checkAnswer();
}

/**
 * Arrêter la surveillance spectateurs
 */
function stopSpectatorRequestsPolling() {
    if(spectatorPollingInterval) {
        clearInterval(spectatorPollingInterval);
        spectatorPollingInterval = null;
        console.log('⏹️ Surveillance spectateurs arrêtée');
    }
    
    // Fermer toutes les connexions spectateurs
    for(const spectatorId in window.spectatorConnections) {
        const pc = window.spectatorConnections[spectatorId];
        pc.close();
        delete window.spectatorConnections[spectatorId];
    }
}

console.log('✅ Système WebRTC professionnel chargé');
