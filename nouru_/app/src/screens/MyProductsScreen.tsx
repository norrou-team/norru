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
  TextInput,
  View,
} from "react-native";

import { apiPostJson } from "../api/http";
import { endpoints } from "../api/endpoints";
import { useAuth } from "../auth/AuthContext";
import { resolvePublicMediaUrl } from "../config/api";
import { useTheme } from "../context/ThemeContext";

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
  onCreateNew?: () => void;
  onEditProduct?: (productId: number) => void;
  hideHeader?: boolean;
};

type ListResp = { success: boolean; products?: MyProduct[]; boutique?: string; error?: string };
type SimpleResp = { success: boolean; error?: string; updated?: number };

function formatMoney(value: number, currency: ProductCurrency) {
  return `${value.toFixed(2)} ${currency}`;
}

export default function MyProductsScreen({ boutiqueId, onCreateNew, onEditProduct, hideHeader = false }: Props) {
  const { sessionId } = useAuth();
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);

  const [products, setProducts] = useState<MyProduct[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [search, setSearch] = useState("");
  const [filter, setFilter] = useState<"all" | "active" | "inactive" | "promo" | "out">("all");
  const [busyId, setBusyId] = useState<number | null>(null);
  const [editing, setEditing] = useState<MyProduct | null>(null);

  const load = useCallback(async () => {
    setError(null);
    const res = await apiPostJson<ListResp>(
      endpoints.products.productsAdmin.path,
      { action: "list", seller_id: boutiqueId },
      { sessionId, timeoutMs: 8000 }
    );
    if (!res.ok) {
      setError(res.error);
      setProducts([]);
    } else if (!res.data?.success) {
      setError(res.data?.error || "Erreur de chargement");
      setProducts([]);
    } else {
      setProducts(res.data.products ?? []);
    }
    setLoading(false);
    setRefreshing(false);
  }, [boutiqueId, sessionId]);

  useEffect(() => {
    setLoading(true);
    load();
  }, [load]);

  const onRefresh = () => {
    setRefreshing(true);
    load();
  };

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    return products.filter((p) => {
      if (q && !(p.p_name?.toLowerCase().includes(q) || p.sku?.toLowerCase().includes(q))) return false;
      switch (filter) {
        case "active": return p.p_is_active === 1;
        case "inactive": return p.p_is_active === 0;
        case "promo": return p.pourcentage_promo > 0;
        case "out": return p.p_qty <= 0;
        default: return true;
      }
    });
  }, [products, search, filter]);

  const totals = useMemo(() => {
    const currencies = new Set<ProductCurrency>();
    const t = products.reduce(
      (acc, p) => {
        acc.count += 1;
        acc.stock += p.p_qty;
        acc.value += p.p_qty * p.p_current_price;
        currencies.add(p.product_currency || "CDF");
        if (p.p_is_active === 0) acc.inactive += 1;
        if (p.p_qty <= 0) acc.out += 1;
        if (p.pourcentage_promo > 0) acc.promo += 1;
        return acc;
      },
      { count: 0, stock: 0, value: 0, inactive: 0, out: 0, promo: 0 }
    );
    return { ...t, currency: currencies.size === 1 ? Array.from(currencies)[0] : "MIXED" as const };
  }, [products]);

  const callAction = async (
    action: "delete" | "toggle_active" | "toggle_featured",
    productId: number
  ) => {
    setBusyId(productId);
    const res = await apiPostJson<SimpleResp>(
      endpoints.products.productsAdmin.path,
      { action, seller_id: boutiqueId, product_id: productId },
      { sessionId, timeoutMs: 8000 }
    );
    setBusyId(null);
    if (!res.ok || !res.data?.success) {
      Alert.alert("Erreur", res.ok ? res.data?.error || "Echec de l'opération" : res.error);
      return;
    }
    if (action === "delete") {
      setProducts((prev) => prev.filter((p) => p.p_id !== productId));
    } else {
      setProducts((prev) =>
        prev.map((p) =>
          p.p_id === productId
            ? action === "toggle_active"
              ? { ...p, p_is_active: p.p_is_active === 1 ? 0 : 1 }
              : { ...p, p_is_featured: p.p_is_featured === 1 ? 0 : 1 }
            : p
        )
      );
    }
  };

  const handleDelete = (p: MyProduct) => {
    Alert.alert(
      "Supprimer le produit",
      `« ${p.p_name} » sera définitivement supprimé. Confirmer ?`,
      [
        { text: "Annuler", style: "cancel" },
        { text: "Supprimer", style: "destructive", onPress: () => callAction("delete", p.p_id) },
      ]
    );
  };

  const handleSaveEdit = async (updates: Partial<MyProduct>) => {
    if (!editing) return;
    const payload: Record<string, any> = {
      action: "update",
      seller_id: boutiqueId,
      product_id: editing.p_id,
      ...updates,
    };
    const res = await apiPostJson<SimpleResp>(
      endpoints.products.productsAdmin.path,
      payload,
      { sessionId, timeoutMs: 8000 }
    );
    if (!res.ok || !res.data?.success) {
      Alert.alert("Erreur", res.ok ? res.data?.error || "Echec de la mise à jour" : res.error);
      return;
    }
    setProducts((prev) => prev.map((p) => (p.p_id === editing.p_id ? { ...p, ...updates } as MyProduct : p)));
    setEditing(null);
  };

  return (
    <View style={styles.root}>
      {/* Header */}
      {!hideHeader ? (
        <View style={styles.headerRow}>
          <View style={{ flex: 1, minWidth: 0 }}>
            <Text style={styles.title} numberOfLines={1}>Gestion des produits</Text>
            <Text style={styles.subtitle} numberOfLines={1}>{totals.count} produits · {totals.stock} en stock</Text>
          </View>
          {onCreateNew ? (
            <Pressable accessibilityRole="button" onPress={onCreateNew} style={styles.addBtn}>
              <Ionicons name="add" size={14} color="#FFFFFF" />
              <Text style={styles.addBtnText}>Nouveau</Text>
            </Pressable>
          ) : null}
        </View>
      ) : null}

      {/* Search */}
      <View style={[styles.searchWrap, hideHeader && { marginTop: 4, marginBottom: 0 }]}>
        <Ionicons name="search" size={13} color={isDark ? "#94A3B8" : "#64748B"} />
        <TextInput
          value={search}
          onChangeText={setSearch}
          placeholder="Rechercher un produit, SKU…"
          placeholderTextColor={isDark ? "#64748B" : "#94A3B8"}
          style={styles.searchInput}
        />
        {search ? (
          <Pressable onPress={() => setSearch("")}><Ionicons name="close" size={13} color="#94A3B8" /></Pressable>
        ) : null}
      </View>

      {/* Filters (with live counts) */}
      <ScrollView horizontal showsHorizontalScrollIndicator={false} style={styles.horizStrip} contentContainerStyle={styles.filterRow}>
        {[
          { id: "all", label: "Tous", count: totals.count },
          { id: "active", label: "Actifs", count: totals.count - totals.inactive },
          { id: "inactive", label: "Inactifs", count: totals.inactive },
          { id: "promo", label: "Promo", count: totals.promo },
          { id: "out", label: "Rupture", count: totals.out },
        ].map((f) => {
          const isOn = filter === (f.id as any);
          return (
            <Pressable key={f.id} onPress={() => setFilter(f.id as any)} style={[styles.chip, isOn && styles.chipOn]}>
              <Text style={[styles.chipText, isOn && styles.chipTextOn]}>{f.label}</Text>
              <View style={[styles.chipCount, isOn && styles.chipCountOn]}>
                <Text style={[styles.chipCountText, isOn && styles.chipCountTextOn]}>{f.count}</Text>
              </View>
            </Pressable>
          );
        })}
      </ScrollView>

      {/* Compact stats strip (single line, scrollable) */}
      <ScrollView horizontal showsHorizontalScrollIndicator={false} style={styles.horizStrip} contentContainerStyle={styles.statsStrip}>
        <StatTile icon="cube-outline" label="Total" value={String(totals.count)} tint="#7C3AED" styles={styles} />
        <StatTile icon="cash-outline" label="Valeur stock" value={totals.currency === "MIXED" ? "Mixte" : formatMoney(totals.value, totals.currency)} tint="#F59E0B" styles={styles} />
        <StatTile icon="layers-outline" label="Stock" value={String(totals.stock)} tint="#0EA5E9" styles={styles} />
        <StatTile icon="pricetag-outline" label="Promo" value={String(totals.promo)} tint="#EC4899" styles={styles} />
        <StatTile icon="alert-circle-outline" label="Rupture" value={String(totals.out)} tint="#EF4444" styles={styles} />
      </ScrollView>

      {/* List */}
      <ScrollView
        style={{ flex: 1 }}
        contentContainerStyle={{ paddingHorizontal: 12, paddingTop: 2, paddingBottom: 40 }}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor="#A855F7" />}
      >
        {loading ? (
          <View style={styles.center}>
            <ActivityIndicator color="#A855F7" />
          </View>
        ) : error ? (
          <View style={styles.center}>
            <Ionicons name="cloud-offline-outline" size={28} color="#EF4444" />
            <Text style={styles.errorText}>{error}</Text>
            <Pressable style={styles.retryBtn} onPress={() => { setLoading(true); load(); }}>
              <Text style={styles.retryText}>Réessayer</Text>
            </Pressable>
          </View>
        ) : filtered.length === 0 ? (
          <View style={styles.center}>
            <Ionicons name="cube-outline" size={28} color="#94A3B8" />
            <Text style={styles.emptyText}>
              {products.length === 0 ? "Aucun produit publié pour l'instant." : "Aucun produit ne correspond aux filtres."}
            </Text>
          </View>
        ) : (
          filtered.map((p) => (
            <ProductCard
              key={p.p_id}
              product={p}
              busy={busyId === p.p_id}
              onEdit={() => {
                if (onEditProduct) onEditProduct(p.p_id);
                else setEditing(p);
              }}
              onDelete={() => handleDelete(p)}
              onToggleActive={() => callAction("toggle_active", p.p_id)}
              onToggleFeatured={() => callAction("toggle_featured", p.p_id)}
              styles={styles}
            />
          ))
        )}
      </ScrollView>

      {/* Edit modal */}
      <Modal visible={!!editing} animationType="slide" transparent onRequestClose={() => setEditing(null)}>
        {editing ? <EditModal product={editing} onCancel={() => setEditing(null)} onSave={handleSaveEdit} styles={styles} /> : null}
      </Modal>
    </View>
  );
}

