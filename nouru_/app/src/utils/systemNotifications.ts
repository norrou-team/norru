import { Linking, Platform } from "react-native";
import Constants from "expo-constants";
import * as Notifications from "expo-notifications";
import { apiPostJson } from "../api/http";

type NotifyPayload = {
  title: string;
  body: string;
  data?: Record<string, unknown>;
};

let initialized = false;
let responseListener: Notifications.EventSubscription | null = null;
const recentSignatures = new Map<string, number>();
const DEDUPE_MS = 30_000;

function buildSignature(payload: NotifyPayload) {
  return [payload.title, payload.body, JSON.stringify(payload.data ?? {})].join("|");
}

function canSend(payload: NotifyPayload) {
  const now = Date.now();
  const signature = buildSignature(payload);
  const last = recentSignatures.get(signature) ?? 0;
  if (now - last < DEDUPE_MS) {
    return false;
  }
  recentSignatures.set(signature, now);

  // Keep memory bounded.
  if (recentSignatures.size > 120) {
    for (const [key, ts] of recentSignatures.entries()) {
      if (now - ts > DEDUPE_MS * 4) {
        recentSignatures.delete(key);
      }
    }
  }

  return true;
}

export async function initSystemNotifications() {
  if (initialized) return;

  Notifications.setNotificationHandler({
    handleNotification: async () => ({
      shouldShowBanner: true,
      shouldShowList: true,
      shouldPlaySound: true,
      shouldSetBadge: true,
    }),
  });

  if (Platform.OS === "android") {
    await Notifications.setNotificationChannelAsync("default", {
      name: "General",
      importance: Notifications.AndroidImportance.HIGH,
      sound: "default",
      vibrationPattern: [0, 250, 140, 250],
      lockscreenVisibility: Notifications.AndroidNotificationVisibility.PUBLIC,
    });
  }

  const settings = await Notifications.getPermissionsAsync();
  if (!settings.granted) {
    await Notifications.requestPermissionsAsync();
  }
  await Notifications.setBadgeCountAsync(0).catch(() => undefined);

  if (!responseListener) {
    responseListener = Notifications.addNotificationResponseReceivedListener((response) => {
      const data = response.notification.request.content.data ?? {};
      const target = String((data as any).deepLink || (data as any).url || "");
      if (/^(nouru|https?):\/\//i.test(target)) {
        void Linking.openURL(target).catch(() => undefined);
      }
    });
  }

  initialized = true;
}

export async function pushSystemNotification(payload: NotifyPayload) {
  if (!canSend(payload)) return;
  await Notifications.scheduleNotificationAsync({
    content: {
      title: payload.title,
      body: payload.body,
      sound: "default",
      data: payload.data ?? {},
      priority: Notifications.AndroidNotificationPriority.HIGH,
    },
    trigger: null,
  });
}

export async function registerRemotePushToken(sessionId: string | null | undefined) {
  if (!sessionId || Platform.OS === "web") return;
  if (Platform.OS === "android" && Constants.appOwnership === "expo") return;
  try {
    await initSystemNotifications();
    const projectId =
      (Constants as any)?.expoConfig?.extra?.eas?.projectId ||
      (Constants as any)?.easConfig?.projectId ||
      undefined;
    const tokenRes = await Notifications.getExpoPushTokenAsync(projectId ? { projectId } : undefined);
    const token = String(tokenRes?.data ?? "").trim();
    if (!token) return;
    await apiPostJson("/nouru_/app/api_php/api_save_push_token.php", { token }, { sessionId, timeoutMs: 6000 });
  } catch {
    // ignore push registration failures
  }
}
