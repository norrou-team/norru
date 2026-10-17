import React, { useCallback, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { Image, Pressable, ScrollView, StyleSheet, Text, View } from "react-native";
import { useTheme } from "../../context/ThemeContext";
import { ProductThumb } from "../common/ProductThumb";

import { endpoints } from "../../api/endpoints";
import { apiPostJson } from "../../api/http";
import { useAuth } from "../../auth/AuthContext";
import { resolvePublicMediaUrl } from "../../config/api";
import type { SmartHomeResponse, SmartShop } from "../../modules/home/types";
import type { BoutiqueRef } from "../../screens/BoutiqueScreen";
import type { Product } from "../../types/Product";

export type ShopSpotlight = {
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

const TONES = ["#8A6A2F", "#1E6B63", "#33476B", "#6E2F3E", "#2F5A3A", "#4A4A52"];

export function feedProducts(feed: SmartHomeResponse | null | undefined): Product[] {
  const sections = feed?.sections;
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
    feed?.products,
  ].forEach((list) => (list ?? []).forEach((product) => {
    const id = String(product.id);
    if (seen.has(id)) return;
    seen.add(id);
    out.push(product);
  }));
  return out;
}

export function buildShopSpotlights(feed: SmartHomeResponse | null | undefined, limit = 8): ShopSpotlight[] {
  const products = feedProducts(feed);
  const shops = feed?.sections?.recommended_shops ?? feed?.suppliers ?? [];
  const byShop = new Map<string, Product[]>();
  products.forEach((product) => {
    const key = (product.boutiqueName || "").trim().toLowerCase();
    if (!key || !(product.images?.[0] || product.image)) return;
    const list = byShop.get(key) ?? [];
    list.push(product);
    byShop.set(key, list);
  });
  const banners = feed?.banners ?? [];
  const used = new Set<string>();
  const result: ShopSpotlight[] = [];

  const add = (name: string, items: Product[], shop?: SmartShop) => {
    const key = name.trim().toLowerCase();
    if (!key || used.has(key) || items.length === 0) return;
    used.add(key);
    const banner = banners.find((b) => (b.boutiqueName || "").trim().toLowerCase() === key);
    const first = items[0];
    const city = shop?.city || first.shopCity || "";
    const count = shop?.products || items.length;
    result.push({
      key,
      name: shop?.name || first.boutiqueName || name,
      headline: banner?.title || shop?.recommendationReason || first.category || "Sélection de la boutique",
      meta: [city, `${count} produit${count > 1 ? "s" : ""}`, shop && shop.rating > 0 ? `${shop.rating.toFixed(1)} ★` : ""]
        .filter(Boolean)
        .join(" · "),
      shop,
      boutiqueId: shop ? String(shop.id) : first.boutiqueId != null ? String(first.boutiqueId) : "",
      category: first.category || "",
      city,
      productCount: count,
      products: items.slice(0, 3),
      tone: TONES[result.length % TONES.length],
    });
  };

  shops.forEach((shop) => add(shop.name, byShop.get(shop.name.trim().toLowerCase()) ?? [], shop));
  [...byShop.entries()]
    .sort((a, b) => b[1].length - a[1].length)
    .forEach(([, items]) => add(items[0].boutiqueName || "", items));
  return result.slice(0, limit);
}

export function spotlightToBoutiqueRef(spot: ShopSpotlight): BoutiqueRef | null {
  if (spot.shop) {
    return {
      id: String(spot.shop.id),
      name: spot.shop.name,
      rating: Number(spot.shop.rating ?? 0),
      category: spot.shop.recommendationReason ?? spot.category,
      city: spot.shop.city ?? spot.city,
      products: Number(spot.shop.products ?? spot.productCount),
      coverImage: spot.shop.logoUrl ? resolvePublicMediaUrl(spot.shop.logoUrl) : undefined,
    };
  }
  if (!spot.boutiqueId) return null;
  return { id: spot.boutiqueId, name: spot.name, rating: 0, category: spot.category, city: spot.city, products: spot.productCount };
}

type Props = {
  spotlights: ShopSpotlight[];
  cardWidth: number;
  onOpenBoutique?: (boutique: BoutiqueRef) => void;
  onOpenProduct?: (product: Product) => void;
};

export default function ShopSpotlightCarousel({ spotlights, cardWidth, onOpenBoutique, onOpenProduct }: Props) {
  const { user, sessionId } = useAuth();
  const [index, setIndex] = useState(0);
  const [followed, setFollowed] = useState<Record<string, boolean>>({});
  const [busy, setBusy] = useState<string | null>(null);
  const thumb = Math.floor((cardWidth - 24 - 12) / 3);
  const { mode } = useTheme();
  const t = mode === "dark"
    ? { card: "#161616", border: "rgba(255,255,255,0.09)", text: "#FAFAFA", muted: "#A3A3A3", thumb: "#222222" }
    : { card: "#FFFFFF", border: "#E7E5E0", text: "#141414", muted: "#6B6B6B", thumb: "#F1F0ED" };

  const isFollowed = (shop: SmartShop) => followed[String(shop.id)] ?? Boolean(shop.following);

  const toggleFollow = useCallback(async (spot: ShopSpotlight) => {
    const shop = spot.shop;
    if (!shop) return;
    const ref = spotlightToBoutiqueRef(spot);
    if (!user || !sessionId) {
      if (ref) onOpenBoutique?.(ref);
      return;
    }
    if (busy) return;
    const id = String(shop.id);
    const previous = followed[id] ?? Boolean(shop.following);
    setFollowed((current) => ({ ...current, [id]: !previous }));
    setBusy(id);
    try {
      const res = await apiPostJson<{ success: boolean; is_following?: boolean }>(
        endpoints.social.followBoutique.path,
        { boutique_id: Number(shop.id) },
        { sessionId, timeoutMs: 8000 }
      );
      if (!res.ok || !res.data?.success) setFollowed((current) => ({ ...current, [id]: previous }));
      else if (typeof res.data.is_following === "boolean") setFollowed((current) => ({ ...current, [id]: res.data.is_following as boolean }));
    } finally {
      setBusy(null);
    }
  }, [busy, followed, onOpenBoutique, sessionId, user]);

  if (spotlights.length === 0) return null;

  return (
    <View>
      <ScrollView
        horizontal
        showsHorizontalScrollIndicator={false}
        snapToInterval={cardWidth + 12}
        decelerationRate="fast"
        contentContainerStyle={styles.row}
        onMomentumScrollEnd={(e) => setIndex(Math.round(e.nativeEvent.contentOffset.x / (cardWidth + 12)))}
      >
        {spotlights.map((spot) => {
          const shopFollowed = spot.shop ? isFollowed(spot.shop) : false;
          return (
            <Pressable
              key={spot.key}
              accessibilityRole="button"
              accessibilityLabel={spot.name}
              style={[styles.card, { width: cardWidth, backgroundColor: t.card, borderColor: t.border }]}
              onPress={() => {
                const ref = spotlightToBoutiqueRef(spot);
                if (ref) onOpenBoutique?.(ref);
              }}
            >
              <View style={styles.head}>
                <View style={{ flex: 1, minWidth: 0 }}>
                  <Text style={[styles.name, { color: t.text }]} numberOfLines={1}>{spot.name}</Text>
                  <Text style={[styles.headline, { color: t.muted }]} numberOfLines={1}>{spot.headline}</Text>
                  {spot.meta ? (
                    <View style={styles.metaRow}>
                      <Ionicons name="storefront-outline" size={11} color={t.muted} />
                      <Text style={[styles.meta, { color: t.muted }]} numberOfLines={1}>{spot.meta}</Text>
                    </View>
                  ) : null}
                </View>
                {spot.shop ? (
                  <Pressable
                    accessibilityRole="button"
                    accessibilityLabel={shopFollowed ? `Ne plus suivre ${spot.name}` : `Suivre ${spot.name}`}
                    style={[styles.follow, shopFollowed ? [styles.followOn, { borderColor: t.border }] : null]}
                    disabled={busy === String(spot.shop.id)}
                    onPress={(e) => { e.stopPropagation?.(); void toggleFollow(spot); }}
                  >
                    <Text style={[styles.followText, shopFollowed ? { color: t.text } : null]}>{shopFollowed ? "Suivi" : "Suivre"}</Text>
                  </Pressable>
                ) : (
                  <Ionicons name="chevron-forward" size={18} color={t.muted} />
                )}
              </View>
              <View style={styles.thumbs}>
                {[0, 1, 2].map((slot) => {
                  const product = spot.products[slot];
                  if (!product) {
                    return (
                      <View key={`empty-${slot}`} style={[styles.thumb, styles.thumbEmpty, { width: thumb, height: thumb, backgroundColor: t.thumb }]}>
                        <Text style={[styles.thumbEmptyText, { color: t.muted }]}>Voir la boutique</Text>
                      </View>
                    );
                  }
                  return (
                    <Pressable
                      key={product.id}
                      accessibilityRole="button"
                      accessibilityLabel={product.title}
                      style={[styles.thumb, { width: thumb, height: thumb, backgroundColor: t.thumb }]}
                      onPress={(e) => { e.stopPropagation?.(); onOpenProduct?.(product); }}
                    >
                      <ProductThumb uri={resolvePublicMediaUrl(product.images?.[0] || product.image)} style={styles.fill} />
                    </Pressable>
                  );
                })}
              </View>
            </Pressable>
          );
        })}
      </ScrollView>
      {spotlights.length > 1 ? (
        <View style={styles.dots}>
          {spotlights.map((spot, i) => (
            <View key={spot.key} style={[styles.dot, i === index ? styles.dotActive : null]} />
          ))}
        </View>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  row: { paddingHorizontal: 16, gap: 12 },
  card: { borderRadius: 14, padding: 12, gap: 10, overflow: "hidden", borderWidth: 1 },
  head: { flexDirection: "row", alignItems: "flex-start", gap: 10, minHeight: 54 },
  name: { fontSize: 15, fontWeight: "900", letterSpacing: -0.2 },
  headline: { fontSize: 12, marginTop: 1 },
  metaRow: { flexDirection: "row", alignItems: "center", gap: 4, marginTop: 4 },
  meta: { fontSize: 11.5, flexShrink: 1 },
  follow: { height: 30, paddingHorizontal: 14, borderRadius: 15, backgroundColor: "#C8441A", alignItems: "center", justifyContent: "center" },
  followOn: { backgroundColor: "transparent", borderWidth: 1 },
  followText: { color: "#FFFFFF", fontSize: 12, fontWeight: "800" },
  followTextOn: { color: "#FFFFFF" },
  thumbs: { flexDirection: "row", gap: 6 },
  thumb: { borderRadius: 10, backgroundColor: "#FFFFFF", overflow: "hidden" },
  thumbEmpty: { alignItems: "center", justifyContent: "center", backgroundColor: "rgba(255,255,255,0.14)", padding: 6 },
  thumbEmptyText: { color: "#FFFFFF", fontSize: 11, fontWeight: "700", textAlign: "center" },
  fill: { width: "100%", height: "100%" },
  dots: { flexDirection: "row", justifyContent: "center", gap: 5, marginTop: 10 },
  dot: { width: 6, height: 6, borderRadius: 3, backgroundColor: "rgba(128,128,128,0.35)" },
  dotActive: { width: 16, backgroundColor: "#C8441A" },
});
