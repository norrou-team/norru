# 5. Bugs & dettes techniques détectés

## 5.1 Écrans monolithiques (> 800 lignes)

| Fichier | Lignes | Action recommandée |
|---------|--------|--------------------|
| [HomeScreen.tsx](../src/screens/HomeScreen.tsx) | ~2500 | Extraire `HeroCarousel`, `CategoryGrid`, `NearbyStoresMap`, `FeedNotifications` |
| [VendorLiveScreen.tsx](../src/screens/VendorLiveScreen.tsx) | ~1500 | Séparer `BroadcastControls`, `ProductManager`, `LiveStats`, `ChatModeration` |
| [ProductDetailsScreen.tsx](../src/screens/ProductDetailsScreen.tsx) | ~1300 | Extraire `ProductGallery`, `ProductVariants`, `ReviewsSection`, `VendorBadge` |
| [DashboardScreen.tsx](../src/screens/DashboardScreen.tsx) | ~950 | Sortir `KpiCards`, `RevenueChart`, `QuickActionsFab` |
| [PublishProductScreen.tsx](../src/screens/PublishProductScreen.tsx) | ~900 | Séparer `MediaUploader`, `VariantEditor`, `CategoryPicker` |
| [StartLiveScreen.tsx](../src/screens/dashboard/StartLiveScreen.tsx) | ~900 | Diviser `NetworkProfilePicker`, `LiveProductPicker` |
| [StoresScreen.tsx](../src/screens/StoresScreen.tsx) | ~750 | Extraire `StoresFilters`, `StoresListItem` |
| [BoutiqueScreen.tsx](../src/screens/BoutiqueScreen.tsx) | ~600 | Composants stats + galerie produits |

**Impact :** maintenance difficile, bundle size, refactor risqué, pas testable unitairement.

## 5.2 API PHP monolithiques

- `api_php/api_vendor_admin_mobile.php` : ~51 Ko (livraison + marketing + promotions + policies mélangés)
- **Action :** découper par domaine — déjà entamé avec `api_vendor_delivery_mobile.php`. Faire pareil pour `api_vendor_marketing_mobile.php`, `api_vendor_loyalty_mobile.php`, `api_vendor_promo_mobile.php`.

## 5.3 Mock data actifs en production

| Fichier | Lignes | Description |
|---------|--------|-------------|
| [HomeScreen.tsx](../src/screens/HomeScreen.tsx#L290) | 290-326 | Mock notifications/messages avec clés `mock-n1`…`mock-n5` |
| [HomeScreen.tsx](../src/screens/HomeScreen.tsx#L2167) | 2167 | Commentaire « TODO : API PHP pour vraie description » |
| [BoutiqueScreen.tsx](../src/screens/BoutiqueScreen.tsx#L145) | 145 | Mock content boutique |
| [AdminDashboardScreen.tsx](../src/admin_nouru/AdminDashboardScreen.tsx#L212) | 212 | Mock chart points |

**Action :** brancher sur API réelle ou afficher skeleton vide tant qu'aucune donnée.

## 5.4 Configuration environnement fragile

- 3 fichiers .env (`.env`, `.env.example`, `.env.production.example`) sans schéma de validation
- URLs sensibles à l'émulateur (`10.0.2.2` Android, `localhost` iOS)
- Mélange XAMPP local / prod HTTPS pas clairement séparé
- **Action :**
  - Centraliser le schéma .env avec validation runtime (Zod)
  - Documenter le bootstrap dev dans le README
  - EAS Secrets pour la production
  - Vérifier que `EXPO_PUBLIC_*` ne contient aucun secret

## 5.5 Polling excessif

- Chat, notifications, métriques live, dashboard métriques : tous en polling
- Socket.IO server existe (`realtime/socket-server.js`) mais peu intégré
- **Impact :** consommation batterie, latence, charge serveur
- **Action :** migrer vers WebSocket persistent pour chat, notifications push in-app, live metrics, dashboard live

## 5.6 Upload images sans compression

- [PublishProductScreen.tsx](../src/screens/PublishProductScreen.tsx) `uploadOneMedia` / `uploadAll` envoient le fichier brut
- Pas de resize, pas de WebP
- **Impact :** énorme sur connexions 3G/EDGE en RDC (5-20 MB par photo)
- **Action :** `expo-image-manipulator` (resize 1600×1600 max + qualité 0.8) avant upload

## 5.7 Realtime Socket.IO partiel

- Serveur prêt mais clients peu câblés
- [src/realtime/socketClient.ts](../src/realtime/socketClient.ts) à enrichir
- **Action :** wrapper hook `useRealtime(channel, handlers)` + reconnexion auto + queue offline

## 5.8 Reset password stub

- Traduction `auth.resetTodo` = « Réinitialisation du mot de passe : à connecter »
- AuthScreen ne propose pas le flow complet
- **Action :** créer `ResetPasswordScreen` + endpoint backend + email transactionnel

## 5.9 Doublons de clés React (delivery)

- L'audit 2026-05-25 mentionne « risques clés React dupliquées quand id=0 » sur la gestion pays/villes
- **Status :** partiellement corrigé — vérifier toutes les `keyExtractor` du module delivery (et étendre à coupons, promos)

## 5.10 Session management vieillissant

- Backend PHP `$_SESSION` (cookie) + `X-Session-Id` côté mobile
- Pas de refresh token, pas de rotation
- **Action :** migration progressive vers JWT + refresh token, garder compat session pendant migration

## 5.11 TypeScript strict partiellement appliqué

- `tsconfig.json` strict mais hooks contiennent des `any`
- **Action :** activer `noImplicitAny` strict, lancer `npm run typecheck` et corriger lot par lot

## 5.12 Pas de Promise.all dans cascades

- ProductDetailsScreen charge `product → vendor → reviews` en série
- **Action :** paralléliser avec `Promise.all` quand requêtes indépendantes

## 5.13 Logs serveur exposés

- Fichiers `expo-web.err.log`, `expo-web.out.log` à la racine du dossier `app/`
- **Action :** ajouter au `.gitignore`, ne pas committer

## 5.14 Doublons de fichiers

- Racine projet contient `analyse-product.py` et `analyse-productààààààà.py`
- **Action :** supprimer le doublon avec caractères étranges
