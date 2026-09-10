# 🚀 Guide de Démarrage Rapide - MaxiCash

## ⏱️ En 5 Minutes

### 1️⃣ Installer (1 minute)
```bash
# Copier le dossier dans htdocs
# Ouvrir XAMPP et démarrer Apache
```

### 2️⃣ Configurer MaxiCash (2 minutes)
Ouvrir `prepare_payment.php` :
```php
$merchantID = 'VOTRE_MERCHANT_ID';          // ← Remplacer ici
$merchantPassword = 'VOTRE_MERCHANT_PASSWORD'; // ← Et ici
```

### 3️⃣ Tester (2 minutes)
```
http://localhost/site-de-don/test_config.php
```

**Vérifiez tous les ✅ sont verts!**

### 4️⃣ C'est Prêt! 🎉
```
http://localhost/site-de-don/donation.html
```

---

## 📋 Checklist Complète

### Avant de Commencer
- [ ] XAMPP/WAMP/MAMP installé
- [ ] Apache démarré
- [ ] PHP 7.4+ installé
- [ ] Compte Merchant MaxiCash créé

### Installation
- [ ] Dossier `site-de-don` copié dans `htdocs`
- [ ] Accès au site : `http://localhost/site-de-don/index.html`

### Configuration MaxiCash
- [ ] Merchant ID configuré dans `prepare_payment.php`
- [ ] Merchant Password configuré dans `prepare_payment.php`
- [ ] URLs de callback fonctionnelles

### Tests
- [ ] Page `test_config.php` - Tous les tests sont ✅
- [ ] Formulaire de don accessible
- [ ] Test de don avec numéro test MaxiCash
- [ ] Réception du callback de confirmation

### Production (Optionnel)
- [ ] Certificat SSL installé (HTTPS)
- [ ] Fichiers logs protégés (.htaccess)
- [ ] Configuration email fonctionnelle
- [ ] URLs de callback mises à jour avec le domaine réel

---

## 🎯 Test Complet en 3 Étapes

### Étape 1 : Vérifier l'installation
```
http://localhost/site-de-don/test_config.php
```

**Attendu :**
- ✅ PHP 7.4+
- ✅ Tous les fichiers présents
- ✅ MaxiCash configuré
- ✅ Permissions OK
- ✅ Extensions PHP OK

### Étape 2 : Tester un don
```
http://localhost/site-de-don/donation.html
```

**Remplir :**
- Cause : Éducation
- Montant : 10$
- Nom : Test Donateur
- Email : test@example.com
- Téléphone : +243XXXXXXXXX (numéro test MaxiCash)

**Cliquer :** "Procéder au Paiement MaxiCash"

### Étape 3 : Vérifier le résultat

**Vous devez être redirigé vers :**
1. Page de redirection MaxiCash
2. API MaxiCash
3. Page de confirmation

**Vérifier les logs :**
- `donations_pending.txt` - Transaction créée
- `donations_success.txt` - Paiement confirmé

---

## 🔧 Configuration Avancée

### Email (Optionnel)

#### Option 1 : SMTP Local (Test)
Dans `php.ini` :
```ini
[mail function]
SMTP = smtp.gmail.com
smtp_port = 587
sendmail_from = your-email@gmail.com
sendmail_path = "\"C:\xampp\sendmail\sendmail.exe\" -t"
```

Dans `payment_success.php`, décommenter :
```php
mail($to, $subject, $message, $headers);
```

#### Option 2 : PHPMailer (Production)
```bash
composer require phpmailer/phpmailer
```

### Base de Données (Optionnel)

Si vous voulez utiliser MySQL au lieu de fichiers texte :

