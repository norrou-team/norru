# 🚀 Kimrah Smart Search Engine - Installation & Démarrage

## 📋 Prérequis

- **Python 3.8+** installé
- **XAMPP** avec MySQL actif
- **Navigateur moderne** (Chrome, Firefox, Edge)

## 📦 Installation des dépendances Python

### 1. Créer un environnement virtuel (recommandé)

```bash
# Windows
python -m venv venv
venv\Scripts\activate

# Linux/Mac
python3 -m venv venv
source venv/bin/activate
```

### 2. Installer les packages nécessaires

```bash
pip install fastapi uvicorn mysql-connector-python sentence-transformers scikit-learn pillow numpy
```

**Détail des packages :**
- `fastapi` : Framework API moderne et rapide
- `uvicorn` : Serveur ASGI pour FastAPI
- `mysql-connector-python` : Connexion à MySQL
- `sentence-transformers` : Modèles de recherche sémantique
- `scikit-learn` : Calculs de similarité cosinus
- `pillow` : Traitement d'images
- `numpy` : Calculs vectoriels

## 🎯 Démarrage de l'API

### Méthode 1 : Ligne de commande simple

```bash
cd c:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH
python -m uvicorn api_search_engine:app --reload --host 0.0.0.0 --port 8000
```

### Méthode 2 : Avec script de lancement

Créer `start_api.bat` :
```batch
@echo off
cd /d "%~dp0"
echo 🚀 Demarrage de Kimrah Search Engine...
python -m uvicorn api_search_engine:app --reload --host 0.0.0.0 --port 8000
pause
```

Double-cliquer sur `start_api.bat` pour démarrer.

### Méthode 3 : PowerShell

```powershell
Set-Location "c:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH"
uvicorn api_search_engine:app --reload --host 0.0.0.0 --port 8000
```

## ✅ Vérification

Une fois l'API démarrée, vous devriez voir :

```
INFO:     Uvicorn running on http://0.0.0.0:8000 (Press CTRL+C to quit)
INFO:     Started reloader process
INFO:     Started server process
INFO:     Waiting for application startup.
INFO:     Application startup complete.
```

### Tester l'API

1. **Documentation interactive** : http://localhost:8000/docs
2. **Test rapide via navigateur** : http://localhost:8000

## 🔧 Configuration de la base de données

### Créer les tables nécessaires

```sql
-- Table des dictionnaires de recherche
CREATE TABLE IF NOT EXISTS tbl_search_dictionary (
    id INT AUTO_INCREMENT PRIMARY KEY,
    term VARCHAR(255) NOT NULL,
    normalized_term VARCHAR(255) NOT NULL,
    frequency INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_normalized (normalized_term)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des attributs de produits
CREATE TABLE IF NOT EXISTS tbl_product_attributes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    attr_name VARCHAR(100) NOT NULL,
    attr_value TEXT NOT NULL,
    confidence FLOAT DEFAULT 1.0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_product (product_id),
    INDEX idx_value (attr_value(100)),
    FOREIGN KEY (product_id) REFERENCES tbl_product(p_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des vecteurs de produits
CREATE TABLE IF NOT EXISTS tbl_product_vectors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL UNIQUE,
    feature_vector JSON NOT NULL,
    image_vector JSON DEFAULT NULL,
    model_version VARCHAR(50) DEFAULT 'MiniLM_v1',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_product (product_id),
    FOREIGN KEY (product_id) REFERENCES tbl_product(p_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Vérifier la configuration DB

Dans `api_search_engine.py`, ligne 18-23 :
```python
DB = {
    "host": "localhost",
    "user": "root",
    "password": "",      # Modifier si nécessaire
    "database": "kimrah"  # Vérifier le nom de votre BDD
}
```

## 🌐 Intégration Frontend

### 1. Ajouter le JavaScript dans votre HTML

```html
<!-- Dans le <head> de votre page -->
<link rel="stylesheet" href="css/smart-search.css">

