import React, { useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";
import { Pressable, ScrollView, StyleSheet, Switch, Text, TextInput, View } from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";

import { useTheme } from "../../context/ThemeContext";

type Props = { onClose: () => void };

const TEMPLATES = [
  { key: "soldes", emoji: "🔥", title: "Soldes flash", body: "-30% sur tout pendant 24h. Stocks limités !", reach: "Tous les abonnés" },
  { key: "nouveaute", emoji: "✨", title: "Nouveauté exclusive", body: "Découvrez en avant-première notre nouvelle collection.", reach: "Clients VIP + Wishlist" },
  { key: "restock", emoji: "📦", title: "Réapprovisionnement", body: "Vos articles favoris sont de retour en stock !", reach: "Wishlist + Paniers abandonnés" },
  { key: "live", emoji: "🎥", title: "Annonce live shopping", body: "Rejoignez-nous en direct ce soir 20h pour des offres exclusives.", reach: "Tous les abonnés" },
];

const AUDIENCES = [
  { id: "all", label: "Tous les clients", count: "8 142" },
  { id: "vip", label: "Clients VIP", count: "412" },
  { id: "wishlist", label: "Wishlist active", count: "1 890" },
  { id: "abandon", label: "Paniers abandonnés", count: "326" },
  { id: "geo", label: "Zone géographique", count: "Personnalisé" },
];

export default function AnnouncementScreen({ onClose }: Props) {
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);
  const [title, setTitle] = useState("");
  const [body, setBody] = useState("");
  const [audience, setAudience] = useState("all");
  const [push, setPush] = useState(true);
  const [email, setEmail] = useState(true);
  const [home, setHome] = useState(true);

  const applyTemplate = (t: typeof TEMPLATES[number]) => {
    setTitle(t.title);
    setBody(t.body);
  };

  return (
    <SafeAreaView edges={["top", "left", "right"]} style={styles.safe}>
      <View style={styles.header}>
        <Pressable accessibilityRole="button" onPress={onClose} style={styles.iconBtn}>
          <Ionicons name="chevron-back" size={18} color={styles._text} />
        </Pressable>
        <Text style={styles.headerTitle}>Diffuser une annonce</Text>
        <View style={styles.reachPill}>
          <Ionicons name="people" size={11} color="#F97316" />
          <Text style={styles.reachText}>8 142</Text>
        </View>
      </View>

      <ScrollView style={{ flex: 1 }} contentContainerStyle={{ padding: 12, gap: 12, paddingBottom: 60 }} showsVerticalScrollIndicator={false}>
        <LinearGradient colors={["#F97316", "#EA580C", "#DC2626"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.hero}>
          <View style={styles.heroBadgeRow}>
            <View style={styles.heroBadge}><Ionicons name="megaphone" size={14} color="#FACC15" /></View>
            <Text style={styles.heroEyebrow}>BROADCAST CENTER</Text>
          </View>
          <Text style={styles.heroTitle}>Touchez 8 142 clients en moins de 30 sec</Text>
          <Text style={styles.heroSub}>Multi-canal : push, email, bannière home — taux d'ouverture moyen 64%</Text>
          <View style={styles.heroStats}>
            <Stat value="64%" label="Ouverture" />
            <Stat value="18%" label="CTR" />
            <Stat value="3,2x" label="Conversion" />
          </View>
        </LinearGradient>

        <Text style={styles.sectionLabel}>MODÈLES PERFORMANTS</Text>
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8, paddingRight: 4 }}>
          {TEMPLATES.map((t) => (
            <Pressable key={t.key} accessibilityRole="button" onPress={() => applyTemplate(t)} style={styles.templateCard}>
              <Text style={{ fontSize: 22 }}>{t.emoji}</Text>
              <Text style={styles.templateTitle}>{t.title}</Text>
              <Text style={styles.templateBody} numberOfLines={2}>{t.body}</Text>
              <View style={styles.templateFoot}>
                <Ionicons name="people-outline" size={9} color={styles._muted} />
                <Text style={styles.templateReach} numberOfLines={1}>{t.reach}</Text>
              </View>
            </Pressable>
          ))}
        </ScrollView>

        <View style={styles.card}>
          <Text style={styles.cardTitle}>Composez votre message</Text>
          <TextInput value={title} onChangeText={setTitle} placeholder="Titre accrocheur (max 60 car.)" placeholderTextColor={styles._muted} maxLength={60} style={styles.input} />
          <TextInput value={body} onChangeText={setBody} placeholder="Message — soyez direct, créez l'urgence." placeholderTextColor={styles._muted} multiline maxLength={240} style={[styles.input, { minHeight: 90, textAlignVertical: "top" }]} />
          <View style={styles.row}>
            <Text style={styles.smallMuted}>{body.length}/240 caractères</Text>
            <View style={{ flex: 1 }} />
            <View style={styles.scoreChip}><Ionicons name="flame" size={10} color="#F97316" /><Text style={styles.scoreText}>Score impact 8.4/10</Text></View>
          </View>
        </View>

        <View style={styles.card}>
          <Text style={styles.cardTitle}>Audience cible</Text>
          {AUDIENCES.map((a) => {
            const active = audience === a.id;
            return (
              <Pressable key={a.id} accessibilityRole="button" onPress={() => setAudience(a.id)} style={[styles.audienceRow, active && styles.audienceRowActive]}>
                <View style={[styles.radio, active && styles.radioActive]}>{active ? <View style={styles.radioInner} /> : null}</View>
                <Text style={[styles.audienceLabel, active && { color: "#F97316" }]}>{a.label}</Text>
                <Text style={styles.audienceCount}>{a.count}</Text>
              </Pressable>
            );
          })}
        </View>

        <View style={styles.card}>
          <Text style={styles.cardTitle}>Canaux de diffusion</Text>
          <ChannelToggle icon="notifications" label="Notification push mobile" sub="Reçue en 5 sec sur l'app" value={push} onChange={setPush} />
          <ChannelToggle icon="mail" label="Email design HTML" sub="Délivrance optimisée 99,2%" value={email} onChange={setEmail} />
          <ChannelToggle icon="home" label="Bannière page d'accueil" sub="Mise en avant 24h" value={home} onChange={setHome} />
        </View>

        <Pressable accessibilityRole="button" style={styles.cta}>
          <LinearGradient colors={["#F97316", "#DC2626"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 0 }} style={styles.ctaGrad}>
            <Ionicons name="send" size={15} color="#FFFFFF" />
            <Text style={styles.ctaText}>Lancer la diffusion maintenant</Text>
          </LinearGradient>
        </Pressable>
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

function ChannelToggle({ icon, label, sub, value, onChange }: { icon: any; label: string; sub: string; value: boolean; onChange: (v: boolean) => void }) {
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const s = useMemo(() => makeStyles(isDark), [isDark]);
  return (
    <View style={s.toggleRow}>
      <View style={s.toggleIcon}><Ionicons name={icon} size={14} color="#F97316" /></View>
      <View style={{ flex: 1 }}>
        <Text style={s.toggleLabel}>{label}</Text>
        <Text style={s.toggleSub}>{sub}</Text>
      </View>
      <Switch value={value} onValueChange={onChange} trackColor={{ false: "#52525B", true: "#F97316" }} thumbColor="#FFFFFF" />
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
    reachPill: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 8, paddingVertical: 4, borderRadius: 999, backgroundColor: "rgba(249,115,22,0.14)", borderWidth: 1, borderColor: "rgba(249,115,22,0.4)" },
    reachText: { color: "#F97316", fontSize: 10, fontWeight: "900" },
    hero: { borderRadius: 18, padding: 14, gap: 6 },
    heroBadgeRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    heroBadge: { width: 30, height: 30, borderRadius: 10, backgroundColor: "rgba(255,255,255,0.18)", alignItems: "center", justifyContent: "center" },
    heroEyebrow: { color: "#FACC15", fontSize: 9.5, fontWeight: "900", letterSpacing: 1.4 },
    heroTitle: { color: "#FFFFFF", fontSize: 16, lineHeight: 20, fontWeight: "900" },
    heroSub: { color: "rgba(255,255,255,0.85)", fontSize: 10.5, fontWeight: "600", lineHeight: 14 },
    heroStats: { flexDirection: "row", marginTop: 10, paddingTop: 10, borderTopWidth: 1, borderTopColor: "rgba(255,255,255,0.18)" },
    sectionLabel: { color: muted, fontSize: 10, fontWeight: "900", letterSpacing: 1, marginTop: 4 },
    templateCard: { width: 180, padding: 10, gap: 4, backgroundColor: cardBg, borderRadius: 14, borderWidth: 1, borderColor: border },
    templateTitle: { color: text, fontSize: 12, fontWeight: "900" },
    templateBody: { color: muted, fontSize: 10, fontWeight: "600", lineHeight: 12 },
    templateFoot: { flexDirection: "row", alignItems: "center", gap: 4, marginTop: 4, paddingTop: 6, borderTopWidth: 1, borderTopColor: border },
    templateReach: { color: muted, fontSize: 9, fontWeight: "700", flex: 1 },
    card: { backgroundColor: cardBg, borderRadius: 14, padding: 12, borderWidth: 1, borderColor: border, gap: 10 },
    cardTitle: { color: text, fontSize: 12.5, fontWeight: "900" },
    input: { color: text, fontSize: 12, fontWeight: "600", backgroundColor: subtle, borderRadius: 10, padding: 10, borderWidth: 1, borderColor: border },
    smallMuted: { color: muted, fontSize: 9.5, fontWeight: "700" },
    scoreChip: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 8, paddingVertical: 3, borderRadius: 999, backgroundColor: "rgba(249,115,22,0.14)", borderWidth: 1, borderColor: "rgba(249,115,22,0.3)" },
    scoreText: { color: "#F97316", fontSize: 9, fontWeight: "900" },
    audienceRow: { flexDirection: "row", alignItems: "center", gap: 10, padding: 10, borderRadius: 10, backgroundColor: subtle, borderWidth: 1, borderColor: "transparent" },
    audienceRowActive: { backgroundColor: "rgba(249,115,22,0.10)", borderColor: "rgba(249,115,22,0.4)" },
    radio: { width: 18, height: 18, borderRadius: 9, borderWidth: 2, borderColor: muted, alignItems: "center", justifyContent: "center" },
    radioActive: { borderColor: "#F97316" },
    radioInner: { width: 8, height: 8, borderRadius: 4, backgroundColor: "#F97316" },
    audienceLabel: { color: text, fontSize: 11.5, fontWeight: "800", flex: 1 },
    audienceCount: { color: muted, fontSize: 10, fontWeight: "800" },
    toggleRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 6 },
    toggleIcon: { width: 32, height: 32, borderRadius: 10, backgroundColor: "rgba(249,115,22,0.14)", alignItems: "center", justifyContent: "center" },
    toggleLabel: { color: text, fontSize: 11.5, fontWeight: "900" },
    toggleSub: { color: muted, fontSize: 9.5, fontWeight: "600", marginTop: 1 },
    cta: { borderRadius: 14, overflow: "hidden" },
    ctaGrad: { flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 8, paddingVertical: 14 },
    ctaText: { color: "#FFFFFF", fontSize: 13, fontWeight: "900", letterSpacing: 0.3 },
  });
}
