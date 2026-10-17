import React, { useCallback, useEffect, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { ActivityIndicator, Alert, Linking, Pressable, StyleSheet, Text, TextInput, View } from "react-native";

import { apiGetJson, apiPostJson } from "../api/http";
import { apiUrl } from "../config/api";
import { useAuth } from "../auth/AuthContext";

/**
 * Administration : boutiques en attente. Une boutique n'est mise en ligne qu'ici, et seulement si toutes ses
 * normes sont remplies (le serveur le revérifie). Un refus exige un motif, affiché au vendeur.
 */
const PATH = "/nouru_/app/api_php/api_shop_verification.php";
type Check = { key: string; ok: boolean; title: string; detail: string };
type Shop = { boutique_id: number; name: string; checks: Check[]; done: number; total: number; ready: boolean; status: string; reject_reason?: string; submitted_at?: string };

export default function AdminShopVerification() {
  const { sessionId } = useAuth();
  const [shops, setShops] = useState<Shop[] | null>(null);
  const [busy, setBusy] = useState<number | null>(null);
  const [reason, setReason] = useState<Record<number, string>>({});
  const [error, setError] = useState<string | null>(null);

  const load = useCallback(async () => {
    const res = await apiGetJson<{ success?: boolean; error?: string; shops?: Shop[] }>(`${PATH}?action=admin_list`, { sessionId, timeoutMs: 12000 });
    if (res.ok && res.data?.success) { setShops(res.data.shops ?? []); setError(null); }
    else setError(res.ok ? res.data?.error || "Liste indisponible." : res.error);
  }, [sessionId]);
  useEffect(() => { void load(); }, [load]);

  const act = async (shop: Shop, action: "approve" | "reject") => {
    if (action === "reject" && !(reason[shop.boutique_id] || "").trim()) { Alert.alert("Motif requis", "Indiquez ce que le vendeur doit corriger."); return; }
    setBusy(shop.boutique_id);
    const res = await apiPostJson<{ success?: boolean; error?: string }>(PATH, { action, boutique_id: shop.boutique_id, reason: reason[shop.boutique_id] || "" }, { sessionId, timeoutMs: 12000 });
    setBusy(null);
    if (!res.ok || !res.data?.success) Alert.alert("Vérification", res.ok ? res.data?.error || "Action impossible." : res.error);
    void load();
  };

  return (
    <View style={s.card}>
      <View style={s.head}>
        <Ionicons name="shield-checkmark-outline" size={16} color="#C8441A" />
        <Text style={s.title}>Boutiques à vérifier</Text>
        <Text style={s.count}>{shops ? shops.length : ""}</Text>
      </View>
      {!shops && !error ? <ActivityIndicator color="#C8441A" /> : null}
      {error ? <Text style={s.error}>{error}</Text> : null}
      {shops && shops.length === 0 ? <Text style={s.muted}>Aucune boutique en attente.</Text> : null}
      {(shops ?? []).map((shop) => (
        <View key={shop.boutique_id} style={s.shop}>
          <View style={s.shopHead}>
            <Text style={s.shopName}>{shop.name}</Text>
            <Text style={[s.badge, shop.status === "submitted" && s.badgeOn]}>{shop.status === "submitted" ? "Demande envoyée" : shop.status === "rejected" ? "Refusée" : "En préparation"}</Text>
            <Text style={s.progress}>{`${shop.done}/${shop.total}`}</Text>
          </View>
          {shop.checks.map((c) => (
            <Text key={c.key} style={[s.check, c.ok ? s.ok : s.ko]}>{`${c.ok ? "✓" : "✗"} ${c.title} — ${c.detail}`}</Text>
          ))}
          {shop.checks.find((c) => c.key === "identity")?.ok ? (
            <Pressable onPress={() => void Linking.openURL(`${apiUrl(PATH)}?action=admin_document&boutique_id=${shop.boutique_id}&session_id=${encodeURIComponent(sessionId || "")}`)}>
              <Text style={s.link}>Voir la pièce d'identité</Text>
            </Pressable>
          ) : null}
          <TextInput value={reason[shop.boutique_id] || ""} onChangeText={(v) => setReason((r) => ({ ...r, [shop.boutique_id]: v }))} placeholder="Motif en cas de refus" placeholderTextColor="#94A3B8" style={s.input} />
          <View style={s.actions}>
            <Pressable disabled={busy === shop.boutique_id} onPress={() => void act(shop, "reject")} style={[s.btn, s.btnGhost]}><Text style={s.btnGhostText}>Refuser</Text></Pressable>
            <Pressable disabled={!shop.ready || busy === shop.boutique_id} onPress={() => void act(shop, "approve")} style={[s.btn, (!shop.ready || busy === shop.boutique_id) && { opacity: 0.4 }]}>
              {busy === shop.boutique_id ? <ActivityIndicator color="#FFFFFF" /> : <Text style={s.btnText}>{shop.ready ? "Approuver et mettre en ligne" : "Normes incomplètes"}</Text>}
            </Pressable>
          </View>
        </View>
      ))}
    </View>
  );
}

const s = StyleSheet.create({
  card: { backgroundColor: "#0F172A", borderRadius: 12, borderWidth: 1, borderColor: "rgba(200,68,26,0.45)", padding: 12, gap: 8, marginBottom: 12 },
  head: { flexDirection: "row", alignItems: "center", gap: 6 },
  title: { flex: 1, color: "#F8FAFC", fontSize: 13, fontWeight: "900" },
  count: { color: "#C8441A", fontSize: 13, fontWeight: "900" },
  muted: { color: "#94A3B8", fontSize: 11.5 },
  error: { color: "#FCA5A5", fontSize: 11.5 },
  shop: { borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: "rgba(255,255,255,0.1)", paddingTop: 8, gap: 3 },
  shopHead: { flexDirection: "row", alignItems: "center", gap: 6 },
  shopName: { flex: 1, color: "#F8FAFC", fontSize: 12.5, fontWeight: "800" },
  badge: { color: "#94A3B8", fontSize: 10, fontWeight: "800" },
  badgeOn: { color: "#FDBA9B" },
  progress: { color: "#F8FAFC", fontSize: 11, fontWeight: "900" },
  check: { fontSize: 10.5, lineHeight: 15 },
  ok: { color: "#86EFAC" },
  ko: { color: "#FCA5A5" },
  link: { color: "#FDBA9B", fontSize: 11, fontWeight: "800", textDecorationLine: "underline" },
  input: { height: 32, borderRadius: 8, paddingHorizontal: 9, backgroundColor: "rgba(255,255,255,0.06)", color: "#F8FAFC", fontSize: 11.5 },
  actions: { flexDirection: "row", gap: 6, marginTop: 2 },
  btn: { flex: 1, height: 32, borderRadius: 16, backgroundColor: "#C8441A", alignItems: "center", justifyContent: "center" },
  btnText: { color: "#FFFFFF", fontSize: 11.5, fontWeight: "900" },
  btnGhost: { flex: 0.6, backgroundColor: "transparent", borderWidth: 1, borderColor: "rgba(255,255,255,0.25)" },
  btnGhostText: { color: "#F8FAFC", fontSize: 11.5, fontWeight: "800" },
});
