import { apiGetJson, apiPostJson, type ApiResult } from "./http";
import { endpoints } from "./endpoints";

export type AffiliateProfile = {
  cust_id: number;
  affiliate_code: string;
  level: "affiliate" | "ambassador" | "influencer";
  status: string;
  identity_verified?: number | boolean;
  share_url?: string;
};

export type WalletAccount = {
  id: number;
  currency: string;
  available_balance: number | string;
  pending_balance: number | string;
  lifetime_credit: number | string;
  locked?: number | boolean;
};

export type WalletTransaction = {
  id: number;
  transaction_type: string;
  status: string;
  available_delta: number | string;
  pending_delta: number | string;
  currency: string;
  description?: string;
  created_at: string;
};

export type AffiliateStats = {
  clicks: number;
  sales: number;
  conversion_rate: number;
  pending_commissions: number;
  available_commissions: number;
};

export type VendorAffiliate = {
  membership_id: number;
  affiliate_cust_id: number;
  role: "affiliate" | "ambassador";
  status: string;
  commission_rate: number | string;
  name: string;
  email?: string;
  photo?: string;
  affiliate_code?: string;
  level?: string;
  clicks?: number | string;
  sales?: number | string;
  generated_revenue?: number | string;
  commissions?: number | string;
  products_promoted?: number | string;
  created_at?: string;
  promoted_at?: string | null;
};

export type VendorAffiliateProduct = {
  product_id: number;
  name: string;
  price: number | string;
  photo?: string | null;
  affiliate_enabled: number | boolean;
  commission_type: "percent" | "fixed";
  standard_commission: number | string;
  ambassador_commission: number | string;
  allow_affiliate_coupons: number | boolean;
  allow_ambassador_coupons: number | boolean;
};

export type AffiliatedShop = {
  boutique_id: number;
  nom_boutique: string;
  role: "affiliate" | "ambassador";
  status: string;
  commission_rate: number | string;
  products_promoted: number | string;
  sales: number | string;
  gains: number | string;
  joined_at: string;
};

export type AffiliateWalletDashboard = {
  success: boolean;
  error?: string;
  affiliate: AffiliateProfile | null;
  wallets: WalletAccount[];
  transactions: WalletTransaction[];
  withdrawals: Array<Record<string, unknown>>;
  stats: AffiliateStats;
  wallet_enabled?: boolean;
  affiliate_enabled?: boolean;
  affiliate_suspended?: boolean;
  affiliated_shops?: AffiliatedShop[];
  vendor?: {
    boutique?: { id: number; nom_boutique: string } | null;
    affiliates: VendorAffiliate[];
    products?: VendorAffiliateProduct[];
    stats?: Record<string, number | string>;
  };
};

type ApiOptions = { sessionId?: string | null; timeoutMs?: number };

export function fetchAffiliateWallet(options: ApiOptions): Promise<ApiResult<AffiliateWalletDashboard>> {
  return apiGetJson<AffiliateWalletDashboard>(`${endpoints.commerce.affiliateWallet.path}?action=dashboard`, options);
}

export function activateAffiliate(options: ApiOptions): Promise<ApiResult<AffiliateWalletDashboard & { message?: string }>> {
  return apiPostJson(endpoints.commerce.affiliateWallet.path, { action: "activate_affiliate" }, options);
}

export function createAffiliateLink(productId: number, boutiqueId: number | undefined, options: ApiOptions) {
  return apiPostJson<{ success: boolean; error?: string; affiliate_code?: string; url?: string; qr_payload?: string }>(
    endpoints.commerce.affiliateWallet.path,
    { action: "create_link", product_id: productId, boutique_id: boutiqueId || 0 },
    options
  );
}

export function updateVendorAffiliate(
  payload: { boutique_id?: number; affiliate_cust_id: number; role: "affiliate" | "ambassador"; status: string; commission_rate: number },
  options: ApiOptions
) {
  return apiPostJson<AffiliateWalletDashboard & { message?: string }>(
    endpoints.commerce.affiliateWallet.path,
    { action: "set_member", ...payload },
    options
  );
}

export function updateVendorProductAffiliate(
  payload: {
    boutique_id?: number;
    product_id: number;
    active: boolean;
    commission_type: "percent" | "fixed";
    standard_commission: number;
    ambassador_commission: number;
    allow_affiliate_coupons: boolean;
    allow_ambassador_coupons: boolean;
  },
  options: ApiOptions
) {
  return apiPostJson<AffiliateWalletDashboard & { message?: string }>(
    endpoints.commerce.affiliateWallet.path,
    { action: "set_product_rate", ...payload },
    options
  );
}

export function createPaymentIntent(
  payload: { payment_id: string; provider: "maxicash" | "flutterwave"; payment_method: "mobile_money" | "maxicash_wallet" | "mpesa" | "airtel_money" | "orange_money" | "africell_money" | "card"; phone?: string; currency?: string },
  options: ApiOptions
) {
  return apiPostJson<{
    success: boolean;
    error?: string;
    intent?: { reference: string; checkout_url: string; status: string; amount: number; currency: string };
  }>(endpoints.commerce.paymentGateway.path, { action: "create_intent", ...payload }, options);
}

export function fetchCommerceRealtimeToken(options: ApiOptions) {
  return apiPostJson<{ success: boolean; error?: string; token?: string; expires_in?: number }>(
    endpoints.commerce.affiliateWallet.path,
    { action: "realtime_token" },
    options
  );
}
