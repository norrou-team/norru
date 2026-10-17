import { apiGetJson, apiPostJson, apiPostMultipart } from "./http";

const VENDOR_ADMIN_PATH = "/nouru_/app/api_php/api_vendor_admin_mobile.php";
const VENDOR_COUPON_PATH = "/nouru_/app/api_php/api_vendor_coupon_mobile.php";
const VENDOR_LOYALTY_PATH = "/nouru_/app/api_php/api_vendor_loyalty_mobile.php";
const VENDOR_MARKETING_PATH = "/nouru_/app/api_php/api_vendor_marketing_mobile.php";

export type VendorAdminSection = "all" | "delivery" | "marketing" | "promotions";

export type VendorAdminBoutique = {
  id: number;
  name: string;
  active: number;
  owner_id: number;
};

export type DeliveryCountry = {
  id: number;
  code: string;
  name: string;
  active: boolean;
};

export type DeliveryCity = {
  id: number;
  country_id: number;
  name: string;
};

export type DeliveryCommune = {
  id: number;
  city_id: number;
  name: string;
};

export type DeliveryRule = {
  id: number;
  country_id: number;
  city_id: number;
  commune_id: number;
  country: string;
  city: string;
  commune: string;
  rule_type: "fixed" | "zone" | "weight" | string;
  amount: number;
  currency: string;
  weight_min?: number | null;
  weight_max?: number | null;
  price_per_kg: number;
  free_shipping_min?: number | null;
  active: boolean;
};

export type DeliveryPolicy = {
  id: number;
  type: string;
  title: string;
  description: string;
  active: boolean;
};

export type DeliveryScope = "quartier" | "commune" | "city" | "province" | "country" | "international";

export type DeliveryZone = {
  id: number;
  scope: DeliveryScope;
  title: string;
  country: string;
  province: string;
  city: string;
  commune: string;
  quartier: string;
  price_type: "fixed" | "free";
  amount: number;
  currency: string;
  free_min: number | null;
  days_min: number | null;
  days_max: number | null;
  mode: "shop" | "nouru" | "partner";
  active: boolean;
};

export type DeliverySettings = {
  delivery_enabled: boolean;
  pickup_enabled: boolean;
  prep_days_min: number;
  prep_days_max: number;
  free_shipping_min: number | null;
  free_shipping_currency: string;
};

export type VendorDeliveryData = {
  countries: DeliveryCountry[];
  cities: DeliveryCity[];
  communes: DeliveryCommune[];
  rules: DeliveryRule[];
  zones?: DeliveryZone[];
  settings?: DeliverySettings;
  policies: DeliveryPolicy[];
  stats: {
    countries: number;
    cities: number;
    communes: number;
    rules: number;
    active_rules: number;
    zones?: number;
    active_zones?: number;
  };
};

export type MarketingFollower = {
  id: number;
  name: string;
  email: string;
  avatar_url?: string | null;
  since: string;
  segment: string;
  active: boolean;
};

export type MarketingSocial = {
  name: string;
  icon: string;
  url: string;
  active: boolean;
  clicks: number;
};

export type MarketingSlider = {
  id: number;
  photo: string;
  photo_url?: string | null;
  heading: string;
  content: string;
  button_text: string;
  button_url: string;
  position: "Left" | "Center" | "Right" | string;
  h1_color?: string;
  p_color?: string;
  h3_color?: string;
  button_color?: string;
};

export type VendorMarketingData = {
  followers: MarketingFollower[];
  socials: MarketingSocial[];
  sliders: MarketingSlider[];
  stats: {
    followers: number;
    active_followers: number;
    linked_socials: number;
    sliders?: number;
  };
};

export type VendorCoupon = {
  id: number;
  code: string;
  coupon_type?: "code" | "automatic" | string;
  discount_type: "percentage" | "fixed" | "free_shipping" | string;
  discount_value: number;
  min_order_amount: number;
  max_discount?: number | null;
  usage_limit?: number | null;
  per_user_limit: number;
  used: number;
  target_group: string;
  start_date: string;
  end_date: string;
  status: "active" | "scheduled" | "expired" | string;
  description: string;
  automatic: boolean;
  enabled?: boolean;
  is_global?: boolean;
  apply_on?: "all" | "products" | string;
  product_ids?: number[];
  coupon_category?: "public" | "live" | "influencer" | "personalized" | string;
  affiliate_cust_id?: number | null;
  live_id?: number | null;
  target_customer_id?: number | null;
  target_segment?: string;
  affiliate_commission_rate?: number | null;
  live_quantity_limit?: number | null;
};

