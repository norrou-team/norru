import React, { useCallback, useEffect, useMemo, useRef, useState } from "react";
import AsyncStorage from "@react-native-async-storage/async-storage";
import { Ionicons } from "@expo/vector-icons";
import {
  ActivityIndicator,
  Alert,
  Animated,
  Dimensions,
  Image,
  Modal,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";

import { useAuth } from "../auth/AuthContext";
import { useTheme } from "../context/ThemeContext";
import { useI18n } from "../context/I18nContext";
import PublishProductScreen from "./PublishProductScreen";
import MyProductsScreen from "./MyProductsScreen";
import SupportScreen from "./dashboard/SupportScreen";
import AnnouncementScreen from "./dashboard/AnnouncementScreen";
import StartLiveScreen from "./dashboard/StartLiveScreen";
import VendorNotificationsScreen from "./dashboard/VendorNotificationsScreen";
import { useVendorNavigationRequests, useVendorNotifications, type VendorNotificationTarget } from "../api/vendorNotifications";
import type { OrdersFocus } from "./dashboard/OrdersScreen";
import BoutiqueScreen, { type BoutiqueRef } from "./BoutiqueScreen";
import { resolvePhotoUri, VENDOR_FALLBACK_AVATAR } from "../utils/userPhoto";
import { apiGetJson } from "../api/http";
import { endpoints } from "../api/endpoints";
import CreatePromoScreen from "./dashboard/CreatePromoScreen";
import OrdersScreen from "./dashboard/OrdersScreen";
import PromotionsScreen from "./dashboard/PromotionsScreen";
import MarketingScreen from "./dashboard/MarketingScreen";
import VendorCartsScreen from "./dashboard/VendorCartsScreen";
import DeliveryScreen from "./dashboard/DeliveryScreen";
import ReportsScreen from "./dashboard/ReportsScreen";
import ConfigScreen from "./dashboard/ConfigScreen";
import { useRealtimeInbox } from "../hooks/useRealtimeInbox";
import { VendorOverviewPro } from "../components/dashboard/VendorOverviewPro";
import type { ConversationLaunchTarget } from "./ConversationsScreen";

const { width: SCREEN_W } = Dimensions.get("window");

type IconName = keyof typeof Ionicons.glyphMap;

type Kpi = {
  id: string;
  icon: IconName;
  label: string;
  value: string;
  delta: string;
  deltaTone: "up" | "down";
  tint: string;
};

type RealTimeMetric = {
  id: string;
  icon: IconName;
  label: string;
  value: string;
  spark: number[];
};

type FabAction = {
  id: string;
  icon: IconName;
  label: string;
  color: string;
  onPress?: () => void;
};

type HeaderMetricsResponse = {
  success?: boolean;
  error?: string;
  data?: Record<string, number>;
  last_update?: string;
};

type LiveMetricsResponse = {
  success?: boolean;
  error?: string;
  active_users?: number;
  metrics?: Record<string, number>;
  changes?: Record<string, number>;
  recent_counts?: Record<string, number>;
  top_products?: { product_id?: number | string; name?: string; image_url?: string | null; views?: number | string; carts?: number | string; purchases?: number | string; revenue?: number | string }[];
  geo_distribution?: { country?: string; events?: number | string; visitors?: number | string; product_views?: number | string; carts?: number | string }[];
  conversion_rate?: number;
  bounce_rate?: number;
  avg_duration?: number;
  traffic_sources?: { source?: string; sessions?: number | string }[];
  devices?: { device_type?: string; sessions?: number | string }[];
  hourly_trends?: { hour?: number | string; value?: number | string }[];
};

type InsightAlert = {
  type?: "success" | "warning" | "info" | string;
  title?: string;
  message?: string;
};

type InsightsResponse = {
  success?: boolean;
  error?: string;
  alerts?: InsightAlert[];
  insights?: { type?: string; title?: string; value?: string; metric?: string }[];
  goals?: { id?: string; name?: string; target?: number; current?: number; unit?: string }[];
};

const numberValue = (value: unknown) => {
  const numeric = Number(value ?? 0);
  return Number.isFinite(numeric) ? numeric : 0;
};

const formatNumber = (value: unknown) => Math.round(numberValue(value)).toLocaleString("fr-FR");
const formatPercent = (value: unknown) => `${numberValue(value).toFixed(1).replace(".", ",")}%`;
const formatDelta = (value: unknown) => {
  const numeric = numberValue(value);
  if (numeric === 0) return "0% aujourd'hui";
  return `${numeric > 0 ? "+" : ""}${numeric.toFixed(1).replace(".", ",")}% vs hier`;
};
const formatDuration = (seconds: unknown) => {
  const total = Math.max(0, Math.round(numberValue(seconds)));
  const mins = Math.floor(total / 60).toString().padStart(2, "0");
  const secs = (total % 60).toString().padStart(2, "0");
  return `00:${mins}:${secs}`;
};

const eventLabels: Record<string, string> = {
  product_view: "Vues de produit",
  product_views: "Vues de produit",
  page_view: "Pages vues",
  add_to_cart: "Ajouts au panier",
  add_to_carts: "Ajouts au panier",
  purchase: "Achats",
  purchases: "Achats",
  comment: "Commentaires",
  comments: "Commentaires",
  share: "Partages",
  shares: "Partages",
};

export default function DashboardScreen({ onOpenLive, onOpenConversation, onOpenMessages }: { onOpenLive?: (liveId?: number) => void; onOpenConversation?: (target: ConversationLaunchTarget) => void; onOpenMessages?: () => void } = {}) {
  const { user, profile, sessionId, refreshMyBoutique } = useAuth();
  const { mode } = useTheme();
  const { t } = useI18n();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);
  const { unreadMessagesCount } = useRealtimeInbox({ pollMs: 6000, enablePush: false });

  const [fabOpen, setFabOpen] = useState(false);
  const [activeNav, setActiveNav] = useState<string>("overview");
  const [drawerOpen, setDrawerOpen] = useState(false);
  const [publishOpen, setPublishOpen] = useState(false);
  const [productsReload, setProductsReload] = useState(0);
  const [editProductId, setEditProductId] = useState<number | null>(null);
  const [supportOpen, setSupportOpen] = useState(false);
  const [announceOpen, setAnnounceOpen] = useState(false);
  const [liveOpen, setLiveOpen] = useState(false);
  const [promoOpen, setPromoOpen] = useState(false);
  const [promosReload, setPromosReload] = useState(0);
  const [notifsOpen, setNotifsOpen] = useState(false);
  const [boutiqueViewOpen, setBoutiqueViewOpen] = useState(false);
  const [dashboardLoading, setDashboardLoading] = useState(false);
  const [dashboardRefreshing, setDashboardRefreshing] = useState(false);
  const [dashboardError, setDashboardError] = useState<string | null>(null);
  const [headerMetrics, setHeaderMetrics] = useState<Record<string, number>>({});
  const headerMetricsRef = useRef<Record<string, number>>({});
  headerMetricsRef.current = headerMetrics;
  const [liveMetrics, setLiveMetrics] = useState<LiveMetricsResponse | null>(null);
  const [insightsData, setInsightsData] = useState<InsightsResponse | null>(null);
  const fabRotate = useRef(new Animated.Value(0)).current;
  const boutiqueId = numberValue(user?.boutique_id);
  const boutiqueName = user?.nom_boutique || "";
  // Notifications de la boutique (commandes, retraits, abonnés, avis, stock) : pastille de la cloche + centre.
  // 12 s : le vendeur est alerté presque aussitôt qu'un client paie (requête légère, ~50 ms).
  const vendorNotifs = useVendorNotifications(boutiqueId, 12000, { alertPayments: true });
  const unreadNotificationsCount = vendorNotifs.unreadCount;
  const [ordersFocus, setOrdersFocus] = useState<OrdersFocus | null>(null);
  const [productsFocus, setProductsFocus] = useState<{ productId: number; edit?: boolean; nonce: number } | null>(null);
  const openNotificationTarget = (target: VendorNotificationTarget) => {
    setNotifsOpen(false);
    const nonce = Date.now();
    if (target.section === "orders") setOrdersFocus({ paymentId: target.payment_id, scan: !!target.scan, nonce });
    if (target.section === "products" && target.product_id) setProductsFocus({ productId: Number(target.product_id), edit: true, nonce });
    setActiveNav(target.section || "overview");
  };
  useVendorNavigationRequests(openNotificationTarget);

  const displayName =
    profile?.display_name ||
    profile?.full_name ||
    [profile?.firstname, profile?.lastname].filter(Boolean).join(" ") ||
    user?.name ||
    "Nail Pro Paris";

  const avatarUri = resolvePhotoUri(user?.photo || profile?.photo, VENDOR_FALLBACK_AVATAR);

  const myBoutique: BoutiqueRef = {
    id: String(user?.boutique_id ?? "me"),
    name: user?.nom_boutique || displayName || "Ma boutique",
    coverImage: avatarUri,
    rating: numberValue(headerMetrics.avg_rating || headerMetrics.product_avg_rating),
    category: "Boutique fournisseur",
    city: profile?.city || "",
    products: numberValue(headerMetrics.products_count),
  };

  const dashboardQuery = useMemo(() => {
    const params = new URLSearchParams();
    if (boutiqueId > 0) params.set("boutique_id", String(boutiqueId));
    if (boutiqueName) params.set("boutique", boutiqueName);
    return params.toString();
  }, [boutiqueId, boutiqueName]);

  const loadDashboard = useCallback(async (refreshing = false) => {
    if (!boutiqueId) {
      setDashboardError("Aucune boutique active n'est associee a votre compte fournisseur.");
      setHeaderMetrics({});
      setLiveMetrics(null);
      setInsightsData(null);
      return;
    }
    setDashboardError(null);
    if (refreshing) setDashboardRefreshing(true);
    else setDashboardLoading(true);
    try {
      const [headerRes, liveRes, insightsRes] = await Promise.all([
        apiGetJson<HeaderMetricsResponse>(`${endpoints.dashboard.headerMetrics.path}?${dashboardQuery}`, { sessionId, timeoutMs: 10000 }),
        apiGetJson<LiveMetricsResponse>(`${endpoints.dashboard.liveMetrics.path}?${dashboardQuery}`, { sessionId, timeoutMs: 10000 }),
        apiGetJson<InsightsResponse>(`${endpoints.dashboard.insights.path}?${dashboardQuery}`, { sessionId, timeoutMs: 10000 }),
      ]);

      if (headerRes.ok && headerRes.data.success !== false) setHeaderMetrics(headerRes.data.data || {});
      else if (Object.keys(headerMetricsRef.current).length === 0) setHeaderMetrics({});
      if (headerRes.ok && liveRes.ok && insightsRes.ok) {
        void AsyncStorage.setItem(`nouru.vendor.overview.${boutiqueId}`, JSON.stringify({ header: headerRes.data.data || {}, live: liveRes.data, insights: insightsRes.data })).catch(() => undefined);
      }

      if (liveRes.ok && liveRes.data.success !== false) setLiveMetrics(liveRes.data);
      if (insightsRes.ok && insightsRes.data.success !== false) setInsightsData(insightsRes.data);

      const firstError = (!headerRes.ok && headerRes.error) || (!liveRes.ok && liveRes.error) || (!insightsRes.ok && insightsRes.error) || null;
      if (firstError) setDashboardError(firstError);
    } finally {
      setDashboardLoading(false);
      setDashboardRefreshing(false);
    }
  }, [boutiqueId, dashboardQuery, sessionId]);

  useEffect(() => {
    if (user?.type_user === "fournisseur" && !user?.boutique_id) void refreshMyBoutique();
  }, [refreshMyBoutique, user?.boutique_id, user?.type_user]);

  // Chiffres de la dernière visite affichés immédiatement, mis à jour ensuite.
  useEffect(() => {
    if (!boutiqueId) return;
    let alive = true;
    AsyncStorage.getItem(`nouru.vendor.overview.${boutiqueId}`)
      .then((raw) => {
        if (!alive || !raw) return;
        try {
          const cached = JSON.parse(raw);
          setHeaderMetrics((current) => (Object.keys(current).length ? current : cached.header || {}));
          setLiveMetrics((current) => current ?? cached.live ?? null);
          setInsightsData((current) => current ?? cached.insights ?? null);
        } catch { /* cache illisible */ }
      })
      .catch(() => undefined);
    return () => { alive = false; };
  }, [boutiqueId]);

  useEffect(() => {
    void loadDashboard(false);
  }, [loadDashboard]);

  const toggleFab = () => {
    Animated.spring(fabRotate, {
      toValue: fabOpen ? 0 : 1,
      friction: 6,
      useNativeDriver: true,
    }).start();
    setFabOpen((v) => !v);
  };

  const fabRot = fabRotate.interpolate({ inputRange: [0, 1], outputRange: ["0deg", "45deg"] });

  // Data
  const metrics = liveMetrics?.metrics || {};
  const changes = liveMetrics?.changes || {};
  const recentCounts = liveMetrics?.recent_counts || {};
  const hourlyValues = (liveMetrics?.hourly_trends || []).map((item) => numberValue(item.value));
  const productCount = numberValue(headerMetrics.products_count);
  const pendingOrders = numberValue(headerMetrics.orders_pending);
  const completedOrders = numberValue(headerMetrics.orders_completed_today || metrics.purchases);
  const visitsToday = numberValue(metrics.visits || headerMetrics.pageviews_today);
  const pageViewsToday = numberValue(headerMetrics.pageviews_today || metrics.page_views);
  const addToCarts = numberValue(metrics.add_to_carts || recentCounts.add_to_cart || recentCounts.add_to_carts);
  const purchases = numberValue(metrics.purchases || completedOrders);
  const comments = numberValue(metrics.comments || recentCounts.comment || recentCounts.comments);
  const shares = numberValue(metrics.shares || recentCounts.share || recentCounts.shares);
  const favorites = numberValue(metrics.favorites || recentCounts.favorite || recentCounts.favorites);
  const avgRating = numberValue(headerMetrics.avg_rating || headerMetrics.product_avg_rating);
  const reviewCount = numberValue(headerMetrics.reviews_count || headerMetrics.product_reviews_count);
  const productRating = numberValue(headerMetrics.product_avg_rating || headerMetrics.avg_rating);
  const productReviewCount = numberValue(headerMetrics.product_reviews_count || headerMetrics.reviews_count);

  const kpis: Kpi[] = [
    { id: "products", icon: "cube-outline", label: "Produits", value: formatNumber(productCount), delta: "Catalogue boutique", deltaTone: "up", tint: "#C8441A" },
    { id: "ord", icon: "cart-outline", label: "Commandes", value: formatNumber(pendingOrders + completedOrders), delta: formatDelta(headerMetrics.delta_orders_completed), deltaTone: numberValue(headerMetrics.delta_orders_completed) < 0 ? "down" : "up", tint: "#C8441A" },
    { id: "vis", icon: "people-outline", label: "Visiteurs", value: formatNumber(visitsToday), delta: formatDelta(headerMetrics.delta_pageviews || changes.visits), deltaTone: numberValue(headerMetrics.delta_pageviews || changes.visits) < 0 ? "down" : "up", tint: "#C8441A" },
    { id: "conv", icon: "trending-up", label: "Taux de conversion", value: formatPercent(liveMetrics?.conversion_rate), delta: `${formatNumber(purchases)} achats`, deltaTone: "up", tint: "#22C55E" },
  ];

  const navSections: { title: string; items: { id: string; icon: IconName; label: string; hint: string; badge?: string; badgeColor?: string }[] }[] = [
    {
      title: t("vendor.secPilot"),
      items: [
        { id: "overview", icon: "grid-outline", label: t("vendor.overview"), hint: "Ventes, trafic et commandes du jour" },
        { id: "orders", icon: "bag-handle-outline", label: t("vendor.orders"), hint: "Préparer, expédier, remettre et facturer", badge: pendingOrders > 0 ? formatNumber(pendingOrders) : undefined, badgeColor: "#C8441A" },
        { id: "myboutique", icon: "storefront-outline", label: t("vendor.myShop"), hint: "Voir la page telle que vos clients la voient" },
      ],
    },
    {
      title: t("vendor.secSales"),
      items: [
        { id: "products", icon: "cube-outline", label: t("vendor.products"), hint: "Ajouter, modifier, gérer prix et stock" },
        { id: "promos", icon: "pricetags-outline", label: t("vendor.promos"), hint: "Coupons, réductions et ventes flash" },
        { id: "live", icon: "videocam-outline", label: t("vendor.live"), hint: "Vendre en direct en vidéo" },
      ],
    },
    {
      title: t("vendor.secClients"),
      items: [
        { id: "carts", icon: "cart-outline", label: "Paniers clients", hint: "Voir les paniers et accorder une réduction" },
        { id: "marketing", icon: "megaphone-outline", label: t("vendor.marketing"), hint: "Abonnés, affiliation et campagnes" },
        { id: "delivery", icon: "car-outline", label: t("vendor.delivery"), hint: "Zones, tarifs et retrait en boutique" },
      ],
    },
    {
      title: t("vendor.secAnalytics"),
      items: [
        { id: "reports", icon: "document-text-outline", label: t("vendor.reports"), hint: "Chiffre d'affaires et exports" },
        { id: "config", icon: "settings-outline", label: t("vendor.config"), hint: "Boutique, paiement et compte" },
      ],
    },
  ];
  const activeNavItem = navSections.flatMap((sec) => sec.items).find((it) => it.id === activeNav);
  const inventoryParts = [
    { label: "Catalogue", value: productCount, pct: productCount > 0 ? 100 : 0, color: "#C8441A" },
    { label: "Commandes en attente", value: pendingOrders, pct: productCount > 0 ? Math.min(100, Math.round((pendingOrders / Math.max(1, productCount)) * 100)) : 0, color: "#C8441A" },
    { label: "Messages non lus", value: numberValue(headerMetrics.unread_messages), pct: 0, color: "#C8441A" },
  ];

  const realtime: RealTimeMetric[] = [
    { id: "active-now", icon: "pulse-outline", label: "Utilisateurs actifs maintenant", value: formatNumber(liveMetrics?.active_users), spark: hourlyValues.slice(-12) },
    { id: "active-today", icon: "people-outline", label: "Visiteurs aujourd'hui", value: formatNumber(visitsToday), spark: hourlyValues.slice(-12) },
    { id: "sessions", icon: "globe-outline", label: "Sessions", value: formatNumber(metrics.sessions || visitsToday), spark: hourlyValues.slice(-12) },
    { id: "online", icon: "wifi-outline", label: "Pages vues", value: formatNumber(pageViewsToday), spark: hourlyValues.slice(-12) },
    { id: "pages", icon: "albums-outline", label: "Ajouts panier", value: formatNumber(addToCarts), spark: hourlyValues.slice(-12) },
  ];

  const miniMetrics = [
    { label: "Ajoutés au panier", value: formatNumber(addToCarts), delta: formatDelta(changes.add_to_carts) },
    { label: "Taux de conversion", value: formatPercent(liveMetrics?.conversion_rate), delta: formatDelta(changes.purchases) },
    { label: "Taux de rebond", value: formatPercent(liveMetrics?.bounce_rate), delta: "Temps réel" },
    { label: "Durée moyenne", value: formatDuration(liveMetrics?.avg_duration), delta: "Session" },
    { label: "Favoris ajoutés", value: formatNumber(favorites), delta: formatDelta(changes.favorites) },
  ];

  const events = [
    { label: "Vues de produit", value: formatNumber(metrics.product_views || recentCounts.product_view || recentCounts.product_views) },
    { label: "Ajouts au panier", value: formatNumber(addToCarts) },
    { label: "Achats", value: formatNumber(purchases) },
    { label: "Commentaires", value: formatNumber(comments) },
    { label: "Partages", value: formatNumber(shares) },
  ];

  const coupons: { code: string; desc: string; used: number; exp: string }[] = [];

  const topProducts = (liveMetrics?.top_products || []).slice(0, 5).map((p, index) => ({
    rank: index + 1,
    name: p.name || `Produit #${p.product_id ?? index + 1}`,
    imageUrl: p.image_url || null,
    sales: numberValue(p.purchases || p.views),
    revenue: `${formatNumber(p.revenue)} FC`,
  }));

  const liveEvents = (insightsData?.alerts || []).slice(0, 5).map((alert) => ({
    icon: (alert.type === "warning" ? "warning" : alert.type === "success" ? "trending-up" : "information-circle") as IconName,
    color: alert.type === "warning" ? "#F59E0B" : alert.type === "success" ? "#22C55E" : "#C8441A",
    title: alert.title || alert.message || "Alerte dashboard",
    time: "Maintenant",
  }));

  const geoTotal = (liveMetrics?.geo_distribution || []).reduce((sum, item) => sum + numberValue(item.events), 0);
  const geo = (liveMetrics?.geo_distribution || []).slice(0, 6).map((item) => {
    const events = numberValue(item.events);
    return {
      flag: "🌐",
      label: item.country || "Pays non détecté",
      pct: geoTotal > 0 ? `${((events / geoTotal) * 100).toFixed(1).replace(".", ",")} %` : "0 %",
      details: `${formatNumber(item.visitors)} visiteurs · ${formatNumber(item.product_views)} vues · ${formatNumber(item.carts)} paniers`,
    };
  });

  const fabActions: FabAction[] = [
    { id: "product", icon: "add-circle", label: "Nouveau produit", color: "#C8441A", onPress: () => {
      setFabOpen(false);
      if (!user?.boutique_id || !user?.type_boutique_id) {
        Alert.alert("Boutique introuvable", "Aucune boutique active n'est associée à votre compte. Créez votre boutique avant de publier un produit.");
        return;
      }
      setPublishOpen(true);
    } },
    { id: "promo", icon: "pricetag", label: "Créer promo", color: "#3A3A3A", onPress: () => { setFabOpen(false); setPromoOpen(true); } },
    { id: "live", icon: "videocam", label: "Démarrer live", color: "#3A3A3A", onPress: () => { setFabOpen(false); setLiveOpen(true); } },
    { id: "broadcast", icon: "megaphone", label: "Annonce", color: "#3A3A3A", onPress: () => { setFabOpen(false); setAnnounceOpen(true); } },
    { id: "support", icon: "headset", label: "Support", color: "#3A3A3A", onPress: () => { setFabOpen(false); setSupportOpen(true); } },
  ];

  return (
    <SafeAreaView edges={["left", "right"] as const} style={styles.safe}>
      {/* Top bar — glued to the very top across the whole dashboard */}
      <View style={[styles.topBar, styles.topBarCompact]}>
        <Pressable accessibilityRole="button" style={styles.iconBtn} onPress={() => setDrawerOpen(true)}>
          <Ionicons name="menu" size={16} color={styles._text} />
        </Pressable>
        <View style={styles.topCenter}>
          <Text style={styles.boutiqueName} numberOfLines={1}>{activeNavItem?.label || t("vendor.overview")}</Text>
        </View>
        <View style={{ flexDirection: "row", alignItems: "center", gap: 8 }}>
          <Pressable accessibilityRole="button" accessibilityLabel="Messages" style={styles.iconBtn} onPress={onOpenMessages}>
            <Ionicons name="chatbubble-ellipses-outline" size={15} color={styles._text} />
            {unreadMessagesCount > 0 ? (
              <View style={styles.notifBadge}>
                <Text style={styles.notifBadgeText}>{unreadMessagesCount > 99 ? "99+" : String(unreadMessagesCount)}</Text>
              </View>
            ) : null}
          </Pressable>
          <Pressable accessibilityRole="button" style={styles.iconBtn} onPress={() => setNotifsOpen(true)}>
            <Ionicons name="notifications-outline" size={15} color={styles._text} />
            {unreadNotificationsCount > 0 ? (
              <View style={styles.notifBadge}>
                <Text style={styles.notifBadgeText}>{unreadNotificationsCount > 99 ? "99+" : String(unreadNotificationsCount)}</Text>
              </View>
            ) : null}
          </Pressable>
        </View>
      </View>

      {activeNav === "products" ? (
        <MyProductsScreen
          boutiqueId={user?.boutique_id ?? 0}
          focus={productsFocus}
          hideHeader
          reloadKey={productsReload}
          onEditProduct={(pid) => {
            if (!user?.boutique_id || !user?.type_boutique_id) return;
            setEditProductId(pid);
            setPublishOpen(true);
          }}
          onCreateNew={() => {
            if (!user?.boutique_id || !user?.type_boutique_id) {
              Alert.alert("Boutique introuvable", "Aucune boutique active n'est associée à votre compte.");
              return;
            }
            setEditProductId(null);
            setPublishOpen(true);
          }}
        />
      ) : activeNav === "orders" ? (
        <OrdersScreen focus={ordersFocus} />
      ) : activeNav === "promos" ? (
        <PromotionsScreen key={`promos-${promosReload}`} onCreate={() => setPromoOpen(true)} />
      ) : activeNav === "carts" ? (
        <VendorCartsScreen onOpenConversation={onOpenConversation} />
      ) : activeNav === "marketing" ? (
        <MarketingScreen onOpenConversation={onOpenConversation} />
      ) : activeNav === "delivery" ? (
        <DeliveryScreen />
      ) : activeNav === "reports" ? (
        <ReportsScreen />
      ) : activeNav === "config" ? (
        <ConfigScreen />
      ) : (
        <VendorOverviewPro
          shopName={user?.nom_boutique || ""}
          headerMetrics={headerMetrics}
          liveMetrics={liveMetrics}
          insights={insightsData}
          loading={dashboardLoading}
          refreshing={dashboardRefreshing}
          error={dashboardError}
          onRefresh={() => void loadDashboard(true)}
          onOpenOrders={() => setActiveNav("orders")}
          onOpenProducts={() => setActiveNav("products")}
          onOpenLive={(liveId) => (liveId ? onOpenLive?.(liveId) : setLiveOpen(true))}
          onNavigate={(section) => (section === "verification" ? undefined : setActiveNav(section))}
        />
      )}

      {/* Floating Action Button */}
      {fabOpen ? (
        <Pressable style={styles.fabBackdrop} onPress={toggleFab} />
      ) : null}
      <View style={styles.fabContainer} pointerEvents="box-none">
        {fabActions.map((a, i) => (
          <FabItem key={a.id} action={a} index={i} open={fabOpen} styles={styles} />
        ))}
        <Pressable accessibilityRole="button" onPress={toggleFab} style={styles.fab}>
          <Animated.View style={{ transform: [{ rotate: fabRot }] }}>
            <Ionicons name="add" size={26} color={isDark ? "#141414" : "#FFFFFF"} />
          </Animated.View>
        </Pressable>
      </View>

      {/* Side drawer */}
      <Modal visible={drawerOpen} transparent animationType="fade" onRequestClose={() => setDrawerOpen(false)}>
        <Pressable style={styles.drawerBackdrop} onPress={() => setDrawerOpen(false)}>
          <Pressable style={styles.drawerPanel} onPress={() => {}}>
            <View style={styles.drawerHeader}>
              <Text style={styles.drawerBrand}>Nourú<Text style={{ color: "#C8441A" }}>.</Text></Text>
              <Pressable accessibilityRole="button" onPress={() => setDrawerOpen(false)} style={styles.iconBtn}>
                <Ionicons name="close" size={15} color={styles._text} />
              </Pressable>
            </View>
            <View style={styles.drawerProfile}>
              <Image
                source={{ uri: avatarUri }}
                style={styles.drawerAvatar}
              />
              <View style={{ flex: 1 }}>
                <Text style={styles.drawerName} numberOfLines={1}>{user?.nom_boutique || displayName}</Text>
                <Text style={styles.drawerRole}>{t("vendor.space")}</Text>
              </View>
            </View>
            <ScrollView style={{ flex: 1 }} showsVerticalScrollIndicator={false}>
              {navSections.map((sec) => (
                <View key={sec.title} style={{ marginTop: 10 }}>
                  <Text style={styles.drawerSection}>{sec.title}</Text>
                  {sec.items.map((it) => {
                    const isActive = activeNav === it.id;
                    return (
                      <Pressable
                        key={it.id}
                        accessibilityRole="button"
                        onPress={() => {
                          if (it.id === "live") {
                            setDrawerOpen(false);
                            setLiveOpen(true);
                            return;
                          }
                          if (it.id === "myboutique") {
                            setDrawerOpen(false);
                            setBoutiqueViewOpen(true);
                            return;
                          }
                          setActiveNav(it.id);
                          setDrawerOpen(false);
                        }}
                        style={[styles.drawerItem, isActive && styles.drawerItemActive]}
                      >
                        <View style={[styles.drawerIcon, isActive && styles.drawerIconActive]}>
                          <Ionicons name={it.icon} size={18} color={isActive ? styles._onInk : styles._text} />
                        </View>
                        <View style={{ flex: 1, gap: 1 }}>
                          <Text style={[styles.drawerItemLabel, isActive && { fontWeight: "900" }]}>{it.label}</Text>
                          <Text style={styles.drawerItemHint} numberOfLines={1}>{it.hint}</Text>
                        </View>
                        {it.badge ? (
                          <View style={[styles.drawerBadge, { backgroundColor: it.badgeColor || "#C8441A" }]}>
                            <Text style={styles.drawerBadgeText}>{it.badge}</Text>
                          </View>
                        ) : null}
                      </Pressable>
                    );
                  })}
                </View>
              ))}
            </ScrollView>
          </Pressable>
        </Pressable>
      </Modal>

      {/* Modal Publication produit */}
      <Modal visible={publishOpen} animationType="slide" onRequestClose={() => { setPublishOpen(false); setEditProductId(null); }}>
        <PublishProductScreen
          boutiqueId={user?.boutique_id ?? 0}
          typeBoutiqueId={user?.type_boutique_id ?? 0}
          editProductId={editProductId ?? undefined}
          onClose={() => { setPublishOpen(false); setEditProductId(null); }}
          onPublished={() => { setPublishOpen(false); setEditProductId(null); setProductsReload((n) => n + 1); }}
        />
      </Modal>

      <Modal visible={supportOpen} animationType="slide" onRequestClose={() => setSupportOpen(false)}>
        <SupportScreen onClose={() => setSupportOpen(false)} onNavigate={(section) => (section === "announce" ? setAnnounceOpen(true) : setActiveNav(section))} />
      </Modal>
      <Modal visible={announceOpen} animationType="slide" onRequestClose={() => setAnnounceOpen(false)}>
        <AnnouncementScreen onClose={() => setAnnounceOpen(false)} />
      </Modal>
      <Modal visible={liveOpen} animationType="slide" onRequestClose={() => setLiveOpen(false)}>
        <StartLiveScreen onClose={() => setLiveOpen(false)} onLaunch={(liveId) => { setLiveOpen(false); onOpenLive?.(liveId); }} />
      </Modal>
      <Modal visible={promoOpen} animationType="slide" onRequestClose={() => setPromoOpen(false)}>
        <CreatePromoScreen onClose={() => setPromoOpen(false)} onCreated={() => setPromosReload((n) => n + 1)} />
      </Modal>
      <Modal visible={notifsOpen} animationType="slide" onRequestClose={() => setNotifsOpen(false)}>
        <SafeAreaView edges={["top", "left", "right", "bottom"] as const} style={{ flex: 1, backgroundColor: isDark ? "#0F0F0F" : "#FFFFFF" }}>
          <VendorNotificationsScreen
            items={vendorNotifs.items}
            loading={vendorNotifs.loading}
            error={vendorNotifs.error}
            onRefresh={vendorNotifs.refresh}
            onMarkRead={(key) => void vendorNotifs.markRead(key)}
            onMarkAllRead={() => void vendorNotifs.markAllRead()}
            onOpen={openNotificationTarget}
            onClose={() => setNotifsOpen(false)}
          />
        </SafeAreaView>
      </Modal>
      <Modal visible={boutiqueViewOpen} animationType="slide" onRequestClose={() => setBoutiqueViewOpen(false)}>
        <BoutiqueScreen boutique={myBoutique} onBack={() => setBoutiqueViewOpen(false)} />
      </Modal>
    </SafeAreaView>
  );
}

