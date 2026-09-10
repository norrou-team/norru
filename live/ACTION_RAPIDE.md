# 🎯 PLAN D'ACTION IMMÉDIAT

## Votre problème
> La vidéo ne démarre pas du côté fournisseur et client - interface noire côté fournisseur, boutons inactifs côté client

## Cause trouvée
❌ **Serveur LiveKit n'est pas en écoute** ou **URL incorrecte** (codée en dur sur `localhost:7880`)

---

## ✅ SOLUTIONS RAPIDES À FAIRE MAINTENANT

### 1️⃣ DÉMARRER LIVEKIT SERVER (5 min)

**Windows - Méthode facile (Docker):**
```
1. Installer Docker Desktop: https://www.docker.com/products/docker-desktop
2. Double-cliquer: live/START_LIVEKIT_SERVER.bat
3. Le serveur démarre automatiquement
```

**Ou manuellement dans PowerShell:**
```powershell
docker run --rm -d `
  -p 7880:7880 -p 7881:7881 -p 7882:7882 `
  --name livekit-server `
  livekit/livekit-server --dev
```

**Vérifier que ça marche:**
```powershell
# Doit afficher un container en cours d'exécution
docker ps | findstr livekit

# Ou tester dans le navigateur:
# http://votre-ip-pc:7880 (doit répondre)
```

### 2️⃣ CONFIGURER L'URL CORRECTE (2 min)

**Fichier:** `live/config_livekit.js`

**Trouver votre IP:**
```powershell
ipconfig | findstr "IPv4"
# Cherchez une ligne comme: 192.168.x.x ou 10.0.x.x
```

**Modifier config_livekit.js:**
```javascript
// Option 1: Localhost (si PC et téléphone = même machine)
const LIVEKIT_WS_URL = "ws://localhost:7880";

// Option 2: IP interne (si sur même WiFi)
// Remplacer 192.168.1.100 par VOTRE IP
const LIVEKIT_WS_URL = "ws://192.168.1.100:7880";

// Option 3: Automatique (RECOMMANDÉ)
const LIVEKIT_WS_URL = getDefaultLiveKitUrl();
```

### 3️⃣ TESTER LA CONNEXION (1 min)

**Dans le navigateur:**
```
Ouvrir: http://votre-site/live/test_livekit_connection.php
- Remplir avec votre IP
- Cliquer "Test Connection"
- Doit afficher: ✅ Connection opened!
```

**Ou en console (F12):**
```javascript
const ws = new WebSocket("ws://192.168.1.100:7880");
ws.onopen = () => console.log("✅ OK!");
ws.onerror = (e) => console.error("❌ Erreur:", e);
```

---

## 🧪 TESTER LE FLUX COMPLET

### Sur PC (Fournisseur):
1. Ouvrir: `http://localhost/live/index.php?seller_id=1`
2. Console (F12) - chercher:
   - ✅ `LiveKit SDK loaded`
   - ✅ `LIVEKIT_WS_URL: ws://...` (pas `undefined`)

### Sur Téléphone (Client):
1. Ouvrir: `http://192.168.1.100/live/index.php` (IMPORTANT: IP, pas localhost!)
2. Cliquer "Demander une intervention"
3. Autoriser CAMÉRA et MICROPHONE
4. Console - chercher:
   - ✅ `Camera and microphone enabled successfully`
   - ✅ `Video attached to element`

---

## 🚨 SI ÇA NE MARCHE TOUJOURS PAS

### Erreur: "Connection refused"
```
❌ = Serveur LiveKit ne tourne pas
✅ = Lancer: docker run ... (voir étape 1)
```

### Erreur: "LIVEKIT_WS_URL is not properly configured"
```
❌ = config_livekit.js non chargé
✅ = Vérifier que live/config_livekit.js existe
✅ = Rafraîchir la page (Ctrl+F5 hard refresh)
```

### Erreur: "WebSocket connection closed"
```
❌ = Token invalide ou session expirée
✅ = Vérifier fichiers PHP: get_client_token.php, get_viewer_token.php
✅ = Vérifier que table tbl_live_sessions existe
```

### Vidéo ne s'affiche pas mais pas d'erreur
```
❌ = Les deux côtés ne se voient pas
✅ = Vérifier qu'il y a au moins 2 utilisateurs (fournisseur + client)
✅ = Attendre 2-3 secondes après connexion
✅ = Vérifier la bande passante (réseau lent?)
```

---

## 📞 INFORMATIONS UTILES

**Fichiers modifiés:**
- ✅ `live/config_livekit.js` - Configuration (créé)
- ✅ `live/index.php` - Chargement config (modifié)
- ✅ `live/test_livekit_connection.php` - Tests (créé)
- ✅ `live/SETUP_VIDEO_FIX.md` - Guide complet (créé)

**Commandes utiles:**
```powershell
# Voir les logs
docker logs -f livekit-server

# Arrêter le serveur
docker stop livekit-server

# Redémarrer
docker restart livekit-server

# Tout arrêter
docker stop livekit-server
docker rm livekit-server
```

**Ports utilisés:**
- 7880 = WebSocket (clients vidéo)
- 7881 = HTTP (gestion)
- 7882 = Metrics (monitoring)

---

## ⏱️ TEMPS TOTAL ESTIMÉ: 15 minutes

1. **Docker** (5 min) - Installer et lancer
2. **Config** (2 min) - Modifier URL
3. **Test** (1 min) - Vérifier connexion
4. **Flux complet** (5 min) - Tester fournisseur + client

**Puis ça devrait marcher!** 🎉

---

**Questions?**
- Tous les logs sont en console (F12)
- Fichier `SETUP_VIDEO_FIX.md` pour aide détaillée
- Fichier `test_livekit_connection.php` pour diagnostic
