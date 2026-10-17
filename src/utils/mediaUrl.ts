import { API_BASE_URL, rebaseLocalUrl } from "../config/api";

const PROJECT_MARKER = "/00/htdocs/EVANTO/KIMRAH/";

export function resolveMediaUri(raw: string | null | undefined): string {
  const value = String(raw || "").trim().replace(/\\/g, "/");
  if (!value) return "";

  const embeddedHttp = value.lastIndexOf("http://");
  const embeddedHttps = value.lastIndexOf("https://");
  const embeddedAt = Math.max(embeddedHttp, embeddedHttps);
  if (embeddedAt > 0) return resolveMediaUri(value.slice(embeddedAt));

  const base = API_BASE_URL.replace(/\/+$/, "");
  const markerAt = value.toLowerCase().indexOf(PROJECT_MARKER.toLowerCase());
  if (markerAt >= 0 && base) {
    const relative = value.slice(markerAt + PROJECT_MARKER.length).replace(/^\/+/, "");
    return `${base}/${relative}`;
  }

  if (/^https?:\/\//i.test(value)) return rebaseLocalUrl(value);
  if (/^data:/i.test(value)) return value;
  if (!base) return value;

  return `${base}/${value.replace(/^\/+/, "")}`;
}