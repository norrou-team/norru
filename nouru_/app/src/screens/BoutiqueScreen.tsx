import React, { useCallback, useEffect, useMemo, useRef, useState } from "react";
import {
  Animated,
  Easing,
  Image,
  Modal,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from "react-native";
import { Ionicons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";
import { SafeAreaView, useSafeAreaInsets } from "react-native-safe-area-context";

import type { Product } from "../types/Product";
import { apiGetJson, apiPostJson } from "../api/http";
import { endpoints } from "../api/endpoints";
import { useAuth } from "../auth/AuthContext";
import { useFavorites } from "../context/FavoritesContext";
import { useI18n } from "../context/I18nContext";
import { DISPLAY_CURRENCY_OPTIONS, DisplayCurrency, formatInCurrency, toUsdAmount, useCurrency } from "../context/CurrencyContext";

// ─────────────────────────────────────────────────────────────────────────────
// Live API payload (api_boutique_detail.php)
// ─────────────────────────────────────────────────────────────────────────────
type ApiBoutiqueInfo = {
  id: number;
  owner_id?: number;
  id_proprietaire?: number;
  nom_boutique: string;
  name: string;
  category: string;
  city: string;
  country: string;
  description?: string;
  verified?: boolean;
  followers: number;
  is_following?: boolean;
  review_count: number;
  avg_rating: number;
  banner_url?: string | null;
  logo_url?: string | null;
  slides?: string[];
  about?: string;
  address?: string;
  phone?: string;
  email?: string;
  shipping_policy?: string;
  refund_policy?: string;
  cancel_policy?: string;
  date_creation?: string;
  socials?: Array<{ name?: string; icon?: string; url?: string }>;
  categories?: Array<{ id?: number; name?: string; count?: number }>;
};
type ApiBoutiqueProduct = {
  id: number;
  name: string;
  price: string;
  old_price?: string;
  currency?: string;
  image?: string | null;
  images?: string[];
  rating: number;
  reviews: number;
  has_offer?: boolean;
  offer_end_at?: string | null;
  has_wholesale?: boolean;
  wholesale_min_qty?: number;
  wholesale_price?: string;
  wholesale_discount?: number;
  is_new?: boolean;
  recommande?: boolean;
  cat_id?: number;
};
type ApiBoutiqueDetailResponse = {
  success: boolean;
  info?: ApiBoutiqueInfo;
  products?: ApiBoutiqueProduct[];
  total_products?: number;
  page?: number;
  limit?: number;
  reviews?: Array<{ id?: number | string; name?: string; rating?: number; comment?: string; date?: string; avatar_url?: string | null }>;
};

const BOUTIQUE_PAGE_SIZE = 40;

function compactNumber(n: number): string {
  if (!n || n < 1000) return String(n ?? 0);
  if (n < 1_000_000) return `${(n / 1000).toFixed(n < 10_000 ? 1 : 0).replace(/\.0$/, "")}K`;
  return `${(n / 1_000_000).toFixed(1).replace(/\.0$/, "")}M`;
}
function slugifyHandle(name: string): string {
  return (name || "boutique")
    .toLowerCase()
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "")
    .replace(/[^a-z0-9]+/g, "")
    .slice(0, 24) || "boutique";
}

function socialIconFor(name?: string, icon?: string): keyof typeof Ionicons.glyphMap {
  const raw = `${icon || ""} ${name || ""}`.toLowerCase();
  if (raw.includes("facebook")) return "logo-facebook";
  if (raw.includes("instagram")) return "logo-instagram";
  if (raw.includes("whatsapp")) return "logo-whatsapp";
  if (raw.includes("youtube")) return "logo-youtube";
  if (raw.includes("tiktok")) return "logo-tiktok";
  if (raw.includes("twitter") || raw.includes("x/")) return "logo-twitter";
  if (raw.includes("linkedin")) return "logo-linkedin";
  return "globe-outline";
}

function socialTintFor(name?: string) {
  const raw = (name || "").toLowerCase();
  if (raw.includes("facebook")) return "#1877F2";
  if (raw.includes("instagram")) return "#E4405F";
  if (raw.includes("whatsapp")) return "#25D366";
  if (raw.includes("youtube")) return "#FF0033";
  if (raw.includes("tiktok")) return "#F8FAFC";
  if (raw.includes("linkedin")) return "#0A66C2";
  return "#A855F7";
}

function formatJoinDate(value?: string, locale = "fr-FR") {
  if (!value) return "";
  const date = new Date(value.replace(" ", "T"));
  if (Number.isNaN(date.getTime())) return "";
  try {
    return new Intl.DateTimeFormat(locale, { month: "short", year: "numeric" }).format(date);
  } catch {
    return new Intl.DateTimeFormat("fr-FR", { month: "short", year: "numeric" }).format(date);
  }
}

// ─────────────────────────────────────────────────────────────────────────────
// Types
// ─────────────────────────────────────────────────────────────────────────────
export type BoutiqueRef = {
  id: string;
  name: string;
  coverImage?: string;
  slides?: string[];
  rating: number;
  category: string;
  city: string;
  products: number;
  returnToMessagesOnBack?: boolean;
  openChatOnMount?: boolean;
  openChatAsPage?: boolean;
  openChatMessageId?: number;
};

type Props = {
  boutique: BoutiqueRef;
  onBack: () => void;
  onOpenProduct?: (p: Product) => void;
  onOpenConversations?: (b?: BoutiqueRef) => void;
  onLogin?: () => void;
};

type TabKey = "home" | "products" | "about" | "reviews" | "policies";
type Currency = DisplayCurrency;

type CategoryChip = { id: string; label: string };
type SortKey = "recent" | "asc" | "desc" | "popular" | "flash" | "new";

type FlashItem = {
  id: string;
  cat: string;
  catId?: string;
  title: string;
  rating: number;
  reviews: number;
  price: number;
  oldPrice: number;
  currency?: Currency;
  source: number;
  discount: number;
  image: string;
  images?: string[];
  badge?: string;
  hasOffer?: boolean;
  offerEndAt?: string | null;
  hasWholesale?: boolean;
  wholesaleMinQty?: number;
  wholesalePrice?: number;
  wholesaleDiscount?: number;
};

type BulkItem = {
  id: string;
  title: string;
  qty: string;
  discount: number;
  fromPrice: number;
  oldPrice: number;
  currency?: Currency;
  image: string;
  product?: FlashItem;
};

type SocialChip = { key: string; label: string; icon: keyof typeof Ionicons.glyphMap; tint: string };

// ─────────────────────────────────────────────────────────────────────────────
const SORTS: { key: SortKey; label: string; icon?: keyof typeof Ionicons.glyphMap; pillTone?: "danger" | "warning" }[] = [
  { key: "recent", label: "Plus récentes", icon: "chevron-down" },
  { key: "asc", label: "Prix", icon: "arrow-up" },
  { key: "desc", label: "Prix", icon: "arrow-down" },
  { key: "popular", label: "Populaires", icon: "flame" },
  { key: "flash", label: "Offres flash", icon: "flash", pillTone: "danger" },
  { key: "new", label: "Nouveautés", pillTone: "warning" },
];

const CURRENCY_LABELS: Record<Currency, string> = {
  USD: "Dollar",
  EUR: "Euro",
  CDF: "Franc congolais",
};

const TRUST_FOOTER_ITEMS: Array<{ icon: keyof typeof Ionicons.glyphMap; title: string; hint: string; tint: string }> = [
  { icon: "lock-closed-outline", title: "Paiement sécurisé", hint: "Transactions protégées", tint: "#22C55E" },
  { icon: "rocket-outline", title: "Livraison rapide", hint: "Partout dans le monde", tint: "#3B82F6" },
  { icon: "headset-outline", title: "Support 24/7", hint: "Réponse en moins d'1h", tint: "#A855F7" },
  { icon: "refresh-outline", title: "Retour facile", hint: "Sous 7 à 30 jours", tint: "#F59E0B" },
];

// ─────────────────────────────────────────────────────────────────────────────
// Helpers
// ─────────────────────────────────────────────────────────────────────────────
function normalizeCurrency(value?: string | null): Currency {
  const upper = String(value || "").toUpperCase();
  return upper === "USD" || upper === "EUR" || upper === "CDF" ? upper : "CDF";
}

function parseApiMoney(value?: string | number | null): number {
  if (typeof value === "number") return Number.isFinite(value) ? value : 0;
  const normalized = String(value || "")
    .replace(/\s/g, "")
    .replace(",", ".")
    .replace(/[^0-9.-]/g, "");
  const parsed = Number(normalized);
  return Number.isFinite(parsed) ? parsed : 0;
}

function formatMoney(amount: number, sourceCurrency: Currency | undefined, displayCurrency: Currency) {
  return formatInCurrency(toUsdAmount(Number(amount) || 0, normalizeCurrency(sourceCurrency)), displayCurrency);
}

function parseOfferEnd(value?: string | null) {
  if (!value) return 0;
  const normalized = value.includes("T") ? value : value.replace(" ", "T");
  const timestamp = new Date(normalized).getTime();
  return Number.isFinite(timestamp) ? timestamp : 0;
}

function useCountdown(endAt?: string | null) {
  const computeRemaining = () => {
    const timestamp = parseOfferEnd(endAt);
    return timestamp > 0 ? Math.max(0, Math.floor((timestamp - Date.now()) / 1000)) : 0;
  };
  const [remaining, setRemaining] = useState(computeRemaining);
  useEffect(() => {
    setRemaining(computeRemaining());
    const id = setInterval(() => setRemaining(computeRemaining()), 1000);
    return () => clearInterval(id);
  }, [endAt]);
  const h = Math.floor(remaining / 3600);
  const m = Math.floor((remaining % 3600) / 60);
  const s = remaining % 60;
  return { h, m, s, remaining, active: remaining > 0 };
}

function pad(n: number) {
  return String(n).padStart(2, "0");
}

function boutiqueProductsPath(
  basePath: string,
  boutiqueId: number,
  page: number,
  limit: number,
  category: string,
  sort: SortKey,
  query: string,
) {
  const params = new URLSearchParams({
    id: String(boutiqueId),
    tab: "products",
    page: String(page),
    limit: String(limit),
  });
  if (category !== "all") params.set("cat", category);
  if (query.trim()) params.set("q", query.trim());

  switch (sort) {
    case "asc":
      params.set("sort", "prix_asc");
      break;
    case "desc":
      params.set("sort", "prix_desc");
      break;
    case "popular":
      params.set("sort", "populaire");
      break;
    case "flash":
      params.set("offre", "1");
      break;
    case "new":
      params.set("reco", "nouveaux");
      break;
    default:
      params.set("sort", "recent");
      break;
  }

  return `${basePath}?${params.toString()}`;
}

// ─────────────────────────────────────────────────────────────────────────────
// Main
// ─────────────────────────────────────────────────────────────────────────────
export default function BoutiqueScreen({ boutique, onBack, onOpenProduct, onOpenConversations, onLogin }: Props) {
  const insets = useSafeAreaInsets();
  const { user, sessionId } = useAuth();
  const { t, language } = useI18n();
  const { displayCurrency, setDisplayCurrency } = useCurrency();
  const [activeTab, setActiveTab] = useState<TabKey>("home");
  const currency: Currency = displayCurrency;
  const [activeCat, setActiveCat] = useState<string>("all");
  const [activeSort, setActiveSort] = useState<SortKey>("recent");
  const [search, setSearch] = useState("");
  const [catalogQuery, setCatalogQuery] = useState("");
  const [following, setFollowing] = useState(false);
  const [followBusy, setFollowBusy] = useState(false);

  // Loading state for the first API page and subsequent real pages.
  const [bootLoading, setBootLoading] = useState(true);
  const [paginating, setPaginating] = useState(false);
  const [loadedPages, setLoadedPages] = useState(1);
  const [showLangModal, setShowLangModal] = useState(false);

  // Live boutique payload (real backend data)
  const [details, setDetails] = useState<ApiBoutiqueDetailResponse | null>(null);
  const numericId = useMemo(() => {
    const n = parseInt(String(boutique?.id ?? ""), 10);
    return Number.isFinite(n) && n > 0 ? n : 0;
  }, [boutique?.id]);

  useEffect(() => {
    let cancelled = false;
    if (numericId <= 0) {
      setDetails(null);
      setBootLoading(false);
      return;
    }
    setBootLoading(true);
    setLoadedPages(1);
    setDetails(null);
    (async () => {
      const path = boutiqueProductsPath(
        endpoints.stores.storeDetail.path,
        numericId,
        1,
        BOUTIQUE_PAGE_SIZE,
        activeCat,
        activeSort,
        catalogQuery,
      );
      const res = await apiGetJson<ApiBoutiqueDetailResponse>(path, { timeoutMs: 8000 });
      if (cancelled) return;
      if (res.ok && res.data?.success) {
        setDetails(res.data);
        setLoadedPages(1);
      }
      setBootLoading(false);
    })();
    return () => {
      cancelled = true;
    };
  }, [activeCat, activeSort, catalogQuery, numericId]);

  useEffect(() => {
    const timeout = setTimeout(() => setCatalogQuery(search.trim()), 300);
    return () => clearTimeout(timeout);
  }, [search]);

  const liveInfo = details?.info ?? null;

  // Sync follow state from backend
  useEffect(() => {
    if (liveInfo && typeof liveInfo.is_following === "boolean") {
      setFollowing(liveInfo.is_following);
    }
  }, [liveInfo]);

  const [followersCount, setFollowersCount] = useState<number>(0);
  useEffect(() => {
    if (liveInfo && typeof liveInfo.followers === "number") {
      setFollowersCount(liveInfo.followers);
    }
  }, [liveInfo]);

  const toggleFollow = useCallback(async () => {
    if (!user || !sessionId || numericId <= 0 || followBusy) return;
    setFollowBusy(true);
    const previous = following;
    const nextFollowing = !previous;
    const nextFollowerCount = Math.max(0, followersCount + (previous ? -1 : 1));
    setFollowing(!previous);
    setFollowersCount(nextFollowerCount);
    setDetails((current) => current?.info ? ({ ...current, info: { ...current.info, is_following: nextFollowing, followers: nextFollowerCount } }) : current);
    try {
      const res = await apiPostJson<{ success: boolean; is_following?: boolean; followers_count?: number }>(
        endpoints.social.followBoutique.path,
        { boutique_id: numericId },
        { sessionId, timeoutMs: 8000 }
      );
      if (!res.ok || !res.data?.success) {
        // rollback
        setFollowing(previous);
        setFollowersCount((c) => c + (previous ? 1 : -1));
        setDetails((current) => current?.info ? ({ ...current, info: { ...current.info, is_following: previous, followers: followersCount } }) : current);
      } else {
        if (typeof res.data.is_following === "boolean") setFollowing(res.data.is_following);
        if (typeof res.data.followers_count === "number") setFollowersCount(res.data.followers_count);
        if (typeof res.data.followers_count === "number" || typeof res.data.is_following === "boolean") {
          setDetails((current) => current?.info ? ({
            ...current,
            info: {
              ...current.info,
              is_following: typeof res.data.is_following === "boolean" ? res.data.is_following : nextFollowing,
              followers: typeof res.data.followers_count === "number" ? res.data.followers_count : nextFollowerCount,
            },
          }) : current);
        }
      }
    } catch {
      setFollowing(previous);
      setFollowersCount((c) => c + (previous ? 1 : -1));
      setDetails((current) => current?.info ? ({ ...current, info: { ...current.info, is_following: previous, followers: followersCount } }) : current);
    } finally {
      setFollowBusy(false);
    }
  }, [user, sessionId, numericId, followBusy, following, followersCount]);

  const liveName = liveInfo?.name || liveInfo?.nom_boutique || boutique.name;
  const liveCover = liveInfo?.banner_url || liveInfo?.logo_url || boutique.coverImage || "";
  const liveLogo = liveInfo?.logo_url || null;
  const liveAvatarMark = (liveName || "B").trim().charAt(0).toUpperCase();
  const liveHandle = `@${slugifyHandle(liveName)}`;
  const liveRating = liveInfo?.avg_rating && liveInfo.avg_rating > 0
    ? liveInfo.avg_rating.toFixed(1)
    : (boutique.rating ? boutique.rating.toFixed(1) : "0.0");
  const liveReviewCount = liveInfo?.review_count ?? 0;
  const liveFollowers = followersCount;
  const liveProductCount = details?.total_products ?? boutique.products ?? 0;
  const liveJoinedAt = formatJoinDate(liveInfo?.date_creation, language === "fr" ? "fr-FR" : language);
  const hasVerifiedBoutique = liveInfo?.verified === true;
  const liveTabs = useMemo(
    () => [
      { key: "home" as const, label: t("tabs.home") || "Accueil" },
      { key: "products" as const, label: "Produits" },
      { key: "about" as const, label: "À propos" },
      { key: "reviews" as const, label: "Avis", suffix: liveReviewCount > 0 ? `(${compactNumber(liveReviewCount)})` : undefined },
      { key: "policies" as const, label: "Politiques" },
    ],
    [liveReviewCount, t]
  );
  const liveCategories = useMemo<CategoryChip[]>(() => {
    const cats = (liveInfo?.categories ?? [])
      .filter((cat) => cat?.id && cat?.name)
      .map((cat) => ({ id: String(cat.id), label: `${cat.name}${cat.count ? ` (${cat.count})` : ""}` }));
    return [{ id: "all", label: "Toutes" }, ...cats];
  }, [liveInfo?.categories]);
  const liveSocials = useMemo<SocialChip[]>(() => {
    return (liveInfo?.socials ?? [])
      .filter((soc) => !!soc?.url)
      .map((soc, index) => ({
        key: `${soc.name || "social"}-${index}`,
        label: soc.name || "Réseau",
        icon: socialIconFor(soc.name, soc.icon),
        tint: socialTintFor(soc.name),
      }));
  }, [liveInfo?.socials]);
  const liveReassurance = useMemo(() => {
    const rows: Array<{ icon: keyof typeof Ionicons.glyphMap; title: string; hint: string; tint: string }> = [];
    if (liveReviewCount > 0) {
      rows.push({ icon: "star-outline", title: "Avis clients", hint: `${liveRating}/5 sur ${liveReviewCount.toLocaleString("fr-FR")} avis`, tint: "#F59E0B" });
    }
    if (liveInfo?.shipping_policy) {
      rows.push({ icon: "cube-outline", title: "Livraison", hint: liveInfo.shipping_policy, tint: "#3B82F6" });
    }
    if (liveInfo?.address) {
      rows.push({ icon: "location-outline", title: "Adresse boutique", hint: liveInfo.address, tint: "#22C55E" });
    }
    return rows.slice(0, 3);
  }, [liveInfo?.address, liveInfo?.shipping_policy, liveRating, liveReviewCount]);

  const liveStatCards = useMemo(() => {
    return [
      { key: "visible", label: "Produits visibles", value: liveProductCount.toLocaleString("fr-FR"), hint: "Total" },
      { key: "offers", label: "Offres actives", value: String((details?.products ?? []).filter((p) => !!p.has_offer || (!!p.old_price && p.old_price !== "0")).length), hint: "En ce moment" },
      { key: "rating", label: "Top notes", value: `${liveRating}/5`, hint: `${liveReviewCount} avis` },
      { key: "members", label: "Abonnés", value: compactNumber(liveFollowers), hint: "Communauté" },
      { key: "channels", label: "Réseaux", value: String(liveSocials.length), hint: "Liens actifs" },
    ];
  }, [liveProductCount, liveRating, liveReviewCount, liveFollowers, details?.products, liveSocials.length]);

  const liveFlashItems = useMemo<FlashItem[]>(() => {
    const apiProducts = details?.products ?? [];
    if (apiProducts.length === 0) return [];
    return apiProducts.map((p, idx) => {
      const productCurrency = normalizeCurrency(p.currency);
      const price = parseApiMoney(p.price);
      const oldPrice = parseApiMoney(p.old_price) || price;
      const discount = oldPrice > price && oldPrice > 0
        ? Math.max(0, Math.round(((oldPrice - price) / oldPrice) * 100))
        : 0;
      const wholesalePrice = parseFloat(String(p.wholesale_price ?? "").replace(",", ".")) || 0;
      const offerEndAt = p.offer_end_at ?? null;
      const offerEndTimestamp = parseOfferEnd(offerEndAt);
      const offerIsCurrent = offerEndTimestamp <= 0 || offerEndTimestamp > Date.now();
      return {
        id: String(p.id ?? idx),
        cat: liveInfo?.category || boutique.category || "Boutique",
        catId: p.cat_id ? String(p.cat_id) : undefined,
        title: p.name || `Produit ${idx + 1}`,
        rating: p.rating || 0,
        reviews: p.reviews || 0,
        price,
        oldPrice,
        currency: productCurrency,
        source: oldPrice || price,
        discount,
        image: p.image || "",
        images: (p.images && p.images.length > 0) ? p.images : (p.image ? [p.image] : undefined),
        badge: p.recommande ? "TOP" : (p.is_new ? "NEW" : undefined),
        hasOffer: (!!p.has_offer || discount > 0) && offerIsCurrent,
        offerEndAt,
        hasWholesale: !!p.has_wholesale,
        wholesaleMinQty: Number(p.wholesale_min_qty || 0),
        wholesalePrice,
        wholesaleDiscount: Number(p.wholesale_discount || 0),
      } as FlashItem;
    });
  }, [details?.products, liveInfo?.category, boutique.category]);

  // Split: products in flash offers vs all
  const liveFlashOffers = useMemo<FlashItem[]>(
    () => liveFlashItems.filter((p) => !!p.hasOffer),
    [liveFlashItems]
  );
  const liveAllProducts = liveFlashItems;

  // Ownership: hide Follow/Message when current vendor opens his own boutique
  const isOwner = useMemo(() => {
    if (!user) return false;
    const ownerId = liveInfo?.owner_id ?? null;
    if (ownerId && user.id === ownerId) return true;
    if (numericId > 0 && user.boutique_id && Number(user.boutique_id) === numericId) return true;
    return false;
  }, [user, liveInfo?.owner_id, numericId]);

  // Pulse for skeletons
  const pulse = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    const loop = Animated.loop(
      Animated.sequence([
        Animated.timing(pulse, { toValue: 1, duration: 700, easing: Easing.linear, useNativeDriver: true }),
        Animated.timing(pulse, { toValue: 0, duration: 700, easing: Easing.linear, useNativeDriver: true }),
      ])
    );
    loop.start();
    return () => loop.stop();
  }, [pulse]);
  const skeletonOpacity = pulse.interpolate({ inputRange: [0, 1], outputRange: [0.35, 0.85] });

  const flashOfferEndAt = useMemo(() => {
    const futureOffers = liveFlashOffers
      .map((item) => ({ value: item.offerEndAt || null, timestamp: parseOfferEnd(item.offerEndAt) }))
      .filter((item) => item.timestamp > Date.now())
      .sort((a, b) => a.timestamp - b.timestamp);
    return futureOffers[0]?.value || null;
  }, [liveFlashOffers]);
  const cd = useCountdown(flashOfferEndAt);

  // Load the next server page when the catalogue viewport reaches its end.
  const onScroll = (e: any) => {
    if (paginating || bootLoading || liveAllProducts.length === 0 || numericId <= 0) return;
    const { layoutMeasurement, contentOffset, contentSize } = e.nativeEvent;
    if (layoutMeasurement.height + contentOffset.y >= contentSize.height - 80) {
      const totalProducts = Number(details?.total_products ?? 0);
      if (totalProducts <= 0 || loadedPages * BOUTIQUE_PAGE_SIZE >= totalProducts) return;
      const nextPage = loadedPages + 1;
      setPaginating(true);
      void (async () => {
        const path = boutiqueProductsPath(
          endpoints.stores.storeDetail.path,
          numericId,
          nextPage,
          BOUTIQUE_PAGE_SIZE,
          activeCat,
          activeSort,
          catalogQuery,
        );
        const res = await apiGetJson<ApiBoutiqueDetailResponse>(path, { timeoutMs: 8000 });
        if (res.ok && res.data?.success) {
          setDetails((current) => ({
            ...current,
            ...res.data,
            info: res.data.info ?? current?.info,
            products: [...(current?.products ?? []), ...(res.data.products ?? [])],
          }));
          setLoadedPages(nextPage);
        }
        setPaginating(false);
      })();
    }
  };

  // Build the visible product list from backend products only.
  const paginatedProducts = useMemo<FlashItem[]>(() => {
    const query = search.trim().toLowerCase();
    let source = activeCat === "all" ? liveAllProducts : liveAllProducts.filter((p) => p.catId === activeCat);
    if (query) source = source.filter((p) => p.title.toLowerCase().includes(query));
    const sorted = [...source];
    if (activeSort === "asc") sorted.sort((a, b) => a.price - b.price);
    if (activeSort === "desc") sorted.sort((a, b) => b.price - a.price);
    if (activeSort === "popular") sorted.sort((a, b) => b.reviews - a.reviews || b.rating - a.rating);
    if (activeSort === "flash") sorted.sort((a, b) => Number(!!b.hasOffer) - Number(!!a.hasOffer));
    if (activeSort === "new") sorted.sort((a, b) => Number(b.badge === "NEW") - Number(a.badge === "NEW"));
    return sorted;
  }, [activeCat, activeSort, liveAllProducts, search]);

  const handleOpenProduct = (item: FlashItem) => {
    if (!onOpenProduct) return;
    const numericId = parseInt(String(item.id).replace(/\D/g, ""), 10) || 0;
    const sourceCurrency = normalizeCurrency(item.currency);
    const detailPrice = formatMoney(item.price, sourceCurrency, currency);
    const detailOldPrice = item.oldPrice && item.oldPrice > item.price
      ? formatMoney(item.oldPrice, sourceCurrency, currency)
      : undefined;
    const imgs = (item.images && item.images.length > 0) ? item.images : (item.image ? [item.image] : []);
    const p: any = {
      id: String(numericId || item.id),
      product_id: numericId,
      name: item.title,
      title: item.title,
      price: detailPrice,
      priceValue: item.price,
      currency: sourceCurrency,
      old_price: detailOldPrice,
      oldPrice: detailOldPrice,
      oldPriceValue: item.oldPrice,
      image: item.image,
      images: imgs,
      rating: item.rating,
      ratingCount: item.reviews,
      reviews: item.reviews,
      category: item.cat,
      boutiqueName: liveName,
      hasOffer: item.hasOffer,
      offerEndAt: item.offerEndAt,
      hasWholesale: item.hasWholesale,
      wholesaleMinQty: item.wholesaleMinQty,
      wholesalePrice: item.wholesalePrice,
      wholesaleDiscount: item.wholesaleDiscount,
    };
    onOpenProduct(p as Product);
  };

  const filteredFlash = useMemo(() => {
    const source = liveFlashItems;
    const byCategory = activeCat === "all" ? source : source.filter((p) => p.catId === activeCat);
    if (!search.trim()) return byCategory;
    const q = search.trim().toLowerCase();
    return byCategory.filter((p) => p.title.toLowerCase().includes(q));
  }, [activeCat, search, liveFlashItems]);
  const recommendedProducts = useMemo(
    () => liveAllProducts.slice(0, 12),
    [liveAllProducts]
  );
  const liveBulkItems = useMemo<BulkItem[]>(() => {
    return liveFlashItems
      .filter((p) => p.hasWholesale)
      .map((p) => ({
        id: p.id,
        title: p.title,
        qty: p.wholesaleMinQty && p.wholesaleMinQty > 0 ? `Dès ${p.wholesaleMinQty}` : "Prix gros",
        discount: p.wholesaleDiscount && p.wholesaleDiscount > 0 ? p.wholesaleDiscount : p.discount,
        fromPrice: p.wholesalePrice && p.wholesalePrice > 0 ? p.wholesalePrice : p.price,
        oldPrice: p.oldPrice > p.price ? p.oldPrice : p.price,
        currency: p.currency,
        image: p.image,
        product: p,
      }));
  }, [liveFlashItems]);
  const dynamicReviews = useMemo(() => {
    return (details?.reviews ?? []).filter((review) => review?.comment || review?.name);
  }, [details?.reviews]);
  const showNoProducts = !bootLoading && (activeTab === "home" || activeTab === "products") && liveAllProducts.length === 0;

  return (
    <SafeAreaView edges={["top", "left", "right"]} style={s.safe}>
      {/* Top app bar — Row 1 : back + full-width search + camera */}
      <View style={s.topBar}>
        <View style={s.topRow1}>
          <Pressable onPress={onBack} accessibilityRole="button" style={s.iconBtn}>
            <Ionicons name="chevron-back" size={18} color="#F8FAFC" />
          </Pressable>
          <View style={s.topSearchFull}>
            <Ionicons name="search" size={13} color="#94A3B8" />
            <TextInput
              value={search}
              onChangeText={setSearch}
              placeholder="Rechercher un produit, une marque..."
              placeholderTextColor="#64748B"
              style={s.topSearchInput}
            />
            <Pressable style={s.searchSubmitBtn} accessibilityRole="button">
              <Ionicons name="camera-outline" size={13} color="#FFFFFF" />
            </Pressable>
          </View>
          {/* Inline currency switch (USD / EUR / CDF) */}
          <View style={s.topCurPills}>
            {DISPLAY_CURRENCY_OPTIONS.map(({ code: c }) => (
              <Pressable
                key={c}
                onPress={() => setDisplayCurrency(c)}
                style={[s.topCurPill, currency === c && s.topCurPillActive]}
              >
                <Text style={[s.topCurPillTxt, currency === c && s.topCurPillTxtActive]}>{c}</Text>
              </Pressable>
            ))}
          </View>
        </View>
      </View>

      <ScrollView
        style={{ flex: 1 }}
        contentContainerStyle={[s.scroll, { paddingBottom: 80 + insets.bottom }]}
        showsVerticalScrollIndicator={false}
        onScroll={onScroll}
        scrollEventThrottle={120}
      >
        {/* Boutique supplier hero - aligned with marketplace supplier page */}
        <View style={s.supplierHeroCard}>
          {liveCover ? <Image source={{ uri: liveCover }} style={s.supplierHeroImage} resizeMode="cover" /> : null}
          <LinearGradient colors={["rgba(2,6,23,0.20)", "rgba(2,6,23,0.88)"]} style={s.supplierHeroOverlay} />
          <View style={s.supplierHeroContent}>
            <View style={s.supplierHeroLeft}>
              <View style={s.supplierLogoWrap}>
                {liveLogo ? (
                  <Image source={{ uri: liveLogo }} style={s.supplierLogoImage} resizeMode="cover" />
                ) : (
                  <View style={s.supplierLogoFallback}>
                    <Text style={s.supplierLogoInitial}>{liveAvatarMark}</Text>
                    <Text style={s.supplierLogoSub}>NOURU</Text>
                  </View>
                )}
              </View>
              <View style={s.supplierRatingBox}>
                <Ionicons name="star-outline" size={18} color="#FACC15" />
                <Text style={s.supplierRatingValue}>{liveRating}/5</Text>
                <Text style={s.supplierRatingHint}>{liveReviewCount} avis</Text>
              </View>
            </View>

            <View style={s.supplierHeroMain}>
              <View style={s.supplierNameRow}>
                <Text style={s.supplierName} numberOfLines={1}>{liveName}</Text>
                {hasVerifiedBoutique ? <Ionicons name="checkmark-circle" size={20} color="#8B5CF6" /> : null}
              </View>
              {liveInfo?.category ? (
                <View style={s.supplierCategoryPill}>
                  <Ionicons name="shield-checkmark-outline" size={13} color="#E5E7EB" />
                  <Text style={s.supplierCategoryText}>{liveInfo.category}</Text>
                </View>
              ) : null}
              <View style={s.supplierStatsRow}>
                <View style={s.supplierStatItem}>
                  <Ionicons name="cube-outline" size={23} color="#F8FAFC" />
                  <Text style={s.supplierStatValue}>{liveProductCount.toLocaleString("fr-FR")}</Text>
                  <Text style={s.supplierStatLabel}>Produits</Text>
                </View>
                <View style={s.supplierStatItem}>
                  <Ionicons name="person-outline" size={23} color="#F8FAFC" />
                  <Text style={s.supplierStatValue}>{compactNumber(liveFollowers)}</Text>
                  <Text style={s.supplierStatLabel}>Abonn?s</Text>
                </View>
                <View style={s.supplierStatItem}>
                  <Ionicons name="share-social-outline" size={23} color="#F8FAFC" />
                  <Text style={s.supplierStatValue}>{liveSocials.length}</Text>
                  <Text style={s.supplierStatLabel}>R?seaux</Text>
                </View>
              </View>
            </View>

            <View style={s.supplierHeroRight}>
              {!isOwner ? (
                user ? (
                  <View style={s.supplierCtaRow}>
                    <Pressable onPress={toggleFollow} disabled={followBusy} style={[s.supplierFollowBtn, { opacity: followBusy ? 0.8 : 1 }]}>
                      <Ionicons name={following ? "heart" : "heart-outline"} size={17} color="#FFFFFF" />
                      <Text style={s.supplierFollowTxt}>{following ? "Suivi" : "Suivre"}</Text>
                    </Pressable>
                    <Pressable accessibilityRole="button" onPress={() => onOpenConversations?.(boutique)} style={s.supplierContactBtn}>
                      <Ionicons name="chatbubble-ellipses-outline" size={17} color="#FFFFFF" />
                      <Text style={s.supplierContactTxt}>Contacter</Text>
                    </Pressable>
                  </View>
                ) : (
                  <Pressable accessibilityRole="button" onPress={() => onLogin?.()} style={s.supplierContactBtn}>
                    <Ionicons name="log-in-outline" size={17} color="#FFFFFF" />
                    <Text style={s.supplierContactTxt}>Se connecter</Text>
                  </Pressable>
                )
              ) : null}
              <View style={s.supplierMetaLine}>
                <Ionicons name="location-outline" size={15} color="#F8FAFC" />
                <Text style={s.supplierMetaText} numberOfLines={1}>{liveInfo?.city || boutique.city || "Adresse boutique"}</Text>
              </View>
              {liveJoinedAt ? (
                <View style={s.supplierMetaLine}>
                  <Ionicons name="calendar-outline" size={15} color="#F8FAFC" />
                  <Text style={s.supplierMetaText}>Membre depuis {liveJoinedAt}</Text>
                </View>
              ) : null}
            </View>
          </View>
        </View>

        {/* Tabs */}
        <View style={s.tabsRow}>
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ paddingHorizontal: 6 }}>
            {liveTabs.map((t) => {
              const isActive = activeTab === t.key;
              return (
                <Pressable key={t.key} onPress={() => setActiveTab(t.key)} style={s.tabBtn}>
                  <View style={s.tabIconRow}>
                    <Ionicons
                      name={tabIcon(t.key)}
                      size={12}
                      color={isActive ? "#A855F7" : "#94A3B8"}
                    />
                    <Text style={[s.tabLbl, isActive && s.tabLblActive]}>{t.label}{t.suffix ? <Text style={s.tabLblSuffix}>{` ${t.suffix}`}</Text> : null}</Text>
                  </View>
                  {isActive ? <View style={s.tabUnderline} /> : <View style={s.tabUnderlineGhost} />}
                </Pressable>
              );
            })}
          </ScrollView>
        </View>

        {/* Categories and sort only on product tab */}
        {activeTab === "products" ? (
        <>
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={s.catChipsRow}>
          {liveCategories.map((c) => (
            <Pressable
              key={c.id}
              onPress={() => setActiveCat(c.id)}
              style={[s.catChip, activeCat === c.id && s.catChipActive]}
            >
              <Text style={[s.catChipTxt, activeCat === c.id && s.catChipTxtActive]}>{c.label}</Text>
            </Pressable>
          ))}
        </ScrollView>

        {/* Sort row */}
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={s.sortRow}>
          {SORTS.map((so) => {
            const isActive = activeSort === so.key;
            const tone =
              so.pillTone === "danger"
                ? { bg: "rgba(239,68,68,0.16)", border: "rgba(239,68,68,0.45)", txt: "#EF4444" }
                : so.pillTone === "warning"
                ? { bg: "rgba(245,158,11,0.16)", border: "rgba(245,158,11,0.45)", txt: "#F59E0B" }
                : { bg: isActive ? "rgba(124,58,237,0.16)" : "rgba(148,163,184,0.08)", border: isActive ? "rgba(124,58,237,0.45)" : "rgba(148,163,184,0.20)", txt: isActive ? "#A855F7" : "#CBD5E1" };
            return (
              <Pressable
                key={so.key}
                onPress={() => setActiveSort(so.key)}
                style={[s.sortPill, { backgroundColor: tone.bg, borderColor: tone.border }]}
              >
                <Text style={[s.sortPillTxt, { color: tone.txt }]}>{so.label}</Text>
                {so.icon ? <Ionicons name={so.icon} size={11} color={tone.txt} /> : null}
                {so.key === "new" ? <View style={s.newBadge}><Text style={s.newBadgeTxt}>NEW</Text></View> : null}
              </Pressable>
            );
          })}
        </ScrollView>
        </>
        ) : null}

        {showNoProducts ? (
          <View style={s.emptyBoutiqueCard}>
            <View style={s.emptyBoutiqueIcon}>
              <Ionicons name={isOwner ? "add-circle-outline" : "cube-outline"} size={24} color="#A855F7" />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={s.emptyBoutiqueTitle}>
                {isOwner ? "Votre boutique est presque prête" : "Aucun produit publié"}
              </Text>
              <Text style={s.emptyBoutiqueText}>
                {isOwner
                  ? "Publiez vos premiers produits, ajoutez un logo et une bannière pour rendre votre boutique complète et attractive."
                  : "Cette boutique n'a pas encore publié de produits. Revenez bientôt ou contactez le fournisseur."}
              </Text>
            </View>
          </View>
        ) : null}

        {/* OFFRES FLASH */}
        {(activeTab === "home" || activeTab === "products") && !showNoProducts && (bootLoading || liveFlashOffers.length > 0) ? (
        <View style={s.sectionCard}>
          <View style={s.sectionHeader}>
            <View style={s.sectionTitleWrap}>
              <View style={s.flashBolt}>
                <Ionicons name="flash" size={12} color="#FFFFFF" />
              </View>
              <View>
                <Text style={s.sectionTitle}>
                  OFFRES <Text style={{ color: "#EF4444" }}>FLASH</Text>
                </Text>
                <Text style={s.sectionHint}>Des offres limitées dans le temps. Ne manquez pas !</Text>
              </View>
            </View>
            {flashOfferEndAt ? <View style={s.timerWrap}>
              <Text style={s.timerHint}>Fin dans :</Text>
              <View style={s.timerCells}>
                <TimerCell value={pad(cd.h)} label="Heures" />
                <TimerCell value={pad(cd.m)} label="Minutes" />
                <TimerCell value={pad(cd.s)} label="Secondes" />
              </View>
              <Ionicons name="flash" size={20} color="#EF4444" />
            </View> : null}
          </View>

          {/* Skeleton or list */}
          {bootLoading ? (
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8, paddingVertical: 6 }}>
              {[0, 1, 2, 3].map((i) => <SkeletonCard key={i} opacity={skeletonOpacity} />)}
            </ScrollView>
          ) : (
            <View style={s.flashGridWrap}>
              <Pressable style={s.gridArrow}><Ionicons name="chevron-back" size={14} color="#CBD5E1" /></Pressable>
              <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8 }}>
                {liveFlashOffers.map((p) => (
                  <FlashCard key={p.id} item={p} currency={currency} onOpen={() => handleOpenProduct(p)} />
                ))}
              </ScrollView>
              <Pressable style={s.gridArrow}><Ionicons name="chevron-forward" size={14} color="#CBD5E1" /></Pressable>
            </View>
          )}
        </View>
        ) : null}

        {/* Avis section */}
        {activeTab === "reviews" ? (
        <View style={s.sectionCard}>
          <View style={s.reviewHead}>
            <View>
              <Text style={s.reviewTitle}>Avis des clients</Text>
              <Text style={s.reviewHint}>{liveReviewCount > 0 ? `Basé sur ${liveReviewCount.toLocaleString("fr-FR")} avis` : "Aucun avis publié pour le moment"}</Text>
            </View>
            <View style={s.reviewScoreWrap}>
              <Text style={s.reviewScore}>{liveRating}</Text>
              <Text style={s.reviewScoreSlash}>/5</Text>
            </View>
            <View style={{ flex: 1 }} />
          </View>
          {dynamicReviews.length > 0 ? (
            <View style={s.reviewItemsRow}>
              {dynamicReviews.map((r, index) => (
              <View key={`review-${r.id ?? index}`} style={s.reviewItem}>
                {r.avatar_url ? (
                  <Image source={{ uri: r.avatar_url }} style={s.reviewAvatar} />
                ) : (
                  <View style={[s.reviewAvatar, s.reviewAvatarFallback]}>
                    <Text style={s.reviewAvatarFallbackTxt}>{(r.name || "C").trim().charAt(0).toUpperCase()}</Text>
                  </View>
                )}
                <View style={{ flex: 1 }}>
                  <View style={s.reviewItemHead}>
                    <Text style={s.reviewName}>{r.name || "Client NOURU"}</Text>
                    <Text style={s.reviewTime}>{r.date || ""}</Text>
                  </View>
                  <Text style={s.starsRowReview}>{"★".repeat(Math.max(1, Math.min(5, Math.round(r.rating || 5))))}</Text>
                  <Text style={s.reviewText} numberOfLines={2}>{r.comment || "Avis publié."}</Text>
                </View>
              </View>
              ))}
            </View>
          ) : (
            <Text style={s.sectionHint}>Les avis réels de cette boutique s'afficheront ici dès que les clients auront commandé.</Text>
          )}
        </View>
        ) : null}

        {/* PRODUITS EN GROS */}
        {(activeTab === "home" || activeTab === "products") && liveBulkItems.length > 0 ? (
        <View style={s.sectionCard}>
          <View style={s.bulkHead}>
            <View>
              <Text style={s.sectionTitle}>PRODUITS EN GROS</Text>
              <Text style={s.sectionHint}>Prix dégressifs publiés par {liveName}</Text>
            </View>
            <Pressable style={s.seeAllBtn}>
              <Text style={s.seeAllTxt}>Voir tout</Text>
            </Pressable>
          </View>
          {bootLoading ? (
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 6, paddingVertical: 4 }}>
              {[0, 1, 2, 3, 4].map((i) => <SkeletonBulkCard key={i} opacity={skeletonOpacity} />)}
            </ScrollView>
          ) : (
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 6 }}>
              {liveBulkItems.map((b) => (
                <BulkCard key={b.id} item={b} currency={currency} onOpen={b.product ? () => handleOpenProduct(b.product!) : undefined} />
              ))}
              <Pressable style={[s.gridArrow, { alignSelf: "center" }]}>
                <Ionicons name="chevron-forward" size={14} color="#CBD5E1" />
              </Pressable>
            </ScrollView>
          )}
        </View>
        ) : null}

        {/* Recommandes par le fournisseur */}
        {(activeTab === "home" || activeTab === "products") && recommendedProducts.length > 0 ? (
        <View style={s.sectionCard}>
          <View style={s.bulkHead}>
            <View>
              <Text style={s.sectionTitle}>PRODUITS EN <Text style={{ color: "#A855F7" }}>VEDETTE</Text></Text>
              <Text style={s.sectionHint}>Sélection mise en avant par {liveName}</Text>
            </View>
            <Pressable style={s.seeAllBtn}>
              <Text style={s.seeAllTxt}>Voir tout</Text>
            </Pressable>
          </View>
          {bootLoading ? (
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8, paddingVertical: 6 }}>
              {[0, 1, 2, 3].map((i) => <SkeletonCard key={i} opacity={skeletonOpacity} />)}
            </ScrollView>
          ) : (
            <View style={s.featuredGrid}>
              {recommendedProducts.map((p) => (
                <View key={`reco-${p.id}`} style={s.featuredGridCell}>
                  <FlashCard item={p} currency={currency} onOpen={() => handleOpenProduct(p)} />
                </View>
              ))}
            </View>
          )}
        </View>
        ) : null}

        {/* About tab content */}
        {activeTab === "about" ? (
          <View style={s.sectionCard}>
            <Text style={s.sectionTitle}>À PROPOS DE {liveName.toUpperCase()}</Text>
            <Text style={s.sectionHint}>
              {liveInfo?.about || liveInfo?.description || "Cette boutique n'a pas encore ajouté de présentation. Les informations complètes s'afficheront ici dès qu'elles seront publiées."}
            </Text>
            <View style={{ height: 8 }} />
            {liveInfo?.address || liveInfo?.phone || liveInfo?.email ? (
              <>
                <Text style={s.sectionTitle}>COORDONNÉES</Text>
                {liveInfo?.address ? <Text style={s.sectionHint}>Adresse : {liveInfo.address}</Text> : null}
                {liveInfo?.phone ? <Text style={s.sectionHint}>Téléphone : {liveInfo.phone}</Text> : null}
                {liveInfo?.email ? <Text style={s.sectionHint}>E-mail : {liveInfo.email}</Text> : null}
              </>
            ) : null}
          </View>
        ) : null}

        {/* Policies tab content */}
        {activeTab === "policies" ? (
          <View style={s.sectionCard}>
            <Text style={s.sectionTitle}>POLITIQUES BOUTIQUE</Text>
            {[
              { t: "Livraison", h: liveInfo?.shipping_policy || "Politique de livraison non renseignée." },
              { t: "Retour & remboursement", h: liveInfo?.refund_policy || "Politique de retour/remboursement non renseignée." },
              { t: "Annulation", h: liveInfo?.cancel_policy || "Politique d'annulation non renseignée." },
            ].map((p) => (
              <View key={p.t} style={{ paddingVertical: 6, borderBottomWidth: 1, borderBottomColor: "rgba(148,163,184,0.10)" }}>
                <Text style={[s.sectionTitle, { fontSize: 11 }]}>{p.t}</Text>
                <Text style={s.sectionHint}>{p.h}</Text>
              </View>
            ))}
          </View>
        ) : null}

        {/* More products with pagination */}
        {activeTab === "products" && !showNoProducts ? (
        <View style={s.sectionCard}>
          <View style={s.bulkHead}>
            <View>
              <Text style={s.sectionTitle}>PLUS DE PRODUITS</Text>
              <Text style={s.sectionHint}>{liveProductCount.toLocaleString("fr-FR")} produit(s) publié(s)</Text>
            </View>
            <Pressable style={s.seeAllBtn}>
              <Text style={s.seeAllTxt}>Voir tout</Text>
            </Pressable>
          </View>
          <View style={s.moreGrid}>
            {paginatedProducts.map((item) => (
              <View key={item.id} style={s.moreGridCell}>
                <FlashCard item={item} currency={currency} onOpen={() => handleOpenProduct(item)} />
              </View>
            ))}
          </View>
        </View>
        ) : null}

        {/* Bottom paginating loader */}
        {paginating ? (
          <View style={s.paginatingRow}>
            <View style={s.paginatingDot} />
            <View style={[s.paginatingDot, { opacity: 0.6 }]} />
            <View style={[s.paginatingDot, { opacity: 0.3 }]} />
            <Text style={s.paginatingTxt}>Chargement de plus de produits…</Text>
          </View>
        ) : liveProductCount > 0 && loadedPages * BOUTIQUE_PAGE_SIZE >= liveProductCount ? (
          <View style={s.paginatingRow}>
            <Text style={s.paginatingTxt}>Vous avez vu tous les produits ✓</Text>
          </View>
        ) : null}
      </ScrollView>

      {/* Currency picker modal */}
      <Modal visible={showLangModal} transparent animationType="fade" onRequestClose={() => setShowLangModal(false)}>
        <Pressable style={s.modalBackdrop} onPress={() => setShowLangModal(false)}>
          <Pressable style={s.modalCard} onPress={() => {}}>
            <Text style={s.modalTitle}>Devise d'affichage</Text>
            {DISPLAY_CURRENCY_OPTIONS.map(({ code: c }) => (
              <Pressable
                key={c}
                onPress={() => { setDisplayCurrency(c); setShowLangModal(false); }}
                style={[s.modalRow, currency === c && s.modalRowActive]}
              >
                <Text style={s.modalRowTxt}>{c} - {CURRENCY_LABELS[c]}</Text>
                {currency === c ? <Ionicons name="checkmark-circle" size={16} color="#A855F7" /> : null}
              </Pressable>
            ))}
          </Pressable>
        </Pressable>
      </Modal>
    </SafeAreaView>
  );
}

