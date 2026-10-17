# 🔍 AUDIT COMPLET NOURU — 31 Août 2026

> **Projet** : NOURU — Marketplace e-commerce avec Live Commerce (RDC)
> **Stack** : Expo/React Native 54 + PHP/MySQL + Socket.IO + LiveKit + IA Python (FastAPI)
> **Chemin** : `C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\nouru_\app`
> **Audit précédent** : [15-AUDIT-COMPLET-NOURU-2026-07-06.md](file:///c:/xampp/htdocs/00/htdocs/EVANTO/KIMRAH/nouru_/app/audit/15-AUDIT-COMPLET-NOURU-2026-07-06.md)
> **Score précédent déclaré** : ~55% (6 juillet 2026)

---

## 📊 SYNTHÈSE EXÉCUTIVE

### Scores globaux

| Dimension | Score 6 juillet | Score actuel (31 août) | Évolution |
|-----------|:---------------:|:----------------------:|:---------:|
| **Fonctionnalités produit** | ~65% | **~72%** | ↗ +7% |
| **Déploiement production** | ~40% | **~52%** | ↗ +12% |
| **Score moyen pondéré** | ~55% | **~64%** | ↗ +9% |

### Verdict immédiat

```
╔══════════════════════════════════════════════════════════════════════════════════╗
║  ❌ NON DÉPLOYABLE EN PRODUCTION — 15 POINTS CRITIQUES ENCORE OUVERTS          ║
║  ✅ PROGRÈS MAJEUR : Sécurité backend +25% (bootstrap centralisé + headers)    ║
║  ✅ PROGRÈS : Firebase configuré, LiveKit rempli, Sentry intégré               ║
║  ✅ PROGRÈS : 6 migrations SQL, health check, upload sécurisé, offline queue    ║
║  🟡 BETA LAN POSSIBLE — la plupart des .env locaux sont remplis               ║
║  ⏱️  ESTIMATION RESTANTE : 3–5 semaines pour 100% production                   ║
╚══════════════════════════════════════════════════════════════════════════════════╝
```

---

## 🆕 CE QUI A CHANGÉ DEPUIS LE DERNIER AUDIT (6 JUILLET → 31 AOÛT)

### ✅ Progrès réalisés

| Élément | Avant (6 juil.) | Maintenant (31 août) | Impact |
|---------|:---------------:|:--------------------:|:------:|
| **`_security_bootstrap.php`** | ❌ Absent | ✅ 137 lignes : CORS centralisé, security headers, rate limiting, env loader | 🔴→🟢 **Majeur** |
| **CORS restrictif dans `api_php/`** | ❌ 60+ fichiers avec `*` | ✅ **~35 fichiers** utilisent `nouru_bootstrap_api()` → **0 fichiers** avec CORS `*` dans api_php/ | 🔴→🟢 **Bloquant résolu** |
| **Security Headers** | ❌ Absents | ✅ CSP, X-Content-Type-Options, X-Frame-Options, HSTS (prod), Referrer-Policy, Permissions-Policy | 🔴→🟢 |
| **Rate Limiting PHP** | ❌ Absent | ✅ File-based, configurable par bucket (120 req/min par défaut) | 🔴→🟢 |
| **Masquage erreurs SQL** | ❌ Exposées | ✅ `nouru_public_error()` masque en prod | 🟠→🟢 |
| **NOURU_JWT_SECRET** | ❌ Vide | ✅ 64 chars rempli (L20 de `.env`) | 🔴→🟢 **Critique résolu** |
| **LiveKit configuré** | ❌ Variables vides | ✅ `wss://nouru-mskichx9.livekit.cloud` + API key/secret remplis | 🔴→🟢 |
| **Firebase/FCM Android** | ❌ Absent | ✅ `google-services.json` (projet `nouru-d6715`) | 🔴→🟢 |
| **Firebase/FCM iOS** | ❌ Absent | ✅ `GoogleService-Info.plist` configuré | 🔴→🟢 |
| **Sentry intégré** | ❌ Absent | ✅ `@sentry/react-native`, `sentry.ts`, `app.config.js` avec `withSentry()`, DSN rempli | 🔴→🟢 |
| **Health check endpoint** | ❌ Absent | ✅ `api_php/health.php` (40 lignes, vérifie PHP/DB/storage/env) | 🟠→🟢 |
| **Upload média sécurisé** | ❌ Pas de validation MIME | ✅ Validation MIME env-configurable, limites taille (8 Mo images, 80 Mo vidéos), whitelist | 🟠→🟢 |
| **API retours/remboursements** | ❌ Table seule | ✅ `api_returns_refunds.php` (107 lignes, bootstrap intégré) | 🟠→🟢 |
| **API store pickup** | ❌ Absent | ✅ `api_store_pickup.php` (193 lignes) | 🟢 Nouveau |
| **4 nouvelles migrations SQL** | 2 migrations | ✅ 6 migrations organisées (commerce guardrails, store pickup, AI assistant, runtime remediation) | 🟢 |
| **OpenAI API intégrée** | ❌ Variables vides | ✅ Clé API remplie, modèle `gpt-5.5` + fallback `gpt-4o-mini` | 🟢 |
| **Offline queue** | ❌ Absent | ✅ `offlineQueue.ts` (133 lignes, retry avec backoff) | 🟢 |
| **Android prebuild** | ❌ Absent | ✅ Dossier `android/` généré (Gradle, app module) | 🟢 |
| **Backup MySQL script** | ❌ Absent | ✅ `scripts/backup-mysql.php` + `scripts/restore-mysql.php` | 🟠→🟢 |
| **E2E commerce script** | ❌ Absent | ✅ `scripts/e2e-product-cart-payment.js` | 🟡→🟢 |
| **EAS config améliorée** | Placeholders | ✅ Project ID rempli, `google-services-key.json` pour Play Store, domaine `api.kimrah.com` dans preview/prod | 🟠→🟢 |
| **`.easignore`** | ❌ Absent | ✅ 381 octets — exclut fichiers lourds du build EAS | 🟢 |
| **App config dynamique** | Basique `app.json` | ✅ `app.config.js` avec Sentry conditionnel + detection google-services | 🟢 |
| **`translations.ts`** enrichi | 25 Ko | ✅ **44 Ko** — couverture i18n doublée | 🟢 |

### ❌ Ce qui N'A PAS changé

| Élément | État | Impact |
|---------|:----:|:------:|
| **Git : 0 commits** | ❌ Toujours aucun commit (master, 11 staged, tout le reste untracked) | 🔴 **CRITIQUE** — **56 jours** de retard |
| **Secrets en clair dans `.env`** | ❌ Toujours exposés + **nouvelles clés ajoutées** (OpenAI, LiveKit, Sentry) | 🔴 **CRITIQUE** |
| **CORS `*` dans `paiment/`** | ❌ 2 fichiers (`process_donation.php`, `process_contact.php`) | 🟠 |
| **Secrets REALTIME identiques** | ❌ L49=L50 toujours | 🟠 |
| **Zero tests automatisés (.test.tsx)** | ❌ Aucun | 🔴 |
| **`EXPO_PUBLIC_API_BASE_URL` vide** | ❌ L4 de `.env` | 🔴 |
| **`EXPO_PUBLIC_AUTH_SERVICE_BASE_URL` vide** | ❌ L17 | 🔴 |
| **Google OAuth Android/iOS Client IDs** | ❌ L11-12 vides | 🔴 |
| **Apple Sign-In** | ❌ L15-16 vides | 🔴 |
| **Flutterwave** | ❌ L41-42 vides | 🔴 |
| **14 dossiers `.expo-export-*-check`** | ❌ Pollution workspace | 🟡 |

---

## 🚨 ALERTES CRITIQUES — ACTIONS IMMÉDIATES

> [!CAUTION]
> **3 vulnérabilités de sévérité maximale** persistent depuis le 24 juin (68 jours !).

### 1. 🔄 GIT : 0 COMMITS DEPUIS 68+ JOURS

- Le repo est initialisé (`master`) mais **zéro commit**
- 11 fichiers staged (AM/A), tout le reste en `??` (untracked)
- **56 jours de retard** depuis la première alerte
- **Risque** : perte totale de **~4 mois de développement**

> [!WARNING]
> Un `git add . && git commit` prend 15 secondes. Chaque jour sans commit est un jour de plus à risque de perte totale.

### 2. 🔑 SECRETS EN CLAIR DANS `.env` (AGGRAVÉ)

| Secret | Ligne | Risque | Depuis |
|--------|:-----:|--------|:------:|
| `NOURU_SMTP_PASSWORD=jitz vxei ofso hise` | L24 | Gmail App Password | 24 juin ⚠️ |
| `MAXICASH_MERCHANT_ID` + `PASSWORD` | L36-37 | Marchand exposé | 24 juin ⚠️ |
| `GOOGLE_OAUTH_CLIENT_SECRET=GOCSPX-...` | L52 | OAuth Google | 24 juin ⚠️ |
| `NOURU_SECURITY_PEPPER=0365e382...` | L33 | Pepper crypto | 24 juin ⚠️ |
| `LIVEKIT_API_SECRET=PDRGxaREY...` | L9 | **🆕 LiveKit secret** | Nouveau |
| `OPENAI_API_KEY=sk-proj-2pla...` (dupliqué L59+L60) | L59-60 | **🆕 Clé OpenAI** | Nouveau |
| `SENTRY_DSN=https://7fa72d...` | L66 | **🆕 Sentry DSN** | Nouveau |
| `NOURU_REALTIME_*` L49=L50 | L49-50 | Secrets identiques | 24 juin ⚠️ |
| `NOURU_MAXICASH_WEBHOOK_SECRET` | L39 | Webhook secret | Nouveau |
| `AIzaSy...` dans `google-services.json` | Fichier | Firebase API Key | Nouveau |

> [!CAUTION]
> Le nombre de secrets exposés a **augmenté** depuis le dernier audit. La clé OpenAI est particulièrement sensible car elle peut générer des coûts importants.

### 3. 📡 VARIABLES CRITIQUES VIDES

| Variable | Ligne | Conséquence |
|----------|:-----:|-------------|
| `EXPO_PUBLIC_API_BASE_URL` | L4 | **App mobile non fonctionnelle** |
| `EXPO_PUBLIC_AUTH_SERVICE_BASE_URL` | L17 | Auth service injoignable |
| `EXPO_PUBLIC_GOOGLE_ANDROID_CLIENT_ID` | L11 | OAuth Google Android impossible |
| `EXPO_PUBLIC_GOOGLE_IOS_CLIENT_ID` | L12 | OAuth Google iOS impossible |
| `EXPO_PUBLIC_APPLE_CLIENT_ID` | L15 | Apple Sign-In impossible |
| `FLW_SECRET_KEY` | L41 | Flutterwave désactivé |
| `FLW_SECRET_HASH` | L42 | Flutterwave désactivé |
| `EXPO_PUBLIC_FACEBOOK_CLIENT_ID` | L14 | Facebook login désactivé |

---

## 📋 AUDIT DÉTAILLÉ PAR DOMAINE (16 domaines)

### Score détaillé comparatif

| # | Domaine | Score 6 juil. | Score 31 août | Évolution | Sévérité | Priorité |
|:-:|---------|:------------:|:-------------:|:---------:|:--------:|:--------:|
| A | Environnement dev/build | 40% | **58%** | ↗ +18% | 🟡 Modéré | P1 |
| B | Backend PHP production | 57% | **72%** | ↗ +15% | 🟠 Majeur | P0 |
| C | Auth & identité | 62% | **65%** | ↗ +3% | 🟠 Majeur | P0 |
| D | Catalogue & accueil | 83% | **85%** | ↗ +2% | 🟢 Mineur | P2 |
| E | Panier, commande, paiement | 58% | **65%** | ↗ +7% | 🟠 Majeur | P0 |
| F | Dashboard fournisseur | 78% | **80%** | ↗ +2% | 🟢 Mineur | P2 |
| G | Live commerce (LiveKit) | 50% | **62%** | ↗ +12% | 🟡 Modéré | P1 |
| H | Realtime Socket.IO | 55% | **58%** | ↗ +3% | 🟡 Modéré | P1 |
| I | Chat & notifications | 50% | **60%** | ↗ +10% | 🟡 Modéré | P1 |
| J | IA & recommandations | 45% | **58%** | ↗ +13% | 🟡 Modéré | P2 |
| K | Admin plateforme | 35% | **38%** | ↗ +3% | 🟠 Majeur | P2 |
| L | Sécurité & conformité | 35% | **60%** | ↗ **+25%** | 🟠 Majeur | **P0** |
| M | Performance (RDC / 3G) | 40% | **50%** | ↗ +10% | 🟡 Modéré | P1 |
| N | Tests & QA | 5% | **12%** | ↗ +7% | 🔴 **CRITIQUE** | **P0** |
| O | Release stores (EAS) | 32% | **50%** | ↗ +18% | 🟠 Majeur | P0 |
| P | Ops & monitoring | 12% | **35%** | ↗ +23% | 🟡 Modéré | P1 |

---

### A. Environnement Dev & Build — 58% 🟡 (↗ +18%)

#### ✅ Ce qui existe maintenant
- `package.json` enrichi : 42 dépendances (33 prod + 3 dev), **38 scripts npm**
- node_modules installé (573+ packages)
- `eas.json` : 4 profils build, Project ID rempli (`1c22dd63-...`)
- `app.config.js` dynamique avec Sentry conditionnel + Google Services detection
- `.easignore` pour optimiser les builds EAS ✅ **(NOUVEAU)**
- `.env.example` et `.env.production.example`
- `.gitignore` couvrant `.env`, `google-services.json`
- Scripts : `start`, `typecheck`, `realtime`, `ai:*`, `build:*`, `auth:*`, `db:*`, `backup:*`, `test:*`
- **Android prebuild** : dossier `android/` complet (Gradle, app module) ✅ **(NOUVEAU)**
- `scripts/materialize-secret-files.js` pour EAS secrets
- `scripts/start-expo-auto-ip.js` pour IP LAN auto

#### ❌ Ce qui manque encore
| Élément | Impact | Effort |
|---------|--------|--------|
| **Premier commit Git** | 🔴 Risque perte code (68 jours) | 10 min |
| Remplir `EXPO_PUBLIC_API_BASE_URL` | 🔴 App non fonctionnelle | 5 min |
| Remplir `EXPO_PUBLIC_AUTH_SERVICE_BASE_URL` | 🔴 Auth cassée | 5 min |
| Compte Expo/EAS build testé | 🟠 Pas de build cloud vérifié | 30 min |
| Dev build testé sur device physique | 🟠 LiveKit non testable dans Expo Go | 2h |
| 14 dossiers `.expo-export-*-check` à nettoyer | 🟡 Pollution workspace | 5 min |
| `NOURU_ALLOWED_ORIGINS` dupliqué (L54 + L56) | 🟡 Confusion config | 2 min |

---

### B. Backend PHP & Base de données — 72% 🟠 (↗ +15%)

#### ✅ Ce qui existe (améliorations majeures)
- **65 fichiers PHP** dans `api_php/` (↗ depuis 59)
- **`_security_bootstrap.php`** centralisé (137 lignes) ✅ **(NOUVEAU — MAJEUR)**
  - CORS avec whitelist intelligente via `nouru_allowed_origin()`
  - Security headers complets (CSP, HSTS, X-Frame-Options, etc.)
  - Rate limiting par IP/device (120 req/min, configurable par bucket)
  - Masquage erreurs SQL en prod (`nouru_public_error()`)
  - Loader `.env` sécurisé
- **~35 endpoints** utilisent `nouru_bootstrap_api()` — **0 CORS `*` dans api_php/** ✅
- **Health check** : `api_php/health.php` vérifie PHP, DB, storage, env ✅ **(NOUVEAU)**
- **6 migrations SQL** organisées dans `api_php/migrations/` ✅ (↗ depuis 2)
- **API retours/remboursements** : `api_returns_refunds.php` fonctionnel ✅ **(NOUVEAU)**
- **API store pickup** : `api_store_pickup.php` (193 lignes) ✅ **(NOUVEAU)**
- Upload sécurisé avec validation MIME, limites taille, whitelist configurable
- 2 schémas SQL + `_commerce_finance.php` (65 Ko) + `_recommendation_engine.php` (54 Ko)
- Module paiement : `paiment/` (31 fichiers + gateways/)
- Backup MySQL : `scripts/backup-mysql.php` + `scripts/restore-mysql.php` ✅ **(NOUVEAU)**

#### ❌ Ce qui manque (pour production)
| Élément | Sévérité | Détail |
|---------|----------|--------|
| **Serveur production VPS** | 🔴 | Aucun serveur provisionné |
| **SSL/HTTPS** | 🔴 | HTTP localhost uniquement |
| **CORS `*` dans `paiment/`** | 🟠 | 2 fichiers restants (`process_donation.php`, `process_contact.php`) |
| **DDL inline** | 🟢 | **RÉSOLU** — 0 `CREATE TABLE` dans les endpoints PHP |
| **Backup automatique** | 🟡 | Script existe mais pas de cron configuré |

---

### C. Authentification & Identité — 65% 🟠 (↗ +3%)

#### ✅ Ce qui existe
- Login/inscription multi-rôle via `AuthScreenVisual.tsx` (119 Ko)
- `AuthContext.tsx` (34 Ko) — gestion complète
- JWT sécurisé : **`NOURU_JWT_SECRET` rempli** (64 chars) ✅ **(RÉSOLU)**
- OAuth Google/Apple préparé, `oauthClient.ts` (12 Ko), `nodeAuthClient.ts`
- Suppression de compte, reset password OTP, biométrie préparée
- `auth-service/` Node.js avec node_modules installé

#### ❌ Ce qui manque
| Élément | Sévérité |
|---------|----------|
| OAuth Client IDs Android/iOS (L11-12 vides) | 🔴 |
| Apple Sign-In non configuré (L15-16 vides) | 🔴 **Obligatoire iOS** |
| SMTP production (secret Gmail exposé L24) | 🟠 |
| `EXPO_PUBLIC_AUTH_SERVICE_BASE_URL` vide (L17) | 🔴 |
| SMS OTP production | 🟠 |

---

### D. Catalogue & Accueil — 85% 🟢 (↗ +2%)

Le domaine le plus avancé. `HomeScreen.tsx` (144 Ko), `OngleHomeLanding.tsx` (129 Ko), `ProductDetailsScreen.tsx` (95 Ko), recherche, catégories, boutiques, favoris.

#### ❌ Ce qui manque
| Élément | Sévérité |
|---------|----------|
| Cache offline catalogue | 🟡 |
| Pagination/infinite scroll uniforme | 🟡 |

---

### E. Panier, Commande & Paiement — 65% 🟠 (↗ +7%)

#### ✅ Progrès
- `CartScreen.tsx` enrichi (74 Ko, ↗ depuis 56 Ko)
- `api_mobile_orders.php` enrichi (138 Ko, ↗ depuis 63 Ko)
- **API retours/remboursements** fonctionnelle ✅ **(NOUVEAU)**
- **API store pickup** ✅ **(NOUVEAU)**
- 4 nouvelles migrations SQL commerce
- Commerce guardrails + test script

#### ❌ Ce qui manque
| Élément | Sévérité |
|---------|----------|
| **Flutterwave keys** (L41-42 vides) | 🔴 |
| **Test E2E paiement réel** | 🔴 |
| **Réservation stock atomique** | 🟠 |
| **Facture PDF** | 🟡 |

---

### F. Dashboard Fournisseur — 80% 🟢 (↗ +2%)

Très complet : 11 sous-écrans, `DashboardScreen.tsx` (64 Ko), marketing, promotions, livraison, support, reports, live studio. Peu de changement — domaine mature.

---

### G. Live Commerce — 62% 🟡 (↗ +12%)

#### ✅ Progrès majeur
- **LiveKit configuré** : URL `wss://nouru-mskichx9.livekit.cloud`, API key + secret remplis ✅ **(RÉSOLU)**
- Module `src/modules/live/` structuré (composants, hooks, services)

#### ❌ Ce qui manque
| Élément | Sévérité |
|---------|----------|
| Dev build EAS (Expo Go ne supporte pas WebRTC) | 🔴 |
| Test réel 2 appareils | 🔴 |
| Reconnexion après perte réseau | 🟠 |

---

### H. Realtime Socket.IO — 58% 🟡 (↗ +3%)

`socket-server.js` (12 Ko), client `socketClient.ts`, live events. Légèrement enrichi.

#### ❌ Ce qui manque
| Élément | Sévérité |
|---------|----------|
| Déploiement `wss://` production | 🔴 |
| Secrets réutilisés L49=L50 | 🟠 |
| Redis adapter multi-instances | 🟡 |

---

### I. Chat & Notifications — 60% 🟡 (↗ +10%)

#### ✅ Progrès
- **Firebase FCM Android/iOS** : `google-services.json` + `GoogleService-Info.plist` ✅ **(RÉSOLU)**
- `ConversationsScreen.tsx` (63 Ko), `NotificationsScreen.tsx` (20 Ko)
- 6+ endpoints chat PHP
- `systemNotifications.ts`, `useRealtimeInbox.ts` (14 Ko)

#### ❌ Ce qui manque
| Élément | Sévérité |
|---------|----------|
| Deep links push | 🟠 |
| Accusés de réception (envoyé/lu) | 🟡 |

---

### J. IA & Recommandations — 58% 🟡 (↗ +13%)

#### ✅ Progrès
- **OpenAI API configurée** : clé remplie, modèle `gpt-5.5` + fallback ✅ **(NOUVEAU)**
- `ai_services/` enrichi : **26 fichiers Python** (↗ depuis 24), `studio_assets.py` (16 Ko)
- `api_ai_assistant.php` enrichi (31 Ko, ↗ depuis 7 Ko)
- Migration `2026_07_16_nouru_ai_assistant.sql`
- `.venv/` installé, `requirements.txt`

#### ❌ Ce qui manque
| Élément | Sévérité |
|---------|----------|
| Worker Python non déployé en prod | 🟡 |
| Monitoring worker + retries | 🟡 |

---

### K. Admin Plateforme — 38% 🟠 (↗ +3%)

`AdminDashboardScreen.tsx` (51 Ko). Rôle admin dans navigation. Peu de changement.

---

### L. Sécurité & Conformité — 60% 🟠 (↗ +25% — LE PLUS GROS PROGRÈS)

#### ✅ Résolutions majeures

| # | Vulnérabilité | État 6 juil. | État 31 août |
|:-:|---------------|:------------:|:------------:|
| L1 | CORS `*` sur endpoints financiers | ❌ | ✅ **RÉSOLU** (api_php/, 2 restants dans paiment/) |
| L2 | Secrets en clair dans `.env` | ❌ | ❌ **AGGRAVÉ** (plus de secrets) |
| L3 | `NOURU_JWT_SECRET` vide | ❌ | ✅ **RÉSOLU** |
| L4 | Mêmes secrets réutilisés L49-50 | ❌ | ❌ Inchangé |
| L5 | DDL dans endpoints | ❌ | ✅ **RÉSOLU** (0 CREATE TABLE dans PHP) |
| L6 | Pas de rate limiting | ❌ | ✅ **RÉSOLU** (`nouru_rate_limit()`) |
| L7 | Pas de HTTPS en prod | ❌ | ❌ Inchangé (pas de serveur prod) |
| L8 | Pas de validation MIME uploads | ❌ | ✅ **RÉSOLU** (env-configurable) |
| L9 | Pas de CSP / Security Headers | ❌ | ✅ **RÉSOLU** (`nouru_apply_security_headers()`) |
| L10 | Suppression compte | ✅ | ✅ |
| L11 | Politique de confidentialité | ✅ | ✅ |
| L12 | CGU | ✅ | ✅ |
| L13 | Pas de crash reporting | ❌ | ✅ **RÉSOLU** (Sentry intégré) |
| L14 | Git 0 commits | ❌ | ❌ **AGGRAVÉ** (68 jours) |
| L15 | Erreurs SQL non masquées | ❌ | ✅ **RÉSOLU** (`nouru_public_error()`) |

**Résumé sécurité** : 9 vulnérabilités résolues sur 15, mais L2 (secrets) et L14 (git) sont **aggravées**.

---

### M. Performance RDC / 3G — 50% 🟡 (↗ +10%)

#### ✅ Progrès
- **Offline queue** : `offlineQueue.ts` (133 lignes, retry avec backoff) ✅ **(NOUVEAU)**
- Validation MIME uploads + limites taille

#### ❌ Ce qui manque
- Compression images à l'upload
- CDN images
- Mode low-data automatique
- Tests sur Android entrée de gamme

---

### N. Tests & QA — 12% 🔴 (↗ +7%)

#### ✅ Progrès
- `scripts/e2e-product-cart-payment.js` ✅ **(NOUVEAU)**
- `scripts/test-finance-ledger.php` ✅ **(NOUVEAU)**
- `scripts/checkout_flow_probe.php`, `scripts/validate-production-stack.php`
- `scripts/test-auth-refresh.js`, `scripts/test-smart-home.php`, `scripts/test-order-guardrails.php`
- `ErrorBoundary.tsx` (3,4 Ko)

#### ❌ Ce qui manque (CRITIQUE)
| Élément | Priorité |
|---------|----------|
| **Jest** non installé | 🔴 |
| **Aucun `.test.tsx` / `.spec.ts`** | 🔴 |
| CI GitHub Actions | 🔴 |
| E2E Maestro ou Detox | 🟠 |

---

### O. Release Stores EAS — 50% 🟠 (↗ +18%)

#### ✅ Progrès
- EAS config : Project ID rempli, `api.kimrah.com` comme API URL prod/preview
- `google-services-key.json` (Google Play Service Account) ✅ **(NOUVEAU)**
- `google-services.json` + `GoogleService-Info.plist` ✅ **(NOUVEAU)**
- `.easignore` configuré ✅ **(NOUVEAU)**
- Sentry intégré dans build config
- Android prebuild généré (`android/` directory)
- Écrans légaux présents (delete, privacy, terms)

#### ❌ Ce qui manque
| Élément | État |
|---------|:----:|
| Apple Developer ID / Team ID | ❌ |
| Apple Sign-In configuré | ❌ **Obligatoire iOS** |
| Apple Push Key (APNs) | ❌ |
| `asc-api-key.p8` pour App Store Connect | ❌ |
| Privacy Policy URL hébergée (web) | ❌ |
| Screenshots store | ❌ |
| Build preview/production réussi | ❌ |
| Soumission stores | ❌ |

---

### P. Ops & Monitoring — 35% 🟡 (↗ +23%)

#### ✅ Progrès majeurs
- **Sentry** intégré côté mobile (`@sentry/react-native`, DSN rempli) ✅ **(NOUVEAU)**
- **Health check** `api_php/health.php` ✅ **(NOUVEAU)**
- **Backup MySQL** `scripts/backup-mysql.php` + restore ✅ **(NOUVEAU)**

#### ❌ Ce qui manque
| Élément | Sévérité |
|---------|----------|
| Sentry côté PHP (backend) | 🟠 |
| Uptime monitoring API | 🟠 |
| PM2 ecosystem.config.js | 🟡 |
| Logs centralisés serveur | 🟡 |
| Backup automatique (cron) | 🟡 |

---

## 📐 INVENTAIRE DES FICHIERS — 31 AOÛT 2026

### Application Mobile (Expo/React Native)

| Catégorie | Fichiers | Poids total | Qualité |
|-----------|:--------:|:-----------:|:-------:|
| Screens (racine) | **23** fichiers | ~1.28 Mo | 🟡 Fichiers trop gros |
| Screens (dashboard/) | 11 fichiers | ~324 Ko | 🟢 |
| Components | 7 + 4 sous-dossiers (15 total) | ~300 Ko | 🟢 |
| Navigation | 1 fichier (RootTabs.tsx) | 47 Ko | 🟠 Monolithique |
| Hooks | 2 fichiers | 17 Ko | 🟢 |
| Contexts | 6 fichiers | 16 Ko | 🟢 |
| Utils | **5** fichiers | ~11 Ko | 🟢 ↗ |
| i18n | 1 fichier (translations.ts) | **44 Ko** | 🟡 Fichier unique mais enrichi |
| Config | 2 fichiers | 9 Ko | 🟢 |
| API clients | 6 + 12 endpoints | ~62 Ko | 🟢 |
| Modules (home/live/vendor) | 3 dossiers, ~10 fichiers | Variable | 🟢 |
| Types | 2 fichiers | ~3 Ko | 🟡 |
| Auth | 4 fichiers | 50 Ko | 🟢 |
| Monitoring | **1 fichier** (sentry.ts) | 2 Ko | 🟢 **(NOUVEAU)** |
| Theme | 1 fichier | 1 Ko | 🟢 |

### Backend PHP

| Catégorie | Localisation | Fichiers |
|-----------|-------------|:--------:|
| API endpoints mobile | `api_php/` | **65** (3 sous-dossiers) |
| Security bootstrap | `api_php/_security_bootstrap.php` | 1 **(NOUVEAU)** |
| Paiement | `paiment/` | 31 + 2 sous-dossiers |
| Scripts/Cron | `scripts/` | **21** (↗ depuis 10) |
| Migrations | `api_php/migrations/` | **6** (↗ depuis 2) |

### Services Node.js

| Service | node_modules | État |
|---------|:------------:|:----:|
| Auth Service | ✅ | Fonctionnel |
| Socket.IO | Via app | Fonctionnel |

### Services Python (IA)

| Service | Fichiers | .venv | OpenAI |
|---------|:--------:|:-----:|:------:|
| AI Services | **26** (↗ depuis 24) | ✅ | ✅ Configuré |

---

## 📊 VARIABLES D'ENVIRONNEMENT — 31 AOÛT 2026

### Récapitulatif `.env` (68 lignes)

| Catégorie | Remplies | Vides | Problème |
|-----------|:--------:|:-----:|:--------:|
| App (APP_ENV, DEBUG) | 2 | 2 | `API_BASE_URL` vide |
| LiveKit | **4** | 0 | ✅ **TOUT REMPLI** |
| Google OAuth | 1 (web) | 3 | 🔴 Android/iOS vides |
| Apple | 0 | 2 | 🔴 |
| Auth service | 0 | 1 | 🔴 URL vide |
| JWT | **1** | 0 | ✅ **RÉSOLU** |
| SMTP | 5 | 0 | 🟠 Secret exposé |
| MaxiCash | 4 | 0 | 🟠 Secrets exposés |
| Flutterwave | 0 | 2 | 🔴 |
| Realtime | 3 | 0 | 🟠 Secrets identiques |
| Google OAuth backend | 2 | 0 | 🟠 Secret exposé |
| OpenAI | **3** | 0 | ✅ **(NOUVEAU)** — clé exposée |
| Sentry | **3** | 0 | ✅ **(NOUVEAU)** |
| Upload MIME | **1** | 0 | ✅ **(NOUVEAU)** |
| **Total** | **29** | **10** | **8 critiques** (↓ depuis 15) |

---

## 🗺️ GUIDE DE DÉPLOIEMENT — DE 64% À 100%

### PHASE 0 — URGENCES IMMÉDIATES (1 jour)

> [!IMPORTANT]
> Git commit et remplissage `.env` local — prerequis pour tout le reste.

```
[ ] P0-1  🔄 PREMIER COMMIT GIT (68 JOURS DE RETARD)
          → Supprimer les 14 dossiers .expo-export-*-check
          → Nettoyer le .gitignore (ajouter : *.CSV, __pycache__/, .venv/,
            rustup-init.exe, *.log, uploads/, dist-*-check/, backups/)
          → git add . && git commit -m "Initial commit — NOURU v1.0.0-beta"

[ ] P0-2  📡 Remplir .env local pour test LAN
          → EXPO_PUBLIC_API_BASE_URL=http://<IP>/00/htdocs/EVANTO/KIMRAH/nouru_/app/api_php
          → EXPO_PUBLIC_AUTH_SERVICE_BASE_URL=http://<IP>:4000
          → Dédupliquer NOURU_ALLOWED_ORIGINS (L54 vs L56)

[ ] P0-3  Générer des secrets DIFFÉRENTS pour L49 et L50
          → NOURU_REALTIME_INTERNAL_SECRET=<nouveau_secret_1>
          → NOURU_REALTIME_TOKEN_SECRET=<nouveau_secret_2>

[ ] P0-4  Test mobile LAN
          → npm start → scanner QR → vérifier accueil, boutiques, produit, panier
```

---

### PHASE 1 — PAIEMENT & AUTH COMPLETS (1 semaine)

> Score visé : Paiement 65% → 85%, Auth 65% → 85%

```
[ ] P1-1  Remplir Flutterwave (FLW_SECRET_KEY, FLW_SECRET_HASH)
[ ] P1-2  MaxiCash sandbox → test bout en bout
[ ] P1-3  Réservation stock atomique (SELECT ... FOR UPDATE)
[ ] P1-4  Google OAuth Android + iOS Client IDs
[ ] P1-5  Apple Sign-In (obligatoire iOS)
[ ] P1-6  SMTP production (nouveau App Password)
[ ] P1-7  CORS dans paiment/ (2 fichiers restants → utiliser _security_bootstrap)
```

---

### PHASE 2 — BACKEND PRODUCTION (1 semaine)

> Score visé : Backend 72% → 90%

```
[ ] P2-1  Provisionner VPS (2 vCPU, 4 Go RAM)
          → Installer PHP 8.2+, MySQL 8, Node.js 20, Redis, Nginx, PM2
[ ] P2-2  Domaines + SSL Let's Encrypt
          → api.kimrah.com → PHP
          → auth.kimrah.com → VPS:4000
          → ws.kimrah.com → VPS:3001
[ ] P2-3  Déployer fichiers PHP + services Node.js
[ ] P2-4  Exécuter les 6 migrations SQL
[ ] P2-5  PM2 pour auth-service + socket-server
[ ] P2-6  Backup automatique MySQL (cron quotidien)
```

---

### PHASE 3 — LIVEKIT & DEV BUILD (5 jours)

> Score visé : Live 62% → 82%

```
[ ] P3-1  Dev build EAS (eas build --profile development --platform android)
[ ] P3-2  Test LiveKit live réel sur 2 appareils
[ ] P3-3  Reconnexion réseau
[ ] P3-4  Preview build interne pour beta-testeurs
```

---

### PHASE 4 — TESTS & QA (10 jours en parallèle)

> Score visé : Tests 12% → 50%

```
[ ] P4-1  Installer Jest + @testing-library/react-native
[ ] P4-2  Tests unitaires critiques (cart, auth, API client)
[ ] P4-3  CI GitHub Actions (.github/workflows/ci.yml)
[ ] P4-4  Checklist QA manuelle (36 scénarios)
```

---

### PHASE 5 — RELEASE STORES (1 semaine)

> Score visé : Release 50% → 92%

```
[ ] P5-1  Apple Developer Account ($99/an)
[ ] P5-2  Apple Push Key (APNs)
[ ] P5-3  asc-api-key.p8 pour App Store Connect
[ ] P5-4  Privacy Policy URL hébergée (kimrah.com/privacy ou nouru.com/privacy)
[ ] P5-5  Build production EAS
[ ] P5-6  Screenshots store
[ ] P5-7  Soumission Google Play + App Store
```

---

### PHASE 6 — OPS & HARDENING (5 jours)

> Score visé : Ops 35% → 75%

```
[ ] P6-1  Sentry côté PHP (backend)
[ ] P6-2  Uptime monitoring (UptimeRobot, etc.)
[ ] P6-3  PM2 monitoring + log rotation
[ ] P6-4  Alertes email si service down
[ ] P6-5  Runbook incident
```

---

## 📅 CALENDRIER RÉALISTE MIS À JOUR

| Semaine | Phase | Objectif | Score cible |
|:-------:|:-----:|----------|:-----------:|
| S1 (1-7 sept) | 0 + 1 | Git + .env + Paiement + Auth | **72%** |
| S2 (8-14 sept) | 2 | Backend production déployé | **80%** |
| S3 (15-21 sept) | 3 | LiveKit + dev build | **85%** |
| S4 (22-28 sept) | 4 | Tests QA + CI/CD | **90%** |
| S5 (29 sept - 5 oct) | 5 | Build production + soumission stores | **96%** |
| S6 (6-12 oct) | 6 | Monitoring + hardening | **100%** |

**Durée totale estimée : 3–5 semaines** (1 dev full-stack + accès credentials tiers)

---

## ⚡ TOP 10 ACTIONS PRIORITAIRES — SEPTEMBRE 2026

| Rang | Action | Impact | Effort | Depuis |
|:----:|--------|:------:|:------:|:------:|
| **1** | 🔄 **Premier commit Git** | 🔴 Perte code (68 jours) | 15 min | 24 juin ⚠️⚠️⚠️ |
| **2** | 📡 Remplir `API_BASE_URL` + `AUTH_SERVICE_BASE_URL` | 🔴 App non fonctionnelle | 5 min | 24 juin |
| **3** | 🔑 Révoquer & régénérer secrets exposés (Gmail, OAuth, OpenAI) | 🔴 Sécurité | 30 min | 24 juin ⚠️ |
| **4** | 💳 Flutterwave keys + MaxiCash test E2E | 🔴 Commerce | 1 jour | |
| **5** | 🍎 Apple Sign-In + OAuth Google Android/iOS | 🔴 Auth complète | 1 jour | |
| **6** | 🏗️ Provisionner VPS + SSL + deploy | 🔴 Infra | 1 jour | |
| **7** | 📲 Dev build EAS + test LiveKit | 🟠 Live | 2h | |
| **8** | 🧪 Jest + premiers tests unitaires | 🔴 Qualité | 1 jour | 24 juin |
| **9** | 📱 Build production EAS + soumission stores | 🟠 Release | 1 jour | |
| **10** | 🔧 CORS paiment/ (2 fichiers restants) | 🟡 Sécurité | 15 min | |

---

## 💰 BUDGET ESTIMÉ (inchangé)

| Service | Coût/mois | Obligatoire |
|---------|:---------:|:-----------:|
| VPS SSD (PHP/Node/Redis) | ~15-25 € | ✅ |
| LiveKit Cloud (<1000 min) | Gratuit | ✅ |
| Firebase FCM (push) | Gratuit | ✅ |
| Gmail SMTP (<500/jour) | Gratuit | ✅ |
| Sentry Developer (5K events) | Gratuit | ✅ |
| OpenAI API (usage modéré) | ~10-20 € | 🟡 |
| **Total mensuel** | **~25-45 €** | |

| Service ponctuel | Coût |
|---------|:----:|
| Domaine `.com` | ~10 €/an |
| Apple Developer | $99/an (~90 €) |
| Google Play Console | $25 unique |
| **Total année 1** | **~125 €** |

---

## 🚨 RISQUES MAJEURS

| Risque | Probabilité | Impact | Mitigation |
|--------|:-----------:|:------:|------------|
| **Perte code (0 commits, 68 jours)** | 🟡 | 🔴 **Catastrophique** | Commit initial **IMMÉDIAT** |
| Secrets compromis (68 jours exposés) | 🔴 **Très haute** | 🔴 | Révoquer IMMÉDIATEMENT |
| OpenAI API key exploitée → factures | 🟠 | 🟠 | Révoquer + quotas |
| Apple review sans Sign-In Apple | 🔴 Certaine | 🔴 Rejet | Implémenter avant submit |
| 0 tests → régressions | 🔴 Haute | 🟠 | Smoke tests minimum |
| Fichiers de 95-144 Ko → maintenance | 🟡 | 🟡 | Refactoring progressif |

---

## 🏁 VERDICT FINAL — 31 AOÛT 2026

| Question | Réponse |
|----------|---------|
| **Score actuel global** | **~64%** |
| Peut-on publier en store aujourd'hui ? | **❌ NON** — 15 bloquants ouverts |
| Peut-on faire une bêta LAN ? | **🟡 OUI** — après `API_BASE_URL` rempli |
| Plus gros progrès depuis le 6 juillet | **Sécurité backend (+25%)** : bootstrap centralisé, CORS, headers, rate limiting |
| Plus grosse dette encore | **Git (0 commits) + Tests (12%) + Secrets exposés** |
| Prochaine action IMMÉDIATE | **🔄 `git add . && git commit` (68 JOURS DE RETARD!)** |
| Estimation pour 100% | **3–5 semaines** (1 dev full-stack) |
| Budget mensuel production | **~30-45 €/mois** |

---

> [!CAUTION]
> **DANGER MAXIMAL** : Vous avez **ZÉRO COMMIT** avec **4+ mois de développement** non sauvegardés. C'est la **priorité #1 absolue** avant toute autre action. Un crash disque, une erreur, et tout est perdu.

---

> [!WARNING]
> **SECRETS** : La clé OpenAI (`sk-proj-2pla...`) est exposée depuis qu'elle a été ajoutée. Un bot scannant GitHub/repos pourrait l'exploiter et générer des centaines de dollars de factures. **Révoquez-la et régénérez** dans votre dashboard OpenAI.

---

*Audit #16 généré le 31 août 2026.*
*Précédent : [15-AUDIT-COMPLET-NOURU-2026-07-06.md](file:///c:/xampp/htdocs/00/htdocs/EVANTO/KIMRAH/nouru_/app/audit/15-AUDIT-COMPLET-NOURU-2026-07-06.md)*
*Prochain audit recommandé : après Phase 0 + Phase 1 complétées.*
