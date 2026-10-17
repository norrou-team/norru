import React, { useCallback, useEffect, useMemo, useRef, useState } from "react";
import {
  ActivityIndicator,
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
import { dropHidden, useCatalogSync } from "../context/CatalogSyncContext";
import { useAuth } from "../auth/AuthContext";
import { ProductThumb } from "../components/common/ProductThumb";
import { useFavorites } from "../context/FavoritesContext";
import { useI18n } from "../context/I18nContext";
import PreferencesSheet from "../components/common/PreferencesSheet";
import { DisplayCurrency, formatInCurrency, toUsdAmount, useCurrency } from "../context/CurrencyContext";
import { useTheme } from "../context/ThemeContext";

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
  if (raw.includes("tiktok")) return "#FAFAFA";
  if (raw.includes("linkedin")) return "#0A66C2";
  return "#C8441A";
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
  /** Pourquoi ce produit est proposé à CE client (« Vu récemment », « Ressemble à un article vu »…). */
  reason?: string;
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
  { icon: "headset-outline", title: "Support 24/7", hint: "Réponse en moins d'1h", tint: "#C8441A" },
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
  const { isDark, s, b, c, ink, muted, faint } = useBoutiqueStyles();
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
  const [searchOpen, setSearchOpen] = useState(false);

  // Live boutique payload (real backend data)
  const { hidden: hiddenProducts, activationVersion } = useCatalogSync();
  const [rawDetails, setDetails] = useState<ApiBoutiqueDetailResponse | null>(null);
  // Produit retiré par le fournisseur : il disparaît de la boutique sans recharger.
  const details = useMemo<ApiBoutiqueDetailResponse | null>(() => {
    if (!rawDetails || !hiddenProducts.size) return rawDetails;
    return { ...rawDetails, products: dropHidden(rawDetails.products, hiddenProducts) };
  }, [rawDetails, hiddenProducts]);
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

  // Produit remis en ligne : on relit la première page en silence, il s'affiche tout seul.
  const lastActivationRef = useRef(activationVersion);
  useEffect(() => {
    if (lastActivationRef.current === activationVersion) return;
    lastActivationRef.current = activationVersion;
    if (numericId <= 0) return;
    let cancelled = false;
    (async () => {
      const path = boutiqueProductsPath(endpoints.stores.storeDetail.path, numericId, 1, BOUTIQUE_PAGE_SIZE, activeCat, activeSort, catalogQuery);
      const res = await apiGetJson<ApiBoutiqueDetailResponse>(path, { timeoutMs: 8000 });
      if (!cancelled && res.ok && res.data?.success) {
        setDetails(res.data);
        setLoadedPages(1);
      }
    })();
    return () => { cancelled = true; };
  }, [activationVersion, activeCat, activeSort, catalogQuery, numericId]);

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
  // Sélection « Pour vous » : différente pour chaque client (historique, goûts, ressemblance visuelle).
  const [forYou, setForYou] = useState<{ title: string; personalized: boolean; items: FlashItem[] } | null>(null);
  useEffect(() => {
    if (numericId <= 0) return;
    let alive = true;
    void apiGetJson<{ success?: boolean; title?: string; personalized?: boolean; items?: any[] }>(
      `/nouru_/app/api_php/api_boutique_for_you.php?boutique_id=${numericId}&limit=8`,
      { sessionId, timeoutMs: 9000 }
    ).then((res) => {
      if (!alive || !res.ok || !res.data?.success) return;
      const items: FlashItem[] = (res.data.items ?? []).map((p: any) => {
        const price = Number(p.priceValue) || 0;
        const old = Number(p.oldPriceValue) || 0;
        return {
          id: String(p.id),
          cat: String(p.category || ""),
          title: String(p.title || ""),
          rating: Number(p.rating) || 0,
          reviews: Number(p.ratingCount) || 0,
          price,
          oldPrice: old > price ? old : 0,
          currency: normalizeCurrency(p.currency),
          source: price,
          discount: Math.round(Number(p.discountPercent) || (old > price ? ((old - price) / old) * 100 : 0)),
          image: String((p.images || [])[0] || ""),
          images: Array.isArray(p.images) ? p.images : [],
          reason: String(p.recommendationReason || ""),
        };
      });
      setForYou({ title: String(res.data.title || "Pour vous"), personalized: !!res.data.personalized, items });
    });
    return () => { alive = false; };
  }, [numericId, sessionId]);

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

  const shopTabs: Array<{ key: TabKey; label: string }> = [
    { key: "home", label: "Accueil" },
    { key: "products", label: "Produits" },
    { key: "reviews", label: liveReviewCount > 0 ? `Avis (${compactNumber(Number(liveReviewCount) || 0)})` : "Avis" },
    { key: "about", label: "Infos" },
  ];
  const homeSelection = liveAllProducts.slice(0, 6);
  const openProducts = () => { setActiveTab("products"); };

  return (
    <SafeAreaView edges={["top", "left", "right"]} style={b.safe}>
      <ScrollView
        style={{ flex: 1 }}
        contentContainerStyle={{ paddingBottom: 90 + insets.bottom }}
        showsVerticalScrollIndicator={false}
        onScroll={onScroll}
        scrollEventThrottle={120}
        stickyHeaderIndices={[0]}
        keyboardShouldPersistTaps="handled"
      >
        {/* Barre fixe : retour · nom · recherche · devise, puis onglets sur une seule ligne */}
        <View style={b.header}>
          <View style={b.headRow}>
            <Pressable onPress={onBack} accessibilityRole="button" accessibilityLabel="Retour" style={b.headBtn} hitSlop={6}>
              <Ionicons name="chevron-back" size={26} color={ink} />
            </Pressable>
            {searchOpen ? (
              <View style={b.searchInline}>
                <Ionicons name="search" size={15} color={muted} />
                <TextInput
                  value={search}
                  onChangeText={setSearch}
                  placeholder={`Rechercher chez ${liveName}`}
                  placeholderTextColor={faint}
                  style={b.searchInlineInput}
                  autoFocus
                  returnKeyType="search"
                />
                <Pressable accessibilityRole="button" accessibilityLabel="Fermer la recherche" hitSlop={8} onPress={() => { setSearch(""); setSearchOpen(false); }}>
                  <Ionicons name="close-circle" size={18} color={faint} />
                </Pressable>
              </View>
            ) : (
              <>
                <View style={b.headTitleWrap}>
                  <Text style={b.headTitle} numberOfLines={1}>{liveName}</Text>
                  {hasVerifiedBoutique ? <Ionicons name="checkmark-circle" size={15} color="#C8441A" /> : null}
                </View>
                <Pressable accessibilityRole="button" accessibilityLabel="Rechercher dans la boutique" onPress={() => { setSearchOpen(true); setActiveTab("products"); }} style={b.headBtn} hitSlop={6}>
                  <Ionicons name="search" size={24} color={ink} />
                </Pressable>
                <Pressable accessibilityRole="button" accessibilityLabel="Préférences : langue, devise, thème" onPress={() => setShowLangModal(true)} style={b.headBtn} hitSlop={6}>
                  <Ionicons name="options-outline" size={24} color={ink} />
                </Pressable>
              </>
            )}
          </View>
          <View style={b.tabsLine}>
            {shopTabs.map((tb) => {
              const active = activeTab === tb.key || (tb.key === "about" && activeTab === "policies");
              return (
                <Pressable key={tb.key} accessibilityRole="tab" accessibilityState={{ selected: active }} onPress={() => setActiveTab(tb.key)} style={b.tabItem}>
                  <Text style={[b.tabLabel, active && b.tabLabelActive]} numberOfLines={1}>{tb.label}</Text>
                  <View style={[b.tabBar, active && b.tabBarActive]} />
                </Pressable>
              );
            })}
          </View>
        </View>

        {/* Identité : bannière, logo, chiffres clés et actions (le nom est déjà dans la barre) */}
        <View>
          <View style={c.cover}>
            {liveCover ? <Image source={{ uri: liveCover }} style={StyleSheet.absoluteFillObject} resizeMode="cover" /> : null}
            <LinearGradient colors={["rgba(10,10,10,0.1)", "rgba(10,10,10,0.85)"]} style={StyleSheet.absoluteFillObject} />
          </View>
          <View style={c.idRow}>
            <View style={c.logo}>
              {liveLogo ? <Image source={{ uri: liveLogo }} style={StyleSheet.absoluteFillObject} resizeMode="cover" /> : <Text style={c.logoInitial}>{liveAvatarMark}</Text>}
            </View>
            <View style={c.stats}>
              <View style={c.stat}>
                <Text style={c.statVal}>{liveRating}</Text>
                <Text style={c.statLbl}>{`★ ${compactNumber(Number(liveReviewCount) || 0)} avis`}</Text>
              </View>
              <View style={[c.stat, c.statDivider]}>
                <Text style={c.statVal}>{compactNumber(Number(liveProductCount) || 0)}</Text>
                <Text style={c.statLbl}>Produits</Text>
              </View>
              <View style={[c.stat, c.statDivider]}>
                <Text style={c.statVal}>{compactNumber(Number(liveFollowers) || 0)}</Text>
                <Text style={c.statLbl}>Abonnés</Text>
              </View>
            </View>
          </View>
          <Text style={c.subline} numberOfLines={1}>
            {[liveInfo?.category, liveInfo?.city || boutique.city, liveJoinedAt ? `Depuis ${liveJoinedAt}` : ""].filter(Boolean).join(" · ")}
          </Text>
          {!isOwner ? (
            <View style={c.actions}>
              {user ? (
                <>
                  <Pressable accessibilityRole="button" onPress={toggleFollow} disabled={followBusy} style={[c.followBtn, following && c.followBtnOn, followBusy && { opacity: 0.7 }]}>
                    <Text style={[c.followTxt, following && c.followTxtOn]}>{following ? "Abonné" : "Suivre"}</Text>
                  </Pressable>
                  <Pressable accessibilityRole="button" onPress={() => onOpenConversations?.(boutique)} style={c.msgBtn}>
                    <Ionicons name="chatbubble-ellipses-outline" size={17} color={ink} />
                    <Text style={c.msgTxt}>Message</Text>
                  </Pressable>
                </>
              ) : (
                <Pressable accessibilityRole="button" onPress={() => onLogin?.()} style={c.followBtn}>
                  <Text style={c.followTxt}>Se connecter pour suivre</Text>
                </Pressable>
              )}
            </View>
          ) : (
            <Text style={c.ownerHint}>Aperçu de votre boutique telle que vos clients la voient</Text>
          )}
        </View>

        <View style={b.body}>
          {showNoProducts ? (
            <View style={b.emptyCard}>
              <Text style={b.emptyTitle}>{isOwner ? "Votre boutique est presque prête" : "Aucun produit publié"}</Text>
              <Text style={b.emptyText}>
                {isOwner
                  ? "Publiez vos premiers produits et ajoutez un logo et une bannière pour donner envie à vos clients."
                  : "Cette boutique n'a pas encore publié de produits. Suivez-la pour être prévenu des nouveautés."}
              </Text>
            </View>
          ) : null}

          {/* ── ACCUEIL ── */}
          {activeTab === "home" && !showNoProducts ? (
            <>
              {liveFlashOffers.length > 0 ? (
                <View style={b.section}>
                  <View style={b.sectionHead}>
                    <View style={{ flex: 1 }}>
                      <Text style={b.sectionTitle}>Offres du moment</Text>
                      <Text style={b.sectionHint}>Prix réduits pour une durée limitée</Text>
                    </View>
                    {flashOfferEndAt ? (
                      <View style={b.timer}><Text style={b.timerTxt}>{`${pad(cd.h)}:${pad(cd.m)}:${pad(cd.s)}`}</Text></View>
                    ) : null}
                  </View>
                  <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 10 }}>
                    {liveFlashOffers.map((p) => (
                      <ShopProductCard key={`flash-${p.id}`} item={p} currency={currency} width={156} onOpen={() => handleOpenProduct(p)} />
                    ))}
                  </ScrollView>
                </View>
              ) : null}

              {liveBulkItems.length > 0 ? (
                <View style={b.section}>
                  <View style={b.sectionHead}>
                    <View style={{ flex: 1 }}>
                      <Text style={b.sectionTitle}>Prix de gros</Text>
                      <Text style={b.sectionHint}>Moins cher à partir d'une certaine quantité</Text>
                    </View>
                  </View>
                  <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 10 }}>
                    {liveBulkItems.map((it) => (
                      <Pressable key={`bulk-${it.id}`} accessibilityRole="button" onPress={it.product ? () => handleOpenProduct(it.product!) : undefined} style={b.bulkCard}>
                        <View style={b.bulkImg}>{it.image ? <Image source={{ uri: it.image }} style={StyleSheet.absoluteFillObject} /> : null}</View>
                        <View style={{ flex: 1, gap: 3 }}>
                          <Text style={b.bulkTitle} numberOfLines={2}>{it.title}</Text>
                          <Text style={b.bulkPrice}>{formatMoney(it.fromPrice, normalizeCurrency(it.currency), currency)}</Text>
                          <Text style={b.bulkQty}>{`${it.qty}${it.discount > 0 ? ` · -${it.discount}%` : ""}`}</Text>
                        </View>
                      </Pressable>
                    ))}
                  </ScrollView>
                </View>
              ) : null}

              <View style={b.section}>
                <View style={b.sectionHead}>
                  <View style={{ flex: 1 }}>
                    <Text style={b.sectionTitle}>{forYou?.items.length ? forYou.title : "Sélection de la boutique"}</Text>
                    <Text style={b.sectionHint}>{forYou?.personalized ? "Choisis selon ce que vous aimez" : `${compactNumber(Number(liveProductCount) || 0)} produits disponibles`}</Text>
                  </View>
                  <Pressable accessibilityRole="button" onPress={openProducts} hitSlop={8}><Text style={b.link}>Tout voir</Text></Pressable>
                </View>
                {bootLoading ? (
                  <ActivityIndicator color={ink} style={{ marginVertical: 24 }} />
                ) : (
                  <View style={b.grid}>
                    {(forYou?.items.length ? forYou.items.slice(0, 6) : homeSelection).map((p) => (
                      <View key={`sel-${p.id}`} style={b.gridCell}>
                        <ShopProductCard item={p} currency={currency} onOpen={() => handleOpenProduct(p)} />
                      </View>
                    ))}
                  </View>
                )}
                {liveAllProducts.length > homeSelection.length ? (
                  <Pressable accessibilityRole="button" onPress={openProducts} style={b.outlineBtn}>
                    <Text style={b.outlineBtnTxt}>{`Voir les ${compactNumber(Number(liveProductCount) || liveAllProducts.length)} produits`}</Text>
                  </Pressable>
                ) : null}
              </View>

              {dynamicReviews.length > 0 ? (
                <View style={b.section}>
                  <View style={b.sectionHead}>
                    <View style={{ flex: 1 }}>
                      <Text style={b.sectionTitle}>Ce que disent les clients</Text>
                      <Text style={b.sectionHint}>{`★ ${liveRating} sur ${compactNumber(Number(liveReviewCount) || 0)} avis`}</Text>
                    </View>
                    <Pressable accessibilityRole="button" onPress={() => setActiveTab("reviews")} hitSlop={8}><Text style={b.link}>Tous les avis</Text></Pressable>
                  </View>
                  {dynamicReviews.slice(0, 2).map((r, i) => <ReviewRow key={`hrev-${r.id ?? i}`} review={r} />)}
                </View>
              ) : null}
            </>
          ) : null}

          {/* ── PRODUITS ── */}
          {activeTab === "products" ? (
            <View style={b.section}>
              {liveCategories.length > 1 ? (
                <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8 }}>
                  {liveCategories.map((cat, __k) => (
                    <Pressable key={`${cat.id}-${__k}`} onPress={() => setActiveCat(cat.id)} style={[b.chip, activeCat === cat.id && b.chipActive]}>
                      <Text style={[b.chipTxt, activeCat === cat.id && b.chipTxtActive]}>{cat.label}</Text>
                    </Pressable>
                  ))}
                </ScrollView>
              ) : null}
              <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8 }}>
                {([
                  ["recent", "Récents"],
                  ["popular", "Populaires"],
                  ["asc", "Prix croissant"],
                  ["desc", "Prix décroissant"],
                  ["flash", "En promotion"],
                  ["new", "Nouveautés"],
                ] as const).map(([key, label]) => (
                  <Pressable key={key} onPress={() => setActiveSort(key)} style={[b.sortChip, activeSort === key && b.sortChipActive]}>
                    <Text style={[b.sortTxt, activeSort === key && b.sortTxtActive]}>{label}</Text>
                  </Pressable>
                ))}
              </ScrollView>
              {bootLoading ? (
                <ActivityIndicator color={ink} style={{ marginVertical: 30 }} />
              ) : paginatedProducts.length ? (
                <View style={b.grid}>
                  {paginatedProducts.map((item, __k) => (
                    <View key={`${item.id}-${__k}`} style={b.gridCell}>
                      <ShopProductCard item={item} currency={currency} onOpen={() => handleOpenProduct(item)} />
                    </View>
                  ))}
                </View>
              ) : !showNoProducts ? (
                <Text style={b.emptyText}>Aucun produit ne correspond à votre recherche.</Text>
              ) : null}
              {paginating ? (
                <ActivityIndicator color={ink} style={{ marginVertical: 16 }} />
              ) : liveProductCount > 0 && loadedPages * BOUTIQUE_PAGE_SIZE >= liveProductCount && paginatedProducts.length > 6 ? (
                <Text style={[b.sectionHint, { textAlign: "center", paddingVertical: 12 }]}>Vous avez vu tous les produits</Text>
              ) : null}
            </View>
          ) : null}

          {/* ── AVIS ── */}
          {activeTab === "reviews" ? (
            <View style={b.section}>
              <View style={b.ratingBox}>
                <Text style={b.ratingBig}>{liveRating}</Text>
                <View style={{ gap: 2 }}>
                  <Text style={b.ratingStars}>{"★".repeat(Math.max(0, Math.min(5, Math.round(Number(liveRating) || 0)))) || "☆☆☆☆☆"}</Text>
                  <Text style={b.sectionHint}>{liveReviewCount > 0 ? `Basé sur ${liveReviewCount.toLocaleString("fr-FR")} avis vérifiés` : "Aucun avis pour le moment"}</Text>
                </View>
              </View>
              {dynamicReviews.length ? dynamicReviews.map((r, i) => <ReviewRow key={`rev-${r.id ?? i}`} review={r} full />) : (
                <Text style={b.emptyText}>Les avis des clients apparaissent ici après réception de leurs commandes.</Text>
              )}
            </View>
          ) : null}

          {/* ── INFOS ── */}
          {activeTab === "about" || activeTab === "policies" ? (
            <View style={b.section}>
              <View style={b.infoCard}>
                <Text style={b.sectionTitle}>À propos</Text>
                <Text style={b.infoText}>{liveInfo?.about || liveInfo?.description || "Cette boutique n'a pas encore ajouté de présentation."}</Text>
                {liveInfo?.category ? <InfoRow label="Catégories" value={String(liveInfo.category)} /> : null}
              </View>
              {liveInfo?.address || liveInfo?.phone || liveInfo?.email || liveSocials.length ? (
                <View style={b.infoCard}>
                  <Text style={b.sectionTitle}>Coordonnées</Text>
                  {liveInfo?.address ? <InfoRow label="Adresse" value={liveInfo.address} /> : null}
                  {liveInfo?.phone ? <InfoRow label="Téléphone" value={liveInfo.phone} /> : null}
                  {liveInfo?.email ? <InfoRow label="E-mail" value={liveInfo.email} /> : null}
                  {liveSocials.length ? <InfoRow label="Réseaux" value={liveSocials.map((so) => so.label).join(" · ")} /> : null}
                </View>
              ) : null}
              <View style={b.infoCard}>
                <Text style={b.sectionTitle}>Politiques</Text>
                <InfoRow label="Livraison" value={liveInfo?.shipping_policy || "Non renseignée"} />
                <InfoRow label="Retours" value={liveInfo?.refund_policy || "Non renseignée"} />
                <InfoRow label="Annulation" value={liveInfo?.cancel_policy || "Non renseignée"} />
              </View>
            </View>
          ) : null}
        </View>
      </ScrollView>

      <PreferencesSheet visible={showLangModal} onClose={() => setShowLangModal(false)} />
    </SafeAreaView>
  );
}

