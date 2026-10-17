import AsyncStorage from "@react-native-async-storage/async-storage";

import { apiPostJson } from "../api/http";

export type OfflineQueueTask = {
  id: string;
  endpoint: string;
  payload: Record<string, unknown>;
  sessionId?: string | null;
  createdAt: string;
  attempts: number;
  maxAttempts: number;
  nextAttemptAt?: number;
  lastError?: string;
};

export type OfflineQueueStatus = {
  total: number;
  ready: number;
  blocked: number;
  nextRetryAt: number | null;
  lowData: boolean;
};

const QUEUE_KEY = "nouru.offline.queue.v1";
const LOW_DATA_KEY = "nouru.lowData.enabled";

function taskId() {
  return "q_" + Date.now().toString(36) + "_" + Math.random().toString(36).slice(2, 8);
}

export async function isLowDataModeEnabled(): Promise<boolean> {
  return (await AsyncStorage.getItem(LOW_DATA_KEY)) === "1";
}

export async function setLowDataModeEnabled(enabled: boolean): Promise<void> {
  await AsyncStorage.setItem(LOW_DATA_KEY, enabled ? "1" : "0");
}

export async function listOfflineQueue(): Promise<OfflineQueueTask[]> {
  try {
    const raw = await AsyncStorage.getItem(QUEUE_KEY);
    const parsed = raw ? JSON.parse(raw) : [];
    return Array.isArray(parsed) ? parsed : [];
  } catch {
    return [];
  }
}

async function saveOfflineQueue(tasks: OfflineQueueTask[]) {
  await AsyncStorage.setItem(QUEUE_KEY, JSON.stringify(tasks.slice(-500)));
}

export async function enqueueOfflineTask(task: Omit<OfflineQueueTask, "id" | "createdAt" | "attempts" | "maxAttempts"> & { maxAttempts?: number }): Promise<OfflineQueueTask> {
  const next: OfflineQueueTask = {
    id: taskId(),
    endpoint: task.endpoint,
    payload: task.payload,
    sessionId: task.sessionId,
    createdAt: new Date().toISOString(),
    attempts: 0,
    maxAttempts: task.maxAttempts ?? 6,
    nextAttemptAt: Date.now(),
  };
  const queue = await listOfflineQueue();
  const duplicate = queue.find((item) =>
    item.endpoint === next.endpoint
    && item.sessionId === next.sessionId
    && JSON.stringify(item.payload) === JSON.stringify(next.payload)
    && item.lastError !== "permanent"
  );
  if (duplicate) return duplicate;
  queue.push(next);
  await saveOfflineQueue(queue);
  return next;
}

export async function offlineQueueStatus(): Promise<OfflineQueueStatus> {
  const queue = await listOfflineQueue();
  const now = Date.now();
  const ready = queue.filter((task) => (task.nextAttemptAt ?? 0) <= now && task.lastError !== "permanent").length;
  const blocked = queue.filter((task) => task.lastError === "permanent" || (task.nextAttemptAt ?? 0) === Number.MAX_SAFE_INTEGER).length;
  const retries = queue
    .map((task) => task.nextAttemptAt ?? 0)
    .filter((value) => value > now && value < Number.MAX_SAFE_INTEGER)
    .sort((a, b) => a - b);
  return { total: queue.length, ready, blocked, nextRetryAt: retries[0] ?? null, lowData: await isLowDataModeEnabled() };
}

export async function clearBlockedOfflineTasks(): Promise<number> {
  const queue = await listOfflineQueue();
  const kept = queue.filter((task) => task.lastError !== "permanent" && (task.nextAttemptAt ?? 0) !== Number.MAX_SAFE_INTEGER);
  await saveOfflineQueue(kept);
  return queue.length - kept.length;
}

export async function flushOfflineQueue(): Promise<{ sent: number; remaining: number; blocked: number }> {
  const queue = await listOfflineQueue();
  const remaining: OfflineQueueTask[] = [];
  let blocked = 0;
  let sent = 0;
  for (const task of queue) {
    if ((task.nextAttemptAt ?? 0) > Date.now()) {
      remaining.push(task);
      continue;
    }
    const res = await apiPostJson(task.endpoint, task.payload, { sessionId: task.sessionId || undefined, timeoutMs: 9000, allowQueue: false });
    if (res.ok) {
      sent += 1;
    } else {
      const attempts = task.attempts + 1;
      const isNetworkFailure = /network|request failed|timeout|delai|offline|verifiez l.url/i.test(String(res.error || ""));
      if (!isNetworkFailure) {
        remaining.push({ ...task, attempts, lastError: String(res.error || "permanent"), nextAttemptAt: Number.MAX_SAFE_INTEGER });
        blocked += 1;
      } else {
        remaining.push({
          ...task,
          attempts,
          lastError: String(res.error || "Erreur reseau"),
          nextAttemptAt: Date.now() + Math.min(30 * 60 * 1000, 1000 * (2 ** Math.min(attempts, 10))),
        });
      }
    }
  }
  await saveOfflineQueue(remaining);
  return { sent, remaining: remaining.length, blocked };
}

export async function postWithOfflineQueue<T>(endpoint: string, payload: Record<string, unknown>, options: { sessionId?: string | null; timeoutMs?: number } = {}) {
  const res = await apiPostJson<T>(endpoint, payload, { sessionId: options.sessionId || undefined, timeoutMs: options.timeoutMs ?? 9000 });
  return res;
}