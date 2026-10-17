import React, { useEffect, useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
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
import { resolvePublicMediaUrl } from "../config/api";
import ShopSpotlightCarousel, { buildShopSpotlights } from "../components/home/ShopSpotlights";
import type { SmartHomeResponse } from "../modules/home/types";
import type { Product } from "../types/Product";
import { useAuth } from "../auth/AuthContext";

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
  onOpenProduct?: (product: Product) => void;
  onOpenNotifications?: () => void;
  onBack?: () => void;
  notificationCount?: number;
};

type FilterTab = "global" | "around" | "shops" | "products" | "promos" | "vip";

type Category = {
  key: string;
  label: string;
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

function formatKm(km: number) {
  if (km < 1) return `${Math.max(50, Math.round(km * 10) * 100)} m`;
  return `${km.toFixed(km < 10 ? 1 : 0).replace(".", ",")} km`;
}

type QuickFilterKey = "all" | "around" | "rating" | "promos" | "vip";

const QUICK_FILTERS: { key: QuickFilterKey; label: string }[] = [
  { key: "all", label: "Toutes" },
  { key: "around", label: "Autour de moi" },
  { key: "rating", label: "Mieux notées" },
  { key: "promos", label: "Promotions" },
  { key: "vip", label: "VIP" },
];

export default function StoresScreen({
  onOpenBoutique,
  onOpenProduct,
  onOpenNotifications,
  onBack,
  notificationCount = 0,
}: Props) {
  const { colors, mode } = useTheme();
  const { width } = useWindowDimensions();
  const isDark = mode === "dark";

  const [search, setSearch] = useState("");
  const [activeTab, setActiveTab] = useState<FilterTab>("global");
  const [activeCategory, setActiveCategory] = useState<string | null>(null);
  const [userLocation, setUserLocation] = useState<MapUserLocation | null>(null);
  const [liveBoutiques, setLiveBoutiques] = useState<ApiBoutique[] | null>(null);
  const [storeTypes, setStoreTypes] = useState<{ id: number; name: string }[]>([]);
  const [sortMode, setSortMode] = useState<"new-old" | "rating" | "promos" | "a-z">("new-old");
  const [loadingShops, setLoadingShops] = useState(false);
  const { sessionId } = useAuth();
  const [spotlightFeed, setSpotlightFeed] = useState<SmartHomeResponse | null>(null);

  useEffect(() => {
    let cancelled = false;
    void apiGetJson<SmartHomeResponse>(`${endpoints.products.homeMobile.path}?limit=40`, {
      sessionId,
      timeoutMs: 15000,
      cacheKey: "stores.spotlights.home40",
      cacheTtlMs: 5 * 60 * 1000,
      staleTtlMs: 24 * 60 * 60 * 1000,
      cacheMode: "cache-first",
    }).then((res) => {
      if (!cancelled && res.ok && res.data?.success) setSpotlightFeed(res.data);
    });
    return () => { cancelled = true; };
  }, [sessionId]);

  const spotlights = useMemo(() => buildShopSpotlights(spotlightFeed), [spotlightFeed]);

  // Boutiques réelles (API)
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

  // Localisation (pour « Autour de moi »)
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
        // localisation refusée ou indisponible
      }
    })();
    return () => {
      cancelled = true;
    };
  }, []);

  const dynamicCategories: Category[] = useMemo(
    () =>
      storeTypes
        .filter((type) => type.id > 0 && type.name.trim().length > 0)
        .slice(0, 18)
        .map((type) => ({ key: String(type.id), label: type.name })),
    [storeTypes]
  );

  const liveShops: Shop[] = useMemo(() => {
    if (!liveBoutiques) return [];
    return liveBoutiques.map((b) => {
      const cover = resolvePublicMediaUrl(b.cover_image || (Array.isArray(b.slides) && b.slides[0]) || b.logo_url || "");
      const isPremium = (b.products ?? 0) >= 20 || (b.rating ?? 0) >= 4.7;
      const isVip = (b.reviews ?? 0) >= 100;
      const latitude = typeof b.latitude === "number" && Number.isFinite(b.latitude) ? b.latitude : undefined;
      const longitude = typeof b.longitude === "number" && Number.isFinite(b.longitude) ? b.longitude : undefined;
      const hasDistance = userLocation && latitude != null && longitude != null;
      const distanceKm = hasDistance ? distanceKmBetween(userLocation.latitude, userLocation.longitude, latitude, longitude) : -1;
      const promoCount = Number(b.promo_count ?? 0) || 0;
      const productCount = Number(b.products ?? 0) || 0;
      return {
        id: String(b.id),
        name: b.name || "Boutique",
        badge: isVip ? { label: "VIP", tone: "vip" } : isPremium ? { label: "Premium", tone: "premium" } : undefined,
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
        logoUrl: b.logo_url ? resolvePublicMediaUrl(b.logo_url) : null,
        latitude,
        longitude,
      } as Shop;
    });
  }, [liveBoutiques, userLocation]);

  const allShops: Shop[] = liveShops;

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
        distanceKm: Math.max(0, s.distanceKm),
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
      if (activeTab === "around") {
        // Les boutiques sans position passent après celles dont on connaît la distance
        const da = a.distanceKm < 0 ? Number.MAX_SAFE_INTEGER : a.distanceKm;
        const db = b.distanceKm < 0 ? Number.MAX_SAFE_INTEGER : b.distanceKm;
        return da - db;
      }
      if (sortMode === "rating") return b.rating - a.rating || b.reviews - a.reviews;
      if (sortMode === "promos") return b.promoCount - a.promoCount || b.products - a.products;
      if (sortMode === "a-z") return a.name.localeCompare(b.name);
      return Number(b.id) - Number(a.id);
    });
  }, [search, allShops, activeCategory, activeTab, sortMode]);

  const styles = useMemo(() => makeStyles(isDark, colors, width), [isDark, colors, width]);

  // Photo de chaque catégorie = couverture d'une boutique de cette catégorie, et nombre de boutiques
  const categoryMeta = useMemo(() => {
    const meta: Record<string, { cover?: string; count: number }> = {};
    liveShops.forEach((shop) => {
      const key = String(shop.typeId ?? "");
      if (!key) return;
      const row = meta[key] || (meta[key] = { count: 0 });
      row.count += 1;
      if (!row.cover && shop.cover) row.cover = shop.cover;
    });
    return meta;
  }, [liveShops]);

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

  const ink = isDark ? "#F4F4F5" : "#141414";
  const muted = isDark ? "#A1A1AA" : "#6B6B6B";
  const columns = width >= 680 ? 4 : 2;
  const pageWidth = Math.min(width, 1120);
  const tileWidth = Math.floor((pageWidth - 32 - 12 * (columns - 1)) / columns);

  const quickFilter: QuickFilterKey =
    activeTab === "around" ? "around"
      : activeTab === "promos" ? "promos"
        : activeTab === "vip" ? "vip"
          : sortMode === "rating" ? "rating"
            : "all";

  const applyQuickFilter = (key: QuickFilterKey) => {
    if (key === "around") { setActiveTab("around"); return; }
    if (key === "promos") { setActiveTab("promos"); setSortMode("promos"); return; }
    if (key === "vip") { setActiveTab("vip"); return; }
    setActiveTab("global");
    setSortMode(key === "rating" ? "rating" : "new-old");
  };

  const showRank = quickFilter === "rating" && !search.trim() && activeCategory === null;
  const heading =
    quickFilter === "around" ? "Autour de vous"
      : quickFilter === "rating" ? "Les mieux notées"
        : quickFilter === "promos" ? "En promotion"
          : quickFilter === "vip" ? "Boutiques VIP"
            : activeCategory ? (dynamicCategories.find((c) => c.key === activeCategory)?.label ?? "Boutiques")
              : "Toutes les boutiques";

  return (
    <ScrollView style={styles.root} contentContainerStyle={styles.content} showsVerticalScrollIndicator={false} stickyHeaderIndices={[0]} keyboardShouldPersistTaps="handled">
      {/* Barre fixe : retour · recherche · notifications, puis filtres */}
      <View style={styles.sticky}>
        <View style={styles.topRow}>
          <Pressable accessibilityRole="button" accessibilityLabel="Retour" hitSlop={8} onPress={onBack} style={styles.roundBtn}>
            <Ionicons name="arrow-back" size={20} color={ink} />
          </Pressable>
          <View style={styles.searchBox}>
            <Ionicons name="search-outline" size={16} color={muted} />
            <TextInput
              value={search}
              onChangeText={setSearch}
              placeholder="Rechercher une boutique"
              placeholderTextColor={isDark ? "#71717A" : "#9C9C9C"}
              style={styles.searchInput}
              returnKeyType="search"
              autoCorrect={false}
            />
            {search.length > 0 ? (
              <Pressable accessibilityRole="button" accessibilityLabel="Effacer" hitSlop={8} onPress={() => setSearch("")}>
                <Ionicons name="close-circle" size={16} color={muted} />
              </Pressable>
            ) : null}
          </View>
          <Pressable accessibilityRole="button" accessibilityLabel="Notifications" hitSlop={6} style={styles.roundBtn} onPress={onOpenNotifications}>
            <Ionicons name="notifications-outline" size={20} color={ink} />
            {notificationCount > 0 ? (
              <View style={styles.bellBadge}><Text style={styles.bellBadgeText}>{notificationCount > 9 ? "9+" : notificationCount}</Text></View>
            ) : null}
          </Pressable>
        </View>
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.tabsRow}>
          {QUICK_FILTERS.map((filter) => {
            const active = quickFilter === filter.key;
            return (
              <Pressable
                key={filter.key}
                accessibilityRole="tab"
                accessibilityState={{ selected: active }}
                style={styles.tab}
                onPress={() => applyQuickFilter(filter.key)}
              >
                <Text style={[styles.tabText, active ? styles.tabTextActive : null]}>{filter.label}</Text>
                <View style={[styles.tabUnderline, active ? styles.tabUnderlineActive : null]} />
              </Pressable>
            );
          })}
        </ScrollView>
      </View>

      {/* Catégories de boutiques : cartes photo */}
      {dynamicCategories.length > 0 ? (
        <View style={styles.catSection}>
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.catRow}>
            {dynamicCategories.map((cat) => {
              const active = activeCategory === cat.key;
              const meta = categoryMeta[cat.key];
              return (
                <Pressable
                  key={cat.key}
                  accessibilityRole="button"
                  accessibilityState={{ selected: active }}
                  style={[styles.catChip, active ? styles.catChipActive : null]}
                  onPress={() => setActiveCategory(active ? null : cat.key)}
                >
                  <Text numberOfLines={1} style={[styles.catLabel, active ? styles.catLabelActive : null]}>{cat.label}</Text>
                  <Text style={[styles.catCount, active ? styles.catLabelActive : null]}>{meta?.count ?? 0}</Text>
                </Pressable>
              );
            })}
          </ScrollView>
        </View>
      ) : null}

      {quickFilter === "all" && !search.trim() && activeCategory === null && spotlights.length > 0 ? (
        <View style={styles.spotlightWrap}>
          <Text style={styles.spotlightTitle}>Boutiques à la une</Text>
          <ShopSpotlightCarousel
            spotlights={spotlights}
            cardWidth={width >= 680 ? 360 : Math.min(Math.round(width * 0.84), 340)}
            onOpenBoutique={onOpenBoutique}
            onOpenProduct={onOpenProduct}
          />
        </View>
      ) : null}

      {quickFilter === "around" ? (
        <View style={styles.mapCard}>
          <StoresMapSurface
            shops={mapShops}
            userLocation={userLocation}
            onSelectShop={(shop) => {
              const target = liveShops.find((s) => s.id === shop.id);
              if (target) handleOpenShop(target);
            }}
          />
          {!userLocation ? (
            <View style={styles.mapHint}>
              <Ionicons name="location-outline" size={13} color="#FFFFFF" />
              <Text style={styles.mapHintText}>Activez la localisation pour trier par distance</Text>
            </View>
          ) : null}
        </View>
      ) : null}

      <View style={styles.resultsHead}>
        <Text style={styles.resultsTitle} numberOfLines={1}>{heading}</Text>
        <Text style={styles.resultsCount}>{loadingShops ? "" : `${filteredShops.length}`}</Text>
      </View>

      <View style={styles.grid}>
        {loadingShops && filteredShops.length === 0
          ? [0, 1, 2, 3].map((i) => <View key={`sk-${i}`} style={[styles.skeleton, { width: tileWidth, height: tileWidth * 0.78 + 84 }]} />)
          : filteredShops.map((shop, index) => (
              <ShopTile
                key={shop.id}
                shop={shop}
                width={tileWidth}
                rank={showRank && index < 3 ? index + 1 : 0}
                showDistance={quickFilter === "around" && shop.distanceKm >= 0}
                styles={styles}
                onPress={() => handleOpenShop(shop)}
              />
            ))}
      </View>

      {!loadingShops && filteredShops.length === 0 ? (
        <View style={styles.empty}>
          <Text style={styles.emptyTitle}>Aucune boutique ne correspond</Text>
          <Text style={styles.emptyText}>Essayez un autre mot ou retirez un filtre.</Text>
          <Pressable
            accessibilityRole="button"
            style={styles.emptyBtn}
            onPress={() => { setSearch(""); setActiveCategory(null); applyQuickFilter("all"); }}
          >
            <Text style={styles.emptyBtnText}>Réinitialiser</Text>
          </Pressable>
        </View>
      ) : null}
    </ScrollView>
  );
}

