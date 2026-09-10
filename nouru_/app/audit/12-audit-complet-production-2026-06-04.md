# Audit complet NOURU - etat production

Date: 4 juin 2026  
Projet audite: `C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\nouru_\app`  
Objectif: savoir ce qui est fait, ce qui manque et l'ordre de travail pour rendre l'application 100% fonctionnelle.

---

## 1. Synthese executive

NOURU est deja une application mobile avancee, pas une simple vitrine. Le projet contient une base React Native Expo, un backend PHP/MySQL, un module realtime Socket.IO, une couche LiveKit pour le live video, un dashboard fournisseur, une API mobile pour commandes/auth/live/marketing et un microservice IA Python.

L'etat actuel est proche d'un produit beta avance: beaucoup de flux existent et sont dynamiques, mais il manque encore la validation production, le paiement reel, la securisation stricte de toutes les APIs, la release EAS configuree avec vrais credentials, les tests automatises et la finalisation des integrations live/social/notifications.

Estimation globale actuelle: 70% a 75% fonctionnel.

Le projet peut devenir production-ready, mais il faut maintenant stabiliser au lieu d'ajouter trop vite: fermer les flux critiques, tester sur vrais telephones, brancher les services externes et documenter les migrations.

---

## 2. Verification technique effectuee

### Resultats

| Controle | Resultat | Commentaire |
|---|---:|---|
| TypeScript `npm run typecheck` | OK | `tsc --noEmit` passe sans erreur. |
| JSON `app.json` / `package.json` | OK | Parsing JSON valide. |
| PHP lint endpoints principaux | OK | Les fichiers PHP audites passent `php -l`. |
| Git repository | Non disponible | Le dossier courant n'est pas detecte comme depot Git. |
| OAuth deps dans `node_modules` | Manquant | `expo-auth-session`, `expo-web-browser`, `expo-crypto`, `expo-local-authentication` sont dans `package.json` mais absents de `node_modules`. |
| Package lock OAuth | Manquant | `package-lock.json` ne contient pas encore ces dependances. |

### Point bloquant environnement

L'installation des dependances OAuth/biometrie a echoue auparavant avec `ENOSPC: no space left on device`. Tant que l'espace disque n'est pas libere puis l'installation relancee, Google/Facebook/biometrie ne pourront pas fonctionner pleinement en local.

Commande a relancer apres liberation disque:

```powershell
cd C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\nouru_\app
npx expo install expo-auth-session expo-web-browser expo-crypto expo-local-authentication
```

---

## 3. Architecture actuelle

### Stack

| Couche | Technologie | Etat |
|---|---|---|
| Mobile/Web | React Native Expo SDK 54, TypeScript | Stable au typage |
| UI | React Native, Expo LinearGradient, Blur, Ionicons | Premium, mais certains ecrans restent monolithiques |
| Auth/session | PHP session + SecureStore + JWT mobile | Fonctionnel, securite a renforcer |
| Backend | PHP 8 + PDO MySQL | Beaucoup d'endpoints mobiles existants |
| Realtime events | Node.js Socket.IO | Fonctionnel mais encore in-memory |
| Live video/audio | LiveKit WebRTC | Structure presente, besoin dev build + config serveur |
| IA | Python FastAPI + embeddings | Prepare, usage produit a finaliser |
| Build | EAS | Configure, credentials placeholders |

### Dossiers importants

