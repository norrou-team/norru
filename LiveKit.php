<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>LiveKit Room</title>
    <style>
        body { font-family: Arial; }
        video {
            width: 300px;
            height: 200px;
            border: 1px solid #ccc;
            margin: 5px;
            background: black;
        }
        #videos {
            display: flex;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>

<h2>LiveKit Room Test</h2>
<button id="startBtn">Rejoindre la room</button>

<div id="videos"></div>

<script src="./livekit-client.js"></script>

<script>
const { Room, createLocalTracks } = LivekitClient;

const startBtn = document.getElementById('startBtn');
const videosContainer = document.getElementById('videos');

let room;

function addVideoTrack(track, participantId) {
    const el = track.attach();
    el.setAttribute("data-participant", participantId);
    videosContainer.appendChild(el);
}

function removeParticipantVideos(participantId) {
    document.querySelectorAll(`[data-participant="${participantId}"]`)
        .forEach(el => el.remove());
}

startBtn.addEventListener('click', async () => {

    startBtn.disabled = true;

    try {
        // Détecter si getUserMedia est disponible (HTTPS ou localhost uniquement)
        const canPublish = navigator.mediaDevices && navigator.mediaDevices.getUserMedia;
        
        if (!canPublish) {
            console.log("⚠️ Mode viewer uniquement (getUserMedia non disponible - utilisez HTTPS)");
        }

        // 1. Vérifier les permissions média si disponible
        let hasMediaPermissions = false;
        if (canPublish) {
            try {
                console.log("🎥 Demande des permissions caméra/micro...");
                const stream = await navigator.mediaDevices.getUserMedia({
                    audio: true,
                    video: true
                });
                console.log("✅ Permissions accordées");
                stream.getTracks().forEach(track => track.stop());
                hasMediaPermissions = true;
            } catch (mediaErr) {
                console.warn("⚠️ Impossible d'accéder aux médias:", mediaErr.message);
                console.log("📺 Connexion en mode spectateur seulement");
            }
        }
        
        // 2. Obtenir le token
        console.log("🔑 Obtention du token...");
        
        // Détecter l'URL du serveur LiveKit
        const isLocalhost = window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';
        const livekitUrl = isLocalhost 
            ? 'ws://localhost:7880' 
            : `ws://${window.location.hostname}:7880`;
        
        console.log("🌐 URL LiveKit:", livekitUrl);
        
        const tokenResponse = await fetch('generate-token.php?room=room1&user=' + Math.random().toString(36).substring(2));
        const tokenData = await tokenResponse.json();
        console.log("✅ Token obtenu");

        // 3. Créer la room
        room = new Room({
            adaptiveStream: false,
            dynacast: false,
            videoCaptureDefaults: {
                resolution: { width: 640, height: 480 }
            }
        });

        // 4. Écouter les événements
        room.on('disconnected', (reason) => {
            console.log("❌ Déconnecté:", reason);
        });

        room.on('reconnecting', () => {
            console.log("🔄 Reconnexion...");
        });

        room.on('connectionStateChanged', (state) => {
            console.log("🔌 État connexion:", state);
        });

        room.on('connected', async () => {
            console.log("✅ Connecté à la room!");
            
            // Publier les médias uniquement si disponibles
            if (hasMediaPermissions) {
                try {
                    console.log("📹 Création des tracks locaux...");
                    const tracks = await createLocalTracks({
                        audio: true,
                        video: { resolution: { width: 640, height: 480 } }
                    });

                    for (const track of tracks) {
                        console.log("📤 Publication:", track.kind);
                        await room.localParticipant.publishTrack(track);
                        addVideoTrack(track, room.localParticipant.identity);
                    }
                } catch (trackErr) {
                    console.warn("⚠️ Erreur création tracks:", trackErr);
                }
            } else {
                console.log("👀 Mode spectateur - vous pouvez voir les autres participants");
            }
        });

        room.on('trackSubscribed', (track, publication, participant) => {
            console.log("📥 Track reçu:", track.kind, "de", participant.identity);
            addVideoTrack(track, participant.identity);
        });

        room.on('participantDisconnected', participant => {
            console.log("👋 Participant déconnecté:", participant.identity);
            removeParticipantVideos(participant.identity);
        });

        // 5. Se connecter
        console.log("🔗 Connexion à", livekitUrl);
        await room.connect(livekitUrl, tokenData.token);
        
    } catch (err) {
        console.error("❌ ERREUR:", err);
        
        // Messages d'erreur plus clairs
        let errorMsg = "Erreur de connexion";
        if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
            errorMsg = "❌ Permissions caméra/micro refusées. Vous pouvez quand même rejoindre en mode spectateur.";
        } else if (err.message && err.message.includes('pc connection')) {
            errorMsg = "❌ Impossible d'établir la connexion WebRTC. Vérifiez que le serveur LiveKit est accessible depuis votre réseau.";
        } else if (err.message && err.message.includes('getUserMedia')) {
            errorMsg = "⚠️ Accès média non disponible. Utilisez HTTPS ou rejoignez en mode spectateur.";
        } else {
            errorMsg = "❌ " + (err.message || err.toString());
        }
        
        alert(errorMsg);
        startBtn.disabled = false;
    }
});
</script>

</body>
</html>