const express = require('express');
const bodyParser = require('body-parser');
const cors = require('cors');
const http = require('http');
const WebSocket = require('ws');

const app = express();
app.use(bodyParser.json());
app.use(cors());

const server = http.createServer(app);
const wss = new WebSocket.Server({ server });

// live_id (string) -> Set of WebSocket clients
const liveMap = new Map();
// ws -> Set of live_ids subscribed
const subs = new Map();

function subscribeClient(ws, liveId){
  try{
    const lid = String(liveId);
    let set = liveMap.get(lid);
    if(!set){ set = new Set(); liveMap.set(lid, set); }
    set.add(ws);
    let s2 = subs.get(ws);
    if(!s2){ s2 = new Set(); subs.set(ws, s2); }
    s2.add(lid);
  }catch(e){}
}

function unsubscribeClient(ws){
  try{
    const s = subs.get(ws);
    if(!s) return;
    s.forEach(lid => {
      const set = liveMap.get(lid);
      if(set){ set.delete(ws); if(set.size===0) liveMap.delete(lid); }
    });
    subs.delete(ws);
  }catch(e){}
}

wss.on('connection', (ws, req) => {
  ws.isAlive = true;
  ws.on('pong', ()=> ws.isAlive = true);
  ws.on('message', (msg) => {
    try{
      const d = JSON.parse(msg.toString());
      if(d && d.action === 'subscribe' && d.live_id){
        subscribeClient(ws, d.live_id);
        ws.send(JSON.stringify({ type: 'subscribed', live_id: d.live_id }));
      }
    }catch(e){ }
  });
  ws.on('close', ()=> unsubscribeClient(ws));
});

// Broadcast HTTP endpoint - accept POST JSON { type, live_id, ... }
app.post('/broadcast', (req, res) => {
  const data = req.body || {};
  if(!data.type || !data.live_id) return res.status(400).json({ success:false, error:'missing fields' });
  const lid = String(data.live_id);
  const set = liveMap.get(lid);
  let sent = 0;
  if(set){
    const msg = JSON.stringify(data);
    set.forEach(ws => {
      try{ if(ws.readyState === WebSocket.OPEN){ ws.send(msg); sent++; } }catch(e){}
    });
  }
  return res.json({ success:true, sent });
});

// Health ping
setInterval(() => {
  wss.clients.forEach(ws => {
    if(ws.isAlive === false) return ws.terminate();
    ws.isAlive = false;
    ws.ping(() => {});
  });
}, 30000);

const PORT = process.env.PORT || 8081;
server.listen(PORT, () => console.log('Live WS server listening on port', PORT));
