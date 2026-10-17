import AsyncStorage from "@react-native-async-storage/async-storage";

import { listLiveEvents, type LiveCommerceEvent } from "../../api/liveCommerce";
import { prefetchViewerToken } from "./services/liveService";

/**
 * Liste des lives en cours, gardée en mémoire et sur le téléphone.
 * L'onglet Live l'affiche donc immédiatement ; le réseau ne fait que la mettre à jour.
 */
const STORAGE_KEY = "nouru.live.feed.v1";
const MAX_STORED_AGE_MS = 15 * 60 * 1000;
const PREFETCH_TOKENS = 3;

let snapshot: LiveCommerceEvent[] = [];
let loadedAt = 0;
let hydration: Promise<void> | null = null;
let inFlight: Promise<LiveCommerceEvent[] | null> | null = null;
const listeners = new Set<(lives: LiveCommerceEvent[]) => void>();

function publish(lives: LiveCommerceEvent[]) {
  snapshot = lives;
  loadedAt = Date.now();
  listeners.forEach((fn) => fn(lives));
}

/** Lives connus à cet instant (mémoire) : disponible sans attendre. */
export function getLiveFeedSnapshot(): LiveCommerceEvent[] {
  return snapshot;
}

export function subscribeLiveFeed(listener: (lives: LiveCommerceEvent[]) => void): () => void {
  listeners.add(listener);
  return () => { listeners.delete(listener); };
}

/** Relit la liste enregistrée sur le téléphone (une seule fois) pour l'afficher avant même le réseau. */
export function hydrateLiveFeed(): Promise<void> {
  if (hydration) return hydration;
  hydration = (async () => {
    try {
      const raw = await AsyncStorage.getItem(STORAGE_KEY);
      if (!raw || snapshot.length > 0) return;
      const parsed = JSON.parse(raw) as { savedAt?: number; lives?: LiveCommerceEvent[] };
      if (!parsed?.lives?.length || !parsed.savedAt || Date.now() - parsed.savedAt > MAX_STORED_AGE_MS) return;
      publish(parsed.lives);
    } catch {
      // cache illisible : on repart du réseau
    }
  })();
  return hydration;
}

/** Va chercher les lives en direct, garde la liste et prépare l'entrée dans les premiers (jetons). */
export function refreshLiveFeed(sessionId?: string | null): Promise<LiveCommerceEvent[] | null> {
  if (inFlight) return inFlight;
  inFlight = (async () => {
    try {
      const res = await listLiveEvents({ status: "live" }, { sessionId, timeoutMs: 9000 });
      if (!res.ok || !res.data.success) return null;
      const lives = (res.data.lives || []).filter((l) => l.status === "live" && l.is_active !== false);
      publish(lives);
      lives.slice(0, PREFETCH_TOKENS).forEach((l) => prefetchViewerToken(l.id, sessionId));
      void AsyncStorage.setItem(STORAGE_KEY, JSON.stringify({ savedAt: Date.now(), lives })).catch(() => undefined);
      return lives;
    } catch {
      return null;
    } finally {
      inFlight = null;
    }
  })();
  return inFlight;
}

/** Prépare l'onglet Live en arrière-plan (au démarrage de l'application). */
export async function warmLiveFeed(sessionId?: string | null) {
  await hydrateLiveFeed();
  await refreshLiveFeed(sessionId);
}

export function liveFeedAgeMs(): number {
  return loadedAt ? Date.now() - loadedAt : Number.POSITIVE_INFINITY;
}
