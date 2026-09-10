import React, { useEffect, useMemo, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
  Animated,
  Easing,
  Image,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
  useWindowDimensions,
} from "react-native";
import { LinearGradient } from "expo-linear-gradient";
import * as Location from "expo-location";

import { useTheme } from "../context/ThemeContext";
import StoresMapSurface from "../components/StoresMapSurface";
import type { MapUserLocation, StoresMapShop } from "../components/StoresMapSurface.types";
import type { BoutiqueRef } from "./BoutiqueScreen";
import { apiGetJson } from "../api/http";
import { endpoints } from "../api/endpoints";

type ApiBoutique = {
  id: number;
  name: string;
  type_id?: number;
  type_name?: string;
  city?: string;
  country_id?: number;
  country_name?: string;
  products?: number;
  rating?: number;
  reviews?: number;
  slides?: string[];
  cover_image?: string | null;
  promo_count?: number;
  is_promoted?: boolean;
  latitude?: number | null;
  longitude?: number | null;
  logo_url?: string | null;
};

type ApiBoutiquesResponse = {
  success: boolean;
  boutiques?: ApiBoutique[];
  filters?: {
    types?: { id: number; name: string }[];
    countries?: { id: number; name: string }[];
  };
};

type Props = {
  onOpenBoutique?: (boutique: BoutiqueRef) => void;
  onOpenCart?: () => void;
  onOpenConversations?: () => void;
  onBack?: () => void;
  cartCount?: number;
  unreadCount?: number;
};

type FilterTab = "global" | "around" | "shops" | "products" | "promos" | "vip";

type Category = {
  key: string;
  label: string;
  icon: keyof typeof Ionicons.glyphMap;
  accent: string;
};

type Shop = {
  id: string;
  name: string;
  badge?: { label: string; tone: "premium" | "vip" };
  rating: number;
  reviews: number;
  distanceKm: number;
  description: string;
  isOpen: boolean;
  fastDelivery: boolean;
  cover: string;
  city: string;
  category: string;
  typeId?: number;
  products: number;
  promoCount: number;
  isPromoted: boolean;
  logoUrl?: string | null;
  latitude?: number;
  longitude?: number;
};

const STORE_TYPE_ICONS: Array<keyof typeof Ionicons.glyphMap> = [
  "storefront-outline",
  "shirt-outline",
  "phone-portrait-outline",
  "hardware-chip-outline",
  "home-outline",
  "sparkles-outline",
  "football-outline",
  "car-sport-outline",
  "diamond-outline",
  "restaurant-outline",
  "briefcase-outline",
  "grid-outline",
];

const STORE_TYPE_ACCENTS = [
  "#A855F7",
  "#EC4899",
  "#22D3EE",
  "#60A5FA",
  "#34D399",
  "#F472B6",
  "#F59E0B",
  "#EF4444",
  "#C084FC",
  "#84CC16",
  "#14B8A6",
  "#7C3AED",
];

const FILTER_TABS: { key: FilterTab; label: string; icon: keyof typeof Ionicons.glyphMap }[] = [
  { key: "global", label: "Global", icon: "globe-outline" },
  { key: "around", label: "Autour de moi", icon: "location-outline" },
  { key: "shops", label: "Boutiques", icon: "storefront-outline" },
  { key: "products", label: "Produits", icon: "cube-outline" },
  { key: "promos", label: "Promos", icon: "pricetag-outline" },
];

const SHOPS: Shop[] = [];
const FEATURED: Shop[] = [];

function distanceKmBetween(lat1: number, lon1: number, lat2: number, lon2: number): number {
  const toRad = (value: number) => (value * Math.PI) / 180;
  const earthKm = 6371;
  const dLat = toRad(lat2 - lat1);
  const dLon = toRad(lon2 - lon1);
  const a =
    Math.sin(dLat / 2) * Math.sin(dLat / 2) +
    Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) * Math.sin(dLon / 2);
  return earthKm * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}
const HERO_SLIDES = [
  {
    eyebrow: "NAIL SUPPLY",
    titleStart: "Trouvez les meilleures",
    titleAccent: "boutiques",
    titleEnd: "ongle prÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¨s de vous",
    subtitle: "Produits professionnels ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ Boutiques vÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©rifiÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©es ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ Livraison rapide",
    cta: "Explorer les boutiques",
    image: "https://images.unsplash.com/photo-1604654894610-df63bc536371?auto=format&fit=crop&w=900&q=70",
  },
  {
    eyebrow: "PRO TOOLS",
    titleStart: "Le matÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©riel",
    titleAccent: "professionnel",
    titleEnd: "ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â  portÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©e de main",
    subtitle: "Lampes UV ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ Ponceuses ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ Pinceaux premium",
    cta: "Voir le catalogue",
    image: "https://images.unsplash.com/photo-1632345031435-8727f6897d53?auto=format&fit=crop&w=900&q=70",
  },
  {
    eyebrow: "NAIL ART",
    titleStart: "Inspirations &",
    titleAccent: "tendances",
    titleEnd: "exclusives",
    subtitle: "DÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©cors, strass et stickers premium",
    cta: "DÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©couvrir",
    image: "https://images.unsplash.com/photo-1610992015734-bc8e2c8a4e1f?auto=format&fit=crop&w=900&q=70",
  },
];

