import React, { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import AsyncStorage from "@react-native-async-storage/async-storage";
import {
  ActivityIndicator,
  Alert,
  FlatList,
  Image,
  Modal,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Switch,
  Text,
  TextInput,
  View,
} from "react-native";

import { ProductThumb } from "../components/common/ProductThumb";
import { apiPostJson } from "../api/http";
import { endpoints } from "../api/endpoints";
import { useAuth } from "../auth/AuthContext";
import { resolvePublicMediaUrl } from "../config/api";
import { useTheme } from "../context/ThemeContext";
import { useCatalogSync } from "../context/CatalogSyncContext";
import { vendorPalette, type VendorPalette } from "./dashboard/vendorUi";

type ProductCurrency = "CDF" | "USD" | "EUR";

export type MyProduct = {
  p_id: number;
  p_name: string;
  sku: string;
  p_old_price: number;
  p_current_price: number;
  product_currency: ProductCurrency;
  p_qty: number;
  p_featured_photo: string;
  p_video?: string | null;
  p_description?: string;
  p_short_description?: string;
  p_feature?: string;
  p_return_policy?: string;
  p_is_featured: number;
  p_is_active: number;
  p_is_new: number;
  p_total_view: number;
  offre_speciale: number;
  pourcentage_promo: number;
  date_publication: string;
  ecat_name?: string;
  mcat_name?: string;
  tcat_name?: string;
};

type Props = {
  boutiqueId: number;
  /** Ouverture depuis une notification : le produit est retrouvé ; « edit » ouvre sa modification rapide (prix, stock). */
  focus?: { productId: number; edit?: boolean; nonce: number } | null;
  onCreateNew?: () => void;
  onEditProduct?: (productId: number) => void;
  hideHeader?: boolean;
  /** Change après une publication / modification pour recharger la liste. */
  reloadKey?: number;
};

type ListResp = { success: boolean; products?: MyProduct[]; boutique?: string; error?: string };
type SimpleResp = { success: boolean; error?: string; updated?: number };
type FilterKey = "all" | "active" | "inactive" | "promo" | "out";

function money(value: number, currency: ProductCurrency) {
  const n = Number(value) || 0;
  const text = currency === "CDF" ? Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, " ") : n.toFixed(2).replace(/\.00$/, "");
  return `${text} ${currency}`;
}

const cacheKey = (boutiqueId: number) => `nouru.vendor.products.${boutiqueId}`;

