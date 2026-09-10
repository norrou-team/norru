# ✅ CONFIGURATION COMPLÈTE UCOPPLUS

## 🎉 Félicitations !

Votre site de don a été complètement adapté pour **UCOPPLUS** (Union Congolaise de Personnes Vivant avec le VIH).

---

## 📋 RÉCAPITULATIF DES MODIFICATIONS

### 1. BRANDING ✅
- **Nom:** DonCoeur → **UCOPPLUS**
- **Logo:** Icône cœur → **Icône ruban rouge** (symbole de la lutte contre le VIH)
- **Slogan:** "Ensemble, Changeons des Vies" → **"Ensemble Contre le VIH/SIDA"**

### 2. PROGRAMMES (anciennes "Causes") ✅

| Ancien | Nouveau |
|--------|---------|
| Éducation | **Prévention VIH/SIDA** |
| Santé | **Accès aux Traitements ARV** |
| Eau Potable | **Soutien aux PVVIH** |
| Alimentation | **Dépistage et Counseling** |
| Aide d'Urgence | **Nutrition et Soutien Alimentaire** |
| Environnement | **Soutien aux Orphelins du SIDA** |
| *Nouveau* | **Sensibilisation Communautaire** |
| Don Général | **Don Général** (conservé) |

### 3. STATISTIQUES ✅

| Métrique | Nouvelle Valeur |
|----------|-----------------|
| Personnes Accompagnées | **8 500 PVVIH** |
| Traitements Fournis | **6 200 ARV** |
| Dépistages | **12 500 tests** |
| Couverture | **26 provinces** |

### 4. CONTENU TEXTUEL ✅
- Mission adaptée à la lutte contre le VIH/SIDA
- Valeurs centrées sur solidarité, confidentialité, inclusion
- Tous les textes orientés vers le soutien aux PVVIH

### 5. CONTACT ✅
- Localisation: **Kinshasa, RD Congo**
- Email: **contact@ucopplus.org**
- Téléphone: **+243 XX XXX XXXX** (à compléter)

---

## ⚠️ ACTIONS REQUISES

### 🔴 PRIORITÉ 1 - Configuration MaxiCash (URGENT)

Le site affiche actuellement l'erreur **"Merchant Not Found or Invalid Merchant!"** car les identifiants MaxiCash sont des exemples.

#### Étapes à suivre :

1. **Obtenir vos identifiants MaxiCash**
   - Contactez MaxiCash RDC
   - Demandez votre Merchant ID et Merchant Password
   - Informez-vous sur les frais et commissions

2. **Configurer le fichier prepare_payment.php**
   ```php
   // Ouvrir: site-de-don/prepare_payment.php
   // Lignes 9-10, remplacer par vos vraies identifiants :
   
   define('MAXICASH_MERCHANT_ID', 'VOTRE_VRAI_MERCHANT_ID');
   define('MAXICASH_MERCHANT_PASSWORD', 'VOTRE_VRAI_MERCHANT_PASSWORD');
   ```

3. **Tester les paiements**
   - Faire un don test
   - Vérifier la redirection vers MaxiCash
   - Confirmer la réception du paiement

### 🟡 PRIORITÉ 2 - Personnalisation

#### Images
Remplacer les images placeholder par de vraies photos :
- `images/education.jpg` → Photo programme prévention
- `images/sante.jpg` → Photo distribution ARV
- `images/eau.jpg` → Photo soutien psychosocial
- `images/food.jpg` → Photo dépistage
- `images/urgence.jpg` → Photo nutrition
- `images/environment.jpg` → Photo orphelins

#### Logo
Ajouter le logo officiel d'UCOPPLUS dans la navigation et le footer.

#### Coordonnées Complètes
Mettre à jour dans tous les fichiers HTML :
- Adresse complète de votre bureau
- Numéro de téléphone exact
- Email de contact officiel

### 🟢 PRIORITÉ 3 - Base de Données

1. **Créer la base de données**
   ```bash
   # Dans phpMyAdmin ou MySQL
   CREATE DATABASE ucopplus_donations;
   ```