function InfoRow({ label, value }: { label: string; value: string }) {
  const { isDark, s, b, c, ink, muted, faint } = useBoutiqueStyles();
  return (
    <View style={b.infoRow}>
      <Text style={b.infoLabel}>{label}</Text>
      <Text style={b.infoValue}>{value}</Text>
    </View>
  );
}

function ReviewRow({ review, full }: { review: { name?: string; avatar_url?: string | null; rating?: number; comment?: string; date?: string }; full?: boolean }) {
  const { isDark, s, b, c, ink, muted, faint } = useBoutiqueStyles();
  return (
    <View style={b.reviewRow}>
      {review.avatar_url ? (
        <Image source={{ uri: review.avatar_url }} style={b.reviewAvatar} />
      ) : (
        <View style={[b.reviewAvatar, b.reviewAvatarEmpty]}><Text style={b.reviewInitial}>{(review.name || "C").trim().charAt(0).toUpperCase()}</Text></View>
      )}
      <View style={{ flex: 1, gap: 3 }}>
        <View style={b.reviewHead}>
          <Text style={b.reviewName} numberOfLines={1}>{review.name || "Client Nourú"}</Text>
          {review.date ? <Text style={b.reviewDate}>{review.date}</Text> : null}
        </View>
        <Text style={b.reviewStars}>{"★".repeat(Math.max(1, Math.min(5, Math.round(review.rating || 5))))}</Text>
        <Text style={b.reviewText} numberOfLines={full ? 6 : 2}>{review.comment || "Avis publié."}</Text>
      </View>
    </View>
  );
}

