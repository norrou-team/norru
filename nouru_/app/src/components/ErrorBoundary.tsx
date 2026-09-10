import React from "react";
import { Pressable, ScrollView, StyleSheet, Text, View } from "react-native";

import { captureSentryException, captureSentryMessage, sentryEnabled, triggerSentryTestEvent } from "../monitoring/sentry";
import { colors } from "../theme/colors";

type Props = {
  children: React.ReactNode;
};

type State = {
  error: Error | null;
  info: React.ErrorInfo | null;
};

export default class ErrorBoundary extends React.Component<Props, State> {
  state: State = { error: null, info: null };

  static getDerivedStateFromError(error: Error) {
    return { error, info: null };
  }

  componentDidCatch(error: Error, info: React.ErrorInfo) {
    captureSentryException(error, { componentStack: info.componentStack || "" });
    this.setState({ error, info });
  }

  reset = () => {
    this.setState({ error: null, info: null });
  };

  render() {
    const { error, info } = this.state;

    if (!error) return this.props.children;

    return (
      <View style={styles.safe}>
        <ScrollView contentContainerStyle={styles.content}>
          <Text style={styles.title}>Erreur runtime (dev)</Text>
          <Text style={styles.subtitle}>
            L’app a crashé côté JavaScript. Copie ce message + stack pour corriger.
          </Text>

          <View style={styles.card}>
            <Text selectable style={styles.mono}>
              {String(error?.name || "Error")}: {String(error?.message || "")}
            </Text>
            {info?.componentStack ? (
              <Text selectable style={styles.monoSecondary}>
                {info.componentStack.trim()}
              </Text>
            ) : null}
          </View>

          <Pressable accessibilityRole="button" onPress={this.reset} style={styles.btn}>
            <Text style={styles.btnText}>Réessayer</Text>
          </Pressable>

          {__DEV__ && sentryEnabled() ? (
            <Pressable
              accessibilityRole="button"
              onPress={() => {
                captureSentryMessage("NOURU ErrorBoundary manual message", { source: "error_boundary_dev_button" });
                triggerSentryTestEvent();
              }}
              style={[styles.btn, styles.secondaryBtn]}
            >
              <Text style={styles.btnText}>Envoyer un test Sentry</Text>
            </Pressable>
          ) : null}
        </ScrollView>
      </View>
    );
  }
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: colors.bg },
  content: { padding: 16, gap: 12 },
  title: { fontSize: 18, fontWeight: "900", color: colors.text },
  subtitle: { fontSize: 13, fontWeight: "700", color: colors.textMuted },
  card: {
    borderRadius: 14,
    borderWidth: 1,
    borderColor: colors.border,
    backgroundColor: colors.surface,
    padding: 12,
    gap: 10,
  },
  mono: { fontFamily: "monospace", fontSize: 12, color: colors.text, fontWeight: "800" },
  monoSecondary: { fontFamily: "monospace", fontSize: 11, color: colors.textMuted, fontWeight: "700" },
  btn: {
    marginTop: 8,
    alignSelf: "flex-start",
    paddingHorizontal: 14,
    paddingVertical: 10,
    borderRadius: 12,
    backgroundColor: colors.primary,
  },
  btnText: { color: colors.textOnDark, fontWeight: "900" },
  secondaryBtn: {
    backgroundColor: "#0f766e",
  },
});
