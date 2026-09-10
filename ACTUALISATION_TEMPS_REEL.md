# 🔄 Actualisation Automatique en Temps Réel

## ✅ Système Installé

Le système est maintenant configuré pour s'actualiser **automatiquement et en temps réel** sans recharger la page !

## 🎯 Comment ça fonctionne

### 1. **Actualisation automatique toutes les 30 secondes**
   - La section se rafraîchit en arrière-plan
   - Aucun impact sur la navigation
   - Détecte automatiquement les nouveaux produits consultés

### 2. **Actualisation immédiate après consultation d'un produit**
   - Quand vous consultez un produit
   - La section se met à jour 1 seconde après
   - Sans recharger la page !

### 3. **Synchronisation multi-onglets**
   - Si vous consultez un produit dans un onglet
   - Les autres onglets se synchronisent automatiquement
   - Via localStorage

## 📋 Intégration Complète

### Étape 1 : Ajouter le script sur la page produit

Dans votre fichier `product.php` (page de détail du produit), ajoutez **juste avant `</body>`** :

```php
<?php include('script_product_view_trigger.php'); ?>
```

**OU** copiez directement ce code :

```html
<script>
(function() {
    'use strict';
    
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', notifyProductView);
    } else {
        notifyProductView();
    }
    
    function notifyProductView() {
        const event = new CustomEvent('productViewed', {
            detail: {
                productId: <?php echo isset($_GET['id']) ? intval($_GET['id']) : 'null'; ?>,
                timestamp: Date.now()
            }
        });
        document.dispatchEvent(event);
        
        try {
            localStorage.setItem('lastProductViewed', JSON.stringify({
                productId: <?php echo isset($_GET['id']) ? intval($_GET['id']) : 'null'; ?>,
                timestamp: Date.now()
            }));
        } catch (e) {}
    }
})();
</script>
```

### Étape 2 : Vérifier que ajax_track_event.php enregistre les vues

Assurez-vous que quand on consulte un produit, un événement est bien enregistré dans `tbl_analytics_events` avec :
- `event_type = 'view_product'`
- `product_id = [id du produit]`
- `cust_id` (si connecté) ou `session_id` (si visiteur)

## 🚀 Fonctionnalités

### ✅ Actualisation automatique
```javascript
// Toutes les 30 secondes en arrière-plan
setInterval(() => loadRecentProducts(true), 30000);
```

### ✅ Actualisation manuelle
```javascript
// Depuis n'importe où dans votre code
window.refreshRecentProducts();
```

### ✅ Événement de consultation
```javascript
// Déclenche l'actualisation après 1 seconde
document.addEventListener('productViewed', function(e) {
    setTimeout(() => loadRecentProducts(true), 1000);
});
```

### ✅ Hash de détection de changement
```javascript
// Ne réinitialise Swiper que si les produits ont changé
const newHash = data.products.map(p => p.p_id).join('-');
if (newHash !== currentProductsHash) {
    // Mettre à jour...
}
```

## 🎨 Performance

- ✅ **Léger** : Requête de 5-10 KB toutes les 30s
- ✅ **Intelligent** : Ne met à jour que si les produits changent
- ✅ **Non-bloquant** : Requêtes en arrière-plan silencieuses
- ✅ **Optimisé** : Évite les requêtes multiples simultanées

## 🧪 Test

### Test manuel de l'actualisation
Ouvrez la console (F12) et exécutez :
```javascript
window.refreshRecentProducts();
```

### Test de l'événement
Sur une page produit, exécutez :
```javascript
document.dispatchEvent(new CustomEvent('productViewed', {
    detail: { productId: 123, timestamp: Date.now() }
}));
```

### Test multi-onglets
1. Ouvrez 2 onglets avec la page d'accueil
2. Dans l'onglet 2, consultez un produit
3. Revenez à l'onglet 1 → Il se synchronise automatiquement

## 📊 Comportement

| Situation | Temps d'actualisation | Type |
|-----------|----------------------|------|
| Chargement initial | Immédiat | Avec skeleton loader |
| Consultation produit | 1 seconde | Silencieux |
| Polling automatique | 30 secondes | Silencieux |
| Multi-onglets | 1 seconde | Silencieux |
| Manuel (`refreshRecentProducts()`) | Immédiat | Silencieux |

## 🎯 Résumé

**Vous n'avez RIEN à faire !** Le système fonctionne automatiquement :

1. ✅ S'actualise tout seul toutes les 30 secondes
2. ✅ Détecte automatiquement les nouveaux produits consultés
3. ✅ Synchronise entre les onglets
4. ✅ Ultra-rapide et performant
5. ✅ Aucun rechargement de page nécessaire

**Pour une intégration parfaite :** Ajoutez juste le script sur la page produit (Étape 1 ci-dessus)

---

**Version** : 2.0 - Temps Réel  
**Date** : Janvier 2026
