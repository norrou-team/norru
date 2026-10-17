import AsyncStorage from '@react-native-async-storage/async-storage';
import { Platform } from 'react-native';

const STORAGE_KEY = '@app_api_server_config';
const API_PATH = '/00/htdocs/EVANTO/KIMRAH';
const PRODUCTION_BASE_URL = 'https://api.kimrah.com';
const env = (((globalThis as any).process || {}).env || {}) as Record<string, string | undefined>;
const DEV_BASE_URL = (
  env.EXPO_PUBLIC_DEV_API_BASE_URL ||
  (env.EXPO_PUBLIC_DEV_PC_IP ? `http://${env.EXPO_PUBLIC_DEV_PC_IP}${API_PATH}` : '')
).replace(/\/+$/, '');
const ENV_BASE_URL = (env.EXPO_PUBLIC_API_BASE_URL || '').replace(/\/+$/, '');
const APP_ENV = String(env.EXPO_PUBLIC_APP_ENV || (__DEV__ ? 'development' : 'production')).trim().toLowerCase();
const IS_PREVIEW = APP_ENV === 'preview';
const DEV_FALLBACK_BASE_URL = Platform.OS === 'android' ? `http://10.0.2.2${API_PATH}` : `http://localhost${API_PATH}`;
const DEFAULT_BASE_URL = (
  (IS_PREVIEW ? DEV_BASE_URL : '') ||
  (__DEV__ ? DEV_BASE_URL : '') ||
  (__DEV__ && ENV_BASE_URL === PRODUCTION_BASE_URL ? '' : ENV_BASE_URL) ||
  (__DEV__ ? DEV_FALLBACK_BASE_URL : PRODUCTION_BASE_URL)
).replace(/\/+$/, '');

export interface ApiServerConfig {
  hostname: string;
  port: number;
  protocol: 'http' | 'https';
  basePath: string;
}

function parseDefaultConfig(): ApiServerConfig {
  try {
    const url = new URL(DEFAULT_BASE_URL);
    return {
      hostname: url.hostname,
      port: url.port ? Number(url.port) : url.protocol === 'https:' ? 443 : 80,
      protocol: url.protocol === 'https:' ? 'https' : 'http',
      basePath: url.pathname && url.pathname !== '/' ? url.pathname.replace(/\/+$/, '') : '',
    };
  } catch {
    return {
      hostname: __DEV__ ? (Platform.OS === 'android' ? '10.0.2.2' : 'localhost') : 'api.kimrah.com',
      port: __DEV__ ? 80 : 443,
      protocol: __DEV__ ? 'http' : 'https',
      basePath: __DEV__ ? API_PATH : '',
    };
  }
}

const DEFAULT_CONFIG: ApiServerConfig = parseDefaultConfig();

// Keep existing env-based or auto-detection logic, but allow override via AsyncStorage
export async function getApiServerConfig(): Promise<ApiServerConfig> {
  try {
    const stored = await AsyncStorage.getItem(STORAGE_KEY);
    if (stored) {
      return JSON.parse(stored);
    }
  } catch (e) {
    console.warn('Failed to load API server config from AsyncStorage', e);
  }
  return DEFAULT_CONFIG;
}

export async function saveApiServerConfig(config: ApiServerConfig): Promise<void> {
  try {
    await AsyncStorage.setItem(STORAGE_KEY, JSON.stringify(config));
  } catch (e) {
    console.warn('Failed to save API server config to AsyncStorage', e);
  }
}

export function buildServerUrl(config: ApiServerConfig, path: string): string {
  const p = path.startsWith('/') ? path : `/${path}`;
  const baseUrl = `${config.protocol}://${config.hostname}${config.port !== 80 ? `:${config.port}` : ''}${config.basePath}`;
  return `${baseUrl}${p}`;
}

export async function testServerConnection(config: ApiServerConfig): Promise<{ success: boolean; message: string }> {
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), 5000);
  try {
    const testUrl = buildServerUrl(config, '/nouru_/app/api_php/api_boutiques_mobile.php?limit=1');
    const response = await fetch(testUrl, {
      method: 'GET',
      signal: controller.signal,
    });
    clearTimeout(timer);

    if (response.ok) {
      const json = await response.json();
      if (json.success) {
        return { success: true, message: 'Serveur accessible et fonctionnant' };
      } else {
        return { success: false, message: `Serveur répond: ${json.error || 'erreur inconnue'}` };
      }
    } else {
      return { success: false, message: `Serveur répond: ${response.status} ${response.statusText}` };
    }
  } catch (error: any) {
    clearTimeout(timer);
    return { success: false, message: `Erreur réseau: ${error.message || String(error)}` };
  }
}
