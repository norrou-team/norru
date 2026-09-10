# Audit déploiement NOURU — état au 16 juin 2026

**Projet :** `C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\nouru_\app`  
**Objectif :** mesurer l’écart entre l’état actuel et un déploiement production à **100 %** (serveur + stores Android/iOS + parcours métier complets).  
**Document de référence précédent :** [12-audit-complet-production-2026-06-04.md](12-audit-complet-production-2026-06-04.md)

---

## 1. Synthèse exécutive

NOURU n’est **pas** une simple vitrine : c’est une stack complète (Expo/React Native, PHP/MySQL, Socket.IO, LiveKit, IA Python, paiements MaxiCash/Flutterwave, accueil intelligent v2).

Deux scores distincts sont nécessaires :

| Dimension | Score | Signification |
|-----------|------:|---------------|
| **Fonctionnalités produit** | **~76 %** | Code et écrans présents, flux partiellement branchés |
| **Déploiement production** | **~38 %** | Infra, secrets, builds store, QA, conformité, ops |

**Verdict :** le produit est une **bêta avancée** utilisable en local/XAMPP. Le **déploiement store + production** reste bloqué par l’environnement (dépendances, secrets, serveur), la validation E2E et la conformité légale.

### Ce qui a progressé depuis le 4 juin 2026

| Élément | Avant (04/06) | Maintenant (16/06) |
|---------|---------------|---------------------|
| Paiement MaxiCash / Flutterwave | « Manquant » | **Code intégré** : `api_payment_gateway.php`, `CartScreen.tsx`, gateways PHP |
| Accueil intelligent | Basique | **v2 livrée** : `api_home_mobile.php`, moteur reco, `docs/SMART_HOME_PERSONNALISEE_V2.md` |
| OAuth Apple | Non mentionné | **Préparé** dans `oauthClient.ts` (Google + Apple) |
| Realtime commerce | Live seulement | **Étendu** : événements `payment:status`, tokens HMAC dans `socket-server.js` |
| Git | Non détecté | **Dépôt initialisé** (branche `master`, **aucun commit** encore) |

### Bloquants immédiats (P0)

1. **`node_modules` absent** — `npm install` obligatoire avant tout build ou test device.
2. **Aucun commit Git** — risque de perte de travail, pas d’historique ni CI.
3. **Secrets production vides** — `.env` / serveur : MaxiCash, Flutterwave, JWT, LiveKit, SMTP, OAuth.
4. **Credentials EAS placeholders** — `eas.json` : Apple ID, ASC App ID, Team ID fictifs ; pas de `google-services-key.json`.
5. **Aucune suite de tests automatisés** — pas de Jest, Detox, Maestro, CI GitHub Actions.
6. **CORS `*` sur ~30+ endpoints PHP** — inacceptable en production publique.

---

## 2. Vérifications effectuées le 16/06/2026

| Contrôle | Résultat | Détail |
|----------|----------|--------|
| `npm run typecheck` | ✅ OK | `tsc --noEmit` termine sans erreur (exit 0) |
| `node_modules/` | ❌ Absent | Aucun package installé localement (`expo-auth-session` introuvable) |
| Git | 🟡 Partiel | Repo initialisé, **0 commit**, nombreux fichiers non suivis |
| `eas.json` | 🟡 Template | Profils build OK ; submit iOS/Android = placeholders |
| `google-services-key.json` | ❌ Absent | Requis pour FCM / submit Android EAS |
| Tests automatisés | ❌ Absents | Aucun script `test` dans `package.json` |
| CORS production | ❌ | `Access-Control-Allow-Origin: *` sur APIs critiques |
| Écrans légaux | ❌ | Liens UI seulement, pas d’écrans Privacy / ToS dédiés |
| Crash reporting | ❌ | Pas de Sentry / Firebase Crashlytics |
| CI/CD | ❌ | Pas de dossier `.github/workflows` |

---

## 3. Score par domaine (déploiement)

Chaque domaine indique : **état actuel** → **cible 100 %** → **écart**.

