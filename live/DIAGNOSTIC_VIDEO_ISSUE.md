# 🔴 DIAGNOSTIC - La vidéo ne démarre pas

## Symptômes rapportés
- ✗ Interface noire chez le fournisseur avec "Intervention en cours"
- ✗ Bouton "Activer camera/micro" et "Terminer intervention" chez le client
- ✗ Aucune vidéo ne démarre
- ✗ Aucun message d'erreur visible

## Causes identifiées

### 🔴 CAUSE 1: LIVEKIT_WS_URL codé en dur sur localhost
**Fichier:** `live/index.php` ligne 5913
```javascript
const LIVEKIT_WS_URL = "ws://localhost:7880";
```

**Problème:** 
- ✗ L'adresse `localhost:7880` ne fonctionne QUE sur la même machine
- ✗ Sur téléphone: `localhost` = le téléphone lui-même (pas votre serveur!)
- ✗ La connexion WebSocket échoue silencieusement

**Solution:** Remplacer `localhost` par l'adresse IP/domaine réel du serveur


### 🔴 CAUSE 2: Serveur LiveKit n'existe pas (probablement)
**Diagnostic:** 
```bash
# Vérifier si le serveur LiveKit tourne sur port 7880
lsof -i :7880    # Linux/Mac
netstat -ano | findstr :7880  # Windows

# Essayer une connexion
curl -i ws://localhost:7880  # Doit retourner une erreur 101 (WebSocket upgrade)
```

**Solution:** Installer et démarrer LiveKit
```bash
# Installer LiveKit (Linux/Mac)
curl -sSL https://get.livekit.io | bash

# Ou utiliser Docker
docker run --rm \
  -p 7880:7880 \
  -p 7881:7881 \
  -p 7882:7882 \
  livekit/livekit-server --dev
```

### 🔴 CAUSE 3: Fichier livekit-client.js vide
**Fichier:** `live/livekit-client.js` (totalement vide)

**Impact:** Aucun (le code charge LiveKit depuis CDN directement)

**Solution:** Supprimer ce fichier inutile


### 🔴 CAUSE 4: LiveKit chargé deux fois
**Fichier:** `live/index.php` lignes 81-83
```html
<script src="livekit-client.js"></script> <!-- ligne 81: fichier VIDE -->
<script src="https://unpkg.com/livekit-client@2.17.2/dist/livekit-client.umd.js"></script> <!-- ligne 82: OK -->
```

**Problème:** Charger deux fois est inutile et peut causer des conflits

**Solution:** Garder seulement le CDN


## 🎯 Étapes pour corriger

### Étape 1: Vérifier l'adresse IP du serveur
```bash
# Trouvez l'IP de votre machine serveur
ipconfig  # Windows
ifconfig  # Linux/Mac
```

### Étape 2: Modifier l'URL LiveKit dans le code
Remplacer:
```javascript
const LIVEKIT_WS_URL = "ws://localhost:7880";
```

Par:
```javascript
const LIVEKIT_WS_URL = "ws://[VOTRE_IP]:7880"; // Ex: ws://192.168.1.100:7880
// Ou si vous avez un domaine:
const LIVEKIT_WS_URL = "ws://votre-domaine.com:7880";
```

### Étape 3: Installer/Démarrer LiveKit

**Option A: Docker (plus facile)**
```bash
docker run --rm \
  -p 7880:7880 \
  -p 7881:7881 \
  -p 7882:7882 \
  livekit/livekit-server --dev
```

**Option B: Installation manuelle**
- Télécharger: https://github.com/livekit/livekit-server/releases
- Démarrer avec: `./livekit-server`


### Étape 4: Nettoyer les fichiers inutiles
```bash
# Supprimer le fichier vide
rm live/livekit-client.js
```

### Étape 5: Tester la connexion WebSocket
Dans la console du navigateur:
```javascript
// Vérifier que WebSocket peut se connecter
const ws = new WebSocket("ws://[VOTRE_IP]:7880");
ws.onopen = () => console.log("✅ Connexion WebSocket OK");
ws.onerror = (err) => console.error("❌ Erreur WebSocket:", err);
```

## 📋 Vérification finale

Après les modifications, testez:

1. **Fournisseur (PC):**
   - Ouvrir la page live comme fournisseur
   - Console doit montrer: `✅ LiveKit already loaded` ou `✅ Script loaded successfully`
   - `✅ Connected to LiveKit room successfully`

2. **Client (Téléphone):**
   - Demander une intervention
   - Autoriser caméra/micro quand demandé
   - Console doit montrer: `📹 Local video attached`

3. **Vérifier les logs côté serveur:**
   - Si LiveKit tourne en terminal, vous devriez voir les logs de connexion
   - Sinon = le serveur n'est pas là!

## 🆘 Si ça ne marche toujours pas

Vérifiez dans la **console du navigateur** (F12) les erreurs:
- `ERR_CONNECTION_REFUSED` = serveur pas accessible
- `WebSocket is closed` = serveur a fermé la connexion
- `401 Unauthorized` = problème de token

Copiez tous les messages d'erreur console et transmettez-les!
