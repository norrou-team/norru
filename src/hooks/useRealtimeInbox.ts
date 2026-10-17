import React from "react";
import { AppState } from "react-native";

import { useAuth } from "../auth/AuthContext";
import { subscribeInboxRefresh } from "../utils/inboxEvents";
import { apiGetJson, apiPostJson } from "../api/http";
import { initSystemNotifications, pushSystemNotification } from "../utils/systemNotifications";

type FeedNotificationApiItem = {
  id: string;
  type: "product" | "follow" | "order";
  title: string;
  subtitle: string;
  created_at: string;
  unread: boolean;
  order_id?: string;
  invoice_number?: string;
  action?: "invoice" | "review" | "confirm_receipt" | "track" | "";
};

type FeedMessageApiItem = {
  id: string;
  conv_id?: number;
  peer_id?: number;
  perspective?: "client" | "vendor";
  direction: "received" | "sent";
  title: string;
  subtitle: string;
  created_at: string;
  unread: boolean;
  unread_count?: number;
  boutique_id?: number;
  avatar_url?: string | null;
  self_avatar_url?: string | null;
  archived?: boolean;
};

type FeedResponse = {
  success?: boolean;
  feed?: FeedNotificationApiItem[];
  messageFeed?: FeedMessageApiItem[];
  totalUnread?: number;
  totalMessageUnread?: number;
};

type ConversationListApiItem = {
  id: string;
  conv_id?: number;
  boutique_id?: number;
  perspective?: "client" | "vendor";
  peer_id?: number;
  peer_name?: string;
  avatar_url?: string | null;
  self_avatar_url?: string | null;
  preview?: string;
  last_update?: string;
  unread?: number;
  archived?: boolean;
  unread_count?: number;
};

export type InboxNotificationItem = {
  id: string;
  key: string;
  type: "product" | "follow" | "order";
  title: string;
  subtitle: string;
  createdAt: string;
  time: string;
  unread: boolean;
  orderId?: string;
  invoiceNumber?: string;
  action?: "invoice" | "review" | "confirm_receipt" | "track" | "";
};

export type InboxMessageItem = {
  id: string;
  convId?: number;
  peerId?: number;
  perspective?: "client" | "vendor";
  direction: "received" | "sent";
  title: string;
  subtitle: string;
  createdAt: string;
  time: string;
  unread: boolean;
  unreadCount: number;
  boutiqueId?: number;
  avatarUrl?: string;
  selfAvatarUrl?: string;
  conversationKey: string;
  archived?: boolean;
};

type Options = {
  pollMs?: number;
  enablePush?: boolean;
  includeMessages?: boolean;
};

function formatRelativeTime(value: string): string {
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) {
    return "Maintenant";
  }
  const deltaMs = Date.now() - date.getTime();
  if (deltaMs < -60_000) {
    return date.toLocaleTimeString("fr-FR", { hour: "2-digit", minute: "2-digit" });
  }
  const deltaMin = Math.floor(Math.max(0, deltaMs) / 60000);
  if (deltaMin < 1) return "À l'instant";
  if (deltaMin < 60) return `Il y a ${deltaMin} min`;
  if (deltaMin < 60 * 24) {
    return date.toLocaleTimeString("fr-FR", { hour: "2-digit", minute: "2-digit" });
  }
  if (deltaMin < 60 * 48) return "Hier";
  const deltaDays = Math.floor(deltaMin / (60 * 24));
  if (deltaDays < 7) return `Il y a ${deltaDays} j`;
  return date.toLocaleDateString("fr-FR", { day: "2-digit", month: "2-digit" });
}

function toConversationKey(item: { id?: string; convId?: number; title: string; boutiqueId?: number; peerId?: number; perspective?: "client" | "vendor" }): string {
  const convId = Number(item.convId);
  if (Number.isFinite(convId) && convId > 0) return `conv-${convId}`;
  const boutiqueId = Number(item.boutiqueId);
  const peerId = Number(item.peerId);
  if (item.perspective === "vendor" && Number.isFinite(boutiqueId) && boutiqueId > 0 && Number.isFinite(peerId) && peerId > 0) {
    return `vendor-${boutiqueId}-${peerId}`;
  }
  if (Number.isFinite(boutiqueId) && boutiqueId > 0) {
    return `b-${boutiqueId}`;
  }
  return `name-${item.title.trim().toLowerCase()}-${item.id || ""}`;
}