2. **Exécuter le schéma**
   ```bash
   # Importer le fichier database_schema.sql
   ```

3. **Configurer la connexion**
   - Créer un fichier `config.php` avec vos identifiants MySQL
   - Mettre à jour les fichiers PHP pour utiliser la base de données

---

## 📱 PAGES DU SITE

| Page | URL | Description |
|------|-----|-------------|
| Accueil | `index.html` | Page principale avec présentation |
| Nos Programmes | `causes.html` | Liste de tous les programmes |
| Faire un Don | `donation.html` | Formulaire de don avec MaxiCash |
| À Propos | `about.html` | Mission et valeurs d'UCOPPLUS |
| Contact | `contact.html` | Formulaire de contact |

---

## 🔧 FICHIERS DE PAIEMENT

| Fichier | Fonction |
|---------|----------|
| `prepare_payment.php` | Prépare et redirige vers MaxiCash |
| `payment_success.php` | Page de confirmation après paiement réussi |
| `payment_cancel.php` | Page si le donateur annule |
| `payment_decline.php` | Page si le paiement est refusé |
| `payment_notify.php` | Notification serveur de MaxiCash (callback) |

---

## 🧪 TESTER LE SITE

### 1. Test Local
```bash
# Ouvrir dans le navigateur :
http://localhost/faire%20un%20don/site-de-don/index.html
```

### 2. Vérifier les Pages
- ✅ Vérifier que tous les liens fonctionnent
- ✅ Tester la navigation entre les pages
- ✅ Vérifier l'affichage sur mobile

### 3. Tester le Formulaire de Don
- ✅ Remplir le formulaire
- ✅ Vérifier la validation des champs
- ⚠️ Le paiement MaxiCash ne fonctionnera qu'après configuration

---

## 📊 SUIVI DES DONS

Les dons sont enregistrés dans plusieurs fichiers :

1. **donations_pending.txt** - Dons en attente
2. **donations_success.txt** - Dons confirmés (à créer après paiements)
3. **donations_declined.txt** - Dons refusés (à créer)
4. **maxicash_notifications.txt** - Logs des notifications MaxiCash

---

## 🔒 SÉCURITÉ

### Données Sensibles
- Les identifiants MaxiCash sont dans `prepare_payment.php`
- **NE JAMAIS** partager ces identifiants publiquement
- Utiliser HTTPS en production

### Confidentialité PVVIH
Le site garantit la **confidentialité totale** :
- Aucune donnée médicale collectée
- Transactions anonymes si souhaité
- Respect de la vie privée

---

## 📞 SUPPORT

### Pour l'intégration MaxiCash
- Site web: https://maxicashapp.com
- Support: Contacter MaxiCash RDC

### Pour le développement du site
- Consultez les fichiers de documentation
- README.md pour les instructions générales
- INSTALLATION_MAXICASH.md pour MaxiCash

---

## ✨ PROCHAINES AMÉLIORATIONS POSSIBLES

1. **Tableau de bord admin**
   - Voir tous les dons reçus
   - Statistiques en temps réel
   - Gestion des donateurs

2. **Certificats de don**
   - Génération automatique de reçus
   - Envoi par email

3. **Blog/Actualités**
   - Partager les succès et témoignages
   - Nouvelles des programmes

4. **Multilingue**
   - Ajouter l'anglais et le lingala
   - Toucher plus de donateurs

5. **Espace donateur**
   - Historique des dons
   - Suivi de l'impact

---

## 🎗️ MESSAGE IMPORTANT

Ce site est maintenant prêt à soutenir la noble mission d'UCOPPLUS dans la lutte contre le VIH/SIDA en RD Congo.

**Chaque don compte. Chaque vie compte.** 

Ensemble, nous pouvons éliminer la stigmatisation, améliorer l'accès aux soins, et offrir une vie digne aux personnes vivant avec le VIH.

---

*Dernière mise à jour: 6 janvier 2026*  
*Version: 1.0 UCOPPLUS*
