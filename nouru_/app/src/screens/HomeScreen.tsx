import React, { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
  ActivityIndicator,
  Animated,
  Dimensions,
  Easing,
  FlatList,
  Image,
  ImageBackground,
  Platform,
  Pressable,
  SafeAreaView,
  ScrollView,
  StatusBar,
  StyleSheet,
  Text,
  TextInput,
  View,
  ViewToken,
} from "react-native";
import * as Location from "expo-location";
import * as ImagePicker from "expo-image-picker";
import { LinearGradient } from "expo-linear-gradient";
import StoresMapSurface from "../components/StoresMapSurface";

import { endpoints } from "../api/endpoints";
import { apiGetJson, apiPostJson, apiPostMultipart } from "../api/http";
import { useAuth } from "../auth/AuthContext";
import { colors } from "../theme/colors";
import type { Product } from "../types/Product";
import type { BoutiqueRef } from "./BoutiqueScreen";
import type { ConversationLaunchTarget } from "./ConversationsScreen";
import SmartHomeSections from "../modules/home/SmartHomeSections";
import type { SmartHomeResponse } from "../modules/home/types";

// ─────────────────────────────────────────────────────────────────────────────
// Types & constants
// ─────────────────────────────────────────────────────────────────────────────

type Slide = {
  key: string;
  title: string;
  subtitle: string;
  cta: string;
  backgroundColor: string;
};

const SLIDES: Slide[] = [
  {
    key: "slide-1",
    title: "Our Fashion Trends",
    subtitle: "Discover New Seasonal Arrivals",
    cta: "Shop Now",
    backgroundColor: "#E7ECF0",
  },
  {
    key: "slide-2",
    title: "Kitchen Collection",
    subtitle: "Electric Sale — Start at $125.00",
    cta: "Shop Now",
    backgroundColor: "#D1D2D6",
  },
  {
    key: "slide-3",
    title: "Mega Sale",
    subtitle: "Autumn Season Clothing — 40% Off",
    cta: "Shop Now",
    backgroundColor: "#D2D6D9",
  },
];

const FEATURED_CATEGORIES = [
  "Mode",
  "Beauté & Bien-être",
  "Électronique",
  "Bébés & Enfants",
  "Maison",
  "Sports & Loisirs",
  "Alimentation",
  "Informatique",
] as const;

const MENU_ITEMS = [
  "Accueil",
  "Magasin",
  "Fournisseurs",
  "FAQs",
  "Support",
  "Suivi de la commande",
  "Offres du jour",
] as const;

const HAS_OFFER_OF_DAY = true;
const HEADER_TICKER_MESSAGES = [
  "Bienvenue sur Nouru — votre marketplace premium pour des produits de marque.",
  "Livraison rapide, offres exclusives et boutiques vérifiées chaque jour.",
] as const;

const MAP_DARK_STYLE = [
  { elementType: "geometry", stylers: [{ color: "#17263C" }] },
  { elementType: "labels.text.fill", stylers: [{ color: "#8FA6C9" }] },
  { elementType: "labels.text.stroke", stylers: [{ color: "#17263C" }] },
  { featureType: "administrative", elementType: "geometry", stylers: [{ color: "#2B3C56" }] },
  { featureType: "poi", elementType: "geometry", stylers: [{ color: "#21314A" }] },
  { featureType: "poi.park", elementType: "geometry", stylers: [{ color: "#173C42" }] },
  { featureType: "road", elementType: "geometry", stylers: [{ color: "#29405E" }] },
  { featureType: "road.highway", elementType: "geometry", stylers: [{ color: "#37527A" }] },
  { featureType: "transit", elementType: "geometry", stylers: [{ color: "#203248" }] },
  { featureType: "water", elementType: "geometry", stylers: [{ color: "#0C223B" }] },
];

type HomeSection = "Accueil" | "Magasin" | "Fournisseurs" | "FAQs" | "Support" | "Notifications";
type StoreSortOption = "popular" | "rated" | "near";
type NotificationFilter = "all" | "unread";
type NotificationFeedTab = "activity" | "messages";

type NotificationFeedItem = {
  id: string;
  key: string;
  type: "product" | "follow" | "order";
  title: string;
  subtitle: string;
  time: string;
  createdAt?: string;
  unread: boolean;
};

type MessageFeedItem = {
  id: string;
  convId?: number;
  peerId?: number;
  perspective?: "client" | "vendor";
  direction: "received" | "sent";
  title: string;
  subtitle: string;
  time: string;
  createdAt?: string;
  unread: boolean;
  boutiqueId?: number;
  conversationKey: string;
};

type NotificationApiItem = {
  id: string | number;
  type: "product" | "follow" | "order";
  title: string;
  subtitle: string;
  created_at?: string;
  unread?: boolean | number;
};

type MessageApiItem = {
  id: string;
  conv_id?: number | null;
  peer_id?: number | null;
  perspective?: "client" | "vendor";
  direction: "received" | "sent";
  title: string;
  subtitle: string;
  created_at?: string;
  unread: boolean;
  boutique_id?: number | null;
  avatar_url?: string | null;
  self_avatar_url?: string | null;
};

type ConversationListApiItem = {
  id?: string;
  conv_id?: number;
  boutique_id?: number;
  peer_id?: number;
  perspective?: "client" | "vendor";
  peer_name?: string;
  preview?: string;
  last_update?: string;
  unread?: number;
  archived?: boolean;
  avatar_url?: string | null;
  self_avatar_url?: string | null;
};

type FetchNotificationsResponse = {
  success?: boolean;
  error?: string;
  totalUnread?: number;
  totalMessageUnread?: number;
  feed?: NotificationApiItem[];
  messageFeed?: MessageApiItem[];
};

const STORE_SORT_OPTIONS: Array<{ key: StoreSortOption; label: string }> = [
  { key: "popular", label: "Populaire" },
  { key: "rated", label: "Mieux notees" },
  { key: "near", label: "Plus proches" },
];

type BoutiqueCard = {
  id: string;
  name: string;
  category: string;
  city: string;
  rating: number;
  products: number;
  latitude?: number;
  longitude?: number;
  distanceKm?: number;
  logo_url?: string | null;
  banner_url?: string | null;
  verified?: boolean;
  followers?: number;
};

type StoreFilterOption = {
  id: number;
  name: string;
};

type StoresApiResponse = {
  success: boolean;
  boutiques?: Array<{
    id: string | number;
    nom?: string;
    name?: string;
    categorie?: string;
    category?: string;
    ville?: string;
    city?: string;
    note_moyenne?: number;
    avg_rating?: number;
    total_produits?: number;
    products?: number;
    latitude?: number;
    longitude?: number;
    type_boutique?: string;
    type_id?: number;
    pays?: string;
    country?: string;
    country_id?: number;
    logo_url?: string | null;
    banner_url?: string | null;
    verified?: boolean | number;
    followers?: number;
  }>;
  store_types?: Array<{ id: number; name: string }>;
  countries?: Array<{ id: number; name: string }>;
  error?: string;
};

type HomeMobileResponse = {
  success: boolean;
  error?: string;
  products?: Product[];
  suppliers?: SupplierCard[];
};

type SmartSearchResponse = {
  success: boolean;
  suggestions?: string[];
  products?: Product[];
};

type SupplierCard = {
  id: string;
  name: string;
  category: string;
  city: string;
  rating: number;
  products: number;
};

type HeaderMenuTab = "menu" | "categories";

type LocationState = "idle" | "loading" | "ready" | "denied" | "error";

// ─────────────────────────────────────────────────────────────────────────────
// Static data
// ─────────────────────────────────────────────────────────────────────────────

const FAQ_ITEMS = [
  {
    q: "Comment passer une commande ?",
    a: "Ajoutez les produits au panier, puis validez la commande depuis la page panier en entrant vos informations de livraison.",
  },
  {
    q: "Quels sont les modes de paiement acceptes ?",
    a: "Nous acceptons Mobile Money (M-Pesa, Orange Money), virement bancaire et paiement a la livraison selon disponibilite.",
  },
  {
    q: "Comment suivre ma commande ?",
    a: "Utilisez le menu Suivi de la commande avec le numero de commande recu par email ou SMS apres validation.",
  },
  {
    q: "Puis-je retourner un article ?",
    a: "Les retours sont acceptes sous 7 jours si le produit est dans son etat d'origine avec emballage intact. Contactez notre support pour initier le retour.",
  },
  {
    q: "Comment devenir vendeur sur Nouru ?",
    a: "Inscrivez-vous comme fournisseur depuis la page Compte, puis soumettez votre dossier boutique pour validation.",
  },
];

const LEGACY_PRODUCTS_UNUSED: Product[] = [];
const LEGACY_SUPPLIERS_UNUSED: SupplierCard[] = [];
const LEGACY_NOTIFICATIONS_UNUSED: NotificationFeedItem[] = [];
const LEGACY_MESSAGES_UNUSED: MessageFeedItem[] = [];

// ─────────────────────────────────────────────────────────────────────────────
// Helpers
// ─────────────────────────────────────────────────────────────────────────────

function renderStars(rating: number) {
  const full = Math.round(Math.max(0, Math.min(5, rating)));
  return "★".repeat(full) + "☆".repeat(5 - full);
}

function hashString(input: string) {
  let h = 0;
  for (let i = 0; i < input.length; i += 1) {
    h = (h << 5) - h + input.charCodeAt(i);
    h |= 0;
  }
  return Math.abs(h);
}

function formatCompactNumber(value: number) {
  if (value >= 1000000) return `${(value / 1000000).toFixed(1)}M`;
  if (value >= 1000) return `${(value / 1000).toFixed(1)}k`;
  return String(value);
}

function estimatedDeliveryLabel(shop: BoutiqueCard) {
  const base = 18 + (hashString(shop.id) % 17);
  return `${base}-${base + 12} min`;
}

function distanceKmBetween(lat1: number, lon1: number, lat2: number, lon2: number) {
  const toRad = (deg: number) => (deg * Math.PI) / 180;
  const dLat = toRad(lat2 - lat1);
  const dLon = toRad(lon2 - lon1);
  const a =
    Math.sin(dLat / 2) * Math.sin(dLat / 2) +
    Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) * Math.sin(dLon / 2);
  const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
  return 6371 * c;
}

function getDiscountPercent(price: string, oldPrice?: string): number | null {
  if (!oldPrice) return null;
  const p = parseFloat(price.replace(/[^0-9.]/g, ""));
  const o = parseFloat(oldPrice.replace(/[^0-9.]/g, ""));
  if (!o || o <= p) return null;
  return Math.round(((o - p) / o) * 100);
}

function parseServerDate(input?: string) {
  if (!input) return null;
  const raw = String(input).trim();
  if (!raw) return null;

  const normalized = raw
    .replace(" ", "T")
    .replace(/(\.\d{1,6})$/, "");

  const parsed = Date.parse(normalized);
  if (Number.isFinite(parsed)) return parsed;

  const fallback = Date.parse(raw.replace(/(\.\d{1,6})$/, ""));
  return Number.isFinite(fallback) ? fallback : null;
}

function formatRelativeTime(input?: string) {
  const ts = parseServerDate(input);
  if (ts == null) return "Date inconnue";
  const diffMs = Date.now() - ts;
  const diffMin = Math.max(0, Math.floor(diffMs / 60000));
  if (diffMin < 1) return "À l'instant";
  if (diffMin < 60) return `Il y a ${diffMin} min`;
  const diffHour = Math.floor(diffMin / 60);
  if (diffHour < 24) return `Il y a ${diffHour} h`;
  const diffDay = Math.floor(diffHour / 24);
  if (diffDay < 7) return `Il y a ${diffDay} j`;
  const date = new Date(ts);
  return date.toLocaleDateString();
}

function normalizeNotificationFeed(list: NotificationFeedItem[]) {
  const uniq = new Map<string, NotificationFeedItem>();

  list.forEach((item, index) => {
    const rawId = String(item.id ?? "").trim() || `no-id-${index}`;
    const createdAt = String(item.createdAt ?? "").trim();
    const title = String(item.title ?? "").trim();
    const subtitle = String(item.subtitle ?? "").trim();
    const dedupeSignature = `${rawId}|${item.type}|${createdAt}|${title}|${subtitle}`;
    const uniqueKey = `notif-${hashString(`${dedupeSignature}|${index}`)}`;

    if (!uniq.has(dedupeSignature)) {
      uniq.set(dedupeSignature, {
        ...item,
        id: rawId,
        key: uniqueKey,
      });
    }
  });

  return Array.from(uniq.values());
}

function toConversationKey(item: { convId?: number; peerId?: number; perspective?: string; boutiqueId?: number; title: string }) {
  if (typeof item.convId === "number" && item.convId > 0) {
    return `conv:${item.convId}`;
  }
  if (typeof item.peerId === "number" && item.peerId > 0) {
    return `peer:${item.perspective || "chat"}:${item.peerId}:boutique:${item.boutiqueId || 0}`;
  }
  if (typeof item.boutiqueId === "number" && item.boutiqueId > 0) {
    return `boutique:${item.boutiqueId}`;
  }
  const safeTitle = (item.title || "conversation")
    .toLowerCase()
    .replace(/\s+/g, " ")
    .trim();
  return `title:${safeTitle}`;
}

function dedupeMessageConversations(list: MessageFeedItem[]) {
  const map = new Map<string, MessageFeedItem>();
  for (const item of list) {
    const key = item.conversationKey || toConversationKey(item);
    const current = map.get(key);
    if (!current) {
      map.set(key, { ...item, conversationKey: key });
      continue;
    }

    const currentTs = parseServerDate(current.createdAt) || 0;
    const itemTs = parseServerDate(item.createdAt) || 0;
    const keepItem = itemTs >= currentTs;
    map.set(key, {
      ...(keepItem ? item : current),
      unread: current.unread || item.unread,
      conversationKey: key,
    });
  }

  return Array.from(map.values());
}

const { width: SCREEN_WIDTH } = Dimensions.get("window");
const HERO_HEIGHT = Math.round(SCREEN_WIDTH * 0.48);
const DRAWER_WIDTH = Math.min(SCREEN_WIDTH * 0.78, 300);

// ─────────────────────────────────────────────────────────────────────────────
// Component
// ─────────────────────────────────────────────────────────────────────────────

type Props = {
  onAddToCart: () => void;
  onOpenProduct?: (product: Product) => void;
  onOpenBoutique?: (boutique: BoutiqueRef) => void;
  onOpenConversations?: () => void;
  onOpenConversation?: (target: ConversationLaunchTarget) => void;
  cartCount?: number;
  onOpenCart?: () => void;
  onOpenLive?: () => void;
  onUnreadMessagesCountChange?: (count: number) => void;
};

