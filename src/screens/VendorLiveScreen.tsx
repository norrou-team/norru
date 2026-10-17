import React, { useEffect, useMemo, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
  Animated,
  Alert,
  Image,
  Modal,
  Pressable,
  ScrollView,
  Share,
  StyleSheet,
  Switch,
  Text,
  TextInput,
  useWindowDimensions,
  View,
} from "react-native";
import { CameraView, useCameraPermissions, useMicrophonePermissions, type CameraType } from "expo-camera";
import { LinearGradient } from "expo-linear-gradient";
import { useSafeAreaInsets } from "react-native-safe-area-context";

import { useAuth } from "../auth/AuthContext";
import {
  activateLiveEffect,
  createLiveClip,
  endLiveEvent,
  getLiveEvent,
  getLiveReport,
  getLiveStats,
  listLiveModerators,
  moderateLiveComment,
  setLiveModerator,
  setLiveAnimator,
  vendorLivePing,
  listVendorLiveProducts,
  pinLiveProduct,
  removeLiveProduct,
  runLiveAiModeration,
  saveLiveEvent,
  saveLiveVariants,
  saveLiveAmbassador,
  sendLiveComment,
  setInterventionMedia,
  startLiveFlashDrop,
  updateLiveIntervention,
  type LiveCommerceComment,
  type LiveCommerceEvent,
  type LiveCommerceProduct,
  type LiveInterventionRequest,
  type LiveModerator,
  type LiveReport,
  type LiveProductVariant,
  type LiveVariantProduct,
} from "../api/liveCommerce";
import { useTheme } from "../context/ThemeContext";
import { formatInCurrency, toUsdAmount, type DisplayCurrency } from "../context/CurrencyContext";
import LiveVideoPlayer from "../modules/live/components/LiveVideoPlayer";
import { liveCommentToChat } from "../modules/live/chatMapping";
import { LiveChatPanel, LiveComposer, type LiveChatMessage } from "../modules/live/components/LiveChatPanel";
import { FloatingReaction } from "../modules/live/components/FloatingReaction";
import { LiveCommentLauncher, LiveCommentModal } from "../modules/live/components/LiveCommentModal";
import { apiPostJson } from "../api/http";
import { endpoints } from "../api/endpoints";
import { useKeyboardOffset } from "../modules/live/hooks/useKeyboardOffset";
import LiveCouponPanel from "../modules/live/components/LiveCouponPanel";
import ModeratorPanel from "../modules/live/components/ModeratorPanel";
import { endLiveSession } from "../modules/live/services/liveService";

type Props = {
  liveId?: number | null;
  onEndLive?: () => void;
};

type LiveStat = {
  key: string;
  label: string;
  value: string;
  delta: string;
  positive: boolean;
};

type LiveProduct = {
  /** false : produit hors ligne dans la boutique, donc invisible et non achetable pour les clients. */
  online?: boolean;
  liveProductId?: number;
  id: number;
  name: string;
  price: string;
  oldPrice: string;
  stock: number;
  image: string;
  category?: string;
  active: boolean;
  featured?: boolean;
  isActive?: boolean;
  variantsCount?: number;
  variantSummary?: string;
  variants?: LiveProductVariant[];
  priceLive?: string;
  stockLive?: string;
  couponCode?: string;
  coupon?: LiveCommerceProduct["coupon"];
};

type ChatItem = {
  id: string;
  name: string;
  badge: "VIP" | "Client" | "Moderateur" | "Fournisseur" | "Admin" | "Acheteur";
  message: string;
  avatar: string;
};

type ProductManagerMode = "products" | "coupon" | "stats" | "settings" | null;

type ProductDraft = {
  price_live: string;
  stock_live: string;
  coupon_code: string;
  variants?: Record<string, { color_id: number; size_id: number; price_live: string; stock_live: string; active: boolean }>;
};

function formatElapsed(secs: number): string {
  const h = Math.floor(secs / 3600);
  const m = Math.floor((secs % 3600) / 60);
  const s = Math.floor(secs % 60);
  return `${String(h).padStart(2, "0")}:${String(m).padStart(2, "0")}:${String(s).padStart(2, "0")}`;
}

/** Prix dans la devise réelle du produit, au MÊME format que chez le client (seuls le franc et le dollar existent). */
function priceLabel(value: number | null | undefined, currency?: string | null): string {
  const code: DisplayCurrency = String(currency || "CDF").toUpperCase() === "USD" ? "USD" : "CDF";
  return formatInCurrency(toUsdAmount(Number(value ?? 0), code), code);
}

function mapApiProduct(product: LiveCommerceProduct): LiveProduct {
  return {
    liveProductId: product.live_product_id,
    id: product.id,
    name: product.title,
    price: priceLabel(product.promo_price ?? product.price_live ?? product.price, product.currency),
    oldPrice: product.old_price ? priceLabel(product.old_price, product.currency) : "",
    online: product.online !== false,
    stock: product.stock_live ?? product.stock ?? 0,
    image: product.image_url || "https://images.unsplash.com/photo-1573461160327-b450ce3d8e7f?auto=format&fit=crop&w=600&q=70",
    category: product.category || "Catalogue",
    active: true,
    featured: !!product.is_pinned,
    isActive: product.is_active !== false,
    variantsCount: product.variants_count ?? product.variants?.length ?? 0,
    variantSummary: product.variant_summary || (product.variants_count || product.variants?.length ? `${product.variants_count ?? product.variants?.length} variantes` : ""),
    variants: product.variants || [],
    priceLive: product.price_live !== null && product.price_live !== undefined ? String(product.price_live) : product.promo_price !== null && product.promo_price !== undefined ? String(product.promo_price) : "",
    stockLive: product.stock_live !== null && product.stock_live !== undefined ? String(product.stock_live) : "",
    couponCode: product.coupon_code || "",
    coupon: product.coupon ?? null,
  };
}

function mapVariantProduct(product: LiveVariantProduct): LiveProduct {
  return {
    liveProductId: product.live_product_id,
    id: product.product_id,
    name: product.title,
    price: priceLabel(product.price_live ?? product.base_price, (product as { currency?: string }).currency),
    oldPrice: product.old_price ? priceLabel(product.old_price, (product as { currency?: string }).currency) : "",
    stock: product.stock_live ?? product.base_stock ?? 0,
    image: product.image_url || "https://images.unsplash.com/photo-1573461160327-b450ce3d8e7f?auto=format&fit=crop&w=600&q=70",
    category: "Live",
    active: true,
    featured: !!product.is_pinned,
    isActive: true,
    variantsCount: product.variants?.length ?? 0,
    variantSummary: product.variants?.length ? `${product.variants.length} variantes live` : "",
    variants: product.variants || [],
    priceLive: product.price_live !== null && product.price_live !== undefined ? String(product.price_live) : "",
    stockLive: product.stock_live !== null && product.stock_live !== undefined ? String(product.stock_live) : "",
    couponCode: product.coupon_code || "",
  };
}

function productDraftKey(product: LiveProduct): number {
  return product.liveProductId ?? product.id;
}

function draftFromProduct(product: LiveProduct): ProductDraft {
  const variants: ProductDraft["variants"] = {};
  (product.variants || []).forEach((variant) => {
    variants[variant.variant_key] = {
      color_id: variant.color_id,
      size_id: variant.size_id,
      price_live: variant.price_live !== null && variant.price_live !== undefined ? String(variant.price_live) : product.priceLive || "",
      stock_live: variant.stock_live !== null && variant.stock_live !== undefined ? String(variant.stock_live) : product.stockLive || String(product.stock),
      active: variant.active !== false,
    };
  });
  return {
    price_live: product.priceLive || "",
    stock_live: product.stockLive || String(product.stock),
    coupon_code: product.couponCode || "",
    variants,
  };
}

function mergeProductDrafts(prev: Record<number, ProductDraft>, list: LiveProduct[]) {
  const next = { ...prev };
  list.forEach((product) => {
    const key = productDraftKey(product);
    if (!next[key]) next[key] = draftFromProduct(product);
  });
  return next;
}

