import { apiPostJson } from "./http";
import { endpoints } from "./endpoints";

const LIVE_COMMERCE_PATH = endpoints.live.liveCommerce.path;

export type LiveCommerceProduct = {
  live_product_id?: number;
  id: number;
  title: string;
  price: number;
  old_price?: number | null;
  stock?: number;
  category?: string | null;
  is_active?: boolean;
  variants_count?: number;
  variant_summary?: string;
  variants?: LiveProductVariant[];
  price_live?: number | null;
  stock_live?: number | null;
  promo_price?: number | null;
  coupon_code?: string | null;
  is_pinned?: boolean;
  image_url?: string;
};

export type LiveProductVariant = {
  variant_key: string;
  color_id: number;
  color_name: string;
  color_code?: string;
  size_id: number;
  size_name: string;
  stock_live?: number | null;
  price_live?: number | null;
  active: boolean;
};

export type LiveVariantProduct = {
  live_product_id: number;
  product_id: number;
  title: string;
  image_url?: string;
  base_price: number;
  old_price?: number | null;
  base_stock: number;
  price_live?: number | null;
  stock_live?: number | null;
  coupon_code?: string | null;
  is_pinned?: boolean;
  variants: LiveProductVariant[];
};

export type LiveCommerceComment = {
  id: string;
  user_id?: number;
  user: string;
  message: string;
  created_at?: string;
  avatar_url?: string;
  role?: "Fournisseur" | "Moderateur" | "Admin" | "Acheteur" | "VIP" | "Client" | string;
  badge?: string;
};

export type LiveCommerceStats = {
  viewers: number;
  likes: number;
  comments: number;
  sales: number;
  orders: number;
  conversion_rate: number;
  revenue?: number;
  shares?: number;
  cart_adds?: number;
  product_clicks?: number;
  coupons_used?: number;
  follows?: number;
};

export type LiveAdvancedOptions = {
  allow_comments?: boolean;
  allow_reactions?: boolean;
  moderation_enabled?: boolean;
  allow_video_guests?: boolean;
  coupons_enabled?: boolean;
  flash_promotions_enabled?: boolean;
  auto_recording?: boolean;
  low_data_mode?: boolean;
  stream_quality?: "adaptive" | "hd" | "sd" | "audio_only" | string;
};

export type LiveInterventionRequest = {
  id: number;
  live_id: number;
  requester_user_id?: number;
  requester_name: string;
  avatar_url?: string;
  status: "pending" | "waiting" | "accepted" | "refused" | "removed" | string;
  created_at?: string;
  updated_at?: string;
};

export type LiveReplayClip = {
  id: number;
  live_id: number;
  creator_user_id?: number;
  title: string;
  clip_url: string;
  replay_url?: string;
  start_offset_seconds: number;
  duration_seconds: number;
  created_at?: string;
};

export type LiveFlashDrop = {
  id: number;
  live_id: number;
  product_id?: number | null;
  coupon_code?: string | null;
  discount_label: string;
  starts_at?: string;
  ends_at?: string;
  status: "scheduled" | "active" | "ended" | string;
  created_at?: string;
};

export type LiveAiModerationReport = {
  success: boolean;
  error?: string;
  checked: number;
  blocked: number;
  flagged_words: string[];
  comments?: LiveCommerceComment[];
};

export type LiveCommerceEvent = {
  id: number;
  boutique_id: number;
  owner_customer_id: number;
  title: string;
  description: string;
  category: string;
  cover_url: string;
  visibility: "public" | "private";
  status: "draft" | "scheduled" | "live" | "ended" | string;
  scheduled_start: string | null;
  estimated_duration_minutes: number;
  started_at: string | null;
  ended_at: string | null;
  stream_provider: string;
  stream_room: string;
  stream_url: string;
  playback_url: string;
  ingest_url: string;
  replay_url: string;
  record_replay: boolean;
  notify_followers: boolean;
  is_active: boolean;
  pinned_product_id: number | null;
  advanced_options?: LiveAdvancedOptions;
  intervention_requests?: LiveInterventionRequest[];
  clips?: LiveReplayClip[];
  flash_drops?: LiveFlashDrop[];
  products: LiveCommerceProduct[];
  comments: LiveCommerceComment[];
  stats: LiveCommerceStats;
  created_at: string;
  updated_at: string;
};

export type LiveCommerceOptions = {
  sessionId?: string | null;
  timeoutMs?: number;
};

