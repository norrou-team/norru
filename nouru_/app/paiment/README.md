# 🎁 Site de Don avec Paiement MaxiCash

Site web complet de dons caritatifs avec intégration du système de paiement MaxiCash pour les paiements Mobile Money en RD Congo.

## 🌟 Fonctionnalités

### Pages Principales
- **Accueil (index.html)** : Présentation de l'organisation et appel aux dons
- **Don (donation.html)** : Formulaire de don avec paiement MaxiCash
- **Causes (causes.html)** : Liste des causes soutenues
- **À propos (about.html)** : Histoire et mission de l'organisation
- **Contact (contact.html)** : Formulaire de contact

### Système de Paiement
- ✅ **Paiement unique via MaxiCash**
- ✅ **Support de tous les réseaux Mobile Money** :
  - Vodacom M-Pesa 🟣
  - Airtel Money 🔴
  - Orange Money 🟠
  - Africell Money 🔵
- ✅ **Montants prédéfinis** : 10$, 25$, 50$, 100$
- ✅ **Montant personnalisé** possible
- ✅ **Devise** : USD (Dollar américain)

### Flux de Paiement Simplifié

```
Donateur → Formulaire Don → MaxiCash → Mobile Money → Confirmation → Don confirmé ✅
```

## 📁 Structure du Projet

```
site-de-don/
├── index.html                      # Page d'accueil
├── donation.html                   # Formulaire de don
├── about.html                      # À propos
├── causes.html                     # Nos causes
├── contact.html                    # Contact
│
├── prepare_payment.php             # Traitement et envoi vers MaxiCash
├── payment_success.php             # Page de confirmation après paiement
├── payment_cancel.php              # Page d'annulation
├── payment_decline.php             # Page d'échec de paiement
├── payment_notify.php              # Notification serveur (callback MaxiCash)
│
├── test_config.php                 # Outil de test de configuration
├── INSTALLATION_MAXICASH.md        # Guide d'installation détaillé
├── README.md                       # Ce fichier
│
├── css/
│   └── style.css                   # Styles principaux
│
├── js/
│   ├── main.js                     # Navigation et animations
│   ├── donation.js                 # Validation formulaire de don
│   └── contact.js                  # Validation formulaire de contact
│
└── img/                            # Images et illustrations
```

## 🚀 Installation Rapide

### Prérequis
- PHP 7.4+
- Serveur web (Apache/Nginx)
- XAMPP, WAMP ou MAMP pour développement local
- Compte Merchant MaxiCash

### Étapes d'Installation

#### 1. Copier les fichiers
```bash
# Copier dans votre dossier htdocs (XAMPP)
cp -r site-de-don/ c:/xampp/htdocs/
```

#### 2. Configurer MaxiCash
Ouvrir `prepare_payment.php` et remplacer :
```php
$merchantID = 'VOTRE_MERCHANT_ID';
$merchantPassword = 'VOTRE_MERCHANT_PASSWORD';
```

#### 3. Tester l'installation
Ouvrir dans le navigateur :
```
http://localhost/site-de-don/test_config.php
```

Cette page vérifie automatiquement :
- ✅ Version PHP compatible
- ✅ Tous les fichiers présents
- ✅ Configuration MaxiCash
- ✅ Permissions d'écriture
- ✅ Extensions PHP requises

#### 4. Accéder au site
```
http://localhost/site-de-don/index.html
```

## 💳 Configuration MaxiCash

### Obtenir vos identifiants