function RatingChip({ icon, tint, label, value }: { icon: any; tint: string; label: string; value: string }) {
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);
  return (
    <View style={[styles.ratingChip, { backgroundColor: `${tint}1F` }]}>
      <Ionicons name={icon} size={9} color={tint} />
      <Text style={[styles.ratingChipValue, { color: tint }]}>{value}</Text>
      <Text style={styles.ratingChipLabel}>{label}</Text>
    </View>
  );
}

function KpiCard({ kpi, styles }: { kpi: Kpi; styles: ReturnType<typeof makeStyles> }) {
  return (
    <View style={styles.kpiCard}>
      <View style={[styles.kpiIcon, { backgroundColor: `${kpi.tint}22` }]}>
        <Ionicons name={kpi.icon} size={14} color={kpi.tint} />
      </View>
      <Text style={styles.kpiLabel}>{kpi.label}</Text>
      <Text style={styles.kpiValue}>{kpi.value}</Text>
      <Text style={[styles.kpiDelta, kpi.deltaTone === "down" && { color: "#EF4444" }]}>{kpi.delta}</Text>
    </View>
  );
}

function Legend({ color, label, styles }: { color: string; label: string; styles: ReturnType<typeof makeStyles> }) {
  return (
    <View style={styles.row}>
      <View style={[styles.legendDot, { backgroundColor: color }]} />
      <Text style={styles.legendLabel}>{label}</Text>
    </View>
  );
}

