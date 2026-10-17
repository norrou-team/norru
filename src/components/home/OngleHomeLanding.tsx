import React, { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
  ActivityIndicator,
  Animated,
  AppState,
  Easing,
  Modal,
  Switch,
  Image,
  NativeScrollEvent,
  NativeSyntheticEvent,
  PanResponder,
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
import { ProductThumb } from "../common/ProductThumb";
import { useTicker } from "../../utils/sharedTicker";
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
import type { HomeBanner, SmartHomeResponse, SmartShop } from "../../modules/home/types";
import { resolvePublicMediaUrl } from "../../config/api";
import { dropHidden, useCatalogSync } from "../../context/CatalogSyncContext";
import NouruAskCard from "./NouruAskCard";
import SearchSuggestOverlay, { prefetchSearchSuggest, type SuggestProduct } from "../search/SearchSuggestOverlay";
import { SkeletonBlock, SkeletonProductGrid, SkeletonProvider } from "../common/SkeletonBlocks";
import VisualResultsModal from "../search/VisualResultsModal";
import { setKnownLocation } from "../../modules/delivery/deliveryEta";

const HOME_FEED_CACHE_VERSION = 6;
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


/** Temps restant en clair : « 12 min », « 2 h 15 min », « 3 j 4 h ». */
function timeLeftLabel(endMs: number, nowMs: number): string {
  const minutes = Math.max(0, Math.round((endMs - nowMs) / 60000));
  if (minutes < 1) return "moins d'une minute";
  if (minutes < 60) return `${minutes} min`;
  const hours = Math.floor(minutes / 60);
  if (hours < 24) return `${hours} h${minutes % 60 ? ` ${String(minutes % 60).padStart(2, "0")} min` : ""}`;
  const days = Math.floor(hours / 24);
  return `${days} j${hours % 24 ? ` ${hours % 24} h` : ""}`;
}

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
  onOpenAssistant?: (question?: string) => void;
  onOpenCategories?: (categoryId?: number) => void;
};

type StoryItem = {
  key: string;
  name: string;
  initials: string;
  logoUrl?: string;
  isLive: boolean;
  onPress: () => void;
};

const HOME_CATEGORIES: Array<{ key: string; label: string; icon: keyof typeof Ionicons.glyphMap }> = [
  { key: "mode", label: "Mode", icon: "shirt-outline" },
  { key: "telephones", label: "Téléphones", icon: "phone-portrait-outline" },
  { key: "informatique", label: "Informatique", icon: "laptop-outline" },
  { key: "beaute", label: "Beauté", icon: "flask-outline" },
  { key: "maison", label: "Maison", icon: "home-outline" },
  { key: "sport", label: "Sport", icon: "football-outline" },
  { key: "bebe", label: "Bébé", icon: "happy-outline" },
  { key: "automobile", label: "Auto", icon: "car-sport-outline" },
];

const ASK_SUGGESTIONS_FALLBACK = [
  "Une idée cadeau",
  "Téléphone à moins de 200 $",
  "Montre-moi les tendances",
];

function initialsOf(name: string) {
  const parts = name.trim().split(/\s+/).filter(Boolean);
  if (parts.length === 0) return "N";
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return (parts[0][0] + parts[1][0]).toUpperCase();
}

