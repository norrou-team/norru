import React, { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
  ActivityIndicator,
  Animated,
  AppState,
  Image,
  NativeScrollEvent,
  NativeSyntheticEvent,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
  type StyleProp,
  type ViewStyle,
  useWindowDimensions,
} from "react-native";
import { LinearGradient } from "expo-linear-gradient";
import AsyncStorage from "@react-native-async-storage/async-storage";
import * as ImagePicker from "expo-image-picker";
import * as Location from "expo-location";
import { useSafeAreaInsets } from "react-native-safe-area-context";

import { endpoints } from "../../api/endpoints";
import { apiGetJson, apiPostJson, apiPostMultipart } from "../../api/http";
import { DISPLAY_CURRENCY_OPTIONS, useCurrency } from "../../context/CurrencyContext";
import { useFavorites } from "../../context/FavoritesContext";
import { useI18n } from "../../context/I18nContext";
import { useAuth } from "../../auth/AuthContext";
import type { ThemeMode } from "../../context/ThemeContext";
import type { BoutiqueRef } from "../../screens/BoutiqueScreen";
import type { Product } from "../../types/Product";
import type { SmartHomeResponse } from "../../modules/home/types";
import { resolvePublicMediaUrl } from "../../config/api";

const HOME_FEED_CACHE_VERSION = 1;
const HOME_FEED_FRESH_TTL_MS = 5 * 60 * 1000;
const HOME_FEED_MAX_STALE_MS = 24 * 60 * 60 * 1000;
const HERO_CAMPAIGN_END_MS = Date.now() + (2 * 86400 + 14 * 3600 + 28 * 60 + 45) * 1000;
const FLASH_DEAL_END_TIMES = [5325, 13512, 11553, 18665].map((s) => Date.now() + s * 1000);

type CachedHomeFeed = {
  version: number;
  savedAt: number;
  locationKey: string;
  data: SmartHomeResponse;
};

const homeFeedMemoryCache = new Map<string, CachedHomeFeed>();

function isUsableHomeFeedCache(value: unknown): value is CachedHomeFeed {
  if (!value || typeof value !== "object") return false;
  const cached = value as Partial<CachedHomeFeed>;
  return cached.version === HOME_FEED_CACHE_VERSION
    && typeof cached.savedAt === "number"
    && Date.now() - cached.savedAt <= HOME_FEED_MAX_STALE_MS
    && Boolean(cached.data?.success);
}

type HomeProductCard = Product & {
  brand: string;
  image: string;
  discountLabel: string;
  categoryKey: string;
  soldLabel: string;
};

const DESKTOP_BREAKPOINT = 900;
const TABLET_BREAKPOINT = 680;
const DESKTOP_SIDEBAR_WIDTH = 214;
const DESKTOP_PAGE_GUTTER = 18;

type ProductBadge = {
  label: string;
  icon: keyof typeof Ionicons.glyphMap;
  tone: "pink" | "gold" | "green" | "blue" | "orange";
};

type SmartSearchResponse = {
  success: boolean;
  suggestions?: string[];
  products?: Product[];
  intent?: {
    tokens?: string[];
    groups?: string[][];
    maxPrice?: number | null;
  };
};


function toHomeProduct(product: Product): HomeProductCard {
  const discount = Number(product.discountPercent ?? 0);
  const category = product.category?.trim() || "Produits";
  return {
    ...product,
    brand: product.boutiqueName?.trim() || "NOURU",
    image: product.images?.[0] || product.image || "",
    discountLabel: discount > 0 ? `-${Math.round(discount)}%` : product.specialOffer ? "OFFRE" : "NOUVEAU",
    categoryKey: category.toLocaleLowerCase("fr"),
    soldLabel: product.ratingCount > 0 ? `${product.ratingCount} avis` : `${Math.max(0, product.stock ?? 0)} en stock`,
  };
}

type WebSafeCardProps = {
  children: React.ReactNode;
  onPress: () => void;
  style: StyleProp<ViewStyle>;
};

function WebSafeCard({ children, onPress, style }: WebSafeCardProps) {
  if (Platform.OS === "web") {
    const webProps = {
      onClick: onPress,
      onKeyDown: (event: any) => {
        if (event.key === "Enter" || event.key === " ") {
          event.preventDefault?.();
          onPress();
        }
      },
    } as any;

    return (
      <View {...webProps} style={style}>
        {children}
      </View>
    );
  }

  return (
    <Pressable accessibilityRole="button" style={style} onPress={onPress}>
      {children}
    </Pressable>
  );
}

type ShortcutItem = {
  key: string;
  title: string;
  subtitle: string;
  icon: keyof typeof Ionicons.glyphMap;
  accentColor: string;
  pillLabel?: string;
  onPress?: () => void;
};

type BrandSpotlight = {
  key: string;
  name: string;
  subtitle: string;
  accent: [string, string];
};

type CategoryTab = {
  key: string;
  label: string;
  icon: keyof typeof Ionicons.glyphMap;
};

type LiveSession = {
  key: string;
  boutiqueId?: number;
  name: string;
  subtitle: string;
  viewers: string;
  image: string;
};

type Props = {
  themeMode: ThemeMode;
  search: string;
  languageLabel: string;
  notificationCount: number;
  cartCount: number;
  onSearchChange: (value: string) => void;
  onSubmitSearch?: (query: string) => void;
  onOpenLanguage: () => void;
  onToggleTheme: () => void;
  onOpenNotifications: () => void;
  onOpenCart?: () => void;
  onOpenStores: () => void;
  onOpenFavorites?: () => void;
  onOpenSuppliers: () => void;
  onOpenConversations?: () => void;
  onOpenLive?: () => void;
  onAddToCart: () => void;
  onOpenProduct?: (product: Product) => void;
  onOpenBoutique?: (boutique: BoutiqueRef) => void;
};

const HERO_SLIDES = [
  {
    key: "mega-deals",
    eyebrow: "OFFRE SPÉCIALE",
    title: "Mega Deals",
    accentTitle: "Jusqu'à 70% de réduction !",
    subtitle: "Des milliers de produits aux meilleurs prix",
    cta: "Acheter maintenant",
    image:
      "https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=1200&q=80",
  },
  {
    key: "fashion-trends",
    eyebrow: "MODE & STYLE",
    title: "Fashion",
    accentTitle: "Trends 2025",
    subtitle: "Les meilleures marques au meilleur prix",
    cta: "Découvrir",
    image:
      "https://images.unsplash.com/photo-1558618666-fcd25c85cd64?auto=format&fit=crop&w=1200&q=80",
  },
  {
    key: "tech-deals",
    eyebrow: "HIGH TECH",
    title: "Tech",
    accentTitle: "Galaxy",
    subtitle: "Smartphones, tablettes et accessoires premium",
    cta: "Explorer",
    image:
      "https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?auto=format&fit=crop&w=1200&q=80",
  },
  {
    key: "beauty-deals",
    eyebrow: "BEAUTÉ & SOINS",
    title: "Beauty",
    accentTitle: "Premium",
    subtitle: "Cosmétiques et soins de qualité professionnelle",
    cta: "Voir maintenant",
    image:
      "https://images.unsplash.com/photo-1596462502278-27bfdc403348?auto=format&fit=crop&w=1200&q=80",
  },
  {
    key: "exclusive-deals",
    eyebrow: "FLASH OFFER",
    title: "Flash",
    accentTitle: "DEALS",
    subtitle: "Offres exclusives en quantité limitée",
    cta: "Voir les deals",
    image:
      "https://images.unsplash.com/photo-1607082348824-0a96f2a4b9da?auto=format&fit=crop&w=1200&q=80",
  },
] as const;

const FLASH_DEALS: HomeProductCard[] = [
  {
    id: "flash-ring",
    brand: "GOLD & CO",
    title: "Bague en Or Élégante",
    price: "0,01 USD",
    oldPrice: "0,02 USD",
    rating: 4.8,
    ratingCount: 124,
    category: "Bijoux",
    categoryKey: "bijoux",
    boutiqueName: "Gold & Co",
    description: "Bague élégante en or avec design moderne.",
    images: [
      "https://images.unsplash.com/photo-1605100804763-247f67b3557e?auto=format&fit=crop&w=700&q=80",
    ],
    image: "https://images.unsplash.com/photo-1605100804763-247f67b3557e?auto=format&fit=crop&w=700&q=80",
    discountLabel: "-60%",
    soldLabel: "3 285 ventes",
  },
  {
    id: "flash-tshirt",
    brand: "FASHION PRO",
    title: "T-shirt Blanc Premium",
    price: "0,00 USD",
    oldPrice: "0,01 USD",
    rating: 4.6,
    ratingCount: 89,
    category: "Mode",
    categoryKey: "mode",
    boutiqueName: "Style Shop",
    description: "T-shirt blanc premium de haute qualité.",
    images: [
      "https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=700&q=80",
    ],
    image: "https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=700&q=80",
    discountLabel: "-33%",
    soldLabel: "2 150 ventes",
  },
  {
    id: "flash-smartphone",
    brand: "TECHNO",
    title: "Smartphone Pro Max",
    price: "799,99 USD",
    oldPrice: "999,99 USD",
    rating: 4.9,
    ratingCount: 312,
    category: "Téléphones",
    categoryKey: "telephones",
    boutiqueName: "Tech World",
    description: "Smartphone haut de gamme avec caméra 108MP.",
    images: [
      "https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?auto=format&fit=crop&w=700&q=80",
    ],
    image: "https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?auto=format&fit=crop&w=700&q=80",
    discountLabel: "-20%",
    soldLabel: "1 870 ventes",
  },
  {
    id: "flash-headphones",
    brand: "AUDIO PLUS",
    title: "Casque Sans Fil Premium",
    price: "59,99 USD",
    oldPrice: "69,99 USD",
    rating: 4.7,
    ratingCount: 67,
    category: "Électronique",
    categoryKey: "electronique",
    boutiqueName: "Audio Store",
    description: "Casque bluetooth avec réduction de bruit active.",
    images: [
      "https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=700&q=80",
    ],
    image: "https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=700&q=80",
    discountLabel: "-15%",
    soldLabel: "980 ventes",
  },
] as const;


const TREND_CATEGORY_TABS: CategoryTab[] = [
  { key: "all", label: "Tout", icon: "apps-outline" },
  { key: "mode", label: "Mode", icon: "shirt-outline" },
  { key: "electronique", label: "Électronique", icon: "hardware-chip-outline" },
  { key: "telephones", label: "Téléphones", icon: "phone-portrait-outline" },
  { key: "informatique", label: "Informatique", icon: "laptop-outline" },
  { key: "maison", label: "Maison", icon: "home-outline" },
  { key: "beaute", label: "Beauté", icon: "sparkles-outline" },
  { key: "sport", label: "Sport", icon: "football-outline" },
  { key: "automobile", label: "Automobile", icon: "car-outline" },
  { key: "bebe", label: "Bébé", icon: "happy-outline" },
  { key: "bijoux", label: "Bijoux", icon: "diamond-outline" },
  { key: "alimentation", label: "Alimentation", icon: "restaurant-outline" },
  { key: "more", label: "Plus", icon: "ellipsis-horizontal-outline" },
];

const TREND_CATEGORY_KEYWORDS: Record<string, string[]> = {
  mode: ["mode", "fashion", "clothing", "vêtement", "chaussure", "sac"],
  electronique: ["électronique", "electronique", "electronic", "gadget", "audio", "tv"],
  telephones: ["téléphone", "telephone", "smartphone", "mobile", "iphone", "android"],
  informatique: ["informatique", "ordinateur", "laptop", "computer", "pc", "tablet"],
  maison: ["maison", "home", "cuisine", "décoration", "decoration", "meuble"],
  beaute: ["beauté", "beaute", "beauty", "cosmétique", "cosmetic", "parfum", "nail"],
  sport: ["sport", "fitness", "football", "running", "gym"],
  automobile: ["auto", "automobile", "voiture", "car", "moto", "vehicle"],
  bebe: ["bébé", "bebe", "baby", "enfant", "child", "jouet"],
  bijoux: ["bijou", "jewel", "montre", "watch", "or", "gold"],
  alimentation: ["aliment", "food", "épicerie", "grocery", "boisson", "drink"],
};

function productMatchesTrendCategory(product: HomeProductCard, categoryKey: string) {
  const keywords = TREND_CATEGORY_KEYWORDS[categoryKey];
  if (!keywords) return true;
  const haystack = [product.category, product.title, product.brand, product.boutiqueName]
    .filter(Boolean)
    .join(" ")
    .toLocaleLowerCase("fr");
  return keywords.some((keyword) => haystack.includes(keyword));
}

function getProductBadge(product: Product, context: "flash" | "trend"): ProductBadge | null {
  const discount = Number(product.discountPercent ?? 0);
  const stock = Number(product.stock ?? 0);
  const ratingCount = Number(product.ratingCount ?? 0);
  const hasActiveOffer = Boolean(product.offerEnd && new Date(product.offerEnd).getTime() > Date.now());

  if (context === "flash" || hasActiveOffer) return { label: "Flash Deal", icon: "flash", tone: "pink" };
  if (product.specialOffer || discount >= 25) return { label: "Choix NOURU", icon: "diamond", tone: "gold" };
  if (ratingCount >= 1000 || Number(product.conversionRate ?? 0) >= 8) return { label: "Bestseller", icon: "star", tone: "orange" };
  if (stock > 0 && stock <= 5) return { label: "Stock faible", icon: "warning", tone: "orange" };
  if (product.deliveryAvailable) return { label: "Livraison express", icon: "car", tone: "blue" };
  return null;
}

const BRAND_SPOTLIGHTS: BrandSpotlight[] = [
  { key: "apple", name: "Apple", subtitle: "iPhone & MacBook", accent: ["#1C1C1E", "#2D2D2F"] },
  { key: "samsung", name: "Samsung", subtitle: "Galaxy Series", accent: ["#0B2875", "#1428A0"] },
  { key: "xiaomi", name: "Xiaomi", subtitle: "Produits innovants", accent: ["#FF6900", "#FF8C00"] },
  { key: "tecno", name: "TECNO", subtitle: "Téléphones premium", accent: ["#1A1A2E", "#16213E"] },
  { key: "lenovo", name: "Lenovo", subtitle: "PC & Tablettes", accent: ["#E2002B", "#CC0025"] },
  { key: "nike", name: "Nike", subtitle: "Sport & Style", accent: ["#111111", "#333333"] },
  { key: "adidas", name: "adidas", subtitle: "Originals", accent: ["#000000", "#222222"] },
  { key: "hp", name: "HP", subtitle: "PC & Imprimantes", accent: ["#0096D6", "#0077BB"] },
];


const LIVE_SESSIONS: LiveSession[] = [
  {
    key: "live-fashion",
    name: "Fashion Trends",
    subtitle: "par Emma",
    viewers: "1.2K",
    image: "https://images.unsplash.com/photo-1529139574466-a303027c1d8b?auto=format&fit=crop&w=700&q=80",
  },
  {
    key: "live-perfumes",
    name: "Luxury Perfumes",
    subtitle: "par Beauty Pro",
    viewers: "856",
    image: "https://images.unsplash.com/photo-1541643600914-78b084683702?auto=format&fit=crop&w=700&q=80",
  },
  {
    key: "live-tech",
    name: "Tech & Gadgets",
    subtitle: "par Tech World",
    viewers: "2.3K",
    image: "https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=700&q=80",
  },
  {
    key: "live-jewelry",
    name: "Jewelry Collection",
    subtitle: "par Gold & Co",
    viewers: "1.1K",
    image: "https://images.unsplash.com/photo-1515562141207-7a88fb7ce338?auto=format&fit=crop&w=700&q=80",
  },
];

type StaticShop = { id: number; name: string; rating: number; reviewCount: string; products: number; city: string; logoUrl: string; verified: boolean };

