# AUDIT COMPLET DE L'APPLICATION NOURU - VERSION BETA ET PREPARATION AU DEPLOIEMENT

Date d'audit: 15 juillet 2026  
Projet audite: `C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\nouru_\app`  
Stack observee: React Native Expo TypeScript, PHP 8/MySQL, Socket.IO Node, Python IA, LiveKit, MaxiCash/Flutterwave, EAS.

## 1. Tableau De Bord Executif

| Indicateur | Evaluation |
|---|---:|
| Score global reel | 61 / 100 |
| Avancement global estime | 61% |
| Reste a faire estime | 39% |
| Maturite technique | Alpha avancee / pre-beta non stabilisee |
| Pret pour Alpha interne | Oui, avec environnement local controle |
| Pret pour Beta publique | Non |
| Pret pour Production | Non |
| TypeScript | OK, `tsc --noEmit` passe |
| Backend production check | KO, 14 points bloquants |
| E2E panier -> paiement | KO, `payment_id` absent apres creation commande |
| Tests automatises complets | Non |
| Secrets et credentials production | Incomplets |
| Release stores | Non prete |

Conclusion courte: NOURU a une base fonctionnelle large et ambitieuse. Le frontend contient 60 fichiers TSX et 44 fichiers TS; le backend local contient 66 endpoints PHP, des migrations, un moteur de recommandation, un module paiement, un module live et un module chat. La plateforme n'est toutefois pas encore beta-ready car les services externes reels, la stabilite checkout/paiement, la couverture de tests, la migration DDL runtime, LiveKit production, Firebase/APNs et EAS Store sont incomplets.

## 2. Preuves Techniques Collectees

Commandes executees:

| Verification | Resultat | Impact |
|---|---|---|
| `node_modules\.bin\tsc.cmd --noEmit --pretty false` | OK | Le typage compile actuellement. |
| `php scripts\validate-production-stack.php` | KO, 14 echecs | Production non prete. |
| `php scripts\test-order-guardrails.php` | KO connexion DB refusee | Les tests PHP dependent d'une DB locale active. |
| `node scripts\e2e-product-cart-payment.js` | KO, `payment_id absent apres creation commande` | Checkout/paiement pas validable en E2E. |

Inventaire observe:

| Element | Volume |
|---|---:|
| Ecrans TSX dans `src` | 60 |
| Fichiers TypeScript dans `src` | 44 |
| Endpoints/fichiers PHP dans `api_php` | 66 |
| Scripts PHP/JS dans `scripts` | 17 |
| Ecrans principaux dans `src/screens` | 22 |
| Migrations SQL dans `api_php/migrations` | 4 |

Points bloquants detectes par `validate-production-stack.php`:

| Point | Etat |
|---|---|
| `FLW_SECRET_KEY` | Manquant |
| `FLW_SECRET_HASH` | Manquant |
| `LIVEKIT_WS_URL` | Manquant |
| `LIVEKIT_API_KEY` | Manquant |
| `LIVEKIT_API_SECRET` | Manquant |
| `EXPO_PUBLIC_API_BASE_URL` | Manquant |
| `EXPO_PUBLIC_DEV_API_BASE_URL` | Manquant |
| `google-services.json` | Absent |
| `google-services-key.json` | Absent |
| `GoogleService-Info.plist` | Absent |
| EAS submit iOS | Placeholders |
| HTTPS API base URL | Non configuree |
| DDL runtime a migrer | 10 fichiers |
| Sentry DSN | Absent |

## 3. Etat General Du Projet

NOURU est dans un etat "Alpha avancee": beaucoup de modules existent, plusieurs flux sont branches, l'UX est riche, mais l'ensemble manque encore de garanties commerciales et operationnelles pour une beta ouverte.

Evaluation:

| Niveau | Pret ? | Commentaire |
|---|---|---|
| Prototype | Oui | Les grandes surfaces fonctionnelles existent. |
| Alpha interne | Oui | Testable localement avec XAMPP/Metro/Node/Python. |
| Beta fermee | Pas encore | Checkout, paiement, push, live et credentials doivent etre stabilises. |
| Beta publique | Non | Risques paiement, stock, notifications, monitoring, legal. |
| Production | Non | Pas de CI/CD, pas de credentials stores, pas de serveur LiveKit/HTTPS final verifies. |

