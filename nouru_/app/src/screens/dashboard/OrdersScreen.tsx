import React, { useCallback, useEffect, useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { ActivityIndicator, Image, Pressable, RefreshControl, ScrollView, StyleSheet, Text, TextInput, View } from "react-native";

import { endpoints } from "../../api/endpoints";
import { apiPostJson } from "../../api/http";
import { useAuth } from "../../auth/AuthContext";
import { useTheme } from "../../context/ThemeContext";

type OrderStatus = "pending" | "paid" | "shipped" | "delivered" | "refund" | "cancelled";

type OrderItem = {
  product_id: number;
  name: string;
  boutique_name?: string;
  size?: string;
  color?: string;
  qty: number;
  price: number;
};

type MobileOrder = {
  id: string;
  payment_id: string;
  date: string;
  client: { id?: number; name: string; email: string; phone?: string; city?: string; country?: string; avatar?: string };
  payment: { method: string; status: string; ref?: string; total: number; currency?: string; fees?: number; net?: number };
  shipping: { status: string; tracking?: string; address?: string };
  status?: string;
  boutique?: string;
  items: OrderItem[];
};

type ApiResponse = {
  success: boolean;
  error?: string;
  orders?: MobileOrder[];
  count?: number;
};

const FILTERS: { key: "all" | OrderStatus; label: string; icon: keyof typeof Ionicons.glyphMap }[] = [
  { key: "all", label: "Toutes", icon: "layers" },
  { key: "pending", label: "Attente", icon: "time" },
  { key: "paid", label: "Payees", icon: "card" },
  { key: "shipped", label: "Exp.", icon: "rocket" },
  { key: "delivered", label: "Livr.", icon: "checkmark-done" },
  { key: "refund", label: "Remb.", icon: "return-down-back" },
];

const STATUS_META: Record<OrderStatus, { label: string; color: string; icon: keyof typeof Ionicons.glyphMap }> = {
  pending: { label: "En attente", color: "#F59E0B", icon: "time" },
  paid: { label: "Payee", color: "#22C55E", icon: "checkmark-circle" },
  shipped: { label: "Expediee", color: "#7C3AED", icon: "rocket" },
  delivered: { label: "Livree", color: "#06B6D4", icon: "checkmark-done" },
  refund: { label: "Remboursee", color: "#EF4444", icon: "return-down-back" },
  cancelled: { label: "Annulee", color: "#6B7280", icon: "close-circle" },
};

function normalizeStatus(value?: string | null): OrderStatus {
  const raw = String(value || "").toLowerCase();
  if (raw.includes("liv") || raw.includes("delivered") || raw.includes("completed")) return "delivered";
  if (raw.includes("exp") || raw.includes("ship")) return "shipped";
  if (raw.includes("pay") || raw.includes("termin")) return "paid";
  if (raw.includes("refund") || raw.includes("remb")) return "refund";
  if (raw.includes("cancel") || raw.includes("annul")) return "cancelled";
  return "pending";
}

function avatarUrl(name: string) {
  return `https://ui-avatars.com/api/?name=${encodeURIComponent(name || "Client")}&background=7C3AED&color=fff`;
}

export default function OrdersScreen() {
  const { mode } = useTheme();
  const { sessionId, user } = useAuth();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);

  const [orders, setOrders] = useState<MobileOrder[]>([]);
  const [filter, setFilter] = useState<"all" | OrderStatus>("all");
  const [query, setQuery] = useState("");
  const [openId, setOpenId] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const loadOrders = useCallback(async () => {
    if (!sessionId || user?.type_user !== "fournisseur") {
      setOrders([]);
      setLoading(false);
      return;
    }
    setError(null);
    setLoading(true);
    const res = await apiPostJson<ApiResponse>(
      endpoints.products.mobileOrders.path,
      { action: "list", boutique_id: user.boutique_id ?? 0, limit: 120 },
      { sessionId, timeoutMs: 12000 }
    );
    setLoading(false);
    if (!res.ok || !res.data.success) {
      setError(res.ok ? res.data.error || "Commandes non chargees" : res.error);
      setOrders([]);
      return;
    }
    const next = (res.data.orders ?? []).map((order) => {
      const paymentStatus = normalizeStatus(order.payment?.status);
      const shippingStatus = normalizeStatus(order.shipping?.status || order.status);
      return {
        ...order,
        id: String(order.id || order.payment_id || ""),
        payment_id: String(order.payment_id || order.id || ""),
        status: shippingStatus !== "pending" ? shippingStatus : paymentStatus,
        client: { ...order.client, avatar: order.client?.avatar || avatarUrl(order.client?.name || "Client") },
        items: order.items ?? [],
      };
    });
    setOrders(next);
    setOpenId((current) => current || next[0]?.id || null);
  }, [sessionId, user]);

  useEffect(() => { void loadOrders(); }, [loadOrders]);

  const refresh = useCallback(async () => {
    setRefreshing(true);
    await loadOrders();
    setRefreshing(false);
  }, [loadOrders]);

  const updateStatus = useCallback(async (order: MobileOrder, shippingStatus: string) => {
    if (!sessionId) return;
    const res = await apiPostJson<{ success: boolean; error?: string }>(
      endpoints.products.mobileOrders.path,
      {
        action: "update_status",
        order_id: Number(order.id) || 0,
        payment_id: order.payment_id,
        boutique_id: user?.boutique_id ?? 0,
        shipping_status: shippingStatus,
      },
      { sessionId, timeoutMs: 10000 }
    );
    if (!res.ok || !res.data.success) {
      setError(res.ok ? res.data.error || "Statut non modifie" : res.error);
      return;
    }
    await loadOrders();
  }, [loadOrders, sessionId, user?.boutique_id]);

  const filtered = useMemo(() => {
    const needle = query.trim().toLowerCase();
    return orders.filter((order) => {
      const status = normalizeStatus(order.status);
      const matchesFilter = filter === "all" || status === filter;
      const matchesQuery =
        needle === "" ||
        order.id.toLowerCase().includes(needle) ||
        order.payment_id.toLowerCase().includes(needle) ||
        order.client.name.toLowerCase().includes(needle) ||
        order.client.email.toLowerCase().includes(needle);
      return matchesFilter && matchesQuery;
    });
  }, [filter, orders, query]);

  const kpis = useMemo(() => ({
    total: orders.length,
    pending: orders.filter((o) => normalizeStatus(o.status) === "pending").length,
    shipped: orders.filter((o) => normalizeStatus(o.status) === "shipped").length,
    delivered: orders.filter((o) => normalizeStatus(o.status) === "delivered").length,
    revenue: orders.reduce((sum, o) => sum + Number(o.payment?.total || 0), 0),
    issues: orders.filter((o) => ["refund", "cancelled"].includes(normalizeStatus(o.status))).length,
  }), [orders]);

  return (
    <View style={styles.wrap}>
      <ScrollView horizontal showsHorizontalScrollIndicator={false} style={styles.hScroll} contentContainerStyle={styles.kpiStrip}>
        <KpiPill styles={styles} icon="cart" tint="#7C3AED" value={String(kpis.total)} label="Total" />
        <KpiPill styles={styles} icon="time" tint="#F59E0B" value={String(kpis.pending)} label="Attente" />
        <KpiPill styles={styles} icon="rocket" tint="#A855F7" value={String(kpis.shipped)} label="Expediees" />
        <KpiPill styles={styles} icon="checkmark-done" tint="#22C55E" value={String(kpis.delivered)} label="Livrees" />
        <KpiPill styles={styles} icon="cash" tint="#EC4899" value={kpis.revenue.toLocaleString("fr-FR")} label="CA brut" />
        <KpiPill styles={styles} icon="return-down-back" tint="#EF4444" value={String(kpis.issues)} label="Litiges" />
      </ScrollView>

      <View style={styles.searchRow}>
        <View style={styles.searchBox}>
          <Ionicons name="search" size={12} color={styles._muted} />
          <TextInput value={query} onChangeText={setQuery} placeholder="Commande, client, e-mail..." placeholderTextColor={styles._muted} style={styles.searchInput} />
        </View>
        <Pressable accessibilityRole="button" onPress={refresh} style={styles.exportBtn}>
          <Ionicons name="refresh" size={12} color="#A855F7" />
          <Text style={styles.exportText}>Sync</Text>
        </Pressable>
      </View>

      <ScrollView horizontal showsHorizontalScrollIndicator={false} style={styles.hScroll} contentContainerStyle={styles.filterRow}>
        {FILTERS.map((item) => {
          const active = filter === item.key;
          return (
            <Pressable key={item.key} accessibilityRole="button" onPress={() => setFilter(item.key)} style={[styles.filterChip, active && styles.filterChipActive]}>
              <Ionicons name={item.icon} size={10} color={active ? "#FFFFFF" : styles._muted} />
              <Text style={[styles.filterText, active && { color: "#FFFFFF" }]}>{item.label}</Text>
            </Pressable>
          );
        })}
      </ScrollView>

      {error ? (
        <View style={styles.errorBox}>
          <Ionicons name="warning-outline" size={14} color="#EF4444" />
          <Text style={styles.errorText}>{error}</Text>
        </View>
      ) : null}

      {loading && orders.length === 0 ? (
        <View style={styles.emptyState}>
          <ActivityIndicator color="#A855F7" />
          <Text style={styles.emptyText}>Chargement des commandes...</Text>
        </View>
      ) : null}

      {!loading && filtered.length === 0 ? (
        <View style={styles.emptyState}>
          <Ionicons name="receipt-outline" size={30} color={styles._muted} />
          <Text style={styles.emptyText}>Aucune commande pour cette boutique.</Text>
        </View>
      ) : null}

      <ScrollView
        style={{ flex: 1 }}
        contentContainerStyle={styles.listContent}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={refresh} tintColor="#A855F7" />}
        showsVerticalScrollIndicator={false}
      >
        {filtered.map((order) => {
          const isOpen = openId === order.id;
          const status = normalizeStatus(order.status);
          const meta = STATUS_META[status];
          const total = Number(order.payment?.total || 0);
          const currency = order.payment?.currency || "FC";
          return (
            <View key={`${order.payment_id}-${order.id}`} style={styles.card}>
              <Pressable accessibilityRole="button" onPress={() => setOpenId(isOpen ? null : order.id)} style={styles.cardHead}>
                <Image source={{ uri: order.client.avatar }} style={styles.avatar} />
                <View style={{ flex: 1, minWidth: 0 }}>
                  <View style={styles.row}>
                    <Text style={styles.orderId}>#{order.payment_id || order.id}</Text>
                    <View style={[styles.statusPill, { backgroundColor: `${meta.color}1F`, borderColor: `${meta.color}55` }]}>
                      <Ionicons name={meta.icon} size={9} color={meta.color} />
                      <Text style={[styles.statusPillText, { color: meta.color }]}>{meta.label}</Text>
                    </View>
                  </View>
                  <Text style={styles.clientName} numberOfLines={1}>{order.client.name || "Client"}</Text>
                  <Text style={styles.orderDate}>{order.date || "Date inconnue"} - {order.items.length} article{order.items.length > 1 ? "s" : ""}</Text>
                </View>
                <View style={{ alignItems: "flex-end" }}>
                  <Text style={styles.totalAmount}>{total.toLocaleString("fr-FR")} {currency}</Text>
                  <Text style={styles.payChip}>{order.payment?.method || "Mobile"}</Text>
                </View>
                <Ionicons name={isOpen ? "chevron-up" : "chevron-down"} size={14} color={styles._muted} />
              </Pressable>

              {isOpen ? (
                <View style={styles.cardBody}>
                  <Section styles={styles} title="CLIENT" icon="person">
                    <Detail styles={styles} label="Email" value={order.client.email || "-"} icon="mail-outline" />
                    <Detail styles={styles} label="Telephone" value={order.client.phone || "-"} icon="call-outline" />
                    <Detail styles={styles} label="Adresse" value={order.shipping?.address || "-"} icon="location-outline" />
                  </Section>

                  <Section styles={styles} title={`PRODUITS (${order.items.length})`} icon="cube">
                    {order.items.map((item, index) => (
                      <View key={`${item.product_id}-${index}`} style={styles.productRow}>
                        <View style={styles.prodImg}><Ionicons name="cube-outline" size={16} color="#A855F7" /></View>
                        <View style={{ flex: 1, minWidth: 0 }}>
                          <Text style={styles.prodName} numberOfLines={2}>{item.name}</Text>
                          <Text style={styles.prodMeta}>Qte {item.qty} x {Number(item.price || 0).toLocaleString("fr-FR")} {currency}</Text>
                        </View>
                        <Text style={styles.prodTotal}>{(Number(item.price || 0) * item.qty).toLocaleString("fr-FR")} {currency}</Text>
                      </View>
                    ))}
                  </Section>

                  <Section styles={styles} title="PAIEMENT" icon="card">
                    <Detail styles={styles} label="Methode" value={order.payment?.method || "-"} icon="wallet-outline" />
                    <Detail styles={styles} label="Reference" value={order.payment?.ref || order.payment_id || "-"} icon="key-outline" />
                    <Detail styles={styles} label="Statut" value={order.payment?.status || "-"} icon="shield-checkmark-outline" />
                  </Section>

                  <View style={styles.actionsRow}>
                    <ActionBtn styles={styles} icon="rocket" label="Expedier" tint="#7C3AED" onPress={() => updateStatus(order, "Expédiée")} />
                    <ActionBtn styles={styles} icon="checkmark-done" label="Livrer" tint="#22C55E" onPress={() => updateStatus(order, "Livrée")} />
                    <ActionBtn styles={styles} icon="receipt-outline" label="Facture" tint="#06B6D4" />
                    <ActionBtn styles={styles} icon="return-down-back" label="Remb." tint="#EF4444" outlined onPress={() => updateStatus(order, "Remboursée")} />
                  </View>
                </View>
              ) : null}
            </View>
          );
        })}
      </ScrollView>
    </View>
  );
}

