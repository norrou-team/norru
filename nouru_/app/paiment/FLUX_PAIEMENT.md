# 🔄 Flux de Paiement MaxiCash - Détails Techniques

## Vue d'Ensemble du Flux

```
┌─────────────┐
│  DONATEUR   │
└──────┬──────┘
       │
       ▼
┌─────────────────────────────┐
│  1. FORMULAIRE DE DON       │
│  donation.html              │
│  - Choix cause              │
│  - Montant (USD)            │
│  - Infos personnelles       │
│  - Numéro Mobile Money      │
└──────┬──────────────────────┘
       │ POST
       ▼
┌─────────────────────────────┐
│  2. PRÉPARATION PAIEMENT    │
│  prepare_payment.php        │
│  - Validation données       │
│  - Génération ID unique     │
│  - Sauvegarde session       │
│  - Log pending              │
└──────┬──────────────────────┘
       │ Redirect (auto-submit)
       ▼
┌─────────────────────────────┐
│  3. API MAXICASH            │
│  api.maxicashapp.com        │
│  - Réception données        │
│  - Création transaction     │
│  - Envoi demande paiement   │
└──────┬──────────────────────┘
       │
       ▼
┌─────────────────────────────┐
│  4. MOBILE MONEY            │
│  (Vodacom/Airtel/Orange)    │
│  - Notification téléphone   │
│  - Donateur confirme        │
│  - Débit compte             │
└──────┬──────────────────────┘
       │
       ├─────────┬─────────┬─────────┐
       ▼         ▼         ▼         ▼
   SUCCESS    CANCEL   DECLINE   NOTIFY
       │         │         │         │
       ▼         ▼         ▼         ▼
┌──────────┐ ┌────────┐ ┌────────┐ ┌────────┐
│ SUCCESS  │ │ CANCEL │ │DECLINE │ │ NOTIFY │
│   .php   │ │  .php  │ │  .php  │ │  .php  │
└─────┬────┘ └────┬───┘ └────┬───┘ └────┬───┘
      │           │          │          │
      ▼           ▼          ▼          ▼
┌─────────────────────────────────────────┐
│  5. CONFIRMATION FINALE                 │
│  - Email reçu fiscal                    │
│  - Log transaction                      │
│  - Page remerciement                    │
└─────────────────────────────────────────┘
```

---

## 📝 Détails de Chaque Étape

### ÉTAPE 1 : Formulaire de Don (donation.html)

**Fichier :** `donation.html`

**Champs du formulaire :**
```html
<form method="POST" action="prepare_payment.php">
    <!-- Cause -->
    <select name="cause" required>
        <option value="education">Éducation</option>
        <option value="sante">Santé</option>
        <option value="eau">Eau Potable</option>
        ...
    </select>
    
    <!-- Montant -->
    <input type="number" name="amount" min="1" required>
    
    <!-- Type de don -->
    <input type="radio" name="donation_type" value="unique" checked>
    <input type="radio" name="donation_type" value="mensuel">
    
    <!-- Informations personnelles -->
    <input type="text" name="prenom" required>
    <input type="text" name="nom" required>
    <input type="email" name="email" required>
    <input type="tel" name="telephone" required>
    
    <button type="submit">Procéder au Paiement</button>
</form>
```

**Validation JavaScript :**
- Montant minimum : 1$
- Format email valide
- Numéro de téléphone obligatoire
- Tous les champs requis remplis

---

### ÉTAPE 2 : Préparation du Paiement (prepare_payment.php)

**Fichier :** `prepare_payment.php`

**Actions effectuées :**

1. **Réception des données POST**
```php
$cause = $_POST['cause'] ?? '';
$amount = floatval($_POST['amount'] ?? 0);
$email = $_POST['email'] ?? '';
$telephone = $_POST['telephone'] ?? '';
$prenom = $_POST['prenom'] ?? '';
$nom = $_POST['nom'] ?? '';
```

