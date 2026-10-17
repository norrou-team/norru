import React, { useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { ActivityIndicator, Image, Pressable, ScrollView, StyleSheet, Text, TextInput, View } from "react-native";

import { apiPostJson } from "../../../api/http";
import type { LiveCommerceProduct } from "../../../api/liveCommerce";

const PATH = "/nouru_/app/api_php/api_live_commerce.php";

export type CouponPanelProduct = { id: number; name: string; image: string; price: string; couponCode?: string; coupon?: LiveCommerceProduct["coupon"] };

/**
 * Coupons du live : le vendeur crée un vrai coupon (pourcentage ou montant fixe) sur un produit ou sur tous
 * les produits du live. Il est annoncé dans le chat, affiché sur le produit chez les spectateurs et appliqué
 * au panier. Un code tapé à la main n'existe plus : le serveur crée le coupon.
 */
export default function LiveCouponPanel({ liveId, sessionId, products, maxHeight, onProducts }: {
  liveId: number;
  sessionId?: string | null;
  products: CouponPanelProduct[];
  maxHeight: number;
  onProducts: (apiProducts: LiveCommerceProduct[]) => void;
}) {
  const [scope, setScope] = useState<"product" | "all">("all");
  const [productId, setProductId] = useState<number | null>(null);
  const [type, setType] = useState<"percentage" | "fixed">("percentage");
  const [value, setValue] = useState("10");
  const [hours, setHours] = useState(24);
  const [code, setCode] = useState("");
  const [busy, setBusy] = useState(false);
  const [note, setNote] = useState<{ ok: boolean; text: string } | null>(null);

  // Coupons réels en place (un code inventé n'a pas d'objet « coupon »).
  const active = useMemo(() => {
    const map = new Map<string, { code: string; label: string; products: string[] }>();
    for (const p of products) {
      if (!p.coupon) continue;
      const cur = map.get(p.coupon.code) ?? { code: p.coupon.code, label: p.coupon.label, products: [] };
      cur.products.push(p.name);
      map.set(p.coupon.code, cur);
    }
    return Array.from(map.values());
  }, [products]);
  const orphanCodes = products.filter((p) => p.couponCode && !p.coupon);

  const num = Number(String(value).replace(",", ".")) || 0;
  const invalid = num <= 0 || (type === "percentage" && num > 90) || (scope === "product" && !productId);

  const create = async () => {
    if (invalid) return;
    setBusy(true);
    setNote(null);
    const res = await apiPostJson<{ success?: boolean; error?: string; coupon?: { code: string; label: string; products: number }; products?: LiveCommerceProduct[] }>(
      PATH,
      { action: "create_live_coupon", live_id: liveId, scope, product_id: productId ?? undefined, discount_type: type, discount_value: num, hours, code: code.trim() || undefined },
      { sessionId, timeoutMs: 12000 }
    );
    setBusy(false);
    if (res.ok && res.data?.success && res.data.coupon) {
      setNote({ ok: true, text: `Coupon ${res.data.coupon.code} (${res.data.coupon.label}) actif sur ${res.data.coupon.products} produit${res.data.coupon.products > 1 ? "s" : ""}, annoncé dans le chat.` });
      setCode("");
      if (res.data.products) onProducts(res.data.products);
    } else setNote({ ok: false, text: res.ok ? res.data?.error || "Création impossible." : res.error });
  };

  const remove = async (couponCode: string) => {
    const res = await apiPostJson<{ success?: boolean; products?: LiveCommerceProduct[] }>(PATH, { action: "remove_live_coupon", live_id: liveId, code: couponCode }, { sessionId, timeoutMs: 10000 });
    if (res.ok && res.data?.success && res.data.products) onProducts(res.data.products);
  };

  return (
    <ScrollView style={{ maxHeight }} contentContainerStyle={{ gap: 10, paddingBottom: 6 }} keyboardShouldPersistTaps="handled">
      {active.length > 0 ? (
        <View style={st.box}>
          <Text style={st.label}>Coupons actifs</Text>
          {active.map((c) => (
            <View key={c.code} style={st.activeRow}>
              <View style={st.codePill}><Text style={st.codeText}>{c.code}</Text></View>
              <View style={{ flex: 1 }}>
                <Text style={st.activeLabel}>{c.label}</Text>
                <Text style={st.muted} numberOfLines={1}>{c.products.join(", ")}</Text>
              </View>
              <Pressable accessibilityRole="button" onPress={() => void remove(c.code)} hitSlop={6} style={st.removeBtn}>
                <Ionicons name="close" size={14} color="#FFFFFF" />
              </Pressable>
            </View>
          ))}
        </View>
      ) : null}
      {orphanCodes.length > 0 ? (
        <Text style={st.warn}>{`${orphanCodes.length} produit(s) affichaient un code qui n'existe pas (${Array.from(new Set(orphanCodes.map((p) => p.couponCode))).join(", ")}) : il n'était pas accepté au paiement. Créez un vrai coupon ci-dessous.`}</Text>
      ) : null}

      <View style={st.box}>
        <Text style={st.label}>Nouveau coupon</Text>
        <View style={st.segment}>
          {(["all", "product"] as const).map((k) => (
            <Pressable key={k} accessibilityRole="button" onPress={() => setScope(k)} style={[st.seg, scope === k && st.segOn]}>
              <Text style={[st.segText, scope === k && st.segTextOn]}>{k === "all" ? "Tout le live" : "Un produit"}</Text>
            </Pressable>
          ))}
        </View>
        {scope === "product" ? (
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8 }}>
            {products.map((p) => (
              <Pressable key={p.id} accessibilityRole="button" onPress={() => setProductId(p.id)} style={[st.prod, productId === p.id && st.prodOn]}>
                <Image source={{ uri: p.image }} style={st.prodImg} />
                <Text style={st.prodName} numberOfLines={1}>{p.name}</Text>
                <Text style={st.muted}>{p.price}</Text>
              </Pressable>
            ))}
          </ScrollView>
        ) : null}

        <View style={st.segment}>
          {(["percentage", "fixed"] as const).map((k) => (
            <Pressable key={k} accessibilityRole="button" onPress={() => { setType(k); setValue(k === "percentage" ? "10" : ""); }} style={[st.seg, type === k && st.segOn]}>
              <Text style={[st.segText, type === k && st.segTextOn]}>{k === "percentage" ? "Pourcentage" : "Montant fixe"}</Text>
            </Pressable>
          ))}
        </View>
        {type === "percentage" ? (
          <View style={st.chips}>
            {[5, 10, 15, 20, 30, 50].map((v) => (
              <Pressable key={v} accessibilityRole="button" onPress={() => setValue(String(v))} style={[st.chip, num === v && st.chipOn]}>
                <Text style={[st.chipText, num === v && st.segTextOn]}>{`-${v} %`}</Text>
              </Pressable>
            ))}
          </View>
        ) : null}
        <View style={{ flexDirection: "row", gap: 8 }}>
          <TextInput value={value} onChangeText={setValue} keyboardType="decimal-pad" placeholder={type === "percentage" ? "%" : "Montant (devise du produit)"} placeholderTextColor="#8A8A8A" style={[st.input, { flex: 1 }]} />
          <TextInput value={code} onChangeText={(v) => setCode(v.toUpperCase().replace(/[^A-Z0-9]/g, ""))} placeholder="Code (auto)" placeholderTextColor="#8A8A8A" autoCapitalize="characters" maxLength={20} style={[st.input, { flex: 1 }]} />
        </View>
        <View style={st.chips}>
          {[2, 6, 24, 72].map((h) => (
            <Pressable key={h} accessibilityRole="button" onPress={() => setHours(h)} style={[st.chip, hours === h && st.chipOn]}>
              <Text style={[st.chipText, hours === h && st.segTextOn]}>{h < 24 ? `${h} h` : `${h / 24} j`}</Text>
            </Pressable>
          ))}
        </View>
        {note ? <Text style={note.ok ? st.ok : st.warn}>{note.text}</Text> : null}
        <Pressable accessibilityRole="button" disabled={busy || invalid} onPress={() => void create()} style={[st.cta, (busy || invalid) && { opacity: 0.45 }]}>
          {busy ? <ActivityIndicator color="#FFFFFF" /> : <Ionicons name="ticket-outline" size={15} color="#FFFFFF" />}
          <Text style={st.ctaText}>{scope === "product" && !productId ? "Choisissez un produit" : "Créer et annoncer le coupon"}</Text>
        </Pressable>
      </View>
    </ScrollView>
  );
}

