# 🔧 GUIDE DE DEBUGGING - Système Spectateurs

## 🎯 OUVRIR LA CONSOLE

**Appuyer sur F12** ou **CTRL + SHIFT + I** dans votre navigateur

## 📋 LOGS À VÉRIFIER (dans l'ordre)

### 1. Au chargement de la page

Vous devriez voir:
```
🔍 Check conditions polling spectateurs: {IS_LOGGED_IN: true, IS_OWNER: false, LIVE_ID: 123, ...}
✅ 👁️ Démarrage du polling spectateurs pour voir les interventions
```

**❌ Si vous voyez:**
```
❌ Polling spectateurs NON démarré. Raisons possibles:
  - IS_LOGGED_IN = false (non connecté)
  - IS_OWNER = true (vous êtes le vendeur)
  - LIVE_ID = 0 (invalide ou 0)
```

**SOLUTION:** 
- Vérifier que vous êtes connecté
- Vérifier l'URL contient `?live_id=123&seller_id=456`
- Vérifier que vous n'êtes PAS le vendeur du live

### 2. Pendant le polling (toutes les 2 secondes)

Vous devriez voir:
```
🔄 Poll spectateur - Récupération des interventions...
📡 Response status: 200 OK
📦 Data reçue: {success: true, active_sessions: [...]}
🔍 Active sessions: 1 trouvée(s)
```

**❌ Si vous voyez:**
```
📦 Data reçue: {success: false, error: "..."}
```

**SOLUTION:** Vérifier le fichier `livekite/get_intervention_broadcast.php`

### 3. Quand une intervention démarre

Vous devriez voir:
```
🎯 Intervention trouvée pour ce live: {session_id: 1, client_id: 123, ...}
✨ Intervention détectée: {key: "1_123", ...}
🎭 🔥 NOUVELLE INTERVENTION DÉTECTÉE!
📢 Affichage notification + PiP pour: Jean Dupont
🔔 showJoinNotification appelée avec: {...}
📝 Données notification: {clientName: "Jean", ...}
✅ Notification créée, ajout au body...
✅ Notification ajoutée au DOM!
🎬 showInterventionForViewers appelée avec: {...}
🗑️ Suppression de l'ancien PiP (si existe)
🎨 Création du nouveau PiP...
✅ PiP construit, ajout au body...
✅ PiP ajouté au DOM!
⏱️ Démarrage du compteur de spectateurs...
```

### 4. Tracking des vues

Vous devriez voir:
```
📊 Envoi tracking view: {session_id: 1, viewer_id: 123, action: "view"}
📥 Response status: 200
✅ Tracking view response: {success: true, watching_count: 2, ...}
👁️ Compteur mis à jour: 2
```

**❌ Si vous voyez:**
```
❌ Erreur tracking view: ...
```

**SOLUTION:** Vérifier `livekite/track_intervention_view.php`

## 🧪 FICHIERS DE TEST

### 1. Page de test complète
```
http://localhost/xampp/htdocs/.../live/test_spectateurs.php
```
Teste toutes les fonctions automatiquement

### 2. Debug viewers
```
http://localhost/xampp/htdocs/.../live/livekite/debug_intervention_viewers.php
```
Affiche l'état de la table `tbl_intervention_viewers`

### 3. Broadcast actif
```
http://localhost/xampp/htdocs/.../live/livekite/get_intervention_broadcast.php
```
Liste les interventions en cours

## 🔍 PROBLÈMES FRÉQUENTS

### Problème 1: "Rien ne s'affiche"

**Vérifier dans la console:**
1. `IS_LOGGED_IN = true` ?
2. `IS_OWNER = false` ? (vous devez être spectateur, pas vendeur)
3. `LIVE_ID > 0` ?
4. Le polling démarre-t-il ?

**Solution:** Corriger l'URL ou la connexion

### Problème 2: "Polling démarre mais rien ne se passe"