Score par domaine:

```mermaid
pie title Repartition De Maturite NOURU
  "Fonctionnel utilisable" : 61
  "A terminer" : 24
  "Risque production" : 15
```

## 4. Audit Des Fonctionnalites

| Fonctionnalite | Statut | Progression | Qualite | Priorite | Observation basee sur le code |
|---|---:|---:|---:|---:|---|
| Authentification email/mot de passe | 🟡 | 75% | Moyenne+ | P0 | `api_mobile_auth.php`, `AuthContext.tsx`, OTP, sessions et JWT existent. Reste OAuth prod, replay 401 global et durcissement. |
| Creation compte client | 🟡 | 80% | Moyenne+ | P0 | Formulaires riches, activation email. A tester bout en bout avec SMTP/prod. |
| Creation compte fournisseur | 🟡 | 75% | Moyenne | P0 | Creation boutique integree mais KYC/validation pas completement productise. |
| OTP email/SMS | 🟡 | 70% | Moyenne | P0 | Tables et endpoints existent. SMS reel non prouve. |
| Google OAuth | 🟡 | 65% | Moyenne | P0 | Code OAuth PHP present, mais URLs de callback/local et credentials restent fragiles. |
| Facebook/Apple OAuth | 🔴 | 20% | Faible | P1 | Architecture extensible, pas de configuration reelle observee. |
| Profil client | 🟡 | 75% | Moyenne+ | P1 | `PremiumClientProfile.tsx`, `ajax_get_profile.php`, photo, adresse, securite; erreurs serveur/fallbacks encore visibles. |
| Profil fournisseur | 🟡 | 70% | Moyenne | P1 | Donnees boutique, stats, configuration; certains blocs encore statiques ou caches. |
| Gestion boutiques | 🟡 | 78% | Moyenne+ | P1 | `StoresScreen`, `BoutiqueScreen`, APIs boutiques. Fallbacks et URLs locales dans donnees historiques. |
| Catalogue produits | 🟢 | 83% | Bonne | P1 | Listing/detail/categories bien avances. Cache/offline et normalisation devise/images restent a renforcer. |
| Publication produit | 🟡 | 72% | Moyenne+ | P1 | Upload, IA image, variantes generees. Depend de Python IA et chemins media propres. |
| Variantes produits | 🟡 | 65% | Moyenne | P1 | Champs et live variants presents, ergonomie et persistance a finaliser. |
| Categories | 🟡 | 75% | Moyenne | P1 | APIs simples et UI existent, mais gestion admin/taxonomie complete non prouvee. |
| Recherche classique | 🟡 | 75% | Moyenne+ | P1 | `SearchResultsScreen`, `api_smart_search.php`, suggestions; pagination existe. |
| Recherche IA texte | 🟡 | 55% | Moyenne | P2 | Python/API assistant presentes; qualif prod et service daemon non garantis. |
| Recherche image | 🟡 | 45% | Moyenne- | P2 | `api_visual_search.php` et AI service, mais dependance runtime Python et modele non verrouillee. |
| Favoris | 🟡 | 75% | Moyenne | P1 | Contexte + endpoint wishlist. Tests E2E absents. |
| Panier | 🟡 | 68% | Moyenne | P0 | UI riche, devises/livraison recemment corrigees mais E2E commande echoue. |
| Commandes | 🟡 | 60% | Moyenne- | P0 | `api_mobile_orders.php` tres complet, mais test E2E ne recoit pas `payment_id`. |
| Stock atomique | 🟡 | 70% | Bonne base | P0 | `SELECT ... FOR UPDATE` dans `_commerce_finance.php`; couverture tests concurrence absente. |
| Paiement MaxiCash | 🟡 | 65% | Moyenne | P0 | Gateway et testbed presents, webhook signe code. Paiement reel non teste. |
| Paiement Flutterwave | 🔴 | 30% | Faible | P0 | Code gateway present, `FLW_SECRET_KEY/HASH` absents. |
| Wallet | 🟡 | 60% | Moyenne | P1 | Tables/logique commissions/retraits presentes; payout Mobile Money reel non valide. |
| Facture PDF | 🟡 | 55% | Moyenne | P0 | Generateur basique observe dans `_commerce_finance.php`; integration client/admin a valider. |
| Livraison | 🟡 | 65% | Moyenne | P0 | Zones, choix, pickup et multi-boutique partiels. Blocages "livraison impossible" deja signales. |
| Retrait boutique | 🟡 | 55% | Moyenne | P1 | Migration/API pickup presentes; UX et validation QR doivent etre testees. |
| Chat/messagerie | 🟡 | 62% | Moyenne | P1 | Conversations, media, Socket.IO auth partiel. Presence/lu/recu et dedoublonnage a consolider. |
| Notifications in-app | 🟡 | 60% | Moyenne | P1 | UI notifications et systemNotifications existent. Badges reels a finir. |
| Push FCM/APNs | 🔴 | 35% | Faible | P0 | Token Expo et endpoint existent; fichiers Firebase/APNs manquants. |
| Live Shopping | 🟡 | 55% | Moyenne | P1 | API live massive, Socket.IO, LiveKit components. Serveur LiveKit et dev build non valides. |
| Intervention video live | 🟡 | 35% | Faible | P1 | Architecture presente; Expo Go ne suffit pas pour WebRTC natif. Tests 2 appareils requis. |
| Avis produits | 🟡 | 45% | Moyenne- | P2 | Surfaces UI/statistiques; flux complet avis/moderation non prouve. |
| Coupons | 🟡 | 70% | Moyenne+ | P0 | `api_vendor_coupon_mobile.php`, applications produit; tests de priorite/regles a renforcer. |
| Fidelite | 🟡 | 65% | Moyenne | P1 | Config fournisseur et usage panier partiels. Validation comptable a securiser. |
| Parrainage | 🟡 | 45% | Moyenne- | P2 | Des bases affiliation, pas de parcours complet parrainage public. |
| Affiliés | 🟡 | 65% | Moyenne | P1 | Wallet, liens, membres boutique, ambassadeurs et commissions existent; tracking universal links absent. |
| Dashboard vendeur | 🟡 | 72% | Moyenne+ | P1 | Nombreux modules: livraison, marketing, rapports, live, coupons. Plusieurs rapports/stats a valider. |
| Dashboard admin plateforme | 🟡 | 40% | Moyenne- | P2 | `AdminDashboardScreen.tsx` existe; probablement encore trop visuel et incomplet cote API admin. |
| Parametres | 🟡 | 55% | Moyenne | P2 | Plusieurs sections, mais i18n/securite/roles incomplets. |
| Analytics | 🟡 | 58% | Moyenne | P1 | Events, dashboards, caches metrics; qualite des donnees et temps reel a valider. |
| IA recommandations | 🟡 | 55% | Moyenne | P2 | `_recommendation_engine.php`, scripts Python, smart home; pas de monitoring/quotas. |
| Studio IA image produit | 🟡 | 70% | Bonne base | P1 | Analyse qualite, variantes, miniature. OCR/moderation contenu avancee pas encore modele reel. |
| Offline/low-data | 🟡 | 38% | Moyenne- | P1 | `offlineQueue.ts`, cache HTTP partiel; pas encore strategie globale TTL/queue pour tous flux. |
| i18n | 🟡 | 45% | Moyenne- | P1 | `I18nContext`, translations et 1116 appels `t(`; nombreux textes durs et encodage casse subsistent. |
| Securite | 🟡 | 55% | Moyenne | P0 | CORS wildcard corrige dans scan, rate-limit central present. DDL runtime, secrets locaux et auth role incomplete. |
| Tests | 🔴 | 15% | Faible | P0 | Quelques scripts manuels seulement, pas de Jest/Detox/PHPUnit robuste. |
| Release EAS | 🔴 | 35% | Faible | P0 | EAS configure mais iOS placeholders et Firebase/APNs absents. |