| # | Domaine | Actuel | Cible | Écart | Priorité |
|---|---------|-------:|------:|------:|----------|
| A | Environnement dev/build | 25 % | 100 % | 75 % | P0 |
| B | Backend PHP production | 68 % | 100 % | 32 % | P0 |
| C | Auth & identité | 62 % | 100 % | 38 % | P0 |
| D | Catalogue & accueil | 82 % | 100 % | 18 % | P1 |
| E | Panier, commande, paiement | 58 % | 100 % | 42 % | P0 |
| F | Dashboard fournisseur | 78 % | 100 % | 22 % | P1 |
| G | Live commerce (LiveKit) | 52 % | 100 % | 48 % | P0 |
| H | Realtime (Socket.IO) | 55 % | 100 % | 45 % | P1 |
| I | Chat & notifications | 50 % | 100 % | 50 % | P1 |
| J | IA & recommandations | 48 % | 100 % | 52 % | P2 |
| K | Admin plateforme | 28 % | 100 % | 72 % | P2 |
| L | Sécurité & conformité | 35 % | 100 % | 65 % | P0 |
| M | Performance (RDC / 3G) | 45 % | 100 % | 55 % | P1 |
| N | Tests & QA | 8 % | 100 % | 92 % | P0 |
| O | Release stores (EAS) | 30 % | 100 % | 70 % | P0 |
| P | Ops & monitoring | 15 % | 100 % | 85 % | P1 |

**Moyenne pondérée déploiement : ~38 %**

---

## 4. Détail par module — fait / manque / étapes

### A. Environnement dev & build (25 %)

**Fait**
- `package.json` avec scripts Expo, EAS, realtime, IA, smart-home.
- `eas.json` avec profils `development`, `preview`, `production`, `production-apk`.
- `app.json` : bundle IDs `com.kimrah.nouru`, permissions caméra/micro/biometrie, plugin LiveKit.
- `.env.example` et `.env.production.example` documentés.

**Manque pour 100 %**
- `npm install` + vérification que `@livekit/react-native`, OAuth, notifications compilent.
- Premier commit Git + `.gitignore` complet (logs, `.env`, exports `.expo-export-*`).
- Compte Expo/EAS lié au projet (`eas init`, `eas credentials`).
- Dev build Android/iOS testé sur appareil réel.

**Étapes**

| Étape | Action | Commande / fichier | Critère de succès |
|------|--------|-------------------|-------------------|
| A1 | Installer dépendances | `npm install` | `node_modules/expo` présent |
| A2 | Vérifier TypeScript | `npm run typecheck` | 0 erreur |
| A3 | Premier commit | `git add` + commit initial | Historique propre |
| A4 | Configurer EAS | `eas login` + `eas build:configure` | Projet lié au compte Expo |
| A5 | Dev build LiveKit | `eas build --profile development --platform android` | APK installable, WebRTC OK |

---

### B. Backend PHP & base de données (68 %)

**Fait**
- ~40+ endpoints mobiles dans `api_php/` (auth, home, orders, live, marketing, chat, paiement…).
- Migrations/scripts : `scripts/migrate-smart-home.php`, `scripts/apply-2026-06-12-upgrade.php`.
- Paiement : table `nouru_payment_intents`, webhooks Flutterwave, callback MaxiCash.
- Finance : `_commerce_finance.php`, audit `nf_audit`, publish realtime.

**Manque pour 100 %**
- Serveur production (VPS/cloud) avec PHP 8+, MySQL, HTTPS, domaines `api.kimrah.com` / `realtime.kimrah.com`.
- Toutes les migrations SQL exécutées sur la base prod.
- CORS restrictif par origine (app + web).
- Rate limiting, masquage erreurs SQL en prod.
- Backup automatique MySQL + procédure restore documentée.
- Process manager pour Socket.IO et worker IA (PM2 / systemd).

**Étapes**

| Étape | Action | Détail |
|------|--------|--------|
| B1 | Provisionner serveur | VPS (ex. 2 vCPU, 4 Go RAM min.) + certificat SSL |
| B2 | Déployer PHP | Copier `api_php/`, `paiment/`, config PDO prod |
| B3 | Exécuter migrations | `php scripts/migrate-smart-home.php`, upgrade 12/06, schémas live/IA |
| B4 | Variables serveur | JWT, LiveKit, MaxiCash, Flutterwave, SMTP, realtime secrets |
| B5 | Durcir CORS | Remplacer `*` par whitelist domaines NOURU |
| B6 | Lancer realtime | `npm run realtime` via PM2, port 3001 derrière reverse proxy WSS |
| B7 | Health checks | `/health` socket + endpoint PHP ping |

