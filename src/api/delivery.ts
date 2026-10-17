import { apiPostJson, type ApiResult } from "./http";
import { endpoints } from "./endpoints";

export type SavedAddress = {
  id: number;
  label: string;
  recipient_name: string;
  phone: string;
  country: string;
  province: string;
  city: string;
  commune: string;
  quartier: string;
  avenue: string;
  number: string;
  landmark: string;
  latitude: number | null;
  longitude: number | null;
  instructions: string;
  is_default?: boolean;
  line?: string;
};

export type ShipmentEvent = { status: string; label: string; note: string; actor: string; at: string };

export type Shipment = {
  id: number;
  payment_id: string;
  boutique_id: number;
  boutique_name?: string;
  status: string;
  status_label: string;
  courier_type: string;
  zone_label: string;
  zone_scope: string;
  amount: number;
  currency: string;
  is_free: boolean;
  eta_label: string;
  address_line: string;
  courier_name?: string;
  courier_phone?: string;
  handed_at?: string | null;
  delivered_at?: string | null;
  qr_payload?: string;
  qr_expires_at?: string | null;
  events: ShipmentEvent[];
};

export type VendorShipmentView = {
  payment_id: string;
  boutique_id: number;
  shipment_id: number;
  status: string;
  status_label: string;
  paid: boolean;
  payment_method: string;
  amount: number;
  currency: string;
  delivery: {
    zone_label: string;
    zone_scope: string;
    courier_type: string;
    fee: number;
    is_free: boolean;
    eta_label: string;
    recipient_name: string;
    recipient_phone: string;
    address_line: string;
    instructions: string;
    landmark: string;
    latitude: number | null;
    longitude: number | null;
  };
  items: Array<{ name: string; qty: number; size: string; color: string; unit_price: number; image?: string | null }>;
  events: ShipmentEvent[];
};

type Base = { success?: boolean; error?: string; code?: string };

const call = <T extends Base>(action: string, payload: Record<string, unknown>, sessionId?: string | null): Promise<ApiResult<T>> =>
  apiPostJson<T>(endpoints.commerce.delivery.path, { action, ...payload }, { sessionId, timeoutMs: 12000 });

export const fetchAddresses = (sessionId?: string | null) => call<Base & { addresses: SavedAddress[] }>("addresses", {}, sessionId);
export const saveAddress = (address: Partial<SavedAddress> & { is_default?: boolean }, sessionId?: string | null) =>
  call<Base & { id: number; address: SavedAddress }>("save_address", { address, id: address.id, is_default: address.is_default }, sessionId);
export const deleteAddress = (id: number, sessionId?: string | null) => call<Base>("delete_address", { id }, sessionId);
export const setDefaultAddress = (id: number, sessionId?: string | null) => call<Base>("set_default_address", { id }, sessionId);
export const fetchShipments = (paymentId: string, sessionId?: string | null) => call<Base & { shipments: Shipment[] }>("shipments", { payment_id: paymentId }, sessionId);

export const scanShipment = (qrPayload: string, sessionId?: string | null) =>
  call<Base & { can_release: boolean; warning: string | null; shipment: VendorShipmentView }>("scan_shipment", { qr_payload: qrPayload }, sessionId);
export const handoffShipment = (qrPayload: string, courier: { name?: string; phone?: string }, sessionId?: string | null) =>
  call<Base & { message?: string; status?: string }>("handoff_shipment", { qr_payload: qrPayload, courier_name: courier.name, courier_phone: courier.phone }, sessionId);
export const markShipmentReady = (paymentId: string, boutiqueId: number, sessionId?: string | null) =>
  call<Base & { status?: string; status_label?: string }>("mark_ready", { payment_id: paymentId, boutique_id: boutiqueId }, sessionId);
export const fetchVendorShipments = (boutiqueId: number | null, sessionId?: string | null) =>
  call<Base & { shipments: VendorShipmentView[] }>("vendor_shipments", { boutique_id: boutiqueId ?? undefined }, sessionId);
