import { StatusBar } from "expo-status-bar";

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
import { flushOfflineQueue } from "./src/utils/offlineQueue";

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
                <ErrorBoundary>
                  <View style={styles.app}>
                    <OfflineQueueRunner />
                    {__DEV__ ? (
                      <View pointerEvents="none" style={styles.devBadge}>
                        <Text style={styles.devBadgeText}>{Platform.OS.toUpperCase()} DEV</Text>
                      </View>
                    ) : null}
                    <RootContent />
                    <StatusBar style="light" />
                  </View>
                </ErrorBoundary>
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
