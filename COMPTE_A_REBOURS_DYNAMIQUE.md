# Système de Compte à Rebours Dynamique pour les Offres Spéciales

## Vue d'ensemble

Le système de compte à rebours dynamique permet d'afficher un timer en temps réel pour les produits en offre spéciale. Quand l'offre expire, le compte à rebours et le badge "Offre" disparaissent automatiquement.

## Fonctionnalités

### 1. Compte à Rebours Dynamique
- **Mise à jour en temps réel** : Le compteur se met à jour chaque seconde
- **Format** : JJ:HH:MM:SS (Jours:Heures:Minutes:Secondes)
- **Effets visuels d'urgence** :
  - Moins de 24h : Badge rouge avec animation de pulsation
  - Moins de 1h : Animation plus rapide pour attirer l'attention

### 2. Expiration Automatique
Quand le compte à rebours atteint 0:
1. **Côté Client (JavaScript)** :
   - Le compteur disparaît avec animation fadeOut
   - Le badge "Offre spéciale" est supprimé
   - Un badge temporaire "Offre expirée" s'affiche pendant 3 secondes
   - Appel AJAX à `ajax_expire_offer.php` pour mettre à jour la base de données

2. **Côté Serveur (PHP)** :
   - `ajax_expire_offer.php` : Met à jour `offre_speciale = 0` dans `tbl_product`
   - `cron_cleanup_expired_offers.php` : Nettoie les offres expirées toutes les heures (backup)

## Fichiers Modifiés

### 1. `views/boutique.views.php`
**Fonction `startCountdownElem()`** - Ligne ~1345
```javascript
- Initialise et gère le compte à rebours
- Calcule le temps restant chaque seconde
- Applique les effets visuels selon l'urgence
- Gère l'expiration automatique
- Envoie les données au serveur via AJAX
```

**Styles CSS** - Ligne ~135
```css
- .product-countdown : Style du compteur
- @keyframes pulse : Animation de pulsation
- .offer-expired-badge : Badge d'expiration temporaire
- #produits-resultats.loading : Effet de chargement
```

### 2. `ajax_filtre_boutique.php`
**Fonction `product_card_html()`** - Ligne ~75
```php
// Génère le HTML du compte à rebours pour chaque produit
if (!empty($p['end_date']) && $p['offre_speciale'] == 1) {
    $ts = strtotime($p['end_date']);
    if ($ts && $ts > time()) {
        $until = date('Y/m/d H:i:s', $ts);
        $countdown_html = '<div class="product-countdown-container">
            <div class="product-countdown" 
                 data-until="' . $until . '" 
                 data-product-id="' . $p_id . '">
                00:00:00:00
            </div>
        </div>';
    }
}
```

### 3. `ajax_expire_offer.php`
**Endpoint AJAX** - Gestion de l'expiration
```php
- Reçoit le product_id en POST
- Vérifie que l'offre est expirée (end_date < NOW())
- Met à jour offre_speciale = 0 dans tbl_product
- Retourne un JSON avec le statut
```

### 4. `cron_cleanup_expired_offers.php`
**Script CRON** - Nettoyage automatique
```php
- S'exécute toutes les heures
- Nettoie toutes les offres expirées en une seule requête
- Log les actions dans logs/cron_cleanup.log
```

## Configuration de la Base de Données

### Table `tbl_product`
Colonnes requises :
```sql
- p_id : INT (ID du produit)
- offre_speciale : TINYINT (1 = offre active, 0 = pas d'offre)
- end_date : DATETIME (Date de fin de l'offre)
- pourcentage_promo : INT (Pourcentage de réduction)
```

## Installation du CRON

### Option 1 : Cron Linux/Unix
```bash
# Ouvrir crontab
crontab -e

# Ajouter cette ligne pour exécuter toutes les heures
0 * * * * php /chemin/vers/cron_cleanup_expired_offers.php
```

### Option 2 : Tâche Windows
```powershell
# Créer une tâche planifiée qui exécute toutes les heures
schtasks /create /tn "Cleanup Expired Offers" /tr "php c:\xampp\htdocs\EVANTO\KIMRAH\cron_cleanup_expired_offers.php" /sc hourly
```

### Option 3 : URL avec Token
Appeler via HTTP avec un token secret :
```
http://localhost/EVANTO/KIMRAH/cron_cleanup_expired_offers.php?token=VOTRE_TOKEN_SECRET_ICI
```

## Fonctionnement Détaillé

### Initialisation du Compte à Rebours
```javascript
1. Au chargement de la page : initCountdowns() est appelé
2. Pour chaque produit avec classe .product-countdown :
   - Récupération de data-until (date de fin)
   - Normalisation du format de date
   - Démarrage du setInterval (1 seconde)
```

