# 🔧 Guide Résolution Problèmes Système Intervention

## ❌ Problème 1: Demandes restent à 0

### Vérifier:

1. **Fournisseur initialisé?**
   - Ouvrez: http://localhost/livekite/diagnostic.html
   - Vérifiez "WebRTC Provider"
   - Doit montrer: "ProviderInterventionManager disponible"

2. **Demandes en BD?**
   - Dans diagnostic.html, cliquez "Voir Demandes"
   - Doit voir les sessions created par client

3. **API répond?**
   ```
   http://localhost/livekite/get_intervention_requests.php?live_id=1&provider_id=1
   ```
   - Doit retourner JSON valide
   - Si erreur, vérifier live_events.log

### Solutions:

```javascript
// Vérifier que le fournisseur est initialisé:
if(typeof IS_OWNER !== 'undefined') {
    console.log('IS_OWNER =', IS_OWNER);
    console.log('SELLER_ID =', SELLER_ID);
    console.log('LIVE_ID =', LIVE_ID);
}

// Dans console du navigateur:
ProviderInterventionManager.liveId // Doit pas être null
ProviderInterventionManager.providerId // Doit pas être null
```

---

## ❌ Problème 2: Client n'affiche pas la vidéo du fournisseur

### Vérifier:

1. **Client peut voir son propre flux?**
   - Clique "Demander à intervenir"
   - Doit voir sa caméra (selfie) dans le coin inférieur
   - Si non → problème avec `startCameraAndMic()`

2. **WebRTC se connecte?**
   - Ouvrez: http://localhost/livekite/logs.html
   - Attendez la connexion
   - Cherchez dans les logs:
     - `📤 Envoi signal [offer]` (client envoie)
     - `📤 Envoi signal [answer]` (fournisseur répond)
     - `🔗 Création peer connection` messages
     - `📺 Track reçu` messages

3. **Élement vidéo existe?**
   ```javascript
   // Dans console du navigateur:
   document.getElementById('remote-video-main') // Client
   document.getElementById('provider-remote-video') // Fournisseur
   ```

### Solutions:

**Si client ne voit pas la vidéo du fournisseur:**

```javascript
// Vérifier la peer connection:
console.log('Peer Connection State:', 
    window.LiveVideoSystem.peerConnection?.connectionState);

console.log('Remote Stream:', 
    window.LiveVideoSystem.remoteStream);

// Vérifier l'élément vidéo:
const video = document.getElementById('remote-video-main');
console.log('Video srcObject:', video?.srcObject);
console.log('Video playing:', video?.currentTime);
```

**Si WebRTC ne se connecte pas:**
- Vérifier que `sendSignal()` fonctionne (logs)
- Vérifier que `webrtc_signal.php` retourne JSON
- Vérifier que `startFetchingSignals()` reçoit les signaux

---

## ❌ Problème 3: Interface fournisseur ne montre rien

### Vérifier:

1. **Fournisseur voit l'interface de connexion?**
   - Message "Connexion au client..." doit apparaître
   - Si non → `createProviderInterface()` ne s'exécute pas

2. **État WebRTC affiche?**
   - Le message doit afficher: "État: En attente" (qui change)
   - Si reste "En attente" → WebRTC ne progresse pas

### Solutions:

Ouvrez le diagnostic HTML et suivez les états.

---

## 🔍 Outils de Diagnostic

### 1. Diagnostic Complet
```
http://localhost/livekite/diagnostic.html
```
- ✅ Vérifier la configuration système
- ✅ Voir les sessions en BD
- ✅ Voir les demandes pending
- ✅ Vérifier les fonctions WebRTC

### 2. Logs Temps Réel
```
http://localhost/livekite/logs.html
```
- Capture tous les console.log/error/warn
- Scrolle automatiquement
- Limite à 10000 lignes
- Pause/Resume possibles

### 3. Test Intervention System
```
http://localhost/livekite/test_intervention_system.html
```
- Simulez le flux complet
- Testez client/provider séparément

### 4. Debug Sessions
```
http://localhost/livekite/debug_sessions.php
```
- Liste toutes les sessions
- Compte par statut
- Nettoyage automatique

---

## 📋 Checklist Débogage

### Client demande:
- [ ] Live ID détecté (LIVE_ID > 0)
- [ ] Client ID détecté (CURRENT_CUST_ID > 0)
- [ ] Caméra s'active (message "📷 Activation caméra")
- [ ] Session créée en BD (debug_sessions.php)
- [ ] Événement `request_intervene` en BD
- [ ] `ClientInterventionTracker` s'initialise
- [ ] Widget de suivi apparaît en bas à gauche
- [ ] Widget poll toutes les secondes

### Fournisseur reçoit:
- [ ] Fournisseur est owner (IS_OWNER = true)
- [ ] `ProviderInterventionManager` initialisé
- [ ] Panneau "📞 Demandes" apparaît en haut à droite
- [ ] Panneau poll toutes les 2 secondes
- [ ] Demande apparaît avec avatar/nom/temps
- [ ] Boutons "Accepter" / "Refuser" visibles

### Fournisseur accepte:
- [ ] Status change en BD à `active`
- [ ] Événement `intervention_accepted` créé
- [ ] Interface fournisseur s'affiche
- [ ] Message "Connexion au client..." apparaît
- [ ] État WebRTC change de "En attente" → "Création connexion" → "Échange signaling"

### WebRTC se connecte:
- [ ] Logs montrent `offer` envoyé (client)
- [ ] Logs montrent `answer` reçu (provider)
- [ ] Logs montrent ICE candidates échangés
- [ ] État change à `connected`
- [ ] Client voit vidéo fournisseur
- [ ] Fournisseur voit vidéo client

---

## 🚨 Erreurs Courantes

### "Demandes restent à 0"
- **Cause**: ProviderInterventionManager ne poll pas
- **Solution**: Vérifier que `IS_OWNER = true` dans le HTML
- **Debug**: Vérifier `ProviderInterventionManager.liveId` en console

### "Connexion en cours patientez... " ne disparaît pas
- **Cause**: `ontrack` n'est jamais appelé
- **Solution**: Vérifier que WebRTC envoie bien les signaux
- **Debug**: Vérifier les logs pour "📺 Track reçu"

### "Invalid JSON" erreur
- **Cause**: PHP retourne du HTML au lieu de JSON
- **Solution**: Vérifier live_events.log pour les erreurs PHP
- **Debug**: Ouvrir l'URL PHP directement dans le navigateur

### "Erreur de permission caméra"
- **Cause**: Pas d'HTTPS sur mobile
- **Solution**: Utiliser ngrok ou configurer HTTPS
- **Debug**: Vérifier CONFIG_HTTPS_MOBILE.md

---

## 📞 Support

1. **Ouvrez diagnostic.html**
2. **Ouvrez logs.html** dans un autre onglet
3. **Reproduisez le problème**
4. **Regardez les messages d'erreur** dans les logs
5. **Vérifiez live_events.log** côté serveur

```bash
# Voir les logs en temps réel
tail -f htdocs/EVANTO/KIMRAH/live_events.log
```

---

**État actuel**: Tous les systèmes en place. Diagnostic pour identifier le problème exact.
