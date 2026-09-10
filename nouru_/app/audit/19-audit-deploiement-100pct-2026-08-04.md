# Audit déploiement NOURU — état au 4 août 2026

**Projet :** `C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\nouru_\app`  
**Guide opérationnel (phases détaillées) :** [`../../guide_100_pourcent_nouru.md`](../../guide_100_pourcent_nouru.md)  
**Audit technique précédent :** [18-audit-complet-deploiement-2026-07-17.md](18-audit-complet-deploiement-2026-07-17.md)

---

## 1. Synthèse exécutive

| Indicateur | Score | Commentaire |
|------------|------:|-------------|
| **Fonctionnalités métier codées** | **~80 %** | Auth, catalogue, panier, commandes, vendeur, chat, live, IA, paiement (code) |
| **Gate production automatique** | **9 / 23 (39 %)** | `php scripts/validate-production-stack.php` |
| **Maturité globale estimée** | **61 / 100** | Produit riche, livraison store pas prête |
| **Déploiement production** | **~39 %** | Secrets, stores, E2E, monitoring |

**Décision : NO-GO** pour beta publique et production stores.  
**GO conditionnel** pour alpha interne LAN, après libération disque et migrations MySQL.

---

## 2. Vérifications effectuées le 4 août 2026

| Contrôle | Résultat | Détail |
|----------|----------|--------|
| Espace disque C: | ❌ Critique | **~250 Mo libres** — risque sessions PHP, npm, builds |
| `node_modules` | ✅ OK | Dépendances installées |
| Git | 🟡 Partiel | **Aucun commit** sur `master`, fichiers staged/untracked |
| `validate-production-stack.php` | ❌ 14 échecs | Voir section 3 |
| CORS wildcard `api_php` | ✅ OK | 0 fichier avec `Access-Control-Allow-Origin: *` |
| MaxiCash (`.env`) | ✅ OK | `MAXICASH_*` + webhook secret présents |
| Flutterwave | ❌ | `FLW_SECRET_KEY`, `FLW_SECRET_HASH` absents |
| LiveKit | ❌ | `LIVEKIT_*` absents |
| URLs API Expo | ❌ | `EXPO_PUBLIC_API_BASE_URL`, `EXPO_PUBLIC_DEV_API_BASE_URL` absents au runtime vérifié |
| Firebase / FCM | ❌ | `google-services.json`, `google-services-key.json`, `GoogleService-Info.plist` absents |
| EAS Submit iOS | ❌ | Placeholders dans `eas.json` |
| Sentry | ❌ | `SENTRY_DSN` absent |
| DDL runtime PHP | ❌ | 8 fichiers encore concernés |
| `.easignore` | ✅ OK | Présent |
| `health.php` + backup MySQL | ✅ OK | Scripts ops présents |
| Mocks `HomeScreen` | ✅ OK | Plus de `mock-n*` détectés (nettoyage effectué) |

---

## 3. Gate production — détail des 23 contrôles

### ✅ Validés (9)

1. `MAXICASH_MERCHANT_ID`
2. `MAXICASH_MERCHANT_PASSWORD`
3. `NOURU_MAXICASH_WEBHOOK_SECRET`
4. CORS wildcard absent dans `api_php`
5. DDL runtime désactivé par configuration
6. `health.php` présent
7. Script backup MySQL présent
8. `.easignore` présent
9. MIME uploads configurés

### ❌ En échec (14)

