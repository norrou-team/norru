import React, { useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";
import { Pressable, ScrollView, StyleSheet, Text, TextInput, View } from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";

import { useTheme } from "../../context/ThemeContext";

type Props = { onClose: () => void };

type Channel = {
  id: string;
  icon: keyof typeof import("@expo/vector-icons/build/Ionicons").default.glyphMap;
  title: string;
  subtitle: string;
  badge?: string;
  accent: [string, string];
};

const CHANNELS: Channel[] = [
  { id: "live", icon: "chatbubbles", title: "Chat en direct", subtitle: "Réponse moyenne 38 sec · disponible 24/7", badge: "EN LIGNE", accent: ["#22C55E", "#16A34A"] },
  { id: "phone", icon: "call", title: "Ligne prioritaire vendeur", subtitle: "+33 1 84 80 25 90 · sans attente", accent: ["#7C3AED", "#A855F7"] },
  { id: "mail", icon: "mail", title: "Email premium", subtitle: "support@nouru.io · SLA 2h ouvrées", accent: ["#3B82F6", "#0EA5E9"] },
  { id: "expert", icon: "person", title: "Expert dédié", subtitle: "Coach business 1:1 · sur rendez-vous", badge: "VIP", accent: ["#F59E0B", "#D97706"] },
];

const FAQ = [
  { q: "Comment booster mes ventes en 7 jours ?", a: "Activez Live Shopping + 2 promos flash + push notification fidélité." },
  { q: "Délai de versement des paiements ?", a: "J+2 ouvré sur compte vérifié, J+0 pour partenaires VIP." },
  { q: "Mes commissions vendeur ?", a: "À partir de 4,9% dégressives selon le volume mensuel." },
  { q: "Litige client ?", a: "Médiation Nourú gratuite sous 24h, remboursement protégé jusqu'à 2 000€." },
];

export default function SupportScreen({ onClose }: Props) {
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);
  const [msg, setMsg] = useState("");
  const [openFaq, setOpenFaq] = useState<number | null>(0);

  return (
    <SafeAreaView edges={["top", "left", "right"]} style={styles.safe}>
      <View style={styles.header}>
        <Pressable accessibilityRole="button" onPress={onClose} style={styles.iconBtn}>
          <Ionicons name="chevron-back" size={18} color={styles._text} />
        </Pressable>
        <Text style={styles.headerTitle}>Support Vendeur</Text>
        <View style={styles.statusPill}>
          <View style={styles.statusDot} />
          <Text style={styles.statusText}>OPÉRATIONNEL</Text>
        </View>
      </View>

      <ScrollView style={{ flex: 1 }} contentContainerStyle={{ padding: 12, gap: 12, paddingBottom: 40 }} showsVerticalScrollIndicator={false}>
        <LinearGradient colors={["#7C3AED", "#A855F7", "#EC4899"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.hero}>
          <View style={styles.heroBadge}><Ionicons name="shield-checkmark" size={14} color="#FACC15" /></View>
          <Text style={styles.heroEyebrow}>SUPPORT PREMIUM 24/7</Text>
          <Text style={styles.heroTitle}>Une équipe humaine pour propulser votre boutique</Text>
          <Text style={styles.heroSub}>Réponse moyenne sous 38 sec · 98,7% de satisfaction · Conseillers certifiés e-commerce</Text>
          <View style={styles.heroStats}>
            <Stat value="38s" label="Réponse" />
            <Stat value="98,7%" label="Satisfaction" />
            <Stat value="24/7" label="Disponible" />
          </View>
        </LinearGradient>

        <Text style={styles.sectionLabel}>CANAUX DE CONTACT</Text>
        {CHANNELS.map((c) => (
          <Pressable key={c.id} accessibilityRole="button" style={styles.channelRow}>
            <LinearGradient colors={c.accent} style={styles.channelIcon} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }}>
              <Ionicons name={c.icon as any} size={18} color="#FFFFFF" />
            </LinearGradient>
            <View style={{ flex: 1 }}>
              <View style={styles.row}>
                <Text style={styles.channelTitle}>{c.title}</Text>
                {c.badge ? <View style={styles.smallBadge}><Text style={styles.smallBadgeText}>{c.badge}</Text></View> : null}
              </View>
              <Text style={styles.channelSub}>{c.subtitle}</Text>
            </View>
            <Ionicons name="chevron-forward" size={16} color={styles._muted} />
          </Pressable>
        ))}

        <View style={styles.card}>
          <Text style={styles.cardTitle}>Décrivez votre demande</Text>
          <TextInput
            value={msg}
            onChangeText={setMsg}
            placeholder="Bonjour, j'ai besoin d'aide pour..."
            placeholderTextColor={styles._muted}
            multiline
            style={styles.input}
          />
          <View style={styles.tagsRow}>
            {["Paiement", "Livraison", "Produit", "Compte", "Promo"].map((t) => (
              <View key={t} style={styles.tag}><Text style={styles.tagText}>{t}</Text></View>
            ))}
          </View>
          <Pressable accessibilityRole="button" style={styles.cta}>
            <LinearGradient colors={["#7C3AED", "#A855F7"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 0 }} style={styles.ctaGrad}>
              <Ionicons name="send" size={14} color="#FFFFFF" />
              <Text style={styles.ctaText}>Envoyer au support prioritaire</Text>
            </LinearGradient>
          </Pressable>
        </View>

        <Text style={styles.sectionLabel}>QUESTIONS FRÉQUENTES</Text>
        {FAQ.map((f, i) => (
          <Pressable key={i} accessibilityRole="button" onPress={() => setOpenFaq(openFaq === i ? null : i)} style={styles.faqRow}>
            <View style={styles.row}>
              <Text style={[styles.faqQ, { flex: 1 }]}>{f.q}</Text>
              <Ionicons name={openFaq === i ? "chevron-up" : "chevron-down"} size={14} color={styles._muted} />
            </View>
            {openFaq === i ? <Text style={styles.faqA}>{f.a}</Text> : null}
          </Pressable>
        ))}
      </ScrollView>
    </SafeAreaView>
  );
}

