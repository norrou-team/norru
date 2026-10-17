import { apiGetJson, apiPostJson } from "../../../api/http";
import type { VendorAdminResponse } from "./types";

const VENDOR_DELIVERY_PATH = "/nouru_/app/api_php/api_vendor_delivery_mobile.php";

type VendorDeliveryOptions = { sessionId?: string | null; boutiqueId?: number | null; timeoutMs?: number };
type VendorWriteOptions = { sessionId?: string | null; boutiqueId?: number | null };
type VendorWriteResult = { success?: boolean; error?: string; id?: number; message?: string };

function withBoutique(payload: Record<string, unknown>, opts: VendorWriteOptions) {
  return { boutique_id: opts.boutiqueId ?? undefined, ...payload };
}

function deliveryPost<T extends VendorWriteResult = VendorWriteResult>(
  action: string,
  payload: Record<string, unknown>,
  opts: VendorWriteOptions
) {
  return apiPostJson<T>(
    VENDOR_DELIVERY_PATH,
    withBoutique({ action, ...payload }, opts),
    { sessionId: opts.sessionId, timeoutMs: 10000 }
  );
}

export function fetchVendorDelivery(opts: VendorDeliveryOptions) {
  const qs = new URLSearchParams();
  if (opts.boutiqueId) qs.set("boutique_id", String(opts.boutiqueId));
  return apiGetJson<VendorAdminResponse>(
    `${VENDOR_DELIVERY_PATH}?${qs.toString()}`,
    { sessionId: opts.sessionId, timeoutMs: opts.timeoutMs ?? 10000 }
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
  opts: VendorWriteOptions
) {
  return deliveryPost<{ success?: boolean; error?: string; policy_id?: number }>("save_policy", policy, opts);
}

export function saveVendorCountry(
  country: { country_id?: number; country_code: string; country_name: string; is_active?: boolean },
  opts: VendorWriteOptions
) {
  return deliveryPost<{ success?: boolean; error?: string; country_id?: number }>("save_country", country, opts);
}

export function setVendorCountryStatus(countryId: number, active: boolean, opts: VendorWriteOptions) {
  return deliveryPost<{ success?: boolean; error?: string; country_id?: number; active?: boolean }>(
    "set_country_status",
    { country_id: countryId, active },
    opts
  );
}

export function deleteVendorCountry(countryId: number, opts: VendorWriteOptions) {
  return deliveryPost("delete_country", { country_id: countryId }, opts);
}

export function saveVendorCity(
  city: { city_id?: number; country_id: number; city_name: string },
  opts: VendorWriteOptions
) {
  return deliveryPost<{ success?: boolean; error?: string; city_id?: number }>("save_city", city, opts);
}

export function deleteVendorCity(cityId: number, opts: VendorWriteOptions) {
  return deliveryPost("delete_city", { city_id: cityId }, opts);
}

export function saveVendorCommune(
  commune: { commune_id?: number; city_id: number; commune_name: string },
  opts: VendorWriteOptions
) {
  return deliveryPost<{ success?: boolean; error?: string; commune_id?: number }>("save_commune", commune, opts);
}

export function deleteVendorCommune(communeId: number, opts: VendorWriteOptions) {
  return deliveryPost("delete_commune", { commune_id: communeId }, opts);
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
  return deliveryPost<{ success?: boolean; error?: string; rule_id?: number }>("save_shipping_rule", rule, opts);
}

export function deleteVendorShippingRule(ruleId: number, opts: VendorWriteOptions) {
  return deliveryPost("delete_shipping_rule", { rule_id: ruleId }, opts);
}

export type ZoneInput = {
  id?: number;
  scope: string;
  country?: string;
  province?: string;
  city?: string;
  commune?: string;
  quartier?: string;
  title?: string;
  price_type: "fixed" | "free";
  amount?: number;
  currency?: string;
  free_min?: number | null;
  days_min?: number | null;
  days_max?: number | null;
  mode?: string;
  active?: boolean;
};

export function saveVendorZone(zone: ZoneInput, opts: VendorWriteOptions) {
  return deliveryPost<{ success?: boolean; error?: string; zone_id?: number }>("save_zone", zone as Record<string, unknown>, opts);
}

export function toggleVendorZone(id: number, active: boolean, opts: VendorWriteOptions) {
  return deliveryPost("toggle_zone", { id, active }, opts);
}

export function deleteVendorZone(id: number, opts: VendorWriteOptions) {
  return deliveryPost("delete_zone", { id }, opts);
}

export function saveVendorDeliverySettings(
  settings: { delivery_enabled: boolean; pickup_enabled: boolean; prep_days_min: number; prep_days_max: number; free_shipping_min: number | null; free_shipping_currency: string },
  opts: VendorWriteOptions
) {
  return deliveryPost("save_delivery_settings", settings as Record<string, unknown>, opts);
}
