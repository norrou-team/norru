import React, { useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
  Image,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from "react-native";

import { useTheme } from "../context/ThemeContext";
import { useRealtimeInbox } from "../hooks/useRealtimeInbox";
import type { ConversationLaunchTarget } from "./ConversationsScreen";
import { useI18n } from "../context/I18nContext";
import { CLIENT_FALLBACK_AVATAR, resolvePhotoUri, VENDOR_FALLBACK_AVATAR } from "../utils/userPhoto";

type Props = {
  onBack?: () => void;
  onOpenConversations?: () => void;
  onOpenConversation?: (target: ConversationLaunchTarget) => void;
};

type Tab = "all" | "notifications" | "messages";
type MessageFilterKey = "all" | "unread" | "archived";

export default function NotificationsScreen({ onBack, onOpenConversations, onOpenConversation }: Props) {
  const { mode } = useTheme();
  const { t } = useI18n();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);
  const tr = (key: string, fallback: string) => {
    const value = t(key);
    return value === key ? fallback : value;
  };
  const messageFilters = useMemo(
    () => [
      { key: "all" as const, label: tr("notifications.messages.all", "Tous les messages") },
      { key: "unread" as const, label: tr("notifications.messages.unread", "Non lus") },
      { key: "archived" as const, label: tr("notifications.messages.archived", "Archives") },
    ],
    [t]
  );
  const {
    notifications,
    messages,
    markAllRead,
    markOneRead,
    deleteNotification,
    archiveMessageConversation,
    unreadNotificationsCount,
    unreadMessagesCount,
  } = useRealtimeInbox({ enablePush: true, pollMs: 6000 });

  const [tab, setTab] = useState<Tab>("all");
  const [messageFilter, setMessageFilter] = useState<MessageFilterKey>("all");
  const [search, setSearch] = useState("");
  const totalInboxUnread = unreadNotificationsCount + unreadMessagesCount;

  const visibleNotifs = useMemo(() => {
    const base = notifications;
    if (!search.trim()) return base;
    const q = search.toLowerCase();
    return base.filter((n) => n.title.toLowerCase().includes(q) || n.subtitle.toLowerCase().includes(q));
  }, [notifications, search]);

  const visibleMessages = useMemo(() => {
    const effectiveFilter = tab === "messages" ? messageFilter : "all";
    const base = effectiveFilter === "archived"
      ? messages.filter((m) => !!m.archived)
      : effectiveFilter === "unread"
        ? messages.filter((m) => m.unread && !m.archived)
        : messages.filter((m) => !m.archived);
    if (!search.trim()) return base;
    const q = search.toLowerCase();
    return base.filter((m) => m.title.toLowerCase().includes(q) || m.subtitle.toLowerCase().includes(q));
  }, [messageFilter, messages, search, tab]);

  const openMessageThread = (m: typeof visibleMessages[number]) => {
    if (m.unread) {
      void markOneRead("messages", m.id);
    }
    if (onOpenConversation) {
      onOpenConversation({
        convId: m.convId,
        boutiqueId: m.boutiqueId,
        peerId: m.peerId,
        name: m.title,
        avatarUri: m.avatarUrl,
        selfAvatarUri: m.selfAvatarUrl,
      });
      return;
    }
    onOpenConversations?.();
  };

  return (
    <View style={styles.root}>
      {/* Top bar */}
      <View style={styles.topBar}>
        <View style={styles.topRow}>
          <Pressable accessibilityRole="button" onPress={onBack} style={styles.iconBtn}>
            <Ionicons name="chevron-back" size={18} color={isDark ? "#FFFFFF" : "#1A1A2E"} />
          </Pressable>
          <View style={styles.searchBox}>
            <Ionicons name="search" size={13} color={styles._muted} />
            <TextInput
              value={search}
              onChangeText={setSearch}
              placeholder={tr("notifications.search", "Rechercher un produit, une boutique...")}
              placeholderTextColor={styles._muted}
              style={styles.searchInput}
            />
            <View style={styles.searchSubmit}>
              <Ionicons name="search" size={11} color="#FFFFFF" />
            </View>
          </View>
        </View>
      </View>

      <ScrollView style={{ flex: 1 }} contentContainerStyle={styles.scroll} showsVerticalScrollIndicator={false}>
        <Text style={styles.pageTitle}>{tr("notifications.title", "Notifications")}</Text>

        {/* Tabs */}
        <View style={styles.tabsRow}>
          <Pressable accessibilityRole="button" onPress={() => setTab("all")} style={[styles.tabBtn, tab === "all" && styles.tabBtnActive]}>
            <Text style={[styles.tabText, tab === "all" && styles.tabTextActive]}>{tr("notifications.filter.all", "Tout")}</Text>
            <View style={[styles.tabBadge, tab === "all" && styles.tabBadgeActive]}>
              <Text style={[styles.tabBadgeText, tab === "all" && styles.tabBadgeTextActive]}>{totalInboxUnread}</Text>
            </View>
          </Pressable>
          <Pressable accessibilityRole="button" onPress={() => setTab("notifications")} style={[styles.tabBtn, tab === "notifications" && styles.tabBtnActive]}>
            <Text style={[styles.tabText, tab === "notifications" && styles.tabTextActive]}>{tr("notifications.title", "Notifications")}</Text>
            <View style={[styles.tabBadge, tab === "notifications" && styles.tabBadgeActive]}>
              <Text style={[styles.tabBadgeText, tab === "notifications" && styles.tabBadgeTextActive]}>{unreadNotificationsCount}</Text>
            </View>
          </Pressable>
          <Pressable accessibilityRole="button" onPress={() => setTab("messages")} style={[styles.tabBtn, tab === "messages" && styles.tabBtnActive]}>
            <Text style={[styles.tabText, tab === "messages" && styles.tabTextActive]}>{tr("tabs.messages", "Messages")}</Text>
            <View style={[styles.tabBadge, tab === "messages" && styles.tabBadgeActive]}>
              <Text style={[styles.tabBadgeText, tab === "messages" && styles.tabBadgeTextActive]}>{unreadMessagesCount}</Text>
            </View>
          </Pressable>
        </View>

        {tab !== "messages" ? (
          <>
            <Text style={styles.sectionTitle}>{tr("notifications.title", "Notifications")}</Text>
            <Pressable accessibilityRole="button" onPress={() => { void markAllRead("notifications"); }} style={styles.markAllRow}>
              <Ionicons name="checkmark-done" size={12} color="#A855F7" />
              <Text style={styles.markAllText}>{tr("notifications.markAllRead", "Tout marquer comme lu")}</Text>
            </Pressable>

            {/* Notifications list */}
            <View style={styles.listCard}>
              {visibleNotifs.map((n, i) => (
                <Pressable key={n.id} accessibilityRole="button" onPress={() => { if (n.unread) void markOneRead("notifications", n.id); }} style={[styles.notifRow, i < visibleNotifs.length - 1 && styles.notifRowDivider]}>
                  <View style={[styles.notifIcon, { backgroundColor: n.type === "follow" ? "rgba(59,130,246,0.20)" : n.type === "product" ? "rgba(168,85,247,0.18)" : "rgba(34,197,94,0.20)" }]}>
                    <Ionicons name={n.type === "follow" ? "person-add" : n.type === "product" ? "storefront" : "bag-handle"} size={16} color={n.type === "follow" ? "#3B82F6" : n.type === "product" ? "#A855F7" : "#22C55E"} />
                  </View>
                  <View style={styles.notifBody}>
                    <Text style={styles.notifTitle}>{n.title}</Text>
                    <Text numberOfLines={2} style={styles.notifText}>{n.subtitle}</Text>
                  </View>
                  <View style={styles.notifMeta}>
                    <Text style={styles.notifWhen}>{n.time}</Text>
                  </View>
                  <Pressable accessibilityRole="button" onPress={() => { void deleteNotification(n.id); }} style={styles.notifThumbPlaceholder}>
                    <Ionicons name="trash-outline" size={15} color="#EC4899" />
                  </Pressable>
                  {n.unread ? <View style={styles.unreadDot} /> : null}
                </Pressable>
              ))}
              {visibleNotifs.length === 0 ? (
                <View style={styles.emptyState}>
                  <View style={styles.emptyStateIcon}>
                    <Ionicons name="notifications-outline" size={22} color="#A855F7" />
                  </View>
                  <Text style={styles.emptyStateTitle}>Aucune notification</Text>
                  <Text style={styles.emptyStateText}>Les nouvelles alertes apparaitront ici.</Text>
                </View>
              ) : null}
              <Pressable accessibilityRole="button" style={styles.seeAllBtn}>
                <Text style={styles.seeAllText}>{tr("notifications.viewAll", "Voir toutes les notifications")}</Text>
              </Pressable>
            </View>

          </>
        ) : null}

        {tab === "messages" ? (
          <>
            <Text style={styles.sectionTitle}>{tr("tabs.messages", "Messages")}</Text>
            {tab === "messages" ? <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.filtersRow}>
              {messageFilters.map((f) => {
                const a = messageFilter === f.key;
                return (
                  <Pressable
                    key={f.key}
                    accessibilityRole="button"
                    onPress={() => setMessageFilter(f.key)}
                    style={[styles.filterChip, a && styles.filterChipActive]}
                  >
                    <Text style={[styles.filterChipText, a && styles.filterChipTextActive]}>{f.label}</Text>
                  </Pressable>
                );
              })}
            </ScrollView> : null}
            <View style={styles.listCard}>
              {visibleMessages.map((m, i) => (
                <Pressable
                  key={m.conversationKey || `${m.id}-${m.createdAt}`}
                  accessibilityRole="button"
                  onPress={() => openMessageThread(m)}
                  style={[styles.msgRow, i < visibleMessages.length - 1 && styles.notifRowDivider]}
                >
                  {m.unread ? <View style={styles.msgUnreadDot} /> : <View style={{ width: 6 }} />}
                  <View style={[styles.msgAvatar, { backgroundColor: m.direction === "received" ? "#7C3AED" : "#0EA5E9" }]}>
                    <Image
                      source={{ uri: resolvePhotoUri(m.avatarUrl, m.perspective === "vendor" ? CLIENT_FALLBACK_AVATAR : VENDOR_FALLBACK_AVATAR) }}
                      style={StyleSheet.absoluteFillObject}
                    />
                  </View>
                  <View style={styles.msgBody}>
                    <View style={styles.msgHeadRow}>
                      <Text style={styles.msgName}>{m.title}</Text>
                      {m.direction === "received" ? <Ionicons name="mail-unread-outline" size={11} color="#A855F7" /> : null}
                    </View>
                    <Text numberOfLines={1} style={styles.msgPreview}>{m.subtitle}</Text>
                  </View>
                  <View style={styles.msgMeta}>
                    <Text style={styles.msgWhen}>{m.time}</Text>
                    {m.unread ? (
                      <View style={styles.msgUnreadBadge}>
                        <Text style={styles.msgUnreadBadgeText}>{Math.max(1, Number(m.unreadCount || 1))}</Text>
                      </View>
                    ) : null}
                  </View>
                  <Pressable accessibilityRole="button" onPress={() => { void archiveMessageConversation(m); }} style={styles.messageArchiveBtn}>
                    <Ionicons name={m.archived ? "arrow-up-circle-outline" : "archive-outline"} size={14} color={styles._muted} />
                  </Pressable>
                </Pressable>
              ))}
              {visibleMessages.length === 0 ? (
                <View style={styles.emptyState}>
                  <View style={styles.emptyStateIcon}>
                    <Ionicons name="chatbubble-ellipses-outline" size={22} color="#A855F7" />
                  </View>
                  <Text style={styles.emptyStateTitle}>Aucune conversation</Text>
                  <Text style={styles.emptyStateText}>{tr("notifications.emptyMessages", "Aucun message pour le moment.")}</Text>
                </View>
              ) : null}
              <Pressable accessibilityRole="button" onPress={onOpenConversations} style={styles.seeAllBtn}>
                <Text style={styles.seeAllText}>{tr("notifications.viewAllMessages", "Voir tous les messages")}</Text>
              </Pressable>
            </View>
          </>
        ) : null}

        <View style={{ height: 80 }} />
      </ScrollView>
    </View>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0B0814" : "#F4F4F8";
  const cardBg = isDark ? "#15101F" : "#FFFFFF";
  const cardBorder = isDark ? "rgba(255,255,255,0.06)" : "#EAEAF0";
  const text = isDark ? "#FFFFFF" : "#1A1A2E";
  const muted = isDark ? "rgba(255,255,255,0.55)" : "#7A7A8A";
  const subtleBg = isDark ? "rgba(255,255,255,0.04)" : "#F1F1F6";

  return StyleSheet.create({
    _muted: muted as any,
    root: { flex: 1, backgroundColor: bg },

    topBar: {
      gap: 8,
      paddingHorizontal: 12,
      paddingTop: 8,
      paddingBottom: 10,
      backgroundColor: isDark ? "#0F0A1B" : "#FFFFFF",
      borderBottomWidth: 1,
      borderBottomColor: cardBorder,
    },
    topRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    iconBtn: { width: 30, height: 30, borderRadius: 15, alignItems: "center", justifyContent: "center", backgroundColor: subtleBg },
    searchBox: {
      flex: 1,
      flexDirection: "row",
      alignItems: "center",
      gap: 6,
      paddingHorizontal: 10,
      paddingVertical: 5,
      borderRadius: 999,
      backgroundColor: subtleBg,
      borderWidth: 1,
      borderColor: cardBorder,
    },
    searchInput: { flex: 1, color: text, fontSize: 11, fontWeight: "600", paddingVertical: 0 },
    searchSubmit: { width: 22, height: 22, borderRadius: 11, backgroundColor: "#7C3AED", alignItems: "center", justifyContent: "center" },

    topAction: { alignItems: "center", gap: 1, paddingHorizontal: 6 },
    topActionIcon: { width: 26, height: 26, alignItems: "center", justifyContent: "center" },
    topActionBadge: {
      position: "absolute",
      top: -2,
      right: -2,
      minWidth: 14,
      height: 14,
      paddingHorizontal: 3,
      borderRadius: 7,
      backgroundColor: "#EC4899",
      alignItems: "center",
      justifyContent: "center",
    },
    topActionBadgeText: { color: "#FFFFFF", fontSize: 8, fontWeight: "900" },
    topActionLabel: { color: muted, fontSize: 8.5, fontWeight: "700" },
    avatar: { width: 30, height: 30, borderRadius: 15, backgroundColor: "#7C3AED", alignItems: "center", justifyContent: "center", overflow: "hidden" },
    avatarText: { color: "#FFFFFF", fontWeight: "900", fontSize: 12 },

    scroll: { padding: 12, gap: 12 },
    pageTitle: { color: text, fontSize: 18, fontWeight: "900" },
    sectionTitle: { color: text, fontSize: 14, fontWeight: "900", marginTop: 4 },

    tabsRow: {
      flexDirection: "row",
      backgroundColor: cardBg,
      borderRadius: 12,
      borderWidth: 1,
      borderColor: cardBorder,
      padding: 4,
      gap: 4,
    },
    tabBtn: {
      flex: 1,
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "center",
      gap: 6,
      paddingVertical: 10,
      borderRadius: 10,
    },
    tabBtnActive: { backgroundColor: "rgba(124,58,237,0.18)", borderWidth: 1, borderColor: "rgba(124,58,237,0.40)" },
    tabText: { color: muted, fontSize: 11, fontWeight: "800" },
    tabTextActive: { color: text },
    tabBadge: { paddingHorizontal: 6, paddingVertical: 1, borderRadius: 999, backgroundColor: subtleBg },
    tabBadgeActive: { backgroundColor: "#7C3AED" },
    tabBadgeText: { color: muted, fontSize: 9, fontWeight: "900" },
    tabBadgeTextActive: { color: "#FFFFFF" },

    filtersRow: { gap: 6, paddingRight: 8 },
    filterChip: {
      paddingHorizontal: 12,
      paddingVertical: 6,
      borderRadius: 999,
      backgroundColor: cardBg,
      borderWidth: 1,
      borderColor: cardBorder,
    },
    filterChipActive: { backgroundColor: "#7C3AED", borderColor: "#7C3AED" },
    filterChipText: { color: text, fontSize: 10, fontWeight: "800" },
    filterChipTextActive: { color: "#FFFFFF" },
    markAllRow: { flexDirection: "row", alignItems: "center", gap: 4, alignSelf: "flex-end" },
    markAllText: { color: "#A855F7", fontSize: 10, fontWeight: "800" },

    listCard: {
      backgroundColor: cardBg,
      borderRadius: 14,
      borderWidth: 1,
      borderColor: cardBorder,
      paddingVertical: 4,
    },

    notifRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 10,
      paddingHorizontal: 12,
      paddingVertical: 10,
    },
    notifRowDivider: { borderBottomWidth: 1, borderBottomColor: cardBorder },
    notifIcon: {
      width: 32,
      height: 32,
      borderRadius: 10,
      alignItems: "center",
      justifyContent: "center",
    },
    notifBody: { flex: 1, gap: 2 },
    notifTitle: { color: text, fontSize: 11, fontWeight: "900", lineHeight: 14 },
    notifText: { color: muted, fontSize: 9.5, fontWeight: "600", lineHeight: 12 },
    notifMeta: { alignItems: "flex-end" },
    notifWhen: { color: muted, fontSize: 9, fontWeight: "700" },
    notifThumb: { width: 36, height: 36, borderRadius: 8, overflow: "hidden", backgroundColor: subtleBg },
    notifThumbPlaceholder: { width: 8 },
    notifPointsBadge: {
      width: 36,
      height: 36,
      borderRadius: 8,
      alignItems: "center",
      justifyContent: "center",
      gap: 1,
    },
    notifPointsText: { color: "#FFFFFF", fontSize: 9, fontWeight: "900" },
    unreadDot: { width: 7, height: 7, borderRadius: 4, backgroundColor: "#A855F7" },

    seeAllBtn: { paddingVertical: 12, alignItems: "center" },
    seeAllText: { color: "#A855F7", fontSize: 11, fontWeight: "900" },

    msgRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 8,
      paddingHorizontal: 10,
      paddingVertical: 10,
    },
    msgUnreadDot: { width: 6, height: 6, borderRadius: 3, backgroundColor: "#A855F7" },
    msgAvatar: { width: 36, height: 36, borderRadius: 18, alignItems: "center", justifyContent: "center", overflow: "hidden" },
    msgAvatarText: { color: "#FFFFFF", fontWeight: "900", fontSize: 13 },
    msgBody: { flex: 1, gap: 2 },
    msgHeadRow: { flexDirection: "row", alignItems: "center", gap: 4 },
    msgName: { color: text, fontSize: 11, fontWeight: "900" },
    msgPreview: { color: muted, fontSize: 9.5, fontWeight: "600" },
    msgMeta: { alignItems: "flex-end", gap: 4 },
    msgWhen: { color: muted, fontSize: 9, fontWeight: "700" },
    msgUnreadBadge: {
      minWidth: 18,
      height: 18,
      paddingHorizontal: 5,
      borderRadius: 9,
      backgroundColor: "#7C3AED",
      alignItems: "center",
      justifyContent: "center",
    },
    msgUnreadBadgeText: { color: "#FFFFFF", fontSize: 9, fontWeight: "900" },
    messageArchiveBtn: { width: 30, height: 30, borderRadius: 15, alignItems: "center", justifyContent: "center", backgroundColor: subtleBg, borderWidth: 1, borderColor: cardBorder },
    emptyState: { alignItems: "center", justifyContent: "center", paddingVertical: 28, paddingHorizontal: 20, gap: 8 },
    emptyStateIcon: { width: 52, height: 52, borderRadius: 26, alignItems: "center", justifyContent: "center", backgroundColor: isDark ? "rgba(168,85,247,0.16)" : "#F3E8FF" },
    emptyStateTitle: { color: text, fontSize: 14, fontWeight: "900" },
    emptyStateText: { color: muted, fontSize: 11, fontWeight: "800", textAlign: "center", lineHeight: 16 },
  } as any) as any;
}
