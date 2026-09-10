import { apiPostJson } from "../../../api/http";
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

