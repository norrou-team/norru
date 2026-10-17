import React, { useCallback, useEffect, useMemo, useRef, useState } from "react";
import AsyncStorage from "@react-native-async-storage/async-storage";
import { Ionicons } from "@expo/vector-icons";
import {
  ActivityIndicator,
  Alert,
  Linking,
  Modal,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from "react-native";
import { useSafeAreaInsets } from "react-native-safe-area-context";
import { WebView } from "react-native-webview";

import { endpoints } from "../../api/endpoints";
import { apiPostJson } from "../../api/http";
import { useAuth } from "../../auth/AuthContext";
import { useTheme } from "../../context/ThemeContext";
import { PickupScanner } from "../../components/commerce/PickupScanner";
import { openInvoicePdf } from "../../utils/invoice";
import { ProductThumb } from "../../components/common/ProductThumb";
import { SkeletonList } from "../../components/common/SkeletonBlocks";

/**
 * Commandes côté fournisseur — cycle normalisé synchronisé avec le suivi client :
 * À préparer → En préparation → Expédiée (ou Prête au retrait) → Livrée (ou Retirée).
 * Chaque étape notifie le client ; la facture est émise à l'expédition (ou à la demande).
 */

type FilterKey = "all" | "todo" | "preparing" | "shipped" | "delivered" | "unpaid" | "cancelled";
type FulfillStep = "prepare" | "ship" | "deliver" | "invoice";

type OrderItem = {
  product_id: number;
  image?: string | null;
  name: string;
  boutique_name?: string;
  size?: string;
  color?: string;
  qty: number;
  price: number;
};

type HistoryEntry = { code: string; label: string; note?: string; carrier?: string; tracking_number?: string; date?: string };

type MobileOrder = {
  id: string;
  payment_id: string;
  date: string;
  client: { id?: number; name: string; email: string; phone?: string; city?: string; country?: string };
  payment: { method: string; status: string; ref?: string; total: number; currency?: string };
  shipping: { status: string; tracking?: string; address?: string; amount?: number };
  status?: string;
  boutique?: string;
  items: OrderItem[];
  stage?: number;
  paid?: boolean;
  is_pickup?: boolean;
  stage_label?: string;
  history?: HistoryEntry[];
  invoice?: { number: string; issued_at?: string; pdf_url?: string } | null;
  received?: boolean;
};

type ApiResponse = { success: boolean; error?: string; orders?: MobileOrder[] };

const FILTERS: Array<{ key: FilterKey; label: string }> = [
  { key: "todo", label: "À traiter" },
  { key: "preparing", label: "En préparation" },
  { key: "shipped", label: "Expédiées" },
  { key: "delivered", label: "Livrées" },
  { key: "unpaid", label: "Paiement en attente" },
  { key: "cancelled", label: "Annulées" },
  { key: "all", label: "Toutes" },
];

function isCod(order: MobileOrder) {
  return /(livraison|cod|cash|esp[eè]ces)/i.test(order.payment?.method || "");
}

function canProcess(order: MobileOrder) {
  return Boolean(order.paid) || isCod(order);
}

/** Étape normalisée ; fallback sur le libellé pour les anciennes réponses API. */
function stageOf(order: MobileOrder): number {
  if (typeof order.stage === "number") return order.stage;
  const raw = String(order.shipping?.status || order.status || "").toLowerCase();
  if (/(annul|cancel|rembours|refund)/.test(raw)) return -1;
  if (/^(livr|deliver|complet|retir)/.test(raw)) return 3;
  if (/(exp|ship|pr[eê]te au retrait)/.test(raw)) return 2;
  if (/(pr[eé]p|process)/.test(raw)) return 1;
  return 0;
}

function bucketOf(order: MobileOrder): Exclude<FilterKey, "all"> {
  const stage = stageOf(order);
  if (stage === -1) return "cancelled";
  if (stage === 3) return "delivered";
  if (stage === 2) return "shipped";
  if (stage === 1) return "preparing";
  return canProcess(order) ? "todo" : "unpaid";
}

function labelOf(order: MobileOrder) {
  if (order.stage_label) return order.stage_label;
  const b = bucketOf(order);
  return { todo: "À préparer", preparing: "En préparation", shipped: order.is_pickup ? "Prête au retrait" : "Expédiée", delivered: order.is_pickup ? "Retirée" : "Livrée", unpaid: "Paiement en attente", cancelled: "Annulée" }[b];
}

function money(value: number, currency?: string) {
  const cur = String(currency || "CDF").toUpperCase();
  const n = Number(value || 0);
  if (cur === "USD") return `${n.toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} $`;
  if (cur === "EUR") return `${n.toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} €`;
  return `${n.toLocaleString("fr-FR", { maximumFractionDigits: 0 })} FC`;
}

function dateTime(value?: string) {
  if (!value) return "";
  const d = new Date(String(value).replace(" ", "T"));
  if (isNaN(d.getTime())) return value;
  return d.toLocaleDateString("fr-FR", { day: "numeric", month: "short" }) + " · " + d.toLocaleTimeString("fr-FR", { hour: "2-digit", minute: "2-digit" });
}

/** Ouverture depuis une notification : la commande est affichée et dépliée ; « scan » ouvre le scanner. */
export type OrdersFocus = { paymentId?: string; scan?: boolean; nonce: number };

export default function OrdersScreen({ focus }: { focus?: OrdersFocus | null } = {}) {
  const { mode } = useTheme();
  const { sessionId, user } = useAuth();
  const insets = useSafeAreaInsets();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);

  const [orders, setOrders] = useState<MobileOrder[]>([]);
  const [filter, setFilter] = useState<FilterKey>("todo");
  const [query, setQuery] = useState("");
  const [openId, setOpenId] = useState<string | null>(null);
  const [detailsId, setDetailsId] = useState<string | null>(null);
  const [syncedAt, setSyncedAt] = useState<number | null>(null);
  const [, setTick] = useState(0);
  const knownIds = useRef<Set<string> | null>(null);
  const [freshIds, setFreshIds] = useState<Set<string>>(new Set());
  const [loading, setLoading] = useState(true);
  const hasData = useRef(false);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);
  const [busyKey, setBusyKey] = useState<string | null>(null);
  const [shipForm, setShipForm] = useState<{ orderId: string; carrier: string; tracking: string; note: string } | null>(null);
  const [invoiceView, setInvoiceView] = useState<{ number: string; html: string; pdf_url?: string } | null>(null);
  const [scannerOpen, setScannerOpen] = useState(false);

  const loadOrders = useCallback(async () => {
    if (!sessionId || user?.type_user !== "fournisseur") {
      setOrders([]);
      setLoading(false);
      return;
    }
    setError(null);
    if (!hasData.current) setLoading(true);
    const res = await apiPostJson<ApiResponse>(
      endpoints.products.mobileOrders.path,
      { action: "list", boutique_id: user.boutique_id ?? 0, limit: 120 },
      { sessionId, timeoutMs: 12000 }
    );
    setLoading(false);
    if (!res.ok || !res.data.success) {
      setError(res.ok ? res.data.error || "Commandes non chargées." : res.error);
      return;
    }
    const list = (res.data.orders ?? []).map((o) => ({
      ...o,
      id: String(o.id || o.payment_id || ""),
      payment_id: String(o.payment_id || o.id || ""),
      items: o.items ?? [],
      client: o.client ?? { name: "Client", email: "" },
    }));
    hasData.current = true;
    // Commandes arrivées depuis l'ouverture de l'écran : marquées « Nouvelle ».
    if (knownIds.current) {
      const added = list.filter((o) => !knownIds.current!.has(String(o.id))).map((o) => String(o.id));
      if (added.length) setFreshIds((cur) => new Set([...cur, ...added]));
    }
    knownIds.current = new Set(list.map((o) => String(o.id)));
    setSyncedAt(Date.now());
    setOrders(list);
    void AsyncStorage.setItem(`nouru.vendor.orders.${user?.boutique_id ?? 0}`, JSON.stringify(list.slice(0, 60))).catch(() => undefined);
  }, [sessionId, user]);

  // Dernières commandes connues : affichage immédiat, puis synchronisation en arrière-plan.
  useEffect(() => {
    let alive = true;
    AsyncStorage.getItem(`nouru.vendor.orders.${user?.boutique_id ?? 0}`)
      .then((raw) => {
        if (!alive || !raw || hasData.current) return;
        try {
          const cached = JSON.parse(raw);
          if (Array.isArray(cached) && cached.length) { hasData.current = true; setOrders(cached); setLoading(false); }
        } catch { /* cache illisible */ }
      })
      .catch(() => undefined);
    return () => { alive = false; };
  }, [user?.boutique_id]);

  useEffect(() => { void loadOrders(); }, [loadOrders]);

  const focusDone = useRef<number | null>(null);
  useEffect(() => {
    if (!focus || focusDone.current === focus.nonce) return;
    if (focus.scan) setScannerOpen(true);
    if (!focus.paymentId) { focusDone.current = focus.nonce; return; }
    const target = orders.find((o) => String(o.payment_id) === String(focus.paymentId));
    if (!target && loading) return; // attend la liste
    focusDone.current = focus.nonce;
    setFilter("all");
    setQuery(String(focus.paymentId));
    if (target) setOpenId(target.id);
  }, [focus, orders, loading]);

  // Synchronisation régulière avec les paiements / actions client
  useEffect(() => {
    // Temps réel : synchronisation toutes les 10 s (paiements, arrivées en boutique, actions du client).
    const timer = setInterval(() => { void loadOrders(); }, 10_000);
    const ticker = setInterval(() => setTick((n) => n + 1), 5_000);
    return () => { clearInterval(timer); clearInterval(ticker); };
  }, [loadOrders]);

  useEffect(() => {
    if (!notice) return;
    const t = setTimeout(() => setNotice(null), 3500);
    return () => clearTimeout(t);
  }, [notice]);

  const refresh = useCallback(async () => {
    setRefreshing(true);
    await loadOrders();
    setRefreshing(false);
  }, [loadOrders]);

  const runStep = useCallback(async (order: MobileOrder, step: FulfillStep, extra: Record<string, string> = {}) => {
    if (!sessionId) return;
    setBusyKey(`${order.id}:${step}`);
    setError(null);
    const res = await apiPostJson<{ success: boolean; error?: string; status?: string; invoice?: { number: string } | null }>(
      endpoints.products.mobileOrders.path,
      { action: "fulfill", step, order_id: Number(order.id) || 0, payment_id: order.payment_id, boutique_id: user?.boutique_id ?? 0, ...extra },
      { sessionId, timeoutMs: 15000 }
    );
    setBusyKey(null);
    if (!res.ok || !res.data.success) {
      setError(res.ok ? res.data.error || "Action impossible." : res.error);
      return;
    }
    setShipForm(null);
    const inv = res.data.invoice?.number ? ` Facture ${res.data.invoice.number} envoyée au client.` : "";
    setNotice(step === "invoice" ? `Facture ${res.data.invoice?.number ?? ""} émise et envoyée au client.` : `Commande #${order.payment_id} : ${res.data.status}. Le client a été notifié.${inv}`);
    await loadOrders();
  }, [loadOrders, sessionId, user?.boutique_id]);

  const openInvoice = useCallback(async (order: MobileOrder) => {
    if (!sessionId) return;
    setBusyKey(`${order.id}:view`);
    const res = await apiPostJson<{ success: boolean; error?: string; invoice?: { number: string; html: string; pdf_url?: string } }>(
      endpoints.products.mobileOrders.path,
      { action: "shop_invoice", payment_id: order.payment_id, boutique_id: user?.boutique_id ?? 0 },
      { sessionId, timeoutMs: 12000 }
    );
    setBusyKey(null);
    if (res.ok && res.data.success && res.data.invoice?.html) setInvoiceView(res.data.invoice);
    else setError(res.ok ? res.data.error || "Facture indisponible." : res.error);
  }, [sessionId, user?.boutique_id]);

  const refund = useCallback((order: MobileOrder) => {
    Alert.alert("Rembourser la commande", `Confirmer le remboursement de la commande #${order.payment_id} ? Le client sera notifié.`, [
      { text: "Annuler", style: "cancel" },
      {
        text: "Rembourser",
        style: "destructive",
        onPress: async () => {
          if (!sessionId) return;
          const res = await apiPostJson<{ success: boolean; error?: string }>(
            endpoints.products.mobileOrders.path,
            { action: "update_status", order_id: Number(order.id) || 0, payment_id: order.payment_id, boutique_id: user?.boutique_id ?? 0, shipping_status: "Remboursée" },
            { sessionId, timeoutMs: 10000 }
          );
          if (!res.ok || !res.data.success) setError(res.ok ? res.data.error || "Remboursement impossible." : res.error);
          else { setNotice(`Commande #${order.payment_id} remboursée.`); await loadOrders(); }
        },
      },
    ]);
  }, [loadOrders, sessionId, user?.boutique_id]);

  const counts = useMemo(() => {
    const c: Record<FilterKey, number> = { all: orders.length, todo: 0, preparing: 0, shipped: 0, delivered: 0, unpaid: 0, cancelled: 0 };
    orders.forEach((o) => { c[bucketOf(o)] += 1; });
    return c;
  }, [orders]);

  const revenue = useMemo(
    () => orders.filter((o) => bucketOf(o) !== "cancelled" && bucketOf(o) !== "unpaid").reduce((s, o) => s + Number(o.payment?.total || 0), 0),
    [orders]
  );

  const filtered = useMemo(() => {
    const needle = query.trim().toLowerCase();
    return orders.filter((o) => {
      const okFilter = filter === "all" || bucketOf(o) === filter;
      const okQuery = !needle
        || o.payment_id.toLowerCase().includes(needle)
        || String(o.client?.name || "").toLowerCase().includes(needle)
        || String(o.client?.email || "").toLowerCase().includes(needle);
      return okFilter && okQuery;
    });
  }, [filter, orders, query]);

  return (
    <View style={styles.wrap}>
      {/* Indicateurs */}
      <View style={styles.kpiStrip}>
        {([
          ["À traiter", counts.todo],
          ["En prép.", counts.preparing],
          ["Expédiées", counts.shipped],
          ["Livrées", counts.delivered],
        ] as const).map(([label, value], i) => (
          <View key={label} style={[styles.kpiCell, i > 0 && styles.kpiDivider]}>
            <Text style={styles.kpiValue}>{value}</Text>
            <Text style={styles.kpiLabel}>{label}</Text>
          </View>
        ))}
      </View>
      <View style={styles.liveRow}>
        <Text style={[styles.revenue, { flex: 1, marginHorizontal: 0, marginTop: 0 }]} numberOfLines={1}>{`Encaissé : ${money(revenue, orders[0]?.payment?.currency)}`}</Text>
        {syncedAt ? (
          <View style={styles.liveBadge}>
            <View style={styles.liveDot} />
            <Text style={styles.liveText}>{Date.now() - syncedAt < 15000 ? "En direct" : `Il y a ${Math.round((Date.now() - syncedAt) / 1000)} s`}</Text>
          </View>
        ) : null}
      </View>

      <Pressable accessibilityRole="button" onPress={() => setScannerOpen(true)} style={styles.scanBtn}>
        <Text style={styles.scanBtnText}>Scanner un QR Code (retrait ou livraison)</Text>
        <Text style={styles.scanBtnSub}>QR Code ou code à 6 chiffres du client</Text>
      </Pressable>

      <View style={styles.searchRow}>
        <View style={styles.searchBox}>
          <Ionicons name="search" size={14} color={styles._muted} />
          <TextInput value={query} onChangeText={setQuery} placeholder="N° de commande, client, e-mail" placeholderTextColor={styles._muted} style={styles.searchInput} />
        </View>
        <Pressable accessibilityRole="button" onPress={refresh} style={styles.syncBtn}>
          <Text style={styles.syncText}>Actualiser</Text>
        </Pressable>
      </View>

      <ScrollView horizontal showsHorizontalScrollIndicator={false} style={styles.hScroll} contentContainerStyle={styles.filterRow}>
        {FILTERS.map((f) => {
          const active = filter === f.key;
          return (
            <Pressable key={f.key} accessibilityRole="tab" accessibilityState={{ selected: active }} onPress={() => setFilter(f.key)} style={[styles.filterChip, active && styles.filterChipActive]}>
              <Text style={[styles.filterText, active && styles.filterTextActive]}>{`${f.label} ${counts[f.key]}`}</Text>
            </Pressable>
          );
        })}
      </ScrollView>

      {notice ? <View style={styles.noticeBox}><Text style={styles.noticeText}>{notice}</Text></View> : null}
      {error ? <View style={styles.errorBox}><Text style={styles.errorText}>{error}</Text></View> : null}

      <ScrollView
        style={{ flex: 1 }}
        contentContainerStyle={styles.listContent}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={refresh} tintColor={styles._text} />}
        keyboardShouldPersistTaps="handled"
        showsVerticalScrollIndicator={false}
      >
        {loading && orders.length === 0 ? (
          <SkeletonList rows={5} avatar={48} />
        ) : null}
        {!loading && filtered.length === 0 ? (
          <View style={styles.emptyState}>
            <Text style={styles.emptyText}>{filter === "todo" ? "Aucune commande à traiter. Tout est à jour." : "Aucune commande dans cette catégorie."}</Text>
          </View>
        ) : null}

        {filtered.map((order) => {
          const open = openId === order.id;
          const stage = stageOf(order);
          const bucket = bucketOf(order);
          const cur = order.payment?.currency;
          const tone = bucket === "delivered" ? styles._success : bucket === "cancelled" ? styles._danger : bucket === "unpaid" ? styles._muted : styles._text;
          const steps = order.is_pickup ? ["Confirmée", "Préparation", "Prête", "Retirée"] : ["Confirmée", "Préparation", "Expédiée", "Livrée"];
          const reached = bucket === "unpaid" || bucket === "cancelled" ? -1 : stage;
          const itemsCount = order.items.reduce((s, it) => s + Number(it.qty || 0), 0);
          const busy = (step: string) => busyKey === `${order.id}:${step}`;
          return (
            <View key={`${order.payment_id}-${order.id}`} style={[styles.card, bucket === "todo" && styles.cardTodo]}>
              <Pressable accessibilityRole="button" accessibilityState={{ expanded: open }} onPress={() => { setOpenId(open ? null : order.id); setFreshIds((cur) => { const n = new Set(cur); n.delete(String(order.id)); return n; }); }} style={styles.cardHead}>
                <View style={styles.headThumb}>
                  {order.items[0]?.image ? <ProductThumb uri={order.items[0].image} style={StyleSheet.absoluteFillObject} /> : <Ionicons name="bag-handle-outline" size={18} color={styles._muted} />}
                  {order.items.length > 1 ? <View style={styles.headCount}><Text style={styles.headCountText}>{`+${order.items.length - 1}`}</Text></View> : null}
                </View>
                <View style={{ flex: 1, minWidth: 0, gap: 2 }}>
                  <View style={{ flexDirection: "row", alignItems: "center", gap: 6 }}>
                    <Text style={styles.orderId}>{`#${order.payment_id}`}</Text>
                    {freshIds.has(String(order.id)) ? <View style={styles.newPill}><Text style={styles.newPillText}>Nouvelle</Text></View> : null}
                  </View>
                  <Text style={styles.clientName} numberOfLines={1}>{order.client?.name || "Client"}</Text>
                  <Text style={styles.meta}>{`${dateTime(order.date)} · ${itemsCount} article${itemsCount > 1 ? "s" : ""}${order.is_pickup ? " · Retrait" : ""}`}</Text>
                </View>
                <View style={{ alignItems: "flex-end", gap: 3 }}>
                  <Text style={styles.total}>{money(Number(order.payment?.total || 0), cur)}</Text>
                  <Text style={[styles.stageText, { color: tone }]}>{labelOf(order)}</Text>
                </View>
                <Ionicons name={open ? "chevron-up" : "chevron-down"} size={15} color={styles._muted} />
              </Pressable>
              {!open && reached >= 0 ? (
                <View style={styles.miniProgress}>
                  {[0, 1, 2, 3].map((i) => <View key={i} style={[styles.miniSeg, i <= reached && styles.miniSegDone, i === reached && reached < 3 && styles.miniSegCurrent]} />)}
                </View>
              ) : null}

              {open ? (
                <View style={styles.cardBody}>
                  {/* Étapes (identiques au suivi client) */}
                  <View style={styles.stepper}>
                    {steps.map((label, i) => (
                      <View key={label} style={styles.stepCol}>
                        <View style={styles.stepRail}>
                          {i > 0 ? <View style={[styles.stepHalf, { left: 0, right: "50%" }, i <= reached && styles.stepHalfDone]} /> : null}
                          {i < steps.length - 1 ? <View style={[styles.stepHalf, { left: "50%", right: 0 }, i + 1 <= reached && styles.stepHalfDone]} /> : null}
                          <View style={[styles.stepDot, i <= reached && styles.stepDotDone, i === reached && i < 3 && styles.stepDotCurrent]} />
                        </View>
                        <Text style={[styles.stepLabel, i <= reached && styles.stepLabelDone]} numberOfLines={1}>{label}</Text>
                      </View>
                    ))}
                  </View>

                  {/* Action suivante */}
                  {bucket === "unpaid" ? (
                    <Text style={styles.hint}>En attente du paiement du client. La commande sera à traiter dès sa confirmation.</Text>
                  ) : bucket === "cancelled" ? (
                    <Text style={styles.hint}>Commande annulée ou remboursée. Aucune action requise.</Text>
                  ) : stage === 0 ? (
                    <PrimaryBtn styles={styles} label="Commencer la préparation" busy={busy("prepare")} onPress={() => void runStep(order, "prepare")} />
                  ) : stage === 1 ? (
                    order.is_pickup ? (
                      <PrimaryBtn styles={styles} label="Marquer prête au retrait" busy={busy("ship")} onPress={() => void runStep(order, "ship")} />
                    ) : shipForm?.orderId === order.id ? (
                      <View style={styles.shipForm}>
                        <Text style={styles.formTitle}>Expédition</Text>
                        <TextInput value={shipForm.carrier} onChangeText={(v) => setShipForm((s) => (s ? { ...s, carrier: v } : s))} placeholder="Transporteur ou livreur (ex. coursier de la boutique)" placeholderTextColor={styles._muted} style={styles.input} />
                        <TextInput value={shipForm.tracking} onChangeText={(v) => setShipForm((s) => (s ? { ...s, tracking: v } : s))} placeholder="N° de suivi (optionnel)" placeholderTextColor={styles._muted} style={styles.input} autoCapitalize="characters" />
                        <TextInput value={shipForm.note} onChangeText={(v) => setShipForm((s) => (s ? { ...s, note: v } : s))} placeholder="Message au client (optionnel)" placeholderTextColor={styles._muted} style={[styles.input, { minHeight: 44 }]} multiline />
                        <Text style={styles.hint}>Le client est notifié et reçoit sa facture automatiquement.</Text>
                        <View style={styles.rowGap}>
                          <SecondaryBtn styles={styles} label="Annuler" onPress={() => setShipForm(null)} />
                          <PrimaryBtn styles={styles} flex label="Confirmer l'expédition" busy={busy("ship")} onPress={() => void runStep(order, "ship", { carrier: shipForm.carrier, tracking_number: shipForm.tracking, note: shipForm.note })} />
                        </View>
                      </View>
                    ) : (
                      <PrimaryBtn styles={styles} label="Expédier la commande" onPress={() => setShipForm({ orderId: order.id, carrier: "", tracking: order.shipping?.tracking || "", note: "" })} />
                    )
                  ) : stage === 2 && order.is_pickup ? (
                    <View style={{ gap: 6 }}>
                      <PrimaryBtn styles={styles} label="Scanner un QR Code" onPress={() => setScannerOpen(true)} />
                      <Text style={styles.hint}>Le client présente son QR Code ou son code de retrait. La remise est validée après vérification.</Text>
                    </View>
                  ) : stage === 2 ? (
                    <PrimaryBtn
                      styles={styles}
                      label={order.is_pickup ? "Confirmer le retrait" : "Confirmer la livraison"}
                      busy={busy("deliver")}
                      onPress={() => Alert.alert(order.is_pickup ? "Confirmer le retrait" : "Confirmer la livraison", "Le client sera notifié et la commande sera clôturée.", [
                        { text: "Annuler", style: "cancel" },
                        { text: "Confirmer", onPress: () => void runStep(order, "deliver") },
                      ])}
                    />
                  ) : (
                    <Text style={[styles.hint, { color: order.received ? styles._success : styles._muted }]}>{order.is_pickup ? "Commande retirée par le client." : order.received ? "Réception confirmée par le client. Commande clôturée." : "Livrée · en attente de la confirmation de réception du client."}</Text>
                  )}

                  {/* Facture + remboursement */}
                  {bucket !== "unpaid" && bucket !== "cancelled" ? (
                    <View style={styles.rowGap}>
                      {order.invoice?.number ? (
                        <SecondaryBtn styles={styles} flex label={`Facture ${order.invoice.number}`} busy={busy("view")} onPress={() => void openInvoice(order)} />
                      ) : (
                        <SecondaryBtn styles={styles} flex label="Émettre la facture" busy={busy("invoice")} onPress={() => void runStep(order, "invoice")} />
                      )}
                      {stage < 3 ? <SecondaryBtn styles={styles} danger label="Rembourser" onPress={() => refund(order)} /> : null}
                    </View>
                  ) : null}

                  {/* Articles */}
                  <Section styles={styles} title={`Articles (${itemsCount})`}>
                    {order.items.map((it, i) => (
                      <View key={`${it.product_id}-${i}`} style={styles.itemRow}>
                        <View style={styles.itemThumb}>
                          {it.image ? <ProductThumb uri={it.image} style={StyleSheet.absoluteFillObject} /> : <Ionicons name="image-outline" size={16} color={styles._muted} />}
                        </View>
                        <View style={{ flex: 1, minWidth: 0 }}>
                          <Text style={styles.itemName} numberOfLines={2}>{it.name}</Text>
                          <Text style={styles.meta}>{[it.size, it.color, `Qté ${it.qty} × ${money(Number(it.price || 0), cur)}`].filter(Boolean).join(" · ")}</Text>
                        </View>
                        <Text style={styles.itemTotal}>{money(Number(it.price || 0) * Number(it.qty || 0), cur)}</Text>
                      </View>
                    ))}
                    {Number(order.shipping?.amount || 0) > 0 ? <Detail styles={styles} label="Livraison" value={money(Number(order.shipping?.amount), cur)} /> : null}
                    <Detail styles={styles} label="Total" value={money(Number(order.payment?.total || 0), cur)} strong />
                  </Section>

                  <Pressable accessibilityRole="button" accessibilityState={{ expanded: detailsId === order.id }} onPress={() => setDetailsId(detailsId === order.id ? null : order.id)} style={styles.detailsToggle}>
                    <Text style={styles.detailsToggleText}>{detailsId === order.id ? "Masquer les détails" : "Voir les détails : client, paiement, historique"}</Text>
                    <Ionicons name={detailsId === order.id ? "chevron-up" : "chevron-down"} size={14} color={styles._text} />
                  </Pressable>
                  {detailsId === order.id ? (
                    <>
                  {/* Client */}
                  <Section styles={styles} title="Client">
                    <Detail styles={styles} label="Nom" value={order.client?.name || "—"} />
                    <Detail styles={styles} label="E-mail" value={order.client?.email || "—"} />
                    <View style={styles.detailRow}>
                      <Text style={styles.detailLabel}>Téléphone</Text>
                      <Text style={styles.detailValue}>{order.client?.phone || "—"}</Text>
                      {order.client?.phone ? (
                        <Pressable onPress={() => void Linking.openURL(`tel:${String(order.client.phone).replace(/\s/g, "")}`)} hitSlop={6}>
                          <Text style={styles.link}>Appeler</Text>
                        </Pressable>
                      ) : null}
                    </View>
                    <Detail styles={styles} label={order.is_pickup ? "Réception" : "Adresse"} value={order.shipping?.address || "—"} />
                  </Section>

                  {/* Paiement */}
                  <Section styles={styles} title="Paiement">
                    <Detail styles={styles} label="Méthode" value={order.payment?.method || "—"} />
                    <Detail styles={styles} label="Statut" value={order.paid ? "Payé" : isCod(order) ? "À encaisser à la livraison" : order.payment?.status || "En attente"} />
                    {order.payment?.ref ? <Detail styles={styles} label="Référence" value={order.payment.ref} /> : null}
                  </Section>

                  {/* Historique */}
                  {order.history?.length ? (
                    <Section styles={styles} title="Historique">
                      {order.history.slice().reverse().map((h, i) => (
                        <View key={`${h.code}-${h.date}-${i}`} style={styles.histRow}>
                          <View style={[styles.histDot, i === 0 && styles.histDotCurrent]} />
                          <View style={{ flex: 1 }}>
                            <Text style={styles.histLabel}>{h.label}</Text>
                            {h.carrier || h.tracking_number || h.note ? (
                              <Text style={styles.meta}>{[h.carrier, h.tracking_number ? `Suivi ${h.tracking_number}` : "", h.note].filter(Boolean).join(" · ")}</Text>
                            ) : null}
                            <Text style={styles.meta}>{dateTime(h.date)}</Text>
                          </View>
                        </View>
                      ))}
                    </Section>
                  ) : null}
                    </>
                  ) : null}
                </View>
              ) : null}
            </View>
          );
        })}
      </ScrollView>

      {/* Facture */}
      <Modal visible={!!invoiceView} animationType="slide" onRequestClose={() => setInvoiceView(null)} statusBarTranslucent navigationBarTranslucent>
        <View style={[styles.invoiceScreen, { paddingTop: insets.top, paddingBottom: insets.bottom }]}>
          <View style={styles.invoiceBar}>
            <Pressable accessibilityRole="button" accessibilityLabel="Fermer" onPress={() => setInvoiceView(null)} style={styles.invoiceBack} hitSlop={8}>
              <Text style={styles.invoiceBackText}>‹</Text>
            </Pressable>
            <Text style={styles.invoiceTitle} numberOfLines={1}>{invoiceView ? `Facture ${invoiceView.number}` : "Facture"}</Text>
            {invoiceView?.pdf_url ? (
              <Pressable accessibilityRole="button" onPress={() => void openInvoicePdf(invoiceView.pdf_url)} style={styles.invoiceBack} hitSlop={8}>
                <Text style={styles.link}>PDF</Text>
              </Pressable>
            ) : <View style={styles.invoiceBack} />}
          </View>
          {invoiceView ? <WebView originWhitelist={["*"]} source={{ html: invoiceView.html }} style={{ flex: 1, backgroundColor: "#FFFFFF" }} /> : null}
        </View>
      </Modal>

      <PickupScanner visible={scannerOpen} boutiqueId={Number(user?.boutique_id ?? 0)} onClose={() => setScannerOpen(false)} onDone={() => void loadOrders()} />
    </View>
  );
}

