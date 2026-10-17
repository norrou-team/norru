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
  /** Coupon réel derrière le code (null si le code n'existe pas ou n'est plus actif). */
  coupon?: { code: string; type: "percent" | "fixed"; value: number; label: string; price_after: number; ends_at?: string } | null;
  is_pinned?: boolean;
  image_url?: string;
  /** Devise du prix du produit (CDF, USD ou EUR). */
  currency?: string;
  /** Interrupteur « en ligne » du vendeur : un produit hors ligne est invisible pour les clients. */
  online?: boolean;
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
  revenue_currency?: string;
  orders_paid?: number;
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
  /** Caméra / micro autorisés par le vendeur pour cet invité. */
  cam_allowed?: boolean;
  mic_allowed?: boolean;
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

export type LiveAmbassadorSettings = { enabled: boolean; discount_percent: number; commission_percent: number };

export type LiveAmbassadorCoupon = {
  success: boolean;
  error?: string;
  code?: string;
  discount_percent?: number;
  commission_percent?: number;
  expires_at?: string;
  uses?: number;
  earned?: Array<{ currency: string; amount: number; orders: number }>;
  share_text?: string;
};

export type LiveCommerceEvent = {
  id: number;
  boutique_id: number;
  /** Nom et logo de la boutique (en-tête du live). */
  boutique_name?: string;
  boutique_logo_url?: string;
  /** Programme ambassadeur : réduction de l'acheteur et commission de celui qui partage (réglés par le vendeur). */
  ambassador?: LiveAmbassadorSettings;
  /** Score d'activité (classement du fil des lives). */
  activity_score?: number;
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
  /** Rôle de la personne connectée dans ce live. */
  my_role?: "owner" | "animator" | "moderator" | "viewer";
  animators?: LiveModerator[];
  pinned_comment?: { id: string; user: string; message: string } | null;
  peak_viewers?: number;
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

export type LiveReport = {
  live_id: number;
  title: string;
  status: string;
  end_reason: string;
  started_at: string | null;
  ended_at: string | null;
  duration_seconds: number;
  unique_viewers: number;
  peak_viewers: number;
  likes: number;
  comments: number;
  shares: number;
  follows: number;
  product_clicks: number;
  cart_adds: number;
  orders_created: number;
  orders_paid: number;
  orders_pending: number;
  orders_failed: number;
  /** Chiffre d'affaires réellement encaissé, par devise. */
  revenue_confirmed: Record<string, number>;
  moderators: number;
  abuse_reports: number;
  products: Array<{ product_id: number; name: string; clicks: number; cart_adds: number; orders: number; units: number }>;
  attribution_rule: string;
};

export function endLiveEvent(liveId: number, opts?: LiveCommerceOptions) {
  return apiPostJson<LiveStatsResponse & { report?: LiveReport }>(LIVE_COMMERCE_PATH, { action: "end", live_id: liveId }, opts);
}

export function getLiveReport(liveId: number, opts?: LiveCommerceOptions) {
  return apiPostJson<{ success: boolean; error?: string; report?: LiveReport }>(LIVE_COMMERCE_PATH, { action: "live_report", live_id: liveId }, opts);
}

/** Signal de présence du vendeur : sans signal pendant 4 minutes, le serveur ferme le live. */
export function vendorLivePing(liveId: number, opts?: LiveCommerceOptions) {
  return apiPostJson<{ success: boolean; error?: string; status?: string; stats?: LiveCommerceStats; intervention_requests?: LiveInterventionRequest[] }>(
    LIVE_COMMERCE_PATH,
    { action: "vendor_ping", live_id: liveId },
    opts
  );
}

/** Anciens commentaires du live (pagination : on remonte à partir de before_id). */
export function loadOlderLiveComments(liveId: number, beforeId: number | string, limit = 30, opts?: LiveCommerceOptions) {
  return apiPostJson<{ success: boolean; error?: string; has_more?: boolean; comments?: LiveCommerceComment[] }>(
    LIVE_COMMERCE_PATH,
    { action: "comments", live_id: liveId, before_id: Number(beforeId), limit },
    opts
  );
}

export function leaveLive(liveId: number, opts?: LiveCommerceOptions) {
  return apiPostJson<{ success: boolean }>(LIVE_COMMERCE_PATH, { action: "viewer_leave", live_id: liveId }, opts);
}

export type LiveModerationAction = "delete_message" | "ban" | "unban" | "pin_comment" | "unpin_comment" | "restore_message";

export function moderateLiveComment(
  liveId: number,
  moderation: LiveModerationAction,
  target: { comment_id?: number | string; target_user_id?: number; reason?: string } = {},
  opts?: LiveCommerceOptions
) {
  return apiPostJson<{ success: boolean; error?: string; comments?: LiveCommerceComment[]; pinned_comment?: { id: string; user: string; message: string } | null }>(
    LIVE_COMMERCE_PATH,
    { action: "moderate", live_id: liveId, moderation, ...target, comment_id: target.comment_id ? Number(target.comment_id) : undefined },
    opts
  );
}

export function reportLiveComment(liveId: number, commentId: number | string, reason = "abus", opts?: LiveCommerceOptions) {
  return apiPostJson<{ success: boolean; error?: string }>(
    LIVE_COMMERCE_PATH,
    { action: "report_comment", live_id: liveId, comment_id: Number(commentId), reason },
    opts
  );
}

export type LiveModerator = { user_id: number; name: string };

export function listLiveModerators(liveId: number, opts?: LiveCommerceOptions) {
  return apiPostJson<{ success: boolean; error?: string; moderators?: LiveModerator[]; animators?: LiveModerator[]; present?: LiveModerator[] }>(
    LIVE_COMMERCE_PATH,
    { action: "list_moderators", live_id: liveId },
    opts
  );
}

/** Animateur : co-présentateur nommé par le vendeur (passe à l'écran, présente les produits, répond au chat). */
export function setLiveAnimator(liveId: number, targetUserId: number, enabled: boolean, opts?: LiveCommerceOptions) {
  return apiPostJson<{ success: boolean; error?: string; animators?: LiveModerator[]; requests?: LiveInterventionRequest[]; comments?: LiveCommerceComment[] }>(
    LIVE_COMMERCE_PATH,
    { action: "set_animator", live_id: liveId, target_user_id: targetUserId, enabled },
    opts
  );
}

export type AnimatorBrief = {
  success: boolean;
  error?: string;
  role?: "owner" | "animator";
  questions?: Array<{ id: string; user_id: number; user: string; message: string; created_at: string }>;
  products?: Array<LiveCommerceProduct & { live_stats?: { carts: number; orders: number; clicks: number } }>;
  pinned_product_id?: number;
  stats?: LiveCommerceStats;
  animators?: LiveModerator[];
};

export function getAnimatorBrief(liveId: number, opts?: LiveCommerceOptions) {
  return apiPostJson<AnimatorBrief>(LIVE_COMMERCE_PATH, { action: "animator_brief", live_id: liveId }, opts);
}

export function setLiveModerator(liveId: number, targetUserId: number, enabled: boolean, opts?: LiveCommerceOptions) {
  return apiPostJson<{ success: boolean; error?: string; moderators?: LiveModerator[] }>(
    LIVE_COMMERCE_PATH,
    { action: "set_moderator", live_id: liveId, target_user_id: targetUserId, enabled },
    opts
  );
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

/** Réaction ; count = nombre de tapotements groupés (1 à 15). */
export function sendLiveReaction(liveId: number, reaction = "like", opts?: LiveCommerceOptions, count = 1) {
  return apiPostJson<LiveStatsResponse>(LIVE_COMMERCE_PATH, { action: "react", live_id: liveId, reaction, count: Math.max(1, Math.min(15, Math.round(count))) }, opts);
}

/** Code ambassadeur du spectateur pour ce live (créé à la première demande). */
export function getAmbassadorCoupon(liveId: number, opts?: LiveCommerceOptions) {
  return apiPostJson<LiveAmbassadorCoupon>(LIVE_COMMERCE_PATH, { action: "ambassador_coupon", live_id: liveId }, opts);
}

/** Vendeur : active / règle le programme ambassadeur du live. */
export function saveLiveAmbassador(liveId: number, settings: LiveAmbassadorSettings, opts?: LiveCommerceOptions) {
  return apiPostJson<{ success: boolean; error?: string; ambassador?: LiveAmbassadorSettings }>(
    LIVE_COMMERCE_PATH,
    { action: "save_ambassador", live_id: liveId, enabled: settings.enabled ? 1 : 0, discount_percent: settings.discount_percent, commission_percent: settings.commission_percent },
    opts,
  );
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

/** Le vendeur active ou coupe la caméra / le micro d'un invité (appliqué aussi côté LiveKit). */
export function setInterventionMedia(
  liveId: number,
  requestId: number,
  media: { camera?: boolean; microphone?: boolean },
  opts?: LiveCommerceOptions
) {
  return apiPostJson<{ success: boolean; error?: string; synced?: boolean; requests?: LiveInterventionRequest[] }>(
    LIVE_COMMERCE_PATH,
    { action: "intervention_media", live_id: liveId, request_id: requestId, ...media },
    opts
  );
}

/** L'invité arrête lui-même son intervention. */
export function stopLiveIntervention(liveId: number, opts?: LiveCommerceOptions) {
  return apiPostJson<{ success: boolean; error?: string; requests?: LiveInterventionRequest[]; stats?: LiveCommerceStats; comments?: LiveCommerceComment[] }>(
    LIVE_COMMERCE_PATH,
    { action: "intervention_stop", live_id: liveId },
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