const STATIC_BOUTIQUES: StaticShop[] = [
  { id: 1001, name: "Kimberley Store", rating: 4.8, reviewCount: "12.5K", products: 248, city: "Paris", logoUrl: "https://images.unsplash.com/photo-1494790108755-2616b612b77c?auto=format&fit=crop&w=200&q=80", verified: true },
  { id: 1002, name: "Boutique Essai", rating: 4.9, reviewCount: "8.2K", products: 312, city: "Lyon", logoUrl: "https://images.unsplash.com/photo-1531746020798-e6953c6e8e04?auto=format&fit=crop&w=200&q=80", verified: true },
  { id: 1003, name: "LK Mode", rating: 4.7, reviewCount: "5.1K", products: 185, city: "Kinshasa", logoUrl: "https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=200&q=80", verified: true },
  { id: 1004, name: "Cheemi Store", rating: 4.8, reviewCount: "7.3K", products: 421, city: "Abidjan", logoUrl: "https://images.unsplash.com/photo-1524504388940-b1c1722653e1?auto=format&fit=crop&w=200&q=80", verified: true },
];

type RecommendedCard = HomeProductCard & { badgeType: "choix" | "nouveau" | "bestseller" | "vente-rapide"; views: number; salesCount: number };

const RECOMMENDED_FOR_YOU: RecommendedCard[] = [
  {
    id: "rec-sneakers", brand: "NIKE", title: "Sneakers Premium",
    price: "49,99 USD", oldPrice: "74,99 USD", rating: 4.7, ratingCount: 23,
    category: "Mode", categoryKey: "mode", boutiqueName: "Sport Style",
    description: "Chaussures premium.",
    images: ["https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=700&q=80"],
    image: "https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=700&q=80",
    discountLabel: "-33%", soldLabel: "3 285 ventes", badgeType: "choix", views: 124, salesCount: 3285,
  },
  {
    id: "rec-smartwatch", brand: "SAMSUNG", title: "Smartwatch Series 9",
    price: "199,99 USD", oldPrice: "249,99 USD", rating: 4.9, ratingCount: 18,
    category: "Électronique", categoryKey: "electronique", boutiqueName: "Tech World",
    description: "Montre connectée.",
    images: ["https://images.unsplash.com/photo-1546868871-7041f2a55e12?auto=format&fit=crop&w=700&q=80"],
    image: "https://images.unsplash.com/photo-1546868871-7041f2a55e12?auto=format&fit=crop&w=700&q=80",
    discountLabel: "-20%", soldLabel: "1 870 ventes", badgeType: "nouveau", views: 312, salesCount: 1870,
  },
  {
    id: "rec-handbag", brand: "FASHION PRO", title: "Sac à main élégant",
    price: "59,99 USD", oldPrice: "69,99 USD", rating: 4.8, ratingCount: 15,
    category: "Mode", categoryKey: "mode", boutiqueName: "Style Shop",
    description: "Sac à main luxe.",
    images: ["https://images.unsplash.com/photo-1548036328-c9fa89d128fa?auto=format&fit=crop&w=700&q=80"],
    image: "https://images.unsplash.com/photo-1548036328-c9fa89d128fa?auto=format&fit=crop&w=700&q=80",
    discountLabel: "-15%", soldLabel: "980 ventes", badgeType: "bestseller", views: 67, salesCount: 980,
  },
  {
    id: "rec-camera", brand: "CANON", title: "Caméra 4K Pro",
    price: "449,99 USD", oldPrice: "599,99 USD", rating: 4.8, ratingCount: 32,
    category: "Électronique", categoryKey: "electronique", boutiqueName: "Photo Pro",
    description: "Caméra 4K pro.",
    images: ["https://images.unsplash.com/photo-1516035069371-29a1b244cc32?auto=format&fit=crop&w=700&q=80"],
    image: "https://images.unsplash.com/photo-1516035069371-29a1b244cc32?auto=format&fit=crop&w=700&q=80",
    discountLabel: "-25%", soldLabel: "1 230 ventes", badgeType: "vente-rapide", views: 81, salesCount: 1230,
  },
];

const TENDANCES_PRODUCTS: HomeProductCard[] = [
  {
    id: "trend-veste", brand: "FASHION PRO", title: "Veste en Cuir Premium",
    price: "89,99 USD", oldPrice: "", rating: 4.8, ratingCount: 42,
    category: "Mode", categoryKey: "mode", boutiqueName: "Style Shop",
    description: "Veste en cuir.",
    images: ["https://images.unsplash.com/photo-1551028719-00167b16eac5?auto=format&fit=crop&w=700&q=80"],
    image: "https://images.unsplash.com/photo-1551028719-00167b16eac5?auto=format&fit=crop&w=700&q=80",
    discountLabel: "NOUVEAU", soldLabel: "42 avis",
  },
  {
    id: "trend-robe", brand: "FASHION PRO", title: "Robe Élégante",
    price: "34,99 USD", oldPrice: "49,99 USD", rating: 4.7, ratingCount: 18,
    category: "Mode", categoryKey: "mode", boutiqueName: "Style Shop",
    description: "Robe élégante.",
    images: ["https://images.unsplash.com/photo-1515372039744-b8f02a3ae446?auto=format&fit=crop&w=700&q=80"],
    image: "https://images.unsplash.com/photo-1515372039744-b8f02a3ae446?auto=format&fit=crop&w=700&q=80",
    discountLabel: "-30%", soldLabel: "18 avis",
  },
  {
    id: "trend-sneakers-urban", brand: "NIKE", title: "Sneakers Urban",
    price: "54,99 USD", oldPrice: "", rating: 4.9, ratingCount: 56,
    category: "Mode", categoryKey: "mode", boutiqueName: "Sport Style",
    description: "Sneakers urban.",
    images: ["https://images.unsplash.com/photo-1600185365483-26d7a4cc7519?auto=format&fit=crop&w=700&q=80"],
    image: "https://images.unsplash.com/photo-1600185365483-26d7a4cc7519?auto=format&fit=crop&w=700&q=80",
    discountLabel: "BESTSELLER", soldLabel: "56 avis",
  },
  {
    id: "trend-montre", brand: "CLASSIQUE CO", title: "Montre Classique",
    price: "19,99 USD", oldPrice: "39,99 USD", rating: 4.6, ratingCount: 30,
    category: "Bijoux", categoryKey: "bijoux", boutiqueName: "Gold & Co",
    description: "Montre classique.",
    images: ["https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=700&q=80"],
    image: "https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=700&q=80",
    discountLabel: "-50%", soldLabel: "30 avis",
  },
];