/** Carte produit de la boutique : grande image, prix lisible, remise et favoris. */
function ShopProductCard({ item, currency, onOpen, width }: { item: FlashItem; currency: Currency; onOpen: () => void; width?: number }) {
  const { isDark, s, b, c, ink, muted, faint } = useBoutiqueStyles();
  const favoritesCtx = useFavorites();
  const numericId = parseInt(String(item.id), 10);
  const canFavorite = Number.isFinite(numericId) && numericId > 0;
  const isFav = canFavorite ? favoritesCtx.isFavorite(numericId) : false;
  const src = normalizeCurrency(item.currency);
  return (
    <Pressable accessibilityRole="button" onPress={onOpen} style={[b.card, width ? { width } : null]}>
      <View style={b.cardImg}>
        {item.image ? <ProductThumb uri={item.image} style={StyleSheet.absoluteFillObject} /> : <Ionicons name="image-outline" size={24} color={faint} />}
        {item.discount > 0 ? <View style={b.cardDiscount}><Text style={b.cardDiscountTxt}>{`-${item.discount}%`}</Text></View> : null}
        {canFavorite ? (
          <Pressable accessibilityRole="button" accessibilityLabel={isFav ? "Retirer des favoris" : "Ajouter aux favoris"} onPress={(e) => { e?.stopPropagation?.(); favoritesCtx.toggle(numericId); }} style={b.cardFav} hitSlop={6}>
            <Ionicons name={isFav ? "heart" : "heart-outline"} size={16} color={isFav ? "#C8441A" : "#FAFAFA"} />
          </Pressable>
        ) : null}
      </View>
      <View style={b.cardBody}>
        {item.reason ? <Text style={b.cardReason} numberOfLines={1}>{item.reason}</Text> : null}
        <Text style={b.cardTitle} numberOfLines={2}>{item.title}</Text>
        <View style={b.cardPriceRow}>
          <Text style={b.cardPrice}>{formatMoney(item.price, src, currency)}</Text>
          {item.oldPrice > item.price ? <Text style={b.cardOld}>{formatMoney(item.oldPrice, src, currency)}</Text> : null}
        </View>
        {item.reviews > 0 ? <Text style={b.cardMeta}>{`★ ${item.rating.toFixed(1)} · ${item.reviews} avis`}</Text> : null}
        {item.hasWholesale && item.wholesaleMinQty ? <Text style={b.cardWholesale}>{`Gros dès ${item.wholesaleMinQty} pcs`}</Text> : null}
      </View>
    </Pressable>
  );
}

