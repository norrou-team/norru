import React, { useEffect, useMemo, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import * as ImagePicker from "expo-image-picker";
import {
  ActivityIndicator,
  Alert,
  Animated,
  Easing,
  Image,
  Linking,
  Modal,
  Pressable,
  RefreshControl,
  ScrollView,
  Share,
  StyleSheet,
  Switch,
  Text,
  TextInput,
  View,
} from "react-native";
import { useSafeAreaInsets } from "react-native-safe-area-context";
import { WebView } from "react-native-webview";
import QRCode from "react-native-qrcode-svg";
import { OrderReviewSheet } from "../commerce/OrderReviewSheet";
import { openInvoicePdf } from "../../utils/invoice";
import { apiGetJson, apiPostMultipart, apiPostJson, peekApiCache } from "../../api/http";
import { activateAffiliate, fetchAffiliateWallet, type AffiliateWalletDashboard } from "../../api/affiliateWallet";
import { endpoints } from "../../api/endpoints";
import { useAuth } from "../../auth/AuthContext";
import { languageMeta, type LanguageCode } from "../../i18n/translations";
import { useTheme } from "../../context/ThemeContext";
import type { Product } from "../../types/Product";
import { CLIENT_FALLBACK_AVATAR, resolvePhotoUri } from "../../utils/userPhoto";
import { fetchShipments, type Shipment } from "../../api/delivery";
import { AffiliateWalletPanel } from "../commerce/AffiliateWalletPanel";
import { useFavorites } from "../../context/FavoritesContext";
import DateInputField from "./DateInputField";
import { initSystemNotifications, pushSystemNotification } from "../../utils/systemNotifications";
import { SkeletonPage } from "../../components/common/SkeletonBlocks";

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
  // Champs renvoyés par ajax_get_profile (collections)
  title?: string;
  subtitle?: string;
  amount?: number;
  image?: string | null;
  status?: string;
  order_id?: string;
  product_id?: string;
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

type OrderState = "pending_payment" | "confirmed" | "preparing" | "shipped" | "delivered" | "cancelled";

interface TrackingItem {
  product_id?: number;
  name: string;
  boutique?: string;
  size?: string;
  color?: string;
  qty: number;
  unit_price: number;
  photo?: string;
}

interface TrackingShop {
  boutique_id?: number;
  name: string;
  phone?: string;
  city?: string;
  shipping_status?: string;
  stage?: number;
  tracking_number?: string;
  shipping_amount?: number;
  amount?: number;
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
  timeline?: Array<{ label: string; done: boolean; current?: boolean; date?: string }>;
  state?: OrderState;
  headline?: string;
  is_pickup?: boolean;
  pickup_point?: string;
  delivery_address?: string;
  payment_method?: string;
  paid?: boolean;
  date?: string;
  currency?: string;
  items_count?: number;
  subtotal?: number;
  shipping_amount?: number;
  discount_amount?: number;
  total?: number;
  product_photo?: string;
  items?: TrackingItem[];
  shops?: TrackingShop[];
  history?: Array<{ code: string; label: string; boutique?: string; note?: string; carrier?: string; tracking_number?: string; date?: string }>;
  invoices?: Array<{ number: string; boutique: string; boutique_id?: number; total: number; currency: string; issued_at?: string; pdf_url?: string }>;
  received?: boolean;
  can_confirm_receipt?: boolean;
  can_cancel?: boolean;
  reviewable_items?: Array<{ product_id: number; name: string; reviewed: boolean }>;
}

interface LoyaltyShop {
  boutique_id: number;
  name: string;
  logo?: string;
  points: number;
  value: number;
}

interface ActivityEntry {
  id: string;
  text: string;
  kind: "payment" | "order" | "loyalty" | "referral" | "info";
  date?: string;
  unread?: boolean;
}

interface ProfileResponse {
  success?: boolean;
  user?: ProfileUser;
  stats?: ProfileStats & { loyalty_points_total?: number };
  addresses?: ProfileAddress[];
  security?: ProfileSecurity;
  reminders?: Array<{ id: string; message: string; type?: string }>;
  tracking_orders?: TrackingOrder[];
  loyalty_shops?: LoyaltyShop[];
  activity_feed?: ActivityEntry[];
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
  { key: "overview", label: "Aperçu", icon: "grid-outline" },
  { key: "infos", label: "Infos", icon: "person-outline" },
  { key: "address", label: "Adresses", icon: "location-outline" },
  { key: "security", label: "Sécurité", icon: "shield-checkmark-outline" },
  { key: "prefs", label: "Préférences", icon: "options-outline" },
];

/** En-tête d'onglet : ce que contient la section, en une ligne. */
function SectionIntro({ icon, title, subtitle, styles }: { icon: IconName; title: string; subtitle: string; styles: any }) {
  return (
    <View style={styles.sectionIntro}>
      <View style={styles.sectionIntroIcon}><Ionicons name={icon} size={17} color="#C8441A" /></View>
      <View style={{ flex: 1 }}>
        <Text style={styles.sectionIntroTitle}>{title}</Text>
        <Text style={styles.sectionIntroSub}>{subtitle}</Text>
      </View>
    </View>
  );
}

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

const ACCENT = "#C8441A";
const SUCCESS = "#15803D";
const DANGER = "#B91C1C";

function orderMoney(value: number | undefined, currency?: string) {
  const cur = String(currency || "CDF").toUpperCase();
  const n = Number(value || 0);
  if (cur === "USD") return `${n.toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} $`;
  if (cur === "EUR") return `${n.toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} €`;
  return `${n.toLocaleString("fr-FR", { maximumFractionDigits: 0 })} FC`;
}

function parseDate(value?: string): Date | null {
  if (!value) return null;
  const d = new Date(String(value).replace(" ", "T"));
  return isNaN(d.getTime()) ? null : d;
}

function shortDateTime(value?: string) {
  const d = parseDate(value);
  if (!d) return "";
  return d.toLocaleDateString("fr-FR", { day: "numeric", month: "short" }) + " · " + d.toLocaleTimeString("fr-FR", { hour: "2-digit", minute: "2-digit" });
}

/** « À l'instant », « il y a 12 min », « aujourd'hui à 14:05 », sinon la date. */
function relativeDateTime(value?: string) {
  const d = parseDate(value);
  if (!d) return "";
  const min = Math.floor((Date.now() - d.getTime()) / 60000);
  if (min < 1) return "À l'instant";
  if (min < 60) return `Il y a ${min} min`;
  const today = new Date();
  const time = d.toLocaleTimeString("fr-FR", { hour: "2-digit", minute: "2-digit" });
  if (d.toDateString() === today.toDateString()) return `Aujourd'hui à ${time}`;
  const y = new Date(today.getTime() - 86400000);
  if (d.toDateString() === y.toDateString()) return `Hier à ${time}`;
  return shortDateTime(value);
}

/** Point de l'étape en cours : pulsation douce (la commande « vit »). */
function PulseDot({ style }: { style: any }) {
  const pulse = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    const loop = Animated.loop(Animated.sequence([
      Animated.timing(pulse, { toValue: 1, duration: 900, easing: Easing.out(Easing.quad), useNativeDriver: true }),
      Animated.timing(pulse, { toValue: 0, duration: 0, useNativeDriver: true }),
    ]));
    loop.start();
    return () => loop.stop();
  }, [pulse]);
  return (
    <View style={{ alignItems: "center", justifyContent: "center" }}>
      <Animated.View pointerEvents="none" style={[style, { position: "absolute", opacity: pulse.interpolate({ inputRange: [0, 1], outputRange: [0.45, 0] }), transform: [{ scale: pulse.interpolate({ inputRange: [0, 1], outputRange: [1, 2.4] }) }] }]} />
      <View style={style} />
    </View>
  );
}

/** Ce qui va se passer ensuite, d'après l'état réel de la commande. */
function nextStep(order: TrackingOrder, state: OrderState): { icon: keyof typeof Ionicons.glyphMap; title: string; text: string } | null {
  if (state === "pending_payment") return { icon: "card-outline", title: "Paiement à finaliser", text: "La boutique commencera la préparation dès la confirmation du paiement." };
  if (state === "cancelled" || state === "delivered") return null;
  if (order.is_pickup) {
    if (state === "shipped") return { icon: "qr-code-outline", title: "Prête à retirer", text: "Rendez-vous à la boutique et présentez votre QR Code ci-dessous." };
    return { icon: "storefront-outline", title: state === "preparing" ? "En préparation" : "Commande reçue par la boutique", text: "Vous serez prévenu dès qu'elle sera prête à retirer." };
  }
  if (state === "shipped") return { icon: "bicycle-outline", title: "En route vers vous", text: order.estimated_delivery || "Le livreur vous contactera à l'approche." };
  if (state === "preparing") return { icon: "cube-outline", title: "En préparation", text: "La boutique emballe vos articles. Vous serez prévenu à l'expédition." };
  return { icon: "checkmark-done-outline", title: "Commande confirmée", text: "La boutique va la préparer. Chaque étape vous sera notifiée." };
}

function shortDate(value?: string) {
  const d = parseDate(value);
  if (!d) return "";
  return d.toLocaleDateString("fr-FR", { day: "numeric", month: "short", year: "numeric" });
}

function relativeDate(value?: string) {
  const d = parseDate(value);
  if (!d) return "";
  const diff = Math.max(0, Date.now() - d.getTime());
  const min = Math.floor(diff / 60000);
  if (min < 1) return "À l'instant";
  if (min < 60) return `Il y a ${min} min`;
  const h = Math.floor(min / 60);
  if (h < 24) return `Il y a ${h} h`;
  const days = Math.floor(h / 24);
  if (days === 1) return "Hier";
  if (days < 7) return `Il y a ${days} jours`;
  return d.toLocaleDateString("fr-FR", { day: "numeric", month: "short" });
}

function orderState(order: TrackingOrder): OrderState {
  if (order.state) return order.state;
  const s = String(order.status || "").toLowerCase();
  if (s.includes("deliver") || s.includes("livr")) return "delivered";
  if (s.includes("cancel") || s.includes("annul")) return "cancelled";
  return "confirmed";
}

function stateColor(state: OrderState, muted: string, ink = "#141414") {
  if (state === "delivered") return SUCCESS;
  if (state === "cancelled") return DANGER;
  if (state === "pending_payment") return muted;
  return ink;
}

function isOrderActive(order: TrackingOrder) {
  const s = orderState(order);
  return s !== "delivered" && s !== "cancelled";
}

function shopStageLabel(stage: number | undefined, pickup?: boolean) {
  if (stage === -1) return "Annulée";
  if (stage === 3) return pickup ? "Retirée" : "Livrée";
  if (stage === 2) return pickup ? "Prête au retrait" : "Expédiée";
  if (stage === 1) return "En préparation";
  return "En attente de préparation";
}

function initials(name: string) {
  return String(name || "B").trim().split(/\s+/).slice(0, 2).map((w) => w.charAt(0).toUpperCase()).join("") || "B";
}

function TrackingStepper({ order, styles, large }: { order: TrackingOrder; styles: any; large?: boolean }) {
  const state = orderState(order);
  const fallback = order.is_pickup ? ["Confirmée", "Préparation", "Prête", "Retirée"] : ["Confirmée", "Préparation", "Expédiée", "Livrée"];
  const steps = order.timeline?.length === 4
    ? order.timeline
    : fallback.map((label) => ({ label, done: false, current: false, date: "" }));
  const cancelled = state === "cancelled";
  return (
    <View style={styles.stepper}>
      {steps.map((step, i) => {
        const leftDone = i > 0 && step.done;
        const rightDone = i < steps.length - 1 && steps[i + 1].done;
        return (
          <View key={step.label + i} style={styles.stepCol}>
            <View style={styles.stepRail}>
              {i > 0 ? <View style={[styles.stepHalf, styles.stepHalfLeft, leftDone && styles.stepHalfDone]} /> : null}
              {i < steps.length - 1 ? <View style={[styles.stepHalf, styles.stepHalfRight, rightDone && styles.stepHalfDone]} /> : null}
              {step.current && !cancelled ? (
                <PulseDot style={[styles.stepDot, large && styles.stepDotLarge, styles.stepDotCurrent]} />
              ) : (
                <View
                  style={[
                    styles.stepDot,
                    large && styles.stepDotLarge,
                    step.done && styles.stepDotDone,
                    cancelled && styles.stepDotCancelled,
                  ]}
                >
                  {step.done ? <View style={styles.stepDotCore} /> : null}
                </View>
              )}
            </View>
            <Text style={[styles.stepLabel, step.done && styles.stepLabelDone, step.current && styles.stepLabelCurrent]} numberOfLines={1}>
              {step.label}
            </Text>
            {large && step.date ? <Text style={styles.stepDate} numberOfLines={1}>{shortDateTime(step.date)}</Text> : null}
          </View>
        );
      })}
    </View>
  );
}

function OrderTrackingCard({ order, styles, onOpen }: { order: TrackingOrder; styles: any; onOpen?: () => void }) {
  const state = orderState(order);
  const tone = stateColor(state, styles._muted, styles._text);
  const count = Number(order.items_count || order.items?.length || 0);
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={`Suivre la commande ${order.reference || order.id}`}
      onPress={onOpen}
      style={({ pressed }) => [styles.trackingCard, pressed && { opacity: 0.9 }]}
    >
      <View style={styles.trkHead}>
        <View style={{ flex: 1, gap: 3 }}>
          <Text style={[styles.trkState, { color: tone }]}>{order.status_label || "Commande en cours"}</Text>
          {order.headline || order.next_action ? (
            <Text style={styles.trkHeadline} numberOfLines={2}>{order.headline || order.next_action}</Text>
          ) : null}
          {order.estimated_delivery ? <Text style={styles.trkEta} numberOfLines={1}>{order.estimated_delivery}</Text> : null}
        </View>
        {order.product_photo ? (
          <Image source={{ uri: order.product_photo }} style={styles.trkThumb} />
        ) : null}
      </View>
      <TrackingStepper order={order} styles={styles} />
      <View style={styles.trkFooter}>
        <Text style={styles.trkFooterText} numberOfLines={1}>
          {`#${order.reference || order.id}` + (count ? ` · ${count} article${count > 1 ? "s" : ""}` : "") + (order.total ? ` · ${orderMoney(order.total, order.currency)}` : "")}
        </Text>
        <Text style={styles.trkLink}>{order.is_pickup && (state === "confirmed" || state === "preparing" || state === "shipped") ? "Mon QR de retrait" : "Suivre"}</Text>
      </View>
    </Pressable>
  );
}