export default function OngleHomeLanding({
  themeMode,
  search,
  languageLabel,
  notificationCount,
  cartCount,
  onSearchChange,
  onSubmitSearch,
  onOpenLanguage,
  onToggleTheme,
  onOpenNotifications,
  onOpenCart,
  onOpenStores,
  onOpenFavorites,
  onOpenSuppliers,
  onOpenLive,
  onAddToCart,
  onOpenProduct,
}: Props) {
  const insets = useSafeAreaInsets();
  const { width } = useWindowDimensions();
  const { t } = useI18n();
  const { sessionId, user } = useAuth();
  const { displayCurrency, setDisplayCurrency, formatPriceFromRaw } = useCurrency();
  const favoritesCtx = useFavorites();
  const homeFeedCacheKey = `nouru.home.feed.v${HOME_FEED_CACHE_VERSION}.${user?.id ?? "anonymous"}`;
  const initialCachedFeed = homeFeedMemoryCache.get(homeFeedCacheKey);
  const [searchMessage, setSearchMessage] = useState<string | null>(null);
  const [homeLocation, setHomeLocation] = useState<{ country: string; province: string; city: string } | null>(null);
  const [clock, setClock] = useState(Date.now());
  const [homeLoading, setHomeLoading] = useState(!initialCachedFeed);
  const [smartFeed, setSmartFeed] = useState<SmartHomeResponse | null>(initialCachedFeed?.data ?? null);
  const [homeCacheHydrated, setHomeCacheHydrated] = useState(Boolean(initialCachedFeed));
  const [searchResults, setSearchResults] = useState<Product[] | null>(null);
  const [searchSuggestions, setSearchSuggestions] = useState<string[]>([]);
  const [searchProductSuggestions, setSearchProductSuggestions] = useState<Product[]>([]);
  const [selectedCategory, setSelectedCategory] = useState<string>("all");
  const [visibleProductCount, setVisibleProductCount] = useState(12);
  const [visualSearchLoading, setVisualSearchLoading] = useState(false);
  const [loadingMoreProducts, setLoadingMoreProducts] = useState(false);
  const [activeSlide, setActiveSlide] = useState(0);
  const [headerHeight, setHeaderHeight] = useState(0);
  const styles = useMemo(() => makeStyles(themeMode, insets.top), [insets.top, themeMode]);
  const isDark = themeMode !== "light";
  const headerIconColor = isDark ? "#FFFFFF" : "#1A1A1A";
  const heroScrollRef = useRef<ScrollView | null>(null);
  const heroScrollX = useRef(new Animated.Value(0)).current;
  const trendTransition = useRef(new Animated.Value(1)).current;
  const deliveryAnim = useRef(new Animated.Value(0)).current;
  const heroDirectionRef = useRef<1 | -1>(1);
  const homeRefreshInFlightKeysRef = useRef(new Set<string>());
  const activeHomeFeedCacheKeyRef = useRef(homeFeedCacheKey);
  const smartFeedRef = useRef<SmartHomeResponse | null>(initialCachedFeed?.data ?? null);
  const homeCacheSavedAtRef = useRef(initialCachedFeed?.savedAt ?? 0);
  const lastFeedLocationKeyRef = useRef(initialCachedFeed?.locationKey ?? "");
  const isDesktopLayout = width >= DESKTOP_BREAKPOINT;
  const isTabletLayout = width >= TABLET_BREAKPOINT && !isDesktopLayout;
  const desktopMainWidth = Math.max(
    320,
    width - DESKTOP_SIDEBAR_WIDTH - (DESKTOP_PAGE_GUTTER * 3)
  );
  const mainContentWidth = isDesktopLayout ? desktopMainWidth : width;
  const slideGap = 12;
  const slideWidth = Math.max(mainContentWidth - (isDesktopLayout ? 24 : 30), 332);
  const heroStep = slideWidth + slideGap;
  const productColumns = isDesktopLayout ? 4 : isTabletLayout ? 4 : 2;
  const productGridHorizontalPadding = 24;
  const productGridGap = 10;
  const productCardWidth = Math.max(
    138,
    Math.floor(
      (mainContentWidth - productGridHorizontalPadding - (productGridGap * (productColumns - 1)))
      / productColumns
    )
  );
  const flashCardWidth = isDesktopLayout
    ? Math.max(150, Math.floor((mainContentWidth - 24 - 30) / 4))
    : 154;
  const liveCardWidth = isDesktopLayout
    ? Math.max(160, Math.floor((mainContentWidth - 24 - 24) / 4))
    : 118;
  activeHomeFeedCacheKeyRef.current = homeFeedCacheKey;

  const currentLocationKey = [homeLocation?.country, homeLocation?.province, homeLocation?.city]
    .filter(Boolean)
    .join("|") || "unknown";

  const applyCachedFeed = useCallback((cached: CachedHomeFeed) => {
    smartFeedRef.current = cached.data;
    homeCacheSavedAtRef.current = cached.savedAt;
    lastFeedLocationKeyRef.current = cached.locationKey;
    setSmartFeed(cached.data);
    setHomeLoading(false);
  }, []);

  const persistHomeFeed = useCallback((data: SmartHomeResponse, locationKey: string) => {
    const cached: CachedHomeFeed = {
      version: HOME_FEED_CACHE_VERSION,
      savedAt: Date.now(),
      locationKey,
      data,
    };
    homeFeedMemoryCache.set(homeFeedCacheKey, cached);
    homeCacheSavedAtRef.current = cached.savedAt;
    lastFeedLocationKeyRef.current = locationKey;
    void AsyncStorage.setItem(homeFeedCacheKey, JSON.stringify(cached)).catch(() => undefined);
  }, [homeFeedCacheKey]);

  const refreshHomeFeed = useCallback(async (options?: { initial?: boolean; fresh?: boolean }) => {
    const requestCacheKey = homeFeedCacheKey;
    if (homeRefreshInFlightKeysRef.current.has(requestCacheKey)) return;
    homeRefreshInFlightKeysRef.current.add(requestCacheKey);
    if (options?.initial && !smartFeedRef.current) setHomeLoading(true);
    try {
      const query = new URLSearchParams({ limit: "40" });
      if (options?.fresh) query.set("fresh", "1");
      if (homeLocation?.country) query.set("country", homeLocation.country);
      if (homeLocation?.province) query.set("province", homeLocation.province);
      if (homeLocation?.city) query.set("city", homeLocation.city);
      const response = await apiGetJson<SmartHomeResponse>(
        `${endpoints.products.homeMobile.path}?${query.toString()}`,
        {
          sessionId,
          timeoutMs: 15000,
          cacheKey: `home.smart.${requestCacheKey}.${currentLocationKey}.${query.toString()}`,
          cacheTtlMs: HOME_FEED_FRESH_TTL_MS,
          staleTtlMs: HOME_FEED_MAX_STALE_MS,
          cacheMode: options?.initial ? "cache-first" : "network-first",
        }
      );
      if (activeHomeFeedCacheKeyRef.current !== requestCacheKey) return;
      if (response.ok && response.data.success) {
        smartFeedRef.current = response.data;
        setSmartFeed(response.data);
        persistHomeFeed(response.data, currentLocationKey);
        setSearchMessage((current) => current?.startsWith("Impossible de charger l'accueil") ? null : current);
      } else if (options?.initial && !smartFeedRef.current) {
        setSearchMessage("Impossible de charger l'accueil. Vérifiez Apache et MySQL.");
      }
    } finally {
      homeRefreshInFlightKeysRef.current.delete(requestCacheKey);
      if (options?.initial) setHomeLoading(false);
    }
  }, [currentLocationKey, homeFeedCacheKey, homeLocation, persistHomeFeed, sessionId]);

  useEffect(() => {
    let cancelled = false;
    setHomeCacheHydrated(false);

    const hydrateHomeFeed = async () => {
      const memoryCached = homeFeedMemoryCache.get(homeFeedCacheKey);
      if (memoryCached && isUsableHomeFeedCache(memoryCached)) {
        applyCachedFeed(memoryCached);
      } else {
        homeCacheSavedAtRef.current = 0;
        lastFeedLocationKeyRef.current = "";
      }

      try {
        const raw = await AsyncStorage.getItem(homeFeedCacheKey);
        if (cancelled || !raw) return;
        const stored: unknown = JSON.parse(raw);
        if (isUsableHomeFeedCache(stored)) {
          homeFeedMemoryCache.set(homeFeedCacheKey, stored);
          if (stored.savedAt >= homeCacheSavedAtRef.current) applyCachedFeed(stored);
        } else {
          void AsyncStorage.removeItem(homeFeedCacheKey).catch(() => undefined);
        }
      } catch {
        // Un cache illisible ne doit jamais bloquer le chargement depuis l'API.
      } finally {
        if (!cancelled) setHomeCacheHydrated(true);
      }
    };

    void hydrateHomeFeed();
    return () => { cancelled = true; };
  }, [applyCachedFeed, homeFeedCacheKey]);

  const flashDeals = useMemo(() => {
    const api = (smartFeed?.sections?.flash_offers ?? []).map(toHomeProduct);
    return api;
  }, [smartFeed]);
  const marketplaceProducts = useMemo(() => {
    const api = (
      smartFeed?.sections?.popular?.length
        ? smartFeed.sections.popular
        : smartFeed?.sections?.recommended?.length
          ? smartFeed.sections.recommended
          : smartFeed?.products ?? []
    ).map(toHomeProduct);
            return api;
  }, [smartFeed]);
  const liveSessions = useMemo<LiveSession[]>(() => {
    const api = (smartFeed?.sections?.live_commerce ?? []).map((live, index) => ({
      key: live.id,
      boutiqueId: live.boutiqueId,
      name: live.title,
      subtitle: live.boutiqueName,
      viewers: `${live.viewers} spect.`,
      image: marketplaceProducts[index % Math.max(1, marketplaceProducts.length)]?.image || "",
    }));
    return api;
  }, [marketplaceProducts, smartFeed]);
  const dynamicCategories = useMemo<CategoryTab[]>(() => TREND_CATEGORY_TABS, []);

  const shortcuts: ShortcutItem[] = useMemo(
    () => [
      {
        key: "categories",
        title: "Catégories",
        subtitle: "Tout",
        icon: "apps-outline",
        accentColor: "#E4572E",
        onPress: onOpenStores,
      },
      {
        key: "stores",
        title: "Boutiques",
        subtitle: "Vérifiées",
        icon: "storefront-outline",
        accentColor: "#E4572E",
        onPress: onOpenStores,
      },
      {
        key: "live",
        title: "Live",
        subtitle: "En direct",
        icon: "radio-outline",
        accentColor: "#E4572E",
        pillLabel: "LIVE",
        onPress: onOpenLive,
      },
      {
        key: "coupons",
        title: "Coupons",
        subtitle: "Réductions",
        icon: "pricetag-outline",
        accentColor: "#F59E0B",
        onPress: () => undefined,
      },
      {
        key: "orders",
        title: "Commandes",
        subtitle: "Suivre",
        icon: "cube-outline",
        accentColor: "#06B6D4",
        onPress: () => undefined,
      },
      {
        key: "delivery",
        title: "Livraison",
        subtitle: "Express",
        icon: "bicycle-outline",
        accentColor: "#10B981",
        onPress: () => undefined,
      },
      {
        key: "ai",
        title: "IA NOURU",
        subtitle: "Assistant",
        icon: "sparkles-outline",
        accentColor: "#6366F1",
        onPress: () => undefined,
      },
      {
        key: "more",
        title: "Plus",
        subtitle: "Services",
        icon: "ellipsis-horizontal-circle-outline",
        accentColor: "#64748B",
        onPress: () => undefined,
      },
    ],
    [onOpenLive, onOpenStores]
  );

  const filteredProducts = useMemo(() => {
    if (searchResults) return searchResults;
    if (selectedCategory === "all") return marketplaceProducts;
    return marketplaceProducts.filter((product) => productMatchesTrendCategory(product, selectedCategory));
  }, [marketplaceProducts, searchResults, selectedCategory]);

  const visibleProducts = useMemo(
    () => filteredProducts.slice(0, visibleProductCount),
    [filteredProducts, visibleProductCount]
  );

  const canLoadMoreProducts = visibleProductCount < filteredProducts.length;

  const localizedHeroSlides = useMemo(() => {
    const banners = smartFeed?.banners ?? [];
    if (banners.length > 0) {
      return banners.slice(0, 6).map((banner) => ({
        key: banner.id,
        eyebrow: banner.boutiqueName || "NOURU",
        title: banner.title || "Découvrez",
        accentTitle: banner.buttonText || "NOS OFFRES",
        subtitle: banner.subtitle || "Des produits sélectionnés auprès de boutiques actives.",
        cta: banner.buttonText || "Explorer",
        image: banner.imageUrl || "",
        badge: "NOURU",
        product: undefined as HomeProductCard | undefined,
      }));
    }
    const apiProducts = smartFeed?.products ?? [];
    if (apiProducts.length > 0) {
      return apiProducts.slice(0, 5).map(toHomeProduct).map((product) => ({
        key: `product-${product.id}`,
        eyebrow: product.brand,
        title: product.title,
        accentTitle: product.discountPercent && product.discountPercent > 0
          ? `-${Math.round(product.discountPercent)}%`
          : product.category || "NOUVEAUTÉ",
        subtitle: product.recommendationReason || "Une sélection réelle issue des boutiques actives sur NOURU.",
        cta: "Découvrir",
        image: product.image,
        badge: "NOURU",
        product,
      }));
    }
    return [];
  }, [smartFeed]);

  const flashCountdown = useMemo(() => {
    const futureEnd = flashDeals
      .map((deal) => deal.offerEnd ? new Date(deal.offerEnd).getTime() : 0)
      .filter((end) => Number.isFinite(end) && end > clock)
      .sort((a, b) => a - b)[0];
    if (!futureEnd) return flashDeals.length > 0 ? `${flashDeals.length} actives` : "";
    const seconds = Math.max(0, Math.floor((futureEnd - clock) / 1000));
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    const rest = seconds % 60;
    return [hours, minutes, rest].map((value) => String(value).padStart(2, "0")).join(":");
  }, [clock, flashDeals]);

  const openTrackedProduct = useCallback((product: Product, source: string) => {
    void apiPostJson(endpoints.products.trackEvent.path, {
      event_type: "recommendation_click",
      page: "home",
      product_id: Number(product.id),
      boutique_id: product.boutiqueId ?? null,
      event_value: {
        source,
        query: search.trim() || null,
        recommendation_reason: product.recommendationReason ?? null,
      },
    }, { sessionId, timeoutMs: 5000 });
    onOpenProduct?.(product);
  }, [onOpenProduct, search, sessionId]);

  const toggleTrackedFavorite = useCallback((product: Product) => {
    favoritesCtx.toggle(product.id);
    void apiPostJson(endpoints.products.trackEvent.path, {
      event_type: favoritesCtx.isFavorite(product.id) ? "wishlist_remove" : "wishlist_add",
      page: "home",
      product_id: Number(product.id),
      boutique_id: product.boutiqueId ?? null,
    }, { sessionId, timeoutMs: 5000 });
    setTimeout(() => void refreshHomeFeed({ fresh: true }), 900);
  }, [favoritesCtx, refreshHomeFeed, sessionId]);

  const addTrackedProductToCart = useCallback((product: Product) => {
    void apiPostJson(endpoints.products.trackEvent.path, {
      event_type: "add_to_cart",
      page: "home",
      product_id: Number(product.id),
      boutique_id: product.boutiqueId ?? null,
      event_value: { source: "home_quick_add" },
    }, { sessionId, timeoutMs: 5000 });
    onAddToCart();
    setTimeout(() => void refreshHomeFeed({ fresh: true }), 900);
  }, [onAddToCart, refreshHomeFeed, sessionId]);


  const openTrackedLive = useCallback((live?: LiveSession) => {
    void apiPostJson(endpoints.products.trackEvent.path, {
      event_type: "live_join",
      page: "home",
      boutique_id: live?.boutiqueId ?? null,
      event_value: { live_id: live?.key ?? null, source: "home_live" },
    }, { sessionId, timeoutMs: 5000 });
    onOpenLive?.();
  }, [onOpenLive, sessionId]);

  useEffect(() => {
    let cancelled = false;
    const detectLocation = async () => {
      try {
        const permission = await Location.requestForegroundPermissionsAsync();
        if (!permission.granted || cancelled) return;
        const position = await Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.Balanced });
        const places = await Location.reverseGeocodeAsync(position.coords);
        const place = places[0];
        if (!place || cancelled) return;
        setHomeLocation({
          country: place.country || place.isoCountryCode || "",
          province: place.region || place.subregion || "",
          city: place.city || place.district || place.subregion || "",
        });
      } catch {
        // Le profil et l'adresse de livraison restent les sources de repli côté serveur.
      }
    };
    void detectLocation();
    return () => { cancelled = true; };
  }, []);

  useEffect(() => {
    void apiPostJson(endpoints.products.trackEvent.path, {
      event_type: "page_view",
      page: "home",
      country: homeLocation?.country || null,
      city: homeLocation?.city || null,
      event_value: { source: "mobile_home" },
    }, { sessionId, timeoutMs: 5000 });
  }, [homeLocation, sessionId]);

  useEffect(() => {
    if (!homeCacheHydrated) return;
    const cacheIsStale = Date.now() - homeCacheSavedAtRef.current >= HOME_FEED_FRESH_TTL_MS;
    const locationChanged = currentLocationKey !== "unknown"
      && lastFeedLocationKeyRef.current !== currentLocationKey;

    if (!smartFeedRef.current) {
      void refreshHomeFeed({ initial: true });
    } else if (cacheIsStale || locationChanged) {
      void refreshHomeFeed();
    }
  }, [currentLocationKey, homeCacheHydrated, refreshHomeFeed]);

  useEffect(() => {
    if (!homeCacheHydrated) return;
    const refreshIfStale = () => {
      if (Date.now() - homeCacheSavedAtRef.current >= HOME_FEED_FRESH_TTL_MS) {
        void refreshHomeFeed();
      }
    };
    const timer = setInterval(() => {
      if (AppState.currentState === "active") refreshIfStale();
    }, 60_000);
    const subscription = AppState.addEventListener("change", (state) => {
      if (state === "active") refreshIfStale();
    });
    return () => {
      clearInterval(timer);
      subscription.remove();
    };
  }, [homeCacheHydrated, refreshHomeFeed]);

  useEffect(() => {
    const query = search.trim();
    if (query.length < 2) {
      setSearchSuggestions([]);
      setSearchProductSuggestions([]);
      setSearchResults(null);
      return;
    }
    let cancelled = false;
    const timer = setTimeout(async () => {
      const params = new URLSearchParams({ q: query, limit: "30" });
      const response = await apiGetJson<SmartSearchResponse>(
        `${endpoints.products.smartSearch.path}?${params.toString()}`,
        {
          sessionId,
          timeoutMs: 10000,
          cacheKey: `home.search.${query.toLowerCase()}`,
          cacheTtlMs: 2 * 60 * 1000,
          staleTtlMs: 24 * 60 * 60 * 1000,
          cacheMode: "network-first",
        }
      );
      if (cancelled) return;
      if (!response.ok || !response.data.success) {
        setSearchSuggestions([]);
        setSearchProductSuggestions([]);
        setSearchResults([]);
        setSearchMessage("La recherche est momentanément indisponible.");
        return;
      }
      setSearchSuggestions((response.data.suggestions ?? []).slice(0, 6));
      setSearchProductSuggestions((response.data.products ?? []).slice(0, 5));
      setSearchResults((response.data.products ?? []).map(toHomeProduct));
      setSearchMessage((response.data.products?.length ?? 0) === 0 ? "Aucun produit trouvé." : null);
      setVisibleProductCount(8);
      void apiPostJson(endpoints.products.trackEvent.path, {
        event_type: "search",
        page: "home",
        country: homeLocation?.country || null,
        city: homeLocation?.city || null,
        event_value: {
          query,
          result_count: response.data.products?.length ?? 0,
          concepts: response.data.intent?.groups ?? [],
          max_price: response.data.intent?.maxPrice ?? null,
        },
      }, { sessionId, timeoutMs: 5000 });
    }, 280);
    return () => {
      cancelled = true;
      clearTimeout(timer);
    };
  }, [homeLocation, search, sessionId]);

  useEffect(() => {
    const timer = setInterval(() => setClock(Date.now()), 1000);
    return () => clearInterval(timer);
  }, []);

  const runVisualSearch = useCallback(async (source: "camera" | "library") => {
    setSearchMessage(null);
    const permission = source === "camera"
      ? await ImagePicker.requestCameraPermissionsAsync()
      : await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!permission.granted) {
      setSearchMessage(source === "camera" ? "Autorisez la caméra pour scanner un produit." : "Autorisez l'accès à vos photos.");
      return;
    }
    const launch = source === "camera" ? ImagePicker.launchCameraAsync : ImagePicker.launchImageLibraryAsync;
    const picked = await launch({ mediaTypes: ["images"], allowsEditing: true, quality: 0.82 });
    if (picked.canceled || !picked.assets[0]) return;
    setVisualSearchLoading(true);
    try {
      const asset = picked.assets[0];
      const form = new FormData();
      const fileName = asset.fileName || `nouru-scan-${Date.now()}.jpg`;
      if (Platform.OS === "web") {
        const blob = await fetch(asset.uri).then((response) => response.blob());
        form.append("image", blob, fileName);
      } else {
        form.append("image", {
          uri: asset.uri,
          name: fileName,
          type: asset.mimeType || "image/jpeg",
        } as any);
      }
      const response = await apiPostMultipart<{ success: boolean; products?: Product[]; error?: string }>(
        endpoints.products.visualSearch.path,
        form,
        { sessionId, timeoutMs: 45000 }
      );
      if (!response.ok || !response.data.success) {
        setSearchMessage("Le moteur visuel n'est pas disponible. Lancez le service IA NOURU.");
        return;
      }
      const products = (response.data.products ?? []).map(toHomeProduct);
      setSearchResults(products);
      setSearchSuggestions([]);
      setVisibleProductCount(8);
      setSearchMessage(products.length > 0 ? `${products.length} produits similaires trouvés.` : "Aucun produit similaire trouvé.");
    } catch {
      setSearchMessage("Impossible d'analyser cette image pour le moment.");
    } finally {
      setVisualSearchLoading(false);
    }
  }, [sessionId]);

  const loadMoreProducts = useCallback(() => {
    if (!canLoadMoreProducts || loadingMoreProducts) return;
    setLoadingMoreProducts(true);
    setTimeout(() => {
      setVisibleProductCount((current) => Math.min(current + 4, filteredProducts.length));
      setLoadingMoreProducts(false);
    }, 240);
  }, [canLoadMoreProducts, filteredProducts.length, loadingMoreProducts]);

  const handlePageScroll = useCallback(
    (event: NativeSyntheticEvent<NativeScrollEvent>) => {
      if (!canLoadMoreProducts || loadingMoreProducts) return;
      const { contentOffset, contentSize, layoutMeasurement } = event.nativeEvent;
      const nearBottom = contentOffset.y + layoutMeasurement.height >= contentSize.height - 220;
      if (nearBottom) loadMoreProducts();
    },
    [canLoadMoreProducts, loadMoreProducts, loadingMoreProducts]
  );

  const showNotificationBadge = notificationCount > 0;
  const notificationBadge = notificationCount > 99 ? "99+" : String(notificationCount);
  const cartBadge = cartCount > 99 ? "99+" : String(cartCount);

  useEffect(() => {
    setVisibleProductCount(4);
    setLoadingMoreProducts(false);
    trendTransition.setValue(0.72);
    Animated.spring(trendTransition, {
      toValue: 1,
      friction: 8,
      tension: 70,
      useNativeDriver: true,
    }).start();
  }, [selectedCategory, trendTransition]);

  useEffect(() => {
    if (flashDeals.length === 0) return;
    deliveryAnim.setValue(0);
    Animated.timing(deliveryAnim, {
      toValue: 1,
      duration: 900,
      delay: 400,
      useNativeDriver: true,
    }).start();
  }, [flashDeals.length, deliveryAnim]);

  useEffect(() => {
    if (localizedHeroSlides.length <= 1) return;

    const autoplay = setTimeout(() => {
      const isAtStart = activeSlide <= 0;
      const isAtEnd = activeSlide >= localizedHeroSlides.length - 1;

      if (isAtEnd) {
        heroDirectionRef.current = -1;
      } else if (isAtStart) {
        heroDirectionRef.current = 1;
      }

      const nextIndex = Math.max(0, Math.min(localizedHeroSlides.length - 1, activeSlide + heroDirectionRef.current));
      heroScrollRef.current?.scrollTo({ x: nextIndex * heroStep, animated: true });
      setActiveSlide(nextIndex);
    }, 4300);

    return () => clearTimeout(autoplay);
  }, [activeSlide, heroStep, localizedHeroSlides.length]);

  useEffect(() => {
    heroScrollRef.current?.scrollTo({ x: activeSlide * heroStep, animated: false });
  }, [activeSlide, heroStep]);

  const handleHeroScrollEnd = (event: NativeSyntheticEvent<NativeScrollEvent>) => {
    const nextIndex = Math.round(event.nativeEvent.contentOffset.x / heroStep);
    setActiveSlide(Math.max(0, Math.min(localizedHeroSlides.length - 1, nextIndex)));
  };

  return (
    <>
      <View
        style={[styles.fixedHeader, isDesktopLayout ? styles.fixedHeaderDesktop : null, { top: -insets.top }]}
        onLayout={(event) => {
          const nextHeight = Math.round(event.nativeEvent.layout.height);
          if (Math.abs(nextHeight - headerHeight) > 1) {
            setHeaderHeight(nextHeight);
          }
        }}
      >
        <View style={[styles.stickyHeaderCard, isDesktopLayout ? styles.stickyHeaderCardDesktop : null]}>
          <View style={[styles.topRow, isDesktopLayout ? styles.topRowDesktop : null]}>
            {isDesktopLayout ? (
              <Pressable
                accessibilityRole="button"
                accessibilityLabel="Parcourir les catégories"
                onPress={onOpenStores}
                style={styles.desktopMenuButton}
              >
                <Ionicons name="menu" size={21} color={isDark ? "#FFFFFF" : "#1A1A1A"} />
              </Pressable>
            ) : null}

            <View style={[styles.headerBrandBlock, isDesktopLayout ? styles.headerBrandBlockDesktop : null]}>
              <Image source={require("../../../assets/headers_logo.png")} style={styles.brandLogo} resizeMode="contain" />
            </View>

            <View style={[styles.headerActions, isDesktopLayout ? styles.headerActionsDesktop : null]}>

              {/* Langue */}
              <Pressable
                accessibilityRole="button"
                accessibilityLabel="Langue"
                style={styles.headerActionBtn}
                onPress={onOpenLanguage}
              >
                <Ionicons name="globe-outline" size={14} color={headerIconColor} />
              </Pressable>

              {/* Devise */}
              <View style={styles.headerCurrencyRow}>
                {(isDesktopLayout
                  ? DISPLAY_CURRENCY_OPTIONS
                  : DISPLAY_CURRENCY_OPTIONS.filter((option) => option.code === displayCurrency)
                ).map((option) => {
                  const isActive = displayCurrency === option.code;
                  return (
                    <Pressable
                      key={option.code}
                      accessibilityRole="button"
                      accessibilityLabel={`Devise ${option.code}`}
                      onPress={() => {
                        if (isDesktopLayout) {
                          setDisplayCurrency(option.code);
                          return;
                        }
                        const currentIndex = DISPLAY_CURRENCY_OPTIONS.findIndex((item) => item.code === displayCurrency);
                        const next = DISPLAY_CURRENCY_OPTIONS[(currentIndex + 1) % DISPLAY_CURRENCY_OPTIONS.length];
                        setDisplayCurrency(next.code);
                      }}
                      style={[
                        styles.headerCurrencyChip,
                        isActive ? styles.headerCurrencyChipActive : null,
                      ]}
                    >
                      <Text style={[
                        styles.headerCurrencyChipText,
                        isActive ? styles.headerCurrencyChipTextActive : null,
                      ]}>{option.code}</Text>
                      {!isDesktopLayout ? <Ionicons name="chevron-down" size={9} color="#94A3B8" /> : null}
                    </Pressable>
                  );
                })}
              </View>

              {/* Notifications */}
              <Pressable
                accessibilityRole="button"
                accessibilityLabel="Notifications"
                style={styles.headerActionBtn}
                onPress={onOpenNotifications}
              >
                <Ionicons name="notifications-outline" size={14} color={headerIconColor} />
                {showNotificationBadge ? (
                  <View style={styles.notificationBadge}>
                    <Text style={styles.notificationBadgeText}>{notificationBadge}</Text>
                  </View>
                ) : null}
              </Pressable>

              {/* Panier */}
              <Pressable
                accessibilityRole="button"
                accessibilityLabel="Panier"
                style={styles.headerActionBtn}
                onPress={onOpenCart}
              >
                <Ionicons name="bag-handle-outline" size={14} color={headerIconColor} />
                {cartCount > 0 ? (
                  <View style={styles.notificationBadge}>
                    <Text style={styles.notificationBadgeText}>{cartBadge}</Text>
                  </View>
                ) : null}
              </Pressable>

              {/* Thème clair / sombre */}
              <Pressable
                accessibilityRole="button"
                accessibilityLabel={isDark ? "Activer le mode clair" : "Activer le mode sombre"}
                style={styles.headerActionBtn}
                onPress={onToggleTheme}
              >
                <Ionicons name={isDark ? "sunny-outline" : "moon-outline"} size={14} color={headerIconColor} />
              </Pressable>

            </View>
          </View>

          <View style={[styles.searchShell, isDesktopLayout ? styles.searchShellDesktop : null]}>
            <Ionicons name="search-outline" size={17} color="#94A3B8" />
            <TextInput
              value={search}
              onChangeText={onSearchChange}
              placeholder="Rechercher des produits, marques ou boutiques..."
              placeholderTextColor="#94A3B8"
              style={styles.searchInput}
              autoCorrect={false}
              autoCapitalize="none"
              returnKeyType="search"
              onSubmitEditing={() => onSubmitSearch?.(search.trim())}
            />
            <View style={styles.searchActionsWrap}>
              <Pressable
                accessibilityRole="button"
                accessibilityLabel="Recherche visuelle"
                style={styles.searchUtilityBtn}
                onPress={() => void runVisualSearch("library")}
                disabled={visualSearchLoading}
              >
                {visualSearchLoading
                  ? <ActivityIndicator size="small" color="#8A8A96" />
                  : <Ionicons name="scan-outline" size={16} color="#8A8A96" />}
              </Pressable>
              <Pressable
                accessibilityRole="button"
                accessibilityLabel="Rechercher"
                style={[styles.searchUtilityBtn, styles.searchSubmitBtn]}
                onPress={() => onSubmitSearch?.(search.trim())}
                disabled={search.trim().length < 2}
              >
                <Ionicons name="arrow-forward" size={16} color="#FFFFFF" />
              </Pressable>
            </View>
          </View>

          {searchProductSuggestions.length > 0 || searchSuggestions.length > 0 ? (
            <View style={[styles.searchSuggestions, isDesktopLayout ? styles.searchSuggestionsDesktop : null]}>
              {searchProductSuggestions.map((product) => {
                const image = resolvePublicMediaUrl(product.images?.[0] || product.image);
                return (
                <Pressable
                  key={`product-${product.id}`}
                  accessibilityRole="button"
                  style={styles.searchSuggestionRow}
                  onPress={() => {
                    setSearchSuggestions([]);
                    setSearchProductSuggestions([]);
                    openTrackedProduct(product, "search_suggestion");
                  }}
                >
                  <View style={styles.searchSuggestionThumb}>
                    {image ? <Image source={{ uri: image }} style={styles.searchSuggestionImage} resizeMode="cover" /> : <Ionicons name="image-outline" size={17} color="#64748B" />}
                  </View>
                  <View style={styles.searchSuggestionBody}>
                    <Text numberOfLines={1} style={styles.searchSuggestionText}>{product.title || product.name}</Text>
                    <Text numberOfLines={1} style={styles.searchSuggestionMeta}>{product.category || "Produit"} Â· {product.boutiqueName || product.brandName || "NOURU"}</Text>
                  </View>
                  <Ionicons name="chevron-forward" size={15} color="#64748B" />
                </Pressable>
              )})}
              {searchSuggestions.filter((suggestion) => !searchProductSuggestions.some((product) => (product.title || product.name || "").toLowerCase() === suggestion.toLowerCase())).slice(0, 3).map((suggestion) => (
                <Pressable
                  key={suggestion}
                  accessibilityRole="button"
                  style={styles.searchSuggestionRow}
                  onPress={() => {
                    onSearchChange(suggestion);
                    setSearchSuggestions([]);
                    setSearchProductSuggestions([]);
                    onSubmitSearch?.(suggestion);
                  }}
                >
                  <Ionicons name="search-outline" size={13} color="#E4572E" />
                  <Text numberOfLines={1} style={styles.searchSuggestionText}>{suggestion}</Text>
                  <Ionicons name="arrow-forward" size={12} color="#64748B" />
                </Pressable>
              ))}
            </View>
          ) : null}

          {searchMessage ? <Text style={styles.searchMessage}>{searchMessage}</Text> : null}

        </View>
      </View>

      <ScrollView
        style={styles.page}
        contentContainerStyle={[styles.content, { paddingTop: Math.max(headerHeight - insets.top + 2, 0) }]}
        showsVerticalScrollIndicator={false}
        keyboardShouldPersistTaps="handled"
        bounces={false}
        overScrollMode="never"
        onScroll={handlePageScroll}
        scrollEventThrottle={16}
      >

      <View style={[styles.homeBody, isDesktopLayout ? styles.homeBodyDesktop : null]}>
      {isDesktopLayout ? (
        <View style={styles.categorySidebar}>
          <View style={styles.categorySidebarHeader}>
            <Text style={styles.categorySidebarTitle}>Toutes les catégories</Text>
            <Ionicons name="options-outline" size={15} color="#E4572E" />
          </View>
          {dynamicCategories.filter((tab) => tab.key !== "all" && tab.key !== "more").map((tab) => {
            const isActive = selectedCategory === tab.key;
            return (
              <Pressable
                key={`sidebar-${tab.key}`}
                accessibilityRole="button"
                onPress={() => {
                  setSelectedCategory(tab.key);
                  setSearchResults(null);
                  onSearchChange("");
                }}
                style={[styles.categorySidebarRow, isActive ? styles.categorySidebarRowActive : null]}
              >
                <View style={styles.categorySidebarIcon}>
                  <Ionicons name={tab.icon} size={16} color={isActive ? "#F8FAFC" : "#E4572E"} />
                </View>
                <Text numberOfLines={1} style={[styles.categorySidebarLabel, isActive ? styles.categorySidebarLabelActive : null]}>{tab.label}</Text>
                <Ionicons name="chevron-forward" size={14} color="#64748B" />
              </Pressable>
            );
          })}
          <Pressable accessibilityRole="button" style={styles.categorySidebarAll} onPress={onOpenStores}>
            <Ionicons name="grid-outline" size={16} color={isDark ? "#CBD5E1" : "#636366"} />
            <Text style={styles.categorySidebarAllText}>Voir toutes les catégories</Text>
          </Pressable>
        </View>
      ) : null}

      <View style={styles.homeMain}>

      {localizedHeroSlides.length > 0 ? <View style={[styles.section, styles.heroSection]}>
        <Animated.ScrollView
          ref={heroScrollRef}
          horizontal
          snapToInterval={heroStep}
          decelerationRate="fast"
          disableIntervalMomentum
          showsHorizontalScrollIndicator={false}
          contentContainerStyle={styles.heroScrollContent}
          onMomentumScrollEnd={handleHeroScrollEnd}
          onScroll={Animated.event(
            [{ nativeEvent: { contentOffset: { x: heroScrollX } } }],
            { useNativeDriver: true }
          )}
          scrollEventThrottle={16}
        >
          {localizedHeroSlides.map((slide, index) => {
            const inputRange = [(index - 1) * heroStep, index * heroStep, (index + 1) * heroStep];
            const cardScale = heroScrollX.interpolate({
              inputRange,
              outputRange: [0.96, 1, 0.96],
              extrapolate: "clamp",
            });
            const cardTranslateY = heroScrollX.interpolate({
              inputRange,
              outputRange: [10, 0, 10],
              extrapolate: "clamp",
            });
            const cardOpacity = heroScrollX.interpolate({
              inputRange,
              outputRange: [0.82, 1, 0.82],
              extrapolate: "clamp",
            });
            const imageScale = heroScrollX.interpolate({
              inputRange,
              outputRange: [1.14, 1.05, 1.14],
              extrapolate: "clamp",
            });
            const imageTranslateX = heroScrollX.interpolate({
              inputRange,
              outputRange: [-12, 0, 12],
              extrapolate: "clamp",
            });
            const badgeTranslateY = heroScrollX.interpolate({
              inputRange,
              outputRange: [10, 0, 10],
              extrapolate: "clamp",
            });

            return (
              <Animated.View
                key={slide.key}
                style={[
                  styles.heroCard,
                  isDesktopLayout ? styles.heroCardDesktop : null,
                  {
                    width: slideWidth,
                    opacity: cardOpacity,
                    transform: [{ scale: cardScale }, { translateY: cardTranslateY }],
                  },
                ]}
              >
                <LinearGradient
                  colors={["#101018", "#181822", "#0B0B0F"]}
                  start={{ x: 0, y: 0 }}
                  end={{ x: 1, y: 1 }}
                  style={[styles.heroGradient, isDesktopLayout ? styles.heroGradientDesktop : null]}
                >
                  <View style={styles.heroCopy}>
                    <View style={styles.heroTagChip}>
                      <Text style={styles.heroTagChipText}>{slide.eyebrow}</Text>
                    </View>
                    <Text style={styles.heroTitle}>{slide.title}</Text>
                    <Text style={styles.heroAccentTitle}>{slide.accentTitle}</Text>
                    <Text style={styles.heroSubtitle}>{slide.subtitle}</Text>
                    {index === 0 ? (
                      <View style={styles.heroCountdownRow}>
                        {[
                          { val: Math.floor(Math.max(0, HERO_CAMPAIGN_END_MS - clock) / 86400000), lbl: "Jours" },
                          { val: Math.floor((Math.max(0, HERO_CAMPAIGN_END_MS - clock) % 86400000) / 3600000), lbl: "Heures" },
                          { val: Math.floor((Math.max(0, HERO_CAMPAIGN_END_MS - clock) % 3600000) / 60000), lbl: "Min" },
                          { val: Math.floor((Math.max(0, HERO_CAMPAIGN_END_MS - clock) % 60000) / 1000), lbl: "Sec" },
                        ].map(({ val, lbl }, i) => (
                          <React.Fragment key={lbl}>
                            {i > 0 ? <Text style={styles.heroCountdownSep}>:</Text> : null}
                            <View style={styles.heroCountdownBox}>
                              <Text style={styles.heroCountdownNum}>{String(val).padStart(2, "0")}</Text>
                              <Text style={styles.heroCountdownLbl}>{lbl}</Text>
                            </View>
                          </React.Fragment>
                        ))}
                      </View>
                    ) : null}
                    <Pressable
                      accessibilityRole="button"
                      style={styles.heroCta}
                      onPress={() => slide.product
                        ? openTrackedProduct(slide.product, "hero_product")
                        : flashDeals[0]
                          ? openTrackedProduct(flashDeals[0], "hero_banner")
                          : onOpenStores()}
                    >
                      <Text style={styles.heroCtaText}>{slide.cta}</Text>
                      <Ionicons name="arrow-forward" size={15} color="#24160A" />
                    </Pressable>
                  </View>

                  <View style={[styles.heroVisualWrap, isDesktopLayout ? styles.heroVisualWrapDesktop : null]}>
                    <View style={styles.heroGlowLarge} />
                    <View style={styles.heroGlowSmall} />
                    {index === 0 ? (
                      <Animated.View style={[styles.heroOffBadge, { transform: [{ translateY: badgeTranslateY }] }]}>
                        <Text style={styles.heroOffBadgeTop}>JUSQU'À</Text>
                        <Text style={styles.heroOffBadgeMain}>-70%</Text>
                        <Text style={styles.heroOffBadgeSub}>OFF</Text>
                      </Animated.View>
                    ) : null}
                    {slide.image ? (
                      <Animated.Image
                        source={{ uri: slide.image }}
                        style={[
                          styles.heroVisualImage,
                          isDesktopLayout ? styles.heroVisualImageDesktop : null,
                          {
                            transform: [{ scale: imageScale }, { translateX: imageTranslateX }],
                          },
                        ]}
                        resizeMode="contain"
                      />
                    ) : <Ionicons name="storefront-outline" size={64} color="#E4572E" />}
                  </View>
                </LinearGradient>
              </Animated.View>
            );
          })}
        </Animated.ScrollView>

        <View style={styles.heroDots}>
          {localizedHeroSlides.map((slide, index) => (
            <View key={slide.key} style={[styles.heroDot, index === activeSlide ? styles.heroDotActive : null]} />
          ))}
        </View>
      </View> : null}

      <View style={[styles.section, styles.tightSection]}>
        <View style={styles.shortcutsCard}>
          <View style={styles.shortcutsRow}>
            {shortcuts.map((shortcut) => (
              <Pressable key={shortcut.key} accessibilityRole="button" style={styles.shortcutBtn} onPress={shortcut.onPress}>
                <View style={[styles.shortcutIconWrap, { backgroundColor: `${shortcut.accentColor}20` }]}>
                  <Ionicons name={shortcut.icon} size={20} color={shortcut.accentColor} />
                  {shortcut.pillLabel ? (
                    <View style={styles.shortcutLivePill}>
                      <Text numberOfLines={1} style={styles.shortcutLivePillText}>{shortcut.pillLabel}</Text>
                    </View>
                  ) : null}
                </View>
              </Pressable>
            ))}
          </View>
        </View>
      </View>

      {homeCacheHydrated && homeLoading && !smartFeed ? (
        <View style={styles.homeLoadingState}>
          <ActivityIndicator size="small" color="#E4572E" />
          <Text style={styles.homeLoadingText}>Chargement des produits NOURU...</Text>
        </View>
      ) : null}

      {flashDeals.length > 0 ? <View style={styles.section}>
        <View style={styles.sectionHeaderRow}>
          <View style={styles.flashTitleBlock}>
            <View style={styles.flashSectionBadge}>
              <Ionicons name="flash" size={10} color="#FFFFFF" />
              <Text style={styles.flashSectionBadgeText}>EXCLUSIF</Text>
            </View>
            <Text style={styles.flashMainTitle}>Ventes Éclair</Text>
          </View>
          <View style={styles.flashTimerBadge}>
            <Ionicons name="time-outline" size={10} color="#FFF" />
            <Text style={styles.flashTimerBadgeText}>Se termine dans {flashCountdown || "02:15:48"}</Text>
          </View>
          <Pressable accessibilityRole="button" onPress={() => flashDeals[0] ? openTrackedProduct(flashDeals[0], "flash_header") : undefined}>
            <Text style={styles.sectionLink}>Voir tout</Text>
          </Pressable>
        </View>

        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.flashRow}>
          {flashDeals.map((deal, dealIndex) => {
            const cardMs = Math.max(0, (FLASH_DEAL_END_TIMES[dealIndex] ?? FLASH_DEAL_END_TIMES[0]) - clock);
            const ch = Math.floor(cardMs / 3600000);
            const cm = Math.floor((cardMs % 3600000) / 60000);
            const cs = Math.floor((cardMs % 60000) / 1000);
            const cardTimer = `${String(ch).padStart(2, "0")}:${String(cm).padStart(2, "0")}:${String(cs).padStart(2, "0")}`;
            return (
              <WebSafeCard
                key={deal.id}
                style={[styles.flashCard, { width: flashCardWidth }]}
                onPress={() => openTrackedProduct(deal, "flash_offer")}
              >
                <View style={styles.flashImageShell}>
                  {deal.image ? <Image source={{ uri: deal.image }} style={styles.flashImage} resizeMode="cover" /> : <Ionicons name="image-outline" size={30} color="#64748B" />}
                  <View style={styles.flashDiscountPill}>
                    <Text style={styles.flashDiscountText}>{deal.discountLabel}</Text>
                  </View>
                  <View style={styles.flashCardTimer}>
                    <Ionicons name="time-outline" size={9} color="#FFF" />
                    <Text style={styles.flashCardTimerText}>{cardTimer}</Text>
                  </View>
                  <Pressable
                    accessibilityRole="button"
                    style={styles.flashWishlistBtn}
                    onPress={(e) => { e.stopPropagation?.(); toggleTrackedFavorite(deal); }}
                  >
                    <Ionicons
                      name={favoritesCtx.isFavorite(deal.id) ? "heart" : "heart-outline"}
                      size={13}
                      color={favoritesCtx.isFavorite(deal.id) ? "#E4572E" : (isDark ? "#F8FAFC" : "#636366")}
                    />
                  </Pressable>
                </View>

                <Text numberOfLines={2} style={styles.flashName}>{deal.title}</Text>

                <View style={styles.flashFooter}>
                  <View style={styles.flashPriceCol}>
                    <Text style={styles.flashPrice}>{formatPriceFromRaw(deal.price)}</Text>
                    <Text style={styles.flashOldPrice}>{formatPriceFromRaw(deal.oldPrice ?? "")}</Text>
                    <View style={styles.flashStatsRow}>
                      <Ionicons name="star" size={11} color="#E0B24D" />
                      <Text style={styles.flashStatsText}>{deal.rating.toFixed(1)}</Text>
                      <Text style={styles.flashSoldText}>({deal.ratingCount})</Text>
                    </View>
                  </View>
                  <Pressable
                    accessibilityRole="button"
                    style={styles.flashCartBtn}
                    onPress={(event) => { event.stopPropagation?.(); addTrackedProductToCart(deal); }}
                  >
                    <Ionicons name="bag-add-outline" size={17} color="#FFFFFF" />
                  </Pressable>
                </View>
                {deal.stock != null && deal.stock > 0 && deal.stock <= 10 ? (
                  <View style={styles.lowStockBadge}>
                    <Ionicons name="alert-circle" size={10} color="#EF4444" />
                    <Text style={styles.lowStockText}>Plus que {deal.stock} restant{deal.stock > 1 ? "s" : ""} !</Text>
                  </View>
                ) : null}
                <Animated.View style={[styles.flashDeliveryTag, {
                  opacity: deliveryAnim,
                  transform: [{ translateX: deliveryAnim.interpolate({ inputRange: [0, 1], outputRange: [-12, 0] }) }],
                }]}>
                  <Ionicons name="checkmark-circle" size={11} color="#10B981" />
                  <Text style={styles.flashDeliveryText}>Livraison gratuite</Text>
                </Animated.View>
              </WebSafeCard>
            );
          })}
        </ScrollView>
      </View> : null}

      {liveSessions.length > 0 ? <View style={[styles.section, styles.tightSection]}>
        <View style={styles.sectionHeaderRow}>
          <View style={styles.sectionTitleRow}>
            <View style={styles.liveRedDot} />
            <Text style={styles.sectionTitle}>Live Shopping</Text>
            <View style={styles.livePill}><Text style={styles.livePillText}>LIVE</Text></View>
          </View>
          <Pressable accessibilityRole="button" onPress={() => openTrackedLive()}>
            <Text style={styles.sectionLink}>Voir tout</Text>
          </Pressable>
        </View>
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.liveShoppingCarousel}>
          {liveSessions.map((session) => (
            <Pressable
              key={session.key}
              accessibilityRole="button"
              style={[styles.liveSessionCard, { width: liveCardWidth }]}
              onPress={() => openTrackedLive(session)}
            >
              {session.image
                ? <Image source={{ uri: session.image }} style={styles.liveSessionImage} resizeMode="cover" />
                : <View style={[styles.liveSessionImage, { backgroundColor: isDark ? "#181822" : "#F5F5F5" }]} />}
              <View style={styles.liveSessionOverlay}>
                <View style={styles.liveSessionTopRow}>
                  <View style={styles.liveHostBadge}>
                    <Text numberOfLines={1} style={styles.liveHostBadgeText}>LIVE</Text>
                  </View>
                  <View style={styles.liveViewerBadge}>
                    <View style={styles.liveRedDot} />
                    <Text style={styles.liveHostViewers}>{session.viewers}</Text>
                  </View>
                </View>
                <View>
                  <Text style={styles.liveHostName} numberOfLines={1}>{session.name}</Text>
                  <Text style={styles.liveSessionSubtitle} numberOfLines={1}>{session.subtitle}</Text>
                </View>
              </View>
            </Pressable>
          ))}
        </ScrollView>
      </View> : null}

      <View style={[styles.section, styles.tightSection]}>
        <View style={styles.sectionHeaderRow}>
          <View style={styles.sectionTitleRow}>
            <Ionicons name="person-circle-outline" size={18} color="#E4572E" />
            <Text style={styles.sectionTitle}>Recommandé pour vous</Text>
          </View>
          <Pressable accessibilityRole="button" onPress={onOpenStores}>
            <Text style={styles.sectionLink}>Voir tout</Text>
          </Pressable>
        </View>
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.recRow}>
          {(smartFeed?.sections?.recommended ?? []).map((rawProduct) => {
            const product = toHomeProduct(rawProduct);
            return (
              <Pressable key={product.id} accessibilityRole="button" style={styles.recCard} onPress={() => openTrackedProduct(product, "recommended")}>
                <View style={styles.recImageShell}>
                  {product.image ? <Image source={{ uri: resolvePublicMediaUrl(product.image) }} style={styles.recImage} resizeMode="cover" /> : null}
                  {product.discountLabel ? <View style={styles.recDiscountBadge}><Text style={styles.recDiscountText}>{product.discountLabel}</Text></View> : null}
                  <Pressable style={styles.recWishlistBtn} onPress={(e) => { e.stopPropagation?.(); toggleTrackedFavorite(product); }}>
                    <Ionicons name={favoritesCtx.isFavorite(product.id) ? "heart" : "heart-outline"} size={13} color={favoritesCtx.isFavorite(product.id) ? "#E4572E" : (isDark ? "#F8FAFC" : "#636366")} />
                  </Pressable>
                </View>
                <Text numberOfLines={2} style={styles.recProductName}>{product.title}</Text>
                <View style={styles.recPriceRow}>
                  <Text style={styles.recPrice}>{formatPriceFromRaw(product.price)}</Text>
                  {product.oldPrice ? <Text style={styles.recOldPrice}>{formatPriceFromRaw(product.oldPrice)}</Text> : null}
                  <Pressable style={styles.recCartBtnInline} onPress={(e) => { e.stopPropagation?.(); addTrackedProductToCart(product); }}>
                    <Ionicons name="bag-add-outline" size={14} color="#FFFFFF" />
                  </Pressable>
                </View>
              </Pressable>
            );
          })}
        </ScrollView>
      </View>

      <View style={[styles.section, styles.tightSection]}>
        <View style={styles.sectionHeaderRow}>
          <View style={styles.trendTitleBlock}>
            <Text style={styles.trendTitleEyebrow}>POPULAIRE EN CE MOMENT</Text>
            <View style={styles.sectionTitleRow}>
              <Ionicons name="trending-up" size={16} color="#E4572E" />
              <Text style={styles.sectionTitle}>Sélection du Moment</Text>
            </View>
          </View>
          <Pressable accessibilityRole="button" onPress={() => setSelectedCategory("all")}>
            <Text style={styles.sectionLink}>{t("common.viewAll")}</Text>
          </Pressable>
        </View>
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.categoryTabsRow}>
          {dynamicCategories.map((tab) => {
            const isActive = selectedCategory === tab.key;
            return (
              <Pressable
                key={tab.key}
                accessibilityRole="button"
                onPress={() => {
                  setSelectedCategory(tab.key);
                  setSearchResults(null);
                  onSearchChange("");
                }}
                style={[styles.categoryTab, isActive ? styles.categoryTabActive : null]}
              >
                <View style={[styles.categoryTabIconWrap, isActive ? styles.categoryTabIconWrapActive : null]}>
                  <Ionicons
                    name={tab.icon}
                    size={14}
                    color={isActive ? "#D4A017" : "#94A3B8"}
                    style={styles.categoryTabIcon}
                  />
                </View>
                <Text numberOfLines={1} style={[styles.categoryTabText, isActive ? styles.categoryTabTextActive : null]}>
                  {tab.label}
                </Text>
              </Pressable>
            );
          })}
        </ScrollView>
      </View>

      <View style={[styles.section, styles.productGridSection]}>
        {search.trim() ? (
          <View style={styles.sectionHeaderRow}>
            <View style={styles.sectionTitleRow}>
              <Text style={styles.sectionTitle}>{`Résultats pour Â« ${search.trim()} Â»`}</Text>
            </View>
          </View>
        ) : null}

        <Animated.View
          style={[
            styles.productGrid,
            isDesktopLayout ? styles.productGridDesktop : null,
            {
              opacity: trendTransition,
              transform: [{ translateY: trendTransition.interpolate({ inputRange: [0.72, 1], outputRange: [8, 0] }) }],
            },
          ]}
        >
          {visibleProducts.map((product) => (
            <WebSafeCard
              key={product.id}
              onPress={() => openTrackedProduct(product, search.trim() ? "search_result" : "popular")}
              style={[styles.productCard, { width: productCardWidth }]}
            >
              <View style={styles.productImageShell}>
                {product.image ? <Image source={{ uri: product.image }} style={styles.productImage} resizeMode="cover" /> : <Ionicons name="image-outline" size={30} color="#64748B" />}
                {Number(product.discountPercent ?? 0) > 0 ? (
                  <View style={styles.productDiscountBadge}>
                    <Text style={styles.productDiscountBadgeText}>{product.discountLabel}</Text>
                  </View>
                ) : null}
                <Pressable
                  accessibilityRole="button"
                  style={styles.productWishlistBtn}
                  onPress={(e) => { e.stopPropagation?.(); toggleTrackedFavorite(product); }}
                >
                  <Ionicons
                    name={favoritesCtx.isFavorite(product.id) ? "heart" : "heart-outline"}
                    size={13}
                    color={favoritesCtx.isFavorite(product.id) ? "#E4572E" : (isDark ? "#F8FAFC" : "#636366")}
                  />
                </Pressable>
              </View>

              <Text numberOfLines={2} style={styles.productName}>{product.title.replace(/\n/g, " ")}</Text>

              {product.stock != null && product.stock > 0 && product.stock <= 10 ? (
                <View style={styles.lowStockBadge}>
                  <Ionicons name="alert-circle" size={10} color="#EF4444" />
                  <Text style={styles.lowStockText}>Plus que {product.stock} restant{product.stock > 1 ? "s" : ""} !</Text>
                </View>
              ) : null}

              <View style={styles.productRatingRow}>
                <Ionicons name="star" size={10} color="#D4A017" />
                <Text style={styles.productRatingText}>{product.rating.toFixed(1)}</Text>
                <Text style={styles.productRatingMuted}> · {product.soldLabel}</Text>
              </View>

              <View style={styles.productBottomRow}>
                <View style={styles.productPriceCol}>
                  <Text style={styles.productPrice}>{formatPriceFromRaw(product.price)}</Text>
                  {product.oldPrice ? <Text style={styles.productOldPrice}>{formatPriceFromRaw(product.oldPrice)}</Text> : null}
                </View>
                <Pressable
                  accessibilityRole="button"
                  style={styles.productAddBtn}
                  onPress={(event) => { event.stopPropagation?.(); addTrackedProductToCart(product); }}
                >
                  <Ionicons name="add" size={16} color="#F8FAFC" />
                </Pressable>
              </View>
            </WebSafeCard>
          ))}
        </Animated.View>

        {!homeLoading && visibleProducts.length === 0 ? (
          <View style={styles.productEmptyState}>
            <Ionicons name="search-outline" size={24} color="#64748B" />
            <Text style={styles.productEmptyTitle}>Aucun produit à afficher</Text>
            <Text style={styles.productEmptyText}>Essayez un autre mot, une catégorie ou le scan par image.</Text>
          </View>
        ) : null}

        {loadingMoreProducts ? (
          <View style={styles.productLoadState}>
            <ActivityIndicator size="small" color="#E4572E" />
            <Text style={styles.productLoadStateText}>Loading more products...</Text>
          </View>
        ) : null}

        {!canLoadMoreProducts && visibleProducts.length > 0 ? <Text style={styles.productEndText}>Tous les produits disponibles sont affichés.</Text> : null}
      </View>

      </View>
      </View>
      </ScrollView>
    </>
  );
}

