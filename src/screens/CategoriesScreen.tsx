import React, { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
  ActivityIndicator,
  Image,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
  useWindowDimensions,
} from "react-native";

import { endpoints } from "../api/endpoints";
import { apiGetJson } from "../api/http";
import { dropHidden, useCatalogSync } from "../context/CatalogSyncContext";
import { useAuth } from "../auth/AuthContext";
import { resolvePublicMediaUrl } from "../config/api";
import { useCurrency } from "../context/CurrencyContext";
import { useTheme } from "../context/ThemeContext";
import type { CategoriesBrowseResponse, SmartCategory } from "../modules/home/types";
import type { Product } from "../types/Product";

type Props = {
  initialCategoryId?: number | null;
  notificationCount?: number;
  onOpenNotifications?: () => void;
  onOpenProduct?: (product: Product) => void;
  onSubmitSearch?: (query: string) => void;
};

const RAIL_WIDTH = 96;

function initialsOf(name: string) {
  const parts = name.trim().split(/\s+/).filter(Boolean);
  if (parts.length === 0) return "?";
  return (parts.length === 1 ? parts[0].slice(0, 2) : parts[0][0] + parts[1][0]).toUpperCase();
}

export default function CategoriesScreen({ initialCategoryId, notificationCount = 0, onOpenNotifications, onOpenProduct, onSubmitSearch }: Props) {
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const c = palette(isDark);
  const styles = useMemo(() => makeStyles(isDark), [isDark]);
  const { width } = useWindowDimensions();
  const { sessionId } = useAuth();
  const { formatPriceFromRaw } = useCurrency();

  const [query, setQuery] = useState("");
  const [categories, setCategories] = useState<SmartCategory[]>([]);
  const [rootLoading, setRootLoading] = useState(true);
  const [rootError, setRootError] = useState<string | null>(null);
  const [activeId, setActiveId] = useState<number | null>(initialCategoryId ?? null);
  const [activeSubId, setActiveSubId] = useState<number | null>(null);
  const [subcategories, setSubcategories] = useState<SmartCategory[]>([]);
  const { hidden: hiddenProducts, activationVersion } = useCatalogSync();
  const [rawProducts, setProducts] = useState<Product[]>([]);
  const products = useMemo(() => dropHidden(rawProducts, hiddenProducts) ?? rawProducts, [rawProducts, hiddenProducts]);
  const [detailLoading, setDetailLoading] = useState(false);
  const detailRequestRef = useRef(0);
  const contentScrollRef = useRef<ScrollView | null>(null);

  const contentWidth = Math.min(width, 1120) - RAIL_WIDTH;
  const subColumns = contentWidth >= 520 ? 5 : contentWidth >= 380 ? 4 : 3;
  const subTileWidth = Math.floor((contentWidth - 24) / subColumns);
  const productColumns = contentWidth >= 560 ? 4 : contentWidth >= 420 ? 3 : 2;
  const fallbackImages = useMemo(
    () => products.map((p) => p.images?.[0] || p.image || "").filter(Boolean),
    [products]
  );
  const productWidth = Math.floor((contentWidth - 24 - 10 * (productColumns - 1)) / productColumns);

  const loadRoot = useCallback(async () => {
    setRootLoading(true);
    setRootError(null);
    const res = await apiGetJson<CategoriesBrowseResponse>(endpoints.products.categoriesBrowse.path, {
      sessionId,
      timeoutMs: 12000,
      cacheKey: "categories.browse.root",
      cacheTtlMs: 10 * 60 * 1000,
      staleTtlMs: 24 * 60 * 60 * 1000,
      cacheMode: "cache-first",
    });
    if (res.ok && res.data.success) {
      const list = (res.data.categories ?? []).filter((cat) => cat.name.trim().length > 0);
      setCategories(list);
      setActiveId((current) => current ?? list[0]?.id ?? null);
    } else {
      setRootError("Impossible de charger les catégories. Vérifiez votre connexion.");
    }
    setRootLoading(false);
  }, [sessionId]);

  useEffect(() => { void loadRoot(); }, [loadRoot]);

  useEffect(() => {
    if (initialCategoryId) {
      setActiveId(initialCategoryId);
      setActiveSubId(null);
    }
  }, [initialCategoryId]);

  useEffect(() => {
    if (!activeId) return;
    const requestId = ++detailRequestRef.current;
    setDetailLoading(true);
    const params = new URLSearchParams({ tcat_id: String(activeId) });
    if (activeSubId) params.set("mcat_id", String(activeSubId));
    void apiGetJson<CategoriesBrowseResponse>(`${endpoints.products.categoriesBrowse.path}?${params.toString()}`, {
      sessionId,
      timeoutMs: 15000,
      cacheKey: `categories.browse.${params.toString()}`,
      cacheTtlMs: 5 * 60 * 1000,
      staleTtlMs: 24 * 60 * 60 * 1000,
      cacheMode: "network-first",
    }).then((res) => {
      if (requestId !== detailRequestRef.current) return;
      if (res.ok && res.data.success) {
        if (!activeSubId) setSubcategories(res.data.subcategories ?? []);
        setProducts(res.data.products ?? []);
      } else {
        setProducts([]);
      }
      setDetailLoading(false);
    });
  }, [activeId, activeSubId, sessionId, activationVersion]);

  const activeCategory = categories.find((cat) => cat.id === activeId) ?? null;

  const selectCategory = (id: number) => {
    if (id === activeId) return;
    setActiveId(id);
    setActiveSubId(null);
    setSubcategories([]);
    setProducts([]);
    contentScrollRef.current?.scrollTo({ y: 0, animated: false });
  };

  const submitSearch = () => {
    const value = query.trim();
    if (value.length >= 2) onSubmitSearch?.(value);
  };

  return (
    <View style={styles.page}>
      <View style={styles.topBar}>
        <View style={styles.searchField}>
          <Ionicons name="search-outline" size={16} color={c.muted} />
          <TextInput
            value={query}
            onChangeText={setQuery}
            placeholder="Rechercher un produit"
            placeholderTextColor={c.faint}
            style={styles.searchInput}
            returnKeyType="search"
            onSubmitEditing={submitSearch}
            autoCorrect={false}
          />
          {query ? (
            <Pressable accessibilityRole="button" accessibilityLabel="Effacer" hitSlop={8} onPress={() => setQuery("")}>
              <Ionicons name="close-circle" size={16} color={c.muted} />
            </Pressable>
          ) : null}
        </View>
        <Pressable accessibilityRole="button" accessibilityLabel="Notifications" hitSlop={6} style={styles.bellBtn} onPress={onOpenNotifications}>
          <Ionicons name="notifications-outline" size={21} color={c.text} />
          {notificationCount > 0 ? (
            <View style={styles.cartBadge}><Text style={styles.cartBadgeText}>{notificationCount > 9 ? "9+" : notificationCount}</Text></View>
          ) : null}
        </Pressable>
      </View>
      {rootLoading && categories.length === 0 ? (
        <View style={styles.center}><ActivityIndicator color={c.text} /></View>
      ) : rootError && categories.length === 0 ? (
        <View style={styles.center}>
          <Ionicons name="cloud-offline-outline" size={26} color={c.muted} />
          <Text style={styles.emptyText}>{rootError}</Text>
          <Pressable accessibilityRole="button" style={styles.retryBtn} onPress={() => void loadRoot()}>
            <Text style={styles.retryText}>Réessayer</Text>
          </Pressable>
        </View>
      ) : (
        <View style={styles.split}>
          <ScrollView style={styles.rail} showsVerticalScrollIndicator={false}>
            {categories.map((cat) => {
              const active = cat.id === activeId;
              return (
                <Pressable
                  key={cat.id}
                  accessibilityRole="tab"
                  accessibilityState={{ selected: active }}
                  style={[styles.railItem, active ? styles.railItemActive : null]}
                  onPress={() => selectCategory(cat.id)}
                >
                  {active ? <View style={styles.railMarker} /> : null}
                  <View style={[styles.railPhoto, active ? styles.railPhotoActive : null]}>
                    {cat.imageUrl
                      ? <Image source={{ uri: resolvePublicMediaUrl(cat.imageUrl) }} style={styles.fill} resizeMode="cover" />
                      : <Text style={styles.railInitials}>{initialsOf(cat.name)}</Text>}
                  </View>
                  <Text numberOfLines={2} style={[styles.railText, active ? styles.railTextActive : null]}>{cat.name}</Text>
                </Pressable>
              );
            })}
          </ScrollView>

          <ScrollView ref={contentScrollRef} style={styles.content} contentContainerStyle={styles.contentInner} showsVerticalScrollIndicator={false}>
            {activeCategory ? (
              <View style={styles.categoryHead}>
                <View style={styles.categoryBanner}>
                  {activeCategory.imageUrl ? (
                    <Image source={{ uri: resolvePublicMediaUrl(activeCategory.imageUrl) }} style={StyleSheet.absoluteFillObject} resizeMode="cover" />
                  ) : null}
                  <View style={styles.categoryBannerShade} />
                  <View>
                    <Text style={styles.categoryBannerTitle} numberOfLines={2}>{activeCategory.name}</Text>
                    <Text style={styles.categoryBannerMeta}>
                      {`${activeCategory.products} produit${activeCategory.products > 1 ? "s" : ""}`}
                    </Text>
                  </View>
                </View>
              </View>
            ) : null}

            {subcategories.length > 0 ? (
              <View style={styles.block}>
                <Text style={styles.blockTitle}>Explorer</Text>
                <View style={styles.subGrid}>
                  <Pressable
                    accessibilityRole="button"
                    style={[styles.subTile, { width: subTileWidth }]}
                    onPress={() => setActiveSubId(null)}
                  >
                    <View style={[styles.subImage, activeSubId === null ? styles.subImageActive : null]}>
                      {activeCategory?.imageUrl || fallbackImages[0]
                        ? <Image source={{ uri: resolvePublicMediaUrl(activeCategory?.imageUrl || fallbackImages[0]) }} style={styles.fill} resizeMode="cover" />
                        : <Text style={styles.subInitials}>{initialsOf(activeCategory?.name ?? "")}</Text>}
                    </View>
                    <Text numberOfLines={2} style={[styles.subLabel, activeSubId === null ? styles.subLabelActive : null]}>Tout</Text>
                  </Pressable>
                  {subcategories.map((sub, subIndex) => {
                    const active = sub.id === activeSubId;
                    const photo = sub.imageUrl || (fallbackImages.length > 0 ? fallbackImages[(subIndex + 1) % fallbackImages.length] : "");
                    return (
                      <Pressable
                        key={sub.id}
                        accessibilityRole="button"
                        style={[styles.subTile, { width: subTileWidth }]}
                        onPress={() => setActiveSubId(active ? null : sub.id)}
                      >
                        <View style={[styles.subImage, active ? styles.subImageActive : null]}>
                          {photo
                            ? <Image source={{ uri: resolvePublicMediaUrl(photo) }} style={styles.fill} resizeMode="cover" />
                            : <Text style={styles.subInitials}>{initialsOf(sub.name)}</Text>}
                        </View>
                        <Text numberOfLines={2} style={[styles.subLabel, active ? styles.subLabelActive : null]}>{sub.name}</Text>
                      </Pressable>
                    );
                  })}
                </View>
              </View>
            ) : null}

            <View style={styles.block}>
              <View style={styles.blockHead}>
                <Text style={styles.blockTitle}>
                  {activeSubId ? subcategories.find((sub) => sub.id === activeSubId)?.name ?? "Produits" : "Les plus populaires"}
                </Text>
                {detailLoading ? <ActivityIndicator size="small" color={c.muted} /> : null}
              </View>

              {!detailLoading && products.length === 0 ? (
                <View style={styles.emptyBox}>
                  <Ionicons name="cube-outline" size={22} color={c.muted} />
                  <Text style={styles.emptyText}>Aucun produit disponible dans cette catégorie pour le moment.</Text>
                </View>
              ) : null}

              <View style={styles.productGrid}>
                {products.map((product) => {
                  const image = product.images?.[0] || product.image || "";
                  const discount = Number(product.discountPercent ?? 0);
                  return (
                    <Pressable
                      key={product.id}
                      accessibilityRole="button"
                      style={[styles.productCard, { width: productWidth }]}
                      onPress={() => onOpenProduct?.(product)}
                    >
                      <View style={[styles.productMedia, { height: productWidth }]}>
                        {image
                          ? <Image source={{ uri: resolvePublicMediaUrl(image) }} style={styles.fill} resizeMode="cover" />
                          : <Ionicons name="image-outline" size={22} color={c.faint} />}
                        {discount > 0 ? (
                          <View style={styles.discountPill}><Text style={styles.discountText}>{`-${Math.round(discount)} %`}</Text></View>
                        ) : null}
                      </View>
                      <Text numberOfLines={1} style={styles.productTitle}>{product.title}</Text>
                      <Text numberOfLines={1} style={styles.productPrice}>{formatPriceFromRaw(product.price)}</Text>
                      {Number(product.stock ?? 0) > 0 ? (
                        <Text numberOfLines={1} style={styles.productLine}>
                          {Number(product.stock) <= 5 ? `Plus que ${product.stock} en stock` : `Stock : ${product.stock} disponibles`}
                        </Text>
                      ) : null}
                      <Text numberOfLines={1} style={styles.productShop}>
                        {[product.boutiqueName || "Nourú", product.shopCity].filter(Boolean).join(" · ")}
                      </Text>
                      {product.deliveryAvailable ? (
                        <View style={styles.deliveryRow}>
                          <Ionicons name="checkmark-circle" size={12} color="#15803D" />
                          <Text numberOfLines={1} style={styles.deliveryText}>Livraison dans votre zone</Text>
                        </View>
                      ) : null}
                    </Pressable>
                  );
                })}
              </View>
            </View>
          </ScrollView>
        </View>
      )}
    </View>
  );
}

