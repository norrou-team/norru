# 📚 Index des Fichiers - Site de Don MaxiCash

## 📄 Pages HTML (Frontend)

| Fichier | Description | URL |
|---------|-------------|-----|
| **index.html** | Page d'accueil principale | `/site-de-don/index.html` |
| **donation.html** | Formulaire de don | `/site-de-don/donation.html` |
| **about.html** | À propos de l'organisation | `/site-de-don/about.html` |
| **causes.html** | Liste des causes soutenues | `/site-de-don/causes.html` |
| **contact.html** | Formulaire de contact | `/site-de-don/contact.html` |

---

## 🔧 Scripts PHP (Backend)

| Fichier | Rôle | Accessible |
|---------|------|-----------|
| **prepare_payment.php** | Prépare et redirige vers MaxiCash | POST uniquement |
| **payment_success.php** | Page de confirmation après paiement réussi | Callback MaxiCash |
| **payment_cancel.php** | Page affichée si paiement annulé | Callback MaxiCash |
| **payment_decline.php** | Page affichée si paiement échoué | Callback MaxiCash |
| **payment_notify.php** | Notification serveur-à-serveur | Callback MaxiCash |
| **test_config.php** | Outil de test de configuration | `/site-de-don/test_config.php` |

---

## 🎨 Styles CSS

| Fichier | Contenu |
|---------|---------|
| **css/style.css** | Styles principaux, responsive, animations |
| | - Layout général |
| | - Composants (boutons, formulaires) |
| | - Styles MaxiCash spécifiques |
| | - Media queries responsive |

---

## 💻 Scripts JavaScript

| Fichier | Fonction |
|---------|----------|
| **js/main.js** | Navigation, animations, statistiques |
| | - Menu mobile |
| | - Scroll animations |
| | - Counter animations |
| **js/donation.js** | Validation formulaire de don |
| | - Validation champs |
| | - Sélection montants |
| | - Gestion soumission |
| **js/contact.js** | Validation formulaire de contact |
| | - Validation email |
| | - Gestion AJAX |

---

## 📖 Documentation

| Fichier | Contenu |
|---------|---------|
| **README.md** | Documentation complète du projet |
| **INSTALLATION_MAXICASH.md** | Guide d'installation détaillé MaxiCash |
| **QUICK_START.md** | Guide de démarrage rapide (5 minutes) |
| **FLUX_PAIEMENT.md** | Détails techniques du flux de paiement |
| **INDEX.md** | Ce fichier - Index de tous les fichiers |

---

## 📊 Fichiers de Log (Générés automatiquement)

| Fichier | Contenu |
|---------|---------|
| **donations_pending.txt** | Transactions initiées |
| **donations_success.txt** | Paiements confirmés |
| **donations_declined.txt** | Paiements échoués |
| **maxicash_notifications.txt** | Notifications serveur MaxiCash |

**Format :**
```
YYYY-MM-DD HH:MM:SS | DON-YYYYMMDD-XXXXXXXX | Nom Prenom | email@domain.com | 50$ | cause | STATUS
```

---

## 🗂️ Dossiers

