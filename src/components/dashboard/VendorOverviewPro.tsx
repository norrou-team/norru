import React, { useCallback, useEffect, useMemo, useState } from "react";
import { ActivityIndicator, Image, Pressable, RefreshControl, ScrollView, StyleSheet, Text, View, useWindowDimensions } from "react-native";
import { listLiveEvents, type LiveCommerceEvent } from "../../api/liveCommerce";
import Svg, { Circle, Defs, LinearGradient, Line, Path, Stop } from "react-native-svg";

import { apiPostJson } from "../../api/http";
import { endpoints } from "../../api/endpoints";
import ShopVerificationCard from "./ShopVerificationCard";
import { SkeletonBlock, SkeletonProvider } from "../common/SkeletonBlocks";
import { useAuth } from "../../auth/AuthContext";
import { useTheme } from "../../context/ThemeContext";
import { convertCurrencyAmount } from "../../context/CurrencyContext";

/**
 * Vue d'ensemble fournisseur — simple et professionnelle, uniquement des données réelles :
 * ventes 7 jours (commandes), trafic horaire, parcours d'achat, top produits, alertes, géographie.
 */

type LiveMetrics = {
  active_users?: number;
  metrics?: Record<string, number>;
  changes?: Record<string, number>;
  recent_counts?: Record<string, number>;
  top_products?: { product_id?: number | string; name?: string; image_url?: string | null; views?: number | string; carts?: number | string; purchases?: number | string; revenue?: number | string; currency?: string }[];
  geo_distribution?: { country?: string; events?: number | string; visitors?: number | string }[];
  conversion_rate?: number;
  bounce_rate?: number;
  avg_duration?: number;
  hourly_trends?: { hour?: number | string; value?: number | string }[];
};

type Insights = { alerts?: { type?: string; title?: string; message?: string }[] };

type VendorOrder = {
  date?: string;
  payment?: { total?: number; status?: string; currency?: string };
  paid?: boolean;
  stage?: number;
};

const ACCENT = "#C8441A";

const n = (v: unknown) => {
  const x = Number(v ?? 0);
  return Number.isFinite(x) ? x : 0;
};
const fmt = (v: unknown) => Math.round(n(v)).toLocaleString("fr-FR");
const normCur = (c?: string): "CDF" | "USD" => (String(c || "").toUpperCase() === "USD" ? "USD" : "CDF");
const fmtMoney = (v: unknown, currency: "CDF" | "USD" = "CDF") => {
  const x = n(v);
  if (currency === "USD") return `${x.toLocaleString("fr-FR", { maximumFractionDigits: x >= 1000 ? 0 : 2 })} $`;
  if (x >= 1_000_000) return `${(x / 1_000_000).toFixed(1).replace(".", ",").replace(",0", "")} M FC`;
  if (x >= 10_000) return `${Math.round(x / 1000).toLocaleString("fr-FR")} k FC`;
  return `${Math.round(x).toLocaleString("fr-FR")} FC`;
};
const fmtPct = (v: unknown) => `${n(v).toFixed(1).replace(".", ",").replace(",0", "")} %`;
const fmtDelta = (v: unknown) => {
  const x = n(v);
  return `${x > 0 ? "+" : ""}${x.toFixed(1).replace(".", ",").replace(",0", "")} %`;
};
const fmtDuration = (s: unknown) => {
  const t = Math.round(n(s));
  if (t <= 0) return "0 s";
  const m = Math.floor(t / 60);
  return m > 0 ? `${m} min ${String(t % 60).padStart(2, "0")}` : `${t} s`;
};

function dayKey(d: Date) {
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;
}

