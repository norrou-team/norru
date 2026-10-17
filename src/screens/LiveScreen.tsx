import React, { memo, useCallback, useEffect, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
  Alert,
  BackHandler,
  Animated,
  Easing,
  FlatList,
  Image,
  Keyboard,
  Modal,
  Platform,
  Pressable,
  ScrollView,
  Share,
  StyleSheet,
  Text,
  useWindowDimensions,
  View,
  type LayoutChangeEvent,
  type NativeScrollEvent,
  type NativeSyntheticEvent,
} from "react-native";
import { useCameraPermissions, useMicrophonePermissions, type CameraType } from "expo-camera";
import { useSafeAreaInsets } from "react-native-safe-area-context";

import { useAuth } from "../auth/AuthContext";
import {
  createLiveClip,
  followLiveBoutique,
  getAmbassadorCoupon,
  getLiveEvent,
  leaveLive,
  loadOlderLiveComments,
  moderateLiveComment,
  reportLiveComment,
  requestLiveIntervention,
  sendLiveComment,
  sendLiveReaction,
  stopLiveIntervention,
  trackLiveEvent,
  viewerPing,
  type LiveAmbassadorCoupon,
  type LiveCommerceComment,
  type LiveCommerceEvent,
  type LiveCommerceStats,
  type LiveInterventionRequest,
  type LiveProductVariant,
} from "../api/liveCommerce";
import LiveVideoPlayer, { type LivePlayerState } from "../modules/live/components/LiveVideoPlayer";
import { LiveChatPanel, LiveComposer, type LiveChatMessage } from "../modules/live/components/LiveChatPanel";
import ModeratorPanel from "../modules/live/components/ModeratorPanel";
import AnimatorStudio from "../modules/live/components/AnimatorStudio";
import { LiveCommentLauncher, LiveCommentModal } from "../modules/live/components/LiveCommentModal";
import { LivePinnedCard } from "../modules/live/components/LivePinnedCard";
import { liveCommentToChat } from "../modules/live/chatMapping";
import { FloatingReaction, TapHeart } from "../modules/live/components/FloatingReaction";
import { useKeyboardOffset } from "../modules/live/hooks/useKeyboardOffset";
import { getLiveFeedSnapshot, hydrateLiveFeed, refreshLiveFeed, subscribeLiveFeed } from "../modules/live/liveFeed";
import { prefetchViewerToken } from "../modules/live/services/liveService";
import CartScreen from "./CartScreen";
import { formatInCurrency, toUsdAmount, useCurrency, type DisplayCurrency } from "../context/CurrencyContext";
import { useCatalogSync } from "../context/CatalogSyncContext";
import { apiPostForm } from "../api/http";
import { endpoints } from "../api/endpoints";
import { getLiveSocket, type LiveSocket } from "../realtime/socketClient";
import { LIVE_SOCKET_EVENTS, type LiveSocketChatMessage, type LiveSocketStats } from "../realtime/liveEvents";
import { colors } from "../theme/colors";

// ─────────────────────────────────────────────────────────────────────────────
// Données
// ─────────────────────────────────────────────────────────────────────────────

type LiveProduct = {
  id: string;
  title: string;
  price: number;
  oldPrice?: number;
  currency: DisplayCurrency;
  image?: string;
  stock: number;
  couponCode?: string | null;
  /** Réduction du coupon réel (« -10 % ») et prix après coupon. */
  couponLabel?: string | null;
  couponPrice?: number | null;
  isPinned: boolean;
  liveProductId?: number;
  variants: LiveProductVariant[];
};

type LiveItem = {
  id: string;
  liveId: number;
  title: string;
  category: string;
  coverUrl?: string;
  boutiqueId?: number;
  boutiqueName?: string;
  logoUrl?: string;
  ambassador: { enabled: boolean; discount: number; commission: number };
  startedAt?: string | null;
  recordReplay: boolean;
  viewers: number;
  likes: number;
  comments: number;
  shares: number;
  products: LiveProduct[];
  chatPreview: LiveChatMessage[];
  pinnedProductId: string | null;
  allowComments: boolean;
  myRole: "owner" | "animator" | "moderator" | "viewer";
  pinnedComment: { id: string; user: string; message: string } | null;
};

type InterventionStatus = "idle" | "pending" | "waiting" | "accepted" | "refused";

type Props = {
  cartCount: number;
  onAddToCart: () => void;
  onClearCart: () => void;
  onLogin?: () => void;
  onBack?: () => void;
  onOpenBoutique?: (boutique: { id: string; name: string }) => void;
};

const ACCENT = "#C8441A";
const INK = "#0A0A0A";
const COMPOSER_H = 42;
const CARD_H = 62;
const RAIL_W = 54;
const HEART_COLORS = ["#FF3B5C", "#FF6B81", "#C8441A", "#FF8A3D", "#F43F5E"];

function formatCount(n: number) {
  if (n >= 1_000_000) return `${(n / 1_000_000).toFixed(1)}M`;
  if (n >= 10_000) return `${Math.round(n / 1000)}K`;
  if (n >= 1000) return `${(n / 1000).toFixed(1)}K`;
  return String(n);
}

function toCurrency(code?: string | null): DisplayCurrency {
  const upper = String(code || "CDF").toUpperCase();
  return upper === "USD" || upper === "EUR" ? upper : "CDF";
}

function mergeChat(prev: LiveChatMessage[] | undefined, incoming: LiveChatMessage[]): LiveChatMessage[] {
  const known = new Map<string, LiveChatMessage>();
  (prev || []).forEach((m) => known.set(m.id, m));
  const order = (prev || []).map((m) => m.id);
  incoming.forEach((m) => {
    if (!known.has(m.id)) order.push(m.id);
    known.set(m.id, m);
  });
  const next = order.map((id) => known.get(id)!).slice(-120);
  if (prev && prev.length === next.length && prev.every((m, i) => m.id === next[i].id && m.text === next[i].text)) return prev;
  return next;
}

function liveEventToItem(live: LiveCommerceEvent): LiveItem {
  const products: LiveProduct[] = (live.products || []).map((p) => {
    const price = Number(p.promo_price ?? p.price_live ?? p.price) || 0;
    const old = p.old_price ? Number(p.old_price) : 0;
    return {
      id: String(p.id),
      title: p.title,
      price,
      oldPrice: old > price ? old : undefined,
      currency: toCurrency(p.currency),
      image: p.image_url || undefined,
      stock: Number(p.stock_live ?? p.stock ?? 0) || 0,
      // Seul un coupon réel et actif est montré (un code inventé ne réduisait rien au paiement).
      couponCode: p.coupon?.code || null,
      couponLabel: p.coupon?.label || null,
      couponPrice: p.coupon ? p.coupon.price_after : null,
      isPinned: !!p.is_pinned || live.pinned_product_id === p.id,
      liveProductId: p.live_product_id,
      variants: (p.variants || []).filter((variant) => variant.active !== false),
    };
  });
  return {
    id: String(live.id),
    liveId: live.id,
    title: live.title,
    category: live.category || "Live",
    coverUrl: live.cover_url || undefined,
    boutiqueId: live.boutique_id || undefined,
    boutiqueName: live.boutique_name || undefined,
    startedAt: live.started_at,
    recordReplay: !!live.record_replay || live.advanced_options?.auto_recording === true,
    logoUrl: live.boutique_logo_url || undefined,
    ambassador: { enabled: !!live.ambassador?.enabled, discount: Number(live.ambassador?.discount_percent ?? 0), commission: Number(live.ambassador?.commission_percent ?? 0) },
    viewers: live.stats?.viewers || 0,
    likes: live.stats?.likes || 0,
    comments: live.stats?.comments || 0,
    shares: live.stats?.shares || 0,
    products,
    chatPreview: (live.comments || []).slice(-30).map(liveCommentToChat),
    pinnedProductId: live.pinned_product_id ? String(live.pinned_product_id) : products.find((p) => p.isPinned)?.id || null,
    allowComments: live.advanced_options?.allow_comments !== false,
    myRole: live.my_role || "viewer",
    pinnedComment: live.pinned_comment || null,
  };
}

function itemSignature(l: LiveItem) {
  return JSON.stringify([l.title, l.coverUrl, l.logoUrl, l.ambassador.enabled, l.ambassador.discount, l.ambassador.commission, l.viewers, l.likes, l.comments, l.shares, l.pinnedProductId, l.allowComments, l.myRole, l.pinnedComment?.id, l.products.map((p) => [p.id, p.stock, p.price, p.isPinned ? 1 : 0, p.title])]);
}

/**
 * Fusionne la nouvelle liste sans jamais réordonner : les lives déjà connus gardent leur place,
 * un nouveau live est ajouté à la fin (il ne « vole » pas l'écran du spectateur).
 */
function mergeStable(prev: LiveItem[], next: LiveItem[]): LiveItem[] {
  const nextMap = new Map(next.map((item) => [item.id, item]));
  const kept = prev
    .filter((p) => nextMap.has(p.id))
    .map((p) => {
      const n = nextMap.get(p.id)!;
      return itemSignature(p) === itemSignature(n) ? p : { ...n, chatPreview: p.chatPreview };
    });
  const known = new Set(prev.map((p) => p.id));
  const out = [...kept, ...next.filter((n) => !known.has(n.id))];
  return out.length === prev.length && out.every((x, i) => x === prev[i]) ? prev : out;
}

function pinnedOf(item: LiveItem): LiveProduct | null {
  return item.products.find((p) => p.id === item.pinnedProductId) || item.products.find((p) => p.isPinned) || item.products[0] || null;
}

// ─────────────────────────────────────────────────────────────────────────────
// Page vidéo (une par live) — uniquement l'image et la vidéo, rien d'autre
// ─────────────────────────────────────────────────────────────────────────────

const LivePage = memo(function LivePage({
  item,
  height,
  near,
  active,
  sessionId,
  guestSession,
  guestVideo,
  guestAudio,
  facing,
  onTap,
}: {
  onTap?: (x: number, y: number) => void;
  item: LiveItem;
  height: number;
  near: boolean;
  active: boolean;
  sessionId?: string | null;
  guestSession: boolean;
  guestVideo: boolean;
  guestAudio: boolean;
  facing: CameraType;
}) {
  const [videoState, setVideoState] = useState<LivePlayerState>("connecting");
  const loading = active && (videoState === "connecting" || videoState === "idle");
  return (
    <Pressable onPress={(e) => (onTap ? onTap(e.nativeEvent.pageX, e.nativeEvent.pageY) : Keyboard.dismiss())} style={[styles.page, { height }]}>
      {/* Image du live visible tout de suite : la vidéo la remplace dès la première image. */}
      <View style={StyleSheet.absoluteFill}>
        {item.coverUrl ? <Image source={{ uri: item.coverUrl }} style={StyleSheet.absoluteFill} resizeMode="cover" blurRadius={Platform.OS === "ios" ? 22 : 10} /> : null}
        <View style={styles.posterShade} />
        {!item.coverUrl ? (
          <View style={styles.posterMark}>
            <Text style={styles.posterInitial}>{item.title.charAt(0).toUpperCase()}</Text>
          </View>
        ) : null}
      </View>
      {near ? (
        <LiveVideoPlayer
          key={guestSession ? "guest" : "viewer"}
          liveId={item.liveId}
          sessionId={sessionId}
          role="viewer"
          isActive={active}
          preload={!active}
          guestSession={active && guestSession}
          publishVideo={active && guestVideo}
          publishAudio={active && guestAudio}
          cameraFacing={facing}
          maxCohosts={2}
          onStateChange={setVideoState}
        />
      ) : null}
      {loading || (near && !active) ? <LiveLoader name={item.boutiqueName || item.title} logo={item.logoUrl} /> : null}
      <View style={styles.scrimTop} pointerEvents="none" />
      <View style={styles.scrimBottom} pointerEvents="none" />
    </Pressable>
  );
});

/** Stock lisible : « En stock », « Stock limité » (barre), « Derniers articles », « Épuisé » ; variantes indiquées. */
const StockLine = memo(function StockLine({ stock, variants, exact }: { stock: number; variants: number; exact?: boolean }) {
  const label = stock <= 0 ? "Épuisé" : stock <= 3 ? (exact ? `Derniers articles (${stock})` : "Derniers articles") : stock <= 10 ? "Stock limité" : "En stock";
  const tone = stock <= 0 ? "#FCA5A5" : stock <= 3 ? "#FDBA9B" : stock <= 10 ? "#FDE68A" : "#86EFAC";
  const fill = stock <= 0 ? 0 : Math.max(0.12, Math.min(1, stock / 20));
  return (
    <View style={styles.stockLine}>
      <View style={styles.stockTrack}><View style={[styles.stockFill, { width: `${Math.round(fill * 100)}%`, backgroundColor: tone }]} /></View>
      <Text style={[styles.stockLabel, { color: tone }]}>{label}</Text>
      {variants > 1 ? <Text style={styles.stockVariants}>{`· ${variants} choix`}</Text> : null}
    </View>
  );
});

/** Chargement d'un live (défilement) : logo de la boutique, anneau animé, nom ; s'efface dès la première image. */
const LiveLoader = memo(function LiveLoader({ name, logo }: { name: string; logo?: string }) {
  const spin = useRef(new Animated.Value(0)).current;
  const pulse = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    const a = Animated.loop(Animated.timing(spin, { toValue: 1, duration: 1100, easing: Easing.linear, useNativeDriver: true }));
    const b = Animated.loop(Animated.sequence([
      Animated.timing(pulse, { toValue: 1, duration: 700, easing: Easing.inOut(Easing.quad), useNativeDriver: true }),
      Animated.timing(pulse, { toValue: 0, duration: 700, easing: Easing.inOut(Easing.quad), useNativeDriver: true }),
    ]));
    a.start(); b.start();
    return () => { a.stop(); b.stop(); };
  }, [pulse, spin]);
  return (
    <View style={styles.loader} pointerEvents="none">
      <View style={styles.loaderRingBox}>
        <Animated.View style={[styles.loaderRing, { transform: [{ rotate: spin.interpolate({ inputRange: [0, 1], outputRange: ["0deg", "360deg"] }) }] }]} />
        <Animated.View style={[styles.loaderLogo, { transform: [{ scale: pulse.interpolate({ inputRange: [0, 1], outputRange: [1, 1.05] }) }] }]}>
          {logo ? <Image source={{ uri: logo }} style={StyleSheet.absoluteFill} resizeMode="cover" /> : <Text style={styles.loaderInitial}>{name.replace("@", "").charAt(0).toUpperCase()}</Text>}
        </Animated.View>
      </View>
      <Text style={styles.loaderName} numberOfLines={1}>{name}</Text>
      <View style={styles.loaderBars}>
        {[0, 1, 2].map((i) => (
          <Animated.View key={i} style={[styles.loaderBar, { opacity: pulse.interpolate({ inputRange: [0, 1], outputRange: i === 1 ? [1, 0.35] : [0.35, 1] }) }]} />
        ))}
      </View>
    </View>
  );
});

// ─────────────────────────────────────────────────────────────────────────────
// Bouton du rail
// ─────────────────────────────────────────────────────────────────────────────

function RailButton({
  icon,
  label,
  onPress,
  badge,
  tone,
  color,
}: {
  icon: keyof typeof Ionicons.glyphMap;
  label?: string;
  onPress: () => void;
  badge?: string;
  tone?: "accent";
  color?: string;
}) {
  const scale = useRef(new Animated.Value(1)).current;
  const press = () => {
    Animated.sequence([
      Animated.timing(scale, { toValue: 0.86, duration: 70, useNativeDriver: true }),
      Animated.spring(scale, { toValue: 1, friction: 4, tension: 160, useNativeDriver: true }),
    ]).start();
    onPress();
  };
  return (
    <Pressable accessibilityRole="button" accessibilityLabel={label || "Plus"} onPress={press} style={styles.railItem} hitSlop={4}>
      <Animated.View style={[styles.railIcon, tone === "accent" && styles.railIconAccent, { transform: [{ scale }] }]}>
        <Ionicons name={icon} size={21} color={color || "#FFFFFF"} />
        {badge ? <View style={styles.railBadge}><Text style={styles.railBadgeText}>{badge}</Text></View> : null}
      </Animated.View>
      {label ? <Text style={styles.railLabel} numberOfLines={1}>{label}</Text> : null}
    </Pressable>
  );
}

