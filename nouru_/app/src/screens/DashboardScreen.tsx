import React, { useCallback, useEffect, useMemo, useRef, useState } from "react";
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
import PublishProductScreen from "./PublishProductScreen";
import MyProductsScreen from "./MyProductsScreen";
import SupportScreen from "./dashboard/SupportScreen";
import AnnouncementScreen from "./dashboard/AnnouncementScreen";
import StartLiveScreen from "./dashboard/StartLiveScreen";
import VendorNotificationsScreen from "./dashboard/VendorNotificationsScreen";
import BoutiqueScreen, { type BoutiqueRef } from "./BoutiqueScreen";
import { resolvePhotoUri, VENDOR_FALLBACK_AVATAR } from "../utils/userPhoto";
import { apiGetJson } from "../api/http";
import { endpoints } from "../api/endpoints";
import CreatePromoScreen from "./dashboard/CreatePromoScreen";
import OrdersScreen from "./dashboard/OrdersScreen";
import PromotionsScreen from "./dashboard/PromotionsScreen";
import MarketingScreen from "./dashboard/MarketingScreen";
import DeliveryScreen from "./dashboard/DeliveryScreen";
import ReportsScreen from "./dashboard/ReportsScreen";
import ConfigScreen from "./dashboard/ConfigScreen";
import { useRealtimeInbox } from "../hooks/useRealtimeInbox";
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
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);
  const { unreadNotificationsCount, unreadMessagesCount } = useRealtimeInbox({ pollMs: 6000, enablePush: false });

  const [fabOpen, setFabOpen] = useState(false);
  const [activeNav, setActiveNav] = useState<string>("overview");
  const [drawerOpen, setDrawerOpen] = useState(false);
  const [publishOpen, setPublishOpen] = useState(false);
  const [editProductId, setEditProductId] = useState<number | null>(null);
  const [supportOpen, setSupportOpen] = useState(false);
  const [announceOpen, setAnnounceOpen] = useState(false);
  const [liveOpen, setLiveOpen] = useState(false);
  const [promoOpen, setPromoOpen] = useState(false);
  const [notifsOpen, setNotifsOpen] = useState(false);
  const [boutiqueViewOpen, setBoutiqueViewOpen] = useState(false);
  const [dashboardLoading, setDashboardLoading] = useState(false);
  const [dashboardRefreshing, setDashboardRefreshing] = useState(false);
  const [dashboardError, setDashboardError] = useState<string | null>(null);
  const [headerMetrics, setHeaderMetrics] = useState<Record<string, number>>({});
  const [liveMetrics, setLiveMetrics] = useState<LiveMetricsResponse | null>(null);
  const [insightsData, setInsightsData] = useState<InsightsResponse | null>(null);
  const fabRotate = useRef(new Animated.Value(0)).current;
  const boutiqueId = numberValue(user?.boutique_id);
  const boutiqueName = user?.nom_boutique || "";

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
      else setHeaderMetrics({});

      if (liveRes.ok && liveRes.data.success !== false) setLiveMetrics(liveRes.data);
      else setLiveMetrics(null);

      if (insightsRes.ok && insightsRes.data.success !== false) setInsightsData(insightsRes.data);
      else setInsightsData(null);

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
    { id: "products", icon: "cube-outline", label: "Produits", value: formatNumber(productCount), delta: "Catalogue boutique", deltaTone: "up", tint: "#7C3AED" },
    { id: "ord", icon: "cart-outline", label: "Commandes", value: formatNumber(pendingOrders + completedOrders), delta: formatDelta(headerMetrics.delta_orders_completed), deltaTone: numberValue(headerMetrics.delta_orders_completed) < 0 ? "down" : "up", tint: "#A855F7" },
    { id: "vis", icon: "people-outline", label: "Visiteurs", value: formatNumber(visitsToday), delta: formatDelta(headerMetrics.delta_pageviews || changes.visits), deltaTone: numberValue(headerMetrics.delta_pageviews || changes.visits) < 0 ? "down" : "up", tint: "#EC4899" },
    { id: "conv", icon: "trending-up", label: "Taux de conversion", value: formatPercent(liveMetrics?.conversion_rate), delta: `${formatNumber(purchases)} achats`, deltaTone: "up", tint: "#22C55E" },
  ];

  const navSections: { title: string; items: { id: string; icon: IconName; label: string; badge?: string; badgeColor?: string }[] }[] = [
    {
      title: "PRINCIPAL",
      items: [
        { id: "overview", icon: "grid-outline", label: "Vue d'ensemble" },
        { id: "myboutique", icon: "storefront-outline", label: "Visiter ma boutique" },
        { id: "orders", icon: "cart-outline", label: "Commandes", badge: pendingOrders > 0 ? formatNumber(pendingOrders) : undefined, badgeColor: "#7C3AED" },
        { id: "live", icon: "videocam-outline", label: "Live Shopping" },
      ],
    },
    {
      title: "CATALOGUE",
      items: [
        { id: "products", icon: "cube-outline", label: "Gestion des produits" },
        { id: "promos", icon: "pricetags-outline", label: "Promotions" },
        { id: "marketing", icon: "megaphone-outline", label: "Marketing" },
      ],
    },
    {
      title: "ENGAGEMENT",
      items: [
        { id: "delivery", icon: "car-outline", label: "Livraison" },
      ],
    },
    {
      title: "ANALYSES",
      items: [
        { id: "analytics", icon: "stats-chart-outline", label: "Analyses" },
        { id: "reports", icon: "document-text-outline", label: "Rapports" },
        { id: "config", icon: "settings-outline", label: "Configuration" },
      ],
    },
  ];

  const inventoryParts = [
    { label: "Catalogue", value: productCount, pct: productCount > 0 ? 100 : 0, color: "#7C3AED" },
    { label: "Commandes en attente", value: pendingOrders, pct: productCount > 0 ? Math.min(100, Math.round((pendingOrders / Math.max(1, productCount)) * 100)) : 0, color: "#A855F7" },
    { label: "Messages non lus", value: numberValue(headerMetrics.unread_messages), pct: 0, color: "#EC4899" },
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
    color: alert.type === "warning" ? "#F59E0B" : alert.type === "success" ? "#22C55E" : "#A855F7",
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
    { id: "product", icon: "add-circle", label: "Nouveau produit", color: "#7C3AED", onPress: () => {
      setFabOpen(false);
      if (!user?.boutique_id || !user?.type_boutique_id) {
        Alert.alert("Boutique introuvable", "Aucune boutique active n'est associée à votre compte. Créez votre boutique avant de publier un produit.");
        return;
      }
      setPublishOpen(true);
    } },
    { id: "promo", icon: "pricetag", label: "Créer promo", color: "#EC4899", onPress: () => { setFabOpen(false); setPromoOpen(true); } },
    { id: "live", icon: "videocam", label: "Démarrer live", color: "#EF4444", onPress: () => { setFabOpen(false); setLiveOpen(true); } },
    { id: "broadcast", icon: "megaphone", label: "Annonce", color: "#F97316", onPress: () => { setFabOpen(false); setAnnounceOpen(true); } },
    { id: "support", icon: "headset", label: "Support", color: "#22C55E", onPress: () => { setFabOpen(false); setSupportOpen(true); } },
  ];

  return (
    <SafeAreaView edges={["left", "right"] as const} style={styles.safe}>
      {/* Top bar — glued to the very top across the whole dashboard */}
      <View style={[styles.topBar, styles.topBarCompact]}>
        <Pressable accessibilityRole="button" style={styles.iconBtn} onPress={() => setDrawerOpen(true)}>
          <Ionicons name="menu" size={16} color={styles._text} />
        </Pressable>
        <View style={styles.topCenter}>
          <Text style={styles.boutiqueName} numberOfLines={1}>
            {user?.nom_boutique || "Ma boutique"}
          </Text>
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
          hideHeader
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
        <OrdersScreen />
      ) : activeNav === "promos" ? (
        <PromotionsScreen />
      ) : activeNav === "marketing" ? (
        <MarketingScreen onOpenConversation={onOpenConversation} />
      ) : activeNav === "delivery" ? (
        <DeliveryScreen />
      ) : activeNav === "reports" ? (
        <ReportsScreen />
      ) : activeNav === "config" ? (
        <ConfigScreen />
      ) : (
      <ScrollView
        style={{ flex: 1 }}
        contentContainerStyle={styles.scroll}
        showsVerticalScrollIndicator={false}
        refreshControl={<RefreshControl refreshing={dashboardRefreshing} onRefresh={() => void loadDashboard(true)} tintColor="#A855F7" />}
      >
        {/* Boutique ratings strip */}
        <View style={styles.ratingsStrip}>
          <View style={styles.ratingMain}>
            <Ionicons name="star" size={11} color="#FACC15" />
            <Text style={styles.ratingScore}>{avgRating > 0 ? avgRating.toFixed(1).replace(".", ",") : "0,0"}</Text>
            <Text style={styles.ratingMeta}>· {formatNumber(reviewCount)} avis</Text>
          </View>
          <View style={styles.ratingSep} />
          <RatingChip icon="cube" tint="#7C3AED" label="Produit" value={productRating > 0 ? productRating.toFixed(1).replace(".", ",") : "0,0"} />
          <RatingChip icon="chatbubble-ellipses" tint="#22C55E" label="Avis" value={formatNumber(productReviewCount)} />
          <RatingChip icon="people" tint="#06B6D4" label="Abonnés" value={formatNumber(headerMetrics.followers_count || headerMetrics.subscribers_active)} />
          <View style={{ flex: 1 }} />
          <Pressable accessibilityRole="button" style={styles.datePill}>
            <Ionicons name="calendar-outline" size={9} color="#A855F7" />
            <Text style={styles.datePillText}>{new Date().toLocaleDateString("fr-FR")}</Text>
          </Pressable>
        </View>

        {dashboardLoading ? (
          <View style={styles.card}>
            <View style={styles.row}>
              <ActivityIndicator size="small" color="#A855F7" />
              <Text style={styles.softCardSub}>Chargement des donnees fournisseur...</Text>
            </View>
          </View>
        ) : null}

        {dashboardError ? (
          <View style={styles.card}>
            <View style={styles.row}>
              <Ionicons name="alert-circle-outline" size={16} color="#F59E0B" />
              <Text style={[styles.softCardSub, { flex: 1 }]}>{dashboardError}</Text>
            </View>
          </View>
        ) : null}

        {/* KPI 2x2 */}
        <View style={styles.kpiGrid}>
          {kpis.map((k) => (
            <KpiCard key={k.id} kpi={k} styles={styles} />
          ))}
        </View>

        {/* Performance & Flux */}
        <View style={styles.card}>
          <View style={styles.cardHeader}>
            <Text style={styles.cardTitle}>Performance & Flux</Text>
            <Pressable accessibilityRole="button" style={styles.miniChip}>
              <Text style={styles.miniChipText}>7 derniers jours</Text>
              <Ionicons name="chevron-down" size={10} color={styles._muted} />
            </Pressable>
          </View>
          <View style={styles.legendRow}>
            <Legend color="#7C3AED" label="Revenus" styles={styles} />
            <Legend color="#A855F7" label="Commandes" styles={styles} />
            <Legend color="#F97316" label="Visiteurs" styles={styles} />
          </View>
          <ChartArea styles={styles} values={hourlyValues} />
          <View style={styles.miniSummaryRow}>
            <SummaryCell value={formatNumber(productCount)} label="Produits" delta="Catalogue" styles={styles} />
            <SummaryCell value={formatNumber(completedOrders + pendingOrders)} label="Commandes" delta={formatDelta(headerMetrics.delta_orders_completed)} styles={styles} />
            <SummaryCell value={formatNumber(visitsToday)} label="Visiteurs" delta={formatDelta(headerMetrics.delta_pageviews || changes.visits)} styles={styles} />
            <SummaryCell value={formatPercent(liveMetrics?.conversion_rate)} label="Conversion" delta={`${formatNumber(purchases)} achats`} styles={styles} />
          </View>
        </View>

        {/* Inventaire & Communauté */}
        <View style={styles.card}>
          <View style={styles.cardHeader}>
            <Text style={styles.cardTitle}>Inventaire & Communauté</Text>
            <Ionicons name="ellipsis-horizontal" size={14} color={styles._muted} />
          </View>
          <View style={styles.donutRow}>
            <FakeDonut total={formatNumber(productCount)} caption="Produits au total" parts={inventoryParts} styles={styles} />
            <View style={{ flex: 1, gap: 6 }}>
              {inventoryParts.map((p) => (
                <View key={p.label} style={styles.donutLegendRow}>
                  <View style={[styles.legendDot, { backgroundColor: p.color }]} />
                  <Text style={styles.donutLegendLabel} numberOfLines={1}>{p.label}</Text>
                  <Text style={styles.donutLegendValue}>{p.value}</Text>
                  <Text style={styles.donutLegendPct}>({p.pct}%)</Text>
                </View>
              ))}
            </View>
          </View>
          <View style={styles.twoCol}>
            <View style={styles.softCard}>
              <Text style={styles.softCardTitle}>Avis produits</Text>
              <View style={styles.row}>
                <Text style={styles.bigValue}>{productRating > 0 ? productRating.toFixed(1).replace(".", ",") : "0,0"}</Text>
                <Ionicons name="star" size={14} color="#FACC15" />
              </View>
              <Text style={styles.softCardSub}>Note moyenne</Text>
              <Text style={styles.deltaUp}>{formatNumber(productReviewCount)} avis verifies</Text>
            </View>
            <View style={styles.softCard}>
              <Text style={styles.softCardTitle}>Communauté</Text>
              <Text style={styles.bigValue}>{formatNumber(numberValue(headerMetrics.subscribers_active))}</Text>
              <Text style={styles.softCardSub}>Abonnés</Text>
              <Text style={styles.deltaUp}>Actifs</Text>
            </View>
          </View>
        </View>

        {/* Analytique en temps réel */}
        <View style={styles.card}>
          <View style={styles.cardHeader}>
            <View style={styles.row}>
              <Text style={styles.cardTitle}>Analytique en temps réel</Text>
              <View style={styles.livePulse} />
              <Text style={styles.liveText}>Mise à jour en temps réel</Text>
            </View>
          </View>
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8, paddingRight: 4 }}>
            {realtime.map((m) => (
              <RealTimeCard key={m.id} metric={m} styles={styles} />
            ))}
          </ScrollView>
        </View>

        {/* Mini metrics row */}
        <View style={styles.miniGrid}>
          {miniMetrics.map((m) => (
            <View key={m.label} style={styles.miniCard}>
              <Text style={styles.miniCardLabel}>{m.label}</Text>
              <View style={styles.row}>
                <Text style={styles.miniCardValue}>{m.value}</Text>
                <Text style={styles.deltaUp}>{m.delta}</Text>
              </View>
            </View>
          ))}
        </View>

        {/* Comportement & Événements */}
        <View style={styles.card}>
          <View style={styles.cardHeader}>
            <Text style={styles.cardTitle}>Comportement des visiteurs</Text>
          </View>
          <View style={styles.donutRow}>
            <FakeDonut
              total={formatNumber(visitsToday)}
              caption="Visiteurs"
              parts={[
                { label: "Visites", value: visitsToday, pct: visitsToday > 0 ? 100 : 0, color: "#7C3AED" },
                { label: "Actifs", value: numberValue(liveMetrics?.active_users), pct: visitsToday > 0 ? Math.min(100, Math.round((numberValue(liveMetrics?.active_users) / visitsToday) * 100)) : 0, color: "#EC4899" },
              ]}
              styles={styles}
            />
            <View style={{ flex: 1, gap: 6 }}>
              <View style={styles.donutLegendRow}>
                <View style={[styles.legendDot, { backgroundColor: "#7C3AED" }]} />
                <Text style={styles.donutLegendLabel}>Visites</Text>
                <Text style={styles.donutLegendValue}>{formatNumber(visitsToday)}</Text>
              </View>
              <View style={styles.donutLegendRow}>
                <View style={[styles.legendDot, { backgroundColor: "#EC4899" }]} />
                <Text style={styles.donutLegendLabel}>Actifs</Text>
                <Text style={styles.donutLegendValue}>{formatNumber(liveMetrics?.active_users)}</Text>
              </View>
              <View style={styles.tinyKpi}>
                <Text style={styles.tinyKpiLabel}>Pages / session</Text>
                <Text style={styles.tinyKpiValue}>{visitsToday > 0 ? (pageViewsToday / visitsToday).toFixed(2) : "0.00"}</Text>
              </View>
              <View style={styles.tinyKpi}>
                <Text style={styles.tinyKpiLabel}>Durée moyenne</Text>
                <Text style={styles.tinyKpiValue}>{formatDuration(liveMetrics?.avg_duration)}</Text>
              </View>
              <View style={styles.tinyKpi}>
                <Text style={styles.tinyKpiLabel}>Taux de rebond</Text>
                <Text style={[styles.tinyKpiValue, { color: "#EF4444" }]}>{formatPercent(liveMetrics?.bounce_rate)}</Text>
              </View>
            </View>
          </View>
        </View>

        <View style={styles.card}>
          <View style={styles.cardHeader}>
            <Text style={styles.cardTitle}>Événements</Text>
            <Pressable accessibilityRole="button"><Text style={styles.linkText}>Voir tout</Text></Pressable>
          </View>
          <View style={{ gap: 6 }}>
            {events.map((e) => (
              <View key={e.label} style={styles.eventRow}>
                <Text style={styles.eventLabel}>{e.label}</Text>
                <Text style={styles.eventValue}>{e.value}</Text>
              </View>
            ))}
          </View>
        </View>

        {/* Coupons / Fidélité / Clients */}
        <View style={styles.card}>
          <View style={styles.cardHeader}>
            <Text style={styles.cardTitle}>Coupons</Text>
            <Pressable accessibilityRole="button"><Text style={styles.linkText}>Voir tous</Text></Pressable>
          </View>
          <View style={{ gap: 6 }}>
            {coupons.length > 0 ? coupons.map((c) => (
              <View key={c.code} style={styles.couponRow}>
                <View style={styles.couponIcon}><Ionicons name="pricetag" size={12} color="#A855F7" /></View>
                <View style={{ flex: 1 }}>
                  <Text style={styles.couponCode}>{c.code}</Text>
                  <Text style={styles.couponDesc}>{c.desc}</Text>
                </View>
                <View style={{ alignItems: "flex-end" }}>
                  <Text style={styles.couponUsed}>{c.used} utilisés</Text>
                  <Text style={styles.couponExp}>Expire {c.exp}</Text>
                </View>
              </View>
            )) : <Text style={styles.softCardSub}>Aucun coupon actif pour cette boutique.</Text>}
          </View>
        </View>

        <View style={styles.twoCol}>
          <View style={[styles.card, { flex: 1, padding: 10 }]}>
            <Text style={styles.cardTitle}>Fidélité</Text>
            <View style={styles.row}>
              <Text style={styles.bigValue}>{formatNumber(favorites)}</Text>
              <Text style={styles.deltaUp}>{formatDelta(changes.favorites)}</Text>
            </View>
            <Text style={styles.softCardSub}>Membres fidèles</Text>
            <View style={styles.progressBar}><View style={[styles.progressFill, { width: "62%" }]} /></View>
            <View style={styles.row}>
              <Text style={styles.softCardSub}>Or</Text>
              <Text style={[styles.softCardSub, { marginLeft: "auto" }]}>Diamant</Text>
            </View>
            <Text style={styles.tinyKpiLabel}>6,200 / 10,000 pts</Text>
          </View>
          <View style={[styles.card, { flex: 1, padding: 10 }]}>
            <Text style={styles.cardTitle}>Clients</Text>
            <Text style={styles.bigValue}>{formatNumber(visitsToday)}</Text>
            <Text style={styles.softCardSub}>Total</Text>
            <View style={[styles.row, { marginTop: 4 }]}>
              <View style={[styles.legendDot, { backgroundColor: "#7C3AED" }]} />
              <Text style={styles.tinyKpiLabel}>Actifs {formatNumber(liveMetrics?.active_users)}</Text>
            </View>
            <View style={[styles.row, { marginTop: 2 }]}>
              <View style={[styles.legendDot, { backgroundColor: "#EC4899" }]} />
              <Text style={styles.tinyKpiLabel}>Pages vues {formatNumber(pageViewsToday)}</Text>
            </View>
          </View>
        </View>

        {/* Top produits */}
        <View style={styles.card}>
          <View style={styles.cardHeader}>
            <Text style={styles.cardTitle}>Top produits (24h)</Text>
            <Pressable accessibilityRole="button"><Text style={styles.linkText}>Voir tous</Text></Pressable>
          </View>
          <View style={styles.tableHeader}>
            <Text style={[styles.tableHeaderCell, { width: 18 }]}>#</Text>
            <Text style={[styles.tableHeaderCell, { flex: 1 }]}>Produit</Text>
            <Text style={[styles.tableHeaderCell, { width: 38, textAlign: "right" }]}>Ventes</Text>
            <Text style={[styles.tableHeaderCell, { width: 64, textAlign: "right" }]}>Revenus</Text>
          </View>
          {topProducts.length > 0 ? topProducts.map((p) => (
            <View key={p.rank} style={styles.productRow}>
              <Text style={[styles.productRank, { width: 18 }]}>{p.rank}</Text>
              <View style={styles.productThumb}>
                {p.imageUrl ? <Image source={{ uri: p.imageUrl }} style={StyleSheet.absoluteFillObject} /> : <Ionicons name="cube" size={12} color="#A855F7" />}
              </View>
              <Text style={[styles.productName, { flex: 1 }]} numberOfLines={1}>{p.name}</Text>
              <Text style={[styles.productCell, { width: 38, textAlign: "right" }]}>{p.sales}</Text>
              <Text style={[styles.productRevenue, { width: 64, textAlign: "right" }]}>{p.revenue}</Text>
            </View>
          )) : <Text style={styles.softCardSub}>Aucun produit consulte sur les dernieres 24h.</Text>}
        </View>

        {/* Live events feed */}
        <View style={styles.card}>
          <View style={styles.cardHeader}>
            <View style={styles.row}>
              <Text style={styles.cardTitle}>Flux d'événements en direct</Text>
              <View style={styles.livePulse} />
            </View>
            <Pressable accessibilityRole="button"><Text style={styles.linkText}>Voir tout</Text></Pressable>
          </View>
          <View style={{ gap: 8 }}>
            {liveEvents.length > 0 ? liveEvents.map((e, i) => (
              <View key={i} style={styles.feedRow}>
                <View style={[styles.feedIcon, { backgroundColor: `${e.color}22` }]}>
                  <Ionicons name={e.icon} size={12} color={e.color} />
                </View>
                <Text style={[styles.feedTitle, { flex: 1 }]} numberOfLines={1}>{e.title}</Text>
                <Text style={styles.feedTime}>{e.time}</Text>
              </View>
            )) : <Text style={styles.softCardSub}>Aucune alerte dynamique pour le moment.</Text>}
          </View>
        </View>

        {/* Distribution géographique */}
        <View style={styles.card}>
          <View style={styles.cardHeader}>
            <Text style={styles.cardTitle}>Distribution géographique</Text>
            <Ionicons name="globe-outline" size={14} color="#A855F7" />
          </View>
          {geo.length > 0 ? geo.map((g) => (
            <View key={g.label} style={styles.geoRow}>
              <Text style={{ fontSize: 14 }}>{g.flag}</Text>
              <View style={{ flex: 1 }}>
                <Text style={styles.geoLabel}>{g.label}</Text>
                <Text style={styles.feedTime}>{g.details}</Text>
              </View>
              <Text style={styles.geoPct}>{g.pct}</Text>
            </View>
          )) : <Text style={styles.softCardSub}>Aucune source de trafic enregistree aujourd'hui.</Text>}
        </View>

        {/* VIP banner */}
        <View style={styles.vipCard}>
          <View style={styles.vipBadge}>
            <Ionicons name="diamond" size={14} color="#FACC15" />
          </View>
          <View style={{ flex: 1 }}>
            <Text style={styles.vipTitle}>Nourú VIP</Text>
            <Text style={styles.vipSub}>Débloquez plus de fonctionnalités et d'avantages exclusifs.</Text>
          </View>
          <Pressable accessibilityRole="button" style={styles.vipBtn}>
            <Text style={styles.vipBtnText}>Découvrir</Text>
          </Pressable>
        </View>

        <View style={{ height: 120 }} />
      </ScrollView>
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
            <Ionicons name="add" size={24} color="#FFFFFF" />
          </Animated.View>
        </Pressable>
      </View>

      {/* Side drawer */}
      <Modal visible={drawerOpen} transparent animationType="fade" onRequestClose={() => setDrawerOpen(false)}>
        <Pressable style={styles.drawerBackdrop} onPress={() => setDrawerOpen(false)}>
          <Pressable style={styles.drawerPanel} onPress={() => {}}>
            <View style={styles.drawerHeader}>
              <Text style={styles.drawerBrand}>nourú</Text>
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
                <Text style={styles.drawerName}>{displayName}</Text>
                <Text style={styles.drawerRole}>Fournisseur vérifié</Text>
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
                        <Ionicons name={it.icon} size={14} color={isActive ? "#A855F7" : styles._muted} />
                        <Text style={[styles.drawerItemLabel, isActive && { color: "#A855F7" }]}>{it.label}</Text>
                        {it.badge ? (
                          <View style={[styles.drawerBadge, { backgroundColor: it.badgeColor || "#7C3AED" }]}>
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
          onPublished={() => { setPublishOpen(false); setEditProductId(null); }}
        />
      </Modal>

      <Modal visible={supportOpen} animationType="slide" onRequestClose={() => setSupportOpen(false)}>
        <SupportScreen onClose={() => setSupportOpen(false)} />
      </Modal>
      <Modal visible={announceOpen} animationType="slide" onRequestClose={() => setAnnounceOpen(false)}>
        <AnnouncementScreen onClose={() => setAnnounceOpen(false)} />
      </Modal>
      <Modal visible={liveOpen} animationType="slide" onRequestClose={() => setLiveOpen(false)}>
        <StartLiveScreen onClose={() => setLiveOpen(false)} onLaunch={(liveId) => { setLiveOpen(false); onOpenLive?.(liveId); }} />
      </Modal>
      <Modal visible={promoOpen} animationType="slide" onRequestClose={() => setPromoOpen(false)}>
        <CreatePromoScreen onClose={() => setPromoOpen(false)} />
      </Modal>
      <Modal visible={notifsOpen} animationType="slide" onRequestClose={() => setNotifsOpen(false)}>
        <SafeAreaView edges={["top", "left", "right", "bottom"] as const} style={{ flex: 1, backgroundColor: isDark ? "#0B0712" : "#F8FAFC" }}>
          <VendorNotificationsScreen onClose={() => setNotifsOpen(false)} />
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
            <View style={[styles.chartBar, { height: Math.max(2, (p / max) * 64), backgroundColor: "#7C3AED" }]} />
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
        <Ionicons name={metric.icon} size={11} color="#A855F7" />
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
  const bg = isDark ? "#0B0814" : "#F4F4F8";
  const cardBg = isDark ? "#15101F" : "#FFFFFF";
  const cardBorder = isDark ? "rgba(255,255,255,0.06)" : "#EAEAF0";
  const text = isDark ? "#FFFFFF" : "#1A1A2E";
  const muted = isDark ? "rgba(255,255,255,0.55)" : "#7A7A8A";
  const subtleBg = isDark ? "rgba(255,255,255,0.04)" : "#F1F1F6";

  return StyleSheet.create({
    _muted: muted as any,
    _text: text as any,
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
    datePill: { flexDirection: "row", alignItems: "center", gap: 3, paddingHorizontal: 7, paddingVertical: 3, borderRadius: 999, backgroundColor: "rgba(168,85,247,0.12)", borderWidth: 1, borderColor: "rgba(168,85,247,0.35)" },
    datePillText: { color: "#A855F7", fontSize: 8.5, fontWeight: "900" },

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
    iconBtn: { width: 32, height: 32, borderRadius: 16, alignItems: "center", justifyContent: "center", backgroundColor: subtleBg, borderWidth: 1, borderColor: cardBorder, position: "relative" },
    topCenter: { flexDirection: "row", alignItems: "center", gap: 6 },
    brandText: { color: "#A855F7", fontSize: 15, fontWeight: "900", letterSpacing: 0.3 },
    dot: { width: 3, height: 3, borderRadius: 1.5, backgroundColor: muted },
    topSubtitle: { color: text, fontSize: 11, fontWeight: "800" },
    boutiqueName: { color: text, fontSize: 14, fontWeight: "900", letterSpacing: 0.2, maxWidth: 220 },
    notifBadge: { position: "absolute", top: -3, right: -3, minWidth: 16, height: 16, paddingHorizontal: 4, borderRadius: 8, backgroundColor: "#EC4899", alignItems: "center", justifyContent: "center" },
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
    linkText: { color: "#A855F7", fontSize: 10, fontWeight: "800" },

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
    donutOuter: { width: 110, height: 110, borderRadius: 55, alignItems: "center", justifyContent: "center", borderWidth: 12, borderColor: "#7C3AED" },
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
    sparkBar: { flex: 1, backgroundColor: "#A855F7", borderRadius: 1, opacity: 0.7 },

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
    couponIcon: { width: 28, height: 28, borderRadius: 8, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(168,85,247,0.15)" },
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
    productThumb: { width: 22, height: 22, borderRadius: 6, alignItems: "center", justifyContent: "center", overflow: "hidden", backgroundColor: "rgba(168,85,247,0.15)" },
    productName: { color: text, fontSize: 10.5, fontWeight: "700" },
    productCell: { color: text, fontSize: 10, fontWeight: "800" },
    productRevenue: { color: "#22C55E", fontSize: 10, fontWeight: "900" },

    feedRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    feedIcon: { width: 26, height: 26, borderRadius: 8, alignItems: "center", justifyContent: "center" },
    feedTitle: { color: text, fontSize: 10.5, fontWeight: "700" },
    feedTime: { color: muted, fontSize: 9, fontWeight: "700" },

    geoRow: { flexDirection: "row", alignItems: "center", gap: 8, paddingVertical: 5, borderBottomWidth: 1, borderBottomColor: cardBorder },
    geoLabel: { color: text, fontSize: 11, fontWeight: "700" },
    geoPct: { color: "#A855F7", fontSize: 10.5, fontWeight: "900" },

    vipCard: { flexDirection: "row", alignItems: "center", gap: 10, padding: 12, borderRadius: 14, backgroundColor: "rgba(124,58,237,0.12)", borderWidth: 1, borderColor: "rgba(124,58,237,0.30)" },
    vipBadge: { width: 36, height: 36, borderRadius: 12, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(250,204,21,0.18)" },
    vipTitle: { color: text, fontSize: 12, fontWeight: "900" },
    vipSub: { color: muted, fontSize: 9.5, fontWeight: "600", marginTop: 2 },
    vipBtn: { backgroundColor: "#FACC15", paddingHorizontal: 12, paddingVertical: 6, borderRadius: 999 },
    vipBtnText: { color: "#0B0814", fontSize: 10, fontWeight: "900" },

    fabBackdrop: { ...StyleSheet.absoluteFillObject, backgroundColor: "rgba(0,0,0,0.4)" },
    fabContainer: { position: "absolute", right: 16, bottom: 100, alignItems: "flex-end", minWidth: 220 },
    fab: { width: 50, height: 50, borderRadius: 25, backgroundColor: "#7C3AED", alignItems: "center", justifyContent: "center", shadowColor: "#7C3AED", shadowOffset: { width: 0, height: 4 }, shadowOpacity: 0.4, shadowRadius: 8, elevation: 8 },
    fabItem: { position: "absolute", right: 0, bottom: 0, flexDirection: "row", alignItems: "center", gap: 8, minWidth: 220, justifyContent: "flex-end" },
    fabLabelChip: { backgroundColor: cardBg, borderWidth: 1, borderColor: cardBorder, paddingHorizontal: 10, paddingVertical: 6, borderRadius: 999, shadowColor: "#000", shadowOffset: { width: 0, height: 2 }, shadowOpacity: 0.2, shadowRadius: 4, elevation: 3 },
    fabLabelText: { color: text, fontSize: 10, fontWeight: "800" },
    fabMini: { width: 40, height: 40, borderRadius: 20, alignItems: "center", justifyContent: "center", shadowColor: "#000", shadowOffset: { width: 0, height: 3 }, shadowOpacity: 0.3, shadowRadius: 6, elevation: 6 },

    drawerBackdrop: { flex: 1, backgroundColor: "rgba(0,0,0,0.55)" },
    drawerPanel: { width: 250, height: "100%", backgroundColor: cardBg, borderRightWidth: 1, borderRightColor: cardBorder, paddingTop: 40, paddingHorizontal: 12, paddingBottom: 12 },
    drawerHeader: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", marginBottom: 12 },
    drawerBrand: { color: "#A855F7", fontSize: 18, fontWeight: "900" },
    drawerProfile: { flexDirection: "row", alignItems: "center", gap: 8, padding: 8, borderRadius: 10, backgroundColor: subtleBg, marginBottom: 6 },
    drawerAvatar: { width: 32, height: 32, borderRadius: 16, backgroundColor: subtleBg },
    drawerName: { color: text, fontSize: 11.5, fontWeight: "900" },
    drawerRole: { color: muted, fontSize: 9, fontWeight: "700" },
    drawerSection: { color: muted, fontSize: 9, fontWeight: "900", letterSpacing: 1, marginBottom: 4, paddingHorizontal: 4 },
    drawerItem: { flexDirection: "row", alignItems: "center", gap: 10, paddingHorizontal: 8, paddingVertical: 8, borderRadius: 8, marginBottom: 2 },
    drawerItemActive: { backgroundColor: "rgba(168,85,247,0.12)" },
    drawerItemLabel: { color: text, fontSize: 11, fontWeight: "700", flex: 1 },
    drawerBadge: { minWidth: 18, paddingHorizontal: 5, height: 16, borderRadius: 8, alignItems: "center", justifyContent: "center" },
    drawerBadgeText: { color: "#FFFFFF", fontSize: 8.5, fontWeight: "900" },
  } as any) as any;
}
