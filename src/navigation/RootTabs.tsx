import React, { useEffect, useMemo, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";
import { Animated, Linking, Modal, PanResponder, Pressable, ScrollView, StyleSheet, Text, View } from "react-native";
import { SafeAreaView, useSafeAreaInsets } from "react-native-safe-area-context";

import { useTheme } from "../context/ThemeContext";
import { useI18n } from "../context/I18nContext";
import { languageMeta, type LanguageCode } from "../i18n/translations";
import type { AppColors } from "../theme/colors";
import HomeScreen from "../screens/HomeScreen";
import OngleHomeLanding from "../components/home/OngleHomeLanding";
import StoresScreen from "../screens/StoresScreen";
import CategoriesScreen from "../screens/CategoriesScreen";
import AuthScreen from "../screens/AuthScreenVisual";
import DashboardScreen from "../screens/DashboardScreen";
import AdminDashboardScreen from "../admin_nouru/AdminDashboardScreen";
import BoutiqueScreen, { type BoutiqueRef } from "../screens/BoutiqueScreen";
import ConversationsScreen, { type ConversationLaunchTarget } from "../screens/ConversationsScreen";
import NotificationsScreen from "../screens/NotificationsScreen";
import CategoriesPanel from "../components/CategoriesPanel";
import type { Product } from "../types/Product";
import { useAuth } from "../auth/AuthContext";
import { liveFeedAgeMs, warmLiveFeed } from "../modules/live/liveFeed";
import LiveScreen from "../screens/LiveScreen";
import VendorLiveScreen from "../screens/VendorLiveScreen";

import ProfileScreen from "../screens/ProfileScreen";
import CartScreen from "../screens/CartScreen";
import FavoritesScreen from "../screens/FavoritesScreen";
import AssistantScreen from "../screens/AssistantScreen";
import VendorNotificationCenter from "../screens/dashboard/VendorNotificationCenter";
import PrivacyPolicyScreen from "../screens/PrivacyPolicyScreen";
import TermsScreen from "../screens/TermsScreen";
import DeleteAccountScreen from "../screens/DeleteAccountScreen";
import SearchResultsScreen from "../screens/SearchResultsScreen";
import { useRealtimeInbox } from "../hooks/useRealtimeInbox";
import ProductDetailsScreen from "../screens/ProductDetailsScreen";
// @ts-ignore – cast to minimal props used at call sites
const ProductScreen = ProductDetailsScreen as React.ComponentType<{
  onBack?: () => void;
  onNavigateTab?: (tab: TabKey) => void;
  onAddToCart?: () => void;
  onOpenCart?: () => void;
  onOpenProduct?: (p: Product) => void;
  cartCount?: number;
  product?: Product | null;
  onOpenBoutique?: (b: BoutiqueRef) => void;
  onContactSeller?: (b: { id: number; name: string }) => void;
  onLogin?: () => void;
  onOpenNotifications?: () => void;
}>;

type TabKey = "home" | "categories" | "live" | "auth" | "cart" | "dashboard";
type LegalScreenKey = "privacy" | "terms" | "deleteAccount";

type Props = {
  cartCount: number;
  onAddToCart: () => void;
  onClearCart: () => void;
};

type QuickAction = {
  key: string;
  label: string;
  hint: string;
  iconName: keyof typeof Ionicons.glyphMap;
  accent: [string, string];
  badgeText?: string;
  onPress: () => void;
};

const CONTENT_BOTTOM_SAFE_GAP = 56;
const FLOATING_NAV_CLEARANCE = 88;
const QUICK_SHEET_HEIGHT = 360;

export default function RootTabs({ cartCount, onAddToCart, onClearCart }: Props) {
  const [active, setActive] = useState<TabKey>("home");
  const [liveMode, setLiveMode] = useState<"client" | "vendor">("client");
  const [activeVendorLiveId, setActiveVendorLiveId] = useState<number | null>(null);
  const [homeNavMode, setHomeNavMode] = useState<"home" | "categories">("home");
  const [authInitialMode, setAuthInitialMode] = useState<"login" | "signup">("login");
  const [authInitialAccountRole, setAuthInitialAccountRole] = useState<"client" | "vendor">("client");
  const [selectedProduct, setSelectedProduct] = useState<Product | null>(null);
  const [selectedBoutique, setSelectedBoutique] = useState<BoutiqueRef | null>(null);
  const [showConversations, setShowConversations] = useState(false);
  const [chatInitialBoutique, setChatInitialBoutique] = useState<BoutiqueRef | null>(null);
  const [chatInitialConversation, setChatInitialConversation] = useState<ConversationLaunchTarget | null>(null);
  const [showNotifications, setShowNotifications] = useState(false);
  const [showFavorites, setShowFavorites] = useState(false);
  const [showAssistant, setShowAssistant] = useState(false);
  const [assistantQuestion, setAssistantQuestion] = useState<string | undefined>(undefined);  const [homeUnreadMessagesCount, setHomeUnreadMessagesCount] = useState(0);
  const [legalScreen, setLegalScreen] = useState<LegalScreenKey | null>(null);
  const [isQuickMenuOpen, setIsQuickMenuOpen] = useState(false);
  const [isQuickDrawerMounted, setIsQuickDrawerMounted] = useState(false);
  const [homeForceSection, setHomeForceSection] = useState<null | string>(null);
  const [homeSearch, setHomeSearch] = useState("");
  const [searchResultsQuery, setSearchResultsQuery] = useState<string | null>(null);
  const [categoriesFocusId, setCategoriesFocusId] = useState<number | null>(null);
  const [isLangOpen, setIsLangOpen] = useState(false);
  const [isCategoriesOpen, setIsCategoriesOpen] = useState(false);
  const insets = useSafeAreaInsets();
  const { user, sessionId: appSessionId } = useAuth();
  const { unreadNotificationsCount, unreadMessagesCount } = useRealtimeInbox({ pollMs: 6000, enablePush: true, includeMessages: user?.type_user !== "fournisseur" });
  const { colors, mode: themeMode, toggleMode } = useTheme();
  const { languageLabel, language, setLanguage, t } = useI18n();
  const styles = useMemo(() => makeStyles(colors, themeMode), [colors, themeMode]);
  const quickSheetHiddenOffset = QUICK_SHEET_HEIGHT + 56;
  const quickDrawerTranslateY = useRef(new Animated.Value(quickSheetHiddenOffset)).current;
  const quickDrawerBackdropOpacity = useRef(new Animated.Value(0)).current;
  const lastNonLiveTabRef = useRef<TabKey>("home");

  // Les lives sont préparés en arrière-plan : l'onglet Live s'ouvre avec la vidéo déjà prête.
  useEffect(() => {
    void warmLiveFeed(appSessionId);
    const timer = setInterval(() => {
      if (liveFeedAgeMs() > 40000) void warmLiveFeed(appSessionId);
    }, 20000);
    return () => clearInterval(timer);
  }, [appSessionId]);
  const lastNonAuthTabRef = useRef<TabKey>("home");
  const initialDeepLinkHandledRef = useRef(false);
  const productOriginRef = useRef<{
    showFavorites: boolean;
    showConversations: boolean;
    showNotifications: boolean;
    selectedBoutique: BoutiqueRef | null;
    chatInitialBoutique: BoutiqueRef | null;
    chatInitialConversation: ConversationLaunchTarget | null;
    active: TabKey;
  } | null>(null);

  const handleTabChange = React.useCallback((nextTab: TabKey) => {
    setSearchResultsQuery(null);
    setSelectedProduct(null);
    setSelectedBoutique(null);
    setChatInitialBoutique(null);
    setChatInitialConversation(null);
    setShowConversations(false);
    setShowNotifications(false);
    setLegalScreen(null);
    setActive(nextTab);
  }, []);

  const openProduct = React.useCallback((p: Product) => {
    if (!selectedProduct) {
      productOriginRef.current = {
        showFavorites,
        showConversations,
        showNotifications,
        selectedBoutique,
        chatInitialBoutique,
        chatInitialConversation,
        active,
      };
    }
    setSelectedProduct(p);
  }, [selectedProduct, showFavorites, showConversations, showNotifications, selectedBoutique, chatInitialBoutique, chatInitialConversation, active]);

  useEffect(() => {
    const openFromUrl = (rawUrl: string | null) => {
      if (!rawUrl) return;
      const match = rawUrl.match(/(?:nouru:\/\/product\/|\/product\/|[?&]product_id=)(\d+)/i);
      const productId = Number(match?.[1] || 0);
      if (productId <= 0) return;
      openProduct({ id: String(productId), product_id: productId, title: "Produit NOURU", price: "", rating: 0, ratingCount: 0 });
    };
    if (!initialDeepLinkHandledRef.current) {
      initialDeepLinkHandledRef.current = true;
      void Linking.getInitialURL().then(openFromUrl).catch(() => undefined);
    }
    const subscription = Linking.addEventListener("url", ({ url }) => openFromUrl(url));
    return () => subscription.remove();
  }, [openProduct]);

  const handleCloseProduct = React.useCallback(() => {
    const origin = productOriginRef.current;
    productOriginRef.current = null;
    setSelectedProduct(null);
    if (origin) {
      setShowFavorites(origin.showFavorites);
      setShowConversations(origin.showConversations);
      setShowNotifications(origin.showNotifications);
      setSelectedBoutique(origin.selectedBoutique);
      setChatInitialBoutique(origin.chatInitialBoutique);
      setChatInitialConversation(origin.chatInitialConversation);
      setActive(origin.active);
    }
  }, []);

  const snapQuickMenuOpen = React.useCallback(() => {
    Animated.parallel([
      Animated.spring(quickDrawerTranslateY, {
        toValue: 0,
        friction: 8,
        tension: 72,
        useNativeDriver: true,
      }),
      Animated.timing(quickDrawerBackdropOpacity, {
        toValue: 1,
        duration: 220,
        useNativeDriver: true,
      }),
    ]).start();
  }, [quickDrawerBackdropOpacity, quickDrawerTranslateY]);

  const openQuickMenu = React.useCallback(() => {
    if (isQuickMenuOpen) return;
    setIsQuickMenuOpen(true);
    setIsQuickDrawerMounted(true);
    quickDrawerTranslateY.setValue(quickSheetHiddenOffset);
    quickDrawerBackdropOpacity.setValue(0);
    snapQuickMenuOpen();
  }, [isQuickMenuOpen, quickDrawerBackdropOpacity, quickDrawerTranslateY, quickSheetHiddenOffset, snapQuickMenuOpen]);

  const closeQuickMenu = React.useCallback(() => {
    if (!isQuickDrawerMounted) {
      setIsQuickMenuOpen(false);
      return;
    }

    Animated.parallel([
      Animated.timing(quickDrawerTranslateY, {
        toValue: quickSheetHiddenOffset,
        duration: 220,
        useNativeDriver: true,
      }),
      Animated.timing(quickDrawerBackdropOpacity, {
        toValue: 0,
        duration: 200,
        useNativeDriver: true,
      }),
    ]).start(({ finished }) => {
      if (finished) {
        setIsQuickMenuOpen(false);
        setIsQuickDrawerMounted(false);
      }
    });
  }, [isQuickDrawerMounted, quickDrawerBackdropOpacity, quickDrawerTranslateY, quickSheetHiddenOffset]);

  const openHomeSection = React.useCallback((section?: string) => {
    setSearchResultsQuery(null);
    setSelectedProduct(null);
    setSelectedBoutique(null);
    setChatInitialBoutique(null);
    setChatInitialConversation(null);
    setShowConversations(false);
    setShowNotifications(false);
    setHomeNavMode(section === "Magasin" ? "categories" : "home");
    setHomeForceSection(section ?? null);
    setActive("home");
    closeQuickMenu();
  }, [closeQuickMenu]);

  const openConversationsShortcut = React.useCallback(() => {
    setSelectedProduct(null);
    setSelectedBoutique(null);
    setChatInitialBoutique(null);
    setChatInitialConversation(null);
    setHomeNavMode("home");
    setHomeForceSection(null);
    setActive("home");
    setShowNotifications(false);
    setShowConversations(true);
    closeQuickMenu();
  }, [closeQuickMenu]);

  const openNotificationsShortcut = React.useCallback(() => {
    setSelectedProduct(null);
    setSelectedBoutique(null);
    setChatInitialBoutique(null);
    setChatInitialConversation(null);
    setHomeNavMode("home");
    setHomeForceSection(null);
    setShowConversations(false);
    setShowNotifications(true);
    closeQuickMenu();
  }, [closeQuickMenu, user?.type_user]);

  const openTabShortcut = React.useCallback((nextTab: TabKey) => {
    handleTabChange(nextTab);
    closeQuickMenu();
  }, [closeQuickMenu, handleTabChange]);

  const openAuthShortcut = React.useCallback(
    (preset?: { mode?: "login" | "signup"; role?: "client" | "vendor" }) => {
      setAuthInitialMode(preset?.mode ?? "login");
      setAuthInitialAccountRole(preset?.role ?? "client");
      handleTabChange("auth");
      closeQuickMenu();
    },
    [closeQuickMenu, handleTabChange]
  );

  const openCartShortcut = React.useCallback(() => {
    if (!user) {
      openAuthShortcut({ mode: "login", role: "client" });
      return;
    }
    if (user.type_user === "fournisseur" && user.buyer_mode !== true) {
      handleTabChange("auth");
      return;
    }
    handleTabChange("cart");
  }, [handleTabChange, openAuthShortcut, user]);

  const openFavoritesShortcut = React.useCallback(() => {
    if (!user) {
      openAuthShortcut({ mode: "login", role: "client" });
      return;
    }
    setShowFavorites(true);
  }, [openAuthShortcut, user]);

  // Écran ponctuel affiché par-dessus les onglets (null : on montre l'onglet actif).
  const overlay = useMemo(() => {
    if (legalScreen === "privacy") {
      return <PrivacyPolicyScreen onBack={() => setLegalScreen(null)} />;
    }
    if (legalScreen === "terms") {
      return <TermsScreen onBack={() => setLegalScreen(null)} />;
    }
    if (legalScreen === "deleteAccount") {
      return <DeleteAccountScreen onBack={() => setLegalScreen(null)} />;
    }
    if (selectedProduct) {
      return (
        <ProductScreen
          product={selectedProduct}
          onBack={handleCloseProduct}
          onNavigateTab={handleTabChange}
          onAddToCart={onAddToCart}
          onOpenCart={openCartShortcut}
          onOpenProduct={(p: Product) => openProduct(p)}
          cartCount={cartCount}
          onOpenBoutique={(b) => { productOriginRef.current = null; setSelectedProduct(null); setSelectedBoutique(b as any); }}
          onContactSeller={(b) => { productOriginRef.current = null; setSelectedProduct(null); setChatInitialBoutique({ id: String(b.id), name: b.name } as any); setShowConversations(true); }}
          onLogin={() => openAuthShortcut({ mode: "login", role: "client" })}
          onOpenNotifications={() => { productOriginRef.current = null; setSelectedProduct(null); openNotificationsShortcut(); }}
        />
      );
    }
    if (searchResultsQuery) {
      return (
        <SearchResultsScreen
          initialQuery={searchResultsQuery}
          onBack={() => setSearchResultsQuery(null)}
          onOpenProduct={(product) => openProduct(product)}
          onOpenBoutique={(b) => { setSearchResultsQuery(null); setSelectedBoutique(b as any); }}
          onOpenLive={() => { setSearchResultsQuery(null); setLiveMode("client"); setActive("live"); }}
          onOpenAssistant={(question) => { setAssistantQuestion(question); setShowAssistant(true); }}
        />
      );
    }
    if (showNotifications) {
      if (user?.type_user === "fournisseur") {
        return <VendorNotificationCenter onClose={() => setShowNotifications(false)} onOpenDashboard={() => setActive("dashboard")} />;
      }
      return (
        <NotificationsScreen
          onBack={() => setShowNotifications(false)}
          onOpenConversations={() => {
            setShowNotifications(false);
            setChatInitialConversation(null);
            setShowConversations(true);
          }}
          onOpenConversation={(target) => {
            setShowNotifications(false);
            setChatInitialBoutique(null);
            setChatInitialConversation(target);
            setShowConversations(true);
          }}
        />
      );
    }
    if (showFavorites) {
      return (
        <FavoritesScreen
          onBack={() => setShowFavorites(false)}
          onLogin={() => { setShowFavorites(false); openAuthShortcut({ mode: "login", role: "client" }); }}
          onOpenProduct={(p) => openProduct(p)}
          onAddToCart={onAddToCart}
        />
      );
    }
    if (showConversations) {
      return (
        <ConversationsScreen
          onBack={() => { setShowConversations(false); setChatInitialBoutique(null); setChatInitialConversation(null); }}
          onOpenConversation={(b) => {
            setShowConversations(false);
            setChatInitialBoutique(null);
            setChatInitialConversation(null);
            setSelectedBoutique({ ...b, openChatAsPage: true, openChatOnMount: true });
          }}
          initialBoutique={chatInitialBoutique ?? undefined}
          initialConversation={chatInitialConversation ?? undefined}
        />
      );
    }
    if (selectedBoutique) {
      return (
        <BoutiqueScreen
          boutique={selectedBoutique}
          onBack={() => {
            setSelectedBoutique(null);
            setActive("home");
            setHomeNavMode("categories");
            setHomeForceSection("Magasin");
          }}
          onOpenProduct={(p) => openProduct(p)}
          onOpenConversations={(b) => {
            if (b) {
              setSelectedBoutique(null);
              setChatInitialBoutique(b);
              setChatInitialConversation(null);
              setShowConversations(true);
            } else {
              setShowConversations(true);
            }
          }}
          onLogin={() => openAuthShortcut({ mode: "login", role: "client" })}
        />
      );
    }
    return null;
  }, [active, activeVendorLiveId, cartCount, onAddToCart, onClearCart, selectedProduct, selectedBoutique, showConversations, showNotifications, showFavorites, chatInitialBoutique, chatInitialConversation, openNotificationsShortcut, openCartShortcut, openFavoritesShortcut, user, homeForceSection, handleCloseProduct, handleTabChange, themeMode, toggleMode, homeSearch, languageLabel, homeUnreadMessagesCount, unreadNotificationsCount, unreadMessagesCount, openHomeSection, authInitialMode, authInitialAccountRole, legalScreen, searchResultsQuery, categoriesFocusId]);

  // Contenu d'un onglet (appelé pour l'onglet actif et pour les onglets gardés en mémoire).
  const renderTab = (tab: typeof active) => {
    switch (tab) {
      case "home":
        if (homeForceSection === "Magasin") {
          return (
            <StoresScreen
              notificationCount={unreadNotificationsCount + unreadMessagesCount}
              onOpenNotifications={openNotificationsShortcut}
              onOpenBoutique={(b) => setSelectedBoutique(b)}
              onOpenProduct={(p) => openProduct(p)}
              onBack={() => setHomeForceSection(null)}
            />
          );
        }
        if (homeForceSection) {
          return (
            <HomeScreen
              onAddToCart={onAddToCart}
              cartCount={cartCount}
              onOpenCart={openCartShortcut}
              onOpenProduct={(p) => openProduct(p)}
              onOpenBoutique={(b) => setSelectedBoutique(b)}
              onOpenConversations={() => setShowConversations(true)}
              onOpenLive={() => { setLiveMode("client"); setActive("live"); }}
              onUnreadMessagesCountChange={setHomeUnreadMessagesCount}
              forceSection={homeForceSection as any}
            />
          );
        }
        return (
          <OngleHomeLanding
            themeMode={themeMode}
            search={homeSearch}
            languageLabel={languageLabel}
            notificationCount={unreadNotificationsCount + unreadMessagesCount}
            cartCount={cartCount}
            onSearchChange={setHomeSearch}
            onSubmitSearch={(query) => {
              const normalized = query.trim();
              if (normalized.length >= 2) setSearchResultsQuery(normalized);
            }}
            onOpenLanguage={() => setIsLangOpen(true)}
            onToggleTheme={toggleMode}
            onOpenNotifications={openNotificationsShortcut}
            onOpenCart={openCartShortcut}
            onOpenStores={() => openHomeSection("Magasin")}
            onOpenFavorites={openFavoritesShortcut}
            onOpenSuppliers={() => openHomeSection("Fournisseurs")}
            onOpenConversations={openConversationsShortcut}
            onOpenLive={() => { setLiveMode("client"); setActive("live"); }}
            onAddToCart={onAddToCart}
            onOpenProduct={(p) => openProduct(p)}
            onOpenBoutique={(b) => setSelectedBoutique(b)}
            onOpenAssistant={(question) => { setAssistantQuestion(question); setShowAssistant(true); }}
            onOpenCategories={(categoryId) => {
              setCategoriesFocusId(categoryId ?? null);
              handleTabChange("categories");
            }}
          />
        );
      case "categories":
        return (
          <CategoriesScreen
            initialCategoryId={categoriesFocusId}
            notificationCount={unreadNotificationsCount + unreadMessagesCount}
            onOpenNotifications={openNotificationsShortcut}
            onOpenProduct={(p) => openProduct(p)}
            onSubmitSearch={(query) => setSearchResultsQuery(query)}
          />
        );
      case "live":
        if (liveMode === "vendor") {
          return (
            <VendorLiveScreen
              liveId={activeVendorLiveId}
              onEndLive={() => {
                setActiveVendorLiveId(null);
                setLiveMode("client");
                setActive("dashboard");
              }}
            />
          );
        }
        return (
          <LiveScreen
            cartCount={cartCount}
            onAddToCart={onAddToCart}
            onClearCart={onClearCart}
            onLogin={() => openAuthShortcut({ mode: "login", role: "client" })}
            onOpenBoutique={(b) => setSelectedBoutique(b as any)}
            onBack={() => setActive(lastNonLiveTabRef.current)}
          />
        );
      case "auth":
        if (user && user.type_user === "admin") {
          return <AdminDashboardScreen />;
        }
        return user ? (
          <ProfileScreen
            onOpenDashboard={() => setActive("dashboard")}
            onOpenCart={openCartShortcut}
            onOpenNotifications={openNotificationsShortcut}
            onOpenMessages={openConversationsShortcut}
            onOpenPrivacy={() => setLegalScreen("privacy")}
            onOpenTerms={() => setLegalScreen("terms")}
            onOpenDeleteAccount={() => setLegalScreen("deleteAccount")}
          />
        ) : (
          <AuthScreen
            onClose={() => setActive(lastNonAuthTabRef.current)}
            onAuthenticated={(role) => setActive(role === "fournisseur" ? "dashboard" : "auth")}
            initialMode={authInitialMode}
            initialAccountRole={authInitialAccountRole}
          />
        );
      case "cart":
        return <CartScreen cartCount={cartCount} onClearCart={onClearCart} onBack={() => setActive("home")} onLogin={() => openAuthShortcut({ mode: "login", role: "client" })} onOpenShopChat={(b) => { setChatInitialConversation(null); setChatInitialBoutique({ id: String(b.id), name: b.name } as any); setShowConversations(true); }} />;
      case "dashboard":
        if (user && user.type_user === "admin") {
          return <AdminDashboardScreen />;
        }
        return user && user.type_user === "fournisseur" ? (
          <DashboardScreen
            onOpenMessages={() => {
              setChatInitialConversation(null);
              setShowConversations(true);
            }}
            onOpenConversation={(target) => {
              setChatInitialConversation(target);
              setShowConversations(true);
            }}
            onOpenLive={(liveId) => {
              setActiveVendorLiveId(liveId ?? null);
              setLiveMode("vendor");
              setActive("live");
            }}
          />
        ) : (
          <HomeScreen
            onAddToCart={onAddToCart}
            cartCount={cartCount}
            onOpenCart={openCartShortcut}
            onOpenProduct={(p) => openProduct(p)}
            onOpenBoutique={(b) => setSelectedBoutique(b)}
            onOpenConversations={() => setShowConversations(true)}
            onOpenLive={() => { setLiveMode("client"); setActive("live"); }}
            onUnreadMessagesCountChange={setHomeUnreadMessagesCount}
          />
        );
      default:
        return null;
    }
  };


  // Reset homeForceSection after HomeScreen is rendered
  React.useEffect(() => {
    if (active === "home" && homeForceSection && homeForceSection !== "Magasin") {
      setHomeForceSection(null);
    }
  }, [active, homeForceSection]);

  const quickActions = useMemo<QuickAction[]>(() => {
    return [
      {
        key: "qa-assistant",
        label: "Assistant IA",
        hint: "Conseil d'achat intelligent",
        iconName: "sparkles-outline",
        accent: ["#141414", "#C8441A"],
        badgeText: "IA",
        onPress: () => {
          closeQuickMenu();
          setShowAssistant(true);
        },
      },
      {
        key: "qa-orders",
        label: "Suivi commandes",
        hint: "Statut de mes colis",
        iconName: "cube-outline",
        accent: ["#1A1426", "#4A2B5F"],
        onPress: () => openHomeSection("Suivi de la commande"),
      },
      {
        key: "qa-suppliers",
        label: "FOURNISSEURS",
        hint: "Partenaires vérifiés",
        iconName: "business-outline",
        accent: ["#151D29", "#2D3E57"],
        onPress: () => openHomeSection("Fournisseurs"),
      },
      {
        key: "qa-faq",
        label: "FAQs",
        hint: "Questions fréquentes",
        iconName: "help-circle-outline",
        accent: ["#161B28", "#374151"],
        onPress: () => openHomeSection("FAQs"),
      },
      {
        key: "qa-support",
        label: "SUPPORT",
        hint: "Assistance et contact",
        iconName: "headset-outline",
        accent: ["#171C29", "#32455C"],
        onPress: () => openHomeSection("Support"),
      },
      {
        key: "qa-vendor",
        label: "Devenez vendeur",
        hint: "Créer votre espace boutique",
        iconName: "storefront-outline",
        accent: ["#201627", "#4A2B5F"],
        onPress: () => openAuthShortcut({ mode: "signup", role: "vendor" }),
      },
      {
        key: "qa-about",
        label: "À propos de nous",
        hint: "Découvrir la marque",
        iconName: "information-circle-outline",
        accent: ["#17202A", "#35506B"],
        onPress: () => openHomeSection("À propos"),
      },
      {
        key: "qa-help",
        label: "Besoin d'aide",
        hint: "Centre d'aide visible",
        iconName: "help-buoy-outline",
        accent: ["#171D29", "#2E5161"],
        onPress: () => openHomeSection("Aide"),
      },
    ];
  }, [openAuthShortcut, openHomeSection, closeQuickMenu]);

  const quickSheetPanResponder = useMemo(
    () =>
      PanResponder.create({
        onMoveShouldSetPanResponder: (_, gestureState) =>
          Math.abs(gestureState.dy) > 6 && Math.abs(gestureState.dy) > Math.abs(gestureState.dx),
        onPanResponderGrant: () => {
          quickDrawerTranslateY.stopAnimation();
          quickDrawerBackdropOpacity.stopAnimation();
        },
        onPanResponderMove: (_, gestureState) => {
          const upwardOffset = Math.min(0, gestureState.dy) * 0.14;
          const downwardOffset = Math.max(0, gestureState.dy);
          const nextOffset = Math.max(-18, Math.min(quickSheetHiddenOffset, upwardOffset + downwardOffset));
          quickDrawerTranslateY.setValue(nextOffset);
          const closedRatio = Math.max(0, Math.min(1, Math.max(0, nextOffset) / quickSheetHiddenOffset));
          quickDrawerBackdropOpacity.setValue(1 - closedRatio);
        },
        onPanResponderRelease: (_, gestureState) => {
          if (gestureState.dy > 72 || gestureState.vy > 0.85) {
            closeQuickMenu();
            return;
          }
          snapQuickMenuOpen();
        },
        onPanResponderTerminate: () => {
          snapQuickMenuOpen();
        },
      }),
    [closeQuickMenu, quickDrawerBackdropOpacity, quickDrawerTranslateY, quickSheetHiddenOffset, snapQuickMenuOpen]
  );

  const navButtons = useMemo(
    () => [
      {
        key: "home",
        label: "Accueil",
        iconName: (active === "home" && !showConversations ? "home" : "home-outline") as keyof typeof Ionicons.glyphMap,
        active: active === "home" && !showConversations && homeNavMode === "home",
        badgeCount: undefined as number | undefined,
        onPress: () => openHomeSection(),
      },
      {
        key: "categories",
        label: "Catégories",
        iconName: (active === "categories" ? "grid" : "grid-outline") as keyof typeof Ionicons.glyphMap,
        active: active === "categories",
        badgeCount: undefined as number | undefined,
        onPress: () => {
          setCategoriesFocusId(null);
          openTabShortcut("categories");
        },
      },
      {
        key: "live",
        label: "Live",
        iconName: (active === "live" ? "radio" : "radio-outline") as keyof typeof Ionicons.glyphMap,
        active: active === "live",
        badgeCount: undefined as number | undefined,
        onPress: () => openTabShortcut("live"),
      },
      {
        key: "cart",
        label: "Panier",
        iconName: (active === "cart" ? "bag-handle" : "bag-handle-outline") as keyof typeof Ionicons.glyphMap,
        active: active === "cart",
        badgeCount: cartCount > 0 ? cartCount : undefined,
        onPress: openCartShortcut,
      },
      {
        key: "account",
        label: "Compte",
        iconName: ((active === "auth" || active === "dashboard") ? "person" : "person-outline") as keyof typeof Ionicons.glyphMap,
        active: active === "auth" || active === "dashboard",
        badgeCount: undefined as number | undefined,
        onPress: () => openAuthShortcut({ mode: "login", role: "client" }),
      },
    ],
    [active, homeNavMode, openAuthShortcut, openCartShortcut, openHomeSection, openTabShortcut, showConversations, cartCount]
  );

  const hideTabBarForLive = active === "live";
  const hideTabBarForAuth = active === "auth" && !user;
  const hideTabBarForOverlay = showConversations || showNotifications || showFavorites || Boolean(selectedProduct);
  const showTabBar = !hideTabBarForLive && !hideTabBarForAuth && !hideTabBarForOverlay;
  const isHomeLanding = active === "home" && !homeForceSection && !selectedBoutique && !selectedProduct
    && !showConversations && !showNotifications && !showFavorites && !searchResultsQuery && !legalScreen;
  // La page boutique gère elle-même la zone du haut : sans cela l'espace sous la barre d'état était compté deux fois.
  const isBoutiqueView = Boolean(selectedBoutique) && !selectedProduct && !showFavorites && !showConversations && !showNotifications && !searchResultsQuery && !legalScreen;
  const rootEdges = hideTabBarForLive || isHomeLanding || isBoutiqueView ? (["left", "right"] as const) : (["top", "left", "right"] as const);
  const contentBottomPadding = hideTabBarForLive || hideTabBarForAuth || hideTabBarForOverlay
    ? 0
    : Math.max(insets.bottom, 4) + CONTENT_BOTTOM_SAFE_GAP;

  useEffect(() => {
    if (active !== "live") {
      lastNonLiveTabRef.current = active;
    }
  }, [active]);

  useEffect(() => {
    if (active !== "auth") {
      lastNonAuthTabRef.current = active;
    }
  }, [active]);

  // Onglets gardés en mémoire une fois visités : retour instantané, sans rechargement ni perte du défilement.
  // Le live (vidéo) et la connexion ne sont jamais gardés.
  const KEEP_ALIVE_TABS = ["home", "categories", "cart", "dashboard"] as const;
  const [visitedTabs, setVisitedTabs] = useState<string[]>([]);
  const keepActive = (KEEP_ALIVE_TABS as readonly string[]).includes(active);
  useEffect(() => {
    if (keepActive && !visitedTabs.includes(active)) setVisitedTabs((cur) => (cur.includes(active) ? cur : [...cur, active]));
  }, [active, keepActive, visitedTabs]);
  // Changement de compte : on repart de zéro (aucun écran d'un autre utilisateur gardé).
  useEffect(() => { setVisitedTabs([]); }, [user?.id]);
  const mountedTabs = keepActive && !visitedTabs.includes(active) ? [...visitedTabs, active] : visitedTabs;
  // Éléments des onglets mémorisés : un simple rafraîchissement (compteurs…) ne redessine pas les onglets cachés.
  const mountedKey = mountedTabs.join("|");
  // eslint-disable-next-line react-hooks/exhaustive-deps
  const tabElements = useMemo(() => mountedTabs.map((tab) => ({ tab, el: renderTab(tab as typeof active) })), [mountedKey, active, activeVendorLiveId, cartCount, onAddToCart, onClearCart, selectedProduct, selectedBoutique, showConversations, showNotifications, showFavorites, chatInitialBoutique, chatInitialConversation, openNotificationsShortcut, openCartShortcut, openFavoritesShortcut, user, homeForceSection, handleCloseProduct, handleTabChange, themeMode, toggleMode, homeSearch, languageLabel, homeUnreadMessagesCount, unreadNotificationsCount, unreadMessagesCount, openHomeSection, authInitialMode, authInitialAccountRole, legalScreen, searchResultsQuery, categoriesFocusId]);

  return (
    <SafeAreaView
      edges={rootEdges}
      style={[
        styles.safe,
        { backgroundColor: hideTabBarForLive || active === "home" || active === "categories" ?(themeMode === "light" ? "#FFFFFF" : "#070B14") : colors.bg },
      ]}
    >
      <View style={[styles.content, { paddingBottom: contentBottomPadding }]}>
        {tabElements.map(({ tab, el }) => (
          <View key={tab} style={{ flex: 1, display: !overlay && active === tab ? "flex" : "none" }}>
            {el}
          </View>
        ))}
        {!overlay && !keepActive ? renderTab(active) : null}
        {overlay}
      </View>

      {showTabBar ? (
        <View style={[styles.tabBarShell, { paddingBottom: Math.max(insets.bottom, 0) }]}>
          <View style={styles.tabBar}>
            {navButtons.map((tab) => (
              <TabButton
                key={tab.key}
                featured={tab.key === "live"}
                label={tab.label}
                iconName={tab.iconName}
                active={tab.active}
                onPress={tab.onPress}
                badgeCount={tab.badgeCount}
                isDark={themeMode !== "light"}
                styles={styles}
              />
            ))}
          </View>
        </View>
      ) : null}

      <Modal visible={isQuickDrawerMounted} transparent animationType="none" onRequestClose={closeQuickMenu}>
        <View style={styles.quickDrawerOverlay}>
          <Animated.View style={[styles.quickDrawerBackdrop, { opacity: quickDrawerBackdropOpacity }]}>
            <Pressable style={StyleSheet.absoluteFillObject} onPress={closeQuickMenu} />
          </Animated.View>

          <Animated.View
            style={[
              styles.quickDrawerPanel,
              {
                height: QUICK_SHEET_HEIGHT,
                left: 22,
                right: 22,
                bottom: Math.max(insets.bottom, 8) + FLOATING_NAV_CLEARANCE,
                paddingBottom: 14,
                transform: [{ translateY: quickDrawerTranslateY }],
              },
            ]}
          >
            <View style={styles.quickDrawerGrabberZone} {...quickSheetPanResponder.panHandlers}>
              <View style={styles.quickDrawerGrabber} />
            </View>

            <View style={styles.quickDrawerHeaderRow}>
              <View style={styles.quickDrawerBrandBadge}>
                <Ionicons name="apps" size={18} color="#FFFFFF" />
              </View>

              <View style={styles.quickDrawerHeaderCopy}>
                <Text style={styles.quickDrawerEyebrow}>MENU</Text>
                <Text style={styles.quickDrawerTitle}>Accès direct</Text>
                <Text style={styles.quickDrawerSubtitle}>Boutique, live, panier et compte en un geste.</Text>
              </View>

              <Pressable accessibilityRole="button" accessibilityLabel="Fermer le menu" onPress={closeQuickMenu} style={styles.quickDrawerCloseBtn}>
                <Ionicons name="close" size={18} color="rgba(255,255,255,0.92)" />
              </Pressable>
            </View>

            <ScrollView
              style={{ flex: 1, marginTop: 12 }}
              contentContainerStyle={styles.quickDrawerList}
              showsVerticalScrollIndicator={false}
            >
              {quickActions.map((action) => (
                <QuickActionRow key={action.key} action={action} styles={styles} />
              ))}
            </ScrollView>
          </Animated.View>
        </View>
      </Modal>

      {showTabBar && !selectedProduct && !showAssistant && active !== "dashboard" && user?.type_user !== "fournisseur" && !(active === "home" && !homeForceSection && !selectedBoutique) ? (
        <Pressable
          accessibilityRole="button"
          accessibilityLabel="Assistant d'achat IA"
          onPress={() => setShowAssistant(true)}
          style={[styles.assistantFab, { bottom: Math.max(insets.bottom, 8) + FLOATING_NAV_CLEARANCE + 56 }]}
        >
          <LinearGradient
            colors={["#141414", "#2A2A2A"]}
            start={{ x: 0, y: 0 }}
            end={{ x: 1, y: 1 }}
            style={styles.assistantFabGradient}
          >
            <Ionicons name="sparkles" size={20} color="#FFFFFF" />
          </LinearGradient>
          <View style={styles.assistantFabLabelWrap}>
            <Text style={styles.assistantFabLabel}>IA</Text>
          </View>
        </Pressable>
      ) : null}

      <Modal visible={showAssistant} animationType="slide" onRequestClose={() => setShowAssistant(false)}>
        <AssistantScreen
          key={assistantQuestion ?? "open"}
          initialQuery={assistantQuestion}
          onClose={() => { setShowAssistant(false); setAssistantQuestion(undefined); }}
          onOpenProduct={(p) => {
            setShowAssistant(false);
            openProduct(p);
          }}
        />
      </Modal>

      {false && showTabBar && !selectedProduct ? (
        <Pressable
          accessibilityRole="button"
          accessibilityLabel="Toutes les catégories"
          onPress={() => setIsCategoriesOpen(true)}
          style={[styles.categoriesFab, { bottom: Math.max(insets.bottom, 8) + FLOATING_NAV_CLEARANCE - 8 }]}
        >
          <LinearGradient
            colors={["#C8441A", "#C8441A", "#C8441A"]}
            start={{ x: 0, y: 0 }}
            end={{ x: 1, y: 1 }}
            style={styles.categoriesFabGradient}
          >
            <Ionicons name="apps" size={14} color="#FFFFFF" />
          </LinearGradient>
          <View style={styles.categoriesFabLabelWrap}>
            <Text style={styles.categoriesFabLabel}>Catégories</Text>
          </View>
        </Pressable>
      ) : null}

      <CategoriesPanel
        visible={isCategoriesOpen}
        onClose={() => setIsCategoriesOpen(false)}
        onSelectSubcategory={(g) => {
          setIsCategoriesOpen(false);
          openHomeSection(g.title);
        }}
        onOpenVendor={() => {
          setIsCategoriesOpen(false);
          openAuthShortcut({ mode: "signup", role: "vendor" });
        }}
      />

      <Modal visible={isLangOpen} transparent animationType="fade" onRequestClose={() => setIsLangOpen(false)}>
        <Pressable style={styles.langBackdrop} onPress={() => setIsLangOpen(false)}>
          <Pressable style={styles.langSheet} onPress={() => {}}>
            <Text style={styles.langTitle}>{t("common.language")}</Text>
            {(Object.keys(languageMeta) as LanguageCode[]).map((code) => {
              const meta = languageMeta[code];
              const isActive = code === language;
              return (
                <Pressable
                  key={code}
                  accessibilityRole="button"
                  onPress={() => {
                    setLanguage(code);
                    setIsLangOpen(false);
                  }}
                  style={[styles.langRow, isActive && styles.langRowActive]}
                >
                  <View style={styles.langChip}><Text style={styles.langChipText}>{meta.short}</Text></View>
                  <Text style={styles.langName}>{meta.name}</Text>
                  {isActive ? <Ionicons name="checkmark-circle" size={18} color="#C8441A" /> : null}
                </Pressable>
              );
            })}
          </Pressable>
        </Pressable>
      </Modal>
    </SafeAreaView>
  );
}

type TabButtonProps = {
  label: string;
  iconName: keyof typeof Ionicons.glyphMap;
  active: boolean;
  onPress: () => void;
  badgeCount?: number;
  isDark: boolean;
  styles: ReturnType<typeof makeStyles>;
  featured?: boolean;
};

function TabButton({ label, iconName, active, onPress, badgeCount, isDark, styles, featured }: TabButtonProps) {
  const iconColor = active
    ? (isDark ? "#FFFFFF" : "#1A1A1A")
    : (isDark ? "#8A8A96" : "#9E9EA8");
  if (featured) {
    return (
      <Pressable
        accessibilityRole="tab"
        accessibilityLabel={label}
        accessibilityState={{ selected: active }}
        onPress={onPress}
        style={styles.tabBtn}
      >
        <View style={styles.tabFeatured}>
          <Ionicons name="radio-outline" size={24} color={isDark ? "#141414" : "#FFFFFF"} />
          <View style={styles.tabFeaturedDot} />
        </View>
        <Text numberOfLines={1} style={[styles.tabLabel, styles.tabLabelActive]}>
          {label}
        </Text>
      </Pressable>
    );
  }
  return (
    <Pressable
      accessibilityRole="tab"
      accessibilityLabel={label}
      accessibilityState={{ selected: active }}
      onPress={onPress}
      style={styles.tabBtn}
    >
      <View style={[styles.tabIndicator, active ? styles.tabIndicatorActive : null]} />
      <View style={styles.tabIconWrap}>
        <Ionicons name={iconName} size={22} color={iconColor} />
        {badgeCount != null && badgeCount > 0 ? (
          <View style={styles.badge}>
            <Text style={styles.badgeText}>{badgeCount > 99 ? "99+" : String(badgeCount)}</Text>
          </View>
        ) : null}
      </View>
      <Text numberOfLines={1} style={[styles.tabLabel, active ? styles.tabLabelActive : null]}>
        {label}
      </Text>
    </Pressable>
  );
}

function QuickActionRow({ action, styles }: { action: QuickAction; styles: ReturnType<typeof makeStyles> }) {
  return (
    <Pressable accessibilityRole="button" accessibilityLabel={action.label} onPress={action.onPress} style={styles.quickDrawerRow}>
      <LinearGradient colors={action.accent} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.quickDrawerRowIcon}>
        <Ionicons name={action.iconName} size={18} color="#F8FAFC" />
        {action.badgeText ? (
          <View style={styles.quickDrawerRowBadge}>
            <Text style={styles.quickDrawerRowBadgeText}>{action.badgeText}</Text>
          </View>
        ) : null}
      </LinearGradient>

      <View style={styles.quickDrawerRowCopy}>
        <Text style={styles.quickDrawerRowLabel}>{action.label}</Text>
        <Text style={styles.quickDrawerRowHint}>{action.hint}</Text>
      </View>
    </Pressable>
  );
}

