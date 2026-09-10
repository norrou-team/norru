# 📞 Système d'Intervention Complet

## 🎯 Flux Complet

### CÔTÉ CLIENT (Demandeur d'intervention)
1. ✅ Client clique sur "Demander à intervenir"
2. ✅ `clientRequestAndStartIntervention()` envoie une demande à `request_intervene.php`
3. ✅ Session créée dans `tbl_live_sessions` avec statut `pending`
4. ✅ Événement enregistré dans `tbl_live_events` avec `event_action: 'request_intervene'`
5. ✅ `ClientInterventionTracker` affiche un widget avec le statut
6. ✅ Widget poll toutes les 1 seconde pour connaître le statut (via `check_intervention_status.php`)
7. ✅ Quand fournisseur accepte → statut devient `active`
8. ✅ Client voit "Intervention acceptée" et peut cliquer "Commencer"

### CÔTÉ FOURNISSEUR (Provider)
1. ✅ `ProviderInterventionManager` affiche un panneau en haut à droite
2. ✅ Cherche toutes les 2 secondes les demandes en attente (via `get_intervention_requests.php`)
3. ✅ Affiche les demandes avec avatar, nom du client, temps d'attente
4. ✅ Fournisseur clique "Accepter" ou "Refuser"
5. ✅ Si accepte: session devient `active`, `providerAcceptAndConnect()` démarre
6. ✅ Événement enregistré avec `event_action: 'intervention_accepted'` ou `'intervention_refused'`

---

## 📁 Fichiers Créés/Modifiés

### Backend PHP (livekite/)

#### 1. **request_intervene.php** (MODIFIÉ)
- ✅ Crée la session dans `tbl_live_sessions`
- ✅ Enregistre l'événement avec `cust_id` et `event_action: 'request_intervene'`
- ✅ Vérifie les sessions récentes (5 dernières minutes)
- ✅ Retourne `session_id` et `provider_id`

#### 2. **get_intervention_requests.php** (NOUVEAU)
```
GET /livekite/get_intervention_requests.php?live_id=1&provider_id=1
```
- Retourne les demandes `pending` du dernier 10 minutes
- Retourne aussi les événements récents (2 minutes)
- Affiche: `session_id`, `client_id`, `client_name`, `client_photo`, `waiting_seconds`

#### 3. **handle_intervention.php** (NOUVEAU)
```
POST /livekite/handle_intervention.php
Paramètres: action (accept/refuse), session_id, provider_id, live_id
```
- Accepte ou refuse une demande
- Met à jour le statut de la session
- Enregistre l'événement avec `event_action: 'intervention_accepted'` ou `'intervention_refused'`

#### 4. **cancel_intervention.php** (NOUVEAU)
```
POST /livekite/cancel_intervention.php
Paramètres: session_id, live_id, client_id
```
- Client annule sa demande en attente
- Enregistre l'événement avec `event_action: 'client_cancel_after_wait'`

#### 5. **check_intervention_status.php** (NOUVEAU)
```
GET /livekite/check_intervention_status.php?session_id=1&live_id=1
```
- Client vérifie le statut de sa demande
- Retourne: `status`, `message`, `waiting_seconds`, `next_action`

### Frontend JavaScript (live/)

#### 1. **provider_intervention_manager.js** (NOUVEAU)
- Gestionnaire pour le fournisseur
- Affiche un panneau en haut à droite
- Poll les demandes toutes les 2 secondes
- Boutons "Accepter" et "Refuser"
- Affiche avatar et temps d'attente du client

#### 2. **client_intervention_tracker.js** (NOUVEAU)
- Suivi de la demande pour le client
- Affiche un widget en bas à gauche
- Poll toutes les 1 seconde
- Affiche le statut et le temps d'attente
- Boutons "Annuler" et "Patienter"

#### 3. **index.php** (MODIFIÉ)
- Ajouté chargement des scripts:
  - `provider_intervention_manager.js`
  - `client_intervention_tracker.js`
