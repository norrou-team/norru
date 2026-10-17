import React, { useCallback, useEffect, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import * as ImagePicker from "expo-image-picker";
import { ActivityIndicator, Pressable, StyleSheet, Text, View } from "react-native";

import { apiGetJson, apiPostJson, apiPostMultipart } from "../../api/http";
import { useAuth } from "../../auth/AuthContext";
import { useTheme } from "../../context/ThemeContext";

/**
 * Mise en ligne de la boutique : tant qu'elle n'est pas vérifiée, la boutique et ses produits restent invisibles.
 * Le vendeur voit chaque norme (logo, description, contact, 5 produits complets, livraison, pièce d'identité),
 * envoie sa pièce d'identité puis demande la vérification ; un administrateur la met en ligne.
 */
const PATH = "/nouru_/app/api_php/api_shop_verification.php";

type Check = { key: string; ok: boolean; title: string; detail: string; section: string; progress?: number };
type Status = { success?: boolean; error?: string; message?: string; online?: boolean; checks?: Check[]; done?: number; total?: number; ready?: boolean; status?: string; reject_reason?: string };

export default function ShopVerificationCard({ onNavigate }: { onNavigate?: (section: string) => void }) {
  const { sessionId } = useAuth();
  const { mode } = useTheme();
  const s = makeStyles(mode === "dark");
  const [state, setState] = useState<Status | null>(null);
  const [busy, setBusy] = useState<"upload" | "submit" | null>(null);
  const [note, setNote] = useState<string | null>(null);

  const load = useCallback(async () => {
    if (!sessionId) return;
    const res = await apiGetJson<Status>(`${PATH}?action=status`, { sessionId, timeoutMs: 10000 });
    if (res.ok && res.data?.success) setState(res.data);
  }, [sessionId]);
  useEffect(() => { void load(); }, [load]);

  if (!state || state.online) return null;
  const checks = state.checks ?? [];
  const pct = state.total ? Math.round(((state.done ?? 0) / state.total) * 100) : 0;
  const submitted = state.status === "submitted";

  const uploadId = async () => {
    const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!perm.granted) { setNote("Autorisez l'accès aux photos pour envoyer le document."); return; }
    const pick = await ImagePicker.launchImageLibraryAsync({ mediaTypes: "images", quality: 0.85 });
    if (pick.canceled || !pick.assets[0]) return;
    const a = pick.assets[0];
    const form = new FormData();
    form.append("action", "upload_id");
    form.append("file", { uri: a.uri, name: a.fileName || `piece-${Date.now()}.jpg`, type: a.mimeType || "image/jpeg" } as any);
    setBusy("upload");
    const res = await apiPostMultipart<Status>(PATH, form, { sessionId, timeoutMs: 30000 });
    setBusy(null);
    if (res.ok && res.data?.success) { setState(res.data); setNote("Pièce d'identité reçue."); }
    else setNote(res.ok ? res.data?.error || "Envoi impossible." : res.error);
  };

  const submit = async () => {
    setBusy("submit");
    const res = await apiPostJson<Status>(PATH, { action: "submit" }, { sessionId, timeoutMs: 12000 });
    setBusy(null);
    if (res.ok && res.data?.success) { setState(res.data); setNote(res.data.message || "Demande envoyée."); }
    else setNote(res.ok ? res.data?.error || "Demande impossible." : res.error);
  };

  return (
    <View style={s.card}>
      <View style={s.head}>
        <View style={s.headIcon}><Ionicons name={submitted ? "hourglass-outline" : "shield-checkmark-outline"} size={17} color="#FFFFFF" /></View>
        <View style={{ flex: 1 }}>
          <Text style={s.title}>{submitted ? "Vérification en cours" : "Mise en ligne de votre boutique"}</Text>
          <Text style={s.sub}>
            {submitted
              ? "L'équipe Nourú vérifie votre boutique. Elle sera visible dès son approbation."
              : "Votre boutique n'est pas encore visible. Remplissez ces normes, puis demandez la vérification."}
          </Text>
        </View>
        <Text style={s.pct}>{`${pct} %`}</Text>
      </View>
      <View style={s.track}><View style={[s.fill, { width: `${pct}%` }]} /></View>
      {state.status === "rejected" && state.reject_reason ? (
        <View style={s.reject}><Text style={s.rejectText}>{`À corriger : ${state.reject_reason}`}</Text></View>
      ) : null}

      {checks.map((c, i) => (
        <Pressable
          key={c.key}
          accessibilityRole="button"
          disabled={c.ok || (c.key !== "identity" && !onNavigate)}
          onPress={() => (c.key === "identity" ? void uploadId() : onNavigate?.(c.section))}
          style={[s.row, i > 0 && s.divider]}
        >
          <View style={[s.dot, c.ok && s.dotOk]}>{c.ok ? <Ionicons name="checkmark" size={12} color="#FFFFFF" /> : null}</View>
          <View style={{ flex: 1 }}>
            <Text style={[s.rowTitle, c.ok && s.rowTitleOk]}>{c.title}</Text>
            <Text style={s.rowDetail}>{c.detail}</Text>
          </View>
          {!c.ok ? (
            c.key === "identity"
              ? (busy === "upload" ? <ActivityIndicator color="#C8441A" /> : <Text style={s.link}>Envoyer</Text>)
              : onNavigate ? <Ionicons name="chevron-forward" size={15} color={s._muted} /> : null
          ) : null}
        </Pressable>
      ))}

      {note ? <Text style={s.note}>{note}</Text> : null}
      {!submitted ? (
        <Pressable accessibilityRole="button" disabled={!state.ready || busy === "submit"} onPress={() => void submit()} style={[s.cta, (!state.ready || busy === "submit") && { opacity: 0.45 }]}>
          {busy === "submit" ? <ActivityIndicator color="#FFFFFF" /> : null}
          <Text style={s.ctaText}>{state.ready ? "Demander la vérification" : `Encore ${(state.total ?? 0) - (state.done ?? 0)} point(s) à compléter`}</Text>
        </Pressable>
      ) : null}
    </View>
  );
}

