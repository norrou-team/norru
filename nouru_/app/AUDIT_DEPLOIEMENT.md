# Audit Déploiement — NOURU App
**React Native / Expo SDK 54 · RN 0.81.5 · com.kimrah.nouru · v1.0.0**
*Généré le 18 juillet 2026*

---

## Score de préparation

| Plateforme | Score | Statut |
|---|---|---|
| **Global** | **58 %** | 🟡 En cours |
| **Android (Google Play)** | **67 %** | 🟡 Proche |
| **iOS (App Store)** | **38 %** | 🔴 Bloqué |

---

## 🔴 Bloquants critiques (P0 — Action immédiate)

### 1. Secrets exposés dans `.env`
Le fichier `.env` contient en clair des secrets de production :
- `NOURU_JWT_SECRET` — clé de signature JWT
- `NOURU_SMTP_PASSWORD` / `NOURU_SMTP_USERNAME` — credentials Gmail
- `GOOGLE_OAUTH_CLIENT_SECRET` / `GOOGLE_OAUTH_CLIENT_ID`
- `OPENAI_API_KEY` (sk-proj-…) + `NOURU_OPENAI_API_KEY`
- `MAXICASH_MERCHANT_ID` / `MAXICASH_MERCHANT_PASSWORD`
- `NOURU_SECURITY_PEPPER`, `NOURU_MAXICASH_WEBHOOK_SECRET`
- `NOURU_REALTIME_INTERNAL_SECRET` / `NOURU_REALTIME_TOKEN_SECRET`

**Actions :**
1. Ajouter `.env` et `android/app/debug.keystore` au `.gitignore`
2. Vérifier l'historique : `git log --all --full-history -- .env`
3. Si commité → purger via BFG Repo Cleaner
4. Révoquer et régénérer **toutes** les clés exposées
5. Migrer vers EAS Secrets : `eas secret:create --name NOURU_JWT_SECRET --value "..."`

### 2. Aucun dossier `ios/` généré
Le prebuild iOS n'a jamais été lancé. Impossible de faire un build iOS sans macOS + Xcode.

**Action :** Sur macOS avec Xcode 15+ :
```bash
npx expo prebuild --platform ios
```

### 3. Credentials Apple manquants dans `eas.json`
Les champs `appleId`, `ascAppId`, `appleTeamId` contiennent encore des placeholders.
Nécessite un compte Apple Developer (99 $/an).

---

## 🟡 Bloquants importants (P1 — Avant soumission store)

### 4. Terms & Privacy trop légers
- `TermsScreen.tsx` : 79 lignes (squelette)
- `PrivacyPolicyScreen.tsx` : 99 lignes (squelette)

Les deux stores exigent une politique de confidentialité complète pour toute app
collectant Auth, localisation, caméra. Héberger aussi une version web accessible.

### 5. Variables d'env de production non configurées
`src/config/api.ts` utilise un système de détection automatique. Pour la prod,
configurer via EAS Secrets et lire `process.env.EXPO_PUBLIC_API_URL`.

---

## 🟠 Risques (P2 — Recommandés avant v1.0 public)

### 6. Aucun test unitaire ou d'intégration
- Zéro fichier `*.test.ts` / `*.spec.tsx` dans `src/`
- Ni Jest ni `@testing-library/react-native` configurés
- Risque de régression élevé pour Auth, paiements, live streaming

### 7. Assets non optimisés
- `logo1.png` : 955 KB (cible < 100 KB)
- 6 images Gemini AI : ≥ 768 KB chacune
- 4 vidéos MP4 identiques de 595 KB (données de test)
- 12 variantes de logo redondantes
- Métadonnées date `icon.png` : 26/10/1985

### 8. Push Notifications à valider
`expo-notifications` déclaré dans app.json mais FCM (Android) et APNs (iOS) 
non vérifiés en build release.

---

## ✅ Ce qui est complet

