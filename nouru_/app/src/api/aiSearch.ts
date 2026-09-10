/**
 * Client TypeScript pour la recherche IA NOURU.
 * Cible : nouru_/app/api_php/api_ai_search.php (proxy vers Python FastAPI).
 */
import { apiGetJson, apiPostJson } from "./http";

export type AiSearchHit = {
  product_id: number;
  score: number;
  p_name: string;
  p_current_price: string | number;
  p_featured_photo: string | null;
  nom_boutique: string;
};

type Envelope = {
  success?: boolean;
  degraded?: boolean;
  error?: string;
  results?: AiSearchHit[];
};
export type AiSearchResponse = {
  ok: boolean;
  results: AiSearchHit[];
  degraded: boolean;
  error?: string;
};

const BASE = "/nouru_/app/api_php/api_ai_search.php";

export async function aiSearchByText(q: string, topK = 20) {
  const res = await apiPostJson<Envelope>(`${BASE}?mode=text`, { q, top_k: topK });
  return toAiSearchResponse(res);
}

export async function aiSearchByImage(source: string, topK = 20) {
  const res = await apiPostJson<Envelope>(`${BASE}?mode=image`, { source, top_k: topK });
  return toAiSearchResponse(res);
}

export async function aiSimilarProducts(productId: number, topK = 12) {
  const res = await apiGetJson<Envelope>(
    `${BASE}?mode=similar&product_id=${productId}&top_k=${topK}`,
  );
  return toAiSearchResponse(res);
}

function toAiSearchResponse(res: { ok: boolean; data?: Envelope; error?: string }): AiSearchResponse {
  const serviceOk = res.ok && res.data?.success !== false;
  return {
    ok: serviceOk,
    results: serviceOk ? (res.data?.results ?? []) : [],
    degraded: !serviceOk || res.data?.degraded === true,
    error: serviceOk ? res.data?.error : (res.data?.error || res.error || "ai_service_unavailable"),
  };
}
