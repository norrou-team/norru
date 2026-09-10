# 🚨 Guide de Dépannage - Timeout Filtrage

## Problème : "Temps d'attente dépassé"

### ✅ Solutions appliquées :

1. **Timeout augmenté à 15 secondes** (au lieu de 10s)
2. **Retry automatique** : 2 tentatives supplémentaires en cas d'échec
3. **Requêtes SQL ultra-simplifiées** : Suppression du LEFT JOIN coûteux
4. **Pré-chargement des ratings** : 1 seule requête au lieu de N requêtes
5. **Compression GZIP** : Réduction de 50-70% de la taille des données
6. **16 produits par page** : Moins de requêtes au total
7. **Cache des ratings** : Évite les calculs répétitifs

### 📋 Checklist de vérification :

#### 1. Vérifier les index (CRITIQUE) 
```bash
# Ouvrir : http://localhost/EVANTO/KIMRAH/check_performance.php
# Vérifier que tous les index sont présents
```

Si des index manquent :
1. Ouvrir phpMyAdmin
2. Sélectionner votre base de données
3. Aller dans "SQL"
4. Copier/coller le contenu de `optimize_indexes.sql`
5. Cliquer "Exécuter"

#### 2. Tester les performances
```bash
# Ouvrir : http://localhost/EVANTO/KIMRAH/test_performance.php?id=1
# Tous les tests doivent être < 500ms
```

#### 3. Vérifier la configuration PHP
Ouvrir `php.ini` et vérifier :
```ini
max_execution_time = 60
memory_limit = 256M
post_max_size = 16M
upload_max_filesize = 16M
```

#### 4. Nettoyer les offres expirées
```bash
# Méthode 1 : Via navigateur
http://localhost/EVANTO/KIMRAH/cron_cleanup_offers.php?force=1

# Méthode 2 : Via ligne de commande
php c:\xampp\htdocs\EVANTO\KIMRAH\cron_cleanup_offers.php
```

### 🔍 Diagnostic des erreurs courantes :

#### A. "Timeout" persistant
**Causes possibles :**
- Index manquants → Exécuter `optimize_indexes.sql`
- Base de données trop lente → Redémarrer MySQL
- Trop de produits → Augmenter à 20 produits/page dans `ajax_filtre_boutique.php` ligne 14

**Solution rapide :**
```php
// Dans ajax_filtre_boutique.php, ligne 14
$limit = 20; // Augmenter si nécessaire
```

#### B. "Connexion perdue"
**Causes possibles :**
- Problème réseau
- MySQL déconnecté
- Fichier trop lourd

**Solution :**
1. Vérifier que MySQL est démarré dans XAMPP
2. Tester la connexion à la base de données
3. Vider le cache du navigateur

#### C. "Erreur 500"
**Causes possibles :**
- Erreur PHP
- Syntaxe SQL incorrecte

**Solution :**
1. Activer les logs PHP
2. Vérifier `error.log` dans xampp/apache/logs
3. Vérifier les erreurs dans la console du navigateur (F12)

### 🎯 Optimisations supplémentaires si besoin :

#### Option 1 : Désactiver temporairement les ratings
Dans `ajax_filtre_boutique.php`, commenter le calcul des ratings :
```php
// Pré-chargement des ratings (DÉSACTIVÉ pour test)
$ratingsCache = [];
/*
if(!empty($rows)){
    // ... code ratings ...
}
*/
```

#### Option 2 : Augmenter le cache
Dans `boutique.views.php`, augmenter le cache :
```javascript
const resultsCache = {}; // Déjà présent
// Ajouter une limite de cache si mémoire limitée
const MAX_CACHE_SIZE = 50; // 50 ensembles de résultats max
```

#### Option 3 : Désactiver le scroll infini temporairement
Dans `boutique.views.php`, commenter le scroll infini :
```javascript
// Désactiver temporairement
/*
$(window).on('scroll', function(){
    // ...
});
*/
```

### 📊 Performances attendues :

| Situation | Temps | Statut |
|-----------|-------|--------|
| < 300ms | ⚡ Excellent | Parfait |
| 300-800ms | ✓ Bon | Acceptable |
| 800-1500ms | ⚠️ Moyen | À améliorer |
| > 1500ms | ❌ Lent | Problème ! |

### 🆘 Support d'urgence :

Si rien ne fonctionne :

1. **Mode Debug** : Activer les logs
```javascript
// Dans boutique.views.php ligne ~1050
const DEBUG = true; // Mettre à true
```

2. **Vérifier la console** : Ouvrir F12 dans le navigateur

3. **Tester directement** : 
```bash
# Test direct de l'AJAX
curl -X POST http://localhost/EVANTO/KIMRAH/ajax_filtre_boutique.php \
  -d "id_boutique=1&page=1"
```

4. **Logs MySQL** : 
```sql
-- Activer le slow query log
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 0.5;
-- Vérifier ensuite : C:\xampp\mysql\data\slow.log
```

### 📞 Dernière solution :

Si le problème persiste après toutes ces étapes :
1. Notez l'erreur exacte dans la console (F12)
2. Vérifiez `check_performance.php` pour identifier le problème
3. Vérifiez que MySQL ne manque pas de mémoire dans le gestionnaire de tâches
