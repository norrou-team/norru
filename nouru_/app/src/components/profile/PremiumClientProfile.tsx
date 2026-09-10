import React, { useEffect, useMemo, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import * as ImagePicker from "expo-image-picker";
import {
  ActivityIndicator,
  Image,
  Modal,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Switch,
  Text,
  TextInput,
  View,
} from "react-native";
import { apiGetJson, apiPostMultipart, apiPostJson } from "../../api/http";
import { endpoints } from "../../api/endpoints";
import { useAuth } from "../../auth/AuthContext";
import { languageMeta, type LanguageCode } from "../../i18n/translations";
import { useTheme } from "../../context/ThemeContext";
import type { Product } from "../../types/Product";
import { CLIENT_FALLBACK_AVATAR, resolvePhotoUri } from "../../utils/userPhoto";
import { AffiliateWalletPanel } from "../commerce/AffiliateWalletPanel";
import DateInputField from "./DateInputField";
import { initSystemNotifications, pushSystemNotification } from "../../utils/systemNotifications";

// ─── Types ────────────────────────────────────────────────────────────────────

type IconName = React.ComponentProps<typeof Ionicons>["name"];
type TabKey = "overview" | "infos" | "address" | "security" | "prefs";
type CollectionKey = "orders" | "in_progress" | "favorites" | "followed_boutiques" | "coupons";

interface Props {
  displayName?: string;
  avatarUri?: string;
  onOpenProduct?: (product: Product) => void;
  onOpenBoutique?: (boutiqueId: string) => void;
  onOpenNotifications?: () => void;
  onOpenPrivacy?: () => void;
  onOpenTerms?: () => void;
  onOpenDeleteAccount?: () => void;
  onLogout?: () => void;
}

interface ProfileCollectionItem {
  id: string;
  type?: "product" | "boutique";
  product?: Product;
  boutique_id?: string;
  name?: string;
  photo?: string;
  price?: number;
}

interface ProfileUser {
  id?: string;
  name?: string;
  email?: string;
  phone?: string;
  city?: string;
  country?: string;
  birthday?: string;
  gender?: string;
  avatar?: string;
  email_verified?: boolean;
  phone_verified?: boolean;
  kyc_status?: string;
  created_at?: string;
  session_id?: string;
}

interface ProfileStats {
  orders?: number;
  in_progress_orders?: number;
  pending_delivery?: number;
  favorites?: number;
  followed_boutiques?: number;
  coupons_available?: number;
  vip_points?: number;
  vip_target?: number;
  loyalty_level?: string;
  total_spent?: number;
  affiliate_balance?: number;
}

interface ProfileAddress {
  id?: string;
  label?: string;
  street?: string;
  city?: string;
  commune?: string;
  country?: string;
  is_default?: boolean;
  billing_street?: string;
  billing_city?: string;
  billing_commune?: string;
  billing_country?: string;
}

interface ProfileSecurity {
  sessions?: Array<{
    id: string;
    device?: string;
    ip?: string;
    last_active?: string;
    is_current?: boolean;
  }>;
  two_factor?: boolean;
  biometric?: boolean;
}

interface LocationOption {
  value: string;
  label: string;
}

interface TrackingOrder {
  id: string;
  reference?: string;
  status?: string;
  status_label?: string;
  next_action?: string;
  progress?: number;
  product_name?: string;
  boutique_name?: string;
  estimated_delivery?: string;
  timeline?: Array<{ label: string; done: boolean; date?: string }>;
}

interface ProfileResponse {
  success?: boolean;
  user?: ProfileUser;
  stats?: ProfileStats;
  addresses?: ProfileAddress[];
  security?: ProfileSecurity;
  reminders?: Array<{ id: string; message: string; type?: string }>;
  tracking_orders?: TrackingOrder[];
  collections?: Partial<Record<CollectionKey, ProfileCollectionItem[]>>;
  countries?: LocationOption[];
  cities?: LocationOption[];
  communes?: LocationOption[];
}

interface Draft {
  name: string;
  email: string;
  phone: string;
  birthday: string;
  gender: string;
  city: string;
  country: string;
  street: string;
  commune: string;
  billing_street: string;
  billing_city: string;
  billing_commune: string;
  billing_country: string;
  old_password: string;
  new_password: string;
  confirm_password: string;
}

interface DetailPanel {
  key: CollectionKey;
  title: string;
  value: string;
  hint: string;
}

// ─── Constants & helpers ──────────────────────────────────────────────────────

const TABS: Array<{ key: TabKey; label: string; icon: IconName }> = [
  { key: "overview", label: "Vue", icon: "grid-outline" },
  { key: "infos", label: "Infos", icon: "person-outline" },
  { key: "address", label: "Adresse", icon: "location-outline" },
  { key: "security", label: "Securite", icon: "shield-checkmark-outline" },
  { key: "prefs", label: "Prefs", icon: "options-outline" },
];

function clean(value: unknown) { return String(value ?? "").trim(); }

function money(value: number | undefined) {
  return `${Number(value || 0).toLocaleString("fr-FR", { maximumFractionDigits: 0 })} FC`;
}

function kycLabel(value: unknown): string {
  const v = String(value ?? "").toLowerCase();
  if (v === "verified") return "Vérifié";
  if (v === "pending") return "En attente";
  if (v === "rejected") return "Rejeté";
  return "Non vérifié";
}

function kycOk(value: unknown): boolean {
  return String(value ?? "").toLowerCase() === "verified";
}

function initialDraft(user?: ProfileUser): Draft {
  return {
    name: clean(user?.name),
    email: clean(user?.email),
    phone: clean(user?.phone),
    birthday: clean(user?.birthday),
    gender: clean(user?.gender),
    city: clean(user?.city),
    country: clean(user?.country),
    street: "",
    commune: "",
    billing_street: "",
    billing_city: "",
    billing_commune: "",
    billing_country: "",
    old_password: "",
    new_password: "",
    confirm_password: "",
  };
}

function formatMonthYear(dateStr?: string): string {
  if (!dateStr) return "janv. 2024";
  const d = new Date(dateStr);
  if (isNaN(d.getTime())) return "janv. 2024";
  return d.toLocaleDateString("fr-FR", { month: "short", year: "numeric" });
}

// ─── Sub-components ───────────────────────────────────────────────────────────

function OrderTrackingCard({ order, styles }: { order: TrackingOrder; styles: any }) {
  const STEPS: Array<{ label: string; icon: IconName }> = [
    { label: "Créée", icon: "checkmark-circle-outline" },
    { label: "Paiement", icon: "card-outline" },
    { label: "Préparation", icon: "cube-outline" },
    { label: "Expédiée", icon: "bicycle-outline" },
    { label: "Livrée", icon: "bag-check-outline" },
  ];
  const completedCount = (order.timeline ?? []).filter((s) => s.done).length;
  const activeIdx = Math.max(0, Math.min(4, completedCount === 0 ? 0 : completedCount - 1));

  return (
    <View style={styles.trackingCard}>
      {/* Top row: product thumb + order info */}
      <View style={styles.trackingTopRow}>
        <View style={styles.trackingProductThumb}>
          <Ionicons name="cube-outline" size={22} color="#A855F7" />
        </View>
        <View style={{ flex: 1, gap: 3 }}>
          <Text style={styles.trackingRef} numberOfLines={1}>
            {"Commande #" + (order.reference || order.id)}
          </Text>
          {(order.estimated_delivery || order.product_name) ? (
            <Text style={styles.trackingDate} numberOfLines={1}>
              {order.estimated_delivery || order.product_name}
            </Text>
          ) : null}
          <View style={styles.trackingStatusPill}>
            <View style={styles.trackingStatusDot} />
            <Text style={styles.trackingStatusPillText}>{order.status_label || order.status || "En attente"}</Text>
          </View>
        </View>
      </View>
      {/* Horizontal stepper */}
      <View style={styles.trackingStepperRow}>
        {STEPS.map((step, i) => {
          const done = i < completedCount;
          const active = i === activeIdx;
          return (
            <React.Fragment key={step.label}>
              {i > 0 ? (
                <View style={[styles.trackingStepperLine, done && styles.trackingStepperLineDone]} />
              ) : null}
              <View style={styles.trackingStepperItem}>
                <View style={[styles.trackingStepperDot, (done || active) && styles.trackingStepperDotActive]}>
                  <Ionicons name={step.icon} size={10} color={(done || active) ? "#FFFFFF" : "#555568"} />
                </View>
                <Text style={[styles.trackingStepperLabel, active && styles.trackingStepperLabelActive]}>
                  {step.label}
                </Text>
              </View>
            </React.Fragment>
          );
        })}
      </View>
    </View>
  );
}

function StatusChip({ ok, label, styles }: { ok: boolean; label: string; styles: any }) {
  return (
    <View style={[styles.statusChip, { backgroundColor: ok ? "rgba(34,197,94,0.14)" : "rgba(234,179,8,0.14)" }]}>
      <Ionicons name={ok ? "checkmark-circle" : "alert-circle"} size={11} color={ok ? "#22C55E" : "#EAB308"} />
      <Text style={[styles.statusChipText, { color: ok ? "#22C55E" : "#EAB308" }]}>{label}</Text>
    </View>
  );
}

function PhotoButton({ icon, label, loading, danger, onPress, styles }: {
  icon: IconName; label: string; loading?: boolean; danger?: boolean; onPress: () => void; styles: any;
}) {
  return (
    <Pressable onPress={onPress} style={[styles.photoBtn, danger && styles.photoBtnDanger]} disabled={loading}>
      {loading
        ? <ActivityIndicator size="small" color={danger ? "#EF4444" : "#A855F7"} />
        : <Ionicons name={icon} size={16} color={danger ? "#EF4444" : "#A855F7"} />}
      <Text style={[styles.photoBtnText, danger && styles.photoBtnTextDanger]}>{label}</Text>
    </Pressable>
  );
}

function IdentityRow({ icon, label, ok, styles }: { icon: IconName; label: string; ok: boolean; styles: any }) {
  return (
    <View style={styles.identityRow}>
      <Ionicons name={icon} size={14} color={ok ? "#22C55E" : "#747485"} />
      <Text style={styles.identityLabel}>{label}</Text>
      <Ionicons name={ok ? "checkmark-circle" : "ellipse-outline"} size={14} color={ok ? "#22C55E" : "#747485"} />
    </View>
  );
}

function Field({ label, value, onChangeText, keyboardType, secureTextEntry, styles }: {
  label: string; value: string; onChangeText: (v: string) => void;
  keyboardType?: any; secureTextEntry?: boolean; styles: any;
}) {
  return (
    <View style={styles.fieldWrap}>
      <Text style={styles.fieldLabel}>{label}</Text>
      <TextInput
        value={value}
        onChangeText={onChangeText}
        keyboardType={keyboardType || "default"}
        secureTextEntry={secureTextEntry}
        style={styles.fieldInput}
        placeholderTextColor={styles._muted}
      />
    </View>
  );
}

function SuggestionChipsField({ label, value, onChangeText, onSelect, options, styles }: {
  label: string; value: string; onChangeText: (v: string) => void;
  onSelect: (v: string) => void; options: LocationOption[]; styles: any;
}) {
  const filtered = options
    .filter((o) => o.label.toLowerCase().includes(value.toLowerCase()) && o.label !== value)
    .slice(0, 5);
  return (
    <View style={styles.fieldWrap}>
      <Text style={styles.fieldLabel}>{label}</Text>
      <TextInput value={value} onChangeText={onChangeText} style={styles.fieldInput} placeholderTextColor={styles._muted} />
      {filtered.length > 0 ? (
        <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginTop: 4 }}>
          {filtered.map((o) => (
            <Pressable key={o.value} onPress={() => onSelect(o.value)} style={styles.suggChip}>
              <Text style={styles.suggChipText}>{o.label}</Text>
            </Pressable>
          ))}
        </ScrollView>
      ) : null}
    </View>
  );
}