| # | Contrôle | Action pour corriger |
|---|----------|----------------------|
| 1 | `FLW_SECRET_KEY` | Créer compte Flutterwave, copier clé prod/sandbox dans `.env` serveur |
| 2 | `FLW_SECRET_HASH` | Configurer webhook Flutterwave + hash dans `.env` |
| 3 | `LIVEKIT_WS_URL` | Créer projet LiveKit Cloud, URL WSS |
| 4 | `LIVEKIT_API_KEY` | Clé API LiveKit |
| 5 | `LIVEKIT_API_SECRET` | Secret LiveKit (serveur uniquement) |
| 6 | `EXPO_PUBLIC_API_BASE_URL` | URL HTTPS prod, ex. `https://api.nouru.com` |
| 7 | `EXPO_PUBLIC_DEV_API_BASE_URL` | URL dev/preprod HTTPS ou LAN documentée |
| 8 | `google-services.json` | Firebase Console → app Android |
| 9 | `google-services-key.json` | Service account Google Play (EAS submit) |
| 10 | `GoogleService-Info.plist` | Firebase → app iOS |
| 11 | Placeholders Apple `eas.json` | Vrais `appleId`, `ascAppId`, `appleTeamId` |
| 12 | URL API HTTPS | Même que #6, validée par le script |
| 13 | DDL runtime (8 fichiers) | Extraire vers migrations — voir section 6 |
| 14 | `SENTRY_DSN` | Créer projet Sentry, DSN dans env serveur/EAS |

---

## 4. Score par domaine — état vs 100 % déploiement

| Domaine | Actuel | Manque principal | Priorité |
|---------|-------:|------------------|----------|
| Environnement / build | 45 % | Disque plein, 0 commit Git, typecheck à rejouer | P0 |
| Backend PHP | 70 % | Migrations, DDL runtime, E2E commerce | P0 |
| Auth & identité | 70 % | OAuth credentials, schema `tbl_customer`, OTP prod | P0 |
| Catalogue & recherche | 90 % | E2E release, perf 3G | P1 |
| Panier & commandes | 68 % | Parcours E2E non certifié (session/disque) | P0 |
| Paiement | 65 % | MaxiCash OK en config ; sandbox/prod + Flutterwave | P0 |
| Live commerce | 55 % | LiveKit + dev build EAS | P0 |
| Realtime | 60 % | Déploiement WSS prod, Redis si scale | P1 |
| Chat & push | 40 % | Firebase/APNs, deep links | P0 |
| Dashboard vendeur | 72 % | Exports, analytics réelles | P1 |
| Admin | 40 % | Données mockées → API réelles | P2 |
| Sécurité | 55 % | Secrets externalisés, npm audit, 2FA | P0 |
| Tests & QA | 28 % | Pas de Jest/CI/E2E device | P0 |
| Release stores | 35 % | Builds EAS, fiches store, légal | P0 |
| Ops & monitoring | 25 % | Sentry, alertes, restore backup testé | P1 |

---

## 5. Ce qui est FAIT (ne pas reconstruire)

### Application mobile
- Expo SDK 54, TypeScript, navigation multi-rôles (client / fournisseur / admin)
- Accueil intelligent v2 (`api_home_mobile.php`, recommandations, profils)
- Recherche classique + IA/image avec mode dégradé 503
- Panier, wishlist, checkout UI avec MaxiCash / Flutterwave
- Dashboard fournisseur (11+ écrans), publication produit, livraison, coupons, marketing
- Live commerce (UI + API + module LiveKit)
- Chat, notifications, i18n (FR/EN/LN/SW), thème dark/light
- OAuth Google/Apple préparé (`oauthClient.ts`)

### Backend
- 66+ endpoints PHP, bootstrap sécurité CORS (`_security_bootstrap.php`)
- Paiement : `api_payment_gateway.php`, gateways MaxiCash/Flutterwave, webhooks
- Socket.IO avec auth token HMAC, publish interne, health
- Migrations versionnées dans `api_php/migrations/`
- Scripts : `validate-production-stack.php`, `migrate-smart-home.php`, tests auth/commerce

### Progrès depuis juin 2026
- CORS `*` retiré des endpoints PHP
- Paiement intégré côté app (plus « manquant »)
- Accueil intelligent v2
- `.easignore` créé
- MaxiCash configuré dans `.env` local

---

## 6. Ce qui RESTE pour 100 % déploiement

### P0 — Bloquants immédiats

