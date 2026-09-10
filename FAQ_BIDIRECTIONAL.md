# 🎯 FAQ - SYSTÈME D'INTERVENTION BIDIRECTIONNELLE

## ❓ Questions Fréquentes

### Q1: "Les boutons s'affichent mais ne font rien quand je clique"

**Réponse:** C'est le problème de contexte `this` que nous avons corrigé.

**Cause:** Dans `broadcast_system.js`, les onclick handlers perdaient le contexte `this`:
```javascript
// ❌ AVANT (ne marche pas):
cameraBtn.onclick = () => this.sendClientCommand('camera_off');
// this est undefined dans le contexte du button

// ✅ APRÈS (fonctionne):
const broadcastSystem = this;  // Capturer avant création buttons
cameraBtn.onclick = () => broadcastSystem.sendClientCommand('camera_off');
```

**Vérification:**
- Ouvrir `live/broadcast_system.js`
- Chercher ligne ~200 "const broadcastSystem = this;"
- Doit être présent AVANT la création des boutons

---

### Q2: "Les commandes ne passent pas au client"

**Réponse:** Il y a plusieurs points de vérification:

**Checklist:**
1. Provider clique le bouton
   - Vérifier console: "📤 Envoi commande: camera_off" ✓
   - Vérifier réponse: "✅ Commande envoyée" ✓

2. Commande enregistrée en DB
   ```sql
   SELECT * FROM tbl_live_events 
   WHERE event_type='command' AND event_action='camera_off' 
   ORDER BY created_at DESC LIMIT 1;
   ```
   - Doit voir une ligne créée < 5 secondes ago ✓

3. Client poll les commandes
   - Vérifier console client: "👂 ClientCommandHandler démarré" ✓
   - Voir "🔍 Polling statut:" répétés ✓

4. Client reçoit la commande
   - Vérifier console: "📨 Commande reçue: camera_off" ✓

5. Client exécute la commande
   - Vérifier console: "📹 Désactivation caméra par fournisseur" ✓
   - Vérifier toast: Badge "📹❌ Fournisseur a désactivé votre caméra" ✓

**Si bloqué:** Utiliser page de test [test_bidirectional.html](live/test_bidirectional.html)

---

### Q3: "Le client ne reçoit pas la notification de terminaison"

**Réponse:** La terminaison ne reload pas automatiquement.

**Comportement actuel:**
1. Provider clique "Terminer" ✓
2. `end_intervention.php` insère commande `intervention_end` ✓
3. Client poll et reçoit la commande ✓
4. Client affiche toast "Le fournisseur a terminé" ✓
5. Interface reste visible quelques secondes puis masquée

**Pourquoi?** Pour donner au client le temps de voir le message.

**Modification:**
```javascript
// Dans client_command_handler.js ligne 181 (endIntervention):
// Si vous voulez fermer immédiatement:
setTimeout(() => {
    const iface = document.getElementById('live-video-interface');
    if(iface) iface.style.display = 'none';
}, 0);  // Changer de 2000 à 0 pour fermeture immédiate
```

---

### Q4: "Pourquoi le polling toutes les 500ms?"

**Réponse:** C'est un compromis entre latence et charge serveur.

| Interval | Latence | Charge | Utilité |
|----------|---------|--------|---------|
| 100ms | ⚡ 100ms | 🔴 Haute | Trop frequent |
| 500ms | ⚡ 500ms | 🟡 Moyenne | **ACTUEL (bon)** |
| 1000ms | ⚡ 1s | 🟢 Basse | Peut être acceptable |
| 2000ms | ⚡ 2s | 🟢 Très basse | Trop long |

**Modification si besoin:**
```javascript
// live/client_command_handler.js ligne 15:
this.pollInterval = setInterval(() => this.checkCommands(), 500);
                                                            ^^^
// Changer 500 à 1000 ou autre valeur (millisecondes)
```

---

### Q5: "Les commandes n'expirent pas assez vite"

**Réponse:** Les commandes vieilles de > 10 secondes sont supprimées.

**Configuration:**
```php
// livekite/get_client_commands.php ligne 32:
AND created_at > DATE_SUB(NOW(), INTERVAL 10 SECOND)
                                         ^^
// Changer 10 à autre valeur (secondes)
```

**Problèmes possibles:**
- Si 10s, commande peut être perdue si client offline > 10s
- Si diminuer, risque de la sauter si offline bref

