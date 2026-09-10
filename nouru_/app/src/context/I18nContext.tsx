import AsyncStorage from "@react-native-async-storage/async-storage";
import React, { createContext, useCallback, useContext, useEffect, useMemo, useState } from "react";

import { languageMeta, type LanguageCode, translations } from "../i18n/translations";

type I18nContextValue = {
  language: LanguageCode;
  ready: boolean;
  setLanguage: (lang: LanguageCode) => void;
  t: (key: string, params?: Record<string, string | number>) => string;
  languageLabel: string;
};

const I18nContext = createContext<I18nContextValue | undefined>(undefined);

const STORAGE_KEY = "nouru.language";
const DEFAULT_LANG: LanguageCode = "fr";
const SECONDARY_FALLBACK_LANG: LanguageCode = "en";

function formatParams(template: string, params?: Record<string, string | number>) {
  if (!params) return template;
  return Object.keys(params).reduce((acc, k) => acc.replaceAll(`{${k}}`, String(params[k])), template);
}

export function I18nProvider({ children }: { children: React.ReactNode }) {
  const [language, setLanguageState] = useState<LanguageCode>(DEFAULT_LANG);
  const [ready, setReady] = useState(false);

  useEffect(() => {
    let cancelled = false;
    (async () => {
      try {
        const stored = await AsyncStorage.getItem(STORAGE_KEY);
        if (!cancelled && stored && (stored in translations)) {
          setLanguageState(stored as LanguageCode);
        }
      } catch {
        // ignore
      } finally {
        if (!cancelled) setReady(true);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, []);

  const setLanguage = useCallback((lang: LanguageCode) => {
    setLanguageState(lang);
    void AsyncStorage.setItem(STORAGE_KEY, lang).catch(() => undefined);
  }, []);

  const t = useCallback(
    (key: string, params?: Record<string, string | number>) => {
      const dict = translations[language] ?? translations[DEFAULT_LANG];
      const base = dict[key] ?? translations[SECONDARY_FALLBACK_LANG][key] ?? translations[DEFAULT_LANG][key] ?? key;
      return formatParams(base, params);
    },
    [language]
  );

  const languageLabel = useMemo(() => languageMeta[language]?.short ?? language.toUpperCase(), [language]);

  const value = useMemo<I18nContextValue>(
    () => ({ language, ready, setLanguage, t, languageLabel }),
    [language, ready, setLanguage, t, languageLabel]
  );

  return <I18nContext.Provider value={value}>{children}</I18nContext.Provider>;
}

export function useI18n() {
  const ctx = useContext(I18nContext);
  if (!ctx) throw new Error("useI18n must be used within I18nProvider");
  return ctx;
}