function shopToBoutiqueRef(shop: SmartShop): BoutiqueRef {
  return {
    id: String(shop.id),
    name: shop.name,
    rating: Number(shop.rating ?? 0),
    category: shop.recommendationReason ?? "",
    city: shop.city ?? "",
    products: Number(shop.products ?? 0),
    coverImage: shop.logoUrl ? resolvePublicMediaUrl(shop.logoUrl) : undefined,
  };
}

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
  onOpenConversations,
  onAddToCart,
  onOpenProduct,
  onOpenBoutique,
  onOpenAssistant,
  onOpenCategories,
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
  const { hidden: hiddenProducts, activationVersion } = useCatalogSync();
  const [rawSmartFeed, setSmartFeed] = useState<SmartHomeResponse | null>(initialCachedFeed?.data ?? null);
  // Un produit mis hors ligne disparaît de toutes les sections sans recharger la page.
  const smartFeed = useMemo<SmartHomeResponse | null>(() => {
    if (!rawSmartFeed || !hiddenProducts.size) return rawSmartFeed;
    const s = rawSmartFeed.sections;
    return {
      ...rawSmartFeed,
      products: dropHidden(rawSmartFeed.products, hiddenProducts),
      sections: s
        ? {
            ...s,
            continue_shopping: dropHidden(s.continue_shopping, hiddenProducts),
            recommended: dropHidden(s.recommended, hiddenProducts),
            because_viewed: dropHidden(s.because_viewed, hiddenProducts),
            flash_offers: dropHidden(s.flash_offers, hiddenProducts),
            trending: dropHidden(s.trending, hiddenProducts),
            local_trending: dropHidden(s.local_trending, hiddenProducts),
            national_trending: dropHidden(s.national_trending, hiddenProducts),
            popular: dropHidden(s.popular, hiddenProducts),
            ambassador: dropHidden(s.ambassador, hiddenProducts),
            new_arrivals: dropHidden(s.new_arrivals, hiddenProducts),
            nearby: dropHidden(s.nearby, hiddenProducts),
            recently_viewed: dropHidden(s.recently_viewed, hiddenProducts),
          }
        : s,
    };
  }, [rawSmartFeed, hiddenProducts]);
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
  const mainContentWidth = Math.min(width, 1120);
  const slideGap = 12;
  const slideWidth = Math.max(mainContentWidth - 32, 260);
  const heroStep = slideWidth + slideGap;
  const productColumns = width >= TABLET_BREAKPOINT ? 4 : 2;
  const productGridHorizontalPadding = 32;
  const productGridGap = 12;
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
  // « Recommandé pour vous » : la sélection personnalisée du serveur d'abord (avant : la liste « popular »,
  // identique pour tout le monde), complétée par les tendances et nouveautés, sans doublon.
  const marketplaceProducts = useMemo(() => {
    const s = smartFeed?.sections;
    const seen = new Set<string>();
    const out: Product[] = [];
    [s?.recommended, s?.because_viewed, s?.local_trending, s?.trending, s?.new_arrivals, s?.popular, smartFeed?.products].forEach((list) =>
      (list ?? []).forEach((p) => {
        const id = String(p.id);
        if (!seen.has(id)) { seen.add(id); out.push(p); }
      })
    );
    return out.map(toHomeProduct);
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
        accentColor: "#C8441A",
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
    if (searchResults) return dropHidden(searchResults, hiddenProducts) ?? searchResults;
    if (selectedCategory === "all") return marketplaceProducts;
    return marketplaceProducts.filter((product) => productMatchesTrendCategory(product, selectedCategory));
  }, [hiddenProducts, marketplaceProducts, searchResults, selectedCategory]);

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
        const detected = {
          country: place.country || place.isoCountryCode || "",
          province: place.region || place.subregion || "",
          city: place.city || place.district || place.subregion || "",
        };
        setKnownLocation(detected);
        setHomeLocation(detected);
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

  // Un produit vient d'être remis en ligne : il apparaît tout seul, sans geste de l'utilisateur.
  const lastActivationRef = useRef(activationVersion);
  useEffect(() => {
    if (lastActivationRef.current === activationVersion) return;
    lastActivationRef.current = activationVersion;
    if (homeCacheHydrated) void refreshHomeFeed({ fresh: true });
  }, [activationVersion, homeCacheHydrated, refreshHomeFeed]);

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

  // Recherche prête avant même d'être ouverte (contenu « Pour vous » préchargé après l'affichage de l'accueil).
  useEffect(() => {
    const t = setTimeout(() => void prefetchSearchSuggest(sessionId), 1500);
    return () => clearTimeout(t);
  }, [sessionId]);

  // Libellés « fin dans … » à la minute près : un rendu par minute (avant : TOUT l'accueil chaque seconde).
  useEffect(() => {
    const timer = setInterval(() => setClock(Date.now()), 60_000);
    return () => clearInterval(timer);
  }, []);

  // Recherche par photo : page de résultats dédiée, ouverte dès le choix de l'image (plus de résultats mélangés à l'accueil).
  const [visual, setVisual] = useState<{ open: boolean; uri: string | null; status: "loading" | "starting" | "done" | "error"; products: Product[]; source: "camera" | "library" }>(
    { open: false, uri: null, status: "loading", products: [], source: "library" }
  );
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
    // Qualité 0,5 : la photo pèse 3 à 5 fois moins (envoi bien plus rapide) et reste largement suffisante pour comparer.
    const picked = await launch({ mediaTypes: ["images"], allowsEditing: true, quality: 0.5, exif: false });
    if (picked.canceled || !picked.assets[0]) return;
    const asset = picked.assets[0];
    setVisual({ open: true, uri: asset.uri, status: "loading", products: [], source });
    setVisualSearchLoading(true);
    try {
      const form = new FormData();
      const fileName = asset.fileName || `nouru-scan-${Date.now()}.jpg`;
      if (Platform.OS === "web") {
        const blob = await fetch(asset.uri).then((response) => response.blob());
        form.append("image", blob, fileName);
      } else {
        form.append("image", { uri: asset.uri, name: fileName, type: asset.mimeType || "image/jpeg" } as any);
      }
      // Le serveur relance lui-même le moteur photo s'il était arrêté : on patiente et on réessaie.
      let response = await apiPostMultipart<{ success: boolean; products?: Product[]; error?: string }>(endpoints.products.visualSearch.path, form, { sessionId, timeoutMs: 70000 });
      for (let attempt = 0; attempt < 3 && !response.ok && response.status === 503; attempt += 1) {
        setVisual((v) => ({ ...v, status: "starting" }));
        await new Promise((resolve) => setTimeout(resolve, 6000));
        response = await apiPostMultipart<{ success: boolean; products?: Product[]; error?: string }>(endpoints.products.visualSearch.path, form, { sessionId, timeoutMs: 70000 });
      }
      if (!response.ok || !response.data.success) {
        setVisual((v) => ({ ...v, status: "error" }));
        return;
      }
      const products = (response.data.products ?? []).map(toHomeProduct);
      setVisual((v) => ({ ...v, status: "done", products }));
    } catch {
      setVisual((v) => ({ ...v, status: "error" }));
    } finally {
      setVisualSearchLoading(false);
    }
  }, [sessionId]);

  const loadMoreProducts = useCallback(() => {
    if (!canLoadMoreProducts || loadingMoreProducts) return;
    // Les produits sont déjà en mémoire : on les affiche tout de suite (avant : 240 ms d'attente pour 4 produits).
    setLoadingMoreProducts(true);
    requestAnimationFrame(() => {
      setVisibleProductCount((current) => Math.min(current + 12, filteredProducts.length));
      setLoadingMoreProducts(false);
    });
  }, [canLoadMoreProducts, filteredProducts.length, loadingMoreProducts]);

  const handlePageScroll = useCallback(
    (event: NativeSyntheticEvent<NativeScrollEvent>) => {
      if (!canLoadMoreProducts || loadingMoreProducts) return;
      const { contentOffset, contentSize, layoutMeasurement } = event.nativeEvent;
      const nearBottom = contentOffset.y + layoutMeasurement.height >= contentSize.height - 1200;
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
    if (localizedHeroSlides.length <= 1 || !heroScrollRef.current) return;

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

  const pageScrollRef = useRef<ScrollView | null>(null);
  const bodyY = useRef(0);
  const askSectionY = useRef(0);
  const gridSectionY = useRef(0);
  const [askQuery, setAskQuery] = useState("");
  const [followedShops, setFollowedShops] = useState<Record<string, boolean>>({});
  const [followBusyId, setFollowBusyId] = useState<string | null>(null);

  const recommendedShops = useMemo(
    () => smartFeed?.sections?.recommended_shops ?? smartFeed?.suppliers ?? [],
    [smartFeed]
  );

  const isShopFollowed = useCallback(
    (shop: SmartShop) => followedShops[String(shop.id)] ?? Boolean(shop.following),
    [followedShops]
  );

  const toggleFollowShop = useCallback(async (shop: SmartShop) => {
    const id = String(shop.id);
    if (!user || !sessionId) {
      onOpenBoutique?.(shopToBoutiqueRef(shop));
      return;
    }
    if (followBusyId) return;
    const previous = followedShops[id] ?? Boolean(shop.following);
    setFollowedShops((current) => ({ ...current, [id]: !previous }));
    setFollowBusyId(id);
    try {
      const res = await apiPostJson<{ success: boolean; is_following?: boolean }>(
        endpoints.social.followBoutique.path,
        { boutique_id: Number(shop.id) },
        { sessionId, timeoutMs: 8000 }
      );
      if (!res.ok || !res.data?.success) {
        setFollowedShops((current) => ({ ...current, [id]: previous }));
      } else if (typeof res.data.is_following === "boolean") {
        setFollowedShops((current) => ({ ...current, [id]: res.data.is_following as boolean }));
      }
    } finally {
      setFollowBusyId(null);
    }
  }, [followBusyId, followedShops, onOpenBoutique, sessionId, user]);

  const stories = useMemo<StoryItem[]>(() => {
    const items: StoryItem[] = [];
    const seen = new Set<string>();
    (smartFeed?.sections?.live_commerce ?? []).forEach((live, index) => {
      const name = live.boutiqueName || live.title;
      const key = `b-${live.boutiqueId || name}`;
      if (seen.has(key)) return;
      seen.add(key);
      const session = liveSessions[index];
      items.push({
        key,
        name,
        initials: initialsOf(name),
        isLive: live.status === "live",
        onPress: () => openTrackedLive(session),
      });
    });
    recommendedShops.forEach((shop) => {
      const key = `b-${shop.id}`;
      if (seen.has(key)) return;
      seen.add(key);
      items.push({
        key,
        name: shop.name,
        initials: initialsOf(shop.name),
        logoUrl: shop.logoUrl ? resolvePublicMediaUrl(shop.logoUrl) : undefined,
        isLive: false,
        onPress: () => onOpenBoutique?.(shopToBoutiqueRef(shop)),
      });
    });
    return items.slice(0, 12);
  }, [liveSessions, onOpenBoutique, openTrackedLive, recommendedShops, smartFeed]);

  const askSuggestions = useMemo(() => {
    const fromProfile = (smartFeed?.profile?.preferredSearchTerms ?? []).filter((term) => term.trim().length >= 3);
    return (fromProfile.length >= 2 ? fromProfile : ASK_SUGGESTIONS_FALLBACK).slice(0, 3);
  }, [smartFeed]);

  const secondaryRail = useMemo(() => {
    const popular = smartFeed?.sections?.popular ?? [];
    const recommended = smartFeed?.sections?.recommended ?? [];
    return popular.length > 0 ? recommended.map(toHomeProduct) : [];
  }, [smartFeed]);

  const deliveryLabel = [
    homeLocation?.city || smartFeed?.profile?.city,
    homeLocation?.province || smartFeed?.profile?.province,
  ].filter(Boolean).filter((v, i, arr) => arr.indexOf(v) === i).join(", ") || "Kinshasa";

  const isSearching = search.trim().length >= 2;
  const activeCategoryLabel = HOME_CATEGORIES.find((c) => c.key === selectedCategory)?.label
    ?? TREND_CATEGORY_TABS.find((c) => c.key === selectedCategory)?.label;

  const submitAsk = (value: string) => {
    const query = value.trim();
    if (query.length < 2) return;
    onSearchChange(query);
    onSubmitSearch?.(query);
  };

  const pickCategory = (key: string) => {
    setSelectedCategory(key);
    setSearchResults(null);
    onSearchChange("");
    setTimeout(() => pageScrollRef.current?.scrollTo({ y: Math.max(0, bodyY.current + gridSectionY.current - 70), animated: true }), 60);
  };

  const cycleCurrency = () => {
    const currentIndex = DISPLAY_CURRENCY_OPTIONS.findIndex((item) => item.code === displayCurrency);
    const next = DISPLAY_CURRENCY_OPTIONS[(currentIndex + 1) % DISPLAY_CURRENCY_OPTIONS.length];
    setDisplayCurrency(next.code);
  };

  const openHeroSlide = (slide: (typeof localizedHeroSlides)[number]) => {
    if (slide.product) openTrackedProduct(slide.product, "hero_product");
    else if (flashDeals[0]) openTrackedProduct(flashDeals[0], "hero_banner");
    else onOpenStores();
  };

  // Glisser vers la gauche sur l'accueil ouvre Nourú IA (comme le passage entre onglets de WhatsApp).
  // Les carrousels horizontaux gardent la priorité : le geste n'est capté que s'il est franchement horizontal.
  const swipeX = useRef(new Animated.Value(0)).current;
  const openAssistantRef = useRef<(q?: string) => void>(() => undefined);
  const swipePan = useRef(
    PanResponder.create({
      onMoveShouldSetPanResponder: (_e, g) => g.dx < -18 && Math.abs(g.dx) > Math.abs(g.dy) * 2.2,
      onPanResponderMove: (_e, g) => { swipeX.setValue(Math.max(-90, Math.min(0, g.dx * 0.35))); },
      onPanResponderRelease: (_e, g) => {
        const open = g.dx < -80 || g.vx < -0.55;
        Animated.spring(swipeX, { toValue: 0, useNativeDriver: false, friction: 7 }).start();
        if (open) openAssistantRef.current();
      },
      onPanResponderTerminate: () => { Animated.spring(swipeX, { toValue: 0, useNativeDriver: false }).start(); },
    })
  ).current;

  const openAssistant = (question?: string) => {
    if (onOpenAssistant) {
      onOpenAssistant(question);
      return;
    }
    pageScrollRef.current?.scrollTo({ y: Math.max(0, bodyY.current + askSectionY.current - 70), animated: true });
  };
  openAssistantRef.current = openAssistant;

  const realCategories = useMemo(
    () => (smartFeed?.categories ?? []).filter((cat) => cat.name.trim().length > 0 && cat.products > 0).slice(0, 16),
    [smartFeed]
  );

  const curatedPicks = useMemo(() => {
    const sections = smartFeed?.sections;
    const sources: Array<{ key: string; tag: string; tone: "accent" | "green" | "blue" | "ink"; title: string; items?: Product[] }> = [
      { key: "flash", tag: "Prix en baisse", tone: "accent", title: "Les meilleures offres du jour", items: sections?.flash_offers },
      { key: "local", tag: "Près de vous", tone: "green", title: "Populaire dans votre ville", items: sections?.local_trending ?? sections?.nearby },
      { key: "trend", tag: "Tendance", tone: "ink", title: "Ce que tout le monde regarde", items: sections?.trending },
      { key: "new", tag: "Nouveautés", tone: "blue", title: "Fraîchement arrivés", items: sections?.new_arrivals },
      { key: "national", tag: "Top national", tone: "ink", title: "Les incontournables du pays", items: sections?.national_trending },
      { key: "because", tag: "Pour vous", tone: "green", title: "Inspiré de vos visites", items: sections?.because_viewed },
    ];
    return sources
      .map((source) => {
        const product = (source.items ?? []).find((item) => (item.images?.[0] || item.image));
        return product ? { ...source, product: toHomeProduct(product) } : null;
      })
      .filter((pick): pick is NonNullable<typeof pick> => pick !== null);
  }, [smartFeed]);

  const stockProgress = (product: HomeProductCard) => {
    const stock = Number(product.stock ?? 0);
    if (stock <= 0) return 0.9;
    return Math.max(0.12, Math.min(0.92, 1 - stock / 25));
  };

  const P = homePalette(themeMode);

  const allFeedProducts = useMemo(() => {
    const sections = smartFeed?.sections;
    const seen = new Set<string>();
    const out: Product[] = [];
    [
      sections?.popular,
      sections?.recommended,
      sections?.flash_offers,
      sections?.trending,
      sections?.local_trending,
      sections?.new_arrivals,
      sections?.national_trending,
      sections?.nearby,
      sections?.because_viewed,
      smartFeed?.products,
    ].forEach((list) => (list ?? []).forEach((product) => {
      const id = String(product.id);
      if (seen.has(id)) return;
      seen.add(id);
      out.push(product);
    }));
    return out;
  }, [smartFeed]);

  const lowestPriceIds = useMemo(() => {
    const groups = new Map<string, Product[]>();
    allFeedProducts.forEach((product) => {
      const key = (product.category || "").trim().toLowerCase();
      if (!key || !(Number(product.priceValue ?? 0) > 0)) return;
      const list = groups.get(key) ?? [];
      list.push(product);
      groups.set(key, list);
    });
    const ids = new Set<string>();
    groups.forEach((list) => {
      if (list.length < 3) return;
      const cheapest = list.reduce((a, b) => (Number(a.priceValue) <= Number(b.priceValue) ? a : b));
      ids.add(String(cheapest.id));
    });
    return ids;
  }, [allFeedProducts]);

  const offerRemaining = (end?: string | null) => {
    const target = end ? new Date(end).getTime() : NaN;
    if (!Number.isFinite(target) || target <= clock) return flashCountdown.includes(":") ? flashCountdown : null;
    const total = Math.floor((target - clock) / 1000);
    const hours = Math.floor(total / 3600);
    if (hours >= 48) return `${Math.floor(hours / 24)} j ${hours % 24} h`;
    return [hours, Math.floor((total % 3600) / 60), total % 60].map((v) => String(v).padStart(2, "0")).join(":");
  };

  const flashSectionEnd = flashDeals
    .map((deal) => (deal.offerEnd ? new Date(deal.offerEnd).getTime() : NaN))
    .filter((end) => Number.isFinite(end) && end > clock)
    .sort((a, b) => a - b)[0] ?? NaN;
  const flashMaxDiscount = Math.round(Math.max(0, ...flashDeals.map((deal) => Number(deal.discountPercent ?? 0))));

  const offerParts = (end?: string | null) => {
    let target = end ? new Date(end).getTime() : NaN;
    if (!Number.isFinite(target) || target <= clock) target = flashSectionEnd;
    if (!Number.isFinite(target) || target <= clock) return null;
    const total = Math.floor((target - clock) / 1000);
    return [
      { label: "Jours", value: Math.floor(total / 86400) },
      { label: "Heures", value: Math.floor((total % 86400) / 3600) },
      { label: "Min", value: Math.floor((total % 3600) / 60) },
      { label: "Sec", value: total % 60 },
    ];
  };

  const heroSlides = useMemo(() => {
    const withImage = allFeedProducts.filter((p) => p.images?.[0] || p.image);
    const slides: Array<{ key: string; tag: string; title: string; image: string; products: Product[]; categoryId?: number; banner?: HomeBanner }> = [];
    (smartFeed?.homeBanners ?? []).forEach((banner) => {
      if (!banner.imageUrl) return;
      const categoryId = banner.linkType === "category" ? Number(banner.linkValue) || undefined : undefined;
      const categoryName = categoryId ? realCategories.find((cat) => cat.id === categoryId)?.name.trim().toLowerCase() : undefined;
      const items = categoryName ? withImage.filter((p) => (p.category || "").trim().toLowerCase().includes(categoryName)).slice(0, 2) : [];
      slides.push({ key: `banner-${banner.id}`, tag: banner.tag || "Nourú", title: banner.title, image: banner.imageUrl, products: items, categoryId, banner });
    });
    if (slides.length === 0) realCategories.forEach((cat) => {
      if (slides.length >= 6 || !cat.imageUrl) return;
      const name = cat.name.trim().toLowerCase();
      const items = withImage.filter((p) => (p.category || "").trim().toLowerCase().includes(name)).slice(0, 2);
      slides.push({ key: `cat-${cat.id}`, tag: "Tendances", title: `#${cat.name}`, image: cat.imageUrl, products: items, categoryId: cat.id });
    });
    return slides;
  }, [allFeedProducts, realCategories, smartFeed]);

  const openHeroBanner = (slide: (typeof heroSlides)[number]) => {
    const banner = slide.banner;
    if (banner) {
      const value = (banner.linkValue || "").trim();
      if (banner.linkType === "category" && slide.categoryId) { onOpenCategories?.(slide.categoryId); return; }
      if (banner.linkType === "product" && value) {
        const target = allFeedProducts.find((p) => String(p.id) === value);
        if (target) openTrackedProduct(target, "home_banner");
        else submitAsk(banner.title);
        return;
      }
      if (banner.linkType === "search" && value) { submitAsk(value); return; }
      if (banner.linkType === "stores") { onOpenStores(); return; }
      if (banner.linkType === "live") { openTrackedLive(); return; }
      return;
    }
    if (slide.categoryId && onOpenCategories) onOpenCategories(slide.categoryId);
    else if (slide.products[0]) openTrackedProduct(slide.products[0], "hero_banner");
  };

  const [heroIdx, setHeroIdx] = useState(0);
  const [prefsOpen, setPrefsOpen] = useState(false);
  // Écran de recherche avec autocomplétion (ouvert en touchant la barre de recherche).
  const [searchOverlayOpen, setSearchOverlayOpen] = useState(false);
  const homeSearchInputRef = useRef<TextInput>(null);
  const openSearchOverlay = useCallback(() => {
    homeSearchInputRef.current?.blur();
    setSearchOverlayOpen(true);
  }, []);
  const [overlayHeight, setOverlayHeight] = useState(150);
  const scrollY = useRef(new Animated.Value(0)).current;
  const solidOverlay = useRef(new Animated.Value(1)).current;
  const showHero = heroSlides.length > 0 && !isSearching;
  // Bannière réduite : « Pour vous », Nourú IA et les promos apparaissent tout de suite après.
  // Carte de bannière (marges latérales, coins arrondis) sous l'en-tête, qui reste blanc et lisible.
  const heroCardW = Math.min(width, 1120) - 32;
  const heroHeight = Math.round(Math.min(Math.max(heroCardW * 0.56, 180), 240));
  const heroCardStep = heroCardW + 10;
  const overlayProgress = solidOverlay;
  const flashSectionY = useRef(0);
  const overlayBg = overlayProgress.interpolate({ inputRange: [0, 1], outputRange: ["rgba(255,255,255,0)", P.bg] });
  const overlayBorder = overlayProgress.interpolate({ inputRange: [0, 1], outputRange: ["rgba(0,0,0,0)", P.border] });
  const tabColor = overlayProgress.interpolate({ inputRange: [0, 1], outputRange: ["rgba(255,255,255,0.85)", P.muted] });
  const tabActiveColor = overlayProgress.interpolate({ inputRange: [0, 1], outputRange: ["#FFFFFF", P.text] });
  const logoLightOpacity = overlayProgress.interpolate({ inputRange: [0, 1], outputRange: [1, 0] });
  const heroCarouselRef = useRef<ScrollView | null>(null);
  const heroWidth = heroCardStep;
  const [bodyTop, setBodyTop] = useState(0);
  const [chipsTop, setChipsTop] = useState(0);
  const [chipsPinned, setChipsPinned] = useState(false);
  const pinAt = bodyTop + chipsTop - overlayHeight;
  const pinnedOpacity = chipsTop > 0
    ? scrollY.interpolate({ inputRange: [pinAt - 0.5, pinAt], outputRange: [0, 1], extrapolate: "clamp" })
    : solidOverlay.interpolate({ inputRange: [0, 1], outputRange: [0, 0] });

  const onPageScroll = (event: NativeSyntheticEvent<NativeScrollEvent>) => {
    handlePageScroll(event);
    const next = chipsTop > 0 && event.nativeEvent.contentOffset.y >= pinAt;
    if (next !== chipsPinned) setChipsPinned(next);
  };

  const renderCategoryChips = () => (
    <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.chipRow}>
      {realCategories.map((cat) => (
        <Pressable
          key={cat.id}
          accessibilityRole="button"
          accessibilityLabel={cat.name}
          style={styles.catChip}
          onPress={() => (onOpenCategories ? onOpenCategories(cat.id) : onOpenStores())}
        >
          <View style={styles.catChipImage}>
            {cat.imageUrl
              ? <Image source={{ uri: resolvePublicMediaUrl(cat.imageUrl) }} style={styles.mediaImage} resizeMode="cover" />
              : <Text style={styles.catChipInitials}>{initialsOf(cat.name)}</Text>}
          </View>
          <Text style={styles.catChipText} numberOfLines={1}>{cat.name}</Text>
        </Pressable>
      ))}
      <Pressable
        accessibilityRole="button"
        accessibilityLabel="Toutes les catégories"
        style={styles.catChipMore}
        onPress={() => (onOpenCategories ? onOpenCategories() : onOpenStores())}
      >
        <Ionicons name="chevron-down" size={16} color={P.text} />
      </Pressable>
    </ScrollView>
  );
  useEffect(() => {
    if (heroSlides.length <= 1) return;
    const timer = setTimeout(() => {
      const next = (heroIdx + 1) % heroSlides.length;
      heroCarouselRef.current?.scrollTo({ x: next * heroWidth, animated: true });
      setHeroIdx(next);
    }, 4500);
    return () => clearTimeout(timer);
  }, [heroIdx, heroSlides.length, heroWidth]);

  const spotlights = useMemo<ShopSpotlight[]>(() => {
    const byShop = new Map<string, Product[]>();
    allFeedProducts.forEach((product) => {
      const key = (product.boutiqueName || "").trim().toLowerCase();
      if (!key || !(product.images?.[0] || product.image)) return;
      const list = byShop.get(key) ?? [];
      list.push(product);
      byShop.set(key, list);
    });
    const banners = smartFeed?.banners ?? [];
    const bannerFor = (name: string) => banners.find((b) => (b.boutiqueName || "").trim().toLowerCase() === name.trim().toLowerCase());
    const used = new Set<string>();
    const result: ShopSpotlight[] = [];

    const add = (name: string, products: Product[], shop?: SmartShop) => {
      const key = name.trim().toLowerCase();
      if (!key || used.has(key) || products.length === 0) return;
      used.add(key);
      const banner = bannerFor(name);
      const first = products[0];
      const city = shop?.city || first.shopCity || "";
      const count = shop?.products || products.length;
      const meta = [
        city,
        `${count} produit${count > 1 ? "s" : ""}`,
        shop && shop.rating > 0 ? `${shop.rating.toFixed(1)} ★` : "",
      ].filter(Boolean).join(" · ");
      result.push({
        key,
        name: shop?.name || first.boutiqueName || name,
        headline: banner?.title || shop?.recommendationReason || first.category || "Sélection de la boutique",
        meta,
        shop,
        boutiqueId: shop ? String(shop.id) : first.boutiqueId != null ? String(first.boutiqueId) : "",
        category: first.category || "",
        city,
        productCount: count,
        products: products.slice(0, 3),
        tone: SPOTLIGHT_TONES[result.length % SPOTLIGHT_TONES.length],
      });
    };

    recommendedShops.forEach((shop) => add(shop.name, byShop.get(shop.name.trim().toLowerCase()) ?? [], shop));
    [...byShop.entries()]
      .sort((a, b) => b[1].length - a[1].length)
      .forEach(([, products]) => add(products[0].boutiqueName || "", products));
    return result.slice(0, 8);
  }, [allFeedProducts, recommendedShops, smartFeed]);

  const [spotIndex, setSpotIndex] = useState(0);
  const spotWidth = isDesktopLayout || isTabletLayout ? 360 : Math.min(Math.round(width * 0.84), 340);
  const spotThumb = Math.floor((spotWidth - 24 - 12) / 3);
  const featuredLive = !isSearching && selectedCategory === "all" ? liveSessions[0] : undefined;
  const featuredLiveIsLive = (liveRaw0Status(smartFeed) ?? "live") === "live";
  const tick = Math.floor(clock / 3200);

  const activityBase = useMemo(() => {
    const items: Array<{ key: string; icon: keyof typeof Ionicons.glyphMap; text: string; product?: Product }> = [];
    const withImage = allFeedProducts.filter((p) => p.title);
    const topSold = [...withImage].sort((a, b) => Number(b.soldCount30d ?? 0) - Number(a.soldCount30d ?? 0))[0];
    if (topSold && Number(topSold.soldCount30d ?? 0) > 0) {
      items.push({ key: "sold", icon: "flame", text: `${topSold.title} · ${topSold.soldCount30d} achats ce mois-ci`, product: topSold });
    }
    const topViewed = [...withImage].sort((a, b) => Number(b.views24h ?? 0) - Number(a.views24h ?? 0))[0];
    if (topViewed && Number(topViewed.views24h ?? 0) >= 3) {
      items.push({ key: "views", icon: "eye", text: `${topViewed.title} · ${topViewed.views24h} vues aujourd'hui`, product: topViewed });
    }
    const topDiscount = [...withImage].sort((a, b) => Number(b.discountPercent ?? 0) - Number(a.discountPercent ?? 0))[0];
    if (topDiscount && Number(topDiscount.discountPercent ?? 0) > 0) {
      items.push({ key: "discount", icon: "pricetag", text: `Jusqu'à -${Math.round(Number(topDiscount.discountPercent))} % sur ${topDiscount.title}`, product: topDiscount });
    }
    const lowStock = withImage.find((p) => Number(p.stock ?? 0) > 0 && Number(p.stock) <= 3);
    if (lowStock) {
      items.push({ key: "stock", icon: "alert-circle", text: `Bientôt en rupture : ${lowStock.title} (plus que ${lowStock.stock})`, product: lowStock });
    }
    if (withImage.some((p) => p.deliveryAvailable)) {
      items.push({ key: "delivery", icon: "bicycle", text: `Livraison disponible à ${deliveryLabel}` });
    }
    return items;
  }, [allFeedProducts, deliveryLabel]);

  const liveNowCount = (smartFeed?.sections?.live_commerce ?? []).filter((l) => l.status === "live").length;
  const activityItems = [
    ...activityBase,
    ...(flashDeals.length > 0 && flashCountdown.includes(":")
      ? [{ key: "flash", icon: "flash" as const, text: `Ventes flash : fin dans ${flashCountdown}`, product: flashDeals[0] as Product }]
      : []),
    ...(liveNowCount > 0
      ? [{ key: "live", icon: "radio" as const, text: `${liveNowCount} live${liveNowCount > 1 ? "s" : ""} en cours maintenant`, product: undefined }]
      : []),
  ];
  // « Reprenez où vous en étiez » : uniquement les produits de CE client (vus ou au panier, pas encore achetés).
  const resumeItems = useMemo(() => (smartFeed?.sections?.continue_shopping ?? []).filter((p) => p.title).slice(0, 8), [smartFeed]);
  const resumeSignal = (p: Product): string => {
    const old = Number(p.oldPriceValue ?? 0);
    const now = Number(p.priceValue ?? 0);
    if (old > now && now > 0) return `-${Math.round((1 - now / old) * 100)} % maintenant`;
    if (Number(p.stock ?? 0) > 0 && Number(p.stock) <= 3) return `Plus que ${p.stock} en stock`;
    if (Number(p.stock ?? 1) <= 0) return "Bientôt de retour";
    return p.boutiqueName ? p.boutiqueName : "Toujours disponible";
  };
  const activityKeyIndex = activityItems.length > 0 ? tick % activityItems.length : 0;
  const activity = activityItems[activityKeyIndex];

  const themeCards = useMemo(() => {
    const sections = smartFeed?.sections;
    const defs: Array<{ key: string; title: string; items?: Product[] }> = [
    ];
    return defs
      .map((def) => ({ ...def, products: (def.items ?? []).filter((p) => p.images?.[0] || p.image).slice(0, 4).map(toHomeProduct) }))
      .filter((def) => def.products.length === 4);
  }, [smartFeed]);
  const themeWidth = isDesktopLayout || isTabletLayout ? 300 : Math.min(Math.round(width * 0.78), 300);
  const themeCell = Math.floor((themeWidth - 24 - 8) / 2);
  const countdownParts = flashCountdown.includes(":") ? flashCountdown.split(":") : [];
  const activityAnim = useRef(new Animated.Value(1)).current;
  const activityKey = activity?.key;
  useEffect(() => {
    activityAnim.setValue(0);
    Animated.timing(activityAnim, { toValue: 1, duration: 360, useNativeDriver: true }).start();
  }, [activityAnim, activityKey, tick]);

  const openSpotlight = (spot: ShopSpotlight) => {
    if (spot.shop) {
      onOpenBoutique?.(shopToBoutiqueRef(spot.shop));
      return;
    }
    if (spot.boutiqueId) {
      onOpenBoutique?.({
        id: spot.boutiqueId,
        name: spot.name,
        rating: 0,
        category: spot.category,
        city: spot.city,
        products: spot.productCount,
      });
      return;
    }
    submitAsk(spot.name);
  };

  return (
    <>
    <Animated.View style={[styles.page, { transform: [{ translateX: swipeX }] }]} {...swipePan.panHandlers}>
    <Animated.ScrollView
      ref={pageScrollRef as any}
      style={styles.page}
      contentContainerStyle={styles.pageContent}
      showsVerticalScrollIndicator={false}
      keyboardShouldPersistTaps="handled"
      onScroll={Animated.event([{ nativeEvent: { contentOffset: { y: scrollY } } }], { useNativeDriver: false, listener: onPageScroll })}
      scrollEventThrottle={16}
    >            <View style={{ height: overlayHeight }} />
            {showHero ? (
              <View style={styles.heroWrap}>
                <ScrollView
                  ref={heroCarouselRef}
                  horizontal
                  showsHorizontalScrollIndicator={false}
                  snapToInterval={heroCardStep}
                  decelerationRate="fast"
                  contentContainerStyle={{ paddingHorizontal: 16, gap: 10 }}
                  onMomentumScrollEnd={(e) => setHeroIdx(Math.round(e.nativeEvent.contentOffset.x / heroCardStep))}
                >
                  {heroSlides.map((slide) => (
                    <Pressable
                      key={slide.key}
                      accessibilityRole="button"
                      accessibilityLabel={slide.title}
                      style={[styles.heroSlide, { width: heroCardW, height: heroHeight }]}
                      onPress={() => openHeroBanner(slide)}
                    >
                      <Image source={{ uri: resolvePublicMediaUrl(slide.image) }} style={StyleSheet.absoluteFill} resizeMode="cover" />
                      <LinearGradient
                        colors={["rgba(20,20,20,0)", "rgba(20,20,20,0.35)", "rgba(20,20,20,0.82)"]}
                        locations={[0, 0.45, 1]}
                        style={StyleSheet.absoluteFill}
                        pointerEvents="none"
                      />
                      <View style={styles.heroCopy}>
                        <View style={styles.heroTag}>
                          <Text style={styles.heroTagText} numberOfLines={1}>{slide.tag.toLocaleUpperCase("fr")}</Text>
                        </View>
                        <Text style={styles.heroTitle} numberOfLines={2}>{slide.title}</Text>
                        <View style={styles.heroFoot}>
                          <View style={styles.heroCta}>
                            <Text style={styles.heroCtaText}>{slide.products.length > 0 ? "Voir les produits" : "Découvrir"}</Text>
                            <Ionicons name="arrow-forward" size={14} color="#141414" />
                          </View>
                          {heroSlides.length > 1 ? (
                            <View style={styles.heroDots} pointerEvents="none">
                              {heroSlides.map((d, index) => (
                                <View key={d.key} style={[styles.heroDot, index === heroIdx ? styles.heroDotActive : null]} />
                              ))}
                            </View>
                          ) : null}
                        </View>
                      </View>
                    </Pressable>
                  ))}
                </ScrollView>
              </View>
            ) : null}



      {/* Contenu */}
      <View
        style={styles.body}
        onLayout={(e) => {
          bodyY.current = e.nativeEvent.layout.y;
          const next = Math.round(e.nativeEvent.layout.y);
          if (next !== bodyTop) setBodyTop(next);
        }}
      >
        {!isSearching ? (
          <>
            {resumeItems.length > 0 ? (
              <View style={styles.resumeWrap}>
                <View style={styles.resumeHead}>
                  <Text style={styles.resumeTitle}>Reprenez où vous en étiez</Text>
                  <Text style={styles.resumeCount}>{`${resumeItems.length} article${resumeItems.length > 1 ? "s" : ""}`}</Text>
                </View>
                <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.resumeRow}>
                  {resumeItems.map((p) => {
                    const img = resolvePublicMediaUrl(p.images?.[0] || p.image);
                    const signal = resumeSignal(p);
                    const hot = /%|Plus que/.test(signal);
                    return (
                      <Pressable key={`resume-${p.id}`} accessibilityRole="button" accessibilityLabel={p.title} onPress={() => openTrackedProduct(p, "resume")} style={styles.resumeCard}>
                        <View style={styles.resumeThumb}>
                          {img ? <ProductThumb uri={img} style={styles.mediaImage} /> : null}
                        </View>
                        <View style={{ flex: 1, minWidth: 0 }}>
                          <Text style={styles.resumeName} numberOfLines={1}>{p.title}</Text>
                          <Text style={styles.resumePrice} numberOfLines={1}>{formatPriceFromRaw(p.price)}</Text>
                          <Text style={[styles.resumeSignal, hot && { color: P.accent }]} numberOfLines={1}>{signal}</Text>
                        </View>
                      </Pressable>
                    );
                  })}
                </ScrollView>
              </View>
            ) : null}

            {/* Première visite (aucun cache) : la page prend tout de suite sa forme, le contenu remplace les blocs. */}
            {!smartFeed ? (
              <SkeletonProvider>
                <View style={styles.skelWrap} accessibilityLabel="Chargement de l'accueil">
                  <SkeletonBlock color={P.surface} style={{ height: heroHeight, borderRadius: 20 }} />
                  <View style={{ flexDirection: "row", gap: 8 }}>
                    {[96, 120, 84, 110].map((w, i) => <SkeletonBlock key={i} color={P.surface} style={{ width: w, height: 34, borderRadius: 17 }} />)}
                  </View>
                  <SkeletonBlock color={P.surface} style={{ height: 118, borderRadius: 18 }} />
                  <SkeletonBlock color={P.surface} style={{ width: 170, height: 16, borderRadius: 8 }} />
                  <View style={{ flexDirection: "row", gap: 10 }}>
                    {[0, 1, 2].map((i) => <SkeletonBlock key={i} color={P.surface} style={{ width: 150, height: 200, borderRadius: 14 }} />)}
                  </View>
                  <SkeletonProductGrid count={4} cardWidth={productCardWidth} color={P.surface} />
                </View>
              </SkeletonProvider>
            ) : null}

            {realCategories.length > 0 ? (
              <View
                style={styles.chipWrap}
                onLayout={(e) => {
                  const next = Math.round(e.nativeEvent.layout.y);
                  if (next !== chipsTop) setChipsTop(next);
                }}
              >
                {renderCategoryChips()}
              </View>
            ) : null}

            <NouruAskCard
              onAsk={openAssistant}
              greeting={smartFeed?.assistant?.greeting}
              insight={smartFeed?.assistant?.insight}
              prompts={smartFeed?.assistant?.prompts}
            />

            {flashDeals.length > 0 ? (
              <View style={styles.flashSection} onLayout={(e) => { flashSectionY.current = e.nativeEvent.layout.y; }}>
                {/* En-tête compact : ce qui compte (combien, jusqu'à combien, fin la plus proche) et pourquoi ces produits. */}
                <View style={styles.flashHead}>
                  <View style={{ flex: 1, minWidth: 0 }}>
                    <Text style={styles.flashEyebrow} numberOfLines={1}>{smartFeed?.personalized ? "Sélection pour vous" : "Promotions"}</Text>
                    {/* Propre à chaque client ; la fin n'est annoncée que si elle est proche (moins de 48 h). */}
                    <Text style={styles.flashHeadTitle} numberOfLines={1}>{smartFeed?.personalized ? "Vos bons plans" : "Bons plans du moment"}</Text>
                    <Text style={styles.flashHeadSub} numberOfLines={1}>
                      {`${smartFeed?.personalized ? "Choisis selon vos visites et vos favoris" : `${flashDeals.length} produit${flashDeals.length > 1 ? "s" : ""} en promotion`}${flashSectionEnd && flashSectionEnd - clock < 48 * 3600 * 1000 ? ` · fin dans ${timeLeftLabel(flashSectionEnd, clock)}` : ""}`}
                    </Text>
                  </View>
                  <Pressable accessibilityRole="button" hitSlop={8} onPress={() => pageScrollRef.current?.scrollTo({ y: Math.max(0, bodyTop + gridSectionY.current - overlayHeight - 8), animated: true })}>
                    <Text style={styles.flashHeadLink}>Tout voir ›</Text>
                  </Pressable>
                </View>

                <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={[styles.hRow, { paddingTop: 14, paddingBottom: 4 }]}>
                  {flashDeals.map((deal) => {
                    const sold = Number(deal.soldCount30d ?? 0);
                    const discount = Math.round(Number(deal.discountPercent ?? 0));
                    const parts = offerParts(deal.offerEnd);
                    const isLowest = lowestPriceIds.has(String(deal.id));
                    const fav = favoritesCtx.isFavorite(deal.id);
                    return (
                      <WebSafeCard key={deal.id} style={styles.flashCard} onPress={() => openTrackedProduct(deal, "flash_offer")}>
                        <View style={styles.flashMedia}>
                          {deal.image ? <ProductThumb uri={resolvePublicMediaUrl(deal.image)} style={styles.mediaImage} /> : null}
                          <View style={styles.flashBadges}>
                            {discount > 0 ? (
                              <View style={styles.flashDiscount}><Text style={styles.flashDiscountText}>{`-${discount}%`}</Text></View>
                            ) : null}
                          </View>
                          <Pressable
                            accessibilityRole="button"
                            accessibilityLabel={fav ? "Retirer des favoris" : "Ajouter aux favoris"}
                            hitSlop={6}
                            style={styles.mediaFav}
                            onPress={(e) => { e.stopPropagation?.(); toggleTrackedFavorite(deal); }}
                          >
                            <Ionicons name={fav ? "heart" : "heart-outline"} size={15} color={fav ? P.accent : "#141414"} />
                          </Pressable>
                          {parts && deal.offerEnd && new Date(deal.offerEnd).getTime() - clock < 48 * 3600 * 1000 ? (
                            <View style={styles.flashTimeChip}>
                              <Ionicons name="time-outline" size={11} color="#FFFFFF" />
                              <Text style={styles.flashTimeText} numberOfLines={1}>{`Fin dans ${timeLeftLabel(new Date(deal.offerEnd).getTime(), clock)}`}</Text>
                            </View>
                          ) : null}
                        </View>
                        <View style={styles.flashBody}>
                          <Text style={styles.flashTitle} numberOfLines={1}>{deal.title}</Text>
                          {deal.recommendationReason && !/promo/i.test(deal.recommendationReason)
                            ? <Text style={styles.reasonText} numberOfLines={1}>{deal.recommendationReason}</Text>
                            : deal.oldPrice && discount > 0 ? <Text style={styles.reasonText} numberOfLines={1}>{`Vous économisez ${discount} %`}</Text> : null}
                          {deal.ratingCount > 0 || sold > 0 ? (
                            <View style={styles.flashRating}>
                              {deal.ratingCount > 0 ? <Ionicons name="star" size={12} color="#F5A623" /> : null}
                              {deal.ratingCount > 0 ? <Text style={styles.flashRatingValue}>{deal.rating.toFixed(1)}</Text> : null}
                              {sold > 0 ? <Text style={styles.flashRatingMuted}>{`(${sold} vente${sold > 1 ? "s" : ""})`}</Text> : null}
                            </View>
                          ) : null}
                          <View style={styles.flashPriceLine}>
                            <Text style={[styles.flashPrice, { flexShrink: 1 }]} numberOfLines={1}>{formatPriceFromRaw(deal.price)}</Text>
                            <Pressable
                              accessibilityRole="button"
                              accessibilityLabel="Ajouter au panier"
                              hitSlop={8}
                              style={styles.flashCartIcon}
                              onPress={(e) => { e.stopPropagation?.(); addTrackedProductToCart(deal); }}
                            >
                              <Ionicons name="add" size={18} color="#FFFFFF" />
                            </Pressable>
                          </View>
                          <View style={styles.flashOldRow}>
                            {deal.oldPrice ? <Text style={styles.oldPrice} numberOfLines={1}>{formatPriceFromRaw(deal.oldPrice)}</Text> : null}
                          </View>
                          {isLowest ? <Text style={styles.lowestText} numberOfLines={1}>Prix le plus bas de sa catégorie</Text> : null}
                        </View>
                      </WebSafeCard>
                    );
                  })}
                </ScrollView>
              </View>
            ) : null}

            {themeCards.length > 0 ? (
              <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={[styles.hRow, styles.themeRow]}>
                {themeCards.map((theme) => (
                  <View key={theme.key} style={[styles.themeCard, { width: themeWidth }]}>
                    <Text style={styles.themeTitle} numberOfLines={1}>{theme.title}</Text>
                    <View style={styles.themeGrid}>
                      {theme.products.map((product) => (
                        <Pressable
                          key={product.id}
                          accessibilityRole="button"
                          accessibilityLabel={product.title}
                          style={{ width: themeCell }}
                          onPress={() => openTrackedProduct(product, `theme_${theme.key}`)}
                        >
                          <View style={[styles.themeCellMedia, { width: themeCell, height: themeCell }]}>
                            <ProductThumb uri={resolvePublicMediaUrl(product.image)} style={styles.mediaImage} />
                          </View>
                          <Text style={styles.themeCellPrice} numberOfLines={1}>{formatPriceFromRaw(product.price)}</Text>
                        </Pressable>
                      ))}
                    </View>
                  </View>
                ))}
              </ScrollView>
            ) : null}
          </>
        ) : null}

        <View style={[styles.section, styles.gridSection]} onLayout={(e) => { gridSectionY.current = e.nativeEvent.layout.y; }}>
          <View style={styles.sectionHead}>
            <View style={{ flexShrink: 1 }}>
              <Text style={[styles.sectionTitle, { flexShrink: 1 }]} numberOfLines={1}>
                {isSearching
                  ? `Résultats pour « ${search.trim()} »`
                  : selectedCategory !== "all" && activeCategoryLabel
                    ? activeCategoryLabel
                    : "Recommandé pour vous"}
              </Text>
              {!isSearching && selectedCategory === "all" ? (
                <Text style={styles.sectionSub} numberOfLines={1}>
                  {smartFeed?.personalized
                    ? "Selon vos visites, vos favoris et vos recherches"
                    : `Une sélection différente pour chacun${homeLocation?.city ? ` · ${homeLocation.city}` : ""}`}
                </Text>
              ) : null}
            </View>
            {selectedCategory !== "all" && !isSearching ? (
              <Pressable accessibilityRole="button" style={styles.clearChip} onPress={() => setSelectedCategory("all")}>
                <Text style={styles.clearChipText}>Tout afficher</Text>
                <Ionicons name="close" size={12} color={P.text} />
              </Pressable>
            ) : null}
          </View>

          <Animated.View style={[styles.grid, { opacity: trendTransition }]}>
            {featuredLive ? (
              <Pressable
                accessibilityRole="button"
                accessibilityLabel={`Live : ${featuredLive.name}`}
                style={[styles.liveTile, { width: productCardWidth, height: productCardWidth + 104 }]}
                onPress={() => openTrackedLive(featuredLive)}
              >
                {featuredLive.image ? (
                  <Image source={{ uri: resolvePublicMediaUrl(featuredLive.image) }} style={StyleSheet.absoluteFillObject} resizeMode="cover" />
                ) : null}
                <LinearGradient colors={["rgba(0,0,0,0.35)", "rgba(0,0,0,0.10)", "rgba(0,0,0,0.82)"]} style={StyleSheet.absoluteFillObject} />
                <View style={styles.liveTop}>
                  <View style={[styles.liveBadge, !featuredLiveIsLive ? styles.liveBadgeSoon : null]}>
                    <Text style={styles.liveBadgeText}>{featuredLiveIsLive ? "LIVE" : "BIENTÔT"}</Text>
                  </View>
                  <View style={styles.viewersBadge}><Text style={styles.viewersText}>{featuredLive.viewers}</Text></View>
                </View>
                <View style={{ gap: 6 }}>
                  <Text style={styles.liveTileEyebrow}>LIVE SHOPPING</Text>
                  <Text style={styles.liveTileTitle} numberOfLines={3}>{featuredLive.name}</Text>
                  <Text style={styles.liveTileShop} numberOfLines={1}>{featuredLive.subtitle}</Text>
                  <View style={styles.liveTileCta}>
                    <Text style={styles.liveTileCtaText}>Regarder</Text>
                  </View>
                  {liveSessions.length > 1 ? (
                    <Text style={styles.liveTileMore}>{`+ ${liveSessions.length - 1} autre${liveSessions.length > 2 ? "s" : ""} live${liveSessions.length > 2 ? "s" : ""}`}</Text>
                  ) : null}
                </View>
              </Pressable>
            ) : null}

            {visibleProducts.map((product) => (
              <ProductTile
                key={product.id}
                product={product}
                width={productCardWidth}
                styles={styles}
                palette={P}
                lowestPrice={lowestPriceIds.has(String(product.id))}
                favorite={favoritesCtx.isFavorite(product.id)}
                price={formatPriceFromRaw(product.price)}
                oldPrice={product.oldPrice ? formatPriceFromRaw(product.oldPrice) : null}
                wholesaleText={product.hasWholesale && product.wholesalePriceLabel && Number(product.wholesaleMinQty) > 0
                  ? `Gros : ${formatPriceFromRaw(product.wholesalePriceLabel)} dès ${product.wholesaleMinQty} pcs`
                  : null}
                onPress={() => openTrackedProduct(product, isSearching ? "search_result" : "popular")}
                onToggleFavorite={() => toggleTrackedFavorite(product)}
                onAddToCart={() => addTrackedProductToCart(product)}
              />
            ))}
          </Animated.View>

          {!homeLoading && visibleProducts.length === 0 ? (
            <View style={styles.emptyState}>
              <Ionicons name="search-outline" size={22} color={P.muted} />
              <Text style={styles.emptyTitle}>Aucun produit à afficher</Text>
              <Text style={styles.emptyText}>Essayez un autre mot, une autre catégorie ou la recherche par photo.</Text>
            </View>
          ) : null}

          {loadingMoreProducts || (canLoadMoreProducts && filteredProducts.length > 0) ? (
            <SkeletonProvider>
              <View style={{ paddingHorizontal: 16, marginTop: 4 }}>
                <SkeletonProductGrid count={2} cardWidth={productCardWidth} color={P.surface} />
              </View>
            </SkeletonProvider>
          ) : null}
        </View>

      </View>
    </Animated.ScrollView>

    <Animated.View
      style={[styles.overlay, { paddingTop: insets.top, backgroundColor: overlayBg, borderBottomColor: overlayBorder }]}
      onLayout={(e) => {
        const next = Math.round(e.nativeEvent.layout.height);
        if (Math.abs(next - overlayHeight) > 1) setOverlayHeight(next);
      }}
    >
      <View style={styles.searchBar}>
        <View style={styles.searchRow}>
          <Image
            source={isDark ? require("../../../assets/headers_logo.png") : require("../../../assets/footer_logo.png")}
            style={styles.logo}
            resizeMode="contain"
          />
          {/* Toucher la barre ouvre directement la page de recherche (pas de clavier sur l'accueil : ouverture immédiate). */}
          <Pressable accessibilityRole="search" accessibilityLabel="Rechercher des produits, boutiques, marques" onPress={openSearchOverlay} style={styles.searchField}>
            <Ionicons name="search-outline" size={15} color={P.muted} />
            <Text style={[styles.searchInput, { color: search ? P.text : P.faint }]} numberOfLines={1}>
              {search || "Rechercher sur Nourú"}
            </Text>
            {search.length > 0 ? (
              <Pressable accessibilityRole="button" accessibilityLabel="Effacer" hitSlop={8} onPress={() => onSearchChange("")}>
                <Ionicons name="close-circle" size={15} color={P.faint} />
              </Pressable>
            ) : null}
            <Pressable
              accessibilityRole="button"
              accessibilityLabel="Rechercher avec une photo"
              accessibilityHint="Appui long pour utiliser l'appareil photo"
              hitSlop={8}
              style={styles.scanBtn}
              onPress={() => void runVisualSearch("library")}
              onLongPress={() => void runVisualSearch("camera")}
              disabled={visualSearchLoading}
            >
              {visualSearchLoading
                ? <ActivityIndicator size="small" color={P.muted} />
                : <Ionicons name="camera-outline" size={16} color={P.text} />}
            </Pressable>
          </Pressable>
          <Pressable accessibilityRole="button" accessibilityLabel="Notifications" style={styles.iaBtn} onPress={onOpenNotifications}>
            <Ionicons name="notifications-outline" size={16} color={P.onInk} />
            {showNotificationBadge ? <View style={styles.iconDot} /> : null}
          </Pressable>
        </View>

        <View style={styles.tabsRow}>
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.topTabs} style={{ flex: 1 }}>
            {[
              { key: "home", label: "Pour vous", dot: false, onPress: () => pageScrollRef.current?.scrollTo({ y: 0, animated: true }) },
              { key: "live", label: "Live", dot: true, onPress: () => openTrackedLive() },
              ...(flashDeals.length > 0 ? [{ key: "flash", label: "Ventes flash", dot: false, onPress: () => pageScrollRef.current?.scrollTo({ y: Math.max(0, bodyTop + flashSectionY.current - overlayHeight - 8), animated: true }) }] : []),
              { key: "stores", label: "Boutiques", dot: false, onPress: onOpenStores },
              { key: "ai", label: "Nourú IA", dot: false, onPress: () => openAssistant() },
              { key: "categories", label: "Catégories", dot: false, onPress: () => (onOpenCategories ? onOpenCategories() : onOpenStores()) },
            ].map((tab, index) => (
              <Pressable key={tab.key} accessibilityRole="tab" accessibilityState={{ selected: index === 0 }} style={styles.topTab} onPress={tab.onPress}>
                <View style={styles.topTabLabelRow}>
                  {tab.dot ? <View style={styles.liveDot} /> : null}
                  <Text style={[styles.topTabText, index === 0 ? styles.topTabTextActive : null]}>{tab.label}</Text>
                </View>
                <View style={[styles.topTabBar, index === 0 ? styles.topTabBarActive : null]} />
              </Pressable>
            ))}
          </ScrollView>
          <Pressable accessibilityRole="button" accessibilityLabel="Préférences : langue, devise, thème" hitSlop={6} style={styles.prefsBtn} onPress={() => setPrefsOpen(true)}>
            <Ionicons name="options-outline" size={15} color={P.text} />
          </Pressable>
        </View>

        {searchProductSuggestions.length > 0 || searchSuggestions.length > 0 ? (
          <View style={styles.suggestBox}>
            {searchProductSuggestions.map((product) => {
              const image = resolvePublicMediaUrl(product.images?.[0] || product.image);
              return (
                <Pressable
                  key={`product-${product.id}`}
                  accessibilityRole="button"
                  style={styles.suggestRow}
                  onPress={() => {
                    setSearchSuggestions([]);
                    setSearchProductSuggestions([]);
                    openTrackedProduct(product, "search_suggestion");
                  }}
                >
                  <View style={styles.suggestThumb}>
                    {image ? <Image source={{ uri: image }} style={styles.mediaImage} resizeMode="cover" /> : null}
                  </View>
                  <View style={{ flex: 1, minWidth: 0 }}>
                    <Text numberOfLines={1} style={styles.suggestText}>{product.title || product.name}</Text>
                    <Text numberOfLines={1} style={styles.suggestMeta}>
                      {`${product.category || "Produit"} · ${product.boutiqueName || product.brandName || "Nourú"}`}
                    </Text>
                  </View>
                  <Ionicons name="chevron-forward" size={15} color={P.faint} />
                </Pressable>
              );
            })}
            {searchSuggestions
              .filter((suggestion) => !searchProductSuggestions.some((product) => (product.title || product.name || "").toLowerCase() === suggestion.toLowerCase()))
              .slice(0, 3)
              .map((suggestion) => (
                <Pressable
                  key={suggestion}
                  accessibilityRole="button"
                  style={styles.suggestRow}
                  onPress={() => {
                    onSearchChange(suggestion);
                    setSearchSuggestions([]);
                    setSearchProductSuggestions([]);
                    onSubmitSearch?.(suggestion);
                  }}
                >
                  <Ionicons name="search-outline" size={14} color={P.muted} />
                  <Text numberOfLines={1} style={[styles.suggestText, { flex: 1 }]}>{suggestion}</Text>
                </Pressable>
              ))}
          </View>
        ) : null}

        {searchMessage ? <Text style={styles.searchMessage}>{searchMessage}</Text> : null}
      </View>

    </Animated.View>

    {!isSearching && realCategories.length > 0 ? (
      <Animated.View
        pointerEvents={chipsPinned ? "auto" : "none"}
        style={[styles.pinnedChips, { top: overlayHeight, opacity: pinnedOpacity }]}
      >
        {renderCategoryChips()}
      </Animated.View>
    ) : null}
    </Animated.View>

    <VisualResultsModal
      visible={visual.open}
      isDark={isDark}
      imageUri={visual.uri}
      status={visual.status}
      products={visual.products}
      onClose={() => setVisual((v) => ({ ...v, open: false }))}
      onOpenProduct={(p) => { setVisual((v) => ({ ...v, open: false })); openTrackedProduct(p, "visual_search"); }}
      onRetake={() => { setVisual((v) => ({ ...v, open: false })); setTimeout(() => void runVisualSearch(visual.source), 250); }}
      onAskAi={() => { setVisual((v) => ({ ...v, open: false })); openAssistant(); }}
    />

    <SearchSuggestOverlay
      visible={searchOverlayOpen}
      isDark={isDark}
      sessionId={sessionId}
      city={homeLocation?.city || null}
      onClose={() => setSearchOverlayOpen(false)}
      onSubmit={(query) => {
        setSearchOverlayOpen(false);
        // Ouvre la page de résultats (sans relancer la recherche de l'accueil à chaque lettre).
        onSubmitSearch?.(query);
      }}
      onOpenProduct={(p: SuggestProduct) => {
        setSearchOverlayOpen(false);
        const product: Product = {
          id: p.id,
          title: p.title,
          price: p.price,
          priceValue: p.priceValue,
          oldPriceValue: p.oldPriceValue,
          currency: p.currency,
          image: p.image,
          images: p.image ? [p.image] : [],
          rating: 0,
          ratingCount: 0,
          category: p.category,
          boutiqueName: p.boutiqueName,
        };
        openTrackedProduct(product, "search_autocomplete");
      }}
      onOpenBoutique={(b) => {
        setSearchOverlayOpen(false);
        onOpenBoutique?.({ id: b.id, name: b.name, rating: 0, category: "", city: b.city, products: b.products });
      }}
      onPhotoSearch={() => {
        setSearchOverlayOpen(false);
        void runVisualSearch("library");
      }}
      onAskAi={(question) => {
        setSearchOverlayOpen(false);
        openAssistant(question || undefined);
      }}
    />

    <Modal visible={prefsOpen} transparent animationType="fade" onRequestClose={() => setPrefsOpen(false)}>
      <Pressable style={styles.prefsBackdrop} onPress={() => setPrefsOpen(false)}>
        <Pressable style={styles.prefsSheet} onPress={() => undefined}>
          <View style={styles.prefsGrabber} />
          <Text style={styles.prefsTitle}>Préférences</Text>

          <Pressable
            accessibilityRole="button"
            style={styles.prefsRow}
            onPress={() => { setPrefsOpen(false); onOpenLanguage(); }}
          >
            <View style={styles.prefsIcon}><Ionicons name="globe-outline" size={18} color={P.text} /></View>
            <Text style={styles.prefsLabel}>Langue</Text>
            <Text style={styles.prefsValue}>{languageLabel}</Text>
            <Ionicons name="chevron-forward" size={16} color={P.muted} />
          </Pressable>

          <View style={styles.prefsRow}>
            <View style={styles.prefsIcon}><Ionicons name="cash-outline" size={18} color={P.text} /></View>
            <Text style={styles.prefsLabel}>Devise</Text>
            <View style={styles.prefsChips}>
              {DISPLAY_CURRENCY_OPTIONS.map((option) => {
                const active = option.code === displayCurrency;
                return (
                  <Pressable
                    key={option.code}
                    accessibilityRole="button"
                    accessibilityState={{ selected: active }}
                    style={[styles.prefsChip, active ? styles.prefsChipActive : null]}
                    onPress={() => setDisplayCurrency(option.code)}
                  >
                    <Text style={[styles.prefsChipText, active ? styles.prefsChipTextActive : null]}>{option.code}</Text>
                  </Pressable>
                );
              })}
            </View>
          </View>

          <View style={styles.prefsRow}>
            <View style={styles.prefsIcon}><Ionicons name="moon-outline" size={18} color={P.text} /></View>
            <Text style={styles.prefsLabel}>Mode sombre</Text>
            <Switch
              value={isDark}
              onValueChange={onToggleTheme}
              trackColor={{ false: P.surfaceStrong, true: P.accent }}
              thumbColor="#FFFFFF"
            />
          </View>
        </Pressable>
      </Pressable>
    </Modal>
    </>
  );
}