**Recommandation:** Garder 10 secondes (c'est raisonnable)

---

### Q6: "Quand je désactive la caméra, ça marche mais le bouton ne change pas d'état"

**Réponse:** Le bouton ne change pas automatiquement.

**Comportement actuel:**
```
Provider click 📹 vert
    ↓
Client reçoit 'camera_off'
    ↓
Client désactive la vidéo ✓
    ↓
Mais le bouton stay vert ❌
```

**Pourquoi?** Pas encore implémenté (optimisation pour plus tard)

**À implémenter (avancé):**
```javascript
// Dans client_command_handler.js, après executeCommand:

// Envoyer un retour au fournisseur
async reportCommandExecution(command) {
    await fetch('../livekite/report_command_execution.php', {
        method: 'POST',
        body: `command=${command}&executed=true&session_id=${this.sessionId}`
    });
}

// Puis dans broadcast_system.js:
// Écouter si provider et voir que command fut exécutée
// Changer la couleur du bouton
```

---

### Q7: "Comment je sais si le client a bien reçu la commande?"

**Réponse:** Actuellement, pas de feedback automatique.

**Solutions:**

**Option A: Logs (ACTUEL)**
```javascript
// Console du client:
// Chercher "📨 Commande reçue: camera_off"
// Ou: "📹 Désactivation caméra par fournisseur"
```

**Option B: Database (MOYEN)**
```sql
-- Vérifier en DB que la commande est récente:
SELECT * FROM tbl_live_events 
WHERE event_type='command' AND live_id=123
ORDER BY created_at DESC LIMIT 5;
```

**Option C: Système d'acknowledge (AVANCÉ - À FAIRE)**
```php
// Créer endpoint: acknowledge_command.php
POST /livekite/acknowledge_command.php
├─ session_id
├─ command
└─ status: 'executed' | 'failed'

// Client envoie après execution
// Provider poll pour voir si exécuté
```

---

### Q8: "Quelles sont les permissions requises?"

**Réponse:** Le système utilise:

| Resource | Permission | Où |
|----------|-----------|-----|
| Camera | `navigator.mediaDevices.getUserMedia()` | Browser demande au démarrage |
| Microphone | `navigator.mediaDevices.getUserMedia()` | Browser demande au démarrage |
| Database | SELECT, INSERT | PDO fait requêtes PHP côté serveur |
| Endpoints | Aucun (public) | Vérification session_id seulement |

**Sur HTTPS?** 
- Desktop: Optionnel mais recommandé
- Mobile: **OBLIGATOIRE** (browser enforce)

---

### Q9: "Ça marche sur desktop mais pas sur mobile?"

**Réponse:** Problèmes courants sur mobile:

| Problème | Solution |
|----------|----------|
| "Permission denied" caméra | Accepter prompt, ou réinitialiser permissions |
| "HTTPS required" | Serveur HTTPS obligatoire sur mobile |
| "Camera already in use" | Fermer autre app utilisant caméra |
| WebRTC pas stable | Vérifier connexion 4G/Wi-Fi |
| Interface trop petite | Responsive design OK (vérifier CSS) |

**Vérifier:**
```javascript
// Console:
console.log(navigator.userAgent);  // Affiche device type
console.log(window.location.protocol);  // Doit être 'https:'
```

---

### Q10: "Comment déboguer si rien ne fonctionne?"

**Réponse:** Suivre cette procédure:

```javascript
// 1. VÉRIFIER LES SCRIPTS CHARGÉS
console.log('ClientCommandHandler:', typeof window.ClientCommandHandler);
console.log('BroadcastSystem:', typeof window.BroadcastSystem);

// 2. VÉRIFIER LES VARIABLES GLOBALES
console.log('LiveVideoSystem:', window.LiveVideoSystem);

// 3. DÉCLENCHER UN TEST MANUEL
// CLIENT:
ClientCommandHandler.start('test_session', 1);
ClientCommandHandler.disableCamera();

// PROVIDER:
BroadcastSystem.sendClientCommand('camera_off');

// 4. VÉRIFIER LA BASE DE DONNÉES
// SSH ou phpMyAdmin:
SELECT COUNT(*) FROM tbl_live_events WHERE event_type='command';
SELECT * FROM tbl_live_sessions WHERE status='active';

// 5. ACTIVER VERBOSE LOGGING
// Ajouter au début de chaque fichier:
console.log('===== FICHIER CHARGÉ: [nom fichier] =====');
```

---

### Q11: "J'ai des erreurs CORS"

**Réponse:** Les endpoints PHP ont les headers CORS:

```php
header('Access-Control-Allow-Origin: *');  // Permis depuis partout
```

**Si problème:**
- Vérifier pas de `exit()` avant les headers
- Vérifier `ob_start()` et `ob_end_clean()` utilisés correctement

**Tester:**
```bash
curl -i -X GET 'http://localhost/livekite/get_client_commands.php?session_id=test&live_id=1'
# Chercher "Access-Control-Allow-Origin: *" dans les headers
```

---

### Q12: "PDO me dit 'SQLSTATE[HY000]'"

**Réponse:** Erreur de connexion PDO.

**Causes courantes:**
1. Fichier `config.php` pas trouvé
   ```php
   require_once('../style/admin/inc/config.php');
   ```

2. PDO pas initialisée
   ```php
   if(!isset($pdo)) {
       echo json_encode(['success'=>false,'error'=>'PDO not available']);
       exit;
   }
   ```

3. Database down ou credentials incorrects

**Solution:**
```php
// Ajouter debug:
try {
    $stmt = $pdo->prepare("...");
} catch(PDOException $e) {
    die("PDO Error: " . $e->getMessage());
}
```

---

### Q13: "Pourquoi j'ai besoin d'une page de test?"

**Réponse:** La page de test permet de:

1. **Tester chaque endpoint isolément** → savoir où c'est brisé
2. **Tester sans WebRTC** → pas besoin de caméra
3. **Tester rapidement** → pas besoin d'aller dans l'UI complète
4. **Voir les réponses JSON** → debug facilité
5. **Voir les logs** → trace ce qui se passe

**Usage:** [test_bidirectional.html](live/test_bidirectional.html)

---

### Q14: "C'est quoi la différence entre event_type et event_action?"

**Réponse:** Structure de tbl_live_events:

```sql
event_type='command' + event_action='camera_off'
├─ event_type  = Catégorie ('command', 'intervention', 'signal')
├─ event_action = Action spécifique ('camera_off', 'camera_on', 'mic_off', etc)
└─ event_data  = Données JSON additionnelles
```

**Exemple:**
```sql
-- Commande caméra:
event_type='command', event_action='camera_off'

-- Terminaison:
event_type='command', event_action='intervention_end'

-- Signal WebRTC:
event_type='signal', event_action='offer'
```

---

### Q15: "Ai-je besoin de changer quoi dans le reste de l'app?"

**Réponse:** Non! Le système est complètement **indépendant**.

**Fichiers intouchés:**
- Toute l'interface principale
- Tous les autres endpoints
- Authentification existante
- Base de données (structure existante)

**Intégration:**
- Inclure les 3 scripts JS
- C'est tout!

**Futur:**
- Pourrait intégrer avec système messaging existant
- Pourrait ajouter analytics
- Pourrait ajouter enregistrement

---

## 🚀 NEXT STEPS

### Immédiat (Production-ready)
- [x] Tester tous les endpoints
- [x] Vérifier base de données
- [x] Vérifier logs
- [ ] **Déployer en production** 🎯

### Court terme (Amélioration)
- [ ] Ajouter feedback du status des boutons
- [ ] Ajouter confirmation toast côté provider
- [ ] Ajouter son notification

### Moyen terme (Avancé)
- [ ] Système d'acknowledge des commandes
- [ ] Enregistrement de la session
- [ ] Chat pendant intervention
- [ ] Analytics détaillées

---

## 📚 Documentation complète

- [GUIDE_SETUP_BIDIRECTIONAL.md](GUIDE_SETUP_BIDIRECTIONAL.md) - Setup
- [SYSTEM_INTERVENTION_BIDIRECTIONAL.md](SYSTEM_INTERVENTION_BIDIRECTIONAL.md) - Architecture
- [IMPLEMENTATION_BIDIRECTIONAL_SUMMARY.md](IMPLEMENTATION_BIDIRECTIONAL_SUMMARY.md) - Implémentation
- [test_bidirectional.html](live/test_bidirectional.html) - Page de test

---

**Besoin d'aide? Relire la FAQ ou utiliser le test HTML! 🎉**