function dedupeMessageConversations(items: InboxMessageItem[]): InboxMessageItem[] {
  const seen = new Set<string>();
  const seenIds = new Set<string>();
  const out: InboxMessageItem[] = [];
  for (const item of items) {
    const key = item.conversationKey || item.id;
    const idIsUseful = item.id !== "c-0" && item.id !== "v-0" && item.id !== "conv-0";
    if (seen.has(key) || (idIsUseful && seenIds.has(item.id))) continue;
    seen.add(key);
    if (idIsUseful) seenIds.add(item.id);
    out.push(item);
  }
  return out;
}

function normalizeNotifications(items: InboxNotificationItem[]): InboxNotificationItem[] {
  const seen = new Set<string>();
  const out: InboxNotificationItem[] = [];
  for (const item of items) {
    const key = item.key || item.id;
    if (seen.has(key)) continue;
    seen.add(key);
    out.push(item);
  }
  return out;
}

/**
 * Requêtes partagées : plusieurs écrans (barre d'onglets, accueil, profil, tableau de bord…) interrogeaient les
 * MÊMES adresses toutes les 6 s, chacun de son côté. Une requête en cours ou de moins de 4 s est réutilisée.
 */
const SHARED_MAX_AGE_MS = 4000;
const sharedRequests = new Map<string, { at: number; promise: Promise<any> }>();
export function sharedGet<T>(path: string, sessionId: string): Promise<Awaited<ReturnType<typeof apiGetJson<T>>>> {
  const key = `${sessionId}|${path}`;
  const hit = sharedRequests.get(key);
  if (hit && Date.now() - hit.at < SHARED_MAX_AGE_MS) return hit.promise;
  const promise = apiGetJson<T>(path, { sessionId, timeoutMs: 9000 });
  sharedRequests.set(key, { at: Date.now(), promise });
  promise.catch(() => sharedRequests.delete(key));
  return promise;
}