## 5. Audit Du Code Frontend

Forces:

- Architecture React Native Expo TypeScript deja installee.
- Contexts utiles: auth, panier, devise, favoris, theme, i18n, API.
- Ecrans riches pour home, boutique, details produit, panier, chat, live, dashboard vendeur.
- `src/api/http.ts` centralise une partie des appels et gere un cache d'erreur/fallback.
- `resolvePublicMediaUrl` aide a normaliser les chemins media.

Risques:

| Probleme | Preuve | Impact | Priorite |
|---|---|---|---|
| Ecrans trop volumineux | `HomeScreen.tsx` 143 KB, `AuthScreenVisual.tsx` 119 KB, `ProductDetailsScreen.tsx` 102 KB | Maintenance difficile, re-renders, bugs UI | P1 |
| Encodage casse | `app.json`, `server.ts` affichent `camÃ©ra`, `rÃ©seau` | UX non professionnelle | P1 |
| i18n partiel | 16 occurrences `useI18n`, 65 textes `Text>` detectes par scan simple, nombreux placeholders hardcodes | Changement langue incomplet | P1 |
| Configuration API double | `src/config/api.ts` et `src/config/server.ts` avec logiques proches | Risque d'URLs divergentes | P1 |
| URLs locales historiques | Donnees produit/metadata avec `192.168.*`, `10.*`, chemins Windows | Images cassees hors reseau local | P0/P1 |
| Depot non organise | `git status` montre presque tout le projet en `A`/`??` | Impossible de tracer proprement la release | P0 |

