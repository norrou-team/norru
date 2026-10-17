import AsyncStorage from "@react-native-async-storage/async-storage";
import { Platform } from "react-native";
import { apiUrls, isApiServerDown, markApiServerDown, rememberWorkingApiUrl } from "../config/api";
import { getRuntimeAuth, runRuntimeRefreshHandler } from "../auth/authSessionRuntime";

export type ApiResult<T> =
  | { ok: true; data: T }
  | { ok: false; error: string; status?: number; debug?: { attempts: string[] } };

type ApiCacheMode = "network-first" | "cache-first" | "stale-if-error";

export type ApiOptions = {
  sessionId?: string | null;
  jwt?: string | null;
  deviceId?: string | null;
  deviceName?: string | null;
  timeoutMs?: number;
  allowAuthReplay?: boolean;
  cacheKey?: string;
  cacheTtlMs?: number;
  staleTtlMs?: number;
  cacheMode?: ApiCacheMode;
  allowQueue?: boolean;
};

const DEFAULT_TIMEOUT_MS = 3500;
// Les adresses de secours ne doivent jamais faire attendre : seule la première garde le délai complet.
const FALLBACK_TIMEOUT_MS = 2500;
const attemptTimeout = (index: number, timeoutMs: number) => (index === 0 ? timeoutMs : Math.min(timeoutMs, FALLBACK_TIMEOUT_MS));
// Requêtes de lecture/suivi : inutile de les rejouer plus tard.
const NEVER_QUEUE = /api_live_commerce|livekit|fetch_|notification|presence|ping|viewer|cart_list|_list\.php|get_|search|home|feed/i;
const API_CACHE_PREFIX = "nouru.api.cache.v1:";
const LOW_DATA_STORAGE_KEY = "nouru.lowData.enabled";
type ApiCacheEnvelope<T> = { savedAt: number; data: T };

function apiCacheStorageKey(key: string) {
  return `${API_CACHE_PREFIX}${key}`;
}

async function readApiCache<T>(key?: string, maxAgeMs?: number): Promise<ApiCacheEnvelope<T> | null> {
  if (!key) return null;
  try {
    const raw = await AsyncStorage.getItem(apiCacheStorageKey(key));
    if (!raw) return null;
    const parsed = JSON.parse(raw) as Partial<ApiCacheEnvelope<T>>;
    if (!parsed || typeof parsed.savedAt !== "number" || parsed.data === undefined) return null;
    if (typeof maxAgeMs === "number" && maxAgeMs > 0 && Date.now() - parsed.savedAt > maxAgeMs) return null;
    return parsed as ApiCacheEnvelope<T>;
  } catch {
    return null;
  }
}

/** Dernière réponse gardée pour cette clé (affichage immédiat pendant que l'écran se met à jour). */
export async function peekApiCache<T>(key: string, maxAgeMs?: number): Promise<T | null> {
  const cached = await readApiCache<T>(key, maxAgeMs);
  return cached ? cached.data : null;
}

async function writeApiCache<T>(key: string | undefined, data: T) {
  if (!key) return;
  try {
    await AsyncStorage.setItem(apiCacheStorageKey(key), JSON.stringify({ savedAt: Date.now(), data }));
  } catch {
    // Le cache ne doit jamais casser une requete API.
  }
}

async function isLowDataModeEnabled() {
  try {
    return (await AsyncStorage.getItem(LOW_DATA_STORAGE_KEY)) === "1";
  } catch {
    return false;
  }
}

async function cachedErrorFallback<T>(opts?: ApiOptions): Promise<ApiResult<T> | null> {
  if (!opts?.cacheKey) return null;
  const staleMs = Math.max(opts.cacheTtlMs ?? 0, opts.staleTtlMs ?? 0);
  const cached = await readApiCache<T>(opts.cacheKey, staleMs || undefined);
  return cached ? { ok: true, data: cached.data } : null;
}

