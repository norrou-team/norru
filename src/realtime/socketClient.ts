import { getApiBaseCandidates } from "../config/api";

type SocketLike = {
  auth?: Record<string, unknown>;
  connected?: boolean;
  disconnect: () => void;
  emit: (event: string, payload?: unknown, acknowledge?: (result: unknown) => void) => void;
  on: (event: string, callback: (...args: any[]) => void) => void;
  off: (event: string, callback?: (...args: any[]) => void) => void;
};

export type LiveSocket = SocketLike;

declare const require: undefined | ((id: string) => any);

let socket: SocketLike | null = null;
let socketUrl = "";
let ioFactory: null | ((url: string, options: Record<string, unknown>) => SocketLike) = null;
const env = (((globalThis as any).process || {}).env || {}) as Record<string, string | undefined>;

function getIoFactory() {
  if (ioFactory) return ioFactory;
  if (typeof require !== "function") return null;

  try {
    const socketIo = require("socket.io-client");
    ioFactory = socketIo.io || socketIo.default || socketIo;
    return ioFactory;
  } catch {
    return null;
  }
}

function originWithPort(raw: string, port: string) {
  try {
    const url = new URL(raw);
    url.port = port;
    url.pathname = "";
    url.search = "";
    url.hash = "";
    return url.toString().replace(/\/$/, "");
  } catch {
    return "";
  }
}

export function getRealtimeUrl() {
  const explicit = (env.EXPO_PUBLIC_REALTIME_URL || "").trim().replace(/\/+$/, "");
  if (explicit) return explicit;
  const port = (env.EXPO_PUBLIC_REALTIME_PORT || "3001").trim();
  const firstApiBase = getApiBaseCandidates()[0] || "";
  return originWithPort(firstApiBase, port);
}

export function getLiveSocket(sessionId?: string | null) {
  const nextUrl = getRealtimeUrl();
  if (!nextUrl) return null;
  const io = getIoFactory();
  if (!io) return null;
  if (socket && socketUrl === nextUrl) {
    if (sessionId) socket.auth = { ...(socket.auth || {}), sessionId };
    return socket;
  }
  socket?.disconnect();
  socketUrl = nextUrl;
  socket = io(nextUrl, {
    transports: ["websocket", "polling"],
    auth: { sessionId: sessionId || "" },
    autoConnect: true,
    reconnection: true,
    reconnectionAttempts: Infinity,
    reconnectionDelay: 800,
    timeout: 8000,
  });
  return socket;
}

export function closeLiveSocket() {
  socket?.disconnect();
  socket = null;
  socketUrl = "";
}
