import React, { useEffect, useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { ActivityIndicator, Alert, Pressable, ScrollView, StyleSheet, Text, TextInput, View } from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";

import { useAuth } from "../../auth/AuthContext";
import { useTheme } from "../../context/ThemeContext";
import { fetchVendorMarketing, sendVendorAudienceMessage } from "../../api/vendorAdmin";

type Props = { onClose: () => void };
type Audience = "followers" | "new_users" | "birthdays";

/**
 * Diffuser une annonce : envoie un VRAI message (messagerie Nourú) à une audience de la boutique.
 * Avant : formulaire de façade (chiffres inventés, rien n'était envoyé).
 */
const TEMPLATES: Array<{ key: string; icon: keyof typeof Ionicons.glyphMap; title: string; body: string }> = [
  { key: "promo", icon: "pricetag-outline", title: "Promotion", body: "Nouvelle promotion dans notre boutique : profitez-en avant la fin du stock." },
  { key: "new", icon: "sparkles-outline", title: "Nouveautés", body: "De nouveaux articles viennent d'arriver. Venez les découvrir dans la boutique." },
  { key: "restock", icon: "cube-outline", title: "Retour en stock", body: "Les articles que vous aimez sont de retour en stock." },
  { key: "live", icon: "videocam-outline", title: "Live à venir", body: "Nous passons en live bientôt : offres réservées aux spectateurs." },
];

const AUDIENCES: Array<{ id: Audience; label: string; sub: string; icon: keyof typeof Ionicons.glyphMap }> = [
  { id: "followers", label: "Mes abonnés", sub: "Tous les clients qui suivent la boutique", icon: "people-outline" },
  { id: "new_users", label: "Nouveaux clients", sub: "Clients récemment inscrits sur Nourú", icon: "person-add-outline" },
  { id: "birthdays", label: "Anniversaires du jour", sub: "Clients dont c'est l'anniversaire aujourd'hui", icon: "gift-outline" },
];

export default function AnnouncementScreen({ onClose }: Props) {
  const { mode } = useTheme();
  const { sessionId, user } = useAuth();
  const boutiqueId = Number(user?.boutique_id) || null;
  const s = useMemo(() => makeStyles(mode === "dark"), [mode]);
  const [title, setTitle] = useState("");
  const [body, setBody] = useState("");
  const [audience, setAudience] = useState<Audience>("followers");
  const [followers, setFollowers] = useState<number | null>(null);
  const [sending, setSending] = useState(false);
  const [result, setResult] = useState<string | null>(null);

  useEffect(() => {
    if (!sessionId) return;
    void fetchVendorMarketing({ sessionId, boutiqueId }).then((res) => {
      if (res.ok && res.data?.success && res.data.marketing) setFollowers(res.data.marketing.stats.followers);
    });
  }, [boutiqueId, sessionId]);

  const message = [title.trim(), body.trim()].filter(Boolean).join("\n\n");

  const send = () => {
    if (!sessionId || !message || sending) return;
    const target = AUDIENCES.find((a) => a.id === audience)!;
    Alert.alert("Envoyer l'annonce ?", `Elle sera envoyée en message à : ${target.label}${audience === "followers" && followers != null ? ` (${followers})` : ""}.`, [
      { text: "Annuler", style: "cancel" },
      {
        text: "Envoyer",
        onPress: async () => {
          setSending(true);
          setResult(null);
          const res = await sendVendorAudienceMessage(audience, message, { sessionId, boutiqueId });
          setSending(false);
          if (res.ok && res.data?.success) {
            const sent = Number(res.data.sent ?? 0);
            setResult(sent > 0 ? `Annonce envoyée à ${sent} personne${sent > 1 ? "s" : ""}.` : "Personne dans cette audience pour le moment.");
            if (sent > 0) { setTitle(""); setBody(""); }
          } else {
            setResult(res.ok ? res.data?.error === "message_too_long" ? "Message trop long (2 000 caractères au plus)." : "Envoi impossible. Réessayez." : res.error);
          }
        },
      },
    ]);
  };

  return (
    <SafeAreaView edges={["top", "left", "right"]} style={s.safe}>
      <View style={s.header}>
        <Pressable accessibilityRole="button" accessibilityLabel="Retour" onPress={onClose} style={s.iconBtn}>
          <Ionicons name="chevron-back" size={18} color={s._text} />
        </Pressable>
        <View style={{ flex: 1 }}>
          <Text style={s.headerTitle}>Diffuser une annonce</Text>
          <Text style={s.headerSub}>{followers != null ? `${followers} abonné${followers > 1 ? "s" : ""}` : "Message à vos clients"}</Text>
        </View>
      </View>

      <ScrollView style={{ flex: 1 }} contentContainerStyle={{ padding: 12, gap: 10, paddingBottom: 60 }} keyboardShouldPersistTaps="handled" showsVerticalScrollIndicator={false}>
        <View style={s.info}>
          <Ionicons name="information-circle-outline" size={16} color={s._text} />
          <Text style={s.infoText}>L'annonce arrive comme un message de votre boutique dans la messagerie Nourú de chaque client choisi. Ils peuvent vous répondre directement.</Text>
        </View>

        <Text style={s.section}>MODÈLES</Text>
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8 }}>
          {TEMPLATES.map((t) => (
            <Pressable key={t.key} accessibilityRole="button" onPress={() => { setTitle(t.title); setBody(t.body); }} style={s.template}>
              <Ionicons name={t.icon} size={16} color={s._text} />
              <Text style={s.templateTitle}>{t.title}</Text>
            </Pressable>
          ))}
        </ScrollView>

        <View style={s.card}>
          <Text style={s.cardTitle}>Message</Text>
          <TextInput value={title} onChangeText={setTitle} placeholder="Titre (facultatif)" placeholderTextColor={s._muted} maxLength={80} style={s.input} />
          <TextInput value={body} onChangeText={setBody} placeholder="Votre annonce" placeholderTextColor={s._muted} multiline maxLength={1800} style={[s.input, { minHeight: 96, textAlignVertical: "top", paddingTop: 10 }]} />
          <Text style={s.muted}>{`${message.length}/2000 caractères`}</Text>
        </View>

        <View style={s.card}>
          <Text style={s.cardTitle}>À qui ?</Text>
          {AUDIENCES.map((a) => {
            const on = audience === a.id;
            return (
              <Pressable key={a.id} accessibilityRole="radio" accessibilityState={{ selected: on }} onPress={() => setAudience(a.id)} style={[s.audience, on && s.audienceOn]}>
                <Ionicons name={a.icon} size={16} color={on ? "#C8441A" : s._muted} />
                <View style={{ flex: 1 }}>
                  <Text style={[s.audienceLabel, on && { color: "#C8441A" }]}>{a.label}{a.id === "followers" && followers != null ? ` · ${followers}` : ""}</Text>
                  <Text style={s.muted}>{a.sub}</Text>
                </View>
                <View style={[s.radio, on && s.radioOn]}>{on ? <View style={s.radioDot} /> : null}</View>
              </Pressable>
            );
          })}
        </View>

        {result ? <View style={s.result}><Text style={s.resultText}>{result}</Text></View> : null}

        <Pressable accessibilityRole="button" disabled={!message || sending} onPress={send} style={[s.cta, (!message || sending) && { opacity: 0.5 }]}>
          {sending ? <ActivityIndicator color="#FFFFFF" /> : <Ionicons name="send" size={15} color="#FFFFFF" />}
          <Text style={s.ctaText}>{sending ? "Envoi…" : "Envoyer l'annonce"}</Text>
        </Pressable>
      </ScrollView>
    </SafeAreaView>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0A0A0A" : "#FFFFFF";
  const card = isDark ? "#161616" : "#F6F6F4";
  const border = isDark ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.08)";
  const text = isDark ? "#FAFAFA" : "#141414";
  const muted = isDark ? "#A3A3A3" : "#6B6B6B";
  return StyleSheet.create({
    _text: text as any, _muted: muted as any,
    safe: { flex: 1, backgroundColor: bg },
    header: { flexDirection: "row", alignItems: "center", gap: 10, paddingHorizontal: 10, paddingVertical: 8, borderBottomWidth: StyleSheet.hairlineWidth, borderBottomColor: border },
    iconBtn: { width: 32, height: 32, borderRadius: 16, alignItems: "center", justifyContent: "center", backgroundColor: card },
    headerTitle: { color: text, fontSize: 15, fontWeight: "900" },
    headerSub: { color: muted, fontSize: 11.5 },
    info: { flexDirection: "row", gap: 8, padding: 10, borderRadius: 12, backgroundColor: card, borderWidth: 1, borderColor: border },
    infoText: { flex: 1, color: text, fontSize: 12, lineHeight: 17 },
    section: { color: muted, fontSize: 10.5, fontWeight: "900", letterSpacing: 1, marginTop: 2 },
    template: { flexDirection: "row", alignItems: "center", gap: 6, height: 34, paddingHorizontal: 12, borderRadius: 17, backgroundColor: card, borderWidth: 1, borderColor: border },
    templateTitle: { color: text, fontSize: 12.5, fontWeight: "800" },
    card: { backgroundColor: card, borderRadius: 14, padding: 12, borderWidth: 1, borderColor: border, gap: 8 },
    cardTitle: { color: text, fontSize: 13.5, fontWeight: "900" },
    input: { color: text, fontSize: 13.5, backgroundColor: bg, borderRadius: 10, paddingHorizontal: 11, minHeight: 40, borderWidth: 1, borderColor: border },
    muted: { color: muted, fontSize: 11.5 },
    audience: { flexDirection: "row", alignItems: "center", gap: 10, padding: 9, borderRadius: 10, borderWidth: 1, borderColor: "transparent" },
    audienceOn: { borderColor: "rgba(200,68,26,0.5)", backgroundColor: "rgba(200,68,26,0.06)" },
    audienceLabel: { color: text, fontSize: 13, fontWeight: "800" },
    radio: { width: 18, height: 18, borderRadius: 9, borderWidth: 2, borderColor: muted, alignItems: "center", justifyContent: "center" },
    radioOn: { borderColor: "#C8441A" },
    radioDot: { width: 8, height: 8, borderRadius: 4, backgroundColor: "#C8441A" },
    result: { padding: 10, borderRadius: 10, backgroundColor: "rgba(21,128,61,0.12)" },
    resultText: { color: text, fontSize: 12.5, fontWeight: "700" },
    cta: { height: 46, borderRadius: 23, backgroundColor: "#C8441A", flexDirection: "row", gap: 8, alignItems: "center", justifyContent: "center" },
    ctaText: { color: "#FFFFFF", fontSize: 14.5, fontWeight: "900" },
  });
}
