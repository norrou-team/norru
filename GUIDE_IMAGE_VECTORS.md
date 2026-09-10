# 📸 CONFIGURATION CORRECTE DES EMBEDDINGS D'IMAGES

## ✅ PROBLÈME RÉSOLU

**Chemin d'image corrigé:** `boutique/admin_fin/assets/assets/uploads/`

Les images s'enregistrent avec un **double "assets"** lors de la publication de produits.

---

## 📋 TABLE: `tbl_product_vectors`

Cette table stocke les embeddings pour la recherche intelligente:

```sql
CREATE TABLE tbl_product_vectors (
    id INT PRIMARY KEY AUTO_INCREMENT,
    p_id INT NOT NULL,                    -- ID du produit (FK vers tbl_product)
    feature_vector JSON,                  -- Embedding texte (384 dim, MiniLM)
    image_vector JSON,                    -- Embedding image (512 dim, CLIP) 📸
    model_version VARCHAR(50),            -- Version du modèle
    created_at TIMESTAMP,                 -- Date de création
    updated_at TIMESTAMP,                 -- Date de mise à jour
    FOREIGN KEY (p_id) REFERENCES tbl_product(p_id) ON DELETE CASCADE
);
```

### Champs importants:

| Champ | Type | Description | Dimensions |
|-------|------|-------------|------------|
| `p_id` | INT | Référence au produit | - |
| `feature_vector` | JSON | Embedding texte (nom + description) | **384** |
| `image_vector` | JSON | Embedding image CLIP | **512** |
| `model_version` | VARCHAR | `all-MiniLM-L6-v2` | - |

---

## 🔧 MODIFICATIONS APPORTÉES

### 1. **analyse-product.py** (ligne ~450-490)

**AVANT** (❌ chemin incorrect):
```python
# Essayait plusieurs chemins mais pas le bon
base_dir = "c:\\xampp\\htdocs\\00\\htdocs\\EVANTO\\KIMRAH"
possible_paths = [
    os.path.join(base_dir, "assets", "uploads", filename),  # ❌ Manque un "assets"
    # ... autres tentatives
]
```

**MAINTENANT** (✅ chemin correct):
```python
# Chemin correct avec double "assets"
clean_filename = os.path.basename(image_path)
full_image_path = os.path.join("assets", "assets", "uploads", clean_filename)

if os.path.exists(full_image_path):
    with open(full_image_path, 'rb') as f:
        image_bytes = f.read()
    print(f"✅ IMAGE TROUVÉE! Taille: {len(image_bytes)} bytes")
```

### 2. **api_search_v2.py** (ligne ~1235)

**Déjà correct:**
```python
photo_path = f"boutique/admin_fin/assets/assets/uploads/{r['p_featured_photo']}"
```

---

## 🚀 COMMENT GÉNÉRER LES EMBEDDINGS D'IMAGES

### Méthode 1: Analyse individuelle (via Admin)

Quand vous publiez/modifiez un produit dans l'admin, l'API est appelée automatiquement:

```http
POST http://127.0.0.1:8000/analyze-product
Content-Type: application/json

{
  "product_id": 123,
  "p_name": "Nike Air Max",
  "p_description": "Chaussures de sport...",
  "p_feature": "Confortable, légère",
  "nom_boutique": "Sport Store",
  "type_boutique": "1",
  "ecat_name": "Chaussures",
  "mcat_name": "Sport"
}
```

**Résultat:**
```json
{
  "status": "OK - attributes + embedding enregistrés",
  "product_id": 123,
  "embedding_size": 384,
  "image_embedding_size": 512,
  "image_processed": true,
  "model_version": "all-MiniLM-L6-v2"
}
```

### Méthode 2: Génération en masse (tous les produits)

Pour générer les embeddings de TOUS les produits existants:

```powershell
# 1. Démarrer l'API
cd boutique/admin_fin
python analyse-product.py

# 2. Dans un autre terminal
python generate_all_image_embeddings.py
```

**Ce script va:**
- ✅ Récupérer tous les produits actifs avec photos
- ✅ Analyser chaque produit via l'API
- ✅ Générer `feature_vector` (texte) + `image_vector` (image)
- ✅ Enregistrer dans `tbl_product_vectors`
- ✅ Afficher une barre de progression

---

## 🧪 TESTS ET DIAGNOSTIC

### Test 1: Vérifier l'état actuel

```powershell
python test_image_embeddings.py
```

**Affiche:**
- Nombre de produits avec `image_vector`
- Exemples de produits analysés
- Produits manquants
- Vérification des chemins d'images

### Test 2: Recherche par image

Une fois les embeddings générés, testez la recherche:

```powershell
python test_image_search.py chemin/vers/image.jpg
```

---

## 📊 WORKFLOW COMPLET

```
1. PUBLICATION PRODUIT (Admin)
   └─> Enregistrement dans tbl_product
   └─> p_featured_photo = "product_123.jpg"
   └─> Image uploadée dans: boutique/admin_fin/assets/assets/uploads/product_123.jpg

2. APPEL API AUTOMATIQUE
   └─> POST /analyze-product
   └─> Chargement de l'image depuis: assets/assets/uploads/product_123.jpg
   └─> Calcul embedding CLIP (512 dim)
   └─> Enregistrement dans tbl_product_vectors

3. RECHERCHE PAR IMAGE
   └─> POST /search avec image_base64
   └─> Comparaison avec image_vector dans tbl_product_vectors
   └─> Retour des produits similaires
```

---