function StatTile({
  icon, label, value, tint, styles,
}: { icon: keyof typeof Ionicons.glyphMap; label: string; value: string; tint: string; styles: ReturnType<typeof makeStyles> }) {
  return (
    <View style={[styles.statTile, { borderColor: `${tint}55` }]}>
      <View style={[styles.statTileIcon, { backgroundColor: `${tint}22` }]}>
        <Ionicons name={icon} size={11} color={tint} />
      </View>
      <View style={{ minWidth: 0 }}>
        <Text style={styles.statTileLabel} numberOfLines={1}>{label}</Text>
        <Text style={[styles.statTileValue, { color: tint }]} numberOfLines={1}>{value}</Text>
      </View>
    </View>
  );
}

function ProductCard({
  product, busy, onEdit, onDelete, onToggleActive, onToggleFeatured, styles,
}: {
  product: MyProduct;
  busy: boolean;
  onEdit: () => void;
  onDelete: () => void;
  onToggleActive: () => void;
  onToggleFeatured: () => void;
  styles: ReturnType<typeof makeStyles>;
}) {
  const photo = resolvePublicMediaUrl(product.p_featured_photo);
  const lowStock = product.p_qty > 0 && product.p_qty <= 5;
  const outOfStock = product.p_qty <= 0;

  return (
    <View style={[styles.card, product.p_is_active === 0 && styles.cardInactive]}>
      <View style={styles.cardHead}>
        <View style={styles.thumb}>
          {photo ? (
            <Image source={{ uri: photo }} style={styles.thumbImg} />
          ) : (
            <Ionicons name="image-outline" size={22} color="#94A3B8" />
          )}
          {product.pourcentage_promo > 0 ? (
            <View style={styles.promoBadge}>
              <Text style={styles.promoBadgeText}>-{Math.round(product.pourcentage_promo)}%</Text>
            </View>
          ) : null}
        </View>
        <View style={{ flex: 1, gap: 2 }}>
          <Text numberOfLines={2} style={styles.pName}>{product.p_name}</Text>
          <Text style={styles.pSku}>SKU · {product.sku || "—"}</Text>
          <View style={styles.priceRow}>
            <Text style={styles.priceCur}>{formatMoney(product.p_current_price, product.product_currency || "CDF")}</Text>
            {product.p_old_price > 0 && product.p_old_price > product.p_current_price ? (
              <Text style={styles.priceOld}>{formatMoney(product.p_old_price, product.product_currency || "CDF")}</Text>
            ) : null}
          </View>
          <View style={styles.metaRow}>
            <View style={[styles.dotChip, outOfStock ? styles.dotChipDanger : lowStock ? styles.dotChipWarn : styles.dotChipOk]}>
              <Text style={styles.dotChipText}>
                {outOfStock ? "Rupture" : lowStock ? `Stock bas · ${product.p_qty}` : `Stock · ${product.p_qty}`}
              </Text>
            </View>
            <View style={styles.viewChip}>
              <Ionicons name="eye-outline" size={10} color="#94A3B8" />
              <Text style={styles.viewChipText}>{product.p_total_view}</Text>
            </View>
          </View>
        </View>
      </View>

      {(product.tcat_name || product.mcat_name || product.ecat_name) ? (
        <Text style={styles.catLine} numberOfLines={1}>
          {[product.tcat_name, product.mcat_name, product.ecat_name].filter(Boolean).join(" › ")}
        </Text>
      ) : null}

      <View style={styles.tagRow}>
        {product.p_is_featured === 1 ? <Tag color="#F59E0B" icon="star" label="Vedette" styles={styles} /> : null}
        {product.p_is_new === 1 ? <Tag color="#22C55E" icon="sparkles" label="Nouveau" styles={styles} /> : null}
        {product.offre_speciale === 1 ? <Tag color="#EC4899" icon="flame" label="Offre spéciale" styles={styles} /> : null}
        {product.p_is_active === 0 ? <Tag color="#94A3B8" icon="pause" label="Inactif" styles={styles} /> : null}
      </View>

      <View style={styles.actions}>
        <Pressable disabled={busy} onPress={onEdit} style={[styles.actBtn, styles.actBtnPrimary]}>
          <Ionicons name="create-outline" size={13} color="#FFFFFF" />
          <Text style={styles.actBtnTextPrimary}>Modifier</Text>
        </Pressable>
        <Pressable disabled={busy} onPress={onToggleActive} style={styles.actBtn}>
          <Ionicons name={product.p_is_active === 1 ? "eye-off-outline" : "eye-outline"} size={13} color="#A855F7" />
          <Text style={styles.actBtnText}>{product.p_is_active === 1 ? "Désactiver" : "Activer"}</Text>
        </Pressable>
        <Pressable disabled={busy} onPress={onToggleFeatured} style={styles.actBtn}>
          <Ionicons name={product.p_is_featured === 1 ? "star" : "star-outline"} size={13} color="#F59E0B" />
          <Text style={styles.actBtnText}>{product.p_is_featured === 1 ? "Retirer vedette" : "Mettre en vedette"}</Text>
        </Pressable>
        <Pressable disabled={busy} onPress={onDelete} style={[styles.actBtn, styles.actBtnDanger]}>
          <Ionicons name="trash-outline" size={13} color="#EF4444" />
          <Text style={styles.actBtnTextDanger}>Supprimer</Text>
        </Pressable>
      </View>
      {busy ? (
        <View style={styles.cardOverlay}>
          <ActivityIndicator color="#A855F7" />
        </View>
      ) : null}
    </View>
  );
}

