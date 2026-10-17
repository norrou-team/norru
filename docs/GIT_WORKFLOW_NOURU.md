# NOURU - Organisation Git recommandee

Le dossier courant n est pas reconnu comme depot Git par `git status`. Ne pas initialiser ou reinitialiser sans validation du proprietaire du projet.

## Branche conseillee
- `main`: version stable.
- `develop`: integration.
- `feature/store-pickup`: retrait boutique.
- `feature/offline-low-data`: queue offline et low-data.
- `feature/i18n-full`: remplacement des textes restants par `useI18n`.

## Avant commit
1. `npm run typecheck`
2. `npm run test:e2e-commerce`
3. `php -l api_php/api_mobile_orders.php`
4. `php -l api_php/api_store_pickup.php`
5. `npm run db:store-pickup` sur base locale puis verifier migration en staging.

## Secrets
Ne jamais committer:
- `.env` reel
- credentials Google/Firebase/Apple/MaxiCash/Flutterwave
- fichiers APNs/FCM
- caches IA, exports, logs, factures generees

## Message de commit type
`feat(checkout): add secure store pickup with qr validation`