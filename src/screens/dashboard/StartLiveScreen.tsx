import React, { useCallback, useEffect, useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
  ActivityIndicator,
  Alert,
  Image,
  Modal,
  Pressable,
  ScrollView,
  StyleSheet,
  Switch,
  Text,
  TextInput,
  View,
} from "react-native";
import { formatInCurrency, toUsdAmount, type DisplayCurrency } from "../../context/CurrencyContext";
import { SafeAreaView, useSafeAreaInsets } from "react-native-safe-area-context";
import { useCameraPermissions, useMicrophonePermissions } from "expo-camera";
import { apiGetJson, apiPostMultipart } from "../../api/http";
import * as ImagePicker from "expo-image-picker";

import { useAuth } from "../../auth/AuthContext";
import {
  deleteLiveEvent,
  endLiveEvent,
  getLiveVariants,
  listLiveEvents,
  listVendorLiveProducts,
  removeLiveProduct,
  saveLiveEvent,
  saveLiveVariants,
  startLiveEvent,
  setLiveEventActive,
  type LiveCommerceEvent,
  type LiveCommerceProduct,
  type LiveAdvancedOptions,
  type LiveVariantProduct,
} from "../../api/liveCommerce";
import { useTheme } from "../../context/ThemeContext";
import { vendorPalette, type VendorPalette } from "./vendorUi";
import { SkeletonList } from "../../components/common/SkeletonBlocks";

type Props = { onClose: () => void; onLaunch?: (liveId?: number) => void };

type ProductOption = {
  id: number;
  name: string;
  price: string;
  stock?: number;
  img: string;
  category?: string;
  oldPrice?: string;
  promo?: string;
  isActive?: boolean;
  variantsCount?: number;
  variantSummary?: string;
};

type VariantDraftRow = {
  variant_key: string;
  color_id: number;
  color_name: string;
  color_code?: string;
  size_id: number;
  size_name: string;
  stock_live: string;
  price_live: string;
  active: boolean;
};

type VariantDraftProduct = Omit<LiveVariantProduct, "stock_live" | "price_live" | "variants"> & {
  stock_live: string;
  price_live: string;
  variants: VariantDraftRow[];
};

const DEFAULT_PRODUCT_IMAGE = "https://images.unsplash.com/photo-1604654894610-df63bc536371?w=180";
const LIVE_QUALITIES = [
  { key: "adaptive", label: "Auto" },
  { key: "hd", label: "HD" },
  { key: "sd", label: "Faible data" },
  { key: "audio_only", label: "Audio" },
] as const;

function liveMoney(value: number, currency?: string | null): string {
  const code: DisplayCurrency = String(currency || "CDF").toUpperCase() === "USD" ? "USD" : "CDF";
  return formatInCurrency(toUsdAmount(Number(value) || 0, code), code);
}

function toProductOption(p: LiveCommerceProduct): ProductOption {
  return {
    id: p.id,
    name: p.title,
    // Devise réelle du produit (franc ou dollar), même format que chez le client.
    price: liveMoney(p.promo_price ?? p.price_live ?? p.price ?? 0, p.currency),
    oldPrice: p.old_price ? liveMoney(p.old_price, p.currency) : undefined,
    stock: p.stock_live ?? p.stock,
    img: p.image_url || DEFAULT_PRODUCT_IMAGE,
    category: p.category || "Catalogue",
    promo: p.coupon_code || (p.promo_price || p.price_live ? "Promo live" : undefined),
    isActive: p.is_active !== false,
    variantsCount: p.variants_count ?? p.variants?.length ?? 0,
    variantSummary: p.variant_summary || (p.variants_count || p.variants?.length ? `${p.variants_count ?? p.variants?.length} variantes` : ""),
  };
}

function toVariantDraftProduct(product: LiveVariantProduct): VariantDraftProduct {
  return {
    ...product,
    stock_live: product.stock_live == null ? "" : String(product.stock_live),
    price_live: product.price_live == null ? "" : String(product.price_live),
    variants: (product.variants ?? []).map((variant) => ({
      ...variant,
      stock_live: variant.stock_live == null ? "" : String(variant.stock_live),
      price_live: variant.price_live == null ? "" : String(variant.price_live),
      active: variant.active !== false,
    })),
  };
}


/** Message du serveur quand la boutique n'est pas encore vérifiée (le live ne peut pas démarrer). */
function unverifiedShopMessage(res: { ok: boolean; data?: unknown }): string | null {
  const d = res.ok ? (res.data as { error?: string; message?: string } | undefined) : undefined;
  return d?.error === "shop_not_verified" ? d.message || "Votre boutique doit être vérifiée avant de lancer un live." : null;
}

