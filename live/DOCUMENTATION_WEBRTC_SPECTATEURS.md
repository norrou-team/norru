# 🎥 Système WebRTC pour Spectateurs - Documentation

## 📋 Résumé
Le système a été modifié pour **utiliser WebRTC peer-to-peer** au lieu de LiveKit pour permettre aux spectateurs de voir les interventions en cours.

## ✅ Modifications Effectuées

### 1. **Remplacement LiveKit → WebRTC**
- ❌ **ANCIEN**: `connectSpectatorToIntervention()` utilisait LiveKit Client
- ✅ **NOUVEAU**: Utilise RTCPeerConnection natif avec signaling via PHP/MySQL

### 2. **Fichiers Modifiés**

#### `live/index.php`
- **Fonction**: `connectSpectatorToIntervention()` (lignes ~6800-6900)
- **Changements**:
  - Supprimé: Connexion LiveKit avec tokens
  - Ajouté: Connexion WebRTC native avec ICE servers
  - Utilise: `get_intervention_sdp.php` pour récupérer l'offre
  - Crée: RTCPeerConnection en mode receive-only pour spectateurs

#### `livekite/webrtc_signal.php`
- **Ajouté**: Stockage automatique des offres dans `tbl_webrtc_signaling`
- **Logique**: Quand un client envoie une offre, elle est dupliquée pour les spectateurs
- **Tables**: Écrit dans `tbl_webrtc_signals` (peer-to-peer) ET `tbl_webrtc_signaling` (spectateurs)

### 3. **Nouveaux Fichiers Créés**

#### `livekite/get_intervention_sdp.php`
- **Rôle**: Récupérer l'offre SDP d'une intervention pour un spectateur
- **Entrée**: `session_id`, `spectator_id`, `action`
- **Sortie**: `{success, offer: {type, sdp}, session}`
- **Sécurité**: Vérifie que la session existe et est active

#### `livekite/send_spectator_answer.php`
- **Rôle**: Enregistrer la réponse SDP d'un spectateur
- **Entrée**: `session_id`, `spectator_id`, `answer`
- **Table**: `tbl_spectator_connections`
- **Utilité**: Tracking des connexions spectateurs

#### `livekite/send_ice_candidate.php`
- **Rôle**: Enregistrer les ICE candidates (provider/client/spectateur)
- **Entrée**: `session_id`, `candidate`, `role`
- **Table**: `tbl_ice_candidates`
- **Optimisation**: Améliore la connectivité NAT/Firewall

#### `livekite/check_webrtc_tables.php`
- **Rôle**: Vérifier et créer automatiquement les tables nécessaires
- **Auto-création**: Si une table manque, elle est créée
- **Tables**: `tbl_webrtc_signaling`, `tbl_spectator_connections`, `tbl_ice_candidates`

### 4. **Nouvelles Tables MySQL**

#### `tbl_webrtc_signaling`
```sql
- session_id: Identifiant de l'intervention
- cust_id: ID du client (0 pour stockage générique)
- role: 'client' ou 'provider'
- sdp_offer: Offre SDP complète (JSON)
- sdp_answer: Réponse SDP (NULL pour spectateurs)
- sdp_type: 'offer' ou 'answer'
- created_at, updated_at
```

#### `tbl_spectator_connections`
```sql
- session_id: Identifiant de l'intervention
- spectator_id: ID unique du spectateur
- cust_id: ID utilisateur du spectateur
- sdp_answer: Réponse SDP du spectateur
- sdp_type: 'answer'
- created_at, updated_at
```

#### `tbl_ice_candidates`
```sql
- session_id: Identifiant de l'intervention
- cust_id: ID de l'utilisateur
- role: 'provider', 'client', ou 'spectateur'
- candidate_data: Données ICE candidate (JSON)
- created_at
```

## 🔄 Flux de Connexion Spectateur

### Phase 1: Client Intervient
1. Client demande intervention → Crée session
2. Client démarre caméra → Crée RTCPeerConnection
3. Client crée offre SDP → Envoi via `webrtc_signal.php`
4. **`webrtc_signal.php` stocke l'offre dans `tbl_webrtc_signaling`** ✨

### Phase 2: Spectateur Voit l'Intervention
1. Spectateur poll `get_intervention_broadcast.php` (toutes les 2s)
2. Détecte intervention active → Affiche notification + PiP
3. JavaScript appelle `connectSpectatorToIntervention()`

