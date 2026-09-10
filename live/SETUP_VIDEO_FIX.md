# 🚀 GUIDE COMPLET - Correction du problème video

## 🔴 Le problème actuel

**Chez le fournisseur (PC):**
- Interface noire avec "Intervention en cours"
- Bouton "Fermer" 
- Aucune vidéo du client n'apparaît

**Chez le client (Téléphone):**
- Boutons "Activer camera/micro" et "Terminer mon intervention"
- La vidéo ne démarre pas même après autorisation

## ✅ Ce qui a été corrigé

1. ✅ **Suppression du fichier `livekit-client.js` inutile** (fichier vide, remplacé par CDN)
2. ✅ **Création de `config_livekit.js`** pour configuration dynamique de l'URL LiveKit
3. ✅ **Remplacement de l'URL codée en dur** par une configuration flexible
4. ✅ **Ajout de divers fichiers de test et diagnostic**

## 🎯 Les 3 étapes pour que ça marche

### ÉTAPE 1: Avoir un serveur LiveKit opérationnel

**Vérifier si le serveur existe:**

**Option A: Docker (RECOMMANDÉ - Plus facile)**
```powershell
# Windows PowerShell

# 1. Installer Docker Desktop si pas encore fait
# Télécharger: https://www.docker.com/products/docker-desktop

# 2. Démarrer LiveKit avec Docker
docker run --rm -d `
  -p 7880:7880 `
  -p 7881:7881 `
  -p 7882:7882 `
  --name livekit-server `
  livekit/livekit-server --dev

# 3. Vérifier que ça tourne
docker ps | findstr livekit-server

# 4. Voir les logs
docker logs livekit-server -f

# 5. Arrêter si besoin
docker stop livekit-server
```

**Option B: Installation manuelle (Linux/Mac)**
```bash
# 1. Télécharger
curl -sSL https://get.livekit.io | bash

# 2. Démarrer
./livekit-server

# Doit afficher quelque chose comme:
# [INFO] Listening on ws://localhost:7880
```

**Vérifier que le serveur répond:**
```powershell
# PowerShell
$host = "localhost"
$port = 7880
$client = New-Object System.Net.Sockets.TcpClient
try {
    $client.Connect($host, $port)
    Write-Host "✅ LiveKit server is running on ${host}:${port}"
} catch {
    Write-Host "❌ LiveKit server NOT running - Error: $_"
}
$client.Close()
```

### ÉTAPE 2: Configurer l'URL LiveKit correcte

**Fichier:** `live/config_livekit.js`

**Scénario A: Localhost (développement local)**
```javascript
// Si vous testez sur le même ordinateur
const LIVEKIT_WS_URL = "ws://localhost:7880";
```

**Scénario B: Réseau interne (PC + Téléphone sur même WiFi)**
```javascript
// 1. Trouver l'IP de votre PC:
// PowerShell: ipconfig | findstr "IPv4"
// Exemple output: IPv4 Address. . . . . . . . . . : 192.168.1.100

// 2. Puis dans config_livekit.js:
const LIVEKIT_WS_URL = "ws://192.168.1.100:7880";
```

**Scénario C: Domaine HTTPS (Production)**
```javascript
// Si vous avez HTTPS et un domaine:
const LIVEKIT_WS_URL = "wss://video.votre-domaine.com";
// ⚠️ IMPORTANT: Doit être en WSS (WebSocket Secure) pour HTTPS!
```

**Scénario D: Utiliser la détection automatique (RECOMMANDÉ)**
```javascript
// Déjà dans config_livekit.js - rien à faire!
// Il détecte automatiquement et utilise votre adresse IP
const LIVEKIT_WS_URL = getDefaultLiveKitUrl();
```

### ÉTAPE 3: Tester la connexion

**Test dans le navigateur:**

1. Ouvrir: `http://votre-site/live/test_livekit_connection.php`
2. Remplir:
   - Host/IP: `192.168.1.100` (ou votre IP)
   - Port: `7880`
3. Cliquer sur "Test Connection"
4. Vérifier les résultats:
   - ✅ `Connection opened!` = Serveur OK
   - ❌ `Connection error!` = Serveur pas accessible
   - ❌ `Connection timeout` = Serveur pas là

**Test en console (F12):**
```javascript
// Ouvrir la console du navigateur (F12)
// Copier/coller ceci:

const ws = new WebSocket("ws://192.168.1.100:7880");
ws.onopen = () => console.log("✅ WebSocket OK!");
ws.onerror = (e) => console.error("❌ WebSocket Error:", e);

// Si ça affiche ✅ WebSocket OK! = tout est bon!
```