export type VendorCouponProduct = {
  id: number;
  name: string;
  price: number;
  old_price: number;
  currency?: "CDF" | "USD" | string;
  image?: string | null;
  /** Déjà vendu à prix barré : ne peut pas recevoir un coupon (pas de double réduction). */
  on_sale?: boolean;
};

export type VendorCouponFormResponse = {
  success?: boolean;
  error?: string;
  boutique?: VendorAdminBoutique;
  products: VendorCouponProduct[];
  discount_types: Array<{ value: "percentage" | "fixed" | string; label: string }>;
  target_groups: Array<{ value: string; label: string }>;
  apply_options: Array<{ value: "all" | "products" | string; label: string }>;
  coupon_categories?: Array<{ value: "public" | "live" | "influencer" | "personalized" | string; label: string }>;
};

export type VendorLoyaltyProgram = {
  id: number;
  points_per_currency: number;
  welcome_bonus: number;
  birthday_bonus: number;
  min_order_for_points: number;
  max_points_per_order?: number | null;
  active: boolean;
};

export type VendorLoyaltyResponse = {
  success?: boolean;
  error?: string;
  boutique?: VendorAdminBoutique;
  program?: VendorLoyaltyProgram | null;
  loyalty_id?: number;
  alerts?: Array<{ type: string; message: string }>;
};

export type VendorLoyaltyMember = {
  customer_id: number;
  name: string;
  points: number;
};

export type VendorPromotionsData = {
  coupons: VendorCoupon[];
  loyalty: VendorLoyaltyProgram | null;
  top_members: VendorLoyaltyMember[];
  stats: {
    coupons: number;
    active_coupons: number;
    coupon_uses: number;
    loyalty_members: number;
  };
};

export type VendorAdminResponse = {
  success?: boolean;
  error?: string;
  boutique?: VendorAdminBoutique;
  generated_at?: string;
  delivery?: VendorDeliveryData;
  marketing?: VendorMarketingData;
  promotions?: VendorPromotionsData;
};

export function fetchVendorAdminSection(
  section: VendorAdminSection,
  opts: { sessionId?: string | null; boutiqueId?: number | null; timeoutMs?: number }
) {
  const qs = new URLSearchParams({ section });
  if (opts.boutiqueId) qs.set("boutique_id", String(opts.boutiqueId));
  return apiGetJson<VendorAdminResponse>(`${VENDOR_ADMIN_PATH}?${qs.toString()}`, {
    sessionId: opts.sessionId,
    timeoutMs: opts.timeoutMs ?? 10000,
  });
}

export function saveVendorSocials(
  socials: Array<{ name: string; url: string }>,
  opts: { sessionId?: string | null; boutiqueId?: number | null }
) {
  return apiPostJson<{ success?: boolean; error?: string; message?: string; marketing?: VendorMarketingData }>(
    VENDOR_MARKETING_PATH,
    { action: "save_social", boutique_id: opts.boutiqueId ?? undefined, socials },
    { sessionId: opts.sessionId, timeoutMs: 10000 }
  );
}

export function fetchVendorMarketing(opts: VendorWriteOptions) {
  const qs = new URLSearchParams();
  if (opts.boutiqueId) qs.set("boutique_id", String(opts.boutiqueId));
  return apiGetJson<{ success?: boolean; error?: string; boutique?: VendorAdminBoutique; marketing?: VendorMarketingData }>(
    `${VENDOR_MARKETING_PATH}?${qs.toString()}`,
    { sessionId: opts.sessionId, timeoutMs: 10000 }
  );
}

export function deleteVendorFollower(followerId: number, opts: VendorWriteOptions) {
  return apiPostJson<{ success?: boolean; error?: string; follower_id?: number; marketing?: VendorMarketingData }>(
    VENDOR_MARKETING_PATH,
    { action: "delete_follower", boutique_id: opts.boutiqueId ?? undefined, follower_id: followerId },
    { sessionId: opts.sessionId, timeoutMs: 10000 }
  );
}

export function sendVendorFollowerMessage(followerId: number, message: string, opts: VendorWriteOptions) {
  return apiPostJson<{ success?: boolean; error?: string; conv_id?: number; message_id?: number }>(
    VENDOR_MARKETING_PATH,
    { action: "send_message", boutique_id: opts.boutiqueId ?? undefined, follower_id: followerId, message },
    { sessionId: opts.sessionId, timeoutMs: 10000 }
  );
}