function InfoPill({ icon, label, ok, styles }: { icon: IconName; label: string; ok: boolean; styles: any }) {
  return (
    <View style={[styles.infoPill, { backgroundColor: ok ? "rgba(34,197,94,0.10)" : "rgba(234,179,8,0.10)" }]}>
      <Ionicons name={icon} size={12} color={ok ? "#22C55E" : "#EAB308"} />
      <Text style={[styles.infoPillText, { color: ok ? "#22C55E" : "#EAB308" }]}>{label}</Text>
    </View>
  );
}

function PrimaryButton({ label, loading, onPress, styles }: { label: string; loading?: boolean; onPress: () => void; styles: any }) {
  return (
    <Pressable onPress={onPress} disabled={loading} style={({ pressed }) => [styles.primaryBtn, pressed && { opacity: 0.82 }]}>
      {loading
        ? <ActivityIndicator size="small" color="#FFFFFF" />
        : <Text style={styles.primaryBtnText}>{label}</Text>}
    </Pressable>
  );
}

function ToggleRow({ icon, label, value, onValueChange, styles }: {
  icon: IconName; label: string; value: boolean; onValueChange: (v: boolean) => void; styles: any;
}) {
  return (
    <View style={styles.toggleRow}>
      <Ionicons name={icon} size={16} color={styles._muted} />
      <Text style={styles.toggleLabel}>{label}</Text>
      <Switch
        value={value}
        onValueChange={onValueChange}
        trackColor={{ false: "rgba(255,255,255,0.12)", true: "#7C3AED" }}
        thumbColor="#FFFFFF"
      />
    </View>
  );
}

function LegalLinkRow({ icon, label, onPress, danger, styles }: {
  icon: IconName; label: string; onPress?: () => void; danger?: boolean; styles: any;
}) {
  return (
    <Pressable onPress={onPress} style={styles.legalRow}>
      <Ionicons name={icon} size={14} color={danger ? "#EF4444" : styles._muted} />
      <Text style={[styles.legalLabel, danger && { color: "#EF4444" }]}>{label}</Text>
      <Ionicons name="chevron-forward" size={14} color={danger ? "#EF4444" : styles._muted} />
    </Pressable>
  );
}

// ─── Main component ───────────────────────────────────────────────────────────