**Vérifier:**
1. Y a-t-il une intervention active ? 
   - Ouvrir `get_intervention_broadcast.php`
   - Chercher `"active_sessions": [...]`
   
2. Le `live_id` correspond ?
   - Comparer `live_id` dans la réponse avec `LIVE_ID` dans la console

**Solution:** Démarrer une vraie intervention

### Problème 3: "Table tbl_intervention_viewers reste vide"

**Vérifier dans la console:**
```
📊 Envoi tracking view: ...
✅ Tracking view response: {success: true, ...}
```

Si vous voyez `success: false`, ouvrir `track_intervention_view.php` directement:
```
http://localhost/.../livekite/track_intervention_view.php
```

**Solution:** La table se crée automatiquement. Vérifier les logs PHP.

### Problème 4: "Notification n'apparaît pas"

**Vérifier dans la console:**
```
🔔 showJoinNotification appelée avec: ...
✅ Notification ajoutée au DOM!
```

Si les logs s'affichent mais pas la notification:
- Vérifier les **animations CSS** sont chargées
- Chercher dans la console: `live-notification-animations`
- Inspecter le DOM (`Elements` tab) - chercher `.live-join-notification`

**Solution:** Vérifier z-index et animations CSS

### Problème 5: "PiP n'apparaît pas"

**Vérifier dans la console:**
```
🎬 showInterventionForViewers appelée avec: ...
✅ PiP ajouté au DOM!
```

Si logs OK mais pas de PiP:
- Inspecter le DOM - chercher `#viewer-intervention-pip`
- Vérifier `position: fixed` et `z-index: 999998`

**Solution:** Conflit CSS ou élément caché

## 📊 VÉRIFIER LA BASE DE DONNÉES

### Requête SQL pour voir les spectateurs:
```sql
SELECT * FROM tbl_intervention_viewers ORDER BY last_activity DESC LIMIT 10;
```

### Voir les interventions actives:
```sql
SELECT * FROM tbl_live_sessions WHERE status = 'active';
```

### Voir les événements:
```sql
SELECT * FROM tbl_live_events 
WHERE event_type = 'intervention' 
ORDER BY created_at DESC LIMIT 10;
```

## 🎬 SCÉNARIO DE TEST COMPLET

1. **Ouvrir 3 onglets différents:**
   - Onglet 1: Compte vendeur → Démarre un live
   - Onglet 2: Compte client A → Regarde le live (F12 ouvert)
   - Onglet 3: Compte client B → Regarde le live (F12 ouvert)

2. **Client B demande une intervention**
   - Le vendeur (onglet 1) accepte

3. **Dans l'onglet du Client A (spectateur):**
   - Console doit montrer: `🔥 NOUVELLE INTERVENTION DÉTECTÉE!`
   - Notification "X a rejoint le live" s'affiche (4 secondes)
   - PiP apparaît en bas à droite
   - Compteur de spectateurs s'affiche

4. **Vérifier la table:**
   ```
   livekite/debug_intervention_viewers.php
   ```
   Doit montrer:
   - `table_exists: true`
   - `total_records: 1` (au minimum)
   - `currently_watching: 1` (Client A)

## 🆘 SI TOUT ÉCHOUE

1. **Vider le cache du navigateur** (CTRL + SHIFT + DELETE)
2. **Recharger la page** (CTRL + F5)
3. **Vérifier les erreurs PHP:**
   - Ouvrir `xampp/apache/logs/error.log`
4. **Tester les endpoints individuellement:**
   - `test_spectateurs.php` - Tout en un
   - `debug_intervention_viewers.php` - État table
   - `get_intervention_broadcast.php` - Interventions actives

## 📞 CONTACT DEBUG

Si après tout ça rien ne marche, copier-coller dans un message:
```
- URL du live: ...
- IS_LOGGED_IN: ...
- IS_OWNER: ...
- LIVE_ID: ...
- Logs console (copier-coller les 20 dernières lignes)
- Résultat de debug_intervention_viewers.php
```
