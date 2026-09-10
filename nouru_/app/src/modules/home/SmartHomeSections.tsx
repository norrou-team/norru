import React, { useMemo } from "react";
import { Dimensions, Image, ImageBackground, Linking, Pressable, ScrollView, StyleSheet, Text, View } from "react-native";
import { Ionicons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";

import type { Product } from "../../types/Product";
import type { SmartHomeResponse, SmartLive, SmartShop } from "./types";

type Props = {
  feed: SmartHomeResponse | null;
  loading?: boolean;
  onOpenProduct?: (product: Product) => void;
  onOpenBoutique?: (shop: SmartShop) => void;
  onOpenLive?: (live?: SmartLive) => void;
  onSelectCategory?: (category: string) => void;
};

const SECTION_META: Array<{
  key: keyof NonNullable<SmartHomeResponse["sections"]>;
  title: string;
  subtitle: string;
  icon: React.ComponentProps<typeof Ionicons>["name"];
}> = [
  { key: "continue_shopping", title: "Continuer vos achats", subtitle: "Reprenez là où vous vous êtes arrêté", icon: "bag-handle-outline" },
  { key: "recommended", title: "Recommandé pour vous", subtitle: "Une sélection ajustée à vos intérêts", icon: "sparkles-outline" },
  { key: "flash_offers", title: "Offres Flash", subtitle: "Promotions actives en quantité limitée", icon: "flash-outline" },
  { key: "trending", title: "Produits tendance", subtitle: "Ce qui progresse maintenant sur NOURU", icon: "trending-up-outline" },
  { key: "popular", title: "Produits populaires", subtitle: "Les produits qui convertissent le mieux", icon: "flame-outline" },
  { key: "ambassador", title: "Partager et gagner", subtitle: "Produits éligibles au programme ambassadeur", icon: "people-outline" },
  { key: "new_arrivals", title: "Nouveautés", subtitle: "Les dernières publications des boutiques", icon: "newspaper-outline" },
  { key: "nearby", title: "Produits proches de vous", subtitle: "Priorité aux boutiques de votre zone", icon: "location-outline" },
  { key: "recently_viewed", title: "Récemment consultés", subtitle: "Retrouvez rapidement vos dernières découvertes", icon: "time-outline" },
];

const BANNER_WIDTH = Math.max(280, Dimensions.get("window").width - 32);

function ProductRail({ products, onOpen }: { products: Product[]; onOpen?: (product: Product) => void }) {
  return (
    <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.rail}>
      {products.map((product) => (
        <Pressable key={product.id} style={styles.productCard} onPress={() => onOpen?.(product)}>
          <View style={styles.productImageShell}>
            {product.images?.[0] || product.image ? (
              <Image source={{ uri: product.images?.[0] || product.image }} style={styles.productImage} resizeMode="cover" />
            ) : (
              <Ionicons name="image-outline" size={26} color="#64748B" />
            )}
            {product.discountPercent && product.discountPercent > 0 ? (
              <View style={styles.discountBadge}><Text style={styles.discountText}>-{Math.round(product.discountPercent)}%</Text></View>
            ) : null}
          </View>
          <Text style={styles.shopName} numberOfLines={1}>{product.boutiqueName || "Boutique NOURU"}</Text>
          <Text style={styles.productName} numberOfLines={2}>{product.title}</Text>
          <View style={styles.priceRow}>
            <Text style={styles.price} numberOfLines={1}>{product.price}</Text>
            <Ionicons name="chevron-forward" size={15} color="#A78BFA" />
          </View>
          {product.recommendationReason ? <Text style={styles.reason} numberOfLines={1}>{product.recommendationReason}</Text> : null}
        </Pressable>
      ))}
    </ScrollView>
  );
}

function LiveRail({ lives, onOpen }: { lives: SmartLive[]; onOpen?: (live?: SmartLive) => void }) {
  return (
    <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.rail}>
      {lives.map((live) => (
        <Pressable key={live.id} style={styles.liveCard} onPress={() => onOpen?.(live)}>
          <LinearGradient colors={live.status === "live" ? ["#7F1D1D", "#3B0764"] : ["#172554", "#312E81"]} style={StyleSheet.absoluteFill} />
          <View style={styles.liveTopRow}>
            <View style={styles.liveBadge}><View style={styles.liveDot} /><Text style={styles.liveBadgeText}>{live.status === "live" ? "EN DIRECT" : "PROGRAMMÉ"}</Text></View>
            <Text style={styles.liveViewers}>{live.viewers} spect.</Text>
          </View>
          <View>
            <Text style={styles.liveTitle} numberOfLines={2}>{live.title}</Text>
            <Text style={styles.liveShop} numberOfLines={1}>{live.boutiqueName}</Text>
            <Text style={styles.liveProducts}>{live.products} produit{live.products > 1 ? "s" : ""}</Text>
          </View>
        </Pressable>
      ))}
    </ScrollView>
  );
}

