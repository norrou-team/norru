import { API_BASE_URL, rebaseLocalUrl } from "../config/api";

const DEFAULT_VENDOR_AVATAR = "https://images.unsplash.com/photo-1599948128020-9a44505b58c7?auto=format&fit=crop&w=200&q=70";
const DEFAULT_CLIENT_AVATAR = "https://images.unsplash.com/photo-1487412720507-e7ab37603c6f?auto=format&fit=crop&w=200&q=70";

/**
 * Resolve a photo path returned by the PHP backend (typically `photo_profil`)
 * to an absolute URL usable by the React Native <Image> component.
 *
 * - Absolute URLs (`http://`, `https://`, `data:`) are returned as-is.
 * - Relative paths are prefixed with the API base origin (drops `/api/...` suffix).
 * - Falsy values fall back to a sensible placeholder.
 */
export function resolvePhotoUri(raw: string | null | undefined, fallback?: string): string {
  const fb = fallback ?? DEFAULT_VENDOR_AVATAR;
  if (!raw || typeof raw !== "string") return fb;
  const trimmed = raw.trim();
  if (!trimmed) return fb;
  if (/^(https?:|data:)/i.test(trimmed)) return rebaseLocalUrl(trimmed);

  // Strip the /api/... portion of the configured base to obtain the site root.
  const base = (API_BASE_URL || "").replace(/\/+$/, "");
  const root = base.replace(/\/api(\/.*)?$/i, "");
  const clean = trimmed.replace(/\\/g, "/").replace(/^(\.\.\/)+/g, "").replace(/^\/+/, "");
  if (!root) return fb;
  if (!clean.includes("/")) {
    return `${root}/assets/uploads/profil/${encodeURIComponent(clean)}`;
  }
  if (/^(assets\/uploads\/profil|uploads\/profil)/i.test(clean)) {
    return `${root}/${clean}`;
  }
  if (/^assets\/uploads\//i.test(clean)) {
    return `${root}/${clean}`;
  }
  if (/^boutique\/admin_fin\/assets\/uploads\//i.test(clean)) {
    return `${root}/${clean}`;
  }
  return `${root}/${clean}`;
}

export const VENDOR_FALLBACK_AVATAR = DEFAULT_VENDOR_AVATAR;
export const CLIENT_FALLBACK_AVATAR = DEFAULT_CLIENT_AVATAR;