2. **Validation serveur**
```php
if (empty($cause) || $amount <= 0 || empty($email) || empty($telephone)) {
    die("Données invalides");
}
```

3. **Génération ID de transaction**
```php
$transactionId = 'DON-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 8));
// Exemple: DON-20240115-A7B3C9D2
```

4. **Sauvegarde en session**
```php
$_SESSION['donation_data'] = [
    'transaction_id' => $transactionId,
    'amount' => $amount,
    'cause' => $cause,
    'nom' => $nom,
    'prenom' => $prenom,
    'email' => $email,
    'telephone' => $telephone,
    'donation_type' => $_POST['donation_type'],
    'timestamp' => time()
];
```

5. **Enregistrement dans log pending**
```php
$logEntry = date('Y-m-d H:i:s') . ' | ' . 
            $transactionId . ' | ' . 
            $nom . ' ' . $prenom . ' | ' . 
            $email . ' | ' . 
            $amount . '$ | ' . 
            $cause . " | PENDING\n";
file_put_contents('donations_pending.txt', $logEntry, FILE_APPEND);
```

6. **Génération du formulaire MaxiCash**
```php
$maxicashUrl = 'https://api.maxicashapp.com/PayEntryPost';
$merchantID = 'VOTRE_MERCHANT_ID';
$merchantPassword = 'VOTRE_MERCHANT_PASSWORD';
$currency = 'USD';

// URLs de callback
$baseUrl = 'http://' . $_SERVER['HTTP_HOST'] . '/site-de-don/';
$acceptUrl = $baseUrl . 'payment_success.php';
$cancelUrl = $baseUrl . 'payment_cancel.php';
$declineUrl = $baseUrl . 'payment_decline.php';
$notifyUrl = $baseUrl . 'payment_notify.php';
```

7. **Affichage de la page de redirection**
```html
<!DOCTYPE html>
<html>
<head>
    <title>Redirection vers MaxiCash...</title>
</head>
<body>
    <div class="redirect-container">
        <div class="spinner"></div>
        <h2>Redirection vers MaxiCash...</h2>
        <p>Veuillez patienter...</p>
    </div>
    
    <!-- Formulaire auto-submit -->
    <form id="maxicashForm" method="POST" action="<?php echo $maxicashUrl; ?>">
        <input type="hidden" name="PayType" value="MaxiCash">
        <input type="hidden" name="Amount" value="<?php echo $amount; ?>">
        <input type="hidden" name="Currency" value="<?php echo $currency; ?>">
        <input type="hidden" name="Telephone" value="<?php echo $telephone; ?>">
        <input type="hidden" name="Email" value="<?php echo $email; ?>">
        <input type="hidden" name="MerchantID" value="<?php echo $merchantID; ?>">
        <input type="hidden" name="MerchantPassword" value="<?php echo $merchantPassword; ?>">
        <input type="hidden" name="Language" value="FR">
        <input type="hidden" name="Reference" value="<?php echo $transactionId; ?>">
        <input type="hidden" name="accepturl" value="<?php echo $acceptUrl; ?>">
        <input type="hidden" name="cancelurl" value="<?php echo $cancelUrl; ?>">
        <input type="hidden" name="declineurl" value="<?php echo $declineUrl; ?>">
        <input type="hidden" name="notifyurl" value="<?php echo $notifyUrl; ?>">
    </form>
    
    <script>
        // Auto-submit après 2 secondes
        setTimeout(function() {
            document.getElementById('maxicashForm').submit();
        }, 2000);
    </script>
</body>
</html>
```

---

### ÉTAPE 3 : API MaxiCash

**URL :** `https://api.maxicashapp.com/PayEntryPost`

**Paramètres envoyés :**