export default function StoresScreen({
  onOpenBoutique,
  onOpenCart,
  onOpenConversations,
  onBack,
  cartCount = 0,
  unreadCount = 0,
}: Props) {
  const { colors, mode } = useTheme();
  const { width } = useWindowDimensions();
  const isDark = mode === "dark";

  const [search, setSearch] = useState("");
  const [activeTab, setActiveTab] = useState<FilterTab>("global");
  const [activeCategory, setActiveCategory] = useState<string | null>(null);
  const [heroIndex, setHeroIndex] = useState(0);
  const [userLocation, setUserLocation] = useState<MapUserLocation | null>(null);
  const [liveBoutiques, setLiveBoutiques] = useState<ApiBoutique[] | null>(null);
  const [storeTypes, setStoreTypes] = useState<{ id: number; name: string }[]>([]);
  const [sortMode, setSortMode] = useState<"new-old" | "rating" | "promos" | "a-z">("new-old");
  const [loadingShops, setLoadingShops] = useState(false);
  const heroAnim = useRef(new Animated.Value(0)).current;

  // Fetch real boutiques from PHP API
  useEffect(() => {
    let cancelled = false;
    setLoadingShops(true);
    (async () => {
      const path = `${endpoints.stores.listStores.path}?page=1&per_page=60&orderby=new-old`;
      const res = await apiGetJson<ApiBoutiquesResponse>(path, {
        timeoutMs: 10000,
        cacheKey: "stores.screen.page1.per60.new-old",
        cacheTtlMs: 10 * 60 * 1000,
        staleTtlMs: 24 * 60 * 60 * 1000,
        cacheMode: "cache-first",
      });
      if (cancelled) return;
      setLoadingShops(false);
      if (res.ok && res.data?.success && Array.isArray(res.data.boutiques)) {
        setLiveBoutiques(res.data.boutiques);
        setStoreTypes(res.data.filters?.types ?? []);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, []);

  // Auto-rotate hero
  useEffect(() => {
    const id = setInterval(() => {
      setHeroIndex((i) => (i + 1) % HERO_SLIDES.length);
    }, 4500);
    return () => clearInterval(id);
  }, []);

  // Get user location for the map
  useEffect(() => {
    let cancelled = false;
    (async () => {
      try {
        const { status } = await Location.requestForegroundPermissionsAsync();
        if (status !== "granted") return;
        const pos = await Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.Balanced });
        if (!cancelled) {
          setUserLocation({
            latitude: pos.coords.latitude,
            longitude: pos.coords.longitude,
            accuracy: pos.coords.accuracy ?? undefined,
          });
        }
      } catch {
        // ignore
      }
    })();
    return () => {
      cancelled = true;
    };
  }, []);

  // Pulse animation for "you are here" pin
  useEffect(() => {
    Animated.loop(
      Animated.sequence([
        Animated.timing(heroAnim, { toValue: 1, duration: 1400, easing: Easing.out(Easing.quad), useNativeDriver: true }),
        Animated.timing(heroAnim, { toValue: 0, duration: 200, useNativeDriver: true }),
      ])
    ).start();
  }, [heroAnim]);

  const pulseScale = heroAnim.interpolate({ inputRange: [0, 1], outputRange: [0.9, 1.6] });
  const pulseOpacity = heroAnim.interpolate({ inputRange: [0, 1], outputRange: [0.55, 0] });

  const slide = HERO_SLIDES[heroIndex];

  const dynamicCategories: Category[] = useMemo(
    () =>
      storeTypes
        .filter((type) => type.id > 0 && type.name.trim().length > 0)
        .slice(0, 18)
        .map((type, index) => ({
          key: String(type.id),
          label: type.name,
          icon: STORE_TYPE_ICONS[index % STORE_TYPE_ICONS.length],
          accent: STORE_TYPE_ACCENTS[index % STORE_TYPE_ACCENTS.length],
        })),
    [storeTypes]
  );

  // Convert live API boutiques into local Shop shape used by the UI cards.
  const liveShops: Shop[] = useMemo(() => {
    if (!liveBoutiques) return [];
    return liveBoutiques.map((b) => {
      const cover = b.cover_image || (Array.isArray(b.slides) && b.slides[0]) || b.logo_url || "";
      const isPremium = (b.products ?? 0) >= 20 || (b.rating ?? 0) >= 4.7;
      const isVip = (b.reviews ?? 0) >= 100;
      const latitude = typeof b.latitude === "number" && Number.isFinite(b.latitude) ? b.latitude : undefined;
      const longitude = typeof b.longitude === "number" && Number.isFinite(b.longitude) ? b.longitude : undefined;
      const distanceKm =
        userLocation && latitude != null && longitude != null
          ? distanceKmBetween(userLocation.latitude, userLocation.longitude, latitude, longitude)
          : 0;
      const promoCount = Number(b.promo_count ?? 0) || 0;
      const productCount = Number(b.products ?? 0) || 0;
      return {
        id: String(b.id),
        name: b.name || "Boutique",
        badge: isVip
          ? { label: "VIP", tone: "vip" }
          : isPremium
            ? { label: "Premium", tone: "premium" }
            : undefined,
        rating: Number(b.rating ?? 0) || 0,
        reviews: Number(b.reviews ?? 0) || 0,
        distanceKm,
        description:
          b.type_name && b.city
            ? `${b.type_name} - ${b.city}${b.country_name ? ", " + b.country_name : ""}`
            : b.type_name || b.city || `${productCount} produits disponibles`,
        isOpen: true,
        fastDelivery: productCount >= 5,
        cover,
        city: b.city || b.country_name || "",
        category: b.type_name || "Boutique",
        typeId: b.type_id,
        products: productCount,
        promoCount,
        isPromoted: Boolean(b.is_promoted) || promoCount > 0,
        logoUrl: b.logo_url ?? null,
        latitude,
        longitude,
      } as Shop;
    });
  }, [liveBoutiques, userLocation]);

  const allShops: Shop[] = useMemo(() => liveShops, [liveShops]);

  const mapShops: StoresMapShop[] = useMemo(
    () =>
      allShops.map((s) => ({
        id: s.id,
        name: s.name,
        city: s.city,
        rating: s.rating,
        category: s.category,
        products: s.products,
        logo_url: s.logoUrl,
        latitude: s.latitude,
        longitude: s.longitude,
        distanceKm: s.distanceKm,
      })),
    [allShops]
  );

  const filteredShops = useMemo(() => {
    const q = search.trim().toLowerCase();
    const categoryId = activeCategory ? Number(activeCategory) : 0;
    const matches = allShops.filter((s) => {
      if (categoryId > 0 && s.typeId !== categoryId) return false;
      if (activeTab === "promos" && !s.isPromoted) return false;
      if (activeTab === "products" && s.products <= 0) return false;
      if (activeTab === "vip" && s.badge?.tone !== "vip") return false;
      if (!q) return true;
      return (
        s.name.toLowerCase().includes(q) ||
        (s.description || "").toLowerCase().includes(q) ||
        (s.city || "").toLowerCase().includes(q) ||
        (s.category || "").toLowerCase().includes(q)
      );
    });

    return matches.sort((a, b) => {
      if (activeTab === "around") return a.distanceKm - b.distanceKm;
      if (sortMode === "rating") return b.rating - a.rating || b.reviews - a.reviews;
      if (sortMode === "promos") return b.promoCount - a.promoCount || b.products - a.products;
      if (sortMode === "a-z") return a.name.localeCompare(b.name);
      return Number(b.id) - Number(a.id);
    });
  }, [search, allShops, activeCategory, activeTab, sortMode]);

  const featuredShops: Shop[] = useMemo(() => {
    return [...liveShops]
      .sort((a, b) => b.rating - a.rating || b.reviews - a.reviews)
      .slice(0, 6);
  }, [liveShops]);

  const styles = useMemo(() => makeStyles(isDark, colors, width), [isDark, colors, width]);

  const handleOpenShop = (shop: Shop) => {
    const live = liveBoutiques?.find((b) => String(b.id) === shop.id);
    onOpenBoutique?.({
      id: shop.id,
      name: shop.name,
      rating: shop.rating,
      category: shop.category,
      city: shop.city,
      products: live?.products ?? shop.products,
      coverImage: shop.cover,
      slides: live?.slides,
    });
  };

  return (
    <ScrollView style={styles.root} contentContainerStyle={styles.content} showsVerticalScrollIndicator={false}>
      {/* Search bar + back */}
      <View style={styles.topRow}>
        <ActionIcon icon="arrow-back" onPress={onBack} styles={styles} />
        <View style={styles.searchBox}>
          <Ionicons name="search" size={14} color={isDark ? "rgba(255,255,255,0.55)" : "#7A7A8A"} />
          <TextInput
            value={search}
            onChangeText={setSearch}
            placeholder="Rechercher un produit, une boutique..."
            placeholderTextColor={isDark ? "rgba(255,255,255,0.45)" : "#7A7A8A"}
            style={styles.searchInput}
          />
          <Pressable accessibilityRole="button" style={styles.searchSubmit}>
            <Ionicons name="search" size={14} color="#FFFFFF" />
          </Pressable>
        </View>
      </View>

      {/* Filter tabs */}
      <ScrollView
        horizontal
        showsHorizontalScrollIndicator={false}
        contentContainerStyle={styles.tabsRow}
      >
        {FILTER_TABS.map((tab) => {
          const isActive = activeTab === tab.key;
          return (
            <Pressable
              key={tab.key}
              accessibilityRole="button"
              onPress={() => setActiveTab(tab.key)}
              style={[styles.tabChip, isActive && styles.tabChipActive]}
            >
              <Ionicons
                name={tab.icon}
                size={12}
                color={isActive ? "#FFFFFF" : isDark ? "rgba(255,255,255,0.7)" : "#5B5B6E"}
              />
              <Text style={[styles.tabChipText, isActive && styles.tabChipTextActive]}>{tab.label}</Text>
            </Pressable>
          );
        })}
        <Pressable
          accessibilityRole="button"
          onPress={() => setActiveTab("vip")}
          style={[styles.tabChip, styles.tabChipVip]}
        >
          <Ionicons name="heart" size={12} color="#D4A017" />
          <Text style={styles.tabChipVipText}>VIP</Text>
        </Pressable>
      </ScrollView>

      {/* Hero banner */}
      <View style={styles.heroCard}>
        <Image source={{ uri: slide.image }} style={styles.heroImage} />
        <LinearGradient
          colors={["rgba(76,29,149,0.92)", "rgba(76,29,149,0.50)", "rgba(76,29,149,0.10)"]}
          start={{ x: 0, y: 0.5 }}
          end={{ x: 1, y: 0.5 }}
          style={StyleSheet.absoluteFillObject}
        />
        <View style={styles.heroContent}>
          <View style={styles.heroEyebrowPill}>
            <Text style={styles.heroEyebrowText}>{slide.eyebrow}</Text>
          </View>
          <Text style={styles.heroTitle}>
            {slide.titleStart} <Text style={styles.heroTitleAccent}>{slide.titleAccent}</Text> {slide.titleEnd}
          </Text>
          <Text style={styles.heroSubtitle}>{slide.subtitle}</Text>
          <Pressable accessibilityRole="button" style={styles.heroCta}>
            <Text style={styles.heroCtaText}>{slide.cta}</Text>
          </Pressable>
        </View>
        <View style={styles.heroDots}>
          {HERO_SLIDES.map((_, i) => (
            <View key={i} style={[styles.heroDot, i === heroIndex && styles.heroDotActive]} />
          ))}
        </View>
      </View>

      {/* Categories boutique */}
      <View style={styles.sectionHeader}>
        <Text style={styles.sectionTitle}>Categories boutique</Text>
        <Pressable accessibilityRole="button" style={styles.sectionLinkBtn}>
          <Text style={styles.sectionLink}>Voir tout</Text>
          <Ionicons name="chevron-forward" size={11} color="#A855F7" />
        </Pressable>
      </View>

      <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.categoriesRow}>
        {dynamicCategories.length === 0 && !loadingShops ? (
          <View style={styles.categoryEmptyCard}>
            <Ionicons name="storefront-outline" size={16} color="#A855F7" />
            <Text style={styles.categoryEmptyText}>Aucune categorie boutique chargee</Text>
          </View>
        ) : null}
        {dynamicCategories.map((cat) => {
          const isActive = activeCategory === cat.key;
          return (
            <Pressable
              key={cat.key}
              accessibilityRole="button"
              onPress={() => setActiveCategory(isActive ? null : cat.key)}
              style={[styles.categoryCard, isActive && styles.categoryCardActive]}
            >
              <View style={[styles.categoryIconWrap, { backgroundColor: cat.accent + "22" }]} >
                <Ionicons name={cat.icon} size={20} color={cat.accent} />
              </View>
              <Text numberOfLines={2} style={styles.categoryLabel}>
                {cat.label}
              </Text>
            </Pressable>
          );
        })}
      </ScrollView>

      {/* Filters bar */}
      <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.filterBarRow}>
        <FilterPill
          label="Trier"
          value={sortMode === "rating" ? "Mieux notees" : sortMode === "promos" ? "Promotions" : sortMode === "a-z" ? "A-Z" : "Nouveautes"}
          onPress={() => setSortMode(sortMode === "new-old" ? "rating" : sortMode === "rating" ? "promos" : sortMode === "promos" ? "a-z" : "new-old")}
          styles={styles}
        />
        <FilterPill label="Emplacement" value={activeTab === "around" ? "Autour de moi" : "Toutes"} onPress={() => setActiveTab("around")} styles={styles} />
        <FilterPill label="Distance" value={userLocation ? "Proches" : "Carte"} onPress={() => setActiveTab("around")} styles={styles} />
        <FilterPill label="Note" value={sortMode === "rating" ? "Actif" : "Toutes"} onPress={() => setSortMode("rating")} styles={styles} />
        <Pressable accessibilityRole="button" onPress={() => setActiveCategory(null)} style={styles.filterMore}>
          <Text style={styles.filterMoreText}>Plus de filtres</Text>
          <Ionicons name="options-outline" size={12} color={isDark ? "#FFFFFF" : "#1A1A2E"} />
        </Pressable>
      </ScrollView>

      {/* Real-time map */}
      <View style={styles.mapCard}>
        <View style={styles.mapSurfaceWrap}>
          <StoresMapSurface
            shops={mapShops}
            userLocation={userLocation}
            onSelectShop={(shop) => {
              const live = liveShops.find((s) => s.id === shop.id);
              if (live) handleOpenShop(live);
            }}
          />
          <View pointerEvents="none" style={styles.mapPulseWrap}>
            <Animated.View style={[styles.mapPulse, { transform: [{ scale: pulseScale }], opacity: pulseOpacity }]} />
            <View style={styles.mapPin}>
              <View style={styles.mapPinDot} />
            </View>
            <View style={styles.mapPinLabel}>
              <Text style={styles.mapPinLabelText}>Vous etes ici</Text>
            </View>
          </View>
        </View>
        <View style={styles.mapOverlayCard}>
          <Text style={styles.mapOverlayTitle}>
            {loadingShops
              ? "Chargement des boutiques..."
              : `${allShops.length} boutique${allShops.length > 1 ? "s" : ""} trouvee${allShops.length > 1 ? "s" : ""}`}
          </Text>
          <Pressable accessibilityRole="button" style={styles.mapOverlayBtn}>
            <Ionicons name="location" size={11} color="#FFFFFF" />
            <Text style={styles.mapOverlayBtnText}>Voir sur la carte</Text>
          </Pressable>
        </View>
      </View>

      {/* Boutiques autour de vous */}
      <View style={styles.sectionHeader}>
        <Text style={styles.sectionTitle}>Boutiques autour de vous</Text>
        <Pressable accessibilityRole="button" style={styles.sectionLinkBtn}>
          <Text style={styles.sectionLink}>Voir tout</Text>
          <Ionicons name="chevron-forward" size={11} color="#A855F7" />
        </Pressable>
      </View>

      <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.shopsRow}>
        {loadingShops
          ? [0, 1, 2].map((index) => <ShopCardSkeleton key={`near-skeleton-${index}`} styles={styles} />)
          : filteredShops.slice(0, 12).map((shop) => (
              <ShopCard key={`near-${shop.id}`} shop={shop} onPress={() => handleOpenShop(shop)} styles={styles} />
            ))}
      </ScrollView>

      {/* Boutiques en vedette */}
      <View style={styles.sectionHeader}>
        <Text style={styles.sectionTitle}>Boutiques en vedette</Text>
        <Pressable accessibilityRole="button" style={styles.sectionLinkBtn}>
          <Text style={styles.sectionLink}>Voir tout</Text>
          <Ionicons name="chevron-forward" size={11} color="#A855F7" />
        </Pressable>
      </View>

      <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.shopsRow}>
        {loadingShops
          ? [0, 1, 2].map((index) => <ShopCardSkeleton key={`featured-skeleton-${index}`} styles={styles} compact />)
          : featuredShops.map((shop) => (
              <ShopCard key={`feat-${shop.id}`} shop={shop} onPress={() => handleOpenShop(shop)} styles={styles} compact />
            ))}
      </ScrollView>

      {/* Toutes les boutiques */}
      <View style={styles.sectionHeader}>
        <Text style={styles.sectionTitle}>Toutes les boutiques</Text>
        <Text style={styles.sectionCount}>
          {loadingShops ? "Chargement..." : `${filteredShops.length} resultat${filteredShops.length > 1 ? "s" : ""}`}
        </Text>
      </View>

      <View style={styles.shopsGrid}>
        {loadingShops
          ? [0, 1, 2, 3].map((index) => (
              <View key={`grid-skeleton-${index}`} style={styles.shopsGridItem}>
                <ShopCardSkeleton styles={styles} grid />
              </View>
            ))
          : filteredShops.map((shop) => (
              <View key={`all-${shop.id}`} style={styles.shopsGridItem}>
                <ShopCard shop={shop} onPress={() => handleOpenShop(shop)} styles={styles} grid />
              </View>
            ))}
        {!loadingShops && filteredShops.length === 0 ? (
          <View style={styles.emptyStateCard}>
            <View style={styles.emptyStateIcon}>
              <Ionicons name="storefront-outline" size={22} color="#A855F7" />
            </View>
            <Text style={styles.emptyStateTitle}>Aucune boutique trouvee</Text>
            <Text style={styles.emptyStateText}>Essayez une autre recherche ou modifiez vos filtres.</Text>
          </View>
        ) : null}
        {null}
        {false ? (
          <View style={{ width: "100%", paddingVertical: 24, alignItems: "center" }}>
            <Text style={{ color: isDark ? "rgba(255,255,255,0.6)" : "#7A7A8A", fontSize: 12 }}>
              Aucune boutique trouvee</Text>
          </View>
        ) : null}
      </View>

      <View style={{ height: 24 }} />
    </ScrollView>
  );
}