export default function MyProductsScreen({ boutiqueId, onCreateNew, onEditProduct, hideHeader = false, reloadKey = 0, focus = null }: Props) {
  const { sessionId } = useAuth();
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const p = useMemo(() => vendorPalette(isDark), [isDark]);
  const styles = useMemo(() => makeStyles(p), [p]);

  const { syncNow } = useCatalogSync();
  const [products, setProducts] = useState<MyProduct[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [search, setSearch] = useState("");
  const [filter, setFilter] = useState<FilterKey>("all");
  const [busyId, setBusyId] = useState<number | null>(null);
  const [editing, setEditing] = useState<MyProduct | null>(null);
  const hadCache = useRef(false);

  // Affichage instantané : la dernière liste connue s'affiche tout de suite, puis se met à jour.
  useEffect(() => {
    let alive = true;
    hadCache.current = false;
    AsyncStorage.getItem(cacheKey(boutiqueId))
      .then((raw) => {
        if (!alive || !raw) return;
        try {
          const cached = JSON.parse(raw) as MyProduct[];
          if (Array.isArray(cached) && cached.length) {
            hadCache.current = true;
            setProducts(cached);
            setLoading(false);
          }
        } catch { /* cache illisible */ }
      })
      .catch(() => undefined);
    return () => { alive = false; };
  }, [boutiqueId]);

  const load = useCallback(async () => {
    setError(null);
    const res = await apiPostJson<ListResp>(endpoints.products.productsAdmin.path, { action: "list", seller_id: boutiqueId }, { sessionId, timeoutMs: 9000 });
    if (!res.ok) {
      if (!hadCache.current) setProducts([]);
      setError(res.error);
    } else if (!res.data?.success) {
      if (!hadCache.current) setProducts([]);
      setError(res.data?.error || "Erreur de chargement");
    } else {
      const list = res.data.products ?? [];
      setProducts(list);
      hadCache.current = true;
      void AsyncStorage.setItem(cacheKey(boutiqueId), JSON.stringify(list)).catch(() => undefined);
    }
    setLoading(false);
    setRefreshing(false);
  }, [boutiqueId, sessionId]);

  useEffect(() => { void load(); }, [load, reloadKey]);

  const focusDone = useRef<number | null>(null);
  useEffect(() => {
    if (!focus || focusDone.current === focus.nonce) return;
    const target = products.find((p) => Number(p.p_id) === Number(focus.productId));
    if (!target) return;
    focusDone.current = focus.nonce;
    setFilter("all");
    setSearch(String(target.p_name || ""));
    if (focus.edit) setEditing(target);
  }, [focus, products]);

  const persist = useCallback((list: MyProduct[]) => {
    void AsyncStorage.setItem(cacheKey(boutiqueId), JSON.stringify(list)).catch(() => undefined);
  }, [boutiqueId]);

  const counts = useMemo(() => ({
    all: products.length,
    active: products.filter((x) => x.p_is_active === 1).length,
    inactive: products.filter((x) => x.p_is_active === 0).length,
    promo: products.filter((x) => x.pourcentage_promo > 0).length,
    out: products.filter((x) => x.p_qty <= 0).length,
  }), [products]);

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    return products.filter((x) => {
      if (q && !(x.p_name?.toLowerCase().includes(q) || x.sku?.toLowerCase().includes(q))) return false;
      switch (filter) {
        case "active": return x.p_is_active === 1;
        case "inactive": return x.p_is_active === 0;
        case "promo": return x.pourcentage_promo > 0;
        case "out": return x.p_qty <= 0;
        default: return true;
      }
    });
  }, [products, search, filter]);

  const callAction = useCallback(async (action: "delete" | "toggle_active" | "toggle_featured", productId: number) => {
    // Mise à jour immédiate de l'écran, annulée si le serveur refuse.
    const before = products;
    const optimistic = action === "delete"
      ? before.filter((x) => x.p_id !== productId)
      : before.map((x) => (x.p_id === productId
        ? action === "toggle_active" ? { ...x, p_is_active: x.p_is_active === 1 ? 0 : 1 } : { ...x, p_is_featured: x.p_is_featured === 1 ? 0 : 1 }
        : x));
    setProducts(optimistic);
    setBusyId(productId);
    const res = await apiPostJson<SimpleResp>(endpoints.products.productsAdmin.path, { action, seller_id: boutiqueId, product_id: productId }, { sessionId, timeoutMs: 8000 });
    setBusyId(null);
    if (!res.ok || !res.data?.success) {
      setProducts(before);
      Alert.alert("Action impossible", res.ok ? res.data?.error || "Réessayez dans un instant." : res.error);
      return;
    }
    persist(optimistic);
    if (action !== "toggle_featured") void syncNow();
  }, [boutiqueId, persist, products, sessionId, syncNow]);

  const confirmDelete = useCallback((x: MyProduct) => {
    Alert.alert("Supprimer ce produit ?", `« ${x.p_name} » sera définitivement supprimé.`, [
      { text: "Annuler", style: "cancel" },
      { text: "Supprimer", style: "destructive", onPress: () => void callAction("delete", x.p_id) },
    ]);
  }, [callAction]);

  const openMenu = useCallback((x: MyProduct) => {
    Alert.alert(x.p_name, undefined, [
      { text: x.p_is_featured === 1 ? "Retirer des produits vedettes" : "Mettre en vedette", onPress: () => void callAction("toggle_featured", x.p_id) },
      { text: "Supprimer", style: "destructive", onPress: () => confirmDelete(x) },
      { text: "Annuler", style: "cancel" },
    ]);
  }, [callAction, confirmDelete]);

  const handleSaveEdit = async (updates: Partial<MyProduct>) => {
    if (!editing) return;
    const res = await apiPostJson<SimpleResp>(endpoints.products.productsAdmin.path, { action: "update", seller_id: boutiqueId, product_id: editing.p_id, ...updates }, { sessionId, timeoutMs: 9000 });
    if (!res.ok || !res.data?.success) {
      Alert.alert("Enregistrement impossible", res.ok ? res.data?.error || "Réessayez." : res.error);
      return;
    }
    const next = products.map((x) => (x.p_id === editing.p_id ? ({ ...x, ...updates } as MyProduct) : x));
    setProducts(next);
    persist(next);
    setEditing(null);
  };

  const FILTERS: Array<{ key: FilterKey; label: string; count: number }> = [
    { key: "all", label: "Tous", count: counts.all },
    { key: "active", label: "En ligne", count: counts.active },
    { key: "out", label: "Rupture", count: counts.out },
    { key: "promo", label: "Promo", count: counts.promo },
    { key: "inactive", label: "Masqués", count: counts.inactive },
  ];

  const renderItem = useCallback(({ item }: { item: MyProduct }) => (
    <ProductRow
      product={item}
      busy={busyId === item.p_id}
      p={p}
      styles={styles}
      onEdit={() => (onEditProduct ? onEditProduct(item.p_id) : setEditing(item))}
      onToggle={() => void callAction("toggle_active", item.p_id)}
      onMenu={() => openMenu(item)}
    />
  ), [busyId, callAction, onEditProduct, openMenu, p, styles]);

  return (
    <View style={styles.root}>
      <View style={styles.top}>
        {!hideHeader ? <Text style={styles.title}>Mes produits</Text> : null}
        <View style={styles.searchRow}>
          <View style={styles.search}>
            <Ionicons name="search-outline" size={16} color={p.muted} />
            <TextInput value={search} onChangeText={setSearch} placeholder="Rechercher un produit" placeholderTextColor={p.muted} style={styles.searchInput} returnKeyType="search" />
            {search ? <Pressable accessibilityRole="button" accessibilityLabel="Effacer" onPress={() => setSearch("")} hitSlop={8}><Ionicons name="close-circle" size={16} color={p.muted} /></Pressable> : null}
          </View>
          {onCreateNew ? (
            <Pressable accessibilityRole="button" accessibilityLabel="Nouveau produit" onPress={onCreateNew} style={styles.addBtn}>
              <Ionicons name="add" size={22} color="#FFFFFF" />
            </Pressable>
          ) : null}
        </View>
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.chips} style={{ flexGrow: 0 }}>
          {FILTERS.map((f) => {
            const on = filter === f.key;
            return (
              <Pressable key={f.key} accessibilityRole="button" accessibilityState={{ selected: on }} onPress={() => setFilter(f.key)} style={[styles.chip, on && styles.chipOn]}>
                <Text style={[styles.chipText, on && styles.chipTextOn]}>{f.label}</Text>
                <Text style={[styles.chipCount, on && styles.chipTextOn]}>{f.count}</Text>
              </Pressable>
            );
          })}
        </ScrollView>
      </View>

      <FlatList
        data={filtered}
        keyExtractor={(x) => String(x.p_id)}
        renderItem={renderItem}
        contentContainerStyle={styles.list}
        showsVerticalScrollIndicator={false}
        initialNumToRender={8}
        maxToRenderPerBatch={8}
        windowSize={7}
        keyboardShouldPersistTaps="handled"
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); void load(); }} tintColor={p.accent} />}
        ListEmptyComponent={
          loading ? (
            <View style={styles.center}><ActivityIndicator color={p.accent} /></View>
          ) : error && products.length === 0 ? (
            <View style={styles.center}>
              <Text style={styles.errorText}>{error}</Text>
              <Pressable accessibilityRole="button" style={styles.retry} onPress={() => { setLoading(true); void load(); }}><Text style={styles.retryText}>Réessayer</Text></Pressable>
            </View>
          ) : (
            <View style={styles.center}>
              <Ionicons name="cube-outline" size={34} color={p.muted} />
              <Text style={styles.emptyTitle}>{products.length === 0 ? "Aucun produit pour le moment" : "Aucun résultat"}</Text>
              <Text style={styles.emptyText}>{products.length === 0 ? "Ajoutez votre premier produit avec le bouton +." : "Essayez un autre mot ou un autre filtre."}</Text>
            </View>
          )
        }
      />

      <Modal visible={!!editing} animationType="slide" transparent onRequestClose={() => setEditing(null)}>
        {editing ? <EditModal product={editing} onCancel={() => setEditing(null)} onSave={handleSaveEdit} p={p} styles={styles} /> : null}
      </Modal>
    </View>
  );
}

