import React, { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
  Animated,
  Easing,
  FlatList,
  Image,
  Keyboard,
  Modal,
  Platform,
  Pressable,
  SafeAreaView,
  ScrollView,
  Share,
  StyleSheet,
  Text,
  TextInput,
  useWindowDimensions,
  View,
  type LayoutChangeEvent,
} from "react-native";
import { WebView } from "react-native-webview";
import { CameraView, useCameraPermissions, useMicrophonePermissions, type CameraType } from "expo-camera";
import { useSafeAreaInsets } from "react-native-safe-area-context";

import { useAuth } from "../auth/AuthContext";
import {
  createLiveCheckout,
  createLiveClip,
  followLiveBoutique,
  getLiveEvent,
  listLiveEvents,
  quoteLiveCheckout,
  requestLiveIntervention,
  sendLiveComment,
  sendLiveReaction,
  trackLiveEvent,
  viewerPing,
  type LiveCommerceComment,
  type LiveCheckoutQuote,
  type LiveCommerceEvent,
  type LiveCommerceStats,
  type LiveProductVariant,
} from "../api/liveCommerce";
import { createPaymentIntent } from "../api/affiliateWallet";
import LiveVideoPlayer from "../modules/live/components/LiveVideoPlayer";
import { getLiveSocket, type LiveSocket } from "../realtime/socketClient";
import { LIVE_SOCKET_EVENTS, type LiveSocketChatMessage, type LiveSocketStats } from "../realtime/liveEvents";
import { colors } from "../theme/colors";

type LiveProduct = {
  id: string;
  title: string;
  price: string;
  oldPrice?: string;
  image?: string;
  stock?: number;
  couponCode?: string | null;
  isPinned?: boolean;
  liveProductId?: number;
  variants?: LiveProductVariant[];
};

type ChatMessage = {
  id: string;
  user: string;
  text: string;
  avatarColor?: string;
  badge?: string;
};

type LiveItem = {
  id: string;
  liveId?: number;
  sellerName: string;
  sellerHandle?: string;
  sellerVerified?: boolean;
  sellerAvatarColor: string;
  followers: string;
  topBadge: string;
  durationLabel: string;
  viewers: number;
  likes: number;
  comments: number;
  shares: number;
  products: LiveProduct[];
  chatPreview: ChatMessage[];
  freeShippingLabel: string;
  securePaymentLabel: string;
  pinnedProductId?: string | null;
  featuredProduct?: LiveProduct | null;
  streamUrl?: string | null;
};

type SelectedLiveProduct = {
  itemId: string;
  liveId?: number;
  product: LiveProduct;
};

type Props = {
  cartCount: number;
  onAddToCart: () => void;
  onOpenCart: () => void;
  onBack?: () => void;
};

const ACCENT = "#EC4899";
const PANEL_BG = "rgba(15,15,25,0.66)";
const PANEL_BORDER = "rgba(255,255,255,0.12)";

const CURRENCIES = [
  { code: "EUR", symbol: "EUR", label: "Euro" },
  { code: "USD", symbol: "$", label: "Dollar US" },
  { code: "GBP", symbol: "GBP", label: "Livre Sterling" },
  { code: "CDF", symbol: "FC", label: "Franc Congolais" },
  { code: "XAF", symbol: "FCFA", label: "Franc CFA" },
];

function formatCount(n: number) {
  if (n >= 1_000_000) return `${(n / 1_000_000).toFixed(1)}M`;
  if (n >= 10_000) return `${Math.round(n / 1000)}K`;
  if (n >= 1000) return `${(n / 1000).toFixed(1)}K`;
  return String(n);
}

function formatCountdown(seconds: number) {
  const safe = Math.max(0, Math.floor(seconds));
  const m = Math.floor(safe / 60);
  const s = safe % 60;
  return `${String(m).padStart(2, "0")}:${String(s).padStart(2, "0")}`;
}

function money(value: number | null | undefined) {
  return `${Number(value || 0).toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} EUR`;
}

function moneyNumber(value: string | number | null | undefined): number {
  if (typeof value === "number") return value;
  const raw = String(value || "0").replace(/[^\d,.-]/g, "").replace(",", ".");
  return Number(raw) || 0;
}

function liveCommentToChat(c: LiveCommerceComment): ChatMessage {
  const isAction = /a aime|ajoute|achete|suit maintenant|partage|vote|intervenir|intervention|attente|accepte|refuse|mis a jour|fournisseur/i.test(c.message || "");
  return {
    id: c.id,
    user: c.user || "Client",
    text: c.message,
    avatarColor: isAction ? "#EC4899" : "#A855F7",
    badge: isAction ? "Live" : c.badge || c.role,
  };
}

function liveEventToItem(live: LiveCommerceEvent): LiveItem {
  const products = (live.products || []).map((p) => ({
    id: String(p.id),
    title: p.title,
    price: money(p.promo_price ?? p.price_live ?? p.price),
    oldPrice: p.old_price ? money(p.old_price) : undefined,
    image: p.image_url,
    stock: p.stock_live ?? p.stock ?? 0,
    couponCode: p.coupon_code || null,
    isPinned: !!p.is_pinned || live.pinned_product_id === p.id,
    liveProductId: p.live_product_id,
    variants: (p.variants || []).filter((variant) => variant.active !== false),
  }));
  const featuredProduct = products.find((product) => product.isPinned) || products[0] || null;
  return {
    id: `api-live-${live.id}`,
    liveId: live.id,
    sellerName: live.title,
    sellerHandle: live.category || "nouru-live",
    sellerVerified: true,
    sellerAvatarColor: "#EC4899",
    followers: `${formatCount(live.stats?.viewers || 0)} spectateurs`,
    topBadge: live.category || "Live commerce",
    durationLabel: live.started_at ? "EN DIRECT" : "Bientot",
    viewers: live.stats?.viewers || 0,
    likes: live.stats?.likes || 0,
    comments: live.stats?.comments || 0,
    shares: live.stats?.shares || 0,
    products,
    chatPreview: (live.comments || []).slice(-8).map(liveCommentToChat),
    freeShippingLabel: "Produits achetables en direct",
    securePaymentLabel: "Paiement securise",
    pinnedProductId: live.pinned_product_id ? String(live.pinned_product_id) : featuredProduct?.id || null,
    featuredProduct,
    streamUrl: live.stream_url || live.playback_url || null,
  };
}

