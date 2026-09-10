import React, { useCallback, useEffect, useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";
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
import { SafeAreaView } from "react-native-safe-area-context";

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

function toProductOption(p: LiveCommerceProduct): ProductOption {
  return {
    id: p.id,
    name: p.title,
    price: `${Number(p.promo_price ?? p.price_live ?? p.price ?? 0).toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} EUR`,
    oldPrice: p.old_price ? `${Number(p.old_price).toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} EUR` : undefined,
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

export default function StartLiveScreen({ onClose, onLaunch }: Props) {
  const { sessionId, user } = useAuth();
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);

  const [title, setTitle] = useState("Live Promotions Flash");
  const [description, setDescription] = useState("");
  const [coverUrl, setCoverUrl] = useState("");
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
      await loadVendorLives();
      Alert.alert("Variantes enregistrees", "Prix live, stock live et variantes ont ete synchronises.");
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
        Alert.alert("Demarrage impossible", res.ok ? res.data.error || "Reponse serveur invalide" : res.error);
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

      const started = await startLiveEvent(saved.data.live.id, { sessionId, timeoutMs: 12000 });
      if (!started.ok || !started.data.success) {
        Alert.alert("Live cree", "Le live est enregistre, mais le demarrage streaming a echoue.");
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

  return (
    <SafeAreaView edges={["top", "left", "right"]} style={styles.safe}>
      <View style={styles.header}>
        <Pressable accessibilityRole="button" onPress={onClose} style={styles.iconBtn}>
          <Ionicons name="chevron-back" size={18} color={styles._text} />
        </Pressable>
        <View style={{ flex: 1 }}>
          <Text style={styles.headerTitle}>Live commerce</Text>
          <Text style={styles.headerSub}>Creation, produits, planning et streaming</Text>
        </View>
        <View style={styles.livePill}>
          <View style={styles.liveDot} />
          <Text style={styles.liveText}>{isActive ? "PRET" : "BROUILLON"}</Text>
        </View>
      </View>

      <ScrollView style={{ flex: 1 }} contentContainerStyle={styles.scroll} showsVerticalScrollIndicator={false}>
        <LinearGradient colors={["#EF4444", "#B91C1C", "#3B0764"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.hero}>
          <View style={styles.heroBadgeRow}>
            <View style={styles.heroBadge}><Ionicons name="radio" size={14} color="#FACC15" /></View>
            <Text style={styles.heroEyebrow}>LIVE SHOPPING LOW LATENCY</Text>
          </View>
          <Text style={styles.heroTitle}>Lancez une vente interactive, shoppable et mesurable.</Text>
          <Text style={styles.heroSub}>Produits epingles, chat, reactions, replay, statistiques et notifications depuis la base de donnees.</Text>
          <View style={styles.heroStats}>
            <Stat value="8" label="Produits max" />
            <Stat value={`${duration || 45} min`} label="Duree" />
            <Stat value={visibility === "public" ? "Public" : "Prive"} label="Mode" />
          </View>
        </LinearGradient>

        <View style={styles.previewCard}>
          <View style={styles.previewVideo}>
            <Ionicons name="videocam" size={32} color="rgba(255,255,255,0.45)" />
            <Text style={styles.previewText}>Apercu camera / LiveKit</Text>
            <View style={styles.recDot}><View style={styles.recDotInner} /><Text style={styles.recText}>LIVE</Text></View>
          </View>
        </View>

        <LiveManagerCard
          styles={styles}
          lives={vendorLives}
          loading={loadingLives}
          actionId={liveActionId}
          onRefresh={loadVendorLives}
          onEdit={editLive}
          onStart={startExistingLive}
          onEnd={endExistingLive}
          onVariants={openVariants}
          onToggle={toggleExistingLive}
          onDelete={confirmDeleteLive}
        />

        <View style={styles.card}>
          <Text style={styles.cardTitle}>{editingLiveId ? "Modifier le live" : "Informations du live"}</Text>
          <TextInput value={title} onChangeText={setTitle} placeholder="Ex : Live Promotions Flash" placeholderTextColor={styles._muted} maxLength={160} style={styles.input} />
          <TextInput value={description} onChangeText={setDescription} placeholder="Description courte, offre, demonstration..." placeholderTextColor={styles._muted} multiline maxLength={500} style={[styles.input, styles.inputTall]} />
          <View style={styles.twoInputs}>
            <TextInput value={category} onChangeText={setCategory} placeholder="Categorie" placeholderTextColor={styles._muted} style={[styles.input, styles.flexInput]} />
            <TextInput value={duration} onChangeText={setDuration} placeholder="Duree min" placeholderTextColor={styles._muted} keyboardType="number-pad" style={[styles.input, styles.durationInput]} />
          </View>
          <TextInput value={coverUrl} onChangeText={setCoverUrl} placeholder="URL miniature / cover (optionnel)" placeholderTextColor={styles._muted} autoCapitalize="none" style={styles.input} />
          <TextInput value={scheduledStart} onChangeText={setScheduledStart} placeholder="Programmation YYYY-MM-DD HH:mm (vide = maintenant)" placeholderTextColor={styles._muted} autoCapitalize="none" style={styles.input} />
        </View>

        <View style={styles.card}>
          <View style={styles.cardHeader}>
            <Text style={styles.cardTitle}>Produits lies au live</Text>
            <Text style={styles.counterText}>{picked.length}/{products.length} selectionnes</Text>
          </View>
          <View style={styles.catalogInsight}>
            <View style={styles.catalogInsightIcon}>
              <Ionicons name="sparkles-outline" size={14} color="#FACC15" />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.catalogInsightTitle}>Catalogue boutique complet</Text>
              <Text style={styles.catalogInsightText}>
                Produits actifs, inactifs et variantes sont visibles pour preparer un live vente plus precis.
              </Text>
            </View>
          </View>
          <TextInput
            value={productSearch}
            onChangeText={setProductSearch}
            placeholder="Rechercher un produit fournisseur..."
            placeholderTextColor={styles._muted}
            style={styles.searchInput}
          />
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.categoryRow}>
            {productCategories.map((cat) => {
              const active = productCategory === cat;
              return (
                <Pressable key={`live-cat-${cat}`} accessibilityRole="button" onPress={() => setProductCategory(cat)} style={[styles.categoryChip, active && styles.categoryChipActive]}>
                  <Text style={[styles.categoryChipText, active && styles.categoryChipTextActive]}>{cat}</Text>
                </Pressable>
              );
            })}
          </ScrollView>
          <View style={styles.selectionTools}>
            <Pressable accessibilityRole="button" onPress={selectVisibleActiveProducts} style={styles.selectionToolBtn}>
              <Ionicons name="checkmark-done-outline" size={13} color="#FFFFFF" />
              <Text style={styles.selectionToolText}>Selectionner visibles</Text>
            </Pressable>
            <Pressable accessibilityRole="button" onPress={() => setPicked([])} style={styles.selectionToolGhost}>
              <Ionicons name="close-circle-outline" size={13} color="#EF4444" />
              <Text style={styles.selectionToolGhostText}>Vider</Text>
            </Pressable>
          </View>
          {loadingProducts ? (
            <View style={styles.loadingRow}>
              <ActivityIndicator size="small" color="#EF4444" />
              <Text style={styles.subMuted}>Chargement du catalogue boutique...</Text>
            </View>
          ) : null}
          {!loadingProducts && products.length === 0 ? (
            <View style={styles.emptyLiveBox}>
              <Ionicons name="cube-outline" size={24} color={styles._muted} />
              <Text style={styles.subMuted}>Aucun produit trouve dans cette boutique. Ajoutez des produits avant de lancer le live.</Text>
            </View>
          ) : null}
          {!loadingProducts && products.length > 0 && filteredProducts.length === 0 ? (
            <View style={styles.emptyLiveBox}>
              <Ionicons name="search-outline" size={24} color={styles._muted} />
              <Text style={styles.subMuted}>Aucun produit ne correspond au filtre.</Text>
            </View>
          ) : null}
          <View style={styles.productsGrid}>
            {filteredProducts.map((p, index) => {
              const active = picked.includes(p.id);
              return (
                <Pressable key={`live-product-${p.id}-${index}-${p.name}`} accessibilityRole="button" onPress={() => togglePick(p.id)} style={[styles.prodCard, active && styles.prodCardActive]}>
                  <Image source={{ uri: p.img }} style={styles.prodImg} />
                  {p.promo ? (
                    <View style={styles.promoPill}>
                      <Text style={styles.promoPillText}>{p.promo}</Text>
                    </View>
                  ) : null}
                  {!p.isActive ? (
                    <View style={styles.inactivePill}>
                      <Text style={styles.promoPillText}>Inactif</Text>
                    </View>
                  ) : null}
                  <Text style={styles.prodName} numberOfLines={2}>{p.name}</Text>
                  <Text style={styles.prodMeta} numberOfLines={1}>{p.category || "Catalogue"}</Text>
                  {p.variantsCount ? (
                    <Text style={styles.variantMeta} numberOfLines={1}>
                      {p.variantsCount} variantes {p.variantSummary ? `· ${p.variantSummary}` : ""}
                    </Text>
                  ) : (
                    <Text style={styles.variantMeta}>Produit standard</Text>
                  )}
                  <Text style={styles.prodPrice}>{p.price}</Text>
                  {p.oldPrice ? <Text style={styles.prodOldPrice}>{p.oldPrice}</Text> : null}
                  {typeof p.stock === "number" ? <Text style={styles.prodStock}>Stock {p.stock}</Text> : null}
                  {active ? <View style={styles.prodCheck}><Ionicons name="checkmark" size={10} color="#FFFFFF" /></View> : null}
                </Pressable>
              );
            })}
          </View>
        </View>

        <View style={styles.card}>
          <Text style={styles.cardTitle}>Checklist pre-live</Text>
          {preLiveChecks.map((c) => {
            const ok = c.status === "success";
            const warn = c.status === "warning";
            return (
              <Pressable
                key={c.key}
                accessibilityRole="button"
                onPress={() => ("manualKey" in c && c.manualKey ? toggleCheck(c.manualKey) : undefined)}
                style={styles.checkRow}
              >
                <View style={[styles.checkBox, ok && styles.checkBoxOk, warn && styles.checkBoxWarn]}>
                  <Ionicons name={ok ? "checkmark" : warn ? "alert" : "close"} size={11} color="#FFFFFF" />
                </View>
                <Ionicons name={c.icon} size={14} color={ok ? "#22C55E" : warn ? "#F59E0B" : "#EF4444"} />
                <View style={{ flex: 1 }}>
                  <Text style={[styles.checkLabel, ok && { color: "#22C55E" }, warn && { color: "#F59E0B" }]}>{c.label}</Text>
                  <Text style={styles.checkDetail}>{c.detail}</Text>
                </View>
                <View style={[styles.statusPill, ok ? styles.statusPillOk : warn ? styles.statusPillWarn : styles.statusPillError]}>
                  <Text style={styles.statusPillText}>{ok ? "OK" : warn ? "A verifier" : "Bloquant"}</Text>
                </View>
              </Pressable>
            );
          })}
        </View>

        <View style={styles.card}>
          <Text style={styles.cardTitle}>Options avancees</Text>
          <Toggle icon="earth" label="Live public" sub={visibility === "public" ? "Visible par tous les clients" : "Acces prive via lien ou invitation"} value={visibility === "public"} onChange={(v) => setVisibility(v ? "public" : "private")} />
          <Toggle icon="power" label="Activer le live" sub="Desactive = brouillon enregistre sans demarrage" value={isActive} onChange={setIsActive} />
          <Toggle icon="chatbubbles-outline" label="Commentaires live" sub="Chat temps reel, badges et moderation" value={advancedOptions.allow_comments !== false} onChange={(v) => updateAdvancedOption("allow_comments", v)} />
          <Toggle icon="heart-outline" label="Reactions et likes" sub="Likes, emojis et engagement live" value={advancedOptions.allow_reactions !== false} onChange={(v) => updateAdvancedOption("allow_reactions", v)} />
          <Toggle icon="shield-checkmark-outline" label="Mode moderation" sub="Suppression, anti-spam et bannissement" value={advancedOptions.moderation_enabled !== false} onChange={(v) => updateAdvancedOption("moderation_enabled", v)} />
          <Toggle icon="people-outline" label="Interventions video" sub="Les clients peuvent demander a intervenir" value={advancedOptions.allow_video_guests !== false} onChange={(v) => updateAdvancedOption("allow_video_guests", v)} />
          <Toggle icon="ticket-outline" label="Coupons live" sub="Coupons et offres reservees au live" value={advancedOptions.coupons_enabled !== false} onChange={(v) => updateAdvancedOption("coupons_enabled", v)} />
          <Toggle icon="flash-outline" label="Promotions flash" sub="Animation prix, stock et compte a rebours" value={advancedOptions.flash_promotions_enabled !== false} onChange={(v) => updateAdvancedOption("flash_promotions_enabled", v)} />
          <Toggle icon="recording" label="Enregistrer le replay" sub="Disponible apres le live si le provider le permet" value={recordReplay} onChange={(v) => { setRecordReplay(v); updateAdvancedOption("auto_recording", v); }} />
          <Toggle icon="cellular-outline" label="Mode faible connexion" sub="Optimise la qualite pour reseaux mobiles instables" value={advancedOptions.low_data_mode === true} onChange={(v) => updateAdvancedOption("low_data_mode", v)} />
          <Toggle icon="notifications" label="Notifier les abonnes" sub="Push et rappel avant le demarrage" value={notifyFollowers} onChange={setNotifyFollowers} />
          <View style={styles.qualityBlock}>
            <Text style={styles.qualityTitle}>Qualite streaming</Text>
            <View style={styles.qualityRow}>
              {LIVE_QUALITIES.map((quality) => {
                const active = (advancedOptions.stream_quality || "adaptive") === quality.key;
                return (
                  <Pressable key={quality.key} accessibilityRole="button" onPress={() => updateAdvancedOption("stream_quality", quality.key)} style={[styles.qualityChip, active && styles.qualityChipActive]}>
                    <Text style={[styles.qualityChipText, active && styles.qualityChipTextActive]}>{quality.label}</Text>
                  </Pressable>
                );
              })}
            </View>
          </View>
        </View>

        <Pressable accessibilityRole="button" onPress={handleLaunch} disabled={saving} style={[styles.cta, saving && { opacity: 0.7 }]}>
          <LinearGradient colors={["#EF4444", "#7F1D1D"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 0 }} style={styles.ctaGrad}>
            <View style={styles.ctaPulse} />
            {saving ? <ActivityIndicator size="small" color="#FFFFFF" /> : <Ionicons name="radio" size={16} color="#FFFFFF" />}
            <Text style={styles.ctaText}>{isActive ? "Creer et demarrer le live" : "Enregistrer le brouillon"}</Text>
          </LinearGradient>
        </Pressable>
      </ScrollView>

      <VariantEditorModal
        styles={styles}
        live={variantLive}
        products={variantProducts}
        loading={variantLoading}
        saving={variantSaving}
        onClose={() => {
          if (variantSaving) return;
          setVariantLive(null);
          setVariantProducts([]);
        }}
        onSave={saveVariantDraft}
        onRemoveProduct={removeVariantProduct}
        onChangeProduct={updateVariantProduct}
        onChangeVariant={updateVariantRow}
      />
    </SafeAreaView>
  );
}

function VariantEditorModal({
  styles,
  live,
  products,
  loading,
  saving,
  onClose,
  onSave,
  onRemoveProduct,
  onChangeProduct,
  onChangeVariant,
}: {
  styles: ReturnType<typeof makeStyles>;
  live: LiveCommerceEvent | null;
  products: VariantDraftProduct[];
  loading: boolean;
  saving: boolean;
  onClose: () => void;
  onSave: () => void;
  onRemoveProduct: (product: VariantDraftProduct) => void;
  onChangeProduct: (liveProductId: number, field: "price_live" | "stock_live", value: string) => void;
  onChangeVariant: (
    liveProductId: number,
    variantKey: string,
    field: "price_live" | "stock_live" | "active",
    value: string | boolean
  ) => void;
}) {
  return (
    <Modal visible={!!live} animationType="slide" onRequestClose={onClose}>
      <SafeAreaView edges={["top", "left", "right"]} style={styles.safe}>
        <View style={styles.header}>
          <Pressable accessibilityRole="button" onPress={onClose} style={styles.iconBtn}>
            <Ionicons name="close" size={18} color={styles._text} />
          </Pressable>
          <View style={{ flex: 1 }}>
            <Text style={styles.headerTitle}>Variantes live</Text>
            <Text style={styles.headerSub} numberOfLines={1}>{live?.title || "Prix, stock et options shoppables"}</Text>
          </View>
          <Pressable accessibilityRole="button" onPress={onSave} disabled={saving || loading} style={styles.saveSmallBtn}>
            {saving ? <ActivityIndicator size="small" color="#FFFFFF" /> : <Ionicons name="save" size={14} color="#FFFFFF" />}
          </Pressable>
        </View>

        <ScrollView style={{ flex: 1 }} contentContainerStyle={styles.variantScroll} showsVerticalScrollIndicator={false}>
          {loading ? (
            <View style={styles.emptyLiveBox}>
              <ActivityIndicator color="#EF4444" />
              <Text style={styles.subMuted}>Chargement des produits et variantes...</Text>
            </View>
          ) : null}

          {!loading && products.length === 0 ? (
            <View style={styles.emptyLiveBox}>
              <Ionicons name="cube-outline" size={24} color={styles._muted} />
              <Text style={styles.subMuted}>Aucun produit lie a ce live.</Text>
            </View>
          ) : null}

          {products.map((product) => (
            <View key={`variant-product-${product.live_product_id}`} style={styles.variantProductCard}>
              <View style={styles.variantProductHead}>
                <Image source={{ uri: product.image_url || "https://images.unsplash.com/photo-1604654894610-df63bc536371?w=180" }} style={styles.variantProductImg} />
                <View style={{ flex: 1 }}>
                  <Text style={styles.liveAdminTitle} numberOfLines={2}>{product.title}</Text>
                  <Text style={styles.liveAdminMeta}>
                    Base {Number(product.base_price || 0).toLocaleString("fr-FR")} · stock {product.base_stock ?? 0}
                  </Text>
                </View>
                <Pressable accessibilityRole="button" disabled={saving} style={styles.liveIconBtnDanger} onPress={() => onRemoveProduct(product)}>
                  <Ionicons name="trash-outline" size={13} color="#EF4444" />
                </Pressable>
              </View>

              <View style={styles.variantInputsRow}>
                <View style={styles.variantInputGroup}>
                  <Text style={styles.variantLabel}>Prix LIVE</Text>
                  <TextInput
                    value={product.price_live}
                    onChangeText={(value) => onChangeProduct(product.live_product_id, "price_live", value)}
                    keyboardType="decimal-pad"
                    placeholder="Prix"
                    placeholderTextColor={styles._muted}
                    style={styles.variantInput}
                  />
                </View>
                <View style={styles.variantInputGroup}>
                  <Text style={styles.variantLabel}>Stock LIVE</Text>
                  <TextInput
                    value={product.stock_live}
                    onChangeText={(value) => onChangeProduct(product.live_product_id, "stock_live", value)}
                    keyboardType="number-pad"
                    placeholder="Stock"
                    placeholderTextColor={styles._muted}
                    style={styles.variantInput}
                  />
                </View>
              </View>

              <View style={styles.variantRows}>
                {product.variants.map((variant) => (
                  <View key={`${product.live_product_id}-${variant.variant_key}`} style={styles.variantRow}>
                    <View style={styles.variantNameBlock}>
                      <View style={[styles.colorSwatch, { backgroundColor: variant.color_code || "rgba(148,163,184,0.28)" }]} />
                      <View style={{ flex: 1 }}>
                        <Text style={styles.variantName} numberOfLines={1}>{variant.color_name}</Text>
                        <Text style={styles.variantSub} numberOfLines={1}>{variant.size_name}</Text>
                      </View>
                    </View>
                    <TextInput
                      value={variant.stock_live}
                      onChangeText={(value) => onChangeVariant(product.live_product_id, variant.variant_key, "stock_live", value)}
                      keyboardType="number-pad"
                      placeholder="Stock"
                      placeholderTextColor={styles._muted}
                      style={styles.variantMiniInput}
                    />
                    <TextInput
                      value={variant.price_live}
                      onChangeText={(value) => onChangeVariant(product.live_product_id, variant.variant_key, "price_live", value)}
                      keyboardType="decimal-pad"
                      placeholder="Prix"
                      placeholderTextColor={styles._muted}
                      style={styles.variantMiniInput}
                    />
                    <Switch
                      value={variant.active}
                      onValueChange={(value) => onChangeVariant(product.live_product_id, variant.variant_key, "active", value)}
                      trackColor={{ false: "#52525B", true: "#EF4444" }}
                      thumbColor="#FFFFFF"
                    />
                  </View>
                ))}
              </View>
            </View>
          ))}
        </ScrollView>
      </SafeAreaView>
    </Modal>
  );
}

function LiveManagerCard({
  styles,
  lives,
  loading,
  actionId,
  onRefresh,
  onEdit,
  onStart,
  onEnd,
  onVariants,
  onToggle,
  onDelete,
}: {
  styles: ReturnType<typeof makeStyles>;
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
  return (
    <View style={styles.card}>
      <View style={styles.cardHeader}>
        <View>
          <Text style={styles.cardTitle}>Lives de la boutique</Text>
          <Text style={styles.subMuted}>Creation, edition, demarrage, replay et moderation</Text>
        </View>
        <Pressable accessibilityRole="button" style={styles.refreshBtn} onPress={onRefresh}>
          {loading ? <ActivityIndicator size="small" color="#EF4444" /> : <Ionicons name="refresh" size={14} color="#EF4444" />}
        </Pressable>
      </View>
      {lives.length === 0 && !loading ? (
        <View style={styles.emptyLiveBox}>
          <Ionicons name="radio-outline" size={24} color={styles._muted} />
          <Text style={styles.subMuted}>Aucun live encore configure pour cette boutique.</Text>
        </View>
      ) : null}
      {lives.slice(0, 8).map((live, index) => {
        const isLive = live.status === "live";
        const busy = actionId === live.id;
        return (
          <View key={`vendor-live-${live.id}-${index}-${live.status}`} style={styles.liveAdminRow}>
            <View style={styles.liveAdminIcon}>
              <Ionicons name={isLive ? "radio" : "calendar-outline"} size={15} color={isLive ? "#EF4444" : "#A855F7"} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.liveAdminTitle} numberOfLines={1}>{live.title}</Text>
              <Text style={styles.liveAdminMeta} numberOfLines={1}>
                {live.status} · {live.visibility === "private" ? "prive" : "public"} · {live.products?.length ?? 0} produits · {live.stats?.viewers ?? 0} vues live
              </Text>
            </View>
            <View style={styles.liveAdminActions}>
              <Pressable accessibilityRole="button" disabled={busy} style={styles.liveIconBtn} onPress={() => onEdit(live)}>
                <Ionicons name="create-outline" size={13} color="#A855F7" />
              </Pressable>
              <Pressable accessibilityRole="button" disabled={busy} style={styles.liveIconBtn} onPress={() => onVariants(live)}>
                <Ionicons name="options-outline" size={13} color="#06B6D4" />
              </Pressable>
              <Pressable accessibilityRole="button" disabled={busy} style={styles.liveIconBtn} onPress={() => (isLive ? onEnd(live) : onStart(live))}>
                {busy ? <ActivityIndicator size="small" color="#EF4444" /> : <Ionicons name={isLive ? "stop-circle-outline" : "play-circle-outline"} size={13} color={isLive ? "#F59E0B" : "#22C55E"} />}
              </Pressable>
              <Pressable accessibilityRole="button" disabled={busy} style={styles.liveIconBtn} onPress={() => onToggle(live)}>
                <Ionicons name={live.is_active ? "eye-outline" : "eye-off-outline"} size={13} color={live.is_active ? "#22C55E" : "#94A3B8"} />
              </Pressable>
              <Pressable accessibilityRole="button" disabled={busy} style={styles.liveIconBtnDanger} onPress={() => onDelete(live)}>
                <Ionicons name="trash-outline" size={13} color="#EF4444" />
              </Pressable>
            </View>
          </View>
        );
      })}
    </View>
  );
}

function Stat({ value, label }: { value: string; label: string }) {
  return (
    <View style={{ alignItems: "center", flex: 1 }}>
      <Text style={{ color: "#FFFFFF", fontSize: 16, fontWeight: "900" }}>{value}</Text>
      <Text style={{ color: "rgba(255,255,255,0.78)", fontSize: 9, fontWeight: "700" }}>{label}</Text>
    </View>
  );
}

function Toggle({ icon, label, sub, value, onChange }: { icon: keyof typeof Ionicons.glyphMap; label: string; sub: string; value: boolean; onChange: (v: boolean) => void }) {
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const s = useMemo(() => makeStyles(isDark), [isDark]);
  return (
    <View style={s.toggleRow}>
      <View style={s.toggleIcon}><Ionicons name={icon} size={14} color="#EF4444" /></View>
      <View style={{ flex: 1 }}>
        <Text style={s.toggleLabel}>{label}</Text>
        <Text style={s.toggleSub}>{sub}</Text>
      </View>
      <Switch value={value} onValueChange={onChange} trackColor={{ false: "#52525B", true: "#EF4444" }} thumbColor="#FFFFFF" />
    </View>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0B0814" : "#F4F4F8";
  const cardBg = isDark ? "#15101F" : "#FFFFFF";
  const border = isDark ? "rgba(255,255,255,0.08)" : "#EAEAF0";
  const text = isDark ? "#FFFFFF" : "#1A1A2E";
  const muted = isDark ? "rgba(255,255,255,0.58)" : "#747486";
  const subtle = isDark ? "rgba(255,255,255,0.05)" : "#F1F1F6";

  return StyleSheet.create({
    _text: text as any,
    _muted: muted as any,
    safe: { flex: 1, backgroundColor: bg },
    scroll: { padding: 12, gap: 12, paddingBottom: 64 },
    row: { flexDirection: "row", alignItems: "center", gap: 6 },
    header: { flexDirection: "row", alignItems: "center", gap: 10, paddingHorizontal: 10, paddingVertical: 8, borderBottomWidth: 1, borderBottomColor: border, backgroundColor: cardBg },
    iconBtn: { width: 34, height: 34, borderRadius: 17, alignItems: "center", justifyContent: "center", backgroundColor: subtle, borderWidth: 1, borderColor: border },
    saveSmallBtn: { width: 38, height: 34, borderRadius: 13, alignItems: "center", justifyContent: "center", backgroundColor: "#EF4444" },
    headerTitle: { color: text, fontSize: 14, fontWeight: "900" },
    headerSub: { color: muted, fontSize: 9.5, fontWeight: "700", marginTop: 1 },
    livePill: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 8, paddingVertical: 4, borderRadius: 999, backgroundColor: "rgba(239,68,68,0.14)", borderWidth: 1, borderColor: "rgba(239,68,68,0.4)" },
    liveDot: { width: 6, height: 6, borderRadius: 3, backgroundColor: "#EF4444" },
    liveText: { color: "#EF4444", fontSize: 9, fontWeight: "900" },
    hero: { borderRadius: 16, padding: 14, gap: 7 },
    heroBadgeRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    heroBadge: { width: 30, height: 30, borderRadius: 10, backgroundColor: "rgba(255,255,255,0.18)", alignItems: "center", justifyContent: "center" },
    heroEyebrow: { color: "#FACC15", fontSize: 9.5, fontWeight: "900" },
    heroTitle: { color: "#FFFFFF", fontSize: 16, lineHeight: 21, fontWeight: "900" },
    heroSub: { color: "rgba(255,255,255,0.84)", fontSize: 10.5, fontWeight: "600", lineHeight: 15 },
    heroStats: { flexDirection: "row", marginTop: 10, paddingTop: 10, borderTopWidth: 1, borderTopColor: "rgba(255,255,255,0.18)" },
    previewCard: { borderRadius: 14, overflow: "hidden", borderWidth: 1, borderColor: border },
    previewVideo: { aspectRatio: 16 / 9, backgroundColor: "#0F0A18", alignItems: "center", justifyContent: "center", gap: 6, position: "relative" },
    previewText: { color: "rgba(255,255,255,0.62)", fontSize: 10, fontWeight: "800" },
    recDot: { position: "absolute", top: 10, left: 10, flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 8, paddingVertical: 3, borderRadius: 999, backgroundColor: "rgba(239,68,68,0.85)" },
    recDotInner: { width: 6, height: 6, borderRadius: 3, backgroundColor: "#FFFFFF" },
    recText: { color: "#FFFFFF", fontSize: 9, fontWeight: "900" },
    card: { backgroundColor: cardBg, borderRadius: 14, padding: 12, borderWidth: 1, borderColor: border, gap: 10 },
    cardHeader: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    cardTitle: { color: text, fontSize: 12.5, fontWeight: "900" },
    counterText: { color: "#EF4444", fontSize: 10, fontWeight: "900" },
    subMuted: { color: muted, fontSize: 10, fontWeight: "700" },
    refreshBtn: { width: 34, height: 34, borderRadius: 12, alignItems: "center", justifyContent: "center", backgroundColor: subtle, borderWidth: 1, borderColor: border },
    emptyLiveBox: { minHeight: 78, borderRadius: 13, alignItems: "center", justifyContent: "center", gap: 7, backgroundColor: subtle, borderWidth: 1, borderColor: border },
    liveAdminRow: { flexDirection: "row", alignItems: "center", gap: 9, padding: 9, borderRadius: 13, backgroundColor: subtle, borderWidth: 1, borderColor: border },
    liveAdminIcon: { width: 34, height: 34, borderRadius: 12, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(239,68,68,0.10)" },
    liveAdminTitle: { color: text, fontSize: 11.5, fontWeight: "900" },
    liveAdminMeta: { color: muted, fontSize: 9, fontWeight: "700", marginTop: 2 },
    liveAdminActions: { flexDirection: "row", alignItems: "center", gap: 5 },
    liveIconBtn: { width: 28, height: 28, borderRadius: 9, alignItems: "center", justifyContent: "center", backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    liveIconBtnDanger: { width: 28, height: 28, borderRadius: 9, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(239,68,68,0.10)", borderWidth: 1, borderColor: "rgba(239,68,68,0.24)" },
    variantScroll: { padding: 12, gap: 12, paddingBottom: 80 },
    variantProductCard: { backgroundColor: cardBg, borderRadius: 15, padding: 12, borderWidth: 1, borderColor: border, gap: 10 },
    variantProductHead: { flexDirection: "row", alignItems: "center", gap: 9 },
    variantProductImg: { width: 48, height: 48, borderRadius: 12, backgroundColor: "#1F1A2E" },
    variantInputsRow: { flexDirection: "row", gap: 8 },
    variantInputGroup: { flex: 1, gap: 5 },
    variantLabel: { color: muted, fontSize: 9, fontWeight: "900" },
    variantInput: { minHeight: 38, borderRadius: 11, paddingHorizontal: 9, backgroundColor: subtle, borderWidth: 1, borderColor: border, color: text, fontSize: 11, fontWeight: "800" },
    variantRows: { gap: 7 },
    variantRow: { flexDirection: "row", alignItems: "center", gap: 7, padding: 7, borderRadius: 12, backgroundColor: subtle, borderWidth: 1, borderColor: border },
    variantNameBlock: { flex: 1.15, flexDirection: "row", alignItems: "center", gap: 7, minWidth: 0 },
    colorSwatch: { width: 18, height: 18, borderRadius: 6, borderWidth: 1, borderColor: "rgba(255,255,255,0.22)" },
    variantName: { color: text, fontSize: 9.5, fontWeight: "900" },
    variantSub: { color: muted, fontSize: 8.5, fontWeight: "700", marginTop: 1 },
    variantMiniInput: { width: 58, minHeight: 32, borderRadius: 10, paddingHorizontal: 7, backgroundColor: cardBg, borderWidth: 1, borderColor: border, color: text, fontSize: 10, fontWeight: "800" },
    input: { color: text, fontSize: 12, fontWeight: "700", backgroundColor: subtle, borderRadius: 10, padding: 10, borderWidth: 1, borderColor: border },
    inputTall: { minHeight: 72, textAlignVertical: "top" },
    twoInputs: { flexDirection: "row", gap: 8 },
    flexInput: { flex: 1 },
    durationInput: { width: 108 },
    loadingRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    catalogInsight: { alignItems: "center", backgroundColor: isDark ? "rgba(250,204,21,0.08)" : "rgba(250,204,21,0.16)", borderColor: "rgba(250,204,21,0.28)", borderRadius: 14, borderWidth: 1, flexDirection: "row", gap: 10, padding: 10 },
    catalogInsightIcon: { alignItems: "center", backgroundColor: "rgba(250,204,21,0.18)", borderRadius: 11, height: 34, justifyContent: "center", width: 34 },
    catalogInsightTitle: { color: text, fontSize: 11, fontWeight: "900" },
    catalogInsightText: { color: muted, fontSize: 9.5, fontWeight: "700", lineHeight: 13, marginTop: 1 },
    searchInput: { color: text, fontSize: 11.5, fontWeight: "800", backgroundColor: subtle, borderRadius: 12, paddingHorizontal: 10, paddingVertical: 9, borderWidth: 1, borderColor: border },
    categoryRow: { gap: 7, paddingVertical: 2, paddingRight: 4 },
    categoryChip: { borderRadius: 999, paddingHorizontal: 10, paddingVertical: 6, backgroundColor: subtle, borderWidth: 1, borderColor: border },
    categoryChipActive: { backgroundColor: "rgba(239,68,68,0.14)", borderColor: "rgba(239,68,68,0.42)" },
    categoryChipText: { color: muted, fontSize: 9.5, fontWeight: "900" },
    categoryChipTextActive: { color: "#EF4444" },
    selectionTools: { flexDirection: "row", gap: 8 },
    selectionToolBtn: { alignItems: "center", backgroundColor: "#EF4444", borderRadius: 999, flexDirection: "row", gap: 5, paddingHorizontal: 11, paddingVertical: 7 },
    selectionToolText: { color: "#FFFFFF", fontSize: 9.5, fontWeight: "900" },
    selectionToolGhost: { alignItems: "center", backgroundColor: "rgba(239,68,68,0.08)", borderColor: "rgba(239,68,68,0.28)", borderRadius: 999, borderWidth: 1, flexDirection: "row", gap: 5, paddingHorizontal: 11, paddingVertical: 7 },
    selectionToolGhostText: { color: "#EF4444", fontSize: 9.5, fontWeight: "900" },
    productsRow: { gap: 8, paddingTop: 2, paddingRight: 4 },
    productsGrid: { flexDirection: "row", flexWrap: "wrap", gap: 8, paddingTop: 2 },
    prodCard: { width: 128, padding: 7, gap: 4, backgroundColor: subtle, borderRadius: 12, borderWidth: 1, borderColor: "transparent", position: "relative" },
    prodCardActive: { borderColor: "#EF4444", backgroundColor: "rgba(239,68,68,0.10)" },
    prodImg: { width: "100%", height: 72, borderRadius: 8, backgroundColor: "#1F1A2E" },
    prodName: { color: text, fontSize: 9.5, fontWeight: "900", lineHeight: 12 },
    prodMeta: { color: muted, fontSize: 8.5, fontWeight: "800" },
    variantMeta: { color: "#06B6D4", fontSize: 8.2, fontWeight: "900" },
    prodPrice: { color: "#A855F7", fontSize: 10.5, fontWeight: "900" },
    prodOldPrice: { color: muted, fontSize: 8.5, fontWeight: "800", textDecorationLine: "line-through" },
    prodStock: { color: muted, fontSize: 8.5, fontWeight: "700" },
    promoPill: { position: "absolute", left: 10, top: 10, borderRadius: 999, backgroundColor: "rgba(236,72,153,0.92)", paddingHorizontal: 6, paddingVertical: 2 },
    inactivePill: { position: "absolute", left: 10, top: 34, borderRadius: 999, backgroundColor: "rgba(100,116,139,0.92)", paddingHorizontal: 6, paddingVertical: 2 },
    promoPillText: { color: "#FFFFFF", fontSize: 7.5, fontWeight: "900" },
    prodCheck: { position: "absolute", top: 5, right: 5, width: 18, height: 18, borderRadius: 9, backgroundColor: "#EF4444", alignItems: "center", justifyContent: "center" },
    checkRow: { flexDirection: "row", alignItems: "center", gap: 8, paddingVertical: 7 },
    checkBox: { width: 18, height: 18, borderRadius: 5, borderWidth: 2, borderColor: muted, alignItems: "center", justifyContent: "center" },
    checkBoxOk: { backgroundColor: "#22C55E", borderColor: "#22C55E" },
    checkBoxWarn: { backgroundColor: "#F59E0B", borderColor: "#F59E0B" },
    checkLabel: { color: text, fontSize: 11, fontWeight: "800", flex: 1 },
    checkDetail: { color: muted, fontSize: 8.8, fontWeight: "700", marginTop: 1 },
    statusPill: { borderRadius: 999, paddingHorizontal: 7, paddingVertical: 3 },
    statusPillOk: { backgroundColor: "rgba(34,197,94,0.14)" },
    statusPillWarn: { backgroundColor: "rgba(245,158,11,0.16)" },
    statusPillError: { backgroundColor: "rgba(239,68,68,0.16)" },
    statusPillText: { color: text, fontSize: 7.5, fontWeight: "900" },
    toggleRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 6 },
    toggleIcon: { width: 32, height: 32, borderRadius: 10, backgroundColor: "rgba(239,68,68,0.14)", alignItems: "center", justifyContent: "center" },
    toggleLabel: { color: text, fontSize: 11.5, fontWeight: "900" },
    toggleSub: { color: muted, fontSize: 9.5, fontWeight: "700", marginTop: 1 },
    qualityBlock: { gap: 8, paddingTop: 4 },
    qualityTitle: { color: text, fontSize: 10.5, fontWeight: "900" },
    qualityRow: { flexDirection: "row", flexWrap: "wrap", gap: 7 },
    qualityChip: { borderRadius: 999, paddingHorizontal: 10, paddingVertical: 7, backgroundColor: subtle, borderWidth: 1, borderColor: border },
    qualityChipActive: { backgroundColor: "rgba(168,85,247,0.16)", borderColor: "rgba(168,85,247,0.45)" },
    qualityChipText: { color: muted, fontSize: 9.5, fontWeight: "900" },
    qualityChipTextActive: { color: "#A855F7" },
    cta: { borderRadius: 14, overflow: "hidden" },
    ctaGrad: { flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 8, paddingVertical: 14, position: "relative" },
    ctaPulse: { position: "absolute", left: 16, width: 8, height: 8, borderRadius: 4, backgroundColor: "#FACC15" },
    ctaText: { color: "#FFFFFF", fontSize: 13, fontWeight: "900" },
  });
}
