# 🔍 MODE DEBUG ACTIVÉ - Guide de dépannage

## ✅ Changements appliqués :

### Frontend (boutique.views.php)
- ✅ DEBUG activé (logs en ROUGE dans la console)
- ✅ Logs détaillés sur chaque clic
- ✅ Logs sur les valeurs des filtres
- ✅ Logs sur les requêtes AJAX
- ✅ Logs sur les réponses reçues

### Backend (ajax_filtre_boutique.php)
- ✅ Fonction debug_log() ajoutée
- ✅ Logs de tous les paramètres reçus
- ✅ Logs des requêtes SQL générées
- ✅ Logs du nombre de produits trouvés

## 🧪 Comment tester :

### 1. Ouvrir la console (F12)

Dans Chrome/Firefox : Appuyez sur **F12**, puis allez dans l'onglet **Console**

### 2. Rafraîchir la page (CTRL+F5)

Cela force le rechargement du JavaScript

### 3. Cliquer sur une catégorie

Vous devriez voir dans la console :

```
[FILTRAGE] === CLIC CATÉGORIE ===
[FILTRAGE] Categorie ID: 1 (type: number)
[FILTRAGE] Nom: Électronique (5)
[FILTRAGE] Classe active ajoutée
[FILTRAGE] Select filtre-categorie mis à jour: 1
[FILTRAGE] Déclenchement chargerProduits(true)
[FILTRAGE] === DEBUT chargerProduits ===
[FILTRAGE] Reset: true
[FILTRAGE] Valeurs des filtres:
[FILTRAGE]   - Categorie: 1 (type: string)
[FILTRAGE]   - Tri: 
[FILTRAGE]   - Recherche: 
[FILTRAGE]   - Offre: 
[FILTRAGE]   - Page: 1
[FILTRAGE] Réponse AJAX reçue: {status: "success", html: "...", ...}
[FILTRAGE] Produits reçus: 20 / 45
```

### 4. Vérifier les logs PHP

Dans XAMPP, ouvrir : `C:\xampp\apache\logs\error.log`

Vous devriez voir :

```
[FILTRAGE DEBUG] === DEBUT REQUETE AJAX ===
[FILTRAGE DEBUG] POST data: {"id_boutique":"1","categorie":"1",...}
[FILTRAGE DEBUG] Parametres recus:
[FILTRAGE DEBUG]   - categorie: '1' (type: string)
[FILTRAGE DEBUG] Filtre categorie applique: 1
[FILTRAGE DEBUG] Total produits trouves: 45
```

## 🔍 Diagnostic des problèmes :

### Problème 1 : "Categorie ID: undefined"

**Symptôme** : Le console.log montre `Categorie ID: undefined`

**Solution** : L'attribut `data-category` n'est pas défini sur le lien

Vérifier dans le HTML :
```html
<a href="#" class="category-filter" data-category="1">
```

### Problème 2 : "Select filtre-categorie mis à jour: ''"

**Symptôme** : Le select reste vide après le clic

**Solution** : Le select est peut-être régénéré. Vérifier que `#filtre-categorie` existe.

Dans la console :
```javascript
$('#filtre-categorie').length  // Doit retourner 1
```

### Problème 3 : "Total produits trouves: 0"

**Symptôme** : Backend trouve 0 produits

**Causes possibles** :
1. Mauvaise catégorie ID
2. Aucun produit dans cette catégorie
3. Tous les produits sont inactifs (p_is_active = 0)

**Vérification SQL** :
```sql
SELECT COUNT(*) FROM tbl_product 
WHERE nom_boutique = 'VotreBoutique' 
AND tcat_id = 1 
AND p_is_active = 1;
```

### Problème 4 : Requête AJAX échoue

**Symptôme** : Erreur 500 ou timeout

**Solution** : Regarder error.log pour voir l'erreur PHP exacte

## 📊 Checklist de vérification :

- [ ] Console ouverte (F12)
- [ ] Page rechargée (CTRL+F5)
- [ ] Logs rouges visibles dans la console
- [ ] Clic sur "Toutes" affiche tous les produits
- [ ] Clic sur catégorie affiche les bons produits
- [ ] Nombre de produits cohérent

## 🎯 Test rapide :

1. Cliquez sur **"Toutes"**
   - Console doit montrer : `Categorie ID: "" (type: string)` ou `undefined`
   - Backend doit montrer : `Pas de filtre categorie`
   - Doit afficher TOUS les produits

2. Cliquez sur une catégorie (ex: Électronique)
   - Console doit montrer : `Categorie ID: 1 (type: number)`
   - Backend doit montrer : `Filtre categorie applique: 1`
   - Doit afficher uniquement les produits de cette catégorie

## 🆘 Si rien ne fonctionne :

1. **Désactiver le cache** :
   ```javascript
   // Dans la console
   localStorage.clear();
   sessionStorage.clear();
   location.reload(true);
   ```

2. **Tester directement l'AJAX** :
   ```javascript
   $.post('ajax_filtre_boutique.php', {
       id_boutique: 1,
       categorie: '1',
       page: 1
   }).done(function(res) {
       console.log('Résultat:', res);
   });
   ```

3. **Vérifier la base de données** :
   ```sql
   -- Voir toutes les catégories disponibles
   SELECT DISTINCT tc.tcat_id, tc.tcat_name, COUNT(p.p_id) as count
   FROM tbl_product p
   JOIN tbl_top_category tc ON p.tcat_id = tc.tcat_id
   WHERE p.nom_boutique = 'VotreBoutique' AND p.p_is_active = 1
   GROUP BY tc.tcat_id, tc.tcat_name;
   ```

## 💡 Désactiver les logs (après debug)

Une fois le problème trouvé, désactivez les logs :

**Frontend** (ligne ~1059) :
```javascript
const DEBUG = false;
```

**Backend** (ligne ~9) :
```php
$debug = false;
```