export default function HomeScreen({ onAddToCart, onOpenProduct, onOpenBoutique, onOpenConversations, onOpenConversation, onOpenLive, forceSection }: Props & { forceSection?: HomeSection }) {
  const { sessionId, user } = useAuth();
  const [activeSection, setActiveSection] = useState<HomeSection>(forceSection || "Accueil");

  // If forceSection changes, update activeSection
  React.useEffect(() => {
    if (forceSection && forceSection !== activeSection) {
      setActiveSection(forceSection);
    }
  }, [forceSection]);
  const [notificationTab, setNotificationTab] = useState<NotificationFeedTab>("activity");
  const [notificationFilter, setNotificationFilter] = useState<NotificationFilter>("all");
  const [notificationsFeed, setNotificationsFeed] = useState<NotificationFeedItem[]>([]);
  const [messagesFeed, setMessagesFeed] = useState<MessageFeedItem[]>([]);
  const [homeProducts, setHomeProducts] = useState<Product[]>([]);
  const [baseHomeProducts, setBaseHomeProducts] = useState<Product[]>([]);
  const [suppliersData, setSuppliersData] = useState<SupplierCard[]>([]);
  const [smartFeed, setSmartFeed] = useState<SmartHomeResponse | null>(null);
  const [homeLoading, setHomeLoading] = useState(false);
  const [activeCategory, setActiveCategory] = useState<string>(FEATURED_CATEGORIES[0]);
  const [activeSlide, setActiveSlide] = useState(0);
  const [search, setSearch] = useState("");
  const [searchSuggestions, setSearchSuggestions] = useState<string[]>([]);
  const [visualSearchLoading, setVisualSearchLoading] = useState(false);
  const [visualSearchError, setVisualSearchError] = useState<string | null>(null);
  const [visibleCount, setVisibleCount] = useState(6);
  const [loadingMore, setLoadingMore] = useState(false);

  // Magasin
  const [magasinSearch, setMagasinSearch] = useState("");
  const [magasinCity, setMagasinCity] = useState("");
  const [storeTypes, setStoreTypes] = useState<StoreFilterOption[]>([]);
  const [storeCountries, setStoreCountries] = useState<StoreFilterOption[]>([]);
  const [selectedTypeId, setSelectedTypeId] = useState(0);
  const [selectedCountryId, setSelectedCountryId] = useState(0);
  const [selectedStoreSort, setSelectedStoreSort] = useState<StoreSortOption>("popular");
  const [shopsData, setShopsData] = useState<BoutiqueCard[]>([]);
  const [shopsLoading, setShopsLoading] = useState(false);
  const [shopsError, setShopsError] = useState<string | null>(null);

  // Location
  const [locationState, setLocationState] = useState<LocationState>("idle");
  const [userLocation, setUserLocation] = useState<{ latitude: number; longitude: number; accuracy?: number } | null>(null);
  const [locationError, setLocationError] = useState<string | null>(null);

  // Header drawer
  const [isHeaderMenuOpen, setIsHeaderMenuOpen] = useState(false);
  const [activeHeaderMenuTab, setActiveHeaderMenuTab] = useState<HeaderMenuTab>("menu");

  // FAQ
  const [expandedFaq, setExpandedFaq] = useState<number | null>(null);

  const screenWidth = SCREEN_WIDTH;
  const heroHeight = HERO_HEIGHT;

  const drawerTranslateX = useRef(new Animated.Value(-DRAWER_WIDTH)).current;
  const drawerProgress = useRef(new Animated.Value(0)).current;
  const drawerMenuPulse = useRef(new Animated.Value(0)).current;
  const [headerTickerIndex, setHeaderTickerIndex] = useState(0);
  const [headerTickerLength, setHeaderTickerLength] = useState(0);
  const [headerTickerDeleting, setHeaderTickerDeleting] = useState(false);
  const homeDataReadyRef = useRef(false);

  useEffect(() => {
    const currentMessage = HEADER_TICKER_MESSAGES[headerTickerIndex] ?? "";
    const isAtEnd = headerTickerLength >= currentMessage.length;
    const isAtStart = headerTickerLength <= 0;

    const timeout = setTimeout(() => {
      if (!headerTickerDeleting) {
        if (!isAtEnd) {
          setHeaderTickerLength((prev) => prev + 1);
          return;
        }
        setHeaderTickerDeleting(true);
        return;
      }

      if (!isAtStart) {
        setHeaderTickerLength((prev) => Math.max(0, prev - 1));
        return;
      }

      setHeaderTickerDeleting(false);
      setHeaderTickerIndex((prev) => (prev + 1) % HEADER_TICKER_MESSAGES.length);
    }, !headerTickerDeleting ? (isAtEnd ? 1200 : 34) : (isAtStart ? 220 : 16));

    return () => clearTimeout(timeout);
  }, [headerTickerDeleting, headerTickerIndex, headerTickerLength]);

  const animatedHeaderText = (HEADER_TICKER_MESSAGES[headerTickerIndex] ?? "").slice(0, headerTickerLength);

  useEffect(() => {
    let cancelled = false;
    const hasWarmHomeData = homeDataReadyRef.current || baseHomeProducts.length > 0 || Boolean(smartFeed);
    if (!hasWarmHomeData) setHomeLoading(true);
    const params = new URLSearchParams({ limit: "40" });
    apiGetJson<SmartHomeResponse>(`${endpoints.products.homeMobile.path}?${params.toString()}`, {
      sessionId,
      timeoutMs: 12000,
      cacheKey: `home.legacy.${sessionId ?? user?.id ?? "anonymous"}.limit40`,
      cacheTtlMs: 5 * 60 * 1000,
      staleTtlMs: 24 * 60 * 60 * 1000,
      cacheMode: "cache-first",
    })
      .then((res) => {
        if (cancelled) return;
        if (res.ok && res.data.success) {
          setSmartFeed(res.data);
          setHomeProducts(res.data.products ?? []);
          setBaseHomeProducts(res.data.products ?? []);
          setSuppliersData((res.data.suppliers ?? []).map((shop) => ({
            id: shop.id,
            name: shop.name,
            category: "",
            city: shop.city,
            rating: shop.rating,
            products: shop.products,
          })));
        } else {
          setSmartFeed(null);
          setHomeProducts([]);
          setSuppliersData([]);
        }
      })
      .finally(() => {
        if (!cancelled) setHomeLoading(false);
      });
    return () => {
      cancelled = true;
    };
  }, [sessionId]);

  const runVisualSearch = useCallback(async (source: "camera" | "library" = "library") => {
    setVisualSearchError(null);
    const permission = source === "camera"
      ? await ImagePicker.requestCameraPermissionsAsync()
      : await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!permission.granted) {
      setVisualSearchError(source === "camera"
        ? "Autorisez l'accès à la caméra pour scanner un produit."
        : "Autorisez l'accès aux photos pour lancer une recherche visuelle.");
      return;
    }
    const launchPicker = source === "camera"
      ? ImagePicker.launchCameraAsync
      : ImagePicker.launchImageLibraryAsync;
    const picked = await launchPicker({
      mediaTypes: ["images"],
      allowsEditing: true,
      quality: 0.82,
    });
    if (picked.canceled || !picked.assets[0]) return;
    setVisualSearchLoading(true);
    try {
      const asset = picked.assets[0];
      const form = new FormData();
      const fileName = asset.fileName || `visual-search-${Date.now()}.jpg`;
      const mimeType = asset.mimeType || "image/jpeg";
      if (Platform.OS === "web") {
        const blob = await fetch(asset.uri).then((response) => response.blob());
        form.append("image", blob, fileName);
      } else {
        form.append("image", { uri: asset.uri, name: fileName, type: mimeType } as any);
      }
      const res = await apiPostMultipart<{ success: boolean; products?: Product[]; error?: string }>(
        endpoints.products.visualSearch.path,
        form,
        { sessionId, timeoutMs: 35000 }
      );
      if (!res.ok || !res.data.success) {
        setVisualSearchError("La recherche visuelle est indisponible. Vérifiez que le service IA NOURU est démarré.");
        return;
      }
      setHomeProducts(res.data.products ?? []);
      setSearchSuggestions([]);
    } catch {
      setVisualSearchError("Impossible d’analyser cette image pour le moment.");
    } finally {
      setVisualSearchLoading(false);
    }
  }, [sessionId]);

  useEffect(() => {
    const query = search.trim();
    if (query.length < 2) {
      setSearchSuggestions([]);
      setHomeProducts(baseHomeProducts);
      return;
    }
    let cancelled = false;
    const timer = setTimeout(async () => {
      const params = new URLSearchParams({ q: query, limit: "12" });
      const res = await apiGetJson<SmartSearchResponse>(`${endpoints.products.smartSearch.path}?${params.toString()}`, {
        sessionId,
        timeoutMs: 9000,
        cacheKey: `search.legacy.${query.toLowerCase()}`,
        cacheTtlMs: 2 * 60 * 1000,
        staleTtlMs: 24 * 60 * 60 * 1000,
        cacheMode: "network-first",
      });
      if (cancelled) return;
      if (!res.ok || !res.data.success) {
        setSearchSuggestions([]);
        setHomeProducts([]);
        return;
      }
      setSearchSuggestions((res.data.suggestions ?? []).slice(0, 5));
      setHomeProducts(res.data.products ?? []);
    }, 320);
    return () => {
      cancelled = true;
      clearTimeout(timer);
    };
  }, [baseHomeProducts, search, sessionId]);

  useEffect(() => {
    const pulseLoop = Animated.loop(
      Animated.sequence([
        Animated.timing(drawerMenuPulse, {
          toValue: 1,
          duration: 760,
          easing: Easing.inOut(Easing.quad),
          useNativeDriver: true,
        }),
        Animated.timing(drawerMenuPulse, {
          toValue: 0,
          duration: 760,
          easing: Easing.inOut(Easing.quad),
          useNativeDriver: true,
        }),
      ])
    );
    pulseLoop.start();
    return () => pulseLoop.stop();
  }, [drawerMenuPulse]);

  // ── Location ──────────────────────────────────────────────────────────────
  useEffect(() => {
    if (activeSection !== "Magasin") return;
    let cancelled = false;
    setLocationState("loading");

    (async () => {
      try {
        const { status } = await Location.requestForegroundPermissionsAsync();
        if (cancelled) return;
        if (status !== "granted") {
          setLocationState("denied");
          return;
        }
        const loc = await Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.Balanced });
        if (cancelled) return;
        setUserLocation({
          latitude: loc.coords.latitude,
          longitude: loc.coords.longitude,
          accuracy: loc.coords.accuracy ?? undefined,
        });
        setLocationState("ready");
      } catch (e: any) {
        if (!cancelled) {
          setLocationError(e?.message || "Erreur geolocalisation");
          setLocationState("error");
        }
      }
    })();

    return () => {
      cancelled = true;
    };
  }, [activeSection]);

  // ── Shops fetch ───────────────────────────────────────────────────────────
  useEffect(() => {
    if (activeSection !== "Magasin") return;
    let cancelled = false;
    setShopsLoading(true);
    setShopsError(null);

    (async () => {
      try {
        const endpointPath = endpoints.stores.listStores.path;
        const params = new URLSearchParams();
        if (magasinSearch.trim()) params.append("search", magasinSearch.trim());
        if (magasinCity.trim()) params.append("ville", magasinCity.trim());
        if (selectedTypeId) params.append("type_id", String(selectedTypeId));
        if (selectedCountryId) params.append("country_id", String(selectedCountryId));
        const res = await apiGetJson<StoresApiResponse>(`${endpointPath}?${params.toString()}`, {
          cacheKey: `stores.magasin.${params.toString() || "all"}`,
          cacheTtlMs: 10 * 60 * 1000,
          staleTtlMs: 24 * 60 * 60 * 1000,
          cacheMode: "cache-first",
        });
        if (cancelled) return;

        if (res.ok && res.data.success && res.data.boutiques) {
          const mapped: BoutiqueCard[] = res.data.boutiques.map((b) => ({
            id: String(b.id),
            name: b.nom ?? b.name ?? "Boutique",
            category: b.categorie ?? b.category ?? b.type_boutique ?? "",
            city: b.ville ?? b.city ?? "",
            rating: Number(b.note_moyenne ?? b.avg_rating ?? 0),
            products: Number(b.total_produits ?? b.products ?? 0),
            latitude: b.latitude ? Number(b.latitude) : undefined,
            longitude: b.longitude ? Number(b.longitude) : undefined,
            logo_url: b.logo_url ?? null,
            banner_url: b.banner_url ?? null,
            verified: Boolean(b.verified),
            followers: b.followers ? Number(b.followers) : undefined,
          }));
          setShopsData(mapped);
          if (res.data.store_types) {
            setStoreTypes(res.data.store_types.map((t) => ({ id: t.id, name: t.name })));
          }
          if (res.data.countries) {
            setStoreCountries(res.data.countries.map((c) => ({ id: c.id, name: c.name })));
          }
        } else {
          setShopsError(res.ok ? (res.data.error ?? "Aucune boutique trouvee") : res.error);
        }
      } catch (e: any) {
        if (!cancelled) setShopsError(e?.message || "Erreur reseau");
      } finally {
        if (!cancelled) setShopsLoading(false);
      }
    })();

    return () => {
      cancelled = true;
    };
  }, [activeSection, magasinSearch, magasinCity, selectedTypeId, selectedCountryId]);

  // ── Derived lists ─────────────────────────────────────────────────────────
  const allProducts = useMemo<Product[]>(() => homeProducts, [homeProducts]);

  const productsToRender = useMemo(() => allProducts.slice(0, visibleCount), [allProducts, visibleCount]);

  const boutiquesWithDistance = useMemo(() => {
    if (!userLocation) return shopsData;
    return shopsData.map((shop) => {
      if (!Number.isFinite(shop.latitude) || !Number.isFinite(shop.longitude)) return { ...shop, distanceKm: undefined };
      const d = distanceKmBetween(userLocation.latitude, userLocation.longitude, shop.latitude as number, shop.longitude as number);
      return { ...shop, distanceKm: d };
    });
  }, [shopsData, userLocation]);

  const filteredBoutiques = useMemo(() => {
    const q = magasinSearch.trim().toLowerCase();
    return q
      ? boutiquesWithDistance.filter((b) => b.name.toLowerCase().includes(q) || b.city.toLowerCase().includes(q))
      : boutiquesWithDistance;
  }, [magasinSearch, boutiquesWithDistance]);

  const boutiquesToRender = useMemo(() => {
    const list = [...filteredBoutiques];
    if (selectedStoreSort === "rated") {
      list.sort((a, b) => (b.rating || 0) - (a.rating || 0));
      return list;
    }
    if (selectedStoreSort === "near") {
      list.sort((a, b) => {
        const da = a.distanceKm ?? Number.POSITIVE_INFINITY;
        const db = b.distanceKm ?? Number.POSITIVE_INFINITY;
        if (Number.isFinite(da) || Number.isFinite(db)) return da - db;
        return (b.rating || 0) - (a.rating || 0);
      });
      return list;
    }
    list.sort((a, b) => {
      const af = a.followers ?? 0;
      const bf = b.followers ?? 0;
      if (bf !== af) return bf - af;
      if ((b.products || 0) !== (a.products || 0)) return (b.products || 0) - (a.products || 0);
      return (b.rating || 0) - (a.rating || 0);
    });
    return list;
  }, [filteredBoutiques, selectedStoreSort]);

  const sponsoredShops = useMemo(
    () => boutiquesToRender.filter((b) => (b.followers ?? 0) > 500 || b.rating >= 4.5).slice(0, 10),
    [boutiquesToRender]
  );

  const magasinKpis = useMemo(() => {
    const total = boutiquesToRender.length;
    const active = boutiquesToRender.filter((b) => (b.products || 0) > 0).length;
    const avgRating = total > 0 ? boutiquesToRender.reduce((acc, b) => acc + (b.rating || 0), 0) / total : 0;
    return {
      total,
      active,
      sponsored: sponsoredShops.length,
      avgRating,
    };
  }, [boutiquesToRender, sponsoredShops]);

  const shopsWithCoords = useMemo(
    () => boutiquesToRender.filter((b) => Number.isFinite(b.latitude) && Number.isFinite(b.longitude)),
    [boutiquesToRender]
  );

  const nearestShop = useMemo(() => {
    const list = boutiquesToRender.filter((b) => Number.isFinite(b.distanceKm));
    if (list.length === 0) return null;
    return [...list].sort((a, b) => (a.distanceKm as number) - (b.distanceKm as number))[0];
  }, [boutiquesToRender]);

  const featuredMapShop = useMemo(
    () => nearestShop ?? boutiquesToRender[0] ?? sponsoredShops[0] ?? null,
    [nearestShop, boutiquesToRender, sponsoredShops]
  );

  const selectedTypeLabel = useMemo(
    () => (selectedTypeId ? storeTypes.find((item) => item.id === selectedTypeId)?.name ?? "Categorie" : "Categorie"),
    [selectedTypeId, storeTypes]
  );

  const selectedCountryLabel = useMemo(
    () => (selectedCountryId ? storeCountries.find((item) => item.id === selectedCountryId)?.name ?? "Pays" : "Pays"),
    [selectedCountryId, storeCountries]
  );

  const suppliersToRender = useMemo(() => suppliersData, [suppliersData]);
  const unreadNotificationsCount = useMemo(
    () => notificationsFeed.filter((n) => n.unread).length,
    [notificationsFeed]
  );
  const unreadMessagesCount = useMemo(
    () => messagesFeed.filter((m) => m.unread).length,
    [messagesFeed]
  );
  const orderTrackingUpdates = useMemo(
    () => notificationsFeed.filter((n) => n.unread && n.type === "order").length,
    [notificationsFeed]
  );
  const filteredNotifications = useMemo(
    () => (notificationFilter === "all" ? notificationsFeed : notificationsFeed.filter((n) => n.unread)),
    [notificationFilter, notificationsFeed]
  );
  const filteredMessages = useMemo(
    () => (notificationFilter === "all" ? messagesFeed : messagesFeed.filter((m) => m.unread)),
    [notificationFilter, messagesFeed]
  );

  useEffect(() => {
    let cancelled = false;

    const loadRealtimeNotifications = async () => {
      const res = await apiGetJson<FetchNotificationsResponse>("/fetch_notifications.php", {
        sessionId,
        timeoutMs: 8000,
      });
      if (cancelled || !res.ok || !res.data?.success) return;

      const nextNotifications = Array.isArray(res.data.feed)
        ? res.data.feed.map((item) => ({
            id: String(item.id),
            key: "",
            type: item.type,
            title: item.title,
            subtitle: item.subtitle,
            time: formatRelativeTime(item.created_at),
            createdAt: item.created_at,
            unread: Boolean(item.unread),
          }))
        : [];

      const normalizedNotifications = normalizeNotificationFeed(nextNotifications);

      const convRes = await apiGetJson<{ success?: boolean; items?: ConversationListApiItem[] }>(
        "/nouru_/app/api_php/api_conversations_list.php",
        { sessionId, timeoutMs: 8000 }
      );
      const nextMessages = convRes.ok && convRes.data?.success && Array.isArray(convRes.data.items)
        ? convRes.data.items
            .filter((item) => !item.archived)
            .map((item) => {
              const convId = Number(item.conv_id) || undefined;
              const peerId = Number(item.peer_id) || undefined;
              const boutiqueId = Number(item.boutique_id) || undefined;
              const title = item.peer_name || (item.perspective === "vendor" ? "Client" : "Boutique");
              const createdAt = item.last_update || new Date().toISOString();
              return {
                id: item.id || `conv-${convId || 0}`,
                convId,
                peerId,
                perspective: item.perspective,
                direction: Number(item.unread) > 0 ? "received" : "sent",
                title,
                subtitle: item.preview || "Conversation active",
                time: formatRelativeTime(createdAt),
                createdAt,
                unread: Number(item.unread) > 0,
                boutiqueId,
                conversationKey: toConversationKey({ convId, peerId, perspective: item.perspective, boutiqueId, title }),
              } satisfies MessageFeedItem;
            })
        : Array.isArray(res.data.messageFeed)
          ? res.data.messageFeed.map((item) => {
              const convId = Number(item.conv_id) || undefined;
              const peerId = Number(item.peer_id) || undefined;
              const boutiqueId = Number(item.boutique_id) || undefined;
              return {
                id: String(item.id),
                convId,
                peerId,
                perspective: item.perspective,
                direction: item.direction,
                title: item.title,
                subtitle: item.subtitle,
                time: formatRelativeTime(item.created_at),
                createdAt: item.created_at,
                unread: Boolean(item.unread),
                boutiqueId,
                conversationKey: toConversationKey({ convId, peerId, perspective: item.perspective, boutiqueId, title: item.title }),
              } satisfies MessageFeedItem;
            })
          : [];

      setNotificationsFeed(normalizedNotifications);
      if (nextMessages.length > 0) {
        setMessagesFeed(dedupeMessageConversations(nextMessages));
      }
    };

    loadRealtimeNotifications();
    const timer = setInterval(loadRealtimeNotifications, 8000);
    return () => {
      cancelled = true;
      clearInterval(timer);
    };
  }, [sessionId]);

  const canLoadMore = productsToRender.length < allProducts.length;

  const loadMore = useCallback(() => {
    if (loadingMore || !canLoadMore) return;
    setLoadingMore(true);
    setTimeout(() => {
      setVisibleCount((c) => c + 6);
      setLoadingMore(false);
    }, 400);
  }, [loadingMore, canLoadMore]);

  // ── Drawer ────────────────────────────────────────────────────────────────
  const closeDrawer = useCallback(() => {
    Animated.parallel([
      Animated.timing(drawerTranslateX, {
        toValue: -DRAWER_WIDTH,
        duration: 220,
        easing: Easing.out(Easing.cubic),
        useNativeDriver: true,
      }),
      Animated.timing(drawerProgress, {
        toValue: 0,
        duration: 200,
        easing: Easing.out(Easing.cubic),
        useNativeDriver: true,
      }),
    ]).start(({ finished }) => {
      if (finished) setIsHeaderMenuOpen(false);
    });
  }, [drawerProgress, drawerTranslateX]);

  const toggleDrawer = useCallback(() => {
    if (isHeaderMenuOpen) {
      closeDrawer();
      return;
    }
    setIsHeaderMenuOpen(true);
    drawerTranslateX.setValue(-DRAWER_WIDTH);
    drawerProgress.setValue(0);
    Animated.parallel([
      Animated.timing(drawerTranslateX, {
        toValue: 0,
        duration: 240,
        easing: Easing.out(Easing.cubic),
        useNativeDriver: true,
      }),
      Animated.timing(drawerProgress, {
        toValue: 1,
        duration: 240,
        easing: Easing.out(Easing.cubic),
        useNativeDriver: true,
      }),
    ]).start();
  }, [closeDrawer, drawerProgress, drawerTranslateX, isHeaderMenuOpen]);

  const drawerBackdropOpacity = drawerProgress.interpolate({
    inputRange: [0, 1],
    outputRange: [0, 1],
  });

  const drawerPanelScale = drawerProgress.interpolate({
    inputRange: [0, 1],
    outputRange: [0.985, 1],
  });

  const drawerPanelOpacity = drawerProgress.interpolate({
    inputRange: [0, 1],
    outputRange: [0.8, 1],
  });

  const drawerMenuBadgeScale = drawerMenuPulse.interpolate({
    inputRange: [0, 1],
    outputRange: [1, 1.12],
  });

  const drawerMenuBadgeOpacity = drawerMenuPulse.interpolate({
    inputRange: [0, 1],
    outputRange: [0.84, 1],
  });

  const onViewableItemsChanged = useCallback(
    ({ viewableItems }: { viewableItems: ViewToken[] }) => {
      if (viewableItems.length > 0 && viewableItems[0].index != null) {
        setActiveSlide(viewableItems[0].index);
      }
    },
    []
  );

  // ── Header (Accueil) ──────────────────────────────────────────────────────
  const smartHeader = useMemo(() => (
    <SmartHomeSections
      feed={smartFeed}
      loading={homeLoading}
      onOpenProduct={(product) => {
        void apiPostJson(endpoints.products.trackEvent.path, {
          event_type: "recommendation_click",
          page: "home",
          product_id: Number(product.id),
          boutique_id: product.boutiqueId ?? null,
          event_value: { reason: product.recommendationReason ?? "smart_home" },
        }, { sessionId, timeoutMs: 4000 });
        onOpenProduct?.(product);
      }}
      onOpenLive={(live) => {
        void apiPostJson(endpoints.products.trackEvent.path, {
          event_type: "live_join",
          page: "home",
          boutique_id: live?.boutiqueId ?? null,
          event_value: { live_id: live?.id ?? null },
        }, { sessionId, timeoutMs: 4000 });
        onOpenLive?.();
      }}
      onSelectCategory={(category) => {
        setActiveCategory(category);
        setSearch(category);
        setVisibleCount(6);
      }}
      onOpenBoutique={(shop) => {
        void apiPostJson(endpoints.products.trackEvent.path, {
          event_type: "shop_view",
          page: "home",
          boutique_id: Number(shop.id),
        }, { sessionId, timeoutMs: 4000 });
        onOpenBoutique?.({
          id: shop.id,
          name: shop.name,
          rating: shop.rating,
          category: "",
          city: shop.city,
          products: shop.products,
        });
      }}
    />
  ), [homeLoading, onOpenBoutique, onOpenLive, onOpenProduct, sessionId, smartFeed]);

  const header = useMemo(() => {
    return (
      <View>
        <View style={styles.heroWrapper}>
          <FlatList
            data={SLIDES}
            keyExtractor={(s) => s.key}
            horizontal
            pagingEnabled
            showsHorizontalScrollIndicator={false}
            viewabilityConfig={{ itemVisiblePercentThreshold: 60 }}
            onViewableItemsChanged={onViewableItemsChanged}
            renderItem={({ item }) => (
              <View
                style={[
                  styles.heroSlide,
                  {
                    width: screenWidth - 32,
                    height: heroHeight,
                    backgroundColor: item.backgroundColor,
                  },
                ]}
              >
                <Text style={styles.heroTitle}>{item.title}</Text>
                <Text style={styles.heroSubtitle}>{item.subtitle}</Text>
                <Pressable accessibilityRole="button" style={styles.heroCta}>
                  <Text style={styles.heroCtaText}>{item.cta}</Text>
                </Pressable>
              </View>
            )}
          />

          <View style={styles.dots}>
            {SLIDES.map((s, idx) => (
              <View
                key={s.key}
                style={[styles.dot, idx === activeSlide ? styles.dotActive : styles.dotInactive]}
              />
            ))}
          </View>
        </View>

        <View style={styles.notification}>
          <Text style={styles.notificationIcon}>📱</Text>
          <Text style={styles.notificationText}>
            Téléchargez notre nouvelle application dès aujourd'hui ! Profitez de notre application mobile sur Android Play.
          </Text>
          <Pressable accessibilityRole="button" style={styles.notificationBtn}>
            <Text style={styles.notificationBtnText}>Télécharger</Text>
          </Pressable>
        </View>

        <View style={styles.section}>
          <Text style={styles.sectionTitle}>Catégories</Text>
          <View style={styles.categoryRow}>
            <Pressable accessibilityRole="button" style={[styles.categoryCard, styles.categoryCardLight]}>
              <View style={styles.categoryTopLine}>
                <Text style={styles.categorySubtitle}>Sélection premium</Text>
                <Ionicons name="sparkles-outline" size={14} color="#145f8d" />
              </View>
              <Text style={styles.categoryTitle}>Mode & Lifestyle</Text>
              <Text style={styles.categoryMeta}>Nouveautés chaque semaine</Text>
            </Pressable>
            <Pressable accessibilityRole="button" style={[styles.categoryCard, styles.categoryCardDark]}>
              <View style={styles.categoryTopLine}>
                <Text style={[styles.categorySubtitle, styles.categorySubtitleOnDark]}>Top ventes</Text>
                <Ionicons name="trending-up-outline" size={14} color="rgba(255,255,255,0.9)" />
              </View>
              <Text style={[styles.categoryTitle, styles.categoryTitleOnDark]}>Tech & Accessoires</Text>
              <Text style={[styles.categoryMeta, styles.categoryMetaOnDark]}>Livraison rapide 24h</Text>
            </Pressable>
          </View>
        </View>

        <View style={styles.section}>
          <View style={styles.sectionHeaderRow}>
            <Text style={styles.sectionTitle}>Offre du jours</Text>
            <Pressable accessibilityRole="button">
              <Text style={styles.linkText}>Voir tout</Text>
            </Pressable>
          </View>

          <View style={styles.featuredCard}>
            <View style={styles.featuredMedia}>
              <View style={styles.featuredMediaPlaceholder}>
                <Text style={styles.featuredMediaPlaceholderText}>Image produit</Text>
              </View>
            </View>

            <View style={styles.featuredDetails}>
              <Text style={styles.featuredTitle}>Bright Light</Text>
              <Text style={styles.featuredPrice}>$150.00 - $180.00</Text>
              <Text style={styles.featuredMeta}>Offer Ends In: 629 days, 11:59:52</Text>

              <View style={styles.featuredActionsRow}>
                <Pressable accessibilityRole="button" style={styles.primaryBtn} onPress={onAddToCart}>
                  <Text style={styles.primaryBtnText}>Ajouter au panier</Text>
                </Pressable>
                <Pressable accessibilityRole="button" style={styles.secondaryBtn}>
                  <Text style={styles.secondaryBtnText}>♡</Text>
                </Pressable>
              </View>
            </View>
          </View>
        </View>

        <View style={styles.section}>
          <Text style={styles.sectionTitle}>Catégories à la une</Text>

          <FlatList
            data={FEATURED_CATEGORIES}
            keyExtractor={(c) => c}
            horizontal
            showsHorizontalScrollIndicator={false}
            contentContainerStyle={styles.tabsRow}
            renderItem={({ item: cat }) => {
              const active = cat === activeCategory;
              const iconName =
                cat === "Mode"
                  ? "shirt-outline"
                  : cat === "Électronique"
                  ? "hardware-chip-outline"
                  : cat === "Beauté & Bien-être"
                  ? "rose-outline"
                  : cat === "Maison"
                  ? "home-outline"
                  : "grid-outline";
              return (
                <Pressable
                  accessibilityRole="button"
                  onPress={() => {
                    setActiveCategory(cat);
                    setVisibleCount(6);
                  }}
                  style={[styles.tabBtn, active ? styles.tabBtnActive : styles.tabBtnInactive]}
                >
                  <Ionicons
                    name={iconName as any}
                    size={14}
                    color={active ? colors.textOnDark : "#4f6477"}
                    style={styles.tabIcon}
                  />
                  <Text style={[styles.tabText, active ? styles.tabTextActive : styles.tabTextInactive]}>{cat}</Text>
                </Pressable>
              );
            }}
          />
        </View>
      </View>
    );
  }, [activeCategory, activeSlide, heroHeight, onAddToCart, onViewableItemsChanged, screenWidth]);

  // ── Section content ───────────────────────────────────────────────────────
  const renderSectionContent = () => {
    if (activeSection === "Magasin") {
      return (
        <ScrollView contentContainerStyle={styles.sectionPageContentMagasin}>
          <LinearGradient
            colors={["#0D1B36", "#15284A", "#213B66"]}
            start={{ x: 0, y: 0 }}
            end={{ x: 1, y: 1 }}
            style={styles.mapExplorerShell}
          >
            <View style={styles.mapExplorerTopRow}>
              <View>
                <Text style={styles.mapExplorerBrand}>Nouru StoreFinder</Text>
                <Text style={styles.mapExplorerGreeting}>
                  {locationState === "ready" && nearestShop ? `Bonjour, proche de ${nearestShop.city}` : "Explorez les boutiques autour de vous"}
                </Text>
              </View>

              <Pressable style={styles.mapExplorerAlertBtn} onPress={() => setSelectedStoreSort("near")}>
                <Ionicons name="navigate-circle-outline" size={20} color="#FFFFFF" />
              </Pressable>
            </View>

            <View style={styles.mapExplorerSearchRow}>
              <View style={styles.mapExplorerSearchBox}>
                <Ionicons name="search-outline" size={18} color="rgba(255,255,255,0.72)" />
                <TextInput
                  value={magasinSearch}
                  onChangeText={setMagasinSearch}
                  placeholder="Rechercher boutique, ville, pays..."
                  placeholderTextColor="rgba(255,255,255,0.52)"
                  style={styles.mapExplorerSearchInput}
                />
              </View>
              <Pressable style={styles.mapExplorerFilterButton} onPress={() => setSelectedStoreSort("near")}>
                <Ionicons name="options-outline" size={20} color="#16345D" />
              </Pressable>
            </View>

            <View style={styles.mapExplorerLocationRow}>
              <View style={styles.mapExplorerLocationPill}>
                <Ionicons name="location-outline" size={14} color="#FFFFFF" />
                <Text style={styles.mapExplorerLocationTitle}>Ma position</Text>
                <Text style={styles.mapExplorerLocationValue}>
                  {locationState === "ready" && nearestShop ? nearestShop.city : magasinCity || "Localisation"}
                </Text>
              </View>
              <View style={styles.mapExplorerKpiPill}>
                <Text style={styles.mapExplorerKpiValue}>{magasinKpis.total}</Text>
                <Text style={styles.mapExplorerKpiLabel}>spots</Text>
              </View>
            </View>
          </LinearGradient>

          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.mapExplorerChipRow}>
            <Pressable style={[styles.mapExplorerChip, selectedStoreSort === "popular" ? styles.mapExplorerChipActive : null]} onPress={() => setSelectedStoreSort("popular")}>
              <Ionicons name="options-outline" size={14} color={selectedStoreSort === "popular" ? "#FFFFFF" : "#1F2A44"} />
              <Text style={[styles.mapExplorerChipText, selectedStoreSort === "popular" ? styles.mapExplorerChipTextActive : null]}>Filtres</Text>
            </Pressable>
            <Pressable style={[styles.mapExplorerChip, selectedTypeId !== 0 ? styles.mapExplorerChipActive : null]} onPress={() => setSelectedTypeId(selectedTypeId === 0 ? (storeTypes[0]?.id ?? 0) : 0)}>
              <Text style={[styles.mapExplorerChipText, selectedTypeId !== 0 ? styles.mapExplorerChipTextActive : null]}>{selectedTypeLabel}</Text>
            </Pressable>
            <Pressable style={[styles.mapExplorerChip, magasinCity.trim() ? styles.mapExplorerChipActive : null]} onPress={() => setMagasinCity(magasinCity ? "" : (nearestShop?.city ?? "Kinshasa"))}>
              <Text style={[styles.mapExplorerChipText, magasinCity.trim() ? styles.mapExplorerChipTextActive : null]}>{magasinCity || nearestShop?.city || "Ville"}</Text>
            </Pressable>
            <Pressable style={[styles.mapExplorerChip, selectedCountryId !== 0 ? styles.mapExplorerChipActive : null]} onPress={() => setSelectedCountryId(selectedCountryId === 0 ? (storeCountries[0]?.id ?? 0) : 0)}>
              <Text style={[styles.mapExplorerChipText, selectedCountryId !== 0 ? styles.mapExplorerChipTextActive : null]}>{selectedCountryLabel}</Text>
            </Pressable>
          </ScrollView>

          <View style={styles.mapRealWrap}>
            <StoresMapSurface
              featuredShop={featuredMapShop}
              shops={shopsWithCoords}
              userLocation={userLocation}
              customMapStyle={MAP_DARK_STYLE}
              onSelectShop={(shop) =>
                onOpenBoutique?.({
                  id: shop.id,
                  name: shop.name,
                  rating: shop.rating,
                  category: shop.category,
                  city: shop.city,
                  products: shop.products,
                  coverImage: shop.logo_url ?? undefined,
                })
              }
            />

            <View style={styles.mapFloatingHandle} />

            {featuredMapShop ? (
              <Pressable
                style={styles.mapFeaturedCard}
                onPress={() =>
                  onOpenBoutique?.({
                    id: featuredMapShop.id,
                    name: featuredMapShop.name,
                    rating: featuredMapShop.rating,
                    category: featuredMapShop.category,
                    city: featuredMapShop.city,
                    products: featuredMapShop.products,
                    coverImage: featuredMapShop.logo_url ?? undefined,
                  })
                }
              >
                <ImageBackground
                  source={featuredMapShop.banner_url ? { uri: featuredMapShop.banner_url } : undefined}
                  style={styles.mapFeaturedBanner}
                  imageStyle={styles.mapFeaturedBannerImage}
                >
                  <View style={styles.mapFeaturedBannerOverlay} />
                </ImageBackground>

                <View style={styles.mapFeaturedContent}>
                  <View style={styles.mapFeaturedLogoWrap}>
                    {featuredMapShop.logo_url ? (
                      <Image source={{ uri: featuredMapShop.logo_url }} style={styles.mapFeaturedLogo} />
                    ) : (
                      <Text style={styles.mapFeaturedLogoText}>{featuredMapShop.name.charAt(0).toUpperCase()}</Text>
                    )}
                  </View>

                  <Text style={styles.mapFeaturedName} numberOfLines={1}>{featuredMapShop.name}</Text>
                  <View style={styles.mapFeaturedMetaRow}>
                    <Ionicons name="location-outline" size={14} color="#1F2A44" />
                    <Text style={styles.mapFeaturedMeta} numberOfLines={1}>{featuredMapShop.city || "Ville non definie"}</Text>
                    {featuredMapShop.distanceKm != null ? <Text style={styles.mapFeaturedDistance}>{featuredMapShop.distanceKm.toFixed(1)} km</Text> : null}
                  </View>
                  <Text style={styles.mapFeaturedRating}>{renderStars(featuredMapShop.rating)} {featuredMapShop.rating.toFixed(1)}</Text>
                  <View style={styles.mapFeaturedStatusRow}>
                    <Text style={styles.mapFeaturedStatusOpen}>OUVERT</Text>
                    <Text style={styles.mapFeaturedStatusHours}>10:00 - 19:00</Text>
                  </View>

                  <View style={styles.mapFeaturedActions}>
                    <Pressable style={styles.mapFeaturedSecondaryCta} onPress={() =>
                      onOpenBoutique?.({
                        id: featuredMapShop.id,
                        name: featuredMapShop.name,
                        rating: featuredMapShop.rating,
                        category: featuredMapShop.category,
                        city: featuredMapShop.city,
                        products: featuredMapShop.products,
                        coverImage: featuredMapShop.logo_url ?? undefined,
                      })
                    }>
                      <Text style={styles.mapFeaturedSecondaryCtaText}>En savoir plus</Text>
                    </Pressable>
                    <Pressable style={styles.mapFeaturedPrimaryCta} onPress={() => setSelectedStoreSort("near")}>
                      <Text style={styles.mapFeaturedPrimaryCtaText}>Itineraire</Text>
                    </Pressable>
                  </View>
                </View>
              </Pressable>
            ) : null}
          </View>

          <View style={styles.filterRow}>
            <View style={styles.filterPanel}>
              <Text style={styles.filterLabel}>Recherche boutique</Text>
              <View style={styles.filterInputWrap}>
                <Text style={styles.filterInputIcon}>🔎</Text>
                <TextInput
                  value={magasinSearch}
                  onChangeText={setMagasinSearch}
                  placeholder="Nom de boutique"
                  placeholderTextColor={colors.textMuted}
                  style={styles.filterInputModern}
                  autoCapitalize="none"
                />
              </View>

              <Text style={styles.filterLabel}>Ville</Text>
              <View style={styles.filterInputWrap}>
                <Text style={styles.filterInputIcon}>📍</Text>
                <TextInput
                  value={magasinCity}
                  onChangeText={setMagasinCity}
                  placeholder="Ville"
                  placeholderTextColor={colors.textMuted}
                  style={styles.filterInputModern}
                  autoCapitalize="words"
                />
              </View>

              <View style={styles.filterQuickActionsRow}>
                <Pressable
                  style={styles.filterQuickBtnMuted}
                  onPress={() => {
                    setMagasinSearch("");
                    setMagasinCity("");
                    setSelectedTypeId(0);
                    setSelectedCountryId(0);
                    setSelectedStoreSort("popular");
                  }}
                >
                  <Text style={styles.filterQuickBtnMutedText}>Reinitialiser</Text>
                </Pressable>
                <Pressable
                  style={styles.filterQuickBtnPrimary}
                  onPress={() => setSelectedStoreSort("near")}
                >
                  <Text style={styles.filterQuickBtnPrimaryText}>Autour de moi</Text>
                </Pressable>
              </View>

              <Text style={styles.filterLabel}>Type de boutique</Text>
              <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.filterChipRow}>
                <Pressable
                  style={[styles.filterPill, selectedTypeId === 0 ? styles.filterPillActive : null]}
                  onPress={() => setSelectedTypeId(0)}
                >
                  <Text style={[styles.filterPillText, selectedTypeId === 0 ? styles.filterPillTextActive : null]}>Tous</Text>
                </Pressable>
                {storeTypes.map((type) => (
                  <Pressable
                    key={`type-${type.id}`}
                    style={[styles.filterPill, selectedTypeId === type.id ? styles.filterPillActive : null]}
                    onPress={() => setSelectedTypeId(type.id)}
                  >
                    <Text style={[styles.filterPillText, selectedTypeId === type.id ? styles.filterPillTextActive : null]}>{type.name}</Text>
                  </Pressable>
                ))}
              </ScrollView>

              <Text style={styles.filterLabel}>Pays</Text>
              <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.filterChipRow}>
                <Pressable
                  style={[styles.filterPill, selectedCountryId === 0 ? styles.filterPillActive : null]}
                  onPress={() => setSelectedCountryId(0)}
                >
                  <Text style={[styles.filterPillText, selectedCountryId === 0 ? styles.filterPillTextActive : null]}>Tous</Text>
                </Pressable>
                {storeCountries.map((country) => (
                  <Pressable
                    key={`country-${country.id}`}
                    style={[styles.filterPill, selectedCountryId === country.id ? styles.filterPillActive : null]}
                    onPress={() => setSelectedCountryId(country.id)}
                  >
                    <Text style={[styles.filterPillText, selectedCountryId === country.id ? styles.filterPillTextActive : null]}>{country.name}</Text>
                  </Pressable>
                ))}
              </ScrollView>
            </View>
          </View>

          {sponsoredShops.length > 0 ? (
            <View style={styles.section}>
              <View style={styles.sectionHeaderRow}>
                <Text style={styles.sectionTitle}>Boutiques sponsorisees</Text>
                <Text style={styles.sponsoredHint}>Mises en avant</Text>
              </View>
              <ScrollView
                horizontal
                showsHorizontalScrollIndicator={false}
                contentContainerStyle={styles.sponsoredRow}
              >
                {sponsoredShops.map((shop) => (
                  <Pressable
                    key={`sponsored-${shop.id}`}
                    style={styles.sponsoredCard}
                    onPress={() =>
                      onOpenBoutique?.({
                        id: shop.id,
                        name: shop.name,
                        rating: shop.rating,
                        category: shop.category,
                        city: shop.city,
                        products: shop.products,
                        coverImage: shop.logo_url ?? undefined,
                      })
                    }
                  >
                    <ImageBackground
                      source={shop.banner_url ? { uri: shop.banner_url } : undefined}
                      style={styles.sponsoredBanner}
                      imageStyle={styles.sponsoredBannerImg}
                    >
                      <View style={styles.sponsoredOverlay} />
                      <Text style={styles.sponsoredBadge}>Sponsorise</Text>
                    </ImageBackground>
                    <View style={styles.sponsoredBody}>
                      <Text style={styles.sponsoredName} numberOfLines={1}>{shop.name}</Text>
                      <Text style={styles.sponsoredMeta} numberOfLines={1}>{shop.category}{shop.city ? ` • ${shop.city}` : ""}</Text>
                      <Text style={styles.sponsoredRating}>{renderStars(shop.rating)} {shop.rating.toFixed(1)}</Text>
                    </View>
                  </Pressable>
                ))}
              </ScrollView>
            </View>
          ) : null}

          <View style={styles.storeSortHeader}>
            <Text style={styles.storeSortHeaderTitle}>Tri des boutiques</Text>
            <Text style={styles.storeSortHeaderMeta}>{magasinKpis.total} resultat(s)</Text>
          </View>

          <View style={styles.storeSortRow}>
            {STORE_SORT_OPTIONS.map((opt) => {
              const active = selectedStoreSort === opt.key;
              return (
                <Pressable
                  key={`sort-${opt.key}`}
                  style={[styles.storeSortPill, active ? styles.storeSortPillActive : null]}
                  onPress={() => setSelectedStoreSort(opt.key)}
                >
                  <View style={[styles.storeSortDot, active ? styles.storeSortDotActive : null]} />
                  <Text style={[styles.storeSortText, active ? styles.storeSortTextActive : null]}>{opt.label}</Text>
                </Pressable>
              );
            })}
          </View>

          {!shopsLoading && !shopsError && boutiquesToRender.length > 0 ? (
            <View style={styles.storeListHeader}>
              <Text style={styles.storeListHeaderTitle}>Selection des boutiques</Text>
              <Text style={styles.storeListHeaderMeta}>{magasinKpis.sponsored} sponsorisee(s)</Text>
            </View>
          ) : null}

          {shopsLoading ? <ActivityIndicator color={colors.primary} style={{ marginVertical: 20 }} /> : null}
          {shopsError ? <Text style={styles.magasinErrorText}>{shopsError}</Text> : null}
          {shopsLoading ? (
            <View style={styles.skeletonList}>
              {[0, 1, 2].map((i) => (
                <View key={`shop-skeleton-${i}`} style={styles.shopSkeletonCard}>
                  <View style={styles.shopSkeletonBanner} />
                  <View style={styles.shopSkeletonBody}>
                    <View style={styles.shopSkeletonLogo} />
                    <View style={{ flex: 1 }}>
                      <View style={[styles.shopSkeletonLine, { width: "68%" }]} />
                      <View style={[styles.shopSkeletonLine, { width: "46%", marginTop: 8 }]} />
                      <View style={[styles.shopSkeletonLine, { width: "84%", marginTop: 12 }]} />
                    </View>
                  </View>
                </View>
              ))}
            </View>
          ) : null}
          {!shopsLoading && !shopsError && boutiquesToRender.length === 0 ? (
            <Text style={styles.magasinEmptyText}>Aucune boutique trouvee avec ces filtres.</Text>
          ) : null}

          {!shopsLoading && boutiquesToRender.map((shop) => {
            const followersCount = shop.followers ?? hashString(shop.name) % 9500;
            const hasFreeDelivery = shop.distanceKm != null && shop.distanceKm <= 3.5;
            return (
              <Pressable
                key={`shop-${shop.id}`}
                style={styles.shopCardPro}
                onPress={() =>
                  onOpenBoutique?.({
                    id: shop.id,
                    name: shop.name,
                    rating: shop.rating,
                    category: shop.category,
                    city: shop.city,
                    products: shop.products,
                    coverImage: shop.logo_url ?? undefined,
                  })
                }
              >
                <ImageBackground
                  source={shop.banner_url ? { uri: shop.banner_url } : undefined}
                  style={styles.shopBanner}
                  imageStyle={styles.shopBannerImgStyle}
                  resizeMode="cover"
                >
                  <View style={styles.shopBannerOverlay} />
                  <View style={styles.shopTopBadgesRow}>
                    <Text style={styles.shopTopBadge}>Top vendeur</Text>
                    {hasFreeDelivery ? <Text style={styles.shopTopBadgeAlt}>Livraison gratuite</Text> : null}
                  </View>
                  {shop.distanceKm != null ? (
                    <View style={styles.shopDistanceBadge}>
                      <Text style={styles.shopDistanceBadgeText}>📍 {shop.distanceKm.toFixed(1)} km</Text>
                    </View>
                  ) : null}
                </ImageBackground>

                <View style={styles.shopProBody}>
                  <View style={styles.shopLogoWrap}>
                    {shop.logo_url ? (
                      <Image source={{ uri: shop.logo_url }} style={styles.shopLogoImg} resizeMode="cover" />
                    ) : (
                      <View style={styles.shopLogoPlaceholder}>
                        <Text style={styles.shopLogoPlaceholderText}>{shop.name.charAt(0).toUpperCase()}</Text>
                      </View>
                    )}
                  </View>

                  <View style={styles.shopProInfo}>
                    <View style={styles.shopNameRow}>
                      <Text style={styles.shopNamePro} numberOfLines={1}>{shop.name}</Text>
                    </View>

                    <Text style={styles.shopMetaPro} numberOfLines={1}>{shop.category}{shop.city ? ` • ${shop.city}` : ""}</Text>

                    <View style={styles.shopStatsRow}>
                      {shop.distanceKm != null ? <Text style={styles.shopDistanceInline}>📍 {shop.distanceKm.toFixed(1)} km</Text> : null}
                      <Text style={styles.shopRatingPro}>{renderStars(shop.rating)} {shop.rating.toFixed(1)}</Text>
                      <Text style={styles.shopProductsPro}>{shop.products} produits</Text>
                      <Text style={styles.shopFollowersPro}>{formatCompactNumber(followersCount)} abonnés</Text>
                    </View>

                    <View style={styles.shopTrustRow}>
                      <Text style={styles.shopTrustPill}>⏱ {estimatedDeliveryLabel(shop)}</Text>
                      <Text style={styles.shopTrustPill}>✅ Paiement sécurisé</Text>
                      <Text style={styles.shopTrustPill}>↩ Retours faciles</Text>
                    </View>
                  </View>
                </View>

                <View style={styles.shopProCtaRow}>
                  <View style={styles.shopPromoWrap}>
                    <Text style={styles.shopPromoText}>Offres du jour disponibles</Text>
                  </View>
                  <View style={styles.shopProCta}>
                    <Text style={styles.shopProCtaText}>Voir la boutique</Text>
                  </View>
                </View>
              </Pressable>
            );
          })}
        </ScrollView>
      );
    }

    if (activeSection === "Fournisseurs") {
      return (
        <ScrollView contentContainerStyle={styles.sectionPageContent}>
          <View style={styles.pageHeroCard}>
            <Text style={styles.pageHeroTitle}>Fournisseurs partenaires</Text>
            <Text style={styles.pageHeroSubtitle}>Selection recommandee selon performance, disponibilite et qualite de service.</Text>
          </View>

          {suppliersToRender.map((supplier) => (
            <View key={`sup-${supplier.id}`} style={styles.shopCard}>
              <View style={styles.shopCardHeader}>
                <View style={styles.shopAvatar}>
                  <Text style={styles.shopAvatarText}>{supplier.name.charAt(0).toUpperCase()}</Text>
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={styles.shopName}>{supplier.name}</Text>
                  <Text style={styles.shopMeta}>{supplier.category} • {supplier.city}</Text>
                </View>
              </View>
              <View style={styles.shopCardFooter}>
                <Text style={styles.shopRating}>{renderStars(supplier.rating)} {supplier.rating.toFixed(1)}</Text>
                <Text style={styles.shopProducts}>{supplier.products} produits</Text>
              </View>
            </View>
          ))}
        </ScrollView>
      );
    }

    if (activeSection === "FAQs") {
      return (
        <ScrollView contentContainerStyle={styles.sectionPageContent}>
          <View style={styles.pageHeroCard}>
            <Text style={styles.pageHeroTitle}>Questions frequentes</Text>
            <Text style={styles.pageHeroSubtitle}>Expedition, paiement, commandes et retours en un seul endroit.</Text>
          </View>

          {FAQ_ITEMS.map((faq, idx) => (
            <Pressable
              key={`faq-${idx}`}
              style={styles.faqCard}
              onPress={() => setExpandedFaq(expandedFaq === idx ? null : idx)}
            >
              <View style={styles.faqHeaderRow}>
                <Text style={styles.faqQuestion}>{faq.q}</Text>
                <Text style={styles.faqChevron}>{expandedFaq === idx ? "▲" : "▼"}</Text>
              </View>
              {expandedFaq === idx ? (
                <Text style={styles.faqAnswer}>{faq.a}</Text>
              ) : null}
            </Pressable>
          ))}
        </ScrollView>
      );
    }

    if (activeSection === "Support") {
      return (
        <ScrollView contentContainerStyle={styles.sectionPageContent}>
          <View style={styles.pageHeroCard}>
            <Text style={styles.pageHeroTitle}>Support client</Text>
            <Text style={styles.pageHeroSubtitle}>Notre equipe vous repond pour toute assistance commande, paiement ou compte.</Text>
          </View>

          <View style={styles.supportCard}>
            <Text style={styles.supportIcon}>📞</Text>
            <View style={{ flex: 1 }}>
              <Text style={styles.supportTitle}>Telephone</Text>
              <Text style={styles.supportBody}>+243 XXX XXX XXX — Lun-Sam 8h-18h</Text>
            </View>
          </View>

          <View style={styles.supportCard}>
            <Text style={styles.supportIcon}>✉️</Text>
            <View style={{ flex: 1 }}>
              <Text style={styles.supportTitle}>Email</Text>
              <Text style={styles.supportBody}>support@nouru.app — Reponse sous 24h</Text>
            </View>
          </View>

          <View style={styles.supportCard}>
            <Text style={styles.supportIcon}>💬</Text>
            <View style={{ flex: 1 }}>
              <Text style={styles.supportTitle}>Chat en direct</Text>
              <Text style={styles.supportBody}>Disponible dans l'application sur mobile</Text>
            </View>
          </View>
        </ScrollView>
      );
    }

    if (activeSection === "Notifications") {
      return (
        <ScrollView contentContainerStyle={styles.sectionPageContent}>
          <LinearGradient
            colors={["#0d2532", "#123245", "#173b50"]}
            start={{ x: 0, y: 0 }}
            end={{ x: 1, y: 1 }}
            style={styles.notificationsHero}
          >
            <View style={styles.notificationsHeroTop}>
              <Text style={styles.notificationsHeroEyebrow}>Centre de notifications</Text>
              <View style={styles.notificationsHeroUnreadPill}>
                <Text style={styles.notificationsHeroUnreadText}>{unreadNotificationsCount} non lues</Text>
              </View>
            </View>
            <Text style={styles.notificationsHeroTitle}>Restez à jour en temps réel</Text>
            <Text style={styles.notificationsHeroSubtitle}>Nouveaux produits, abonnements et suivi de commandes comme sur les apps modernes.</Text>
          </LinearGradient>

          <View style={styles.notificationsFilterRow}>
            <Pressable
              accessibilityRole="button"
              onPress={() => setNotificationTab("activity")}
              style={[styles.notificationsTopTab, notificationTab === "activity" ? styles.notificationsTopTabActive : null]}
            >
              <Text style={[styles.notificationsTopTabText, notificationTab === "activity" ? styles.notificationsTopTabTextActive : null]}>
                Activité
              </Text>
              {unreadNotificationsCount > 0 ? <Text style={styles.notificationsTopTabBadge}>{unreadNotificationsCount}</Text> : null}
            </Pressable>
            <Pressable
              accessibilityRole="button"
              onPress={() => {
                setNotificationTab("messages");
                onOpenConversations?.();
              }}
              style={[styles.notificationsTopTab, notificationTab === "messages" ? styles.notificationsTopTabActive : null]}
            >
              <Text style={[styles.notificationsTopTabText, notificationTab === "messages" ? styles.notificationsTopTabTextActive : null]}>
                Messages
              </Text>
              {unreadMessagesCount > 0 ? <Text style={styles.notificationsTopTabBadge}>{unreadMessagesCount}</Text> : null}
            </Pressable>
          </View>

          <View style={styles.notificationsFilterRow}>
            <Pressable
              accessibilityRole="button"
              onPress={() => setNotificationFilter("all")}
              style={[styles.notificationsFilterPill, notificationFilter === "all" ? styles.notificationsFilterPillActive : null]}
            >
              <Text style={[styles.notificationsFilterText, notificationFilter === "all" ? styles.notificationsFilterTextActive : null]}>Toutes</Text>
            </Pressable>
            <Pressable
              accessibilityRole="button"
              onPress={() => setNotificationFilter("unread")}
              style={[styles.notificationsFilterPill, notificationFilter === "unread" ? styles.notificationsFilterPillActive : null]}
            >
              <Text style={[styles.notificationsFilterText, notificationFilter === "unread" ? styles.notificationsFilterTextActive : null]}>Non lues</Text>
            </Pressable>
            {notificationTab === "activity" && unreadNotificationsCount > 0 ? (
              <Pressable
                accessibilityRole="button"
                onPress={async () => {
                  await apiPostJson("/mark_notification_read.php", { scope: "notifications" }, { sessionId, timeoutMs: 6000 });
                  setNotificationsFeed((prev) => prev.map((n) => ({ ...n, unread: false })));
                }}
                style={styles.notificationsActionPill}
              >
                <Text style={styles.notificationsActionPillText}>Tout marquer lu</Text>
              </Pressable>
            ) : null}
            {notificationTab === "messages" && unreadMessagesCount > 0 ? (
              <Pressable
                accessibilityRole="button"
                onPress={async () => {
                  await apiPostJson("/mark_notification_read.php", { scope: "messages" }, { sessionId, timeoutMs: 6000 });
                  setMessagesFeed((prev) => prev.map((m) => ({ ...m, unread: false })));
                }}
                style={styles.notificationsActionPill}
              >
                <Text style={styles.notificationsActionPillText}>Tout marquer lu</Text>
              </Pressable>
            ) : null}
          </View>

          {(notificationTab === "activity" ? filteredNotifications.length === 0 : filteredMessages.length === 0) ? (
            <View style={styles.notificationCardEmpty}>
              <Ionicons name={notificationTab === "activity" ? "notifications-off-outline" : "chatbubble-ellipses-outline"} size={22} color="#6e8194" />
              <Text style={styles.notificationCardEmptyTitle}>{notificationTab === "activity" ? "Aucune notification" : "Aucun message"}</Text>
              <Text style={styles.notificationCardEmptySubtitle}>Les nouvelles alertes apparaîtront ici automatiquement.</Text>
            </View>
          ) : notificationTab === "activity" ? (
            filteredNotifications.map((notif) => {
              const iconName = notif.type === "product" ? "cube-outline" : notif.type === "follow" ? "person-add-outline" : "trail-sign-outline";
              const iconColor = notif.type === "product" ? "#e4554a" : notif.type === "follow" ? "#2e8bd2" : "#1f9c75";
              return (
                <Pressable
                  key={notif.key}
                  accessibilityRole="button"
                  style={styles.notificationCardPro}
                  onPress={async () => {
                    if (notif.unread) {
                      await apiPostJson("/mark_notification_read.php", { scope: "notifications", id: notif.id }, { sessionId, timeoutMs: 6000 });
                      setNotificationsFeed((prev) => prev.map((n) => (n.key === notif.key ? { ...n, unread: false } : n)));
                    }
                  }}
                >
                  <View style={[styles.notificationCardIconCircle, { backgroundColor: `${iconColor}1F` }]}>
                    <Ionicons name={iconName as any} size={18} color={iconColor} />
                  </View>

                  <View style={styles.notificationCardContent}>
                    <Text style={styles.notificationCardTitle} numberOfLines={1}>{notif.title}</Text>
                    <Text style={styles.notificationCardSubtitle} numberOfLines={2}>{notif.subtitle}</Text>
                    <Text style={styles.notificationCardTime}>{notif.time}</Text>
                  </View>

                  <View style={styles.notificationCardRight}>
                    <Pressable
                      accessibilityRole="button"
                      style={styles.notificationDeleteBtn}
                      onPress={async (e) => {
                        e.stopPropagation?.();
                        setNotificationsFeed((prev) => prev.filter((n) => n.key !== notif.key));
                        await apiPostJson("/delete_notification.php", { id: notif.id }, { sessionId, timeoutMs: 6000 });
                      }}
                    >
                      <Ionicons name="trash-outline" size={16} color="#c0392b" />
                    </Pressable>
                    {notif.unread ? (
                      <Animated.View style={[styles.notificationUnreadDot, { opacity: drawerMenuBadgeOpacity, transform: [{ scale: drawerMenuBadgeScale }] }]} />
                    ) : null}
                    <Ionicons name="chevron-forward" size={16} color="#7d8fa1" />
                  </View>
                </Pressable>
              );
            })
          ) : (
            filteredMessages.map((msg, index) => {
              const iconColor = msg.direction === "received" ? "#1f9c75" : "#2e8bd2";
              const messageCardKey = msg.conversationKey || `${msg.id || "message"}-${index}`;
              return (
                <Pressable
                  key={messageCardKey}
                  accessibilityRole="button"
                  style={styles.notificationCardPro}
                  onPress={async () => {
                    if (msg.unread) {
                      await apiPostJson("/mark_notification_read.php", { scope: "messages", id: msg.id }, { sessionId, timeoutMs: 6000 });
                      setMessagesFeed((prev) => prev.map((m) => (m.id === msg.id ? { ...m, unread: false } : m)));
                    }
                    if (msg.convId || msg.boutiqueId || msg.peerId) {
                      onOpenConversation?.({
                        convId: msg.convId,
                        boutiqueId: msg.boutiqueId,
                        peerId: msg.peerId,
                        name: msg.title,
                      });
                      if (!onOpenConversation) onOpenConversations?.();
                    } else {
                      onOpenConversations?.();
                    }
                  }}
                >
                  <View style={[styles.notificationCardIconCircle, { backgroundColor: `${iconColor}1F` }]}>
                    <Ionicons name={msg.direction === "received" ? "mail-unread-outline" : "paper-plane-outline"} size={18} color={iconColor} />
                  </View>

                  <View style={styles.notificationCardContent}>
                    <Text style={styles.notificationCardTitle} numberOfLines={1}>{msg.title}</Text>
                    <Text style={styles.notificationCardSubtitle} numberOfLines={2}>{msg.subtitle}</Text>
                    <Text style={styles.notificationCardTime}>{msg.time}</Text>
                  </View>

                  <View style={styles.notificationCardRight}>
                    {msg.unread ? (
                      <Animated.View style={[styles.notificationUnreadDot, { opacity: drawerMenuBadgeOpacity, transform: [{ scale: drawerMenuBadgeScale }] }]} />
                    ) : null}
                    <Ionicons name="chevron-forward" size={16} color="#7d8fa1" />
                  </View>
                </Pressable>
              );
            })
          )}
        </ScrollView>
      );
    }

    return null;
  };

  // ── Main render ───────────────────────────────────────────────────────────
  return (
    <SafeAreaView style={styles.safe}>
      <View style={styles.headerTop}>
        <View style={styles.headerTopPill}>
          <Ionicons name="sparkles" size={12} color="rgba(255,255,255,0.95)" />
        </View>
        <Text numberOfLines={1} style={styles.welcomeMsg}>{animatedHeaderText}</Text>
        <Text style={styles.welcomeCursor}>|</Text>
      </View>

      <View style={styles.headerMiddle}>
        <LinearGradient
          colors={["#102834", "#153646", "#1A4152"]}
          start={{ x: 0, y: 0 }}
          end={{ x: 1, y: 1 }}
          style={styles.headerLuxuryCard}
        >
          <View style={styles.headerRow}>
            <Pressable
              accessibilityRole="button"
              accessibilityLabel={isHeaderMenuOpen ? "Fermer le menu" : "Ouvrir le menu"}
              style={({ pressed }) => [
                styles.menuBtn,
                isHeaderMenuOpen ? styles.menuBtnOpen : null,
                pressed ? styles.menuBtnPressed : null,
              ]}
              onPress={toggleDrawer}
            >
              {isHeaderMenuOpen
                ? <Ionicons name="close" size={20} color="rgba(255,255,255,0.95)" />
                : <Ionicons name="menu" size={22} color="rgba(255,255,255,0.95)" />
              }
            </Pressable>
            <View style={styles.searchRow}>
              <Pressable
                accessibilityRole="button"
                accessibilityLabel="Scanner un produit avec la caméra"
                style={[styles.searchIconBtn, styles.searchIconBtnLeft]}
                onPress={() => void runVisualSearch("camera")}
                disabled={visualSearchLoading}
              >
                {visualSearchLoading
                  ? <ActivityIndicator size="small" color="rgba(255,255,255,0.92)" />
                  : <Ionicons name="scan-outline" size={19} color="rgba(255,255,255,0.88)" />}
              </Pressable>

              <TextInput
                value={search}
                onChangeText={setSearch}
                placeholder="Rechercher produit, marque, boutique..."
                placeholderTextColor={"rgba(255,255,255,0.58)"}
                style={styles.searchInput}
                autoCorrect={false}
                autoCapitalize="none"
                returnKeyType="search"
              />

              <Pressable
                accessibilityRole="button"
                accessibilityLabel="Recherche par photo"
                style={[styles.searchIconBtn, styles.searchIconBtnRight]}
                onPress={() => void runVisualSearch("library")}
                disabled={visualSearchLoading}
              >
                {visualSearchLoading
                  ? <ActivityIndicator size="small" color="rgba(255,255,255,0.92)" />
                  : <Ionicons name="camera-outline" size={20} color="rgba(255,255,255,0.88)" />}
              </Pressable>
            </View>

            {user ? (
              <Pressable
                accessibilityRole="button"
                accessibilityLabel="Notifications"
                onPress={() => {
                  setNotificationTab("activity");
                  setNotificationFilter("all");
                  setActiveSection("Notifications");
                }}
                style={styles.headerNotifBtn}
              >
                <Ionicons name="notifications-outline" size={20} color="rgba(255,255,255,0.95)" />
                {unreadNotificationsCount + unreadMessagesCount > 0 ? (
                  <View style={styles.headerNotifBadge}>
                    <Text style={styles.headerNotifBadgeText}>
                      {unreadNotificationsCount + unreadMessagesCount > 9 ? "9+" : String(unreadNotificationsCount + unreadMessagesCount)}
                    </Text>
                  </View>
                ) : null}
              </Pressable>
            ) : null}
          </View>
        </LinearGradient>
        {searchSuggestions.length > 0 ? (
          <View style={styles.searchSuggestions}>
            {searchSuggestions.map((suggestion) => (
              <Pressable
                key={suggestion}
                style={styles.searchSuggestionRow}
                onPress={() => {
                  setSearch(suggestion);
                  setSearchSuggestions([]);
                }}
              >
                <Ionicons name="search-outline" size={15} color="#A78BFA" />
                <Text style={styles.searchSuggestionText} numberOfLines={1}>{suggestion}</Text>
                <Ionicons name="arrow-up-outline" size={14} color="#64748B" style={{ transform: [{ rotate: "-45deg" }] }} />
              </Pressable>
            ))}
          </View>
        ) : null}
        {visualSearchError ? <Text style={styles.visualSearchError}>{visualSearchError}</Text> : null}
      </View>

      {isHeaderMenuOpen ? (
        <View style={styles.drawerOverlay} pointerEvents="box-none">
          <Animated.View style={[styles.drawerBackdrop, { opacity: drawerBackdropOpacity }]}>
            <Pressable style={StyleSheet.absoluteFillObject} onPress={closeDrawer} />
          </Animated.View>

          <Animated.View
            style={[
              styles.drawerPanel,
              {
                opacity: drawerPanelOpacity,
                transform: [{ translateX: drawerTranslateX }, { scale: drawerPanelScale }],
              },
            ]}
          >
            <View style={styles.drawerTopBanner}>
              <View style={styles.drawerTopRow}>
                <Image source={require("../../assets/headers_logo.png")} style={styles.drawerTopLogo} resizeMode="contain" />
                <View style={styles.drawerTopBadge}>
                  <Ionicons name="diamond-outline" size={11} color="#f4d37e" />
                  <Text style={styles.drawerTopBadgeText}>PRESTIGE</Text>
                </View>
              </View>
              <Text style={styles.drawerTopTitle}>Collection Privée</Text>
              <Text style={styles.drawerTopSubtitle}>Sélectionnez une destination et accédez à une expérience premium.</Text>
            </View>

            <View style={styles.drawerSeparator} />

            <View style={styles.headerMenuTabsRow}>
              <Pressable
                accessibilityRole="button"
                onPress={() => setActiveHeaderMenuTab("menu")}
                style={[
                  styles.headerMenuTabBtn,
                  activeHeaderMenuTab === "menu" ? styles.headerMenuTabBtnActive : styles.headerMenuTabBtnInactive,
                ]}
              >
                <View style={styles.headerMenuTabInner}>
                  <Ionicons
                    name="apps-outline"
                    size={14}
                    color={activeHeaderMenuTab === "menu" ? colors.primary : "#738293"}
                    style={styles.headerMenuTabIcon}
                  />
                  <Text
                    style={[
                      styles.headerMenuTabText,
                      activeHeaderMenuTab === "menu" ? styles.headerMenuTabTextActive : styles.headerMenuTabTextInactive,
                    ]}
                  >
                    Menu
                  </Text>
                </View>
              </Pressable>

              <Pressable
                accessibilityRole="button"
                onPress={() => setActiveHeaderMenuTab("categories")}
                style={[
                  styles.headerMenuTabBtn,
                  activeHeaderMenuTab === "categories" ? styles.headerMenuTabBtnActive : styles.headerMenuTabBtnInactive,
                ]}
              >
                <View style={styles.headerMenuTabInner}>
                  <Ionicons
                    name="grid-outline"
                    size={14}
                    color={activeHeaderMenuTab === "categories" ? colors.primary : "#738293"}
                    style={styles.headerMenuTabIcon}
                  />
                  <Text
                    style={[
                      styles.headerMenuTabText,
                      activeHeaderMenuTab === "categories" ? styles.headerMenuTabTextActive : styles.headerMenuTabTextInactive,
                    ]}
                  >
                    Categories
                  </Text>
                </View>
              </Pressable>
            </View>

            <Text style={styles.drawerSectionLabel}>{activeHeaderMenuTab === "menu" ? "Accès rapide" : "Collections"}</Text>

            {activeHeaderMenuTab === "menu" ? (
              <View style={styles.headerMenuItemsCol}>
                {MENU_ITEMS.map((item) => {
                  const isOrderTracking = item === "Suivi de la commande";
                  const isOfferOfDay = item === "Offres du jour";
                  const badgeCount = isOrderTracking ? orderTrackingUpdates : isOfferOfDay && HAS_OFFER_OF_DAY ? 1 : 0;
                  const badgeLabel = isOfferOfDay && badgeCount > 0 ? "HOT" : String(badgeCount);
                  const shouldPulseBadge = badgeCount > 0 && (isOrderTracking || isOfferOfDay);

                  return (
                    <Pressable
                      key={item}
                      accessibilityRole="button"
                      style={[
                        styles.headerMenuItemBtn,
                        activeSection === item ? styles.headerMenuItemBtnActive : null,
                      ]}
                      onPress={() => {
                        if (
                          item === "Accueil" ||
                          item === "Magasin" ||
                          item === "Fournisseurs" ||
                          item === "FAQs" ||
                          item === "Support"
                        ) {
                          setActiveSection(item);
                        }
                        closeDrawer();
                      }}
                    >
                      <View style={styles.headerMenuItemInner}>
                        <Text style={styles.headerMenuItemText}>{item}</Text>
                        <View style={styles.headerMenuItemRight}>
                          {badgeCount > 0 ? (
                            <Animated.View
                              style={[
                                styles.headerMenuAttentionBadge,
                                isOfferOfDay ? styles.headerMenuAttentionBadgeHot : null,
                                shouldPulseBadge
                                  ? {
                                      opacity: drawerMenuBadgeOpacity,
                                      transform: [{ scale: drawerMenuBadgeScale }],
                                    }
                                  : null,
                              ]}
                            >
                              <Text style={styles.headerMenuAttentionBadgeText}>{badgeLabel}</Text>
                            </Animated.View>
                          ) : null}
                          <Ionicons name="chevron-forward" size={16} color={activeSection === item ? colors.primary : "#7f8e9d"} />
                        </View>
                      </View>
                    </Pressable>
                  );
                })}
              </View>
            ) : (
              <View style={styles.headerMenuItemsCol}>
                {FEATURED_CATEGORIES.map((category) => (
                  <Pressable
                    key={category}
                    accessibilityRole="button"
                    style={[
                      styles.headerMenuItemBtn,
                      activeCategory === category ? styles.headerMenuItemBtnActive : null,
                    ]}
                    onPress={() => {
                      setActiveCategory(category);
                      setVisibleCount(6);
                      closeDrawer();
                    }}
                  >
                    <View style={styles.headerMenuItemInner}>
                      <Text style={styles.headerMenuItemText}>{category}</Text>
                      <Ionicons name="chevron-forward" size={16} color={activeCategory === category ? colors.primary : "#7f8e9d"} />
                    </View>
                  </Pressable>
                ))}
              </View>
            )}
          </Animated.View>
        </View>
      ) : null}

      {activeSection === "Accueil" ? (
        <FlatList
          data={productsToRender}
          keyExtractor={(p) => p.id}
          numColumns={2}
          columnWrapperStyle={styles.productRow}
          contentContainerStyle={styles.content}
          ListHeaderComponent={smartHeader}
          onEndReachedThreshold={0.25}
          onEndReached={loadMore}
          ListFooterComponent={
            <View style={styles.listFooter}>
              {loadingMore ? <ActivityIndicator color={colors.primary} /> : null}
              {!loadingMore && !canLoadMore ? (
                <Text style={styles.endText}>Fin de la liste</Text>
              ) : null}
              {Platform.OS === "web" ? (
                <Text style={styles.webHint}>
                  Chargement en cours: cette vue attend les vraies donnees API PHP, sans fallback fictif.
                </Text>
              ) : null}
            </View>
          }
          renderItem={({ item }) => {
            const discount = getDiscountPercent(item.price, item.oldPrice);
            const productImage = item.images?.[0] || item.image || "";
            return (
              <Pressable
                accessibilityRole="button"
                style={styles.productCard}
                onPress={() =>
                  onOpenProduct?.({
                    ...item,
                    category: activeCategory,
                    boutiqueName: item.boutiqueName?.trim() || "Boutique",
                    sku: item.id.toUpperCase(),
                    description: item.description?.trim() || "Aucune description disponible pour ce produit.",
                  })
                }
              >
                <View style={styles.productThumb}>
                  {productImage ? (
                    <Image source={{ uri: productImage }} style={styles.productThumbImage} />
                  ) : (
                    <Text style={styles.productThumbText}>Image indisponible</Text>
                  )}
                  {discount ? (
                    <View style={styles.discountBadge}>
                      <Text style={styles.discountBadgeText}>-{discount}%</Text>
                    </View>
                  ) : null}
                </View>

                <View style={styles.ratingRow}>
                  <Text style={styles.stars}>{renderStars(item.rating)}</Text>
                  <Text style={styles.ratingMeta}>
                    {item.rating.toFixed(1)} ({item.ratingCount})
                  </Text>
                </View>

                <Text numberOfLines={2} style={styles.productTitle}>
                  {item.title}
                </Text>

                <View style={styles.priceArea}>
                  <Text numberOfLines={1} style={styles.productPrice}>
                    {item.price}
                  </Text>
                  {item.oldPrice ? (
                    <Text numberOfLines={1} style={styles.productOldPrice}>
                      {item.oldPrice}
                    </Text>
                  ) : null}
                </View>
              </Pressable>
            );
          }}
        />
      ) : (
        renderSectionContent()
      )}
    </SafeAreaView>
  );
}

