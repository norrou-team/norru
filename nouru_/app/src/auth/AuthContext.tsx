import React, { createContext, useCallback, useContext, useEffect, useMemo, useState } from "react";
import * as SecureStore from "expo-secure-store";

import { apiGetJson, apiPostJson } from "../api/http";
import { endpoints } from "../api/endpoints";
import { registerRemotePushToken } from "../utils/systemNotifications";
import { clearRuntimeAuth, setRuntimeAuth, setRuntimeRefreshHandler } from "./authSessionRuntime";
import { nodeAuthLogin, nodeAuthLogout, nodeAuthRefresh } from "./nodeAuthClient";

export type UserRole = "client" | "fournisseur" | "admin";

export type AuthUser = {
  id: number;
  name: string;
  email: string;
  phone?: string;
  type_user: UserRole;
  photo?: string | null;
  email_verified?: boolean;
  phone_verified?: boolean;
  buyer_mode?: boolean;
  auth_methods?: string[];
  // Champs fournisseur (présents si type_user === 'fournisseur')
  boutique_id?: number | null;
  nom_boutique?: string | null;
  type_boutique_id?: number | null;
  type_boutique_ids?: number[];
  description_boutique?: string | null;
  boutique_actif?: boolean;
  actif?: number;
};

type LoginResponse = {
  success: boolean;
  error?: string;
  message?: string;
  session_id?: string;
  jwt?: string;
  accessToken?: string;
  refreshToken?: string;
  expiresIn?: number;
  refreshExpiresIn?: number;
  email_verification_required?: boolean;
  email_sent?: boolean;
  mail_error?: string;
  pending_email?: string;
  masked_email?: string;
  expires_in?: number;
  retry_after?: number;
  code_status?: "incorrect" | "expired" | "locked";
  auth_methods?: string[];
  user?: AuthUser;
};

export type RegisterPayload = {
  name: string;
  email: string;
  password: string;
  phone?: string;
  country?: string;
  role?: "client" | "fournisseur";
  shop_name?: string;
  shop_city?: string;
  shop_address?: string;
  has_physical_shop?: boolean;
  type_boutique?: string | number;
  type_boutique_ids?: Array<string | number>;
  description?: string;
};

export type SocialLoginPayload = {
  provider: "google" | "facebook" | "apple";
  email?: string;
  name?: string;
  photo?: string;
  phone?: string;
  provider_user_id?: string;
  provider_token?: string;
  email_verified?: boolean;
};

type ProfileResponse = {
  success: boolean;
  error?: string;
  user?: {
    firstname?: string;
    lastname?: string;
    email?: string;
    display_name?: string;
    full_name?: string;
    photo?: string | null;
    phone?: string;
    address?: string;
    city?: string;
    country?: string;
    type_user?: UserRole;
    buyer_mode?: boolean;
  };
};

type AuthState = {
  ready: boolean;
  loading: boolean;
  sessionId: string | null;
  jwt: string | null;
  refreshToken: string | null;
  user: AuthUser | null;
  profile: ProfileResponse["user"] | null;
  login: (email: string, password: string) => Promise<{ ok: boolean; error?: string; user?: AuthUser; emailVerificationRequired?: boolean; pendingEmail?: string; emailSent?: boolean; mailError?: string; retryAfter?: number; expiresIn?: number; maskedEmail?: string }>;
  register: (payload: RegisterPayload) => Promise<{ ok: boolean; error?: string; emailVerificationRequired?: boolean; pendingEmail?: string; emailSent?: boolean; mailError?: string; retryAfter?: number; expiresIn?: number; maskedEmail?: string }>;
  requestAccountEmailVerification: (email: string) => Promise<{ ok: boolean; error?: string; emailSent?: boolean; retryAfter?: number; expiresIn?: number; maskedEmail?: string }>;
  requestEmailOtp: (email: string) => Promise<{ ok: boolean; error?: string; retryAfter?: number; purpose?: "activation" | "login" }>;
  verifyEmailOtp: (email: string, code: string, name?: string, phone?: string) => Promise<{ ok: boolean; error?: string; user?: AuthUser; codeStatus?: "incorrect" | "expired" | "locked" }>;
  confirmAccountEmail: (code: string, email?: string) => Promise<{ ok: boolean; error?: string; codeStatus?: "incorrect" | "expired" | "locked" }>;
  requestPhoneOtp: (phone: string) => Promise<{ ok: boolean; error?: string }>;
  verifyPhoneOtp: (phone: string, code: string, name?: string, email?: string) => Promise<{ ok: boolean; error?: string; user?: AuthUser }>;
  requestPasswordReset: (email: string) => Promise<{ ok: boolean; error?: string }>;
  confirmPasswordReset: (token: string, password: string) => Promise<{ ok: boolean; error?: string }>;
  socialLogin: (payload: SocialLoginPayload) => Promise<{ ok: boolean; error?: string; user?: AuthUser }>;
  acceptOAuthSession: (payload: {
    session_id: string;
    accessToken?: string;
    jwt?: string;
    refreshToken?: string;
    expiresIn?: number;
    user: AuthUser;
  }) => Promise<{ ok: boolean; error?: string; user?: AuthUser }>;
  createBoutique: (payload: Omit<RegisterPayload, "name" | "password" | "role">) => Promise<{ ok: boolean; error?: string }>;
  refreshSession: () => Promise<{ ok: boolean; error?: string }>;
  biometricAvailable: boolean;
  biometricEnabled: boolean;
  activationJustCompleted: boolean;
  clearActivationWelcome: () => void;
  enableBiometric: () => Promise<{ ok: boolean; error?: string }>;
  disableBiometric: () => Promise<{ ok: boolean; error?: string }>;
  unlockWithBiometric: () => Promise<{ ok: boolean; error?: string }>;
  logout: () => Promise<void>;
  refreshProfile: () => Promise<void>;
  refreshMyBoutique: () => Promise<void>;
};