```sql
CREATE DATABASE donations;
USE donations;

CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id VARCHAR(50) UNIQUE,
    amount DECIMAL(10,2),
    currency VARCHAR(3),
    cause VARCHAR(50),
    donor_name VARCHAR(100),
    donor_email VARCHAR(100),
    phone VARCHAR(20),
    status VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

---

## ❓ FAQ Rapide

### Q: Où trouver mon Merchant ID ?
**R:** Dans votre compte MaxiCash Merchant > Paramètres > API

### Q: Le test_config.php affiche des erreurs
**R:** 
- Vérifiez que Apache est démarré
- Vérifiez que vous êtes dans le bon dossier
- Vérifiez PHP 7.4+

### Q: Erreur "Transaction failed"
**R:**
- Identifiants MaxiCash incorrects
- Montant invalide
- Format de téléphone incorrect

### Q: Comment tester sans vraiment payer ?
**R:** Utilisez les numéros de test fournis par MaxiCash

### Q: Les emails ne sont pas envoyés
**R:** C'est normal en local. Configurez SMTP ou utilisez PHPMailer

### Q: Comment déployer en production ?
**R:**
1. Uploadez les fichiers sur votre serveur
2. Mettez à jour les URLs dans `prepare_payment.php`
3. Activez HTTPS
4. Testez avec `test_config.php`

---

## 🎨 Personnalisation Rapide

### Changer les Montants
`donation.html` ligne ~95 :
```html
<button type="button" class="amount-btn" data-amount="10">10$</button>
<button type="button" class="amount-btn" data-amount="25">25$</button>
<button type="button" class="amount-btn" data-amount="50">50$</button>
<button type="button" class="amount-btn" data-amount="100">100$</button>
```

### Changer les Causes
`donation.html` ligne ~75 :
```html
<option value="education">Éducation</option>
<option value="sante">Santé</option>
<option value="eau">Eau Potable</option>
<option value="alimentation">Alimentation</option>
```

### Changer la Devise
`prepare_payment.php` ligne ~50 :
```php
$currency = 'USD'; // USD, EUR, CDF, etc.
```

### Changer les Couleurs
`css/style.css` au début :
```css
:root {
    --primary-color: #FF6B6B;    /* Rouge principal */
    --secondary-color: #4ECDC4;  /* Bleu secondaire */
}
```

---

## 📊 Monitoring Rapide

### Voir les Transactions
```bash
# Dons en attente
cat donations_pending.txt

# Dons confirmés
cat donations_success.txt

# Dons échoués
cat donations_declined.txt

# Notifications MaxiCash
cat maxicash_notifications.txt
```

### Format des Logs
```
2024-01-15 14:30:22 | DON-20240115-A1B2C3D4 | Jean Dupont | jean@email.com | 50$ | education | SUCCESS
```

---

## 🆘 Dépannage Ultra-Rapide

| Problème | Solution |
|----------|----------|
| Page blanche | Activez `display_errors` dans php.ini |
| 404 Not Found | Vérifiez le chemin `/site-de-don/` |
| Cannot write to file | Changez les permissions du dossier |
| MaxiCash error | Vérifiez Merchant ID/Password |
| Callback non reçu | Vérifiez que les URLs sont accessibles |
| Email non envoyé | Normal en local, configurez SMTP |

---

## 📞 Besoin d'Aide ?

### Documentation
- `README.md` - Vue d'ensemble complète
- `INSTALLATION_MAXICASH.md` - Guide détaillé MaxiCash
- `test_config.php` - Outil de diagnostic

### Support MaxiCash
- Website: https://www.maxicashapp.com
- Email: support@maxicashapp.com

---

## ✅ Validation Finale

Avant de mettre en production, vérifiez :

- [ ] ✅ `test_config.php` → Tous les tests verts
- [ ] ✅ Don de test → Transaction complétée
- [ ] ✅ Email de confirmation → Reçu (si configuré)
- [ ] ✅ Logs → Transaction enregistrée
- [ ] ✅ HTTPS → Activé en production
- [ ] ✅ URLs callback → Mises à jour

---

**C'est tout ! 🎉 Votre site de don est opérationnel avec MaxiCash !**

**Temps total : ~10 minutes**

---

*Pour plus de détails, consultez `README.md` et `INSTALLATION_MAXICASH.md`*