function resolvedAuth(opts?: ApiOptions) {
  const runtime = getRuntimeAuth();
  return {
    sessionId: opts?.sessionId ?? runtime.sessionId ?? null,
    jwt: opts?.jwt ?? runtime.jwt ?? null,
    refreshToken: runtime.refreshToken ?? null,
    deviceId: opts?.deviceId ?? runtime.deviceId ?? null,
    deviceName: opts?.deviceName ?? runtime.deviceName ?? Platform.OS,
  };
}

async function fetchWithTimeout(input: RequestInfo | URL, init: RequestInit, timeoutMs: number) {
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), timeoutMs);
  try {
    return await fetch(input, { ...init, signal: controller.signal });
  } finally {
    clearTimeout(timer);
  }
}

async function fetchJsonWithFallback<T>(
  method: "GET" | "POST",
  path: string,
  body: unknown,
  opts?: ApiOptions,
  replayAttempted = false
): Promise<ApiResult<T>> {
  const lowData = method === "GET" ? await isLowDataModeEnabled() : false;
  if (method === "GET" && opts?.cacheKey && (opts.cacheMode === "cache-first" || lowData)) {
    const cached = await readApiCache<T>(opts.cacheKey, lowData ? Math.max(opts.cacheTtlMs ?? 0, 24 * 60 * 60 * 1000) : opts.cacheTtlMs);
    if (cached) return { ok: true, data: cached.data };
  }

  const down = isApiServerDown();
  const urls = down ? [] : apiUrls(path);
  let lastNetworkError = down ? "Delai depasse : serveur injoignable" : "Erreur rereseau";
  const timeoutMs = Math.max(1000, opts?.timeoutMs ?? (lowData ? 5000 : DEFAULT_TIMEOUT_MS));
  const attempts: string[] = [];
  const auth = resolvedAuth(opts);

  for (const [urlIndex, url] of urls.entries()) {
    attempts.push(url);
    try {
      const res = await fetchWithTimeout(
        url,
        {
        method,
        headers: {
          ...(method === "POST" ? { "Content-Type": "application/json" } : {}),
          ...(auth.sessionId ? { "X-Session-Id": auth.sessionId } : {}),
          ...(auth.jwt ? { Authorization: `Bearer ${auth.jwt}` } : {}),
          ...(auth.deviceId ? { "X-Device-Id": auth.deviceId } : {}),
          ...(auth.deviceName ? { "X-Device-Name": auth.deviceName } : {}),
        },
        ...(method === "POST" ? { body: JSON.stringify(body ?? {}) } : {}),
        // On web, many local PHP servers respond with ACAO=*; omit credentials to avoid CORS blocking.
        credentials: Platform.OS === "web" ? "omit" : "include",
        },
        attemptTimeout(urlIndex, timeoutMs)
      );

      const status = res.status;
      rememberWorkingApiUrl(url, path);
      const text = await res.text();
      let json: any = null;
      try {
        json = text ? JSON.parse(text) : null;
      } catch {
        json = null;
      }

      if (status === 401 && !replayAttempted && opts?.allowAuthReplay !== false && auth.refreshToken) {
        const refreshed = await runRuntimeRefreshHandler();
        if (refreshed.ok) {
          return fetchJsonWithFallback<T>(method, path, body, opts, true);
        }
      }

      if (!res.ok) {
        // If one candidate points to a wrong host/path (often HTML 404), try next candidate.
        const looksLikeHtml = typeof text === "string" && /<html|<!doctype/i.test(text);
        if ((status === 404 || status === 502 || status === 503) && looksLikeHtml) {
          continue;
        }
        if (status >= 500) {
          const fallback = await cachedErrorFallback<T>(opts);
          if (fallback) return fallback;
        }
        return { ok: false, error: json?.error || `HTTP ${status}`, status };
      }

      if (method === "GET" && opts?.cacheKey) {
        await writeApiCache<T>(opts.cacheKey, json as T);
      }
      return { ok: true, data: json as T };
    } catch (e: any) {
      lastNetworkError = e?.name === "AbortError" ? "Delai depasse" : e?.message || "Erreur rereseau";
      if (__DEV__) console.warn(`[api] ${method} ${url} failed: ${lastNetworkError}`);
      continue;
    }
  }

  const fallback = method === "GET" ? await cachedErrorFallback<T>(opts) : null;
  if (fallback) return fallback;

  if (attempts.length > 0 && /network|request failed|delai|timeout|offline|verifiez l.url/i.test(lastNetworkError)) markApiServerDown();

  if (method === "POST" && opts?.allowQueue !== false && !NEVER_QUEUE.test(path) && /network|request failed|delai|timeout|offline|verifiez l.url/i.test(lastNetworkError)) {
    try {
      const { enqueueOfflineTask } = await import("../utils/offlineQueue");
      await enqueueOfflineTask({
        endpoint: path,
        payload: (body && typeof body === "object" ? body : { value: body }) as Record<string, unknown>,
        sessionId: resolvedAuth(opts).sessionId,
      });
    } catch {
      // Une panne de stockage ne doit pas masquer l'erreur réreseau originale.
    }
  }

  // Keep the final error concise for users while still actionable.
  return { ok: false, error: `${lastNetworkError} (verifiez l'URL API / rereseau)`, debug: { attempts } };
}