const ProductRow = React.memo(function ProductRow({
  product, busy, p, styles, onEdit, onToggle, onMenu,
}: {
  product: MyProduct; busy: boolean; p: VendorPalette; styles: ReturnType<typeof makeStyles>;
  onEdit: () => void; onToggle: () => void; onMenu: () => void;
}) {
  const photo = resolvePublicMediaUrl(product.p_featured_photo);
  const out = product.p_qty <= 0;
  const low = product.p_qty > 0 && product.p_qty <= 5;
  const hasOld = product.p_old_price > product.p_current_price && product.p_old_price > 0;
  const online = product.p_is_active === 1;
  return (
    <View style={[styles.card, !online && styles.cardOff]}>
      <Pressable accessibilityRole="button" accessibilityLabel={`Modifier ${product.p_name}`} onPress={onEdit} style={styles.cardMain}>
        <View style={styles.thumb}>
          {photo ? <ProductThumb uri={photo} style={StyleSheet.absoluteFillObject} /> : <Ionicons name="image-outline" size={20} color={p.muted} />}
          {product.pourcentage_promo > 0 ? <View style={styles.promo}><Text style={styles.promoText}>-{Math.round(product.pourcentage_promo)}%</Text></View> : null}
        </View>
        <View style={{ flex: 1, minWidth: 0, gap: 2 }}>
          <View style={styles.nameRow}>
            <Text numberOfLines={1} style={styles.name}>{product.p_name}</Text>
            {product.p_is_featured === 1 ? <Ionicons name="star" size={12} color={p.accent} /> : null}
          </View>
          <View style={styles.priceRow}>
            <Text style={styles.price}>{money(product.p_current_price, product.product_currency || "CDF")}</Text>
            {hasOld ? <Text style={styles.old}>{money(product.p_old_price, product.product_currency || "CDF")}</Text> : null}
          </View>
          <View style={styles.metaRow}>
            <View style={[styles.dot, { backgroundColor: online ? "#15803D" : p.muted }]} />
            <Text style={styles.metaText}>{online ? "En ligne" : "Masqué"}</Text>
            <Text style={[styles.metaText, out && { color: p.danger }, low && { color: p.accent }]}>{`· ${out ? "Rupture" : low ? `Plus que ${product.p_qty}` : `${product.p_qty} en stock`}`}</Text>
          </View>
        </View>
      </Pressable>
      <View style={styles.side}>
        <Switch value={online} onValueChange={onToggle} disabled={busy} trackColor={{ false: p.isDark ? "#3A3A3A" : "#D6D3CC", true: p.accent }} thumbColor="#FFFFFF" style={{ transform: [{ scale: 0.82 }] }} />
        <View style={{ flexDirection: "row", gap: 4 }}>
          <Pressable accessibilityRole="button" accessibilityLabel="Modifier" onPress={onEdit} disabled={busy} style={styles.iconBtn} hitSlop={4}>
            <Ionicons name="create-outline" size={16} color={p.text} />
          </Pressable>
          <Pressable accessibilityRole="button" accessibilityLabel="Plus d'actions" onPress={onMenu} disabled={busy} style={styles.iconBtn} hitSlop={4}>
            <Ionicons name="ellipsis-horizontal" size={16} color={p.text} />
          </Pressable>
        </View>
      </View>
      {busy ? <View style={styles.busy}><ActivityIndicator color={p.accent} /></View> : null}
    </View>
  );
});

