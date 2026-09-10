class LiveStateStore {
  constructor() {
    this.rooms = new Map();
  }

  roomKey(liveId) {
    return `live:${Number(liveId || 0)}`;
  }

  ensureRoom(liveId) {
    const key = this.roomKey(liveId);
    if (!this.rooms.has(key)) {
      this.rooms.set(key, {
        liveId: Number(liveId),
        viewers: new Map(),
        likes: 0,
        reactions: {},
        productClicks: {},
        purchases: 0,
        revenue: 0,
        messages: [],
        updatedAt: Date.now(),
      });
    }
    return this.rooms.get(key);
  }

  join(liveId, viewer) {
    const room = this.ensureRoom(liveId);
    room.viewers.set(viewer.socketId, {
      identity: viewer.identity || viewer.socketId,
      userId: viewer.userId || null,
      joinedAt: Date.now(),
      lastSeen: Date.now(),
    });
    room.updatedAt = Date.now();
    return this.snapshot(liveId);
  }

  leave(liveId, socketId) {
    const room = this.ensureRoom(liveId);
    room.viewers.delete(socketId);
    room.updatedAt = Date.now();
    return this.snapshot(liveId);
  }

  reaction(liveId, reaction) {
    const room = this.ensureRoom(liveId);
    const key = String(reaction || "like").slice(0, 32);
    room.reactions[key] = (room.reactions[key] || 0) + 1;
    if (key === "like" || key === "love") room.likes += 1;
    room.updatedAt = Date.now();
    return this.snapshot(liveId);
  }

  chat(liveId, message) {
    const room = this.ensureRoom(liveId);
    room.messages.push(message);
    if (room.messages.length > 200) room.messages.splice(0, room.messages.length - 200);
    room.updatedAt = Date.now();
    return message;
  }

  productClick(liveId, productId) {
    const room = this.ensureRoom(liveId);
    const key = String(productId || 0);
    room.productClicks[key] = (room.productClicks[key] || 0) + 1;
    room.updatedAt = Date.now();
    return this.snapshot(liveId);
  }

  purchase(liveId, amount) {
    const room = this.ensureRoom(liveId);
    room.purchases += 1;
    room.revenue += Number(amount || 0);
    room.updatedAt = Date.now();
    return this.snapshot(liveId);
  }

  snapshot(liveId) {
    const room = this.ensureRoom(liveId);
    return {
      live_id: room.liveId,
      viewers: room.viewers.size,
      likes: room.likes,
      reactions: room.reactions,
      product_clicks: room.productClicks,
      purchases: room.purchases,
      revenue: room.revenue,
      updated_at: new Date(room.updatedAt).toISOString(),
    };
  }
}

module.exports = { LiveStateStore };