function ShopRail({ shops, onOpen }: { shops: SmartShop[]; onOpen?: (shop: SmartShop) => void }) {
  return (
    <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.rail}>
      {shops.map((shop) => (
        <Pressable key={shop.id} style={styles.shopCard} onPress={() => onOpen?.(shop)}>
          <View style={styles.shopLogo}>
            {shop.logoUrl ? <Image source={{ uri: shop.logoUrl }} style={styles.shopLogoImage} /> : <Text style={styles.shopInitial}>{shop.name.slice(0, 1).toUpperCase()}</Text>}
          </View>
          <View style={styles.shopCopy}>
            <Text style={styles.shopTitle} numberOfLines={1}>{shop.name}</Text>
            <Text style={styles.shopMeta} numberOfLines={1}>{shop.city || "Boutique en ligne"}</Text>
            <Text style={styles.shopRating}>★ {shop.rating.toFixed(1)} · {shop.products} produits</Text>
          </View>
        </Pressable>
      ))}
    </ScrollView>
  );
}

function ProductRailSkeleton() {
  return (
    <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.rail}>
      {[0, 1, 2].map((index) => (
        <View key={`product-skeleton-${index}`} style={styles.productCard}>
          <View style={styles.productSkeletonImage} />
          <View style={styles.productSkeletonLineShort} />
          <View style={styles.productSkeletonLineTall} />
          <View style={styles.productSkeletonRow}>
            <View style={styles.productSkeletonPrice} />
            <View style={styles.productSkeletonChevron} />
          </View>
        </View>
      ))}
    </ScrollView>
  );
}

export default function SmartHomeSections({ feed, loading, onOpenProduct, onOpenBoutique, onOpenLive, onSelectCategory }: Props) {
  const banners = feed?.banners ?? [];
  const sections = feed?.sections ?? {};
  const visibleProductSections = useMemo(
    () => SECTION_META.filter((meta) => Array.isArray(sections[meta.key]) && (sections[meta.key] as unknown[]).length > 0),
    [sections]
  );
  const beforeLive = visibleProductSections.slice(0, 4);
  const afterShops = visibleProductSections.slice(4);

  return (
    <View style={styles.root}>
      {banners.length > 0 ? (
        <ScrollView horizontal pagingEnabled showsHorizontalScrollIndicator={false} contentContainerStyle={styles.heroRail}>
          {banners.map((banner) => (
            <Pressable key={banner.id} style={styles.hero} onPress={() => banner.buttonUrl ? void Linking.openURL(banner.buttonUrl) : undefined}>
              <ImageBackground source={banner.imageUrl ? { uri: banner.imageUrl } : undefined} style={styles.heroImage} resizeMode="cover">
                <LinearGradient colors={["rgba(5,8,18,0.12)", "rgba(5,8,18,0.92)"]} style={StyleSheet.absoluteFill} />
                <View style={styles.heroContent}>
                  <Text style={styles.heroEyebrow}>{banner.boutiqueName || "NOURU SÉLECTION"}</Text>
                  <Text style={styles.heroTitle} numberOfLines={2}>{banner.title || "Découvrez les nouveautés"}</Text>
                  {banner.subtitle ? <Text style={styles.heroSubtitle} numberOfLines={2}>{banner.subtitle}</Text> : null}
                  {banner.buttonText ? <View style={styles.heroButton}><Text style={styles.heroButtonText}>{banner.buttonText}</Text><Ionicons name="arrow-forward" size={15} color="#FFFFFF" /></View> : null}
                </View>
              </ImageBackground>
            </Pressable>
          ))}
        </ScrollView>
      ) : (
        <LinearGradient colors={["#12263A", "#31185B", "#111827"]} style={styles.heroFallback}>
          <Text style={styles.heroEyebrow}>NOURU INTELLIGENCE</Text>
          <Text style={styles.heroTitle}>Le meilleur de vos boutiques, au bon moment.</Text>
          <Text style={styles.heroSubtitle}>Des produits pertinents selon vos intérêts, votre ville et les tendances réelles.</Text>
        </LinearGradient>
      )}

      {(feed?.categories?.length ?? 0) > 0 ? (
        <View style={styles.section}>
          <SectionHeader icon="grid-outline" title="Catégories principales" subtitle="Explorez les univers les plus actifs" />
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.categoryRail}>
            {feed!.categories!.map((category) => (
              <Pressable key={category.id} style={styles.categoryChip} onPress={() => onSelectCategory?.(category.name)}>
                <View style={styles.categoryIcon}><Ionicons name="apps-outline" size={17} color="#C4B5FD" /></View>
                <Text style={styles.categoryName} numberOfLines={1}>{category.name}</Text>
                <Text style={styles.categoryCount}>{category.products}</Text>
              </Pressable>
            ))}
          </ScrollView>
        </View>
      ) : null}

      {loading && !feed ? (
        <View style={styles.loadingCard}><Ionicons name="sparkles-outline" size={22} color="#A78BFA" /><Text style={styles.loadingText}>Préparation de votre sélection...</Text></View>
      ) : null}

      {loading && !feed ? (
        <>
          {SECTION_META.slice(0, 3).map((meta) => (
            <View key={`loading-${meta.key}`} style={styles.section}>
              <SectionHeader icon={meta.icon} title={meta.title} subtitle={meta.subtitle} />
              <ProductRailSkeleton />
            </View>
          ))}
        </>
      ) : null}

      {beforeLive.map((meta) => (
        <View key={meta.key} style={styles.section}>
          <SectionHeader icon={meta.icon} title={meta.title} subtitle={meta.subtitle} />
          <ProductRail products={(sections[meta.key] as Product[]) ?? []} onOpen={onOpenProduct} />
        </View>
      ))}

      {(sections.live_commerce?.length ?? 0) > 0 ? (
        <View style={styles.section}>
          <SectionHeader icon="radio-outline" title="Live Commerce" subtitle="Lives en cours et prochaines émissions" />
          <LiveRail lives={sections.live_commerce!} onOpen={onOpenLive} />
        </View>
      ) : null}

      {(sections.recommended_shops?.length ?? 0) > 0 ? (
        <View style={styles.section}>
          <SectionHeader icon="storefront-outline" title="Boutiques recommandées" subtitle="Sélectionnées selon activité, réputation et proximité" />
          <ShopRail shops={sections.recommended_shops!} onOpen={onOpenBoutique} />
        </View>
      ) : null}

      {afterShops.map((meta) => (
        <View key={meta.key} style={styles.section}>
          <SectionHeader icon={meta.icon} title={meta.title} subtitle={meta.subtitle} />
          <ProductRail products={(sections[meta.key] as Product[]) ?? []} onOpen={onOpenProduct} />
        </View>
      ))}
    </View>
  );
}

