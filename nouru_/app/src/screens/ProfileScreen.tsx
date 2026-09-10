import React, { useCallback, useEffect, useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
  ActivityIndicator,
  Alert,
  Image,
  Modal,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Switch,
  Text,
  View,
} from "react-native";

import { apiGetJson, apiPostJson } from "../api/http";
import { endpoints } from "../api/endpoints";
import { useAuth } from "../auth/AuthContext";
import { useTheme } from "../context/ThemeContext";
import { useI18n } from "../context/I18nContext";
import PremiumClientProfile from "../components/profile/PremiumClientProfile";
import DateInputField from "../components/profile/DateInputField";
import { resolvePhotoUri, VENDOR_FALLBACK_AVATAR } from "../utils/userPhoto";
import BoutiqueScreen, { type BoutiqueRef } from "./BoutiqueScreen";
import ProductDetailsScreen from "./ProductDetailsScreen";
import type { Product } from "../types/Product";
import { useRealtimeInbox } from "../hooks/useRealtimeInbox";

type Props = {
  onOpenDashboard?: () => void;
  onOpenCart?: () => void;
  onOpenNotifications?: () => void;
  onOpenMessages?: () => void;
  onOpenPrivacy?: () => void;
  onOpenTerms?: () => void;
  onOpenDeleteAccount?: () => void;
};

type MenuItem = {
  id: string;
  icon: keyof typeof Ionicons.glyphMap;
  label: string;
  badge?: string;
  badgeColor?: string;
  onPress?: () => void;
};

type ProfileUser = {
  display_name?: string;
  full_name?: string;
  firstname?: string;
  lastname?: string;
  email?: string;
  phone?: string;
  date_of_birth?: string;
  photo?: string | null;
  city?: string;
  country?: string;
  boutique_id?: number;
  nom_boutique?: string;
  type_boutique_id?: number;
  buyer_mode?: boolean;
};

type VendorBoutique = {
  id?: number;
  boutique_id?: number;
  nom_boutique?: string;
  name?: string;
  category?: string;
  description?: string;
  email?: string;
  phone?: string;
  address?: string;
  city?: string;
  country?: string;
  is_active?: boolean;
  verified?: boolean;
  kyc_status?: string;
  date_creation?: string;
  last_activity?: string;
  logo_url?: string | null;
  banner_url?: string | null;
  followers?: number;
  review_count?: number;
  avg_rating?: number;
  products_count?: number;
};

type VendorStats = {
  products_count?: number;
  active_products?: number;
  inactive_products?: number;
  featured_products?: number;
  low_stock_products?: number;
  orders_total?: number;
  orders_pending?: number;
  orders_completed_today?: number;
  shipping_completed_today?: number;
  revenue_total?: number;
  customers_count?: number;
  subscribers_active?: number;
  reviews_count?: number;
  avg_rating?: number;
  unread_messages?: number;
  coupons_active?: number;
  pageviews_today?: number;
  delta_pageviews?: number;
  delta_orders_completed?: number;
  conversion_rate?: number;
  product_views_24h?: number;
  add_to_cart_24h?: number;
  wishlist_24h?: number;
  shares_24h?: number;
  coupon_events_24h?: number;
  unique_visitors_24h?: number;
  cart_conversion_rate?: number;
  retention_rate?: number;
  top_country_24h?: string;
  top_product_24h?: string;
};

type VendorProfileResponse = {
  success: boolean;
  error?: string;
  user?: ProfileUser;
  boutique?: VendorBoutique | null;
  vendor_stats?: VendorStats | null;
  vendor_trust?: {
    badge?: string;
    score?: number;
    label?: string;
    color?: string;
  } | null;
};

function numberValue(value: unknown): number {
  const n = Number(value ?? 0);
  return Number.isFinite(n) ? n : 0;
}

function formatCount(value: unknown): string {
  const n = numberValue(value);
  if (n >= 1_000_000) return `${(n / 1_000_000).toFixed(1).replace(".0", "")}M`;
  if (n >= 1_000) return `${(n / 1_000).toFixed(n >= 10_000 ? 0 : 1).replace(".0", "")}K`;
  return String(Math.round(n));
}

function formatMoney(value: unknown): string {
  return `${numberValue(value).toLocaleString("fr-FR", { maximumFractionDigits: 0 })} FC`;
}

function formatDelta(value: unknown): string {
  const n = numberValue(value);
  return `${n > 0 ? "+" : ""}${n.toFixed(1).replace(".0", "")}%`;
}

function cleanText(value: unknown): string {
  return String(value ?? "").trim();
}

function vendorKycLabel(value: unknown) {
  const raw = cleanText(value).toLowerCase();
  if (["verified", "approved", "verifie", "vérifié", "valid"].includes(raw)) return "Vérifié";
  if (["pending", "review", "in_review", "submitted"].includes(raw)) return "En vérification";
  return "Identité à compléter";
}