export default function PremiumClientProfile({
  displayName,
  avatarUri,
  onOpenProduct,
  onOpenBoutique,
  onOpenNotifications,
  onOpenPrivacy,
  onOpenTerms,
  onOpenDeleteAccount,
  onLogout,
}: Props) {
  const { sessionId } = useAuth();
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);

  const [activeTab, setActiveTab] = useState<TabKey>("overview");
  const [data, setData] = useState<ProfileResponse>({});
  const [draft, setDraft] = useState<Draft>(initialDraft());
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [message, setMessage] = useState<{ type: "ok" | "err"; text: string } | null>(null);
  const [pushEnabled, setPushEnabled] = useState(true);
  const [lowDataMode, setLowDataMode] = useState(false);
  const [biometricPref, setBiometricPref] = useState(false);
  const [preferredCurrency, setPreferredCurrency] = useState("CDF");
  const [preferredLanguage, setPreferredLanguage] = useState<LanguageCode>("fr");
  const [privacyMode, setPrivacyMode] = useState(false);
  const [photoBusy, setPhotoBusy] = useState(false);
  const [flashNotice, setFlashNotice] = useState<string | null>(null);
  const [detailPanel, setDetailPanel] = useState<DetailPanel | null>(null);
  const [phoneVerifyOpen, setPhoneVerifyOpen] = useState(false);
  const [phoneVerifyStep, setPhoneVerifyStep] = useState<"phone" | "code">("phone");
  const [phoneVerifyPhone, setPhoneVerifyPhone] = useState("");
  const [phoneVerifyCode, setPhoneVerifyCode] = useState("");
  const [phoneVerifyBusy, setPhoneVerifyBusy] = useState(false);
  const trackingSignatureRef = useRef<string>("");

  // ─── Derived values ──────────────────────────────────────────────────────

  const currentUser: ProfileUser = data.user ?? {};
  const stats: ProfileStats = data.stats ?? {};
  const security: ProfileSecurity = data.security ?? {};
  const addresses: ProfileAddress[] = data.addresses ?? [];
  const reminders = data.reminders ?? [];

  const name = clean(currentUser.name) || displayName || "Client";
  const photo = clean(currentUser.avatar);
  const photoUri = photo ? resolvePhotoUri(photo) : (avatarUri || CLIENT_FALLBACK_AVATAR);

  const trust = kycOk(currentUser.kyc_status);
  const identity = kycLabel(currentUser.kyc_status);

  const vipTarget = Number(stats.vip_target || 1500);
  const vipPoints = Number(stats.vip_points || 0);
  const vipProgress = Math.min(100, Math.round((vipPoints / vipTarget) * 100));

  const activeTrackingOrders = (data.tracking_orders ?? []).filter((o) => o.status !== "delivered");
  const primaryTrackingOrder = activeTrackingOrders[0] ?? null;

  const countryOptions: LocationOption[] = data.countries ?? [];
  const cityOptions: LocationOption[] = data.cities ?? [];
  const communeOptions: LocationOption[] = data.communes ?? [];
  const billingCityOptions: LocationOption[] = data.cities ?? [];
  const billingCommuneOptions: LocationOption[] = data.communes ?? [];

  const nextLevel =
    stats.loyalty_level === "Or" ? "Platine"
      : stats.loyalty_level === "Argent" ? "Or"
        : "Argent";

  // ─── Handlers ────────────────────────────────────────────────────────────

  async function loadProfile() {
    setLoading(true);
    try {
      const res = await apiGetJson<ProfileResponse>(endpoints.profile.getProfile.path, { sessionId, timeoutMs: 10000 });
      if (res.ok && res.data) {
        setData(res.data);
        setDraft(initialDraft(res.data.user));
        setBiometricPref(res.data.security?.biometric ?? false);
      }
    } catch (_) {
      // stale data stays displayed
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    initSystemNotifications?.();
    loadProfile();
  }, []);

  useEffect(() => {
    const interval = setInterval(loadProfile, 20_000);
    return () => clearInterval(interval);
  }, []);

  useEffect(() => {
    const sig = activeTrackingOrders.map((o) => `${o.id}:${o.status}`).join("|");
    if (sig && sig !== trackingSignatureRef.current) {
      trackingSignatureRef.current = sig;
      activeTrackingOrders.forEach((o) => {
        if (o.next_action) pushSystemNotification?.({ title: "Commande", body: o.next_action });
      });
    }
  }, [activeTrackingOrders]);

  useEffect(() => {
    if (!flashNotice) return;
    const timer = setTimeout(() => setFlashNotice(null), 3000);
    return () => clearTimeout(timer);
  }, [flashNotice]);

  function updateDraft(key: keyof Draft, value: string) {
    setDraft((prev) => ({ ...prev, [key]: value }));
  }

  function selectDeliveryCountry(value: string) {
    const opt = countryOptions.find((o) => o.value === value);
    updateDraft("country", opt?.label ?? value);
  }

  function selectDeliveryCity(value: string) {
    const opt = cityOptions.find((o) => o.value === value);
    updateDraft("city", opt?.label ?? value);
  }

  function selectBillingCountry(value: string) {
    const opt = countryOptions.find((o) => o.value === value);
    updateDraft("billing_country", opt?.label ?? value);
  }

  function selectBillingCity(value: string) {
    const opt = billingCityOptions.find((o) => o.value === value);
    updateDraft("billing_city", opt?.label ?? value);
  }

  function openCollectionItem(item: ProfileCollectionItem) {
    if (item.product && onOpenProduct) {
      onOpenProduct(item.product);
    } else if (item.boutique_id && onOpenBoutique) {
      onOpenBoutique(item.boutique_id);
    }
  }

  async function removeFavoriteFromPanel(item: ProfileCollectionItem) {
    try {
      const res = await apiPostJson<{ success?: boolean }>(
        endpoints.products.wishlistToggle.path,
        { product_id: item.id },
        { sessionId }
      );
      if (res.ok) {
        setData((prev) => ({
          ...prev,
          collections: {
            ...prev.collections,
            favorites: (prev.collections?.favorites ?? []).filter((f) => f.id !== item.id),
          },
        }));
      }
    } catch (_) {
      setFlashNotice("Impossible de retirer le favori.");
    }
  }

  function baseProfilePayload() {
    return {
      name: draft.name,
      email: draft.email,
      phone: draft.phone,
      birthday: draft.birthday,
      gender: draft.gender,
      city: draft.city,
      country: draft.country,
      street: draft.street,
      commune: draft.commune,
      billing_street: draft.billing_street,
      billing_city: draft.billing_city,
      billing_commune: draft.billing_commune,
      billing_country: draft.billing_country,
      preferred_currency: preferredCurrency,
      preferred_language: preferredLanguage,
      privacy_mode: privacyMode,
      push_enabled: pushEnabled,
      low_data_mode: lowDataMode,
    };
  }

  async function saveProfile(changePassword: boolean) {
    setSaving(true);
    setMessage(null);
    try {
      const payload: Record<string, unknown> = { ...baseProfilePayload(), action: "update" };
      if (changePassword) {
        if (!draft.old_password || !draft.new_password) {
          setMessage({ type: "err", text: "Remplissez les champs mot de passe." });
          setSaving(false);
          return;
        }
        if (draft.new_password !== draft.confirm_password) {
          setMessage({ type: "err", text: "Les mots de passe ne correspondent pas." });
          setSaving(false);
          return;
        }
        payload.old_password = draft.old_password;
        payload.new_password = draft.new_password;
      }
      const res = await apiPostJson<{ success?: boolean; error?: string }>(
        endpoints.profile.updateProfile.path,
        payload,
        { sessionId, timeoutMs: 10000 }
      );
      if (res.ok && res.data?.success) {
        setMessage({ type: "ok", text: "Profil mis à jour !" });
        loadProfile();
      } else {
        setMessage({ type: "err", text: (res.ok ? res.data?.error : res.error) ?? "Erreur lors de la mise à jour." });
      }
    } catch (_) {
      setMessage({ type: "err", text: "Erreur réseau." });
    } finally {
      setSaving(false);
    }
  }

  async function uploadProfilePhoto(source: "library" | "camera") {
    setPhotoBusy(true);
    try {
      let result: ImagePicker.ImagePickerResult;
      if (source === "camera") {
        const perm = await ImagePicker.requestCameraPermissionsAsync();
        if (!perm.granted) { setFlashNotice("Accès caméra refusé."); return; }
        result = await ImagePicker.launchCameraAsync({ mediaTypes: ["images"], quality: 0.7, allowsEditing: true, aspect: [1, 1] });
      } else {
        result = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ["images"], quality: 0.7, allowsEditing: true, aspect: [1, 1] });
      }
      if (result.canceled || !result.assets?.[0]?.uri) return;
      const uri = result.assets[0].uri;
      const form = new FormData();
      form.append("avatar", { uri, type: "image/jpeg", name: "avatar.jpg" } as any);
      form.append("action", "upload_avatar");
      await apiPostMultipart<{ success?: boolean }>(endpoints.profile.updateProfile.path, form, { sessionId });
      await loadProfile();
      setFlashNotice("Photo mise à jour !");
    } catch (_) {
      setFlashNotice("Erreur lors du téléversement.");
    } finally {
      setPhotoBusy(false);
    }
  }

  async function removeProfilePhoto() {
    setPhotoBusy(true);
    try {
      const res = await apiPostJson<{ success?: boolean }>(
        endpoints.profile.updateProfile.path,
        { action: "remove_avatar" },
        { sessionId }
      );
      if (res.ok) {
        await loadProfile();
        setFlashNotice("Photo supprimée.");
      }
    } catch (_) {
      setFlashNotice("Erreur lors de la suppression.");
    } finally {
      setPhotoBusy(false);
    }
  }

  async function revokeDevice(targetSessionId: string) {
    try {
      const res = await apiPostJson<{ success?: boolean }>(
        endpoints.profile.updateProfile.path,
        { action: "revoke_session", session_id: targetSessionId },
        { sessionId }
      );
      if (res.ok) {
        await loadProfile();
        setFlashNotice("Appareil déconnecté.");
      }
    } catch (_) {
      setFlashNotice("Erreur lors de la révocation.");
    }
  }

  function openPhoneVerification() {
    setPhoneVerifyPhone(clean(currentUser.phone));
    setPhoneVerifyStep("phone");
    setPhoneVerifyOpen(true);
  }

  async function sendPhoneVerificationCode() {
    setPhoneVerifyBusy(true);
    try {
      const res = await apiPostJson<{ success?: boolean }>(
        endpoints.profile.updateProfile.path,
        { action: "send_phone_code", phone: phoneVerifyPhone },
        { sessionId }
      );
      if (res.ok) setPhoneVerifyStep("code");
      else setFlashNotice("Erreur lors de l'envoi du code.");
    } catch (_) {
      setFlashNotice("Erreur lors de l'envoi du code.");
    } finally {
      setPhoneVerifyBusy(false);
    }
  }

  async function confirmPhoneVerificationCode() {
    setPhoneVerifyBusy(true);
    try {
      const res = await apiPostJson<{ success?: boolean }>(
        endpoints.profile.updateProfile.path,
        { action: "verify_phone_code", phone: phoneVerifyPhone, code: phoneVerifyCode },
        { sessionId }
      );
      if (res.ok && res.data?.success) {
        setPhoneVerifyOpen(false);
        setFlashNotice("Téléphone vérifié !");
        loadProfile();
      } else {
        setFlashNotice("Code incorrect.");
      }
    } catch (_) {
      setFlashNotice("Erreur de vérification.");
    } finally {
      setPhoneVerifyBusy(false);
    }
  }

  async function handleBiometricToggle(val: boolean) {
    setBiometricPref(val);
    try {
      const res = await apiPostJson<{ success?: boolean }>(
        endpoints.profile.updateProfile.path,
        { action: "update_biometric", enabled: val },
        { sessionId }
      );
      if (!res.ok) setBiometricPref(!val);
    } catch (_) {
      setBiometricPref(!val);
      setFlashNotice("Erreur lors de la mise à jour.");
    }
  }

  // ─── Stat cards ──────────────────────────────────────────────────────────

  const statCards: Array<{ key: CollectionKey; icon: IconName; color: string; value: string; label: string; hint: string }> = [
    { key: "orders", icon: "bag-handle-outline", color: "#7C3AED", value: String(stats.orders || 0), label: "Commandes", hint: "Toutes vos commandes" },
    { key: "in_progress", icon: "time-outline", color: "#3B82F6", value: String(stats.in_progress_orders || 0), label: "En cours", hint: "Commandes en cours de traitement" },
    { key: "in_progress", icon: "cube-outline", color: "#22C55E", value: String(stats.pending_delivery || 0), label: "À livrer", hint: "Commandes en attente de livraison" },
    { key: "favorites", icon: "heart-outline", color: "#EC4899", value: String(stats.favorites || 0), label: "Favoris", hint: "Vos produits favoris" },
    { key: "coupons", icon: "ticket-outline", color: "#F97316", value: String(stats.coupons_available || 0), label: "Coupons", hint: "Coupons disponibles" },
  ];

  const collectionItems: ProfileCollectionItem[] = detailPanel
    ? (data.collections?.[detailPanel.key] ?? [])
    : [];

  // ─── Loading state ────────────────────────────────────────────────────────

  if (loading && !data.user) {
    return (
      <View style={[styles.container, { alignItems: "center", justifyContent: "center" }]}>
        <ActivityIndicator size="large" color="#A855F7" />
      </View>
    );
  }

  // ─── Render ───────────────────────────────────────────────────────────────

  return (
    <View style={styles.container}>
      {/* Decorative background curves */}
      <View style={StyleSheet.absoluteFillObject} pointerEvents="none">
        <View style={styles.bgDecor1} />
        <View style={styles.bgDecor2} />
        <View style={styles.bgDecor3} />
      </View>

      {flashNotice ? (
        <View style={styles.flashBanner}>
          <Text style={styles.flashText}>{flashNotice}</Text>
        </View>
      ) : null}

      {/* Collection detail modal */}
      <Modal visible={!!detailPanel} animationType="slide" transparent onRequestClose={() => setDetailPanel(null)}>
        <View style={styles.modalOverlay}>
          <View style={styles.modalSheet}>
            <View style={styles.modalHandle} />
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>{detailPanel?.title}</Text>
              <Pressable onPress={() => setDetailPanel(null)} style={styles.modalClose}>
                <Ionicons name="close" size={18} color={styles._text} />
              </Pressable>
            </View>
            <Text style={styles.modalHint}>{detailPanel?.hint}</Text>
            {collectionItems.length === 0 ? (
              <Text style={styles.emptyText}>Aucun élément pour le moment.</Text>
            ) : (
              <ScrollView contentContainerStyle={{ gap: 8, paddingBottom: 24 }}>
                {collectionItems.map((item) => (
                  <Pressable key={item.id} onPress={() => openCollectionItem(item)} style={styles.collectionRow}>
                    {item.photo ? (
                      <Image source={{ uri: resolvePhotoUri(item.photo) }} style={styles.collectionThumb} />
                    ) : (
                      <View style={[styles.collectionThumb, { backgroundColor: "rgba(168,85,247,0.14)", alignItems: "center", justifyContent: "center" }]}>
                        <Ionicons name="image-outline" size={18} color="#A855F7" />
                      </View>
                    )}
                    <View style={{ flex: 1, gap: 2 }}>
                      <Text style={styles.collectionName} numberOfLines={2}>{item.name || "Article"}</Text>
                      {item.price ? <Text style={styles.collectionPrice}>{money(item.price)}</Text> : null}
                    </View>
                    <Ionicons name="chevron-forward" size={14} color={styles._muted} />
                  </Pressable>
                ))}
              </ScrollView>
            )}
          </View>
        </View>
      </Modal>

      {/* Phone verification modal */}
      <Modal visible={phoneVerifyOpen} animationType="slide" transparent onRequestClose={() => setPhoneVerifyOpen(false)}>
        <View style={styles.modalOverlay}>
          <View style={styles.modalSheet}>
            <View style={styles.modalHandle} />
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>Vérifier le téléphone</Text>
              <Pressable onPress={() => setPhoneVerifyOpen(false)} style={styles.modalClose}>
                <Ionicons name="close" size={18} color={styles._text} />
              </Pressable>
            </View>
            {phoneVerifyStep === "phone" ? (
              <View style={{ gap: 12 }}>
                <Field label="Numéro de téléphone" value={phoneVerifyPhone} onChangeText={setPhoneVerifyPhone} keyboardType="phone-pad" styles={styles} />
                <PrimaryButton label="Envoyer le code" loading={phoneVerifyBusy} onPress={sendPhoneVerificationCode} styles={styles} />
              </View>
            ) : (
              <View style={{ gap: 12 }}>
                <Field label="Code de vérification" value={phoneVerifyCode} onChangeText={setPhoneVerifyCode} keyboardType="number-pad" styles={styles} />
                <PrimaryButton label="Confirmer" loading={phoneVerifyBusy} onPress={confirmPhoneVerificationCode} styles={styles} />
              </View>
            )}
          </View>
        </View>
      </Modal>

      <ScrollView
        style={styles.scroll}
        contentContainerStyle={styles.content}
        showsVerticalScrollIndicator={false}
        refreshControl={<RefreshControl refreshing={loading} onRefresh={loadProfile} tintColor="#A855F7" />}
      >
        {/* Top bar */}
        <View style={styles.topBar}>
          <View style={{ flex: 1 }} />
          <View style={styles.topActions}>
            <Pressable onPress={onOpenNotifications} style={styles.iconBtn}>
              <Ionicons name="notifications-outline" size={16} color={styles._text} />
              {reminders.length > 0 ? (
                <View style={styles.notifBadge}>
                  <Text style={styles.notifBadgeText}>{reminders.length}</Text>
                </View>
              ) : null}
            </Pressable>
            <Pressable onPress={() => { setActiveTab("prefs"); setDetailPanel(null); }} style={styles.iconBtn}>
              <Ionicons name="settings-outline" size={16} color={styles._text} />
            </Pressable>
          </View>
        </View>

        {/* Header card */}
        <View style={styles.headerCard}>
          <View style={styles.avatarWrap}>
            <View style={styles.avatar}>
              <Image source={{ uri: photoUri }} style={StyleSheet.absoluteFillObject} />
            </View>
            <Pressable onPress={() => uploadProfilePhoto("library")} style={styles.avatarCameraBtn} disabled={photoBusy}>
              <Ionicons name="camera-outline" size={11} color="#FFFFFF" />
            </Pressable>
          </View>
          <View style={styles.row}>
            <Text style={styles.name} numberOfLines={1}>{name}</Text>
            {currentUser.email_verified ? <Ionicons name="checkmark-circle" size={16} color="#3B82F6" /> : null}
          </View>
          <View style={styles.clientSincePill}>
            <Text style={styles.clientSinceText}>{"Client depuis " + formatMonthYear(currentUser.created_at)}</Text>
          </View>
          <View style={styles.headerInfoRow}>
            {clean(currentUser.email) ? (
              <View style={styles.headerInfoItem}>
                <Ionicons name="mail-outline" size={12} color={styles._muted} />
                <Text style={styles.meta} numberOfLines={1}>{clean(currentUser.email)}</Text>
              </View>
            ) : null}
            {clean(currentUser.phone) ? (
              <View style={styles.headerInfoItem}>
                <Ionicons name="call-outline" size={12} color={styles._muted} />
                <Text style={styles.meta} numberOfLines={1}>{clean(currentUser.phone)}</Text>
              </View>
            ) : null}
            {(clean(currentUser.city) || clean(currentUser.country)) ? (
              <View style={styles.headerInfoItem}>
                <Ionicons name="location-outline" size={12} color={styles._muted} />
                <Text style={styles.meta} numberOfLines={1}>
                  {[clean(currentUser.city), clean(currentUser.country)].filter(Boolean).join(", ")}
                </Text>
              </View>
            ) : null}
          </View>
        </View>

        {/* Tab bar */}
        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          style={styles.tabBar}
          contentContainerStyle={styles.tabBarContent}
        >
          {TABS.map((tab) => {
            const active = activeTab === tab.key;
            return (
              <Pressable
                key={tab.key}
                onPress={() => { setActiveTab(tab.key); setDetailPanel(null); }}
                style={[styles.tab, active && styles.tabActive]}
              >
                <Ionicons name={tab.icon} size={13} color={active ? "#A855F7" : styles._muted} />
                <Text style={[styles.tabLabel, active && styles.tabLabelActive]}>{tab.label}</Text>
              </Pressable>
            );
          })}
        </ScrollView>

        {/* ════════ OVERVIEW TAB ════════ */}
        {activeTab === "overview" && (
          <View style={styles.tabContent}>

            {/* Niveau / VIP card — PREMIER */}
            <View style={styles.vipCard}>
              <View style={styles.vipRow}>
                <View style={styles.vipIconCircle}>
                  <Ionicons name="trophy-outline" size={22} color="#A855F7" />
                </View>
                <View style={styles.vipTextBlock}>
                  <Text style={styles.vipTitle}>{"Niveau " + (stats.loyalty_level || "Bronze")}</Text>
                  <Text style={styles.vipSubtitle}>
                    {"Plus que " + Math.max(0, vipTarget - vipPoints).toLocaleString("fr-FR") + " points pour passer au niveau " + nextLevel}
                  </Text>
                </View>
                <Pressable accessibilityRole="button" style={styles.vipBenefitsBtn}>
                  <Text style={styles.vipBenefitsBtnText}>Voir mes avantages</Text>
                </Pressable>
              </View>
              <View style={styles.vipProgressRow}>
                <View style={styles.vipProgressTrack}>
                  <View style={[styles.vipProgressFill, { width: `${vipProgress}%` }]} />
                </View>
                <Text style={styles.vipProgressLabel}>
                  {vipPoints.toLocaleString("fr-FR") + " / " + vipTarget.toLocaleString("fr-FR") + " points"}
                </Text>
              </View>
            </View>

            {/* Aperçu rapide */}
            <View style={styles.sectionHeader}>
              <Text style={styles.sectionTitleLg}>{"Aperçu rapide"}</Text>
            </View>
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.statsScrollContent}>
              {statCards.map((s, idx) => (
                <Pressable
                  key={s.label + String(idx)}
                  accessibilityRole="button"
                  onPress={() => setDetailPanel({ key: s.key, title: s.label, value: s.value, hint: s.hint })}
                  style={({ pressed }) => [styles.statBox, pressed && { opacity: 0.82 }]}
                >
                  <Ionicons name={s.icon} size={20} color={s.color} />
                  <Text style={styles.statValue}>{s.value}</Text>
                  <Text style={styles.statLabel} numberOfLines={1}>{s.label}</Text>
                  <Text style={styles.statSeeAll}>Voir tout</Text>
                </Pressable>
              ))}
            </ScrollView>

            {/* Suivi de commande en temps réel */}
            {primaryTrackingOrder ? (
              <View style={{ gap: 10 }}>
                <View style={styles.sectionHeader}>
                  <Text style={styles.sectionTitleLg}>{"Suivi de commande en temps réel"}</Text>
                  <Text style={styles.seeAll}>{"Voir toutes mes commandes"}</Text>
                </View>
                <OrderTrackingCard order={primaryTrackingOrder} styles={styles} />
              </View>
            ) : null}

            {/* Accès rapide 2×2 */}
            <View style={{ gap: 10 }}>
              <Text style={styles.sectionTitleLg}>{"Accès rapide"}</Text>
              <View style={styles.quickAccessGrid}>
                {(
                  [
                    { icon: "location-outline" as IconName, label: "Adresses", color: "#7C3AED", onPress: () => { setActiveTab("address"); setDetailPanel(null); } },
                    { icon: "card-outline" as IconName, label: "Moyens de paiement", color: "#3B82F6", onPress: undefined },
                    { icon: "star-outline" as IconName, label: "Mes avis", color: "#F97316", onPress: undefined },
                    { icon: "headset-outline" as IconName, label: "Support", color: "#22C55E", onPress: undefined },
                  ] as Array<{ icon: IconName; label: string; color: string; onPress: (() => void) | undefined }>
                ).map((item) => (
                  <Pressable
                    key={item.label}
                    accessibilityRole="button"
                    onPress={item.onPress}
                    style={({ pressed }) => [styles.quickAccessItem, pressed && { opacity: 0.8 }]}
                  >
                    <View style={[styles.quickAccessIcon, { backgroundColor: item.color + "22" }]}>
                      <Ionicons name={item.icon} size={18} color={item.color} />
                    </View>
                    <Text style={styles.quickAccessLabel} numberOfLines={2}>{item.label}</Text>
                    <Ionicons name="chevron-forward" size={13} color={styles._muted} />
                  </Pressable>
                ))}
              </View>
            </View>

            {/* Fidélité + Parrainage */}
            <View style={styles.loyaltyRefRow}>
              <View style={styles.loyaltyCard}>
                <Text style={styles.loyaltyTitle}>{"Fidélité Nouru"}</Text>
                <Text style={styles.loyaltySubtitle}>{"Cumulez des points à chaque achat"}</Text>
                <View style={styles.loyaltyCardBody}>
                  <View style={{ flex: 1, gap: 2 }}>
                    <Text style={styles.loyaltyPoints}>{vipPoints.toLocaleString("fr-FR")}</Text>
                    <Text style={styles.loyaltyPointsSub}>points</Text>
                    <Text style={styles.loyaltySubtitle}>{"Utilisables dès " + vipTarget.toLocaleString("fr-FR") + " points"}</Text>
                  </View>
                  <Ionicons name="gift-outline" size={36} color="#A855F7" />
                </View>
                <View style={styles.loyaltyProgressTrack}>
                  <View style={[styles.loyaltyProgressFill, { width: `${vipProgress}%` }]} />
                </View>
                <Pressable accessibilityRole="button" style={styles.loyaltyBtn}>
                  <Text style={styles.loyaltyBtnText}>{"Voir mes récompenses"}</Text>
                </Pressable>
              </View>
              <View style={styles.loyaltyCard}>
                <Text style={styles.loyaltyTitle}>Parrainage</Text>
                <Text style={styles.loyaltySubtitle}>Invitez vos amis et gagnez des avantages</Text>
                <View style={styles.loyaltyCardBody}>
                  <View style={{ flex: 1, gap: 2 }}>
                    <Text style={styles.referralCount}>{String(stats.affiliate_balance ?? 0)}</Text>
                    <Text style={styles.referralSub}>Ami parrainé</Text>
                    <Text style={styles.loyaltySubtitle}>Gagnez 1 000 FC par ami</Text>
                  </View>
                  <Ionicons name="people-outline" size={36} color="#A855F7" />
                </View>
                <Pressable accessibilityRole="button" style={styles.loyaltyBtn}>
                  <Text style={styles.loyaltyBtnText}>Inviter un ami</Text>
                </Pressable>
              </View>
            </View>

            {/* Mon compte */}
            <View style={{ gap: 10 }}>
              <Text style={styles.sectionTitleLg}>Mon compte</Text>
              <View style={styles.accountSection}>
                <Pressable
                  accessibilityRole="button"
                  onPress={() => { setActiveTab("infos"); setDetailPanel(null); }}
                  style={styles.accountRow}
                >
                  <View style={styles.accountIconWrap}>
                    <Ionicons name="person-outline" size={14} color="#A855F7" />
                  </View>
                  <Text style={styles.accountLabel}>Informations personnelles</Text>
                  <Ionicons name="chevron-forward" size={14} color={styles._muted} />
                </Pressable>
                <Pressable
                  accessibilityRole="button"
                  onPress={() => { setActiveTab("security"); setDetailPanel(null); }}
                  style={styles.accountRow}
                >
                  <View style={styles.accountIconWrap}>
                    <Ionicons name="shield-checkmark-outline" size={14} color="#A855F7" />
                  </View>
                  <Text style={styles.accountLabel}>{"Sécurité & confidentialité"}</Text>
                  <Ionicons name="chevron-forward" size={14} color={styles._muted} />
                </Pressable>
                <Pressable
                  accessibilityRole="button"
                  onPress={() => { setActiveTab("prefs"); setDetailPanel(null); }}
                  style={[styles.accountRow, styles.accountRowLast]}
                >
                  <View style={styles.accountIconWrap}>
                    <Ionicons name="options-outline" size={14} color="#A855F7" />
                  </View>
                  <Text style={styles.accountLabel}>{"Préférences"}</Text>
                  <Ionicons name="chevron-forward" size={14} color={styles._muted} />
                </Pressable>
              </View>
            </View>

            {/* Affiliate wallet */}
            <AffiliateWalletPanel />

            {/* Bouton déconnexion */}
            {onLogout ? (
              <Pressable onPress={onLogout} style={styles.disconnectBtn}>
                <Ionicons name="log-out-outline" size={16} color="#EF4444" />
                <Text style={styles.disconnectBtnText}>Se déconnecter</Text>
              </Pressable>
            ) : null}

          </View>
        )}

        {/* ════════ INFOS TAB ════════ */}
        {activeTab === "infos" && (
          <View style={styles.tabContent}>
            <View style={styles.card}>
              <Text style={styles.cardTitle}>{"Informations personnelles"}</Text>
              <Field label="Nom complet" value={draft.name} onChangeText={(v) => updateDraft("name", v)} styles={styles} />
              <Field label="Email" value={draft.email} onChangeText={(v) => updateDraft("email", v)} keyboardType="email-address" styles={styles} />
              <Field label={"Téléphone"} value={draft.phone} onChangeText={(v) => updateDraft("phone", v)} keyboardType="phone-pad" styles={styles} />
              <DateInputField
                label="Date de naissance"
                value={draft.birthday}
                onChange={(v: string) => updateDraft("birthday", v)}
                textColor={styles._text}
                mutedColor={styles._muted}
                backgroundColor={styles._inputBg}
                borderColor={styles._cardBorder}
              />
              <View style={styles.fieldWrap}>
                <Text style={styles.fieldLabel}>Genre</Text>
                <View style={styles.genderRow}>
                  {(["homme", "femme", "autre"] as const).map((g) => (
                    <Pressable
                      key={g}
                      onPress={() => updateDraft("gender", g)}
                      style={[styles.genderChip, draft.gender === g && styles.genderChipActive]}
                    >
                      <Text style={[styles.genderChipText, draft.gender === g && styles.genderChipTextActive]}>
                        {g.charAt(0).toUpperCase() + g.slice(1)}
                      </Text>
                    </Pressable>
                  ))}
                </View>
              </View>
              {message ? (
                <View style={[styles.messageBox, { backgroundColor: message.type === "ok" ? "rgba(34,197,94,0.14)" : "rgba(239,68,68,0.14)" }]}>
                  <Text style={{ color: message.type === "ok" ? "#22C55E" : "#EF4444", fontSize: 12 }}>{message.text}</Text>
                </View>
              ) : null}
              <PrimaryButton label="Enregistrer" loading={saving} onPress={() => saveProfile(false)} styles={styles} />
            </View>

            <View style={styles.card}>
              <Text style={styles.cardTitle}>{"Identité & confiance"}</Text>
              <View style={styles.identitySection}>
                <View style={styles.kycRow}>
                  <Text style={styles.kycLabel}>{identity}</Text>
                  <StatusChip ok={trust} label={trust ? "Compte vérifié" : "Non vérifié"} styles={styles} />
                </View>
                <IdentityRow icon="mail-outline" label="Email" ok={!!currentUser.email_verified} styles={styles} />
                <IdentityRow icon="call-outline" label={"Téléphone"} ok={!!currentUser.phone_verified} styles={styles} />
                <IdentityRow icon="card-outline" label={"Pièce d'identité"} ok={trust} styles={styles} />
                {!currentUser.phone_verified ? (
                  <Pressable onPress={openPhoneVerification} style={styles.verifyPhoneBtn}>
                    <Text style={styles.verifyPhoneBtnText}>{"Vérifier le téléphone"}</Text>
                  </Pressable>
                ) : null}
              </View>
            </View>
          </View>
        )}

        {/* ════════ ADDRESS TAB ════════ */}
        {activeTab === "address" && (
          <View style={styles.tabContent}>
            {addresses.length > 0 ? (
              <View style={styles.card}>
                <Text style={styles.cardTitle}>Mes adresses</Text>
                {addresses.map((addr, i) => (
                  <View key={addr.id ?? String(i)} style={styles.addressRow}>
                    <View style={{ flex: 1, gap: 2 }}>
                      {addr.label ? <Text style={styles.addressLabel}>{addr.label}</Text> : null}
                      <Text style={styles.addressMeta} numberOfLines={2}>
                        {[addr.street, addr.commune, addr.city, addr.country].filter(Boolean).join(", ")}
                      </Text>
                    </View>
                    {addr.is_default ? (
                      <View style={styles.defaultBadge}>
                        <Text style={styles.defaultBadgeText}>Par défaut</Text>
                      </View>
                    ) : null}
                  </View>
                ))}
              </View>
            ) : null}

            <View style={styles.card}>
              <Text style={styles.cardTitle}>Adresse de livraison</Text>
              <Field label={"Rue / Avenue"} value={draft.street} onChangeText={(v) => updateDraft("street", v)} styles={styles} />
              <SuggestionChipsField
                label="Commune"
                value={draft.commune}
                onChangeText={(v) => updateDraft("commune", v)}
                onSelect={(v) => updateDraft("commune", v)}
                options={communeOptions}
                styles={styles}
              />
              <SuggestionChipsField
                label="Ville"
                value={draft.city}
                onChangeText={(v) => updateDraft("city", v)}
                onSelect={selectDeliveryCity}
                options={cityOptions}
                styles={styles}
              />
              <SuggestionChipsField
                label="Pays"
                value={draft.country}
                onChangeText={(v) => updateDraft("country", v)}
                onSelect={selectDeliveryCountry}
                options={countryOptions}
                styles={styles}
              />
            </View>

            <View style={styles.card}>
              <Text style={styles.cardTitle}>Adresse de facturation</Text>
              <Field label={"Rue / Avenue"} value={draft.billing_street} onChangeText={(v) => updateDraft("billing_street", v)} styles={styles} />
              <SuggestionChipsField
                label="Commune"
                value={draft.billing_commune}
                onChangeText={(v) => updateDraft("billing_commune", v)}
                onSelect={(v) => updateDraft("billing_commune", v)}
                options={billingCommuneOptions}
                styles={styles}
              />
              <SuggestionChipsField
                label="Ville"
                value={draft.billing_city}
                onChangeText={(v) => updateDraft("billing_city", v)}
                onSelect={selectBillingCity}
                options={billingCityOptions}
                styles={styles}
              />
              <SuggestionChipsField
                label="Pays"
                value={draft.billing_country}
                onChangeText={(v) => updateDraft("billing_country", v)}
                onSelect={selectBillingCountry}
                options={countryOptions}
                styles={styles}
              />
            </View>

            {message ? (
              <View style={[styles.messageBox, { backgroundColor: message.type === "ok" ? "rgba(34,197,94,0.14)" : "rgba(239,68,68,0.14)" }]}>
                <Text style={{ color: message.type === "ok" ? "#22C55E" : "#EF4444", fontSize: 12 }}>{message.text}</Text>
              </View>
            ) : null}
            <PrimaryButton label="Enregistrer" loading={saving} onPress={() => saveProfile(false)} styles={styles} />
          </View>
        )}

        {/* ════════ SECURITY TAB ════════ */}
        {activeTab === "security" && (
          <View style={styles.tabContent}>
            <View style={styles.card}>
              <Text style={styles.cardTitle}>Mot de passe</Text>
              <Field label="Mot de passe actuel" value={draft.old_password} onChangeText={(v) => updateDraft("old_password", v)} secureTextEntry styles={styles} />
              <Field label="Nouveau mot de passe" value={draft.new_password} onChangeText={(v) => updateDraft("new_password", v)} secureTextEntry styles={styles} />
              <Field label="Confirmer le mot de passe" value={draft.confirm_password} onChangeText={(v) => updateDraft("confirm_password", v)} secureTextEntry styles={styles} />
              {message ? (
                <View style={[styles.messageBox, { backgroundColor: message.type === "ok" ? "rgba(34,197,94,0.14)" : "rgba(239,68,68,0.14)" }]}>
                  <Text style={{ color: message.type === "ok" ? "#22C55E" : "#EF4444", fontSize: 12 }}>{message.text}</Text>
                </View>
              ) : null}
              <PrimaryButton label="Changer le mot de passe" loading={saving} onPress={() => saveProfile(true)} styles={styles} />
            </View>

            <View style={styles.card}>
              <Text style={styles.cardTitle}>{"Sécurité du compte"}</Text>
              <View style={styles.pillsRow}>
                <InfoPill icon="mail-outline" label={currentUser.email_verified ? "Email vérifié" : "Email non vérifié"} ok={!!currentUser.email_verified} styles={styles} />
                <InfoPill icon="call-outline" label={currentUser.phone_verified ? "Tel vérifié" : "Tel non vérifié"} ok={!!currentUser.phone_verified} styles={styles} />
                <InfoPill icon="finger-print-outline" label={biometricPref ? "Biométrie active" : "Biométrie inactive"} ok={biometricPref} styles={styles} />
              </View>
              <ToggleRow icon="finger-print-outline" label="Authentification biométrique" value={biometricPref} onValueChange={handleBiometricToggle} styles={styles} />
            </View>

            {(security.sessions ?? []).length > 0 ? (
              <View style={styles.card}>
                <Text style={styles.cardTitle}>Appareils connectés</Text>
                {(security.sessions ?? []).map((session) => (
                  <View key={session.id} style={styles.sessionRow}>
                    <Ionicons name="phone-portrait-outline" size={16} color={styles._muted} />
                    <View style={{ flex: 1, gap: 2 }}>
                      <Text style={styles.sessionDevice}>{session.device || "Appareil inconnu"}</Text>
                      {session.ip ? <Text style={styles.sessionMeta}>{session.ip}</Text> : null}
                      {session.last_active ? <Text style={styles.sessionMeta}>{session.last_active}</Text> : null}
                    </View>
                    {session.is_current ? (
                      <View style={styles.currentSessionBadge}>
                        <Text style={styles.currentSessionText}>Actuel</Text>
                      </View>
                    ) : (
                      <Pressable onPress={() => revokeDevice(session.id)} style={styles.revokeBtn}>
                        <Text style={styles.revokeBtnText}>{"Déconnecter"}</Text>
                      </Pressable>
                    )}
                  </View>
                ))}
              </View>
            ) : null}

            <View style={styles.card}>
              <Text style={styles.cardTitle}>Photo de profil</Text>
              <View style={styles.photoBtnsRow}>
                <PhotoButton icon="camera-outline" label="Caméra" onPress={() => uploadProfilePhoto("camera")} loading={photoBusy} styles={styles} />
                <PhotoButton icon="image-outline" label="Galerie" onPress={() => uploadProfilePhoto("library")} loading={photoBusy} styles={styles} />
                <PhotoButton icon="trash-outline" label="Supprimer" danger onPress={removeProfilePhoto} loading={photoBusy} styles={styles} />
              </View>
            </View>

            <View style={styles.card}>
              <Text style={styles.cardTitle}>Mentions légales</Text>
              <LegalLinkRow icon="shield-outline" label="Politique de confidentialité" onPress={onOpenPrivacy} styles={styles} />
              <LegalLinkRow icon="document-text-outline" label={"Conditions d'utilisation"} onPress={onOpenTerms} styles={styles} />
              <LegalLinkRow icon="trash-bin-outline" label="Supprimer mon compte" danger onPress={onOpenDeleteAccount} styles={styles} />
            </View>
          </View>
        )}

        {/* ════════ PREFS TAB ════════ */}
        {activeTab === "prefs" && (
          <View style={styles.tabContent}>
            <View style={styles.card}>
              <Text style={styles.cardTitle}>{"Préférences"}</Text>
              <ToggleRow icon="notifications-outline" label="Notifications push" value={pushEnabled} onValueChange={setPushEnabled} styles={styles} />
              <ToggleRow icon="cellular-outline" label="Mode faible débit" value={lowDataMode} onValueChange={setLowDataMode} styles={styles} />
              <ToggleRow icon="eye-off-outline" label="Mode privé" value={privacyMode} onValueChange={setPrivacyMode} styles={styles} />
            </View>

            <View style={styles.card}>
              <Text style={styles.cardTitle}>Langue & devise</Text>
              <View style={styles.fieldWrap}>
                <Text style={styles.fieldLabel}>Langue</Text>
                <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginTop: 4 }}>
                  {(Object.keys(languageMeta) as LanguageCode[]).map((code) => (
                    <Pressable
                      key={code}
                      onPress={() => setPreferredLanguage(code)}
                      style={[styles.langChip, preferredLanguage === code && styles.langChipActive]}
                    >
                      <Text style={[styles.langChipText, preferredLanguage === code && styles.langChipTextActive]}>
                        {(languageMeta as any)[code]?.label ?? code}
                      </Text>
                    </Pressable>
                  ))}
                </ScrollView>
              </View>
              <View style={styles.fieldWrap}>
                <Text style={styles.fieldLabel}>Devise</Text>
                <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginTop: 4 }}>
                  {["CDF", "USD", "EUR"].map((cur) => (
                    <Pressable
                      key={cur}
                      onPress={() => setPreferredCurrency(cur)}
                      style={[styles.langChip, preferredCurrency === cur && styles.langChipActive]}
                    >
                      <Text style={[styles.langChipText, preferredCurrency === cur && styles.langChipTextActive]}>{cur}</Text>
                    </Pressable>
                  ))}
                </ScrollView>
              </View>
              {message ? (
                <View style={[styles.messageBox, { backgroundColor: message.type === "ok" ? "rgba(34,197,94,0.14)" : "rgba(239,68,68,0.14)" }]}>
                  <Text style={{ color: message.type === "ok" ? "#22C55E" : "#EF4444", fontSize: 12 }}>{message.text}</Text>
                </View>
              ) : null}
              <PrimaryButton label="Enregistrer" loading={saving} onPress={() => saveProfile(false)} styles={styles} />
            </View>
          </View>
        )}
      </ScrollView>
    </View>
  );
}