export default function LiveScreen({ cartCount, onAddToCart, onOpenCart, onBack }: Props) {
  const { sessionId, user } = useAuth();
  const insets = useSafeAreaInsets();
  const [cameraPermission, requestCameraPermission] = useCameraPermissions();
  const [microphonePermission, requestMicrophonePermission] = useMicrophonePermissions();
  const { height: windowHeight } = useWindowDimensions();
  const [layoutHeight, setLayoutHeight] = useState(0);
  const [apiLives, setApiLives] = useState<LiveItem[]>([]);
  const [activeLiveId, setActiveLiveId] = useState<string | null>(null);
  const [following, setFollowing] = useState<Record<string, boolean>>({});
  const [likedByLiveId, setLikedByLiveId] = useState<Record<string, boolean>>({});
  const [likeDeltaByLiveId, setLikeDeltaByLiveId] = useState<Record<string, number>>({});
  const [shareDeltaByLiveId, setShareDeltaByLiveId] = useState<Record<string, number>>({});
  const [chatByLiveId, setChatByLiveId] = useState<Record<string, ChatMessage[]>>({});
  const [draftMessage, setDraftMessage] = useState("");
  const [keyboardHeight, setKeyboardHeight] = useState(0);
  const [currencyCode, setCurrencyCode] = useState("EUR");
  const [showCurrencyPicker, setShowCurrencyPicker] = useState(false);
  const [productsPanelCollapsed, setProductsPanelCollapsed] = useState(false);
  const [interventionByLiveId, setInterventionByLiveId] = useState<Record<string, "idle" | "pending" | "waiting" | "accepted" | "refused">>({});
  const [interventionCameraLiveId, setInterventionCameraLiveId] = useState<string | null>(null);
  const [clientCameraFacing, setClientCameraFacing] = useState<CameraType>("front");
  const [clientMicEnabled, setClientMicEnabled] = useState(true);
  const [featuredAlertByLiveId, setFeaturedAlertByLiveId] = useState<Record<string, LiveProduct | null>>({});
  const [cartToastByLiveId, setCartToastByLiveId] = useState<Record<string, string | null>>({});
  const [reactionBursts, setReactionBursts] = useState<Array<{ id: string; liveId: string; icon: keyof typeof Ionicons.glyphMap; color: string }>>([]);
  const [selectedLiveProduct, setSelectedLiveProduct] = useState<SelectedLiveProduct | null>(null);
  const [selectedVariantByProduct, setSelectedVariantByProduct] = useState<Record<string, string>>({});
  const [pollVoteByLiveId, setPollVoteByLiveId] = useState<Record<string, string>>({});
  const [pollCollapsedByLiveId, setPollCollapsedByLiveId] = useState<Record<string, boolean>>({});
  const [flashSeconds, setFlashSeconds] = useState(15 * 60);
  const [purchasePending, setPurchasePending] = useState(false);
  const [liveCouponCode, setLiveCouponCode] = useState("");
  const [liveLoyaltyPoints, setLiveLoyaltyPoints] = useState("");
  const [livePaymentPhone, setLivePaymentPhone] = useState(user?.phone || "");
  const [liveMobileMethod, setLiveMobileMethod] = useState<"mpesa" | "airtel_money" | "orange_money">("mpesa");
  const [liveQuote, setLiveQuote] = useState<LiveCheckoutQuote | null>(null);
  const [liveQuoteError, setLiveQuoteError] = useState<string | null>(null);
  const [liveQuoteLoading, setLiveQuoteLoading] = useState(false);
  const [livePaymentModal, setLivePaymentModal] = useState<{ url: string; orderId: string; liveItemId: string; productId: string } | null>(null);

  const pageHeight = layoutHeight > 0 ? layoutHeight : windowHeight || 600;
  const lives = useMemo(() => apiLives, [apiLives]);
  const activeItem = lives.find((l) => l.id === activeLiveId) || lives[0];
  const liveSocketRef = useRef<LiveSocket | null>(null);
  const interventionStatusRef = useRef(interventionByLiveId);

  useEffect(() => {
    interventionStatusRef.current = interventionByLiveId;
  }, [interventionByLiveId]);

  const onRootLayout = useCallback((e: LayoutChangeEvent) => {
    const next = e.nativeEvent.layout.height;
    if (Number.isFinite(next) && next > 0) setLayoutHeight(next);
  }, []);

  const applyLiveStatsAndComments = useCallback(
    (itemId: string, liveId: number | undefined, payload: { stats?: LiveCommerceStats; comments?: LiveCommerceComment[] }) => {
      if (payload.stats && liveId) {
        setApiLives((prev) =>
          prev.map((live) =>
            live.liveId === liveId
              ? {
                  ...live,
                  viewers: payload.stats?.viewers ?? live.viewers,
                  likes: payload.stats?.likes ?? live.likes,
                  comments: payload.stats?.comments ?? live.comments,
                  shares: payload.stats?.shares ?? live.shares,
                }
              : live
          )
        );
      }
      if (payload.comments) {
        setChatByLiveId((prev) => ({
          ...prev,
          [itemId]: payload.comments!.map(liveCommentToChat).slice(-50),
        }));
      }
    },
    []
  );

  const showLiveToast = useCallback((itemId: string, message: string, duration = 2300) => {
    setCartToastByLiveId((prev) => ({ ...prev, [itemId]: message }));
    setTimeout(() => setCartToastByLiveId((prev) => ({ ...prev, [itemId]: null })), duration);
  }, []);

  const openGuestCamera = useCallback(
    async (itemId: string) => {
      const cam = cameraPermission?.granted ? cameraPermission : await requestCameraPermission();
      if (!cam.granted) {
        showLiveToast(itemId, "Camera requise pour intervenir");
        return;
      }
      const mic = microphonePermission?.granted ? microphonePermission : await requestMicrophonePermission();
      setClientMicEnabled(mic.granted);
      setInterventionCameraLiveId(itemId);
    },
    [cameraPermission, microphonePermission, requestCameraPermission, requestMicrophonePermission, showLiveToast]
  );

  const loadLiveList = useCallback(async () => {
    const res = await listLiveEvents({ status: "live" }, { sessionId, timeoutMs: 9000 });
    if (!res.ok || !res.data.success) return;
    const nextLives = (res.data.lives || [])
      .filter((live) => live.status === "live" && live.is_active !== false)
      .map(liveEventToItem);
    setApiLives(nextLives);
    setActiveLiveId((current) => {
      if (current && nextLives.some((live) => live.id === current)) return current;
      return nextLives[0]?.id || null;
    });
    setInterventionCameraLiveId((current) => (current && nextLives.some((live) => live.id === current) ? current : null));
    setSelectedLiveProduct((current) => (current && nextLives.some((live) => live.id === current.itemId) ? current : null));
    setChatByLiveId((prev) => {
      const next = { ...prev };
      nextLives.forEach((l) => {
        next[l.id] = l.chatPreview;
      });
      return next;
    });
  }, [sessionId]);

  useEffect(() => {
    let mounted = true;
    const syncLives = async () => {
      if (!mounted) return;
      await loadLiveList();
    };
    void syncLives();
    const timer = setInterval(syncLives, 12000);
    return () => {
      mounted = false;
      clearInterval(timer);
    };
  }, [loadLiveList]);

  useEffect(() => {
    if (activeLiveId || !lives.length) return;
    setActiveLiveId(lives[0].id);
  }, [activeLiveId, lives]);

  useEffect(() => {
    setChatByLiveId((prev) => {
      const next = { ...prev };
      lives.forEach((l) => {
        if (!next[l.id]) next[l.id] = l.chatPreview;
      });
      return next;
    });
  }, [lives]);

  useEffect(() => {
    const showEvt = Platform.OS === "ios" ? "keyboardWillShow" : "keyboardDidShow";
    const hideEvt = Platform.OS === "ios" ? "keyboardWillHide" : "keyboardDidHide";
    const showSub = Keyboard.addListener(showEvt, (e) => setKeyboardHeight(e.endCoordinates?.height ?? 0));
    const hideSub = Keyboard.addListener(hideEvt, () => setKeyboardHeight(0));
    return () => {
      showSub.remove();
      hideSub.remove();
    };
  }, []);

  useEffect(() => {
    if (!activeItem?.liveId) return;
    let stopped = false;
    let sessionKey: string | null = null;
    const ping = async () => {
      const res = await viewerPing(activeItem.liveId!, sessionKey, { sessionId, timeoutMs: 6000 });
      if (stopped || !res.ok || !res.data.success) return;
      sessionKey = res.data.session_key || sessionKey;
      setApiLives((prev) =>
        prev.map((l) =>
          l.liveId === activeItem.liveId
            ? { ...l, viewers: res.data.stats.viewers, likes: res.data.stats.likes, comments: res.data.stats.comments }
            : l
        )
      );
    };
    void ping();
    const timer = setInterval(ping, 15000);
    return () => {
      stopped = true;
      clearInterval(timer);
    };
  }, [activeItem?.liveId, sessionId]);

  useEffect(() => {
    if (!activeItem?.liveId) return;
    let stopped = false;
    const refreshLiveDetail = async () => {
      const res = await getLiveEvent(activeItem.liveId!, { sessionId, timeoutMs: 7000 });
      if (stopped || !res.ok || !res.data.success) return;
      if (res.data.live.status !== "live" || res.data.live.is_active === false) {
        setApiLives((prev) => prev.filter((live) => live.liveId !== activeItem.liveId));
        setActiveLiveId((current) => (current === activeItem.id ? null : current));
        setInterventionCameraLiveId((current) => (current === activeItem.id ? null : current));
        setSelectedLiveProduct((current) => (current?.itemId === activeItem.id ? null : current));
        setCartToastByLiveId((prev) => ({ ...prev, [activeItem.id]: "Le live est termine" }));
        setTimeout(() => {
          setCartToastByLiveId((prev) => ({ ...prev, [activeItem.id]: null }));
        }, 2200);
        return;
      }
      const nextItem = liveEventToItem(res.data.live);
      let alertProduct: LiveProduct | null = null;
      setApiLives((prev) =>
        prev.map((live) => {
          if (live.liveId !== activeItem.liveId) return live;
          if (nextItem.pinnedProductId && live.pinnedProductId !== nextItem.pinnedProductId) {
            alertProduct = nextItem.featuredProduct || null;
          }
          return { ...live, ...nextItem };
        })
      );
      setChatByLiveId((prev) => ({ ...prev, [nextItem.id]: nextItem.chatPreview }));
      const ownRequest = user?.id
        ? (res.data.live.intervention_requests || []).find((request) => Number(request.requester_user_id) === Number(user.id))
        : null;
      if (ownRequest && ["pending", "waiting", "accepted", "refused"].includes(String(ownRequest.status))) {
        const nextStatus = ownRequest.status as "pending" | "waiting" | "accepted" | "refused";
        const previousStatus = interventionStatusRef.current[nextItem.id] || "idle";
        setInterventionByLiveId((prev) => ({ ...prev, [nextItem.id]: nextStatus }));
        if (nextStatus !== previousStatus) {
          const label =
            nextStatus === "accepted"
              ? "Intervention acceptee: vous pouvez ouvrir la camera"
              : nextStatus === "refused"
                ? "Intervention refusee par le fournisseur"
                : nextStatus === "waiting"
                  ? "Intervention mise en attente"
                  : "Demande d'intervention envoyee";
          showLiveToast(nextItem.id, label);
          if (nextStatus === "accepted") {
            void openGuestCamera(nextItem.id);
          }
        }
      }
      if (alertProduct) {
        setFeaturedAlertByLiveId((prev) => ({ ...prev, [nextItem.id]: alertProduct }));
        setTimeout(() => {
          setFeaturedAlertByLiveId((prev) => ({ ...prev, [nextItem.id]: null }));
        }, 3600);
      }
    };
    void refreshLiveDetail();
    const timer = setInterval(refreshLiveDetail, 6000);
    return () => {
      stopped = true;
      clearInterval(timer);
    };
  }, [activeItem?.id, activeItem?.liveId, openGuestCamera, sessionId, showLiveToast, user?.id]);

  useEffect(() => {
    const timer = setInterval(() => {
      setFlashSeconds((value) => (value <= 1 ? 15 * 60 : value - 1));
    }, 1000);
    return () => clearInterval(timer);
  }, []);

  useEffect(() => {
    if (!activeItem?.liveId) return;
    const socket = getLiveSocket(sessionId);
    if (!socket) return;
    liveSocketRef.current = socket;

    const onStats = (stats: LiveSocketStats) => {
      if (Number(stats.live_id) !== Number(activeItem.liveId)) return;
      setApiLives((prev) =>
        prev.map((live) =>
          live.liveId === activeItem.liveId
            ? {
                ...live,
                viewers: Number(stats.viewers ?? live.viewers),
                likes: Number(stats.likes ?? live.likes),
              }
            : live
        )
      );
    };
    const onChat = (payload: LiveSocketChatMessage) => {
      if (Number(payload.live_id) !== Number(activeItem.liveId)) return;
      setChatByLiveId((prev) => {
        const current = prev[activeItem.id] || [];
        if (current.some((msg) => msg.id === payload.id)) return prev;
        return {
          ...prev,
          [activeItem.id]: [
            ...current,
            { id: payload.id || `socket-${Date.now()}`, user: payload.user || "Client", text: payload.message || "", avatarColor: ACCENT },
          ].slice(-50),
        };
      });
    };

    socket.emit(LIVE_SOCKET_EVENTS.VIEWER_JOIN, { live_id: activeItem.liveId });
    socket.on(LIVE_SOCKET_EVENTS.STATS, onStats);
    socket.on(LIVE_SOCKET_EVENTS.CHAT_MESSAGE, onChat);

    return () => {
      socket.off(LIVE_SOCKET_EVENTS.STATS, onStats);
      socket.off(LIVE_SOCKET_EVENTS.CHAT_MESSAGE, onChat);
      socket.emit(LIVE_SOCKET_EVENTS.VIEWER_LEAVE, { live_id: activeItem.liveId });
    };
  }, [activeItem?.id, activeItem?.liveId, sessionId]);

  const chatListRef = useRef<FlatList<ChatMessage> | null>(null);
  useEffect(() => {
    chatListRef.current?.scrollToEnd({ animated: true });
  }, [chatByLiveId, activeItem?.id]);

  const viewerPulse = useRef(new Animated.Value(1)).current;
  useEffect(() => {
    Animated.sequence([
      Animated.timing(viewerPulse, { toValue: 1.18, duration: 180, useNativeDriver: true }),
      Animated.timing(viewerPulse, { toValue: 1, duration: 180, useNativeDriver: true }),
    ]).start();
  }, [activeItem?.viewers, viewerPulse]);

  const heartAnimRef = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    let mounted = true;
    const loop = () => {
      heartAnimRef.setValue(0);
      Animated.timing(heartAnimRef, {
        toValue: 1,
        duration: 2200,
        easing: Easing.out(Easing.quad),
        useNativeDriver: true,
      }).start(() => {
        if (mounted) loop();
      });
    };
    loop();
    return () => {
      mounted = false;
    };
  }, [heartAnimRef]);

  const heartAnimRef2 = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    let mounted = true;
    const loop2 = () => {
      heartAnimRef2.setValue(0);
      Animated.timing(heartAnimRef2, { toValue: 1, duration: 2200, delay: 700, easing: Easing.out(Easing.quad), useNativeDriver: true }).start(() => {
        if (mounted) loop2();
      });
    };
    loop2();
    return () => { mounted = false; };
  }, [heartAnimRef2]);

  const heartAnimRef3 = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    let mounted = true;
    const loop3 = () => {
      heartAnimRef3.setValue(0);
      Animated.timing(heartAnimRef3, { toValue: 1, duration: 2200, delay: 1400, easing: Easing.out(Easing.quad), useNativeDriver: true }).start(() => {
        if (mounted) loop3();
      });
    };
    loop3();
    return () => { mounted = false; };
  }, [heartAnimRef3]);

  const tickerAnim = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    Animated.loop(
      Animated.timing(tickerAnim, { toValue: 1, duration: 8000, useNativeDriver: true, easing: Easing.linear })
    ).start();
  }, [tickerAnim]);

  const heartTranslateY = heartAnimRef.interpolate({ inputRange: [0, 1], outputRange: [0, -120] });
  const heartOpacity = heartAnimRef.interpolate({ inputRange: [0, 0.1, 0.85, 1], outputRange: [0, 1, 1, 0] });
  const heartScale = heartAnimRef.interpolate({ inputRange: [0, 0.15, 1], outputRange: [0.6, 1, 0.85] });
  const heartTranslateY2 = heartAnimRef2.interpolate({ inputRange: [0, 1], outputRange: [0, -110] });
  const heartOpacity2 = heartAnimRef2.interpolate({ inputRange: [0, 0.1, 0.85, 1], outputRange: [0, 1, 1, 0] });
  const heartScale2 = heartAnimRef2.interpolate({ inputRange: [0, 0.15, 1], outputRange: [0.5, 0.9, 0.75] });
  const heartTranslateY3 = heartAnimRef3.interpolate({ inputRange: [0, 1], outputRange: [0, -130] });
  const heartOpacity3 = heartAnimRef3.interpolate({ inputRange: [0, 0.1, 0.85, 1], outputRange: [0, 1, 1, 0] });
  const heartScale3 = heartAnimRef3.interpolate({ inputRange: [0, 0.15, 1], outputRange: [0.7, 1.1, 0.9] });
  const selectedProduct = selectedLiveProduct?.product || null;
  const selectedVariantKey = selectedProduct
    ? selectedVariantByProduct[selectedProduct.id] || selectedProduct.variants?.[0]?.variant_key || ""
    : "";
  const selectedVariant = selectedProduct?.variants?.find((variant) => variant.variant_key === selectedVariantKey) || null;
  const selectedStock = selectedVariant?.stock_live ?? selectedProduct?.stock ?? 0;
  const selectedPriceText = selectedVariant?.price_live !== null && selectedVariant?.price_live !== undefined
    ? money(selectedVariant.price_live)
    : selectedProduct?.price || money(0);
  const selectedSoldOut = selectedStock <= 0;
  const interventionItem = interventionCameraLiveId ? lives.find((live) => live.id === interventionCameraLiveId) || null : null;
  const interventionModalStatus = interventionCameraLiveId ? interventionByLiveId[interventionCameraLiveId] || "pending" : "idle";

  const loadLiveQuote = useCallback(async (couponCodeOverride?: string, loyaltyPointsOverride?: string) => {
    if (!selectedLiveProduct?.liveId || !selectedProduct || !sessionId) return;
    setLiveQuoteLoading(true);
    const res = await quoteLiveCheckout(
      selectedLiveProduct.liveId,
      {
        product_id: selectedProduct.id,
        live_product_id: selectedProduct.liveProductId,
        variant_key: selectedVariantKey,
        quantity: 1,
        value: moneyNumber(selectedPriceText),
        coupon_code: (couponCodeOverride ?? liveCouponCode).trim().toUpperCase(),
        loyalty_points: Number(loyaltyPointsOverride ?? liveLoyaltyPoints) || 0,
        color_name: selectedVariant?.color_name || "",
        size_name: selectedVariant?.size_name || "",
      },
      { sessionId, timeoutMs: 9000 }
    );
    setLiveQuoteLoading(false);
    if (res.ok && res.data.success && res.data.quote) {
      setLiveQuote(res.data.quote);
      setLiveQuoteError(null);
      return;
    }
    setLiveQuote(null);
    setLiveQuoteError(res.ok ? res.data.error || "Impossible de calculer le paiement live." : res.error);
  }, [liveCouponCode, liveLoyaltyPoints, selectedLiveProduct?.liveId, selectedPriceText, selectedProduct, selectedVariant?.color_name, selectedVariant?.size_name, selectedVariantKey, sessionId]);

  useEffect(() => {
    if (!selectedLiveProduct || !selectedProduct) return;
    setLiveCouponCode(selectedProduct.couponCode || "");
    setLiveLoyaltyPoints("");
    setLivePaymentPhone(user?.phone || "");
    void loadLiveQuote(selectedProduct.couponCode || "", "");
  }, [loadLiveQuote, selectedLiveProduct, selectedProduct, user?.phone]);

  useEffect(() => {
    if (!selectedLiveProduct || !selectedProduct) return;
    const timer = setTimeout(() => {
      void loadLiveQuote();
    }, 250);
    return () => clearTimeout(timer);
  }, [liveCouponCode, liveLoyaltyPoints, loadLiveQuote, selectedLiveProduct, selectedProduct, selectedVariantKey]);

  const addSelectedProductToCart = async () => {
    if (!selectedLiveProduct || !selectedProduct) return;
    if (selectedSoldOut) {
      showLiveToast(selectedLiveProduct.itemId, "Stock epuise: achat bloque");
      return;
    }
    onAddToCart();
    showLiveToast(selectedLiveProduct.itemId, `${selectedProduct.title} ajoute au panier live`);
    if (selectedLiveProduct.liveId) {
      const res = await trackLiveEvent(
        selectedLiveProduct.liveId,
        "cart_add",
        { product_id: selectedProduct.id, variant_key: selectedVariantKey, value: moneyNumber(selectedPriceText), quantity: 1 },
        { sessionId, timeoutMs: 7000 }
      );
      if (res.ok && res.data.success) applyLiveStatsAndComments(selectedLiveProduct.itemId, selectedLiveProduct.liveId, res.data);
    }
    setSelectedLiveProduct(null);
  };

  const buySelectedProductNow = async () => {
    if (!selectedLiveProduct || !selectedProduct || purchasePending) return;
    if (selectedSoldOut) {
      showLiveToast(selectedLiveProduct.itemId, "Stock epuise: achat bloque");
      return;
    }
    if (!selectedLiveProduct.liveId || !sessionId) {
      showLiveToast(selectedLiveProduct.itemId, "Connectez-vous pour acheter pendant le live");
      return;
    }
    setPurchasePending(true);
    const checkout = await createLiveCheckout(
      selectedLiveProduct.liveId,
      {
        product_id: selectedProduct.id,
        live_product_id: selectedProduct.liveProductId,
        variant_key: selectedVariantKey,
        quantity: 1,
        value: moneyNumber(selectedPriceText),
        coupon_code: liveCouponCode.trim().toUpperCase(),
        loyalty_points: Number(liveLoyaltyPoints) || 0,
        color_name: selectedVariant?.color_name || "",
        size_name: selectedVariant?.size_name || "",
        payment_method: "MaxiCash",
        transaction_info: `Achat live ${selectedProduct.title}`,
      },
      { sessionId, timeoutMs: 12000 }
    );
    if (!checkout.ok || !checkout.data.success || !checkout.data.order?.payment_id) {
      setPurchasePending(false);
      showLiveToast(selectedLiveProduct.itemId, checkout.ok ? checkout.data.error || "Commande live impossible" : checkout.error);
      return;
    }
    const intent = await createPaymentIntent(
      {
        payment_id: checkout.data.order.payment_id,
        provider: "maxicash",
        payment_method: liveMobileMethod,
        phone: livePaymentPhone,
        currency: checkout.data.quote?.currency === "CDF" ? "CDF" : "CDF",
      },
      { sessionId, timeoutMs: 25000 }
    );
    setPurchasePending(false);
    if (intent.ok && intent.data?.success && intent.data.intent?.checkout_url) {
      applyLiveStatsAndComments(selectedLiveProduct.itemId, selectedLiveProduct.liveId, checkout.data);
      setApiLives((prev) =>
        prev.map((live) =>
          live.id === selectedLiveProduct.itemId
            ? {
                ...live,
                products: live.products.map((product) =>
                  product.id === selectedProduct.id
                    ? { ...product, stock: checkout.data.remaining_stock ?? Math.max(0, (product.stock ?? 0) - 1) }
                    : product
                ),
              }
            : live
        )
      );
      showLiveToast(selectedLiveProduct.itemId, "Paiement MaxiCash ouvert dans le live");
      setLivePaymentModal({
        url: intent.data.intent.checkout_url,
        orderId: checkout.data.order.payment_id,
        liveItemId: selectedLiveProduct.itemId,
        productId: selectedProduct.id,
      });
      setSelectedLiveProduct(null);
      return;
    }
    showLiveToast(selectedLiveProduct.itemId, `Commande ${checkout.data.order.payment_id} creee. ${intent.ok ? intent.data?.error || "Paiement indisponible." : intent.error}`);
  };

  const handleLivePaymentNavigation = useCallback((url: string) => {
    if (!livePaymentModal) return;
    const normalized = String(url || "").toLowerCase();
    if (!normalized.includes("api_payment_gateway.php") || !normalized.includes("provider=maxicash")) return;
    if (normalized.includes("result=success")) {
      showLiveToast(livePaymentModal.liveItemId, `Paiement confirme pour ${livePaymentModal.orderId}`);
      setLivePaymentModal(null);
    } else if (normalized.includes("result=cancel")) {
      showLiveToast(livePaymentModal.liveItemId, `Paiement annule pour ${livePaymentModal.orderId}`);
      setLivePaymentModal(null);
    } else if (normalized.includes("result=decline")) {
      showLiveToast(livePaymentModal.liveItemId, `Paiement refuse pour ${livePaymentModal.orderId}`);
      setLivePaymentModal(null);
    }
  }, [livePaymentModal]);

  return (
    <SafeAreaView style={styles.safe} onLayout={onRootLayout}>
      <FlatList
        style={styles.list}
        data={lives}
        keyExtractor={(x) => x.id}
        pagingEnabled
        snapToAlignment="start"
        snapToInterval={pageHeight}
        decelerationRate="fast"
        disableIntervalMomentum
        showsVerticalScrollIndicator={false}
        getItemLayout={(_, index) => ({ length: pageHeight, offset: pageHeight * index, index })}
        ListEmptyComponent={
          <View style={styles.emptyState}>
            <View style={styles.emptyIconWrap}>
              <Ionicons name="radio-outline" size={42} color="#A855F7" />
            </View>
            <Text style={styles.emptyTitle}>Aucun live pour le moment</Text>
            <Text style={styles.emptySubtitle}>Aucun vendeur n'est en direct actuellement. Vous pouvez revenir a la page precedente ou explorer les produits.</Text>
            <View style={styles.emptyActions}>
              <Pressable accessibilityRole="button" onPress={onBack} style={styles.emptySecondaryBtn}>
                <Ionicons name="arrow-back" size={14} color="#FFFFFF" />
                <Text style={styles.emptyBtnText}>Retour</Text>
              </Pressable>
              <Pressable accessibilityRole="button" onPress={onBack} style={styles.emptyPrimaryBtn}>
                <Ionicons name="bag-handle" size={14} color="#FFFFFF" />
                <Text style={styles.emptyBtnText}>Explorer produits</Text>
              </Pressable>
            </View>
          </View>
        }
        onViewableItemsChanged={useRef(({ viewableItems }: any) => {
          const top = viewableItems.find((v: any) => v.isViewable)?.item;
          if (top?.id) setActiveLiveId(top.id);
        }).current}
        viewabilityConfig={{ itemVisiblePercentThreshold: 60 }}
        renderItem={({ item, index }) => {
          const isActive = activeLiveId ? activeLiveId === item.id : index === 0;
          const isFollowing = !!following[item.id];
          const isLiked = !!likedByLiveId[item.id];
          const likes = Math.max(0, item.likes + (likeDeltaByLiveId[item.id] || 0));
          const shares = Math.max(0, item.shares + (shareDeltaByLiveId[item.id] || 0));
          const messages = chatByLiveId[item.id] || item.chatPreview;
          const interventionStatus = interventionByLiveId[item.id] || "idle";
          const featuredAlert = featuredAlertByLiveId[item.id];
          const cartToast = cartToastByLiveId[item.id];
          const liveReactionBursts = reactionBursts.filter((burst) => burst.liveId === item.id);
          const pollVote = pollVoteByLiveId[item.id];
          const pollCollapsed = !!pollCollapsedByLiveId[item.id];

          const shareLive = async () => {
            try {
              await Share.share({ message: `${item.sellerName} - live en cours` });
              setShareDeltaByLiveId((prev) => ({ ...prev, [item.id]: (prev[item.id] || 0) + 1 }));
              showLiveToast(item.id, "Partage envoye sans quitter le live");
              if (item.liveId) {
                void trackLiveEvent(item.liveId, "share", {}, { sessionId, timeoutMs: 6000 }).then((res) => {
                  if (res.ok && res.data.success) applyLiveStatsAndComments(item.id, item.liveId, res.data);
                });
              }
            } catch {
              // ignored by design
            }
          };

          const createClip = async () => {
            if (!item.liveId || !sessionId) {
              showLiveToast(item.id, "Connectez-vous pour creer un clip live");
              return;
            }
            showLiveToast(item.id, "Creation du clip live...");
            const res = await createLiveClip(
              item.liveId,
              { title: `Clip ${item.sellerName}`, duration_seconds: 30 },
              { sessionId, timeoutMs: 8000 }
            );
            if (res.ok && res.data.success) {
              applyLiveStatsAndComments(item.id, item.liveId, res.data);
              showLiveToast(item.id, "Clip live sauvegarde");
              return;
            }
            showLiveToast(item.id, res.ok ? res.data.error || "Clip impossible" : res.error);
          };

          const sendSticker = () => {
            const reactions: Array<{ icon: keyof typeof Ionicons.glyphMap; color: string; key: string }> = [
              { icon: "sparkles", color: "#FACC15", key: "sticker_spark" },
              { icon: "flame", color: "#F97316", key: "sticker_fire" },
              { icon: "heart", color: ACCENT, key: "sticker_heart" },
            ];
            const reaction = reactions[Math.floor(Math.random() * reactions.length)];
            const burstId = `sticker-${item.id}-${Date.now()}-${Math.random()}`;
            setReactionBursts((prev) => [...prev.slice(-12), { id: burstId, liveId: item.id, icon: reaction.icon, color: reaction.color }]);
            setTimeout(() => setReactionBursts((prev) => prev.filter((burst) => burst.id !== burstId)), 1900);
            if (item.liveId) {
              liveSocketRef.current?.emit(LIVE_SOCKET_EVENTS.REACTION, { live_id: item.liveId, reaction: reaction.key });
              void sendLiveReaction(item.liveId, reaction.key, { sessionId, timeoutMs: 6000 }).then((res) => {
                if (res.ok && res.data.success) applyLiveStatsAndComments(item.id, item.liveId, res.data);
              });
            }
          };

          const followSeller = async () => {
            if (isFollowing) {
              showLiveToast(item.id, "Vous suivez deja cette boutique");
              return;
            }
            if (!item.liveId || !sessionId) {
              showLiveToast(item.id, "Connectez-vous pour suivre la boutique");
              return;
            }
            setFollowing((prev) => ({ ...prev, [item.id]: true }));
            showLiveToast(item.id, "Boutique suivie en direct");
            const res = await followLiveBoutique(item.liveId, { sessionId, timeoutMs: 8000 });
            if (res.ok && res.data.success) {
              applyLiveStatsAndComments(item.id, item.liveId, res.data);
              showLiveToast(item.id, res.data.already_following ? "Vous suivez deja cette boutique" : "Boutique suivie et fournisseur signale");
              return;
            }
            setFollowing((prev) => ({ ...prev, [item.id]: false }));
            showLiveToast(item.id, res.ok ? res.data.error || "Impossible de suivre maintenant" : res.error);
          };

          const askIntervention = async () => {
            if (interventionStatus === "accepted") {
              await openGuestCamera(item.id);
              return;
            }
            if (!item.liveId || !sessionId) {
              showLiveToast(item.id, "Connectez-vous pour demander une intervention");
              return;
            }
            setInterventionByLiveId((prev) => ({ ...prev, [item.id]: "pending" }));
            showLiveToast(item.id, "Demande envoyee au fournisseur");
            const res = await requestLiveIntervention(item.liveId, { sessionId, timeoutMs: 7000 });
            if (res.ok && res.data.success && res.data.request?.status) {
              applyLiveStatsAndComments(item.id, item.liveId, res.data);
              const nextStatus = res.data.request.status;
              if (nextStatus === "pending" || nextStatus === "waiting" || nextStatus === "accepted" || nextStatus === "refused") {
                setInterventionByLiveId((prev) => ({ ...prev, [item.id]: nextStatus }));
                if (nextStatus === "accepted") await openGuestCamera(item.id);
                if (nextStatus === "waiting") showLiveToast(item.id, "Le fournisseur vous a mis en attente");
                if (nextStatus === "refused") showLiveToast(item.id, "Intervention refusee par le fournisseur");
              }
              return;
            }
            setInterventionByLiveId((prev) => ({ ...prev, [item.id]: "idle" }));
            showLiveToast(item.id, res.ok ? res.data.error || "Demande non envoyee" : res.error);
          };

          const votePoll = (choice: string) => {
            if (pollVote) {
              showLiveToast(item.id, `Vote deja enregistre: ${pollVote}`);
              return;
            }
            setPollVoteByLiveId((prev) => ({ ...prev, [item.id]: choice }));
            showLiveToast(item.id, `Sondage live: ${choice}`);
            setChatByLiveId((prev) => ({
              ...prev,
              [item.id]: [
                ...(prev[item.id] || messages),
                { id: `poll-${item.id}-${Date.now()}`, user: "Moi", text: `Vote sondage: ${choice}`, avatarColor: "#06B6D4", badge: "Sondage" },
              ].slice(-50),
            }));
            if (item.liveId && sessionId) {
              void sendLiveComment(item.liveId, `a vote au sondage live: ${choice}`, { sessionId, timeoutMs: 6000 }).then((res) => {
                if (res.ok && res.data.success && res.data.comments) {
                  setChatByLiveId((prev) => ({ ...prev, [item.id]: res.data.comments!.map(liveCommentToChat).slice(-50) }));
                }
              });
            }
          };

          const toggleLike = () => {
            const wasLiked = !!likedByLiveId[item.id];
            const reactions: Array<{ icon: keyof typeof Ionicons.glyphMap; color: string }> = [
              { icon: "heart", color: ACCENT },
              { icon: "flame", color: "#F97316" },
              { icon: "sparkles", color: "#FACC15" },
            ];
            const reaction = reactions[Math.floor(Math.random() * reactions.length)];
            const burstId = `reaction-${item.id}-${Date.now()}-${Math.random()}`;
            setReactionBursts((prev) => [...prev.slice(-12), { id: burstId, liveId: item.id, ...reaction }]);
            setTimeout(() => {
              setReactionBursts((prev) => prev.filter((burst) => burst.id !== burstId));
            }, 1800);
            setLikedByLiveId((prev) => ({ ...prev, [item.id]: !prev[item.id] }));
            setLikeDeltaByLiveId((prev) => ({ ...prev, [item.id]: (prev[item.id] || 0) + (wasLiked ? -1 : 1) }));
            if (item.liveId && !wasLiked) {
              liveSocketRef.current?.emit(LIVE_SOCKET_EVENTS.REACTION, { live_id: item.liveId, reaction: "like" });
              void sendLiveReaction(item.liveId, "like", { sessionId, timeoutMs: 6000 }).then((res) => {
                if (!res.ok || !res.data.success) return;
                setApiLives((prev) =>
                  prev.map((l) => (l.liveId === item.liveId ? { ...l, likes: res.data.stats.likes, comments: res.data.stats.comments, viewers: res.data.stats.viewers } : l))
                );
                applyLiveStatsAndComments(item.id, item.liveId, res.data);
              });
            }
          };

          const sendMessage = () => {
            const text = draftMessage.trim();
            if (!text) return;
            if (item.liveId && sessionId) {
              setDraftMessage("");
              liveSocketRef.current?.emit(LIVE_SOCKET_EVENTS.CHAT_MESSAGE, { live_id: item.liveId, message: text, user: "Moi" });
              void sendLiveComment(item.liveId, text, { sessionId, timeoutMs: 7000 }).then((res) => {
                if (!res.ok || !res.data.success || !res.data.comments) return;
                setChatByLiveId((prev) => ({
                  ...prev,
                  [item.id]: res.data.comments!.map((c) => ({ id: c.id, user: c.user || "Client", text: c.message, avatarColor: ACCENT })),
                }));
              });
              return;
            }
            const nextMsg = { id: `m-${Date.now()}`, user: "Moi", text, avatarColor: ACCENT };
            setChatByLiveId((prev) => ({ ...prev, [item.id]: [...(prev[item.id] || messages), nextMsg] }));
            setDraftMessage("");
          };

          return (
            <View style={[styles.page, { height: pageHeight }]}>
              <View style={styles.videoStage}>
                <LiveVideoPlayer
                  key={`live-video-${item.id}-${interventionStatus === "accepted" ? "guest" : "viewer"}`}
                  liveId={item.liveId}
                  sessionId={sessionId}
                  role="viewer"
                  isActive={isActive}
                  streamUrl={item.streamUrl}
                  publishVideo={interventionStatus === "accepted" && !!cameraPermission?.granted}
                  publishAudio={interventionStatus === "accepted" && clientMicEnabled}
                  cameraFacing={clientCameraFacing}
                  maxCohosts={3}
                />
                <View style={styles.videoScrim} pointerEvents="none" />
                {interventionStatus === "accepted" ? (
                  <View style={styles.clientCohostPill}>
                    <View style={styles.clientCohostDot} />
                    <Text style={styles.clientCohostText}>Vous intervenez en direct</Text>
                    <Ionicons name={clientMicEnabled ? "mic" : "mic-off"} size={11} color="#FFFFFF" />
                  </View>
                ) : null}
              </View>

              <View style={[styles.topHeader, { top: Math.max(insets.top + 6, 18) }]} pointerEvents="box-none">
                <View style={styles.sellerBlock}>
                  <View style={[styles.avatar, { backgroundColor: item.sellerAvatarColor }]}>
                    <Text style={styles.avatarText}>{item.sellerName.charAt(0)}</Text>
                  </View>
                  <View style={styles.sellerCol}>
                    <View style={styles.sellerNameRow}>
                      <Text numberOfLines={1} style={styles.sellerName}>{item.sellerName}</Text>
                      {item.sellerVerified ? <Ionicons name="checkmark-circle" size={13} color="#60A5FA" /> : null}
                    </View>
                    <Text numberOfLines={1} style={styles.sellerFollowers}>{item.followers}</Text>
                  </View>
                </View>
                <Pressable accessibilityRole="button" onPress={followSeller} style={[styles.followBtn, isFollowing && styles.followBtnOn]}>
                  <Ionicons name={isFollowing ? "checkmark" : "add"} size={12} color="#FFFFFF" />
                  <Text style={styles.followText}>{isFollowing ? "Suivi" : "Suivre"}</Text>
                </Pressable>
                <Animated.View style={[styles.viewersPill, { transform: [{ scale: viewerPulse }] }]}>
                  <Ionicons name="people-outline" size={11} color="#FFFFFF" />
                  <Text style={styles.viewersText}>{formatCount(item.viewers)}</Text>
                </Animated.View>
                <Pressable accessibilityRole="button" onPress={onBack} style={styles.closeBtn}>
                  <Ionicons name="arrow-back" size={16} color="#FFFFFF" />
                </Pressable>
              </View>

              <View style={[styles.subHeader, { top: Math.max(insets.top + 52, 80) }]} pointerEvents="box-none">
                <View style={styles.subHeaderLeft}>
                  <Text style={styles.subBadgeText}>{item.topBadge}</Text>
                </View>
                <View style={styles.liveBadge}>
                  <Text style={styles.liveBadgeLive}>LIVE</Text>
                  <Text style={styles.liveBadgeTime}>{item.durationLabel}</Text>
                </View>
              </View>

              <View style={[styles.productsPanel, { top: Math.max(insets.top + 88, 104) }, productsPanelCollapsed && styles.productsPanelCollapsed]}>
                <View style={styles.productsPanelHeader}>
                  <Pressable accessibilityRole="button" onPress={() => setProductsPanelCollapsed((v) => !v)} style={styles.productsPanelTitleRow}>
                    <Ionicons name={productsPanelCollapsed ? "chevron-back" : "chevron-down"} size={12} color="#FFFFFF" />
                    <Text style={styles.productsPanelTitle}>Produits</Text>
                  </Pressable>
                  <View style={styles.productsPanelHeaderRight}>
                    <Pressable accessibilityRole="button" onPress={() => setShowCurrencyPicker(true)} style={styles.eurChip}>
                      <Text style={styles.eurChipText}>{currencyCode}</Text>
                      <Ionicons name="chevron-down" size={9} color="#FFFFFF" />
                    </Pressable>
                    <Pressable accessibilityRole="button" onPress={onOpenCart} style={styles.cartChip}>
                      <Text style={styles.cartChipText}>{cartCount > 99 ? "99+" : String(cartCount || item.products.length)}</Text>
                    </Pressable>
                  </View>
                </View>
                {!productsPanelCollapsed ? (
                  <ScrollView style={styles.productsScroll} contentContainerStyle={styles.productsScrollContent} showsVerticalScrollIndicator={false}>
                    {item.products.map((p) => {
                      const selectedCurrency = CURRENCIES.find((c) => c.code === currencyCode);
                      const localizedPrice = p.price.replace(/EUR/g, selectedCurrency?.symbol || currencyCode);
                      const localizedOld = p.oldPrice?.replace(/EUR/g, selectedCurrency?.symbol || currencyCode);
                      const stock = p.stock ?? 0;
                      const soldOut = stock <= 0;
                      return (
                        <View key={p.id} style={[styles.productCard, soldOut && styles.productCardSoldOut, p.isPinned && styles.productCardPinned]}>
                          <View style={styles.productThumb}>
                            {p.image ? <Image source={{ uri: p.image }} style={StyleSheet.absoluteFillObject} resizeMode="cover" /> : <Ionicons name="image-outline" size={18} color="rgba(255,255,255,0.5)" />}
                            {p.isPinned ? (
                              <View style={styles.productPinnedBadge}>
                                <Ionicons name="flash" size={8} color="#FACC15" />
                              </View>
                            ) : null}
                          </View>
                          <View style={styles.productInfo}>
                            <Text numberOfLines={2} style={styles.productTitle}>{p.title}</Text>
                            <Text style={styles.productPrice}>{localizedPrice}</Text>
                            {localizedOld ? <Text style={styles.productOldPrice}>{localizedOld}</Text> : null}
                            <Text style={[styles.productStockText, soldOut && styles.productStockTextDanger, !soldOut && stock <= 5 && styles.productStockTextWarning]}>
                              {soldOut ? "Épuisé !" : stock <= 5 ? `🔥 Plus que ${stock} !` : `Stock ${stock}`}
                            </Text>
                            {p.couponCode ? <Text style={styles.productCouponText}>Coupon {p.couponCode}</Text> : null}
                          </View>
                          <Pressable
                            accessibilityRole="button"
                            onPress={() => {
                              if (soldOut) {
                                showLiveToast(item.id, "Stock epuise: achat bloque");
                                return;
                              }
                              if (item.liveId) liveSocketRef.current?.emit(LIVE_SOCKET_EVENTS.PRODUCT_CLICK, { live_id: item.liveId, product_id: Number(p.id) || p.id });
                              if (item.liveId) {
                                void trackLiveEvent(item.liveId, "product_click", { product_id: p.id }, { sessionId, timeoutMs: 6000 }).then((res) => {
                                  if (res.ok && res.data.success) applyLiveStatsAndComments(item.id, item.liveId, res.data);
                                });
                              }
                              setSelectedLiveProduct({ itemId: item.id, liveId: item.liveId, product: p });
                            }}
                            style={[styles.productAddBtn, soldOut && styles.productAddBtnDisabled]}
                          >
                            <Ionicons name={soldOut ? "lock-closed" : "add"} size={16} color="#FFFFFF" />
                          </Pressable>
                        </View>
                      );
                    })}
                  </ScrollView>
                ) : null}
              </View>

              {featuredAlert ? (
                <View style={styles.featuredAlert}>
                  <View style={styles.featuredAlertIcon}>
                    <Ionicons name="flash" size={18} color="#FACC15" />
                  </View>
                  {featuredAlert.image ? <Image source={{ uri: featuredAlert.image }} style={styles.featuredAlertImg} /> : null}
                  <View style={{ flex: 1 }}>
                    <Text style={styles.featuredAlertKicker}>Produit mis en avant</Text>
                    <Text numberOfLines={1} style={styles.featuredAlertTitle}>{featuredAlert.title}</Text>
                    <Text style={styles.featuredAlertMeta}>{featuredAlert.price} {featuredAlert.couponCode ? `- ${featuredAlert.couponCode}` : ""}</Text>
                  </View>
                </View>
              ) : null}

              {cartToast ? (
                <View style={styles.cartToast}>
                  <Ionicons name={cartToast.includes("Stock") ? "alert-circle" : "checkmark-circle"} size={15} color={cartToast.includes("Stock") ? "#FCA5A5" : "#22C55E"} />
                  <Text numberOfLines={1} style={styles.cartToastText}>{cartToast}</Text>
                </View>
              ) : null}

              <View style={styles.pollCard}>
                <View style={styles.pollHead}>
                  <Ionicons name="stats-chart" size={12} color="#FACC15" />
                  <Text style={styles.pollTitle}>Sondage live</Text>
                  {pollVote ? <Text style={styles.pollDone}>Vote: {pollVote}</Text> : null}
                  <Pressable
                    accessibilityRole="button"
                    onPress={() => setPollCollapsedByLiveId((prev) => ({ ...prev, [item.id]: !prev[item.id] }))}
                    style={styles.pollToggle}
                  >
                    <Ionicons name={pollCollapsed ? "chevron-up" : "chevron-down"} size={12} color="#FFFFFF" />
                  </Pressable>
                </View>
                {!pollCollapsed ? (
                  <View style={styles.pollOptions}>
                    {["Promo flash", "Voir variantes", "Stock restant"].map((choice) => (
                      <Pressable
                        key={`${item.id}-poll-${choice}`}
                        accessibilityRole="button"
                        onPress={() => votePoll(choice)}
                        style={[styles.pollChip, pollVote === choice && styles.pollChipActive]}
                      >
                        <Text style={[styles.pollChipText, pollVote === choice && styles.pollChipTextActive]}>{choice}</Text>
                      </Pressable>
                    ))}
                  </View>
                ) : null}
              </View>

              <View style={styles.heartsLayer} pointerEvents="none">
                <Animated.View style={{ transform: [{ translateY: heartTranslateY }, { scale: heartScale }], opacity: heartOpacity }}>
                  <Ionicons name="heart" size={22} color={ACCENT} />
                </Animated.View>
                <Animated.View style={[{ position: "absolute", right: 28 }, { transform: [{ translateY: heartTranslateY2 }, { scale: heartScale2 }], opacity: heartOpacity2 }]}>
                  <Ionicons name="heart" size={18} color="#F472B6" />
                </Animated.View>
                <Animated.View style={[{ position: "absolute", right: 44 }, { transform: [{ translateY: heartTranslateY3 }, { scale: heartScale3 }], opacity: heartOpacity3 }]}>
                  <Ionicons name="heart" size={26} color={ACCENT} />
                </Animated.View>
                {liveReactionBursts.map((burst, burstIndex) => (
                  <View key={burst.id} style={[styles.reactionBurst, { right: burstIndex * 10, bottom: burstIndex * 12 }]}>
                    <Ionicons name={burst.icon} size={20} color={burst.color} />
                  </View>
                ))}
                <Text style={styles.heartsCount}>{formatCount(likes)}</Text>
              </View>

              <View style={styles.effectDock}>
                <Pressable accessibilityRole="button" onPress={sendSticker} style={styles.effectChip}>
                  <Ionicons name="sparkles-outline" size={12} color="#FACC15" />
                  <Text style={styles.effectChipText}>Sticker</Text>
                </Pressable>
                <Pressable accessibilityRole="button" onPress={createClip} style={styles.effectChip}>
                  <Ionicons name="film-outline" size={12} color="#A855F7" />
                  <Text style={styles.effectChipText}>Clip 30s</Text>
                </Pressable>
              </View>

              <View style={styles.chatList} pointerEvents="box-none">
                <FlatList
                  ref={isActive ? chatListRef : null}
                  data={messages.slice(-20)}
                  keyExtractor={(m) => m.id}
                  inverted={false}
                  showsVerticalScrollIndicator={false}
                  style={{ maxHeight: 156 }}
                  renderItem={({ item: m, index: msgIdx }) => {
                    const visLen = messages.slice(-20).length;
                    const age = Math.max(0, visLen - 1 - msgIdx);
                    return (
                      <View style={[styles.chatMsgRow, { opacity: Math.max(0.42, 1 - age * 0.13), transform: [{ translateY: age * 2 }], marginBottom: 6 }]}>
                        <View style={[styles.chatAvatar, { backgroundColor: m.avatarColor || "#A855F7" }]}>
                          <Text style={styles.chatAvatarText}>{m.user.charAt(0).toUpperCase()}</Text>
                        </View>
                        <View style={styles.chatMsgCol}>
                          <View style={styles.chatUserRow}>
                            {m.badge ? (
                              <View style={styles.chatMiniBadge}>
                                <Text style={styles.chatMiniBadgeText}>{m.badge}</Text>
                              </View>
                            ) : null}
                            <Text numberOfLines={1} style={styles.chatMsgUser}>{m.user}</Text>
                          </View>
                          <Text numberOfLines={1} style={styles.chatMsgText}>{m.text}</Text>
                        </View>
                      </View>
                    );
                  }}
                />
              </View>

              <View style={[styles.bottomBar, { bottom: Platform.OS === "ios" ? keyboardHeight : 0, paddingBottom: Math.max(insets.bottom + 8, 14) }]} pointerEvents="box-none">
                <View style={styles.inputRow}>
                  <TextInput
                    value={isActive ? draftMessage : ""}
                    onChangeText={setDraftMessage}
                    editable={isActive}
                    placeholder={item.liveId && !sessionId ? "Connectez-vous pour commenter" : "Ecrire un message..."}
                    placeholderTextColor="rgba(255,255,255,0.55)"
                    style={styles.input}
                    onSubmitEditing={sendMessage}
                  />
                  <Pressable accessibilityRole="button" onPress={toggleLike} style={styles.inputLikeBtn}>
                    <Ionicons name={isLiked ? "heart" : "heart-outline"} size={18} color={ACCENT} />
                  </Pressable>
                </View>

                <View style={styles.actionsRow}>
                  <ActionItem icon="share-social-outline" label="Partager" onPress={shareLive} badge={shares > 0 ? formatCount(shares) : undefined} />
                  <ActionItem icon={interventionStatus === "accepted" ? "videocam" : interventionStatus === "refused" ? "close-circle-outline" : "videocam-outline"} label={interventionStatus === "idle" ? "Intervenir" : interventionStatus === "accepted" ? "Camera" : interventionStatus === "refused" ? "Refuse" : "En attente"} onPress={askIntervention} badge={interventionStatus === "pending" || interventionStatus === "waiting" ? "..." : undefined} />
                  <ActionItem icon="person-add-outline" label="Inviter" onPress={shareLive} />
                  <ActionItem icon="film-outline" label="Clip" onPress={createClip} />
                  <ActionItem
                    icon="bag-handle"
                    label="Panier"
                    accent
                    onPress={() => {
                      const nextProduct = item.featuredProduct || item.products[0];
                      if (nextProduct) {
                        setSelectedLiveProduct({ itemId: item.id, liveId: item.liveId, product: nextProduct });
                        return;
                      }
                      onOpenCart();
                    }}
                    badge={cartCount > 0 ? String(cartCount > 99 ? "99+" : cartCount) : undefined}
                  />
                  <ActionItem icon="sparkles-outline" label="Sticker" onPress={sendSticker} />
                </View>

                {item.featuredProduct ? (
                  <View style={styles.tickerBand}>
                    <Ionicons name="flash" size={10} color="#FACC15" style={{ marginRight: 4 }} />
                    <Animated.Text
                      numberOfLines={1}
                      style={[styles.tickerText, {
                        transform: [{ translateX: tickerAnim.interpolate({ inputRange: [0, 1], outputRange: [200, -600] }) }]
                      }]}
                    >
                      {`${item.featuredProduct.title}  •  ${item.featuredProduct.price}  •  Commande en direct  •  Livraison rapide  •  `}
                    </Animated.Text>
                  </View>
                ) : null}
                <View style={styles.footerBanner}>
                  <View style={styles.footerItem}>
                    <Ionicons name="flash" size={12} color="#FACC15" />
                    <Text style={styles.footerText}>{item.freeShippingLabel}</Text>
                  </View>
                  <View style={styles.footerDivider} />
                  <View style={styles.footerItem}>
                    <Ionicons name="lock-closed" size={12} color="#A855F7" />
                    <Text style={styles.footerText}>{item.securePaymentLabel}</Text>
                  </View>
                </View>
              </View>
            </View>
          );
        }}
      />

      <Modal visible={showCurrencyPicker} transparent animationType="fade" onRequestClose={() => setShowCurrencyPicker(false)}>
        <Pressable style={styles.currencyBackdrop} onPress={() => setShowCurrencyPicker(false)}>
          <Pressable style={styles.currencySheet} onPress={() => {}}>
            <Text style={styles.currencyTitle}>Devise</Text>
            {CURRENCIES.map((c) => {
              const active = c.code === currencyCode;
              return (
                <Pressable key={c.code} accessibilityRole="button" onPress={() => { setCurrencyCode(c.code); setShowCurrencyPicker(false); }} style={[styles.currencyRow, active && styles.currencyRowActive]}>
                  <View style={styles.currencySymbolBox}><Text style={styles.currencySymbolText}>{c.symbol}</Text></View>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.currencyCode}>{c.code}</Text>
                    <Text style={styles.currencyLabel}>{c.label}</Text>
                  </View>
                  {active ? <Ionicons name="checkmark-circle" size={16} color="#A855F7" /> : null}
                </Pressable>
              );
            })}
          </Pressable>
        </Pressable>
      </Modal>

      <Modal visible={!!selectedLiveProduct} transparent animationType="slide" onRequestClose={() => setSelectedLiveProduct(null)}>
        <View style={styles.productSheetBackdrop}>
          <Pressable style={StyleSheet.absoluteFillObject} onPress={() => setSelectedLiveProduct(null)} />
          <View style={[styles.productSheet, { paddingBottom: Math.max(insets.bottom + 14, 22) }]}>
            <View style={styles.productSheetHandle} />
            {selectedProduct ? (
              <>
                <View style={styles.productSheetTop}>
                  <View style={styles.productSheetImageWrap}>
                    {selectedProduct.image ? (
                      <Image source={{ uri: selectedProduct.image }} style={StyleSheet.absoluteFillObject} />
                    ) : (
                      <Ionicons name="image-outline" size={24} color="rgba(255,255,255,0.5)" />
                    )}
                  </View>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.productSheetKicker}>Achat pendant le live</Text>
                    <Text numberOfLines={2} style={styles.productSheetTitle}>{selectedProduct.title}</Text>
                    <Text style={styles.productSheetPrice}>{selectedPriceText}</Text>
                    <Text style={[styles.productSheetStock, selectedSoldOut && styles.productSheetStockDanger]}>
                      {selectedSoldOut ? "Stock epuise" : `Stock disponible: ${selectedStock}`}
                    </Text>
                  </View>
                  <Pressable accessibilityRole="button" onPress={() => setSelectedLiveProduct(null)} style={styles.productSheetClose}>
                    <Ionicons name="close" size={16} color="#FFFFFF" />
                  </Pressable>
                </View>

                <View style={styles.variantBlock}>
                  <View style={styles.flashDealRow}>
                    <View style={styles.flashDealIcon}>
                      <Ionicons name="timer-outline" size={13} color="#FACC15" />
                    </View>
                    <View style={{ flex: 1 }}>
                      <Text style={styles.flashDealTitle}>Offre live instantanee</Text>
                      <Text style={styles.flashDealText}>Compte a rebours {formatCountdown(flashSeconds)} - stock restant synchronise</Text>
                    </View>
                    {selectedProduct.couponCode ? <Text style={styles.flashDealCoupon}>{selectedProduct.couponCode}</Text> : null}
                  </View>
                  <Text style={styles.variantTitle}>Variante</Text>
                  <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.variantRow}>
                    {(selectedProduct.variants?.length ? selectedProduct.variants : [{ variant_key: "", color_id: 0, color_name: "Standard", size_id: 0, size_name: "Standard", active: true }]).map((variant) => {
                      const active = selectedVariantKey === variant.variant_key;
                      const stock = variant.stock_live ?? selectedProduct.stock ?? 0;
                      return (
                        <Pressable
                          key={`live-variant-${variant.variant_key || "standard"}`}
                          accessibilityRole="button"
                          onPress={() => setSelectedVariantByProduct((prev) => ({ ...prev, [selectedProduct.id]: variant.variant_key }))}
                          style={[styles.variantChip, active && styles.variantChipActive, stock <= 0 && styles.variantChipDisabled]}
                        >
                          <Text style={[styles.variantChipTitle, active && styles.variantChipTitleActive]}>{variant.color_name || "Standard"}</Text>
                          <Text style={[styles.variantChipSub, active && styles.variantChipTitleActive]}>{variant.size_name || "Standard"} - stock {stock}</Text>
                        </Pressable>
                      );
                    })}
                  </ScrollView>
                </View>

                <View style={styles.liveCheckoutCard}>
                  <Text style={styles.liveCheckoutTitle}>Paiement direct dans le live</Text>
                  <TextInput
                    value={liveCouponCode}
                    onChangeText={setLiveCouponCode}
                    autoCapitalize="characters"
                    placeholder="Coupon live"
                    placeholderTextColor="rgba(255,255,255,0.42)"
                    style={styles.liveCheckoutInput}
                  />
                  <TextInput
                    value={liveLoyaltyPoints}
                    onChangeText={setLiveLoyaltyPoints}
                    keyboardType="number-pad"
                    placeholder="Points fidelite a utiliser"
                    placeholderTextColor="rgba(255,255,255,0.42)"
                    style={styles.liveCheckoutInput}
                  />
                  <TextInput
                    value={livePaymentPhone}
                    onChangeText={setLivePaymentPhone}
                    keyboardType="phone-pad"
                    placeholder="Numero Mobile Money"
                    placeholderTextColor="rgba(255,255,255,0.42)"
                    style={styles.liveCheckoutInput}
                  />
                  <View style={styles.liveOperatorRow}>
                    {([
                      ["mpesa", "M-Pesa"],
                      ["airtel_money", "Airtel"],
                      ["orange_money", "Orange"],
                    ] as const).map(([value, label]) => {
                      const active = liveMobileMethod === value;
                      return (
                        <Pressable
                          key={value}
                          accessibilityRole="button"
                          onPress={() => setLiveMobileMethod(value)}
                          style={[styles.liveOperatorChip, active && styles.liveOperatorChipActive]}
                        >
                          <Text style={[styles.liveOperatorText, active && styles.liveOperatorTextActive]}>{label}</Text>
                        </Pressable>
                      );
                    })}
                  </View>
                  <View style={styles.liveQuoteBox}>
                    {liveQuoteLoading ? (
                      <Text style={styles.liveQuoteHint}>Calcul en cours...</Text>
                    ) : liveQuote ? (
                      <>
                        <View style={styles.liveQuoteRow}><Text style={styles.liveQuoteLabel}>Sous-total</Text><Text style={styles.liveQuoteValue}>{moneyNumber(liveQuote.subtotal).toLocaleString("fr-FR")} {liveQuote.currency || "CDF"}</Text></View>
                        <View style={styles.liveQuoteRow}><Text style={styles.liveQuoteLabel}>Livraison</Text><Text style={styles.liveQuoteValue}>{moneyNumber(liveQuote.shipping_amount).toLocaleString("fr-FR")} {liveQuote.currency || "CDF"}</Text></View>
                        <View style={styles.liveQuoteRow}><Text style={styles.liveQuoteLabel}>Reduction</Text><Text style={styles.liveQuoteValue}>-{moneyNumber(liveQuote.discount_total).toLocaleString("fr-FR")} {liveQuote.currency || "CDF"}</Text></View>
                        {liveQuote.loyalty?.available_points ? (
                          <Text style={styles.liveQuoteHint}>Points disponibles: {liveQuote.loyalty.available_points}</Text>
                        ) : null}
                        {liveQuote.shipping?.ready === false ? (
                          <Text style={[styles.liveQuoteHint, styles.liveQuoteError]}>{liveQuote.shipping.error || "Livraison indisponible"}</Text>
                        ) : null}
                        <View style={[styles.liveQuoteRow, styles.liveQuoteTotalRow]}><Text style={styles.liveQuoteTotalLabel}>Total</Text><Text style={styles.liveQuoteTotalValue}>{moneyNumber(liveQuote.total).toLocaleString("fr-FR")} {liveQuote.currency || "CDF"}</Text></View>
                      </>
                    ) : liveQuoteError ? (
                      <Text style={[styles.liveQuoteHint, styles.liveQuoteError]}>{liveQuoteError}</Text>
                    ) : null}
                  </View>
                </View>

                <View style={styles.productSheetActions}>
                  <Pressable
                    accessibilityRole="button"
                    onPress={addSelectedProductToCart}
                    disabled={selectedSoldOut}
                    style={[styles.productSheetSecondary, selectedSoldOut && styles.productSheetDisabled]}
                  >
                    <Ionicons name="cart-outline" size={16} color="#FFFFFF" />
                    <Text style={styles.productSheetBtnText}>Ajouter panier</Text>
                  </Pressable>
                  <Pressable
                    accessibilityRole="button"
                    onPress={buySelectedProductNow}
                    disabled={selectedSoldOut || purchasePending || !livePaymentPhone.trim() || liveQuote?.shipping?.ready === false}
                    style={[styles.productSheetPrimary, (selectedSoldOut || purchasePending || !livePaymentPhone.trim() || liveQuote?.shipping?.ready === false) && styles.productSheetDisabled]}
                  >
                    <Ionicons name="flash" size={16} color="#FFFFFF" />
                    <Text style={styles.productSheetBtnText}>{purchasePending ? "Achat..." : "Acheter en live"}</Text>
                  </Pressable>
                </View>
              </>
            ) : null}
          </View>
        </View>
      </Modal>

      <Modal visible={!!livePaymentModal} animationType="slide" onRequestClose={() => setLivePaymentModal(null)}>
        <SafeAreaView style={{ flex: 1, backgroundColor: "#05010F" }}>
          <View style={styles.livePaymentHeader}>
            <View>
              <Text style={styles.livePaymentTitle}>Paiement MaxiCash</Text>
              <Text style={styles.livePaymentSub}>Finalisez votre achat sans quitter le live</Text>
            </View>
            <Pressable accessibilityRole="button" onPress={() => setLivePaymentModal(null)} style={styles.productSheetClose}>
              <Ionicons name="close" size={16} color="#FFFFFF" />
            </Pressable>
          </View>
          {livePaymentModal ? (
            <WebView
              source={{ uri: livePaymentModal.url }}
              startInLoadingState
              onNavigationStateChange={(navState) => handleLivePaymentNavigation(navState.url)}
            />
          ) : null}
        </SafeAreaView>
      </Modal>

      <Modal visible={!!interventionCameraLiveId} transparent animationType="slide" onRequestClose={() => setInterventionCameraLiveId(null)}>
        <View style={styles.guestBackdrop}>
          <View style={styles.guestSheet}>
            <View style={styles.guestHeader}>
              <View>
                <Text style={styles.guestTitle}>Intervention video</Text>
                <Text style={styles.guestSub}>
                  {interventionModalStatus === "accepted" ? "Vous etes accepte: votre camera part dans le live." : "Votre demande est envoyee au fournisseur."}
                </Text>
              </View>
              <Pressable accessibilityRole="button" onPress={() => setInterventionCameraLiveId(null)} style={styles.guestClose}>
                <Ionicons name="close" size={16} color="#FFFFFF" />
              </Pressable>
            </View>
            <View style={styles.guestCamera}>
              {interventionModalStatus === "accepted" ? (
                <View style={styles.guestBroadcastState}>
                  <View style={styles.guestBroadcastIcon}>
                    <Ionicons name="radio" size={24} color="#FFFFFF" />
                  </View>
                  <Text style={styles.guestBroadcastTitle}>Intervention en direct</Text>
                  <Text style={styles.guestBroadcastText}>Votre camera est envoyee dans le live principal. Le fournisseur et les spectateurs vous voient en co-host.</Text>
                </View>
              ) : cameraPermission?.granted ? (
                <CameraView style={StyleSheet.absoluteFillObject} facing={clientCameraFacing} mode="video" />
              ) : (
                <View style={styles.guestCameraEmpty}>
                  <Ionicons name="videocam-off-outline" size={32} color="rgba(255,255,255,0.7)" />
                  <Text style={styles.guestSub}>Camera non autorisee</Text>
                </View>
              )}
            </View>
            <View style={styles.guestActions}>
              <Pressable accessibilityRole="button" onPress={() => setClientCameraFacing((value) => (value === "front" ? "back" : "front"))} style={styles.guestAction}>
                <Ionicons name="camera-reverse-outline" size={18} color="#FFFFFF" />
                <Text style={styles.guestActionText}>{clientCameraFacing === "front" ? "Avant" : "Arriere"}</Text>
              </Pressable>
              <Pressable accessibilityRole="button" onPress={() => setClientMicEnabled((value) => !value)} style={[styles.guestAction, clientMicEnabled && styles.guestActionActive]}>
                <Ionicons name={clientMicEnabled ? "mic" : "mic-off"} size={18} color="#FFFFFF" />
                <Text style={styles.guestActionText}>{clientMicEnabled ? "Micro on" : "Micro off"}</Text>
              </Pressable>
            </View>
          </View>
        </View>
      </Modal>
    </SafeAreaView>
  );
}

