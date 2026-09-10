# Configuration MaxiCash - Site de Don

## 📋 Vue d'ensemble

Ce site utilise l'API MaxiCash pour traiter les paiements via Mobile Money (Vodacom M-Pesa, Airtel Money, Orange Money, Africell Money).

## 🔐 Configuration du Merchant

### 1. Obtenir vos identifiants MaxiCash

1. Créez un compte Merchant sur [MaxiCash](https://www.maxicashapp.com)
2. Récupérez vos identifiants :
   - **Merchant ID** : Votre identifiant marchand unique
   - **Merchant Password** : Votre mot de passe API

### 2. Configurer le site

Ouvrez le fichier `prepare_payment.php` et remplacez les valeurs suivantes :

```php
// CONFIGURATION MAXICASH - À REMPLACER PAR VOS IDENTIFIANTS
$merchantID = 'VOTRE_MERCHANT_ID';
$merchantPassword = 'VOTRE_MERCHANT_PASSWORD';
```

**⚠️ IMPORTANT :** Ne partagez jamais ces identifiants publiquement !

## 🌐 Configuration des URLs de Callback

Les URLs de callback sont déjà configurées dans `prepare_payment.php` :

```php
$baseUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/site-de-don/';

$acceptUrl = $baseUrl . 'payment_success.php';   // Paiement réussi
$cancelUrl = $baseUrl . 'payment_cancel.php';    // Paiement annulé
$declineUrl = $baseUrl . 'payment_decline.php';  // Paiement échoué
$notifyUrl = $baseUrl . 'payment_notify.php';    // Notification serveur
```

**Si votre site est dans un autre dossier, modifiez `/site-de-don/` dans le code.**

## 📧 Configuration de l'Email

Pour activer l'envoi d'emails de confirmation :

### Option 1 : SMTP (Recommandé pour production)

Installez PHPMailer :
```bash
composer require phpmailer/phpmailer
```

Puis dans `payment_success.php`, remplacez la fonction mail() par PHPMailer.

### Option 2 : Mail PHP natif (développement local)

1. Configurez PHP pour utiliser un serveur SMTP
2. Dans `payment_success.php`, décommentez :
```php
mail($to, $subject, $message, $headers);
```

## 🚀 Installation et Test

### Prérequis
- PHP 7.4 ou supérieur
- Serveur web (Apache/Nginx)
- XAMPP/WAMP/MAMP (pour développement local)

### Installation

1. **Copier les fichiers**
   ```bash
   # Copier tout le dossier site-de-don dans votre htdocs
   cp -r site-de-don/ c:/xampp/htdocs/
   ```

2. **Configurer les identifiants**
   - Ouvrir `prepare_payment.php`
   - Remplacer `VOTRE_MERCHANT_ID` et `VOTRE_MERCHANT_PASSWORD`

3. **Tester l'accès**
   ```
   http://localhost/site-de-don/index.html
   http://localhost/site-de-don/donation.html
   ```

### Test du formulaire

1. Remplissez le formulaire de don
2. Utilisez un numéro Mobile Money de test (fourni par MaxiCash)
3. Vous serez redirigé vers MaxiCash
4. Confirmez le paiement test
5. Vous reviendrez sur la page de confirmation

## 📊 Suivi des Transactions

Les transactions sont enregistrées dans plusieurs fichiers :

- `donations_pending.txt` : Dons en attente
- `donations_success.txt` : Dons confirmés
- `donations_declined.txt` : Dons échoués
- `maxicash_notifications.txt` : Log des notifications MaxiCash

## 🔄 Flux de Paiement

```
1. Donateur remplit le formulaire (donation.html)
   ↓
2. Soumission → prepare_payment.php
   - Validation des données
   - Génération ID transaction (DON-YYYYMMDD-XXXXXXXX)
   - Création session
   ↓
3. Redirection vers MaxiCash API
   - URL: https://api.maxicashapp.com/PayEntryPost
   - PayType: MaxiCash
   - Currency: USD
   ↓
4. MaxiCash traite le paiement
   - Envoie demande au Mobile Money
   - Donateur confirme sur son téléphone
   ↓
5. Callback vers le site
   - Success → payment_success.php
   - Cancel → payment_cancel.php
   - Decline → payment_decline.php
   - Notify → payment_notify.php (notification serveur)
   ↓
6. Confirmation finale
   - Email de reçu envoyé
   - Transaction enregistrée
   - Page de remerciement affichée
```

## 🛡️ Sécurité

### Production

1. **HTTPS obligatoire**
   - Obtenez un certificat SSL (Let's Encrypt gratuit)
   - Forcez HTTPS dans `.htaccess`

2. **Protection des fichiers logs**
   Créez un fichier `.htaccess` dans le dossier racine :
   ```apache
   <Files "donations_*.txt">
       Require all denied
   </Files>
   <Files "maxicash_*.txt">
       Require all denied
   </Files>
   ```

3. **Base de données**
   - Utilisez `database_schema.sql` pour créer la base de données
   - Migrez de file_put_contents() vers INSERT SQL

4. **Validation serveur**
   - Activez la validation de signature MaxiCash
   - Vérifiez les montants et références

## 🔧 Personnalisation

### Changer la devise

Dans `prepare_payment.php` :
```php
$currency = 'USD'; // Changez en EUR, CDF, etc.
```

### Modifier les montants prédéfinis

Dans `donation.html` :
```html
<button type="button" class="amount-btn" data-amount="10">10$</button>
<button type="button" class="amount-btn" data-amount="25">25$</button>
<!-- Ajoutez vos montants -->
```

### Changer le format d'ID de transaction

Dans `prepare_payment.php` :
```php
$transactionId = 'DON-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 8));
// Modifiez le format selon vos besoins
```

## 📱 Opérateurs Mobile Money Supportés

- 🟣 **Vodacom M-Pesa**
- 🔴 **Airtel Money**
- 🟠 **Orange Money**
- 🔵 **Africell Money**

## 🆘 Support et Dépannage

### Erreur "Transaction failed"
- Vérifiez vos identifiants Merchant
- Assurez-vous que le montant est positif
- Vérifiez le format du numéro de téléphone

### Email non envoyé
- Configurez SMTP dans php.ini
- Utilisez PHPMailer pour plus de fiabilité

### Callback non reçu
- Vérifiez que les URLs sont accessibles publiquement
- MaxiCash doit pouvoir accéder à payment_notify.php
- Pour tests locaux, utilisez ngrok ou un domaine public

## 📞 Contact MaxiCash

- Website: https://www.maxicashapp.com
- Support: support@maxicashapp.com
- Documentation API: Contactez MaxiCash

## 📝 Licence

Ce code est fourni à titre d'exemple. Adaptez-le selon vos besoins.

---

**Dernière mise à jour :** 2024
**Version :** 1.0
