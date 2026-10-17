import AsyncStorage from "@react-native-async-storage/async-storage";
import React from "react";

import { useAuth } from "../auth/AuthContext";
import {
  fetchVendorAdminSection,
  type VendorAdminResponse,
  type VendorAdminSection,
} from "../api/vendorAdmin";

type State = {
  data: VendorAdminResponse | null;
  loading: boolean;
  refreshing: boolean;
  error: string | null;
  fromCache: boolean;
  updatedAt: string | null;
};

const CACHE_VERSION = 1;

export function useVendorAdminSection(section: VendorAdminSection, pollMs = 12000) {
  const { sessionId, user } = useAuth();
  const boutiqueId = Number(user?.boutique_id) || null;
  const cacheKey = React.useMemo(
    () => `nouru.vendorAdmin.${CACHE_VERSION}.${section}.${boutiqueId ?? "auto"}`,
    [boutiqueId, section]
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

    const res = await fetchVendorAdminSection(section, { sessionId, boutiqueId, timeoutMs: 12000 });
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
  }, [boutiqueId, cacheKey, section, sessionId]);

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
