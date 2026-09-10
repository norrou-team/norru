const http = require("http");
const crypto = require("crypto");
const fs = require("fs");
const path = require("path");
const { Server } = require("socket.io");

function loadLocalEnv() {
  const envPath = path.join(__dirname, "..", ".env");
  if (!fs.existsSync(envPath)) return;
  for (const rawLine of fs.readFileSync(envPath, "utf8").split(/\r?\n/)) {
    const line = rawLine.trim();
    if (!line || line.startsWith("#") || !line.includes("=")) continue;
    const separator = line.indexOf("=");
    const key = line.slice(0, separator).trim();
    let value = line.slice(separator + 1).trim();
    if ((value.startsWith('"') && value.endsWith('"')) || (value.startsWith("'") && value.endsWith("'"))) value = value.slice(1, -1);
    if (key && process.env[key] === undefined) process.env[key] = value;
  }
}

loadLocalEnv();

const PORT = Number(process.env.NOURU_REALTIME_PORT || process.env.PORT || 3001);
const APP_ENV = String(process.env.EXPO_PUBLIC_APP_ENV || process.env.APP_ENV || "development").toLowerCase();
const IS_PRODUCTION = APP_ENV === "production" || APP_ENV === "prod";
const ORIGINS = String(process.env.NOURU_REALTIME_ORIGIN || "")
  .split(",")
  .map((value) => value.trim().replace(/\/+$/, ""))
  .filter(Boolean);

const INTERNAL_SECRET = process.env.NOURU_REALTIME_INTERNAL_SECRET || "";
const TOKEN_SECRET = process.env.NOURU_REALTIME_TOKEN_SECRET || INTERNAL_SECRET;

if (IS_PRODUCTION && ORIGINS.length === 0) {
  throw new Error("NOURU_REALTIME_ORIGIN must list allowed origins in production");
}
if (IS_PRODUCTION && (!INTERNAL_SECRET || !TOKEN_SECRET)) {
  throw new Error("NOURU realtime secrets must be configured in production");
}

function isAllowedOrigin(origin) {
  if (!origin) return true; // Native Socket.IO clients do not send a browser Origin header.
  const normalized = String(origin).trim().replace(/\/+$/, "");
  if (ORIGINS.includes(normalized)) return true;
  if (IS_PRODUCTION) return false;
  try {
    const host = new URL(normalized).hostname;
    return host === "localhost" || host === "127.0.0.1" || host === "::1" || /^10\./.test(host) || /^192\.168\./.test(host) || /^172\.(1[6-9]|2\d|3[0-1])\./.test(host);
  } catch {
    return false;
  }
}

function readJson(req) {
  return new Promise((resolve, reject) => {
    let raw = "";
    req.on("data", (chunk) => {
      raw += chunk;
      if (raw.length > 1024 * 256) reject(new Error("payload_too_large"));
    });
    req.on("end", () => {
      try { resolve(raw ? JSON.parse(raw) : {}); } catch (error) { reject(error); }
    });
    req.on("error", reject);
  });
}

function safeRoom(value) {
  const room = String(value || "");
  return /^(user|boutique|order|live):[a-zA-Z0-9_-]{1,128}$/.test(room) ? room : null;
}

function decodeRealtimeToken(token) {
  if (!TOKEN_SECRET || typeof token !== "string" || !token.includes(".")) return null;
  const [encoded, signature] = token.split(".");
  const expected = crypto.createHmac("sha256", TOKEN_SECRET).update(encoded).digest("base64url");
  if (!signature || signature.length !== expected.length || !crypto.timingSafeEqual(Buffer.from(signature), Buffer.from(expected))) return null;
  try {
    const payload = JSON.parse(Buffer.from(encoded, "base64url").toString("utf8"));
    if (!payload.user_id || Number(payload.exp || 0) < Math.floor(Date.now() / 1000)) return null;
    return payload;
  } catch {
    return null;
  }
}