function ActionIcon({
  icon,
  badge,
  onPress,
  styles,
}: {
  icon: keyof typeof Ionicons.glyphMap;
  badge?: number;
  onPress?: () => void;
  styles: ReturnType<typeof makeStyles>;
}) {
  return (
    <Pressable accessibilityRole="button" onPress={onPress} style={styles.actionIcon}>
      <Ionicons name={icon} size={14} color={styles._isDark ? "#FFFFFF" : "#1A1A2E"} />
      {badge && badge > 0 ? (
        <View style={styles.actionBadge}>
          <Text style={styles.actionBadgeText}>{badge > 9 ? "9+" : String(badge)}</Text>
        </View>
      ) : null}
    </Pressable>
  );
}

function FilterPill({
  label,
  value,
  styles,
  onPress,
}: {
  label: string;
  value: string;
  styles: ReturnType<typeof makeStyles>;
  onPress?: () => void;
}) {
  return (
    <Pressable accessibilityRole="button" onPress={onPress} style={styles.filterPill}>
      <View>
        <Text style={styles.filterPillLabel}>{label}</Text>
        <Text style={styles.filterPillValue}>{value}</Text>
      </View>
      <Ionicons name="chevron-down" size={11} color={styles._isDark ? "rgba(255,255,255,0.6)" : "#7A7A8A"} />
    </Pressable>
  );
}

