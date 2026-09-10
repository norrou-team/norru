# 7. Performance & optimisations

## 7.1 Problèmes détectés

### Bundle & démarrage
- ❌ Pas de code-splitting (toutes les routes chargées au boot)
- ❌ Images bundlées non triées (assets non utilisés inclus)
- **Fix :**
  - Lazy loading des écrans via `React.lazy` + Suspense
  - `expo-asset` precache uniquement essentiels
  - `npx expo-optimize` pour compresser assets

### Chargement images
- ❌ Pas de cache images structuré
- ❌ Pas de placeholder/skeleton uniforme
- **Fix :**
  - `expo-image` (cache automatique, blurhash placeholder)
  - Prefetch images visibles
  - WebP côté serveur

### API & réseau
- ❌ Requêtes en cascade (product → vendor → reviews)
- ❌ Fallback URLs multi-essais ralentissent dev/prod
- **Fix :**
  - `Promise.all` quand requêtes indépendantes
  - Centraliser URL résolue dès le boot
  - HTTP/2 côté serveur (Apache `mod_http2`)
  - Cache HTTP (`ETag`, `Cache-Control`) sur catégories, produits

### Listes
- HomeScreen feed peut accumuler items sans cleanup
- **Fix :**
  - `FlashList` (Shopify) à la place de `FlatList`
  - `removeClippedSubviews={true}` + `windowSize` ajusté
  - Pagination + infinite scroll
  - Virtual list pour conversations

### Mémoire
- ❌ Possibles fuites contextes (subscriptions non cleanup)
- **Fix :** vérifier tous les `useEffect` ont un cleanup, abort requêtes au unmount (`AbortController`)

### Animations
- Reanimated 3 utilisé : ✅ bon choix
- **Fix :** éviter `setState` dans `useEffect` animé, préférer `useSharedValue`

## 7.2 Optimisations spécifiques RDC / Afrique

| # | Optimisation | Impact |
|---|--------------|--------|
| 1 | **Compression images upload** (resize 1600×1600, q=0.8) | -70 % bande passante |
| 2 | **Mode lite** : toggle "économie données" (no autoplay live, thumbnails petits) | UX 3G/EDGE |
| 3 | **Offline catalog** (WatermelonDB cache produits populaires) | App utilisable hors-ligne |
| 4 | **Prefetch intelligent** (next product, next page produit) | Perception fluide |
| 5 | **WebP côté serveur** + CDN africain (Cloudflare avec POP Lagos/Johannesburg) | -50 % temps chargement |
| 6 | **Lazy load vidéos** avec poster image | Évite download inutile |
| 7 | **Resume upload** (chunked) en cas de coupure | Vendor productivité |
| 8 | **Skeleton screens partout** | Perception perfomance |
| 9 | **Profil réseau LiveKit "low-bandwidth"** (déjà présent) | ✅ |
| 10 | **APK splits par ABI** (arm64, armv7) | -40 % taille install |

## 7.3 Monitoring

- ❌ Aucun outil actuellement
- **Recommandé :**
  - **Sentry Performance** : traces transactions, web vitals mobile
  - **Firebase Performance Monitoring** : démarrage app, écrans
  - **Reactotron** (dev) : inspection redux/context, network
  - **Flipper** (dev) : layout, network, plugins customs

## 7.4 Métriques à viser

| Métrique | Cible |
|----------|-------|
| Cold start | < 2 s sur device mid-range |
| Time-to-interactive HomeScreen | < 3 s en 4G |
| Bundle JS gzipped | < 4 MB |
| APK size | < 25 MB (avec splits ABI) |
| FPS animations | 60 fps constant |
| Image LCP | < 2.5 s |
| API p95 latency | < 500 ms |

## 7.5 Build & déploiement

- **EAS Build** configuré (`eas.json` présent)
- **À ajouter :**
  - EAS Update (OTA mises à jour JS sans store)
  - Builds preview par PR
  - Profil `production-china` (si distribution Chine)
  - Sentry sourcemaps upload automatique
