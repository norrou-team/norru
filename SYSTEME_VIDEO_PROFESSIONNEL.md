# 🎥 SYSTÈME VIDÉO PROFESSIONNEL - Guide Complet

## 📋 Vue d'ensemble

Ce système permet des vidéos en direct **peer-to-peer** entre clients et fournisseurs, avec une interface **ultra-professionnelle** style Instagram/TikTok/Telegram.

### ✨ Caractéristiques principales

- ✅ **WebRTC natif** - Aucun serveur externe requis
- ✅ **Interface moderne** - Design Instagram/TikTok avec animations fluides
- ✅ **Peer-to-peer** - Connexion directe entre client et fournisseur
- ✅ **Responsive** - Fonctionne sur PC et mobile
- ✅ **Signaling via MySQL** - Utilise la base de données existante

---

## 🔧 Architecture Technique

### Composants

1. **professional_video_ui.js** - Interface utilisateur professionnelle
2. **webrtc_system.js** - Logique WebRTC avec signaling
3. **webrtc_signal.php** - Serveur de signaling (stocke offer/answer/ICE)
4. **request_intervene.php** - Création de session d'intervention
5. **end_intervention.php** - Terminaison de session
6. **ajax_live_activity.php** - Gestion des événements (modifié)

### Base de données

#### Table `tbl_live_sessions`
```sql
- session_id (PK, AUTO_INCREMENT)
- live_id (INT)
- client_id (INT)
- provider_id (INT)
- room_name (VARCHAR)
- status (ENUM: 'pending', 'active', 'ended')
- created_at, started_at, ended_at (DATETIME)
```

#### Table `tbl_webrtc_signals`
```sql
- signal_id (PK, AUTO_INCREMENT)
- live_id (INT)
- session_id (INT)
- signal_type (ENUM: 'offer', 'answer', 'ice-candidate')
- signal_data (JSON)
- sender_role (ENUM: 'client', 'provider')
- created_at (DATETIME)
```

---

## 🚀 Flux d'utilisation

### Étape 1: Client demande intervention

**Action**: Client clique sur "Demander à intervenir"

**Processus**:
```javascript
requestToIntervene(liveId, button)
  → clientRequestAndStartIntervention(liveId, userId)
    1. POST ../livekite/request_intervene.php
       → Crée session dans tbl_live_sessions
       → Retourne {session_id, provider_id}
    
    2. Affiche l'interface vidéo client
    
    3. Démarre la caméra
       → startCameraAndMic()
    
    4. Crée la peer connection WebRTC
       → createClientPeerConnection(liveId, sessionId, stream)
       → Génère OFFER
       → POST webrtc_signal.php (type: 'offer', sender: 'client')
    
    5. Démarre le polling pour recevoir ANSWER
       → fetchSignals() toutes les 1 seconde
```

**Interface Client**:
- Plein écran avec vidéo distante (fournisseur)
- Petit aperçu local en haut à droite (miroir)
- Boutons flottants: 🎤 Micro | 📹 Caméra | 🔄 Flip | 📞 Terminer
- Message "Connexion en cours..." jusqu'à réception du stream

### Étape 2: Fournisseur accepte

**Action**: Fournisseur clique sur "✅ Accepter"

**Processus**:
```javascript
handleInterveneAction(reqId, custId, 'accepted', container)
  1. POST ajax_live_activity.php
     → Action: 'intervention_accepted'
     → Récupère session_id de tbl_live_sessions
     → Met à jour status = 'active'
     → Retourne {session_id} dans payload
  
  2. providerAcceptAndConnect(liveId, sessionId, providerId)
     → Affiche interface vidéo fournisseur
     → GET webrtc_signal.php (cherche OFFER du client)
     → Crée peer connection
     → Génère ANSWER
     → POST webrtc_signal.php (type: 'answer', sender: 'provider')
     → Démarre polling pour recevoir ICE candidates
```

**Interface Fournisseur**:
- Plein écran avec vidéo du client
- Header avec badge "🔴 EN DIRECT" et bouton fermer
- Message "Connexion au client..." jusqu'à réception du stream

### Étape 3: Échange ICE candidates