const cBase = StyleSheet.create({
  cover: { height: 104, backgroundColor: "#1F1F1F", overflow: "hidden" },
  idRow: { flexDirection: "row", alignItems: "center", gap: 14, paddingHorizontal: 14, marginTop: -32 },
  logo: { width: 68, height: 68, borderRadius: 18, backgroundColor: "#1F1F1F", borderWidth: 3, borderColor: "#0A0A0A", overflow: "hidden", alignItems: "center", justifyContent: "center" },
  logoInitial: { color: "#FAFAFA", fontSize: 26, fontWeight: "900" },
  stats: { flex: 1, flexDirection: "row", marginTop: 30 },
  stat: { flex: 1, alignItems: "center", gap: 1 },
  statDivider: { borderLeftWidth: 1, borderLeftColor: "rgba(255,255,255,0.1)" },
  statVal: { color: "#FAFAFA", fontSize: 16, fontWeight: "900" },
  statLbl: { color: "#A3A3A3", fontSize: 11 },
  subline: { color: "#A3A3A3", fontSize: 12.5, paddingHorizontal: 14, marginTop: 10 },
  actions: { flexDirection: "row", gap: 10, paddingHorizontal: 14, marginTop: 12 },
  followBtn: { flex: 1, height: 42, borderRadius: 21, backgroundColor: "#C8441A", alignItems: "center", justifyContent: "center" },
  followBtnOn: { backgroundColor: "transparent", borderWidth: 1, borderColor: "rgba(255,255,255,0.3)" },
  followTxt: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
  followTxtOn: { color: "#FAFAFA" },
  msgBtn: { flex: 1, height: 42, borderRadius: 21, borderWidth: 1, borderColor: "rgba(255,255,255,0.25)", flexDirection: "row", gap: 7, alignItems: "center", justifyContent: "center" },
  msgTxt: { color: "#FAFAFA", fontSize: 14, fontWeight: "800" },
  ownerHint: { color: "#737373", fontSize: 11.5, paddingHorizontal: 14, paddingTop: 10 },
});
const bBase = StyleSheet.create({
  header: { backgroundColor: "#0A0A0A", borderBottomWidth: 1, borderBottomColor: "rgba(255,255,255,0.08)" },
  headRow: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 6, height: 66 },
  headBtn: { width: 46, height: 46, borderRadius: 23, alignItems: "center", justifyContent: "center" },
  headTitleWrap: { flex: 1, flexDirection: "row", alignItems: "center", gap: 5 },
  headTitle: { color: "#FAFAFA", fontSize: 20, fontWeight: "900", letterSpacing: -0.3, flexShrink: 1 },
  curChip: { height: 30, paddingHorizontal: 11, borderRadius: 15, backgroundColor: "rgba(255,255,255,0.08)", alignItems: "center", justifyContent: "center", marginRight: 6 },
  curChipTxt: { color: "#FAFAFA", fontSize: 12, fontWeight: "800" },
  searchInline: { flex: 1, height: 42, borderRadius: 21, backgroundColor: "#1B1B1B", flexDirection: "row", alignItems: "center", gap: 8, paddingHorizontal: 12, marginRight: 8 },
  searchInlineInput: { flex: 1, color: "#FAFAFA", fontSize: 15, paddingVertical: 0 },
  tabsLine: { flexDirection: "row", paddingHorizontal: 6 },
  tabItem: { flex: 1, alignItems: "center", paddingTop: 8 },
  tabLabel: { color: "#A3A3A3", fontSize: 13.5, fontWeight: "700", paddingBottom: 10 },
  tabLabelActive: { color: "#FAFAFA", fontWeight: "900" },
  tabBar: { height: 3, alignSelf: "stretch", marginHorizontal: 10, borderRadius: 2, backgroundColor: "transparent" },
  tabBarActive: { backgroundColor: "#C8441A" },  safe: { flex: 1, backgroundColor: "#0A0A0A" },
  bar: { flexDirection: "row", alignItems: "center", gap: 6, paddingHorizontal: 8, height: 54, backgroundColor: "#0A0A0A" },
  barBtn: { width: 40, height: 40, borderRadius: 20, alignItems: "center", justifyContent: "center" },
  barTitle: { flex: 1, color: "#FAFAFA", fontSize: 16, fontWeight: "900" },
  curBtn: { flexDirection: "row", alignItems: "center", gap: 4, height: 34, paddingHorizontal: 10, borderRadius: 17, backgroundColor: "rgba(255,255,255,0.08)" },
  curBtnTxt: { color: "#FAFAFA", fontSize: 12.5, fontWeight: "800" },
  tabs: { flexDirection: "row", backgroundColor: "#0A0A0A", borderBottomWidth: 1, borderBottomColor: "rgba(255,255,255,0.08)", paddingHorizontal: 8 },
  tab: { flex: 1, alignItems: "center", paddingVertical: 11, borderBottomWidth: 2, borderBottomColor: "transparent", marginBottom: -1 },
  tabActive: { borderBottomColor: "#C8441A" },
  tabTxt: { color: "#A3A3A3", fontSize: 13, fontWeight: "700" },
  tabTxtActive: { color: "#FAFAFA", fontWeight: "900" },
  body: { paddingHorizontal: 14, paddingTop: 14, gap: 20 },
  section: { gap: 14 },
  sectionHead: { flexDirection: "row", alignItems: "center", gap: 12 },
  sectionTitle: { color: "#FAFAFA", fontSize: 15.5, fontWeight: "900", letterSpacing: -0.2 },
  sectionHint: { color: "#A3A3A3", fontSize: 12, marginTop: 2 },
  link: { color: "#FAFAFA", fontSize: 13, fontWeight: "800", textDecorationLine: "underline" },
  timer: { paddingHorizontal: 10, height: 30, borderRadius: 8, backgroundColor: "#C8441A", justifyContent: "center" },
  timerTxt: { color: "#FFFFFF", fontSize: 13, fontWeight: "900", fontVariant: ["tabular-nums"] },
  grid: { flexDirection: "row", flexWrap: "wrap", justifyContent: "space-between", rowGap: 14 },
  gridCell: { width: "48.5%" },
  card: { borderRadius: 16, backgroundColor: "#161616", overflow: "hidden" },
  cardImg: { aspectRatio: 1, backgroundColor: "#1F1F1F", alignItems: "center", justifyContent: "center" },
  cardDiscount: { position: "absolute", left: 8, top: 8, paddingHorizontal: 7, height: 22, borderRadius: 6, backgroundColor: "#C8441A", justifyContent: "center" },
  cardDiscountTxt: { color: "#FFFFFF", fontSize: 11.5, fontWeight: "900" },
  cardFav: { position: "absolute", right: 8, top: 8, width: 32, height: 32, borderRadius: 16, backgroundColor: "rgba(0,0,0,0.45)", alignItems: "center", justifyContent: "center" },
  cardBody: { padding: 10, gap: 4 },
  cardTitle: { color: "#FAFAFA", fontSize: 13, fontWeight: "700", lineHeight: 17 },
  cardPriceRow: { flexDirection: "row", alignItems: "baseline", gap: 6, flexWrap: "wrap" },
  cardPrice: { color: "#FAFAFA", fontSize: 14.5, fontWeight: "900" },
  cardOld: { color: "#737373", fontSize: 12, textDecorationLine: "line-through" },
  cardMeta: { color: "#A3A3A3", fontSize: 11.5 },
  cardReason: { color: "#C8441A", fontSize: 10.5, fontWeight: "900", textTransform: "uppercase", letterSpacing: 0.3 },
  cardWholesale: { color: "#4ADE80", fontSize: 11.5, fontWeight: "800" },
  bulkCard: { width: 250, flexDirection: "row", gap: 10, padding: 10, borderRadius: 16, backgroundColor: "#161616" },
  bulkImg: { width: 70, height: 70, borderRadius: 12, overflow: "hidden", backgroundColor: "#1F1F1F" },
  bulkTitle: { color: "#FAFAFA", fontSize: 13, fontWeight: "700" },
  bulkPrice: { color: "#FAFAFA", fontSize: 15, fontWeight: "900" },
  bulkQty: { color: "#4ADE80", fontSize: 12, fontWeight: "800" },
  outlineBtn: { height: 46, borderRadius: 14, borderWidth: 1, borderColor: "rgba(255,255,255,0.18)", alignItems: "center", justifyContent: "center" },
  outlineBtnTxt: { color: "#FAFAFA", fontSize: 14, fontWeight: "800" },
  searchBox: { flexDirection: "row", alignItems: "center", gap: 10, height: 46, paddingHorizontal: 14, borderRadius: 14, backgroundColor: "#161616" },
  searchInput: { flex: 1, color: "#FAFAFA", fontSize: 14, paddingVertical: 0 },
  chip: { height: 36, paddingHorizontal: 14, borderRadius: 18, backgroundColor: "#161616", justifyContent: "center" },
  chipActive: { backgroundColor: "#FAFAFA" },
  chipTxt: { color: "#D4D4D4", fontSize: 13, fontWeight: "700" },
  chipTxtActive: { color: "#141414", fontWeight: "900" },
  sortChip: { height: 32, paddingHorizontal: 12, borderRadius: 16, borderWidth: 1, borderColor: "rgba(255,255,255,0.12)", justifyContent: "center" },
  sortChipActive: { borderColor: "#C8441A", backgroundColor: "rgba(200,68,26,0.15)" },
  sortTxt: { color: "#A3A3A3", fontSize: 12.5, fontWeight: "700" },
  sortTxtActive: { color: "#FAFAFA", fontWeight: "900" },
  emptyCard: { borderRadius: 16, backgroundColor: "#161616", padding: 18, gap: 6 },
  emptyTitle: { color: "#FAFAFA", fontSize: 16, fontWeight: "900" },
  emptyText: { color: "#A3A3A3", fontSize: 13, lineHeight: 19 },
  ratingBox: { flexDirection: "row", alignItems: "center", gap: 14, padding: 16, borderRadius: 16, backgroundColor: "#161616" },
  ratingBig: { color: "#FAFAFA", fontSize: 40, fontWeight: "900", letterSpacing: -1 },
  ratingStars: { color: "#C8441A", fontSize: 18, letterSpacing: 2 },
  reviewRow: { flexDirection: "row", gap: 12, paddingVertical: 12, borderBottomWidth: 1, borderBottomColor: "rgba(255,255,255,0.07)" },
  reviewAvatar: { width: 40, height: 40, borderRadius: 20, backgroundColor: "#1F1F1F" },
  reviewAvatarEmpty: { alignItems: "center", justifyContent: "center" },
  reviewInitial: { color: "#FAFAFA", fontSize: 15, fontWeight: "900" },
  reviewHead: { flexDirection: "row", alignItems: "center", gap: 8 },
  reviewName: { flex: 1, color: "#FAFAFA", fontSize: 13.5, fontWeight: "800" },
  reviewDate: { color: "#737373", fontSize: 11.5 },
  reviewStars: { color: "#C8441A", fontSize: 13, letterSpacing: 1 },
  reviewText: { color: "#D4D4D4", fontSize: 13, lineHeight: 19 },
  infoCard: { borderRadius: 16, backgroundColor: "#161616", padding: 16, gap: 10 },
  infoText: { color: "#D4D4D4", fontSize: 13.5, lineHeight: 20 },
  infoRow: { gap: 3, paddingTop: 8, borderTopWidth: 1, borderTopColor: "rgba(255,255,255,0.07)" },
  infoLabel: { color: "#A3A3A3", fontSize: 12 },
  infoValue: { color: "#FAFAFA", fontSize: 13.5, fontWeight: "600", lineHeight: 19 },
});