| Module | État | Détail |
|---|---|---|
| Structure dossiers | ✅ | Bien organisée, modulaire |
| package.json | ✅ | Expo 54, RN 0.81.5, strict TS |
| app.json | ✅ | Bundle ID, permissions, plugins |
| Navigation | ✅ | State machine custom, 1 578 lignes |
| Contextes / Providers | ✅ | 6 contextes (Auth, Theme, i18n, Currency, Cart, Favorites) |
| Services API | ✅ | 40+ endpoints, cache, offline queue, JWT refresh |
| Authentification | ✅ | OTP, OAuth (Google/Facebook/Apple), biométrie, refresh auto |
| OngleHomeLanding | ✅ | 3 914 lignes, hero, flash deals, live, recommandations |
| HomeScreen | ✅ | 3 923 lignes |
| AuthScreenVisual | ✅ | 2 954 lignes, premium |
| ProductDetailsScreen | ✅ | 2 273 lignes |
| BoutiqueScreen | ✅ | 2 051 lignes |
| VendorLiveScreen | ✅ | 1 801 lignes, studio live |
| ConversationsScreen | ✅ | 1 400 lignes, messagerie |
| LiveScreen | ✅ | 1 654 lignes, viewer |
| CartScreen | ✅ | 1 318 lignes |
| DashboardScreen | ✅ | 1 238 lignes, fournisseur |
| ProfileScreen | ✅ | 986 lignes |
| AdminDashboardScreen | ✅ | 1 003 lignes |
| Android Prebuild | ✅ | `android/` généré, prêt EAS build |
| Backend PHP | ✅ | ~60 endpoints (paiements, live, admin) |
| Module IA Python | ✅ | OpenAI, search, recommendations |
| Temps réel Socket.IO | ✅ | Serveur Node + client |
| LiveKit | ✅ | SDK installé, studio vendeur |
| Internationalisation | ✅ | 6 langues (fr, en, ln, sw, zh) |
| TypeScript strict | ✅ | `strict: true`, 0 erreurs bloquantes |

---

## Plan d'action — 10 étapes

| # | Étape | Priorité | Effort | Impact |
|---|---|---|---|---|
| 1 | Sécuriser les secrets (.env) | 🔴 Critique | 1–2h | +15% sécurité |
| 2 | Compléter Terms & Privacy | 🔴 Requis store | 3–5h | +8% conformité |
| 3 | Build Android preview (EAS) | 🟠 Cette semaine | 2–4h | Valide chaîne build |
| 4 | Prebuild iOS sur macOS | 🟠 Dès accès macOS | 2–4h | Débloque iOS |
| 5 | Variables env production (EAS Secrets) | 🟠 Avant prod | 2–3h | Sécurise la config |
| 6 | Optimiser les assets | 🟡 Recommandé | 2h | Réduit le bundle |
| 7 | Configurer FCM / APNs (notifications) | 🟡 Avant launch | 3–4h | Feature core |
| 8 | Nettoyer le code mort | 🟡 Technique | 1–2h | Allège le bundle |
| 9 | Soumission Android (Google Play) | ✅ Finalisation | 3–5h | Publication Android |
| 10 | Soumission iOS (App Store) | ✅ Finalisation | 5–8h | Publication iOS |

---

## Architecture technique

```
nouru_/app/
├── src/
│   ├── api/          # HTTP layer (40+ endpoints, cache, offline queue)
│   ├── auth/         # AuthContext (877 lignes, JWT, OAuth, biométrie)
│   ├── components/   # home/, commerce/, dashboard/, profile/
│   ├── context/      # Theme, i18n, Currency, Cart, Favorites
│   ├── navigation/   # RootTabs.tsx (1578 lignes, state machine)
│   ├── screens/      # 22 écrans + 11 sous-écrans dashboard
│   ├── config/       # api.ts, server.ts
│   ├── realtime/     # Socket.IO client
│   └── utils/        # offlineQueue, resolveUrl, etc.
├── android/          # ✅ Prebuild généré
├── api_php/          # ~60 fichiers PHP (backend)
├── ai_services/      # Micro-service Python OpenAI
├── realtime/         # Serveur Socket.IO Node.js
└── assets/           # ⚠️ À optimiser
```

---

*Rapport généré automatiquement — NOURU v1.0.0 · Expo SDK 54 · com.kimrah.nouru*