1. Créer un compte Merchant sur [MaxiCash](https://www.maxicashapp.com)
2. Récupérer :
   - **Merchant ID** : Votre identifiant unique
   - **Merchant Password** : Votre mot de passe API

### URLs de Callback

Les URLs suivantes doivent être accessibles par MaxiCash :
- **Success** : `payment_success.php` - Paiement confirmé
- **Cancel** : `payment_cancel.php` - Paiement annulé
- **Decline** : `payment_decline.php` - Paiement échoué
- **Notify** : `payment_notify.php` - Notification serveur

⚠️ **Important** : En production, utilisez HTTPS pour la sécurité.

## 🔄 Processus de Don

1. **Le donateur remplit le formulaire**
   - Choix de la cause (éducation, santé, eau, etc.)
   - Sélection du montant (10$, 25$, 50$, 100$ ou personnalisé)
   - Informations personnelles et numéro Mobile Money

2. **Soumission vers MaxiCash**
   - Validation des données
   - Génération ID unique : `DON-YYYYMMDD-XXXXXXXX`
   - Redirection automatique vers MaxiCash

3. **Paiement Mobile Money**
   - Demande de paiement envoyée au téléphone
   - Confirmation par le donateur

4. **Confirmation**
   - Email de reçu envoyé
   - Transaction enregistrée
   - Page de remerciement affichée

## 📊 Suivi des Transactions

Les transactions sont automatiquement enregistrées dans :
- `donations_pending.txt` : Transactions initiées
- `donations_success.txt` : Paiements confirmés
- `donations_declined.txt` : Paiements échoués
- `maxicash_notifications.txt` : Notifications serveur

## 🎨 Personnalisation

### Changer les montants prédéfinis
Dans `donation.html` :
```html
<button type="button" class="amount-btn" data-amount="10">10$</button>
<button type="button" class="amount-btn" data-amount="25">25$</button>
<!-- Modifiez selon vos besoins -->
```

### Changer la devise
Dans `prepare_payment.php` :
```php
$currency = 'USD'; // Changez en EUR, CDF, etc.
```

## 📧 Configuration Email

Pour activer l'envoi d'emails :
1. Configurez SMTP dans `php.ini`
2. Dans `payment_success.php`, décommentez :
```php
mail($to, $subject, $message, $headers);
```

Pour la production, utilisez PHPMailer :
```bash
composer require phpmailer/phpmailer
```

## 🛡️ Sécurité en Production

1. **HTTPS Obligatoire** : Obtenez un certificat SSL
2. **Protection des logs** : Créez un `.htaccess`
3. **Validation serveur** : Vérifiez toutes les données
4. **Base de données** : Migrez depuis les fichiers texte

## 🧪 Tests

### Tester la configuration
```
http://localhost/site-de-don/test_config.php
```

### Mode Test MaxiCash
Utilisez les numéros de test fournis par MaxiCash

## 📱 Responsive Design

Le site est entièrement responsive :
- 💻 Desktop (1920px+)
- 💻 Laptop (1024px - 1919px)
- 📱 Tablette (768px - 1023px)
- 📱 Mobile (320px - 767px)

## 🌍 Opérateurs Mobile Money

- Vodacom M-Pesa 🟣
- Airtel Money 🔴
- Orange Money 🟠
- Africell Money 🔵

## 🆘 Dépannage

### Erreur "Transaction failed"
- Vérifiez vos identifiants MaxiCash
- Assurez-vous que le montant est valide
- Vérifiez le format du numéro de téléphone

### Email non envoyé
- Configurez SMTP dans `php.ini`
- Utilisez PHPMailer en production

### Callback non reçu
- Vérifiez que les URLs sont accessibles publiquement
- Consultez `maxicash_notifications.txt`

## 📞 Support

### Documentation
- **Guide complet** : `INSTALLATION_MAXICASH.md`
- **Test de config** : `test_config.php`

### MaxiCash
- Website: https://www.maxicashapp.com
- Support: support@maxicashapp.com

## Technologies utilisées

- **HTML5** - Structure des pages
- **CSS3** - Styles et animations (responsive)
- **JavaScript** - Validation et interactivité
- **PHP 7.4+** - Backend et API MaxiCash
- **MaxiCash API** - Paiements Mobile Money
- **Font Awesome** - Icônes

## Fonctionnalités du formulaire de don

- Sélection de montants prédéfinis ou personnalisés
- Choix entre don unique ou mensuel
- Plusieurs méthodes de paiement (carte, PayPal, virement)
- Validation en temps réel
- Calcul automatique de la déduction fiscale
- Génération d'ID de transaction unique

## Sécurité

- Validation des données côté client et serveur
- Protection contre les injections XSS
- Nettoyage des entrées utilisateur
- Headers de sécurité

## Personnalisation

### Couleurs

Modifiez les variables CSS dans `style.css`:
```css
:root {
    --primary-color: #FF6B6B;
    --secondary-color: #4ECDC4;
    /* ... */
}
```

### Contenu

- Modifiez le texte directement dans les fichiers HTML
- Ajoutez vos images dans le dossier `images/`
- Personnalisez les causes dans `causes.html`

## Support

Pour toute question ou problème:
- Email: contact@doncoeur.fr
- Téléphone: +33 1 23 45 67 89

## Licence

Ce projet est fourni à des fins éducatives et peut être modifié selon vos besoins.

---

Développé avec ❤️ par DonCoeur
