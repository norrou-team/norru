# 🔍 AUDIT COMPLET NOURU — 24 Juin 2026

> **Projet** : NOURU — Marketplace e-commerce avec Live Commerce (RDC)
> **Stack** : Expo/React Native 54 + PHP/MySQL + Socket.IO + LiveKit + IA Python
> **Chemin** : `C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\nouru_\app`
> **Audit précédent** : [13-audit-deploiement-100pct-2026-06-16.md](13-audit-deploiement-100pct-2026-06-16.md)
> **Score de départ déclaré** : 58%

---

## 📊 SYNTHÈSE EXÉCUTIVE

### Scores globaux

| Dimension | Score actuel | Évolution | Commentaire |
|-----------|:-----------:|:---------:|-------------|
| **Fonctionnalités produit** | **~62%** | ↗ depuis 58% | Code massif présent, flux partiellement branchés |
| **Déploiement production** | **~38%** | → stagnant | Aucune infra prod, secrets vides, 0 tests auto |
| **Score moyen pondéré** | **~52%** | — | Très en deçà du seuil de déploiement (85%) |

### Verdict immédiat

```
╔══════════════════════════════════════════════════════════════════╗
║  ❌ NON DÉPLOYABLE EN PRODUCTION — 27 POINTS CRITIQUES OUVERTS ║
║  🟡 BETA LAN POSSIBLE — après npm install + .env local         ║
║  ⏱️  ESTIMATION : 6–10 semaines pour 100% production            ║
╚══════════════════════════════════════════════════════════════════╝
```

---

## 🚨 ALERTES CRITIQUES — ACTIONS IMMÉDIATES

> [!CAUTION]
> **7 vulnérabilités bloquantes** identifiées dans cette analyse. Chacune doit être corrigée AVANT tout déploiement public.

### 1. 🔑 SECRETS EXPOSÉS DANS `.env` (CRITIQUE)

| Secret | Fichier | Risque |
|--------|---------|--------|
| `NOURU_SMTP_PASSWORD=jitz vxei ofso hise` | `.env` L24 | **Mot de passe Gmail App Password exposé en clair** |
| `MAXICASH_MERCHANT_ID=da32d20ab7ab4b05...` | `.env` L36 | Identifiant marchand MaxiCash exposé |
| `MAXICASH_MERCHANT_PASSWORD=7b724536a224...` | `.env` L37 | **Mot de passe marchand exposé** |
| `NOURU_SECURITY_PEPPER=0365e382...` | `.env` L33 | Pepper cryptographique exposé |
| `GOOGLE_OAUTH_CLIENT_SECRET=GOCSPX-...` | `.env` L52 | **Secret OAuth Google exposé** |
| `NOURU_REALTIME_INTERNAL_SECRET=4704b152...` | `.env` L49 | Secret interne Socket.IO |
| `NOURU_REALTIME_TOKEN_SECRET=4704b152...` | `.env` L50 | **Identique au secret interne** (réutilisation de secret) |

**Action immédiate** :
1. Révoquer le mot de passe Gmail App (`jitz vxei ofso hise`) dans les paramètres Google
2. Régénérer tous les secrets compromis
3. Ajouter `.env` au `.gitignore` AVANT tout commit
4. Ne JAMAIS réutiliser le même secret pour 2 usages différents

### 2. 🌐 CORS `Access-Control-Allow-Origin: *` — 50+ FICHIERS

**50+ fichiers PHP** utilisent `Access-Control-Allow-Origin: *`, dont des endpoints critiques :

| Endpoint | Type de données exposées |
|----------|--------------------------|
| `api_payment_gateway.php` | **Données de paiement** |
| `api_mobile_auth.php` | **Authentification / tokens JWT** |
| `api_affiliate_wallet.php` | **Portefeuille financier** |
| `api_chat_send_message.php` | Messages privés |
| `ajax_login_customer.php` | **Login / credentials** |
| `api_vendor_admin_mobile.php` | Administration vendeur |
| `upload_media.php` | Upload de fichiers |
| `api_live_commerce.php` | Live commerce |

**Impact** : N'importe quel site web peut envoyer des requêtes à vos APIs et accéder aux données des utilisateurs.

### 3. 📦 `node_modules` ABSENT

Aucune dépendance installée. L'application ne peut ni démarrer, ni être buildée, ni être testée.

### 4. 🔄 GIT SANS COMMIT

Le dépôt Git est initialisé mais **0 commit** effectué. Risque de perte totale du code.

### 5. 📜 AUCUN ÉCRAN LÉGAL

- ❌ Pas de `PrivacyPolicyScreen.tsx`
- ❌ Pas de `TermsScreen.tsx`
- ❌ Pas de `DeleteAccountScreen.tsx`
- ❌ Aucun endpoint API de suppression de compte

> [!WARNING]
> **Apple et Google REJETTENT** systématiquement les apps sans politique de confidentialité et sans suppression de compte. C'est un bloquant store à 100%.

### 6. 🧪 ZÉRO TEST AUTOMATISÉ

- ❌ Pas de Jest dans `devDependencies`
- ❌ Pas de script `test` dans `package.json`
- ❌ Pas de fichiers `*.test.tsx` / `*.spec.ts`
- ❌ Pas de CI/CD (GitHub Actions)
- ❌ Pas de Detox / Maestro pour E2E

### 7. 🏗️ DDL DANS LES ENDPOINTS (29 fichiers)

**29 fichiers PHP** contiennent des `CREATE TABLE` directement dans le code des endpoints API. Cela signifie que chaque requête API peut potentiellement créer ou modifier la structure de la base de données.

---

## 📋 AUDIT DÉTAILLÉ PAR DOMAINE (16 domaines)

### Score détaillé

| # | Domaine | Score | Sévérité écart | Priorité |
|:-:|---------|:-----:|:--------------:|:--------:|
| A | Environnement dev/build | **25%** | 🔴 Critique | P0 |
| B | Backend PHP production | **55%** | 🔴 Critique | P0 |
| C | Auth & identité | **60%** | 🟠 Majeur | P0 |
| D | Catalogue & accueil | **82%** | 🟢 Mineur | P1 |
| E | Panier, commande, paiement | **55%** | 🔴 Critique | P0 |
| F | Dashboard fournisseur | **75%** | 🟡 Modéré | P1 |
| G | Live commerce (LiveKit) | **50%** | 🟠 Majeur | P1 |
| H | Realtime Socket.IO | **55%** | 🟡 Modéré | P1 |
| I | Chat & notifications | **48%** | 🟠 Majeur | P1 |
| J | IA & recommandations | **45%** | 🟡 Modéré | P2 |
| K | Admin plateforme | **25%** | 🟠 Majeur | P2 |
| L | Sécurité & conformité | **20%** | 🔴 **CRITIQUE** | **P0** |
| M | Performance (RDC / 3G) | **40%** | 🟡 Modéré | P1 |
| N | Tests & QA | **5%** | 🔴 **CRITIQUE** | **P0** |
| O | Release stores (EAS) | **28%** | 🔴 Critique | P0 |
| P | Ops & monitoring | **12%** | 🟠 Majeur | P1 |