// ─────────────────────────────────────────────────────────────────────────────
// Thème : les styles sont écrits pour le mode sombre ; en mode clair les couleurs
// sont converties une seule fois (mémoïsé) vers la palette claire de l'application.
// ─────────────────────────────────────────────────────────────────────────────
const LIGHT_MAP: Record<string, string> = {
  "#0a0a0a": "#FFFFFF",
  "#161616": "#F4F4F5",
  "#1b1b1b": "#EFEFF0",
  "#1f1f1f": "#E9E9EB",
  "#fafafa": "#141414",
  "#141414": "#FFFFFF",
  "#a3a3a3": "#6B6B6B",
  "#d4d4d4": "#3D3D3D",
  "#e5e5e5": "#2B2B2B",
  "#737373": "#7A7A7A",
};

function lightColor(value: string): string {
  const key = value.toLowerCase();
  if (LIGHT_MAP[key]) return LIGHT_MAP[key];
  const m = key.match(/^rgba\(255,\s*255,\s*255,\s*([0-9.]+)\)$/);
  if (m && Number(m[1]) <= 0.3) return `rgba(0,0,0,${m[1]})`;
  const g = key.match(/^rgba\(163,\s*163,\s*163,\s*([0-9.]+)\)$/);
  if (g) return `rgba(90,90,90,${g[1]})`;
  return value;
}

function themedStyles<T extends Record<string, any>>(base: T, isDark: boolean): T {
  if (isDark) return base;
  const out: Record<string, any> = {};
  for (const key of Object.keys(base)) {
    const style = base[key];
    if (!style || typeof style !== "object") { out[key] = style; continue; }
    const next: Record<string, any> = {};
    for (const prop of Object.keys(style)) {
      const v = style[prop];
      next[prop] = typeof v === "string" && /color/i.test(prop) ? lightColor(v) : v;
    }
    out[key] = next;
  }
  return out as T;
}

function useBoutiqueStyles() {
  const { mode } = useTheme();
  const isDark = mode === "dark";
  return useMemo(() => ({
    isDark,
    s: themedStyles(sBase, isDark),
    b: themedStyles(bBase, isDark),
    c: themedStyles(cBase, isDark),
    ink: isDark ? "#FAFAFA" : "#141414",
    muted: isDark ? "#A3A3A3" : "#6B6B6B",
    faint: isDark ? "#737373" : "#8A8A8A",
  }), [isDark]);
}

// ─────────────────────────────────────────────────────────────────────────────
// Small components
// ─────────────────────────────────────────────────────────────────────────────
function TimerCell({ value, label }: { value: string; label: string }) {
  const { isDark, s, b, c, ink, muted, faint } = useBoutiqueStyles();
  return (
    <View style={s.timerCell}>
      <Text style={s.timerVal}>{value}</Text>
      <Text style={s.timerLbl}>{label}</Text>
    </View>
  );
}

function FlashCard({ item, currency, onOpen }: { item: FlashItem; currency: Currency; onOpen: () => void }) {
  const { isDark, s, b, c, ink, muted, faint } = useBoutiqueStyles();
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
            <Ionicons name="image-outline" size={22} color={muted} />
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
        <Pressable style={s.fcardAction}><Ionicons name="eye-outline" size={11} color={muted} /></Pressable>
        <Pressable style={s.fcardAction} onPress={handleFav}>
          <Ionicons
            name={isFav ? "heart" : "heart-outline"}
            size={11}
            color={isFav ? "#C8441A" : "#A3A3A3"}
          />
        </Pressable>
        <Pressable style={s.fcardAction}><Ionicons name="share-social-outline" size={11} color={muted} /></Pressable>
      </View>
    </Pressable>
  );
}