function makeStyles(themeMode: ThemeMode, topInset: number) {
  const isDark = themeMode !== "light";
  const palette = isDark ? {
    page: "#0B0B0F",
    surface: "#101018",
    surfaceAlt: "#181822",
    border: "#22222C",
    text: "#FFFFFF",
    textMuted: "#8A8A96",
    textSoft: "#C8C8D2",
    imageBg: "#101018",
    stickyBg: "#0B0B0F",
    searchBg: "#101018",
    searchBorder: "#22222C",
    headerIconColor: "#FFFFFF",
    shortcutsBg: "#101018",
    shortcutsBorder: "#22222C",
  } : {
    page: "#FFFFFF",
    surface: "#FFFFFF",
    surfaceAlt: "#F5F5F5",
    border: "rgba(0,0,0,0.07)",
    text: "#1A1A1A",
    textMuted: "#636366",
    textSoft: "#8E8E93",
    imageBg: "#F5F5F5",
    stickyBg: "#FFFFFF",
    searchBg: "#F5F5F5",
    searchBorder: "rgba(0,0,0,0.09)",
    headerIconColor: "#1A1A1A",
    shortcutsBg: "#FFFFFF",
    shortcutsBorder: "rgba(0,0,0,0.07)",
  };

  return StyleSheet.create({
    page: {
      flex: 1,
      backgroundColor: palette.page,
    },
    content: {
      paddingBottom: 28,
    },
    fixedHeader: {
      position: "absolute",
      top: 0,
      left: 0,
      right: 0,
      zIndex: 24,
      backgroundColor: palette.stickyBg,
      paddingBottom: 2,
    },
    fixedHeaderDesktop: {
      borderBottomWidth: 1,
      borderBottomColor: "rgba(148,163,184,0.10)",
    },
    stickyHeaderCard: {
      paddingHorizontal: 12,
      paddingTop: Math.max(topInset + 2, 8),
      paddingBottom: 4,
      backgroundColor: palette.stickyBg,
      borderBottomWidth: StyleSheet.hairlineWidth,
      borderBottomColor: isDark ? "rgba(255,255,255,0.06)" : "rgba(0,0,0,0.08)",
    },
    stickyHeaderCardDesktop: {
      paddingHorizontal: DESKTOP_PAGE_GUTTER,
      paddingBottom: 8,
      position: "relative",
    },
    topRow: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "space-between",
      gap: 8,
    },
    topRowDesktop: {
      justifyContent: "flex-start",
      minHeight: 42,
    },
    headerBrandBlock: {
      flex: 1,
      alignItems: "flex-start",
      justifyContent: "center",
    },
    headerBrandBlockDesktop: {
      flex: 0,
      width: 128,
      marginRight: 10,
    },
    desktopMenuButton: {
      width: 34,
      height: 34,
      borderRadius: 10,
      alignItems: "center",
      justifyContent: "center",
      marginRight: 2,
      backgroundColor: "rgba(148,163,184,0.07)",
      borderWidth: 1,
      borderColor: "rgba(148,163,184,0.12)",
    },
    brandLogo: {
      width: 96,
      height: 20,
    },
    brandTagline: {
      marginTop: -2,
      color: "#D4A017",
      fontSize: 10,
      fontWeight: "400",
      letterSpacing: 0.2,
    },
    headerActions: {
      flexDirection: "row",
      alignItems: "center",
      gap: 6,
    },
    headerActionsDesktop: {
      marginLeft: "auto",
    },
    headerActionBtn: {
      width: 32,
      height: 32,
      borderRadius: 10,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: palette.surface,
      borderWidth: 1,
      borderColor: palette.border,
    },
    headerCurrencyRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 3,
      marginHorizontal: 2,
    },
    headerCurrencyChip: {
      minWidth: 36,
      height: 26,
      borderRadius: 8,
      paddingHorizontal: 7,
      flexDirection: "row",
      gap: 3,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: palette.surface,
      borderWidth: 1,
      borderColor: palette.border,
    },
    headerCurrencyChipActive: {
      backgroundColor: "rgba(228,87,46,0.16)",
      borderColor: "rgba(228,87,46,0.30)",
    },
    headerCurrencyChipText: {
      color: palette.textMuted,
      fontSize: 8.5,
      fontWeight: "500",
      letterSpacing: 0.2,
    },
    headerCurrencyChipTextActive: {
      color: palette.text,
    },
    vipBtn: {
      height: 44,
      minWidth: 70,
      borderRadius: 14,
      alignItems: "center",
      justifyContent: "center",
      paddingHorizontal: 16,
      backgroundColor: "rgba(214,167,79,0.08)",
      borderWidth: 1.5,
      borderColor: "rgba(214,167,79,0.72)",
    },
    vipBtnText: {
      color: "#D6A74F",
      fontSize: 14,
      fontWeight: "500",
      letterSpacing: 0.4,
    },
    searchShell: {
      minHeight: 42,
      borderRadius: 12,
      paddingLeft: 14,
      paddingRight: 8,
      flexDirection: "row",
      alignItems: "center",
      gap: 6,
      marginTop: 6,
      backgroundColor: palette.searchBg,
      borderWidth: 1,
      borderColor: palette.searchBorder,
    },
    searchShellDesktop: {
      position: "absolute",
      top: 8,
      left: DESKTOP_SIDEBAR_WIDTH + 28,
      right: 220,
      minHeight: 40,
      marginTop: 0,
    },
    searchInput: {
      flex: 1,
      color: palette.text,
      fontSize: 13,
      paddingVertical: 0,
    },
    searchActionsWrap: {
      flexDirection: "row",
      alignItems: "center",
      gap: 5,
    },
    searchUtilityBtn: {
      width: 30,
      height: 30,
      borderRadius: 9,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "rgba(148,163,184,0.08)",
      borderWidth: 1,
      borderColor: "rgba(148,163,184,0.14)",
    },
    searchVoiceBtn: {
      backgroundColor: "rgba(228,87,46,0.10)",
      borderColor: "rgba(228,87,46,0.20)",
    },
    searchScannerBtn: {
      backgroundColor: "rgba(228,87,46,0.10)",
      borderColor: "rgba(228,87,46,0.20)",
    },
    searchSubmitBtn: {
      backgroundColor: "#E4572E",
      borderColor: "#E4572E",
    },
    searchSuggestions: {
      marginTop: 5,
      overflow: "hidden",
      borderRadius: 10,
      backgroundColor: palette.surface,
      borderWidth: 1,
      borderColor: palette.border,
    },
    searchSuggestionsDesktop: {
      marginLeft: DESKTOP_SIDEBAR_WIDTH + 28,
      marginRight: 202,
      marginTop: 8,
    },
    searchSuggestionRow: {
      minHeight: 44,
      paddingHorizontal: 11,
      flexDirection: "row",
      alignItems: "center",
      gap: 8,
      borderBottomWidth: StyleSheet.hairlineWidth,
      borderBottomColor: "rgba(148,163,184,0.12)",
    },
    searchSuggestionText: {
      color: palette.text,
      fontSize: 11,
      fontWeight: "400",
    },
    searchSuggestionThumb: {
      width: 34,
      height: 34,
      borderRadius: 6,
      overflow: "hidden",
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: palette.imageBg,
    },
    searchSuggestionImage: { width: "100%", height: "100%", resizeMode: "cover" },
    searchSuggestionBody: { flex: 1, minWidth: 0 },
    searchSuggestionMeta: { color: "#64748B", fontSize: 9.5, marginTop: 2 },
    searchMessage: {
      marginTop: 5,
      color: "#C8C8D2",
      fontSize: 9.5,
      fontWeight: "400",
      textAlign: "center",
    },
    notificationBadge: {
      position: "absolute",
      top: -2,
      right: -2,
      minWidth: 14,
      height: 14,
      borderRadius: 7,
      paddingHorizontal: 2,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "#E4572E",
    },
    notificationBadgeText: {
      color: "#F8FAFC",
      fontSize: 8,
      fontWeight: "500",
    },
    microChipRow: {
      flexDirection: "row",
      gap: 5,
      paddingTop: 4,
      justifyContent: "space-between",
    },
    microChip: {
      flex: 1,
      minHeight: 26,
      borderRadius: 9,
      paddingHorizontal: 6,
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "center",
      gap: 5,
      backgroundColor: palette.surface,
      borderWidth: 1,
      borderColor: palette.border,
    },
    microChipText: {
      color: palette.textMuted,
      fontSize: 8.5,
      fontWeight: "500",
      flex: 1,
    },
    microChipValue: {
      color: palette.text,
      fontSize: 8.5,
      fontWeight: "500",
    },
    homeBody: {
      width: "100%",
    },
    homeBodyDesktop: {
      flexDirection: "row",
      alignItems: "flex-start",
      paddingHorizontal: DESKTOP_PAGE_GUTTER,
      gap: DESKTOP_PAGE_GUTTER,
    },
    homeMain: {
      flex: 1,
      minWidth: 0,
    },
    categorySidebar: {
      width: DESKTOP_SIDEBAR_WIDTH,
      marginTop: 12,
      borderRadius: 14,
      overflow: "hidden",
      backgroundColor: palette.surfaceAlt,
      borderWidth: 1,
      borderColor: palette.border,
    },
    categorySidebarHeader: {
      minHeight: 44,
      paddingHorizontal: 13,
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "space-between",
      borderBottomWidth: 1,
      borderBottomColor: "rgba(148,163,184,0.12)",
    },
    categorySidebarTitle: {
      color: "#E4572E",
      fontSize: 11.5,
      fontWeight: "500",
    },
    categorySidebarRow: {
      minHeight: 40,
      paddingHorizontal: 11,
      flexDirection: "row",
      alignItems: "center",
      gap: 8,
      borderBottomWidth: StyleSheet.hairlineWidth,
      borderBottomColor: "rgba(148,163,184,0.08)",
    },
    categorySidebarRowActive: {
      backgroundColor: "rgba(228,87,46,0.10)",
    },
    categorySidebarIcon: {
      width: 24,
      alignItems: "center",
    },
    categorySidebarLabel: {
      flex: 1,
      color: palette.textSoft,
      fontSize: 10.5,
      fontWeight: "400",
    },
    categorySidebarLabelActive: {
      color: palette.text,
    },
    categorySidebarAll: {
      minHeight: 45,
      paddingHorizontal: 13,
      flexDirection: "row",
      alignItems: "center",
      gap: 9,
    },
    categorySidebarAllText: {
      color: palette.text,
      fontSize: 10.5,
      fontWeight: "500",
    },
    section: {
      paddingHorizontal: 12,
      marginTop: 14,
    },
    homeLoadingState: {
      minHeight: 54,
      marginHorizontal: 12,
      marginTop: 10,
      borderRadius: 12,
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "center",
      gap: 8,
      backgroundColor: palette.surface,
      borderWidth: 1,
      borderColor: palette.border,
    },
    homeLoadingText: {
      color: palette.textMuted,
      fontSize: 10.5,
      fontWeight: "400",
    },
    heroSection: {
      marginTop: 7,
    },
    desktopTrustSection: {
      marginTop: 12,
    },
    tightSection: {
      marginTop: 12,
    },
    discoverySection: {
      marginTop: 16,
    },
    discoveryTitleWrap: {
      flex: 1,
      flexDirection: "row",
      alignItems: "center",
      gap: 8,
    },
    discoveryIconWrap: {
      width: 30,
      height: 30,
      borderRadius: 9,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "rgba(228,87,46,0.10)",
    },
    discoveryTitleCopy: {
      flex: 1,
    },
    discoverySubtitle: {
      marginTop: 2,
      color: palette.textMuted,
      fontSize: 9,
      lineHeight: 12,
    },
    discoveryRail: {
      gap: 9,
      paddingRight: 12,
      paddingBottom: 2,
    },
    discoveryCard: {
      width: 134,
      padding: 6,
      borderRadius: 12,
      backgroundColor: palette.surface,
      borderWidth: 1,
      borderColor: "rgba(0,0,0,0.06)",
      shadowColor: "#000000",
      shadowOffset: { width: 0, height: 1 },
      shadowOpacity: 0.05,
      shadowRadius: 3,
      elevation: 1,
    },
    discoveryImageShell: {
      height: 96,
      borderRadius: 8,
      overflow: "hidden",
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: palette.imageBg,
    },
    discoveryImage: {
      width: "100%",
      height: "100%",
    },
    discoveryDiscountBadge: {
      position: "absolute",
      top: 6,
      left: 6,
      borderRadius: 5,
      paddingHorizontal: 5,
      paddingVertical: 2,
      backgroundColor: "#D4A017",
    },
    discoveryDiscountText: {
      color: "#1F1300",
      fontSize: 7.5,
      fontWeight: "500",
    },
    discoveryShop: {
      marginTop: 7,
      color: "#E4572E",
      fontSize: 8,
      fontWeight: "500",
    },
    discoveryProductName: {
      minHeight: 31,
      marginTop: 3,
      color: palette.text,
      fontSize: 10.5,
      lineHeight: 14,
      fontWeight: "500",
    },
    discoveryPriceRow: {
      marginTop: 6,
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "space-between",
    },
    discoveryPrice: {
      flex: 1,
      color: "#D4A017",
      fontSize: 10.5,
      fontWeight: "500",
    },
    discoveryReason: {
      marginTop: 4,
      color: palette.textSoft,
      fontSize: 7.5,
    },
    heroScrollContent: {
      paddingRight: 8,
      paddingLeft: 2,
    },
    heroCard: {
      height: 224,
      borderRadius: 16,
      overflow: "hidden",
      marginRight: 10,
      backgroundColor: palette.surfaceAlt,
    },
    heroCardDesktop: {
      height: 286,
      borderRadius: 18,
    },
    heroGradient: {
      flex: 1,
      flexDirection: "row",
      alignItems: "stretch",
      paddingHorizontal: 16,
      paddingVertical: 16,
    },
    heroGradientDesktop: {
      paddingHorizontal: 32,
      paddingVertical: 24,
    },
    heroCopy: {
      flex: 1,
      justifyContent: "center",
      paddingRight: 10,
      zIndex: 2,
    },
    heroTagChip: {
      alignSelf: "flex-start",
      borderRadius: 9,
      paddingHorizontal: 8,
      paddingVertical: 4,
      backgroundColor: "rgba(228,87,46,0.12)",
      borderWidth: 1,
      borderColor: "rgba(228,87,46,0.20)",
    },
    heroTagChipText: {
      color: "#C8C8D2",
      fontSize: 10,
      fontWeight: "500",
      letterSpacing: 0.5,
    },
    heroTitle: {
      marginTop: 10,
      color: "#F8FAFC",
      fontSize: 20,
      lineHeight: 23,
      fontWeight: "500",
    },
    heroAccentTitle: {
      color: "#D4A017",
      fontSize: 20,
      lineHeight: 23,
      fontWeight: "500",
    },
    heroSubtitle: {
      maxWidth: 148,
      marginTop: 7,
      color: palette.textMuted,
      fontSize: 11.5,
      lineHeight: 16,
      fontWeight: "400",
    },
    heroCta: {
      alignSelf: "flex-start",
      marginTop: 12,
      flexDirection: "row",
      alignItems: "center",
      gap: 7,
      borderRadius: 999,
      paddingHorizontal: 12,
      paddingVertical: 7,
      backgroundColor: "#D4A017",
    },
    heroCtaText: {
      color: "#24160A",
      fontSize: 11.5,
      fontWeight: "500",
    },
    heroVisualWrap: {
      width: 124,
      justifyContent: "flex-end",
      alignItems: "flex-end",
      position: "relative",
    },
    heroVisualWrapDesktop: {
      width: "48%",
      minWidth: 280,
      alignItems: "stretch",
      justifyContent: "center",
    },
    heroGlowLarge: {
      position: "absolute",
      right: 4,
      bottom: 8,
      width: 112,
      height: 112,
      borderRadius: 56,
      backgroundColor: "rgba(228,87,46,0.10)",
    },
    heroGlowSmall: {
      position: "absolute",
      right: 52,
      top: 34,
      width: 54,
      height: 54,
      borderRadius: 27,
      backgroundColor: "rgba(228,87,46,0.08)",
    },
    heroVisualImage: {
      width: 130,
      height: 168,
      marginRight: -4,
      marginBottom: -2,
    },
    heroVisualImageDesktop: {
      width: "100%",
      height: "100%",
      marginRight: 0,
      marginBottom: 0,
    },
    heroCountdownRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 5,
      marginTop: 10,
      flexWrap: "wrap",
    },
    heroCountdownBox: {
      alignItems: "center",
      minWidth: 32,
      backgroundColor: "rgba(255,255,255,0.13)",
      borderRadius: 8,
      paddingHorizontal: 5,
      paddingVertical: 4,
    },
    heroCountdownNum: {
      color: "#F8FAFC",
      fontSize: 15,
      fontWeight: "500",
      lineHeight: 17,
    },
    heroCountdownLbl: {
      color: "#94A3B8",
      fontSize: 7,
      fontWeight: "400",
      marginTop: 1,
    },
    heroCountdownSep: {
      color: "#CBD5E1",
      fontSize: 14,
      fontWeight: "500",
      marginBottom: 10,
    },
    heroOffBadge: {
      position: "absolute",
      top: 8,
      right: 8,
      width: 44,
      height: 44,
      borderRadius: 22,
      backgroundColor: "#DC2626",
      alignItems: "center",
      justifyContent: "center",
      zIndex: 5,
    },
    heroOffBadgeTop: {
      color: "#FECACA",
      fontSize: 5.5,
      fontWeight: "500",
      letterSpacing: 0.3,
    },
    heroOffBadgeMain: {
      color: "#FFFFFF",
      fontSize: 13,
      fontWeight: "500",
      lineHeight: 14,
    },
    heroOffBadgeSub: {
      color: "#FECACA",
      fontSize: 7,
      fontWeight: "500",
    },
    heroDots: {
      flexDirection: "row",
      justifyContent: "center",
      gap: 7,
      marginTop: 12,
    },
    heroDot: {
      width: 8,
      height: 7,
      borderRadius: 4,
      backgroundColor: isDark ? "rgba(255,255,255,0.18)" : "rgba(0,0,0,0.14)",
    },
    heroDotActive: {
      width: 18,
      backgroundColor: "#E4572E",
    },
    shortcutsCard: {
      borderRadius: 14,
      padding: 0,
      overflow: "hidden",
      backgroundColor: palette.surface,
      borderWidth: 1,
      borderColor: palette.border,
    },
    shortcutsRow: {
      flexDirection: "row",
      alignItems: "stretch",
    },
    shortcutBtn: {
      flex: 1,
      alignItems: "center",
      justifyContent: "center",
      paddingHorizontal: 4,
      paddingVertical: 8,
      backgroundColor: palette.surface,
    },
    shortcutIconWrap: {
      width: 34,
      height: 34,
      borderRadius: 11,
      alignItems: "center",
      justifyContent: "center",
      marginBottom: 0,
      position: "relative",
    },
    shortcutLivePill: {
      position: "absolute",
      top: -6,
      right: -8,
      borderRadius: 999,
      minWidth: 34,
      paddingHorizontal: 5,
      paddingVertical: 1,
      backgroundColor: "rgba(228,87,46,0.14)",
      borderWidth: 1,
      borderColor: "rgba(228,87,46,0.28)",
      alignItems: "center",
    },
    shortcutLivePillText: {
      color: "#FFFFFF",
      fontSize: 7.5,
      fontWeight: "500",
      letterSpacing: 0.2,
    },
    shortcutDivider: {
      width: 1,
      marginVertical: 20,
      backgroundColor: isDark ? "rgba(255,255,255,0.10)" : "rgba(0,0,0,0.08)",
    },
    shortcutTitle: {
      color: palette.text,
      fontSize: 10.5,
      fontWeight: "500",
      textAlign: "center",
    },
    shortcutSubtitle: {
      color: palette.textMuted,
      fontSize: 8.5,
      lineHeight: 10,
      textAlign: "center",
      marginTop: 2,
    },
    sectionHeaderRow: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "space-between",
      gap: 12,
      marginBottom: 10,
    },
    sectionTitleRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 6,
      flexShrink: 1,
    },
    sectionTitle: {
      color: palette.text,
      fontSize: 14,
      fontWeight: "500",
    },
    sectionTimer: {
      color: "#FFFFFF",
      fontSize: 10.5,
      fontWeight: "500",
      flexShrink: 1,
      backgroundColor: "rgba(228,87,46,0.14)",
      paddingHorizontal: 7,
      paddingVertical: 3,
      borderRadius: 7,
    },
    sectionLink: {
      color: "#E4572E",
      fontSize: 12,
      fontWeight: "500",
    },
    sectionIntro: {
      color: palette.textMuted,
      fontSize: 11,
      lineHeight: 15,
      marginTop: -5,
      marginBottom: 10,
    },
    flashTitleBlock: {
      flexDirection: "column",
      justifyContent: "center",
      gap: 2,
    },
    flashSectionBadge: {
      flexDirection: "row",
      alignItems: "center",
      gap: 3,
      alignSelf: "flex-start",
      backgroundColor: "#E4572E",
      borderRadius: 4,
      paddingHorizontal: 5,
      paddingVertical: 2,
    },
    flashSectionBadgeText: {
      color: "#FFFFFF",
      fontSize: 8,
      fontWeight: "500",
      letterSpacing: 0.8,
    },
    flashMainTitle: {
      color: palette.text,
      fontSize: 16,
      fontWeight: "500",
      letterSpacing: -0.3,
    },
    flashRow: {
      paddingRight: 16,
    },
    flashCard: {
      width: 148,
      borderRadius: 12,
      padding: 8,
      marginRight: 10,
      backgroundColor: palette.surface,
      borderWidth: StyleSheet.hairlineWidth,
      borderColor: palette.border,
      shadowColor: "#000000",
      shadowOffset: { width: 0, height: 2 },
      shadowOpacity: isDark ? 0 : 0.08,
      shadowRadius: 6,
      elevation: isDark ? 0 : 2,
    },
    flashImageShell: {
      height: 128,
      borderRadius: 12,
      overflow: "hidden",
      backgroundColor: palette.imageBg,
    },
    flashImage: {
      width: "100%",
      height: "100%",
    },
    flashDiscountPill: {
      position: "absolute",
      top: 6,
      left: 6,
      borderRadius: 6,
      paddingHorizontal: 5,
      paddingVertical: 2,
      backgroundColor: "#D4A017",
    },
    flashDiscountText: {
      color: "#FFFFFF",
      fontSize: 9,
      fontWeight: "500",
    },
    flashWishlistBtn: {
      position: "absolute",
      top: 8,
      right: 8,
      width: 26,
      height: 26,
      borderRadius: 13,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: isDark ? "rgba(7,11,20,0.82)" : "rgba(255,255,255,0.92)",
      shadowColor: "#000",
      shadowOffset: { width: 0, height: 1 },
      shadowOpacity: isDark ? 0 : 0.10,
      shadowRadius: 2,
      elevation: isDark ? 0 : 2,
    },
    flashBrand: {
      marginTop: 8,
      color: palette.textMuted,
      fontSize: 9,
      fontWeight: "400",
      letterSpacing: 0.3,
    },
    flashName: {
      marginTop: 3,
      minHeight: 26,
      color: palette.text,
      fontSize: 12,
      lineHeight: 15,
      fontWeight: "500",
    },
    flashFooter: {
      marginTop: 2,
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "space-between",
      gap: 8,
    },
    flashPriceCol: {
      flex: 1,
    },
    flashPrice: {
      color: "#D4A017",
      fontSize: 14.5,
      fontWeight: "500",
    },
    flashOldPrice: {
      color: palette.textSoft,
      fontSize: 10.5,
      fontWeight: "400",
      textDecorationLine: "line-through",
    },
    flashStatsRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 4,
      marginTop: 6,
      flexWrap: "wrap",
    },
    flashStatsText: {
      color: "#FFFFFF",
      fontSize: 11,
      fontWeight: "400",
    },
    flashSoldText: {
      color: palette.textSoft,
      fontSize: 11,
      fontWeight: "400",
    },
    flashCartBtn: {
      width: 32,
      height: 32,
      borderRadius: 11,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "#E4572E",
    },
    liveShoppingCard: {
      borderRadius: 14,
      paddingHorizontal: 11,
      paddingVertical: 10,
      gap: 8,
      overflow: "hidden",
    },
    liveShoppingHeader: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "space-between",
      gap: 10,
    },
    liveShoppingCopy: {
      flex: 1,
    },
    liveShoppingTitleRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 8,
    },
    liveShoppingTitle: {
      color: "#F8FAFC",
      fontSize: 13,
      fontWeight: "500",
    },
    liveShoppingSubtitle: {
      marginTop: 6,
      color: "#94A3B8",
      fontSize: 9.5,
      lineHeight: 12,
      fontWeight: "400",
    },
    liveShoppingBtn: {
      alignSelf: "flex-start",
      marginTop: 8,
      borderRadius: 999,
      paddingHorizontal: 10,
      paddingVertical: 6,
      backgroundColor: "#E4572E",
    },
    liveShoppingBtnText: {
      color: "#F8FAFC",
      fontSize: 11,
      fontWeight: "500",
    },
    liveShoppingCarousel: {
      flexDirection: "row",
      gap: 8,
      paddingRight: 8,
    },
    liveSessionCard: {
      width: 118,
      height: 154,
      borderRadius: 14,
      overflow: "hidden",
      backgroundColor: palette.surfaceAlt,
    },
    liveSessionImage: {
      width: "100%",
      height: "100%",
    },
    liveSessionOverlay: {
      ...StyleSheet.absoluteFillObject,
      justifyContent: "space-between",
      padding: 9,
      backgroundColor: "rgba(7,11,20,0.26)",
    },
    liveSessionTopRow: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "space-between",
    },
    liveHostBadge: {
      borderRadius: 999,
      minWidth: 30,
      paddingHorizontal: 5,
      paddingVertical: 1,
      backgroundColor: "#E4572E",
      alignItems: "center",
      justifyContent: "center",
    },
    liveHostBadgeText: {
      color: "#FFFFFF",
      fontSize: 7.4,
      fontWeight: "500",
    },
    liveHostViewers: {
      color: "#F8FAFC",
      fontSize: 9,
      fontWeight: "500",
      backgroundColor: "rgba(7,11,20,0.48)",
      paddingHorizontal: 6,
      paddingVertical: 3,
      borderRadius: 999,
    },
    liveHostName: {
      color: "#F8FAFC",
      fontSize: 10,
      fontWeight: "500",
    },
    liveSessionSubtitle: {
      marginTop: 3,
      color: "#E2E8F0",
      fontSize: 9,
      fontWeight: "400",
    },
    liveShoppingArrow: {
      width: 28,
      height: 28,
      borderRadius: 14,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: isDark ? "rgba(248,250,252,0.08)" : "rgba(0,0,0,0.06)",
    },
    trustBar: {
      borderRadius: 16,
      paddingHorizontal: 8,
      paddingVertical: 8,
      backgroundColor: palette.surface,
      borderWidth: 1,
      borderColor: palette.border,
      flexDirection: "row",
      alignItems: "stretch",
      justifyContent: "space-between",
      flexWrap: "wrap",
      rowGap: 8,
    },
    trustBarDesktop: {
      flexWrap: "nowrap",
      paddingHorizontal: 12,
      paddingVertical: 9,
    },
    trustItem: {
      width: "48%",
      flexDirection: "row",
      alignItems: "center",
      gap: 6,
      paddingHorizontal: 4,
      minWidth: 0,
    },
    trustItemDesktop: {
      flex: 1,
      width: undefined,
      paddingHorizontal: 8,
    },
    trustIconWrap: {
      width: 28,
      height: 28,
      borderRadius: 10,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "rgba(228,87,46,0.10)",
    },
    trustCopy: {
      flex: 1,
    },
    trustTitle: {
      color: palette.text,
      fontSize: 10,
      fontWeight: "500",
    },
    trustSubtitle: {
      marginTop: 3,
      color: palette.textMuted,
      fontSize: 9,
      fontWeight: "400",
    },
    trustDivider: {
      width: 1,
      backgroundColor: isDark ? "rgba(255,255,255,0.10)" : "rgba(0,0,0,0.08)",
      marginVertical: 4,
    },
    boutiqueRow: {
      paddingRight: 16,
    },
    boutiqueCard: {
      width: 178,
      borderRadius: 14,
      padding: 10,
      marginRight: 10,
      backgroundColor: palette.surface,
      borderWidth: 1,
      borderColor: palette.border,
    },
    boutiqueTopRow: {
      flexDirection: "row",
      alignItems: "flex-start",
      justifyContent: "space-between",
    },
    boutiqueLogoBox: {
      width: 52,
      height: 52,
      borderRadius: 16,
      alignItems: "center",
      justifyContent: "center",
    },
    boutiqueLogoText: {
      color: "#FFFFFF",
      fontSize: 18,
      fontWeight: "500",
    },
    boutiqueLogoImage: {
      width: "100%",
      height: "100%",
    },
    boutiqueHeartBtn: {
      width: 30,
      height: 30,
      borderRadius: 15,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: isDark ? "rgba(255,255,255,0.08)" : "rgba(0,0,0,0.05)",
      borderWidth: isDark ? 0 : 1,
      borderColor: "rgba(0,0,0,0.07)",
    },
    boutiqueNameRow: {
      marginTop: 10,
      flexDirection: "row",
      alignItems: "center",
      gap: 5,
    },
    boutiqueName: {
      flex: 1,
      color: palette.text,
      fontSize: 13,
      fontWeight: "500",
    },
    boutiqueMetaLine: {
      marginTop: 5,
      flexDirection: "row",
      alignItems: "center",
      gap: 4,
    },
    boutiqueMetaText: {
      color: palette.text,
      fontSize: 11,
      fontWeight: "400",
    },
    boutiqueMutedText: {
      color: palette.textMuted,
      fontSize: 11,
      fontWeight: "400",
    },
    boutiqueStatusRow: {
      marginTop: 8,
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "space-between",
    },
    boutiqueStatus: {
      color: "#5BE36A",
      fontSize: 11,
      fontWeight: "500",
    },
    boutiqueDistance: {
      color: palette.textSoft,
      fontSize: 11,
      fontWeight: "400",
    },
    brandCarouselRow: {
      paddingRight: 16,
    },
    brandCarouselCard: {
      width: 146,
      height: 84,
      marginRight: 10,
    },
    brandCarouselInner: {
      flex: 1,
      borderRadius: 14,
      paddingHorizontal: 14,
      paddingVertical: 12,
      justifyContent: "space-between",
    },
    brandCarouselName: {
      color: "#FFFFFF",
      fontSize: 20,
      fontWeight: "500",
      letterSpacing: 0.8,
    },
    brandCarouselSubtitle: {
      color: "rgba(255,255,255,0.68)",
      fontSize: 11,
      fontWeight: "400",
    },
    categoryTabsRow: {
      paddingRight: 12,
      paddingBottom: 2,
    },
    categoryTab: {
      width: 62,
      minHeight: 48,
      borderRadius: 11,
      paddingHorizontal: 4,
      paddingVertical: 5,
      marginRight: 6,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: palette.surface,
      borderWidth: 1,
      borderColor: palette.border,
    },
    categoryTabActive: {
      backgroundColor: palette.surfaceAlt,
      borderColor: "rgba(212,160,23,0.42)",
    },
    categoryTabIconWrap: {
      width: 22,
      height: 22,
      borderRadius: 7,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "rgba(148,163,184,0.08)",
      marginBottom: 4,
    },
    categoryTabIconWrapActive: {
      backgroundColor: "rgba(228,87,46,0.12)",
    },
    categoryTabIcon: {
      marginTop: 0,
    },
    categoryTabText: {
      color: palette.textMuted,
      fontSize: 8.5,
      lineHeight: 11,
      fontWeight: "500",
      textAlign: "center",
    },
    categoryTabTextActive: {
      color: palette.text,
    },
    productGridSection: {
      marginTop: 16,
    },
    productLoadState: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "center",
      gap: 8,
      paddingTop: 16,
    },
    productEmptyState: {
      minHeight: 120,
      borderRadius: 14,
      alignItems: "center",
      justifyContent: "center",
      padding: 18,
      backgroundColor: palette.surface,
      borderWidth: 1,
      borderColor: palette.border,
    },
    productEmptyTitle: {
      marginTop: 8,
      color: palette.text,
      fontSize: 13,
      fontWeight: "500",
    },
    productEmptyText: {
      marginTop: 4,
      color: palette.textMuted,
      fontSize: 9.5,
      lineHeight: 14,
      textAlign: "center",
    },
    productLoadStateText: {
      color: palette.textMuted,
      fontSize: 12,
      fontWeight: "400",
    },
    productEndText: {
      color: palette.textSoft,
      fontSize: 12,
      fontWeight: "400",
      textAlign: "center",
      paddingTop: 16,
    },
    productGrid: {
      flexDirection: "row",
      flexWrap: "wrap",
      justifyContent: "space-between",
      rowGap: 12,
    },
    productGridDesktop: {
      justifyContent: "flex-start",
      columnGap: 10,
    },
    productCard: {
      borderRadius: 12,
      padding: 8,
      backgroundColor: palette.surface,
      borderWidth: StyleSheet.hairlineWidth,
      borderColor: palette.border,
      shadowColor: "#000000",
      shadowOffset: { width: 0, height: 2 },
      shadowOpacity: isDark ? 0 : 0.08,
      shadowRadius: 6,
      elevation: isDark ? 0 : 2,
    },
    officialBrandRow: {
      gap: 8,
      paddingRight: 12,
    },
    officialBrandCard: {
      minWidth: 118,
      height: 50,
      borderRadius: 11,
      paddingHorizontal: 14,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: palette.surfaceAlt,
      borderWidth: 1,
      borderColor: palette.border,
    },
    officialBrandName: {
      maxWidth: 116,
      color: "#F8FAFC",
      fontSize: 12,
      fontWeight: "500",
    },
    officialBrandCount: {
      marginTop: 3,
      color: "#64748B",
      fontSize: 8.5,
      fontWeight: "400",
    },
    footerTrustSection: {
      marginTop: 20,
      marginBottom: 8,
    },
    productImageShell: {
      height: 160,
      borderRadius: 13,
      overflow: "hidden",
      backgroundColor: palette.imageBg,
    },
    productImage: {
      width: "100%",
      height: "100%",
    },
    productDiscountBadge: {
      position: "absolute",
      top: 6,
      left: 6,
      borderRadius: 6,
      paddingHorizontal: 5,
      paddingVertical: 2,
      backgroundColor: "#D4A017",
    },
    productDiscountBadgeText: {
      color: "#F8FAFC",
      fontSize: 9,
      fontWeight: "500",
    },
    productContextBadge: {
      position: "absolute",
      left: 8,
      bottom: 8,
      maxWidth: "72%",
      minHeight: 22,
      borderRadius: 8,
      paddingHorizontal: 7,
      flexDirection: "row",
      alignItems: "center",
      gap: 4,
    },
    flashContextBadge: {
      left: 8,
      bottom: 8,
    },
    productContextBadgeText: {
      color: "#FFFFFF",
      fontSize: 8.5,
      fontWeight: "500",
      flexShrink: 1,
    },
    productContextBadge_pink: {
      backgroundColor: "#D81B60",
    },
    productContextBadge_gold: {
      backgroundColor: "#9A6B12",
    },
    productContextBadge_green: {
      backgroundColor: "#15803D",
    },
    productContextBadge_blue: {
      backgroundColor: "#0369A1",
    },
    productContextBadge_orange: {
      backgroundColor: "#C2410C",
    },
    productWishlistBtn: {
      position: "absolute",
      top: 8,
      right: 8,
      width: 26,
      height: 26,
      borderRadius: 13,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: isDark ? "rgba(7,11,20,0.72)" : "rgba(255,255,255,0.92)",
      shadowColor: "#000",
      shadowOffset: { width: 0, height: 1 },
      shadowOpacity: isDark ? 0 : 0.10,
      shadowRadius: 2,
      elevation: isDark ? 0 : 2,
    },
    productBrand: {
      marginTop: 10,
      color: palette.textSoft,
      fontSize: 9.5,
      fontWeight: "500",
      letterSpacing: 0.5,
    },
    productName: {
      marginTop: 4,
      minHeight: 34,
      color: palette.text,
      fontSize: 12.5,
      lineHeight: 16,
      fontWeight: "500",
    },
    productRatingRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 4,
      marginTop: 8,
    },
    productRatingText: {
      color: palette.text,
      fontSize: 11.5,
      fontWeight: "500",
    },
    productRatingMuted: {
      color: palette.textSoft,
      fontSize: 11,
      fontWeight: "400",
    },
    productBottomRow: {
      marginTop: 10,
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "space-between",
      gap: 8,
    },
    productPriceCol: {
      flex: 1,
    },
    productPrice: {
      color: "#D4A017",
      fontSize: 14,
      fontWeight: "500",
    },
    productOldPrice: {
      color: palette.textSoft,
      fontSize: 10,
      fontWeight: "400",
      textDecorationLine: "line-through",
    },
    productAddBtn: {
      width: 34,
      height: 34,
      borderRadius: 12,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "#E4572E",
    },
    flashTimerBadge: {
      flexDirection: "row",
      alignItems: "center",
      gap: 4,
      borderRadius: 8,
      paddingHorizontal: 8,
      paddingVertical: 4,
      backgroundColor: "#DC2626",
    },
    flashTimerBadgeText: {
      color: "#FFF",
      fontSize: 10,
      fontWeight: "500",
    },
    flashCardTimer: {
      position: "absolute",
      top: 8,
      left: "50%",
      transform: [{ translateX: -34 }],
      flexDirection: "row",
      alignItems: "center",
      gap: 3,
      borderRadius: 6,
      paddingHorizontal: 6,
      paddingVertical: 3,
      backgroundColor: "rgba(0,0,0,0.72)",
    },
    flashCardTimerText: {
      color: "#FFF",
      fontSize: 9,
      fontWeight: "500",
      letterSpacing: 0.3,
    },
    flashCardStats: {
      position: "absolute",
      bottom: 0,
      left: 0,
      right: 0,
      flexDirection: "row",
      justifyContent: "space-between",
      paddingHorizontal: 7,
      paddingVertical: 5,
      backgroundColor: "rgba(0,0,0,0.55)",
    },
    flashCardStatItem: {
      flexDirection: "row",
      alignItems: "center",
      gap: 3,
    },
    flashCardStatText: {
      color: "#E2E8F0",
      fontSize: 8.5,
      fontWeight: "400",
    },
    flashDeliveryTag: {
      flexDirection: "row",
      alignItems: "center",
      gap: 4,
      marginTop: 7,
    },
    flashDeliveryText: {
      color: "#10B981",
      fontSize: 10,
      fontWeight: "400",
    },
    lowStockBadge: {
      flexDirection: "row",
      alignItems: "center",
      gap: 3,
      marginTop: 5,
      backgroundColor: isDark ? "rgba(239,68,68,0.12)" : "rgba(239,68,68,0.08)",
      borderRadius: 5,
      paddingHorizontal: 5,
      paddingVertical: 3,
    },
    lowStockText: {
      color: "#EF4444",
      fontSize: 9.5,
      fontWeight: "500",
    },
    trendTitleBlock: {
      flexDirection: "column",
      gap: 1,
    },
    trendTitleEyebrow: {
      color: palette.textMuted,
      fontSize: 9,
      fontWeight: "500",
      letterSpacing: 0.8,
    },
    livePill: {
      borderRadius: 999,
      paddingHorizontal: 7,
      paddingVertical: 2,
      backgroundColor: "#E4572E",
    },
    livePillText: {
      color: "#FFF",
      fontSize: 8.5,
      fontWeight: "500",
      letterSpacing: 0.3,
    },
    liveRedDot: {
      width: 7,
      height: 7,
      borderRadius: 4,
      backgroundColor: "#EF4444",
    },
    liveViewerBadge: {
      flexDirection: "row",
      alignItems: "center",
      gap: 4,
      backgroundColor: "rgba(0,0,0,0.52)",
      borderRadius: 999,
      paddingHorizontal: 6,
      paddingVertical: 2,
    },
    recRow: {
      gap: 10,
      paddingRight: 12,
      paddingBottom: 2,
    },
    recCard: {
      width: 154,
      borderRadius: 12,
      padding: 8,
      backgroundColor: palette.surface,
      borderWidth: StyleSheet.hairlineWidth,
      borderColor: palette.border,
      shadowColor: "#000000",
      shadowOffset: { width: 0, height: 2 },
      shadowOpacity: isDark ? 0 : 0.08,
      shadowRadius: 6,
      elevation: isDark ? 0 : 2,
    },
    recImageShell: {
      height: 138,
      borderRadius: 10,
      overflow: "hidden",
      backgroundColor: palette.imageBg,
    },
    recImage: {
      width: "100%",
      height: "100%",
    },
    recTopBadge: {
      position: "absolute",
      top: 6,
      left: 0,
      right: 0,
      marginHorizontal: 6,
      borderRadius: 6,
      paddingHorizontal: 6,
      paddingVertical: 3,
      alignItems: "center",
    },
    recTopBadgeText: {
      color: "#FFF",
      fontSize: 8.5,
      fontWeight: "500",
    },
    recDiscountBadge: {
      position: "absolute",
      bottom: 6,
      left: 6,
      borderRadius: 5,
      paddingHorizontal: 5,
      paddingVertical: 2,
      backgroundColor: "#D4A017",
    },
    recDiscountText: {
      color: "#FFF",
      fontSize: 8.5,
      fontWeight: "500",
    },
    recWishlistBtn: {
      position: "absolute",
      top: 6,
      right: 6,
      width: 24,
      height: 24,
      borderRadius: 12,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: isDark ? "rgba(7,11,20,0.72)" : "rgba(255,255,255,0.92)",
      shadowColor: "#000",
      shadowOffset: { width: 0, height: 1 },
      shadowOpacity: isDark ? 0 : 0.08,
      shadowRadius: 2,
      elevation: isDark ? 0 : 2,
    },
    recCardStats: {
      flexDirection: "row",
      alignItems: "center",
      gap: 4,
      marginTop: 7,
    },
    recCardStatText: {
      color: "#64748B",
      fontSize: 9,
      fontWeight: "400",
    },
    recProductName: {
      marginTop: 4,
      color: palette.text,
      fontSize: 12,
      fontWeight: "500",
      lineHeight: 15,
    },
    recPriceRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 5,
      marginTop: 5,
    },
    recPrice: {
      color: "#D4A017",
      fontSize: 13,
      fontWeight: "500",
    },
    recOldPrice: {
      color: palette.textSoft,
      fontSize: 10,
      fontWeight: "400",
      textDecorationLine: "line-through",
    },
    recRatingRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 3,
      marginTop: 4,
    },
    recRatingText: {
      color: palette.text,
      fontSize: 10,
      fontWeight: "400",
    },
    recRatingCount: {
      color: "#64748B",
      fontSize: 10,
      fontWeight: "400",
    },
    recDeliveryRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 4,
      marginTop: 4,
    },
    recDeliveryText: {
      color: "#10B981",
      fontSize: 9.5,
      fontWeight: "400",
    },
    recCartBtn: {
      marginTop: 8,
      height: 30,
      borderRadius: 10,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "#E4572E",
    },
    recCartBtnInline: {
      width: 28,
      height: 28,
      borderRadius: 8,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "#E4572E",
    },
    brandLogoRow: {
      gap: 10,
      paddingRight: 12,
    },
    brandLogoCard: {
      minWidth: 72,
      height: 40,
      borderRadius: 12,
      alignItems: "center",
      justifyContent: "center",
      paddingHorizontal: 12,
      backgroundColor: palette.surface,
      borderWidth: 1,
      borderColor: palette.border,
    },
    brandLogoName: {
      color: palette.text,
      fontSize: 12,
      fontWeight: "500",
      letterSpacing: 0.3,
    },
    boutiqueVedetteRow: {
      gap: 10,
      paddingRight: 12,
    },
    boutiqueVedetteCard: {
      width: 106,
      alignItems: "center",
      borderRadius: 12,
      padding: 9,
      backgroundColor: palette.surface,
      borderWidth: 1,
      borderColor: palette.border,
    },
    boutiqueVedetteAvatarWrap: {
      width: 52,
      height: 52,
      borderRadius: 26,
      overflow: "hidden",
      position: "relative",
    },
    boutiqueVedetteAvatar: {
      width: "100%",
      height: "100%",
    },
    boutiqueVedetteVerifiedBadge: {
      position: "absolute",
      bottom: 0,
      right: 0,
      width: 16,
      height: 16,
      borderRadius: 8,
      backgroundColor: "#E4572E",
      alignItems: "center",
      justifyContent: "center",
      borderWidth: 1.5,
      borderColor: palette.surface,
    },
    boutiqueVedetteName: {
      marginTop: 7,
      color: palette.text,
      fontSize: 11,
      fontWeight: "500",
      textAlign: "center",
    },
    boutiqueVedetteRating: {
      flexDirection: "row",
      alignItems: "center",
      gap: 3,
      marginTop: 3,
    },
    boutiqueVedetteRatingText: {
      color: palette.text,
      fontSize: 10,
      fontWeight: "400",
    },
    boutiqueVedetteReviews: {
      color: "#64748B",
      fontSize: 9,
      fontWeight: "400",
    },
    boutiqueVedetteSuivreBtn: {
      marginTop: 8,
      width: "100%",
      height: 26,
      borderRadius: 8,
      alignItems: "center",
      justifyContent: "center",
      borderWidth: 1,
      borderColor: "#E4572E",
    },
    boutiqueVedetteSuivreText: {
      color: "#E4572E",
      fontSize: 10,
      fontWeight: "500",
    },
    promoBannersRow: {
      flexDirection: "row",
      gap: 10,
    },
    promoBannerLeft: {
      flex: 1,
      borderRadius: 14,
      padding: 12,
      backgroundColor: palette.surfaceAlt,
      borderWidth: 1,
      borderColor: "rgba(228,87,46,0.22)",
    },
    promoBannerRight: {
      flex: 1,
      borderRadius: 14,
      padding: 12,
      backgroundColor: palette.surfaceAlt,
      borderWidth: 1,
      borderColor: "rgba(16,185,129,0.26)",
    },
    promoBannerEmoji: {
      fontSize: 24,
      marginBottom: 6,
    },
    promoBannerTitle: {
      color: "#F8FAFC",
      fontSize: 12,
      fontWeight: "500",
      lineHeight: 16,
      marginBottom: 5,
    },
    promoBannerSubtitle: {
      color: "#94A3B8",
      fontSize: 9.5,
      lineHeight: 13,
      marginBottom: 10,
    },
    promoBannerBtn: {
      borderRadius: 10,
      paddingVertical: 6,
      paddingHorizontal: 8,
      alignItems: "center",
      backgroundColor: "#E4572E",
    },
    promoBannerBtnOrange: {
      backgroundColor: "#F59E0B",
    },
    promoBannerBtnText: {
      color: "#FFF",
      fontSize: 9.5,
      fontWeight: "500",
    },
  });
}