---

### C. Authentification (62 %)

**Fait**
- Login/inscription client & fournisseur, reset password, OTP téléphone (API).
- JWT mobile, SecureStore, historique connexion.
- OAuth Google/Apple préparé (`src/auth/oauthClient.ts`, `api_mobile_auth.php`).
- Biometrie prévue (`expo-local-authentication` dans dependencies).

**Manque pour 100 %**
- Dépendances OAuth installées + dev build (Expo Go insuffisant pour OAuth natif).
- Client IDs Google (Android/iOS/Web) + Apple Sign-In (obligatoire App Store).
- SMTP ou webhook e-mail production pour vérification / reset.
- Webhook SMS production pour OTP.
- `NOURU_JWT_SECRET` fort obligatoire (supprimer fallback local).
- JWT/session imposés sur **tous** les endpoints sensibles.
- Écrans : liste appareils connectés, révocation session.

**Étapes**

| Étape | Action |
|------|--------|
| C1 | `npm install` puis tester `npm run test:auth` |
| C2 | Créer apps Google Cloud + Meta + Apple Developer |
| C3 | Renseigner `.env` : tous les `EXPO_PUBLIC_GOOGLE_*`, `EXPO_PUBLIC_APPLE_*` |
| C4 | Configurer redirect URI `nouru://` |
| C5 | Brancher SMTP (`NOURU_SMTP_*`) ou webhook e-mail |
| C6 | Tester parcours : inscription → vérif e-mail → login → refresh session |
| C7 | Audit PHP : chaque endpoint vérifie `cust_id` / rôle / propriété boutique |

---

### D. Catalogue & accueil (82 %)

**Fait**
- Accueil intelligent v2 avec profils visiteur/nouveau/actif.
- Recherche smart `api_smart_search.php`, tracking événements.
- Boutiques, produits, wishlist, panier, catégories dynamiques.
- `OngleHomeLanding.tsx` + `HomeScreen.tsx` riche.

**Manque pour 100 %**
- Supprimer mocks restants dans `HomeScreen.tsx` (`mock-n1`…`mock-n5`, conversations mock).
- Pagination/infinite scroll uniforme.
- Cache offline catalogue (optionnel v1.0 mais recommandé RDC).
- Tests E2E navigation produit → panier.

**Étapes**

| Étape | Action |
|------|--------|
| D1 | Remplacer blocs `mock-*` par API ou vide gracieux |
| D2 | `php scripts/test-smart-home.php` en CI |
| D3 | Tester accueil anonyme vs connecté sur 3G simulée |

---

### E. Panier, commande & paiement (58 %)

**Fait**
- Flux checkout dans `CartScreen.tsx` : création commande → intention paiement → WebView/lien.
- Providers : MaxiCash (Mobile Money RDC) + Flutterwave (cartes).
- `api_payment_gateway.php` : intents, webhooks, vérification signature Flutterwave.
- Realtime `payment:status` après confirmation.
- Champs coupon dans UI (application côté serveur à valider).

**Manque pour 100 %**
- **Credentials sandbox puis production** MaxiCash + Flutterwave renseignés et testés.
- Webhook MaxiCash signé (`NOURU_MAXICASH_WEBHOOK_SECRET`).
- Test E2E réel : commande → paiement sandbox → statut « Payé » → stock décrémenté.
- Facture PDF/HTML après paiement.
- Rollback stock si paiement échoue (transaction SQL `FOR UPDATE`).
- Retours / remboursements / litiges.
- COD (paiement à la livraison) si requis marché RDC.

**Étapes**

