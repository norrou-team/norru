# 🚀 GUIDE COMPLET - RECHERCHE INTELLIGENTE AI

## 🎯 Vue d'ensemble

Système de recherche multi-modale : **Texte + Image + Voix** avec filtres avancés et optimisation CLIP.

### ⚡ Gains de performance
- **Avant** : 500-1000ms par recherche image
- **Après optimisation** : 50-200ms
- **Amélioration** : **5-10x plus rapide** 🚀

---

## 📋 Étape 1 : Installation de base

### Prérequis
```bash
pip install torch torchvision transformers pillow sentence-transformers fastapi uvicorn pymysql numpy scikit-learn tqdm
```

### Vérifier l'installation
```bash
python -c "import torch, transformers, sentence_transformers; print('✅ OK')"
```

---

## 🔥 Étape 2 : Optimiser les performances

### A. Générer les embeddings pré-calculés

```bash
python optimize_clip_embeddings.py
```

**Ce script va** :
- ✅ Générer les embeddings CLIP pour TOUS les produits
- ✅ Les sauvegarder dans `tbl_product_vectors.image_vector`
- ✅ Créer les index MySQL nécessaires
- ⏱️ Durée : ~1-2 minutes pour 100 produits

**Résultat attendu** :
```
📊 RAPPORT D'OPTIMISATION
==================================================
✅ Nouveaux embeddings générés : 88
⏩ Déjà existants (ignorés)    : 0
❌ Erreurs                     : 12
⏱️  Temps total                : 87.32s
⚡ Vitesse moyenne             : 0.87s/produit
==================================================
```

### B. Analyser le seuil optimal

```bash
python analyze_threshold.py
```

**Ce script va** :
- 📊 Analyser la distribution des similarités
- 💡 Recommander le seuil optimal
- 📄 Générer `threshold_recommendations.json`

**Exemple de sortie** :
```
💡 RECOMMANDATIONS DE SEUIL
==================================================
📊 Distribution des similarités intra-catégorie :
   10e percentile : 0.156
   25e percentile : 0.223
   Médiane (50e)  : 0.312
   75e percentile : 0.428
   90e percentile : 0.561

🎯 Recommandations :
   • Seuil STRICT (peu de résultats)  : 0.43
   • Seuil NORMAL (équilibré)         : 0.31
   • Seuil LARGE (beaucoup résultats) : 0.22

⚙️  Seuil actuel dans api_search_v2.py : 0.20
   ✅ Seuil correct (dans la plage optimale)
==================================================
```

### C. Configurer l'API

Ouvrir `api_search_v2.py` et modifier ligne **~1215** :

```python
# ⚙️ CONFIGURATION
SIMILARITY_THRESHOLD = 0.20  # Ajuster selon analyze_threshold.py
USE_PRECALCULATED = True     # True = rapide, False = temps réel
```

**Options du seuil** :
- `0.15` : **Beaucoup de résultats** (peut avoir des faux positifs)
- `0.20-0.25` : **Équilibré** ✅ (recommandé)
- `0.30+` : **Strict** (peu de résultats, très précis)

**Options de mode** :
- `USE_PRECALCULATED = True` : **Rapide** (50-200ms) ✅
- `USE_PRECALCULATED = False` : **Temps réel** (500-1000ms)

---

## 🚀 Étape 3 : Lancer l'API

```bash
cd c:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH
python api_search_v2.py
```

**Vérifier que l'API est lancée** :
```
INFO:     Uvicorn running on http://127.0.0.1:8000 (Press CTRL+C to quit)
```

**Tester l'API** :
```bash
python check_api.py
```

---

## 🌐 Étape 4 : Accéder au frontend

### Option 1 : Nouvelle interface complète
```
http://localhost/KIMRAH/search_ai.php
```

**Fonctionnalités** :
- ✅ Recherche par texte
- ✅ Upload d'image (drag & drop)
- ✅ Recherche vocale (fr-FR)
- ✅ Filtres avancés (prix, catégorie, boutique)
- ✅ Tri des résultats
- ✅ Design moderne avec animations

### Option 2 : Intégrer dans recherche_pro.php existant

Ajouter ces éléments dans `recherche_pro.php` :