---

### A. Environnement Dev & Build — 25% 🔴

#### ✅ Ce qui existe
- `package.json` avec 30+ dépendances Expo 54, React Native 0.81.5
- `eas.json` avec 4 profils build (development, preview, production, production-apk)
- `app.json` correctement configuré (bundle ID `com.kimrah.nouru`, permissions, plugins LiveKit)
- `.env.example` et `.env.production.example` documentés
- `tsconfig.json` basique
- Scripts npm : `start`, `typecheck`, `realtime`, `ai:*`, `build:*`

#### ❌ Ce qui manque
| Élément | Impact | Effort |
|---------|--------|--------|
| `npm install` jamais exécuté | Bloquant total | 5 min |
| Premier commit Git | Risque perte code | 10 min |
| `.gitignore` incomplet | Secrets commités | 15 min |
| Compte Expo/EAS lié | Pas de build cloud | 30 min |
| Dev build testé sur device | LiveKit impossible dans Expo Go | 2h |
| `.easignore` pour gros fichiers | Build timeout (CSV 352 Mo) | 15 min |

---

### B. Backend PHP & Base de données — 55% 🔴

#### ✅ Ce qui existe
- ~45+ endpoints PHP dans `api_php/` et `api/endpoints/php/`
- Paiement : `api_payment_gateway.php`, gateways MaxiCash/Flutterwave
- Auth : `api_mobile_auth.php`, refresh tokens
- Live commerce : `api_live_commerce.php` (très complet)
- Chat : `api_chat_send_unified.php`, `api_conversations_list.php`
- Dashboard vendeur : coupons, marketing, branding, auto-reply
- Finance : `_commerce_finance.php` avec audit trail
- Accueil intelligent v2 : `api_home_mobile.php`
- Migrations partielles dans `scripts/`

#### ❌ Ce qui manque (pour production)
| Élément | Sévérité | Détail |
|---------|----------|--------|
| **Serveur production** | 🔴 | Pas de VPS/cloud provisionné |
| **CORS restrictif** | 🔴 | 50+ fichiers avec `*` |
| **Rate limiting** | 🔴 | Aucun — vulnérable au brute-force |
| **DDL séparés des endpoints** | 🟠 | 29 fichiers avec `CREATE TABLE` inline |
| **Middleware centralisé** | 🟠 | Pas de vérification JWT/rôle unifiée |
| **Masquage erreurs SQL** | 🟠 | Messages d'erreur PDO exposés |
| **Backup automatique MySQL** | 🔴 | Aucune procédure |
| **PM2 / systemd** | 🟠 | Socket.IO et workers non supervisés |
| **Health checks** | 🟡 | Pas de `/health` endpoint |
| **SSL/HTTPS** | 🔴 | Développement en HTTP localhost |

---

### C. Authentification & Identité — 60% 🟠

#### ✅ Ce qui existe
- Login/inscription client & fournisseur
- Reset password avec OTP
- JWT mobile avec SecureStore
- OAuth Google/Apple préparé (`oauthClient.ts`, endpoints PHP)
- Biométrie prévue (`expo-local-authentication` installé)
- Historique de connexion
- `auth-service/` Node.js avec `server.js`

#### ❌ Ce qui manque
| Élément | Sévérité |
|---------|----------|
| `NOURU_JWT_SECRET` vide (L20 de `.env`) | 🔴 **CRITIQUE** — tokens non signés |
| OAuth Client IDs Android/iOS manquants | 🔴 Bloquant store |
| Apple Sign-In non testé | 🔴 **Obligatoire iOS** |
| SMTP production pour vérification email | 🟠 |
| SMS OTP production (pas de webhook configuré) | 🟠 |
| Vérification JWT sur tous endpoints sensibles | 🔴 |
| Écran gestion des sessions/appareils | 🟡 |
| Rate limiting sur login (anti brute-force) | 🔴 |

---

### D. Catalogue & Accueil — 82% 🟢

#### ✅ Ce qui existe (le plus avancé)
- Accueil intelligent v2 avec profils visiteur/nouveau/actif
- Recherche smart, tracking événements
- Boutiques, produits, wishlist, panier, catégories dynamiques
- `HomeScreen.tsx` (142 Ko — très riche)
- `ProductDetailsScreen.tsx` (101 Ko)
- `StoresScreen.tsx` avec carte et filtres
- `BoutiqueScreen.tsx` (91 Ko)

#### ❌ Ce qui manque
| Élément | Sévérité |
|---------|----------|
| Mock data dans `BoutiqueScreen.tsx` | 🟡 |
| Pagination/infinite scroll uniforme | 🟡 |
| Cache offline catalogue (important RDC) | 🟠 |
| Tests E2E navigation produit → panier | 🟡 |

---

### E. Panier, Commande & Paiement — 55% 🔴

#### ✅ Ce qui existe
- Flux checkout dans `CartScreen.tsx` (54 Ko)
- MaxiCash (Mobile Money RDC) + Flutterwave (cartes)
- `api_payment_gateway.php` : intents, webhooks, signature Flutterwave
- Realtime `payment:status` après confirmation
- UI coupon dans le panier
- Module `paiment/` avec gateways, donation, success/cancel/decline pages

#### ❌ Ce qui manque
| Élément | Sévérité | Détail |
|---------|----------|--------|
| **Credentials sandbox testés** | 🔴 | MaxiCash en testbed, Flutterwave vide |
| **Test E2E paiement réel** | 🔴 | Jamais testé bout en bout |
| **Réservation stock atomique** | 🔴 | Pas de `SELECT ... FOR UPDATE` |
| **Rollback stock si paiement échoué** | 🔴 | Stock décrémenté sans retour |
| **Facture PDF** | 🟠 | Non implémenté |
| **Webhook MaxiCash signé** | 🔴 | `NOURU_ALLOW_UNSIGNED_MAXICASH_WEBHOOKS=0` mais secret à valider |
| **Retours / remboursements** | 🟠 | Aucune logique |
| **COD (paiement livraison)** | 🟡 | Optionnel marché RDC |
| **Cron expiration commandes** | 🟠 | Script existe mais pas en production |

---

### F. Dashboard Fournisseur — 75% 🟡