function Tag({ color, icon, label, styles }: { color: string; icon: keyof typeof Ionicons.glyphMap; label: string; styles: ReturnType<typeof makeStyles> }) {
  return (
    <View style={[styles.tag, { backgroundColor: `${color}1F`, borderColor: `${color}55` }]}>
      <Ionicons name={icon} size={10} color={color} />
      <Text style={[styles.tagText, { color }]}>{label}</Text>
    </View>
  );
}

function EditModal({
  product, onCancel, onSave, styles,
}: {
  product: MyProduct;
  onCancel: () => void;
  onSave: (u: Partial<MyProduct>) => void | Promise<void>;
  styles: ReturnType<typeof makeStyles>;
}) {
  const [name, setName] = useState(product.p_name);
  const [sku, setSku] = useState(product.sku || "");
  const [oldPrice, setOldPrice] = useState(String(product.p_old_price || ""));
  const [curPrice, setCurPrice] = useState(String(product.p_current_price || ""));
  const [currency, setCurrency] = useState<ProductCurrency>(product.product_currency || "CDF");
  const [qty, setQty] = useState(String(product.p_qty));
  const [shortDesc, setShortDesc] = useState(product.p_short_description || "");
  const [desc, setDesc] = useState(product.p_description || "");
  const [active, setActive] = useState(product.p_is_active === 1);
  const [featured, setFeatured] = useState(product.p_is_featured === 1);
  const [special, setSpecial] = useState(product.offre_speciale === 1);
  const [saving, setSaving] = useState(false);

  const submit = async () => {
    if (!name.trim()) {
      Alert.alert("Champ requis", "Le nom du produit est obligatoire.");
      return;
    }
    setSaving(true);
    await onSave({
      p_name: name.trim(),
      sku: sku.trim(),
      p_old_price: parseFloat(oldPrice.replace(",", ".")) || 0,
      p_current_price: parseFloat(curPrice.replace(",", ".")) || 0,
      product_currency: currency,
      p_qty: parseInt(qty, 10) || 0,
      p_short_description: shortDesc,
      p_description: desc,
      p_is_active: active ? 1 : 0,
      p_is_featured: featured ? 1 : 0,
      offre_speciale: special ? 1 : 0,
    });
    setSaving(false);
  };

  return (
    <View style={styles.modalBackdrop}>
      <View style={styles.modalSheet}>
        <View style={styles.modalHeader}>
          <Text style={styles.modalTitle}>Modifier le produit</Text>
          <Pressable onPress={onCancel} style={styles.iconBtn}><Ionicons name="close" size={16} color="#A855F7" /></Pressable>
        </View>
        <ScrollView contentContainerStyle={{ padding: 14, gap: 10 }}>
          <Field label="Nom" value={name} onChangeText={setName} styles={styles} />
          <Field label="SKU" value={sku} onChangeText={setSku} styles={styles} />
          <View style={{ flexDirection: "row", gap: 8 }}>
            <View style={{ flex: 1 }}>
              <Field label={`Prix actuel (${currency})`} value={curPrice} onChangeText={setCurPrice} keyboardType="decimal-pad" styles={styles} />
            </View>
            <View style={{ flex: 1 }}>
              <Field label={`Prix barré (${currency})`} value={oldPrice} onChangeText={setOldPrice} keyboardType="decimal-pad" styles={styles} />
            </View>
          </View>
          <View>
            <Text style={styles.fieldLabel}>Devise</Text>
            <View style={styles.currencyRow}>
              {(["CDF", "USD", "EUR"] as ProductCurrency[]).map((option) => (
                <Pressable
                  key={option}
                  accessibilityRole="button"
                  onPress={() => setCurrency(option)}
                  style={[styles.currencyChip, currency === option && styles.currencyChipActive]}
                >
                  <Text style={[styles.currencyChipText, currency === option && styles.currencyChipTextActive]}>{option}</Text>
                </Pressable>
              ))}
            </View>
          </View>
          <Field label="Quantité en stock" value={qty} onChangeText={setQty} keyboardType="number-pad" styles={styles} />
          <Field label="Description courte" value={shortDesc} onChangeText={setShortDesc} multiline styles={styles} />
          <Field label="Description complète" value={desc} onChangeText={setDesc} multiline styles={styles} />

          <ToggleRow label="Produit actif" value={active} onChange={setActive} styles={styles} />
          <ToggleRow label="Mis en vedette" value={featured} onChange={setFeatured} styles={styles} />
          <ToggleRow label="Offre spéciale" value={special} onChange={setSpecial} styles={styles} />
        </ScrollView>
        <View style={styles.modalFooter}>
          <Pressable onPress={onCancel} style={[styles.modalBtn, styles.modalBtnGhost]}>
            <Text style={styles.modalBtnGhostText}>Annuler</Text>
          </Pressable>
          <Pressable onPress={submit} disabled={saving} style={[styles.modalBtn, styles.modalBtnPrimary]}>
            {saving ? <ActivityIndicator color="#FFFFFF" /> : <Text style={styles.modalBtnPrimaryText}>Enregistrer</Text>}
          </Pressable>
        </View>
      </View>
    </View>
  );
}