function ChartArea({ styles, values }: { styles: ReturnType<typeof makeStyles>; values?: number[] }) {
  const points = (values && values.length > 0 ? values : Array.from({ length: 12 }, () => 0)).slice(-12);
  const max = Math.max(1, ...points);
  return (
    <View style={styles.chartArea}>
      <View style={styles.chartGrid}>
        {[0, 1, 2, 3].map((i) => (
          <View key={i} style={styles.chartGridLine} />
        ))}
      </View>
      <View style={styles.chartBars}>
        {points.map((p, i) => (
          <View key={i} style={styles.chartCol}>
            <View style={[styles.chartBar, { height: Math.max(2, (p / max) * 64), backgroundColor: "#C8441A" }]} />
          </View>
        ))}
      </View>
      <View style={styles.chartXAxis}>
        {["-11h", "-9h", "-7h", "-5h", "-3h", "-1h"].map((d) => (
          <Text key={d} style={styles.chartXLabel}>{d}</Text>
        ))}
      </View>
    </View>
  );
}

function SummaryCell({ value, label, delta, styles }: { value: string; label: string; delta: string; styles: ReturnType<typeof makeStyles> }) {
  return (
    <View style={styles.summaryCell}>
      <Text style={styles.summaryValue}>{value}</Text>
      <Text style={styles.summaryLabel}>{label}</Text>
      <Text style={styles.deltaUp}>{delta}</Text>
    </View>
  );
}

