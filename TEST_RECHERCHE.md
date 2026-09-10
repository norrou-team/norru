# 🧪 GUIDE DE TEST - RECHERCHE INTELLIGENTE

## ✅ Corrections effectuées

### Fichier `recherche_pro.php`
1. ✅ Ajout des **styles CSS** pour les boutons de recherche par image et vocale
2. ✅ Ajout du **bouton 📸** (recherche par image) dans le HTML
3. ✅ Ajout de l'**input file** caché pour l'upload d'images
4. ✅ Suppression du **code JavaScript dupliqué** qui créait des conflits
5. ✅ Correction de la fonction `initImageSearch()` pour utiliser les éléments HTML existants

### Fichier `search_api.py`
1. ✅ Ajout de `import uvicorn`
2. ✅ Ajout du **middleware CORS** pour autoriser les requêtes depuis le frontend

---

## 🚀 Comment tester

### 1️⃣ Démarrer l'API Python

Ouvrir un terminal PowerShell dans `C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH` :

```powershell
# Vérifier que Python et les packages sont installés
python --version
pip list | findstr fastapi

# Démarrer l'API
python search_api.py
```

**Résultat attendu :**
```
INFO:     Uvicorn running on http://127.0.0.1:8000 (Press CTRL+C to quit)
INFO:     Started reloader process
INFO:     Started server process
INFO:     Waiting for application startup.
INFO:     Application startup complete.
```

### 2️⃣ Tester l'API directement

Dans un autre terminal :

```powershell
# Test de santé
curl http://127.0.0.1:8000/

# Test de recherche
curl -X POST http://127.0.0.1:8000/search `
  -H "Content-Type: application/json" `
  -d '{"keyword":"robe","limit":5}'
```

---

## 🌐 Tester dans le navigateur

### 1️⃣ Ouvrir la page de recherche

```
http://localhost/00/htdocs/EVANTO/KIMRAH/index.php
```

Ou incluez `recherche_pro.php` dans une page existante :
```php
<?php include 'recherche_pro.php'; ?>
```

### 2️⃣ Vérifier les éléments visuels

Dans la barre de recherche, vous devriez voir :

```
[Champ de texte "Que cherchez-vous..."] [🔍] [📸] [🎤]
                                       Recherche  Image  Voix
```

- **Champ texte** : Input blanc pour taper la recherche
- **Bouton 🔍** : Bouton de soumission classique
- **Bouton 📸** : Bouton violet pour la recherche par image (à droite)
- **Bouton 🎤** : Bouton blanc pour la recherche vocale

---

## 🧪 Tests à effectuer

### ✅ Test 1 : Autocomplete

1. Cliquez dans le champ de recherche
2. Tapez "rob" (au moins 2 caractères)
3. **Attendu** : Une liste déroulante apparaît avec des suggestions
4. Ouvrez la **console du navigateur** (F12) et vérifiez :
   ```
   ✅ Recherche IA: 8 résultats
   🤖 Mode: text+image+semantic+analytics
   ```

**Si ça ne marche pas :**
- Vérifiez que l'API est lancée sur `http://localhost:8000`
- Vérifiez les erreurs CORS dans la console (devrait être résolu)
- Regardez les logs du terminal Python

---

### ✅ Test 2 : Recherche par Image

1. Cliquez sur le bouton **📸** (violet à droite)
2. **Attendu** : Une fenêtre de sélection de fichier s'ouvre
3. Choisissez une image (JPG, PNG)
4. **Attendu** : 
   - L'image apparaît en aperçu (en haut à droite)
   - Une modal s'ouvre avec les produits similaires
   - Console : `🖼️ Recherche par image: X résultats`

**Si ça ne marche pas :**
- Vérifiez que le bouton 📸 est visible
- Vérifiez la console : `⚠️ Boutons de recherche par image non trouvés`
- Assurez-vous que l'API accepte les images base64

---

### ✅ Test 3 : Recherche Vocale

1. Cliquez sur le bouton **🎤** (blanc à droite)
2. **Attendu** : 
   - Le navigateur demande la permission micro
   - Le bouton devient rouge 🔴
   - Animation de pulsation
3. Parlez en français : "robe bleue"
4. **Attendu** :
   - Le texte apparaît dans le champ
   - L'autocomplete se déclenche
   - Bouton redevient 🎤

