import React, { useEffect, useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";
import { ActivityIndicator, Alert, Modal, Pressable, RefreshControl, ScrollView, StyleSheet, Switch, Text, TextInput, View } from "react-native";

import { useAuth } from "../../auth/AuthContext";
import { useTheme } from "../../context/ThemeContext";
import {
  deleteVendorCoupon,
  fetchVendorCouponForm,
  fetchVendorLoyalty,
  saveVendorCoupon,
  saveVendorLoyalty,
  setVendorCouponStatus,
  type VendorCoupon,
  type VendorCouponProduct,
  type VendorLoyaltyProgram,
} from "../../api/vendorAdmin";
import { useVendorAdminSection } from "../../hooks/useVendorAdminSection";

type Tab = "coupons" | "loyalty";

type CouponDraft = {
  type: "code" | "automatic";
  code: string;
  discount_type: "percentage" | "fixed";
  discount_value: string;
  max_discount: string;
  min_order_amount: string;
  usage_limit: string;
  per_user_limit: string;
  target_group: string;
  apply_on: "all" | "products";
  product_ids: number[];
  start_date: string;
  end_date: string;
  description: string;
  is_automatic: boolean;
  coupon_category: "public" | "live" | "influencer" | "personalized";
  affiliate_cust_id: string;
  live_id: string;
  target_customer_id: string;
  target_segment: string;
  affiliate_commission_rate: string;
  live_quantity_limit: string;
};

const EMPTY_COUPON_DRAFT: CouponDraft = {
  type: "code",
  code: "",
  discount_type: "percentage",
  discount_value: "10",
  max_discount: "",
  min_order_amount: "0",
  usage_limit: "",
  per_user_limit: "1",
  target_group: "all",
  apply_on: "all",
  product_ids: [],
  start_date: formatDateInput(new Date()),
  end_date: "",
  description: "",
  is_automatic: false,
  coupon_category: "public",
  affiliate_cust_id: "",
  live_id: "",
  target_customer_id: "",
  target_segment: "",
  affiliate_commission_rate: "",
  live_quantity_limit: "",
};

export default function PromotionsScreen() {
  const { mode } = useTheme();
  const { sessionId } = useAuth();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);
  const [tab, setTab] = useState<Tab>("coupons");
  const [filter, setFilter] = useState<"all" | "active" | "scheduled" | "inactive" | "expired">("all");
  const { data, loading, refreshing, error, fromCache, boutiqueId, refresh } = useVendorAdminSection("promotions", 10000);
  const promotions = data?.promotions;
  const [couponEditor, setCouponEditor] = useState<VendorCoupon | null>(null);
  const [couponDraft, setCouponDraft] = useState<CouponDraft>(EMPTY_COUPON_DRAFT);
  const [couponProducts, setCouponProducts] = useState<VendorCouponProduct[]>([]);
  const [loadingCouponForm, setLoadingCouponForm] = useState(false);
  const [loyaltyEditorOpen, setLoyaltyEditorOpen] = useState(false);
  const [loyaltyProgram, setLoyaltyProgram] = useState<VendorLoyaltyProgram | null>(null);
  const [loyaltyDraft, setLoyaltyDraft] = useState({
    points_per_currency: "10",
    welcome_bonus: "0",
    birthday_bonus: "0",
    min_order_for_points: "0",
    max_points_per_order: "",
    is_active: true,
  });
  const [saving, setSaving] = useState(false);
  const [formError, setFormError] = useState<string | null>(null);

  const coupons = useMemo(() => {
    const items = promotions?.coupons ?? [];
    return items.filter((c) => filter === "all" || c.status === filter);
  }, [filter, promotions?.coupons]);

  useEffect(() => {
    setLoyaltyProgram(promotions?.loyalty ?? null);
  }, [promotions?.loyalty]);

  useEffect(() => {
    if (!sessionId) return;
    let cancelled = false;
    setLoadingCouponForm(true);
    fetchVendorCouponForm({ sessionId, boutiqueId }).then((res) => {
      if (!cancelled && res.ok && res.data?.success) setCouponProducts(res.data.products ?? []);
    }).finally(() => {
      if (!cancelled) setLoadingCouponForm(false);
    });
    return () => {
      cancelled = true;
    };
  }, [boutiqueId, sessionId]);

  useEffect(() => {
    if (!sessionId) return;
    let cancelled = false;
    fetchVendorLoyalty({ sessionId, boutiqueId }).then((res) => {
      if (!cancelled && res.ok && res.data?.success) setLoyaltyProgram(res.data.program ?? null);
    });
    return () => {
      cancelled = true;
    };
  }, [boutiqueId, sessionId]);

  const openCouponEditor = (coupon?: VendorCoupon) => {
    setFormError(null);
    setCouponEditor(coupon ?? ({ id: 0 } as VendorCoupon));
    setCouponDraft({
      type: normalizeCouponType(coupon),
      code: coupon?.code ?? "",
      discount_type: normalizeDiscountType(coupon?.discount_type),
      discount_value: String(coupon?.discount_value ?? 10),
      max_discount: coupon?.max_discount ? String(coupon.max_discount) : "",
      min_order_amount: String(coupon?.min_order_amount ?? 0),
      usage_limit: coupon?.usage_limit ? String(coupon.usage_limit) : "",
      per_user_limit: String(coupon?.per_user_limit ?? 1),
      target_group: coupon?.target_group ?? "all",
      apply_on: coupon?.apply_on === "products" ? "products" : "all",
      product_ids: coupon?.product_ids ?? [],
      start_date: dateInputFromApi(coupon?.start_date, true),
      end_date: dateInputFromApi(coupon?.end_date, false),
      description: coupon?.description ?? "",
      is_automatic: coupon?.automatic ?? false,
      coupon_category: (coupon?.coupon_category === "live" || coupon?.coupon_category === "influencer" || coupon?.coupon_category === "personalized") ? coupon.coupon_category : "public",
      affiliate_cust_id: coupon?.affiliate_cust_id ? String(coupon.affiliate_cust_id) : "",
      live_id: coupon?.live_id ? String(coupon.live_id) : "",
      target_customer_id: coupon?.target_customer_id ? String(coupon.target_customer_id) : "",
      target_segment: coupon?.target_segment ?? "",
      affiliate_commission_rate: coupon?.affiliate_commission_rate ? String(coupon.affiliate_commission_rate) : "",
      live_quantity_limit: coupon?.live_quantity_limit ? String(coupon.live_quantity_limit) : "",
    });
  };

  const openLoyaltyEditor = () => {
    setFormError(null);
    const loyalty = loyaltyProgram;
    setLoyaltyDraft({
      points_per_currency: String(loyalty?.points_per_currency ?? 10),
      welcome_bonus: String(loyalty?.welcome_bonus ?? 0),
      birthday_bonus: String(loyalty?.birthday_bonus ?? 0),
      min_order_for_points: String(loyalty?.min_order_for_points ?? 0),
      max_points_per_order: loyalty?.max_points_per_order ? String(loyalty.max_points_per_order) : "",
      is_active: loyalty?.active ?? true,
    });
    setLoyaltyEditorOpen(true);
  };

  const submitCoupon = async () => {
    if (!sessionId) return;
    setSaving(true);
    setFormError(null);
    try {
      const res = await saveVendorCoupon(
        {
          coupon_id: couponEditor?.id || undefined,
          type: couponDraft.type,
          code: couponDraft.code.trim(),
          discount_type: couponDraft.discount_type,
          discount_value: Number(couponDraft.discount_value || 0),
          max_discount: couponDraft.max_discount.trim() ? Number(couponDraft.max_discount) : null,
          min_order_amount: Number(couponDraft.min_order_amount || 0),
          usage_limit: couponDraft.usage_limit.trim() ? Number(couponDraft.usage_limit) : null,
          per_user_limit: Number(couponDraft.per_user_limit || 1),
          target_group: couponDraft.target_group.trim() || "all",
          apply_on: couponDraft.apply_on,
          product_ids: couponDraft.apply_on === "products" ? couponDraft.product_ids : [],
          start_date: couponDraft.start_date.trim(),
          end_date: couponDraft.end_date.trim(),
          description: couponDraft.description.trim(),
          is_automatic: couponDraft.is_automatic,
          is_global: true,
          status: 1,
          coupon_category: couponDraft.coupon_category,
          affiliate_cust_id: couponDraft.affiliate_cust_id ? Number(couponDraft.affiliate_cust_id) : null,
          live_id: couponDraft.live_id ? Number(couponDraft.live_id) : null,
          target_customer_id: couponDraft.target_customer_id ? Number(couponDraft.target_customer_id) : null,
          target_segment: couponDraft.target_segment.trim(),
          affiliate_commission_rate: couponDraft.affiliate_commission_rate ? Number(couponDraft.affiliate_commission_rate) : null,
          live_quantity_limit: couponDraft.live_quantity_limit ? Number(couponDraft.live_quantity_limit) : null,
        },
        { sessionId, boutiqueId }
      );
      if (!res.ok) {
        setFormError(res.error);
        return;
      }
      if (!res.data?.success) {
        setFormError(res.data?.error ?? "Impossible d'enregistrer le coupon.");
        return;
      }
      setCouponEditor(null);
      await refresh();
    } finally {
      setSaving(false);
    }
  };

  const submitLoyalty = async () => {
    if (!sessionId) return;
    setSaving(true);
    setFormError(null);
    try {
      const res = await saveVendorLoyalty(
        {
          points_per_currency: Number(loyaltyDraft.points_per_currency || 10),
          welcome_bonus: Number(loyaltyDraft.welcome_bonus || 0),
          birthday_bonus: Number(loyaltyDraft.birthday_bonus || 0),
          min_order_for_points: Number(loyaltyDraft.min_order_for_points || 0),
          max_points_per_order: loyaltyDraft.max_points_per_order.trim() ? Number(loyaltyDraft.max_points_per_order) : null,
          is_active: loyaltyDraft.is_active,
        },
        { sessionId, boutiqueId }
      );
      if (!res.ok) {
        setFormError(res.error);
        return;
      }
      if (!res.data?.success) {
        setFormError(res.data?.error ?? "Impossible d'enregistrer la fidelite.");
        return;
      }
      setLoyaltyProgram(res.data.program ?? null);
      setLoyaltyEditorOpen(false);
      await refresh();
    } finally {
      setSaving(false);
    }
  };

  const toggleCouponStatus = async (coupon: VendorCoupon) => {
    if (!sessionId) return;
    setFormError(null);
    const isEnabled = coupon.enabled ?? (coupon.status === "active" || coupon.status === "scheduled");
    const nextActive = !isEnabled;
    const res = await setVendorCouponStatus(coupon.id, nextActive, { sessionId, boutiqueId });
    if (!res.ok || !res.data?.success) {
      setFormError(res.ok ? (res.data?.error ?? "Statut non modifie.") : res.error);
      return;
    }
    await refresh();
  };

  const removeCoupon = async (coupon: VendorCoupon) => {
    if (!sessionId) return;
    setFormError(null);
    const runDelete = async () => {
      const res = await deleteVendorCoupon(coupon.id, { sessionId, boutiqueId });
      if (!res.ok || !res.data?.success) {
        setFormError(res.ok ? (res.data?.error ?? "Suppression impossible.") : res.error);
        return;
      }
      await refresh();
    };
    if (typeof Alert?.alert === "function") {
      Alert.alert("Supprimer le coupon", `Supprimer ${coupon.code || "ce coupon"} ?`, [
        { text: "Annuler", style: "cancel" },
        { text: "Supprimer", style: "destructive", onPress: runDelete },
      ]);
    } else {
      await runDelete();
    }
  };

  return (
    <View style={styles.wrap}>
      <View style={styles.tabBar}>
        <Pressable accessibilityRole="button" onPress={() => setTab("coupons")} style={[styles.tab, tab === "coupons" && styles.tabActive]}>
          <Ionicons name="pricetags" size={13} color={tab === "coupons" ? "#FFFFFF" : styles._muted} />
          <Text style={[styles.tabText, tab === "coupons" && { color: "#FFFFFF" }]}>Coupons</Text>
        </Pressable>
        <Pressable accessibilityRole="button" onPress={() => setTab("loyalty")} style={[styles.tab, tab === "loyalty" && styles.tabActive]}>
          <Ionicons name="diamond" size={13} color={tab === "loyalty" ? "#FFFFFF" : styles._muted} />
          <Text style={[styles.tabText, tab === "loyalty" && { color: "#FFFFFF" }]}>Fidelite</Text>
        </Pressable>
      </View>

      <ScrollView
        style={{ flex: 1 }}
        contentContainerStyle={styles.scroll}
        showsVerticalScrollIndicator={false}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={refresh} tintColor="#A855F7" />}
      >
        <Header styles={styles} stats={promotions?.stats} loading={loading} fromCache={fromCache} error={error} tab={tab} />
        {loading && !promotions ? <Skeleton styles={styles} /> : null}

        {tab === "coupons" ? (
          <>
            <View style={styles.filterRow}>
              {(["all", "active", "scheduled", "inactive", "expired"] as const).map((k) => (
                <Pressable key={k} accessibilityRole="button" onPress={() => setFilter(k)} style={[styles.filterChip, filter === k && styles.filterChipActive]}>
                  <Text style={[styles.filterText, filter === k && { color: "#FFFFFF" }]}>{k === "all" ? "Tous" : k === "active" ? "Actifs" : k === "scheduled" ? "Planifies" : k === "inactive" ? "Inactifs" : "Expires"}</Text>
                </Pressable>
              ))}
              <View style={{ flex: 1 }} />
              <Pressable accessibilityRole="button" style={styles.newBtn} onPress={() => openCouponEditor()}>
                <Ionicons name="add" size={13} color="#FFFFFF" />
                <Text style={styles.newBtnText}>Nouveau</Text>
              </Pressable>
            </View>
            {formError ? <Text style={styles.errorText}>{formError}</Text> : null}

            {promotions ? coupons.map((coupon) => {
              const usageLimit = coupon.usage_limit && coupon.usage_limit > 0 ? coupon.usage_limit : Math.max(coupon.used, 1);
              const usage = (coupon.used / usageLimit) * 100;
              const couponEnabled = coupon.enabled ?? (coupon.status === "active" || coupon.status === "scheduled");
              const tint = coupon.status === "active" ? "#22C55E" : coupon.status === "scheduled" ? "#F59E0B" : coupon.status === "inactive" || !couponEnabled ? "#94A3B8" : "#6B7280";
              return (
                <View key={`${coupon.id}-${coupon.code}`} style={styles.couponCard}>
                  <LinearGradient colors={coupon.status === "active" ? ["#7C3AED", "#EC4899"] : coupon.status === "scheduled" ? ["#F59E0B", "#DC2626"] : coupon.status === "inactive" || !couponEnabled ? ["#64748B", "#334155"] : ["#374151", "#1F2937"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.couponLeft}>
                    <Text style={styles.couponBig}>{couponLabel(coupon.discount_type, coupon.discount_value)}</Text>
                    <Text style={styles.couponTypeSub}>{coupon.discount_type === "free_shipping" ? "Livraison" : "Reduction"}</Text>
                  </LinearGradient>
                  <View style={styles.couponBody}>
                    <View style={styles.row}>
                      <Text style={styles.couponCode} numberOfLines={1}>{coupon.code || "AUTO"}</Text>
                      <View style={[styles.statusBadge, { backgroundColor: `${tint}1F`, borderColor: `${tint}55` }]}>
                        <Text style={[styles.statusBadgeText, { color: tint }]}>{statusLabel(coupon.status)}</Text>
                      </View>
                    </View>
                    <Text style={styles.couponMeta} numberOfLines={1}>{coupon.coupon_category || "public"} · {coupon.target_group || "all"} · Min {coupon.min_order_amount} · Exp. {formatDate(coupon.end_date)}</Text>
                    <View style={styles.progressTrack}><View style={[styles.progressFill, { width: `${Math.min(usage, 100)}%` }]} /></View>
                    <View style={styles.row}>
                      <Text style={styles.usageText}>{coupon.used}/{usageLimit} utilises</Text>
                      <View style={{ flex: 1 }} />
                      {coupon.automatic ? <Ionicons name="flash" size={12} color="#FACC15" /> : null}
                      <Pressable accessibilityRole="button" style={styles.iconAction}><Ionicons name="stats-chart" size={11} color="#A855F7" /></Pressable>
                    </View>
                    <View style={styles.couponActions}>
                      <Pressable accessibilityRole="button" style={styles.couponActionBtn} onPress={() => openCouponEditor(coupon)}>
                        <Ionicons name="create-outline" size={12} color="#A855F7" />
                        <Text style={styles.couponActionText}>Modifier</Text>
                      </Pressable>
                      <Pressable accessibilityRole="button" style={styles.couponActionBtn} onPress={() => toggleCouponStatus(coupon)}>
                        <Ionicons name={couponEnabled ? "pause-circle-outline" : "play-circle-outline"} size={12} color={couponEnabled ? "#F59E0B" : "#22C55E"} />
                        <Text style={styles.couponActionText}>{couponEnabled ? "Desactiver" : "Activer"}</Text>
                      </Pressable>
                      <Pressable accessibilityRole="button" style={[styles.couponActionBtn, styles.dangerAction]} onPress={() => removeCoupon(coupon)}>
                        <Ionicons name="trash-outline" size={12} color="#EF4444" />
                        <Text style={[styles.couponActionText, { color: "#EF4444" }]}>Supprimer</Text>
                      </Pressable>
                    </View>
                  </View>
                </View>
              );
            }) : null}

            {!promotions && !loading ? <Empty styles={styles} label={error ? `Coupons non charges: ${error}` : "Coupons non charges pour cette boutique."} /> : null}
            {promotions && coupons.length === 0 ? <Empty styles={styles} label="Aucun coupon pour ce filtre." /> : null}
          </>
        ) : null}

        {tab === "loyalty" ? (
          <>
            <View style={styles.card}>
              <View style={styles.row}>
                <Text style={[styles.cardTitle, { flex: 1 }]}>Programme de fidelite</Text>
                <Pressable accessibilityRole="button" style={styles.smallBtn} onPress={openLoyaltyEditor}>
                  <Ionicons name="settings-outline" size={12} color="#A855F7" />
                  <Text style={styles.smallBtnText}>Configurer</Text>
                </Pressable>
              </View>
              <Text style={styles.subText}>Boutique: {data?.boutique?.name ?? "Boutique"}</Text>
              {loyaltyProgram ? (
                <>
                  <ToggleRow icon="cash" tint="#22C55E" label="Programme actif" sub={`${loyaltyProgram.points_per_currency} pts par unite - min ${loyaltyProgram.min_order_for_points}`} value={loyaltyProgram.active} />
                  <ToggleRow icon="gift" tint="#EC4899" label="Bonus bienvenue" sub={`${loyaltyProgram.welcome_bonus} points au premier achat`} value={loyaltyProgram.welcome_bonus > 0} />
                  <ToggleRow icon="balloon" tint="#06B6D4" label="Bonus anniversaire" sub={`${loyaltyProgram.birthday_bonus} points le jour anniversaire`} value={loyaltyProgram.birthday_bonus > 0} />
                </>
              ) : (
                <Text style={styles.subText}>Aucun programme configure dans tbl_loyalty_programs.</Text>
              )}
            </View>

            <Text style={styles.sectionLabel}>TOP CLIENTS FIDELES</Text>
            {(promotions?.top_members ?? []).map((member, index) => (
              <View key={`${member.customer_id}-${index}`} style={styles.memberRow}>
                <Text style={styles.memberRank}>#{index + 1}</Text>
                <View style={{ flex: 1 }}>
                  <Text style={styles.memberName}>{member.name}</Text>
                  <Text style={styles.subText}>Client #{member.customer_id}</Text>
                </View>
                <Text style={styles.memberPts}>{member.points.toLocaleString("fr-FR")} pts</Text>
              </View>
            ))}
            {(promotions?.top_members ?? []).length === 0 ? <Empty styles={styles} label="Aucun historique fidelite disponible." /> : null}
          </>
        ) : null}
      </ScrollView>

      <Modal visible={!!couponEditor} animationType="slide" onRequestClose={() => setCouponEditor(null)}>
        <View style={styles.modalRoot}>
          <View style={styles.modalTop}>
            <Pressable accessibilityRole="button" style={styles.iconBtn} onPress={() => setCouponEditor(null)}>
              <Ionicons name="close" size={18} color={styles._text} />
            </Pressable>
            <Text style={styles.modalTitle}>{couponEditor?.id ? "Modifier coupon" : "Nouveau coupon"}</Text>
            <View style={{ width: 36 }} />
          </View>
          <ScrollView contentContainerStyle={styles.modalBody}>
            <View style={styles.formHeaderCard}>
              <Text style={styles.formHeaderTitle}>Nouveau coupon</Text>
              <Text style={styles.subText}>Boutique: {data?.boutique?.name ?? "Boutique"}</Text>
            </View>

            <Text style={styles.sectionLabel}>TYPE DE COUPON</Text>
            <Text style={styles.helpText}>Choisissez si le client doit entrer un code ou si le coupon s'applique automatiquement.</Text>
            <View style={styles.segmentRow}>
              {(["code", "automatic"] as const).map((type) => (
                <Pressable
                  key={type}
                  accessibilityRole="button"
                  style={[styles.segmentBtn, couponDraft.type === type && styles.segmentBtnActive]}
                  onPress={() => setCouponDraft((p) => ({ ...p, type, is_automatic: type === "automatic" ? true : p.is_automatic }))}
                >
                  <Text style={[styles.segmentText, couponDraft.type === type && { color: "#FFFFFF" }]}>{type === "code" ? "Code" : "Automatique"}</Text>
                </Pressable>
              ))}
            </View>

            <Text style={styles.sectionLabel}>PROGRAMME DU COUPON</Text>
            <ChoiceRow
              styles={styles}
              value={couponDraft.coupon_category}
              options={[
                ["public", "Public"],
                ["live", "Live"],
                ["influencer", "Influenceur"],
                ["personalized", "Personnalise"],
              ]}
              onChange={(coupon_category) => setCouponDraft((p) => ({ ...p, coupon_category: coupon_category as CouponDraft["coupon_category"] }))}
            />
            {couponDraft.coupon_category === "live" ? (
              <View style={styles.twoCol}>
                <Field label="ID du live" numeric value={couponDraft.live_id} onChangeText={(live_id) => setCouponDraft((p) => ({ ...p, live_id }))} styles={styles} />
                <Field label="Quantite live" numeric value={couponDraft.live_quantity_limit} onChangeText={(live_quantity_limit) => setCouponDraft((p) => ({ ...p, live_quantity_limit }))} styles={styles} />
              </View>
            ) : null}
            {couponDraft.coupon_category === "influencer" ? (
              <View style={styles.twoCol}>
                <Field label="ID client influenceur" numeric value={couponDraft.affiliate_cust_id} onChangeText={(affiliate_cust_id) => setCouponDraft((p) => ({ ...p, affiliate_cust_id }))} styles={styles} />
                <Field label="Commission influenceur (%)" numeric value={couponDraft.affiliate_commission_rate} onChangeText={(affiliate_commission_rate) => setCouponDraft((p) => ({ ...p, affiliate_commission_rate }))} styles={styles} />
              </View>
            ) : null}
            {couponDraft.coupon_category === "personalized" ? (
              <View style={styles.twoCol}>
                <Field label="ID client cible" numeric value={couponDraft.target_customer_id} onChangeText={(target_customer_id) => setCouponDraft((p) => ({ ...p, target_customer_id }))} styles={styles} />
                <Field label="Segment cible" value={couponDraft.target_segment} onChangeText={(target_segment) => setCouponDraft((p) => ({ ...p, target_segment }))} styles={styles} />
              </View>
            ) : null}

            {couponDraft.type === "code" ? (
              <Field
                label="Code du coupon (ex: BOUTIQUE10)"
                hint="Max 64 caracteres"
                value={couponDraft.code}
                onChangeText={(code) => setCouponDraft((p) => ({ ...p, code: code.slice(0, 64).toUpperCase() }))}
                styles={styles}
              />
            ) : null}

            <Text style={styles.sectionLabel}>TYPE DE REDUCTION</Text>
            <View style={styles.segmentRow}>
              {(["percentage", "fixed"] as const).map((type) => (
                <Pressable
                  key={type}
                  accessibilityRole="button"
                  style={[styles.segmentBtn, couponDraft.discount_type === type && styles.segmentBtnActive]}
                  onPress={() => setCouponDraft((p) => ({ ...p, discount_type: type }))}
                >
                  <Text style={[styles.segmentText, couponDraft.discount_type === type && { color: "#FFFFFF" }]}>{type === "percentage" ? "Pourcentage (%)" : "Montant fixe"}</Text>
                </Pressable>
              ))}
            </View>
            <Field
              label="Valeur de la reduction"
              hint="Si vous utilisez un pourcentage, saisissez un nombre entre 1 et 80."
              numeric
              value={couponDraft.discount_value}
              onChangeText={(discount_value) => setCouponDraft((p) => ({ ...p, discount_value }))}
              styles={styles}
            />
            <Field
              label="Reduction maximale (optionnel)"
              hint="Montant maximum que le coupon peut rembourser."
              numeric
              value={couponDraft.max_discount}
              onChangeText={(max_discount) => setCouponDraft((p) => ({ ...p, max_discount }))}
              styles={styles}
            />
            <Field
              label="Montant minimum de commande"
              hint="Commande minimale requise pour que le coupon soit applicable."
              numeric
              value={couponDraft.min_order_amount}
              onChangeText={(min_order_amount) => setCouponDraft((p) => ({ ...p, min_order_amount }))}
              styles={styles}
            />
            <View style={styles.twoCol}>
              <Field label="Date debut" hint="Format JJ-MM-AAAA HH:mm, rempli avec la date du moment." value={couponDraft.start_date} onChangeText={(start_date) => setCouponDraft((p) => ({ ...p, start_date }))} styles={styles} />
              <Field label="Date fin" hint="Format JJ-MM-AAAA HH:mm, a completer." value={couponDraft.end_date} onChangeText={(end_date) => setCouponDraft((p) => ({ ...p, end_date }))} styles={styles} />
            </View>
            <View style={styles.switchRow}>
              <View style={{ flex: 1 }}>
                <Text style={styles.cardTitle}>Appliquer automatiquement</Text>
                <Text style={styles.subText}>Si active, le coupon sera applique automatiquement lorsque les conditions sont remplies.</Text>
              </View>
              <Switch value={couponDraft.is_automatic} onValueChange={(is_automatic) => setCouponDraft((p) => ({ ...p, is_automatic }))} />
            </View>
            <View style={styles.twoCol}>
              <Field label="Limite totale d'utilisation (optionnel)" numeric value={couponDraft.usage_limit} onChangeText={(usage_limit) => setCouponDraft((p) => ({ ...p, usage_limit }))} styles={styles} />
              <Field label="Limite par client" numeric value={couponDraft.per_user_limit} onChangeText={(per_user_limit) => setCouponDraft((p) => ({ ...p, per_user_limit }))} styles={styles} />
            </View>

            <Text style={styles.sectionLabel}>GROUPE CIBLE</Text>
            <ChoiceRow
              styles={styles}
              value={couponDraft.target_group}
              options={[
                ["all", "Tous"],
                ["followers", "Followers"],
                ["new_customers", "Nouveaux clients"],
                ["birthday", "Anniversaire"],
              ]}
              onChange={(target_group) => setCouponDraft((p) => ({ ...p, target_group }))}
            />

            <Text style={styles.sectionLabel}>APPLIQUER SUR</Text>
            <ChoiceRow
              styles={styles}
              value={couponDraft.apply_on}
              options={[
                ["all", "Toute la boutique"],
                ["products", "Produits precis"],
              ]}
              onChange={(apply_on) => setCouponDraft((p) => ({ ...p, apply_on: apply_on as "all" | "products" }))}
            />
            {couponDraft.apply_on === "products" ? (
              <ProductPicker
                styles={styles}
                loading={loadingCouponForm}
                products={couponProducts}
                selectedIds={couponDraft.product_ids}
                onToggle={(id) => setCouponDraft((p) => ({
                  ...p,
                  product_ids: p.product_ids.includes(id) ? p.product_ids.filter((x) => x !== id) : [...p.product_ids, id],
                }))}
              />
            ) : null}

            <Field label="Description publique" multiline value={couponDraft.description} onChangeText={(description) => setCouponDraft((p) => ({ ...p, description }))} styles={styles} />
            {formError ? <Text style={styles.errorText}>{formError}</Text> : null}
            <Pressable accessibilityRole="button" style={styles.primaryBtn} onPress={submitCoupon} disabled={saving}>
              {saving ? <ActivityIndicator color="#FFFFFF" /> : <Ionicons name="save" size={14} color="#FFFFFF" />}
              <Text style={styles.primaryBtnText}>Enregistrer</Text>
            </Pressable>
          </ScrollView>
        </View>
      </Modal>

      <Modal visible={loyaltyEditorOpen} animationType="slide" onRequestClose={() => setLoyaltyEditorOpen(false)}>
        <View style={styles.modalRoot}>
          <View style={styles.modalTop}>
            <Pressable accessibilityRole="button" style={styles.iconBtn} onPress={() => setLoyaltyEditorOpen(false)}>
              <Ionicons name="close" size={18} color={styles._text} />
            </Pressable>
            <Text style={styles.modalTitle}>Programme fidelite</Text>
            <View style={{ width: 36 }} />
          </View>
          <ScrollView contentContainerStyle={styles.modalBody}>
            <View style={styles.formHeaderCard}>
              <Text style={styles.formHeaderTitle}>Programme de fidelite</Text>
              <Text style={styles.subText}>Boutique: {data?.boutique?.name ?? "Boutique"}</Text>
            </View>
            <Field label="Points par unite (ex: 10 points / 1000 FC)" hint="Definissez combien de points sont gagnes par unite monetaire." numeric value={loyaltyDraft.points_per_currency} onChangeText={(points_per_currency) => setLoyaltyDraft((p) => ({ ...p, points_per_currency }))} styles={styles} />
            <Field label="Bonus de bienvenue" hint="Points offerts au premier achat." numeric value={loyaltyDraft.welcome_bonus} onChangeText={(welcome_bonus) => setLoyaltyDraft((p) => ({ ...p, welcome_bonus }))} styles={styles} />
            <Field label="Bonus d'anniversaire" hint="Points a offrir le jour d'anniversaire du client." numeric value={loyaltyDraft.birthday_bonus} onChangeText={(birthday_bonus) => setLoyaltyDraft((p) => ({ ...p, birthday_bonus }))} styles={styles} />
            <Field label="Montant minimum pour gagner des points" hint="Montant minimum d'achat requis pour generer des points." numeric value={loyaltyDraft.min_order_for_points} onChangeText={(min_order_for_points) => setLoyaltyDraft((p) => ({ ...p, min_order_for_points }))} styles={styles} />
            <Field label="Points maximum par commande (optionnel)" hint="Laissez vide pour desactiver le plafond." numeric value={loyaltyDraft.max_points_per_order} onChangeText={(max_points_per_order) => setLoyaltyDraft((p) => ({ ...p, max_points_per_order }))} styles={styles} />
            <View style={styles.switchRow}>
              <View style={{ flex: 1 }}>
                <Text style={styles.cardTitle}>Activer le programme</Text>
                <Text style={styles.subText}>Desactivez temporairement pour suspendre la distribution de points.</Text>
              </View>
              <Switch value={loyaltyDraft.is_active} onValueChange={(is_active) => setLoyaltyDraft((p) => ({ ...p, is_active }))} />
            </View>
            {formError ? <Text style={styles.errorText}>{formError}</Text> : null}
            <Pressable accessibilityRole="button" style={styles.primaryBtn} onPress={submitLoyalty} disabled={saving}>
              {saving ? <ActivityIndicator color="#FFFFFF" /> : <Ionicons name="save" size={14} color="#FFFFFF" />}
              <Text style={styles.primaryBtnText}>Enregistrer</Text>
            </Pressable>
          </ScrollView>
        </View>
      </Modal>
    </View>
  );
}