**WebRTC Process**:
```
Client                          Server                      Provider
  |                               |                              |
  | ------ offer ----------------> |                              |
  |                               | <-------- GET signals ------- |
  |                               | -------- answer -------------> |
  | <----- GET signals ---------- |                              |
  | ------ ice-candidate --------> |                              |
  |                               | <-------- ice-candidate ----- |
  | <----- ice-candidate --------- |                              |
  |                               | -------- ice-candidate -----> |
  |                                                                |
  | <=================== Connexion P2P établie ==================> |
```

**Résultat**: Connexion directe établie, les streams audio/vidéo circulent sans passer par le serveur.

---

## 🎨 Interface Utilisateur

### Design Moderne

#### Client (Mobile/PC)
```
┌──────────────────────────────────┐
│  🔴 LIVE         📹 (Preview)   │  ← Header avec badge + aperçu local
│                                  │
│                                  │
│    VIDEO FOURNISSEUR             │  ← Vidéo distante plein écran
│      (Plein écran)               │
│                                  │
│                                  │
│  ┌─────┐  ┌─────┐  ┌─────┐      │
│  │ 🎤  │  │ 📹  │  │ 🔄  │  📞  │  ← Boutons flottants
│  └─────┘  └─────┘  └─────┘      │
└──────────────────────────────────┘
```

#### Fournisseur (PC)
```
┌──────────────────────────────────┐
│ 🔴 EN DIRECT           ✕        │  ← Header avec fermeture
│                                  │
│                                  │
│      VIDEO CLIENT                │  ← Vidéo client plein écran
│    (Contient l'objet)            │
│                                  │
│                                  │
└──────────────────────────────────┘
```

### Animations

- **Fade In**: Apparition douce des éléments
- **Pulse**: Animation du badge LIVE
- **Slide Up**: Toast notifications
- **Spin**: Loader de connexion
- **Scale**: Hover sur boutons

### Couleurs

- **Primary**: `#6366f1` (Indigo) - Boutons principaux
- **Success**: `#16a34a` (Vert) - Acceptation
- **Error**: `#ef4444` (Rouge) - Refus/Terminer
- **Warning**: `#f59e0b` (Orange) - Attente
- **Background**: Dégradés noirs avec transparence

---

## 🔒 Sécurité

### Authentification
- Utilise les sessions PHP existantes
- Vérifie `$_SESSION['customer']['cust_id']`
- Validation côté serveur de tous les paramètres

### Isolation des signaux
- Chaque signal lié à un `session_id` unique
- Seuls client et provider de cette session peuvent échanger
- Nettoyage automatique après terminaison

### Validation des données
```php
// Toutes les entrées sont validées
$live_id = intval($_POST['live_id']);
$session_id = intval($_POST['session_id']);

// Vérification des permissions
if($currentUser != $expectedUser) exit;
```

---

## 📊 Monitoring & Debug

### Console Logs

**Client**:
```
🎬 Client demande intervention: {liveId, userId}
✅ Session créée: ABC123
📹 Activation de la caméra...
✅ Caméra et micro activés!
🔗 Création peer connection client
📤 Création de l'offer...
✅ Offer envoyé au serveur
📥 Traitement signal [answer] de [provider]
✅ Réception answer, application...
🧊 Ajout ICE candidate
📺 Stream distant reçu
✅ Connexion établie!
```

**Fournisseur**:
```
🎬 Fournisseur accepte intervention: {liveId, sessionId}
✅ Session ID trouvé dans la réponse: ABC123
🔍 Récupération de l'offer du client...
✅ Offer reçu du client
🔗 Création peer connection fournisseur
📥 Application de l'offer du client...
📤 Création de l'answer...
✅ Answer envoyé au serveur
📺 Stream client reçu
✅ Connexion établie!
```

### Fichier de log
```php
// live_events.log contient tous les événements
{
  "ts": 1234567890,
  "note": "insert_accept",
  "session_id": 42,
  "live_id": 15,
  "provider_id": 7,
  "client_id": 123
}
```

### Vérification Database