// ─────────────────────────────────────────────────────────────────────────────
// Small components
// ─────────────────────────────────────────────────────────────────────────────
function TimerCell({ value, label }: { value: string; label: string }) {
  return (
    <View style={s.timerCell}>
      <Text style={s.timerVal}>{value}</Text>
      <Text style={s.timerLbl}>{label}</Text>
    </View>
  );
}

function FlashCard({ item, currency, onOpen }: { item: FlashItem; currency: Currency; onOpen: () => void }) {
  const favoritesCtx = useFavorites();
  const [fallbackFlashEndAt] = useState(() => new Date(Date.now() + 120000).toISOString());
  const offerCountdown = useCountdown(item.offerEndAt || fallbackFlashEndAt);
  const numericId = parseInt(String(item.id), 10);
  const canFavorite = Number.isFinite(numericId) && numericId > 0;
  const isFav = canFavorite ? favoritesCtx.isFavorite(numericId) : false;
  const handleFav = (e: any) => {
    e?.stopPropagation?.();
    if (canFavorite) favoritesCtx.toggle(numericId);
  };
  return (
    <Pressable onPress={onOpen} style={s.fcard}>
      <View style={s.fcardImageWrap}>
        {item.image ? (
          <Image source={{ uri: item.image }} style={s.fcardImage} />
        ) : (
          <View style={s.fcardImageFallback}>
            <Ionicons name="image-outline" size={22} color="#94A3B8" />
          </View>
        )}
        {item.discount > 0 ? (
          <View style={s.fcardDiscount}>
            <Text style={s.fcardDiscountTxt}>-{item.discount}%</Text>
          </View>
        ) : null}
        {item.badge ? (
          <View style={s.fcardTop}>
            <Text style={s.fcardTopTxt}>{item.badge}</Text>
          </View>
        ) : null}
      </View>
      <Text style={s.fcardCat}>{item.cat}</Text>
      <Text numberOfLines={1} style={s.fcardTitle}>{item.title}</Text>
      <View style={s.fcardRatingRow}>
        <Ionicons name="star" size={9} color="#F59E0B" />
        <Text style={s.fcardRating}>{item.rating.toFixed(1)} ({item.reviews})</Text>
      </View>
      <View style={s.fcardPriceRow}>
        <Text style={s.fcardPrice}>{formatMoney(item.price, item.currency, currency)}</Text>
        {item.oldPrice > item.price ? <Text style={s.fcardOld}>{formatMoney(item.oldPrice, item.currency, currency)}</Text> : null}
      </View>
      {offerCountdown.active ? (
        <View style={s.fcardCountdownRow}>
          <Ionicons name="timer-outline" size={10} color="#FB7185" />
          <Text style={s.fcardCountdown}>02 min : {pad(offerCountdown.m)}:{pad(offerCountdown.s)}</Text>
        </View>
      ) : null}
      {item.source > item.price ? <Text style={s.fcardSrc}>Prix source : {formatMoney(item.source, item.currency, currency)}</Text> : null}
      <Pressable style={s.fcardCta}>
        <Ionicons name="cart-outline" size={11} color="#FFFFFF" />
        <Text style={s.fcardCtaTxt}>Ajouter au panier</Text>
      </Pressable>
      <View style={s.fcardActionRow}>
        <Pressable style={s.fcardAction}><Ionicons name="eye-outline" size={11} color="#94A3B8" /></Pressable>
        <Pressable style={s.fcardAction} onPress={handleFav}>
          <Ionicons
            name={isFav ? "heart" : "heart-outline"}
            size={11}
            color={isFav ? "#EC4899" : "#94A3B8"}
          />
        </Pressable>
        <Pressable style={s.fcardAction}><Ionicons name="share-social-outline" size={11} color="#94A3B8" /></Pressable>
      </View>
    </Pressable>
  );
}