export default function ProfileScreen({ onOpenDashboard, onOpenCart: _onOpenCart, onOpenNotifications, onOpenMessages, onOpenPrivacy, onOpenTerms, onOpenDeleteAccount }: Props) {
  const { user, profile, logout, refreshProfile, refreshMyBoutique, sessionId, activationJustCompleted, clearActivationWelcome } = useAuth();
  const { t } = useI18n();
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);
  const isVendor = user?.type_user === "fournisseur";
  const { unreadNotificationsCount, unreadMessagesCount } = useRealtimeInbox({ pollMs: 6000, enablePush: false, includeMessages: true });

  const [buyerMode, setBuyerMode] = useState(Boolean(user?.buyer_mode));
  const [buyerModeSaving, setBuyerModeSaving] = useState(false);
  const [notifEnabled, setNotifEnabled] = useState(true);
  const [boutiqueOpen, setBoutiqueOpen] = useState(false);
  const [clientBoutique, setClientBoutique] = useState<BoutiqueRef | null>(null);
  const [clientProduct, setClientProduct] = useState<Product | null>(null);
  const [clientBoutiqueProduct, setClientBoutiqueProduct] = useState<Product | null>(null);
  const [boutiqueProduct, setBoutiqueProduct] = useState<Product | null>(null);
  const [vendorData, setVendorData] = useState<VendorProfileResponse | null>(null);
  const [vendorLoading, setVendorLoading] = useState(false);
  const [vendorError, setVendorError] = useState<string | null>(null);
  const [vendorBirthDate, setVendorBirthDate] = useState("");
  const [vendorSaving, setVendorSaving] = useState(false);
  const [vendorMessage, setVendorMessage] = useState<{ type: "success" | "error"; text: string } | null>(null);

  useEffect(() => {
    if (!activationJustCompleted) return;
    const timer = setTimeout(() => clearActivationWelcome(), 6500);
    return () => clearTimeout(timer);
  }, [activationJustCompleted, clearActivationWelcome]);

  const loadVendorProfile = useCallback(async () => {
    if (!sessionId || !isVendor) return;
    setVendorLoading(true);
    setVendorError(null);
    try {
      const res = await apiGetJson<VendorProfileResponse>(endpoints.profile.getProfile.path, { sessionId, timeoutMs: 10000 });
      if (!res.ok || !res.data?.success) {
        setVendorError((res.ok ? res.data.error : res.error) || "Profil fournisseur indisponible.");
        return;
      }
      setVendorData(res.data);
      setVendorBirthDate(cleanText(res.data.user?.date_of_birth));
    } finally {
      setVendorLoading(false);
    }
  }, [isVendor, sessionId]);

  useEffect(() => {
    if (!profile) void refreshProfile();
  }, [profile, refreshProfile]);

  useEffect(() => {
    const saved = vendorData?.user?.buyer_mode ?? profile?.buyer_mode ?? user?.buyer_mode;
    if (typeof saved === "boolean") setBuyerMode(saved);
  }, [profile?.buyer_mode, user?.buyer_mode, vendorData?.user?.buyer_mode]);

  const updateBuyerMode = useCallback(async (nextValue: boolean) => {
    if (!sessionId || buyerModeSaving) return;
    setBuyerModeSaving(true);
    const previous = buyerMode;
    setBuyerMode(nextValue);
    try {
      const res = await apiPostJson<{ success?: boolean; error?: string }>(
        endpoints.profile.updateProfile.path,
        { action: "buyer_mode", buyer_mode: nextValue ? 1 : 0 },
        { sessionId, timeoutMs: 8000 }
      );
      if (!res.ok || !res.data?.success) {
        setBuyerMode(previous);
        Alert.alert("Mode d'achat", (res.ok ? res.data?.error : res.error) || "La modification n'a pas pu etre enregistree.");
        return;
      }
      await refreshProfile();
    } finally {
      setBuyerModeSaving(false);
    }
  }, [buyerMode, buyerModeSaving, refreshProfile, sessionId]);

  useEffect(() => {
    if (!isVendor) return;
    if (user && !user.boutique_id) void refreshMyBoutique();
    void loadVendorProfile();
  }, [isVendor, loadVendorProfile, refreshMyBoutique, user]);

  const refreshVendor = useCallback(async () => {
    await refreshProfile();
    await refreshMyBoutique();
    await loadVendorProfile();
  }, [loadVendorProfile, refreshMyBoutique, refreshProfile]);

  const saveVendorBirthDate = useCallback(async () => {
    if (!sessionId) return;
    setVendorSaving(true);
    setVendorMessage(null);
    try {
      const res = await apiPostJson<{ success?: boolean; error?: string }>(
        endpoints.profile.updateProfile.path,
        { date_of_birth: vendorBirthDate },
        { sessionId, timeoutMs: 10000 }
      );
      if (!res.ok || !res.data?.success) {
        setVendorMessage({
          type: "error",
          text: (res.ok ? res.data?.error : res.error) || "La date de naissance n'a pas pu etre enregistree.",
        });
        return;
      }
      setVendorMessage({ type: "success", text: "Date de naissance mise a jour avec succes." });
      await refreshVendor();
    } finally {
      setVendorSaving(false);
    }
  }, [refreshVendor, sessionId, vendorBirthDate]);

  const vendorUser = vendorData?.user;
  const vendorBoutique = vendorData?.boutique || null;
  const vendorStats = vendorData?.vendor_stats || {};
  const vendorTrust = vendorData?.vendor_trust || null;
  const shopName = cleanText(vendorBoutique?.nom_boutique || vendorBoutique?.name || user?.nom_boutique);

  const displayName =
    shopName ||
    profile?.display_name ||
    vendorUser?.display_name ||
    profile?.full_name ||
    vendorUser?.full_name ||
    [profile?.firstname, profile?.lastname].filter(Boolean).join(" ") ||
    user?.name ||
    "Client NOURU";

  const avatarUri = resolvePhotoUri(
    vendorBoutique?.logo_url || user?.photo || vendorUser?.photo || profile?.photo,
    VENDOR_FALLBACK_AVATAR
  );
  const coverImage = vendorBoutique?.banner_url || vendorBoutique?.logo_url || avatarUri;
  const boutiqueId = numberValue(vendorBoutique?.id || vendorBoutique?.boutique_id || user?.boutique_id);
  const vendorRating = numberValue(vendorStats.avg_rating || vendorBoutique?.avg_rating);
  const reviewCount = numberValue(vendorStats.reviews_count || vendorBoutique?.review_count);
  const vendorNotificationCount = unreadNotificationsCount;
  const productsCount = numberValue(vendorStats.products_count || vendorBoutique?.products_count);
  const activeProducts = numberValue(vendorStats.active_products || productsCount);
  const ordersTotal = numberValue(vendorStats.orders_total);
  const ordersPending = numberValue(vendorStats.orders_pending);
  const customersCount = numberValue(vendorStats.customers_count);
  const couponsActive = numberValue(vendorStats.coupons_active);
  const lowStockProducts = numberValue(vendorStats.low_stock_products);
  const followersCount = numberValue(vendorStats.subscribers_active || vendorBoutique?.followers);
  const pageviewsToday = numberValue(vendorStats.pageviews_today);
  const conversionRate = numberValue(vendorStats.conversion_rate);
  const deltaPageviews = numberValue(vendorStats.delta_pageviews);
  const productViews24h = numberValue(vendorStats.product_views_24h);
  const addToCart24h = numberValue(vendorStats.add_to_cart_24h);
  const wishlist24h = numberValue(vendorStats.wishlist_24h);
  const shares24h = numberValue(vendorStats.shares_24h);
  const couponEvents24h = numberValue(vendorStats.coupon_events_24h);
  const uniqueVisitors24h = numberValue(vendorStats.unique_visitors_24h);
  const cartConversionRate = numberValue(vendorStats.cart_conversion_rate);
  const retentionRate = numberValue(vendorStats.retention_rate);
  const topCountry24h = cleanText(vendorStats.top_country_24h);
  const topProduct24h = cleanText(vendorStats.top_product_24h);

  const myBoutique: BoutiqueRef = {
    id: boutiqueId > 0 ? String(boutiqueId) : "me",
    name: shopName || displayName || "Ma boutique",
    coverImage,
    rating: vendorRating,
    category: vendorBoutique?.category || "Boutique fournisseur",
    city: vendorBoutique?.city || profile?.city || "",
    products: productsCount,
  };

  const openClientBoutique = useCallback((boutiqueId: string) => {
    const id = String(boutiqueId || "").trim();
    if (!id) return;
    setClientBoutique({
      id,
      name: "Boutique NOURU",
      rating: 0,
      category: "Boutique",
      city: "",
      products: 0,
    });
  }, []);

  const welcomeModal = (
    <ActivationWelcomeModal
      visible={activationJustCompleted}
      onStart={clearActivationWelcome}
      styles={styles}
    />
  );

  if (!isVendor) {
    return (
      <>
        <PremiumClientProfile
          displayName={displayName}
          avatarUri={avatarUri}
          onOpenProduct={setClientProduct}
          onOpenBoutique={openClientBoutique}
          onOpenNotifications={onOpenNotifications}
          onOpenPrivacy={onOpenPrivacy}
          onOpenTerms={onOpenTerms}
          onOpenDeleteAccount={onOpenDeleteAccount}
        />
        <Modal visible={!!clientProduct} animationType="slide" onRequestClose={() => setClientProduct(null)}>
          <ProductDetailsScreen
            product={clientProduct}
            onBack={() => setClientProduct(null)}
          />
        </Modal>
        <Modal visible={!!clientBoutique} animationType="slide" onRequestClose={() => setClientBoutique(null)}>
          {clientBoutique ? (
            <BoutiqueScreen
              boutique={clientBoutique}
              onBack={() => setClientBoutique(null)}
              onOpenProduct={setClientBoutiqueProduct}
            />
          ) : null}
          <Modal visible={!!clientBoutiqueProduct} animationType="slide" onRequestClose={() => setClientBoutiqueProduct(null)}>
            <ProductDetailsScreen
              product={clientBoutiqueProduct}
              onBack={() => setClientBoutiqueProduct(null)}
            />
          </Modal>
        </Modal>
        {welcomeModal}
      </>
    );
  }

  const manageItems: MenuItem[] = [
    { id: "dash", icon: "grid-outline", label: "Tableau de bord", onPress: onOpenDashboard },
    { id: "products", icon: "cube-outline", label: "Mes produits", badge: formatCount(productsCount) },
    { id: "orders", icon: "bag-handle-outline", label: "Mes commandes", badge: formatCount(ordersPending || ordersTotal), badgeColor: "#7C3AED" },
    { id: "clients", icon: "people-outline", label: "Mes clients", badge: customersCount ? formatCount(customersCount) : undefined },
    { id: "stats", icon: "stats-chart-outline", label: "Mes statistiques" },
    { id: "revenue", icon: "cash-outline", label: "Mes revenus" },
    { id: "coupons", icon: "pricetags-outline", label: "Mes coupons & promotions", badge: couponsActive ? formatCount(couponsActive) : undefined, badgeColor: "#F97316" },
    { id: "inventory", icon: "file-tray-stacked-outline", label: "Inventaire & stock", badge: lowStockProducts ? formatCount(lowStockProducts) : undefined, badgeColor: "#EF4444" },
    { id: "shipping", icon: "car-outline", label: "Expédition & livraison" },
    { id: "reviews", icon: "star-outline", label: "Avis & réputation", badge: reviewCount ? formatCount(reviewCount) : undefined },
  ];

  const accountItems: MenuItem[] = [
    { id: "vprofile", icon: "person-circle-outline", label: "Profil fournisseur" },
    { id: "billing", icon: "card-outline", label: "Abonnement & facturation" },
    { id: "settings", icon: "settings-outline", label: "Paramètres de la boutique" },
    { id: "team", icon: "people-circle-outline", label: "Mon équipe & rôles" },
    { id: "verif", icon: "shield-checkmark-outline", label: "Vérification & badges" },
    { id: "tax", icon: "document-text-outline", label: "Documents & fiscalité" },
    { id: "privacy", icon: "lock-closed-outline", label: "Politique de confidentialite", onPress: onOpenPrivacy },
    { id: "terms", icon: "document-text-outline", label: "Conditions d'utilisation", onPress: onOpenTerms },
    { id: "delete", icon: "trash-outline", label: "Supprimer mon compte", badge: "Sensible", badgeColor: "#EF4444", onPress: onOpenDeleteAccount },
    { id: "help", icon: "help-buoy-outline", label: "Centre d'aide" },
  ];

  return (
    <View style={styles.root}>
      <ScrollView
        style={{ flex: 1 }}
        contentContainerStyle={styles.scroll}
        refreshControl={<RefreshControl refreshing={vendorLoading} onRefresh={refreshVendor} tintColor="#A855F7" />}
        showsVerticalScrollIndicator={false}
      >
        {/* Top bar */}
        <View style={styles.topBar}>
          <Pressable accessibilityRole="button" onPress={refreshVendor} style={styles.iconBtn}>
            {vendorLoading ? <ActivityIndicator size="small" color="#A855F7" /> : <Ionicons name="refresh-outline" size={15} color={styles._text} />}
          </Pressable>
          <Text style={styles.topTitle}>Profil fournisseur</Text>
          <View style={styles.topActions}>
            <Pressable accessibilityRole="button" accessibilityLabel="Messages" onPress={onOpenMessages} style={styles.iconBtn}>
              <View>
                <Ionicons name="chatbubble-ellipses-outline" size={15} color={styles._text} />
                {unreadMessagesCount > 0 ? <View style={styles.notifBadge}><Text style={styles.notifBadgeText}>{formatCount(unreadMessagesCount)}</Text></View> : null}
              </View>
            </Pressable>
            <Pressable accessibilityRole="button" accessibilityLabel="Notifications" onPress={onOpenNotifications} style={styles.iconBtn}>
              <View>
                <Ionicons name="notifications-outline" size={15} color={styles._text} />
                {vendorNotificationCount > 0 ? <View style={styles.notifBadge}><Text style={styles.notifBadgeText}>{formatCount(vendorNotificationCount)}</Text></View> : null}
              </View>
            </Pressable>
          </View>
        </View>

        {vendorError ? (
          <View style={styles.alertCard}>
            <Ionicons name="alert-circle-outline" size={16} color="#F59E0B" />
            <Text style={styles.alertText}>{vendorError}</Text>
          </View>
        ) : null}

        {/* Header */}
        <View style={styles.headerCard}>
          <View style={styles.avatarWrap}>
            <View style={styles.avatar}>
              <Image
                source={{ uri: avatarUri }}
                style={StyleSheet.absoluteFillObject}
              />
            </View>
            <View style={styles.onlineDot} />
          </View>
          <View style={{ flex: 1, gap: 3 }}>
            <View style={styles.row}>
              <Text style={styles.shopName}>{displayName}</Text>
              {vendorBoutique?.verified || vendorBoutique?.is_active ? <Ionicons name="checkmark-circle" size={13} color="#A855F7" /> : null}
            </View>
            <View style={styles.row}>
              <Text style={styles.shopMeta}>{vendorBoutique?.is_active === false ? "Boutique en attente" : "Fournisseur actif"}</Text>
              <Ionicons name="information-circle-outline" size={11} color={styles._muted} />
            </View>
            <View style={[styles.row, { gap: 6 }]}>
              <View style={styles.row}>
                <Ionicons name="star" size={11} color="#FACC15" />
                <Text style={styles.rating}>{vendorRating > 0 ? vendorRating.toFixed(1) : "0.0"}</Text>
                <Text style={styles.reviews}>({formatCount(reviewCount)} avis)</Text>
              </View>
              <View style={styles.premiumChip}>
                <Text style={styles.premiumChipText}>{vendorTrust?.badge || (vendorBoutique?.verified ? "Vérifié" : vendorKycLabel(vendorBoutique?.kyc_status))}</Text>
              </View>
            </View>
          </View>
        </View>

        {/* Quick action cards */}
        <View style={styles.quickRow}>
          <QuickCard icon="storefront-outline" title="Espace vendeur" subtitle="Gérer ma boutique" onPress={onOpenDashboard} styles={styles} />
          <QuickCard icon="storefront" title="Voir ma boutique" subtitle="Voir ma page publique" onPress={() => setBoutiqueOpen(true)} styles={styles} />
        </View>

        {/* Sales & performance */}
        <View style={styles.sectionCard}>
          <View style={styles.sectionHeader}>
            <Text style={styles.sectionTitle}>Ventes & performance</Text>
            <Pressable accessibilityRole="button" style={styles.row}>
              <Text style={styles.linkText}>Voir tout</Text>
              <Ionicons name="chevron-forward" size={11} color="#A855F7" />
            </Pressable>
          </View>
          <View style={styles.statsRow}>
            <StatBox value={formatMoney(vendorStats.revenue_total)} label="Ventes totales" styles={styles} />
            <StatBox value={formatCount(ordersTotal)} label="Commandes" styles={styles} />
            <StatBox value={vendorRating > 0 ? vendorRating.toFixed(1) : "0.0"} label="Note moyenne" styles={styles} />
          </View>
          <View style={styles.miniStatsRow}>
            <MiniStat icon="trending-up" label={formatDelta(deltaPageviews)} sub="trafic" tone={deltaPageviews >= 0 ? "up" : "muted"} styles={styles} />
            <MiniStat icon="people" label={formatCount(pageviewsToday)} sub="visiteurs" tone="muted" styles={styles} />
            <MiniStat icon="cart" label={`${conversionRate.toFixed(1).replace(".0", "")}%`} sub="conversion" tone="muted" styles={styles} />
          </View>
        </View>

        <View style={styles.sectionCard}>
          <View style={styles.sectionHeader}>
            <Text style={styles.sectionTitle}>Flux & analytics temps réel</Text>
            <Text style={styles.linkText}>24h</Text>
          </View>
          <View style={styles.statsRow}>
            <StatBox value={formatCount(productViews24h)} label="Vues produit" styles={styles} />
            <StatBox value={formatCount(addToCart24h)} label="Ajouts panier" styles={styles} />
            <StatBox value={`${cartConversionRate.toFixed(1).replace(".0", "")}%`} label="Conv. panier" styles={styles} />
          </View>
          <View style={styles.miniStatsRow}>
            <MiniStat icon="heart" label={formatCount(wishlist24h)} sub="favoris" tone="muted" styles={styles} />
            <MiniStat icon="megaphone" label={formatCount(couponEvents24h)} sub="coupons/campagnes" tone="muted" styles={styles} />
            <MiniStat icon="share-social" label={formatCount(shares24h)} sub="partages" tone="muted" styles={styles} />
          </View>
          <InfoLine icon="people-outline" label="Visiteurs uniques" value={formatCount(uniqueVisitors24h)} styles={styles} />
          <InfoLine icon="repeat-outline" label="Rétention communauté" value={`${retentionRate.toFixed(1).replace(".0", "")}%`} styles={styles} />
          <InfoLine icon="globe-outline" label="Pays le plus actif" value={topCountry24h || "Non disponible"} styles={styles} />
          <InfoLine icon="flame-outline" label="Top produit 24h" value={topProduct24h || "Pas encore assez d'activité"} styles={styles} />
        </View>

        <View style={styles.sectionCard}>
          <View style={styles.sectionHeader}>
            <Text style={styles.sectionTitle}>Confiance fournisseur</Text>
            <Text style={styles.linkText}>{Number(vendorTrust?.score || 0)} / 100</Text>
          </View>
          <View style={styles.trustTrack}>
            <View style={[styles.trustFill, { width: `${Math.max(0, Math.min(100, Number(vendorTrust?.score || 0)))}%`, backgroundColor: vendorTrust?.color || "#7C3AED" }]} />
          </View>
          <Text style={styles.shopMeta}>{vendorTrust?.label || "Score calculé avec ventes, avis, livraisons réussies et vérification KYC."}</Text>
        </View>

        <View style={styles.sectionCard}>
          <Text style={styles.sectionTitle}>Informations boutique</Text>
          <InfoLine icon="storefront-outline" label="Boutique" value={shopName || "Non renseignee"} styles={styles} />
          <InfoLine icon="pricetag-outline" label="Catégorie" value={vendorBoutique?.category || "Non renseignee"} styles={styles} />
          <InfoLine icon="location-outline" label="Adresse" value={[vendorBoutique?.address, vendorBoutique?.city, vendorBoutique?.country].filter(Boolean).join(", ") || "Non renseignee"} styles={styles} />
          <InfoLine icon="call-outline" label="Téléphone" value={vendorBoutique?.phone || vendorUser?.phone || "Non renseigne"} styles={styles} />
          <InfoLine icon="mail-outline" label="E-mail" value={vendorBoutique?.email || vendorUser?.email || user?.email || "Non renseigne"} styles={styles} />
          {vendorBoutique?.description ? <InfoLine icon="document-text-outline" label="Description" value={vendorBoutique.description} styles={styles} /> : null}
        </View>

        <View style={styles.sectionCard}>
          <Text style={styles.sectionTitle}>Informations personnelles</Text>
          <InfoLine icon="person-outline" label="Nom" value={displayName || "Non renseigne"} styles={styles} />
          <InfoLine icon="call-outline" label="Telephone" value={vendorUser?.phone || user?.phone || "Non renseigne"} styles={styles} />
          <InfoLine icon="mail-outline" label="E-mail" value={vendorUser?.email || user?.email || "Non renseigne"} styles={styles} />
          <DateInputField
            label="Date de naissance"
            value={vendorBirthDate}
            onChange={setVendorBirthDate}
            textColor={styles._text}
            mutedColor={styles._muted}
            backgroundColor={styles._cardBg}
            borderColor={styles._cardBorder}
          />
          {vendorMessage ? (
            <View style={[styles.feedbackBox, vendorMessage.type === "success" ? styles.feedbackSuccess : styles.feedbackError]}>
              <Text style={styles.feedbackText}>{vendorMessage.text}</Text>
            </View>
          ) : null}
          <Pressable
            accessibilityRole="button"
            disabled={vendorSaving}
            onPress={() => {
              void saveVendorBirthDate();
            }}
            style={[styles.primaryActionButton, vendorSaving && { opacity: 0.7 }]}
          >
            {vendorSaving ? <ActivityIndicator size="small" color="#FFFFFF" /> : <Text style={styles.primaryActionText}>Enregistrer la date de naissance</Text>}
          </Pressable>
        </View>

        {/* Boost card */}
        <View style={styles.boostCard}>
          <View style={{ flex: 1, gap: 4 }}>
            <Text style={styles.boostTitle}>Boostez vos ventes</Text>
            <Text style={styles.boostText}>{formatCount(activeProducts)} produits actifs, {formatCount(followersCount)} abonnés et {formatCount(pageviewsToday)} visites aujourd'hui.</Text>
            <Pressable accessibilityRole="button" style={styles.boostBtn}>
              <Text style={styles.boostBtnText}>Booster ma boutique</Text>
            </Pressable>
          </View>
          <View style={styles.boostIllu}>
            <Ionicons name="trending-up" size={42} color="rgba(168,85,247,0.45)" />
          </View>
        </View>

        {/* Manage shop */}
        <View style={styles.sectionCard}>
          <Text style={styles.sectionTitle}>Gestion de ma boutique</Text>
          <View style={styles.menuList}>
            {manageItems.map((it, i) => (
              <MenuRow key={it.id} item={it} divider={i < manageItems.length - 1} styles={styles} />
            ))}
          </View>
        </View>

        {/* Account */}
        <View style={styles.sectionCard}>
          <Text style={styles.sectionTitle}>Mon compte</Text>
          <View style={styles.menuList}>
            {accountItems.map((it, i) => (
              <MenuRow key={it.id} item={it} divider={i < accountItems.length - 1} styles={styles} />
            ))}
          </View>
        </View>

        {/* Preferences */}
        <View style={styles.sectionCard}>
          <Text style={styles.sectionTitle}>Préférences</Text>
          <View style={styles.menuList}>
            <View style={styles.toggleRow}>
              <View style={styles.menuLeft}>
                <View style={styles.menuIcon}><Ionicons name="notifications-outline" size={14} color="#A855F7" /></View>
                <View style={{ flex: 1 }}>
                  <Text style={styles.menuLabel}>Notifications push</Text>
                  <Text style={styles.menuHint}>Commandes, messages, avis</Text>
                </View>
              </View>
              <Switch
                value={notifEnabled}
                onValueChange={setNotifEnabled}
                trackColor={{ false: "#3F3F46", true: "#7C3AED" }}
                thumbColor="#FFFFFF"
              />
            </View>
          </View>
        </View>

        {/* Buyer mode */}
        <View style={styles.buyerCard}>
          <View style={{ flex: 1 }}>
            <Text style={styles.buyerTitle}>Mode d'achat</Text>
            <Text style={styles.buyerLink}>Passer en mode client</Text>
            <Text style={styles.buyerHint}>Achetez des produits en tant que client tout en gardant votre espace vendeur.</Text>
          </View>
          <Switch
            value={buyerMode}
            onValueChange={(value) => { void updateBuyerMode(value); }}
            disabled={buyerModeSaving}
            trackColor={{ false: "#3F3F46", true: "#7C3AED" }}
            thumbColor="#FFFFFF"
          />
        </View>

        {/* Logout */}
        <Pressable accessibilityRole="button" onPress={() => logout()} style={styles.logoutBtn}>
          <Ionicons name="log-out-outline" size={14} color="#EF4444" />
          <Text style={styles.logoutText}>{t("auth.logout") || "Se déconnecter"}</Text>
        </Pressable>

        <Text style={styles.versionText}>Nourú • v1.0.0</Text>

        <View style={{ height: 80 }} />
      </ScrollView>

      <Modal visible={boutiqueOpen} animationType="slide" onRequestClose={() => setBoutiqueOpen(false)}>
        <BoutiqueScreen
          boutique={myBoutique}
          onBack={() => setBoutiqueOpen(false)}
          onOpenProduct={(p) => setBoutiqueProduct(p)}
        />
        <Modal visible={!!boutiqueProduct} animationType="slide" onRequestClose={() => setBoutiqueProduct(null)}>
          <ProductDetailsScreen
            product={boutiqueProduct}
            onBack={() => setBoutiqueProduct(null)}
          />
        </Modal>
      </Modal>
      {welcomeModal}
    </View>
  );
}

