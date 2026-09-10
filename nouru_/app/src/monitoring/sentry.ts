import Constants from "expo-constants";
import * as Sentry from "@sentry/react-native";

const env = (((globalThis as any).process || {}).env || {}) as Record<string, string | undefined>;

const dsn = (env.EXPO_PUBLIC_SENTRY_DSN || env.SENTRY_DSN || "").trim();
const appEnv = (env.EXPO_PUBLIC_APP_ENV || (__DEV__ ? "development" : "production")).trim().toLowerCase();
const release = `${Constants.expoConfig?.slug || "nouru"}@${Constants.expoConfig?.version || "1.0.0"}`;
const isEnabled = dsn !== "";

let sentryInitialized = false;

export function initSentry(): void {
  if (!isEnabled || sentryInitialized) return;

  Sentry.init({
    dsn,
    enabled: true,
    debug: __DEV__,
    sendDefaultPii: true,
    release,
    environment: appEnv || "development",
    tracesSampleRate: appEnv === "production" ? 0.2 : 1.0,
    enableLogs: true,
    attachScreenshot: false,
  });

  Sentry.setTag("runtime", __DEV__ ? "dev" : "release");
  Sentry.setTag("app_env", appEnv || "development");
  sentryInitialized = true;
}

export function sentryEnabled(): boolean {
  return isEnabled;
}

export function captureSentryException(error: unknown, context?: Record<string, unknown>): void {
  if (!sentryInitialized) return;
  Sentry.withScope((scope) => {
    if (context) scope.setContext("extra", context);
    if (error instanceof Error) {
      Sentry.captureException(error);
      return;
    }
    Sentry.captureMessage(typeof error === "string" ? error : "Unknown Sentry exception", "error");
  });
}

export function captureSentryMessage(message: string, context?: Record<string, unknown>): void {
  if (!sentryInitialized) return;
  Sentry.withScope((scope) => {
    if (context) scope.setContext("extra", context);
    Sentry.captureMessage(message, "info");
  });
}

export function triggerSentryTestEvent(): void {
  captureSentryException(new Error("NOURU Sentry test event"), { source: "manual_test" });
}

export { Sentry };