export function VendorOverviewPro({
  shopName,
  headerMetrics,
  liveMetrics,
  insights,
  loading,
  refreshing,
  error,
  onRefresh,
  onOpenOrders,
  onOpenProducts,
  onOpenLive,
  onNavigate,
}: {
  /** Ouvre une section du tableau de bord (normes de mise en ligne). */
  onNavigate?: (section: string) => void;
  /** Sans identifiant : préparer un live. Avec identifiant : rejoindre ce live dans le studio. */
  onOpenLive?: (liveId?: number) => void;
  shopName: string;
  headerMetrics: Record<string, number>;
  liveMetrics: LiveMetrics | null;
  insights: Insights | null;
  loading: boolean;
  refreshing: boolean;
  error: string | null;
  onRefresh: () => void;
  onOpenOrders: () => void;
  onOpenProducts: () => void;
}) {
  const { mode } = useTheme();
  const { sessionId, user } = useAuth();
  const isDark = mode === "dark";
  const s = useMemo(() => makeStyles(isDark), [isDark]);
  const { width } = useWindowDimensions();
  const [orders, setOrders] = useState<VendorOrder[]>([]);
  const [ordersLoaded, setOrdersLoaded] = useState(false);
  const [chartMode, setChartMode] = useState<"revenue" | "orders">("revenue");
  const [selectedDay, setSelectedDay] = useState<number | null>(null);

  const loadOrders = useCallback(async () => {
    if (!sessionId) return;
    const res = await apiPostJson<{ success?: boolean; orders?: VendorOrder[] }>(
      endpoints.products.mobileOrders.path,
      { action: "list", boutique_id: user?.boutique_id ?? 0, limit: 200 },
      { sessionId, timeoutMs: 12000 }
    );
    if (res.ok && res.data?.success) setOrders(res.data.orders ?? []);
    setOrdersLoaded(true);
  }, [sessionId, user?.boutique_id]);

  useEffect(() => { void loadOrders(); }, [loadOrders]);

  // Lives de la boutique (bilan réel : spectateurs, paniers, commandes et paiements confirmés).
  const [lives, setLives] = useState<LiveCommerceEvent[]>([]);
  const loadLives = useCallback(async () => {
    if (!sessionId) return;
    const res = await listLiveEvents({ mine: true, include_inactive: true }, { sessionId, timeoutMs: 12000 });
    if (res.ok && res.data.success) setLives((res.data.lives || []).filter((l) => l.status === "live" || l.status === "ended").slice(0, 20));
  }, [sessionId]);
  useEffect(() => { void loadLives(); }, [loadLives]);
  const liveNow = lives.find((l) => l.status === "live");
  const liveTotals = lives.reduce((acc, l) => {
    const st = l.stats || ({} as NonNullable<LiveCommerceEvent["stats"]>);
    acc.orders += n(st.orders);
    acc.paid += n(st.orders_paid);
    acc.carts += n(st.cart_adds);
    acc.peak = Math.max(acc.peak, n(l.peak_viewers));
    if (n(st.revenue) > 0) {
      const cur = String(st.revenue_currency || "CDF").toUpperCase() === "USD" ? "USD" : "CDF";
      acc.revenue[cur] = (acc.revenue[cur] || 0) + n(st.revenue);
    }
    return acc;
  }, { orders: 0, paid: 0, carts: 0, peak: 0, revenue: {} as Record<string, number> });
  const revenueText = Object.entries(liveTotals.revenue).map(([cur, v]) => (cur === "USD" ? `${v.toLocaleString("fr-FR", { maximumFractionDigits: 2 })} USD` : `${Math.round(v).toLocaleString("fr-FR")} FC`)).join(" · ") || "0";

  // Devise principale : celle de la majorité des commandes payées (on n'additionne jamais dollars et francs).
  const mainCurrency = useMemo(() => {
    let usd = 0; let cdf = 0;
    for (const o of orders) { if (o.stage === -1) continue; if (normCur(o.payment?.currency) === "USD") usd++; else cdf++; }
    return usd > cdf ? "USD" : "CDF";
  }, [orders]);

  // Ventes des 7 derniers jours (commandes payées, hors annulées)
  const days = useMemo(() => {
    const out: { key: string; label: string; revenue: number; count: number }[] = [];
    const now = new Date();
    for (let i = 6; i >= 0; i--) {
      const d = new Date(now.getFullYear(), now.getMonth(), now.getDate() - i);
      out.push({ key: dayKey(d), label: d.toLocaleDateString("fr-FR", { weekday: "short" }).replace(".", ""), revenue: 0, count: 0 });
    }
    for (const o of orders) {
      if (o.stage === -1) continue;
      const paid = o.paid ?? /pay|paid|complet|success/i.test(String(o.payment?.status || ""));
      if (!paid) continue;
      const d = new Date(String(o.date || "").replace(" ", "T"));
      if (isNaN(d.getTime())) continue;
      const bucket = out.find((x) => x.key === dayKey(d));
      if (bucket) {
        // Chaque commande au montant réellement payé, converti dans la devise affichée (francs et dollars ne s'additionnent pas tels quels).
        bucket.revenue += convertCurrencyAmount(n(o.payment?.total), normCur(o.payment?.currency), mainCurrency);
        bucket.count += 1;
      }
    }
    return out;
  }, [orders, mainCurrency]);
  const mainCount = useMemo(() => days.length ? orders.filter((o) => {
    if (o.stage === -1) return false;
    const paid = o.paid ?? /pay|paid|complet|success/i.test(String(o.payment?.status || ""));
    const d = new Date(String(o.date || "").replace(" ", "T"));
    return paid && !isNaN(d.getTime()) && d.getTime() >= new Date(new Date().getFullYear(), new Date().getMonth(), new Date().getDate() - 6).getTime();
  }).length : 0, [orders, mainCurrency, days]);

  const weekRevenue = days.reduce((a, d) => a + d.revenue, 0);
  const weekOrders = days.reduce((a, d) => a + d.count, 0);
  const toProcess = orders.filter((o) => (o.paid ?? false) && (o.stage ?? 0) === 0).length || n(headerMetrics.orders_pending);
  const inTransit = orders.filter((o) => (o.stage ?? 0) === 1 || (o.stage ?? 0) === 2).length;

  const metrics = liveMetrics?.metrics || {};
  const changes = liveMetrics?.changes || {};
  const recent = liveMetrics?.recent_counts || {};
  const visits = n(metrics.visits || headerMetrics.pageviews_today);
  const pageViews = n(headerMetrics.pageviews_today || metrics.page_views);
  const productViews = n(metrics.product_views || recent.product_view || recent.product_views);
  const carts = n(metrics.add_to_carts || recent.add_to_cart || recent.add_to_carts);
  const purchases = n(metrics.purchases || headerMetrics.orders_completed_today);
  const hourly = (liveMetrics?.hourly_trends || []).map((h) => n(h.value));
  const rating = n(headerMetrics.avg_rating || headerMetrics.product_avg_rating);
  const reviews = n(headerMetrics.reviews_count || headerMetrics.product_reviews_count);
  const followers = n(headerMetrics.followers_count || headerMetrics.subscribers_active);

  const chartW = Math.min(width, 720) - 32 - 32;
  const series = days.map((d) => (chartMode === "revenue" ? d.revenue : d.count));
  const maxVal = Math.max(1, ...series);
  const focus = selectedDay ?? 6;

  const funnelBase = Math.max(productViews, carts, purchases, 1);
  const geoTotal = (liveMetrics?.geo_distribution || []).reduce((a, g) => a + n(g.events), 0);

  return (
    <ScrollView
      style={{ flex: 1 }}
      contentContainerStyle={s.scroll}
      showsVerticalScrollIndicator={false}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => { onRefresh(); void loadOrders(); void loadLives(); }} tintColor={s._text} />}
    >
      {/* En-tête */}
      <View style={{ gap: 3 }}>
        <Text style={s.hello}>{`Bonjour${shopName ? ", " + shopName : ""}`}</Text>
        <Text style={s.meta}>
          {`${new Date().toLocaleDateString("fr-FR", { weekday: "long", day: "numeric", month: "long" })} · ★ ${rating > 0 ? rating.toFixed(1).replace(".", ",") : "0,0"} (${fmt(reviews)} avis) · ${fmt(followers)} abonnés`}
        </Text>
      </View>
      {/* Boutique pas encore en ligne : normes à remplir et vérification */}
      <ShopVerificationCard onNavigate={onNavigate} />

      {error ? <View style={s.notice}><Text style={s.noticeText}>{error}</Text></View> : null}

      {/* Premier chargement : squelette à la forme de l'aperçu (pas de chiffres à 0 provisoires). */}
      {!ordersLoaded || (loading && Object.keys(headerMetrics).length === 0) ? (
        <SkeletonProvider>
          <View style={{ gap: 12 }}>
            <View style={s.kpiGrid}>
              {[0, 1, 2, 3].map((i) => <SkeletonBlock key={i} color={s._grid} style={{ flexGrow: 1, flexBasis: "45%", height: 78, borderRadius: 14 }} />)}
            </View>
            <SkeletonBlock color={s._grid} style={{ height: 190, borderRadius: 16 }} />
            <SkeletonBlock color={s._grid} style={{ height: 120, borderRadius: 16 }} />
            {[0, 1, 2].map((i) => (
              <View key={i} style={{ flexDirection: "row", gap: 10, alignItems: "center" }}>
                <SkeletonBlock color={s._grid} style={{ width: 44, height: 44, borderRadius: 10 }} />
                <View style={{ flex: 1, gap: 6 }}>
                  <SkeletonBlock color={s._grid} style={{ width: "70%", height: 11, borderRadius: 6 }} />
                  <SkeletonBlock color={s._grid} style={{ width: "40%", height: 11, borderRadius: 6 }} />
                </View>
              </View>
            ))}
          </View>
        </SkeletonProvider>
      ) : (<>

      {/* À traiter */}
      {toProcess > 0 ? (
        <Pressable accessibilityRole="button" onPress={onOpenOrders} style={s.todo}>
          <View style={{ flex: 1, gap: 2 }}>
            <Text style={s.todoTitle}>{`${toProcess} commande${toProcess > 1 ? "s" : ""} à préparer`}</Text>
            <Text style={s.todoText}>{inTransit ? `${inTransit} en cours d'expédition · ` : ""}Les clients sont notifiés à chaque étape.</Text>
          </View>
          <Text style={s.todoLink}>Traiter</Text>
        </Pressable>
      ) : null}

      {/* KPI */}
      <View style={s.kpiGrid}>
        <Kpi s={s} label="Chiffre d'affaires · 7 j" value={fmtMoney(weekRevenue, mainCurrency)} sub={`${fmt(weekOrders)} commande${weekOrders > 1 ? "s" : ""} payée${weekOrders > 1 ? "s" : ""}`} />
        <Kpi s={s} label="Panier moyen" value={fmtMoney(mainCount ? weekRevenue / mainCount : 0, mainCurrency)} sub={mainCurrency === "USD" ? "en dollars, sur 7 jours" : "en francs, sur 7 jours"} />
        <Kpi s={s} label="Visiteurs aujourd'hui" value={fmt(visits)} sub={`${fmtDelta(headerMetrics.delta_pageviews || changes.visits)} vs hier`} tone={n(headerMetrics.delta_pageviews || changes.visits) >= 0 ? "up" : "down"} />
        <Kpi s={s} label="Taux de conversion" value={fmtPct(liveMetrics?.conversion_rate)} sub={`${fmt(purchases)} achat${purchases > 1 ? "s" : ""} aujourd'hui`} />
      </View>

      {/* Ventes 7 jours */}
      <View style={s.card}>
        <View style={s.cardHead}>
          <Text style={s.cardTitle}>Ventes · 7 derniers jours</Text>
          <View style={s.segment}>
            {([["revenue", "CA"], ["orders", "Commandes"]] as const).map(([k, label]) => (
              <Pressable key={k} accessibilityRole="tab" accessibilityState={{ selected: chartMode === k }} onPress={() => setChartMode(k)} style={[s.segItem, chartMode === k && s.segItemActive]}>
                <Text style={[s.segText, chartMode === k && s.segTextActive]}>{label}</Text>
              </Pressable>
            ))}
          </View>
        </View>
        <View>
          <Text style={s.bigValue}>{chartMode === "revenue" ? fmtMoney(days[focus]?.revenue, mainCurrency) : fmt(days[focus]?.count)}</Text>
          <Text style={s.meta}>{focus === 6 ? "Aujourd'hui" : days[focus]?.label}</Text>
        </View>
        <View style={[s.bars, { width: chartW }]}>
          {days.map((d, i) => {
            const v = series[i];
            const h = Math.max(4, Math.round((v / maxVal) * 120));
            const active = i === focus;
            return (
              <Pressable key={d.key} accessibilityRole="button" accessibilityLabel={`${d.label} : ${chartMode === "revenue" ? fmtMoney(d.revenue, mainCurrency) : d.count + " commandes"}`} onPress={() => setSelectedDay(i)} style={s.barCol}>
                <View style={s.barTrack}>
                  <View style={[s.bar, { height: h, backgroundColor: active ? ACCENT : s._text, opacity: v > 0 || active ? 1 : 0.18 }]} />
                </View>
                <Text style={[s.barLabel, active && { color: s._text, fontWeight: "900" }]}>{i === 6 ? "Auj." : d.label}</Text>
              </Pressable>
            );
          })}
        </View>
        {weekOrders === 0 ? <Text style={s.meta}>Aucune vente payée sur les 7 derniers jours.</Text> : null}
      </View>

      {/* Trafic aujourd'hui */}
      <View style={s.card}>
        <View style={s.cardHead}>
          <Text style={s.cardTitle}>Trafic · aujourd'hui</Text>
          <View style={s.row}><View style={s.liveDot} /><Text style={s.meta}>{`${fmt(liveMetrics?.active_users)} en ligne`}</Text></View>
        </View>
        <LineChart values={hourly} width={chartW} height={110} color={s._text} grid={s._grid} />
        <View style={s.hours}><Text style={s.axis}>00 h</Text><Text style={s.axis}>12 h</Text><Text style={s.axis}>23 h</Text></View>
        <View style={s.statsRow}>
          <Stat s={s} label="Visites" value={fmt(visits)} />
          <Stat s={s} label="Pages vues" value={fmt(pageViews)} />
          <Stat s={s} label="Rebond" value={fmtPct(liveMetrics?.bounce_rate)} />
          <Stat s={s} label="Durée moy." value={fmtDuration(liveMetrics?.avg_duration)} />
        </View>
      </View>

      {/* Parcours d'achat */}
      <View style={s.card}>
        <Text style={s.cardTitle}>Parcours d'achat · aujourd'hui</Text>
        {([
          ["Vues produit", productViews],
          ["Ajouts au panier", carts],
          ["Achats", purchases],
        ] as const).map(([label, value], i) => (
          <View key={label} style={{ gap: 6 }}>
            <View style={s.funnelHead}>
              <Text style={s.funnelLabel}>{label}</Text>
              <Text style={s.funnelValue}>
                {fmt(value)}
                {i > 0 && productViews > 0 ? <Text style={s.meta}>{`  ${fmtPct((value / productViews) * 100)}`}</Text> : null}
              </Text>
            </View>
            <View style={s.funnelTrack}>
              <View style={[s.funnelFill, { width: `${Math.max(2, (value / funnelBase) * 100)}%`, backgroundColor: i === 2 ? ACCENT : s._text }]} />
            </View>
          </View>
        ))}
      </View>

      {/* Live shopping : ce que les lives rapportent vraiment */}
      <View style={s.card}>
        <View style={s.cardHead}>
          <Text style={s.cardTitle}>Live shopping</Text>
          {onOpenLive ? (
            <Pressable accessibilityRole="button" onPress={() => onOpenLive()} hitSlop={8}>
              <Text style={s.link}>{liveNow ? "Nouveau live" : "Préparer un live"}</Text>
            </Pressable>
          ) : null}
        </View>
        {liveNow ? (
          <Pressable accessibilityRole="button" accessibilityLabel={`Ouvrir le studio du live ${liveNow.title}`} onPress={() => onOpenLive?.(Number(liveNow.id))} style={({ pressed }) => [s.liveNow, pressed && { opacity: 0.9 }]}>
            <View style={{ flex: 1, gap: 3 }}>
              <View style={s.liveBadge}><View style={s.liveBadgeDot} /><Text style={s.liveBadgeText}>EN DIRECT</Text></View>
              <Text style={s.todoTitle} numberOfLines={1}>{liveNow.title}</Text>
              <Text style={s.todoText} numberOfLines={1}>{`${fmt(liveNow.stats?.viewers)} spectateurs · ${fmt(liveNow.stats?.cart_adds)} paniers · ${fmt(liveNow.stats?.orders)} commandes`}</Text>
            </View>
            <View style={s.liveCta}><Text style={s.liveCtaText}>Ouvrir le studio</Text></View>
          </Pressable>
        ) : null}
        <View style={s.statsRow}>
          <Stat s={s} label="Lives" value={fmt(lives.length)} />
          <Stat s={s} label="Pic spect." value={fmt(liveTotals.peak)} />
          <Stat s={s} label="Paniers" value={fmt(liveTotals.carts)} />
          <Stat s={s} label="Payées" value={`${fmt(liveTotals.paid)}/${fmt(liveTotals.orders)}`} />
        </View>
        <Text style={s.meta}>{`Encaissé grâce aux lives : ${revenueText}`}</Text>
        {/* Lives passés : carrousel horizontal, la carte garde la même hauteur quel que soit le nombre de lives */}
        {lives.filter((l) => l.status !== "live").length ? (
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8 }} style={{ marginHorizontal: -2 }}>
            {lives.filter((l) => l.status !== "live").slice(0, 12).map((l) => {
              const paid = n(l.stats?.orders_paid);
              const day = new Date(String(l.started_at || l.created_at || "").replace(" ", "T"));
              return (
                <View key={l.id} style={s.liveChip}>
                  <Text style={s.liveChipDate}>{Number.isNaN(day.getTime()) ? "Live" : day.toLocaleDateString("fr-FR", { day: "numeric", month: "short" })}</Text>
                  <Text style={s.liveChipTitle} numberOfLines={2}>{l.title}</Text>
                  <Text style={s.meta} numberOfLines={1}>{`Pic ${fmt(l.peak_viewers)} · ${fmt(l.stats?.cart_adds)} paniers`}</Text>
                  <Text style={[s.liveChipPaid, paid > 0 && { color: "#15803D" }]}>{paid > 0 ? `${paid} payée${paid > 1 ? "s" : ""}` : "Aucune vente"}</Text>
                </View>
              );
            })}
          </ScrollView>
        ) : null}
        {lives.length === 0 ? <Text style={s.meta}>Aucun live pour l'instant. Préparez-en un : vos produits, vos prix du live, puis vous passez en direct.</Text> : null}
      </View>

      {/* Top produits */}
      <View style={s.card}>
        <View style={s.cardHead}>
          <Text style={s.cardTitle}>Top produits · 24 h</Text>
          <Pressable accessibilityRole="button" onPress={onOpenProducts} hitSlop={8}><Text style={s.link}>Catalogue</Text></Pressable>
        </View>
        {(liveMetrics?.top_products || []).slice(0, 5).map((p, i) => (
          <View key={`${p.product_id}-${i}`} style={[s.prodRow, i > 0 && s.divider]}>
            <Text style={s.rank}>{i + 1}</Text>
            <View style={s.thumb}>{p.image_url ? <Image source={{ uri: p.image_url }} style={StyleSheet.absoluteFillObject} /> : null}</View>
            <View style={{ flex: 1, gap: 2 }}>
              <Text style={s.prodName} numberOfLines={1}>{p.name || `Produit #${p.product_id}`}</Text>
              <Text style={s.meta}>{`${fmt(p.views)} vues · ${fmt(p.carts)} paniers · ${fmt(p.purchases)} ventes`}</Text>
            </View>
            <Text style={s.prodRevenue}>{fmtMoney(p.revenue, normCur(p.currency))}</Text>
          </View>
        ))}
        {!(liveMetrics?.top_products || []).length ? <Text style={s.meta}>Aucune consultation de produit sur les dernières 24 h.</Text> : null}
      </View>

      {/* Alertes */}
      {(insights?.alerts || []).length ? (
        <View style={s.card}>
          <Text style={s.cardTitle}>À surveiller</Text>
          {(insights?.alerts || []).slice(0, 4).map((a, i) => (
            <View key={i} style={[s.alertRow, i > 0 && s.divider]}>
              <View style={[s.alertDot, { backgroundColor: a.type === "warning" ? ACCENT : a.type === "success" ? "#15803D" : s._muted }]} />
              <Text style={s.alertText}>{a.title || a.message}</Text>
            </View>
          ))}
        </View>
      ) : null}

      {/* Géographie */}
      {(liveMetrics?.geo_distribution || []).length ? (
        <View style={s.card}>
          <Text style={s.cardTitle}>Provenance des visiteurs</Text>
          {(liveMetrics?.geo_distribution || []).slice(0, 5).map((g, i) => {
            const pct = geoTotal > 0 ? (n(g.events) / geoTotal) * 100 : 0;
            return (
              <View key={`${g.country}-${i}`} style={{ gap: 6 }}>
                <View style={s.funnelHead}>
                  <Text style={s.funnelLabel}>{g.country || "Non détecté"}</Text>
                  <Text style={s.funnelValue}>{fmtPct(pct)}</Text>
                </View>
                <View style={s.funnelTrack}><View style={[s.funnelFill, { width: `${Math.max(2, pct)}%`, backgroundColor: s._text }]} /></View>
              </View>
            );
          })}
        </View>
      ) : null}

      {/* Boutique */}
      <View style={s.card}>
        <Text style={s.cardTitle}>Ma boutique</Text>
        <View style={s.statsRow}>
          <Stat s={s} label="Produits" value={fmt(headerMetrics.products_count)} />
          <Stat s={s} label="Stock faible" value={fmt(headerMetrics.low_stock_products)} warn={n(headerMetrics.low_stock_products) > 0} />
          <Stat s={s} label="Messages" value={fmt(headerMetrics.unread_messages)} warn={n(headerMetrics.unread_messages) > 0} />
          <Stat s={s} label="Abonnés" value={fmt(followers)} />
        </View>
      </View>

      </>)}
      <View style={{ height: 120 }} />
    </ScrollView>
  );
}

