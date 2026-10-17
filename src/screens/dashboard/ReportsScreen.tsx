import React, { useCallback, useEffect, useMemo, useState } from "react";
import { ActivityIndicator, Pressable, RefreshControl, ScrollView, Share, StyleSheet, Text, View } from "react-native";

import { useTheme } from "../../context/ThemeContext";
import { useAuth } from "../../auth/AuthContext";
import { apiPostJson } from "../../api/http";
import { endpoints } from "../../api/endpoints";
import { SkeletonPage } from "../../components/common/SkeletonBlocks";

/**
 * Rapports fournisseur — calculés uniquement à partir des commandes réelles de la boutique.
 * Période au choix, comparaison avec la période précédente, export CSV partageable.
 */

type Period = 7 | 30 | 90 | 365;

type Order = {
  payment_id: string;
  date?: string;
  client?: { id?: number; name?: string; email?: string };
  payment?: { method?: string; status?: string; total?: number; currency?: string };
  shipping?: { amount?: number };
  items?: Array<{ product_id?: number; name?: string; qty?: number; price?: number }>;
  stage?: number;
  paid?: boolean;
  is_pickup?: boolean;
  invoice?: { number: string } | null;
};

const PERIODS: Array<{ id: Period; label: string }> = [
  { id: 7, label: "7 jours" },
  { id: 30, label: "30 jours" },
  { id: 90, label: "3 mois" },
  { id: 365, label: "12 mois" },
];

const n = (v: unknown) => {
  const x = Number(v ?? 0);
  return Number.isFinite(x) ? x : 0;
};
type Currency = "CDF" | "USD";
const normCur = (c?: string): Currency => (String(c || "").toUpperCase() === "USD" ? "USD" : "CDF");
const moneyIn = (v: number, cur: Currency) => (cur === "USD"
  ? `${v.toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} $`
  : `${Math.round(v).toLocaleString("fr-FR")} FC`);
const pct = (v: number) => `${v.toFixed(1).replace(".", ",").replace(",0", "")} %`;
const parseDate = (s?: string) => {
  const d = new Date(String(s || "").replace(" ", "T"));
  return isNaN(d.getTime()) ? null : d;
};

function summarize(orders: Order[], from: number, to: number) {
  const inRange = orders.filter((o) => {
    const d = parseDate(o.date);
    return d && d.getTime() >= from && d.getTime() < to;
  });
  const paid = inRange.filter((o) => (o.paid ?? false) && o.stage !== -1);
  const cancelled = inRange.filter((o) => o.stage === -1);
  const revenue = paid.reduce((a, o) => a + n(o.payment?.total), 0);
  const shipping = paid.reduce((a, o) => a + n(o.shipping?.amount), 0);
  const clients = new Set(paid.map((o) => o.client?.id || o.client?.email || o.client?.name).filter(Boolean));
  return { inRange, paid, cancelled, revenue, shipping, clients: clients.size, avg: paid.length ? revenue / paid.length : 0 };
}

