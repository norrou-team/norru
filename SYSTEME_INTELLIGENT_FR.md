# 🇫🇷 Système d'Extraction d'Attributs INTELLIGENT & ÉVOLUTIF

## 📌 Concept

Ce système est **intelligent** et **apprend automatiquement** des produits que vous ajoutez. Au lieu d'avoir des dictionnaires statiques, il lit la base de données et s'enrichit avec chaque nouveau produit.

## 🔄 Comment ça fonctionne ?

### 1️⃣ **Dictionnaires de BASE**
Le système démarre avec des dictionnaires de base :
- 🎨 **Couleurs** : Noir, Blanc, Rouge, Espresso, etc.
- 👤 **Genres** : Homme, Femme, Unisexe, etc.
- 📦 **Types** : Sac, Chaussure, Montre, etc.
- 🧵 **Matériaux** : Cuir, Coton, Métal, etc.
- 🏷️ **Marques** : Nike, Adidas, Gucci, etc.

### 2️⃣ **Enrichissement DYNAMIQUE**
À chaque analyse de produit, le système :
1. Lit les attributs existants dans `tbl_product_attributes`
2. Fusionne avec les dictionnaires de base
3. Crée des dictionnaires **enrichis et évolutifs**

### 3️⃣ **Apprentissage CONTINU**
Plus vous ajoutez de produits, plus le système devient intelligent :
- Nouveau produit avec "Turquoise" → Le système apprend cette couleur
- Nouveau produit avec "Samsung" → Le système apprend cette marque
- Nouveau produit avec "Velours" → Le système apprend ce matériau

## 🗂️ Noms d'Attributs en FRANÇAIS

| Anglais (ancien) | **FRANÇAIS (nouveau)** |
|------------------|------------------------|
| color            | **couleur** |
| gender           | **genre** |
| brand            | **marque** |
| material         | **matériau** |
| type             | **type** |

## 📊 Tables de la Base de Données

### `tbl_product_attributes`
Stocke TOUS les attributs de TOUS les produits.
```sql
CREATE TABLE tbl_product_attributes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    attr_name VARCHAR(100),        -- couleur, marque, genre, etc.
    attr_value TEXT,                -- Noir, Nike, Homme, etc.
    attr_score DECIMAL(3,2) DEFAULT 1.00,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_product (product_id),
    KEY idx_attr_name (attr_name),
    FULLTEXT KEY ft_attr_value (attr_value)
);
```

### `tbl_search_dictionary`
Dictionnaire de recherche pour l'auto-complétion et les suggestions.
```sql
CREATE TABLE tbl_search_dictionary (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    term VARCHAR(255) NOT NULL,
    normalized_term VARCHAR(255),
    term_type VARCHAR(50),           -- couleur, marque, genre, etc.
    frequency INT UNSIGNED DEFAULT 1,
    language VARCHAR(5) DEFAULT 'fr',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_term_type (term, term_type),
    FULLTEXT KEY ft_term (term, normalized_term)
);
```

### `tbl_attribute_types`
Types d'attributs disponibles (référence).
```sql
CREATE TABLE tbl_attribute_types (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type_name VARCHAR(50) NOT NULL UNIQUE,
    type_description TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
```

## 🚀 Installation

### Étape 1 : Mettre à jour les tables
```bash
# Via navigateur
http://localhost/admin_fin/update_attribute_types_fr.php
```

### Étape 2 : Lancer le serveur FastAPI
```bash
cd C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\boutique\admin_fin
python analyse-product.py
```

### Étape 3 : Ajouter un produit
- Allez sur `product-add.php`
- Remplissez le formulaire
- Le système analysera automatiquement et extraira les attributs en français

## 📈 Exemple de Fonctionnement

### Produit 1 : "Sac Nike Noir en Cuir pour Homme"
**Extraction** :
- ✅ marque: Nike
- ✅ couleur: Noir
- ✅ matériau: Cuir
- ✅ genre: Homme
- ✅ type: Sac

**BD enrichie** :
- Base de données enregistre ces 5 attributs
- Dictionnaire s'enrichit avec ces valeurs

### Produit 2 : "Sac Adidas Turquoise en Velours pour Femme"
**Extraction** :
- ✅ marque: Adidas (connu)
- ✅ couleur: Turquoise (🆕 NOUVEAU!)
- ✅ matériau: Velours (🆕 NOUVEAU!)
- ✅ genre: Femme (connu)
- ✅ type: Sac (connu)

**BD enrichie** :
- Dictionnaires contiennent maintenant "Turquoise" et "Velours"
- Produits suivants pourront utiliser ces nouveaux attributs

### Produit 3 : "Sac Samsung Turquoise"
**Extraction** :
- ✅ marque: Samsung (🆕 NOUVEAU!)
- ✅ couleur: Turquoise (déjà connu du Produit 2!)
- ✅ type: Sac (connu)

Le système **apprend** et devient **plus intelligent** !

## 🎯 Avantages

1. **🔥 Évolutif** : S'adapte automatiquement à vos produits
2. **🇫🇷 En Français** : Tous les noms d'attributs sont en français
3. **🧠 Intelligent** : Apprend de chaque nouveau produit
4. **📊 Pertinent** : Utilise les données RÉELLES de votre catalogue
5. **🔍 Performant** : Index FULLTEXT pour recherches rapides

## ⚙️ Configuration

Le fichier `analyse-product.py` charge automatiquement les données de la BD.

Pour ajouter des types d'attributs :
```sql
INSERT INTO tbl_attribute_types (type_name, type_description)
VALUES ('taille', 'Taille du produit (S, M, L, XL)');
```

## 🔧 Debugging

### Voir les attributs extraits d'un produit
```sql
SELECT * FROM tbl_product_attributes WHERE product_id = 123;
```

### Voir le dictionnaire complet
```sql
SELECT term_type, COUNT(*) as count 
FROM tbl_search_dictionary 
GROUP BY term_type;
```

### Voir les couleurs apprises
```sql
SELECT DISTINCT attr_value 
FROM tbl_product_attributes 
WHERE attr_name = 'couleur' 
ORDER BY attr_value;
```

## 📞 Support

Pour toute question, vérifiez les logs du serveur FastAPI :
```bash
# Le serveur affiche :
📚 Chargement dynamique: 28 couleurs, 7 genres, 45 types, 15 matériaux, 23 marques
✅ Produit 123: 5 attributs extraits (système dynamique)
```