#### ✅ Ce qui existe
- `DashboardScreen.tsx` (63 Ko) avec 11+ sous-écrans
- APIs : coupons, fidélité, marketing, branding, auto-reply, livraison
- Publication produit avec upload média (`PublishProductScreen.tsx` 65 Ko)
- `MyProductsScreen.tsx` (29 Ko)
- Modules organisés : `src/modules/vendor/`

#### ❌ Ce qui manque
| Élément | Sévérité |
|---------|----------|
| Export PDF/Excel commandes | 🟡 |
| Analytics conversion / panier moyen | 🟡 |
| Permissions fines par action | 🟠 |
| Tests API d'écriture | 🟡 |

---

### G. Live Commerce — 50% 🟠

#### ✅ Ce qui existe
- `LiveScreen.tsx` (93 Ko) et `VendorLiveScreen.tsx` (82 Ko)
- Module `src/modules/live/`
- API `api_live_commerce.php` très complète (stats, chat, interventions, replay)
- Services PHP LiveKit : token, room, webhook
- Fallback expo-av si LiveKit indisponible
- Plugin `@livekit/react-native-expo-plugin` dans `app.json`

#### ❌ Ce qui manque
| Élément | Sévérité |
|---------|----------|
| **LiveKit Cloud non configuré** | 🔴 `LIVEKIT_*` tous vides |
| **Dev build EAS obligatoire** | 🔴 Expo Go ne supporte pas WebRTC |
| Test réel 2 appareils | 🔴 Jamais testé |
| Reconnexion après perte réseau | 🟠 |
| Egress/enregistrement replay | 🟡 |

---

### H. Realtime Socket.IO — 55% 🟡

#### ✅ Ce qui existe
- `realtime/socket-server.js` (11 Ko) avec rooms, tokens HMAC
- Événements live + commerce (payment, order, affiliate)
- Health endpoint
- Publish interne PHP → Socket

#### ❌ Ce qui manque
| Élément | Sévérité |
|---------|----------|
| Déploiement `wss://` production | 🔴 |
| Redis adapter multi-instances | 🟠 |
| Authentification JWT socket côté client | 🟠 |
| Persistance stats live en base | 🟡 |

---

### I. Chat & Notifications — 48% 🟠

#### ✅ Ce qui existe
- `ConversationsScreen.tsx` (63 Ko) — écran de messagerie
- `NotificationsScreen.tsx` (20 Ko)
- APIs : conversations, messages, envoi, archivage, upload média
- Push token Expo sauvegardé (`api_save_push_token.php`)
- Hook `useRealtimeInbox.ts` (14 Ko)

#### ❌ Ce qui manque
| Élément | Sévérité |
|---------|----------|
| **FCM/APNs production** | 🔴 Pas de `google-services.json` |
| Deep links push → conversation/commande/live | 🟠 |
| Accusés de réception (envoyé/reçu/lu) | 🟠 |
| Badges iOS/Android testés | 🟡 |
| Préférences notifications utilisateur | 🟡 |
| Modération anti-spam | 🟡 |

---

### J. IA & Recommandations — 45% 🟡

#### ✅ Ce qui existe
- `ai_services/` avec FastAPI, worker embeddings
- Proxy PHP `api_ai_search.php`
- Client TypeScript `aiSearch.ts`
- Accueil v2 utilise moteur PHP (fonctionne sans Python)
- Scripts de génération de recommandations

#### ❌ Ce qui manque
| Élément | Sévérité |
|---------|----------|
| Worker Python non déployé en production | 🟡 |
| Recherche IA visible dans UI principale | 🟡 |
| Monitoring worker + retries | 🟡 |

> [!NOTE]
> L'IA est un "nice to have" pour la beta. Le moteur PHP natif peut suffire pour le lancement.

---

### K. Admin Plateforme — 25% 🟠

#### ✅ Ce qui existe
- `AdminDashboardScreen.tsx` basique
- Rôle admin dans la navigation
- `src/admin_nouru/` directory

#### ❌ Ce qui manque
| Élément | Sévérité |
|---------|----------|
| CRUD utilisateurs | 🟠 |
| CRUD boutiques + modération | 🟠 |
| KYC / vérification vendeurs | 🟠 |
| Gestion litiges / remboursements | 🟠 |
| Dashboard sécurité / logs admin | 🟡 |

> [!TIP]
> **Recommandation** : Masquer le panel admin de l'app mobile pour la beta. Utiliser phpMyAdmin + scripts PHP pour l'administration. Un admin web séparé viendra après.

---

### L. Sécurité & Conformité — 20% 🔴 **LE PLUS CRITIQUE**

#### ✅ Ce qui existe
- PDO pour les requêtes SQL
- SecureStore pour les tokens mobiles
- Timeouts HTTP configurés
- `ErrorBoundary.tsx` basique

#### ❌ Ce qui manque — INVENTAIRE COMPLET

| # | Vulnérabilité | Sévérité | Fichiers affectés |
|:-:|---------------|:--------:|:-----------------:|
| L1 | CORS `*` sur endpoints financiers | 🔴 | 50+ fichiers |
| L2 | Secrets en clair dans `.env` commitable | 🔴 | `.env` |
| L3 | `NOURU_JWT_SECRET` vide | 🔴 | Tous les endpoints auth |
| L4 | Mêmes secrets réutilisés (L49-50) | 🟠 | `socket-server.js` |
| L5 | DDL dans endpoints (auto-create tables) | 🟠 | 29 fichiers PHP |
| L6 | Pas de rate limiting | 🔴 | Tous les endpoints |
| L7 | Pas de HTTPS en prod | 🔴 | Tout le backend |
| L8 | Pas de validation MIME uploads | 🟠 | `upload_media.php` |
| L9 | Pas de CSP / Security Headers | 🟡 | Tout le backend |
| L10 | Pas d'écran suppression compte | 🔴 | **Bloquant store** |
| L11 | Pas de politique confidentialité | 🔴 | **Bloquant store** |
| L12 | Pas de CGU | 🔴 | **Bloquant store** |
| L13 | Pas de crash reporting (Sentry) | 🟠 | Toute l'app |
| L14 | Pas d'audit log complet | 🟡 | Actions sensibles |
| L15 | Erreurs SQL non masquées | 🟠 | Endpoints PHP |

---

### M. Performance RDC / 3G — 40% 🟡

#### ✅ Ce qui existe
- Timeouts courts, fallback URL API
- Profil low-bandwidth LiveKit prévu
- Images adaptatives en partie

#### ❌ Ce qui manque
| Élément | Impact RDC |
|---------|-----------|
| Compression images à l'upload | ⚡ Critique réseau lent |
| CDN images | ⚡ Latence |
| Cache offline avec TTL | ⚡ Mode déconnecté fréquent |
| Mode low-data automatique | ⚡ Économie data |
| Tests sur Android entrée de gamme | ⚡ RAM limitée |
| Lazy loading images | ⚡ Réduction temps chargement |