export default function StartLiveScreen({ onClose, onLaunch }: Props) {
  const insets = useSafeAreaInsets();
  // Le bouton reste bien au-dessus des icônes de navigation du téléphone.
  const ctaBottom = Math.max(insets.bottom, 12) + 26;
  const { sessionId, user } = useAuth();
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const p = useMemo(() => vendorPalette(isDark), [isDark]);
  const styles = useMemo(() => makeStyles(p), [p]);
  const [tab, setTab] = useState<"prepare" | "lives">("prepare");
  const [showMoreOptions, setShowMoreOptions] = useState(false);
  // Vérification avant le direct : caméra, micro et qualité de la connexion.
  const [cameraPermission, requestCameraPermission] = useCameraPermissions();
  const [microphonePermission, requestMicrophonePermission] = useMicrophonePermissions();
  const [netCheck, setNetCheck] = useState<{ state: "idle" | "running" | "done"; ms?: number; ok?: boolean }>({ state: "idle" });
  const runPreflight = useCallback(async () => {
    setNetCheck({ state: "running" });
    if (!cameraPermission?.granted) await requestCameraPermission();
    if (!microphonePermission?.granted) await requestMicrophonePermission();
    const t0 = Date.now();
    const res = await apiGetJson<{ ok?: boolean }>("/nouru_/app/api_php/health.php", { timeoutMs: 6000, allowQueue: false });
    setNetCheck({ state: "done", ms: Date.now() - t0, ok: res.ok });
  }, [cameraPermission?.granted, microphonePermission?.granted, requestCameraPermission, requestMicrophonePermission]);
  const [visibleCount, setVisibleCount] = useState(30);

  const [title, setTitle] = useState("Live Promotions Flash");
  const [description, setDescription] = useState("");
  const [coverUrl, setCoverUrl] = useState("");
  const [coverUploading, setCoverUploading] = useState(false);
  // Couverture choisie dans la galerie du téléphone (plus de lien à coller).
  const pickCover = async () => {
    const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!perm.granted) { Alert.alert("Photos", "Autorisez l'accès aux photos pour choisir une couverture."); return; }
    const pick = await ImagePicker.launchImageLibraryAsync({ mediaTypes: "images", allowsEditing: true, aspect: [9, 16], quality: 0.85 });
    if (pick.canceled || !pick.assets[0]) return;
    const a = pick.assets[0];
    const form = new FormData();
    form.append("kind", "image");
    if (user?.boutique_id) form.append("boutique_id", String(user.boutique_id));
    form.append("file", { uri: a.uri, name: a.fileName || `live-cover-${Date.now()}.jpg`, type: a.mimeType || "image/jpeg" } as any);
    setCoverUploading(true);
    const res = await apiPostMultipart<{ success?: boolean; url?: string; original_url?: string; message?: string; error?: string }>("/nouru_/app/api_php/upload_media.php", form, { sessionId, timeoutMs: 60000 });
    setCoverUploading(false);
    if (res.ok && res.data?.success && (res.data.original_url || res.data.url)) setCoverUrl(String(res.data.original_url || res.data.url));
    else Alert.alert("Couverture", res.ok ? res.data?.message || res.data?.error || "Envoi impossible." : res.error);
  };
  const [category, setCategory] = useState("Promotions");
  const [scheduledStart, setScheduledStart] = useState("");
  const [duration, setDuration] = useState("45");
  const [visibility, setVisibility] = useState<"public" | "private">("public");
  const [isActive, setIsActive] = useState(true);
  const [products, setProducts] = useState<ProductOption[]>([]);
  const [picked, setPicked] = useState<number[]>([]);
  const [productSearch, setProductSearch] = useState("");
  const [productCategory, setProductCategory] = useState("Tous");
  const [checked, setChecked] = useState<string[]>(["cam"]);
  const [recordReplay, setRecordReplay] = useState(true);
  const [notifyFollowers, setNotifyFollowers] = useState(true);
  const [advancedOptions, setAdvancedOptions] = useState<LiveAdvancedOptions>({
    allow_comments: true,
    allow_reactions: true,
    moderation_enabled: true,
    allow_video_guests: true,
    coupons_enabled: true,
    flash_promotions_enabled: true,
    auto_recording: true,
    low_data_mode: false,
    stream_quality: "adaptive",
  });
  const [loadingProducts, setLoadingProducts] = useState(false);
  const [loadingLives, setLoadingLives] = useState(false);
  const [vendorLives, setVendorLives] = useState<LiveCommerceEvent[]>([]);
  const [editingLiveId, setEditingLiveId] = useState<number | null>(null);
  const [liveActionId, setLiveActionId] = useState<number | null>(null);
  const [variantLive, setVariantLive] = useState<LiveCommerceEvent | null>(null);
  const [variantProducts, setVariantProducts] = useState<VariantDraftProduct[]>([]);
  const [variantLoading, setVariantLoading] = useState(false);
  const [variantSaving, setVariantSaving] = useState(false);
  const [saving, setSaving] = useState(false);

  const loadVendorLives = useCallback(async () => {
    if (!sessionId) return;
    setLoadingLives(true);
    try {
      const res = await listLiveEvents({ mine: true, include_inactive: true }, { sessionId, timeoutMs: 9000 });
      if (res.ok && res.data.success) {
        setVendorLives(res.data.lives ?? []);
      }
    } finally {
      setLoadingLives(false);
    }
  }, [sessionId]);

  useEffect(() => {
    if (!sessionId) return;
    let mounted = true;
    setLoadingProducts(true);
    listVendorLiveProducts(
      { boutique_id: user?.boutique_id ?? undefined, active_only: false, include_variants: true, limit: 2000 },
      { sessionId, timeoutMs: 9000 }
    )
      .then((res) => {
        if (!mounted) return;
        if (!res.ok || !res.data.success || !res.data.products?.length) {
          setProducts([]);
          setPicked([]);
          return;
        }
        const next = res.data.products.map(toProductOption);
        setProducts(next);
        setPicked((prev) => (prev.length ? prev.filter((id) => next.some((p) => p.id === id)).slice(0, 8) : next.slice(0, 3).map((p) => p.id)));
      })
      .finally(() => {
        if (mounted) setLoadingProducts(false);
      });
    return () => {
      mounted = false;
    };
  }, [sessionId, user?.boutique_id]);

  useEffect(() => {
    void loadVendorLives();
  }, [loadVendorLives]);

  const togglePick = (id: number) =>
    setPicked((prev) => (prev.includes(id) ? prev.filter((x) => x !== id) : prev.length >= 60 ? prev : [...prev, id]));

  const selectVisibleActiveProducts = () => {
    const ids = filteredProducts.filter((product) => product.isActive !== false).map((product) => product.id).slice(0, 60);
    setPicked(ids);
  };

  const toggleCheck = (key: string) =>
    setChecked((prev) => (prev.includes(key) ? prev.filter((x) => x !== key) : [...prev, key]));

  const updateAdvancedOption = <K extends keyof LiveAdvancedOptions>(key: K, value: LiveAdvancedOptions[K]) => {
    setAdvancedOptions((prev) => ({ ...prev, [key]: value }));
    if (key === "auto_recording" && typeof value === "boolean") setRecordReplay(value);
  };

  const productCategories = useMemo(() => {
    const names = products.map((p) => p.category || "Catalogue").filter(Boolean);
    return ["Tous", ...Array.from(new Set(names))];
  }, [products]);

  const filteredProducts = useMemo(() => {
    const q = productSearch.trim().toLowerCase();
    return products.filter((p) => {
      const matchQuery = !q || `${p.name} ${p.category || ""} ${p.variantSummary || ""}`.toLowerCase().includes(q);
      const matchCategory = productCategory === "Tous" || (p.category || "Catalogue") === productCategory;
      return matchQuery && matchCategory;
    });
  }, [productCategory, productSearch, products]);

  const preLiveChecks = useMemo(() => {
    const readyProducts = picked.length > 0;
    const hasLowStock = products.some((p) => picked.includes(p.id) && typeof p.stock === "number" && p.stock <= 0);
    const titleReady = title.trim().length >= 4;
    return [
      {
        key: "title",
        label: "Titre du live rempli",
        detail: titleReady ? "Titre pret pour les clients" : "Ajoutez un titre clair et court",
        icon: "text-outline" as const,
        status: titleReady ? "success" : "error",
      },
      {
        key: "products",
        label: "Produits ajoutes",
        detail: readyProducts ? `${picked.length} produit(s) lies au live` : "Selectionnez au moins un produit",
        icon: "cube-outline" as const,
        status: readyProducts ? (hasLowStock ? "warning" : "success") : "error",
      },
      {
        key: "catalog",
        label: "Catalogue fournisseur charge",
        detail: loadingProducts ? "Synchronisation en cours" : products.length ? `${products.length} produits disponibles` : "Aucun produit actif trouve",
        icon: "cloud-done-outline" as const,
        status: loadingProducts ? "warning" : products.length ? "success" : "error",
      },
      {
        key: "camera",
        manualKey: "cam",
        label: "Camera et micro testes",
        detail: checked.includes("cam") ? "Materiel confirme" : "Touchez pour confirmer le test",
        icon: "videocam-outline" as const,
        status: checked.includes("cam") ? "success" : "warning",
      },
      {
        key: "light",
        manualKey: "light",
        label: "Lumiere et cadrage valides",
        detail: checked.includes("light") ? "Scene prete" : "Touchez apres verification",
        icon: "sunny-outline" as const,
        status: checked.includes("light") ? "success" : "warning",
      },
      {
        key: "network",
        label: "Connexion API active",
        detail: sessionId ? "Session fournisseur connectee" : "Connexion fournisseur requise",
        icon: "wifi-outline" as const,
        status: sessionId ? "success" : "error",
      },
    ];
  }, [checked, loadingProducts, picked, products, sessionId, title]);

  const editLive = (live: LiveCommerceEvent) => {
    setEditingLiveId(live.id);
    setTitle(live.title || "Live Promotions Flash");
    setDescription(live.description || "");
    setCoverUrl(live.cover_url || "");
    setCategory(live.category || "Promotions");
    setScheduledStart(live.scheduled_start || "");
    setDuration(String(live.estimated_duration_minutes || 45));
    setVisibility(live.visibility === "private" ? "private" : "public");
    setIsActive(live.status !== "draft" && live.is_active !== false);
    setRecordReplay(live.record_replay !== false);
    setNotifyFollowers(live.notify_followers !== false);
    setAdvancedOptions((prev) => ({
      ...prev,
      ...live.advanced_options,
      auto_recording: live.advanced_options?.auto_recording ?? live.record_replay !== false,
      stream_quality: live.advanced_options?.stream_quality || "adaptive",
    }));
    setPicked((live.products ?? []).map((product) => product.id).filter(Boolean).slice(0, 8));
  };

  // Live enregistré avec des produits : il démarre seulement après validation des prix et stocks du live.
  const [pendingStartId, setPendingStartId] = useState<number | null>(null);

  const openVariants = async (live: LiveCommerceEvent) => {
    if (!sessionId) return;
    setVariantLive(live);
    setVariantProducts([]);
    setVariantLoading(true);
    try {
      const res = await getLiveVariants(live.id, { sessionId, timeoutMs: 12000 });
      if (!res.ok || !res.data.success) {
        Alert.alert("Variantes indisponibles", res.ok ? res.data.error || "Reponse serveur invalide" : res.error);
        setVariantLive(null);
        return;
      }
      setVariantProducts((res.data.products ?? []).map(toVariantDraftProduct));
    } finally {
      setVariantLoading(false);
    }
  };

  const updateVariantProduct = (liveProductId: number, field: "price_live" | "stock_live", value: string) => {
    setVariantProducts((prev) =>
      prev.map((product) => (product.live_product_id === liveProductId ? { ...product, [field]: value } : product))
    );
  };

  const updateVariantRow = (
    liveProductId: number,
    variantKey: string,
    field: "price_live" | "stock_live" | "active",
    value: string | boolean
  ) => {
    setVariantProducts((prev) =>
      prev.map((product) =>
        product.live_product_id !== liveProductId
          ? product
          : {
              ...product,
              variants: product.variants.map((variant) =>
                variant.variant_key === variantKey ? { ...variant, [field]: value } : variant
              ),
            }
      )
    );
  };

  const saveVariantDraft = async () => {
    if (!sessionId || !variantLive) return;
    setVariantSaving(true);
    try {
      const payload = variantProducts.map((product) => ({
        live_product_id: product.live_product_id,
        price_live: product.price_live.trim() || null,
        stock_live: product.stock_live.trim() || null,
        variants: product.variants.map((variant) => ({
          color_id: variant.color_id,
          size_id: variant.size_id,
          price_live: variant.price_live.trim() || null,
          stock_live: variant.stock_live.trim() || null,
          active: variant.active,
        })),
      }));
      const res = await saveLiveVariants(variantLive.id, payload, { sessionId, timeoutMs: 14000 });
      if (!res.ok || !res.data.success) {
        Alert.alert("Sauvegarde impossible", res.ok ? res.data.error || "Reponse serveur invalide" : res.error);
        return;
      }
      setVariantProducts((res.data.products ?? []).map(toVariantDraftProduct));
      if (pendingStartId === variantLive.id) {
        const started = await startLiveEvent(variantLive.id, { sessionId, timeoutMs: 12000 });
        setPendingStartId(null);
        setVariantLive(null);
        setVariantProducts([]);
        await loadVendorLives();
        if (!started.ok || !started.data.success) {
          Alert.alert("Prix enregistrés", unverifiedShopMessage(started) || "Le démarrage du direct a échoué. Relancez-le depuis « Mes lives ».");
          onLaunch?.(variantLive.id);
          return;
        }
        onLaunch?.(started.data.live.id);
        return;
      }
      await loadVendorLives();
      Alert.alert("Prix et stock enregistrés", "Les clients verront ces prix et ces quantités pendant le live.");
    } finally {
      setVariantSaving(false);
    }
  };

  const removeVariantProduct = async (product: VariantDraftProduct) => {
    if (!sessionId || !variantLive) return;
    setVariantSaving(true);
    try {
      const res = await removeLiveProduct(product.live_product_id, variantLive.id, { sessionId, timeoutMs: 12000 });
      if (!res.ok || !res.data.success) {
        Alert.alert("Suppression impossible", res.ok ? res.data.error || "Reponse serveur invalide" : res.error);
        return;
      }
      setVariantProducts((res.data.products ?? []).map(toVariantDraftProduct));
      await loadVendorLives();
    } finally {
      setVariantSaving(false);
    }
  };

  const startExistingLive = async (live: LiveCommerceEvent) => {
    if (!sessionId) return;
    setLiveActionId(live.id);
    try {
      const res = await startLiveEvent(live.id, { sessionId, timeoutMs: 12000 });
      if (!res.ok || !res.data.success) {
        Alert.alert("Démarrage impossible", unverifiedShopMessage(res) || (res.ok ? res.data.error || "Réponse serveur invalide" : res.error));
        return;
      }
      onLaunch?.(res.data.live.id);
    } finally {
      setLiveActionId(null);
    }
  };

  const endExistingLive = async (live: LiveCommerceEvent) => {
    if (!sessionId) return;
    setLiveActionId(live.id);
    try {
      const res = await endLiveEvent(live.id, { sessionId, timeoutMs: 12000 });
      if (!res.ok || !res.data.success) {
        Alert.alert("Arret impossible", res.ok ? res.data.error || "Reponse serveur invalide" : res.error);
        return;
      }
      await loadVendorLives();
    } finally {
      setLiveActionId(null);
    }
  };

  const toggleExistingLive = async (live: LiveCommerceEvent) => {
    if (!sessionId) return;
    setLiveActionId(live.id);
    try {
      const res = await setLiveEventActive(live.id, !live.is_active, { sessionId, timeoutMs: 10000 });
      if (!res.ok || !res.data.success) {
        Alert.alert("Statut impossible", res.ok ? res.data.error || "Reponse serveur invalide" : res.error);
        return;
      }
      await loadVendorLives();
    } finally {
      setLiveActionId(null);
    }
  };

  const confirmDeleteLive = (live: LiveCommerceEvent) => {
    Alert.alert(
      "Supprimer le live",
      "Le live, ses produits lies, commentaires, reactions et statistiques temps reel seront supprimes.",
      [
        { text: "Annuler", style: "cancel" },
        {
          text: "Supprimer",
          style: "destructive",
          onPress: async () => {
            if (!sessionId) return;
            setLiveActionId(live.id);
            try {
              const res = await deleteLiveEvent(live.id, { sessionId, timeoutMs: 12000 });
              if (!res.ok || !res.data.success) {
                Alert.alert("Suppression impossible", res.ok ? res.data.error || "Reponse serveur invalide" : res.error);
                return;
              }
              if (editingLiveId === live.id) setEditingLiveId(null);
              await loadVendorLives();
            } finally {
              setLiveActionId(null);
            }
          },
        },
      ]
    );
  };

  const handleLaunch = async () => {
    if (!sessionId || user?.type_user !== "fournisseur") {
      Alert.alert("Connexion fournisseur requise", "Connectez-vous avec un compte fournisseur pour creer et lancer un live.");
      return;
    }

    const liveTitle = title.trim();
    if (!liveTitle) {
      Alert.alert("Titre manquant", "Ajoutez un titre pour votre live.");
      return;
    }

    setSaving(true);
    try {
      const saved = await saveLiveEvent(
        {
          live_id: editingLiveId ?? undefined,
          boutique_id: user?.boutique_id ?? undefined,
          title: liveTitle,
          description,
          category,
          cover_url: coverUrl,
          visibility,
          status: isActive ? "scheduled" : "draft",
          scheduled_start: scheduledStart.trim() || null,
          estimated_duration_minutes: Math.max(5, Math.min(600, Number(duration) || 45)),
          record_replay: recordReplay,
          notify_followers: notifyFollowers,
          product_ids: picked,
          advanced_options: advancedOptions,
        },
        { sessionId, timeoutMs: 12000 }
      );

      if (!saved.ok || !saved.data.success || !saved.data.live?.id) {
        Alert.alert("Live non cree", saved.ok ? saved.data.error || "Reponse serveur invalide" : saved.error);
        return;
      }

      if (!isActive) {
        setEditingLiveId(saved.data.live.id);
        await loadVendorLives();
        Alert.alert("Brouillon enregistre", "Le live est sauvegarde et reste desactive.");
        return;
      }

      if (picked.length > 0) {
        // Étape suivante : vérifier le prix et le stock de chaque produit (et variante) pendant le live.
        setEditingLiveId(saved.data.live.id);
        setPendingStartId(saved.data.live.id);
        await openVariants(saved.data.live);
        return;
      }

      const started = await startLiveEvent(saved.data.live.id, { sessionId, timeoutMs: 12000 });
      if (!started.ok || !started.data.success) {
        Alert.alert("Live créé", unverifiedShopMessage(started) || "Le live est enregistré, mais le démarrage du streaming a échoué.");
        await loadVendorLives();
        onLaunch?.(saved.data.live.id);
        return;
      }

      await loadVendorLives();
      onLaunch?.(started.data.live.id);
    } finally {
      setSaving(false);
    }
  };

  const titleReady = title.trim().length >= 4;
  const shownProducts = filteredProducts.slice(0, visibleCount);

  return (
    <SafeAreaView edges={["top", "left", "right"]} style={styles.safe}>
      <View style={styles.header}>
        <Pressable accessibilityRole="button" accessibilityLabel="Retour" onPress={onClose} style={styles.iconBtn} hitSlop={8}>
          <Ionicons name="chevron-back" size={20} color={p.text} />
        </Pressable>
        <View style={{ flex: 1 }}>
          <Text style={styles.headerTitle}>Live shopping</Text>
          <Text style={styles.headerSub}>Vendez en direct à vos clients</Text>
        </View>
      </View>

      <View style={styles.tabsWrap}>
        <View style={styles.tabs}>
          {([["prepare", editingLiveId ? "Modifier" : "Préparer"], ["lives", `Mes lives${vendorLives.length ? ` (${vendorLives.length})` : ""}`]] as const).map(([key, label]) => (
            <Pressable key={key} accessibilityRole="tab" accessibilityState={{ selected: tab === key }} onPress={() => setTab(key)} style={[styles.tab, tab === key && styles.tabOn]}>
              <Text style={[styles.tabText, tab === key && styles.tabTextOn]} numberOfLines={1}>{label}</Text>
            </Pressable>
          ))}
        </View>
      </View>

      {tab === "lives" ? (
        <ScrollView style={{ flex: 1 }} contentContainerStyle={styles.scroll} showsVerticalScrollIndicator={false}>
          <LiveManagerCard
            styles={styles}
            p={p}
            lives={vendorLives}
            loading={loadingLives}
            actionId={liveActionId}
            onRefresh={loadVendorLives}
            onEdit={(live) => { editLive(live); setTab("prepare"); }}
            onStart={startExistingLive}
            onEnd={endExistingLive}
            onVariants={openVariants}
            onToggle={toggleExistingLive}
            onDelete={confirmDeleteLive}
          />
        </ScrollView>
      ) : (
        <>
          <ScrollView style={{ flex: 1 }} contentContainerStyle={[styles.scroll, { paddingBottom: 150 + ctaBottom }]} showsVerticalScrollIndicator={false} keyboardShouldPersistTaps="handled">
            {editingLiveId ? (
              <View style={styles.editBanner}>
                <Text style={styles.editBannerText}>Vous modifiez un live existant</Text>
                <Pressable accessibilityRole="button" onPress={() => setEditingLiveId(null)} hitSlop={8}><Text style={styles.editBannerLink}>Nouveau live</Text></Pressable>
              </View>
            ) : null}

            <View style={styles.card}>
              <StepHead styles={styles} n={1} title="Votre live" hint="Un titre clair donne envie d'entrer : ce que vous vendez et l'avantage du live." />
              <Text style={styles.fieldLabel}>Titre</Text>
              <TextInput value={title} onChangeText={setTitle} placeholder="Ex : Nouvelle collection, promos du week-end" placeholderTextColor={p.muted} maxLength={160} style={styles.input} />
              <Text style={styles.fieldLabel}>Description (facultatif)</Text>
              <TextInput value={description} onChangeText={setDescription} placeholder="Ce que vous allez présenter" placeholderTextColor={p.muted} multiline maxLength={500} style={[styles.input, styles.inputTall]} />
            </View>

            <View style={styles.card}>
              <View style={styles.cardHeader}>
                <StepHead styles={styles} n={2} title="Produits à présenter" hint="Les clients les achètent sans quitter le live. Prix et stock du live se règlent ensuite dans « Mes lives »." />
                <Text style={styles.counter}>{picked.length} choisi{picked.length > 1 ? "s" : ""}</Text>
              </View>
              <View style={styles.searchBox}>
                <Ionicons name="search-outline" size={16} color={p.muted} />
                <TextInput value={productSearch} onChangeText={(v) => { setProductSearch(v); setVisibleCount(30); }} placeholder="Rechercher un produit" placeholderTextColor={p.muted} style={styles.searchInput} />
              </View>
              <View style={styles.tools}>
                <Pressable accessibilityRole="button" onPress={selectVisibleActiveProducts} style={styles.toolBtn}><Text style={styles.toolText}>Tout choisir</Text></Pressable>
                <Pressable accessibilityRole="button" onPress={() => setPicked([])} style={styles.toolBtn}><Text style={styles.toolText}>Vider</Text></Pressable>
              </View>
              {loadingProducts && products.length === 0 ? <ActivityIndicator color={p.accent} style={{ marginVertical: 18 }} /> : null}
              {!loadingProducts && products.length === 0 ? <Text style={styles.empty}>Aucun produit dans votre boutique. Ajoutez-en depuis l'onglet Produits.</Text> : null}
              {!loadingProducts && products.length > 0 && filteredProducts.length === 0 ? <Text style={styles.empty}>Aucun produit ne correspond.</Text> : null}
              {shownProducts.map((item) => {
                const on = picked.includes(item.id);
                return (
                  <Pressable key={`pick-${item.id}`} accessibilityRole="checkbox" accessibilityState={{ checked: on }} onPress={() => togglePick(item.id)} style={[styles.pickRow, on && styles.pickRowOn]}>
                    <Image source={{ uri: item.img }} style={styles.pickImg} />
                    <View style={{ flex: 1, gap: 2 }}>
                      <Text style={styles.pickName} numberOfLines={2}>{item.name}</Text>
                      <Text style={styles.pickMeta}>{item.price}{typeof item.stock === "number" ? ` · stock ${item.stock}` : ""}</Text>
                    </View>
                    <View style={[styles.pickCheck, on && styles.pickCheckOn]}>{on ? <Ionicons name="checkmark" size={14} color={p.onInk} /> : null}</View>
                  </Pressable>
                );
              })}
              {filteredProducts.length > visibleCount ? (
                <Pressable accessibilityRole="button" onPress={() => setVisibleCount((n) => n + 30)} style={styles.moreBtn}>
                  <Text style={styles.moreBtnText}>{`Afficher plus (${filteredProducts.length - visibleCount})`}</Text>
                </Pressable>
              ) : null}
            </View>

            <View style={styles.card}>
              <StepHead styles={styles} n={3} title="Vérifier avant de démarrer" hint="Caméra, micro et réseau : un test de 3 secondes évite un live coupé." />
              {([
                ["Caméra", cameraPermission?.granted ? "ok" : cameraPermission ? "bad" : "wait", cameraPermission?.granted ? "Autorisée" : "À autoriser"],
                ["Micro", microphonePermission?.granted ? "ok" : microphonePermission ? "bad" : "wait", microphonePermission?.granted ? "Autorisé" : "À autoriser"],
                ["Connexion", netCheck.state !== "done" ? "wait" : !netCheck.ok ? "bad" : (netCheck.ms ?? 9999) < 900 ? "ok" : (netCheck.ms ?? 9999) < 2500 ? "mid" : "bad",
                  netCheck.state === "idle" ? "Non testée" : netCheck.state === "running" ? "Test en cours…" : !netCheck.ok ? "Serveur injoignable" : (netCheck.ms ?? 9999) < 900 ? `Bonne · ${netCheck.ms} ms` : (netCheck.ms ?? 9999) < 2500 ? `Moyenne · ${netCheck.ms} ms (qualité réduite conseillée)` : `Faible · ${netCheck.ms} ms (passez en qualité basse)`],
              ] as const).map(([label, status, text]) => (
                <View key={label} style={styles.checkRow}>
                  <Ionicons name={status === "ok" ? "checkmark-circle" : status === "mid" ? "alert-circle" : status === "bad" ? "close-circle" : "ellipse-outline"} size={18} color={status === "ok" ? p.ok : status === "mid" ? p.accent : status === "bad" ? p.danger : p.muted} />
                  <Text style={styles.checkLabel}>{label}</Text>
                  <Text style={styles.checkText}>{text}</Text>
                </View>
              ))}
              <Pressable accessibilityRole="button" onPress={runPreflight} disabled={netCheck.state === "running"} style={styles.moreOptions}>
                {netCheck.state === "running" ? <ActivityIndicator color={p.text} /> : <Ionicons name="pulse" size={18} color={p.text} />}
                <Text style={styles.moreOptionsText}>{netCheck.state === "done" ? "Refaire le test" : "Tester ma caméra, mon micro et ma connexion"}</Text>
              </Pressable>
            </View>

            <View style={styles.card}>
              <StepHead styles={styles} n={4} title="Options" hint="Réglables aussi pendant le live (Actions du live)." />
              <SwitchLine styles={styles} p={p} title="Live public" sub={visibility === "public" ? "Visible par tous vos clients" : "Accessible seulement par lien"} value={visibility === "public"} onChange={(v) => setVisibility(v ? "public" : "private")} />
              <SwitchLine styles={styles} p={p} title="Commentaires" sub="Les clients peuvent écrire pendant le live" value={advancedOptions.allow_comments !== false} onChange={(v) => updateAdvancedOption("allow_comments", v)} />
              <Text style={styles.fieldLabel}>Mode du live</Text>
              <View style={styles.chipsRow}>
                {([["classic", "Classique", false], ["interactive", "Interactif", true]] as const).map(([key, label, guests]) => {
                  const on = (advancedOptions.allow_video_guests !== false) === guests;
                  return (
                    <Pressable key={key} accessibilityRole="button" onPress={() => updateAdvancedOption("allow_video_guests", guests)} style={[styles.chip, on && styles.chipOn]}>
                      <Text style={[styles.chipText, on && styles.chipTextOn]}>{label}</Text>
                    </Pressable>
                  );
                })}
              </View>
              <Text style={styles.modeHint}>
                {advancedOptions.allow_video_guests !== false
                  ? "Interactif : vous présentez, et jusqu'à 3 clients que vous acceptez peuvent apparaître à l'écran (plus de ressources serveur)."
                  : "Classique : vous seul diffusez, les clients regardent, écrivent et achètent."}
              </Text>
              <SwitchLine styles={styles} p={p} title="Enregistrer le replay" sub="Rediffusion après la fin ; les clients peuvent y garder des moments" value={recordReplay} onChange={(v) => { setRecordReplay(v); updateAdvancedOption("auto_recording", v); }} />
              <SwitchLine styles={styles} p={p} title="Prévenir mes abonnés" sub="Notification au démarrage" value={notifyFollowers} onChange={setNotifyFollowers} />

              <Pressable accessibilityRole="button" onPress={() => setShowMoreOptions((v) => !v)} style={styles.moreOptions}>
                <Text style={styles.moreOptionsText}>{showMoreOptions ? "Masquer les options avancées" : "Options avancées"}</Text>
                <Ionicons name={showMoreOptions ? "chevron-up" : "chevron-down"} size={18} color={p.text} />
              </Pressable>
              {showMoreOptions ? (
                <View style={{ gap: 10 }}>
                  <SwitchLine styles={styles} p={p} title="Démarrer maintenant" sub={isActive ? "Le live démarre dès l'enregistrement" : "Enregistré en brouillon, sans démarrer"} value={isActive} onChange={setIsActive} />
                  <SwitchLine styles={styles} p={p} title="Coupons live" sub="Codes de réduction valables seulement pendant le live (créés dans Actions du live › Coupon)" value={advancedOptions.coupons_enabled !== false} onChange={(v) => updateAdvancedOption("coupons_enabled", v)} />
                  <SwitchLine styles={styles} p={p} title="Promotions flash" sub="Flash drop : un prix choc pendant quelques minutes, avec compte à rebours visible des clients" value={advancedOptions.flash_promotions_enabled !== false} onChange={(v) => updateAdvancedOption("flash_promotions_enabled", v)} />
                  <SwitchLine styles={styles} p={p} title="Réactions" sub="Cœurs et émojis des spectateurs" value={advancedOptions.allow_reactions !== false} onChange={(v) => updateAdvancedOption("allow_reactions", v)} />
                  <SwitchLine styles={styles} p={p} title="Modération" sub="Filtrer les messages indésirables" value={advancedOptions.moderation_enabled !== false} onChange={(v) => updateAdvancedOption("moderation_enabled", v)} />
                  <Text style={styles.fieldLabel}>Qualité de diffusion</Text>
                  <View style={styles.chipsRow}>
                    {LIVE_QUALITIES.map((q) => {
                      const on = (advancedOptions.stream_quality || "adaptive") === q.key;
                      return (
                        <Pressable key={q.key} accessibilityRole="button" onPress={() => updateAdvancedOption("stream_quality", q.key)} style={[styles.chip, on && styles.chipOn]}>
                          <Text style={[styles.chipText, on && styles.chipTextOn]}>{q.label}</Text>
                        </Pressable>
                      );
                    })}
                  </View>
                  <Text style={styles.fieldLabel}>Catégorie</Text>
                  <TextInput value={category} onChangeText={setCategory} placeholder="Ex : Mode, Beauté" placeholderTextColor={p.muted} style={styles.input} />
                  <View style={styles.twoInputs}>
                    <View style={{ flex: 1 }}>
                      <Text style={styles.fieldLabel}>Durée prévue (min)</Text>
                      <TextInput value={duration} onChangeText={setDuration} keyboardType="number-pad" placeholderTextColor={p.muted} style={styles.input} />
                    </View>
                    <View style={{ flex: 1.4 }}>
                      <Text style={styles.fieldLabel}>Programmer (AAAA-MM-JJ HH:mm)</Text>
                      <TextInput value={scheduledStart} onChangeText={setScheduledStart} placeholder="Vide = maintenant" placeholderTextColor={p.muted} autoCapitalize="none" style={styles.input} />
                    </View>
                  </View>
                  <Text style={styles.fieldLabel}>Image de couverture</Text>
                  <View style={styles.coverRow}>
                    <Pressable accessibilityRole="button" accessibilityLabel="Choisir la couverture" disabled={coverUploading} onPress={() => void pickCover()} style={styles.coverBox}>
                      {coverUrl ? <Image source={{ uri: coverUrl }} style={StyleSheet.absoluteFillObject} resizeMode="cover" /> : null}
                      {coverUploading ? <ActivityIndicator color="#C8441A" /> : !coverUrl ? <Ionicons name="image-outline" size={22} color={p.muted} /> : null}
                    </Pressable>
                    <View style={{ flex: 1, gap: 6 }}>
                      <Text style={styles.coverHint}>{coverUrl ? "Affichée dans la liste des lives avant le direct." : "Choisissez une photo verticale de votre galerie. Sans photo, celle du premier produit est utilisée."}</Text>
                      <View style={{ flexDirection: "row", gap: 8 }}>
                        <Pressable accessibilityRole="button" disabled={coverUploading} onPress={() => void pickCover()} style={styles.coverBtn}><Text style={styles.coverBtnText}>{coverUrl ? "Changer" : "Choisir une photo"}</Text></Pressable>
                        {coverUrl ? <Pressable accessibilityRole="button" onPress={() => setCoverUrl("")} style={[styles.coverBtn, styles.coverBtnGhost]}><Text style={[styles.coverBtnText, { color: p.text }]}>Retirer</Text></Pressable> : null}
                      </View>
                    </View>
                  </View>
                </View>
              ) : null}
            </View>
          </ScrollView>

          <View style={[styles.ctaBar, { paddingBottom: ctaBottom }]}>
            {!titleReady ? <Text style={styles.ctaHint}>Ajoutez un titre d'au moins 4 lettres pour continuer.</Text> : picked.length === 0 ? <Text style={styles.ctaHint}>Aucun produit choisi : le live fonctionne aussi sans produit.</Text> : <Text style={styles.ctaHint}>{`${picked.length} produit${picked.length > 1 ? "s" : ""} prêt${picked.length > 1 ? "s" : ""} à présenter.`}</Text>}
            <Pressable accessibilityRole="button" onPress={handleLaunch} disabled={saving || !titleReady} style={[styles.cta, (saving || !titleReady) && { opacity: 0.5 }]}>
              {saving ? <ActivityIndicator color="#FFFFFF" /> : <Ionicons name="radio" size={17} color="#FFFFFF" />}
              <Text style={styles.ctaText}>{isActive ? (picked.length > 0 ? "Continuer : prix et stock du live" : editingLiveId ? "Enregistrer et démarrer" : "Démarrer le live") : "Enregistrer le brouillon"}</Text>
            </Pressable>
          </View>
        </>
      )}

      <VariantEditorModal
        styles={styles}
        p={p}
        live={variantLive}
        products={variantProducts}
        loading={variantLoading}
        saving={variantSaving}
        startMode={!!variantLive && pendingStartId === variantLive.id}
        onClose={() => {
          if (variantSaving) return;
          setVariantLive(null);
          setVariantProducts([]);
          setPendingStartId(null);
        }}
        onSave={saveVariantDraft}
        onRemoveProduct={removeVariantProduct}
        onChangeProduct={updateVariantProduct}
        onChangeVariant={updateVariantRow}
      />
    </SafeAreaView>
  );
}

function StepHead({ styles, n, title, hint }: { styles: ReturnType<typeof makeStyles>; n: number; title: string; hint: string }) {
  return (
    <View style={styles.stepHead}>
      <View style={styles.stepNum}><Text style={styles.stepNumText}>{n}</Text></View>
      <View style={{ flex: 1 }}>
        <Text style={styles.cardTitle}>{title}</Text>
        <Text style={styles.stepHint}>{hint}</Text>
      </View>
    </View>
  );
}

function SwitchLine({ styles, p, title, sub, value, onChange }: { styles: ReturnType<typeof makeStyles>; p: VendorPalette; title: string; sub: string; value: boolean; onChange: (v: boolean) => void }) {
  return (
    <View style={styles.switchRow}>
      <View style={{ flex: 1 }}>
        <Text style={styles.switchTitle}>{title}</Text>
        <Text style={styles.switchSub}>{sub}</Text>
      </View>
      <Switch value={value} onValueChange={onChange} trackColor={{ false: p.isDark ? "#3A3A3A" : "#D6D3CC", true: p.accent }} thumbColor="#FFFFFF" />
    </View>
  );
}

function VariantEditorModal({
  styles, p, live, products, loading, saving, startMode, onClose, onSave, onRemoveProduct, onChangeProduct, onChangeVariant,
}: {
  startMode?: boolean;
  styles: ReturnType<typeof makeStyles>;
  p: VendorPalette;
  live: LiveCommerceEvent | null;
  products: VariantDraftProduct[];
  loading: boolean;
  saving: boolean;
  onClose: () => void;
  onSave: () => void;
  onRemoveProduct: (product: VariantDraftProduct) => void;
  onChangeProduct: (liveProductId: number, field: "price_live" | "stock_live", value: string) => void;
  onChangeVariant: (liveProductId: number, variantKey: string, field: "price_live" | "stock_live" | "active", value: string | boolean) => void;
}) {
  return (
    <Modal visible={!!live} animationType="slide" onRequestClose={onClose}>
      <SafeAreaView edges={["top", "left", "right"]} style={styles.safe}>
        <View style={styles.header}>
          <Pressable accessibilityRole="button" accessibilityLabel="Fermer" onPress={onClose} style={styles.iconBtn} hitSlop={8}>
            <Ionicons name="close" size={24} color={p.text} />
          </Pressable>
          <View style={{ flex: 1 }}>
            <Text style={styles.headerTitle}>{startMode ? "Étape finale : prix et stock" : "Prix et stock du live"}</Text>
            <Text style={styles.headerSub} numberOfLines={1}>{live?.title || ""}</Text>
          </View>
          <Pressable accessibilityRole="button" onPress={onSave} disabled={saving || loading} style={styles.saveSmallBtn}>
            {saving ? <ActivityIndicator size="small" color="#FFFFFF" /> : <Text style={styles.saveSmallText}>{startMode ? "Valider et démarrer" : "Enregistrer"}</Text>}
          </Pressable>
        </View>
        <ScrollView style={{ flex: 1 }} contentContainerStyle={styles.scroll} showsVerticalScrollIndicator={false} keyboardShouldPersistTaps="handled">
          {loading ? <SkeletonList rows={5} avatar={52} /> : null}
          {!loading && products.length === 0 ? <Text style={styles.empty}>Aucun produit lié à ce live.</Text> : null}
          {startMode && !loading ? (
            <View style={styles.startBanner}>
              <Ionicons name="radio-outline" size={16} color={p.accent} />
              <Text style={styles.startBannerText}>Vérifiez le prix et la quantité de chaque produit pendant le live. Le direct démarre quand vous touchez « Valider et démarrer ».</Text>
            </View>
          ) : null}
          {!loading && products.length > 0 ? (
            <Text style={styles.stepHint}>Prix du live : ce que paient les clients pendant le live (vide = prix normal). Stock réservé : quantité mise en vente dans le live. Chaque variante peut avoir son stock et son prix, ou être désactivée.</Text>
          ) : null}
          {products.map((product) => (
            <View key={`variant-product-${product.live_product_id}`} style={styles.card}>
              <View style={styles.variantHead}>
                <Image source={{ uri: product.image_url || DEFAULT_PRODUCT_IMAGE }} style={styles.pickImg} />
                <View style={{ flex: 1 }}>
                  <Text style={styles.pickName} numberOfLines={2}>{product.title}</Text>
                  <Text style={styles.pickMeta}>Prix normal {Number(product.base_price || 0).toLocaleString("fr-FR")} · stock {product.base_stock ?? 0}</Text>
                </View>
                <Pressable accessibilityRole="button" accessibilityLabel="Retirer du live" disabled={saving} style={styles.roundBtn} onPress={() => onRemoveProduct(product)}>
                  <Ionicons name="trash-outline" size={20} color={p.danger} />
                </Pressable>
              </View>
              <View style={styles.twoInputs}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.fieldLabel}>Prix pendant le live</Text>
                  <TextInput value={product.price_live} onChangeText={(v) => onChangeProduct(product.live_product_id, "price_live", v)} keyboardType="decimal-pad" placeholder="Prix" placeholderTextColor={p.muted} style={styles.input} />
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={styles.fieldLabel}>Stock réservé</Text>
                  <TextInput value={product.stock_live} onChangeText={(v) => onChangeProduct(product.live_product_id, "stock_live", v)} keyboardType="number-pad" placeholder="Stock" placeholderTextColor={p.muted} style={styles.input} />
                </View>
              </View>
              {product.variants.length > 0 ? (
                <View style={styles.variantLegend}>
                  <Text style={[styles.legendText, { flex: 1 }]}>Variante</Text>
                  <Text style={[styles.legendText, { width: 56, textAlign: "center" }]}>Stock</Text>
                  <Text style={[styles.legendText, { width: 56, textAlign: "center" }]}>Prix</Text>
                  <Text style={[styles.legendText, { width: 44, textAlign: "center" }]}>Actif</Text>
                </View>
              ) : null}
              {product.variants.map((variant) => (
                <View key={`${product.live_product_id}-${variant.variant_key}`} style={styles.variantRow}>
                  <View style={[styles.swatch, { backgroundColor: variant.color_code || p.raised }]} />
                  <View style={{ flex: 1 }}>
                    <Text style={styles.variantName} numberOfLines={1}>{variant.color_name}</Text>
                    <Text style={styles.pickMeta} numberOfLines={1}>{variant.size_name}</Text>
                  </View>
                  <TextInput value={variant.stock_live} onChangeText={(v) => onChangeVariant(product.live_product_id, variant.variant_key, "stock_live", v)} keyboardType="number-pad" placeholder="Stock" placeholderTextColor={p.muted} style={styles.miniInput} />
                  <TextInput value={variant.price_live} onChangeText={(v) => onChangeVariant(product.live_product_id, variant.variant_key, "price_live", v)} keyboardType="decimal-pad" placeholder="Prix" placeholderTextColor={p.muted} style={styles.miniInput} />
                  <Switch value={variant.active} onValueChange={(v) => onChangeVariant(product.live_product_id, variant.variant_key, "active", v)} trackColor={{ false: p.isDark ? "#3A3A3A" : "#D6D3CC", true: p.accent }} thumbColor="#FFFFFF" />
                </View>
              ))}
            </View>
          ))}
        </ScrollView>
      </SafeAreaView>
    </Modal>
  );
}

