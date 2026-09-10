import React from "react";
import { Ionicons } from "@expo/vector-icons";
import Constants from "expo-constants";
import { ActivityIndicator, Platform, Pressable, StyleSheet, Text, View, type StyleProp, type ViewStyle } from "react-native";
import type { CameraType } from "expo-camera";
import { useLiveRoom } from "../hooks/useLiveRoom";
import type { LiveRole } from "../services/liveService";

let LiveKitRoomComponent: any = null;
let VideoTrackComponent: any = null;
let useTracksHook: any = null;
const isExpoGo = Constants.appOwnership === "expo";
const canLoadNativeLiveKit = Platform.OS !== "web" && !isExpoGo;
if (canLoadNativeLiveKit) {
  try {
    const livekit = require("@livekit/react-native");
    LiveKitRoomComponent = livekit.LiveKitRoom;
    VideoTrackComponent = livekit.VideoTrack;
    useTracksHook = livekit.useTracks;
  } catch {
    LiveKitRoomComponent = null;
    VideoTrackComponent = null;
    useTracksHook = null;
  }
}

type Props = {
  liveId?: number;
  sessionId?: string | null;
  role?: LiveRole;
  isActive: boolean;
  streamUrl?: string | null;
  publishVideo?: boolean;
  publishAudio?: boolean;
  cameraFacing?: CameraType;
  preferLocalTrack?: boolean;
  maxCohosts?: number;
  allowPreviewFallback?: boolean;
  fallbackSource?: unknown;
  fallbackFailed?: boolean;
  onFallbackError?: () => void;
  style?: StyleProp<ViewStyle>;
};

function statusLabel(state: ReturnType<typeof useLiveRoom>["connectionState"], hasToken: boolean, error?: string | null) {
  if (!canLoadNativeLiveKit) return "Dev build requis";
  if (state === "requesting_token") return "Connexion live";
  if (state === "ready" && hasToken) return "Live actif";
  if (state === "degraded" && error === "livekit_not_configured") return "LiveKit a configurer";
  if (state === "degraded") return "Flux live en attente";
  if (state === "error") return "Connexion degradee";
  return "Live commerce";
}

function LiveKitTracksStage({
  role,
  preferLocalTrack,
  maxCohosts,
  fallback,
}: {
  role: LiveRole;
  preferLocalTrack?: boolean;
  maxCohosts: number;
  fallback: React.ReactNode;
}) {
  if (!useTracksHook || !VideoTrackComponent) return <>{fallback}</>;
  const tracks = useTracksHook([{ source: "camera", withPlaceholder: false }], { onlySubscribed: false });
  const usableTracks = tracks.filter((track: any) => !!track?.publication || !!track?.track);
  const localTrack = usableTracks.find((track: any) => !!track?.participant?.isLocal) || null;
  const remoteTracks = usableTracks.filter((track: any) => !track?.participant?.isLocal);
  const primaryTrack =
    (preferLocalTrack || role === "vendor" ? localTrack || remoteTracks[0] : remoteTracks[0] || localTrack) ||
    null;
  const cohostTracks = usableTracks.filter((track: any) => track !== primaryTrack).slice(0, maxCohosts);

  if (!primaryTrack) return <>{fallback}</>;
  return (
    <View style={StyleSheet.absoluteFillObject}>
      <VideoTrackComponent trackRef={primaryTrack} style={StyleSheet.absoluteFillObject} objectFit="cover" mirror={role === "vendor" || !!primaryTrack?.participant?.isLocal} />
      {cohostTracks.length ? (
        <View style={styles.cohostStack}>
          {cohostTracks.map((track: any, index: number) => {
            const isLocal = !!track?.participant?.isLocal;
            const key = track?.participant?.sid || track?.participant?.identity || track?.publication?.trackSid || `cohost-${index}`;
            return (
              <View key={key} style={styles.cohostVideo}>
                <VideoTrackComponent trackRef={track} style={StyleSheet.absoluteFillObject} objectFit="cover" mirror={isLocal} />
                <View style={styles.cohostBadge}>
                  <Ionicons name={isLocal ? "person" : "people"} size={10} color="#FFFFFF" />
                  <Text style={styles.cohostText}>{isLocal ? "Moi" : "Intervention"}</Text>
                </View>
              </View>
            );
          })}
        </View>
      ) : null}
    </View>
  );
}

