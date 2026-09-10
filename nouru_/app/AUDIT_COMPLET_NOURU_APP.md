# AUDIT COMPLET — NOURU APP
## Rapport de préparation au déploiement production

**Projet :** Application mobile e-commerce NOURU  
**Chemin :** `C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\nouru_\app`  
**Stack :** React Native 0.81.5 · Expo SDK 54 · TypeScript 5.9 · PHP/MySQL · Node.js · Python  
**Bundle ID :** `com.kimrah.nouru` · Version `1.0.0` (build 1)  
**Date d'audit :** 18 juillet 2026  
**Auditeur :** Chef de projet technique senior

---

## RÉSUMÉ EXÉCUTIF

L'application NOURU est une plateforme e-commerce mobile avancée ciblant le marché africain (RDC), avec des fonctionnalités Live Commerce, IA de recommandation, paiements MaxiCash/Flutterwave, et une architecture multi-rôles (client, vendeur, admin). Le code fonctionnel est substantiel et de bonne qualité générale, mais **trois problèmes critiques bloquent tout déploiement en production** : l'exposition de secrets dans `.env`, l'absence de build iOS, et les écrans légaux incomplets. Une fois ces points résolus, l'app est publiable sur Google Play en 1 à 2 semaines.

### Verdict global

| Critère | Score |
|---|---|
| **Application globale (fonctionnalités)** | **78 %** |
| **Backend PHP/MySQL** | **75 %** |
| **Frontend mobile React Native** | **80 %** |
| **Base de données** | **60 %** |
| **Sécurité** | **25 %** |
| **Tests** | **5 %** |
| **Déploiement production** | **42 %** |
| **Android (Google Play Store)** | **65 %** |
| **iOS (Apple App Store)** | **35 %** |

### Statut final

> ⚠️ **PRÊTE AVEC CORRECTIONS NÉCESSAIRES** — Les corrections de sécurité sont CRITIQUES avant tout déploiement. L'app n'est PAS prête pour un lancement immédiat mais peut l'être en 3 à 5 semaines avec les bonnes priorités.

---

## 1. ÉTAT GÉNÉRAL DU PROJET

### 1.1 Niveau de maturité

L'application est en **phase bêta avancée**. La majorité des fonctionnalités métier sont implémentées. Le gap entre l'état actuel et un déploiement production est essentiellement de configuration (sécurité, environnements), de conformité légale, et de finalisation de la chaîne CI/CD — pas de fonctionnalités manquantes majeures.

**Historique :** Un premier audit interne a été réalisé le 25 mai 2026, qui a identifié des axes d'amélioration (grand écrans monolithiques, API PHP monolithiques, offline partiel). Ces points ont été partiellement traités depuis.

### 1.2 Fonctionnalités terminées ✅

- Authentification complète (email/OTP/Google/Facebook/Apple/Biométrie)
- Catalogue produits avec filtres et catégories
- Page d'accueil avec recommandations IA temps réel (OngleHomeLanding — 3 914 lignes)
- Fiches produits détaillées (ProductDetailsScreen — 2 273 lignes)
- Panier et commandes
- Paiement MaxiCash + Flutterwave + QR code pickup
- Dashboard vendeur complet (métriques, marketing, promos, livraison, rapports)
- Live Commerce avec studio vendeur (LiveKit + Socket.IO)
- Messagerie instantanée
- Recherche IA (smart search + visual search + AI search)
- Module IA Python complet (embeddings, recommandations, assistant)
- Profil utilisateur et gestion du compte
- Internationalisation (français, anglais, lingala, swahili, chinois)
- Toggle thème clair/sombre
- Multi-devises (USD/EUR/CDF)
- Admin dashboard
- Temps réel Socket.IO (viewers live, notifications, chat)
- Gestion des notifications push (côté code)
- Module affilié/wallet
- Retours et remboursements

### 1.3 Fonctionnalités en développement 🟡

- Notifications push (code présent mais FCM/APNs non validés en build release)
- Variables d'environnement de production (EAS Secrets non configurés)
- SearchResultsScreen (186 lignes — fonctionnel mais léger)
- NotificationsScreen (445 lignes — basique)
- FavoritesScreen (251 lignes — basique)

### 1.4 Fonctionnalités manquantes ou à améliorer ❌

- **Écran Terms & Conditions** (79 lignes — squelette sans contenu légal)
- **Écran Politique de confidentialité** (99 lignes — squelette sans contenu légal)
- **Tests unitaires et d'intégration** (zéro test React Native)
- **Monitoring de production** (Sentry DSN non configuré)
- **Base de données cloud** (actuellement XAMPP local — non configurée pour le cloud)
- **Dossier `ios/`** (prebuild iOS jamais exécuté)
- **Optimisation des assets** (logo1.png 955 KB, images IA > 768 KB chacune)
- **Sécurisation des secrets** (`.env` contient des clés réelles)

---

## 2. AUDIT TECHNIQUE

### 2.1 Architecture et organisation

**Points forts :**
- Structure claire et modulaire : `src/api`, `src/auth`, `src/components`, `src/context`, `src/hooks`, `src/modules`, `src/navigation`, `src/screens`, `src/realtime`, `src/utils`
- Separation of concerns globalement respectée
- 6 contextes React bien isolés (Auth, Theme, i18n, Currency, Cart, Favorites)
- Couche HTTP centralisée (`src/api/http.ts` — 341 lignes) avec cache AsyncStorage, offline queue, retry automatique
- Navigation custom en state machine (`RootTabs.tsx` — 1 578 lignes) sans dépendance à react-navigation/stack malgré son installation