function KpiPill({ styles, icon, tint, value, label }: { styles: ReturnType<typeof makeStyles>; icon: keyof typeof Ionicons.glyphMap; tint: string; value: string; label: string }) {
  return (
    <View style={[styles.kpiPill, { borderColor: `${tint}55` }]}>
      <Ionicons name={icon} size={10} color={tint} />
      <Text style={[styles.kpiValue, { color: tint }]}>{value}</Text>
      <Text style={styles.kpiLabel}>{label}</Text>
    </View>
  );
}

function Section({ styles, title, icon, children }: { styles: ReturnType<typeof makeStyles>; title: string; icon: keyof typeof Ionicons.glyphMap; children: React.ReactNode }) {
  return (
    <View style={styles.section}>
      <View style={styles.sectionHead}>
        <Ionicons name={icon} size={11} color="#A855F7" />
        <Text style={styles.sectionTitle}>{title}</Text>
      </View>
      <View style={{ gap: 4 }}>{children}</View>
    </View>
  );
}

function Detail({ styles, label, value, icon }: { styles: ReturnType<typeof makeStyles>; label: string; value: string; icon: keyof typeof Ionicons.glyphMap }) {
  return (
    <View style={styles.detailRow}>
      <Ionicons name={icon} size={11} color={styles._muted} />
      <Text style={styles.detailLabel}>{label}</Text>
      <Text style={styles.detailValue} numberOfLines={2}>{value}</Text>
    </View>
  );
}

