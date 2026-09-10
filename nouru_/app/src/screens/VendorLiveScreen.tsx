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
  getLiveStats,
  listVendorLiveProducts,
  pinLiveProduct,
  removeLiveProduct,
  runLiveAiModeration,
  saveLiveEvent,
  saveLiveVariants,
  sendLiveComment,
  startLiveFlashDrop,
  updateLiveIntervention,
  type LiveCommerceComment,
  type LiveCommerceEvent,
  type LiveCommerceProduct,
  type LiveInterventionRequest,
  type LiveProductVariant,
  type LiveVariantProduct,
} from "../api/liveCommerce";
import { useTheme } from "../context/ThemeContext";
import LiveVideoPlayer from "../modules/live/components/LiveVideoPlayer";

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

function priceLabel(value: number | null | undefined): string {
  return `${Number(value ?? 0).toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} EUR`;
}

function mapApiProduct(product: LiveCommerceProduct): LiveProduct {
  return {
    liveProductId: product.live_product_id,
    id: product.id,
    name: product.title,
    price: priceLabel(product.promo_price ?? product.price_live ?? product.price),
    oldPrice: product.old_price ? priceLabel(product.old_price) : "",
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
  };
}

function mapVariantProduct(product: LiveVariantProduct): LiveProduct {
  return {
    liveProductId: product.live_product_id,
    id: product.product_id,
    name: product.title,
    price: priceLabel(product.price_live ?? product.base_price),
    oldPrice: product.old_price ? priceLabel(product.old_price) : "",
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
  const [elapsed, setElapsed] = useState(0);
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
  const [cameraEnabled, setCameraEnabled] = useState(false);
  const [cameraFacing, setCameraFacing] = useState<CameraType>("back");
  const [micEnabled, setMicEnabled] = useState(false);
  const [chatDraft, setChatDraft] = useState("");
  const [ended, setEnded] = useState(false);
  const [liveDropSeconds, setLiveDropSeconds] = useState(0);
  const [beautyEnabled, setBeautyEnabled] = useState(false);
  const [aiModerationLabel, setAiModerationLabel] = useState("Pret");

  useEffect(() => {
    if (!liveId) return;
    let mounted = true;
    const load = async () => {
      const res = await getLiveEvent(liveId, { sessionId, timeoutMs: 9000 });
      if (!mounted || !res.ok || !res.data.success) return;
      const nextLive = res.data.live;
      const mappedProducts = (nextLive.products || []).map(mapApiProduct);
      setLive(nextLive);
      setLiveComments(nextLive.comments || []);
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
      if (res.data.comments) setLiveComments(res.data.comments);
      if (res.data.intervention_requests) setInterventions(res.data.intervention_requests);
    }, 3500);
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

  useEffect(() => {
    if (ended) return;
    const t = setInterval(() => {
      setElapsed((s) => s + 1);
    }, 1000);
    return () => clearInterval(t);
  }, [ended, liveId]);

  useEffect(() => {
    if (liveDropSeconds <= 0) return;
    const t = setInterval(() => {
      setLiveDropSeconds((value) => Math.max(0, value - 1));
    }, 1000);
    return () => clearInterval(t);
  }, [liveDropSeconds]);

  const livePulse = useRef(new Animated.Value(1)).current;
  useEffect(() => {
    Animated.loop(
      Animated.sequence([
        Animated.timing(livePulse, { toValue: 1.6, duration: 600, useNativeDriver: true }),
        Animated.timing(livePulse, { toValue: 1, duration: 600, useNativeDriver: true }),
      ])
    ).start();
  }, [livePulse]);

  const chatScrollRef = useRef<ScrollView | null>(null);
  useEffect(() => {
    chatScrollRef.current?.scrollToEnd({ animated: true });
  }, [liveComments]);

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
  const chatItems: ChatItem[] = liveComments.length
    ? liveComments.slice(-5).map((c) => ({
        id: c.id,
        name: c.user || "Client",
        badge: normalizeChatBadge(c),
        message: c.message,
        avatar: c.avatar_url || "https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&w=80&q=70",
      }))
    : [];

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

  const updateInterventionStatus = async (request: LiveInterventionRequest, status: "waiting" | "accepted" | "refused" | "removed") => {
    setInterventions((prev) => prev.map((item) => (item.id === request.id ? { ...item, status } : item)));
    if (!liveId) return;
    const res = await updateLiveIntervention(liveId, request.id, status, { sessionId, timeoutMs: 7000 });
    if (res.ok && res.data.success && res.data.requests) {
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
      { title: `${live?.title || "Live"} - clip ${formatElapsed(elapsed)}`, start_offset_seconds: Math.max(0, elapsed - 30), duration_seconds: 30 },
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
      setLiveDropSeconds(duration);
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

  const finishLive = async () => {
    if (liveId) {
      const res = await endLiveEvent(liveId, { sessionId, timeoutMs: 9000 });
      if (!res.ok || !res.data.success) {
        Alert.alert("Fin de live", res.ok ? res.data.error || "Le serveur n'a pas confirme la fin du live." : res.error);
        return;
      }
    }
    setEnded(true);
  };

  const submitChat = async () => {
    const message = chatDraft.trim();
    if (!message) return;
    setChatDraft("");
    if (!liveId) return;
    const res = await sendLiveComment(liveId, message, { sessionId, timeoutMs: 6000 });
    if (res.ok && res.data.success && res.data.comments) {
      setLiveComments(res.data.comments);
    }
  };

  if (ended) {
    return (
      <View style={styles.endRoot}>
        <LinearGradient colors={["#1A0F2E", "#0F0820"]} style={StyleSheet.absoluteFillObject} />
        <View style={styles.endCard}>
          <View style={styles.endIconWrap}>
            <Ionicons name="checkmark-circle" size={56} color="#22C55E" />
          </View>
          <Text style={styles.endTitle}>Live termine</Text>
          <Text style={styles.endSub}>Bravo ! Voici le bilan de votre session.</Text>
          <View style={styles.endStatsRow}>
            <EndStat label="Duree" value={formatElapsed(elapsed)} />
            <EndStat label="Ventes" value={`${sales.toLocaleString("fr-FR")} EUR`} />
            <EndStat label="Commandes" value={String(orders)} />
            <EndStat label="Pic spectateurs" value={viewers >= 1000 ? `${(viewers / 1000).toFixed(1)}K` : String(viewers)} />
          </View>
          <Pressable accessibilityRole="button" style={styles.endPrimaryBtn} onPress={onEndLive}>
            <Text style={styles.endPrimaryTxt}>Retour au tableau de bord</Text>
          </Pressable>
        </View>
      </View>
    );
  }

  if (!liveId) {
    return (
      <View style={styles.endRoot}>
        <LinearGradient colors={["#120A20", "#070B14"]} style={StyleSheet.absoluteFillObject} />
        <View style={styles.endCard}>
          <View style={styles.endIconWrap}>
            <Ionicons name="radio-outline" size={52} color="#A855F7" />
          </View>
          <Text style={styles.endTitle}>Aucun live en cours</Text>
          <Text style={styles.endSub}>Demarrez un live depuis la creation pour afficher le studio fournisseur.</Text>
          <Pressable accessibilityRole="button" style={styles.endPrimaryBtn} onPress={onEndLive}>
            <Text style={styles.endPrimaryTxt}>Retour</Text>
          </Pressable>
        </View>
      </View>
    );
  }

  return (
    <View style={styles.root}>
      <ScrollView style={{ flex: 1 }} contentContainerStyle={{ paddingBottom: Math.max(insets.bottom + 128, 150) }} showsVerticalScrollIndicator={false}>
        <View style={[styles.topBar, { paddingTop: Math.max(insets.top + 18, 34) }]}>
          <View style={styles.topLeft}>
            <Text style={styles.topTitle} numberOfLines={1}>{live?.title || "Live en cours"}</Text>
            <Animated.View style={[styles.recPulse, { transform: [{ scale: livePulse }], opacity: livePulse.interpolate({ inputRange: [1, 1.6], outputRange: [1, 0.3] }) }]} />
            <Text style={styles.timer}>{formatElapsed(elapsed)}</Text>
          </View>
          <View style={styles.topRight}>
            <View style={styles.viewerPill}>
              <Ionicons name="eye-outline" size={12} color="#FFFFFF" />
              <Text style={styles.viewerTxt}>{viewers >= 1000 ? `${(viewers / 1000).toFixed(1)}K` : String(viewers)}</Text>
            </View>
            <Pressable accessibilityRole="button" onPress={finishLive} style={styles.powerBtn}>
              <Ionicons name="power" size={16} color="#FFFFFF" />
            </Pressable>
          </View>
        </View>

        {liveDropSeconds > 0 ? (
          <View style={styles.flashDropBanner}>
            <Ionicons name="flash" size={14} color="#0B0B0F" />
            <Text style={styles.flashDropBannerText}>FLASH DROP ACTIF · {formatElapsed(liveDropSeconds)} restant</Text>
          </View>
        ) : null}
        <View style={styles.statsRow}>
          {stats.map((s) => (
            <View key={s.key} style={[styles.statCard, s.positive ? { backgroundColor: "rgba(34,197,94,0.08)" } : null]}>
              <Text style={styles.statLabel}>{s.label}</Text>
              <Text style={styles.statValue}>{s.value}</Text>
              <View style={styles.statDeltaRow}>
                <Text style={[styles.statDelta, s.positive ? styles.statDeltaPos : styles.statDeltaNeg]}>{s.delta}</Text>
                <Ionicons name={s.positive ? "trending-up" : "trending-down"} size={10} color={s.positive ? "#22C55E" : "#EF4444"} />
              </View>
            </View>
          ))}
        </View>

        <View style={styles.pilotCard}>
          <LinearGradient colors={["rgba(236,72,153,0.20)", "rgba(124,58,237,0.12)"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.pilotGradient}>
            <View style={styles.pilotIcon}>
              <Ionicons name="sparkles-outline" size={18} color="#FACC15" />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.pilotTitle}>Live Pilot Pro</Text>
              <Text style={styles.pilotText}>
                {livePilot.coverage}% du catalogue lie - {livePilot.variants} variantes pretes - {livePilot.stockRisk} alertes stock
              </Text>
              <View style={styles.pilotMiniRow}>
                <Text style={styles.pilotMiniText}>Co-hosts {acceptedCohosts.length}/4</Text>
                <Text style={styles.pilotMiniText}>Drop {liveDropSeconds > 0 ? formatElapsed(liveDropSeconds) : "pret"}</Text>
                <Text style={styles.pilotMiniText}>IA {aiModerationLabel}</Text>
              </View>
            </View>
            <Pressable accessibilityRole="button" onPress={() => setProductManagerMode("products")} style={styles.pilotBtn}>
              <Text style={styles.pilotBtnText}>Optimiser</Text>
            </Pressable>
          </LinearGradient>
        </View>

        <View style={styles.middleRow}>
          <View style={styles.videoCol}>
            <View style={styles.videoCard}>
              {cameraEnabled && cameraPermission?.granted && liveId ? (
                <LiveVideoPlayer
                  liveId={liveId}
                  sessionId={sessionId}
                  role="vendor"
                  isActive={!ended}
                  publishVideo={cameraEnabled}
                  publishAudio={micEnabled}
                  cameraFacing={cameraFacing}
                  preferLocalTrack
                  maxCohosts={4}
                  streamUrl={live?.stream_url}
                  style={StyleSheet.absoluteFillObject}
                />
              ) : (
                <Image source={{ uri: "https://images.unsplash.com/photo-1573461160327-b450ce3d8e7f?auto=format&fit=crop&w=600&q=70" }} style={StyleSheet.absoluteFillObject} />
              )}
              <View style={styles.liveBadge}>
                <Text style={styles.liveBadgeTxt}>LIVE</Text>
              </View>
              <View style={styles.cameraStatusPill}>
                <Ionicons name={cameraFacing === "back" ? "camera-reverse-outline" : "person-circle-outline"} size={11} color="#FFFFFF" />
                <Text style={styles.cameraStatusText}>{cameraEnabled ? (cameraFacing === "back" ? "Arriere" : "Avant") : "Camera off"}</Text>
              </View>
              {acceptedCohosts.length > 0 ? (
                <View style={styles.cohostStatusPill}>
                  <Ionicons name="people" size={11} color="#FFFFFF" />
                  <Text style={styles.cameraStatusText}>{acceptedCohosts.length} intervention(s)</Text>
                </View>
              ) : null}
              {liveDropSeconds > 0 ? (
                <View style={styles.dropCountdownPill}>
                  <Ionicons name="flash" size={11} color="#FACC15" />
                  <Text style={styles.cameraStatusText}>Drop {formatElapsed(liveDropSeconds)}</Text>
                </View>
              ) : null}
              <Pressable accessibilityRole="button" style={styles.editVideoBtn} onPress={flipCamera}>
                <Ionicons name="camera-reverse" size={12} color="#FFFFFF" />
              </Pressable>
              {highlightNotice ? (
                <View style={styles.pinNotice}>
                  <Ionicons name="flash" size={13} color="#FACC15" />
                  <View style={{ flex: 1 }}>
                    <Text style={styles.pinNoticeTitle}>Mis en avant</Text>
                    <Text numberOfLines={1} style={styles.pinNoticeText}>{highlightNotice.name}</Text>
                  </View>
                </View>
              ) : null}
            </View>

            {featuredProduct ? (
              <View style={styles.featCard}>
                <Image source={{ uri: featuredProduct.image }} style={styles.featImg} resizeMode="cover" />
                <View style={{ flex: 1 }}>
                  <View style={styles.row}>
                    <Text numberOfLines={1} style={styles.featName}>{featuredProduct.name}</Text>
                    <Ionicons name="flash" size={11} color="#FACC15" />
                  </View>
                  <View style={styles.featPriceRow}>
                    <Text style={styles.featPrice}>{featuredProduct.price}</Text>
                    {featuredProduct.oldPrice ? <Text style={styles.featOld}>{featuredProduct.oldPrice}</Text> : null}
                  </View>
                  <Text style={styles.featStock}>Stock : {featuredProduct.stock}</Text>
                </View>
                <Pressable accessibilityRole="button" style={styles.featSwap} onPress={() => setProductManagerMode("products")}>
                  <Ionicons name="swap-vertical" size={11} color="#94A3B8" />
                </Pressable>
              </View>
            ) : (
              <View style={styles.featCard}>
                <Ionicons name="cube-outline" size={18} color="#94A3B8" />
                <Text style={styles.featName}>Aucun produit lie au live</Text>
              </View>
            )}

            <Pressable accessibilityRole="button" style={styles.featCta} onPress={() => featuredProduct ? toggleProduct(featuredProduct.id) : setProductManagerMode("products")}>
              <Text style={styles.featCtaTxt}>{featuredProduct ? "Mettre en avant" : "Ajouter un produit"}</Text>
            </Pressable>
          </View>

          <View style={styles.chatCard}>
            <Text style={styles.chatTitle}>Chat en direct</Text>
            <ScrollView ref={chatScrollRef} style={{ maxHeight: 180 }} showsVerticalScrollIndicator={false} contentContainerStyle={{ gap: 8 }}>
              {chatItems.length === 0 ? (
                <View style={styles.chatEmpty}>
                  <Ionicons name="chatbubbles-outline" size={18} color="#64748B" />
                  <Text style={styles.chatMsg}>Aucun message pour le moment.</Text>
                </View>
              ) : null}
              {chatItems.map((c) => (
                <View key={c.id} style={styles.chatRow}>
                  <Image source={{ uri: c.avatar }} style={styles.chatAvatar} />
                  <View style={{ flex: 1 }}>
                    <View style={styles.chatHeaderRow}>
                      <View style={[styles.chatBadge, badgeStyle(c.badge)]}>
                        <Text style={styles.chatBadgeTxt}>{c.badge}</Text>
                      </View>
                      <Text style={styles.chatName}>{c.name}</Text>
                    </View>
                    <Text numberOfLines={1} style={styles.chatMsg}>{c.message}</Text>
                  </View>
                </View>
              ))}
            </ScrollView>
            <View style={styles.chatInputRow}>
              <TextInput value={chatDraft} onChangeText={setChatDraft} placeholder="Repondre..." placeholderTextColor="#64748B" style={styles.chatInput} />
              <Pressable accessibilityRole="button" style={styles.chatSend} onPress={submitChat}>
                <Ionicons name="send" size={12} color="#FFFFFF" />
              </Pressable>
            </View>
          </View>
        </View>

        <View style={styles.bottomRow}>
          <View style={styles.prodCard}>
            <View style={styles.prodHeader}>
              <Text style={styles.prodTitle}>Produits ({products.length})</Text>
              <Pressable accessibilityRole="button" onPress={() => setProductManagerMode("products")}>
                <Text style={styles.prodLink}>Gerer &gt;</Text>
              </Pressable>
            </View>
            <View style={{ gap: 8 }}>
              {products.length === 0 ? (
                <Pressable accessibilityRole="button" onPress={() => setProductManagerMode("products")} style={styles.emptyProductRow}>
                  <Ionicons name="add-circle-outline" size={18} color="#A855F7" />
                  <Text style={styles.chatMsg}>Liez des produits depuis la creation du live.</Text>
                </Pressable>
              ) : null}
              {products.map((p) => (
                <View key={p.id} style={styles.prodRow}>
                  <Ionicons name="reorder-three" size={14} color="#475569" />
                  <Image source={{ uri: p.image }} style={styles.prodImg} resizeMode="cover" />
                  <View style={{ flex: 1 }}>
                    <Text numberOfLines={1} style={styles.prodName}>{p.name}</Text>
                    <View style={styles.row}>
                      <Text style={styles.prodOld}>{p.oldPrice}</Text>
                      <Text style={styles.prodPrice}>{p.price}</Text>
                    </View>
                    <Text style={[styles.prodStock, p.stock <= 3 ? { color: "#EF4444" } : p.stock <= 10 ? { color: "#FACC15" } : {}]}>
                      {p.stock <= 3 ? `⚠️ Stock critique: ${p.stock}` : `Stock: ${p.stock}`}{p.variantsCount ? ` · ${p.variantsCount} var.` : ""}
                    </Text>
                  </View>
                  <Switch value={p.active} onValueChange={() => toggleProduct(p.id)} trackColor={{ true: "#A855F7", false: "#374151" }} thumbColor="#FFFFFF" />
                </View>
              ))}
            </View>
          </View>

          <View style={styles.actionCard}>
            <Text style={styles.actionTitle}>Actions rapides</Text>
            <View style={{ gap: 8 }}>
              <ActionBtn icon="add-circle-outline" label="Ajouter un produit" onPress={() => setProductManagerMode("products")} />
              <ActionBtn icon="cart" label={`Paniers live (${cartAdds})`} active onPress={() => setProductManagerMode("stats")} />
              <ActionBtn icon="gift-outline" label={`Coupon / Promo (${couponsUsed})`} onPress={() => setProductManagerMode("coupon")} />
              <ActionBtn icon="flash-outline" label={liveDropSeconds > 0 ? `Flash drop ${formatElapsed(liveDropSeconds)}` : "Lancer flash drop"} active={liveDropSeconds > 0} onPress={launchFlashDrop} />
              <ActionBtn icon="film-outline" label="Creer clip/replay" onPress={createStudioClip} />
              <ActionBtn icon="sparkles-outline" label={beautyEnabled ? "Beauty/stickers ON" : "Beauty/stickers"} active={beautyEnabled} onPress={toggleBeautyBridge} />
              <ActionBtn icon="shield-checkmark-outline" label={`Moderation IA ${aiModerationLabel}`} onPress={runAiModerationNow} />
              <ActionBtn icon="bar-chart-outline" label="Statistiques en direct" onPress={() => setProductManagerMode("stats")} />
              <ActionBtn icon="settings-outline" label="Parametres du live" onPress={() => setProductManagerMode("settings")} />
            </View>
          </View>
        </View>

        <View style={styles.interventionCard}>
          <View style={styles.prodHeader}>
            <Text style={styles.prodTitle}>Demandes d'intervention video</Text>
            <Text style={styles.prodLink}>{interventions.filter((item) => item.status === "pending").length} en attente</Text>
          </View>
          {interventions.length === 0 ? (
            <View style={styles.emptyProductRow}>
              <Ionicons name="videocam-outline" size={18} color="#64748B" />
              <Text style={styles.chatMsg}>Aucune demande client pour intervenir.</Text>
            </View>
          ) : null}
          {interventions.slice(0, 5).map((request) => (
            <View key={`intervention-${request.id}`} style={styles.interventionRow}>
              <Image source={{ uri: request.avatar_url || "https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&w=80&q=70" }} style={styles.chatAvatar} />
              <View style={{ flex: 1 }}>
                <Text style={styles.chatName}>{request.requester_name}</Text>
                <Text style={styles.chatMsg}>Statut : {interventionLabel(request.status)}</Text>
              </View>
              <Pressable accessibilityRole="button" onPress={() => updateInterventionStatus(request, "waiting")} style={styles.interventionBtn}>
                <Ionicons name="time-outline" size={12} color="#FACC15" />
              </Pressable>
              <Pressable accessibilityRole="button" onPress={() => updateInterventionStatus(request, "accepted")} style={styles.interventionBtnOk}>
                <Ionicons name="checkmark" size={12} color="#FFFFFF" />
              </Pressable>
              <Pressable accessibilityRole="button" onPress={() => updateInterventionStatus(request, "refused")} style={styles.interventionBtnDanger}>
                <Ionicons name="close" size={12} color="#FFFFFF" />
              </Pressable>
            </View>
          ))}
        </View>

        <Pressable accessibilityRole="button" style={styles.endLiveBtn} onPress={finishLive}>
          <Text style={styles.endLiveTxt}>Terminer le live</Text>
        </Pressable>
      </ScrollView>

      <View style={[styles.bottomBar, { paddingBottom: Math.max(insets.bottom + 8, 14) }]}>
        <ControlBtn icon={cameraEnabled ? "camera-reverse" : "videocam-off"} label={cameraEnabled ? (cameraFacing === "back" ? "Arriere" : "Avant") : "Camera"} active={cameraEnabled} onPress={cameraEnabled ? flipCamera : toggleCamera} />
        <ControlBtn icon={micEnabled ? "mic" : "mic-off"} label={micEnabled ? "Micro on" : "Micro"} active={micEnabled} onPress={toggleMicrophone} />
        <ControlBtn icon="share-social" label="Partager" onPress={shareLive} />
        <ControlBtn icon="person-add" label="Inviter" onPress={shareLive} />
        <ControlBtn icon="ellipsis-horizontal" label="Plus" onPress={() => setProductManagerMode("settings")} />
      </View>

      <ProductManagerModal
        visible={!!productManagerMode}
        mode={productManagerMode}
        products={products}
        catalogProducts={catalogProducts}
        stats={stats}
        drafts={managerDrafts}
        savingId={managerSavingId}
        onClose={() => setProductManagerMode(null)}
        onPin={toggleProduct}
        onAddProduct={addProductToLive}
        onDraftChange={updateManagerDraft}
        onSaveProduct={saveManagedProduct}
        onRemoveProduct={removeManagedProduct}
      />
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
}: {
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
    mode === "coupon" ? "Coupon et promotion live" : mode === "stats" ? "Statistiques live" : mode === "settings" ? "Parametres du live" : "Gestion produits live";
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
    <Modal visible={visible} transparent animationType="slide" onRequestClose={onClose}>
      <View style={managerStyles.backdrop}>
        <View style={managerStyles.sheet}>
          <View style={managerStyles.header}>
            <Text style={managerStyles.title}>{title}</Text>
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
            <ScrollView style={{ maxHeight: 380 }} contentContainerStyle={{ gap: 10 }}>
              <View style={managerStyles.notice}>
                <Ionicons name="ticket-outline" size={18} color="#FACC15" />
                <Text style={managerStyles.noticeText}>Activez un code coupon par produit live. Le code devient visible cote client et reste synchronise avec le live.</Text>
              </View>
              {products.length === 0 ? (
                <View style={managerStyles.notice}>
                  <Ionicons name="cube-outline" size={18} color="#94A3B8" />
                  <Text style={managerStyles.noticeText}>Aucun produit lie. Ajoutez d'abord un produit au live.</Text>
                </View>
              ) : null}
              {products.map((product) => (
                <LiveProductEditor
                  key={`coupon-editor-${productDraftKey(product)}`}
                  product={product}
                  draft={drafts[productDraftKey(product)] || draftFromProduct(product)}
                  saving={savingId === productDraftKey(product)}
                  couponOnly
                  onDraftChange={onDraftChange}
                  onSave={onSaveProduct}
                  onRemove={onRemoveProduct}
                  onPin={onPin}
                />
              ))}
            </ScrollView>
          ) : null}

          {mode === "settings" ? (
            <ScrollView style={{ maxHeight: 380 }} contentContainerStyle={{ gap: 10 }}>
              <View style={managerStyles.notice}>
                <Ionicons name="settings-outline" size={18} color="#A855F7" />
                <Text style={managerStyles.noticeText}>Modifiez prix live, stock disponible, coupon et mise en avant sans quitter le direct.</Text>
              </View>
              {products.length === 0 ? (
                <View style={managerStyles.notice}>
                  <Ionicons name="cube-outline" size={18} color="#94A3B8" />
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
            <ScrollView style={{ maxHeight: 360 }} contentContainerStyle={{ gap: 8 }}>
              <View style={managerStyles.catalogHero}>
                <View style={managerStyles.catalogHeroIcon}>
                  <Ionicons name="albums-outline" size={18} color="#FACC15" />
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={managerStyles.catalogHeroTitle}>Tous les produits boutique</Text>
                  <Text style={managerStyles.catalogHeroText}>{catalogProducts.length} produits recuperes - {products.length} lies au live</Text>
                </View>
              </View>
              <TextInput
                value={search}
                onChangeText={setSearch}
                placeholder="Rechercher produit, categorie, variante..."
                placeholderTextColor="#64748B"
                style={managerStyles.search}
              />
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
                  <Ionicons name="cube-outline" size={18} color="#94A3B8" />
                  <Text style={managerStyles.noticeText}>Aucun produit trouve dans la boutique. Ajoutez un produit boutique pour le rendre disponible dans le live.</Text>
                </View>
              ) : null}
              {filteredCatalog.map((product) => {
                const liveProduct = products.find((p) => p.id === product.id);
                const featured = !!liveProduct?.featured;
                return (
                <View key={`manager-product-${product.id}`} style={{ gap: 7 }}>
                  <View style={[managerStyles.productRow, featured && managerStyles.productRowActive]}>
                  <Image source={{ uri: product.image }} style={managerStyles.productImg} resizeMode="cover" />
                  <View style={{ flex: 1 }}>
                    <Text style={managerStyles.productName} numberOfLines={1}>{product.name}</Text>
                    <Text style={managerStyles.productMeta}>{product.price} - stock {product.stock} - {product.category || "Catalogue"}</Text>
                    <View style={managerStyles.variantLine}>
                      <Ionicons name="git-branch-outline" size={10} color="#06B6D4" />
                      <Text style={managerStyles.variantLineText} numberOfLines={1}>
                        {product.variantsCount ? `${product.variantsCount} variantes ${product.variantSummary ? `- ${product.variantSummary}` : ""}` : "Produit standard"}
                      </Text>
                    </View>
                  </View>
                  {!product.isActive ? <View style={managerStyles.inactiveChip}><Text style={managerStyles.inactiveChipText}>Inactif</Text></View> : null}
                  <Pressable accessibilityRole="button" onPress={() => (liveProduct ? onPin(product.id) : onAddProduct(product))} style={[managerStyles.productAction, liveProduct && managerStyles.productActionLive]}>
                    <Ionicons name={featured ? "flash" : liveProduct ? "checkmark" : "add"} size={13} color="#FFFFFF" />
                    <Text style={managerStyles.productActionText}>{featured ? "Epingle" : liveProduct ? "Live" : "Ajouter"}</Text>
                  </Pressable>
                  </View>
                  {liveProduct ? (
                    <LiveProductEditor
                      product={liveProduct}
                      draft={drafts[productDraftKey(liveProduct)] || draftFromProduct(liveProduct)}
                      saving={savingId === productDraftKey(liveProduct)}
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
            </ScrollView>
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
            {stockRisk ? "Stock epuise: achat bloque" : `Stock live ${stockNumber}`} {product.couponCode ? `- coupon ${product.couponCode}` : ""}
          </Text>
        </View>
        {product.featured ? (
          <View style={managerStyles.editorFeatured}>
            <Ionicons name="flash" size={10} color="#FACC15" />
            <Text style={managerStyles.editorFeaturedText}>Avant</Text>
          </View>
        ) : null}
      </View>

      <View style={managerStyles.editorFields}>
        {!couponOnly ? (
          <>
            <View style={managerStyles.editorField}>
              <Text style={managerStyles.editorLabel}>Prix live</Text>
              <TextInput
                value={draft.price_live}
                onChangeText={(value) => onDraftChange(product, { price_live: value })}
                placeholder="Prix"
                placeholderTextColor="#64748B"
                keyboardType="decimal-pad"
                style={managerStyles.editorInput}
              />
            </View>
            <View style={managerStyles.editorField}>
              <Text style={managerStyles.editorLabel}>Stock live</Text>
              <TextInput
                value={draft.stock_live}
                onChangeText={(value) => onDraftChange(product, { stock_live: value.replace(/[^0-9]/g, "") })}
                placeholder="Stock"
                placeholderTextColor="#64748B"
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
            placeholderTextColor="#64748B"
            autoCapitalize="characters"
            style={managerStyles.editorInput}
          />
        </View>
      </View>

      {!couponOnly && variants.length ? (
        <View style={managerStyles.variantEditor}>
          <View style={managerStyles.variantEditorHead}>
            <Ionicons name="options-outline" size={12} color="#06B6D4" />
            <Text style={managerStyles.variantEditorTitle}>Prix et stock par variante</Text>
          </View>
          {variants.slice(0, compact ? 3 : 8).map((variant) => {
            const variantDraft = draft.variants?.[variant.variant_key];
            const label = `${variant.color_name || "Standard"} / ${variant.size_name || "Standard"}`;
            return (
              <View key={`variant-edit-${product.id}-${variant.variant_key}`} style={managerStyles.variantEditRow}>
                <View style={{ flex: 1 }}>
                  <Text numberOfLines={1} style={managerStyles.variantEditName}>{label}</Text>
                  <Text style={managerStyles.variantEditSub}>{(variantDraft?.active ?? (variant.active !== false)) ? "Disponible live" : "Masquee pendant le live"}</Text>
                </View>
                <TextInput
                  value={variantDraft?.price_live ?? (variant.price_live !== null && variant.price_live !== undefined ? String(variant.price_live) : draft.price_live)}
                  onChangeText={(value) => updateVariantDraft(variant, { price_live: value })}
                  placeholder="Prix"
                  placeholderTextColor="#64748B"
                  keyboardType="decimal-pad"
                  style={managerStyles.variantEditInput}
                />
                <TextInput
                  value={variantDraft?.stock_live ?? (variant.stock_live !== null && variant.stock_live !== undefined ? String(variant.stock_live) : draft.stock_live)}
                  onChangeText={(value) => updateVariantDraft(variant, { stock_live: value.replace(/[^0-9]/g, "") })}
                  placeholder="Stock"
                  placeholderTextColor="#64748B"
                  keyboardType="number-pad"
                  style={managerStyles.variantEditInputSmall}
                />
                <Switch
                  value={variantDraft?.active ?? (variant.active !== false)}
                  onValueChange={(active) => updateVariantDraft(variant, { active })}
                  trackColor={{ true: "#06B6D4", false: "#374151" }}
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
          <Ionicons name="flash-outline" size={12} color="#FACC15" />
          <Text style={managerStyles.editorGhostText}>Mettre en avant</Text>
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
      <Ionicons name={icon} size={14} color={active ? "#FACC15" : "#A855F7"} />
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
      return { backgroundColor: "#A855F7" };
    case "Fournisseur":
      return { backgroundColor: "#EC4899" };
    case "Admin":
      return { backgroundColor: "#0EA5E9" };
    case "Acheteur":
      return { backgroundColor: "#22C55E" };
    default:
      return { backgroundColor: "#475569" };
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
      return "accepte - split screen pret";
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
  cell: { alignItems: "center", flex: 1 },
  value: { color: "#FFFFFF", fontSize: 16, fontWeight: "800" },
  label: { color: "#94A3B8", fontSize: 10, marginTop: 2 },
});

const actionStyles = StyleSheet.create({
  btn: {
    alignItems: "center",
    backgroundColor: "rgba(168,85,247,0.08)",
    borderColor: "rgba(168,85,247,0.25)",
    borderRadius: 10,
    borderWidth: StyleSheet.hairlineWidth,
    flexDirection: "row",
    gap: 8,
    paddingHorizontal: 12,
    paddingVertical: 10,
  },
  btnActive: {
    backgroundColor: "rgba(250,204,21,0.10)",
    borderColor: "rgba(250,204,21,0.4)",
  },
  label: { color: "#E2E8F0", fontSize: 11, fontWeight: "600" },
  labelActive: { color: "#FACC15" },
});

const managerStyles = StyleSheet.create({
  backdrop: { flex: 1, backgroundColor: "rgba(2,6,23,0.62)", justifyContent: "flex-end" },
  sheet: { backgroundColor: "#120B22", borderTopLeftRadius: 22, borderTopRightRadius: 22, borderWidth: 1, borderColor: "rgba(168,85,247,0.26)", gap: 12, padding: 16 },
  header: { alignItems: "center", flexDirection: "row", justifyContent: "space-between" },
  title: { color: "#FFFFFF", fontSize: 15, fontWeight: "900" },
  close: { alignItems: "center", backgroundColor: "rgba(255,255,255,0.10)", borderRadius: 15, height: 30, justifyContent: "center", width: 30 },
  grid: { flexDirection: "row", flexWrap: "wrap", gap: 8 },
  stat: { backgroundColor: "rgba(255,255,255,0.06)", borderColor: "rgba(255,255,255,0.10)", borderRadius: 12, borderWidth: 1, minWidth: "30%", padding: 10 },
  statValue: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
  statLabel: { color: "#94A3B8", fontSize: 9, fontWeight: "800", marginTop: 2 },
  notice: { alignItems: "center", backgroundColor: "rgba(255,255,255,0.06)", borderColor: "rgba(255,255,255,0.10)", borderRadius: 14, borderWidth: 1, flexDirection: "row", gap: 10, padding: 12 },
  noticeText: { color: "#CBD5E1", flex: 1, fontSize: 11, fontWeight: "700", lineHeight: 16 },
  catalogHero: { alignItems: "center", backgroundColor: "rgba(250,204,21,0.08)", borderColor: "rgba(250,204,21,0.24)", borderRadius: 16, borderWidth: 1, flexDirection: "row", gap: 10, padding: 12 },
  catalogHeroIcon: { alignItems: "center", backgroundColor: "rgba(250,204,21,0.16)", borderRadius: 13, height: 40, justifyContent: "center", width: 40 },
  catalogHeroTitle: { color: "#FFFFFF", fontSize: 12.5, fontWeight: "900" },
  catalogHeroText: { color: "#CBD5E1", fontSize: 10.5, fontWeight: "800", marginTop: 2 },
  search: { backgroundColor: "rgba(255,255,255,0.06)", borderColor: "rgba(255,255,255,0.10)", borderRadius: 13, borderWidth: 1, color: "#FFFFFF", fontSize: 11.5, fontWeight: "800", paddingHorizontal: 11, paddingVertical: 10 },
  categoryRow: { gap: 7, paddingRight: 4 },
  categoryChip: { backgroundColor: "rgba(255,255,255,0.06)", borderColor: "rgba(255,255,255,0.10)", borderRadius: 999, borderWidth: 1, paddingHorizontal: 10, paddingVertical: 6 },
  categoryChipActive: { backgroundColor: "rgba(236,72,153,0.18)", borderColor: "rgba(236,72,153,0.42)" },
  categoryChipText: { color: "#94A3B8", fontSize: 9.5, fontWeight: "900" },
  categoryChipTextActive: { color: "#FFFFFF" },
  productRow: { alignItems: "center", backgroundColor: "rgba(255,255,255,0.06)", borderColor: "rgba(255,255,255,0.10)", borderRadius: 14, borderWidth: 1, flexDirection: "row", gap: 10, padding: 9 },
  productRowActive: { backgroundColor: "rgba(236,72,153,0.14)", borderColor: "rgba(236,72,153,0.42)" },
  productImg: { borderRadius: 10, height: 44, width: 44 },
  productName: { color: "#FFFFFF", fontSize: 12, fontWeight: "900" },
  productMeta: { color: "#94A3B8", fontSize: 10, fontWeight: "700", marginTop: 2 },
  variantLine: { alignItems: "center", flexDirection: "row", gap: 4, marginTop: 3 },
  variantLineText: { color: "#06B6D4", flex: 1, fontSize: 9, fontWeight: "900" },
  inactiveChip: { backgroundColor: "rgba(100,116,139,0.72)", borderRadius: 999, paddingHorizontal: 7, paddingVertical: 4 },
  inactiveChipText: { color: "#FFFFFF", fontSize: 8, fontWeight: "900" },
  productAction: { alignItems: "center", backgroundColor: "#7C3AED", borderRadius: 999, flexDirection: "row", gap: 4, paddingHorizontal: 8, paddingVertical: 5 },
  productActionLive: { backgroundColor: "#EC4899" },
  productActionText: { color: "#FFFFFF", fontSize: 8.5, fontWeight: "900" },
  editorCard: { backgroundColor: "rgba(15,23,42,0.72)", borderColor: "rgba(236,72,153,0.24)", borderRadius: 14, borderWidth: 1, gap: 9, padding: 10 },
  editorCardCompact: { marginLeft: 6 },
  editorHead: { alignItems: "center", flexDirection: "row", gap: 8 },
  editorTitle: { color: "#FFFFFF", fontSize: 12, fontWeight: "900" },
  editorMeta: { color: "#94A3B8", fontSize: 9.5, fontWeight: "800", marginTop: 2 },
  editorMetaDanger: { color: "#FCA5A5" },
  editorFeatured: { alignItems: "center", backgroundColor: "rgba(250,204,21,0.13)", borderColor: "rgba(250,204,21,0.34)", borderRadius: 999, borderWidth: 1, flexDirection: "row", gap: 3, paddingHorizontal: 7, paddingVertical: 4 },
  editorFeaturedText: { color: "#FACC15", fontSize: 8, fontWeight: "900" },
  editorFields: { flexDirection: "row", gap: 7 },
  editorField: { flex: 1 },
  editorLabel: { color: "#CBD5E1", fontSize: 8.5, fontWeight: "900", marginBottom: 4 },
  editorInput: { backgroundColor: "rgba(255,255,255,0.07)", borderColor: "rgba(255,255,255,0.10)", borderRadius: 10, borderWidth: 1, color: "#FFFFFF", fontSize: 11, fontWeight: "900", paddingHorizontal: 9, paddingVertical: 8 },
  variantEditor: { backgroundColor: "rgba(6,182,212,0.08)", borderColor: "rgba(6,182,212,0.20)", borderRadius: 13, borderWidth: 1, gap: 7, padding: 8 },
  variantEditorHead: { alignItems: "center", flexDirection: "row", gap: 6 },
  variantEditorTitle: { color: "#E0F2FE", fontSize: 9.5, fontWeight: "900" },
  variantEditRow: { alignItems: "center", flexDirection: "row", gap: 7 },
  variantEditName: { color: "#FFFFFF", fontSize: 10, fontWeight: "900" },
  variantEditSub: { color: "#94A3B8", fontSize: 8.5, fontWeight: "800", marginTop: 1 },
  variantEditInput: { backgroundColor: "rgba(255,255,255,0.07)", borderColor: "rgba(255,255,255,0.10)", borderRadius: 9, borderWidth: 1, color: "#FFFFFF", fontSize: 10, fontWeight: "900", paddingHorizontal: 7, paddingVertical: 6, width: 68 },
  variantEditInputSmall: { backgroundColor: "rgba(255,255,255,0.07)", borderColor: "rgba(255,255,255,0.10)", borderRadius: 9, borderWidth: 1, color: "#FFFFFF", fontSize: 10, fontWeight: "900", paddingHorizontal: 7, paddingVertical: 6, width: 54 },
  variantMore: { color: "#67E8F9", fontSize: 8.5, fontWeight: "900" },
  editorActions: { alignItems: "center", flexDirection: "row", gap: 7 },
  editorGhostBtn: { alignItems: "center", backgroundColor: "rgba(250,204,21,0.08)", borderColor: "rgba(250,204,21,0.22)", borderRadius: 999, borderWidth: 1, flexDirection: "row", gap: 5, paddingHorizontal: 9, paddingVertical: 7 },
  editorGhostText: { color: "#FACC15", fontSize: 8.5, fontWeight: "900" },
  editorSaveBtn: { alignItems: "center", backgroundColor: "#EC4899", borderRadius: 999, flexDirection: "row", gap: 5, paddingHorizontal: 10, paddingVertical: 7 },
  editorSaveText: { color: "#FFFFFF", fontSize: 8.5, fontWeight: "900" },
  editorRemoveBtn: { alignItems: "center", backgroundColor: "rgba(239,68,68,0.78)", borderRadius: 999, height: 30, justifyContent: "center", width: 30 },
  editorBtnDisabled: { opacity: 0.55 },
});

const controlStyles = StyleSheet.create({
  btn: { alignItems: "center", flex: 1, gap: 4 },
  iconWrap: { alignItems: "center", backgroundColor: "rgba(255,255,255,0.08)", borderRadius: 16, height: 32, justifyContent: "center", width: 32 },
  iconWrapActive: { backgroundColor: "#EC4899" },
  label: { color: "#94A3B8", fontSize: 10 },
  labelActive: { color: "#FFFFFF", fontWeight: "800" },
});

function makeStyles(isDark: boolean) {
  const bg = "#0B0712";
  const card = "#1A0F2E";
  const cardBorder = "rgba(168,85,247,0.20)";
  const text = "#FFFFFF";
  const muted = "#94A3B8";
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
    timer: { color: text, fontSize: 13, fontWeight: "700" },
    viewerPill: {
      alignItems: "center",
      backgroundColor: "rgba(255,255,255,0.10)",
      borderRadius: 999,
      flexDirection: "row",
      gap: 5,
      paddingHorizontal: 10,
      paddingVertical: 5,
    },
    viewerTxt: { color: text, fontSize: 11, fontWeight: "700" },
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
    statLabel: { color: muted, fontSize: 10 },
    statValue: { color: text, fontSize: 15, fontWeight: "800", marginTop: 2 },
    statDeltaRow: { alignItems: "center", flexDirection: "row", gap: 3, marginTop: 2 },
    statDelta: { fontSize: 10, fontWeight: "700" },
    statDeltaPos: { color: "#22C55E" },
    statDeltaNeg: { color: "#EF4444" },
    pilotCard: { marginHorizontal: 12, marginTop: 10 },
    pilotGradient: { alignItems: "center", borderColor: "rgba(255,255,255,0.10)", borderRadius: 16, borderWidth: StyleSheet.hairlineWidth, flexDirection: "row", gap: 10, padding: 12 },
    pilotIcon: { alignItems: "center", backgroundColor: "rgba(250,204,21,0.16)", borderRadius: 13, height: 40, justifyContent: "center", width: 40 },
    pilotTitle: { color: text, fontSize: 12, fontWeight: "900" },
    pilotText: { color: muted, fontSize: 9.5, fontWeight: "800", marginTop: 2 },
    pilotMiniRow: { flexDirection: "row", flexWrap: "wrap", gap: 5, marginTop: 6 },
    pilotMiniText: { backgroundColor: "rgba(255,255,255,0.08)", borderRadius: 999, color: "#E2E8F0", fontSize: 8.5, fontWeight: "900", overflow: "hidden", paddingHorizontal: 7, paddingVertical: 3 },
    pilotBtn: { backgroundColor: "#EC4899", borderRadius: 999, paddingHorizontal: 10, paddingVertical: 7 },
    pilotBtnText: { color: "#FFFFFF", fontSize: 9, fontWeight: "900" },

    middleRow: { flexDirection: "row", gap: 10, padding: 12 },
    videoCol: { flex: 1.1, gap: 8 },
    videoCard: {
      aspectRatio: 0.85,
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
    liveBadgeTxt: { color: text, fontSize: 10, fontWeight: "800", letterSpacing: 0.5 },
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
      backgroundColor: "rgba(236,72,153,0.72)",
      borderRadius: 999,
      bottom: 8,
      flexDirection: "row",
      gap: 4,
      right: 8,
      paddingHorizontal: 8,
      paddingVertical: 4,
      position: "absolute",
    },
    cameraStatusText: { color: text, fontSize: 9, fontWeight: "900" },
    editVideoBtn: {
      alignItems: "center",
      backgroundColor: "rgba(168,85,247,0.7)",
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
      backgroundColor: "rgba(15,23,42,0.82)",
      borderColor: "rgba(250,204,21,0.38)",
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
    pinNoticeTitle: { color: "#FACC15", fontSize: 9, fontWeight: "900" },
    pinNoticeText: { color: "#FFFFFF", fontSize: 11, fontWeight: "900", marginTop: 1 },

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
    featName: { color: text, flex: 1, fontSize: 11, fontWeight: "700" },
    featPriceRow: { alignItems: "center", flexDirection: "row", gap: 5, marginTop: 1 },
    featPrice: { color: text, fontSize: 11, fontWeight: "800" },
    featOld: { color: muted, fontSize: 9, textDecorationLine: "line-through" },
    featStock: { color: muted, fontSize: 9, marginTop: 1 },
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
      backgroundColor: "#EC4899",
      borderRadius: 10,
      paddingVertical: 9,
    },
    featCtaTxt: { color: text, fontSize: 12, fontWeight: "800" },

    chatCard: {
      backgroundColor: card,
      borderColor: cardBorder,
      borderRadius: 14,
      borderWidth: StyleSheet.hairlineWidth,
      flex: 1.1,
      gap: 8,
      padding: 10,
    },
    chatTitle: { color: text, fontSize: 13, fontWeight: "800" },
    chatRow: { alignItems: "center", flexDirection: "row", gap: 7 },
    chatEmpty: { alignItems: "center", gap: 5, paddingVertical: 12 },
    chatAvatar: { borderRadius: 11, height: 22, width: 22 },
    chatHeaderRow: { alignItems: "center", flexDirection: "row", gap: 5 },
    chatBadge: { borderRadius: 4, paddingHorizontal: 5, paddingVertical: 1 },
    chatBadgeTxt: { color: text, fontSize: 8, fontWeight: "800", letterSpacing: 0.3 },
    chatName: { color: text, fontSize: 11, fontWeight: "700" },
    chatMsg: { color: muted, fontSize: 10 },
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
    chatInput: { color: text, flex: 1, fontSize: 11, paddingVertical: 4 },
    chatSend: {
      alignItems: "center",
      backgroundColor: "#A855F7",
      borderRadius: 12,
      height: 24,
      justifyContent: "center",
      width: 24,
    },

    bottomRow: { flexDirection: "row", gap: 10, marginTop: 4, paddingHorizontal: 12 },
    prodCard: {
      backgroundColor: card,
      borderColor: cardBorder,
      borderRadius: 14,
      borderWidth: StyleSheet.hairlineWidth,
      flex: 1.1,
      gap: 10,
      padding: 10,
    },
    prodHeader: { alignItems: "center", flexDirection: "row", justifyContent: "space-between" },
    prodTitle: { color: text, fontSize: 13, fontWeight: "800" },
    prodLink: { color: "#EC4899", fontSize: 11, fontWeight: "700" },
    prodRow: { alignItems: "center", flexDirection: "row", gap: 6 },
    prodImg: { borderRadius: 6, height: 32, width: 32 },
    prodName: { color: text, fontSize: 11, fontWeight: "700" },
    prodPrice: { color: text, fontSize: 11, fontWeight: "800" },
    prodOld: { color: muted, fontSize: 9, textDecorationLine: "line-through" },
    prodStock: { color: muted, fontSize: 9, marginTop: 1 },
    emptyProductRow: { alignItems: "center", backgroundColor: "rgba(255,255,255,0.04)", borderColor: "rgba(255,255,255,0.08)", borderRadius: 12, borderWidth: StyleSheet.hairlineWidth, flexDirection: "row", gap: 8, padding: 10 },

    actionCard: {
      backgroundColor: card,
      borderColor: cardBorder,
      borderRadius: 14,
      borderWidth: StyleSheet.hairlineWidth,
      flex: 1,
      gap: 10,
      padding: 10,
    },
    actionTitle: { color: text, fontSize: 13, fontWeight: "800" },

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
    interventionBtn: { alignItems: "center", backgroundColor: "rgba(250,204,21,0.12)", borderRadius: 10, height: 28, justifyContent: "center", width: 28 },
    interventionBtnOk: { alignItems: "center", backgroundColor: "#22C55E", borderRadius: 10, height: 28, justifyContent: "center", width: 28 },
    interventionBtnDanger: { alignItems: "center", backgroundColor: "#EF4444", borderRadius: 10, height: 28, justifyContent: "center", width: 28 },

    endLiveBtn: {
      alignItems: "center",
      backgroundColor: "#EC4899",
      borderRadius: 12,
      marginHorizontal: 12,
      marginTop: 12,
      paddingVertical: 13,
    },
    endLiveTxt: { color: text, fontSize: 14, fontWeight: "800" },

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
    endSub: { color: muted, fontSize: 12, marginTop: 4, textAlign: "center" },
    endStatsRow: { flexDirection: "row", marginBottom: 18, marginTop: 16, width: "100%" },
    endPrimaryBtn: {
      alignItems: "center",
      backgroundColor: "#A855F7",
      borderRadius: 10,
      paddingHorizontal: 20,
      paddingVertical: 12,
      width: "100%",
    },
    endPrimaryTxt: { color: text, fontSize: 13, fontWeight: "800" },
    flashDropBanner: { backgroundColor: "#FACC15", flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 6, paddingVertical: 7, paddingHorizontal: 12 },
    flashDropBannerText: { color: "#0B0B0F", fontSize: 12, fontWeight: "500" },
  });
}
