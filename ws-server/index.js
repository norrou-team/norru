const express = require('express');
const bodyParser = require('body-parser');
const WebSocket = require('ws');

const app = express();
app.use(bodyParser.json({ limit: '10mb' }));

const PORT = process.env.PORT || 8080;

// Simple in-memory list of clients managed by ws library
const server = app.listen(PORT, () => {
  console.log(`WS server listening on http://localhost:${PORT}`);
});

const wss = new WebSocket.Server({ server });

wss.on('connection', (ws, req) => {
  console.log('Client connected');

  ws.on('message', (message) => {
    // Optionally process messages from clients
    console.log('Received from client:', message.toString().slice(0, 200));
  });

  ws.on('close', () => console.log('Client disconnected'));
});

// HTTP endpoint to publish events to all connected websocket clients
app.post('/publish', (req, res) => {
  const payload = req.body || {};
  try {
    const text = JSON.stringify(payload);
    wss.clients.forEach(client => {
      if (client.readyState === WebSocket.OPEN) {
        client.send(text);
      }
    });
    res.json({ ok: true, pushed: true });
  } catch (e) {
    console.error('publish error', e);
    res.status(500).json({ ok: false, error: e.message });
  }
});

// Health check
app.get('/health', (req, res) => res.json({ ok: true }));
