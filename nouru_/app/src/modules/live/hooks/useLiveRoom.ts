import { useCallback, useEffect, useMemo, useRef, useState } from "react";
import {
  generateLiveToken,
  getLiveStatus,
  type LiveKitLiveSummary,
  type LiveNetworkProfile,
  type LiveRole,
} from "../services/liveService";
import type { LiveCommerceStats } from "../../../api/liveCommerce";

export type LiveRoomConnectionState = "idle" | "requesting_token" | "ready" | "degraded" | "error";

type UseLiveRoomParams = {
  liveId?: number;
  sessionId?: string | null;
  role?: LiveRole;
  enabled?: boolean;
  lowBandwidth?: boolean;
  audioOnly?: boolean;
};

export function useLiveRoom({
  liveId,
  sessionId,
  role = "viewer",
  enabled = true,
  lowBandwidth = true,
  audioOnly = false,
}: UseLiveRoomParams) {
  const [connectionState, setConnectionState] = useState<LiveRoomConnectionState>("idle");
  const [token, setToken] = useState<string | null>(null);
  const [wsUrl, setWsUrl] = useState<string | null>(null);
  const [roomName, setRoomName] = useState<string | null>(null);
  const [identity, setIdentity] = useState<string | null>(null);
  const [canPublish, setCanPublish] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [live, setLive] = useState<LiveKitLiveSummary | null>(null);
  const [stats, setStats] = useState<LiveCommerceStats | null>(null);
  const requestIdRef = useRef(0);

  const networkProfile: LiveNetworkProfile = useMemo(() => {
    if (audioOnly) return "audio_only";
    if (lowBandwidth) return "low_bandwidth";
    return "auto";
  }, [audioOnly, lowBandwidth]);

  const refreshToken = useCallback(async () => {
    if (!enabled || !liveId) {
      setConnectionState("idle");
      return;
    }

    const requestId = requestIdRef.current + 1;
    requestIdRef.current = requestId;
    setConnectionState("requesting_token");
    setError(null);

    const res = await generateLiveToken(
      liveId,
      { role, lowBandwidth, audioOnly },
      { sessionId, timeoutMs: lowBandwidth ? 10000 : 8000 }
    );

    if (requestIdRef.current !== requestId) return;

    if (!res.ok || !res.data.success || !res.data.token || !res.data.ws_url || !res.data.room) {
      setToken(null);
      setWsUrl(null);
      setRoomName(null);
      setConnectionState("degraded");
      setError(res.ok ? res.data.error || "livekit_token_unavailable" : res.error);
      return;
    }

    setToken(res.data.token);
    setWsUrl(res.data.ws_url);
    setRoomName(res.data.room);
    setIdentity(res.data.identity ?? null);
    setCanPublish(!!res.data.can_publish);
    setLive(res.data.live ?? null);
    setConnectionState("ready");
  }, [audioOnly, enabled, liveId, lowBandwidth, role, sessionId]);

  const refreshStatus = useCallback(async () => {
    if (!enabled || !liveId) return;
    const res = await getLiveStatus(liveId, { sessionId, timeoutMs: 7000 });
    if (!res.ok || !res.data.success) return;
    setLive(res.data.live ?? null);
    setStats(res.data.stats ?? null);
  }, [enabled, liveId, sessionId]);

  useEffect(() => {
    void refreshToken();
  }, [refreshToken]);

  useEffect(() => {
    if (!enabled || !liveId) return;
    const timer = setInterval(() => void refreshStatus(), lowBandwidth ? 30000 : 15000);
    return () => clearInterval(timer);
  }, [enabled, liveId, lowBandwidth, refreshStatus]);

  return {
    audioOnly,
    canPublish,
    connectionState,
    error,
    identity,
    isLiveKitReady: connectionState === "ready" && !!token && !!wsUrl && !!roomName,
    live,
    networkProfile,
    reconnect: refreshToken,
    refreshStatus,
    roomName,
    stats,
    token,
    wsUrl,
  };
}

