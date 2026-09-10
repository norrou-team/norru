import React, { useEffect, useMemo, useState } from "react";
import {
  ActivityIndicator,
  Image,
  KeyboardAvoidingView,
  Modal,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from "react-native";
import { Ionicons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";
import * as ImagePicker from "expo-image-picker";
import { SafeAreaView, useSafeAreaInsets } from "react-native-safe-area-context";

import { useAuth, type UserRole } from "../auth/AuthContext";
import { authenticateWithOAuth, isGoogleOAuthConfigured } from "../auth/oauthClient";
import { apiPostJson } from "../api/http";
import { endpoints } from "../api/endpoints";
import { useI18n } from "../context/I18nContext";
import { languageMeta, type LanguageCode } from "../i18n/translations";
import { useTheme } from "../context/ThemeContext";
import type { AppColors } from "../theme/colors";

type Mode = "login" | "signup";
type SocialProvider = "google";
type AccountRole = "client" | "vendor";
type LoginMethod = "email" | "emailOtp" | "phone";
type PasswordStrength = {
  score: number;
  label: "Faible" | "Moyen" | "Puissant";
  hint: string;
  color: string;
};

const COUNTRIES: { iso: string; code: string; name: string; defaultCity: string }[] = [
  { iso: "CD", code: "+243", name: "République démocratique du Congo", defaultCity: "Kinshasa" },
  { iso: "CG", code: "+242", name: "Congo-Brazzaville", defaultCity: "Brazzaville" },
  { iso: "FR", code: "+33", name: "France", defaultCity: "Paris" },
  { iso: "BE", code: "+32", name: "Belgique", defaultCity: "Bruxelles" },
  { iso: "CH", code: "+41", name: "Suisse", defaultCity: "Genève" },
  { iso: "CA", code: "+1", name: "Canada", defaultCity: "Montréal" },
  { iso: "US", code: "+1", name: "États-Unis", defaultCity: "New York" },
  { iso: "GB", code: "+44", name: "Royaume-Uni", defaultCity: "Londres" },
  { iso: "KE", code: "+254", name: "Kenya", defaultCity: "Nairobi" },
  { iso: "TZ", code: "+255", name: "Tanzanie", defaultCity: "Dar es Salaam" },
  { iso: "UG", code: "+256", name: "Ouganda", defaultCity: "Kampala" },
  { iso: "RW", code: "+250", name: "Rwanda", defaultCity: "Kigali" },
  { iso: "BI", code: "+257", name: "Burundi", defaultCity: "Bujumbura" },
  { iso: "ZA", code: "+27", name: "Afrique du Sud", defaultCity: "Johannesburg" },
  { iso: "NG", code: "+234", name: "Nigeria", defaultCity: "Lagos" },
  { iso: "CI", code: "+225", name: "Côte d'Ivoire", defaultCity: "Abidjan" },
  { iso: "SN", code: "+221", name: "Sénégal", defaultCity: "Dakar" },
  { iso: "CM", code: "+237", name: "Cameroun", defaultCity: "Douala" },
  { iso: "MA", code: "+212", name: "Maroc", defaultCity: "Casablanca" },
  { iso: "DZ", code: "+213", name: "Algérie", defaultCity: "Alger" },
  { iso: "TN", code: "+216", name: "Tunisie", defaultCity: "Tunis" },
  { iso: "EG", code: "+20", name: "Égypte", defaultCity: "Le Caire" },
  { iso: "CN", code: "+86", name: "Chine", defaultCity: "Guangzhou" },
];

type SocialAction = {
  id: SocialProvider | "phoneOtp";
  provider?: SocialProvider;
  icon: keyof typeof Ionicons.glyphMap;
  label: string;
  iconColor: string;
  iconBackground: string;
};

type ShopType = { id: number; name: string };

function getPasswordStrength(value: string): PasswordStrength {
  let score = 0;
  if (value.length >= 8) score += 1;
  if (value.length >= 12) score += 1;
  if (/[A-Z]/.test(value) && /[a-z]/.test(value)) score += 1;
  if (/\d/.test(value)) score += 1;
  if (/[^A-Za-z0-9]/.test(value)) score += 1;

  if (score >= 4) {
    return { score: 3, label: "Puissant", hint: "Tres bon niveau pour proteger votre compte.", color: "#22C55E" };
  }
  if (score >= 2) {
    return { score: 2, label: "Moyen", hint: "Ajoutez majuscule, chiffre ou symbole pour renforcer.", color: "#F59E0B" };
  }
  return { score: value.length ? 1 : 0, label: "Faible", hint: "Minimum 8 caracteres, avec lettres et chiffres.", color: "#EF4444" };
}

const COUNTRY_CALLING_CODE: Record<string, string> = {
  CD: "+243",
  CG: "+242",
  FR: "+33",
  US: "+1",
  CA: "+1",
  BE: "+32",
  CH: "+41",
  GB: "+44",
  KE: "+254",
  TZ: "+255",
  UG: "+256",
  RW: "+250",
  BI: "+257",
  ZA: "+27",
};

const LOGIN_HERO_IMAGE = "https://images.unsplash.com/photo-1524504388940-b1c1722653e1?auto=format&fit=crop&w=900&q=80";

function isoToFlagEmoji(iso: string) {
  const code = iso.trim().toUpperCase();
  if (code.length !== 2) return "🌍";
  const chars = [...code].map((char) => 127397 + char.charCodeAt(0));
  return String.fromCodePoint(...chars);
}

function getDefaultCityForCountry(iso: string) {
  return COUNTRIES.find((country) => country.iso === iso)?.defaultCity || "";
}

type Props = {
  onClose?: () => void;
  onAuthenticated?: (role: UserRole) => void;
  initialMode?: Mode;
  initialAccountRole?: AccountRole;
};

type FieldProps = {
  label: string;
  value: string;
  onChangeText: (value: string) => void;
  placeholder: string;
  iconName: keyof typeof Ionicons.glyphMap;
  keyboardType?: "default" | "email-address" | "phone-pad";
  secureTextEntry?: boolean;
  trailingIconName?: keyof typeof Ionicons.glyphMap;
  onTrailingPress?: () => void;
  autoCapitalize?: "none" | "words";
  hideLabel?: boolean;
};

export default function AuthScreenVisual({ onClose, onAuthenticated, initialMode = "login", initialAccountRole = "client" }: Props) {
  const {
    login,
    register,
    confirmAccountEmail,
    requestAccountEmailVerification,
    requestEmailOtp,
    verifyEmailOtp,
    requestPhoneOtp,
    verifyPhoneOtp,
    requestPasswordReset,
    socialLogin: runSocialLogin,
    acceptOAuthSession,
    biometricAvailable,
    biometricEnabled,
    enableBiometric,
    unlockWithBiometric,
    loading,
  } = useAuth();
  const { colors, mode: themeMode } = useTheme();
  const { t, languageLabel, setLanguage } = useI18n();
  const styles = useMemo(() => makeStyles(colors, themeMode === "dark"), [colors, themeMode]);
  const insets = useSafeAreaInsets();

  const [mode, setMode] = useState<Mode>(initialMode);
  const [accountRole, setAccountRole] = useState<AccountRole>(initialAccountRole);
  const [message, setMessage] = useState<{ type: "success" | "error"; text: string } | null>(null);
  const [showLanguageModal, setShowLanguageModal] = useState(false);
  const [showGoogleModal, setShowGoogleModal] = useState(false);
  const [busyAction, setBusyAction] = useState<string | null>(null);
  const [loginMethod, setLoginMethod] = useState<LoginMethod>("email");
  const [otpCode, setOtpCode] = useState("");
  const [otpSent, setOtpSent] = useState(false);
  const [showOtpModal, setShowOtpModal] = useState(false);
  const [otpResendAt, setOtpResendAt] = useState(0);
  const [nowTick, setNowTick] = useState(Date.now());
  const [signupActivationVisible, setSignupActivationVisible] = useState(false);
  const [signupActivationCode, setSignupActivationCode] = useState("");
  const [signupActivationEmail, setSignupActivationEmail] = useState("");
  const [signupActivationMaskedEmail, setSignupActivationMaskedEmail] = useState("");
  const [activationNotice, setActivationNotice] = useState<{ type: "success" | "error"; text: string } | null>(null);
  const [activationResendAt, setActivationResendAt] = useState(0);
  const [activationExpiresAt, setActivationExpiresAt] = useState(0);
  const [activationLoadingVisible, setActivationLoadingVisible] = useState(false);
  const [activationLoadingStep, setActivationLoadingStep] = useState<"verifying" | "preparing" | "done">("verifying");
  const lastAutoOtpRef = React.useRef("");
  const lastAutoActivationRef = React.useRef("");

  useEffect(() => { setMode(initialMode); }, [initialMode]);
  useEffect(() => { setAccountRole(initialAccountRole); }, [initialAccountRole]);
  useEffect(() => {
    if (!otpResendAt && !activationResendAt && !activationExpiresAt) return;
    const timer = setInterval(() => setNowTick(Date.now()), 1000);
    return () => clearInterval(timer);
  }, [activationExpiresAt, activationResendAt, otpResendAt]);

  const [fullName, setFullName] = useState("");
  const [email, setEmail] = useState("");
  const [phone, setPhone] = useState("");
  const [shopName, setShopName] = useState("");
  const [shopCity, setShopCity] = useState("");
  const [shopAddress, setShopAddress] = useState("");
  const [hasPhysicalShop, setHasPhysicalShop] = useState(false);
  const [shopIdentity, setShopIdentity] = useState("");
  const [shopIdentityFile, setShopIdentityFile] = useState<{ uri: string; name: string } | null>(null);
  const [shopTypes, setShopTypes] = useState<ShopType[]>([]);
  const [shopTypesLoading, setShopTypesLoading] = useState(false);
  const [selectedShopTypeIds, setSelectedShopTypeIds] = useState<number[]>([]);
  const [showCountryPicker, setShowCountryPicker] = useState(false);
  const [countryIso, setCountryIso] = useState("CD");
  const [countryCallingCode, setCountryCallingCode] = useState(COUNTRY_CALLING_CODE.CD);
  const [password, setPassword] = useState("");
  const [password2, setPassword2] = useState("");
  const [showPassword, setShowPassword] = useState(false);
  const [showPassword2, setShowPassword2] = useState(false);
  const [acceptLegal, setAcceptLegal] = useState(true);
  const [rememberMe, setRememberMe] = useState(true);
  const passwordStrength = useMemo(() => getPasswordStrength(password), [password]);
  const passwordMatch = useMemo(() => {
    if (!password2) return { status: "empty" as const, text: "Confirmez le mot de passe.", color: colors.textMuted, icon: "shield-outline" as const };
    if (password === password2) return { status: "match" as const, text: "Les deux mots de passe correspondent.", color: "#22C55E", icon: "checkmark-circle-outline" as const };
    return { status: "mismatch" as const, text: "Les deux mots de passe ne correspondent pas.", color: "#EF4444", icon: "close-circle-outline" as const };
  }, [colors.textMuted, password, password2]);

  const canSubmit = useMemo(() => {
    if (mode === "login") {
      if (loginMethod === "phone") return phone.trim().length > 0 && (!otpSent || otpCode.trim().length === 6);
      if (loginMethod === "emailOtp") return email.trim().length > 0 && (!otpSent || otpCode.trim().length === 6);
      return email.trim().length > 0 && password.trim().length > 0;
    }
    if (!fullName.trim() || !email.trim() || !phone.trim()) return false;
    if (accountRole === "vendor" && (!shopName.trim() || !shopCity.trim() || !shopIdentity.trim() || selectedShopTypeIds.length === 0)) return false;
    if (accountRole === "vendor" && hasPhysicalShop && !shopAddress.trim()) return false;
    if (!password.trim() || !password2.trim()) return false;
    if (password !== password2) return false;
    if (passwordStrength.score < 2) return false;
    if (!acceptLegal) return false;
    return true;
  }, [acceptLegal, accountRole, email, fullName, hasPhysicalShop, loginMethod, mode, otpCode, otpSent, password, password2, passwordStrength.score, phone, selectedShopTypeIds.length, shopAddress, shopCity, shopIdentity, shopName]);

  const trustItems = useMemo(
    () => [
      { icon: "shield-checkmark-outline" as const, label: t("auth.securePayment") },
      { icon: "flash-outline" as const, label: t("auth.fastDelivery") },
    ],
    [t]
  );

  const socialActions = useMemo<SocialAction[]>(
    () => [
      {
        id: "google",
        provider: "google",
        icon: "logo-google",
        label: "Google",
        iconColor: "#4285F4",
        iconBackground: "#FFFFFF",
      },
      {
        id: "phoneOtp",
        icon: "call-outline",
        label: t("auth.phoneOtp"),
        iconColor: "#22C55E",
        iconBackground: "rgba(34,197,94,0.14)",
      },
    ],
    [t]
  );

  const countryFlag = useMemo(() => isoToFlagEmoji(countryIso), [countryIso]);

  const applyCountrySelection = (iso: string, code?: string) => {
    const nextCode = code || COUNTRY_CALLING_CODE[iso] || COUNTRIES.find((country) => country.iso === iso)?.code || "+243";
    const previousDefaultCity = getDefaultCityForCountry(countryIso);
    const nextDefaultCity = getDefaultCityForCountry(iso);
    setCountryIso(iso);
    setCountryCallingCode(nextCode);
    setShopCity((current) => {
      const clean = current.trim();
      if (!clean || clean === previousDefaultCity) return nextDefaultCity;
      return current;
    });
  };

  useEffect(() => {
    const locale = Intl.DateTimeFormat().resolvedOptions().locale || "fr-CD";
    const regionFromLocale = locale.split("-").pop()?.toUpperCase() || "CD";
    const nextIso = COUNTRY_CALLING_CODE[regionFromLocale] ? regionFromLocale : "CD";
    applyCountrySelection(nextIso, COUNTRY_CALLING_CODE[nextIso] || "+243");
  }, []);

  useEffect(() => {
    if (accountRole !== "vendor") return;
    setShopCity((current) => (current.trim() ? current : getDefaultCityForCountry(countryIso)));
  }, [accountRole, countryIso]);

  useEffect(() => {
    let mounted = true;
    (async () => {
      setShopTypesLoading(true);
      try {
        const res = await apiPostJson<{ success?: boolean; types?: ShopType[]; error?: string }>(
          endpoints.auth.mobileAuth.path,
          { action: "shop_types" },
          { timeoutMs: 10000 }
        );
        if (!mounted) return;
        const nextTypes = res.ok && res.data.success !== false ? (res.data.types || []) : [];
        setShopTypes(nextTypes);
        setSelectedShopTypeIds((current) => current.length > 0 ? current : nextTypes[0]?.id ? [nextTypes[0].id] : []);
      } finally {
        if (mounted) setShopTypesLoading(false);
      }
    })();
    return () => {
      mounted = false;
    };
  }, []);

  const backgroundColors: [string, string, string] = ["#030611", "#050916", "#0B1020"];

  const loginHeroColors: [string, string, string] = ["#090D18", "#0E1022", "#17132D"];

  const introColors: [string, string] = ["rgba(9,13,24,0)", "rgba(9,13,24,0)"];

  const loginButtonColors: [string, string] = ["#6D35FF", "#FF6B5D"];
  const fullPhone = `${countryCallingCode}${phone.trim().replace(/\s+/g, "")}`;
  const resendRemaining = Math.max(0, Math.ceil((otpResendAt - nowTick) / 1000));
  const canResendOtp = resendRemaining <= 0;
  const activationResendRemaining = Math.max(0, Math.ceil((activationResendAt - nowTick) / 1000));
  const canResendActivation = activationResendRemaining <= 0;
  const activationExpiresRemaining = Math.max(0, Math.ceil((activationExpiresAt - nowTick) / 1000));
  const activationCountdown = `${Math.floor(activationExpiresRemaining / 60).toString().padStart(2, "0")}:${(activationExpiresRemaining % 60).toString().padStart(2, "0")}`;
  const maskEmail = (value: string) => {
    const clean = value.trim().toLowerCase();
    const parts = clean.split("@");
    if (parts.length !== 2 || !parts[0] || !parts[1]) return clean;
    return `${parts[0].slice(0, Math.min(3, Math.max(1, parts[0].length)))}***@${parts[1]}`;
  };
  const friendlyAuthError = (error?: string) => {
    const raw = String(error || "").toLowerCase();
    if (!raw) return "Operation impossible pour le moment.";
    if (raw.includes("network") || raw.includes("fetch") || raw.includes("reseau") || raw.includes("delai")) {
      return "Connexion instable. Verifiez votre reseau puis reessayez.";
    }
    if (raw.includes("google")) {
      return error || "Connexion Google impossible pour le moment.";
    }
    if (raw.includes("serveur oauth") || raw.includes("client id google") || raw.includes("client secret") || raw.includes("non configuree cote serveur")) {
      return error || "La connexion Google n'est pas encore configuree cote serveur.";
    }
    if (raw.includes("navigateur securise") || raw.includes("openauthsessionasync")) {
      return error || "Cette version de l'application ne peut pas encore ouvrir la fenetre Google officielle sur cet appareil.";
    }
    if (raw.includes("client id") || raw.includes("oauth") || raw.includes("module") || raw.includes("expo")) {
      return error || "Cette methode de connexion n'est pas encore configuree sur cet appareil.";
    }
    if (raw.includes("incorrect") || raw.includes("invalide") || raw.includes("expire")) return error || "Informations invalides.";
    if (raw.includes("tentatives") || raw.includes("patientez")) return error || "Veuillez patienter avant de recommencer.";
    return error || "Operation impossible pour le moment.";
  };
  const activationErrorMessage = (error?: string) => {
    const raw = String(error || "").toLowerCase();
    if (raw.includes("expire")) return "⏱️ Ce code a expiré. Demandez un nouveau code.";
    if (raw.includes("incorrect") || raw.includes("invalide")) return "❌ Le code saisi est incorrect. Veuillez réessayer.";
    if (raw.includes("535") || raw.includes("badcredentials") || raw.includes("username and password not accepted")) {
      return "❌ Gmail refuse les identifiants SMTP. Utilisez un mot de passe d’application Google, pas le mot de passe normal du compte.";
    }
    if (raw.includes("mot de passe d application") || raw.includes("application-specific password")) {
      return "❌ Gmail demande un mot de passe d’application. Activez la validation en deux étapes puis générez un mot de passe d’application.";
    }
    if (raw.includes("patientez") || raw.includes("tentatives")) return error || "Veuillez patienter avant de recommencer.";
    return error || "❌ Activation impossible. Veuillez réessayer.";
  };
  const primaryLabel =
    loading || busyAction
      ? t("auth.loading")
      : mode === "login" && loginMethod === "phone"
        ? otpSent
          ? "Vérifier le code"
          : "Envoyer le code SMS"
        : mode === "login"
          ? t("auth.login")
          : t("auth.signup");

  const effectivePrimaryLabel =
    mode === "login" && loginMethod === "emailOtp"
      ? otpSent
        ? "Verifier le code e-mail"
        : "Envoyer le code e-mail"
      : primaryLabel;

  const submit = async () => {
    setMessage(null);

    if (!canSubmit) {
      let validationMessage = acceptLegal ? t("auth.fillAll") : t("auth.legalRequired");
      if (mode === "signup") {
        if (password && passwordStrength.score < 2) {
          validationMessage = "Choisissez un mot de passe au moins moyen.";
        } else if (password !== password2) {
          validationMessage = t("auth.passwordMismatch");
        } else if (accountRole === "vendor" && selectedShopTypeIds.length === 0) {
          validationMessage = "Choisissez au moins un type de boutique.";
        } else if (accountRole === "vendor" && hasPhysicalShop && !shopAddress.trim()) {
          validationMessage = "Ajoutez l'adresse complete de votre boutique physique.";
        }
      }
      setMessage({ type: "error", text: validationMessage });
      return;
    }

    if (mode === "login") {
      if (loginMethod === "phone") {
        if (!otpSent) {
          setBusyAction("phone");
          const otpRes = await requestPhoneOtp(fullPhone);
          setBusyAction(null);
          if (!otpRes.ok) {
            setMessage({ type: "error", text: friendlyAuthError(otpRes.error || "Impossible d'envoyer le code SMS.") });
            return;
          }
          setOtpSent(true);
          setShowOtpModal(true);
          setOtpResendAt(Date.now() + 60000);
          setMessage({
            type: "success",
            text: "Code envoye. Verifiez votre telephone.",
          });
          return;
        }
        setBusyAction("phone");
        const otpLogin = await verifyPhoneOtp(fullPhone, otpCode.trim(), fullName.trim() || undefined, email.trim() || undefined);
        setBusyAction(null);
        if (!otpLogin.ok) {
          setMessage({ type: "error", text: friendlyAuthError(otpLogin.error || "Verification OTP impossible.") });
          return;
        }
        setShowOtpModal(false);
        setMessage({ type: "success", text: "Telephone verifie. Connexion reussie." });
        return;
      }
      if (loginMethod === "emailOtp") {
        const cleanEmail = email.trim();
        if (!otpSent) {
          setBusyAction("emailOtp");
          const otpRes = await requestEmailOtp(cleanEmail);
          setBusyAction(null);
          if (!otpRes.ok) {
            setMessage({ type: "error", text: friendlyAuthError(otpRes.error || "Impossible d'envoyer le code e-mail.") });
            if (otpRes.retryAfter) setOtpResendAt(Date.now() + otpRes.retryAfter * 1000);
            return;
          }
          setOtpSent(true);
          setShowOtpModal(true);
          setOtpResendAt(Date.now() + 60000);
          setMessage({
            type: "success",
            text: otpRes.purpose === "activation" ? "Code d'activation envoye. Verifiez votre boite e-mail." : "Code envoye. Verifiez votre boite e-mail.",
          });
          return;
        }
        setBusyAction("emailOtp");
        const otpLogin = await verifyEmailOtp(cleanEmail, otpCode.trim(), fullName.trim() || undefined, phone.trim() ? fullPhone : undefined);
        setBusyAction(null);
        if (!otpLogin.ok) {
          setMessage({ type: "error", text: friendlyAuthError(otpLogin.error || "Verification e-mail impossible.") });
          if (otpLogin.codeStatus === "expired") setOtpResendAt(0);
          return;
        }
        setShowOtpModal(false);
        setMessage({ type: "success", text: "E-mail verifie. Connexion reussie." });
        if (biometricAvailable && !biometricEnabled) void enableBiometric();
        onAuthenticated?.(otpLogin.user?.type_user ?? (accountRole === "vendor" ? "fournisseur" : "client"));
        return;
      }
      const res = await login(email.trim(), password);
      if (!res.ok) {
        if (res.emailVerificationRequired) {
          const pendingEmail = res.pendingEmail || email.trim();
          setSignupActivationEmail(pendingEmail);
          setSignupActivationMaskedEmail(res.maskedEmail || maskEmail(pendingEmail));
          setSignupActivationCode("");
          setActivationExpiresAt(Date.now() + (res.expiresIn || 900) * 1000);
          setActivationResendAt(Date.now() + (res.retryAfter || 60) * 1000);
          setActivationNotice({
            type: res.emailSent ? "success" : "error",
            text: res.emailSent
              ? "✓ Compte en attente d'activation. Nouveau code envoyé."
              : activationErrorMessage(res.mailError || res.error),
          });
          setSignupActivationVisible(true);
          setMessage({
            type: res.emailSent ? "success" : "error",
            text: res.emailSent
              ? "Votre compte n'est pas encore activé. Un nouveau code vient d'être envoyé."
              : friendlyAuthError(res.mailError || res.error || t("auth.loginFailed")),
          });
          return;
        }
        setMessage({ type: "error", text: friendlyAuthError(res.error || t("auth.loginFailed")) });
        return;
      }
      setMessage({ type: "success", text: t("auth.loginSuccess") });
      if (biometricAvailable && !biometricEnabled) void enableBiometric();
      onAuthenticated?.(res.user?.type_user ?? (accountRole === "vendor" ? "fournisseur" : "client"));
      return;
    }

    if (password !== password2) {
      setMessage({ type: "error", text: t("auth.passwordMismatch") });
      return;
    }

    const vendorVerificationMessage = "Nous procédons à la vérification de votre identité afin de vous donner accès à tous les avantages fournisseur NOURU.";
    const res = await register({
      name: fullName.trim(),
      email: email.trim(),
      password,
      phone: `${countryCallingCode} ${phone.trim()}`.trim(),
      country: countryIso,
      role: accountRole === "vendor" ? "fournisseur" : "client",
      shop_name: shopName.trim(),
      shop_city: shopCity.trim(),
      shop_address: hasPhysicalShop ? shopAddress.trim() : "",
      has_physical_shop: hasPhysicalShop,
      type_boutique: selectedShopTypeIds[0] || undefined,
      type_boutique_ids: selectedShopTypeIds,
      description: shopIdentity
        ? `Boutique vérifiée depuis l'application mobile. Pièce KYC: ${shopIdentity}. Ville: ${shopCity}.${hasPhysicalShop && shopAddress.trim() ? ` Adresse: ${shopAddress.trim()}.` : " Boutique sans point physique déclaré."}`
        : `Boutique créée depuis l'application mobile NOURU.${hasPhysicalShop && shopAddress.trim() ? ` Adresse: ${shopAddress.trim()}.` : " Boutique sans point physique déclaré."}`,
    });
    if (!res.ok) {
      setMessage({ type: "error", text: res.error || "Inscription impossible" });
      return;
    }
    setSignupActivationCode("");
    if (res.emailVerificationRequired) {
      const pendingEmail = res.pendingEmail || email.trim();
      setSignupActivationEmail(pendingEmail);
      setSignupActivationMaskedEmail(res.maskedEmail || maskEmail(pendingEmail));
      setActivationExpiresAt(Date.now() + (res.expiresIn || 900) * 1000);
      setActivationNotice({
        type: res.emailSent ? "success" : "error",
        text: res.emailSent
          ? "✅ Code envoyé avec succès."
          : `❌ ${res.mailError || "Le code n'a pas pu etre envoye par e-mail. Verifiez la configuration mail puis renvoyez le code."}`,
      });
      setSignupActivationVisible(true);
      setActivationResendAt(Date.now() + (res.retryAfter || 60) * 1000);
      setMessage({
        type: res.emailSent ? "success" : "error",
        text: res.emailSent
          ? accountRole === "vendor"
            ? `✅ Code envoyé avec succès. ${vendorVerificationMessage}`
            : "✅ Code envoyé avec succès."
          : `❌ ${res.mailError || "Le code n'a pas pu etre envoye par e-mail. Verifiez la configuration mail puis renvoyez le code."}`,
      });
    } else {
      setMessage({
        type: "success",
        text: accountRole === "vendor" ? `Compte créé avec succès. ${vendorVerificationMessage}` : "Compte créé avec succès.",
      });
    }
    if (!res.emailVerificationRequired && biometricAvailable && !biometricEnabled) void enableBiometric();
  };

  const socialLogin = async (provider: SocialProvider) => {
    setMessage(null);
    setBusyAction(provider);
    const oauth = await authenticateWithOAuth(provider);
    if (!oauth.ok) {
      setBusyAction(null);
      setMessage({ type: "error", text: friendlyAuthError(oauth.error) });
      return;
    }
    setShowGoogleModal(false);
    const res = oauth.session
      ? await acceptOAuthSession(oauth.session)
      : await runSocialLogin({
          ...oauth.profile,
          phone: phone.trim() ? fullPhone : oauth.profile.phone,
        });
    setBusyAction(null);
    if (!res.ok) {
      setMessage({ type: "error", text: friendlyAuthError(res.error || "Connexion sociale impossible") });
      return;
    }
    setMessage({ type: "success", text: "Connexion sociale réussie." });
    if (biometricAvailable && !biometricEnabled) void enableBiometric();
    onAuthenticated?.(res.user?.type_user ?? "client");
  };

  const openGoogleModal = () => {
    setMessage(null);
    setShowGoogleModal(true);
  };

  const activatePhoneOtpLogin = () => {
    setLoginMethod("phone");
    setOtpSent(false);
    setShowOtpModal(false);
    setOtpCode("");
    setOtpResendAt(0);
    setMessage(null);
  };

  const biometricLogin = async () => {
    setBusyAction("biometric");
    const res = await unlockWithBiometric();
    setBusyAction(null);
    setMessage(res.ok ? { type: "success", text: "Biométrie reconnue. Session ouverte avec succès." } : { type: "error", text: res.error || "Biométrie non reconnue. Réessayez ou utilisez Google / téléphone OTP." });
  };

  const requestReset = async () => {
    const cleanEmail = email.trim();
    if (!cleanEmail) {
      setMessage({ type: "error", text: "Entrez votre e-mail pour réinitialiser le mot de passe." });
      return;
    }
    const res = await requestPasswordReset(cleanEmail);
    if (!res.ok) {
      setMessage({ type: "error", text: res.error || "Réinitialisation impossible" });
      return;
    }
    setMessage({
      type: "success",
      text: "Si le compte existe, un lien de reinitialisation a ete prepare.",
    });
  };

  const toggleModePanel = (nextMode: Mode) => {
    setMode(nextMode);
    setMessage(null);
  };

  const resendOtp = async () => {
    if (!canResendOtp) return;
    setMessage(null);
    if (loginMethod === "emailOtp") {
      const cleanEmail = email.trim();
      if (!cleanEmail) {
        setMessage({ type: "error", text: "Entrez votre e-mail pour recevoir le code." });
        return;
      }
      setBusyAction("emailOtp");
      const res = await requestEmailOtp(cleanEmail);
      setBusyAction(null);
      if (!res.ok) {
        setMessage({ type: "error", text: friendlyAuthError(res.error || "Renvoi impossible.") });
        if (res.retryAfter) setOtpResendAt(Date.now() + res.retryAfter * 1000);
        return;
      }
      setOtpResendAt(Date.now() + 60000);
      setMessage({ type: "success", text: res.purpose === "activation" ? "Nouveau code d'activation envoye par e-mail." : "Nouveau code envoye par e-mail." });
      return;
    }
    if (loginMethod === "phone") {
      if (!phone.trim()) {
        setMessage({ type: "error", text: "Entrez votre numero pour recevoir le code." });
        return;
      }
      setBusyAction("phone");
      const res = await requestPhoneOtp(fullPhone);
      setBusyAction(null);
      if (!res.ok) {
        setMessage({ type: "error", text: friendlyAuthError(res.error || "Renvoi impossible.") });
        return;
      }
      setOtpResendAt(Date.now() + 60000);
      setMessage({ type: "success", text: "Nouveau code envoye par SMS." });
    }
  };

  const confirmSignupActivation = async () => {
    const code = signupActivationCode.trim();
    if (code.length !== 6) {
      setActivationNotice({ type: "error", text: "❌ Saisissez les 6 chiffres du code reçu par mail." });
      return;
    }
    setSignupActivationVisible(false);
    setActivationLoadingStep("verifying");
    setActivationLoadingVisible(true);
    setBusyAction("signupEmailVerify");
    const res = await confirmAccountEmail(code, (signupActivationEmail || email).trim());
    setBusyAction(null);
    if (!res.ok) {
      setActivationLoadingVisible(false);
      setSignupActivationVisible(true);
      setActivationNotice({ type: "error", text: activationErrorMessage(res.error) });
      return;
    }
    setActivationLoadingStep("preparing");
    await new Promise<void>((resolve) => setTimeout(resolve, 800));
    setActivationLoadingStep("done");
    await new Promise<void>((resolve) => setTimeout(resolve, 650));
    setActivationLoadingVisible(false);
    setSignupActivationCode("");
    setActivationExpiresAt(0);
    setMessage({ type: "success", text: "Votre compte a été activé avec succès. Bienvenue sur NOURU." });
  };

  const resendSignupActivationCode = async () => {
    if (!canResendActivation) return;
    const targetEmail = (signupActivationEmail || email).trim().toLowerCase();
    if (!targetEmail) {
      setActivationNotice({ type: "error", text: "❌ Adresse e-mail introuvable pour renvoyer le code." });
      return;
    }
    setBusyAction("signupEmailResend");
    const res = await requestAccountEmailVerification(targetEmail);
    setBusyAction(null);
    if (!res.ok) {
      setActivationNotice({ type: "error", text: activationErrorMessage(res.error) });
      if (res.retryAfter) setActivationResendAt(Date.now() + res.retryAfter * 1000);
      return;
    }
    setSignupActivationCode("");
    setSignupActivationMaskedEmail(res.maskedEmail || maskEmail(targetEmail));
    setActivationExpiresAt(Date.now() + (res.expiresIn || 900) * 1000);
    setActivationResendAt(Date.now() + (res.retryAfter || 60) * 1000);
    setActivationNotice({ type: "success", text: "✅ Nouveau code envoyé." });
  };

  useEffect(() => {
    const code = otpCode.trim();
    if (code.length < 6) lastAutoOtpRef.current = "";
    if (!showOtpModal || !otpSent || mode !== "login" || code.length !== 6 || loading || !!busyAction) return;
    if (lastAutoOtpRef.current === code) return;
    lastAutoOtpRef.current = code;
    void submit();
  }, [busyAction, loading, mode, otpCode, otpSent, showOtpModal]);

  useEffect(() => {
    const code = signupActivationCode.trim();
    if (code.length < 6) lastAutoActivationRef.current = "";
    if (!signupActivationVisible || code.length !== 6 || loading || !!busyAction) return;
    if (lastAutoActivationRef.current === code) return;
    lastAutoActivationRef.current = code;
    void confirmSignupActivation();
  }, [busyAction, loading, signupActivationCode, signupActivationVisible]);

  return (
    <SafeAreaView style={styles.safe}>
      <LinearGradient colors={backgroundColors} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={StyleSheet.absoluteFillObject} />
      <View style={styles.topOrb} pointerEvents="none" />
      <View style={styles.bottomOrb} pointerEvents="none" />

      <KeyboardAvoidingView
        style={styles.flex}
        behavior={Platform.OS === "ios" ? "padding" : "height"}
        keyboardVerticalOffset={0}
      >
        <ScrollView
          contentContainerStyle={styles.scrollContent}
          keyboardShouldPersistTaps="handled"
          keyboardDismissMode="on-drag"
          showsVerticalScrollIndicator={false}
          automaticallyAdjustKeyboardInsets
        >
          <View style={[styles.chromeRow, styles.loginChromeRow, { marginTop: 0 }]}>
            <Pressable
              accessibilityRole="button"
              accessibilityLabel={t("common.back")}
              onPress={() => onClose?.()}
              style={({ pressed }) => [styles.chromeIconButton, styles.loginChromeIconButton, pressed && styles.pressedSoft]}
            >
              <Ionicons name="arrow-back" size={18} color="#F8FAFC" />
            </Pressable>

            <View style={styles.chromeActions}>
              <Pressable
                accessibilityRole="button"
                accessibilityLabel={t("common.language")}
                onPress={() => setShowLanguageModal(true)}
                style={({ pressed }) => [styles.chromePill, styles.loginChromePill, pressed && styles.pressedSoft]}
              >
                <Ionicons name="globe-outline" size={15} color="#F8FAFC" />
                <Text style={[styles.chromePillText, styles.loginChromePillText]}>{languageLabel}</Text>
                <Ionicons name="chevron-down" size={14} color="#F8FAFC" />
              </Pressable>
            </View>
          </View>

          {mode === "login" ? (
            <LinearGradient colors={loginHeroColors} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={[styles.heroCard, styles.loginHeroCard]}>
              <View style={styles.loginHeroGlowPrimary} pointerEvents="none" />
              <View style={styles.loginHeroGlowSecondary} pointerEvents="none" />
              <Image source={{ uri: LOGIN_HERO_IMAGE }} style={styles.loginHeroImage} resizeMode="cover" />

              <View style={styles.loginHeroCopy}>
                <BrandLockup styles={styles} transparent large />

                <Text style={styles.loginHeroWelcome}>
                  <Text style={styles.loginHeroWelcomePrimary}>{t("auth.welcome")}</Text>
                  <Text style={styles.loginHeroWelcomeAccent}> !</Text>
                </Text>

                <Text style={styles.loginHeroSubtitle}>{t("auth.loginHeroSubtitle")}</Text>

                <View style={styles.heroTagRow}>
                  {trustItems.slice(0, 2).map((item) => (
                    <View key={item.label} style={[styles.heroTag, styles.loginHeroTag]}>
                      <Ionicons name={item.icon} size={12} color="#D8B4FE" />
                      <Text style={styles.heroTagText}>{item.label}</Text>
                    </View>
                  ))}
                </View>
              </View>
            </LinearGradient>
          ) : (
            <LinearGradient colors={introColors} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.signupIntroCard}>
              <BrandLockup styles={styles} transparent large />
              <Text style={styles.signupIntroTitle}>
                <Text style={styles.signupIntroTitlePrimary}>{t("auth.createAccount")}</Text>
              </Text>
              <Text style={styles.signupIntroSubtitle}>{t("auth.signupHeroSubtitle")}</Text>
            </LinearGradient>
          )}

          <View style={[styles.sheetCard, mode === "login" ? [styles.sheetCardOverlap, styles.loginSheetCard] : styles.signupSheetCard]}>
            {mode === "login" ? (
              <View style={styles.loginSheetHeaderRow}>
                <Text style={styles.loginSheetTitle}>{t("auth.login")}</Text>

                <View style={styles.loginSheetHeaderSide}>
                  <Text style={styles.loginSheetHeaderHint}>{t("auth.noAccountShort")}</Text>
                  <Pressable
                    accessibilityRole="button"
                    onPress={() => toggleModePanel("signup")}
                    style={({ pressed }) => [styles.footerSwitchButton, pressed && styles.pressedSoft]}
                  >
                    <Text style={styles.loginSheetSignupLink}>{t("auth.signup")}</Text>
                  </Pressable>
                </View>
              </View>
            ) : (
              null
            )}

            {message ? (
              <View style={[styles.alert, message.type === "success" ? styles.alertSuccess : styles.alertError]}>
                <Ionicons
                  name={message.type === "success" ? "checkmark-circle" : "alert-circle"}
                  size={18}
                  color={message.type === "success" ? colors.primary : "#d14d72"}
                />
                <Text style={styles.alertText}>{message.text}</Text>
              </View>
            ) : null}

            {mode === "login" ? (
              <>
                <View style={[styles.socialCompactRow, styles.loginSocialCompactRow]}>
                  {socialActions.map((action) => {
                    const phoneOtpActive = action.id === "phoneOtp" && loginMethod === "phone";
                    const actionBusy = busyAction === action.id || (action.id === "phoneOtp" && busyAction === "phone");
                    return (
                    <Pressable
                      key={action.id}
                      accessibilityRole="button"
                      disabled={!!busyAction || loading}
                      onPress={() => action.provider === "google" ? openGoogleModal() : action.provider ? socialLogin(action.provider) : activatePhoneOtpLogin()}
                      style={({ pressed }) => [styles.socialCompactAction, styles.loginSocialCompactAction, phoneOtpActive && styles.socialCompactActionActive, (!!busyAction || loading) && styles.actionDisabled, pressed && styles.pressedSoft]}
                    >
                      <View style={[styles.socialCompactIconWrap, { backgroundColor: action.iconBackground }]}>
                        {actionBusy ? <ActivityIndicator size="small" color={action.iconColor} /> : <Ionicons name={action.icon} size={15} color={action.iconColor} />}
                      </View>
                      <Text style={[styles.socialCompactText, phoneOtpActive && styles.socialCompactTextActive]}>{action.label}</Text>
                    </Pressable>
                    );
                  })}
                </View>

                {biometricEnabled && biometricAvailable ? (
                  <Pressable
                    accessibilityRole="button"
                    disabled={!!busyAction || loading}
                    onPress={biometricLogin}
                    style={({ pressed }) => [styles.biometricButton, pressed && styles.pressedSoft]}
                  >
                    {busyAction === "biometric" ? <ActivityIndicator size="small" color="#FFFFFF" /> : <Ionicons name="finger-print-outline" size={16} color="#FFFFFF" />}
                    <Text style={styles.biometricButtonText}>Déverrouiller avec biométrie</Text>
                  </Pressable>
                ) : null}

                <View style={styles.dividerRow}>
                  <View style={styles.dividerLine} />
                  <Text style={styles.dividerText}>{t("auth.or")}</Text>
                  <View style={styles.dividerLine} />
                </View>

                <View style={styles.formBlock}>
                  <View style={styles.loginMethodRow}>
                    <Pressable
                      accessibilityRole="button"
                      onPress={() => { setLoginMethod("email"); setOtpSent(false); setShowOtpModal(false); setOtpCode(""); setOtpResendAt(0); setMessage(null); }}
                      style={[styles.loginMethodChip, loginMethod === "email" && styles.loginMethodChipActive]}
                    >
                      <Ionicons name="mail-outline" size={13} color={loginMethod === "email" ? "#FFFFFF" : colors.textMuted} />
                      <Text style={[styles.loginMethodText, loginMethod === "email" && styles.loginMethodTextActive]}>E-mail</Text>
                    </Pressable>
                    <Pressable
                      accessibilityRole="button"
                      onPress={() => { setLoginMethod("emailOtp"); setOtpSent(false); setShowOtpModal(false); setOtpCode(""); setOtpResendAt(0); setMessage(null); }}
                      style={[styles.loginMethodChip, loginMethod === "emailOtp" && styles.loginMethodChipActive]}
                    >
                      <Ionicons name="mail-unread-outline" size={13} color={loginMethod === "emailOtp" ? "#FFFFFF" : colors.textMuted} />
                      <Text style={[styles.loginMethodText, loginMethod === "emailOtp" && styles.loginMethodTextActive]}>E-mail OTP</Text>
                    </Pressable>
                  </View>

                  {loginMethod !== "phone" ? (
                    <>
                      <AuthField
                        styles={styles}
                        colors={colors}
                        label={t("auth.emailOrPhone")}
                        value={email}
                        onChangeText={(value) => { setEmail(value); if (loginMethod === "emailOtp") { setOtpSent(false); setShowOtpModal(false); setOtpCode(""); setOtpResendAt(0); } }}
                        placeholder={t("auth.emailOrPhone")}
                        iconName="mail-outline"
                        keyboardType="email-address"
                        hideLabel
                      />
                      {loginMethod === "email" ? (
                        <AuthField
                          styles={styles}
                          colors={colors}
                          label={t("auth.password")}
                          value={password}
                          onChangeText={setPassword}
                          placeholder={t("auth.password")}
                          iconName="lock-closed-outline"
                          secureTextEntry={!showPassword}
                          trailingIconName={showPassword ? "eye-off-outline" : "eye-outline"}
                          onTrailingPress={() => setShowPassword((current) => !current)}
                          hideLabel
                        />
                      ) : otpSent ? (
                        <>
                        <AuthField
                          styles={styles}
                          colors={colors}
                          label="Code e-mail"
                          value={otpCode}
                          onChangeText={(value) => setOtpCode(value.replace(/\D/g, "").slice(0, 6))}
                          placeholder="Code a 6 chiffres"
                          iconName="keypad-outline"
                          keyboardType="phone-pad"
                          hideLabel
                        />
                        <Pressable
                          accessibilityRole="button"
                          disabled={!canResendOtp || !!busyAction || loading}
                          onPress={resendOtp}
                          style={({ pressed }) => [styles.otpResendButton, (!canResendOtp || !!busyAction || loading) && styles.actionDisabled, pressed && styles.pressedSoft]}
                        >
                          <Ionicons name="refresh-outline" size={13} color="#D8B4FE" />
                          <Text style={styles.otpResendText}>{canResendOtp ? "Renvoyer le code" : `Renvoi possible dans ${resendRemaining}s`}</Text>
                        </Pressable>
                        </>
                      ) : null}
                    </>
                  ) : (
                    <>
                      <View style={styles.fieldWrap}>
                        <View style={styles.phoneRow}>
                          <Pressable accessibilityRole="button" onPress={() => setShowCountryPicker(true)} style={styles.phonePrefix}>
                            <Text style={styles.phonePrefixCountry}>{countryFlag}</Text>
                            <Text style={styles.phonePrefixCode}>{countryCallingCode}</Text>
                            <Ionicons name="chevron-down" size={12} color={colors.textMuted} />
                          </Pressable>
                          <TextInput
                            value={phone}
                            onChangeText={(value) => { setPhone(value); setOtpSent(false); setShowOtpModal(false); setOtpCode(""); setOtpResendAt(0); }}
                            placeholder="Numéro WhatsApp / SMS"
                            placeholderTextColor={colors.textMuted}
                            keyboardType="phone-pad"
                            autoCapitalize="none"
                            autoCorrect={false}
                            style={styles.phoneInput}
                          />
                        </View>
                      </View>
                      {otpSent ? (
                        <>
                        <AuthField
                          styles={styles}
                          colors={colors}
                          label="Code OTP"
                          value={otpCode}
                          onChangeText={(value) => setOtpCode(value.replace(/\D/g, "").slice(0, 6))}
                          placeholder="Code à 6 chiffres"
                          iconName="keypad-outline"
                          keyboardType="phone-pad"
                          hideLabel
                        />
                        <Pressable
                          accessibilityRole="button"
                          disabled={!canResendOtp || !!busyAction || loading}
                          onPress={resendOtp}
                          style={({ pressed }) => [styles.otpResendButton, (!canResendOtp || !!busyAction || loading) && styles.actionDisabled, pressed && styles.pressedSoft]}
                        >
                          <Ionicons name="refresh-outline" size={13} color="#D8B4FE" />
                          <Text style={styles.otpResendText}>{canResendOtp ? "Renvoyer le code" : `Renvoi possible dans ${resendRemaining}s`}</Text>
                        </Pressable>
                        </>
                      ) : null}
                    </>
                  )}
                </View>

                <View style={styles.loginHelperRow}>
                  <Pressable
                    accessibilityRole="checkbox"
                    accessibilityState={{ checked: rememberMe }}
                    onPress={() => setRememberMe((current) => !current)}
                    style={({ pressed }) => [styles.loginRememberWrap, pressed && styles.pressedSoft]}
                  >
                    <View style={[styles.loginRememberBox, rememberMe ? styles.loginRememberBoxActive : null]}>
                      {rememberMe ? <Ionicons name="checkmark" size={12} color="#ffffff" /> : null}
                    </View>
                    <Text style={styles.loginRememberText}>{t("auth.rememberMe")}</Text>
                  </Pressable>

                  <Pressable
                    accessibilityRole="button"
                    onPress={requestReset}
                    style={({ pressed }) => [styles.textLinkWrap, styles.loginForgotWrap, pressed && styles.pressedSoft]}
                  >
                    <Text style={[styles.textLink, styles.loginForgotText]}>{t("auth.forgotPassword")}</Text>
                  </Pressable>
                </View>
              </>
            ) : (
              <>
                <View style={styles.roleRow}>
                  <RoleCard
                    styles={styles}
                    colors={colors}
                    active={accountRole === "client"}
                    iconName="bag-handle-outline"
                    title={t("auth.roleClient")}
                    onPress={() => setAccountRole("client")}
                  />
                  <RoleCard
                    styles={styles}
                    colors={colors}
                    active={accountRole === "vendor"}
                    iconName="storefront-outline"
                    title={t("auth.roleVendor")}
                    onPress={() => setAccountRole("vendor")}
                  />
                </View>

                <View style={[styles.formBlock, styles.signupFormBlock]}>
                  {accountRole === "vendor" ? (
                    <>
                      <AuthField
                        styles={styles}
                        colors={colors}
                        label="Nom de la boutique"
                        value={shopName}
                        onChangeText={setShopName}
                        placeholder="Nom de la boutique"
                        iconName="storefront-outline"
                        autoCapitalize="words"
                        hideLabel
                      />

                      <View style={styles.shopTypeBlock}>
                        <View style={styles.shopTypeHeader}>
                          <View style={styles.shopTypeTitleRow}>
                            <Ionicons name="albums-outline" size={14} color="#C4B5FD" />
                            <Text style={styles.shopTypeTitle}>Type de boutique</Text>
                          </View>
                          <Text style={styles.shopTypeCounter}>{selectedShopTypeIds.length} {selectedShopTypeIds.length > 1 ? "choisis" : "choisi"}</Text>
                          {shopTypesLoading ? <ActivityIndicator size="small" color="#A855F7" /> : null}
                        </View>
                        <Text style={styles.shopTypeHint}>Selection multiple autorisee pour les boutiques mixtes.</Text>
                        {shopTypes.length > 0 ? (
                          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.shopTypeList}>
                            {shopTypes.map((type) => {
                              const active = selectedShopTypeIds.includes(type.id);
                              return (
                                <Pressable
                                  key={`shop-type-${type.id}`}
                                  accessibilityRole="button"
                                  accessibilityState={{ selected: active }}
                                  onPress={() => {
                                    setSelectedShopTypeIds((current) => {
                                      if (current.includes(type.id)) {
                                        const next = current.filter((id) => id !== type.id);
                                        return next.length > 0 ? next : current;
                                      }
                                      return [...current, type.id];
                                    });
                                  }}
                                  style={({ pressed }) => [styles.shopTypeChip, active && styles.shopTypeChipActive, pressed && styles.pressedSoft]}
                                >
                                  <Ionicons name={active ? "checkmark-circle" : "storefront-outline"} size={13} color={active ? "#FFFFFF" : "#C4B5FD"} />
                                  <Text style={[styles.shopTypeChipText, active && styles.shopTypeChipTextActive]} numberOfLines={1}>
                                    {type.name}
                                  </Text>
                                </Pressable>
                              );
                            })}
                          </ScrollView>
                        ) : (
                          <View style={styles.shopTypeEmpty}>
                            <Ionicons name="information-circle-outline" size={14} color="#F59E0B" />
                            <Text style={styles.shopTypeEmptyText}>Aucun type charge. Verifiez la table type_boutique.</Text>
                          </View>
                        )}
                      </View>
                    </>
                  ) : null}

                  <AuthField
                    styles={styles}
                    colors={colors}
                    label={t("auth.fullName")}
                    value={fullName}
                    onChangeText={setFullName}
                    placeholder={t("auth.fullName")}
                    iconName="person-outline"
                    autoCapitalize="words"
                    hideLabel
                  />
                  <AuthField
                    styles={styles}
                    colors={colors}
                    label={t("auth.email")}
                    value={email}
                    onChangeText={setEmail}
                    placeholder={t("auth.email")}
                    iconName="mail-outline"
                    keyboardType="email-address"
                    hideLabel
                  />

                  <View style={styles.fieldWrap}>
                    <View style={styles.phoneRow}>
                      <Pressable
                        accessibilityRole="button"
                        onPress={() => setShowCountryPicker(true)}
                        style={styles.phonePrefix}
                      >
                        <Text style={styles.phonePrefixCountry}>{countryFlag}</Text>
                        <Text style={styles.phonePrefixCode}>{countryCallingCode}</Text>
                        <Ionicons name="chevron-down" size={12} color={colors.textMuted} />
                      </Pressable>
                      <TextInput
                        value={phone}
                        onChangeText={setPhone}
                        placeholder={t("auth.phone")}
                        placeholderTextColor={colors.textMuted}
                        keyboardType="phone-pad"
                        autoCapitalize="none"
                        autoCorrect={false}
                        style={styles.phoneInput}
                      />
                    </View>
                  </View>

                  {accountRole === "vendor" ? (
                    <>
                      <AuthField
                        styles={styles}
                        colors={colors}
                        label="Ville"
                        value={shopCity}
                        onChangeText={setShopCity}
                        placeholder="Ville principale de la boutique"
                        iconName="business-outline"
                        autoCapitalize="words"
                        hideLabel
                      />
                      <View style={styles.shopLocationHint}>
                        <Ionicons name="navigate-circle-outline" size={14} color="#A78BFA" />
                        <Text style={styles.shopLocationHintText}>
                          {countryFlag} {countryCallingCode} · ville proposée selon l'indicatif sélectionné.
                        </Text>
                      </View>

                      <Pressable
                        accessibilityRole="switch"
                        accessibilityState={{ checked: hasPhysicalShop }}
                        onPress={() => setHasPhysicalShop((current) => !current)}
                        style={({ pressed }) => [styles.physicalShopCard, hasPhysicalShop && styles.physicalShopCardActive, pressed && styles.pressedSoft]}
                      >
                        <View style={[styles.physicalShopIcon, hasPhysicalShop && styles.physicalShopIconActive]}>
                          <Ionicons name={hasPhysicalShop ? "storefront" : "storefront-outline"} size={18} color={hasPhysicalShop ? "#FFFFFF" : "#C4B5FD"} />
                        </View>
                        <View style={styles.physicalShopText}>
                          <Text style={styles.physicalShopTitle}>Boutique physique</Text>
                          <Text style={styles.physicalShopHint}>
                            Activez seulement si les clients peuvent visiter une adresse réelle.
                          </Text>
                        </View>
                        <View style={[styles.physicalShopSwitch, hasPhysicalShop && styles.physicalShopSwitchActive]}>
                          <View style={[styles.physicalShopSwitchDot, hasPhysicalShop && styles.physicalShopSwitchDotActive]} />
                        </View>
                      </Pressable>

                      {hasPhysicalShop ? (
                        <AuthField
                          styles={styles}
                          colors={colors}
                          label="Adresse complète"
                          value={shopAddress}
                          onChangeText={setShopAddress}
                          placeholder="Avenue, numero, commune, quartier"
                          iconName="location-outline"
                          autoCapitalize="words"
                          hideLabel
                        />
                      ) : null}

                      <Pressable
                        accessibilityRole="button"
                        onPress={async () => {
                          try {
                            const res = await ImagePicker.launchImageLibraryAsync({
                              mediaTypes: "images",
                              allowsEditing: true,
                              quality: 0.8,
                            });
                            if (!res.canceled && res.assets?.[0]) {
                              const asset = res.assets[0];
                              setShopIdentityFile({ uri: asset.uri, name: asset.fileName ?? "piece-identite" });
                              setShopIdentity(asset.fileName ?? "piece-identite");
                            }
                          } catch {
                            // ignore
                          }
                        }}
                        style={styles.identityFilePicker}
                      >
                        <Ionicons
                          name={shopIdentityFile ? "checkmark-circle" : "cloud-upload-outline"}
                          size={18}
                          color={shopIdentityFile ? "#22C55E" : "#A855F7"}
                        />
                        <Text style={styles.identityFilePickerText} numberOfLines={1}>
                          {shopIdentityFile ? shopIdentityFile.name : "Identité — téléverser un fichier"}
                        </Text>
                        {shopIdentityFile ? (
                          <Pressable hitSlop={10} onPress={() => { setShopIdentityFile(null); setShopIdentity(""); }}>
                            <Ionicons name="close" size={16} color="#F8FAFC" />
                          </Pressable>
                        ) : (
                          <Ionicons name="chevron-forward" size={16} color="rgba(248,250,252,0.6)" />
                        )}
                      </Pressable>
                    </>
                  ) : null}

                  <AuthField
                    styles={styles}
                    colors={colors}
                    label={t("auth.password")}
                    value={password}
                    onChangeText={setPassword}
                    placeholder={t("auth.password")}
                    iconName="lock-closed-outline"
                    secureTextEntry={!showPassword}
                    trailingIconName={showPassword ? "eye-off-outline" : "eye-outline"}
                    onTrailingPress={() => setShowPassword((current) => !current)}
                    hideLabel
                  />
                  <View style={styles.passwordStrengthWrap}>
                    <View style={styles.passwordStrengthHeader}>
                      <Text style={styles.passwordStrengthLabel}>Niveau du mot de passe</Text>
                      <Text style={[styles.passwordStrengthValue, { color: passwordStrength.color }]}>{passwordStrength.label}</Text>
                    </View>
                    <View style={styles.passwordStrengthBars}>
                      {[1, 2, 3].map((step) => (
                        <View
                          key={`password-strength-${step}`}
                          style={[
                            styles.passwordStrengthBar,
                            passwordStrength.score >= step && { backgroundColor: passwordStrength.color, opacity: 1 },
                          ]}
                        />
                      ))}
                    </View>
                    <Text style={styles.passwordStrengthHint}>{passwordStrength.hint}</Text>
                  </View>
                  <AuthField
                    styles={styles}
                    colors={colors}
                    label={t("auth.passwordConfirm")}
                    value={password2}
                    onChangeText={setPassword2}
                    placeholder={t("auth.passwordConfirm")}
                    iconName="shield-checkmark-outline"
                    secureTextEntry={!showPassword2}
                    trailingIconName={showPassword2 ? "eye-off-outline" : "eye-outline"}
                    onTrailingPress={() => setShowPassword2((current) => !current)}
                    hideLabel
                  />
                  <View style={[styles.passwordMatchRow, passwordMatch.status === "match" ? styles.passwordMatchOk : passwordMatch.status === "mismatch" ? styles.passwordMatchError : null]}>
                    <Ionicons name={passwordMatch.icon} size={14} color={passwordMatch.color} />
                    <Text style={[styles.passwordMatchText, { color: passwordMatch.color }]}>{passwordMatch.text}</Text>
                  </View>
                </View>

                <View style={styles.checklistWrap}>
                  <CheckRow
                    styles={styles}
                    active={acceptLegal}
                    text={(
                      <Text style={styles.checkText}>
                        <Text style={styles.legalLinkText}>{t("auth.acceptTerms")}</Text>
                        <Text>{" "}</Text>
                        <Text style={styles.legalLinkText}>{t("auth.acceptPrivacy")}</Text>
                      </Text>
                    )}
                    onPress={() => setAcceptLegal((current) => !current)}
                  />
                </View>
              </>
            )}

            <Pressable
              accessibilityRole="button"
              disabled={loading || !!busyAction || !canSubmit}
              onPress={submit}
              style={({ pressed }) => [
                styles.primaryButton,
                mode === "login" ? styles.loginPrimaryButton : styles.signupPrimaryButton,
                (loading || !!busyAction || !canSubmit) && styles.primaryButtonDisabled,
                pressed && styles.pressedSoft,
              ]}
            >
              <LinearGradient colors={loginButtonColors} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={[styles.primaryButtonGradient, mode === "login" ? styles.loginPrimaryButtonGradient : styles.signupPrimaryButtonGradient]}>
                <View style={styles.primaryButtonContentRow}>
                  {loading || busyAction === "phone" ? <ActivityIndicator size="small" color={colors.textOnDark} /> : mode === "signup" ? <Ionicons name="person-add-outline" size={16} color={colors.textOnDark} /> : null}
                  <Text style={styles.primaryButtonText}>{effectivePrimaryLabel}</Text>
                </View>
              </LinearGradient>
            </Pressable>

            {mode === "login" ? (
              <View style={styles.loginSecurityRow}>
                <Ionicons name="lock-closed" size={14} color="rgba(248,250,252,0.58)" />
                <Text style={styles.loginSecurityText}>{t("auth.secureData")}</Text>
              </View>
            ) : (
              <View style={styles.footerSwitchRow}>
                <Text style={styles.footerSwitchText}>{t("auth.haveAccount")}</Text>
                <Pressable
                  accessibilityRole="button"
                  onPress={() => toggleModePanel("login")}
                  style={({ pressed }) => [styles.footerSwitchButton, pressed && styles.pressedSoft]}
                >
                  <Text style={styles.footerSwitchButtonText}>{t("auth.login")}</Text>
                </Pressable>
              </View>
            )}
          </View>

        </ScrollView>
      </KeyboardAvoidingView>

      <Modal visible={showOtpModal && otpSent && mode === "login"} transparent animationType="fade" onRequestClose={() => setShowOtpModal(false)}>
        <View style={styles.authOverlay}>
          <Pressable style={styles.authDialog} onPress={() => undefined}>
            <View style={styles.authDialogIcon}>
              <Ionicons name={loginMethod === "phone" ? "chatbubble-ellipses-outline" : "mail-unread-outline"} size={22} color="#FFFFFF" />
            </View>
            <Text style={styles.authDialogTitle}>Verification du compte</Text>
            <Text style={styles.authDialogText}>
              {loginMethod === "phone"
                ? "Entrez le code recu par SMS pour ouvrir votre session."
                : "Entrez le code recu par e-mail pour ouvrir votre session."}
            </Text>
            <AuthField
              styles={styles}
              colors={colors}
              label="Code de verification"
              value={otpCode}
              onChangeText={(value) => setOtpCode(value.replace(/\D/g, "").slice(0, 6))}
              placeholder="Code a 6 chiffres"
              iconName="keypad-outline"
              keyboardType="phone-pad"
              hideLabel
            />
            <Pressable
              accessibilityRole="button"
              disabled={!canResendOtp || !!busyAction || loading}
              onPress={resendOtp}
              style={({ pressed }) => [styles.otpResendButton, (!canResendOtp || !!busyAction || loading) && styles.actionDisabled, pressed && styles.pressedSoft]}
            >
              <Ionicons name="refresh-outline" size={13} color="#D8B4FE" />
              <Text style={styles.otpResendText}>{canResendOtp ? "Renvoyer le code" : `Renvoi possible dans ${resendRemaining}s`}</Text>
            </Pressable>
            <View style={styles.authDialogActions}>
              <Pressable accessibilityRole="button" onPress={() => setShowOtpModal(false)} style={styles.authSecondaryButton}>
                <Text style={styles.authSecondaryText}>Plus tard</Text>
              </Pressable>
              <Pressable accessibilityRole="button" disabled={loading || !!busyAction || otpCode.trim().length !== 6} onPress={submit} style={[styles.authPrimaryButton, (loading || !!busyAction || otpCode.trim().length !== 6) && styles.actionDisabled]}>
                {loading || busyAction ? <ActivityIndicator size="small" color="#FFFFFF" /> : <Text style={styles.authPrimaryText}>Verifier</Text>}
              </Pressable>
            </View>
          </Pressable>
        </View>
      </Modal>

      <Modal visible={signupActivationVisible} transparent animationType="fade" onRequestClose={() => setSignupActivationVisible(false)}>
        <View style={styles.authOverlay}>
          <Pressable style={styles.authDialog} onPress={() => undefined}>
            <View style={styles.authDialogIcon}>
              <Ionicons name="shield-checkmark-outline" size={22} color="#FFFFFF" />
            </View>
            <Text style={styles.authDialogTitle}>Vérifiez votre adresse email</Text>
            <Text style={styles.authDialogText}>
              Nous avons envoyé un code de vérification à 6 chiffres à votre adresse email.
            </Text>
            {signupActivationMaskedEmail ? (
              <Text style={styles.activationEmailText}>{signupActivationMaskedEmail}</Text>
            ) : null}
            <Text style={styles.authDialogText}>
              Saisissez le code ci-dessous pour activer votre compte NOURU.
            </Text>
            <View style={styles.activationTimerPill}>
              <Ionicons name="time-outline" size={14} color="#C4B5FD" />
              <Text style={styles.activationTimerText}>{activationCountdown}</Text>
            </View>
            <VerificationCodeInput
              styles={styles}
              value={signupActivationCode}
              onChangeText={(value) => {
                setSignupActivationCode(value.replace(/\D/g, "").slice(0, 6));
                if (activationNotice?.type === "error") setActivationNotice(null);
              }}
            />
            {activationNotice ? (
              <View style={[styles.activationNotice, activationNotice.type === "success" ? styles.activationNoticeSuccess : styles.activationNoticeError]}>
                <Text style={styles.activationNoticeText}>{activationNotice.text}</Text>
              </View>
            ) : null}
            <Pressable
              accessibilityRole="button"
              disabled={!canResendActivation || !!busyAction || loading}
              onPress={resendSignupActivationCode}
              style={({ pressed }) => [styles.otpResendButton, (!canResendActivation || !!busyAction || loading) && styles.actionDisabled, pressed && styles.pressedSoft]}
            >
              <Ionicons name="refresh-outline" size={13} color="#D8B4FE" />
              <Text style={styles.otpResendText}>{canResendActivation ? "Renvoyer le code" : `Renvoi possible dans ${activationResendRemaining}s`}</Text>
            </Pressable>
            <View style={styles.authDialogActions}>
              <Pressable accessibilityRole="button" onPress={() => setSignupActivationVisible(false)} style={styles.authSecondaryButton}>
                <Text style={styles.authSecondaryText}>Plus tard</Text>
              </Pressable>
              <Pressable
                accessibilityRole="button"
                disabled={loading || busyAction === "signupEmailVerify" || signupActivationCode.trim().length !== 6}
                onPress={confirmSignupActivation}
                style={[styles.authPrimaryButton, (loading || busyAction === "signupEmailVerify" || signupActivationCode.trim().length !== 6) && styles.actionDisabled]}
              >
                {loading || busyAction === "signupEmailVerify" ? <ActivityIndicator size="small" color="#FFFFFF" /> : <Text style={styles.authPrimaryText}>Activer</Text>}
              </Pressable>
            </View>
          </Pressable>
        </View>
      </Modal>

      <Modal visible={showGoogleModal} transparent animationType="fade" onRequestClose={() => !busyAction && setShowGoogleModal(false)}>
        <View style={styles.authOverlay}>
          <Pressable style={styles.authDialog} onPress={() => undefined}>
            <View style={[styles.authDialogIcon, styles.googleDialogIcon]}>
              <Ionicons name="logo-google" size={22} color="#FFFFFF" />
            </View>
            <Text style={styles.authDialogTitle}>Connexion securisee</Text>
            <Text style={styles.authDialogText}>
              Continuez avec votre compte Google pour recuperer votre nom, votre photo et votre adresse e-mail verifiee.
            </Text>
            <View style={styles.googleDialogBox}>
              <View style={styles.googleDialogRow}>
                <View style={styles.googleDialogBadge}>
                  <Ionicons name="shield-checkmark-outline" size={14} color="#22C55E" />
                </View>
                <Text style={styles.googleDialogHint}>OAuth 2.0 officiel Google, session NOURU securisee.</Text>
              </View>
              {!isGoogleOAuthConfigured() ? (
                <Text style={styles.googleDialogConfigHint}>
                  Configuration Google incomplète. Ajoutez au minimum GOOGLE_OAUTH_CLIENT_ID et GOOGLE_OAUTH_CLIENT_SECRET côté serveur, ou les Client IDs Google dans l'application.
                </Text>
              ) : null}
            </View>
            <View style={styles.authDialogActions}>
              <Pressable disabled={!!busyAction} onPress={() => setShowGoogleModal(false)} style={({ pressed }) => [styles.authSecondaryButton, (!!busyAction) && styles.actionDisabled, pressed && styles.pressedSoft]}>
                <Text style={styles.authSecondaryText}>Plus tard</Text>
              </Pressable>
              <Pressable disabled={!!busyAction} onPress={() => socialLogin("google")} style={({ pressed }) => [styles.authPrimaryButton, styles.googleAuthButton, (!!busyAction) && styles.actionDisabled, pressed && styles.pressedSoft]}>
                {busyAction === "google" ? <ActivityIndicator size="small" color="#FFFFFF" /> : <Ionicons name="logo-google" size={16} color="#FFFFFF" />}
                <Text style={styles.authPrimaryText}>{busyAction === "google" ? "Connexion..." : "Continuer avec Google"}</Text>
              </Pressable>
            </View>
          </Pressable>
        </View>
      </Modal>

      <Modal visible={activationLoadingVisible} transparent animationType="fade">
        <View style={styles.activationOverlay}>
          <LinearGradient colors={["#080B18", "#111827", "#1E1238"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.activationCard}>
            <View style={styles.activationIconRing}>
              {activationLoadingStep === "done" ? (
                <Ionicons name="checkmark-circle" size={42} color="#22C55E" />
              ) : (
                <ActivityIndicator size="large" color="#C4B5FD" />
              )}
            </View>
            <Text style={styles.activationTitle}>
              {activationLoadingStep === "verifying"
                ? "Verification du code"
                : activationLoadingStep === "preparing"
                  ? "Preparation de votre espace"
                  : "Compte active"}
            </Text>
            <Text style={styles.activationText}>
              {activationLoadingStep === "verifying"
                ? "Nous confirmons votre adresse e-mail et securisons votre compte."
                : activationLoadingStep === "preparing"
                  ? "Creation de la session, synchronisation du profil et chargement de NOURU."
                  : "Bienvenue sur NOURU. Votre compte est maintenant operationnel."}
            </Text>
            <View style={styles.activationProgress}>
              {[0, 1, 2].map((step) => {
                const activeStep = activationLoadingStep === "verifying" ? 0 : activationLoadingStep === "preparing" ? 1 : 2;
                return <View key={`activation-step-${step}`} style={[styles.activationProgressDot, step <= activeStep && styles.activationProgressDotActive]} />;
              })}
            </View>
          </LinearGradient>
        </View>
      </Modal>

      <Modal visible={showLanguageModal} transparent animationType="fade" onRequestClose={() => setShowLanguageModal(false)}>
        <Pressable style={styles.langOverlay} onPress={() => setShowLanguageModal(false)}>
          <Pressable style={styles.langCard} onPress={() => undefined}>
            <Text style={styles.langTitle}>{t("common.language")}</Text>
            {(Object.keys(languageMeta) as LanguageCode[]).map((code) => (
              <Pressable
                key={code}
                accessibilityRole="button"
                onPress={() => {
                  setLanguage(code);
                  setShowLanguageModal(false);
                }}
                style={({ pressed }) => [styles.langRow, pressed && styles.pressedSoft]}
              >
                <Text style={styles.langRowText}>{languageMeta[code].name}</Text>
              </Pressable>
            ))}
          </Pressable>
        </Pressable>
      </Modal>

      <Modal visible={showCountryPicker} transparent animationType="fade" onRequestClose={() => setShowCountryPicker(false)}>
        <Pressable style={styles.langOverlay} onPress={() => setShowCountryPicker(false)}>
          <Pressable style={[styles.langCard, { maxHeight: 460 }]} onPress={() => undefined}>
            <Text style={styles.langTitle}>Indicatif pays</Text>
            <ScrollView showsVerticalScrollIndicator={false}>
              {COUNTRIES.map((c) => {
                const active = c.iso === countryIso;
                return (
                  <Pressable
                    key={c.iso}
                    accessibilityRole="button"
                    onPress={() => {
                      applyCountrySelection(c.iso, c.code);
                      setShowCountryPicker(false);
                    }}
                    style={({ pressed }) => [styles.countryRow, active && styles.countryRowActive, pressed && styles.pressedSoft]}
                  >
                    <Text style={styles.countryFlag}>{isoToFlagEmoji(c.iso)}</Text>
                    <Text style={styles.countryName} numberOfLines={1}>{c.name}</Text>
                    <Text style={styles.countryCode}>{c.code}</Text>
                    {active ? <Ionicons name="checkmark-circle" size={16} color="#7C3AED" /> : null}
                  </Pressable>
                );
              })}
            </ScrollView>
          </Pressable>
        </Pressable>
      </Modal>
    </SafeAreaView>
  );
}

function BrandLockup({ styles, darkText = false, transparent = false, large = false }: { styles: ReturnType<typeof makeStyles>; darkText?: boolean; transparent?: boolean; large?: boolean }) {
  return (
    <View style={styles.brandRow}>
      <View style={[styles.brandLogoWrap, darkText ? styles.brandLogoWrapDark : null, transparent ? styles.brandLogoWrapTransparent : null]}>
        <Image source={require("../../assets/footer_logo.png")} style={[styles.brandLogo, large ? styles.brandLogoLarge : null]} resizeMode="contain" />
      </View>
    </View>
  );
}

function AuthField({
  label,
  value,
  onChangeText,
  placeholder,
  iconName,
  keyboardType,
  secureTextEntry,
  trailingIconName,
  onTrailingPress,
  autoCapitalize = "none",
  hideLabel = false,
  styles,
  colors,
}: FieldProps & { styles: ReturnType<typeof makeStyles>; colors: AppColors }) {
  return (
    <View style={styles.fieldWrap}>
      {hideLabel ? null : <Text style={styles.fieldLabel}>{label}</Text>}
      <View style={styles.inputRow}>
        <View style={styles.inputIconWrap}>
          <Ionicons name={iconName} size={17} color={colors.textMuted} />
        </View>
        <TextInput
          value={value}
          onChangeText={onChangeText}
          placeholder={placeholder}
          placeholderTextColor={colors.textMuted}
          keyboardType={keyboardType}
          secureTextEntry={secureTextEntry}
          autoCapitalize={autoCapitalize}
          autoCorrect={false}
          style={styles.input}
        />
        {trailingIconName ? (
          <Pressable onPress={onTrailingPress} style={styles.trailingIconButton}>
            <Ionicons name={trailingIconName} size={18} color={colors.textMuted} />
          </Pressable>
        ) : null}
      </View>
    </View>
  );
}

function VerificationCodeInput({
  value,
  onChangeText,
  styles,
}: {
  value: string;
  onChangeText: (value: string) => void;
  styles: ReturnType<typeof makeStyles>;
}) {
  const inputRef = React.useRef<TextInput>(null);
  const digits = Array.from({ length: 6 }, (_, index) => value[index] || "");
  return (
    <Pressable accessibilityRole="button" onPress={() => inputRef.current?.focus()} style={styles.codeInputWrap}>
      {digits.map((digit, index) => {
        const active = value.length === index || (!!digit && value.length === index + 1);
        return (
          <View key={`activation-code-${index}`} style={[styles.codeCell, active && styles.codeCellActive]}>
            <Text style={styles.codeCellText}>{digit || ""}</Text>
          </View>
        );
      })}
      <TextInput
        ref={inputRef}
        value={value}
        onChangeText={(next) => onChangeText(next.replace(/\D/g, "").slice(0, 6))}
        keyboardType="number-pad"
        textContentType="oneTimeCode"
        autoComplete="one-time-code"
        maxLength={6}
        style={styles.hiddenCodeInput}
      />
    </Pressable>
  );
}

function RoleCard({
  active,
  iconName,
  title,
  onPress,
  styles,
  colors,
}: {
  active: boolean;
  iconName: keyof typeof Ionicons.glyphMap;
  title: string;
  onPress: () => void;
  styles: ReturnType<typeof makeStyles>;
  colors: AppColors;
}) {
  return (
    <Pressable
      accessibilityRole="button"
      onPress={onPress}
      style={({ pressed }) => [
        styles.roleCard,
        active ? styles.roleCardActive : styles.roleCardInactive,
        pressed && styles.pressedSoft,
      ]}
    >
      <View style={styles.roleInlineRow}>
        <View style={[styles.roleIconWrap, active ? styles.roleIconWrapActive : null]}>
          <Ionicons name={iconName} size={15} color={active ? colors.primary : colors.textMuted} />
        </View>
        <Text style={styles.roleTitle}>{title}</Text>
      </View>
    </Pressable>
  );
}

function CheckRow({
  active,
  text,
  onPress,
  styles,
}: {
  active: boolean;
  text: React.ReactNode;
  onPress: () => void;
  styles: ReturnType<typeof makeStyles>;
}) {
  return (
    <Pressable accessibilityRole="checkbox" accessibilityState={{ checked: active }} onPress={onPress} style={({ pressed }) => [styles.checkRow, pressed && styles.pressedSoft]}>
      <View style={[styles.checkMark, active ? styles.checkMarkActive : null]}>
        {active ? <Ionicons name="checkmark" size={13} color="#ffffff" /> : null}
      </View>
      <Text style={styles.checkText}>{text}</Text>
    </Pressable>
  );
}

function makeStyles(colors: AppColors, isDark: boolean) {
  return StyleSheet.create({
    flex: { flex: 1 },
    safe: { flex: 1, backgroundColor: colors.bg },
    scrollContent: {
      paddingHorizontal: 14,
      paddingTop: 0,
      paddingBottom: 10,
    },
    topOrb: {
      position: "absolute",
      top: -110,
      right: -70,
      width: 220,
      height: 220,
      borderRadius: 999,
      backgroundColor: isDark ? "rgba(60,97,122,0.18)" : "rgba(162,186,205,0.24)",
    },
    bottomOrb: {
      position: "absolute",
      bottom: -120,
      left: -100,
      width: 240,
      height: 240,
      borderRadius: 999,
      backgroundColor: isDark ? "rgba(32,61,79,0.2)" : "rgba(196,208,220,0.24)",
    },
    chromeRow: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "space-between",
      marginBottom: 2,
      gap: 12,
    },
    loginChromeRow: {
      marginBottom: 2,
    },
    chromeActions: { flexDirection: "row", alignItems: "center", gap: 10 },
    chromeIconButton: {
      width: 38,
      height: 38,
      borderRadius: 14,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: isDark ? "rgba(255,255,255,0.08)" : "rgba(255,255,255,0.82)",
      borderWidth: 1,
      borderColor: isDark ? "rgba(255,255,255,0.08)" : "rgba(33,38,70,0.06)",
    },
    loginChromeIconButton: {
      width: 34,
      height: 34,
      borderRadius: 17,
      backgroundColor: "rgba(255,255,255,0.05)",
      borderColor: "rgba(255,255,255,0.07)",
    },
    chromePill: {
      minHeight: 38,
      borderRadius: 14,
      paddingHorizontal: 12,
      flexDirection: "row",
      alignItems: "center",
      gap: 8,
      backgroundColor: isDark ? "rgba(255,255,255,0.08)" : "rgba(255,255,255,0.82)",
      borderWidth: 1,
      borderColor: isDark ? "rgba(255,255,255,0.08)" : "rgba(33,38,70,0.06)",
    },
    chromePillText: { color: colors.text, fontSize: 11, fontWeight: "900" },
    loginChromePill: {
      minHeight: 34,
      borderRadius: 17,
      paddingHorizontal: 12,
      backgroundColor: "rgba(255,255,255,0.05)",
      borderColor: "rgba(255,255,255,0.09)",
    },
    loginChromePillText: { color: "#F8FAFC", fontSize: 11.5 },
    heroCard: {
      minHeight: 176,
      borderRadius: 24,
      overflow: "hidden",
      paddingHorizontal: 16,
      paddingTop: 12,
      paddingBottom: 10,
      marginBottom: 6,
      borderWidth: 1,
      borderColor: "rgba(255,255,255,0.12)",
    },
    loginHeroCard: {
      minHeight: 214,
      paddingHorizontal: 14,
      paddingTop: 12,
      paddingBottom: 12,
      borderColor: "rgba(255,255,255,0.08)",
      backgroundColor: "#090D18",
    },
    loginHeroGlowPrimary: {
      position: "absolute",
      right: 40,
      top: 44,
      width: 120,
      height: 120,
      borderRadius: 999,
      backgroundColor: "rgba(124,58,237,0.24)",
    },
    loginHeroGlowSecondary: {
      position: "absolute",
      right: 88,
      top: 88,
      width: 72,
      height: 72,
      borderRadius: 999,
      backgroundColor: "rgba(236,72,153,0.18)",
    },
    loginHeroImage: {
      position: "absolute",
      right: -10,
      bottom: 0,
      width: 188,
      height: 178,
      opacity: 0.92,
    },
    loginHeroCopy: {
      width: "63%",
      gap: 8,
      zIndex: 2,
    },
    heroVisualWrap: {
      position: "absolute",
      right: -6,
      top: 8,
      width: 140,
      height: 180,
      alignItems: "center",
      justifyContent: "center",
    },
    heroVisualGlow: {
      position: "absolute",
      width: 124,
      height: 124,
      borderRadius: 999,
      backgroundColor: "rgba(255,255,255,0.18)",
      transform: [{ translateX: 18 }],
    },
    heroVisualPanel: {
      width: 88,
      height: 134,
      borderRadius: 26,
      backgroundColor: "rgba(255,255,255,0.18)",
      borderWidth: 1,
      borderColor: "rgba(255,255,255,0.24)",
      justifyContent: "flex-end",
      paddingBottom: 18,
      paddingHorizontal: 14,
      transform: [{ rotate: "12deg" }],
    },
    heroVisualBottle: {
      height: 56,
      borderRadius: 18,
      backgroundColor: "rgba(255,255,255,0.82)",
    },
    heroVisualAccentTop: {
      position: "absolute",
      top: 14,
      left: 14,
      width: 18,
      height: 18,
      borderRadius: 999,
      backgroundColor: "rgba(255,255,255,0.65)",
    },
    heroVisualAccentBottom: {
      position: "absolute",
      bottom: 14,
      right: 12,
      width: 12,
      height: 38,
      borderRadius: 999,
      backgroundColor: "rgba(255,255,255,0.55)",
    },
    brandRow: {
      flexDirection: "row",
      alignItems: "center",
    },
    brandLogoWrap: {
      borderRadius: 16,
      paddingHorizontal: 12,
      paddingVertical: 8,
      backgroundColor: "rgba(255,255,255,0.92)",
    },
    brandLogoWrapDark: {
      backgroundColor: "rgba(255,255,255,0.96)",
    },
    brandLogoWrapTransparent: {
      paddingHorizontal: 0,
      paddingVertical: 0,
      backgroundColor: "transparent",
    },
    brandLogo: {
      width: 90,
      height: 22,
    },
    brandLogoLarge: {
      width: 138,
      height: 34,
    },
    heroTagRow: {
      flexDirection: "row",
      flexWrap: "nowrap",
      gap: 8,
      marginTop: 10,
      marginBottom: 6,
      paddingRight: 0,
    },
    heroTag: {
      flexDirection: "row",
      alignItems: "center",
      gap: 6,
      borderRadius: 999,
      paddingHorizontal: 10,
      paddingVertical: 6,
      backgroundColor: "rgba(255,255,255,0.13)",
      borderWidth: 1,
      borderColor: "rgba(255,255,255,0.14)",
    },
    loginHeroTag: {
      gap: 5,
      paddingHorizontal: 9,
      paddingVertical: 5,
      backgroundColor: "rgba(17,24,39,0.52)",
      borderColor: "rgba(124,58,237,0.16)",
    },
    heroTagText: { color: "#ffffff", fontSize: 10.5, fontWeight: "800" },
    loginHeroWelcome: {
      marginTop: 4,
      fontSize: 25,
      lineHeight: 29,
      fontWeight: "900",
    },
    loginHeroWelcomePrimary: {
      color: "#A855F7",
    },
    loginHeroWelcomeAccent: {
      color: "#FB7185",
    },
    loginHeroSubtitle: {
      color: "rgba(248,250,252,0.86)",
      fontSize: 11.5,
      lineHeight: 17,
      fontWeight: "500",
      maxWidth: 176,
    },
    heroEyebrow: {
      marginTop: 6,
      color: "rgba(255,255,255,0.74)",
      fontSize: 10.5,
      fontWeight: "800",
      letterSpacing: 1.8,
      textTransform: "uppercase",
    },
    heroTitle: {
      marginTop: 2,
      color: "#ffffff",
      fontSize: 22,
      lineHeight: 25,
      fontWeight: "900",
      maxWidth: 150,
    },
    heroSubtitle: {
      marginTop: 4,
      color: "rgba(255,255,255,0.86)",
      fontSize: 11,
      lineHeight: 15,
      maxWidth: 170,
      fontWeight: "600",
    },
    signupIntroCard: {
      borderRadius: 0,
      paddingHorizontal: 2,
      paddingTop: 2,
      paddingBottom: 4,
      marginBottom: 2,
      borderWidth: 0,
      backgroundColor: "transparent",
    },
    signupIntroTitle: {
      marginTop: 4,
      fontSize: 22,
      lineHeight: 26,
      fontWeight: "900",
      maxWidth: 250,
    },
    signupIntroTitlePrimary: {
      color: "#A855F7",
    },
    signupIntroSubtitle: {
      marginTop: 4,
      color: "rgba(248,250,252,0.84)",
      fontSize: 12,
      lineHeight: 18,
      fontWeight: "500",
      maxWidth: 244,
    },
    sheetCard: {
      borderRadius: 24,
      padding: 10,
      backgroundColor: isDark ? "rgba(20,23,40,0.94)" : "rgba(255,255,255,0.95)",
      borderWidth: 1,
      borderColor: isDark ? "rgba(255,255,255,0.08)" : "rgba(31,33,70,0.06)",
      shadowColor: "#090a12",
      shadowOffset: { width: 0, height: 16 },
      shadowOpacity: isDark ? 0.32 : 0.1,
      shadowRadius: 24,
      elevation: 10,
    },
    sheetCardOverlap: { marginTop: -10 },
    loginSheetCard: {
      borderRadius: 22,
      paddingHorizontal: 12,
      paddingTop: 12,
      paddingBottom: 10,
      backgroundColor: "rgba(14,18,31,0.96)",
      borderColor: "rgba(255,255,255,0.08)",
    },
    signupSheetCard: {
      borderRadius: 22,
      paddingHorizontal: 12,
      paddingTop: 12,
      paddingBottom: 12,
      backgroundColor: "rgba(14,18,31,0.96)",
      borderColor: "rgba(255,255,255,0.08)",
    },
    loginSheetHeaderRow: {
      flexDirection: "row",
      alignItems: "flex-start",
      justifyContent: "space-between",
      gap: 12,
      marginBottom: 10,
    },
    loginSheetTitle: {
      color: "#F8FAFC",
      fontSize: 18,
      fontWeight: "900",
    },
    loginSheetHeaderSide: {
      alignItems: "flex-end",
      gap: 2,
      maxWidth: 124,
    },
    loginSheetHeaderHint: {
      color: "rgba(248,250,252,0.58)",
      fontSize: 10.5,
      fontWeight: "600",
      textAlign: "right",
    },
    loginSheetSignupLink: {
      color: "#A855F7",
      fontSize: 10.8,
      fontWeight: "900",
    },
    segmentWrap: {
      flexDirection: "row",
      padding: 3,
      borderRadius: 15,
      backgroundColor: isDark ? "rgba(255,255,255,0.05)" : "#edf2f6",
      marginBottom: 8,
    },
    segmentBtn: {
      flex: 1,
      minHeight: 40,
      borderRadius: 12,
      alignItems: "center",
      justifyContent: "center",
    },
    segmentBtnActive: { backgroundColor: isDark ? "rgba(255,255,255,0.08)" : "#ffffff" },
    segmentBtnInactive: { backgroundColor: "transparent" },
    segmentText: { fontSize: 12, fontWeight: "900" },
    segmentTextActive: { color: colors.text },
    segmentTextInactive: { color: colors.textMuted },
    alert: {
      flexDirection: "row",
      alignItems: "center",
      gap: 10,
      borderRadius: 14,
      paddingHorizontal: 12,
      paddingVertical: 10,
      marginBottom: 10,
    },
    alertSuccess: {
      backgroundColor: isDark ? "rgba(68,179,122,0.16)" : "rgba(68,179,122,0.12)",
      borderWidth: 1,
      borderColor: "rgba(68,179,122,0.18)",
    },
    alertError: {
      backgroundColor: isDark ? "rgba(209,77,114,0.14)" : "rgba(209,77,114,0.1)",
      borderWidth: 1,
      borderColor: "rgba(209,77,114,0.18)",
    },
    alertText: { flex: 1, color: colors.text, fontSize: 11.5, lineHeight: 16, fontWeight: "700" },
    socialCompactRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 7,
      marginBottom: 2,
    },
    loginSocialCompactRow: {
      marginBottom: 6,
    },
    socialCompactAction: {
      minHeight: 38,
      borderRadius: 12,
      paddingHorizontal: 9,
      flex: 1,
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "center",
      gap: 6,
      borderWidth: 1,
      borderColor: isDark ? "rgba(255,255,255,0.08)" : "rgba(31,33,70,0.08)",
      backgroundColor: isDark ? "rgba(255,255,255,0.03)" : "#fcfbff",
    },
    loginSocialCompactAction: {
      minHeight: 40,
      borderRadius: 14,
      paddingHorizontal: 8,
      backgroundColor: "rgba(255,255,255,0.02)",
      borderColor: "rgba(255,255,255,0.08)",
    },
    socialCompactActionActive: {
      backgroundColor: "rgba(124,58,237,0.18)",
      borderColor: "rgba(168,85,247,0.42)",
    },
    actionDisabled: { opacity: 0.58 },
    socialCompactIconWrap: {
      width: 24,
      height: 24,
      borderRadius: 8,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: isDark ? "rgba(255,255,255,0.08)" : "#eef3f8",
    },
    socialCompactText: { color: colors.text, fontSize: 10.5, fontWeight: "900" },
    socialCompactTextActive: { color: "#FFFFFF" },
    biometricButton: {
      minHeight: 40,
      borderRadius: 14,
      alignItems: "center",
      justifyContent: "center",
      flexDirection: "row",
      gap: 8,
      marginBottom: 4,
      backgroundColor: "rgba(124,58,237,0.32)",
      borderWidth: 1,
      borderColor: "rgba(168,85,247,0.42)",
    },
    biometricButtonText: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
    dividerRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 10,
      marginVertical: 7,
    },
    dividerLine: { flex: 1, height: 1, backgroundColor: isDark ? "rgba(255,255,255,0.08)" : "#e3ebf0" },
    dividerText: {
      color: colors.textMuted,
      fontSize: 10,
      fontWeight: "900",
      letterSpacing: 1.1,
    },
    formBlock: { gap: 8 },
    signupFormBlock: { gap: 7 },
    loginMethodRow: {
      flexDirection: "row",
      gap: 7,
      padding: 3,
      borderRadius: 15,
      backgroundColor: isDark ? "rgba(255,255,255,0.04)" : "rgba(238,243,248,0.92)",
    },
    loginMethodChip: {
      flex: 1,
      minHeight: 34,
      borderRadius: 12,
      alignItems: "center",
      justifyContent: "center",
      flexDirection: "row",
      gap: 6,
    },
    loginMethodChipActive: {
      backgroundColor: "#7C3AED",
    },
    loginMethodText: { color: colors.textMuted, fontSize: 10.5, fontWeight: "900" },
    loginMethodTextActive: { color: "#FFFFFF" },
    otpResendButton: {
      minHeight: 34,
      borderRadius: 12,
      alignItems: "center",
      justifyContent: "center",
      flexDirection: "row",
      gap: 7,
      backgroundColor: "rgba(124,58,237,0.14)",
      borderWidth: 1,
      borderColor: "rgba(168,85,247,0.28)",
    },
    otpResendText: { color: "#D8B4FE", fontSize: 10.5, fontWeight: "900" },
    fieldWrap: { gap: 4 },
    fieldLabel: { color: colors.text, fontSize: 10.5, fontWeight: "900" },
    inputRow: {
      minHeight: 40,
      flexDirection: "row",
      alignItems: "center",
      borderRadius: 14,
      borderWidth: 1,
      borderColor: isDark ? "rgba(255,255,255,0.08)" : "rgba(31,33,70,0.08)",
      backgroundColor: isDark ? "rgba(255,255,255,0.03)" : "#fcfbff",
    },
    inputIconWrap: {
      width: 34,
      height: 38,
      alignItems: "center",
      justifyContent: "center",
    },
    input: {
      flex: 1,
      color: colors.text,
      fontSize: 12,
      fontWeight: "700",
      paddingVertical: 8,
      paddingRight: 10,
    },
    trailingIconButton: {
      width: 34,
      height: 38,
      alignItems: "center",
      justifyContent: "center",
    },
    textLinkWrap: {
      alignSelf: "flex-end",
      marginTop: 8,
      marginBottom: 2,
      paddingVertical: 2,
    },
    textLink: { color: colors.headerMiddle, fontSize: 11.5, fontWeight: "900" },
    loginHelperRow: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "space-between",
      gap: 8,
      marginTop: 2,
      marginBottom: 2,
    },
    loginRememberWrap: {
      flexDirection: "row",
      alignItems: "center",
      gap: 8,
    },
    loginRememberBox: {
      width: 18,
      height: 18,
      borderRadius: 5,
      borderWidth: 1,
      borderColor: "rgba(255,255,255,0.16)",
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "transparent",
    },
    loginRememberBoxActive: {
      backgroundColor: "#7C3AED",
      borderColor: "#7C3AED",
    },
    loginRememberText: {
      color: "#F8FAFC",
      fontSize: 10.8,
      fontWeight: "700",
    },
    loginForgotWrap: {
      marginTop: 0,
      marginBottom: 0,
      alignSelf: "auto",
    },
    loginForgotText: {
      color: "#A855F7",
      fontSize: 10.8,
    },
    roleRow: {
      flexDirection: "row",
      gap: 8,
      marginBottom: 8,
    },
    roleInlineRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 6,
    },
    roleCard: {
      flex: 1,
      borderRadius: 14,
      paddingHorizontal: 8,
      paddingVertical: 10,
      borderWidth: 1,
    },
    roleCardActive: {
      backgroundColor: "rgba(124,58,237,0.24)",
      borderColor: "rgba(124,58,237,0.32)",
    },
    roleCardInactive: {
      backgroundColor: isDark ? "rgba(255,255,255,0.03)" : "#fcfbff",
      borderColor: isDark ? "rgba(255,255,255,0.08)" : "rgba(31,33,70,0.08)",
    },
    roleIconWrap: {
      width: 22,
      height: 22,
      borderRadius: 7,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: isDark ? "rgba(255,255,255,0.06)" : "#eef3f8",
    },
    roleIconWrapActive: { backgroundColor: isDark ? "rgba(180,138,67,0.16)" : "rgba(180,138,67,0.14)" },
    roleTitle: { color: colors.text, fontSize: 11, fontWeight: "900" },
    signupDualRow: {
      flexDirection: "row",
      gap: 7,
    },
    signupDualCol: {
      flex: 1,
    },
    identityFilePicker: {
      flexDirection: "row",
      alignItems: "center",
      gap: 10,
      paddingHorizontal: 12,
      paddingVertical: 11,
      borderRadius: 14,
      borderWidth: 1,
      borderStyle: "dashed",
      borderColor: "rgba(168,85,247,0.45)",
      backgroundColor: "rgba(124,58,237,0.10)",
      marginTop: 6,
    },
    identityFilePickerText: { flex: 1, color: colors.text, fontSize: 11.5, fontWeight: "700" },
    shopTypeBlock: {
      gap: 8,
      paddingHorizontal: 10,
      paddingVertical: 10,
      borderRadius: 16,
      borderWidth: 1,
      borderColor: "rgba(168,85,247,0.20)",
      backgroundColor: "rgba(124,58,237,0.08)",
    },
    shopTypeHeader: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "space-between",
      gap: 10,
    },
    shopTypeTitleRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 7,
    },
    shopTypeTitle: { color: colors.text, fontSize: 11.5, fontWeight: "900" },
    shopTypeCounter: { color: "#C4B5FD", fontSize: 10.5, fontWeight: "900", marginLeft: "auto" },
    shopTypeHint: { color: colors.textMuted, fontSize: 10.3, lineHeight: 14, fontWeight: "700" },
    shopTypeList: {
      gap: 7,
      paddingRight: 6,
    },
    shopTypeChip: {
      minHeight: 34,
      maxWidth: 178,
      borderRadius: 999,
      flexDirection: "row",
      alignItems: "center",
      gap: 6,
      paddingHorizontal: 12,
      borderWidth: 1,
      borderColor: "rgba(196,181,253,0.24)",
      backgroundColor: "rgba(255,255,255,0.04)",
    },
    shopTypeChipActive: {
      backgroundColor: "#7C3AED",
      borderColor: "#A855F7",
    },
    shopTypeChipText: { color: colors.text, fontSize: 10.8, fontWeight: "800", maxWidth: 132 },
    shopTypeChipTextActive: { color: "#FFFFFF" },
    shopTypeEmpty: {
      minHeight: 34,
      borderRadius: 12,
      flexDirection: "row",
      alignItems: "center",
      gap: 7,
      paddingHorizontal: 10,
      backgroundColor: "rgba(245,158,11,0.12)",
      borderWidth: 1,
      borderColor: "rgba(245,158,11,0.20)",
    },
    shopTypeEmptyText: { flex: 1, color: "#FCD34D", fontSize: 10.5, lineHeight: 15, fontWeight: "800" },
    shopLocationHint: {
      marginTop: -2,
      marginBottom: 4,
      flexDirection: "row",
      alignItems: "center",
      gap: 7,
      paddingHorizontal: 10,
    },
    shopLocationHintText: {
      flex: 1,
      color: colors.textMuted,
      fontSize: 10.2,
      lineHeight: 14,
      fontWeight: "700",
    },
    physicalShopCard: {
      minHeight: 58,
      borderRadius: 16,
      borderWidth: 1,
      borderColor: "rgba(196,181,253,0.22)",
      backgroundColor: isDark ? "rgba(255,255,255,0.035)" : "#fcfbff",
      flexDirection: "row",
      alignItems: "center",
      gap: 10,
      paddingHorizontal: 11,
      paddingVertical: 9,
    },
    physicalShopCardActive: {
      borderColor: "rgba(168,85,247,0.48)",
      backgroundColor: "rgba(124,58,237,0.11)",
    },
    physicalShopIcon: {
      width: 38,
      height: 38,
      borderRadius: 14,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "rgba(124,58,237,0.12)",
      borderWidth: 1,
      borderColor: "rgba(196,181,253,0.22)",
    },
    physicalShopIconActive: {
      backgroundColor: "#7C3AED",
      borderColor: "#A855F7",
    },
    physicalShopText: { flex: 1, gap: 3 },
    physicalShopTitle: { color: colors.text, fontSize: 12, fontWeight: "900" },
    physicalShopHint: { color: colors.textMuted, fontSize: 10.3, lineHeight: 14, fontWeight: "700" },
    physicalShopSwitch: {
      width: 42,
      height: 24,
      borderRadius: 999,
      padding: 3,
      justifyContent: "center",
      backgroundColor: "rgba(148,163,184,0.22)",
      borderWidth: 1,
      borderColor: "rgba(148,163,184,0.22)",
    },
    physicalShopSwitchActive: {
      backgroundColor: "rgba(124,58,237,0.40)",
      borderColor: "rgba(168,85,247,0.58)",
    },
    physicalShopSwitchDot: {
      width: 18,
      height: 18,
      borderRadius: 999,
      backgroundColor: "rgba(255,255,255,0.82)",
    },
    physicalShopSwitchDotActive: {
      alignSelf: "flex-end",
      backgroundColor: "#FFFFFF",
    },
    passwordStrengthWrap: {
      gap: 6,
      paddingHorizontal: 10,
      paddingVertical: 9,
      borderRadius: 14,
      backgroundColor: isDark ? "rgba(255,255,255,0.035)" : "#F8FAFC",
      borderWidth: 1,
      borderColor: isDark ? "rgba(255,255,255,0.08)" : "rgba(31,33,70,0.08)",
    },
    passwordStrengthHeader: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "space-between",
      gap: 8,
    },
    passwordStrengthLabel: { color: colors.textMuted, fontSize: 10.5, fontWeight: "800" },
    passwordStrengthValue: { fontSize: 10.8, fontWeight: "900" },
    passwordStrengthBars: {
      flexDirection: "row",
      gap: 5,
    },
    passwordStrengthBar: {
      flex: 1,
      height: 5,
      borderRadius: 999,
      backgroundColor: "rgba(148,163,184,0.25)",
      opacity: 0.7,
    },
    passwordStrengthHint: { color: colors.textMuted, fontSize: 10.2, lineHeight: 14, fontWeight: "700" },
    passwordMatchRow: {
      minHeight: 32,
      borderRadius: 12,
      flexDirection: "row",
      alignItems: "center",
      gap: 7,
      paddingHorizontal: 10,
      backgroundColor: isDark ? "rgba(255,255,255,0.035)" : "#F8FAFC",
      borderWidth: 1,
      borderColor: isDark ? "rgba(255,255,255,0.08)" : "rgba(31,33,70,0.08)",
    },
    passwordMatchOk: {
      backgroundColor: "rgba(34,197,94,0.10)",
      borderColor: "rgba(34,197,94,0.22)",
    },
    passwordMatchError: {
      backgroundColor: "rgba(239,68,68,0.10)",
      borderColor: "rgba(239,68,68,0.22)",
    },
    passwordMatchText: { flex: 1, fontSize: 10.5, lineHeight: 14, fontWeight: "800" },
    categoriesBlock: { marginTop: 8 },
    categoriesTitle: { color: colors.text, fontSize: 11, fontWeight: "800", marginBottom: 6 },
    categoriesRow: { flexDirection: "row", flexWrap: "wrap", gap: 6 },
    categoryChip: {
      flexDirection: "row",
      alignItems: "center",
      gap: 4,
      paddingHorizontal: 8,
      paddingVertical: 6,
      borderRadius: 999,
      borderWidth: 1,
      borderColor: "rgba(168,85,247,0.40)",
      backgroundColor: "rgba(124,58,237,0.08)",
    },
    categoryChipActive: {
      backgroundColor: "#7C3AED",
      borderColor: "#7C3AED",
    },
    categoryChipText: { color: colors.text, fontSize: 10.5, fontWeight: "800" },
    categoryChipTextActive: { color: "#FFFFFF" },
    phoneRow: {
      minHeight: 40,
      flexDirection: "row",
      alignItems: "center",
      borderRadius: 14,
      borderWidth: 1,
      borderColor: isDark ? "rgba(255,255,255,0.08)" : "rgba(31,33,70,0.08)",
      backgroundColor: isDark ? "rgba(255,255,255,0.03)" : "#fcfbff",
      overflow: "hidden",
    },
    phonePrefix: {
      width: 96,
      alignSelf: "stretch",
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: isDark ? "rgba(255,255,255,0.05)" : "#eef3f8",
      borderRightWidth: 1,
      borderRightColor: isDark ? "rgba(255,255,255,0.08)" : "rgba(31,33,70,0.08)",
      gap: 6,
      paddingHorizontal: 8,
    },
    phonePrefixCountry: {
      color: colors.text,
      fontSize: 18,
      fontWeight: "900",
      lineHeight: 18,
    },
    phonePrefixCode: { color: colors.text, fontSize: 11, fontWeight: "800" },
    phoneInput: {
      flex: 1,
      color: colors.text,
      fontSize: 12,
      fontWeight: "700",
      paddingHorizontal: 10,
      paddingVertical: 8,
    },
    checklistWrap: {
      gap: 8,
      marginTop: 6,
      marginBottom: 8,
    },
    checkRow: {
      flexDirection: "row",
      alignItems: "flex-start",
      gap: 9,
    },
    checkMark: {
      width: 18,
      height: 18,
      borderRadius: 6,
      marginTop: 1,
      borderWidth: 1,
      borderColor: isDark ? "rgba(255,255,255,0.12)" : "rgba(31,33,70,0.12)",
      backgroundColor: "transparent",
      alignItems: "center",
      justifyContent: "center",
    },
    checkMarkActive: {
      backgroundColor: colors.primary,
      borderColor: colors.primary,
    },
    checkText: { flex: 1, color: colors.text, fontSize: 11, lineHeight: 16, fontWeight: "600" },
    legalLinkText: {
      color: "#A855F7",
      fontSize: 11,
      lineHeight: 16,
      fontWeight: "700",
    },
    primaryButton: {
      marginTop: 6,
      borderRadius: 16,
      overflow: "hidden",
    },
    loginPrimaryButton: {
      marginTop: 8,
      borderRadius: 18,
    },
    signupPrimaryButton: {
      marginTop: 8,
      borderRadius: 18,
    },
    primaryButtonDisabled: { opacity: 0.58 },
    primaryButtonGradient: {
      minHeight: 40,
      alignItems: "center",
      justifyContent: "center",
      paddingHorizontal: 14,
    },
    loginPrimaryButtonGradient: {
      minHeight: 46,
    },
    signupPrimaryButtonGradient: {
      minHeight: 46,
    },
    primaryButtonContentRow: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "center",
      gap: 8,
    },
    primaryButtonText: { color: colors.textOnDark, fontSize: 12.5, fontWeight: "900" },
    footerSwitchRow: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "center",
      gap: 8,
      marginTop: 6,
      flexWrap: "wrap",
    },
    footerSwitchText: { color: colors.textMuted, fontSize: 11.5, fontWeight: "700" },
    footerSwitchButton: { paddingVertical: 2, paddingHorizontal: 2 },
    footerSwitchButtonText: { color: colors.headerMiddle, fontSize: 11.5, fontWeight: "900" },
    loginSecurityRow: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "center",
      gap: 8,
      marginTop: 12,
      paddingTop: 4,
    },
    loginSecurityText: {
      color: "rgba(248,250,252,0.50)",
      fontSize: 10.5,
      fontWeight: "600",
      textAlign: "center",
    },
    langOverlay: {
      flex: 1,
      justifyContent: "center",
      padding: 18,
      backgroundColor: "rgba(7,10,18,0.42)",
    },
    langCard: {
      borderRadius: 24,
      padding: 16,
      backgroundColor: colors.surface,
      borderWidth: 1,
      borderColor: isDark ? "rgba(255,255,255,0.08)" : "rgba(31,33,70,0.08)",
    },
    authOverlay: {
      flex: 1,
      justifyContent: "center",
      padding: 18,
      backgroundColor: "rgba(3,6,17,0.76)",
    },
    authDialog: {
      gap: 12,
      borderRadius: 24,
      padding: 18,
      backgroundColor: isDark ? "#111827" : "#FFFFFF",
      borderWidth: 1,
      borderColor: isDark ? "rgba(255,255,255,0.10)" : "rgba(31,33,70,0.10)",
      shadowColor: "#7C3AED",
      shadowOpacity: 0.26,
      shadowRadius: 24,
      elevation: 12,
    },
    authDialogIcon: {
      width: 46,
      height: 46,
      borderRadius: 16,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "#7C3AED",
    },
    googleDialogIcon: {
      backgroundColor: "#4285F4",
      shadowColor: "#4285F4",
      shadowOpacity: 0.22,
      shadowRadius: 18,
      shadowOffset: { width: 0, height: 10 },
      elevation: 8,
    },
    authDialogTitle: { color: colors.text, fontSize: 18, fontWeight: "900" },
    authDialogText: { color: colors.textMuted, fontSize: 12.5, fontWeight: "700", lineHeight: 18 },
    googleDialogBox: {
      width: "100%",
      borderRadius: 16,
      padding: 14,
      gap: 10,
      backgroundColor: isDark ? "rgba(255,255,255,0.04)" : "rgba(15,23,42,0.04)",
      borderWidth: 1,
      borderColor: isDark ? "rgba(255,255,255,0.08)" : "rgba(15,23,42,0.08)",
    },
    googleDialogRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 10,
    },
    googleDialogBadge: {
      width: 28,
      height: 28,
      borderRadius: 14,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "rgba(34,197,94,0.12)",
    },
    googleDialogHint: {
      flex: 1,
      color: colors.text,
      fontSize: 11.5,
      fontWeight: "800",
      lineHeight: 16,
    },
    googleDialogConfigHint: {
      color: colors.textMuted,
      fontSize: 11,
      fontWeight: "700",
      lineHeight: 16,
    },
    codeInputWrap: {
      minHeight: 54,
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "space-between",
      gap: 7,
      marginTop: 2,
    },
    codeCell: {
      flex: 1,
      height: 52,
      borderRadius: 16,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: isDark ? "rgba(255,255,255,0.06)" : "#F8FAFC",
      borderWidth: 1,
      borderColor: isDark ? "rgba(255,255,255,0.10)" : "rgba(31,33,70,0.10)",
    },
    codeCellActive: {
      borderColor: "#A855F7",
      backgroundColor: "rgba(124,58,237,0.16)",
      shadowColor: "#A855F7",
      shadowOpacity: 0.22,
      shadowRadius: 10,
      elevation: 4,
    },
    codeCellText: { color: colors.text, fontSize: 20, fontWeight: "900" },
    hiddenCodeInput: {
      position: "absolute",
      width: 1,
      height: 1,
      opacity: 0,
    },
    activationNotice: {
      borderRadius: 13,
      paddingHorizontal: 12,
      paddingVertical: 10,
      borderWidth: 1,
    },
    activationNoticeSuccess: {
      backgroundColor: "rgba(34,197,94,0.12)",
      borderColor: "rgba(34,197,94,0.24)",
    },
    activationNoticeError: {
      backgroundColor: "rgba(239,68,68,0.12)",
      borderColor: "rgba(239,68,68,0.24)",
    },
    activationNoticeText: { color: colors.text, fontSize: 11.5, lineHeight: 16, fontWeight: "800" },
    activationEmailText: {
      alignSelf: "flex-start",
      color: "#C4B5FD",
      fontSize: 12.5,
      fontWeight: "900",
      backgroundColor: "rgba(124,58,237,0.14)",
      borderWidth: 1,
      borderColor: "rgba(196,181,253,0.20)",
      paddingHorizontal: 10,
      paddingVertical: 7,
      borderRadius: 999,
    },
    activationTimerPill: {
      alignSelf: "flex-start",
      flexDirection: "row",
      alignItems: "center",
      gap: 6,
      minHeight: 30,
      paddingHorizontal: 10,
      borderRadius: 999,
      backgroundColor: "rgba(15,23,42,0.78)",
      borderWidth: 1,
      borderColor: "rgba(196,181,253,0.20)",
    },
    activationTimerText: { color: "#F8FAFC", fontSize: 12, fontWeight: "900", letterSpacing: 0 },
    authDialogActions: { flexDirection: "row", gap: 10, marginTop: 2 },
    authSecondaryButton: {
      flex: 1,
      minHeight: 42,
      borderRadius: 14,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: isDark ? "rgba(255,255,255,0.06)" : "#F4F4F8",
      borderWidth: 1,
      borderColor: isDark ? "rgba(255,255,255,0.08)" : "rgba(31,33,70,0.08)",
    },
    authSecondaryText: { color: colors.text, fontSize: 12, fontWeight: "900" },
    authPrimaryButton: {
      flex: 1,
      minHeight: 42,
      borderRadius: 14,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "#7C3AED",
    },
    authPrimaryText: { color: "#FFFFFF", fontSize: 12, fontWeight: "900" },
    googleAuthButton: {
      backgroundColor: "#4285F4",
      flexDirection: "row",
      gap: 8,
    },
    activationOverlay: {
      flex: 1,
      justifyContent: "center",
      padding: 20,
      backgroundColor: "rgba(3,6,17,0.88)",
    },
    activationCard: {
      minHeight: 280,
      borderRadius: 30,
      padding: 22,
      alignItems: "center",
      justifyContent: "center",
      borderWidth: 1,
      borderColor: "rgba(196,181,253,0.22)",
      shadowColor: "#7C3AED",
      shadowOpacity: 0.34,
      shadowRadius: 30,
      elevation: 16,
    },
    activationIconRing: {
      width: 84,
      height: 84,
      borderRadius: 999,
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "rgba(124,58,237,0.18)",
      borderWidth: 1,
      borderColor: "rgba(196,181,253,0.28)",
      marginBottom: 18,
    },
    activationTitle: { color: "#F8FAFC", fontSize: 20, lineHeight: 25, fontWeight: "900", textAlign: "center" },
    activationText: { color: "rgba(248,250,252,0.72)", fontSize: 12.5, lineHeight: 18, fontWeight: "700", textAlign: "center", marginTop: 8 },
    activationProgress: {
      flexDirection: "row",
      gap: 8,
      marginTop: 22,
    },
    activationProgressDot: {
      width: 28,
      height: 5,
      borderRadius: 999,
      backgroundColor: "rgba(148,163,184,0.26)",
    },
    activationProgressDotActive: {
      backgroundColor: "#A855F7",
    },
    langTitle: { color: colors.text, fontSize: 15, fontWeight: "900", marginBottom: 8 },
    langRow: { borderRadius: 14, paddingHorizontal: 12, paddingVertical: 13 },
    langRowText: { color: colors.text, fontSize: 14, fontWeight: "800" },
    countryRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 10,
      paddingHorizontal: 10,
      paddingVertical: 10,
      borderRadius: 12,
      marginBottom: 2,
    },
    countryRowActive: {
      backgroundColor: "rgba(124,58,237,0.16)",
      borderWidth: 1,
      borderColor: "rgba(124,58,237,0.40)",
    },
    countryFlag: { fontSize: 18 },
    countryName: { flex: 1, color: colors.text, fontSize: 12.5, fontWeight: "800" },
    countryCode: { color: colors.textMuted, fontSize: 12, fontWeight: "900" },
    pressedSoft: { opacity: 0.84 },
  });
}