**Points faibles :**
- Certains écrans sont très volumineux (HomeScreen 3 923 lignes, OngleHomeLanding 3 914 lignes) — complexité de maintenance élevée
- `@react-navigation/stack` installé mais non utilisé (dette technique)
- `AuthScreen.tsx` (705 lignes) non référencé dans la navigation — code mort
- `ApiContext.tsx` non monté dans l'arbre providers
- Pas de paths alias TypeScript (`@/` ou `~/`) — imports relatifs parfois longs
- Module `src/modules/` partiellement utilisé (vendor/delivery, live) mais pas généralisé

### 2.2 Qualité du code

**TypeScript :** Mode strict activé, aucune erreur bloquante, 0 `any` explicite non justifié dans le code principal. Usage de `as const`, `as unknown as`, discriminated unions.

**Erreurs potentielles identifiées :**
- `react-native-snap-carousel` v3 dans package.json — cette librairie est en maintenance minimale, incompatible avec React Native New Architecture activée (`newArchEnabled: true`)
- `socket.io` (serveur) et `socket.io-client` tous deux dans les dépendances de l'app — le serveur Socket.IO ne devrait être que dans le dossier `realtime/`, pas bundlé dans l'app
- `react-native-worklets` v0.5.1 — version expérimentale, risque de conflit avec `react-native-reanimated` 4.x
- Timeout HTTP par défaut : 3,5 secondes — agressif pour connexions lentes Afrique/RDC

**Performances :**
- La détection automatique de l'URL API (`getAutoBaseUrl()`) est correcte et robuste
- Cache home feed en deux niveaux (mémoire + AsyncStorage, TTL 5 min/24h) — bonne pratique
- Offline queue pour requêtes POST hors réseau — présent et fonctionnel
- Pas de lazy loading des écrans (toute la navigation est dans un seul composant) — impact mémoire potentiel
- Assets lourds non optimisés : logo1.png 955 KB, 4 vidéos MP4 test identiques 595 KB chacune

### 2.3 Sécurité

**CRITIQUE — Secrets exposés dans `.env` :**
Le fichier `.env` contient en clair dans le dépôt de code :

```
NOURU_JWT_SECRET=...            ← Clé de signature JWT
NOURU_SMTP_PASSWORD=...         ← Mot de passe Gmail
NOURU_SMTP_USERNAME=...         ← Email Gmail
GOOGLE_OAUTH_CLIENT_SECRET=...  ← Secret OAuth Google
GOOGLE_OAUTH_CLIENT_ID=...      ← Client ID Google
OPENAI_API_KEY=sk-proj-...      ← Clé OpenAI (coûteuse si compromise)
NOURU_OPENAI_API_KEY=...        ← Doublon clé OpenAI
MAXICASH_MERCHANT_ID=...        ← Credentials paiement
MAXICASH_MERCHANT_PASSWORD=...  ← Credentials paiement
NOURU_SECURITY_PEPPER=...       ← Pepper hashage sécurité
NOURU_MAXICASH_WEBHOOK_SECRET=...
NOURU_REALTIME_INTERNAL_SECRET=...
NOURU_REALTIME_TOKEN_SECRET=...
```