function FakeDonut({
  total,
  caption,
  parts,
  styles,
}: {
  total: string;
  caption: string;
  parts: { color: string; pct: number; label?: string; value?: number }[];
  styles: ReturnType<typeof makeStyles>;
}) {
  return (
    <View style={styles.donutWrap}>
      <View style={styles.donutOuter}>
        {parts.map((p, i) => (
          <View
            key={i}
            style={[
              styles.donutSlice,
              {
                borderColor: p.color,
                transform: [{ rotate: `${i * 120}deg` }],
                opacity: 0.9 - i * 0.15,
              },
            ]}
          />
        ))}
        <View style={styles.donutCenter}>
          <Text style={styles.donutTotal}>{total}</Text>
          <Text style={styles.donutCaption}>{caption}</Text>
        </View>
      </View>
    </View>
  );
}

function RealTimeCard({ metric, styles }: { metric: RealTimeMetric; styles: ReturnType<typeof makeStyles> }) {
  const spark = metric.spark.length > 0 ? metric.spark : Array.from({ length: 12 }, () => 0);
  const max = Math.max(1, ...spark);
  return (
    <View style={styles.rtCard}>
      <View style={styles.row}>
        <Ionicons name={metric.icon} size={11} color="#C8441A" />
        <Text style={styles.rtLabel} numberOfLines={2}>{metric.label}</Text>
      </View>
      <Text style={styles.rtValue}>{metric.value}</Text>
      <View style={styles.sparkRow}>
        {spark.map((v, i) => (
          <View key={i} style={[styles.sparkBar, { height: Math.max(2, (v / max) * 18) }]} />
        ))}
      </View>
    </View>
  );
}

