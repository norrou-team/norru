import { Platform } from "react-native";
import { apiUrl } from "../config/api";

type OAuthProvider = "google" | "apple";

type OAuthProfile = {
  provider: OAuthProvider;
  provider_user_id: string;
  provider_token: string;
  email?: string;
  name?: string;
  photo?: string;
  phone?: string;
  email_verified?: boolean;
};

type OAuthSessionUser = {
  id: number;
  name: string;
  email: string;
  phone?: string;
  type_user: "client" | "fournisseur" | "admin";
  photo?: string | null;
  email_verified?: boolean;
  phone_verified?: boolean;
  buyer_mode?: boolean;
  boutique_id?: number;
  nom_boutique?: string;
};

type OAuthSessionPayload = {
  session_id: string;
  accessToken?: string;
  jwt?: string;
  refreshToken?: string;
  expiresIn?: number;
  user: OAuthSessionUser;
};

type OAuthResult =
  | { ok: true; profile: OAuthProfile; session?: never }
  | { ok: true; session: OAuthSessionPayload; profile?: never }
  | { ok: false; error: string };

declare const require: (id: string) => any;

const env = (((globalThis as any).process || {}).env || {}) as Record<string, string | undefined>;

function getNativeOAuthModules(): { AuthSession: any | null; WebBrowser: any | null } {
  try {
    return {
      AuthSession: require("expo-auth-session"),
      WebBrowser: require("expo-web-browser"),
    };
  } catch {
    return { AuthSession: null, WebBrowser: null };
  }
}

function getGoogleClientId() {
  if (Platform.OS === "ios") return env.EXPO_PUBLIC_GOOGLE_IOS_CLIENT_ID || env.EXPO_PUBLIC_GOOGLE_CLIENT_ID || "";
  if (Platform.OS === "android") return env.EXPO_PUBLIC_GOOGLE_ANDROID_CLIENT_ID || env.EXPO_PUBLIC_GOOGLE_CLIENT_ID || "";
  return env.EXPO_PUBLIC_GOOGLE_WEB_CLIENT_ID || env.EXPO_PUBLIC_GOOGLE_CLIENT_ID || "";
}

export function isGoogleOAuthConfigured() {
  return getGoogleClientId().trim().length > 0 || getGoogleBackendLoginUrl().length > 0;
}

function getAppleClientId() {
  return env.EXPO_PUBLIC_APPLE_CLIENT_ID || env.EXPO_PUBLIC_APPLE_SERVICE_ID || "";
}

function getGoogleBackendLoginUrl() {
  try {
    return `${apiUrl("/nouru_/app/api_php/auth/google/login.php")}`.replace(/\s+/g, "");
  } catch {
    return "";
  }
}

function getGoogleBackendConfigUrl() {
  try {
    return `${apiUrl("/nouru_/app/api_php/auth/google/config.php")}`.replace(/\s+/g, "");
  } catch {
    return "";
  }
}

function getGoogleRedirectUri() {
  return "nouru://oauth/google";
}

function buildDeviceHint() {
  const randomPart = Math.random().toString(36).slice(2, 10);
  const timestampPart = Date.now().toString(36);
  return {
    deviceId: `nouru-${Platform.OS}-${timestampPart}-${randomPart}`,
    deviceName: `NOURU ${Platform.OS.toUpperCase()}`,
  };
}

