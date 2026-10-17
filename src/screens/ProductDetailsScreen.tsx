import React, { useEffect, useMemo, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
  ActivityIndicator,
  Animated,
  Dimensions,
  Alert,
  Easing,
  Image,
  Modal,
  NativeScrollEvent,
  NativeSyntheticEvent,
  Platform,
  Pressable,
  ScrollView,
  Share,
  StyleSheet,
  Text,
  View,
} from "react-native";
import { Video, ResizeMode } from "expo-av";
import { useSafeAreaInsets } from "react-native-safe-area-context";

import { useTheme } from "../context/ThemeContext";
import type { Product } from "../types/Product";
import { apiGetJson, apiPostForm, apiPostJson, apiPostMultipart } from "../api/http";
import { encodeChatCard } from "../utils/chatCards";
import { endpoints } from "../api/endpoints";
import { useAuth } from "../auth/AuthContext";
import { useCart } from "../context/CartContext";
import { useCatalogSync } from "../context/CatalogSyncContext";
import { useFavorites } from "../context/FavoritesContext";
import { createAffiliateLink } from "../api/affiliateWallet";
import { DisplayCurrency, detectPriceCurrency, formatInCurrency, parseMoneyAmount, toUsdAmount, useCurrency } from "../context/CurrencyContext";
import { ProductReviews } from "../components/product/ProductReviews";

type LiveColor = { id: number; name: string; code?: string };
/** Clé stable d'une couleur (les couleurs sans identifiant sont distinguées par leur nom). */
const colorKey = (c: LiveColor) => (c.id ? String(c.id) : `n:${c.name}`);
type LiveSize = { id: number; name: string };
type LiveReview = {
  id: number;
  author: string;
  cust_id: number;
  date: string;
  rating: number;
  comment: string;
  avatar_url?: string;
  images?: string[];
  likes?: number;
  dislikes?: number;
};

type LiveProductPayload = {
  success: boolean;
  product?: {
    id: number;
    name: string;
    sku?: string;
    boutique_name?: string;
    boutique_id?: number;
    price: number;
    old_price: number;
    currency?: string;
    is_special_offer?: boolean;
    discount_percent?: number;
    savings?: number;
    qty?: number;
    sold?: number;
    start_date?: string;
    end_date?: string;
    short_description?: string;
    description?: string;
    features?: string;
    featured_photo_url?: string;
    video?: string | null;
    video_url?: string | null;
    wholesale?: { enabled?: boolean; min_qty?: number; price?: number; discount?: number };
  };
  related?: Array<{ id: number; name: string; price: number; old_price: number; discount_percent: number; currency?: string; image: string; boutique_name?: string; reason?: string }>;
  activity?: { views_24h?: number; cart_adds_7d?: number; wishlist?: number; viewers_now?: number };
  photos?: string[];
  colors?: LiveColor[];
  color_photos?: Array<{ color: string; photos: string[] }>;
  sizes?: LiveSize[];
  rating?: { avg: number; count: number };
  reviews?: LiveReview[];
  benefits?: LiveBenefits;
  commerce?: LiveCommerce;
  affiliate?: {
    enabled?: boolean;
    commission_type?: "percent" | "fixed";
    standard_commission?: number;
    ambassador_commission?: number;
  };
  flags?: { is_favorite?: boolean; in_compare?: boolean };
  cart?: { count?: number };
};

type LiveCouponBenefit = {
  id: number;
  code?: string;
  label: string;
  description?: string;
  target_group?: string;
  eligibility_label?: string;
  auto_apply?: boolean;
  min_purchase?: number;
  valid_until?: string;
  discount_type?: string;
  discount_value?: number;
  max_discount?: number;
  applicable_now?: boolean;
};

type LiveLoyaltyBenefit = {
  program_id?: number;
  points_per_currency?: number;
  welcome_bonus?: number;
  birthday_bonus?: number;
  min_order_for_points?: number;
  points_balance?: number;
  tier_level?: string;
  eligible_welcome_bonus?: boolean;
};

type LiveBenefits = {
  coupons?: LiveCouponBenefit[];
  loyalty?: LiveLoyaltyBenefit | null;
  order?: string[];
};

type LiveDeliveryQuote = {
  available?: boolean;
  matched?: boolean;
  is_estimate?: boolean;
  amount?: number | null;
  currency?: string;
  label?: string;
  destination_label?: string;
  free_shipping?: boolean;
  free_shipping_min?: number | null;
  rule_type?: string | null;
  estimated_days?: string | null;
    eta_date?: string | null;
    free_remaining?: number | null;
  message?: string;
};

type LivePaymentMethod = {
  provider: "maxicash" | "flutterwave" | string;
  label: string;
  description?: string;
  available?: boolean;
  methods?: string[];
};

type LiveCommerce = {
  delivery?: LiveDeliveryQuote;
  payment_methods?: LivePaymentMethod[];
};

type LiveBoutiqueInfo = {
  id?: number;
  owner_id?: number;
  name?: string;
  nom_boutique?: string;
  city?: string;
  country?: string;
  logo_url?: string | null;
  banner_url?: string | null;
  avg_rating?: number;
  review_count?: number;
  followers?: number;
  date_creation?: string;
  verified?: boolean;
};

type LiveBoutiqueProduct = {
  id: number;
  name: string;
  price: number;
  old_price?: number;
  currency?: string;
  image?: string;
  images?: string[];
  rating?: number;
  reviews?: number;
};

type LiveBoutiquePayload = {
  success: boolean;
  info?: LiveBoutiqueInfo;
  products?: LiveBoutiqueProduct[];
  total_products?: number;
};

type Props = {
  product?: Product | null;
  onBack?: () => void;
  onNavigateTab?: (tab: string) => void;
  onAddToCart?: () => void;
  onOpenCart?: () => void;
  onOpenProduct?: (p: Product) => void;
  cartCount?: number;
  onOpenBoutique?: (b: { id: string; name: string; coverImage?: string }) => void;
  onContactSeller?: (b: { id: number; name: string }) => void;
  onLogin?: () => void;
  onOpenNotifications?: () => void;
};

type TabKey = "details" | "features" | "vendor" | "reviews" | "delivery";
type SectionKey = "description" | "specs" | "seller" | "reviews";
const AVATAR_TONES = ["#C8441A", "#1D4ED8", "#0F766E", "#7C2D12", "#4338CA", "#B45309", "#334155"];

function normalizeDisplayCurrency(value?: string | null): DisplayCurrency {
  const upper = String(value || "").toUpperCase();
  return upper === "USD" || upper === "EUR" || upper === "CDF" ? upper : "CDF";
}

const TABS: { key: TabKey; label: string }[] = [
  { key: "details", label: "Détails" },
  { key: "features", label: "Caractéristiques" },
  { key: "vendor", label: "Vendeur" },
  { key: "reviews", label: "Avis du fournisseur" },
  { key: "delivery", label: "Livraison & Retours" },
];

