type NodeAuthResult<T> =
  | { available: false }
  | { available: true; ok: true; data: T }
  | { available: true; ok: false; error: string; status?: number };

const env = (((globalThis as any).process || {}).env || {}) as Record<string, string | undefined>;
const rawBaseUrl = (env.EXPO_PUBLIC_AUTH_SERVICE_BASE_URL || "").trim().replace(/\/+$/, "");

function authServiceBaseUrl() {
  return rawBaseUrl;
}

export function isNodeAuthServiceEnabled() {
  return authServiceBaseUrl().length > 0;
}

async function postNodeAuth<T>(
  path: string,
  body: Record<string, unknown>,
  headers: Record<string, string> = {}
): Promise<NodeAuthResult<T>> {
  const baseUrl = authServiceBaseUrl();
  if (!baseUrl) return { available: false };

  try {
    const res = await fetch(`${baseUrl}${path}`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-Device-Name": "NOURU mobile",
        ...headers,
      },
      body: JSON.stringify(body),
    });
    const text = await res.text();
    let json: any = {};
    try {
      json = text ? JSON.parse(text) : {};
    } catch {
      json = {};
    }
    if (!res.ok || json?.success === false) {
      return {
        available: true,
        ok: false,
        status: res.status,
        error: json?.error || `Auth service HTTP ${res.status}`,
      };
    }
    return { available: true, ok: true, data: json as T };
  } catch (error: any) {
    return {
      available: true,
      ok: false,
      error: error?.message || "Auth service indisponible",
    };
  }
}

export function nodeAuthLogin(identifier: string, password: string) {
  return postNodeAuth<any>("/auth/login", { identifier, password });
}

export function nodeAuthRefresh(refreshToken: string, sessionId?: string | null) {
  return postNodeAuth<any>(
    "/auth/refresh",
    { refresh_token: refreshToken },
    sessionId ? { "X-Session-Id": sessionId } : {}
  );
}

export function nodeAuthLogout(refreshToken?: string | null, sessionId?: string | null) {
  return postNodeAuth<{ success?: boolean }>(
    "/auth/logout",
    { refresh_token: refreshToken || "", session_id: sessionId || "" },
    sessionId ? { "X-Session-Id": sessionId } : {}
  );
}