function ActivationWelcomeModal({
  visible,
  onStart,
  styles,
}: {
  visible: boolean;
  onStart: () => void;
  styles: ReturnType<typeof makeStyles>;
}) {
  return (
    <Modal visible={visible} transparent animationType="fade" onRequestClose={onStart}>
      <View style={styles.welcomeOverlay}>
        <View style={styles.welcomeCard}>
          <View style={styles.welcomeIcon}>
            <Ionicons name="sparkles" size={34} color="#FFFFFF" />
          </View>
          <Text style={styles.welcomeTitle}>🎉 Bienvenue sur NOURU</Text>
          <Text style={styles.welcomeText}>
            Votre compte a été activé avec succès. Vous faites désormais partie de l'écosystème NOURU.
            Découvrez des milliers de produits, boutiques et opportunités en toute confiance.
          </Text>
          <Pressable accessibilityRole="button" onPress={onStart} style={styles.welcomeButton}>
            <Text style={styles.welcomeButtonText}>Commencer l'expérience</Text>
          </Pressable>
        </View>
      </View>
    </Modal>
  );
}

function QuickCard({
  icon,
  title,
  subtitle,
  onPress,
  styles,
}: {
  icon: keyof typeof Ionicons.glyphMap;
  title: string;
  subtitle: string;
  onPress?: () => void;
  styles: ReturnType<typeof makeStyles>;
}) {
  return (
    <Pressable accessibilityRole="button" onPress={onPress} style={styles.quickCard}>
      <View style={styles.quickIcon}><Ionicons name={icon} size={15} color="#A855F7" /></View>
      <View style={{ flex: 1 }}>
        <Text style={styles.quickTitle}>{title}</Text>
        <Text style={styles.quickSubtitle}>{subtitle}</Text>
      </View>
    </Pressable>
  );
}