**Autres points de sécurité :**
- `android/app/debug.keystore` présent dans le projet (à exclure du git)
- Le script `validate-production-stack.php` vérifie les CORS wildcard — bien pensé
- `_security_bootstrap.php` utilisé comme require_once dans les APIs — bonne pratique
- CORS configuré par whitelist dans `api_payment_gateway.php` — correct
- `google-services-key.json` référencé dans `eas.json` mais sa présence n'est pas confirmée
- Aucun monitoring de sécurité (Sentry DSN non configuré)
- `.easignore` absent (risque d'inclure des fichiers sensibles dans le build)

### 2.4 Gestion des API

- **40+ endpoints PHP** bien organisés dans `api_php/`
- Client HTTP centralisé avec gestion des erreurs, timeout, cache, et refresh automatique du JWT 401
- Fallback multi-URL pour les environnements de dev (Metro IP, Expo constants, Android emulateur)
- Certains endpoints legacy utilisent des chemins hors `api_php/` (`add_to_cart_ajax.php`, etc.) — dette technique
- `api_vendor_admin_mobile.php` est monolithique et trop large — risque de performance

### 2.5 Gestion de l'authentification

Architecture solide à double couche :
- **Session PHP** (`ajax_login_customer.php`) — session côté serveur
- **JWT Node** (`nodeAuthClient.ts`, service auth) — tokens courts + refresh tokens
- **Biométrie** via `expo-local-authentication` + `expo-secure-store`
- **OAuth** Google, Facebook, Apple via `expo-auth-session`
- **OTP** email (vérification compte et reset password)
- **OTP** téléphone (vérification compte)
- Refresh automatique sur erreur 401 dans la couche HTTP

**Risque :** Le service Node auth (`../auth-service`) est référencé mais son emplacement par rapport au projet mobile n'est pas dans `app/`. Il faut s'assurer que ce service tourne en production.

### 2.6 Base de données

- MySQL via XAMPP en développement local
- Migrations SQL versionnées présentes dans `scripts/migrations/`
- Scripts de migration PHP dans `scripts/` (smart-home, commerce-guardrails, conversation-integrity, legal-refunds, store-pickup, push-tokens)
- Backup MySQL scriptable (`scripts/backup-mysql.php`)
- **Aucune configuration de base de données cloud pour la production** — XAMPP n'est pas un serveur de production
- Cache JSON dans `api_php/cache/` pour les métriques dashboard — risque de données périmées si le cache n'est pas invalidé

### 2.7 Compatibilité Android/iOS

| Aspect | Android | iOS |
|---|---|---|
| Prebuild natif | ✅ Généré (`android/`) | ❌ Absent (`ios/` manquant) |
| Configuration app.json | ✅ Complète | ✅ Complète (infoPlist, perms) |
| Permissions déclarées | ✅ (8 permissions) | ✅ (3 descriptions FR) |
| Build EAS configuré | ✅ (APK + AAB) | 🟡 (credentials Apple absents) |
| New Architecture | ✅ activée | Non testable |
| Plugins Expo natifs | ✅ Tous déclarés | ✅ Déclarés |

---

## 3. AUDIT DES FONCTIONNALITÉS

### 3.1 Authentification

| Sous-module | Statut | % | Problèmes | Actions |
|---|---|---|---|---|
| Login email/password | ✅ Terminé | 98% | Aucun | — |
| Inscription client | ✅ Terminé | 90% | TODO dans translations.ts (auth.signupTodo) | Nettoyer le TODO |
| Inscription vendeur | ✅ Terminé | 90% | — | — |
| OTP email | ✅ Terminé | 95% | — | — |
| OTP téléphone | ✅ Terminé | 90% | — | — |
| Reset password | ✅ Terminé | 90% | — | — |
| Google OAuth | ✅ Terminé | 85% | Non testé en build release | Test sur appareil réel |
| Facebook OAuth | ✅ Terminé | 80% | Non testé en build release | Test sur appareil réel |
| Apple OAuth | ✅ Terminé | 80% | Non testé en build release (iOS absent) | Requiert iOS prebuild |
| JWT refresh auto | ✅ Terminé | 95% | Dépend du service Node auth externe | Valider en prod |
| Biométrie | ✅ Terminé | 90% | Non testé en build release | Test sur appareil réel |
| Logout | ✅ Terminé | 98% | — | — |

**Score global Authentification : 89 %**

### 3.2 Profil utilisateur

| Sous-module | Statut | % | Problèmes | Actions |
|---|---|---|---|---|
| Affichage profil | ✅ Terminé | 95% | — | — |
| Édition profil | ✅ Terminé | 90% | — | — |
| Photo de profil | ✅ Terminé | 85% | — | — |
| Suppression de compte | ✅ Terminé | 90% | — | — |
| Vérification email | ✅ Terminé | 90% | — | — |
| Numéro de support | 🟡 En cours | 50% | Placeholder `+243 XXX XXX XXX` dans HomeScreen | Remplacer par vrai numéro |

**Score global Profil : 87 %**

### 3.3 Gestion des vendeurs / boutiques

| Sous-module | Statut | % | Problèmes | Actions |
|---|---|---|---|---|
| Fiche boutique | ✅ Terminé | 90% | — | — |
| Liste boutiques | ✅ Terminé | 90% | — | — |
| Suivre une boutique | ✅ Terminé | 90% | — | — |
| Dashboard métriques | ✅ Terminé | 85% | Cache JSON peut être périmé | Ajouter TTL cache côté PHP |
| Dashboard marketing | ✅ Terminé | 85% | — | — |
| Dashboard promotions | ✅ Terminé | 85% | — | — |
| Dashboard livraison | ✅ Terminé | 90% | — | — |
| Dashboard rapports | ✅ Terminé | 80% | — | — |
| Dashboard commandes | ✅ Terminé | 80% | — | — |
| Config boutique | ✅ Terminé | 80% | — | — |
| Branding vendeur | ✅ Terminé | 80% | — | — |
| Coupons vendeur | ✅ Terminé | 80% | — | — |
| Programme fidélité | ✅ Terminé | 75% | — | — |
| Auto-réponse vendeur | ✅ Terminé | 80% | — | — |

**Score global Boutiques/Vendeurs : 84 %**

### 3.4 Catalogue produits

| Sous-module | Statut | % | Problèmes | Actions |
|---|---|---|---|---|
| Listing produits | ✅ Terminé | 90% | — | — |
| Fiche produit | ✅ Terminé | 95% | — | — |
| Publication produit | ✅ Terminé | 85% | — | — |
| Gestion mes produits | ✅ Terminé | 85% | — | — |
| Variantes (couleur/taille) | ✅ Terminé | 85% | — | — |
| Galerie photos | ✅ Terminé | 85% | — | — |
| Flash Deals | ✅ Terminé | 90% | Données statiques fallback (pas API) | Connecter API |
| Recommandations IA | ✅ Terminé | 80% | — | — |

**Score global Catalogue : 89 %**

### 3.5 Recherche

| Sous-module | Statut | % | Problèmes | Actions |
|---|---|---|---|---|
| Recherche textuelle | 🟡 En cours | 75% | SearchResultsScreen léger (186 lignes) | Enrichir l'écran |
| Suggestions IA | ✅ Terminé | 85% | — | — |
| Recherche visuelle (photo) | ✅ Terminé | 80% | — | — |
| Recherche vocale | ❌ À faire | 10% | UI présente mais fonctionnalité stub | Intégrer expo-speech ou API |
| Filtres avancés | 🟡 En cours | 60% | Filtres limités | Ajouter prix, note, distance |

**Score global Recherche : 72 %**

### 3.6 Catégories

| Sous-module | Statut | % | Problèmes | Actions |
|---|---|---|---|---|
| Navigation catégories | ✅ Terminé | 85% | — | — |
| Sous-catégories | ✅ Terminé | 80% | — | — |
| Filtrage par catégorie | ✅ Terminé | 85% | — | — |

**Score global Catégories : 83 %**

### 3.7 Panier

| Sous-module | Statut | % | Problèmes | Actions |
|---|---|---|---|---|
| Ajout/retrait produit | ✅ Terminé | 90% | — | — |
| Quantités | ✅ Terminé | 90% | — | — |
| Récapitulatif | ✅ Terminé | 88% | — | — |
| Persistance | ✅ Terminé | 85% | Via API (pas offline) | Envisager cache local |
| Checkout | ✅ Terminé | 85% | — | — |

**Score global Panier : 88 %**

### 3.8 Commandes

| Sous-module | Statut | % | Problèmes | Actions |
|---|---|---|---|---|
| Passage de commande | ✅ Terminé | 85% | — | — |
| Liste commandes | ✅ Terminé | 80% | — | — |
| Statut de commande | ✅ Terminé | 80% | — | — |
| Annulation | 🟡 En cours | 65% | — | — |
| Expiration auto | ✅ Terminé | 85% | Script cron `cron-release-expired-orders.php` | Planifier en prod |

**Score global Commandes : 79 %**

### 3.9 Paiement

| Sous-module | Statut | % | Problèmes | Actions |
|---|---|---|---|---|
| MaxiCash | ✅ Terminé | 80% | Credentials prod non validés | Tester avec vrai compte |
| Flutterwave | ✅ Terminé | 75% | FLW_SECRET_KEY non vérifié | Valider clé prod |
| Store pickup QR | ✅ Terminé | 80% | — | — |
| Webhook MaxiCash | ✅ Terminé | 80% | — | — |
| Webhook Flutterwave | ✅ Terminé | 75% | FLW_SECRET_HASH non vérifié | Valider hash prod |
| Retours/remboursements | ✅ Terminé | 75% | — | — |
| Finance/ledger | ✅ Terminé | 75% | — | — |

**Score global Paiement : 77 %**

### 3.10 Notifications

| Sous-module | Statut | % | Problèmes | Actions |
|---|---|---|---|---|
| Enregistrement push token | ✅ Terminé | 85% | `api_save_push_token.php` présent | — |
| Envoi push (FCM) | 🟡 En cours | 50% | FCM non configuré/validé en build release | Configurer Firebase |
| Envoi push (APNs iOS) | ❌ À faire | 0% | iOS absent + APNs non configuré | Requiert prebuild iOS |
| Écran notifications | 🟡 En cours | 60% | Basique (445 lignes) | Enrichir |
| Polling notifications | ✅ Terminé | 80% | toutes les 6 secondes (useRealtimeInbox) | — |

**Score global Notifications : 55 %**

### 3.11 Chat / Communication

| Sous-module | Statut | % | Problèmes | Actions |
|---|---|---|---|---|
| Conversations liste | ✅ Terminé | 85% | — | — |
| Envoi message | ✅ Terminé | 85% | — | — |
| Chat temps réel Socket.IO | ✅ Terminé | 80% | Serveur Socket.IO doit tourner en prod | Déployer socket-server.js |
| Archive conversations | ✅ Terminé | 80% | — | — |
| Chat thread unifié | ✅ Terminé | 80% | — | — |

**Score global Chat : 82 %**

### 3.12 Recommandations IA

| Sous-module | Statut | % | Problèmes | Actions |
|---|---|---|---|---|
| Smart search | ✅ Terminé | 85% | — | — |
| Recommandations produits | ✅ Terminé | 80% | Service Python doit tourner en prod | Déployer ai_services/ |
| Assistant IA | ✅ Terminé | 80% | AssistantScreen 829 lignes | — |
| Embeddings produits | ✅ Terminé | 75% | Index à construire en prod | `npm run ai:build-recommendations` |
| Recherche visuelle | ✅ Terminé | 80% | — | — |
| Personnalisation feed | ✅ Terminé | 80% | — | — |

**Score global IA : 80 %**

### 3.13 Personnalisation utilisateur

| Sous-module | Statut | % | Problèmes | Actions |
|---|---|---|---|---|
| Thème sombre/clair | ✅ Terminé | 95% | — | — |
| Langue (6 langues) | ✅ Terminé | 90% | — | — |
| Devise (USD/EUR/CDF) | ✅ Terminé | 90% | — | — |
| Feed géolocalisé | ✅ Terminé | 80% | — | — |

**Score global Personnalisation : 89 %**

### 3.14 Live Selling

| Sous-module | Statut | % | Problèmes | Actions |
|---|---|---|---|---|
| Studio vendeur | ✅ Terminé | 85% | — | — |
| Viewer client | ✅ Terminé | 85% | — | — |
| LiveKit (vidéo/audio) | ✅ Terminé | 80% | LIVEKIT_WS_URL/API_KEY/SECRET non validés en prod | Configurer LiveKit cloud |
| Réactions temps réel | ✅ Terminé | 80% | — | — |
| Chat live | ✅ Terminé | 80% | — | — |
| Produits liés au live | ✅ Terminé | 80% | — | — |
| Statistiques live | ✅ Terminé | 75% | — | — |
| Modération | ✅ Terminé | 75% | — | — |

**Score global Live Selling : 80 %**

### 3.15 Paramètres

| Sous-module | Statut | % | Problèmes | Actions |
|---|---|---|---|---|
| Paramètres compte | ✅ Terminé | 85% | — | — |
| Conditions d'utilisation | ❌ À faire | 15% | Squelette 79 lignes | Rédiger contenu légal |
| Politique de confidentialité | ❌ À faire | 20% | Squelette 99 lignes | Rédiger contenu légal |
| Gestion des appareils | 🟡 En cours | 60% | — | — |

**Score global Paramètres : 60 %**

---

## 4. AUDIT DU DÉPLOIEMENT

### 4.1 Configuration Expo

| Élément | Statut | Notes |
|---|---|---|
| `app.json` complet | ✅ OK | Nom, bundle ID, version, orientation, icônes |
| `eas.json` configuré | 🟡 Partiel | Credentials Apple = placeholders |
| New Architecture activée | ✅ OK | `newArchEnabled: true` |
| Plugins natifs déclarés | ✅ OK | LiveKit, notifications, SecureStore, location, image-picker, web-browser |
| Permissions Android | ✅ OK | 8 permissions déclarées |
| Permissions iOS (infoPlist) | ✅ OK | 3 descriptions en français |
| Scheme deep link | ✅ OK | `nouru://` |
| `.easignore` | ❌ Absent | Risque d'inclure `.env` dans le build |

### 4.2 Build Android APK/AAB

| Élément | Statut | Notes |
|---|---|---|
| Dossier `android/` généré | ✅ OK | Prebuild effectué |
| Profil `preview` (APK test) | ✅ Prêt | `eas build --platform android --profile preview` |
| Profil `production` (AAB) | ✅ Prêt | `eas build --platform android --profile production` |
| Profil `production-apk` | ✅ Prêt | Pour distribution hors Play Store |
| Debug keystore dans repo | ⚠️ Risque | `android/app/debug.keystore` à ajouter au `.gitignore` |
| Test sur appareil réel | ❌ Non confirmé | À faire avant soumission |

### 4.3 Publication Google Play Store

| Élément | Statut | Notes |
|---|---|---|
| `google-services.json` | ❓ Non confirmé | Référencé mais présence non vérifiée |
| `google-services-key.json` | ❓ Non confirmé | Requis pour `eas submit` Android |
| Fiches Play Store (captures) | ❌ Absentes | Min 2 captures obligatoires |
| Description courte/longue | ❌ Absente | Max 80 / 4000 chars |
| Icône 512x512 Play Store | ❓ À vérifier | Format spécifique requis |
| Compte Play Store | ❓ Inconnu | 25 $ one-time |
| Track soumission | ✅ Configuré | `internal` dans eas.json |

### 4.4 Configuration iOS App Store

| Élément | Statut | Notes |
|---|---|---|
| Dossier `ios/` | ❌ Absent | `npx expo prebuild --platform ios` sur macOS |
| `GoogleService-Info.plist` | ❌ Absent | Requis pour Firebase iOS |
| `appleId` dans eas.json | ❌ Placeholder | `your-apple-id@example.com` |
| `ascAppId` dans eas.json | ❌ Placeholder | `YOUR_APP_STORE_CONNECT_APP_ID` |
| `appleTeamId` dans eas.json | ❌ Placeholder | `YOUR_TEAM_ID` |
| Compte Apple Developer | ❓ Inconnu | 99 $/an requis |
| Provisioning Profile | ❌ Non généré | Dépend du prebuild iOS |
| Fiches App Store | ❌ Absentes | Captures iPhone 6.7" et 6.1" obligatoires |

### 4.5 Variables d'environnement

| Variable | Dev | Production | Statut |
|---|---|---|---|
| `EXPO_PUBLIC_API_BASE_URL` | ✅ Auto-détecté | ❌ Non configuré EAS | Manquant |
| `EXPO_PUBLIC_APP_ENV` | ✅ `development` | ✅ `production` (eas.json) | OK |
| `NOURU_JWT_SECRET` | ✅ dans .env | ❌ Non EAS Secret | Critique |
| `OPENAI_API_KEY` | ✅ dans .env | ❌ Non EAS Secret | Critique |
| `MAXICASH_MERCHANT_ID` | ✅ dans .env | ❌ Non EAS Secret | Critique |
| `LIVEKIT_WS_URL` | ❓ à vérifier | ❌ Non configuré | Manquant |
| `FLW_SECRET_KEY` | ❓ à vérifier | ❌ Non confirmé | À vérifier |
| `SENTRY_DSN` | ❌ Absent | ❌ Absent | Monitoring manquant |
| `NOURU_ALLOWED_UPLOAD_MIMES` | ❓ à vérifier | ❌ Non confirmé | À vérifier |

### 4.6 Serveur backend

| Composant | Statut | Pour la production |
|---|---|---|
| PHP/MySQL XAMPP (dev) | ✅ Fonctionnel | NON — XAMPP n'est pas un serveur de production |
| Serveur PHP mutualisé/VPS | ❓ | Requis : Apache/Nginx + PHP 8.1+ + MySQL 8 |
| Socket.IO Node.js | ✅ Fonctionnel local | Déployer `realtime/socket-server.js` sur serveur |
| AI Services Python | ✅ Fonctionnel local | Déployer `ai_services/` sur serveur Python |
| API URL production | `https://api.kimrah.com` | Domaine configuré mais hébergement à valider |
| HTTPS | ✅ Configuré (code) | Certificat SSL à valider sur serveur |
| Script health check | ✅ `api_php/health.php` | — |
| Cron commandes expirées | ✅ Script présent | Planifier en crontab sur serveur |
| Backup MySQL | ✅ Script présent | Planifier en crontab sur serveur |

### 4.7 Sécurité des clés API

| Clé | Statut | Action requise |
|---|---|---|
| JWT Secret | 🔴 Exposé dans .env | Révoquer + EAS Secret |
| OpenAI API Key | 🔴 Exposé dans .env | Révoquer + EAS Secret / env serveur |
| Google OAuth Secret | 🔴 Exposé dans .env | Révoquer + EAS Secret |
| SMTP Password | 🔴 Exposé dans .env | Révoquer + env serveur PHP |
| MaxiCash Password | 🔴 Exposé dans .env | Révoquer + env serveur PHP |
| Security Pepper | 🔴 Exposé dans .env | Révoquer + env serveur PHP |
| LiveKit API Secret | 🔴 À vérifier | EAS Secret / env serveur |
| Flutterwave Key | 🔴 À vérifier | EAS Secret / env serveur |

### 4.8 Base de données production

| Élément | Statut | Notes |
|---|---|---|
| Schéma de base | ✅ Existant | Via XAMPP en développement |
| Migrations versionnées | ✅ Présentes | `scripts/migrations/` |
| Script de backup | ✅ Présent | `scripts/backup-mysql.php` |
| Base de données cloud | ❌ Non configurée | PlanetScale, AWS RDS, ou VPS MySQL |
| Indexes de performance | ❓ Non audité | À vérifier sur les tables `tbl_customer`, `tbl_produits`, etc. |
| Cache JSON serveur | 🟡 Local | `api_php/cache/` — à adapter pour production |

### 4.9 Tests avant mise en ligne

| Type de test | Statut | Couverture |
|---|---|---|
| Tests unitaires RN | ❌ Absent | 0% |
| Tests intégration RN | ❌ Absent | 0% |
| Tests PHP e2e (scripts) | 🟡 Présents | `test-smart-home.php`, `test-order-guardrails.php` |
| Test auth refresh | 🟡 Présent | `scripts/test-auth-refresh.js` |
| Test e2e commerce | 🟡 Présent | `scripts/e2e-product-cart-payment.js` |
| Test finance/ledger | 🟡 Présent | `scripts/test-finance-ledger.php` |
| Validation prod stack | ✅ Présent | `scripts/validate-production-stack.php` |
| Tests manuels Android | ❓ Non documentés | À exécuter sur vrai appareil |
| Tests manuels iOS | ❌ Impossible | iOS non prebuildé |

---

## 5. SCORECARD DE PRÉPARATION AU DÉPLOIEMENT

```
┌─────────────────────────────────────────────────────────────────┐
│              NOURU APP — DEPLOYMENT READINESS SCORE              │
├─────────────────────────────────┬──────────┬───────────────────┤
│ Dimension                       │ Score    │ Statut             │
├─────────────────────────────────┼──────────┼───────────────────┤
│ Application globale             │  78 %    │ 🟡 En progression  │
│ Backend PHP/MySQL               │  75 %    │ 🟡 Partiel         │
│ Frontend mobile React Native    │  80 %    │ 🟡 Proche          │
│ Base de données                 │  60 %    │ 🟡 Non production  │
│ Sécurité                        │  25 %    │ 🔴 CRITIQUE        │
│ Tests                           │   5 %    │ 🔴 Inexistants     │
│ Déploiement production          │  42 %    │ 🔴 Bloqué          │
├─────────────────────────────────┼──────────┼───────────────────┤
│ Android (Google Play Store)     │  65 %    │ 🟡 Proche          │
│ iOS (Apple App Store)           │  35 %    │ 🔴 Bloqué          │
└─────────────────────────────────┴──────────┴───────────────────┘
```

### Verdict

> ⚠️ **PRÊTE AVEC CORRECTIONS NÉCESSAIRES**
>
> L'application n'est PAS prête pour un lancement public immédiat.
> Les fonctionnalités métier sont solides et bien implémentées (~78%).
> Les bloquants sont de configuration et de conformité, pas de développement majeur.
> **Délai estimé avant publication Android : 3 à 5 semaines.**
> **Délai estimé avant publication iOS : 6 à 10 semaines** (requiert macOS + compte Apple).

---

## 6. ROADMAP FINALE — ÉTAPES ORDONNÉES PAR PRIORITÉ

### PHASE 1 — Critique (Semaine 1) 🔴

| # | Étape | Priorité | Temps estimé | Objectif |
|---|---|---|---|---|
| 1 | Ajouter `.env` et `debug.keystore` au `.gitignore` | CRITIQUE | 15 min | Arrêter l'exposition de secrets |
| 2 | Vérifier si `.env` est dans l'historique git | CRITIQUE | 30 min | `git log --all --full-history -- .env` |
| 3 | Révoquer toutes les clés exposées (OpenAI, Google, MaxiCash, JWT...) | CRITIQUE | 2–3h | Éliminer le risque de compromission |
| 4 | Migrer les secrets vers EAS Secrets | CRITIQUE | 1–2h | `eas secret:create` pour chaque clé |
| 5 | Créer le fichier `.easignore` | CRITIQUE | 15 min | Exclure `.env`, `node_modules`, `android/` du bundle EAS |

### PHASE 2 — Haute priorité (Semaine 1–2) 🟠

| # | Étape | Priorité | Temps estimé | Objectif |
|---|---|---|---|---|
| 6 | Rédiger les contenus Terms & Privacy complets | HAUTE | 3–5h | Conformité légale Google Play et App Store |
| 7 | Héberger une version web des Terms & Privacy | HAUTE | 1–2h | URL publique requise par les stores |
| 8 | Configurer les variables env production | HAUTE | 2–3h | `EXPO_PUBLIC_API_BASE_URL`, `LIVEKIT_WS_URL`, etc. |
| 9 | Build EAS Android preview + test sur appareil réel | HAUTE | 3–5h | Valider la chaîne de build native |
| 10 | Valider les credentials MaxiCash et Flutterwave prod | HAUTE | 1–2h | Paiements fonctionnels en production |

### PHASE 3 — Essentielle (Semaine 2–3) 🟡

| # | Étape | Priorité | Temps estimé | Objectif |
|---|---|---|---|---|
| 11 | Configurer Firebase/FCM pour notifications Android | HAUTE | 2–3h | Push notifications Android |
| 12 | Ajouter `google-services.json` et `google-services-key.json` | HAUTE | 1h | Firebase Android + soumission Play Store |
| 13 | Configurer serveur PHP de production (VPS ou hébergement) | HAUTE | 4–8h | Sortir de XAMPP local |
| 14 | Déployer Socket.IO Node.js en production | HAUTE | 2–4h | Temps réel sur serveur distant |
| 15 | Déployer AI Services Python en production | HAUTE | 2–4h | Recommandations IA en prod |
| 16 | Planifier les crons (commandes expirées, backups MySQL) | MOYENNE | 1h | Opérations automatiques |
| 17 | Exécuter `scripts/validate-production-stack.php` | HAUTE | 30 min | Valider toute la stack prod |

### PHASE 4 — Lancement Android (Semaine 3–4) ✅

| # | Étape | Priorité | Temps estimé | Objectif |
|---|---|---|---|---|
| 18 | Build EAS production Android AAB | HAUTE | 1–2h | `eas build --platform android --profile production` |
| 19 | Préparer fiches Google Play (captures, descriptions, icônes) | HAUTE | 3–5h | Dossier de soumission complet |
| 20 | Soumettre sur Google Play (track internal → production) | HAUTE | 1–2h | `eas submit --platform android` |
| 21 | Tests utilisateurs internes (bêta Google Play) | HAUTE | 3–7 jours | Validation avant publication publique |

### PHASE 5 — iOS (Semaine 4–8) 🍎

| # | Étape | Priorité | Temps estimé | Objectif |
|---|---|---|---|---|
| 22 | Acquérir le compte Apple Developer (99 $/an) | HAUTE | 1–3 jours (validation) | Prérequis absolu |
| 23 | Prebuild iOS sur macOS : `npx expo prebuild --platform ios` | HAUTE | 2–4h | Générer `ios/` |
| 24 | Configurer APNs (push iOS) dans App Store Connect | HAUTE | 1–2h | Push iOS |
| 25 | Renseigner credentials Apple dans `eas.json` | HAUTE | 30 min | `appleId`, `ascAppId`, `appleTeamId` |
| 26 | Ajouter `GoogleService-Info.plist` | HAUTE | 1h | Firebase iOS |
| 27 | Build EAS production iOS | HAUTE | 2–4h | `eas build --platform ios --profile production` |
| 28 | Préparer fiches App Store (captures iPhone 6.7" et 6.1") | HAUTE | 3–5h | Obligatoires pour soumission |
| 29 | Soumettre App Store Connect | HAUTE | 1–2h | `eas submit --platform ios` |
| 30 | Passer la review Apple (24–72h) | — | 1–3 jours | Délai Apple incompressible |

### PHASE 6 — Amélioration continue (Post-lancement) 🟢

| # | Étape | Priorité | Temps estimé | Objectif |
|---|---|---|---|---|
| 31 | Ajouter Jest + @testing-library/react-native | MOYENNE | 2–3 jours | Tests unitaires contextes et HTTP |
| 32 | Configurer Sentry pour le monitoring d'erreurs | MOYENNE | 2–4h | Alertes prod en temps réel |
| 33 | Optimiser les assets (logo1.png, images IA, vidéos test) | MOYENNE | 2–3h | Réduire la taille du bundle |
| 34 | Supprimer le code mort (AuthScreen.tsx, ApiContext.tsx, etc.) | FAIBLE | 1–2h | Nettoyer le codebase |
| 35 | Augmenter timeout HTTP pour connexions lentes (Afrique) | MOYENNE | 30 min | 3.5s → 8s, avec retry |
| 36 | Implémenter la recherche vocale | MOYENNE | 3–5h | Fonctionnalité attendue dans UI |
| 37 | Enrichir SearchResultsScreen | MOYENNE | 2–4h | Écran actuel trop léger |
| 38 | Enrichir NotificationsScreen | FAIBLE | 2–3h | Expérience notifications |
| 39 | Désinstaller `@react-navigation/stack` (non utilisé) | FAIBLE | 15 min | Réduire le bundle |
| 40 | Tests de charge et performance réseau basse | HAUTE | 3–5 jours | Adaptation marché africain |

---

## 7. LISTE DES PROBLÈMES IDENTIFIÉS

### Critiques (Bloquent le déploiement)

| ID | Problème | Impact | Solution |
|---|---|---|---|
| C1 | Fichier `.env` avec secrets réels dans le projet | Compromission totale possible | Révoquer toutes les clés, migrer vers EAS Secrets |
| C2 | Dossier `ios/` absent | Zéro build iOS possible | `expo prebuild` sur macOS |
| C3 | Credentials Apple = placeholders dans `eas.json` | Soumission iOS impossible | Compte Apple Developer + renseigner les IDs |
| C4 | `Terms & Privacy` sans contenu légal | Rejet Play Store et App Store | Rédiger le contenu légal complet |

### Importants (À corriger avant lancement)

| ID | Problème | Impact | Solution |
|---|---|---|---|
| I1 | Variables d'env production non configurées (EAS Secrets) | App pointe vers mauvaise API en prod | Configurer `eas secret:create` pour chaque var |
| I2 | FCM/APNs non validés en build release | Push notifications ne fonctionnent pas | Configurer Firebase + tester sur appareil |
| I3 | Base de données sur XAMPP local | Non accessible en production | Migrer vers serveur MySQL cloud/VPS |
| I4 | `google-services.json` et `google-services-key.json` non confirmés | Build et soumission Android bloqués | Générer depuis Firebase Console |
| I5 | `.easignore` absent | `.env` potentiellement inclus dans build | Créer `.easignore` avec liste d'exclusions |
| I6 | XAMPP comme serveur backend | Non scalable, non sécurisé pour prod | Serveur VPS/cloud avec Apache+PHP+MySQL |

### Modérés (À corriger dans les 30 jours post-lancement)

| ID | Problème | Impact | Solution |
|---|---|---|---|
| M1 | Zéro tests unitaires React Native | Risque de régression | Ajouter Jest + @testing-library/react-native |
| M2 | Monitoring de prod absent (Sentry) | Bugs prod non détectés | Configurer `SENTRY_DSN` |
| M3 | `debug.keystore` dans le repo | Risque si repo partagé | Ajouter au `.gitignore` |
| M4 | `react-native-snap-carousel` v3 incompatible avec New Architecture | Crash potentiel | Migrer vers `react-native-reanimated-carousel` (déjà installé) |
| M5 | Socket.IO serveur dans les dépendances app | Bundle trop lourd | Déplacer dans `realtime/package.json` séparé |
| M6 | Timeout HTTP 3,5 secondes trop court | Erreurs fréquentes réseau Afrique | Augmenter à 8–12 secondes avec retry |
| M7 | Numéro support `+243 XXX XXX XXX` placeholder | UX dégradée | Remplacer par vrai numéro |

### Faibles (Améliorations)

| ID | Problème | Impact | Solution |
|---|---|---|---|
| F1 | Code mort : `AuthScreen.tsx` (705 lignes) | Confusion maintenance | Supprimer |
| F2 | `@react-navigation/stack` installé non utilisé | Bundle +quelques KB | Désinstaller |
| F3 | `ApiContext.tsx` non monté dans App.tsx | Code mort | Supprimer ou intégrer |
| F4 | 12 variantes de logos redondantes | Assets lourds | Nettoyer, garder 2–3 versions |
| F5 | `logo1.png` = 955 KB | Lenteur de chargement | Compresser < 100 KB |
| F6 | 4 vidéos MP4 identiques 595 KB (données test) | Bundle inutilement lourd | Supprimer |
| F7 | Recherche vocale : bouton présent mais stub | UX trompeuse | Implémenter ou masquer |
| F8 | Pas de paths alias TypeScript (`@/`) | Imports relatifs verbeux | Configurer dans tsconfig.json |

---

## 8. RECOMMANDATIONS TECHNIQUES

### 8.1 Sécurité (Priorité absolue)

```bash
# 1. Ajouter au .gitignore immédiatement
echo ".env" >> .gitignore
echo "android/app/debug.keystore" >> .gitignore
echo "google-services-key.json" >> .gitignore
echo "GoogleService-Info.plist" >> .gitignore

# 2. Créer .easignore
echo ".env" > .easignore
echo "node_modules" >> .easignore
echo "android" >> .easignore
echo "*.log" >> .easignore
echo "api_php/cache" >> .easignore

# 3. Migrer les secrets vers EAS
eas secret:create --scope project --name NOURU_JWT_SECRET --value "NOUVELLE_VALEUR"
eas secret:create --scope project --name OPENAI_API_KEY --value "NOUVELLE_CLE"
# ... répéter pour chaque secret
```

### 8.2 Environnements de production

```bash
# Configurer l'URL de l'API de production
eas secret:create --scope project --name EXPO_PUBLIC_API_BASE_URL --value "https://api.kimrah.com"

# Variables LiveKit
eas secret:create --scope project --name LIVEKIT_API_KEY --value "..."
eas secret:create --scope project --name LIVEKIT_API_SECRET --value "..."
eas secret:create --scope project --name LIVEKIT_WS_URL --value "wss://..."
```

### 8.3 Build et déploiement Android

```bash
# Étape 1 : Build de test
eas build --platform android --profile preview

# Étape 2 : Installer l'APK sur appareil de test
# Télécharger depuis EAS + adb install nouru.apk

# Étape 3 : Build de production
eas build --platform android --profile production

# Étape 4 : Soumission
eas submit --platform android
```

### 8.4 Correction de la dépendance incompatible

```bash
# react-native-snap-carousel est incompatible avec New Architecture
# Elle est déjà remplacée par react-native-reanimated-carousel (installée)
# Désinstaller l'ancienne :
npm uninstall react-native-snap-carousel
npm uninstall @react-navigation/stack  # non utilisée
```

### 8.5 Timeout HTTP pour le marché Afrique/RDC

Dans `src/api/http.ts`, changer le timeout de 3 500ms à 10 000ms :
```typescript
const DEFAULT_TIMEOUT_MS = 10_000; // était 3500
```

### 8.6 Base de données de production

Migrer vers un hébergeur supportant PHP 8.1+ et MySQL 8 :
1. **Option économique :** Hostinger / o2switch / OVH VPS (15–30 €/mois)
2. **Option scalable :** PlanetScale (MySQL compatible), AWS RDS
3. Exécuter toutes les migrations en ordre dans `scripts/`
4. Configurer la connexion dans le fichier de config PHP de production

---

## ANNEXE A — Récapitulatif des fichiers et tailles clés

| Fichier | Lignes | Taille estimée | État |
|---|---|---|---|
| OngleHomeLanding.tsx | 3 914 | ~160 KB | ✅ |
| HomeScreen.tsx | 3 923 | ~165 KB | ✅ |
| AuthScreenVisual.tsx | 2 954 | ~120 KB | ✅ |
| ProductDetailsScreen.tsx | 2 273 | ~95 KB | ✅ |
| BoutiqueScreen.tsx | 2 051 | ~85 KB | ✅ |
| RootTabs.tsx | 1 578 | ~65 KB | ✅ |
| AuthContext.tsx | 877 | ~36 KB | ✅ |
| http.ts | 341 | ~14 KB | ✅ |
| TermsScreen.tsx | 79 | ~3 KB | ❌ (squelette) |
| PrivacyPolicyScreen.tsx | 99 | ~4 KB | ❌ (squelette) |

## ANNEXE B — Technologies utilisées

| Couche | Technologie | Version | Statut |
|---|---|---|---|
| Mobile | React Native | 0.81.5 | ✅ Récent |
| Framework | Expo | SDK 54 | ✅ Récent |
| Langage | TypeScript | 5.9.2 | ✅ Récent |
| Backend | PHP | 8.x (XAMPP) | ✅ |
| Base de données | MySQL | 8 (XAMPP) | 🟡 À migrer prod |
| Temps réel | Socket.IO | 4.8.3 | ✅ |
| Live video | LiveKit | 2.19.0 | ✅ |
| IA | Python (OpenAI) | — | ✅ |
| Auth | JWT + Session PHP | — | ✅ |
| Paiements | MaxiCash + Flutterwave | — | 🟡 Prod à valider |
| Build | EAS Build | CLI ≥ 12 | ✅ |

---

*Rapport généré pour NOURU App — com.kimrah.nouru — v1.0.0*  
*Chef de projet technique senior — Audit du 18 juillet 2026*