const server = http.createServer(async (req, res) => {
  if (req.url === "/health") {
    res.writeHead(200, { "content-type": "application/json" });
    res.end(JSON.stringify({ ok: true, service: "nouru-realtime", port: PORT }));
    return;
  }
  if (req.url === "/publish" && req.method === "POST") {
    if (!INTERNAL_SECRET || req.headers["x-nouru-realtime-secret"] !== INTERNAL_SECRET) {
      res.writeHead(401, { "content-type": "application/json" });
      res.end(JSON.stringify({ ok: false, error: "unauthorized" }));
      return;
    }
    try {
      const body = await readJson(req);
      const event = String(body.event || "").slice(0, 100);
      const targetRooms = Array.isArray(body.rooms) ? body.rooms.map(safeRoom).filter(Boolean) : [];
      if (!/^(affiliate|wallet|payment|order|coupon|notification):[a-z_]+$/.test(event) || targetRooms.length === 0) {
        res.writeHead(422, { "content-type": "application/json" });
        res.end(JSON.stringify({ ok: false, error: "invalid_event" }));
        return;
      }
      for (const room of targetRooms) io.to(room).emit(event, { ...(body.payload || {}), realtime_at: new Date().toISOString() });
      res.writeHead(200, { "content-type": "application/json" });
      res.end(JSON.stringify({ ok: true, rooms: targetRooms.length }));
    } catch {
      res.writeHead(400, { "content-type": "application/json" });
      res.end(JSON.stringify({ ok: false, error: "invalid_json" }));
    }
    return;
  }
  res.writeHead(404);
  res.end();
});

const io = new Server(server, {
  cors: {
    origin(origin, callback) {
      callback(isAllowedOrigin(origin) ? null : new Error("origin_not_allowed"), isAllowedOrigin(origin));
    },
    methods: ["GET", "POST"],
  },
  transports: ["websocket", "polling"],
  perMessageDeflate: true,
});

const rooms = new Map();

function roomKey(liveId) {
  return `live:${Number(liveId) || 0}`;
}

function chatRoomKey(convId) {
  return `chat:${Number(convId) || 0}`;
}

function ensureStats(liveId) {
  const key = roomKey(liveId);
  if (!rooms.has(key)) {
    rooms.set(key, {
      live_id: Number(liveId) || 0,
      viewers: 0,
      likes: 0,
      reactions: {},
      product_clicks: {},
      purchases: 0,
      revenue: 0,
      sockets: new Set(),
    });
  }
  return rooms.get(key);
}

function publicStats(stats) {
  return {
    live_id: stats.live_id,
    viewers: stats.sockets.size,
    likes: stats.likes,
    reactions: stats.reactions,
    product_clicks: stats.product_clicks,
    purchases: stats.purchases,
    revenue: stats.revenue,
    updated_at: new Date().toISOString(),
  };
}

function broadcastStats(liveId) {
  const stats = ensureStats(liveId);
  io.to(roomKey(liveId)).emit("live:stats", publicStats(stats));
}