function Field({
  label, value, onChangeText, keyboardType, multiline, styles,
}: {
  label: string;
  value: string;
  onChangeText: (s: string) => void;
  keyboardType?: "default" | "decimal-pad" | "number-pad";
  multiline?: boolean;
  styles: ReturnType<typeof makeStyles>;
}) {
  return (
    <View>
      <Text style={styles.fieldLabel}>{label}</Text>
      <TextInput
        value={value}
        onChangeText={onChangeText}
        keyboardType={keyboardType}
        multiline={multiline}
        style={[styles.input, multiline && { minHeight: 70, textAlignVertical: "top" }]}
      />
    </View>
  );
}

function ToggleRow({
  label, value, onChange, styles,
}: { label: string; value: boolean; onChange: (v: boolean) => void; styles: ReturnType<typeof makeStyles> }) {
  return (
    <View style={styles.toggleRow}>
      <Text style={styles.fieldLabel}>{label}</Text>
      <Switch value={value} onValueChange={onChange} thumbColor={value ? "#A855F7" : undefined} trackColor={{ true: "#A855F744", false: "#94A3B844" }} />
    </View>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0B0F19" : "#F8FAFC";
  const card = isDark ? "#111827" : "#FFFFFF";
  const text = isDark ? "#F8FAFC" : "#0F172A";
  const muted = isDark ? "#94A3B8" : "#64748B";
  const border = isDark ? "rgba(148,163,184,0.16)" : "rgba(15,23,42,0.08)";

  return StyleSheet.create({
    root: { flex: 1, backgroundColor: bg },
    headerRow: { flexDirection: "row", alignItems: "center", paddingHorizontal: 12, paddingTop: 10, paddingBottom: 4, gap: 8 },
    title: { color: text, fontSize: 14, fontWeight: "900" },
    subtitle: { color: muted, fontSize: 10, marginTop: 1, fontWeight: "600" },
    addBtn: { flexDirection: "row", alignItems: "center", gap: 3, backgroundColor: "#7C3AED", paddingHorizontal: 10, paddingVertical: 6, borderRadius: 999 },
    addBtnText: { color: "#FFFFFF", fontWeight: "800", fontSize: 11 },

    statsStrip: { paddingHorizontal: 10, paddingVertical: 0, gap: 6, alignItems: "center" },
    horizStrip: { flexGrow: 0, flexShrink: 0 },
    statTile: {
      flexDirection: "row",
      alignItems: "center",
      gap: 6,
      paddingHorizontal: 8,
      paddingVertical: 4,
      borderRadius: 10,
      backgroundColor: card,
      borderWidth: 1,
    },
    statTileIcon: { width: 18, height: 18, borderRadius: 9, alignItems: "center", justifyContent: "center" },
    statTileLabel: { color: muted, fontSize: 8.5, fontWeight: "800", letterSpacing: 0.2 },
    statTileValue: { fontSize: 12, fontWeight: "900" },

    searchWrap: { marginHorizontal: 12, marginTop: 4, flexDirection: "row", alignItems: "center", gap: 6, backgroundColor: card, borderWidth: 1, borderColor: border, borderRadius: 10, paddingHorizontal: 9, paddingVertical: 5 },
    searchInput: { flex: 1, color: text, fontSize: 12, padding: 0 },

    filterRow: { paddingHorizontal: 12, gap: 5, paddingVertical: 2, alignItems: "center" },
    chip: { flexDirection: "row", alignItems: "center", gap: 5, paddingHorizontal: 8, paddingVertical: 4, borderRadius: 999, backgroundColor: card, borderWidth: 1, borderColor: border },
    chipOn: { backgroundColor: "#7C3AED", borderColor: "#7C3AED" },
    chipText: { color: muted, fontSize: 10.5, fontWeight: "800" },
    chipTextOn: { color: "#FFFFFF" },
    chipCount: { minWidth: 16, paddingHorizontal: 4, paddingVertical: 1, borderRadius: 999, backgroundColor: isDark ? "#0B0F19" : "#F1F5F9", alignItems: "center", justifyContent: "center" },
    chipCountOn: { backgroundColor: "rgba(255,255,255,0.22)" },
    chipCountText: { color: muted, fontSize: 9, fontWeight: "900" },
    chipCountTextOn: { color: "#FFFFFF" },

    center: { alignItems: "center", justifyContent: "center", padding: 30, gap: 10 },
    errorText: { color: "#EF4444", fontSize: 12, textAlign: "center" },
    emptyText: { color: muted, fontSize: 12, textAlign: "center" },
    retryBtn: { paddingHorizontal: 14, paddingVertical: 8, borderRadius: 999, backgroundColor: "#7C3AED" },
    retryText: { color: "#FFFFFF", fontWeight: "800", fontSize: 12 },

    card: { backgroundColor: card, borderWidth: 1, borderColor: border, borderRadius: 14, padding: 12, marginBottom: 10, gap: 8, position: "relative" },
    cardInactive: { opacity: 0.7 },
    cardHead: { flexDirection: "row", gap: 12 },
    thumb: { width: 76, height: 76, borderRadius: 12, backgroundColor: isDark ? "#1F2937" : "#F1F5F9", alignItems: "center", justifyContent: "center", overflow: "hidden", position: "relative" },
    thumbImg: { width: "100%", height: "100%" },
    promoBadge: { position: "absolute", top: 4, left: 4, backgroundColor: "#EC4899", paddingHorizontal: 6, paddingVertical: 2, borderRadius: 999 },
    promoBadgeText: { color: "#FFFFFF", fontSize: 9, fontWeight: "900" },
    pName: { color: text, fontSize: 13, fontWeight: "800" },
    pSku: { color: muted, fontSize: 10, fontWeight: "700" },
    priceRow: { flexDirection: "row", alignItems: "center", gap: 8, marginTop: 2 },
    priceCur: { color: "#7C3AED", fontSize: 14, fontWeight: "900" },
    priceOld: { color: muted, fontSize: 11, textDecorationLine: "line-through" },
    metaRow: { flexDirection: "row", alignItems: "center", gap: 6, marginTop: 4, flexWrap: "wrap" },
    dotChip: { paddingHorizontal: 8, paddingVertical: 3, borderRadius: 999 },
    dotChipOk: { backgroundColor: "#22C55E22" },
    dotChipWarn: { backgroundColor: "#F59E0B22" },
    dotChipDanger: { backgroundColor: "#EF444422" },
    dotChipText: { color: text, fontSize: 10, fontWeight: "800" },
    viewChip: { flexDirection: "row", alignItems: "center", gap: 3, paddingHorizontal: 6, paddingVertical: 3, borderRadius: 999, backgroundColor: isDark ? "#1F2937" : "#F1F5F9" },
    viewChipText: { color: muted, fontSize: 10, fontWeight: "700" },

    catLine: { color: muted, fontSize: 10, fontWeight: "600" },
    tagRow: { flexDirection: "row", flexWrap: "wrap", gap: 6 },
    tag: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 7, paddingVertical: 3, borderRadius: 999, borderWidth: 1 },
    tagText: { fontSize: 9.5, fontWeight: "800" },

    actions: { flexDirection: "row", flexWrap: "wrap", gap: 6, paddingTop: 6, borderTopWidth: 1, borderTopColor: border },
    actBtn: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 10, paddingVertical: 7, borderRadius: 10, backgroundColor: isDark ? "#1F2937" : "#F1F5F9" },
    actBtnText: { color: text, fontSize: 11, fontWeight: "800" },
    actBtnPrimary: { backgroundColor: "#7C3AED" },
    actBtnTextPrimary: { color: "#FFFFFF", fontSize: 11, fontWeight: "800" },
    actBtnDanger: { backgroundColor: "#EF444422" },
    actBtnTextDanger: { color: "#EF4444", fontSize: 11, fontWeight: "800" },

    cardOverlay: { ...StyleSheet.absoluteFillObject, backgroundColor: "rgba(0,0,0,0.25)", alignItems: "center", justifyContent: "center", borderRadius: 14 },

    modalBackdrop: { flex: 1, backgroundColor: "rgba(4,6,10,0.55)", justifyContent: "flex-end" },
    modalSheet: { backgroundColor: card, borderTopLeftRadius: 22, borderTopRightRadius: 22, maxHeight: "92%" },
    modalHeader: { flexDirection: "row", alignItems: "center", padding: 14, borderBottomWidth: 1, borderBottomColor: border },
    modalTitle: { flex: 1, color: text, fontSize: 14, fontWeight: "900" },
    iconBtn: { width: 30, height: 30, borderRadius: 10, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(168,85,247,0.12)" },
    modalFooter: { flexDirection: "row", gap: 8, padding: 12, borderTopWidth: 1, borderTopColor: border },
    modalBtn: { flex: 1, paddingVertical: 12, borderRadius: 12, alignItems: "center", justifyContent: "center" },
    modalBtnGhost: { backgroundColor: isDark ? "#1F2937" : "#F1F5F9" },
    modalBtnGhostText: { color: text, fontWeight: "800", fontSize: 12 },
    modalBtnPrimary: { backgroundColor: "#7C3AED" },
    modalBtnPrimaryText: { color: "#FFFFFF", fontWeight: "800", fontSize: 12 },

    fieldLabel: { color: muted, fontSize: 10, fontWeight: "800", marginBottom: 4, textTransform: "uppercase", letterSpacing: 0.4 },
    input: { backgroundColor: isDark ? "#0B0F19" : "#F8FAFC", borderWidth: 1, borderColor: border, borderRadius: 10, paddingHorizontal: 12, paddingVertical: 10, color: text, fontSize: 13 },
    currencyRow: { flexDirection: "row", gap: 6 },
    currencyChip: { paddingHorizontal: 12, paddingVertical: 7, borderRadius: 9, backgroundColor: isDark ? "#1F2937" : "#F1F5F9", borderWidth: 1, borderColor: border },
    currencyChipActive: { backgroundColor: "#7C3AED", borderColor: "#7C3AED" },
    currencyChipText: { color: muted, fontSize: 11, fontWeight: "900" },
    currencyChipTextActive: { color: "#FFFFFF" },
    toggleRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", paddingVertical: 4 },
  });
}