export default function ReportsScreen() {
  const { mode } = useTheme();
  const { user, sessionId } = useAuth();
  const isDark = mode === "dark";
  const s = useMemo(() => makeStyles(isDark), [isDark]);
  const [period, setPeriod] = useState<Period>(30);
  const [orders, setOrders] = useState<Order[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);
  // Une devise à la fois : additionner des dollars et des francs donnerait des montants faux.
  const [currency, setCurrency] = useState<Currency>("CDF");
  const currencies = useMemo(() => {
    const count = new Map<Currency, number>();
    for (const o of orders) count.set(normCur(o.payment?.currency), (count.get(normCur(o.payment?.currency)) || 0) + 1);
    return [...count.entries()].sort((a, b) => b[1] - a[1]).map(([c]) => c);
  }, [orders]);
  useEffect(() => { if (currencies.length && !currencies.includes(currency)) setCurrency(currencies[0]); }, [currencies, currency]);
  const scoped = useMemo(() => orders.filter((o) => normCur(o.payment?.currency) === currency), [orders, currency]);
  const money = (v: number) => moneyIn(v, currency);

  const load = useCallback(async () => {
    if (!sessionId) return;
    setError(null);
    const res = await apiPostJson<{ success?: boolean; error?: string; orders?: Order[] }>(
      endpoints.products.mobileOrders.path,
      { action: "list", boutique_id: user?.boutique_id ?? 0, limit: 200 },
      { sessionId, timeoutMs: 15000 }
    );
    setLoading(false);
    if (res.ok && res.data?.success) setOrders(res.data.orders ?? []);
    else setError((res.ok ? res.data?.error : res.error) || "Rapport indisponible.");
  }, [sessionId, user?.boutique_id]);

  useEffect(() => { void load(); }, [load]);

  const now = Date.now();
  const span = period * 86400000;
  const cur = useMemo(() => summarize(scoped, now - span, now + 60000), [scoped, period]);
  const prev = useMemo(() => summarize(scoped, now - 2 * span, now - span), [scoped, period]);
  const delta = (a: number, b: number) => (b > 0 ? ((a - b) / b) * 100 : a > 0 ? 100 : 0);

  // Répartition du chiffre d'affaires dans le temps (jours ou mois)
  const buckets = useMemo(() => {
    const monthly = period >= 90;
    const count = monthly ? (period === 365 ? 12 : 3) : period === 7 ? 7 : 10;
    const out: Array<{ label: string; value: number }> = [];
    const today = new Date();
    for (let i = count - 1; i >= 0; i--) {
      let start: Date;
      let end: Date;
      let label: string;
      if (monthly) {
        start = new Date(today.getFullYear(), today.getMonth() - i, 1);
        end = new Date(today.getFullYear(), today.getMonth() - i + 1, 1);
        label = start.toLocaleDateString("fr-FR", { month: "short" }).replace(".", "");
      } else {
        const step = period === 7 ? 1 : 3;
        end = new Date(today.getFullYear(), today.getMonth(), today.getDate() + 1 - i * step);
        start = new Date(end.getTime() - step * 86400000);
        label = start.toLocaleDateString("fr-FR", { day: "numeric", month: period === 7 ? undefined : "numeric" });
      }
      const value = cur.paid
        .filter((o) => { const d = parseDate(o.date); return d && d >= start && d < end; })
        .reduce((a, o) => a + n(o.payment?.total), 0);
      out.push({ label, value });
    }
    return out;
  }, [cur.paid, period]);
  const maxBucket = Math.max(1, ...buckets.map((b) => b.value));

  const topProducts = useMemo(() => {
    const map = new Map<string, { name: string; qty: number; revenue: number }>();
    for (const o of cur.paid) for (const it of o.items ?? []) {
      const key = String(it.product_id || it.name);
      const row = map.get(key) || { name: it.name || "Produit", qty: 0, revenue: 0 };
      row.qty += n(it.qty);
      row.revenue += n(it.qty) * n(it.price);
      map.set(key, row);
    }
    return [...map.values()].sort((a, b) => b.revenue - a.revenue).slice(0, 5);
  }, [cur.paid]);

  const methods = useMemo(() => {
    const map = new Map<string, number>();
    for (const o of cur.paid) {
      const m = (o.payment?.method || "Autre").trim();
      map.set(m, (map.get(m) || 0) + n(o.payment?.total));
    }
    return [...map.entries()].sort((a, b) => b[1] - a[1]);
  }, [cur.paid]);

  const pickupCount = cur.paid.filter((o) => o.is_pickup).length;
  const invoiced = cur.paid.filter((o) => o.invoice?.number).length;
  const cancelRate = cur.inRange.length ? (cur.cancelled.length / cur.inRange.length) * 100 : 0;

  const exportCsv = async () => {
    const lines = ["Commande;Date;Client;Paiement;Statut;Montant;Devise;Facture"];
    for (const o of cur.inRange) {
      lines.push([
        o.payment_id,
        o.date || "",
        (o.client?.name || "").replace(/;/g, ","),
        o.payment?.method || "",
        o.stage === -1 ? "Annulée" : o.paid ? "Payée" : "En attente",
        currency === "USD" ? n(o.payment?.total).toFixed(2).replace(".", ",") : String(Math.round(n(o.payment?.total))),
        currency,
        o.invoice?.number || "",
      ].join(";"));
    }
    await Share.share({ title: `Rapport ${user?.nom_boutique || "boutique"} · ${period} jours`, message: lines.join("\n") });
  };

  return (
    <ScrollView
      style={{ flex: 1, backgroundColor: s._bg }}
      contentContainerStyle={s.scroll}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={async () => { setRefreshing(true); await load(); setRefreshing(false); }} tintColor={s._text} />}
      showsVerticalScrollIndicator={false}
    >
      <View style={s.periods}>
        {PERIODS.map((p) => (
          <Pressable key={p.id} accessibilityRole="tab" accessibilityState={{ selected: period === p.id }} onPress={() => setPeriod(p.id)} style={[s.period, period === p.id && s.periodActive]}>
            <Text style={[s.periodTxt, period === p.id && s.periodTxtActive]}>{p.label}</Text>
          </Pressable>
        ))}
      </View>

      {currencies.length > 1 ? (
        <View style={s.curRow}>
          <Text style={s.curLabel}>Devise</Text>
          {currencies.map((c) => (
            <Pressable key={c} accessibilityRole="tab" accessibilityState={{ selected: currency === c }} onPress={() => setCurrency(c)} style={[s.curChip, currency === c && s.periodActive]}>
              <Text style={[s.periodTxt, currency === c && s.periodTxtActive]}>{c === "USD" ? "Dollars ($)" : "Francs (FC)"}</Text>
            </Pressable>
          ))}
        </View>
      ) : null}
      {loading ? <SkeletonPage cards={2} style={{ padding: 0 }} /> : null}
      {error ? <Text style={s.error}>{error}</Text> : null}

      {/* Chiffre d'affaires */}
      <View style={s.hero}>
        <Text style={s.heroLabel}>Chiffre d'affaires encaissé</Text>
        <Text style={s.heroValue}>{money(cur.revenue)}</Text>
        <Text style={[s.heroDelta, { color: delta(cur.revenue, prev.revenue) >= 0 ? "#4ADE80" : "#F87171" }]}>
          {`${delta(cur.revenue, prev.revenue) >= 0 ? "+" : ""}${pct(delta(cur.revenue, prev.revenue))} vs période précédente`}
        </Text>
        <View style={s.chart}>
          {buckets.map((b, i) => (
            <View key={`${b.label}-${i}`} style={s.chartCol}>
              <View style={s.chartTrack}>
                <View style={[s.chartBar, { height: `${Math.max(3, (b.value / maxBucket) * 100)}%`, backgroundColor: i === buckets.length - 1 ? "#C8441A" : "rgba(255,255,255,0.85)", opacity: b.value > 0 || i === buckets.length - 1 ? 1 : 0.25 }]} />
              </View>
              <Text style={s.chartLabel} numberOfLines={1}>{b.label}</Text>
            </View>
          ))}
        </View>
      </View>

      {/* Indicateurs */}
      <View style={s.kpis}>
        <Kpi s={s} label="Commandes payées" value={String(cur.paid.length)} sub={`${delta(cur.paid.length, prev.paid.length) >= 0 ? "+" : ""}${pct(delta(cur.paid.length, prev.paid.length))}`} />
        <Kpi s={s} label="Panier moyen" value={money(cur.avg)} sub={`avant : ${money(prev.avg)}`} />
        <Kpi s={s} label="Clients" value={String(cur.clients)} sub="acheteurs distincts" />
        <Kpi s={s} label="Annulations" value={pct(cancelRate)} sub={`${cur.cancelled.length} commande(s)`} warn={cancelRate > 10} />
      </View>

      {/* Top produits */}
      <View style={s.card}>
        <Text style={s.cardTitle}>Produits les plus vendus</Text>
        {topProducts.length ? topProducts.map((p, i) => (
          <View key={`${p.name}-${i}`} style={[s.row, i > 0 && s.divider]}>
            <Text style={s.rank}>{i + 1}</Text>
            <View style={{ flex: 1, gap: 2 }}>
              <Text style={s.rowTitle} numberOfLines={1}>{p.name}</Text>
              <Text style={s.rowMeta}>{`${p.qty} vendu${p.qty > 1 ? "s" : ""}`}</Text>
            </View>
            <Text style={s.rowValue}>{money(p.revenue)}</Text>
          </View>
        )) : <Text style={s.empty}>Aucune vente payée sur cette période.</Text>}
      </View>

      {/* Moyens de paiement */}
      <View style={s.card}>
        <Text style={s.cardTitle}>Moyens de paiement</Text>
        {methods.length ? methods.map(([label, value], i) => (
          <View key={label} style={{ gap: 6 }}>
            <View style={s.barHead}>
              <Text style={s.rowTitle}>{label}</Text>
              <Text style={s.rowValue}>{`${money(value)} · ${pct(cur.revenue ? (value / cur.revenue) * 100 : 0)}`}</Text>
            </View>
            <View style={s.barTrack}><View style={[s.barFill, { width: `${cur.revenue ? Math.max(2, (value / cur.revenue) * 100) : 0}%`, backgroundColor: i === 0 ? "#C8441A" : s._text }]} /></View>
          </View>
        )) : <Text style={s.empty}>Pas encore de paiement sur cette période.</Text>}
      </View>

      {/* Logistique & comptabilité */}
      <View style={s.card}>
        <Text style={s.cardTitle}>Logistique & factures</Text>
        <Line s={s} label="Livraisons à domicile" value={String(cur.paid.length - pickupCount)} />
        <Line s={s} label="Retraits en boutique" value={String(pickupCount)} />
        <Line s={s} label="Frais de livraison encaissés" value={money(cur.shipping)} />
        <Line s={s} label="Factures émises" value={`${invoiced} / ${cur.paid.length}`} last />
      </View>

      <Pressable accessibilityRole="button" onPress={() => void exportCsv()} disabled={!cur.inRange.length} style={[s.exportBtn, !cur.inRange.length && { opacity: 0.4 }]}>
        <Text style={s.exportTxt}>Exporter les commandes (CSV)</Text>
      </Pressable>
      <Text style={s.note}>{`Montants en ${currency === "USD" ? "dollars" : "francs congolais"}, calculés sur les commandes payées de votre boutique (hors annulations). L'export s'ouvre dans Excel ou Google Sheets.`}</Text>
      <View style={{ height: 110 }} />
    </ScrollView>
  );
}