function OrderRow({ order, styles, onPress, last }: { order: TrackingOrder; styles: any; onPress: () => void; last?: boolean }) {
  const state = orderState(order);
  const count = Number(order.items_count || order.items?.length || 0);
  return (
    <Pressable accessibilityRole="button" onPress={onPress} style={({ pressed }) => [styles.orderRow, last && styles.orderRowLast, pressed && { opacity: 0.85 }]}>
      {order.product_photo ? (
        <Image source={{ uri: order.product_photo }} style={styles.orderThumb} />
      ) : (
        <View style={[styles.orderThumb, styles.orderThumbEmpty]}>
          <Text style={styles.orderThumbText}>{initials(order.boutique_name || order.product_name || "N")}</Text>
        </View>
      )}
      <View style={{ flex: 1, gap: 2 }}>
        <Text style={styles.orderRowTitle} numberOfLines={1}>{order.product_name || `Commande #${order.reference || order.id}`}</Text>
        <Text style={styles.orderRowMeta} numberOfLines={1}>
          {[`#${order.reference || order.id}`, shortDate(order.date), count ? `${count} art.` : ""].filter(Boolean).join(" · ")}
        </Text>
        <Text style={[styles.orderRowState, { color: stateColor(state, styles._muted, styles._text) }]} numberOfLines={1}>{order.status_label || "Commande"}</Text>
      </View>
      <Text style={styles.orderRowAmount}>{orderMoney(order.total, order.currency)}</Text>
    </Pressable>
  );
}

type PickupTicketData = {
  boutique_id: number;
  code: string;
  qr_payload: string;
  status: string;
  expires_at?: string;
  confirmed_at?: string;
  store?: { name?: string; address?: string; phone?: string };
};

/** Ticket de retrait : QR Code + code à 6 chiffres à présenter au vendeur. */
const SHIPMENT_STEPS: Array<{ key: string; label: string }> = [
  { key: "PAID", label: "Payée" },
  { key: "PROCESSING", label: "Préparation" },
  { key: "READY", label: "Prête" },
  { key: "IN_TRANSIT", label: "En route" },
  { key: "DELIVERED", label: "Livrée" },
];

function shipmentStepIndex(status: string) {
  if (status === "PICKED_UP_BY_COURIER") return 3;
  if (status === "ARRIVING") return 3;
  const i = SHIPMENT_STEPS.findIndex((st) => st.key === status);
  return i < 0 ? 0 : i;
}

/** Une expédition par boutique : statut, délai, adresse, frise de suivi et QR de remise au livreur. */
function ShipmentsSection({ orderId, styles }: { orderId: string; styles: any }) {
  const { sessionId } = useAuth();
  const [items, setItems] = useState<Shipment[]>([]);
  const [open, setOpen] = useState<number | null>(null);

  useEffect(() => {
    let active = true;
    const load = () => void fetchShipments(orderId, sessionId).then((res) => {
      if (active && res.ok && res.data?.success) setItems(res.data.shipments ?? []);
    });
    load();
    const timer = setInterval(load, 20000);
    return () => { active = false; clearInterval(timer); };
  }, [orderId, sessionId]);

  if (items.length === 0) return null;
  return (
    <View style={styles.trkSection}>
      <Text style={styles.trkSectionTitle}>{items.length > 1 ? "Expéditions" : "Expédition"}</Text>
      {items.map((sh, __k) => {
        const dead = sh.status === "CANCELLED" || sh.status === "RETURNED";
        const idx = shipmentStepIndex(sh.status);
        const expanded = open === sh.id;
        return (
          <View key={`${sh.id}-${__k}`} style={styles.pickupCard}>
            <Pressable accessibilityRole="button" onPress={() => setOpen(expanded ? null : sh.id)} style={{ gap: 6 }}>
              <View style={{ flexDirection: "row", alignItems: "center", gap: 8 }}>
                <Text style={[styles.trkSectionTitle, { flex: 1, fontSize: 15 }]} numberOfLines={1}>{sh.boutique_name || `Boutique ${sh.boutique_id}`}</Text>
                <Text style={[styles.trkMeta, { fontWeight: "900", color: dead ? DANGER : sh.status === "DELIVERED" ? SUCCESS : styles._text }]}>{sh.status_label}</Text>
              </View>
              <Text style={styles.trkMeta}>
                {[sh.zone_label, sh.is_free ? "Livraison offerte" : "", sh.eta_label && !dead && sh.status !== "DELIVERED" ? `Délai ${sh.eta_label}` : ""].filter(Boolean).join(" · ")}
              </Text>
              {sh.address_line ? <Text style={styles.trkMeta} numberOfLines={expanded ? 4 : 1}>{`Livré à : ${sh.address_line}`}</Text> : null}
            </Pressable>

            {!dead ? (
              <View style={{ flexDirection: "row", gap: 4, marginTop: 4 }}>
                {SHIPMENT_STEPS.map((st, i) => (
                  <View key={st.key} style={{ flex: 1, gap: 4 }}>
                    <View style={{ height: 5, borderRadius: 3, backgroundColor: i <= idx && sh.status !== "PENDING_PAYMENT" ? "#C8441A" : styles._cardBorder }} />
                    <Text style={[styles.trkMeta, { fontSize: 10.5, textAlign: "center", color: i <= idx && sh.status !== "PENDING_PAYMENT" ? styles._text : styles._muted }]} numberOfLines={1}>{st.label}</Text>
                  </View>
                ))}
              </View>
            ) : null}

            {sh.courier_name ? <Text style={styles.trkMeta}>{`Livreur : ${sh.courier_name}${sh.courier_phone ? ` · ${sh.courier_phone}` : ""}`}</Text> : null}

            {sh.qr_payload ? (
              <View style={{ alignItems: "center", gap: 8, marginTop: 6 }}>
                <View style={styles.qrBox}>
                  <QRCode value={sh.qr_payload} size={170} backgroundColor="#FFFFFF" color="#141414" />
                </View>
                <Text style={styles.trkMeta}>Bon de remise : la boutique le scanne pour confirmer votre commande payée et la confier au livreur. Il ne sert qu'une fois.</Text>
              </View>
            ) : null}

            {expanded && sh.events.length > 0 ? (
              <View style={{ gap: 6, marginTop: 6 }}>
                {sh.events.slice().reverse().map((ev, i) => (
                  <View key={`${ev.status}-${ev.at}-${i}`} style={{ flexDirection: "row", gap: 8 }}>
                    <View style={{ width: 8, height: 8, borderRadius: 4, marginTop: 5, backgroundColor: i === 0 ? "#C8441A" : styles._muted }} />
                    <View style={{ flex: 1 }}>
                      <Text style={[styles.trkMeta, { color: styles._text, fontWeight: "800" }]}>{ev.note || ev.label}</Text>
                      <Text style={[styles.trkMeta, { fontSize: 11.5 }]}>{shortDateTime(ev.at)}</Text>
                    </View>
                  </View>
                ))}
              </View>
            ) : null}
          </View>
        );
      })}
    </View>
  );
}