| Étape | Action | Fichiers |
|------|--------|----------|
| E1 | Obtenir credentials MaxiCash sandbox | `.env` : `MAXICASH_*` |
| E2 | Obtenir credentials Flutterwave test | `.env` : `FLW_*` |
| E3 | Exécuter migration `nouru_payment_intents` si absente | SQL / scripts upgrade |
| E4 | Tester Mobile Money sandbox | `CartScreen` + WebView MaxiCash |
| E5 | Tester carte Flutterwave sandbox | redirect + webhook |
| E6 | Vérifier `tbl_payment.payment_status = Payé` | phpMyAdmin / API orders |
| E7 | Implémenter facture PDF | nouveau endpoint ou template PHP |
| E8 | Documenter procédure remboursement | ops + API |

---

### F. Dashboard fournisseur (78 %)

**Fait**
- 11+ sous-écrans : commandes, livraison, promos, marketing, live, config…
- APIs dédiées coupons, fidélité, marketing, branding, auto-reply.
- Publication produit avec upload média.

**Manque pour 100 %**
- Modularisation complète (comme `src/modules/vendor/delivery`).
- Export PDF/Excel commandes.
- Analytics avancées (conversion, panier moyen).
- Permissions fines par action.
- Tests API d’écriture automatisés.

---

### G. Live commerce LiveKit (52 %)

**Fait**
- Module `src/modules/live/`, écrans client/fournisseur.
- API `api_live_commerce.php` très complète (stats, chat, interventions, replay endpoints).
- Services PHP LiveKit : token, room, webhook.
- Fallback expo-av si LiveKit indisponible.

**Manque pour 100 %**
- Serveur LiveKit Cloud ou self-hosted configuré.
- Dev build EAS (**Expo Go ne supporte pas WebRTC natif**).
- Variables : `LIVEKIT_WS_URL`, `LIVEKIT_API_KEY`, `LIVEKIT_API_SECRET`, `EXPO_PUBLIC_LIVEKIT_URL`.
- Test réel : fournisseur stream → client regarde → achat live → intervention split-screen.
- Egress/enregistrement pour replay.
- Stats Socket.IO persistées (Redis).

**Étapes**

| Étape | Action |
|------|--------|
| G1 | Créer projet LiveKit Cloud |
| G2 | Configurer secrets serveur + app |
| G3 | `eas build --profile development` avec plugin LiveKit |
| G4 | Test live 10 min sur Android mid-range + iPhone |
| G5 | Valider achat produit pendant live |

---

### H. Realtime Socket.IO (55 %)

**Fait**
- `realtime/socket-server.js` : rooms, tokens HMAC, publish interne, health.
- Événements live + commerce (payment, order, affiliate…).

**Manque pour 100 %**
- Déploiement prod derrière `wss://realtime.kimrah.com`.
- Redis adapter pour multi-instances.
- Persistance stats live en base.
- Chat full-duplex WebSocket (au lieu de polling partiel).

---

### I. Chat & notifications push (50 %)

**Fait**
- Conversations, envoi messages, archivage, upload média.
- Save push token Expo (`api_save_push_token.php`).
- Écran notifications.

**Manque pour 100 %**
- Deep links push → conversation / commande / live.
- FCM/APNs production (Firebase + Apple Push Key).
- Badges iOS/Android testés sur build store.
- Préférences notifications utilisateur.
- Modération anti-spam.

---

### J. IA & recommandations (48 %)

**Fait**
- `ai_services/` : FastAPI, worker embeddings, recherche.
- Proxy PHP `api_ai_search.php`, client TS.
- Accueil v2 utilise moteur PHP (fonctionne sans Python).

**Manque pour 100 %**
- Worker Python en service prod.
- `ai_services/schema.sql` importé.
- Recherche IA visible dans UI recherche principale.
- Monitoring worker + retries.

---

### K. Admin (28 %)

**Fait**
- `AdminDashboardScreen.tsx`, rôle admin en navigation.

**Manque pour 100 %**
- CRUD utilisateurs, boutiques, modération, KYC, litiges.
- Logs admin, dashboard sécurité.

---

### L. Sécurité & conformité (35 %)

**Fait**
- PDO, SecureStore, secrets LiveKit côté serveur, timeouts HTTP.

**Manque pour 100 %**
- CORS strict, rate limiting, SSL pinning (optionnel v1.1).
- Écrans **Politique de confidentialité** et **Conditions d’utilisation** (obligatoires stores).
- Export / suppression compte (RGPD).
- Bandeau consentement cookies (web).
- `NOURU_SECURITY_PEPPER`, rotation secrets documentée.

