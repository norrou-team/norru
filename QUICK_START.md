# 🚀 Guide de Démarrage Rapide - Kimrah Smart Search

## ⚡ Installation Express (5 minutes)

### Étape 1: Installer les dépendances Python

```bash
cd c:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH
pip install -r requirements.txt
```

### Étape 2: Créer les tables de base de données

1. Ouvrir **phpMyAdmin** : http://localhost/phpmyadmin
2. Sélectionner la base de données `kimrah`
3. Cliquer sur "Importer"
4. Sélectionner le fichier `setup_search_tables.sql`
5. Cliquer sur "Exécuter"

✅ **OU** via ligne de commande :
```bash
mysql -u root kimrah < setup_search_tables.sql
```

### Étape 3: Démarrer l'API

**Double-cliquer sur** `start_api.bat`

✅ **OU** via ligne de commande :
```bash
start_api.bat
```

### Étape 4: Tester l'API

Ouvrir dans le navigateur :
- 🌐 **Page de test** : http://localhost/KIMRAH/test_smart_search.html
- 📚 **Documentation API** : http://localhost:8000/docs

---

## 🎯 Utilisation

### Recherche Texte
1. Taper votre requête dans la barre de recherche
2. Les résultats apparaissent automatiquement (autocomplétion)
3. Appuyer sur Entrée ou cliquer sur "Rechercher"

### Recherche par Image 📸
1. Cliquer sur le bouton "📸" 
2. Sélectionner une image **OU** glisser-déposer
3. Les résultats visuellement similaires s'affichent

### Recherche Vocale 🎤
1. Cliquer sur le bouton "🎤"
2. Parler clairement (en français)
3. La transcription s'affiche et la recherche se lance

### Raccourcis Clavier ⌨️
- `Ctrl + K` : Focus sur la recherche
- `Ctrl + I` : Ouvrir la recherche par image
- `Ctrl + V` : Activer la recherche vocale

---

## 🔧 Configuration Rapide

### Changer le port de l'API

Dans `config.ini`, modifier :
```ini
[api]
port = 8000  # Changer en 8080, 9000, etc.
```

### Configurer la base de données

Dans `api_search_engine.py`, lignes 18-23 :
```python
DB = {
    "host": "localhost",
    "user": "root",
    "password": "VOTRE_MOT_DE_PASSE",  # ⚠️ Si vous avez un mot de passe
    "database": "kimrah"
}
```

---

## 📊 Vérification de l'Installation

### ✅ Checklist

- [ ] Python 3.8+ installé : `python --version`
- [ ] Packages Python installés : `pip list | findstr fastapi`
- [ ] XAMPP MySQL actif (voyant vert)
- [ ] Base de données `kimrah` existe
- [ ] Tables créées (tbl_search_dictionary, tbl_product_vectors, etc.)
- [ ] API démarre sans erreur : `start_api.bat`
- [ ] Page de test accessible : http://localhost/KIMRAH/test_smart_search.html

### 🔍 Commandes de vérification

```bash
# Vérifier Python
python --version

# Vérifier les packages
pip list

# Tester la connexion MySQL
mysql -u root -e "SHOW DATABASES;"

# Vérifier les tables
mysql -u root kimrah -e "SHOW TABLES LIKE 'tbl_search%';"
```

---

## 🐛 Problèmes Courants

### ❌ "Python n'est pas reconnu"

**Solution** : Ajouter Python au PATH
1. Réinstaller Python avec "Add to PATH" coché
2. **OU** ajouter manuellement : 
   - `C:\Python3X\` 
   - `C:\Python3X\Scripts\`

### ❌ "Module 'fastapi' not found"

**Solution** :
```bash
pip install fastapi uvicorn
```

### ❌ "Can't connect to MySQL"

**Solution** :
1. Vérifier XAMPP MySQL est démarré (voyant vert)
2. Vérifier le mot de passe dans `api_search_engine.py`
3. Tester : `mysql -u root -p`

### ❌ "Port 8000 already in use"

**Solution** : Changer le port
```bash
python -m uvicorn api_search_engine:app --port 8080
```

### ❌ CORS Error (Cross-Origin)

**Solution** : Ajouter dans `api_search_engine.py` après ligne 26 :
```python
from fastapi.middleware.cors import CORSMiddleware

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_methods=["*"],
    allow_headers=["*"],
)
```

---

## 📈 Prochaines Étapes

### 1. Générer les vecteurs de produits

Exécuter le script de génération :
```bash
python generate_product_vectors.py
```

### 2. Intégrer dans votre site

Ajouter dans votre HTML :
```html
<link rel="stylesheet" href="css/smart-search.css">
<script src="js/smart-search.js"></script>
```

### 3. Personnaliser le design

Modifier `css/smart-search.css` selon vos couleurs :
```css
:root {
    --primary: #667eea;  /* Votre couleur principale */
}
```

### 4. Optimiser les performances

- Activer le cache Redis
- Créer des index supplémentaires
- Pré-générer les vecteurs

---

## 🎓 Ressources

- 📚 **Documentation API** : http://localhost:8000/docs
- 🧪 **Tests interactifs** : http://localhost:8000/redoc
- 📖 **Guide complet** : README_SEARCH_ENGINE.md
- 💾 **SQL Setup** : setup_search_tables.sql

---

## 🆘 Support

**En cas de problème :**
1. Vérifier les logs dans le terminal de l'API
2. Ouvrir la console JavaScript (F12)
3. Tester l'API directement : http://localhost:8000/docs

---

## ✨ Fonctionnalités Principales

| Fonctionnalité | Status | Description |
|----------------|--------|-------------|
| 🔍 Recherche Texte | ✅ | Recherche classique + sémantique |
| 🖼️ Recherche Image | ✅ | Upload ou drag & drop |
| 🎤 Recherche Vocale | ✅ | Reconnaissance vocale FR |
| 🤖 IA Sémantique | ✅ | Comprend le sens des requêtes |
| 📊 Analytics | ✅ | Statistiques en temps réel |
| ⚡ Cache | ✅ | Résultats mis en cache |
| 🎯 Scoring | ✅ | Multi-critères intelligent |

---

**Temps d'installation total : ~5 minutes**

**Prêt en 3 commandes :**
```bash
pip install -r requirements.txt
mysql -u root kimrah < setup_search_tables.sql
start_api.bat
```

🎉 **C'est parti !** Ouvrez http://localhost/KIMRAH/test_smart_search.html
