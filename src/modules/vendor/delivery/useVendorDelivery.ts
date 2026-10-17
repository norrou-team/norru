import AsyncStorage from "@react-native-async-storage/async-storage";
import React from "react";

import { useAuth } from "../../../auth/AuthContext";
import { fetchVendorDelivery } from "./api";
import type { VendorAdminResponse } from "./types";

type State = {
  data: VendorAdminResponse | null;
  loading: boolean;
  refreshing: boolean;
  error: string | null;
  fromCache: boolean;
  updatedAt: string | null;
};

const CACHE_VERSION = 1;

export function useVendorDelivery(pollMs = 12000) {
  const { sessionId, user } = useAuth();
  const boutiqueId = Number(user?.boutique_id) || null;
  const cacheKey = React.useMemo(
    () => `nouru.vendorDelivery.${CACHE_VERSION}.${boutiqueId ?? "auto"}`,
    [boutiqueId]
  );

  const [state, setState] = React.useState<State>({
    data: null,
    loading: true,
    refreshing: false,
    error: null,
    fromCache: false,
    updatedAt: null,
  });

  React.useEffect(() => {
    let alive = true;
    (async () => {
      try {
        const cached = await AsyncStorage.getItem(cacheKey);
        if (!alive || !cached) return;
        const parsed = JSON.parse(cached) as { data?: VendorAdminResponse; updatedAt?: string };
        if (parsed?.data) {
          setState((prev) => ({
            ...prev,
            data: parsed.data ?? null,
            loading: false,
            fromCache: true,
            updatedAt: parsed.updatedAt ?? null,
          }));
        }
      } catch {
        // Cache is best-effort only.
      }
    })();
    return () => {
      alive = false;
    };
  }, [cacheKey]);

  const refresh = React.useCallback(async (mode: "initial" | "manual" | "poll" = "manual") => {
    if (!sessionId) {
      setState({ data: null, loading: false, refreshing: false, error: null, fromCache: false, updatedAt: null });
      return;
    }

    setState((prev) => ({
      ...prev,
      loading: mode === "initial" && !prev.data,
      refreshing: mode === "manual",
      error: null,
    }));

    const res = await fetchVendorDelivery({ sessionId, boutiqueId, timeoutMs: 12000 });
    if (res.ok && res.data?.success) {
      const updatedAt = new Date().toISOString();
      setState({
        data: res.data,
        loading: false,
        refreshing: false,
        error: null,
        fromCache: false,
        updatedAt,
      });
      try {
        await AsyncStorage.setItem(cacheKey, JSON.stringify({ data: res.data, updatedAt }));
      } catch {
        // ignore storage failures
      }
      return;
    }

    setState((prev) => ({
      ...prev,
      loading: false,
      refreshing: false,
      error: res.ok ? (res.data?.error ?? "Erreur serveur") : res.error,
    }));
  }, [boutiqueId, cacheKey, sessionId]);

  React.useEffect(() => {
    void refresh("initial");
  }, [refresh]);

  React.useEffect(() => {
    if (!sessionId || pollMs <= 0) return;
    const timer = setInterval(() => {
      void refresh("poll");
    }, Math.max(5000, pollMs));
    return () => clearInterval(timer);
  }, [pollMs, refresh, sessionId]);

  return {
    ...state,
    boutiqueId,
    refresh: () => refresh("manual"),
  };
}