Recommandation architecture frontend:

- Decouper les gros ecrans en modules: `modules/home`, `modules/product`, `modules/cart`, `modules/vendor`, `modules/live`, `modules/chat`.
- Imposer une regle: aucun ecran au-dessus de 25 KB sans sous-composants.
- Centraliser devise/prix/images dans une librairie `src/shared/commerce`.
- Centraliser les etats loading/empty/error dans `src/shared/ui`.

## 6. Audit UI/UX

Forces:

- UX ambitieuse et premium: home riche, tabs modernes, chat type WhatsApp, live commerce, dashboard vendeur.
- Skeletons/empty states deja ajoutes sur plusieurs zones.
- Beaucoup de micro-interactions et cartes modernes.

Risques UX:

| Zone | Probleme | Impact |
|---|---|---|
| Panier/checkout | Messages "livraison impossible" et "impossible de calculer paiement" deja observes | Abandon achat |
| Paiement | MaxiCash doit rester coherent avec devise et montant exact | Risque financier |
| Chat | Presence/synchronisation instable signalee | Perte de confiance |
| Live | Expo Go ne supporte pas WebRTC natif LiveKit | Attentes utilisateur non respectees |
| i18n | Traduction incomplete + encodage casse | UX non globale |
| Admin | Trop de surfaces visuelles sans donnees confirmees | Risque de faux pilotage |

Accessibilite:

- Plusieurs `Pressable` ont `accessibilityRole`, point positif.
- Il manque une politique systematique: labels, contrastes, taille texte, focus web, lecteurs d'ecran.

## 7. Audit Backend/API

Forces:

- 66 fichiers PHP; le backend couvre auth, profil, panier, commandes, paiement, live, chat, marketing, affiliation, rapports, upload.
- `_commerce_finance.php` contient des transactions, reservations et `SELECT ... FOR UPDATE`.
- `_security_bootstrap.php` centralise CORS, headers de securite et rate limit.
- `health.php` existe.
- Migrations SQL presentes.

Risques:

| Probleme | Preuve | Impact |
|---|---|---|
| DDL runtime restant | 10 endpoints listes par `validate-production-stack.php` | Risque perf/verrouillage/schema drift |
| Erreurs detaillees hors prod | Plusieurs endpoints retournent `detail` ou `message` serveur | Fuite technique |
| Runtime auth hybride | `X-Session-Id`, JWT, refresh, tokens realtime coexistent | Complexite et bugs d'autorisation |
| Services externes non configures | Flutterwave, LiveKit, Firebase/APNs manquants | Beta bloquee |
| API base URL prod absente | `EXPO_PUBLIC_API_BASE_URL` vide dans `.env` | App bascule selon dev/local |