export function useRealtimeInbox(options?: Options) {
  const { sessionId } = useAuth();
  const pollMs = Math.max(3000, Number(options?.pollMs) || 8000);
  const enablePush = !!options?.enablePush;
  const includeMessages = options?.includeMessages !== false;

  const [notifications, setNotifications] = React.useState<InboxNotificationItem[]>([]);
  const [messages, setMessages] = React.useState<InboxMessageItem[]>([]);
  const [loading, setLoading] = React.useState(false);

  const hydratedRef = React.useRef(false);
  const notificationsRef = React.useRef<InboxNotificationItem[]>([]);
  const messagesRef = React.useRef<InboxMessageItem[]>([]);

  const refresh = React.useCallback(async () => {
    if (!sessionId) {
      notificationsRef.current = [];
      messagesRef.current = [];
      setNotifications([]);
      setMessages([]);
      hydratedRef.current = false;
      return;
    }

    if (!hydratedRef.current) setLoading(true);
    try {
      const res = await sharedGet<FeedResponse>("/fetch_notifications.php", sessionId);
      if (!res.ok || !res.data?.success) {
        return;
      }

      const nextNotifications = normalizeNotifications(
        Array.isArray(res.data.feed)
          ? res.data.feed.map((item) => ({
              id: String(item.id),
              key: String(item.id),
              type: item.type,
              title: item.title,
              subtitle: item.subtitle,
              createdAt: item.created_at,
              time: formatRelativeTime(item.created_at),
              unread: !!item.unread,
              orderId: item.order_id || undefined,
              invoiceNumber: item.invoice_number || undefined,
              action: item.action || "",
            }))
          : []
      );

      let nextMessages: InboxMessageItem[] = [];
      if (includeMessages) {
        const convRes = await sharedGet<{ success?: boolean; items?: ConversationListApiItem[] }>(
          "/nouru_/app/api_php/api_conversations_list.php",
          sessionId
        );
        const conversationFeed: FeedMessageApiItem[] =
          convRes.ok && convRes.data?.success && Array.isArray(convRes.data.items)
            ? convRes.data.items
                .map((item) => ({
                  id: item.id && item.id !== "c-0" && item.id !== "v-0" ? item.id : `${item.perspective || "conv"}-${Number(item.boutique_id) || 0}-${Number(item.peer_id) || 0}-${item.last_update || ""}`,
                  conv_id: Number(item.conv_id) || undefined,
                  peer_id: Number(item.peer_id) || undefined,
                  perspective: item.perspective,
                  direction: Number(item.unread) > 0 ? "received" : "sent",
                  title: item.peer_name || (item.perspective === "vendor" ? "Client" : "Boutique"),
                  subtitle: item.preview || "Conversation active",
                  created_at: item.last_update || new Date().toISOString(),
                  unread: Number(item.unread) > 0,
                  boutique_id: Number(item.boutique_id) || undefined,
                  avatar_url: item.avatar_url || null,
                  self_avatar_url: item.self_avatar_url || null,
                  archived: !!item.archived,
                }))
            : (Array.isArray(res.data.messageFeed) ? res.data.messageFeed : []);

        nextMessages = dedupeMessageConversations(
          conversationFeed.map((item) => {
                const boutiqueId = Number(item.boutique_id);
                return {
                  id: String(item.id),
                  convId: Number(item.conv_id) > 0 ? Number(item.conv_id) : undefined,
                  peerId: Number(item.peer_id) > 0 ? Number(item.peer_id) : undefined,
                  perspective: item.perspective,
                  direction: item.direction,
                  title: item.title,
                  subtitle: item.subtitle,
                  createdAt: item.created_at,
                  time: formatRelativeTime(item.created_at),
                  unread: !!item.unread,
                  unreadCount: Number(item.unread_count ?? (item.unread ? 1 : 0)) || 0,
                  boutiqueId: Number.isFinite(boutiqueId) && boutiqueId > 0 ? boutiqueId : undefined,
                  avatarUrl: item.avatar_url || undefined,
                  selfAvatarUrl: item.self_avatar_url || undefined,
                  archived: !!item.archived,
                  conversationKey: toConversationKey({
                    id: String(item.id),
                    convId: Number(item.conv_id) > 0 ? Number(item.conv_id) : undefined,
                    title: item.title,
                    peerId: Number(item.peer_id) > 0 ? Number(item.peer_id) : undefined,
                    perspective: item.perspective,
                    boutiqueId: Number.isFinite(boutiqueId) && boutiqueId > 0 ? boutiqueId : undefined,
                  }),
                };
              })
        );
      }

      if (enablePush && hydratedRef.current) {
        const previousNotificationKeys = new Set(
          notificationsRef.current.filter((item) => item.unread).map((item) => item.key)
        );
        const previousMessageKeys = new Set(
          messagesRef.current.filter((item) => item.unread).map((item) => item.id)
        );

        void initSystemNotifications().catch(() => undefined);

        for (const item of nextNotifications) {
          if (item.unread && !previousNotificationKeys.has(item.key)) {
            void pushSystemNotification({
              title: item.title,
              body: item.subtitle,
              data: { kind: "notification", notificationId: item.id, type: item.type },
            }).catch(() => undefined);
          }
        }

        if (includeMessages) {
          for (const item of nextMessages) {
            if (item.unread && !previousMessageKeys.has(item.id)) {
              void pushSystemNotification({
                title: item.title,
                body: item.subtitle,
                data: { kind: "message", messageId: item.id, boutiqueId: item.boutiqueId ?? null },
              }).catch(() => undefined);
            }
          }
        }
      }

      notificationsRef.current = nextNotifications;
      messagesRef.current = nextMessages;
      setNotifications(nextNotifications);
      setMessages(nextMessages);
      hydratedRef.current = true;
    } finally {
      setLoading(false);
    }
  }, [enablePush, includeMessages, sessionId]);

  React.useEffect(() => {
    void refresh();
    // Rien n'est demandé quand l'app est en arrière-plan (batterie, données mobiles) ; mise à jour au retour.
    const timer = setInterval(() => {
      if (AppState.currentState === "active") void refresh();
    }, pollMs);
    const appStateSub = AppState.addEventListener("change", (state) => { if (state === "active") void refresh(); });
    const unsubscribe = subscribeInboxRefresh(() => {
      void refresh();
    });
    return () => {
      clearInterval(timer);
      appStateSub.remove();
      unsubscribe();
    };
  }, [pollMs, refresh]);

  const markAllRead = React.useCallback(async (scope: "notifications" | "messages") => {
    if (!sessionId) return;
    const res = await apiPostJson<{ success?: boolean }>("/mark_notification_read.php", { scope }, { sessionId, timeoutMs: 6000 });
    sharedRequests.clear();
    if (!res.ok || !res.data?.success) return;
    if (scope === "notifications") {
      setNotifications((prev) => prev.map((item) => ({ ...item, unread: false })));
    } else {
      setMessages((prev) => prev.map((item) => ({ ...item, unread: false })));
    }
  }, [sessionId]);

  /** Marque UNE notification / UN message comme lu : tout de suite à l'écran, annulé si le serveur refuse. */
  const markOneRead = React.useCallback(async (scope: "notifications" | "messages", id: string) => {
    if (!sessionId) return;
    const setRead = (unread: boolean) => {
      if (scope === "notifications") setNotifications((prev) => prev.map((item) => (item.id === id ? { ...item, unread } : item)));
      else setMessages((prev) => prev.map((item) => (item.id === id ? { ...item, unread } : item)));
    };
    setRead(false);
    const res = await apiPostJson<{ success?: boolean }>("/mark_notification_read.php", { scope, id }, { sessionId, timeoutMs: 6000 });
    sharedRequests.clear();
    if (!res.ok || !res.data?.success) setRead(true);
  }, [sessionId]);

  const deleteNotification = React.useCallback(async (id: string) => {
    if (!sessionId) return false;
    const prev = notifications;
    setNotifications((items) => items.filter((item) => item.id !== id));
    const res = await apiPostJson<{ success?: boolean }>("/delete_notification.php", { id }, { sessionId, timeoutMs: 6000 });
    if (res.ok && res.data?.success) {
      return true;
    }
    setNotifications(prev);
    return false;
  }, [notifications, sessionId]);

  const archiveMessageConversation = React.useCallback(async (item: InboxMessageItem) => {
    if (!sessionId || !item.convId) return false;
    const prev = messages;
    const nextArchived = !item.archived;
    setMessages((items) => items.map((m) => (
      m.conversationKey === item.conversationKey ? { ...m, archived: nextArchived } : m
    )));
    const res = await apiPostJson<{ success?: boolean }>(
      "/nouru_/app/api_php/api_conversation_archive.php",
      { conv_id: item.convId, perspective: item.perspective || "client", archived: nextArchived ? 1 : 0 },
      { sessionId, timeoutMs: 7000 }
    );
    if (res.ok && res.data?.success) return true;
    setMessages(prev);
    return false;
  }, [messages, sessionId]);

  const unreadNotificationsCount = React.useMemo(
    () => notifications.filter((item) => item.unread).length,
    [notifications]
  );

  const unreadMessagesCount = React.useMemo(
    () => messages.reduce((acc, item) => acc + (!item.archived ? Number(item.unreadCount || (item.unread ? 1 : 0)) : 0), 0),
    [messages]
  );

  return {
    notifications,
    messages,
    loading,
    refresh,
    markAllRead,
    markOneRead,
    deleteNotification,
    archiveMessageConversation,
    unreadNotificationsCount,
    unreadMessagesCount,
  };
}