function SectionHeader({ icon, title, subtitle }: { icon: React.ComponentProps<typeof Ionicons>["name"]; title: string; subtitle: string }) {
  return (
    <View style={styles.sectionHeader}>
      <View style={styles.sectionIcon}><Ionicons name={icon} size={18} color="#C4B5FD" /></View>
      <View style={styles.sectionCopy}><Text style={styles.sectionTitle}>{title}</Text><Text style={styles.sectionSubtitle}>{subtitle}</Text></View>
    </View>
  );
}

const styles = StyleSheet.create({
  root: { gap: 8, paddingBottom: 8 },
  heroRail: { paddingHorizontal: 16, gap: 10 },
  hero: { width: BANNER_WIDTH, marginTop: 12, height: 220, borderRadius: 8, overflow: "hidden", backgroundColor: "#111827" },
  heroImage: { flex: 1, justifyContent: "flex-end" },
  heroFallback: { marginHorizontal: 16, marginTop: 12, minHeight: 190, borderRadius: 8, padding: 22, justifyContent: "flex-end" },
  heroContent: { padding: 20, gap: 7 },
  heroEyebrow: { color: "#FBBF24", fontSize: 11, fontWeight: "900" },
  heroTitle: { color: "#FFFFFF", fontSize: 25, lineHeight: 29, fontWeight: "900" },
  heroSubtitle: { color: "#E2E8F0", fontSize: 13, lineHeight: 18, maxWidth: 430 },
  heroButton: { alignSelf: "flex-start", flexDirection: "row", alignItems: "center", gap: 7, marginTop: 5, paddingHorizontal: 13, paddingVertical: 9, borderRadius: 7, backgroundColor: "#7C3AED" },
  heroButtonText: { color: "#FFFFFF", fontSize: 12, fontWeight: "900" },
  section: { paddingTop: 16 },
  sectionHeader: { flexDirection: "row", alignItems: "center", marginHorizontal: 16, marginBottom: 11, gap: 10 },
  sectionIcon: { width: 36, height: 36, borderRadius: 8, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(124,58,237,0.18)" },
  sectionCopy: { flex: 1 },
  sectionTitle: { color: "#F8FAFC", fontSize: 16, fontWeight: "900" },
  sectionSubtitle: { marginTop: 2, color: "#94A3B8", fontSize: 10.5 },
  rail: { paddingHorizontal: 16, paddingBottom: 3, gap: 10 },
  categoryRail: { paddingHorizontal: 16, gap: 8 },
  categoryChip: { width: 104, minHeight: 88, padding: 10, borderRadius: 8, backgroundColor: "#111827", borderWidth: 1, borderColor: "#25324A" },
  categoryIcon: { width: 30, height: 30, borderRadius: 7, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(124,58,237,0.16)" },
  categoryName: { marginTop: 8, color: "#F8FAFC", fontSize: 11, fontWeight: "800" },
  categoryCount: { marginTop: 2, color: "#64748B", fontSize: 10 },
  productCard: { width: 154, padding: 8, borderRadius: 8, backgroundColor: "#111827", borderWidth: 1, borderColor: "#25324A" },
  productImageShell: { height: 120, borderRadius: 7, overflow: "hidden", alignItems: "center", justifyContent: "center", backgroundColor: "#1E293B" },
  productImage: { width: "100%", height: "100%" },
  discountBadge: { position: "absolute", top: 7, left: 7, paddingHorizontal: 7, paddingVertical: 4, borderRadius: 6, backgroundColor: "#DC2626" },
  discountText: { color: "#FFFFFF", fontSize: 10, fontWeight: "900" },
  shopName: { marginTop: 8, color: "#A78BFA", fontSize: 9, fontWeight: "800" },
  productName: { marginTop: 3, minHeight: 34, color: "#F8FAFC", fontSize: 12, lineHeight: 16, fontWeight: "800" },
  priceRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", marginTop: 8 },
  price: { flex: 1, color: "#FBBF24", fontSize: 13, fontWeight: "900" },
  reason: { marginTop: 5, color: "#64748B", fontSize: 9 },
  liveCard: { width: 210, height: 150, padding: 13, borderRadius: 8, overflow: "hidden", justifyContent: "space-between" },
  liveTopRow: { flexDirection: "row", justifyContent: "space-between", alignItems: "center" },
  liveBadge: { flexDirection: "row", alignItems: "center", gap: 5, paddingHorizontal: 7, paddingVertical: 4, borderRadius: 6, backgroundColor: "rgba(0,0,0,0.32)" },
  liveDot: { width: 6, height: 6, borderRadius: 3, backgroundColor: "#FB7185" },
  liveBadgeText: { color: "#FFFFFF", fontSize: 9, fontWeight: "900" },
  liveViewers: { color: "#E2E8F0", fontSize: 9 },
  liveTitle: { color: "#FFFFFF", fontSize: 16, lineHeight: 20, fontWeight: "900" },
  liveShop: { marginTop: 5, color: "#DDD6FE", fontSize: 11, fontWeight: "800" },
  liveProducts: { marginTop: 3, color: "#CBD5E1", fontSize: 10 },
  shopCard: { width: 230, minHeight: 92, flexDirection: "row", alignItems: "center", gap: 11, padding: 12, borderRadius: 8, backgroundColor: "#111827", borderWidth: 1, borderColor: "#25324A" },
  shopLogo: { width: 55, height: 55, borderRadius: 8, overflow: "hidden", alignItems: "center", justifyContent: "center", backgroundColor: "#312E81" },
  shopLogoImage: { width: "100%", height: "100%" },
  shopInitial: { color: "#FFFFFF", fontSize: 22, fontWeight: "900" },
  shopCopy: { flex: 1 },
  shopTitle: { color: "#F8FAFC", fontSize: 13, fontWeight: "900" },
  shopMeta: { marginTop: 3, color: "#94A3B8", fontSize: 10 },
  shopRating: { marginTop: 5, color: "#FBBF24", fontSize: 10, fontWeight: "800" },
  loadingCard: { marginHorizontal: 16, marginTop: 16, minHeight: 76, flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 9, borderRadius: 8, backgroundColor: "#111827", borderWidth: 1, borderColor: "#25324A" },
  loadingText: { color: "#CBD5E1", fontSize: 12, fontWeight: "700" },
  productSkeletonImage: { height: 120, borderRadius: 7, backgroundColor: "#1E293B" },
  productSkeletonLineShort: { marginTop: 8, width: "42%", height: 10, borderRadius: 999, backgroundColor: "#2B3649" },
  productSkeletonLineTall: { marginTop: 8, width: "88%", height: 28, borderRadius: 8, backgroundColor: "#243041" },
  productSkeletonRow: { marginTop: 10, flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
  productSkeletonPrice: { width: "38%", height: 14, borderRadius: 999, backgroundColor: "#3A2A57" },
  productSkeletonChevron: { width: 18, height: 18, borderRadius: 9, backgroundColor: "#243041" },
});