function EditModal({
  product, onCancel, onSave, p, styles,
}: {
  product: MyProduct; onCancel: () => void; onSave: (u: Partial<MyProduct>) => void | Promise<void>; p: VendorPalette; styles: ReturnType<typeof makeStyles>;
}) {
  const [name, setName] = useState(product.p_name);
  const [oldPrice, setOldPrice] = useState(String(product.p_old_price || ""));
  const [curPrice, setCurPrice] = useState(String(product.p_current_price || ""));
  const [currency, setCurrency] = useState<ProductCurrency>(product.product_currency || "CDF");
  const [qty, setQty] = useState(String(product.p_qty));
  const [shortDesc, setShortDesc] = useState(product.p_short_description || "");
  const [desc, setDesc] = useState(product.p_description || "");
  const [active, setActive] = useState(product.p_is_active === 1);
  const [featured, setFeatured] = useState(product.p_is_featured === 1);
  const [saving, setSaving] = useState(false);

  const submit = async () => {
    if (!name.trim()) { Alert.alert("Nom requis", "Donnez un nom à votre produit."); return; }
    setSaving(true);
    await onSave({
      p_name: name.trim(),
      p_old_price: parseFloat(oldPrice.replace(",", ".")) || 0,
      p_current_price: parseFloat(curPrice.replace(",", ".")) || 0,
      product_currency: currency,
      p_qty: parseInt(qty, 10) || 0,
      p_short_description: shortDesc,
      p_description: desc,
      p_is_active: active ? 1 : 0,
      p_is_featured: featured ? 1 : 0,
    });
    setSaving(false);
  };

  const input = (label: string, value: string, set: (v: string) => void, extra?: object) => (
    <View>
      <Text style={styles.fieldLabel}>{label}</Text>
      <TextInput value={value} onChangeText={set} placeholderTextColor={p.muted} style={[styles.input, (extra as any)?.multiline && { minHeight: 72, textAlignVertical: "top", paddingTop: 10 }]} {...extra} />
    </View>
  );

  return (
    <View style={styles.modalBackdrop}>
      <View style={styles.modalSheet}>
        <View style={styles.modalHeader}>
          <Text style={styles.modalTitle}>Modifier le produit</Text>
          <Pressable accessibilityRole="button" accessibilityLabel="Fermer" onPress={onCancel} style={styles.modalClose} hitSlop={8}><Ionicons name="close" size={18} color={p.text} /></Pressable>
        </View>
        <ScrollView contentContainerStyle={{ padding: 14, gap: 10 }} keyboardShouldPersistTaps="handled">
          {input("Nom du produit", name, setName)}
          <View style={{ flexDirection: "row", gap: 10 }}>
            <View style={{ flex: 1 }}>{input(`Prix (${currency})`, curPrice, setCurPrice, { keyboardType: "decimal-pad" })}</View>
            <View style={{ flex: 1 }}>{input("Ancien prix", oldPrice, setOldPrice, { keyboardType: "decimal-pad" })}</View>
          </View>
          <View>
            <Text style={styles.fieldLabel}>Devise</Text>
            <View style={{ flexDirection: "row", gap: 8 }}>
              {(["CDF", "USD"] as ProductCurrency[]).map((option) => (
                <Pressable key={option} accessibilityRole="button" onPress={() => setCurrency(option)} style={[styles.chip, currency === option && styles.chipOn]}>
                  <Text style={[styles.chipText, currency === option && styles.chipTextOn]}>{option}</Text>
                </Pressable>
              ))}
            </View>
          </View>
          {input("Quantité en stock", qty, setQty, { keyboardType: "number-pad" })}
          {input("Description courte", shortDesc, setShortDesc, { multiline: true })}
          {input("Description complète", desc, setDesc, { multiline: true })}
          <View style={styles.toggleRow}>
            <Text style={styles.toggleText}>Visible dans la boutique</Text>
            <Switch value={active} onValueChange={setActive} trackColor={{ false: p.isDark ? "#3A3A3A" : "#D6D3CC", true: p.accent }} thumbColor="#FFFFFF" />
          </View>
          <View style={styles.toggleRow}>
            <Text style={styles.toggleText}>Produit vedette</Text>
            <Switch value={featured} onValueChange={setFeatured} trackColor={{ false: p.isDark ? "#3A3A3A" : "#D6D3CC", true: p.accent }} thumbColor="#FFFFFF" />
          </View>
        </ScrollView>
        <View style={styles.modalFooter}>
          <Pressable accessibilityRole="button" onPress={onCancel} style={[styles.modalBtn, styles.modalGhost]}><Text style={styles.modalGhostText}>Annuler</Text></Pressable>
          <Pressable accessibilityRole="button" onPress={submit} disabled={saving} style={[styles.modalBtn, styles.modalPrimary]}>
            {saving ? <ActivityIndicator color="#FFFFFF" /> : <Text style={styles.modalPrimaryText}>Enregistrer</Text>}
          </Pressable>
        </View>
      </View>
    </View>
  );
}