### Mise à Jour en Temps Réel
```javascript
Chaque seconde (fonction tick()) :
1. Calcul du temps restant : target - now
2. Conversion en jours, heures, minutes, secondes
3. Affichage du format JJ:HH:MM:SS
4. Application des effets visuels selon l'urgence
5. Vérification si le temps est écoulé (diff <= 0)
```

### Expiration
```javascript
Quand diff <= 0 :
1. Arrêt du setInterval
2. FadeOut du compteur (400ms)
3. FadeOut du badge "Offre" (300ms)
4. Affichage badge "Offre expirée" (3 secondes)
5. Appel AJAX à ajax_expire_offer.php
6. Mise à jour de la base de données
```

## Gestion du Chargement AJAX

```javascript
// Après chaque chargement AJAX de produits
$(document).ajaxComplete(function(event, xhr, settings){ 
    if(settings.url && settings.url.indexOf('ajax_filtre_boutique') !== -1) {
        console.log('AJAX complete, re-initializing countdowns...');
        setTimeout(initCountdowns, 100); // Réinitialiser les compteurs
    }
});
```

## Tests

### Test 1 : Affichage du Compte à Rebours
1. Créer un produit avec `offre_speciale = 1`
2. Définir `end_date` dans le futur (ex: dans 1 heure)
3. Aller sur la page boutique
4. Vérifier que le compteur s'affiche et se met à jour chaque seconde

### Test 2 : Expiration Automatique
1. Créer un produit avec `end_date` dans 2 minutes
2. Observer le compteur
3. Quand il atteint 00:00:00:00 :
   - Le compteur doit disparaître
   - Le badge "Offre" doit disparaître
   - "Offre expirée" doit s'afficher temporairement
   - Vérifier dans la base que `offre_speciale = 0`

### Test 3 : Effets d'Urgence
1. Créer un produit avec `end_date` dans 20 heures
2. Vérifier l'animation de pulsation (rouge)
3. Créer un produit avec `end_date` dans 30 minutes
4. Vérifier l'animation rapide

### Test 4 : CRON
1. Créer des produits avec `end_date` dans le passé
2. Exécuter manuellement : `php cron_cleanup_expired_offers.php`
3. Vérifier que `offre_speciale` est passé à 0
4. Vérifier le log dans `logs/cron_cleanup.log`

## Dépannage

### Le compte à rebours ne s'affiche pas
- Vérifier que `end_date` est bien au format `YYYY-MM-DD HH:MM:SS`
- Vérifier que `offre_speciale = 1` dans la base
- Vérifier la console JavaScript pour les erreurs
- Vérifier que jQuery est bien chargé

### Le compte à rebours ne se met pas à jour
- Vérifier que `setInterval` n'est pas bloqué
- Vérifier qu'il n'y a pas d'erreurs JavaScript
- Vérifier que l'élément a bien l'attribut `data-until`

### L'expiration ne fonctionne pas
- Vérifier que `ajax_expire_offer.php` est accessible
- Vérifier les permissions du fichier
- Vérifier les logs d'erreurs PHP
- Vérifier la console réseau pour les requêtes AJAX

### Le CRON ne fonctionne pas
- Vérifier les permissions du fichier
- Vérifier que le chemin PHP est correct
- Vérifier le log : `logs/cron_cleanup.log`
- Tester manuellement : `php cron_cleanup_expired_offers.php`

## Améliorations Futures

1. **Notifications** : Envoyer une notification aux vendeurs quand une offre expire
2. **Statistiques** : Tracker les ventes avant/pendant/après les offres
3. **Renouvellement automatique** : Option pour renouveler automatiquement les offres
4. **Email** : Envoyer un email aux clients qui ont le produit en wishlist
5. **WebSocket** : Utiliser WebSocket pour une synchronisation temps réel entre tous les clients

## Performance

- **Optimisation** : Les compteurs utilisent `setInterval` natif (pas de surcharge)
- **Cache** : Aucun appel serveur pendant le compte à rebours
- **AJAX** : Un seul appel AJAX à l'expiration
- **CRON** : Une requête UPDATE groupée toutes les heures
- **Animation CSS** : Accélération matérielle avec `transform`

## Sécurité

- **Validation** : Toutes les entrées sont validées (intval, strtotime)
- **PDO** : Requêtes préparées pour éviter les injections SQL
- **Token CRON** : Protection par token pour l'accès HTTP au CRON
- **Vérification serveur** : Le serveur vérifie que l'offre est vraiment expirée

---

**Date de mise à jour** : 31 Décembre 2025
**Version** : 2.0
**Auteur** : GitHub Copilot