function ShopTile({
  shop,
  width,
  rank,
  showDistance,
  styles,
  onPress,
}: {
  shop: Shop;
  width: number;
  rank: number;
  showDistance: boolean;
  styles: ReturnType<typeof makeStyles>;
  onPress: () => void;
}) {
  const initials = shop.name.replace(/^@/, "").trim().split(/\s+/).slice(0, 2).map((w) => w[0] ?? "").join("").toUpperCase();
  const meta = [shop.category, shop.city].filter(Boolean).join(" · ");
  return (
    <Pressable accessibilityRole="button" accessibilityLabel={shop.name} style={[styles.tile, { width }]} onPress={onPress}>
      <View style={[styles.tileCover, { height: Math.round(width * 0.78) }]}>
        {shop.cover ? <Image source={{ uri: shop.cover }} style={StyleSheet.absoluteFillObject} /> : <View style={styles.tileCoverEmpty}><Text style={styles.tileCoverInitials}>{initials}</Text></View>}
        <LinearGradient colors={["rgba(0,0,0,0)", "rgba(0,0,0,0.5)"]} style={styles.tileShade} />
        {rank > 0 ? (
          <View style={styles.tileRank}><Text style={styles.tileRankText}>{`N°${rank}`}</Text></View>
        ) : shop.rating > 0 ? (
          <View style={styles.tileRating}>
            <Ionicons name="star" size={11} color="#FFFFFF" />
            <Text style={styles.tileRatingText}>{shop.rating.toFixed(1).replace(".", ",")}</Text>
          </View>
        ) : null}
        {shop.isPromoted ? (
          <View style={styles.tilePromo}><Text style={styles.tilePromoText}>Promo</Text></View>
        ) : shop.badge ? (
          <View style={styles.tileBadge}><Text style={styles.tileBadgeText}>{shop.badge.label}</Text></View>
        ) : null}
        {showDistance ? (
          <View style={styles.tileDistance}><Text style={styles.tileDistanceText}>{formatKm(shop.distanceKm)}</Text></View>
        ) : null}
        <View style={styles.tileLogo}>
          {shop.logoUrl ? <Image source={{ uri: shop.logoUrl }} style={StyleSheet.absoluteFillObject} /> : <Text style={styles.tileLogoText}>{initials}</Text>}
        </View>
      </View>
      <View style={styles.tileBody}>
        <Text numberOfLines={1} style={styles.tileName}>{shop.name}</Text>
        {meta ? <Text numberOfLines={1} style={styles.tileMeta}>{meta}</Text> : null}
        <Text numberOfLines={1} style={styles.tileStats}>
          {[
            `${shop.products} produit${shop.products > 1 ? "s" : ""}`,
            shop.reviews > 0 ? `${shop.reviews} avis` : "",
          ].filter(Boolean).join(" · ")}
        </Text>
      </View>
    </Pressable>
  );
}

