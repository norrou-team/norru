import { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { sendLiveComment, type LiveCommerceComment } from "../../../api/liveCommerce";
import { getLiveSocket, type LiveSocket } from "../../../realtime/socketClient";
import { LIVE_SOCKET_EVENTS, type LiveSocketChatMessage } from "../../../realtime/liveEvents";

export type LiveChatDraftMessage = {
  id: string;
  user: string;
  message: string;
  created_at?: string;
};

type UseLiveChatParams = {
  liveId?: number;
  sessionId?: string | null;
  initialMessages?: LiveCommerceComment[];
};

function normalizeMessage(message: LiveCommerceComment): LiveChatDraftMessage {
  return {
    id: message.id,
    user: message.user || "Client",
    message: message.message,
    created_at: message.created_at,
  };
}

export function useLiveChat({ liveId, sessionId, initialMessages = [] }: UseLiveChatParams) {
  const [messages, setMessages] = useState<LiveChatDraftMessage[]>(() => initialMessages.map(normalizeMessage));
  const [isSending, setIsSending] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const socketRef = useRef<LiveSocket | null>(null);

  const unreadCount = useMemo(() => messages.length, [messages.length]);

  useEffect(() => {
    setMessages(initialMessages.map(normalizeMessage));
  }, [initialMessages]);

  useEffect(() => {
    if (!liveId) return;
    const socket = getLiveSocket(sessionId);
    if (!socket) return;
    socketRef.current = socket;

    const onMessage = (payload: LiveSocketChatMessage) => {
      if (Number(payload.live_id) !== Number(liveId)) return;
      setMessages((prev) => {
        if (prev.some((msg) => msg.id === payload.id)) return prev;
        return [
          ...prev,
          {
            id: payload.id || `socket-${Date.now()}`,
            user: payload.user || "Client",
            message: payload.message || "",
            created_at: payload.created_at || new Date().toISOString(),
          },
        ];
      });
    };

    socket.emit(LIVE_SOCKET_EVENTS.VIEWER_JOIN, { live_id: liveId });
    socket.on(LIVE_SOCKET_EVENTS.CHAT_MESSAGE, onMessage);

    return () => {
      socket.off(LIVE_SOCKET_EVENTS.CHAT_MESSAGE, onMessage);
      socket.emit(LIVE_SOCKET_EVENTS.VIEWER_LEAVE, { live_id: liveId });
    };
  }, [liveId, sessionId]);

  const sendMessage = useCallback(
    async (text: string) => {
      const message = text.trim();
      if (!message || !liveId) return false;

      const optimistic: LiveChatDraftMessage = {
        id: `local-${Date.now()}`,
        user: "Moi",
        message,
        created_at: new Date().toISOString(),
      };
      setMessages((prev) => [...prev, optimistic]);
      setIsSending(true);
      setError(null);

      const res = await sendLiveComment(liveId, message, { sessionId, timeoutMs: 8000 });
      setIsSending(false);

      if (!res.ok || !res.data.success) {
        setError(res.ok ? res.data.error || "message_failed" : res.error);
        return false;
      }

      if (res.data.comments) {
        setMessages(res.data.comments.map(normalizeMessage));
      }
      socketRef.current?.emit(LIVE_SOCKET_EVENTS.CHAT_MESSAGE, { live_id: liveId, message, user: "Moi" });
      return true;
    },
    [liveId, sessionId]
  );

  return { error, isSending, messages, sendMessage, unreadCount };
}