// ─────────────────────────────────────────────────────────────────────────────
// Écran
// ─────────────────────────────────────────────────────────────────────────────

export default function LiveScreen({ cartCount, onAddToCart, onClearCart, onLogin, onBack, onOpenBoutique }: Props) {
  const { sessionId, user } = useAuth();
  const insets = useSafeAreaInsets();
  const { height: windowHeight } = useWindowDimensions();
  const { formatPriceFromRaw } = useCurrency();
  const { isHidden } = useCatalogSync();
  const [cameraPermission, requestCameraPermission] = useCameraPermissions();
  const [microphonePermission, requestMicrophonePermission] = useMicrophonePermissions();

  // Liste affichée immédiatement depuis la mémoire / le téléphone ; le réseau ne fait que la compléter.
  const [items, setItems] = useState<LiveItem[]>(() => getLiveFeedSnapshot().map(liveEventToItem));
  const [feedReady, setFeedReady] = useState(() => getLiveFeedSnapshot().length > 0);
  const [activeId, setActiveId] = useState<string | null>(() => getLiveFeedSnapshot()[0] ? String(getLiveFeedSnapshot()[0].id) : null);
  const [chatByLive, setChatByLive] = useState<Record<string, LiveChatMessage[]>>({});
  const [following, setFollowing] = useState<Record<string, boolean>>({});
  const [likedBy, setLikedBy] = useState<Record<string, boolean>>({});
  const [likeDelta, setLikeDelta] = useState<Record<string, number>>({});
  const [shareDelta, setShareDelta] = useState<Record<string, number>>({});
  const [intervention, setIntervention] = useState<Record<string, InterventionStatus>>({});
  const [guestFacing, setGuestFacing] = useState<CameraType>("front");
  const [guestCam, setGuestCam] = useState(true);
  const [guestMic, setGuestMic] = useState(true);
  // Ce que le vendeur autorise à l'invité (il peut couper sa caméra ou son micro à tout moment).
  const [guestAllowed, setGuestAllowed] = useState<Record<string, { cam: boolean; mic: boolean }>>({});
  const [toast, setToast] = useState<{ id: string; text: string } | null>(null);
  const [featuredAlert, setFeaturedAlert] = useState<string | null>(null);
  const [bursts, setBursts] = useState<Array<{ id: string; icon: keyof typeof Ionicons.glyphMap; color: string; emoji?: string }>>([]);
  // Cœurs sous le doigt (double tapotement) et programme ambassadeur.
  const [tapHearts, setTapHearts] = useState<Array<{ id: string; x: number; y: number; tilt: number; color: string }>>([]);
  const [ambassadorOpen, setAmbassadorOpen] = useState(false);
  const [ambassador, setAmbassador] = useState<LiveAmbassadorCoupon | null>(null);
  const [ambassadorLoading, setAmbassadorLoading] = useState(false);
  const [productsSheetOpen, setProductsSheetOpen] = useState(false);
  const [selected, setSelected] = useState<{ itemId: string; productId: string } | null>(null);
  const [variantKey, setVariantKey] = useState<Record<string, string>>({});
  // Choix en cours dans la fiche produit du live : couleur, taille, quantité.
  const [pick, setPick] = useState<{ color: string; size: string; qty: number }>({ color: "", size: "", qty: 1 });
  const [moreOpen, setMoreOpen] = useState(false);
  const [cartOpen, setCartOpen] = useState(false);
  const [chatHidden, setChatHidden] = useState(false);
  const [buying, setBuying] = useState(false);
  const [endedLive, setEndedLive] = useState<{ title: string; boutiqueId?: number; boutiqueName?: string; logoUrl?: string } | null>(null);

  const rootRef = useRef<View | null>(null);
  const listRef = useRef<FlatList<LiveItem> | null>(null);
  // Saisie des commentaires dans sa propre fenêtre (collée au clavier) : l'écran du live ne bouge plus quand on écrit.
  const [commentOpen, setCommentOpen] = useState(false);
  const [modOpen, setModOpen] = useState(false);
  const [animatorOpen, setAnimatorOpen] = useState(false);
  const [animatorFirst, setAnimatorFirst] = useState(false);
  const [commentPrefill, setCommentPrefill] = useState<string | undefined>(undefined);
  const { offset: kbOffsetRaw, visible: kbVisibleRaw, remeasure: remeasureKeyboard } = useKeyboardOffset(rootRef);
  const kbVisible = kbVisibleRaw && !commentOpen;
  const kbOffset = kbVisible ? kbOffsetRaw : 0;
  const socketRef = useRef<LiveSocket | null>(null);
  const interventionRef = useRef(intervention);
  const toastTimer = useRef<ReturnType<typeof setTimeout> | null>(null);
  const addedRef = useRef<Set<string>>(new Set());

  useEffect(() => { interventionRef.current = intervention; }, [intervention]);

  // ── Hauteur d'une page : figée pendant que le clavier est ouvert ───────────────────────────────
  const [pageHeight, setPageHeight] = useState(0);
  const ph = pageHeight > 0 ? pageHeight : Math.max(windowHeight, 400);
  const pageHeightRef = useRef(ph);
  pageHeightRef.current = ph;
  const lastLayoutRef = useRef(0);
  const kbOpenRef = useRef(false);
  const adoptTimer = useRef<ReturnType<typeof setTimeout> | null>(null);

  const adoptLayoutSoon = useCallback((delay: number) => {
    if (adoptTimer.current) clearTimeout(adoptTimer.current);
    adoptTimer.current = setTimeout(() => {
      if (kbOpenRef.current) return;
      const next = lastLayoutRef.current;
      if (next > 0 && Math.abs(next - pageHeightRef.current) >= 2) setPageHeight(next);
    }, delay);
  }, []);

  useEffect(() => {
    const open = () => { kbOpenRef.current = true; };
    const close = () => { kbOpenRef.current = false; adoptLayoutSoon(500); };
    const subs = [
      Keyboard.addListener("keyboardWillShow", open),
      Keyboard.addListener("keyboardDidShow", open),
      Keyboard.addListener("keyboardWillHide", close),
      Keyboard.addListener("keyboardDidHide", close),
    ];
    return () => {
      subs.forEach((s) => s.remove());
      if (adoptTimer.current) clearTimeout(adoptTimer.current);
    };
  }, [adoptLayoutSoon]);

  const onRootLayout = useCallback((e: LayoutChangeEvent) => {
    const h = Math.round(e.nativeEvent.layout.height);
    if (!(h > 0)) return;
    lastLayoutRef.current = h;
    remeasureKeyboard();
    if (pageHeightRef.current <= 0 || pageHeight === 0) { setPageHeight(h); return; }
    if (Math.abs(h - pageHeightRef.current) < 2) return;
    // Une fenêtre qui rétrécit = clavier : on attend de savoir s'il est vraiment ouvert avant d'adopter la taille.
    adoptLayoutSoon(h > pageHeightRef.current ? 0 : 500);
  }, [adoptLayoutSoon, pageHeight, remeasureKeyboard]);

  // ── Liste des lives ────────────────────────────────────────────────────────────────────────────
  const itemsRef = useRef(items);
  itemsRef.current = items;
  const activeIndex = Math.max(0, items.findIndex((i) => i.id === activeId));
  const activeItem: LiveItem | null = items[activeIndex] ?? null;
  const indexRef = useRef(activeIndex);
  indexRef.current = activeIndex;
  const lastActiveRef = useRef<LiveItem | null>(null);
  if (activeItem) lastActiveRef.current = activeItem;

  const applyFeed = useCallback((events: LiveCommerceEvent[]) => {
    const next = events.map(liveEventToItem);
    setFeedReady(true);
    setItems((prev) => mergeStable(prev, next));
    setChatByLive((prev) => {
      let changed = false;
      const out = { ...prev };
      next.forEach((l) => {
        const merged = mergeChat(prev[l.id], l.chatPreview);
        if (merged !== prev[l.id]) { out[l.id] = merged; changed = true; }
      });
      return changed ? out : prev;
    });
  }, []);

  useEffect(() => {
    let alive = true;
    void hydrateLiveFeed().then(() => {
      if (!alive) return;
      const snap = getLiveFeedSnapshot();
      if (snap.length) applyFeed(snap);
    });
    const unsubscribe = subscribeLiveFeed((lives) => { if (alive) applyFeed(lives); });
    void refreshLiveFeed(sessionId).then((lives) => { if (alive && lives) applyFeed(lives); });
    const timer = setInterval(() => { void refreshLiveFeed(sessionId); }, 12000);
    return () => { alive = false; unsubscribe(); clearInterval(timer); };
  }, [applyFeed, sessionId]);

  // Le live affiché disparaît (terminé) → message clair puis on passe au voisin sans saut brutal.
  useEffect(() => {
    if (!items.length) {
      if (activeId) {
        const lost = lastActiveRef.current;
        if (lost && feedReady) setEndedLive({ title: lost.title, boutiqueId: lost.boutiqueId, boutiqueName: lost.boutiqueName, logoUrl: lost.logoUrl });
        setActiveId(null);
      }
      return;
    }
    if (!activeId) { setActiveId(items[0].id); return; }
    if (items.some((i) => i.id === activeId)) return;
    const lost = lastActiveRef.current;
    if (lost) setEndedLive({ title: lost.title, boutiqueId: lost.boutiqueId, boutiqueName: lost.boutiqueName, logoUrl: lost.logoUrl });
    const nextIndex = Math.min(indexRef.current, items.length - 1);
    setActiveId(items[nextIndex].id);
    requestAnimationFrame(() => listRef.current?.scrollToOffset({ offset: nextIndex * pageHeightRef.current, animated: false }));
  }, [items, activeId, feedReady]);

  // Les jetons des lives voisins sont préparés : le changement de live ne demande plus rien au réseau.
  useEffect(() => {
    [items[activeIndex - 1], items[activeIndex], items[activeIndex + 1]].forEach((it) => { if (it) prefetchViewerToken(it.liveId, sessionId); });
  }, [items, activeIndex, sessionId]);

  // Si la hauteur de page change réellement, on reste calé sur le live courant.
  useEffect(() => {
    if (pageHeight > 0) listRef.current?.scrollToOffset({ offset: indexRef.current * pageHeight, animated: false });
  }, [pageHeight]);

  // ── Défilement style TikTok ────────────────────────────────────────────────────────────────────
  const overlayOpacity = useRef(new Animated.Value(1)).current;
  const momentumRef = useRef(false);
  const fadeOverlay = useCallback((to: number) => {
    Animated.timing(overlayOpacity, { toValue: to, duration: to ? 170 : 90, easing: Easing.out(Easing.quad), useNativeDriver: true }).start();
  }, [overlayOpacity]);

  const onScroll = useCallback((e: NativeSyntheticEvent<NativeScrollEvent>) => {
    const y = e.nativeEvent.contentOffset.y;
    const list = itemsRef.current;
    const idx = Math.max(0, Math.min(list.length - 1, Math.round(y / pageHeightRef.current)));
    if (idx !== indexRef.current && list[idx]) {
      indexRef.current = idx;
      setActiveId(list[idx].id);
    }
  }, []);

  const onScrollBeginDrag = useCallback(() => {
    Keyboard.dismiss();
    momentumRef.current = false;
    fadeOverlay(0);
  }, [fadeOverlay]);

  const onScrollEndDrag = useCallback(() => {
    setTimeout(() => { if (!momentumRef.current) fadeOverlay(1); }, 140);
  }, [fadeOverlay]);

  const onMomentumBegin = useCallback(() => { momentumRef.current = true; }, []);
  const onMomentumEnd = useCallback(() => { momentumRef.current = false; fadeOverlay(1); }, [fadeOverlay]);

  // ── Aides ──────────────────────────────────────────────────────────────────────────────────────
  // Dans le live, le prix est montré dans la devise du produit, celle qui sera réellement payée et que voit le vendeur
  // (avant : converti dans la devise d'affichage du client, donc différent du prix annoncé par le vendeur).
  const fmt = useCallback((amount: number, currency: DisplayCurrency) => {
    const code: DisplayCurrency = currency === "USD" ? "USD" : "CDF";
    return formatInCurrency(toUsdAmount(amount, code), code);
  }, []);

  const showToast = useCallback((text: string, duration = 2400) => {
    if (toastTimer.current) clearTimeout(toastTimer.current);
    setToast({ id: `${Date.now()}`, text });
    toastTimer.current = setTimeout(() => setToast(null), duration);
  }, []);

  useEffect(() => () => { if (toastTimer.current) clearTimeout(toastTimer.current); }, []);

  const applyStatsAndComments = useCallback((itemId: string, payload: { stats?: LiveCommerceStats; comments?: LiveCommerceComment[] }) => {
    if (payload.stats) {
      const s = payload.stats;
      setItems((prev) => {
        const idx = prev.findIndex((l) => l.id === itemId);
        if (idx < 0) return prev;
        const cur = prev[idx];
        if (cur.viewers === s.viewers && cur.likes === s.likes && cur.comments === s.comments && cur.shares === (s.shares ?? cur.shares)) return prev;
        const copy = prev.slice();
        copy[idx] = { ...cur, viewers: s.viewers ?? cur.viewers, likes: s.likes ?? cur.likes, comments: s.comments ?? cur.comments, shares: s.shares ?? cur.shares };
        return copy;
      });
    }
    if (payload.comments) {
      const mapped = payload.comments.map(liveCommentToChat);
      setChatByLive((prev) => {
        const merged = mergeChat(prev[itemId], mapped);
        return merged === prev[itemId] ? prev : { ...prev, [itemId]: merged };
      });
    }
  }, []);

  /** Demande les autorisations du téléphone ; la caméra part ensuite directement dans le live. */
  const prepareGuestMedia = useCallback(async () => {
    const cam = cameraPermission?.granted ? cameraPermission : await requestCameraPermission();
    if (!cam.granted) { showToast("Autorisez la caméra pour apparaître dans le live"); setGuestCam(false); }
    const mic = microphonePermission?.granted ? microphonePermission : await requestMicrophonePermission();
    if (!mic.granted) { showToast("Autorisez le micro pour parler dans le live"); setGuestMic(false); }
  }, [cameraPermission, microphonePermission, requestCameraPermission, requestMicrophonePermission, showToast]);

  const guestAllowedRef = useRef(guestAllowed);
  useEffect(() => { guestAllowedRef.current = guestAllowed; }, [guestAllowed]);

  /** Reflète ce que dit le serveur sur MA demande : acceptée, en attente, retirée, caméra / micro autorisés ou non. */
  const applyOwnIntervention = useCallback((itemId: string, requests?: LiveInterventionRequest[]) => {
    if (!requests || !user?.id) return;
    const own = requests.find((r) => Number(r.requester_user_id) === Number(user.id));
    if (!own) return;
    const raw = String(own.status);
    const status: InterventionStatus = ["pending", "waiting", "accepted", "refused"].includes(raw) ? (raw as InterventionStatus) : "idle";
    const cam = own.cam_allowed !== false;
    const mic = own.mic_allowed !== false;
    const prevAllowed = guestAllowedRef.current[itemId] ?? { cam: true, mic: true };
    if (prevAllowed.cam !== cam || prevAllowed.mic !== mic) {
      guestAllowedRef.current = { ...guestAllowedRef.current, [itemId]: { cam, mic } };
      setGuestAllowed(guestAllowedRef.current);
      if (status === "accepted") {
        if (prevAllowed.cam && !cam) showToast("Le vendeur a coupé votre caméra");
        else if (!prevAllowed.cam && cam) showToast("Le vendeur a réactivé votre caméra");
        if (prevAllowed.mic && !mic) showToast("Le vendeur a coupé votre micro");
        else if (!prevAllowed.mic && mic) showToast("Le vendeur a réactivé votre micro");
      }
    }
    const previous = interventionRef.current[itemId] || "idle";
    if (status === previous) return;
    interventionRef.current = { ...interventionRef.current, [itemId]: status };
    setIntervention(interventionRef.current);
    if (status === "accepted") {
      showToast("Vous êtes à l'écran : votre caméra démarre");
      setGuestCam(true);
      setGuestMic(true);
      void prepareGuestMedia();
    } else if (previous === "accepted") {
      showToast("Le vendeur vous a retiré de l'écran");
    } else if (status === "refused") {
      showToast("Intervention refusée par le vendeur");
    } else if (status === "waiting") {
      showToast("Le vendeur vous a mis en attente");
    }
  }, [prepareGuestMedia, showToast, user?.id]);

  // ── Live affiché : présence, chat, produits (légers et réguliers) ──────────────────────────────
  const activeLiveId = activeItem?.liveId;
  // Rôle de modérateur donné ou retiré par le vendeur : la personne est prévenue tout de suite (détail relu toutes les 8 s).
  const lastRoleRef = useRef<Record<string, string>>({});
  useEffect(() => {
    if (!activeItem) return;
    const prev = lastRoleRef.current[activeItem.id];
    const cur = activeItem.myRole;
    lastRoleRef.current[activeItem.id] = cur;
    if (!prev || prev === cur) return;
    if (cur === "animator") {
      // Nommé animateur : le studio s'ouvre tout de suite avec l'explication du rôle.
      showToast("Le vendeur vous a nommé animateur : vous passez à l'écran", 4500);
      setAnimatorFirst(true);
      setAnimatorOpen(true);
    } else if (prev === "animator") { showToast("Vous n'animez plus ce live. Merci !", 3000); setAnimatorOpen(false); setModOpen(false); }
    if (cur === "moderator") showToast("Vous êtes maintenant modérateur : touchez le bouclier pour gérer le chat", 4500);
    else if (prev === "moderator") { showToast("Vous n'êtes plus modérateur de ce live", 3000); setModOpen(false); }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [activeItem?.id, activeItem?.myRole]);

  const activeKey = activeItem?.id;

  useEffect(() => {
    if (!activeLiveId || !activeKey) return;
    let stopped = false;
    let sessionKey: string | null = null;
    let timer: ReturnType<typeof setTimeout> | null = null;
    const ping = async () => {
      const res = await viewerPing(activeLiveId, sessionKey, { sessionId, timeoutMs: 6000 });
      if (!stopped && res.ok && res.data.success) {
        sessionKey = res.data.session_key || sessionKey;
        applyStatsAndComments(activeKey, res.data);
        applyOwnIntervention(activeKey, res.data.intervention_requests);
      } else if (!stopped && ((res.ok && res.data.error === "live_not_active") || (!res.ok && /live_not_active/.test(res.error)))) {
        // Le serveur dit que le live est terminé (vendeur parti, fermeture automatique…).
        const lost = lastActiveRef.current;
        setEndedLive({ title: lost?.title || "Ce live", boutiqueId: lost?.boutiqueId, boutiqueName: lost?.boutiqueName, logoUrl: lost?.logoUrl });
        setItems((prev) => prev.filter((l) => l.id !== activeKey));
        return;
      }
      // Plus vite tant qu'une intervention est en cours : l'acceptation ou la coupure de caméra arrive en 3 s.
      const busy = ["pending", "waiting", "accepted"].includes(interventionRef.current[activeKey] || "idle");
      if (!stopped) timer = setTimeout(ping, busy ? 3000 : 5000);
    };
    void ping();
    return () => {
      stopped = true;
      if (timer) clearTimeout(timer);
      // On quitte ce live : le compteur de spectateurs baisse tout de suite, sans attendre l'expiration.
      void leaveLive(activeLiveId, { sessionId, timeoutMs: 4000 });
    };
  }, [activeLiveId, activeKey, sessionId, applyStatsAndComments, applyOwnIntervention]);

  useEffect(() => {
    if (!activeLiveId || !activeKey) return;
    let stopped = false;
    const refresh = async () => {
      const res = await getLiveEvent(activeLiveId, { sessionId, timeoutMs: 7000 });
      if (stopped || !res.ok || !res.data.success) return;
      const live = res.data.live;
      if (live.status !== "live" || live.is_active === false) {
        setEndedLive({ title: live.title, boutiqueId: live.boutique_id || undefined, boutiqueName: live.boutique_name || undefined, logoUrl: live.boutique_logo_url || undefined });
        setItems((prev) => prev.filter((l) => l.id !== activeKey));
        return;
      }
      const next = liveEventToItem(live);
      let newlyPinned: LiveProduct | null = null;
      setItems((prev) => {
        const idx = prev.findIndex((l) => l.id === activeKey);
        if (idx < 0) return prev;
        const cur = prev[idx];
        if (next.pinnedProductId && cur.pinnedProductId !== next.pinnedProductId) {
          newlyPinned = next.products.find((p) => p.id === next.pinnedProductId) || null;
        }
        if (itemSignature(cur) === itemSignature(next)) return prev;
        const copy = prev.slice();
        copy[idx] = { ...next, chatPreview: cur.chatPreview };
        return copy;
      });
      setChatByLive((prev) => ({ ...prev, [activeKey]: mergeChat(prev[activeKey], next.chatPreview) }));
      if (newlyPinned) {
        setFeaturedAlert((newlyPinned as LiveProduct).title);
        setTimeout(() => setFeaturedAlert(null), 3600);
      }
      applyOwnIntervention(activeKey, live.intervention_requests);
    };
    void refresh();
    const timer = setInterval(refresh, 8000);
    return () => { stopped = true; clearInterval(timer); };
  }, [activeLiveId, activeKey, sessionId, applyOwnIntervention]);

  useEffect(() => {
    if (!activeLiveId || !activeKey) return;
    const socket = getLiveSocket(sessionId);
    if (!socket) return;
    socketRef.current = socket;
    const onStats = (stats: LiveSocketStats) => {
      if (Number(stats.live_id) !== Number(activeLiveId)) return;
      setItems((prev) => prev.map((l) => (l.id === activeKey ? { ...l, viewers: Number(stats.viewers ?? l.viewers), likes: Number(stats.likes ?? l.likes) } : l)));
    };
    const onChat = (payload: LiveSocketChatMessage) => {
      if (Number(payload.live_id) !== Number(activeLiveId)) return;
      setChatByLive((prev) => {
        const current = prev[activeKey] || [];
        if (current.some((m) => m.id === payload.id)) return prev;
        return { ...prev, [activeKey]: [...current, { id: payload.id || `socket-${Date.now()}`, user: payload.user || "Client", text: payload.message || "", avatarColor: ACCENT }].slice(-120) };
      });
    };
    socket.emit(LIVE_SOCKET_EVENTS.VIEWER_JOIN, { live_id: activeLiveId });
    socket.on(LIVE_SOCKET_EVENTS.STATS, onStats);
    socket.on(LIVE_SOCKET_EVENTS.CHAT_MESSAGE, onChat);
    return () => {
      socket.off(LIVE_SOCKET_EVENTS.STATS, onStats);
      socket.off(LIVE_SOCKET_EVENTS.CHAT_MESSAGE, onChat);
      socket.emit(LIVE_SOCKET_EVENTS.VIEWER_LEAVE, { live_id: activeLiveId });
    };
  }, [activeLiveId, activeKey, sessionId]);

  // ── Actions ────────────────────────────────────────────────────────────────────────────────────
  const pushBurst = useCallback((icon: keyof typeof Ionicons.glyphMap, color: string) => {
    const id = `b-${Date.now()}-${Math.random()}`;
    setBursts((prev) => [...prev.slice(-10), { id, icon, color }]);
  }, []);

  // Tapotements groupés : envoyés toutes les ~0,9 s (au plus 15 par envoi), comme sur TikTok chaque tapotement compte.
  const pendingLikes = useRef<{ itemId: string; liveId: number; count: number } | null>(null);
  const likeTimer = useRef<ReturnType<typeof setTimeout> | null>(null);
  // Dernier total de cœurs connu du serveur, par live : une hausse venant des autres fait monter des cœurs.
  const serverLikes = useRef<Record<string, number>>({});

  const flushLikes = useCallback(() => {
    likeTimer.current = null;
    const batch = pendingLikes.current;
    pendingLikes.current = null;
    if (!batch || batch.count <= 0) return;
    const count = Math.min(15, batch.count);
    void sendLiveReaction(batch.liveId, "like", { sessionId, timeoutMs: 6000 }, count).then((res) => {
      // Mes cœurs sont maintenant comptés par le serveur : on retire l'avance affichée localement.
      setLikeDelta((prev) => ({ ...prev, [batch.itemId]: Math.max(0, (prev[batch.itemId] || 0) - count) }));
      if (res.ok && res.data.success) {
        if (res.data.stats?.likes != null) serverLikes.current[batch.itemId] = Number(res.data.stats.likes);
        applyStatsAndComments(batch.itemId, res.data);
      }
    });
  }, [applyStatsAndComments, sessionId]);

  useEffect(() => () => { if (likeTimer.current) clearTimeout(likeTimer.current); }, []);

  const addLike = useCallback((at?: { x: number; y: number }) => {
    if (!activeItem) return;
    const id = activeItem.id;
    setLikedBy((prev) => (prev[id] ? prev : { ...prev, [id]: true }));
    setLikeDelta((prev) => ({ ...prev, [id]: (prev[id] || 0) + 1 }));
    if (at) {
      const heart = { id: `t-${Date.now()}-${Math.random()}`, x: at.x, y: at.y, tilt: Math.round(Math.random() * 36 - 18), color: HEART_COLORS[Math.floor(Math.random() * HEART_COLORS.length)] };
      setTapHearts((prev) => [...prev.slice(-10), heart]);
    }
    pushBurst("heart", HEART_COLORS[Math.floor(Math.random() * HEART_COLORS.length)]);
    socketRef.current?.emit(LIVE_SOCKET_EVENTS.REACTION, { live_id: activeItem.liveId, reaction: "like" });
    const cur = pendingLikes.current;
    pendingLikes.current = cur && cur.itemId === id ? { ...cur, count: cur.count + 1 } : { itemId: id, liveId: activeItem.liveId, count: 1 };
    if (cur && cur.itemId !== id) flushLikes();
    if (!likeTimer.current) likeTimer.current = setTimeout(flushLikes, 900);
  }, [activeItem, flushLikes, pushBurst]);

  const toggleLike = useCallback(() => addLike(), [addLike]);

  // Double tapotement sur la vidéo : un cœur sous le doigt ; les tapotements rapides suivants en ajoutent d'autres.
  const lastTap = useRef(0);
  const handleTap = useCallback((x: number, y: number) => {
    const now = Date.now();
    if (now - lastTap.current < 320) {
      lastTap.current = now;
      addLike({ x, y });
      return;
    }
    lastTap.current = now;
    Keyboard.dismiss();
  }, [addLike]);

  // Cœurs envoyés par les autres spectateurs : ils montent aussi chez moi (jusqu'à 8 à la fois).
  const activeLikes = activeItem?.likes;
  useEffect(() => {
    if (!activeKey || activeLikes == null) return;
    const prev = serverLikes.current[activeKey];
    serverLikes.current[activeKey] = activeLikes;
    if (prev == null || activeLikes <= prev) return;
    const n = Math.min(8, activeLikes - prev);
    const timers = Array.from({ length: n }, (_, i) => setTimeout(() => pushBurst("heart", HEART_COLORS[(i + n) % HEART_COLORS.length]), i * 160));
    return () => timers.forEach(clearTimeout);
  }, [activeKey, activeLikes, pushBurst]);

  const sendSticker = useCallback(() => {
    if (!activeItem) return;
    const choices: Array<{ icon: keyof typeof Ionicons.glyphMap; color: string; key: string }> = [
      { icon: "flame", color: "#F97316", key: "sticker_fire" },
      { icon: "heart", color: ACCENT, key: "sticker_heart" },
      { icon: "star", color: "#FDBA9B", key: "sticker_spark" },
    ];
    const pick = choices[Math.floor(Math.random() * choices.length)];
    pushBurst(pick.icon, pick.color);
    socketRef.current?.emit(LIVE_SOCKET_EVENTS.REACTION, { live_id: activeItem.liveId, reaction: pick.key });
    void sendLiveReaction(activeItem.liveId, pick.key, { sessionId, timeoutMs: 6000 }).then((res) => {
      if (res.ok && res.data.success) applyStatsAndComments(activeItem.id, res.data);
    });
  }, [activeItem, applyStatsAndComments, pushBurst, sessionId]);

  const shareLive = useCallback(async () => {
    if (!activeItem) return;
    try {
      await Share.share({ message: `${activeItem.title} — live en cours sur Nouru` });
      setShareDelta((prev) => ({ ...prev, [activeItem.id]: (prev[activeItem.id] || 0) + 1 }));
      void trackLiveEvent(activeItem.liveId, "share", {}, { sessionId, timeoutMs: 6000 }).then((res) => {
        if (res.ok && res.data.success) applyStatsAndComments(activeItem.id, res.data);
      });
    } catch {
      // partage annulé
    }
  }, [activeItem, applyStatsAndComments, sessionId]);

  /** Ouvre le programme ambassadeur (code personnel) ; sans programme, partage simple du live. */
  const openAmbassador = useCallback(async () => {
    if (!activeItem) return;
    if (!activeItem.ambassador.enabled) { void shareLive(); return; }
    if (!sessionId) { showToast("Connectez-vous pour obtenir votre code ambassadeur"); onLogin?.(); return; }
    setAmbassadorOpen(true);
    setAmbassadorLoading(true);
    const res = await getAmbassadorCoupon(activeItem.liveId, { sessionId, timeoutMs: 9000 });
    setAmbassadorLoading(false);
    if (res.ok && res.data.success) { setAmbassador(res.data); return; }
    const code = res.ok ? res.data.error || "" : "";
    setAmbassadorOpen(false);
    showToast(code === "owner_cannot_request" ? "Vous êtes le vendeur de ce live" : code === "ambassador_disabled" ? "Le programme ambassadeur est fermé" : "Code indisponible pour le moment");
  }, [activeItem, onLogin, sessionId, shareLive, showToast]);

  const shareAmbassadorCode = useCallback(async () => {
    if (!activeItem || !ambassador?.share_text) return;
    try {
      await Share.share({ message: ambassador.share_text });
      setShareDelta((prev) => ({ ...prev, [activeItem.id]: (prev[activeItem.id] || 0) + 1 }));
      void trackLiveEvent(activeItem.liveId, "share", {}, { sessionId, timeoutMs: 6000 }).then((res) => {
        if (res.ok && res.data.success) applyStatsAndComments(activeItem.id, res.data);
      });
    } catch {
      // partage annulé
    }
  }, [activeItem, ambassador, applyStatsAndComments, sessionId]);

  const followSeller = useCallback(async () => {
    if (!activeItem) return;
    const id = activeItem.id;
    if (following[id]) { showToast("Vous suivez déjà cette boutique"); return; }
    if (!sessionId) { showToast("Connectez-vous pour suivre la boutique"); return; }
    setFollowing((prev) => ({ ...prev, [id]: true }));
    const res = await followLiveBoutique(activeItem.liveId, { sessionId, timeoutMs: 8000 });
    if (res.ok && res.data.success) {
      applyStatsAndComments(id, res.data);
      showToast(res.data.already_following ? "Vous suivez déjà cette boutique" : "Boutique suivie");
      return;
    }
    setFollowing((prev) => ({ ...prev, [id]: false }));
    showToast(res.ok ? res.data.error || "Impossible de suivre maintenant" : res.error);
  }, [activeItem, applyStatsAndComments, following, sessionId, showToast]);

  const createClip = useCallback(async () => {
    if (!activeItem) return;
    if (!sessionId) { showToast("Connectez-vous pour créer un clip"); return; }
    showToast("Création du clip…");
    const started = activeItem.startedAt ? Date.parse(activeItem.startedAt.replace(" ", "T")) : NaN;
    const offset = Number.isFinite(started) ? Math.max(0, Math.round((Date.now() - started) / 1000) - 30) : 0;
    const res = await createLiveClip(activeItem.liveId, { title: `Clip ${activeItem.title}`, duration_seconds: 30, start_offset_seconds: offset } as any, { sessionId, timeoutMs: 8000 });
    if (res.ok && res.data.success) { applyStatsAndComments(activeItem.id, res.data); showToast("Moment gardé : il sera dans la rediffusion"); return; }
    showToast(res.ok ? res.data.error || "Clip impossible" : res.error);
  }, [activeItem, applyStatsAndComments, sessionId, showToast]);

  const INTERVENTION_ERRORS: Record<string, string> = {
    unauthorized: "Connectez-vous pour intervenir",
    guests_disabled: "Ce vendeur n'accepte pas d'invités vidéo",
    live_not_active: "Ce live n'est plus en direct",
    owner_cannot_request: "Vous êtes le vendeur de ce live",
    guest_limit_reached: "Le vendeur a déjà trois invités à l'écran",
  };

  const askIntervention = useCallback(async () => {
    if (!activeItem) return;
    const id = activeItem.id;
    const current = interventionRef.current[id] || "idle";
    if (current === "accepted") { showToast("Vous êtes déjà à l'écran"); return; }
    if (current === "pending" || current === "waiting") { showToast("Votre demande est déjà envoyée au vendeur"); return; }
    if (!sessionId) { showToast("Connectez-vous pour demander une intervention"); onLogin?.(); return; }
    interventionRef.current = { ...interventionRef.current, [id]: "pending" };
    setIntervention(interventionRef.current);
    showToast("Demande envoyée au vendeur");
    const res = await requestLiveIntervention(activeItem.liveId, { sessionId, timeoutMs: 9000 });
    if (res.ok && res.data.success) {
      applyStatsAndComments(id, res.data);
      // Une demande acceptée plus tôt reste acceptée : on laisse le serveur dire l'état exact.
      applyOwnIntervention(id, res.data.requests);
      return;
    }
    interventionRef.current = { ...interventionRef.current, [id]: "idle" };
    setIntervention(interventionRef.current);
    const code = res.ok ? res.data.error || "" : "";
    showToast(INTERVENTION_ERRORS[code] || (res.ok ? "La demande n'a pas pu être envoyée. Réessayez." : "Pas de connexion au serveur. Réessayez."));
  }, [activeItem, applyOwnIntervention, applyStatsAndComments, onLogin, sessionId, showToast]);

  const stopIntervention = useCallback(async () => {
    if (!activeItem) return;
    const id = activeItem.id;
    interventionRef.current = { ...interventionRef.current, [id]: "idle" };
    setIntervention(interventionRef.current);
    showToast("Votre intervention est terminée");
    const res = await stopLiveIntervention(activeItem.liveId, { sessionId, timeoutMs: 8000 });
    if (res.ok && res.data.success) applyStatsAndComments(id, res.data);
  }, [activeItem, applyStatsAndComments, sessionId, showToast]);

  /** Client à l'écran (intervention acceptée) : il ne quitte pas le live sans le vouloir. */
  const intervening = !!activeItem && intervention[activeItem.id] === "accepted";
  const leavingRef = useRef(false);
  const guardedLeave = useCallback((next: () => void) => {
    if (!intervening) { next(); return; }
    if (leavingRef.current) return;
    Alert.alert(
      "Quitter ton intervention ?",
      "Tu es en train d'intervenir dans ce live. Pour continuer à naviguer, tu dois d'abord arrêter ton intervention. Veux-tu continuer ?",
      [
        // Rester : rien ne change (caméra, micro et session restent tels quels).
        { text: "Rester dans le live", style: "cancel" },
        {
          text: "Arrêter et continuer",
          style: "destructive",
          onPress: () => {
            leavingRef.current = true;
            // Fin propre : le serveur clôt l'intervention, la vidéo repasse en spectateur (caméra et micro libérés),
            // puis seulement la navigation.
            void stopIntervention()
              .catch(() => undefined)
              .finally(() => setTimeout(() => { leavingRef.current = false; next(); }, 350));
          },
        },
      ],
      { cancelable: true }
    );
  }, [intervening, stopIntervention]);

  // Bouton retour d'Android : même confirmation.
  useEffect(() => {
    if (!intervening) return;
    const sub = BackHandler.addEventListener("hardwareBackPress", () => {
      guardedLeave(() => onBack?.());
      return true;
    });
    return () => sub.remove();
  }, [intervening, guardedLeave, onBack]);

  const myUserId = Number(user?.id) || 0;

  /** Appui long sur un message : un spectateur le signale, le vendeur et ses modérateurs le modèrent. */
  const onLongPressMessage = useCallback((message: LiveChatMessage) => {
    if (!activeItem || message.system || message.id.startsWith("local-") || message.id.startsWith("socket-")) return;
    const live = activeItem;
    const own = !!message.userId && message.userId === myUserId;
    const refresh = (data: { comments?: LiveCommerceComment[]; pinned_comment?: { id: string; user: string; message: string } | null }) => {
      if (data.comments) {
        const mapped = data.comments.map(liveCommentToChat);
        // La liste renvoyée ne contient plus les messages supprimés : on la prend comme référence.
        setChatByLive((prev) => ({ ...prev, [live.id]: mapped }));
      }
      setItems((prev) => prev.map((l) => (l.id === live.id ? { ...l, pinnedComment: data.pinned_comment ?? null } : l)));
    };
    const run = async (moderation: "delete_message" | "ban" | "pin_comment") => {
      const res = await moderateLiveComment(live.liveId, moderation, { comment_id: message.id, target_user_id: message.userId }, { sessionId, timeoutMs: 8000 });
      if (res.ok && res.data.success) { refresh(res.data); showToast(moderation === "ban" ? `${message.user} est exclu du live` : moderation === "pin_comment" ? "Commentaire épinglé" : "Message supprimé"); return; }
      showToast(res.ok && res.data.error === "cannot_moderate_target" ? "Cette personne ne peut pas être exclue" : "Action impossible pour le moment");
    };
    if (live.myRole === "owner" || live.myRole === "moderator") {
      Alert.alert(message.user, message.text, [
        { text: "Supprimer le message", style: "destructive", onPress: () => void run("delete_message") },
        ...(message.userId && !own ? [{ text: `Exclure ${message.user}`, style: "destructive" as const, onPress: () => void run("ban") }] : []),
        { text: "Épingler", onPress: () => void run("pin_comment") },
        { text: "Annuler", style: "cancel" as const },
      ]);
      return;
    }
    if (own || !message.userId) return;
    Alert.alert("Signaler ce commentaire ?", `« ${message.text} »`, [
      {
        text: "Signaler un abus",
        style: "destructive",
        onPress: async () => {
          const res = await reportLiveComment(live.liveId, message.id, "abus", { sessionId, timeoutMs: 8000 });
          showToast(res.ok && res.data.success ? "Merci, le vendeur est prévenu" : res.ok && res.data.error === "rate_limited" ? "Trop de signalements, réessayez dans un instant" : "Signalement impossible pour le moment");
        },
      },
      { text: "Annuler", style: "cancel" },
    ]);
  }, [activeItem, myUserId, sessionId, showToast]);

  const loadingOlder = useRef(false);
  /** Remonter tout en haut du chat charge les messages plus anciens. */
  const loadOlderMessages = useCallback(async () => {
    if (!activeItem || loadingOlder.current) return;
    const first = (chatByLive[activeItem.id] || []).find((m) => /^\d+$/.test(m.id));
    if (!first) return;
    loadingOlder.current = true;
    try {
      const res = await loadOlderLiveComments(activeItem.liveId, first.id, 30, { sessionId, timeoutMs: 8000 });
      if (res.ok && res.data.success && res.data.comments?.length) {
        const older = res.data.comments.map(liveCommentToChat);
        setChatByLive((prev) => ({ ...prev, [activeItem.id]: mergeChat(older, prev[activeItem.id] || []) }));
      }
    } finally {
      setTimeout(() => { loadingOlder.current = false; }, 1200);
    }
  }, [activeItem, chatByLive, sessionId]);

  const openMore = useCallback(() => { Keyboard.dismiss(); setMoreOpen(true); }, []);

  const sendMessage = useCallback((text: string) => {
    if (!activeItem || !text) return;
    if (!sessionId) { showToast("Connectez-vous pour commenter"); return; }
    const id = activeItem.id;
    const myPhoto = typeof user?.photo === "string" && /^https?:\/\//.test(user.photo) ? user.photo : undefined;
    const mine: LiveChatMessage = { id: `local-${Date.now()}`, user: "Moi", text, avatarColor: ACCENT, avatarUrl: myPhoto };
    // Message fait seulement d'emojis : il monte aussi à l'écran (visible même fenêtre de saisie fermée).
    const emojis = text.match(/(?:[\u2600-\u27BF]|\uD83C[\uDF00-\uDFFF]|\uD83D[\uDC00-\uDEFF]|\uD83E[\uDD00-\uDEFF])\uFE0F?/g) || [];
    if (emojis.length > 0 && text.replace(/(?:[\u2600-\u27BF]|\uD83C[\uDF00-\uDFFF]|\uD83D[\uDC00-\uDEFF]|\uD83E[\uDD00-\uDEFF])\uFE0F?|[\uFE0F\u200D\s]/g, "") === "") {
      const stamp = Date.now();
      setBursts((prev) => [...prev.slice(-8), ...emojis.slice(0, 3).flatMap((e, k) => [0, 1].map((r) => ({ id: `e-${stamp}-${k}-${r}`, icon: "heart" as const, color: ACCENT, emoji: e })))]);
    }
    setChatByLive((prev) => ({ ...prev, [id]: mergeChat(prev[id], [mine]) }));
    socketRef.current?.emit(LIVE_SOCKET_EVENTS.CHAT_MESSAGE, { live_id: activeItem.liveId, message: text, user: "Moi" });
    void sendLiveComment(activeItem.liveId, text, { sessionId, timeoutMs: 7000 }).then((res) => {
      if (res.ok && res.data.success && res.data.comments) {
        const mapped = res.data.comments.map(liveCommentToChat);
        setChatByLive((prev) => ({ ...prev, [id]: mergeChat((prev[id] || []).filter((m) => !m.id.startsWith("local-")), mapped) }));
        return;
      }
      // Message refusé : on le retire de l'écran et on explique pourquoi.
      setChatByLive((prev) => ({ ...prev, [id]: (prev[id] || []).filter((m) => m.id !== mine.id) }));
      const code = res.ok ? res.data.error || "" : "";
      const reasons: Record<string, string> = {
        comments_disabled: "Les commentaires sont désactivés sur ce live",
        user_banned: "Vous ne pouvez plus écrire dans ce live",
        rate_limited: "Doucement : trop de messages à la suite",
        ai_moderation_blocked: "Ce message ne respecte pas les règles du live",
        live_not_active: "Ce live est terminé",
        unauthorized: "Connectez-vous pour commenter",
      };
      showToast(reasons[code] || "Message non envoyé. Réessayez.");
    });
  }, [activeItem, sessionId, showToast, user?.photo]);

  // ── Produits et paiement : le panier de l'application, sans quitter le live ──────────────────
  const selectedItem = selected ? items.find((l) => l.id === selected.itemId) || null : null;
  const selectedProduct = selectedItem?.products.find((p) => p.id === selected?.productId) || null;
  const variantColors = selectedProduct ? Array.from(new Set(selectedProduct.variants.map((v) => v.color_name).filter(Boolean))) : [];
  const variantSizes = selectedProduct ? Array.from(new Set(selectedProduct.variants.map((v) => v.size_name).filter(Boolean))) : [];
  const variantStock = (v: LiveProductVariant) => Number(v.stock_live ?? selectedProduct?.stock ?? 0);
  const selectedVariant = selectedProduct
    ? selectedProduct.variants.length === 1
      ? selectedProduct.variants[0]
      : selectedProduct.variants.find((v) => (!variantColors.length || v.color_name === pick.color) && (!variantSizes.length || v.size_name === pick.size)) || null
    : null;
  const needsChoice = !!selectedProduct && selectedProduct.variants.length > 1 && !selectedVariant;
  const missingLabel = variantColors.length > 1 && !pick.color ? "Choisissez une couleur" : variantSizes.length > 1 && !pick.size ? "Choisissez une taille" : "Choisissez une variante";
  const selectedVariantKey = selectedVariant?.variant_key ?? (selectedProduct ? variantKey[selectedProduct.id] ?? "" : "");
  const selectedStock = selectedVariant ? variantStock(selectedVariant) : selectedProduct && selectedProduct.variants.length === 0 ? selectedProduct.stock : selectedProduct ? Math.max(0, ...selectedProduct.variants.map(variantStock)) : 0;
  const selectedPrice = selectedVariant?.price_live ?? selectedProduct?.price ?? 0;
  const maxQty = Math.max(1, Math.min(10, selectedStock));

  const addProductToCart = useCallback(async (item: LiveItem, product: LiveProduct, variant?: LiveProductVariant | null, qty = 1): Promise<boolean> => {
    if (isHidden(product.id)) { showToast("Ce produit n'est plus disponible"); return false; }
    const key = `${item.id}:${product.id}:${variant?.variant_key || ""}:${qty}`;
    if (addedRef.current.has(key)) return true;
    if ((variant?.stock_live ?? product.stock) <= 0) { showToast("Stock épuisé"); return false; }
    if (!sessionId) { showToast("Connectez-vous pour acheter"); onLogin?.(); return false; }
    const fields: Record<string, string | number> = { form_add_to_cart: 1, id: Number(product.id) || 0, boutique: item.title, p_qty: Math.max(1, qty), live_id: item.liveId };
    if (variant?.size_id) fields.size_id = variant.size_id;
    if (variant?.color_id) fields.color_id = variant.color_id;
    const res = await apiPostForm<{ status?: string; message?: string }>(endpoints.products.addToCart.path, fields, { sessionId, timeoutMs: 9000 });
    if (res.ok && res.data?.status !== "success" && /d[ée]j[àa] dans votre panier/i.test(res.data?.message || "")) {
      // Déjà au panier (le prix du live est appliqué par le serveur) : on peut passer directement au paiement.
      addedRef.current.add(key);
      showToast("Ce produit est déjà dans votre panier");
      return true;
    }
    if (res.ok && res.data?.status === "success") {
      addedRef.current.add(key);
      showToast(`${product.title} ajouté au panier`);
      onAddToCart();
      void trackLiveEvent(item.liveId, "cart_add", { product_id: product.id, variant_key: variant?.variant_key || "", value: product.price, quantity: Math.max(1, qty) }, { sessionId, timeoutMs: 7000 }).then((r) => {
        if (r.ok && r.data.success) applyStatsAndComments(item.id, r.data);
      });
      return true;
    }
    showToast((res.ok ? res.data?.message : res.error) || "Ajout impossible pour le moment");
    return false;
  }, [applyStatsAndComments, isHidden, onAddToCart, onLogin, sessionId, showToast]);

  const openProduct = useCallback((item: LiveItem, product: LiveProduct) => {
    void trackLiveEvent(item.liveId, "product_click", { product_id: product.id }, { sessionId, timeoutMs: 6000 }).then((res) => {
      if (res.ok && res.data.success) applyStatsAndComments(item.id, res.data);
    });
    setProductsSheetOpen(false);
    const colors = Array.from(new Set(product.variants.map((v) => v.color_name).filter(Boolean)));
    const sizes = Array.from(new Set(product.variants.map((v) => v.size_name).filter(Boolean)));
    setPick({ color: colors.length === 1 ? colors[0] : "", size: sizes.length === 1 ? sizes[0] : "", qty: 1 });
    setSelected({ itemId: item.id, productId: product.id });
  }, [applyStatsAndComments, sessionId]);

  /** Ajoute au panier puis ouvre le panier de l'application dans le live : même paiement, sans quitter. */
  const buyNow = useCallback(async (item: LiveItem, product: LiveProduct, variant?: LiveProductVariant | null, qty = 1) => {
    if (buying) return;
    setBuying(true);
    try {
      const ok = await addProductToCart(item, product, variant, qty);
      if (!ok) return;
      setSelected(null);
      setProductsSheetOpen(false);
      Keyboard.dismiss();
      setCartOpen(true);
    } finally {
      setBuying(false);
    }
  }, [addProductToCart, buying]);

  const quickAdd = useCallback((item: LiveItem, product: LiveProduct) => {
    if (product.variants.length > 1) { openProduct(item, product); return; }
    void addProductToCart(item, product, product.variants[0]);
  }, [addProductToCart, openProduct]);

  const quickBuy = useCallback((item: LiveItem, product: LiveProduct) => {
    if (product.variants.length > 1) { openProduct(item, product); return; }
    void buyNow(item, product, product.variants[0]);
  }, [buyNow, openProduct]);

  // ── Rendu ──────────────────────────────────────────────────────────────────────────────────────
  const guestStatus = activeItem ? intervention[activeItem.id] || "idle" : "idle";
  const guestLive = guestStatus === "accepted";
  const allowed = (activeItem && guestAllowed[activeItem.id]) || { cam: true, mic: true };
  const camOn = guestLive && guestCam && allowed.cam && !!cameraPermission?.granted;
  const micOn = guestLive && guestMic && allowed.mic && !!microphonePermission?.granted;
  const renderItem = useCallback(({ item, index }: { item: LiveItem; index: number }) => {
    const isActive = item.id === activeId;
    return (
      <LivePage
        item={item}
        height={ph}
        near={Math.abs(index - activeIndex) <= 1}
        active={isActive}
        sessionId={sessionId}
        guestSession={isActive && guestLive}
        guestVideo={isActive && camOn}
        guestAudio={isActive && micOn}
        facing={guestFacing}
        onTap={handleTap}
      />
    );
  }, [activeId, activeIndex, camOn, guestFacing, guestLive, handleTap, micOn, ph, sessionId]);

  const getItemLayout = useCallback((_: unknown, index: number) => ({ length: ph, offset: ph * index, index }), [ph]);

  const messages = (activeItem && chatByLive[activeItem.id]) || activeItem?.chatPreview || [];
  const pinned = activeItem ? pinnedOf(activeItem) : null;
  const liked = activeItem ? !!likedBy[activeItem.id] : false;
  const likes = activeItem ? Math.max(0, activeItem.likes + (likeDelta[activeItem.id] || 0)) : 0;
  const shares = activeItem ? Math.max(0, activeItem.shares + (shareDelta[activeItem.id] || 0)) : 0;
  const isFollowing = activeItem ? !!following[activeItem.id] : false;

  const dockPad = Math.max(insets.bottom + 8, 14);
  const chatMax = Math.round(ph * (kbVisible ? 0.38 : 0.33));
  const showCard = !!pinned && !kbVisible;
  const typing = kbVisible;
  const railBottom = dockPad + kbOffset + COMPOSER_H + 10 + (showCard ? CARD_H + 10 : 0);
  const topPad = Math.max(insets.top + 6, 14);

  return (
    <View ref={rootRef} style={styles.root} onLayout={onRootLayout}>
      <View style={[styles.pagerBox, { height: ph }]}>
        <FlatList
          ref={listRef}
          data={items}
          extraData={activeId}
          keyExtractor={(x) => x.id}
          renderItem={renderItem}
          // À l'écran du vendeur : pas de glissement vers un autre live (l'intervention serait coupée).
          scrollEnabled={!intervening}
          pagingEnabled
          snapToInterval={ph}
          snapToAlignment="start"
          decelerationRate="fast"
          disableIntervalMomentum
          showsVerticalScrollIndicator={false}
          getItemLayout={getItemLayout}
          onScroll={onScroll}
          scrollEventThrottle={16}
          onScrollBeginDrag={onScrollBeginDrag}
          onScrollEndDrag={onScrollEndDrag}
          onMomentumScrollBegin={onMomentumBegin}
          onMomentumScrollEnd={onMomentumEnd}
          keyboardShouldPersistTaps="handled"
          removeClippedSubviews={false}
          windowSize={3}
          initialNumToRender={2}
          maxToRenderPerBatch={2}
          bounces={false}
          overScrollMode="never"
        />
      </View>

      {!items.length ? (
        feedReady ? (
          <View style={styles.emptyState}>
            <View style={styles.emptyIconWrap}><Ionicons name="radio-outline" size={40} color={ACCENT} /></View>
            <Text style={styles.emptyTitle}>Aucun live pour le moment</Text>
            <Text style={styles.emptySubtitle}>Dès qu'un vendeur passe en direct, il apparaît ici automatiquement.</Text>
            <Pressable accessibilityRole="button" onPress={onBack} style={styles.emptyBtn}>
              <Ionicons name="arrow-back" size={16} color="#FFFFFF" />
              <Text style={styles.emptyBtnText}>Retour</Text>
            </Pressable>
          </View>
        ) : (
          <View style={styles.emptyState}>
            <View style={styles.skeletonBar} />
            <View style={[styles.skeletonBar, { width: 120, opacity: 0.6 }]} />
          </View>
        )
      ) : null}

      {/* Une seule couche d'interface : elle ne bouge pas quand on tape, elle s'efface pendant le défilement. */}
      {activeItem ? (
        <Animated.View style={[StyleSheet.absoluteFill, { opacity: overlayOpacity }]} pointerEvents="box-none">
          <View style={[styles.topHeader, { top: topPad }]} pointerEvents="box-none">
            <View style={styles.sellerCapsule}>
              <Pressable
                accessibilityRole="button"
                accessibilityLabel="Voir la boutique"
                disabled={!activeItem.boutiqueId || !onOpenBoutique}
                onPress={() => activeItem.boutiqueId && guardedLeave(() => onOpenBoutique?.({ id: String(activeItem.boutiqueId), name: activeItem.boutiqueName || activeItem.title }))}
                style={styles.avatar}
              >
                {activeItem.logoUrl
                  ? <Image source={{ uri: activeItem.logoUrl }} style={StyleSheet.absoluteFill} resizeMode="cover" />
                  : <Text style={styles.avatarText}>{(activeItem.boutiqueName || activeItem.title).replace("@", "").charAt(0).toUpperCase()}</Text>}
              </Pressable>
              <View style={styles.sellerCol}>
                <Text numberOfLines={1} style={styles.sellerName}>{activeItem.boutiqueName || activeItem.title}</Text>
                <Text numberOfLines={1} style={styles.sellerSub}>{activeItem.boutiqueName ? activeItem.title : activeItem.category}</Text>
              </View>
              <Pressable accessibilityRole="button" onPress={followSeller} style={[styles.followBtn, isFollowing && styles.followBtnOn]}>
                <Text style={styles.followText}>{isFollowing ? "Suivi" : "Suivre"}</Text>
              </Pressable>
            </View>
            <View style={styles.viewersPill}>
              <Ionicons name="eye-outline" size={12} color="#FFFFFF" />
              <Text style={styles.viewersText}>{formatCount(activeItem.viewers)}</Text>
            </View>
            <Pressable accessibilityRole="button" accessibilityLabel="Quitter le live" onPress={() => guardedLeave(() => onBack?.())} style={styles.closeBtn}>
              <Ionicons name="close" size={18} color="#FFFFFF" />
            </Pressable>
          </View>

          <View style={[styles.liveRow, { top: topPad + 42 }]} pointerEvents="box-none">
            <View style={styles.livePill}><View style={styles.liveDot} /><Text style={styles.livePillText}>LIVE</Text></View>
            {activeItem.ambassador.enabled && !guestLive ? (
              <Pressable accessibilityRole="button" onPress={() => void openAmbassador()} style={styles.ambPill}>
                <Ionicons name="gift-outline" size={12} color="#FFFFFF" />
                <Text style={styles.ambPillText}>{`Partagez · -${activeItem.ambassador.discount.toLocaleString("fr-FR")} % pour vos proches`}</Text>
              </Pressable>
            ) : null}
            {guestLive ? (
              <View style={styles.guestPill}>
                <View style={styles.liveDot} />
                <Text style={styles.guestPillText}>Vous êtes à l'écran</Text>
              </View>
            ) : guestStatus === "pending" || guestStatus === "waiting" ? (
              <View style={styles.guestPill}>
                <Ionicons name="hourglass-outline" size={12} color="#FFFFFF" />
                <Text style={styles.guestPillText}>{guestStatus === "waiting" ? "En attente du vendeur" : "Demande envoyée"}</Text>
              </View>
            ) : null}
          </View>

          {guestLive ? (
            <View style={[styles.guestControls, { top: topPad + 72 }]}>
              <Pressable
                accessibilityRole="button"
                accessibilityLabel={camOn ? "Couper ma caméra" : "Activer ma caméra"}
                onPress={() => (allowed.cam ? setGuestCam((v) => !v) : showToast("Le vendeur a coupé votre caméra"))}
                style={[styles.guestCtl, (!camOn) && styles.guestCtlOff]}
              >
                <Ionicons name={!allowed.cam ? "lock-closed" : camOn ? "videocam" : "videocam-off"} size={17} color="#FFFFFF" />
              </Pressable>
              <Pressable
                accessibilityRole="button"
                accessibilityLabel={micOn ? "Couper mon micro" : "Activer mon micro"}
                onPress={() => (allowed.mic ? setGuestMic((v) => !v) : showToast("Le vendeur a coupé votre micro"))}
                style={[styles.guestCtl, (!micOn) && styles.guestCtlOff]}
              >
                <Ionicons name={!allowed.mic ? "lock-closed" : micOn ? "mic" : "mic-off"} size={17} color="#FFFFFF" />
              </Pressable>
              <Pressable accessibilityRole="button" accessibilityLabel="Changer de caméra" onPress={() => setGuestFacing((v) => (v === "front" ? "back" : "front"))} style={styles.guestCtl}>
                <Ionicons name="camera-reverse-outline" size={17} color="#FFFFFF" />
              </Pressable>
              <Pressable accessibilityRole="button" accessibilityLabel="Arrêter mon intervention" onPress={() => void stopIntervention()} style={[styles.guestCtl, styles.guestCtlStop]}>
                <Ionicons name="close" size={17} color="#FFFFFF" />
              </Pressable>
            </View>
          ) : null}

          {featuredAlert ? (
            <View style={[styles.featuredAlert, { top: topPad + 72 }]} pointerEvents="none">
              <Ionicons name="bag-handle" size={16} color="#FDBA9B" />
              <Text numberOfLines={1} style={styles.featuredAlertText}>{`Nouveau produit : ${featuredAlert}`}</Text>
            </View>
          ) : null}

          <View style={StyleSheet.absoluteFill} pointerEvents="none">
            {tapHearts.map((h, __k) => (
              <TapHeart key={`${h.id}-${__k}`} x={h.x} y={h.y} tilt={h.tilt} color={h.color} onDone={() => setTapHearts((prev) => prev.filter((x) => x.id !== h.id))} />
            ))}
          </View>

          {typing ? <Pressable accessibilityLabel="Fermer le clavier" onPress={Keyboard.dismiss} style={styles.typingShade} /> : null}

          {!kbVisible ? (
            <View style={[styles.rail, { bottom: railBottom }]} pointerEvents="box-none">
              <View style={styles.reactionLayer} pointerEvents="none">
                {bursts.map((b, i) => (
                  <FloatingReaction
                    key={`${b.id}-${i}`}
                    icon={b.icon}
                    color={b.color}
                    emoji={b.emoji}
                    drift={(i % 2 === 0 ? 1 : -1) * (8 + (i % 3) * 6)}
                    onDone={() => setBursts((prev) => prev.filter((x) => x.id !== b.id))}
                  />
                ))}
              </View>
              <RailButton icon={liked ? "heart" : "heart-outline"} color={liked ? ACCENT : "#FFFFFF"} label={formatCount(likes)} onPress={toggleLike} />
              <RailButton icon="bag-handle-outline" label={activeItem.products.length > 0 ? String(activeItem.products.length) : "Produits"} onPress={() => setProductsSheetOpen(true)} />
              <RailButton icon="cart" tone="accent" label="Panier" badge={cartCount > 0 ? (cartCount > 99 ? "99+" : String(cartCount)) : undefined} onPress={() => { Keyboard.dismiss(); setCartOpen(true); }} />
              <RailButton
                icon={activeItem.ambassador.enabled ? "gift-outline" : "arrow-redo-outline"}
                tone={activeItem.ambassador.enabled ? "accent" : undefined}
                label={activeItem.ambassador.enabled ? "Gagner" : shares > 0 ? formatCount(shares) : "Partager"}
                onPress={() => void openAmbassador()}
              />
              <RailButton icon="ellipsis-horizontal" onPress={openMore} />
            </View>
          ) : null}

          {toast ? (
            <View style={[styles.toast, { bottom: railBottom + 6, right: kbVisible ? 12 : RAIL_W + 12 }]} pointerEvents="none">
              <Ionicons name={/stock|impossible|connect|refus|plus disponible/i.test(toast.text) ? "alert-circle" : "checkmark-circle"} size={18} color="#FFFFFF" />
              <Text numberOfLines={2} style={styles.toastText}>{toast.text}</Text>
            </View>
          ) : null}

          <View style={[styles.dock, { paddingBottom: dockPad + kbOffset }]} pointerEvents="box-none">
            {activeItem.pinnedComment && !chatHidden && !typing ? (
              <View style={[styles.pinnedComment, { marginRight: kbVisible ? 0 : RAIL_W }]}>
                <Ionicons name="pin" size={13} color="#FDBA9B" />
                <Text numberOfLines={2} style={styles.pinnedCommentText}>
                  <Text style={styles.pinnedCommentUser}>{activeItem.pinnedComment.user}</Text>
                  {`  ${activeItem.pinnedComment.message}`}
                </Text>
              </View>
            ) : null}
            {!chatHidden && !typing ? (
              <LiveChatPanel
                style={{ marginRight: kbVisible ? 0 : RAIL_W }}
                messages={messages}
                maxHeight={chatMax}
                emptyText={sessionId ? "Soyez le premier à écrire un message" : undefined}
                onLongPressMessage={onLongPressMessage}
                onReachTop={loadOlderMessages}
              />
            ) : null}
            {showCard && pinned ? (
              <LivePinnedCard
                style={{ height: CARD_H }}
                title={pinned.title}
                price={fmt(pinned.price, pinned.currency)}
                oldPrice={pinned.oldPrice ? fmt(pinned.oldPrice, pinned.currency) : undefined}
                image={pinned.image}
                stock={pinned.stock}
                soldOut={pinned.stock <= 0}
                discount={pinned.oldPrice && pinned.oldPrice > pinned.price ? Math.round((1 - pinned.price / pinned.oldPrice) * 100) : 0}
                variantsCount={pinned.variants.length}
                onView={() => openProduct(activeItem, pinned)}
                onAdd={() => quickAdd(activeItem, pinned)}
                onBuy={() => quickBuy(activeItem, pinned)}
              />
            ) : null}
            <LiveCommentLauncher
              disabled={!activeItem.allowComments && activeItem.myRole === "viewer"}
              placeholder={!sessionId ? "Connectez-vous pour commenter" : !activeItem.allowComments && activeItem.myRole === "viewer" ? "Les commentaires sont désactivés" : "Ajouter un commentaire…"}
              onOpen={() => { if (!sessionId) { showToast("Connectez-vous pour commenter"); onLogin?.(); return; } setCommentOpen(true); }}
              right={
                <View style={{ flexDirection: "row", alignItems: "center", gap: 6 }}>
                  {activeItem.myRole === "animator" ? (
                    <Pressable accessibilityRole="button" accessibilityLabel="Studio animateur" onPress={() => setAnimatorOpen(true)} hitSlop={8} style={[styles.composerLike, styles.modBtn]}>
                      <Ionicons name="mic" size={18} color="#FFFFFF" />
                    </Pressable>
                  ) : null}
                  {activeItem.myRole === "moderator" ? (
                    <Pressable accessibilityRole="button" accessibilityLabel="Modération" onPress={() => setModOpen(true)} hitSlop={8} style={[styles.composerLike, styles.modBtn]}>
                      <Ionicons name="shield-checkmark" size={18} color="#FFFFFF" />
                    </Pressable>
                  ) : null}
                  <Pressable accessibilityRole="button" accessibilityLabel="J'aime" onPress={toggleLike} hitSlop={8} style={styles.composerLike}>
                    <Ionicons name={liked ? "heart" : "heart-outline"} size={20} color={liked ? "#FF3B5C" : "#FFFFFF"} />
                  </Pressable>
                </View>
              }
            />
          </View>
        </Animated.View>
      ) : null}

      <LiveCommentModal visible={commentOpen} initialText={commentPrefill} onClose={() => { setCommentOpen(false); setCommentPrefill(undefined); }} onSend={sendMessage} />
      {activeItem && activeItem.myRole === "animator" ? (
        <AnimatorStudio
          visible={animatorOpen}
          liveId={activeItem.liveId}
          sessionId={sessionId}
          firstTime={animatorFirst}
          onClose={() => { setAnimatorOpen(false); setAnimatorFirst(false); }}
          onToast={(t) => showToast(t)}
          onReply={(prefill) => { setAnimatorOpen(false); setCommentPrefill(prefill); setCommentOpen(true); }}
          onOpenModeration={() => { setAnimatorOpen(false); setModOpen(true); }}
        />
      ) : null}
      {activeItem && activeItem.myRole !== "viewer" ? (
        <ModeratorPanel
          visible={modOpen}
          liveId={activeItem.liveId}
          sessionId={sessionId}
          onClose={() => setModOpen(false)}
          onToast={(t) => showToast(t)}
          onChanged={(comments) => { if (comments) setChatByLive((prev) => ({ ...prev, [activeItem.id]: comments.map(liveCommentToChat) })); }}
        />
      ) : null}

      {/* Programme ambassadeur : code personnel, réduction pour les proches, commission pour moi */}
      <Modal hardwareAccelerated visible={ambassadorOpen} transparent animationType="slide" onRequestClose={() => setAmbassadorOpen(false)}>
        <View style={styles.sheetBackdrop}>
          <Pressable style={StyleSheet.absoluteFill} onPress={() => setAmbassadorOpen(false)} />
          <View style={[styles.sheet, { paddingBottom: Math.max(insets.bottom + 12, 20) }]}>
            <View style={styles.sheetHandle} />
            {toast ? (
              <View style={styles.sheetToast}>
                <Ionicons name={/stock|impossible|connect|refus|plus disponible|trouvé|activez|erreur/i.test(toast.text) ? "alert-circle" : "checkmark-circle"} size={16} color="#FFFFFF" />
                <Text style={styles.sheetToastText} numberOfLines={2}>{toast.text}</Text>
              </View>
            ) : null}
            <View style={styles.sheetHead}>
              <View style={{ flex: 1 }}>
                <Text style={styles.sheetTitle}>Partagez et gagnez</Text>
                <Text style={styles.ambSub} numberOfLines={2}>{activeItem ? `Programme ambassadeur de ${activeItem.boutiqueName || activeItem.title}` : ""}</Text>
              </View>
              <Pressable accessibilityRole="button" accessibilityLabel="Fermer" onPress={() => setAmbassadorOpen(false)} style={styles.sheetClose}>
                <Ionicons name="close" size={16} color="#FFFFFF" />
              </Pressable>
            </View>
            {ambassadorLoading || !ambassador ? (
              <View style={{ paddingVertical: 28, alignItems: "center" }}><Text style={styles.ambSub}>Préparation de votre code…</Text></View>
            ) : (
              <>
                <View style={styles.ambCodeBox}>
                  <Text style={styles.ambCodeLabel}>VOTRE CODE</Text>
                  <Text selectable style={styles.ambCode}>{ambassador.code}</Text>
                  <Text style={styles.ambSub}>{ambassador.expires_at ? `Valable jusqu'au ${new Date(ambassador.expires_at.replace(" ", "T")).toLocaleDateString("fr-FR")}` : ""}</Text>
                </View>
                <View style={styles.ambRow}>
                  <View style={styles.ambStat}>
                    <Text style={styles.ambStatValue}>{`-${Number(ambassador.discount_percent ?? 0).toLocaleString("fr-FR")} %`}</Text>
                    <Text style={styles.ambStatLabel}>pour vos proches</Text>
                  </View>
                  <View style={styles.ambStat}>
                    <Text style={styles.ambStatValue}>{`${Number(ambassador.commission_percent ?? 0).toLocaleString("fr-FR")} %`}</Text>
                    <Text style={styles.ambStatLabel}>pour vous sur leurs achats</Text>
                  </View>
                  <View style={styles.ambStat}>
                    <Text style={styles.ambStatValue}>{String(ambassador.uses ?? 0)}</Text>
                    <Text style={styles.ambStatLabel}>{(ambassador.uses ?? 0) > 1 ? "utilisations" : "utilisation"}</Text>
                  </View>
                </View>
                {(ambassador.earned ?? []).length > 0 ? (
                  <Text style={styles.ambEarned}>{`Gagné : ${(ambassador.earned ?? []).map((e) => fmt(e.amount, toCurrency(e.currency))).join(" · ")} (versé après livraison)`}</Text>
                ) : (
                  <Text style={styles.ambSub}>La commission arrive dans votre portefeuille Nourú après la livraison de la commande.</Text>
                )}
                <Pressable accessibilityRole="button" onPress={() => void shareAmbassadorCode()} style={styles.ambShare}>
                  <Ionicons name="share-social-outline" size={17} color="#FFFFFF" />
                  <Text style={styles.ambShareText}>Partager mon code</Text>
                </Pressable>
              </>
            )}
          </View>
        </View>
      </Modal>

      {/* Produits du live */}
      <Modal hardwareAccelerated visible={productsSheetOpen} transparent animationType="slide" onRequestClose={() => setProductsSheetOpen(false)}>
        <View style={styles.sheetBackdrop}>
          <Pressable style={StyleSheet.absoluteFill} onPress={() => setProductsSheetOpen(false)} />
          <View style={[styles.sheet, { paddingBottom: Math.max(insets.bottom + 12, 20), maxHeight: Math.round(ph * 0.82), minHeight: Math.round(ph * 0.6) }]}>
            <View style={styles.sheetHandle} />
            {toast ? (
              <View style={styles.sheetToast}>
                <Ionicons name={/stock|impossible|connect|refus|plus disponible|trouvé|activez|erreur/i.test(toast.text) ? "alert-circle" : "checkmark-circle"} size={16} color="#FFFFFF" />
                <Text style={styles.sheetToastText} numberOfLines={2}>{toast.text}</Text>
              </View>
            ) : null}
            <View style={styles.sheetHead}>
              <View style={{ flex: 1 }}>
                <Text style={styles.sheetTitle}>Produits du live</Text>
                <Text style={styles.sheetSub}>{`${(activeItem?.products ?? []).filter((p) => !isHidden(p.id)).length} article(s) · prix du live`}</Text>
              </View>
              <Pressable accessibilityRole="button" accessibilityLabel="Fermer" onPress={() => setProductsSheetOpen(false)} style={styles.sheetClose}>
                <Ionicons name="close" size={16} color="#FFFFFF" />
              </Pressable>
            </View>
            <ScrollView showsVerticalScrollIndicator={false} contentContainerStyle={{ gap: 8 }}>
              {(activeItem?.products ?? []).filter((p) => !isHidden(p.id)).map((p, index) => {
                const soldOut = p.stock <= 0;
                const discount = p.oldPrice && p.oldPrice > p.price ? Math.round((1 - p.price / p.oldPrice) * 100) : 0;
                const choice = p.variants.length > 1;
                return (
                  <Pressable key={`${p.id}-${index}`} accessibilityRole="button" onPress={() => activeItem && openProduct(activeItem, p)} style={[styles.prodRow, p.isPinned && styles.prodRowPinned, soldOut && { opacity: 0.55 }]}>
                    <View style={styles.prodThumb}>
                      {p.image ? <Image source={{ uri: p.image }} style={StyleSheet.absoluteFill} resizeMode="cover" /> : <Ionicons name="image-outline" size={18} color="rgba(255,255,255,0.5)" />}
                      <View style={styles.prodIndex}><Text style={styles.prodIndexText}>{index + 1}</Text></View>
                    </View>
                    <View style={{ flex: 1, minWidth: 0, gap: 2 }}>
                      {p.isPinned ? <View style={styles.nowTag}><View style={styles.nowDot} /><Text style={styles.nowTagText}>PRÉSENTÉ</Text></View> : null}
                      <Text numberOfLines={2} style={styles.prodTitle}>{p.title}</Text>
                      <View style={styles.sheetPriceRow}>
                        <Text style={styles.prodPrice}>{fmt(p.price, p.currency)}</Text>
                        {p.oldPrice ? <Text style={styles.sheetOld}>{fmt(p.oldPrice, p.currency)}</Text> : null}
                        {discount > 0 ? <Text style={styles.prodDiscount}>{`-${discount} %`}</Text> : null}
                      </View>
                      {p.couponCode ? <View style={styles.couponMini}><Ionicons name="ticket" size={10} color="#FDBA9B" /><Text style={styles.couponMiniText} numberOfLines={1}>{`${p.couponLabel || ""} · ${p.couponCode}`}</Text></View> : null}
                      <StockLine stock={p.stock} variants={choice ? p.variants.length : 0} />
                    </View>
                    <Pressable accessibilityRole="button" accessibilityLabel={choice ? "Choisir" : "Ajouter au panier"} disabled={soldOut} onPress={() => activeItem && quickAdd(activeItem, p)} hitSlop={6} style={styles.prodAdd}>
                      <Ionicons name={choice ? "options-outline" : "add"} size={17} color="#FFFFFF" />
                    </Pressable>
                  </Pressable>
                );
              })}
              {(activeItem?.products ?? []).filter((p) => !isHidden(p.id)).length === 0 ? (
                <Text style={styles.sheetEmpty}>Le vendeur n'a pas encore ajouté de produit à ce live.</Text>
              ) : null}
            </ScrollView>
          </View>
        </View>
      </Modal>

      {/* Détail d'un produit : couleur, taille, quantité, puis ajout ou achat (prix et stock du live) */}
      <Modal hardwareAccelerated visible={!!selectedProduct} transparent animationType="slide" onRequestClose={() => setSelected(null)}>
        <View style={styles.sheetBackdrop}>
          <Pressable style={StyleSheet.absoluteFill} onPress={() => setSelected(null)} />
          <View style={[styles.sheet, { paddingBottom: Math.max(insets.bottom + 14, 22) }]}>
            <View style={styles.sheetHandle} />
            {toast ? (
              <View style={styles.sheetToast}>
                <Ionicons name={/stock|impossible|connect|refus|plus disponible|trouvé|activez|erreur/i.test(toast.text) ? "alert-circle" : "checkmark-circle"} size={16} color="#FFFFFF" />
                <Text style={styles.sheetToastText} numberOfLines={2}>{toast.text}</Text>
              </View>
            ) : null}
            {selectedProduct && selectedItem ? (
              <>
                <View style={styles.detailTop}>
                  <View style={styles.detailImage}>
                    {selectedProduct.image ? <Image source={{ uri: selectedProduct.image }} style={StyleSheet.absoluteFill} resizeMode="cover" /> : <Ionicons name="image-outline" size={24} color="rgba(255,255,255,0.5)" />}
                  </View>
                  <View style={{ flex: 1, gap: 3 }}>
                    <Text numberOfLines={2} style={styles.detailTitle}>{selectedProduct.title}</Text>
                    <View style={styles.sheetPriceRow}>
                      <Text style={styles.detailPrice}>{fmt(selectedPrice, selectedProduct.currency)}</Text>
                      {selectedProduct.oldPrice ? <Text style={styles.sheetOld}>{fmt(selectedProduct.oldPrice, selectedProduct.currency)}</Text> : null}
                    </View>
                    <StockLine stock={selectedStock} variants={0} exact={!!selectedVariant || selectedProduct.variants.length === 0} />
                    {selectedProduct.couponCode ? (
                      <View style={styles.couponChip}><Ionicons name="ticket-outline" size={12} color="#FDBA9B" /><Text selectable style={styles.couponText}>{`${selectedProduct.couponLabel || ""} avec le code ${selectedProduct.couponCode}${selectedProduct.couponPrice != null ? ` → ${fmt(selectedProduct.couponPrice, selectedProduct.currency)}` : ""} · à saisir dans le panier`}</Text></View>
                    ) : null}
                  </View>
                  <Pressable accessibilityRole="button" accessibilityLabel="Fermer" onPress={() => setSelected(null)} style={styles.sheetClose}>
                    <Ionicons name="close" size={16} color="#FFFFFF" />
                  </Pressable>
                </View>

                {variantColors.length > 1 ? (
                  <View style={{ gap: 7 }}>
                    <Text style={styles.variantTitle}>{`Couleur${pick.color ? ` · ${pick.color}` : ""}`}</Text>
                    <View style={styles.optionWrap}>
                      {variantColors.map((c) => {
                        const inStock = selectedProduct.variants.some((v) => v.color_name === c && variantStock(v) > 0);
                        const on = pick.color === c;
                        const code = selectedProduct.variants.find((v) => v.color_name === c)?.color_code;
                        return (
                          <Pressable key={c} accessibilityRole="button" accessibilityState={{ selected: on, disabled: !inStock }} disabled={!inStock}
                            onPress={() => setPick((p) => ({ ...p, color: c, size: selectedProduct.variants.some((v) => v.color_name === c && v.size_name === p.size && variantStock(v) > 0) ? p.size : "", qty: 1 }))}
                            style={[styles.optionChip, on && styles.optionChipOn, !inStock && styles.optionChipOff]}>
                            {code ? <View style={[styles.colorDot, { backgroundColor: code }]} /> : null}
                            <Text style={[styles.optionText, on && styles.optionTextOn, !inStock && styles.optionTextOff]}>{c}</Text>
                          </Pressable>
                        );
                      })}
                    </View>
                  </View>
                ) : null}

                {variantSizes.length > 1 ? (
                  <View style={{ gap: 7 }}>
                    <Text style={styles.variantTitle}>{`Taille${pick.size ? ` · ${pick.size}` : ""}`}</Text>
                    <View style={styles.optionWrap}>
                      {variantSizes.map((z) => {
                        const match = selectedProduct.variants.filter((v) => v.size_name === z && (!pick.color || variantColors.length <= 1 || v.color_name === pick.color));
                        const stock = match.reduce((n, v) => n + variantStock(v), 0);
                        const on = pick.size === z;
                        return (
                          <Pressable key={z} accessibilityRole="button" accessibilityState={{ selected: on, disabled: stock <= 0 }} disabled={stock <= 0}
                            onPress={() => setPick((p) => ({ ...p, size: z, qty: 1 }))}
                            style={[styles.optionChip, styles.sizeChip, on && styles.optionChipOn, stock <= 0 && styles.optionChipOff]}>
                            <Text style={[styles.optionText, on && styles.optionTextOn, stock <= 0 && styles.optionTextOff]}>{z}</Text>
                          </Pressable>
                        );
                      })}
                    </View>
                  </View>
                ) : null}

                <View style={styles.qtyRow}>
                  <Text style={styles.variantTitle}>Quantité</Text>
                  <View style={styles.qtyBox}>
                    <Pressable accessibilityRole="button" accessibilityLabel="Moins" disabled={pick.qty <= 1} onPress={() => setPick((p) => ({ ...p, qty: Math.max(1, p.qty - 1) }))} style={[styles.qtyBtn, pick.qty <= 1 && { opacity: 0.35 }]}>
                      <Ionicons name="remove" size={16} color="#FFFFFF" />
                    </Pressable>
                    <Text style={styles.qtyValue}>{pick.qty}</Text>
                    <Pressable accessibilityRole="button" accessibilityLabel="Plus" disabled={needsChoice || pick.qty >= maxQty} onPress={() => setPick((p) => ({ ...p, qty: Math.min(maxQty, p.qty + 1) }))} style={[styles.qtyBtn, (needsChoice || pick.qty >= maxQty) && { opacity: 0.35 }]}>
                      <Ionicons name="add" size={16} color="#FFFFFF" />
                    </Pressable>
                  </View>
                </View>

                <View style={styles.detailActions}>
                  <Pressable
                    accessibilityRole="button"
                    disabled={needsChoice || selectedStock <= 0}
                    onPress={async () => { const ok = await addProductToCart(selectedItem, selectedProduct, selectedVariant, pick.qty); if (ok) setSelected(null); }}
                    style={[styles.detailSecondary, (needsChoice || selectedStock <= 0) && { opacity: 0.45 }]}
                  >
                    <Ionicons name="cart-outline" size={17} color="#FFFFFF" />
                    <Text style={styles.detailBtnText}>Ajouter</Text>
                  </Pressable>
                  <Pressable
                    accessibilityRole="button"
                    disabled={needsChoice || selectedStock <= 0 || buying}
                    onPress={() => void buyNow(selectedItem, selectedProduct, selectedVariant, pick.qty)}
                    style={[styles.detailPrimary, (needsChoice || selectedStock <= 0 || buying) && { opacity: 0.5 }]}
                  >
                    <Text style={styles.detailBtnText}>{needsChoice ? missingLabel : selectedStock <= 0 ? "Épuisé" : buying ? "Un instant…" : `Acheter · ${fmt(selectedPrice * pick.qty, selectedProduct.currency)}`}</Text>
                  </Pressable>
                </View>
              </>
            ) : null}
          </View>
        </View>
      </Modal>

      {/* Plus d'options : chaque action dit à quoi elle sert */}
      <Modal hardwareAccelerated visible={moreOpen} transparent animationType="slide" onRequestClose={() => setMoreOpen(false)}>
        <View style={styles.sheetBackdrop}>
          <Pressable style={StyleSheet.absoluteFill} onPress={() => setMoreOpen(false)} />
          <View style={[styles.sheet, { paddingBottom: Math.max(insets.bottom + 12, 20) }]}>
            <View style={styles.sheetHandle} />
            {toast ? (
              <View style={styles.sheetToast}>
                <Ionicons name={/stock|impossible|connect|refus|plus disponible|trouvé|activez|erreur/i.test(toast.text) ? "alert-circle" : "checkmark-circle"} size={16} color="#FFFFFF" />
                <Text style={styles.sheetToastText} numberOfLines={2}>{toast.text}</Text>
              </View>
            ) : null}
            <Text style={styles.sheetTitle}>Plus d'options</Text>
            {(() => {
              const status = activeItem ? intervention[activeItem.id] || "idle" : "idle";
              const rows: Array<{ key: string; icon: keyof typeof Ionicons.glyphMap; title: string; sub: string; danger?: boolean; run: () => void }> = [
                status === "accepted"
                  ? { key: "guest", icon: "videocam-off-outline", title: "Arrêter mon intervention", sub: "Vous quittez l'écran du vendeur.", danger: true, run: () => void stopIntervention() }
                  : status === "pending" || status === "waiting"
                    ? { key: "guest", icon: "close-circle-outline", title: "Annuler ma demande", sub: "Le vendeur ne vous verra plus dans sa liste.", run: () => void stopIntervention() }
                    : { key: "guest", icon: "videocam-outline", title: "Passer à l'écran avec le vendeur", sub: "Posez votre question en vidéo. Le vendeur accepte ou non.", run: () => void askIntervention() },
                ...(activeItem?.ambassador.enabled ? [{ key: "amb", icon: "gift-outline" as const, title: "Partager et gagner", sub: `Vos proches ont -${activeItem.ambassador.discount} %, vous touchez ${activeItem.ambassador.commission} % de leurs achats.`, run: () => void openAmbassador() }] : []),
                ...(activeItem?.recordReplay ? [{ key: "clip", icon: "bookmark-outline" as const, title: "Garder ce moment", sub: "Repère les 30 dernières secondes pour les retrouver dans la rediffusion du live.", run: () => void createClip() }] : []),
                { key: "react", icon: "sparkles-outline", title: "Envoyer une réaction", sub: "Une animation visible par le vendeur et les spectateurs.", run: sendSticker },
                { key: "chat", icon: chatHidden ? "chatbubbles-outline" : "eye-off-outline", title: chatHidden ? "Afficher le chat" : "Masquer le chat", sub: chatHidden ? "Revoir les messages des spectateurs." : "Regarder la vidéo sans les messages.", run: () => setChatHidden((v) => !v) },
                { key: "shop", icon: "storefront-outline", title: "Voir la boutique", sub: "Tous les produits et avis de la boutique.", run: () => { if (activeItem?.boutiqueId) guardedLeave(() => onOpenBoutique?.({ id: String(activeItem.boutiqueId), name: activeItem.boutiqueName || activeItem.title })); } },
              ];
              return rows.map((r) => (
                <Pressable key={r.key} accessibilityRole="button" onPress={() => { setMoreOpen(false); setTimeout(r.run, 220); }} style={styles.moreRow}>
                  <View style={[styles.moreIcon, r.danger && { backgroundColor: "rgba(185,28,28,0.85)" }]}><Ionicons name={r.icon} size={17} color="#FFFFFF" /></View>
                  <View style={{ flex: 1, minWidth: 0 }}>
                    <Text style={styles.moreTitle}>{r.title}</Text>
                    <Text style={styles.moreSub} numberOfLines={2}>{r.sub}</Text>
                  </View>
                  <Ionicons name="chevron-forward" size={15} color="rgba(255,255,255,0.35)" />
                </Pressable>
              ));
            })()}
          </View>
        </View>
      </Modal>

      {/* Panier de l'application : le même paiement que partout, sans quitter le live */}
      <Modal hardwareAccelerated visible={cartOpen} animationType="slide" statusBarTranslucent navigationBarTranslucent onRequestClose={() => setCartOpen(false)}>
        <View style={{ flex: 1, backgroundColor: "#0E0E10", paddingTop: insets.top, paddingBottom: insets.bottom }}>
          <CartScreen
            cartCount={cartCount}
            onClearCart={onClearCart}
            onBack={() => setCartOpen(false)}
            onLogin={() => { setCartOpen(false); onLogin?.(); }}
          />
        </View>
      </Modal>

      {endedLive ? (
        <View style={[styles.endedOverlay, { paddingTop: insets.top + 12, paddingBottom: insets.bottom + 12 }]}>
          <ScrollView style={{ alignSelf: "stretch" }} contentContainerStyle={styles.endedScroll} showsVerticalScrollIndicator={false}>
          <View style={styles.endedCard}>
            <View style={styles.endedLogo}>
              {endedLive.logoUrl ? <Image source={{ uri: endedLive.logoUrl }} style={StyleSheet.absoluteFill} resizeMode="cover" /> : <Text style={styles.endedInitial}>{(endedLive.boutiqueName || endedLive.title).replace("@", "").charAt(0).toUpperCase()}</Text>}
              <View style={styles.endedBadge}><Text style={styles.endedBadgeText}>FIN</Text></View>
            </View>
            <Text style={styles.endedTitle}>Le live est terminé</Text>
            <Text style={styles.endedText} numberOfLines={2}>{`${endedLive.boutiqueName ? `${endedLive.boutiqueName} · ` : ""}« ${endedLive.title} »`}</Text>
            <Text style={styles.endedHint}>Les produits présentés restent disponibles dans la boutique.</Text>

            {items.length > 0 ? (
              <View style={styles.endedNext}>
                <Text style={styles.endedNextTitle}>EN DIRECT MAINTENANT</Text>
                {items.slice(0, 3).map((l, __k) => (
                  <Pressable key={`${l.id}-${__k}`} accessibilityRole="button" onPress={() => {
                    setEndedLive(null);
                    const idx = items.findIndex((x) => x.id === l.id);
                    setActiveId(l.id);
                    requestAnimationFrame(() => listRef.current?.scrollToOffset({ offset: Math.max(0, idx) * pageHeightRef.current, animated: false }));
                  }} style={styles.endedNextRow}>
                    <View style={styles.endedNextLogo}>
                      {l.logoUrl ? <Image source={{ uri: l.logoUrl }} style={StyleSheet.absoluteFill} resizeMode="cover" /> : l.coverUrl ? <Image source={{ uri: l.coverUrl }} style={StyleSheet.absoluteFill} resizeMode="cover" /> : <Text style={styles.endedNextInitial}>{(l.boutiqueName || l.title).replace("@", "").charAt(0).toUpperCase()}</Text>}
                    </View>
                    <View style={{ flex: 1, minWidth: 0 }}>
                      <Text style={styles.endedNextName} numberOfLines={1}>{l.boutiqueName || l.title}</Text>
                      <Text style={styles.endedNextMeta} numberOfLines={1}>{`${l.title} · ${formatCount(l.viewers)} spectateur${l.viewers > 1 ? "s" : ""}`}</Text>
                    </View>
                    <View style={styles.endedLivePill}><View style={styles.liveDot} /><Text style={styles.livePillText}>LIVE</Text></View>
                  </Pressable>
                ))}
              </View>
            ) : null}

            <View style={styles.endedActions}>
              {endedLive.boutiqueId && onOpenBoutique ? (
                <Pressable accessibilityRole="button" onPress={() => { const e = endedLive; setEndedLive(null); onOpenBoutique({ id: String(e.boutiqueId), name: e.boutiqueName || e.title }); }} style={styles.endedPrimary}>
                  <Ionicons name="storefront-outline" size={16} color="#FFFFFF" />
                  <Text style={styles.endedPrimaryText}>Voir la boutique</Text>
                </Pressable>
              ) : null}
              <Pressable accessibilityRole="button" onPress={() => { setEndedLive(null); if (!items.length) onBack?.(); }} style={styles.endedSecondary}>
                <Text style={styles.endedSecondaryText}>{items.length > 0 ? "Fermer" : "Continuer mes achats"}</Text>
              </Pressable>
            </View>
          </View>
          </ScrollView>
        </View>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, backgroundColor: INK, overflow: "hidden" },
  pagerBox: { position: "absolute", top: 0, left: 0, right: 0 },
  page: { backgroundColor: INK, overflow: "hidden" },
  posterShade: { ...StyleSheet.absoluteFillObject, backgroundColor: "rgba(10,10,10,0.55)" },
  posterMark: { ...StyleSheet.absoluteFillObject, alignItems: "center", justifyContent: "center" },
  posterInitial: { color: "rgba(255,255,255,0.14)", fontSize: 120, fontWeight: "900" },
  scrimTop: { position: "absolute", left: 0, right: 0, top: 0, height: 150, backgroundColor: "rgba(0,0,0,0.26)" },
  scrimBottom: { position: "absolute", left: 0, right: 0, bottom: 0, height: 340, backgroundColor: "rgba(0,0,0,0.34)" },

  emptyState: { ...StyleSheet.absoluteFillObject, alignItems: "center", justifyContent: "center", gap: 12, padding: 26 },
  emptyIconWrap: { width: 84, height: 84, borderRadius: 28, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(200,68,26,0.14)", borderWidth: 1, borderColor: "rgba(200,68,26,0.32)" },
  emptyTitle: { fontWeight: "900", color: colors.text, fontSize: 18 },
  emptySubtitle: { fontWeight: "600", color: colors.textMuted, textAlign: "center", lineHeight: 20, fontSize: 14 },
  emptyBtn: { flexDirection: "row", alignItems: "center", gap: 8, height: 46, paddingHorizontal: 22, borderRadius: 23, backgroundColor: ACCENT, marginTop: 6 },
  emptyBtnText: { color: "#FFFFFF", fontSize: 15, fontWeight: "800" },
  skeletonBar: { width: 180, height: 14, borderRadius: 7, backgroundColor: "rgba(255,255,255,0.12)" },

  topHeader: { position: "absolute", left: 10, right: 10, flexDirection: "row", alignItems: "center", gap: 8, zIndex: 20 },
  sellerCapsule: { flex: 1, flexDirection: "row", alignItems: "center", gap: 7, height: 38, paddingLeft: 4, paddingRight: 5, borderRadius: 19, backgroundColor: "rgba(10,10,10,0.42)", borderWidth: 1, borderColor: "rgba(255,255,255,0.12)" },
  avatar: { width: 30, height: 30, borderRadius: 15, overflow: "hidden", alignItems: "center", justifyContent: "center", backgroundColor: ACCENT, borderWidth: 1, borderColor: "rgba(255,255,255,0.6)" },
  avatarText: { color: "#FFFFFF", fontWeight: "900", fontSize: 13 },
  sellerCol: { flex: 1, minWidth: 0 },
  sellerName: { color: "#FFFFFF", fontWeight: "800", fontSize: 13 },
  sellerSub: { color: "rgba(255,255,255,0.68)", fontWeight: "600", fontSize: 10.5 },
  followBtn: { height: 26, paddingHorizontal: 12, borderRadius: 13, backgroundColor: ACCENT, alignItems: "center", justifyContent: "center" },
  followBtnOn: { backgroundColor: "rgba(255,255,255,0.2)" },
  followText: { color: "#FFFFFF", fontWeight: "800", fontSize: 11.5 },
  viewersPill: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 9, height: 30, borderRadius: 15, backgroundColor: "rgba(10,10,10,0.42)", borderWidth: 1, borderColor: "rgba(255,255,255,0.12)" },
  viewersText: { color: "#FFFFFF", fontWeight: "800", fontSize: 11.5 },
  closeBtn: { width: 30, height: 30, borderRadius: 15, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(10,10,10,0.42)", borderWidth: 1, borderColor: "rgba(255,255,255,0.12)" },
  liveRow: { position: "absolute", left: 12, flexDirection: "row", alignItems: "center", gap: 6, zIndex: 18 },
  livePill: { flexDirection: "row", alignItems: "center", gap: 4, height: 20, paddingHorizontal: 7, borderRadius: 6, backgroundColor: "#E5322D" },
  liveDot: { width: 6, height: 6, borderRadius: 3, backgroundColor: "#FFFFFF" },
  livePillText: { color: "#FFFFFF", fontSize: 10, fontWeight: "900", letterSpacing: 0.6 },
  guestPill: { flexDirection: "row", alignItems: "center", gap: 5, height: 24, paddingHorizontal: 9, borderRadius: 12, backgroundColor: "rgba(10,10,10,0.55)", borderWidth: 1, borderColor: "rgba(255,255,255,0.2)" },
  guestPillText: { color: "#FFFFFF", fontSize: 11.5, fontWeight: "800" },
  guestControls: { position: "absolute", left: 12, flexDirection: "row", gap: 8, zIndex: 19 },
  guestCtl: { width: 36, height: 36, borderRadius: 18, backgroundColor: "rgba(10,10,10,0.55)", borderWidth: 1, borderColor: "rgba(255,255,255,0.18)", alignItems: "center", justifyContent: "center" },
  guestCtlOff: { backgroundColor: "rgba(185,28,28,0.78)" },
  guestCtlStop: { backgroundColor: "rgba(10,10,10,0.7)" },
  featuredAlert: { position: "absolute", left: 12, right: 12, zIndex: 21, flexDirection: "row", alignItems: "center", gap: 8, paddingHorizontal: 14, height: 38, borderRadius: 19, backgroundColor: "rgba(10,10,10,0.72)", borderWidth: 1, borderColor: "rgba(253,186,155,0.4)" },
  featuredAlertText: { color: "#FFFFFF", fontSize: 13, fontWeight: "800", flex: 1 },

  rail: { position: "absolute", right: 6, width: 50, alignItems: "center", gap: 10, zIndex: 20 },
  reactionLayer: { position: "absolute", right: 4, bottom: 150, width: 40, height: 1 },
  railItem: { alignItems: "center", gap: 2, width: 50 },
  railIcon: { width: 40, height: 40, borderRadius: 20, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(10,10,10,0.42)", borderWidth: 1, borderColor: "rgba(255,255,255,0.14)" },
  railIconAccent: { backgroundColor: ACCENT, borderColor: ACCENT },
  railLabel: { color: "#FFFFFF", fontSize: 10.5, fontWeight: "800", textShadowColor: "rgba(0,0,0,0.65)", textShadowRadius: 3 },
  railBadge: { position: "absolute", top: -4, right: -5, minWidth: 18, height: 18, paddingHorizontal: 4, borderRadius: 9, backgroundColor: "#FFFFFF", alignItems: "center", justifyContent: "center" },
  railBadgeText: { color: "#141414", fontSize: 10, fontWeight: "900" },

  toast: { position: "absolute", left: 12, zIndex: 24, flexDirection: "row", alignItems: "center", gap: 7, paddingHorizontal: 12, paddingVertical: 9, borderRadius: 14, backgroundColor: "rgba(20,20,20,0.94)", borderWidth: 1, borderColor: "rgba(255,255,255,0.14)" },
  toastText: { color: "#FFFFFF", flex: 1, fontSize: 12.5, fontWeight: "700" },

  dock: { position: "absolute", left: 0, right: 0, bottom: 0, paddingHorizontal: 10, gap: 8, zIndex: 22 },
  pinnedComment: { flexDirection: "row", alignItems: "flex-start", gap: 7, alignSelf: "flex-start", maxWidth: "100%", paddingVertical: 7, paddingHorizontal: 11, borderRadius: 14, backgroundColor: "rgba(10,10,10,0.55)", borderWidth: 1, borderColor: "rgba(253,186,155,0.35)" },
  pinnedCommentText: { color: "rgba(255,255,255,0.9)", fontSize: 12, fontWeight: "600", flexShrink: 1, lineHeight: 16 },
  pinnedCommentUser: { color: "#FDBA9B", fontWeight: "800" },
  loader: { ...StyleSheet.absoluteFillObject, alignItems: "center", justifyContent: "center", gap: 10 },
  loaderRingBox: { width: 84, height: 84, alignItems: "center", justifyContent: "center" },
  loaderRing: { position: "absolute", width: 84, height: 84, borderRadius: 42, borderWidth: 2.5, borderColor: "rgba(255,255,255,0.12)", borderTopColor: "#FF3B5C", borderRightColor: "#C8441A" },
  loaderLogo: { width: 66, height: 66, borderRadius: 33, overflow: "hidden", alignItems: "center", justifyContent: "center", backgroundColor: ACCENT },
  loaderInitial: { color: "#FFFFFF", fontSize: 26, fontWeight: "900" },
  loaderName: { color: "#FFFFFF", fontSize: 14, fontWeight: "800", maxWidth: 220, textShadowColor: "rgba(0,0,0,0.6)", textShadowRadius: 4 },
  loaderBars: { flexDirection: "row", gap: 5 },
  loaderBar: { width: 18, height: 3, borderRadius: 2, backgroundColor: "#FFFFFF" },
  stockLine: { flexDirection: "row", alignItems: "center", gap: 6, marginTop: 1 },
  stockTrack: { width: 34, height: 3, borderRadius: 2, backgroundColor: "rgba(255,255,255,0.16)", overflow: "hidden" },
  stockFill: { height: 3, borderRadius: 2 },
  stockLabel: { fontSize: 10.5, fontWeight: "800" },
  stockVariants: { color: "rgba(255,255,255,0.55)", fontSize: 10.5, fontWeight: "700" },
  sheetToast: { flexDirection: "row", alignItems: "center", gap: 7, paddingHorizontal: 11, paddingVertical: 8, borderRadius: 11, backgroundColor: "rgba(200,68,26,0.9)" },
  sheetToastText: { color: "#FFFFFF", flex: 1, fontSize: 12.5, fontWeight: "700" },
  sheetSub: { color: "rgba(255,255,255,0.55)", fontSize: 11.5, marginTop: 1 },
  prodRow: { flexDirection: "row", alignItems: "center", gap: 10, padding: 8, borderRadius: 14, backgroundColor: "rgba(255,255,255,0.05)", borderWidth: 1, borderColor: "transparent" },
  prodRowPinned: { borderColor: "rgba(200,68,26,0.7)", backgroundColor: "rgba(200,68,26,0.1)" },
  prodThumb: { width: 60, height: 60, borderRadius: 11, overflow: "hidden", alignItems: "center", justifyContent: "center", backgroundColor: "rgba(255,255,255,0.08)" },
  prodIndex: { position: "absolute", left: 3, top: 3, minWidth: 16, height: 16, paddingHorizontal: 3, borderRadius: 5, backgroundColor: "rgba(10,10,10,0.72)", alignItems: "center", justifyContent: "center" },
  prodIndexText: { color: "#FFFFFF", fontSize: 9.5, fontWeight: "900" },
  prodTitle: { color: "#FFFFFF", fontSize: 13, fontWeight: "700", lineHeight: 17 },
  prodPrice: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
  prodDiscount: { color: "#FFFFFF", fontSize: 10, fontWeight: "900", backgroundColor: "#E5322D", paddingHorizontal: 4, borderRadius: 4, overflow: "hidden" },
  prodAdd: { width: 34, height: 34, borderRadius: 17, backgroundColor: ACCENT, alignItems: "center", justifyContent: "center" },
  nowTag: { flexDirection: "row", alignItems: "center", gap: 4, alignSelf: "flex-start" },
  nowDot: { width: 5, height: 5, borderRadius: 3, backgroundColor: "#E5322D" },
  nowTagText: { color: "#FDBA9B", fontSize: 9.5, fontWeight: "900", letterSpacing: 0.8 },
  couponChip: { flexDirection: "row", alignItems: "center", gap: 5, alignSelf: "flex-start", marginTop: 3, paddingHorizontal: 8, paddingVertical: 3, borderRadius: 8, borderWidth: 1, borderStyle: "dashed", borderColor: "rgba(253,186,155,0.6)" },
  couponText: { color: "#FDBA9B", fontSize: 11, fontWeight: "800" },
  modBtn: { backgroundColor: "#C8441A" },
  couponMini: { flexDirection: "row", alignItems: "center", gap: 4, alignSelf: "flex-start", paddingHorizontal: 6, paddingVertical: 1, borderRadius: 6, backgroundColor: "rgba(200,68,26,0.28)" },
  couponMiniText: { color: "#FDBA9B", fontSize: 10, fontWeight: "900" },
  optionWrap: { flexDirection: "row", flexWrap: "wrap", gap: 7 },
  optionChip: { flexDirection: "row", alignItems: "center", gap: 6, minHeight: 32, paddingHorizontal: 12, borderRadius: 10, borderWidth: 1, borderColor: "rgba(255,255,255,0.2)", backgroundColor: "rgba(255,255,255,0.04)" },
  sizeChip: { minWidth: 46, justifyContent: "center" },
  optionChipOn: { borderColor: "#FFFFFF", backgroundColor: "#FFFFFF" },
  optionChipOff: { opacity: 0.35 },
  optionText: { color: "#FFFFFF", fontSize: 12.5, fontWeight: "700" },
  optionTextOn: { color: "#141414" },
  optionTextOff: { textDecorationLine: "line-through" },
  colorDot: { width: 12, height: 12, borderRadius: 6, borderWidth: 1, borderColor: "rgba(255,255,255,0.5)" },
  qtyRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
  qtyBox: { flexDirection: "row", alignItems: "center", gap: 4, borderRadius: 18, backgroundColor: "rgba(255,255,255,0.08)", padding: 3 },
  qtyBtn: { width: 30, height: 30, borderRadius: 15, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(255,255,255,0.1)" },
  qtyValue: { color: "#FFFFFF", fontSize: 14, fontWeight: "900", minWidth: 26, textAlign: "center" },
  moreRow: { flexDirection: "row", alignItems: "center", gap: 11, paddingVertical: 9, paddingHorizontal: 4 },
  moreIcon: { width: 34, height: 34, borderRadius: 11, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(255,255,255,0.1)" },
  moreTitle: { color: "#FFFFFF", fontSize: 14, fontWeight: "800" },
  moreSub: { color: "rgba(255,255,255,0.55)", fontSize: 11.5, lineHeight: 15, marginTop: 1 },
  typingShade: { ...StyleSheet.absoluteFillObject, backgroundColor: "rgba(0,0,0,0.38)", zIndex: 21 },
  composerTyping: { backgroundColor: "rgba(20,20,20,0.96)", borderColor: "rgba(255,255,255,0.22)" },
  ambPill: { flexDirection: "row", alignItems: "center", gap: 4, height: 20, paddingHorizontal: 8, borderRadius: 10, backgroundColor: "rgba(200,68,26,0.92)" },
  ambPillText: { color: "#FFFFFF", fontSize: 10.5, fontWeight: "800" },
  ambSub: { color: "rgba(255,255,255,0.62)", fontSize: 12, lineHeight: 17 },
  ambCodeBox: { alignItems: "center", gap: 4, paddingVertical: 14, borderRadius: 16, borderWidth: 1, borderStyle: "dashed", borderColor: "rgba(253,186,155,0.6)", backgroundColor: "rgba(200,68,26,0.1)" },
  ambCodeLabel: { color: "#FDBA9B", fontSize: 10.5, fontWeight: "900", letterSpacing: 1.2 },
  ambCode: { color: "#FFFFFF", fontSize: 26, fontWeight: "900", letterSpacing: 2 },
  ambRow: { flexDirection: "row", gap: 8 },
  ambStat: { flex: 1, alignItems: "center", paddingVertical: 10, borderRadius: 12, backgroundColor: "rgba(255,255,255,0.06)" },
  ambStatValue: { color: "#FFFFFF", fontSize: 16, fontWeight: "900" },
  ambStatLabel: { color: "rgba(255,255,255,0.6)", fontSize: 10.5, fontWeight: "700", textAlign: "center", marginTop: 2 },
  ambEarned: { color: "#86EFAC", fontSize: 12.5, fontWeight: "800" },
  ambShare: { height: 46, borderRadius: 23, backgroundColor: ACCENT, flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 8 },
  ambShareText: { color: "#FFFFFF", fontSize: 14.5, fontWeight: "900" },
  composerLike: { width: 34, height: 34, borderRadius: 17, alignItems: "center", justifyContent: "center" },

  sheetBackdrop: { flex: 1, backgroundColor: "rgba(0,0,0,0.55)", justifyContent: "flex-end" },
  sheet: { backgroundColor: "#141414", borderTopLeftRadius: 22, borderTopRightRadius: 22, borderColor: "rgba(255,255,255,0.1)", borderWidth: 1, gap: 12, padding: 14 },
  sheetHandle: { alignSelf: "center", width: 44, height: 4, borderRadius: 2, backgroundColor: "rgba(255,255,255,0.22)" },
  sheetHead: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", gap: 10 },
  sheetTitle: { color: "#FFFFFF", fontSize: 16.5, fontWeight: "900" },
  sheetClose: { width: 30, height: 30, borderRadius: 15, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(255,255,255,0.1)" },
  sheetProduct: { flexDirection: "row", alignItems: "center", gap: 10, padding: 10, borderRadius: 18, backgroundColor: "rgba(255,255,255,0.06)" },
  sheetProductPinned: { borderWidth: 1, borderColor: "rgba(200,68,26,0.6)" },
  sheetProductMain: { flex: 1, flexDirection: "row", alignItems: "center", gap: 10, minWidth: 0 },
  sheetThumb: { width: 58, height: 58, borderRadius: 12, overflow: "hidden", alignItems: "center", justifyContent: "center", backgroundColor: "rgba(255,255,255,0.08)" },
  sheetPinned: { color: "#FDBA9B", fontSize: 11.5, fontWeight: "800" },
  sheetProductTitle: { color: "#FFFFFF", fontSize: 13.5, fontWeight: "800" },
  sheetPriceRow: { flexDirection: "row", alignItems: "baseline", gap: 8 },
  sheetPrice: { color: "#FFFFFF", fontSize: 14.5, fontWeight: "900" },
  sheetOld: { color: "rgba(255,255,255,0.5)", fontSize: 12.5, textDecorationLine: "line-through" },
  sheetStock: { color: "rgba(255,255,255,0.62)", fontSize: 12.5, fontWeight: "700" },
  sheetActions: { alignItems: "center", gap: 8 },
  sheetAdd: { width: 36, height: 36, borderRadius: 18, backgroundColor: "rgba(255,255,255,0.12)", borderWidth: 1, borderColor: "rgba(255,255,255,0.18)", alignItems: "center", justifyContent: "center" },
  sheetBuy: { height: 32, paddingHorizontal: 12, borderRadius: 16, backgroundColor: ACCENT, alignItems: "center", justifyContent: "center" },
  sheetBuyText: { color: "#FFFFFF", fontSize: 13, fontWeight: "900" },
  sheetEmpty: { color: "rgba(255,255,255,0.6)", fontSize: 14, textAlign: "center", paddingVertical: 28 },

  detailTop: { flexDirection: "row", alignItems: "center", gap: 12 },
  detailImage: { width: 72, height: 72, borderRadius: 14, overflow: "hidden", alignItems: "center", justifyContent: "center", backgroundColor: "rgba(255,255,255,0.08)" },
  detailTitle: { color: "#FFFFFF", fontSize: 14.5, fontWeight: "800", lineHeight: 19 },
  detailPrice: { color: "#FFFFFF", fontSize: 17, fontWeight: "900" },
  variantTitle: { color: "rgba(255,255,255,0.85)", fontSize: 12.5, fontWeight: "800" },
  variantRow: { gap: 8, paddingRight: 8 },
  variantChip: { minWidth: 120, borderRadius: 16, paddingHorizontal: 13, paddingVertical: 10, backgroundColor: "rgba(255,255,255,0.07)", borderWidth: 1, borderColor: "rgba(255,255,255,0.12)" },
  variantChipOn: { backgroundColor: "rgba(200,68,26,0.22)", borderColor: ACCENT },
  variantChipTitle: { color: "rgba(255,255,255,0.88)", fontSize: 13.5, fontWeight: "800" },
  variantChipSub: { color: "rgba(255,255,255,0.58)", fontSize: 11.5, fontWeight: "700", marginTop: 2 },
  detailActions: { flexDirection: "row", gap: 10 },
  detailSecondary: { flex: 1, height: 46, flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 7, borderRadius: 23, backgroundColor: "rgba(255,255,255,0.1)", borderWidth: 1, borderColor: "rgba(255,255,255,0.18)" },
  detailPrimary: { flex: 1.5, height: 46, flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 7, borderRadius: 23, backgroundColor: ACCENT },
  detailBtnText: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },

  guestSub: { color: "rgba(255,255,255,0.66)", fontSize: 12.5, fontWeight: "600", marginTop: 2, lineHeight: 18 },
  guestCamera: { height: 300, borderRadius: 20, overflow: "hidden", backgroundColor: "#030712", borderWidth: 1, borderColor: "rgba(255,255,255,0.1)" },
  guestBroadcast: { flex: 1, alignItems: "center", justifyContent: "center", gap: 10, padding: 24 },
  guestBroadcastIcon: { width: 60, height: 60, borderRadius: 30, alignItems: "center", justifyContent: "center", backgroundColor: ACCENT },
  guestBroadcastTitle: { color: "#FFFFFF", fontSize: 16, fontWeight: "900", textAlign: "center" },

  endedOverlay: { ...StyleSheet.absoluteFillObject, backgroundColor: "#0A0A0A", alignItems: "center", paddingHorizontal: 16, zIndex: 60, elevation: 60 },
  endedScroll: { flexGrow: 1, alignItems: "center", justifyContent: "center", paddingVertical: 8 },
  endedCard: { width: "100%", maxWidth: 380, alignItems: "center", gap: 8, padding: 20, borderRadius: 22, backgroundColor: "#141414", borderWidth: 1, borderColor: "rgba(255,255,255,0.08)" },
  endedLogo: { width: 68, height: 68, borderRadius: 34, overflow: "visible", alignItems: "center", justifyContent: "center", backgroundColor: ACCENT, marginBottom: 4 },
  endedInitial: { color: "#FFFFFF", fontSize: 26, fontWeight: "900" },
  endedBadge: { position: "absolute", bottom: -6, paddingHorizontal: 7, paddingVertical: 2, borderRadius: 6, backgroundColor: "#3F3F46", borderWidth: 2, borderColor: "#141414" },
  endedBadgeText: { color: "#FFFFFF", fontSize: 9, fontWeight: "900", letterSpacing: 0.8 },
  endedTitle: { color: "#FFFFFF", fontSize: 18, fontWeight: "900", marginTop: 6 },
  endedText: { color: "rgba(255,255,255,0.75)", fontSize: 13, textAlign: "center", lineHeight: 18 },
  endedHint: { color: "rgba(255,255,255,0.5)", fontSize: 11.5, textAlign: "center" },
  endedNext: { alignSelf: "stretch", gap: 6, marginTop: 10 },
  endedNextTitle: { color: "rgba(255,255,255,0.5)", fontSize: 10, fontWeight: "900", letterSpacing: 1 },
  endedNextRow: { flexDirection: "row", alignItems: "center", gap: 10, padding: 7, borderRadius: 12, backgroundColor: "rgba(255,255,255,0.05)" },
  endedNextLogo: { width: 38, height: 38, borderRadius: 19, overflow: "hidden", alignItems: "center", justifyContent: "center", backgroundColor: ACCENT },
  endedNextInitial: { color: "#FFFFFF", fontSize: 15, fontWeight: "900" },
  endedNextName: { color: "#FFFFFF", fontSize: 13, fontWeight: "800" },
  endedNextMeta: { color: "rgba(255,255,255,0.55)", fontSize: 11 },
  endedLivePill: { flexDirection: "row", alignItems: "center", gap: 4, height: 20, paddingHorizontal: 7, borderRadius: 6, backgroundColor: "#E5322D" },
  endedActions: { alignSelf: "stretch", gap: 8, marginTop: 12 },
  endedPrimary: { flexDirection: "row", gap: 7, height: 44, borderRadius: 22, backgroundColor: ACCENT, alignItems: "center", justifyContent: "center" },
  endedPrimaryText: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
  endedSecondary: { height: 42, borderRadius: 21, borderWidth: 1, borderColor: "rgba(255,255,255,0.22)", alignItems: "center", justifyContent: "center" },
  endedSecondaryText: { color: "#FFFFFF", fontSize: 13.5, fontWeight: "800" },
});
