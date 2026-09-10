# EVANTO WebSocket Server

Lightweight WebSocket server used to broadcast chat events to admin front-ends.

Requirements
- Node.js (14+ recommended)

Install

```bash
cd ws-server
npm install
```

Run

```bash
npm start
```

What it does
- Accepts WebSocket connections from browser clients.
- Exposes an HTTP POST `/publish` endpoint that accepts a JSON payload and broadcasts it to all connected WebSocket clients.

Usage from PHP
- After inserting a new message into the DB, POST the message JSON to `http://127.0.0.1:8080/publish`.

Example payload

```json
{
  "type": "message",
  "data": {
    "msg_id": 123,
    "sender_id": 5,
    "receiver_id": 10,
    "message": "Bonjour",
    "created_at": "2025-11-30 12:34:56"
  }
}
```

Client-side
- The admin UI will open a WebSocket to `ws://localhost:8080` and listen for incoming payloads. When a `type: message` event arrives it will append the message to the conversation if it matches the currently open contact.