---

### M. Performance RDC (45 %)

**Fait**
- Timeouts courts, fallback URL API, profil low-bandwidth LiveKit prévu.

**Manque pour 100 %**
- Compression images upload.
- CDN images.
- Cache offline.
- Tests Android entrée de gamme + réseau 3G.

---

### N. Tests & QA (8 %)

**Fait**
- Scripts manuels : `scripts/test-smart-home.php`, `scripts/test-auth-refresh.js`.
- ErrorBoundary React (sans Sentry).

**Manque pour 100 %**
- Jest + React Native Testing Library.
- E2E Maestro ou Detox : login, panier, checkout, live.
- CI GitHub Actions : typecheck + lint PHP + tests smoke.
- Checklist QA device réel (Android + iOS).

---

### O. Release stores EAS (30 %)

**Fait**
- Config Expo/EAS de base, icônes/splash présents.

**Manque pour 100 %**

| Élément | Fichier | État |
|---------|---------|------|
| Google Play service account | `google-services-key.json` | ❌ Absent |
| Apple ID réel | `eas.json` submit | ❌ Placeholder |
| ASC App ID | `eas.json` | ❌ `YOUR_APP_STORE_CONNECT_APP_ID` |
| Apple Team ID | `eas.json` | ❌ `YOUR_TEAM_ID` |
| Firebase / FCM | Android push prod | ❌ Non configuré |
| Apple Push Key | iOS push prod | ❌ Non configuré |
| Privacy Policy URL | App Store / Play Console | ❌ |
| Screenshots store | — | ❌ |
| Build preview interne | EAS preview | ❌ Non généré |
| Build production store | EAS production | ❌ Non généré |

---

### P. Ops & monitoring (15 %)

**Manque pour 100 %**
- Sentry ou équivalent (crash-free ≥ 99 %).
- Logs centralisés serveur (ELK, Datadog, ou simple rotation + alertes).
- Uptime monitoring API + realtime + LiveKit.
- Runbook incident (paiement down, live down).
- Sauvegardes DB testées.

---

## 5. Plan d’action séquencé vers 100 % déploiement

### Phase 0 — Déblocage immédiat (1–3 jours)

```
[ ] P0-1  npm install && npm run typecheck
[ ] P0-2  git commit initial + .gitignore (logs, .env, dist-*)
[ ] P0-3  Remplir .env local minimal (API URL, JWT dev)
[ ] P0-4  npm start → test sur téléphone même réseau LAN
[ ] P0-5  php scripts/migrate-smart-home.php (base locale)
[ ] P0-6  npm run realtime (terminal séparé)
```

### Phase 1 — Backend production (1 semaine)

```
[ ] P1-1  Serveur VPS + SSL + domaines API/realtime
[ ] P1-2  Déployer api_php + paiment + uploads
[ ] P1-3  Migrations SQL complètes (live, paiement, smart-home, IA)
[ ] P1-4  .env serveur : tous secrets (voir section 6)
[ ] P1-5  CORS whitelist
[ ] P1-6  PM2 : socket-server.js + optionnel ai_services
[ ] P1-7  Test curl/postman : auth, home, orders, payment intent
```

### Phase 2 — Paiement validé (1 semaine)

```
[ ] P2-1  MaxiCash sandbox → commande test → statut Payé
[ ] P2-2  Flutterwave sandbox → webhook → statut Payé
[ ] P2-3  Vérifier décrément stock + rollback si échec
[ ] P2-4  Facture PDF v1
[ ] P2-5  Notification client/fournisseur post-paiement
[ ] P2-6  Passage credentials production (après QA sandbox)
```

### Phase 3 — Auth & OAuth (1 semaine)

```
[ ] P3-1  Google OAuth sur dev build Android/iOS
[ ] P3-2  Apple Sign-In (iOS obligatoire)
[ ] P3-3  SMTP production e-mails transactionnels
[ ] P3-4  OTP SMS production
[ ] P3-5  Audit sécurité endpoints sensibles
```

### Phase 4 — LiveKit & dev build (1–2 semaines)