## 📋 Vérification finale

Après les modifications, testez le flux complet:

### 1️⃣ FOURNISSEUR (sur PC)

```
- Ouvrir: http://votre-site/live/index.php?seller_id=1&live_id=1
- Console (F12) doit afficher:
  ✅ LiveKit SDK loaded
  ✅ window.LivekitClient: function
  ✅ LIVEKIT_WS_URL: ws://...
  
- Quand client demande intervention:
  ✅ Voir le countdown "5:00"
  ✅ Bouton "Accepter" actif
  
- Après acceptation:
  ✅ "Intervention en cours" visible
  ✅ Video du client devrait s'afficher
  ✅ Console: "📞 Connected to LiveKit room successfully"
```

### 2️⃣ CLIENT (sur Téléphone)

```
- Ouvrir: http://192.168.1.100/... (avec IP, pas localhost!)
- Cliquer "Demander une intervention"
- Autoriser CAMÉRA et MICROPHONE quand demandé
- Console (F12) doit afficher:
  ✅ 🎥 connectClientLiveKit called
  ✅ ✅ Camera and microphone enabled successfully
  ✅ 📹 Video attached to element
  
- Devrait voir:
  ✅ Sa propre vidéo en petit (coin supérieur droit)
  ✅ La vidéo du fournisseur en grand (si fournisseur envoie)
```

## 🆘 Troubleshooting

### Problème: "Connection error!" au test
**Cause:** Serveur LiveKit pas en écoute  
**Solution:**
```powershell
# 1. Vérifier que Docker tourne
docker ps

# 2. Relancer LiveKit
docker restart livekit-server

# 3. Vérifier les logs
docker logs livekit-server
```

### Problème: "Connection timeout"
**Cause 1:** Firewall bloque le port 7880  
**Solution:**
```powershell
# Windows Firewall - Ouvrir port 7880
netsh advfirewall firewall add rule name="LiveKit" dir=in action=allow protocol=tcp localport=7880
```

**Cause 2:** URL est `localhost` depuis le téléphone  
**Solution:** Utiliser l'IP interne: `ws://192.168.x.x:7880`

### Problème: Vidéo du client pas visible chez fournisseur
**Cause:** Le client n'a pas activé sa caméra  
**Solution:** Vérifier console du client pour les erreurs

### Problème: "LIVEKIT_WS_URL is not properly configured"
**Cause:** `config_livekit.js` n'a pas été chargé  
**Solution:** Vérifier que `live/config_livekit.js` existe et est accessible

## 📞 Obtenir l'adresse IP pour le test

**Windows PowerShell:**
```powershell
ipconfig | Select-String "IPv4"
# Chercher la ligne avec votre adresse WiFi
# Exemple: 192.168.1.100
```

**Linux/Mac:**
```bash
ifconfig
# Ou:
hostname -I
```

## ✨ Résumé des fichiers modifiés

| Fichier | Modification |
|---------|--------------|
| `live/config_livekit.js` | ✅ CRÉÉ - Configuration dynamique |
| `live/index.php` | ✅ MODIFIÉ - Charge config_livekit.js |
| `live/test_livekit_connection.php` | ✅ CRÉÉ - Tests de diagnostic |
| `live/DIAGNOSTIC_VIDEO_ISSUE.md` | ✅ CRÉÉ - Guide complet |
| `live/livekit-client.js` | ⚠️ OBSOLÈTE - Peut être supprimé |

## 🎯 Prochaines étapes

1. ✅ **Installer LiveKit** (Docker ou manual)
2. ✅ **Configurer l'URL** dans `config_livekit.js` 
3. ✅ **Tester la connexion** avec `test_livekit_connection.php`
4. ✅ **Tester le flux complet** (fournisseur + client)
5. ✅ **Vérifier les logs** de LiveKit et navigateur

**Si tout est OK:** La vidéo devrait maintenant démarrer des deux côtés! 🎉

## 📞 Support

Si ça ne fonctionne toujours pas:

1. Vérifiez la **console du navigateur (F12)**
2. Cherchez les erreurs en rapport avec:
   - `WebSocket connection failed`
   - `ERR_CONNECTION_REFUSED`
   - `Unauthorized`
3. Copiez/collez **TOUS les messages d'erreur** pour diagnostic
4. Vérifiez les **logs de LiveKit** (terminal/docker)
