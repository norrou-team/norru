import { useEffect, useState } from "react";

/**
 * Horloge partagée : UNE minuterie par cadence pour toute l'app, et seuls les composants abonnés se redessinent.
 * Avant : l'accueil entier se redessinait chaque seconde (horloge locale passée à toutes les tuiles).
 */
const channels = new Map<number, { listeners: Set<(now: number) => void>; timer: ReturnType<typeof setInterval> | null }>();

function subscribe(intervalMs: number, fn: (now: number) => void) {
  let ch = channels.get(intervalMs);
  if (!ch) {
    ch = { listeners: new Set(), timer: null };
    channels.set(intervalMs, ch);
  }
  ch.listeners.add(fn);
  if (!ch.timer) {
    const channel = ch;
    channel.timer = setInterval(() => {
      const now = Date.now();
      channel.listeners.forEach((l) => l(now));
    }, intervalMs);
  }
  return () => {
    const c = channels.get(intervalMs);
    if (!c) return;
    c.listeners.delete(fn);
    if (c.listeners.size === 0 && c.timer) {
      clearInterval(c.timer);
      c.timer = null;
    }
  };
}

/** Heure actuelle rafraîchie toutes les `intervalMs` ; `enabled = false` : aucune minuterie, aucun rendu. */
export function useTicker(intervalMs: number, enabled = true): number {
  const [now, setNow] = useState(() => Date.now());
  useEffect(() => {
    if (!enabled) return;
    setNow(Date.now());
    return subscribe(intervalMs, setNow);
  }, [enabled, intervalMs]);
  return now;
}