export type LiveListResponse = {
  success: boolean;
  error?: string;
  lives: LiveCommerceEvent[];
};

export type LiveDetailResponse = {
  success: boolean;
  error?: string;
  live: LiveCommerceEvent;
  stream?: {
    provider: string;
    room: string;
    ws_url: string;
    reconnect: boolean;
    low_latency: boolean;
  };
};

export type LiveProductsResponse = {
  success: boolean;
  error?: string;
  products: LiveCommerceProduct[];
  boutique_id?: number;
};

export type LiveVariantsResponse = {
  success: boolean;
  error?: string;
  live_id: number;
  title?: string;
  products: LiveVariantProduct[];
  stats?: LiveCommerceStats;
  comments?: LiveCommerceComment[];
};

export type LiveStatsResponse = {
  success: boolean;
  error?: string;
  stats: LiveCommerceStats;
  comments?: LiveCommerceComment[];
  intervention_requests?: LiveInterventionRequest[];
  session_key?: string;
};

export type LiveCheckoutQuote = {
  subtotal?: number;
  total?: number;
  currency?: string;
  shipping?: { ready?: boolean; amount?: number; error?: string | null; code?: string; shops?: Array<{ boutique_id: number; name: string; amount: number; currency: string }> };
  shipping_amount?: number;
  discount_total?: number;
  coupon?: { id?: number; code?: string; discount_amount?: number; boutique_id?: number; target_group?: string } | null;
  loyalty?: { boutique_id?: number; points_to_use?: number; available_points?: number; discount_amount?: number; points_per_currency?: number };
};

export type LiveCheckoutResponse = {
  success: boolean;
  error?: string;
  code?: string;
  quote?: LiveCheckoutQuote;
  shipping?: LiveCheckoutQuote["shipping"];
  order?: {
    payment_id: string;
    total: number;
    subtotal: number;
    discount: number;
    shipping: number;
    coupon_code?: string | null;
    loyalty_points_used?: number;
    items: number;
    payment_status: string;
    shipping_status: string;
    reservation_expires_at?: string;
  };
  remaining_stock?: number;
  stats?: LiveCommerceStats;
  comments?: LiveCommerceComment[];
  intervention_requests?: LiveInterventionRequest[];
};

export type LiveClipResponse = {
  success: boolean;
  error?: string;
  clip?: LiveReplayClip;
  clips?: LiveReplayClip[];
  stats?: LiveCommerceStats;
  comments?: LiveCommerceComment[];
};

export type LiveReplayResponse = {
  success: boolean;
  error?: string;
  replays: LiveCommerceEvent[];
  clips: LiveReplayClip[];
};

export type LiveDropResponse = {
  success: boolean;
  error?: string;
  drop?: LiveFlashDrop;
  drops?: LiveFlashDrop[];
  stats?: LiveCommerceStats;
  comments?: LiveCommerceComment[];
};

export type LiveSavePayload = {
  live_id?: number;
  boutique_id?: number | null;
  title: string;
  description?: string;
  category?: string;
  cover_url?: string;
  visibility?: "public" | "private";
  status?: "draft" | "scheduled" | "live";
  scheduled_start?: string | null;
  estimated_duration_minutes?: number;
  record_replay?: boolean;
  notify_followers?: boolean;
  product_ids?: number[];
  advanced_options?: LiveAdvancedOptions;
};

export function listLiveEvents(
  params: { status?: string; mine?: boolean; include_inactive?: boolean } = {},
  opts?: LiveCommerceOptions
) {
  return apiPostJson<LiveListResponse>(LIVE_COMMERCE_PATH, { action: "list", ...params }, opts);
}

export function getLiveEvent(liveId: number, opts?: LiveCommerceOptions) {
  return apiPostJson<LiveDetailResponse>(LIVE_COMMERCE_PATH, { action: "detail", live_id: liveId }, opts);
}

export function listVendorLiveProducts(
  params: { boutique_id?: number | null; active_only?: boolean; include_variants?: boolean; limit?: number } = {},
  opts?: LiveCommerceOptions
) {
  return apiPostJson<LiveProductsResponse>(LIVE_COMMERCE_PATH, { action: "vendor_products", ...params }, opts);
}

export function saveLiveEvent(payload: LiveSavePayload, opts?: LiveCommerceOptions) {
  return apiPostJson<LiveDetailResponse>(LIVE_COMMERCE_PATH, { action: "save_live", ...payload }, opts);
}

