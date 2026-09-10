# NOURU Realtime Socket.IO

Socket.IO diffuse les evenements temps reel du live commerce. LiveKit reste responsable du media video/audio.

## Events

- `live:viewer_join`
- `live:viewer_leave`
- `live:reaction`
- `live:chat_message`
- `live:product_click`
- `live:purchase_event`
- `live:stats`

## Lancement local

```bash
cd realtime
npm install
npm start
```

Variables utiles:

- `NOURU_REALTIME_PORT=3101`
- `NOURU_SOCKET_CORS_ORIGIN=http://localhost:8081,http://10.151.208.8:8081`