function makeStyles(p: VendorPalette) {
  return StyleSheet.create({
    root: { flex: 1, backgroundColor: p.bg },
    top: { paddingHorizontal: 14, paddingTop: 8, gap: 8 },
    title: { color: p.text, fontSize: 18, fontWeight: "900" },
    searchRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    search: { flex: 1, height: 38, flexDirection: "row", alignItems: "center", gap: 8, paddingHorizontal: 12, borderRadius: 19, backgroundColor: p.card, borderWidth: 1, borderColor: p.border },
    searchInput: { flex: 1, color: p.text, fontSize: 13.5, padding: 0 },
    addBtn: { width: 38, height: 38, borderRadius: 19, backgroundColor: p.accent, alignItems: "center", justifyContent: "center" },
    chips: { gap: 6, paddingRight: 8 },
    chip: { height: 30, flexDirection: "row", alignItems: "center", gap: 5, paddingHorizontal: 11, borderRadius: 15, backgroundColor: p.card, borderWidth: 1, borderColor: p.border },
    chipOn: { backgroundColor: p.ink, borderColor: p.ink },
    chipText: { color: p.text, fontSize: 12.5, fontWeight: "800" },
    chipTextOn: { color: p.onInk },
    chipCount: { color: p.muted, fontSize: 11.5, fontWeight: "800" },
    list: { padding: 14, paddingTop: 10, paddingBottom: 120, gap: 8 },
    card: { flexDirection: "row", alignItems: "center", backgroundColor: p.card, borderRadius: 14, borderWidth: 1, borderColor: p.border, overflow: "hidden", paddingRight: 6 },
    cardOff: { opacity: 0.65 },
    cardMain: { flex: 1, flexDirection: "row", alignItems: "center", gap: 10, padding: 8 },
    thumb: { width: 60, height: 60, borderRadius: 10, overflow: "hidden", alignItems: "center", justifyContent: "center", backgroundColor: p.raised },
    promo: { position: "absolute", left: 0, bottom: 0, backgroundColor: p.accent, borderTopRightRadius: 6, paddingHorizontal: 4, paddingVertical: 1 },
    promoText: { color: "#FFFFFF", fontSize: 9.5, fontWeight: "900" },
    nameRow: { flexDirection: "row", alignItems: "center", gap: 4 },
    name: { flex: 1, color: p.text, fontSize: 13.5, fontWeight: "800" },
    priceRow: { flexDirection: "row", alignItems: "baseline", gap: 6 },
    price: { color: p.text, fontSize: 14, fontWeight: "900" },
    old: { color: p.muted, fontSize: 11.5, textDecorationLine: "line-through" },
    metaRow: { flexDirection: "row", alignItems: "center", gap: 4 },
    dot: { width: 6, height: 6, borderRadius: 3 },
    metaText: { color: p.muted, fontSize: 11.5, fontWeight: "700" },
    stock: { color: p.muted, fontSize: 11.5, fontWeight: "700" },
    side: { alignItems: "center", gap: 2 },
    iconBtn: { width: 30, height: 30, borderRadius: 15, alignItems: "center", justifyContent: "center", backgroundColor: p.raised },
    busy: { ...StyleSheet.absoluteFillObject, backgroundColor: p.isDark ? "rgba(0,0,0,0.4)" : "rgba(255,255,255,0.5)", alignItems: "center", justifyContent: "center" },
    center: { alignItems: "center", justifyContent: "center", paddingVertical: 50, paddingHorizontal: 30, gap: 8 },
    emptyTitle: { color: p.text, fontSize: 15, fontWeight: "900", textAlign: "center" },
    emptyText: { color: p.muted, fontSize: 12.5, textAlign: "center", lineHeight: 18 },
    errorText: { color: p.danger, fontSize: 13, textAlign: "center" },
    retry: { height: 38, paddingHorizontal: 18, borderRadius: 19, backgroundColor: p.accent, alignItems: "center", justifyContent: "center" },
    retryText: { color: "#FFFFFF", fontSize: 13, fontWeight: "800" },
    modalBackdrop: { flex: 1, backgroundColor: "rgba(0,0,0,0.55)", justifyContent: "flex-end" },
    modalSheet: { backgroundColor: p.bg, borderTopLeftRadius: 20, borderTopRightRadius: 20, maxHeight: "90%" },
    modalHeader: { flexDirection: "row", alignItems: "center", paddingHorizontal: 14, paddingVertical: 10, borderBottomWidth: StyleSheet.hairlineWidth, borderBottomColor: p.border },
    modalTitle: { flex: 1, color: p.text, fontSize: 15.5, fontWeight: "900" },
    modalClose: { width: 32, height: 32, borderRadius: 16, alignItems: "center", justifyContent: "center", backgroundColor: p.card },
    modalFooter: { flexDirection: "row", gap: 8, padding: 12, borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: p.border },
    modalBtn: { flex: 1, height: 42, borderRadius: 21, alignItems: "center", justifyContent: "center" },
    modalGhost: { backgroundColor: p.card },
    modalGhostText: { color: p.text, fontSize: 13.5, fontWeight: "800" },
    modalPrimary: { backgroundColor: p.accent },
    modalPrimaryText: { color: "#FFFFFF", fontSize: 13.5, fontWeight: "900" },
    fieldLabel: { color: p.text, fontSize: 12, fontWeight: "800", marginBottom: 4 },
    input: { minHeight: 40, borderRadius: 10, backgroundColor: p.card, borderWidth: 1, borderColor: p.border, paddingHorizontal: 11, color: p.text, fontSize: 13.5 },
    toggleRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", minHeight: 40 },
    toggleText: { color: p.text, fontSize: 13.5, fontWeight: "700" },
  });
}