export function startLiveEvent(liveId: number, opts?: LiveCommerceOptions) {
  return apiPostJson<LiveDetailResponse>(LIVE_COMMERCE_PATH, { action: "start", live_id: liveId }, opts);
}

export function endLiveEvent(liveId: number, opts?: LiveCommerceOptions) {
  return apiPostJson<LiveStatsResponse>(LIVE_COMMERCE_PATH, { action: "end", live_id: liveId }, opts);
}

export function setLiveEventActive(liveId: number, active: boolean, opts?: LiveCommerceOptions) {
  return apiPostJson<LiveDetailResponse>(LIVE_COMMERCE_PATH, { action: "set_active", live_id: liveId, active }, opts);
}

export function deleteLiveEvent(liveId: number, opts?: LiveCommerceOptions) {
  return apiPostJson<{ success: boolean; error?: string; live_id?: number }>(
    LIVE_COMMERCE_PATH,
    { action: "delete_live", live_id: liveId },
    opts
  );
}

export function getLiveVariants(liveId: number, opts?: LiveCommerceOptions) {
  return apiPostJson<LiveVariantsResponse>(LIVE_COMMERCE_PATH, { action: "live_variants", live_id: liveId }, opts);
}

export function saveLiveVariants(
  liveId: number,
  products: Array<{
    live_product_id: number;
    price_live?: number | string | null;
    stock_live?: number | string | null;
    coupon_code?: string | null;
    variants?: Array<{
      color_id: number;
      size_id: number;
      price_live?: number | string | null;
      stock_live?: number | string | null;
      active?: boolean;
    }>;
  }>,
  opts?: LiveCommerceOptions
) {
  return apiPostJson<LiveVariantsResponse>(
    LIVE_COMMERCE_PATH,
    { action: "save_live_variants", live_id: liveId, products },
    opts
  );
}

export function removeLiveProduct(liveProductId: number, liveId: number, opts?: LiveCommerceOptions) {
  return apiPostJson<LiveVariantsResponse>(
    LIVE_COMMERCE_PATH,
    { action: "remove_live_product", live_product_id: liveProductId, live_id: liveId },
    opts
  );
}

export function viewerPing(liveId: number, sessionKey?: string | null, opts?: LiveCommerceOptions) {
  return apiPostJson<LiveStatsResponse>(
    LIVE_COMMERCE_PATH,
    { action: "viewer_ping", live_id: liveId, session_key: sessionKey || undefined },
    opts
  );
}

export function sendLiveComment(liveId: number, message: string, opts?: LiveCommerceOptions) {
  return apiPostJson<LiveStatsResponse>(LIVE_COMMERCE_PATH, { action: "comment", live_id: liveId, message }, opts);
}

export function sendLiveReaction(liveId: number, reaction = "like", opts?: LiveCommerceOptions) {
  return apiPostJson<LiveStatsResponse>(LIVE_COMMERCE_PATH, { action: "react", live_id: liveId, reaction }, opts);
}

export function pinLiveProduct(liveId: number, productId: number, opts?: LiveCommerceOptions) {
  return apiPostJson<LiveProductsResponse>(
    LIVE_COMMERCE_PATH,
    { action: "pin_product", live_id: liveId, product_id: productId },
    opts
  );
}

export function getLiveStats(liveId: number, opts?: LiveCommerceOptions) {
  return apiPostJson<LiveStatsResponse>(LIVE_COMMERCE_PATH, { action: "stats", live_id: liveId }, opts);
}

export function listLiveReplays(opts?: LiveCommerceOptions) {
  return apiPostJson<LiveReplayResponse>(LIVE_COMMERCE_PATH, { action: "list_replays" }, opts);
}

export function createLiveClip(
  liveId: number,
  payload: { title?: string; start_offset_seconds?: number; duration_seconds?: number } = {},
  opts?: LiveCommerceOptions
) {
  return apiPostJson<LiveClipResponse>(
    LIVE_COMMERCE_PATH,
    { action: "create_clip", live_id: liveId, ...payload },
    opts
  );
}

export function startLiveFlashDrop(
  liveId: number,
  payload: { product_id?: number | string; coupon_code?: string; discount_label?: string; duration_seconds?: number } = {},
  opts?: LiveCommerceOptions
) {
  return apiPostJson<LiveDropResponse>(
    LIVE_COMMERCE_PATH,
    { action: "start_flash_drop", live_id: liveId, ...payload },
    opts
  );
}