function PrimaryBtn({ styles, label, onPress, busy, flex }: { styles: Styles; label: string; onPress: () => void; busy?: boolean; flex?: boolean }) {
  return (
    <Pressable accessibilityRole="button" disabled={busy} onPress={onPress} style={({ pressed }) => [styles.primaryBtn, flex && { flex: 1 }, pressed && { opacity: 0.88 }]}>
      {busy ? <ActivityIndicator color={styles._onInk} /> : <Text style={styles.primaryText}>{label}</Text>}
    </Pressable>
  );
}

function SecondaryBtn({ styles, label, onPress, busy, flex, danger }: { styles: Styles; label: string; onPress: () => void; busy?: boolean; flex?: boolean; danger?: boolean }) {
  return (
    <Pressable accessibilityRole="button" disabled={busy} onPress={onPress} style={({ pressed }) => [styles.secondaryBtn, flex && { flex: 1 }, danger && styles.secondaryDanger, pressed && { opacity: 0.8 }]}>
      {busy ? <ActivityIndicator color={styles._text} size="small" /> : <Text style={[styles.secondaryText, danger && { color: styles._danger }]} numberOfLines={1}>{label}</Text>}
    </Pressable>
  );
}

function Section({ styles, title, children }: { styles: Styles; title: string; children: React.ReactNode }) {
  return (
    <View style={styles.section}>
      <Text style={styles.sectionTitle}>{title}</Text>
      <View style={{ gap: 6 }}>{children}</View>
    </View>
  );
}