// ─────────────────────────────────────────────────────────────────────────────
// Styles
// ─────────────────────────────────────────────────────────────────────────────

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: colors.bg },

  // Header
  headerTop: {
    backgroundColor: colors.headerTop,
    paddingHorizontal: 16,
    paddingTop: Platform.OS === "android" ? 34 : 8,
    paddingBottom: 2,
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
  },
  headerTopPill: {
    width: 20,
    height: 20,
    borderRadius: 5,
    backgroundColor: "rgba(255,255,255,0.16)",
    alignItems: "center",
    justifyContent: "center",
  },
  headerTopPillText: { color: colors.textOnDark, fontSize: 10, fontWeight: "800", letterSpacing: 0.2 },
  welcomeMsg: { color: colors.textMutedOnDark, fontSize: 11, flex: 1, fontWeight: "700" },
  welcomeCursor: {
    color: "rgba(255,255,255,0.75)",
    fontSize: 12,
    fontWeight: "800",
    marginLeft: 2,
  },
  headerMiddle: {
    backgroundColor: colors.headerMiddle,
    paddingHorizontal: 16,
    paddingTop: 2,
    paddingBottom: 10,
  },
  headerLuxuryCard: {
    borderRadius: 18,
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.10)",
    paddingHorizontal: 10,
    paddingTop: 8,
    paddingBottom: 8,
    shadowColor: "#000",
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.2,
    shadowRadius: 14,
    elevation: 8,
  },
  searchSuggestions: {
    marginTop: 6,
    borderRadius: 8,
    overflow: "hidden",
    backgroundColor: "#111827",
    borderWidth: 1,
    borderColor: "#25324A",
  },
  searchSuggestionRow: {
    minHeight: 42,
    flexDirection: "row",
    alignItems: "center",
    gap: 9,
    paddingHorizontal: 12,
    borderBottomWidth: StyleSheet.hairlineWidth,
    borderBottomColor: "rgba(148,163,184,0.16)",
  },
  searchSuggestionText: {
    flex: 1,
    color: "#E2E8F0",
    fontSize: 12,
    fontWeight: "700",
  },
  visualSearchError: {
    marginTop: 6,
    color: "#FCA5A5",
    fontSize: 10.5,
    fontWeight: "700",
  },
  headerRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
  },
  menuBtn: {
    width: 38,
    height: 38,
    alignItems: "center",
    justifyContent: "center",
    borderRadius: 8,
    backgroundColor: "transparent",
    shadowColor: "#000",
    shadowOffset: { width: 0, height: 3 },
    shadowOpacity: 0.14,
    shadowRadius: 6,
    elevation: 3,
  },
  menuBtnOpen: {
    backgroundColor: "rgba(24,131,115,0.2)",
  },
  menuBtnPressed: {
    transform: [{ scale: 0.94 }],
  },
  menuBtnText: { color: colors.textOnDark, fontSize: 20, lineHeight: 22 },
  menuBtnTextOpen: { fontSize: 18, lineHeight: 20, fontWeight: "800" },
  brandBlock: { flex: 1, alignItems: "center" },
  brandLogo: { width: 126, height: 26 },
  brandSignature: { color: "rgba(255,255,255,0.72)", fontSize: 11, fontWeight: "700", marginTop: 1 },
  headerRight: { flexDirection: "row", gap: 8 },
  headerIconBtn: {
    width: 32,
    height: 32,
    alignItems: "center",
    justifyContent: "center",
    borderRadius: 999,
    backgroundColor: "rgba(255,255,255,0.10)",
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.14)",
  },
  headerIcon: { color: colors.textOnDark, fontSize: 16 },
  headerInfoRow: { flexDirection: "row", flexWrap: "wrap", gap: 6, marginBottom: 10 },
  headerInfoChip: {
    color: "rgba(255,255,255,0.92)",
    fontSize: 11,
    fontWeight: "700",
    backgroundColor: "rgba(255,255,255,0.12)",
    borderRadius: 999,
    paddingHorizontal: 9,
    paddingVertical: 4,
  },
  searchRow: {
    flex: 1,
    flexDirection: "row",
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.18)",
    borderRadius: 8,
    overflow: "hidden",
    backgroundColor: "rgba(255,255,255,0.10)",
    alignItems: "center",
  },
  searchIconBtn: {
    width: 38,
    height: 38,
    alignItems: "center",
    justifyContent: "center",
  },
  headerNotifBtn: {
    width: 38,
    height: 38,
    borderRadius: 8,
    marginLeft: 2,
    backgroundColor: "transparent",
    alignItems: "center",
    justifyContent: "center",
    position: "relative",
  },
  headerNotifBadge: {
    position: "absolute",
    top: -4,
    right: -4,
    minWidth: 16,
    height: 16,
    borderRadius: 8,
    paddingHorizontal: 4,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "#e74d3c",
    borderWidth: 1,
    borderColor: "#fff",
  },
  headerNotifBadgeText: {
    color: "#fff",
    fontSize: 9,
    fontWeight: "900",
    lineHeight: 11,
  },
  searchIconBtnLeft: {
    borderRightWidth: 0,
  },
  searchIconBtnRight: {
    borderLeftWidth: 0,
  },
  searchIconBtnClear: {
    backgroundColor: "rgba(244,68,44,0.14)",
  },
  searchIconBtnText: { color: colors.textOnDark, fontSize: 16 },
  searchInput: {
    flex: 1,
    paddingHorizontal: 12,
    paddingVertical: 8,
    color: colors.textOnDark,
    fontSize: 13,
    fontWeight: "600",
  },

  // Drawer
  drawerOverlay: {
    ...StyleSheet.absoluteFillObject,
    zIndex: 100,
    flexDirection: "row",
  },
  drawerBackdrop: { ...StyleSheet.absoluteFillObject, backgroundColor: "rgba(0,0,0,0.42)" },
  drawerPanel: {
    position: "absolute",
    left: 0,
    top: Platform.OS === "android" ? (StatusBar.currentHeight ?? 0) + 8 : 8,
    bottom: 0,
    width: DRAWER_WIDTH,
    backgroundColor: colors.surface,
    paddingTop: 10,
    borderTopRightRadius: 18,
    borderBottomRightRadius: 18,
    shadowColor: "#000",
    shadowOffset: { width: 4, height: 0 },
    shadowOpacity: 0.22,
    shadowRadius: 16,
    elevation: 14,
  },
  drawerSeparator: {
    height: 1,
    marginHorizontal: 12,
    marginBottom: 8,
    backgroundColor: "#e5ecf3",
  },
  headerMenuTabsRow: {
    flexDirection: "row",
    borderBottomWidth: 1,
    borderBottomColor: "#e7edf3",
    marginBottom: 6,
    marginHorizontal: 10,
    borderRadius: 12,
    backgroundColor: "#f3f7fb",
    overflow: "hidden",
  },
  headerMenuTabBtn: { flex: 1, paddingVertical: 12, alignItems: "center" },
  headerMenuTabBtnActive: { backgroundColor: "#ffffff", borderBottomWidth: 2, borderBottomColor: colors.primary },
  headerMenuTabBtnInactive: {},
  headerMenuTabInner: { flexDirection: "row", alignItems: "center", justifyContent: "center" },
  headerMenuTabIcon: { marginRight: 6 },
  headerMenuTabText: { fontSize: 14, fontWeight: "800" },
  headerMenuTabTextActive: { color: colors.primary },
  headerMenuTabTextInactive: { color: "#6d7d8d" },
  drawerSectionLabel: {
    marginHorizontal: 14,
    marginBottom: 8,
    color: "#6f8090",
    fontSize: 11,
    letterSpacing: 0.7,
    fontWeight: "800",
    textTransform: "uppercase",
  },
  headerMenuItemsCol: { paddingHorizontal: 10, paddingBottom: 10 },
  drawerTopBanner: {
    marginHorizontal: 10,
    marginBottom: 8,
    borderRadius: 16,
    paddingHorizontal: 13,
    paddingVertical: 12,
    backgroundColor: "#102b3c",
    borderWidth: 1,
    borderColor: "rgba(245,222,156,0.28)",
    shadowColor: "#000",
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.16,
    shadowRadius: 12,
    elevation: 4,
  },
  drawerTopRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
  },
  drawerTopLogo: {
    width: 136,
    height: 34,
  },
  drawerTopEyebrow: {
    color: "rgba(255,255,255,0.80)",
    fontSize: 10.5,
    fontWeight: "800",
    textTransform: "uppercase",
    letterSpacing: 0.7,
  },
  drawerTopBadge: {
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: "rgba(244,211,126,0.42)",
    backgroundColor: "rgba(0,0,0,0.18)",
    paddingHorizontal: 8,
    paddingVertical: 4,
  },
  drawerTopBadgeText: {
    color: "#f4d37e",
    fontSize: 9,
    fontWeight: "900",
    letterSpacing: 0.6,
  },
  drawerTopTitle: {
    color: "#ffffff",
    fontSize: 19,
    fontWeight: "900",
    marginTop: 6,
    letterSpacing: 0.2,
  },
  drawerTopSubtitle: {
    color: "rgba(255,255,255,0.76)",
    fontSize: 12,
    lineHeight: 17,
    marginTop: 4,
  },
  headerMenuItemBtn: {
    borderRadius: 12,
    marginBottom: 8,
    borderWidth: 1,
    borderColor: "#e6edf4",
    backgroundColor: "#ffffff",
    paddingHorizontal: 14,
    paddingVertical: 12,
  },
  headerMenuItemBtnActive: {
    borderColor: "#bfd6ea",
    backgroundColor: "#f4f9ff",
    shadowColor: "#0b1a26",
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.08,
    shadowRadius: 8,
    elevation: 2,
  },
  headerMenuItemInner: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
  headerMenuItemRight: { flexDirection: "row", alignItems: "center", gap: 8 },
  headerMenuAttentionBadge: {
    minWidth: 26,
    height: 18,
    borderRadius: 6,
    paddingHorizontal: 6,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "#1f8a66",
  },
  headerMenuAttentionBadgeHot: {
    backgroundColor: "#d97a15",
  },
  headerMenuAttentionBadgeText: {
    color: "#fff",
    fontSize: 10,
    fontWeight: "900",
    letterSpacing: 0.2,
  },
  headerMenuItemText: { color: colors.text, fontSize: 15, fontWeight: "700" },

  // Content
  content: { paddingHorizontal: 16, paddingTop: 16, paddingBottom: 24 },

  // Hero slider
  heroWrapper: { marginBottom: 16 },
  heroSlide: { borderRadius: 14, padding: 16, marginRight: 12, justifyContent: "flex-end" },
  heroTitle: { fontSize: 14, color: colors.text, marginBottom: 6 },
  heroSubtitle: { fontSize: 22, fontWeight: "800", color: colors.text, marginBottom: 14 },
  heroCta: {
    alignSelf: "flex-start",
    backgroundColor: colors.headerMiddle,
    paddingHorizontal: 14,
    paddingVertical: 10,
    borderRadius: 999,
  },
  heroCtaText: { color: colors.textOnDark, fontWeight: "700" },
  dots: { flexDirection: "row", justifyContent: "center", marginTop: 10, gap: 6 },
  dot: { width: 8, height: 8, borderRadius: 999 },
  dotActive: { backgroundColor: colors.headerMiddle },
  dotInactive: { backgroundColor: "rgba(24,53,68,0.28)" },

  // Notification
  notification: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    backgroundColor: colors.primary,
    borderRadius: 12,
    paddingVertical: 12,
    paddingHorizontal: 12,
    marginBottom: 18,
  },
  notificationIcon: { fontSize: 18, color: colors.textOnDark },
  notificationText: { flex: 1, color: colors.textOnDark, fontSize: 13, lineHeight: 17 },
  notificationBtn: {
    backgroundColor: "rgba(255,255,255,0.18)",
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.32)",
    borderRadius: 10,
    paddingVertical: 8,
    paddingHorizontal: 10,
  },
  notificationBtnText: { color: colors.textOnDark, fontWeight: "700" },

  // Section
  section: { marginBottom: 18 },
  sectionHeaderRow: { flexDirection: "row", alignItems: "center", marginBottom: 10 },
  sectionTitle: { fontSize: 16, fontWeight: "800", color: colors.text, marginBottom: 10 },
  linkText: { marginLeft: "auto" as any, color: colors.primary, fontWeight: "700" },

  // Tabs
  tabsRow: { paddingBottom: 6, gap: 10 },
  tabBtn: {
    paddingHorizontal: 13,
    paddingVertical: 10,
    borderRadius: 999,
    borderWidth: 1,
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
  },
  tabBtnActive: {
    backgroundColor: "#10354b",
    borderColor: "#10354b",
    shadowColor: "#0b1a26",
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.14,
    shadowRadius: 8,
    elevation: 2,
  },
  tabBtnInactive: { backgroundColor: "#f7fafc", borderColor: "#dbe6ef" },
  tabIcon: { marginRight: 1 },
  tabText: { fontWeight: "800", fontSize: 13 },
  tabTextActive: { color: colors.textOnDark },
  tabTextInactive: { color: "#2f4457" },

  // Category cards
  categoryRow: { flexDirection: "row", gap: 12 },
  categoryCard: {
    flex: 1,
    borderRadius: 16,
    padding: 14,
    minHeight: 118,
    justifyContent: "flex-end",
    borderWidth: 1,
  },
  categoryCardLight: {
    backgroundColor: "#f2f9ff",
    borderColor: "#d5e7f7",
  },
  categoryCardDark: {
    backgroundColor: "#18384a",
    borderColor: "rgba(255,255,255,0.16)",
  },
  categoryTopLine: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    marginBottom: 8,
  },
  categorySubtitle: { color: colors.textMuted, marginBottom: 4 },
  categorySubtitleOnDark: { color: "rgba(255,255,255,0.75)" },
  categoryTitle: { color: colors.text, fontSize: 16, fontWeight: "800", marginBottom: 6 },
  categoryTitleOnDark: { color: colors.textOnDark },
  categoryMeta: { color: "#5f7386", fontWeight: "600" },
  categoryMetaOnDark: { color: "rgba(255,255,255,0.85)" },

  // Featured
  featuredCard: { borderWidth: 1, borderColor: colors.border, borderRadius: 14, overflow: "hidden" },
  featuredMedia: { backgroundColor: "#F4F4F4" },
  featuredMediaPlaceholder: { height: 180, alignItems: "center", justifyContent: "center" },
  featuredMediaPlaceholderText: { color: colors.textMuted },
  featuredDetails: { padding: 14, backgroundColor: colors.surface },
  featuredTitle: { fontSize: 16, fontWeight: "800", color: colors.text, marginBottom: 6 },
  featuredPrice: { color: colors.primary, fontWeight: "800", marginBottom: 6 },
  featuredMeta: { color: colors.textMuted, marginBottom: 12 },
  featuredActionsRow: { flexDirection: "row", gap: 10, alignItems: "center" },
  primaryBtn: { flex: 1, backgroundColor: colors.primary, paddingVertical: 10, borderRadius: 12, alignItems: "center" },
  primaryBtnText: { color: colors.textOnDark, fontWeight: "800" },
  secondaryBtn: {
    width: 46,
    height: 46,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: colors.border,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: colors.surface,
  },
  secondaryBtnText: { fontSize: 18, color: colors.text },

  // Product grid
  productRow: { gap: 12 },
  productCard: {
    flex: 1,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: 12,
    padding: 10,
    marginBottom: 12,
  },
  productThumb: {
    height: 90,
    borderRadius: 10,
    backgroundColor: "#F4F4F4",
    alignItems: "center",
    justifyContent: "center",
    marginBottom: 10,
    position: "relative",
    overflow: "hidden",
  },
  productThumbImage: { width: "100%", height: "100%" },
  productThumbText: { color: colors.textMuted, fontSize: 12, fontWeight: "700" },
  productTitle: { color: colors.text, fontWeight: "700", marginBottom: 6 },
  ratingRow: { flexDirection: "row", alignItems: "center", gap: 8, marginBottom: 8 },
  stars: { color: colors.primary, fontSize: 13, letterSpacing: 0.5 },
  ratingMeta: { color: colors.textMuted, fontSize: 12 },
  priceArea: { gap: 4 },
  productPrice: { color: colors.primary, fontWeight: "900" },
  productOldPrice: { color: colors.textMuted, textDecorationLine: "line-through", fontWeight: "700" },
  discountBadge: {
    position: "absolute",
    left: 8,
    top: 8,
    backgroundColor: colors.primary,
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: 999,
  },
  discountBadgeText: { color: colors.textOnDark, fontWeight: "900", fontSize: 11 },

  // Footer
  footerSpace: { height: 10 },
  webHint: { color: colors.textMuted, fontSize: 12, textAlign: "center" },
  listFooter: { paddingVertical: 8, alignItems: "center", gap: 10 },
  endText: { color: colors.textMuted, fontSize: 12 },

  // Section pages
  sectionPageContent: {
    paddingHorizontal: 16,
    paddingTop: 16,
    paddingBottom: 30,
    gap: 12,
  },
  sectionPageContentMagasin: {
    paddingHorizontal: 16,
    paddingTop: 16,
    paddingBottom: 30,
    gap: 12,
  },
  magasinHeroCard: {
    borderRadius: 16,
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.14)",
    paddingHorizontal: 14,
    paddingTop: 13,
    paddingBottom: 14,
    gap: 8,
    shadowColor: "#0B1A26",
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.2,
    shadowRadius: 12,
    elevation: 6,
  },
  magasinHeroEyebrow: {
    color: "rgba(255,255,255,0.70)",
    fontSize: 10,
    fontWeight: "800",
    textTransform: "uppercase",
    letterSpacing: 0.5,
  },
  magasinHeroTitle: { color: colors.textOnDark, fontSize: 20, fontWeight: "900" },
  magasinHeroSubtitle: { color: "rgba(255,255,255,0.84)", fontSize: 13, lineHeight: 18 },
  magasinHeroStatsRow: {
    marginTop: 2,
    borderRadius: 12,
    backgroundColor: "rgba(255,255,255,0.12)",
    paddingHorizontal: 8,
    paddingVertical: 8,
    flexDirection: "row",
    alignItems: "center",
  },
  magasinHeroStatBox: { flex: 1, alignItems: "center", gap: 2 },
  magasinHeroStatValue: { color: colors.textOnDark, fontSize: 18, fontWeight: "900" },
  magasinHeroStatLabel: { color: "rgba(255,255,255,0.78)", fontSize: 11, fontWeight: "700" },
  magasinHeroStatDivider: { width: 1, height: 24, backgroundColor: "rgba(255,255,255,0.24)" },
  mapExplorerShell: {
    borderRadius: 24,
    padding: 16,
    shadowColor: "#091322",
    shadowOffset: { width: 0, height: 10 },
    shadowOpacity: 0.2,
    shadowRadius: 18,
    elevation: 7,
  },
  mapExplorerTopRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
  },
  mapExplorerBrand: {
    color: colors.textOnDark,
    fontSize: 20,
    fontWeight: "900",
  },
  mapExplorerGreeting: {
    marginTop: 4,
    color: "rgba(255,255,255,0.78)",
    fontSize: 13,
    lineHeight: 18,
  },
  mapExplorerAlertBtn: {
    width: 42,
    height: 42,
    borderRadius: 14,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(255,255,255,0.12)",
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.18)",
  },
  mapExplorerSearchRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    marginTop: 14,
  },
  mapExplorerSearchBox: {
    flex: 1,
    flexDirection: "row",
    alignItems: "center",
    borderRadius: 16,
    paddingHorizontal: 14,
    backgroundColor: "rgba(255,255,255,0.12)",
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.12)",
  },
  mapExplorerSearchInput: {
    flex: 1,
    color: colors.textOnDark,
    fontSize: 14,
    paddingVertical: 12,
    marginLeft: 10,
  },
  mapExplorerFilterButton: {
    width: 46,
    height: 46,
    borderRadius: 15,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "#FFFFFF",
  },
  mapExplorerLocationRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    marginTop: 12,
  },
  mapExplorerLocationPill: {
    flex: 1,
    paddingHorizontal: 12,
    paddingVertical: 10,
    borderRadius: 16,
    backgroundColor: "rgba(255,255,255,0.1)",
  },
  mapExplorerLocationTitle: {
    marginTop: 2,
    fontSize: 11,
    fontWeight: "800",
    color: "rgba(255,255,255,0.65)",
    textTransform: "uppercase",
  },
  mapExplorerLocationValue: {
    marginTop: 4,
    fontSize: 14,
    fontWeight: "800",
    color: colors.textOnDark,
  },
  mapExplorerKpiPill: {
    minWidth: 70,
    paddingHorizontal: 12,
    paddingVertical: 10,
    borderRadius: 16,
    backgroundColor: "rgba(255,255,255,0.1)",
    alignItems: "center",
  },
  mapExplorerKpiValue: {
    fontSize: 22,
    fontWeight: "900",
    color: colors.textOnDark,
  },
  mapExplorerKpiLabel: {
    marginTop: 2,
    fontSize: 11,
    color: "rgba(255,255,255,0.72)",
    fontWeight: "700",
  },
  pageHeroCard: {
    backgroundColor: colors.surface,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: colors.border,
    padding: 14,
  },
  pageHeroTitle: { color: colors.text, fontSize: 18, fontWeight: "900", marginBottom: 6 },
  pageHeroSubtitle: { color: colors.textMuted, fontSize: 13, lineHeight: 18 },

  // Map
  mapCard: {
    backgroundColor: "#EAF4FF",
    borderRadius: 14,
    padding: 14,
    borderWidth: 1,
    borderColor: "#C9E3FF",
    flexDirection: "row",
    gap: 10,
    alignItems: "center",
  },
  mapIcon: { fontSize: 24 },
  mapTitle: { color: colors.text, fontWeight: "900", marginBottom: 3 },
  mapText: { color: colors.textMuted, fontSize: 13, lineHeight: 17 },
  mapTextSoft: { color: colors.textMuted, fontSize: 12, marginTop: 6, fontWeight: "700" },
  mapExplorerChipRow: {
    paddingTop: 2,
    paddingBottom: 2,
  },
  mapExplorerChip: {
    flexDirection: "row",
    alignItems: "center",
    paddingHorizontal: 14,
    paddingVertical: 10,
    borderRadius: 999,
    backgroundColor: "#FFFFFF",
    borderWidth: 1,
    borderColor: "#E2E7F2",
    marginRight: 10,
  },
  mapExplorerChipActive: {
    backgroundColor: "#1F2A44",
    borderColor: "#1F2A44",
  },
  mapExplorerChipText: {
    fontSize: 13,
    fontWeight: "800",
    color: "#1F2A44",
    marginLeft: 6,
  },
  mapExplorerChipTextActive: {
    color: "#FFFFFF",
  },
  mapRealWrap: {
    height: 470,
    borderRadius: 26,
    borderWidth: 1,
    borderColor: "#D9E0ED",
    overflow: "hidden",
    backgroundColor: "#16263C",
    shadowColor: "#0E182B",
    shadowOffset: { width: 0, height: 10 },
    shadowOpacity: 0.12,
    shadowRadius: 20,
    elevation: 6,
  },
  mapReal: { ...StyleSheet.absoluteFillObject },
  mapStoreMarker: {
    width: 42,
    height: 42,
    borderRadius: 21,
    backgroundColor: "#FFFFFF",
    borderWidth: 2,
    borderColor: "rgba(255,255,255,0.92)",
    alignItems: "center",
    justifyContent: "center",
    shadowColor: "#0F172A",
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.18,
    shadowRadius: 10,
    elevation: 5,
  },
  mapStoreMarkerImage: {
    width: 32,
    height: 32,
    borderRadius: 16,
  },
  mapStoreMarkerText: {
    fontSize: 14,
    fontWeight: "900",
    color: "#1F2A44",
  },
  mapFloatingHandle: {
    position: "absolute",
    top: 10,
    alignSelf: "center",
    width: 64,
    height: 5,
    borderRadius: 999,
    backgroundColor: "rgba(255,255,255,0.55)",
  },
  mapFeaturedCard: {
    position: "absolute",
    left: 14,
    right: 14,
    bottom: 14,
    borderRadius: 24,
    overflow: "hidden",
    backgroundColor: "#FFFFFF",
    shadowColor: "#091322",
    shadowOffset: { width: 0, height: 12 },
    shadowOpacity: 0.18,
    shadowRadius: 18,
    elevation: 8,
  },
  mapFeaturedBanner: {
    height: 108,
    justifyContent: "flex-end",
  },
  mapFeaturedBannerImage: {
    resizeMode: "cover",
  },
  mapFeaturedBannerOverlay: {
    ...StyleSheet.absoluteFillObject,
    backgroundColor: "rgba(15,23,42,0.18)",
  },
  mapFeaturedContent: {
    paddingHorizontal: 18,
    paddingTop: 16,
    paddingBottom: 18,
  },
  mapFeaturedLogoWrap: {
    position: "absolute",
    left: 18,
    top: -28,
    width: 62,
    height: 62,
    borderRadius: 18,
    backgroundColor: "#FFFFFF",
    borderWidth: 1,
    borderColor: "#E5EAF3",
    alignItems: "center",
    justifyContent: "center",
    shadowColor: "#0F172A",
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.08,
    shadowRadius: 12,
    elevation: 3,
  },
  mapFeaturedLogo: {
    width: 48,
    height: 48,
    borderRadius: 14,
  },
  mapFeaturedLogoText: {
    fontSize: 18,
    fontWeight: "900",
    color: "#1F2A44",
  },
  mapFeaturedName: {
    marginTop: 2,
    paddingLeft: 78,
    fontSize: 18,
    fontWeight: "900",
    color: "#111827",
  },
  mapFeaturedMetaRow: {
    flexDirection: "row",
    alignItems: "center",
    marginTop: 8,
  },
  mapFeaturedMeta: {
    flex: 1,
    marginLeft: 6,
    fontSize: 13,
    color: "#1F2A44",
  },
  mapFeaturedDistance: {
    fontSize: 13,
    fontWeight: "800",
    color: "#1F2A44",
  },
  mapFeaturedRating: {
    marginTop: 8,
    fontSize: 13,
    fontWeight: "700",
    color: "#1F2A44",
  },
  mapFeaturedStatusRow: {
    flexDirection: "row",
    alignItems: "center",
    marginTop: 8,
  },
  mapFeaturedStatusOpen: {
    fontSize: 13,
    fontWeight: "900",
    color: "#16A34A",
    marginRight: 6,
  },
  mapFeaturedStatusHours: {
    fontSize: 13,
    color: "#1F2A44",
  },
  mapFeaturedActions: {
    flexDirection: "row",
    gap: 10,
    marginTop: 14,
  },
  mapFeaturedSecondaryCta: {
    flex: 1,
    height: 46,
    borderRadius: 23,
    borderWidth: 1,
    borderColor: "#1F2A44",
    alignItems: "center",
    justifyContent: "center",
  },
  mapFeaturedSecondaryCtaText: {
    fontSize: 14,
    fontWeight: "800",
    color: "#1F2A44",
  },
  mapFeaturedPrimaryCta: {
    flex: 1,
    height: 46,
    borderRadius: 23,
    backgroundColor: "#162544",
    alignItems: "center",
    justifyContent: "center",
  },
  mapFeaturedPrimaryCtaText: {
    fontSize: 14,
    fontWeight: "800",
    color: "#FFFFFF",
  },
  mapCanvas: {
    height: 200,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: colors.border,
    backgroundColor: "#EEF2F5",
    alignItems: "center",
    justifyContent: "center",
    overflow: "hidden",
  },
  mapGridLineHorizontal: {
    position: "absolute",
    left: 0,
    right: 0,
    top: "50%",
    height: 1,
    backgroundColor: "rgba(0,0,0,0.08)",
  },
  mapGridLineVertical: {
    position: "absolute",
    top: 0,
    bottom: 0,
    left: "50%",
    width: 1,
    backgroundColor: "rgba(0,0,0,0.08)",
  },
  mapMarkerPulse: {
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: "rgba(20,96,165,0.15)",
    position: "absolute",
  },
  mapMarkerCenter: {
    width: 14,
    height: 14,
    borderRadius: 7,
    backgroundColor: colors.primary,
    position: "absolute",
  },
  mapCanvasText: { color: colors.textMuted, fontSize: 13, marginTop: 60 },

  // Filters
  filterRow: { gap: 0 },
  filterPanel: {
    backgroundColor: colors.surface,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: colors.border,
    padding: 14,
    gap: 10,
  },
  filterLabel: { color: colors.text, fontWeight: "700", fontSize: 13 },
  filterInput: {
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: 10,
    paddingHorizontal: 12,
    paddingVertical: 9,
    color: colors.text,
    fontSize: 14,
    backgroundColor: colors.bg,
  },
  filterInputWrap: {
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: 12,
    paddingHorizontal: 10,
    paddingVertical: 2,
    backgroundColor: colors.bg,
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
  },
  filterInputIcon: { fontSize: 14 },
  filterInputModern: {
    flex: 1,
    color: colors.text,
    fontSize: 14,
    paddingVertical: 9,
  },
  filterQuickActionsRow: {
    flexDirection: "row",
    gap: 8,
    marginTop: 2,
  },
  filterQuickBtnMuted: {
    flex: 1,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: 10,
    paddingVertical: 9,
    alignItems: "center",
    backgroundColor: colors.surface,
  },
  filterQuickBtnMutedText: { color: colors.textMuted, fontSize: 12, fontWeight: "800" },
  filterQuickBtnPrimary: {
    flex: 1,
    borderRadius: 10,
    paddingVertical: 9,
    alignItems: "center",
    backgroundColor: colors.headerTop,
  },
  filterQuickBtnPrimaryText: { color: colors.textOnDark, fontSize: 12, fontWeight: "800" },
  filterChipRow: { gap: 8, paddingVertical: 2 },
  filterPill: {
    paddingHorizontal: 14,
    paddingVertical: 8,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: colors.border,
    backgroundColor: colors.surface,
  },
  filterPillActive: { backgroundColor: colors.headerMiddle, borderColor: colors.headerMiddle },
  filterPillText: { color: colors.text, fontSize: 13, fontWeight: "600" },
  filterPillTextActive: { color: colors.textOnDark },

  // Store sort + sponsored
  storeSortRow: {
    flexDirection: "row",
    gap: 8,
    marginBottom: 8,
    flexWrap: "wrap",
  },
  storeSortHeader: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
  },
  storeSortHeaderTitle: { color: colors.text, fontSize: 14, fontWeight: "900" },
  storeSortHeaderMeta: { color: colors.textMuted, fontSize: 12, fontWeight: "700" },
  storeSortPill: {
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: colors.border,
    backgroundColor: colors.surface,
    paddingHorizontal: 12,
    paddingVertical: 8,
  },
  storeSortPillActive: {
    backgroundColor: colors.headerTop,
    borderColor: colors.headerTop,
  },
  storeSortText: {
    color: colors.text,
    fontSize: 12,
    fontWeight: "700",
  },
  storeSortDot: {
    width: 7,
    height: 7,
    borderRadius: 999,
    backgroundColor: "#C9D2DA",
  },
  storeSortDotActive: {
    backgroundColor: "rgba(255,255,255,0.9)",
  },
  storeSortTextActive: { color: colors.textOnDark },
  storeListHeader: {
    marginTop: 2,
    marginBottom: 2,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
  },
  storeListHeaderTitle: { color: colors.text, fontSize: 14, fontWeight: "900" },
  storeListHeaderMeta: { color: colors.textMuted, fontSize: 12, fontWeight: "700" },
  sponsoredHint: {
    color: colors.textMuted,
    fontSize: 12,
    fontWeight: "700",
  },
  sponsoredRow: { gap: 10, paddingBottom: 2 },
  sponsoredCard: {
    width: 220,
    borderRadius: 14,
    overflow: "hidden",
    backgroundColor: colors.surface,
    borderWidth: 1,
    borderColor: colors.border,
  },
  sponsoredBanner: { height: 82, justifyContent: "flex-start" },
  sponsoredBannerImg: { borderTopLeftRadius: 14, borderTopRightRadius: 14 },
  sponsoredOverlay: {
    ...StyleSheet.absoluteFillObject,
    backgroundColor: "rgba(0,0,0,0.22)",
  },
  sponsoredBadge: {
    color: colors.textOnDark,
    backgroundColor: "rgba(0,0,0,0.55)",
    fontSize: 11,
    fontWeight: "800",
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 4,
    alignSelf: "flex-start",
    marginTop: 8,
    marginLeft: 8,
    overflow: "hidden",
  },
  sponsoredBody: { paddingHorizontal: 10, paddingVertical: 10 },
  sponsoredName: { color: colors.text, fontWeight: "800", fontSize: 14 },
  sponsoredMeta: { color: colors.textMuted, fontSize: 12, marginTop: 2 },
  sponsoredRating: { color: colors.primary, fontSize: 12, fontWeight: "700", marginTop: 6 },

  // Skeleton loading
  skeletonList: { gap: 12, marginBottom: 6 },
  shopSkeletonCard: {
    borderRadius: 16,
    borderWidth: 1,
    borderColor: colors.border,
    overflow: "hidden",
    backgroundColor: colors.surface,
  },
  shopSkeletonBanner: { height: 110, backgroundColor: "#E9EDF1" },
  shopSkeletonBody: { flexDirection: "row", gap: 12, padding: 14, alignItems: "center" },
  shopSkeletonLogo: {
    width: 50,
    height: 50,
    borderRadius: 25,
    backgroundColor: "#E2E8EE",
  },
  shopSkeletonLine: {
    height: 10,
    borderRadius: 999,
    backgroundColor: "#E2E8EE",
  },

  // Shop card (legacy kept for Fournisseurs)
  shopCard: {
    backgroundColor: colors.surface,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: colors.border,
    padding: 14,
    gap: 10,
  },
  shopCardHeader: { flexDirection: "row", alignItems: "center", gap: 12 },
  shopAvatar: {
    width: 46,
    height: 46,
    borderRadius: 23,
    backgroundColor: colors.headerMiddle,
    alignItems: "center",
    justifyContent: "center",
  },
  shopAvatarText: { color: colors.textOnDark, fontSize: 18, fontWeight: "800" },
  shopName: { color: colors.text, fontWeight: "800", fontSize: 15 },
  shopMeta: { color: colors.textMuted, fontSize: 13, marginTop: 2 },
  shopDistance: { color: colors.primary, fontSize: 13, fontWeight: "700" },
  shopCardFooter: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
  shopRating: { color: colors.primary, fontWeight: "700", fontSize: 13 },
  shopProducts: { color: colors.textMuted, fontSize: 13 },

  // Professional shop card
  shopCardPro: {
    backgroundColor: colors.surface,
    borderRadius: 16,
    overflow: "hidden",
    borderWidth: 1,
    borderColor: colors.border,
    shadowColor: "#000",
    shadowOffset: { width: 0, height: 3 },
    shadowOpacity: 0.10,
    shadowRadius: 8,
    elevation: 4,
  },
  shopBanner: {
    height: 120,
    backgroundColor: colors.headerMiddle,
    justifyContent: "flex-end",
    position: "relative",
  },
  shopBannerImgStyle: { borderTopLeftRadius: 16, borderTopRightRadius: 16 },
  shopBannerOverlay: {
    position: "absolute",
    top: 0,
    left: 0,
    right: 0,
    bottom: 0,
    backgroundColor: "rgba(0,0,0,0.25)",
    borderTopLeftRadius: 16,
    borderTopRightRadius: 16,
  },
  shopTopBadgesRow: {
    position: "absolute",
    left: 10,
    top: 10,
    flexDirection: "row",
    gap: 6,
    zIndex: 2,
  },
  shopTopBadge: {
    backgroundColor: "rgba(255,255,255,0.94)",
    color: colors.headerTop,
    fontSize: 11,
    fontWeight: "800",
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: 999,
    overflow: "hidden",
  },
  shopTopBadgeAlt: {
    backgroundColor: "rgba(244,68,44,0.92)",
    color: colors.textOnDark,
    fontSize: 11,
    fontWeight: "800",
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: 999,
    overflow: "hidden",
  },
  shopDistanceBadge: {
    position: "absolute",
    top: 8,
    right: 8,
    backgroundColor: "rgba(0,0,0,0.55)",
    borderRadius: 20,
    paddingHorizontal: 8,
    paddingVertical: 3,
  },
  shopDistanceBadgeText: { color: "#fff", fontSize: 11, fontWeight: "700" },
  shopProBody: {
    flexDirection: "row",
    alignItems: "flex-start",
    paddingHorizontal: 14,
    paddingTop: 0,
    marginTop: -26,
    gap: 12,
  },
  shopLogoWrap: {
    width: 56,
    height: 56,
    borderRadius: 28,
    borderWidth: 4,
    borderColor: colors.surface,
    overflow: "hidden",
    backgroundColor: colors.border,
    shadowColor: "#000",
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.20,
    shadowRadius: 6,
    elevation: 5,
    flexShrink: 0,
  },
  shopLogoImg: { width: "100%", height: "100%" },
  shopLogoPlaceholder: {
    flex: 1,
    backgroundColor: colors.headerMiddle,
    alignItems: "center",
    justifyContent: "center",
  },
  shopLogoPlaceholderText: { color: colors.textOnDark, fontSize: 20, fontWeight: "800" },
  shopProInfo: { flex: 1, paddingTop: 8 },
  shopNameRow: { flexDirection: "row", alignItems: "center", gap: 6, marginBottom: 2 },
  shopNamePro: { color: colors.text, fontWeight: "800", fontSize: 15, flex: 1 },
  shopMetaPro: { color: colors.textMuted, fontSize: 12, marginBottom: 6 },
  shopStatsRow: { flexDirection: "row", alignItems: "center", gap: 10, flexWrap: "wrap" },
  shopDistanceInline: { color: colors.headerTop, fontSize: 12, fontWeight: "800" },
  shopRatingPro: { color: colors.primary, fontWeight: "700", fontSize: 12 },
  shopProductsPro: { color: colors.textMuted, fontSize: 12 },
  shopFollowersPro: { color: colors.textMuted, fontSize: 12 },
  shopTrustRow: { flexDirection: "row", alignItems: "center", gap: 6, flexWrap: "wrap", marginTop: 8 },
  shopTrustPill: {
    color: colors.headerTop,
    backgroundColor: "#F1F5F8",
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 4,
    fontSize: 11,
    fontWeight: "600",
  },
  shopProCtaRow: {
    marginTop: 12,
    marginBottom: 14,
    marginHorizontal: 14,
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
  },
  shopPromoWrap: {
    flex: 1,
    backgroundColor: "#F8F3EE",
    borderRadius: 10,
    borderWidth: 1,
    borderColor: "#F0DDCF",
    paddingHorizontal: 10,
    paddingVertical: 10,
  },
  shopPromoText: { color: "#7A4B2E", fontSize: 12, fontWeight: "700" },
  shopProCta: {
    backgroundColor: colors.primary,
    borderRadius: 10,
    paddingVertical: 10,
    paddingHorizontal: 14,
    alignItems: "center",
    justifyContent: "center",
    shadowColor: colors.primary,
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.15,
    shadowRadius: 4,
    elevation: 3,
  },
  shopProCtaText: { color: colors.textOnDark, fontWeight: "700", fontSize: 13, letterSpacing: 0.2 },
  shopSlidesRowContent: { gap: 8, paddingVertical: 4 },

  // Magasin status
  magasinErrorText: { color: colors.primary, fontSize: 14, textAlign: "center", paddingVertical: 12 },
  magasinEmptyText: { color: colors.textMuted, fontSize: 14, textAlign: "center", paddingVertical: 16 },

  // Notifications
  notificationsHero: {
    borderRadius: 16,
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.16)",
    paddingHorizontal: 14,
    paddingVertical: 13,
    marginBottom: 12,
  },
  notificationsHeroTop: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    marginBottom: 6,
  },
  notificationsHeroEyebrow: {
    color: "rgba(255,255,255,0.74)",
    fontSize: 10,
    fontWeight: "800",
    letterSpacing: 0.6,
    textTransform: "uppercase",
  },
  notificationsHeroUnreadPill: {
    borderRadius: 999,
    backgroundColor: "rgba(255,255,255,0.16)",
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.26)",
    paddingHorizontal: 10,
    paddingVertical: 4,
  },
  notificationsHeroUnreadText: { color: "#fff", fontSize: 11, fontWeight: "800" },
  notificationsHeroTitle: { color: "#fff", fontSize: 21, fontWeight: "900" },
  notificationsHeroSubtitle: {
    color: "rgba(255,255,255,0.82)",
    fontSize: 13,
    lineHeight: 18,
    marginTop: 4,
  },
  notificationsFilterRow: {
    flexDirection: "row",
    gap: 8,
    marginBottom: 10,
    alignItems: "center",
  },
  notificationsTopTab: {
    flex: 1,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: "#d6e3ee",
    backgroundColor: "#f8fbff",
    paddingVertical: 10,
    paddingHorizontal: 10,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 8,
  },
  notificationsTopTabActive: {
    backgroundColor: "#12384f",
    borderColor: "#12384f",
  },
  notificationsTopTabText: {
    color: "#41576b",
    fontSize: 13,
    fontWeight: "800",
  },
  notificationsTopTabTextActive: {
    color: "#fff",
  },
  notificationsTopTabBadge: {
    minWidth: 18,
    height: 18,
    borderRadius: 9,
    overflow: "hidden",
    textAlign: "center",
    textAlignVertical: "center",
    backgroundColor: "#f04f3c",
    color: "#fff",
    fontSize: 10,
    fontWeight: "900",
    paddingHorizontal: 4,
    includeFontPadding: false,
    lineHeight: 18,
  },
  notificationsFilterPill: {
    borderRadius: 999,
    borderWidth: 1,
    borderColor: "#dce8f2",
    backgroundColor: "#f7fbff",
    paddingHorizontal: 12,
    paddingVertical: 8,
  },
  notificationsFilterPillActive: {
    backgroundColor: "#12384f",
    borderColor: "#12384f",
  },
  notificationsFilterText: { color: "#445b70", fontSize: 12, fontWeight: "700" },
  notificationsFilterTextActive: { color: "#fff" },
  notificationsActionPill: {
    marginLeft: "auto",
    borderRadius: 999,
    paddingHorizontal: 12,
    paddingVertical: 7,
    backgroundColor: "#e8f1f9",
    borderWidth: 1,
    borderColor: "#cfe0ee",
  },
  notificationsActionPillText: {
    color: "#2d4a61",
    fontSize: 11,
    fontWeight: "800",
  },
  notificationCardEmpty: {
    borderRadius: 14,
    borderWidth: 1,
    borderColor: "#e3ecf4",
    backgroundColor: "#fff",
    padding: 18,
    alignItems: "center",
    gap: 4,
  },
  notificationCardEmptyTitle: { color: "#22374a", fontSize: 15, fontWeight: "800" },
  notificationCardEmptySubtitle: { color: "#6f8396", fontSize: 12 },
  notificationCardPro: {
    borderRadius: 14,
    borderWidth: 1,
    borderColor: "#e6edf4",
    backgroundColor: "#fff",
    paddingHorizontal: 12,
    paddingVertical: 12,
    marginBottom: 9,
    flexDirection: "row",
    alignItems: "center",
    shadowColor: "#0b1a26",
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.05,
    shadowRadius: 8,
    elevation: 1,
  },
  notificationCardIconCircle: {
    width: 44,
    height: 44,
    borderRadius: 22,
    alignItems: "center",
    justifyContent: "center",
  },
  notificationCardContent: {
    flex: 1,
    marginLeft: 10,
    marginRight: 8,
  },
  notificationCardTitle: { color: "#1b2f41", fontSize: 14, fontWeight: "800" },
  notificationCardSubtitle: {
    color: "#5f7386",
    fontSize: 12,
    lineHeight: 17,
    marginTop: 2,
  },
  notificationCardTime: {
    color: "#7a8ea2",
    fontSize: 11,
    fontWeight: "700",
    marginTop: 4,
  },
  notificationCardRight: {
    alignItems: "center",
    justifyContent: "center",
    gap: 8,
  },
  notificationDeleteBtn: {
    width: 26,
    height: 26,
    borderRadius: 13,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(192,57,43,0.08)",
  },
  notificationUnreadDot: {
    width: 9,
    height: 9,
    borderRadius: 5,
    backgroundColor: "#f24f3d",
  },

  // FAQ
  faqCard: {
    backgroundColor: colors.surface,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: colors.border,
    padding: 14,
  },
  faqHeaderRow: { flexDirection: "row", alignItems: "center", gap: 10 },
  faqQuestion: { flex: 1, color: colors.text, fontWeight: "700", fontSize: 14 },
  faqChevron: { color: colors.textMuted, fontSize: 12 },
  faqAnswer: { color: colors.textMuted, fontSize: 14, lineHeight: 20, marginTop: 10 },

  // Support
  supportCard: {
    backgroundColor: colors.surface,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: colors.border,
    padding: 14,
    flexDirection: "row",
    alignItems: "center",
    gap: 12,
  },
  supportIcon: { fontSize: 26 },
  supportTitle: { color: colors.text, fontWeight: "800", fontSize: 15, marginBottom: 3 },
  supportBody: { color: colors.textMuted, fontSize: 13 },
});