---

### N. Tests & QA — 5% 🔴 **QUASI INEXISTANT**

#### ✅ Ce qui existe
- `test-smart-home.php` (script manuel)
- `test-auth-refresh.js` (script manuel)
- `test-order-guardrails.php` (script manuel)
- `ErrorBoundary.tsx` (catch erreurs UI)

#### ❌ Ce qui manque
| Élément | Priorité |
|---------|----------|
| **Jest** non installé (`devDependencies`) | 🔴 |
| **Aucun fichier de test** `.test.tsx` / `.spec.ts` | 🔴 |
| **Pas de script npm `test`** | 🔴 |
| React Native Testing Library | 🔴 |
| E2E Maestro ou Detox | 🟠 |
| CI GitHub Actions | 🔴 |
| Coverage report | 🟡 |
| Checklist QA manuelle structurée | 🟠 |
| Tests concurrence stock | 🔴 |

---

### O. Release Stores EAS — 28% 🔴

#### ✅ Ce qui existe
- Config Expo/EAS de base
- Icônes et splash configurés
- 4 profils build EAS
- Bundle ID et permissions déclarés
- Plugin LiveKit déclaré

#### ❌ Ce qui manque

| Élément | Fichier | État |
|---------|---------|:----:|
| Google Play Service Account Key | `google-services-key.json` | ❌ |
| Apple Developer ID réel | `eas.json` L59 | ❌ `your-apple-id@example.com` |
| ASC App ID | `eas.json` L60 | ❌ `YOUR_APP_STORE_CONNECT_APP_ID` |
| Apple Team ID | `eas.json` L61 | ❌ `YOUR_TEAM_ID` |
| Firebase / FCM configuré | `google-services.json` | ❌ |
| Apple Push Key | iOS push prod | ❌ |
| Privacy Policy URL | Stores | ❌ |
| Screenshots store | — | ❌ |
| Build preview interne | EAS preview | ❌ Jamais généré |
| Build production store | EAS production | ❌ Jamais généré |
| Fiche Google Play | Play Console | ❌ |
| Fiche App Store | App Store Connect | ❌ |

---

### P. Ops & Monitoring — 12% 🟠

#### ✅ Ce qui existe
- Logs de debug basiques (`analytics_debug.log`, `activity_debug.log`)

#### ❌ Ce qui manque
| Élément | Priorité |
|---------|----------|
| **Sentry / Crashlytics** | 🔴 |
| Logs centralisés serveur | 🟠 |
| Uptime monitoring API | 🟠 |
| Runbook incident | 🟡 |
| Backup DB automatisé + test restore | 🔴 |
| Alertes (disk, CPU, service down) | 🟠 |
| PM2 ecosystem.config.js | 🟡 |

---

## 📐 ARCHITECTURE — INVENTAIRE DES FICHIERS

### Application Mobile (Expo/React Native)

| Catégorie | Fichiers | Poids total | Qualité |
|-----------|:--------:|:-----------:|:-------:|
| Screens | 18 fichiers | ~1.1 Mo | 🟡 Gros fichiers, refactoring nécessaire |
| Components | 7 + 4 sous-dossiers | ~52 Ko | 🟢 Bien structuré |
| Navigation | 1 fichier (RootTabs.tsx) | 53 Ko | 🟠 Monolithique |
| Hooks | 2 fichiers | 17 Ko | 🟢 Correct |
| Contexts | 6 fichiers | 15 Ko | 🟢 Bien séparé |
| Utils | 4 fichiers | 6 Ko | 🟡 Peu d'utilitaires |
| i18n | 1 fichier (translations.ts) | 25 Ko | 🟠 Fichier unique → à splitter |
| Config | 2 fichiers | 7 Ko | 🟢 Correct |
| API clients | 6 fichiers | 50 Ko | 🟢 Bien structuré |
| Modules | 3 dossiers (home, live, vendor) | Variable | 🟢 Bonne modularisation |
| Types | 1 dossier | Variable | 🟡 À enrichir |

### Écrans les plus volumineux (dette technique)

| Écran | Taille | Recommandation |
|-------|:------:|----------------|
| `HomeScreen.tsx` | **142 Ko** | ⚠️ Splitter en 5-6 composants |
| `AuthScreenVisual.tsx` | **119 Ko** | ⚠️ Splitter auth steps |
| `ProductDetailsScreen.tsx` | **101 Ko** | ⚠️ Extraire sections |
| `LiveScreen.tsx` | **93 Ko** | ⚠️ Extraire chat/reactions |
| `BoutiqueScreen.tsx` | **91 Ko** | ⚠️ Extraire produits/avis |
| `VendorLiveScreen.tsx` | **82 Ko** | ⚠️ Extraire contrôles |
| `PublishProductScreen.tsx` | **65 Ko** | 🟡 Acceptable |
| `ConversationsScreen.tsx` | **63 Ko** | 🟡 Acceptable |
| `DashboardScreen.tsx` | **63 Ko** | 🟡 Acceptable |
| `RootTabs.tsx` | **53 Ko** | ⚠️ Navigation monolithique |

### Backend PHP

| Catégorie | Localisation | Fichiers |
|-----------|-------------|:--------:|
| API endpoints mobile | `nouru_/app/api_php/` | ~30+ |
| API endpoints web | `api/endpoints/php/` | ~15+ |
| Paiement | `nouru_/app/paiment/` | 31 fichiers |
| LiveKit | `livekit/`, `livekite/` | ~20+ |
| Cron jobs | `cron/` | ~5 |
| Scripts migration | `nouru_/app/scripts/` | ~8 |

### Services Node.js

| Service | Fichier | Rôle |
|---------|---------|------|
| Auth Service | `auth-service/src/server.js` (10 Ko) | JWT, refresh, OAuth |
| Socket.IO | `realtime/socket-server.js` (11 Ko) | WebSocket temps réel |

### Services Python (IA)

| Service | Dossier | Rôle |
|---------|---------|------|
| AI Services | `nouru_/app/ai_services/` | Embeddings, recherche sémantique |
| API Search v2 | `api_search_v2.py` (74 Ko) | Moteur de recherche avancé |

---

## 📊 VARIABLES D'ENVIRONNEMENT — AUDIT COMPLET

### État actuel du `.env` (54 lignes)

