import AsyncStorage from "@react-native-async-storage/async-storage";
import React, { createContext, useCallback, useContext, useEffect, useMemo, useState } from "react";

export type DisplayCurrency = "USD" | "EUR" | "CDF";

export const DISPLAY_CURRENCY_OPTIONS: Array<{ code: DisplayCurrency; label: string }> = [
  { code: "USD", label: "Dollar" },
  { code: "EUR", label: "Euro" },
  { code: "CDF", label: "Franc" },
];

const STORAGE_KEY = "nouru.currency";

// Rates are expressed as "1 USD = X currency" and can be updated when market changes.
const FX_RATES_FROM_USD: Record<DisplayCurrency, number> = {
  USD: 1,
  EUR: 0.92,
  CDF: 2850,
};

export function detectInitialCurrency(): DisplayCurrency {
  try {
    const locale = Intl.DateTimeFormat().resolvedOptions().locale.toLowerCase();
    if (locale.includes("-cd")) return "CDF";
    if (locale.includes("-fr") || locale.includes("-be") || locale.includes("-de") || locale.includes("-it") || locale.includes("-es")) {
      return "EUR";
    }
  } catch {
    // Ignore locale parsing failures and keep the fallback.
  }
  return "USD";
}

export function parseMoneyAmount(raw: string | number) {
  if (typeof raw === "number") return raw;
  const cleaned = (raw || "").replace(/\s/g, "").replace(/,/g, ".");
  const match = cleaned.match(/[-+]?\d*\.?\d+/);
  if (!match) return NaN;
  return Number(match[0]);
}

export function detectPriceCurrency(raw: string): DisplayCurrency {
  const lower = (raw || "").toLowerCase();
  if (lower.includes("€") || lower.includes("eur")) return "EUR";
  if (lower.includes("fc") || lower.includes("cdf") || lower.includes("fcfa") || lower.includes("xaf")) return "CDF";
  return "USD";
}

export function toUsdAmount(raw: string | number, sourceCurrency?: DisplayCurrency) {
  const amount = parseMoneyAmount(raw);
  if (!Number.isFinite(amount)) return NaN;
  const source = sourceCurrency ?? (typeof raw === "string" ? detectPriceCurrency(raw) : "USD");
  return amount / FX_RATES_FROM_USD[source];
}

export function convertCurrencyAmount(raw: string | number, sourceCurrency: DisplayCurrency, targetCurrency: DisplayCurrency) {
  const usdAmount = toUsdAmount(raw, sourceCurrency);
  if (!Number.isFinite(usdAmount)) return 0;
  return usdAmount * FX_RATES_FROM_USD[targetCurrency];
}

export function formatInCurrency(usdAmount: number, currency: DisplayCurrency) {
  if (!Number.isFinite(usdAmount)) return "-";
  const converted = usdAmount * FX_RATES_FROM_USD[currency];
  return new Intl.NumberFormat("fr-FR", {
    style: "currency",
    currency,
    currencyDisplay: "code",
    maximumFractionDigits: currency === "CDF" ? 0 : 2,
  }).format(converted);
}

type CurrencyContextValue = {
  displayCurrency: DisplayCurrency;
  setDisplayCurrency: (currency: DisplayCurrency) => void;
  formatPriceFromRaw: (raw: string | number, sourceCurrency?: DisplayCurrency) => string;
  formatPriceFromUsd: (usdAmount: number) => string;
};

const CurrencyContext = createContext<CurrencyContextValue | undefined>(undefined);

export function CurrencyProvider({ children }: { children: React.ReactNode }) {
  const [displayCurrency, setDisplayCurrencyState] = useState<DisplayCurrency>(detectInitialCurrency());

  useEffect(() => {
    let cancelled = false;

    (async () => {
      try {
        const stored = await AsyncStorage.getItem(STORAGE_KEY);
        if (!cancelled && stored && ["USD", "EUR", "CDF"].includes(stored)) {
          setDisplayCurrencyState(stored as DisplayCurrency);
        }
      } catch {
        // Ignore storage read failures.
      }
    })();

    return () => {
      cancelled = true;
    };
  }, []);

  const setDisplayCurrency = useCallback((currency: DisplayCurrency) => {
    setDisplayCurrencyState(currency);
    void AsyncStorage.setItem(STORAGE_KEY, currency).catch(() => undefined);
  }, []);

  const formatPriceFromRaw = useCallback(
    (raw: string | number, sourceCurrency?: DisplayCurrency) => formatInCurrency(toUsdAmount(raw, sourceCurrency), displayCurrency),
    [displayCurrency]
  );

  const formatPriceFromUsd = useCallback(
    (usdAmount: number) => formatInCurrency(usdAmount, displayCurrency),
    [displayCurrency]
  );

  const value = useMemo<CurrencyContextValue>(
    () => ({ displayCurrency, setDisplayCurrency, formatPriceFromRaw, formatPriceFromUsd }),
    [displayCurrency, formatPriceFromRaw, formatPriceFromUsd, setDisplayCurrency]
  );

  return <CurrencyContext.Provider value={value}>{children}</CurrencyContext.Provider>;
}

export function useCurrency() {
  const context = useContext(CurrencyContext);
  if (!context) throw new Error("useCurrency must be used within CurrencyProvider");
  return context;
}