function makeStyles(isDark: boolean) {
  const card = isDark ? "#181818" : "#FFFFFF";
  const border = isDark ? "rgba(255,255,255,0.09)" : "#E5E3DE";
  const text = isDark ? "#F5F5F4" : "#141414";
  const muted = isDark ? "rgba(255,255,255,0.58)" : "#6B6B6B";
  const surface = isDark ? "rgba(255,255,255,0.06)" : "#F1F0ED";
  return Object.assign(StyleSheet.create({
    card: { borderRadius: 16, borderWidth: 1.5, borderColor: "#C8441A", backgroundColor: card, padding: 14, gap: 10 },
    head: { flexDirection: "row", alignItems: "center", gap: 10 },
    headIcon: { width: 34, height: 34, borderRadius: 17, backgroundColor: "#C8441A", alignItems: "center", justifyContent: "center" },
    title: { color: text, fontSize: 14.5, fontWeight: "900" },
    sub: { color: muted, fontSize: 11.5, lineHeight: 16, marginTop: 1 },
    pct: { color: "#C8441A", fontSize: 15, fontWeight: "900" },
    track: { height: 5, borderRadius: 3, backgroundColor: surface, overflow: "hidden" },
    fill: { height: 5, borderRadius: 3, backgroundColor: "#C8441A" },
    reject: { borderRadius: 10, padding: 10, backgroundColor: isDark ? "rgba(185,28,28,0.18)" : "#FBECEC" },
    rejectText: { color: "#B91C1C", fontSize: 12, fontWeight: "700" },
    row: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 8 },
    divider: { borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: border },
    dot: { width: 20, height: 20, borderRadius: 10, borderWidth: 1.5, borderColor: muted, alignItems: "center", justifyContent: "center" },
    dotOk: { backgroundColor: "#15803D", borderColor: "#15803D" },
    rowTitle: { color: text, fontSize: 12.5, fontWeight: "800" },
    rowTitleOk: { color: muted },
    rowDetail: { color: muted, fontSize: 11, lineHeight: 15 },
    link: { color: "#C8441A", fontSize: 12, fontWeight: "900" },
    note: { color: text, fontSize: 12, fontWeight: "700" },
    cta: { height: 42, borderRadius: 21, backgroundColor: "#C8441A", flexDirection: "row", gap: 8, alignItems: "center", justifyContent: "center" },
    ctaText: { color: "#FFFFFF", fontSize: 13.5, fontWeight: "900" },
  }), { _muted: muted });
}
