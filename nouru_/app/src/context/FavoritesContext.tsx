import React, { createContext, useCallback, useContext, useEffect, useMemo, useState } from "react";

import { apiGetJson, apiPostForm } from "../api/http";
import { endpoints } from "../api/endpoints";
import { useAuth } from "../auth/AuthContext";

type FavoritesContextValue = {
  ids: Set<number>;
  count: number;
  isFavorite: (id: number | string | null | undefined) => boolean;
  toggle: (id: number | string | null | undefined) => Promise<boolean>;
  refresh: () => Promise<void>;
};

const FavoritesContext = createContext<FavoritesContextValue>({
  ids: new Set(),
  count: 0,
  isFavorite: () => false,
  toggle: async () => false,
  refresh: async () => {},
});

function toNumericId(id: number | string | null | undefined): number | null {
  if (id === null || id === undefined) return null;
  const n = typeof id === "number" ? id : parseInt(String(id), 10);
  if (!Number.isFinite(n) || n <= 0) return null;
  return n;
}

export function FavoritesProvider({ children }: { children: React.ReactNode }) {
  const { user, sessionId } = useAuth();
  const [ids, setIds] = useState<Set<number>>(new Set());

  const refresh = useCallback(async () => {
    if (!user) {
      setIds(new Set());
      return;
    }
    const res = await apiGetJson<{ success?: boolean; items?: Array<{ product_id: number }>; count?: number }>(
      endpoints.products.wishlistList.path,
      { sessionId, timeoutMs: 8000 }
    );
    if (res.ok && res.data?.success && Array.isArray(res.data.items)) {
      const next = new Set<number>();
      for (const it of res.data.items) {
        const n = Number(it?.product_id);
        if (Number.isFinite(n) && n > 0) next.add(n);
      }
      setIds(next);
    }
  }, [user, sessionId]);

  useEffect(() => {
    refresh();
  }, [refresh]);

  const isFavorite = useCallback(
    (id: number | string | null | undefined) => {
      const n = toNumericId(id);
      if (n === null) return false;
      return ids.has(n);
    },
    [ids]
  );

  const toggle = useCallback(
    async (id: number | string | null | undefined) => {
      const n = toNumericId(id);
      if (n === null) return false;
      const wasFav = ids.has(n);
      // Optimistic update
      setIds((prev) => {
        const next = new Set(prev);
        if (wasFav) next.delete(n);
        else next.add(n);
        return next;
      });
      try {
        const res = await apiPostForm(
          endpoints.products.wishlistToggle.path,
          { product_id: n },
          { sessionId, timeoutMs: 8000 }
        );
        if (!res.ok) {
          // Revert on failure
          setIds((prev) => {
            const next = new Set(prev);
            if (wasFav) next.add(n);
            else next.delete(n);
            return next;
          });
          return wasFav;
        }
        return !wasFav;
      } catch {
        setIds((prev) => {
          const next = new Set(prev);
          if (wasFav) next.add(n);
          else next.delete(n);
          return next;
        });
        return wasFav;
      }
    },
    [ids, sessionId]
  );

  const value = useMemo<FavoritesContextValue>(
    () => ({ ids, count: ids.size, isFavorite, toggle, refresh }),
    [ids, isFavorite, toggle, refresh]
  );
  return <FavoritesContext.Provider value={value}>{children}</FavoritesContext.Provider>;
}

export function useFavorites() {
  return useContext(FavoritesContext);
}
