import React, { useEffect, useMemo, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
  Dimensions,
  Image,
  Modal,
  Platform,
  Pressable,
  ScrollView,
  Share,
  StyleSheet,
  Text,
  View,
} from "react-native";
import { Video, ResizeMode } from "expo-av";

import { useTheme } from "../context/ThemeContext";
import type { Product } from "../types/Product";
import { apiGetJson, apiPostForm, apiPostJson } from "../api/http";
import { endpoints } from "../api/endpoints";
import { useAuth } from "../auth/AuthContext";
import { useCart } from "../context/CartContext";
import { useFavorites } from "../context/FavoritesContext";
import { createAffiliateLink } from "../api/affiliateWallet";
import { DisplayCurrency, detectPriceCurrency, formatInCurrency, parseMoneyAmount, toUsdAmount, useCurrency } from "../context/CurrencyContext";

type LiveColor = { id: number; name: string; code?: string };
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
  };
  photos?: string[];
  colors?: LiveColor[];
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

  const [activeImg, setActiveImg] = useState(0);
  const [activeColor, setActiveColor] = useState("clear");
  const [activeSize, setActiveSize] = useState("30ml");
  const [activeTab, setActiveTab] = useState<TabKey>("details");
  const [qty, setQty] = useState(1);
  const [countdown, setCountdown] = useState({ d: 0, h: 0, m: 0, s: 0 });
  const [toast, setToast] = useState<{ kind: "success" | "info" | "error"; text: string } | null>(null);
  const scrollRef = useRef<ScrollView | null>(null);
  const trackedViewRef = useRef<string>("");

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
      const res = await apiGetJson<LiveProductPayload>(path, { timeoutMs: 8000 });
      if (cancelled) return;
      if (res.ok && res.data?.success) setLive(res.data);
      else setLiveError(res.ok ? "Ce produit est indisponible." : res.error || "Le produit n'a pas pu etre charge.");
      setLiveLoading(false);
    })();
    return () => {
      cancelled = true;
    };
  }, [numericProductId]);

  const galleryImages = useMemo<string[]>(() => {
    const fromLive = live?.photos ?? [];
    const featured = live?.product?.featured_photo_url;
    if (featured || fromLive.length > 0) {
      const merged = [featured ?? "", ...fromLive].filter((u) => typeof u === "string" && u.length > 0) as string[];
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
  }, [live?.photos, live?.product?.featured_photo_url, numericProductId, product]);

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
  const liveVideo = (liveProduct?.video_url || liveProduct?.video || undefined) as string | undefined;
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
    if (liveColors.length > 0) setActiveColor(String(liveColors[0].id));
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
  const wholesaleMinQty = Math.max(1, Number(product?.wholesaleMinQty || 0));
  const wholesaleUnitPrice = Number(product?.wholesalePrice || 0);
  const hasWholesale = !!product?.hasWholesale && wholesaleMinQty > 0 && wholesaleUnitPrice > 0;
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
  const outOfStock = liveProduct != null && stockQty <= 0;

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
    const nowFavorite = await favoritesCtx.toggle(numericProductId);
    void trackProductEvent(nowFavorite ? "wishlist_add" : "wishlist_remove", { action: nowFavorite ? "added" : "removed" });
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

  return (
    <View style={styles.root}>
      {/* Top header (mobile-first) */}
      <View style={styles.topBar}>
        <View style={styles.topBarRow1}>
          <Pressable accessibilityRole="button" onPress={onBack} style={styles.iconBtn}>
            <Ionicons name="chevron-back" size={18} color={isDark ? "#FFFFFF" : "#1A1A2E"} />
          </Pressable>
          <View style={{ flex: 1 }} />
          <Pressable accessibilityRole="button" onPress={handleToggleFav} style={styles.topIconBtn}>
            <Ionicons name={fav ? "heart" : "heart-outline"} size={16} color={fav ? "#E4572E" : (isDark ? "#FFFFFF" : "#1A1A2E")} />
          </Pressable>
          <Pressable accessibilityRole="button" onPress={handleOpenCart} style={styles.topIconBtn}>
            <Ionicons name="bag-outline" size={16} color={isDark ? "#FFFFFF" : "#1A1A2E"} />
            <View style={styles.topActionBadge}><Text style={styles.topActionBadgeText}>{displayedCartCount}</Text></View>
          </Pressable>
          <Pressable accessibilityRole="button" onPress={onOpenNotifications} style={styles.topIconBtn}>
            <Ionicons name="notifications-outline" size={16} color={isDark ? "#FFFFFF" : "#1A1A2E"} />
          </Pressable>
        </View>
      </View>

      {toast ? (
        <View style={[
          {
            position: "absolute" as const,
            top: 56,
            left: 12,
            right: 12,
            zIndex: 50,
            borderRadius: 10,
            paddingHorizontal: 12,
            paddingVertical: 10,
            flexDirection: "row" as const,
            alignItems: "center" as const,
            gap: 8,
            backgroundColor: toast.kind === "success" ? "#10B981" : toast.kind === "error" ? "#EF4444" : "#E4572E",
          },
        ]}>
          <Ionicons
            name={toast.kind === "success" ? "checkmark-circle" : toast.kind === "error" ? "alert-circle" : "information-circle"}
            size={16}
            color="#FFFFFF"
          />
          <Text style={{ color: "#FFFFFF", fontSize: 12, fontWeight: "400", flex: 1 }}>{toast.text}</Text>
        </View>
      ) : null}

      <ScrollView
        ref={scrollRef}
        style={{ flex: 1 }}
        contentContainerStyle={styles.scroll}
        showsVerticalScrollIndicator={false}
      >
        {/* Breadcrumb */}
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.breadcrumb}>
          <Text style={styles.crumb}>Accueil</Text>
          <Ionicons name="chevron-forward" size={9} color={styles._muted} />
          <Pressable accessibilityRole="button" onPress={handleOpenBoutique}>
            <Text style={styles.crumb}>{shopInfo?.name ?? liveProduct?.boutique_name ?? "Boutique"}</Text>
          </Pressable>
          <Ionicons name="chevron-forward" size={9} color={styles._muted} />
          <Text style={styles.crumbActive} numberOfLines={1}>{title}</Text>
        </ScrollView>

        {/* Hero grid */}
        <View style={styles.heroGrid}>
          {/* Gallery */}
          <View style={styles.galleryWrap}>
            <View style={styles.thumbsCol}>
              {galleryImages.map((u, i) => (
                <Pressable
                  key={`${u}-${i}`}
                  accessibilityRole="button"
                  onPress={() => setActiveImg(i)}
                  onLongPress={() => openViewer(i)}
                  style={[styles.thumb, i === activeImg && styles.thumbActive]}
                >
                  <Image source={{ uri: u }} style={StyleSheet.absoluteFillObject} />
                </Pressable>
              ))}
              {liveVideo ? (
                <Pressable
                  accessibilityRole="button"
                  onPress={() => openViewer(galleryImages.length)}
                  style={[styles.thumb, styles.thumbVideo]}
                >
                  <Ionicons name="play" size={14} color="#FFFFFF" />
                </Pressable>
              ) : null}
            </View>
            <Pressable
              accessibilityRole="button"
              onPress={() => { if (galleryImages.length > 0) openViewer(activeImg); }}
              style={styles.mainImage}
            >
              {galleryImages.length > 0 ? (
                <Image source={{ uri: galleryImages[activeImg] ?? galleryImages[0] }} style={StyleSheet.absoluteFillObject} />
              ) : (
                <View style={[StyleSheet.absoluteFillObject, { alignItems: "center", justifyContent: "center" }]}>
                  <Ionicons name="image-outline" size={34} color={styles._muted} />
                  <Text style={{ color: styles._muted, marginTop: 8, fontSize: 11 }}>Aucune photo publiee</Text>
                </View>
              )}
              {hasOffer ? (
                <View style={styles.discountChip}>
                  <Text style={styles.discountChipText}>-{discountPct}%</Text>
                </View>
              ) : null}
              {galleryImages.length > 0 ? <Pressable accessibilityRole="button" onPress={() => openViewer(activeImg)} style={styles.zoomBtn}>
                <Ionicons name="expand-outline" size={11} color="#FFFFFF" />
              </Pressable> : null}
            </Pressable>
          </View>

          {/* Info column */}
          <View style={styles.infoCol}>
            <View style={styles.infoTopRow}>
              <Pressable accessibilityRole="button" onPress={handleOpenBoutique} style={styles.shopChip}>
                <Text style={styles.shopChipText}>{shopInfo?.name ?? liveProduct?.boutique_name ?? "Boutique"}</Text>
              </Pressable>
              {shopInfo?.verified ? <Text style={styles.boutiquePremium}>Boutique vérifiée</Text> : null}
              <View style={{ flex: 1 }} />
              <Ionicons name="star" size={10} color="#FACC15" />
              <Text style={styles.shopRating}>{(Number(shopInfo?.avg_rating) || 0).toFixed(1)}</Text>
              <Ionicons name="chevron-forward" size={10} color={styles._muted} />
            </View>

            <Text style={styles.title}>{title}</Text>
            <Text style={styles.subtitle} numberOfLines={2}>{productSubtitle}</Text>

            <View style={styles.ratingRow}>
              <Ionicons name="star" size={10} color="#FACC15" />
              <Text style={styles.ratingNum}>{rating.toFixed(1)}</Text>
              <Text style={styles.ratingMeta}>({reviewsCount} avis)</Text>
              {soldQty > 0 ? (
                <Text style={styles.soldText}>{soldQty} vendus</Text>
              ) : null}
            </View>

            <View style={styles.priceRow}>
              <Text style={styles.price}>{price}</Text>
              {hasOffer ? (
                <>
                  {oldPrice ? <Text style={styles.oldPrice}>{oldPrice}</Text> : null}
                  <View style={styles.discountBadge}>
                    <Text style={styles.discountBadgeText}>-{discountPct}%</Text>
                  </View>
                </>
              ) : null}
            </View>

            {(couponBenefits.length > 0 || loyaltyBenefit) ? (
              <View style={styles.benefitsCard}>
                <View style={styles.benefitsHead}>
                  <View style={styles.benefitsIcon}>
                    <Ionicons name="gift-outline" size={13} color="#FACC15" />
                  </View>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.benefitsTitle}>Avantages boutique</Text>
                    <Text style={styles.benefitsSub}>Coupons et fidelite appliques selon votre profil.</Text>
                  </View>
                </View>
                {couponBenefits.map((coupon, index) => (
                  <View key={`coupon-${coupon.id || coupon.code || index}-${index}`} style={styles.couponRow}>
                    <View style={styles.couponValue}>
                      <Text style={styles.couponValueText}>{coupon.label}</Text>
                    </View>
                    <View style={{ flex: 1 }}>
                      <View style={styles.couponMetaRow}>
                        <Text style={styles.couponCode}>{coupon.code || "AUTO"}</Text>
                        {coupon.auto_apply ? <Text style={styles.autoApplyTag}>Auto</Text> : null}
                        <Text style={styles.eligibilityTag}>{coupon.eligibility_label || "Eligible"}</Text>
                      </View>
                      <Text style={styles.couponDesc} numberOfLines={2}>
                        {coupon.description || coupon.eligibility_label || "Coupon disponible pour cette boutique."}
                      </Text>
                      {coupon.min_purchase && coupon.min_purchase > 0 ? (
                        <Text style={styles.couponRule}>
                          {coupon.applicable_now === false ? "Disponible des " : "Minimum commande: "}{formatProductAmount(coupon.min_purchase, productCurrency)}
                        </Text>
                      ) : null}
                    </View>
                  </View>
                ))}
                {loyaltyBenefit ? (
                  <View style={styles.loyaltyRow}>
                    <Ionicons name="sparkles-outline" size={13} color="#C8C8D2" />
                    <Text style={styles.loyaltyText}>
                      {loyaltyBenefit.points_balance ?? 0} points disponibles
                      {loyaltyBenefit.eligible_welcome_bonus && loyaltyBenefit.welcome_bonus ? ` + bonus bienvenue ${loyaltyBenefit.welcome_bonus}` : ""}
                      {loyaltyBenefit.birthday_bonus ? ` + bonus anniversaire ${loyaltyBenefit.birthday_bonus}` : ""}
                    </Text>
                  </View>
                ) : null}
              </View>
            ) : null}

            <View style={styles.commerceCard}>
              <View style={styles.commerceRow}>
                <View style={[styles.commerceIcon, deliveryQuote?.free_shipping && styles.commerceIconSuccess]}>
                  <Ionicons name={deliveryQuote?.free_shipping ? "gift-outline" : "bicycle-outline"} size={16} color={deliveryQuote?.free_shipping ? "#22C55E" : "#C8C8D2"} />
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={styles.commerceLabel}>Livraison boutique</Text>
                  <Text style={styles.commerceValue}>{deliveryPriceLabel}</Text>
                  <Text style={styles.commerceMeta}>
                    {[deliveryQuote?.destination_label, deliveryQuote?.estimated_days].filter(Boolean).join(" · ") || "Adresse confirmee au paiement"}
                  </Text>
                </View>
                {deliveryQuote?.is_estimate ? <Text style={styles.estimateTag}>Estimation</Text> : null}
              </View>
              <View style={styles.commerceDivider} />
              <View style={styles.commerceRow}>
                <View style={styles.commerceIcon}>
                  <Ionicons name="shield-checkmark-outline" size={16} color="#C8C8D2" />
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={styles.commerceLabel}>Paiement securise</Text>
                  <Text style={styles.commerceValue} numberOfLines={2}>
                    {availablePaymentMethods.length > 0
                      ? availablePaymentMethods.flatMap((method) => method.methods ?? [method.label]).join(" · ")
                      : "Les moyens disponibles seront confirmes au paiement"}
                  </Text>
                </View>
              </View>
            </View>

            {/* Countdown — only when product is in flash offer with valid end date */}
            {showCountdown ? (
            <View style={styles.countdownCard}>
              <View style={styles.countdownTop}>
                <Ionicons name="time-outline" size={11} color="#C8C8D2" />
                <Text style={styles.countdownLabel}>Offre se termine dans :</Text>
              </View>
              <View style={styles.countdownGrid}>
                <CountdownBox value={countdown.d} label="Jours" styles={styles} />
                <CountdownBox value={countdown.h} label="Heures" styles={styles} />
                <CountdownBox value={countdown.m} label="Min" styles={styles} />
                <CountdownBox value={countdown.s} label="Sec" styles={styles} />
              </View>
            </View>
            ) : null}

            {/* Color */}
            {liveColors.length > 0 ? (
              <>
                <Text style={styles.optionLabel}>
                  Couleur: <Text style={styles.optionValue}>{liveColors.find((c) => String(c.id) === activeColor)?.name ?? liveColors[0]?.name}</Text>
                </Text>
                <View style={styles.colorRow}>
                  {liveColors.map((c) => {
                    const key = String(c.id);
                    return (
                      <Pressable
                        key={key}
                        accessibilityRole="button"
                        onPress={() => setActiveColor(key)}
                        style={[
                          styles.colorSwatch,
                          { backgroundColor: c.code || "#9CA3AF" },
                          activeColor === key && styles.colorSwatchActive,
                        ]}
                      />
                    );
                  })}
                </View>
              </>
            ) : null}

            {/* Size */}
            {liveSizes.length > 0 ? (
              <>
                <Text style={styles.optionLabel}>
                  Taille: <Text style={styles.optionValue}>{activeSize}</Text>
                </Text>
                <View style={styles.sizeRow}>
                  {liveSizes.map((sz) => {
                    const a = activeSize === sz.name;
                    return (
                      <Pressable
                        key={`${sz.id}-${sz.name}`}
                        accessibilityRole="button"
                        onPress={() => setActiveSize(sz.name)}
                        style={[styles.sizeChip, a && styles.sizeChipActive]}
                      >
                        <Text style={[styles.sizeChipText, a && styles.sizeChipTextActive]}>{sz.name}</Text>
                      </Pressable>
                    );
                  })}
                </View>
              </>
            ) : null}

            {hasWholesale ? (
              <Pressable
                accessibilityRole="button"
                onPress={() => setQty((current) => Math.max(current, wholesaleMinQty))}
                style={[styles.wholesaleCard, wholesaleApplied && styles.wholesaleCardActive]}
              >
                <View style={styles.wholesaleIcon}>
                  <Ionicons name="layers-outline" size={16} color={wholesaleApplied ? "#FFFFFF" : "#C8C8D2"} />
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={[styles.wholesaleTitle, wholesaleApplied && { color: "#FFFFFF" }]}>Tarif grossiste disponible</Text>
                  <Text style={[styles.wholesaleText, wholesaleApplied && { color: "rgba(255,255,255,0.78)" }]}>Dès {wholesaleMinQty} unités · {wholesaleUnitPrice.toFixed(2).replace(".", ",")} € / unité</Text>
                </View>
                {Number(product?.wholesaleDiscount || 0) > 0 ? (
                  <View style={styles.wholesaleBadge}><Text style={styles.wholesaleBadgeText}>-{Number(product?.wholesaleDiscount || 0)}%</Text></View>
                ) : null}
                <Ionicons name={wholesaleApplied ? "checkmark-circle" : "chevron-forward"} size={17} color={wholesaleApplied ? "#FFFFFF" : "#C8C8D2"} />
              </Pressable>
            ) : null}

            {/* Quantity + stock */}
            <View style={styles.qtyHeaderRow}>
              <Text style={styles.optionLabel}>Quantité</Text>
              <View style={styles.stockInline}>
                <View style={[styles.stockDot, outOfStock && { backgroundColor: "#EF4444" }, lowStock && { backgroundColor: "#F59E0B" }]} />
                <Text style={styles.stockText}>
                  {outOfStock ? "Rupture de stock" : `Stock: ${stockQty}`}
                </Text>
              </View>
            </View>
            {lowStock ? (
              <Text style={{ color: "#F59E0B", fontSize: 10, marginTop: -4, marginBottom: 4 }}>
                Plus que {stockQty} en stock — commandez vite !
              </Text>
            ) : null}
            <View style={styles.qtyRow}>
              <View style={styles.qtyControl}>
                <Pressable accessibilityRole="button" onPress={() => setQty((q) => Math.max(1, q - 1))} style={styles.qtyBtn}>
                  <Ionicons name="remove" size={12} color={isDark ? "#FFFFFF" : "#1A1A2E"} />
                </Pressable>
                <Text style={styles.qtyValue}>{qty}</Text>
                <Pressable accessibilityRole="button" onPress={() => setQty((q) => stockQty > 0 ? Math.min(stockQty, q + 1) : q + 1)} style={styles.qtyBtn}>
                  <Ionicons name="add" size={12} color={isDark ? "#FFFFFF" : "#1A1A2E"} />
                </Pressable>
              </View>
              <View style={styles.shipMetaInline}>
                <Ionicons name="rocket-outline" size={10} color={styles._muted} />
                <Text style={styles.shipMetaText}>{deliveryPriceLabel}</Text>
              </View>
            </View>

            {/* CTA */}
            <Pressable accessibilityRole="button" onPress={handleAddToCart} disabled={outOfStock} style={[styles.ctaPrimary, outOfStock && { opacity: 0.5 }]}>
              <Ionicons name="cart-outline" size={13} color="#FFFFFF" />
              <Text style={styles.ctaPrimaryText}>{outOfStock ? "Indisponible" : "Ajouter au panier"}</Text>
            </Pressable>
            <Pressable accessibilityRole="button" onPress={() => { void handleBuyNow(); }} style={styles.ctaSecondary}>
              <Ionicons name="flash-outline" size={13} color="#1A1A2E" />
              <Text style={styles.ctaSecondaryText}>Acheter maintenant</Text>
            </Pressable>

            {soldQty > 0 ? (
              <View style={styles.watchersRow}>
                <Ionicons name="bag-check-outline" size={11} color={styles._muted} />
                <Text style={styles.watchersText}>{soldQty} vente{soldQty > 1 ? "s" : ""} enregistree{soldQty > 1 ? "s" : ""}</Text>
              </View>
            ) : null}

            <View style={styles.miniActionsRow}>
              <Pressable accessibilityRole="button" onPress={handleToggleFav} style={styles.miniAction}>
                <Ionicons name={fav ? "heart" : "heart-outline"} size={11} color={fav ? "#E4572E" : styles._muted} />
                <Text style={styles.miniActionText}>{fav ? "Retirer des favoris" : "Ajouter aux favoris"}</Text>
              </Pressable>
              <View style={styles.miniSep} />
              <Pressable accessibilityRole="button" onPress={handleShare} style={styles.miniAction}>
                <Ionicons name="share-social-outline" size={11} color={styles._muted} />
                <Text style={styles.miniActionText}>Partager</Text>
              </Pressable>
              {affiliateEnabled ? <View style={styles.miniSep} /> : null}
              {affiliateEnabled ? (
                <Pressable accessibilityRole="button" onPress={handleAffiliateShare} style={styles.miniAction}>
                  <Ionicons name="cash-outline" size={11} color="#C8C8D2" />
                  <Text style={styles.miniActionText}>Partager et gagner</Text>
                </Pressable>
              ) : null}
            </View>
          </View>
        </View>

        {trustItems.length > 0 ? (
          <View style={styles.trustStrip}>
            {trustItems.map((item) => (
              <View key={`${item.title}-${item.subtitle}`} style={styles.trustItem}>
                <View style={styles.trustIconWrap}>
                  <Ionicons name={item.icon} size={14} color="#C8C8D2" />
                </View>
                <Text style={styles.trustTitle}>{item.title}</Text>
                <Text style={styles.trustSubtitle}>{item.subtitle || "Information disponible sur la fiche"}</Text>
              </View>
            ))}
          </View>
        ) : null}

        {/* Delivery information from the boutique quote */}
        <View style={styles.card}>
          <Text style={styles.cardTitle}>Livraison de ce produit</Text>
          <Text style={styles.cardSubtitle}>{deliveryQuote?.message || "Le tarif final dépend de l'adresse de livraison."}</Text>
          <View style={styles.deliveryDetailRow}>
            <Ionicons name="location-outline" size={16} color="#C8C8D2" />
            <View style={{ flex: 1 }}>
              <Text style={styles.deliveryDetailTitle}>{deliveryPriceLabel}</Text>
              <Text style={styles.deliveryDetailText}>
                {[deliveryQuote?.destination_label, deliveryQuote?.estimated_days].filter(Boolean).join(" · ") || "Adresse confirmée au paiement"}
              </Text>
            </View>
          </View>
          {availablePaymentMethods.length > 0 ? (
            <Text style={styles.cardSubtitle}>
              Paiements disponibles : {availablePaymentMethods.flatMap((method) => method.methods ?? [method.label]).join(" · ")}
            </Text>
          ) : null}
        </View>

        {/* Tabs */}
        <View style={styles.tabsBar}>
          {TABS.map((tab) => {
            const a = activeTab === tab.key;
            return (
              <Pressable
                key={tab.key}
                accessibilityRole="button"
                onPress={() => setActiveTab(tab.key)}
                style={[styles.tabBtn, a && styles.tabBtnActive]}
              >
                <Text style={[styles.tabText, a && styles.tabTextActive]}>{tab.label}</Text>
              </Pressable>
            );
          })}
        </View>

        {activeTab === "details" ? (
          <View style={styles.card}>
            <View style={styles.descGrid}>
              <View style={styles.descCol}>
                <Text style={styles.descTitle}>Description du produit</Text>
                <Text style={styles.descText}>
                  {descriptionText || "Ce fournisseur n'a pas encore ajoute de description detaillee pour ce produit."}
                </Text>
                <View style={{ marginTop: 6, gap: 4 }}>
                  {featureLines.map((line) => <DescBullet key={line} text={line} />)}
                </View>
                {descriptionText.length > 420 ? <Pressable accessibilityRole="button" style={styles.voirPlus}>
                  <Text style={styles.voirPlusText}>Voir plus</Text>
                  <Ionicons name="chevron-down" size={10} color="#C8C8D2" />
                </Pressable> : null}
              </View>
              <View style={styles.specsCol}>
                {specRows.map((row, i) => (
                  <View key={i} style={[styles.specRow, i === 0 && { borderTopWidth: 0 }]}>
                    <Text style={styles.specLabel}>{row.label}</Text>
                    <Text style={styles.specValue}>{row.value}</Text>
                  </View>
                ))}
              </View>
            </View>
          </View>
        ) : null}

        {activeTab === "delivery" ? (
          <View style={styles.card}>
            <Text style={styles.cardTitle}>Livraison et paiement</Text>
            <Text style={styles.cardSubtitle}>{deliveryQuote?.message || "Le tarif final depend de l'adresse de livraison."}</Text>
            <View style={styles.deliveryDetailRow}>
              <Ionicons name="location-outline" size={16} color="#C8C8D2" />
              <View style={{ flex: 1 }}>
                <Text style={styles.deliveryDetailTitle}>{deliveryPriceLabel}</Text>
                <Text style={styles.deliveryDetailText}>
                  {deliveryQuote?.destination_label || "Renseignez votre adresse dans le profil pour une estimation precise."}
                </Text>
              </View>
            </View>
            <View style={styles.paymentMethodList}>
              {paymentMethods.map((method) => (
                <View key={method.provider} style={[styles.paymentMethodRow, method.available === false && styles.paymentMethodDisabled]}>
                  <View style={styles.paymentMethodIcon}>
                    <Ionicons name={method.provider === "maxicash" ? "phone-portrait-outline" : "card-outline"} size={16} color={method.available === false ? styles._muted : "#C8C8D2"} />
                  </View>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.paymentMethodTitle}>{method.label}</Text>
                    <Text style={styles.paymentMethodText}>{(method.methods ?? []).join(" · ") || method.description}</Text>
                  </View>
                  <Text style={[styles.paymentStatus, method.available === false && styles.paymentStatusOff]}>
                    {method.available === false ? "Non configure" : "Disponible"}
                  </Text>
                </View>
              ))}
            </View>
          </View>
        ) : null}

        {/* Vendor + Reviews row */}
        <View style={styles.row2}>
          <View style={styles.card}>
            <Text style={styles.cardTitle}>Vendu par</Text>
            <View style={styles.vendorRow}>
              <View style={styles.vendorAvatar}>
                {shopInfo?.logo_url ? (
                  <Image source={{ uri: shopInfo.logo_url }} style={StyleSheet.absoluteFillObject} />
                ) : (
                  <Text style={styles.vendorAvatarText}>{(shopInfo?.name ?? liveProduct?.boutique_name ?? "NP").slice(0, 2).toUpperCase()}</Text>
                )}
              </View>
              <View style={{ flex: 1 }}>
                <Text style={styles.vendorName}>{shopInfo?.name ?? liveProduct?.boutique_name ?? "Boutique"}</Text>
                {shopInfo?.verified ? <Text style={styles.vendorPremium}>Boutique vérifiée</Text> : null}
                <View style={styles.vendorRatingRow}>
                  <Ionicons name="star" size={10} color="#FACC15" />
                  <Text style={styles.vendorRatingText}>
                    {(shopInfo?.avg_rating ?? 0).toFixed(1)} ({shopInfo?.review_count ?? 0} avis)
                  </Text>
                </View>
              </View>
            </View>
            <View style={styles.vendorStatsRow}>
              <VendorStat value={`${shopInfo?.followers ?? 0}`} label="Abonnés" styles={styles} />
              <VendorStat value={`${liveShop?.total_products ?? shopProducts.length}`} label="Produits" styles={styles} />
              <VendorStat value={yearsOnPlatform > 0 ? `${yearsOnPlatform} an${yearsOnPlatform > 1 ? "s" : ""}` : "Nouveau"} label="Sur Nourú" styles={styles} />
            </View>
            <View style={styles.vendorActionsRow}>
              <Pressable
                accessibilityRole="button"
                onPress={handleOpenBoutique}
                style={styles.vendorBtnPrimary}
              >
                <Text style={styles.vendorBtnPrimaryText}>Voir la boutique</Text>
              </Pressable>
              {isLoggedIn ? (
                !isOwner ? (
                  <Pressable
                    accessibilityRole="button"
                    onPress={() => {
                      if (!shopInfo) return;
                      onContactSeller?.({ id: shopInfo.id ?? liveBoutiqueId, name: shopInfo.name ?? "" });
                    }}
                    style={styles.vendorBtnGhost}
                  >
                    <Ionicons name="chatbubble-ellipses-outline" size={11} color={isDark ? "#FFFFFF" : "#1A1A2E"} />
                    <Text style={styles.vendorBtnGhostText}>Contacter</Text>
                  </Pressable>
                ) : null
              ) : (
                <Pressable accessibilityRole="button" onPress={onLogin} style={styles.vendorBtnGhost}>
                  <Ionicons name="log-in-outline" size={11} color={isDark ? "#FFFFFF" : "#1A1A2E"} />
                  <Text style={styles.vendorBtnGhostText}>Se connecter</Text>
                </Pressable>
              )}
            </View>
          </View>

          <View style={styles.card}>
            <View style={styles.reviewsHeader}>
              <Text style={styles.cardTitle}>Avis clients ({reviewsCount})</Text>
            </View>
            <View style={styles.reviewsTopGrid}>
              <View style={styles.reviewScoreCol}>
                <View style={styles.reviewScoreRow}>
                  <Ionicons name="star" size={16} color="#FACC15" />
                  <Text style={styles.reviewScore}>{rating.toFixed(1)}</Text>
                  <Text style={styles.reviewScoreOver}>/ 5</Text>
                </View>
                <Text style={styles.reviewBased}>Basé sur {reviewsCount} avis</Text>
                {reviewsCount > 0 ? (
                  <Pressable accessibilityRole="button" style={styles.reviewSeeAll}>
                    <Text style={styles.reviewSeeAllText}>Voir tous les avis</Text>
                  </Pressable>
                ) : null}
              </View>
              {reviewsCount > 0 ? (
                <View style={styles.reviewBarsCol}>
                  {(() => {
                    const counts = [0, 0, 0, 0, 0];
                    for (const r of liveReviews) {
                      const i = Math.max(1, Math.min(5, Math.round(r.rating))) - 1;
                      counts[i]++;
                    }
                    const total = Math.max(1, counts.reduce((a, b) => a + b, 0));
                    const rows = [5, 4, 3, 2, 1].map((s) => ({ stars: s, count: counts[s - 1], ratio: counts[s - 1] / total }));
                    return rows.map((b) => (
                      <View key={b.stars} style={styles.reviewBarRow}>
                        <Text style={styles.reviewBarStar}>{b.stars} ★</Text>
                        <View style={styles.reviewBarTrack}>
                          <View style={[styles.reviewBarFill, { width: `${Math.round(b.ratio * 100)}%` }]} />
                        </View>
                        <Text style={styles.reviewBarCount}>{b.count}</Text>
                      </View>
                    ));
                  })()}
                </View>
              ) : null}
            </View>
          </View>

          <View style={styles.card}>
            <View style={{ gap: 8 }}>
              {liveReviews.map((r) => ({
                id: String(r.id),
                name: r.author || "Client",
                when: r.date || "",
                rating: r.rating,
                text: r.comment,
                photos: r.images ?? [],
              })).map((r) => (
                <View key={r.id} style={styles.reviewItem}>
                  <View style={styles.reviewItemHead}>
                    <View style={styles.reviewAvatar}>
                      <Text style={styles.reviewAvatarText}>{r.name.charAt(0)}</Text>
                    </View>
                    <Text style={styles.reviewName}>{r.name}</Text>
                    <View style={styles.reviewStars}>
                      {Array.from({ length: 5 }).map((_, i) => (
                        <Ionicons key={i} name="star" size={9} color={i < r.rating ? "#FACC15" : "#3F3F46"} />
                      ))}
                    </View>
                    <View style={{ flex: 1 }} />
                    <Text style={styles.reviewWhen}>{r.when}</Text>
                  </View>
                  <Text style={styles.reviewText}>{r.text}</Text>
                  {r.photos && r.photos.length > 0 ? (
                    <View style={styles.reviewPhotos}>
                      {r.photos.map((p, idx) => (
                        <View key={idx} style={styles.reviewPhoto}>
                          <Image source={{ uri: p }} style={StyleSheet.absoluteFillObject} />
                        </View>
                      ))}
                    </View>
                  ) : null}
                </View>
              ))}
              {liveReviews.length === 0 ? (
                <Text style={{ color: styles._muted, fontSize: 11, textAlign: "center", paddingVertical: 8 }}>
                  Aucun avis pour ce produit pour le moment.
                </Text>
              ) : null}
            </View>
          </View>
        </View>

        {/* Related — from same boutique (live) only */}
        {(() => {
          const relatedItems = shopProducts
            .filter((p) => p.id !== liveProduct?.id)
            .slice(0, 8)
            .map((p) => ({
              id: String(p.id),
              title: p.name,
              price: formatInCurrency(
                toUsdAmount(Number(p.price) || 0, normalizeDisplayCurrency(p.currency || productCurrency)),
                displayCurrency
              ),
              rating: Number(p.rating) || 0,
              img: p.image || p.images?.[0] || "",
            }))
            .filter((item) => item.img !== "");
          if (relatedItems.length === 0) return null;
          const items = relatedItems;
          return (
        <View style={styles.card}>
          <Text style={styles.cardTitle}>Produits connexes</Text>
          <View style={styles.relatedWrap}>
            <Pressable accessibilityRole="button" style={styles.relatedNav}>
              <Ionicons name="chevron-back" size={12} color={isDark ? "#FFFFFF" : "#1A1A2E"} />
            </Pressable>
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.relatedRow}>
              {items.map((r) => (
                <Pressable key={r.id} accessibilityRole="button" onPress={() => handleOpenRelated(r.id, r.title, r.price, r.img)} style={styles.relatedCard}>
                  <View style={styles.relatedImg}>
                    <Image source={{ uri: r.img }} style={StyleSheet.absoluteFillObject} />
                  </View>
                  <Text numberOfLines={2} style={styles.relatedTitle}>{r.title}</Text>
                  <View style={styles.relatedFoot}>
                    <View>
                      <Text style={styles.relatedPrice}>{r.price}</Text>
                      <View style={styles.relatedRating}>
                        <Ionicons name="star" size={8} color="#FACC15" />
                        <Text style={styles.relatedRatingText}>{Number(r.rating).toFixed(1)}</Text>
                      </View>
                    </View>
                    <Pressable accessibilityRole="button" onPress={() => handleOpenRelated(r.id, r.title, r.price, r.img)} style={styles.relatedCart}>
                      <Ionicons name="open-outline" size={11} color="#FFFFFF" />
                    </Pressable>
                  </View>
                </Pressable>
              ))}
            </ScrollView>
            <Pressable accessibilityRole="button" style={styles.relatedNav}>
              <Ionicons name="chevron-forward" size={12} color={isDark ? "#FFFFFF" : "#1A1A2E"} />
            </Pressable>
          </View>
        </View>
          );
        })()}

        <View style={{ height: 60 }} />
      </ScrollView>

      {/* Sticky footer bar (mobile: 2 rows) */}
      <View style={styles.stickyBar}>
        <View style={styles.stickyRow}>
          <View style={styles.stickyPrice}>
            <Text style={styles.price}>{price}</Text>
            {hasOffer ? (
              <>
                {oldPrice ? <Text style={styles.oldPrice}>{oldPrice}</Text> : null}
                <View style={styles.discountBadge}>
                  <Text style={styles.discountBadgeText}>-{discountPct}%</Text>
                </View>
              </>
            ) : null}
          </View>
          <View style={{ flex: 1 }} />
          <View style={styles.qtyControl}>
            <Pressable accessibilityRole="button" onPress={() => setQty((q) => Math.max(1, q - 1))} style={styles.qtyBtn}>
              <Ionicons name="remove" size={12} color={isDark ? "#FFFFFF" : "#1A1A2E"} />
            </Pressable>
            <Text style={styles.qtyValue}>{qty}</Text>
            <Pressable accessibilityRole="button" onPress={() => setQty((q) => q + 1)} style={styles.qtyBtn}>
              <Ionicons name="add" size={12} color={isDark ? "#FFFFFF" : "#1A1A2E"} />
            </Pressable>
          </View>
        </View>
        <View style={styles.stickyRow}>
          <Pressable accessibilityRole="button" onPress={handleAddToCart} disabled={outOfStock} style={[styles.ctaPrimary, { flex: 1 }, outOfStock && { opacity: 0.5 }]}>
            <Ionicons name="cart-outline" size={13} color="#FFFFFF" />
            <Text style={styles.ctaPrimaryText}>{outOfStock ? "Indisponible" : "Ajouter au panier"}</Text>
          </Pressable>
          <Pressable accessibilityRole="button" onPress={() => { void handleBuyNow(); }} style={[styles.ctaSecondary, { flex: 1 }]}>
            <Ionicons name="flash-outline" size={13} color="#1A1A2E" />
            <Text style={styles.ctaSecondaryText}>Acheter</Text>
          </Pressable>
        </View>
      </View>

      {/* Fullscreen media viewer */}
      <Modal
        visible={viewerOpen}
        transparent
        animationType="fade"
        onRequestClose={() => setViewerOpen(false)}
      >
        <View style={viewerStyles.overlay}>
          <Pressable
            accessibilityRole="button"
            onPress={() => setViewerOpen(false)}
            style={viewerStyles.closeBtn}
          >
            <Ionicons name="close" size={22} color="#FFFFFF" />
          </Pressable>
          <ScrollView
            ref={viewerScrollRef}
            horizontal
            pagingEnabled
            showsHorizontalScrollIndicator={false}
            contentOffset={{ x: viewerIndex * winWidth, y: 0 }}
            onMomentumScrollEnd={(e) => {
              const x = e.nativeEvent.contentOffset.x;
              setViewerIndex(Math.round(x / winWidth));
            }}
          >
            {viewerItems.map((it, idx) => (
              <View key={`${it.uri}-${idx}`} style={[viewerStyles.page, { width: winWidth }]}>
                {it.type === "image" ? (
                  <Image
                    source={{ uri: it.uri }}
                    style={viewerStyles.media}
                    resizeMode="contain"
                  />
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
              {viewerItems.map((_, i) => (
                <View
                  key={i}
                  style={[viewerStyles.dot, i === viewerIndex && viewerStyles.dotActive]}
                />
              ))}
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

function CountdownBox({ value, label, styles }: { value: number; label: string; styles: ReturnType<typeof makeStyles> }) {
  return (
    <View style={styles.countdownBox}>
      <Text style={styles.countdownValue}>{String(value).padStart(2, "0")}</Text>
      <Text style={styles.countdownUnit}>{label}</Text>
    </View>
  );
}

function VendorStat({ value, label, styles }: { value: string; label: string; styles: ReturnType<typeof makeStyles> }) {
  return (
    <View style={styles.vendorStatBox}>
      <Text style={styles.vendorStatValue}>{value}</Text>
      <Text style={styles.vendorStatLabel}>{label}</Text>
    </View>
  );
}

function DescBullet({ text }: { text: string }) {
  return (
    <View style={{ flexDirection: "row", alignItems: "center", gap: 6 }}>
      <View style={{ width: 4, height: 4, borderRadius: 2, backgroundColor: "#C8C8D2" }} />
      <Text style={{ color: "#9CA3AF", fontSize: 10, fontWeight: "400" }}>{text}</Text>
    </View>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0B0B0F" : "#F4F4F8";
  const cardBg = isDark ? "#101018" : "#FFFFFF";
  const cardBorder = isDark ? "#22222C" : "rgba(0,0,0,0.08)";
  const text = isDark ? "#FFFFFF" : "#111118";
  const muted = isDark ? "#8A8A96" : "#6B6B7A";
  const subtleBg = isDark ? "#181822" : "#F0F0F5";

  return StyleSheet.create({
    _muted: muted as any,
    root: { flex: 1, backgroundColor: bg },

    // Top bar (mobile-first: 2 rows)
    topBar: {
      gap: 8,
      paddingHorizontal: 12,
      paddingTop: 8,
      paddingBottom: 10,
      backgroundColor: isDark ? "#101018" : "#FFFFFF",
      borderBottomWidth: 1,
      borderBottomColor: cardBorder,
    },
    topBarRow1: { flexDirection: "row", alignItems: "center", gap: 8 },
    topIconBtn: {
      width: 32,
      height: 32,
      borderRadius: 16,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: subtleBg,
      position: "relative",
    },
    topAction: { alignItems: "center", gap: 1, minWidth: 36 },
    iconBtn: {
      width: 28,
      height: 28,
      borderRadius: 8,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: subtleBg,
    },
    brand: { color: "#C8C8D2", fontSize: 15, fontWeight: "500" },
    searchBox: {
      flex: 1,
      flexDirection: "row",
      alignItems: "center",
      gap: 6,
      paddingHorizontal: 10,
      paddingVertical: 5,
      borderRadius: 999,
      backgroundColor: subtleBg,
      borderWidth: 1,
      borderColor: cardBorder,
    },
    searchPh: { flex: 1, color: muted, fontSize: 10, fontWeight: "400" },
    searchSubmit: {
      width: 22,
      height: 22,
      borderRadius: 11,
      backgroundColor: "#E4572E",
      alignItems: "center",
      justifyContent: "center",
    },
    topActionIcon: { width: 26, height: 26, alignItems: "center", justifyContent: "center" },
    topActionBadge: {
      position: "absolute",
      top: -2,
      right: -2,
      minWidth: 14,
      height: 14,
      paddingHorizontal: 3,
      borderRadius: 7,
      backgroundColor: "#E4572E",
      alignItems: "center",
      justifyContent: "center",
    },
    topActionBadgeText: { color: "#FFFFFF", fontSize: 8, fontWeight: "500" },
    topActionLabel: { color: muted, fontSize: 8, fontWeight: "400" },
    avatar: {
      width: 28,
      height: 28,
      borderRadius: 14,
      backgroundColor: "#E4572E",
      alignItems: "center",
      justifyContent: "center",
    },
    avatarText: { color: "#FFFFFF", fontWeight: "500", fontSize: 11 },

    scroll: { padding: 12, gap: 12 },

    // Breadcrumb (mobile-first: horizontal scroll, single line)
    breadcrumb: { flexDirection: "row", alignItems: "center", gap: 4, paddingRight: 8 },
    crumb: { color: muted, fontSize: 9, fontWeight: "400" },
    crumbActive: { color: text, fontSize: 9, fontWeight: "500" },

    // Hero (mobile-first: stacked column)
    heroGrid: { flexDirection: "column", gap: 12 },
    galleryWrap: { flexDirection: "row", gap: 8 },
    thumbsCol: { gap: 6 },
    thumb: {
      width: 56,
      height: 60,
      borderRadius: 8,
      overflow: "hidden",
      backgroundColor: subtleBg,
      borderWidth: 1,
      borderColor: "transparent",
    },
    thumbActive: { borderColor: "#C8C8D2", borderWidth: 2 },
    thumbVideo: {
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "#E4572E",
    },
    mainImage: {
      flex: 1,
      height: 280,
      borderRadius: 12,
      overflow: "hidden",
      backgroundColor: subtleBg,
      position: "relative",
    },
    discountChip: {
      position: "absolute",
      top: 10,
      left: 10,
      paddingHorizontal: 8,
      paddingVertical: 4,
      borderRadius: 6,
      backgroundColor: "#E4572E",
    },
    discountChipText: { color: "#FFFFFF", fontSize: 10, fontWeight: "500" },
    bestSellerChip: {
      position: "absolute",
      top: 38,
      left: 10,
      flexDirection: "row",
      alignItems: "center",
      gap: 3,
      paddingHorizontal: 6,
      paddingVertical: 3,
      borderRadius: 6,
      backgroundColor: "rgba(249,115,22,0.18)",
      borderWidth: 1,
      borderColor: "rgba(249,115,22,0.45)",
    },
    bestSellerText: { color: "#F97316", fontSize: 9, fontWeight: "500" },
    zoomBtn: {
      position: "absolute",
      bottom: 10,
      right: 10,
      width: 24,
      height: 24,
      borderRadius: 12,
      backgroundColor: "rgba(0,0,0,0.55)",
      alignItems: "center",
      justifyContent: "center",
    },

    infoCol: { width: "100%", gap: 8 },
    infoTopRow: { flexDirection: "row", alignItems: "center", gap: 6 },
    shopChip: {
      paddingHorizontal: 6,
      paddingVertical: 3,
      borderRadius: 6,
      backgroundColor: isDark ? "#22222C" : "rgba(0,0,0,0.06)",
    },
    shopChipText: { color: "#C8C8D2", fontSize: 9, fontWeight: "500" },
    boutiquePremium: { color: muted, fontSize: 9, fontWeight: "400" },
    shopRating: { color: text, fontSize: 10, fontWeight: "500" },

    title: { color: text, fontSize: 17, fontWeight: "500", lineHeight: 22 },
    subtitle: { color: muted, fontSize: 11, fontWeight: "400" },

    ratingRow: { flexDirection: "row", alignItems: "center", gap: 4, flexWrap: "wrap" },
    ratingNum: { color: text, fontSize: 10, fontWeight: "500" },
    ratingMeta: { color: muted, fontSize: 9, fontWeight: "400" },
    bestSellerInline: {
      flexDirection: "row",
      alignItems: "center",
      gap: 3,
      paddingHorizontal: 6,
      paddingVertical: 2,
      borderRadius: 999,
      backgroundColor: "rgba(249,115,22,0.18)",
    },
    bestSellerInlineText: { color: "#F97316", fontSize: 9, fontWeight: "500" },
    soldText: { color: muted, fontSize: 9, fontWeight: "400" },

    priceRow: { flexDirection: "row", alignItems: "baseline", gap: 8 },
    price: { color: "#E4572E", fontSize: 20, fontWeight: "500" },
    oldPrice: { color: muted, fontSize: 11, fontWeight: "400", textDecorationLine: "line-through" },
    discountBadge: {
      paddingHorizontal: 5,
      paddingVertical: 2,
      borderRadius: 4,
      backgroundColor: "#E4572E",
    },
    discountBadgeText: { color: "#FFFFFF", fontSize: 9, fontWeight: "500" },

    benefitsCard: {
      gap: 8,
      padding: 10,
      borderRadius: 12,
      backgroundColor: isDark ? "#181822" : "#F0F0F5",
      borderWidth: 1,
      borderColor: isDark ? "#22222C" : "rgba(0,0,0,0.08)",
    },
    benefitsHead: { flexDirection: "row", alignItems: "center", gap: 8 },
    benefitsIcon: {
      width: 28,
      height: 28,
      borderRadius: 14,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "rgba(250,204,21,0.16)",
    },
    benefitsTitle: { color: text, fontSize: 11.5, fontWeight: "500" },
    benefitsSub: { color: muted, fontSize: 9.5, fontWeight: "400", marginTop: 1 },
    couponRow: {
      flexDirection: "row",
      gap: 8,
      padding: 8,
      borderRadius: 10,
      backgroundColor: isDark ? "rgba(15,23,42,0.62)" : "rgba(255,255,255,0.72)",
      borderWidth: 1,
      borderColor: cardBorder,
    },
    couponValue: {
      minWidth: 54,
      alignItems: "center",
      justifyContent: "center",
      paddingHorizontal: 7,
      borderRadius: 9,
      backgroundColor: "#E4572E",
    },
    couponValueText: { color: "#FFFFFF", fontSize: 11, fontWeight: "500" },
    couponMetaRow: { flexDirection: "row", alignItems: "center", gap: 5, marginBottom: 2 },
    couponCode: { color: text, fontSize: 11, fontWeight: "500" },
    autoApplyTag: {
      color: "#22C55E",
      fontSize: 8.5,
      fontWeight: "500",
      paddingHorizontal: 5,
      paddingVertical: 2,
      borderRadius: 999,
      backgroundColor: "rgba(34,197,94,0.14)",
    },
    eligibilityTag: {
      color: "#C8C8D2",
      fontSize: 8.2,
      fontWeight: "500",
      paddingHorizontal: 5,
      paddingVertical: 2,
      borderRadius: 6,
      backgroundColor: isDark ? "#22222C" : "rgba(0,0,0,0.06)",
      overflow: "hidden",
    },
    couponDesc: { color: muted, fontSize: 9.8, fontWeight: "400", lineHeight: 13 },
    couponRule: { color: "#FACC15", fontSize: 9, fontWeight: "500", marginTop: 3 },
    loyaltyRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 7,
      padding: 8,
      borderRadius: 10,
      backgroundColor: isDark ? "#181822" : "#F0F0F5",
      borderWidth: 1,
      borderColor: isDark ? "#22222C" : "rgba(0,0,0,0.08)",
    },
    loyaltyText: { flex: 1, color: text, fontSize: 10.5, fontWeight: "500", lineHeight: 14 },
    commerceCard: {
      padding: 10,
      borderRadius: 12,
      backgroundColor: cardBg,
      borderWidth: 1,
      borderColor: cardBorder,
      gap: 9,
    },
    commerceRow: { flexDirection: "row", alignItems: "center", gap: 9 },
    commerceIcon: {
      width: 34,
      height: 34,
      borderRadius: 17,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "rgba(168,85,247,0.12)",
    },
    commerceIconSuccess: { backgroundColor: "rgba(34,197,94,0.12)" },
    commerceLabel: { color: muted, fontSize: 9, fontWeight: "500" },
    commerceValue: { color: text, fontSize: 11, fontWeight: "500", marginTop: 1 },
    commerceMeta: { color: muted, fontSize: 8.8, fontWeight: "400", marginTop: 2 },
    commerceDivider: { height: 1, backgroundColor: cardBorder },
    estimateTag: {
      color: "#F59E0B",
      fontSize: 8,
      fontWeight: "500",
      paddingHorizontal: 6,
      paddingVertical: 3,
      borderRadius: 999,
      backgroundColor: "rgba(245,158,11,0.12)",
      overflow: "hidden",
    },

    countdownCard: {
      borderRadius: 10,
      padding: 8,
      backgroundColor: subtleBg,
      borderWidth: 1,
      borderColor: cardBorder,
      gap: 6,
    },
    countdownTop: { flexDirection: "row", alignItems: "center", gap: 5 },
    countdownLabel: { color: text, fontSize: 10, fontWeight: "500" },
    countdownGrid: { flexDirection: "row", gap: 6 },
    countdownBox: {
      flex: 1,
      paddingVertical: 6,
      borderRadius: 8,
      alignItems: "center",
      backgroundColor: isDark ? "#181822" : "#FFFFFF",
      borderWidth: 1,
      borderColor: isDark ? "#22222C" : "rgba(0,0,0,0.08)",
    },
    countdownValue: { color: text, fontSize: 15, fontWeight: "500" },
    countdownUnit: { color: muted, fontSize: 8, fontWeight: "400" },

    optionLabel: { color: text, fontSize: 11, fontWeight: "500", marginTop: 2 },
    optionValue: { color: muted, fontWeight: "400" },

    colorRow: { flexDirection: "row", gap: 6 },
    colorSwatch: {
      width: 24,
      height: 24,
      borderRadius: 12,
      borderWidth: 1,
      borderColor: cardBorder,
    },
    colorSwatchActive: { borderColor: "#C8C8D2", borderWidth: 2 },

    sizeRow: { flexDirection: "row", gap: 6 },
    sizeChip: {
      paddingHorizontal: 12,
      paddingVertical: 6,
      borderRadius: 8,
      borderWidth: 1,
      borderColor: cardBorder,
      backgroundColor: subtleBg,
    },
    sizeChipActive: { borderColor: "#E4572E", backgroundColor: "rgba(124,58,237,0.18)" },
    sizeChipText: { color: text, fontSize: 11, fontWeight: "500" },
    sizeChipTextActive: { color: "#C8C8D2" },

    qtyHeaderRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    wholesaleCard: { minHeight: 64, flexDirection: "row", alignItems: "center", gap: 9, padding: 10, marginBottom: 8, borderRadius: 12, backgroundColor: subtleBg, borderWidth: 1, borderColor: "rgba(168,85,247,0.30)" },
    wholesaleCardActive: { backgroundColor: "#E4572E", borderColor: "#E4572E" },
    wholesaleIcon: { width: 34, height: 34, borderRadius: 10, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(168,85,247,0.14)" },
    wholesaleTitle: { color: text, fontSize: 11, fontWeight: "500" },
    wholesaleText: { color: muted, fontSize: 9.5, fontWeight: "400", marginTop: 2 },
    wholesaleBadge: { paddingHorizontal: 6, paddingVertical: 3, borderRadius: 999, backgroundColor: "#E4572E" },
    wholesaleBadgeText: { color: "#FFFFFF", fontSize: 8.5, fontWeight: "500" },
    stockInline: { flexDirection: "row", alignItems: "center", gap: 4 },
    stockDot: { width: 6, height: 6, borderRadius: 3, backgroundColor: "#22C55E" },
    stockText: { color: "#22C55E", fontSize: 10, fontWeight: "500" },

    qtyRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    qtyControl: {
      flexDirection: "row",
      alignItems: "center",
      borderRadius: 8,
      backgroundColor: subtleBg,
      borderWidth: 1,
      borderColor: cardBorder,
    },
    qtyBtn: { width: 28, height: 28, alignItems: "center", justifyContent: "center" },
    qtyValue: { color: text, fontSize: 11, fontWeight: "500", minWidth: 24, textAlign: "center" },
    shipMetaInline: { flexDirection: "row", alignItems: "center", gap: 4 },
    shipMetaText: { color: muted, fontSize: 9, fontWeight: "400" },

    ctaPrimary: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "center",
      gap: 6,
      paddingVertical: 10,
      borderRadius: 8,
      backgroundColor: "#E4572E",
    },
    ctaPrimaryText: { color: "#FFFFFF", fontSize: 12, fontWeight: "500" },
    ctaSecondary: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "center",
      gap: 6,
      paddingVertical: 10,
      borderRadius: 8,
      backgroundColor: "#D4A017",
    },
    ctaSecondaryText: { color: "#1A1A2E", fontSize: 12, fontWeight: "500" },

    watchersRow: { flexDirection: "row", alignItems: "center", gap: 5 },
    watchersText: { color: muted, fontSize: 9, fontWeight: "400" },

    miniActionsRow: { flexDirection: "row", alignItems: "center", gap: 6, marginTop: 2 },
    miniAction: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 8, paddingVertical: 6, borderRadius: 8, borderWidth: 1, borderColor: cardBorder, backgroundColor: subtleBg, flex: 1, justifyContent: "center" },
    miniActionText: { color: text, fontSize: 10, fontWeight: "500" },
    miniSep: { width: 0 },

    // Trust (mobile-first: 2x2 grid)
    trustStrip: {
      flexDirection: "row",
      flexWrap: "wrap",
      backgroundColor: cardBg,
      borderRadius: 12,
      borderWidth: 1,
      borderColor: cardBorder,
      paddingVertical: 10,
    },
    trustItem: { width: "50%", alignItems: "center", gap: 4, paddingHorizontal: 6, paddingVertical: 6 },
    trustIconWrap: {
      width: 32,
      height: 32,
      borderRadius: 16,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "rgba(168,85,247,0.12)",
    },
    trustTitle: { color: text, fontSize: 10, fontWeight: "500", textAlign: "center" },
    trustSubtitle: { color: muted, fontSize: 9, fontWeight: "400", textAlign: "center", lineHeight: 11 },

    // Card
    card: {
      backgroundColor: cardBg,
      borderRadius: 12,
      borderWidth: 1,
      borderColor: cardBorder,
      padding: 12,
      gap: 10,
    },
    cardTitle: { color: text, fontSize: 12, fontWeight: "500" },
    cardSubtitle: { color: muted, fontSize: 10, fontWeight: "400" },

    // Bundle (mobile-first: wrap items + full-width total)
    bundleRow: { flexDirection: "row", alignItems: "flex-start", flexWrap: "wrap", gap: 8 },
    bundleItem: { width: "30%", gap: 4 },
    bundleImg: { width: "100%", height: 100, borderRadius: 8, overflow: "hidden", backgroundColor: subtleBg, position: "relative" },
    bundleCheck: {
      position: "absolute",
      top: 6,
      left: 6,
      width: 16,
      height: 16,
      borderRadius: 4,
      borderWidth: 1,
      borderColor: "#C8C8D2",
      backgroundColor: cardBg,
      alignItems: "center",
      justifyContent: "center",
    },
    bundleCheckActive: { backgroundColor: "#E4572E" },
    bundleTitle: { color: text, fontSize: 10, fontWeight: "500" },
    bundlePrice: { color: text, fontSize: 11, fontWeight: "500" },
    bundlePlus: { color: text, fontSize: 18, fontWeight: "500", marginHorizontal: 2 },
    bundleTotalCard: {
      width: "100%",
      marginTop: 6,
      padding: 10,
      borderRadius: 10,
      backgroundColor: subtleBg,
      borderWidth: 1,
      borderColor: cardBorder,
      gap: 4,
    },
    bundleTotalLabel: { color: muted, fontSize: 10, fontWeight: "400" },
    bundleTotalOld: { textDecorationLine: "line-through", color: muted, fontWeight: "400" },
    bundleTotalValue: { color: text, fontSize: 17, fontWeight: "500" },
    bundleTotalSave: { color: "#E4572E", fontSize: 9, fontWeight: "500" },
    bundleCta: {
      marginTop: 4,
      paddingVertical: 8,
      borderRadius: 8,
      alignItems: "center",
      backgroundColor: "#E4572E",
    },
    bundleCtaText: { color: "#FFFFFF", fontSize: 10, fontWeight: "500" },

    // Delivery (mobile-first: stacked + smaller timeline steps)
    deliveryGrid: { flexDirection: "column", gap: 12 },
    deliveryDetailRow: {
      marginTop: 10,
      flexDirection: "row",
      alignItems: "center",
      gap: 9,
      padding: 10,
      borderRadius: 10,
      backgroundColor: subtleBg,
      borderWidth: 1,
      borderColor: cardBorder,
    },
    deliveryDetailTitle: { color: text, fontSize: 11.5, fontWeight: "500" },
    deliveryDetailText: { color: muted, fontSize: 9.5, fontWeight: "400", marginTop: 2, lineHeight: 13 },
    paymentMethodList: { marginTop: 10, gap: 7 },
    paymentMethodRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 9,
      padding: 10,
      borderRadius: 10,
      borderWidth: 1,
      borderColor: cardBorder,
      backgroundColor: cardBg,
    },
    paymentMethodDisabled: { opacity: 0.55 },
    paymentMethodIcon: {
      width: 32,
      height: 32,
      borderRadius: 16,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "rgba(168,85,247,0.12)",
    },
    paymentMethodTitle: { color: text, fontSize: 10.5, fontWeight: "500" },
    paymentMethodText: { color: muted, fontSize: 9, fontWeight: "400", marginTop: 2 },
    paymentStatus: { color: "#22C55E", fontSize: 8.5, fontWeight: "500" },
    paymentStatusOff: { color: muted },
    timelineRow: { flexDirection: "row", alignItems: "flex-start", marginTop: 10 },
    timelineStep: { alignItems: "center", gap: 4, flex: 1 },
    timelineIcon: {
      width: 30,
      height: 30,
      borderRadius: 15,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: subtleBg,
      borderWidth: 1,
      borderColor: cardBorder,
    },
    timelineIconActive: { backgroundColor: "#E4572E", borderColor: "#E4572E" },
    timelineTitle: { color: text, fontSize: 9, fontWeight: "500", textAlign: "center" },
    timelineSub: { color: muted, fontSize: 8, fontWeight: "400" },
    timelineConn: { flex: 1, height: 1, backgroundColor: cardBorder, marginTop: 14 },
    insuranceCard: {
      width: "100%",
      padding: 12,
      borderRadius: 10,
      backgroundColor: "rgba(168,85,247,0.10)",
      borderWidth: 1,
      borderColor: "rgba(168,85,247,0.30)",
      alignItems: "center",
      gap: 6,
    },
    insuranceIcon: {
      width: 36,
      height: 36,
      borderRadius: 18,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "rgba(168,85,247,0.18)",
    },
    insuranceTitle: { color: text, fontSize: 11, fontWeight: "500" },
    insuranceText: { color: muted, fontSize: 9, fontWeight: "400", textAlign: "center", lineHeight: 12 },

    // Tabs (mobile-first: horizontal scroll)
    tabsBar: {
      flexDirection: "row",
      gap: 4,
      backgroundColor: cardBg,
      borderRadius: 10,
      borderWidth: 1,
      borderColor: cardBorder,
      padding: 4,
      flexWrap: "wrap",
    },
    tabBtn: { paddingHorizontal: 10, paddingVertical: 8, borderRadius: 8, alignItems: "center" },
    tabBtnActive: { backgroundColor: "#E4572E" },
    tabText: { color: muted, fontSize: 10, fontWeight: "500" },
    tabTextActive: { color: "#FFFFFF" },

    descGrid: { flexDirection: "column", gap: 12 },
    descCol: { flex: 1, gap: 4 },
    descTitle: { color: text, fontSize: 12, fontWeight: "500" },
    descText: { color: muted, fontSize: 10, fontWeight: "400", lineHeight: 13 },
    voirPlus: { flexDirection: "row", alignItems: "center", gap: 3, marginTop: 6 },
    voirPlusText: { color: "#C8C8D2", fontSize: 10, fontWeight: "500" },

    specsCol: { flex: 1, gap: 0 },
    specRow: { flexDirection: "row", justifyContent: "space-between", paddingVertical: 6, borderTopWidth: 1, borderTopColor: cardBorder },
    specLabel: { color: muted, fontSize: 10, fontWeight: "400" },
    specValue: { color: text, fontSize: 10, fontWeight: "500" },

    // Vendor + reviews (mobile-first: stacked)
    row2: { flexDirection: "column", gap: 12 },

    vendorRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    vendorAvatar: { width: 36, height: 36, borderRadius: 18, backgroundColor: "#E4572E", alignItems: "center", justifyContent: "center", overflow: "hidden" },
    vendorAvatarText: { color: "#FFFFFF", fontWeight: "500", fontSize: 13 },
    vendorName: { color: text, fontSize: 11, fontWeight: "500" },
    vendorPremium: { color: "#C8C8D2", fontSize: 9, fontWeight: "500" },
    vendorRatingRow: { flexDirection: "row", alignItems: "center", gap: 3 },
    vendorRatingText: { color: text, fontSize: 9, fontWeight: "500" },
    vendorStatsRow: { flexDirection: "row", justifyContent: "space-between", marginTop: 4 },
    vendorStatBox: { alignItems: "center", flex: 1 },
    vendorStatValue: { color: "#C8C8D2", fontSize: 13, fontWeight: "500" },
    vendorStatLabel: { color: muted, fontSize: 8.5, fontWeight: "400", textAlign: "center", lineHeight: 10 },
    vendorActionsRow: { flexDirection: "row", gap: 6 },
    vendorBtnPrimary: { flex: 1, paddingVertical: 8, borderRadius: 8, alignItems: "center", backgroundColor: "#E4572E" },
    vendorBtnPrimaryText: { color: "#FFFFFF", fontSize: 10, fontWeight: "500" },
    vendorBtnGhost: { flex: 1, paddingVertical: 8, borderRadius: 8, alignItems: "center", flexDirection: "row", justifyContent: "center", gap: 4, borderWidth: 1, borderColor: cardBorder, backgroundColor: subtleBg },
    vendorBtnGhostText: { color: text, fontSize: 10, fontWeight: "500" },

    reviewsHeader: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    reviewsTopGrid: { flexDirection: "row", gap: 12, alignItems: "center" },
    reviewScoreCol: { width: 90, alignItems: "flex-start", gap: 4 },
    reviewScoreRow: { flexDirection: "row", alignItems: "baseline", gap: 4 },
    reviewScore: { color: text, fontSize: 22, fontWeight: "500" },
    reviewScoreOver: { color: muted, fontSize: 11, fontWeight: "400" },
    reviewBased: { color: muted, fontSize: 9, fontWeight: "400" },
    reviewSeeAll: { marginTop: 6, paddingHorizontal: 8, paddingVertical: 6, borderRadius: 8, borderWidth: 1, borderColor: cardBorder, backgroundColor: subtleBg },
    reviewSeeAllText: { color: text, fontSize: 9, fontWeight: "500" },
    reviewBarsCol: { flex: 1, gap: 4 },
    reviewBarRow: { flexDirection: "row", alignItems: "center", gap: 6 },
    reviewBarStar: { color: muted, fontSize: 9, fontWeight: "500", width: 22 },
    reviewBarTrack: { flex: 1, height: 6, borderRadius: 3, backgroundColor: subtleBg, overflow: "hidden" },
    reviewBarFill: { height: "100%", backgroundColor: "#FACC15", borderRadius: 3 },
    reviewBarCount: { color: muted, fontSize: 9, fontWeight: "400", width: 28, textAlign: "right" },

    reviewItem: { gap: 4 },
    reviewItemHead: { flexDirection: "row", alignItems: "center", gap: 6 },
    reviewAvatar: { width: 22, height: 22, borderRadius: 11, backgroundColor: "#E4572E", alignItems: "center", justifyContent: "center" },
    reviewAvatarText: { color: "#FFFFFF", fontSize: 9, fontWeight: "500" },
    reviewName: { color: text, fontSize: 10, fontWeight: "500" },
    reviewStars: { flexDirection: "row", gap: 1 },
    reviewWhen: { color: muted, fontSize: 9, fontWeight: "400" },
    reviewText: { color: text, fontSize: 10, fontWeight: "400", lineHeight: 13 },
    reviewPhotos: { flexDirection: "row", gap: 4 },
    reviewPhoto: { width: 60, height: 50, borderRadius: 6, overflow: "hidden", backgroundColor: subtleBg },

    // Related
    relatedWrap: { flexDirection: "row", alignItems: "center", gap: 6 },
    relatedNav: {
      width: 26,
      height: 26,
      borderRadius: 13,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: subtleBg,
      borderWidth: 1,
      borderColor: cardBorder,
    },
    relatedRow: { gap: 8 },
    relatedCard: {
      width: 130,
      padding: 6,
      borderRadius: 10,
      backgroundColor: subtleBg,
      borderWidth: 1,
      borderColor: cardBorder,
      gap: 4,
    },
    relatedImg: { width: "100%", height: 90, borderRadius: 8, overflow: "hidden", backgroundColor: cardBg },
    relatedTitle: { color: text, fontSize: 10, fontWeight: "500", lineHeight: 12 },
    relatedFoot: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    relatedPrice: { color: "#E4572E", fontSize: 11, fontWeight: "500" },
    relatedRating: { flexDirection: "row", alignItems: "center", gap: 2 },
    relatedRatingText: { color: muted, fontSize: 8.5, fontWeight: "500" },
    relatedCart: {
      width: 24,
      height: 24,
      borderRadius: 6,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "#E4572E",
    },

    // Sticky bar (mobile-first: 2 rows)
    stickyBar: {
      flexDirection: "column",
      gap: 8,
      paddingHorizontal: 10,
      paddingTop: 8,
      paddingBottom: 10,
      backgroundColor: isDark ? "#101018" : "#FFFFFF",
      borderTopWidth: 1,
      borderTopColor: cardBorder,
    },
    stickyRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    stickyPrice: { flexDirection: "row", alignItems: "baseline", gap: 6 },
  } as any) as any;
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