export default function VendorLiveScreen({ liveId, onEndLive }: Props) {
  const { sessionId, user } = useAuth();
  const insets = useSafeAreaInsets();
  const [cameraPermission, requestCameraPermission] = useCameraPermissions();
  const [microphonePermission, requestMicrophonePermission] = useMicrophonePermissions();
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);

  const [live, setLive] = useState<LiveCommerceEvent | null>(null);
  const [liveComments, setLiveComments] = useState<LiveCommerceComment[]>([]);
  const startRef = useRef(Date.now());
  const [finalElapsed, setFinalElapsed] = useState(0);
  const getElapsed = () => Math.max(0, Math.floor((Date.now() - startRef.current) / 1000));
  const [viewers, setViewers] = useState(0);
  const [sales, setSales] = useState(0);
  const [orders, setOrders] = useState(0);
  const [likes, setLikes] = useState(0);
  const [shares, setShares] = useState(0);
  const [cartAdds, setCartAdds] = useState(0);
  const [productClicks, setProductClicks] = useState(0);
  const [couponsUsed, setCouponsUsed] = useState(0);
  const [follows, setFollows] = useState(0);
  const [products, setProducts] = useState<LiveProduct[]>([]);
  const [catalogProducts, setCatalogProducts] = useState<LiveProduct[]>([]);
  const [interventions, setInterventions] = useState<LiveInterventionRequest[]>([]);
  const [productManagerMode, setProductManagerMode] = useState<ProductManagerMode>(null);
  const [managerDrafts, setManagerDrafts] = useState<Record<number, ProductDraft>>({});
  const [managerSavingId, setManagerSavingId] = useState<number | null>(null);
  const [highlightNotice, setHighlightNotice] = useState<LiveProduct | null>(null);
  const [cameraEnabled, setCameraEnabled] = useState(true);
  const [cameraFacing, setCameraFacing] = useState<CameraType>("back");
  const [micEnabled, setMicEnabled] = useState(true);
  const rootRef = useRef<View | null>(null);
  const [commentOpen, setCommentOpen] = useState(false);
  const { offset: kbOffsetRaw, visible: kbVisibleRaw } = useKeyboardOffset(rootRef);
  const kbVisible = kbVisibleRaw && !commentOpen;
  const kbOffset = kbVisible ? kbOffsetRaw : 0;
  const { height: winH } = useWindowDimensions();
  const [moreOpen, setMoreOpen] = useState(false);
  const [modPanelOpen, setModPanelOpen] = useState(false);
  const [guestsOpen, setGuestsOpen] = useState(false);
  const [ended, setEnded] = useState(false);
  const [report, setReport] = useState<LiveReport | null>(null);
  const [pinnedComment, setPinnedComment] = useState<{ id: string; user: string; message: string } | null>(null);
  const [moderatorsOpen, setModeratorsOpen] = useState(false);
  const [moderators, setModerators] = useState<LiveModerator[]>([]);
  const [animators, setAnimators] = useState<LiveModerator[]>([]);
  const [presentPeople, setPresentPeople] = useState<LiveModerator[]>([]);
  const [dropEndsAt, setDropEndsAt] = useState(0);
  const [beautyEnabled, setBeautyEnabled] = useState(false);
  const [aiModerationLabel, setAiModerationLabel] = useState("Pret");
  // Cœurs envoyés par les spectateurs : ils montent sur l'écran du fournisseur en direct.
  const [hearts, setHearts] = useState<Array<{ id: string; color: string }>>([]);
  const prevLikes = useRef<number | null>(null);
  // Programme ambassadeur (réduction pour l'acheteur, commission pour le spectateur qui partage).
  const [ambassadorOpen, setAmbassadorOpen] = useState(false);
  const [ambDraft, setAmbDraft] = useState({ enabled: false, discount: 5, commission: 5 });
  const [ambSaving, setAmbSaving] = useState(false);

  useEffect(() => {
    if (!liveId) return;
    let mounted = true;
    const load = async () => {
      const res = await getLiveEvent(liveId, { sessionId, timeoutMs: 9000 });
      if (!mounted || !res.ok || !res.data.success) return;
      const nextLive = res.data.live;
      const mappedProducts = (nextLive.products || []).map(mapApiProduct);
      setLive(nextLive);
      if (nextLive.started_at) {
        const t = Date.parse(String(nextLive.started_at).replace(" ", "T"));
        const age = Date.now() - t;
        if (Number.isFinite(t) && age >= 0 && age < 12 * 3600 * 1000) startRef.current = t;
      }
      setLiveComments(nextLive.comments || []);
      setPinnedComment(nextLive.pinned_comment ?? null);
      setInterventions(nextLive.intervention_requests || []);
      setProducts(mappedProducts);
      setManagerDrafts((prev) => mergeProductDrafts(prev, mappedProducts));
      setViewers(nextLive.stats?.viewers ?? 0);
      setLikes(nextLive.stats?.likes ?? 0);
      setOrders(nextLive.stats?.orders ?? 0);
      setSales(nextLive.stats?.revenue ?? nextLive.stats?.sales ?? 0);
      setShares(nextLive.stats?.shares ?? 0);
      setCartAdds(nextLive.stats?.cart_adds ?? 0);
      setProductClicks(nextLive.stats?.product_clicks ?? 0);
      setCouponsUsed(nextLive.stats?.coupons_used ?? 0);
      setFollows(nextLive.stats?.follows ?? 0);
    };
    void load();
    const t = setInterval(async () => {
      const res = await getLiveStats(liveId, { sessionId, timeoutMs: 6000 });
      if (!mounted || !res.ok || !res.data.success) return;
      setViewers(res.data.stats.viewers);
      setLikes(res.data.stats.likes);
      setOrders(res.data.stats.orders);
      setSales(res.data.stats.revenue ?? res.data.stats.sales);
      setShares(res.data.stats.shares ?? 0);
      setCartAdds(res.data.stats.cart_adds ?? 0);
      setProductClicks(res.data.stats.product_clicks ?? 0);
      setCouponsUsed(res.data.stats.coupons_used ?? 0);
      setFollows(res.data.stats.follows ?? 0);
      const incoming = res.data.comments;
      if (incoming) setLiveComments((prev) => (prev.length === incoming.length && prev[prev.length - 1]?.id === incoming[incoming.length - 1]?.id ? prev : incoming));
      if (res.data.intervention_requests) {
        const next = res.data.intervention_requests;
        setInterventions((prev) => (JSON.stringify(prev) === JSON.stringify(next) ? prev : next));
      }
    }, 4500);
    return () => {
      mounted = false;
      clearInterval(t);
    };
  }, [liveId, sessionId]);

  useEffect(() => {
    if (!sessionId) return;
    let mounted = true;
    listVendorLiveProducts(
      { boutique_id: user?.boutique_id ?? undefined, active_only: false, include_variants: true, limit: 2000 },
      { sessionId, timeoutMs: 9000 }
    ).then((res) => {
      if (!mounted || !res.ok || !res.data.success) return;
      const mappedProducts = (res.data.products || []).map(mapApiProduct);
      setCatalogProducts(mappedProducts);
    });
    return () => {
      mounted = false;
    };
  }, [sessionId, user?.boutique_id]);

  // Autorisations caméra + micro dès l'ouverture du studio : le vendeur est tout de suite en image.
  useEffect(() => {
    if (!liveId) return;
    let mounted = true;
    (async () => {
      const cam = cameraPermission?.granted ? cameraPermission : await requestCameraPermission();
      const mic = microphonePermission?.granted ? microphonePermission : await requestMicrophonePermission();
      if (!mounted) return;
      setCameraEnabled(!!cam.granted);
      setMicEnabled(!!mic.granted);
    })();
    return () => { mounted = false; };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [liveId]);

  const livePulse = useRef(new Animated.Value(1)).current;
  useEffect(() => {
    Animated.loop(
      Animated.sequence([
        Animated.timing(livePulse, { toValue: 1.6, duration: 600, useNativeDriver: true }),
        Animated.timing(livePulse, { toValue: 1, duration: 600, useNativeDriver: true }),
      ])
    ).start();
  }, [livePulse]);

  const stats: LiveStat[] = useMemo(
    () => [
      { key: "sales", label: "Ventes", value: `${sales.toLocaleString("fr-FR")} EUR`, delta: `${orders} commandes`, positive: orders > 0 },
      { key: "orders", label: "Commandes", value: String(orders), delta: `${cartAdds} paniers`, positive: cartAdds > 0 },
      { key: "viewers", label: "Spectateurs", value: viewers >= 1000 ? `${(viewers / 1000).toFixed(1)}K` : String(viewers), delta: "temps reel", positive: viewers > 0 },
      { key: "likes", label: "Likes", value: likes >= 1000 ? `${(likes / 1000).toFixed(1)}K` : String(likes), delta: `${shares} partages`, positive: likes > 0 },
      { key: "shares", label: "Partages", value: String(shares), delta: `${productClicks} clics`, positive: shares > 0 },
      { key: "cart", label: "Paniers", value: String(cartAdds), delta: `${orders} achats`, positive: cartAdds > 0 },
      { key: "clicks", label: "Clics produit", value: String(productClicks), delta: "produits live", positive: productClicks > 0 },
      { key: "coupons", label: "Coupons", value: String(couponsUsed), delta: "instantanes", positive: couponsUsed > 0 },
      { key: "follows", label: "Nouveaux suivis", value: String(follows), delta: "abonnes live", positive: follows > 0 },
    ],
    [cartAdds, couponsUsed, follows, likes, orders, productClicks, sales, shares, viewers]
  );

  const featuredProduct = products.find((p) => p.featured) || products[0] || null;

  useEffect(() => {
    const prev = prevLikes.current;
    prevLikes.current = likes;
    if (prev == null || likes <= prev) return;
    const colors = ["#FF3B5C", "#FF6B81", "#C8441A", "#FF8A3D", "#F43F5E"];
    const n = Math.min(10, likes - prev);
    const timers = Array.from({ length: n }, (_, i) => setTimeout(() => {
      setHearts((cur) => [...cur.slice(-14), { id: `h-${Date.now()}-${i}-${Math.random()}`, color: colors[i % colors.length] }]);
    }, i * 140));
    return () => timers.forEach(clearTimeout);
  }, [likes]);

  const ambLoadedFor = useRef<number | null>(null);
  useEffect(() => {
    if (!live?.id || ambLoadedFor.current === live.id || !live.ambassador) return;
    ambLoadedFor.current = live.id;
    setAmbDraft({ enabled: !!live.ambassador.enabled, discount: Number(live.ambassador.discount_percent) || 5, commission: Number(live.ambassador.commission_percent) || 5 });
  }, [live]);

  const saveAmbassador = async (next = ambDraft) => {
    if (!liveId) return;
    setAmbSaving(true);
    const res = await saveLiveAmbassador(liveId, { enabled: next.enabled, discount_percent: next.discount, commission_percent: next.commission }, { sessionId, timeoutMs: 8000 });
    setAmbSaving(false);
    if (res.ok && res.data.success && res.data.ambassador) {
      setAmbDraft({ enabled: res.data.ambassador.enabled, discount: res.data.ambassador.discount_percent, commission: res.data.ambassador.commission_percent });
      setAmbassadorOpen(false);
      return;
    }
    Alert.alert("Programme ambassadeur", "Enregistrement impossible pour le moment. Réessayez.");
  };
  const acceptedCohosts = interventions.filter((item) => item.status === "accepted");
  const livePilot = useMemo(() => {
    const linked = products.length;
    const catalog = catalogProducts.length || linked;
    const variants = products.reduce((total, product) => total + (product.variantsCount || 0), 0);
    const stockRisk = products.filter((product) => product.stock <= 3).length;
    return {
      coverage: catalog ? Math.round((linked / catalog) * 100) : 0,
      variants,
      stockRisk,
    };
  }, [catalogProducts.length, products]);
  const chatMessages: LiveChatMessage[] = useMemo(() => liveComments.slice(-80).map(liveCommentToChat), [liveComments]);

  const pendingGuests = interventions.filter((item) => item.status === "pending" || item.status === "waiting").length;

  /** Met un produit en ligne dans la boutique (interrupteur « en ligne » du vendeur) : il devient visible et achetable. */
  const setProductOnline = async (id: number) => {
    const res = await apiPostJson<{ success?: boolean; error?: string }>(endpoints.products.productsAdmin.path, { action: "toggle_active", active: 1, product_id: id, seller_id: live?.boutique_id }, { sessionId, timeoutMs: 8000 });
    if (!res.ok || !res.data?.success) {
      Alert.alert("Mise en ligne impossible", res.ok ? res.data?.error || "Réessayez dans un instant." : res.error);
      return false;
    }
    setProducts((prev) => prev.map((p) => (p.id === id ? { ...p, online: true } : p)));
    return true;
  };

  /** Présenter : si le produit est hors ligne, le vendeur est prévenu (sinon les clients ne voient rien changer). */
  const presentProduct = (id: number) => {
    const product = products.find((p) => p.id === id);
    if (product && product.online === false) {
      Alert.alert(
        "Produit hors ligne",
        `« ${product.name} » est hors ligne dans votre boutique : vos clients ne le voient pas et ne peuvent pas l'acheter.`,
        [
          { text: "Annuler", style: "cancel" },
          { text: "Mettre en ligne et présenter", onPress: () => { void setProductOnline(id).then((ok) => { if (ok) void toggleProduct(id); }); } },
        ],
      );
      return;
    }
    void toggleProduct(id);
  };

  const toggleProduct = async (id: number) => {
    const product = products.find((p) => p.id === id) || catalogProducts.find((p) => p.id === id) || null;
    if (product) {
      setHighlightNotice(product);
      setTimeout(() => setHighlightNotice((current) => (current?.id === product.id ? null : current)), 2600);
    }
    setProducts((prev) => prev.map((p) => (p.id === id ? { ...p, active: true, featured: true } : { ...p, featured: false })));
    if (!liveId) return;
    const res = await pinLiveProduct(liveId, id, { sessionId, timeoutMs: 6000 });
    if (res.ok && res.data.success) {
      const mappedProducts = (res.data.products || []).map(mapApiProduct);
      setProducts(mappedProducts);
      setManagerDrafts((prev) => mergeProductDrafts(prev, mappedProducts));
    }
  };

  /** Active ou coupe la caméra / le micro d'un invité accepté. */
  const toggleGuestMedia = async (request: LiveInterventionRequest, media: "camera" | "microphone") => {
    if (!liveId) return;
    const key = media === "camera" ? "cam_allowed" : "mic_allowed";
    const nextValue = request[key] === false;
    const before = interventions;
    setInterventions((prev) => prev.map((item) => (item.id === request.id ? { ...item, [key]: nextValue } : item)));
    const res = await setInterventionMedia(liveId, request.id, { [media]: nextValue }, { sessionId, timeoutMs: 9000 });
    if (!res.ok || !res.data.success) {
      setInterventions(before);
      Alert.alert("Invité", "Impossible de modifier l'invité pour le moment.");
      return;
    }
    if (res.data.requests) setInterventions(res.data.requests);
  };

  // Le serveur sait que le vendeur est toujours là ; sans signal pendant 4 minutes il ferme le live proprement.
  useEffect(() => {
    if (!liveId || ended) return;
    let stopped = false;
    const beat = async () => {
      const res = await vendorLivePing(liveId, { sessionId, timeoutMs: 6000 });
      if (stopped || !res.ok || !res.data.success) return;
      if (res.data.status === "ended") {
        const rep = await getLiveReport(liveId, { sessionId, timeoutMs: 9000 });
        if (!stopped && rep.ok && rep.data.report) setReport(rep.data.report);
        setFinalElapsed(getElapsed());
        setCameraEnabled(false);
        setMicEnabled(false);
        setEnded(true);
      }
    };
    void beat();
    const timer = setInterval(beat, 20000);
    return () => { stopped = true; clearInterval(timer); };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [liveId, sessionId, ended]);

  /** Modération d'un message du chat : supprimer, exclure, épingler, nommer modérateur. */
  const moderateMessage = (message: LiveChatMessage) => {
    if (!liveId || message.system || message.id.startsWith("local-")) return;
    const apply = (data: { comments?: LiveCommerceComment[]; pinned_comment?: { id: string; user: string; message: string } | null }) => {
      if (data.comments) setLiveComments(data.comments);
      setPinnedComment(data.pinned_comment ?? null);
    };
    const run = async (moderation: "delete_message" | "ban" | "pin_comment") => {
      const res = await moderateLiveComment(liveId, moderation, { comment_id: message.id, target_user_id: message.userId }, { sessionId, timeoutMs: 8000 });
      if (res.ok && res.data.success) apply(res.data);
      else Alert.alert("Modération", "Action impossible pour le moment.");
    };
    Alert.alert(message.user, message.text, [
      { text: "Supprimer le message", style: "destructive", onPress: () => void run("delete_message") },
      ...(message.userId ? [{ text: `Exclure ${message.user}`, style: "destructive" as const, onPress: () => void run("ban") }] : []),
      { text: "Épingler ce commentaire", onPress: () => void run("pin_comment") },
      ...(message.userId ? [{
        text: "Nommer modérateur",
        onPress: async () => {
          const res = await setLiveModerator(liveId, message.userId!, true, { sessionId, timeoutMs: 8000 });
          if (res.ok && res.data.success) { setModerators(res.data.moderators || []); Alert.alert("Modérateur", `${message.user} peut maintenant modérer le chat.`); }
          else Alert.alert("Modérateur", res.ok && res.data.error === "moderator_limit_reached" ? "Cinq modérateurs au maximum." : "Impossible de nommer cette personne (elle doit être dans le live).");
        },
      }] : []),
      { text: "Annuler", style: "cancel" },
    ]);
  };

  const unpinComment = async () => {
    if (!liveId) return;
    const res = await moderateLiveComment(liveId, "unpin_comment", {}, { sessionId, timeoutMs: 8000 });
    if (res.ok && res.data.success) setPinnedComment(null);
  };

  const openModerators = async () => {
    setModeratorsOpen(true);
    if (!liveId) return;
    const res = await listLiveModerators(liveId, { sessionId, timeoutMs: 8000 });
    if (res.ok && res.data.success) { setModerators(res.data.moderators || []); setAnimators(res.data.animators || []); setPresentPeople(res.data.present || []); }
  };

  // Animateur : la personne passe à l'écran, présente les produits et répond au chat (2 au plus).
  const toggleAnimator = async (person: LiveModerator, enabled: boolean) => {
    if (!liveId) return;
    const res = await setLiveAnimator(liveId, person.user_id, enabled, { sessionId, timeoutMs: 9000 });
    if (res.ok && res.data.success) {
      setAnimators(res.data.animators || []);
      if (res.data.requests) setInterventions(res.data.requests);
      if (res.data.comments) setLiveComments(res.data.comments);
      return;
    }
    const code = res.ok ? res.data.error : "";
    Alert.alert("Animateur", code === "animator_limit_reached" ? "Deux animateurs au maximum." : code === "guest_limit_reached" ? "Déjà trois personnes à l'écran : retirez un invité d'abord." : code === "target_not_in_live" ? "Cette personne n'est plus dans le live." : "Action impossible pour le moment.");
  };

  const toggleModerator = async (person: LiveModerator, enabled: boolean) => {
    if (!liveId) return;
    const res = await setLiveModerator(liveId, person.user_id, enabled, { sessionId, timeoutMs: 8000 });
    if (res.ok && res.data.success) setModerators(res.data.moderators || []);
    else Alert.alert("Modérateur", res.ok && res.data.error === "moderator_limit_reached" ? "Cinq modérateurs au maximum." : "Action impossible pour le moment.");
  };

  const updateInterventionStatus = async (request: LiveInterventionRequest, status: "waiting" | "accepted" | "refused" | "removed") => {
    const before = interventions;
    setInterventions((prev) => prev.map((item) => (item.id === request.id ? { ...item, status } : item)));
    if (!liveId) return;
    const res = await updateLiveIntervention(liveId, request.id, status, { sessionId, timeoutMs: 9000 });
    if (!res.ok || !res.data.success) {
      setInterventions(before);
      const code = res.ok ? res.data.error : res.error;
      Alert.alert("Invité", code === "guest_limit_reached" ? "Trois invités sont déjà à l'écran. Retirez-en un avant d'en accepter un autre." : "Action impossible pour le moment. Réessayez.");
      return;
    }
    if (res.data.requests) {
      setInterventions(res.data.requests);
      if (res.data.comments) setLiveComments(res.data.comments);
      if (res.data.stats) {
        setViewers(res.data.stats.viewers);
        setLikes(res.data.stats.likes);
        setOrders(res.data.stats.orders);
        setSales(res.data.stats.revenue ?? res.data.stats.sales);
        setShares(res.data.stats.shares ?? 0);
        setCartAdds(res.data.stats.cart_adds ?? 0);
        setProductClicks(res.data.stats.product_clicks ?? 0);
        setCouponsUsed(res.data.stats.coupons_used ?? 0);
        setFollows(res.data.stats.follows ?? 0);
      }
    }
  };

  const toggleCamera = async () => {
    if (!cameraPermission?.granted) {
      const result = await requestCameraPermission();
      if (!result.granted) {
        Alert.alert("Camera requise", "Autorisez la camera pour demarrer le flux vendeur.");
        return;
      }
    }
    setCameraEnabled((value) => !value);
  };

  const flipCamera = async () => {
    if (!cameraEnabled) {
      await toggleCamera();
      return;
    }
    setCameraFacing((value) => (value === "back" ? "front" : "back"));
  };

  const toggleMicrophone = async () => {
    if (!microphonePermission?.granted) {
      const result = await requestMicrophonePermission();
      if (!result.granted) {
        Alert.alert("Micro requis", "Autorisez le micro pour parler pendant le live.");
        return;
      }
    }
    setMicEnabled((value) => !value);
  };

  const shareLive = async () => {
    try {
      await Share.share({ message: `${live?.title || "Live Nouru"} - vente en direct`, title: live?.title || "Live Nouru" });
    } catch {
      Alert.alert("Partage indisponible", "Impossible d'ouvrir le partage sur cet appareil.");
    }
  };

  const createStudioClip = async () => {
    if (!liveId) return;
    const res = await createLiveClip(
      liveId,
      { title: `${live?.title || "Live"} - clip ${formatElapsed(getElapsed())}`, start_offset_seconds: Math.max(0, getElapsed() - 30), duration_seconds: 30 },
      { sessionId, timeoutMs: 9000 }
    );
    if (res.ok && res.data.success) {
      if (res.data.comments) setLiveComments(res.data.comments);
      Alert.alert("Clip cree", "Le clip court est sauvegarde dans les replays du live.");
      return;
    }
    Alert.alert("Clip impossible", res.ok ? res.data.error || "Le serveur n'a pas confirme le clip." : res.error);
  };

  const launchFlashDrop = async () => {
    if (!liveId) return;
    const product = featuredProduct || products[0];
    const duration = 15 * 60;
    const res = await startLiveFlashDrop(
      liveId,
      {
        product_id: product?.id,
        coupon_code: product?.couponCode || "LIVE10",
        discount_label: product ? `Flash drop: ${product.name}` : "Flash drop live",
        duration_seconds: duration,
      },
      { sessionId, timeoutMs: 9000 }
    );
    if (res.ok && res.data.success) {
      setDropEndsAt(Date.now() + duration * 1000);
      if (res.data.comments) setLiveComments(res.data.comments);
      if (res.data.stats) {
        setLikes(res.data.stats.likes);
        setOrders(res.data.stats.orders);
        setSales(res.data.stats.revenue ?? res.data.stats.sales);
        setCouponsUsed(res.data.stats.coupons_used ?? couponsUsed);
      }
      if (product) setHighlightNotice(product);
      setTimeout(() => setHighlightNotice(null), 3000);
      return;
    }
    Alert.alert("Flash drop impossible", res.ok ? res.data.error || "Le serveur n'a pas confirme le drop." : res.error);
  };

  const toggleBeautyBridge = async () => {
    if (!liveId) return;
    const next = !beautyEnabled;
    setBeautyEnabled(next);
    const res = await activateLiveEffect(
      liveId,
      { effect_type: "beauty", effect_key: "banuba_soft_beauty", enabled: next },
      { sessionId, timeoutMs: 7000 }
    );
    if (res.ok && res.data.success) {
      if (res.data.comments) setLiveComments(res.data.comments);
      return;
    }
    setBeautyEnabled(!next);
    Alert.alert("Effet indisponible", res.ok ? res.data.error || "Bridge effet non confirme." : res.error);
  };

  const runAiModerationNow = async () => {
    if (!liveId) return;
    setAiModerationLabel("Analyse...");
    const res = await runLiveAiModeration(liveId, { sessionId, timeoutMs: 9000 });
    if (res.ok && res.data.success) {
      setAiModerationLabel(`${res.data.blocked}/${res.data.checked} bloques`);
      if (res.data.comments) setLiveComments(res.data.comments);
      return;
    }
    setAiModerationLabel("Erreur");
    Alert.alert("Moderation IA", res.ok ? res.data.error || "Analyse impossible." : res.error);
  };

  const addProductToLive = async (product: LiveProduct) => {
    if (!live) return;
    if (products.some((p) => p.id === product.id)) {
      toggleProduct(product.id);
      return;
    }
    const nextProducts = [...products, { ...product, active: true, featured: products.length === 0 }];
    setProducts(nextProducts);
    const res = await saveLiveEvent(
      {
        live_id: live.id,
        boutique_id: user?.boutique_id ?? undefined,
        title: live.title,
        description: live.description,
        category: live.category,
        cover_url: live.cover_url,
        visibility: live.visibility === "private" ? "private" : "public",
        status: live.status === "live" ? "live" : "scheduled",
        scheduled_start: live.scheduled_start,
        estimated_duration_minutes: live.estimated_duration_minutes,
        record_replay: live.record_replay,
        notify_followers: live.notify_followers,
        advanced_options: live.advanced_options,
        product_ids: nextProducts.map((p) => p.id),
      },
      { sessionId, timeoutMs: 12000 }
    );
    if (res.ok && res.data.success) {
      setLive(res.data.live);
      const mappedProducts = (res.data.live.products || []).map(mapApiProduct);
      setProducts(mappedProducts);
      setManagerDrafts((prev) => mergeProductDrafts(prev, mappedProducts));
      return;
    }
    Alert.alert("Produit non ajoute", res.ok ? res.data.error || "Le serveur n'a pas confirme l'ajout." : res.error);
    setProducts(products);
  };

  const updateManagerDraft = (product: LiveProduct, patch: Partial<ProductDraft>) => {
    const key = productDraftKey(product);
    setManagerDrafts((prev) => ({
      ...prev,
      [key]: {
        ...(prev[key] || draftFromProduct(product)),
        ...patch,
      },
    }));
  };

  const saveManagedProduct = async (product: LiveProduct) => {
    if (!liveId || !product.liveProductId) {
      Alert.alert("Produit live", "Ajoutez d'abord ce produit au live avant de modifier son prix ou son coupon.");
      return;
    }
    const key = productDraftKey(product);
    const draft = managerDrafts[key] || draftFromProduct(product);
    setManagerSavingId(key);
    const res = await saveLiveVariants(
      liveId,
      [
        {
          live_product_id: product.liveProductId,
          price_live: draft.price_live,
          stock_live: draft.stock_live,
          coupon_code: draft.coupon_code,
          variants: (product.variants || []).map((variant) => {
            const variantDraft = draft.variants?.[variant.variant_key];
            return {
              color_id: variant.color_id,
              size_id: variant.size_id,
              price_live: variantDraft?.price_live ?? variant.price_live ?? draft.price_live,
              stock_live: variantDraft?.stock_live ?? variant.stock_live ?? draft.stock_live,
              active: variantDraft?.active ?? (variant.active !== false),
            };
          }),
        },
      ],
      { sessionId, timeoutMs: 9000 }
    );
    setManagerSavingId(null);
    if (res.ok && res.data.success) {
      const mappedProducts = (res.data.products || []).map(mapVariantProduct);
      setProducts(mappedProducts);
      setManagerDrafts((prev) => mergeProductDrafts(prev, mappedProducts));
      if (res.data.comments) setLiveComments(res.data.comments);
      if (res.data.stats) {
        setViewers(res.data.stats.viewers);
        setLikes(res.data.stats.likes);
        setOrders(res.data.stats.orders);
        setSales(res.data.stats.revenue ?? res.data.stats.sales);
        setShares(res.data.stats.shares ?? 0);
        setCartAdds(res.data.stats.cart_adds ?? 0);
        setProductClicks(res.data.stats.product_clicks ?? 0);
        setCouponsUsed(res.data.stats.coupons_used ?? 0);
        setFollows(res.data.stats.follows ?? 0);
      }
      return;
    }
    Alert.alert("Mise a jour impossible", res.ok ? res.data.error || "Le serveur n'a pas confirme la modification." : res.error);
  };

  const removeManagedProductNow = async (product: LiveProduct) => {
    if (!liveId || !product.liveProductId) return;
    const key = productDraftKey(product);
    setManagerSavingId(key);
    const res = await removeLiveProduct(product.liveProductId, liveId, { sessionId, timeoutMs: 9000 });
    setManagerSavingId(null);
    if (res.ok && res.data.success) {
      const mappedProducts = (res.data.products || []).map(mapVariantProduct);
      setProducts(mappedProducts);
      setManagerDrafts((prev) => mergeProductDrafts(prev, mappedProducts));
      if (highlightNotice?.id === product.id) setHighlightNotice(null);
      return;
    }
    Alert.alert("Retrait impossible", res.ok ? res.data.error || "Le serveur n'a pas confirme le retrait." : res.error);
  };

  const removeManagedProduct = (product: LiveProduct) => {
    Alert.alert("Retirer du live", `Retirer "${product.name}" du live ?`, [
      { text: "Annuler", style: "cancel" },
      { text: "Retirer", style: "destructive", onPress: () => void removeManagedProductNow(product) },
    ]);
  };

  const finishLive = () => {
    Alert.alert("Terminer le Live ?", "Vos spectateurs seront informés que le live est terminé et la diffusion s'arrêtera.", [
      { text: "Continuer le live", style: "cancel" },
      {
        text: "Terminer",
        style: "destructive",
        onPress: async () => {
          if (liveId) {
            const res = await endLiveEvent(liveId, { sessionId, timeoutMs: 9000 });
            if (!res.ok || !res.data.success) {
              Alert.alert("Fin de live", res.ok ? res.data.error || "Le serveur n'a pas confirme la fin du live." : res.error);
              return;
            }
            if (res.data.report) setReport(res.data.report);
            void endLiveSession(liveId, undefined, { sessionId, timeoutMs: 8000 });
          }
          setFinalElapsed(getElapsed());
          setCameraEnabled(false);
          setMicEnabled(false);
          setEnded(true);
        },
      },
    ]);
  };

  const submitChat = async (message: string) => {
    if (!message.trim() || !liveId) return;
    const res = await sendLiveComment(liveId, message.trim(), { sessionId, timeoutMs: 6000 });
    if (res.ok && res.data.success && res.data.comments) {
      setLiveComments(res.data.comments);
    }
  };

  if (ended) {
    const money = report ? Object.entries(report.revenue_confirmed) : [];
    const fmtMoney = (cur: string, v: number) => (String(cur).toUpperCase() === "USD"
      ? `${v.toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} $`
      : `${Math.round(v).toLocaleString("fr-FR")} FC`);
    const duration = report?.duration_seconds ?? finalElapsed;
    const uniques = report?.unique_viewers ?? viewers;
    const paid = report?.orders_paid ?? 0;
    const created = report?.orders_created ?? orders;
    const revenueText = money.length ? money.map(([cur, v]) => fmtMoney(cur, v)).join(" + ") : "0";
    const share = () => void Share.share({
      message: [
        `Bilan du live « ${live?.title || "Live"} »`,
        `Durée : ${formatElapsed(duration)}`,
        `Spectateurs : ${uniques} (pic ${report?.peak_viewers ?? viewers})`,
        `Ajouts au panier : ${report?.cart_adds ?? cartAdds}`,
        `Commandes : ${paid} payée(s) sur ${created}`,
        `Encaissé : ${revenueText}`,
      ].join("\n"),
    });
    return (
      <View style={[studio.endPage, { paddingTop: insets.top }]}>
        <View style={studio.endBar}>
          <Pressable accessibilityRole="button" accessibilityLabel="Retour au tableau de bord" onPress={onEndLive} style={studio.endBarBtn} hitSlop={6}>
            <Ionicons name="close" size={20} color="#FFFFFF" />
          </Pressable>
          <Text style={studio.endBarTitle}>Bilan du live</Text>
          <Pressable accessibilityRole="button" accessibilityLabel="Partager le bilan" onPress={share} style={studio.endBarBtn} hitSlop={6}>
            <Ionicons name="share-outline" size={19} color="#FFFFFF" />
          </Pressable>
        </View>
        <ScrollView contentContainerStyle={[studio.endScroll, { paddingBottom: insets.bottom + 24 }]} showsVerticalScrollIndicator={false}>
          <View style={studio.endHead}>
            <View style={studio.endMark}><Ionicons name="checkmark" size={20} color="#FFFFFF" /></View>
            <View style={{ flex: 1, minWidth: 0 }}>
              <Text style={studio.endTitle}>Live terminé</Text>
              <Text style={studio.endLiveName} numberOfLines={2}>{`${live?.title ? `« ${live.title} » · ` : ""}${formatElapsed(duration)}`}</Text>
            </View>
          </View>
          {report?.end_reason === "vendor_lost" ? <Text style={studio.endWarn}>Le live a été fermé automatiquement : plus de signal depuis 4 minutes.</Text> : null}

          <View style={studio.endHero}>
            <Text style={studio.reportLabel}>Encaissé grâce au live</Text>
            <Text style={studio.reportMoney}>{revenueText}</Text>
            <Text style={studio.reportNote}>{`${paid} commande${paid > 1 ? "s" : ""} payée${paid > 1 ? "s" : ""} sur ${created}${report && report.orders_pending > 0 ? ` · ${report.orders_pending} en attente de paiement` : ""}`}</Text>
          </View>

          <View style={studio.endGrid}>
            <EndStat label="Spectateurs" value={String(uniques)} />
            <EndStat label="Pic simultané" value={String(report?.peak_viewers ?? viewers)} />
            <EndStat label="J'aime" value={String(report?.likes ?? likes)} />
            <EndStat label="Ajouts au panier" value={String(report?.cart_adds ?? cartAdds)} />
          </View>

          <EndFunnel steps={[
            { label: "Spectateurs", value: uniques },
            { label: "Clics produits", value: report?.product_clicks ?? productClicks },
            { label: "Ajouts au panier", value: report?.cart_adds ?? cartAdds },
            { label: "Commandes", value: created },
            { label: "Payées", value: paid },
          ]} />

          {report && report.products.length > 0 ? (
            <View style={studio.reportBox}>
              <Text style={studio.reportLabel}>Produits les plus consultés</Text>
              {report.products.slice(0, 5).map((p) => (
                <View key={p.product_id} style={studio.reportRow}>
                  <Text numberOfLines={1} style={studio.reportName}>{p.name}</Text>
                  <Text style={studio.reportMeta}>{`${p.clicks} clics · ${p.cart_adds} paniers · ${p.orders} cmd`}</Text>
                </View>
              ))}
            </View>
          ) : null}
          {report ? <Text style={studio.reportRule}>{report.attribution_rule}</Text> : null}

          <View style={{ flexDirection: "row", gap: 8 }}>
            <Pressable accessibilityRole="button" style={[studio.endBtn, studio.endBtnGhost]} onPress={share}>
              <Text style={studio.endBtnText}>Partager</Text>
            </Pressable>
            <Pressable accessibilityRole="button" style={[studio.endBtn, { flex: 1.6 }]} onPress={onEndLive}>
              <Text style={studio.endBtnText}>Retour au tableau de bord</Text>
            </Pressable>
          </View>
        </ScrollView>
      </View>
    );
  }

  if (!liveId) {
    return (
      <View style={studio.endRoot}>
        <View style={studio.endCard}>
          <Ionicons name="radio-outline" size={44} color="#FFFFFF" />
          <Text style={studio.endTitle}>Aucun live en cours</Text>
          <Text style={studio.endSub}>Démarrez un live depuis la création pour ouvrir le studio.</Text>
          <Pressable accessibilityRole="button" style={studio.endBtn} onPress={onEndLive}>
            <Text style={studio.endBtnText}>Retour</Text>
          </Pressable>
        </View>
      </View>
    );
  }

  const topPad = Math.max(insets.top + 6, 14);
  const dockPad = Math.max(insets.bottom + 8, 14);
  const chatMax = Math.round(winH * (kbVisible ? 0.3 : 0.26));
  const camReady = cameraEnabled && !!cameraPermission?.granted;

  return (
    <View ref={rootRef} collapsable={false} style={studio.root}>
      {/* Vidéo plein écran : la caméra du vendeur est toujours la vidéo principale */}
      <LiveVideoPlayer
        liveId={liveId}
        sessionId={sessionId}
        role="vendor"
        isActive={!ended}
        publishVideo={camReady}
        publishAudio={micEnabled && !!microphonePermission?.granted}
        cameraFacing={cameraFacing}
        preferLocalTrack
        maxCohosts={3}
        streamUrl={live?.stream_url}
        style={StyleSheet.absoluteFillObject}
      />
      <View style={studio.scrimTop} pointerEvents="none" />
      <View style={studio.scrimBottom} pointerEvents="none" />

      {/* Barre du haut */}
      <View style={[studio.top, { top: topPad }]} pointerEvents="box-none">
        <View style={studio.liveCapsule}>
          <Animated.View style={[studio.recDot, { transform: [{ scale: livePulse }], opacity: livePulse.interpolate({ inputRange: [1, 1.6], outputRange: [1, 0.35] }) }]} />
          <Text style={studio.liveText}>LIVE</Text>
          <LiveTimer startedAtRef={startRef} />
        </View>
        <View style={studio.viewerPill}>
          <Ionicons name="eye-outline" size={13} color="#FFFFFF" />
          <Text style={studio.viewerText}>{viewers >= 1000 ? `${(viewers / 1000).toFixed(1)}K` : String(viewers)}</Text>
        </View>
        <Pressable accessibilityRole="button" accessibilityLabel="Terminer le live" onPress={finishLive} style={studio.endLiveBtn}>
          <Text style={studio.endLiveText}>Terminer</Text>
        </Pressable>
      </View>

      <View style={[studio.metaRow, { top: topPad + 46 }]} pointerEvents="none">
        <Text numberOfLines={1} style={studio.title}>{live?.title || "Live en cours"}</Text>
        <View style={studio.statChips}>
          <View style={studio.statChip}><Ionicons name="heart" size={11} color="#FFFFFF" /><Text style={studio.statChipText}>{likes}</Text></View>
          <View style={studio.statChip}><Ionicons name="bag-check-outline" size={11} color="#FFFFFF" /><Text style={studio.statChipText}>{orders}</Text></View>
          <View style={studio.statChip}><Ionicons name="cart-outline" size={11} color="#FFFFFF" /><Text style={studio.statChipText}>{cartAdds}</Text></View>
          {dropEndsAt > Date.now() ? <DropPill endsAt={dropEndsAt} /> : null}
        </View>
      </View>

      {/* Produits du live : en haut, bien visibles, un toucher pour présenter */}
      {products.length > 1 ? (
        <View style={[studio.stripWrap, studio.stripTop, { top: topPad + 100 }]}>
          <Text style={studio.stripTitle}>{`Produits du live · ${products.length}`}</Text>
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={studio.strip} keyboardShouldPersistTaps="handled">
            {products.map((p) => {
              const on = featuredProduct?.id === p.id;
              return (
                <Pressable key={`strip-${p.id}`} accessibilityRole="button" accessibilityLabel={on ? `${p.name} (présenté)` : `Présenter ${p.name}`} onPress={() => presentProduct(p.id)} style={[studio.stripItem, on && studio.stripItemOn, p.online === false && studio.stripItemOff]}>
                  <View style={studio.stripThumb}>
                    {p.image ? <Image source={{ uri: p.image }} style={StyleSheet.absoluteFillObject} resizeMode="cover" /> : <Ionicons name="cube-outline" size={16} color="rgba(255,255,255,0.6)" />}
                  </View>
                  <View style={{ maxWidth: 96 }}>
                    <Text numberOfLines={1} style={studio.stripName}>{p.name}</Text>
                    <Text numberOfLines={1} style={[studio.stripMeta, (p.stock <= 3 || p.online === false) && { color: "#FCA5A5" }]}>{p.online === false ? "Hors ligne" : p.stock <= 0 ? "Épuisé" : `${p.price} · ${p.stock}`}</Text>
                  </View>
                </Pressable>
              );
            })}
          </ScrollView>
        </View>
      ) : null}

      {highlightNotice ? (
        <View style={[studio.notice, { top: topPad + (products.length > 1 ? 164 : 100) }]} pointerEvents="none">
          <Ionicons name="flash" size={14} color="#FDBA9B" />
          <Text numberOfLines={1} style={studio.noticeText}>{`Produit présenté : ${highlightNotice.name}`}</Text>
        </View>
      ) : null}

      <View style={[studio.heartLayer, { bottom: dockPad + 62 + kbOffset + 330 }]} pointerEvents="none">
        {hearts.map((h, i) => (
          <FloatingReaction key={h.id} icon="heart" color={h.color} drift={(i % 2 === 0 ? 1 : -1) * (8 + (i % 3) * 6)} onDone={() => setHearts((cur) => cur.filter((x) => x.id !== h.id))} />
        ))}
      </View>

      {/* Commandes de studio (colonne droite) */}
      <View style={[studio.rail, { bottom: dockPad + 62 + kbOffset }]} pointerEvents="box-none">
        <StudioBtn icon="camera-reverse-outline" label={cameraFacing === "back" ? "Arrière" : "Avant"} onPress={camReady ? flipCamera : toggleCamera} />
        <StudioBtn icon={camReady ? "videocam" : "videocam-off"} label={camReady ? "Caméra" : "Caméra off"} off={!camReady} onPress={toggleCamera} />
        <StudioBtn icon={micEnabled ? "mic" : "mic-off"} label={micEnabled ? "Micro" : "Micro off"} off={!micEnabled} onPress={toggleMicrophone} />
        <StudioBtn icon="bag-handle-outline" label="Produits" onPress={() => setProductManagerMode("products")} badge={products.length > 0 ? String(products.length) : undefined} />
        <StudioBtn icon="people-outline" label="Invités" onPress={() => setGuestsOpen(true)} badge={pendingGuests > 0 ? String(pendingGuests) : undefined} accent={pendingGuests > 0} />
        <StudioBtn icon="ellipsis-horizontal" label="" onPress={() => setMoreOpen(true)} />
      </View>

      {/* Bas : produit présenté, chat défilable, réponse */}
      <View style={[studio.dock, { paddingBottom: dockPad + kbOffset }]} pointerEvents="box-none">
        {!kbVisible ? (
          <View style={studio.productCard}>
            {featuredProduct ? (
              <>
                <View style={studio.productThumb}>
                  {featuredProduct.image ? <Image source={{ uri: featuredProduct.image }} style={StyleSheet.absoluteFillObject} resizeMode="cover" /> : null}
                </View>
                <View style={{ flex: 1, gap: 1 }}>
                  <Text style={studio.productKicker}>Produit présenté</Text>
                  <Text numberOfLines={1} style={studio.productName}>{featuredProduct.name}</Text>
                  {featuredProduct.online === false ? (
                    <Text style={[studio.productMeta, { color: "#FCA5A5" }]} numberOfLines={1}>Hors ligne : invisible pour les clients</Text>
                  ) : (
                    <Text style={studio.productMeta}>{`${featuredProduct.price} · Stock ${featuredProduct.stock}`}</Text>
                  )}
                </View>
                {featuredProduct.online === false ? (
                  <Pressable accessibilityRole="button" onPress={() => void setProductOnline(featuredProduct.id)} style={[studio.changeBtn, { backgroundColor: "#C8441A", borderColor: "#C8441A" }]}>
                    <Text style={studio.changeText}>Mettre en ligne</Text>
                  </Pressable>
                ) : (
                  <Pressable accessibilityRole="button" onPress={() => setProductManagerMode("products")} style={studio.changeBtn}>
                    <Text style={studio.changeText}>Changer</Text>
                  </Pressable>
                )}
              </>
            ) : (
              <>
                <View style={studio.productThumb}><Ionicons name="cube-outline" size={20} color="rgba(255,255,255,0.6)" /></View>
                <View style={{ flex: 1 }}>
                  <Text style={studio.productName}>Aucun produit présenté</Text>
                  <Text style={studio.productMeta}>Le live continue normalement.</Text>
                </View>
                <Pressable accessibilityRole="button" onPress={() => setProductManagerMode("products")} style={studio.changeBtn}>
                  <Text style={studio.changeText}>Présenter</Text>
                </Pressable>
              </>
            )}
          </View>
        ) : null}
        {pinnedComment ? (
          <Pressable accessibilityRole="button" onPress={unpinComment} style={studio.pinnedComment}>
            <Ionicons name="pin" size={13} color="#FDBA9B" />
            <Text numberOfLines={2} style={studio.pinnedCommentText}>
              <Text style={studio.pinnedCommentUser}>{pinnedComment.user}</Text>
              {`  ${pinnedComment.message}`}
            </Text>
            <Ionicons name="close" size={14} color="rgba(255,255,255,0.7)" />
          </Pressable>
        ) : null}
        <LiveChatPanel style={studio.chat} messages={chatMessages} maxHeight={chatMax} emptyText="Les commentaires de vos clients apparaîtront ici" onLongPressMessage={moderateMessage} />
        <LiveCommentLauncher style={studio.composer} placeholder="Répondre aux clients…" onOpen={() => setCommentOpen(true)} />
      </View>

      <LiveCommentModal visible={commentOpen} placeholder="Répondre aux clients…" onClose={() => setCommentOpen(false)} onSend={submitChat} />

      {/* Invités (demandes d'intervention vidéo) */}
      <Modal hardwareAccelerated visible={guestsOpen} transparent animationType="slide" onRequestClose={() => setGuestsOpen(false)}>
        <View style={studio.sheetBackdrop}>
          <Pressable style={StyleSheet.absoluteFillObject} onPress={() => setGuestsOpen(false)} />
          <View style={[studio.sheet, { paddingBottom: Math.max(insets.bottom + 12, 20) }]}>
            <View style={studio.sheetHandle} />
            <Text style={studio.sheetTitle}>Demandes d'intervention vidéo</Text>
            {interventions.length === 0 ? <Text style={studio.sheetEmpty}>Aucune demande pour le moment.</Text> : null}
            <ScrollView style={{ maxHeight: 360 }} showsVerticalScrollIndicator={false} contentContainerStyle={{ gap: 10 }}>
              {interventions.slice(0, 20).map((request) => (
                <View key={`intervention-${request.id}`} style={studio.guestRow}>
                  <Image source={{ uri: request.avatar_url || "https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&w=80&q=70" }} style={studio.guestAvatar} />
                  <View style={{ flex: 1 }}>
                    <Text style={studio.guestName}>{request.requester_name}</Text>
                    <Text style={studio.guestStatus}>{interventionLabel(request.status)}</Text>
                  </View>
                  {request.status === "accepted" ? (
                    <>
                      <Pressable accessibilityRole="button" accessibilityLabel={request.cam_allowed === false ? "Activer sa caméra" : "Couper sa caméra"} onPress={() => toggleGuestMedia(request, "camera")} style={[studio.guestBtn, request.cam_allowed === false && studio.guestBtnNo]}>
                        <Ionicons name={request.cam_allowed === false ? "videocam-off" : "videocam"} size={18} color="#FFFFFF" />
                      </Pressable>
                      <Pressable accessibilityRole="button" accessibilityLabel={request.mic_allowed === false ? "Activer son micro" : "Couper son micro"} onPress={() => toggleGuestMedia(request, "microphone")} style={[studio.guestBtn, request.mic_allowed === false && studio.guestBtnNo]}>
                        <Ionicons name={request.mic_allowed === false ? "mic-off" : "mic"} size={18} color="#FFFFFF" />
                      </Pressable>
                      <Pressable accessibilityRole="button" accessibilityLabel="Retirer de l'écran" onPress={() => updateInterventionStatus(request, "removed")} style={[studio.guestBtn, studio.guestBtnNo]}><Ionicons name="close" size={18} color="#FFFFFF" /></Pressable>
                    </>
                  ) : (
                    <>
                      <Pressable accessibilityRole="button" accessibilityLabel="Mettre en attente" onPress={() => updateInterventionStatus(request, "waiting")} style={studio.guestBtn}><Ionicons name="time-outline" size={18} color="#FFFFFF" /></Pressable>
                      <Pressable accessibilityRole="button" accessibilityLabel="Accepter" onPress={() => updateInterventionStatus(request, "accepted")} style={[studio.guestBtn, studio.guestBtnOk]}><Ionicons name="checkmark" size={18} color="#FFFFFF" /></Pressable>
                      <Pressable accessibilityRole="button" accessibilityLabel="Refuser" onPress={() => updateInterventionStatus(request, "refused")} style={[studio.guestBtn, studio.guestBtnNo]}><Ionicons name="close" size={18} color="#FFFFFF" /></Pressable>
                    </>
                  )}
                </View>
              ))}
            </ScrollView>
          </View>
        </View>
      </Modal>

      {/* Modérateurs */}
      <Modal hardwareAccelerated visible={moderatorsOpen} transparent animationType="slide" onRequestClose={() => setModeratorsOpen(false)}>
        <View style={studio.sheetBackdrop}>
          <Pressable style={StyleSheet.absoluteFillObject} onPress={() => setModeratorsOpen(false)} />
          <View style={[studio.sheet, { paddingBottom: Math.max(insets.bottom + 12, 20) }]}>
            <View style={studio.sheetHandle} />
            <Text style={studio.sheetTitle}>Équipe du live</Text>
            <View style={{ gap: 6 }}>
              <Text style={studio.sheetEmpty}><Text style={{ color: "#FFFFFF", fontWeight: "900" }}>Animateur</Text> : présente le live avec vous. Il passe à l'écran (caméra et micro), montre les produits à tous les spectateurs, répond aux questions et modère le chat. Il reçoit un studio qui lui explique son rôle. 2 au maximum.</Text>
              <Text style={studio.sheetEmpty}><Text style={{ color: "#FFFFFF", fontWeight: "900" }}>Modérateur</Text> : reste hors caméra et garde le chat agréable (supprime un message, exclut une personne). 5 au maximum.</Text>
            </View>
            <ScrollView style={{ maxHeight: 360 }} showsVerticalScrollIndicator={false} contentContainerStyle={{ gap: 10 }}>
              {presentPeople.length === 0 ? <Text style={studio.sheetEmpty}>Personne n'est connecté pour le moment.</Text> : null}
              {presentPeople.map((person) => {
                const on = moderators.some((m) => m.user_id === person.user_id);
                const anim = animators.some((m) => m.user_id === person.user_id);
                return (
                  <View key={person.user_id} style={studio.guestRow}>
                    <View style={{ flex: 1 }}>
                      <Text style={studio.guestName}>{person.name}</Text>
                      <Text style={studio.guestStatus}>{anim ? "Animateur · à l'écran" : on ? "Modérateur" : "Spectateur"}</Text>
                    </View>
                    <View style={{ alignItems: "center" }}>
                      <Switch value={anim} onValueChange={(v) => void toggleAnimator(person, v)} trackColor={{ false: "#3A3A3A", true: "#C8441A" }} thumbColor="#FFFFFF" />
                      <Text style={studio.guestStatus}>Animateur</Text>
                    </View>
                    <View style={{ alignItems: "center" }}>
                      <Switch value={on} onValueChange={(v) => void toggleModerator(person, v)} trackColor={{ false: "#3A3A3A", true: "#C8441A" }} thumbColor="#FFFFFF" />
                      <Text style={studio.guestStatus}>Modérateur</Text>
                    </View>
                  </View>
                );
              })}
            </ScrollView>
          </View>
        </View>
      </Modal>

      {/* Plus d'actions */}
      <Modal hardwareAccelerated visible={moreOpen} transparent animationType="slide" onRequestClose={() => setMoreOpen(false)}>
        <View style={studio.sheetBackdrop}>
          <Pressable style={StyleSheet.absoluteFillObject} onPress={() => setMoreOpen(false)} />
          <View style={[studio.sheet, { paddingBottom: Math.max(insets.bottom + 12, 20) }]}>
            <View style={studio.sheetHandle} />
            <Text style={studio.sheetTitle}>Actions du live</Text>
            <ScrollView style={{ maxHeight: Math.round(winH * 0.7) }} showsVerticalScrollIndicator={false} contentContainerStyle={{ gap: 2 }}>
              <Text style={studio.moreSection}>VENDRE</Text>
              <MoreRow icon="bag-handle-outline" label={`Produits du live (${products.length})`} sub="Présenter un produit, en ajouter depuis la boutique." onPress={() => { setMoreOpen(false); setProductManagerMode("products"); }} />
              <MoreRow icon="pricetags-outline" label="Prix et stock du live" sub="Prix réservé au live et quantité mise en vente, variante par variante." onPress={() => { setMoreOpen(false); setProductManagerMode("settings"); }} />
              <MoreRow icon="shield-checkmark-outline" label="Modération du chat" sub="Messages signalés d'abord, puis messages récents et personnes exclues." onPress={() => { setMoreOpen(false); setModPanelOpen(true); }} />
              <MoreRow icon="ticket-outline" label={`Coupons du live (${couponsUsed} utilisés)`} sub="Réduction en % ou montant fixe, sur un produit ou tout le live." onPress={() => { setMoreOpen(false); setProductManagerMode("coupon"); }} />
              <MoreRow icon="flash-outline" label={dropEndsAt > Date.now() ? "Flash drop en cours" : "Lancer un flash drop"} sub="Prix choc quelques minutes, avec compte à rebours chez les clients." onPress={() => { setMoreOpen(false); void launchFlashDrop(); }} />
              <MoreRow icon="ribbon-outline" label={ambDraft.enabled ? `Programme ambassadeur · -${ambDraft.discount} % / ${ambDraft.commission} %` : "Programme ambassadeur"} sub="Les spectateurs partagent leur code : réduction pour leurs proches, commission pour eux." onPress={() => { setMoreOpen(false); setAmbassadorOpen(true); }} />
              <Text style={studio.moreSection}>ANIMER</Text>
              <MoreRow icon="bookmark-outline" label="Garder ce moment (clip)" sub="Repère les 30 dernières secondes dans la rediffusion (si l'enregistrement est actif)." onPress={() => { setMoreOpen(false); void createStudioClip(); }} />
              <MoreRow icon="sparkles-outline" label={beautyEnabled ? "Beauté / stickers activés" : "Beauté / stickers"} sub="Effets visuels sur votre image." onPress={() => { setMoreOpen(false); void toggleBeautyBridge(); }} />
              <MoreRow icon="share-social-outline" label="Partager le live" sub="Envoyer le lien à vos clients et groupes." onPress={() => { setMoreOpen(false); void shareLive(); }} />
              <Text style={studio.moreSection}>GÉRER</Text>
              <MoreRow icon="people-circle-outline" label={`Équipe du live (${animators.length} animateur${animators.length > 1 ? "s" : ""}, ${moderators.length} modérateur${moderators.length > 1 ? "s" : ""})`} sub="Nommez un animateur qui présente avec vous, ou des modérateurs pour le chat." onPress={() => { setMoreOpen(false); void openModerators(); }} />
              <MoreRow icon="shield-checkmark-outline" label={`Modération automatique · ${aiModerationLabel}`} sub="Analyse les derniers messages et masque les abus." onPress={() => { setMoreOpen(false); void runAiModerationNow(); }} />
              <MoreRow icon="bar-chart-outline" label="Statistiques en direct" sub="Spectateurs, paniers, commandes et ventes de ce live." onPress={() => { setMoreOpen(false); setProductManagerMode("stats"); }} />
            </ScrollView>
          </View>
        </View>
      </Modal>

      {/* Programme ambassadeur : chaque spectateur obtient un code ; ses proches ont une réduction, il touche une commission */}
      <Modal hardwareAccelerated visible={ambassadorOpen} transparent animationType="slide" onRequestClose={() => setAmbassadorOpen(false)}>
        <View style={studio.sheetBackdrop}>
          <Pressable style={StyleSheet.absoluteFillObject} onPress={() => setAmbassadorOpen(false)} />
          <View style={[studio.sheet, { paddingBottom: Math.max(insets.bottom + 12, 20) }]}>
            <View style={studio.sheetHandle} />
            <Text style={studio.sheetTitle}>Programme ambassadeur</Text>
            <Text style={studio.ambHelp}>Chaque spectateur reçoit un code personnel à partager. Ses proches ont une réduction sur votre boutique et lui touche une commission, versée après la livraison.</Text>
            <View style={studio.guestRow}>
              <View style={{ flex: 1 }}>
                <Text style={studio.guestName}>Activer pour ce live</Text>
                <Text style={studio.guestStatus}>{ambDraft.enabled ? "Les spectateurs voient « Partagez et gagnez »" : "Désactivé"}</Text>
              </View>
              <Switch value={ambDraft.enabled} onValueChange={(v) => setAmbDraft((d) => ({ ...d, enabled: v }))} trackColor={{ false: "#3A3A3A", true: "#C8441A" }} thumbColor="#FFFFFF" />
            </View>
            {([
              ["discount", "Réduction pour l'acheteur", 1, 50],
              ["commission", "Commission de l'ambassadeur", 0, 30],
            ] as const).map(([key, label, min, max]) => (
              <View key={key} style={studio.guestRow}>
                <Text style={[studio.guestName, { flex: 1 }]}>{label}</Text>
                <Pressable accessibilityRole="button" accessibilityLabel={`Diminuer : ${label}`} onPress={() => setAmbDraft((d) => ({ ...d, [key]: Math.max(min, d[key] - 1) }))} style={studio.stepBtn}><Ionicons name="remove" size={16} color="#FFFFFF" /></Pressable>
                <Text style={studio.stepValue}>{`${ambDraft[key]} %`}</Text>
                <Pressable accessibilityRole="button" accessibilityLabel={`Augmenter : ${label}`} onPress={() => setAmbDraft((d) => ({ ...d, [key]: Math.min(max, d[key] + 1) }))} style={studio.stepBtn}><Ionicons name="add" size={16} color="#FFFFFF" /></Pressable>
              </View>
            ))}
            <Pressable accessibilityRole="button" disabled={ambSaving} onPress={() => void saveAmbassador()} style={[studio.ambSave, ambSaving && { opacity: 0.6 }]}>
              <Text style={studio.ambSaveText}>{ambSaving ? "Enregistrement…" : "Enregistrer"}</Text>
            </Pressable>
          </View>
        </View>
      </Modal>

      <ModeratorPanel visible={modPanelOpen} liveId={liveId} sessionId={sessionId} onClose={() => setModPanelOpen(false)} onChanged={(comments) => { if (comments) setLiveComments(comments); }} />
      <ProductManagerModal
        visible={!!productManagerMode}
        mode={productManagerMode}
        products={products}
        catalogProducts={catalogProducts}
        stats={stats}
        drafts={managerDrafts}
        savingId={managerSavingId}
        onClose={() => setProductManagerMode(null)}
        onPin={presentProduct}
        onGoOnline={setProductOnline}
        onAddProduct={addProductToLive}
        onDraftChange={updateManagerDraft}
        onSaveProduct={saveManagedProduct}
        onRemoveProduct={removeManagedProduct}
        liveId={liveId}
        sessionId={sessionId}
        onProductsReplaced={(apiProducts) => {
          const mapped = apiProducts.map(mapApiProduct);
          setProducts(mapped);
          setManagerDrafts((prev) => mergeProductDrafts(prev, mapped));
        }}
      />
    </View>
  );
}

function LiveTimer({ startedAtRef }: { startedAtRef: React.MutableRefObject<number> }) {
  const [, force] = useState(0);
  useEffect(() => {
    const t = setInterval(() => force((n) => n + 1), 1000);
    return () => clearInterval(t);
  }, []);
  return <Text style={studio.timerText}>{formatElapsed(Math.max(0, Math.floor((Date.now() - startedAtRef.current) / 1000)))}</Text>;
}

function DropPill({ endsAt }: { endsAt: number }) {
  const [, force] = useState(0);
  useEffect(() => {
    const t = setInterval(() => force((n) => n + 1), 1000);
    return () => clearInterval(t);
  }, []);
  const left = Math.max(0, Math.floor((endsAt - Date.now()) / 1000));
  if (left <= 0) return null;
  return (
    <View style={[studio.statChip, { backgroundColor: "#C8441A" }]}>
      <Ionicons name="flash" size={11} color="#FFFFFF" />
      <Text style={studio.statChipText}>{formatElapsed(left)}</Text>
    </View>
  );
}

function StudioBtn({ icon, label, onPress, off, accent, badge }: { icon: keyof typeof Ionicons.glyphMap; label: string; onPress: () => void; off?: boolean; accent?: boolean; badge?: string }) {
  return (
    <Pressable accessibilityRole="button" accessibilityLabel={label || "Plus"} onPress={onPress} style={studio.railItem} hitSlop={4}>
      <View style={[studio.railIcon, off && studio.railIconOff, accent && studio.railIconAccent]}>
        <Ionicons name={icon} size={19} color="#FFFFFF" />
        {badge ? <View style={studio.railBadge}><Text style={studio.railBadgeText}>{badge}</Text></View> : null}
      </View>
      {label ? <Text style={studio.railLabel} numberOfLines={1}>{label}</Text> : null}
    </Pressable>
  );
}

function MoreRow({ icon, label, sub, onPress }: { icon: keyof typeof Ionicons.glyphMap; label: string; sub?: string; onPress: () => void }) {
  return (
    <Pressable accessibilityRole="button" onPress={onPress} style={studio.moreRow}>
      <View style={studio.moreIcon}><Ionicons name={icon} size={16} color="#FFFFFF" /></View>
      <View style={{ flex: 1, minWidth: 0 }}>
        <Text style={studio.moreText} numberOfLines={1}>{label}</Text>
        {sub ? <Text style={studio.moreSub} numberOfLines={2}>{sub}</Text> : null}
      </View>
      <Ionicons name="chevron-forward" size={14} color="rgba(255,255,255,0.35)" />
    </Pressable>
  );
}

const studio = StyleSheet.create({
  root: { flex: 1, backgroundColor: "#0A0A0A" },
  scrimTop: { position: "absolute", left: 0, right: 0, top: 0, height: 170, backgroundColor: "rgba(0,0,0,0.3)" },
  scrimBottom: { position: "absolute", left: 0, right: 0, bottom: 0, height: 340, backgroundColor: "rgba(0,0,0,0.36)" },
  top: { position: "absolute", left: 10, right: 10, flexDirection: "row", alignItems: "center", gap: 8, zIndex: 20 },
  liveCapsule: { flexDirection: "row", alignItems: "center", gap: 6, height: 30, paddingHorizontal: 10, borderRadius: 15, backgroundColor: "rgba(10,10,10,0.5)", borderWidth: 1, borderColor: "rgba(255,255,255,0.12)" },
  recDot: { width: 8, height: 8, borderRadius: 4, backgroundColor: "#C8441A" },
  liveText: { color: "#FFFFFF", fontSize: 12, fontWeight: "900", letterSpacing: 0.5 },
  timerText: { color: "rgba(255,255,255,0.85)", fontSize: 12, fontWeight: "700", fontVariant: ["tabular-nums"] },
  viewerPill: { flexDirection: "row", alignItems: "center", gap: 4, height: 30, paddingHorizontal: 10, borderRadius: 15, backgroundColor: "rgba(10,10,10,0.5)", borderWidth: 1, borderColor: "rgba(255,255,255,0.12)", marginLeft: "auto" },
  viewerText: { color: "#FFFFFF", fontSize: 12, fontWeight: "800" },
  endLiveBtn: { height: 30, paddingHorizontal: 12, borderRadius: 15, backgroundColor: "rgba(185,28,28,0.9)", alignItems: "center", justifyContent: "center" },
  endLiveText: { color: "#FFFFFF", fontSize: 12, fontWeight: "800" },
  metaRow: { position: "absolute", left: 12, right: 66, gap: 6, zIndex: 18 },
  title: { color: "#FFFFFF", fontSize: 14, fontWeight: "800", textShadowColor: "rgba(0,0,0,0.6)", textShadowRadius: 4 },
  statChips: { flexDirection: "row", flexWrap: "wrap", gap: 6 },
  statChip: { flexDirection: "row", alignItems: "center", gap: 4, height: 22, paddingHorizontal: 8, borderRadius: 11, backgroundColor: "rgba(10,10,10,0.5)" },
  statChipText: { color: "#FFFFFF", fontSize: 11, fontWeight: "800" },
  notice: { position: "absolute", left: 12, right: 66, flexDirection: "row", alignItems: "center", gap: 8, height: 36, paddingHorizontal: 12, borderRadius: 18, backgroundColor: "rgba(10,10,10,0.7)", borderWidth: 1, borderColor: "rgba(253,186,155,0.4)", zIndex: 21 },
  noticeText: { color: "#FFFFFF", fontSize: 12.5, fontWeight: "800", flex: 1 },
  rail: { position: "absolute", right: 6, alignItems: "center", gap: 8, zIndex: 20 },
  railItem: { alignItems: "center", gap: 2, width: 50 },
  railIcon: { width: 40, height: 40, borderRadius: 20, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(10,10,10,0.5)", borderWidth: 1, borderColor: "rgba(255,255,255,0.14)" },
  railIconOff: { backgroundColor: "rgba(185,28,28,0.8)", borderColor: "rgba(185,28,28,0.8)" },
  railIconAccent: { backgroundColor: "#C8441A", borderColor: "#C8441A" },
  railLabel: { color: "#FFFFFF", fontSize: 10, fontWeight: "700", textShadowColor: "rgba(0,0,0,0.6)", textShadowRadius: 3 },
  railBadge: { position: "absolute", top: -4, right: -4, minWidth: 18, height: 18, paddingHorizontal: 4, borderRadius: 9, backgroundColor: "#FFFFFF", alignItems: "center", justifyContent: "center" },
  railBadgeText: { color: "#141414", fontSize: 10.5, fontWeight: "900" },
  dock: { position: "absolute", left: 0, right: 0, bottom: 0, paddingHorizontal: 10, gap: 7, zIndex: 22 },
  productCard: { flexDirection: "row", alignItems: "center", gap: 9, padding: 7, marginRight: 56, borderRadius: 16, backgroundColor: "rgba(10,10,10,0.6)", borderWidth: 1, borderColor: "rgba(255,255,255,0.14)" },
  productThumb: { width: 40, height: 40, borderRadius: 10, overflow: "hidden", alignItems: "center", justifyContent: "center", backgroundColor: "rgba(255,255,255,0.08)" },
  productKicker: { color: "#FDBA9B", fontSize: 10.5, fontWeight: "800" },
  productName: { color: "#FFFFFF", fontSize: 12.5, fontWeight: "800" },
  productMeta: { color: "rgba(255,255,255,0.7)", fontSize: 11 },
  changeBtn: { height: 28, paddingHorizontal: 12, borderRadius: 14, borderWidth: 1, borderColor: "rgba(255,255,255,0.5)", alignItems: "center", justifyContent: "center" },
  changeText: { color: "#FFFFFF", fontSize: 11.5, fontWeight: "800" },
  chat: { marginRight: 56 },
  heartLayer: { position: "absolute", right: 14, width: 40, height: 1, zIndex: 19 },
  stripWrap: { marginRight: 56, gap: 4 },
  stripTop: { position: "absolute", left: 12, right: 8, marginRight: 56, zIndex: 18 },
  stripTitle: { color: "rgba(255,255,255,0.8)", fontSize: 10.5, fontWeight: "800", letterSpacing: 0.3 },
  strip: { gap: 6 },
  stripItem: { flexDirection: "row", alignItems: "center", gap: 6, padding: 4, paddingRight: 9, borderRadius: 12, backgroundColor: "rgba(10,10,10,0.55)", borderWidth: 1, borderColor: "rgba(255,255,255,0.12)" },
  stripItemOn: { borderColor: "#C8441A", backgroundColor: "rgba(200,68,26,0.28)" },
  stripItemOff: { borderColor: "rgba(252,165,165,0.6)", borderStyle: "dashed" },
  stripThumb: { width: 30, height: 30, borderRadius: 8, overflow: "hidden", alignItems: "center", justifyContent: "center", backgroundColor: "rgba(255,255,255,0.08)" },
  stripName: { color: "#FFFFFF", fontSize: 11, fontWeight: "700" },
  stripMeta: { color: "rgba(255,255,255,0.62)", fontSize: 10 },
  ambHelp: { color: "rgba(255,255,255,0.65)", fontSize: 12.5, lineHeight: 18 },
  stepBtn: { width: 30, height: 30, borderRadius: 15, backgroundColor: "rgba(255,255,255,0.12)", alignItems: "center", justifyContent: "center" },
  stepValue: { color: "#FFFFFF", fontSize: 14, fontWeight: "900", minWidth: 44, textAlign: "center" },
  ambSave: { height: 44, borderRadius: 22, backgroundColor: "#C8441A", alignItems: "center", justifyContent: "center", marginTop: 4 },
  ambSaveText: { color: "#FFFFFF", fontSize: 14.5, fontWeight: "900" },
  composer: {},
  sheetBackdrop: { flex: 1, backgroundColor: "rgba(0,0,0,0.55)", justifyContent: "flex-end" },
  sheet: { backgroundColor: "#141414", borderTopLeftRadius: 24, borderTopRightRadius: 24, paddingHorizontal: 16, paddingTop: 10, gap: 10, borderWidth: 1, borderColor: "rgba(255,255,255,0.1)" },
  sheetHandle: { alignSelf: "center", width: 40, height: 4, borderRadius: 2, backgroundColor: "rgba(255,255,255,0.25)" },
  sheetTitle: { color: "#FFFFFF", fontSize: 16.5, fontWeight: "900", marginBottom: 2 },
  sheetEmpty: { color: "rgba(255,255,255,0.6)", fontSize: 13.5, paddingVertical: 16, textAlign: "center" },
  guestRow: { flexDirection: "row", alignItems: "center", gap: 10, padding: 10, borderRadius: 16, backgroundColor: "rgba(255,255,255,0.06)" },
  guestAvatar: { width: 40, height: 40, borderRadius: 20, backgroundColor: "#262626" },
  guestName: { color: "#FFFFFF", fontSize: 14, fontWeight: "800" },
  guestStatus: { color: "rgba(255,255,255,0.6)", fontSize: 12 },
  guestBtn: { width: 34, height: 34, borderRadius: 17, backgroundColor: "rgba(255,255,255,0.12)", alignItems: "center", justifyContent: "center" },
  guestBtnOk: { backgroundColor: "#15803D" },
  guestBtnNo: { backgroundColor: "#B91C1C" },
  moreRow: { flexDirection: "row", alignItems: "center", gap: 11, paddingVertical: 8, paddingHorizontal: 4 },
  moreIcon: { width: 32, height: 32, borderRadius: 10, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(255,255,255,0.1)" },
  moreSub: { color: "rgba(255,255,255,0.55)", fontSize: 11.5, lineHeight: 15, marginTop: 1 },
  moreSection: { color: "rgba(255,255,255,0.45)", fontSize: 10.5, fontWeight: "900", letterSpacing: 1, marginTop: 10, marginBottom: 2, paddingHorizontal: 4 },
  moreText: { color: "#FFFFFF", fontSize: 13.5, fontWeight: "800" },
  endRoot: { flex: 1, backgroundColor: "#0A0A0A", alignItems: "center", justifyContent: "center", padding: 20 },
  endCard: { width: "100%", maxWidth: 400, alignItems: "center", gap: 10, padding: 18, borderRadius: 20, backgroundColor: "#141414", borderWidth: 1, borderColor: "rgba(255,255,255,0.08)" },
  endMark: { width: 40, height: 40, borderRadius: 20, backgroundColor: "#15803D", alignItems: "center", justifyContent: "center" },
  endTitle: { color: "#FFFFFF", fontSize: 17, fontWeight: "900" },
  endLiveName: { color: "rgba(255,255,255,0.7)", fontSize: 12, fontWeight: "700" },
  endPage: { flex: 1, backgroundColor: "#0A0A0A" },
  endBar: { flexDirection: "row", alignItems: "center", height: 48, paddingHorizontal: 8 },
  endBarBtn: { width: 38, height: 38, borderRadius: 19, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(255,255,255,0.08)" },
  endBarTitle: { flex: 1, textAlign: "center", color: "#FFFFFF", fontSize: 15, fontWeight: "900" },
  endScroll: { paddingHorizontal: 14, paddingTop: 6, gap: 12, width: "100%", maxWidth: 560, alignSelf: "center" },
  endHead: { flexDirection: "row", alignItems: "center", gap: 12 },
  endWarn: { color: "#FCA5A5", fontSize: 12, fontWeight: "700" },
  endHero: { gap: 3, padding: 14, borderRadius: 14, backgroundColor: "rgba(21,128,61,0.14)", borderWidth: 1, borderColor: "rgba(34,197,94,0.28)" },
  endBtnGhost: { flex: 1, backgroundColor: "rgba(255,255,255,0.1)" },
  endSub: { color: "rgba(255,255,255,0.55)", fontSize: 12, textAlign: "center" },
  reportHero: { alignItems: "center", backgroundColor: "rgba(21,128,61,0.14)", borderWidth: 1, borderColor: "rgba(34,197,94,0.3)" },
  funnel: { alignSelf: "stretch", gap: 6, padding: 12, borderRadius: 14, backgroundColor: "rgba(255,255,255,0.05)" },
  funnelRow: { flexDirection: "row", alignItems: "center", gap: 8 },
  funnelLabel: { color: "#FFFFFF", fontSize: 11.5, fontWeight: "700", width: 104 },
  funnelTrack: { flex: 1, height: 8, borderRadius: 4, backgroundColor: "rgba(255,255,255,0.08)", overflow: "hidden" },
  funnelFill: { height: 8, borderRadius: 4, backgroundColor: "#C8441A" },
  funnelValue: { color: "#FFFFFF", fontSize: 12, fontWeight: "900", width: 34, textAlign: "right" },
  funnelRate: { color: "rgba(255,255,255,0.5)", fontSize: 10.5, fontWeight: "700", width: 36, textAlign: "right" },
  pinnedComment: { flexDirection: "row", alignItems: "center", gap: 7, alignSelf: "flex-start", maxWidth: "88%", paddingVertical: 7, paddingHorizontal: 11, borderRadius: 14, backgroundColor: "rgba(10,10,10,0.55)", borderWidth: 1, borderColor: "rgba(253,186,155,0.35)" },
  pinnedCommentText: { color: "rgba(255,255,255,0.9)", fontSize: 13, fontWeight: "600", flexShrink: 1, lineHeight: 18 },
  pinnedCommentUser: { color: "#FDBA9B", fontWeight: "800" },
  reportBox: { alignSelf: "stretch", gap: 4, padding: 14, borderRadius: 16, backgroundColor: "rgba(255,255,255,0.06)" },
  reportLabel: { color: "rgba(255,255,255,0.62)", fontSize: 12, fontWeight: "800" },
  reportMoney: { color: "#FFFFFF", fontSize: 22, fontWeight: "900" },
  reportNote: { color: "rgba(255,255,255,0.6)", fontSize: 12, fontWeight: "600", marginTop: 2 },
  reportRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", gap: 10, paddingVertical: 3 },
  reportName: { flex: 1, color: "#FFFFFF", fontSize: 13.5, fontWeight: "700" },
  reportMeta: { color: "rgba(255,255,255,0.6)", fontSize: 11.5, fontWeight: "600" },
  reportRule: { color: "rgba(255,255,255,0.45)", fontSize: 11, lineHeight: 15, textAlign: "center" },
  endGrid: { width: "100%", flexDirection: "row", flexWrap: "wrap", gap: 8 },
  endBtn: { flex: 1, height: 44, borderRadius: 22, backgroundColor: "#C8441A", alignItems: "center", justifyContent: "center" },
  endBtnText: { color: "#FFFFFF", fontSize: 13.5, fontWeight: "900" },
});

/** Entonnoir de vente : chaque étape en barre, avec le taux de passage depuis l'étape précédente. */
function EndFunnel({ steps }: { steps: Array<{ label: string; value: number }> }) {
  const top = Math.max(1, steps[0]?.value || 0);
  return (
    <View style={studio.funnel}>
      <Text style={studio.reportLabel}>Parcours des spectateurs</Text>
      {steps.map((st, i) => {
        const prev = i > 0 ? steps[i - 1].value : 0;
        const rate = i > 0 && prev > 0 ? Math.round((st.value / prev) * 100) : null;
        return (
          <View key={st.label} style={studio.funnelRow}>
            <Text style={studio.funnelLabel} numberOfLines={1}>{st.label}</Text>
            <View style={studio.funnelTrack}><View style={[studio.funnelFill, { width: `${Math.max(st.value > 0 ? 4 : 0, Math.round((st.value / top) * 100))}%` }]} /></View>
            <Text style={studio.funnelValue}>{st.value}</Text>
            <Text style={studio.funnelRate}>{rate != null ? `${rate} %` : ""}</Text>
          </View>
        );
      })}
    </View>
  );
}

function EndStat({ label, value }: { label: string; value: string }) {
  return (
    <View style={endStyles.cell}>
      <Text style={endStyles.value}>{value}</Text>
      <Text style={endStyles.label}>{label}</Text>
    </View>
  );
}

function ProductManagerModal({
  visible,
  mode,
  products,
  catalogProducts,
  stats,
  drafts,
  savingId,
  onClose,
  onPin,
  onAddProduct,
  onDraftChange,
  onSaveProduct,
  onRemoveProduct,
  onGoOnline,
  liveId,
  sessionId,
  onProductsReplaced,
}: {
  liveId?: number;
  sessionId?: string | null;
  onProductsReplaced?: (products: LiveCommerceProduct[]) => void;
  onGoOnline?: (id: number) => Promise<boolean> | void;
  visible: boolean;
  mode: ProductManagerMode;
  products: LiveProduct[];
  catalogProducts: LiveProduct[];
  stats: LiveStat[];
  drafts: Record<number, ProductDraft>;
  savingId: number | null;
  onClose: () => void;
  onPin: (id: number) => void | Promise<void>;
  onAddProduct: (product: LiveProduct) => void;
  onDraftChange: (product: LiveProduct, patch: Partial<ProductDraft>) => void;
  onSaveProduct: (product: LiveProduct) => void;
  onRemoveProduct: (product: LiveProduct) => void;
}) {
  const title =
    mode === "coupon" ? "Coupons du live" : mode === "stats" ? "Statistiques en direct" : mode === "settings" ? "Prix et stock du live" : "Produits du live";
  const subtitle =
    mode === "coupon" ? "Créez une vraie réduction (pourcentage ou montant) sur un produit ou tout le live : annoncée dans le chat et appliquée au panier."
      : mode === "stats" ? "Mis à jour pendant le live."
        : mode === "settings" ? "Prix pendant le live et quantité mise en vente. Vide = prix et stock normaux."
          : "Touchez « Présenter » : le produit s'affiche chez tous les spectateurs.";
  const [pmTab, setPmTab] = useState<"live" | "add">("live");
  const [openEditor, setOpenEditor] = useState<number | null>(null);
  const { height: sheetWinH } = useWindowDimensions();
  const [search, setSearch] = useState("");
  const [category, setCategory] = useState("Tous");
  const categories = useMemo(() => ["Tous", ...Array.from(new Set(catalogProducts.map((p) => p.category || "Catalogue")))], [catalogProducts]);
  const filteredCatalog = useMemo(() => {
    const q = search.trim().toLowerCase();
    return catalogProducts.filter((product) => {
      const matchesSearch = !q || `${product.name} ${product.category || ""} ${product.variantSummary || ""}`.toLowerCase().includes(q);
      const matchesCategory = category === "Tous" || (product.category || "Catalogue") === category;
      return matchesSearch && matchesCategory;
    });
  }, [catalogProducts, category, search]);
  return (
    <Modal hardwareAccelerated visible={visible} transparent animationType="slide" onRequestClose={onClose}>
      <View style={managerStyles.backdrop}>
        <View style={managerStyles.sheet}>
          <View style={managerStyles.handle} />
          <View style={managerStyles.header}>
            <View style={{ flex: 1 }}>
              <Text style={managerStyles.title}>{title}</Text>
              <Text style={managerStyles.subtitle}>{subtitle}</Text>
            </View>
            <Pressable accessibilityRole="button" onPress={onClose} style={managerStyles.close}>
              <Ionicons name="close" size={16} color="#FFFFFF" />
            </Pressable>
          </View>

          {mode === "stats" ? (
            <View style={managerStyles.grid}>
              {stats.map((s) => (
                <View key={`manager-${s.key}`} style={managerStyles.stat}>
                  <Text style={managerStyles.statValue}>{s.value}</Text>
                  <Text style={managerStyles.statLabel}>{s.label}</Text>
                </View>
              ))}
            </View>
          ) : null}

          {mode === "coupon" ? (
            products.length === 0 || !liveId ? (
              <View style={managerStyles.notice}>
                <Ionicons name="cube-outline" size={18} color="#A3A3A3" />
                <Text style={managerStyles.noticeText}>Aucun produit lié. Ajoutez d'abord un produit au live.</Text>
              </View>
            ) : (
              <LiveCouponPanel
                liveId={liveId}
                sessionId={sessionId}
                maxHeight={Math.round(sheetWinH * 0.66)}
                products={products.map((p) => ({ id: p.id, name: p.name, image: p.image, price: p.price, couponCode: p.couponCode, coupon: p.coupon }))}
                onProducts={(list) => onProductsReplaced?.(list)}
              />
            )
          ) : null}

          {mode === "settings" ? (
            <ScrollView style={{ maxHeight: Math.round(sheetWinH * 0.62) }} contentContainerStyle={{ gap: 8 }} keyboardShouldPersistTaps="handled">
              {products.length === 0 ? (
                <View style={managerStyles.notice}>
                  <Ionicons name="cube-outline" size={18} color="#A3A3A3" />
                  <Text style={managerStyles.noticeText}>Ajoutez un produit pour ouvrir ses parametres live.</Text>
                </View>
              ) : null}
              {products.map((product) => (
                <LiveProductEditor
                  key={`settings-editor-${productDraftKey(product)}`}
                  product={product}
                  draft={drafts[productDraftKey(product)] || draftFromProduct(product)}
                  saving={savingId === productDraftKey(product)}
                  onDraftChange={onDraftChange}
                  onSave={onSaveProduct}
                  onRemove={onRemoveProduct}
                  onPin={onPin}
                />
              ))}
            </ScrollView>
          ) : null}

          {(mode === "products" || !mode) ? (
            <>
              <View style={managerStyles.segment}>
                {([["live", `Dans le live (${products.length})`], ["add", "Ajouter depuis la boutique"]] as const).map(([key, label]) => (
                  <Pressable key={key} accessibilityRole="tab" accessibilityState={{ selected: pmTab === key }} onPress={() => setPmTab(key)} style={[managerStyles.segmentItem, pmTab === key && managerStyles.segmentItemOn]}>
                    <Text style={[managerStyles.segmentText, pmTab === key && managerStyles.segmentTextOn]} numberOfLines={1}>{label}</Text>
                  </Pressable>
                ))}
              </View>
              <ScrollView style={{ maxHeight: Math.round(sheetWinH * 0.58) }} contentContainerStyle={{ gap: 7 }} keyboardShouldPersistTaps="handled">
                {pmTab === "live" ? (
                  <>
                    {products.length === 0 ? (
                      <View style={managerStyles.notice}>
                        <Ionicons name="cube-outline" size={16} color="#A3A3A3" />
                        <Text style={managerStyles.noticeText}>Aucun produit dans ce live. Ajoutez-en depuis l'onglet « Ajouter depuis la boutique ».</Text>
                      </View>
                    ) : null}
                    {products.map((product) => {
                      const key = productDraftKey(product);
                      const open = openEditor === key;
                      return (
                        <View key={`live-product-${key}`} style={{ gap: 6 }}>
                          <View style={[managerStyles.productRow, product.featured && managerStyles.productRowActive]}>
                            <Image source={{ uri: product.image }} style={managerStyles.productImg} resizeMode="cover" />
                            <View style={{ flex: 1, minWidth: 0 }}>
                              {product.featured ? <Text style={managerStyles.nowText}>● PRÉSENTÉ</Text> : null}
                              {product.online === false ? <Text style={managerStyles.offText}>HORS LIGNE · invisible pour les clients</Text> : null}
                              <Text style={managerStyles.productName} numberOfLines={1}>{product.name}</Text>
                              <Text style={[managerStyles.productMeta, product.stock <= 0 && { color: "#FCA5A5" }]} numberOfLines={1}>
                                {`${product.priceLive ? `${product.priceLive} (live)` : product.price} · ${product.stock <= 0 ? "épuisé" : `stock ${product.stock}`}${product.variantsCount ? ` · ${product.variantsCount} variantes` : ""}`}
                              </Text>
                            </View>
                            <Pressable accessibilityRole="button" accessibilityLabel="Régler prix et stock" onPress={() => setOpenEditor(open ? null : key)} style={managerStyles.iconAction}>
                              <Ionicons name={open ? "chevron-up" : "create-outline"} size={15} color="#FFFFFF" />
                            </Pressable>
                            {product.online === false && onGoOnline ? (
                              <Pressable accessibilityRole="button" onPress={() => void onGoOnline(product.id)} style={[managerStyles.productAction, { backgroundColor: "#15803D" }]}>
                                <Text style={managerStyles.productActionText}>Mettre en ligne</Text>
                              </Pressable>
                            ) : (
                              <Pressable accessibilityRole="button" disabled={product.featured} onPress={() => onPin(product.id)} style={[managerStyles.productAction, product.featured && managerStyles.productActionDone]}>
                                <Text style={managerStyles.productActionText}>{product.featured ? "À l'écran" : "Présenter"}</Text>
                              </Pressable>
                            )}
                          </View>
                          {open ? (
                            <LiveProductEditor
                              product={product}
                              draft={drafts[key] || draftFromProduct(product)}
                              saving={savingId === key}
                              compact
                              onDraftChange={onDraftChange}
                              onSave={onSaveProduct}
                              onRemove={onRemoveProduct}
                              onPin={onPin}
                            />
                          ) : null}
                        </View>
                      );
                    })}
                  </>
                ) : (
                  <>
                    <TextInput value={search} onChangeText={setSearch} placeholder="Rechercher un produit de la boutique" placeholderTextColor="#737373" style={managerStyles.search} />
                    <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={managerStyles.categoryRow}>
                      {categories.map((cat) => {
                        const active = cat === category;
                        return (
                          <Pressable key={`manager-cat-${cat}`} accessibilityRole="button" onPress={() => setCategory(cat)} style={[managerStyles.categoryChip, active && managerStyles.categoryChipActive]}>
                            <Text style={[managerStyles.categoryChipText, active && managerStyles.categoryChipTextActive]}>{cat}</Text>
                          </Pressable>
                        );
                      })}
                    </ScrollView>
                    {catalogProducts.length === 0 ? (
                      <View style={managerStyles.notice}>
                        <Ionicons name="cube-outline" size={16} color="#A3A3A3" />
                        <Text style={managerStyles.noticeText}>Aucun produit dans la boutique. Ajoutez-en depuis l'onglet Produits du tableau de bord.</Text>
                      </View>
                    ) : null}
                    {filteredCatalog.map((product) => {
                      const inLive = products.some((p) => p.id === product.id);
                      return (
                        <View key={`catalog-${product.id}`} style={managerStyles.productRow}>
                          <Image source={{ uri: product.image }} style={managerStyles.productImg} resizeMode="cover" />
                          <View style={{ flex: 1, minWidth: 0 }}>
                            <Text style={managerStyles.productName} numberOfLines={1}>{product.name}</Text>
                            <Text style={managerStyles.productMeta} numberOfLines={1}>{`${product.price} · stock ${product.stock}${product.variantsCount ? ` · ${product.variantsCount} variantes` : ""}`}</Text>
                          </View>
                          {!product.isActive ? <View style={managerStyles.inactiveChip}><Text style={managerStyles.inactiveChipText}>Inactif</Text></View> : null}
                          <Pressable accessibilityRole="button" disabled={inLive} onPress={() => onAddProduct(product)} style={[managerStyles.productAction, inLive && managerStyles.productActionDone]}>
                            <Ionicons name={inLive ? "checkmark" : "add"} size={13} color="#FFFFFF" />
                            <Text style={managerStyles.productActionText}>{inLive ? "Dans le live" : "Ajouter"}</Text>
                          </Pressable>
                        </View>
                      );
                    })}
                  </>
                )}
              </ScrollView>
            </>
          ) : null}
        </View>
      </View>
    </Modal>
  );
}

function LiveProductEditor({
  product,
  draft,
  saving,
  couponOnly,
  compact,
  onDraftChange,
  onSave,
  onRemove,
  onPin,
}: {
  product: LiveProduct;
  draft: ProductDraft;
  saving: boolean;
  couponOnly?: boolean;
  compact?: boolean;
  onDraftChange: (product: LiveProduct, patch: Partial<ProductDraft>) => void;
  onSave: (product: LiveProduct) => void;
  onRemove: (product: LiveProduct) => void;
  onPin: (id: number) => void | Promise<void>;
}) {
  const stockNumber = Number(draft.stock_live || product.stock || 0);
  const stockRisk = stockNumber <= 0;
  const variants = product.variants || [];
  const updateVariantDraft = (
    variant: LiveProductVariant,
    patch: Partial<{ price_live: string; stock_live: string; active: boolean }>
  ) => {
    const current = draft.variants?.[variant.variant_key] || {
      color_id: variant.color_id,
      size_id: variant.size_id,
      price_live: variant.price_live !== null && variant.price_live !== undefined ? String(variant.price_live) : draft.price_live,
      stock_live: variant.stock_live !== null && variant.stock_live !== undefined ? String(variant.stock_live) : draft.stock_live,
      active: variant.active !== false,
    };
    onDraftChange(product, {
      variants: {
        ...(draft.variants || {}),
        [variant.variant_key]: { ...current, ...patch },
      },
    });
  };
  return (
    <View style={[managerStyles.editorCard, compact && managerStyles.editorCardCompact]}>
      <View style={managerStyles.editorHead}>
        <View style={{ flex: 1 }}>
          <Text numberOfLines={1} style={managerStyles.editorTitle}>{product.name}</Text>
          <Text style={[managerStyles.editorMeta, stockRisk && managerStyles.editorMetaDanger]}>
            {stockRisk ? "Stock épuisé : achat bloqué" : `Stock du live : ${stockNumber}`} {product.couponCode ? `- coupon ${product.couponCode}` : ""}
          </Text>
        </View>
        {product.featured ? (
          <View style={managerStyles.editorFeatured}>
            <Ionicons name="flash" size={10} color="#FDBA9B" />
            <Text style={managerStyles.editorFeaturedText}>À l'écran</Text>
          </View>
        ) : null}
      </View>

      <View style={managerStyles.editorFields}>
        {!couponOnly ? (
          <>
            <View style={managerStyles.editorField}>
              <Text style={managerStyles.editorLabel}>Prix du live</Text>
              <TextInput
                value={draft.price_live}
                onChangeText={(value) => onDraftChange(product, { price_live: value })}
                placeholder="Prix"
                placeholderTextColor="#737373"
                keyboardType="decimal-pad"
                style={managerStyles.editorInput}
              />
            </View>
            <View style={managerStyles.editorField}>
              <Text style={managerStyles.editorLabel}>Stock mis en vente</Text>
              <TextInput
                value={draft.stock_live}
                onChangeText={(value) => onDraftChange(product, { stock_live: value.replace(/[^0-9]/g, "") })}
                placeholder="Stock"
                placeholderTextColor="#737373"
                keyboardType="number-pad"
                style={managerStyles.editorInput}
              />
            </View>
          </>
        ) : null}
        <View style={[managerStyles.editorField, couponOnly && { flex: 1 }]}>
          <Text style={managerStyles.editorLabel}>Coupon</Text>
          <TextInput
            value={draft.coupon_code}
            onChangeText={(value) => onDraftChange(product, { coupon_code: value.toUpperCase().replace(/[^A-Z0-9_-]/g, "") })}
            placeholder="LIVE10"
            placeholderTextColor="#737373"
            autoCapitalize="characters"
            style={managerStyles.editorInput}
          />
        </View>
      </View>

      {!couponOnly && variants.length ? (
        <View style={managerStyles.variantEditor}>
          <View style={managerStyles.variantEditorHead}>
            <Ionicons name="options-outline" size={12} color="#A3A3A3" />
            <Text style={managerStyles.variantEditorTitle}>Par variante : prix · stock · visible</Text>
          </View>
          {variants.slice(0, compact ? 3 : 8).map((variant) => {
            const variantDraft = draft.variants?.[variant.variant_key];
            const label = `${variant.color_name || "Standard"} / ${variant.size_name || "Standard"}`;
            return (
              <View key={`variant-edit-${product.id}-${variant.variant_key}`} style={managerStyles.variantEditRow}>
                <View style={{ flex: 1 }}>
                  <Text numberOfLines={1} style={managerStyles.variantEditName}>{label}</Text>
                  <Text style={managerStyles.variantEditSub}>{(variantDraft?.active ?? (variant.active !== false)) ? "Visible pendant le live" : "Masquée pendant le live"}</Text>
                </View>
                <TextInput
                  value={variantDraft?.price_live ?? (variant.price_live !== null && variant.price_live !== undefined ? String(variant.price_live) : draft.price_live)}
                  onChangeText={(value) => updateVariantDraft(variant, { price_live: value })}
                  placeholder="Prix"
                  placeholderTextColor="#737373"
                  keyboardType="decimal-pad"
                  style={managerStyles.variantEditInput}
                />
                <TextInput
                  value={variantDraft?.stock_live ?? (variant.stock_live !== null && variant.stock_live !== undefined ? String(variant.stock_live) : draft.stock_live)}
                  onChangeText={(value) => updateVariantDraft(variant, { stock_live: value.replace(/[^0-9]/g, "") })}
                  placeholder="Stock"
                  placeholderTextColor="#737373"
                  keyboardType="number-pad"
                  style={managerStyles.variantEditInputSmall}
                />
                <Switch
                  value={variantDraft?.active ?? (variant.active !== false)}
                  onValueChange={(active) => updateVariantDraft(variant, { active })}
                  trackColor={{ true: "#A3A3A3", false: "#374151" }}
                  thumbColor="#FFFFFF"
                />
              </View>
            );
          })}
          {variants.length > (compact ? 3 : 8) ? <Text style={managerStyles.variantMore}>+ {variants.length - (compact ? 3 : 8)} variantes visibles dans le gestionnaire complet.</Text> : null}
        </View>
      ) : null}

      <View style={managerStyles.editorActions}>
        <Pressable accessibilityRole="button" onPress={() => onPin(product.id)} style={managerStyles.editorGhostBtn}>
          <Ionicons name="flash-outline" size={12} color="#FDBA9B" />
          <Text style={managerStyles.editorGhostText}>Présenter</Text>
        </Pressable>
        <Pressable accessibilityRole="button" onPress={() => onSave(product)} disabled={saving} style={[managerStyles.editorSaveBtn, saving && managerStyles.editorBtnDisabled]}>
          <Ionicons name={couponOnly ? "ticket-outline" : "save-outline"} size={12} color="#FFFFFF" />
          <Text style={managerStyles.editorSaveText}>{saving ? "..." : couponOnly ? "Activer coupon" : "Enregistrer"}</Text>
        </Pressable>
        <Pressable accessibilityRole="button" onPress={() => onRemove(product)} disabled={saving} style={managerStyles.editorRemoveBtn}>
          <Ionicons name="trash-outline" size={12} color="#FFFFFF" />
        </Pressable>
      </View>
    </View>
  );
}

function ActionBtn({ icon, label, active, onPress }: { icon: keyof typeof Ionicons.glyphMap; label: string; active?: boolean; onPress?: () => void }) {
  return (
    <Pressable accessibilityRole="button" onPress={onPress} style={[actionStyles.btn, active && actionStyles.btnActive]}>
      <Ionicons name={icon} size={14} color={active ? "#FDBA9B" : "#C8441A"} />
      <Text style={[actionStyles.label, active && actionStyles.labelActive]}>{label}</Text>
    </Pressable>
  );
}

function ControlBtn({ icon, label, active, onPress }: { icon: keyof typeof Ionicons.glyphMap; label: string; active?: boolean; onPress?: () => void }) {
  return (
    <Pressable accessibilityRole="button" onPress={onPress} style={controlStyles.btn}>
      <View style={[controlStyles.iconWrap, active && controlStyles.iconWrapActive]}>
        <Ionicons name={icon} size={18} color="#FFFFFF" />
      </View>
      <Text style={[controlStyles.label, active && controlStyles.labelActive]}>{label}</Text>
    </Pressable>
  );
}

function badgeStyle(kind: ChatItem["badge"]) {
  switch (kind) {
    case "VIP":
      return { backgroundColor: "#F59E0B" };
    case "Moderateur":
      return { backgroundColor: "#C8441A" };
    case "Fournisseur":
      return { backgroundColor: "#C8441A" };
    case "Admin":
      return { backgroundColor: "#0EA5E9" };
    case "Acheteur":
      return { backgroundColor: "#22C55E" };
    default:
      return { backgroundColor: "#525252" };
  }
}

function normalizeChatBadge(comment: LiveCommerceComment): ChatItem["badge"] {
  const raw = String(comment.badge || comment.role || "").toLowerCase();
  if (raw.includes("fourn")) return "Fournisseur";
  if (raw.includes("moder")) return "Moderateur";
  if (raw.includes("admin")) return "Admin";
  if (raw.includes("acheteur")) return "Acheteur";
  if (raw.includes("vip")) return "VIP";
  return "Client";
}

function interventionLabel(status: string) {
  switch (status) {
    case "accepted":
      return "à l'écran";
    case "waiting":
      return "mis en attente";
    case "refused":
      return "refuse";
    case "removed":
      return "retire du live";
    default:
      return "nouvelle demande";
  }
}

const endStyles = StyleSheet.create({
  cell: { flexBasis: "47%", flexGrow: 1, paddingVertical: 10, paddingHorizontal: 12, borderRadius: 12, backgroundColor: "rgba(255,255,255,0.06)" },
  value: { color: "#FFFFFF", fontSize: 18, fontWeight: "900" },
  label: { color: "#A3A3A3", fontSize: 11.5, marginTop: 2 },
});

const actionStyles = StyleSheet.create({
  btn: {
    alignItems: "center",
    backgroundColor: "rgba(200,68,26,0.08)",
    borderColor: "rgba(200,68,26,0.25)",
    borderRadius: 10,
    borderWidth: StyleSheet.hairlineWidth,
    flexDirection: "row",
    gap: 8,
    paddingHorizontal: 12,
    paddingVertical: 10,
  },
  btnActive: {
    backgroundColor: "rgba(253,186,155,0.10)",
    borderColor: "rgba(253,186,155,0.4)",
  },
  label: { color: "#F5F5F5", fontSize: 13.5, fontWeight: "600" },
  labelActive: { color: "#FDBA9B" },
});

const managerStyles = StyleSheet.create({
  backdrop: { flex: 1, backgroundColor: "rgba(0,0,0,0.62)", justifyContent: "flex-end" },
  sheet: { backgroundColor: "#141414", borderTopLeftRadius: 22, borderTopRightRadius: 22, borderWidth: 1, borderColor: "rgba(255,255,255,0.1)", gap: 10, padding: 14, paddingBottom: 22, minHeight: "75%" },
  handle: { alignSelf: "center", width: 38, height: 4, borderRadius: 2, backgroundColor: "rgba(255,255,255,0.22)" },
  subtitle: { color: "rgba(255,255,255,0.55)", fontSize: 11.5, lineHeight: 15, marginTop: 2 },
  segment: { flexDirection: "row", gap: 4, padding: 3, borderRadius: 11, backgroundColor: "rgba(255,255,255,0.06)" },
  segmentItem: { flex: 1, height: 30, borderRadius: 8, alignItems: "center", justifyContent: "center", paddingHorizontal: 6 },
  segmentItemOn: { backgroundColor: "#FFFFFF" },
  segmentText: { color: "rgba(255,255,255,0.7)", fontSize: 12, fontWeight: "800" },
  segmentTextOn: { color: "#141414" },
  nowText: { color: "#FDBA9B", fontSize: 9.5, fontWeight: "900", letterSpacing: 0.8 },
  offText: { color: "#FCA5A5", fontSize: 9.5, fontWeight: "900", letterSpacing: 0.4 },
  iconAction: { width: 30, height: 30, borderRadius: 15, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(255,255,255,0.1)" },
  productActionDone: { backgroundColor: "rgba(255,255,255,0.14)" },
  header: { alignItems: "flex-start", flexDirection: "row", justifyContent: "space-between", gap: 10 },
  title: { color: "#FFFFFF", fontSize: 15, fontWeight: "900" },
  close: { alignItems: "center", backgroundColor: "rgba(255,255,255,0.10)", borderRadius: 15, height: 30, justifyContent: "center", width: 30 },
  grid: { flexDirection: "row", flexWrap: "wrap", gap: 8 },
  stat: { backgroundColor: "rgba(255,255,255,0.06)", borderColor: "rgba(255,255,255,0.10)", borderRadius: 12, borderWidth: 1, minWidth: "30%", padding: 10 },
  statValue: { color: "#FFFFFF", fontSize: 15, fontWeight: "900" },
  statLabel: { color: "#A3A3A3", fontSize: 11.5, fontWeight: "800", marginTop: 2 },
  notice: { alignItems: "center", backgroundColor: "rgba(255,255,255,0.05)", borderColor: "rgba(255,255,255,0.08)", borderRadius: 12, borderWidth: 1, flexDirection: "row", gap: 9, padding: 10 },
  noticeText: { color: "#D4D4D4", flex: 1, fontSize: 12, fontWeight: "600", lineHeight: 16 },
  catalogHero: { alignItems: "center", backgroundColor: "rgba(253,186,155,0.08)", borderColor: "rgba(253,186,155,0.24)", borderRadius: 16, borderWidth: 1, flexDirection: "row", gap: 10, padding: 12 },
  catalogHeroIcon: { alignItems: "center", backgroundColor: "rgba(253,186,155,0.16)", borderRadius: 13, height: 40, justifyContent: "center", width: 40 },
  catalogHeroTitle: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
  catalogHeroText: { color: "#D4D4D4", fontSize: 12.5, fontWeight: "800", marginTop: 2 },
  search: { backgroundColor: "rgba(255,255,255,0.06)", borderColor: "rgba(255,255,255,0.10)", borderRadius: 18, borderWidth: 1, color: "#FFFFFF", fontSize: 13, fontWeight: "600", paddingHorizontal: 13, height: 36 },
  categoryRow: { gap: 7, paddingRight: 4 },
  categoryChip: { backgroundColor: "rgba(255,255,255,0.06)", borderColor: "rgba(255,255,255,0.10)", borderRadius: 999, borderWidth: 1, paddingHorizontal: 10, paddingVertical: 6 },
  categoryChipActive: { backgroundColor: "rgba(200,68,26,0.18)", borderColor: "rgba(200,68,26,0.42)" },
  categoryChipText: { color: "#A3A3A3", fontSize: 11.5, fontWeight: "900" },
  categoryChipTextActive: { color: "#FFFFFF" },
  productRow: { alignItems: "center", backgroundColor: "rgba(255,255,255,0.05)", borderColor: "rgba(255,255,255,0.08)", borderRadius: 12, borderWidth: 1, flexDirection: "row", gap: 9, padding: 7 },
  productRowActive: { backgroundColor: "rgba(200,68,26,0.14)", borderColor: "rgba(200,68,26,0.42)" },
  productImg: { borderRadius: 9, height: 40, width: 40, backgroundColor: "rgba(255,255,255,0.08)" },
  productName: { color: "#FFFFFF", fontSize: 12.5, fontWeight: "800" },
  productMeta: { color: "#A3A3A3", fontSize: 11, fontWeight: "700", marginTop: 1 },
  variantLine: { alignItems: "center", flexDirection: "row", gap: 4, marginTop: 3 },
  variantLineText: { color: "#A3A3A3", flex: 1, fontSize: 11.5, fontWeight: "900" },
  inactiveChip: { backgroundColor: "rgba(100,116,139,0.72)", borderRadius: 999, paddingHorizontal: 7, paddingVertical: 4 },
  inactiveChipText: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
  productAction: { alignItems: "center", backgroundColor: "#C8441A", borderRadius: 999, flexDirection: "row", gap: 4, height: 30, paddingHorizontal: 11 },
  productActionLive: { backgroundColor: "#C8441A" },
  productActionText: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
  editorCard: { backgroundColor: "rgba(255,255,255,0.04)", borderColor: "rgba(255,255,255,0.1)", borderRadius: 12, borderWidth: 1, gap: 8, padding: 9 },
  editorCardCompact: { marginLeft: 6 },
  editorHead: { alignItems: "center", flexDirection: "row", gap: 8 },
  editorTitle: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
  editorMeta: { color: "#A3A3A3", fontSize: 11.5, fontWeight: "800", marginTop: 2 },
  editorMetaDanger: { color: "#FCA5A5" },
  editorFeatured: { alignItems: "center", backgroundColor: "rgba(253,186,155,0.13)", borderColor: "rgba(253,186,155,0.34)", borderRadius: 999, borderWidth: 1, flexDirection: "row", gap: 3, paddingHorizontal: 7, paddingVertical: 4 },
  editorFeaturedText: { color: "#FDBA9B", fontSize: 11, fontWeight: "900" },
  editorFields: { flexDirection: "row", gap: 7 },
  editorField: { flex: 1 },
  editorLabel: { color: "#D4D4D4", fontSize: 11, fontWeight: "900", marginBottom: 4 },
  editorInput: { backgroundColor: "rgba(255,255,255,0.07)", borderColor: "rgba(255,255,255,0.10)", borderRadius: 10, borderWidth: 1, color: "#FFFFFF", fontSize: 13.5, fontWeight: "900", paddingHorizontal: 9, paddingVertical: 8 },
  variantEditor: { backgroundColor: "rgba(163,163,163,0.08)", borderColor: "rgba(163,163,163,0.20)", borderRadius: 13, borderWidth: 1, gap: 7, padding: 8 },
  variantEditorHead: { alignItems: "center", flexDirection: "row", gap: 6 },
  variantEditorTitle: { color: "rgba(255,255,255,0.8)", fontSize: 11, fontWeight: "900" },
  variantEditRow: { alignItems: "center", flexDirection: "row", gap: 7 },
  variantEditName: { color: "#FFFFFF", fontSize: 12.5, fontWeight: "900" },
  variantEditSub: { color: "#A3A3A3", fontSize: 11, fontWeight: "800", marginTop: 1 },
  variantEditInput: { backgroundColor: "rgba(255,255,255,0.07)", borderColor: "rgba(255,255,255,0.10)", borderRadius: 9, borderWidth: 1, color: "#FFFFFF", fontSize: 12.5, fontWeight: "900", paddingHorizontal: 7, paddingVertical: 6, width: 68 },
  variantEditInputSmall: { backgroundColor: "rgba(255,255,255,0.07)", borderColor: "rgba(255,255,255,0.10)", borderRadius: 9, borderWidth: 1, color: "#FFFFFF", fontSize: 12.5, fontWeight: "900", paddingHorizontal: 7, paddingVertical: 6, width: 54 },
  variantMore: { color: "#FDBA9B", fontSize: 11, fontWeight: "800" },
  editorActions: { alignItems: "center", flexDirection: "row", gap: 7 },
  editorGhostBtn: { alignItems: "center", backgroundColor: "rgba(253,186,155,0.08)", borderColor: "rgba(253,186,155,0.22)", borderRadius: 999, borderWidth: 1, flexDirection: "row", gap: 5, paddingHorizontal: 9, paddingVertical: 7 },
  editorGhostText: { color: "#FDBA9B", fontSize: 11, fontWeight: "900" },
  editorSaveBtn: { alignItems: "center", backgroundColor: "#C8441A", borderRadius: 999, flexDirection: "row", gap: 5, paddingHorizontal: 10, paddingVertical: 7 },
  editorSaveText: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
  editorRemoveBtn: { alignItems: "center", backgroundColor: "rgba(239,68,68,0.78)", borderRadius: 999, height: 30, justifyContent: "center", width: 30 },
  editorBtnDisabled: { opacity: 0.55 },
});

const controlStyles = StyleSheet.create({
  btn: { alignItems: "center", flex: 1, gap: 4 },
  iconWrap: { alignItems: "center", backgroundColor: "rgba(255,255,255,0.08)", borderRadius: 16, height: 32, justifyContent: "center", width: 32 },
  iconWrapActive: { backgroundColor: "#C8441A" },
  label: { color: "#A3A3A3", fontSize: 12.5 },
  labelActive: { color: "#FFFFFF", fontWeight: "800" },
});

function makeStyles(isDark: boolean) {
  const bg = "#0F0F0F";
  const card = "#0A0A0A";
  const cardBorder = "rgba(200,68,26,0.20)";
  const text = "#FFFFFF";
  const muted = "#A3A3A3";
  return StyleSheet.create({
    root: { backgroundColor: bg, flex: 1 },
    row: { alignItems: "center", flexDirection: "row", gap: 6 },

    topBar: {
      alignItems: "center",
      flexDirection: "row",
      justifyContent: "space-between",
      paddingBottom: 10,
      paddingHorizontal: 14,
      paddingTop: 14,
    },
    topLeft: { alignItems: "center", flexDirection: "row", gap: 8 },
    topRight: { alignItems: "center", flexDirection: "row", gap: 8 },
    topTitle: { color: text, fontSize: 17, fontWeight: "800" },
    recPulse: { backgroundColor: "#22C55E", borderRadius: 4, height: 8, width: 8 },
    timer: { color: text, fontSize: 15, fontWeight: "700" },
    viewerPill: {
      alignItems: "center",
      backgroundColor: "rgba(255,255,255,0.10)",
      borderRadius: 999,
      flexDirection: "row",
      gap: 5,
      paddingHorizontal: 10,
      paddingVertical: 5,
    },
    viewerTxt: { color: text, fontSize: 13.5, fontWeight: "700" },
    powerBtn: {
      alignItems: "center",
      backgroundColor: "rgba(239,68,68,0.18)",
      borderColor: "rgba(239,68,68,0.4)",
      borderRadius: 16,
      borderWidth: StyleSheet.hairlineWidth,
      height: 32,
      justifyContent: "center",
      width: 32,
    },

    statsRow: { flexDirection: "row", flexWrap: "wrap", gap: 8, paddingHorizontal: 12 },
    statCard: {
      backgroundColor: card,
      borderColor: cardBorder,
      borderRadius: 12,
      borderWidth: StyleSheet.hairlineWidth,
      flexGrow: 1,
      flexBasis: "22%",
      padding: 10,
    },
    statLabel: { color: muted, fontSize: 12.5 },
    statValue: { color: text, fontSize: 15, fontWeight: "800", marginTop: 2 },
    statDeltaRow: { alignItems: "center", flexDirection: "row", gap: 3, marginTop: 2 },
    statDelta: { fontSize: 12.5, fontWeight: "700" },
    statDeltaPos: { color: "#22C55E" },
    statDeltaNeg: { color: "#EF4444" },
    pilotCard: { marginHorizontal: 12, marginTop: 10 },
    pilotGradient: { alignItems: "center", borderColor: "rgba(255,255,255,0.10)", borderRadius: 16, borderWidth: StyleSheet.hairlineWidth, flexDirection: "row", gap: 10, padding: 12 },
    pilotIcon: { alignItems: "center", backgroundColor: "rgba(253,186,155,0.16)", borderRadius: 13, height: 40, justifyContent: "center", width: 40 },
    pilotTitle: { color: text, fontSize: 14, fontWeight: "900" },
    pilotText: { color: muted, fontSize: 11.5, fontWeight: "800", marginTop: 2 },
    pilotMiniRow: { flexDirection: "row", flexWrap: "wrap", gap: 5, marginTop: 6 },
    pilotMiniText: { backgroundColor: "rgba(255,255,255,0.08)", borderRadius: 999, color: "#F5F5F5", fontSize: 11, fontWeight: "900", overflow: "hidden", paddingHorizontal: 7, paddingVertical: 3 },
    pilotBtn: { backgroundColor: "#C8441A", borderRadius: 999, paddingHorizontal: 10, paddingVertical: 7 },
    pilotBtnText: { color: "#FFFFFF", fontSize: 11.5, fontWeight: "900" },

    middleRow: { flexDirection: "column", gap: 12, padding: 16 },
    cameraOff: { ...StyleSheet.absoluteFillObject, alignItems: "center", justifyContent: "center", gap: 8, backgroundColor: "#141414" },
    cameraOffText: { color: "rgba(255,255,255,0.7)", fontSize: 15, fontWeight: "700" },
    videoCol: { gap: 10 },
    videoCard: {
      aspectRatio: 0.8,
      backgroundColor: "#000",
      borderRadius: 14,
      overflow: "hidden",
      position: "relative",
    },
    liveBadge: {
      backgroundColor: "#EF4444",
      borderRadius: 6,
      left: 8,
      paddingHorizontal: 8,
      paddingVertical: 3,
      position: "absolute",
      top: 8,
    },
    liveBadgeTxt: { color: text, fontSize: 12.5, fontWeight: "800", letterSpacing: 0.5 },
    cameraStatusPill: {
      alignItems: "center",
      backgroundColor: "rgba(0,0,0,0.48)",
      borderRadius: 999,
      bottom: 8,
      flexDirection: "row",
      gap: 4,
      left: 8,
      paddingHorizontal: 8,
      paddingVertical: 4,
      position: "absolute",
    },
    cohostStatusPill: {
      alignItems: "center",
      backgroundColor: "rgba(14,165,233,0.70)",
      borderRadius: 999,
      bottom: 42,
      flexDirection: "row",
      gap: 4,
      left: 8,
      paddingHorizontal: 8,
      paddingVertical: 4,
      position: "absolute",
    },
    dropCountdownPill: {
      alignItems: "center",
      backgroundColor: "rgba(200,68,26,0.72)",
      borderRadius: 999,
      bottom: 8,
      flexDirection: "row",
      gap: 4,
      right: 8,
      paddingHorizontal: 8,
      paddingVertical: 4,
      position: "absolute",
    },
    cameraStatusText: { color: text, fontSize: 11.5, fontWeight: "900" },
    editVideoBtn: {
      alignItems: "center",
      backgroundColor: "rgba(200,68,26,0.7)",
      borderRadius: 12,
      height: 24,
      justifyContent: "center",
      position: "absolute",
      right: 8,
      top: 8,
      width: 24,
    },
    pinNotice: {
      alignItems: "center",
      backgroundColor: "rgba(20,20,20,0.82)",
      borderColor: "rgba(253,186,155,0.38)",
      borderRadius: 14,
      borderWidth: 1,
      bottom: 10,
      flexDirection: "row",
      gap: 8,
      left: 10,
      paddingHorizontal: 10,
      paddingVertical: 8,
      position: "absolute",
      right: 10,
    },
    pinNoticeTitle: { color: "#FDBA9B", fontSize: 11.5, fontWeight: "900" },
    pinNoticeText: { color: "#FFFFFF", fontSize: 13.5, fontWeight: "900", marginTop: 1 },

    featCard: {
      alignItems: "center",
      backgroundColor: card,
      borderColor: cardBorder,
      borderRadius: 12,
      borderWidth: StyleSheet.hairlineWidth,
      flexDirection: "row",
      gap: 8,
      padding: 8,
    },
    featImg: { borderRadius: 8, height: 36, width: 36 },
    featName: { color: text, flex: 1, fontSize: 13.5, fontWeight: "700" },
    featPriceRow: { alignItems: "center", flexDirection: "row", gap: 5, marginTop: 1 },
    featPrice: { color: text, fontSize: 13.5, fontWeight: "800" },
    featOld: { color: muted, fontSize: 11.5, textDecorationLine: "line-through" },
    featStock: { color: muted, fontSize: 11.5, marginTop: 1 },
    featSwap: {
      alignItems: "center",
      backgroundColor: "rgba(255,255,255,0.05)",
      borderRadius: 11,
      height: 22,
      justifyContent: "center",
      width: 22,
    },
    featCta: {
      alignItems: "center",
      backgroundColor: "#C8441A",
      borderRadius: 10,
      paddingVertical: 9,
    },
    featCtaTxt: { color: text, fontSize: 14, fontWeight: "800" },

    chatCard: {
      backgroundColor: card,
      borderColor: cardBorder,
      borderRadius: 14,
      borderWidth: StyleSheet.hairlineWidth,
      gap: 12,
      padding: 16,
    },
    chatTitle: { color: text, fontSize: 16, fontWeight: "900" },
    chatRow: { alignItems: "center", flexDirection: "row", gap: 7 },
    chatEmpty: { alignItems: "center", gap: 5, paddingVertical: 12 },
    chatAvatar: { borderRadius: 16, height: 32, width: 32 },
    chatHeaderRow: { alignItems: "center", flexDirection: "row", gap: 5 },
    chatBadge: { borderRadius: 4, paddingHorizontal: 5, paddingVertical: 1 },
    chatBadgeTxt: { color: text, fontSize: 11, fontWeight: "800", letterSpacing: 0.3 },
    chatName: { color: text, fontSize: 15, fontWeight: "800" },
    chatMsg: { color: muted, fontSize: 15 },
    chatInputRow: {
      alignItems: "center",
      backgroundColor: "rgba(255,255,255,0.05)",
      borderRadius: 10,
      flexDirection: "row",
      gap: 6,
      marginTop: 4,
      paddingHorizontal: 8,
      paddingVertical: 4,
    },
    chatInput: { color: text, flex: 1, fontSize: 15, paddingVertical: 8 },
    chatSend: {
      alignItems: "center",
      backgroundColor: "#C8441A",
      borderRadius: 12,
      height: 24,
      justifyContent: "center",
      width: 24,
    },

    bottomRow: { flexDirection: "column", gap: 12, paddingHorizontal: 16 },
    prodCard: {
      backgroundColor: card,
      borderColor: cardBorder,
      borderRadius: 14,
      borderWidth: StyleSheet.hairlineWidth,
      gap: 12,
      padding: 16,
    },
    prodHeader: { alignItems: "center", flexDirection: "row", justifyContent: "space-between" },
    prodTitle: { color: text, fontSize: 16, fontWeight: "900" },
    prodLink: { color: text, fontSize: 15, fontWeight: "800", textDecorationLine: "underline" },
    prodRow: { alignItems: "center", flexDirection: "row", gap: 6 },
    prodImg: { borderRadius: 10, height: 48, width: 48 },
    prodName: { color: text, fontSize: 15, fontWeight: "800" },
    prodPrice: { color: text, fontSize: 15, fontWeight: "900" },
    prodOld: { color: muted, fontSize: 14, textDecorationLine: "line-through" },
    prodStock: { color: muted, fontSize: 14, marginTop: 2 },
    emptyProductRow: { alignItems: "center", backgroundColor: "rgba(255,255,255,0.04)", borderColor: "rgba(255,255,255,0.08)", borderRadius: 12, borderWidth: StyleSheet.hairlineWidth, flexDirection: "row", gap: 8, padding: 10 },

    actionCard: {
      backgroundColor: card,
      borderColor: cardBorder,
      borderRadius: 14,
      borderWidth: StyleSheet.hairlineWidth,
      gap: 12,
      padding: 16,
    },
    actionTitle: { color: text, fontSize: 16, fontWeight: "900" },

    interventionCard: {
      backgroundColor: card,
      borderColor: cardBorder,
      borderRadius: 14,
      borderWidth: StyleSheet.hairlineWidth,
      gap: 10,
      marginHorizontal: 12,
      marginTop: 10,
      padding: 10,
    },
    interventionRow: { alignItems: "center", backgroundColor: "rgba(255,255,255,0.04)", borderRadius: 12, flexDirection: "row", gap: 7, padding: 8 },
    interventionBtn: { alignItems: "center", backgroundColor: "rgba(253,186,155,0.12)", borderRadius: 10, height: 28, justifyContent: "center", width: 28 },
    interventionBtnOk: { alignItems: "center", backgroundColor: "#22C55E", borderRadius: 10, height: 28, justifyContent: "center", width: 28 },
    interventionBtnDanger: { alignItems: "center", backgroundColor: "#EF4444", borderRadius: 10, height: 28, justifyContent: "center", width: 28 },

    endLiveBtn: {
      alignItems: "center",
      backgroundColor: "#C8441A",
      borderRadius: 12,
      marginHorizontal: 12,
      marginTop: 12,
      paddingVertical: 13,
    },
    endLiveTxt: { color: text, fontSize: 15, fontWeight: "800" },

    bottomBar: {
      backgroundColor: "rgba(11,7,18,0.92)",
      borderTopColor: "rgba(255,255,255,0.08)",
      borderTopWidth: StyleSheet.hairlineWidth,
      flexDirection: "row",
      paddingHorizontal: 12,
      paddingTop: 8,
      paddingVertical: 8,
    },

    endRoot: { alignItems: "center", flex: 1, justifyContent: "center", padding: 20 },
    endCard: {
      alignItems: "center",
      backgroundColor: card,
      borderColor: cardBorder,
      borderRadius: 18,
      borderWidth: StyleSheet.hairlineWidth,
      maxWidth: 380,
      padding: 22,
      width: "100%",
    },
    endIconWrap: { marginBottom: 10 },
    endTitle: { color: text, fontSize: 20, fontWeight: "800" },
    endSub: { color: muted, fontSize: 14, marginTop: 4, textAlign: "center" },
    endStatsRow: { flexDirection: "row", marginBottom: 18, marginTop: 16, width: "100%" },
    endPrimaryBtn: {
      alignItems: "center",
      backgroundColor: "#C8441A",
      borderRadius: 10,
      paddingHorizontal: 20,
      paddingVertical: 12,
      width: "100%",
    },
    endPrimaryTxt: { color: text, fontSize: 15, fontWeight: "800" },
    flashDropBanner: { backgroundColor: "#FDBA9B", flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 6, paddingVertical: 7, paddingHorizontal: 12 },
    flashDropBannerText: { color: "#0A0A0A", fontSize: 14, fontWeight: "500" },
  });
}