function parseOAuthSessionUrl(rawUrl: string): OAuthResult {
  try {
    const [, query = ""] = rawUrl.split("?");
    const params = new URLSearchParams(query);
    const encodedPayload = params.get("payload");
    if (!encodedPayload) return { ok: false, error: "Reponse Google incomplete." };
    const payload = JSON.parse(encodedPayload) as Record<string, any>;
    if (payload.oauth_status !== "success") {
      return { ok: false, error: String(payload.error || "Connexion Google impossible.") };
    }
    const user = payload.user && typeof payload.user === "object" ? payload.user : null;
    const sessionId = String(payload.session_id || "");
    if (!sessionId || !user?.id) {
      return { ok: false, error: "Session Google invalide." };
    }
    return {
      ok: true,
      session: {
        session_id: sessionId,
        accessToken: String(payload.access_token || payload.accessToken || payload.jwt || ""),
        jwt: String(payload.jwt || payload.access_token || payload.accessToken || ""),
        refreshToken: String(payload.refresh_token || payload.refreshToken || ""),
        expiresIn: Number(payload.expires_in || payload.expiresIn || 900),
        user: {
          id: Number(user.id || 0),
          name: String(user.name || ""),
          email: String(user.email || ""),
          phone: user.phone ? String(user.phone) : undefined,
          type_user: String(user.type_user || "client") as OAuthSessionUser["type_user"],
          photo: user.photo ? String(user.photo) : null,
          email_verified: user.email_verified === true || user.email_verified === 1 || user.email_verified === "1",
          phone_verified: user.phone_verified === true || user.phone_verified === 1 || user.phone_verified === "1",
          buyer_mode: user.buyer_mode === true || user.buyer_mode === 1 || user.buyer_mode === "1",
          boutique_id: user.boutique_id ? Number(user.boutique_id) : undefined,
          nom_boutique: user.nom_boutique ? String(user.nom_boutique) : undefined,
        },
      },
    };
  } catch {
    return { ok: false, error: "Reponse Google invalide." };
  }
}

async function authenticateWithGoogleBackend(WebBrowser: any | null): Promise<OAuthResult> {
  if (!WebBrowser?.openAuthSessionAsync) {
    return { ok: false, error: "Le module navigateur securise Google n'est pas disponible sur cet appareil." };
  }
  const loginUrl = getGoogleBackendLoginUrl();
  if (!loginUrl) {
    return { ok: false, error: "Serveur OAuth Google introuvable dans la configuration actuelle." };
  }
  const configUrl = getGoogleBackendConfigUrl();
  if (configUrl) {
    try {
      const configResponse = await fetch(configUrl, { method: "GET" });
      const config = await configResponse.json();
      if (!config?.configured) {
        return {
          ok: false,
          error: "Connexion Google non configuree cote serveur. Ajoutez GOOGLE_OAUTH_CLIENT_ID et GOOGLE_OAUTH_CLIENT_SECRET dans le .env NOURU.",
        };
      }
    } catch {
      // If the preflight check fails we still try the auth window below.
    }
  }
  const redirectUri = getGoogleRedirectUri();
  const deviceHint = buildDeviceHint();
  const authUrl =
    `${loginUrl}?return_uri=${encodeURIComponent(redirectUri)}` +
    `&device_id=${encodeURIComponent(deviceHint.deviceId)}` +
    `&device_name=${encodeURIComponent(deviceHint.deviceName)}`;
  const result = await WebBrowser.openAuthSessionAsync(authUrl, redirectUri);
  if (result.type !== "success" || !result.url) {
    return { ok: false, error: result.type === "cancel" ? "Connexion Google annulee." : "La fenetre Google n'a pas pu finaliser la connexion." };
  }
  return parseOAuthSessionUrl(result.url);
}

function decodeJwtPayload(token: string): Record<string, any> {
  const payload = token.split(".")[1] || "";
  if (!payload) return {};
  const normalized = payload.replace(/-/g, "+").replace(/_/g, "/");
  const padded = normalized + "=".repeat((4 - (normalized.length % 4)) % 4);
  try {
    const decoded = typeof atob === "function" ? atob(padded) : "";
    return decoded ? JSON.parse(decoded) : {};
  } catch {
    return {};
  }
}

async function getGoogleProfile(accessToken: string) {
  const res = await fetch("https://www.googleapis.com/oauth2/v3/userinfo", {
    headers: { Authorization: `Bearer ${accessToken}` },
  });
  if (!res.ok) throw new Error("Profil Google indisponible");
  const profile = await res.json();
  return {
    provider_user_id: String(profile.sub || ""),
    email: String(profile.email || ""),
    name: String(profile.name || ""),
    photo: String(profile.picture || ""),
    email_verified: profile.email_verified === true || profile.email_verified === "true",
  };
}

async function getGoogleProfileFromIdToken(idToken: string) {
  const res = await fetch(`https://oauth2.googleapis.com/tokeninfo?id_token=${encodeURIComponent(idToken)}`);
  if (!res.ok) throw new Error("Profil Google indisponible");
  const profile = await res.json();
  return {
    provider_user_id: String(profile.sub || ""),
    email: String(profile.email || ""),
    name: String(profile.name || `${profile.given_name || ""} ${profile.family_name || ""}`.trim() || ""),
    photo: String(profile.picture || ""),
    email_verified: profile.email_verified === true || profile.email_verified === "true",
  };
}

