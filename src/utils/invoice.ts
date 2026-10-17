import { Linking } from "react-native";
import * as WebBrowser from "expo-web-browser";

import { apiPostJson } from "../api/http";
import { endpoints } from "../api/endpoints";

export type ShopInvoice = {
  number: string;
  html: string;
  pdf_url?: string;
  total?: number;
  currency?: string;
  payment_id?: string;
};

/** Charge une facture boutique (par numéro, ou par commande + boutique). */
export async function fetchShopInvoice(
  sessionId: string | null | undefined,
  params: { number?: string; payment_id?: string; boutique?: string; boutique_id?: number }
) {
  return apiPostJson<{ success?: boolean; error?: string; invoice?: ShopInvoice }>(
    endpoints.products.mobileOrders.path,
    { action: "shop_invoice", ...params },
    { sessionId, timeoutMs: 12000 }
  );
}

/** Ouvre le PDF (lien signé) dans le lecteur du téléphone. */
export async function openInvoicePdf(url?: string) {
  if (!url) return false;
  try {
    await WebBrowser.openBrowserAsync(url);
    return true;
  } catch {
    try {
      await Linking.openURL(url);
      return true;
    } catch {
      return false;
    }
  }
}