function Kpi({ s, label, value, sub, tone }: { s: Styles; label: string; value: string; sub: string; tone?: "up" | "down" }) {
  return (
    <View style={s.kpi}>
      <Text style={s.kpiLabel} numberOfLines={1}>{label}</Text>
      <Text style={s.kpiValue} numberOfLines={1} adjustsFontSizeToFit>{value}</Text>
      <Text style={[s.kpiSub, tone === "up" && { color: "#15803D" }, tone === "down" && { color: "#B91C1C" }]} numberOfLines={1}>{sub}</Text>
    </View>
  );
}

function Stat({ s, label, value, warn }: { s: Styles; label: string; value: string; warn?: boolean }) {
  return (
    <View style={s.stat}>
      <Text style={[s.statValue, warn && { color: ACCENT }]} numberOfLines={1}>{value}</Text>
      <Text style={s.statLabel} numberOfLines={1}>{label}</Text>
    </View>
  );
}

/** Courbe d'activité horaire (aire + ligne), sans dépendance externe. */
function LineChart({ values, width, height, color, grid }: { values: number[]; width: number; height: number; color: string; grid: string }) {
  const data = values.length >= 2 ? values : [0, 0];
  const max = Math.max(1, ...data);
  const stepX = width / (data.length - 1);
  const pts = data.map((v, i) => [i * stepX, height - 6 - (v / max) * (height - 16)] as const);
  const line = pts.map(([x, y], i) => `${i === 0 ? "M" : "L"}${x.toFixed(1)},${y.toFixed(1)}`).join(" ");
  const area = `${line} L${width.toFixed(1)},${height} L0,${height} Z`;
  const last = pts[pts.length - 1];
  return (
    <Svg width={width} height={height}>
      <Defs>
        <LinearGradient id="trafficFill" x1="0" y1="0" x2="0" y2="1">
          <Stop offset="0" stopColor={color} stopOpacity={0.16} />
          <Stop offset="1" stopColor={color} stopOpacity={0} />
        </LinearGradient>
      </Defs>
      {[0.25, 0.5, 0.75].map((r) => (
        <Line key={r} x1={0} x2={width} y1={height * r} y2={height * r} stroke={grid} strokeWidth={1} />
      ))}
      <Path d={area} fill="url(#trafficFill)" />
      <Path d={line} stroke={color} strokeWidth={2} fill="none" strokeLinejoin="round" strokeLinecap="round" />
      <Circle cx={last[0]} cy={last[1]} r={4} fill={ACCENT} />
    </Svg>
  );
}