| Variable | Valeur | État |
|----------|--------|:----:|
| `EXPO_PUBLIC_APP_ENV` | `development` | ✅ |
| `EXPO_PUBLIC_DEV_PC_IP` | vide | 🟡 |
| `EXPO_PUBLIC_API_BASE_URL` | vide | 🔴 |
| `EXPO_PUBLIC_DEBUG_MODE` | `true` | 🟡 Dev only |
| `EXPO_PUBLIC_LIVEKIT_URL` | vide | 🔴 |
| `LIVEKIT_*` (3 vars) | vides | 🔴 |
| `EXPO_PUBLIC_GOOGLE_WEB_CLIENT_ID` | rempli | ✅ |
| `EXPO_PUBLIC_GOOGLE_ANDROID_CLIENT_ID` | vide | 🔴 |
| `EXPO_PUBLIC_GOOGLE_IOS_CLIENT_ID` | vide | 🔴 |
| `EXPO_PUBLIC_FACEBOOK_CLIENT_ID` | vide | 🟡 |
| `EXPO_PUBLIC_APPLE_*` (2 vars) | vides | 🔴 |
| `EXPO_PUBLIC_AUTH_SERVICE_BASE_URL` | vide | 🔴 |
| `NOURU_JWT_SECRET` | vide | 🔴 **CRITIQUE** |
| `NOURU_SMTP_*` | remplis (Gmail) | 🟠 Secret exposé |
| `MAXICASH_*` | remplis (testbed) | 🟠 Secret exposé |
| `FLW_SECRET_KEY` | vide | 🔴 |
| `FLW_SECRET_HASH` | vide | 🔴 |
| `NOURU_REALTIME_*` | remplis | 🟠 Secrets identiques |
| `GOOGLE_OAUTH_CLIENT_SECRET` | rempli | 🔴 **Secret exposé** |

**Bilan** : 12 variables vides critiques, 6 secrets exposés, 2 secrets réutilisés.

---

## 🗺️ GUIDE COMPLET DE DÉPLOIEMENT — DE 58% À 100%

### Vue d'ensemble des phases

```mermaid
gantt
    title Plan de déploiement NOURU → 100%
    dateFormat  YYYY-MM-DD
    section Phase 0
    Déblocage immédiat       :p0, 2026-06-25, 3d
    section Phase 1
    Sécurité critique        :p1, after p0, 7d
    section Phase 2
    Backend production       :p2, after p1, 7d
    section Phase 3
    Paiement validé          :p3, after p2, 7d
    section Phase 4
    Auth & OAuth             :p4, after p2, 7d
    section Phase 5
    LiveKit & dev build      :p5, after p4, 10d
    section Phase 6
    Conformité & légal       :p6, after p5, 5d
    section Phase 7
    Tests & QA               :p7, after p3, 14d
    section Phase 8
    Release stores           :p8, after p6, 7d
    section Phase 9
    Ops & monitoring         :p9, after p8, 7d
```

---

### PHASE 0 — DÉBLOCAGE IMMÉDIAT (1-3 jours)

> [!IMPORTANT]
> **RIEN D'AUTRE ne peut avancer tant que cette phase n'est pas terminée.**

```
[ ] P0-1  npm install && npm run typecheck
          → Vérifier 0 erreur TypeScript
          → S'assurer que node_modules/ existe (~500 Mo)

[ ] P0-2  Sécuriser les secrets IMMÉDIATEMENT
          → Révoquer le Gmail App Password (jitz vxei ofso hise)
          → Créer un nouveau mot de passe d'application Gmail
          → Régénérer le Google OAuth Client Secret
          → Générer un NOURU_JWT_SECRET fort (64 chars aléatoires)
          → Générer des secrets DIFFÉRENTS pour REALTIME_INTERNAL et TOKEN

[ ] P0-3  Git commit initial
          → Créer .gitignore complet :
            .env
            .env.production
            node_modules/
            *.log
            .expo/
            .expo-export-*/
            dist-*/
            google-services.json
            GoogleService-Info.plist
            google-services-key.json
            *.CSV
            *.CSV.zip
            __pycache__/
            .venv/
            *.pyc
            tmp/
            uploads/
            rustup-init.exe
            analytics_debug.log
            live_events.log
          → git add . && git commit -m "Initial commit - NOURU beta"

[ ] P0-4  Remplir .env local minimal
          → EXPO_PUBLIC_API_BASE_URL=http://<IP_LOCAL>/00/htdocs/EVANTO/KIMRAH/nouru_/app/api_php
          → NOURU_JWT_SECRET=<secret_64_chars>
          → EXPO_PUBLIC_AUTH_SERVICE_BASE_URL=http://<IP_LOCAL>:4000

[ ] P0-5  Test mobile LAN
          → npm start → scanner QR → vérifier écran d'accueil
          → Naviguer : Home → Boutiques → Produit → Panier

[ ] P0-6  Exécuter migrations SQL locales
          → php scripts/migrate-smart-home.php
          → php scripts/apply-2026-06-12-upgrade.php (si existant)

[ ] P0-7  Démarrer services locaux
          → npm run realtime (terminal séparé)
          → npm run auth:start (terminal séparé)
```

**Critère de succès Phase 0** : L'app s'ouvre sur un téléphone, affiche l'écran d'accueil, navigation fonctionnelle.

---

### PHASE 1 — SÉCURITÉ CRITIQUE (1 semaine)

> Score visé : Sécurité 20% → 55%

```
[ ] P1-1  CORS restrictif — TOUS les fichiers PHP
          → Créer api_php/cors_config.php centralisé :
            $allowed = ['https://nouru.com', 'https://api.nouru.com'];
            if (getenv('APP_ENV') === 'development') $allowed[] = '*';
          → Remplacer dans les 50+ fichiers : header("Access-Control-Allow-Origin: *")
          → Tester qu'un domaine non autorisé est bloqué

[ ] P1-2  Middleware PHP centralisé
          → Créer api_php/middleware.php :
            - Vérification JWT / session
            - Vérification rôle (client/vendeur/admin)
            - Rate limiting basique (100 req/min par IP)
            - Masquage erreurs SQL (pas de messages PDO en prod)
          → Intégrer dans chaque endpoint : require_once 'middleware.php';

[ ] P1-3  Séparer DDL des endpoints
          → Déplacer les 29 CREATE TABLE dans migrations/
          → Créer migrations numérotées : 001_xxx.sql, 002_xxx.sql...
          → Créer migrations/migrate.php qui track les versions

[ ] P1-4  Validation uploads
          → Modifier upload_media.php :
            - Vérification MIME réelle (finfo_file)
            - Limite taille : 10 Mo images, 100 Mo vidéos
            - Renommage avec hash SHA256
            - Interdire .php, .exe, .js

[ ] P1-5  Nettoyer .env
          → Créer .env.example avec placeholders
          → Vérifier .env dans .gitignore
          → git rm --cached .env (si déjà commité)
```

