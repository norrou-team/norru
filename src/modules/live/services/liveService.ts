import { apiPostJson, type ApiResult } from "../../../api/http";
import type { LiveCommerceProduct, LiveCommerceStats } from "../../../api/liveCommerce";

const LIVEKIT_TOKEN_PATH = "/livekit/token-service.php";
const LIVEKIT_ROOM_PATH = "/livekit/room-service.php";

export type LiveRole = "viewer" | "vendor" | "admin";
export type LiveNetworkProfile = "auto" | "low_bandwidth" | "audio_only";

export type LiveKitLiveSummary = {
  id: number;
  title?: string;
  status?: string;
  room?: string;
  started_at?: string | null;
  ended_at?: string | null;
};

export type LiveKitTokenResponse = {
  success: boolean;
  error?: string;
  token?: string;
  ws_url?: string;
  room?: string;
  identity?: string;
  can_publish?: boolean;
  adaptive_stream?: boolean;
  dynacast?: boolean;
  low_bandwidth?: boolean;
  audio_only?: boolean;
  ttl?: number;
  live?: LiveKitLiveSummary;
};

export type LiveKitStatusResponse = {
  success: boolean;
  error?: string;
  live?: LiveKitLiveSummary;
  stats?: LiveCommerceStats;
  products?: LiveCommerceProduct[];
};

export type LiveKitRoomResponse = LiveKitStatusResponse & {
  room?: string;
  token?: LiveKitTokenResponse;
};

type LiveServiceOptions = {
  sessionId?: string | null;
  timeoutMs?: number;
};

export function generateLiveToken(
  liveId: number,
  payload: {
    role?: LiveRole;
    identity?: string;
    lowBandwidth?: boolean;
    audioOnly?: boolean;
  },
  opts?: LiveServiceOptions
) {
  return apiPostJson<LiveKitTokenResponse>(
    LIVEKIT_TOKEN_PATH,
    {
      live_id: liveId,
      role: payload.role ?? "viewer",
      identity: payload.identity,
      low_bandwidth: !!payload.lowBandwidth,
      audio_only: !!payload.audioOnly,
    },
    { sessionId: opts?.sessionId, timeoutMs: opts?.timeoutMs ?? 8000 }
  );
}

// ── Jetons des spectateurs : demandés à l'avance et gardés en mémoire ──────────────────────────────
// Ainsi, passer d'un live à l'autre ne demande plus aucun aller-retour réseau avant d'afficher la vidéo.
type CachedToken = { data: LiveKitTokenResponse; expiresAt: number };
const viewerTokens = new Map<string, CachedToken>();
const viewerTokenRequests = new Map<string, Promise<ApiResult<LiveKitTokenResponse>>>();

function viewerTokenKey(liveId: number, sessionId?: string | null) {
  return `${liveId}:${sessionId || "anon"}`;
}

export function getCachedViewerToken(liveId: number, sessionId?: string | null): LiveKitTokenResponse | null {
  const hit = viewerTokens.get(viewerTokenKey(liveId, sessionId));
  if (!hit) return null;
  if (hit.expiresAt <= Date.now()) {
    viewerTokens.delete(viewerTokenKey(liveId, sessionId));
    return null;
  }
  return hit.data;
}

export function forgetViewerToken(liveId: number, sessionId?: string | null) {
  viewerTokens.delete(viewerTokenKey(liveId, sessionId));
}

/** Jeton spectateur (sans publication) : depuis la mémoire s'il est valide, sinon demandé une seule fois. */
export function fetchViewerToken(liveId: number, sessionId?: string | null, timeoutMs = 8000): Promise<ApiResult<LiveKitTokenResponse>> {
  const cached = getCachedViewerToken(liveId, sessionId);
  if (cached) return Promise.resolve({ ok: true, data: cached });
  const key = viewerTokenKey(liveId, sessionId);
  const running = viewerTokenRequests.get(key);
  if (running) return running;
  const request = generateLiveToken(liveId, { role: "viewer" }, { sessionId, timeoutMs })
    .then((res) => {
      if (res.ok && res.data.success && res.data.token) {
        // Valable bien plus longtemps, mais on renouvelle largement avant l'expiration.
        const ttlMs = Math.min(Number(res.data.ttl || 3600), 3600) * 1000 * 0.5;
        viewerTokens.set(key, { data: res.data, expiresAt: Date.now() + ttlMs });
      }
      return res;
    })
    .finally(() => viewerTokenRequests.delete(key));
  viewerTokenRequests.set(key, request);
  return request;
}

export function prefetchViewerToken(liveId: number, sessionId?: string | null) {
  void fetchViewerToken(liveId, sessionId, 7000).catch(() => undefined);
}

export function createLiveRoom(
  liveId: number,
  payload: { profile?: LiveNetworkProfile } = {},
  opts?: LiveServiceOptions
) {
  return apiPostJson<LiveKitRoomResponse>(
    LIVEKIT_ROOM_PATH,
    { action: "create_live_room", live_id: liveId, profile: payload.profile ?? "auto" },
    { sessionId: opts?.sessionId, timeoutMs: opts?.timeoutMs ?? 9000 }
  );
}

export function endLiveSession(liveId: number, replayUrl?: string, opts?: LiveServiceOptions) {
  return apiPostJson<LiveKitRoomResponse>(
    LIVEKIT_ROOM_PATH,
    { action: "end_live_session", live_id: liveId, replay_url: replayUrl },
    { sessionId: opts?.sessionId, timeoutMs: opts?.timeoutMs ?? 9000 }
  );
}

export function getLiveStatus(liveId: number, opts?: LiveServiceOptions) {
  return apiPostJson<LiveKitStatusResponse>(
    LIVEKIT_ROOM_PATH,
    { action: "get_live_status", live_id: liveId },
    { sessionId: opts?.sessionId, timeoutMs: opts?.timeoutMs ?? 7000 }
  );
}