function makeStyles(colors: AppColors, themeMode: string) {
  const isDark = themeMode !== "light";
  return StyleSheet.create({
  safe: { flex: 1 },
  content: { flex: 1 },

  tabBarShell: {
    position: "absolute",
    left: 0,
    right: 0,
    bottom: 0,
    backgroundColor: isDark ? "#101018" : "#FFFFFF",
    borderTopWidth: StyleSheet.hairlineWidth,
    borderTopColor: isDark ? "#22222C" : "rgba(0,0,0,0.10)",
  },
  // Legacy quickMenu placeholder — kept for quickDrawer modal styles below
  quickMenuFabAura: {
    position: "absolute",
    top: 6,
    right: 6,
    bottom: 6,
    left: 6,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.14)",
    backgroundColor: "rgba(255,255,255,0.035)",
  },
  quickMenuLabel: { color: "#F8FAFC", fontSize: 9, fontWeight: "900", marginTop: 3, letterSpacing: 0 },
  liveBackFab: {
    position: "absolute",
    right: 18,
    width: 52,
    height: 52,
    borderRadius: 26,
    shadowColor: "#000",
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.2,
    shadowRadius: 10,
    elevation: 8,
    overflow: "hidden",
  },
  liveBackFabGradient: {
    flex: 1,
    alignItems: "center",
    justifyContent: "center",
    borderRadius: 26,
    borderWidth: 1,
    borderColor: "rgba(19,42,54,0.10)",
  },
  tabBar: {
    flexDirection: "row",
    height: 56,
  },
  tabBtn: {
    flex: 1,
    alignItems: "center",
    justifyContent: "center",
    paddingTop: 2,
    gap: 3,
  },
  tabIndicator: {
    position: "absolute",
    top: 0,
    width: 28,
    height: 2,
    borderRadius: 1,
    backgroundColor: "transparent",
  },
  tabIndicatorActive: {
    backgroundColor: isDark ? "#FFFFFF" : "#141414",
  },
  tabFeatured: {
    width: 58,
    height: 58,
    borderRadius: 29,
    marginTop: -26,
    backgroundColor: isDark ? "#F4F4F5" : "#141414",
    alignItems: "center",
    justifyContent: "center",
    borderWidth: 4,
    borderColor: isDark ? "#101018" : "#FFFFFF",
    shadowColor: "#000",
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.16,
    shadowRadius: 8,
    elevation: 6,
  },
  tabFeaturedDot: {
    position: "absolute",
    top: 8,
    right: 9,
    width: 9,
    height: 9,
    borderRadius: 5,
    backgroundColor: "#D92D20",
    borderWidth: 1.5,
    borderColor: isDark ? "#F4F4F5" : "#141414",
  },
  tabIconWrap: {
    position: "relative",
    alignItems: "center",
    justifyContent: "center",
  },
  tabLabel: {
    color: isDark ? "#8A8A96" : "#9E9EA8",
    fontSize: 10,
    fontWeight: "400",
    textAlign: "center",
    maxWidth: 60,
  },
  tabLabelActive: {
    color: isDark ? "#FFFFFF" : "#1A1A1A",
    fontWeight: "700",
  },
  badge: {
    position: "absolute",
    right: -6,
    top: -4,
    minWidth: 16,
    height: 16,
    paddingHorizontal: 3,
    borderRadius: 8,
    backgroundColor: "#E4572E",
    alignItems: "center",
    justifyContent: "center",
    borderWidth: 1,
    borderColor: isDark ? "#101018" : "#FFFFFF",
  },
  badgeText: { color: colors.textOnDark, fontSize: 8, fontWeight: "900" },
  quickDrawerOverlay: {
    flex: 1,
    justifyContent: "flex-end",
  },
  quickDrawerBackdrop: {
    ...StyleSheet.absoluteFillObject,
    backgroundColor: "rgba(4,6,10,0.24)",
  },
  quickDrawerPanel: {
    position: "absolute",
    paddingHorizontal: 14,
    paddingTop: 8,
    backgroundColor: "rgba(11,17,24,0.98)",
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.12)",
    borderRadius: 24,
    shadowColor: "#000",
    shadowOffset: { width: 0, height: 10 },
    shadowOpacity: 0.16,
    shadowRadius: 14,
    elevation: 14,
    overflow: "hidden",
  },
  quickDrawerGrabberZone: {
    alignItems: "center",
    paddingTop: 4,
    paddingBottom: 8,
  },
  quickDrawerGrabber: {
    width: 36,
    height: 4,
    borderRadius: 999,
    backgroundColor: "rgba(255,255,255,0.26)",
  },
  quickDrawerHeaderRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
  },
  quickDrawerBrandBadge: {
    width: 38,
    height: 38,
    borderRadius: 13,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(212,160,23,0.18)",
  },
  quickDrawerHeaderCopy: {
    flex: 1,
  },
  quickDrawerEyebrow: {
    color: "#C7A35A",
    fontSize: 10,
    fontWeight: "900",
    letterSpacing: 1.4,
  },
  quickDrawerTitle: {
    color: "#FFFFFF",
    fontSize: 15,
    lineHeight: 18,
    fontWeight: "900",
    marginTop: 3,
  },
  quickDrawerSubtitle: {
    color: "rgba(255,255,255,0.58)",
    fontSize: 9.5,
    lineHeight: 12,
    fontWeight: "600",
    marginTop: 4,
  },
  quickDrawerCloseBtn: {
    width: 30,
    height: 30,
    borderRadius: 11,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(255,255,255,0.06)",
  },
  quickDrawerList: {
    flexDirection: "row",
    flexWrap: "wrap",
    columnGap: 10,
    rowGap: 10,
    paddingBottom: 8,
  },
  quickDrawerRow: {
    width: "48%",
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "flex-start",
    gap: 8,
    borderRadius: 14,
    paddingHorizontal: 10,
    paddingVertical: 10,
    backgroundColor: "rgba(148,163,184,0.06)",
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.12)",
    overflow: "hidden",
  },
  quickDrawerRowIcon: {
    width: 34,
    height: 34,
    borderRadius: 13,
    alignItems: "center",
    justifyContent: "center",
    position: "relative",
  },
  quickDrawerRowBadge: {
    position: "absolute",
    right: -5,
    top: -5,
    minWidth: 18,
    height: 18,
    borderRadius: 9,
    paddingHorizontal: 4,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "#FFFFFF",
  },
  quickDrawerRowBadgeText: {
    color: colors.headerTop,
    fontSize: 9,
    fontWeight: "900",
  },
  quickDrawerRowCopy: {
    flex: 1,
    alignItems: "flex-start",
  },
  quickDrawerRowLabel: {
    color: "#F8FAFC",
    fontSize: 12,
    fontWeight: "900",
    textAlign: "left",
  },
  quickDrawerRowHint: {
    color: "#94A3B8",
    fontSize: 9.5,
    lineHeight: 12,
    fontWeight: "600",
    marginTop: 2,
    textAlign: "left",
  },
  quickDrawerFooter: {
    paddingTop: 12,
  },
  quickDrawerFooterText: {
    color: "rgba(255,255,255,0.42)",
    fontSize: 11,
    lineHeight: 16,
    fontWeight: "600",
  },
  langBackdrop: { flex: 1, backgroundColor: "rgba(4,6,10,0.55)", alignItems: "center", justifyContent: "center", padding: 24 },
  langSheet: { width: "100%", maxWidth: 360, backgroundColor: "rgba(11,17,24,0.98)", borderRadius: 18, padding: 16, borderWidth: 1, borderColor: "rgba(148,163,184,0.16)" },
  langTitle: { color: "#FFFFFF", fontSize: 14, fontWeight: "900", marginBottom: 12 },
  langRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 10, paddingHorizontal: 10, borderRadius: 12, marginBottom: 4 },
  langRowActive: { backgroundColor: "rgba(200,68,26,0.16)", borderWidth: 1, borderColor: "rgba(200,68,26,0.40)" },
  langChip: { width: 36, height: 28, borderRadius: 8, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(200,68,26,0.20)" },
  langChipText: { color: "#C8441A", fontSize: 11, fontWeight: "900" },
  langName: { color: "#F8FAFC", fontSize: 12.5, fontWeight: "800", flex: 1 },
  categoriesFab: {
    position: "absolute",
    right: 14,
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
    paddingRight: 10,
    paddingLeft: 4,
    paddingVertical: 4,
    borderRadius: 999,
    backgroundColor: "rgba(2,6,23,0.66)",
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.20)",
    shadowColor: "#67E8F9",
    shadowOffset: { width: 0, height: 10 },
    shadowOpacity: 0.28,
    shadowRadius: 16,
    elevation: 12,
    zIndex: 9,
  },
  categoriesFabGradient: {
    width: 28,
    height: 28,
    borderRadius: 14,
    alignItems: "center",
    justifyContent: "center",
  },
  categoriesFabLabelWrap: { paddingRight: 2 },
  categoriesFabLabel: { color: "#F8FAFC", fontSize: 9.5, fontWeight: "900", letterSpacing: 0 },
  assistantFab: {
    position: "absolute",
    right: 16,
    width: 52,
    height: 52,
    borderRadius: 26,
    alignItems: "center",
    justifyContent: "center",
    shadowColor: "#000000",
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.25,
    shadowRadius: 16,
    elevation: 14,
    zIndex: 10,
  },
  assistantFabGradient: {
    width: 52,
    height: 52,
    borderRadius: 26,
    alignItems: "center",
    justifyContent: "center",
    borderWidth: 1.5,
    borderColor: "rgba(255,255,255,0.28)",
  },
  assistantFabLabelWrap: {
    position: "absolute",
    top: -3,
    right: -3,
    backgroundColor: "#C8441A",
    borderRadius: 9,
    paddingHorizontal: 5,
    paddingVertical: 1,
    borderWidth: 1.5,
    borderColor: "#FFFFFF",
  },
  assistantFabLabel: { color: "#FFFFFF", fontSize: 8.5, fontWeight: "900", letterSpacing: 0.3 },
  });
}