| Dossier | Contenu |
|---------|---------|
| **css/** | Feuilles de style |
| **js/** | Scripts JavaScript |
| **img/** | Images et illustrations |
| **includes/** | Scripts PHP inclus (optionnel) |

---

## 🔑 Fichiers de Configuration (À créer)

| Fichier | Usage | Statut |
|---------|-------|--------|
| **.htaccess** | Protection des logs, redirection HTTPS | Optionnel (Production) |
| **config.php** | Configuration centralisée (DB, email) | Optionnel |
| **database_schema.sql** | Structure de la base de données | Optionnel |

---

## 🎯 Fichiers Principaux par Fonctionnalité

### 🎁 Faire un Don
1. **donation.html** - Formulaire
2. **js/donation.js** - Validation client
3. **prepare_payment.php** - Traitement serveur
4. **payment_success.php** - Confirmation
5. **css/style.css** - Styles

### 📧 Contacter
1. **contact.html** - Formulaire
2. **js/contact.js** - Validation
3. **process_contact.php** - Traitement (à créer)

### ⚙️ Configuration MaxiCash
1. **prepare_payment.php** - Ligne 44-45 (Merchant ID/Password)
2. **test_config.php** - Vérification

### 📊 Suivre les Transactions
1. **donations_*.txt** - Logs
2. **test_config.php** - Monitoring simple
3. Dashboard admin (à créer)

---

## 📝 Checklist de Déploiement

### Fichiers à Vérifier

- [ ] **prepare_payment.php**
  - [ ] Merchant ID configuré
  - [ ] Merchant Password configuré
  - [ ] URLs de callback mises à jour
  
- [ ] **payment_success.php**
  - [ ] Configuration email
  - [ ] Messages personnalisés

- [ ] **css/style.css**
  - [ ] Logo personnalisé
  - [ ] Couleurs adaptées

- [ ] **donation.html**
  - [ ] Montants prédéfinis corrects
  - [ ] Causes listées
  - [ ] Textes traduits

### Fichiers à Protéger

- [ ] **.htaccess** créé pour protéger :
  - [ ] `*.txt` (logs)
  - [ ] `*.md` (documentation)
  - [ ] `config.php` (si existe)

### Tests à Effectuer

- [ ] **test_config.php** → Tous les tests verts
- [ ] **donation.html** → Formulaire fonctionnel
- [ ] **prepare_payment.php** → Redirection MaxiCash OK
- [ ] **payment_success.php** → Affichage correct
- [ ] **Logs** → Écriture fonctionnelle

---

## 🔄 Flux des Fichiers

### Flux Normal de Don

```
donation.html
    ↓ (POST)
prepare_payment.php
    ↓ (Redirect)
MaxiCash API
    ↓ (Callback)
payment_success.php
    ↓ (Email)
Donateur
```

### Flux en Cas d'Erreur

```
donation.html
    ↓ (POST)
prepare_payment.php
    ↓ (Redirect)
MaxiCash API
    ↓ (Callback)
payment_decline.php
    ↓ (Retry)
donation.html
```

---

## 📦 Fichiers par Priorité d'Installation

### 1. Essentiels (Obligatoires)

```
✅ donation.html
✅ prepare_payment.php
✅ payment_success.php
✅ payment_cancel.php
✅ payment_decline.php
✅ payment_notify.php
✅ css/style.css
✅ js/donation.js
```

### 2. Importants (Recommandés)

```
⭐ index.html
⭐ about.html
⭐ causes.html
⭐ contact.html
⭐ test_config.php
⭐ js/main.js
```

### 3. Documentation (Fortement Recommandé)

```
📖 README.md
📖 INSTALLATION_MAXICASH.md
📖 QUICK_START.md
📖 FLUX_PAIEMENT.md
```

### 4. Optionnels (Améliorations)

```
🔧 .htaccess
🔧 config.php
🔧 database_schema.sql
🔧 admin/dashboard.php
```

---

## 🔍 Recherche Rapide

### "Je veux..."

| Besoin | Fichier à Modifier |
|--------|-------------------|
| **Changer les montants de don** | `donation.html` ligne ~95 |
| **Configurer MaxiCash** | `prepare_payment.php` ligne 44-45 |
| **Modifier les causes** | `donation.html` ligne ~75 |
| **Changer la devise** | `prepare_payment.php` ligne 50 |
| **Personnaliser les couleurs** | `css/style.css` (variables CSS) |
| **Activer les emails** | `payment_success.php` ligne 80 |
| **Protéger les logs** | Créer `.htaccess` |
| **Tester la config** | Ouvrir `test_config.php` |
| **Voir les transactions** | Consulter `donations_success.txt` |
| **Comprendre le flux** | Lire `FLUX_PAIEMENT.md` |

---

## 🆘 Dépannage par Fichier

### donation.html
- **Problème :** Formulaire ne se soumet pas
- **Vérifier :** `js/donation.js` chargé, validations OK

### prepare_payment.php
- **Problème :** Erreur "Transaction failed"
- **Vérifier :** Merchant ID/Password, données POST

### payment_success.php
- **Problème :** Session vide
- **Vérifier :** `session_start()`, cookies activés

### test_config.php
- **Problème :** Tests échouent
- **Vérifier :** PHP 7.4+, fichiers présents, permissions

### Logs (*.txt)
- **Problème :** Fichiers non créés
- **Vérifier :** Permissions d'écriture du dossier

---

## 📊 Taille des Fichiers (Approximative)

| Type | Nombre | Taille Totale |
|------|--------|---------------|
| HTML | 5 | ~50 KB |
| PHP | 6 | ~40 KB |
| CSS | 1 | ~30 KB |
| JS | 3 | ~15 KB |
| Documentation | 5 | ~100 KB |
| **Total** | **20** | **~235 KB** |

---

## 🔐 Fichiers Sensibles

### ⚠️ NE JAMAIS Exposer Publiquement

```
❌ donations_*.txt (logs de transactions)
❌ maxicash_notifications.txt
❌ config.php (si contient identifiants DB)
❌ *.md (documentation interne)
```

### ✅ Peuvent être Publics

```
✅ *.html (pages)
✅ css/*.css
✅ js/*.js
✅ img/*
```

### 🔒 Accès Restreint

```
🔒 prepare_payment.php (POST uniquement)
🔒 payment_notify.php (MaxiCash uniquement)
🔒 test_config.php (dev uniquement, retirer en prod)
```

---

## 📅 Maintenance

### Vérifications Quotidiennes
- [ ] `donations_success.txt` - Nouveaux dons
- [ ] `donations_declined.txt` - Échecs à investiguer

### Vérifications Hebdomadaires
- [ ] Backup des logs
- [ ] Nettoyage des sessions expirées

### Vérifications Mensuelles
- [ ] Rotation des logs (archivage)
- [ ] Mise à jour des dépendances
- [ ] Audit de sécurité

---

**Documentation complète de tous les fichiers du projet**

*Dernière mise à jour : 2024*
