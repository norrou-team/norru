import React, { memo, useCallback, useEffect, useMemo, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import Constants from "expo-constants";
import { ActivityIndicator, Animated, PanResponder, Platform, Pressable, StyleSheet, Text, View, type LayoutChangeEvent, type StyleProp, type ViewStyle } from "react-native";
import type { CameraType } from "expo-camera";
import { useLiveRoom } from "../hooks/useLiveRoom";
import type { LiveRole } from "../services/liveService";

// LiveKit natif : indisponible dans Expo Go et sur le web (repli propre).
let LiveKit: any = null;
const isExpoGo = Constants.appOwnership === "expo";
const canLoadNativeLiveKit = Platform.OS !== "web" && !isExpoGo;
if (canLoadNativeLiveKit) {
  try {
    LiveKit = require("@livekit/react-native");
  } catch {
    LiveKit = null;
  }
}

export type LivePlayerState = "idle" | "connecting" | "live" | "reconnecting" | "waiting" | "camera_off" | "error";

type Props = {
  liveId?: number;
  sessionId?: string | null;
  role?: LiveRole;
  /** Le live est celui affiché à l'écran : son et connexion complète. */
  isActive: boolean;
  /** Page voisine : la salle est déjà connectée et l'image prête, sans le son. */
  preload?: boolean;
  streamUrl?: string | null;
  publishVideo?: boolean;
  publishAudio?: boolean;
  /** Invité accepté : jeton avec droit de publier, même quand sa caméra / son micro sont momentanément coupés. */
  guestSession?: boolean;
  cameraFacing?: CameraType;
  preferLocalTrack?: boolean;
  maxCohosts?: number;
  allowPreviewFallback?: boolean;
  fallbackSource?: unknown;
  fallbackFailed?: boolean;
  onFallbackError?: () => void;
  /** Décalage du bandeau d'état (sous l'en-tête de l'écran). */
  statusTop?: number;
  onStateChange?: (state: LivePlayerState) => void;
  style?: StyleProp<ViewStyle>;
};

function readRole(participant: any): string {
  try {
    const meta = participant?.metadata ? JSON.parse(participant.metadata) : null;
    return String(meta?.role || "");
  } catch {
    return "";
  }
}

// Aucun texte « Connexion au live » : l'image du live reste affichée pendant que la vidéo se prépare.
const STATE_TEXT: Record<LivePlayerState, string> = {
  idle: "",
  connecting: "",
  live: "",
  reconnecting: "Reconnexion…",
  waiting: "Le vendeur revient dans un instant",
  camera_off: "Caméra désactivée",
  error: "Connexion perdue",
};

// Une seule session audio native, partagée par les pages qui se succèdent pendant le défilement.
let audioSessionUsers = 0;
function retainAudioSession() {
  if (!LiveKit?.AudioSession) return () => undefined;
  audioSessionUsers += 1;
  if (audioSessionUsers === 1) {
    try { void LiveKit.AudioSession.startAudioSession(); } catch { /* indisponible */ }
  }
  let released = false;
  return () => {
    if (released) return;
    released = true;
    audioSessionUsers = Math.max(0, audioSessionUsers - 1);
    if (audioSessionUsers === 0) {
      try { void LiveKit.AudioSession.stopAudioSession(); } catch { /* indisponible */ }
    }
  };
}

const PIP_W = 104;
const PIP_H = 148;

/**
 * Vignette déplaçable (« Vous » chez l'invité) : on la tire du doigt, elle se range contre le bord le plus proche.
 * Elle reste dans la zone utile (sous l'en-tête, au-dessus du chat).
 */
function DraggablePip({ area, top, bottom, children }: { area: { w: number; h: number }; top: number; bottom: number; children: React.ReactNode }) {
  const margin = 10;
  const pos = useRef(new Animated.ValueXY({ x: Math.max(margin, area.w - PIP_W - margin), y: top })).current;
  const last = useRef({ x: Math.max(margin, area.w - PIP_W - margin), y: top });
  const areaRef = useRef(area);
  areaRef.current = area;
  const responder = useMemo(() => PanResponder.create({
    onStartShouldSetPanResponder: () => true,
    onMoveShouldSetPanResponder: (_e, g) => Math.abs(g.dx) + Math.abs(g.dy) > 3,
    onPanResponderTerminationRequest: () => false,
    onPanResponderMove: (_e, g) => {
      pos.setValue({ x: last.current.x + g.dx, y: last.current.y + g.dy });
    },
    onPanResponderRelease: (_e, g) => {
      const a = areaRef.current;
      const rawX = last.current.x + g.dx;
      const rawY = last.current.y + g.dy;
      const x = rawX + PIP_W / 2 < a.w / 2 ? margin : Math.max(margin, a.w - PIP_W - margin);
      const y = Math.min(Math.max(top, rawY), Math.max(top, a.h - PIP_H - bottom));
      last.current = { x, y };
      Animated.spring(pos, { toValue: { x, y }, useNativeDriver: false, friction: 7, tension: 70 }).start();
    },
  }), [bottom, pos, top]);
  return (
    <Animated.View {...responder.panHandlers} style={[styles.pip, { transform: pos.getTranslateTransform() }]}>
      {children}
    </Animated.View>
  );
}

function participantLabel(participant: any): string {
  const name = String(participant?.name || "").trim();
  if (name) return name.split(/\s+/)[0].slice(0, 12);
  return "Invité";
}

/** Publie la caméra / le micro du vendeur sans reconnecter la salle, et gère l'inversion de caméra. */
function PublisherController({ publishVideo, publishAudio, facing, enabled }: { publishVideo: boolean; publishAudio: boolean; facing: CameraType; enabled: boolean }) {
  const { localParticipant } = LiveKit.useLocalParticipant();
  const appliedFacing = useRef<CameraType>(facing);
  const videoStarted = useRef(false);

  // Invité retiré de l'écran (droit de publier retiré) : caméra et micro coupés tout de suite,
  // sinon sa dernière image restait figée chez le vendeur et les spectateurs.
  useEffect(() => {
    if (enabled || !localParticipant) return;
    if (localParticipant.isCameraEnabled) void localParticipant.setCameraEnabled(false).catch(() => undefined);
    if (localParticipant.isMicrophoneEnabled) void localParticipant.setMicrophoneEnabled(false).catch(() => undefined);
    videoStarted.current = false;
  }, [enabled, localParticipant]);

  useEffect(() => {
    if (!enabled || !localParticipant) return;
    let cancelled = false;
    (async () => {
      try {
        if (publishVideo) {
          try {
            await localParticipant.setCameraEnabled(true, { facingMode: facing === "back" ? "environment" : "user", resolution: { width: 960, height: 540, frameRate: 24 } });
          } catch {
            // Certains appareils refusent la résolution demandée : on réessaie avec les réglages par défaut.
            if (cancelled) return;
            await localParticipant.setCameraEnabled(true);
          }
          videoStarted.current = true;
          appliedFacing.current = facing;
        } else if (videoStarted.current || localParticipant.isCameraEnabled) {
          await localParticipant.setCameraEnabled(false);
        }
      } catch {
        // permission refusée ou caméra occupée : l'interface affiche « Caméra désactivée »
      }
    })();
    return () => { cancelled = true; };
    // facing est volontairement géré par l'effet suivant (inversion sans republier la piste)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [publishVideo, enabled, localParticipant]);

  useEffect(() => {
    if (!enabled || !localParticipant || !publishVideo || appliedFacing.current === facing) return;
    (async () => {
      try {
        const pub = localParticipant.getTrackPublication?.("camera");
        const track = pub?.videoTrack;
        if (track?.restartTrack) {
          await track.restartTrack({ facingMode: facing === "back" ? "environment" : "user" });
        } else {
          await localParticipant.setCameraEnabled(false);
          await localParticipant.setCameraEnabled(true, { facingMode: facing === "back" ? "environment" : "user" });
        }
        appliedFacing.current = facing;
      } catch {
        // l'inversion échoue sur certains appareils : la caméra actuelle reste active
      }
    })();
  }, [facing, publishVideo, enabled, localParticipant]);

  useEffect(() => {
    if (!enabled || !localParticipant) return;
    void localParticipant.setMicrophoneEnabled(publishAudio).catch(() => undefined);
  }, [publishAudio, enabled, localParticipant]);

  return null;
}

function Stage({
  role,
  isActive,
  preferLocalTrack,
  maxCohosts,
  canPublish,
  publishVideo,
  publishAudio,
  facing,
  onState,
  statusTop,
  onRetry,
}: {
  role: LiveRole;
  isActive: boolean;
  preferLocalTrack?: boolean;
  maxCohosts: number;
  canPublish: boolean;
  publishVideo: boolean;
  publishAudio: boolean;
  facing: CameraType;
  onState: (s: LivePlayerState) => void;
  statusTop: number;
  onRetry: () => void;
}) {
  const connection = LiveKit.useConnectionState();
  const tracks = LiveKit.useTracks([{ source: "camera", withPlaceholder: false }], { onlySubscribed: false });
  const remoteParticipants = LiveKit.useRemoteParticipants();

  // Spectateur : la vidéo est toujours reçue (image prête avant même d'arriver sur le live),
  // le son seulement pour le live affiché.
  // Vendeur : chaque vidéo d'invité est abonnée ET activée (sinon une vignette pouvait rester noire alors que
  // l'invité diffusait bien).
  useEffect(() => {
    if (role !== "vendor") return;
    (remoteParticipants as any[]).forEach((participant) => {
      const pubs: any[] = participant?.trackPublications ? Array.from(participant.trackPublications.values()) : [];
      pubs.forEach((pub) => {
        try {
          if (typeof pub?.setSubscribed === "function" && pub.isSubscribed === false) pub.setSubscribed(true);
          if (pub?.kind === "video" && typeof pub?.setEnabled === "function" && pub.isEnabled === false) pub.setEnabled(true);
        } catch { /* publication en cours de changement */ }
      });
    });
  }, [remoteParticipants, tracks, role]);

  useEffect(() => {
    if (role === "vendor") return;
    (remoteParticipants as any[]).forEach((participant) => {
      const pubs: any[] = participant?.trackPublications ? Array.from(participant.trackPublications.values()) : [];
      pubs.forEach((pub) => {
        if (typeof pub?.setSubscribed !== "function") return;
        const wanted = pub.kind === "audio" ? isActive : true;
        if (pub.isSubscribed !== wanted && pub.isDesired !== wanted) pub.setSubscribed(wanted);
      });
    });
  }, [remoteParticipants, tracks, isActive, role]);

  // Une piste coupée, arrêtée ou dont la personne n'a plus le droit de publier n'est jamais affichée
  // (VideoTrack garderait sa dernière image : vidéo « figée » après le retrait d'un invité).
  const usable = useMemo(() => (tracks as any[]).filter((t) => {
    if (!t?.publication && !t?.track) return false;
    if (t?.participant?.isLocal) return true;
    // Le vendeur reste toujours dans la liste : « caméra désactivée » s'affiche quand il coupe la sienne.
    if (["vendor", "admin"].includes(readRole(t?.participant))) return true;
    if (t?.participant?.permissions && t.participant.permissions.canPublish === false) return false;
    if (t?.publication?.isMuted === true) return false;
    return !!t?.publication?.track || t?.publication?.isSubscribed !== false;
  }), [tracks]);
  const local = usable.find((t) => !!t?.participant?.isLocal) || null;
  const remotes = usable.filter((t) => !t?.participant?.isLocal);
  const hostRemote = remotes.find((t) => ["vendor", "admin"].includes(readRole(t?.participant))) || null;

  // Vendeur : sa propre caméra. Spectateur : la vidéo du vendeur en priorité, jamais celle d'un invité.
  const unknownRole = remotes.find((t) => !readRole(t?.participant)) || null;
  const primary = role === "vendor" || preferLocalTrack ? local || null : hostRemote || unknownRole || null;
  // Spectateur devenu invité : SA caméra est montrée à part (vignette « Vous », au premier plan, déplaçable).
  const selfGuest = role !== "vendor" && !preferLocalTrack && canPublish;
  const others = usable.filter((t) => t !== primary && !(selfGuest && t?.participant?.isLocal)).slice(0, maxCohosts);
  const selfTrack = selfGuest ? local : null;
  const [area, setArea] = useState({ w: 0, h: 0 });
  const onArea = useCallback((e: LayoutChangeEvent) => {
    const { width, height } = e.nativeEvent.layout;
    setArea((prev) => (Math.abs(prev.w - width) < 1 && Math.abs(prev.h - height) < 1 ? prev : { w: width, h: height }));
  }, []);
  // « Caméra désactivée » uniquement quand le vendeur a réellement coupé sa caméra.
  const primaryMuted = !!primary && primary.publication?.isMuted === true;
  const primaryReady = !!primary && (primary.participant?.isLocal || (primary.publication?.isSubscribed === true && !!primary.publication?.track));

  const hostPresent = (remoteParticipants as any[]).some((p) => ["vendor", "admin"].includes(readRole(p)));

  // Laisse au vendeur le temps de publier son image avant de conclure que la caméra est coupée.
  const [settled, setSettled] = useState(false);
  useEffect(() => {
    if (connection !== "connected") { setSettled(false); return; }
    const timer = setTimeout(() => setSettled(true), 3500);
    return () => clearTimeout(timer);
  }, [connection]);

  let state: LivePlayerState;
  if (connection === "connecting") state = "connecting";
  else if (connection === "reconnecting") state = "reconnecting";
  else if (connection === "disconnected") state = "error";
  else if (primary && primaryMuted) state = "camera_off";
  else if (primary && primaryReady) state = "live";
  else if (primary) state = "connecting";
  else if (role === "vendor") state = publishVideo ? "connecting" : "camera_off";
  else if (hostPresent) state = settled ? "camera_off" : "connecting";
  else state = settled ? "waiting" : "connecting";

  useEffect(() => { onState(state); }, [state, onState]);

  const VideoTrack = LiveKit.VideoTrack;
  const showOverlay = state !== "live" && state !== "connecting";

  return (
    <View style={StyleSheet.absoluteFillObject} onLayout={onArea} pointerEvents="box-none">
      <PublisherController publishVideo={publishVideo} publishAudio={publishAudio} facing={facing} enabled={canPublish} />
      {primary && primaryReady && !primaryMuted ? (
        <VideoTrack trackRef={primary} style={StyleSheet.absoluteFillObject} objectFit="cover" mirror={!!primary.participant?.isLocal && facing === "front"} zOrder={0} />
      ) : null}

      {others.length ? (
        <View style={styles.cohostStack} pointerEvents="none">
          {others.map((track: any, index: number) => {
            const isLocal = !!track?.participant?.isLocal;
            const key = track?.participant?.sid || track?.participant?.identity || track?.publication?.trackSid || `cohost-${index}`;
            return (
              <View key={key} style={styles.cohostVideo}>
                {/* Sous la vidéo : prénom et chargement (jamais un carré noir muet). */}
                <View style={styles.cohostUnder}>
                  <View style={styles.cohostInitial}><Text style={styles.cohostInitialText}>{(isLocal ? "V" : participantLabel(track?.participant).charAt(0)).toUpperCase()}</Text></View>
                  <ActivityIndicator size="small" color="rgba(255,255,255,0.7)" />
                </View>
                <VideoTrack trackRef={track} style={StyleSheet.absoluteFillObject} objectFit="cover" mirror={isLocal && facing === "front"} zOrder={1} />
                <View style={styles.cohostBadge}><Text style={styles.cohostText} numberOfLines={1}>{isLocal ? "Vous" : participantLabel(track?.participant)}</Text></View>
              </View>
            );
          })}
        </View>
      ) : null}

      {selfGuest && isActive && area.w > 0 ? (
        <DraggablePip area={area} top={statusTop + 96} bottom={230}>
          {selfTrack && publishVideo && !selfTrack.publication?.isMuted ? (
            <VideoTrack trackRef={selfTrack} style={StyleSheet.absoluteFillObject} objectFit="cover" mirror={facing === "front"} zOrder={2} />
          ) : (
            <View style={styles.pipEmpty}>
              {publishVideo ? <ActivityIndicator size="small" color="#FFFFFF" /> : <Ionicons name="videocam-off" size={20} color="#FFFFFF" />}
              <Text style={styles.pipEmptyText}>{publishVideo ? "Caméra en préparation…" : "Caméra coupée"}</Text>
            </View>
          )}
          <View style={styles.cohostBadge}><Text style={styles.cohostText}>Vous</Text></View>
          {!publishAudio ? <View style={styles.pipMic}><Ionicons name="mic-off" size={11} color="#FFFFFF" /></View> : null}
        </DraggablePip>
      ) : null}

      {showOverlay && isActive ? (
        <View style={styles.stateWrap} pointerEvents={state === "error" ? "box-none" : "none"}>
          <View style={styles.statePill}>
            <Ionicons name={state === "camera_off" ? "videocam-off" : state === "waiting" ? "time-outline" : "alert-circle"} size={16} color="#FFFFFF" />
            <Text style={styles.stateText}>{STATE_TEXT[state]}</Text>
          </View>
          {state === "error" ? (
            <Pressable accessibilityRole="button" accessibilityLabel="Reconnecter" onPress={onRetry} style={styles.retry}>
              <Ionicons name="refresh" size={16} color="#FFFFFF" />
              <Text style={styles.stateText}>Reconnecter</Text>
            </Pressable>
          ) : null}
        </View>
      ) : null}
      {state === "reconnecting" ? <View style={[styles.reconnectBar, { top: statusTop }]} pointerEvents="none" /> : null}
    </View>
  );
}

function LiveVideoPlayerBase({
  liveId,
  sessionId,
  role = "viewer",
  isActive,
  preload = false,
  publishVideo = false,
  publishAudio = false,
  guestSession = false,
  cameraFacing = "front",
  preferLocalTrack = false,
  maxCohosts = 3,
  statusTop = 0,
  onStateChange,
  style,
}: Props) {
  const connectWanted = isActive || preload;
  // Relance complète de la salle (connexion perdue pour de bon) : jeton neuf + nouvelle connexion.
  const [epoch, setEpoch] = useState(0);
  // Le jeton vient de la mémoire s'il a été demandé à l'avance : aucune attente avant la vidéo.
  const liveRoom = useLiveRoom({
    liveId,
    sessionId,
    role,
    enabled: !!liveId && connectWanted,
    lowBandwidth: false,
    audioOnly: false,
    pollStatus: false,
    wantPublish: publishVideo || publishAudio || guestSession,
  });

  const handleState = useCallback((s: LivePlayerState) => {
    onStateChange?.(s);
  }, [onStateChange]);

  // Session audio native (sortie haut-parleur côté spectateur, micro côté vendeur).
  useEffect(() => {
    if (!isActive) return;
    return retainAudioSession();
  }, [isActive]);

  const canUseLiveKit = !!LiveKit?.LiveKitRoom && liveRoom.isLiveKitReady && !!liveRoom.wsUrl && !!liveRoom.token;
  // Flux adaptatif coupé pour le vendeur et les invités : il mettait en pause des vignettes jugées « invisibles »
  // (vignette noire chez le vendeur alors que l'invité diffusait). Les spectateurs le gardent (économie de données).
  const adaptive = role !== "vendor" && !guestSession;
  const roomOptions = useMemo(() => ({ adaptiveStream: adaptive, dynacast: true, publishDefaults: { simulcast: true, videoEncoding: { maxBitrate: 1_400_000, maxFramerate: 24 } } }), [adaptive]);
  // Spectateur : abonnement manuel (vidéo tout de suite, son seulement quand le live est affiché).
  const connectOptions = useMemo(() => ({ autoSubscribe: role === "vendor" }), [role]);
  const LiveKitRoom = LiveKit?.LiveKitRoom;

  return (
    <View style={[styles.root, style]}>
      {canUseLiveKit ? (
        <LiveKitRoom
          key={epoch}
          serverUrl={liveRoom.wsUrl || undefined}
          token={liveRoom.token || undefined}
          connect={connectWanted}
          audio={false}
          video={false}
          options={roomOptions}
          connectOptions={connectOptions}
        >
          <Stage
            role={role}
            isActive={isActive}
            preferLocalTrack={preferLocalTrack}
            maxCohosts={maxCohosts}
            canPublish={liveRoom.canPublish}
            publishVideo={publishVideo}
            publishAudio={publishAudio}
            facing={cameraFacing}
            onState={handleState}
            statusTop={statusTop}
            onRetry={() => { liveRoom.reconnect(); setEpoch((v) => v + 1); }}
          />
        </LiveKitRoom>
      ) : !canLoadNativeLiveKit || liveRoom.connectionState === "degraded" ? (
        <View style={styles.stateWrap} pointerEvents="box-none">
          {isActive ? (
            <View style={styles.statePill}>
              <Ionicons name={canLoadNativeLiveKit ? "alert-circle" : "phone-portrait-outline"} size={16} color="#FFFFFF" />
              <Text style={styles.stateText}>
                {!canLoadNativeLiveKit
                  ? "Version de développement requise pour la vidéo"
                  : liveRoom.error === "livekit_not_configured" ? "Live non configuré" : "Live indisponible"}
              </Text>
            </View>
          ) : null}
          {isActive && liveRoom.connectionState === "degraded" ? (
            <Pressable accessibilityRole="button" accessibilityLabel="Réessayer" onPress={liveRoom.reconnect} style={styles.retry}>
              <Ionicons name="refresh" size={16} color="#FFFFFF" />
              <Text style={styles.stateText}>Réessayer</Text>
            </Pressable>
          ) : null}
        </View>
      ) : null}
    </View>
  );
}

const LiveVideoPlayer = memo(LiveVideoPlayerBase);
export default LiveVideoPlayer;

const styles = StyleSheet.create({
  root: { ...StyleSheet.absoluteFillObject, alignItems: "center", justifyContent: "center", overflow: "hidden", backgroundColor: "transparent" },
  stateWrap: { ...StyleSheet.absoluteFillObject, alignItems: "center", justifyContent: "center", gap: 12 },
  statePill: { flexDirection: "row", alignItems: "center", gap: 8, paddingHorizontal: 16, height: 40, borderRadius: 20, backgroundColor: "rgba(10,10,10,0.62)", borderWidth: 1, borderColor: "rgba(255,255,255,0.14)" },
  stateText: { color: "#FFFFFF", fontSize: 13, fontWeight: "800" },
  retry: { flexDirection: "row", alignItems: "center", gap: 6, paddingHorizontal: 16, height: 40, borderRadius: 20, backgroundColor: "#C8441A" },
  reconnectBar: { position: "absolute", left: 0, right: 0, height: 3, backgroundColor: "#C8441A" },
  cohostStack: { position: "absolute", right: 10, top: 120, gap: 8 },
  pip: { position: "absolute", left: 0, top: 0, width: PIP_W, height: PIP_H, borderRadius: 14, overflow: "hidden", backgroundColor: "#111214", borderWidth: 1.5, borderColor: "rgba(255,255,255,0.85)", zIndex: 30, elevation: 12 },
  pipEmpty: { ...StyleSheet.absoluteFillObject, alignItems: "center", justifyContent: "center", gap: 6, padding: 8 },
  pipEmptyText: { color: "rgba(255,255,255,0.85)", fontSize: 10.5, fontWeight: "700", textAlign: "center" },
  pipMic: { position: "absolute", right: 5, top: 5, width: 20, height: 20, borderRadius: 10, backgroundColor: "rgba(185,28,28,0.85)", alignItems: "center", justifyContent: "center" },
  cohostVideo: { width: 86, height: 120, borderRadius: 12, overflow: "hidden", backgroundColor: "#050505", borderWidth: 1, borderColor: "rgba(255,255,255,0.28)" },
  cohostUnder: { ...StyleSheet.absoluteFillObject, alignItems: "center", justifyContent: "center", gap: 6 },
  cohostInitial: { width: 34, height: 34, borderRadius: 17, backgroundColor: "#C8441A", alignItems: "center", justifyContent: "center" },
  cohostInitialText: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
  cohostBadge: { position: "absolute", left: 5, bottom: 5, paddingHorizontal: 6, paddingVertical: 2, borderRadius: 8, backgroundColor: "rgba(10,10,10,0.7)" },
  cohostText: { color: "#FFFFFF", fontSize: 10, fontWeight: "800" },
});