function LiveManagerCard({
  styles, p, lives, loading, actionId, onRefresh, onEdit, onStart, onEnd, onVariants, onToggle, onDelete,
}: {
  styles: ReturnType<typeof makeStyles>;
  p: VendorPalette;
  lives: LiveCommerceEvent[];
  loading: boolean;
  actionId: number | null;
  onRefresh: () => void;
  onEdit: (live: LiveCommerceEvent) => void;
  onStart: (live: LiveCommerceEvent) => void;
  onEnd: (live: LiveCommerceEvent) => void;
  onVariants: (live: LiveCommerceEvent) => void;
  onToggle: (live: LiveCommerceEvent) => void;
  onDelete: (live: LiveCommerceEvent) => void;
}) {
  const label = (status: string) => ({ live: "En direct", scheduled: "Prévu", draft: "Brouillon", ended: "Terminé" } as Record<string, string>)[status] || status;
  return (
    <View style={{ gap: 12 }}>
      <Pressable accessibilityRole="button" onPress={onRefresh} style={styles.refreshRow}>
        {loading ? <ActivityIndicator size="small" color={p.accent} /> : <Ionicons name="refresh" size={18} color={p.muted} />}
        <Text style={styles.refreshText}>Actualiser</Text>
      </Pressable>
      {lives.length === 0 && !loading ? (
        <View style={styles.card}>
          <Text style={styles.cardTitle}>Aucun live pour le moment</Text>
          <Text style={styles.empty}>Préparez votre premier live dans l'onglet « Préparer ».</Text>
        </View>
      ) : null}
      {lives.slice(0, 20).map((live) => {
        const isLive = live.status === "live";
        const busy = actionId === live.id;
        return (
          <View key={`vendor-live-${live.id}`} style={styles.card}>
            <View style={styles.liveHead}>
              <View style={[styles.statusDot, { backgroundColor: isLive ? p.accent : p.muted }]} />
              <Text style={styles.liveTitle} numberOfLines={1}>{live.title}</Text>
              <Text style={[styles.liveStatus, isLive && { color: p.accent }]}>{label(live.status)}</Text>
            </View>
            <Text style={styles.pickMeta}>{live.products?.length ?? 0} produits · {live.visibility === "private" ? "privé" : "public"}{isLive ? ` · ${live.stats?.viewers ?? 0} spectateurs` : ""}</Text>
            <View style={styles.liveActions}>
              <Pressable accessibilityRole="button" disabled={busy} onPress={() => (isLive ? onEnd(live) : onStart(live))} style={[styles.primaryAct, isLive && { backgroundColor: p.danger }]}>
                {busy ? <ActivityIndicator size="small" color="#FFFFFF" /> : <Ionicons name={isLive ? "stop-circle-outline" : "play-circle-outline"} size={17} color="#FFFFFF" />}
                <Text style={styles.primaryActText}>{isLive ? "Terminer" : "Démarrer"}</Text>
              </Pressable>
              <Pressable accessibilityRole="button" accessibilityLabel="Modifier" disabled={busy} style={styles.actChip} onPress={() => onEdit(live)}><Ionicons name="create-outline" size={15} color={p.text} /><Text style={styles.actChipText}>Modifier</Text></Pressable>
              <Pressable accessibilityRole="button" accessibilityLabel="Prix et stock" disabled={busy} style={styles.actChip} onPress={() => onVariants(live)}><Ionicons name="pricetags-outline" size={15} color={p.text} /><Text style={styles.actChipText}>Prix et stock</Text></Pressable>
              <Pressable accessibilityRole="button" accessibilityLabel={live.is_active ? "Masquer" : "Afficher"} disabled={busy} style={styles.roundBtn} onPress={() => onToggle(live)}><Ionicons name={live.is_active ? "eye-outline" : "eye-off-outline"} size={17} color={p.text} /></Pressable>
              <Pressable accessibilityRole="button" accessibilityLabel="Supprimer" disabled={busy} style={styles.roundBtn} onPress={() => onDelete(live)}><Ionicons name="trash-outline" size={17} color={p.danger} /></Pressable>
            </View>
          </View>
        );
      })}
    </View>
  );
}

