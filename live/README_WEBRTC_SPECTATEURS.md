# 🎥 Système WebRTC Spectateurs - README

## 🚀 Démarrage Rapide

### Installation
Les tables MySQL se créent automatiquement au premier appel. Sinon, exécutez :
```bash
mysql -u root ecom_store < live/create_spectator_webrtc_tables.sql
```

### Tests
1. **Diagnostic complet** : `http://localhost/live/diagnostic_webrtc_spectateurs.html`
2. **Tests unitaires** : `http://localhost/live/test_webrtc_spectator.html`

### Utilisation
Les spectateurs voient automatiquement les interventions actives via :
- Notification TikTok-style
- PiP (Picture-in-Picture) avec vidéo WebRTC
- Polling automatique toutes les 2 secondes

## 📁 Fichiers Créés/Modifiés

### Fichiers Principaux
- ✅ `live/index.php` - Fonction `connectSpectatorToIntervention()` (WebRTC)
- ✅ `livekite/webrtc_signal.php` - Stockage offres pour spectateurs
- ✅ `livekite/get_intervention_sdp.php` - Récupération SDP
- ✅ `livekite/send_spectator_answer.php` - Réponse spectateur
- ✅ `livekite/send_ice_candidate.php` - ICE candidates
- ✅ `livekite/check_webrtc_tables.php` - Vérification/création tables

### Fichiers de Test
- 🧪 `live/test_webrtc_spectator.html` - Tests interactifs
- 🔧 `live/diagnostic_webrtc_complet.php` - Diagnostic JSON
- 🔧 `live/diagnostic_webrtc_spectateurs.html` - Diagnostic visuel

### Documentation
- 📖 `live/DOCUMENTATION_WEBRTC_SPECTATEURS.md` - Documentation complète
- 📖 `live/README_WEBRTC_SPECTATEURS.md` - Ce fichier

### SQL
- 💾 `live/create_spectator_webrtc_tables.sql` - Schéma des tables

## 🗄️ Tables MySQL

### tbl_webrtc_signaling
Stocke les offres SDP pour les spectateurs
```sql
session_id, cust_id, role, sdp_offer, sdp_answer, sdp_type, created_at, updated_at
```

### tbl_spectator_connections
Track les connexions spectateurs
```sql
session_id, spectator_id, cust_id, sdp_answer, sdp_type, created_at, updated_at
```

### tbl_ice_candidates
Stocke les ICE candidates (NAT traversal)
```sql
session_id, cust_id, role, candidate_data, created_at
```

## 🔄 Workflow

```
CLIENT INTERVIENT
    ↓
Crée offre SDP → webrtc_signal.php
    ↓
Stocké dans tbl_webrtc_signaling ✨
    ↓
SPECTATEUR POLL (2s)
    ↓
Détecte intervention → Affiche PiP
    ↓
Récupère SDP via get_intervention_sdp.php
    ↓
Crée RTCPeerConnection
    ↓
Échange ICE candidates
    ↓
VIDÉO AFFICHÉE 🎉
```

## ⚙️ Configuration

### ICE Servers (STUN)
```javascript
{
    iceServers: [
        { urls: 'stun:stun.l.google.com:19302' },
        { urls: 'stun:stun1.l.google.com:19302' }
    ]
}
```

### Polling Intervals
- Spectateurs : 2 secondes
- Clients : 4 secondes
- Vendors : 4 secondes

## 🐛 Debugging

### Console Browser
Recherchez :
- `📡 Connexion spectateur au stream WebRTC`
- `✅ Vidéo attachée et affichée pour spectateur`
- `🔌 État connexion: connected`

### Vérifier BD
```sql
-- Voir offres disponibles
SELECT * FROM tbl_webrtc_signaling WHERE sdp_offer IS NOT NULL;

-- Voir connexions actives
SELECT * FROM tbl_spectator_connections 
WHERE created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR);
```

### Logs PHP
Activez error_log dans webrtc_signal.php :
```
✅ Offre WebRTC stockée pour session XXX pour les spectateurs
```

## 🛠️ Dépannage

### Problème : "Pas de SDP reçu"
**Cause** : Aucune intervention active ou offre pas encore créée
**Solution** : 
1. Vérifier qu'une intervention est active
2. Attendre que le client crée son offre
3. Vérifier `tbl_webrtc_signaling`

### Problème : Vidéo ne s'affiche pas
**Cause** : Connexion WebRTC échouée (NAT/Firewall)
**Solution** :
1. Vérifier ICE candidates dans console
2. Ajouter serveur TURN si nécessaire
3. Tester avec navigateurs différents

### Problème : "WebRTC non disponible"
**Cause** : webrtc_system.js pas chargé
**Solution** :
```html
<script src="webrtc_system.js"></script>
```

## 📊 Surveillance

### Métriques à surveiller
- Nombre d'interventions actives
- Nombre de spectateurs connectés
- Taux d'échec connexion WebRTC
- Durée moyenne des interventions

### Dashboard
Utilisez le diagnostic visuel :
```
http://localhost/live/diagnostic_webrtc_spectateurs.html
```

Auto-refresh toutes les 30 secondes.

## 🔒 Sécurité

### Vérifications Actuelles
- ✅ Authentification requise (`$_SESSION['customer']`)
- ✅ Validation session active
- ✅ Protection SQL injection (PDO prepared statements)

### Améliorations Recommandées
- 🔲 HTTPS obligatoire pour WebRTC
- 🔲 Rate limiting sur endpoints signaling
- 🔲 Chiffrement SDP en base de données
- 🔲 Serveur TURN avec authentification

## 📈 Performance

### Optimisations
- Nettoyage auto signaux anciens (5 min)
- Index MySQL sur session_id
- Polling optimisé (2s au lieu de 1s)

### Limites Actuelles
- 1 intervention visible par spectateur
- Pas de fallback TURN (STUN uniquement)
- Pas de qualité adaptative

## 🚀 Améliorations Futures

### Court terme
- [ ] Serveur TURN pour NAT strict
- [ ] Multi-PiP (plusieurs interventions)
- [ ] Contrôles audio/vidéo spectateur

### Moyen terme
- [ ] Qualité adaptative (bitrate)
- [ ] Statistiques temps réel (RTCStats)
- [ ] Enregistrement interventions

### Long terme
- [ ] WebRTC SFU pour scalabilité
- [ ] IA modération automatique
- [ ] Analytics avancés

## 📞 Support

### Fichiers de Log
- PHP : Vérifier Apache error.log
- WebRTC : Console navigateur (F12)
- MySQL : Vérifier slow query log

### Debug Mode
Activez dans index.php :
```javascript
console.log = console.debug = console.info;
```

## ✅ Checklist Mise en Production

- [ ] HTTPS activé
- [ ] Tables créées automatiquement
- [ ] Serveur TURN configuré
- [ ] Rate limiting activé
- [ ] Monitoring en place
- [ ] Backup base de données
- [ ] Tests charge effectués
- [ ] Documentation à jour

## 📜 Changelog

### Version 2.0 (2025)
- ✅ Remplacement LiveKit par WebRTC natif
- ✅ Système spectateur complet
- ✅ Notifications TikTok-style
- ✅ PiP avec vidéo temps réel
- ✅ Tables auto-créées
- ✅ Tests et diagnostic inclus

### Version 1.0
- ❌ LiveKit (supprimé)

---

**Développé avec ❤️ | Version 2.0 | 2025**