function ShopCard({
  shop,
  onPress,
  styles,
  compact,
  grid,
}: {
  shop: Shop;
  onPress: () => void;
  styles: ReturnType<typeof makeStyles>;
  compact?: boolean;
  grid?: boolean;
}) {
  return (
    <Pressable
      accessibilityRole="button"
      onPress={onPress}
      style={[styles.shopCard, compact && styles.shopCardCompact, grid && styles.shopCardGrid]}
    >
      <View style={styles.shopCover}>
        <Image source={{ uri: shop.cover }} style={StyleSheet.absoluteFillObject} />
        <Pressable accessibilityRole="button" style={styles.shopFav}>
          <Ionicons name="heart-outline" size={12} color="#FFFFFF" />
        </Pressable>
        <View style={styles.shopTopBadges}>
          <Text style={styles.shopName}>{shop.name}</Text>
          {shop.badge ? (
            <View
              style={[
                styles.shopBadge,
                shop.badge.tone === "vip" ? styles.shopBadgeVip : styles.shopBadgePremium,
              ]}
            >
              <Ionicons name="star" size={9} color={shop.badge.tone === "vip" ? "#D4A017" : "#FFFFFF"} />
              <Text
                style={[
                  styles.shopBadgeText,
                  shop.badge.tone === "vip" ? styles.shopBadgeTextVip : null,
                ]}
              >
                {shop.badge.label}
              </Text>
            </View>
          ) : null}
        </View>
      </View>

      {compact ? null : (
        <View style={styles.shopBody}>
          <View style={styles.shopMetaRow}>
            <View style={styles.shopRating}>
              <Ionicons name="star" size={10} color="#FACC15" />
              <Text style={styles.shopRatingText}>{shop.rating.toFixed(1)}</Text>
              <Text style={styles.shopRatingReviews}>({shop.reviews})</Text>
            </View>
            <View style={styles.shopDistance}>
              <Ionicons name="location-outline" size={10} color={styles._isDark ? "rgba(255,255,255,0.65)" : "#7A7A8A"} />
              <Text style={styles.shopDistanceText}>{shop.distanceKm.toFixed(1)} km</Text>
            </View>
          </View>
          <Text numberOfLines={2} style={styles.shopDescription}>
            {shop.description}
          </Text>
          <View style={styles.shopFooter}>
            {shop.fastDelivery ? <Text style={styles.shopFooterText}>Livraison rapide</Text> : null}
            {shop.isOpen ? (
              <View style={styles.shopOpenBadge}>
                <Text style={styles.shopOpenText}>Ouvert</Text>
              </View>
            ) : null}
          </View>
          <Pressable accessibilityRole="button" onPress={onPress} style={styles.shopCta}>
            <Text style={styles.shopCtaText}>Voir la boutique</Text>
          </Pressable>
        </View>
      )}
    </Pressable>
  );
}

