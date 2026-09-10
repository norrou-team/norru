import React, { useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";
import { Pressable, ScrollView, StyleSheet, Text, View } from "react-native";

import { useTheme } from "../../context/ThemeContext";
import { useRealtimeInbox } from "../../hooks/useRealtimeInbox";

type Filter = "all" | "unread" | "read";

const FILTERS: { key: Filter; label: string; icon: any }[] = [
  { key: "all", label: "Toutes", icon: "notifications" },
  { key: "unread", label: "Non lus", icon: "mail-unread" },
  { key: "read", label: "Lus", icon: "checkmark-done" },
];

type Props = {
  onClose: () => void;
};

export default function VendorNotificationsScreen({ onClose }: Props) {
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);
  const [filter, setFilter] = useState<Filter>("all");
  const {
    notifications,
    unreadNotificationsCount,
    markAllRead,
    markOneRead,
  } = useRealtimeInbox({ enablePush: true, pollMs: 5000, includeMessages: false });

  const notificationCards = notifications.map((item) => ({
    id: item.id,
    kind: item.type,
    title: item.title,
    text: item.subtitle,
    when: item.time,
    unread: item.unread,
  }));

  const filtered = notificationCards.filter((n) => {
    if (filter === "all") return true;
    if (filter === "unread") return n.unread;
    return !n.unread;
  });
  const unreadCount = unreadNotificationsCount;

  return (
    <View style={styles.safe}>
      <View style={styles.topBar}>
        <Pressable accessibilityRole="button" style={styles.iconBtn} onPress={onClose}>
          <Ionicons name="chevron-back" size={16} color={styles._text} />
        </Pressable>
        <View style={{ flex: 1 }}>
          <Text style={styles.title}>Centre notifications</Text>
          <Text style={styles.subtitle}>{unreadCount} non lues · {filtered.length} visibles</Text>
        </View>
        <Pressable accessibilityRole="button" style={styles.markAllBtn} onPress={() => {
          void markAllRead("notifications");
        }}>
          <Ionicons name="checkmark-done" size={11} color="#A855F7" />
          <Text style={styles.markAllText}>Tout lu</Text>
        </Pressable>
      </View>

      <ScrollView horizontal showsHorizontalScrollIndicator={false} style={styles.hScroll} contentContainerStyle={styles.filterRow}>
        {FILTERS.map((f) => {
          const a = filter === f.key;
          return (
            <Pressable key={f.key} accessibilityRole="button" onPress={() => setFilter(f.key)} style={[styles.chip, a && styles.chipActive]}>
              <Ionicons name={f.icon} size={10} color={a ? "#FFFFFF" : styles._muted} />
              <Text style={[styles.chipText, a && { color: "#FFFFFF" }]}>{f.label}</Text>
            </Pressable>
          );
        })}
      </ScrollView>

      <ScrollView style={{ flex: 1 }} contentContainerStyle={{ padding: 10, gap: 8, paddingBottom: 90 }} showsVerticalScrollIndicator={false}>
        <LinearGradient colors={["#7C3AED", "#A855F7", "#EC4899"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.hero}>
          <View style={styles.heroBadge}><Ionicons name="notifications" size={14} color="#FACC15" /></View>
          <View style={{ flex: 1 }}>
            <Text style={styles.heroEyebrow}>CENTRE NOTIFICATIONS</Text>
            <Text style={styles.heroTitle}>Activité de votre boutique</Text>
            <Text style={styles.heroSubtitle}>Commandes, avis, abonnements et alertes importantes en temps réel.</Text>
          </View>
        </LinearGradient>

        {filtered.map((n) => (
          <Pressable key={n.id} accessibilityRole="button" onPress={() => {
            if (n.unread) {
              void markOneRead("notifications", n.id);
            }
          }} style={[styles.card, n.unread && styles.cardUnread]}>
            <View style={[styles.cardIcon, { backgroundColor: `${n.kind === "follow" ? "#3B82F6" : n.kind === "order" ? "#22C55E" : "#7C3AED"}22`, borderColor: `${n.kind === "follow" ? "#3B82F6" : n.kind === "order" ? "#22C55E" : "#7C3AED"}55` }]}>
              <Ionicons name={n.kind === "follow" ? "person-add" : n.kind === "order" ? "bag-handle" : "storefront"} size={14} color={n.kind === "follow" ? "#3B82F6" : n.kind === "order" ? "#22C55E" : "#7C3AED"} />
            </View>
            <View style={{ flex: 1 }}>
              <View style={styles.row}>
                <Text style={[styles.cardTitle, n.unread && { color: "#A855F7" }]} numberOfLines={1}>{n.title}</Text>
                {n.unread ? <View style={styles.dot} /> : null}
              </View>
              <Text style={styles.cardText} numberOfLines={2}>{n.text}</Text>
              <Text style={styles.when}>{n.when}</Text>
            </View>
          </Pressable>
        ))}

        {filtered.length === 0 ? (
          <View style={styles.empty}>
            <Ionicons name="notifications-off-outline" size={28} color={styles._muted} />
            <Text style={styles.emptyText}>Aucune notification dans cette catégorie.</Text>
          </View>
        ) : null}
      </ScrollView>
    </View>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0B0712" : "#F8FAFC";
  const text = isDark ? "#F8FAFC" : "#0F172A";
  const muted = isDark ? "#94A3B8" : "#64748B";
  const cardBg = isDark ? "rgba(255,255,255,0.04)" : "#FFFFFF";
  const border = isDark ? "rgba(255,255,255,0.10)" : "rgba(15,23,42,0.08)";
  const subtle = isDark ? "rgba(255,255,255,0.06)" : "rgba(15,23,42,0.04)";
  return Object.assign(StyleSheet.create({
    safe: { flex: 1, backgroundColor: bg },
    topBar: { flexDirection: "row", alignItems: "center", gap: 10, paddingHorizontal: 10, paddingTop: 8, paddingBottom: 6 },
    iconBtn: { width: 30, height: 30, borderRadius: 15, alignItems: "center", justifyContent: "center", backgroundColor: subtle, borderWidth: 1, borderColor: border },
    title: { color: text, fontSize: 14, fontWeight: "900", letterSpacing: 0.2 },
    subtitle: { color: muted, fontSize: 9.5, fontWeight: "700", marginTop: 1 },
    markAllBtn: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 8, paddingVertical: 5, borderRadius: 999, backgroundColor: "rgba(168,85,247,0.12)", borderWidth: 1, borderColor: "rgba(168,85,247,0.4)" },
    markAllText: { color: "#A855F7", fontSize: 9.5, fontWeight: "900" },

    hScroll: { flexGrow: 0, flexShrink: 0 },
    filterRow: { paddingHorizontal: 8, paddingVertical: 4, gap: 5, alignItems: "center" },
    chip: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 9, height: 24, borderRadius: 999, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    chipActive: { backgroundColor: "#7C3AED", borderColor: "#7C3AED" },
    chipText: { color: text, fontSize: 9.5, fontWeight: "900" },

    hero: { flexDirection: "row", gap: 10, padding: 12, borderRadius: 14, alignItems: "center" },
    heroBadge: { width: 32, height: 32, borderRadius: 11, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(255,255,255,0.18)" },
    heroEyebrow: { color: "rgba(255,255,255,0.85)", fontSize: 8.5, fontWeight: "900", letterSpacing: 1.2 },
    heroTitle: { color: "#FFFFFF", fontSize: 13, fontWeight: "900", marginTop: 2 },
    heroSubtitle: { color: "rgba(255,255,255,0.78)", fontSize: 9.5, fontWeight: "600", marginTop: 3, lineHeight: 12 },

    card: { flexDirection: "row", gap: 10, padding: 10, borderRadius: 12, backgroundColor: cardBg, borderWidth: 1, borderColor: border },
    cardUnread: { borderColor: "rgba(168,85,247,0.45)", backgroundColor: isDark ? "rgba(168,85,247,0.08)" : "rgba(168,85,247,0.05)" },
    cardIcon: { width: 32, height: 32, borderRadius: 10, alignItems: "center", justifyContent: "center", borderWidth: 1 },
    row: { flexDirection: "row", alignItems: "center", gap: 6 },
    cardTitle: { flex: 1, color: text, fontSize: 11.5, fontWeight: "900" },
    dot: { width: 7, height: 7, borderRadius: 3.5, backgroundColor: "#EC4899" },
    cardText: { color: muted, fontSize: 10, fontWeight: "600", marginTop: 2, lineHeight: 13 },
    when: { color: muted, fontSize: 8.5, fontWeight: "700", marginTop: 4 },

    empty: { alignItems: "center", justifyContent: "center", paddingVertical: 40, gap: 8 },
    emptyText: { color: muted, fontSize: 11, fontWeight: "700" },
  }), { _text: text, _muted: muted });
}