**Critère de succès Phase 1** : Tester un accès API sans token → erreur 401. Upload d'un `.php` → refusé.

---

### PHASE 2 — BACKEND PRODUCTION (1 semaine)

> Score visé : Backend 55% → 85%

```
[ ] P2-1  Provisionner serveur VPS (LWS)
          → VPS Starter SSD (2 vCPU, 4 Go RAM)
          → Installer : PHP 8.2+, MySQL 8, Node.js 20, Redis, Nginx, PM2

[ ] P2-2  Configurer domaines + SSL
          → api.nouru.com → hébergement mutualisé LWS (PHP)
          → auth.nouru.com → VPS port 4000 (reverse proxy Nginx)
          → ws.nouru.com → VPS port 3001 (reverse proxy WSS Nginx)
          → SSL Let's Encrypt via Certbot

[ ] P2-3  Déployer fichiers PHP
          → Uploader api_php/, paiment/, inc/, class/, function/
          → Configurer config.ini production
          → Test : curl https://api.nouru.com/api_php/api_home_mobile.php

[ ] P2-4  Exécuter migrations SQL
          → Créer base nouru_prod
          → Exécuter toutes les migrations dans l'ordre
          → Vérifier toutes les tables présentes

[ ] P2-5  Déployer Node.js sur VPS
          → scp auth-service/ et realtime/ sur le VPS
          → npm install --production
          → Configurer .env production serveur (TOUS les secrets)
          → PM2 : pm2 start auth-service/src/server.js --name nouru-auth
          → PM2 : pm2 start realtime/socket-server.js --name nouru-ws
          → pm2 save && pm2 startup

[ ] P2-6  Health checks
          → Créer endpoint /health sur chaque service
          → Vérifier : API PHP, Auth Node, Socket.IO

[ ] P2-7  Backup automatique
          → Cron : mysqldump quotidien + rotation 30 jours
          → Test : restaurer un backup sur une base de test
```

---

### PHASE 3 — PAIEMENT VALIDÉ (1 semaine)

> Score visé : Paiement 55% → 85%

```
[ ] P3-1  MaxiCash sandbox
          → Contacter MaxiCash → obtenir credentials testbed
          → Remplir .env : MAXICASH_MERCHANT_ID, PASSWORD
          → Test : créer commande → payer → vérifier statut "Payé"

[ ] P3-2  Flutterwave sandbox
          → Créer compte Flutterwave → copier Secret Key + Hash
          → Configurer webhook URL : https://api.nouru.com/...
          → Test : payer par carte test → webhook reçu → statut "Payé"

[ ] P3-3  Réservation stock atomique
          → Implémenter SELECT ... FOR UPDATE dans transaction MySQL
          → Créer table stock_reservations
          → Test : 2 utilisateurs achètent le dernier exemplaire → 1 seul réussit

[ ] P3-4  Rollback stock
          → Si paiement échoué/annulé : restaurer stock + coupon
          → Cron : nettoyer réservations expirées toutes les 5 min

[ ] P3-5  Facture PDF basique
          → Installer TCPDF : composer require tecnickcom/tcpdf
          → Générer PDF après paiement confirmé
          → Stocker dans uploads/invoices/

[ ] P3-6  Notification post-paiement
          → Client : "Votre commande #X est confirmée"
          → Vendeur : "Nouvelle commande reçue"
          → Realtime payment:status event

[ ] P3-7  Passage production (après QA sandbox OK)
          → Remplacer credentials testbed par production
          → Test : vrai paiement de 100 CDF
```

---

### PHASE 4 — AUTH & OAUTH (1 semaine)

> Score visé : Auth 60% → 90%

```
[ ] P4-1  Google OAuth réel
          → Google Cloud Console → Créer OAuth Client IDs
          → Android : SHA-1 du keystore, package com.kimrah.nouru
          → iOS : bundle ID com.kimrah.nouru
          → Web : redirect URI nouru://
          → Remplir : GOOGLE_ANDROID_CLIENT_ID, IOS_CLIENT_ID

[ ] P4-2  Apple Sign-In
          → Apple Developer → Créer App ID avec Sign In capability
          → Créer Service ID
          → Remplir : APPLE_CLIENT_ID, APPLE_SERVICE_ID
          → Tester sur iPhone physique

[ ] P4-3  SMTP production
          → Configurer SMTP (nouveau App Password Gmail ou SendGrid)
          → Test : inscription → email de vérification reçu

[ ] P4-4  OTP SMS production
          → Configurer webhook SMS (Twilio, Africa's Talking, etc.)
          → Remplir : NOURU_SMS_WEBHOOK_URL
          → Test : vérification téléphone → SMS reçu

[ ] P4-5  Audit sécurité auth
          → Vérifier JWT sur CHAQUE endpoint sensible
          → Vérifier vérification de propriété boutique
          → Tester : accéder aux données d'un autre utilisateur → refusé
```

---

### PHASE 5 — LIVEKIT & DEV BUILD (1-2 semaines)

> Score visé : Live 50% → 80%

```
[ ] P5-1  Compte LiveKit Cloud
          → https://cloud.livekit.io → créer projet
          → Copier : API Key, API Secret, WebSocket URL
          → Remplir .env : LIVEKIT_*, EXPO_PUBLIC_LIVEKIT_URL

[ ] P5-2  Dev build EAS
          → eas login + eas build:configure
          → eas build --profile development --platform android
          → Installer APK sur téléphone

[ ] P5-3  Test live réel
          → Appareil 1 (vendeur) : démarrer live
          → Appareil 2 (client) : rejoindre
          → Vérifier : vidéo, chat, réactions, produits

[ ] P5-4  Reconnexion réseau
          → Couper réseau 10s → reconnecter
          → Vérifier reprise automatique

[ ] P5-5  Preview build interne
          → eas build --profile preview --platform android
          → Distribuer APK aux beta-testeurs
```

---

### PHASE 6 — CONFORMITÉ & LÉGAL (5 jours)

> Score visé : Sécurité/Conformité 55% → 85%

```
[ ] P6-1  Politique de confidentialité
          → Créer PrivacyPolicyScreen.tsx
          → Contenu : données collectées, utilisation, partage, droits
          → Héberger aussi sur https://nouru.com/privacy

[ ] P6-2  CGU
          → Créer TermsScreen.tsx
          → Contenu : objet, inscription, vente, litiges, juridiction

[ ] P6-3  Suppression de compte
          → Créer DeleteAccountScreen.tsx
          → Endpoint API : api_delete_account.php
          → Supprimer : profil, commandes, messages, tokens, wallet
          → Conserver : factures (obligation légale 5 ans)

[ ] P6-4  Consentement
          → Checkbox CGU + Politique confidentialité à l'inscription
          → Lien vers les pages depuis ProfileScreen

[ ] P6-5  i18n compléter
          → Vérifier traductions EN, SW, LN pour les écrans principaux
          → Traduire les pages légales
```