| Dossier | Role |
|---|---|
| `src/screens/` | Ecrans principaux client/fournisseur/admin |
| `src/screens/dashboard/` | Dashboard fournisseur |
| `src/modules/live/` | Module live modernise: LiveKit, chat, overlays |
| `src/modules/vendor/delivery/` | Debut de modularisation livraison |
| `src/api/` | Clients API TypeScript |
| `src/api/endpoints/` | Registre des endpoints |
| `src/auth/` | AuthContext + OAuth client |
| `api_php/` | APIs mobiles PHP |
| `realtime/` | Socket.IO server |
| `..\..\..\livekit\` relatif au projet racine | Services PHP LiveKit |
| `ai_services/` | Microservice IA Python |

### Points forts d'architecture

- Registre d'endpoints centralise dans `src/api/endpoints`.
- Wrapper HTTP avec timeout et candidats d'URL API dans `src/api/http.ts`.
- Detection automatique IP Metro/API en developpement via `src/config/api.ts` et `scripts/start-expo-auto-ip.js`.
- Contextes propres pour auth, panier, favoris, theme, langue, devise.
- Separation progressive en modules (`src/modules/live`, `src/modules/vendor/delivery`).
- APIs PHP mobiles plus modernes pour auth, live, dashboard vendeur, coupons, fidelite, marketing.

### Dette d'architecture

- Plusieurs ecrans sont encore tres gros: `LiveScreen.tsx`, `VendorLiveScreen.tsx`, `HomeScreen.tsx`, `AuthScreenVisual.tsx`.
- Le backend est hybride: endpoints modernes + anciens endpoints legacy hors registre.
- Certaines APIs utilisent `Access-Control-Allow-Origin: *`.
- Socket.IO garde les stats en memoire: perte des stats au restart et scaling limite sans Redis adapter.
- Le JWT est genere mais pas encore impose partout comme mecanisme principal d'autorisation.

---

## 4. Etat par module

### 4.1 Authentification

Fait:

- Connexion e-mail/mot de passe via `api_mobile_auth.php`.
- Inscription client/fournisseur.
- Creation automatique de boutique fournisseur.
- Reset password par token.
- Social login Google/Facebook cote app via `src/auth/oauthClient.ts`.
- OTP telephone cote API.
- Association des methodes d'auth dans `nouru_auth_identities`.
- JWT mobile genere.
- Session stockee dans `expo-secure-store`.
- Validation/refresh session au demarrage.
- Historique de connexion `nouru_login_history`.
- Biometrie prevue via `expo-local-authentication`.
- Verification e-mail via endpoints `request_email_verification` / `confirm_email_verification`.

Manque pour 100%:

- Installer reellement les dependances OAuth/biometrie dans `node_modules`.
- Remplir `.env`: Google client IDs, Facebook App ID, `NOURU_JWT_SECRET`, webhook SMS, webhook e-mail.
- Configurer OAuth Google Cloud + Meta avec redirect URI `nouru://`.
- Brancher l'envoi e-mail/SMS production.
- Imposer JWT ou session stricte sur toutes les APIs sensibles.
- Ajouter revocation de sessions et liste des appareils connectes visible dans l'UI.
- Ajouter Apple Sign-In si iOS App Store est vise.

Risque:

- Le secret JWT a un fallback local. En production, `NOURU_JWT_SECRET` doit etre obligatoire.

### 4.2 Accueil, catalogue, boutiques

Fait:

- Accueil dynamique via `api_home_mobile.php`.
- Listing boutiques via `api_boutiques_mobile.php`.
- Detail boutique via `api_boutique_detail.php`.
- Produits, categories, wishlist, panier.
- Images locales et URL resolues.
- Recherche et categories presentes.
- Follow boutique via `api_follow_boutique.php`.

Manque pour 100%:

- Supprimer les derniers blocs mock dans `HomeScreen.tsx`.
- Brancher les notifications home vers endpoints reels existants ou unifier avec `useRealtimeInbox`.
- Ajouter pagination/infinite scroll robuste partout.
- Ajouter cache offline produits/boutiques.
- Ajouter tests sur resolution d'images et navigation produit/boutique.

### 4.3 Panier, commande, paiement

Fait:

- Lecture panier via `ajax_cart_list.php`.
- Ajout/retrait/quantite via endpoints panier legacy.
- Creation commande mobile via `api_mobile_orders.php`.
- Verification stock avant commande.
- Decrementation stock `tbl_product.p_qty`.
- Creation lignes `tbl_order`, `tbl_payment`, `tbl_payment_boutique`.
- Historique commandes client/fournisseur.
- Mise a jour statuts fournisseur/admin.

Manque pour 100%:

- Paiement reel: Mobile Money RDC, Flutterwave, Stripe, PayPal ou autre gateway.
- Webhook paiement avec verification signature.
- Facture PDF/HTML numerotee.
- Adresse livraison complete avec frais dynamiques depuis module livraison.
- Gestion annulation, retour, remboursement.
- Verrouillage transactionnel plus strict sur le stock: `SELECT ... FOR UPDATE`.
- Gestion panier multi-boutiques avec frais par boutique.
- Notification client/fournisseur apres commande.

Risque:

- Aujourd'hui la commande peut etre creee avec statut `En attente`, mais aucun paiement externe ne confirme l'argent.

### 4.4 Dashboard fournisseur

Fait:

- Dashboard principal avec KPIs.
- Commandes fournisseur.
- Produits fournisseur.
- Publication produit avec upload.
- Livraison: pays/villes/communes/frais/politiques.
- Promotions/coupons.
- Fidelite.
- Marketing: abonnes, messages, reseaux sociaux, sliders/bannieres.
- Configuration et support.
- Live studio fournisseur.

Manque pour 100%:

- Decouper tous les sous-modules comme `src/modules/vendor/delivery`.
- Export PDF/Excel commandes/rapports.
- Permissions fines fournisseur/admin sur chaque action.
- Analytics reels: ventes, conversion, panier moyen, marge, source trafic.
- Audit log des modifications vendeur.
- Tests d'ecriture API sur livraison/coupon/fidelite/marketing.

### 4.5 Coupons et fidelite

Fait:

- API coupon specialisee `api_vendor_coupon_mobile.php`.
- API fidelite `api_vendor_loyalty_mobile.php`.
- UI dashboard promotions.
- Champs principaux: code, type reduction, valeur, dates, limites, cible, produits.
- Activation/desactivation/suppression.

Manque pour 100%:

- Application automatique des coupons dans panier/commande.
- Validation anti-fraude lors de checkout.
- Historique d'utilisation par client.
- Coupon live rattache a un produit pendant le live.
- Conversion points fidelite vers reduction.
- Expiration des points et historique client visible.

### 4.6 Marketing, abonnes, reseaux sociaux

Fait:

- API marketing mobile `api_vendor_marketing_mobile.php`.
- Recuperation abonnes/followers.
- Suppression follower.
- Envoi message follower.
- Reseaux sociaux boutique: Facebook, Instagram, WhatsApp, YouTube et extensions.
- Sliders/bannieres marketing.

Manque pour 100%:

- WebSocket pour messages marketing temps reel.
- Segmentation intelligente.
- Campagnes planifiees.
- Historique d'envoi complet.
- Push campaign.
- Analytics clics reseaux sociaux.
- Validation plus stricte des URLs et tracking UTM.

### 4.7 Chat et notifications

Fait:

- Conversations list/thread/send.
- Upload media conversation.
- Archivage conversation.
- Notification screen.
- Push token Expo via `api_save_push_token.php`.
- `useRealtimeInbox` existe pour polling/refresh.

Manque pour 100%:

- Remplacer polling chat par WebSocket persistant.
- Deep links push: ouvrir directement conversation/commande/live.
- Badges iOS/Android en production.
- Permissions push production testees sur devices reels.
- Marquage lu/non lu synchronise server-side partout.
- Moderation et anti-spam.

### 4.8 Live commerce

Fait:

- API live complete `api_live_commerce.php`.
- Tables/schema live via `nouru_live_commerce_schema.sql` et bootstrap.
- Creation live, produits lies, variants live, prix/stock live.
- Start/end live.
- Stats: viewers, likes, comments, shares, cart, purchases, follows.
- Chat live, reactions, pin product, track events.
- Achat produit live.
- Intervention video: demande, attente, acceptation, refus.
- Replay/clips/flash drops/effects/AI moderation en endpoints.
- Front client `LiveScreen.tsx`.
- Front fournisseur `VendorLiveScreen.tsx`.
- Module LiveKit `src/modules/live`.
- Services PHP LiveKit: `livekit/token-service.php`, `room-service.php`, `webhook-handler.php`.
- Socket.IO live events dans `realtime/socket-server.js`.

Manque pour 100%:

- Vraie diffusion video testee en dev build EAS. Expo Go ne contient pas WebRTC natif.
- Configurer `LIVEKIT_WS_URL`, `LIVEKIT_API_KEY`, `LIVEKIT_API_SECRET`.
- Installer/valider `@livekit/react-native` dans un dev build natif.
- Brancher acceptation intervention vers publication video LiveKit split-screen testee.
- Persister les stats Socket.IO en base ou Redis.
- Ajouter Redis adapter Socket.IO pour scaling multi-serveurs.
- Mettre en place egress/recording LiveKit pour replay automatique.
- Moderation IA en temps reel dans chat.
- Tests sur stock live, variant, coupon live, achat live.

Important:

- Le message "Expo Go ne contient pas WebRTC natif" est normal techniquement. Le live reel video/audio necessite un dev build ou build production.

### 4.9 IA

Fait:

- `ai_services/` avec FastAPI, worker, embeddings, metadata, recherche.
- Tables SQL IA.
- Proxy PHP `api_ai_search.php`.
- Client TS `src/api/aiSearch.ts`.
- Hook publication produit vers IA.

Manque pour 100%:

- Installer l'environnement Python en production.
- Importer `ai_services/schema.sql`.
- Lancer worker + API en service Windows/Linux.
- Renseigner token API IA.
- Utiliser recherche IA dans l'accueil/recherche/produits similaires.
- Ajouter ranking hybride: similarite + popularite + stock + proximite + prix.
- Monitoring du worker et retries visibles.

