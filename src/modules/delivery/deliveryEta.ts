import { useCallback, useEffect, useRef, useState } from "react";

import { apiPostJson } from "../../api/http";
import { endpoints } from "../../api/endpoints";
import { useAuth } from "../../auth/AuthContext";

/**
 * Délais de livraison réels par boutique (« Livré demain », « Livré vendredi »).
 * Calculés par le serveur à partir des zones et des délais de chaque boutique et de l'adresse du client
 * (adresse enregistrée, sinon position du téléphone). Une boutique qui ne livre pas à cette adresse n'affiche rien.
 */
export type EtaInfo = { label: string; daysMin: number; daysMax: number; estimated: boolean; dateLabel: string };
export type EtaSubject = { boutiqueId?: number | null; boutiqueName?: string | null };

type KnownLocation = { country: string; province: string; city: string };

let knownLocation: KnownLocation | null = null;
const TTL_MS = 10 * 60 * 1000;
const cache = new Map<string, { value: EtaInfo | null; at: number }>();
const inFlight = new Set<string>();

/** L'accueil renseigne la position détectée ; les autres écrans la réutilisent sans la redemander. */
export function setKnownLocation(location: KnownLocation | null) {
  knownLocation = location && (location.country || location.city) ? location : null;
}

function subjectKey(userKey: string, subject: EtaSubject): string | null {
  const loc = knownLocation ? `${knownLocation.country}|${knownLocation.city}` : "-";
  if (subject.boutiqueId && subject.boutiqueId > 0) return `${userKey}|${loc}|id:${subject.boutiqueId}`;
  const name = (subject.boutiqueName || "").trim().toLowerCase();
  return name ? `${userKey}|${loc}|n:${name}` : null;
}

export function useDeliveryEtas(subjects: EtaSubject[]) {
  const { user, sessionId } = useAuth();
  const userKey = String(user?.id ?? "anon");
  const [version, setVersion] = useState(0);
  const subjectsRef = useRef(subjects);
  subjectsRef.current = subjects;
  const signature = subjects.map((s) => `${s.boutiqueId ?? ""}:${s.boutiqueName ?? ""}`).join(",");

  useEffect(() => {
    const missing: Array<{ key: string; subject: EtaSubject }> = [];
    const seen = new Set<string>();
    for (const subject of subjectsRef.current) {
      const key = subjectKey(userKey, subject);
      if (!key || seen.has(key)) continue;
      seen.add(key);
      const hit = cache.get(key);
      if ((hit && Date.now() - hit.at < TTL_MS) || inFlight.has(key)) continue;
      missing.push({ key, subject });
    }
    if (missing.length === 0) return;
    let cancelled = false;
    const timer = setTimeout(async () => {
      const batch = missing.slice(0, 40);
      batch.forEach((m) => inFlight.add(m.key));
      const ids = batch.filter((m) => m.subject.boutiqueId && m.subject.boutiqueId > 0).map((m) => m.subject.boutiqueId as number);
      const names = batch.filter((m) => !(m.subject.boutiqueId && m.subject.boutiqueId > 0)).map((m) => (m.subject.boutiqueName || "").trim());
      const res = await apiPostJson<{
        success?: boolean;
        etas?: Record<string, { label: string; days_min: number; days_max: number; estimated: boolean; date_label?: string } | null>;
        names?: Record<string, number>;
      }>(
        endpoints.commerce.delivery.path,
        { action: "eta_batch", boutique_ids: ids, boutique_names: names, location: knownLocation ?? undefined },
        { sessionId, timeoutMs: 8000, allowQueue: false }
      );
      batch.forEach((m) => inFlight.delete(m.key));
      if (!res.ok || !res.data?.success) return;
      const toInfo = (raw: NonNullable<typeof res.data.etas>[string]): EtaInfo | null =>
        raw ? { label: raw.label, daysMin: raw.days_min, daysMax: raw.days_max, estimated: !!raw.estimated, dateLabel: raw.date_label || "" } : null;
      for (const m of batch) {
        let id = m.subject.boutiqueId && m.subject.boutiqueId > 0 ? m.subject.boutiqueId : 0;
        if (!id) id = Number(res.data.names?.[(m.subject.boutiqueName || "").trim().toLowerCase()] || 0);
        cache.set(m.key, { value: id ? toInfo(res.data.etas?.[String(id)] ?? null) : null, at: Date.now() });
      }
      if (!cancelled) setVersion((v) => v + 1);
    }, 120);
    return () => { cancelled = true; clearTimeout(timer); };
  }, [signature, userKey, sessionId]);

  // `version` fait ré-évaluer les écrans dès que de nouveaux délais arrivent.
  return useCallback((subject: EtaSubject): EtaInfo | null => {
    const key = subjectKey(userKey, subject);
    return key ? cache.get(key)?.value ?? null : null;
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [userKey, version]);
}