export function sendVendorAudienceMessage(
  audience: "followers" | "birthdays" | "new_users",
  message: string,
  opts: VendorWriteOptions,
  media: Array<{ uri: string; name?: string | null; mimeType?: string | null; kind: "image" | "video" }> = []
) {
  type R = { success?: boolean; error?: string; sent?: number; audience?: string };
  if (media.length === 0) {
    return apiPostJson<R>(
      VENDOR_MARKETING_PATH,
      { action: "send_audience_message", boutique_id: opts.boutiqueId ?? undefined, audience, message },
      { sessionId: opts.sessionId, timeoutMs: 20000 }
    );
  }
  // Photos / vidéos jointes : envoyées une fois, puis partagées par tous les destinataires.
  const form = new FormData();
  form.append("action", "send_audience_message");
  if (opts.boutiqueId) form.append("boutique_id", String(opts.boutiqueId));
  form.append("audience", audience);
  form.append("message", message);
  media.forEach((m, i) => {
    const ext = m.kind === "video" ? "mp4" : "jpg";
    form.append("media[]", { uri: m.uri, name: m.name || `groupe-${Date.now()}-${i}.${ext}`, type: m.mimeType || (m.kind === "video" ? "video/mp4" : "image/jpeg") } as any);
  });
  return apiPostMultipart<R>(VENDOR_MARKETING_PATH, form, { sessionId: opts.sessionId, timeoutMs: 120000 });
}

export function saveVendorSlider(
  slider: {
    slider_id?: number;
    photo?: string;
    photo_url?: string;
    heading: string;
    content: string;
    button_text?: string;
    button_url?: string;
    position?: "Left" | "Center" | "Right" | string;
    h1_color?: string;
    p_color?: string;
    h3_color?: string;
    button_color?: string;
  },
  opts: VendorWriteOptions
) {
  return apiPostJson<{ success?: boolean; error?: string; slider_id?: number; marketing?: VendorMarketingData }>(
    VENDOR_MARKETING_PATH,
    { action: "save_slider", boutique_id: opts.boutiqueId ?? undefined, ...slider },
    { sessionId: opts.sessionId, timeoutMs: 10000 }
  );
}

export function deleteVendorSlider(sliderId: number, opts: VendorWriteOptions) {
  return apiPostJson<{ success?: boolean; error?: string; slider_id?: number; marketing?: VendorMarketingData }>(
    VENDOR_MARKETING_PATH,
    { action: "delete_slider", boutique_id: opts.boutiqueId ?? undefined, slider_id: sliderId },
    { sessionId: opts.sessionId, timeoutMs: 10000 }
  );
}

export function saveVendorPolicy(
  policy: {
    policy_id?: number;
    policy_type: string;
    title: string;
    description: string;
    is_active?: boolean;
  },
  opts: { sessionId?: string | null; boutiqueId?: number | null }
) {
  return apiPostJson<{ success?: boolean; error?: string; policy_id?: number }>(
    VENDOR_ADMIN_PATH,
    { action: "save_policy", boutique_id: opts.boutiqueId ?? undefined, ...policy },
    { sessionId: opts.sessionId, timeoutMs: 10000 }
  );
}

type VendorWriteOptions = { sessionId?: string | null; boutiqueId?: number | null };
type VendorWriteResult = { success?: boolean; error?: string; id?: number; message?: string };

function vendorAdminPost<T extends VendorWriteResult = VendorWriteResult>(
  action: string,
  payload: Record<string, unknown>,
  opts: VendorWriteOptions
) {
  return apiPostJson<T>(
    VENDOR_ADMIN_PATH,
    { action, boutique_id: opts.boutiqueId ?? undefined, ...payload },
    { sessionId: opts.sessionId, timeoutMs: 10000 }
  );
}

export function saveVendorCountry(
  country: { country_id?: number; country_code: string; country_name: string; is_active?: boolean },
  opts: VendorWriteOptions
) {
  return vendorAdminPost<{ success?: boolean; error?: string; country_id?: number }>("save_country", country, opts);
}

export function setVendorCountryStatus(countryId: number, active: boolean, opts: VendorWriteOptions) {
  return vendorAdminPost<{ success?: boolean; error?: string; country_id?: number; active?: boolean }>(
    "set_country_status",
    { country_id: countryId, active },
    opts
  );
}

export function deleteVendorCountry(countryId: number, opts: VendorWriteOptions) {
  return vendorAdminPost("delete_country", { country_id: countryId }, opts);
}

export function saveVendorCity(
  city: { city_id?: number; country_id: number; city_name: string },
  opts: VendorWriteOptions
) {
  return vendorAdminPost<{ success?: boolean; error?: string; city_id?: number }>("save_city", city, opts);
}

export function deleteVendorCity(cityId: number, opts: VendorWriteOptions) {
  return vendorAdminPost("delete_city", { city_id: cityId }, opts);
}

export function saveVendorCommune(
  commune: { commune_id?: number; city_id: number; commune_name: string },
  opts: VendorWriteOptions
) {
  return vendorAdminPost<{ success?: boolean; error?: string; commune_id?: number }>("save_commune", commune, opts);
}

