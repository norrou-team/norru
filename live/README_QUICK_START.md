# 🎥 GUIDE RAPIDE - Lancer la vidéo en 5 minutes

## Le problème en 30 secondes
```
🔴 Fournisseur (PC):        Voit interface noire "Intervention en cours"
🔴 Client (Téléphone):      Boutons "Activer caméra" ne font rien
```

## La solution en 30 secondes
```
1. ⏱️  Serveur LiveKit n'existe pas (ou pas accessible)
2. 💻 L'URL est codée en dur sur "localhost" (inaccessible du téléphone)
3. ✅ SOLUTION: Démarrer le serveur + configurer l'URL correcte
```

---

## ✅ 4 ÉTAPES SIMPLES (15 min)

### ÉTAPE 1: Démarrer LiveKit (5 min)
```powershell
# Ouvrir PowerShell et copier/coller:
docker run --rm -d `
  -p 7880:7880 -p 7881:7881 -p 7882:7882 `
  --name livekit-server `
  livekit/livekit-server --dev

# Vérifier:
docker ps | findstr livekit
# Doit afficher le container livekit-server
```

**OU:** Double-cliquer `live/START_LIVEKIT_SERVER.bat`

### ÉTAPE 2: Trouver votre IP (1 min)
```powershell
ipconfig | findstr "IPv4"
# Résultat: 192.168.1.100 (à utiliser)
```

### ÉTAPE 3: Configurer l'URL (2 min)
**Fichier:** `live/config_livekit.js`

Remplacer:
```javascript
const LIVEKIT_WS_URL = "ws://localhost:7880";
```

Par:
```javascript
const LIVEKIT_WS_URL = "ws://192.168.1.100:7880";
// Remplacer 192.168.1.100 par VOTRE IP
```

**Ou utiliser l'automatique (plus facile):**
```javascript
const LIVEKIT_WS_URL = getDefaultLiveKitUrl();
// ✅ Détecte automatiquement
```

### ÉTAPE 4: Tester (2 min)
**Test 1 - WebSocket:**
```javascript
// F12 (console du navigateur) et copier:
const ws = new WebSocket("ws://192.168.1.100:7880");
ws.onopen = () => console.log("✅ OK!");
// Doit afficher: ✅ OK!
```

**Test 2 - Flux complet:**
- PC: `http://localhost/live/index.php?seller_id=1`
- Téléphone: `http://192.168.1.100/live/index.php`
- Client clique "Demander intervention"
- Vidéo devrait démarrer ✅

---

## 🆘 SOS Rapide

| Problème | Solution |
|----------|----------|
| ❌ "Connection refused" | `docker ps` - serveur doit être listé |
| ❌ "LIVEKIT_WS_URL undefined" | Rafraîchir page (Ctrl+F5) |
| ❌ Pas de vidéo | Attendre 2-3s, vérifier console (F12) |
| ❌ "connection timeout" | Vérifier IP est correcte, pas localhost du téléphone |

---

## 📱 Accès depuis téléphone

**❌ NE PAS utiliser:**
```
http://localhost/live/index.php  ← Voir le téléphone lui-même!
```

**✅ UTILISER:**
```
http://192.168.1.100/live/index.php  ← Voir votre PC
```

---

## 🧪 3 Tests rapides

### Test 1: Console du navigateur (F12)
```javascript
// Doit afficher l'URL
console.log(LIVEKIT_WS_URL);
// Résultat: ws://192.168.1.100:7880
```

### Test 2: Page de diagnostic
```
http://votre-site/live/test_livekit_connection.php
```

### Test 3: Vérifier DB
```
http://votre-site/live/check_livekit_db.php
```

---

## ✨ Résultat attendu

### PC (Fournisseur):
```
✅ LiveKit SDK loaded
✅ LIVEKIT_WS_URL: ws://192.168.1.100:7880
✅ Connected to LiveKit room
✅ Voir vidéo du client
```

### Téléphone (Client):
```
✅ Camera and microphone enabled
✅ Video attached to element
✅ Voir interface du fournisseur
✅ Voir sa propre vidéo (coin haut-droit)
```

---

## 📞 Aide supplémentaire

**Fichiers d'aide:**
- 📄 `SETUP_VIDEO_FIX.md` - Guide complet et détaillé
- 📄 `ACTION_RAPIDE.md` - Plan d'action détaillé
- 📄 `DIAGNOSTIC_VIDEO_ISSUE.md` - Diagnostic complet

**Commandes Docker:**
```powershell
# Voir les logs
docker logs -f livekit-server

# Arrêter
docker stop livekit-server

# Redémarrer
docker restart livekit-server
```

---

## ✅ Checklist finale

- [ ] Docker installé
- [ ] `docker run ... livekit-server` lancé
- [ ] `docker ps` affiche livekit-server
- [ ] IP trouvée (ex: 192.168.1.100)
- [ ] `config_livekit.js` modifié avec la bonne IP
- [ ] Console affiche `LIVEKIT_WS_URL: ws://192.168.1.100:7880`
- [ ] Test WebSocket dans console: ✅ OK!
- [ ] PC et téléphone sur même WiFi
- [ ] Fournisseur: voir interface d'intervention
- [ ] Client: voir bouton "Demander intervention"
- [ ] Demander intervention → Vidéo démarre ✅

---

**Durée totale:** ~15 minutes  
**Difficulté:** Facile ⭐⭐  
**Résultat:** Vidéo en direct fonctionnelle! 🎉