export default function ProductDetailsScreen({ product, onBack, onNavigateTab, onAddToCart, onOpenCart, onOpenProduct, cartCount, onOpenBoutique, onContactSeller, onLogin, onOpenNotifications }: Props) {
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const { user, sessionId } = useAuth();
  const { count: cartCtxCount, refresh: refreshCart } = useCart();
  const favoritesCtx = useFavorites();
  const { displayCurrency } = useCurrency();
  const { isHidden } = useCatalogSync();
  const withdrawn = isHidden(product?.id);

  const [activeImg, setActiveImg] = useState(0);
  const [activeColor, setActiveColor] = useState("clear");
  const [activeSize, setActiveSize] = useState("30ml");
  const [activeTab, setActiveTab] = useState<TabKey>("details");
  const [qty, setQty] = useState(1);
  const [countdown, setCountdown] = useState({ d: 0, h: 0, m: 0, s: 0 });
  const [toast, setToast] = useState<{ kind: "success" | "info" | "error"; text: string } | null>(null);
  const scrollRef = useRef<ScrollView | null>(null);
  const trackedViewRef = useRef<string>("");
  const entranceProgress = useRef(new Animated.Value(0)).current;
  const optionPulse = useRef(new Animated.Value(1)).current;

  // Show toast helper (auto-dismiss)
  const showToast = (kind: "success" | "info" | "error", text: string) => {
    setToast({ kind, text });
    setTimeout(() => setToast(null), 3200);
  };

  const styles = useMemo(() => makeStyles(isDark), [isDark]);

  // Live product fetch (when an id is given)
  const numericProductId = useMemo(() => {
    const raw = (product as any)?.product_id ?? product?.id;
    const n = parseInt(String(raw ?? ""), 10);
    return Number.isFinite(n) && n > 0 ? n : 0;
  }, [product]);

  useEffect(() => {
    entranceProgress.setValue(0);
    const entrance = Animated.timing(entranceProgress, {
      toValue: 1,
      duration: 420,
      useNativeDriver: true,
    });
    entrance.start();
    return () => entrance.stop();
  }, [entranceProgress, numericProductId]);

  const fav = favoritesCtx.isFavorite(numericProductId);

  const [live, setLive] = useState<LiveProductPayload | null>(null);
  const [liveLoading, setLiveLoading] = useState(false);
  const [liveError, setLiveError] = useState<string | null>(null);
  useEffect(() => {
    let cancelled = false;
    if (numericProductId <= 0) {
      setLive(null);
      setLiveLoading(false);
      setLiveError(null);
      return;
    }
    (async () => {
      setLive(null);
      setLiveLoading(true);
      setLiveError(null);
      const path = `${endpoints.products.productDetail.path}?product_id=${numericProductId}`;
      const res = await apiGetJson<LiveProductPayload>(path, { sessionId, timeoutMs: 8000 });
      if (cancelled) return;
      if (res.ok && res.data?.success) setLive(res.data);
      else setLiveError(res.ok ? "Ce produit est indisponible." : res.error || "Le produit n'a pas pu etre charge.");
      setLiveLoading(false);
    })();
    return () => {
      cancelled = true;
    };
  }, [numericProductId, sessionId]);

  // Photos de la couleur choisie (publiées par le vendeur) : affichées en premier.
  const activeColorPhotos = useMemo<string[]>(() => {
    const chosen = (live?.colors ?? []).find((c) => colorKey(c) === activeColor);
    if (!chosen) return [];
    return live?.color_photos?.find((g) => g.color.toLowerCase() === chosen.name.toLowerCase())?.photos ?? [];
  }, [activeColor, live?.colors, live?.color_photos]);

  const galleryImages = useMemo<string[]>(() => {
    const fromLive = [...activeColorPhotos, ...(live?.photos ?? [])];
    const featured = live?.product?.featured_photo_url;
    if (featured || fromLive.length > 0) {
      const merged = [...activeColorPhotos, featured ?? "", ...fromLive].filter((u) => typeof u === "string" && u.length > 0) as string[];
      // de-duplicate while preserving order
      const seen = new Set<string>();
      const out: string[] = [];
      for (const u of merged) {
        if (!seen.has(u)) { seen.add(u); out.push(u); }
      }
      if (out.length > 0) return out;
    }
    const fromProduct = (product as any)?.images as string[] | undefined;
    if (fromProduct && fromProduct.length > 0) return fromProduct;
    const single = (product as any)?.image as string | undefined;
    if (single) return [single];
    return [];
  }, [activeColorPhotos, live?.photos, live?.product?.featured_photo_url, numericProductId, product]);

  const liveProduct = live?.product;
  const livePriceNum = Number(liveProduct?.price);
  const liveOldPriceNum = Number(liveProduct?.old_price);
  const liveBoutiqueId = liveProduct?.boutique_id ?? 0;
  const fallbackBoutiqueId = Number((product as any)?.boutique_id ?? (product as any)?.storeId ?? (product as any)?.boutiqueId ?? 0) || 0;
  const effectiveBoutiqueId = Number(liveBoutiqueId || fallbackBoutiqueId || 0);
  const affiliateEnabled = live?.affiliate?.enabled === true;

  // Fetch boutique detail (logo, stats, products for related)
  const [liveShop, setLiveShop] = useState<LiveBoutiquePayload | null>(null);
  useEffect(() => {
    let cancelled = false;
    if (!liveBoutiqueId || liveBoutiqueId <= 0) {
      setLiveShop(null);
      return;
    }
    (async () => {
      const path = `${endpoints.stores.storeDetail.path}?id=${liveBoutiqueId}&tab=products&limit=12`;
      const res = await apiGetJson<LiveBoutiquePayload>(path, { timeoutMs: 8000 });
      if (cancelled) return;
      if (res.ok && res.data?.success) setLiveShop(res.data);
    })();
    return () => {
      cancelled = true;
    };
  }, [liveBoutiqueId]);

  const liveColors = live?.colors ?? [];
  const liveSizes = live?.sizes ?? [];
  const liveReviews = live?.reviews ?? [];
  const liveVideo = (liveProduct?.video_url || liveProduct?.video || (product as any)?.video_url || (product as any)?.video || undefined) as string | undefined;
  const couponBenefits = live?.benefits?.coupons ?? [];
  const loyaltyBenefit = live?.benefits?.loyalty ?? null;
  const deliveryQuote = live?.commerce?.delivery ?? null;
  const paymentMethods = live?.commerce?.payment_methods ?? [];
  const availablePaymentMethods = paymentMethods.filter((method) => method.available !== false);

  // Fullscreen viewer (images + video)
  const [viewerOpen, setViewerOpen] = useState(false);
  const [viewerIndex, setViewerIndex] = useState(0);
  const viewerScrollRef = useRef<ScrollView | null>(null);
  const viewerItems = useMemo(() => {
    const items: { type: "image" | "video"; uri: string }[] = galleryImages.map((u) => ({ type: "image" as const, uri: u }));
    if (liveVideo) items.push({ type: "video", uri: liveVideo });
    return items;
  }, [galleryImages, liveVideo]);
  const openViewer = (idx: number) => {
    setViewerIndex(idx);
    setViewerOpen(true);
  };
  const winWidth = Dimensions.get("window").width;

  // Reset selections when live data arrives
  useEffect(() => {
    if (liveColors.length > 0) setActiveColor(colorKey(liveColors[0]));
  }, [liveColors.length]);
  useEffect(() => {
    if (liveSizes.length > 0) setActiveSize(liveSizes[0].name);
  }, [liveSizes.length]);

  const title = liveProduct?.name ?? product?.title ?? "";
  const productSubtitle = liveProduct?.short_description || product?.category || "Produit publie par la boutique";
  const descriptionText = liveProduct?.description || product?.description || liveProduct?.short_description || "";
  const featureLines = useMemo(() => {
    const raw = liveProduct?.features || "";
    const lines = raw
      .split(/\r?\n|[;|]/)
      .map((v) => v.trim())
      .filter(Boolean)
      .slice(0, 8);
    if (lines.length > 0) return lines;
    return [];
  }, [liveProduct?.features]);
  const specRows = useMemo(() => [
    { label: "SKU", value: liveProduct?.sku || "" },
    { label: "Boutique", value: liveProduct?.boutique_name || "" },
    { label: "Devise", value: liveProduct?.currency || "" },
    { label: "Stock", value: liveProduct ? String(Math.max(0, Number(liveProduct.qty) || 0)) : "" },
    { label: "Ventes", value: liveProduct ? String(Math.max(0, Number(liveProduct.sold) || 0)) : "" },
  ].filter((row) => row.value !== ""), [liveProduct]);
  const livePriceValid = Number.isFinite(livePriceNum) && livePriceNum > 0;
  const liveOldPriceValid = Number.isFinite(liveOldPriceNum) && liveOldPriceNum > livePriceNum;
  const fallbackPriceText = product?.price ?? "";
  const fallbackDetectedCurrency = product?.currency
    ? normalizeDisplayCurrency(product.currency)
    : detectPriceCurrency(fallbackPriceText);
  const productCurrency = normalizeDisplayCurrency(liveProduct?.currency || product?.currency || fallbackDetectedCurrency);
  const fallbackPriceNum = Number((product as any)?.priceValue ?? parseMoneyAmount(fallbackPriceText));
  const fallbackOldPriceNum = Number((product as any)?.oldPriceValue ?? parseMoneyAmount(product?.oldPrice ?? ""));
  const fallbackPriceValid = Number.isFinite(fallbackPriceNum) && fallbackPriceNum > 0;
  const fallbackOldPriceValid = Number.isFinite(fallbackOldPriceNum) && fallbackOldPriceNum > fallbackPriceNum;
  const formatProductAmount = (value: number, sourceCurrency = productCurrency) =>
    formatInCurrency(toUsdAmount(value, normalizeDisplayCurrency(sourceCurrency)), displayCurrency);
  const unitPrice = livePriceValid
    ? formatProductAmount(livePriceNum, productCurrency)
    : numericProductId > 0
      ? (fallbackPriceValid ? formatProductAmount(fallbackPriceNum, productCurrency) : (liveLoading ? "Chargement..." : "Prix indisponible"))
      : (fallbackPriceValid ? formatProductAmount(fallbackPriceNum, productCurrency) : (product?.price ?? ""));
  const oldPrice = liveOldPriceValid
    ? formatProductAmount(liveOldPriceNum, productCurrency)
    : numericProductId > 0
      ? (fallbackOldPriceValid ? formatProductAmount(fallbackOldPriceNum, productCurrency) : "")
      : (fallbackOldPriceValid ? formatProductAmount(fallbackOldPriceNum, productCurrency) : (product?.oldPrice ?? ""));
  const liveWholesale = liveProduct?.wholesale;
  const wholesaleSource = liveWholesale
    ? { enabled: liveWholesale.enabled === true, minQty: Number(liveWholesale.min_qty || 0), price: Number(liveWholesale.price || 0), discount: Number(liveWholesale.discount || 0) }
    : { enabled: !!product?.hasWholesale, minQty: Number(product?.wholesaleMinQty || 0), price: Number(product?.wholesalePrice || 0), discount: Number(product?.wholesaleDiscount || 0) };
  const wholesaleMinQty = Math.max(1, wholesaleSource.minQty);
  const wholesaleUnitPrice = wholesaleSource.price;
  const wholesaleDiscountPct = wholesaleSource.discount;
  const hasWholesale = wholesaleSource.enabled && wholesaleSource.minQty > 0 && wholesaleUnitPrice > 0;
  const wholesaleApplied = hasWholesale && qty >= wholesaleMinQty;
  const displayPrice = wholesaleApplied
    ? formatProductAmount(wholesaleUnitPrice * Math.max(1, qty), productCurrency)
    : livePriceValid
      ? formatProductAmount(livePriceNum * Math.max(1, qty), productCurrency)
      : fallbackPriceValid
        ? formatProductAmount(fallbackPriceNum * Math.max(1, qty), productCurrency)
      : unitPrice;
  const price = displayPrice;
  const rating = Number(live?.rating?.avg ?? product?.rating ?? 0) || 0;
  const reviewsCount = Number(live?.rating?.count ?? product?.ratingCount ?? 0) || 0;

  const stockQty = Number(liveProduct?.qty ?? 0) || 0;
  const soldQty = Number(liveProduct?.sold ?? 0) || 0;
  const lowStock = stockQty > 0 && stockQty <= 5;
  const outOfStock = withdrawn || (liveProduct != null && stockQty <= 0);

  const serverDiscountPct = Math.max(0, Number(liveProduct?.discount_percent) || 0);
  const hasOffer = liveProduct?.is_special_offer === true && ((liveOldPriceValid && livePriceValid) || serverDiscountPct > 0);
  const discountPct = hasOffer
    ? serverDiscountPct || Math.round((1 - livePriceNum / liveOldPriceNum) * 100)
    : 0;
  const deliveryPriceLabel = deliveryQuote?.available
    ? (deliveryQuote.label || (deliveryQuote.amount != null ? formatProductAmount(deliveryQuote.amount, normalizeDisplayCurrency(deliveryQuote.currency || "CDF")) : "Tarif a confirmer"))
    : "Tarif calcule a la commande";
  const offerEndMs = useMemo(() => {
    const raw = liveProduct?.end_date;
    if (!raw) return 0;
    const t = Date.parse(String(raw).replace(" ", "T"));
    return Number.isNaN(t) ? 0 : t;
  }, [liveProduct?.end_date]);
  const showCountdown = hasOffer && offerEndMs > 0 && offerEndMs > Date.now();

  // Countdown driven by live offer end_date
  useEffect(() => {
    if (!showCountdown) {
      setCountdown({ d: 0, h: 0, m: 0, s: 0 });
      return;
    }
    const tick = () => {
      const ms = offerEndMs - Date.now();
      if (ms <= 0) {
        setCountdown({ d: 0, h: 0, m: 0, s: 0 });
        return;
      }
      const s = Math.floor(ms / 1000);
      setCountdown({
        d: Math.floor(s / 86400),
        h: Math.floor((s % 86400) / 3600),
        m: Math.floor((s % 3600) / 60),
        s: s % 60,
      });
    };
    tick();
    const id = setInterval(tick, 1000);
    return () => clearInterval(id);
  }, [offerEndMs, showCountdown]);

  const shopInfo = liveShop?.info;
  const shopProducts = liveShop?.products ?? [];
  const isOwner = !!(user && shopInfo?.owner_id && user.id === shopInfo.owner_id);
  const isLoggedIn = !!user;
  const yearsOnPlatform = useMemo(() => {
    const d = shopInfo?.date_creation;
    if (!d) return 0;
    const t = Date.parse(d);
    if (Number.isNaN(t)) return 0;
    return Math.max(0, Math.floor((Date.now() - t) / (1000 * 60 * 60 * 24 * 365)));
  }, [shopInfo?.date_creation]);
  const trustItems = useMemo<Array<{ icon: keyof typeof Ionicons.glyphMap; title: string; subtitle: string }>>(() => {
    const items: Array<{ icon: keyof typeof Ionicons.glyphMap; title: string; subtitle: string }> = [];
    if (availablePaymentMethods.length > 0) {
      items.push({
        icon: "shield-checkmark-outline",
        title: "Paiement disponible",
        subtitle: availablePaymentMethods.flatMap((method) => method.methods ?? [method.label]).join(" · "),
      });
    }
    if (deliveryQuote?.available) {
      items.push({
        icon: deliveryQuote.free_shipping ? "gift-outline" : "bicycle-outline",
        title: deliveryQuote.free_shipping ? "Livraison offerte" : "Livraison boutique",
        subtitle: [deliveryQuote.label, deliveryQuote.estimated_days].filter(Boolean).join(" · "),
      });
    }
    if (shopInfo?.verified) {
      items.push({ icon: "checkmark-circle-outline", title: "Boutique vérifiée", subtitle: shopInfo.name || "Vendeur vérifié" });
    }
    if (reviewsCount > 0) {
      items.push({ icon: "star-outline", title: "Avis clients", subtitle: `${rating.toFixed(1)}/5 · ${reviewsCount} avis` });
    }
    return items.slice(0, 4);
  }, [availablePaymentMethods, deliveryQuote, rating, reviewsCount, shopInfo?.name, shopInfo?.verified]);


  // Favorites state is sourced from the global FavoritesContext, which loads
  // the wishlist for the current user. No local sync needed here.

  const displayedCartCount = Number(cartCtxCount ?? cartCount ?? live?.cart?.count ?? 0) || 0;

  const trackProductEvent = async (eventType: string, eventValue: Record<string, unknown> = {}) => {
    if (numericProductId <= 0) return;
    await apiPostJson(
      endpoints.products.trackEvent.path,
      {
        event_type: eventType,
        boutique_id: effectiveBoutiqueId || undefined,
        product_id: numericProductId,
        cust_id: user?.id,
        page: "product",
        device_type: Platform.OS === "web" ? "desktop" : "mobile",
        event_value: {
          source: "mobile_product_details",
          product_title: title,
          boutique_name: shopInfo?.name ?? liveProduct?.boutique_name ?? "",
          ...eventValue,
        },
      },
      { sessionId, timeoutMs: 5000 }
    );
  };

  useEffect(() => {
    if (numericProductId <= 0 || effectiveBoutiqueId <= 0) return;
    const key = `${numericProductId}:${effectiveBoutiqueId}`;
    if (trackedViewRef.current === key) return;
    trackedViewRef.current = key;
    void trackProductEvent("visit", { action: "open_product" });
    void trackProductEvent("product_view", { action: "view_product" });
  }, [numericProductId, effectiveBoutiqueId, title]);

  useEffect(() => {
    if (numericProductId <= 0) return;
    const startedAt = Date.now();
    return () => {
      const durationSeconds = Math.max(0, Math.round((Date.now() - startedAt) / 1000));
      if (durationSeconds < 3) return;
      void trackProductEvent("product_dwell", {
        duration_seconds: Math.min(durationSeconds, 1800),
        action: "leave_product",
      });
    };
  }, [numericProductId, effectiveBoutiqueId]);

  // Scroll to top whenever the active product changes
  useEffect(() => {
    scrollRef.current?.scrollTo({ y: 0, animated: false });
    setActiveImg(0);
    setQty(1);
  }, [numericProductId]);

  const ensurePurchaseAccess = () => {
    if (!user) {
      onLogin?.();
      return false;
    }
    if (user.type_user === "fournisseur" && user.buyer_mode !== true) {
      showToast("info", "Activez le mode achat dans votre profil fournisseur pour acheter.");
      onNavigateTab?.("auth");
      return false;
    }
    return true;
  };

  const handleOpenCart = () => {
    if (!ensurePurchaseAccess()) return;
    onOpenCart?.();
  };

  const handleAddToCart = async (): Promise<boolean> => {
    if (numericProductId <= 0) {
      onAddToCart?.();
      return true;
    }
    if (!ensurePurchaseAccess()) return false;
    if (!liveProduct || !livePriceValid) {
      showToast("error", liveError || "Le prix reel de ce produit n'est pas disponible.");
      return false;
    }
    const fields: Record<string, string | number> = {
      form_add_to_cart: 1,
      id: numericProductId,
      boutique: liveProduct?.boutique_name || "",
      p_qty: Math.max(1, qty),
    };
    const sizeIdNum = parseInt(activeSize, 10);
    if (Number.isFinite(sizeIdNum) && sizeIdNum > 0) fields.size_id = sizeIdNum;
    const colorIdNum = parseInt(activeColor, 10);
    if (Number.isFinite(colorIdNum) && colorIdNum > 0) fields.color_id = colorIdNum;
    const res = await apiPostForm<{ status?: string; message?: string; cart_count?: number }>(
      endpoints.products.addToCart.path,
      fields,
      { sessionId, timeoutMs: 8000 }
    );
    if (res.ok && res.data?.status === "success") {
      showToast("success", res.data.message || "Produit ajout\u00e9 au panier");
      void trackProductEvent("add_to_cart", {
        quantity: Math.max(1, qty),
        size: activeSize,
        color: activeColor,
        price: livePriceNum || undefined,
      });
      await refreshCart();
      onAddToCart?.();
      return true;
    } else if (res.ok) {
      // Server-side rejection (duplicate, stock, etc.) — show its message
      const msg = res.data?.message || "Ce produit est d\u00e9j\u00e0 dans votre panier.";
      showToast("info", msg);
      return false;
    } else {
      showToast("error", res.error || "Impossible d'ajouter au panier");
      return false;
    }
  };

  const handleBuyNow = async () => {
    const added = await handleAddToCart();
    if (added) onOpenCart?.();
  };

  const handleShare = async () => {
    try {
      const appLink = numericProductId > 0 ? `nouru://product/${numericProductId}` : "nouru://home";
      const message = `${title}${unitPrice ? " \u2014 " + unitPrice : ""}\n\nD\u00e9couvrez ce produit sur Nour\u00fa.\n${appLink}`;
      await Share.share({ message, title, url: appLink });
      void trackProductEvent("product_share", { action: "share" });
    } catch (e) {
      // ignore
    }
  };

  const handleOpenBoutique = () => {
    if (!shopInfo && !liveBoutiqueId) return;
    onOpenBoutique?.({
      id: String(shopInfo?.id ?? liveBoutiqueId),
      name: shopInfo?.name ?? liveProduct?.boutique_name ?? "",
      coverImage: shopInfo?.banner_url ?? shopInfo?.logo_url ?? undefined,
    });
  };

  const handleToggleFav = async () => {
    if (numericProductId <= 0) return;
    if (!user) { onLogin?.(); return; }
    const result = await favoritesCtx.setFavorite(numericProductId, !fav);
    if (!result.ok) {
      if (result.reason === "login") onLogin?.();
      else Alert.alert("Favoris", result.message || "Action impossible pour le moment.");
      return;
    }
    void trackProductEvent(result.favorite ? "wishlist_add" : "wishlist_remove", { action: result.favorite ? "added" : "removed" });
  };

  const handleAffiliateShare = async () => {
    if (!user) { onLogin?.(); return; }
    if (numericProductId <= 0) return;
    const res = await createAffiliateLink(numericProductId, effectiveBoutiqueId || undefined, { sessionId, timeoutMs: 8000 });
    if (!res.ok || !res.data?.success || !res.data.url) {
      showToast("info", res.ok ? res.data?.error || "Activez l'affiliation depuis votre profil." : res.error);
      return;
    }
    try {
      await Share.share({
        title: "Partager et gagner avec NOURU",
        message: `${title}${unitPrice ? " — " + unitPrice : ""}\n\n${res.data.url}`,
        url: res.data.url,
      });
      void trackProductEvent("affiliate_share", { affiliate_code: res.data.affiliate_code, action: "share_and_earn" });
    } catch {
      // Native share cancelled.
    }
  };

  const handleOpenRelated = (rid: string, rtitle: string, rprice: string, rimg: string) => {
    if (!onOpenProduct) return;
    onOpenProduct({ id: rid, product_id: parseInt(rid, 10) || undefined, title: rtitle, price: rprice, image: rimg } as unknown as Product);
  };

  const P = detailPalette(isDark);
  const [descExpanded, setDescExpanded] = useState(false);
  const [showAllReviews, setShowAllReviews] = useState(false);
  const [following, setFollowing] = useState<boolean | null>(null);
  const [followBusy, setFollowBusy] = useState(false);
  const galleryRef = useRef<ScrollView | null>(null);
  // Nouvelle couleur avec ses photos : retour à la première image (celle de la couleur).
  useEffect(() => {
    if (activeColorPhotos.length === 0) return;
    setActiveImg(0);
    galleryRef.current?.scrollTo({ x: 0, animated: true });
  }, [activeColorPhotos]);
  const galleryHeight = Math.round(Math.min(winWidth * 1.05, 620));

  const coupon = couponBenefits[0] ?? null;
  const shopName = shopInfo?.name ?? liveProduct?.boutique_name ?? "Boutique";

  const loyaltyLines = useMemo(() => {
    if (!loyaltyBenefit) return [] as string[];
    const lines: string[] = [];
    if (!isLoggedIn) {
      lines.push("Connectez-vous pour cumuler des points de fidélité sur cet achat.");
      return lines;
    }
    if (loyaltyBenefit.eligible_welcome_bonus && Number(loyaltyBenefit.welcome_bonus) > 0) {
      lines.push(`Bonus de bienvenue : ${loyaltyBenefit.welcome_bonus} points sur votre première commande.`);
    }
    if (Number(loyaltyBenefit.birthday_bonus) > 0) {
      lines.push(`Joyeux anniversaire : ${loyaltyBenefit.birthday_bonus} points offerts aujourd'hui.`);
    }
    if (Number(loyaltyBenefit.points_balance) > 0) {
      lines.push(`Vous avez ${loyaltyBenefit.points_balance} points chez cette boutique.`);
    }
    if (lines.length === 0) lines.push("Cet achat vous rapporte des points de fidélité.");
    return lines;
  }, [isLoggedIn, loyaltyBenefit]);

  const ratingBars = useMemo(() => {
    const counts = [0, 0, 0, 0, 0];
    for (const r of liveReviews) {
      const i = Math.max(1, Math.min(5, Math.round(r.rating))) - 1;
      counts[i]++;
    }
    const total = Math.max(1, counts.reduce((a, b) => a + b, 0));
    return [5, 4, 3, 2, 1].map((stars) => ({ stars, count: counts[stars - 1], ratio: counts[stars - 1] / total }));
  }, [liveReviews]);

  const relatedItems = useMemo(() => shopProducts
    .filter((p) => p.id !== liveProduct?.id)
    .slice(0, 10)
    .map((p) => ({
      id: String(p.id),
      title: p.name,
      price: formatInCurrency(toUsdAmount(Number(p.price) || 0, normalizeDisplayCurrency(p.currency || productCurrency)), displayCurrency),
      img: p.image || p.images?.[0] || "",
    }))
    .filter((item) => item.img !== ""), [displayCurrency, liveProduct?.id, productCurrency, shopProducts]);

  const detailRows = useMemo(() => [
    { label: "Catégorie", value: product?.category || "" },
    ...(liveColors.length > 0 ? [{ label: "Couleurs", value: liveColors.map((c) => c.name).join(", ") }] : []),
    ...(liveSizes.length > 0 ? [{ label: "Tailles disponibles", value: liveSizes.map((s) => s.name).join(", ") }] : []),
    ...specRows,
  ].filter((row) => row.value), [liveColors, liveSizes, product?.category, specRows]);

  const toggleFollow = async () => {
    const boutiqueId = Number(shopInfo?.id ?? liveBoutiqueId);
    if (!user || !sessionId) { onLogin?.(); return; }
    if (!boutiqueId || followBusy) return;
    const previous = following === true;
    setFollowing(!previous);
    setFollowBusy(true);
    try {
      const res = await apiPostJson<{ success: boolean; is_following?: boolean }>(
        endpoints.social.followBoutique.path,
        { boutique_id: boutiqueId },
        { sessionId, timeoutMs: 8000 }
      );
      if (!res.ok || !res.data?.success) {
        setFollowing(previous);
        showToast("error", "Impossible de mettre à jour l'abonnement.");
      } else {
        const next = typeof res.data.is_following === "boolean" ? res.data.is_following : !previous;
        setFollowing(next);
        showToast("success", next ? `Vous suivez ${shopName}` : `Vous ne suivez plus ${shopName}`);
      }
    } finally {
      setFollowBusy(false);
    }
  };

  const goToImage = (index: number) => {
    setActiveImg(index);
    galleryRef.current?.scrollTo({ x: index * winWidth, animated: true });
  };

  const animateOptionSelection = () => {
    optionPulse.stopAnimation();
    optionPulse.setValue(0.96);
    Animated.spring(optionPulse, {
      toValue: 1,
      speed: 28,
      bounciness: 5,
      useNativeDriver: true,
    }).start();
  };

  const visibleReviews = showAllReviews ? liveReviews : liveReviews.slice(0, 2);

  const xs = useMemo(() => makeDetailStyles(isDark), [isDark]);
  const sectionY = useRef<Record<SectionKey, number>>({ description: 0, specs: 0, seller: 0, reviews: 0 });
  const [activeSection, setActiveSection] = useState<SectionKey>("description");
  const insets = useSafeAreaInsets();
  const pageScrollY = useRef(new Animated.Value(0)).current;
  const [stickyVisible, setStickyVisible] = useState(false);
  const stickyStart = galleryHeight - 40;
  const stickyOpacity = pageScrollY.interpolate({ inputRange: [stickyStart - 30, stickyStart], outputRange: [0, 1], extrapolate: "clamp" });
  const STICKY_HEIGHT = 52;
  const scrollingToRef = useRef(false);

  const scrollToSection = (key: SectionKey) => {
    setActiveSection(key);
    const y = sectionY.current[key];
    if (y > 0) {
      scrollingToRef.current = true;
      scrollRef.current?.scrollTo({ y: Math.max(0, y - STICKY_HEIGHT - 6), animated: true });
      setTimeout(() => { scrollingToRef.current = false; }, 500);
    }
  };

  const onDetailScroll = (event: NativeSyntheticEvent<NativeScrollEvent>) => {
    const y = event.nativeEvent.contentOffset.y;
    const visible = y >= stickyStart;
    if (visible !== stickyVisible) setStickyVisible(visible);
    if (scrollingToRef.current) return;
    const marker = y + STICKY_HEIGHT + 40;
    const order: SectionKey[] = ["reviews", "seller", "specs", "description"];
    const current = order.find((key) => sectionY.current[key] > 0 && marker >= sectionY.current[key]) ?? "description";
    if (current !== activeSection) setActiveSection(current);
  };
  const contactSeller = () => {
    if (!isLoggedIn) { onLogin?.(); return; }
    if (!shopInfo) return;
    onContactSeller?.({ id: shopInfo.id ?? liveBoutiqueId, name: shopInfo.name ?? "" });
  };

  // Négocier le prix : la fiche du produit (photo, nom, prix actuel, quantité, variante) est envoyée au vendeur,
  // puis la conversation s'ouvre. Le vendeur peut répondre par une réduction personnelle, appliquée au panier.
  const [negotiating, setNegotiating] = useState(false);
  const negotiatePrice = async () => {
    if (!isLoggedIn) { onLogin?.(); return; }
    const shopId = Number(shopInfo?.id ?? effectiveBoutiqueId) || 0;
    if (!shopId || !sessionId) { showToast("error", "Boutique introuvable pour ce produit."); return; }
    setNegotiating(true);
    const colorName = liveColors.find((c) => String(c.id) === activeColor || `n:${c.name}` === activeColor)?.name;
    const variant = [liveSizes.length > 0 ? activeSize : "", colorName || ""].filter(Boolean).join(" · ");
    const card = encodeChatCard("product", {
      id: numericProductId || undefined,
      n: title,
      p: unitPrice,
      // Chemin de la photo tel que fourni par le serveur : chaque appareil le résout avec sa propre adresse.
      i: galleryImages[0] || live?.product?.featured_photo_url || "",
      q: Math.max(1, qty),
      v: variant,
    });
    const form = new FormData();
    form.append("boutique_id", String(shopId));
    form.append("message", `${card}\nBonjour, je souhaite négocier le prix de ce produit.`);
    const res = await apiPostMultipart<{ success?: boolean; error?: string }>(endpoints.social.chatSendMessage.path, form, { sessionId, timeoutMs: 15000 });
    setNegotiating(false);
    if (res.ok && res.data?.success) onContactSeller?.({ id: shopId, name: shopInfo?.name ?? liveShop?.info?.name ?? "" });
    else showToast("error", res.ok ? res.data?.error || "Message non envoyé." : res.error);
  };

  // Activité réelle du produit, affichée en rotation sous le prix
  const activityItems = useMemo(() => {
    const items: Array<{ key: string; icon: keyof typeof Ionicons.glyphMap; color: string; text: string }> = [];
    const views = Number(live?.activity?.views_24h ?? 0);
    const carts = Number(live?.activity?.cart_adds_7d ?? 0);
    const wish = Number(live?.activity?.wishlist ?? 0);
    if (views >= 2) items.push({ key: "views", icon: "eye", color: P.accent, text: `${views} personnes ont consulté ce produit aujourd'hui` });
    if (soldQty > 0) items.push({ key: "sold", icon: "flame", color: P.accent, text: `${soldQty} vendu${soldQty > 1 ? "s" : ""} sur Nourú` });
    if (carts >= 2) items.push({ key: "carts", icon: "cart", color: "#1D4ED8", text: `Ajouté ${carts} fois au panier cette semaine` });
    if (wish >= 2) items.push({ key: "wish", icon: "heart", color: "#BE185D", text: `${wish} personnes l'ont en favori` });
    if (lowStock) items.push({ key: "stock", icon: "hourglass", color: "#B45309", text: `Stock limité : plus que ${stockQty} disponible${stockQty > 1 ? "s" : ""}` });
    return items;
  }, [P.accent, live?.activity?.cart_adds_7d, live?.activity?.views_24h, live?.activity?.wishlist, lowStock, soldQty, stockQty]);
  const [activityTick, setActivityTick] = useState(0);
  useEffect(() => {
    if (activityItems.length < 2) return;
    const id = setInterval(() => setActivityTick((t) => t + 1), 3500);
    return () => clearInterval(id);
  }, [activityItems.length]);
  const activityItem = activityItems.length > 0 ? activityItems[activityTick % activityItems.length] : null;
  const activityAnim = useRef(new Animated.Value(1)).current;
  useEffect(() => {
    if (activityItems.length < 2) return;
    activityAnim.setValue(0);
    Animated.timing(activityAnim, { toValue: 1, duration: 380, easing: Easing.out(Easing.cubic), useNativeDriver: true }).start();
  }, [activityAnim, activityTick, activityItems.length]);
  const pulse = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    const loop = Animated.loop(Animated.timing(pulse, { toValue: 1, duration: 1400, easing: Easing.out(Easing.quad), useNativeDriver: true }));
    loop.start();
    return () => loop.stop();
  }, [pulse]);

  const reviewPhotos = useMemo(() => liveReviews.flatMap((r) => r.images ?? []).slice(0, 12), [liveReviews]);

  const similarWidth = Math.floor((Math.min(winWidth, 720) - 32 - 12) / 2);
  const similarItems = useMemo(() => (live?.related ?? []).slice(0, 8).map((item) => ({
    ...item,
    priceLabel: formatInCurrency(toUsdAmount(Number(item.price) || 0, normalizeDisplayCurrency(item.currency || productCurrency)), displayCurrency),
    oldPriceLabel: Number(item.old_price) > Number(item.price)
      ? formatInCurrency(toUsdAmount(Number(item.old_price) || 0, normalizeDisplayCurrency(item.currency || productCurrency)), displayCurrency)
      : "",
  })), [displayCurrency, live?.related, productCurrency]);

  return (
    <View style={styles.root}>
      {toast ? (
        <View style={[styles.toast, { backgroundColor: toast.kind === "success" ? "#15803D" : toast.kind === "error" ? "#B91C1C" : P.ink }]}>
          <Ionicons
            name={toast.kind === "success" ? "checkmark-circle" : toast.kind === "error" ? "alert-circle" : "information-circle"}
            size={16}
            color={toast.kind === "info" ? P.onInk : "#FFFFFF"}
          />
          <Text style={[styles.toastText, toast.kind === "info" ? { color: P.onInk } : null]}>{toast.text}</Text>
        </View>
      ) : null}

      <ScrollView
        ref={scrollRef}
        style={{ flex: 1 }}
        contentContainerStyle={styles.scroll}
        showsVerticalScrollIndicator={false}
        scrollEventThrottle={16}
        onScroll={Animated.event([{ nativeEvent: { contentOffset: { y: pageScrollY } } }], { useNativeDriver: false, listener: onDetailScroll })}
      >
        <Animated.View
          style={[
            styles.pageEntrance,
            {
              opacity: entranceProgress,
              transform: [{ translateY: entranceProgress.interpolate({ inputRange: [0, 1], outputRange: [14, 0] }) }],
            },
          ]}
        >
        {/* Galerie plein écran */}
        <View style={{ height: galleryHeight, backgroundColor: P.surface }}>
          {galleryImages.length > 0 ? (
            <ScrollView
              ref={galleryRef}
              horizontal
              pagingEnabled
              showsHorizontalScrollIndicator={false}
              onMomentumScrollEnd={(e) => setActiveImg(Math.round(e.nativeEvent.contentOffset.x / winWidth))}
            >
              {galleryImages.map((uri, i) => (
                <Pressable key={`${uri}-${i}`} accessibilityRole="imagebutton" accessibilityLabel={`Photo ${i + 1}`} onPress={() => openViewer(i)}>
                  <Image source={{ uri }} style={{ width: winWidth, height: galleryHeight }} resizeMode="cover" />
                </Pressable>
              ))}
            </ScrollView>
          ) : (
            <View style={styles.galleryEmpty}>
              <Ionicons name="image-outline" size={34} color={P.muted} />
              <Text style={styles.galleryEmptyText}>{liveLoading ? "Chargement…" : "Aucune photo publiée"}</Text>
            </View>
          )}

          <View style={styles.galleryTopBar} pointerEvents="box-none">
            <Pressable accessibilityRole="button" accessibilityLabel="Retour" onPress={onBack} style={styles.floatBtn}>
              <Ionicons name="chevron-back" size={20} color="#141414" />
            </Pressable>
            <View style={{ flex: 1 }} />
            <Pressable accessibilityRole="button" accessibilityLabel="Partager" onPress={handleShare} style={styles.floatBtn}>
              <Ionicons name="share-social-outline" size={18} color="#141414" />
            </Pressable>
            <Pressable accessibilityRole="button" accessibilityLabel={fav ? "Retirer des favoris" : "Ajouter aux favoris"} onPress={handleToggleFav} style={styles.floatBtn}>
              <Ionicons name={fav ? "heart" : "heart-outline"} size={18} color={fav ? P.accent : "#141414"} />
            </Pressable>
            <Pressable accessibilityRole="button" accessibilityLabel="Panier" onPress={handleOpenCart} style={styles.floatBtn}>
              <Ionicons name="bag-handle-outline" size={18} color="#141414" />
              {displayedCartCount > 0 ? (
                <View style={styles.floatBadge}><Text style={styles.floatBadgeText}>{displayedCartCount > 99 ? "99+" : displayedCartCount}</Text></View>
              ) : null}
            </Pressable>
          </View>

          {liveVideo && galleryImages.length > 0 ? (
            <Pressable
              accessibilityRole="button"
              accessibilityLabel="Lire la vidéo du produit en plein écran"
              onPress={() => openViewer(galleryImages.length)}
              style={styles.videoPreview}
            >
              <Video
                source={{ uri: liveVideo }}
                style={StyleSheet.absoluteFillObject}
                resizeMode={ResizeMode.COVER}
                shouldPlay={!viewerOpen}
                isMuted
                isLooping
                pointerEvents="none"
              />
              <View style={styles.videoPreviewBadge}>
                <Ionicons name="play" size={10} color="#FFFFFF" />
                <Text style={styles.videoPreviewText}>VIDÉO</Text>
              </View>
              <View style={styles.videoPreviewHint}>
                <Ionicons name="expand-outline" size={12} color="#FFFFFF" />
              </View>
            </Pressable>
          ) : null}

          {hasOffer && discountPct > 0 ? (
            <View style={styles.galleryDiscount}><Text style={styles.galleryDiscountText}>{`-${discountPct}%`}</Text></View>
          ) : null}
          {/* Visiteurs réels des 10 dernières minutes */}
          {Number(live?.activity?.viewers_now ?? 0) >= 2 ? (
            <View style={styles.viewersChip}><View style={styles.viewersDot} /><Text style={styles.viewersText}>{`${live?.activity?.viewers_now} personnes regardent`}</Text></View>
          ) : null}
          {galleryImages.length > 0 ? (
            <View style={styles.galleryCounter}>
              <Text style={styles.galleryCounterText}>{`${Math.min(activeImg + 1, galleryImages.length)} / ${galleryImages.length}`}</Text>
            </View>
          ) : null}
        </View>

        {galleryImages.length > 1 || liveVideo ? (
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.thumbRow}>
            {galleryImages.map((uri, i) => (
              <Pressable
                key={`thumb-${uri}-${i}`}
                accessibilityRole="button"
                accessibilityLabel={`Afficher la photo ${i + 1}`}
                onPress={() => goToImage(i)}
                style={[styles.thumb, i === activeImg ? styles.thumbActive : null]}
              >
                <Image source={{ uri }} style={StyleSheet.absoluteFillObject} />
              </Pressable>
            ))}
            {liveVideo ? (
              <Pressable accessibilityRole="button" accessibilityLabel="Voir la vidéo" onPress={() => openViewer(galleryImages.length)} style={[styles.thumb, styles.thumbVideo]}>
                <Ionicons name="play" size={18} color="#FFFFFF" />
              </Pressable>
            ) : null}
          </ScrollView>
        ) : null}

        {/* Informations principales */}
        <View style={xs.card}>
          <Text style={xs.title} numberOfLines={3}>{title}</Text>
          {hasWholesale ? (
            <Pressable
              accessibilityRole="button"
              accessibilityLabel={`Prix de gros : ${formatProductAmount(wholesaleUnitPrice, productCurrency)} par unité dès ${wholesaleMinQty} unités`}
              onPress={() => setQty((current) => Math.max(current, wholesaleMinQty))}
            >
              <DetailMarquee
                text={[
                  `Prix de gros : ${formatProductAmount(wholesaleUnitPrice, productCurrency)} / unité dès ${wholesaleMinQty} unités`,
                  wholesaleDiscountPct > 0 ? `Économisez ${wholesaleDiscountPct} %` : "",
                  "Touchez pour commander en gros",
                ].filter(Boolean).join("     •     ")}
                style={xs.wholesaleTicker}
                textStyle={xs.wholesaleTickerText}
              />
            </Pressable>
          ) : null}
          <Pressable accessibilityRole="button" onPress={() => scrollToSection("reviews")} style={xs.ratingRow} hitSlop={4}>
            {reviewsCount > 0 ? (
              <>
                <Ionicons name="star" size={14} color="#F5A623" />
                <Text style={xs.ratingValue}>{rating.toFixed(1)}</Text>
                <Text style={xs.ratingMuted}>{`(${reviewsCount} avis)`}</Text>
              </>
            ) : (
              <Text style={xs.ratingMuted}>Pas encore d'avis</Text>
            )}
            {soldQty > 0 ? (
              <>
                <View style={xs.vSep} />
                <Text style={xs.ratingMuted}>{`${soldQty} vente${soldQty > 1 ? "s" : ""}`}</Text>
              </>
            ) : null}
          </Pressable>
          <View style={xs.priceRow}>
            <Text style={xs.price}>{price}</Text>
            {hasOffer && oldPrice ? <Text style={xs.oldPrice}>{oldPrice}</Text> : null}
            {hasOffer && discountPct > 0 ? (
              <View style={xs.discountChip}><Text style={xs.discountChipText}>{`-${discountPct}%`}</Text></View>
            ) : null}
          </View>
          {onContactSeller && !outOfStock ? (
            <Pressable accessibilityRole="button" accessibilityLabel="Négocier le prix avec le vendeur" disabled={negotiating} onPress={() => void negotiatePrice()} style={xs.negotiate}>
              {negotiating ? <ActivityIndicator size="small" color={P.accent} /> : <Ionicons name="chatbubbles-outline" size={16} color={P.accent} />}
              <View style={{ flex: 1 }}>
                <Text style={xs.negotiateTitle}>Négocier le prix</Text>
                <Text style={xs.negotiateSub}>Échangez avec le vendeur : une réduction accordée s'applique directement à votre panier.</Text>
              </View>
              <Ionicons name="chevron-forward" size={16} color={P.muted} />
            </Pressable>
          ) : null}
          {liveProduct ? (
            <View style={xs.stockRow}>
              <Ionicons
                name={outOfStock ? "close-circle-outline" : "checkmark-circle-outline"}
                size={16}
                color={outOfStock ? "#B91C1C" : lowStock ? P.accent : "#15803D"}
              />
              <Text style={[xs.stockText, outOfStock ? { color: "#B91C1C" } : lowStock ? { color: P.accent } : null]}>
                {withdrawn ? "Produit retiré par le vendeur" : outOfStock ? "Rupture de stock" : lowStock ? `Plus que ${stockQty} en stock` : "En stock"}
              </Text>
              {!outOfStock && deliveryQuote?.estimated_days ? (
                <Text style={xs.ratingMuted} numberOfLines={1}>{`Livraison ${deliveryQuote.estimated_days}`}</Text>
              ) : null}
            </View>
          ) : null}

          {activityItem ? (
            <View style={xs.activityBar}>
              <View style={xs.liveDotWrap}>
                <Animated.View style={[xs.livePulse, { opacity: pulse.interpolate({ inputRange: [0, 1], outputRange: [0.55, 0] }), transform: [{ scale: pulse.interpolate({ inputRange: [0, 1], outputRange: [1, 2.4] }) }] }]} />
                <View style={xs.liveDot} />
              </View>
              <Animated.View
                style={{ flex: 1, flexDirection: "row", alignItems: "center", gap: 6, opacity: activityAnim, transform: [{ translateY: activityAnim.interpolate({ inputRange: [0, 1], outputRange: [8, 0] }) }] }}
              >
                <Ionicons name={activityItem.icon} size={14} color={activityItem.color} />
                <Text style={xs.activityText} numberOfLines={1}>{activityItem.text}</Text>
              </Animated.View>
            </View>
          ) : null}

          {showCountdown ? (
            <View style={xs.flashStrip}>
              <Ionicons name="flash" size={15} color="#FFFFFF" />
              <Text style={xs.flashStripText}>Offre limitée · fin dans</Text>
              <View style={{ flex: 1 }} />
              {[
                countdown.d > 0 ? `${String(countdown.d).padStart(2, "0")}j` : null,
                `${String(countdown.h).padStart(2, "0")}h`,
                `${String(countdown.m).padStart(2, "0")}m`,
                `${String(countdown.s).padStart(2, "0")}s`,
              ].filter(Boolean).map((part) => (
                <View key={part as string} style={xs.flashBox}><Text style={xs.flashBoxText}>{part}</Text></View>
              ))}
            </View>
          ) : null}

        </View>

        {/* Avantages boutique */}
        {coupon || loyaltyLines.length > 0 ? (
          <View style={xs.card}>
            <View style={xs.perkHead}>
              <View style={xs.perkHeadIcon}><Ionicons name="gift" size={14} color="#FFFFFF" /></View>
              <Text style={xs.cardTitle}>Avantages boutique</Text>
            </View>

            {coupon ? (
              <View style={xs.couponBox}>
                <View style={xs.couponValueBox}>
                  <Text style={xs.couponValueText} numberOfLines={2}>{coupon.label}</Text>
                  <Text style={xs.couponValueLabel}>COUPON</Text>
                </View>
                <View style={xs.couponSep} />
                <View style={xs.couponInfo}>
                  <View style={xs.couponTagRow}>
                    <Ionicons
                      name={coupon.target_group === "birthday" ? "gift-outline" : coupon.target_group === "followers" ? "people-outline" : coupon.target_group === "new_customers" || coupon.target_group === "new_subscribers" ? "sparkles-outline" : "storefront-outline"}
                      size={12}
                      color={P.accent}
                    />
                    <Text style={xs.couponTagText} numberOfLines={1}>{coupon.eligibility_label || "Avantage boutique"}</Text>
                  </View>
                  <Text style={xs.couponInfoDesc} numberOfLines={2}>
                    {coupon.description || (coupon.auto_apply ? "Remise appliquée automatiquement au paiement." : "Utilisez ce code au moment du paiement.")}
                  </Text>
                  <Text style={xs.couponInfoMeta} numberOfLines={1}>
                    {[
                      coupon.min_purchase && coupon.min_purchase > 0 ? `Dès ${formatProductAmount(coupon.min_purchase, productCurrency)} d'achat` : "Sans minimum d'achat",
                      coupon.valid_until && !Number.isNaN(Date.parse(String(coupon.valid_until).replace(" ", "T")))
                        ? `jusqu'au ${new Date(Date.parse(String(coupon.valid_until).replace(" ", "T"))).toLocaleDateString("fr-FR", { day: "2-digit", month: "short" })}`
                        : "",
                    ].filter(Boolean).join(" · ")}
                  </Text>
                  {coupon.code && !coupon.auto_apply ? (
                    <View style={xs.couponCodeRow}>
                      <Text style={xs.couponCodeLabel}>Code :</Text>
                      <View style={xs.couponCodePill}><Text style={xs.couponCodePillText} selectable>{coupon.code}</Text></View>
                    </View>
                  ) : coupon.auto_apply ? (
                    <View style={xs.couponCodeRow}>
                      <View style={xs.couponAutoPill}>
                        <Ionicons name="flash" size={11} color="#FFFFFF" />
                        <Text style={xs.couponAutoPillText}>Appliqué automatiquement</Text>
                      </View>
                    </View>
                  ) : null}
                </View>
              </View>
            ) : null}

            {loyaltyLines.length > 0 ? (
              <View style={xs.loyaltyBox}>
                <View style={xs.loyaltyIcon}><Ionicons name="star" size={14} color="#FFFFFF" /></View>
                <View style={{ flex: 1, minWidth: 0, gap: 2 }}>
                  <Text style={xs.loyaltyTitle}>Programme de fidélité</Text>
                  {loyaltyLines.map((line) => <Text key={line} style={xs.loyaltyLine}>{line}</Text>)}
                </View>
                {!isLoggedIn ? (
                  <Pressable accessibilityRole="button" onPress={onLogin} hitSlop={6} style={xs.loyaltyBtn}>
                    <Text style={xs.loyaltyBtnText}>Connexion</Text>
                  </Pressable>
                ) : null}
              </View>
            ) : null}
          </View>
        ) : null}

        {/* Options */}
        {liveSizes.length > 0 || liveColors.length > 0 || hasWholesale ? (
          <View style={xs.card}>
            {liveSizes.length > 0 ? (
              <>
                <Text style={xs.optionTitle}>Choisir la taille</Text>
                <Animated.View style={[xs.sizeRow, { transform: [{ scale: optionPulse }] }]}>
                  {liveSizes.map((sz) => {
                    const active = activeSize === sz.name;
                    return (
                      <Pressable
                        key={`${sz.id}-${sz.name}`}
                        accessibilityRole="button"
                        accessibilityState={{ selected: active }}
                        onPress={() => { setActiveSize(sz.name); animateOptionSelection(); }}
                        style={[xs.sizeChip, active ? xs.sizeChipActive : null]}
                      >
                        <Text style={[xs.sizeChipText, active ? xs.sizeChipTextActive : null]}>{sz.name}</Text>
                      </Pressable>
                    );
                  })}
                </Animated.View>
              </>
            ) : null}

            {liveColors.length > 0 ? (
              <>
                <Text style={xs.optionTitle}>
                  {"Couleur : "}
                  <Text style={xs.optionValue}>{liveColors.find((c) => colorKey(c) === activeColor)?.name ?? liveColors[0]?.name}</Text>
                </Text>
                <Animated.View style={[xs.swatchRow, { transform: [{ scale: optionPulse }] }]}>
                  {liveColors.map((c) => {
                    const key = colorKey(c);
                    const active = activeColor === key;
                    const photo = live?.color_photos?.find((g) => g.color.toLowerCase() === c.name.toLowerCase())?.photos[0];
                    if (photo) {
                      return (
                        <Pressable
                          key={key}
                          accessibilityRole="button"
                          accessibilityLabel={c.name}
                          accessibilityState={{ selected: active }}
                          onPress={() => { setActiveColor(key); animateOptionSelection(); }}
                          style={{ alignItems: "center", gap: 3 }}
                        >
                          <View style={[xs.colorPhotoRing, active ? xs.colorPhotoRingActive : null]}>
                            <Image source={{ uri: photo }} style={xs.colorPhoto} />
                          </View>
                          <Text style={[xs.colorPhotoName, active ? xs.colorPhotoNameActive : null]} numberOfLines={1}>{c.name}</Text>
                        </Pressable>
                      );
                    }
                    return (
                      <Pressable
                        key={key}
                        accessibilityRole="button"
                        accessibilityLabel={c.name}
                        accessibilityState={{ selected: active }}
                        onPress={() => { setActiveColor(key); animateOptionSelection(); }}
                        style={[xs.swatchRing, active ? xs.swatchRingActive : null]}
                      >
                        <View style={[xs.swatch, { backgroundColor: c.code || "#9CA3AF" }]} />
                      </Pressable>
                    );
                  })}
                </Animated.View>
              </>
            ) : null}

            {hasWholesale ? (
              <Pressable
                accessibilityRole="button"
                onPress={() => setQty((current) => Math.max(current, wholesaleMinQty))}
                style={[xs.wholesale, wholesaleApplied ? xs.wholesaleActive : null]}
              >
                <Ionicons name="layers-outline" size={17} color={wholesaleApplied ? "#FFFFFF" : P.accent} />
                <View style={{ flex: 1 }}>
                  <Text style={[xs.wholesaleTitle, wholesaleApplied ? { color: "#FFFFFF" } : null]}>Tarif grossiste</Text>
                  <Text style={[xs.wholesaleText, wholesaleApplied ? { color: "rgba(255,255,255,0.85)" } : null]}>
                    {`Dès ${wholesaleMinQty} unités · ${formatProductAmount(wholesaleUnitPrice, productCurrency)} / unité`}
                  </Text>
                </View>
                <Ionicons name={wholesaleApplied ? "checkmark-circle" : "chevron-forward"} size={18} color={wholesaleApplied ? "#FFFFFF" : P.muted} />
              </Pressable>
            ) : null}
          </View>
        ) : null}

        {/* Expédition & garanties */}
        <View style={xs.card}>
          <View style={xs.shipHead}>
            <Text style={xs.cardTitle}>Expédition à</Text>
            <View style={xs.locationPill}>
              <Ionicons name="location" size={13} color={P.text} />
              <Text style={xs.locationText} numberOfLines={1}>{deliveryQuote?.destination_label || "votre adresse"}</Text>
            </View>
          </View>
          <View style={xs.shipRow}>
            <Ionicons name={deliveryQuote?.free_shipping ? "gift-outline" : "bus-outline"} size={20} color={deliveryQuote?.free_shipping ? "#15803D" : P.text} />
            <View style={{ flex: 1 }}>
              <Text style={[xs.shipTitle, deliveryQuote?.free_shipping ? { color: "#15803D" } : null]}>
                {deliveryQuote?.free_shipping ? "Livraison offerte" : deliveryPriceLabel}
              </Text>
              <Text style={xs.shipText}>
                {[
                  deliveryQuote?.eta_date ? `Livraison estimée ${deliveryQuote.eta_date}${deliveryQuote.estimated_days ? ` (${deliveryQuote.estimated_days})` : ""}` : deliveryQuote?.estimated_days ? `Livraison estimée : ${deliveryQuote.estimated_days}` : "",
                  deliveryQuote?.free_shipping_min ? `Offerte dès ${formatProductAmount(Number(deliveryQuote.free_shipping_min), normalizeDisplayCurrency(deliveryQuote.currency || "CDF"))}` : "",
                ].filter(Boolean).join(" · ") || deliveryQuote?.message || "Le tarif final dépend de l'adresse."}
              </Text>
            </View>
            {deliveryQuote?.is_estimate ? <Text style={xs.estimateTag}>Estimation</Text> : null}
          </View>
          <View style={[xs.shipRow, xs.divider]}>
            <Ionicons name="refresh-outline" size={20} color={P.text} />
            <View style={{ flex: 1 }}>
              <Text style={xs.shipTitle}>Retour possible</Text>
              <Text style={xs.shipText}>Si l'article ne correspond pas à la description, contactez la boutique.</Text>
            </View>
          </View>
          <View style={[xs.shipRow, xs.divider]}>
            <Ionicons name="shield-checkmark-outline" size={20} color={P.text} />
            <View style={{ flex: 1, gap: 6 }}>
              <Text style={xs.shipTitle}>Paiement sécurisé · Protection des données</Text>
              {paymentMethods.length > 0 ? (
                <View style={xs.payChips}>
                  {paymentMethods.flatMap((m) => (m.methods && m.methods.length > 0 ? m.methods : [m.label]).map((label) => ({ label, off: m.available === false }))).map((item, i) => (
                    <View key={`${item.label}-${i}`} style={[xs.payChip, item.off ? { opacity: 0.45 } : null]}>
                      <Text style={xs.payChipText} numberOfLines={1}>{item.label}</Text>
                    </View>
                  ))}
                </View>
              ) : (
                <Text style={xs.shipText}>Les moyens disponibles sont confirmés au paiement.</Text>
              )}
            </View>
          </View>
          {affiliateEnabled ? (
            <Pressable accessibilityRole="button" onPress={handleAffiliateShare} style={xs.affiliate}>
              <Ionicons name="cash-outline" size={17} color={P.accent} />
              <Text style={xs.affiliateText}>Partager ce produit et gagner une commission</Text>
              <Ionicons name="chevron-forward" size={16} color={P.muted} />
            </Pressable>
          ) : null}
        </View>

        {/* Description */}
        <View style={xs.card} onLayout={(e) => { sectionY.current.description = e.nativeEvent.layout.y; }}>
          <Text style={xs.cardTitle}>Description</Text>
          <Text style={xs.body} numberOfLines={descExpanded ? undefined : 3}>
            {descriptionText || "Le vendeur n'a pas encore ajouté de description détaillée pour ce produit."}
          </Text>
          {descExpanded && featureLines.length > 0 ? (
            <View style={{ gap: 5 }}>
              {featureLines.map((line) => (
                <View key={line} style={xs.bulletRow}>
                  <View style={xs.bulletDot} />
                  <Text style={xs.bulletText}>{line}</Text>
                </View>
              ))}
            </View>
          ) : null}
          {descriptionText.length > 140 || featureLines.length > 0 ? (
            <Pressable accessibilityRole="button" onPress={() => setDescExpanded((v) => !v)} hitSlop={6} style={xs.moreRow}>
              <Text style={xs.link}>{descExpanded ? "Voir moins" : "Voir plus"}</Text>
              <Ionicons name={descExpanded ? "chevron-up" : "chevron-down"} size={15} color={P.accent} />
            </Pressable>
          ) : null}
        </View>

        {/* Caractéristiques */}
        {detailRows.length > 0 ? (
          <View style={xs.card} onLayout={(e) => { sectionY.current.specs = e.nativeEvent.layout.y; }}>
            <Text style={xs.cardTitle}>Caractéristiques</Text>
            <View style={xs.specTable}>
              {detailRows.map((row, i) => (
                <View key={`${row.label}-${i}`} style={[xs.specRow, i % 2 === 1 ? xs.specRowAlt : null]}>
                  <Text style={xs.specLabel}>{row.label}</Text>
                  <Text style={xs.specValue}>{row.value}</Text>
                </View>
              ))}
            </View>
          </View>
        ) : null}

        {/* Boutique */}
        <View style={[xs.card, { paddingVertical: 10 }]} onLayout={(e) => { sectionY.current.seller = e.nativeEvent.layout.y; }}>
          <View style={xs.shopRow}>
            <Pressable accessibilityRole="button" accessibilityLabel={`Ouvrir ${shopName}`} onPress={handleOpenBoutique} style={xs.shopRowMain}>
              <View style={xs.shopMini}>
                {shopInfo?.logo_url
                  ? <Image source={{ uri: shopInfo.logo_url }} style={StyleSheet.absoluteFillObject} />
                  : <Text style={xs.shopMiniText}>{shopName.slice(0, 2).toUpperCase()}</Text>}
              </View>
              <View style={{ flex: 1, gap: 1 }}>
                <View style={{ flexDirection: "row", alignItems: "center", gap: 4 }}>
                  <Text style={xs.shopRowName} numberOfLines={1}>{shopName}</Text>
                  {shopInfo?.verified ? <Ionicons name="checkmark-circle" size={14} color={P.accent} /> : null}
                </View>
                <Text style={xs.shopRowMeta} numberOfLines={1}>
                  {[
                    Number(shopInfo?.avg_rating) > 0 ? `★ ${Number(shopInfo?.avg_rating).toFixed(1)}` : "",
                    `${shopInfo?.followers ?? 0} abonnés`,
                    `${liveShop?.total_products ?? shopProducts.length} produits`,
                  ].filter(Boolean).join(" · ")}
                </Text>
              </View>
            </Pressable>
            {!isOwner ? (
              <Pressable accessibilityRole="button" accessibilityLabel="Contacter la boutique" onPress={contactSeller} style={xs.shopRowIcon} hitSlop={4}>
                <Ionicons name="chatbubble-ellipses-outline" size={16} color={P.text} />
              </Pressable>
            ) : null}
            {!isOwner ? (
              <Pressable
                accessibilityRole="button"
                accessibilityLabel={following ? "Ne plus suivre" : "Suivre la boutique"}
                onPress={() => void toggleFollow()}
                disabled={followBusy}
                style={[xs.shopRowFollow, following ? xs.shopRowFollowOn : null]}
              >
                <Text style={[xs.shopRowFollowText, following ? xs.shopRowFollowTextOn : null]}>{following ? "Abonné" : "Suivre"}</Text>
              </Pressable>
            ) : null}
          </View>
        </View>

        {/* Avis clients */}
        <View style={xs.card} onLayout={(e) => { sectionY.current.reviews = e.nativeEvent.layout.y; }}>
          <ProductReviews productId={numericProductId} />
        </View>

        {/* Produits du fournisseur */}
        {relatedItems.length > 0 ? (
          <View style={[xs.card, { paddingHorizontal: 0 }]}>
            <View style={[xs.cardHead, { paddingHorizontal: 16 }]}>
              <Text style={xs.cardTitle}>Produits du fournisseur</Text>
              <Pressable accessibilityRole="button" onPress={handleOpenBoutique} hitSlop={6} style={xs.moreRow}>
                <Text style={xs.link}>Voir tout</Text>
                <Ionicons name="chevron-forward" size={14} color={P.accent} />
              </Pressable>
            </View>
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={xs.relatedRow}>
              {relatedItems.map((r, __k) => {
                const relatedFav = favoritesCtx.isFavorite(Number(r.id));
                return (
                  <Pressable key={`${r.id}-${__k}`} accessibilityRole="button" onPress={() => handleOpenRelated(r.id, r.title, r.price, r.img)} style={xs.relatedCard}>
                    <View style={xs.relatedImg}>
                      <Image source={{ uri: r.img }} style={StyleSheet.absoluteFillObject} />
                      <Pressable
                        accessibilityRole="button"
                        accessibilityLabel={relatedFav ? "Retirer des favoris" : "Ajouter aux favoris"}
                        hitSlop={6}
                        style={xs.relatedFav}
                        onPress={(e) => {
                          e.stopPropagation?.();
                          if (!user) { onLogin?.(); return; }
                          void favoritesCtx.toggle(Number(r.id));
                        }}
                      >
                        <Ionicons name={relatedFav ? "heart" : "heart-outline"} size={15} color={relatedFav ? P.accent : "#141414"} />
                      </Pressable>
                    </View>
                    <Text numberOfLines={2} style={xs.relatedTitle}>{r.title}</Text>
                    <Text numberOfLines={1} style={xs.relatedPrice}>{r.price}</Text>
                  </Pressable>
                );
              })}
            </ScrollView>
          </View>
        ) : null}

        {/* Produits connexes (même catégorie) */}
        {similarItems.length > 0 ? (
          <View style={xs.card}>
            <View style={xs.cardHead}>
              <Text style={xs.cardTitle}>Produits connexes</Text>
              <Text style={xs.ratingMuted} numberOfLines={1}>{similarItems.some((i) => i.reason === "Très ressemblant") ? "D'après la photo et la description" : product?.category || "Même catégorie"}</Text>
            </View>
            <View style={xs.similarGrid}>
              {similarItems.map((item, __k) => {
                const itemFav = favoritesCtx.isFavorite(item.id);
                return (
                  <Pressable
                    key={`${item.id}-${__k}`}
                    accessibilityRole="button"
                    onPress={() => handleOpenRelated(String(item.id), item.name, item.priceLabel, item.image)}
                    style={[xs.similarCard, { width: similarWidth }]}
                  >
                    <View style={[xs.similarImg, { height: similarWidth }]}>
                      <Image source={{ uri: item.image }} style={StyleSheet.absoluteFillObject} />
                      {item.discount_percent > 0 ? (
                        <View style={xs.similarDiscount}><Text style={xs.similarDiscountText}>{`-${item.discount_percent}%`}</Text></View>
                      ) : null}
                      <Pressable
                        accessibilityRole="button"
                        accessibilityLabel={itemFav ? "Retirer des favoris" : "Ajouter aux favoris"}
                        hitSlop={6}
                        style={xs.relatedFav}
                        onPress={(e) => {
                          e.stopPropagation?.();
                          if (!user) { onLogin?.(); return; }
                          void favoritesCtx.toggle(item.id);
                        }}
                      >
                        <Ionicons name={itemFav ? "heart" : "heart-outline"} size={15} color={itemFav ? P.accent : "#141414"} />
                      </Pressable>
                    </View>
                    <Text numberOfLines={2} style={xs.relatedTitle}>{item.name}</Text>
                    <View style={{ flexDirection: "row", alignItems: "baseline", gap: 6, flexWrap: "wrap" }}>
                      <Text style={xs.similarPrice} numberOfLines={1}>{item.priceLabel}</Text>
                      {item.oldPriceLabel ? <Text style={xs.similarOld} numberOfLines={1}>{item.oldPriceLabel}</Text> : null}
                    </View>
                    {item.reason ? <Text numberOfLines={1} style={{ color: P.accent, fontSize: 11, fontWeight: "700" }}>{item.reason}</Text> : null}
                  </Pressable>
                );
              })}
            </View>
          </View>
        ) : null}

        <View style={{ height: 84 + Math.max(insets.bottom, 8) }} />
        </Animated.View>
      </ScrollView>

      {/* Onglets fixés en haut au défilement */}
      <Animated.View
        pointerEvents={stickyVisible ? "auto" : "none"}
        style={[xs.stickyBar, { height: STICKY_HEIGHT, opacity: stickyOpacity }]}
      >
        <Pressable accessibilityRole="button" accessibilityLabel="Retour" onPress={onBack} style={xs.stickyBack} hitSlop={6}>
          <Ionicons name="chevron-back" size={20} color={P.text} />
        </Pressable>
        {([
          { key: "description", label: "Détails" },
          { key: "specs", label: "Caractéristiques" },
          { key: "seller", label: "Boutique" },
          { key: "reviews", label: reviewsCount > 0 ? `Avis (${reviewsCount})` : "Avis" },
        ] as Array<{ key: SectionKey; label: string }>)
          .filter((tab) => tab.key !== "specs" || detailRows.length > 0)
          .map((tab) => {
            const active = activeSection === tab.key;
            return (
              <Pressable key={tab.key} accessibilityRole="tab" accessibilityState={{ selected: active }} onPress={() => scrollToSection(tab.key)} style={xs.tab}>
                <Text style={[xs.tabText, active ? xs.tabTextActive : null]} numberOfLines={1}>{tab.label}</Text>
                <View style={[xs.tabBar, active ? xs.tabBarActive : null]} />
              </Pressable>
            );
          })}
      </Animated.View>

      {/* Barre d'achat */}
      <Animated.View
        style={[
          xs.bottomBar,
          { paddingBottom: Math.max(insets.bottom, 8) + 12 },
          {
            opacity: entranceProgress,
            transform: [{ translateY: entranceProgress.interpolate({ inputRange: [0, 1], outputRange: [18, 0] }) }],
          },
        ]}
      >
        <View style={xs.qtyBox}>
          <Pressable accessibilityRole="button" accessibilityLabel="Diminuer la quantité" onPress={() => setQty((q) => Math.max(1, q - 1))} style={xs.qtyBtn} hitSlop={4}>
            <Ionicons name={qty <= 1 ? "remove" : "remove"} size={17} color={qty <= 1 ? P.muted : P.text} />
          </Pressable>
          <Text style={xs.qtyValue}>{qty}</Text>
          <Pressable
            accessibilityRole="button"
            accessibilityLabel="Augmenter la quantité"
            onPress={() => setQty((q) => (stockQty > 0 ? Math.min(stockQty, q + 1) : q + 1))}
            style={xs.qtyBtn}
            hitSlop={4}
          >
            <Ionicons name="add" size={17} color={P.text} />
          </Pressable>
        </View>
        <Pressable
          accessibilityRole="button"
          accessibilityLabel="Ajouter au panier"
          onPress={() => { void handleAddToCart(); }}
          disabled={outOfStock}
          style={[xs.cartBtn, outOfStock ? { opacity: 0.45 } : null]}
        >
          <Ionicons name="cart-outline" size={19} color={P.accent} />
        </Pressable>
        <Pressable
          accessibilityRole="button"
          onPress={() => { void handleBuyNow(); }}
          disabled={outOfStock}
          style={[xs.buyBtn, outOfStock ? { opacity: 0.45 } : null]}
        >
          {hasOffer && discountPct > 0 && !outOfStock ? (
            <Text style={xs.buyBadge}>{`-${discountPct}%`}</Text>
          ) : null}
          <Text style={xs.buyText} numberOfLines={1}>{outOfStock ? "Indisponible" : "Acheter maintenant"}</Text>
        </Pressable>
      </Animated.View>

      {/* Visionneuse plein écran */}
      <Modal visible={viewerOpen} transparent animationType="fade" onRequestClose={() => setViewerOpen(false)}>
        <View style={viewerStyles.overlay}>
          <Pressable accessibilityRole="button" accessibilityLabel="Fermer" onPress={() => setViewerOpen(false)} style={viewerStyles.closeBtn}>
            <Ionicons name="close" size={22} color="#FFFFFF" />
          </Pressable>
          <ScrollView
            ref={viewerScrollRef}
            horizontal
            pagingEnabled
            showsHorizontalScrollIndicator={false}
            contentOffset={{ x: viewerIndex * winWidth, y: 0 }}
            onMomentumScrollEnd={(e) => setViewerIndex(Math.round(e.nativeEvent.contentOffset.x / winWidth))}
          >
            {viewerItems.map((it, idx) => (
              <View key={`${it.uri}-${idx}`} style={[viewerStyles.page, { width: winWidth }]}>
                {it.type === "image" ? (
                  <Image source={{ uri: it.uri }} style={viewerStyles.media} resizeMode="contain" />
                ) : (
                  <Video
                    source={{ uri: it.uri }}
                    style={viewerStyles.media}
                    useNativeControls
                    resizeMode={ResizeMode.CONTAIN}
                    shouldPlay={viewerIndex === idx}
                    isLooping={false}
                  />
                )}
              </View>
            ))}
          </ScrollView>
          {viewerItems.length > 1 ? (
            <View style={viewerStyles.dotsRow}>
              {viewerItems.map((_, i) => <View key={i} style={[viewerStyles.dot, i === viewerIndex && viewerStyles.dotActive]} />)}
            </View>
          ) : null}
          <View style={viewerStyles.counter}>
            <Text style={viewerStyles.counterText}>{viewerIndex + 1} / {viewerItems.length}</Text>
          </View>
        </View>
      </Modal>
    </View>
  );
}