function Detail({ styles, label, value, strong }: { styles: Styles; label: string; value: string; strong?: boolean }) {
  return (
    <View style={styles.detailRow}>
      <Text style={styles.detailLabel}>{label}</Text>
      <Text style={[styles.detailValue, strong && { fontWeight: "900", fontSize: 13.5 }]} numberOfLines={2}>{value}</Text>
    </View>
  );
}

type Styles = ReturnType<typeof makeStyles>;

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0A0A0A" : "#FFFFFF";
  const card = isDark ? "#161616" : "#F6F6F6";
  const border = isDark ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.08)";
  const surface = isDark ? "rgba(255,255,255,0.05)" : "#F1F0ED";
  const text = isDark ? "#FAFAFA" : "#141414";
  const muted = isDark ? "#A3A3A3" : "#6B6B6B";
  const ink = text;
  const onInk = isDark ? "#141414" : "#FFFFFF";
  const accent = "#C8441A";
  const success = "#15803D";
  const danger = "#B91C1C";
  return {
    _text: text,
    _muted: muted,
    _onInk: onInk,
    _success: success,
    _danger: danger,
    ...StyleSheet.create({
      wrap: { flex: 1, backgroundColor: bg },
      hScroll: { flexGrow: 0, flexShrink: 0 },
      kpiStrip: { flexDirection: "row", marginHorizontal: 12, marginTop: 6, borderRadius: 12, borderWidth: 1, borderColor: border, backgroundColor: card, paddingVertical: 8 },
      kpiCell: { flex: 1, alignItems: "center", gap: 2 },
      kpiDivider: { borderLeftWidth: 1, borderLeftColor: border },
      kpiValue: { color: text, fontSize: 16, fontWeight: "900" },
      kpiLabel: { color: muted, fontSize: 10.5, fontWeight: "700" },
      revenue: { color: muted, fontSize: 11.5, fontWeight: "600", marginHorizontal: 14, marginTop: 6 },
      scanBtn: { marginHorizontal: 12, marginTop: 8, borderRadius: 12, backgroundColor: ink, paddingVertical: 9, paddingHorizontal: 14, gap: 1 },
      scanBtnText: { color: onInk, fontSize: 13, fontWeight: "900" },
      scanBtnSub: { color: isDark ? "rgba(20,20,20,0.6)" : "rgba(255,255,255,0.65)", fontSize: 11.5 },
      searchRow: { flexDirection: "row", alignItems: "center", gap: 8, paddingHorizontal: 12, marginTop: 10 },
      searchBox: { flex: 1, flexDirection: "row", alignItems: "center", gap: 8, backgroundColor: surface, borderRadius: 18, paddingHorizontal: 12, height: 36 },
      searchInput: { flex: 1, color: text, fontSize: 13, paddingVertical: 0 },
      syncBtn: { height: 36, paddingHorizontal: 12, borderRadius: 18, borderWidth: 1, borderColor: border, alignItems: "center", justifyContent: "center" },
      syncText: { color: text, fontSize: 12.5, fontWeight: "800" },
      filterRow: { paddingHorizontal: 12, paddingVertical: 8, gap: 6 },
      filterChip: { paddingHorizontal: 11, height: 28, borderRadius: 14, borderWidth: 1, borderColor: border, justifyContent: "center" },
      filterChipActive: { backgroundColor: ink, borderColor: ink },
      filterText: { color: text, fontSize: 12, fontWeight: "700" },
      filterTextActive: { color: onInk, fontWeight: "900" },
      noticeBox: { marginHorizontal: 12, marginBottom: 6, borderRadius: 12, backgroundColor: isDark ? "rgba(21,128,61,0.18)" : "#E8F5EC", padding: 10 },
      noticeText: { color: success, fontSize: 12, fontWeight: "700" },
      errorBox: { marginHorizontal: 12, marginBottom: 6, borderRadius: 12, backgroundColor: isDark ? "rgba(185,28,28,0.18)" : "#FBECEC", padding: 10 },
      errorText: { color: danger, fontSize: 12, fontWeight: "700" },
      emptyState: { alignItems: "center", justifyContent: "center", gap: 8, paddingVertical: 32 },
      emptyText: { color: muted, fontSize: 12.5, fontWeight: "600", textAlign: "center" },
      listContent: { paddingHorizontal: 12, paddingBottom: 90, gap: 10 },
      card: { backgroundColor: card, borderRadius: 14, borderWidth: 1, borderColor: border, overflow: "hidden" },
      cardTodo: { borderLeftWidth: 3, borderLeftColor: accent },
      cardHead: { flexDirection: "row", alignItems: "center", gap: 10, paddingHorizontal: 12, paddingVertical: 10 },
      headThumb: { width: 46, height: 46, borderRadius: 10, overflow: "hidden", backgroundColor: surface, alignItems: "center", justifyContent: "center" },
      headCount: { position: "absolute", right: 2, bottom: 2, paddingHorizontal: 4, borderRadius: 6, backgroundColor: "rgba(10,10,10,0.75)" },
      headCountText: { color: "#FFFFFF", fontSize: 9.5, fontWeight: "900" },
      newPill: { paddingHorizontal: 6, height: 16, borderRadius: 8, backgroundColor: accent, justifyContent: "center" },
      newPillText: { color: "#FFFFFF", fontSize: 9.5, fontWeight: "900" },
      miniProgress: { flexDirection: "row", gap: 3, paddingHorizontal: 12, paddingBottom: 10 },
      miniSeg: { flex: 1, height: 3, borderRadius: 2, backgroundColor: border },
      miniSegDone: { backgroundColor: ink },
      miniSegCurrent: { backgroundColor: accent },
      itemThumb: { width: 40, height: 40, borderRadius: 8, overflow: "hidden", backgroundColor: surface, alignItems: "center", justifyContent: "center" },
      detailsToggle: { flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 6, height: 34, borderRadius: 10, backgroundColor: surface },
      detailsToggleText: { color: text, fontSize: 12, fontWeight: "800" },
      liveRow: { flexDirection: "row", alignItems: "center", gap: 8, marginHorizontal: 14, marginTop: 6 },
      liveBadge: { flexDirection: "row", alignItems: "center", gap: 5 },
      liveDot: { width: 7, height: 7, borderRadius: 4, backgroundColor: success },
      liveText: { color: muted, fontSize: 11, fontWeight: "800" },
      orderId: { color: text, fontSize: 13.5, fontWeight: "900" },
      clientName: { color: text, fontSize: 12.5, fontWeight: "600" },
      meta: { color: muted, fontSize: 11 },
      total: { color: text, fontSize: 14, fontWeight: "900" },
      stageText: { fontSize: 11.5, fontWeight: "800" },
      cardBody: { paddingHorizontal: 12, paddingBottom: 12, paddingTop: 10, gap: 10, borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: border },
      stepper: { flexDirection: "row" },
      stepCol: { flex: 1, alignItems: "center", gap: 6 },
      stepRail: { width: "100%", height: 14, alignItems: "center", justifyContent: "center" },
      stepHalf: { position: "absolute", top: 6, height: 2, backgroundColor: border },
      stepHalfDone: { backgroundColor: ink },
      stepDot: { width: 12, height: 12, borderRadius: 6, borderWidth: 2, borderColor: isDark ? "rgba(255,255,255,0.22)" : "#D6D3CC", backgroundColor: card },
      stepDotDone: { borderColor: ink, backgroundColor: ink },
      stepDotCurrent: { borderColor: accent, backgroundColor: accent },
      stepLabel: { color: muted, fontSize: 10, fontWeight: "600" },
      stepLabelDone: { color: text },
      hint: { color: muted, fontSize: 12, lineHeight: 17 },
      primaryBtn: { height: 40, borderRadius: 20, backgroundColor: accent, alignItems: "center", justifyContent: "center", paddingHorizontal: 16 },
      primaryText: { color: "#FFFFFF", fontSize: 13, fontWeight: "900" },
      secondaryBtn: { height: 36, borderRadius: 18, borderWidth: 1, borderColor: border, alignItems: "center", justifyContent: "center", paddingHorizontal: 14 },
      secondaryDanger: { borderColor: isDark ? "rgba(185,28,28,0.5)" : "#F0C9C9" },
      secondaryText: { color: text, fontSize: 12.5, fontWeight: "800" },
      rowGap: { flexDirection: "row", gap: 8 },
      shipForm: { gap: 8, borderRadius: 14, backgroundColor: surface, padding: 12 },
      formTitle: { color: text, fontSize: 13.5, fontWeight: "900" },
      input: { backgroundColor: card, borderRadius: 10, borderWidth: 1, borderColor: border, color: text, fontSize: 13, paddingHorizontal: 12, paddingVertical: 10 },
      section: { gap: 8 },
      sectionTitle: { color: text, fontSize: 13, fontWeight: "900" },
      detailRow: { flexDirection: "row", alignItems: "center", gap: 10 },
      detailLabel: { color: muted, fontSize: 12, width: 86 },
      detailValue: { flex: 1, color: text, fontSize: 12.5, fontWeight: "600" },
      link: { color: text, fontSize: 12, fontWeight: "900", textDecorationLine: "underline" },
      itemRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 6, borderBottomWidth: 1, borderBottomColor: border },
      itemName: { color: text, fontSize: 12.5, fontWeight: "700" },
      itemTotal: { color: text, fontSize: 12.5, fontWeight: "800" },
      histRow: { flexDirection: "row", gap: 10 },
      histDot: { width: 8, height: 8, borderRadius: 4, marginTop: 5, backgroundColor: isDark ? "rgba(255,255,255,0.3)" : "#C9C6BF" },
      histDotCurrent: { backgroundColor: ink },
      histLabel: { color: text, fontSize: 12.5, fontWeight: "700" },
      invoiceScreen: { flex: 1, backgroundColor: bg },
      invoiceBar: { flexDirection: "row", alignItems: "center", height: 52, paddingHorizontal: 12, borderBottomWidth: 1, borderBottomColor: border },
      invoiceBack: { width: 40, height: 40, alignItems: "center", justifyContent: "center" },
      invoiceBackText: { color: text, fontSize: 30, lineHeight: 32 },
      invoiceTitle: { flex: 1, textAlign: "center", color: text, fontSize: 15, fontWeight: "900" },
    }),
  };
}