function ShopCardSkeleton({
  styles,
  compact,
  grid,
}: {
  styles: ReturnType<typeof makeStyles>;
  compact?: boolean;
  grid?: boolean;
}) {
  return (
    <View style={[styles.shopCard, compact && styles.shopCardCompact, grid && styles.shopCardGrid]}>
      <View style={styles.shopSkeletonCover} />
      {compact ? null : (
        <View style={styles.shopBody}>
          <View style={styles.shopSkeletonMetaRow}>
            <View style={styles.shopSkeletonBadge} />
            <View style={styles.shopSkeletonBadgeSmall} />
          </View>
          <View style={styles.shopSkeletonLineWide} />
          <View style={styles.shopSkeletonLineMedium} />
          <View style={styles.shopSkeletonLineNarrow} />
        </View>
      )}
    </View>
  );
}

function makeStyles(isDark: boolean, colors: any, viewportWidth: number) {
  const cardBg = isDark ? "rgba(255,255,255,0.04)" : "#FFFFFF";
  const cardBorder = isDark ? "rgba(255,255,255,0.08)" : "#EAEAF0";
  const textColor = isDark ? "#FFFFFF" : "#1A1A2E";
  const textMuted = isDark ? "rgba(255,255,255,0.65)" : "#6A6A7E";
  const shopsGridItemWidth = viewportWidth >= 680 ? "32%" : "48.5%";

  return StyleSheet.create({
    _isDark: { display: "none" } as any, // hack to expose via styles for components
    root: { flex: 1, backgroundColor: isDark ? "#0B0814" : "#F4F4F8" },
    content: { paddingHorizontal: 12, paddingTop: 10, gap: 12 },

    // Top
    topRow: { flexDirection: "row", alignItems: "center", gap: 6 },
    searchBox: {
      flex: 1,
      flexDirection: "row",
      alignItems: "center",
      gap: 6,
      paddingHorizontal: 10,
      paddingVertical: 6,
      borderRadius: 999,
      backgroundColor: cardBg,
      borderWidth: 1,
      borderColor: cardBorder,
    },
    searchInput: { flex: 1, color: textColor, fontSize: 11, fontWeight: "600", paddingVertical: 0 },
    searchSubmit: {
      width: 26,
      height: 26,
      borderRadius: 13,
      backgroundColor: "#7C3AED",
      alignItems: "center",
      justifyContent: "center",
    },
    actionIcon: {
      width: 30,
      height: 30,
      borderRadius: 15,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: cardBg,
      borderWidth: 1,
      borderColor: cardBorder,
    },
    actionBadge: {
      position: "absolute",
      top: -3,
      right: -3,
      minWidth: 14,
      height: 14,
      paddingHorizontal: 3,
      borderRadius: 7,
      backgroundColor: "#EC4899",
      alignItems: "center",
      justifyContent: "center",
    },
    actionBadgeText: { color: "#FFFFFF", fontSize: 8, fontWeight: "900" },

    // Tabs
    tabsRow: { gap: 6, paddingRight: 6, alignItems: "center" },
    tabChip: {
      flexDirection: "row",
      alignItems: "center",
      gap: 4,
      paddingHorizontal: 10,
      paddingVertical: 6,
      borderRadius: 999,
      backgroundColor: cardBg,
      borderWidth: 1,
      borderColor: cardBorder,
    },
    tabChipActive: { backgroundColor: "#7C3AED", borderColor: "#7C3AED" },
    tabChipText: { color: textMuted, fontWeight: "800", fontSize: 11 },
    tabChipTextActive: { color: "#FFFFFF" },
    tabChipVip: { borderColor: "rgba(212,160,23,0.55)" },
    tabChipVipText: { color: "#D4A017", fontWeight: "900", fontSize: 11 },

    // Hero
    heroCard: {
      height: 170,
      borderRadius: 14,
      overflow: "hidden",
      backgroundColor: "#1F1233",
      position: "relative",
    },
    heroImage: { ...StyleSheet.absoluteFillObject, width: "100%", height: "100%" },
    heroContent: { flex: 1, padding: 14, justifyContent: "center", gap: 6 },
    heroEyebrowPill: {
      alignSelf: "flex-start",
      paddingHorizontal: 8,
      paddingVertical: 3,
      borderRadius: 999,
      backgroundColor: "rgba(168,85,247,0.40)",
    },
    heroEyebrowText: { color: "#F0ABFC", fontWeight: "900", fontSize: 9 },
    heroTitle: { color: "#FFFFFF", fontSize: 17, fontWeight: "900", lineHeight: 22, maxWidth: "70%" },
    heroTitleAccent: { color: "#C084FC" },
    heroSubtitle: { color: "rgba(255,255,255,0.78)", fontSize: 10, fontWeight: "600", maxWidth: "70%" },
    heroCta: {
      alignSelf: "flex-start",
      marginTop: 6,
      paddingHorizontal: 12,
      paddingVertical: 7,
      borderRadius: 999,
      backgroundColor: "#7C3AED",
    },
    heroCtaText: { color: "#FFFFFF", fontWeight: "900", fontSize: 11 },
    heroDots: {
      position: "absolute",
      bottom: 8,
      left: 0,
      right: 0,
      flexDirection: "row",
      justifyContent: "center",
      gap: 4,
    },
    heroDot: { width: 5, height: 5, borderRadius: 3, backgroundColor: "rgba(255,255,255,0.45)" },
    heroDotActive: { backgroundColor: "#A855F7", width: 16 },

    // Section
    sectionHeader: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    sectionTitle: { color: textColor, fontWeight: "900", fontSize: 13 },
    sectionLinkBtn: { flexDirection: "row", alignItems: "center", gap: 2 },
    sectionLink: { color: "#A855F7", fontWeight: "900", fontSize: 11 },
    sectionCount: { color: textMuted, fontWeight: "700", fontSize: 10 },

    // Categories
    categoriesRow: { gap: 8, paddingRight: 6 },
    categoryCard: {
      width: 78,
      paddingVertical: 8,
      paddingHorizontal: 4,
      borderRadius: 12,
      alignItems: "center",
      justifyContent: "center",
      gap: 6,
      backgroundColor: cardBg,
      borderWidth: 1,
      borderColor: cardBorder,
    },
    categoryCardActive: { borderColor: "#A855F7", backgroundColor: "rgba(168,85,247,0.10)" },
    categoryIconWrap: {
      width: 44,
      height: 44,
      borderRadius: 22,
      alignItems: "center",
      justifyContent: "center",
    },
    categoryLabel: { color: textColor, fontWeight: "800", fontSize: 9.5, textAlign: "center", lineHeight: 12 },
    categoryEmptyCard: {
      minWidth: 220,
      flexDirection: "row",
      alignItems: "center",
      gap: 8,
      paddingHorizontal: 12,
      paddingVertical: 10,
      borderRadius: 12,
      backgroundColor: cardBg,
      borderWidth: 1,
      borderColor: cardBorder,
    },
    categoryEmptyText: { color: textMuted, fontWeight: "800", fontSize: 11 },

    // Filter bar
    filterBarRow: { gap: 6, paddingRight: 6 },
    filterPill: {
      flexDirection: "row",
      alignItems: "center",
      gap: 6,
      paddingHorizontal: 10,
      paddingVertical: 6,
      borderRadius: 10,
      backgroundColor: cardBg,
      borderWidth: 1,
      borderColor: cardBorder,
      minWidth: 88,
    },
    filterPillLabel: { color: textMuted, fontSize: 8.5, fontWeight: "700" },
    filterPillValue: { color: textColor, fontSize: 11, fontWeight: "800" },
    filterMore: {
      flexDirection: "row",
      alignItems: "center",
      gap: 5,
      paddingHorizontal: 10,
      paddingVertical: 8,
      borderRadius: 10,
      backgroundColor: cardBg,
      borderWidth: 1,
      borderColor: cardBorder,
    },
    filterMoreText: { color: textColor, fontSize: 11, fontWeight: "800" },

    // Map
    mapCard: {
      height: 180,
      borderRadius: 14,
      overflow: "hidden",
      backgroundColor: isDark ? "#1A1230" : "#EDE9FE",
      borderWidth: 1,
      borderColor: cardBorder,
      position: "relative",
    },
    mapSurfaceWrap: { ...StyleSheet.absoluteFillObject },
    mapPulseWrap: {
      position: "absolute",
      top: 0,
      left: 0,
      right: 0,
      bottom: 0,
      alignItems: "center",
      justifyContent: "center",
    },
    mapPulse: {
      position: "absolute",
      width: 60,
      height: 60,
      borderRadius: 30,
      backgroundColor: "rgba(168,85,247,0.35)",
    },
    mapPin: {
      width: 28,
      height: 28,
      borderRadius: 14,
      backgroundColor: "#A855F7",
      alignItems: "center",
      justifyContent: "center",
      borderWidth: 2,
      borderColor: "#FFFFFF",
    },
    mapPinDot: { width: 10, height: 10, borderRadius: 5, backgroundColor: "#FFFFFF" },
    mapPinLabel: {
      position: "absolute",
      marginTop: 70,
      paddingHorizontal: 8,
      paddingVertical: 3,
      borderRadius: 6,
      backgroundColor: "rgba(0,0,0,0.65)",
    },
    mapPinLabelText: { color: "#FFFFFF", fontWeight: "800", fontSize: 9 },
    mapOverlayCard: {
      position: "absolute",
      right: 10,
      top: 10,
      maxWidth: 150,
      padding: 10,
      borderRadius: 10,
      backgroundColor: "rgba(11,8,20,0.85)",
      borderWidth: 1,
      borderColor: "rgba(168,85,247,0.35)",
      gap: 6,
    },
    mapOverlayTitle: { color: "#FFFFFF", fontWeight: "900", fontSize: 11, lineHeight: 14 },
    mapOverlayBtn: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "center",
      gap: 4,
      paddingVertical: 6,
      borderRadius: 8,
      backgroundColor: "#7C3AED",
    },
    mapOverlayBtnText: { color: "#FFFFFF", fontWeight: "800", fontSize: 10 },

    // Shop card
    shopsRow: { gap: 10, paddingRight: 6 },
    shopCard: {
      width: 158,
      borderRadius: 14,
      overflow: "hidden",
      backgroundColor: cardBg,
      borderWidth: 1,
      borderColor: cardBorder,
    },
    shopSkeletonCover: { height: 96, backgroundColor: isDark ? "#1B1630" : "#ECE7F8" },
    shopSkeletonMetaRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", marginBottom: 10 },
    shopSkeletonBadge: { width: 58, height: 16, borderRadius: 999, backgroundColor: isDark ? "#2A2342" : "#DDD6F8" },
    shopSkeletonBadgeSmall: { width: 38, height: 16, borderRadius: 999, backgroundColor: isDark ? "#211A36" : "#EEE8FB" },
    shopSkeletonLineWide: { width: "84%", height: 12, borderRadius: 999, backgroundColor: isDark ? "#30274C" : "#DDD6F8" },
    shopSkeletonLineMedium: { width: "62%", height: 10, borderRadius: 999, marginTop: 8, backgroundColor: isDark ? "#261F3F" : "#E9E3FA" },
    shopSkeletonLineNarrow: { width: "74%", height: 10, borderRadius: 999, marginTop: 10, backgroundColor: isDark ? "#221B39" : "#F1EDFC" },
    emptyStateCard: {
      width: "100%",
      alignItems: "center",
      justifyContent: "center",
      paddingVertical: 24,
      paddingHorizontal: 18,
      borderRadius: 14,
      borderWidth: 1,
      borderColor: cardBorder,
      backgroundColor: cardBg,
      gap: 8,
    },
    emptyStateIcon: {
      width: 46,
      height: 46,
      borderRadius: 23,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: isDark ? "rgba(168,85,247,0.16)" : "#F3E8FF",
    },
    emptyStateTitle: { color: textColor, fontSize: 14, fontWeight: "900" },
    emptyStateText: { color: textMuted, fontSize: 11, fontWeight: "700", textAlign: "center", lineHeight: 16 },
    shopCardCompact: { width: 120 },
    shopCardGrid: { width: "100%" },
    shopsGrid: {
      flexDirection: "row",
      flexWrap: "wrap",
      justifyContent: "space-between",
      rowGap: 10,
    },
    shopsGridItem: { width: shopsGridItemWidth },
    shopCover: { width: "100%", height: 90, position: "relative", backgroundColor: "#1F1233" },
    shopFav: {
      position: "absolute",
      right: 6,
      top: 6,
      width: 22,
      height: 22,
      borderRadius: 11,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "rgba(0,0,0,0.4)",
    },
    shopTopBadges: {
      position: "absolute",
      left: 6,
      top: 6,
      gap: 4,
      alignItems: "flex-start",
      maxWidth: "75%",
    },
    shopName: {
      color: "#FFFFFF",
      fontWeight: "900",
      fontSize: 11,
      backgroundColor: "rgba(0,0,0,0.45)",
      paddingHorizontal: 6,
      paddingVertical: 3,
      borderRadius: 6,
      overflow: "hidden",
    },
    shopBadge: {
      flexDirection: "row",
      alignItems: "center",
      gap: 3,
      paddingHorizontal: 6,
      paddingVertical: 2,
      borderRadius: 999,
    },
    shopBadgePremium: { backgroundColor: "rgba(168,85,247,0.85)" },
    shopBadgeVip: { backgroundColor: "rgba(0,0,0,0.6)", borderWidth: 1, borderColor: "#D4A017" },
    shopBadgeText: { color: "#FFFFFF", fontWeight: "900", fontSize: 9 },
    shopBadgeTextVip: { color: "#D4A017" },

    shopBody: { padding: 8, gap: 5 },
    shopMetaRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    shopRating: { flexDirection: "row", alignItems: "center", gap: 3 },
    shopRatingText: { color: textColor, fontWeight: "900", fontSize: 10 },
    shopRatingReviews: { color: textMuted, fontWeight: "700", fontSize: 9 },
    shopDistance: { flexDirection: "row", alignItems: "center", gap: 2 },
    shopDistanceText: { color: textMuted, fontWeight: "700", fontSize: 9 },
    shopDescription: { color: textColor, fontWeight: "700", fontSize: 10, lineHeight: 13 },
    shopFooter: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    shopFooterText: { color: textMuted, fontWeight: "700", fontSize: 9 },
    shopOpenBadge: { paddingHorizontal: 6, paddingVertical: 2, borderRadius: 999, backgroundColor: "rgba(34,197,94,0.18)" },
    shopOpenText: { color: "#22C55E", fontWeight: "900", fontSize: 9 },
    shopCta: {
      marginTop: 4,
      paddingVertical: 7,
      borderRadius: 8,
      alignItems: "center",
      backgroundColor: "rgba(168,85,247,0.18)",
    },
    shopCtaText: { color: "#A855F7", fontWeight: "900", fontSize: 10 },
  } as any) as any;
}