export function activateLiveEffect(
  liveId: number,
  payload: { effect_type: "sticker" | "beauty" | "filter" | "sdk_bridge"; effect_key: string; enabled?: boolean },
  opts?: LiveCommerceOptions
) {
  return apiPostJson<LiveStatsResponse & { effect?: { effect_type: string; effect_key: string; enabled: boolean } }>(
    LIVE_COMMERCE_PATH,
    { action: "live_effect", live_id: liveId, ...payload },
    opts
  );
}

export function runLiveAiModeration(liveId: number, opts?: LiveCommerceOptions) {
  return apiPostJson<LiveAiModerationReport>(
    LIVE_COMMERCE_PATH,
    { action: "ai_moderation", live_id: liveId },
    opts
  );
}

export function saveLiveOptions(liveId: number, options: LiveAdvancedOptions, opts?: LiveCommerceOptions) {
  return apiPostJson<LiveDetailResponse>(
    LIVE_COMMERCE_PATH,
    { action: "save_options", live_id: liveId, advanced_options: options },
    opts
  );
}

export function requestLiveIntervention(liveId: number, opts?: LiveCommerceOptions) {
  return apiPostJson<{
    success: boolean;
    error?: string;
    request?: LiveInterventionRequest;
    requests?: LiveInterventionRequest[];
    stats?: LiveCommerceStats;
    comments?: LiveCommerceComment[];
  }>(
    LIVE_COMMERCE_PATH,
    { action: "request_intervention", live_id: liveId },
    opts
  );
}

export function updateLiveIntervention(
  liveId: number,
  requestId: number,
  status: "waiting" | "accepted" | "refused" | "removed",
  opts?: LiveCommerceOptions
) {
  return apiPostJson<{
    success: boolean;
    error?: string;
    requests?: LiveInterventionRequest[];
    stats?: LiveCommerceStats;
    comments?: LiveCommerceComment[];
  }>(
    LIVE_COMMERCE_PATH,
    { action: "intervention_action", live_id: liveId, request_id: requestId, status },
    opts
  );
}

export function trackLiveEvent(
  liveId: number,
  eventType: "share" | "cart_add" | "product_click" | "coupon_used" | "purchase" | "follow",
  payload: { product_id?: number | string; value?: number; variant_key?: string; quantity?: number } = {},
  opts?: LiveCommerceOptions
) {
  return apiPostJson<LiveStatsResponse>(
    LIVE_COMMERCE_PATH,
    { action: "track_event", live_id: liveId, event_type: eventType, ...payload },
    opts
  );
}

export function followLiveBoutique(liveId: number, opts?: LiveCommerceOptions) {
  return apiPostJson<
    LiveStatsResponse & {
      is_following?: boolean;
      already_following?: boolean;
      followers_count?: number;
      event_message?: string;
    }
  >(LIVE_COMMERCE_PATH, { action: "follow_boutique", live_id: liveId }, opts);
}

export function purchaseLiveProduct(
  liveId: number,
  payload: { product_id: number | string; live_product_id?: number; variant_key?: string; quantity?: number; value?: number },
  opts?: LiveCommerceOptions
) {
  return apiPostJson<LiveStatsResponse & { remaining_stock?: number }>(
    LIVE_COMMERCE_PATH,
    { action: "purchase_live_product", live_id: liveId, ...payload },
    opts
  );
}

export function quoteLiveCheckout(
  liveId: number,
  payload: { product_id: number | string; live_product_id?: number; variant_key?: string; quantity?: number; value?: number; coupon_code?: string; loyalty_points?: number; color_name?: string; size_name?: string },
  opts?: LiveCommerceOptions
) {
  return apiPostJson<LiveCheckoutResponse>(
    LIVE_COMMERCE_PATH,
    { action: "live_quote", live_id: liveId, ...payload },
    opts
  );
}

export function createLiveCheckout(
  liveId: number,
  payload: { product_id: number | string; live_product_id?: number; variant_key?: string; quantity?: number; value?: number; coupon_code?: string; loyalty_points?: number; color_name?: string; size_name?: string; payment_method?: string; transaction_info?: string },
  opts?: LiveCommerceOptions
) {
  return apiPostJson<LiveCheckoutResponse>(
    LIVE_COMMERCE_PATH,
    { action: "create_live_checkout", live_id: liveId, ...payload },
    opts
  );
}