const SESSION_KEY = "nouru.session_id";
const USER_KEY = "nouru.user";
const JWT_KEY = "nouru.jwt";
const REFRESH_TOKEN_KEY = "nouru.refresh_token";
const BIOMETRIC_KEY = "nouru.biometric_enabled";
const BIOMETRIC_SESSION_KEY = "nouru.biometric_session";

const AuthContext = createContext<AuthState | null>(null);

let cachedLocalAuthenticationModule: any | undefined;

type BiometricSessionSnapshot = {
  sessionId: string;
  user: AuthUser;
  jwt?: string | null;
  refreshToken?: string | null;
  savedAt: string;
};

function getLocalAuthenticationModule(): any | null {
  if (cachedLocalAuthenticationModule !== undefined) return cachedLocalAuthenticationModule;
  try {
    const mod = require("expo-local-authentication");
    cachedLocalAuthenticationModule = mod || null;
  } catch {
    cachedLocalAuthenticationModule = null;
  }
  return cachedLocalAuthenticationModule;
}

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [ready, setReady] = useState(false);
  const [loading, setLoading] = useState(false);
  const [sessionId, setSessionId] = useState<string | null>(null);
  const [jwt, setJwt] = useState<string | null>(null);
  const [refreshToken, setRefreshToken] = useState<string | null>(null);
  const [user, setUser] = useState<AuthUser | null>(null);
  const [profile, setProfile] = useState<ProfileResponse["user"] | null>(null);
  const [biometricAvailable, setBiometricAvailable] = useState(false);
  const [biometricEnabled, setBiometricEnabled] = useState(false);
  const [activationJustCompleted, setActivationJustCompleted] = useState(false);
  const [sessionChecked, setSessionChecked] = useState(false);

  const persistBiometricSnapshot = useCallback(async (
    sid: string | null,
    nextUser: AuthUser | null,
    nextJwt?: string | null,
    nextRefreshToken?: string | null
  ) => {
    if (!sid || !nextUser) return;
    const enabled = await SecureStore.getItemAsync(BIOMETRIC_KEY);
    if (enabled !== "1") return;
    const snapshot: BiometricSessionSnapshot = {
      sessionId: sid,
      user: nextUser,
      jwt: nextJwt || null,
      refreshToken: nextRefreshToken || null,
      savedAt: new Date().toISOString(),
    };
    await SecureStore.setItemAsync(BIOMETRIC_SESSION_KEY, JSON.stringify(snapshot));
  }, []);

  useEffect(() => {
    let mounted = true;
    (async () => {
      try {
        const sid = await SecureStore.getItemAsync(SESSION_KEY);
        const userStr = await SecureStore.getItemAsync(USER_KEY);
        const jwtStr = await SecureStore.getItemAsync(JWT_KEY);
        const refreshStr = await SecureStore.getItemAsync(REFRESH_TOKEN_KEY);
        const biometric = await SecureStore.getItemAsync(BIOMETRIC_KEY);
        if (!mounted) return;
        if (sid) setSessionId(sid);
        if (userStr) setUser(JSON.parse(userStr));
        if (jwtStr) setJwt(jwtStr);
        if (refreshStr) setRefreshToken(refreshStr);
        setRuntimeAuth({ sessionId: sid, jwt: jwtStr, refreshToken: refreshStr, deviceName: "NOURU mobile" });
        setBiometricEnabled(biometric === "1");
      } catch {
        // ignore
      } finally {
        if (mounted) setReady(true);
      }
    })();
    return () => {
      mounted = false;
    };
  }, []);

  const login = useCallback(async (email: string, password: string) => {
    setLoading(true);
    try {
      const nodeLogin = await nodeAuthLogin(email, password);
      if (nodeLogin.available && nodeLogin.ok) {
        const sid = nodeLogin.data.session_id || null;
        const nextUser = nodeLogin.data.user || null;
        const nextJwt = nodeLogin.data.accessToken || nodeLogin.data.jwt || null;
        const nextRefreshToken = nodeLogin.data.refreshToken || null;
        if (!sid || !nextUser) return { ok: false, error: "RÃ©ponse auth Node invalide" };

        setSessionId(sid);
        setJwt(nextJwt);
        setRefreshToken(nextRefreshToken);
        setRuntimeAuth({ sessionId: sid, jwt: nextJwt, refreshToken: nextRefreshToken, deviceName: "NOURU mobile" });
        setUser(nextUser);
        setProfile(null);
        await SecureStore.setItemAsync(SESSION_KEY, sid);
        await SecureStore.setItemAsync(USER_KEY, JSON.stringify(nextUser));
        if (nextJwt) await SecureStore.setItemAsync(JWT_KEY, nextJwt);
        else await SecureStore.deleteItemAsync(JWT_KEY);
        if (nextRefreshToken) await SecureStore.setItemAsync(REFRESH_TOKEN_KEY, nextRefreshToken);
        else await SecureStore.deleteItemAsync(REFRESH_TOKEN_KEY);
        await persistBiometricSnapshot(sid, nextUser, nextJwt, nextRefreshToken);
        return { ok: true, user: nextUser };
      }
      if (nodeLogin.available && !nodeLogin.ok && nodeLogin.status && nodeLogin.status < 500) {
        return { ok: false, error: nodeLogin.error };
      }

      const result = await apiPostJson<LoginResponse>(
        endpoints.auth.mobileAuth.path,
        { action: "email_login", identifier: email, email, password },
        { timeoutMs: 9000 }
      );
      if (!result.ok) return { ok: false, error: result.error };
      if (result.data.email_verification_required) {
        return {
          ok: false,
          error: result.data.error || result.data.message || "Votre compte n'est pas encore active. Verifiez votre e-mail.",
          emailVerificationRequired: true,
          pendingEmail: result.data.pending_email || email,
          emailSent: result.data.email_sent === true,
          mailError: result.data.mail_error,
          retryAfter: result.data.retry_after,
          expiresIn: result.data.expires_in,
          maskedEmail: result.data.masked_email,
        };
      }
      if (!result.data.success) return { ok: false, error: result.data.error || "Connexion impossible" };

      const sid = result.data.session_id || null;
      const nextUser = result.data.user || null;
      const nextJwt = result.data.accessToken || result.data.jwt || null;
      const nextRefreshToken = result.data.refreshToken || null;
      if (!sid || !nextUser) return { ok: false, error: "Réponse serveur invalide" };

      setSessionId(sid);
      setJwt(nextJwt);
      setRefreshToken(nextRefreshToken);
      setRuntimeAuth({ sessionId: sid, jwt: nextJwt, refreshToken: nextRefreshToken, deviceName: "NOURU mobile" });
      setUser(nextUser);
      setProfile(null);

      await SecureStore.setItemAsync(SESSION_KEY, sid);
      await SecureStore.setItemAsync(USER_KEY, JSON.stringify(nextUser));
      if (nextJwt) await SecureStore.setItemAsync(JWT_KEY, nextJwt);
      else await SecureStore.deleteItemAsync(JWT_KEY);
      if (nextRefreshToken) await SecureStore.setItemAsync(REFRESH_TOKEN_KEY, nextRefreshToken);
      else await SecureStore.deleteItemAsync(REFRESH_TOKEN_KEY);
      await persistBiometricSnapshot(sid, nextUser, nextJwt, nextRefreshToken);

      return { ok: true, user: nextUser };
    } finally {
      setLoading(false);
    }
  }, [persistBiometricSnapshot]);

  useEffect(() => {
    let mounted = true;
    (async () => {
      const LocalAuthentication = getLocalAuthenticationModule();
      if (!LocalAuthentication) return;
      try {
        const hasHardware = await LocalAuthentication.hasHardwareAsync();
        const isEnrolled = await LocalAuthentication.isEnrolledAsync();
        if (mounted) setBiometricAvailable(!!hasHardware && !!isEnrolled);
      } catch {
        if (mounted) setBiometricAvailable(false);
      }
    })();
    return () => {
      mounted = false;
    };
  }, []);

  const persistLogin = useCallback(async (payload: LoginResponse) => {
    const sid = payload.session_id || null;
    const nextUser = payload.user || null;
    const nextJwt = payload.accessToken || payload.jwt || null;
    const nextRefreshToken = payload.refreshToken || null;
    if (!sid || !nextUser) return { ok: false, error: "Réponse serveur invalide" };

    setSessionId(sid);
    setJwt(nextJwt);
    setRefreshToken(nextRefreshToken);
    setRuntimeAuth({ sessionId: sid, jwt: nextJwt, refreshToken: nextRefreshToken, deviceName: "NOURU mobile" });
    setUser(nextUser);
    setProfile(null);
    await SecureStore.setItemAsync(SESSION_KEY, sid);
    await SecureStore.setItemAsync(USER_KEY, JSON.stringify(nextUser));
    if (nextJwt) await SecureStore.setItemAsync(JWT_KEY, nextJwt);
    else await SecureStore.deleteItemAsync(JWT_KEY);
    if (nextRefreshToken) await SecureStore.setItemAsync(REFRESH_TOKEN_KEY, nextRefreshToken);
    else await SecureStore.deleteItemAsync(REFRESH_TOKEN_KEY);
    await persistBiometricSnapshot(sid, nextUser, nextJwt, nextRefreshToken);
    return { ok: true, user: nextUser };
  }, [persistBiometricSnapshot]);

  const register = useCallback(async (payload: RegisterPayload) => {
    setLoading(true);
    try {
      const res = await apiPostJson<LoginResponse>(
        endpoints.auth.mobileAuth.path,
        { action: "register", ...payload },
        { timeoutMs: 10000 }
      );
      if (!res.ok) return { ok: false, error: res.error };
      if (!res.data.success) return { ok: false, error: res.data.error || "Inscription impossible" };
      if (res.data.email_verification_required) {
        return {
          ok: true,
          emailVerificationRequired: true,
          pendingEmail: res.data.pending_email || payload.email,
          emailSent: res.data.email_sent === true,
          mailError: res.data.mail_error,
          retryAfter: res.data.retry_after,
          expiresIn: res.data.expires_in,
          maskedEmail: res.data.masked_email,
        };
      }
      const persisted = await persistLogin(res.data);
      return persisted.ok ? { ...persisted, emailVerificationRequired: false } : persisted;
    } finally {
      setLoading(false);
    }
  }, [persistLogin]);

  const requestAccountEmailVerification = useCallback(async (email: string) => {
    setLoading(true);
    try {
      type Resp = { success: boolean; error?: string; email_sent?: boolean; retry_after?: number; expires_in?: number; masked_email?: string; mail_error?: string };
      const res = await apiPostJson<Resp>(
        endpoints.auth.mobileAuth.path,
        { action: "request_email_verification", email },
        { sessionId, jwt, timeoutMs: 10000 }
      );
      if (!res.ok) return { ok: false, error: res.error };
      if (!res.data.success) return { ok: false, error: res.data.mail_error || res.data.error || "Envoi du code impossible", retryAfter: res.data.retry_after, expiresIn: res.data.expires_in, maskedEmail: res.data.masked_email };
      return { ok: true, emailSent: res.data.email_sent === true, retryAfter: res.data.retry_after, expiresIn: res.data.expires_in, maskedEmail: res.data.masked_email };
    } finally {
      setLoading(false);
    }
  }, [jwt, sessionId]);

  const confirmAccountEmail = useCallback(async (code: string, email?: string) => {
    const cleanEmail = (email || "").trim().toLowerCase();
    if (!sessionId && !cleanEmail) return { ok: false, error: "E-mail requis pour activer le compte" };
    setLoading(true);
    try {
      const res = await apiPostJson<LoginResponse>(
        endpoints.auth.mobileAuth.path,
        { action: "confirm_email_verification", code, email: cleanEmail || undefined },
        { sessionId, jwt, timeoutMs: 10000 }
      );
      if (!res.ok) return { ok: false, error: res.error };
      if (!res.data.success) return { ok: false, error: res.data.error || "Verification e-mail impossible", codeStatus: res.data.code_status };
      const persisted = await persistLogin(res.data);
      if (persisted.ok) setActivationJustCompleted(true);
      return persisted;
    } finally {
      setLoading(false);
    }
  }, [jwt, persistLogin, sessionId]);

  const requestEmailOtp = useCallback(async (email: string) => {
    setLoading(true);
    try {
      type Resp = { success: boolean; error?: string; message?: string; retry_after?: number; otp_purpose?: "activation" | "login" };
      const res = await apiPostJson<Resp>(
        endpoints.auth.mobileAuth.path,
        { action: "request_email_otp", email },
        { timeoutMs: 10000 }
      );
      if (!res.ok) return { ok: false, error: res.error };
      if (!res.data.success) return { ok: false, error: res.data.error || "Code e-mail impossible", retryAfter: res.data.retry_after };
      return { ok: true, purpose: res.data.otp_purpose };
    } finally {
      setLoading(false);
    }
  }, []);

  const verifyEmailOtp = useCallback(async (email: string, code: string, name?: string, phone?: string) => {
    setLoading(true);
    try {
      const res = await apiPostJson<LoginResponse>(
        endpoints.auth.mobileAuth.path,
        { action: "verify_email_otp", email, code, name, phone },
        { timeoutMs: 10000 }
      );
      if (!res.ok) return { ok: false, error: res.error };
      if (!res.data.success) return { ok: false, error: res.data.error || "Verification e-mail impossible", codeStatus: res.data.code_status };
      return persistLogin(res.data);
    } finally {
      setLoading(false);
    }
  }, [persistLogin]);

  const requestPhoneOtp = useCallback(async (phone: string) => {
    setLoading(true);
    try {
      type Resp = { success: boolean; error?: string; message?: string };
      const res = await apiPostJson<Resp>(
        endpoints.auth.mobileAuth.path,
        { action: "request_phone_otp", phone },
        { timeoutMs: 10000 }
      );
      if (!res.ok) return { ok: false, error: res.error };
      if (!res.data.success) return { ok: false, error: res.data.error || "Code OTP impossible" };
      return { ok: true };
    } finally {
      setLoading(false);
    }
  }, []);

  const verifyPhoneOtp = useCallback(async (phone: string, code: string, name?: string, email?: string) => {
    setLoading(true);
    try {
      const res = await apiPostJson<LoginResponse>(
        endpoints.auth.mobileAuth.path,
        { action: "verify_phone_otp", phone, code, name, email },
        { timeoutMs: 10000 }
      );
      if (!res.ok) return { ok: false, error: res.error };
      if (!res.data.success) return { ok: false, error: res.data.error || "Verification OTP impossible" };
      return persistLogin(res.data);
    } finally {
      setLoading(false);
    }
  }, [persistLogin]);

  const requestPasswordReset = useCallback(async (email: string) => {
    setLoading(true);
    try {
      type Resp = { success: boolean; error?: string };
      const res = await apiPostJson<Resp>(
        endpoints.auth.mobileAuth.path,
        { action: "request_reset", email },
        { timeoutMs: 10000 }
      );
      if (!res.ok) return { ok: false, error: res.error };
      if (!res.data.success) return { ok: false, error: res.data.error || "Réinitialisation impossible" };
      return { ok: true };
    } finally {
      setLoading(false);
    }
  }, []);

  const confirmPasswordReset = useCallback(async (token: string, password: string) => {
    setLoading(true);
    try {
      const res = await apiPostJson<LoginResponse>(
        endpoints.auth.mobileAuth.path,
        { action: "confirm_reset", token, password },
        { timeoutMs: 10000 }
      );
      if (!res.ok) return { ok: false, error: res.error };
      if (!res.data.success) return { ok: false, error: res.data.error || "Réinitialisation impossible" };
      return persistLogin(res.data);
    } finally {
      setLoading(false);
    }
  }, [persistLogin]);

  const socialLogin = useCallback(async (payload: SocialLoginPayload) => {
    setLoading(true);
    try {
      const res = await apiPostJson<LoginResponse>(
        endpoints.auth.mobileAuth.path,
        { action: "social_login", ...payload },
        { timeoutMs: 10000 }
      );
      if (!res.ok) return { ok: false, error: res.error };
      if (!res.data.success) return { ok: false, error: res.data.error || "Connexion sociale impossible" };
      return persistLogin(res.data);
    } finally {
      setLoading(false);
    }
  }, [persistLogin]);

  const acceptOAuthSession = useCallback(async (payload: {
    session_id: string;
    accessToken?: string;
    jwt?: string;
    refreshToken?: string;
    expiresIn?: number;
    user: AuthUser;
  }) => {
    return persistLogin({
      success: true,
      session_id: payload.session_id,
      accessToken: payload.accessToken,
      jwt: payload.jwt,
      refreshToken: payload.refreshToken,
      expiresIn: payload.expiresIn,
      user: payload.user,
    });
  }, [persistLogin]);

  const refreshSession = useCallback(async () => {
    if (!sessionId && !refreshToken) return { ok: false, error: "Session requise" };
    if (refreshToken) {
      const nodeRefresh = await nodeAuthRefresh(refreshToken, sessionId);
      if (nodeRefresh.available && nodeRefresh.ok) return persistLogin(nodeRefresh.data);
      if (nodeRefresh.available && !nodeRefresh.ok && nodeRefresh.status === 401) {
        return { ok: false, error: nodeRefresh.error || "Session invalide" };
      }

      const refreshed = await apiPostJson<LoginResponse>(
        endpoints.auth.mobileAuth.path,
        { action: "refresh_token", refresh_token: refreshToken },
        { sessionId, jwt, timeoutMs: 9000, allowAuthReplay: false }
      );
      if (refreshed.ok && refreshed.data.success) return persistLogin(refreshed.data);
      if (refreshed.ok && !refreshed.data.success && refreshed.data.error !== "Session expiree. Reconnectez-vous.") {
        return { ok: false, error: refreshed.data.error || "Session invalide" };
      }
    }
    const res = await apiPostJson<LoginResponse>(
      endpoints.auth.mobileAuth.path,
      { action: "session" },
      { sessionId, jwt, timeoutMs: 9000, allowAuthReplay: false }
    );
    if (!res.ok) return { ok: false, error: res.error };
    if (!res.data.success) return { ok: false, error: res.data.error || "Session invalide" };
    return persistLogin(res.data);
  }, [jwt, persistLogin, refreshToken, sessionId]);

  useEffect(() => {
    setRuntimeRefreshHandler(() => refreshSession());
    return () => setRuntimeRefreshHandler(null);
  }, [refreshSession]);

  const enableBiometric = useCallback(async () => {
    if (!sessionId || !user) return { ok: false, error: "Connectez-vous d'abord." };
    const LocalAuthentication = getLocalAuthenticationModule();
    if (!LocalAuthentication) return { ok: false, error: "Module biometrie non installe." };
    try {
      const result = await LocalAuthentication.authenticateAsync({
        promptMessage: "Activer la connexion biometrique Nouru",
        cancelLabel: "Annuler",
        disableDeviceFallback: false,
      });
      if (!result.success) return { ok: false, error: "Authentification biometrique annulee." };
      await SecureStore.setItemAsync(BIOMETRIC_KEY, "1");
      const snapshot: BiometricSessionSnapshot = {
        sessionId,
        user,
        jwt: jwt || null,
        refreshToken: refreshToken || null,
        savedAt: new Date().toISOString(),
      };
      await SecureStore.setItemAsync(BIOMETRIC_SESSION_KEY, JSON.stringify(snapshot));
      setBiometricEnabled(true);
      return { ok: true };
    } catch {
      return { ok: false, error: "Biometrie indisponible sur cet appareil." };
    }
  }, [jwt, refreshToken, sessionId, user]);

  const disableBiometric = useCallback(async () => {
    try {
      await SecureStore.deleteItemAsync(BIOMETRIC_KEY);
      await SecureStore.deleteItemAsync(BIOMETRIC_SESSION_KEY);
      setBiometricEnabled(false);
      return { ok: true };
    } catch {
      return { ok: false, error: "Désactivation biométrique impossible pour le moment." };
    }
  }, []);

  const unlockWithBiometric = useCallback(async () => {
    const LocalAuthentication = getLocalAuthenticationModule();
    if (!LocalAuthentication) return { ok: false, error: "Module biometrie non installe." };
    try {
      const result = await LocalAuthentication.authenticateAsync({
        promptMessage: "Deverrouiller Nouru",
        cancelLabel: "Annuler",
        disableDeviceFallback: false,
      });
      if (!result.success) return { ok: false, error: "Biometrie non reconnue. Reessayez ou utilisez une autre methode de connexion." };
      const sid = await SecureStore.getItemAsync(SESSION_KEY);
      const userStr = await SecureStore.getItemAsync(USER_KEY);
      const jwtStr = await SecureStore.getItemAsync(JWT_KEY);
      const refreshStr = await SecureStore.getItemAsync(REFRESH_TOKEN_KEY);
      let nextSid = sid;
      let nextUserStr = userStr;
      let nextJwt = jwtStr;
      let nextRefresh = refreshStr;
      if (!nextSid || !nextUserStr) {
        const snapshotStr = await SecureStore.getItemAsync(BIOMETRIC_SESSION_KEY);
        if (snapshotStr) {
          try {
            const snapshot = JSON.parse(snapshotStr) as BiometricSessionSnapshot;
            if (snapshot?.sessionId && snapshot?.user) {
              nextSid = snapshot.sessionId;
              nextUserStr = JSON.stringify(snapshot.user);
              nextJwt = snapshot.jwt || null;
              nextRefresh = snapshot.refreshToken || null;
              await SecureStore.setItemAsync(SESSION_KEY, nextSid);
              await SecureStore.setItemAsync(USER_KEY, nextUserStr);
              if (nextJwt) await SecureStore.setItemAsync(JWT_KEY, nextJwt);
              else await SecureStore.deleteItemAsync(JWT_KEY);
              if (nextRefresh) await SecureStore.setItemAsync(REFRESH_TOKEN_KEY, nextRefresh);
              else await SecureStore.deleteItemAsync(REFRESH_TOKEN_KEY);
            }
          } catch {
            // Invalid snapshot: fall through to the professional error below.
          }
        }
      }
      if (!nextSid || !nextUserStr) {
        return { ok: false, error: "Aucune session securisee n'est disponible sur cet appareil. Connectez-vous une fois, puis reactivez la biometrie dans votre profil." };
      }
      const parsedUser = JSON.parse(nextUserStr) as AuthUser;
      setSessionId(nextSid);
      setUser(parsedUser);
      setJwt(nextJwt);
      setRefreshToken(nextRefresh);
      setBiometricEnabled(true);
      setRuntimeAuth({ sessionId: nextSid, jwt: nextJwt, refreshToken: nextRefresh, deviceName: "NOURU mobile" });
      await persistBiometricSnapshot(nextSid, parsedUser, nextJwt, nextRefresh);
      return { ok: true };
    } catch {
      return { ok: false, error: "Deverrouillage impossible." };
    }
  }, []);
  const createBoutique = useCallback(async (payload: Omit<RegisterPayload, "name" | "password" | "role">) => {
    if (!sessionId) return { ok: false, error: "Session requise" };
    setLoading(true);
    try {
      const res = await apiPostJson<LoginResponse>(
        endpoints.auth.mobileAuth.path,
        { action: "create_boutique", ...payload },
        { sessionId, timeoutMs: 10000 }
      );
      if (!res.ok) return { ok: false, error: res.error };
      if (!res.data.success) return { ok: false, error: res.data.error || "Création boutique impossible" };
      return persistLogin(res.data);
    } finally {
      setLoading(false);
    }
  }, [persistLogin, sessionId]);

  const logout = useCallback(async () => {
    const sid = sessionId;
    const tokenToRevoke = refreshToken;
    let keepBiometricSession = false;
    try {
      keepBiometricSession = (await SecureStore.getItemAsync(BIOMETRIC_KEY)) === "1";
      if (keepBiometricSession && sid && user) {
        const snapshot: BiometricSessionSnapshot = {
          sessionId: sid,
          user,
          jwt: jwt || null,
          refreshToken: refreshToken || null,
          savedAt: new Date().toISOString(),
        };
        await SecureStore.setItemAsync(BIOMETRIC_SESSION_KEY, JSON.stringify(snapshot));
      }
    } catch {
      keepBiometricSession = false;
    }
    setSessionId(null);
    setJwt(null);
    setRefreshToken(null);
    clearRuntimeAuth();
    setUser(null);
    setProfile(null);

    try {
      await SecureStore.deleteItemAsync(SESSION_KEY);
      await SecureStore.deleteItemAsync(USER_KEY);
      await SecureStore.deleteItemAsync(JWT_KEY);
      await SecureStore.deleteItemAsync(REFRESH_TOKEN_KEY);
    } catch {
      // ignore
    }

    if (sid && !keepBiometricSession) {
      await nodeAuthLogout(tokenToRevoke, sid);
      await apiPostJson(endpoints.auth.mobileAuth.path, { action: "logout_device", refresh_token: tokenToRevoke }, { sessionId: sid, jwt, timeoutMs: 6000 });
      await apiPostJson(endpoints.auth.logoutCustomer.path, {}, { sessionId: sid });
    }
  }, [jwt, refreshToken, sessionId, user]);

  useEffect(() => {
    if (!ready || sessionChecked || !sessionId) return;
    setSessionChecked(true);
    void refreshSession().then((res) => {
      if (res.ok) return;
      if (res.error === "unauthorized" || res.error === "Session invalide") {
        void logout();
      }
    });
  }, [ready, refreshSession, sessionChecked, sessionId, logout]);

  const refreshProfile = useCallback(async () => {
    if (!sessionId) return;
    const res = await apiGetJson<ProfileResponse>(endpoints.profile.getProfile.path, { sessionId });
    if (res.ok && res.data.success && res.data.user) {
      setProfile(res.data.user);
      if (typeof res.data.user.buyer_mode === "boolean") {
        setUser((current) => {
          if (!current) return current;
          const nextUser = { ...current, buyer_mode: res.data.user?.buyer_mode === true };
          void SecureStore.setItemAsync(USER_KEY, JSON.stringify(nextUser)).catch(() => undefined);
          return nextUser;
        });
      }
    }
  }, [sessionId]);

  const refreshMyBoutique = useCallback(async () => {
    if (!sessionId || !user || user.type_user !== "fournisseur") return;
    type Resp = { success: boolean; boutique?: { boutique_id: number; nom_boutique: string; type_boutique_id: number; type_boutique_ids?: number[]; description_boutique?: string; boutique_actif?: boolean; actif?: number } };
    const res = await apiGetJson<Resp>(endpoints.auth.getMyBoutique.path, { sessionId });
    if (res.ok && res.data.success && res.data.boutique) {
      const b = res.data.boutique;
      const nextUser: AuthUser = {
        ...user,
        boutique_id: b.boutique_id,
        nom_boutique: b.nom_boutique,
        type_boutique_id: b.type_boutique_id,
        type_boutique_ids: b.type_boutique_ids,
        description_boutique: b.description_boutique,
        boutique_actif: b.boutique_actif ?? (typeof b.actif === "number" ? b.actif === 1 : user.boutique_actif),
        actif: b.actif,
      };
      setUser(nextUser);
      try { await SecureStore.setItemAsync(USER_KEY, JSON.stringify(nextUser)); } catch { /* ignore */ }
    }
  }, [sessionId, user]);

  const clearActivationWelcome = useCallback(() => {
    setActivationJustCompleted(false);
  }, []);

  // Hydrate boutique infos après login si fournisseur sans boutique_id en cache.
  useEffect(() => {
    if (user && user.type_user === "fournisseur" && !user.boutique_id && sessionId) {
      void refreshMyBoutique();
    }
  }, [user, sessionId, refreshMyBoutique]);

  useEffect(() => {
    if (!sessionId || !user) return;
    void registerRemotePushToken(sessionId);
  }, [sessionId, user]);

  const value = useMemo<AuthState>(
    () => ({
      ready,
      loading,
      sessionId,
      jwt,
      refreshToken,
      user,
      profile,
      login,
      register,
      requestAccountEmailVerification,
      requestEmailOtp,
      verifyEmailOtp,
      confirmAccountEmail,
      requestPhoneOtp,
      verifyPhoneOtp,
      requestPasswordReset,
      confirmPasswordReset,
      socialLogin,
      acceptOAuthSession,
      createBoutique,
      refreshSession,
      biometricAvailable,
      biometricEnabled,
      activationJustCompleted,
      clearActivationWelcome,
      enableBiometric,
      disableBiometric,
      unlockWithBiometric,
      logout,
      refreshProfile,
      refreshMyBoutique,
    }),
    [
      ready,
      loading,
      sessionId,
      jwt,
      refreshToken,
      user,
      profile,
      login,
      register,
      requestAccountEmailVerification,
      requestEmailOtp,
      verifyEmailOtp,
      confirmAccountEmail,
      requestPhoneOtp,
      verifyPhoneOtp,
      requestPasswordReset,
      confirmPasswordReset,
      socialLogin,
      acceptOAuthSession,
      createBoutique,
      refreshSession,
      biometricAvailable,
      biometricEnabled,
      activationJustCompleted,
      clearActivationWelcome,
      enableBiometric,
      disableBiometric,
      unlockWithBiometric,
      logout,
      refreshProfile,
      refreshMyBoutique,
    ]
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  const ctx = useContext(AuthContext);
  if (!ctx) throw new Error("useAuth must be used within AuthProvider");
  return ctx;
}