function Kpi({ s, label, value, sub, warn }: { s: Styles; label: string; value: string; sub: string; warn?: boolean }) {
  return (
    <View style={s.kpi}>
      <Text style={s.kpiLabel}>{label}</Text>
      <Text style={[s.kpiValue, warn && { color: "#C8441A" }]} numberOfLines={1} adjustsFontSizeToFit>{value}</Text>
      <Text style={s.kpiSub} numberOfLines={1}>{sub}</Text>
    </View>
  );
}

function Line({ s, label, value, last }: { s: Styles; label: string; value: string; last?: boolean }) {
  return (
    <View style={[s.line, !last && s.divider]}>
      <Text style={s.lineLabel}>{label}</Text>
      <Text style={s.rowValue}>{value}</Text>
    </View>
  );
}

type Styles = ReturnType<typeof makeStyles>;

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0A0A0A" : "#FFFFFF";
  const card = isDark ? "#161616" : "#F6F5F2";
  const border = isDark ? "rgba(255,255,255,0.09)" : "rgba(0,0,0,0.07)";
  const surface = isDark ? "rgba(255,255,255,0.05)" : "#ECEBE7";
  const text = isDark ? "#FAFAFA" : "#141414";
  const muted = isDark ? "#A3A3A3" : "#6B6B6B";
  const onInk = isDark ? "#141414" : "#FFFFFF";
  return {
    _bg: bg,
    _text: text,
    ...StyleSheet.create({
      scroll: { padding: 12, gap: 10 },
      periods: { flexDirection: "row", backgroundColor: surface, borderRadius: 12, padding: 3, gap: 3 },
      period: { flex: 1, height: 30, borderRadius: 9, alignItems: "center", justifyContent: "center" },
      periodActive: { backgroundColor: text },
      periodTxt: { color: muted, fontSize: 12, fontWeight: "700" },
      periodTxtActive: { color: onInk, fontWeight: "900" },
      curRow: { flexDirection: "row", alignItems: "center", gap: 6 },
      curLabel: { color: muted, fontSize: 11.5, fontWeight: "700", marginRight: 2 },
      curChip: { height: 28, paddingHorizontal: 10, borderRadius: 14, alignItems: "center", justifyContent: "center", backgroundColor: surface },
      error: { color: "#B91C1C", fontSize: 12.5, fontWeight: "700" },
      hero: { borderRadius: 14, backgroundColor: "#141414", padding: 14, gap: 2 },
      heroLabel: { color: "rgba(255,255,255,0.7)", fontSize: 12, fontWeight: "600" },
      heroValue: { color: "#FFFFFF", fontSize: 24, fontWeight: "900", letterSpacing: -0.5 },
      heroDelta: { fontSize: 12, fontWeight: "800" },
      chart: { flexDirection: "row", alignItems: "flex-end", height: 104, marginTop: 10, gap: 5 },
      chartCol: { flex: 1, alignItems: "center", gap: 4 },
      chartTrack: { height: 84, width: "100%", justifyContent: "flex-end", alignItems: "center" },
      chartBar: { width: "70%", maxWidth: 22, borderRadius: 5 },
      chartLabel: { color: "rgba(255,255,255,0.6)", fontSize: 10, textTransform: "capitalize" },
      kpis: { flexDirection: "row", flexWrap: "wrap", gap: 8 },
      kpi: { flexBasis: "47%", flexGrow: 1, borderRadius: 12, borderWidth: 1, borderColor: border, backgroundColor: card, paddingHorizontal: 12, paddingVertical: 10, gap: 2 },
      kpiLabel: { color: muted, fontSize: 11.5, fontWeight: "600" },
      kpiValue: { color: text, fontSize: 17, fontWeight: "900", letterSpacing: -0.3 },
      kpiSub: { color: muted, fontSize: 11 },
      card: { borderRadius: 12, borderWidth: 1, borderColor: border, backgroundColor: card, padding: 12, gap: 8 },
      cardTitle: { color: text, fontSize: 13.5, fontWeight: "900" },
      row: { flexDirection: "row", alignItems: "center", gap: 10, paddingTop: 8 },
      divider: { borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: border },
      rank: { color: muted, fontSize: 12, fontWeight: "900", width: 16 },
      rowTitle: { color: text, fontSize: 12.5, fontWeight: "700", flexShrink: 1 },
      rowMeta: { color: muted, fontSize: 11 },
      rowValue: { color: text, fontSize: 12.5, fontWeight: "900" },
      empty: { color: muted, fontSize: 12, lineHeight: 17 },
      barHead: { flexDirection: "row", justifyContent: "space-between", alignItems: "baseline", gap: 10 },
      barTrack: { height: 6, borderRadius: 3, backgroundColor: surface, overflow: "hidden" },
      barFill: { height: 6, borderRadius: 3 },
      line: { flexDirection: "row", justifyContent: "space-between", alignItems: "center", paddingTop: 8, gap: 10 },
      lineLabel: { color: muted, fontSize: 12, flex: 1 },
      exportBtn: { height: 42, borderRadius: 21, backgroundColor: text, alignItems: "center", justifyContent: "center" },
      exportTxt: { color: onInk, fontSize: 13, fontWeight: "900" },
      note: { color: muted, fontSize: 11, lineHeight: 16, textAlign: "center" },
    }),
  };
}
