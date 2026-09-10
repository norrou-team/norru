import React, { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
  Animated,
  Easing,
  Image,
  Pressable,
  StyleSheet,
  Text,
  TextInput,
  View,
} from "react-native";
import { LinearGradient } from "expo-linear-gradient";

import { colors } from "../theme/colors";

const DRAWER_WIDTH = 280;
const HEADER_TICKER_MESSAGES = [
  "Bienvenue sur Ongle Magasin, votre marketplace premium pour la beaute.",
  "Livraison rapide, offres exclusives et boutiques vérifiées chaque jour.",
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

type HeaderMenuTab = "menu" | "categories";

interface PremiumAppHeaderProps {
  search: string;
  onSearchChange: (text: string) => void;
  unreadCount?: number;
  onNotificationPress?: () => void;
  onMenuItemPress?: (item: string) => void;
}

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

export default function PremiumAppHeader({
  search,
  onSearchChange,
  unreadCount = 0,
  onNotificationPress,
  onMenuItemPress,
}: PremiumAppHeaderProps) {
  const [isHeaderMenuOpen, setIsHeaderMenuOpen] = useState(false);
  const [activeHeaderMenuTab, setActiveHeaderMenuTab] = useState<HeaderMenuTab>("menu");
  const [headerTickerIndex, setHeaderTickerIndex] = useState(0);
  const [headerTickerLength, setHeaderTickerLength] = useState(0);
  const [headerTickerDeleting, setHeaderTickerDeleting] = useState(false);

  const drawerTranslateX = useRef(new Animated.Value(-DRAWER_WIDTH)).current;
  const drawerProgress = useRef(new Animated.Value(0)).current;
  const drawerMenuPulse = useRef(new Animated.Value(0)).current;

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

  return (
    <>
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
                accessibilityLabel="Scanner un code"
                style={[styles.searchIconBtn, styles.searchIconBtnLeft]}
              >
                <Ionicons name="scan-outline" size={19} color="rgba(255,255,255,0.88)" />
              </Pressable>

              <TextInput
                value={search}
                onChangeText={onSearchChange}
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
              >
                <Ionicons name="camera-outline" size={20} color="rgba(255,255,255,0.88)" />
              </Pressable>
            </View>

            <Pressable
              accessibilityRole="button"
              accessibilityLabel="Notifications"
              onPress={onNotificationPress}
              style={styles.headerNotifBtn}
            >
              <Ionicons name="notifications-outline" size={20} color="rgba(255,255,255,0.95)" />
              {unreadCount > 0 ? (
                <View style={styles.headerNotifBadge}>
                  <Text style={styles.headerNotifBadgeText}>
                    {unreadCount > 9 ? "9+" : String(unreadCount)}
                  </Text>
                </View>
              ) : null}
            </Pressable>
          </View>
        </LinearGradient>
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
                {MENU_ITEMS.map((item) => (
                  <Pressable
                    key={item}
                    accessibilityRole="button"
                    style={styles.headerMenuItemBtn}
                    onPress={() => {
                      onMenuItemPress?.(item);
                      closeDrawer();
                    }}
                  >
                    <Text style={styles.headerMenuItemText}>{item}</Text>
                    <Ionicons name="chevron-forward" size={16} color="#2D6A8B" />
                  </Pressable>
                ))}
              </View>
            ) : (
              <View style={styles.headerMenuItemsCol}>
                {FEATURED_CATEGORIES.map((cat) => (
                  <Pressable
                    key={cat}
                    accessibilityRole="button"
                    style={styles.headerMenuItemBtn}
                    onPress={() => {
                      closeDrawer();
                    }}
                  >
                    <Text style={styles.headerMenuItemText}>{cat}</Text>
                  </Pressable>
                ))}
              </View>
            )}
          </Animated.View>
        </View>
      ) : null}
    </>
  );
}

