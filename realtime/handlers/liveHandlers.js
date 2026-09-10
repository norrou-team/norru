const LIVE_EVENTS = require("../events/live-events");

function cleanText(value, max = 500) {
  return String(value || "")
    .replace(/\s+/g, " ")
    .trim()
    .slice(0, max);
}

function liveIdFrom(payload) {
  const liveId = Number(payload && (payload.live_id || payload.liveId));
  return Number.isFinite(liveId) && liveId > 0 ? liveId : 0;
}

function roomName(liveId) {
  return `live:${liveId}`;
}

function ackSafe(ack, payload) {
  if (typeof ack === "function") ack(payload);
}

function registerLiveHandlers(io, socket, store) {
  socket.data.liveRooms = new Set();

  socket.on(LIVE_EVENTS.VIEWER_JOIN, (payload = {}, ack) => {
    const liveId = liveIdFrom(payload);
    if (!liveId) return ackSafe(ack, { success: false, error: "missing_live_id" });

    const room = roomName(liveId);
    socket.join(room);
    socket.data.liveRooms.add(liveId);
    const stats = store.join(liveId, {
      socketId: socket.id,
      identity: cleanText(payload.identity || socket.data.identity || socket.id, 120),
      userId: socket.data.userId || payload.user_id || null,
    });
    io.to(room).emit(LIVE_EVENTS.STATS, stats);
    ackSafe(ack, { success: true, stats });
  });

  socket.on(LIVE_EVENTS.VIEWER_LEAVE, (payload = {}, ack) => {
    const liveId = liveIdFrom(payload);
    if (!liveId) return ackSafe(ack, { success: false, error: "missing_live_id" });

    socket.leave(roomName(liveId));
    socket.data.liveRooms.delete(liveId);
    const stats = store.leave(liveId, socket.id);
    io.to(roomName(liveId)).emit(LIVE_EVENTS.STATS, stats);
    ackSafe(ack, { success: true, stats });
  });

  socket.on(LIVE_EVENTS.REACTION, (payload = {}, ack) => {
    const liveId = liveIdFrom(payload);
    if (!liveId) return ackSafe(ack, { success: false, error: "missing_live_id" });

    const now = Date.now();
    if (socket.data.lastReactionAt && now - socket.data.lastReactionAt < 250) {
      return ackSafe(ack, { success: false, error: "rate_limited" });
    }
    socket.data.lastReactionAt = now;

    const reaction = cleanText(payload.reaction || "like", 32);
    const stats = store.reaction(liveId, reaction);
    io.to(roomName(liveId)).emit(LIVE_EVENTS.REACTION, {
      live_id: liveId,
      reaction,
      identity: socket.data.identity || socket.id,
      stats,
    });
    io.to(roomName(liveId)).emit(LIVE_EVENTS.STATS, stats);
    ackSafe(ack, { success: true, stats });
  });

  socket.on(LIVE_EVENTS.CHAT_MESSAGE, (payload = {}, ack) => {
    const liveId = liveIdFrom(payload);
    if (!liveId) return ackSafe(ack, { success: false, error: "missing_live_id" });

    const now = Date.now();
    if (socket.data.lastChatAt && now - socket.data.lastChatAt < 900) {
      return ackSafe(ack, { success: false, error: "rate_limited" });
    }
    socket.data.lastChatAt = now;

    const message = cleanText(payload.message || payload.text, 500);
    if (!message) return ackSafe(ack, { success: false, error: "empty_message" });

    const chatMessage = store.chat(liveId, {
      id: `msg_${now}_${socket.id.slice(0, 6)}`,
      live_id: liveId,
      user_id: socket.data.userId || payload.user_id || null,
      user: cleanText(payload.user || payload.name || "Client", 80),
      message,
      created_at: new Date(now).toISOString(),
    });

    io.to(roomName(liveId)).emit(LIVE_EVENTS.CHAT_MESSAGE, chatMessage);
    ackSafe(ack, { success: true, message: chatMessage });
  });

  socket.on(LIVE_EVENTS.PRODUCT_CLICK, (payload = {}, ack) => {
    const liveId = liveIdFrom(payload);
    const productId = Number(payload.product_id || payload.productId || 0);
    if (!liveId || !productId) return ackSafe(ack, { success: false, error: "missing_payload" });

    const stats = store.productClick(liveId, productId);
    io.to(roomName(liveId)).emit(LIVE_EVENTS.PRODUCT_CLICK, {
      live_id: liveId,
      product_id: productId,
      stats,
    });
    ackSafe(ack, { success: true, stats });
  });

  socket.on(LIVE_EVENTS.PURCHASE_EVENT, (payload = {}, ack) => {
    const liveId = liveIdFrom(payload);
    if (!liveId) return ackSafe(ack, { success: false, error: "missing_live_id" });

    const stats = store.purchase(liveId, Number(payload.amount || 0));
    io.to(roomName(liveId)).emit(LIVE_EVENTS.PURCHASE_EVENT, {
      live_id: liveId,
      order_id: payload.order_id || payload.orderId || null,
      amount: Number(payload.amount || 0),
      stats,
    });
    io.to(roomName(liveId)).emit(LIVE_EVENTS.STATS, stats);
    ackSafe(ack, { success: true, stats });
  });

  socket.on("disconnect", () => {
    for (const liveId of socket.data.liveRooms || []) {
      const stats = store.leave(liveId, socket.id);
      io.to(roomName(liveId)).emit(LIVE_EVENTS.STATS, stats);
    }
  });
}

module.exports = { registerLiveHandlers };