```
[ ] P4-1  Compte LiveKit + secrets
[ ] P4-2  eas build development Android
[ ] P4-3  Test stream fournisseur → client
[ ] P4-4  Achat pendant live
[ ] P4-5  eas build preview APK interne (beta testeurs)
```

### Phase 5 — Conformité & release (1 semaine)

```
[ ] P5-1  Rédiger Privacy Policy + Terms (pages web ou in-app)
[ ] P5-2  Lier URLs dans App Store Connect / Play Console
[ ] P5-3  google-services-key.json + Firebase
[ ] P5-4  Apple Push Notification key
[ ] P5-5  Mettre à jour eas.json submit (vrais IDs)
[ ] P5-6  eas build --profile production
[ ] P5-7  eas submit (internal track Android, TestFlight iOS)
[ ] P5-8  QA checklist 50 scénarios (voir section 7)
```

### Phase 6 — Qualité & ops (continu, 2–4 semaines)

```
[ ] P6-1  Jest tests critiques (auth, cart, checkout)
[ ] P6-2  GitHub Actions CI
[ ] P6-3  Sentry
[ ] P6-4  Supprimer mocks HomeScreen
[ ] P6-5  Redis Socket.IO si charge > 100 users live
[ ] P6-6  Worker IA en prod
[ ] P6-7  Admin panel minimum viable
```

---

## 6. Variables d’environnement — checklist 100 %

### Mobile (`.env` / EAS secrets)

| Variable | Rôle | État typique |
|----------|------|--------------|
| `EXPO_PUBLIC_APP_ENV` | `production` en release | 🟡 |
| `EXPO_PUBLIC_API_BASE_URL` | `https://api.kimrah.com` | 🟡 domaine à valider |
| `EXPO_PUBLIC_REALTIME_URL` | `wss://realtime.kimrah.com` | ❌ |
| `EXPO_PUBLIC_LIVEKIT_URL` | WebSocket LiveKit | ❌ |
| `EXPO_PUBLIC_GOOGLE_ANDROID_CLIENT_ID` | OAuth Android | ❌ |
| `EXPO_PUBLIC_GOOGLE_IOS_CLIENT_ID` | OAuth iOS | ❌ |
| `EXPO_PUBLIC_GOOGLE_WEB_CLIENT_ID` | OAuth web | ❌ |
| `EXPO_PUBLIC_FACEBOOK_CLIENT_ID` | OAuth Meta | ❌ |
| `EXPO_PUBLIC_APPLE_CLIENT_ID` | Sign in with Apple | ❌ |

### Serveur PHP / Node (non bundlés dans l’app)

| Variable | Rôle | État typique |
|----------|------|--------------|
| `NOURU_JWT_SECRET` | Tokens mobile | ❌ |
| `NOURU_SECURITY_PEPPER` | Hachage sensible | ❌ |
| `NOURU_SMTP_*` | E-mails | ❌ |
| `NOURU_SMS_WEBHOOK_URL` | OTP SMS | ❌ |
| `MAXICASH_MERCHANT_ID` | Paiement RDC | ❌ |
| `MAXICASH_MERCHANT_PASSWORD` | Paiement RDC | ❌ |
| `NOURU_MAXICASH_WEBHOOK_SECRET` | Webhook signé | ❌ |
| `FLW_SECRET_KEY` | Flutterwave | ❌ |
| `FLW_SECRET_HASH` | Webhook Flutterwave | ❌ |
| `LIVEKIT_API_KEY` | LiveKit | ❌ |
| `LIVEKIT_API_SECRET` | LiveKit | ❌ |
| `LIVEKIT_WS_URL` | LiveKit | ❌ |
| `NOURU_REALTIME_INTERNAL_SECRET` | Publish PHP → Socket | ❌ |
| `NOURU_REALTIME_TOKEN_SECRET` | Auth socket client | ❌ |
| `NOURU_AI_API_TOKEN` | Microservice IA | ❌ |

---

## 7. Checklist QA — définition « 100 % déployé »

L’application est **100 % déployée** quand **tous** les items ci-dessous passent sur **build EAS production** (pas Expo Go) :