| Paramètre | Type | Exemple | Description |
|-----------|------|---------|-------------|
| PayType | String | MaxiCash | Type de paiement |
| Amount | Float | 50.00 | Montant en USD |
| Currency | String | USD | Devise |
| Telephone | String | +243XXXXXXXXX | Numéro Mobile Money |
| Email | String | donor@email.com | Email du donateur |
| MerchantID | String | MERCHANT123 | Votre ID marchand |
| MerchantPassword | String | ****** | Votre mot de passe API |
| Language | String | FR | Langue (FR/EN) |
| Reference | String | DON-20240115-A7B3C9D2 | ID transaction unique |
| accepturl | URL | payment_success.php | URL de succès |
| cancelurl | URL | payment_cancel.php | URL d'annulation |
| declineurl | URL | payment_decline.php | URL d'échec |
| notifyurl | URL | payment_notify.php | URL notification serveur |

**Actions de MaxiCash :**
1. Réception et validation des paramètres
2. Création de la transaction dans le système MaxiCash
3. Envoi de la demande de paiement au réseau Mobile Money
4. Attente de la confirmation du donateur

---

### ÉTAPE 4 : Mobile Money Network

**Opérateurs supportés :**
- 🟣 **Vodacom M-Pesa**
- 🔴 **Airtel Money**
- 🟠 **Orange Money**
- 🔵 **Africell Money**

**Processus :**
1. **Notification** : Le donateur reçoit une notification sur son téléphone
2. **Vérification** : Affichage du montant, bénéficiaire (MaxiCash)
3. **Confirmation** : Le donateur entre son code PIN Mobile Money
4. **Débit** : Le montant est débité du compte Mobile Money
5. **Confirmation** : Le réseau confirme le paiement à MaxiCash

**Durée :** ~30 secondes à 2 minutes

---

### ÉTAPE 5 : Callbacks et Confirmation

#### A. Callback SUCCESS (payment_success.php)

**Déclenché quand :** Paiement confirmé avec succès

**Actions :**
1. Récupération des données de session
```php
$donationData = $_SESSION['donation_data'];
```

2. Enregistrement du succès
```php
$logEntry = date('Y-m-d H:i:s') . ' | ' . 
            $donationData['transaction_id'] . ' | ' . 
            $donationData['nom'] . ' ' . $donationData['prenom'] . ' | ' . 
            $donationData['email'] . ' | ' . 
            $donationData['amount'] . '$ | ' . 
            $donationData['cause'] . " | SUCCESS\n";
file_put_contents('donations_success.txt', $logEntry, FILE_APPEND);
```

3. Envoi email de confirmation
```php
mail($to, $subject, $message, $headers);
```

4. Affichage page de remerciement
```html
<h1>Don Confirmé!</h1>
<p>Merci pour votre générosité</p>
<div class="amount-display">50.00 USD</div>
<div class="transaction-summary">
    <p>Transaction ID: DON-20240115-A7B3C9D2</p>
    <p>Cause: Éducation</p>
    <p>Email: Un reçu vous a été envoyé</p>
</div>
```

5. Nettoyage de la session
```php
unset($_SESSION['donation_data']);
```

#### B. Callback CANCEL (payment_cancel.php)

**Déclenché quand :** Le donateur annule volontairement

**Actions :**
1. Affichage message d'annulation
2. Pas d'enregistrement dans les logs (transaction non complétée)
3. Options proposées :
   - Réessayer
   - Retour à l'accueil

#### C. Callback DECLINE (payment_decline.php)

**Déclenché quand :** Le paiement échoue (solde insuffisant, erreur réseau, etc.)

**Actions :**
1. Récupération des données de session
2. Enregistrement de l'échec
```php
file_put_contents('donations_declined.txt', $logEntry, FILE_APPEND);
```
3. Affichage message d'erreur avec causes possibles
4. Options proposées :
   - Réessayer
   - Contacter le support

#### D. Callback NOTIFY (payment_notify.php)

**Type :** Notification serveur à serveur (Server-to-Server)

**Déclenché quand :** MaxiCash confirme le statut final de la transaction