export async function apiPostJson<T>(
  path: string,
  body: unknown,
  opts?: ApiOptions
): Promise<ApiResult<T>> {
  return fetchJsonWithFallback<T>("POST", path, body, opts);
}

export async function apiGetJson<T>(
  path: string,
  opts?: ApiOptions
): Promise<ApiResult<T>> {
  return fetchJsonWithFallback<T>("GET", path, null, opts);
}

export async function apiPostForm<T>(
  path: string,
  fields: Record<string, string | number | boolean | null | undefined>,
  opts?: ApiOptions,
  replayAttempted = false
): Promise<ApiResult<T>> {
  const urls = isApiServerDown() ? [] : apiUrls(path);
  const timeoutMs = Math.max(1000, opts?.timeoutMs ?? DEFAULT_TIMEOUT_MS);
  const params = new URLSearchParams();
  for (const [k, v] of Object.entries(fields)) {
    if (v === undefined || v === null) continue;
    params.append(k, String(v));
  }
  const bodyStr = params.toString();
  let lastNetworkError = "Erreur rereseau";
  const attempts: string[] = [];
  const auth = resolvedAuth(opts);
  for (const [urlIndex, url] of urls.entries()) {
    attempts.push(url);
    try {
      const res = await fetchWithTimeout(
        url,
        {
          method: "POST",
          headers: {
            "Content-Type": "application/x-www-form-urlencoded",
            ...(auth.sessionId ? { "X-Session-Id": auth.sessionId } : {}),
            ...(auth.jwt ? { Authorization: `Bearer ${auth.jwt}` } : {}),
            ...(auth.deviceId ? { "X-Device-Id": auth.deviceId } : {}),
            ...(auth.deviceName ? { "X-Device-Name": auth.deviceName } : {}),
          },
          body: bodyStr,
          credentials: Platform.OS === "web" ? "omit" : "include",
        },
        attemptTimeout(urlIndex, timeoutMs)
      );
      const status = res.status;
      rememberWorkingApiUrl(url, path);
      const text = await res.text();
      let json: any = null;
      try { json = text ? JSON.parse(text) : null; } catch { json = null; }
      if (status === 401 && !replayAttempted && opts?.allowAuthReplay !== false && auth.refreshToken) {
        const refreshed = await runRuntimeRefreshHandler();
        if (refreshed.ok) return apiPostForm<T>(path, fields, opts, true);
      }
      if (!res.ok) {
        const looksLikeHtml = typeof text === "string" && /<html|<!doctype/i.test(text);
        if ((status === 404 || status === 502 || status === 503) && looksLikeHtml) continue;
        if (status >= 500) {
          const fallback = await cachedErrorFallback<T>(opts);
          if (fallback) return fallback;
        }
        return { ok: false, error: json?.error || `HTTP ${status}`, status };
      }

      return { ok: true, data: json as T };
    } catch (e: any) {
      lastNetworkError = e?.name === "AbortError" ? "Delai depasse" : e?.message || "Erreur rereseau";
      if (__DEV__) console.warn(`[api] POST ${url} failed: ${lastNetworkError}`);
      continue;
    }
  }
  if (attempts.length > 0 && /network|request failed|delai|timeout|offline|verifiez l.url/i.test(lastNetworkError)) markApiServerDown();
  if (opts?.allowQueue !== false && !NEVER_QUEUE.test(path) && /network|request failed|delai|timeout|offline|verifiez l.url/i.test(lastNetworkError)) {
    try {
      const { enqueueOfflineTask } = await import("../utils/offlineQueue");
      await enqueueOfflineTask({ endpoint: path, payload: { __contentType: "form_encoded", fields }, sessionId: resolvedAuth(opts).sessionId });
    } catch {}
  }
  return { ok: false, error: `${lastNetworkError} (verifiez l'URL API / rereseau)`, debug: { attempts } };
}

