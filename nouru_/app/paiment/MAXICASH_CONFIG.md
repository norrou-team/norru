# Configuration MaxiCash - Site de Don DonCoeur

## Options de Paiement MaxiCash

Le site accepte maintenant UNIQUEMENT les paiements via MaxiCash avec trois options :

### 1. 💳 Wallet MaxiCash
- Paiement direct depuis le portefeuille électronique
- Champs requis :
  - Numéro de téléphone Wallet
  - Code PIN (4 chiffres)
- Traitement instantané (5-10 minutes)

### 2. 🎟️ Voucher MaxiCash
- Utilisation d'un code voucher pré-acheté
- Champs requis :
  - Code voucher (16 chiffres)
  - Code PIN du voucher
- Traitement sous 24h

### 3. 🏦 Passerelle MaxiCash
- Paiement dans un point physique MaxiCash
- Champs requis :
  - Numéro de téléphone
  - Point MaxiCash de paiement
- Traitement sous 24-48h après paiement en point de vente

## Points MaxiCash Disponibles

- Kinshasa - Gombe
- Kinshasa - Limete
- Kinshasa - Matonge
- Kinshasa - Kasa-Vubu
- Lubumbashi - Centre
- Lubumbashi - Katuba
- Lubumbashi - Kenya
- Goma - Centre
- Bukavu - Centre

## Fonctionnement

1. L'utilisateur remplit le formulaire de don
2. Choisit son option MaxiCash
3. Remplit les informations spécifiques
4. Reçoit un ID de transaction unique
5. Email de confirmation avec instructions détaillées

## Structure de la Base de Données

Voir `database_schema.sql` pour la structure complète incluant :
- Type MaxiCash (wallet/voucher/passerelle)
- Informations Wallet
- Informations Voucher
- Informations Passerelle

## Sécurité

- Tous les codes PIN sont nettoyés et validés
- Les numéros de voucher sont masqués dans les emails
- Validation stricte des formats de téléphone
- Protection contre les injections XSS

## Support

Pour toute question sur l'intégration MaxiCash :
- Email: contact@doncoeur.fr
- Téléphone: +33 1 23 45 67 89