### 4.10 Admin

Fait:

- `src/admin_nouru/AdminDashboardScreen.tsx` existe.
- Role admin gere dans navigation.
- Certains endpoints autorisent admin.

Manque pour 100%:

- CRUD admin complet: boutiques, utilisateurs, produits, categories, commandes, litiges, KYC.
- Gestion permissions.
- Logs admin.
- Moderation contenu.
- Dashboard securite.

### 4.11 Internationalisation et UX

Fait:

- Context langue.
- Traductions multi-langues.
- Theme dark/light.
- UI premium sur beaucoup d'ecrans.
- Navigation flottante moderne.

Manque pour 100%:

- Nettoyer les textes encodes incorrectement visibles dans certains fichiers (`RÃ©...`, etc.).
- Couverture complete des traductions.
- Accessibilite: labels, tailles, contrastes, focus web.
- Tests responsive web/mobile.
- Reduire les gros composants pour ameliorer maintenance/performance.

---

## 5. Securite

### Fait

- PDO utilise sur les APIs modernes.
- Sessions PHP recuperees via `X-Session-Id`.
- JWT mobile genere.
- Auth identities pour eviter les doublons.
- SecureStore cote mobile.
- Verification OAuth serveur si token fourni.
- Permissions proprietaire sur plusieurs endpoints fournisseur/live.

### Manque critique

- CORS strict par domaine en production au lieu de `*`.
- JWT obligatoire ou session stricte sur toutes les APIs sensibles.
- Rate limiting login/OTP/reset/chat/live.
- Logs securite centralises.
- Protection upload: mime sniffing, taille max, extension, scan malware, stockage hors webroot si possible.
- Rotation/expiration session.
- CSRF pour endpoints web legacy si reutilises.
- Masquage des erreurs SQL/detail en production.
- Politique de confidentialite et conditions.

### Variables production indispensables

```env
EXPO_PUBLIC_API_BASE_URL=https://votre-domaine-api
EXPO_PUBLIC_LIVEKIT_URL=wss://votre-livekit
LIVEKIT_WS_URL=wss://votre-livekit
LIVEKIT_API_KEY=...
LIVEKIT_API_SECRET=...
NOURU_JWT_SECRET=secret-long-aleatoire
NOURU_SMS_WEBHOOK_URL=https://...
NOURU_EMAIL_WEBHOOK_URL=https://...
EXPO_PUBLIC_GOOGLE_ANDROID_CLIENT_ID=...
EXPO_PUBLIC_GOOGLE_IOS_CLIENT_ID=...
EXPO_PUBLIC_GOOGLE_WEB_CLIENT_ID=...
EXPO_PUBLIC_FACEBOOK_CLIENT_ID=...
```

Note: `NOURU_EMAIL_WEBHOOK_URL` est utilise par l'API auth mais doit encore etre ajoute dans `.env.example`.

---

## 6. Performance Afrique/RDC

Fait:

- Timeouts courts dans `api/http.ts`.
- Fallback de base API.
- Mode low bandwidth prevu pour LiveKit.
- Images locales et URLs resolues.
- Certaines listes paginees.

Manque:

- Compression images upload avant envoi.
- Cache offline produits/boutiques/home.
- Skeletons uniformes partout.
- Pagination/infinite scroll systematique.
- Memoization et decoupage des gros ecrans.
- CDN images.
- Prechargement intelligent faible data.
- Monitoring FPS/temps de chargement sur Android bas de gamme.

---

## 7. Release Android/iOS/Web

Fait:

- `eas.json` existe.
- App config `app.json` existe.
- Bundle IDs Android/iOS definis.
- Permissions camera/micro/biometrie.
- Plugins Expo configures.

Manque critique:

- `google-services-key.json` reel.
- Apple ID, ASC App ID, Team ID reels dans `eas.json`.
- Firebase/FCM si push production Android.
- Apple Push Notification key.
- Icones/splash verifies sur Android/iOS.
- Politique confidentialite.
- Conditions d'utilisation.
- Tests device Android/iOS.
- Build dev LiveKit pour WebRTC.
- Build preview interne.
- Build production store.

---

## 8. Tests manquants

Actuellement, il n'y a pas de vraie suite de tests visible dans `package.json`.

Tests a ajouter:

- Unit: utils, formatage prix, resolution image, config API.
- Hooks: auth, panier, live room, delivery.
- API contract: endpoints PHP attendus par TypeScript.
- Integration: inscription, login, panier, commande, live.
- E2E mobile: Detox ou Maestro.
- E2E web: Playwright.
- PHP: lint + tests actions critiques.
- Charge: Socket.IO live + viewers.
- Device reel: Android faible puissance + iPhone.