type ShopSpotlight = {
  key: string;
  name: string;
  headline: string;
  meta: string;
  shop?: SmartShop;
  boutiqueId: string;
  category: string;
  city: string;
  productCount: number;
  products: Product[];
  tone: string;
};

const SPOTLIGHT_TONES = ["#8A6A2F", "#1E6B63", "#33476B", "#6E2F3E", "#2F5A3A", "#4A4A52"];

function liveRaw0Status(feed: SmartHomeResponse | null) {
  return feed?.sections?.live_commerce?.[0]?.status;
}

type HomeStyles = ReturnType<typeof makeStyles>;

function Marquee({ text, style, textStyle, icon }: { text: string; style: StyleProp<ViewStyle>; textStyle: any; icon?: boolean }) {
  const x = useRef(new Animated.Value(0)).current;
  const [contentWidth, setContentWidth] = useState(0);
  const gap = 28;
  useEffect(() => {
    if (!contentWidth) return;
    x.setValue(0);
    const loop = Animated.loop(
      Animated.timing(x, { toValue: -(contentWidth + gap), duration: (contentWidth + gap) * 32, easing: Easing.linear, useNativeDriver: true })
    );
    loop.start();
    return () => loop.stop();
  }, [contentWidth, x]);
  const item = (measure: boolean) => (
    <View
      style={{ flexDirection: "row", alignItems: "center", gap: 4, flexShrink: 0 }}
      onLayout={measure ? (e) => setContentWidth(Math.round(e.nativeEvent.layout.width)) : undefined}
    >
      {icon ? <Ionicons name="trending-down" size={11} color="#FFFFFF" /> : null}
      <Text style={[textStyle, { flexShrink: 0 }]} numberOfLines={1}>{text}</Text>
    </View>
  );
  return (
    <View style={[{ overflow: "hidden" }, style]}>
      <Animated.View style={{ flexDirection: "row", alignItems: "center", width: 1600, gap, transform: [{ translateX: x }] }}>
        {item(true)}
        {item(false)}
      </Animated.View>
    </View>
  );
}