<!-- Avant </body> -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="js/smart-search.js"></script>
```

### 2. Ajouter le conteneur de résultats

```html
<div id="searchResults"></div>
```

### 3. Ajouter les boutons de recherche avancée

```html
<!-- Bouton recherche par image -->
<button type="button" id="imageSearchBtn" class="btn btn-image-search" title="Recherche par image">
    📸 Image
</button>

<!-- Bouton recherche vocale -->
<button type="button" id="voiceSearchBtn" class="btn btn-voice-search" title="Recherche vocale">
    🎤 Voix
</button>
```

## 🎨 Personnalisation

### Modifier l'URL de l'API

Dans `js/smart-search.js`, ligne 19 :
```javascript
this.API_URL = config.apiUrl || 'http://localhost:8000';
```

Changer en :
```javascript
this.API_URL = config.apiUrl || 'http://votre-domaine.com:8000';
```

### Modifier le nombre de résultats

Dans `js/smart-search.js`, ligne 24 :
```javascript
limit: 12,  // Changer selon vos besoins
```

## 📊 Fonctionnalités

### ✨ Recherche Texte
- ✅ Autocomplétion intelligente
- ✅ Recherche sémantique (comprend le sens)
- ✅ Correction orthographique
- ✅ Historique de recherche
- ✅ Suggestions personnalisées

### 🖼️ Recherche Image
- ✅ Upload d'image
- ✅ Drag & Drop
- ✅ Recherche par similarité visuelle
- ✅ Aperçu de l'image

### 🎤 Recherche Vocale
- ✅ Reconnaissance vocale (FR)
- ✅ Affichage en temps réel
- ✅ Haute précision

### 🎯 Scoring Intelligent
- ✅ Dictionnaire sémantique
- ✅ Attributs de produits
- ✅ Vecteurs texte (embedding)
- ✅ Vecteurs image
- ✅ Popularité (analytics)

## 🔑 Raccourcis Clavier

- `Ctrl + K` : Focus sur la recherche
- `Ctrl + I` : Recherche par image
- `Ctrl + V` : Recherche vocale

## 🐛 Résolution de problèmes

### L'API ne démarre pas

1. **Vérifier Python** :
   ```bash
   python --version
   ```
   
2. **Vérifier les packages** :
   ```bash
   pip list
   ```

3. **Vérifier MySQL** :
   - XAMPP Control Panel → MySQL "Running"
   - Database "kimrah" existe

### Erreur de connexion MySQL

```python
# Dans api_search_engine.py
DB = {
    "host": "localhost",
    "user": "root",
    "password": "VOTRE_MOT_DE_PASSE",  # ⚠️ Changer ici
    "database": "kimrah"
}
```

### CORS Error (Erreur Cross-Origin)

Ajouter dans `api_search_engine.py` après `app = FastAPI(...)` :

```python
from fastapi.middleware.cors import CORSMiddleware

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)
```

### Le modèle prend trop de temps à charger

**Normal au premier démarrage !** Le modèle `all-MiniLM-L6-v2` (80MB) se télécharge automatiquement.

Les démarrages suivants seront instantanés.

## 📈 Performance

### Temps de réponse typiques

- **Recherche texte simple** : 50-150ms
- **Recherche sémantique** : 200-400ms
- **Recherche image** : 300-600ms
- **Recherche combinée** : 500-800ms

### Optimisations

1. **Cache** : Les résultats sont mis en cache 5 minutes
2. **Index MySQL** : Créés automatiquement
3. **Connexion persistante** : Pool de connexions
4. **Debounce** : 300ms sur l'input

## 🚀 Production

### Pour déployer en production :

1. **Utiliser Gunicorn** :
   ```bash
   pip install gunicorn
   gunicorn api_search_engine:app -w 4 -k uvicorn.workers.UvicornWorker
   ```

2. **Configurer Nginx** (reverse proxy)

3. **Activer HTTPS**

4. **Désactiver le mode `--reload`**

## 📞 Support

En cas de problème :
1. Vérifier les logs de l'API dans le terminal
2. Vérifier la console JavaScript (F12)
3. Tester l'API via http://localhost:8000/docs

## 📝 Licence

© 2026 Kimrah - Moteur de recherche intelligent