---

### PHASE 7 — TESTS & QA (2 semaines, en parallèle)

> Score visé : Tests 5% → 50%

```
[ ] P7-1  Installer Jest
          → npm install --save-dev jest @testing-library/react-native
          → Ajouter script "test" dans package.json

[ ] P7-2  Tests unitaires critiques
          → Cart logic : ajout, suppression, calcul total
          → Auth : validation token, refresh
          → API client : requêtes, erreurs

[ ] P7-3  CI GitHub Actions
          → .github/workflows/ci.yml
          → Sur push : npm install → typecheck → test

[ ] P7-4  Checklist QA manuelle (50 scénarios)
          → Voir section "CHECKLIST QA" ci-dessous
          → Exécuter sur appareil Android physique
          → Documenter les résultats

[ ] P7-5  Test concurrence stock
          → Script simulant 10 achats parallèles (stock = 5)
          → Vérifier : jamais plus de 5 vendus
```

---

### PHASE 8 — RELEASE STORES (1 semaine)

> Score visé : Release 28% → 90%

```
[ ] P8-1  Firebase FCM
          → Créer projet Firebase "NOURU"
          → Ajouter app Android → google-services.json
          → Ajouter app iOS → GoogleService-Info.plist
          → Placer dans nouru_/app/

[ ] P8-2  Apple Push Key
          → Apple Developer → Keys → Create APNs key
          → Uploader dans Expo credentials

[ ] P8-3  Mettre à jour eas.json
          → Vrais Apple ID, ASC App ID, Team ID
          → google-services-key.json pour Play Store

[ ] P8-4  Build production
          → eas build --platform android --profile production
          → eas build --platform ios --profile production

[ ] P8-5  Soumission stores
          → Google Play Console :
            - Créer app "NOURU"
            - Fiche store (description FR/EN, screenshots, catégorie)
            - Privacy Policy URL
            - Internal testing track
          → App Store Connect :
            - Créer app "NOURU"
            - Métadonnées, captures, mots-clés
            - Soumission review

[ ] P8-6  Screenshots store
          → Captures écran HD pour chaque format requis
          → Bannière promo
```

---

### PHASE 9 — OPS & MONITORING (1 semaine)

> Score visé : Ops 12% → 70%

```
[ ] P9-1  Sentry / Crashlytics
          → Installer expo-sentry ou Firebase Crashlytics
          → Objectif : crash-free rate ≥ 99%

[ ] P9-2  Uptime monitoring
          → Configurer check toutes les 5 min :
            - API PHP ping
            - Auth service /health
            - Socket.IO /health

[ ] P9-3  Alertes
          → Email si : service down, CPU > 90%, disk > 80%

[ ] P9-4  Runbook incident
          → Documenter : que faire si paiement down, live down, DB down

[ ] P9-5  PM2 monitoring
          → pm2 monit, pm2 logs
          → Log rotation configurée
```

---

## ✅ CHECKLIST QA — DÉFINITION « 100% DÉPLOYÉ »

L'app est **100% déployée** quand **TOUS** ces tests passent sur un **build EAS production** (pas Expo Go) :

### Parcours Client (14 tests)

| # | Test | Résultat attendu | Status |
|:-:|------|-------------------|:------:|
| 1 | Inscription email + vérification OTP | Compte créé | ⬜ |
| 2 | Login Google (Android) | Connecté, profil pré-rempli | ⬜ |
| 3 | Login Apple (iOS) | Connecté | ⬜ |
| 4 | Parcourir accueil personnalisé | Sections dynamiques | ⬜ |
| 5 | Rechercher un produit | Résultats pertinents | ⬜ |
| 6 | Ouvrir fiche produit complète | Images, prix, tailles, avis | ⬜ |
| 7 | Ajouter au panier multi-boutiques | Badge panier MAJ | ⬜ |
| 8 | Checkout MaxiCash → "Payé" | Commande confirmée | ⬜ |
| 9 | Checkout Flutterwave → "Payé" | Commande confirmée | ⬜ |
| 10 | Recevoir notification push | Ouvre bon écran | ⬜ |
| 11 | Regarder live vidéo réel | Vidéo fluide | ⬜ |
| 12 | Acheter produit pendant live | Ajout panier depuis live | ⬜ |
| 13 | Chat avec vendeur | Envoi + réception | ⬜ |
| 14 | Changer langue FR → EN → SW | Traductions OK | ⬜ |

### Parcours Fournisseur (8 tests)

| # | Test | Résultat attendu | Status |
|:-:|------|-------------------|:------:|
| 15 | Devenir vendeur + créer boutique | Boutique visible | ⬜ |
| 16 | Publier produit avec photo | Produit dans catalogue | ⬜ |
| 17 | Configurer livraison | Pays/ville/frais | ⬜ |
| 18 | Créer coupon → appliquer au checkout | Réduction appliquée | ⬜ |
| 19 | Démarrer live + stats temps réel | Stats viewers | ⬜ |
| 20 | Traiter commande (changer statut) | Statut MAJ | ⬜ |
| 21 | Répondre message client | Message reçu | ⬜ |
| 22 | Dashboard métriques | Données réelles | ⬜ |

### Parcours Conformité (6 tests)

| # | Test | Résultat attendu | Status |
|:-:|------|-------------------|:------:|
| 23 | Afficher politique confidentialité | Page lisible | ⬜ |
| 24 | Afficher CGU | Page lisible | ⬜ |
| 25 | Supprimer son compte | Données effacées | ⬜ |
| 26 | Mode hors-ligne → retour en ligne | Données sync | ⬜ |
| 27 | Privacy Policy URL accessible (stores) | Page web | ⬜ |
| 28 | Aucun secret dans le repo Git | git grep sécurisé | ⬜ |

### Parcours Ops (8 tests)

| # | Test | Résultat attendu | Status |
|:-:|------|-------------------|:------:|
| 29 | API HTTPS < 500ms p95 | Performance OK | ⬜ |
| 30 | Realtime reconnecte après perte réseau | Reconnexion auto | ⬜ |
| 31 | Backup DB restauré avec succès | Données intactes | ⬜ |
| 32 | npm audit sans vulnérabilité HIGH | Sécurité deps | ⬜ |
| 33 | Build EAS preview généré | APK installable | ⬜ |
| 34 | Build EAS production généré | AAB/IPA valide | ⬜ |
| 35 | Soumission store acceptée | Internal track | ⬜ |
| 36 | Crash reporting fonctionnel | Sentry/Crashlytics | ⬜ |

