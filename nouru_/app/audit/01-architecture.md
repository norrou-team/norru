# 1. Architecture générale

## Stack technique

| Couche | Technologie | Version |
|--------|-------------|---------|
| Framework | React Native | 0.81.5 |
| Plateforme | Expo SDK | 54 |
| Langage | TypeScript | 5.9.2 |
| Navigation | @react-navigation/native | 7.2.2 |
| État global | React Context API | — |
| Stockage sécurisé | expo-secure-store | dernier |
| Push | expo-notifications | 0.32.17 |
| Media | expo-image-picker, expo-camera | 17.x |
| Géoloc | expo-location + react-native-maps | — |
| Live vidéo | @livekit/react-native + livekit-client | — |
| Temps réel | socket.io-client | — |
| Carrousels | react-native-snap-carousel, reanimated-carousel | — |
| Gestes/anim | react-native-gesture-handler, reanimated | — |
| Backend | PHP 7+/8 sur XAMPP (prod : api.kimrah.com) | — |
| Realtime serveur | Node.js + Socket.IO (port 3001) | — |
| Vidéo SFU | LiveKit (token-service.php) | — |

## Points d'entrée

- **`index.ts`** — Bootstrap WebRTC globals, enregistrement LiveKit, `registerRootComponent(App)`
- **`App.tsx`** — Pile de 7 providers : `SafeArea → Theme → I18n → Currency → Auth → Cart → Favorites` → `RootTabs`

## Structure des dossiers `src/`

```
src/
├─ screens/              18 écrans + 11 sous-écrans dashboard
├─ components/           Composants réutilisables (dashboard/, home/, profile/)
├─ navigation/           RootTabs.tsx (navigation centrale, modals, FAB)
├─ context/              Auth, Cart, Favorites, Theme, I18n, Currency, Api
├─ api/                  http.ts + endpoints/ (11 groupes)
├─ auth/                 AuthContext.tsx
├─ hooks/                useRealtimeInbox, useVendorAdminSection
├─ i18n/                 translations.ts (fr/en/ln/zh)
├─ theme/                colors.ts (light/dark)
├─ realtime/             liveEvents.ts, socketClient.ts
├─ modules/              live/ + vendor/delivery/
├─ admin_nouru/          AdminDashboardScreen.tsx
├─ types/                Product.ts
├─ utils/                systemNotifications.ts, userPhoto.ts
└─ uploads/
```

## Configuration

- **[src/config/api.ts](../src/config/api.ts)** — Résolution URL dev/prod avec fallbacks
  - `EXPO_PUBLIC_DEV_PC_IP`
  - `EXPO_PUBLIC_API_BASE_URL`
  - Préfixe : `/00/htdocs/EVANTO/KIMRAH`
  - Gère émulateur Android (`10.0.2.2`) et iOS (`localhost`)
- **[src/config/server.ts](../src/config/server.ts)** — Utilitaires test de connexion
- **`.env.example`** — Variables Expo, LiveKit, push tokens, debug
- **`.env.production.example`** — `https://api.kimrah.com`, `https://realtime.kimrah.com`

## Backend PHP

- `api_php/` — Endpoints REST (auth, products, cart, wishlist, orders, dashboard, live, marketing…)
- `livekit/` — Token & room services
- `realtime/socket-server.js` — Serveur WebSocket events
- Sessions PHP côté serveur, exposées au mobile via header `X-Session-Id`

## Diagramme des couches

```mermaid
flowchart TB
    UI[Screens & Components RN]
    CTX[Contexts: Auth, Cart, Favorites, Theme, I18n, Currency]
    API[API Client http.ts + endpoints/]
    REALTIME[Realtime: socket.io + LiveKit]
    BACKEND_PHP[Backend PHP /api_php]
    BACKEND_NODE[Node socket-server.js :3001]
    LIVEKIT[LiveKit SFU + token-service.php]
    DB[(MySQL)]

    UI --> CTX
    CTX --> API
    UI --> REALTIME
    API --> BACKEND_PHP
    REALTIME --> BACKEND_NODE
    REALTIME --> LIVEKIT
    BACKEND_PHP --> DB
    BACKEND_NODE --> DB
    LIVEKIT --> BACKEND_PHP
```
