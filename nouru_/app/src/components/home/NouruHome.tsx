import React, { useEffect, useMemo, useState } from "react";
import {
  Dimensions,
  Image,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from "react-native";
import { Ionicons } from "@expo/vector-icons";
import { useSafeAreaInsets } from "react-native-safe-area-context";
import type { ThemeMode } from "../../context/ThemeContext";
import type { Product } from "../../types/Product";
import type { BoutiqueRef } from "../../screens/BoutiqueScreen";

type Props = {
  themeMode: ThemeMode;
  search: string;
  languageLabel: string;
  notificationCount: number;
  cartCount: number;
  onSearchChange: (v: string) => void;
  onSubmitSearch?: (q: string) => void;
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
  onOpenProduct?: (p: Product) => void;
  onOpenBoutique?: (b: BoutiqueRef) => void;
};

type Palette = {
  page: string;
  surface: string;
  surface2: string;
  border: string;
  text: string;
  textMid: string;
  textMuted: string;
  inputBg: string;
};

const DARK_PAL: Palette = {
  page: "#0B0B0F",
  surface: "#101018",
  surface2: "#181822",
  border: "#22222C",
  text: "#FFFFFF",
  textMid: "#C8C8D2",
  textMuted: "#8A8A96",
  inputBg: "#101018",
};

const LIGHT_PAL: Palette = {
  page: "#F4F4F8",
  surface: "#FFFFFF",
  surface2: "#F0F0F5",
  border: "rgba(0,0,0,0.08)",
  text: "#111118",
  textMid: "#44444E",
  textMuted: "#8A8A96",
  inputBg: "#F0F0F5",
};

const FLASH_DEALS = [
  {
    id: "f1",
    name: "Sneakers Air Max Pro",
    price: 12500,
    originalPrice: 20000,
    discount: 38,
    image: "https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=400&q=80",
  },
  {
    id: "f2",
    name: "Robe élégante soirée",
    price: 8900,
    originalPrice: 14500,
    discount: 39,
    image: "https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=400&q=80",
  },
  {
    id: "f3",
    name: "Sac à main cuir noir",
    price: 24000,
    originalPrice: 38000,
    discount: 37,
    image: "https://images.unsplash.com/photo-1548036328-c9fa89d128fa?w=400&q=80",
  },
  {
    id: "f4",
    name: "Montre classique homme",
    price: 32000,
    originalPrice: 55000,
    discount: 42,
    image: "https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=400&q=80",
  },
];

const LIVE_SESSIONS = [
  {
    id: "l1",
    name: "Mode Paris Live",
    viewers: "1,2k",
    image: "https://images.unsplash.com/photo-1567401893414-76b7b1e5a7a5?w=300&q=80",
  },
  {
    id: "l2",
    name: "Tech Deals Live",
    viewers: "3,4k",
    image: "https://images.unsplash.com/photo-1518770660439-4636190af475?w=300&q=80",
  },
  {
    id: "l3",
    name: "Beauty Corner",
    viewers: "892",
    image: "https://images.unsplash.com/photo-1522335789203-aabd1fc54bc9?w=300&q=80",
  },
];

const SHORTCUTS: Array<{
  id: string;
  label: string;
  icon: keyof typeof Ionicons.glyphMap;
}> = [
  { id: "cats", label: "Catégories", icon: "grid-outline" },
  { id: "flash", label: "Flash", icon: "flash-outline" },
  { id: "live", label: "Live", icon: "radio-outline" },
  { id: "shops", label: "Boutiques", icon: "storefront-outline" },
];

const FLASH_END_MS = Date.now() + (6 * 3600 + 24 * 60 + 18) * 1000;

function fmtCountdown(remaining: number): string {
  const t = Math.max(0, Math.floor(remaining / 1000));
  return [
    Math.floor(t / 3600),
    Math.floor((t % 3600) / 60),
    t % 60,
  ]
    .map((n) => String(n).padStart(2, "0"))
    .join(":");
}

const { width: SW } = Dimensions.get("window");
const CARD_W = Math.floor((SW - 40) / 2);

export default function NouruHome({
  themeMode,
  search,
  notificationCount,
  cartCount,
  onSearchChange,
  onSubmitSearch,
  onOpenNotifications,
  onOpenCart,
  onOpenStores,
  onOpenLive,
  onOpenProduct,
}: Props) {
  const insets = useSafeAreaInsets();
  const isDark = themeMode !== "light";
  const pal = isDark ? DARK_PAL : LIGHT_PAL;
  const [clock, setClock] = useState(Date.now());

  useEffect(() => {
    const id = setInterval(() => setClock(Date.now()), 1000);
    return () => clearInterval(id);
  }, []);

  const styles = useMemo(() => makeStyles(pal, insets.top), [pal, insets.top]);
  const countdown = fmtCountdown(FLASH_END_MS - clock);

  return (
    <View style={styles.root}>
      {/* Sticky header */}
      <View style={styles.header}>
        <View style={styles.headerRow}>
          <Text style={styles.logo}>nouru</Text>
          <View style={styles.headerBtns}>
            <Pressable
              style={styles.iconBtn}
              onPress={onOpenNotifications}
              accessibilityRole="button"
              accessibilityLabel="Notifications"
            >
              <Ionicons name="notifications-outline" size={20} color={pal.textMid} />
              {notificationCount > 0 ? (
                <View style={styles.badge}>
                  <Text style={styles.badgeTxt}>
                    {notificationCount > 9 ? "9+" : String(notificationCount)}
                  </Text>
                </View>
              ) : null}
            </Pressable>
            <Pressable
              style={styles.iconBtn}
              onPress={onOpenCart}
              accessibilityRole="button"
              accessibilityLabel="Panier"
            >
              <Ionicons name="bag-handle-outline" size={20} color={pal.textMid} />
              {cartCount > 0 ? (
                <View style={styles.badge}>
                  <Text style={styles.badgeTxt}>{cartCount > 9 ? "9+" : String(cartCount)}</Text>
                </View>
              ) : null}
            </Pressable>
          </View>
        </View>

        {/* Search bar */}
        <View style={styles.searchBox}>
          <Ionicons
            name="search-outline"
            size={16}
            color={pal.textMuted}
            style={{ marginRight: 8 }}
          />
          <TextInput
            value={search}
            onChangeText={onSearchChange}
            onSubmitEditing={() => onSubmitSearch?.(search)}
            placeholder="Rechercher des produits..."
            placeholderTextColor={pal.textMuted}
            returnKeyType="search"
            style={styles.searchInput}
          />
          <Pressable
            style={styles.micBtn}
            accessibilityRole="button"
            accessibilityLabel="Recherche vocale"
          >
            <Ionicons name="mic-outline" size={16} color="#E4572E" />
          </Pressable>
        </View>
      </View>

      <ScrollView
        style={{ flex: 1, backgroundColor: pal.page }}
        contentContainerStyle={{ paddingBottom: 24 }}
        showsVerticalScrollIndicator={false}
        keyboardShouldPersistTaps="handled"
      >
        {/* Shortcuts */}
        <View style={styles.shortcuts}>
          {SHORTCUTS.map((s) => (
            <Pressable
              key={s.id}
              style={styles.shortcutBtn}
              onPress={
                s.id === "live"
                  ? onOpenLive
                  : s.id === "shops"
                  ? onOpenStores
                  : undefined
              }
              accessibilityRole="button"
              accessibilityLabel={s.label}
            >
              <View style={styles.shortcutIcon}>
                <Ionicons name={s.icon} size={22} color={pal.textMid} />
              </View>
              <Text style={styles.shortcutLabel}>{s.label}</Text>
            </Pressable>
          ))}
        </View>

        {/* Banner */}
        <Pressable style={styles.banner} accessibilityRole="button" accessibilityLabel="Offre spéciale">
          <Image
            source={{
              uri: "https://images.unsplash.com/photo-1607082348824-0a96f2a4b9da?w=800&q=80",
            }}
            style={StyleSheet.absoluteFillObject}
            resizeMode="cover"
          />
          <View style={styles.bannerScrim}>
            <Text style={styles.bannerEyebrow}>Offre spéciale</Text>
            <Text style={styles.bannerTitle}>{"Jusqu'à -70%\nsur la mode"}</Text>
            <View style={styles.bannerCta}>
              <Text style={styles.bannerCtaTxt}>Explorer</Text>
            </View>
          </View>
        </Pressable>

        {/* Flash deals */}
        <View style={styles.section}>
          <View style={styles.sectionHead}>
            <View style={{ flexDirection: "row", alignItems: "center", gap: 8 }}>
              <Text style={styles.sectionTitle}>Ventes flash</Text>
              <View style={styles.countdownChip}>
                <Ionicons name="timer-outline" size={11} color="#E4572E" />
                <Text style={styles.countdownTxt}>{countdown}</Text>
              </View>
            </View>
            <Pressable accessibilityRole="button">
              <Text style={styles.seeAll}>Voir tout</Text>
            </Pressable>
          </View>
          <View style={styles.dealsGrid}>
            {FLASH_DEALS.map((d) => (
              <Pressable
                key={d.id}
                style={styles.dealCard}
                onPress={() =>
                  onOpenProduct?.({
                    id: d.id,
                    title: d.name,
                    price: String(d.price),
                    rating: 0,
                    ratingCount: 0,
                    priceValue: d.price,
                    oldPriceValue: d.originalPrice,
                    discountPercent: d.discount,
                    image: d.image,
                  })
                }
                accessibilityRole="button"
                accessibilityLabel={d.name}
              >
                <View style={styles.dealImgWrap}>
                  <Image source={{ uri: d.image }} style={styles.dealImg} resizeMode="cover" />
                  <View style={styles.discountChip}>
                    <Text style={styles.discountTxt}>-{d.discount}%</Text>
                  </View>
                </View>
                <View style={styles.dealBody}>
                  <Text style={styles.dealName} numberOfLines={2}>
                    {d.name}
                  </Text>
                  <Text style={styles.dealPrice}>
                    {d.price.toLocaleString("fr-CD")} FC
                  </Text>
                  <Text style={styles.dealOldPrice}>
                    {d.originalPrice.toLocaleString("fr-CD")} FC
                  </Text>
                </View>
              </Pressable>
            ))}
          </View>
        </View>

        {/* Live section */}
        <View style={styles.section}>
          <View style={styles.sectionHead}>
            <View style={{ flexDirection: "row", alignItems: "center", gap: 8 }}>
              <Text style={styles.sectionTitle}>En direct</Text>
              <View style={styles.liveChip}>
                <View style={styles.liveDot} />
                <Text style={styles.liveChipTxt}>LIVE</Text>
              </View>
            </View>
            <Pressable onPress={onOpenLive} accessibilityRole="button">
              <Text style={styles.seeAll}>Voir tout</Text>
            </Pressable>
          </View>
          <ScrollView
            horizontal
            showsHorizontalScrollIndicator={false}
            contentContainerStyle={{ paddingHorizontal: 16, gap: 12 }}
          >
            {LIVE_SESSIONS.map((s) => (
              <Pressable
                key={s.id}
                style={styles.liveCard}
                onPress={onOpenLive}
                accessibilityRole="button"
                accessibilityLabel={s.name}
              >
                <View style={styles.liveImgWrap}>
                  <Image
                    source={{ uri: s.image }}
                    style={styles.liveImg}
                    resizeMode="cover"
                  />
                  <View style={styles.livePill}>
                    <View style={styles.livePillDot} />
                    <Text style={styles.livePillTxt}>LIVE</Text>
                  </View>
                </View>
                <Text style={styles.liveName} numberOfLines={1}>
                  {s.name}
                </Text>
                <Text style={styles.liveViewers}>{s.viewers} spectateurs</Text>
              </Pressable>
            ))}
          </ScrollView>
        </View>
      </ScrollView>
    </View>
  );
}

function makeStyles(pal: Palette, topInset: number) {
  return StyleSheet.create({
    root: { flex: 1, backgroundColor: pal.page },

    // Header
    header: {
      backgroundColor: pal.surface,
      paddingTop: topInset + 10,
      paddingHorizontal: 16,
      paddingBottom: 12,
      borderBottomWidth: 1,
      borderBottomColor: pal.border,
    },
    headerRow: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "space-between",
      marginBottom: 12,
    },
    logo: {
      fontSize: 22,
      fontWeight: "500",
      color: pal.text,
      letterSpacing: -0.5,
    },
    headerBtns: { flexDirection: "row", gap: 8 },
    iconBtn: {
      width: 36,
      height: 36,
      borderRadius: 10,
      backgroundColor: pal.page,
      borderWidth: 1,
      borderColor: pal.border,
      alignItems: "center",
      justifyContent: "center",
    },
    badge: {
      position: "absolute",
      top: -3,
      right: -3,
      minWidth: 15,
      height: 15,
      borderRadius: 8,
      backgroundColor: "#E4572E",
      alignItems: "center",
      justifyContent: "center",
      paddingHorizontal: 2,
    },
    badgeTxt: { color: "#FFFFFF", fontSize: 9, fontWeight: "500" },

    // Search bar
    searchBox: {
      flexDirection: "row",
      alignItems: "center",
      backgroundColor: pal.inputBg,
      borderWidth: 1,
      borderColor: pal.border,
      borderRadius: 10,
      height: 40,
      paddingHorizontal: 10,
    },
    searchInput: {
      flex: 1,
      color: pal.text,
      fontSize: 14,
      fontWeight: "400",
      height: 40,
      padding: 0,
    },
    micBtn: {
      width: 28,
      height: 28,
      borderRadius: 8,
      backgroundColor: "rgba(228,87,46,0.10)",
      borderWidth: 1,
      borderColor: "rgba(228,87,46,0.20)",
      alignItems: "center",
      justifyContent: "center",
      marginLeft: 8,
    },

    // Shortcuts
    shortcuts: {
      flexDirection: "row",
      paddingHorizontal: 16,
      paddingTop: 16,
      paddingBottom: 8,
      gap: 4,
    },
    shortcutBtn: { flex: 1, alignItems: "center", gap: 6 },
    shortcutIcon: {
      width: 52,
      height: 52,
      borderRadius: 14,
      backgroundColor: pal.surface,
      borderWidth: 1,
      borderColor: pal.border,
      alignItems: "center",
      justifyContent: "center",
    },
    shortcutLabel: {
      color: pal.textMid,
      fontSize: 11,
      fontWeight: "400",
      textAlign: "center",
    },

    // Banner
    banner: {
      marginHorizontal: 16,
      marginTop: 8,
      borderRadius: 14,
      overflow: "hidden",
      borderWidth: 1,
      borderColor: pal.border,
      height: 180,
    },
    bannerScrim: {
      position: "absolute",
      left: 0,
      right: 0,
      bottom: 0,
      top: 0,
      justifyContent: "flex-end",
      padding: 16,
      backgroundColor: "rgba(0,0,0,0.38)",
    },
    bannerEyebrow: {
      color: "#C8C8D2",
      fontSize: 11,
      fontWeight: "400",
      marginBottom: 4,
    },
    bannerTitle: {
      color: "#FFFFFF",
      fontSize: 20,
      fontWeight: "500",
      marginBottom: 12,
      lineHeight: 26,
    },
    bannerCta: {
      alignSelf: "flex-start",
      backgroundColor: "#E4572E",
      borderRadius: 10,
      paddingHorizontal: 16,
      paddingVertical: 7,
    },
    bannerCtaTxt: { color: "#FFFFFF", fontSize: 13, fontWeight: "500" },

    // Sections
    section: { paddingTop: 24 },
    sectionHead: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "space-between",
      paddingHorizontal: 16,
      marginBottom: 14,
    },
    sectionTitle: { color: pal.text, fontSize: 16, fontWeight: "500" },
    seeAll: { color: "#E4572E", fontSize: 13, fontWeight: "400" },

    countdownChip: {
      flexDirection: "row",
      alignItems: "center",
      gap: 4,
      backgroundColor: "rgba(228,87,46,0.10)",
      borderWidth: 1,
      borderColor: "rgba(228,87,46,0.22)",
      borderRadius: 6,
      paddingHorizontal: 6,
      paddingVertical: 3,
    },
    countdownTxt: { color: "#E4572E", fontSize: 12, fontWeight: "500" },

    // Flash deals grid
    dealsGrid: {
      flexDirection: "row",
      flexWrap: "wrap",
      paddingHorizontal: 16,
      gap: 8,
    },
    dealCard: {
      width: CARD_W,
      backgroundColor: pal.surface,
      borderRadius: 12,
      borderWidth: 1,
      borderColor: pal.border,
      overflow: "hidden",
    },
    dealImgWrap: {
      width: "100%",
      height: CARD_W,
      backgroundColor: pal.surface2,
      position: "relative",
    },
    dealImg: { width: "100%", height: "100%" },
    discountChip: {
      position: "absolute",
      top: 8,
      left: 8,
      backgroundColor: "#E4572E",
      borderRadius: 6,
      paddingHorizontal: 6,
      paddingVertical: 2,
    },
    discountTxt: { color: "#FFFFFF", fontSize: 11, fontWeight: "500" },
    dealBody: { padding: 10 },
    dealName: {
      color: pal.text,
      fontSize: 13,
      fontWeight: "400",
      marginBottom: 4,
      lineHeight: 18,
    },
    dealPrice: { color: pal.text, fontSize: 14, fontWeight: "500", marginBottom: 2 },
    dealOldPrice: {
      color: pal.textMuted,
      fontSize: 12,
      fontWeight: "400",
      textDecorationLine: "line-through",
    },

    // Live section
    liveChip: {
      flexDirection: "row",
      alignItems: "center",
      gap: 4,
      backgroundColor: "rgba(228,87,46,0.10)",
      borderWidth: 1,
      borderColor: "rgba(228,87,46,0.22)",
      borderRadius: 6,
      paddingHorizontal: 6,
      paddingVertical: 3,
    },
    liveDot: { width: 6, height: 6, borderRadius: 3, backgroundColor: "#E4572E" },
    liveChipTxt: { color: "#E4572E", fontSize: 11, fontWeight: "500" },
    liveCard: { width: 136 },
    liveImgWrap: {
      width: 136,
      height: 176,
      borderRadius: 12,
      overflow: "hidden",
      backgroundColor: pal.surface2,
      borderWidth: 1,
      borderColor: pal.border,
      marginBottom: 8,
      position: "relative",
    },
    liveImg: { width: "100%", height: "100%" },
    livePill: {
      position: "absolute",
      top: 8,
      left: 8,
      flexDirection: "row",
      alignItems: "center",
      gap: 3,
      backgroundColor: "#E4572E",
      borderRadius: 6,
      paddingHorizontal: 6,
      paddingVertical: 3,
    },
    livePillDot: { width: 5, height: 5, borderRadius: 2.5, backgroundColor: "#FFFFFF" },
    livePillTxt: { color: "#FFFFFF", fontSize: 10, fontWeight: "500" },
    liveName: { color: pal.text, fontSize: 13, fontWeight: "400" },
    liveViewers: { color: pal.textMuted, fontSize: 11, fontWeight: "400", marginTop: 2 },
  });
}