**Si ça ne marche pas :**
- Navigateur non compatible (Chrome/Edge uniquement)
- Permission micro refusée
- Console : `⚠️ Reconnaissance vocale non supportée`

---

### ✅ Test 4 : Raccourcis Clavier

| Raccourci | Action attendue |
|-----------|-----------------|
| `Ctrl + K` | Focus dans le champ de recherche |
| `Ctrl + I` | Ouvre la sélection d'image |

---

## 🐛 Dépannage

### Problème : "Aucun autocomplete ne s'affiche"

**Solutions :**
```javascript
// Dans la console du navigateur (F12)
// Vérifier que jQuery UI est chargé
console.log(typeof $.fn.autocomplete);
// Devrait afficher "function"

// Vérifier l'API
fetch('http://localhost:8000/')
  .then(r => r.json())
  .then(d => console.log(d));
// Devrait afficher {"status":"API is running"}
```

---

### Problème : "Erreur CORS"

```
Access to fetch at 'http://localhost:8000/search' from origin 'http://localhost'
has been blocked by CORS policy
```

**Solution :** CORS déjà ajouté ! Redémarrez l'API Python :
```powershell
# Arrêter (Ctrl+C)
# Relancer
python search_api.py
```

---

### Problème : "Boutons 📸 et 🎤 invisibles"

**Vérification :**
```javascript
// Dans la console du navigateur
$('#imageSearchBtn').length   // Devrait être 1
$('#voiceSearchBtn').length   // Devrait être 1

// Position des boutons
$('#imageSearchBtn').offset()
$('#voiceSearchBtn').offset()
```

**Si 0 :** Les boutons n'existent pas dans le HTML
- Vérifiez que vous utilisez le bon fichier `recherche_pro.php`
- Rechargez la page (Ctrl+Shift+R pour vider le cache)

---

### Problème : "API ne démarre pas"

```
ModuleNotFoundError: No module named 'fastapi'
```

**Solution :**
```powershell
pip install fastapi uvicorn sentence-transformers scikit-learn Pillow mysql-connector-python
```

---

## 📊 Console de débogage

### Messages attendus dans la console navigateur :

```
🚀 Kimrah Smart Search Engine (style gras violet)
✅ Recherche sémantique activée (vert)
📸 Recherche par image activée (orange)
🎤 Recherche vocale activée (rouge)
Raccourcis: Ctrl+K (Focus) | Ctrl+I (Image) (gris italique)
```

### Logs attendus dans le terminal Python :

```
INFO:     127.0.0.1:xxxxx - "POST /search HTTP/1.1" 200 OK
```

**Si vous voyez :**
```
INFO:     127.0.0.1:xxxxx - "OPTIONS /search HTTP/1.1" 200 OK
INFO:     127.0.0.1:xxxxx - "POST /search HTTP/1.1" 200 OK
```
✅ C'est normal ! OPTIONS = vérification CORS, puis POST = vraie requête

---

## ✅ Checklist de validation

- [ ] API Python démarre sans erreur
- [ ] Page web se charge correctement
- [ ] 3 boutons visibles : 🔍 📸 🎤
- [ ] Autocomplete fonctionne après 2 caractères
- [ ] Recherche par image ouvre la sélection de fichier
- [ ] Recherche vocale demande permission micro
- [ ] Console affiche les messages colorés
- [ ] Aucune erreur dans la console (F12)
- [ ] Aucune erreur 405 Method Not Allowed

---

## 🎯 Résultat final attendu

**Interface complète avec :**
- ✅ Recherche texte avec autocomplete intelligent
- ✅ Recherche par image (upload ou capture)
- ✅ Recherche vocale (français)
- ✅ Raccourcis clavier
- ✅ Scoring de pertinence affiché
- ✅ Cache intelligent (5 minutes)
- ✅ Historique de recherche
- ✅ Fallback vers PHP si API indisponible

---

**🆘 Si rien ne fonctionne :**

1. Vérifiez que XAMPP est lancé
2. Vérifiez que Python API est lancée sur port 8000
3. Videz le cache du navigateur (Ctrl+Shift+R)
4. Ouvrez la console (F12) et cherchez les erreurs en rouge
5. Vérifiez les logs du terminal Python

---

**Date :** 2026-01-12  
**Version :** 2.0 PRO  
**Status :** ✅ Prêt pour test