function BulkCard({ item, currency, onOpen }: { item: BulkItem; currency: Currency; onOpen?: () => void }) {
  return (
    <Pressable accessibilityRole="button" onPress={onOpen} style={s.bcard}>
      <View style={s.bcardImageWrap}>
        {item.image ? (
          <Image source={{ uri: item.image }} style={s.bcardImage} />
        ) : (
          <View style={s.fcardImageFallback}>
            <Ionicons name="cube-outline" size={20} color="#94A3B8" />
          </View>
        )}
        {item.discount > 0 ? (
          <View style={s.bcardDiscount}>
            <Text style={s.fcardDiscountTxt}>-{item.discount}%</Text>
          </View>
        ) : null}
        <View style={s.bcardQty}>
          <Text style={s.bcardQtyTxt}>{item.qty}</Text>
        </View>
      </View>
      <Text numberOfLines={1} style={s.bcardTitle}>{item.title}</Text>
      <Text style={s.bcardFrom}>
        À partir de <Text style={s.bcardPrice}>{formatMoney(item.fromPrice, item.currency, currency)}</Text>{" "}
        <Text style={s.bcardOld}>{formatMoney(item.oldPrice, item.currency, currency)}</Text>
      </Text>
    </Pressable>
  );
}

function SkeletonCard({ opacity }: { opacity: Animated.AnimatedInterpolation<number> }) {
  return (
    <View style={s.fcard}>
      <Animated.View style={[s.skBlock, { height: 80, opacity }]} />
      <Animated.View style={[s.skLine, { width: "55%", opacity }]} />
      <Animated.View style={[s.skLine, { width: "85%", opacity }]} />
      <Animated.View style={[s.skLine, { width: "40%", opacity }]} />
      <Animated.View style={[s.skBlock, { height: 22, marginTop: 8, opacity }]} />
    </View>
  );
}