const styles = StyleSheet.create({
  headerTop: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    paddingHorizontal: 16,
    paddingVertical: 8,
    backgroundColor: "#0d2532",
    minHeight: 32,
    gap: 8,
  },
  headerTopPill: {
    width: 18,
    height: 18,
    borderRadius: 4,
    backgroundColor: "rgba(45, 106, 139, 0.4)",
    alignItems: "center",
    justifyContent: "center",
    flexShrink: 0,
  },
  welcomeMsg: {
    flex: 1,
    fontSize: 11,
    fontWeight: "500",
    color: "rgba(255,255,255,0.72)",
    letterSpacing: 0.3,
  },
  welcomeCursor: {
    fontSize: 10,
    fontWeight: "600",
    color: "rgba(255,255,255,0.5)",
    marginLeft: -4,
  },
  headerMiddle: {
    backgroundColor: "#0d2532",
    paddingHorizontal: 12,
    paddingVertical: 10,
  },
  headerLuxuryCard: {
    paddingHorizontal: 10,
    paddingVertical: 10,
    borderRadius: 10,
  },
  headerRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
  },
  menuBtn: {
    width: 40,
    height: 40,
    alignItems: "center",
    justifyContent: "center",
    borderRadius: 8,
    backgroundColor: "transparent",
  },
  menuBtnOpen: {
    backgroundColor: "rgba(45, 106, 139, 0.2)",
  },
  menuBtnPressed: {
    backgroundColor: "rgba(45, 106, 139, 0.3)",
  },
  searchRow: {
    flex: 1,
    flexDirection: "row",
    alignItems: "center",
    backgroundColor: "rgba(255,255,255,0.08)",
    borderRadius: 8,
    paddingHorizontal: 4,
    height: 38,
    gap: 4,
  },
  searchIconBtn: {
    width: 32,
    height: 32,
    alignItems: "center",
    justifyContent: "center",
    borderRadius: 6,
  },
  searchIconBtnLeft: {
    marginLeft: 2,
  },
  searchIconBtnRight: {
    marginRight: 2,
  },
  searchInput: {
    flex: 1,
    fontSize: 13,
    fontWeight: "400",
    color: "rgba(255,255,255,0.95)",
    paddingVertical: 8,
    paddingHorizontal: 0,
  },
  headerNotifBtn: {
    width: 40,
    height: 40,
    alignItems: "center",
    justifyContent: "center",
    borderRadius: 8,
    position: "relative",
  },
  headerNotifBadge: {
    position: "absolute",
    top: -6,
    right: -6,
    minWidth: 20,
    height: 20,
    borderRadius: 10,
    backgroundColor: "#e74c3c",
    alignItems: "center",
    justifyContent: "center",
    borderWidth: 2,
    borderColor: "#0d2532",
  },
  headerNotifBadgeText: {
    fontSize: 10,
    fontWeight: "700",
    color: "white",
  },
  drawerOverlay: {
    ...StyleSheet.absoluteFillObject,
    zIndex: 999,
  },
  drawerBackdrop: {
    ...StyleSheet.absoluteFillObject,
    backgroundColor: "rgba(0,0,0,0.5)",
  },
  drawerPanel: {
    position: "absolute",
    left: 0,
    top: 0,
    bottom: 0,
    width: DRAWER_WIDTH,
    backgroundColor: "#f4f8fd",
    shadowColor: "#000",
    shadowOffset: { width: 4, height: 0 },
    shadowOpacity: 0.12,
    shadowRadius: 16,
    elevation: 12,
  },
  drawerTopBanner: {
    paddingHorizontal: 16,
    paddingVertical: 20,
    backgroundColor: "#f0f5fb",
    borderBottomWidth: 1,
    borderBottomColor: "#e0e8f0",
  },
  drawerTopRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    marginBottom: 12,
  },
  drawerTopBrandCluster: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
  },
  drawerTopBrandMark: {
    width: 34,
    height: 34,
    borderTopLeftRadius: 18,
    borderTopRightRadius: 10,
    borderBottomLeftRadius: 10,
    borderBottomRightRadius: 18,
    alignItems: "center",
    justifyContent: "center",
    transform: [{ rotate: "-8deg" }],
  },
  drawerTopBrandTitle: {
    color: "#10273f",
    fontSize: 18,
    lineHeight: 18,
    fontWeight: "900",
    letterSpacing: 0.8,
  },
  drawerTopBrandSubtitle: {
    color: "#5f6f7e",
    fontSize: 10.5,
    lineHeight: 12,
    fontWeight: "800",
    letterSpacing: 2.2,
  },
  drawerTopLogo: {
    width: 120,
    height: 32,
  },
  drawerTopBadge: {
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
    paddingHorizontal: 8,
    paddingVertical: 4,
    backgroundColor: "rgba(244, 211, 126, 0.1)",
    borderRadius: 6,
  },
  drawerTopBadgeText: {
    fontSize: 10,
    fontWeight: "700",
    color: "#d4a844",
    letterSpacing: 0.5,
  },
  drawerTopTitle: {
    fontSize: 16,
    fontWeight: "700",
    color: "#0d2532",
    marginBottom: 4,
  },
  drawerTopSubtitle: {
    fontSize: 12,
    fontWeight: "400",
    color: "#738293",
    lineHeight: 16,
  },
  drawerSeparator: {
    height: 1,
    backgroundColor: "#e0e8f0",
  },
  headerMenuTabsRow: {
    flexDirection: "row",
    paddingHorizontal: 16,
    paddingVertical: 12,
    gap: 12,
  },
  headerMenuTabBtn: {
    flex: 1,
    paddingVertical: 8,
    paddingHorizontal: 12,
    borderRadius: 8,
    alignItems: "center",
    justifyContent: "center",
  },
  headerMenuTabBtnActive: {
    backgroundColor: "#e8f1f8",
  },
  headerMenuTabBtnInactive: {
    backgroundColor: "transparent",
  },
  headerMenuTabInner: {
    alignItems: "center",
    gap: 4,
  },
  headerMenuTabIcon: {
    marginBottom: 2,
  },
  headerMenuTabText: {
    fontSize: 11,
    fontWeight: "600",
  },
  headerMenuTabTextActive: {
    color: "#2D6A8B",
  },
  headerMenuTabTextInactive: {
    color: "#738293",
  },
  drawerSectionLabel: {
    paddingHorizontal: 16,
    paddingTop: 12,
    paddingBottom: 8,
    fontSize: 12,
    fontWeight: "700",
    color: "#738293",
    textTransform: "uppercase",
    letterSpacing: 0.5,
  },
  headerMenuItemsCol: {
    paddingHorizontal: 8,
    gap: 2,
  },
  headerMenuItemBtn: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    paddingHorizontal: 12,
    paddingVertical: 12,
    marginHorizontal: 4,
    borderRadius: 8,
  },
  headerMenuItemText: {
    fontSize: 14,
    fontWeight: "500",
    color: "#0d2532",
  },
});
