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

import { apiGetJson, apiPostJson, peekApiCache } from "../api/http";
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
  danger?: boolean;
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
  const [infoOpen, setInfoOpen] = useState(false);

  useEffect(() => {
    if (!activationJustCompleted) return;
    const timer = setTimeout(() => clearActivationWelcome(), 6500);
    return () => clearTimeout(timer);
  }, [activationJustCompleted, clearActivationWelcome]);

  const loadVendorProfile = useCallback(async () => {
    if (!sessionId || !isVendor) return;
    setVendorLoading(true);
    setVendorError(null);
    // Dernier profil connu affiché tout de suite, puis remplacé par la réponse du serveur.
    const cacheKey = `profile.vendor.${String(sessionId).slice(-16)}`;
    const cached = await peekApiCache<VendorProfileResponse>(cacheKey, 7 * 24 * 3600 * 1000);
    if (cached?.success) setVendorData((current) => current ?? cached);
    try {
      const res = await apiGetJson<VendorProfileResponse>(endpoints.profile.getProfile.path, { sessionId, timeoutMs: 10000, cacheKey });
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
          onLogout={() => logout()}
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
    { id: "orders", icon: "bag-handle-outline", label: "Commandes", badge: ordersPending ? formatCount(ordersPending) : undefined, badgeColor: ACCENT, onPress: onOpenDashboard },
    { id: "products", icon: "cube-outline", label: "Produits", badge: productsCount ? formatCount(productsCount) : undefined, onPress: onOpenDashboard },
    { id: "inventory", icon: "file-tray-stacked-outline", label: "Stock faible", badge: lowStockProducts ? formatCount(lowStockProducts) : undefined, badgeColor: ACCENT, onPress: onOpenDashboard },
    { id: "coupons", icon: "pricetags-outline", label: "Coupons & promotions", badge: couponsActive ? formatCount(couponsActive) : undefined, onPress: onOpenDashboard },
    { id: "reviews", icon: "star-outline", label: "Avis clients", badge: reviewCount ? formatCount(reviewCount) : undefined, onPress: onOpenDashboard },
    { id: "stats", icon: "stats-chart-outline", label: "Statistiques & revenus", onPress: onOpenDashboard },
  ];

  const accountItems: MenuItem[] = [
    { id: "vprofile", icon: "person-outline", label: "Informations personnelles", onPress: () => setInfoOpen(true) },
    { id: "privacy", icon: "lock-closed-outline", label: "Politique de confidentialité", onPress: onOpenPrivacy },
    { id: "terms", icon: "document-text-outline", label: "Conditions d'utilisation", onPress: onOpenTerms },
    { id: "delete", icon: "trash-outline", label: "Supprimer mon compte", danger: true, onPress: onOpenDeleteAccount },
  ];

  const trustScore = Math.max(0, Math.min(100, Number(vendorTrust?.score || 0)));
  const statusLabel = vendorBoutique?.is_active === false ? "Boutique en attente de validation" : "Boutique active";

  return (
    <View style={styles.root}>
      <ScrollView
        style={{ flex: 1 }}
        contentContainerStyle={styles.scroll}
        refreshControl={<RefreshControl refreshing={vendorLoading} onRefresh={refreshVendor} tintColor={styles._text} />}
        showsVerticalScrollIndicator={false}
      >
        {/* En-tête */}
        <View style={styles.header}>
          <View style={styles.avatar}>
            <Image source={{ uri: avatarUri }} style={StyleSheet.absoluteFillObject} />
          </View>
          <View style={{ flex: 1, gap: 2 }}>
            <View style={styles.row}>
              <Text style={styles.shopName} numberOfLines={1}>{displayName}</Text>
              {vendorBoutique?.verified ? <Ionicons name="checkmark-circle" size={15} color={styles._text} /> : null}
            </View>
            <Text style={styles.meta} numberOfLines={1}>
              {`${statusLabel} · ★ ${vendorRating > 0 ? vendorRating.toFixed(1) : "0.0"} (${formatCount(reviewCount)} avis)`}
            </Text>
            <Text style={styles.meta} numberOfLines={1}>{vendorTrust?.badge || (vendorBoutique?.verified ? "Fournisseur vérifié" : vendorKycLabel(vendorBoutique?.kyc_status))}</Text>
          </View>
          <Pressable accessibilityRole="button" accessibilityLabel="Messages" onPress={onOpenMessages} style={styles.iconBtn}>
            <Ionicons name="chatbubble-ellipses-outline" size={17} color={styles._text} />
            {unreadMessagesCount > 0 ? <View style={styles.badgeDot}><Text style={styles.badgeDotText}>{formatCount(unreadMessagesCount)}</Text></View> : null}
          </Pressable>
          <Pressable accessibilityRole="button" accessibilityLabel="Notifications" onPress={onOpenNotifications} style={styles.iconBtn}>
            <Ionicons name="notifications-outline" size={17} color={styles._text} />
            {vendorNotificationCount > 0 ? <View style={styles.badgeDot}><Text style={styles.badgeDotText}>{formatCount(vendorNotificationCount)}</Text></View> : null}
          </Pressable>
        </View>

        {vendorError ? (
          <View style={styles.alertCard}><Text style={styles.alertText}>{vendorError}</Text></View>
        ) : null}

        {/* Actions principales */}
        <View style={styles.actionsRow}>
          <Pressable accessibilityRole="button" onPress={onOpenDashboard} style={[styles.actionBtn, styles.actionBtnDark]}>
            <Text style={[styles.actionText, styles.actionTextDark]}>Espace vendeur</Text>
          </Pressable>
          <Pressable accessibilityRole="button" onPress={() => setBoutiqueOpen(true)} style={styles.actionBtn}>
            <Text style={styles.actionText}>Voir ma boutique</Text>
          </Pressable>
        </View>

        {/* Chiffres clés */}
        <View style={styles.kpiStrip}>
          {([
            ["Ventes", formatMoney(vendorStats.revenue_total)],
            ["Commandes", formatCount(ordersTotal)],
            ["À traiter", formatCount(ordersPending)],
            ["Abonnés", formatCount(followersCount)],
          ] as const).map(([label, value], i) => (
            <View key={label} style={[styles.kpiCell, i > 0 && styles.kpiDivider]}>
              <Text style={[styles.kpiValue, label === "À traiter" && ordersPending > 0 && { color: ACCENT }]} numberOfLines={1} adjustsFontSizeToFit>{value}</Text>
              <Text style={styles.kpiLabel}>{label}</Text>
            </View>
          ))}
        </View>

        {/* Activité des dernières 24 h */}
        <View style={styles.card}>
          <View style={styles.cardHead}>
            <Text style={styles.cardTitle}>Activité · 24 h</Text>
            <Text style={[styles.delta, { color: deltaPageviews >= 0 ? "#15803D" : "#B91C1C" }]}>{`${formatDelta(deltaPageviews)} trafic`}</Text>
          </View>
          <View style={styles.grid}>
            {([
              ["Visites", formatCount(pageviewsToday)],
              ["Visiteurs uniques", formatCount(uniqueVisitors24h)],
              ["Vues produit", formatCount(productViews24h)],
              ["Ajouts panier", formatCount(addToCart24h)],
              ["Conversion", `${conversionRate.toFixed(1).replace(".0", "")}%`],
              ["Conv. panier", `${cartConversionRate.toFixed(1).replace(".0", "")}%`],
              ["Favoris", formatCount(wishlist24h)],
              ["Partages", formatCount(shares24h)],
              ["Campagnes", formatCount(couponEvents24h)],
            ] as const).map(([label, value]) => (
              <View key={label} style={styles.gridCell}>
                <Text style={styles.gridValue}>{value}</Text>
                <Text style={styles.gridLabel} numberOfLines={1}>{label}</Text>
              </View>
            ))}
          </View>
          <View style={styles.lines}>
            <InfoLine label="Produit le plus vu" value={topProduct24h || "Pas encore assez d'activité"} styles={styles} />
            <InfoLine label="Pays le plus actif" value={topCountry24h || "—"} styles={styles} />
            <InfoLine label="Rétention" value={`${retentionRate.toFixed(1).replace(".0", "")}%`} styles={styles} last />
          </View>
        </View>

        {/* Confiance */}
        <View style={styles.card}>
          <View style={styles.cardHead}>
            <Text style={styles.cardTitle}>Indice de confiance</Text>
            <Text style={styles.cardValue}>{`${trustScore} / 100`}</Text>
          </View>
          <View style={styles.track}><View style={[styles.trackFill, { width: `${trustScore}%` }]} /></View>
          <Text style={styles.meta}>{vendorTrust?.label || "Calculé à partir des ventes, des avis, des livraisons réussies et de la vérification d'identité."}</Text>
        </View>

        {/* Gestion */}
        <View style={styles.listCard}>
          <Text style={styles.listTitle}>Gestion de la boutique</Text>
          {manageItems.map((it, i) => (
            <MenuRow key={it.id} item={it} divider={i < manageItems.length - 1} styles={styles} />
          ))}
        </View>

        {/* Boutique */}
        <View style={styles.card}>
          <Text style={styles.cardTitle}>Ma boutique</Text>
          <View style={styles.lines}>
            <InfoLine label="Nom" value={shopName || "Non renseigné"} styles={styles} />
            <InfoLine label="Catégorie" value={vendorBoutique?.category || "Non renseignée"} styles={styles} />
            <InfoLine label="Adresse" value={[vendorBoutique?.address, vendorBoutique?.city, vendorBoutique?.country].filter(Boolean).join(", ") || "Non renseignée"} styles={styles} />
            <InfoLine label="Téléphone" value={vendorBoutique?.phone || vendorUser?.phone || "Non renseigné"} styles={styles} />
            <InfoLine label="E-mail" value={vendorBoutique?.email || vendorUser?.email || user?.email || "Non renseigné"} styles={styles} last />
          </View>
        </View>

        {/* Préférences */}
        <View style={styles.listCard}>
          <Text style={styles.listTitle}>Préférences</Text>
          <View style={[styles.toggleRow, styles.menuDivider]}>
            <View style={{ flex: 1 }}>
              <Text style={styles.menuLabel}>Notifications</Text>
              <Text style={styles.menuHint}>Commandes, retraits, messages et avis</Text>
            </View>
            <Switch value={notifEnabled} onValueChange={setNotifEnabled} trackColor={{ false: styles._track, true: ACCENT }} thumbColor="#FFFFFF" />
          </View>
          <View style={styles.toggleRow}>
            <View style={{ flex: 1 }}>
              <Text style={styles.menuLabel}>Mode d'achat</Text>
              <Text style={styles.menuHint}>Acheter comme client en gardant votre espace vendeur</Text>
            </View>
            <Switch
              value={buyerMode}
              onValueChange={(value) => { void updateBuyerMode(value); }}
              disabled={buyerModeSaving}
              trackColor={{ false: styles._track, true: ACCENT }}
              thumbColor="#FFFFFF"
            />
          </View>
        </View>

        {/* Compte */}
        <View style={styles.listCard}>
          <Text style={styles.listTitle}>Mon compte</Text>
          {accountItems.map((it, i) => (
            <MenuRow key={it.id} item={it} divider={i < accountItems.length - 1} styles={styles} />
          ))}
        </View>

        <Pressable accessibilityRole="button" onPress={() => logout()} style={styles.logoutBtn}>
          <Text style={styles.logoutText}>{t("auth.logout") || "Se déconnecter"}</Text>
        </Pressable>
        <Text style={styles.versionText}>Nourú · v1.0.0</Text>
        <View style={{ height: 80 }} />
      </ScrollView>

      {/* Informations personnelles */}
      <Modal visible={infoOpen} animationType="slide" transparent onRequestClose={() => setInfoOpen(false)}>
        <View style={styles.sheetBackdrop}>
          <View style={styles.sheet}>
            <View style={styles.sheetHandle} />
            <View style={styles.cardHead}>
              <Text style={styles.cardTitle}>Informations personnelles</Text>
              <Pressable accessibilityRole="button" onPress={() => setInfoOpen(false)} hitSlop={8}>
                <Ionicons name="close" size={20} color={styles._text} />
              </Pressable>
            </View>
            <View style={styles.lines}>
              <InfoLine label="Nom" value={vendorUser?.full_name || vendorUser?.display_name || displayName || "Non renseigné"} styles={styles} />
              <InfoLine label="Téléphone" value={vendorUser?.phone || user?.phone || "Non renseigné"} styles={styles} />
              <InfoLine label="E-mail" value={vendorUser?.email || user?.email || "Non renseigné"} styles={styles} last />
            </View>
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
            <Pressable accessibilityRole="button" disabled={vendorSaving} onPress={() => { void saveVendorBirthDate(); }} style={[styles.primaryActionButton, vendorSaving && { opacity: 0.7 }]}>
              {vendorSaving ? <ActivityIndicator size="small" color={styles._onInk} /> : <Text style={styles.primaryActionText}>Enregistrer</Text>}
            </Pressable>
          </View>
        </View>
      </Modal>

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

const ACCENT = "#C8441A";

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
          <Text style={styles.welcomeBrand}>Nourú<Text style={{ color: ACCENT }}>.</Text></Text>
          <Text style={styles.welcomeTitle}>Bienvenue sur Nourú</Text>
          <Text style={styles.welcomeText}>
            Votre compte est activé. Découvrez des milliers de produits, de boutiques et d'opportunités en toute confiance.
          </Text>
          <Pressable accessibilityRole="button" onPress={onStart} style={styles.welcomeButton}>
            <Text style={styles.welcomeButtonText}>Commencer</Text>
          </Pressable>
        </View>
      </View>
    </Modal>
  );
}

function MenuRow({ item, divider, styles }: { item: MenuItem; divider: boolean; styles: ReturnType<typeof makeStyles> }) {
  const color = item.danger ? "#B91C1C" : styles._text;
  return (
    <Pressable accessibilityRole="button" onPress={item.onPress} style={({ pressed }) => [styles.menuRow, divider && styles.menuDivider, pressed && { opacity: 0.6 }]}>
      <Ionicons name={item.icon} size={18} color={color} />
      <Text style={[styles.menuLabel, { flex: 1, color }]}>{item.label}</Text>
      {item.badge ? (
        <View style={[styles.menuBadge, item.badgeColor ? { backgroundColor: item.badgeColor } : null]}>
          <Text style={[styles.menuBadgeText, item.badgeColor ? { color: "#FFFFFF" } : null]}>{item.badge}</Text>
        </View>
      ) : null}
      {!item.danger ? <Ionicons name="chevron-forward" size={14} color={styles._muted} /> : null}
    </Pressable>
  );
}

function InfoLine({ label, value, styles, last }: { label: string; value: string; styles: ReturnType<typeof makeStyles>; last?: boolean }) {
  return (
    <View style={[styles.infoLine, !last && styles.menuDivider]}>
      <Text style={styles.infoLabel}>{label}</Text>
      <Text style={styles.infoValue} numberOfLines={2}>{value}</Text>
    </View>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0F0F0F" : "#FFFFFF";
  const cardBg = isDark ? "#181818" : "#FFFFFF";
  const cardBorder = isDark ? "rgba(255,255,255,0.09)" : "#E5E3DE";
  const surface = isDark ? "rgba(255,255,255,0.05)" : "#F1F0ED";
  const text = isDark ? "#F5F5F4" : "#141414";
  const muted = isDark ? "rgba(255,255,255,0.58)" : "#6B6B6B";
  const onInk = isDark ? "#141414" : "#FFFFFF";

  const sheet = StyleSheet.create({
    root: { flex: 1, backgroundColor: bg },
    row: { flexDirection: "row", alignItems: "center", gap: 5 },
    scroll: { paddingHorizontal: 16, paddingTop: 10, gap: 16 },

    header: { flexDirection: "row", alignItems: "center", gap: 12 },
    avatar: { width: 58, height: 58, borderRadius: 29, overflow: "hidden", backgroundColor: surface },
    shopName: { color: text, fontSize: 18, fontWeight: "900", letterSpacing: -0.3, flexShrink: 1 },
    meta: { color: muted, fontSize: 12 },
    iconBtn: { width: 38, height: 38, borderRadius: 19, alignItems: "center", justifyContent: "center", backgroundColor: surface },
    badgeDot: { position: "absolute", top: -2, right: -2, minWidth: 16, height: 16, paddingHorizontal: 4, borderRadius: 8, backgroundColor: ACCENT, alignItems: "center", justifyContent: "center" },
    badgeDotText: { color: "#FFFFFF", fontSize: 9, fontWeight: "900" },
    alertCard: { borderRadius: 12, backgroundColor: surface, padding: 12 },
    alertText: { color: text, fontSize: 12.5, fontWeight: "600", lineHeight: 18 },

    actionsRow: { flexDirection: "row", gap: 10 },
    actionBtn: { flex: 1, height: 46, borderRadius: 13, borderWidth: 1, borderColor: cardBorder, alignItems: "center", justifyContent: "center" },
    actionBtnDark: { backgroundColor: text, borderColor: text },
    actionText: { color: text, fontSize: 13.5, fontWeight: "800" },
    actionTextDark: { color: onInk, fontWeight: "900" },

    kpiStrip: { flexDirection: "row", borderRadius: 16, borderWidth: 1, borderColor: cardBorder, backgroundColor: cardBg, paddingVertical: 14 },
    kpiCell: { flex: 1, alignItems: "center", gap: 3, paddingHorizontal: 4 },
    kpiDivider: { borderLeftWidth: 1, borderLeftColor: cardBorder },
    kpiValue: { color: text, fontSize: 16, fontWeight: "900", letterSpacing: -0.3 },
    kpiLabel: { color: muted, fontSize: 11, fontWeight: "600" },

    card: { borderRadius: 16, borderWidth: 1, borderColor: cardBorder, backgroundColor: cardBg, padding: 16, gap: 12 },
    cardHead: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", gap: 10 },
    cardTitle: { color: text, fontSize: 15, fontWeight: "900" },
    cardValue: { color: text, fontSize: 14, fontWeight: "900" },
    delta: { fontSize: 12, fontWeight: "800" },
    grid: { flexDirection: "row", flexWrap: "wrap", rowGap: 14 },
    gridCell: { width: "33.33%", gap: 2 },
    gridValue: { color: text, fontSize: 17, fontWeight: "900" },
    gridLabel: { color: muted, fontSize: 11 },
    lines: {},
    track: { height: 6, borderRadius: 3, backgroundColor: surface, overflow: "hidden" },
    trackFill: { height: 6, borderRadius: 3, backgroundColor: ACCENT },

    infoLine: { flexDirection: "row", alignItems: "flex-start", gap: 12, paddingVertical: 11 },
    infoLabel: { color: muted, fontSize: 12.5, width: 118 },
    infoValue: { flex: 1, color: text, fontSize: 13, fontWeight: "700", textAlign: "right" },

    listCard: { borderRadius: 16, borderWidth: 1, borderColor: cardBorder, backgroundColor: cardBg, paddingHorizontal: 16, paddingTop: 14, paddingBottom: 4 },
    listTitle: { color: text, fontSize: 15, fontWeight: "900", marginBottom: 4 },
    menuRow: { flexDirection: "row", alignItems: "center", gap: 12, paddingVertical: 14 },
    menuDivider: { borderBottomWidth: 1, borderBottomColor: cardBorder },
    menuLabel: { color: text, fontSize: 13.5, fontWeight: "700" },
    menuHint: { color: muted, fontSize: 11.5, marginTop: 2 },
    menuBadge: { minWidth: 22, height: 20, paddingHorizontal: 7, borderRadius: 10, backgroundColor: surface, alignItems: "center", justifyContent: "center" },
    menuBadgeText: { color: text, fontSize: 11, fontWeight: "900" },
    toggleRow: { flexDirection: "row", alignItems: "center", gap: 12, paddingVertical: 12 },

    sheetBackdrop: { flex: 1, backgroundColor: "rgba(0,0,0,0.45)", justifyContent: "flex-end" },
    sheet: { backgroundColor: cardBg, borderTopLeftRadius: 22, borderTopRightRadius: 22, padding: 18, paddingBottom: 30, gap: 14 },
    sheetHandle: { width: 40, height: 4, borderRadius: 2, backgroundColor: cardBorder, alignSelf: "center" },
    feedbackBox: { paddingHorizontal: 12, paddingVertical: 10, borderRadius: 12 },
    feedbackSuccess: { backgroundColor: isDark ? "rgba(21,128,61,0.2)" : "#E8F5EC" },
    feedbackError: { backgroundColor: isDark ? "rgba(185,28,28,0.2)" : "#FBECEC" },
    feedbackText: { color: text, fontSize: 12.5, fontWeight: "700", lineHeight: 17 },
    primaryActionButton: { minHeight: 48, borderRadius: 14, backgroundColor: text, alignItems: "center", justifyContent: "center" },
    primaryActionText: { color: onInk, fontSize: 14, fontWeight: "900" },

    logoutBtn: { height: 48, borderRadius: 14, borderWidth: 1, borderColor: isDark ? "rgba(185,28,28,0.45)" : "#F0C9C9", alignItems: "center", justifyContent: "center" },
    logoutText: { color: "#B91C1C", fontSize: 14, fontWeight: "900" },
    versionText: { color: muted, fontSize: 11, textAlign: "center" },

    welcomeOverlay: { flex: 1, justifyContent: "center", padding: 20, backgroundColor: "rgba(0,0,0,0.6)" },
    welcomeCard: { alignItems: "center", gap: 12, padding: 24, borderRadius: 24, backgroundColor: cardBg },
    welcomeBrand: { color: text, fontSize: 28, fontWeight: "900", letterSpacing: -0.6 },
    welcomeTitle: { color: text, fontSize: 20, fontWeight: "900", textAlign: "center" },
    welcomeText: { color: muted, fontSize: 13.5, lineHeight: 20, textAlign: "center" },
    welcomeButton: { alignSelf: "stretch", minHeight: 50, borderRadius: 14, alignItems: "center", justifyContent: "center", backgroundColor: text, marginTop: 6 },
    welcomeButtonText: { color: onInk, fontSize: 14.5, fontWeight: "900" },
  });
  return {
    ...sheet,
    _muted: muted,
    _text: text,
    _onInk: onInk,
    _track: isDark ? "#3F3F46" : "#D6D3CC",
    _cardBg: cardBg,
    _cardBorder: cardBorder,
  } as typeof sheet & {
    _muted: string;
    _text: string;
    _onInk: string;
    _track: string;
    _cardBg: string;
    _cardBorder: string;
  };
}