export async function apiPostMultipart<T>(
  path: string,
  formData: FormData,
  opts?: ApiOptions,
  replayAttempted = false
): Promise<ApiResult<T>> {
  const urls = isApiServerDown() ? [] : apiUrls(path);
  const timeoutMs = Math.max(1000, opts?.timeoutMs ?? DEFAULT_TIMEOUT_MS);
  let lastNetworkError = "Erreur rereseau";
  const attempts: string[] = [];
  const auth = resolvedAuth(opts);
  for (const [urlIndex, url] of urls.entries()) {
    attempts.push(url);
    try {
      const res = await fetchWithTimeout(
        url,
        {
          method: "POST",
          headers: {
            ...(auth.sessionId ? { "X-Session-Id": auth.sessionId } : {}),
            ...(auth.jwt ? { Authorization: `Bearer ${auth.jwt}` } : {}),
            ...(auth.deviceId ? { "X-Device-Id": auth.deviceId } : {}),
            ...(auth.deviceName ? { "X-Device-Name": auth.deviceName } : {}),
          },
          body: formData,
          credentials: Platform.OS === "web" ? "omit" : "include",
        },
        attemptTimeout(urlIndex, timeoutMs)
      );
      const status = res.status;
      rememberWorkingApiUrl(url, path);
      const text = await res.text();
      let json: any = null;
      try { json = text ? JSON.parse(text) : null; } catch { json = null; }
      if (status === 401 && !replayAttempted && opts?.allowAuthReplay !== false && auth.refreshToken) {
        const refreshed = await runRuntimeRefreshHandler();
        if (refreshed.ok) return apiPostMultipart<T>(path, formData, opts, true);
      }
      if (!res.ok) {
        const looksLikeHtml = typeof text === "string" && /<html|<!doctype/i.test(text);
        if ((status === 404 || status === 502 || status === 503) && looksLikeHtml) continue;
        if (status >= 500) {
          const fallback = await cachedErrorFallback<T>(opts);
          if (fallback) return fallback;
        }
        return { ok: false, error: json?.error || `HTTP ${status}`, status };
      }

      return { ok: true, data: json as T };
    } catch (e: any) {
      lastNetworkError = e?.name === "AbortError" ? "Delai depasse" : e?.message || "Erreur rereseau";
      if (__DEV__) console.warn(`[api] MULTIPART ${url} failed: ${lastNetworkError}`);
      continue;
    }
  }
  if (attempts.length > 0 && /network|request failed|delai|timeout|offline|verifiez l.url/i.test(lastNetworkError)) markApiServerDown();
  if (opts?.allowQueue !== false && !NEVER_QUEUE.test(path) && /network|request failed|delai|timeout|offline|verifiez l.url/i.test(lastNetworkError)) {
    try {
      const { enqueueOfflineTask } = await import("../utils/offlineQueue");
      await enqueueOfflineTask({ endpoint: path, payload: { __contentType: "multipart_deferred", note: "Relancer l upload quand le rereseau revient" }, sessionId: resolvedAuth(opts).sessionId, maxAttempts: 3 });
    } catch {}
  }
  return { ok: false, error: `${lastNetworkError} (verifiez l'URL API / rereseau)`, debug: { attempts } };
}