function SkeletonBulkCard({ opacity }: { opacity: Animated.AnimatedInterpolation<number> }) {
  return (
    <View style={s.bcard}>
      <Animated.View style={[s.skBlock, { height: 70, opacity }]} />
      <Animated.View style={[s.skLine, { width: "75%", opacity }]} />
      <Animated.View style={[s.skLine, { width: "55%", opacity }]} />
    </View>
  );
}

const CAROUSEL_SLIDES = [
  { id: "c1", img: "https://images.unsplash.com/photo-1607082348824-0a96f2a4b9da?auto=format&fit=crop&w=900&q=70", title: "Super Offres -70%", sub: "Sur des milliers de produits", accent: "#EC4899" },
  { id: "c2", img: "https://images.unsplash.com/photo-1607083206869-4c7672e72a8a?auto=format&fit=crop&w=900&q=70", title: "Livraison rapide", sub: "Partout dans le monde", accent: "#3B82F6" },
  { id: "c3", img: "https://images.unsplash.com/photo-1607082350899-7e105aa886ae?auto=format&fit=crop&w=900&q=70", title: "Rejoignez notre chaîne", sub: "Offres exclusives", accent: "#A855F7" },
  { id: "c4", img: "https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?auto=format&fit=crop&w=900&q=70", title: "Nouveautés Tech", sub: "Smartphones, laptops, audio", accent: "#22C55E" },
  { id: "c5", img: "https://images.unsplash.com/photo-1571781926291-c477ebfd024b?auto=format&fit=crop&w=900&q=70", title: "Beauté Premium", sub: "Marques certifiées", accent: "#F59E0B" },
];

