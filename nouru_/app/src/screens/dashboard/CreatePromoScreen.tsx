import React, { useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";
import { Pressable, ScrollView, StyleSheet, Text, TextInput, View } from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";

import { useTheme } from "../../context/ThemeContext";

type Props = { onClose: () => void };

const TYPES = [
  { id: "percent", icon: "pricetag", label: "% sur panier", desc: "-X% appliqué automatiquement" },
  { id: "fixed", icon: "cash", label: "Montant fixe", desc: "-X € à partir d'un seuil" },
  { id: "ship", icon: "rocket", label: "Livraison offerte", desc: "Frais à 0 € sur sélection" },
  { id: "bogo", icon: "gift", label: "1 acheté = 1 offert", desc: "Mécanique BOGO virale" },
  { id: "flash", icon: "flash", label: "Vente flash", desc: "Offre limitée 1-24h, urgence max" },
  { id: "vip", icon: "diamond", label: "Exclusivité VIP", desc: "Réservée aux clients fidèles" },
];

const DURATIONS = ["1h", "6h", "24h", "3j", "7j", "Sans fin"];

export default function CreatePromoScreen({ onClose }: Props) {
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);
  const [type, setType] = useState("percent");
  const [code, setCode] = useState("FLASH30");
  const [value, setValue] = useState("30");
  const [min, setMin] = useState("50");
  const [duration, setDuration] = useState("24h");

  return (
    <SafeAreaView edges={["top", "left", "right"]} style={styles.safe}>
      <View style={styles.header}>
        <Pressable accessibilityRole="button" onPress={onClose} style={styles.iconBtn}>
          <Ionicons name="chevron-back" size={18} color={styles._text} />
        </Pressable>
        <Text style={styles.headerTitle}>Créer une promotion</Text>
        <View style={styles.estPill}>
          <Ionicons name="trending-up" size={11} color="#EC4899" />
          <Text style={styles.estText}>+38% CA est.</Text>
        </View>
      </View>

      <ScrollView style={{ flex: 1 }} contentContainerStyle={{ padding: 12, gap: 12, paddingBottom: 60 }} showsVerticalScrollIndicator={false}>
        <LinearGradient colors={["#EC4899", "#DB2777", "#9D174D"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.hero}>
          <View style={styles.heroBadgeRow}>
            <View style={styles.heroBadge}><Ionicons name="pricetags" size={14} color="#FACC15" /></View>
            <Text style={styles.heroEyebrow}>PROMO ENGINE PRO</Text>
          </View>
          <Text style={styles.heroTitle}>Créez une offre qui convertit en moins de 60 secondes</Text>
          <Text style={styles.heroSub}>Mécaniques optimisées par IA · A/B testing intégré · panier moyen +27%</Text>
          <View style={styles.heroStats}>
            <Stat value="+38%" label="CA moyen" />
            <Stat value="+27%" label="Panier moyen" />
            <Stat value="2,3x" label="Trafic" />
          </View>
        </LinearGradient>

        {/* Live preview */}
        <View style={styles.previewWrap}>
          <Text style={styles.previewLabel}>APERÇU CLIENT</Text>
          <View style={styles.previewBanner}>
            <LinearGradient colors={["#EC4899", "#7C3AED"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 0 }} style={styles.previewGrad}>
              <Text style={styles.previewBig}>{type === "percent" ? `-${value || 0}%` : type === "fixed" ? `-${value || 0}€` : type === "ship" ? "FREE" : "1+1"}</Text>
              <View style={{ flex: 1 }}>
                <Text style={styles.previewTitle}>Code {code || "PROMO"}</Text>
                <Text style={styles.previewMeta}>Valable {duration} · dès {min}€ d'achat</Text>
              </View>
              <Ionicons name="flame" size={20} color="#FACC15" />
            </LinearGradient>
          </View>
        </View>

        <View style={styles.card}>
          <Text style={styles.cardTitle}>Type de promotion</Text>
          <View style={styles.typeGrid}>
            {TYPES.map((t) => {
              const active = type === t.id;
              return (
                <Pressable key={t.id} accessibilityRole="button" onPress={() => setType(t.id)} style={[styles.typeCard, active && styles.typeCardActive]}>
                  <View style={[styles.typeIcon, active && styles.typeIconActive]}>
                    <Ionicons name={t.icon as any} size={14} color={active ? "#FFFFFF" : "#EC4899"} />
                  </View>
                  <Text style={[styles.typeLabel, active && { color: "#EC4899" }]}>{t.label}</Text>
                  <Text style={styles.typeDesc} numberOfLines={2}>{t.desc}</Text>
                </Pressable>
              );
            })}
          </View>
        </View>

        <View style={styles.card}>
          <Text style={styles.cardTitle}>Paramètres</Text>
          <View style={styles.fieldRow}>
            <View style={{ flex: 1 }}>
              <Text style={styles.fieldLabel}>Code promo</Text>
              <TextInput value={code} onChangeText={(t) => setCode(t.toUpperCase())} maxLength={16} style={styles.input} placeholder="EX: NAIL20" placeholderTextColor={styles._muted} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.fieldLabel}>{type === "percent" ? "% Réduction" : "Montant (€)"}</Text>
              <TextInput value={value} onChangeText={setValue} keyboardType="numeric" style={styles.input} placeholder="30" placeholderTextColor={styles._muted} />
            </View>
          </View>
          <View>
            <Text style={styles.fieldLabel}>Panier minimum (€)</Text>
            <TextInput value={min} onChangeText={setMin} keyboardType="numeric" style={styles.input} placeholder="50" placeholderTextColor={styles._muted} />
          </View>
          <View>
            <Text style={styles.fieldLabel}>Durée de validité</Text>
            <View style={styles.durRow}>
              {DURATIONS.map((d) => {
                const active = duration === d;
                return (
                  <Pressable key={d} accessibilityRole="button" onPress={() => setDuration(d)} style={[styles.durChip, active && styles.durChipActive]}>
                    <Text style={[styles.durText, active && { color: "#FFFFFF" }]}>{d}</Text>
                  </Pressable>
                );
              })}
            </View>
          </View>
        </View>

        <View style={styles.card}>
          <Text style={styles.cardTitle}>Projection IA</Text>
          <View style={styles.projGrid}>
            <ProjCell label="Utilisations" value="285" tint="#A855F7" />
            <ProjCell label="CA généré" value="6 420 €" tint="#22C55E" />
            <ProjCell label="Nouveaux clients" value="78" tint="#F97316" />
            <ProjCell label="ROI estimé" value="x4.2" tint="#EC4899" />
          </View>
          <View style={styles.row}>
            <Ionicons name="sparkles" size={11} color="#FACC15" />
            <Text style={styles.aiHint}>Recommandation IA : couplez avec un push notification pour +52% d'utilisations.</Text>
          </View>
        </View>

        <Pressable accessibilityRole="button" style={styles.cta}>
          <LinearGradient colors={["#EC4899", "#7C3AED"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 0 }} style={styles.ctaGrad}>
            <Ionicons name="rocket" size={15} color="#FFFFFF" />
            <Text style={styles.ctaText}>Activer la promotion</Text>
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

function ProjCell({ label, value, tint }: { label: string; value: string; tint: string }) {
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const s = useMemo(() => makeStyles(isDark), [isDark]);
  return (
    <View style={[s.projCell, { borderColor: `${tint}55` }]}>
      <Text style={[s.projValue, { color: tint }]}>{value}</Text>
      <Text style={s.projLabel}>{label}</Text>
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
    estPill: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 8, paddingVertical: 4, borderRadius: 999, backgroundColor: "rgba(236,72,153,0.14)", borderWidth: 1, borderColor: "rgba(236,72,153,0.4)" },
    estText: { color: "#EC4899", fontSize: 9.5, fontWeight: "900" },
    hero: { borderRadius: 18, padding: 14, gap: 6 },
    heroBadgeRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    heroBadge: { width: 30, height: 30, borderRadius: 10, backgroundColor: "rgba(255,255,255,0.18)", alignItems: "center", justifyContent: "center" },
    heroEyebrow: { color: "#FACC15", fontSize: 9.5, fontWeight: "900", letterSpacing: 1.4 },
    heroTitle: { color: "#FFFFFF", fontSize: 16, lineHeight: 20, fontWeight: "900" },
    heroSub: { color: "rgba(255,255,255,0.85)", fontSize: 10.5, fontWeight: "600", lineHeight: 14 },
    heroStats: { flexDirection: "row", marginTop: 10, paddingTop: 10, borderTopWidth: 1, borderTopColor: "rgba(255,255,255,0.18)" },
    previewWrap: { gap: 6 },
    previewLabel: { color: muted, fontSize: 9.5, fontWeight: "900", letterSpacing: 1.2 },
    previewBanner: { borderRadius: 14, overflow: "hidden" },
    previewGrad: { flexDirection: "row", alignItems: "center", gap: 12, padding: 14 },
    previewBig: { color: "#FFFFFF", fontSize: 22, fontWeight: "900", letterSpacing: 0.5 },
    previewTitle: { color: "#FFFFFF", fontSize: 13, fontWeight: "900" },
    previewMeta: { color: "rgba(255,255,255,0.85)", fontSize: 10, fontWeight: "700", marginTop: 2 },
    card: { backgroundColor: cardBg, borderRadius: 14, padding: 12, borderWidth: 1, borderColor: border, gap: 10 },
    cardTitle: { color: text, fontSize: 12.5, fontWeight: "900" },
    typeGrid: { flexDirection: "row", flexWrap: "wrap", gap: 8 },
    typeCard: { width: "31%", flexGrow: 1, padding: 10, gap: 4, backgroundColor: subtle, borderRadius: 12, borderWidth: 1, borderColor: "transparent" },
    typeCardActive: { borderColor: "#EC4899", backgroundColor: "rgba(236,72,153,0.08)" },
    typeIcon: { width: 30, height: 30, borderRadius: 10, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(236,72,153,0.14)" },
    typeIconActive: { backgroundColor: "#EC4899" },
    typeLabel: { color: text, fontSize: 10.5, fontWeight: "900" },
    typeDesc: { color: muted, fontSize: 9, fontWeight: "600", lineHeight: 11 },
    fieldRow: { flexDirection: "row", gap: 10 },
    fieldLabel: { color: muted, fontSize: 9.5, fontWeight: "800", marginBottom: 4, letterSpacing: 0.3 },
    input: { color: text, fontSize: 12, fontWeight: "800", backgroundColor: subtle, borderRadius: 10, paddingHorizontal: 10, paddingVertical: 9, borderWidth: 1, borderColor: border },
    durRow: { flexDirection: "row", flexWrap: "wrap", gap: 6 },
    durChip: { paddingHorizontal: 12, paddingVertical: 7, borderRadius: 999, backgroundColor: subtle, borderWidth: 1, borderColor: border },
    durChipActive: { backgroundColor: "#EC4899", borderColor: "#EC4899" },
    durText: { color: text, fontSize: 10, fontWeight: "900" },
    projGrid: { flexDirection: "row", flexWrap: "wrap", gap: 8 },
    projCell: { flex: 1, minWidth: "45%", backgroundColor: subtle, borderRadius: 10, padding: 10, gap: 2, borderWidth: 1 },
    projValue: { fontSize: 16, fontWeight: "900" },
    projLabel: { color: muted, fontSize: 9, fontWeight: "700" },
    aiHint: { color: text, fontSize: 10, fontWeight: "700", flex: 1 },
    cta: { borderRadius: 14, overflow: "hidden" },
    ctaGrad: { flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 8, paddingVertical: 14 },
    ctaText: { color: "#FFFFFF", fontSize: 13, fontWeight: "900", letterSpacing: 0.3 },
  });
}
