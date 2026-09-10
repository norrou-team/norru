# 🚨 SOLUTION RAPIDE - Erreurs JSON

## ❌ Problème détecté :

```
LIVE_ID = 0 - Aucun live spécifié!
Erreur: JSON.parse: unexpected character
```

## ✅ SOLUTION EN 3 ÉTAPES :

### 1. 🔍 DIAGNOSTIC COMPLET
Ouvrir dans le navigateur :
```
http://localhost/xampp/htdocs/.../live/diagnostic.php
```

Cette page vous dira EXACTEMENT ce qui ne va pas.

### 2. 📺 TROUVER UN LIVE ACTIF

**Option A - Depuis diagnostic.php :**
- Si un live est trouvé → Cliquer sur le lien "Ouvrir le live"

**Option B - Manuellement :**
```
http://localhost/.../live/index.php?live_id=1&seller_id=1
```
(Remplacer 1 par les vrais IDs)

**Option C - Créer un live :**
1. Se connecter en tant que vendeur
2. Aller dans la boutique
3. Créer/Démarrer un live

### 3. 🧪 TESTER

Une fois le live ouvert avec les bons paramètres :
1. Ouvrir la console (F12)
2. Chercher : `✅ 👁️ Démarrage du polling spectateurs`
3. Si vous voyez ce message → ✅ Ça marche !

## 🔧 CORRECTION DES ERREURS JSON

Les fichiers ont été corrigés pour :
- ✅ Chercher automatiquement le fichier config.php
- ✅ Afficher des erreurs JSON propres
- ✅ Gérer les erreurs PHP sans casser le JSON

**Fichiers modifiés :**
- `livekite/debug_intervention_viewers.php`
- `livekite/track_intervention_view.php`
- `livekite/get_intervention_viewers.php`

## 📊 VÉRIFICATION

Après avoir ouvert un live avec `?live_id=X&seller_id=Y` :

**Dans test_spectateurs.php, vous devriez voir :**
```
✅ Variables: {
  "CURRENT_CUST_ID": 18,
  "LIVE_ID": 123,  ← PLUS 0 !
  "IS_OWNER": false,
  "IS_LOGGED_IN": true
}
```

**Et plus d'erreur JSON !**

## 🎯 PROCHAINES ÉTAPES

1. **Ouvrir diagnostic.php** → Voir l'état complet
2. **Cliquer sur le lien du live** → Ouvre avec bons paramètres
3. **F12 pour voir les logs** → Vérifier le polling
4. **Tester une intervention** → Voir notification + PiP

## 💡 ASTUCE

Pour tester rapidement avec 2 comptes :
1. **Navigateur normal** : Compte Vendeur (démarre le live)
2. **Mode incognito** : Compte Client A (demande intervention)
3. **Autre navigateur** : Compte Client B (voit la notification)

---

**Résumé :** Le LIVE_ID=0 est normal si aucun ID n'est dans l'URL. 
→ Solution : Ajouter `?live_id=X&seller_id=Y` dans l'URL
→ Ou utiliser diagnostic.php pour trouver et ouvrir un live actif !
