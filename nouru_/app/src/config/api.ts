import { NativeModules, Platform } from "react-native";
import Constants from "expo-constants";

// Server configuration system - allows user to specify server IP/hostname
// Import if you need to set/test the server config:
//   import { getApiServerConfig, saveApiServerConfig, testServerConnection } from './server';
// This could be called from a settings/debug screen

const API_PATH = "/00/htdocs/EVANTO/KIMRAH";
const productionBaseUrl = "https://api.kimrah.com";
const env = (((globalThis as any).process || {}).env || {}) as Record<string, string | undefined>;
const appEnv = (env.EXPO_PUBLIC_APP_ENV || (__DEV__ ? "development" : "production")).trim();
const envBaseUrl = (env.EXPO_PUBLIC_API_BASE_URL || "").trim().replace(/\/+$/, "");
const devPcIp = (env.EXPO_PUBLIC_DEV_PC_IP || "").trim();
const devBaseUrl = (
  env.EXPO_PUBLIC_DEV_API_BASE_URL ||
  (devPcIp ? `http://${devPcIp}${API_PATH}` : "")
).trim().replace(/\/+$/, "");
const isHttpsUrl = (url: string) => /^https:\/\/[^/]+/i.test(url);
const productionApiBaseUrl = isHttpsUrl(envBaseUrl) ? envBaseUrl : productionBaseUrl;
const previewApiBaseUrl = isHttpsUrl(devBaseUrl) ? devBaseUrl : productionApiBaseUrl;
const isPreviewRuntime = appEnv === "preview";
const isProductionRuntime = appEnv === "production" || (!__DEV__ && !isPreviewRuntime);

function getHostFromScriptURL() {
  const scriptURL = NativeModules?.SourceCode?.scriptURL as string | undefined;
  if (!scriptURL) return "";
  const match = scriptURL.match(/^[a-zA-Z]+:\/\/([^/:?#]+)/);
  return match?.[1] || "";
}

function getHostFromExpoConstants() {
  const c: any = Constants;
  const hostUri =
    c?.expoConfig?.hostUri ||
    c?.manifest2?.extra?.expoClient?.hostUri ||
    c?.manifest?.debuggerHost ||
    "";
  if (!hostUri || typeof hostUri !== "string") return "";
  return hostUri.split(":")[0] || "";
}

function getAutoBaseUrl() {
  if (isPreviewRuntime) return previewApiBaseUrl;
  if (isProductionRuntime) return productionApiBaseUrl;
  if (__DEV__ && devBaseUrl) return devBaseUrl;
  if (envBaseUrl) return envBaseUrl;

  // In Expo dev, this resolves to the machine running Metro (usually same machine as XAMPP).
  const host = getHostFromScriptURL();
  if (host && host !== "localhost" && host !== "127.0.0.1") {
    return `http://${host}${API_PATH}`;
  }

  if (__DEV__) {
    return Platform.OS === "android" ? `http://10.0.2.2${API_PATH}` : `http://localhost${API_PATH}`;
  }

  return productionBaseUrl;
}

export const API_BASE_URL = getAutoBaseUrl();

function uniq(values: string[]) {
  const out: string[] = [];
  const seen = new Set<string>();
  for (const v of values) {
    const n = (v || "").trim().replace(/\/+$/, "");
    if (!n || seen.has(n)) continue;
    seen.add(n);
    out.push(n);
  }
  return out;
}

export function getApiBaseCandidates() {
  if (isPreviewRuntime) return uniq([previewApiBaseUrl]);
  if (isProductionRuntime) return uniq([productionApiBaseUrl]);

  const host = getHostFromScriptURL();
  const constantsHost = getHostFromExpoConstants();
  const metroHost = host && host !== "localhost" && host !== "127.0.0.1" ? `http://${host}${API_PATH}` : "";
  const expoHost = constantsHost && constantsHost !== "localhost" && constantsHost !== "127.0.0.1" ? `http://${constantsHost}${API_PATH}` : "";
  const localCandidates = [
    devBaseUrl,
    metroHost,
    expoHost,
    Platform.OS === "android" ? `http://10.0.2.2${API_PATH}` : "",
    `http://localhost${API_PATH}`,
    `http://127.0.0.1${API_PATH}`,
  ];
  return uniq([...localCandidates, envBaseUrl]);
}

export function apiUrls(path: string) {
  const p = path.startsWith("/") ? path : `/${path}`;
  return getApiBaseCandidates().map((base) => `${base}${p}`);
}

export function apiUrl(path: string) {
  const base = API_BASE_URL.replace(/\/+$/, "");
  const p = path.startsWith("/") ? path : `/${path}`;

  // On web, you might serve PHP and Expo from different origins.
  // Using an absolute base URL keeps things consistent.
  if (Platform.OS === "web") return `${base}${p}`;
  return `${base}${p}`;
}

export function resolvePublicMediaUrl(value?: string | null) {
  let raw = (value || "").trim();
  // Older AI batches created on Windows could turn "%40shop" into " 40shop".
  raw = raw.replace(/\/\s+40(?=[^/]+)/g, "/%40");
  raw = raw.replace(/\\/g, "/").replace(/ /g, "%20");
  if (!raw || /^data:|^blob:/i.test(raw)) return raw;
  if (/^https?:\/\//i.test(raw)) return raw;

  const base = API_BASE_URL.replace(/\/+$/, "");
  const originMatch = base.match(/^(https?:\/\/[^/]+)/i);
  const origin = originMatch?.[1] || base;
  if (raw.startsWith("/")) return `${origin}${raw}`;
  return `${base}/${raw.replace(/^\/+/, "")}`;
}