Endpoints critiques a stabiliser avant beta:

- `api_mobile_auth.php`
- `api_mobile_orders.php`
- `api_payment_gateway.php`
- `ajax_cart_list.php`
- `ajax_product_detail.php`
- `api_live_commerce.php`
- `api_conversations_list.php`
- `api_chat_send_unified.php`
- `upload_media.php`
- `api_save_push_token.php`

## 8. Audit Base De Donnees

Ce qui existe:

- Migrations commerce: `2026_07_07_commerce_guardrails.sql`
- Migrations retrait boutique: `2026_07_07_store_pickup.sql`
- Migrations checkout/livraison/MaxiCash: `2026_06_24_checkout_delivery_maxicash.sql`
- Migrations legal/refunds: `2026_07_06_legal_refunds_account_deletion.sql`
- Schemas smart home et live commerce dans `api_php`.

Risques:

- DDL encore execute dans endpoints: auth, live, conversations, profil, push, coupons, vendor admin.
- Index reels en base non verifies car la DB locale n'etait pas joignable pendant le test PHP.
- Certaines donnees media contiennent des URLs locales absolues, donc pas portables entre dev/prod.
- Les tables analytics/cache existent mais necessitent politique de retention, indexation et purge.

Recommandations DB:

- Sortir tout `CREATE TABLE/ALTER TABLE` des endpoints.
- Creer une table `schema_migrations`.
- Versionner et appliquer les migrations par script unique.
- Ajouter index sur `cust_id`, `boutique_id`, `product_id`, `payment_id`, `created_at`, `status`, `conversation_id`.
- Prevoir jobs de purge: rate limits, caches, analytics bruts, intents expirés.

## 9. Audit Securite

Points positifs:

- Rate limiting fichier present.
- Headers de base presents.
- CORS wildcard direct detecte a 0 par le script production.
- JWT/refresh tokens existent.
- Webhook MaxiCash a secret configure dans `.env`.
- Upload MIME configurable.

Risques majeurs:

| Risque | Gravite | Preuve | Correction |
|---|---:|---|---|
| Secrets dans `.env` local | Critique | `.env` contient credentials et secrets | Ne jamais commit, rotation avant prod |
| Flutterwave absent | Critique | `FLW_SECRET_KEY/HASH` vides | Configurer vraies cles et webhook |
| LiveKit absent | Critique | `LIVEKIT_*` vides | Deployer LiveKit Cloud/self-host |
| Fichiers Firebase absents | Critique | `google-services.json`, `GoogleService-Info.plist` absents | Configurer FCM/APNs |
| DDL runtime | Elevee | 10 endpoints | Migrations uniquement |
| Auth roles incomplete | Elevee | Middleware role non unique pour tous endpoints | Middleware PHP central `requireRole` |
| SQL errors potentiels | Moyenne | Plusieurs catches exposent detail/message en dev | Masquer en prod et logger serveur |
| Sentry absent | Moyenne | Check KO | Ajouter crash reporting |

OWASP Mobile Top 10:

| Domaine | Etat |
|---|---|
| Stockage securise | Partiel, SecureStore utilise pour session/JWT |
| Communication securisee | Non production, HTTP local encore central |
| Auth/authorization | Partiel, JWT + session hybride |
| Secrets | A corriger, `.env` local sensible |
| Code tampering/release | Non couvert |
| Input validation | Partiel cote PHP |
| Logging sensible | A nettoyer avant prod |

## 10. Audit Performance

Forces:

- Cache API partiel.
- Cache home et endpoints avec `Cache-Control` sur certains fichiers.
- Python IA separe.
- Socket.IO avec compression.
- Images produit optimisees par Studio IA.

Risques:

| Zone | Risque | Priorite |
|---|---|---|
| Bundle RN | Gros ecrans monolithiques | P1 |
| Images | URLs absolues locales et pas de CDN | P1 |
| Re-renders | Contexts globaux et grands ecrans | P2 |
| Offline RDC | Queue partielle seulement | P1 |
| API | Plusieurs endpoints > 100 KB PHP | P1 |
| DB | Index non audites en base reelle | P0/P1 |

Objectifs performance beta:

