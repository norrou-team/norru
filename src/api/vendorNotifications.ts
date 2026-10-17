import { useCallback, useEffect, useRef, useState } from "react";
import { AppState, Vibration } from "react-native";

import { apiGetJson, apiPostJson } from "./http";
import { useAuth } from "../auth/AuthContext";
import { pushSystemNotification } from "../utils/systemNotifications";

const PATH = "/nouru_/app/api_php/api_vendor_notifications.php";

export type VendorNotificationKind = "order" | "pickup" | "follow" | "review" | "stock";

export type VendorNotificationTarget = {
  section: "orders" | "products" | "marketing" | "reports" | string;
  payment_id?: string;
  product_id?: number;
  scan?: boolean;
};

export type VendorNotification = {
  key: string;
  kind: VendorNotificationKind;
  /** action : demande une action du vendeur · info : à savoir · muted : historique */
  tone: "action" | "info" | "muted";
  title: string;
  body: string;
  created_at: string;
  unread: boolean;
  target: VendorNotificationTarget;
};

type ListResponse = { success?: boolean; error?: string; items?: VendorNotification[]; unread_count?: number };

/**
 * Flux de notifications de la boutique (commandes, retraits, abonnés, avis, stock), rafraîchi régulièrement.
 * Marquer comme lue est immédiat à l'écran et annulé si le serveur refuse.
 */
export function useVendorNotifications(boutiqueId: number, pollMs = 30000, opts?: { alertPayments?: boolean }) {
  const { sessionId } = useAuth();
  const seenKeys = useRef<Set<string> | null>(null);
  const alertPayments = Boolean(opts?.alertPayments);
  const [items, setItems] = useState<VendorNotification[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const loaded = useRef(false);

  const refresh = useCallback(async () => {
    if (!sessionId || !boutiqueId) { setLoading(false); return; }
    const res = await apiGetJson<ListResponse>(`${PATH}?action=list&boutique_id=${boutiqueId}`, { sessionId, timeoutMs: 12000 });
    setLoading(false);
    if (res.ok && res.data?.success) {
      loaded.current = true;
      setError(null);
      const next = res.data.items ?? [];
      // Paiement reçu (ou commande à la livraison) apparu depuis le dernier passage : alerte immédiate au vendeur.
      if (alertPayments && seenKeys.current) {
        const fresh = next.filter((it) => it.unread && !seenKeys.current!.has(it.key) && /^order:.+:(paid|cod)$/.test(it.key));
        for (const it of fresh.slice(0, 3)) {
          void pushSystemNotification({ title: it.title, body: it.body, data: { kind: "vendor_order", payment_id: it.target.payment_id ?? "" } });
        }
        if (fresh.length) Vibration.vibrate([0, 180, 90, 180]);
      }
      seenKeys.current = new Set(next.map((it) => it.key));
      setItems(next);
    } else if (!loaded.current) {
      setError((res.ok ? res.data?.error : res.error) || "Notifications indisponibles.");
    }
  }, [alertPayments, boutiqueId, sessionId]);

  useEffect(() => {
    void refresh();
    // Pas d'appels en arrière-plan ; rafraîchissement immédiat au retour dans l'app.
    const timer = setInterval(() => { if (AppState.currentState === "active") void refresh(); }, Math.max(10000, pollMs));
    const sub = AppState.addEventListener("change", (s) => { if (s === "active") void refresh(); });
    return () => { clearInterval(timer); sub.remove(); };
  }, [pollMs, refresh]);

  const markRead = useCallback(async (key: string) => {
    setItems((prev) => prev.map((it) => (it.key === key ? { ...it, unread: false } : it)));
    const res = await apiPostJson<{ success?: boolean }>(PATH, { action: "mark_read", key, boutique_id: boutiqueId }, { sessionId, timeoutMs: 10000 });
    if (!res.ok || !res.data?.success) setItems((prev) => prev.map((it) => (it.key === key ? { ...it, unread: true } : it)));
  }, [boutiqueId, sessionId]);

  const markAllRead = useCallback(async () => {
    let before: VendorNotification[] = [];
    setItems((prev) => { before = prev; return prev.map((it) => ({ ...it, unread: false })); });
    const res = await apiPostJson<{ success?: boolean }>(PATH, { action: "mark_all_read", boutique_id: boutiqueId }, { sessionId, timeoutMs: 12000 });
    if (!res.ok || !res.data?.success) setItems(before);
  }, [boutiqueId, sessionId]);

  const unreadCount = items.filter((it) => it.unread).length;
  return { items, loading, error, unreadCount, refresh, markRead, markAllRead };
}

/**
 * Relais de navigation : une notification ouverte hors du tableau de bord (raccourci, push) y transmet sa
 * destination ; le tableau de bord l'applique dès qu'il est affiché.
 */
let pendingTarget: VendorNotificationTarget | null = null;
const navListeners = new Set<(t: VendorNotificationTarget) => void>();

export function requestVendorNavigation(target: VendorNotificationTarget) {
  if (navListeners.size) navListeners.forEach((fn) => fn(target));
  else pendingTarget = target;
}

export function useVendorNavigationRequests(handler: (t: VendorNotificationTarget) => void) {
  const ref = useRef(handler);
  ref.current = handler;
  useEffect(() => {
    const fn = (t: VendorNotificationTarget) => ref.current(t);
    navListeners.add(fn);
    if (pendingTarget) { const t = pendingTarget; pendingTarget = null; fn(t); }
    return () => { navListeners.delete(fn); };
  }, []);
}