function makeStyles(p: VendorPalette) {
  return StyleSheet.create({
    safe: { flex: 1, backgroundColor: p.bg },
    scroll: { padding: 14, gap: 10, paddingBottom: 60 },
    header: { flexDirection: "row", alignItems: "center", gap: 10, paddingHorizontal: 12, height: 52, borderBottomWidth: StyleSheet.hairlineWidth, borderBottomColor: p.border },
    iconBtn: { width: 36, height: 36, borderRadius: 18, alignItems: "center", justifyContent: "center", backgroundColor: p.card },
    headerTitle: { color: p.text, fontSize: 16, fontWeight: "900" },
    headerSub: { color: p.muted, fontSize: 11.5, marginTop: 1 },
    saveSmallBtn: { height: 34, paddingHorizontal: 13, borderRadius: 17, backgroundColor: p.accent, alignItems: "center", justifyContent: "center" },
    saveSmallText: { color: "#FFFFFF", fontSize: 12.5, fontWeight: "900" },
    tabsWrap: { paddingHorizontal: 14, paddingTop: 10 },
    tabs: { flexDirection: "row", backgroundColor: p.card, borderRadius: 12, padding: 3, borderWidth: 1, borderColor: p.border },
    tab: { flex: 1, height: 34, borderRadius: 9, alignItems: "center", justifyContent: "center" },
    tabOn: { backgroundColor: p.ink },
    tabText: { color: p.muted, fontSize: 13, fontWeight: "800" },
    tabTextOn: { color: p.onInk },
    card: { backgroundColor: p.card, borderRadius: 14, padding: 12, gap: 9, borderWidth: 1, borderColor: p.border },
    cardHeader: { flexDirection: "row", alignItems: "flex-start", justifyContent: "space-between", gap: 8 },
    cardTitle: { color: p.text, fontSize: 14.5, fontWeight: "900" },
    counter: { color: p.accent, fontSize: 12, fontWeight: "800", marginTop: 3 },
    stepHead: { flex: 1, flexDirection: "row", alignItems: "flex-start", gap: 9 },
    stepNum: { width: 22, height: 22, borderRadius: 11, backgroundColor: p.ink, alignItems: "center", justifyContent: "center", marginTop: 1 },
    stepNumText: { color: p.onInk, fontSize: 11.5, fontWeight: "900" },
    stepHint: { color: p.muted, fontSize: 11.5, lineHeight: 16, marginTop: 1 },
    checkRow: { flexDirection: "row", alignItems: "center", gap: 8, minHeight: 28 },
    checkLabel: { color: p.text, fontSize: 13, fontWeight: "800", width: 74 },
    checkText: { color: p.muted, fontSize: 12, fontWeight: "600", flex: 1 },
    modeHint: { color: p.muted, fontSize: 11.5, lineHeight: 16 },
    fieldLabel: { color: p.text, fontSize: 12, fontWeight: "800", marginBottom: -4 },
    coverRow: { flexDirection: "row", gap: 12, alignItems: "center" },
    coverBox: { width: 64, height: 96, borderRadius: 10, overflow: "hidden", backgroundColor: p.bg, borderWidth: 1, borderColor: p.border, alignItems: "center", justifyContent: "center" },
    coverHint: { color: p.muted, fontSize: 11.5, lineHeight: 16 },
    coverBtn: { height: 32, paddingHorizontal: 14, borderRadius: 16, backgroundColor: "#C8441A", alignItems: "center", justifyContent: "center" },
    coverBtnGhost: { backgroundColor: "transparent", borderWidth: 1, borderColor: p.border },
    coverBtnText: { color: "#FFFFFF", fontSize: 12, fontWeight: "800" },
    input: { minHeight: 40, borderRadius: 10, backgroundColor: p.bg, borderWidth: 1, borderColor: p.border, paddingHorizontal: 11, color: p.text, fontSize: 13.5 },
    inputTall: { minHeight: 68, paddingTop: 10, textAlignVertical: "top" },
    twoInputs: { flexDirection: "row", gap: 8 },
    searchBox: { height: 38, flexDirection: "row", alignItems: "center", gap: 8, paddingHorizontal: 12, borderRadius: 19, backgroundColor: p.bg, borderWidth: 1, borderColor: p.border },
    searchInput: { flex: 1, color: p.text, fontSize: 13.5, padding: 0 },
    tools: { flexDirection: "row", gap: 8 },
    toolBtn: { height: 30, paddingHorizontal: 12, borderRadius: 15, borderWidth: 1, borderColor: p.border, alignItems: "center", justifyContent: "center" },
    toolText: { color: p.text, fontSize: 12, fontWeight: "800" },
    empty: { color: p.muted, fontSize: 12.5, lineHeight: 18, textAlign: "center", paddingVertical: 10 },
    pickRow: { flexDirection: "row", alignItems: "center", gap: 10, padding: 7, borderRadius: 12, backgroundColor: p.bg, borderWidth: 1, borderColor: p.border },
    pickRowOn: { borderColor: p.ink, borderWidth: 1.5 },
    pickImg: { width: 44, height: 44, borderRadius: 9, backgroundColor: p.raised },
    pickName: { color: p.text, fontSize: 13, fontWeight: "700" },
    pickMeta: { color: p.muted, fontSize: 11.5 },
    pickCheck: { width: 22, height: 22, borderRadius: 11, borderWidth: 1.5, borderColor: p.muted, alignItems: "center", justifyContent: "center" },
    pickCheckOn: { backgroundColor: p.ink, borderColor: p.ink },
    moreBtn: { height: 36, borderRadius: 18, borderWidth: 1, borderColor: p.border, alignItems: "center", justifyContent: "center" },
    moreBtnText: { color: p.text, fontSize: 12.5, fontWeight: "800" },
    switchRow: { flexDirection: "row", alignItems: "center", gap: 10, minHeight: 44 },
    switchTitle: { color: p.text, fontSize: 13.5, fontWeight: "800" },
    switchSub: { color: p.muted, fontSize: 11.5, marginTop: 1, lineHeight: 15 },
    moreOptions: { height: 40, flexDirection: "row", alignItems: "center", justifyContent: "space-between", gap: 8, borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: p.border },
    moreOptionsText: { color: p.text, fontSize: 13, fontWeight: "800" },
    chipsRow: { flexDirection: "row", flexWrap: "wrap", gap: 6 },
    chip: { height: 32, paddingHorizontal: 12, borderRadius: 16, borderWidth: 1, borderColor: p.border, backgroundColor: p.bg, alignItems: "center", justifyContent: "center" },
    chipOn: { backgroundColor: p.ink, borderColor: p.ink },
    chipText: { color: p.text, fontSize: 12.5, fontWeight: "800" },
    chipTextOn: { color: p.onInk },
    editBanner: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", backgroundColor: p.card, borderRadius: 12, padding: 10, borderLeftWidth: 3, borderLeftColor: p.accent },
    editBannerText: { color: p.text, fontSize: 12.5, fontWeight: "700" },
    editBannerLink: { color: p.accent, fontSize: 12.5, fontWeight: "900" },
    ctaBar: { paddingHorizontal: 14, paddingTop: 8, paddingBottom: 12, gap: 6, backgroundColor: p.bg, borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: p.border },
    ctaHint: { color: p.muted, fontSize: 11.5, textAlign: "center" },
    cta: { height: 46, borderRadius: 23, backgroundColor: p.accent, flexDirection: "row", gap: 8, alignItems: "center", justifyContent: "center" },
    ctaText: { color: "#FFFFFF", fontSize: 15, fontWeight: "900" },
    refreshRow: { flexDirection: "row", alignItems: "center", gap: 6, alignSelf: "flex-end", height: 28 },
    refreshText: { color: p.muted, fontSize: 12, fontWeight: "700" },
    liveHead: { flexDirection: "row", alignItems: "center", gap: 8 },
    statusDot: { width: 8, height: 8, borderRadius: 4 },
    liveTitle: { flex: 1, color: p.text, fontSize: 14, fontWeight: "900" },
    liveStatus: { color: p.muted, fontSize: 11.5, fontWeight: "800" },
    liveActions: { flexDirection: "row", flexWrap: "wrap", alignItems: "center", gap: 6, marginTop: 2 },
    primaryAct: { height: 32, paddingHorizontal: 12, borderRadius: 16, backgroundColor: p.accent, flexDirection: "row", gap: 5, alignItems: "center", justifyContent: "center" },
    primaryActText: { color: "#FFFFFF", fontSize: 12.5, fontWeight: "900" },
    actChip: { height: 32, paddingHorizontal: 10, borderRadius: 16, backgroundColor: p.bg, borderWidth: 1, borderColor: p.border, flexDirection: "row", gap: 5, alignItems: "center" },
    actChipText: { color: p.text, fontSize: 12, fontWeight: "800" },
    roundBtn: { width: 32, height: 32, borderRadius: 16, backgroundColor: p.bg, borderWidth: 1, borderColor: p.border, alignItems: "center", justifyContent: "center" },
    variantHead: { flexDirection: "row", alignItems: "center", gap: 10 },
    startBanner: { flexDirection: "row", alignItems: "flex-start", gap: 8, padding: 10, borderRadius: 12, backgroundColor: p.card, borderWidth: 1, borderColor: p.accent },
    startBannerText: { flex: 1, color: p.text, fontSize: 12.5, fontWeight: "700", lineHeight: 17 },
    variantLegend: { flexDirection: "row", alignItems: "center", gap: 6, paddingHorizontal: 8 },
    legendText: { color: p.muted, fontSize: 10.5, fontWeight: "800", textTransform: "uppercase", letterSpacing: 0.4 },
    variantRow: { flexDirection: "row", alignItems: "center", gap: 6, padding: 6, borderRadius: 10, backgroundColor: p.bg, borderWidth: 1, borderColor: p.border },
    swatch: { width: 18, height: 18, borderRadius: 5, borderWidth: 1, borderColor: p.border },
    variantName: { color: p.text, fontSize: 12.5, fontWeight: "800" },
    miniInput: { width: 56, minHeight: 34, borderRadius: 9, paddingHorizontal: 6, backgroundColor: p.card, borderWidth: 1, borderColor: p.border, color: p.text, fontSize: 12.5, fontWeight: "700", textAlign: "center" },
  });
}