- Home visible en moins de 1,5 s avec cache chaud.
- Details produit en moins de 800 ms cache chaud.
- Panier/checkout sans recalcul inutile.
- Images thumbnails WebP/JPEG optimises.
- Mode low-data pour live/images.

## 11. Audit Dependances

Dependances principales:

- Expo `~54.0.34`
- React `19.1.0`
- React Native `0.81.5`
- TypeScript `~5.9.2`
- LiveKit RN `^2.10.3`
- Socket.IO `^4.8.3`
- Expo modules: camera, notifications, secure-store, web-browser, local-authentication, location.

Points a surveiller:

- Expo Go ne suffit pas pour LiveKit/WebRTC natif: dev build EAS obligatoire.
- `react-native-snap-carousel` est historiquement fragile/non maintenu selon versions RN; a tester strictement.
- Pas de dependance Sentry.
- Pas de framework test frontend (`jest`, `vitest`, `detox`) dans `package.json`.

## 12. Audit Tests

Etat actuel:

| Type | Etat | Preuve |
|---|---|---|
| Typecheck | ✅ | `tsc --noEmit` passe |
| Tests auth refresh | 🟡 | `scripts/test-auth-refresh.js` |
| Tests commerce guardrails | 🟡 | `scripts/test-order-guardrails.php`, DB non joignable pendant audit |
| E2E product/cart/payment | 🔴 | `scripts/e2e-product-cart-payment.js` echoue |
| Jest/Vitest | 🔴 | absent |
| Detox mobile | 🔴 | absent |
| PHPUnit | 🔴 | absent |
| Tests LiveKit 2 appareils | 🔴 | non prouves |
| Tests push device | 🔴 | non prouves |

Minimum beta:

- 10 tests API auth.
- 10 tests API panier/commande/paiement.
- 5 tests concurrence stock.
- 5 tests chat Socket.IO.
- 3 tests live avec deux appareils.
- 1 test EAS Android development build.

## 13. Audit Deploiement

Android:

- `android.package` configure: `com.kimrah.nouru`.
- Permissions camera, audio, location, biometric presentes.
- `google-services.json` absent.
- `google-services-key.json` absent pour submit.
- EAS build configure.

iOS:

- `bundleIdentifier`: `com.kimrah.nouru`.
- Permissions camera/micro/FaceID presentes.
- `GoogleService-Info.plist` absent.
- EAS submit contient `your-apple-id@example.com`, `YOUR_APP_STORE_CONNECT_APP_ID`, `YOUR_TEAM_ID`.

Backend:

- Pas de preuve d'un domaine HTTPS production operationnel.
- `EXPO_PUBLIC_API_BASE_URL` vide dans `.env`.
- `health.php` existe mais doit etre expose via HTTPS.

Production blockers:

1. Domaine HTTPS API.
2. Firebase Android/iOS.
3. EAS credentials reels.
4. LiveKit deploye.
5. Flutterwave/MaxiCash prod et webhooks.
6. Tests checkout/paiement.
7. Politique confidentialite, CGU, suppression compte.

## 14. Rapport Des Bugs Detectes

| Bug | Gravite | Impact | Solution |
|---|---:|---|---|
| E2E commande ne renvoie pas `payment_id` | Critique | Paiement impossible a valider automatiquement | Corriger `api_mobile_orders.php`/payload create order et test |
| DB locale refuse connexion pour test PHP | Haute | Tests backend non executables | Demarrer MySQL/XAMPP ou config `.env` DB |
| `validate-production-stack` echoue 14 checks | Critique | Prod impossible | Regler secrets, Firebase, LiveKit, URL API, EAS |
| Encodage casse `camÃ©ra/rÃ©seau` | Moyenne | UX non professionnelle | Reencoder fichiers en UTF-8 et corriger libelles |
| URLs locales dans media/metadata | Haute | Images cassees hors reseau local | Stocker chemins relatifs/public IDs, rewriter historique |
| DDL runtime dans 10 endpoints | Haute | Risque de verrouillage et corruption schema | Migrer vers scripts SQL |
| `.env` contient secrets reels locaux | Critique | Fuite si commit/partage | Rotation + `.gitignore` strict + secrets manager |
| LiveKit non configure | Haute | Live video reel non operationnel | Deployer et tester dev build |
| Push prod absent | Haute | Notifications non fiables | Config FCM/APNs |
| i18n incomplet | Moyenne | Langue ne change pas partout | Remplacer textes hardcodes |