function BannerCarousel({ slides, fallbackName, fallbackCategory, logo, storeName, verified }: { slides: string[]; fallbackName?: string; fallbackCategory?: string; logo?: string | null; storeName?: string; verified?: boolean }) {
  const [index, setIndex] = useState(0);
  const scrollRef = useRef<ScrollView>(null);
  const [width, setWidth] = useState(0);
  const items = slides.length > 0 ? slides : [""];

  useEffect(() => {
    if (!width || items.length <= 1) return;
    const id = setInterval(() => {
      setIndex((i) => {
        const next = (i + 1) % items.length;
        scrollRef.current?.scrollTo({ x: next * width, animated: true });
        return next;
      });
    }, 3500);
    return () => clearInterval(id);
  }, [width, items.length]);

  return (
    <View style={s.coverWrap} onLayout={(e) => setWidth(e.nativeEvent.layout.width)}>
      <ScrollView
        ref={scrollRef}
        horizontal
        pagingEnabled
        showsHorizontalScrollIndicator={false}
        onMomentumScrollEnd={(e) => {
          if (!width) return;
          setIndex(Math.round(e.nativeEvent.contentOffset.x / width));
        }}
      >
        {items.map((uri, i) => (
          <View key={`${uri || "blank"}-${i}`} style={{ width, height: 220 }}>
            {uri ? <Image source={{ uri }} style={s.cover} /> : null}
            {!uri ? (
              <LinearGradient
                colors={["#131A2C", "#221B3E", "#0B1020"]}
                start={{ x: 0, y: 0 }}
                end={{ x: 1, y: 1 }}
                style={[StyleSheet.absoluteFillObject, s.coverFallback]}
              >
                <View style={s.coverFallbackMark}>
                  <Text style={s.coverFallbackMarkTxt}>{(fallbackName || "B").trim().charAt(0).toUpperCase()}</Text>
                </View>
                <Text style={s.coverFallbackTitle} numberOfLines={1}>{fallbackName || "Boutique NOURU"}</Text>
                {fallbackCategory ? <Text style={s.coverFallbackSub} numberOfLines={1}>{fallbackCategory}</Text> : null}
              </LinearGradient>
            ) : null}
            <LinearGradient
              colors={["rgba(7,11,20,0)", "rgba(7,11,20,0.78)"]}
              style={StyleSheet.absoluteFillObject}
            />
          </View>
        ))}
      </ScrollView>
      {items.length > 1 ? (
        <View style={s.carouselDots} pointerEvents="none">
          {items.map((_, i) => (
            <View key={i} style={[s.carouselDot, i === index && s.carouselDotActive]} />
          ))}
        </View>
      ) : null}
      <View style={s.bannerStoreOverlay} pointerEvents="none">
        <View style={s.bannerAvatarCircle}>
          {logo ? (
            <Image source={{ uri: logo }} style={{ width: 48, height: 48, borderRadius: 24 }} resizeMode="cover" />
          ) : (
            <Text style={{ color: "#7C3AED", fontSize: 20, fontWeight: "900" }}>
              {(storeName || fallbackName || "B").trim().charAt(0).toUpperCase()}
            </Text>
          )}
        </View>
        <View style={{ flex: 1, gap: 2 }}>
          <View style={{ flexDirection: "row", alignItems: "center", gap: 5 }}>
            <Text style={{ color: "#FFFFFF", fontSize: 13, fontWeight: "900" }} numberOfLines={1}>
              {storeName || fallbackName || "Boutique"}
            </Text>
            {verified ? <Ionicons name="checkmark-circle" size={14} color="#A855F7" /> : null}
          </View>
          {fallbackCategory ? (
            <Text style={{ color: "#CBD5E1", fontSize: 10, fontWeight: "700" }}>{fallbackCategory}</Text>
          ) : null}
        </View>
      </View>
    </View>
  );
}