function FabItem({
  action,
  index,
  open,
  styles,
}: {
  action: FabAction;
  index: number;
  open: boolean;
  styles: ReturnType<typeof makeStyles>;
}) {
  const anim = useRef(new Animated.Value(0)).current;
  React.useEffect(() => {
    Animated.spring(anim, {
      toValue: open ? 1 : 0,
      friction: 6,
      tension: 60,
      delay: open ? index * 28 : 0,
      useNativeDriver: true,
    }).start();
  }, [open, anim, index]);
  const translateY = anim.interpolate({ inputRange: [0, 1], outputRange: [0, -(index + 1) * 50] });
  const opacity = anim;
  return (
    <Animated.View
      pointerEvents={open ? "auto" : "none"}
      style={[styles.fabItem, { opacity, transform: [{ translateY }] }]}
    >
      <Pressable accessibilityRole="button" onPress={action.onPress} style={styles.fabLabelChip}>
        <Text numberOfLines={1} style={styles.fabLabelText}>{action.label}</Text>
      </Pressable>
      <Pressable accessibilityRole="button" onPress={action.onPress} style={[styles.fabMini, { backgroundColor: action.color }]}>
        <Ionicons name={action.icon} size={16} color="#FFFFFF" />
      </Pressable>
    </Animated.View>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0F0F0F" : "#FFFFFF";
  const cardBg = isDark ? "#181818" : "#FFFFFF";
  const cardBorder = isDark ? "rgba(255,255,255,0.09)" : "#E5E3DE";
  const text = isDark ? "#F5F5F4" : "#141414";
  const muted = isDark ? "rgba(255,255,255,0.58)" : "#6B6B6B";
  const subtleBg = isDark ? "rgba(255,255,255,0.05)" : "#F1F0ED";

  return StyleSheet.create({
    _muted: muted as any,
    _text: text as any,
    _onInk: (isDark ? "#141414" : "#FFFFFF") as any,
    safe: { flex: 1, backgroundColor: bg },
    row: { flexDirection: "row", alignItems: "center", gap: 4 },
    scroll: { padding: 8, paddingTop: 4, gap: 8 },
    ratingsStrip: { flexDirection: "row", alignItems: "center", gap: 6, paddingHorizontal: 6, paddingVertical: 5, borderRadius: 999, backgroundColor: cardBg, borderWidth: 1, borderColor: cardBorder },
    ratingMain: { flexDirection: "row", alignItems: "center", gap: 3, paddingHorizontal: 4 },
    ratingScore: { color: text, fontSize: 12, fontWeight: "900" },
    ratingMeta: { color: muted, fontSize: 8.5, fontWeight: "700" },
    ratingSep: { width: 1, height: 14, backgroundColor: cardBorder },
    ratingChip: { flexDirection: "row", alignItems: "center", gap: 3, paddingHorizontal: 5, paddingVertical: 2, borderRadius: 999 },
    ratingChipValue: { fontSize: 9.5, fontWeight: "900" },
    ratingChipLabel: { color: muted, fontSize: 8, fontWeight: "700" },
    datePill: { flexDirection: "row", alignItems: "center", gap: 3, paddingHorizontal: 7, paddingVertical: 3, borderRadius: 999, backgroundColor: "rgba(200,68,26,0.12)", borderWidth: 1, borderColor: "rgba(200,68,26,0.35)" },
    datePillText: { color: "#C8441A", fontSize: 8.5, fontWeight: "900" },

    topBar: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "space-between",
      paddingHorizontal: 10,
      paddingVertical: 8,
      backgroundColor: cardBg,
      borderBottomWidth: 1,
      borderBottomColor: cardBorder,
    },
    topBarCompact: { paddingVertical: 0, paddingTop: 0, paddingBottom: 0, marginTop: 0, backgroundColor: "transparent", borderBottomWidth: 0 },
    iconBtn: { width: 40, height: 40, borderRadius: 20, alignItems: "center", justifyContent: "center", backgroundColor: subtleBg, position: "relative" },
    topCenter: { flexDirection: "row", alignItems: "center", gap: 6 },
    brandText: { color: "#C8441A", fontSize: 15, fontWeight: "900", letterSpacing: 0.3 },
    dot: { width: 3, height: 3, borderRadius: 1.5, backgroundColor: muted },
    topSubtitle: { color: text, fontSize: 11, fontWeight: "800" },
    boutiqueName: { color: text, fontSize: 17, fontWeight: "900", letterSpacing: -0.3, maxWidth: 240 },
    notifBadge: { position: "absolute", top: -3, right: -3, minWidth: 16, height: 16, paddingHorizontal: 4, borderRadius: 8, backgroundColor: "#C8441A", alignItems: "center", justifyContent: "center" },
    notifBadgeText: { color: "#FFFFFF", fontSize: 8, fontWeight: "900" },

    welcomeBlock: { gap: 4 },
    welcomeTitle: { color: text, fontSize: 16, fontWeight: "900" },
    welcomeSub: { color: muted, fontSize: 10.5, fontWeight: "600" },
    dateChip: { alignSelf: "flex-start", flexDirection: "row", alignItems: "center", gap: 6, paddingHorizontal: 10, paddingVertical: 6, borderRadius: 999, backgroundColor: cardBg, borderWidth: 1, borderColor: cardBorder, marginTop: 4 },
    dateChipText: { color: text, fontSize: 10.5, fontWeight: "800" },

    kpiGrid: { flexDirection: "row", flexWrap: "wrap", gap: 8 },
    kpiCard: { width: (SCREEN_W - 28) / 2, backgroundColor: cardBg, borderRadius: 12, borderWidth: 1, borderColor: cardBorder, padding: 10, gap: 4 },
    kpiIcon: { width: 26, height: 26, borderRadius: 8, alignItems: "center", justifyContent: "center" },
    kpiLabel: { color: muted, fontSize: 9.5, fontWeight: "700" },
    kpiValue: { color: text, fontSize: 15, fontWeight: "900" },
    kpiDelta: { color: "#22C55E", fontSize: 9, fontWeight: "800" },

    card: { backgroundColor: cardBg, borderRadius: 14, borderWidth: 1, borderColor: cardBorder, padding: 12, gap: 10 },
    cardHeader: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    cardTitle: { color: text, fontSize: 12.5, fontWeight: "900" },
    miniChip: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 8, paddingVertical: 4, borderRadius: 999, backgroundColor: subtleBg, borderWidth: 1, borderColor: cardBorder },
    miniChipText: { color: text, fontSize: 9.5, fontWeight: "800" },
    linkText: { color: "#C8441A", fontSize: 10, fontWeight: "800" },

    legendRow: { flexDirection: "row", gap: 12, flexWrap: "wrap" },
    legendDot: { width: 8, height: 8, borderRadius: 4 },
    legendLabel: { color: muted, fontSize: 9.5, fontWeight: "700" },

    chartArea: { height: 100, position: "relative" },
    chartGrid: { ...StyleSheet.absoluteFillObject, justifyContent: "space-between" },
    chartGridLine: { height: 1, backgroundColor: cardBorder },
    chartBars: { flex: 1, flexDirection: "row", alignItems: "flex-end", justifyContent: "space-between", paddingHorizontal: 2 },
    chartCol: { flexDirection: "row", alignItems: "flex-end", gap: 1 },
    chartBar: { width: 3, borderRadius: 2 },
    chartXAxis: { flexDirection: "row", justifyContent: "space-between", marginTop: 4 },
    chartXLabel: { color: muted, fontSize: 8, fontWeight: "700" },

    miniSummaryRow: { flexDirection: "row", gap: 6 },
    summaryCell: { flex: 1, alignItems: "center", paddingVertical: 6, borderRadius: 8, backgroundColor: subtleBg },
    summaryValue: { color: text, fontSize: 11, fontWeight: "900" },
    summaryLabel: { color: muted, fontSize: 8.5, fontWeight: "700", marginTop: 1 },
    deltaUp: { color: "#22C55E", fontSize: 9, fontWeight: "800" },

    donutRow: { flexDirection: "row", alignItems: "center", gap: 12 },
    donutWrap: { width: 110, height: 110, alignItems: "center", justifyContent: "center" },
    donutOuter: { width: 110, height: 110, borderRadius: 55, alignItems: "center", justifyContent: "center", borderWidth: 12, borderColor: "#C8441A" },
    donutSlice: { ...StyleSheet.absoluteFillObject, borderRadius: 55, borderWidth: 12, borderRightColor: "transparent", borderBottomColor: "transparent" },
    donutCenter: { alignItems: "center" },
    donutTotal: { color: text, fontSize: 14, fontWeight: "900" },
    donutCaption: { color: muted, fontSize: 8, fontWeight: "700" },
    donutLegendRow: { flexDirection: "row", alignItems: "center", gap: 6 },
    donutLegendLabel: { color: text, fontSize: 10, fontWeight: "700", flex: 1 },
    donutLegendValue: { color: text, fontSize: 10, fontWeight: "900" },
    donutLegendPct: { color: muted, fontSize: 9, fontWeight: "700" },

    twoCol: { flexDirection: "row", gap: 8 },
    softCard: { flex: 1, backgroundColor: subtleBg, borderRadius: 10, padding: 10, gap: 4 },
    softCardTitle: { color: muted, fontSize: 10, fontWeight: "800" },
    softCardSub: { color: muted, fontSize: 9, fontWeight: "700" },
    bigValue: { color: text, fontSize: 18, fontWeight: "900" },

    livePulse: { width: 7, height: 7, borderRadius: 3.5, backgroundColor: "#22C55E", marginLeft: 6 },
    liveText: { color: "#22C55E", fontSize: 9, fontWeight: "800" },

    rtCard: { width: 130, backgroundColor: subtleBg, borderRadius: 10, padding: 8, gap: 6, borderWidth: 1, borderColor: cardBorder },
    rtLabel: { color: muted, fontSize: 9, fontWeight: "700", flex: 1 },
    rtValue: { color: text, fontSize: 14, fontWeight: "900" },
    sparkRow: { flexDirection: "row", alignItems: "flex-end", gap: 2, height: 20 },
    sparkBar: { flex: 1, backgroundColor: "#C8441A", borderRadius: 1, opacity: 0.7 },

    miniGrid: { flexDirection: "row", flexWrap: "wrap", gap: 6 },
    miniCard: { flex: 1, minWidth: (SCREEN_W - 30) / 2, backgroundColor: cardBg, borderRadius: 10, borderWidth: 1, borderColor: cardBorder, padding: 8, gap: 2 },
    miniCardLabel: { color: muted, fontSize: 9, fontWeight: "700" },
    miniCardValue: { color: text, fontSize: 13, fontWeight: "900", flex: 1 },

    tinyKpi: { flexDirection: "row", alignItems: "center", gap: 6 },
    tinyKpiLabel: { color: muted, fontSize: 9, fontWeight: "700", flex: 1 },
    tinyKpiValue: { color: text, fontSize: 10, fontWeight: "900" },

    eventRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", paddingVertical: 4, borderBottomWidth: 1, borderBottomColor: cardBorder },
    eventLabel: { color: muted, fontSize: 10, fontWeight: "700" },
    eventValue: { color: text, fontSize: 11, fontWeight: "900" },

    couponRow: { flexDirection: "row", alignItems: "center", gap: 8, paddingVertical: 4 },
    couponIcon: { width: 28, height: 28, borderRadius: 8, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(200,68,26,0.15)" },
    couponCode: { color: text, fontSize: 11, fontWeight: "900" },
    couponDesc: { color: muted, fontSize: 9, fontWeight: "700" },
    couponUsed: { color: text, fontSize: 9.5, fontWeight: "800" },
    couponExp: { color: muted, fontSize: 8.5, fontWeight: "700" },

    progressBar: { height: 5, backgroundColor: cardBorder, borderRadius: 999, overflow: "hidden", marginVertical: 4 },
    progressFill: { height: 5, backgroundColor: "#FACC15", borderRadius: 999 },

    tableHeader: { flexDirection: "row", alignItems: "center", gap: 6, paddingVertical: 4, borderBottomWidth: 1, borderBottomColor: cardBorder },
    tableHeaderCell: { color: muted, fontSize: 9, fontWeight: "800" },
    productRow: { flexDirection: "row", alignItems: "center", gap: 6, paddingVertical: 6, borderBottomWidth: 1, borderBottomColor: cardBorder },
    productRank: { color: muted, fontSize: 10, fontWeight: "800" },
    productThumb: { width: 22, height: 22, borderRadius: 6, alignItems: "center", justifyContent: "center", overflow: "hidden", backgroundColor: "rgba(200,68,26,0.15)" },
    productName: { color: text, fontSize: 10.5, fontWeight: "700" },
    productCell: { color: text, fontSize: 10, fontWeight: "800" },
    productRevenue: { color: "#22C55E", fontSize: 10, fontWeight: "900" },

    feedRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    feedIcon: { width: 26, height: 26, borderRadius: 8, alignItems: "center", justifyContent: "center" },
    feedTitle: { color: text, fontSize: 10.5, fontWeight: "700" },
    feedTime: { color: muted, fontSize: 9, fontWeight: "700" },

    geoRow: { flexDirection: "row", alignItems: "center", gap: 8, paddingVertical: 5, borderBottomWidth: 1, borderBottomColor: cardBorder },
    geoLabel: { color: text, fontSize: 11, fontWeight: "700" },
    geoPct: { color: "#C8441A", fontSize: 10.5, fontWeight: "900" },

    vipCard: { flexDirection: "row", alignItems: "center", gap: 10, padding: 12, borderRadius: 14, backgroundColor: "rgba(200,68,26,0.12)", borderWidth: 1, borderColor: "rgba(200,68,26,0.30)" },
    vipBadge: { width: 36, height: 36, borderRadius: 12, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(250,204,21,0.18)" },
    vipTitle: { color: text, fontSize: 12, fontWeight: "900" },
    vipSub: { color: muted, fontSize: 9.5, fontWeight: "600", marginTop: 2 },
    vipBtn: { backgroundColor: "#FACC15", paddingHorizontal: 12, paddingVertical: 6, borderRadius: 999 },
    vipBtnText: { color: "#0F0F0F", fontSize: 10, fontWeight: "900" },

    fabBackdrop: { ...StyleSheet.absoluteFillObject, backgroundColor: "rgba(0,0,0,0.4)" },
    fabContainer: { position: "absolute", right: 16, bottom: 100, alignItems: "flex-end", minWidth: 220 },
    fab: { width: 54, height: 54, borderRadius: 27, backgroundColor: isDark ? "#F5F5F4" : "#141414", alignItems: "center", justifyContent: "center", shadowColor: "#000000", shadowOffset: { width: 0, height: 4 }, shadowOpacity: 0.4, shadowRadius: 8, elevation: 8 },
    fabItem: { position: "absolute", right: 0, bottom: 0, flexDirection: "row", alignItems: "center", gap: 8, minWidth: 220, justifyContent: "flex-end" },
    fabLabelChip: { backgroundColor: cardBg, borderWidth: 1, borderColor: cardBorder, paddingHorizontal: 10, paddingVertical: 6, borderRadius: 999, shadowColor: "#000", shadowOffset: { width: 0, height: 2 }, shadowOpacity: 0.2, shadowRadius: 4, elevation: 3 },
    fabLabelText: { color: text, fontSize: 10, fontWeight: "800" },
    fabMini: { width: 40, height: 40, borderRadius: 20, alignItems: "center", justifyContent: "center", shadowColor: "#000", shadowOffset: { width: 0, height: 3 }, shadowOpacity: 0.3, shadowRadius: 6, elevation: 6 },

    drawerBackdrop: { flex: 1, backgroundColor: "rgba(0,0,0,0.55)" },
    drawerPanel: { width: 316, maxWidth: "88%", height: "100%", backgroundColor: cardBg, paddingTop: 48, paddingHorizontal: 16, paddingBottom: 16 },
    drawerHeader: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", marginBottom: 12 },
    drawerBrand: { color: text, fontSize: 20, fontWeight: "900", letterSpacing: -0.4 },
    drawerProfile: { flexDirection: "row", alignItems: "center", gap: 12, padding: 12, borderRadius: 16, backgroundColor: subtleBg, marginBottom: 8 },
    drawerAvatar: { width: 44, height: 44, borderRadius: 22, backgroundColor: cardBg },
    drawerName: { color: text, fontSize: 15, fontWeight: "900" },
    drawerRole: { color: muted, fontSize: 12, fontWeight: "600" },
    drawerSection: { color: muted, fontSize: 11, fontWeight: "800", letterSpacing: 1, marginBottom: 6, marginTop: 8, paddingHorizontal: 4 },
    drawerItem: { flexDirection: "row", alignItems: "center", gap: 12, paddingHorizontal: 8, paddingVertical: 9, borderRadius: 14, marginBottom: 2 },
    drawerItemActive: { backgroundColor: subtleBg },
    drawerItemLabel: { color: text, fontSize: 14.5, fontWeight: "700" },
    drawerItemHint: { color: muted, fontSize: 11.5 },
    drawerIcon: { width: 38, height: 38, borderRadius: 12, alignItems: "center", justifyContent: "center", backgroundColor: subtleBg },
    drawerIconActive: { backgroundColor: text },
    sectionIntro: { paddingHorizontal: 16, paddingBottom: 8 },
    sectionIntroHint: { color: muted, fontSize: 12.5 },
    drawerBadge: { minWidth: 22, paddingHorizontal: 6, height: 20, borderRadius: 10, alignItems: "center", justifyContent: "center" },
    drawerBadgeText: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
  } as any) as any;
}