## 15. Matrice Des Risques

| Risque | Probabilite | Impact | Niveau | Mitigation |
|---|---:|---:|---:|---|
| Paiement montant faux ou paiement non finalise | Elevee | Critique | P0 | Tests E2E + webhooks signes + idempotence |
| Survente stock en concurrence | Moyenne | Critique | P0 | Tests concurrence `SELECT FOR UPDATE` |
| Push non recu en beta | Elevee | Eleve | P0 | Firebase/APNs + tests appareils |
| Live video non fonctionnel | Elevee | Eleve | P1 | Dev build + LiveKit prod + tests 2 devices |
| Images cassees en production | Elevee | Eleve | P1 | URLs relatives + migration media |
| Donnees statiques restantes | Moyenne | Moyen | P1 | Audit par ecran + empty states |
| Fuite secrets | Moyenne | Critique | P0 | Rotation + nettoyage git + env prod |
| Mauvaise experience 3G/RDC | Moyenne | Eleve | P1 | Cache TTL, low-data, thumbnails |

## 16. Roadmap Detaillee

### P0 - Bloque La Version Beta

| Tache | Difficulte | Estimation | Dependances | Impact |
|---|---:|---:|---|---|
| Corriger E2E commande: `payment_id` absent | Haute | 2-4 j | DB locale, `api_mobile_orders.php`, `api_payment_gateway.php` | Debloque paiement |
| Valider stock atomique par tests concurrence | Haute | 3-5 j | MySQL actif, fixtures produits | Evite survente |
| Nettoyer DDL runtime des 10 endpoints | Haute | 4-7 j | Migrations SQL | Stabilise prod |
| Configurer domaine HTTPS API | Moyenne | 1-2 j | Hebergeur/LWS/VPS | OAuth/push/paiement |
| Configurer MaxiCash prod + webhook signe | Haute | 2-4 j | Compte marchand | Paiement reel |
| Configurer Flutterwave prod | Moyenne | 2-3 j | Cles FLW | Cartes internationales |
| Configurer Firebase Android/iOS + APNs | Haute | 2-4 j | Comptes Google/Apple | Push beta |
| Remplacer placeholders EAS iOS | Moyenne | 1 j | Apple Developer | Release stores |
| Rotation/securisation `.env` | Moyenne | 1-2 j | Acces secrets | Securite |
| Tests auth + checkout minimum | Haute | 4-7 j | Environnement stable | Confiance beta |

### P1 - Indispensable Avant Production

| Tache | Difficulte | Estimation | Dependances | Impact |
|---|---:|---:|---|---|
| Deployer LiveKit et tester dev build | Haute | 5-8 j | EAS dev build, serveur LiveKit | Live commerce reel |
| Stabiliser chat Socket.IO lu/recu/presence | Moyenne | 4-6 j | Tokens realtime | UX messagerie |
| Corriger URLs media locales historiques | Moyenne | 3-5 j | Script migration media | Images fiables |
| Finaliser i18n 100% | Moyenne | 5-8 j | Inventaire textes | Internationalisation |
| Cache offline catalogue/panier/messages | Haute | 5-8 j | Strategy TTL | RDC/low data |
| Decouper gros ecrans | Moyenne | 7-12 j | Tests regression | Maintenabilite |
| Admin dashboard dynamique | Haute | 5-10 j | APIs admin | Pilotage plateforme |
| Monitoring Sentry + logs serveur | Moyenne | 2-4 j | DSN/projet | Support beta |

### P2 - Amelioration Experience