const _CAROUSEL_SLIDES_LEGACY = [];

function tabIcon(k: TabKey): keyof typeof Ionicons.glyphMap {
  switch (k) {
    case "home": return "home-outline";
    case "products": return "grid-outline";
    case "about": return "person-outline";
    case "reviews": return "heart-outline";
    case "policies": return "document-text-outline";
  }
}

function hexAlpha(hex: string, alpha: number): string {
  const m = hex.replace("#", "");
  const r = parseInt(m.slice(0, 2), 16);
  const g = parseInt(m.slice(2, 4), 16);
  const b = parseInt(m.slice(4, 6), 16);
  return `rgba(${r},${g},${b},${alpha})`;
}

// ─────────────────────────────────────────────────────────────────────────────
// Styles (compact mobile-first)
// ─────────────────────────────────────────────────────────────────────────────
const s = StyleSheet.create({
  safe: { flex: 1, backgroundColor: "#08070D" },
  scroll: { padding: 8, gap: 10 },

  supplierHeroCard: {
    minHeight: 176,
    borderRadius: 16,
    overflow: "hidden",
    position: "relative",
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.22)",
    backgroundColor: "#07111E",
  },
  supplierHeroImage: {
    ...StyleSheet.absoluteFillObject,
    width: "100%",
    height: "100%",
  },
  supplierHeroOverlay: {
    ...StyleSheet.absoluteFillObject,
  },
  supplierHeroContent: {
    flex: 1,
    minHeight: 176,
    padding: 12,
    flexDirection: "row",
    flexWrap: "wrap",
    alignItems: "center",
    gap: 10,
  },
  supplierHeroLeft: {
    width: 88,
    alignItems: "center",
    gap: 8,
  },
  supplierLogoWrap: {
    width: 76,
    height: 76,
    borderRadius: 38,
    backgroundColor: "#FFFFFF",
    alignItems: "center",
    justifyContent: "center",
    overflow: "hidden",
    shadowColor: "#000",
    shadowOpacity: 0.22,
    shadowRadius: 14,
    shadowOffset: { width: 0, height: 8 },
  },
  supplierLogoImage: { width: "100%", height: "100%" },
  supplierLogoFallback: { flex: 1, width: "100%", alignItems: "center", justifyContent: "center", backgroundColor: "#FFFFFF" },
  supplierLogoInitial: { color: "#0F5EA8", fontSize: 20, fontWeight: "900" },
  supplierLogoSub: { color: "#0F5EA8", fontSize: 9, fontWeight: "900", letterSpacing: 0.8 },
  supplierRatingBox: { alignItems: "center", gap: 3 },
  supplierRatingValue: { color: "#FFFFFF", fontSize: 12, fontWeight: "900" },
  supplierRatingHint: { color: "#D1D5DB", fontSize: 9.5, fontWeight: "700" },
  supplierHeroMain: { flex: 1, minWidth: 150, justifyContent: "center", gap: 8 },
  supplierNameRow: { flexDirection: "row", alignItems: "center", gap: 8 },
  supplierName: { color: "#FFFFFF", fontSize: 21, fontWeight: "900", letterSpacing: 0 },
  supplierCategoryPill: {
    alignSelf: "flex-start",
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: 999,
    backgroundColor: "rgba(2,6,23,0.58)",
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.16)",
  },
  supplierCategoryText: { color: "#F8FAFC", fontSize: 10, fontWeight: "800" },
  supplierStatsRow: { flexDirection: "row", alignItems: "center", flexWrap: "wrap", gap: 14, marginTop: 2 },
  supplierStatItem: { gap: 3, minWidth: 54 },
  supplierStatValue: { color: "#FFFFFF", fontSize: 15, fontWeight: "900" },
  supplierStatLabel: { color: "#E5E7EB", fontSize: 10, fontWeight: "700" },
  supplierHeroRight: { flex: 0.9, minWidth: 170, justifyContent: "center", gap: 8 },
  supplierCtaRow: { flexDirection: "row", alignItems: "center", gap: 12, justifyContent: "flex-end" },
  supplierFollowBtn: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 8,
    minWidth: 86,
    height: 34,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: "#8B5CF6",
    backgroundColor: "rgba(2,6,23,0.42)",
  },
  supplierContactBtn: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 8,
    minWidth: 104,
    height: 34,
    borderRadius: 10,
    backgroundColor: "#7C3AED",
  },
  supplierFollowTxt: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
  supplierContactTxt: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
  supplierMetaLine: { flexDirection: "row", alignItems: "center", gap: 8, justifyContent: "flex-start" },
  supplierMetaText: { color: "#F8FAFC", fontSize: 10.5, fontWeight: "700", flexShrink: 1 },

  supplierTrustRail: {
    flexDirection: "row",
    flexWrap: "wrap",
    gap: 6,
    marginTop: -2,
  },
  supplierTrustChip: {
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
    paddingHorizontal: 8,
    paddingVertical: 5,
    borderRadius: 999,
    backgroundColor: "rgba(13,17,28,0.92)",
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.14)",
  },
  supplierTrustText: { color: "#CBD5E1", fontSize: 9, fontWeight: "800" },

  topBar: {
    paddingHorizontal: 8,
    paddingTop: 2,
    paddingBottom: 4,
    gap: 6,
    backgroundColor: "rgba(7,11,20,0.96)",
    borderBottomWidth: 1,
    borderBottomColor: "rgba(148,163,184,0.10)",
  },
  topRow1: { flexDirection: "row", alignItems: "center", gap: 6 },
  topRow2: { flexDirection: "row", alignItems: "center", justifyContent: "flex-end", gap: 6 },
  topCurPills: {
    flexDirection: "row",
    backgroundColor: "rgba(148,163,184,0.10)",
    borderRadius: 999,
    padding: 2,
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.16)",
  },
  topCurPill: {
    paddingHorizontal: 7,
    paddingVertical: 3,
    borderRadius: 999,
  },
  topCurPillActive: { backgroundColor: "#7C3AED" },
  topCurPillTxt: { color: "#94A3B8", fontSize: 9, fontWeight: "800" },
  topCurPillTxtActive: { color: "#FFFFFF" },
  topSearchFull: {
    flex: 1,
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
    backgroundColor: "rgba(148,163,184,0.10)",
    borderRadius: 999,
    paddingLeft: 10,
    paddingRight: 4,
    paddingVertical: 4,
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.16)",
  },
  searchSubmitBtn: {
    width: 24,
    height: 24,
    borderRadius: 12,
    backgroundColor: "#7C3AED",
    alignItems: "center",
    justifyContent: "center",
  },
  actionBtn: {
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: 999,
    backgroundColor: "rgba(148,163,184,0.10)",
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.16)",
  },
  actionBtnTxt: { color: "#F8FAFC", fontSize: 9.5, fontWeight: "800" },
  iconBtn: {
    width: 26,
    height: 26,
    borderRadius: 8,
    backgroundColor: "rgba(148,163,184,0.10)",
    alignItems: "center",
    justifyContent: "center",
  },
  bellBadge: {
    position: "absolute",
    top: 1,
    right: 1,
    minWidth: 12,
    height: 12,
    borderRadius: 6,
    paddingHorizontal: 2,
    backgroundColor: "#EC4899",
    alignItems: "center",
    justifyContent: "center",
  },
  bellBadgeTxt: { color: "#FFFFFF", fontSize: 7.5, fontWeight: "900" },
  brandPill: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 4 },
  brandLogo: {
    width: 18,
    height: 18,
    borderRadius: 5,
    backgroundColor: "#7C3AED",
    alignItems: "center",
    justifyContent: "center",
  },
  brandLogoText: { color: "#FFFFFF", fontSize: 10, fontWeight: "900" },
  brandName: { color: "#FFFFFF", fontSize: 11, fontWeight: "900", letterSpacing: 0.6 },
  topSearch: {
    flex: 1,
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
    backgroundColor: "rgba(148,163,184,0.10)",
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 4,
  },
  topSearchInput: { flex: 1, color: "#F8FAFC", fontSize: 10, paddingVertical: 0 },
  curBtn: {
    flexDirection: "row",
    alignItems: "center",
    gap: 2,
    paddingHorizontal: 6,
    paddingVertical: 4,
    borderRadius: 8,
    backgroundColor: "rgba(148,163,184,0.10)",
  },
  curBtnTxt: { color: "#F8FAFC", fontSize: 10, fontWeight: "800" },
  avaBtn: {
    flexDirection: "row",
    alignItems: "center",
    gap: 2,
    paddingHorizontal: 4,
    paddingVertical: 2,
    borderRadius: 8,
    backgroundColor: "rgba(148,163,184,0.10)",
  },
  avaImg: {
    width: 18,
    height: 18,
    borderRadius: 9,
    backgroundColor: "#7C3AED",
    alignItems: "center",
    justifyContent: "center",
  },
  avaTxt: { color: "#FFFFFF", fontSize: 9, fontWeight: "900" },

  // Carousel hero
  carouselWrap: { borderRadius: 12, overflow: "hidden", height: 88, position: "relative", borderWidth: 1, borderColor: "rgba(148,163,184,0.14)" },
  carouselSlide: { height: 88, position: "relative" },
  carouselImg: { width: "100%", height: "100%", resizeMode: "cover" },
  carouselTextBox: { position: "absolute", left: 10, bottom: 10, right: 10 },
  carouselTitle: { fontSize: 11, fontWeight: "900", letterSpacing: 0.4 },
  carouselSub: { color: "#FFFFFF", fontSize: 9, fontWeight: "700", marginTop: 2 },
  carouselDots: { position: "absolute", right: 8, top: 8, flexDirection: "row", gap: 3 },
  carouselDot: { width: 5, height: 5, borderRadius: 3, backgroundColor: "rgba(255,255,255,0.4)" },
  carouselDotActive: { backgroundColor: "#FFFFFF", width: 12 },

  // Mini promo chips (deplaces depuis le haut)
  miniPromoRow: { flexDirection: "row", flexWrap: "wrap", gap: 6 },
  miniPromoChip: {
    flexBasis: "32%",
    flexGrow: 1,
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
    paddingHorizontal: 6,
    paddingVertical: 5,
    borderRadius: 10,
    borderWidth: 1,
    backgroundColor: "rgba(13,17,28,0.95)",
  },
  miniPromoIcon: { width: 22, height: 22, borderRadius: 6, alignItems: "center", justifyContent: "center" },
  miniPromoTitle: { fontSize: 8.5, fontWeight: "900", letterSpacing: 0.3 },
  miniPromoSub: { color: "#CBD5E1", fontSize: 8, fontWeight: "700", marginTop: 1 },

  // Cover
  coverWrap: { borderRadius: 14, overflow: "hidden", height: 220 },
  cover: { width: "100%", height: "100%" },
  coverFallback: {
    alignItems: "flex-start",
    justifyContent: "flex-end",
    padding: 18,
    gap: 8,
  },
  coverFallbackMark: {
    width: 54,
    height: 54,
    borderRadius: 18,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(255,255,255,0.12)",
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.20)",
  },
  coverFallbackMarkTxt: { color: "#FFFFFF", fontSize: 26, fontWeight: "900" },
  coverFallbackTitle: { color: "#FFFFFF", fontSize: 22, fontWeight: "900", maxWidth: "86%" },
  coverFallbackSub: { color: "#CBD5E1", fontSize: 12, fontWeight: "800", maxWidth: "82%" },

  // Profile card
  profileCard: {
    backgroundColor: "rgba(13,17,28,0.98)",
    borderRadius: 14,
    padding: 10,
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.12)",
    gap: 8,
  },
  profileTop: { flexDirection: "row", alignItems: "flex-start", gap: 8 },
  avatarRing: {
    width: 64,
    height: 64,
    borderRadius: 32,
    padding: 3,
    backgroundColor: "rgba(255,255,255,0.95)",
    alignItems: "center",
    justifyContent: "center",
  },
  avatarInner: { flex: 1, width: "100%", borderRadius: 32, backgroundColor: "#FFFFFF", alignItems: "center", justifyContent: "center", overflow: "hidden" },
  avatarLogoImg: { width: "100%", height: "100%", borderRadius: 32 },
  avatarMark: { color: "#7C3AED", fontSize: 16, fontWeight: "900" },
  avatarMarkSub: { color: "#1A1A2E", fontSize: 6, fontWeight: "900", letterSpacing: 0.6 },
  chipRow: { flexDirection: "row", flexWrap: "wrap", gap: 4 },
  miniChip: {
    flexDirection: "row",
    alignItems: "center",
    gap: 3,
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 999,
    borderWidth: 1,
  },
  miniChipTxt: { fontSize: 9, fontWeight: "900" },
  handle: { color: "#F8FAFC", fontSize: 11, fontWeight: "900" },
  handlePill: { color: "#A855F7", fontSize: 9, fontWeight: "800" },
  statsRow: { flexDirection: "row", flexWrap: "wrap", gap: 8, marginTop: 4 },
  statsCell: { gap: 1 },
  statsHRow: { flexDirection: "row", alignItems: "center", gap: 3 },
  starsTxt: { color: "#F8FAFC", fontSize: 10.5, fontWeight: "900" },
  starsRow: { color: "#F1B21F", fontSize: 10, fontWeight: "900" },
  statsValue: { color: "#F8FAFC", fontSize: 10.5, fontWeight: "900" },
  statsHint: { color: "#94A3B8", fontSize: 8.5, fontWeight: "700" },

  goldBadge: {
    width: 76,
    paddingVertical: 8,
    borderRadius: 10,
    backgroundColor: "#0F0E18",
    borderWidth: 1.4,
    borderColor: "#F1B21F",
    alignItems: "center",
    justifyContent: "center",
    gap: 2,
  },
  goldBadgeShield: { width: 26, height: 26, borderRadius: 13, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(241,178,31,0.18)" },
  goldTitle: { color: "#F1B21F", fontSize: 7.5, fontWeight: "900", letterSpacing: 0.6 },
  goldStars: { color: "#F1B21F", fontSize: 8 },

  ctaRow: { flexDirection: "row", alignItems: "stretch", gap: 6 },
  ctaCol: { flexDirection: "column", gap: 4, alignItems: "stretch" },
  ctaPrimary: { borderRadius: 10, overflow: "hidden" },
  ctaPrimaryGrad: { flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 4, paddingHorizontal: 16, paddingVertical: 7 },
  ctaPrimaryTxt: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
  ctaGhost: {
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
    paddingHorizontal: 14,
    paddingVertical: 8,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: "rgba(236,72,153,0.45)",
  },
  ctaGhostTxt: { color: "#EC4899", fontSize: 11, fontWeight: "900" },
  ctaGhostMini: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 3,
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: "rgba(236,72,153,0.45)",
  },
  ctaGhostMiniTxt: { color: "#EC4899", fontSize: 9, fontWeight: "800" },
  ctaMessage: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 6,
    paddingHorizontal: 16,
    paddingVertical: 9,
    borderRadius: 10,
    backgroundColor: "#EC4899",
  },
  ctaMessageTxt: { color: "#FFFFFF", fontSize: 12, fontWeight: "900" },
  reassureRow: { flex: 1, flexDirection: "row", flexWrap: "wrap", gap: 4, alignContent: "flex-start" },
  reassureCard: {
    flexBasis: "48%",
    flexGrow: 1,
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
    backgroundColor: "rgba(148,163,184,0.06)",
    borderRadius: 8,
    paddingHorizontal: 6,
    paddingVertical: 5,
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.10)",
  },
  reassureTitle: { color: "#F8FAFC", fontSize: 9, fontWeight: "900" },
  reassureHint: { color: "#94A3B8", fontSize: 8, fontWeight: "700" },

  socialRow: { flexDirection: "row", flexWrap: "wrap", gap: 4 },
  socialChip: {
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
    paddingHorizontal: 6,
    paddingVertical: 3,
    borderRadius: 999,
    borderWidth: 1,
    backgroundColor: "rgba(15,14,24,0.7)",
  },
  socialChipTxt: { color: "#F8FAFC", fontSize: 9, fontWeight: "800" },

  // Tabs
  tabsRow: {
    backgroundColor: "rgba(13,17,28,0.98)",
    borderRadius: 12,
    paddingVertical: 4,
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.12)",
  },
  tabBtn: { paddingHorizontal: 10, paddingTop: 8, alignItems: "center" },
  tabIconRow: { flexDirection: "row", alignItems: "center", gap: 4 },
  tabLbl: { color: "#94A3B8", fontSize: 10, fontWeight: "900" },
  tabLblActive: { color: "#A855F7" },
  tabLblSuffix: { color: "#64748B", fontSize: 9, fontWeight: "700" },
  tabUnderline: { height: 2, width: "85%", backgroundColor: "#A855F7", marginTop: 6, borderRadius: 2 },
  tabUnderlineGhost: { height: 2, marginTop: 6 },

  // Stat cards
  statCardsRow: { gap: 6, paddingVertical: 2 },
  statCard: {
    minWidth: 110,
    paddingHorizontal: 10,
    paddingVertical: 8,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.12)",
    backgroundColor: "rgba(13,17,28,0.98)",
    gap: 2,
  },
  statCardLbl: { color: "#94A3B8", fontSize: 9, fontWeight: "800" },
  statCardVal: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
  statCardHint: { color: "#64748B", fontSize: 8.5, fontWeight: "700" },

  // Currency switcher
  curRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
    backgroundColor: "rgba(13,17,28,0.98)",
    borderRadius: 12,
    padding: 8,
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.10)",
  },
  curLabel: { color: "#94A3B8", fontSize: 10, fontWeight: "800" },
  curPills: { flexDirection: "row", gap: 4, flex: 1, justifyContent: "flex-end", flexWrap: "wrap" },
  curPill: {
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: 999,
    backgroundColor: "rgba(148,163,184,0.10)",
    borderWidth: 1,
    borderColor: "transparent",
  },
  curPillActive: { backgroundColor: "rgba(124,58,237,0.18)", borderColor: "rgba(124,58,237,0.45)" },
  curPillTxt: { color: "#CBD5E1", fontSize: 9.5, fontWeight: "900" },
  curPillTxtActive: { color: "#A855F7" },

  // Cat chips
  catChipsRow: { gap: 6 },
  catChip: { paddingHorizontal: 10, paddingVertical: 6, borderRadius: 999, backgroundColor: "rgba(148,163,184,0.10)", borderWidth: 1, borderColor: "rgba(148,163,184,0.12)" },
  catChipActive: { backgroundColor: "rgba(124,58,237,0.18)", borderColor: "rgba(124,58,237,0.45)" },
  catChipTxt: { color: "#CBD5E1", fontSize: 10, fontWeight: "800" },
  catChipTxtActive: { color: "#A855F7" },

  // Sort row
  sortRow: { gap: 6 },
  sortPill: {
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 999,
    borderWidth: 1,
  },
  sortPillTxt: { fontSize: 9.5, fontWeight: "900" },
  newBadge: {
    paddingHorizontal: 4,
    paddingVertical: 1,
    borderRadius: 4,
    backgroundColor: "#FACC15",
  },
  newBadgeTxt: { color: "#1A1A2E", fontSize: 8, fontWeight: "900" },

  // Section card
  sectionCard: {
    backgroundColor: "rgba(13,17,28,0.98)",
    borderRadius: 14,
    padding: 10,
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.12)",
    gap: 8,
  },
  emptyBoutiqueCard: {
    flexDirection: "row",
    alignItems: "center",
    gap: 12,
    padding: 14,
    borderRadius: 16,
    backgroundColor: "rgba(124,58,237,0.10)",
    borderWidth: 1,
    borderColor: "rgba(168,85,247,0.28)",
  },
  emptyBoutiqueIcon: {
    width: 48,
    height: 48,
    borderRadius: 16,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(124,58,237,0.16)",
  },
  emptyBoutiqueTitle: { color: "#FFFFFF", fontSize: 13, fontWeight: "900" },
  emptyBoutiqueText: { color: "#CBD5E1", fontSize: 10, lineHeight: 15, fontWeight: "700", marginTop: 3 },
  sectionHeader: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", gap: 6 },
  sectionTitleWrap: { flexDirection: "row", alignItems: "center", gap: 6, flex: 1 },
  flashBolt: {
    width: 22,
    height: 22,
    borderRadius: 7,
    backgroundColor: "#EF4444",
    alignItems: "center",
    justifyContent: "center",
  },
  sectionTitle: { color: "#FFFFFF", fontSize: 12, fontWeight: "900", letterSpacing: 0.4 },
  sectionHint: { color: "#94A3B8", fontSize: 9, fontWeight: "700", marginTop: 2 },
  timerWrap: { flexDirection: "row", alignItems: "center", gap: 4 },
  timerHint: { color: "#94A3B8", fontSize: 8.5, fontWeight: "700" },
  timerCells: { flexDirection: "row", gap: 3 },
  timerCell: {
    minWidth: 26,
    paddingVertical: 3,
    borderRadius: 6,
    backgroundColor: "rgba(239,68,68,0.16)",
    borderWidth: 1,
    borderColor: "rgba(239,68,68,0.45)",
    alignItems: "center",
  },
  timerVal: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
  timerLbl: { color: "#FCA5A5", fontSize: 6.5, fontWeight: "800", letterSpacing: 0.4 },

  // Flash grid wrap
  flashGridWrap: { flexDirection: "row", alignItems: "center", gap: 4 },
  gridArrow: {
    width: 22,
    height: 22,
    borderRadius: 11,
    backgroundColor: "rgba(148,163,184,0.10)",
    alignItems: "center",
    justifyContent: "center",
  },

  // Flash card
  fcard: {
    width: 138,
    backgroundColor: "rgba(15,14,24,0.92)",
    borderRadius: 10,
    padding: 6,
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.12)",
    gap: 3,
  },
  fcardImageWrap: { borderRadius: 8, overflow: "hidden", backgroundColor: "rgba(255,255,255,0.04)", height: 108, position: "relative" },
  fcardImage: { width: "100%", height: "100%", resizeMode: "cover" },
  fcardImageFallback: { width: "100%", height: "100%", alignItems: "center", justifyContent: "center", backgroundColor: "rgba(148,163,184,0.12)" },
  fcardDiscount: {
    position: "absolute",
    left: 4,
    top: 4,
    paddingHorizontal: 5,
    paddingVertical: 2,
    borderRadius: 4,
    backgroundColor: "#EF4444",
  },
  fcardDiscountTxt: { color: "#FFFFFF", fontSize: 8.5, fontWeight: "900" },
  fcardTop: {
    position: "absolute",
    left: 38,
    top: 4,
    paddingHorizontal: 5,
    paddingVertical: 2,
    borderRadius: 4,
    backgroundColor: "#FACC15",
  },
  fcardTopTxt: { color: "#1A1A2E", fontSize: 8, fontWeight: "900" },
  fcardCat: { color: "#94A3B8", fontSize: 8, fontWeight: "800" },
  fcardTitle: { color: "#F8FAFC", fontSize: 10.5, fontWeight: "900" },
  fcardRatingRow: { flexDirection: "row", alignItems: "center", gap: 3 },
  fcardRating: { color: "#CBD5E1", fontSize: 8.5, fontWeight: "700" },
  fcardPriceRow: { flexDirection: "row", alignItems: "baseline", gap: 4 },
  fcardPrice: { color: "#EC4899", fontSize: 11, fontWeight: "900" },
  fcardOld: { color: "#64748B", fontSize: 8.5, fontWeight: "700", textDecorationLine: "line-through" },
  fcardSrc: { color: "#94A3B8", fontSize: 8, fontWeight: "700" },
  fcardCta: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 4,
    backgroundColor: "#7C3AED",
    paddingVertical: 6,
    borderRadius: 8,
    marginTop: 2,
  },
  fcardCtaTxt: { color: "#FFFFFF", fontSize: 9.5, fontWeight: "900" },
  fcardActionRow: { flexDirection: "row", justifyContent: "space-around", paddingTop: 2 },
  fcardAction: {
    width: 22,
    height: 22,
    borderRadius: 6,
    backgroundColor: "rgba(148,163,184,0.06)",
    alignItems: "center",
    justifyContent: "center",
  },

  featuredGrid: {
    flexDirection: "row",
    flexWrap: "wrap",
    gap: 8,
  },
  featuredGridCell: {
    width: 138,
  },
  fcardCountdownRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 3,
    marginTop: 1,
  },
  fcardCountdown: { color: "#FB7185", fontSize: 8.5, fontWeight: "900" },

  // Reviews
  reviewHead: { flexDirection: "row", alignItems: "flex-start", gap: 8 },
  reviewTitle: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
  reviewHint: { color: "#94A3B8", fontSize: 8.5, fontWeight: "700", marginTop: 2 },
  reviewScoreWrap: { flexDirection: "row", alignItems: "baseline" },
  reviewScore: { color: "#FFFFFF", fontSize: 22, fontWeight: "900" },
  reviewScoreSlash: { color: "#94A3B8", fontSize: 11, fontWeight: "800" },
  barRow: { flexDirection: "row", alignItems: "center", gap: 4, marginVertical: 1.5 },
  barStar: { color: "#94A3B8", fontSize: 8.5, fontWeight: "800", width: 16 },
  barTrack: { flex: 1, height: 4, borderRadius: 2, backgroundColor: "rgba(148,163,184,0.18)", overflow: "hidden" },
  barFill: { height: "100%", backgroundColor: "#F59E0B" },
  barPct: { color: "#94A3B8", fontSize: 8.5, fontWeight: "800", width: 26, textAlign: "right" },

  reviewItemsRow: { flexDirection: "row", gap: 6, flexWrap: "wrap" },
  reviewItem: { flex: 1, minWidth: 140, flexDirection: "row", gap: 6, padding: 6, backgroundColor: "rgba(148,163,184,0.06)", borderRadius: 10, borderWidth: 1, borderColor: "rgba(148,163,184,0.10)" },
  reviewAvatar: { width: 28, height: 28, borderRadius: 14, backgroundColor: "#1F2937" },
  reviewAvatarFallback: { alignItems: "center", justifyContent: "center", backgroundColor: "rgba(124,58,237,0.25)" },
  reviewAvatarFallbackTxt: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
  reviewItemHead: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
  reviewName: { color: "#F8FAFC", fontSize: 10, fontWeight: "900" },
  reviewTime: { color: "#94A3B8", fontSize: 8, fontWeight: "700" },
  starsRowReview: { color: "#F1B21F", fontSize: 9, marginTop: 1 },
  reviewText: { color: "#CBD5E1", fontSize: 9.5, fontWeight: "600", marginTop: 2 },

  // Bulk
  bulkHead: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
  seeAllBtn: { paddingHorizontal: 10, paddingVertical: 5, borderRadius: 999, backgroundColor: "rgba(124,58,237,0.18)", borderWidth: 1, borderColor: "rgba(124,58,237,0.45)" },
  seeAllTxt: { color: "#A855F7", fontSize: 9.5, fontWeight: "900" },
  bcard: { width: 120, padding: 6, borderRadius: 10, backgroundColor: "rgba(15,14,24,0.92)", borderWidth: 1, borderColor: "rgba(148,163,184,0.12)", gap: 3 },
  bcardImageWrap: { borderRadius: 8, overflow: "hidden", backgroundColor: "rgba(255,255,255,0.04)", height: 70, position: "relative" },
  bcardImage: { width: "100%", height: "100%", resizeMode: "cover" },
  bcardDiscount: { position: "absolute", top: 4, left: 4, paddingHorizontal: 5, paddingVertical: 2, borderRadius: 4, backgroundColor: "#EF4444" },
  bcardQty: { position: "absolute", top: 4, right: 4, paddingHorizontal: 5, paddingVertical: 2, borderRadius: 4, backgroundColor: "rgba(13,17,28,0.92)", borderWidth: 1, borderColor: "rgba(148,163,184,0.18)" },
  bcardQtyTxt: { color: "#F8FAFC", fontSize: 8.5, fontWeight: "900" },
  bcardTitle: { color: "#F8FAFC", fontSize: 9.5, fontWeight: "900" },
  bcardFrom: { color: "#94A3B8", fontSize: 8.5, fontWeight: "700" },
  bcardPrice: { color: "#EC4899", fontSize: 10, fontWeight: "900" },
  bcardOld: { color: "#64748B", fontSize: 8, fontWeight: "700", textDecorationLine: "line-through" },

  // Trust
  trustFooter: { flexDirection: "row", flexWrap: "wrap", gap: 6, padding: 8, borderRadius: 12, backgroundColor: "rgba(13,17,28,0.98)", borderWidth: 1, borderColor: "rgba(148,163,184,0.12)" },
  trustItem: { flexBasis: "48%", flexGrow: 1, flexDirection: "row", alignItems: "center", gap: 6, padding: 6, borderRadius: 8, backgroundColor: "rgba(148,163,184,0.06)" },
  trustIcon: { width: 28, height: 28, borderRadius: 8, backgroundColor: "rgba(124,58,237,0.18)", alignItems: "center", justifyContent: "center" },
  trustTitle: { color: "#111827", fontSize: 10, fontWeight: "900" },
  trustHint: { color: "#4B5563", fontSize: 8.5, fontWeight: "700" },

  // Skeleton
  skBlock: { borderRadius: 8, backgroundColor: "rgba(148,163,184,0.16)" },
  skLine: { height: 8, marginTop: 5, borderRadius: 4, backgroundColor: "rgba(148,163,184,0.16)" },

  // More products grid
  moreGrid: { flexDirection: "row", flexWrap: "wrap", gap: 8 },
  moreGridCell: { width: "48%" },

  // Paginating
  paginatingRow: { flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 6, paddingVertical: 12 },
  paginatingDot: { width: 6, height: 6, borderRadius: 3, backgroundColor: "#A855F7" },
  paginatingTxt: { color: "#94A3B8", fontSize: 9.5, fontWeight: "800", marginLeft: 6 },

  // Modal
  modalBackdrop: { flex: 1, backgroundColor: "rgba(4,6,10,0.6)", alignItems: "center", justifyContent: "center", padding: 24 },
  modalCard: { width: "100%", maxWidth: 320, padding: 14, borderRadius: 16, backgroundColor: "rgba(11,17,24,0.98)", borderWidth: 1, borderColor: "rgba(148,163,184,0.16)" },
  modalTitle: { color: "#FFFFFF", fontSize: 13, fontWeight: "900", marginBottom: 8 },
  modalRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", paddingHorizontal: 10, paddingVertical: 10, borderRadius: 10, marginBottom: 4 },
  modalRowActive: { backgroundColor: "rgba(124,58,237,0.16)", borderWidth: 1, borderColor: "rgba(124,58,237,0.45)" },
  modalRowTxt: { color: "#F8FAFC", fontSize: 12, fontWeight: "800" },

  // Banner overlay
  bannerStoreOverlay: {
    position: "absolute",
    bottom: 0,
    left: 0,
    right: 0,
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    paddingHorizontal: 12,
    paddingVertical: 10,
    backgroundColor: "rgba(7,11,20,0.72)",
  },
  bannerAvatarCircle: {
    width: 52,
    height: 52,
    borderRadius: 26,
    backgroundColor: "rgba(255,255,255,0.95)",
    borderWidth: 2,
    borderColor: "rgba(255,255,255,0.90)",
    alignItems: "center",
    justifyContent: "center",
    overflow: "hidden",
  },

  // Larger avatar for profile card
  avatarRingLg: {
    width: 80,
    height: 80,
    borderRadius: 40,
    padding: 3,
    backgroundColor: "rgba(255,255,255,0.95)",
    alignItems: "center",
    justifyContent: "center",
  },
  avatarInnerLg: {
    width: 74,
    height: 74,
    borderRadius: 37,
    backgroundColor: "#FFFFFF",
    alignItems: "center",
    justifyContent: "center",
    overflow: "hidden",
  },
  avatarLogoImgLg: { width: 74, height: 74, borderRadius: 37 },
  avatarMarkLg: { color: "#7C3AED", fontSize: 22, fontWeight: "900" },
  avatarMarkSubLg: { color: "#1A1A2E", fontSize: 7, fontWeight: "900", letterSpacing: 0.6 },
  avatarVerifiedBadge: {
    position: "absolute",
    bottom: 0,
    right: 0,
    width: 22,
    height: 22,
    borderRadius: 11,
    backgroundColor: "#0F0E18",
    alignItems: "center",
    justifyContent: "center",
    borderWidth: 2,
    borderColor: "#0F0E18",
  },

  // Store identity
  storeName: { color: "#FFFFFF", fontSize: 15, fontWeight: "900", letterSpacing: 0.3 },
  storeHandle: { color: "#A855F7", fontSize: 10, fontWeight: "800" },

  // Stats strip
  storeStatsStrip: {
    flexDirection: "row",
    alignItems: "center",
    backgroundColor: "rgba(148,163,184,0.06)",
    borderRadius: 10,
    paddingVertical: 10,
    paddingHorizontal: 6,
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.10)",
  },
  storeStatItem: { flex: 1, alignItems: "center", gap: 3 },
  storeStatDivider: { width: 1, height: 30, backgroundColor: "rgba(148,163,184,0.18)" },
  storeStatValue: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
  storeStatLabel: { color: "#94A3B8", fontSize: 8, fontWeight: "700", textAlign: "center" },

  // CTA buttons
  ctaButtonsRow: { flexDirection: "row", gap: 8 },
  ctaFollowBtn: { flex: 1, borderRadius: 10, overflow: "hidden" },
  ctaFollowGrad: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 6,
    paddingVertical: 11,
  },
  ctaFollowTxt: { color: "#FFFFFF", fontSize: 12, fontWeight: "900" },
  ctaContactBtn: {
    flex: 1,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 6,
    paddingVertical: 11,
    borderRadius: 10,
    borderWidth: 1.5,
    borderColor: "#EC4899",
    backgroundColor: "rgba(236,72,153,0.08)",
  },
  ctaContactTxt: { color: "#EC4899", fontSize: 12, fontWeight: "900" },
});