### Client
- [ ] Inscription e-mail + vérification
- [ ] Login Google (Android + iOS)
- [ ] Login Apple (iOS)
- [ ] Parcourir accueil personnalisé (connecté / anonyme)
- [ ] Recherche produit + ouverture fiche
- [ ] Ajouter au panier multi-boutiques
- [ ] Checkout MaxiCash sandbox → commande « Payé »
- [ ] Checkout Flutterwave sandbox → commande « Payé »
- [ ] Recevoir notification push → ouvre bon écran
- [ ] Regarder live vidéo réel (LiveKit)
- [ ] Acheter produit pendant live
- [ ] Chat avec vendeur (envoi + réception)

### Fournisseur
- [ ] Créer boutique + publier produit avec photo
- [ ] Configurer livraison (pays/ville/frais)
- [ ] Créer coupon + l’appliquer au checkout
- [ ] Démarrer live + voir stats temps réel
- [ ] Traiter commande (changer statut)
- [ ] Répondre message client

### Ops
- [ ] API HTTPS répond < 500 ms p95 (RDC test)
- [ ] Realtime reconnecte après perte réseau
- [ ] Backup DB restauré avec succès (test)
- [ ] Aucune clé secrète dans le repo Git
- [ ] `npm audit` sans vulnérabilité HIGH
- [ ] Builds EAS preview + production générés
- [ ] Soumission store internal / TestFlight acceptée

---

## 8. Calendrier réaliste

| Semaine | Objectif | Score déploiement cible |
|---------|----------|------------------------|
| S1 | Phase 0 + Phase 1 (infra) | ~50 % |
| S2 | Phase 2 paiement sandbox validé | ~60 % |
| S3 | Phase 3 auth + Phase 4 dev build LiveKit | ~72 % |
| S4 | Phase 5 conformité + preview store | ~85 % |
| S5–S6 | Phase 6 qualité, admin, IA, hardening | **100 %** |

**Durée totale estimée : 5 à 8 semaines** (1 dev full-stack + accès credentials tiers).

---

## 9. Risques majeurs

| Risque | Impact | Mitigation |
|--------|--------|------------|
| `node_modules` absent / disque plein | Bloque tout dev | Libérer espace, `npm install`, CI cache |
| Credentials MaxiCash retardés | Bloque revenus RDC | Flutterwave + COD temporaire |
| Apple review sans Sign-In Apple | Rejet iOS | Implémenter avant submit |
| LiveKit sans dev build | Live vidéo faux en Expo Go | EAS development obligatoire |
| CORS `*` en prod | Failles CSRF/data leak | Whitelist avant ouverture publique |
| 0 tests automatisés | Régressions à chaque release | Smoke tests minimum en CI |

---

## 10. Fichiers clés à suivre

| Domaine | Fichiers |
|---------|----------|
| Config app | `app.json`, `eas.json`, `.env.example` |
| API URL | `src/config/api.ts`, `src/config/server.ts` |
| Paiement | `api_php/api_payment_gateway.php`, `src/screens/CartScreen.tsx`, `paiment/gateways/` |
| Auth | `src/auth/oauthClient.ts`, `api_php/api_mobile_auth.php` |
| Live | `src/modules/live/`, `api_php/api_live_commerce.php` |
| Realtime | `realtime/socket-server.js` |
| Accueil v2 | `api_php/api_home_mobile.php`, `docs/SMART_HOME_PERSONNALISEE_V2.md` |
| IA | `ai_services/`, `api_php/api_ai_search.php` |
| Migrations | `scripts/migrate-smart-home.php`, `scripts/apply-2026-06-12-upgrade.php` |

---

## 11. Verdict final

| Question | Réponse |
|----------|---------|
| Peut-on publier en store aujourd’hui ? | **Non** |
| Peut-on faire une bêta interne LAN/XAMPP ? | **Oui**, après `npm install` |
| Plus gros écart vs 100 % ? | **Infra + secrets + QA device + conformité légale** |
| Prochaine action concrète | **Phase 0** : `npm install` → commit Git → remplir `.env` → test téléphone |

---

*Audit généré le 16 juin 2026. Mettre à jour ce fichier après chaque jalon (paiement sandbox OK, dev build OK, submit store OK).*