function ActionBtn({ styles, icon, label, tint, outlined, onPress }: { styles: ReturnType<typeof makeStyles>; icon: keyof typeof Ionicons.glyphMap; label: string; tint: string; outlined?: boolean; onPress?: () => void }) {
  return (
    <Pressable accessibilityRole="button" onPress={onPress} style={[styles.actionBtn, outlined ? { borderColor: tint, backgroundColor: "transparent" } : { backgroundColor: tint, borderColor: tint }]}>
      <Ionicons name={icon} size={11} color={outlined ? tint : "#FFFFFF"} />
      <Text style={[styles.actionText, { color: outlined ? tint : "#FFFFFF" }]}>{label}</Text>
    </Pressable>
  );
}

function makeStyles(isDark: boolean) {
  const cardBg = isDark ? "#15101F" : "#FFFFFF";
  const border = isDark ? "rgba(255,255,255,0.07)" : "#EAEAF0";
  const text = isDark ? "#FFFFFF" : "#1A1A2E";
  const muted = isDark ? "rgba(255,255,255,0.58)" : "#7A7A8A";
  const subtle = isDark ? "rgba(255,255,255,0.05)" : "#F1F1F6";
  return StyleSheet.create({
    _muted: muted as any,
    wrap: { flex: 1 },
    hScroll: { flexGrow: 0, flexShrink: 0 },
    row: { flexDirection: "row", alignItems: "center", gap: 6 },
    kpiStrip: { paddingHorizontal: 6, paddingBottom: 4, gap: 4, alignItems: "center" },
    kpiPill: { flexDirection: "row", alignItems: "center", gap: 3, paddingHorizontal: 8, height: 24, borderRadius: 999, backgroundColor: cardBg, borderWidth: 1 },
    kpiValue: { fontSize: 10.5, fontWeight: "900" },
    kpiLabel: { color: muted, fontSize: 8.5, fontWeight: "700" },
    searchRow: { flexDirection: "row", alignItems: "center", gap: 6, paddingHorizontal: 6, marginTop: 3 },
    searchBox: { flex: 1, flexDirection: "row", alignItems: "center", gap: 5, backgroundColor: cardBg, borderRadius: 9, borderWidth: 1, borderColor: border, paddingHorizontal: 8, height: 31 },
    searchInput: { flex: 1, color: text, fontSize: 11, fontWeight: "700", paddingVertical: 0 },
    exportBtn: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 9, height: 31, borderRadius: 9, backgroundColor: "rgba(168,85,247,0.12)", borderWidth: 1, borderColor: "rgba(168,85,247,0.4)" },
    exportText: { color: "#A855F7", fontSize: 10, fontWeight: "900" },
    filterRow: { paddingHorizontal: 6, paddingTop: 4, paddingBottom: 4, gap: 4, alignItems: "center" },
    filterChip: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 8, height: 24, borderRadius: 999, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    filterChipActive: { backgroundColor: "#7C3AED", borderColor: "#7C3AED" },
    filterText: { color: text, fontSize: 9.5, fontWeight: "900" },
    errorBox: { marginHorizontal: 8, marginTop: 4, borderRadius: 10, borderWidth: 1, borderColor: "rgba(239,68,68,0.35)", backgroundColor: "rgba(239,68,68,0.08)", padding: 9, flexDirection: "row", alignItems: "center", gap: 7 },
    errorText: { flex: 1, color: "#EF4444", fontSize: 10.5, fontWeight: "800" },
    emptyState: { alignItems: "center", justifyContent: "center", gap: 8, paddingVertical: 28 },
    emptyText: { color: muted, fontSize: 11, fontWeight: "800" },
    listContent: { padding: 10, gap: 10, paddingBottom: 80 },
    card: { backgroundColor: cardBg, borderRadius: 14, borderWidth: 1, borderColor: border, overflow: "hidden" },
    cardHead: { flexDirection: "row", alignItems: "center", gap: 8, padding: 10 },
    avatar: { width: 36, height: 36, borderRadius: 18, backgroundColor: subtle },
    orderId: { color: text, fontSize: 12, fontWeight: "900" },
    statusPill: { flexDirection: "row", alignItems: "center", gap: 3, paddingHorizontal: 6, paddingVertical: 2, borderRadius: 999, borderWidth: 1 },
    statusPillText: { fontSize: 8, fontWeight: "900" },
    clientName: { color: text, fontSize: 11, fontWeight: "800", marginTop: 2 },
    orderDate: { color: muted, fontSize: 9, fontWeight: "700", marginTop: 1 },
    totalAmount: { color: text, fontSize: 13, fontWeight: "900" },
    payChip: { color: muted, fontSize: 9, fontWeight: "900", marginTop: 2 },
    cardBody: { paddingHorizontal: 10, paddingBottom: 10, gap: 10, borderTopWidth: 1, borderTopColor: border, paddingTop: 10 },
    section: { gap: 6 },
    sectionHead: { flexDirection: "row", alignItems: "center", gap: 4 },
    sectionTitle: { color: muted, fontSize: 9.5, fontWeight: "900", letterSpacing: 1 },
    detailRow: { flexDirection: "row", alignItems: "center", gap: 6, paddingVertical: 3 },
    detailLabel: { color: muted, fontSize: 9.5, fontWeight: "700", width: 88 },
    detailValue: { color: text, fontSize: 10.5, fontWeight: "800", flex: 1 },
    productRow: { flexDirection: "row", alignItems: "center", gap: 8, paddingVertical: 5, borderTopWidth: 1, borderTopColor: border },
    prodImg: { width: 36, height: 36, borderRadius: 8, backgroundColor: subtle, alignItems: "center", justifyContent: "center" },
    prodName: { color: text, fontSize: 10.5, fontWeight: "800" },
    prodMeta: { color: muted, fontSize: 9, fontWeight: "700", marginTop: 1 },
    prodTotal: { color: text, fontSize: 10.5, fontWeight: "900", maxWidth: 90, textAlign: "right" },
    actionsRow: { flexDirection: "row", flexWrap: "wrap", gap: 6, marginTop: 2 },
    actionBtn: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 10, paddingVertical: 7, borderRadius: 999, borderWidth: 1 },
    actionText: { fontSize: 10, fontWeight: "900" },
  });
}