// ─── Styles ───────────────────────────────────────────────────────────────────

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0B0814" : "#F4F4F8";
  const cardBg = isDark ? "#15101F" : "#FFFFFF";
  const cardBorder = isDark ? "rgba(255,255,255,0.08)" : "#E7E7EF";
  const text = isDark ? "#FFFFFF" : "#171827";
  const muted = isDark ? "rgba(255,255,255,0.56)" : "#747485";
  const inputBg = isDark ? "rgba(255,255,255,0.045)" : "#F7F7FB";

  return (StyleSheet.create as any)({
    _text: text,
    _muted: muted,
    _cardBg: cardBg,
    _cardBorder: cardBorder,
    _inputBg: inputBg,

    container: { flex: 1, backgroundColor: bg },
    scroll: { flex: 1 },
    content: { paddingBottom: 40, gap: 12, paddingHorizontal: 14 },

    flashBanner: { position: "absolute", top: 8, left: 16, right: 16, zIndex: 99, backgroundColor: "#7C3AED", borderRadius: 10, padding: 10, alignItems: "center" },
    flashText: { color: "#FFFFFF", fontSize: 12, fontWeight: "700" },

    topBar: { flexDirection: "row", alignItems: "center", paddingTop: 8, paddingBottom: 4 },
    topActions: { flexDirection: "row", alignItems: "center", gap: 8 },
    iconBtn: { width: 34, height: 34, borderRadius: 10, backgroundColor: cardBg, borderWidth: 1, borderColor: cardBorder, alignItems: "center", justifyContent: "center" },
    notifBadge: { position: "absolute", top: -3, right: -3, minWidth: 16, height: 16, borderRadius: 8, backgroundColor: "#EF4444", alignItems: "center", justifyContent: "center", paddingHorizontal: 3 },
    notifBadgeText: { color: "#FFFFFF", fontSize: 9, fontWeight: "900" },

    headerCard: { backgroundColor: cardBg, borderRadius: 18, borderWidth: 1, borderColor: cardBorder, alignItems: "center", gap: 10, padding: 16 },
    avatarWrap: { position: "relative", width: 72, height: 72 },
    avatar: { width: 72, height: 72, borderRadius: 36, backgroundColor: inputBg, overflow: "hidden", borderWidth: 2, borderColor: "#7C3AED" },
    avatarCameraBtn: { position: "absolute", right: 0, bottom: 0, width: 22, height: 22, borderRadius: 11, backgroundColor: "#7C3AED", alignItems: "center", justifyContent: "center", borderWidth: 1.5, borderColor: cardBg },
    row: { flexDirection: "row", alignItems: "center", gap: 6 },
    name: { color: text, fontSize: 17, fontWeight: "900" },
    meta: { color: muted, fontSize: 11 },
    clientSincePill: { alignSelf: "center", paddingHorizontal: 10, paddingVertical: 4, borderRadius: 999, backgroundColor: "rgba(168,85,247,0.15)", borderWidth: 1, borderColor: "rgba(168,85,247,0.25)" },
    clientSinceText: { color: "#A855F7", fontSize: 10, fontWeight: "800" },
    headerInfoRow: { flexDirection: "row", alignItems: "center", flexWrap: "wrap", justifyContent: "center", gap: 8 },
    headerInfoItem: { flexDirection: "row", alignItems: "center", gap: 4 },

    tabBar: { marginBottom: 2 },
    tabBarContent: { gap: 6, paddingVertical: 2 },
    tab: { flexDirection: "row", alignItems: "center", gap: 5, paddingHorizontal: 12, paddingVertical: 7, borderRadius: 99, backgroundColor: cardBg, borderWidth: 1, borderColor: cardBorder },
    tabActive: { backgroundColor: "rgba(168,85,247,0.16)", borderColor: "#A855F7" },
    tabLabel: { color: muted, fontSize: 11, fontWeight: "700" },
    tabLabelActive: { color: "#A855F7" },
    tabContent: { gap: 12 },

    sectionHeader: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    sectionTitle: { color: text, fontSize: 13, fontWeight: "900" },
    seeAll: { color: "#A855F7", fontSize: 11, fontWeight: "800" },
    sectionCard: { backgroundColor: cardBg, borderRadius: 14, borderWidth: 1, borderColor: cardBorder, padding: 12, gap: 10 },

    statsScrollContent: { gap: 8, paddingBottom: 2, paddingRight: 4 },
    statBox: { width: 90, paddingHorizontal: 6, paddingVertical: 12, backgroundColor: cardBg, borderRadius: 14, borderWidth: 1, borderColor: cardBorder, alignItems: "center", gap: 4 },
    statValue: { color: text, fontSize: 16, fontWeight: "900" },
    statLabel: { color: muted, fontSize: 9.5, fontWeight: "600", textAlign: "center" },
    statSeeAll: { color: "#A855F7", fontSize: 9, fontWeight: "800" },

    vipCard: { backgroundColor: cardBg, borderRadius: 14, borderWidth: 1, borderColor: cardBorder, padding: 14, gap: 12 },
    vipRow: { flexDirection: "row", alignItems: "center", gap: 12 },
    vipIconCircle: { width: 44, height: 44, borderRadius: 22, backgroundColor: "rgba(168,85,247,0.18)", alignItems: "center", justifyContent: "center" },
    vipTextBlock: { flex: 1, gap: 2 },
    vipTitle: { color: text, fontSize: 14, fontWeight: "900" },
    vipSubtitle: { color: muted, fontSize: 9.5, lineHeight: 13 },
    vipBenefitsBtn: { paddingHorizontal: 10, paddingVertical: 6, borderRadius: 999, borderWidth: 1, borderColor: "#A855F7" },
    vipBenefitsBtnText: { color: "#A855F7", fontSize: 9.5, fontWeight: "800" },
    vipProgressRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    vipProgressTrack: { flex: 1, height: 7, borderRadius: 999, backgroundColor: isDark ? "rgba(255,255,255,0.10)" : "#EAEAF0", overflow: "hidden" },
    vipProgressFill: { height: 7, borderRadius: 999, backgroundColor: "#7C3AED" },
    vipProgressLabel: { color: muted, fontSize: 9 },

    quickAccessGrid: { flexDirection: "row", flexWrap: "wrap", gap: 8 },
    quickAccessItem: { width: "48%", flexDirection: "row", alignItems: "center", gap: 10, backgroundColor: inputBg, borderRadius: 14, borderWidth: 1, borderColor: cardBorder, padding: 10 },
    quickAccessIcon: { width: 34, height: 34, borderRadius: 10, alignItems: "center", justifyContent: "center" },
    quickAccessLabel: { flex: 1, color: text, fontSize: 11, fontWeight: "800" },

    loyaltyRefRow: { flexDirection: "row", gap: 8 },
    loyaltyCard: { flex: 1, backgroundColor: cardBg, borderRadius: 14, borderWidth: 1, borderColor: cardBorder, padding: 12, gap: 8 },
    loyaltyTitle: { color: text, fontSize: 12, fontWeight: "900" },
    loyaltySubtitle: { color: muted, fontSize: 9, lineHeight: 12 },
    loyaltyPoints: { color: text, fontSize: 22, fontWeight: "900" },
    loyaltyPointsSub: { color: muted, fontSize: 9 },
    loyaltyProgressTrack: { height: 5, borderRadius: 999, backgroundColor: isDark ? "rgba(255,255,255,0.10)" : "#EAEAF0", overflow: "hidden" },
    loyaltyProgressFill: { height: 5, borderRadius: 999, backgroundColor: "#7C3AED" },
    loyaltyBtn: { paddingVertical: 8, borderRadius: 10, backgroundColor: "rgba(168,85,247,0.15)", alignItems: "center" },
    loyaltyBtnText: { color: "#A855F7", fontSize: 10.5, fontWeight: "800" },
    referralCount: { color: text, fontSize: 18, fontWeight: "900" },
    referralSub: { color: muted, fontSize: 9 },
    referralIconWrap: { width: 40, height: 40, borderRadius: 12, backgroundColor: "rgba(168,85,247,0.14)", alignItems: "center", justifyContent: "center" },

    accountSection: { backgroundColor: cardBg, borderRadius: 14, borderWidth: 1, borderColor: cardBorder, overflow: "hidden" },
    accountRow: { flexDirection: "row", alignItems: "center", paddingVertical: 12, paddingHorizontal: 10, borderBottomWidth: 1, borderBottomColor: cardBorder },
    accountRowLast: { borderBottomWidth: 0 },
    accountIconWrap: { width: 30, height: 30, borderRadius: 9, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(168,85,247,0.14)", marginRight: 12 },
    accountLabel: { flex: 1, color: text, fontSize: 11.5, fontWeight: "700" },

    trackingCard: { backgroundColor: cardBg, borderRadius: 14, borderWidth: 1, borderColor: cardBorder, padding: 12, gap: 8 },
    trackingHeader: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    trackingRef: { color: text, fontSize: 12, fontWeight: "900" },
    trackingStatusChip: { paddingHorizontal: 8, paddingVertical: 3, borderRadius: 999, backgroundColor: "rgba(168,85,247,0.15)" },
    trackingStatusText: { color: "#A855F7", fontSize: 9.5, fontWeight: "800" },
    trackingProductName: { color: text, fontSize: 11, fontWeight: "700" },
    trackingBoutiqueName: { color: muted, fontSize: 10 },
    trackingProgressRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    trackingProgressTrack: { flex: 1, height: 6, borderRadius: 999, backgroundColor: isDark ? "rgba(255,255,255,0.10)" : "#EAEAF0", overflow: "hidden" },
    trackingProgressFill: { height: 6, borderRadius: 999, backgroundColor: "#7C3AED" },
    trackingProgressPct: { color: muted, fontSize: 9 },
    trackingTimeline: { gap: 6 },
    trackingTimelineStep: { flexDirection: "row", alignItems: "center", gap: 8 },
    trackingTimelineDot: { width: 8, height: 8, borderRadius: 4, backgroundColor: isDark ? "rgba(255,255,255,0.20)" : "#DDDDE8" },
    trackingTimelineDotDone: { backgroundColor: "#7C3AED" },
    trackingTimelineLabel: { flex: 1, color: muted, fontSize: 10 },
    trackingTimelineLabelDone: { color: text, fontWeight: "700" },
    trackingTimelineDate: { color: muted, fontSize: 9 },
    trackingNextAction: { flexDirection: "row", alignItems: "center", gap: 6 },
    trackingNextActionText: { color: "#A855F7", fontSize: 10.5, fontWeight: "700" },
    trackingETA: { color: muted, fontSize: 9.5 },

    statusChip: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 8, paddingVertical: 4, borderRadius: 99 },
    statusChipText: { fontSize: 10, fontWeight: "700" },

    photoBtnsRow: { flexDirection: "row", gap: 8 },
    photoBtn: { flex: 1, flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 6, paddingVertical: 9, borderRadius: 10, backgroundColor: "rgba(168,85,247,0.12)", borderWidth: 1, borderColor: "rgba(168,85,247,0.25)" },
    photoBtnDanger: { backgroundColor: "rgba(239,68,68,0.10)", borderColor: "rgba(239,68,68,0.25)" },
    photoBtnText: { color: "#A855F7", fontSize: 11, fontWeight: "700" },
    photoBtnTextDanger: { color: "#EF4444" },

    identitySection: { gap: 10 },
    kycRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    kycLabel: { color: text, fontSize: 12, fontWeight: "800" },
    identityRow: { flexDirection: "row", alignItems: "center", gap: 8, paddingVertical: 6, borderBottomWidth: 1, borderBottomColor: cardBorder },
    identityLabel: { flex: 1, color: text, fontSize: 11.5 },
    verifyPhoneBtn: { marginTop: 4, alignSelf: "flex-start", paddingHorizontal: 12, paddingVertical: 7, borderRadius: 99, backgroundColor: "rgba(168,85,247,0.15)", borderWidth: 1, borderColor: "#A855F7" },
    verifyPhoneBtnText: { color: "#A855F7", fontSize: 11, fontWeight: "800" },

    sessionRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 8, borderBottomWidth: 1, borderBottomColor: cardBorder },
    sessionDevice: { color: text, fontSize: 11, fontWeight: "700" },
    sessionMeta: { color: muted, fontSize: 9.5 },
    currentSessionBadge: { paddingHorizontal: 8, paddingVertical: 3, borderRadius: 99, backgroundColor: "rgba(34,197,94,0.14)" },
    currentSessionText: { color: "#22C55E", fontSize: 9.5, fontWeight: "700" },
    revokeBtn: { paddingHorizontal: 8, paddingVertical: 5, borderRadius: 8, backgroundColor: "rgba(239,68,68,0.10)", borderWidth: 1, borderColor: "rgba(239,68,68,0.25)" },
    revokeBtnText: { color: "#EF4444", fontSize: 9.5, fontWeight: "700" },

    pillsRow: { flexDirection: "row", flexWrap: "wrap", gap: 6 },
    infoPill: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 8, paddingVertical: 4, borderRadius: 99 },
    infoPillText: { fontSize: 10, fontWeight: "700" },

    legalRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 12, borderBottomWidth: 1, borderBottomColor: cardBorder },
    legalLabel: { flex: 1, color: text, fontSize: 11.5, fontWeight: "600" },

    toggleRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 10, borderBottomWidth: 1, borderBottomColor: cardBorder },
    toggleLabel: { flex: 1, color: text, fontSize: 11.5 },

    fieldWrap: { gap: 4 },
    fieldLabel: { color: muted, fontSize: 10.5, fontWeight: "700" },
    fieldInput: { backgroundColor: inputBg, borderRadius: 10, borderWidth: 1, borderColor: cardBorder, color: text, fontSize: 12.5, paddingHorizontal: 12, paddingVertical: 9 },

    genderRow: { flexDirection: "row", gap: 8, marginTop: 4 },
    genderChip: { paddingHorizontal: 14, paddingVertical: 6, borderRadius: 99, backgroundColor: inputBg, borderWidth: 1, borderColor: cardBorder },
    genderChipActive: { backgroundColor: "rgba(168,85,247,0.15)", borderColor: "#A855F7" },
    genderChipText: { color: muted, fontSize: 11, fontWeight: "700" },
    genderChipTextActive: { color: "#A855F7" },

    langChip: { paddingHorizontal: 12, paddingVertical: 6, borderRadius: 99, backgroundColor: inputBg, borderWidth: 1, borderColor: cardBorder, marginRight: 6 },
    langChipActive: { backgroundColor: "rgba(168,85,247,0.15)", borderColor: "#A855F7" },
    langChipText: { color: muted, fontSize: 11, fontWeight: "700" },
    langChipTextActive: { color: "#A855F7" },

    suggChip: { paddingHorizontal: 10, paddingVertical: 5, borderRadius: 99, backgroundColor: "rgba(168,85,247,0.12)", borderWidth: 1, borderColor: "#A855F7", marginRight: 6 },
    suggChipText: { color: "#A855F7", fontSize: 10.5, fontWeight: "700" },

    card: { backgroundColor: cardBg, borderRadius: 14, borderWidth: 1, borderColor: cardBorder, padding: 14, gap: 12 },
    cardTitle: { color: text, fontSize: 13, fontWeight: "900" },

    messageBox: { padding: 10, borderRadius: 10 },

    primaryBtn: { backgroundColor: "#7C3AED", borderRadius: 12, paddingVertical: 13, alignItems: "center", justifyContent: "center" },
    primaryBtnText: { color: "#FFFFFF", fontSize: 13, fontWeight: "900" },

    addressRow: { flexDirection: "row", alignItems: "flex-start", gap: 10, paddingVertical: 8, borderBottomWidth: 1, borderBottomColor: cardBorder },
    addressLabel: { color: text, fontSize: 11.5, fontWeight: "800" },
    addressMeta: { color: muted, fontSize: 10.5 },
    defaultBadge: { paddingHorizontal: 8, paddingVertical: 3, borderRadius: 99, backgroundColor: "rgba(168,85,247,0.14)" },
    defaultBadgeText: { color: "#A855F7", fontSize: 9.5, fontWeight: "700" },

    modalOverlay: { flex: 1, justifyContent: "flex-end", backgroundColor: "rgba(0,0,0,0.55)" },
    modalSheet: { backgroundColor: cardBg, borderTopLeftRadius: 22, borderTopRightRadius: 22, padding: 20, gap: 14, maxHeight: "80%" },
    modalHandle: { width: 40, height: 4, borderRadius: 2, backgroundColor: cardBorder, alignSelf: "center" },
    modalHeader: { flexDirection: "row", alignItems: "center" },
    modalTitle: { flex: 1, color: text, fontSize: 15, fontWeight: "900" },
    modalClose: { width: 32, height: 32, alignItems: "center", justifyContent: "center" },
    modalHint: { color: muted, fontSize: 11 },

    collectionRow: { flexDirection: "row", alignItems: "center", gap: 10, padding: 8, backgroundColor: inputBg, borderRadius: 12, borderWidth: 1, borderColor: cardBorder },
    collectionThumb: { width: 48, height: 48, borderRadius: 10 },
    collectionName: { color: text, fontSize: 12, fontWeight: "700" },
    collectionPrice: { color: "#A855F7", fontSize: 11, fontWeight: "800" },

    emptyText: { color: muted, fontSize: 12, textAlign: "center", paddingVertical: 20 },

    // Background decorative arcs
    bgDecor1: { position: "absolute", top: -80, right: -100, width: 320, height: 320, borderRadius: 160, borderWidth: 1.5, borderColor: "rgba(124,58,237,0.20)" },
    bgDecor2: { position: "absolute", top: 10, right: -50, width: 220, height: 220, borderRadius: 110, borderWidth: 1, borderColor: "rgba(124,58,237,0.14)" },
    bgDecor3: { position: "absolute", top: -20, right: 70, width: 160, height: 160, borderRadius: 80, borderWidth: 0.5, borderColor: "rgba(124,58,237,0.10)" },

    // Larger section title
    sectionTitleLg: { color: text, fontSize: 16, fontWeight: "900" },

    // Loyalty card body (icon on right)
    loyaltyCardBody: { flexDirection: "row", alignItems: "flex-start", gap: 8 },

    // Tracking card — new horizontal stepper design
    trackingTopRow: { flexDirection: "row", alignItems: "flex-start", gap: 10 },
    trackingProductThumb: { width: 56, height: 56, borderRadius: 10, backgroundColor: isDark ? "rgba(255,255,255,0.06)" : "#F0F0F8", borderWidth: 1, borderColor: cardBorder, alignItems: "center", justifyContent: "center", overflow: "hidden" },
    trackingDate: { color: muted, fontSize: 9.5, marginTop: 1 },
    trackingStatusPill: { flexDirection: "row", alignItems: "center", gap: 4, marginTop: 3 },
    trackingStatusDot: { width: 6, height: 6, borderRadius: 3, backgroundColor: "#22C55E" },
    trackingStatusPillText: { color: "#22C55E", fontSize: 9.5, fontWeight: "800" },
    trackingStepperRow: { flexDirection: "row", alignItems: "flex-start", marginTop: 4 },
    trackingStepperItem: { flex: 1, alignItems: "center", gap: 4 },
    trackingStepperLine: { flex: 1, height: 1.5, backgroundColor: isDark ? "rgba(148,163,184,0.20)" : "#DDDDE8", marginTop: 10, alignSelf: "flex-start" },
    trackingStepperLineDone: { backgroundColor: "#7C3AED" },
    trackingStepperDot: { width: 22, height: 22, borderRadius: 11, backgroundColor: isDark ? "rgba(148,163,184,0.14)" : "#EAEAF0", alignItems: "center", justifyContent: "center" },
    trackingStepperDotActive: { backgroundColor: "#7C3AED" },
    trackingStepperLabel: { color: muted, fontSize: 7.5, fontWeight: "700", textAlign: "center" },
    trackingStepperLabelActive: { color: "#A855F7", fontWeight: "900" },

    // Disconnect button
    disconnectBtn: { flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 8, paddingVertical: 14, borderRadius: 14, borderWidth: 1.5, borderColor: "rgba(239,68,68,0.35)", backgroundColor: "rgba(239,68,68,0.08)", marginTop: 4 },
    disconnectBtnText: { color: "#EF4444", fontSize: 13, fontWeight: "900" },
  }) as any;
}
