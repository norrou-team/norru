import React, { useEffect, useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";
import { Pressable, ScrollView, StyleSheet, Text, View } from "react-native";

import { useTheme } from "../../context/ThemeContext";
import { useAuth } from "../../auth/AuthContext";
import { apiGetJson } from "../../api/http";
import { endpoints } from "../../api/endpoints";

type Period = "7j" | "30j" | "90j" | "12m";
type Tab = "overview" | "sales" | "products" | "clients" | "fiscal";

const PERIODS: { id: Period; label: string }[] = [
  { id: "7j", label: "7 j" },
  { id: "30j", label: "30 j" },
  { id: "90j", label: "90 j" },
  { id: "12m", label: "12 m" },
];

const KPIS = [
  { icon: "cash", tint: "#22C55E", value: "12 580 €", label: "CA brut", delta: "+12,5%" },
  { icon: "trending-up", tint: "#7C3AED", value: "9 245 €", label: "CA net", delta: "+10,1%" },
  { icon: "cart", tint: "#A855F7", value: "325", label: "Commandes", delta: "+8,2%" },
  { icon: "wallet", tint: "#EC4899", value: "38,71 €", label: "Panier moy.", delta: "+3,4%" },
  { icon: "people", tint: "#06B6D4", value: "212", label: "Clients", delta: "+18,2%" },
  { icon: "repeat", tint: "#F59E0B", value: "27%", label: "Récurrents", delta: "+4,1%" },
];

const TOP_PRODUCTS = [
  { rank: 1, name: "Vernis gel longue tenue 12ml", units: 124, ca: "1 488 €", trend: "+24%" },
  { rank: 2, name: "Kit PolyGel pro 8 couleurs", units: 86, ca: "2 408 €", trend: "+18%" },
  { rank: 3, name: "Lampe UV/LED 54W", units: 64, ca: "1 856 €", trend: "+11%" },
  { rank: 4, name: "Pinceaux nail art (set 10)", units: 58, ca: "522 €", trend: "+9%" },
  { rank: 5, name: "Top coat brillance miroir", units: 49, ca: "294 €", trend: "+5%" },
];

const CHANNELS = [
  { id: "ig", label: "Instagram", color: "#E1306C", share: 38, ca: "4 780 €" },
  { id: "tt", label: "TikTok", color: "#000000", share: 27, ca: "3 396 €" },
  { id: "direct", label: "Direct / SEO", color: "#7C3AED", share: 19, ca: "2 390 €" },
  { id: "email", label: "Newsletter", color: "#06B6D4", share: 11, ca: "1 384 €" },
  { id: "other", label: "Autres", color: "#6B7280", share: 5, ca: "630 €" },
];

const REPORTS_LIB = [
  { id: 1, icon: "document-text", title: "Rapport mensuel — Mai 2026", size: "1,2 Mo", date: "01/06/2026" },
  { id: 2, icon: "stats-chart", title: "Performance produits Q2", size: "0,8 Mo", date: "30/05/2026" },
  { id: 3, icon: "people", title: "Cohorte clients Avril", size: "0,6 Mo", date: "15/05/2026" },
  { id: 4, icon: "receipt", title: "Bilan TVA 2025", size: "2,4 Mo", date: "31/12/2025" },
];

export default function ReportsScreen() {
  const { mode } = useTheme();
  const { user, sessionId } = useAuth();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);
  const [period, setPeriod] = useState<Period>("30j");
  const [tab, setTab] = useState<Tab>("overview");
  const [header, setHeader] = useState<Record<string, number>>({});
  const [live, setLive] = useState<any>(null);

  useEffect(() => {
    const boutiqueId = Number(user?.boutique_id) || 0;
    if (!boutiqueId || !sessionId) return;
    const qs = new URLSearchParams({ boutique_id: String(boutiqueId), boutique: user?.nom_boutique || "" }).toString();
    let alive = true;
    (async () => {
      const [h, l] = await Promise.all([
        apiGetJson<{ success?: boolean; data?: Record<string, number> }>(`${endpoints.dashboard.headerMetrics.path}?${qs}`, { sessionId, timeoutMs: 10000 }),
        apiGetJson<any>(`${endpoints.dashboard.liveMetrics.path}?${qs}`, { sessionId, timeoutMs: 10000 }),
      ]);
      if (!alive) return;
      if (h.ok && h.data?.success !== false) setHeader(h.data.data || {});
      if (l.ok && l.data?.success !== false) setLive(l.data);
    })();
    return () => { alive = false; };
  }, [sessionId, user?.boutique_id, user?.nom_boutique]);

  const n = (value: unknown) => {
    const parsed = Number(value ?? 0);
    return Number.isFinite(parsed) ? parsed : 0;
  };
  const fmt = (value: unknown) => Math.round(n(value)).toLocaleString("fr-FR");
  const purchases = n(live?.metrics?.purchases || header.orders_completed_today);
  const orders = n(header.orders_pending) + n(header.orders_completed_today);
  const visits = n(live?.metrics?.visits || header.pageviews_today);
  const gross = purchases * 1000;
  const dynamicKpis = [
    { icon: "cash", tint: "#22C55E", value: `${fmt(gross)} FC`, label: "CA estimé", delta: `${fmt(purchases)} achats` },
    { icon: "trending-up", tint: "#7C3AED", value: `${n(live?.conversion_rate).toFixed(1).replace(".", ",")}%`, label: "Conversion", delta: "Temps réel" },
    { icon: "cart", tint: "#A855F7", value: fmt(orders), label: "Commandes", delta: `${fmt(header.orders_pending)} en attente` },
    { icon: "wallet", tint: "#EC4899", value: orders > 0 ? `${fmt(gross / orders)} FC` : "0 FC", label: "Panier moy.", delta: "Calculé" },
    { icon: "people", tint: "#06B6D4", value: fmt(header.followers_count || header.subscribers_active), label: "Abonnés", delta: "Communauté" },
    { icon: "repeat", tint: "#F59E0B", value: fmt(visits), label: "Visiteurs", delta: "Aujourd'hui" },
  ];
  const dynamicTopProducts = (live?.top_products || []).slice(0, 5).map((p: any, index: number) => ({
    rank: index + 1,
    name: p.name || `Produit #${p.product_id || index + 1}`,
    units: n(p.purchases || p.carts || p.views),
    ca: n(p.revenue) > 0 ? `${fmt(p.revenue)} FC` : `${fmt(p.views)} vues`,
    trend: `${fmt(p.carts)} paniers`,
  }));
  const channelTotal = (live?.traffic_sources || []).reduce((sum: number, item: any) => sum + n(item.sessions), 0);
  const dynamicChannels = (live?.traffic_sources || []).slice(0, 5).map((c: any, index: number) => ({
    id: `${c.source || "source"}-${index}`,
    label: c.source || "Direct",
    color: ["#7C3AED", "#EC4899", "#06B6D4", "#22C55E", "#6B7280"][index] || "#6B7280",
    share: channelTotal > 0 ? Math.round((n(c.sessions) / channelTotal) * 100) : 0,
    ca: `${fmt(c.sessions)} sessions`,
  }));
  const dynamicReports = [
    { id: 1, icon: "document-text", title: `Rapport ${user?.nom_boutique || "boutique"} · ${period}`, size: "Dynamique", date: new Date().toLocaleDateString("fr-FR") },
    { id: 2, icon: "stats-chart", title: "Performance produits", size: `${fmt(dynamicTopProducts.length)} produits`, date: new Date().toLocaleDateString("fr-FR") },
    { id: 3, icon: "people", title: "Communauté et visiteurs", size: `${fmt(header.followers_count || header.subscribers_active)} abonnés`, date: new Date().toLocaleDateString("fr-FR") },
    { id: 4, icon: "receipt", title: "Synthèse fiscale estimée", size: `${fmt(gross)} FC`, date: new Date().toLocaleDateString("fr-FR") },
  ];
  const platformFees = Math.round(gross * 0.06);
  const paymentFees = Math.round(gross * 0.02);
  const netSeller = Math.max(0, gross - platformFees - paymentFees);

  return (
    <View style={styles.wrap}>
      <ScrollView horizontal showsHorizontalScrollIndicator={false} style={styles.hScroll} contentContainerStyle={styles.tabBar}>
        <TabBtn icon="grid" label="Aperçu" active={tab === "overview"} onPress={() => setTab("overview")} />
        <TabBtn icon="cash" label="Ventes" active={tab === "sales"} onPress={() => setTab("sales")} />
        <TabBtn icon="cube" label="Produits" active={tab === "products"} onPress={() => setTab("products")} />
        <TabBtn icon="people" label="Clients" active={tab === "clients"} onPress={() => setTab("clients")} />
        <TabBtn icon="receipt" label="Fiscal" active={tab === "fiscal"} onPress={() => setTab("fiscal")} />
      </ScrollView>

      <View style={styles.periodBar}>
        {PERIODS.map((p) => {
          const a = period === p.id;
          return (
            <Pressable key={p.id} accessibilityRole="button" onPress={() => setPeriod(p.id)} style={[styles.periodChip, a && styles.periodChipActive]}>
              <Text style={[styles.periodText, a && { color: "#FFFFFF" }]}>{p.label}</Text>
            </Pressable>
          );
        })}
        <View style={{ flex: 1 }} />
        <Pressable accessibilityRole="button" style={styles.exportBtn}>
          <Ionicons name="download-outline" size={10} color="#A855F7" />
          <Text style={styles.exportText}>Exporter</Text>
        </Pressable>
      </View>

      <ScrollView style={{ flex: 1 }} contentContainerStyle={styles.scroll} showsVerticalScrollIndicator={false}>
        <LinearGradient colors={["#7C3AED", "#A855F7", "#EC4899"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.hero}>
          <Text style={styles.heroEyebrow}>RAPPORT GLOBAL</Text>
          <Text style={styles.heroTitle}>+12,5% vs période précédente</Text>
          <View style={styles.heroRow}>
            <HeroStat value={`${fmt(gross)} FC`} label="CA estimé" />
            <HeroStat value={fmt(orders)} label="Commandes" />
            <HeroStat value={orders > 0 ? `${fmt(gross / orders)} FC` : "0 FC"} label="Panier" />
            <HeroStat value={`${n(live?.conversion_rate).toFixed(1).replace(".", ",")}%`} label="Conv." />
          </View>
        </LinearGradient>

        <View style={styles.kpiGrid}>
          {dynamicKpis.map((k) => (
            <View key={k.label} style={[styles.kpi, { borderColor: `${k.tint}55` }]}>
              <View style={styles.kpiHead}>
                <Ionicons name={k.icon as any} size={9} color={k.tint} />
                <Text style={styles.kpiLabel}>{k.label}</Text>
              </View>
              <Text style={[styles.kpiValue, { color: k.tint }]}>{k.value}</Text>
              <Text style={styles.kpiDelta}>{k.delta}</Text>
            </View>
          ))}
        </View>

        <View style={styles.card}>
          <Text style={styles.cardTitle}>Top 5 produits</Text>
          {dynamicTopProducts.length > 0 ? dynamicTopProducts.map((p: any) => (
            <View key={p.rank} style={styles.topRow}>
              <View style={styles.rankBadge}><Text style={styles.rankText}>{p.rank}</Text></View>
              <View style={{ flex: 1 }}>
                <Text style={styles.topName} numberOfLines={1}>{p.name}</Text>
                <Text style={styles.topMeta}>{p.units} ventes · {p.ca}</Text>
              </View>
              <Text style={styles.topTrend}>{p.trend}</Text>
            </View>
          )) : <Text style={styles.libMeta}>Aucun produit actif dans les rapports pour cette période.</Text>}
        </View>

        <View style={styles.card}>
          <Text style={styles.cardTitle}>Sources de trafic</Text>
          {dynamicChannels.length > 0 ? dynamicChannels.map((c: any) => (
            <View key={c.id} style={styles.channelRow}>
              <View style={[styles.channelDot, { backgroundColor: c.color }]} />
              <Text style={styles.channelLabel}>{c.label}</Text>
              <View style={styles.barBg}>
                <View style={[styles.barFill, { width: `${c.share}%`, backgroundColor: c.color }]} />
              </View>
              <Text style={styles.channelShare}>{c.share}%</Text>
              <Text style={styles.channelCa}>{c.ca}</Text>
            </View>
          )) : <Text style={styles.libMeta}>Aucune source de trafic enregistrée.</Text>}
        </View>

        <View style={styles.card}>
          <Text style={styles.cardTitle}>Bibliothèque de rapports</Text>
          {dynamicReports.map((r) => (
            <Pressable key={r.id} accessibilityRole="button" style={styles.libRow}>
              <View style={styles.libIcon}><Ionicons name={r.icon as any} size={11} color="#A855F7" /></View>
              <View style={{ flex: 1 }}>
                <Text style={styles.libTitle} numberOfLines={1}>{r.title}</Text>
                <Text style={styles.libMeta}>{r.date} · {r.size} · PDF</Text>
              </View>
              <Ionicons name="cloud-download-outline" size={13} color="#A855F7" />
            </Pressable>
          ))}
        </View>

        <View style={styles.card}>
          <Text style={styles.cardTitle}>Comptabilité & TVA</Text>
          <FiscalRow label="Chiffre d'affaires estimé" value={`${fmt(gross)} FC`} />
          <FiscalRow label="TVA collectée" value="À configurer" />
          <FiscalRow label="Commission plateforme" value={`−${fmt(platformFees)} FC`} />
          <FiscalRow label="Frais paiement" value={`−${fmt(paymentFees)} FC`} />
          <View style={styles.fiscalSep} />
          <FiscalRow label="Net vendeur estimé" value={`${fmt(netSeller)} FC`} bold tint="#22C55E" />
        </View>

        <Pressable accessibilityRole="button" style={styles.bigBtn}>
          <LinearGradient colors={["#7C3AED", "#EC4899"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 0 }} style={styles.bigBtnGrad}>
            <Ionicons name="document-attach" size={12} color="#FFFFFF" />
            <Text style={styles.bigBtnText}>Générer rapport personnalisé</Text>
          </LinearGradient>
        </Pressable>
      </ScrollView>
    </View>
  );
}

function TabBtn({ icon, label, active, onPress }: { icon: any; label: string; active: boolean; onPress: () => void }) {
  const { mode } = useTheme();
  const s = useMemo(() => makeStyles(mode === "dark"), [mode]);
  return (
    <Pressable accessibilityRole="button" onPress={onPress} style={[s.tab, active && s.tabActive]}>
      <Ionicons name={icon} size={8} color={active ? "#FFFFFF" : s._muted} />
      <Text style={[s.tabText, active && { color: "#FFFFFF" }]}>{label}</Text>
    </Pressable>
  );
}

function HeroStat({ value, label }: { value: string; label: string }) {
  return (
    <View style={{ flex: 1, alignItems: "center" }}>
      <Text style={{ color: "#FFFFFF", fontSize: 11.5, fontWeight: "900" }}>{value}</Text>
      <Text style={{ color: "rgba(255,255,255,0.78)", fontSize: 8, fontWeight: "700", letterSpacing: 0.4 }}>{label}</Text>
    </View>
  );
}

function FiscalRow({ label, value, bold, tint }: { label: string; value: string; bold?: boolean; tint?: string }) {
  const { mode } = useTheme();
  const s = useMemo(() => makeStyles(mode === "dark"), [mode]);
  return (
    <View style={s.fiscalRow}>
      <Text style={[s.fiscalLabel, bold && { fontWeight: "900" }]}>{label}</Text>
      <Text style={[s.fiscalValue, bold && { fontWeight: "900" }, tint ? { color: tint } : null]}>{value}</Text>
    </View>
  );
}

function makeStyles(isDark: boolean) {
  const cardBg = isDark ? "#15101F" : "#FFFFFF";
  const border = isDark ? "rgba(255,255,255,0.06)" : "#EAEAF0";
  const text = isDark ? "#FFFFFF" : "#1A1A2E";
  const muted = isDark ? "rgba(255,255,255,0.55)" : "#7A7A8A";
  const subtle = isDark ? "rgba(255,255,255,0.04)" : "#F1F1F6";
  return StyleSheet.create({
    _muted: muted as any,
    wrap: { flex: 1, paddingTop: 0 },
    hScroll: { flexGrow: 0, flexShrink: 0 },
    tabBar: { paddingHorizontal: 6, paddingTop: 0, paddingBottom: 2, gap: 3 },
    tab: { flexDirection: "row", alignItems: "center", gap: 3, paddingHorizontal: 6, paddingVertical: 2, borderRadius: 999, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    tabActive: { backgroundColor: "#7C3AED", borderColor: "#7C3AED" },
    tabText: { color: text, fontSize: 8, fontWeight: "900" },
    periodBar: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 8, paddingVertical: 4 },
    periodChip: { paddingHorizontal: 6, paddingVertical: 2, borderRadius: 999, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    periodChipActive: { backgroundColor: "#7C3AED", borderColor: "#7C3AED" },
    periodText: { color: text, fontSize: 9, fontWeight: "900" },
    exportBtn: { flexDirection: "row", alignItems: "center", gap: 3, paddingHorizontal: 7, paddingVertical: 3, borderRadius: 999, backgroundColor: "rgba(168,85,247,0.12)", borderWidth: 1, borderColor: "rgba(168,85,247,0.4)" },
    exportText: { color: "#A855F7", fontSize: 9, fontWeight: "900" },
    scroll: { padding: 8, gap: 8, paddingBottom: 80 },
    hero: { borderRadius: 12, padding: 10, gap: 4 },
    heroEyebrow: { color: "#FACC15", fontSize: 8.5, fontWeight: "900", letterSpacing: 1.2 },
    heroTitle: { color: "#FFFFFF", fontSize: 12.5, fontWeight: "900" },
    heroRow: { flexDirection: "row", marginTop: 6, paddingTop: 6, borderTopWidth: 1, borderTopColor: "rgba(255,255,255,0.18)" },
    kpiGrid: { flexDirection: "row", flexWrap: "wrap", gap: 6 },
    kpi: { width: "31.5%", flexGrow: 1, backgroundColor: cardBg, borderRadius: 10, borderWidth: 1, padding: 7, gap: 2 },
    kpiHead: { flexDirection: "row", alignItems: "center", gap: 4 },
    kpiLabel: { color: muted, fontSize: 8.5, fontWeight: "800" },
    kpiValue: { fontSize: 13, fontWeight: "900" },
    kpiDelta: { color: "#22C55E", fontSize: 8.5, fontWeight: "900" },
    card: { backgroundColor: cardBg, borderRadius: 12, borderWidth: 1, borderColor: border, padding: 10, gap: 6 },
    cardTitle: { color: text, fontSize: 11, fontWeight: "900" },
    topRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    rankBadge: { width: 22, height: 22, borderRadius: 8, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(168,85,247,0.18)" },
    rankText: { color: "#A855F7", fontSize: 10, fontWeight: "900" },
    topName: { color: text, fontSize: 10.5, fontWeight: "800" },
    topMeta: { color: muted, fontSize: 8.5, fontWeight: "700", marginTop: 1 },
    topTrend: { color: "#22C55E", fontSize: 9.5, fontWeight: "900" },
    channelRow: { flexDirection: "row", alignItems: "center", gap: 6 },
    channelDot: { width: 8, height: 8, borderRadius: 4 },
    channelLabel: { color: text, fontSize: 9.5, fontWeight: "800", width: 78 },
    barBg: { flex: 1, height: 5, borderRadius: 3, backgroundColor: subtle, overflow: "hidden" },
    barFill: { height: "100%", borderRadius: 3 },
    channelShare: { color: text, fontSize: 9, fontWeight: "900", width: 28, textAlign: "right" },
    channelCa: { color: muted, fontSize: 8.5, fontWeight: "700", width: 50, textAlign: "right" },
    libRow: { flexDirection: "row", alignItems: "center", gap: 8, paddingVertical: 4 },
    libIcon: { width: 26, height: 26, borderRadius: 8, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(168,85,247,0.14)" },
    libTitle: { color: text, fontSize: 10.5, fontWeight: "800" },
    libMeta: { color: muted, fontSize: 8.5, fontWeight: "700", marginTop: 1 },
    fiscalRow: { flexDirection: "row", justifyContent: "space-between", paddingVertical: 3 },
    fiscalLabel: { color: muted, fontSize: 10, fontWeight: "700" },
    fiscalValue: { color: text, fontSize: 10.5, fontWeight: "800" },
    fiscalSep: { height: 1, backgroundColor: border, marginVertical: 4 },
    bigBtn: { borderRadius: 12, overflow: "hidden", marginTop: 4 },
    bigBtnGrad: { flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 6, paddingVertical: 11 },
    bigBtnText: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
  });
}
