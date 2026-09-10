# 📝 Guide d'Intégration Rapide

## 🚀 Mise en Place en 5 Minutes

### Étape 1️⃣ : Exécuter le Script SQL (OBLIGATOIRE)

Ouvrez phpMyAdmin et exécutez le fichier `optimize_analytics_indexes.sql` :

```sql
-- OU exécutez cette commande dans le terminal
mysql -u votre_user -p votre_database < optimize_analytics_indexes.sql
```

### Étape 2️⃣ : Ajouter le CSS dans votre Header

Dans votre fichier `header.php` ou équivalent, ajoutez cette ligne dans la section `<head>` :

```html
<link rel="stylesheet" href="assets/css/recent-products-loader.css">
```

### Étape 3️⃣ : Inclure le Composant dans vos Pages

Dans la page où vous voulez afficher les produits récemment consultés, incluez simplement :

```php
<?php include('Produits_consulte.php'); ?>
```

### Étape 4️⃣ : Tester l'Installation

1. **Test de diagnostic** :
   ```
   http://localhost/EVANTO/KIMRAH/diagnostic_recent_products.php
   ```
   ✓ Vérifie que tout est bien configuré

2. **Générer des événements de test** (si nécessaire) :
   ```
   http://localhost/EVANTO/KIMRAH/generate_test_events.php
   ```
   ✓ Crée des données de test

3. **Page de test interactive** :
   ```
   http://localhost/EVANTO/KIMRAH/test_recent_products.html
   ```
   ✓ Interface de test complète

4. **Tester l'endpoint directement** :
   ```
   http://localhost/EVANTO/KIMRAH/ajax_recent_products.php?limit=8
   ```
   ✓ Doit retourner du JSON

### Étape 5️⃣ : Configurer le Nettoyage Automatique (Recommandé)

#### Windows + XAMPP :

1. Ouvrir le **Planificateur de tâches Windows**
2. Créer une nouvelle tâche :
   - **Nom** : Nettoyage Analytics KIMRAH
   - **Déclencheur** : Quotidien à 2h00
   - **Action** :
     - Programme : `C:\xampp\php\php.exe`
     - Arguments : `C:\xampp\htdocs\EVANTO\KIMRAH\cron_cleanup_old_analytics.php`

#### Linux/Mac :

```bash
crontab -e
```

Ajoutez :
```bash
0 2 * * * /usr/bin/php /path/to/cron_cleanup_old_analytics.php
```

---

## ✅ Checklist de Vérification

- [ ] Script SQL exécuté (indexes créés)
- [ ] CSS ajouté au header
- [ ] Dossier `logs/` créé avec permissions d'écriture
- [ ] Page de diagnostic testée et OK
- [ ] Génération d'événements de test réussie
- [ ] CRON configuré (optionnel mais recommandé)
- [ ] Page de test HTML fonctionne
- [ ] Endpoint AJAX retourne des données JSON

---

## 🎯 Utilisation

Le système fonctionne automatiquement :
- ✓ **Utilisateur connecté** → Affiche ses produits consultés basés sur son `cust_id`
- ✓ **Visiteur anonyme** → Affiche les produits basés sur `session_id` et `ip_address`
- ✓ **Chargement instantané** → AJAX sans rechargement de page
- ✓ **Performance optimale** → Indexes SQL pour vitesse maximale
- ✓ **Maintenance auto** → Nettoyage des vieux événements via CRON

---

## 🐛 Dépannage Rapide

### Aucun produit ne s'affiche ?

```php
// Vérifier qu'il y a des événements
SELECT COUNT(*) FROM tbl_analytics_events WHERE event_type = 'view_product';

// Si 0, générez des événements de test
http://localhost/EVANTO/KIMRAH/generate_test_events.php
```

### Erreur "Table doesn't exist" ?

```sql
-- Vérifier que la table existe
SHOW TABLES LIKE 'tbl_analytics_events';

-- Si elle n'existe pas, créez-la (exemple basique)
CREATE TABLE tbl_analytics_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(50),
    product_id INT,
    cust_id INT NULL,
    session_id VARCHAR(100),
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_event_type (event_type),
    INDEX idx_product (product_id)
);
```

### Performances lentes ?

1. Vérifiez les index :
   ```sql
   SHOW INDEX FROM tbl_analytics_events;
   ```

2. Si manquants, exécutez `optimize_analytics_indexes.sql`

3. Nettoyez les vieux événements :
   ```bash
   php cron_cleanup_old_analytics.php
   ```

---

## 📞 Support

Pour des problèmes :
1. Consultez `diagnostic_recent_products.php`
2. Vérifiez la console JavaScript (F12)
3. Consultez `logs/analytics_cleanup.log`
4. Vérifiez le log PHP : `php_error.log`

---

**🎉 Félicitations !** Votre système de produits récemment consultés est maintenant opérationnel et optimisé !
