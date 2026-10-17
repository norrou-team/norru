import { useCallback, useEffect, useMemo, useRef, useState } from "react";
import {
  fetchViewerToken,
  forgetViewerToken,
  generateLiveToken,
  getCachedViewerToken,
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
  /** Interroge périodiquement le statut du live (désactivé pour le lecteur vidéo). */
  pollStatus?: boolean;
  /** L'utilisateur va publier (intervention acceptée) : jeton neuf, jamais celui de la mémoire. */
  wantPublish?: boolean;
};

export function useLiveRoom({
  liveId,
  sessionId,
  role = "viewer",
  enabled = true,
  lowBandwidth = true,
  audioOnly = false,
  pollStatus = true,
  wantPublish = false,
}: UseLiveRoomParams) {
  // Jeton déjà demandé à l'avance : la vidéo démarre sans attendre le réseau.
  const warm = role === "viewer" && !wantPublish && liveId ? getCachedViewerToken(liveId, sessionId) : null;
  const [connectionState, setConnectionState] = useState<LiveRoomConnectionState>(warm ? "ready" : "idle");
  const [token, setToken] = useState<string | null>(warm?.token ?? null);
  const [wsUrl, setWsUrl] = useState<string | null>(warm?.ws_url ?? null);
  const [roomName, setRoomName] = useState<string | null>(warm?.room ?? null);
  const [identity, setIdentity] = useState<string | null>(warm?.identity ?? null);
  const [canPublish, setCanPublish] = useState(!!warm?.can_publish);
  const [error, setError] = useState<string | null>(null);
  const [live, setLive] = useState<LiveKitLiveSummary | null>(warm?.live ?? null);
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
    const cacheable = role === "viewer" && !wantPublish && !lowBandwidth && !audioOnly;
    const hasCached = cacheable && !!getCachedViewerToken(liveId, sessionId);
    if (!hasCached) setConnectionState((current) => (current === "ready" ? current : "requesting_token"));
    setError(null);

    if (!cacheable && role === "viewer") forgetViewerToken(liveId, sessionId);
    const res = cacheable
      ? await fetchViewerToken(liveId, sessionId, 8000)
      : await generateLiveToken(liveId, { role, lowBandwidth, audioOnly }, { sessionId, timeoutMs: lowBandwidth ? 10000 : 8000 });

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
  }, [audioOnly, enabled, liveId, lowBandwidth, role, sessionId, wantPublish]);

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
    if (!enabled || !liveId || !pollStatus) return;
    const timer = setInterval(() => void refreshStatus(), lowBandwidth ? 30000 : 15000);
    return () => clearInterval(timer);
  }, [enabled, liveId, lowBandwidth, pollStatus, refreshStatus]);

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