type ProductTileProps = {
  product: Product;
  width: number;
  styles: HomeStyles;
  palette: ReturnType<typeof homePalette>;
  lowestPrice: boolean;
  favorite: boolean;
  price: string;
  oldPrice: string | null;
  wholesaleText?: string | null;
  onPress: () => void;
  onToggleFavorite: () => void;
  onAddToCart: () => void;
};

const ProductTile = React.memo(ProductTileBase);

function ProductTileBase({ product, width, styles, palette, lowestPrice, favorite, price, oldPrice, wholesaleText, onPress, onToggleFavorite, onAddToCart }: ProductTileProps) {
  const images = useMemo(
    () => [...(product.images ?? []), product.image]
      .filter((uri): uri is string => Boolean(uri))
      .filter((uri, index, list) => list.indexOf(uri) === index)
      .slice(0, 5)
      .map((uri) => resolvePublicMediaUrl(uri)),
    [product.image, product.images]
  );
  const [index, setIndex] = useState(0);
  const [loadAll, setLoadAll] = useState(false);
  const discount = Number(product.discountPercent ?? 0);
  const stock = Number(product.stock ?? 0);
  const coupons = Number(product.couponsAvailable ?? 0);
  const promoEnd = product.offerEnd ? new Date(product.offerEnd).getTime() : NaN;
  // Décompte à la seconde seulement pour une promo qui finit dans moins de 24 h ; à la minute sinon.
  const promoActive = Number.isFinite(promoEnd) && promoEnd > Date.now();
  const now = useTicker(promoActive && promoEnd - Date.now() < 86_400_000 ? 1000 : 60_000, promoActive);
  const promoRemaining = Number.isFinite(promoEnd) && promoEnd > now ? Math.floor((promoEnd - now) / 1000) : 0;
  const promoDays = Math.floor(promoRemaining / 86400);
  const promoParts: string[] = [
    ...(promoDays > 0 ? [`${promoDays}j`] : []),
    String(Math.floor((promoRemaining % 86400) / 3600)).padStart(2, "0"),
    String(Math.floor((promoRemaining % 3600) / 60)).padStart(2, "0"),
    String(promoRemaining % 60).padStart(2, "0"),
  ];
  const seed = useMemo(() => String(product.id).split("").reduce((sum, ch) => sum + ch.charCodeAt(0), 0) % 5, [product.id]);

  // Avantages affichés juste après le nom (alternés avec une animation douce)
  const perks = useMemo(() => {
    const list: Array<{ key: string; icon: keyof typeof Ionicons.glyphMap; color: string; text: string }> = [];
    if (wholesaleText) list.push({ key: "gros", icon: "cube", color: "#15803D", text: wholesaleText });
    if (coupons > 0) list.push({ key: "coupon", icon: "pricetag", color: palette.accent, text: coupons > 1 ? `${coupons} coupons disponibles` : "Coupon disponible" });
    if (product.loyaltyProgram) list.push({ key: "fid", icon: "star", color: "#B7791F", text: "Points de fidélité offerts" });
    if (lowestPrice) list.push({ key: "low", icon: "ribbon", color: "#1D4ED8", text: "Meilleur prix de sa catégorie" });
    return list;
  }, [coupons, lowestPrice, palette.accent, product.loyaltyProgram, wholesaleText]);
  // Indicateurs d'activité en bas de carte
  const signals = useMemo(() => {
    const list: Array<{ icon: keyof typeof Ionicons.glyphMap; color: string; text: string }> = [];
    const sold = Number(product.soldCount30d ?? 0);
    const views = Number(product.views24h ?? 0);
    const carts = Number(product.cartAdds30d ?? 0);
    if (sold > 0) list.push({ icon: "flame", color: palette.accent, text: `${sold} acheté${sold > 1 ? "s" : ""} ce mois-ci` });
    if (views >= 3) list.push({ icon: "eye-outline", color: palette.muted, text: `${views} vues aujourd'hui` });
    if (carts >= 2) list.push({ icon: "cart-outline", color: palette.muted, text: `Dans ${carts} paniers` });
    if (product.deliveryAvailable) list.push({ icon: "checkmark-circle", color: "#15803D", text: "Livraison dans votre zone" });
    if (product.ratingCount > 0) list.push({ icon: "star", color: "#F5A623", text: `${product.rating.toFixed(1)} · ${product.ratingCount} avis` });
    return list;
  }, [palette.accent, palette.muted, product.cartAdds30d, product.deliveryAvailable, product.rating, product.ratingCount, product.soldCount30d, product.views24h]);
  // Alternance des avantages / indicateurs : seulement s'il y en a plusieurs à faire tourner.
  const rotating = perks.length > 1 || signals.length > 1;
  const tick = Math.floor(useTicker(3200, rotating) / 3200);
  const perk = perks.length > 0 ? perks[(tick + seed) % perks.length] : null;
  const perkAnim = useRef(new Animated.Value(1)).current;
  const perkKey = perk?.key;
  useEffect(() => {
    if (perks.length < 2) return;
    perkAnim.setValue(0);
    Animated.timing(perkAnim, { toValue: 1, duration: 380, easing: Easing.out(Easing.cubic), useNativeDriver: true }).start();
  }, [perkAnim, perkKey, perks.length]);

  const highlight = signals.length > 0 ? signals[(tick + seed + 2) % signals.length] : null;
  const signalAnim = useRef(new Animated.Value(1)).current;
  const highlightText = highlight?.text;
  useEffect(() => {
    if (signals.length < 2) return;
    signalAnim.setValue(0);
    Animated.timing(signalAnim, { toValue: 1, duration: 320, useNativeDriver: true }).start();
  }, [highlightText, signalAnim, signals.length]);

  // Entrée de la carte (fondu + léger glissement)
  const enter = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    Animated.timing(enter, { toValue: 1, duration: 420, delay: seed * 70, easing: Easing.out(Easing.cubic), useNativeDriver: true }).start();
  }, [enter, seed]);

  return (
    <Animated.View style={{ opacity: enter, transform: [{ translateY: enter.interpolate({ inputRange: [0, 1], outputRange: [14, 0] }) }] }}>
    <WebSafeCard style={[styles.tile, { width }]} onPress={onPress}>
      <View style={[styles.tileMedia, { height: width }]}>
        {images.length > 1 ? (
          <ScrollView
            horizontal
            pagingEnabled
            nestedScrollEnabled
            showsHorizontalScrollIndicator={false}
            onScrollBeginDrag={() => setLoadAll(true)}
            onMomentumScrollEnd={(e) => setIndex(Math.round(e.nativeEvent.contentOffset.x / width))}
          >
            {/* Photos suivantes chargées seulement quand le client fait défiler la tuile (avant : 5 photos par tuile d'emblée). */}
            {images.map((uri, i) => (i === 0 || loadAll
              ? <ProductThumb key={uri} uri={uri} style={{ width, height: width }} />
              : <View key={uri} style={{ width, height: width }} />))}
          </ScrollView>
        ) : images[0] ? (
          <ProductThumb uri={images[0]} style={styles.mediaImage} />
        ) : (
          <Text style={styles.mediaPlaceholder}>Photo à venir</Text>
        )}
        {discount > 0 ? (
          <View style={styles.discountPill}><Text style={styles.discountText}>{`-${Math.round(discount)} %`}</Text></View>
        ) : null}
        <Pressable
          accessibilityRole="button"
          accessibilityLabel={favorite ? "Retirer des favoris" : "Ajouter aux favoris"}
          hitSlop={6}
          style={styles.mediaFav}
          onPress={(e) => { e.stopPropagation?.(); onToggleFavorite(); }}
        >
          <Ionicons name={favorite ? "heart" : "heart-outline"} size={15} color={favorite ? palette.accent : "#141414"} />
        </Pressable>
        {promoRemaining > 0 ? (
          <View style={styles.tileTimer} pointerEvents="none">
            <Ionicons name="time-outline" size={11} color="#FFFFFF" />
            {promoParts.map((part, i) => (
              <React.Fragment key={`p-${i}`}>
                {i > 0 ? <Text style={styles.tileTimerSep}>:</Text> : null}
                <View style={styles.tileTimerBox}><Text style={styles.tileTimerText}>{part}</Text></View>
              </React.Fragment>
            ))}
          </View>
        ) : null}
        {images.length > 1 ? (
          <View style={styles.tileDots} pointerEvents="none">
            {images.map((uri, i) => (
              <View key={uri} style={[styles.tileDot, i === index ? styles.tileDotActive : null]} />
            ))}
          </View>
        ) : null}
      </View>

      <Text numberOfLines={1} style={styles.tileTitle}>{product.title.replace(/\n/g, " ")}</Text>
      {/* Pourquoi ce produit est là, pour CE client (« Car vous aimez Chaussures », « Vu récemment »…). */}
      {product.recommendationReason ? (
        <View style={styles.tileReason}>
          <Ionicons name="sparkles" size={10} color={palette.accent} />
          <Text numberOfLines={1} style={styles.tileReasonText}>{product.recommendationReason}</Text>
        </View>
      ) : null}
      {perk ? (
        <Animated.View
          style={[
            styles.perkRow,
            { opacity: perkAnim, transform: [{ translateX: perkAnim.interpolate({ inputRange: [0, 1], outputRange: [10, 0] }) }] },
          ]}
        >
          <Ionicons name={perk.icon} size={11} color={perk.color} />
          <Text style={[styles.perkText, { color: perk.color }]} numberOfLines={1}>{perk.text}</Text>
          {perks.length > 1 ? (
            <View style={styles.perkDots}>
              {perks.map((p) => <View key={p.key} style={[styles.perkDot, p.key === perk.key ? { backgroundColor: perk.color, width: 8 } : null]} />)}
            </View>
          ) : null}
        </Animated.View>
      ) : null}
      <View style={styles.priceRow}>
        <Text style={styles.tilePrice} numberOfLines={1}>{price}</Text>
        {oldPrice ? <Text style={styles.oldPrice} numberOfLines={1}>{oldPrice}</Text> : null}
      </View>
      {stock > 5 ? (
        <Text style={styles.tileLine} numberOfLines={1}>{`${stock} disponibles`}</Text>
      ) : stock > 0 ? (
        <Text style={[styles.tileLine, styles.tileLineUrgent]} numberOfLines={1}>{`Plus que ${stock} en stock`}</Text>
      ) : null}
      <View style={styles.tileFoot}>
        {highlight ? (
          <Animated.View
            style={[
              styles.tileHighlight,
              { opacity: signalAnim, transform: [{ translateY: signalAnim.interpolate({ inputRange: [0, 1], outputRange: [8, 0] }) }] },
            ]}
          >
            <Ionicons name={highlight.icon} size={12} color={highlight.color} />
            <Text style={[styles.tileHighlightText, { color: highlight.color }]} numberOfLines={1}>{highlight.text}</Text>
          </Animated.View>
        ) : <View style={{ flex: 1 }} />}
        <Pressable
          accessibilityRole="button"
          accessibilityLabel="Ajouter au panier"
          hitSlop={8}
          style={styles.tileCart}
          onPress={(e) => { e.stopPropagation?.(); onAddToCart(); }}
        >
          <Ionicons name="cart-outline" size={18} color={palette.text} />
        </Pressable>
      </View>
    </WebSafeCard>
    </Animated.View>
  );
}