io.on("connection", (socket) => {
  socket.on("commerce:subscribe", (payload = {}, acknowledge) => {
    const claims = decodeRealtimeToken(payload.token || socket.handshake.auth?.token);
    if (!claims) {
      if (typeof acknowledge === "function") acknowledge({ ok: false, error: "invalid_token" });
      return;
    }
    socket.data.commerceUserId = Number(claims.user_id);
    socket.join(`user:${Number(claims.user_id)}`);
    if (claims.boutique_id) socket.join(`boutique:${Number(claims.boutique_id)}`);
    if (payload.order_id && String(payload.order_id).length <= 128) socket.join(`order:${String(payload.order_id)}`);
    if (typeof acknowledge === "function") acknowledge({ ok: true });
  });

  socket.on("chat:join", (payload = {}, acknowledge) => {
    const claims = decodeRealtimeToken(payload.token || "");
    const convId = Number(payload.conv_id || 0);
    if (!claims || claims.scope !== "chat" || Number(claims.chat_conv_id || 0) !== convId || convId <= 0) {
      if (typeof acknowledge === "function") acknowledge({ ok: false, error: "invalid_chat_token" });
      return;
    }
    const room = chatRoomKey(convId);
    socket.join(room);
    socket.data.chatUserId = Number(claims.user_id);
    socket.data.chatRooms = socket.data.chatRooms || new Set();
    socket.data.chatRooms.add(convId);
    const peerOnline = (io.sockets.adapter.rooms.get(room)?.size || 0) > 1;
    socket.to(room).emit("chat:presence", { conv_id: convId, user_id: socket.data.chatUserId, online: true });
    if (typeof acknowledge === "function") acknowledge({ ok: true, conv_id: convId, peer_online: peerOnline });
  });

  socket.on("chat:leave", (payload = {}) => {
    const convId = Number(payload.conv_id || 0);
    if (!convId || !socket.data.chatRooms?.has(convId)) return;
    const room = chatRoomKey(convId);
    socket.leave(room);
    socket.data.chatRooms.delete(convId);
    socket.to(room).emit("chat:typing", { conv_id: convId, user_id: socket.data.chatUserId || null, typing: false });
    socket.to(room).emit("chat:presence", { conv_id: convId, user_id: socket.data.chatUserId || null, online: false });
  });

  socket.on("chat:typing", (payload = {}) => {
    const convId = Number(payload.conv_id || 0);
    if (!convId || !socket.data.chatRooms?.has(convId)) return;
    socket.to(chatRoomKey(convId)).emit("chat:typing", {
      conv_id: convId,
      user_id: socket.data.chatUserId || null,
      typing: !!payload.typing,
    });
  });

  socket.on("chat:message", (payload = {}) => {
    const convId = Number(payload.conv_id || 0);
    if (!convId || !socket.data.chatRooms?.has(convId)) return;
    socket.to(chatRoomKey(convId)).emit("chat:message", {
      conv_id: convId,
      sender_id: socket.data.chatUserId || null,
      created_at: new Date().toISOString(),
    });
  });

  socket.on("live:viewer_join", (payload = {}) => {
    const liveId = Number(payload.live_id || payload.liveId || 0);
    if (!liveId) return;
    const key = roomKey(liveId);
    socket.join(key);
    socket.data.liveId = liveId;
    ensureStats(liveId).sockets.add(socket.id);
    broadcastStats(liveId);
  });

  socket.on("live:viewer_leave", (payload = {}) => {
    const liveId = Number(payload.live_id || socket.data.liveId || 0);
    if (!liveId) return;
    const key = roomKey(liveId);
    socket.leave(key);
    ensureStats(liveId).sockets.delete(socket.id);
    broadcastStats(liveId);
  });

  socket.on("live:reaction", (payload = {}) => {
    const liveId = Number(payload.live_id || socket.data.liveId || 0);
    if (!liveId) return;
    const reaction = String(payload.reaction || "like").slice(0, 32);
    const stats = ensureStats(liveId);
    stats.likes += 1;
    stats.reactions[reaction] = (stats.reactions[reaction] || 0) + 1;
    io.to(roomKey(liveId)).emit("live:reaction", { live_id: liveId, reaction, user_id: payload.user_id || null, created_at: new Date().toISOString() });
    broadcastStats(liveId);
  });

  socket.on("live:chat_message", (payload = {}) => {
    const liveId = Number(payload.live_id || socket.data.liveId || 0);
    const message = String(payload.message || "").trim().slice(0, 500);
    if (!liveId || !message) return;
    io.to(roomKey(liveId)).emit("live:chat_message", {
      id: payload.id || `socket-${Date.now()}-${Math.random().toString(16).slice(2)}`,
      live_id: liveId,
      user_id: payload.user_id || null,
      user: String(payload.user || "Client").slice(0, 80),
      message,
      created_at: new Date().toISOString(),
    });
  });

  socket.on("live:product_click", (payload = {}) => {
    const liveId = Number(payload.live_id || socket.data.liveId || 0);
    const productId = String(payload.product_id || "");
    if (!liveId || !productId) return;
    const stats = ensureStats(liveId);
    stats.product_clicks[productId] = (stats.product_clicks[productId] || 0) + 1;
    io.to(roomKey(liveId)).emit("live:product_click", { live_id: liveId, product_id: productId, created_at: new Date().toISOString() });
    broadcastStats(liveId);
  });

  socket.on("live:purchase_event", (payload = {}) => {
    const liveId = Number(payload.live_id || socket.data.liveId || 0);
    if (!liveId) return;
    const stats = ensureStats(liveId);
    stats.purchases += 1;
    stats.revenue += Number(payload.amount || 0);
    io.to(roomKey(liveId)).emit("live:purchase_event", { ...payload, live_id: liveId, created_at: new Date().toISOString() });
    broadcastStats(liveId);
  });

  socket.on("disconnect", () => {
    for (const convId of socket.data.chatRooms || []) {
      socket.to(chatRoomKey(convId)).emit("chat:typing", { conv_id: convId, user_id: socket.data.chatUserId || null, typing: false });
      socket.to(chatRoomKey(convId)).emit("chat:presence", { conv_id: convId, user_id: socket.data.chatUserId || null, online: false });
    }
    const liveId = Number(socket.data.liveId || 0);
    if (!liveId) return;
    ensureStats(liveId).sockets.delete(socket.id);
    broadcastStats(liveId);
  });
});

server.listen(PORT, () => {
  console.log(`NOURU realtime server listening on :${PORT}`);
});
