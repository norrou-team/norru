# NOURU - Checklist beta paiement / live / production

Date: 2026-06-22

## Déjà implémenté dans le code

- Réservation de stock atomique au moment de la création de commande.
- Décrémentation protégée en transaction avec verrouillage `FOR UPDATE`.
- Réservations de coupons avec restauration automatique.
- Restauration stock/coupon sur paiement échoué ou annulé.
- Restauration stock/coupon/commission sur expiration des commandes non payées.
- Finalisation idempotente des réservations au succès du paiement.
- Facture PDF serveur basique générée lors du paiement validé.
- Script cron pour nettoyer les commandes expirées.
- Script de validation production pour secrets/fichiers manquants.
- Script de test ciblé des garde-fous commerce.

## Commandes utiles

Depuis `C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\nouru_\app`

```bash
npm run test:commerce
npm run check:production
npm run orders:expire
```

## Manque encore avant beta réelle

### Paiement / production

- Clé Flutterwave réelle: `FLW_SECRET_KEY`
- Hash webhook Flutterwave réel: `FLW_SECRET_HASH`
- Base URL API HTTPS réelle: `EXPO_PUBLIC_API_BASE_URL`
- Base URL dev cohérente: `EXPO_PUBLIC_DEV_API_BASE_URL`
- Vérifier callbacks publics `NOURU_PAYMENT_PUBLIC_BASE` / `NOURU_PAYMENT_CALLBACK_BASE`

### LiveKit réel

- `LIVEKIT_WS_URL`
- `LIVEKIT_API_KEY`
- `LIVEKIT_API_SECRET`
- Test vendeur caméra/micro sur téléphone réel
- Test réception client du flux réel
- Test intervention vidéo client acceptée par vendeur
- Test reconnexion réseau faible / bascule Wi-Fi <-> 4G

### Mobile / store

- `google-services.json`
- `google-services-key.json`
- `GoogleService-Info.plist`
- `eas.json` iOS: remplacer `your-apple-id@example.com`, `YOUR_APP_STORE_CONNECT_APP_ID`, `YOUR_TEAM_ID`

### Tests terrain obligatoires

- Android téléphone 1: vendeur
- Android ou iPhone téléphone 2: client
- Paiement MaxiCash réel
- Paiement Flutterwave réel
- Push FCM Android
- Push APNs iOS
- Commande concurrente sur même produit
- Annulation pendant paiement
- Expiration automatique après délai

## Cron recommandé

Exécuter toutes les 5 minutes:

```bash
php C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\nouru_\app\scripts\cron-release-expired-orders.php
```

## Remarque importante

Le code backend est prêt pour la logique critique stock/coupon/commission. En revanche, les credentials réels, les certificats HTTPS, les fichiers Firebase/Apple et les tests sur deux vrais téléphones ne peuvent pas être fabriqués localement sans vos accès et vos appareils.