function homePalette(themeMode: ThemeMode) {
  const isDark = themeMode !== "light";
  return {
    bg: isDark ? "#0E0E10" : "#FFFFFF",
    canvas: isDark ? "#0E0E10" : "#F6F5F2",
    surface: isDark ? "#1B1B1E" : "#F1F0ED",
    surfaceStrong: isDark ? "#26262A" : "#E7E5E0",
    border: isDark ? "#2A2A2F" : "#E5E3DE",
    text: isDark ? "#F4F4F5" : "#141414",
    muted: isDark ? "#A1A1AA" : "#6B6B6B",
    faint: isDark ? "#71717A" : "#9C9C9C",
    accent: "#C8441A",
    live: "#D92D20",
    ink: isDark ? "#F4F4F5" : "#141414",
    onInk: isDark ? "#141414" : "#FFFFFF",
  };
}

function makeStyles(themeMode: ThemeMode, _topInset: number) {
  const c = homePalette(themeMode);
  const gutter = 16;
  return StyleSheet.create({
    page: { flex: 1, backgroundColor: c.bg },
    pageContent: { paddingBottom: 28 },

    headerBlock: { backgroundColor: c.bg, width: "100%", maxWidth: 1120, alignSelf: "center" },
    header: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", paddingHorizontal: gutter, paddingTop: 8, paddingBottom: 2 },
    headerLeft: { flex: 1, minWidth: 0, gap: 2 },
    logo: { width: 62, height: 22 },
    logoStack: { width: 84, height: 26 },
    logoLight: { position: "absolute", top: 0, left: 0, tintColor: "#FFFFFF" },
    logoOverlap: { position: "absolute", top: 0, left: 0 },
    overlay: { position: "absolute", top: 0, left: 0, right: 0, zIndex: 10, borderBottomWidth: StyleSheet.hairlineWidth },
    heroTopShade: { position: "absolute", top: 0, left: 0, right: 0 },
    deliverRow: { flexDirection: "row", alignItems: "center", gap: 4 },
    deliverText: { color: c.muted, fontSize: 12.5, flexShrink: 1 },
    deliverStrong: { color: c.text, fontWeight: "700" },
    headerActions: { flexDirection: "row", gap: 10 },
    iconBtn: { width: 42, height: 42, borderRadius: 12, borderWidth: 1, borderColor: c.border, alignItems: "center", justifyContent: "center", backgroundColor: c.bg },
    iconDot: { position: "absolute", top: 7, right: 8, width: 7, height: 7, borderRadius: 4, backgroundColor: c.accent, borderWidth: 1.5, borderColor: c.ink },
    topTabs: { gap: 22, paddingRight: 8 },
    tabsRow: { flexDirection: "row", alignItems: "center", marginTop: 8, marginHorizontal: -gutter, paddingLeft: gutter, paddingRight: 10, borderBottomWidth: StyleSheet.hairlineWidth, borderBottomColor: c.border },
    liveDot: { width: 7, height: 7, borderRadius: 4, backgroundColor: "#E5322D" },
    topTabLabelRow: { flexDirection: "row", alignItems: "center", gap: 5, justifyContent: "center" },
    topTab: { paddingTop: 4, alignItems: "stretch" },
    topTabText: { color: c.muted, fontSize: 14, fontWeight: "600" },
    topTabTextActive: { color: c.text, fontWeight: "800" },
    topTabBar: { marginTop: 8, height: 2.5, borderRadius: 2, backgroundColor: "transparent" },
    topTabBarActive: { backgroundColor: c.accent },

    searchBar: { backgroundColor: c.bg, paddingHorizontal: gutter, paddingTop: 8, paddingBottom: 0, width: "100%", maxWidth: 1120, alignSelf: "center" },
    searchRow: { flexDirection: "row", alignItems: "center", gap: 10 },
    searchField: {
      flex: 1,
      height: 36,
      borderRadius: 18,
      borderWidth: 1,
      borderColor: c.border,
      backgroundColor: c.surface,
      flexDirection: "row",
      alignItems: "center",
      paddingLeft: 14,
      paddingRight: 6,
      gap: 8,
    },
    searchInput: { flex: 1, color: c.text, fontSize: 14, paddingVertical: 0, ...(Platform.OS === "web" ? ({ outlineStyle: "none" } as object) : null) },
    scanBtn: { width: 28, height: 28, alignItems: "center", justifyContent: "center" },
    iaBtn: { width: 36, height: 36, borderRadius: 18, backgroundColor: c.ink, alignItems: "center", justifyContent: "center" },
    iaBtnText: { color: c.onInk, fontSize: 13.5, fontWeight: "800" },
    suggestBox: { marginTop: 8, borderRadius: 12, borderWidth: 1, borderColor: c.border, backgroundColor: c.bg, paddingVertical: 4 },
    suggestRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingHorizontal: 12, paddingVertical: 9 },
    suggestThumb: { width: 36, height: 36, borderRadius: 8, backgroundColor: c.surface, overflow: "hidden" },
    suggestText: { color: c.text, fontSize: 13.5, fontWeight: "600" },
    suggestMeta: { color: c.muted, fontSize: 11.5, marginTop: 1 },
    searchMessage: { color: c.muted, fontSize: 12, marginTop: 8 },

    body: { width: "100%", maxWidth: 1120, alignSelf: "center" },
    hRow: { paddingHorizontal: gutter, gap: 12 },
    hRowTight: { paddingHorizontal: gutter, gap: 10 },
    mediaImage: { ...StyleSheet.absoluteFillObject, width: "100%", height: "100%" },
    mediaPlaceholder: { color: c.faint, fontSize: 11, margin: 10 },
    loadingRow: { flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 8, paddingVertical: 18 },
    loadingText: { color: c.muted, fontSize: 12.5 },

    spotWrap: { marginTop: 8 },
    spotCard: { borderRadius: 16, padding: 12, gap: 10, overflow: "hidden" },
    spotHead: { flexDirection: "row", alignItems: "flex-start", gap: 10, minHeight: 54 },
    spotName: { color: "#FFFFFF", fontSize: 16, fontWeight: "800", letterSpacing: -0.2 },
    spotHeadline: { color: "rgba(255,255,255,0.88)", fontSize: 12.5, marginTop: 1 },
    spotMetaRow: { flexDirection: "row", alignItems: "center", gap: 4, marginTop: 4 },
    spotMeta: { color: "rgba(255,255,255,0.78)", fontSize: 11.5, flexShrink: 1 },
    spotFollow: { height: 30, paddingHorizontal: 14, borderRadius: 999, backgroundColor: "#FFFFFF", alignItems: "center", justifyContent: "center" },
    spotFollowOn: { backgroundColor: "rgba(255,255,255,0.18)" },
    spotFollowText: { color: "#141414", fontSize: 12, fontWeight: "800" },
    spotFollowTextOn: { color: "#FFFFFF" },
    spotThumbs: { flexDirection: "row", gap: 6 },
    spotThumb: { borderRadius: 10, backgroundColor: "#FFFFFF", overflow: "hidden" },
    spotThumbEmpty: { alignItems: "center", justifyContent: "center", backgroundColor: "rgba(255,255,255,0.14)", padding: 6 },
    spotThumbEmptyText: { color: "#FFFFFF", fontSize: 11, fontWeight: "700", textAlign: "center" },
    dots: { flexDirection: "row", justifyContent: "center", gap: 5, marginTop: 10 },
    dot: { width: 6, height: 6, borderRadius: 3, backgroundColor: c.surfaceStrong },
    dotActive: { width: 16, backgroundColor: c.text },

    chipRow: { paddingHorizontal: gutter, gap: 8, paddingVertical: 8, alignItems: "center" },
    chipWrap: { marginTop: 4 },
    pinnedChips: { position: "absolute", left: 0, right: 0, zIndex: 9, backgroundColor: c.bg, borderBottomWidth: StyleSheet.hairlineWidth, borderBottomColor: c.border, shadowColor: "#000", shadowOpacity: 0.06, shadowRadius: 6, shadowOffset: { width: 0, height: 3 }, elevation: 3 },
    catChip: {
      flexDirection: "row",
      alignItems: "center",
      gap: 7,
      height: 38,
      paddingLeft: 4,
      paddingRight: 13,
      borderRadius: 999,
      backgroundColor: c.surface,
    },
    catChipImage: { width: 30, height: 30, borderRadius: 15, backgroundColor: c.surfaceStrong, overflow: "hidden", alignItems: "center", justifyContent: "center" },
    catChipInitials: { color: c.text, fontSize: 10.5, fontWeight: "800" },
    catChipText: { color: c.text, fontSize: 13, fontWeight: "600", maxWidth: 140 },
    catChipMore: { width: 38, height: 38, borderRadius: 19, borderWidth: 1, borderColor: c.border, alignItems: "center", justifyContent: "center" },

    section: { marginTop: 22 },
    sectionHead: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", paddingHorizontal: gutter, marginBottom: 12, gap: 10 },
    sectionTitle: { color: c.text, fontSize: 18, fontWeight: "800", letterSpacing: -0.3 },
    sectionTitlePad: { paddingHorizontal: gutter, marginBottom: 12 },

    pickCard: { width: 124, gap: 6, borderRadius: 12, backgroundColor: c.bg },
    pickMedia: { width: 124, height: 124, borderRadius: 12, backgroundColor: c.surface, overflow: "hidden", justifyContent: "flex-end" },
    pickPrice: { alignSelf: "flex-start", margin: 6, borderRadius: 999, backgroundColor: "rgba(255,255,255,0.95)", paddingHorizontal: 9, paddingVertical: 3 },
    pickPriceText: { color: "#141414", fontSize: 12, fontWeight: "800" },
    pickTag: { alignSelf: "flex-start", borderRadius: 5, paddingHorizontal: 6, paddingVertical: 2, maxWidth: 124 },
    pickTag_accent: { backgroundColor: "rgba(200,68,26,0.10)" },
    pickTag_green: { backgroundColor: "rgba(21,128,61,0.10)" },
    pickTag_blue: { backgroundColor: "rgba(29,78,216,0.10)" },
    pickTag_ink: { backgroundColor: c.surface },
    pickTagText: { fontSize: 11, fontWeight: "800" },
    pickTagText_accent: { color: c.accent },
    pickTagText_green: { color: "#15803D" },
    pickTagText_blue: { color: "#1D4ED8" },
    pickTagText_ink: { color: c.text },
    pickTitle: { color: c.text, fontSize: 12.5, lineHeight: 16, fontWeight: "700" },

    activityBar: {
      marginHorizontal: gutter,
      marginTop: 2,
      marginBottom: 6,
      height: 38,
      borderRadius: 10,
      backgroundColor: c.surface,
      flexDirection: "row",
      alignItems: "center",
      gap: 8,
      paddingLeft: 6,
      paddingRight: 10,
      overflow: "hidden",
    },
    activityIcon: { width: 26, height: 26, borderRadius: 7, backgroundColor: c.accent, alignItems: "center", justifyContent: "center" },
    skelWrap: { paddingHorizontal: 16, paddingTop: 12, gap: 14 },
    resumeWrap: { marginTop: 10, marginBottom: 2 },
    resumeHead: { flexDirection: "row", alignItems: "baseline", justifyContent: "space-between", paddingHorizontal: gutter, marginBottom: 8 },
    resumeTitle: { color: c.text, fontSize: 14.5, fontWeight: "800" },
    resumeCount: { color: c.muted, fontSize: 12 },
    resumeRow: { gap: 8, paddingHorizontal: gutter },
    resumeCard: { width: 196, flexDirection: "row", alignItems: "center", gap: 9, padding: 6, paddingRight: 10, borderRadius: 14, borderWidth: StyleSheet.hairlineWidth, borderColor: c.border, backgroundColor: c.bg },
    resumeThumb: { width: 48, height: 48, borderRadius: 10, overflow: "hidden", backgroundColor: c.surface },
    resumeName: { color: c.text, fontSize: 12.5, fontWeight: "600" },
    resumePrice: { color: c.text, fontSize: 13, fontWeight: "800", marginTop: 1 },
    resumeSignal: { color: c.muted, fontSize: 11, marginTop: 1 },
    activityText: { flex: 1, color: c.text, fontSize: 12.5, fontWeight: "600" },

    seeAll: { color: c.text, fontSize: 12.5, fontWeight: "700", textDecorationLine: "underline" },
    flashSection: { marginTop: 26 },
    flashHeadLeft: { flexDirection: "row", alignItems: "center", gap: 8, flexShrink: 1 },
    flashIcon: { width: 24, height: 24, borderRadius: 7, backgroundColor: c.accent, alignItems: "center", justifyContent: "center" },
    countdown: { flexDirection: "row", alignItems: "center", gap: 3 },
    countdownLabel: { color: c.muted, fontSize: 12, marginRight: 4 },
    countdownBox: { minWidth: 26, height: 24, borderRadius: 5, backgroundColor: c.ink, alignItems: "center", justifyContent: "center", paddingHorizontal: 3 },
    countdownText: { color: c.onInk, fontSize: 12.5, fontWeight: "800", fontVariant: ["tabular-nums"] },
    countdownSep: { color: c.text, fontSize: 13, fontWeight: "800" },
    flashCard: { width: 148, backgroundColor: "transparent" },
    flashEyebrow: { color: c.accent, fontSize: 11, fontWeight: "800", letterSpacing: 0.8, textTransform: "uppercase", marginBottom: 2 },
    flashHead: { marginHorizontal: gutter, flexDirection: "row", alignItems: "center", gap: 10 },
    flashHeadIcon: { width: 28, height: 28, borderRadius: 9, backgroundColor: c.accent, alignItems: "center", justifyContent: "center" },
    flashHeadTitle: { color: c.text, fontSize: 18, fontWeight: "900", letterSpacing: -0.3 },
    flashHeadSub: { color: c.muted, fontSize: 12, marginTop: 1 },
    flashHeadLink: { color: c.text, fontSize: 13, fontWeight: "800" },
    flashTimeChip: { position: "absolute", left: 6, bottom: 6, right: 6, flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 7, height: 22, borderRadius: 11, backgroundColor: "rgba(200,68,26,0.92)", alignSelf: "flex-start" },
    flashTimeText: { color: "#FFFFFF", fontSize: 11, fontWeight: "700", flexShrink: 1 },
    reasonText: { color: c.accent, fontSize: 11.5, fontWeight: "600", marginTop: 2 },
    flashMedia: { width: 148, height: 172, borderRadius: 14, backgroundColor: c.surface, overflow: "hidden" },
    flashBanner: { marginHorizontal: gutter, borderRadius: 16, overflow: "hidden", flexDirection: "row", alignItems: "center", paddingVertical: 14, paddingLeft: 10, paddingRight: 14, gap: 8, minHeight: 112 },
    flashBannerBolt: { marginRight: -2 },
    flashBannerTitle: { color: "#FFFFFF", fontSize: 24, lineHeight: 26, fontWeight: "900", fontStyle: "italic", letterSpacing: -0.5 },
    flashBannerTitleAccent: { color: "#FDBA2C" },
    flashBannerSub: { color: "rgba(255,255,255,0.86)", fontSize: 11.5, marginTop: 4 },
    flashBannerRight: { alignItems: "flex-end", gap: 10 },
    flashBannerBadge: { backgroundColor: c.accent, borderRadius: 8, paddingHorizontal: 10, paddingVertical: 4, transform: [{ rotate: "-6deg" }], alignItems: "center" },
    flashBannerBadgeTop: { color: "#FFFFFF", fontSize: 10, fontWeight: "900" },
    flashBannerBadgeMain: { color: "#FFFFFF", fontSize: 22, lineHeight: 24, fontWeight: "900", fontStyle: "italic" },
    flashBannerCta: { flexDirection: "row", alignItems: "center", gap: 4, backgroundColor: "#FFFFFF", borderRadius: 999, paddingHorizontal: 14, paddingVertical: 7 },
    flashBannerCtaText: { color: "#141414", fontSize: 12.5, fontWeight: "800" },
    flashBadges: { position: "absolute", top: 8, left: 8, gap: 6, alignItems: "flex-start" },
    flashDiscount: { backgroundColor: c.accent, borderRadius: 6, paddingHorizontal: 7, paddingVertical: 3 },
    flashDiscountText: { color: "#FFFFFF", fontSize: 11.5, fontWeight: "900" },
    flashTag: { flexDirection: "row", alignItems: "center", gap: 3, backgroundColor: "#FFFFFF", borderRadius: 999, paddingHorizontal: 7, paddingVertical: 2 },
    flashTagText: { color: c.accent, fontSize: 10.5, fontWeight: "800" },
    flashCountdown: { position: "absolute", left: 6, right: 6, bottom: 6, borderRadius: 10, backgroundColor: "rgba(14,14,16,0.86)", paddingVertical: 6, paddingHorizontal: 6, gap: 4 },
    flashCountdownHead: { flexDirection: "row", alignItems: "center", gap: 4 },
    flashCountdownLabel: { color: "#FFFFFF", fontSize: 10.5, fontWeight: "600" },
    flashCountdownRow: { flexDirection: "row", alignItems: "flex-start", justifyContent: "center", gap: 2 },
    flashCountdownCell: { alignItems: "center", gap: 1 },
    flashCountdownBox: { minWidth: 28, height: 22, borderRadius: 5, backgroundColor: c.accent, alignItems: "center", justifyContent: "center", paddingHorizontal: 3 },
    flashCountdownNum: { color: "#FFFFFF", fontSize: 12.5, fontWeight: "900", fontVariant: ["tabular-nums"] },
    flashCountdownUnit: { color: "rgba(255,255,255,0.8)", fontSize: 8.5, fontWeight: "600" },
    flashCountdownSep: { color: "#FFFFFF", fontSize: 13, fontWeight: "900", marginTop: 2 },
    flashBody: { paddingTop: 8, paddingHorizontal: 2, gap: 2 },
    flashTitle: { color: c.text, fontSize: 13, fontWeight: "600" },
    flashRating: { flexDirection: "row", alignItems: "center", gap: 3 },
    flashRatingValue: { color: c.text, fontSize: 12, fontWeight: "700" },
    flashRatingMuted: { color: c.muted, fontSize: 11.5 },
    flashOldRow: { flexDirection: "row", alignItems: "center", gap: 6, minHeight: 18 },
    flashSmallChip: { borderRadius: 4, backgroundColor: "rgba(200,68,26,0.12)", paddingHorizontal: 5, paddingVertical: 1 },
    flashSmallChipText: { color: c.accent, fontSize: 10.5, fontWeight: "800" },
    flashPriceLine: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", gap: 6 },
    flashCartIcon: { width: 28, height: 28, borderRadius: 14, backgroundColor: c.accent, alignItems: "center", justifyContent: "center" },

    heroWrap: { marginTop: 12, marginBottom: 4 },
    heroSlide: { overflow: "hidden", borderRadius: 20, backgroundColor: "#1C1D20", justifyContent: "flex-end", padding: 18 },
    heroBottomShade: { position: "absolute", left: 0, right: 0, bottom: 0, height: 150 },
    heroCopy: { gap: 8 },
    heroFoot: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", marginTop: 4 },
    heroCta: { flexDirection: "row", alignItems: "center", gap: 6, height: 36, paddingHorizontal: 16, borderRadius: 12, backgroundColor: "#FFFFFF" },
    heroCtaText: { color: "#141414", fontSize: 13.5, fontWeight: "800" },
    heroTag: { alignSelf: "flex-start", backgroundColor: "rgba(255,255,255,0.14)", borderRadius: 999, paddingHorizontal: 10, paddingVertical: 4 },
    heroTagText: { color: "#F2C3A6", fontSize: 11, fontWeight: "800", letterSpacing: 1 },
    heroTitle: { color: "#FFFFFF", fontSize: 22, lineHeight: 26, fontWeight: "900", letterSpacing: -0.4 },
    heroThumbs: { flexDirection: "row", gap: 8 },
    heroThumb: { width: 66, height: 88, borderRadius: 8, borderWidth: 2, borderColor: "rgba(255,255,255,0.9)", overflow: "hidden", backgroundColor: c.surface, justifyContent: "flex-end", alignItems: "center" },
    heroThumbPrice: { marginBottom: 6, backgroundColor: "#FFFFFF", borderRadius: 999, paddingHorizontal: 7, paddingVertical: 2, maxWidth: 76 },
    heroThumbPriceText: { color: c.accent, fontSize: 11, fontWeight: "900" },
    heroDots: { flexDirection: "row", alignItems: "center", gap: 5 },
    heroDot: { width: 6, height: 6, borderRadius: 3, backgroundColor: "rgba(255,255,255,0.55)" },
    heroDotActive: { width: 16, backgroundColor: "#FFFFFF" },

    prefsBtn: { width: 30, height: 30, borderRadius: 15, borderWidth: 0, borderColor: c.border, backgroundColor: c.bg, alignItems: "center", justifyContent: "center" },
    prefsBackdrop: { flex: 1, backgroundColor: "rgba(0,0,0,0.35)", justifyContent: "flex-end" },
    prefsSheet: { backgroundColor: c.bg, borderTopLeftRadius: 20, borderTopRightRadius: 20, paddingHorizontal: 18, paddingTop: 10, paddingBottom: 30, gap: 4 },
    prefsGrabber: { alignSelf: "center", width: 38, height: 4, borderRadius: 2, backgroundColor: c.surfaceStrong, marginBottom: 10 },
    prefsTitle: { color: c.text, fontSize: 18, fontWeight: "800", marginBottom: 6 },
    prefsRow: { flexDirection: "row", alignItems: "center", gap: 12, paddingVertical: 12, borderBottomWidth: StyleSheet.hairlineWidth, borderBottomColor: c.border },
    prefsIcon: { width: 36, height: 36, borderRadius: 10, backgroundColor: c.surface, alignItems: "center", justifyContent: "center" },
    prefsLabel: { flex: 1, color: c.text, fontSize: 14.5, fontWeight: "600" },
    prefsValue: { color: c.muted, fontSize: 13.5 },
    prefsChips: { flexDirection: "row", gap: 6, flexWrap: "wrap", justifyContent: "flex-end", flexShrink: 1 },
    prefsChip: { borderRadius: 999, borderWidth: 1, borderColor: c.border, paddingHorizontal: 11, paddingVertical: 5 },
    prefsChipActive: { backgroundColor: c.ink, borderColor: c.ink },
    prefsChipText: { color: c.text, fontSize: 12.5, fontWeight: "700" },
    prefsChipTextActive: { color: c.onInk },
    flashTimer: {
      position: "absolute",
      left: 8,
      bottom: 8,
      flexDirection: "row",
      alignItems: "center",
      gap: 4,
      backgroundColor: "rgba(14,14,16,0.78)",
      borderRadius: 999,
      paddingHorizontal: 8,
      paddingVertical: 3,
    },
    flashTimerText: { color: "#FFFFFF", fontSize: 11, fontWeight: "800", fontVariant: ["tabular-nums"] },
    flashPriceRow: { flexDirection: "row", alignItems: "baseline", gap: 6, flexWrap: "wrap" },
    cardTimer: { flexDirection: "row", alignItems: "center", gap: 3, marginTop: 5 },
    cardTimerBox: { minWidth: 22, height: 20, borderRadius: 4, backgroundColor: c.ink, alignItems: "center", justifyContent: "center", paddingHorizontal: 3 },
    cardTimerText: { color: c.onInk, fontSize: 11, fontWeight: "800", fontVariant: ["tabular-nums"] },
    cardTimerSep: { color: c.text, fontSize: 11, fontWeight: "800" },
    cardTimerPlain: { color: c.accent, fontSize: 11.5, fontWeight: "700" },
    lowestText: { color: c.accent, fontSize: 11.5, fontWeight: "700", marginTop: 3 },
    flashPrice: { color: c.text, fontSize: 15.5, fontWeight: "900", letterSpacing: -0.2, marginTop: 2 },
    lowestChip: { height: 20, borderRadius: 5, backgroundColor: c.accent, justifyContent: "center", paddingHorizontal: 6, marginTop: 3 },
    lowestChipText: { color: "#FFFFFF", fontSize: 10.5, fontWeight: "800" },
    flashTrack: { height: 5, borderRadius: 3, backgroundColor: c.surfaceStrong, overflow: "hidden", marginTop: 6 },
    flashFill: { position: "absolute", left: 0, top: 0, bottom: 0, borderRadius: 3, backgroundColor: c.accent },
    flashBarText: { color: c.muted, fontSize: 11.5, fontWeight: "600", marginTop: 2 },

    perkRow: { flexDirection: "row", alignItems: "center", gap: 4, height: 17 },
    perkText: { fontSize: 11.5, fontWeight: "700", flexShrink: 1 },
    perkDots: { flexDirection: "row", gap: 2, marginLeft: "auto", paddingLeft: 4 },
    perkDot: { width: 4, height: 4, borderRadius: 2, backgroundColor: "rgba(128,128,128,0.35)" },
    tileCart: { width: 30, height: 30, borderRadius: 15, borderWidth: 1, borderColor: c.border, alignItems: "center", justifyContent: "center" },
    tileTimer: { position: "absolute", left: 6, bottom: 6, flexDirection: "row", alignItems: "center", gap: 2, backgroundColor: "rgba(14,14,16,0.82)", borderRadius: 8, paddingHorizontal: 5, paddingVertical: 3 },
    tileTimerBox: { minWidth: 20, height: 18, borderRadius: 4, backgroundColor: c.accent, alignItems: "center", justifyContent: "center", paddingHorizontal: 2 },
    tileTimerText: { color: "#FFFFFF", fontSize: 10.5, fontWeight: "900", fontVariant: ["tabular-nums"] },
    tileTimerSep: { color: "#FFFFFF", fontSize: 10.5, fontWeight: "900" },
    tileBand: { position: "absolute", left: 0, right: 0, bottom: 0, height: 22, backgroundColor: "rgba(200,68,26,0.92)", justifyContent: "center", paddingHorizontal: 6 },
    tileBandText: { color: "#FFFFFF", fontSize: 11, fontWeight: "800" },

    themeRow: { paddingTop: 16 },
    themeCard: { borderRadius: 14, borderWidth: 1, borderColor: c.border, backgroundColor: c.bg, padding: 12, gap: 10 },
    themeTitle: { color: c.text, fontSize: 15.5, fontWeight: "800", letterSpacing: -0.2 },
    themeGrid: { flexDirection: "row", flexWrap: "wrap", columnGap: 8, rowGap: 10 },
    themeCellMedia: { borderRadius: 9, backgroundColor: c.surface, overflow: "hidden" },
    themeCellPrice: { color: c.text, fontSize: 12.5, fontWeight: "700", marginTop: 4 },

    gridSection: { marginTop: 26, paddingTop: 18, borderTopWidth: 8, borderTopColor: c.canvas },
    clearChip: { flexDirection: "row", alignItems: "center", gap: 4, borderRadius: 999, backgroundColor: c.surface, paddingHorizontal: 10, paddingVertical: 5 },
    clearChipText: { color: c.text, fontSize: 12, fontWeight: "700" },
    grid: { flexDirection: "row", flexWrap: "wrap", paddingHorizontal: gutter, columnGap: 12, rowGap: 18 },

    tile: { gap: 3 },
    tileMedia: { width: "100%", borderRadius: 10, backgroundColor: c.surface, overflow: "hidden", marginBottom: 5 },
    mediaFav: { position: "absolute", top: 8, right: 8, width: 30, height: 30, borderRadius: 15, backgroundColor: "rgba(255,255,255,0.92)", alignItems: "center", justifyContent: "center" },
    discountPill: { position: "absolute", top: 8, left: 8, backgroundColor: c.accent, borderRadius: 6, paddingHorizontal: 7, paddingVertical: 3 },
    discountText: { color: "#FFFFFF", fontSize: 11, fontWeight: "800" },
    tileDots: { position: "absolute", bottom: 8, left: 0, right: 0, flexDirection: "row", justifyContent: "center", gap: 4 },
    tileDot: { width: 5, height: 5, borderRadius: 3, backgroundColor: "rgba(255,255,255,0.65)" },
    tileDotActive: { width: 14, backgroundColor: "#FFFFFF" },
    tileTitle: { color: c.text, fontSize: 13.5 },
    tileReason: { flexDirection: "row", alignItems: "center", gap: 4, marginTop: 2 },
    tileReasonText: { color: c.accent, fontSize: 11.5, fontWeight: "600", flexShrink: 1 },
    sectionSub: { color: c.muted, fontSize: 12, marginTop: 2 },
    priceRow: { flexDirection: "row", alignItems: "baseline", gap: 6, flexWrap: "wrap" },
    tilePrice: { color: c.text, fontSize: 17, fontWeight: "800", letterSpacing: -0.3 },
    oldPrice: { color: c.faint, fontSize: 12, textDecorationLine: "line-through" },
    tileLine: { color: c.text, fontSize: 12.5 },
    tileLineUrgent: { color: c.accent, fontWeight: "600" },
    tileMeta: { color: c.muted, fontSize: 11.5 },
    tileFoot: { flexDirection: "row", alignItems: "center", gap: 6, marginTop: 2, minHeight: 22 },
    tileHighlight: { flex: 1, flexDirection: "row", alignItems: "center", gap: 4, minWidth: 0 },
    tileHighlightText: { fontSize: 12, fontWeight: "600", flexShrink: 1 },

    liveTile: { borderRadius: 12, overflow: "hidden", backgroundColor: "#1C1C1F", padding: 12, justifyContent: "space-between" },
    liveTop: { flexDirection: "row", alignItems: "center", gap: 6 },
    liveBadge: { backgroundColor: c.live, borderRadius: 4, paddingHorizontal: 6, paddingVertical: 2 },
    liveBadgeSoon: { backgroundColor: "rgba(255,255,255,0.22)" },
    liveBadgeText: { color: "#FFFFFF", fontSize: 10, fontWeight: "900", letterSpacing: 0.4 },
    viewersBadge: { backgroundColor: "rgba(0,0,0,0.55)", borderRadius: 4, paddingHorizontal: 6, paddingVertical: 2 },
    viewersText: { color: "#FFFFFF", fontSize: 10.5, fontWeight: "700" },
    liveTileEyebrow: { color: "rgba(255,255,255,0.75)", fontSize: 10.5, fontWeight: "800", letterSpacing: 1.2 },
    liveTileTitle: { color: "#FFFFFF", fontSize: 19, lineHeight: 23, fontWeight: "800", letterSpacing: -0.3 },
    liveTileShop: { color: "rgba(255,255,255,0.8)", fontSize: 12 },
    liveTileCta: { alignSelf: "flex-start", marginTop: 4, backgroundColor: "#FFFFFF", borderRadius: 999, paddingHorizontal: 16, paddingVertical: 8 },
    liveTileCtaText: { color: "#141414", fontSize: 13, fontWeight: "800" },
    liveTileMore: { color: "rgba(255,255,255,0.7)", fontSize: 11 },

    emptyState: { alignItems: "center", gap: 6, paddingVertical: 28, paddingHorizontal: 32 },
    emptyTitle: { color: c.text, fontSize: 14.5, fontWeight: "800" },
    emptyText: { color: c.muted, fontSize: 12.5, textAlign: "center", lineHeight: 18 },

    footer: { flexDirection: "row", justifyContent: "center", flexWrap: "wrap", gap: 8, marginTop: 28, paddingHorizontal: gutter },
    footerItem: { flexDirection: "row", alignItems: "center", gap: 5, borderRadius: 999, borderWidth: 1, borderColor: c.border, paddingHorizontal: 12, paddingVertical: 7 },
    footerText: { color: c.muted, fontSize: 12, fontWeight: "600" },
  });
}