function Stat({ value, label }: { value: string; label: string }) {
  return (
    <View style={{ alignItems: "center", flex: 1 }}>
      <Text style={{ color: "#FFFFFF", fontSize: 16, fontWeight: "900" }}>{value}</Text>
      <Text style={{ color: "rgba(255,255,255,0.78)", fontSize: 9, fontWeight: "700", letterSpacing: 0.4 }}>{label}</Text>
    </View>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0B0814" : "#F4F4F8";
  const cardBg = isDark ? "#15101F" : "#FFFFFF";
  const border = isDark ? "rgba(255,255,255,0.06)" : "#EAEAF0";
  const text = isDark ? "#FFFFFF" : "#1A1A2E";
  const muted = isDark ? "rgba(255,255,255,0.55)" : "#7A7A8A";
  const subtle = isDark ? "rgba(255,255,255,0.04)" : "#F1F1F6";
  return StyleSheet.create({
    _text: text as any, _muted: muted as any,
    safe: { flex: 1, backgroundColor: bg },
    row: { flexDirection: "row", alignItems: "center", gap: 6 },
    header: { flexDirection: "row", alignItems: "center", gap: 8, paddingHorizontal: 10, paddingVertical: 6, borderBottomWidth: 1, borderBottomColor: border, backgroundColor: cardBg },
    iconBtn: { width: 32, height: 32, borderRadius: 16, alignItems: "center", justifyContent: "center", backgroundColor: subtle, borderWidth: 1, borderColor: border },
    headerTitle: { color: text, fontSize: 14, fontWeight: "900", flex: 1 },
    statusPill: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 8, paddingVertical: 4, borderRadius: 999, backgroundColor: "rgba(34,197,94,0.14)", borderWidth: 1, borderColor: "rgba(34,197,94,0.4)" },
    statusDot: { width: 6, height: 6, borderRadius: 3, backgroundColor: "#22C55E" },
    statusText: { color: "#22C55E", fontSize: 8.5, fontWeight: "900", letterSpacing: 0.5 },
    hero: { borderRadius: 18, padding: 14, gap: 6, overflow: "hidden", position: "relative" },
    heroBadge: { width: 30, height: 30, borderRadius: 10, backgroundColor: "rgba(255,255,255,0.18)", alignItems: "center", justifyContent: "center" },
    heroEyebrow: { color: "#FACC15", fontSize: 9.5, fontWeight: "900", letterSpacing: 1.4, marginTop: 4 },
    heroTitle: { color: "#FFFFFF", fontSize: 16, lineHeight: 20, fontWeight: "900" },
    heroSub: { color: "rgba(255,255,255,0.85)", fontSize: 10.5, fontWeight: "600", lineHeight: 14 },
    heroStats: { flexDirection: "row", marginTop: 10, paddingTop: 10, borderTopWidth: 1, borderTopColor: "rgba(255,255,255,0.18)" },
    sectionLabel: { color: muted, fontSize: 10, fontWeight: "900", letterSpacing: 1, marginTop: 4 },
    channelRow: { flexDirection: "row", alignItems: "center", gap: 10, padding: 10, backgroundColor: cardBg, borderRadius: 14, borderWidth: 1, borderColor: border },
    channelIcon: { width: 38, height: 38, borderRadius: 12, alignItems: "center", justifyContent: "center" },
    channelTitle: { color: text, fontSize: 12.5, fontWeight: "900" },
    channelSub: { color: muted, fontSize: 9.5, fontWeight: "600", marginTop: 2 },
    smallBadge: { paddingHorizontal: 6, paddingVertical: 2, borderRadius: 999, backgroundColor: "rgba(124,58,237,0.18)" },
    smallBadgeText: { color: "#A855F7", fontSize: 8, fontWeight: "900", letterSpacing: 0.5 },
    card: { backgroundColor: cardBg, borderRadius: 14, padding: 12, borderWidth: 1, borderColor: border, gap: 8 },
    cardTitle: { color: text, fontSize: 12.5, fontWeight: "900" },
    input: { minHeight: 90, color: text, fontSize: 12, fontWeight: "600", backgroundColor: subtle, borderRadius: 10, padding: 10, textAlignVertical: "top", borderWidth: 1, borderColor: border },
    tagsRow: { flexDirection: "row", flexWrap: "wrap", gap: 6 },
    tag: { paddingHorizontal: 8, paddingVertical: 4, borderRadius: 999, backgroundColor: subtle, borderWidth: 1, borderColor: border },
    tagText: { color: text, fontSize: 9.5, fontWeight: "800" },
    cta: { borderRadius: 12, overflow: "hidden", marginTop: 4 },
    ctaGrad: { flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 6, paddingVertical: 12 },
    ctaText: { color: "#FFFFFF", fontSize: 12, fontWeight: "900", letterSpacing: 0.3 },
    faqRow: { backgroundColor: cardBg, borderRadius: 12, padding: 10, borderWidth: 1, borderColor: border },
    faqQ: { color: text, fontSize: 11.5, fontWeight: "800" },
    faqA: { color: muted, fontSize: 10.5, fontWeight: "600", lineHeight: 14, marginTop: 6 },
  });
}
