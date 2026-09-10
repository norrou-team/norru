# Système de Compte à Rebours Dynamique

## 📋 Fonctionnalités

Le système gère automatiquement les offres temporaires avec compte à rebours :

### ✅ Ce qui fonctionne

1. **Affichage conditionnel** : Le countdown s'affiche uniquement si :
   - `end_date` existe dans la table `tbl_product`
   - La date est dans le futur
   - `offre_speciale = 1`

2. **Mise à jour automatique** : 
   - Au chargement des produits, les offres expirées sont nettoyées
   - `offre_speciale` passe à 0
   - `pourcentage_promo` passe à 0

3. **Countdown en temps réel** :
   - Format : `JJ:HH:MM:SS`
   - Se met à jour chaque seconde
   - Disparaît automatiquement à l'expiration

4. **Expiration côté client** :
   - Le badge "Offre spéciale" disparaît
   - Le countdown est supprimé du DOM
   - Appel AJAX pour confirmer l'expiration

## 🗄️ Configuration Base de Données

### Structure requise dans `tbl_product`

```sql
end_date         DATETIME      -- Date de fin de l'offre (ex: 2025-12-25 23:59:59)
offre_speciale   TINYINT(1)    -- 1 = offre active, 0 = produit normal
pourcentage_promo INT          -- % de réduction (optionnel)
```

### Ajouter une offre temporaire

```sql
-- Exemple: Offre jusqu'au 31 décembre 2025 à minuit
UPDATE tbl_product 
SET end_date = '2025-12-31 23:59:59',
    offre_speciale = 1,
    pourcentage_promo = 20
WHERE p_id = 123;
```

### Vérifier les offres actives

```sql
SELECT p_id, p_name, end_date, offre_speciale 
FROM tbl_product 
WHERE offre_speciale = 1 
AND end_date > NOW();
```

## 🔧 Fichiers modifiés

1. **ajax_filtre_boutique.php** : Nettoie les offres expirées + génère le HTML du countdown
2. **views/boutique.views.php** : JavaScript pour animer le countdown
3. **ajax_expire_offer.php** : Endpoint pour marquer une offre comme expirée
4. **cron_cleanup_expired_offers.php** : Tâche planifiée pour nettoyer périodiquement

## ⏰ Automatisation (Optionnel)

### Option 1: Cron (Linux/Mac)

```bash
# Exécuter toutes les heures
0 * * * * php /path/to/cron_cleanup_expired_offers.php
```

### Option 2: Tâche planifiée Windows

1. Ouvrir "Planificateur de tâches"
2. Créer une tâche de base
3. Déclencheur : Quotidien à 00:00
4. Action : `C:\xampp\php\php.exe`
5. Arguments : `C:\xampp\htdocs\EVANTO\KIMRAH\cron_cleanup_expired_offers.php`

### Option 3: Via URL (avec protection)

Modifier le token dans `cron_cleanup_expired_offers.php` puis :

```
http://votresite.com/cron_cleanup_expired_offers.php?token=VOTRE_TOKEN_SECRET_ICI
```

## 🎨 Style CSS

Le countdown a déjà un style par défaut dans `views/boutique.views.php` :

```css
.product-countdown-container {
    position: absolute;
    bottom: 10px;
    left: 10px;
    z-index: 10;
}

.product-countdown {
    background: rgba(0,0,0,0.75);
    color: #fff;
    padding: 8px 12px;
    border-radius: 4px;
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 0.5px;
}
```

## 🧪 Test

1. **Vérifier les dates** : Ouvrir `test_countdown.php`
2. **Ajouter une offre test** :

```sql
UPDATE tbl_product 
SET end_date = DATE_ADD(NOW(), INTERVAL 2 MINUTE),
    offre_speciale = 1
WHERE p_id = 1;
```

3. Recharger la page boutique
4. Le countdown devrait apparaître et expirer après 2 minutes

## 🐛 Dépannage

### Le countdown ne s'affiche pas

1. Vérifier que `end_date` est bien rempli et futur
2. Vérifier que `offre_speciale = 1`
3. Ouvrir la console navigateur (F12) pour voir les erreurs JS
4. Vérifier dans `test_countdown.php`

### Le countdown reste après expiration

- Vider le cache du navigateur (Ctrl+F5)
- Vérifier que le script JS `initCountdowns()` est chargé
- Recharger la page

### Les offres ne se mettent pas à jour

- Exécuter manuellement : `cron_cleanup_expired_offers.php`
- Vérifier les permissions d'écriture sur `/logs`
- Vérifier la connexion PDO dans `config.php`

## 📝 Notes

- Le nettoyage automatique se fait à chaque chargement de produits
- Le countdown est purement visuel côté client
- La mise à jour DB est garantie côté serveur
- Compatible avec AJAX et scroll infini
