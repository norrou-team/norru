import React, { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState } from "react";
import { AppState } from "react-native";

import { apiGetJson } from "../api/http";
import { endpoints } from "../api/endpoints";

type Change = { id: number; product_id: number; active: boolean };
type Payload = { success?: boolean; last_id?: number; changes?: Change[] };

type CatalogSyncValue = {
  /** Produits mis hors ligne depuis l'ouverture de l'application. */
  hidden: ReadonlySet<number>;
  /** Augmente à chaque produit remis en ligne : les listes se rechargent seules. */
  activationVersion: number;
  isHidden: (productId: number | string | null | undefined) => boolean;
  /** Filtre une liste de produits (id lu via `getId`) sans le moindre rechargement. */
  filterVisible: <T>(items: T[], getId: (item: T) => number | string | null | undefined) => T[];
  /** Interroge le serveur tout de suite (ex : après une action locale). */
  syncNow: () => Promise<void>;
  /** Pour l'espace fournisseur : applique immédiatement un changement local. */
  applyLocal: (productId: number, active: boolean) => void;
};

type WithProductId = { id?: string | number | null; product_id?: number | null };

/** Identifiant produit d'un élément de liste (product_id sinon id). */
export function productKeyOf(item: WithProductId | null | undefined): number {
  if (!item) return NaN;
  const raw = item.product_id ?? item.id;
  return Number(raw);
}

/** Retire d'une liste les produits mis hors ligne ; renvoie la même liste s'il n'y a rien à retirer. */
export function dropHidden<T extends WithProductId>(items: T[] | undefined, hidden: ReadonlySet<number>): T[] | undefined {
  if (!items || !hidden.size) return items;
  const out = items.filter((it) => !hidden.has(productKeyOf(it)));
  return out.length === items.length ? items : out;
}

const EMPTY: ReadonlySet<number> = new Set<number>();

const CatalogSyncContext = createContext<CatalogSyncValue>({
  hidden: EMPTY,
  activationVersion: 0,
  isHidden: () => false,
  filterVisible: (items) => items,
  syncNow: async () => {},
  applyLocal: () => {},
});

const POLL_MS = 6000;

export function CatalogSyncProvider({ children }: { children: React.ReactNode }) {
  const [hidden, setHidden] = useState<ReadonlySet<number>>(EMPTY);
  const [activationVersion, setActivationVersion] = useState(0);
  const lastId = useRef<number | null>(null);
  const busy = useRef(false);

  const applyChanges = useCallback((changes: Change[]) => {
    if (!changes.length) return;
    setHidden((prev) => {
      const next = new Set(prev);
      for (const c of changes) {
        if (c.active) next.delete(c.product_id);
        else next.add(c.product_id);
      }
      return next;
    });
    if (changes.some((c) => c.active)) setActivationVersion((v) => v + 1);
  }, []);

  const syncNow = useCallback(async () => {
    if (busy.current) return;
    busy.current = true;
    try {
      const since = lastId.current ?? 0;
      const res = await apiGetJson<Payload>(`${endpoints.products.catalogChanges.path}?since_id=${since}`, {
        timeoutMs: 5000,
        allowQueue: false,
      });
      if (!res.ok || !res.data?.success) return;
      const last = Number(res.data.last_id) || 0;
      if (lastId.current === null || since === 0) {
        // Premier appel : simple point de départ, les listes viennent d'être chargées fraîches.
        lastId.current = last;
        return;
      }
      if (Array.isArray(res.data.changes) && res.data.changes.length) applyChanges(res.data.changes);
      lastId.current = Math.max(last, since);
    } finally {
      busy.current = false;
    }
  }, [applyChanges]);

  useEffect(() => {
    void syncNow();
    const timer = setInterval(() => {
      if (AppState.currentState === "active") void syncNow();
    }, POLL_MS);
    const sub = AppState.addEventListener("change", (state) => {
      if (state === "active") void syncNow();
    });
    return () => {
      clearInterval(timer);
      sub.remove();
    };
  }, [syncNow]);

  const applyLocal = useCallback(
    (productId: number, active: boolean) => applyChanges([{ id: 0, product_id: productId, active }]),
    [applyChanges]
  );

  const value = useMemo<CatalogSyncValue>(
    () => ({
      hidden,
      activationVersion,
      isHidden: (id) => {
        const n = Number(id);
        return Number.isFinite(n) && hidden.has(n);
      },
      filterVisible: (items, getId) => {
        if (!hidden.size) return items;
        return items.filter((it) => {
          const n = Number(getId(it));
          return !(Number.isFinite(n) && hidden.has(n));
        });
      },
      syncNow,
      applyLocal,
    }),
    [hidden, activationVersion, syncNow, applyLocal]
  );

  return <CatalogSyncContext.Provider value={value}>{children}</CatalogSyncContext.Provider>;
}

export function useCatalogSync() {
  return useContext(CatalogSyncContext);
}
