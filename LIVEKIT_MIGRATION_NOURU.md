# NOURU LiveKit + Socket.IO Migration

Date: 2026-05-25

## Architecture cible

NOURU garde son live commerce PHP actuel comme socle metier et ajoute deux couches specialisees:

- LiveKit: video, audio, room media, adaptive streaming, dynacast, reconnexion media.
- Socket.IO: chat, reactions, viewers, clics produits, evenements achat, stats instantanees.
- PHP/MySQL: auth, permissions vendeur/admin, creation de live, produits lies, variantes, facturation, analytics persistants.

Flux principal:

1. Le vendeur cree/planifie le live via l'API PHP existante.
2. `livekit/room-service.php` prepare la room LiveKit et conserve `stream_room`.
3. `livekit/token-service.php` genere un token LiveKit selon le role:
   - viewer: subscribe only
   - vendor/admin: publish + subscribe
4. Le client mobile demande le token via `src/modules/live/services/liveService.ts`.
5. Socket.IO diffuse les interactions rapides via `realtime/socket-server.js`.
6. `livekit/webhook-handler.php` persiste les evenements LiveKit importants.

## Fichiers ajoutes

Frontend:

- `nouru_/app/src/modules/live/LiveScreen.tsx`
- `nouru_/app/src/modules/live/components/LiveVideoPlayer.tsx`
- `nouru_/app/src/modules/live/components/LiveChat.tsx`
- `nouru_/app/src/modules/live/components/LiveReactions.tsx`
- `nouru_/app/src/modules/live/components/LiveProductOverlay.tsx`
- `nouru_/app/src/modules/live/hooks/useLiveRoom.ts`
- `nouru_/app/src/modules/live/hooks/useLiveChat.ts`
- `nouru_/app/src/modules/live/services/liveService.ts`
- `nouru_/app/src/realtime/liveEvents.ts`

Backend:

- `livekit/token-service.php`
- `livekit/room-service.php`
- `livekit/webhook-handler.php`
- `livekit/bootstrap.php`

Realtime:

- `realtime/socket-server.js`
- `realtime/events/live-events.js`
- `realtime/handlers/liveHandlers.js`
- `realtime/services/liveStateStore.js`

## Variables production

Configurer sur le serveur:

```env
LIVEKIT_API_KEY=...
LIVEKIT_API_SECRET=...
LIVEKIT_WS_URL=wss://live.nouru.example
LIVEKIT_WEBHOOK_SECRET=...
NOURU_REALTIME_PORT=3101
NOURU_SOCKET_CORS_ORIGIN=https://app.nouru.example,http://10.151.208.8:8081
```

## Migration sans casser Expo Go

La version actuelle continue d'utiliser `expo-av` comme fallback video pour ne pas casser le QR Expo Go.
Pour activer le rendu WebRTC natif LiveKit, il faut ensuite generer un development build Expo avec le SDK LiveKit React Native adapte a la version Expo/RN du projet. Cette etape ne doit pas etre forcee dans Expo Go, car WebRTC natif n'y est pas disponible comme dependance embarquee.

Etapes suivantes:

1. Installer le SDK LiveKit React Native dans une branche dediee.
2. Ajouter le plugin Expo LiveKit/WebRTC dans `app.json`.
3. Remplacer le fallback video de `LiveVideoPlayer.tsx` par la room native LiveKit.
4. Relier `useLiveChat.ts` a `socket.io-client` une fois la dependance installee.
5. Ajouter persistance MySQL des messages Socket.IO si l'on veut une replay chat exacte.
