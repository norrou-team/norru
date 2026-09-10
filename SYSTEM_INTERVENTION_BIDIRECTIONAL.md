# 🎬 SYSTÈME D'INTERVENTION BIDIRECTIONNEL - FLUX COMPLET

## 📋 Résumé du système

Système professionnel YouTube Live-grade permettant:
- 📲 Client requiert une intervention
- 🎥 Fournisseur accepte et voit le client
- 📞 Fournisseur contrôle caméra/micro du client
- 🔗 Bidirectionnel: client ou fournisseur peut terminer

---

## 🔄 FLUX D'UNE INTERVENTION COMPLÈTE

### PHASE 1: CLIENT DEMANDE INTERVENTION
```
1. Client click "Demander assistance"
   ↓
2. clientRequestAndStartIntervention() (webrtc_system.js:21)
   ├─ POST → request_intervene.php
   ├─ Créer session dans tbl_live_sessions
   ├─ Démarrer caméra/micro
   ├─ Créer ClientInterventionTracker.start()
   ├─ Créer interface client
   └─ Créer ClientCommandHandler.start() 👈 CLIENT ÉCOUTE LES COMMANDES
   
3. ClientInterventionTracker poll check_intervention_status.php
   ├─ État = 'pending'
   ├─ Message: "En attente du fournisseur"
   └─ Après 3s: afficher message (décalage pour UX)
```

