export const LIVE_SOCKET_EVENTS = {
  VIEWER_JOIN: "live:viewer_join",
  VIEWER_LEAVE: "live:viewer_leave",
  REACTION: "live:reaction",
  CHAT_MESSAGE: "live:chat_message",
  PRODUCT_CLICK: "live:product_click",
  PURCHASE_EVENT: "live:purchase_event",
  STATS: "live:stats",
  ERROR: "live:error",
} as const;

export type LiveSocketStats = {
  live_id: number;
  viewers: number;
  likes: number;
  reactions?: Record<string, number>;
  product_clicks?: Record<string, number>;
  purchases?: number;
  revenue?: number;
  updated_at?: string;
};

export type LiveSocketChatMessage = {
  id: string;
  live_id: number;
  user_id?: number | null;
  user: string;
  message: string;
  created_at: string;
};

export type LiveSocketEmitter = {
  emit: (event: string, payload?: unknown, ack?: (response: unknown) => void) => void;
  on?: (event: string, handler: (...args: any[]) => void) => void;
  off?: (event: string, handler?: (...args: any[]) => void) => void;
};

export function createLiveSocketBridge(socket?: LiveSocketEmitter | null) {
  return {
    join(liveId: number, identity?: string) {
      socket?.emit(LIVE_SOCKET_EVENTS.VIEWER_JOIN, { live_id: liveId, identity });
    },
    leave(liveId: number) {
      socket?.emit(LIVE_SOCKET_EVENTS.VIEWER_LEAVE, { live_id: liveId });
    },
    reaction(liveId: number, reaction = "like") {
      socket?.emit(LIVE_SOCKET_EVENTS.REACTION, { live_id: liveId, reaction });
    },
    chat(liveId: number, message: string, user?: string) {
      socket?.emit(LIVE_SOCKET_EVENTS.CHAT_MESSAGE, { live_id: liveId, message, user });
    },
    productClick(liveId: number, productId: number) {
      socket?.emit(LIVE_SOCKET_EVENTS.PRODUCT_CLICK, { live_id: liveId, product_id: productId });
    },
    purchase(liveId: number, orderId: number | string, amount: number) {
      socket?.emit(LIVE_SOCKET_EVENTS.PURCHASE_EVENT, { live_id: liveId, order_id: orderId, amount });
    },
  };
}