| Tache | Difficulte | Estimation | Dependances | Impact |
|---|---:|---:|---|---|
| OCR/moderation IA images produit | Haute | 7-12 j | Modele OCR/moderation | Qualite marketplace |
| Recherche image production | Haute | 7-14 j | Embeddings/index | Experience IA |
| Analytics conversion avancee | Moyenne | 5-8 j | Events propres | Dashboard vendeur |
| Rapports PDF/Excel vendeur | Moyenne | 3-5 j | Donnees commandes | Pro vendeur |
| Parcours retours/remboursements complet | Haute | 5-10 j | Paiement/refund API | Confiance client |

### P3 - Optimisations Secondaires

| Tache | Difficulte | Estimation | Impact |
|---|---:|---:|---|
| Micro-animations UX supplementaires | Faible | 2-4 j | Premium |
| Optimisation bundle fine | Moyenne | 3-5 j | Performance |
| Documentation utilisateur vendeur | Faible | 2-3 j | Adoption |
| Templates campagnes marketing | Moyenne | 3-5 j | Ventes |

## 17. Checklist Beta

### Technique

- [ ] `php scripts\validate-production-stack.php` passe a 100%.
- [ ] `node scripts\e2e-product-cart-payment.js` passe.
- [ ] `php scripts\test-order-guardrails.php` passe avec DB active.
- [ ] `npm run typecheck` passe.
- [ ] Toutes les migrations appliquees sans DDL runtime.
- [ ] Domaine HTTPS configure.
- [ ] `.env` prod sans placeholders.
- [ ] Secrets retires du depot et rotates.

### Produit

- [ ] Inscription/connexion/OTP/Google testes sur appareil.
- [ ] Produit -> panier -> commande -> paiement MaxiCash teste.
- [ ] Annulation/echec paiement restaure stock/coupon/fidelite.
- [ ] Livraison et retrait boutique testees.
- [ ] Chat client/fournisseur sans doublons.
- [ ] Push notification recue sur Android et iOS.
- [ ] Live vendeur/client teste sur deux appareils.
- [ ] Langue/devise coherentes sur les parcours critiques.

### Store

- [ ] `google-services.json` present.
- [ ] `GoogleService-Info.plist` present.
- [ ] `google-services-key.json` present ou credentials EAS configures.
- [ ] Apple Team/App ID reels.
- [ ] Politique confidentialite.
- [ ] CGU.
- [ ] Suppression de compte.
- [ ] Captures store.
- [ ] Build Android AAB.
- [ ] Build iOS archive.

## 18. Estimation Finale

Hypothese: 1 developpeur senior full-stack principal, tests sur deux appareils reels, acces aux comptes externes disponible.

| Objectif | Estimation |
|---|---:|
| Avancement reel | 61% |
| Reste a faire | 39% |
| Jours de developpement pour beta fermee | 25 a 35 jours ouvrables |
| Semaines pour beta fermee | 5 a 7 semaines |
| Jours de developpement pour production | 45 a 65 jours ouvrables |
| Semaines pour production | 9 a 13 semaines |
| Date beta fermee estimee | 19 aout 2026 au 2 septembre 2026 |
| Date production estimee | 16 septembre 2026 au 14 octobre 2026 |

Ces dates supposent que les credentials Google/Firebase/Apple/MaxiCash/Flutterwave/LiveKit sont fournis rapidement. Sans ces acces, la beta publique restera bloquee meme si le code local avance.

## 19. Recommandations Finales

Ordre de travail recommande:

1. Stabiliser l'environnement: DB locale/prod, `.env`, HTTPS, credentials.
2. Corriger checkout: `payment_id`, montant exact, devise, livraison, stock, facture.
3. Executer et automatiser les tests P0.
4. Sortir les DDL runtime.
5. Finaliser push et LiveKit avec dev build.
6. Nettoyer media URLs et donnees locales.
7. Passer i18n et encodage en revue.
8. Ajouter monitoring/crash reporting.
9. Lancer beta fermee avec 10 a 30 utilisateurs reels.
10. Corriger les retours beta, puis publication stores.

Decision d'audit: NOURU n'est pas pret pour une beta publique aujourd'hui. Il est pret pour une alpha interne avancee et peut devenir beta-ready apres resolution des P0 ci-dessus. La base est solide et deja tres riche, mais les flux commerciaux critiques doivent etre verrouilles avant d'exposer l'application a de vrais paiements et de vrais clients.
