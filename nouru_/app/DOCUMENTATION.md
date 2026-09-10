# Documentation NOURU

Date de reference: 4 juin 2026  
Application: `nouru_/app`

NOURU est une application eCommerce/social commerce mobile et web construite avec React Native Expo, TypeScript, PHP/MySQL, Socket.IO, LiveKit et services IA Python.

La documentation complete de l'etat actuel est disponible ici:

- [Audit complet production 2026-06-04](audit/12-audit-complet-production-2026-06-04.md)
- [Index des audits](audit/README.md)

## Etat actuel

L'application est une beta avancee estimee a environ 70% - 75% fonctionnelle.

Modules deja presents:

- Auth client/fournisseur/admin.
- Connexion e-mail, inscription, reset password, OTP telephone, social login prepare.
- Dashboard fournisseur.
- Produits, boutiques, panier, commandes.
- Livraison, coupons, fidelite, marketing, abonnes, reseaux sociaux.
- Live commerce client/fournisseur.
- LiveKit pour video/audio live.
- Socket.IO pour evenements live.
- Notifications push Expo.
- Recherche IA et microservice Python.
- Theme dark/light et internationalisation.

## Points critiques restants

Pour arriver a 100% production-ready:

1. Installer les dependances OAuth/biometrie manquantes apres liberation d'espace disque.
2. Configurer `.env` avec vrais secrets et IDs Google/Facebook/LiveKit/SMS/e-mail.
3. Generer un dev build EAS pour tester LiveKit/WebRTC hors Expo Go.
4. Brancher un paiement reel avec webhook securise.
5. Finaliser facture, livraison, retours/remboursements et historique complet.
6. Remplacer les derniers mocks par API/cache.
7. Persister/scaler Socket.IO avec Redis.
8. Durcir CORS, JWT/session, rate limiting, uploads et permissions.
9. Ajouter tests automatises et tests Android/iOS reels.
10. Completer credentials EAS, push production, privacy policy et release store.

## Validations recentes

- `npm run typecheck`: OK.
- `php -l` sur endpoints PHP audites: OK.
- `app.json` et `package.json`: JSON valide.

## Commandes utiles

```powershell
cd C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\nouru_\app
npm run typecheck
npm start
npm run realtime
```

Apres liberation d'espace disque:

```powershell
npx expo install expo-auth-session expo-web-browser expo-crypto expo-local-authentication
```

Pour le live video reel:

```powershell
npm run prebuild
npm run android
```

Expo Go ne suffit pas pour WebRTC natif LiveKit. Il faut un dev build ou une build production.