function InfoRow({
  icon,
  title,
  text,
  styles,
  palette,
}: {
  icon: keyof typeof Ionicons.glyphMap;
  title: string;
  text: string;
  styles: ReturnType<typeof makeStyles>;
  palette: ReturnType<typeof detailPalette>;
}) {
  return (
    <View style={styles.infoRow}>
      <View style={styles.infoIcon}><Ionicons name={icon} size={17} color={palette.accent} /></View>
      <View style={{ flex: 1 }}>
        <Text style={styles.infoTitle}>{title}</Text>
        <Text style={styles.infoText}>{text}</Text>
      </View>
    </View>
  );
}

function detailPalette(isDark: boolean) {
  return {
    bg: isDark ? "#0E0E10" : "#FFFFFF",
    canvas: isDark ? "#0E0E10" : "#F6F5F2",
    surface: isDark ? "#1B1B1E" : "#F1F0ED",
    surfaceStrong: isDark ? "#26262A" : "#E7E5E0",
    border: isDark ? "#2A2A2F" : "#E5E3DE",
    text: isDark ? "#F4F4F5" : "#141414",
    muted: isDark ? "#A1A1AA" : "#6B6B6B",
    accent: "#C8441A",
    ink: isDark ? "#F4F4F5" : "#141414",
    onInk: isDark ? "#141414" : "#FFFFFF",
  };
}

