/**
 * Configuration LiveKit pour l'application
 * 
 * IMPORTANT: Modifier LIVEKIT_WS_URL selon votre environnement!
 */

// ====== CONFIGURATION LIVEKIT ======

// Déterminer automatiquement l'URL en fonction de l'environnement
function getDefaultLiveKitUrl() {
    const hostname = window.location.hostname;
    const isLocalhost = hostname === 'localhost' || hostname === '127.0.0.1';
    const isSecure = window.location.protocol === 'https:';
    const protocol = isSecure ? 'wss:' : 'ws:';
    
    // Si sur localhost, utiliser localhost:7880
    if (isLocalhost) {
        return `${protocol}//localhost:7880`;
    }
    
    // Sinon, utiliser le même hostname avec port 7880
    // IMPORTANT: Assurez-vous que le port 7880 est accessible depuis l'extérieur!
    return `${protocol}//${hostname}:7880`;
}

// ⚠️  MODIFIER CETTE URL SI NÉCESSAIRE ⚠️
// Format: "ws://ip:port" ou "wss://ip:port" (wss pour HTTPS)
// Exemples:
//   - Localhost: "ws://localhost:7880"
//   - IP interne: "ws://192.168.1.100:7880"
//   - Domaine: "wss://video.monsite.com"
//   - Dynamique: getDefaultLiveKitUrl()

// FORCER localhost pour le développement
const LIVEKIT_WS_URL = "ws://localhost:7880";

console.log('📡 LiveKit URL configured as:', LIVEKIT_WS_URL);

// Valider que l'URL est correcte
if (!LIVEKIT_WS_URL || !LIVEKIT_WS_URL.includes('://')) {
    console.error('❌ LIVEKIT_WS_URL is not properly configured!', LIVEKIT_WS_URL);
    console.error('The URL must be in format: ws://host:port or wss://host:port');
}

// Exporter pour les modules (si utilisé en module)
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { LIVEKIT_WS_URL };
}