function ActionItem({
  icon,
  label,
  onPress,
  badge,
  accent,
}: {
  icon: keyof typeof Ionicons.glyphMap;
  label: string;
  onPress: () => void;
  badge?: string;
  accent?: boolean;
}) {
  return (
    <Pressable accessibilityRole="button" onPress={onPress} style={styles.actionItem}>
      <View style={[styles.actionIconWrap, accent && styles.actionIconWrapAccent]}>
        <Ionicons name={icon} size={accent ? 18 : 16} color="#FFFFFF" />
        {badge ? (
          <View style={styles.actionBadge}>
            <Text style={styles.actionBadgeText}>{badge}</Text>
          </View>
        ) : null}
      </View>
      <Text style={styles.actionLabel}>{label}</Text>
    </Pressable>
  );
}

const PRODUCT_PANEL_WIDTH = 200;

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: "#070B14" },
  list: { flex: 1 },
  emptyState: { flex: 1, minHeight: 560, padding: 26, alignItems: "center", justifyContent: "center", gap: 12 },
  emptyIconWrap: { width: 84, height: 84, borderRadius: 28, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(168,85,247,0.14)", borderWidth: 1, borderColor: "rgba(168,85,247,0.32)" },
  emptyTitle: { fontWeight: "900", color: colors.text, fontSize: 16 },
  emptySubtitle: { fontWeight: "700", color: colors.textMuted, textAlign: "center", lineHeight: 18 },
  emptyActions: { flexDirection: "row", gap: 10, marginTop: 4 },
  emptyPrimaryBtn: { flexDirection: "row", alignItems: "center", gap: 6, paddingHorizontal: 14, paddingVertical: 10, borderRadius: 999, backgroundColor: ACCENT },
  emptySecondaryBtn: { flexDirection: "row", alignItems: "center", gap: 6, paddingHorizontal: 14, paddingVertical: 10, borderRadius: 999, backgroundColor: "rgba(255,255,255,0.10)", borderWidth: 1, borderColor: "rgba(255,255,255,0.14)" },
  emptyBtnText: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
  page: { flex: 1, backgroundColor: "#070B14", overflow: "hidden" },
  videoStage: { ...StyleSheet.absoluteFillObject, alignItems: "center", justifyContent: "center", zIndex: 0 },
  videoScrim: { ...StyleSheet.absoluteFillObject, backgroundColor: "rgba(0,0,0,0.34)" },
  videoFallback: { alignItems: "center", justifyContent: "center", gap: 6 },
  videoFallbackText: { color: "rgba(255,255,255,0.85)", fontWeight: "800", fontSize: 12 },
  clientCohostPill: { position: "absolute", right: 12, top: 132, zIndex: 24, alignItems: "center", backgroundColor: "rgba(236,72,153,0.88)", borderColor: "rgba(255,255,255,0.22)", borderRadius: 999, borderWidth: 1, flexDirection: "row", gap: 6, paddingHorizontal: 10, paddingVertical: 7 },
  clientCohostDot: { backgroundColor: "#22C55E", borderRadius: 4, height: 8, width: 8 },
  clientCohostText: { color: "#FFFFFF", fontSize: 10, fontWeight: "900" },
  topHeader: { position: "absolute", left: 10, right: 10, flexDirection: "row", alignItems: "center", gap: 6, zIndex: 20 },
  sellerBlock: { flexDirection: "row", alignItems: "center", gap: 6, flexShrink: 1, maxWidth: "48%" },
  avatar: { width: 30, height: 30, borderRadius: 15, alignItems: "center", justifyContent: "center" },
  avatarText: { color: "#FFFFFF", fontWeight: "900", fontSize: 13 },
  sellerCol: { flexShrink: 1 },
  sellerNameRow: { flexDirection: "row", alignItems: "center", gap: 3 },
  sellerName: { color: "#FFFFFF", fontWeight: "800", fontSize: 12, maxWidth: 130 },
  sellerFollowers: { color: "rgba(255,255,255,0.65)", fontWeight: "700", fontSize: 9 },
  followBtn: { flexDirection: "row", alignItems: "center", gap: 3, backgroundColor: ACCENT, paddingHorizontal: 10, paddingVertical: 5, borderRadius: 999 },
  followBtnOn: { backgroundColor: "rgba(255,255,255,0.18)" },
  followText: { color: "#FFFFFF", fontWeight: "800", fontSize: 11 },
  viewersPill: { flexDirection: "row", alignItems: "center", gap: 3, paddingHorizontal: 8, paddingVertical: 4, borderRadius: 999, backgroundColor: "rgba(0,0,0,0.42)", borderWidth: 1, borderColor: "rgba(255,255,255,0.12)", marginLeft: "auto" },
  viewersText: { color: "#FFFFFF", fontWeight: "800", fontSize: 10 },
  closeBtn: { width: 26, height: 26, borderRadius: 13, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(0,0,0,0.42)" },
  subHeader: { position: "absolute", left: 10, right: 10, flexDirection: "row", alignItems: "center", justifyContent: "space-between", zIndex: 18 },
  subHeaderLeft: { paddingHorizontal: 9, paddingVertical: 5, borderRadius: 999, backgroundColor: "rgba(0,0,0,0.42)", borderWidth: 1, borderColor: "rgba(255,255,255,0.12)" },
  subBadgeText: { color: "#FFFFFF", fontWeight: "800", fontSize: 11 },
  liveBadge: { flexDirection: "row", alignItems: "center", gap: 6, paddingHorizontal: 6, paddingVertical: 4, borderRadius: 6, backgroundColor: "rgba(0,0,0,0.45)" },
  liveBadgeLive: { backgroundColor: ACCENT, color: "#FFFFFF", fontWeight: "900", fontSize: 10, paddingHorizontal: 6, paddingVertical: 2, borderRadius: 4, overflow: "hidden" },
  liveBadgeTime: { color: "#FFFFFF", fontWeight: "800", fontSize: 10 },
  productsPanel: { position: "absolute", right: 8, bottom: 200, width: PRODUCT_PANEL_WIDTH, backgroundColor: PANEL_BG, borderRadius: 14, borderWidth: 1, borderColor: PANEL_BORDER, overflow: "hidden", zIndex: 18 },
  productsPanelCollapsed: { bottom: undefined as any, height: 38 },
  productsPanelHeader: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", paddingHorizontal: 10, paddingVertical: 8, borderBottomWidth: 1, borderBottomColor: PANEL_BORDER },
  productsPanelTitleRow: { flexDirection: "row", alignItems: "center", gap: 4 },
  productsPanelTitle: { color: "#FFFFFF", fontWeight: "900", fontSize: 12 },
  productsPanelHeaderRight: { flexDirection: "row", alignItems: "center", gap: 6 },
  eurChip: { flexDirection: "row", alignItems: "center", gap: 3, paddingHorizontal: 8, paddingVertical: 3, borderRadius: 999, backgroundColor: "#7C3AED" },
  eurChipText: { color: "#FFFFFF", fontWeight: "900", fontSize: 9 },
  cartChip: { minWidth: 22, paddingHorizontal: 6, paddingVertical: 3, borderRadius: 999, backgroundColor: ACCENT, alignItems: "center", justifyContent: "center" },
  cartChipText: { color: "#FFFFFF", fontWeight: "900", fontSize: 9 },
  productsScroll: { flex: 1 },
  productsScrollContent: { padding: 6, gap: 6 },
  productCard: { flexDirection: "row", alignItems: "center", gap: 6, padding: 6, borderRadius: 10, backgroundColor: "rgba(255,255,255,0.06)" },
  productCardPinned: { borderWidth: 1, borderColor: "rgba(250,204,21,0.42)", backgroundColor: "rgba(250,204,21,0.10)" },
  productCardSoldOut: { opacity: 0.72 },
  productThumb: { width: 38, height: 38, borderRadius: 8, alignItems: "center", justifyContent: "center", overflow: "hidden", backgroundColor: "rgba(255,255,255,0.06)" },
  productPinnedBadge: { position: "absolute", right: 2, top: 2, width: 15, height: 15, borderRadius: 8, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(0,0,0,0.62)" },
  productInfo: { flex: 1, gap: 1 },
  productTitle: { color: "#FFFFFF", fontWeight: "800", fontSize: 10, lineHeight: 12 },
  productPrice: { color: "#FFFFFF", fontWeight: "900", fontSize: 11 },
  productOldPrice: { color: "rgba(255,255,255,0.55)", fontWeight: "700", fontSize: 9, textDecorationLine: "line-through" },
  productStockText: { color: "rgba(255,255,255,0.62)", fontWeight: "800", fontSize: 8.5 },
  productStockTextDanger: { color: "#FCA5A5" },
  productCouponText: { color: "#FACC15", fontWeight: "900", fontSize: 8.5 },
  productAddBtn: { width: 24, height: 24, borderRadius: 12, backgroundColor: ACCENT, alignItems: "center", justifyContent: "center" },
  productAddBtnDisabled: { backgroundColor: "rgba(100,116,139,0.8)" },
  featuredAlert: { position: "absolute", left: 12, right: PRODUCT_PANEL_WIDTH + 18, top: 155, zIndex: 21, flexDirection: "row", alignItems: "center", gap: 8, padding: 9, borderRadius: 16, backgroundColor: "rgba(15,23,42,0.82)", borderWidth: 1, borderColor: "rgba(250,204,21,0.38)" },
  featuredAlertIcon: { width: 30, height: 30, borderRadius: 15, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(250,204,21,0.15)" },
  featuredAlertImg: { width: 34, height: 34, borderRadius: 9 },
  featuredAlertKicker: { color: "#FACC15", fontSize: 8.5, fontWeight: "900" },
  featuredAlertTitle: { color: "#FFFFFF", fontSize: 11, fontWeight: "900", marginTop: 1 },
  featuredAlertMeta: { color: "rgba(255,255,255,0.72)", fontSize: 9, fontWeight: "800", marginTop: 1 },
  cartToast: { position: "absolute", left: 12, right: 12, bottom: 176, zIndex: 24, flexDirection: "row", alignItems: "center", gap: 7, paddingHorizontal: 12, paddingVertical: 9, borderRadius: 999, backgroundColor: "rgba(15,23,42,0.88)", borderWidth: 1, borderColor: "rgba(255,255,255,0.14)" },
  cartToastText: { color: "#FFFFFF", flex: 1, fontSize: 11, fontWeight: "900" },
  pollCard: { position: "absolute", left: 10, right: PRODUCT_PANEL_WIDTH + 18, bottom: 366, zIndex: 16, gap: 7, padding: 9, borderRadius: 16, backgroundColor: "rgba(15,23,42,0.68)", borderWidth: 1, borderColor: "rgba(255,255,255,0.12)" },
  pollHead: { flexDirection: "row", alignItems: "center", gap: 5 },
  pollTitle: { color: "#FFFFFF", flex: 1, fontSize: 10.5, fontWeight: "900" },
  pollDone: { color: "#FACC15", fontSize: 8.5, fontWeight: "900" },
  pollToggle: { alignItems: "center", backgroundColor: "rgba(255,255,255,0.10)", borderRadius: 10, height: 20, justifyContent: "center", width: 20 },
  pollOptions: { flexDirection: "row", flexWrap: "wrap", gap: 6 },
  pollChip: { borderRadius: 999, paddingHorizontal: 9, paddingVertical: 5, backgroundColor: "rgba(255,255,255,0.08)", borderWidth: 1, borderColor: "rgba(255,255,255,0.10)" },
  pollChipActive: { backgroundColor: "rgba(236,72,153,0.28)", borderColor: "rgba(236,72,153,0.50)" },
  pollChipText: { color: "rgba(255,255,255,0.76)", fontSize: 8.8, fontWeight: "900" },
  pollChipTextActive: { color: "#FFFFFF" },
  heartsLayer: { position: "absolute", right: 18, bottom: 230, alignItems: "center", zIndex: 15 },
  reactionBurst: { position: "absolute" },
  heartsCount: { color: "#FFFFFF", fontWeight: "900", fontSize: 10, marginTop: 2 },
  effectDock: { position: "absolute", left: 10, bottom: 178, zIndex: 17, flexDirection: "row", gap: 7 },
  effectChip: { alignItems: "center", backgroundColor: "rgba(15,23,42,0.72)", borderColor: "rgba(255,255,255,0.12)", borderRadius: 999, borderWidth: 1, flexDirection: "row", gap: 5, paddingHorizontal: 10, paddingVertical: 7 },
  effectChipText: { color: "#FFFFFF", fontSize: 9.5, fontWeight: "900" },
  chatList: { position: "absolute", left: 10, right: PRODUCT_PANEL_WIDTH + 18, bottom: 218, gap: 6, zIndex: 16 },
  chatMsgRow: { flexDirection: "row", alignItems: "center", gap: 6 },
  chatAvatar: { width: 22, height: 22, borderRadius: 11, alignItems: "center", justifyContent: "center" },
  chatAvatarText: { color: "#FFFFFF", fontWeight: "900", fontSize: 10 },
  chatMsgCol: { flex: 1, gap: 1 },
  chatUserRow: { flexDirection: "row", alignItems: "center", gap: 4 },
  chatMiniBadge: { borderRadius: 4, backgroundColor: "rgba(236,72,153,0.88)", paddingHorizontal: 4, paddingVertical: 1 },
  chatMiniBadgeText: { color: "#FFFFFF", fontSize: 7.5, fontWeight: "900" },
  chatMsgUser: { color: "#FFFFFF", fontWeight: "900", fontSize: 10 },
  chatMsgText: { color: "rgba(255,255,255,0.85)", fontWeight: "600", fontSize: 10 },
  bottomBar: { position: "absolute", left: 0, right: 0, bottom: 0, paddingHorizontal: 10, paddingTop: 8, gap: 8, zIndex: 22 },
  inputRow: { flexDirection: "row", alignItems: "center", gap: 6, paddingHorizontal: 12, paddingVertical: 8, borderRadius: 999, backgroundColor: "rgba(0,0,0,0.55)", borderWidth: 1, borderColor: "rgba(255,255,255,0.10)" },
  input: { flex: 1, color: "#FFFFFF", fontWeight: "600", fontSize: 12, paddingVertical: 0 },
  inputLikeBtn: { width: 26, height: 26, borderRadius: 13, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(255,255,255,0.10)" },
  actionsRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", paddingHorizontal: 4 },
  actionItem: { alignItems: "center", gap: 4, flex: 1 },
  actionIconWrap: { width: 34, height: 34, borderRadius: 17, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(255,255,255,0.10)" },
  actionIconWrapAccent: { backgroundColor: ACCENT, width: 40, height: 40, borderRadius: 20 },
  actionBadge: { position: "absolute", top: -4, right: -4, minWidth: 16, height: 16, paddingHorizontal: 4, borderRadius: 8, backgroundColor: ACCENT, alignItems: "center", justifyContent: "center" },
  actionBadgeText: { color: "#FFFFFF", fontWeight: "900", fontSize: 9 },
  actionLabel: { color: "#FFFFFF", fontWeight: "700", fontSize: 10 },
  footerBanner: { flexDirection: "row", alignItems: "center", justifyContent: "space-around", paddingVertical: 8, paddingHorizontal: 10, borderRadius: 12, backgroundColor: "rgba(124,58,237,0.18)", borderWidth: 1, borderColor: "rgba(124,58,237,0.32)" },
  footerItem: { flexDirection: "row", alignItems: "center", gap: 4, flexShrink: 1 },
  footerText: { color: "#FFFFFF", fontWeight: "700", fontSize: 10, flexShrink: 1 },
  footerDivider: { width: 1, height: 14, backgroundColor: "rgba(255,255,255,0.18)" },
  currencyBackdrop: { flex: 1, backgroundColor: "rgba(4,6,10,0.55)", alignItems: "center", justifyContent: "center", padding: 24 },
  currencySheet: { width: "100%", maxWidth: 340, backgroundColor: "rgba(11,17,24,0.98)", borderRadius: 18, padding: 16, borderWidth: 1, borderColor: "rgba(148,163,184,0.16)" },
  currencyTitle: { color: "#FFFFFF", fontSize: 14, fontWeight: "900", marginBottom: 12 },
  currencyRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 8, paddingHorizontal: 10, borderRadius: 12, marginBottom: 4 },
  currencyRowActive: { backgroundColor: "rgba(124,58,237,0.16)", borderWidth: 1, borderColor: "rgba(124,58,237,0.40)" },
  currencySymbolBox: { width: 38, height: 30, borderRadius: 8, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(124,58,237,0.20)" },
  currencySymbolText: { color: "#A855F7", fontSize: 11, fontWeight: "900" },
  currencyCode: { color: "#F8FAFC", fontSize: 12.5, fontWeight: "900" },
  currencyLabel: { color: "rgba(255,255,255,0.55)", fontSize: 10.5, fontWeight: "700" },
  productSheetBackdrop: { flex: 1, backgroundColor: "rgba(2,6,23,0.55)", justifyContent: "flex-end" },
  productSheet: { backgroundColor: "rgba(10,14,28,0.98)", borderTopLeftRadius: 24, borderTopRightRadius: 24, borderColor: "rgba(236,72,153,0.28)", borderWidth: 1, gap: 14, padding: 14 },
  productSheetHandle: { alignSelf: "center", width: 42, height: 4, borderRadius: 999, backgroundColor: "rgba(255,255,255,0.22)" },
  productSheetTop: { flexDirection: "row", alignItems: "center", gap: 11 },
  productSheetImageWrap: { width: 76, height: 76, borderRadius: 16, alignItems: "center", justifyContent: "center", overflow: "hidden", backgroundColor: "rgba(255,255,255,0.07)", borderWidth: 1, borderColor: "rgba(255,255,255,0.10)" },
  productSheetKicker: { color: "#FACC15", fontSize: 9.5, fontWeight: "900", textTransform: "uppercase" },
  productSheetTitle: { color: "#FFFFFF", fontSize: 15, fontWeight: "900", marginTop: 3, lineHeight: 19 },
  productSheetPrice: { color: "#FFFFFF", fontSize: 17, fontWeight: "900", marginTop: 4 },
  productSheetStock: { color: "rgba(255,255,255,0.68)", fontSize: 10.5, fontWeight: "800", marginTop: 2 },
  productSheetStockDanger: { color: "#FCA5A5" },
  productSheetClose: { alignItems: "center", backgroundColor: "rgba(255,255,255,0.10)", borderRadius: 15, height: 30, justifyContent: "center", width: 30 },
  flashDealRow: { alignItems: "center", borderRadius: 15, backgroundColor: "rgba(250,204,21,0.09)", borderColor: "rgba(250,204,21,0.22)", borderWidth: 1, flexDirection: "row", gap: 9, padding: 10 },
  flashDealIcon: { alignItems: "center", backgroundColor: "rgba(250,204,21,0.16)", borderRadius: 12, height: 30, justifyContent: "center", width: 30 },
  flashDealTitle: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
  flashDealText: { color: "rgba(255,255,255,0.68)", fontSize: 9.5, fontWeight: "800", marginTop: 2 },
  flashDealCoupon: { color: "#FACC15", fontSize: 10, fontWeight: "900" },
  variantBlock: { gap: 8 },
  variantTitle: { color: "#FFFFFF", fontSize: 12, fontWeight: "900" },
  variantRow: { gap: 8, paddingRight: 8 },
  variantChip: { minWidth: 112, borderRadius: 14, paddingHorizontal: 11, paddingVertical: 9, backgroundColor: "rgba(255,255,255,0.07)", borderWidth: 1, borderColor: "rgba(255,255,255,0.10)" },
  variantChipActive: { backgroundColor: "rgba(236,72,153,0.18)", borderColor: "rgba(236,72,153,0.48)" },
  variantChipDisabled: { opacity: 0.48 },
  variantChipTitle: { color: "rgba(255,255,255,0.86)", fontSize: 11, fontWeight: "900" },
  variantChipTitleActive: { color: "#FFFFFF" },
  variantChipSub: { color: "rgba(255,255,255,0.56)", fontSize: 9.5, fontWeight: "800", marginTop: 2 },
  liveCheckoutCard: { gap: 8, borderRadius: 16, padding: 12, backgroundColor: "rgba(255,255,255,0.05)", borderWidth: 1, borderColor: "rgba(255,255,255,0.10)" },
  liveCheckoutTitle: { color: "#FFFFFF", fontSize: 12, fontWeight: "900" },
  liveCheckoutInput: { borderRadius: 14, borderWidth: 1, borderColor: "rgba(255,255,255,0.10)", backgroundColor: "rgba(2,6,23,0.55)", color: "#FFFFFF", fontSize: 11, fontWeight: "700", paddingHorizontal: 12, paddingVertical: 11 },
  liveOperatorRow: { flexDirection: "row", gap: 8, flexWrap: "wrap" },
  liveOperatorChip: { paddingHorizontal: 12, paddingVertical: 8, borderRadius: 999, backgroundColor: "rgba(255,255,255,0.08)", borderWidth: 1, borderColor: "rgba(255,255,255,0.10)" },
  liveOperatorChipActive: { backgroundColor: "rgba(236,72,153,0.18)", borderColor: "rgba(236,72,153,0.42)" },
  liveOperatorText: { color: "rgba(255,255,255,0.74)", fontSize: 10.5, fontWeight: "800" },
  liveOperatorTextActive: { color: "#FFFFFF" },
  liveQuoteBox: { gap: 6, borderRadius: 14, padding: 10, backgroundColor: "rgba(124,58,237,0.10)", borderWidth: 1, borderColor: "rgba(124,58,237,0.18)" },
  liveQuoteRow: { flexDirection: "row", justifyContent: "space-between", gap: 12 },
  liveQuoteLabel: { color: "rgba(255,255,255,0.68)", fontSize: 10, fontWeight: "800" },
  liveQuoteValue: { color: "#FFFFFF", fontSize: 10.5, fontWeight: "900" },
  liveQuoteHint: { color: "rgba(255,255,255,0.60)", fontSize: 9.5, fontWeight: "700" },
  liveQuoteError: { color: "#FCA5A5" },
  liveQuoteTotalRow: { marginTop: 4, paddingTop: 8, borderTopWidth: 1, borderTopColor: "rgba(255,255,255,0.08)" },
  liveQuoteTotalLabel: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
  liveQuoteTotalValue: { color: "#FACC15", fontSize: 12, fontWeight: "900" },
  productSheetActions: { flexDirection: "row", gap: 10 },
  productSheetSecondary: { flex: 1, flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 7, borderRadius: 16, paddingVertical: 13, backgroundColor: "rgba(255,255,255,0.10)", borderWidth: 1, borderColor: "rgba(255,255,255,0.12)" },
  productSheetPrimary: { flex: 1.15, flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 7, borderRadius: 16, paddingVertical: 13, backgroundColor: ACCENT, borderWidth: 1, borderColor: "rgba(255,255,255,0.16)" },
  productSheetDisabled: { opacity: 0.5 },
  productSheetBtnText: { color: "#FFFFFF", fontSize: 11.5, fontWeight: "900" },
  livePaymentHeader: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", paddingHorizontal: 14, paddingVertical: 12, backgroundColor: "rgba(11,17,24,0.98)", borderBottomWidth: 1, borderBottomColor: "rgba(255,255,255,0.08)" },
  livePaymentTitle: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
  livePaymentSub: { color: "rgba(255,255,255,0.62)", fontSize: 10.5, fontWeight: "700", marginTop: 2 },
  guestBackdrop: { flex: 1, backgroundColor: "rgba(2,6,23,0.62)", justifyContent: "flex-end" },
  guestSheet: { backgroundColor: "rgba(11,17,24,0.98)", borderTopLeftRadius: 22, borderTopRightRadius: 22, borderColor: "rgba(236,72,153,0.30)", borderWidth: 1, gap: 12, padding: 14 },
  guestHeader: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
  guestTitle: { color: "#FFFFFF", fontSize: 15, fontWeight: "900" },
  guestSub: { color: "rgba(255,255,255,0.65)", fontSize: 10.5, fontWeight: "700", marginTop: 2 },
  guestClose: { width: 30, height: 30, borderRadius: 15, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(255,255,255,0.10)" },
  guestCamera: { aspectRatio: 9 / 14, maxHeight: 420, borderRadius: 18, overflow: "hidden", backgroundColor: "#030712", borderWidth: 1, borderColor: "rgba(255,255,255,0.10)" },
  guestCameraEmpty: { flex: 1, alignItems: "center", justifyContent: "center", gap: 8 },
  guestBroadcastState: { flex: 1, alignItems: "center", justifyContent: "center", gap: 10, padding: 24 },
  guestBroadcastIcon: { width: 58, height: 58, borderRadius: 29, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(236,72,153,0.82)", borderWidth: 1, borderColor: "rgba(255,255,255,0.22)" },
  guestBroadcastTitle: { color: "#FFFFFF", fontSize: 15, fontWeight: "900", textAlign: "center" },
  guestBroadcastText: { color: "rgba(255,255,255,0.70)", fontSize: 11, fontWeight: "800", lineHeight: 16, textAlign: "center" },
  guestLivePill: { alignItems: "center", backgroundColor: "rgba(236,72,153,0.88)", borderRadius: 999, flexDirection: "row", gap: 5, left: 10, paddingHorizontal: 10, paddingVertical: 6, position: "absolute", top: 10 },
  guestLivePillText: { color: "#FFFFFF", fontSize: 10, fontWeight: "900" },
  guestActions: { flexDirection: "row", gap: 10 },
  guestAction: { flex: 1, flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 7, borderRadius: 14, paddingVertical: 12, backgroundColor: "rgba(255,255,255,0.10)", borderWidth: 1, borderColor: "rgba(255,255,255,0.12)" },
  guestActionActive: { backgroundColor: "rgba(236,72,153,0.28)", borderColor: "rgba(236,72,153,0.45)" },
  guestActionText: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
  productStockTextWarning: { color: "#FACC15", fontWeight: "500" },
  tickerBand: { flexDirection: "row", alignItems: "center", overflow: "hidden", backgroundColor: "rgba(250,204,21,0.10)", borderRadius: 6, paddingHorizontal: 8, paddingVertical: 4, marginBottom: 6 },
  tickerText: { color: "#FACC15", fontSize: 10, fontWeight: "500" },
});