```sql
-- Sessions actives
SELECT * FROM tbl_live_sessions WHERE status='active';

-- Signaux récents
SELECT * FROM tbl_webrtc_signals 
WHERE created_at > NOW() - INTERVAL 5 MINUTE 
ORDER BY created_at DESC;

-- Événements du live
SELECT * FROM tbl_live_events 
WHERE live_id=15 AND event_action LIKE 'intervention%'
ORDER BY created_at DESC;
```

---

## 🛠️ Dépannage

### "Session ID manquant"

**Cause**: Le flux de création de session n'a pas fonctionné

**Solution**:
1. Vérifier que `request_intervene.php` retourne bien `session_id`
2. Vérifier dans `tbl_live_sessions` si la session existe
3. Regarder les logs dans `live_events.log`

```sql
-- Vérifier les sessions
SELECT * FROM tbl_live_sessions 
WHERE live_id=? AND client_id=? 
ORDER BY created_at DESC LIMIT 1;
```

### "Table tbl_webrtc_signals vide"

**Cause**: Les signaux ne sont pas envoyés/stockés

**Solution**:
1. Vérifier que `webrtc_signal.php` est accessible
2. Tester manuellement:
```javascript
fetch('../livekite/webrtc_signal.php', {
  method: 'POST',
  body: JSON.stringify({
    live_id: 1,
    session_id: 1,
    signal_type: 'test',
    signal_data: {},
    sender_role: 'client'
  })
})
```

### Vidéo ne démarre pas

**Causes possibles**:
1. Permissions caméra/micro non accordées
2. Navigateur ne supporte pas WebRTC
3. ICE candidates bloqués par firewall

**Solution**:
```javascript
// Tester les permissions
navigator.mediaDevices.getUserMedia({video:true, audio:true})
  .then(stream => console.log('✅ OK'))
  .catch(err => console.error('❌', err));

// Vérifier WebRTC
console.log('RTCPeerConnection:', typeof RTCPeerConnection);
```

### Connexion ne s'établit pas

**Cause**: Signaling incomplet ou ICE échoue

**Solution**:
1. Vérifier que STUN servers sont accessibles
2. Vérifier la table `tbl_webrtc_signals`:
```sql
SELECT signal_type, sender_role, created_at 
FROM tbl_webrtc_signals 
WHERE session_id=? 
ORDER BY created_at;
-- Doit contenir: offer (client), answer (provider), ice-candidate (x2)
```

---

## 🎯 Points clés du succès

### ✅ Ce qui fonctionne

1. **Pas de serveur externe** - Tout passe par MySQL
2. **Signaling simple** - Polling toutes les 1 seconde
3. **Session_id comme clé** - Lie tous les éléments ensemble
4. **Interface intuitive** - Un seul clic pour démarrer
5. **WebRTC natif** - Rapide et fiable

### ⚠️ Limitations

1. **Polling** - Latence de 1 seconde pour le signaling (acceptable)
2. **Pas de TURN** - Si les deux sont derrière NAT strict, peut échouer
3. **Pas de recording** - Enregistrement vidéo non implémenté
4. **1-to-1 seulement** - Pas de multicast (1 client + 1 fournisseur)

### 🚀 Améliorations futures possibles

- Utiliser WebSocket au lieu de polling pour signaling instantané
- Ajouter un serveur TURN pour NAT traversal complet
- Implémenter l'enregistrement des sessions
- Ajouter chat texte pendant la vidéo
- Support multi-participants (WebRTC SFU)

---

## 📱 Compatibilité

### Navigateurs supportés
- ✅ Chrome 90+ (PC, Android)
- ✅ Firefox 88+
- ✅ Safari 15+ (iOS, macOS)
- ✅ Edge 90+
- ❌ Internet Explorer (non supporté)

### Systèmes
- ✅ Windows 10/11
- ✅ macOS 10.15+
- ✅ Android 8+
- ✅ iOS 14+

---

## 📞 Support

En cas de problème:

1. Vérifier la console browser (F12)
2. Vérifier `live_events.log`
3. Vérifier les tables MySQL
4. Tester avec différents navigateurs
5. Vérifier les permissions caméra/micro

---

**Version**: 1.0  
**Dernière mise à jour**: 2024  
**Auteur**: Système Vidéo Professionnel