## 🔍 VÉRIFICATION MANUELLE

### Dans MySQL:

```sql
-- Vérifier combien de produits ont un image_vector
SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN image_vector IS NOT NULL THEN 1 ELSE 0 END) as with_image,
    SUM(CASE WHEN feature_vector IS NOT NULL THEN 1 ELSE 0 END) as with_text
FROM tbl_product_vectors;

-- Voir un exemple d'embedding
SELECT 
    p_id,
    JSON_LENGTH(feature_vector) as text_dim,
    JSON_LENGTH(image_vector) as image_dim,
    model_version
FROM tbl_product_vectors
WHERE image_vector IS NOT NULL
LIMIT 1;
```

**Résultat attendu:**
```
text_dim: 384
image_dim: 512
model_version: all-MiniLM-L6-v2
```

---

## ⚠️ DÉPANNAGE

### Problème 1: `image_vector` reste NULL

**Causes possibles:**

1. **Image introuvable**
   ```
   ❌ Image non trouvée: assets/assets/uploads/product_123.jpg
   ```
   **Solution:** Vérifiez que l'image existe dans `boutique/admin_fin/assets/assets/uploads/`

2. **CLIP non installé**
   ```
   ⚠️ Modèle image non disponible
   ```
   **Solution:**
   ```powershell
   pip install sentence-transformers
   pip install clip-by-openai
   pip install torch torchvision
   ```

3. **Erreur de chargement image**
   ```
   ❌ Erreur embedding image: [PIL Error]
   ```
   **Solution:** Vérifiez que l'image n'est pas corrompue

### Problème 2: Recherche par image retourne 0 résultats

**Cause:** Aucun `image_vector` dans la base

**Solution:**
```powershell
# Générer tous les embeddings
python generate_all_image_embeddings.py
```

### Problème 3: Chemin d'image dans tbl_product incorrect

**Exemples de chemins DB:**
```
✅ Correct: "product_123.jpg"
✅ Correct: "./product_123.jpg"
❌ Incorrect: "C:\xampp\...\product_123.jpg"
❌ Incorrect: "../uploads/product_123.jpg"
```

Le script extrait automatiquement le **nom du fichier** et reconstruit le chemin complet.

---

## 📈 PERFORMANCE

### Génération d'embeddings:

- **1 produit:** ~0.5-1 seconde
- **100 produits:** ~50-100 secondes
- **1000 produits:** ~8-15 minutes

### Recherche:

- **Texte seul:** 50-200ms
- **Image seule:** 500-1000ms (avec embeddings pré-calculés)
- **Texte + Image:** 1-3 secondes

---

## 🎯 CHECKLIST AVANT UTILISATION

- [ ] MySQL démarré (XAMPP)
- [ ] Base de données `kimrah` existe
- [ ] Table `tbl_product_vectors` créée
- [ ] CLIP installé: `pip list | grep sentence-transformers`
- [ ] Images existent dans: `boutique/admin_fin/assets/assets/uploads/`
- [ ] API lancée: `python analyse-product.py` (port 8000)
- [ ] Embeddings générés: `python generate_all_image_embeddings.py`
- [ ] Test réussi: `python test_image_embeddings.py`

---

## 📝 EXEMPLE COMPLET

### 1. Publier un produit (Admin)
```
Nom: Nike Air Max 90
Image: nike_air_max.jpg
→ Uploadé dans: boutique/admin_fin/assets/assets/uploads/nike_air_max.jpg
→ DB: p_featured_photo = "nike_air_max.jpg"
```

### 2. API appelée automatiquement
```python
POST /analyze-product
{
  "product_id": 456,
  "p_name": "Nike Air Max 90",
  "p_description": "Chaussures de sport..."
}

# API fait:
1. Charge: assets/assets/uploads/nike_air_max.jpg ✅
2. Calcule CLIP embedding (512 dim)
3. INSERT INTO tbl_product_vectors:
   - feature_vector: [0.123, -0.456, ...] (384 dim)
   - image_vector: [0.789, -0.012, ...] (512 dim) 📸
```

### 3. Recherche par image
```python
POST /search
{
  "image_base64": "data:image/jpeg;base64,/9j/4AAQSkZJRg...",
  "limit": 12
}

# Résultat:
[
  {
    "p_id": 456,
    "p_name": "Nike Air Max 90",
    "similarity": 0.89,
    "badge": "📸 Trouvé par image"
  },
  ...
]
```

---

## 🚀 MISE EN PRODUCTION

### Configuration recommandée:

1. **Cache les embeddings** → Ne plus calculer en temps réel
2. **Index la table** → Requêtes plus rapides
3. **Tâche cron** → Régénérer les embeddings des nouveaux produits

```sql
-- Ajouter des index
CREATE INDEX idx_p_id ON tbl_product_vectors(p_id);
CREATE INDEX idx_updated ON tbl_product_vectors(updated_at);
```

---

## ✅ RÉSUMÉ

| Élément | Valeur |
|---------|--------|
| **Table** | `tbl_product_vectors` |
| **Champ image** | `image_vector` (JSON) |
| **Dimensions** | 512 (CLIP ViT-B-32) |
| **Chemin images** | `boutique/admin_fin/assets/assets/uploads/` |
| **Script génération** | `generate_all_image_embeddings.py` |
| **Script test** | `test_image_embeddings.py` |
| **API** | `POST /analyze-product` (port 8000) |

---

**🎯 La recherche par image fonctionne maintenant correctement avec le bon chemin d'images !**