### Phase 3: Connexion WebRTC Spectateur
```javascript
1. Créer RTCPeerConnection (STUN servers Google)
2. Récupérer offre via get_intervention_sdp.php
3. Appliquer setRemoteDescription(offer)
4. Créer réponse via createAnswer()
5. Appliquer setLocalDescription(answer)
6. Envoyer réponse via send_spectator_answer.php
7. Écouter event.ontrack → Attacher video
8. Gérer ICE candidates via send_ice_candidate.php
```

### Phase 4: Stream Vidéo
- **Provider** → diffuse vers **Client** (peer-to-peer)
- **Client** → crée offre → stockée dans BD
- **Spectateurs** → récupèrent offre → se connectent en receive-only
- Video affichée dans PiP (Picture-in-Picture)

## 📦 ICE Servers Utilisés
```javascript
{
    iceServers: [
        { urls: 'stun:stun.l.google.com:19302' },
        { urls: 'stun:stun1.l.google.com:19302' }
    ]
}
```

## 🧪 Tests

### Test Automatique
```
http://localhost/live/test_webrtc_spectator.html
```

**Fonctionnalités testées**:
1. ✅ Vérification tables BD
2. ✅ Création session intervention
3. ✅ Envoi offre SDP
4. ✅ Récupération SDP spectateur
5. ✅ Test connexion complète

### Test Manuel
1. Ouvrir 3 onglets:
   - Onglet 1: Provider (fournisseur live)
   - Onglet 2: Client (intervient)
   - Onglet 3: Spectateur (regarde)
   
2. **Provider**: Démarrer un live
3. **Client**: Demander intervention + activer caméra
4. **Provider**: Accepter l'intervention
5. **Spectateur**: Devrait voir notification + PiP avec vidéo du client

## 🔧 Debugging

### Console Browser (Spectateur)
```
📡 Connexion spectateur au stream WebRTC de l'intervention
🎫 Connexion WebRTC spectateur - Room: intervention_XXX
📥 SDP response: {success: true, offer: {...}}
🔌 État connexion: connected
📹 Track reçu: video
✅ Vidéo attachée et affichée pour spectateur
```

### Vérifier BD
```sql
-- Voir offres disponibles
SELECT * FROM tbl_webrtc_signaling WHERE sdp_offer IS NOT NULL;

-- Voir connexions spectateurs
SELECT * FROM tbl_spectator_connections;

-- Voir ICE candidates
SELECT * FROM tbl_ice_candidates ORDER BY created_at DESC LIMIT 20;
```

## ⚠️ Notes Importantes

### Sécurité
- ✅ Vérification authentification (`$_SESSION['customer']`)
- ✅ Validation session active avant connexion
- ✅ Spectator ID unique pour éviter collisions
- ⚠️ Pas de chiffrement des SDP (ajouté HTTPS recommandé)

### Performance
- Offres SDP stockées max 5 minutes (nettoyage auto)
- ICE candidates nettoyés après récupération
- Polling spectateurs: 2 secondes (ajustable)

### Limitations
- Pas de serveur TURN (uniquement STUN) → Peut échouer derrière certains NAT stricts
- Receive-only pour spectateurs (pas d'envoi audio/vidéo)
- Une seule intervention visible à la fois par spectateur

## 🚀 Prochaines Améliorations Possibles

1. **Serveur TURN**: Ajouter TURN server pour traverser NAT stricts
2. **Chiffrement**: Utiliser HTTPS + DTLS obligatoire
3. **Multi-intervention**: Permettre plusieurs PiP simultanés
4. **Qualité adaptative**: Ajuster bitrate selon connexion spectateur
5. **Statistiques**: Tracking qualité connexion (RTCStatsReport)

## 📝 Fichiers Supprimés/Obsolètes

- ❌ `livekite/get_spectator_token.php` (LiveKit - plus nécessaire)
- ❌ Références LiveKit dans `livekit_helper.php` (peuvent être nettoyées)

## ✨ Résultat Final

Les spectateurs voient maintenant la vidéo du client qui intervient **en temps réel** avec le **système WebRTC natif** déjà utilisé pour les interventions directes, **SANS dépendance LiveKit**.

---
**Date**: 2025
**Version**: 2.0 (WebRTC pur)
**Statut**: ✅ Opérationnel