**Fichiers importants:**
- [request_intervene.php](livekite/request_intervene.php) - Crée la session
- [client_intervention_tracker.js](live/client_intervention_tracker.js) - Poll le statut
- [webrtc_system.js](live/webrtc_system.js#L21) - Dém.

### PHASE 2: FOURNISSEUR ACCEPTE

```
1. Fournisseur see request via provider_intervention_manager.js
   
2. Fournisseur click "Accepter"
   ↓
3. handle_intervention.php
   ├─ Update session status = 'active'
   ├─ Stocker provider_id
   └─ Log event

4. Fournisseur: providerAcceptAndConnect() (webrtc_system.js:206)
   ├─ BroadcastSystem.init(liveId, sessionId, providerId)
   │  └─ Créer interface YouTube-style avec 3 boutons
   ├─ Créer peer connection
   └─ Afficher contrôles: 📹 🎤 📞

5. Client: checkStatus() reçoit status = 'active'
   ├─ Masquer "En attente du fournisseur"
   └─ Afficher "Commencer" button
```

**Fichiers importants:**
- [broadcast_system.js](live/broadcast_system.js) - Interface YouTube-style
- [provider_intervention_manager.js](live/provider_intervention_manager.js) - Affiche les demandes

### PHASE 3: VIDÉO CONNECTÉE

```
1. WebRTC Peer-to-peer connection établie
   ├─ Client: localStream + remoteStream (vidéo provider)
   └─ Fournisseur: localStream + remoteStream (vidéo client)

2. ClientCommandHandler poll get_client_commands.php
   ├─ Interval: 500ms
   ├─ Reçoit: camera_on, camera_off, mic_on, mic_off, intervention_end
   └─ Exécute les commandes

3. BroadcastSystem active pour afficher:
   ├─ LIVE badge (rouge pulsant)
   ├─ Viewer count
   ├─ Client avatar + nom
   └─ 3 boutons contrôle
```

**Fichiers importants:**
- [client_command_handler.js](live/client_command_handler.js) - Écoute commandes
- [get_client_commands.php](livekite/get_client_commands.php) - Retourne commandes

### PHASE 4: FOURNISSEUR CONTRÔLE CLIENT

```
1. Fournisseur click 📹 (Camera Toggle)
   ↓
2. broadcastSystem.sendClientCommand('camera_off')
   ↓
3. POST → send_client_command.php
   ├─ Validation: session active + provider_id match
   ├─ INSERT INTO tbl_live_events 
   │  └─ event_type='command', event_action='camera_off'
   └─ Réponse: {success: true}

4. Client poll get_client_commands.php (500ms)
   ↓
5. ClientCommandHandler.checkCommands()
   ├─ Reçoit: {command: 'camera_off'}
   ↓
6. ClientCommandHandler.disableCamera()
   ├─ localStream.getVideoTracks().forEach(t => t.enabled = false)
   ├─ Toast: "📹❌ Fournisseur a désactivé votre caméra"
   └─ Ajouter badge visuel
```

**Commandes disponibles:**
- `camera_off` → Désactiver la caméra
- `camera_on` → Réactiver la caméra
- `mic_off` → Désactiver le micro
- `mic_on` → Réactiver le micro
- `intervention_end` → Terminer l'intervention

**Fichiers importants:**
- [send_client_command.php](livekite/send_client_command.php) - Enregistre commande
- [client_command_handler.js](live/client_command_handler.js#L102) - executeCommand()

### PHASE 5: TERMINER L'INTERVENTION

#### Cas 1: FOURNISSEUR termine (click 📞 rouge)

```
1. Fournisseur click 📞 (Terminate)
   ↓
2. broadcastSystem.endIntervention()
   ↓
3. POST → end_intervention.php
   ├─ Update tbl_live_sessions SET status='ended'
   ├─ INSERT INTO tbl_live_events
   │  ├─ event_type='intervention', action='intervention_ended'
   │  └─ event_type='command', action='intervention_end' 👈 CLIENT LIT CECI
   └─ Réponse: {success: true}

4. BroadcastSystem.hide()
   └─ Masquer interface fournisseur

5. Client poll get_client_commands.php
   ├─ Reçoit: {command: 'intervention_end'}
   ↓
6. ClientCommandHandler.endIntervention()
   ├─ Toast: "📞 Le fournisseur a terminé l'intervention"
   ├─ Masquer interface client après 2s
   └─ Arrêter tous les streams
```

#### Cas 2: CLIENT termine (click 📞 dans interface)

```
1. Client click "Terminer" (endCall())
   ↓
2. ClientCommandHandler.stop()
   
3. POST → end_intervention.php
   ├─ Update tbl_live_sessions SET status='ended'
   ├─ INSERT events
   └─ Réponse: {success: true}

4. Masquer interface client
   └─ Arrêter tous les streams

5. Fournisseur: aussi poll les events? 
   (Optionnel - peut ajouter polling côté fournisseur si désiré)
```

**Fichiers importants:**
- [end_intervention.php](livekite/end_intervention.php) - Termine et génère commande

---

## 🗄️ STRUCTURE BASE DE DONNÉES

### tbl_live_sessions
```
session_id (VARCHAR, PK)  | Identifiant unique de la session
live_id (INT)             | Référence à la live
client_id (INT)           | Client qui demande
provider_id (INT)         | Fournisseur qui accepte
status (VARCHAR)          | 'pending', 'active', 'ended'
created_at (DATETIME)     | Création
ended_at (DATETIME)       | Fin
```

### tbl_live_events
```
live_id (INT)             | Référence live
cust_id (INT)             | Qui crée l'événement (client ou provider)
event_type (VARCHAR)      | 'command', 'intervention', 'signal'
event_action (VARCHAR)    | 'camera_off', 'camera_on', 'mic_off', 'mic_on'
event_data (JSON)         | Données additionnelles
created_at (DATETIME)     | Timestamp
```

---

## 🔌 ENDPOINTS PHP

### Création/Gestion de session
- **request_intervene.php** - Client demande intervention
  - Input: live_id, user_id
  - Output: session_id
  
- **handle_intervention.php** - Provider accepte/refuse
  - Input: session_id, action (accept/refuse)
  - Output: {success, message}

- **check_intervention_status.php** - Client poll
  - Input: session_id, live_id
  - Output: {status, message, next_action}

### Commandes client
- **send_client_command.php** - Provider envoie commande
  - Input: session_id, live_id, provider_id, command
  - Output: {success}

- **get_client_commands.php** - Client poll
  - Input: session_id, live_id
  - Output: {commands: [{command, event_data}]}

### Terminaison
- **end_intervention.php** - Terminer intervention
  - Input: session_id
  - Output: {success}

---

## 🎨 INTERFACES

### Client
- **live/index.php** → createClientInterface()
  - Vidéo distante (fournisseur)
  - Vidéo locale (client) - PiP coin inférieur
  - Bouton "Terminer" 📞 (rouge)
  - Message "En attente du fournisseur" avec délai 3s

### Fournisseur
- **broadcast_system.js** → createBroadcastOverlay()
  - Vidéo client full-screen
  - YouTube-style PiP:
    - LIVE badge (rouge pulsant)
    - Viewer counter
    - Client avatar + name
  - 3 boutons de contrôle:
    - 📹 Camera toggle (vert→rouge)
    - 🎤 Mic toggle (bleu→rouge)
    - 📞 Terminate (rouge fixe)

---

## 🐛 DÉBOGAGE

### Client
- Ouvrir console (F12)
- Rechercher: "👂 ClientCommandHandler"
- Doit voir: "checkCommands()" toutes les 500ms
- Si problème: "⚠️ Erreur polling commandes"

### Fournisseur
- Chercher: "📤 Envoi commande:"
- Vérifier: "Commande envoyée" dans réponse
- Monitor: "📨 Commande reçue" côté client

### Commandes
- Vérifier: tbl_live_events pour "event_type='command'"
- Doit voir: event_action avec 'camera_off', 'camera_on', etc.

---

## 📊 DIAGRAMME DE FLUX

```
CLIENT                          SERVER                          PROVIDER
  |                               |                               |
  |-- POST /request_intervene ----→|                               |
  |   (live_id, user_id)           |                               |
  |←-- session_id ------------------|                               |
  |                                 |← check /get_intervention_requests
  |                                 |  (provider polling)
  |                                 |← provider click "Accepter"
  |                                 |
  |                                 |-- POST /handle_intervention -->|
  |                                 |   (accept session)
  |←-- status=active --------------|← response
  |                                 |
  |-- WebRTC peer-to-peer --------→|← remote stream
  |     (signals via server)         |
  |                                 |-- BroadcastSystem.init()
  |                                 |   (show UI + 3 buttons)
  |                                 |
  |  [LIVE VIDEO]                   |  [LIVE VIDEO]
  |  (provider video)               |  (client video)
  |                                 |
  |←-- poll /get_client_commands --|← command: 'camera_off'
  |    (500ms interval)             |
  |                                 |-- POST /send_client_command
  |-- disable video track          |   (camera_off)
  |                                 |← event in tbl_live_events
  |                                 |
  |-- click "Terminer" 📞          |
  |    POST /end_intervention ---→ |
  |    close & reload              |
  |                                 |-- close PiP
  |                                 |← response
```

---

## ✅ CHECKLIST DE VÉRIFICATION

- [x] Client peut demander intervention
- [x] Provider voit les demandes
- [x] Provider peut accepter
- [x] WebRTC P2P connection
- [x] Broadcast YouTube-style UI
- [x] 3 boutons de contrôle visibles
- [x] send_client_command.php enregistre les commandes
- [x] get_client_commands.php retourne les commandes
- [x] ClientCommandHandler poll les commandes
- [x] ClientCommandHandler désactive caméra/micro
- [x] Toast notifications quand commands reçues
- [x] Provider bouton "Terminer" call end_intervention.php
- [x] Client reçoit intervention_end et ferme interface
- [x] Client bouton "Terminer" call end_intervention.php
- [ ] **À TESTER**: Click boutons provider et vérifier client reçoit commandes
- [ ] **À TESTER**: Clic sur "Terminer" provider ferme aussi chez client

---

## 🚀 PROCHAINES ÉTAPES

### Maintenant:
1. Tester les boutons du fournisseur
2. Vérifier que le client reçoit les commandes
3. Vérifier que la terminaison fonctionne bidirectionnellement

### Futur:
1. Ajouter feedback visuel sur les boutons (toggle state)
2. Ajouter animation quand commande reçue
3. Ajouter système de notifications temps réel
4. Ajouter enregistrement de la session
5. Ajouter chat en temps réel pendant intervention
6. Analytics: tracking des interventions
