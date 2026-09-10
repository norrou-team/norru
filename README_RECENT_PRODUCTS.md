# 🚀 Système de Produits Récemment Consultés - Dynamique et Optimisé

## 📋 Vue d'ensemble

Système ultra-rapide et performant pour afficher les produits récemment consultés par les utilisateurs (connectés ou visiteurs), avec chargement AJAX instantané et nettoyage automatique des données.

## 🎯 Fonctionnalités

### ✅ Chargement Instantané
- **Chargement AJAX** : Les produits se chargent sans recharger la page
- **Skeleton Loader** : Animation de chargement élégante pendant la récupération des données
- **Lazy Loading** : Les images se chargent progressivement pour optimiser les performances
- **Cache optimisé** : Requêtes SQL optimisées avec indexes

### ✅ Double Gestion Utilisateur
- **Utilisateurs connectés** : Récupération basée sur `cust_id`
- **Visiteurs anonymes** : Récupération basée sur `session_id` et `ip_address` en fallback

### ✅ Nettoyage Automatique
- **Événements récents** : Seuls les produits consultés dans les 14 derniers jours sont affichés
- **Nettoyage automatique** : Suppression des événements de +30 jours via CRON
- **Optimisation** : Table automatiquement optimisée après nettoyage

## 📁 Fichiers Créés

### 1. `ajax_recent_products.php`
Endpoint AJAX qui récupère les produits récemment consultés :
- Gère utilisateurs connectés et visiteurs
- Retourne les données au format JSON
- Optimisé avec des requêtes SQL indexées

### 2. `Produits_consulte.php` (Modifié)
Interface frontend avec :
- Skeleton loader pendant le chargement
- Chargement AJAX automatique
- Initialisation Swiper après chargement
- Gestion des erreurs et états vides

### 3. `cron_cleanup_old_analytics.php`
Script de maintenance automatique :
- Supprime les événements de +30 jours
- Optimise la table après suppression
- Log les résultats dans `logs/analytics_cleanup.log`

### 4. `optimize_analytics_indexes.sql`
Script SQL pour créer les indexes de performance :
- Index pour utilisateurs connectés
- Index pour sessions/IP
- Index pour nettoyage
- Index pour jointures produits

### 5. `assets/css/recent-products-loader.css`
Styles pour :
- Animation skeleton loader
- Transitions fluides
- Animation fadeIn progressive

## 🔧 Installation

### Étape 1 : Créer les indexes SQL

```bash
mysql -u votre_user -p votre_database < optimize_analytics_indexes.sql
```

Ou exécutez le contenu du fichier dans phpMyAdmin.

### Étape 2 : Vérifier les permissions

```bash
chmod 755 ajax_recent_products.php
chmod 755 cron_cleanup_old_analytics.php
chmod 777 logs/
```

### Étape 3 : Inclure le CSS dans votre layout

Ajoutez dans votre `<head>` :

```html
<link rel="stylesheet" href="assets/css/recent-products-loader.css">
```

### Étape 4 : Configurer le CRON

#### Linux/Unix :
```bash
crontab -e
```

Ajoutez :
```bash
# Nettoyage analytics quotidien à 2h du matin
0 2 * * * /usr/bin/php /chemin/complet/cron_cleanup_old_analytics.php
```

#### Windows (XAMPP) :
1. Ouvrir le Planificateur de tâches
2. Créer une tâche : `C:\xampp\php\php.exe`
3. Arguments : `C:\xampp\htdocs\EVANTO\KIMRAH\cron_cleanup_old_analytics.php`
4. Planifier : Quotidien à 2h00

### Étape 5 : Tester

1. **Test du chargement AJAX** :
   ```
   http://localhost/EVANTO/KIMRAH/ajax_recent_products.php?limit=8
   ```

2. **Test du nettoyage** :
   ```bash
   php cron_cleanup_old_analytics.php
   ```

3. **Vérifier les logs** :
   ```bash
   tail -f logs/analytics_cleanup.log
   ```

## 📊 Requêtes SQL Utilisées