const st = StyleSheet.create({
  box: { backgroundColor: "rgba(255,255,255,0.06)", borderRadius: 14, padding: 12, gap: 9 },
  label: { color: "#FFFFFF", fontSize: 12.5, fontWeight: "900" },
  muted: { color: "rgba(255,255,255,0.6)", fontSize: 11 },
  warn: { color: "#FCA5A5", fontSize: 11.5, lineHeight: 16 },
  ok: { color: "#86EFAC", fontSize: 11.5, lineHeight: 16 },
  activeRow: { flexDirection: "row", alignItems: "center", gap: 10 },
  codePill: { backgroundColor: "#C8441A", borderRadius: 8, paddingHorizontal: 8, paddingVertical: 4 },
  codeText: { color: "#FFFFFF", fontSize: 12, fontWeight: "900", letterSpacing: 0.5 },
  activeLabel: { color: "#FFFFFF", fontSize: 13, fontWeight: "900" },
  removeBtn: { width: 28, height: 28, borderRadius: 14, backgroundColor: "rgba(255,255,255,0.14)", alignItems: "center", justifyContent: "center" },
  segment: { flexDirection: "row", backgroundColor: "rgba(255,255,255,0.08)", borderRadius: 11, padding: 3 },
  seg: { flex: 1, height: 32, borderRadius: 8, alignItems: "center", justifyContent: "center" },
  segOn: { backgroundColor: "#FFFFFF" },
  segText: { color: "#FFFFFF", fontSize: 12, fontWeight: "800" },
  segTextOn: { color: "#141414" },
  chips: { flexDirection: "row", flexWrap: "wrap", gap: 6 },
  chip: { height: 30, paddingHorizontal: 12, borderRadius: 15, borderWidth: 1, borderColor: "rgba(255,255,255,0.22)", alignItems: "center", justifyContent: "center" },
  chipOn: { backgroundColor: "#FFFFFF", borderColor: "#FFFFFF" },
  chipText: { color: "#FFFFFF", fontSize: 12, fontWeight: "800" },
  input: { height: 40, borderRadius: 10, backgroundColor: "rgba(255,255,255,0.08)", color: "#FFFFFF", paddingHorizontal: 11, fontSize: 13.5 },
  prod: { width: 96, borderRadius: 10, padding: 5, borderWidth: 1.5, borderColor: "transparent", gap: 2 },
  prodOn: { borderColor: "#C8441A" },
  prodImg: { width: 84, height: 84, borderRadius: 8, backgroundColor: "rgba(255,255,255,0.1)" },
  prodName: { color: "#FFFFFF", fontSize: 11, fontWeight: "700" },
  cta: { flexDirection: "row", gap: 8, height: 44, borderRadius: 22, backgroundColor: "#C8441A", alignItems: "center", justifyContent: "center" },
  ctaText: { color: "#FFFFFF", fontSize: 13.5, fontWeight: "900" },
});
