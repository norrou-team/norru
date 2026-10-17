# Audit NOURU - 2026-05-25

## Etat actuel

- Application Expo React Native avec TypeScript strict, 70 fichiers TS/TSX et 28 ecrans.
- Backend PHP/MySQL deja riche, avec 39 endpoints PHP mobiles dans `api_php`.
- Modules actifs: auth, boutiques, produits, panier, dashboard vendeur, livraison, marketing, promotions, fidelite, notifications, chat, live commerce.
- Le projet conserve beaucoup de logique legacy depuis `boutique/admin_fin`, ce qui est utile pour la compatibilite mais cree des doublons.

## Points forts

- L'app a deja une base eCommerce avancee: boutiques, produits, dashboard, marketing, promotions, livraison et live.
- Le typecheck TypeScript est actif via `tsc --noEmit`.
- Les appels API passent par un client central `src/api/http.ts` avec timeout, fallback d'URL et session header.
- Le dashboard vendeur a deja des hooks de cache/polling comme `useVendorAdminSection`.
- Le live commerce moderne existe deja dans `api_php/api_live_commerce.php` avec tables dediees, viewers, reactions, commentaires, moderation et produits lies.

## Problemes critiques

- Plusieurs ecrans sont trop volumineux: `HomeScreen.tsx`, `BoutiqueScreen.tsx`, `ProductDetailsScreen.tsx`, `DashboardScreen.tsx`, `LiveScreen.tsx`.
- Certaines API PHP sont monolithiques: `api_vendor_admin_mobile.php` depasse 51 Ko et melange livraison, marketing, promotions, policies et helpers.
- L'auth reste basee sur session PHP mobile; il faut garder la compatibilite mais ajouter progressivement JWT/refresh token.
- Les URLs de dev/prod sont encore sensibles aux environnements Expo/XAMPP; il faut stabiliser `.env`, HTTPS production et tests Android reels.
- Le realtime est partiel: polling pour plusieurs zones, WebSocket/Socket.IO a structurer pour chat, notifications, live, analytics.
- Beaucoup de donnees dashboard restent agregees cote ecran; elles doivent migrer vers services/modules reutilisables.
- La strategie cache/offline existe partiellement mais n'est pas encore un systeme transversal.

## Corrections appliquees pendant cet audit

- Barre de navigation basse modernisee: glass premium, centre menu plus puissant, arriere-plan transparent, espacement plus propre.
- Livraison: ajout edition pays, suppression pays, activation/desactivation pays.
- Livraison: correction du flux pays -> ville pour eviter `city_required` quand le pays selectionne vient d'etre ajoute.
- Livraison: correction des risques de cles React dupliquees quand des ids valent `0`.
- API livraison: support dynamique d'un statut pays via colonne existante ou creation `is_active` si necessaire.
- Live vendeur: ajout d'un gestionnaire mobile des lives existants avec liste, edition, demarrage, fin, activation/desactivation et suppression.
- API live: ajout `include_inactive`, `set_active` et `delete_live`.
- Live variants: ajout gestion mobile prix live, stock live, variantes couleur/taille, activation variante et suppression produit du live.
- Livraison: creation d'un module `src/modules/vendor/delivery` et d'un point d'entree API dedie `api_vendor_delivery_mobile.php`.
- LiveKit: creation du module `src/modules/live` avec service token/room, hook `useLiveRoom`, composants chat/reactions/produits et player avec fallback Expo Go.
- Backend LiveKit: ajout de `livekit/token-service.php`, `room-service.php`, `webhook-handler.php` et generation JWT HS256 sans dependance Composer supplementaire.
- Realtime: ajout d'un serveur Socket.IO `realtime/socket-server.js` pour viewers, chat, reactions, clics produits, achats et stats instantanees.

## Roadmap production

1. Stabilisation
   - Finaliser `.env`, domaines HTTPS, Android reel, iOS reel, EAS credentials.
   - Ajouter tests API critiques: auth, dashboard vendeur, livraison, coupon, fidelite, live.
   - Ajouter un script `lint` et une verification PHP automatisee.

2. Architecture frontend
   - Creer `src/core`, `src/shared`, `src/modules`, `src/services`, `src/realtime`, `src/ai`.
   - Extraire les grands ecrans en sous-composants testables.
   - Centraliser design system: couleurs, spacing, typography, boutons, cards, skeletons.

3. Backend/API
   - Decouper les API PHP monolithiques par domaine.
   - Ajouter validation uniforme, erreurs JSON homogenes, rate limiting et permissions vendor/admin.
   - Preparer migrations SQL versionnees avec index.

4. Realtime
   - Introduire Socket.IO/Node comme passerelle temps reel sans casser PHP.
   - Brancher chat, notifications, viewers live, reactions, stats et moderation.
   - Garder polling comme fallback faible connexion.

5. Performance Afrique/RDC
   - Image compression, cache agressif, mode low-data, pagination partout.
   - Lazy loading des videos/live, prefetch intelligent, reduction memoire Android.
   - Offline partiel pour catalogue, dashboard vendeur et commandes recentes.

6. IA et marketing
   - Recommandations hybrides: contenu, comportement, geo, tendances.
   - IA vendeur: descriptions, hashtags, prix, promotions et campagnes.
   - Segmentation marketing et relances panier/push automatisees.

## Prochaine tranche conseillee

La prochaine tranche doit etre courte et sure:

1. Ajouter tests manuels documentes Android Expo Go.
2. Extraire progressivement les composants internes de `DeliveryScreen` vers `src/modules/vendor/delivery/components`.
3. Extraire les composants internes de `StartLiveScreen` vers `src/modules/vendor/live`.
4. Installer le SDK LiveKit React Native dans un development build Expo, puis remplacer le fallback `expo-av` par la room native.
5. Ajouter migrations SQL versionnees pour `nouru_live_product_variants`, `nouru_livekit_events` et les tables livraison.