---

## 💰 BUDGET ESTIMÉ

### Coûts mensuels récurrents

| Service | Coût/mois | Obligatoire |
|---------|:---------:|:-----------:|
| LWS Hébergement mutualisé (PHP) | ~12 € | ✅ |
| LWS VPS Starter SSD (Node.js/Redis) | ~15 € | ✅ |
| LiveKit Cloud (< 1000 min) | Gratuit | ✅ |
| Firebase FCM (push) | Gratuit | ✅ |
| Gmail SMTP (< 500/jour) | Gratuit | ✅ |
| Sentry Developer (5K events) | Gratuit | ✅ |
| **Total mensuel** | **~27-35 €** | |

### Coûts ponctuels

| Service | Coût |
|---------|:----:|
| Domaine `.com` | ~10 €/an |
| Apple Developer | $99/an (~90 €) |
| Google Play Console | $25 unique (~23 €) |
| **Total année 1** | **~120 €** |

### Commissions par transaction

| Service | Commission |
|---------|:----------:|
| MaxiCash (Mobile Money RDC) | ~2-3% |
| Flutterwave (carte/Mobile Money) | ~1.4-3.8% |

---

## 📅 CALENDRIER RÉALISTE

| Semaine | Phase | Objectif | Score cible |
|:-------:|:-----:|----------|:-----------:|
| S1 | 0 + 1 | Déblocage + sécurité critique | **45%** |
| S2 | 2 | Backend production déployé | **55%** |
| S3 | 3 | Paiement sandbox validé | **65%** |
| S4 | 4 | Auth OAuth + dev build LiveKit | **75%** |
| S5 | 5 + 6 | LiveKit + conformité légale | **82%** |
| S6 | 7 | Tests QA + CI/CD | **88%** |
| S7 | 8 | Build production + soumission stores | **95%** |
| S8 | 9 | Monitoring + hardening | **100%** |

**Durée totale estimée : 6–10 semaines** (1 dev full-stack + accès credentials tiers)

---

## ⚡ PRIORITÉS ABSOLUES — TOP 10 ACTIONS

| Rang | Action | Impact | Effort |
|:----:|--------|:------:|:------:|
| **1** | 🔑 Révoquer secrets exposés + régénérer | 🔴 Sécurité | 30 min |
| **2** | 📦 `npm install` + test mobile LAN | 🔴 Bloquant | 30 min |
| **3** | 🔄 Premier commit Git + .gitignore | 🔴 Perte code | 15 min |
| **4** | 🌐 CORS restrictif (50+ fichiers) | 🔴 Sécurité | 2h |
| **5** | 🔒 Middleware PHP centralisé (JWT + rôles) | 🔴 Sécurité | 4h |
| **6** | 💳 MaxiCash sandbox → test E2E paiement | 🔴 Commerce | 1 jour |
| **7** | 📜 Écrans Privacy + Terms + Delete Account | 🔴 Stores | 2 jours |
| **8** | 🔐 NOURU_JWT_SECRET + OAuth Client IDs | 🔴 Auth | 2h |
| **9** | 🧪 Jest + premiers tests unitaires | 🔴 Qualité | 1 jour |
| **10** | 🏗️ Provisionner VPS + SSL + deploy | 🔴 Infra | 1 jour |

---

## 🚨 RISQUES MAJEURS

| Risque | Probabilité | Impact | Mitigation |
|--------|:-----------:|:------:|------------|
| Secrets déjà compromis (Gmail, Google OAuth) | 🟠 Haute | 🔴 Critique | Révoquer IMMÉDIATEMENT |
| Credentials MaxiCash retardés | 🟡 Moyenne | 🟠 | Flutterwave + COD temporaire |
| Apple review sans Sign-In Apple | 🔴 Certaine si absent | 🔴 Rejet iOS | Implémenter avant submit |
| LiveKit sans dev build | 🔴 Certaine | 🟠 | EAS development obligatoire |
| CORS `*` exploité en production | 🟡 Moyenne | 🔴 | Whitelist avant ouverture |
| 0 tests → régressions | 🔴 Haute | 🟠 | Smoke tests minimum en CI |
| Fichiers de 140 Ko → maintenance difficile | 🟡 | 🟡 | Refactoring progressif |
| Perte de code (0 commits) | 🟡 Moyenne | 🔴 | Commit immédiat |

---

## 📁 FICHIERS CLÉS À SURVEILLER

| Domaine | Fichiers |
|---------|----------|
| Config app | `app.json`, `eas.json`, `.env`, `.env.example` |
| API URLs | `src/config/api.ts`, `src/config/server.ts` |
| Paiement | `api_php/api_payment_gateway.php`, `CartScreen.tsx`, `paiment/gateways/` |
| Auth | `src/auth/oauthClient.ts`, `api_php/api_mobile_auth.php`, `auth-service/src/server.js` |
| Live | `src/modules/live/`, `api_php/api_live_commerce.php`, `LiveScreen.tsx` |
| Realtime | `realtime/socket-server.js` |
| Accueil v2 | `api_php/api_home_mobile.php` |
| Chat | `api_php/api_chat_send_unified.php`, `ConversationsScreen.tsx` |
| IA | `ai_services/`, `api_php/api_ai_search.php` |
| Navigation | `src/navigation/RootTabs.tsx` |
| i18n | `src/i18n/translations.ts` |
| Migrations | `scripts/migrate-smart-home.php` |

---

## 🏁 VERDICT FINAL

| Question | Réponse |
|----------|---------|
| Peut-on publier en store aujourd'hui ? | **❌ NON** — 27 bloquants ouverts |
| Peut-on faire une bêta LAN/XAMPP ? | **🟡 OUI** — après `npm install` + `.env` local |
| Plus gros écart vs 100% ? | **Sécurité (20%) + Tests (5%) + Release (28%)** |
| Prochaine action IMMÉDIATE | **🔑 Révoquer les secrets exposés** |
| Estimation pour 100% | **6-10 semaines** (1 dev full-stack) |
| Budget mensuel production | **~30 €/mois** |

---

> [!CAUTION]
> **ACTION URGENTE** : Le mot de passe Gmail `jitz vxei ofso hise` et le secret OAuth Google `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` doivent être révoqués **AUJOURD'HUI**. Si ce fichier `.env` a été partagé ou exposé, ces credentials sont compromis.

---

*Audit généré le 24 juin 2026. Document de référence : [13-audit-deploiement-100pct-2026-06-16.md](13-audit-deploiement-100pct-2026-06-16.md). Prochaine mise à jour : après Phase 0 complétée.*
