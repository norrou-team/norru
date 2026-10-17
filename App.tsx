import { StatusBar } from "expo-status-bar";

import AsyncStorage from "@react-native-async-storage/async-storage";
import React from "react";
import { AppState, Platform, StyleSheet, Text, View } from "react-native";
import { SafeAreaProvider } from "react-native-safe-area-context";

import RootTabs from "./src/navigation/RootTabs";
import ErrorBoundary from "./src/components/ErrorBoundary";
import { AuthProvider } from "./src/auth/AuthContext";
import { ThemeProvider } from "./src/context/ThemeContext";
import { I18nProvider } from "./src/context/I18nContext";
import { CurrencyProvider } from "./src/context/CurrencyContext";
import { CartProvider, useCart } from "./src/context/CartContext";
import { FavoritesProvider } from "./src/context/FavoritesContext";
import { CatalogSyncProvider } from "./src/context/CatalogSyncContext";
import { flushOfflineQueue } from "./src/utils/offlineQueue";
import OnboardingScreen from "./src/screens/onboarding/OnboardingScreen";

const ONBOARDING_KEY = "nouru.onboarding.v1";

function RootContent() {
  const { count, refresh } = useCart();
  return (
    <RootTabs
      cartCount={count}
      onAddToCart={() => { refresh(); }}
      onClearCart={() => { refresh(); }}
    />
  );
}

/** Présente l'app (3 écrans) au tout premier lancement, puis n'apparaît plus. */
function OnboardingGate({ children }: { children: React.ReactNode }) {
  const [state, setState] = React.useState<"loading" | "show" | "done">("loading");

  React.useEffect(() => {
    let cancelled = false;
    AsyncStorage.getItem(ONBOARDING_KEY)
      .then((v) => { if (!cancelled) setState(v === "done" ? "done" : "show"); })
      .catch(() => { if (!cancelled) setState("done"); });
    return () => { cancelled = true; };
  }, []);

  const finish = React.useCallback(() => {
    setState("done");
    void AsyncStorage.setItem(ONBOARDING_KEY, "done").catch(() => undefined);
  }, []);

  if (state === "loading") return <View style={styles.boot} />;
  if (state === "show") return <OnboardingScreen onDone={finish} />;
  return <>{children}</>;
}

function OfflineQueueRunner() {
  React.useEffect(() => {
    let running = false;
    const flush = async () => {
      if (running) return;
      running = true;
      try {
        await flushOfflineQueue();
      } finally {
        running = false;
      }
    };

    void flush();
    const interval = setInterval(() => { void flush(); }, 30_000);
    const subscription = AppState.addEventListener("change", (state) => {
      if (state === "active") void flush();
    });
    return () => {
      clearInterval(interval);
      subscription.remove();
    };
  }, []);

  return null;
}

export default function App() {
  return (
    <SafeAreaProvider>
      <ThemeProvider>
        <I18nProvider>
          <CurrencyProvider>
            <AuthProvider>
              <CartProvider>
                <FavoritesProvider>
                <CatalogSyncProvider>
                <ErrorBoundary>
                  <View style={styles.app}>
                    <OfflineQueueRunner />
                    {__DEV__ ? (
                      <View pointerEvents="none" style={styles.devBadge}>
                        <Text style={styles.devBadgeText}>{Platform.OS.toUpperCase()} DEV</Text>
                      </View>
                    ) : null}
                    <OnboardingGate>
                      <RootContent />
                    </OnboardingGate>
                    <StatusBar style="light" />
                  </View>
                </ErrorBoundary>
                </CatalogSyncProvider>
                </FavoritesProvider>
              </CartProvider>
            </AuthProvider>
          </CurrencyProvider>
        </I18nProvider>
      </ThemeProvider>
    </SafeAreaProvider>
  );
}

const styles = StyleSheet.create({
  app: { flex: 1 },
  boot: { flex: 1, backgroundColor: "#0B0B0D" },
  devBadge: {
    position: "absolute",
    top: 8,
    left: 8,
    zIndex: 9999,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 999,
    backgroundColor: "rgba(0,0,0,0.35)",
  },
  devBadgeText: { color: "#fff", fontWeight: "900", fontSize: 11 },
});
