import React, { useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { ActivityIndicator, Pressable, RefreshControl, SectionList, StyleSheet, Text, View } from "react-native";

import { useTheme } from "../../context/ThemeContext";
import type { VendorNotification, VendorNotificationTarget } from "../../api/vendorNotifications";
import { SkeletonList } from "../../components/common/SkeletonBlocks";

/**
 * Centre de notifications du vendeur : l'activité réelle de la boutique (commandes, retraits, abonnés, avis, stock).
 * Toucher une notification la marque comme lue (elle seule) et ouvre la bonne section : la commande, le produit…
 */
type Filter = "all" | "unread" | "read";

type Props = {
  items: VendorNotification[];
  loading: boolean;
  error: string | null;
  onRefresh: () => Promise<void> | void;
  onMarkRead: (key: string) => void;
  onMarkAllRead: () => void;
  onOpen: (target: VendorNotificationTarget) => void;
  onClose: () => void;
};

const KIND: Record<string, { icon: keyof typeof Ionicons.glyphMap; label: string }> = {
  order: { icon: "bag-handle-outline", label: "Commande" },
  pickup: { icon: "qr-code-outline", label: "Retrait" },
  follow: { icon: "person-add-outline", label: "Abonné" },
  review: { icon: "star-outline", label: "Avis" },
  stock: { icon: "cube-outline", label: "Stock" },
};

const ACTION_LABEL: Record<string, string> = {
  orders: "Voir la commande",
  products: "Voir le produit",
  marketing: "Voir mes abonnés",
  reports: "Voir les avis",
};

function toDate(value: string) {
  const d = new Date(String(value || "").replace(" ", "T"));
  return Number.isNaN(d.getTime()) ? null : d;
}

function dayBucket(value: string): string {
  const d = toDate(value);
  if (!d) return "Plus ancien";
  const today = new Date(); today.setHours(0, 0, 0, 0);
  const diff = Math.floor((today.getTime() - new Date(d.getFullYear(), d.getMonth(), d.getDate()).getTime()) / 86400000);
  if (diff <= 0) return "Aujourd'hui";
  if (diff === 1) return "Hier";
  if (diff < 7) return "Cette semaine";
  return "Plus ancien";
}

function timeLabel(value: string): string {
  const d = toDate(value);
  if (!d) return "";
  const min = Math.floor((Date.now() - d.getTime()) / 60000);
  if (min < 1) return "À l'instant";
  if (min < 60) return `${min} min`;
  if (min < 60 * 24) return d.toLocaleTimeString("fr-FR", { hour: "2-digit", minute: "2-digit" });
  return d.toLocaleDateString("fr-FR", { day: "numeric", month: "short" });
}

export default function VendorNotificationsScreen({ items, loading, error, onRefresh, onMarkRead, onMarkAllRead, onOpen, onClose }: Props) {
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const s = useMemo(() => makeStyles(isDark), [isDark]);
  const [filter, setFilter] = useState<Filter>("all");
  const [refreshing, setRefreshing] = useState(false);

  const unread = items.filter((it) => it.unread).length;
  const counts: Record<Filter, number> = { all: items.length, unread, read: items.length - unread };
  const visible = items.filter((it) => (filter === "all" ? true : filter === "unread" ? it.unread : !it.unread));
  const sections = useMemo(() => {
    const order = ["Aujourd'hui", "Hier", "Cette semaine", "Plus ancien"];
    const map = new Map<string, VendorNotification[]>();
    for (const it of visible) {
      const k = dayBucket(it.created_at);
      map.set(k, [...(map.get(k) || []), it]);
    }
    return order.filter((k) => map.has(k)).map((k) => ({ title: k, data: map.get(k)! }));
  }, [visible]);

  const open = (it: VendorNotification) => {
    if (it.unread) onMarkRead(it.key);
    onOpen(it.target);
  };

  const refresh = async () => {
    setRefreshing(true);
    await onRefresh();
    setRefreshing(false);
  };

  return (
    <View style={s.safe}>
      <View style={s.header}>
        <Pressable accessibilityRole="button" accessibilityLabel="Retour" onPress={onClose} style={s.iconBtn} hitSlop={6}>
          <Ionicons name="chevron-back" size={18} color={s._text} />
        </Pressable>
        <View style={{ flex: 1 }}>
          <Text style={s.title}>Notifications</Text>
          <Text style={s.subtitle}>{unread > 0 ? `${unread} non lue${unread > 1 ? "s" : ""}` : "Tout est lu"}</Text>
        </View>
        <Pressable accessibilityRole="button" disabled={unread === 0} onPress={onMarkAllRead} hitSlop={6} style={[s.readAll, unread === 0 && { opacity: 0.4 }]}>
          <Ionicons name="checkmark-done" size={14} color={s._text} />
          <Text style={s.readAllText}>Tout lire</Text>
        </Pressable>
      </View>

      <View style={s.tabs}>
        {([["all", "Toutes"], ["unread", "Non lues"], ["read", "Lues"]] as Array<[Filter, string]>).map(([key, label]) => {
          const on = filter === key;
          return (
            <Pressable key={key} accessibilityRole="tab" accessibilityState={{ selected: on }} onPress={() => setFilter(key)} style={[s.tab, on && s.tabOn]}>
              <Text style={[s.tabText, on && s.tabTextOn]}>{label}</Text>
              <Text style={[s.tabCount, on && s.tabTextOn]}>{counts[key]}</Text>
            </Pressable>
          );
        })}
      </View>

      {loading && items.length === 0 ? (
        <SkeletonList rows={7} avatar={36} round style={{ paddingHorizontal: 16 }} />
      ) : (
        <SectionList
          sections={sections}
          keyExtractor={(it) => it.key}
          stickySectionHeadersEnabled={false}
          contentContainerStyle={{ paddingBottom: 40 }}
          refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => void refresh()} tintColor="#C8441A" />}
          renderSectionHeader={({ section }) => <Text style={s.section}>{section.title}</Text>}
          renderItem={({ item }) => {
            const kind = KIND[item.kind] || KIND.order;
            const strong = item.tone === "action";
            return (
              <Pressable
                accessibilityRole="button"
                accessibilityLabel={`${item.unread ? "Non lue. " : ""}${item.title}. ${item.body}`}
                accessibilityHint={ACTION_LABEL[item.target.section] || "Ouvrir"}
                onPress={() => open(item)}
                style={({ pressed }) => [s.row, item.unread && s.rowUnread, pressed && { opacity: 0.75 }]}
              >
                <View style={[s.icon, strong && s.iconStrong, item.tone === "muted" && s.iconMuted]}>
                  <Ionicons name={kind.icon} size={15} color={strong ? "#FFFFFF" : s._text} />
                </View>
                <View style={{ flex: 1, gap: 2 }}>
                  <View style={s.rowHead}>
                    <Text style={[s.rowTitle, item.unread && { fontWeight: "900" }]} numberOfLines={1}>{item.title}</Text>
                    <Text style={s.time}>{timeLabel(item.created_at)}</Text>
                  </View>
                  <Text style={s.body} numberOfLines={2}>{item.body}</Text>
                  <Text style={s.link}>{ACTION_LABEL[item.target.section] || "Ouvrir"}</Text>
                </View>
                {item.unread ? <View style={s.dot} /> : null}
              </Pressable>
            );
          }}
          ListEmptyComponent={
            <View style={s.empty}>
              <Ionicons name={error ? "cloud-offline-outline" : "notifications-off-outline"} size={26} color={s._muted} />
              <Text style={s.emptyTitle}>{error ? "Impossible de charger" : filter === "unread" ? "Aucune notification non lue" : filter === "read" ? "Aucune notification lue" : "Aucune activité pour le moment"}</Text>
              <Text style={s.emptyText}>{error ? "Tirez vers le bas pour réessayer." : "Commandes, retraits, abonnés, avis et alertes de stock apparaîtront ici."}</Text>
            </View>
          }
        />
      )}
    </View>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0A0A0A" : "#FFFFFF";
  const text = isDark ? "#FAFAFA" : "#141414";
  const muted = isDark ? "#A3A3A3" : "#6B6B6B";
  const surface = isDark ? "#161616" : "#F4F3F0";
  const border = isDark ? "rgba(255,255,255,0.08)" : "rgba(0,0,0,0.07)";
  return Object.assign(StyleSheet.create({
    safe: { flex: 1, backgroundColor: bg },
    header: { flexDirection: "row", alignItems: "center", gap: 10, paddingHorizontal: 10, height: 50, borderBottomWidth: StyleSheet.hairlineWidth, borderBottomColor: border },
    iconBtn: { width: 32, height: 32, borderRadius: 16, alignItems: "center", justifyContent: "center", backgroundColor: surface },
    title: { color: text, fontSize: 15.5, fontWeight: "900" },
    subtitle: { color: muted, fontSize: 11.5, fontWeight: "600" },
    readAll: { flexDirection: "row", alignItems: "center", gap: 4, height: 30, paddingHorizontal: 10, borderRadius: 15, backgroundColor: surface },
    readAllText: { color: text, fontSize: 12, fontWeight: "800" },
    tabs: { flexDirection: "row", gap: 6, paddingHorizontal: 12, paddingVertical: 8 },
    tab: { flexDirection: "row", alignItems: "center", gap: 5, height: 30, paddingHorizontal: 12, borderRadius: 15, backgroundColor: surface },
    tabOn: { backgroundColor: text },
    tabText: { color: text, fontSize: 12.5, fontWeight: "800" },
    tabCount: { color: muted, fontSize: 11.5, fontWeight: "800" },
    tabTextOn: { color: isDark ? "#141414" : "#FFFFFF" },
    center: { flex: 1, alignItems: "center", justifyContent: "center" },
    section: { color: muted, fontSize: 11, fontWeight: "900", letterSpacing: 0.6, textTransform: "uppercase", paddingHorizontal: 14, paddingTop: 12, paddingBottom: 4 },
    row: { flexDirection: "row", alignItems: "flex-start", gap: 10, paddingHorizontal: 14, paddingVertical: 10 },
    rowUnread: { backgroundColor: isDark ? "rgba(200,68,26,0.08)" : "rgba(200,68,26,0.05)" },
    icon: { width: 32, height: 32, borderRadius: 16, alignItems: "center", justifyContent: "center", backgroundColor: surface },
    iconStrong: { backgroundColor: "#C8441A" },
    iconMuted: { opacity: 0.6 },
    rowHead: { flexDirection: "row", alignItems: "center", gap: 8 },
    rowTitle: { flex: 1, color: text, fontSize: 13, fontWeight: "700" },
    time: { color: muted, fontSize: 11 },
    body: { color: muted, fontSize: 12, lineHeight: 16 },
    link: { color: "#C8441A", fontSize: 11.5, fontWeight: "800", marginTop: 1 },
    dot: { width: 8, height: 8, borderRadius: 4, backgroundColor: "#C8441A", marginTop: 6 },
    empty: { alignItems: "center", paddingVertical: 48, paddingHorizontal: 30, gap: 6 },
    emptyTitle: { color: text, fontSize: 13.5, fontWeight: "800" },
    emptyText: { color: muted, fontSize: 12, textAlign: "center", lineHeight: 17 },
  }), { _text: text, _muted: muted });
}