- Initialization pour fournisseur (si `IS_OWNER && SELLER_ID > 0`)

#### 4. **webrtc_system.js** (MODIFIÉ)
- `clientRequestAndStartIntervention()` démarre le `ClientInterventionTracker`
- Maintient le flux WebRTC existant

### Test (livekite/)

#### **test_intervention_system.html** (NOUVEAU)
- Interface graphique pour tester le système complet
- Accès: http://localhost/livekite/test_intervention_system.html
- Tests:
  - Client crée une demande
  - Client vérifie le statut
  - Client annule la demande
  - Fournisseur voir les demandes
  - Fournisseur accepte/refuse

---

## 🗄️ Schéma Base de Données

### tbl_live_sessions
```sql
session_id         | INT PRIMARY KEY AUTO_INCREMENT
live_id            | INT FOREIGN KEY tbl_lives
client_id          | INT FOREIGN KEY tbl_customers
provider_id        | INT FOREIGN KEY tbl_customers
room_name          | VARCHAR(100)
status             | ENUM('pending','active','refused','cancelled','ended')
created_at         | DATETIME
started_at         | DATETIME
ended_at           | DATETIME
```

### tbl_live_events
```sql
id                 | INT PRIMARY KEY AUTO_INCREMENT
live_id            | INT FOREIGN KEY tbl_lives
cust_id            | INT (qui a généré l'événement)
event_type         | ENUM('intervention','activity','reaction','system')
event_action       | VARCHAR(50)
  → 'request_intervene'       (client demande)
  → 'intervention_waiting'    (client attend)
  → 'intervention_accepted'   (fournisseur accepte)
  → 'intervention_refused'    (fournisseur refuse)
  → 'client_cancel_after_wait' (client annule)
  → 'client_continue_waiting' (client continue)
payload            | JSON (données brutes)
event_data         | JSON (données formatées)
created_at         | DATETIME
```

---

## 🧪 Tests

### Test Rapide
1. Ouvrez: http://localhost/livekite/test_intervention_system.html
2. Cliquez "Client: Demander intervention"
3. Cliquez "Voir demandes" (provider)
4. Cliquez "Accepter demande"
5. Vérifiez que le statut change côté client

### Test sur le Vrai Système
1. **Fournisseur** ouvre son live
2. **Client** clique "Demander à intervenir"
3. **Fournisseur** voit un panneau en haut à droite avec la demande
4. **Fournisseur** clique "Accepter"
5. **Client** voit "Intervention acceptée" et WebRTC démarre

---

## 🔄 Flux d'Événements Enregistrés

```
Client demande
↓
tbl_live_events: event_action='request_intervene'

⏳ Attente

Fournisseur accepte
↓
tbl_live_events: event_action='intervention_accepted'
tbl_live_sessions: status='active'

🎬 Connexion WebRTC

Client/Fournisseur termine
↓
tbl_live_events: event_action='client_continue_waiting' (si continu) 
                 ou juste session fermée
```

---

## 🐛 Debugging

### Voir les Sessions
```
GET /livekite/debug_sessions.php
```

### Voir les Demandes Pending
```
GET /livekite/get_intervention_requests.php?live_id=1&provider_id=1
```

### Vérifier le Statut (Client)
```
GET /livekite/check_intervention_status.php?session_id=1&live_id=1
```

### Logs PHP
```
tail -f htdocs/EVANTO/KIMRAH/live_events.log
```

---

## ✅ Checklist

- ✅ Client peut demander intervention
- ✅ Session créée et stockée
- ✅ Événement enregistré dans tbl_live_events
- ✅ Fournisseur voit les demandes
- ✅ Fournisseur peut accepter/refuser
- ✅ Client voit le statut en temps réel
- ✅ Événements enregistrés correctement
- ✅ WebRTC démarre quand accepté

---

**Prêt pour test! 🚀**