function palette(isDark: boolean) {
  return {
    bg: isDark ? "#0E0E10" : "#FFFFFF",
    rail: isDark ? "#151517" : "#F6F5F2",
    surface: isDark ? "#1B1B1E" : "#F1F0ED",
    border: isDark ? "#2A2A2F" : "#E5E3DE",
    text: isDark ? "#F4F4F5" : "#141414",
    muted: isDark ? "#A1A1AA" : "#6B6B6B",
    faint: isDark ? "#71717A" : "#9C9C9C",
    accent: "#C8441A",
  };
}

function makeStyles(isDark: boolean) {
  const c = palette(isDark);
  return StyleSheet.create({
    page: { flex: 1, backgroundColor: c.bg },
    topBar: { flexDirection: "row", alignItems: "center", gap: 8, paddingHorizontal: 12, paddingTop: 8, paddingBottom: 8, borderBottomWidth: StyleSheet.hairlineWidth, borderBottomColor: c.border },
    screenTitle: { color: c.text, fontSize: 22, fontWeight: "800", letterSpacing: -0.4 },
    searchRow: { flexDirection: "row", alignItems: "center", gap: 10 },
    searchField: { flex: 1, height: 38, borderRadius: 19, backgroundColor: c.surface, flexDirection: "row", alignItems: "center", paddingHorizontal: 12, gap: 8 },
    searchInput: { flex: 1, color: c.text, fontSize: 14, paddingVertical: 0, ...(Platform.OS === "web" ? ({ outlineStyle: "none" } as object) : null) },
    bellBtn: { width: 38, height: 38, borderRadius: 19, alignItems: "center", justifyContent: "center" },
    cartBadge: { position: "absolute", top: 2, right: 1, minWidth: 16, height: 16, borderRadius: 8, paddingHorizontal: 3, backgroundColor: c.accent, alignItems: "center", justifyContent: "center" },
    cartBadgeText: { color: "#FFFFFF", fontSize: 9, fontWeight: "800" },

    center: { flex: 1, alignItems: "center", justifyContent: "center", gap: 10, padding: 32 },
    retryBtn: { borderRadius: 999, borderWidth: 1.5, borderColor: c.text, paddingHorizontal: 18, paddingVertical: 8 },
    retryText: { color: c.text, fontWeight: "700", fontSize: 13 },

    split: { flex: 1, flexDirection: "row", width: "100%", maxWidth: 1120, alignSelf: "center" },
    rail: { width: RAIL_WIDTH, flexGrow: 0, backgroundColor: c.rail },
    railItem: { paddingHorizontal: 8, paddingVertical: 12, alignItems: "center", gap: 6 },
    railItemActive: { backgroundColor: c.bg },
    railMarker: { position: "absolute", left: 0, top: 16, bottom: 16, width: 3, borderRadius: 2, backgroundColor: c.accent },
    railPhoto: { width: 44, height: 44, borderRadius: 22, backgroundColor: c.surface, overflow: "hidden", alignItems: "center", justifyContent: "center", borderWidth: 2, borderColor: "transparent" },
    railPhotoActive: { borderColor: c.text },
    railInitials: { color: c.text, fontSize: 12, fontWeight: "800" },
    railText: { color: c.muted, fontSize: 11.5, lineHeight: 14, textAlign: "center" },
    railTextActive: { color: c.text, fontWeight: "800" },

    content: { flex: 1 },
    contentInner: { padding: 12, paddingBottom: 40 },
    categoryHead: { marginBottom: 6 },
    categoryBanner: { height: 110, borderRadius: 14, backgroundColor: "#19191B", overflow: "hidden", justifyContent: "flex-end", padding: 14 },
    categoryBannerShade: { ...StyleSheet.absoluteFillObject, backgroundColor: "rgba(0,0,0,0.42)" },
    categoryBannerTitle: { color: "#FFFFFF", fontSize: 18, fontWeight: "800", letterSpacing: -0.2 },
    categoryBannerMeta: { color: "rgba(255,255,255,0.8)", fontSize: 12, marginTop: 2 },

    block: { marginTop: 18 },
    blockHead: { flexDirection: "row", alignItems: "flex-start", justifyContent: "space-between" },
    blockTitle: { color: c.text, fontSize: 15.5, fontWeight: "800", marginBottom: 12 },
    subGrid: { flexDirection: "row", flexWrap: "wrap", rowGap: 14 },
    subTile: { alignItems: "center", gap: 6, paddingHorizontal: 3 },
    subImage: { width: 62, height: 62, borderRadius: 31, backgroundColor: c.surface, alignItems: "center", justifyContent: "center", overflow: "hidden", borderWidth: 2, borderColor: "transparent" },
    subImageActive: { borderColor: c.text },
    subInitials: { color: c.text, fontSize: 15, fontWeight: "800" },
    subLabel: { color: c.text, fontSize: 11.5, lineHeight: 14, textAlign: "center" },
    subLabelActive: { fontWeight: "800" },
    fill: { width: "100%", height: "100%" },

    productGrid: { flexDirection: "row", flexWrap: "wrap", columnGap: 10, rowGap: 16 },
    productCard: { gap: 4 },
    productMedia: { width: "100%", borderRadius: 12, backgroundColor: c.surface, overflow: "hidden", alignItems: "center", justifyContent: "center", marginBottom: 4 },
    discountPill: { position: "absolute", top: 7, left: 7, backgroundColor: c.accent, borderRadius: 6, paddingHorizontal: 6, paddingVertical: 2 },
    discountText: { color: "#FFFFFF", fontSize: 10.5, fontWeight: "800" },
    productTitle: { color: c.text, fontSize: 13 },
    productPrice: { color: c.text, fontSize: 16, fontWeight: "800", letterSpacing: -0.3 },
    productLine: { color: c.text, fontSize: 12 },
    productShop: { color: c.muted, fontSize: 11.5 },
    deliveryRow: { flexDirection: "row", alignItems: "center", gap: 4 },
    deliveryText: { color: "#15803D", fontSize: 11.5, fontWeight: "600", flexShrink: 1 },

    emptyBox: { alignItems: "center", gap: 8, paddingVertical: 24 },
    emptyText: { color: c.muted, fontSize: 12.5, textAlign: "center", lineHeight: 18 },
  });
}