function StatBox({ value, label, styles }: { value: string; label: string; styles: ReturnType<typeof makeStyles> }) {
  return (
    <View style={styles.statBox}>
      <Text style={styles.statValue}>{value}</Text>
      <Text style={styles.statLabel}>{label}</Text>
    </View>
  );
}

function MiniStat({
  icon,
  label,
  sub,
  tone,
  styles,
}: {
  icon: keyof typeof Ionicons.glyphMap;
  label: string;
  sub: string;
  tone: "up" | "muted";
  styles: ReturnType<typeof makeStyles>;
}) {
  return (
    <View style={styles.miniStat}>
      <Ionicons name={icon} size={12} color={tone === "up" ? "#22C55E" : "#A855F7"} />
      <View>
        <Text style={[styles.miniStatLabel, tone === "up" && { color: "#22C55E" }]}>{label}</Text>
        <Text style={styles.miniStatSub}>{sub}</Text>
      </View>
    </View>
  );
}

function MenuRow({
  item,
  divider,
  styles,
}: {
  item: MenuItem;
  divider: boolean;
  styles: ReturnType<typeof makeStyles>;
}) {
  return (
    <Pressable
      accessibilityRole="button"
      onPress={item.onPress}
      style={[styles.menuRow, divider && styles.menuDivider]}
    >
      <View style={styles.menuLeft}>
        <View style={styles.menuIcon}><Ionicons name={item.icon} size={14} color="#A855F7" /></View>
        <Text style={styles.menuLabel}>{item.label}</Text>
      </View>
      <View style={styles.menuRight}>
        {item.badge ? (
          <View style={[styles.menuBadge, item.badgeColor ? { backgroundColor: item.badgeColor } : null]}>
            <Text style={styles.menuBadgeText}>{item.badge}</Text>
          </View>
        ) : null}
        <Ionicons name="chevron-forward" size={13} color={styles._muted} />
      </View>
    </Pressable>
  );
}