function PickupTicket({ orderId, styles }: { orderId: string; styles: any }) {
  const { sessionId } = useAuth();
  const [tickets, setTickets] = useState<PickupTicketData[]>([]);
  const [loading, setLoading] = useState(true);
  const [message, setMessage] = useState<string | null>(null);
  const [arrivedIds, setArrivedIds] = useState<number[]>([]);

  useEffect(() => {
    let active = true;
    setLoading(true);
    void apiGetJson<{ success?: boolean; error?: string; pickups?: PickupTicketData[] }>(
      `${endpoints.commerce.storePickup.path}?action=my_pickups&payment_id=${encodeURIComponent(orderId)}`,
      { sessionId, timeoutMs: 10000 }
    ).then((res) => {
      if (!active) return;
      setLoading(false);
      if (res.ok && res.data?.success) setTickets(res.data.pickups ?? []);
      else setMessage((res.ok ? res.data?.error : res.error) || "Ticket de retrait indisponible.");
    });
    return () => { active = false; };
  }, [orderId, sessionId]);

  const markArrived = async (t: PickupTicketData) => {
    const res = await apiPostJson<{ success?: boolean; error?: string; message?: string }>(
      endpoints.commerce.storePickup.path,
      { action: "mark_arrived", payment_id: orderId, boutique_id: t.boutique_id },
      { sessionId, timeoutMs: 10000 }
    );
    if (res.ok && res.data?.success) {
      setArrivedIds((ids) => [...ids, t.boutique_id]);
      setMessage("La boutique est prévenue de votre arrivée.");
    } else {
      setMessage((res.ok ? res.data?.error : res.error) || "Impossible de prévenir la boutique.");
    }
  };

  return (
    <View style={styles.trkSection}>
      <Text style={styles.trkSectionTitle}>Votre ticket de retrait</Text>
      {loading ? <ActivityIndicator color={styles._text} style={{ marginVertical: 16 }} /> : null}
      {!loading && !tickets.length ? <Text style={styles.trkMeta}>{message || "Le ticket sera disponible dès la confirmation du paiement."}</Text> : null}
      {tickets.map((t) => {
        const done = ["confirmed", "completed"].includes(t.status);
        const expired = ["expired", "cancelled"].includes(t.status);
        return (
          <View key={t.boutique_id} style={styles.pickupCard}>
            {done ? (
              <Text style={[styles.trkMeta, { color: SUCCESS, fontWeight: "800" }]}>
                {`Retrait validé${t.confirmed_at ? " le " + shortDateTime(t.confirmed_at) : ""}.`}
              </Text>
            ) : expired ? (
              <Text style={[styles.trkMeta, { color: DANGER, fontWeight: "800" }]}>Ce ticket a expiré. Contactez la boutique.</Text>
            ) : (
              <>
                <View style={styles.qrBox}>
                  {t.qr_payload ? <QRCode value={t.qr_payload} size={190} backgroundColor="#FFFFFF" color="#141414" /> : null}
                </View>
                <Text style={styles.pickupCodeLabel}>Code de retrait</Text>
                <Text style={styles.pickupCode}>{String(t.code || "").replace(/(\d{3})(\d{3})/, "$1 $2")}</Text>
                <Text style={styles.trkMeta}>Présentez ce QR Code (ou le code) au vendeur. Il le scanne pour vous remettre vos articles.</Text>
              </>
            )}
            <View style={{ gap: 2 }}>
              <Text style={styles.shopName}>{t.store?.name || "Boutique"}</Text>
              {t.store?.address ? <Text style={styles.trkMeta}>{t.store.address}</Text> : null}
              {t.expires_at && !done ? <Text style={styles.trkMeta}>{`Valable jusqu'au ${shortDateTime(t.expires_at)}`}</Text> : null}
            </View>
            {!done && !expired ? (
              <View style={styles.rewardActions}>
                {t.store?.phone ? (
                  <Pressable accessibilityRole="button" onPress={() => void Linking.openURL(`tel:${String(t.store?.phone).replace(/\s/g, "")}`)} style={styles.rewardBtn}>
                    <Text style={styles.rewardBtnText}>Appeler</Text>
                  </Pressable>
                ) : null}
                <Pressable
                  accessibilityRole="button"
                  disabled={arrivedIds.includes(t.boutique_id) || t.status === "client_arrived"}
                  onPress={() => void markArrived(t)}
                  style={[styles.rewardBtn, styles.rewardBtnDark, (arrivedIds.includes(t.boutique_id) || t.status === "client_arrived") && { opacity: 0.5 }]}
                >
                  <Text style={[styles.rewardBtnText, styles.rewardBtnTextDark]}>
                    {arrivedIds.includes(t.boutique_id) || t.status === "client_arrived" ? "Boutique prévenue" : "Je suis arrivé"}
                  </Text>
                </Pressable>
              </View>
            ) : null}
          </View>
        );
      })}
      {message && tickets.length ? <Text style={styles.trkMeta}>{message}</Text> : null}
    </View>
  );
}
function OrderTrackingSheet({ order, styles, onClose, onOpenBoutique, onOpenInvoice, invoiceBusy, onConfirmReceipt, onReview, receiptBusy, onCancel, updatedAt }: {
  order: TrackingOrder | null; styles: any; onClose: () => void; onOpenBoutique?: (boutiqueId: string) => void; updatedAt?: number;
  onOpenInvoice?: (orderId: string, boutique: string) => void; invoiceBusy?: boolean;
  onConfirmReceipt?: (orderId: string) => void; onReview?: (orderId: string) => void; receiptBusy?: boolean;
  onCancel?: (orderId: string) => void;
}) {
  const insets = useSafeAreaInsets();
  const [showItems, setShowItems] = useState(false);
  const [, setTick] = useState(0);
  useEffect(() => { setShowItems(false); }, [order?.id]);
  useEffect(() => {
    if (!order) return;
    const t = setInterval(() => setTick((n) => n + 1), 5000);
    return () => clearInterval(t);
  }, [order?.id]);
  if (!order) return null;
  const syncedAgo = updatedAt ? Math.max(0, Math.round((Date.now() - updatedAt) / 1000)) : null;
  const state = orderState(order);
  const tone = stateColor(state, styles._muted, styles._text);
  const count = Number(order.items_count || order.items?.length || 0);
  const shops = order.shops ?? [];
  const trackingNumbers = shops.map((s) => s.tracking_number).filter(Boolean) as string[];

  return (
    <Modal visible animationType="slide" onRequestClose={onClose} statusBarTranslucent navigationBarTranslucent>
      <View style={[styles.trkScreen, { paddingTop: insets.top }]}>
        <View style={styles.trkTopBar}>
          <Pressable accessibilityRole="button" accessibilityLabel="Retour" onPress={onClose} style={styles.trkBack} hitSlop={8}>
            <Text style={styles.trkBackText}>‹</Text>
          </Pressable>
          <View style={{ flex: 1, alignItems: "center" }}>
            <Text style={[styles.trkTopTitle, { flex: 0 }]}>Suivi de commande</Text>
            {syncedAgo !== null ? (
              <View style={styles.liveSync}>
                <View style={styles.liveSyncDot} />
                <Text style={styles.liveSyncText}>{syncedAgo < 10 ? "Suivi en direct · à jour" : `Suivi en direct · il y a ${syncedAgo < 60 ? `${syncedAgo} s` : `${Math.round(syncedAgo / 60)} min`}`}</Text>
              </View>
            ) : null}
          </View>
          <View style={styles.trkBack} />
        </View>

        <ScrollView contentContainerStyle={[styles.trkScroll, { paddingBottom: insets.bottom + 28 }]} showsVerticalScrollIndicator={false}>
          {/* Statut */}
          <View style={styles.trkStatusBlock}>
            <Text style={[styles.trkStatusTitle, { color: tone }]}>{order.status_label || "Commande"}</Text>
            {order.headline || order.next_action ? <Text style={styles.trkStatusText}>{order.headline || order.next_action}</Text> : null}
            {order.estimated_delivery ? <Text style={styles.trkStatusEta}>{order.estimated_delivery}</Text> : null}
            <View style={{ marginTop: 14 }}>
              <TrackingStepper order={order} styles={styles} large />
            </View>
          </View>

          {/* Prochaine étape (état réel) */}
          {(() => {
            const next = nextStep(order, state);
            return next ? (
              <View style={styles.nextStep}>
                <View style={styles.nextStepIcon}><Ionicons name={next.icon} size={17} color="#FFFFFF" /></View>
                <View style={{ flex: 1, gap: 2 }}>
                  <Text style={styles.nextStepTitle}>{next.title}</Text>
                  <Text style={styles.trkMeta}>{next.text}</Text>
                </View>
              </View>
            ) : null;
          })()}

          {/* Retrait : QR Code à présenter */}
          {order.is_pickup && state !== "cancelled" && state !== "pending_payment" ? (
            <PickupTicket orderId={order.id} styles={styles} />
          ) : null}

          {/* Expéditions par boutique (livraison) : suivi, QR de remise */}
          {state !== "cancelled" && state !== "pending_payment" ? <ShipmentsSection orderId={order.id} styles={styles} /> : null}

          {/* Annulation (avant préparation) */}
          {order.can_cancel ? (
            <View style={styles.cancelBox}>
              <Text style={styles.trkMeta}>Vous pouvez annuler tant que la boutique n'a pas commencé la préparation. Paiement par Wallet : remboursement immédiat.</Text>
              <Pressable accessibilityRole="button" disabled={receiptBusy} onPress={() => onCancel?.(order.id)} style={styles.cancelBtn}>
                <Text style={styles.cancelBtnText}>Annuler la commande</Text>
              </Pressable>
            </View>
          ) : null}
          {/* Réception & avis */}
          {order.can_confirm_receipt ? (
            <View style={styles.receiptBox}>
              <Text style={styles.trkSectionTitle}>Avez-vous reçu votre commande ?</Text>
              <Text style={styles.trkMeta}>Confirmez la réception une fois le colis en main et vérifié. La commande sera clôturée et vous pourrez donner votre avis.</Text>
              <Pressable accessibilityRole="button" disabled={receiptBusy} onPress={() => onConfirmReceipt?.(order.id)} style={styles.receiptBtn}>
                {receiptBusy ? <ActivityIndicator color={styles._inkText} /> : <Text style={styles.receiptBtnText}>J'ai reçu ma commande</Text>}
              </Pressable>
            </View>
          ) : null}
          {order.received && (order.reviewable_items?.length ?? 0) > 0 ? (
            <View style={styles.receiptBox}>
              <Text style={styles.trkSectionTitle}>{order.reviewable_items?.every((i) => i.reviewed) ? "Merci pour votre avis" : "Donnez votre avis"}</Text>
              <Text style={styles.trkMeta}>
                {order.reviewable_items?.every((i) => i.reviewed)
                  ? "Vos avis sont publiés avec la mention « Achat vérifié ». Vous pouvez les modifier."
                  : `${order.reviewable_items?.filter((i) => !i.reviewed).length} article(s) à noter. Seuls les achats réceptionnés peuvent être notés.`}
              </Text>
              <Pressable accessibilityRole="button" onPress={() => onReview?.(order.id)} style={[styles.receiptBtn, order.reviewable_items?.every((i) => i.reviewed) && styles.receiptBtnLight]}>
                <Text style={[styles.receiptBtnText, order.reviewable_items?.every((i) => i.reviewed) && { color: styles._text }]}>
                  {order.reviewable_items?.every((i) => i.reviewed) ? "Modifier mes avis" : "Noter mes articles"}
                </Text>
              </Pressable>
            </View>
          ) : null}
          {/* Livraison / retrait */}
          <View style={styles.trkSection}>
            <Text style={styles.trkSectionTitle}>{order.is_pickup ? "Retrait en boutique" : "Adresse de livraison"}</Text>
            <Text style={styles.trkBody}>
              {order.is_pickup
                ? (order.pickup_point || "Présentez votre QR Code de retrait (ci-dessus) à la boutique. Il est aussi dans Profil › Mes commandes.")
                : (order.delivery_address || "Adresse communiquée à la boutique lors de la commande.")}
            </Text>
            {trackingNumbers.length ? (
              <Text style={styles.trkMeta}>{`Numéro de suivi : ${trackingNumbers.join(", ")}`}</Text>
            ) : null}
          </View>

          {/* Boutiques / expéditeurs */}
          {shops.filter((s) => s.name).length ? (
            <View style={styles.trkSection}>
              <Text style={styles.trkSectionTitle}>{shops.length > 1 ? "Expédié par" : "Boutique"}</Text>
              {shops.filter((s) => s.name).map((shop, i, arr) => (
                <View key={shop.name + i} style={[styles.shopRow, i === arr.length - 1 && { borderBottomWidth: 0 }]}>
                  <View style={styles.shopAvatar}><Text style={styles.shopAvatarText}>{initials(shop.name)}</Text></View>
                  <View style={{ flex: 1, gap: 2 }}>
                    <Text style={styles.shopName} numberOfLines={1}>{shop.name}</Text>
                    <Text style={styles.shopMeta} numberOfLines={1}>
                      {[shopStageLabel(shop.stage, order.is_pickup), shop.phone].filter(Boolean).join(" · ")}
                    </Text>
                  </View>
                  {shop.phone ? (
                    <Pressable accessibilityRole="button" onPress={() => void Linking.openURL(`tel:${String(shop.phone).replace(/\s/g, "")}`)} style={styles.shopBtn}>
                      <Text style={styles.shopBtnText}>Appeler</Text>
                    </Pressable>
                  ) : null}
                  {onOpenBoutique && shop.boutique_id ? (
                    <Pressable accessibilityRole="button" onPress={() => { onClose(); onOpenBoutique(String(shop.boutique_id)); }} style={[styles.shopBtn, styles.shopBtnDark]}>
                      <Text style={[styles.shopBtnText, styles.shopBtnTextDark]}>Boutique</Text>
                    </Pressable>
                  ) : null}
                </View>
              ))}
            </View>
          ) : null}

          {/* Détails de la commande */}
          <View style={styles.trkSection}>
            <Text style={styles.trkSectionTitle}>Détails de la commande</Text>
            <View style={styles.detailHead}>
              <View style={{ flex: 1, gap: 2 }}>
                <Text style={styles.detailRef}>{`#${order.reference || order.id}`}</Text>
                <Text style={styles.trkMeta}>
                  {[shortDate(order.date), count ? `${count} article${count > 1 ? "s" : ""}` : "", orderMoney(order.total, order.currency)].filter(Boolean).join(" · ")}
                </Text>
              </View>
              <Pressable accessibilityRole="button" onPress={() => setShowItems((v) => !v)} hitSlop={6}>
                <Text style={styles.trkLink}>{showItems ? "Masquer" : "Voir les détails"}</Text>
              </Pressable>
            </View>

            {showItems ? (
              <View style={{ gap: 10, marginTop: 6 }}>
                {(order.items ?? []).map((item, i) => (
                  <View key={`${item.product_id}-${i}`} style={styles.itemRow}>
                    {item.photo ? <Image source={{ uri: item.photo }} style={styles.itemThumb} /> : <View style={[styles.itemThumb, styles.orderThumbEmpty]} />}
                    <View style={{ flex: 1, gap: 2 }}>
                      <Text style={styles.itemName} numberOfLines={2}>{item.name}</Text>
                      <Text style={styles.trkMeta} numberOfLines={1}>
                        {[item.size, item.color, `Qté ${item.qty}`].filter(Boolean).join(" · ")}
                      </Text>
                    </View>
                    <Text style={styles.itemPrice}>{orderMoney(item.unit_price * item.qty, order.currency)}</Text>
                  </View>
                ))}
                <View style={styles.sumBox}>
                  <View style={styles.sumRow}><Text style={styles.sumLabel}>Sous-total</Text><Text style={styles.sumValue}>{orderMoney(order.subtotal, order.currency)}</Text></View>
                  <View style={styles.sumRow}>
                    <Text style={styles.sumLabel}>{order.is_pickup ? "Retrait" : "Livraison"}</Text>
                    <Text style={styles.sumValue}>{Number(order.shipping_amount || 0) > 0 ? orderMoney(order.shipping_amount, order.currency) : "Offert"}</Text>
                  </View>
                  {Number(order.discount_amount || 0) > 0 ? (
                    <View style={styles.sumRow}><Text style={styles.sumLabel}>Remise</Text><Text style={[styles.sumValue, { color: SUCCESS }]}>{"− " + orderMoney(order.discount_amount, order.currency)}</Text></View>
                  ) : null}
                  <View style={[styles.sumRow, styles.sumTotalRow]}><Text style={styles.sumTotalLabel}>Total</Text><Text style={styles.sumTotalValue}>{orderMoney(order.total, order.currency)}</Text></View>
                  {order.payment_method ? (
                    <View style={styles.sumRow}>
                      <Text style={styles.sumLabel}>Paiement</Text>
                      <Text style={styles.sumValue}>{order.payment_method + (order.paid ? " · payé" : state === "pending_payment" ? " · en attente" : "")}</Text>
                    </View>
                  ) : null}
                </View>
              </View>
            ) : null}
          </View>

          {/* Facture */}
          <View style={styles.trkSection}>
            <Text style={styles.trkSectionTitle}>{(order.invoices?.length ?? 0) > 1 ? "Factures" : "Facture"}</Text>
            {order.invoices?.length ? (
              order.invoices.map((inv, i, arr) => (
                <View key={inv.number} style={[styles.invoiceRow, i === arr.length - 1 && { borderBottomWidth: 0 }]}>
                  <View style={{ flex: 1, gap: 2 }}>
                    <Text style={styles.invoiceNumber}>{inv.number}</Text>
                    <Text style={styles.trkMeta} numberOfLines={1}>
                      {[inv.boutique, shortDate(inv.issued_at), orderMoney(inv.total, inv.currency)].filter(Boolean).join(" · ")}
                    </Text>
                  </View>
                  {inv.pdf_url ? (
                    <Pressable accessibilityRole="button" onPress={() => void openInvoicePdf(inv.pdf_url)} style={styles.shopBtn}>
                      <Text style={styles.shopBtnText}>PDF</Text>
                    </Pressable>
                  ) : null}
                  <Pressable accessibilityRole="button" disabled={invoiceBusy} onPress={() => onOpenInvoice?.(order.id, inv.boutique)} style={[styles.shopBtn, styles.shopBtnDark]}>
                    {invoiceBusy ? <ActivityIndicator size="small" color={styles._inkText} /> : <Text style={[styles.shopBtnText, styles.shopBtnTextDark]}>Voir</Text>}
                  </Pressable>
                </View>
              ))
            ) : (
              <Text style={styles.trkMeta}>
                {state === "cancelled" ? "Aucune facture pour une commande annulée." : "Votre facture sera émise par la boutique à l'expédition. Vous serez notifié dès qu'elle sera disponible."}
              </Text>
            )}
          </View>

          {/* Historique */}
          <View style={styles.trkSection}>
            <Text style={styles.trkSectionTitle}>Historique</Text>
            {[
              ...(order.date ? [{ code: "created", label: "Commande passée", boutique: "", note: "", carrier: "", tracking_number: "", date: order.date }] : []),
              ...(order.history ?? []),
            ]
              .slice()
              .reverse()
              .map((ev, i, arr) => (
                <View key={`${ev.code}-${ev.date}-${i}`} style={styles.histRow}>
                  <View style={styles.histRail}>
                    <View style={[styles.histDot, i === 0 && styles.histDotCurrent]} />
                    {i < arr.length - 1 ? <View style={styles.histLine} /> : null}
                  </View>
                  <View style={{ flex: 1, gap: 2, paddingBottom: 12 }}>
                    <Text style={[styles.histLabel, i === 0 && { fontWeight: "900" }]}>
                      {ev.label + (ev.boutique && shops.length > 1 ? ` · ${ev.boutique}` : "")}
                    </Text>
                    {ev.carrier || ev.tracking_number ? (
                      <Text style={styles.trkMeta}>{[ev.carrier, ev.tracking_number ? `Suivi ${ev.tracking_number}` : ""].filter(Boolean).join(" · ")}</Text>
                    ) : null}
                    {ev.note && ev.code !== "invoiced" ? <Text style={styles.trkMeta}>{ev.note}</Text> : null}
                    {ev.code === "invoiced" && ev.note ? <Text style={styles.trkMeta}>{ev.note}</Text> : null}
                    <Text style={styles.histDate}>{relativeDateTime(ev.date)}</Text>
                  </View>
                </View>
              ))}
          </View>
          {state === "pending_payment" ? (
            <View style={styles.trkNotice}>
              <Text style={styles.trkNoticeText}>Votre commande est réservée. Finalisez le paiement depuis votre panier pour que la boutique commence la préparation.</Text>
            </View>
          ) : null}
        </ScrollView>
      </View>
    </Modal>
  );
}

function StatusChip({ ok, label, styles }: { ok: boolean; label: string; styles: any }) {
  return (
    <View style={[styles.statusChip, { backgroundColor: ok ? "rgba(34,197,94,0.14)" : "rgba(234,179,8,0.14)" }]}>
      <Ionicons name={ok ? "checkmark-circle" : "alert-circle"} size={11} color={ok ? "#15803D" : "#B45309"} />
      <Text style={[styles.statusChipText, { color: ok ? "#15803D" : "#B45309" }]}>{label}</Text>
    </View>
  );
}

function PhotoButton({ icon, label, loading, danger, onPress, styles }: {
  icon: IconName; label: string; loading?: boolean; danger?: boolean; onPress: () => void; styles: any;
}) {
  return (
    <Pressable onPress={onPress} style={[styles.photoBtn, danger && styles.photoBtnDanger]} disabled={loading}>
      {loading
        ? <ActivityIndicator size="small" color={danger ? "#B91C1C" : "#C8441A"} />
        : <Ionicons name={icon} size={16} color={danger ? "#B91C1C" : "#C8441A"} />}
      <Text style={[styles.photoBtnText, danger && styles.photoBtnTextDanger]}>{label}</Text>
    </Pressable>
  );
}

function IdentityRow({ icon, label, ok, styles }: { icon: IconName; label: string; ok: boolean; styles: any }) {
  return (
    <View style={styles.identityRow}>
      <Ionicons name={icon} size={14} color={ok ? "#15803D" : "#747485"} />
      <Text style={styles.identityLabel}>{label}</Text>
      <Ionicons name={ok ? "checkmark-circle" : "ellipse-outline"} size={14} color={ok ? "#15803D" : "#747485"} />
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
      <Ionicons name={icon} size={12} color={ok ? "#15803D" : "#B45309"} />
      <Text style={[styles.infoPillText, { color: ok ? "#15803D" : "#B45309" }]}>{label}</Text>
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
        trackColor={{ false: "rgba(255,255,255,0.12)", true: "#C8441A" }}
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
      <Ionicons name={icon} size={14} color={danger ? "#B91C1C" : styles._muted} />
      <Text style={[styles.legalLabel, danger && { color: "#B91C1C" }]}>{label}</Text>
      <Ionicons name="chevron-forward" size={14} color={danger ? "#B91C1C" : styles._muted} />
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
  const { sessionId, biometricAvailable, biometricEnabled, enableBiometric, disableBiometric } = useAuth();
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);

  const insets = useSafeAreaInsets();
  const [activeTab, setActiveTab] = useState<TabKey>("overview");
  const [data, setData] = useState<ProfileResponse>({});
  const [draft, setDraft] = useState<Draft>(initialDraft());
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [message, setMessage] = useState<{ type: "ok" | "err"; text: string } | null>(null);
  const [pushEnabled, setPushEnabled] = useState(true);
  const [lowDataMode, setLowDataMode] = useState(false);
  const [biometricPref, setBiometricPref] = useState(biometricEnabled);
  const [biometricBusy, setBiometricBusy] = useState(false);
  const favoritesCtx = useFavorites();
  const favoritesSignature = useRef<number | null>(null);
  useEffect(() => {
    // Un favori ajouté ou retiré ailleurs dans l'app → la liste du profil se met à jour
    if (favoritesSignature.current !== null && favoritesSignature.current !== favoritesCtx.count) void loadProfile();
    favoritesSignature.current = favoritesCtx.count;
  }, [favoritesCtx.count]);
  useEffect(() => { setBiometricPref(biometricEnabled); }, [biometricEnabled]);
  const [preferredCurrency, setPreferredCurrency] = useState("CDF");
  const [preferredLanguage, setPreferredLanguage] = useState<LanguageCode>("fr");
  const [privacyMode, setPrivacyMode] = useState(false);
  const [photoBusy, setPhotoBusy] = useState(false);
  const [localPhoto, setLocalPhoto] = useState<string | null>(null);
  const [flashNotice, setFlashNotice] = useState<string | null>(null);
  const [detailPanel, setDetailPanel] = useState<DetailPanel | null>(null);
  const [phoneVerifyOpen, setPhoneVerifyOpen] = useState(false);
  const [phoneVerifyStep, setPhoneVerifyStep] = useState<"phone" | "code">("phone");
  const [phoneVerifyPhone, setPhoneVerifyPhone] = useState("");
  const [phoneVerifyCode, setPhoneVerifyCode] = useState("");
  const [phoneVerifyBusy, setPhoneVerifyBusy] = useState(false);
  const trackingSignatureRef = useRef<string>("");
  const [trackingOrderId, setTrackingOrderId] = useState<string | null>(null);
  const [lastSyncAt, setLastSyncAt] = useState<number | undefined>(undefined);
  const [ordersOpen, setOrdersOpen] = useState(false);
  const [ordersFilter, setOrdersFilter] = useState<"active" | "done" | "all">("active");
  const [loyaltyOpen, setLoyaltyOpen] = useState(false);
  const [affiliate, setAffiliate] = useState<AffiliateWalletDashboard | null>(null);
  const [referralBusy, setReferralBusy] = useState(false);
  const [walletOpen, setWalletOpen] = useState(false);
  const [invoiceView, setInvoiceView] = useState<{ number: string; html: string; total?: number; currency?: string; payment_id?: string } | null>(null);
  const [invoiceBusy, setInvoiceBusy] = useState(false);
  const [receiptBusy, setReceiptBusy] = useState(false);
  const [reviewOrderId, setReviewOrderId] = useState<string | null>(null);

  // ─── Derived values ──────────────────────────────────────────────────────

  const currentUser: ProfileUser = data.user ?? {};
  const stats: ProfileStats = data.stats ?? {};
  const security: ProfileSecurity = data.security ?? {};
  const addresses: ProfileAddress[] = data.addresses ?? [];
  const reminders = data.reminders ?? [];

  const name = clean(currentUser.name) || displayName || "Client";
  const photo = clean(currentUser.avatar);
  const photoUri = localPhoto === "" ? (avatarUri || CLIENT_FALLBACK_AVATAR) : (localPhoto || (photo ? resolvePhotoUri(photo) : (avatarUri || CLIENT_FALLBACK_AVATAR)));

  const trust = kycOk(currentUser.kyc_status);
  const identity = kycLabel(currentUser.kyc_status);

  const vipTarget = Number(stats.vip_target || 1500);
  const vipPoints = Number(stats.vip_points || 0);
  const vipProgress = Math.min(100, Math.round((vipPoints / vipTarget) * 100));

  const allTrackingOrders = data.tracking_orders ?? [];
  const activeTrackingOrders = allTrackingOrders.filter(isOrderActive);
  const primaryTrackingOrder = activeTrackingOrders[0] ?? null;
  const openedTrackingOrder = trackingOrderId ? allTrackingOrders.find((o) => o.id === trackingOrderId) ?? null : null;
  const filteredOrders = ordersFilter === "active"
    ? activeTrackingOrders
    : ordersFilter === "done"
      ? allTrackingOrders.filter((o) => !isOrderActive(o))
      : allTrackingOrders;
  const loyaltyShops = data.loyalty_shops ?? [];
  const loyaltyPointsTotal = Number(data.stats?.loyalty_points_total ?? loyaltyShops.reduce((sum, s) => sum + Number(s.points || 0), 0));
  const activityFeed = data.activity_feed ?? [];
  const affiliateStats = affiliate?.stats;
  const affiliateWallet = affiliate?.wallets?.find((w) => w.currency === "CDF") || affiliate?.wallets?.[0];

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

  // Profil gardé sur le téléphone : affiché tout de suite à l'ouverture, puis mis à jour par le serveur.
  const profileCacheKey = `profile.full.${String(sessionId || "anon").slice(-16)}`;
  async function loadProfile() {
    setLoading(true);
    if (!data.user) {
      const cached = await peekApiCache<ProfileResponse>(profileCacheKey, 7 * 24 * 3600 * 1000);
      if (cached?.user) { setData(cached); setDraft(initialDraft(cached.user)); }
    }
    try {
      const res = await apiGetJson<ProfileResponse>(endpoints.profile.getProfile.path, { sessionId, timeoutMs: 10000, cacheKey: profileCacheKey });
      if (res.ok && res.data) {
        setData(res.data);
        setLastSyncAt(Date.now());
        setDraft(initialDraft(res.data.user));
        // La biométrie dépend de l'appareil : l'état local (empreinte enregistrée) fait foi.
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

  // Suivi en direct : toutes les 8 s quand une commande est ouverte, sinon toutes les 20 s.
  useEffect(() => {
    const interval = setInterval(loadProfile, trackingOrderId ? 8_000 : 20_000);
    return () => clearInterval(interval);
  }, [trackingOrderId]);

  useEffect(() => {
    const sig = activeTrackingOrders.map((o) => `${o.id}:${o.state ?? o.status}`).join("|");
    if (sig && sig !== trackingSignatureRef.current) {
      const previous = trackingSignatureRef.current;
      trackingSignatureRef.current = sig;
      // Pas de rafale au premier chargement : on notifie seulement les changements de statut
      if (!previous) return;
      const before = new Set(previous.split("|"));
      activeTrackingOrders.forEach((o) => {
        if (!before.has(`${o.id}:${o.state ?? o.status}`) && o.next_action) {
          pushSystemNotification?.({ title: `Commande #${o.reference || o.id} · ${o.status_label || "mise à jour"}`, body: o.next_action });
        }
      });
    }
  }, [activeTrackingOrders]);

  async function loadAffiliate() {
    if (!sessionId) return;
    const res = await fetchAffiliateWallet({ sessionId, timeoutMs: 9000 });
    if (res.ok && res.data?.success) setAffiliate(res.data);
  }

  useEffect(() => { void loadAffiliate(); }, [sessionId]);

  async function inviteFriend() {
    if (referralBusy) return;
    let link = affiliate?.affiliate?.share_url || "";
    if (!link) {
      setReferralBusy(true);
      const res = await activateAffiliate({ sessionId, timeoutMs: 9000 });
      setReferralBusy(false);
      if (!res.ok || !res.data?.success) {
        setFlashNotice((res.ok ? res.data?.error : res.error) || "Parrainage indisponible pour le moment.");
        return;
      }
      setAffiliate(res.data);
      link = res.data.affiliate?.share_url || "";
      if (!link) {
        await loadAffiliate();
        setFlashNotice("Votre lien de parrainage est prêt.");
        return;
      }
    }
    try {
      await Share.share({ title: "Rejoignez Nourú", message: `Je vous invite sur Nourú : ${link}`, url: link });
    } catch (_) {
      // partage annulé
    }
  }

  async function openInvoice(orderId: string, boutique: string) {
    if (invoiceBusy) return;
    setInvoiceBusy(true);
    const res = await apiPostJson<{ success?: boolean; error?: string; invoice?: { number: string; html: string; total?: number; currency?: string; payment_id?: string } }>(
      endpoints.products.mobileOrders.path,
      { action: "shop_invoice", payment_id: orderId, boutique },
      { sessionId, timeoutMs: 12000 }
    );
    setInvoiceBusy(false);
    if (res.ok && res.data?.success && res.data.invoice?.html) {
      setInvoiceView(res.data.invoice);
    } else {
      setFlashNotice((res.ok ? res.data?.error : res.error) || "Facture indisponible pour le moment.");
    }
  }

  function confirmReceipt(orderId: string) {
    Alert.alert("Confirmer la réception", `Avez-vous bien reçu la commande #${orderId} et vérifié vos articles ?`, [
      { text: "Pas encore", style: "cancel" },
      {
        text: "Oui, je l'ai reçue",
        onPress: async () => {
          setReceiptBusy(true);
          const res = await apiPostJson<{ success?: boolean; error?: string }>(
            endpoints.products.mobileOrders.path,
            { action: "confirm_receipt", payment_id: orderId },
            { sessionId, timeoutMs: 12000 }
          );
          setReceiptBusy(false);
          if (res.ok && res.data?.success) {
            setFlashNotice("Réception confirmée. Merci !");
            await loadProfile();
            setReviewOrderId(orderId);
          } else {
            setFlashNotice((res.ok ? res.data?.error : res.error) || "Confirmation impossible.");
          }
        },
      },
    ]);
  }

  async function shareInvoice() {    if (!invoiceView) return;
    try {
      await Share.share({
        title: `Facture ${invoiceView.number}`,
        message: `Facture ${invoiceView.number} · Commande #${invoiceView.payment_id ?? ""} · ${orderMoney(Number(invoiceView.total || 0), invoiceView.currency)}`,
      });
    } catch (_) {
      // partage annulé
    }
  }

  function openOrders(filter: "active" | "done" | "all" = "active") {
    setOrdersFilter(filter);
    setOrdersOpen(true);
  }

  function openTracking(orderId: string) {
    setOrdersOpen(false);
    setTrackingOrderId(orderId);
  }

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
    const orderRef = item.order_id || (detailPanel && (detailPanel.key === "orders" || detailPanel.key === "in_progress") ? item.id : "");
    if (orderRef && allTrackingOrders.some((o) => o.id === orderRef)) {
      setDetailPanel(null);
      setTrackingOrderId(orderRef);
      return;
    }
    // Favori : ouvre la fiche produit
    if (!item.product && onOpenProduct && detailPanel?.key === "favorites" && (item.product_id || item.id)) {
      const pid = String(item.product_id || item.id);
      setDetailPanel(null);
      const priceNum = Number(item.amount ?? item.price) || 0;
      const photo = item.image || item.photo ? resolvePhotoUri(String(item.image || item.photo)) : undefined;
      onOpenProduct({
        id: pid,
        product_id: Number(pid),
        name: item.title || item.name || "Produit",
        title: item.title || item.name || "Produit",
        image: photo,
        images: photo ? [photo] : [],
        price: priceNum > 0 ? String(priceNum) : "",
        priceValue: priceNum > 0 ? priceNum : undefined,
        rating: 0,
        ratingCount: 0,
      } as any);
      return;
    }
    if (item.product && onOpenProduct) {
      onOpenProduct(item.product);
    } else if (item.boutique_id && onOpenBoutique) {
      onOpenBoutique(item.boutique_id);
    }
  }

  async function removeFavoriteFromPanel(item: ProfileCollectionItem) {
    const productId = String(item.product_id || item.id);
    const result = await favoritesCtx.remove(productId);
    if (!result.ok) {
      setFlashNotice(result.message || "Impossible de retirer ce favori pour le moment.");
      return;
    }
    // Retiré partout : liste du panneau, compteur « Favoris » de l'aperçu
    setData((prev) => ({
      ...prev,
      stats: { ...prev.stats, favorites: Math.max(0, Number(prev.stats?.favorites || 0) - 1) },
      collections: {
        ...prev.collections,
        favorites: (prev.collections?.favorites ?? []).filter((f) => String(f.product_id || f.id) !== productId),
      },
    }));
    setFlashNotice("Retiré de vos favoris.");
  }

  function baseProfilePayload() {
    return {
      name: draft.name,
      display_name: draft.name,
      date_of_birth: draft.birthday,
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
    if (photoBusy) return;
    setPhotoBusy(true);
    try {
      let result: ImagePicker.ImagePickerResult;
      if (source === "camera") {
        const perm = await ImagePicker.requestCameraPermissionsAsync();
        if (!perm.granted) { Alert.alert("Photo de profil", "Autorisez l'accès à la caméra dans les réglages de l'appareil."); return; }
        result = await ImagePicker.launchCameraAsync({ mediaTypes: ["images"], quality: 0.6, allowsEditing: true, aspect: [1, 1], base64: true });
      } else {
        const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
        if (!perm.granted) { Alert.alert("Photo de profil", "Autorisez l'accès à la galerie dans les réglages de l'appareil."); return; }
        result = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ["images"], quality: 0.6, allowsEditing: true, aspect: [1, 1], base64: true });
      }
      const asset = result.canceled ? null : result.assets?.[0];
      if (!asset) return;
      if (!asset.base64) { Alert.alert("Photo de profil", "Impossible de lire cette image."); return; }
      const mime = asset.mimeType && /^image\//.test(asset.mimeType) ? asset.mimeType : "image/jpeg";
      const res = await apiPostJson<{ success?: boolean; error?: string; photo?: string | null }>(
        endpoints.profile.updateProfile.path,
        { action: "upload_avatar", photo_base64: `data:${mime};base64,${asset.base64}` },
        { sessionId, timeoutMs: 30000 }
      );
      if (res.ok && res.data?.success) {
        // Affichage immédiat de la nouvelle photo, puis rechargement du profil
        setLocalPhoto(res.data.photo ? resolvePhotoUri(res.data.photo) : `data:${mime};base64,${asset.base64}`);
        await loadProfile();
        setFlashNotice("Photo mise à jour.");
      } else {
        Alert.alert("Photo de profil", (res.ok ? res.data?.error : res.error) || "La photo n'a pas pu être enregistrée.");
      }
    } catch (_) {
      Alert.alert("Photo de profil", "Une erreur est survenue. Réessayez.");
    } finally {
      setPhotoBusy(false);
    }
  }

  async function removeProfilePhoto() {
    if (photoBusy) return;
    setPhotoBusy(true);
    try {
      const res = await apiPostJson<{ success?: boolean; error?: string }>(
        endpoints.profile.updateProfile.path,
        { action: "remove_avatar" },
        { sessionId }
      );
      if (res.ok && res.data?.success) {
        setLocalPhoto("");
        await loadProfile();
        setFlashNotice("Photo supprimée.");
      } else {
        Alert.alert("Photo de profil", (res.ok ? res.data?.error : res.error) || "La photo n'a pas pu être supprimée.");
      }
    } catch (_) {
      Alert.alert("Photo de profil", "Une erreur est survenue. Réessayez.");
    } finally {
      setPhotoBusy(false);
    }
  }

  function openPhotoMenu() {
    Alert.alert("Photo de profil", undefined, [
      { text: "Prendre une photo", onPress: () => void uploadProfilePhoto("camera") },
      { text: "Choisir dans la galerie", onPress: () => void uploadProfilePhoto("library") },
      ...(photo || localPhoto ? [{ text: "Supprimer la photo", style: "destructive" as const, onPress: () => void removeProfilePhoto() }] : []),
      { text: "Annuler", style: "cancel" as const },
    ]);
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
    if (biometricBusy) return;
    if (val && !biometricAvailable) {
      setFlashNotice("Aucune empreinte ou reconnaissance faciale n'est configurée sur ce téléphone.");
      return;
    }
    setBiometricBusy(true);
    // 1. Vérification par le téléphone (empreinte / visage), 2. enregistrement de la préférence
    const local = val ? await enableBiometric() : await disableBiometric();
    if (!local.ok) {
      setBiometricBusy(false);
      setBiometricPref(!val);
      setFlashNotice(local.error || "Biométrie indisponible.");
      return;
    }
    setBiometricPref(val);
    try {
      await apiPostJson<{ success?: boolean }>(endpoints.profile.updateProfile.path, { action: "update_biometric", enabled: val }, { sessionId, timeoutMs: 8000 });
    } catch (_) {
      // la préférence locale reste appliquée
    }
    setBiometricBusy(false);
    setFlashNotice(val ? "Connexion par empreinte activée." : "Connexion par empreinte désactivée.");
  }

  function cancelOrder(orderId: string) {
    Alert.alert(
      "Annuler la commande",
      `Voulez-vous vraiment annuler la commande #${orderId} ? Les articles seront remis en vente et, si vous avez déjà payé, vous serez remboursé.`,
      [
        { text: "Garder ma commande", style: "cancel" },
        {
          text: "Annuler la commande",
          style: "destructive",
          onPress: async () => {
            setReceiptBusy(true);
            const res = await apiPostJson<{ success?: boolean; error?: string; message?: string }>(
              endpoints.products.mobileOrders.path,
              { action: "cancel_order", payment_id: orderId },
              { sessionId, timeoutMs: 15000 }
            );
            setReceiptBusy(false);
            if (res.ok && res.data?.success) {
              setFlashNotice(res.data.message || "Commande annulée.");
              await loadProfile();
            } else {
              setFlashNotice((res.ok ? res.data?.error : res.error) || "Annulation impossible.");
            }
          },
        },
      ]
    );
  }

  // ─── Stat cards ──────────────────────────────────────────────────────────

  // Aperçu rapide : 4 chiffres, sans icônes. « Commandes » ouvre toutes les commandes (onglets En cours / Terminées / Toutes).
  const quickStats: Array<{ label: string; value: string; onPress: () => void }> = [
    {
      label: "Commandes",
      value: String(allTrackingOrders.length || stats.orders || 0),
      onPress: () => (allTrackingOrders.length ? openOrders("all") : setDetailPanel({ key: "orders", title: "Commandes", value: "", hint: "Toutes vos commandes" })),
    },
    {
      label: "En cours",
      value: String(activeTrackingOrders.length || stats.in_progress_orders || 0),
      onPress: () => (allTrackingOrders.length ? openOrders("active") : setDetailPanel({ key: "in_progress", title: "En cours", value: "", hint: "Commandes en cours de traitement" })),
    },
    {
      label: "Favoris",
      value: String(stats.favorites || 0),
      onPress: () => setDetailPanel({ key: "favorites", title: "Favoris", value: String(stats.favorites || 0), hint: "Vos produits favoris" }),
    },
    {
      label: "Coupons",
      value: String(stats.coupons_available || 0),
      onPress: () => setDetailPanel({ key: "coupons", title: "Coupons", value: String(stats.coupons_available || 0), hint: "Coupons disponibles" }),
    },
  ];

  const collectionItems: ProfileCollectionItem[] = detailPanel
    ? (data.collections?.[detailPanel.key] ?? [])
    : [];

  // ─── Loading state ────────────────────────────────────────────────────────

  if (loading && !data.user) {
    return (
      <View style={styles.container}>
        <SkeletonPage cards={3} />
      </View>
    );
  }

  // ─── Render ───────────────────────────────────────────────────────────────

  return (
    <View style={styles.container}>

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
                {collectionItems.map((item, __k) => (
                  <Pressable key={`${item.id}-${__k}`} onPress={() => openCollectionItem(item)} style={styles.collectionRow}>
                    {item.photo || item.image ? (
                      <Image source={{ uri: resolvePhotoUri(String(item.photo || item.image)) }} style={styles.collectionThumb} />
                    ) : (
                      <View style={[styles.collectionThumb, { backgroundColor: "rgba(200,68,26,0.10)", alignItems: "center", justifyContent: "center" }]}>
                        <Ionicons name="image-outline" size={18} color={ACCENT} />
                      </View>
                    )}
                    <View style={{ flex: 1, gap: 2 }}>
                      <Text style={styles.collectionName} numberOfLines={2}>{item.name || item.title || "Article"}</Text>
                      {item.subtitle ? <Text style={styles.modalHint} numberOfLines={1}>{item.subtitle}</Text> : null}
                      {item.price || item.amount ? <Text style={styles.collectionPrice}>{money(item.price || item.amount)}</Text> : null}
                    </View>
                    {detailPanel?.key === "favorites" ? (
                      <Pressable
                        accessibilityRole="button"
                        accessibilityLabel="Retirer des favoris"
                        onPress={() => void removeFavoriteFromPanel(item)}
                        hitSlop={8}
                        style={styles.favRemoveBtn}
                      >
                        <Text style={styles.favRemoveTxt}>Retirer</Text>
                      </Pressable>
                    ) : (
                      <Ionicons name="chevron-forward" size={14} color={styles._muted} />
                    )}
                  </Pressable>
                ))}
              </ScrollView>
            )}
          </View>
        </View>
      </Modal>

      {/* Mes commandes */}
      <Modal visible={ordersOpen} animationType="slide" transparent onRequestClose={() => setOrdersOpen(false)}>
        <View style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { maxHeight: "88%" }]}>
            <View style={styles.modalHandle} />
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>Mes commandes</Text>
              <Pressable onPress={() => setOrdersOpen(false)} style={styles.modalClose}>
                <Ionicons name="close" size={18} color={styles._text} />
              </Pressable>
            </View>
            <View style={styles.segment}>
              {([
                ["active", `En cours (${activeTrackingOrders.length})`],
                ["done", "Terminées"],
                ["all", "Toutes"],
              ] as const).map(([key, label]) => (
                <Pressable
                  key={key}
                  accessibilityRole="tab"
                  accessibilityState={{ selected: ordersFilter === key }}
                  onPress={() => setOrdersFilter(key)}
                  style={[styles.segmentItem, ordersFilter === key && styles.segmentItemActive]}
                >
                  <Text style={[styles.segmentText, ordersFilter === key && styles.segmentTextActive]}>{label}</Text>
                </Pressable>
              ))}
            </View>
            {filteredOrders.length === 0 ? (
              <Text style={styles.emptyText}>
                {ordersFilter === "active" ? "Aucune commande en cours." : ordersFilter === "done" ? "Aucune commande terminée pour le moment." : "Vous n'avez pas encore passé de commande."}
              </Text>
            ) : (
              <ScrollView contentContainerStyle={{ paddingBottom: 24 }} showsVerticalScrollIndicator={false}>
                <View style={styles.accountSection}>
                  {filteredOrders.map((o, i) => (
                    <OrderRow key={`${o.id}-${i}`} order={o} styles={styles} onPress={() => openTracking(o.id)} last={i === filteredOrders.length - 1} />
                  ))}
                </View>
              </ScrollView>
            )}
          </View>
        </View>
      </Modal>

      {/* Fidélité par boutique */}
      <Modal visible={loyaltyOpen} animationType="slide" transparent onRequestClose={() => setLoyaltyOpen(false)}>
        <View style={styles.modalOverlay}>
          <View style={styles.modalSheet}>
            <View style={styles.modalHandle} />
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>Mes points fidélité</Text>
              <Pressable onPress={() => setLoyaltyOpen(false)} style={styles.modalClose}>
                <Ionicons name="close" size={18} color={styles._text} />
              </Pressable>
            </View>
            <Text style={styles.modalHint}>
              Chaque boutique a son propre programme. Vos points sont utilisables au paiement, dans la boutique qui les a attribués.
            </Text>
            {loyaltyShops.length === 0 ? (
              <Text style={styles.emptyText}>Aucun point pour le moment. Achetez dans une boutique qui propose un programme de fidélité pour en cumuler.</Text>
            ) : (
              <ScrollView contentContainerStyle={{ paddingBottom: 24 }} showsVerticalScrollIndicator={false}>
                <View style={styles.accountSection}>
                  {loyaltyShops.map((shop, i) => (
                    <Pressable
                      key={shop.boutique_id + "-" + i}
                      accessibilityRole="button"
                      onPress={() => { if (onOpenBoutique && shop.boutique_id) { setLoyaltyOpen(false); onOpenBoutique(String(shop.boutique_id)); } }}
                      style={[styles.orderRow, i === loyaltyShops.length - 1 && styles.orderRowLast]}
                    >
                      {shop.logo ? (
                        <Image source={{ uri: shop.logo }} style={styles.shopLogo} />
                      ) : (
                        <View style={styles.shopAvatar}><Text style={styles.shopAvatarText}>{initials(shop.name)}</Text></View>
                      )}
                      <View style={{ flex: 1, gap: 2 }}>
                        <Text style={styles.orderRowTitle} numberOfLines={1}>{shop.name}</Text>
                        <Text style={styles.orderRowMeta}>{`Valeur ≈ ${orderMoney(shop.value, "CDF")} de remise`}</Text>
                      </View>
                      <Text style={styles.orderRowAmount}>{`${Number(shop.points).toLocaleString("fr-FR")} pts`}</Text>
                    </Pressable>
                  ))}
                </View>
              </ScrollView>
            )}
          </View>
        </View>
      </Modal>

      {/* Wallet & affiliation (panneau existant, ouvert à la demande) */}
      <Modal visible={walletOpen} animationType="slide" transparent onRequestClose={() => setWalletOpen(false)}>
        <View style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { maxHeight: "90%" }]}>
            <View style={styles.modalHandle} />
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>Wallet & affiliation</Text>
              <Pressable onPress={() => setWalletOpen(false)} style={styles.modalClose}>
                <Ionicons name="close" size={18} color={styles._text} />
              </Pressable>
            </View>
            <ScrollView contentContainerStyle={{ paddingBottom: 24 }} showsVerticalScrollIndicator={false}>
              <AffiliateWalletPanel />
            </ScrollView>
          </View>
        </View>
      </Modal>

      {/* Suivi détaillé d'une commande */}
      <OrderTrackingSheet order={openedTrackingOrder} updatedAt={lastSyncAt} styles={styles} onClose={() => setTrackingOrderId(null)} onOpenBoutique={onOpenBoutique} onOpenInvoice={(id, shop) => void openInvoice(id, shop)} invoiceBusy={invoiceBusy} onConfirmReceipt={confirmReceipt} onCancel={cancelOrder} onReview={(id) => setReviewOrderId(id)} receiptBusy={receiptBusy} />
      <OrderReviewSheet orderId={reviewOrderId} onClose={() => setReviewOrderId(null)} onDone={() => void loadProfile()} />

      {/* Facture */}
      <Modal visible={!!invoiceView} animationType="slide" onRequestClose={() => setInvoiceView(null)} statusBarTranslucent navigationBarTranslucent>
        <View style={[styles.trkScreen, { paddingTop: insets.top, paddingBottom: insets.bottom }]}>
          <View style={styles.trkTopBar}>
            <Pressable accessibilityRole="button" accessibilityLabel="Fermer la facture" onPress={() => setInvoiceView(null)} style={styles.trkBack} hitSlop={8}>
              <Text style={styles.trkBackText}>‹</Text>
            </Pressable>
            <Text style={styles.trkTopTitle} numberOfLines={1}>{invoiceView ? `Facture ${invoiceView.number}` : "Facture"}</Text>
            <Pressable accessibilityRole="button" onPress={() => void shareInvoice()} style={styles.trkShare} hitSlop={8}>
              <Text style={styles.trkShareText}>Partager</Text>
            </Pressable>
          </View>
          {invoiceView ? <WebView originWhitelist={["*"]} source={{ html: invoiceView.html }} style={{ flex: 1, backgroundColor: "#FFFFFF" }} /> : null}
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
        refreshControl={<RefreshControl refreshing={loading} onRefresh={loadProfile} tintColor="#C8441A" />}
      >
        {/* En-tête compact */}
        <View style={styles.profileHead}>
          <Pressable accessibilityRole="button" accessibilityLabel="Changer la photo" onPress={openPhotoMenu} disabled={photoBusy} style={styles.headAvatar}>
            <Image source={{ uri: photoUri }} style={StyleSheet.absoluteFillObject} />
          </Pressable>
          <View style={{ flex: 1, gap: 2 }}>
            <View style={styles.row}>
              <Text style={styles.headName} numberOfLines={1}>{name}</Text>
              {currentUser.email_verified ? <Ionicons name="checkmark-circle" size={15} color={styles._text} /> : null}
            </View>
            <Text style={styles.headMeta} numberOfLines={1}>
              {`Client depuis ${formatMonthYear(currentUser.created_at)} · Niveau ${stats.loyalty_level || "Bronze"}`}
            </Text>
            {clean(currentUser.email) || clean(currentUser.phone) ? (
              <Text style={styles.headMeta} numberOfLines={1}>{clean(currentUser.email) || clean(currentUser.phone)}</Text>
            ) : null}
          </View>
          <Pressable accessibilityRole="button" accessibilityLabel="Notifications" onPress={onOpenNotifications} style={styles.iconBtn}>
            <Ionicons name="notifications-outline" size={17} color={styles._text} />
            {reminders.length > 0 ? (
              <View style={styles.notifBadge}>
                <Text style={styles.notifBadgeText}>{reminders.length}</Text>
              </View>
            ) : null}
          </Pressable>
          <Pressable accessibilityRole="button" accessibilityLabel="Préférences" onPress={() => { setActiveTab("prefs"); setDetailPanel(null); }} style={styles.iconBtn}>
            <Ionicons name="settings-outline" size={17} color={styles._text} />
          </Pressable>
        </View>

        {/* Onglets */}
        <ScrollView horizontal showsHorizontalScrollIndicator={false} style={styles.tabBar} contentContainerStyle={styles.tabBarContent}>
          {TABS.map((tab) => {
            const active = activeTab === tab.key;
            return (
              <Pressable
                key={tab.key}
                accessibilityRole="tab"
                accessibilityState={{ selected: active }}
                onPress={() => { setActiveTab(tab.key); setDetailPanel(null); }}
                style={[styles.tab, active && styles.tabActive]}
              >
                <Ionicons name={tab.icon} size={14} color={active ? styles._inkText : styles._muted} />
                <Text style={[styles.tabLabel, active && styles.tabLabelActive]}>{tab.label}</Text>
              </Pressable>
            );
          })}
        </ScrollView>

        {/* ════════ OVERVIEW TAB ════════ */}
        {activeTab === "overview" && (
          <View style={styles.tabContent}>

            {/* Aperçu rapide */}
            <View style={styles.statStrip}>
              {quickStats.map((s, idx) => (
                <Pressable
                  key={s.label}
                  accessibilityRole="button"
                  accessibilityLabel={`${s.label} : ${s.value}`}
                  onPress={s.onPress}
                  style={({ pressed }) => [styles.statCell, idx > 0 && styles.statCellDivider, pressed && { opacity: 0.6 }]}
                >
                  <Text style={styles.statValue}>{s.value}</Text>
                  <Text style={styles.statLabel} numberOfLines={1}>{s.label}</Text>
                </Pressable>
              ))}
            </View>

            {/* Commandes */}
            <View style={{ gap: 10 }}>
              <View style={styles.sectionHeader}>
                <Text style={styles.sectionTitleLg}>{primaryTrackingOrder ? "Suivi de commande" : "Mes commandes"}</Text>
                {allTrackingOrders.length ? (
                  <Pressable accessibilityRole="button" onPress={() => openOrders("all")} hitSlop={6}>
                    <Text style={styles.seeAll}>Tout voir</Text>
                  </Pressable>
                ) : null}
              </View>
              {primaryTrackingOrder ? (
                <OrderTrackingCard order={primaryTrackingOrder} styles={styles} onOpen={() => openTracking(primaryTrackingOrder.id)} />
              ) : null}
              {allTrackingOrders.filter((o) => o.id !== primaryTrackingOrder?.id).length ? (
                <View style={styles.accountSection}>
                  {allTrackingOrders
                    .filter((o) => o.id !== primaryTrackingOrder?.id)
                    .slice(0, 2)
                    .map((o, i, arr) => (
                      <OrderRow key={o.id} order={o} styles={styles} onPress={() => openTracking(o.id)} last={i === arr.length - 1} />
                    ))}
                </View>
              ) : null}
              {!allTrackingOrders.length ? (
                <View style={styles.emptyCard}>
                  <Text style={styles.emptyCardTitle}>Aucune commande pour le moment</Text>
                  <Text style={styles.emptyCardText}>Dès votre premier achat, vous suivrez ici chaque étape : confirmation, préparation, expédition et livraison.</Text>
                </View>
              ) : null}
            </View>

            {/* Fidélité & parrainage */}
            <View style={styles.rewardCard}>
              <View style={styles.rewardCols}>
                <View style={styles.rewardCol}>
                  <Text style={styles.rewardLabel}>Points fidélité</Text>
                  <Text style={styles.rewardValue}>{loyaltyPointsTotal.toLocaleString("fr-FR")}</Text>
                  <Text style={styles.rewardMeta} numberOfLines={1}>
                    {loyaltyShops.length ? `Dans ${loyaltyShops.length} boutique${loyaltyShops.length > 1 ? "s" : ""}` : "Cumulés à chaque achat"}
                  </Text>
                </View>
                <View style={[styles.rewardCol, styles.rewardColDivider]}>
                  <Text style={styles.rewardLabel}>Parrainage</Text>
                  <Text style={styles.rewardValue}>{orderMoney(Number(affiliateWallet?.available_balance ?? 0), "CDF")}</Text>
                  <Text style={styles.rewardMeta} numberOfLines={1}>
                    {`${Number(affiliateStats?.sales ?? 0).toLocaleString("fr-FR")} vente${Number(affiliateStats?.sales ?? 0) > 1 ? "s" : ""} · ${Number(affiliateStats?.clicks ?? 0).toLocaleString("fr-FR")} visites`}
                  </Text>
                </View>
              </View>
              <View style={styles.levelRow}>
                <Text style={styles.levelText}>{`Niveau ${stats.loyalty_level || "Bronze"}`}</Text>
                <View style={styles.levelTrack}><View style={[styles.levelFill, { width: `${vipProgress}%` }]} /></View>
                <Text style={styles.levelText}>{nextLevel}</Text>
              </View>
              <View style={styles.rewardActions}>
                <Pressable accessibilityRole="button" onPress={() => setLoyaltyOpen(true)} style={styles.rewardBtn}>
                  <Text style={styles.rewardBtnText}>Mes points</Text>
                </Pressable>
                <Pressable accessibilityRole="button" onPress={() => void inviteFriend()} disabled={referralBusy} style={[styles.rewardBtn, styles.rewardBtnDark]}>
                  {referralBusy
                    ? <ActivityIndicator size="small" color={styles._inkText} />
                    : <Text style={[styles.rewardBtnText, styles.rewardBtnTextDark]}>{affiliate?.affiliate ? "Inviter un ami" : "Activer le parrainage"}</Text>}
                </Pressable>
              </View>
            </View>

            {/* Mon compte */}
            <View style={{ gap: 10 }}>
              <Text style={styles.sectionTitleLg}>Mon compte</Text>
              <View style={styles.accountSection}>
                {([
                  { icon: "person-outline", label: "Informations personnelles", onPress: () => { setActiveTab("infos"); setDetailPanel(null); } },
                  { icon: "location-outline", label: "Adresses", onPress: () => { setActiveTab("address"); setDetailPanel(null); } },
                  { icon: "wallet-outline", label: "Wallet & affiliation", onPress: () => setWalletOpen(true) },
                  { icon: "shield-checkmark-outline", label: "Sécurité & confidentialité", onPress: () => { setActiveTab("security"); setDetailPanel(null); } },
                  { icon: "options-outline", label: "Préférences", onPress: () => { setActiveTab("prefs"); setDetailPanel(null); } },
                ] as Array<{ icon: IconName; label: string; onPress: () => void }>).map((item) => (
                  <Pressable key={item.label} accessibilityRole="button" onPress={item.onPress} style={styles.accountRow}>
                    <Ionicons name={item.icon} size={17} color={styles._text} style={{ marginRight: 12 }} />
                    <Text style={styles.accountLabel}>{item.label}</Text>
                    <Ionicons name="chevron-forward" size={14} color={styles._muted} />
                  </Pressable>
                ))}
                {onLogout ? (
                  <Pressable accessibilityRole="button" onPress={onLogout} style={[styles.accountRow, styles.accountRowLast]}>
                    <Ionicons name="log-out-outline" size={17} color={DANGER} style={{ marginRight: 12 }} />
                    <Text style={[styles.accountLabel, { color: DANGER }]}>Se déconnecter</Text>
                  </Pressable>
                ) : null}
              </View>
            </View>

          </View>
        )}

        {/* ════════ INFOS TAB ════════ */}
        {activeTab === "infos" && (
          <View style={styles.tabContent}>
            <SectionIntro icon="person-outline" title="Informations personnelles" subtitle="Votre nom, vos coordonnées et la vérification du compte." styles={styles} />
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
                  <Text style={{ color: message.type === "ok" ? "#15803D" : "#B91C1C", fontSize: 12 }}>{message.text}</Text>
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
            <SectionIntro icon="location-outline" title="Adresses" subtitle="Livraison et facturation, proposées automatiquement au paiement." styles={styles} />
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
                <Text style={{ color: message.type === "ok" ? "#15803D" : "#B91C1C", fontSize: 12 }}>{message.text}</Text>
              </View>
            ) : null}
            <PrimaryButton label="Enregistrer" loading={saving} onPress={() => saveProfile(false)} styles={styles} />
          </View>
        )}

        {/* ════════ SECURITY TAB ════════ */}
        {activeTab === "security" && (
          <View style={styles.tabContent}>
            <SectionIntro icon="shield-checkmark-outline" title="Sécurité" subtitle="Mot de passe et protection de votre compte." styles={styles} />
            <View style={styles.card}>
              <Text style={styles.cardTitle}>Mot de passe</Text>
              <Field label="Mot de passe actuel" value={draft.old_password} onChangeText={(v) => updateDraft("old_password", v)} secureTextEntry styles={styles} />
              <Field label="Nouveau mot de passe" value={draft.new_password} onChangeText={(v) => updateDraft("new_password", v)} secureTextEntry styles={styles} />
              <Field label="Confirmer le mot de passe" value={draft.confirm_password} onChangeText={(v) => updateDraft("confirm_password", v)} secureTextEntry styles={styles} />
              {message ? (
                <View style={[styles.messageBox, { backgroundColor: message.type === "ok" ? "rgba(34,197,94,0.14)" : "rgba(239,68,68,0.14)" }]}>
                  <Text style={{ color: message.type === "ok" ? "#15803D" : "#B91C1C", fontSize: 12 }}>{message.text}</Text>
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
                {(security.sessions ?? []).map((session, __k) => (
                  <View key={`${session.id}-${__k}`} style={styles.sessionRow}>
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
            <SectionIntro icon="options-outline" title="Préférences" subtitle="Langue, devise, apparence et notifications." styles={styles} />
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
                  {["CDF", "USD"].map((cur) => (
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
                  <Text style={{ color: message.type === "ok" ? "#15803D" : "#B91C1C", fontSize: 12 }}>{message.text}</Text>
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
  // Palette Nourú : fond neutre, encre #141414, accent #C8441A
  const bg = isDark ? "#0F0F0F" : "#FFFFFF";
  const cardBg = isDark ? "#181818" : "#FFFFFF";
  const cardBorder = isDark ? "rgba(255,255,255,0.09)" : "#E5E3DE";
  const text = isDark ? "#F5F5F4" : "#141414";
  const muted = isDark ? "rgba(255,255,255,0.58)" : "#6B6B6B";
  const inputBg = isDark ? "rgba(255,255,255,0.05)" : "#F1F0ED";
  const ink = isDark ? "#F5F5F4" : "#141414";
  const inkText = isDark ? "#141414" : "#FFFFFF";

  return (StyleSheet.create as any)({
    _text: text,
    _muted: muted,
    _cardBg: cardBg,
    _cardBorder: cardBorder,
    _inputBg: inputBg,
    _inkText: inkText,

    container: { flex: 1, backgroundColor: bg },
    scroll: { flex: 1 },
    content: { paddingBottom: 40, gap: 16, paddingHorizontal: 16, paddingTop: 8 },

    flashBanner: { position: "absolute", top: 8, left: 16, right: 16, zIndex: 99, backgroundColor: ink, borderRadius: 10, padding: 10, alignItems: "center" },
    flashText: { color: inkText, fontSize: 12, fontWeight: "700" },

    topBar: { flexDirection: "row", alignItems: "center", paddingTop: 8, paddingBottom: 4 },
    topActions: { flexDirection: "row", alignItems: "center", gap: 8 },
    iconBtn: { width: 38, height: 38, borderRadius: 19, backgroundColor: inputBg, alignItems: "center", justifyContent: "center" },
    notifBadge: { position: "absolute", top: -3, right: -3, minWidth: 16, height: 16, borderRadius: 8, backgroundColor: "#B91C1C", alignItems: "center", justifyContent: "center", paddingHorizontal: 3 },
    notifBadgeText: { color: "#FFFFFF", fontSize: 9, fontWeight: "900" },

    headerCard: { backgroundColor: cardBg, borderRadius: 18, borderWidth: 1, borderColor: cardBorder, alignItems: "center", gap: 10, padding: 16 },
    avatarWrap: { position: "relative", width: 72, height: 72 },
    avatar: { width: 72, height: 72, borderRadius: 36, backgroundColor: inputBg, overflow: "hidden", borderWidth: 2, borderColor: "#C8441A" },
    avatarCameraBtn: { position: "absolute", right: 0, bottom: 0, width: 22, height: 22, borderRadius: 11, backgroundColor: "#C8441A", alignItems: "center", justifyContent: "center", borderWidth: 1.5, borderColor: cardBg },
    row: { flexDirection: "row", alignItems: "center", gap: 6 },
    name: { color: text, fontSize: 17, fontWeight: "900" },
    meta: { color: muted, fontSize: 11 },
    clientSincePill: { alignSelf: "center", paddingHorizontal: 10, paddingVertical: 4, borderRadius: 999, backgroundColor: "rgba(200,68,26,0.15)", borderWidth: 1, borderColor: "rgba(200,68,26,0.25)" },
    clientSinceText: { color: "#C8441A", fontSize: 10, fontWeight: "800" },
    headerInfoRow: { flexDirection: "row", alignItems: "center", flexWrap: "wrap", justifyContent: "center", gap: 8 },
    headerInfoItem: { flexDirection: "row", alignItems: "center", gap: 4 },

    tabBar: { flexGrow: 0 },
    tabBarContent: { gap: 4, padding: 4, borderRadius: 14, backgroundColor: inputBg, borderWidth: 1, borderColor: cardBorder },
    tab: { flexDirection: "row", alignItems: "center", gap: 6, paddingHorizontal: 12, paddingVertical: 8, borderRadius: 10 },
    tabActive: { backgroundColor: ink },
    tabLabel: { color: muted, fontSize: 12.5, fontWeight: "700" },
    tabLabelActive: { color: inkText, fontWeight: "800" },
    sectionIntro: { flexDirection: "row", alignItems: "center", gap: 12, paddingHorizontal: 2 },
    sectionIntroIcon: { width: 36, height: 36, borderRadius: 12, backgroundColor: "rgba(200,68,26,0.1)", alignItems: "center", justifyContent: "center" },
    sectionIntroTitle: { color: text, fontSize: 16, fontWeight: "900", letterSpacing: -0.2 },
    sectionIntroSub: { color: muted, fontSize: 12, lineHeight: 16, marginTop: 1 },
    tabContent: { gap: 14 },

    sectionHeader: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    sectionTitle: { color: text, fontSize: 13, fontWeight: "900" },
    seeAll: { color: text, fontSize: 12, fontWeight: "800", textDecorationLine: "underline" },
    sectionCard: { backgroundColor: cardBg, borderRadius: 14, borderWidth: 1, borderColor: cardBorder, padding: 12, gap: 10 },

    statsScrollContent: { gap: 8, paddingBottom: 2, paddingRight: 4 },
    statBox: { width: 90, paddingHorizontal: 6, paddingVertical: 12, backgroundColor: cardBg, borderRadius: 14, borderWidth: 1, borderColor: cardBorder, alignItems: "center", gap: 4 },
    statValue: { color: text, fontSize: 20, fontWeight: "900", letterSpacing: -0.4 },
    statLabel: { color: muted, fontSize: 11, fontWeight: "600", textAlign: "center" },
    statSeeAll: { color: "#C8441A", fontSize: 9, fontWeight: "800" },

    vipCard: { backgroundColor: cardBg, borderRadius: 14, borderWidth: 1, borderColor: cardBorder, padding: 14, gap: 12 },
    vipRow: { flexDirection: "row", alignItems: "center", gap: 12 },
    vipIconCircle: { width: 44, height: 44, borderRadius: 22, backgroundColor: "rgba(200,68,26,0.18)", alignItems: "center", justifyContent: "center" },
    vipTextBlock: { flex: 1, gap: 2 },
    vipTitle: { color: text, fontSize: 14, fontWeight: "900" },
    vipSubtitle: { color: muted, fontSize: 9.5, lineHeight: 13 },
    vipBenefitsBtn: { paddingHorizontal: 10, paddingVertical: 6, borderRadius: 999, borderWidth: 1, borderColor: "#C8441A" },
    vipBenefitsBtnText: { color: "#C8441A", fontSize: 9.5, fontWeight: "800" },
    vipProgressRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    vipProgressTrack: { flex: 1, height: 7, borderRadius: 999, backgroundColor: isDark ? "rgba(255,255,255,0.10)" : "#EAEAF0", overflow: "hidden" },
    vipProgressFill: { height: 7, borderRadius: 999, backgroundColor: "#C8441A" },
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
    loyaltyProgressFill: { height: 5, borderRadius: 999, backgroundColor: "#C8441A" },
    loyaltyBtn: { paddingVertical: 8, borderRadius: 10, backgroundColor: "rgba(200,68,26,0.15)", alignItems: "center" },
    loyaltyBtnText: { color: "#C8441A", fontSize: 10.5, fontWeight: "800" },
    referralCount: { color: text, fontSize: 18, fontWeight: "900" },
    referralSub: { color: muted, fontSize: 9 },
    referralIconWrap: { width: 40, height: 40, borderRadius: 12, backgroundColor: "rgba(200,68,26,0.14)", alignItems: "center", justifyContent: "center" },

    accountSection: { backgroundColor: cardBg, borderRadius: 14, borderWidth: 1, borderColor: cardBorder, overflow: "hidden" },
    accountRow: { flexDirection: "row", alignItems: "center", paddingVertical: 14, paddingHorizontal: 14, borderBottomWidth: 1, borderBottomColor: cardBorder },
    accountRowLast: { borderBottomWidth: 0 },
    accountIconWrap: { width: 30, height: 30, borderRadius: 9, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(200,68,26,0.14)", marginRight: 12 },
    accountLabel: { flex: 1, color: text, fontSize: 13, fontWeight: "700" },

    trackingCard: { backgroundColor: cardBg, borderRadius: 16, borderWidth: 1, borderColor: cardBorder, padding: 14, gap: 14 },
    trackingHeader: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    trackingRef: { color: text, fontSize: 12, fontWeight: "900" },
    trackingStatusChip: { paddingHorizontal: 8, paddingVertical: 3, borderRadius: 999, backgroundColor: "rgba(200,68,26,0.15)" },
    trackingStatusText: { color: "#C8441A", fontSize: 9.5, fontWeight: "800" },
    trackingProductName: { color: text, fontSize: 11, fontWeight: "700" },
    trackingBoutiqueName: { color: muted, fontSize: 10 },
    trackingProgressRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    trackingProgressTrack: { flex: 1, height: 6, borderRadius: 999, backgroundColor: isDark ? "rgba(255,255,255,0.10)" : "#EAEAF0", overflow: "hidden" },
    trackingProgressFill: { height: 6, borderRadius: 999, backgroundColor: "#C8441A" },
    trackingProgressPct: { color: muted, fontSize: 9 },
    trackingTimeline: { gap: 6 },
    trackingTimelineStep: { flexDirection: "row", alignItems: "center", gap: 8 },
    trackingTimelineDot: { width: 8, height: 8, borderRadius: 4, backgroundColor: isDark ? "rgba(255,255,255,0.20)" : "#DDDDE8" },
    trackingTimelineDotDone: { backgroundColor: "#C8441A" },
    trackingTimelineLabel: { flex: 1, color: muted, fontSize: 10 },
    trackingTimelineLabelDone: { color: text, fontWeight: "700" },
    trackingTimelineDate: { color: muted, fontSize: 9 },
    trackingNextAction: { flexDirection: "row", alignItems: "center", gap: 6 },
    trackingNextActionText: { color: "#C8441A", fontSize: 10.5, fontWeight: "700" },
    trackingETA: { color: muted, fontSize: 9.5 },

    statusChip: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 8, paddingVertical: 4, borderRadius: 99 },
    statusChipText: { fontSize: 10, fontWeight: "700" },

    photoBtnsRow: { flexDirection: "row", gap: 8 },
    photoBtn: { flex: 1, flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 6, paddingVertical: 9, borderRadius: 10, backgroundColor: "rgba(200,68,26,0.12)", borderWidth: 1, borderColor: "rgba(200,68,26,0.25)" },
    photoBtnDanger: { backgroundColor: "rgba(239,68,68,0.10)", borderColor: "rgba(239,68,68,0.25)" },
    photoBtnText: { color: "#C8441A", fontSize: 11, fontWeight: "700" },
    photoBtnTextDanger: { color: "#B91C1C" },

    identitySection: { gap: 10 },
    kycRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    kycLabel: { color: text, fontSize: 12, fontWeight: "800" },
    identityRow: { flexDirection: "row", alignItems: "center", gap: 8, paddingVertical: 6, borderBottomWidth: 1, borderBottomColor: cardBorder },
    identityLabel: { flex: 1, color: text, fontSize: 11.5 },
    verifyPhoneBtn: { marginTop: 4, alignSelf: "flex-start", paddingHorizontal: 12, paddingVertical: 7, borderRadius: 99, backgroundColor: "rgba(200,68,26,0.15)", borderWidth: 1, borderColor: "#C8441A" },
    verifyPhoneBtnText: { color: "#C8441A", fontSize: 11, fontWeight: "800" },

    sessionRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 8, borderBottomWidth: 1, borderBottomColor: cardBorder },
    sessionDevice: { color: text, fontSize: 11, fontWeight: "700" },
    sessionMeta: { color: muted, fontSize: 9.5 },
    currentSessionBadge: { paddingHorizontal: 8, paddingVertical: 3, borderRadius: 99, backgroundColor: "rgba(34,197,94,0.14)" },
    currentSessionText: { color: "#15803D", fontSize: 9.5, fontWeight: "700" },
    revokeBtn: { paddingHorizontal: 8, paddingVertical: 5, borderRadius: 8, backgroundColor: "rgba(239,68,68,0.10)", borderWidth: 1, borderColor: "rgba(239,68,68,0.25)" },
    revokeBtnText: { color: "#B91C1C", fontSize: 9.5, fontWeight: "700" },

    pillsRow: { flexDirection: "row", flexWrap: "wrap", gap: 6 },
    infoPill: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 8, paddingVertical: 4, borderRadius: 99 },
    infoPillText: { fontSize: 10, fontWeight: "700" },

    legalRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 12, borderBottomWidth: 1, borderBottomColor: cardBorder },
    legalLabel: { flex: 1, color: text, fontSize: 11.5, fontWeight: "600" },

    toggleRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 10, borderBottomWidth: 1, borderBottomColor: cardBorder },
    toggleLabel: { flex: 1, color: text, fontSize: 11.5 },

    fieldWrap: { gap: 5 },
    fieldLabel: { color: muted, fontSize: 11, fontWeight: "800", letterSpacing: 0.3, textTransform: "uppercase" },
    fieldInput: { backgroundColor: inputBg, borderRadius: 12, borderWidth: 1, borderColor: cardBorder, color: text, fontSize: 14, paddingHorizontal: 13, paddingVertical: 11 },

    genderRow: { flexDirection: "row", gap: 8, marginTop: 4 },
    genderChip: { paddingHorizontal: 14, paddingVertical: 6, borderRadius: 99, backgroundColor: inputBg, borderWidth: 1, borderColor: cardBorder },
    genderChipActive: { backgroundColor: "rgba(200,68,26,0.15)", borderColor: "#C8441A" },
    genderChipText: { color: muted, fontSize: 11, fontWeight: "700" },
    genderChipTextActive: { color: "#C8441A" },

    langChip: { paddingHorizontal: 12, paddingVertical: 6, borderRadius: 99, backgroundColor: inputBg, borderWidth: 1, borderColor: cardBorder, marginRight: 6 },
    langChipActive: { backgroundColor: "rgba(200,68,26,0.15)", borderColor: "#C8441A" },
    langChipText: { color: muted, fontSize: 11, fontWeight: "700" },
    langChipTextActive: { color: "#C8441A" },

    suggChip: { paddingHorizontal: 10, paddingVertical: 5, borderRadius: 99, backgroundColor: "rgba(200,68,26,0.12)", borderWidth: 1, borderColor: "#C8441A", marginRight: 6 },
    suggChipText: { color: "#C8441A", fontSize: 10.5, fontWeight: "700" },

    card: { backgroundColor: cardBg, borderRadius: 16, borderWidth: 1, borderColor: cardBorder, padding: 16, gap: 14 },
    cardTitle: { color: text, fontSize: 14, fontWeight: "900" },

    messageBox: { padding: 10, borderRadius: 10 },

    primaryBtn: { backgroundColor: ink, borderRadius: 12, paddingVertical: 13, alignItems: "center", justifyContent: "center" },
    primaryBtnText: { color: inkText, fontSize: 13, fontWeight: "900" },

    addressRow: { flexDirection: "row", alignItems: "flex-start", gap: 10, paddingVertical: 8, borderBottomWidth: 1, borderBottomColor: cardBorder },
    addressLabel: { color: text, fontSize: 11.5, fontWeight: "800" },
    addressMeta: { color: muted, fontSize: 10.5 },
    defaultBadge: { paddingHorizontal: 8, paddingVertical: 3, borderRadius: 99, backgroundColor: "rgba(200,68,26,0.14)" },
    defaultBadgeText: { color: "#C8441A", fontSize: 9.5, fontWeight: "700" },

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
    collectionPrice: { color: "#C8441A", fontSize: 11, fontWeight: "800" },

    emptyText: { color: muted, fontSize: 12, textAlign: "center", paddingVertical: 20 },

    // Background decorative arcs
    bgDecor1: { position: "absolute", top: -80, right: -100, width: 320, height: 320, borderRadius: 160, borderWidth: 1.5, borderColor: "rgba(200,68,26,0.08)" },
    bgDecor2: { position: "absolute", top: 10, right: -50, width: 220, height: 220, borderRadius: 110, borderWidth: 1, borderColor: "rgba(200,68,26,0.06)" },
    bgDecor3: { position: "absolute", top: -20, right: 70, width: 160, height: 160, borderRadius: 80, borderWidth: 0.5, borderColor: "rgba(200,68,26,0.04)" },

    // Larger section title
    sectionTitleLg: { color: text, fontSize: 16, fontWeight: "900" },

    // Loyalty card body (icon on right)
    loyaltyCardBody: { flexDirection: "row", alignItems: "flex-start", gap: 8 },

    // Tracking card — new horizontal stepper design
    trackingTopRow: { flexDirection: "row", alignItems: "flex-start", gap: 10 },
    trackingProductThumb: { width: 56, height: 56, borderRadius: 10, backgroundColor: isDark ? "rgba(255,255,255,0.06)" : "#F0F0F8", borderWidth: 1, borderColor: cardBorder, alignItems: "center", justifyContent: "center", overflow: "hidden" },
    trackingDate: { color: muted, fontSize: 9.5, marginTop: 1 },
    trackingStatusPill: { flexDirection: "row", alignItems: "center", gap: 4, marginTop: 3 },
    trackingStatusDot: { width: 6, height: 6, borderRadius: 3, backgroundColor: "#15803D" },
    trackingStatusPillText: { color: "#15803D", fontSize: 9.5, fontWeight: "800" },
    trackingStepperRow: { flexDirection: "row", alignItems: "flex-start", marginTop: 4 },
    trackingStepperItem: { flex: 1, alignItems: "center", gap: 4 },
    trackingStepperLine: { flex: 1, height: 1.5, backgroundColor: isDark ? "rgba(148,163,184,0.20)" : "#DDDDE8", marginTop: 10, alignSelf: "flex-start" },
    trackingStepperLineDone: { backgroundColor: "#C8441A" },
    trackingStepperDot: { width: 22, height: 22, borderRadius: 11, backgroundColor: isDark ? "rgba(148,163,184,0.14)" : "#EAEAF0", alignItems: "center", justifyContent: "center" },
    trackingStepperDotActive: { backgroundColor: "#C8441A" },
    trackingStepperLabel: { color: muted, fontSize: 7.5, fontWeight: "700", textAlign: "center" },
    trackingStepperLabelActive: { color: "#C8441A", fontWeight: "900" },

    // Disconnect button
    disconnectBtn: { flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 8, paddingVertical: 14, borderRadius: 14, borderWidth: 1.5, borderColor: "rgba(239,68,68,0.35)", backgroundColor: "rgba(239,68,68,0.08)", marginTop: 4 },
    disconnectBtnText: { color: "#B91C1C", fontSize: 13, fontWeight: "900" },

    // ── Suivi de commande (carte + écran) ──
    trkHead: { flexDirection: "row", alignItems: "flex-start", gap: 12 },
    trkState: { fontSize: 15, fontWeight: "900" },
    trkHeadline: { color: text, fontSize: 12, lineHeight: 17 },
    trkEta: { color: muted, fontSize: 11 },
    trkThumb: { width: 52, height: 52, borderRadius: 10, backgroundColor: inputBg },
    trkFooter: { flexDirection: "row", alignItems: "center", gap: 10, paddingTop: 10, borderTopWidth: 1, borderTopColor: cardBorder },
    trkFooterText: { flex: 1, color: muted, fontSize: 11, fontWeight: "600" },
    trkLink: { color: text, fontSize: 12, fontWeight: "900", textDecorationLine: "underline" },

    stepper: { flexDirection: "row", alignItems: "flex-start", marginTop: 4 },
    stepCol: { flex: 1, alignItems: "center", gap: 6 },
    stepRail: { width: "100%", height: 16, alignItems: "center", justifyContent: "center" },
    stepHalf: { position: "absolute", top: 7, height: 2, backgroundColor: isDark ? "rgba(255,255,255,0.14)" : "#E5E3DE" },
    stepHalfLeft: { left: 0, right: "50%" },
    stepHalfRight: { left: "50%", right: 0 },
    stepHalfDone: { backgroundColor: ink },
    stepDot: { width: 12, height: 12, borderRadius: 6, borderWidth: 2, borderColor: isDark ? "rgba(255,255,255,0.22)" : "#D6D3CC", backgroundColor: cardBg, alignItems: "center", justifyContent: "center" },
    stepDotLarge: { width: 16, height: 16, borderRadius: 8 },
    stepDotDone: { borderColor: ink, backgroundColor: ink },
    stepDotCurrent: { borderColor: ACCENT, backgroundColor: ACCENT },
    stepDotCancelled: { borderColor: DANGER, backgroundColor: cardBg },
    stepDotCore: { width: 4, height: 4, borderRadius: 2, backgroundColor: inkText },
    stepLabel: { color: muted, fontSize: 10, fontWeight: "600", textAlign: "center" },
    stepLabelDone: { color: text },
    stepLabelCurrent: { color: ACCENT, fontWeight: "900" },

    trkScreen: { flex: 1, backgroundColor: bg },
    trkTopBar: { flexDirection: "row", alignItems: "center", paddingHorizontal: 12, height: 52, borderBottomWidth: 1, borderBottomColor: cardBorder },
    trkBack: { width: 40, height: 40, alignItems: "center", justifyContent: "center" },
    trkBackText: { color: text, fontSize: 30, lineHeight: 32, fontWeight: "400" },
    trkTopTitle: { flex: 1, textAlign: "center", color: text, fontSize: 16, fontWeight: "900" },
    trkScroll: { padding: 16, gap: 14 },
    trkStatusBlock: { backgroundColor: inputBg, borderRadius: 16, padding: 16, gap: 4 },
    trkStatusTitle: { fontSize: 20, fontWeight: "900" },
    trkStatusText: { color: text, fontSize: 13, lineHeight: 19 },
    trkStatusEta: { color: muted, fontSize: 12, marginTop: 2 },
    trkSection: { backgroundColor: cardBg, borderRadius: 16, borderWidth: 1, borderColor: cardBorder, padding: 14, gap: 8 },
    trkSectionTitle: { color: text, fontSize: 14, fontWeight: "900" },
    liveSync: { flexDirection: "row", alignItems: "center", gap: 5, marginTop: 1 },
    liveSyncDot: { width: 6, height: 6, borderRadius: 3, backgroundColor: "#15803D" },
    liveSyncText: { color: muted, fontSize: 10.5, fontWeight: "700" },
    nextStep: { flexDirection: "row", alignItems: "center", gap: 10, borderRadius: 14, padding: 12, backgroundColor: cardBg, borderWidth: 1, borderColor: cardBorder },
    nextStepIcon: { width: 34, height: 34, borderRadius: 17, backgroundColor: ACCENT, alignItems: "center", justifyContent: "center" },
    nextStepTitle: { color: text, fontSize: 13.5, fontWeight: "900" },
    trkBody: { color: text, fontSize: 12.5, lineHeight: 18 },
    trkMeta: { color: muted, fontSize: 11 },
    trkNotice: { borderRadius: 12, padding: 12, backgroundColor: "rgba(200,68,26,0.08)" },
    trkNoticeText: { color: text, fontSize: 12, lineHeight: 17 },

    shopRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 10, borderBottomWidth: 1, borderBottomColor: cardBorder },
    shopAvatar: { width: 40, height: 40, borderRadius: 20, backgroundColor: inputBg, alignItems: "center", justifyContent: "center", borderWidth: 1, borderColor: cardBorder },
    shopAvatarText: { color: text, fontSize: 13, fontWeight: "900" },
    shopLogo: { width: 40, height: 40, borderRadius: 20, backgroundColor: inputBg },
    shopName: { color: text, fontSize: 13, fontWeight: "800" },
    shopMeta: { color: muted, fontSize: 11 },
    shopBtn: { paddingHorizontal: 12, paddingVertical: 8, borderRadius: 999, borderWidth: 1, borderColor: cardBorder, backgroundColor: cardBg },
    shopBtnDark: { backgroundColor: ink, borderColor: ink },
    shopBtnText: { color: text, fontSize: 11, fontWeight: "800" },
    shopBtnTextDark: { color: inkText },

    detailHead: { flexDirection: "row", alignItems: "center", gap: 10 },
    detailRef: { color: text, fontSize: 14, fontWeight: "900" },
    itemRow: { flexDirection: "row", alignItems: "center", gap: 10 },
    itemThumb: { width: 46, height: 46, borderRadius: 10, backgroundColor: inputBg },
    itemName: { color: text, fontSize: 12, fontWeight: "700" },
    itemPrice: { color: text, fontSize: 12, fontWeight: "800" },
    sumBox: { marginTop: 4, paddingTop: 10, borderTopWidth: 1, borderTopColor: cardBorder, gap: 8 },
    sumRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", gap: 10 },
    sumLabel: { color: muted, fontSize: 12 },
    sumValue: { color: text, fontSize: 12, fontWeight: "700", flexShrink: 1, textAlign: "right" },
    sumTotalRow: { paddingTop: 8, borderTopWidth: 1, borderTopColor: cardBorder },
    sumTotalLabel: { color: text, fontSize: 14, fontWeight: "900" },
    sumTotalValue: { color: text, fontSize: 15, fontWeight: "900" },

    orderRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 11, paddingHorizontal: 12, borderBottomWidth: 1, borderBottomColor: cardBorder },
    orderRowLast: { borderBottomWidth: 0 },
    orderThumb: { width: 44, height: 44, borderRadius: 10, backgroundColor: inputBg },
    orderThumbEmpty: { alignItems: "center", justifyContent: "center" },
    orderThumbText: { color: text, fontSize: 12, fontWeight: "900" },
    orderRowTitle: { color: text, fontSize: 12.5, fontWeight: "800" },
    orderRowMeta: { color: muted, fontSize: 10.5 },
    orderRowState: { fontSize: 10.5, fontWeight: "800" },
    orderRowAmount: { color: text, fontSize: 12, fontWeight: "900" },

    segment: { flexDirection: "row", backgroundColor: inputBg, borderRadius: 12, padding: 3, gap: 3 },
    segmentItem: { flex: 1, paddingVertical: 8, borderRadius: 10, alignItems: "center" },
    segmentItemActive: { backgroundColor: cardBg, borderWidth: 1, borderColor: cardBorder },
    segmentText: { color: muted, fontSize: 11.5, fontWeight: "700" },
    segmentTextActive: { color: text, fontWeight: "900" },

    loyaltyBtnDark: { backgroundColor: ink },

    activityRow: { flexDirection: "row", alignItems: "flex-start", gap: 10, paddingVertical: 11, paddingHorizontal: 12, borderBottomWidth: 1, borderBottomColor: cardBorder },
    activityDot: { width: 8, height: 8, borderRadius: 4, marginTop: 5 },
    activityText: { color: text, fontSize: 12, lineHeight: 17 },
    activityDate: { color: muted, fontSize: 10.5 },

    emptyCard: { backgroundColor: inputBg, borderRadius: 14, padding: 14, gap: 4 },
    emptyCardTitle: { color: text, fontSize: 13, fontWeight: "900" },
    emptyCardText: { color: muted, fontSize: 12, lineHeight: 17 },
    // ── Profil simplifié ──
    profileHead: { flexDirection: "row", alignItems: "center", gap: 12 },
    headAvatar: { width: 56, height: 56, borderRadius: 28, overflow: "hidden", backgroundColor: inputBg },
    headName: { color: text, fontSize: 18, fontWeight: "900", letterSpacing: -0.3, flexShrink: 1 },
    headMeta: { color: muted, fontSize: 12 },
    statStrip: { flexDirection: "row", borderRadius: 16, borderWidth: 1, borderColor: cardBorder, backgroundColor: cardBg, paddingVertical: 14 },
    statCell: { flex: 1, alignItems: "center", gap: 2 },
    statCellDivider: { borderLeftWidth: 1, borderLeftColor: cardBorder },
    rewardCard: { borderRadius: 16, borderWidth: 1, borderColor: cardBorder, backgroundColor: cardBg, padding: 16, gap: 14 },
    rewardCols: { flexDirection: "row" },
    rewardCol: { flex: 1, gap: 3 },
    rewardColDivider: { borderLeftWidth: 1, borderLeftColor: cardBorder, paddingLeft: 14 },
    rewardLabel: { color: muted, fontSize: 11.5, fontWeight: "700" },
    rewardValue: { color: text, fontSize: 20, fontWeight: "900", letterSpacing: -0.4 },
    rewardMeta: { color: muted, fontSize: 11 },
    levelRow: { flexDirection: "row", alignItems: "center", gap: 10 },
    levelText: { color: muted, fontSize: 11, fontWeight: "700" },
    levelTrack: { flex: 1, height: 4, borderRadius: 2, backgroundColor: inputBg, overflow: "hidden" },
    levelFill: { height: 4, borderRadius: 2, backgroundColor: ACCENT },
    rewardActions: { flexDirection: "row", gap: 8 },
    rewardBtn: { flex: 1, height: 42, borderRadius: 12, borderWidth: 1, borderColor: cardBorder, alignItems: "center", justifyContent: "center" },
    rewardBtnDark: { backgroundColor: ink, borderColor: ink },
    rewardBtnText: { color: text, fontSize: 12.5, fontWeight: "800" },
    rewardBtnTextDark: { color: inkText },

    // ── Facture & historique ──
    stepDate: { color: muted, fontSize: 9, textAlign: "center" },
    invoiceRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 8, borderBottomWidth: 1, borderBottomColor: cardBorder },
    invoiceNumber: { color: text, fontSize: 13, fontWeight: "900", letterSpacing: 0.3 },
    histRow: { flexDirection: "row", gap: 12 },
    histRail: { width: 12, alignItems: "center" },
    histDot: { width: 10, height: 10, borderRadius: 5, backgroundColor: isDark ? "rgba(255,255,255,0.3)" : "#C9C6BF", marginTop: 4 },
    histDotCurrent: { backgroundColor: ink },
    histLine: { flex: 1, width: 2, backgroundColor: cardBorder, marginTop: 2 },
    histLabel: { color: text, fontSize: 12.5, fontWeight: "700" },
    histDate: { color: muted, fontSize: 10.5 },
    trkShare: { minWidth: 64, height: 40, alignItems: "flex-end", justifyContent: "center" },
    trkShareText: { color: text, fontSize: 13, fontWeight: "800" },
    // ── Réception, avis, retrait ──
    receiptBox: { borderRadius: 16, backgroundColor: inputBg, padding: 14, gap: 8 },
    receiptBtn: { height: 46, borderRadius: 13, backgroundColor: ink, alignItems: "center", justifyContent: "center", marginTop: 4 },
    receiptBtnLight: { backgroundColor: cardBg, borderWidth: 1, borderColor: cardBorder },
    receiptBtnText: { color: inkText, fontSize: 14, fontWeight: "900" },
    pickupCard: { gap: 12, alignItems: "stretch" },
    qrBox: { alignSelf: "center", padding: 14, borderRadius: 16, backgroundColor: "#FFFFFF", borderWidth: 1, borderColor: cardBorder },
    pickupCodeLabel: { color: muted, fontSize: 11.5, fontWeight: "700", textAlign: "center" },
    pickupCode: { color: text, fontSize: 28, fontWeight: "900", letterSpacing: 4, textAlign: "center" },    cancelBox: { borderRadius: 16, borderWidth: 1, borderColor: cardBorder, padding: 14, gap: 10 },
    cancelBtn: { height: 44, borderRadius: 12, borderWidth: 1, borderColor: isDark ? "rgba(185,28,28,0.5)" : "#F0C9C9", alignItems: "center", justifyContent: "center" },
    cancelBtnText: { color: "#B91C1C", fontSize: 14, fontWeight: "900" },    favRemoveBtn: { height: 32, paddingHorizontal: 12, borderRadius: 16, borderWidth: 1, borderColor: cardBorder, alignItems: "center", justifyContent: "center", backgroundColor: cardBg },
    favRemoveTxt: { color: "#B91C1C", fontSize: 12.5, fontWeight: "800" },  }) as any;
}