#### 6.1 Machine & dépôt
- [ ] Libérer **≥ 15 Go** sur C: (actuellement ~250 Mo)
- [ ] `npm ci` sans erreur après libération disque
- [ ] Premier commit Git propre (`.env` hors suivi)
- [ ] Rejouer `npm run typecheck` dans terminal propre

#### 6.2 Base de données
- [ ] Backup MySQL + test restauration
- [ ] Appliquer toutes migrations (`commerce`, `conversation`, `smart-home`, `legal`, `pickup`)
- [ ] Corriger schema `tbl_customer` (test auth : `no_columns_for_tbl_customer`)
- [ ] Extraire DDL des 8 fichiers :
  - `ajax_get_profile.php`, `ajax_live_share.php`, `ajax_update_profile.php`
  - `api_ai_assistant.php`, `api_live_commerce.php`, `api_mobile_auth.php`
  - `api_vendor_admin_mobile.php`, `api_vendor_coupon_mobile.php`

#### 6.3 Commerce & paiement (certification)
- [ ] E2E : produit → panier → livraison → commande → `payment_id`
- [ ] MaxiCash **sandbox** : succès, annulation, webhook signé, idempotence
- [ ] Flutterwave : secrets + sandbox + webhook
- [ ] Stock concurrent (2 commandes, stock = 1)
- [ ] Rollback stock/coupon/commission sur échec paiement
- [ ] Facture PDF + historique commande

#### 6.4 Mobile natif & stores
- [ ] Firebase : `google-services.json` + `GoogleService-Info.plist`
- [ ] `google-services-key.json` pour EAS submit Android
- [ ] Remplacer placeholders Apple dans `eas.json`
- [ ] Dev build EAS (LiveKit — **pas Expo Go**)
- [ ] Build preview Android + iOS
- [ ] Push testé sur 2 appareils physiques

#### 6.5 LiveKit
- [ ] Compte LiveKit Cloud + secrets
- [ ] Test live 5 min : hôte + spectateur + chat + achat

#### 6.6 Sécurité & conformité
- [ ] Rotation secrets exposés (SMTP, clés tierces)
- [ ] `npm audit --omit=dev` sans vulnérabilité **critique**
- [ ] Écrans Privacy Policy, CGU, suppression compte
- [ ] `SENTRY_DSN` configuré

### P1 — Avant beta ouverte
- [ ] CI GitHub Actions (typecheck, lint PHP, validate-production-stack)
- [ ] Tests unitaires auth + checkout
- [ ] E2E device (Maestro/Detox) : inscription, achat, paiement
- [ ] Admin : retirer mocks ou masquer en release
- [ ] Deep links push → commande / chat / live
- [ ] Redis adapter Socket.IO si multi-serveur

### P2 — Qualité premium (post-lancement)
- [ ] i18n 100 % parcours critiques
- [ ] Cache offline / mode low-data
- [ ] Worker IA en service prod
- [ ] Exports PDF/Excel vendeur
- [ ] Décomposition écrans monolithiques

---

## 7. Plan d’action séquencé (étapes concrètes)

### Semaine 1 — Déblocage
```
1. Libérer 15+ Go disque (logs, dist-*, .expo-export-*, node_modules regénérable)
2. npm ci && npm run typecheck
3. git commit initial
4. php scripts/migrate-smart-home.php (+ autres migrations)
5. Corriger tbl_customer + npm run test:auth
6. npm start + test téléphone LAN
```

### Semaine 2 — Environnements & paiement
```
1. Domaine HTTPS + hébergement (voir guide_100_pourcent_nouru.md Phase 2)
2. Remplir FLW_*, LIVEKIT_*, EXPO_PUBLIC_* dans secrets hébergeur/EAS
3. MaxiCash sandbox : 3 paiements test (OK / annulé / échec)
4. Flutterwave sandbox si activé
5. Rejouer validate-production-stack → viser ≤ 5 échecs
```

### Semaine 3 — Mobile & live
```
1. Firebase + fichiers google-services (hors Git)
2. eas build --profile development --platform android
3. LiveKit : test stream 2 appareils
4. Push notification test
```