function InfoLine({
  icon,
  label,
  value,
  styles,
}: {
  icon: keyof typeof Ionicons.glyphMap;
  label: string;
  value: string;
  styles: ReturnType<typeof makeStyles>;
}) {
  return (
    <View style={styles.infoLine}>
      <View style={styles.menuIcon}><Ionicons name={icon} size={14} color="#A855F7" /></View>
      <View style={styles.infoBody}>
        <Text style={styles.infoLabel}>{label}</Text>
        <Text style={styles.infoValue}>{value}</Text>
      </View>
    </View>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0B0814" : "#F4F4F8";
  const cardBg = isDark ? "#15101F" : "#FFFFFF";
  const cardBorder = isDark ? "rgba(255,255,255,0.06)" : "#EAEAF0";
  const text = isDark ? "#FFFFFF" : "#1A1A2E";
  const muted = isDark ? "rgba(255,255,255,0.55)" : "#7A7A8A";
  const subtleBg = isDark ? "rgba(255,255,255,0.04)" : "#F1F1F6";

  const sheet = StyleSheet.create({
    root: { flex: 1, backgroundColor: bg },
    row: { flexDirection: "row", alignItems: "center", gap: 4 },
    scroll: { padding: 12, gap: 12 },

    topBar: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "space-between",
      paddingVertical: 4,
    },
    topActions: { flexDirection: "row", alignItems: "center", gap: 7 },
    iconBtn: { width: 32, height: 32, borderRadius: 16, alignItems: "center", justifyContent: "center", backgroundColor: cardBg, borderWidth: 1, borderColor: cardBorder },
    topTitle: { color: text, fontSize: 14, fontWeight: "900" },
    notifBadge: { position: "absolute", top: -4, right: -6, minWidth: 14, height: 14, paddingHorizontal: 3, borderRadius: 7, backgroundColor: "#7C3AED", alignItems: "center", justifyContent: "center" },
    notifBadgeText: { color: "#FFFFFF", fontSize: 8, fontWeight: "900" },
    alertCard: { flexDirection: "row", alignItems: "center", gap: 8, paddingHorizontal: 10, paddingVertical: 9, borderRadius: 12, backgroundColor: "rgba(245,158,11,0.10)", borderWidth: 1, borderColor: "rgba(245,158,11,0.30)" },
    alertText: { flex: 1, color: text, fontSize: 10.5, fontWeight: "700", lineHeight: 14 },

    headerCard: { flexDirection: "row", alignItems: "center", gap: 12, paddingVertical: 4 },
    avatarWrap: { width: 60, height: 60, position: "relative" },
    avatar: { width: 60, height: 60, borderRadius: 30, overflow: "hidden", backgroundColor: subtleBg, borderWidth: 2, borderColor: "#7C3AED" },
    onlineDot: { position: "absolute", right: 2, bottom: 2, width: 12, height: 12, borderRadius: 6, backgroundColor: "#22C55E", borderWidth: 2, borderColor: bg },
    shopName: { color: text, fontSize: 15, fontWeight: "900" },
    shopMeta: { color: muted, fontSize: 10, fontWeight: "700" },
    rating: { color: text, fontSize: 11, fontWeight: "900" },
    reviews: { color: muted, fontSize: 10, fontWeight: "700" },
    premiumChip: { paddingHorizontal: 8, paddingVertical: 2, borderRadius: 999, backgroundColor: "rgba(168,85,247,0.20)", borderWidth: 1, borderColor: "rgba(168,85,247,0.40)" },
    premiumChipText: { color: "#A855F7", fontSize: 9, fontWeight: "900" },

    quickRow: { flexDirection: "row", gap: 10 },
    quickCard: { flex: 1, flexDirection: "row", alignItems: "center", gap: 8, padding: 10, borderRadius: 12, backgroundColor: cardBg, borderWidth: 1, borderColor: cardBorder },
    quickIcon: { width: 30, height: 30, borderRadius: 9, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(168,85,247,0.18)" },
    quickTitle: { color: text, fontSize: 11, fontWeight: "900" },
    quickSubtitle: { color: muted, fontSize: 9, fontWeight: "600", marginTop: 1 },

    sectionCard: { backgroundColor: cardBg, borderRadius: 14, borderWidth: 1, borderColor: cardBorder, paddingHorizontal: 12, paddingVertical: 12, gap: 10 },
    sectionHeader: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    sectionTitle: { color: text, fontSize: 13, fontWeight: "900" },
    linkText: { color: "#A855F7", fontSize: 10.5, fontWeight: "800" },

    statsRow: { flexDirection: "row", gap: 8 },
    statBox: { flex: 1, alignItems: "center", paddingVertical: 8, borderRadius: 10, backgroundColor: subtleBg, borderWidth: 1, borderColor: cardBorder, gap: 2 },
    statValue: { color: text, fontSize: 13.5, fontWeight: "900" },
    statLabel: { color: muted, fontSize: 9, fontWeight: "700" },

    miniStatsRow: { flexDirection: "row", gap: 8 },
    miniStat: { flex: 1, flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 6, paddingVertical: 5, borderRadius: 8, backgroundColor: subtleBg },
    miniStatLabel: { color: text, fontSize: 10, fontWeight: "900" },
    miniStatSub: { color: muted, fontSize: 8.5, fontWeight: "700" },
    trustTrack: { height: 8, borderRadius: 999, overflow: "hidden", backgroundColor: isDark ? "rgba(255,255,255,0.10)" : "#E7E7EF" },
    trustFill: { height: 8, borderRadius: 999, backgroundColor: "#7C3AED" },

    infoLine: { flexDirection: "row", alignItems: "flex-start", gap: 10, paddingVertical: 3 },
    infoBody: { flex: 1, gap: 2 },
    infoLabel: { color: muted, fontSize: 9.5, fontWeight: "800" },
    infoValue: { color: text, fontSize: 11.2, fontWeight: "700", lineHeight: 15 },

    boostCard: { flexDirection: "row", alignItems: "center", gap: 10, padding: 12, borderRadius: 14, backgroundColor: "rgba(124,58,237,0.10)", borderWidth: 1, borderColor: "rgba(124,58,237,0.30)" },
    boostTitle: { color: text, fontSize: 12.5, fontWeight: "900" },
    boostText: { color: muted, fontSize: 10, fontWeight: "600", lineHeight: 13 },
    boostBtn: { alignSelf: "flex-start", marginTop: 4, backgroundColor: "#7C3AED", paddingHorizontal: 12, paddingVertical: 7, borderRadius: 999 },
    boostBtnText: { color: "#FFFFFF", fontSize: 10.5, fontWeight: "900" },
    boostIllu: { width: 70, height: 70, borderRadius: 12, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(168,85,247,0.10)" },

    menuList: { gap: 0 },
    menuRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", paddingVertical: 11 },
    menuDivider: { borderBottomWidth: 1, borderBottomColor: cardBorder },
    menuLeft: { flexDirection: "row", alignItems: "center", gap: 10, flex: 1 },
    menuIcon: { width: 26, height: 26, borderRadius: 8, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(168,85,247,0.14)" },
    menuLabel: { color: text, fontSize: 11.5, fontWeight: "700" },
    menuRight: { flexDirection: "row", alignItems: "center", gap: 6 },
    menuBadge: { minWidth: 18, paddingHorizontal: 6, height: 16, borderRadius: 8, backgroundColor: "#7C3AED", alignItems: "center", justifyContent: "center" },
    menuBadgeText: { color: "#FFFFFF", fontSize: 9, fontWeight: "900" },
    menuHint: { color: muted, fontSize: 9, fontWeight: "600", marginTop: 1 },
    toggleRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", paddingVertical: 4 },

    buyerCard: { flexDirection: "row", alignItems: "center", gap: 10, padding: 12, borderRadius: 14, backgroundColor: cardBg, borderWidth: 1, borderColor: cardBorder },
    buyerTitle: { color: text, fontSize: 12, fontWeight: "900" },
    buyerLink: { color: "#A855F7", fontSize: 10.5, fontWeight: "800", marginTop: 1 },
    buyerHint: { color: muted, fontSize: 9.5, fontWeight: "600", marginTop: 4, lineHeight: 12 },
    feedbackBox: { paddingHorizontal: 10, paddingVertical: 9, borderRadius: 12, borderWidth: 1 },
    feedbackSuccess: { backgroundColor: "rgba(34,197,94,0.12)", borderColor: "rgba(34,197,94,0.24)" },
    feedbackError: { backgroundColor: "rgba(239,68,68,0.12)", borderColor: "rgba(239,68,68,0.24)" },
    feedbackText: { color: text, fontSize: 11, fontWeight: "700", lineHeight: 15 },
    primaryActionButton: {
      minHeight: 44,
      borderRadius: 14,
      backgroundColor: "#7C3AED",
      alignItems: "center",
      justifyContent: "center",
    },
    primaryActionText: { color: "#FFFFFF", fontSize: 12.5, fontWeight: "900" },

    logoutBtn: { flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 6, paddingVertical: 12, borderRadius: 12, backgroundColor: "rgba(239,68,68,0.10)", borderWidth: 1, borderColor: "rgba(239,68,68,0.30)" },
    logoutText: { color: "#EF4444", fontSize: 11.5, fontWeight: "900" },
    versionText: { color: muted, fontSize: 9, fontWeight: "700", textAlign: "center", marginTop: 4 },
    welcomeOverlay: {
      flex: 1,
      justifyContent: "center",
      padding: 20,
      backgroundColor: "rgba(3,6,17,0.82)",
    },
    welcomeCard: {
      alignItems: "center",
      gap: 14,
      padding: 22,
      borderRadius: 28,
      backgroundColor: isDark ? "#111827" : "#FFFFFF",
      borderWidth: 1,
      borderColor: "rgba(168,85,247,0.30)",
      shadowColor: "#7C3AED",
      shadowOpacity: 0.34,
      shadowRadius: 28,
      elevation: 16,
    },
    welcomeIcon: {
      width: 74,
      height: 74,
      borderRadius: 24,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "#7C3AED",
      shadowColor: "#A855F7",
      shadowOpacity: 0.35,
      shadowRadius: 18,
      elevation: 10,
    },
    welcomeTitle: { color: text, fontSize: 22, lineHeight: 28, fontWeight: "900", textAlign: "center" },
    welcomeText: { color: muted, fontSize: 13, lineHeight: 20, fontWeight: "700", textAlign: "center" },
    welcomeButton: {
      alignSelf: "stretch",
      minHeight: 48,
      borderRadius: 16,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "#7C3AED",
      marginTop: 4,
    },
    welcomeButtonText: { color: "#FFFFFF", fontSize: 13, fontWeight: "900" },
  });
  return {
    ...sheet,
    _muted: muted,
    _text: text,
    _cardBg: cardBg,
    _cardBorder: cardBorder,
  } as typeof sheet & {
    _muted: string;
    _text: string;
    _cardBg: string;
    _cardBorder: string;
  };
}
