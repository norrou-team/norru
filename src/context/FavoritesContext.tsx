import React, { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState } from "react";

import { apiGetJson, apiPostForm } from "../api/http";
import { endpoints } from "../api/endpoints";
import { useAuth } from "../auth/AuthContext";

type FavoriteResult = { ok: boolean; favorite: boolean; reason?: "login" | "error"; message?: string };

type FavoritesContextValue = {
  ids: Set<number>;
  count: number;
  isFavorite: (id: number | string | null | undefined) => boolean;
  /** Bascule l'état d'un favori. Retourne le nouvel état (true = en favori). */
  toggle: (id: number | string | null | undefined) => Promise<boolean>;
  /** Fixe explicitement l'état (idempotent) et indique si l'opération a réussi. */
  setFavorite: (id: number | string | null | undefined, wanted: boolean) => Promise<FavoriteResult>;
  /** Retire un produit des favoris. */
  remove: (id: number | string | null | undefined) => Promise<FavoriteResult>;
  refresh: () => Promise<void>;
};

const FavoritesContext = createContext<FavoritesContextValue>({
  ids: new Set(),
  count: 0,
  isFavorite: () => false,
  toggle: async () => false,
  setFavorite: async () => ({ ok: false, favorite: false }),
  remove: async () => ({ ok: false, favorite: false }),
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
  const idsRef = useRef<Set<number>>(ids);
  idsRef.current = ids;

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

  const setFavorite = useCallback(
    async (id: number | string | null | undefined, wanted: boolean): Promise<FavoriteResult> => {
      const n = toNumericId(id);
      if (n === null) return { ok: false, favorite: false, reason: "error", message: "Produit invalide." };
      const previous = idsRef.current.has(n);
      // Mise à jour immédiate (optimiste), annulée si le serveur refuse
      setIds((prev) => {
        const next = new Set(prev);
        if (wanted) next.add(n);
        else next.delete(n);
        return next;
      });
      const revert = () =>
        setIds((prev) => {
          const next = new Set(prev);
          if (previous) next.add(n);
          else next.delete(n);
          return next;
        });
      try {
        const res = await apiPostForm<{ status?: string; action?: string; message?: string }>(
          endpoints.products.wishlistToggle.path,
          { product_id: n, action: wanted ? "add" : "remove" },
          { sessionId, timeoutMs: 8000 }
        );
        if (!res.ok) {
          revert();
          return { ok: false, favorite: previous, reason: "error", message: "Connexion impossible. Réessayez." };
        }
        const status = res.data?.status;
        if (status === "login") {
          revert();
          return { ok: false, favorite: previous, reason: "login", message: "Connectez-vous pour gérer vos favoris." };
        }
        if (status !== "success") {
          revert();
          return { ok: false, favorite: previous, reason: "error", message: res.data?.message || "Action impossible pour le moment." };
        }
        return { ok: true, favorite: res.data?.action ? res.data.action === "added" : wanted };
      } catch {
        revert();
        return { ok: false, favorite: previous, reason: "error", message: "Connexion impossible. Réessayez." };
      }
    },
    [sessionId]
  );

  const toggle = useCallback(
    async (id: number | string | null | undefined) => {
      const n = toNumericId(id);
      if (n === null) return false;
      const wanted = !idsRef.current.has(n);
      const result = await setFavorite(n, wanted);
      return result.ok ? result.favorite : !wanted;
    },
    [setFavorite]
  );

  const remove = useCallback((id: number | string | null | undefined) => setFavorite(id, false), [setFavorite]);

  const value = useMemo<FavoritesContextValue>(
    () => ({ ids, count: ids.size, isFavorite, toggle, setFavorite, remove, refresh }),
    [ids, isFavorite, toggle, setFavorite, remove, refresh]
  );
  return <FavoritesContext.Provider value={value}>{children}</FavoritesContext.Provider>;
}

export function useFavorites() {
  return useContext(FavoritesContext);
}
