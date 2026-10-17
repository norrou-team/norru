import React, { useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { ActivityIndicator, Alert, Image, Modal, Pressable, ScrollView, StyleSheet, Text, View } from "react-native";

import { useTheme } from "../context/ThemeContext";
import { useAuth } from "../auth/AuthContext";
import { useRealtimeInbox, type InboxNotificationItem } from "../hooks/useRealtimeInbox";
import type { ConversationLaunchTarget } from "./ConversationsScreen";
import { useI18n } from "../context/I18nContext";
import { CLIENT_FALLBACK_AVATAR, resolvePhotoUri, VENDOR_FALLBACK_AVATAR } from "../utils/userPhoto";
import { apiPostJson } from "../api/http";
import { endpoints } from "../api/endpoints";
import { fetchShopInvoice, openInvoicePdf } from "../utils/invoice";
import { OrderReviewSheet } from "../components/commerce/OrderReviewSheet";

type Props = {
  onBack?: () => void;
  onOpenConversations?: () => void;
  onOpenConversation?: (target: ConversationLaunchTarget) => void;
};

type Tab = "notifications" | "messages";
type MessageFilterKey = "all" | "unread" | "archived";

export default function NotificationsScreen({ onBack, onOpenConversations, onOpenConversation }: Props) {
  const { mode } = useTheme();
  const { sessionId } = useAuth();
  const { t } = useI18n();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);
  const tr = (key: string, fallback: string) => {
    const value = t(key);
    return value === key ? fallback : value;
  };
  const {
    notifications,
    messages,
    markAllRead,
    markOneRead,
    deleteNotification,
    archiveMessageConversation,
    unreadNotificationsCount,
    unreadMessagesCount,
  } = useRealtimeInbox({ enablePush: false, pollMs: 6000 });

  const [tab, setTab] = useState<Tab>("notifications");
  const [messageFilter, setMessageFilter] = useState<MessageFilterKey>("all");
  const [busyId, setBusyId] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);
  const [reviewOrderId, setReviewOrderId] = useState<string | null>(null);
  const [detail, setDetail] = useState<InboxNotificationItem | null>(null);

  const visibleMessages = useMemo(() => {
    if (messageFilter === "archived") return messages.filter((m) => !!m.archived);
    if (messageFilter === "unread") return messages.filter((m) => m.unread && !m.archived);
    return messages.filter((m) => !m.archived);
  }, [messageFilter, messages]);

  const openMessageThread = (m: typeof visibleMessages[number]) => {
    if (m.unread) void markOneRead("messages", m.id);
    if (onOpenConversation) {
      onOpenConversation({ convId: m.convId, boutiqueId: m.boutiqueId, peerId: m.peerId, name: m.title, avatarUri: m.avatarUrl, selfAvatarUri: m.selfAvatarUrl });
      return;
    }
    onOpenConversations?.();
  };

  const flash = (text: string) => {
    setNotice(text);
    setTimeout(() => setNotice(null), 3500);
  };

  const runAction = async (n: InboxNotificationItem) => {
    if (n.unread) void markOneRead("notifications", n.id);
    if (n.action === "invoice" && n.invoiceNumber) {
      setBusyId(n.id);
      const res = await fetchShopInvoice(sessionId, { number: n.invoiceNumber });
      setBusyId(null);
      if (res.ok && res.data?.success && res.data.invoice?.pdf_url) await openInvoicePdf(res.data.invoice.pdf_url);
      else flash((res.ok ? res.data?.error : res.error) || "Facture indisponible pour le moment.");
      return;
    }
    if (n.action === "review" && n.orderId) {
      setReviewOrderId(n.orderId);
      return;
    }
    if (n.action === "confirm_receipt" && n.orderId) {
      Alert.alert("Confirmer la réception", `Avez-vous bien reçu votre commande #${n.orderId} en bon état ?`, [
        { text: "Pas encore", style: "cancel" },
        {
          text: "Oui, je l'ai reçue",
          onPress: async () => {
            setBusyId(n.id);
            const res = await apiPostJson<{ success?: boolean; error?: string }>(
              endpoints.products.mobileOrders.path,
              { action: "confirm_receipt", payment_id: n.orderId },
              { sessionId, timeoutMs: 12000 }
            );
            setBusyId(null);
            if (res.ok && res.data?.success) {
              flash("Réception confirmée. Merci !");
              setReviewOrderId(n.orderId ?? null);
            } else {
              flash((res.ok ? res.data?.error : res.error) || "Confirmation impossible.");
            }
          },
        },
      ]);
    }
  };

  const actionLabel = (n: InboxNotificationItem) =>
    n.action === "invoice" ? "Voir la facture (PDF)"
      : n.action === "review" ? "Donner mon avis"
        : n.action === "confirm_receipt" ? "Confirmer la réception"
          : "";

  return (
    <View style={styles.root}>
      {/* En-tête */}
      <View style={styles.header}>
        <Pressable accessibilityRole="button" accessibilityLabel="Retour" onPress={onBack} style={styles.backBtn} hitSlop={8}>
          <Ionicons name="chevron-back" size={22} color={styles._text} />
        </Pressable>
        <Text style={styles.headerTitle}>{tr("notifications.title", "Notifications")}</Text>
        {tab === "notifications" && unreadNotificationsCount > 0 ? (
          <Pressable accessibilityRole="button" onPress={() => { void markAllRead("notifications"); }} hitSlop={8}>
            <Text style={styles.headerAction}>Tout lire</Text>
          </Pressable>
        ) : <View style={{ width: 54 }} />}
      </View>

      {/* Onglets */}
      <View style={styles.tabs}>
        {([
          ["notifications", tr("notifications.title", "Notifications"), unreadNotificationsCount],
          ["messages", tr("tabs.messages", "Messages"), unreadMessagesCount],
        ] as const).map(([key, label, count]) => {
          const active = tab === key;
          return (
            <Pressable key={key} accessibilityRole="tab" accessibilityState={{ selected: active }} onPress={() => setTab(key)} style={[styles.tab, active && styles.tabActive]}>
              <Text style={[styles.tabText, active && styles.tabTextActive]}>{label}</Text>
              {count > 0 ? <View style={styles.countPill}><Text style={styles.countText}>{count > 99 ? "99+" : count}</Text></View> : null}
            </Pressable>
          );
        })}
      </View>

      {notice ? <View style={styles.notice}><Text style={styles.noticeText}>{notice}</Text></View> : null}

      <ScrollView style={{ flex: 1 }} contentContainerStyle={styles.scroll} showsVerticalScrollIndicator={false}>
        {tab === "notifications" ? (
          notifications.length ? (
            <View style={styles.list}>
              {notifications.map((n, i) => {
                const label = actionLabel(n);
                return (
                  <Pressable
                    key={n.id}
                    accessibilityRole="button"
                    onPress={() => { if (n.unread) void markOneRead("notifications", n.id); setDetail(n); }}
                    style={[styles.row, i < notifications.length - 1 && styles.rowDivider]}
                  >
                    <View style={[styles.dot, n.unread && styles.dotUnread]} />
                    <View style={styles.rowBody}>
                      <View style={styles.rowHead}>
                        <Text style={[styles.rowTitle, n.unread && { fontWeight: "900" }]} numberOfLines={1}>{n.title}</Text>
                        <Text style={styles.rowTime}>{n.time}</Text>
                      </View>
                      <Text style={styles.rowText} numberOfLines={3}>{n.subtitle}</Text>
                      {label ? (
                        <Pressable accessibilityRole="button" onPress={() => void runAction(n)} disabled={busyId === n.id} style={styles.actionBtn}>
                          {busyId === n.id ? <ActivityIndicator size="small" color={styles._onInk} /> : <Text style={styles.actionText}>{label}</Text>}
                        </Pressable>
                      ) : null}
                    </View>
                    <Pressable accessibilityRole="button" accessibilityLabel="Supprimer" onPress={() => { void deleteNotification(n.id); }} style={styles.deleteBtn} hitSlop={8}>
                      <Ionicons name="close" size={16} color={styles._muted} />
                    </Pressable>
                  </Pressable>
                );
              })}
            </View>
          ) : (
            <View style={styles.empty}>
              <Text style={styles.emptyTitle}>Aucune notification</Text>
              <Text style={styles.emptyText}>Paiements, expéditions, factures et retraits s'afficheront ici.</Text>
            </View>
          )
        ) : (
          <>
            <View style={styles.filters}>
              {([
                ["all", tr("notifications.messages.all", "Tous")],
                ["unread", tr("notifications.messages.unread", "Non lus")],
                ["archived", tr("notifications.messages.archived", "Archivés")],
              ] as const).map(([key, label]) => {
                const active = messageFilter === key;
                return (
                  <Pressable key={key} accessibilityRole="button" onPress={() => setMessageFilter(key)} style={[styles.filter, active && styles.filterActive]}>
                    <Text style={[styles.filterText, active && styles.filterTextActive]}>{label}</Text>
                  </Pressable>
                );
              })}
            </View>
            {visibleMessages.length ? (
              <View style={styles.list}>
                {visibleMessages.map((m, i) => (
                  <Pressable
                    key={m.conversationKey || `${m.id}-${m.createdAt}`}
                    accessibilityRole="button"
                    onPress={() => openMessageThread(m)}
                    style={[styles.row, styles.msgRow, i < visibleMessages.length - 1 && styles.rowDivider]}
                  >
                    <View style={styles.avatar}>
                      <Image source={{ uri: resolvePhotoUri(m.avatarUrl, m.perspective === "vendor" ? CLIENT_FALLBACK_AVATAR : VENDOR_FALLBACK_AVATAR) }} style={StyleSheet.absoluteFillObject} />
                    </View>
                    <View style={styles.rowBody}>
                      <View style={styles.rowHead}>
                        <Text style={[styles.rowTitle, m.unread && { fontWeight: "900" }]} numberOfLines={1}>{m.title}</Text>
                        <Text style={styles.rowTime}>{m.time}</Text>
                      </View>
                      <View style={styles.rowHead}>
                        <Text style={[styles.rowText, { flex: 1 }]} numberOfLines={1}>{m.subtitle}</Text>
                        {m.unread ? <View style={styles.countPill}><Text style={styles.countText}>{Math.max(1, Number(m.unreadCount || 1))}</Text></View> : null}
                      </View>
                    </View>
                    <Pressable accessibilityRole="button" accessibilityLabel={m.archived ? "Désarchiver" : "Archiver"} onPress={() => { void archiveMessageConversation(m); }} style={styles.deleteBtn} hitSlop={8}>
                      <Ionicons name={m.archived ? "arrow-undo-outline" : "archive-outline"} size={16} color={styles._muted} />
                    </Pressable>
                  </Pressable>
                ))}
              </View>
            ) : (
              <View style={styles.empty}>
                <Text style={styles.emptyTitle}>Aucune conversation</Text>
                <Text style={styles.emptyText}>{tr("notifications.emptyMessages", "Vos échanges avec les boutiques s'afficheront ici.")}</Text>
              </View>
            )}
            {onOpenConversations ? (
              <Pressable accessibilityRole="button" onPress={onOpenConversations} style={styles.seeAll}>
                <Text style={styles.seeAllText}>{tr("notifications.viewAllMessages", "Ouvrir la messagerie")}</Text>
              </Pressable>
            ) : null}
          </>
        )}
        <View style={{ height: 80 }} />
      </ScrollView>

      {/* Notification en entier */}
      <Modal visible={!!detail} transparent animationType="slide" onRequestClose={() => setDetail(null)}>
        <Pressable style={styles.detailBackdrop} onPress={() => setDetail(null)}>
          <Pressable style={styles.detailSheet} onPress={() => {}}>
            <View style={styles.detailHandle} />
            <Text style={styles.detailTitle}>{detail?.title}</Text>
            <Text style={styles.detailTime}>{detail?.time}</Text>
            <ScrollView style={{ maxHeight: 320 }}>
              <Text style={styles.detailText}>{detail?.subtitle}</Text>
            </ScrollView>
            {detail && actionLabel(detail) ? (
              <Pressable accessibilityRole="button" onPress={() => { const d = detail; setDetail(null); if (d) void runAction(d); }} style={styles.detailPrimary}>
                <Text style={styles.detailPrimaryText}>{actionLabel(detail)}</Text>
              </Pressable>
            ) : null}
            <View style={styles.detailRow}>
              <Pressable
                accessibilityRole="button"
                onPress={() => {
                  if (!detail) return;
                  const id = detail.id;
                  setDetail(null);
                  void deleteNotification(id);
                }}
                style={styles.detailDanger}
              >
                <Text style={styles.detailDangerText}>Supprimer</Text>
              </Pressable>
              <Pressable accessibilityRole="button" onPress={() => setDetail(null)} style={styles.detailSecondary}>
                <Text style={styles.detailSecondaryText}>Fermer</Text>
              </Pressable>
            </View>
          </Pressable>
        </Pressable>
      </Modal>

      <OrderReviewSheet orderId={reviewOrderId} onClose={() => setReviewOrderId(null)} />
    </View>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0F0F0F" : "#FFFFFF";
  const border = isDark ? "rgba(255,255,255,0.09)" : "#E5E3DE";
  const surface = isDark ? "rgba(255,255,255,0.05)" : "#F1F0ED";
  const text = isDark ? "#F5F5F4" : "#141414";
  const muted = isDark ? "rgba(255,255,255,0.58)" : "#6B6B6B";
  const onInk = isDark ? "#141414" : "#FFFFFF";
  const accent = "#C8441A";
  return {
    _text: text,
    _muted: muted,
    _onInk: onInk,
    ...StyleSheet.create({
      root: { flex: 1, backgroundColor: bg },
      header: { flexDirection: "row", alignItems: "center", paddingHorizontal: 10, height: 54, gap: 6 },
      backBtn: { width: 40, height: 40, alignItems: "center", justifyContent: "center" },
      headerTitle: { flex: 1, color: text, fontSize: 19, fontWeight: "900", letterSpacing: -0.3 },
      headerAction: { color: text, fontSize: 13, fontWeight: "800", textDecorationLine: "underline", paddingHorizontal: 6 },
      tabs: { flexDirection: "row", gap: 22, paddingHorizontal: 16, borderBottomWidth: 1, borderBottomColor: border },
      tab: { flexDirection: "row", alignItems: "center", gap: 6, paddingVertical: 11, borderBottomWidth: 2, borderBottomColor: "transparent", marginBottom: -1 },
      tabActive: { borderBottomColor: text },
      tabText: { color: muted, fontSize: 14, fontWeight: "700" },
      tabTextActive: { color: text, fontWeight: "900" },
      countPill: { minWidth: 20, height: 20, paddingHorizontal: 6, borderRadius: 10, backgroundColor: accent, alignItems: "center", justifyContent: "center" },
      countText: { color: "#FFFFFF", fontSize: 10.5, fontWeight: "900" },
      notice: { margin: 12, marginBottom: 0, borderRadius: 12, backgroundColor: surface, padding: 12 },
      noticeText: { color: text, fontSize: 12.5, fontWeight: "700" },
      scroll: { padding: 12 },
      list: {},
      row: { flexDirection: "row", alignItems: "flex-start", gap: 10, paddingVertical: 14, paddingHorizontal: 4 },
      msgRow: { alignItems: "center" },
      rowDivider: { borderBottomWidth: 1, borderBottomColor: border },
      dot: { width: 8, height: 8, borderRadius: 4, marginTop: 6, backgroundColor: "transparent" },
      dotUnread: { backgroundColor: accent },
      rowBody: { flex: 1, gap: 4 },
      rowHead: { flexDirection: "row", alignItems: "center", gap: 8 },
      rowTitle: { flex: 1, color: text, fontSize: 14, fontWeight: "700" },
      rowTime: { color: muted, fontSize: 11 },
      rowText: { color: muted, fontSize: 13, lineHeight: 18 },
      actionBtn: { alignSelf: "flex-start", marginTop: 6, height: 34, paddingHorizontal: 14, borderRadius: 10, backgroundColor: text, alignItems: "center", justifyContent: "center", minWidth: 120 },
      actionText: { color: onInk, fontSize: 12.5, fontWeight: "800" },
      deleteBtn: { width: 28, height: 28, alignItems: "center", justifyContent: "center" },
      avatar: { width: 44, height: 44, borderRadius: 22, overflow: "hidden", backgroundColor: surface },
      filters: { flexDirection: "row", gap: 8, marginBottom: 4 },
      filter: { height: 32, paddingHorizontal: 14, borderRadius: 999, borderWidth: 1, borderColor: border, justifyContent: "center" },
      filterActive: { backgroundColor: text, borderColor: text },
      filterText: { color: text, fontSize: 12.5, fontWeight: "700" },
      filterTextActive: { color: onInk, fontWeight: "900" },
      empty: { alignItems: "center", paddingVertical: 60, paddingHorizontal: 30, gap: 6 },
      emptyTitle: { color: text, fontSize: 15, fontWeight: "900" },
      emptyText: { color: muted, fontSize: 13, textAlign: "center", lineHeight: 19 },
      seeAll: { alignItems: "center", paddingVertical: 16 },
      seeAllText: { color: text, fontSize: 13, fontWeight: "800", textDecorationLine: "underline" },
      detailBackdrop: { flex: 1, backgroundColor: "rgba(0,0,0,0.45)", justifyContent: "flex-end" },
      detailSheet: { backgroundColor: isDark ? "#181818" : "#FFFFFF", borderTopLeftRadius: 22, borderTopRightRadius: 22, padding: 20, paddingBottom: 30, gap: 10 },
      detailHandle: { width: 40, height: 4, borderRadius: 2, backgroundColor: border, alignSelf: "center", marginBottom: 6 },
      detailTitle: { color: text, fontSize: 18, fontWeight: "900" },
      detailTime: { color: muted, fontSize: 12 },
      detailText: { color: text, fontSize: 15, lineHeight: 22 },
      detailPrimary: { height: 48, borderRadius: 14, backgroundColor: text, alignItems: "center", justifyContent: "center", marginTop: 6 },
      detailPrimaryText: { color: onInk, fontSize: 14.5, fontWeight: "900" },
      detailRow: { flexDirection: "row", gap: 10 },
      detailDanger: { flex: 1, height: 46, borderRadius: 14, borderWidth: 1, borderColor: isDark ? "rgba(185,28,28,0.5)" : "#F0C9C9", alignItems: "center", justifyContent: "center" },
      detailDangerText: { color: "#B91C1C", fontSize: 14, fontWeight: "900" },
      detailSecondary: { flex: 1, height: 46, borderRadius: 14, borderWidth: 1, borderColor: border, alignItems: "center", justifyContent: "center" },
      detailSecondaryText: { color: text, fontSize: 14, fontWeight: "800" },    }),
  };
}