export function deleteVendorCommune(communeId: number, opts: VendorWriteOptions) {
  return vendorAdminPost("delete_commune", { commune_id: communeId }, opts);
}

export function saveVendorShippingRule(
  rule: {
    rule_id?: number;
    country_id: number;
    city_id?: number | null;
    commune_id?: number | null;
    rule_type: "fixed" | "zone" | "weight";
    amount?: number;
    fixed_amount?: number;
    zone_amount?: number;
    weight_min?: number | null;
    weight_max?: number | null;
    weight_amount?: number | null;
    price_per_kg?: number;
    free_shipping_min?: number | null;
    currency?: string;
    is_active?: boolean;
  },
  opts: VendorWriteOptions
) {
  return vendorAdminPost<{ success?: boolean; error?: string; rule_id?: number }>("save_shipping_rule", rule, opts);
}

export function deleteVendorShippingRule(ruleId: number, opts: VendorWriteOptions) {
  return vendorAdminPost("delete_shipping_rule", { rule_id: ruleId }, opts);
}

export function saveVendorCoupon(
  coupon: {
    coupon_id?: number;
    type?: "code" | "automatic";
    code?: string;
    discount_type: "percentage" | "fixed";
    discount_value?: number;
    min_order_amount?: number;
    max_discount?: number | null;
    usage_limit?: number | null;
    per_user_limit?: number;
    target_group?: string;
    start_date?: string;
    end_date?: string;
    description?: string;
    is_automatic?: boolean;
    is_global?: boolean;
    apply_on?: "all" | "products";
    product_ids?: number[];
    coupon_category?: "public" | "live" | "influencer" | "personalized";
    affiliate_cust_id?: number | null;
    live_id?: number | null;
    target_customer_id?: number | null;
    target_segment?: string;
    affiliate_commission_rate?: number | null;
    live_quantity_limit?: number | null;
    status?: string | number;
  },
  opts: VendorWriteOptions
) {
  return apiPostJson<{ success?: boolean; error?: string; coupon_id?: number; code?: string; alerts?: Array<{ type: string; message: string }> }>(
    VENDOR_COUPON_PATH,
    { action: "save_coupon", boutique_id: opts.boutiqueId ?? undefined, ...coupon },
    { sessionId: opts.sessionId, timeoutMs: 10000 }
  );
}

export function fetchVendorCouponForm(opts: VendorWriteOptions) {
  const qs = new URLSearchParams();
  if (opts.boutiqueId) qs.set("boutique_id", String(opts.boutiqueId));
  return apiGetJson<VendorCouponFormResponse>(`${VENDOR_COUPON_PATH}?${qs.toString()}`, {
    sessionId: opts.sessionId,
    timeoutMs: 10000,
  });
}

export function deleteVendorCoupon(couponId: number, opts: VendorWriteOptions) {
  return apiPostJson<{ success?: boolean; error?: string; coupon_id?: number }>(
    VENDOR_COUPON_PATH,
    { action: "delete_coupon", boutique_id: opts.boutiqueId ?? undefined, coupon_id: couponId },
    { sessionId: opts.sessionId, timeoutMs: 10000 }
  );
}

export function setVendorCouponStatus(couponId: number, active: boolean, opts: VendorWriteOptions) {
  return apiPostJson<{ success?: boolean; error?: string; coupon_id?: number; active?: boolean }>(
    VENDOR_COUPON_PATH,
    { action: "set_status", boutique_id: opts.boutiqueId ?? undefined, coupon_id: couponId, active },
    { sessionId: opts.sessionId, timeoutMs: 10000 }
  );
}

export function saveVendorLoyalty(
  loyalty: {
    points_per_currency: number;
    welcome_bonus?: number;
    birthday_bonus?: number;
    min_order_for_points?: number;
    max_points_per_order?: number | null;
    is_active?: boolean;
  },
  opts: VendorWriteOptions
) {
  return apiPostJson<VendorLoyaltyResponse>(
    VENDOR_LOYALTY_PATH,
    { boutique_id: opts.boutiqueId ?? undefined, ...loyalty },
    { sessionId: opts.sessionId, timeoutMs: 10000 }
  );
}

export function fetchVendorLoyalty(opts: VendorWriteOptions) {
  const qs = new URLSearchParams();
  if (opts.boutiqueId) qs.set("boutique_id", String(opts.boutiqueId));
  return apiGetJson<VendorLoyaltyResponse>(`${VENDOR_LOYALTY_PATH}?${qs.toString()}`, {
    sessionId: opts.sessionId,
    timeoutMs: 10000,
  });
}