export async function authenticateWithOAuth(provider: OAuthProvider): Promise<OAuthResult> {
  try {
    const { AuthSession, WebBrowser } = getNativeOAuthModules();

    if (provider === "google") {
      WebBrowser?.maybeCompleteAuthSession?.();
      const backendResult = await authenticateWithGoogleBackend(WebBrowser);
      if (backendResult.ok) return backendResult;

      if (!AuthSession || !WebBrowser) {
        return {
          ok: false,
          error: backendResult.error || "La connexion Google n'est pas disponible sur cet appareil pour le moment.",
        };
      }

      const redirectUri = AuthSession.makeRedirectUri({ scheme: "nouru" });
      const clientId = getGoogleClientId();
      if (!clientId) {
        return { ok: false, error: backendResult.error || "Connexion Google non configuree. Ajoutez GOOGLE_OAUTH_CLIENT_ID/GOOGLE_OAUTH_CLIENT_SECRET cote serveur ou les Client IDs Google dans l'application." };
      }
      const discovery = {
        authorizationEndpoint: "https://accounts.google.com/o/oauth2/v2/auth",
        tokenEndpoint: "https://oauth2.googleapis.com/token",
      };
      const request = new AuthSession.AuthRequest({
        clientId,
        redirectUri,
        responseType: AuthSession.ResponseType.Code,
        scopes: ["openid", "profile", "email"],
        usePKCE: true,
        extraParams: { prompt: "select_account" },
      });
      const result = await request.promptAsync(discovery);
      if (result.type !== "success" || !result.params?.code) return { ok: false, error: "Connexion Google annulee." };
      const token = await AuthSession.exchangeCodeAsync(
        {
          clientId,
          code: result.params.code,
          redirectUri,
          extraParams: { code_verifier: request.codeVerifier || "" },
        },
        discovery
      );
      const accessToken = token.accessToken || token.access_token || "";
      const idToken = (token as any)?.idToken || (token as any)?.id_token || "";
      if (!accessToken && !idToken) return { ok: false, error: "Token Google introuvable." };
      const profile = accessToken ? await getGoogleProfile(accessToken) : await getGoogleProfileFromIdToken(idToken);
      if (!profile.provider_user_id) return { ok: false, error: "Identite Google invalide." };
      if (!profile.email_verified) return { ok: false, error: "Votre e-mail Google doit etre verifie." };
      return { ok: true, profile: { provider, provider_token: accessToken || idToken, ...profile } };
    }

    if (provider === "apple") {
      if (!AuthSession || !WebBrowser) {
        return { ok: false, error: "Connexion Apple indisponible sur cet appareil." };
      }
      WebBrowser.maybeCompleteAuthSession?.();
      const redirectUri = AuthSession.makeRedirectUri({ scheme: "nouru" });
      const appleClientId = getAppleClientId();
      if (!appleClientId) {
        return { ok: false, error: "Connexion Apple non configuree." };
      }
      const request = new AuthSession.AuthRequest({
        clientId: appleClientId,
        redirectUri,
        responseType: AuthSession.ResponseType.IdToken || "id_token",
        scopes: ["name", "email"],
      });
      const result = await request.promptAsync({
        authorizationEndpoint: "https://appleid.apple.com/auth/authorize",
      });
      const idToken = result?.params?.id_token || "";
      if (result.type !== "success" || !idToken) return { ok: false, error: "Connexion Apple annulee." };
      const payload = decodeJwtPayload(idToken);
      const providerUserId = String(payload.sub || "");
      if (!providerUserId) return { ok: false, error: "Identite Apple invalide." };
      return {
        ok: true,
        profile: {
          provider,
          provider_token: idToken,
          provider_user_id: providerUserId,
          email: String(payload.email || ""),
          name: String(payload.name || "Utilisateur Apple"),
          photo: "",
          email_verified: payload.email_verified === true || payload.email_verified === "true",
        },
      };
    }

    return { ok: false, error: "Methode OAuth non supportee." };
  } catch (error) {
    return { ok: false, error: error instanceof Error ? error.message : "Connexion sociale impossible." };
  }
}