function makeStyles(isDark: boolean) {
  const c = detailPalette(isDark);
  return StyleSheet.create({
    root: { flex: 1, backgroundColor: c.canvas },
    scroll: { paddingBottom: 0 },
    toast: { position: "absolute", top: 56, left: 12, right: 12, zIndex: 50, borderRadius: 12, paddingHorizontal: 12, paddingVertical: 10, flexDirection: "row", alignItems: "center", gap: 8 },
    toastText: { color: "#FFFFFF", fontSize: 13, flex: 1 },

    galleryEmpty: { flex: 1, alignItems: "center", justifyContent: "center", gap: 8 },
    pageEntrance: { width: "100%" },
    galleryEmptyText: { color: c.muted, fontSize: 12.5 },
    galleryTopBar: { position: "absolute", top: 10, left: 12, right: 12, flexDirection: "row", alignItems: "center", gap: 8 },
    floatBtn: { width: 38, height: 38, borderRadius: 19, backgroundColor: "rgba(255,255,255,0.92)", alignItems: "center", justifyContent: "center" },
    floatBadge: { position: "absolute", top: -2, right: -2, minWidth: 17, height: 17, borderRadius: 9, paddingHorizontal: 3, backgroundColor: c.accent, alignItems: "center", justifyContent: "center" },
    floatBadgeText: { color: "#FFFFFF", fontSize: 9.5, fontWeight: "800" },
    galleryDiscount: { position: "absolute", left: 12, bottom: 12, backgroundColor: c.accent, borderRadius: 7, paddingHorizontal: 9, paddingVertical: 4 },
    galleryDiscountText: { color: "#FFFFFF", fontSize: 13, fontWeight: "900" },
    galleryCounter: { position: "absolute", right: 12, bottom: 12, backgroundColor: "rgba(14,14,16,0.72)", borderRadius: 999, paddingHorizontal: 10, paddingVertical: 4 },
    galleryCounterText: { color: "#FFFFFF", fontSize: 12, fontWeight: "700" },
    viewersChip: { position: "absolute", left: 12, top: 56, flexDirection: "row", alignItems: "center", gap: 6, backgroundColor: "rgba(14,14,16,0.72)", borderRadius: 999, paddingHorizontal: 10, paddingVertical: 4 },
    viewersDot: { width: 7, height: 7, borderRadius: 4, backgroundColor: "#22C55E" },
    viewersText: { color: "#FFFFFF", fontSize: 11.5, fontWeight: "700" },
    videoPreview: { position: "absolute", zIndex: 4, top: 58, right: 12, width: 88, height: 126, borderRadius: 14, overflow: "hidden", backgroundColor: "#171717", borderWidth: 1.5, borderColor: "rgba(255,255,255,0.9)" },
    videoPreviewBadge: { position: "absolute", left: 6, top: 6, flexDirection: "row", alignItems: "center", gap: 3, borderRadius: 999, backgroundColor: "rgba(20,20,20,0.72)", paddingHorizontal: 6, paddingVertical: 4 },
    videoPreviewText: { color: "#FFFFFF", fontSize: 8, fontWeight: "900", letterSpacing: 0.5 },
    videoPreviewHint: { position: "absolute", right: 6, bottom: 6, width: 22, height: 22, borderRadius: 11, backgroundColor: "rgba(20,20,20,0.68)", alignItems: "center", justifyContent: "center" },
    thumbRow: { paddingHorizontal: 12, paddingVertical: 10, gap: 8, backgroundColor: c.bg },
    thumb: { width: 58, height: 58, borderRadius: 10, overflow: "hidden", backgroundColor: c.surface, borderWidth: 2, borderColor: "transparent" },
    thumbActive: { borderColor: c.accent },
    thumbVideo: { backgroundColor: "#141414", alignItems: "center", justifyContent: "center" },

    section: { backgroundColor: c.bg, paddingHorizontal: 16, paddingVertical: 16, marginTop: 8, gap: 8 },
    sectionHead: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    sectionTitle: { color: c.text, fontSize: 17, fontWeight: "800", letterSpacing: -0.3 },
    linkText: { color: c.accent, fontSize: 13, fontWeight: "700" },
    body: { color: c.muted, fontSize: 13.5, lineHeight: 20 },

    priceLine: { flexDirection: "row", alignItems: "baseline", gap: 8, flexWrap: "wrap" },
    price: { color: c.text, fontSize: 26, fontWeight: "900", letterSpacing: -0.6 },
    oldPrice: { color: c.muted, fontSize: 14, textDecorationLine: "line-through" },
    title: { color: c.text, fontSize: 17, lineHeight: 23, fontWeight: "700" },
    metaLine: { flexDirection: "row", alignItems: "center", gap: 4, flexWrap: "wrap" },
    metaStrong: { color: c.text, fontSize: 13, fontWeight: "800" },
    metaMuted: { color: c.muted, fontSize: 13 },
    metaStock: { color: "#15803D", fontSize: 13, fontWeight: "700" },
    metaStockLow: { color: "#B45309" },
    metaStockOut: { color: "#B91C1C" },

    flashStrip: { marginTop: 6, flexDirection: "row", alignItems: "center", gap: 6, borderRadius: 12, backgroundColor: "rgba(200,68,26,0.10)", paddingHorizontal: 12, paddingVertical: 10 },
    flashStripText: { color: c.text, fontSize: 13, fontWeight: "700" },
    flashBox: { backgroundColor: c.accent, borderRadius: 6, paddingHorizontal: 6, paddingVertical: 3 },
    flashBoxText: { color: "#FFFFFF", fontSize: 12, fontWeight: "900", fontVariant: ["tabular-nums"] },

    perkCard: { marginTop: 6, borderRadius: 14, borderWidth: 1, borderColor: c.border, overflow: "hidden" },
    couponRow: { flexDirection: "row", alignItems: "center", gap: 12, padding: 12 },
    couponStub: { minWidth: 72, borderRadius: 10, backgroundColor: c.accent, paddingHorizontal: 8, paddingVertical: 8, alignItems: "center" },
    couponStubValue: { color: "#FFFFFF", fontSize: 15, fontWeight: "900" },
    couponStubLabel: { color: "rgba(255,255,255,0.85)", fontSize: 9, fontWeight: "800", letterSpacing: 1 },
    couponTag: { color: c.accent, fontSize: 11.5, fontWeight: "800", textTransform: "uppercase", letterSpacing: 0.4 },
    couponDesc: { color: c.text, fontSize: 12.5, lineHeight: 17 },
    couponRule: { color: c.muted, fontSize: 11.5 },
    couponCode: { borderWidth: 1.5, borderStyle: "dashed", borderColor: c.accent, borderRadius: 8, paddingHorizontal: 8, paddingVertical: 5 },
    couponCodeText: { color: c.accent, fontSize: 12, fontWeight: "900", letterSpacing: 0.6 },
    couponAuto: { backgroundColor: c.surface, borderRadius: 8, paddingHorizontal: 8, paddingVertical: 5 },
    couponAutoText: { color: c.text, fontSize: 11.5, fontWeight: "800" },
    loyaltyRow: { flexDirection: "row", alignItems: "center", gap: 10, padding: 12 },
    loyaltyRowDivider: { borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: c.border },
    loyaltyText: { color: c.text, fontSize: 12.5, lineHeight: 17 },

    optionLabel: { color: c.text, fontSize: 14, fontWeight: "800", marginTop: 4 },
    optionLabelInline: { color: c.text, fontSize: 14, fontWeight: "800" },
    optionValue: { color: c.muted, fontWeight: "500" },
    swatchRow: { flexDirection: "row", flexWrap: "wrap", gap: 8, marginBottom: 4 },
    swatchRing: { width: 34, height: 34, borderRadius: 17, borderWidth: 1.5, borderColor: "transparent", alignItems: "center", justifyContent: "center" },
    swatchRingActive: { borderColor: c.accent },
    swatch: { width: 26, height: 26, borderRadius: 13, borderWidth: 1, borderColor: c.border },
    sizeRow: { flexDirection: "row", flexWrap: "wrap", gap: 7, marginBottom: 4 },
    sizeChip: { minWidth: 38, height: 32, borderRadius: 9, borderWidth: 1.25, borderColor: c.border, paddingHorizontal: 9, alignItems: "center", justifyContent: "center" },
    sizeChipActive: { borderColor: c.accent, backgroundColor: "rgba(200,68,26,0.08)" },
    sizeChipText: { color: c.text, fontSize: 12, fontWeight: "700" },
    sizeChipTextActive: { color: c.accent },
    wholesale: { flexDirection: "row", alignItems: "center", gap: 10, borderRadius: 12, borderWidth: 1, borderColor: c.border, padding: 12 },
    wholesaleActive: { backgroundColor: c.ink, borderColor: c.ink },
    wholesaleTitle: { color: c.text, fontSize: 13.5, fontWeight: "800" },
    wholesaleText: { color: c.muted, fontSize: 12 },
    qtyLine: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", marginTop: 4 },
    stepper: { flexDirection: "row", alignItems: "center", borderRadius: 10, borderWidth: 1, borderColor: c.border },
    stepBtn: { width: 32, height: 30, alignItems: "center", justifyContent: "center" },
    stepValue: { minWidth: 28, textAlign: "center", color: c.text, fontSize: 13, fontWeight: "800" },

    infoRow: { flexDirection: "row", alignItems: "flex-start", gap: 12, paddingVertical: 6 },
    infoIcon: { width: 36, height: 36, borderRadius: 10, backgroundColor: c.surface, alignItems: "center", justifyContent: "center" },
    infoTitle: { color: c.text, fontSize: 13.5, fontWeight: "700" },
    infoText: { color: c.muted, fontSize: 12.5, lineHeight: 17, marginTop: 1 },

    shopCard: { borderRadius: 14, borderWidth: 1, borderColor: c.border, padding: 12, gap: 12 },
    shopHead: { flexDirection: "row", alignItems: "center", gap: 12 },
    shopLogo: { width: 52, height: 52, borderRadius: 14, backgroundColor: c.ink, overflow: "hidden", alignItems: "center", justifyContent: "center" },
    shopLogoText: { color: c.onInk, fontSize: 15, fontWeight: "900" },
    shopName: { color: c.text, fontSize: 15.5, fontWeight: "800", flexShrink: 1 },
    shopMeta: { color: c.muted, fontSize: 12 },
    shopActions: { flexDirection: "row", gap: 8 },
    shopBtn: { flex: 1, height: 40, borderRadius: 10, alignItems: "center", justifyContent: "center" },
    shopBtnOutline: { borderWidth: 1.5, borderColor: c.accent },
    shopBtnOutlineText: { color: c.accent, fontSize: 13, fontWeight: "800" },
    shopBtnSoft: { backgroundColor: c.surface },
    shopBtnSoftText: { color: c.text, fontSize: 13, fontWeight: "800" },
    followBtn: { width: 40, height: 40, borderRadius: 10, borderWidth: 1, borderColor: c.border, alignItems: "center", justifyContent: "center" },
    followBtnOn: { backgroundColor: c.ink, borderColor: c.ink },

    payRow: { flexDirection: "row", alignItems: "center", gap: 12, borderRadius: 12, borderWidth: 1, borderColor: c.border, padding: 10 },
    affiliate: { flexDirection: "row", alignItems: "center", gap: 10, borderRadius: 12, backgroundColor: "rgba(200,68,26,0.08)", padding: 12 },
    affiliateText: { flex: 1, color: c.text, fontSize: 13, fontWeight: "700" },

    bulletRow: { flexDirection: "row", alignItems: "flex-start", gap: 8 },
    bulletDot: { width: 5, height: 5, borderRadius: 3, backgroundColor: c.accent, marginTop: 7 },
    bulletText: { flex: 1, color: c.text, fontSize: 13, lineHeight: 19 },

    specTable: { borderRadius: 12, borderWidth: 1, borderColor: c.border, overflow: "hidden" },
    specRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", paddingHorizontal: 12, paddingVertical: 11, gap: 12 },
    specRowDivider: { borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: c.border },
    specLabel: { color: c.muted, fontSize: 13 },
    specValue: { color: c.text, fontSize: 13, fontWeight: "700", flexShrink: 1, textAlign: "right" },

    scoreCard: { flexDirection: "row", alignItems: "center", gap: 16, borderRadius: 14, borderWidth: 1, borderColor: c.border, padding: 14 },
    scoreLeft: { alignItems: "center", gap: 3, minWidth: 74 },
    scoreValue: { color: c.text, fontSize: 32, fontWeight: "900", letterSpacing: -0.8 },
    scoreCount: { color: c.muted, fontSize: 11.5 },
    barRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    barLabel: { width: 10, color: c.muted, fontSize: 11.5, textAlign: "right" },
    barTrack: { flex: 1, height: 6, borderRadius: 3, backgroundColor: c.surfaceStrong, overflow: "hidden" },
    barFill: { height: 6, borderRadius: 3, backgroundColor: "#F5A623" },
    review: { gap: 8, paddingTop: 12, borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: c.border, marginTop: 4 },
    reviewHead: { flexDirection: "row", alignItems: "center", gap: 10 },
    reviewAvatar: { width: 34, height: 34, borderRadius: 17, backgroundColor: c.surface, overflow: "hidden", alignItems: "center", justifyContent: "center" },
    reviewAvatarText: { color: c.text, fontSize: 13, fontWeight: "800" },
    reviewName: { color: c.text, fontSize: 13.5, fontWeight: "700" },
    reviewDate: { color: c.muted, fontSize: 11.5 },
    reviewRating: { flexDirection: "row", alignItems: "center", gap: 3 },
    reviewRatingText: { color: c.text, fontSize: 12.5, fontWeight: "800" },
    reviewPhotos: { flexDirection: "row", gap: 8 },
    reviewPhoto: { width: 64, height: 64, borderRadius: 10, overflow: "hidden", backgroundColor: c.surface },

    relatedRow: { paddingHorizontal: 16, gap: 12, paddingTop: 4 },
    relatedCard: { width: 132, gap: 4 },
    relatedImg: { width: 132, height: 132, borderRadius: 12, overflow: "hidden", backgroundColor: c.surface },
    relatedTitle: { color: c.text, fontSize: 12.5 },
    relatedPrice: { color: c.text, fontSize: 14, fontWeight: "800" },

    bottomBar: {
      position: "absolute",
      left: 0,
      right: 0,
      bottom: 0,
      flexDirection: "row",
      alignItems: "center",
      gap: 8,
      paddingHorizontal: 12,
      paddingTop: 10,
      paddingBottom: 12,
      backgroundColor: c.bg,
      borderTopWidth: StyleSheet.hairlineWidth,
      borderTopColor: c.border,
    },
    bottomIcon: { width: 54, alignItems: "center", gap: 2 },
    bottomIconText: { color: c.muted, fontSize: 10.5, fontWeight: "600" },
    bottomBtn: { flex: 1, height: 46, borderRadius: 12, alignItems: "center", justifyContent: "center", paddingHorizontal: 6 },
    bottomBtnOutline: { borderWidth: 1.5, borderColor: c.accent },
    bottomBtnOutlineText: { color: c.accent, fontSize: 13.5, fontWeight: "800" },
    bottomBtnFill: { backgroundColor: c.accent },
    bottomBtnFillText: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
  });
}

