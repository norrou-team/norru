import { apiGetJson, apiPostJson } from "./http";

const PATH = "/nouru_/app/api_php/api_cart_offers.php";

export type CartOffer = {
  id: number;
  type: "percent" | "fixed";
  value: number;
  label: string;
  note?: string;
  expires_at?: string;
  original_price: number;
  price: number;
};

export type VendorCartItem = {
  product_id: number;
  name: string;
  image?: string | null;
  qty: number;
  size?: string;
  color?: string;
  price: number;
  final_price: number;
  currency: string;
  stock: number;
  on_sale: boolean;
  offer: CartOffer | null;
};

export type VendorCartCustomer = {
  customer_id: number;
  name: string;
  photo?: string | null;
  online: boolean;
  updated_at: string;
  items: VendorCartItem[];
  total: Record<string, number>;
};

type Opts = { sessionId?: string | null };

export function listVendorCarts(opts: Opts) {
  return apiGetJson<{ success?: boolean; error?: string; boutique_id?: number; customers?: VendorCartCustomer[] }>(`${PATH}?action=carts`, { sessionId: opts.sessionId, timeoutMs: 12000 });
}

export function grantCartOffer(
  payload: { customer_id: number; product_id: number; type: "percent" | "fixed"; value: number; hours: number; note?: string },
  opts: Opts
) {
  return apiPostJson<{ success?: boolean; error?: string; offer?: CartOffer; message?: string }>(PATH, { action: "grant", ...payload }, { sessionId: opts.sessionId, timeoutMs: 12000 });
}

export function revokeCartOffer(offerId: number, opts: Opts) {
  return apiPostJson<{ success?: boolean; error?: string }>(PATH, { action: "revoke", offer_id: offerId }, { sessionId: opts.sessionId, timeoutMs: 10000 });
}

/** Montant lisible dans la devise du produit. */
export function offerMoney(value: number, currency: string) {
  const cur = String(currency || "CDF").toUpperCase();
  return cur === "USD"
    ? `${value.toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} USD`
    : `${Math.round(value).toLocaleString("fr-FR")} FC`;
}

/** Prix après réduction, même règle que le serveur (nco_apply). */
export function previewOfferPrice(price: number, type: "percent" | "fixed", value: number) {
  const out = type === "fixed" ? price - value : price * (1 - Math.min(90, Math.max(0, value)) / 100);
  return Math.round(Math.max(0, Math.min(price, out)) * 100) / 100;
}