type Styles = ReturnType<typeof makeStyles>;

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0F0F0F" : "#FFFFFF";
  const card = isDark ? "#181818" : "#FFFFFF";
  const border = isDark ? "rgba(255,255,255,0.09)" : "#E5E3DE";
  const surface = isDark ? "rgba(255,255,255,0.05)" : "#F1F0ED";
  const text = isDark ? "#F5F5F4" : "#141414";
  const muted = isDark ? "rgba(255,255,255,0.58)" : "#6B6B6B";
  const onInk = isDark ? "#141414" : "#FFFFFF";
  return {
    _text: text,
    _muted: muted,
    _grid: isDark ? "rgba(255,255,255,0.07)" : "#EFEDE8",
    ...StyleSheet.create({
      scroll: { padding: 16, gap: 14, backgroundColor: bg },
      row: { flexDirection: "row", alignItems: "center", gap: 6 },
      hello: { color: text, fontSize: 22, fontWeight: "900", letterSpacing: -0.4 },
      meta: { color: muted, fontSize: 12 },
      notice: { borderRadius: 12, backgroundColor: surface, padding: 12 },
      noticeText: { color: text, fontSize: 12.5, fontWeight: "600" },
      todo: { flexDirection: "row", alignItems: "center", gap: 12, borderRadius: 16, backgroundColor: text, padding: 16 },
      todoTitle: { color: onInk, fontSize: 15, fontWeight: "900" },
      todoText: { color: isDark ? "rgba(20,20,20,0.65)" : "rgba(255,255,255,0.7)", fontSize: 12 },
      todoLink: { color: ACCENT, fontSize: 14, fontWeight: "900" },
      kpiGrid: { flexDirection: "row", flexWrap: "wrap", gap: 10 },
      kpi: { flexBasis: "47%", flexGrow: 1, borderRadius: 16, borderWidth: 1, borderColor: border, backgroundColor: card, padding: 14, gap: 4 },
      kpiLabel: { color: muted, fontSize: 11.5, fontWeight: "600" },
      kpiValue: { color: text, fontSize: 20, fontWeight: "900", letterSpacing: -0.4 },
      kpiSub: { color: muted, fontSize: 11 },
      card: { borderRadius: 18, borderWidth: 1, borderColor: border, backgroundColor: card, padding: 16, gap: 14 },
      cardHead: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", gap: 10 },
      cardTitle: { color: text, fontSize: 15, fontWeight: "900" },
      link: { color: text, fontSize: 12.5, fontWeight: "800", textDecorationLine: "underline" },
      segment: { flexDirection: "row", backgroundColor: surface, borderRadius: 10, padding: 3 },
      segItem: { paddingHorizontal: 10, height: 28, borderRadius: 8, justifyContent: "center" },
      segItemActive: { backgroundColor: text },
      segText: { color: muted, fontSize: 11.5, fontWeight: "700" },
      segTextActive: { color: onInk, fontWeight: "900" },
      bigValue: { color: text, fontSize: 24, fontWeight: "900", letterSpacing: -0.5 },
      bars: { flexDirection: "row", alignItems: "flex-end", justifyContent: "space-between", height: 150 },
      barCol: { flex: 1, alignItems: "center", gap: 8 },
      barTrack: { height: 124, justifyContent: "flex-end" },
      bar: { width: 22, borderRadius: 6 },
      barLabel: { color: muted, fontSize: 10.5, textTransform: "capitalize" },
      liveDot: { width: 8, height: 8, borderRadius: 4, backgroundColor: "#15803D" },
      liveNow: { flexDirection: "row", alignItems: "center", gap: 10, borderRadius: 14, backgroundColor: text, padding: 12 },
      liveBadge: { alignSelf: "flex-start", flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 7, height: 18, borderRadius: 9, backgroundColor: ACCENT },
      liveBadgeDot: { width: 5, height: 5, borderRadius: 3, backgroundColor: "#FFFFFF" },
      liveBadgeText: { color: "#FFFFFF", fontSize: 9.5, fontWeight: "900", letterSpacing: 0.6 },
      liveCta: { height: 32, paddingHorizontal: 12, borderRadius: 16, backgroundColor: ACCENT, alignItems: "center", justifyContent: "center" },
      liveCtaText: { color: "#FFFFFF", fontSize: 12, fontWeight: "900" },
      liveChip: { width: 138, borderRadius: 12, borderWidth: 1, borderColor: border, backgroundColor: surface, padding: 10, gap: 3 },
      liveChipDate: { color: muted, fontSize: 10.5, fontWeight: "800", textTransform: "uppercase" },
      liveChipTitle: { color: text, fontSize: 12.5, fontWeight: "800", minHeight: 32 },
      liveChipPaid: { color: muted, fontSize: 11.5, fontWeight: "900" },
      hours: { flexDirection: "row", justifyContent: "space-between", marginTop: -6 },
      axis: { color: muted, fontSize: 10 },
      statsRow: { flexDirection: "row", borderTopWidth: 1, borderTopColor: border, paddingTop: 12 },
      stat: { flex: 1, gap: 2 },
      statValue: { color: text, fontSize: 15, fontWeight: "900" },
      statLabel: { color: muted, fontSize: 11 },
      funnelHead: { flexDirection: "row", justifyContent: "space-between", alignItems: "baseline" },
      funnelLabel: { color: text, fontSize: 13, fontWeight: "600" },
      funnelValue: { color: text, fontSize: 13.5, fontWeight: "900" },
      funnelTrack: { height: 8, borderRadius: 4, backgroundColor: surface, overflow: "hidden" },
      funnelFill: { height: 8, borderRadius: 4 },
      prodRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingTop: 12 },
      divider: { borderTopWidth: 1, borderTopColor: border },
      rank: { color: muted, fontSize: 13, fontWeight: "900", width: 16 },
      thumb: { width: 42, height: 42, borderRadius: 10, overflow: "hidden", backgroundColor: surface },
      prodName: { color: text, fontSize: 13, fontWeight: "800" },
      prodRevenue: { color: text, fontSize: 13, fontWeight: "900" },
      alertRow: { flexDirection: "row", alignItems: "flex-start", gap: 10, paddingTop: 10 },
      alertDot: { width: 8, height: 8, borderRadius: 4, marginTop: 5 },
      alertText: { flex: 1, color: text, fontSize: 13, lineHeight: 18 },
    }),
  };
}