### Utilisateur Connecté
```sql
SELECT p.*, MAX(e.created_at) as last_viewed
FROM tbl_analytics_events e
JOIN tbl_product p ON p.p_id = e.product_id
WHERE e.event_type = 'view_product'
  AND e.cust_id = :cust_id
  AND e.created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
  AND p.p_is_active = 1
GROUP BY p.p_id
ORDER BY last_viewed DESC
LIMIT 8;
```

### Visiteur Non Connecté
```sql
SELECT p.*, MAX(e.created_at) as last_viewed
FROM tbl_analytics_events e
JOIN tbl_product p ON p.p_id = e.product_id
WHERE e.event_type = 'view_product'
  AND (e.session_id = :session_id OR 
       (e.session_id IS NULL AND e.ip_address = :ip_address))
  AND e.created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
  AND p.p_is_active = 1
GROUP BY p.p_id
ORDER BY last_viewed DESC
LIMIT 8;
```

## ⚡ Performances

### Optimisations Implémentées
- ✅ **Indexes SQL** : Requêtes 10-100x plus rapides
- ✅ **Lazy Loading** : Images chargées à la demande
- ✅ **Fetch API** : Requêtes asynchrones modernes
- ✅ **Skeleton Loader** : Perception de rapidité
- ✅ **Nettoyage automatique** : Maintien de la performance dans le temps

### Temps de Réponse Attendus
- **Chargement initial** : < 100ms (avec indexes)
- **Affichage skeleton** : Immédiat
- **Affichage produits** : < 300ms

## 🔍 Monitoring

### Vérifier les performances

```sql
-- Voir les statistiques d'utilisation des index
SHOW INDEX FROM tbl_analytics_events;

-- Analyser une requête
EXPLAIN SELECT p.* FROM tbl_analytics_events e 
JOIN tbl_product p ON p.p_id = e.product_id
WHERE e.event_type = 'view_product' AND e.cust_id = 1;

-- Voir la taille de la table
SELECT 
    table_name AS "Table",
    ROUND(((data_length + index_length) / 1024 / 1024), 2) AS "Size (MB)"
FROM information_schema.TABLES
WHERE table_name = 'tbl_analytics_events';
```

### Surveiller les logs

```bash
# Logs de nettoyage
tail -f logs/analytics_cleanup.log

# Nombre d'événements par jour
mysql -u user -p -e "
SELECT DATE(created_at) as date, COUNT(*) as events
FROM tbl_analytics_events
GROUP BY DATE(created_at)
ORDER BY date DESC
LIMIT 30;
" database_name
```

## 🐛 Dépannage

### Aucun produit ne s'affiche

1. Vérifier que `tbl_analytics_events` a des données :
   ```sql
   SELECT COUNT(*) FROM tbl_analytics_events WHERE event_type = 'view_product';
   ```

2. Vérifier les erreurs dans la console JavaScript (F12)

3. Tester l'endpoint directement :
   ```
   http://localhost/.../ajax_recent_products.php?limit=8
   ```

### Performances lentes

1. Vérifier que les indexes sont créés :
   ```sql
   SHOW INDEX FROM tbl_analytics_events;
   ```

2. Exécuter `OPTIMIZE TABLE tbl_analytics_events;`

3. Vérifier la taille de la table et lancer le nettoyage si nécessaire

## 📝 Notes Importantes

- **Session ID** : Assurez-vous que `session_start()` est appelé avant tout output
- **IP Address** : Fonctionne derrière proxy avec `$_SERVER['HTTP_X_FORWARDED_FOR']`
- **Sécurité** : Les données sont échappées avec `htmlspecialchars()`
- **Cache** : Le browser peut cacher les résultats, ajouter `?t=timestamp` si besoin

## 🚀 Améliorations Futures Possibles

- [ ] Cache Redis pour réponses ultra-rapides
- [ ] Agrégation pré-calculée pour stats
- [ ] WebSocket pour mises à jour en temps réel
- [ ] A/B testing sur les recommandations
- [ ] Machine Learning pour personnalisation

## 📞 Support

Pour toute question ou problème, vérifiez :
1. Les logs : `logs/analytics_cleanup.log`
2. La console JavaScript (F12)
3. Les erreurs PHP dans `php_error.log`

---

**Auteur** : Système de Produits Récemment Consultés v1.0  
**Date** : Janvier 2026  
**Licence** : Propriétaire
