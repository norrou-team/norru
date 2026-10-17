import React, { useEffect, useMemo, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import * as ImagePicker from "expo-image-picker";
import { ResizeMode, Video } from "expo-av";
import {
  Alert,
  Dimensions,
  Image,
  Keyboard,
  KeyboardAvoidingView,
  Linking,
  Modal,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from "react-native";
import { useSafeAreaInsets } from "react-native-safe-area-context";

import { useTheme } from "../context/ThemeContext";
import { useAuth } from "../auth/AuthContext";
import { apiGetJson, apiPostJson, apiPostMultipart } from "../api/http";
import { endpoints } from "../api/endpoints";
import type { BoutiqueRef } from "./BoutiqueScreen";
import { CLIENT_FALLBACK_AVATAR, resolvePhotoUri, VENDOR_FALLBACK_AVATAR } from "../utils/userPhoto";
import { SkeletonList } from "../components/common/SkeletonBlocks";
import { chatPreviewText, parseChatCard, type ChatCard } from "../utils/chatCards";
import { resolvePublicMediaUrl } from "../config/api";
import { getLiveSocket, type LiveSocket } from "../realtime/socketClient";
import { requestInboxRefresh } from "../utils/inboxEvents";
import AsyncStorage from "@react-native-async-storage/async-storage";

/** Fils déjà ouverts (mémoire) : rouvrir une conversation affiche ses messages tout de suite. */
const threadCache = new Map<string, ChatMsg[]>();
function threadKey(c: { conv_id?: number; boutique_id?: number; id?: string }) {
  if (Number(c.conv_id) > 0) return `conv-${c.conv_id}`;
  if (Number(c.boutique_id) > 0) return `b-${c.boutique_id}`;
  return String(c.id || "");
}

export type ConversationLaunchTarget = {
  convId?: number;
  boutiqueId?: number;
  peerId?: number;
  perspective?: "client" | "vendor";
  name: string;
  avatarUri?: string | null;
  selfAvatarUri?: string | null;
};

type Props = {
  onBack: () => void;
  onOpenConversation?: (boutique: BoutiqueRef) => void;
  initialBoutique?: BoutiqueRef;
  initialConversation?: ConversationLaunchTarget;
};

type ConvTab = "all" | "unread" | "archived";

type ConvItem = {
  id: string;
  conv_id?: number;
  boutique_id?: number;
  perspective?: "client" | "vendor";
  peer_id?: number;
  name: string;
  verified?: boolean;
  online?: boolean;
  avatarColor?: string;
  avatarUri?: string;
  selfAvatarUri?: string;
  preview: string;
  when: string;
  unread?: number;
  archived?: boolean;
};

type ChatMsg = {
  id: string;
  from: "them" | "me";
  text: string;
  time: string;
  createdAt: string;
  dateKey: string;
  dateLabel: string;
  mediaUrls: string[];
  replyPreview?: string | null;
  replyHasMedia?: boolean;
  deliveryStatus: "sending" | "sent" | "read";
};

type ChatMessageApiItem = {
  id: number;
  message: string;
  created_at: string;
  media_urls?: string[];
  is_mine?: boolean;
  vus?: number | boolean;
  lu?: number | boolean;
  is_read?: boolean;
  reply_preview?: string | null;
  reply_has_media?: boolean;
};

type PendingMedia = {
  uri: string;
  name: string;
  mimeType: string;
  kind: "image" | "video";
};

const CONVERSATIONS: ConvItem[] = [];
const INITIAL_MESSAGES: ChatMsg[] = [];

const TABS: { key: ConvTab; label: string }[] = [
  { key: "all", label: "Toutes" },
  { key: "unread", label: "Non lues" },
  { key: "archived", label: "Archivées" },
];


function formatChatTime(value: string): string {
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) {
    return new Date().toLocaleTimeString("fr-FR", { hour: "2-digit", minute: "2-digit" });
  }
  return date.toLocaleTimeString("fr-FR", { hour: "2-digit", minute: "2-digit" });
}

function chatDateMeta(value: string) {
  const date = new Date(value);
  const valid = !Number.isNaN(date.getTime()) ? date : new Date();
  const today = new Date();
  const yesterday = new Date(today);
  yesterday.setDate(today.getDate() - 1);
  const key = `${valid.getFullYear()}-${String(valid.getMonth() + 1).padStart(2, "0")}-${String(valid.getDate()).padStart(2, "0")}`;
  const todayKey = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, "0")}-${String(today.getDate()).padStart(2, "0")}`;
  const yesterdayKey = `${yesterday.getFullYear()}-${String(yesterday.getMonth() + 1).padStart(2, "0")}-${String(yesterday.getDate()).padStart(2, "0")}`;
  return {
    key,
    label: key === todayKey ? "Aujourd'hui" : key === yesterdayKey ? "Hier" : valid.toLocaleDateString("fr-FR", { day: "2-digit", month: "long", year: "numeric" }),
  };
}

function isVideoUrl(value: string): boolean {
  return /\.(mp4|mov|webm|m4v|avi|mkv)(\?|$)/i.test(value);
}

function toChatMessage(item: ChatMessageApiItem): ChatMsg {
  const meta = chatDateMeta(item.created_at);
  return {
    id: `msg-${item.id}`,
    from: item.is_mine ? "me" : "them",
    text: item.message || "",
    time: formatChatTime(item.created_at),
    createdAt: item.created_at,
    dateKey: meta.key,
    dateLabel: meta.label,
    mediaUrls: Array.isArray(item.media_urls) ? item.media_urls : [],
    replyPreview: item.reply_preview ?? null,
    replyHasMedia: !!item.reply_has_media,
    deliveryStatus: item.is_mine && (item.is_read === true || Number(item.lu) === 1 || Number(item.vus) === 1) ? "read" : "sent",
  };
}

function dedupeMessages(items: ChatMsg[]): ChatMsg[] {
  const unique = new Map<string, ChatMsg>();
  for (const item of items) unique.set(item.id, item);
  return Array.from(unique.values()).sort((a, b) => {
    const byDate = new Date(a.createdAt).getTime() - new Date(b.createdAt).getTime();
    return Number.isFinite(byDate) && byDate !== 0 ? byDate : a.id.localeCompare(b.id);
  });
}

function mergeThreadMessages(current: ChatMsg[], incoming: ChatMsg[]): ChatMsg[] {
  const pending = current.filter((item) => item.deliveryStatus === "sending");
  return dedupeMessages([...incoming, ...pending]);
}

function sentPreviewLabel(text: string, mediaUrls: string[]): string {
  if (text.trim()) return text.trim();
  if (mediaUrls.length === 0) return "Message";
  const allVideo = mediaUrls.every((url) => isVideoUrl(url));
  if (allVideo) return mediaUrls.length > 1 ? "Vidéos" : "Vidéo";
  return mediaUrls.length > 1 ? "Photos" : "Photo";
}

function conversationRowKey(item: { id?: string; conv_id?: number; boutique_id?: number; peer_id?: number; perspective?: "client" | "vendor"; name?: string }, _index: number): string {
  const convId = Number(item.conv_id) || 0;
  if (convId > 0) return `${item.perspective === "vendor" ? "v" : "c"}-${convId}`;
  const rawId = String(item.id || "").trim();
  if (rawId && rawId !== "v-0" && rawId !== "c-0" && rawId !== "conv-0") return rawId;
  const boutiqueId = Number(item.boutique_id) || 0;
  const peerId = Number(item.peer_id) || 0;
  const perspective = item.perspective || "client";
  return `${perspective}-${boutiqueId || "b0"}-${peerId || "p0"}`;
}

function dedupeConversations(items: ConvItem[]): ConvItem[] {
  const unique = new Map<string, ConvItem>();
  for (const item of items) {
    const key = Number(item.conv_id) > 0
      ? `${item.perspective || "client"}:conv:${Number(item.conv_id)}`
      : `${item.perspective || "client"}:boutique:${Number(item.boutique_id) || 0}:peer:${Number(item.peer_id) || 0}`;
    const current = unique.get(key);
    if (!current || Number(item.unread || 0) > Number(current.unread || 0)) unique.set(key, item);
  }
  return Array.from(unique.values());
}

const CHAT_EMOJIS = ["😀", "😂", "😍", "🥰", "😊", "😉", "🙏", "👍", "👏", "🔥", "❤️", "💯", "🎉", "😮", "😢", "🤔", "👌", "🙌", "💪", "🛍️", "📦", "🚚", "✅", "⭐"];

export default function ConversationsScreen({ onBack, onOpenConversation, initialBoutique, initialConversation }: Props) {
  const { mode } = useTheme();
  const { sessionId, user } = useAuth();
  const insets = useSafeAreaInsets();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);

  const [tab, setTab] = useState<ConvTab>("all");
  const [search, setSearch] = useState("");
  const [activeConv, setActiveConv] = useState<ConvItem | null>(null);
  const [messages, setMessages] = useState<ChatMsg[]>(INITIAL_MESSAGES);
  const [draft, setDraft] = useState("");
  const [showEmoji, setShowEmoji] = useState(false);
  // Hauteur du clavier : la zone de saisie reste collée au clavier (Android edge-to-edge ne redimensionne pas la fenêtre).
  const [keyboardHeight, setKeyboardHeight] = useState(0);
  useEffect(() => {
    const showEvt = Platform.OS === "ios" ? "keyboardWillShow" : "keyboardDidShow";
    const hideEvt = Platform.OS === "ios" ? "keyboardWillHide" : "keyboardDidHide";
    const a = Keyboard.addListener(showEvt, (e) => setKeyboardHeight(e.endCoordinates?.height ?? 0));
    const b = Keyboard.addListener(hideEvt, () => setKeyboardHeight(0));
    return () => { a.remove(); b.remove(); };
  }, []);
  const [attachments, setAttachments] = useState<PendingMedia[]>([]);
  const [sending, setSending] = useState(false);
  const [loadingThread, setLoadingThread] = useState(false);
  const [threadError, setThreadError] = useState<string | null>(null);
  const [conversations, setConversations] = useState<ConvItem[]>([]);
  const [loadingConvs, setLoadingConvs] = useState(false);
  const [modalVideoUrl, setModalVideoUrl] = useState<string | null>(null);
  const [modalImageUrls, setModalImageUrls] = useState<string[]>([]);
  const [modalImageIndex, setModalImageIndex] = useState(0);
  const [realtimeToken, setRealtimeToken] = useState<string | null>(null);
  const [chatConnected, setChatConnected] = useState(false);
  const [peerTyping, setPeerTyping] = useState(false);
  const threadLoadingRef = useRef(false);
  const threadLoadedRef = useRef(false);
  const openedDirectThreadRef = useRef(false);
  const scrollRef = useRef<ScrollView>(null);
  const socketRef = useRef<LiveSocket | null>(null);
  const typingTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null);

  const AVATAR_PALETTE = ["#C8441A", "#C8441A", "#C8441A", "#F97316", "#22C55E", "#3B82F6", "#FACC15", "#0EA5E9"];

  const refreshConversations = React.useCallback(async () => {
    if (!user) {
      setConversations([]);
      return;
    }
    setLoadingConvs(true);
    try {
      const res = await apiGetJson<{
        success?: boolean;
        items?: Array<{
          id: string;
          conv_id: number;
          boutique_id: number;
          perspective: "client" | "vendor";
          peer_id: number;
          peer_name: string;
          avatar_url: string | null;
          self_avatar_url?: string | null;
          preview: string;
          when: string;
          unread: number;
          archived: boolean;
          online?: boolean;
        }>;
      }>(endpoints.social.conversationsList.path, { sessionId, timeoutMs: 10000 });
      if (res.ok && res.data?.success && Array.isArray(res.data.items)) {
        const mapped: ConvItem[] = res.data.items.map((it, idx) => ({
          id: conversationRowKey(it, idx),
          conv_id: Number(it.conv_id) || 0,
          boutique_id: Number(it.boutique_id) || 0,
          perspective: it.perspective,
          peer_id: Number(it.peer_id) || 0,
          name: it.peer_name || (it.perspective === "vendor" ? "Client" : "Boutique"),
          avatarColor: AVATAR_PALETTE[idx % AVATAR_PALETTE.length],
          avatarUri: resolvePhotoUri(it.avatar_url, it.perspective === "vendor" ? CLIENT_FALLBACK_AVATAR : VENDOR_FALLBACK_AVATAR),
          selfAvatarUri: resolvePhotoUri(it.self_avatar_url, it.perspective === "vendor" ? VENDOR_FALLBACK_AVATAR : CLIENT_FALLBACK_AVATAR),
          preview: it.preview || "",
          when: it.when || "",
          unread: Number(it.unread) || 0,
          archived: !!it.archived,
          online: !!it.online,
        }));
        setConversations(dedupeConversations(mapped));
      }
    } finally {
      setLoadingConvs(false);
    }
  // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [user, sessionId]);

  const listCacheKey = user ? `nouru.conversations.${(user as any).id ?? (user as any).cust_id ?? "me"}` : "";
  useEffect(() => {
    if (!listCacheKey) return;
    let alive = true;
    AsyncStorage.getItem(listCacheKey).then((raw) => {
      if (!alive || !raw) return;
      try {
        const cached = JSON.parse(raw) as ConvItem[];
        if (Array.isArray(cached)) setConversations((cur) => (cur.length ? cur : cached));
      } catch { /* cache illisible */ }
    }).catch(() => undefined);
    return () => { alive = false; };
  }, [listCacheKey]);
  useEffect(() => {
    if (listCacheKey && conversations.length) void AsyncStorage.setItem(listCacheKey, JSON.stringify(conversations.slice(0, 50))).catch(() => undefined);
  }, [conversations, listCacheKey]);

  useEffect(() => {
    void refreshConversations();
    const timer = setInterval(() => {
      void refreshConversations();
    }, 6000);
    return () => clearInterval(timer);
  }, [refreshConversations]);

  // Auto-open conversation when navigated with a target boutique
  useEffect(() => {
    if (initialConversation && !activeConv) {
      openedDirectThreadRef.current = true;
      const conv: ConvItem = {
        id: initialConversation.convId ? `conv-${initialConversation.convId}` : `b-${initialConversation.boutiqueId ?? 0}`,
        conv_id: initialConversation.convId,
        boutique_id: Number(initialConversation.boutiqueId) || 0,
        perspective: initialConversation.perspective,
        peer_id: Number(initialConversation.peerId) || 0,
        name: initialConversation.name,
        avatarColor: "#C8441A",
        avatarUri: resolvePhotoUri(initialConversation.avatarUri, initialConversation.perspective === "vendor" ? CLIENT_FALLBACK_AVATAR : VENDOR_FALLBACK_AVATAR),
        selfAvatarUri: resolvePhotoUri(initialConversation.selfAvatarUri, initialConversation.perspective === "vendor" ? VENDOR_FALLBACK_AVATAR : CLIENT_FALLBACK_AVATAR),
        verified: false,
        online: false,
        preview: "Démarrer la conversation",
        when: "Maintenant",
      };
      setRealtimeToken(null);
      setActiveConv(conv);
      setMessages([]);
      return;
    }
    if (initialBoutique && !activeConv) {
      openedDirectThreadRef.current = true;
      const conv: ConvItem = {
        id: `b-${initialBoutique.id}`,
        boutique_id: Number(initialBoutique.id) || 0,
        name: initialBoutique.name,
        avatarColor: "#C8441A",
        avatarUri: resolvePhotoUri(initialBoutique.coverImage, VENDOR_FALLBACK_AVATAR),
        verified: true,
        online: false,
        preview: "Démarrer la conversation",
        when: "Maintenant",
      };
      setRealtimeToken(null);
      setActiveConv(conv);
      setMessages([]);
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [initialBoutique?.id, initialConversation?.convId, initialConversation?.boutiqueId, initialConversation?.name]);

  const resolvedMeAvatarUri = useMemo(() => {
    if (activeConv?.selfAvatarUri) {
      return activeConv.selfAvatarUri;
    }
    // Vraie photo du compte, sinon l'initiale (jamais une photo d'inconnu).
    return resolvePhotoUri(user?.photo, "");
  }, [activeConv?.selfAvatarUri, user?.photo]);
  const meLetter = (user?.name || "").trim().charAt(0).toUpperCase() || "M";

  const handleThreadBack = React.useCallback(() => {
    setAttachments([]);
    setDraft("");
    setRealtimeToken(null);
    setPeerTyping(false);
    if (openedDirectThreadRef.current) {
      openedDirectThreadRef.current = false;
      onBack();
      return;
    }
    setActiveConv(null);
  }, [onBack]);

  const loadThreadMessages = React.useCallback(
    async (convId: number, boutiqueId: number) => {
      if (convId <= 0 && boutiqueId <= 0) return;
      if (threadLoadingRef.current) return;
      threadLoadingRef.current = true;
      if (!threadLoadedRef.current) setLoadingThread(true);
      setThreadError(null);
      try {
        const receiverId = Number(activeConv?.peer_id) || 0;
        type ThreadResponse = {
          success?: boolean;
          conversation?: { conv_id?: number; boutique_id?: number };
          messages?: ChatMessageApiItem[];
          realtime_token?: string | null;
          error?: string;
        };
        const requestThread = (requestedConvId: number, requestedBoutiqueId: number) => {
          const params = new URLSearchParams();
          if (requestedConvId > 0) params.set("conv_id", String(requestedConvId));
          else if (requestedBoutiqueId > 0) params.set("boutique_id", String(requestedBoutiqueId));
          if (receiverId > 0) params.set("receiver_id", String(receiverId));
          const path = `${endpoints.social.chatMessages.path}?${params.toString()}`;
          return apiGetJson<ThreadResponse>(path, { sessionId, timeoutMs: 10000 });
        };

        let res = await requestThread(convId, boutiqueId);
        // A notification or a cached inbox item can still carry an old conversation id.
        // Re-resolve the thread from the boutique context instead of blocking the client.
        if ((!res.ok || !res.data?.success) && convId > 0 && boutiqueId > 0) {
          res = await requestThread(0, boutiqueId);
        }

        if (res.ok && res.data?.success) {
          const nextMessages: ChatMsg[] = Array.isArray(res.data.messages)
            ? res.data.messages.map(toChatMessage)
            : [];
          const cacheKey = threadKey({ conv_id: Number(res.data.conversation?.conv_id) || convId, boutique_id: Number(res.data.conversation?.boutique_id) || boutiqueId });
          setMessages((current) => {
            const merged = mergeThreadMessages(current, nextMessages);
            threadCache.set(cacheKey, merged);
            if (convId > 0 && boutiqueId > 0) threadCache.set(`b-${boutiqueId}`, merged);
            return merged;
          });
          threadLoadedRef.current = true;
          const resolvedConvId = Number(res.data.conversation?.conv_id) || 0;
          const resolvedBoutiqueId = Number(res.data.conversation?.boutique_id) || boutiqueId;
          setRealtimeToken(res.data.realtime_token || null);
          setActiveConv((current) => current ? ({
            ...current,
            conv_id: resolvedConvId || current.conv_id,
            boutique_id: resolvedBoutiqueId || current.boutique_id,
          }) : current);
          void refreshConversations();
          requestInboxRefresh();
        } else {
          setThreadError("La conversation n'a pas pu etre synchronisee. Touchez Actualiser pour reessayer.");
        }
      } catch {
        setThreadError("Connexion au service de messagerie impossible pour le moment.");
      } finally {
        threadLoadingRef.current = false;
        setLoadingThread(false);
      }
    },
    [activeConv?.peer_id, refreshConversations, sessionId]
  );

  const loadActiveConversation = React.useCallback(async () => {
    if (!activeConv || !sessionId) return;
    const convId = Number(activeConv.conv_id) || 0;
    const boutiqueId = Number(activeConv.boutique_id) || (activeConv.id.startsWith("b-") ? Number(activeConv.id.slice(2)) || 0 : 0);
    void loadThreadMessages(convId, boutiqueId);
  }, [activeConv, sessionId, loadThreadMessages]);

  useEffect(() => {
    if (!activeConv) return;
    threadLoadedRef.current = threadCache.has(threadKey(activeConv));
    const convId = Number(activeConv.conv_id) || 0;
    const boutiqueId = Number(activeConv.boutique_id) || (activeConv.id.startsWith("b-") ? Number(activeConv.id.slice(2)) || 0 : 0);
    void loadThreadMessages(convId, boutiqueId);
    const timer = setInterval(() => {
      void loadThreadMessages(convId, boutiqueId);
    }, 12000);
    return () => clearInterval(timer);
  }, [activeConv?.boutique_id, activeConv?.conv_id, activeConv?.id, loadThreadMessages]);

  useEffect(() => {
    const convId = Number(activeConv?.conv_id) || 0;
    if (!sessionId || convId <= 0 || !realtimeToken) {
      setChatConnected(false);
      setPeerTyping(false);
      return;
    }
    const socket = getLiveSocket(sessionId);
    if (!socket) return;
    socketRef.current = socket;

    const joinChat = () => {
      socket.emit("chat:join", { conv_id: convId, token: realtimeToken }, (result: unknown) => {
        const response = result && typeof result === "object" ? result as { ok?: boolean; peer_online?: boolean } : null;
        const joined = !!response?.ok;
        setChatConnected(joined);
        if (joined) setActiveConv((current) => current ? { ...current, online: !!response?.peer_online } : current);
      });
    };
    const onConnect = () => joinChat();
    const onDisconnect = () => {
      setChatConnected(false);
      setPeerTyping(false);
    };
    const onTyping = (payload: { conv_id?: number; typing?: boolean }) => {
      if (Number(payload?.conv_id) === convId) setPeerTyping(!!payload.typing);
    };
    const onPresence = (payload: { conv_id?: number; online?: boolean }) => {
      if (Number(payload?.conv_id) !== convId) return;
      setActiveConv((current) => current ? { ...current, online: !!payload.online } : current);
    };
    const onMessage = (payload: { conv_id?: number }) => {
      if (Number(payload?.conv_id) === convId) void loadThreadMessages(convId, Number(activeConv?.boutique_id) || 0);
    };

    socket.on("connect", onConnect);
    socket.on("disconnect", onDisconnect);
    socket.on("chat:typing", onTyping);
    socket.on("chat:presence", onPresence);
    socket.on("chat:message", onMessage);
    joinChat();

    return () => {
      if (typingTimerRef.current) clearTimeout(typingTimerRef.current);
      socket.emit("chat:typing", { conv_id: convId, typing: false });
      socket.emit("chat:leave", { conv_id: convId });
      socket.off("connect", onConnect);
      socket.off("disconnect", onDisconnect);
      socket.off("chat:typing", onTyping);
      socket.off("chat:presence", onPresence);
      socket.off("chat:message", onMessage);
      setChatConnected(false);
      setPeerTyping(false);
      if (socketRef.current === socket) socketRef.current = null;
    };
  }, [activeConv?.boutique_id, activeConv?.conv_id, loadThreadMessages, realtimeToken, sessionId]);

  const handleDraftChange = React.useCallback((value: string) => {
    setDraft(value);
    const convId = Number(activeConv?.conv_id) || 0;
    if (!chatConnected || convId <= 0 || !socketRef.current) return;
    socketRef.current.emit("chat:typing", { conv_id: convId, typing: value.trim().length > 0 });
    if (typingTimerRef.current) clearTimeout(typingTimerRef.current);
    typingTimerRef.current = setTimeout(() => {
      socketRef.current?.emit("chat:typing", { conv_id: convId, typing: false });
    }, 1200);
  }, [activeConv?.conv_id, chatConnected]);

  const pickMedia = async (kind: "image" | "video") => {
    const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!perm.granted) return;
    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: kind === "image" ? "images" : "videos",
      allowsMultipleSelection: kind === "image",
      quality: 0.8,
    });
    if (result.canceled || !Array.isArray(result.assets)) return;
    const items: PendingMedia[] = result.assets.map((asset, index) => ({
      uri: asset.uri,
      name: asset.fileName || `chat-${Date.now()}-${index}.${kind === "video" ? "mp4" : "jpg"}`,
      mimeType: asset.mimeType || (kind === "video" ? "video/mp4" : "image/jpeg"),
      kind,
    }));
    setAttachments((prev) => [...prev, ...items].slice(0, 6));
  };

  const visibleConvs = useMemo(() => {
    let base = conversations.length > 0 ? conversations : (CONVERSATIONS as ConvItem[]);
    if (tab === "unread") base = base.filter((c) => (c.unread ?? 0) > 0 && !c.archived);
    else if (tab === "archived") base = base.filter((c) => !!c.archived);
    else base = base.filter((c) => !c.archived);
    if (!search.trim()) return base;
    const q = search.toLowerCase();
    return base.filter((c) => c.name.toLowerCase().includes(q) || c.preview.toLowerCase().includes(q));
  }, [tab, search, conversations]);

  const totalCount = conversations.length;

  const handleArchiveToggle = async (c: ConvItem) => {
    if (!c.conv_id || !c.perspective) return false;
    const nextArchived = !c.archived;
    setConversations((prev) =>
      prev.map((x) => (x.id === c.id ? { ...x, archived: nextArchived } : x))
    );
    try {
      const res = await apiPostJson<{ success?: boolean }>(
        endpoints.social.conversationArchive.path,
        { conv_id: c.conv_id, perspective: c.perspective, archived: nextArchived ? 1 : 0 },
        { sessionId, timeoutMs: 8000 }
      );
      if (!res.ok || !res.data?.success) throw new Error("archive_failed");
      requestInboxRefresh();
      return true;
    } catch {
      // revert
      setConversations((prev) =>
        prev.map((x) => (x.id === c.id ? { ...x, archived: !nextArchived } : x))
      );
      return false;
    }
  };

  const sendMessage = async () => {
    const txt = draft.trim();
    if ((!txt && attachments.length === 0) || sending) return;
    setThreadError(null);
    const id = `me-${Date.now()}`;
    const time = new Date().toLocaleTimeString("fr-FR", { hour: "2-digit", minute: "2-digit" });
    const optimisticMedia = attachments.map((item) => item.uri);
    const optimisticDate = new Date().toISOString();
    const optimisticMeta = chatDateMeta(optimisticDate);
    setMessages((prev) => dedupeMessages([...prev, { id, from: "me", text: txt, time, createdAt: optimisticDate, dateKey: optimisticMeta.key, dateLabel: optimisticMeta.label, mediaUrls: optimisticMedia, deliveryStatus: "sending" }]));
    setDraft("");
    if (typingTimerRef.current) clearTimeout(typingTimerRef.current);
    socketRef.current?.emit("chat:typing", { conv_id: Number(activeConv?.conv_id) || 0, typing: false });
    setAttachments([]);
    setTimeout(() => scrollRef.current?.scrollToEnd({ animated: true }), 60);

    const boutiqueId = Number(activeConv?.boutique_id) || (activeConv?.id?.startsWith("b-") ? Number(activeConv.id.slice(2)) : 0);
    const convId = Number(activeConv?.conv_id) || 0;
    if (sessionId && (convId > 0 || boutiqueId > 0)) {
      setSending(true);
      try {
        const formData = new FormData();
        if (convId > 0) formData.append("conv_id", String(convId));
        if (boutiqueId > 0) formData.append("boutique_id", String(boutiqueId));
        if (activeConv?.peer_id) formData.append("receiver_id", String(activeConv.peer_id));
        if (txt) formData.append("message", txt);
        attachments.forEach((item) => {
          formData.append("media[]", {
            uri: item.uri,
            name: item.name,
            type: item.mimeType,
          } as any);
        });
        const res = await apiPostMultipart<{
          success?: boolean;
          conversation?: { conv_id?: number; boutique_id?: number };
          message_item?: ChatMessageApiItem;
          auto_reply_item?: ChatMessageApiItem | null;
        }>(endpoints.social.chatSendMessage.path, formData, { sessionId, timeoutMs: 15000 });
        if (!res.ok || !res.data?.success || !res.data.conversation) {
          throw new Error(res.ok ? "send_failed" : res.error);
        }
        if (res.data.conversation) {
          const newConvId = Number(res.data.conversation.conv_id) || convId;
          const newBoutiqueId = Number(res.data.conversation.boutique_id) || boutiqueId;
          const sentMessage = res.data.message_item ? toChatMessage(res.data.message_item) : null;
          const autoReplyMessage = res.data.auto_reply_item ? toChatMessage(res.data.auto_reply_item) : null;
          const nextPreview = autoReplyMessage?.text || sentPreviewLabel(txt, sentMessage?.mediaUrls.length ? sentMessage.mediaUrls : optimisticMedia);
          const nextListId = activeConv?.perspective === "vendor" ? `v-${newConvId}` : `c-${newConvId}`;

          if (sentMessage) {
            setMessages((prev) => {
              const withoutDuplicates = prev.filter((m) => m.id !== id && m.id !== sentMessage.id && m.id !== autoReplyMessage?.id);
              return dedupeMessages(autoReplyMessage ? [...withoutDuplicates, sentMessage, autoReplyMessage] : [...withoutDuplicates, sentMessage]);
            });
          }
          setActiveConv((prev) => prev ? ({
            ...prev,
            id: prev.id.startsWith("b-") || prev.id.startsWith("conv-") ? nextListId : prev.id,
            conv_id: newConvId,
            boutique_id: newBoutiqueId,
            preview: nextPreview,
            when: "Maintenant",
            archived: false,
          }) : prev);
          setConversations((prev) => {
            if (!activeConv) return prev;
            const updated: ConvItem = {
              ...activeConv,
              id: activeConv.id.startsWith("c-") || activeConv.id.startsWith("v-") ? activeConv.id : nextListId,
              conv_id: newConvId,
              boutique_id: newBoutiqueId,
              preview: nextPreview,
              when: "Maintenant",
              unread: 0,
              archived: false,
            };
            const withoutCurrent = prev.filter((c) => {
              const sameConv = newConvId > 0 && Number(c.conv_id) === newConvId;
              const sameTemp = c.id === activeConv.id;
              return !sameConv && !sameTemp;
            });
            return [updated, ...withoutCurrent];
          });
          setTimeout(() => { void loadThreadMessages(newConvId, newBoutiqueId); }, 250);
          void refreshConversations();
          socketRef.current?.emit("chat:message", { conv_id: newConvId });
          requestInboxRefresh();
        }
      } catch {
        setMessages((prev) => prev.filter((message) => message.id !== id));
        setDraft(txt);
        setAttachments(attachments);
        setThreadError("Message non envoye. Vos photos ou videos sont conservees, vous pouvez reessayer.");
      } finally {
        setSending(false);
      }
    }
  };

  // Chat view
  if (activeConv) {
    return (
      <View style={styles.root}>
        {/* Chat header */}
        <View style={[styles.chatHeader, { paddingTop: Math.max(insets.top, 6) }]}>
          <Pressable accessibilityRole="button" onPress={handleThreadBack} style={styles.iconBtn}>
            <Ionicons name="chevron-back" size={18} color={styles._text} />
          </Pressable>
          <View style={styles.chatHeaderAvatarWrap}>
            <View style={[styles.chatHeaderAvatar, { backgroundColor: activeConv.avatarColor || "#C8441A" }]}>
              <AvatarContent uri={activeConv.avatarUri} letter={activeConv.name.charAt(0)} textStyle={styles.avatarLetter} />
            </View>
            {activeConv.online ? <View style={styles.onlineDot} /> : null}
          </View>
          <View style={{ flex: 1 }}>
            <View style={styles.row}>
              <Text style={styles.chatHeaderName} numberOfLines={1}>{activeConv.name}</Text>
              {activeConv.verified ? <Ionicons name="checkmark-circle" size={11} color="#C8441A" /> : null}
            </View>
            <Text style={[styles.chatHeaderStatus, !peerTyping && !activeConv.online && styles.chatHeaderStatusIdle]} numberOfLines={1}>
              {peerTyping ? "En train d'écrire…" : activeConv.online ? "En ligne" : activeConv.perspective === "vendor" ? "Client" : "Boutique · réponse dans l'app"}
            </Text>
          </View>
          <Pressable
            accessibilityRole="button"
            accessibilityLabel={activeConv.archived ? "Desarchiver" : "Archiver"}
            onPress={() => {
              void handleArchiveToggle(activeConv).then((ok) => {
                if (!ok) {
                  Alert.alert("Messagerie", "L'archivage n'a pas pu etre enregistre.");
                  return;
                }
                handleThreadBack();
              });
            }}
            style={styles.iconBtn}
          >
            <Ionicons name={activeConv.archived ? "archive" : "archive-outline"} size={16} color={styles._text} />
          </Pressable>
          <Pressable accessibilityRole="button" accessibilityLabel="Actualiser" onPress={loadActiveConversation} style={styles.iconBtn}>
            <Ionicons name="refresh-outline" size={16} color={styles._text} />
          </Pressable>
        </View>

        <KeyboardAvoidingView
          behavior={Platform.OS === "ios" ? "padding" : undefined}
          style={{ flex: 1, paddingBottom: Platform.OS === "android" ? keyboardHeight : 0 }}
          keyboardVerticalOffset={0}
        >
          <ScrollView
            ref={scrollRef}
            style={{ flex: 1 }}
            contentContainerStyle={styles.chatScroll}
            showsVerticalScrollIndicator={false}
            keyboardShouldPersistTaps="handled"
            keyboardDismissMode={Platform.OS === "ios" ? "interactive" : "on-drag"}
            onContentSizeChange={() => scrollRef.current?.scrollToEnd({ animated: false })}
          >
            {threadError ? (
              <View style={styles.chatError}>
                <Ionicons name="alert-circle-outline" size={14} color="#F59E0B" />
                <Text style={styles.chatErrorText}>{threadError}</Text>
              </View>
            ) : null}
            {messages.length === 0 ? (
              <View style={styles.emptyThreadCard}>
                <Ionicons name="chatbubble-ellipses-outline" size={24} color={styles._muted} />
                <Text style={styles.emptyThreadTitle}>{loadingThread ? "Chargement des messages..." : "Aucun message affiché"}</Text>
                <Text style={styles.emptyThreadText}>Actualisez ou envoyez un message pour démarrer la conversation.</Text>
              </View>
            ) : null}
            {messages.map((m, index) => (
              <React.Fragment key={m.id}>
              {index === 0 || messages[index - 1]?.dateKey !== m.dateKey ? <View style={styles.dateSeparator}><Text style={styles.dateSeparatorText}>{m.dateLabel}</Text></View> : null}
              <ChatBubble msg={m} styles={styles} avatarColor={activeConv.avatarColor} avatarLetter={activeConv.name.charAt(0)} avatarUri={activeConv.avatarUri} meAvatarUri={resolvedMeAvatarUri} meLetter={meLetter} onOpenBoutique={() => onOpenConversation?.({
                id: activeConv.id,
                name: activeConv.name,
                rating: 4.8,
                category: "Boutique",
                city: "",
                products: 0,
              } as BoutiqueRef)} onOpenVideo={(url) => setModalVideoUrl(url)} onOpenGallery={(urls) => { setModalImageUrls(urls); setModalImageIndex(0); }} />
              </React.Fragment>
            ))}
            <View style={{ height: 8 }} />
          </ScrollView>

          {/* Composer */}
          <View style={[styles.composerBlock, { paddingBottom: keyboardHeight > 0 ? 6 : Math.max(insets.bottom, 8) }]}>
            {showEmoji ? (
              <ScrollView horizontal keyboardShouldPersistTaps="always" showsHorizontalScrollIndicator={false} contentContainerStyle={styles.emojiStrip}>
                {CHAT_EMOJIS.map((emoji) => (
                  <Pressable key={emoji} accessibilityRole="button" accessibilityLabel={emoji} onPress={() => handleDraftChange(draft + emoji)} style={styles.emojiBtn}>
                    <Text style={styles.emojiText}>{emoji}</Text>
                  </Pressable>
                ))}
              </ScrollView>
            ) : null}
            {attachments.length > 0 ? (
              <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.attachmentTray}>
                {attachments.map((item, index) => (
                  <View key={`${item.uri}-${index}`} style={styles.attachmentChip}>
                    <Image source={{ uri: item.uri }} style={styles.attachmentThumb} />
                    <Pressable accessibilityRole="button" onPress={() => setAttachments((prev) => prev.filter((_, idx) => idx !== index))} style={styles.attachmentRemove}>
                      <Ionicons name="close" size={10} color="#FFFFFF" />
                    </Pressable>
                    {item.kind === "video" ? <View style={styles.attachmentVideoBadge}><Ionicons name="play" size={10} color="#FFFFFF" /></View> : null}
                  </View>
                ))}
              </ScrollView>
            ) : null}
            <View style={styles.composer}>
              <Pressable accessibilityRole="button" onPress={() => { void pickMedia("image"); }} style={styles.composerIconBtn}><Ionicons name="image-outline" size={18} color={styles._muted} /></Pressable>
              <Pressable accessibilityRole="button" onPress={() => { void pickMedia("video"); }} style={styles.composerIconBtn}><Ionicons name="videocam-outline" size={18} color={styles._muted} /></Pressable>
              <Pressable accessibilityRole="button" accessibilityLabel="Emoji" onPress={() => setShowEmoji((v) => !v)} style={styles.composerIconBtn}><Ionicons name={showEmoji ? "happy" : "happy-outline"} size={18} color={showEmoji ? "#C8441A" : styles._muted} /></Pressable>
              <TextInput
                value={draft}
                onChangeText={handleDraftChange}
                placeholder="Écrivez un message..."
                placeholderTextColor={styles._muted}
                style={styles.composerInput}
                multiline
                textAlignVertical="center"
                onFocus={() => setTimeout(() => scrollRef.current?.scrollToEnd({ animated: true }), 180)}
                onSubmitEditing={sendMessage}
                returnKeyType="send"
                blurOnSubmit
              />
              <Pressable accessibilityRole="button" onPress={sendMessage} style={styles.composerSend}>
                <Ionicons name="send" size={17} color="#FFFFFF" />
              </Pressable>
            </View>
          </View>
        </KeyboardAvoidingView>
        <ConversationMediaViewer
          videoUrl={modalVideoUrl}
          imageUrls={modalImageUrls}
          imageIndex={modalImageIndex}
          styles={styles}
          onCloseVideo={() => setModalVideoUrl(null)}
          onCloseImages={() => setModalImageUrls([])}
          onPrevious={() => setModalImageIndex((i) => (i - 1 + modalImageUrls.length) % modalImageUrls.length)}
          onNext={() => setModalImageIndex((i) => (i + 1) % modalImageUrls.length)}
        />
      </View>
    );
  }

  // List view
  return (
    <View style={styles.root}>
      {/* En-tête */}
      <View style={styles.header}>
        <Pressable accessibilityRole="button" accessibilityLabel="Retour" onPress={onBack} style={styles.backBtn} hitSlop={8}>
          <Ionicons name="chevron-back" size={22} color={styles._text} />
        </Pressable>
        <Text style={styles.headerTitle}>Messages</Text>
        {conversations.reduce((sum, item) => sum + Number(item.unread || 0), 0) > 0 ? (
          <View style={styles.titleBadge}><Text style={styles.titleBadgeText}>{conversations.reduce((sum, item) => sum + Number(item.unread || 0), 0)}</Text></View>
        ) : null}
      </View>

      <View style={styles.searchWrap}>
        <View style={styles.searchBox}>
          <Ionicons name="search" size={16} color={styles._muted} />
          <TextInput
            value={search}
            onChangeText={setSearch}
            placeholder="Rechercher une boutique ou un client"
            placeholderTextColor={styles._muted}
            style={styles.searchInput}
          />
          {search ? (
            <Pressable onPress={() => setSearch("")} hitSlop={8}><Ionicons name="close-circle" size={18} color={styles._muted} /></Pressable>
          ) : null}
        </View>
      </View>

      {/* Onglets */}
      <View style={styles.tabsRow}>
        {TABS.map((tt) => {
          const a = tab === tt.key;
          return (
            <Pressable key={tt.key} accessibilityRole="tab" accessibilityState={{ selected: a }} onPress={() => setTab(tt.key)} style={[styles.tabBtn, a && styles.tabBtnActive]}>
              <Text style={[styles.tabText, a && styles.tabTextActive]}>{tt.label}</Text>
            </Pressable>
          );
        })}
      </View>

      <ScrollView style={{ flex: 1 }} contentContainerStyle={styles.scroll} showsVerticalScrollIndicator={false}>        {/* Conversations list */}
        <View style={styles.listCard}>
          {visibleConvs.map((c, i) => (
            <Pressable
              key={conversationRowKey(c, i)}
              accessibilityRole="button"
              onPress={() => {
                openedDirectThreadRef.current = false;
                setRealtimeToken(null);
                setPeerTyping(false);
                setThreadError(null);
                setMessages(threadCache.get(threadKey(c)) ?? []);
                setActiveConv(c);
                setTimeout(() => refreshConversations(), 300);
              }}
              onLongPress={() => handleArchiveToggle(c)}
              style={[styles.convRow, i < visibleConvs.length - 1 && styles.divider]}
            >
              <View style={styles.convAvatarWrap}>
                <View style={[styles.convAvatar, { backgroundColor: c.avatarColor || "#C8441A" }]}>
                  <AvatarContent uri={c.avatarUri} letter={c.name.charAt(0)} textStyle={styles.avatarLetter} />
                </View>
                {c.online ? <View style={styles.onlineDot} /> : null}
              </View>
              <View style={styles.convBody}>
                <View style={styles.row}>
                  <Text style={styles.convName} numberOfLines={1}>{c.name}</Text>
                  {c.verified ? <Ionicons name="checkmark-circle" size={11} color="#C8441A" /> : null}
                </View>
                <Text numberOfLines={1} style={styles.convPreview}>{previewText(c.preview)}</Text>
              </View>
              <View style={styles.convMeta}>
                <Text style={styles.convWhen}>{c.when}</Text>
                {c.unread ? (
                  <View style={styles.unreadBadge}><Text style={styles.unreadBadgeText}>{c.unread}</Text></View>
                ) : null}
              </View>
            </Pressable>
          ))}
          {visibleConvs.length === 0 && loadingConvs ? <SkeletonList rows={7} avatar={48} round style={{ paddingHorizontal: 14 }} /> : null}
          {visibleConvs.length === 0 && !loadingConvs ? (
            <View style={styles.empty}>
              <View style={styles.emptyIconWrap}>
                <Ionicons name="chatbubbles-outline" size={22} color="#C8441A" />
              </View>
              <Text style={styles.emptyTitle}>Aucune conversation</Text>
              <Text style={styles.emptyText}>Les nouveaux échanges apparaîtront ici.</Text>
            </View>
          ) : null}
        </View>

        <Text style={styles.footerStat}>
          {visibleConvs.length} conversation{visibleConvs.length > 1 ? "s" : ""}
          {conversations.reduce((sum, item) => sum + Number(item.unread || 0), 0) > 0
            ? ` · ${conversations.reduce((sum, item) => sum + Number(item.unread || 0), 0)} non lue${conversations.reduce((sum, item) => sum + Number(item.unread || 0), 0) > 1 ? "s" : ""}`
            : ""}
        </Text>

        <View style={{ height: 80 }} />
      </ScrollView>

      <ConversationMediaViewer
        videoUrl={modalVideoUrl}
        imageUrls={modalImageUrls}
        imageIndex={modalImageIndex}
        styles={styles}
        onCloseVideo={() => setModalVideoUrl(null)}
        onCloseImages={() => setModalImageUrls([])}
        onPrevious={() => setModalImageIndex((i) => (i - 1 + modalImageUrls.length) % modalImageUrls.length)}
        onNext={() => setModalImageIndex((i) => (i + 1) % modalImageUrls.length)}
      />
    </View>
  );
}

function ConversationMediaViewer({
  videoUrl,
  imageUrls,
  imageIndex,
  styles,
  onCloseVideo,
  onCloseImages,
  onPrevious,
  onNext,
}: {
  videoUrl: string | null;
  imageUrls: string[];
  imageIndex: number;
  styles: ReturnType<typeof makeStyles>;
  onCloseVideo: () => void;
  onCloseImages: () => void;
  onPrevious: () => void;
  onNext: () => void;
}) {
  return (
    <>
      <Modal visible={!!videoUrl} transparent animationType="fade" onRequestClose={onCloseVideo}>
        <View style={styles.modalBackdrop}>
          <View style={styles.videoModalContainer}>
            <Pressable accessibilityRole="button" accessibilityLabel="Fermer la video" onPress={onCloseVideo} style={styles.modalClose}>
              <Ionicons name="close" size={24} color="#FFFFFF" />
            </Pressable>
            {videoUrl ? (
              <Video source={{ uri: videoUrl }} style={styles.fullscreenVideo} resizeMode={ResizeMode.CONTAIN} useNativeControls shouldPlay />
            ) : null}
          </View>
        </View>
      </Modal>
      <Modal visible={imageUrls.length > 0} transparent animationType="fade" onRequestClose={onCloseImages}>
        <View style={styles.modalBackdrop}>
          <View style={styles.galleryModalContainer}>
            <Pressable accessibilityRole="button" accessibilityLabel="Fermer les photos" onPress={onCloseImages} style={styles.modalClose}>
              <Ionicons name="close" size={24} color="#FFFFFF" />
            </Pressable>
            {imageUrls.length > 0 ? (
              <>
                <Image source={{ uri: imageUrls[Math.min(imageIndex, imageUrls.length - 1)] }} style={styles.fullscreenImage} resizeMode="contain" />
                {imageUrls.length > 1 ? (
                  <View style={styles.galleryControls}>
                    <Pressable accessibilityRole="button" accessibilityLabel="Photo precedente" onPress={onPrevious} style={styles.gallerybtn}>
                      <Ionicons name="chevron-back" size={20} color="#FFFFFF" />
                    </Pressable>
                    <Text style={styles.galleryCounter}>{imageIndex + 1} / {imageUrls.length}</Text>
                    <Pressable accessibilityRole="button" accessibilityLabel="Photo suivante" onPress={onNext} style={styles.gallerybtn}>
                      <Ionicons name="chevron-forward" size={20} color="#FFFFFF" />
                    </Pressable>
                  </View>
                ) : null}
              </>
            ) : null}
          </View>
        </View>
      </Modal>
    </>
  );
}

function AvatarContent({ uri, letter, textStyle }: { uri?: string; letter: string; textStyle: any }) {
  const [failed, setFailed] = useState(false);
  useEffect(() => setFailed(false), [uri]);
  if (uri && !failed) {
    return <Image source={{ uri }} style={StyleSheet.absoluteFillObject} onError={() => setFailed(true)} />;
  }
  return <Text style={textStyle}>{letter || "N"}</Text>;
}


/** Cartes produit / réduction dans les messages : voir utils/chatCards. */
const previewText = chatPreviewText;

function ChatCardView({ card, mine, styles }: { card: ChatCard; mine: boolean; styles: any }) {
  if (card.kind === "product") {
    return (
      <View style={[styles.chatCard, mine && styles.chatCardMine]}>
        {card.i ? <Image source={{ uri: resolvePublicMediaUrl(card.i) }} style={styles.chatCardImg} /> : <View style={[styles.chatCardImg, { alignItems: "center", justifyContent: "center" }]}><Ionicons name="cube-outline" size={18} color={styles._muted} /></View>}
        <View style={{ flex: 1, gap: 2 }}>
          <Text style={styles.chatCardKicker}>Négociation du prix</Text>
          <Text style={styles.chatCardTitle} numberOfLines={2}>{card.n || "Produit"}</Text>
          <Text style={styles.chatCardPrice}>{[card.p, card.q && card.q > 1 ? `× ${card.q}` : "", card.v || ""].filter(Boolean).join(" · ")}</Text>
        </View>
      </View>
    );
  }
  return (
    <View style={[styles.chatCard, styles.chatCardOffer]}>
      <View style={styles.chatCardIcon}><Ionicons name="pricetag" size={16} color="#FFFFFF" /></View>
      <View style={{ flex: 1, gap: 2 }}>
        <Text style={styles.chatCardKicker}>{`Réduction accordée ${card.l || ""}`}</Text>
        <Text style={styles.chatCardTitle} numberOfLines={2}>{card.n || "Produit"}</Text>
        <View style={{ flexDirection: "row", alignItems: "baseline", gap: 6 }}>
          <Text style={[styles.chatCardPrice, { color: "#C8441A", fontWeight: "900" }]}>{card.new || ""}</Text>
          {card.old ? <Text style={styles.chatCardOld}>{card.old}</Text> : null}
        </View>
        <Text style={styles.chatCardHint}>{`Déjà appliquée dans le panier${card.h ? ` · valable ${card.h >= 48 ? Math.round(card.h / 24) + " jours" : card.h + " h"}` : ""}`}</Text>
      </View>
    </View>
  );
}

function MessageBody({ text, mine, styles, textStyle }: { text: string; mine: boolean; styles: any; textStyle: any }) {
  const { card, body } = parseChatCard(text);
  return (
    <>
      {card ? <ChatCardView card={card} mine={mine} styles={styles} /> : null}
      {body.trim() ? <LinkedMessageText text={body} style={textStyle} /> : null}
    </>
  );
}

function LinkedMessageText({ text, style }: { text: string; style: any }) {
  const parts = text.split(/((?:https?:\/\/|nouru:\/\/)[^\s]+)/gi);
  return (
    <Text style={style}>
      {parts.map((part, index) => {
        const isLink = /^(?:https?:\/\/|nouru:\/\/)/i.test(part);
        if (!isLink) return <React.Fragment key={`text-${index}`}>{part}</React.Fragment>;
        return (
          <Text
            key={`link-${index}-${part}`}
            style={[style, { color: "#60A5FA", textDecorationLine: "underline" }]}
            onPress={() => { void Linking.openURL(part).catch(() => undefined); }}
          >
            {part}
          </Text>
        );
      })}
    </Text>
  );
}

function ChatBubble({
  msg,
  styles,
  avatarColor,
  avatarLetter,
  avatarUri,
  meAvatarUri,
  meLetter,
  onOpenBoutique,
  onOpenVideo,
  onOpenGallery,
}: {
  msg: ChatMsg;
  styles: ReturnType<typeof makeStyles>;
  avatarColor?: string;
  avatarLetter: string;
  avatarUri?: string;
  meAvatarUri?: string;
  meLetter?: string;
  onOpenBoutique?: () => void;
  onOpenVideo?: (url: string) => void;
  onOpenGallery?: (urls: string[]) => void;
}) {
  const fromMe = msg.from === "me";

  const hasMedia = msg.mediaUrls.length > 0;
  const allVideo = hasMedia && msg.mediaUrls.every((url) => isVideoUrl(url));
  const bubbleStyle = fromMe ? styles.bubbleMe : styles.bubbleThem;
  const bubbleTextStyle = fromMe ? styles.bubbleTextMe : styles.bubbleText;
  const bubbleTimeStyle = fromMe ? styles.bubbleTimeMe : styles.bubbleTime;

  if (fromMe) {
    return (
      <View style={styles.bubbleRowMe}>
        <View style={[styles.bubbleMe, { maxWidth: "78%" }]}>
          {msg.replyPreview ? (
            <View style={styles.replyPreviewCard}>
              <Text numberOfLines={1} style={styles.replyPreviewText}>{msg.replyHasMedia ? `Média · ${msg.replyPreview}` : msg.replyPreview}</Text>
            </View>
          ) : null}
          {hasMedia ? (
            allVideo ? (
              <Pressable onPress={() => onOpenVideo?.(msg.mediaUrls[0])}>
                <View style={styles.videoCard}>
                  <Ionicons name="videocam-outline" size={28} color="#FDBA9B" />
                  <View style={styles.videoOverlay}><View style={styles.playBtn}><Ionicons name="play" size={16} color="#FFFFFF" /></View></View>
                </View>
              </Pressable>
            ) : (
              <Pressable onPress={() => onOpenGallery?.(msg.mediaUrls)}>
                <View style={styles.imageGrid}>
                  {msg.mediaUrls.map((src, i) => (
                    <View key={`${src}-${i}`} style={styles.imageCell}>
                      <Image source={{ uri: src }} style={StyleSheet.absoluteFillObject} />
                    </View>
                  ))}
                </View>
              </Pressable>
            )
          ) : null}
          {msg.text ? (
          <MessageBody text={msg.text} mine styles={styles} textStyle={styles.bubbleTextMe} />
          ) : null}
          <View style={[styles.row, { alignSelf: "flex-end", gap: 3, marginTop: 2 }]}>
            <Text style={styles.bubbleTimeMe}>{msg.time}</Text>
            <Ionicons
              name={msg.deliveryStatus === "sending" ? "time-outline" : msg.deliveryStatus === "read" ? "checkmark-done" : "checkmark"}
              size={11}
              color={msg.deliveryStatus === "read" ? "#22C55E" : styles._muted}
            />
          </View>
        </View>
        <View style={styles.meAvatar}>
          <AvatarContent uri={meAvatarUri || undefined} letter={meLetter || "M"} textStyle={styles.themAvatarLetter} />
        </View>
      </View>
    );
  }

  return (
    <View style={styles.bubbleRowThem}>
      <ThemAvatar styles={styles} color={avatarColor} letter={avatarLetter} uri={avatarUri} />
      <View style={[styles.bubbleThem, { maxWidth: "78%" }]}>
        {msg.replyPreview ? (
          <View style={styles.replyPreviewCard}>
            <Text numberOfLines={1} style={styles.replyPreviewText}>{msg.replyHasMedia ? `Média · ${msg.replyPreview}` : msg.replyPreview}</Text>
          </View>
        ) : null}
        {hasMedia ? (
          allVideo ? (
            <Pressable onPress={() => onOpenVideo?.(msg.mediaUrls[0])}>
              <View style={styles.videoCard}>
                <Ionicons name="videocam-outline" size={28} color="#FDBA9B" />
                <View style={styles.videoOverlay}><View style={styles.playBtn}><Ionicons name="play" size={16} color="#FFFFFF" /></View></View>
              </View>
            </Pressable>
          ) : (
            <Pressable onPress={() => onOpenGallery?.(msg.mediaUrls)}>
              <View style={styles.imageGrid}>
                {msg.mediaUrls.map((src, i) => (
                  <View key={`${src}-${i}`} style={styles.imageCell}>
                    <Image source={{ uri: src }} style={StyleSheet.absoluteFillObject} />
                  </View>
                ))}
              </View>
            </Pressable>
          )
        ) : null}
        {msg.text ? <MessageBody text={msg.text} mine={false} styles={styles} textStyle={styles.bubbleText} /> : null}
        <Text style={[styles.bubbleTime, { alignSelf: "flex-end", marginTop: 2 }]}>{msg.time}</Text>
      </View>
    </View>
  );
}

function ThemAvatar({ styles, color, letter, uri }: { styles: ReturnType<typeof makeStyles>; color?: string; letter: string; uri?: string }) {
  return (
    <View style={[styles.themAvatar, { backgroundColor: color || "#C8441A" }]}>
      <AvatarContent uri={uri} letter={letter} textStyle={styles.themAvatarLetter} />
    </View>
  );
}

function FeatureCard({
  icon,
  title,
  text,
  styles,
}: {
  icon: keyof typeof Ionicons.glyphMap;
  title: string;
  text: string;
  styles: ReturnType<typeof makeStyles>;
}) {
  return (
    <View style={styles.featureCard}>
      <Ionicons name={icon} size={14} color="#C8441A" />
      <Text style={styles.featureTitle}>{title}</Text>
      <Text style={styles.featureText} numberOfLines={3}>{text}</Text>
    </View>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0F0F0F" : "#FFFFFF";
  const cardBg = isDark ? "#181818" : "#FFFFFF";
  const cardBorder = isDark ? "rgba(255,255,255,0.06)" : "#E5E3DE";
  const text = isDark ? "#FFFFFF" : "#141414";
  const muted = isDark ? "rgba(255,255,255,0.55)" : "#6B6B6B";
  const subtleBg = isDark ? "rgba(255,255,255,0.04)" : "#F1F0ED";
  const bubbleThemBg = isDark ? "rgba(255,255,255,0.08)" : "#F1F0ED";
  const bubbleMeBg = isDark ? "#F5F5F4" : "#141414";

  return StyleSheet.create({
    _muted: muted as any,
    _text: text as any,
    root: { flex: 1, backgroundColor: bg },
    row: { flexDirection: "row", alignItems: "center", gap: 4 },
    chatError: { marginBottom: 4, padding: 10, borderRadius: 10, flexDirection: "row", alignItems: "center", gap: 7, backgroundColor: isDark ? "rgba(245,158,11,0.12)" : "rgba(245,158,11,0.10)", borderWidth: 1, borderColor: "rgba(245,158,11,0.30)" },
    chatErrorText: { flex: 1, color: text, fontSize: 12.5, fontWeight: "600", lineHeight: 18 },

    // Top bar (list)
    topBar: {
      gap: 8,
      paddingHorizontal: 12,
      paddingTop: 8,
      paddingBottom: 10,
      backgroundColor: isDark ? "#0F0F0F" : "#FFFFFF",
      borderBottomWidth: 1,
      borderBottomColor: cardBorder,
    },
    topRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    header: { flexDirection: "row", alignItems: "center", gap: 6, paddingHorizontal: 10, height: 54 },
    backBtn: { width: 40, height: 40, alignItems: "center", justifyContent: "center" },
    headerTitle: { color: text, fontSize: 19, fontWeight: "900", letterSpacing: -0.3 },
    searchWrap: { paddingHorizontal: 16, paddingBottom: 6 },
    iconBtn: { width: 30, height: 30, borderRadius: 15, alignItems: "center", justifyContent: "center", backgroundColor: subtleBg },
    iconBtnSmall: { width: 26, height: 26, borderRadius: 13, alignItems: "center", justifyContent: "center" },
    searchBox: {
      flex: 1,
      flexDirection: "row",
      alignItems: "center",
      gap: 6,
      paddingHorizontal: 14,
      height: 44,
      borderRadius: 14,
      backgroundColor: subtleBg,
    },
    searchInput: { flex: 1, color: text, fontSize: 14, paddingVertical: 0 },
    searchSubmit: { width: 22, height: 22, borderRadius: 11, backgroundColor: "#C8441A", alignItems: "center", justifyContent: "center" },

    scroll: { paddingHorizontal: 12, paddingTop: 4, gap: 10 },
    titleRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    pageTitle: { color: text, fontSize: 18, fontWeight: "900" },
    titleBadge: { minWidth: 22, height: 22, paddingHorizontal: 7, borderRadius: 11, backgroundColor: "#C8441A", alignItems: "center", justifyContent: "center" },
    titleBadgeText: { color: "#FFFFFF", fontSize: 11.5, fontWeight: "900" },
    composeBtn: { width: 30, height: 30, borderRadius: 10, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(200,68,26,0.18)", borderWidth: 1, borderColor: "rgba(200,68,26,0.40)" },

    tabsRow: { flexDirection: "row", gap: 22, paddingHorizontal: 16, borderBottomWidth: 1, borderBottomColor: cardBorder },
    tabBtn: { paddingVertical: 11, borderBottomWidth: 2, borderBottomColor: "transparent", marginBottom: -1 },
    tabBtnActive: { borderBottomColor: text },
    tabText: { color: muted, fontSize: 14, fontWeight: "700" },
    tabTextActive: { color: text, fontWeight: "900" },

    listCard: {},
    divider: { borderBottomWidth: 1, borderBottomColor: cardBorder },
    convRow: { flexDirection: "row", alignItems: "center", gap: 12, paddingHorizontal: 4, paddingVertical: 13 },
    convAvatarWrap: { width: 50, height: 50, position: "relative" },
    convAvatar: { width: 50, height: 50, borderRadius: 25, alignItems: "center", justifyContent: "center", overflow: "hidden" },
    onlineDot: { position: "absolute", right: 0, bottom: 0, width: 9, height: 9, borderRadius: 5, backgroundColor: "#22C55E", borderWidth: 2, borderColor: cardBg },
    avatarLetter: { color: "#FFFFFF", fontWeight: "900", fontSize: 18 },
    convBody: { flex: 1, gap: 2 },
    convName: { color: text, fontSize: 15, fontWeight: "800", flexShrink: 1 },
    convPreview: { color: muted, fontSize: 13 },
    convMeta: { alignItems: "flex-end", gap: 4 },
    convWhen: { color: muted, fontSize: 11.5 },
    unreadBadge: { minWidth: 22, height: 22, paddingHorizontal: 6, borderRadius: 11, backgroundColor: "#C8441A", alignItems: "center", justifyContent: "center" },
    unreadBadgeText: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
    empty: { alignItems: "center", justifyContent: "center", padding: 24, gap: 8 },
    emptyIconWrap: { width: 52, height: 52, borderRadius: 26, alignItems: "center", justifyContent: "center", backgroundColor: isDark ? "rgba(200,68,26,0.16)" : "#F7E9E3" },
    emptyTitle: { color: text, fontSize: 16, fontWeight: "900" },
    emptyText: { color: muted, fontSize: 13, textAlign: "center", lineHeight: 19 },
    footerStat: { color: muted, fontSize: 12, textAlign: "center", marginTop: 8 },
    seeAll: { color: "#C8441A", fontSize: 11, fontWeight: "900", alignSelf: "flex-end" },

    // Chat header
    chatHeader: {
      flexDirection: "row",
      alignItems: "center",
      gap: 6,
      paddingHorizontal: 8,
      paddingBottom: 7,
      backgroundColor: isDark ? "#0F0F0F" : "#FFFFFF",
      borderBottomWidth: 1,
      borderBottomColor: cardBorder,
    },
    chatHeaderAvatarWrap: { width: 48, height: 48, position: "relative" },
    chatHeaderAvatar: { width: 48, height: 48, borderRadius: 24, alignItems: "center", justifyContent: "center", overflow: "hidden" },
    chatHeaderName: { color: text, fontSize: 16, fontWeight: "900", lineHeight: 20 },
    chatHeaderStatus: { color: "#15803D", fontSize: 12, fontWeight: "700", lineHeight: 16 },
    chatHeaderStatusIdle: { color: muted, fontWeight: "600" },

    // Chat scroll
    chatScroll: { padding: 14, gap: 10 },
    emptyThreadCard: { alignItems: "center", gap: 8, padding: 14, borderRadius: 14, backgroundColor: cardBg, borderWidth: 1, borderColor: cardBorder },
    emptyThreadTitle: { color: text, fontSize: 15, fontWeight: "900" },
    emptyThreadText: { color: muted, fontSize: 13, textAlign: "center", lineHeight: 19 },

    // Bubbles
    dateSeparator: { width: "100%", alignItems: "center", marginVertical: 5 },
    dateSeparatorText: { color: muted, fontSize: 11.5, fontWeight: "700", paddingHorizontal: 10, paddingVertical: 4, borderRadius: 999, backgroundColor: subtleBg, overflow: "hidden" },
    bubbleRowThem: { width: "100%", flexDirection: "row", alignItems: "flex-end", justifyContent: "flex-start", gap: 6 },
    bubbleRowMe: { width: "100%", flexDirection: "row", alignItems: "flex-end", gap: 6, justifyContent: "flex-end" },
    themAvatar: { width: 30, height: 30, borderRadius: 15, alignItems: "center", justifyContent: "center", overflow: "hidden" },
    themAvatarLetter: { color: "#FFFFFF", fontSize: 10, fontWeight: "900" },
    chatCard: { flexDirection: "row", gap: 9, padding: 8, borderRadius: 12, backgroundColor: isDark ? "rgba(255,255,255,0.06)" : "#FFFFFF", borderWidth: 1, borderColor: cardBorder, marginBottom: 4, minWidth: 210 },
    chatCardMine: { backgroundColor: isDark ? "rgba(255,255,255,0.08)" : "#FFFFFF" },
    chatCardOffer: { borderColor: "rgba(200,68,26,0.45)", backgroundColor: isDark ? "rgba(200,68,26,0.12)" : "#FFF4EF" },
    chatCardImg: { width: 52, height: 52, borderRadius: 9, backgroundColor: subtleBg },
    chatCardIcon: { width: 32, height: 32, borderRadius: 16, backgroundColor: "#C8441A", alignItems: "center", justifyContent: "center" },
    chatCardKicker: { color: "#C8441A", fontSize: 10.5, fontWeight: "900", textTransform: "uppercase", letterSpacing: 0.3 },
    chatCardTitle: { color: isDark ? "#F5F5F4" : "#141414", fontSize: 12.5, fontWeight: "800" },
    chatCardPrice: { color: isDark ? "#F5F5F4" : "#141414", fontSize: 12, fontWeight: "700" },
    chatCardOld: { color: isDark ? "rgba(255,255,255,0.55)" : "#6B6B6B", fontSize: 11, textDecorationLine: "line-through" },
    chatCardHint: { color: isDark ? "rgba(255,255,255,0.55)" : "#6B6B6B", fontSize: 10.5 },
    meAvatar: { width: 26, height: 26, borderRadius: 13, overflow: "hidden", backgroundColor: subtleBg, alignItems: "center", justifyContent: "center" },
    bubbleThem: {
      backgroundColor: bubbleThemBg,
      borderRadius: 14,
      borderTopLeftRadius: 4,
      paddingHorizontal: 13,
      paddingVertical: 9,
    },
    bubbleMe: {
      backgroundColor: bubbleMeBg,
      borderRadius: 14,
      borderTopRightRadius: 4,
      paddingHorizontal: 13,
      paddingVertical: 9,
    },
    bubbleText: { color: text, fontSize: 14.5, lineHeight: 20 },
    bubbleTextMe: { color: isDark ? "#141414" : "#FFFFFF", fontSize: 14.5, lineHeight: 20 },
    bubbleTime: { color: muted, fontSize: 10.5 },
    bubbleTimeMe: { color: isDark ? "rgba(20,20,20,0.6)" : "rgba(255,255,255,0.7)", fontSize: 10.5 },

    // Product card in bubble
    productThumb: { width: 56, height: 56, borderRadius: 10, overflow: "hidden", backgroundColor: subtleBg },
    productTitle: { color: text, fontSize: 13.5, fontWeight: "800" },
    productPrice: { color: text, fontSize: 14.5, fontWeight: "900", marginTop: 2 },
    productBtn: { marginTop: 6, alignSelf: "flex-start", backgroundColor: "#C8441A", paddingHorizontal: 10, paddingVertical: 5, borderRadius: 999 },
    productBtnText: { color: "#FFFFFF", fontSize: 12.5, fontWeight: "900" },

    // Video bubble
    videoCard: { width: 200, height: 130, borderRadius: 10, overflow: "hidden", backgroundColor: "#171126", alignItems: "center", justifyContent: "center" },
    videoOverlay: { ...StyleSheet.absoluteFillObject, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(0,0,0,0.18)" },
    playBtn: { width: 36, height: 36, borderRadius: 18, backgroundColor: "rgba(200,68,26,0.85)", alignItems: "center", justifyContent: "center" },
    videoDuration: { position: "absolute", bottom: 6, right: 6, paddingHorizontal: 6, paddingVertical: 2, borderRadius: 4, backgroundColor: "rgba(0,0,0,0.55)" },
    videoDurationText: { color: "#FFFFFF", fontSize: 9, fontWeight: "800" },

    // Image grid bubble
    imageGrid: { flexDirection: "row", flexWrap: "wrap", gap: 4, marginTop: 6 },
    imageCell: { width: 44, height: 56, borderRadius: 6, overflow: "hidden", backgroundColor: subtleBg },

    // Composer
    composerBlock: { gap: 8, paddingTop: 4, backgroundColor: isDark ? "#0F0F0F" : "#FFFFFF", borderTopWidth: 1, borderTopColor: cardBorder },
    composer: {
      flexDirection: "row",
      alignItems: "flex-end",
      gap: 6,
      paddingHorizontal: 10,
      paddingVertical: 7,
      backgroundColor: isDark ? "#0F0F0F" : "#FFFFFF",
      borderTopWidth: 1,
      borderTopColor: cardBorder,
    },
    emojiStrip: { paddingHorizontal: 10, gap: 2 },
    emojiBtn: { width: 38, height: 38, alignItems: "center", justifyContent: "center" },
    emojiText: { fontSize: 22 },
    composerIconBtn: { width: 34, height: 34, borderRadius: 17, alignItems: "center", justifyContent: "center", backgroundColor: subtleBg },
    attachmentTray: { paddingHorizontal: 8, paddingVertical: 6, gap: 6 },
    attachmentChip: { position: "relative", width: 50, height: 50, borderRadius: 8, overflow: "hidden", backgroundColor: subtleBg },
    attachmentThumb: { width: "100%", height: "100%", backgroundColor: subtleBg },
    attachmentRemove: { position: "absolute", top: 2, right: 2, width: 18, height: 18, borderRadius: 9, backgroundColor: "rgba(0,0,0,0.6)", alignItems: "center", justifyContent: "center", zIndex: 5 },
    attachmentVideoBadge: { position: "absolute", bottom: 2, left: 2, width: 20, height: 20, borderRadius: 10, backgroundColor: "rgba(200,68,26,0.8)", alignItems: "center", justifyContent: "center" },
    composerInput: {
      flex: 1,
      minHeight: 42,
      maxHeight: 120,
      paddingHorizontal: 13,
      paddingVertical: 10,
      borderRadius: 21,
      backgroundColor: subtleBg,
      borderWidth: 1,
      borderColor: cardBorder,
      color: text,
      fontSize: 13,
      fontWeight: "600",
    },
    composerSend: { width: 44, height: 44, borderRadius: 22, backgroundColor: text, alignItems: "center", justifyContent: "center" },

    // Footer features
    featuresRow: { gap: 8, paddingHorizontal: 10, paddingVertical: 8 },
    featureCard: {
      width: 140,
      backgroundColor: cardBg,
      borderRadius: 10,
      borderWidth: 1,
      borderColor: cardBorder,
      paddingHorizontal: 10,
      paddingVertical: 8,
      gap: 3,
    },
    featureTitle: { color: text, fontSize: 10.5, fontWeight: "900" },
    featureText: { color: muted, fontSize: 9, fontWeight: "600", lineHeight: 11 },

    // Storage
    storageRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 8,
      paddingHorizontal: 10,
      paddingVertical: 8,
      backgroundColor: isDark ? "#0F0F0F" : "#FFFFFF",
      borderTopWidth: 1,
      borderTopColor: cardBorder,
    },
    storageLabel: { color: text, fontSize: 10, fontWeight: "900" },
    storageHint: { color: muted, fontSize: 8.5, fontWeight: "600" },
    storageBarWrap: { width: 70, alignItems: "flex-end", gap: 2 },
    storageBarBg: { width: "100%", height: 4, borderRadius: 2, backgroundColor: subtleBg, overflow: "hidden" },
    storageBarFill: { width: "16%", height: "100%", backgroundColor: "#C8441A" },
    storagePct: { color: muted, fontSize: 9, fontWeight: "800" },
    storageBtn: { paddingHorizontal: 10, paddingVertical: 6, borderRadius: 8, backgroundColor: subtleBg, borderWidth: 1, borderColor: cardBorder },
    storageBtnText: { color: text, fontSize: 9.5, fontWeight: "900" },

    // Modal styles
    modalBackdrop: { flex: 1, backgroundColor: "rgba(0,0,0,0.85)", alignItems: "center", justifyContent: "center" },
    videoModalContainer: { width: "90%", maxHeight: "80%", borderRadius: 12, backgroundColor: "#000000", overflow: "hidden" },
    galleryModalContainer: { width: "95%", maxHeight: "85%", borderRadius: 12, backgroundColor: "#000000", overflow: "hidden" },
    fullscreenVideo: { width: "100%", height: "100%", minHeight: 300 },
    fullscreenImage: { width: "100%", height: "100%", minHeight: 300 },
    galleryControls: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", paddingHorizontal: 16, paddingVertical: 12, backgroundColor: "rgba(0,0,0,0.7)" },
    gallerybtn: { width: 40, height: 40, borderRadius: 20, backgroundColor: "rgba(255,255,255,0.2)", alignItems: "center", justifyContent: "center" },
    galleryCounter: { color: "#FFFFFF", fontSize: 12, fontWeight: "600" },
    modalClose: { position: "absolute", top: 12, right: 12, width: 40, height: 40, borderRadius: 20, backgroundColor: "rgba(0,0,0,0.5)", alignItems: "center", justifyContent: "center", zIndex: 10 },
  } as any) as any;
}
