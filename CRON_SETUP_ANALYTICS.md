# Configuration CRON pour nettoyage automatique des événements analytics

## Installation du CRON

### Sur Linux/Unix
Ajoutez cette ligne dans votre crontab (`crontab -e`) :

```bash
# Nettoyage des événements analytics (tous les jours à 2h du matin)
0 2 * * * /usr/bin/php /chemin/vers/votre/projet/cron_cleanup_old_analytics.php >> /chemin/vers/votre/projet/logs/analytics_cleanup.log 2>&1
```

### Sur Windows (Planificateur de tâches)

1. Ouvrir le Planificateur de tâches Windows
2. Créer une nouvelle tâche
3. Déclencher : Quotidien à 2h00
4. Action : `C:\xampp\php\php.exe`
5. Arguments : `C:\xampp\htdocs\EVANTO\KIMRAH\cron_cleanup_old_analytics.php`

### Test manuel

Pour tester le script manuellement :

```bash
php cron_cleanup_old_analytics.php
```

## Configuration

Le script supprime automatiquement :
- ✓ Les événements de plus de 30 jours
- ✓ Optimise la table après suppression
- ✓ Log les résultats dans `logs/analytics_cleanup.log`

## Création du dossier logs

```bash
mkdir logs
chmod 777 logs
```

## Vérification

Pour vérifier que le CRON fonctionne :

```bash
tail -f logs/analytics_cleanup.log
```