**Actions :**
1. Réception des données POST de MaxiCash
```php
$postData = file_get_contents('php://input');
$data = json_decode($postData, true);
```

2. Enregistrement de la notification
```php
$logEntry = date('Y-m-d H:i:s') . ' | ' . json_encode($data) . "\n";
file_put_contents('maxicash_notifications.txt', $logEntry, FILE_APPEND);
```

3. Réponse à MaxiCash
```php
http_response_code(200);
echo json_encode(['status' => 'received']);
```

**⚠️ Important :** Cette URL doit être accessible publiquement (pas de localhost)

---

## 🔐 Sécurité du Flux

### Validations en place

1. **Côté Client (JavaScript)**
   - Validation des champs requis
   - Format email
   - Montant minimum

2. **Côté Serveur (PHP)**
   - Validation de tous les champs
   - Sanitization des données
   - Vérification des montants
   - Génération d'ID unique

3. **MaxiCash**
   - Authentification par Merchant ID/Password
   - Vérification des paramètres
   - Validation du montant
   - Confirmation Mobile Money

### Données sauvegardées

| Étape | Où | Quoi |
|-------|-----|------|
| Soumission | Session PHP | Données complètes du don |
| Préparation | donations_pending.txt | Log de la transaction initiée |
| Succès | donations_success.txt | Log de la transaction réussie |
| Échec | donations_declined.txt | Log de la transaction échouée |
| Notification | maxicash_notifications.txt | Réponses serveur MaxiCash |

---

## ⏱️ Temps de Traitement

| Étape | Durée Typique |
|-------|---------------|
| Formulaire → prepare_payment.php | < 1 seconde |
| prepare_payment.php → MaxiCash | 2-5 secondes |
| MaxiCash → Mobile Money | 5-10 secondes |
| Confirmation Mobile Money | 10-60 secondes |
| Callback vers site | 1-5 secondes |
| **Total** | **20-90 secondes** |

---

## 🔄 Gestion des Erreurs

### Erreurs Possibles

1. **Données invalides** → Message d'erreur avant envoi MaxiCash
2. **Erreur MaxiCash API** → Log et page d'erreur
3. **Timeout Mobile Money** → Redirection vers decline
4. **Solde insuffisant** → Decline avec message explicite
5. **Annulation utilisateur** → Cancel avec option de réessayer

### Récupération

- **Session active** : 30 minutes (configurable)
- **Logs permanents** : Toutes les transactions
- **Retry** : Possible à tout moment depuis cancel/decline

---

## 📊 Monitoring

### Fichiers de Log

```bash
# Voir les transactions en attente
tail -f donations_pending.txt

# Voir les succès
tail -f donations_success.txt

# Voir les échecs
tail -f donations_declined.txt

# Voir les notifications MaxiCash
tail -f maxicash_notifications.txt
```

### Format de Log Standard
```
YYYY-MM-DD HH:MM:SS | TRANSACTION_ID | NOM PRENOM | EMAIL | MONTANT | CAUSE | STATUS
```

### Statistiques Rapides
```bash
# Nombre de dons réussis
wc -l donations_success.txt

# Montant total des dons (nécessite parsing)
# Voir script d'analyse dans la documentation avancée
```

---

## 🚀 Optimisations Possibles

### Performance
- [ ] Cache des sessions
- [ ] Queue asynchrone pour les emails
- [ ] CDN pour les assets statiques

### Sécurité
- [ ] Rate limiting sur le formulaire
- [ ] CSRF token
- [ ] Validation de signature MaxiCash

### Fonctionnalités
- [ ] Webhook pour notifications temps réel
- [ ] Dashboard admin
- [ ] Export CSV des transactions
- [ ] Récurrence automatique pour dons mensuels

---

**Documentation technique complète du flux de paiement MaxiCash**

*Pour questions techniques, voir INSTALLATION_MAXICASH.md*