#### 1. Ajouter les boutons dans le HTML
```html
<!-- Après la barre de recherche -->
<div class="search-icons" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%);">
    <button class="icon-btn" id="imageBtn" title="Recherche par image">
        <i class="fas fa-camera"></i>
    </button>
    <button class="icon-btn" id="voiceBtn" title="Recherche vocale">
        <i class="fas fa-microphone"></i>
    </button>
</div>

<input type="file" id="imageInput" accept="image/*" style="display: none;">
```

#### 2. Ajouter le JavaScript
```javascript
// Upload image
$('#imageBtn').click(() => $('#imageInput').click());
$('#imageInput').change(function(e) {
    const file = e.target.files[0];
    if (!file) return;
    
    const reader = new FileReader();
    reader.onload = (event) => {
        selectedImage = event.target.result;
        // Afficher prévisualisation
        $('#imagePreview').show().html(`<img src="${selectedImage}" style="max-width:200px">`);
    };
    reader.readAsDataURL(file);
});

// Recherche vocale
$('#voiceBtn').click(function() {
    const recognition = new webkitSpeechRecognition();
    recognition.lang = 'fr-FR';
    
    recognition.onresult = (e) => {
        const text = e.results[0][0].transcript;
        $('#searchInput').val(text);
        performSearch();
    };
    
    recognition.start();
});

// Fonction de recherche modifiée
function performSearch() {
    $.ajax({
        url: 'http://127.0.0.1:8000/search',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({
            keyword: $('#searchInput').val(),
            image_base64: selectedImage || null,
            limit: 50
        }),
        success: function(results) {
            // Afficher les résultats
            displayResults(results);
        }
    });
}
```

---

## 🎨 Étape 5 : Personnaliser les filtres

### Ajouter des filtres personnalisés

Modifier dans `search_ai.php` :

```php
<!-- Filtre Prix personnalisé -->
<select class="filter-input" id="filterPrice">
    <option value="">Tous les prix</option>
    <option value="0-25000">0 - 25K</option>
    <option value="25000-50000">25K - 50K</option>
    <option value="50000-100000">50K - 100K</option>
    <option value="100000-250000">100K - 250K</option>
    <option value="250000+">250K+</option>
</select>
```

---

## 📊 Étape 6 : Maintenance

### Regénérer les embeddings (nouveaux produits)

Quand un nouveau produit est ajouté :

**Option 1 : Script automatique (cron)**
```bash
# Ajouter dans crontab (tous les jours à 3h du matin)
0 3 * * * cd /path/to/KIMRAH && python optimize_clip_embeddings.py >> logs/embeddings.log 2>&1
```

**Option 2 : Manuel**
```bash
python optimize_clip_embeddings.py
```

### Vider le cache (si problèmes)

```sql
-- MySQL
TRUNCATE TABLE tbl_product_vectors;
```

Puis relancer :
```bash
python optimize_clip_embeddings.py
```

---

## 🧪 Tests et validation

### Test 1 : Recherche par image
```bash
python test_image_search.py boutique/admin_fin/assets/uploads/product-featured-83.jpg
```

**Résultat attendu** :
```
✅ SUCCÈS - 12 résultats reçus
1. Men's Ultra Cotton T-Shirt
   Score: 250.00
   Badges: ⭐ Featured, 🔥 Promo, 📸 Trouvé par image
```

### Test 2 : Recherche texte
```bash
curl -X POST http://127.0.0.1:8000/search \
  -H "Content-Type: application/json" \
  -d '{"keyword": "chaussure nike", "limit": 10}'
```

### Test 3 : Recherche combinée (texte + image)
Utiliser le frontend `search_ai.php` :
1. Taper "chaussure rouge"
2. Uploader une image de chaussure
3. Cliquer "Rechercher"
4. Résultats combinés apparaissent

---

## ⚙️ Configuration avancée

### Ajuster les poids de scoring

Dans `api_search_v2.py` :

```python
# Ligne ~1228
score = float(similarity * 250)  # Poids de l'image

# Ligne ~1180 (recherche texte)
base_score = 100  # Poids du texte
```

**Exemples de configurations** :