const viewerStyles = StyleSheet.create({
  overlay: {
    flex: 1,
    backgroundColor: "rgba(0,0,0,0.96)",
    justifyContent: "center",
  },
  page: {
    flex: 1,
    alignItems: "center",
    justifyContent: "center",
  },
  media: {
    width: "100%",
    height: "100%",
  },
  closeBtn: {
    position: "absolute",
    top: 36,
    right: 18,
    width: 36,
    height: 36,
    borderRadius: 18,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(255,255,255,0.18)",
    zIndex: 10,
  },
  dotsRow: {
    position: "absolute",
    bottom: 40,
    alignSelf: "center",
    flexDirection: "row",
    gap: 6,
  },
  dot: {
    width: 6,
    height: 6,
    borderRadius: 3,
    backgroundColor: "rgba(255,255,255,0.4)",
  },
  dotActive: {
    backgroundColor: "#FFFFFF",
    width: 18,
  },
  counter: {
    position: "absolute",
    top: 44,
    alignSelf: "center",
    paddingHorizontal: 12,
    paddingVertical: 4,
    borderRadius: 12,
    backgroundColor: "rgba(0,0,0,0.55)",
  },
  counterText: {
    color: "#FFFFFF",
    fontSize: 12,
    fontWeight: "400",
  },
});

