const http = require("http");
const { Server } = require("socket.io");
const { registerLiveHandlers } = require("./handlers/liveHandlers");
const { LiveStateStore } = require("./services/liveStateStore");

const port = Number(process.env.NOURU_REALTIME_PORT || process.env.PORT || 3101);
const corsOrigin = (process.env.NOURU_SOCKET_CORS_ORIGIN || "*")
  .split(",")
  .map((origin) => origin.trim())
  .filter(Boolean);

const server = http.createServer((req, res) => {
  if (req.url === "/health") {
    res.writeHead(200, { "Content-Type": "application/json" });
    res.end(JSON.stringify({ success: true, service: "nouru-realtime", ts: new Date().toISOString() }));
    return;
  }
  res.writeHead(404, { "Content-Type": "application/json" });
  res.end(JSON.stringify({ success: false, error: "not_found" }));
});

const io = new Server(server, {
  cors: {
    origin: corsOrigin.length === 1 && corsOrigin[0] === "*" ? "*" : corsOrigin,
    methods: ["GET", "POST"],
    credentials: false,
  },
  transports: ["websocket", "polling"],
  httpCompression: { threshold: 1024 },
  perMessageDeflate: true,
  pingInterval: 25000,
  pingTimeout: 20000,
  maxHttpBufferSize: 1024 * 1024,
});

const liveStore = new LiveStateStore();

io.use((socket, next) => {
  const auth = socket.handshake.auth || {};
  socket.data.identity = String(auth.identity || socket.handshake.query.identity || socket.id).slice(0, 120);
  socket.data.userId = auth.user_id || auth.userId || socket.handshake.query.user_id || null;
  next();
});

io.on("connection", (socket) => {
  registerLiveHandlers(io, socket, liveStore);
});

server.listen(port, () => {
  console.log(`NOURU realtime Socket.IO listening on :${port}`);
});