export default function LiveVideoPlayer({
  liveId,
  sessionId,
  role = "viewer",
  isActive,
  publishVideo = false,
  publishAudio = false,
  cameraFacing = "front",
  preferLocalTrack = false,
  maxCohosts = 3,
  style,
}: Props) {
  const liveRoom = useLiveRoom({
    liveId,
    sessionId,
    role,
    enabled: !!liveId,
    lowBandwidth: true,
    audioOnly: false,
  });

  const canUseLiveKit = !!LiveKitRoomComponent && liveRoom.isLiveKitReady && !!liveRoom.wsUrl && !!liveRoom.token;
  const videoCapture = publishVideo
    ? ({ facingMode: cameraFacing === "back" ? "environment" : "user" } as any)
    : false;

  const fallback = (
    <View style={styles.fallback} pointerEvents="none">
      <Ionicons name={liveRoom.audioOnly ? "radio" : canUseLiveKit ? "radio" : "videocam"} size={34} color="#FFFFFF" />
      <Text style={styles.fallbackTitle}>{liveRoom.audioOnly ? "Mode audio live" : canUseLiveKit ? "En attente camera" : "Flux reel en attente"}</Text>
      <Text style={styles.fallbackText}>
        {!canLoadNativeLiveKit ? "Expo Go ne contient pas WebRTC natif. Lancez un dev build EAS pour voir la vraie video." : canUseLiveKit ? "Le live est connecte, la piste video arrive" : liveRoom.error === "livekit_not_configured" ? "Configurez LiveKit pour diffuser la camera reelle" : "Connexion au serveur live en cours"}
      </Text>
    </View>
  );

  return (
    <View style={[styles.root, style]}>
      {canUseLiveKit ? (
        <LiveKitRoomComponent
          serverUrl={liveRoom.wsUrl || undefined}
          token={liveRoom.token || undefined}
          connect={isActive}
          audio={publishAudio}
          video={publishVideo ? videoCapture : false}
          options={{ adaptiveStream: true, dynacast: true }}
          connectOptions={{ autoSubscribe: true }}
        >
          <LiveKitTracksStage role={role} preferLocalTrack={preferLocalTrack} maxCohosts={maxCohosts} fallback={fallback} />
        </LiveKitRoomComponent>
      ) : null}

      {!canUseLiveKit ? fallback : null}

      <View style={styles.statusRow} pointerEvents="box-none">
        <View style={[styles.statusPill, liveRoom.connectionState === "ready" ? styles.statusReady : styles.statusSoft]}>
          {liveRoom.connectionState === "requesting_token" ? (
            <ActivityIndicator size="small" color="#FFFFFF" />
          ) : (
            <Ionicons
              name={liveRoom.connectionState === "ready" ? "radio" : "cellular"}
              size={13}
              color="#FFFFFF"
            />
          )}
          <Text style={styles.statusText}>{statusLabel(liveRoom.connectionState, liveRoom.isLiveKitReady, liveRoom.error)}</Text>
        </View>

        {liveRoom.connectionState === "degraded" ? (
          <Pressable onPress={liveRoom.reconnect} style={styles.retryButton}>
            <Ionicons name="refresh" size={13} color="#FFFFFF" />
          </Pressable>
        ) : null}
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  root: {
    ...StyleSheet.absoluteFillObject,
    alignItems: "center",
    justifyContent: "center",
    overflow: "hidden",
  },
  fallback: {
    alignItems: "center",
    backgroundColor: "rgba(8, 10, 18, 0.48)",
    gap: 6,
    justifyContent: "center",
    ...StyleSheet.absoluteFillObject,
  },
  cohostStack: {
    bottom: 112,
    gap: 8,
    position: "absolute",
    right: 12,
  },
  cohostVideo: {
    backgroundColor: "#050814",
    borderColor: "rgba(255,255,255,0.28)",
    borderRadius: 14,
    borderWidth: 1,
    height: 148,
    overflow: "hidden",
    width: 104,
  },
  cohostBadge: {
    alignItems: "center",
    backgroundColor: "rgba(236,72,153,0.84)",
    borderRadius: 999,
    bottom: 6,
    flexDirection: "row",
    gap: 4,
    left: 6,
    paddingHorizontal: 7,
    paddingVertical: 4,
    position: "absolute",
  },
  cohostText: {
    color: "#FFFFFF",
    fontSize: 8.5,
    fontWeight: "900",
  },
  fallbackText: {
    color: "rgba(255,255,255,0.68)",
    fontSize: 11,
    fontWeight: "700",
  },
  fallbackTitle: {
    color: "#FFFFFF",
    fontSize: 13,
    fontWeight: "900",
  },
  retryButton: {
    alignItems: "center",
    backgroundColor: "rgba(255,255,255,0.16)",
    borderColor: "rgba(255,255,255,0.24)",
    borderRadius: 16,
    borderWidth: 1,
    height: 28,
    justifyContent: "center",
    width: 28,
  },
  statusPill: {
    alignItems: "center",
    borderColor: "rgba(255,255,255,0.18)",
    borderRadius: 18,
    borderWidth: 1,
    flexDirection: "row",
    gap: 6,
    paddingHorizontal: 10,
    paddingVertical: 6,
  },
  statusReady: {
    backgroundColor: "rgba(16,185,129,0.28)",
  },
  statusRow: {
    flexDirection: "row",
    gap: 8,
    left: 12,
    position: "absolute",
    top: 86,
    zIndex: 3,
  },
  statusSoft: {
    backgroundColor: "rgba(15,23,42,0.42)",
  },
  statusText: {
    color: "#FFFFFF",
    fontSize: 11,
    fontWeight: "900",
  },
});