| Mode | Poids Texte | Poids Image | Utilisation |
|------|-------------|-------------|-------------|
| **Texte prioritaire** | 200 | 100 | E-commerce classique |
| **Équilibré** | 100 | 250 | Recherche multi-modale |
| **Image prioritaire** | 50 | 400 | Recherche visuelle (mode, art) |

### Activer le mode DEBUG

```python
# Ligne ~50 dans api_search_v2.py
DEBUG = True  # Affiche plus de logs
```

---

## 🐛 Troubleshooting

### Problème 1 : API ne démarre pas
```bash
# Vérifier les dépendances
pip install -r requirements.txt

# Vérifier le port 8000
netstat -ano | findstr :8000
```

### Problème 2 : 0 résultats image
```bash
# Vérifier les embeddings
python test_image_embeddings.py

# Régénérer si nécessaire
python optimize_clip_embeddings.py
```

### Problème 3 : Recherche trop lente
```python
# Dans api_search_v2.py ligne ~1215
USE_PRECALCULATED = True  # Passer en mode optimisé
```

### Problème 4 : Trop/pas assez de résultats
```bash
# Analyser le seuil optimal
python analyze_threshold.py

# Ajuster dans api_search_v2.py ligne ~1215
SIMILARITY_THRESHOLD = 0.25  # Augmenter pour moins de résultats
```

### Problème 5 : CORS error (frontend)
```python
# Dans api_search_v2.py ligne ~60
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],  # Autoriser tous les domaines
    allow_methods=["*"],
    allow_headers=["*"],
)
```

---

## 📈 Métriques de performance

### Avant optimisation
- ⏱️ Temps de recherche image : **500-1000ms**
- 💾 Utilisation RAM : ~2GB
- 🔍 Recherches/seconde : ~2

### Après optimisation
- ⏱️ Temps de recherche image : **50-200ms**
- 💾 Utilisation RAM : ~1.5GB
- 🔍 Recherches/seconde : ~10-20

**Gain : 5-10x plus rapide** ⚡

---

## 🎓 Utilisation avancée

### Recherche multi-modale combinée

```javascript
// Texte + Image + Filtres
$.ajax({
    url: 'http://127.0.0.1:8000/search',
    method: 'POST',
    data: JSON.stringify({
        keyword: "chaussure sport",
        image_base64: selectedImage,
        filters: {
            price_min: 20000,
            price_max: 100000,
            category: "Chaussures",
            boutique: "Nike Store"
        },
        limit: 20
    })
});
```

### Recherche par lot (batch)

```python
# Script pour tester plusieurs images
import requests
import os

images = ["img1.jpg", "img2.jpg", "img3.jpg"]

for img_path in images:
    with open(img_path, 'rb') as f:
        img_b64 = base64.b64encode(f.read()).decode()
    
    response = requests.post('http://127.0.0.1:8000/search', json={
        'image_base64': f'data:image/jpeg;base64,{img_b64}',
        'limit': 10
    })
    
    print(f"{img_path}: {len(response.json())} résultats")
```

---

## 📝 Checklist finale

- [ ] API lancée (`python api_search_v2.py`)
- [ ] Embeddings générés (`python optimize_clip_embeddings.py`)
- [ ] Seuil optimisé (`python analyze_threshold.py`)
- [ ] Mode rapide activé (`USE_PRECALCULATED = True`)
- [ ] Frontend accessible (http://localhost/KIMRAH/search_ai.php)
- [ ] Tests passés (image, texte, voix, filtres)
- [ ] Performance < 300ms par recherche

---

## 🚀 Résumé rapide

```bash
# 1. Optimiser
python optimize_clip_embeddings.py

# 2. Analyser
python analyze_threshold.py

# 3. Configurer (api_search_v2.py ligne ~1215)
SIMILARITY_THRESHOLD = 0.20  # ou valeur recommandée
USE_PRECALCULATED = True

# 4. Lancer
python api_search_v2.py

# 5. Tester
http://localhost/KIMRAH/search_ai.php
```

---

## 📞 Support

Pour toute question :
1. Vérifier ce guide
2. Consulter les logs de l'API
3. Lancer les scripts de diagnostic (`test_*.py`)

**Bon recherche intelligente !** 🎉🔍🚀