function makeStyles(isDark: boolean, _colors: any, _viewportWidth: number) {
  const bg = isDark ? "#0E0E10" : "#FFFFFF";
  const surface = isDark ? "#1B1B1E" : "#F1F0ED";
  const border = isDark ? "#2A2A2F" : "#E5E3DE";
  const text = isDark ? "#F4F4F5" : "#141414";
  const muted = isDark ? "#A1A1AA" : "#6B6B6B";
  const accent = "#C8441A";

  return StyleSheet.create({
    root: { flex: 1, backgroundColor: bg },
    content: { paddingBottom: 32 },

    sticky: { backgroundColor: bg, width: "100%", maxWidth: 1120, alignSelf: "center", borderBottomWidth: StyleSheet.hairlineWidth, borderBottomColor: border },
    topRow: { flexDirection: "row", alignItems: "center", gap: 8, paddingHorizontal: 12, paddingTop: 8, paddingBottom: 4 },
    roundBtn: { width: 38, height: 38, borderRadius: 19, alignItems: "center", justifyContent: "center" },
    searchBox: { flex: 1, height: 38, borderRadius: 19, backgroundColor: surface, flexDirection: "row", alignItems: "center", paddingHorizontal: 12, gap: 7 },
    searchInput: { flex: 1, color: text, fontSize: 13.5, paddingVertical: 0 },
    bellBadge: { position: "absolute", top: 2, right: 1, minWidth: 16, height: 16, borderRadius: 8, paddingHorizontal: 3, backgroundColor: accent, alignItems: "center", justifyContent: "center", borderWidth: 1.5, borderColor: bg },
    bellBadgeText: { color: "#FFFFFF", fontSize: 9, fontWeight: "800" },
    tabsRow: { paddingHorizontal: 14, gap: 22 },
    tab: { paddingTop: 8, alignItems: "center" },
    tabText: { color: muted, fontSize: 13.5, fontWeight: "700", paddingBottom: 8 },
    tabTextActive: { color: text, fontWeight: "900" },
    tabUnderline: { height: 3, alignSelf: "stretch", borderRadius: 2, backgroundColor: "transparent" },
    tabUnderlineActive: { backgroundColor: accent },

    catSection: { marginTop: 10, width: "100%", maxWidth: 1120, alignSelf: "center" },
    catRow: { paddingHorizontal: 14, gap: 6 },
    catChip: { flexDirection: "row", alignItems: "center", gap: 6, height: 32, paddingHorizontal: 12, borderRadius: 16, backgroundColor: surface, borderWidth: 1, borderColor: border },
    catChipActive: { backgroundColor: text, borderColor: text },
    catLabel: { color: text, fontSize: 12.5, fontWeight: "800", maxWidth: 160 },
    catLabelActive: { color: bg },
    catCount: { color: muted, fontSize: 11, fontWeight: "800" },

    spotlightWrap: { marginTop: 16, width: "100%", maxWidth: 1120, alignSelf: "center" },
    spotlightTitle: { color: text, fontSize: 15.5, fontWeight: "900", letterSpacing: -0.2, paddingHorizontal: 16, marginBottom: 10 },
    mapCard: { marginHorizontal: 16, marginTop: 14, height: 210, borderRadius: 16, overflow: "hidden", backgroundColor: surface },
    mapHint: { position: "absolute", left: 10, right: 10, bottom: 10, flexDirection: "row", alignItems: "center", gap: 6, backgroundColor: "rgba(14,14,16,0.82)", borderRadius: 10, paddingHorizontal: 10, paddingVertical: 8 },
    mapHintText: { color: "#FFFFFF", fontSize: 12, flexShrink: 1 },

    resultsHead: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", gap: 10, paddingHorizontal: 16, marginTop: 24, marginBottom: 12, width: "100%", maxWidth: 1120, alignSelf: "center" },
    resultsTitle: { flex: 1, color: text, fontSize: 15.5, fontWeight: "900", letterSpacing: -0.2 },
    resultsCount: { color: muted, fontSize: 12.5, fontWeight: "700", backgroundColor: surface, borderRadius: 10, paddingHorizontal: 9, paddingVertical: 3, overflow: "hidden" },

    grid: { flexDirection: "row", flexWrap: "wrap", paddingHorizontal: 16, columnGap: 12, rowGap: 20, width: "100%", maxWidth: 1120, alignSelf: "center" },
    skeleton: { borderRadius: 16, backgroundColor: surface },
    tile: {},
    tileCover: { width: "100%", borderRadius: 16, backgroundColor: surface, overflow: "hidden", justifyContent: "flex-end" },
    tileCoverEmpty: { ...StyleSheet.absoluteFillObject, backgroundColor: isDark ? "#26262A" : "#E7E5E0", alignItems: "center", justifyContent: "center" },
    tileCoverInitials: { color: muted, fontSize: 28, fontWeight: "800", opacity: 0.5 },
    tileShade: { position: "absolute", left: 0, right: 0, bottom: 0, height: "45%" },
    tileRating: { position: "absolute", top: 9, left: 9, flexDirection: "row", alignItems: "center", gap: 3, backgroundColor: "rgba(14,14,16,0.72)", borderRadius: 10, paddingHorizontal: 8, height: 22 },
    tileRatingText: { color: "#FFFFFF", fontSize: 11.5, fontWeight: "800" },
    tileRank: { position: "absolute", top: 9, left: 9, backgroundColor: accent, borderRadius: 10, paddingHorizontal: 9, height: 22, justifyContent: "center" },
    tileRankText: { color: "#FFFFFF", fontSize: 11.5, fontWeight: "900", letterSpacing: 0.3 },
    tilePromo: { position: "absolute", top: 9, right: 9, backgroundColor: accent, borderRadius: 10, paddingHorizontal: 8, height: 22, justifyContent: "center" },
    tilePromoText: { color: "#FFFFFF", fontSize: 11, fontWeight: "800" },
    tileBadge: { position: "absolute", top: 9, right: 9, backgroundColor: "rgba(14,14,16,0.72)", borderRadius: 10, paddingHorizontal: 8, height: 22, justifyContent: "center" },
    tileBadgeText: { color: "#FFFFFF", fontSize: 11, fontWeight: "800", letterSpacing: 0.3 },
    tileDistance: { position: "absolute", right: 9, bottom: 9, backgroundColor: "#FFFFFF", borderRadius: 10, paddingHorizontal: 8, height: 22, justifyContent: "center" },
    tileDistanceText: { color: "#141414", fontSize: 11.5, fontWeight: "800" },
    tileLogo: { position: "absolute", left: 9, bottom: 9, width: 38, height: 38, borderRadius: 19, backgroundColor: text, borderWidth: 2.5, borderColor: "#FFFFFF", overflow: "hidden", alignItems: "center", justifyContent: "center" },
    tileLogoText: { color: bg, fontSize: 12, fontWeight: "800" },
    tileBody: { paddingTop: 9, gap: 2 },
    tileName: { color: text, fontSize: 13.5, fontWeight: "900", letterSpacing: -0.2 },
    tileMeta: { color: muted, fontSize: 12 },
    tileStats: { color: muted, fontSize: 11.5, marginTop: 1 },

    empty: { alignItems: "center", gap: 6, paddingVertical: 32, paddingHorizontal: 32 },
    emptyTitle: { color: text, fontSize: 15, fontWeight: "800" },
    emptyText: { color: muted, fontSize: 13, textAlign: "center" },
    emptyBtn: { marginTop: 8, borderRadius: 999, borderWidth: 1.5, borderColor: text, paddingHorizontal: 18, paddingVertical: 8 },
    emptyBtnText: { color: text, fontSize: 13, fontWeight: "700" },
  });
}