function BulkCard({ item, currency, onOpen }: { item: BulkItem; currency: Currency; onOpen?: () => void }) {
  const { isDark, s, b, c, ink, muted, faint } = useBoutiqueStyles();
  return (
    <Pressable accessibilityRole="button" onPress={onOpen} style={s.bcard}>
      <View style={s.bcardImageWrap}>
        {item.image ? (
          <Image source={{ uri: item.image }} style={s.bcardImage} />
        ) : (
          <View style={s.fcardImageFallback}>
            <Ionicons name="cube-outline" size={20} color={muted} />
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
  const { isDark, s, b, c, ink, muted, faint } = useBoutiqueStyles();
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
  const { isDark, s, b, c, ink, muted, faint } = useBoutiqueStyles();
  return (
    <View style={s.bcard}>
      <Animated.View style={[s.skBlock, { height: 70, opacity }]} />
      <Animated.View style={[s.skLine, { width: "75%", opacity }]} />
      <Animated.View style={[s.skLine, { width: "55%", opacity }]} />
    </View>
  );
}

const CAROUSEL_SLIDES = [
  { id: "c1", img: "https://images.unsplash.com/photo-1607082348824-0a96f2a4b9da?auto=format&fit=crop&w=900&q=70", title: "Super Offres -70%", sub: "Sur des milliers de produits", accent: "#C8441A" },
  { id: "c2", img: "https://images.unsplash.com/photo-1607083206869-4c7672e72a8a?auto=format&fit=crop&w=900&q=70", title: "Livraison rapide", sub: "Partout dans le monde", accent: "#3B82F6" },
  { id: "c3", img: "https://images.unsplash.com/photo-1607082350899-7e105aa886ae?auto=format&fit=crop&w=900&q=70", title: "Rejoignez notre chaîne", sub: "Offres exclusives", accent: "#C8441A" },
  { id: "c4", img: "https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?auto=format&fit=crop&w=900&q=70", title: "Nouveautés Tech", sub: "Smartphones, laptops, audio", accent: "#22C55E" },
  { id: "c5", img: "https://images.unsplash.com/photo-1571781926291-c477ebfd024b?auto=format&fit=crop&w=900&q=70", title: "Beauté Premium", sub: "Marques certifiées", accent: "#F59E0B" },
];

function BannerCarousel({ slides, fallbackName, fallbackCategory, logo, storeName, verified }: { slides: string[]; fallbackName?: string; fallbackCategory?: string; logo?: string | null; storeName?: string; verified?: boolean }) {
  const { isDark, s, b, c, ink, muted, faint } = useBoutiqueStyles();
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
            <Text style={{ color: "#C8441A", fontSize: 20, fontWeight: "900" }}>
              {(storeName || fallbackName || "B").trim().charAt(0).toUpperCase()}
            </Text>
          )}
        </View>
        <View style={{ flex: 1, gap: 2 }}>
          <View style={{ flexDirection: "row", alignItems: "center", gap: 5 }}>
            <Text style={{ color: "#FFFFFF", fontSize: 13, fontWeight: "900" }} numberOfLines={1}>
              {storeName || fallbackName || "Boutique"}
            </Text>
            {verified ? <Ionicons name="checkmark-circle" size={14} color="#C8441A" /> : null}
          </View>
          {fallbackCategory ? (
            <Text style={{ color: "#D4D4D4", fontSize: 10, fontWeight: "700" }}>{fallbackCategory}</Text>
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
const sBase = StyleSheet.create({
  // ── Vitrine boutique ──
  shopHero: { marginHorizontal: -8, marginTop: -8, gap: 0 },
  shopCover: { height: 170, backgroundColor: "#1F1F1F", overflow: "hidden" },
  shopIdentity: { flexDirection: "row", alignItems: "flex-end", justifyContent: "space-between", paddingHorizontal: 16, marginTop: -38 },
  shopLogo: { width: 84, height: 84, borderRadius: 22, backgroundColor: "#1F1F1F", borderWidth: 3, borderColor: "#0A0A0A", overflow: "hidden", alignItems: "center", justifyContent: "center" },
  shopLogoInitial: { color: "#FAFAFA", fontSize: 32, fontWeight: "900" },
  shopCtaRow: { flexDirection: "row", alignItems: "center", gap: 8, paddingBottom: 4 },
  shopFollowBtn: { height: 40, paddingHorizontal: 20, borderRadius: 20, backgroundColor: "#C8441A", alignItems: "center", justifyContent: "center" },
  shopFollowBtnOn: { backgroundColor: "transparent", borderWidth: 1, borderColor: "rgba(255,255,255,0.35)" },
  shopFollowTxt: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
  shopFollowTxtOn: { color: "#FAFAFA" },
  shopContactBtn: { width: 40, height: 40, borderRadius: 20, borderWidth: 1, borderColor: "rgba(255,255,255,0.35)", alignItems: "center", justifyContent: "center" },
  shopOwnerPill: { paddingHorizontal: 12, height: 32, borderRadius: 16, backgroundColor: "rgba(255,255,255,0.08)", justifyContent: "center" },
  shopOwnerTxt: { color: "#D4D4D4", fontSize: 12, fontWeight: "700" },
  shopInfo: { paddingHorizontal: 16, paddingTop: 12, paddingBottom: 6, gap: 8 },
  shopNameRow: { flexDirection: "row", alignItems: "center", gap: 6 },
  shopNameTxt: { color: "#FAFAFA", fontSize: 24, fontWeight: "900", letterSpacing: -0.5, flexShrink: 1 },
  shopMetaTxt: { color: "#A3A3A3", fontSize: 13 },
  shopStats: { flexDirection: "row", marginTop: 4, paddingVertical: 12, borderRadius: 16, backgroundColor: "rgba(255,255,255,0.05)" },
  shopStat: { flex: 1, alignItems: "center", gap: 2 },
  shopStatDivider: { borderLeftWidth: 1, borderLeftColor: "rgba(255,255,255,0.08)" },
  shopStatValue: { color: "#FAFAFA", fontSize: 17, fontWeight: "900" },
  shopStatLabel: { color: "#A3A3A3", fontSize: 11.5 },
  shopSocial: { flexDirection: "row", alignItems: "center", gap: 6, paddingHorizontal: 12, height: 32, borderRadius: 16, backgroundColor: "rgba(255,255,255,0.06)" },
  shopSocialTxt: { color: "#E5E5E5", fontSize: 12, fontWeight: "700" },
  safe: { flex: 1, backgroundColor: "#0A0A0A" },
  scroll: { padding: 8, gap: 10 },

  supplierHeroCard: {
    minHeight: 176,
    borderRadius: 16,
    overflow: "hidden",
    position: "relative",
    borderWidth: 1,
    borderColor: "rgba(163,163,163,0.22)",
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
    backgroundColor: "rgba(0,0,0,0.58)",
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.16)",
  },
  supplierCategoryText: { color: "#FAFAFA", fontSize: 10, fontWeight: "800" },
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
    borderColor: "#C8441A",
    backgroundColor: "rgba(0,0,0,0.42)",
  },
  supplierContactBtn: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 8,
    minWidth: 104,
    height: 34,
    borderRadius: 10,
    backgroundColor: "#C8441A",
  },
  supplierFollowTxt: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
  supplierContactTxt: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
  supplierMetaLine: { flexDirection: "row", alignItems: "center", gap: 8, justifyContent: "flex-start" },
  supplierMetaText: { color: "#FAFAFA", fontSize: 10.5, fontWeight: "700", flexShrink: 1 },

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
    borderColor: "rgba(163,163,163,0.14)",
  },
  supplierTrustText: { color: "#D4D4D4", fontSize: 9, fontWeight: "800" },

  topBar: {
    paddingHorizontal: 8,
    paddingTop: 2,
    paddingBottom: 4,
    gap: 6,
    backgroundColor: "rgba(7,11,20,0.96)",
    borderBottomWidth: 1,
    borderBottomColor: "rgba(163,163,163,0.10)",
  },
  topRow1: { flexDirection: "row", alignItems: "center", gap: 6 },
  topRow2: { flexDirection: "row", alignItems: "center", justifyContent: "flex-end", gap: 6 },
  topCurPills: {
    flexDirection: "row",
    backgroundColor: "rgba(163,163,163,0.10)",
    borderRadius: 999,
    padding: 2,
    borderWidth: 1,
    borderColor: "rgba(163,163,163,0.16)",
  },
  topCurPill: {
    paddingHorizontal: 7,
    paddingVertical: 3,
    borderRadius: 999,
  },
  topCurPillActive: { backgroundColor: "#C8441A" },
  topCurPillTxt: { color: "#A3A3A3", fontSize: 9, fontWeight: "800" },
  topCurPillTxtActive: { color: "#FFFFFF" },
  topSearchFull: {
    flex: 1,
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
    backgroundColor: "rgba(163,163,163,0.10)",
    borderRadius: 999,
    paddingLeft: 10,
    paddingRight: 4,
    paddingVertical: 4,
    borderWidth: 1,
    borderColor: "rgba(163,163,163,0.16)",
  },
  searchSubmitBtn: {
    width: 24,
    height: 24,
    borderRadius: 12,
    backgroundColor: "#C8441A",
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
    backgroundColor: "rgba(163,163,163,0.10)",
    borderWidth: 1,
    borderColor: "rgba(163,163,163,0.16)",
  },
  actionBtnTxt: { color: "#FAFAFA", fontSize: 9.5, fontWeight: "800" },
  iconBtn: {
    width: 26,
    height: 26,
    borderRadius: 8,
    backgroundColor: "rgba(163,163,163,0.10)",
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
    backgroundColor: "#C8441A",
    alignItems: "center",
    justifyContent: "center",
  },
  bellBadgeTxt: { color: "#FFFFFF", fontSize: 7.5, fontWeight: "900" },
  brandPill: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 4 },
  brandLogo: {
    width: 18,
    height: 18,
    borderRadius: 5,
    backgroundColor: "#C8441A",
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
    backgroundColor: "rgba(163,163,163,0.10)",
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 4,
  },
  topSearchInput: { flex: 1, color: "#FAFAFA", fontSize: 10, paddingVertical: 0 },
  curBtn: {
    flexDirection: "row",
    alignItems: "center",
    gap: 2,
    paddingHorizontal: 6,
    paddingVertical: 4,
    borderRadius: 8,
    backgroundColor: "rgba(163,163,163,0.10)",
  },
  curBtnTxt: { color: "#FAFAFA", fontSize: 10, fontWeight: "800" },
  avaBtn: {
    flexDirection: "row",
    alignItems: "center",
    gap: 2,
    paddingHorizontal: 4,
    paddingVertical: 2,
    borderRadius: 8,
    backgroundColor: "rgba(163,163,163,0.10)",
  },
  avaImg: {
    width: 18,
    height: 18,
    borderRadius: 9,
    backgroundColor: "#C8441A",
    alignItems: "center",
    justifyContent: "center",
  },
  avaTxt: { color: "#FFFFFF", fontSize: 9, fontWeight: "900" },

  // Carousel hero
  carouselWrap: { borderRadius: 12, overflow: "hidden", height: 88, position: "relative", borderWidth: 1, borderColor: "rgba(163,163,163,0.14)" },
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
  miniPromoSub: { color: "#D4D4D4", fontSize: 8, fontWeight: "700", marginTop: 1 },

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
  coverFallbackSub: { color: "#D4D4D4", fontSize: 12, fontWeight: "800", maxWidth: "82%" },

  // Profile card
  profileCard: {
    backgroundColor: "rgba(13,17,28,0.98)",
    borderRadius: 14,
    padding: 10,
    borderWidth: 1,
    borderColor: "rgba(163,163,163,0.12)",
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
  avatarMark: { color: "#C8441A", fontSize: 16, fontWeight: "900" },
  avatarMarkSub: { color: "#141414", fontSize: 6, fontWeight: "900", letterSpacing: 0.6 },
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
  handle: { color: "#FAFAFA", fontSize: 11, fontWeight: "900" },
  handlePill: { color: "#C8441A", fontSize: 9, fontWeight: "800" },
  statsRow: { flexDirection: "row", flexWrap: "wrap", gap: 8, marginTop: 4 },
  statsCell: { gap: 1 },
  statsHRow: { flexDirection: "row", alignItems: "center", gap: 3 },
  starsTxt: { color: "#FAFAFA", fontSize: 10.5, fontWeight: "900" },
  starsRow: { color: "#F1B21F", fontSize: 10, fontWeight: "900" },
  statsValue: { color: "#FAFAFA", fontSize: 10.5, fontWeight: "900" },
  statsHint: { color: "#A3A3A3", fontSize: 8.5, fontWeight: "700" },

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
    borderColor: "rgba(200,68,26,0.45)",
  },
  ctaGhostTxt: { color: "#C8441A", fontSize: 11, fontWeight: "900" },
  ctaGhostMini: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 3,
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: "rgba(200,68,26,0.45)",
  },
  ctaGhostMiniTxt: { color: "#C8441A", fontSize: 9, fontWeight: "800" },
  ctaMessage: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 6,
    paddingHorizontal: 16,
    paddingVertical: 9,
    borderRadius: 10,
    backgroundColor: "#C8441A",
  },
  ctaMessageTxt: { color: "#FFFFFF", fontSize: 12, fontWeight: "900" },
  reassureRow: { flex: 1, flexDirection: "row", flexWrap: "wrap", gap: 4, alignContent: "flex-start" },
  reassureCard: {
    flexBasis: "48%",
    flexGrow: 1,
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
    backgroundColor: "rgba(163,163,163,0.06)",
    borderRadius: 8,
    paddingHorizontal: 6,
    paddingVertical: 5,
    borderWidth: 1,
    borderColor: "rgba(163,163,163,0.10)",
  },
  reassureTitle: { color: "#FAFAFA", fontSize: 9, fontWeight: "900" },
  reassureHint: { color: "#A3A3A3", fontSize: 8, fontWeight: "700" },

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
  socialChipTxt: { color: "#FAFAFA", fontSize: 9, fontWeight: "800" },

  // Tabs
  tabsRow: {
    backgroundColor: "rgba(13,17,28,0.98)",
    borderRadius: 12,
    paddingVertical: 4,
    borderWidth: 1,
    borderColor: "rgba(163,163,163,0.12)",
  },
  tabBtn: { paddingHorizontal: 12, paddingTop: 12, alignItems: "center" },
  tabIconRow: { flexDirection: "row", alignItems: "center", gap: 4 },
  tabLbl: { color: "#A3A3A3", fontSize: 14, fontWeight: "800" },
  tabLblActive: { color: "#FAFAFA", fontWeight: "900" },
  tabLblSuffix: { color: "#737373", fontSize: 12, fontWeight: "700" },
  tabUnderline: { height: 3, width: "85%", backgroundColor: "#C8441A", marginTop: 8, borderRadius: 2 },
  tabUnderlineGhost: { height: 3, marginTop: 8 },

  // Stat cards
  statCardsRow: { gap: 6, paddingVertical: 2 },
  statCard: {
    minWidth: 110,
    paddingHorizontal: 10,
    paddingVertical: 8,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: "rgba(163,163,163,0.12)",
    backgroundColor: "rgba(13,17,28,0.98)",
    gap: 2,
  },
  statCardLbl: { color: "#A3A3A3", fontSize: 9, fontWeight: "800" },
  statCardVal: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
  statCardHint: { color: "#737373", fontSize: 8.5, fontWeight: "700" },

  // Currency switcher
  curRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
    backgroundColor: "rgba(13,17,28,0.98)",
    borderRadius: 12,
    padding: 8,
    borderWidth: 1,
    borderColor: "rgba(163,163,163,0.10)",
  },
  curLabel: { color: "#A3A3A3", fontSize: 10, fontWeight: "800" },
  curPills: { flexDirection: "row", gap: 4, flex: 1, justifyContent: "flex-end", flexWrap: "wrap" },
  curPill: {
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: 999,
    backgroundColor: "rgba(163,163,163,0.10)",
    borderWidth: 1,
    borderColor: "transparent",
  },
  curPillActive: { backgroundColor: "rgba(200,68,26,0.18)", borderColor: "rgba(200,68,26,0.45)" },
  curPillTxt: { color: "#D4D4D4", fontSize: 9.5, fontWeight: "900" },
  curPillTxtActive: { color: "#C8441A" },

  // Cat chips
  catChipsRow: { gap: 6 },
  catChip: { paddingHorizontal: 10, paddingVertical: 6, borderRadius: 999, backgroundColor: "rgba(163,163,163,0.10)", borderWidth: 1, borderColor: "rgba(163,163,163,0.12)" },
  catChipActive: { backgroundColor: "rgba(200,68,26,0.18)", borderColor: "rgba(200,68,26,0.45)" },
  catChipTxt: { color: "#D4D4D4", fontSize: 10, fontWeight: "800" },
  catChipTxtActive: { color: "#C8441A" },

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
  newBadgeTxt: { color: "#141414", fontSize: 8, fontWeight: "900" },

  // Section card
  sectionCard: {
    backgroundColor: "rgba(13,17,28,0.98)",
    borderRadius: 14,
    padding: 10,
    borderWidth: 1,
    borderColor: "rgba(163,163,163,0.12)",
    gap: 8,
  },
  emptyBoutiqueCard: {
    flexDirection: "row",
    alignItems: "center",
    gap: 12,
    padding: 14,
    borderRadius: 16,
    backgroundColor: "rgba(200,68,26,0.10)",
    borderWidth: 1,
    borderColor: "rgba(200,68,26,0.28)",
  },
  emptyBoutiqueIcon: {
    width: 48,
    height: 48,
    borderRadius: 16,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(200,68,26,0.16)",
  },
  emptyBoutiqueTitle: { color: "#FFFFFF", fontSize: 13, fontWeight: "900" },
  emptyBoutiqueText: { color: "#D4D4D4", fontSize: 10, lineHeight: 15, fontWeight: "700", marginTop: 3 },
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
  sectionHint: { color: "#A3A3A3", fontSize: 9, fontWeight: "700", marginTop: 2 },
  timerWrap: { flexDirection: "row", alignItems: "center", gap: 4 },
  timerHint: { color: "#A3A3A3", fontSize: 8.5, fontWeight: "700" },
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
    backgroundColor: "rgba(163,163,163,0.10)",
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
    borderColor: "rgba(163,163,163,0.12)",
    gap: 3,
  },
  fcardImageWrap: { borderRadius: 8, overflow: "hidden", backgroundColor: "rgba(255,255,255,0.04)", height: 108, position: "relative" },
  fcardImage: { width: "100%", height: "100%", resizeMode: "cover" },
  fcardImageFallback: { width: "100%", height: "100%", alignItems: "center", justifyContent: "center", backgroundColor: "rgba(163,163,163,0.12)" },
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
  fcardTopTxt: { color: "#141414", fontSize: 8, fontWeight: "900" },
  fcardCat: { color: "#A3A3A3", fontSize: 8, fontWeight: "800" },
  fcardTitle: { color: "#FAFAFA", fontSize: 10.5, fontWeight: "900" },
  fcardRatingRow: { flexDirection: "row", alignItems: "center", gap: 3 },
  fcardRating: { color: "#D4D4D4", fontSize: 8.5, fontWeight: "700" },
  fcardPriceRow: { flexDirection: "row", alignItems: "baseline", gap: 4 },
  fcardPrice: { color: "#C8441A", fontSize: 11, fontWeight: "900" },
  fcardOld: { color: "#737373", fontSize: 8.5, fontWeight: "700", textDecorationLine: "line-through" },
  fcardSrc: { color: "#A3A3A3", fontSize: 8, fontWeight: "700" },
  fcardCta: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 4,
    backgroundColor: "#C8441A",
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
    backgroundColor: "rgba(163,163,163,0.06)",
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
  reviewHint: { color: "#A3A3A3", fontSize: 8.5, fontWeight: "700", marginTop: 2 },
  reviewScoreWrap: { flexDirection: "row", alignItems: "baseline" },
  reviewScore: { color: "#FFFFFF", fontSize: 22, fontWeight: "900" },
  reviewScoreSlash: { color: "#A3A3A3", fontSize: 11, fontWeight: "800" },
  barRow: { flexDirection: "row", alignItems: "center", gap: 4, marginVertical: 1.5 },
  barStar: { color: "#A3A3A3", fontSize: 8.5, fontWeight: "800", width: 16 },
  barTrack: { flex: 1, height: 4, borderRadius: 2, backgroundColor: "rgba(163,163,163,0.18)", overflow: "hidden" },
  barFill: { height: "100%", backgroundColor: "#F59E0B" },
  barPct: { color: "#A3A3A3", fontSize: 8.5, fontWeight: "800", width: 26, textAlign: "right" },

  reviewItemsRow: { flexDirection: "row", gap: 6, flexWrap: "wrap" },
  reviewItem: { flex: 1, minWidth: 140, flexDirection: "row", gap: 6, padding: 6, backgroundColor: "rgba(163,163,163,0.06)", borderRadius: 10, borderWidth: 1, borderColor: "rgba(163,163,163,0.10)" },
  reviewAvatar: { width: 28, height: 28, borderRadius: 14, backgroundColor: "#1F2937" },
  reviewAvatarFallback: { alignItems: "center", justifyContent: "center", backgroundColor: "rgba(200,68,26,0.25)" },
  reviewAvatarFallbackTxt: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
  reviewItemHead: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
  reviewName: { color: "#FAFAFA", fontSize: 10, fontWeight: "900" },
  reviewTime: { color: "#A3A3A3", fontSize: 8, fontWeight: "700" },
  starsRowReview: { color: "#F1B21F", fontSize: 9, marginTop: 1 },
  reviewText: { color: "#D4D4D4", fontSize: 9.5, fontWeight: "600", marginTop: 2 },

  // Bulk
  bulkHead: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
  seeAllBtn: { paddingHorizontal: 10, paddingVertical: 5, borderRadius: 999, backgroundColor: "rgba(200,68,26,0.18)", borderWidth: 1, borderColor: "rgba(200,68,26,0.45)" },
  seeAllTxt: { color: "#C8441A", fontSize: 9.5, fontWeight: "900" },
  bcard: { width: 120, padding: 6, borderRadius: 10, backgroundColor: "rgba(15,14,24,0.92)", borderWidth: 1, borderColor: "rgba(163,163,163,0.12)", gap: 3 },
  bcardImageWrap: { borderRadius: 8, overflow: "hidden", backgroundColor: "rgba(255,255,255,0.04)", height: 70, position: "relative" },
  bcardImage: { width: "100%", height: "100%", resizeMode: "cover" },
  bcardDiscount: { position: "absolute", top: 4, left: 4, paddingHorizontal: 5, paddingVertical: 2, borderRadius: 4, backgroundColor: "#EF4444" },
  bcardQty: { position: "absolute", top: 4, right: 4, paddingHorizontal: 5, paddingVertical: 2, borderRadius: 4, backgroundColor: "rgba(13,17,28,0.92)", borderWidth: 1, borderColor: "rgba(163,163,163,0.18)" },
  bcardQtyTxt: { color: "#FAFAFA", fontSize: 8.5, fontWeight: "900" },
  bcardTitle: { color: "#FAFAFA", fontSize: 9.5, fontWeight: "900" },
  bcardFrom: { color: "#A3A3A3", fontSize: 8.5, fontWeight: "700" },
  bcardPrice: { color: "#C8441A", fontSize: 10, fontWeight: "900" },
  bcardOld: { color: "#737373", fontSize: 8, fontWeight: "700", textDecorationLine: "line-through" },

  // Trust
  trustFooter: { flexDirection: "row", flexWrap: "wrap", gap: 6, padding: 8, borderRadius: 12, backgroundColor: "rgba(13,17,28,0.98)", borderWidth: 1, borderColor: "rgba(163,163,163,0.12)" },
  trustItem: { flexBasis: "48%", flexGrow: 1, flexDirection: "row", alignItems: "center", gap: 6, padding: 6, borderRadius: 8, backgroundColor: "rgba(163,163,163,0.06)" },
  trustIcon: { width: 28, height: 28, borderRadius: 8, backgroundColor: "rgba(200,68,26,0.18)", alignItems: "center", justifyContent: "center" },
  trustTitle: { color: "#161616", fontSize: 10, fontWeight: "900" },
  trustHint: { color: "#4B5563", fontSize: 8.5, fontWeight: "700" },

  // Skeleton
  skBlock: { borderRadius: 8, backgroundColor: "rgba(163,163,163,0.16)" },
  skLine: { height: 8, marginTop: 5, borderRadius: 4, backgroundColor: "rgba(163,163,163,0.16)" },

  // More products grid
  moreGrid: { flexDirection: "row", flexWrap: "wrap", gap: 8 },
  moreGridCell: { width: "48%" },

  // Paginating
  paginatingRow: { flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 6, paddingVertical: 12 },
  paginatingDot: { width: 6, height: 6, borderRadius: 3, backgroundColor: "#C8441A" },
  paginatingTxt: { color: "#A3A3A3", fontSize: 9.5, fontWeight: "800", marginLeft: 6 },

  // Modal
  modalBackdrop: { flex: 1, backgroundColor: "rgba(4,6,10,0.6)", alignItems: "center", justifyContent: "center", padding: 24 },
  modalCard: { width: "100%", maxWidth: 320, padding: 14, borderRadius: 16, backgroundColor: "rgba(11,17,24,0.98)", borderWidth: 1, borderColor: "rgba(163,163,163,0.16)" },
  modalTitle: { color: "#FFFFFF", fontSize: 13, fontWeight: "900", marginBottom: 8 },
  modalRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", paddingHorizontal: 10, paddingVertical: 10, borderRadius: 10, marginBottom: 4 },
  modalRowActive: { backgroundColor: "rgba(200,68,26,0.16)", borderWidth: 1, borderColor: "rgba(200,68,26,0.45)" },
  modalRowTxt: { color: "#FAFAFA", fontSize: 12, fontWeight: "800" },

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
  avatarMarkLg: { color: "#C8441A", fontSize: 22, fontWeight: "900" },
  avatarMarkSubLg: { color: "#141414", fontSize: 7, fontWeight: "900", letterSpacing: 0.6 },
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
  storeHandle: { color: "#C8441A", fontSize: 10, fontWeight: "800" },

  // Stats strip
  storeStatsStrip: {
    flexDirection: "row",
    alignItems: "center",
    backgroundColor: "rgba(163,163,163,0.06)",
    borderRadius: 10,
    paddingVertical: 10,
    paddingHorizontal: 6,
    borderWidth: 1,
    borderColor: "rgba(163,163,163,0.10)",
  },
  storeStatItem: { flex: 1, alignItems: "center", gap: 3 },
  storeStatDivider: { width: 1, height: 30, backgroundColor: "rgba(163,163,163,0.18)" },
  storeStatValue: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
  storeStatLabel: { color: "#A3A3A3", fontSize: 8, fontWeight: "700", textAlign: "center" },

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
    borderColor: "#C8441A",
    backgroundColor: "rgba(200,68,26,0.08)",
  },
  ctaContactTxt: { color: "#C8441A", fontSize: 12, fontWeight: "900" },
});