function DetailMarquee({ text, style, textStyle }: { text: string; style: any; textStyle: any }) {
  const x = useRef(new Animated.Value(0)).current;
  const [contentWidth, setContentWidth] = useState(0);
  const gap = 32;
  useEffect(() => {
    if (!contentWidth) return;
    x.setValue(0);
    const loop = Animated.loop(
      Animated.timing(x, { toValue: -(contentWidth + gap), duration: (contentWidth + gap) * 30, easing: Easing.linear, useNativeDriver: true })
    );
    loop.start();
    return () => loop.stop();
  }, [contentWidth, x]);
  const item = (measure: boolean) => (
    <View
      style={{ flexDirection: "row", alignItems: "center", gap: 6, flexShrink: 0 }}
      onLayout={measure ? (e) => setContentWidth(Math.round(e.nativeEvent.layout.width)) : undefined}
    >
      <Ionicons name="layers" size={13} color="#FFFFFF" />
      <Text style={[textStyle, { flexShrink: 0 }]} numberOfLines={1}>{text}</Text>
    </View>
  );
  return (
    <View style={[{ overflow: "hidden" }, style]}>
      <Animated.View style={{ flexDirection: "row", alignItems: "center", width: 2000, gap, transform: [{ translateX: x }] }}>
        {item(true)}
        {item(false)}
      </Animated.View>
    </View>
  );
}