---

## 9. Priorites pour atteindre 100%

### P0 - Bloquants production

1. Liberer espace disque et installer les dependances OAuth/biometrie.
2. Configurer `.env` production complet.
3. Tester `npm start` + scan QR sur telephone.
4. Generer dev build EAS pour LiveKit/WebRTC.
5. Brancher paiement reel + webhook.
6. Durcir auth/session/JWT sur APIs sensibles.
7. Ajouter CORS production strict.
8. Tester commande complete: panier -> paiement -> stock -> facture -> historique.

### P1 - Fonctionnel complet

1. Finaliser live video reel client/fournisseur/intervention.
2. Persister/scaler Socket.IO avec Redis.
3. Appliquer coupons/fidelite dans checkout.
4. Notifications push avec deep links.
5. Retours/remboursements/litiges.
6. Admin complet.
7. IA recherche/recommandations visible dans UI.
8. Offline/cache faible connexion.

### P2 - Qualite premium

1. Decouper gros ecrans en composants/modules.
2. Nettoyer encodage textes.
3. Ajouter accessibilite.
4. Ajouter analytics avancees.
5. Ajouter exports PDF/Excel.
6. Ajouter monitoring/crash reporting.
7. Optimiser images/CDN.

---

## 10. Roadmap conseillee

### Semaine 1: Stabilisation technique

- Installer dependances manquantes.
- Nettoyer `.env.example`.
- Verifier API base URL auto.
- Ajouter tests smoke.
- Corriger CORS/secrets.
- Lancer dev build EAS Android.

### Semaine 2: Auth + paiement + commande

- OAuth Google/Facebook complet.
- OTP SMS/e-mail production.
- Paiement Mobile Money/Flutterwave/Stripe.
- Factures.
- Historique commande client/fournisseur.
- Notifications commande.

### Semaine 3: Live commerce reel

- LiveKit en dev build.
- Camera fournisseur vers client.
- Intervention client split-screen.
- Replay LiveKit egress.
- Coupon/flash drop live.
- Redis Socket.IO.

### Semaine 4: Dashboard + marketing

- Coupons appliques au checkout.
- Fidelite client.
- Campagnes marketing.
- Abonnes/message temps reel.
- Analytics vendeur.
- Exports.

### Semaine 5: IA + performance

- Worker IA en service.
- Recherche IA dans UI.
- Produits similaires.
- Compression images.
- Cache offline.
- Tests Android faible connexion.

### Semaine 6: Release

- EAS credentials.
- Push production.
- Privacy/terms.
- QA Android/iOS/Web.
- Build preview.
- Build store.

---

## 11. Definition de "100% fonctionnel"

L'app sera consideree 100% fonctionnelle quand ces criteres seront vrais:

- Un client peut creer un compte, verifier e-mail/SMS, se connecter Google/Facebook/telephone/e-mail.
- Un fournisseur peut creer sa boutique, publier produits, gerer livraison, coupons, fidelite, abonnes, reseaux, commandes.
- Un client peut parcourir, chercher, suivre, aimer, ajouter au panier, payer et recevoir une facture.
- Le stock est decremente correctement, avec rollback si paiement echoue.
- Les commandes apparaissent dans l'historique client et dashboard fournisseur.
- Les notifications push ouvrent directement la bonne page.
- Le live video reel fonctionne sur Android/iOS avec LiveKit dev/prod build.
- Le client voit la vraie video du fournisseur, peut commenter, reagir, acheter et demander une intervention.
- Le fournisseur accepte/refuse/met en attente les interventions et voit stats/ventes en temps reel.
- Le chat et les stats live sont temps reel et scalables.
- Les APIs sensibles refusent les acces non autorises.
- Les uploads sont proteges.
- Les tests critiques passent.
- Une build EAS preview et production peut etre generee.

---

## 12. Verdict

NOURU a une base solide et ambitieuse. Les modules les plus difficiles sont deja amorces: live commerce, dashboard fournisseur, auth avancee, IA, commandes, marketing. Le risque principal n'est plus le manque d'idees ou de code, mais la stabilisation production: services externes, vrais devices, securite, paiements, tests, release.

Prochaine tranche recommandee:

1. Finaliser l'environnement: espace disque, dependances, `.env`.
2. Faire passer un parcours client complet: login -> panier -> commande -> paiement test -> historique.
3. Faire passer un parcours fournisseur complet: login -> boutique -> produit -> live -> commande.
4. Ensuite seulement scaler live/realtime/IA.

