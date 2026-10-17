import React, { useEffect, useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { ActivityIndicator, KeyboardAvoidingView, Platform, Pressable, ScrollView, Share, StyleSheet, Text, TextInput, View } from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";

import { useAuth } from "../../auth/AuthContext";
import { useTheme } from "../../context/ThemeContext";
import { fetchVendorCouponForm, saveVendorCoupon, type VendorCouponProduct } from "../../api/vendorAdmin";
import { ProductThumb } from "../../components/common/ProductThumb";

/**
 * Créer une promotion : un vrai coupon enregistré (api_vendor_coupon_mobile › save_coupon), appliqué au paiement.
 * Le vendeur choisit d'abord CE QU'IL VEUT FAIRE, l'aperçu montre en direct ce que verra le client.
 * Avant : écran de façade (chiffres « IA » inventés, bouton sans effet, montants en euros).
 */
type Props = { onClose: () => void; onCreated?: () => void };

type Goal = "code" | "automatic" | "followers" | "first";
const GOALS: Array<{ id: Goal; icon: keyof typeof Ionicons.glyphMap; title: string; text: string }> = [
  { id: "code", icon: "pricetag-outline", title: "Code promo", text: "Le client saisit un code au paiement." },
  { id: "automatic", icon: "flash-outline", title: "Réduction automatique", text: "Appliquée d'office, sans code." },
  { id: "followers", icon: "heart-outline", title: "Pour mes abonnés", text: "Réservée à ceux qui suivent la boutique." },
  { id: "first", icon: "person-add-outline", title: "Premier achat", text: "Pour les clients qui n'ont jamais commandé." },
];

const DURATIONS: Array<{ days: number | null; label: string }> = [
  { days: 1, label: "24 h" },
  { days: 3, label: "3 jours" },
  { days: 7, label: "7 jours" },
  { days: 30, label: "30 jours" },
  { days: null, label: "Sans fin" },
];

const PERCENTS = [5, 10, 15, 20, 30];

function pad(n: number) { return String(n).padStart(2, "0"); }
function sqlDate(d: Date) { return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:00`; }
function shortDate(d: Date) { return d.toLocaleDateString("fr-FR", { day: "numeric", month: "long" }); }
function money(n: number, cur: "CDF" | "USD") {
  return cur === "USD" ? `${n.toLocaleString("fr-FR", { maximumFractionDigits: 2 })} $` : `${Math.round(n).toLocaleString("fr-FR")} FC`;
}
function suggestCode(shop: string, value: string) {
  const base = shop.replace(/[^A-Za-z0-9]/g, "").toUpperCase().slice(0, 8) || "PROMO";
  return `${base}${(value || "").replace(/\D/g, "").slice(0, 3)}`;
}

export default function CreatePromoScreen({ onClose, onCreated }: Props) {
  const { mode } = useTheme();
  const { sessionId, user } = useAuth();
  const isDark = mode === "dark";
  const s = useMemo(() => makeStyles(isDark), [isDark]);
  const boutiqueId = Number(user?.boutique_id) || null;
  const shop = String(user?.nom_boutique || "");

  const [goal, setGoal] = useState<Goal>("code");
  const [kind, setKind] = useState<"percentage" | "fixed">("percentage");
  const [value, setValue] = useState("10");
  const [minOrder, setMinOrder] = useState("");
  const [maxDiscount, setMaxDiscount] = useState("");
  const [code, setCode] = useState("");
  const [codeTouched, setCodeTouched] = useState(false);
  const [days, setDays] = useState<number | null>(7);
  const [scope, setScope] = useState<"all" | "products">("all");
  const [picked, setPicked] = useState<number[]>([]);
  const [productQuery, setProductQuery] = useState("");
  const [perUser, setPerUser] = useState("1");
  const [products, setProducts] = useState<Array<VendorCouponProduct & { currency?: string }>>([]);
  const [loadingForm, setLoadingForm] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [created, setCreated] = useState<{ code: string; automatic: boolean } | null>(null);

  useEffect(() => {
    if (!sessionId) return;
    void fetchVendorCouponForm({ sessionId, boutiqueId }).then((res) => {
      setLoadingForm(false);
      if (res.ok && res.data?.success) setProducts(res.data.products ?? []);
    });
  }, [boutiqueId, sessionId]);

  // Devise de la boutique : celle de la majorité de ses produits (les montants s'appliquent dans la devise de la commande).
  const currency: "CDF" | "USD" = useMemo(() => {
    const usd = products.filter((p) => String(p.currency).toUpperCase() === "USD").length;
    return usd > products.length / 2 ? "USD" : "CDF";
  }, [products]);

  const automatic = goal === "automatic";
  useEffect(() => { if (!codeTouched) setCode(automatic ? "" : suggestCode(shop, value)); }, [automatic, codeTouched, shop, value]);

  const num = (v: string) => Number(String(v).replace(",", ".").replace(/[^\d.]/g, "")) || 0;
  const v = num(value);
  const min = num(minOrder);
  const cap = num(maxDiscount);
  const end = days ? new Date(Date.now() + days * 86400000) : null;
  const discountLabel = kind === "percentage" ? `-${v || 0} %` : `-${money(v, currency)}`;
  const audience = goal === "followers" ? "vos abonnés" : goal === "first" ? "les nouveaux clients" : "tous vos clients";
  const scopeLabel = scope === "all" ? "toute la boutique" : `${picked.length} produit${picked.length > 1 ? "s" : ""}`;

  const problems: string[] = [];
  if (!v) problems.push("Indiquez la réduction.");
  if (kind === "percentage" && (v < 1 || v > 80)) problems.push("Le pourcentage doit être entre 1 et 80.");
  if (!automatic && code.trim().length < 3) problems.push("Le code doit faire au moins 3 caractères.");
  if (scope === "products" && picked.length === 0) problems.push("Choisissez au moins un produit.");

  const filteredProducts = products.filter((p) => !productQuery.trim() || p.name.toLowerCase().includes(productQuery.trim().toLowerCase())).slice(0, 60);

  const submit = async () => {
    if (!sessionId || saving || problems.length) return;
    setSaving(true);
    setError(null);
    const now = new Date();
    const res = await saveVendorCoupon({
      type: automatic ? "automatic" : "code",
      code: automatic ? undefined : code.trim().toUpperCase(),
      discount_type: kind,
      discount_value: v,
      min_order_amount: min,
      max_discount: kind === "percentage" && cap > 0 ? cap : null,
      per_user_limit: Math.max(1, Math.round(num(perUser)) || 1),
      target_group: goal === "followers" ? "followers" : goal === "first" ? "new_customers" : "all",
      start_date: sqlDate(now),
      end_date: end ? sqlDate(end) : undefined,
      apply_on: scope,
      product_ids: scope === "products" ? picked : [],
      coupon_category: "public",
      description: `${discountLabel} pour ${audience} sur ${scopeLabel}`,
      status: 1,
    }, { sessionId, boutiqueId });
    setSaving(false);
    if (res.ok && res.data?.success) {
      setCreated({ code: String(res.data.code || code), automatic });
      onCreated?.();
    } else {
      setError((res.ok ? res.data?.error : res.error) || "Enregistrement impossible.");
    }
  };

  if (created) {
    const shareText = created.automatic
      ? `${discountLabel} chez ${shop} sur Nourú${end ? ` jusqu'au ${shortDate(end)}` : ""} : la réduction s'applique toute seule au panier.`
      : `${discountLabel} chez ${shop} sur Nourú avec le code ${created.code}${end ? ` (jusqu'au ${shortDate(end)})` : ""}.`;
    return (
      <SafeAreaView edges={["top", "left", "right", "bottom"]} style={s.safe}>
        <View style={s.done}>
          <View style={s.doneMark}><Ionicons name="checkmark" size={30} color="#FFFFFF" /></View>
          <Text style={s.doneTitle}>Promotion active</Text>
          <Text style={s.doneText}>{created.automatic ? "Elle s'applique automatiquement au panier des clients concernés." : `Les clients concernés l'utilisent avec le code ${created.code} au paiement.`}</Text>
          {!created.automatic ? <View style={s.codeChip}><Text style={s.codeChipText} selectable>{created.code}</Text></View> : null}
          <Pressable accessibilityRole="button" onPress={() => void Share.share({ message: shareText })} style={s.cta}>
            <Ionicons name="share-social-outline" size={16} color="#FFFFFF" />
            <Text style={s.ctaText}>Partager la promotion</Text>
          </Pressable>
          <Pressable accessibilityRole="button" onPress={onClose} hitSlop={8}><Text style={s.linkText}>Terminer</Text></Pressable>
        </View>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView edges={["top", "left", "right", "bottom"]} style={s.safe}>
      <View style={s.header}>
        <Pressable accessibilityRole="button" accessibilityLabel="Retour" onPress={onClose} style={s.iconBtn} hitSlop={6}>
          <Ionicons name="chevron-back" size={18} color={s._text} />
        </Pressable>
        <Text style={s.headerTitle}>Créer une promotion</Text>
      </View>

      <KeyboardAvoidingView behavior={Platform.OS === "ios" ? "padding" : undefined} style={{ flex: 1 }}>
        <ScrollView style={{ flex: 1 }} contentContainerStyle={s.scroll} keyboardShouldPersistTaps="handled" showsVerticalScrollIndicator={false}>
          {/* Aperçu client, mis à jour en direct */}
          <View style={s.preview}>
            <Text style={s.previewBig}>{discountLabel}</Text>
            <View style={{ flex: 1, gap: 2 }}>
              <Text style={s.previewTitle} numberOfLines={1}>{automatic ? "Réduction appliquée au panier" : `Code ${code || "…"}`}</Text>
              <Text style={s.previewMeta} numberOfLines={2}>
                {[`Pour ${audience}`, scopeLabel, min > 0 ? `dès ${money(min, currency)}` : "", end ? `jusqu'au ${shortDate(end)}` : "sans date de fin"].filter(Boolean).join(" · ")}
              </Text>
            </View>
          </View>

          <Text style={s.step}>1. Que voulez-vous faire ?</Text>
          <View style={s.goalGrid}>
            {GOALS.map((g) => {
              const on = goal === g.id;
              return (
                <Pressable key={g.id} accessibilityRole="radio" accessibilityState={{ selected: on }} onPress={() => setGoal(g.id)} style={[s.goal, on && s.goalOn]}>
                  <Ionicons name={g.icon} size={16} color={on ? "#C8441A" : s._text} />
                  <Text style={[s.goalTitle, on && { color: "#C8441A" }]}>{g.title}</Text>
                  <Text style={s.goalText} numberOfLines={2}>{g.text}</Text>
                </Pressable>
              );
            })}
          </View>

          <Text style={s.step}>2. Quelle réduction ?</Text>
          <View style={s.card}>
            <View style={s.segment}>
              {([["percentage", "Pourcentage"], ["fixed", "Montant fixe"]] as const).map(([k, label]) => (
                <Pressable key={k} accessibilityRole="tab" accessibilityState={{ selected: kind === k }} onPress={() => setKind(k)} style={[s.segItem, kind === k && s.segOn]}>
                  <Text style={[s.segText, kind === k && s.segTextOn]}>{label}</Text>
                </Pressable>
              ))}
            </View>
            <View style={s.inputRow}>
              <TextInput value={value} onChangeText={(t) => setValue(t.replace(/[^\d.,]/g, ""))} keyboardType="decimal-pad" style={[s.input, { flex: 1 }]} placeholder={kind === "percentage" ? "10" : currency === "USD" ? "5" : "5000"} placeholderTextColor={s._muted} />
              <Text style={s.unit}>{kind === "percentage" ? "%" : currency === "USD" ? "$" : "FC"}</Text>
            </View>
            {kind === "percentage" ? (
              <View style={s.chips}>
                {PERCENTS.map((p) => (
                  <Pressable key={p} accessibilityRole="button" onPress={() => setValue(String(p))} style={[s.chip, v === p && s.chipOn]}>
                    <Text style={[s.chipText, v === p && s.chipTextOn]}>{`${p} %`}</Text>
                  </Pressable>
                ))}
              </View>
            ) : null}
            <View style={s.twoCols}>
              <View style={{ flex: 1, gap: 4 }}>
                <Text style={s.label}>Panier minimum</Text>
                <TextInput value={minOrder} onChangeText={(t) => setMinOrder(t.replace(/[^\d.,]/g, ""))} keyboardType="decimal-pad" style={s.input} placeholder="Aucun" placeholderTextColor={s._muted} />
              </View>
              {kind === "percentage" ? (
                <View style={{ flex: 1, gap: 4 }}>
                  <Text style={s.label}>Réduction maximale</Text>
                  <TextInput value={maxDiscount} onChangeText={(t) => setMaxDiscount(t.replace(/[^\d.,]/g, ""))} keyboardType="decimal-pad" style={s.input} placeholder="Sans plafond" placeholderTextColor={s._muted} />
                </View>
              ) : null}
            </View>
            <Text style={s.hint}>{`Montants en ${currency === "USD" ? "dollars" : "francs congolais"}, la devise de vos prix.`}</Text>
          </View>

          {!automatic ? (
            <>
              <Text style={s.step}>3. Le code</Text>
              <View style={s.card}>
                <View style={s.inputRow}>
                  <TextInput value={code} onChangeText={(t) => { setCodeTouched(true); setCode(t.toUpperCase().replace(/[^A-Z0-9_-]/g, "").slice(0, 20)); }} autoCapitalize="characters" style={[s.input, s.codeInput, { flex: 1 }]} placeholder="EX : BIENVENUE10" placeholderTextColor={s._muted} />
                  <Pressable accessibilityRole="button" accessibilityLabel="Proposer un code" onPress={() => { setCodeTouched(false); setCode(suggestCode(shop, value)); }} style={s.smallBtn}>
                    <Ionicons name="refresh" size={15} color={s._text} />
                  </Pressable>
                </View>
                <Text style={s.hint}>Court et facile à retenir. Le client le saisit au moment de payer.</Text>
              </View>
            </>
          ) : null}

          <Text style={s.step}>{automatic ? "3. Sur quels produits ?" : "4. Sur quels produits ?"}</Text>
          <View style={s.card}>
            <View style={s.segment}>
              {([["all", "Toute la boutique"], ["products", "Produits choisis"]] as const).map(([k, label]) => (
                <Pressable key={k} accessibilityRole="tab" accessibilityState={{ selected: scope === k }} onPress={() => setScope(k)} style={[s.segItem, scope === k && s.segOn]}>
                  <Text style={[s.segText, scope === k && s.segTextOn]}>{label}</Text>
                </Pressable>
              ))}
            </View>
            {scope === "products" ? (
              <>
                <TextInput value={productQuery} onChangeText={setProductQuery} style={s.input} placeholder="Rechercher un produit" placeholderTextColor={s._muted} />
                {loadingForm ? <ActivityIndicator color="#C8441A" /> : null}
                {filteredProducts.map((p) => {
                  const on = picked.includes(p.id);
                  const locked = !!p.on_sale;
                  return (
                    <Pressable key={p.id} accessibilityRole="checkbox" accessibilityState={{ checked: on, disabled: locked }} disabled={locked} onPress={() => setPicked((cur) => (on ? cur.filter((x) => x !== p.id) : [...cur, p.id]))} style={[s.productRow, locked && { opacity: 0.5 }]}>
                      <View style={[s.check, on && s.checkOn]}>{on ? <Ionicons name="checkmark" size={12} color="#FFFFFF" /> : null}</View>
                      <View style={s.productThumb}>{p.image ? <ProductThumb uri={p.image} style={StyleSheet.absoluteFillObject} /> : <Ionicons name="image-outline" size={14} color={s._muted} />}</View>
                      <View style={{ flex: 1, minWidth: 0 }}>
                        <Text style={s.productName} numberOfLines={1}>{p.name}</Text>
                        <Text style={[s.productPrice, locked && { color: "#C8441A" }]} numberOfLines={1}>{locked ? `Déjà en promotion · ${money(p.price, String(p.currency).toUpperCase() === "USD" ? "USD" : "CDF")}` : money(p.price, String(p.currency).toUpperCase() === "USD" ? "USD" : "CDF")}</Text>
                      </View>
                    </Pressable>
                  );
                })}
                {!loadingForm && products.length === 0 ? <Text style={s.hint}>Aucun produit en ligne dans la boutique.</Text> : null}
                {products.some((p) => p.on_sale) ? <Text style={s.hint}>Les produits déjà vendus à prix barré ne peuvent pas recevoir de coupon : pas de double réduction.</Text> : null}
              </>
            ) : null}
          </View>

          <Text style={s.step}>{automatic ? "4. Combien de temps ?" : "5. Combien de temps ?"}</Text>
          <View style={s.card}>
            <View style={s.chips}>
              {DURATIONS.map((d) => (
                <Pressable key={d.label} accessibilityRole="button" onPress={() => setDays(d.days)} style={[s.chip, days === d.days && s.chipOn]}>
                  <Text style={[s.chipText, days === d.days && s.chipTextOn]}>{d.label}</Text>
                </Pressable>
              ))}
            </View>
            <View style={[s.twoCols, { alignItems: "center" }]}>
              <Text style={[s.label, { flex: 1 }]}>Utilisations par client</Text>
              <TextInput value={perUser} onChangeText={(t) => setPerUser(t.replace(/\D/g, "").slice(0, 2))} keyboardType="number-pad" style={[s.input, { width: 64, textAlign: "center" }]} />
            </View>
          </View>

          {error ? <Text style={s.error}>{error}</Text> : null}
        </ScrollView>

        <View style={s.footer}>
          {problems.length ? <Text style={s.footerHint} numberOfLines={1}>{problems[0]}</Text> : null}
          <Pressable accessibilityRole="button" disabled={!!problems.length || saving} onPress={() => void submit()} style={[s.cta, (!!problems.length || saving) && { opacity: 0.45 }]}>
            {saving ? <ActivityIndicator color="#FFFFFF" /> : <Ionicons name="checkmark-circle-outline" size={16} color="#FFFFFF" />}
            <Text style={s.ctaText}>{saving ? "Activation…" : "Activer la promotion"}</Text>
          </Pressable>
        </View>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0A0A0A" : "#FFFFFF";
  const card = isDark ? "#161616" : "#F6F5F2";
  const border = isDark ? "rgba(255,255,255,0.09)" : "rgba(0,0,0,0.07)";
  const text = isDark ? "#FAFAFA" : "#141414";
  const muted = isDark ? "#A3A3A3" : "#6B6B6B";
  return StyleSheet.create({
    _text: text as any, _muted: muted as any,
    safe: { flex: 1, backgroundColor: bg },
    header: { flexDirection: "row", alignItems: "center", gap: 10, paddingHorizontal: 10, height: 50, borderBottomWidth: StyleSheet.hairlineWidth, borderBottomColor: border },
    iconBtn: { width: 32, height: 32, borderRadius: 16, alignItems: "center", justifyContent: "center", backgroundColor: card },
    headerTitle: { color: text, fontSize: 15.5, fontWeight: "900" },
    scroll: { padding: 12, gap: 8, paddingBottom: 30 },
    preview: { flexDirection: "row", alignItems: "center", gap: 12, padding: 12, borderRadius: 14, backgroundColor: "#141414" },
    previewBig: { color: "#FFFFFF", fontSize: 20, fontWeight: "900", minWidth: 64 },
    previewTitle: { color: "#FFFFFF", fontSize: 13.5, fontWeight: "900" },
    previewMeta: { color: "rgba(255,255,255,0.72)", fontSize: 11.5, lineHeight: 15 },
    step: { color: text, fontSize: 13, fontWeight: "900", marginTop: 6 },
    goalGrid: { flexDirection: "row", flexWrap: "wrap", gap: 8 },
    goal: { width: "48%", flexGrow: 1, gap: 3, padding: 10, borderRadius: 12, backgroundColor: card, borderWidth: 1, borderColor: border },
    goalOn: { borderColor: "#C8441A", backgroundColor: isDark ? "rgba(200,68,26,0.12)" : "rgba(200,68,26,0.06)" },
    goalTitle: { color: text, fontSize: 12.5, fontWeight: "900" },
    goalText: { color: muted, fontSize: 11, lineHeight: 14 },
    card: { gap: 8, padding: 10, borderRadius: 12, backgroundColor: card, borderWidth: 1, borderColor: border },
    segment: { flexDirection: "row", padding: 3, borderRadius: 10, backgroundColor: bg },
    segItem: { flex: 1, height: 30, borderRadius: 8, alignItems: "center", justifyContent: "center" },
    segOn: { backgroundColor: text },
    segText: { color: muted, fontSize: 12, fontWeight: "800" },
    segTextOn: { color: isDark ? "#141414" : "#FFFFFF" },
    inputRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    input: { minHeight: 38, borderRadius: 10, paddingHorizontal: 10, backgroundColor: bg, borderWidth: 1, borderColor: border, color: text, fontSize: 13.5, fontWeight: "700" },
    codeInput: { letterSpacing: 1, fontWeight: "900" },
    unit: { color: text, fontSize: 14, fontWeight: "900", minWidth: 24 },
    smallBtn: { width: 38, height: 38, borderRadius: 10, alignItems: "center", justifyContent: "center", backgroundColor: bg, borderWidth: 1, borderColor: border },
    chips: { flexDirection: "row", flexWrap: "wrap", gap: 6 },
    chip: { height: 30, paddingHorizontal: 12, borderRadius: 15, backgroundColor: bg, borderWidth: 1, borderColor: border, alignItems: "center", justifyContent: "center" },
    chipOn: { backgroundColor: "#C8441A", borderColor: "#C8441A" },
    chipText: { color: text, fontSize: 12, fontWeight: "800" },
    chipTextOn: { color: "#FFFFFF" },
    twoCols: { flexDirection: "row", gap: 8 },
    label: { color: text, fontSize: 12, fontWeight: "800" },
    hint: { color: muted, fontSize: 11.5, lineHeight: 15 },
    productRow: { flexDirection: "row", alignItems: "center", gap: 8, paddingVertical: 5 },
    productThumb: { width: 38, height: 38, borderRadius: 8, overflow: "hidden", backgroundColor: bg, alignItems: "center", justifyContent: "center" },
    check: { width: 18, height: 18, borderRadius: 5, borderWidth: 1.5, borderColor: muted, alignItems: "center", justifyContent: "center" },
    checkOn: { backgroundColor: "#C8441A", borderColor: "#C8441A" },
    productName: { color: text, fontSize: 12.5, fontWeight: "700" },
    productPrice: { color: muted, fontSize: 11.5, fontWeight: "700" },
    error: { color: "#B91C1C", fontSize: 12.5, fontWeight: "700" },
    footer: { gap: 6, paddingHorizontal: 12, paddingTop: 8, paddingBottom: 10, borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: border, backgroundColor: bg },
    footerHint: { color: muted, fontSize: 11.5, textAlign: "center" },
    cta: { height: 44, borderRadius: 22, backgroundColor: "#C8441A", flexDirection: "row", gap: 8, alignItems: "center", justifyContent: "center", paddingHorizontal: 20 },
    ctaText: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
    done: { flex: 1, alignItems: "center", justifyContent: "center", padding: 24, gap: 12 },
    doneMark: { width: 62, height: 62, borderRadius: 31, backgroundColor: "#15803D", alignItems: "center", justifyContent: "center" },
    doneTitle: { color: text, fontSize: 18, fontWeight: "900" },
    doneText: { color: muted, fontSize: 13, textAlign: "center", lineHeight: 19 },
    codeChip: { paddingHorizontal: 16, paddingVertical: 8, borderRadius: 10, borderWidth: 1.5, borderStyle: "dashed", borderColor: "#C8441A" },
    codeChipText: { color: text, fontSize: 18, fontWeight: "900", letterSpacing: 2 },
    linkText: { color: text, fontSize: 13, fontWeight: "800", textDecorationLine: "underline" },
  });
}