### Semaine 4 — QA & légal
```
1. PrivacyPolicyScreen + TermsScreen + DeleteAccountScreen
2. CI basique .github/workflows/ci.yml
3. Checklist QA section 8 (14 parcours)
4. npm audit fix (critiques)
```

### Semaines 5–8 — Beta & production
```
1. eas build --profile preview (Android + iOS)
2. Beta fermée 10–30 testeurs
3. Corriger P0 remontés
4. eas build --profile production + submit stores (internal/TestFlight)
5. Go/No-Go signé
```

**Durée totale estimée : 45–65 jours ouvrables** (1 dev senior + QA + accès comptes externes).

---

## 8. Variables d’environnement — checklist

### Déjà OK (local vérifié)
- `MAXICASH_MERCHANT_ID`
- `MAXICASH_MERCHANT_PASSWORD`
- `NOURU_MAXICASH_WEBHOOK_SECRET`

### Manquantes (bloquent validateur)
- `FLW_SECRET_KEY`, `FLW_SECRET_HASH`
- `LIVEKIT_WS_URL`, `LIVEKIT_API_KEY`, `LIVEKIT_API_SECRET`
- `EXPO_PUBLIC_API_BASE_URL`, `EXPO_PUBLIC_DEV_API_BASE_URL`
- `SENTRY_DSN`

### Fichiers manquants
- `google-services.json`
- `google-services-key.json`
- `GoogleService-Info.plist`

Voir aussi `.env.example` et `.env.production.example` pour la liste complète.

---

## 9. Checklist QA — définition « 100 % déployé »

Cocher sur **build EAS production**, appareils physiques :

### Client
- [ ] Inscription + vérification e-mail/OTP
- [ ] Login Google (Android) + Apple (iOS)
- [ ] Accueil personnalisé (anonyme + connecté)
- [ ] Recherche → fiche produit → panier
- [ ] Checkout MaxiCash sandbox → statut **Payé**
- [ ] Checkout Flutterwave sandbox → statut **Payé**
- [ ] Notification push → bon écran (deep link)
- [ ] Live vidéo LiveKit + achat pendant live
- [ ] Chat vendeur ↔ client

### Fournisseur
- [ ] Publier produit + photo
- [ ] Configurer livraison
- [ ] Coupon appliqué au checkout
- [ ] Live + stats temps réel
- [ ] Traiter commande reçue

### Ops
- [ ] `validate-production-stack.php` → `success: true`
- [ ] Backup DB restauré avec succès
- [ ] Aucun secret dans Git
- [ ] Sentry reçoit une erreur test
- [ ] Builds preview + production générés
- [ ] Soumission store internal acceptée

---

## 10. Fichiers clés

| Sujet | Chemin |
|-------|--------|
| Validateur prod | `scripts/validate-production-stack.php` |
| Guide phases LWS | `../../guide_100_pourcent_nouru.md` |
| Backlog P0/P1 | `16-backlog-remediation-production-2026-07-14.md` |
| Paiement | `api_php/api_payment_gateway.php`, `src/screens/CartScreen.tsx` |
| Sécurité CORS | `api_php/_security_bootstrap.php` |
| Realtime | `realtime/socket-server.js` |
| EAS | `eas.json`, `app.json` |
| Accueil v2 | `docs/SMART_HOME_PERSONNALISEE_V2.md` |

---

## 11. Verdict final

| Question | Réponse |
|----------|---------|
| Peut-on publier en store aujourd’hui ? | **Non** |
| Peut-on tester en alpha LAN ? | **Oui**, après disque + migrations |
| Plus gros blocage actuel ? | **Disque (~250 Mo)** + **14 contrôles prod** + **E2E non certifié** |
| Prochaine action | Libérer C: → `npm ci` → migrations → `validate-production-stack.php` |

---

*Audit généré le 4 août 2026. Mettre à jour après chaque jalon (validateur vert, sandbox paiement OK, dev build OK, submit store OK).*