function Header({ styles, stats, loading, fromCache, error, tab }: { styles: ReturnType<typeof makeStyles>; stats?: any; loading: boolean; fromCache: boolean; error: string | null; tab: Tab }) {
  return (
    <LinearGradient colors={tab === "coupons" ? ["#7C3AED", "#EC4899"] : ["#06B6D4", "#7C3AED"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.hero}>
      <View style={styles.heroBadge}><Ionicons name={tab === "coupons" ? "pricetags" : "diamond"} size={16} color="#FACC15" /></View>
      <Text style={styles.heroEyebrow}>{tab === "coupons" ? "PROMOTIONS & COUPONS" : "FIDELITE CLIENT"}</Text>
      <Text style={styles.heroTitle}>{loading ? "Synchronisation..." : `${stats?.active_coupons ?? 0} coupons actifs · ${stats?.coupon_uses ?? 0} utilisations`}</Text>
      <View style={styles.heroStats}>
        <Stat value={String(stats?.coupons ?? 0)} label="Coupons" />
        <Stat value={String(stats?.active_coupons ?? 0)} label="Actifs" />
        <Stat value={String(stats?.coupon_uses ?? 0)} label="Usages" />
        <Stat value={String(stats?.loyalty_members ?? 0)} label="Fideles" />
      </View>
      {fromCache || error ? <Text style={styles.syncNote}>{error ? `Mode cache: ${error}` : "Cache local actif · synchro auto"}</Text> : null}
    </LinearGradient>
  );
}

function Stat({ value, label }: { value: string; label: string }) {
  return (
    <View style={{ alignItems: "center", flex: 1 }}>
      <Text style={{ color: "#FFFFFF", fontSize: 13, fontWeight: "900" }}>{value}</Text>
      <Text style={{ color: "rgba(255,255,255,0.78)", fontSize: 8.5, fontWeight: "700" }}>{label}</Text>
    </View>
  );
}

function ToggleRow({ icon, tint, label, sub, value }: { icon: keyof typeof Ionicons.glyphMap; tint: string; label: string; sub: string; value: boolean }) {
  const { mode } = useTheme();
  const s = useMemo(() => makeStyles(mode === "dark"), [mode]);
  return (
    <View style={s.toggleRow}>
      <View style={[s.toggleIcon, { backgroundColor: `${tint}22` }]}><Ionicons name={icon} size={13} color={tint} /></View>
      <View style={{ flex: 1 }}>
        <Text style={s.toggleLabel}>{label}</Text>
        <Text style={s.toggleSub}>{sub}</Text>
      </View>
      <Switch value={value} onValueChange={() => {}} />
    </View>
  );
}

function Skeleton({ styles }: { styles: ReturnType<typeof makeStyles> }) {
  return (
    <View style={styles.card}>
      <ActivityIndicator color="#A855F7" />
      <Text style={styles.subText}>Chargement promotions...</Text>
    </View>
  );
}

function Empty({ styles, label }: { styles: ReturnType<typeof makeStyles>; label: string }) {
  return (
    <View style={styles.empty}>
      <Ionicons name="file-tray-outline" size={28} color={styles._muted} />
      <Text style={styles.emptyText}>{label}</Text>
    </View>
  );
}

function couponLabel(type: string, value: number) {
  if (type === "percentage") return `-${Math.round(value)}%`;
  if (type === "free_shipping") return "FREE";
  return `-${value}`;
}

function statusLabel(value: string) {
  if (value === "active") return "ACTIF";
  if (value === "scheduled") return "PLANIFIE";
  if (value === "inactive") return "INACTIF";
  return "EXPIRE";
}

function formatDate(value: string) {
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "-";
  return date.toLocaleDateString("fr-FR", { day: "2-digit", month: "2-digit", year: "numeric" });
}

function formatDateInput(value: Date) {
  const date = Number.isNaN(value.getTime()) ? new Date() : value;
  const pad = (part: number) => String(part).padStart(2, "0");
  return `${pad(date.getDate())}-${pad(date.getMonth() + 1)}-${date.getFullYear()} ${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

function dateInputFromApi(value?: string | null, fallbackNow = false) {
  const raw = (value ?? "").trim();
  if (!raw) return fallbackNow ? formatDateInput(new Date()) : "";
  const fr = raw.match(/^(\d{2})-(\d{2})-(\d{4})(?:\s+(\d{2}):(\d{2}))?/);
  if (fr) {
    return `${fr[1]}-${fr[2]}-${fr[3]} ${fr[4] ?? "00"}:${fr[5] ?? "00"}`;
  }
  const parsed = new Date(raw.replace(" ", "T"));
  if (!Number.isNaN(parsed.getTime())) return formatDateInput(parsed);
  return fallbackNow ? formatDateInput(new Date()) : raw;
}

function normalizeDiscountType(value?: string): "percentage" | "fixed" {
  return value === "fixed" ? "fixed" : "percentage";
}

function normalizeCouponType(coupon?: VendorCoupon): "code" | "automatic" {
  if (!coupon) return "code";
  if (coupon.coupon_type === "automatic" || coupon.automatic) return "automatic";
  return "code";
}

function Field({
  label,
  hint,
  value,
  onChangeText,
  styles,
  numeric,
  multiline,
}: {
  label: string;
  hint?: string;
  value: string;
  onChangeText: (value: string) => void;
  styles: ReturnType<typeof makeStyles>;
  numeric?: boolean;
  multiline?: boolean;
}) {
  return (
    <View style={styles.field}>
      <Text style={styles.fieldLabel}>{label}</Text>
      {hint ? <Text style={styles.fieldHint}>{hint}</Text> : null}
      <TextInput
        value={value}
        onChangeText={onChangeText}
        keyboardType={numeric ? "numeric" : "default"}
        multiline={multiline}
        placeholderTextColor={styles._muted}
        style={[styles.fieldInput, multiline && styles.fieldInputLarge]}
      />
    </View>
  );
}

function ChoiceRow({
  styles,
  value,
  options,
  onChange,
}: {
  styles: ReturnType<typeof makeStyles>;
  value: string;
  options: Array<[string, string]>;
  onChange: (value: string) => void;
}) {
  return (
    <View style={styles.choiceRow}>
      {options.map(([optionValue, label]) => {
        const active = value === optionValue;
        return (
          <Pressable key={optionValue} accessibilityRole="button" style={[styles.choiceChip, active && styles.choiceChipActive]} onPress={() => onChange(optionValue)}>
            <Text style={[styles.choiceText, active && { color: "#FFFFFF" }]}>{label}</Text>
          </Pressable>
        );
      })}
    </View>
  );
}

function ProductPicker({
  styles,
  loading,
  products,
  selectedIds,
  onToggle,
}: {
  styles: ReturnType<typeof makeStyles>;
  loading: boolean;
  products: VendorCouponProduct[];
  selectedIds: number[];
  onToggle: (id: number) => void;
}) {
  if (loading) {
    return (
      <View style={styles.productBox}>
        <ActivityIndicator color="#A855F7" />
        <Text style={styles.subText}>Chargement des produits...</Text>
      </View>
    );
  }
  return (
    <View style={styles.productBox}>
      <Text style={styles.fieldLabel}>Produits precis</Text>
      {products.map((product) => {
        const active = selectedIds.includes(product.id);
        return (
          <Pressable key={product.id} accessibilityRole="button" style={[styles.productRow, active && styles.productRowActive]} onPress={() => onToggle(product.id)}>
            <View style={[styles.productCheck, active && styles.productCheckActive]}>
              {active ? <Ionicons name="checkmark" size={12} color="#FFFFFF" /> : null}
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.productName} numberOfLines={1}>{product.name}</Text>
              <Text style={styles.productPrice}>{product.price.toLocaleString("fr-FR")} {product.old_price > product.price ? " · deja promo" : ""}</Text>
            </View>
          </Pressable>
        );
      })}
      {products.length === 0 ? <Text style={styles.subText}>Aucun produit actif disponible pour cette boutique.</Text> : null}
    </View>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0B0712" : "#F8FAFC";
  const cardBg = isDark ? "#15101F" : "#FFFFFF";
  const border = isDark ? "rgba(255,255,255,0.08)" : "rgba(15,23,42,0.08)";
  const text = isDark ? "#F8FAFC" : "#0F172A";
  const muted = isDark ? "#94A3B8" : "#64748B";
  const subtle = isDark ? "rgba(255,255,255,0.05)" : "rgba(15,23,42,0.04)";
  return Object.assign(StyleSheet.create({
    wrap: { flex: 1, backgroundColor: bg },
    scroll: { padding: 10, gap: 10, paddingBottom: 90 },
    row: { flexDirection: "row", alignItems: "center", gap: 7 },
    tabBar: { flexDirection: "row", gap: 6, paddingHorizontal: 10, paddingBottom: 5 },
    tab: { flex: 1, flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 6, height: 34, borderRadius: 12, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    tabActive: { backgroundColor: "#7C3AED", borderColor: "#7C3AED" },
    tabText: { color: text, fontSize: 11.5, fontWeight: "900" },
    hero: { borderRadius: 16, padding: 13, gap: 5 },
    heroBadge: { width: 30, height: 30, borderRadius: 10, backgroundColor: "rgba(255,255,255,0.18)", alignItems: "center", justifyContent: "center" },
    heroEyebrow: { color: "#FACC15", fontSize: 9, fontWeight: "900", letterSpacing: 1 },
    heroTitle: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
    heroStats: { flexDirection: "row", paddingTop: 8, marginTop: 4, borderTopWidth: 1, borderTopColor: "rgba(255,255,255,0.18)" },
    syncNote: { color: "rgba(255,255,255,0.82)", fontSize: 9, fontWeight: "700" },
    card: { backgroundColor: cardBg, borderRadius: 14, padding: 12, borderWidth: 1, borderColor: border, gap: 8 },
    cardTitle: { color: text, fontSize: 12.5, fontWeight: "900" },
    subText: { color: muted, fontSize: 9.5, fontWeight: "700", marginTop: 1 },
    filterRow: { flexDirection: "row", alignItems: "center", gap: 6, flexWrap: "wrap" },
    filterChip: { paddingHorizontal: 10, paddingVertical: 5, borderRadius: 999, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    filterChipActive: { backgroundColor: "#7C3AED", borderColor: "#7C3AED" },
    filterText: { color: text, fontSize: 9.5, fontWeight: "900" },
    newBtn: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 10, paddingVertical: 6, borderRadius: 999, backgroundColor: "#EC4899" },
    newBtnText: { color: "#FFFFFF", fontSize: 10, fontWeight: "900" },
    smallBtn: { flexDirection: "row", alignItems: "center", gap: 5, paddingHorizontal: 9, paddingVertical: 5, borderRadius: 999, backgroundColor: subtle, borderWidth: 1, borderColor: border },
    smallBtnText: { color: "#A855F7", fontSize: 9.5, fontWeight: "900" },
    couponCard: { flexDirection: "row", borderRadius: 14, overflow: "hidden", backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    couponLeft: { width: 92, alignItems: "center", justifyContent: "center", padding: 10 },
    couponBig: { color: "#FFFFFF", fontSize: 18, fontWeight: "900", letterSpacing: 0.5 },
    couponTypeSub: { color: "rgba(255,255,255,0.85)", fontSize: 8.5, fontWeight: "800", marginTop: 2 },
    couponBody: { flex: 1, padding: 10, gap: 5 },
    couponCode: { color: text, fontSize: 12.5, fontWeight: "900", flex: 1 },
    statusBadge: { paddingHorizontal: 6, paddingVertical: 2, borderRadius: 999, borderWidth: 1 },
    statusBadgeText: { fontSize: 8, fontWeight: "900" },
    couponMeta: { color: muted, fontSize: 9.5, fontWeight: "700" },
    progressTrack: { height: 5, borderRadius: 999, backgroundColor: subtle, overflow: "hidden", marginTop: 4 },
    progressFill: { height: 5, backgroundColor: "#A855F7" },
    usageText: { color: muted, fontSize: 9.5, fontWeight: "800" },
    iconAction: { width: 24, height: 24, borderRadius: 8, alignItems: "center", justifyContent: "center", backgroundColor: subtle },
    couponActions: { flexDirection: "row", gap: 6, paddingTop: 6, borderTopWidth: 1, borderTopColor: border },
    couponActionBtn: { flex: 1, flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 4, minHeight: 32, paddingHorizontal: 8, borderRadius: 10, backgroundColor: isDark ? "rgba(168,85,247,0.18)" : "rgba(168,85,247,0.10)", borderWidth: 1, borderColor: "rgba(168,85,247,0.32)" },
    couponActionText: { color: "#A855F7", fontSize: 9, fontWeight: "900" },
    dangerAction: { backgroundColor: isDark ? "rgba(239,68,68,0.12)" : "rgba(239,68,68,0.08)", borderColor: "rgba(239,68,68,0.25)" },
    sectionLabel: { color: muted, fontSize: 9.5, fontWeight: "900", letterSpacing: 1, marginTop: 4 },
    toggleRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 6 },
    toggleIcon: { width: 34, height: 34, borderRadius: 11, alignItems: "center", justifyContent: "center" },
    toggleLabel: { color: text, fontSize: 11.5, fontWeight: "900" },
    toggleSub: { color: muted, fontSize: 9.5, fontWeight: "700", marginTop: 1 },
    memberRow: { flexDirection: "row", alignItems: "center", gap: 10, padding: 10, borderRadius: 14, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    memberRank: { color: muted, fontSize: 10, fontWeight: "900", width: 26 },
    memberName: { color: text, fontSize: 12, fontWeight: "900" },
    memberPts: { color: "#A855F7", fontSize: 11.5, fontWeight: "900" },
    empty: { alignItems: "center", justifyContent: "center", paddingVertical: 42, gap: 8 },
    emptyText: { color: muted, fontSize: 11, fontWeight: "800" },
    modalRoot: { flex: 1, backgroundColor: bg },
    modalTop: { flexDirection: "row", alignItems: "center", gap: 8, padding: 12, borderBottomWidth: 1, borderBottomColor: border },
    iconBtn: { width: 36, height: 36, borderRadius: 18, alignItems: "center", justifyContent: "center", backgroundColor: subtle, borderWidth: 1, borderColor: border },
    modalTitle: { flex: 1, color: text, fontSize: 15, fontWeight: "900", textAlign: "center" },
    modalBody: { padding: 12, gap: 12, paddingBottom: 42 },
    composerCard: { gap: 12 },
    formHeaderCard: { padding: 12, borderRadius: 14, backgroundColor: cardBg, borderWidth: 1, borderColor: border, gap: 3 },
    formHeaderTitle: { color: text, fontSize: 15, fontWeight: "900" },
    helpText: { color: muted, fontSize: 10.5, fontWeight: "700", lineHeight: 15 },
    twoCol: { gap: 12 },
    segmentRow: { flexDirection: "row", gap: 7 },
    segmentBtn: { flex: 1, minHeight: 36, borderRadius: 12, alignItems: "center", justifyContent: "center", backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    segmentBtnActive: { backgroundColor: "#7C3AED", borderColor: "#7C3AED" },
    segmentText: { color: text, fontSize: 10, fontWeight: "900" },
    field: { gap: 5 },
    fieldLabel: { color: muted, fontSize: 10, fontWeight: "900" },
    fieldHint: { color: muted, fontSize: 9.5, fontWeight: "700", lineHeight: 14 },
    fieldInput: { minHeight: 42, borderRadius: 12, paddingHorizontal: 10, backgroundColor: cardBg, borderWidth: 1, borderColor: border, color: text, fontSize: 12, fontWeight: "700" },
    fieldInputLarge: { minHeight: 110, paddingTop: 10, textAlignVertical: "top" },
    choiceRow: { flexDirection: "row", flexWrap: "wrap", gap: 7 },
    choiceChip: { minHeight: 34, borderRadius: 999, alignItems: "center", justifyContent: "center", paddingHorizontal: 11, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    choiceChipActive: { backgroundColor: "#7C3AED", borderColor: "#7C3AED" },
    choiceText: { color: text, fontSize: 10.5, fontWeight: "900" },
    productBox: { gap: 8, padding: 10, borderRadius: 14, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    productRow: { minHeight: 44, borderRadius: 12, padding: 8, flexDirection: "row", alignItems: "center", gap: 8, backgroundColor: subtle, borderWidth: 1, borderColor: border },
    productRowActive: { borderColor: "#A855F7", backgroundColor: "rgba(168,85,247,0.13)" },
    productCheck: { width: 20, height: 20, borderRadius: 10, alignItems: "center", justifyContent: "center", borderWidth: 1, borderColor: border, backgroundColor: cardBg },
    productCheckActive: { backgroundColor: "#7C3AED", borderColor: "#7C3AED" },
    productName: { color: text, fontSize: 11.5, fontWeight: "900" },
    productPrice: { color: muted, fontSize: 9.5, fontWeight: "700", marginTop: 1 },
    switchRow: { flexDirection: "row", alignItems: "center", gap: 10, padding: 12, borderRadius: 14, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    primaryBtn: { flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 7, minHeight: 42, borderRadius: 13, backgroundColor: "#7C3AED", paddingHorizontal: 12 },
    primaryBtnText: { color: "#FFFFFF", fontSize: 12, fontWeight: "900" },
    errorText: { color: "#EF4444", fontSize: 10.5, fontWeight: "800" },
  }), { _muted: muted, _text: text });
}