function makeDetailStyles(isDark: boolean) {
  const c = detailPalette(isDark);
  const accentSoft = isDark ? "rgba(200,68,26,0.16)" : "#FBEEE8";
  return StyleSheet.create({
    card: { backgroundColor: c.bg, marginTop: 8, paddingHorizontal: 16, paddingVertical: 16, gap: 10 },
    cardHead: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", gap: 10 },
    cardTitle: { color: c.text, fontSize: 17, fontWeight: "800", letterSpacing: -0.3 },
    divider: { borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: c.border },
    body: { color: c.muted, fontSize: 14, lineHeight: 21 },
    link: { color: c.accent, fontSize: 13.5, fontWeight: "700" },
    linkMuted: { color: c.muted, fontSize: 13.5, fontWeight: "600" },
    moreRow: { flexDirection: "row", alignItems: "center", gap: 3, alignSelf: "flex-start" },

    brandRow: { flexDirection: "row", alignItems: "center", gap: 5, alignSelf: "flex-start", maxWidth: "100%" },
    brand: { color: c.accent, fontSize: 14, fontWeight: "800", flexShrink: 1 },
    brandCat: { color: c.muted, fontSize: 13, flexShrink: 1 },
    title: { color: c.text, fontSize: 16.5, lineHeight: 22, fontWeight: "800", letterSpacing: -0.2 },
    ratingRow: { flexDirection: "row", alignItems: "center", gap: 5, flexWrap: "wrap" },
    ratingValue: { color: c.text, fontSize: 13.5, fontWeight: "800" },
    ratingMuted: { color: c.muted, fontSize: 13.5 },
    vSep: { width: 1, height: 14, backgroundColor: c.border, marginHorizontal: 4 },
    priceRow: { flexDirection: "row", alignItems: "center", gap: 10, flexWrap: "wrap", marginTop: 2 },
    negotiate: { flexDirection: "row", alignItems: "center", gap: 10, marginTop: 10, paddingVertical: 10, paddingHorizontal: 12, borderRadius: 12, borderWidth: 1, borderColor: c.border, backgroundColor: c.surface },
    negotiateTitle: { color: c.text, fontSize: 13.5, fontWeight: "800" },
    negotiateSub: { color: c.muted, fontSize: 11.5, lineHeight: 15, marginTop: 1 },
    price: { color: c.accent, fontSize: 23, fontWeight: "900", letterSpacing: -0.6 },
    oldPrice: { color: c.muted, fontSize: 15, textDecorationLine: "line-through" },
    discountChip: { borderRadius: 6, backgroundColor: accentSoft, paddingHorizontal: 8, paddingVertical: 3 },
    discountChipText: { color: c.accent, fontSize: 13.5, fontWeight: "900" },
    stockRow: { flexDirection: "row", alignItems: "center", gap: 6, flexWrap: "wrap" },
    stockText: { color: "#15803D", fontSize: 14, fontWeight: "700" },

    flashStrip: { flexDirection: "row", alignItems: "center", gap: 6, borderRadius: 12, backgroundColor: c.accent, paddingHorizontal: 12, paddingVertical: 10, marginTop: 2 },
    flashStripText: { color: "#FFFFFF", fontSize: 13.5, fontWeight: "800" },
    flashBox: { backgroundColor: "#FFFFFF", borderRadius: 6, paddingHorizontal: 6, paddingVertical: 3 },
    flashBoxText: { color: c.accent, fontSize: 12.5, fontWeight: "900", fontVariant: ["tabular-nums"] },

    perkCard: { borderRadius: 12, backgroundColor: accentSoft, paddingHorizontal: 10, paddingVertical: 2 },
    couponRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 8 },
    couponStub: { minWidth: 54, borderRadius: 8, backgroundColor: c.accent, paddingHorizontal: 6, paddingVertical: 5, alignItems: "center" },
    couponStubValue: { color: "#FFFFFF", fontSize: 13, fontWeight: "900" },
    couponStubLabel: { color: "rgba(255,255,255,0.85)", fontSize: 8, fontWeight: "800", letterSpacing: 0.8 },
    couponTag: { color: c.accent, fontSize: 10.5, fontWeight: "800", textTransform: "uppercase", letterSpacing: 0.4 },
    couponDesc: { color: c.text, fontSize: 12, lineHeight: 16 },
    couponRule: { color: c.muted, fontSize: 11 },
    couponCode: { borderWidth: 1, borderStyle: "dashed", borderColor: c.accent, borderRadius: 6, paddingHorizontal: 6, paddingVertical: 3, backgroundColor: c.bg },
    couponCodeText: { color: c.accent, fontSize: 11, fontWeight: "900", letterSpacing: 0.5 },
    couponAuto: { backgroundColor: c.bg, borderRadius: 6, paddingHorizontal: 6, paddingVertical: 3 },
    couponAutoText: { color: c.text, fontSize: 10.5, fontWeight: "800" },
    loyaltyRow: { flexDirection: "row", alignItems: "center", gap: 8, paddingVertical: 8 },
    loyaltyText: { color: c.text, fontSize: 12, lineHeight: 16 },

    optionTitle: { color: c.text, fontSize: 14, fontWeight: "800" },
    optionValue: { color: c.muted, fontWeight: "500" },
    sizeRow: { flexDirection: "row", flexWrap: "wrap", gap: 8 },
    sizeChip: { minWidth: 40, height: 34, borderRadius: 8, borderWidth: 1, borderColor: c.border, backgroundColor: c.bg, paddingHorizontal: 11, alignItems: "center", justifyContent: "center" },
    sizeChipActive: { backgroundColor: c.ink, borderColor: c.ink },
    sizeChipText: { color: c.text, fontSize: 12.5, fontWeight: "700" },
    sizeChipTextActive: { color: c.onInk },
    swatchRow: { flexDirection: "row", flexWrap: "wrap", gap: 8 },
    swatchRing: { width: 34, height: 34, borderRadius: 17, borderWidth: 2, borderColor: "transparent", alignItems: "center", justifyContent: "center" },
    swatchRingActive: { borderColor: c.accent },
    colorPhotoRing: { width: 52, height: 52, borderRadius: 12, borderWidth: 2, borderColor: "transparent", padding: 2 },
    colorPhotoRingActive: { borderColor: c.accent },
    colorPhoto: { width: "100%", height: "100%", borderRadius: 9 },
    colorPhotoName: { color: c.muted, fontSize: 10.5, fontWeight: "600", maxWidth: 56 },
    colorPhotoNameActive: { color: c.text, fontWeight: "800" },
    swatch: { width: 26, height: 26, borderRadius: 13, borderWidth: 1, borderColor: c.border },
    wholesaleTicker: { height: 28, borderRadius: 8, backgroundColor: "#0F766E", justifyContent: "center", paddingHorizontal: 8 },
    wholesaleTickerText: { color: "#FFFFFF", fontSize: 12.5, fontWeight: "800" },
    wholesale: { flexDirection: "row", alignItems: "center", gap: 10, borderRadius: 10, backgroundColor: accentSoft, paddingHorizontal: 10, paddingVertical: 9 },
    wholesaleActive: { backgroundColor: c.accent },
    wholesaleTitle: { color: c.text, fontSize: 13, fontWeight: "800" },
    wholesaleText: { color: c.muted, fontSize: 11.5 },

    shipHead: { flexDirection: "row", alignItems: "center", gap: 8 },
    locationPill: { flexDirection: "row", alignItems: "center", gap: 4, backgroundColor: c.surface, borderRadius: 8, paddingHorizontal: 9, paddingVertical: 5, flexShrink: 1 },
    locationText: { color: c.text, fontSize: 13, fontWeight: "700", flexShrink: 1 },
    shipRow: { flexDirection: "row", alignItems: "flex-start", gap: 12, paddingTop: 10 },
    shipTitle: { color: c.text, fontSize: 14.5, fontWeight: "700" },
    shipText: { color: c.muted, fontSize: 13, lineHeight: 18, marginTop: 1 },
    estimateTag: { color: c.muted, fontSize: 11, fontWeight: "700", backgroundColor: c.surface, borderRadius: 6, paddingHorizontal: 6, paddingVertical: 2, overflow: "hidden" },
    payChips: { flexDirection: "row", flexWrap: "wrap", gap: 6 },
    payChip: { borderRadius: 6, borderWidth: 1, borderColor: c.border, paddingHorizontal: 8, paddingVertical: 4 },
    payChipText: { color: c.text, fontSize: 12, fontWeight: "700" },
    affiliate: { flexDirection: "row", alignItems: "center", gap: 10, borderRadius: 12, backgroundColor: accentSoft, padding: 12, marginTop: 4 },
    affiliateText: { flex: 1, color: c.text, fontSize: 13.5, fontWeight: "700" },

    stickyBar: { position: "absolute", top: 0, left: 0, right: 0, zIndex: 20, flexDirection: "row", alignItems: "flex-end", backgroundColor: c.bg, paddingHorizontal: 6, borderBottomWidth: StyleSheet.hairlineWidth, borderBottomColor: c.border, shadowColor: "#000", shadowOpacity: 0.06, shadowRadius: 6, shadowOffset: { width: 0, height: 2 }, elevation: 4 },
    stickyBack: { width: 36, height: 48, alignItems: "center", justifyContent: "center" },
    tab: { flex: 1, alignItems: "center", justifyContent: "flex-end", height: "100%", paddingTop: 8 },
    tabText: { color: c.muted, fontSize: 12.5, fontWeight: "600" },
    tabTextActive: { color: c.accent, fontWeight: "800" },
    tabBar: { height: 3, width: "70%", borderRadius: 2, backgroundColor: "transparent", marginTop: 8 },
    tabBarActive: { backgroundColor: c.accent },

    bulletRow: { flexDirection: "row", alignItems: "flex-start", gap: 8 },
    bulletDot: { width: 5, height: 5, borderRadius: 3, backgroundColor: c.accent, marginTop: 8 },
    bulletText: { flex: 1, color: c.text, fontSize: 13.5, lineHeight: 20 },

    specTable: { borderRadius: 12, borderWidth: 1, borderColor: c.border, overflow: "hidden" },
    specRow: { flexDirection: "row", alignItems: "flex-start", paddingHorizontal: 12, paddingVertical: 11, gap: 12 },
    specRowAlt: { backgroundColor: c.surface },
    specLabel: { width: "40%", color: c.muted, fontSize: 13.5 },
    specValue: { flex: 1, color: c.text, fontSize: 13.5, fontWeight: "600" },

    sellerRow: { flexDirection: "row", alignItems: "center", gap: 12 },
    sellerLogo: { width: 60, height: 60, borderRadius: 30, backgroundColor: c.ink, overflow: "hidden", alignItems: "center", justifyContent: "center" },
    sellerLogoText: { color: c.onInk, fontSize: 16, fontWeight: "900" },
    sellerName: { color: c.text, fontSize: 16.5, fontWeight: "800", flexShrink: 1 },
    sellerMeta: { color: c.muted, fontSize: 13 },
    sellerVisit: { borderRadius: 10, borderWidth: 1.5, borderColor: c.accent, paddingHorizontal: 12, paddingVertical: 8 },
    sellerVisitText: { color: c.accent, fontSize: 13, fontWeight: "800" },
    sellerActions: { flexDirection: "row", gap: 10 },
    sellerBtn: { flex: 1, height: 42, borderRadius: 10, flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 6 },
    sellerBtnSoft: { backgroundColor: c.surface },
    sellerBtnSoftText: { color: c.text, fontSize: 13.5, fontWeight: "800" },
    sellerBtnOn: { backgroundColor: c.ink },
    sellerBtnOnText: { color: c.onInk, fontSize: 13.5, fontWeight: "800" },

    ticket: { flexDirection: "row", alignItems: "stretch", borderRadius: 14, backgroundColor: accentSoft, overflow: "hidden", marginTop: 2 },
    ticketLeft: { width: 78, backgroundColor: c.accent, alignItems: "center", justifyContent: "center", paddingHorizontal: 6, paddingVertical: 10 },
    ticketValue: { color: "#FFFFFF", fontSize: 16, fontWeight: "900", letterSpacing: -0.3 },
    ticketLabel: { color: "rgba(255,255,255,0.85)", fontSize: 9, fontWeight: "800", letterSpacing: 1.4, marginTop: 2 },
    ticketCut: { width: 12, alignItems: "center", justifyContent: "center" },
    ticketNotch: { position: "absolute", width: 14, height: 14, borderRadius: 7, backgroundColor: c.bg },
    ticketDash: { width: 0, height: "70%", borderLeftWidth: 1.5, borderStyle: "dashed", borderColor: "rgba(200,68,26,0.45)" },
    ticketBody: { flex: 1, paddingVertical: 10, paddingRight: 12, gap: 3 },
    ticketTagRow: { flexDirection: "row", alignItems: "center", gap: 4 },
    ticketTag: { color: c.accent, fontSize: 10.5, fontWeight: "800", textTransform: "uppercase", letterSpacing: 0.5, flexShrink: 1 },
    ticketDesc: { color: c.text, fontSize: 12.5, lineHeight: 17, fontWeight: "600" },
    ticketFoot: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", gap: 8, marginTop: 2 },
    ticketMeta: { color: c.muted, fontSize: 11, flexShrink: 1 },
    ticketCode: { borderWidth: 1, borderStyle: "dashed", borderColor: c.accent, borderRadius: 6, paddingHorizontal: 7, paddingVertical: 3, backgroundColor: c.bg },
    ticketCodeText: { color: c.accent, fontSize: 11.5, fontWeight: "900", letterSpacing: 0.8 },
    ticketAuto: { flexDirection: "row", alignItems: "center", gap: 3, backgroundColor: c.accent, borderRadius: 6, paddingHorizontal: 7, paddingVertical: 3 },
    ticketAutoText: { color: "#FFFFFF", fontSize: 10.5, fontWeight: "800" },
    loyaltyCard: { flexDirection: "row", alignItems: "center", gap: 10, borderRadius: 14, backgroundColor: isDark ? "#2A2310" : "#FFF7E6", paddingHorizontal: 12, paddingVertical: 10 },
    loyaltyIcon: { width: 30, height: 30, borderRadius: 15, backgroundColor: "#D97706", alignItems: "center", justifyContent: "center" },
    loyaltyTitle: { color: isDark ? "#FCD34D" : "#92400E", fontSize: 12, fontWeight: "800" },
    loyaltyBtn: { borderRadius: 8, backgroundColor: "#D97706", paddingHorizontal: 10, paddingVertical: 6 },
    loyaltyBtnText: { color: "#FFFFFF", fontSize: 11.5, fontWeight: "800" },

    activityBar: { flexDirection: "row", alignItems: "center", gap: 10, borderRadius: 10, backgroundColor: c.surface, paddingHorizontal: 12, height: 36, overflow: "hidden" },
    liveDotWrap: { width: 10, height: 10, alignItems: "center", justifyContent: "center" },
    livePulse: { position: "absolute", width: 10, height: 10, borderRadius: 5, backgroundColor: "#16A34A" },
    liveDot: { width: 8, height: 8, borderRadius: 4, backgroundColor: "#16A34A" },
    activityText: { flex: 1, color: c.text, fontSize: 12.5, fontWeight: "600" },

    shopCard: { borderRadius: 16, borderWidth: 1, borderColor: c.border, overflow: "hidden", backgroundColor: c.bg },
    shopBanner: { height: 72, backgroundColor: isDark ? "#26262A" : "#F3E9E3" },
    shopBannerShade: { ...StyleSheet.absoluteFillObject, backgroundColor: "rgba(0,0,0,0.12)" },
    shopBody: { paddingHorizontal: 14, paddingBottom: 14, gap: 12 },
    shopTopRow: { flexDirection: "row", alignItems: "flex-start", gap: 12, marginTop: -30 },
    shopLogo: { width: 64, height: 64, borderRadius: 18, backgroundColor: c.ink, borderWidth: 3, borderColor: c.bg, overflow: "hidden", alignItems: "center", justifyContent: "center" },
    shopLogoText: { color: c.onInk, fontSize: 17, fontWeight: "900" },
    shopName: { color: c.text, fontSize: 16.5, fontWeight: "800", flexShrink: 1 },
    shopMeta: { color: c.muted, fontSize: 12.5 },
    shopStats: { flexDirection: "row", alignItems: "center", borderRadius: 12, backgroundColor: c.surface, paddingVertical: 10 },
    shopStat: { flex: 1, alignItems: "center", gap: 2 },
    shopStatValue: { color: c.text, fontSize: 15, fontWeight: "900" },
    shopStatLabel: { color: c.muted, fontSize: 11.5 },
    shopStatSep: { width: 1, height: 26, backgroundColor: c.border },
    shopActions: { flexDirection: "row", gap: 8 },
    shopBtn: { height: 40, borderRadius: 10, flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 6, paddingHorizontal: 12 },
    shopBtnPrimary: { flex: 1, backgroundColor: c.ink },
    shopBtnPrimaryText: { color: c.onInk, fontSize: 13, fontWeight: "800" },
    shopBtnIcon: { width: 40, height: 40, borderRadius: 10, backgroundColor: c.surface, alignItems: "center", justifyContent: "center" },
    shopBtnFollow: { borderWidth: 1.5, borderColor: c.accent },
    shopBtnFollowText: { color: c.accent, fontSize: 13, fontWeight: "800" },
    shopBtnFollowing: { backgroundColor: c.surface },
    shopBtnFollowingText: { color: c.text, fontSize: 13, fontWeight: "800" },
    shopRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    shopRowMain: { flex: 1, flexDirection: "row", alignItems: "center", gap: 10, minWidth: 0 },
    shopMini: { width: 38, height: 38, borderRadius: 19, backgroundColor: c.ink, overflow: "hidden", alignItems: "center", justifyContent: "center" },
    shopMiniText: { color: c.onInk, fontSize: 12, fontWeight: "900" },
    shopRowName: { color: c.text, fontSize: 14, fontWeight: "800", flexShrink: 1 },
    shopRowMeta: { color: c.muted, fontSize: 11.5 },
    shopRowIcon: { width: 32, height: 32, borderRadius: 16, backgroundColor: c.surface, alignItems: "center", justifyContent: "center" },
    shopRowFollow: { height: 30, paddingHorizontal: 14, borderRadius: 15, borderWidth: 1, borderColor: c.ink, alignItems: "center", justifyContent: "center" },
    shopRowFollowOn: { borderColor: c.border, backgroundColor: c.surface },
    shopRowFollowText: { color: c.text, fontSize: 12.5, fontWeight: "800" },
    shopRowFollowTextOn: { color: c.muted },

    reviewSummary: { flexDirection: "row", alignItems: "center", gap: 16, borderRadius: 14, backgroundColor: c.surface, padding: 14 },
    reviewScoreBox: { alignItems: "center", gap: 3, minWidth: 78 },
    reviewScore: { color: c.text, fontSize: 36, fontWeight: "900", letterSpacing: -1 },
    reviewScoreSub: { color: c.muted, fontSize: 11.5 },
    reviewEmpty: { flexDirection: "row", alignItems: "center", gap: 12, borderRadius: 14, backgroundColor: c.surface, padding: 14 },
    reviewEmptyIcon: { width: 44, height: 44, borderRadius: 22, backgroundColor: accentSoft, alignItems: "center", justifyContent: "center" },
    reviewEmptyTitle: { color: c.text, fontSize: 14, fontWeight: "800" },
    reviewEmptyText: { color: c.muted, fontSize: 12.5, lineHeight: 17 },
    subTitle: { color: c.text, fontSize: 13.5, fontWeight: "800" },
    reviewPhotoLg: { width: 84, height: 84, borderRadius: 12, overflow: "hidden", backgroundColor: c.surface },
    reviewCard: { gap: 8, paddingTop: 12, borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: c.border },
    reviewAvatar: { width: 36, height: 36, borderRadius: 18, overflow: "hidden", alignItems: "center", justifyContent: "center" },
    reviewAvatarText: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
    reviewText: { color: c.text, fontSize: 13.5, lineHeight: 20 },
    reviewsMoreBtn: { flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 6, height: 42, borderRadius: 10, borderWidth: 1, borderColor: c.border, marginTop: 4 },
    reviewsMoreText: { color: c.text, fontSize: 13.5, fontWeight: "800" },

    similarGrid: { flexDirection: "row", flexWrap: "wrap", columnGap: 12, rowGap: 16 },
    similarCard: { gap: 5 },
    similarImg: { width: "100%", borderRadius: 14, overflow: "hidden", backgroundColor: c.surface },
    similarDiscount: { position: "absolute", top: 8, left: 8, backgroundColor: c.accent, borderRadius: 6, paddingHorizontal: 7, paddingVertical: 3 },
    similarDiscountText: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
    similarPrice: { color: c.text, fontSize: 15, fontWeight: "900" },
    similarOld: { color: c.muted, fontSize: 12, textDecorationLine: "line-through" },
    perkHead: { flexDirection: "row", alignItems: "center", gap: 8 },
    perkHeadIcon: { width: 26, height: 26, borderRadius: 8, backgroundColor: c.accent, alignItems: "center", justifyContent: "center" },
    couponBox: { flexDirection: "row", alignItems: "stretch", borderRadius: 14, borderWidth: 1, borderColor: "rgba(200,68,26,0.30)", backgroundColor: accentSoft, overflow: "hidden" },
    couponValueBox: { width: 86, backgroundColor: c.accent, alignItems: "center", justifyContent: "center", paddingHorizontal: 6, paddingVertical: 12, gap: 3 },
    couponValueText: { color: "#FFFFFF", fontSize: 16, lineHeight: 19, fontWeight: "900", textAlign: "center" },
    couponValueLabel: { color: "rgba(255,255,255,0.85)", fontSize: 9, fontWeight: "800", letterSpacing: 1.4 },
    couponSep: { width: 1, marginVertical: 10, backgroundColor: "rgba(200,68,26,0.25)" },
    couponInfo: { flex: 1, minWidth: 0, paddingHorizontal: 12, paddingVertical: 10, gap: 4 },
    couponTagRow: { flexDirection: "row", alignItems: "center", gap: 5 },
    couponTagText: { color: c.accent, fontSize: 11, fontWeight: "800", textTransform: "uppercase", letterSpacing: 0.4, flexShrink: 1 },
    couponInfoDesc: { color: c.text, fontSize: 13, lineHeight: 18, fontWeight: "600" },
    couponInfoMeta: { color: c.muted, fontSize: 11.5 },
    couponCodeRow: { flexDirection: "row", alignItems: "center", gap: 6, marginTop: 2, flexWrap: "wrap" },
    couponCodeLabel: { color: c.muted, fontSize: 11.5, fontWeight: "600" },
    couponCodePill: { borderRadius: 6, borderWidth: 1, borderColor: c.accent, backgroundColor: c.bg, paddingHorizontal: 8, paddingVertical: 3 },
    couponCodePillText: { color: c.accent, fontSize: 12, fontWeight: "900", letterSpacing: 0.8 },
    couponAutoPill: { flexDirection: "row", alignItems: "center", gap: 4, borderRadius: 6, backgroundColor: c.accent, paddingHorizontal: 8, paddingVertical: 4 },
    couponAutoPillText: { color: "#FFFFFF", fontSize: 11, fontWeight: "800" },
    loyaltyBox: { flexDirection: "row", alignItems: "center", gap: 10, borderRadius: 14, backgroundColor: isDark ? "#2A2310" : "#FFF7E6", paddingHorizontal: 12, paddingVertical: 11 },
    loyaltyLine: { color: c.text, fontSize: 12.5, lineHeight: 17 },
    scoreBig: { color: c.text, fontSize: 30, fontWeight: "900", letterSpacing: -0.8 },
    barRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    barLabel: { width: 30, color: c.muted, fontSize: 12 },
    barTrack: { flex: 1, height: 6, borderRadius: 3, backgroundColor: c.surfaceStrong, overflow: "hidden" },
    barFill: { height: 6, borderRadius: 3, backgroundColor: "#F5A623" },
    barCount: { width: 24, color: c.muted, fontSize: 12, textAlign: "right" },
    review: { gap: 8, paddingTop: 12 },
    reviewHead: { flexDirection: "row", alignItems: "center", gap: 8 },
    reviewName: { color: c.text, fontSize: 14, fontWeight: "800" },
    reviewDate: { color: c.muted, fontSize: 12 },
    reviewPhotos: { flexDirection: "row", gap: 8 },
    reviewPhoto: { width: 68, height: 68, borderRadius: 10, overflow: "hidden", backgroundColor: c.surface },

    relatedRow: { paddingHorizontal: 16, gap: 12 },
    relatedCard: { width: 140, gap: 5 },
    relatedImg: { width: 140, height: 140, borderRadius: 14, overflow: "hidden", backgroundColor: c.surface },
    relatedFav: { position: "absolute", top: 8, right: 8, width: 30, height: 30, borderRadius: 15, backgroundColor: "rgba(255,255,255,0.94)", alignItems: "center", justifyContent: "center" },
    relatedTitle: { color: c.text, fontSize: 13, lineHeight: 17 },
    relatedPrice: { color: c.text, fontSize: 15, fontWeight: "900" },

    bottomBar: {
      position: "absolute",
      left: 0,
      right: 0,
      bottom: 0,
      flexDirection: "row",
      alignItems: "center",
      gap: 10,
      paddingHorizontal: 14,
      paddingTop: 10,
      backgroundColor: c.bg,
      borderTopWidth: StyleSheet.hairlineWidth,
      borderTopColor: c.border,
      shadowColor: "#000",
      shadowOpacity: 0.08,
      shadowRadius: 12,
      shadowOffset: { width: 0, height: -3 },
      elevation: 10,
    },
    qtyBox: { flexDirection: "row", alignItems: "center", height: 42, borderRadius: 12, borderWidth: 1, borderColor: c.border, paddingHorizontal: 2 },
    qtyBtn: { width: 30, height: 40, alignItems: "center", justifyContent: "center" },
    qtyValue: { minWidth: 22, textAlign: "center", color: c.text, fontSize: 14.5, fontWeight: "800" },
    cartBtn: { width: 40, height: 40, borderRadius: 12, borderWidth: 1.5, borderColor: c.accent, alignItems: "center", justifyContent: "center" },
    buyBtn: { flex: 1, height: 40, borderRadius: 12, backgroundColor: c.accent, flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 8, paddingHorizontal: 10 },
    buyBadge: { color: c.accent, backgroundColor: "#FFFFFF", fontSize: 11.5, fontWeight: "900", borderRadius: 6, paddingHorizontal: 6, paddingVertical: 2, overflow: "hidden" },
    buyText: { color: "#FFFFFF", fontSize: 13.5, fontWeight: "900", flexShrink: 1 },
  });
}
