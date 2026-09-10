# 🔧 CORRECTION: Merchant Not Found or Invalid Merchant!

## ❌ ERREUR ACTUELLE

Vous voyez ce message d'erreur :
```
Merchant Not Found or Invalid Merchant!
```

## 🔍 CAUSE DU PROBLÈME

Les identifiants MaxiCash dans le fichier `prepare_payment.php` sont des **exemples** et ne sont pas reconnus par MaxiCash.

### Identifiants actuels (INVALIDES) :
```php
define('MAXICASH_MERCHANT_ID', 'da32d20ab7ab4b05b6564927cdb16b1a');
define('MAXICASH_MERCHANT_PASSWORD', '7b724536a2244d488235fc10921c434f');
```

Ces identifiants sont des **placeholders de test** et doivent être remplacés par vos **vrais identifiants**.

---

## ✅ SOLUTION

### Étape 1 : Obtenir vos identifiants MaxiCash

#### Option A : Vous avez déjà un compte MaxiCash
1. Connectez-vous à votre **compte marchand MaxiCash**
2. Allez dans **Paramètres** ou **API Settings**
3. Copiez votre **Merchant ID** et **Merchant Password**

#### Option B : Vous n'avez pas encore de compte
1. Visitez https://maxicashapp.com
2. Cliquez sur **"Devenir Marchand"** ou contactez le support MaxiCash RDC
3. Fournissez les documents requis :
   - Registre de commerce d'UCOPPLUS
   - Pièce d'identité du représentant
   - Coordonnées bancaires
4. Attendez la validation (généralement 2-5 jours ouvrables)
5. Recevez vos identifiants par email

### Étape 2 : Configurer le fichier

1. **Ouvrir le fichier**
   ```
   site-de-don/prepare_payment.php
   ```

2. **Localiser les lignes 9-10**
   ```php
   define('MAXICASH_MERCHANT_ID', 'da32d20ab7ab4b05b6564927cdb16b1a');
   define('MAXICASH_MERCHANT_PASSWORD', '7b724536a2244d488235fc10921c434f');
   ```

3. **Remplacer par vos VRAIS identifiants**
   ```php
   define('MAXICASH_MERCHANT_ID', 'VOTRE_VRAI_MERCHANT_ID_ICI');
   define('MAXICASH_MERCHANT_PASSWORD', 'VOTRE_VRAI_PASSWORD_ICI');
   ```

4. **Sauvegarder le fichier**

### Étape 3 : Tester

1. Ouvrir : `http://localhost/faire%20un%20don/site-de-don/donation.html`
2. Remplir le formulaire de don
3. Cliquer sur **"Faire un Don"**
4. Vous devriez être redirigé vers MaxiCash (au lieu de voir l'erreur)

---

## 📋 EXEMPLE D'IDENTIFIANTS VALIDES

### Format attendu :

```php
// EXEMPLE (NE PAS COPIER - Utilisez les vôtres !)
define('MAXICASH_MERCHANT_ID', 'abc123def456ghi789jkl012');
define('MAXICASH_MERCHANT_PASSWORD', 'xyz789uvw456rst123opq012');
```

Les identifiants sont généralement des chaînes alphanumériques de 32 caractères.

---

## ⚠️ NOTES IMPORTANTES

### Sécurité
- **NE JAMAIS** partager vos identifiants publiquement
- **NE PAS** les publier sur GitHub ou des forums
- Gardez-les **confidentiels**

### Environnement de Test
MaxiCash peut fournir des identifiants de test (sandbox) pour :
- Tester l'intégration
- Simuler des paiements
- Vérifier le bon fonctionnement

Demandez des identifiants de **sandbox** avant d'utiliser les identifiants de **production**.

### URLs MaxiCash

#### Production (paiements réels)
```php
define('MAXICASH_API_URL', 'https://api.maxicashapp.com/PayEntryPost');
```

#### Sandbox (tests)
```php
define('MAXICASH_API_URL', 'https://sandbox.maxicashapp.com/PayEntryPost');
```

---

## 🔄 PROCESSUS COMPLET DE PAIEMENT

```
1. Donateur remplit le formulaire
   ↓
2. prepare_payment.php génère la transaction
   ↓
3. Redirection vers MaxiCash avec vos identifiants
   ↓
4. MaxiCash vérifie vos identifiants
   ├─ ✅ VALIDES → Interface de paiement
   └─ ❌ INVALIDES → "Merchant Not Found or Invalid Merchant!"
   ↓
5. Donateur paie avec Mobile Money
   ↓
6. MaxiCash envoie notification à payment_notify.php
   ↓
7. Redirection vers payment_success.php
```

---

## 📞 BESOIN D'AIDE ?

### Contact MaxiCash RDC
- **Email**: support@maxicashapp.com
- **Téléphone**: [À obtenir auprès de MaxiCash]
- **Site Web**: https://maxicashapp.com

### Questions fréquentes

**Q: Combien de temps pour obtenir un compte marchand ?**  
R: Généralement 2-5 jours ouvrables après soumission des documents.

**Q: Y a-t-il des frais ?**  
R: MaxiCash prélève une commission sur chaque transaction (à confirmer avec eux).

**Q: Puis-je utiliser des identifiants de test ?**  
R: Oui ! Demandez un compte sandbox pour tester sans faire de vrais paiements.

**Q: Les identifiants expirent-ils ?**  
R: Non, mais MaxiCash peut les révoquer si vous violez leurs conditions d'utilisation.

---

## ✅ CHECKLIST DE VÉRIFICATION

Avant de mettre le site en production :

- [ ] Compte marchand MaxiCash créé et validé
- [ ] Identifiants Merchant ID et Password reçus
- [ ] Identifiants configurés dans `prepare_payment.php`
- [ ] Test de paiement effectué avec succès
- [ ] URL de production MaxiCash configurée (pas sandbox)
- [ ] Notifications de paiement fonctionnent
- [ ] Reçus de don générés correctement

---

## 🎯 APRÈS LA CONFIGURATION

Une fois les identifiants configurés :

1. **Testez plusieurs fois** le processus de don
2. **Vérifiez les emails** de confirmation
3. **Assurez-vous** que les montants sont corrects
4. **Documentez** le processus pour votre équipe
5. **Formez** les personnes qui géreront les dons

---

*Une fois cette configuration effectuée, votre site sera pleinement opérationnel pour recevoir des dons via MaxiCash !* 🎗️
