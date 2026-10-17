import React, { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
  ActivityIndicator,
  Alert,
  AppState,
  Image,
  KeyboardAvoidingView,
  Linking,
  Modal,
  Platform,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Switch,
  Text,
  TextInput,
  View,
} from "react-native";
import { WebView } from "react-native-webview";
import QRCode from "react-native-qrcode-svg";
import { useSafeAreaInsets } from "react-native-safe-area-context";

import { useTheme } from "../context/ThemeContext";
import { useI18n } from "../context/I18nContext";
import { useAuth } from "../auth/AuthContext";
import { useCart } from "../context/CartContext";
import { apiGetJson, apiPostForm, apiPostJson, apiPostMultipart } from "../api/http";
import { endpoints } from "../api/endpoints";
import { createPaymentIntent } from "../api/affiliateWallet";
import { fetchAddresses, type SavedAddress } from "../api/delivery";
import AddressSheet from "../components/checkout/AddressSheet";
import ShopShipping, { type ShopShippingDetail } from "../components/checkout/ShopShipping";
import { resolveMediaUri } from "../utils/mediaUrl";
import { DisplayCurrency, convertCurrencyAmount, formatInCurrency, toUsdAmount, useCurrency } from "../context/CurrencyContext";
import { SkeletonList } from "../components/common/SkeletonBlocks";

type Props = {
  cartCount: number;
  onClearCart: () => void;
  onBack?: () => void;
  onLogin?: () => void;
  /** Ouvre la conversation avec la boutique (après l'envoi de la fiche produit à discuter). */
  onOpenShopChat?: (shop: { id: number; name: string }) => void;
};

type LineOffer = { id: number; label: string; note?: string; expires_at?: string; original_price: number; price: number };

type CartLine = {
  id: string;
  productId: number;
  title: string;
  shop: string;
  price: number;
  oldPrice: number;
  currency: string;
  qty: number;
  selected: boolean;
  image: string;
  sizeName?: string;
  colorName?: string;
  boutiqueId?: number;
  offer?: LineOffer | null;
};

type CartItemPayload = {
  product_id: number;
  name: string;
  price: number;
  old_price: number;
  currency?: string;
  qty: number;
  boutique_name: string;
  image_url: string;
  size_name?: string;
  color_name?: string;
  boutique_id?: number;
  list_price?: number;
  offer?: LineOffer | null;
};

type CartListPayload = {
  success: boolean;
  items?: CartItemPayload[];
  count?: number;
};

type DeliveryType = "HOME_DELIVERY" | "EXPRESS_DELIVERY" | "STORE_PICKUP" | "VENDOR_PICKUP" | "MIXED";

type ShopPlan = { mode: "delivery" | "pickup"; address_id?: number; rule_id?: number };

type DeliveryAddress = {
  country: string;
  province: string;
  city: string;
  commune: string;
  quartier: string;
  address: string;
  pickupPoint: string;
};

const EMPTY_DELIVERY_ADDRESS: DeliveryAddress = {
  country: "",
  province: "",
  city: "",
  commune: "",
  quartier: "",
  address: "",
  pickupPoint: "",
};

type CartQuotePayload = {
  success: boolean;
  error?: string;
  subtotal?: number;
  total?: number;
  currency?: string;
  shipping?: {
    ready?: boolean;
    amount?: number;
    error?: string | null;
    code?: string;
    location?: {
      country?: string;
      province?: string;
      city?: string;
      commune?: string;
      quartier?: string;
      address?: string;
      pickup_point?: string;
    };
    available_locations?: {
      countries?: string[];
      provinces?: string[];
      cities?: string[];
      communes?: string[];
      quartiers?: string[];
      pickup_points?: string[];
    };
    delivery_type?: string;
    blocking?: Array<{ boutique_id: number; name: string; status: string; reason: string }>;
    shops?: Array<ShopShippingDetail & { amount_pending?: boolean; selected_manually?: boolean; available_immediately?: boolean }>;
  };
  shipping_amount?: number;
  discount_total?: number;
  coupon?: { id?: number; code?: string; discount_amount?: number; boutique_id?: number; target_group?: string };
  loyalty?: { boutique_id?: number; points_to_use?: number; available_points?: number; discount_amount?: number; points_per_currency?: number };
  loyalty_options?: Array<{ boutique_id: number; name: string; currency: string; subtotal: number; available_points: number; points_per_currency: number; max_discount: number }>;
  shop_subtotals?: Array<{ boutique_id: number; name: string; currency: string; subtotal: number }>;
};

// Mêmes statuts « à retirer » que le scanner vendeur (api_store_pickup.php).
const ACTIVE_PICKUP_STATUSES = new Set(["paid", "ready", "client_arrived"]);

type PickupTicket = {
  id: number;
  payment_id: string;
  boutique_id: number;
  public_id: string;
  status: string;
  code?: string;
  qr_payload?: string;
  expires_at?: string;
  store?: { name?: string; address?: string; phone?: string };
  items?: Array<{ product_name?: string; name?: string; quantity?: number; unit_price?: number; image?: string }>;
};

type CreateOrderPayload = {
  success: boolean;
  error?: string;
  order?: {
    payment_id: string;
    total: number;
    items: number;
    payment_status: string;
    shipping_status: string;
    requires_online_payment?: boolean;
    payment_provider?: "cod" | "wallet" | "points" | string | null;
    delivery_type?: DeliveryType;
    pickup_tickets?: PickupTicket[];
  };
};

type SuggestedItem = {
  id: string;
  title: string;
  price: number;
  oldPrice?: number;
  discount?: string;
  image: string;
};

const SUGGESTED: SuggestedItem[] = []; // Donnees dynamiques uniquement: aucune suggestion fictive.

const DISCOUNT = 0;

type MobileOperatorKey = "mpesa" | "airtel" | "orange" | "africell";
const MOBILE_OPERATORS: Array<{ key: MobileOperatorKey; label: string; prefixes: string[] }> = [
  { key: "mpesa", label: "M-Pesa", prefixes: ["81", "82", "83"] },
  { key: "airtel", label: "Airtel Money", prefixes: ["97", "98", "99"] },
  { key: "orange", label: "Orange Money", prefixes: ["80", "84", "85", "89"] },
  { key: "africell", label: "Afrimoney", prefixes: ["90", "91"] },
];

type PaymentReceipt = { orderId: string; amount: string; method: string; reference: string; date: string; pickup?: boolean; notified?: boolean };
type PaySheetState =
  | { step: "form"; fieldError?: string }
  | { step: "processing"; method: "mobile_money" | "card" | "wallet" | "points" }
  | { step: "success"; receipt: PaymentReceipt }
  | { step: "failure"; error: string; code?: string; retryable?: boolean };

function luhnValid(digits: string): boolean {
  if (!/^\d{13,19}$/.test(digits)) return false;
  let sum = 0;
  let double = false;
  for (let i = digits.length - 1; i >= 0; i -= 1) {
    let n = Number(digits[i]);
    if (double) { n *= 2; if (n > 9) n -= 9; }
    sum += n;
    double = !double;
  }
  return sum % 10 === 0;
}

function cardBrand(digits: string): string {
  if (/^4/.test(digits)) return "Visa";
  if (/^(5[1-5]|2[2-7])/.test(digits)) return "Mastercard";
  return "Carte";
}

function formatCardNumber(value: string): string {
  return value.replace(/\D/g, "").slice(0, 19).replace(/(\d{4})(?=\d)/g, "$1 ");
}

function formatExpiry(value: string): string {
  const digits = value.replace(/\D/g, "").slice(0, 4);
  return digits.length > 2 ? `${digits.slice(0, 2)}/${digits.slice(2)}` : digits;
}

function normalizeDisplayCurrency(value?: string | null): DisplayCurrency {
  const upper = String(value || "").toUpperCase();
  return upper === "USD" || upper === "EUR" || upper === "CDF" ? upper : "CDF";
}

export default function CartScreen({ cartCount: _cartCount, onClearCart, onBack, onLogin, onOpenShopChat }: Props) {
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);
  const insets = useSafeAreaInsets();
  const { user, sessionId } = useAuth();
  const { refresh: refreshCart } = useCart();
  const { displayCurrency } = useCurrency();
  const { t } = useI18n();

  const [lines, setLines] = useState<CartLine[]>([]);
  const [note, setNote] = useState("");
  const [loading, setLoading] = useState(false);
  const [checkoutLoading, setCheckoutLoading] = useState(false);
  const [checkoutMessage, setCheckoutMessage] = useState<string | null>(null);
  const [refreshing, setRefreshing] = useState(false);
  const [paymentProvider, setPaymentProvider] = useState<"maxicash" | "wallet" | "points" | "flutterwave" | "cod" | "card">("maxicash");
  const [paySheet, setPaySheet] = useState<PaySheetState | null>(null);
  const [mmOperator, setMmOperator] = useState<MobileOperatorKey>("mpesa");
  const [cardForm, setCardForm] = useState({ number: "", name: "", exp: "", cvv: "" });
  const [mobileMethod, setMobileMethod] = useState<"mobile_money" | "maxicash_wallet" | "mpesa" | "airtel_money" | "orange_money" | "africell_money" | "card">("mobile_money");
  const [paymentPhone, setPaymentPhone] = useState(user?.phone || "");
  const [couponCode, setCouponCode] = useState("");
  const [loyaltyPoints, setLoyaltyPoints] = useState("");
  const [loyaltyBoutiqueId, setLoyaltyBoutiqueId] = useState(0);
  const [paymentModal, setPaymentModal] = useState<{ url: string; orderId: string } | null>(null);
  const [paymentReloadKey, setPaymentReloadKey] = useState(0);
  const [shippingAmount, setShippingAmount] = useState(0);
  const [shippingReady, setShippingReady] = useState(false);
  const [shippingError, setShippingError] = useState<string | null>(null);
  const [shippingRuleSelections, setShippingRuleSelections] = useState<Record<number, number>>({});
  const [cartCurrency, setCartCurrency] = useState("CDF");
  const [quote, setQuote] = useState<CartQuotePayload | null>(null);
  const [quoteError, setQuoteError] = useState<string | null>(null);
  const [deliveryAddress, setDeliveryAddress] = useState<DeliveryAddress>(EMPTY_DELIVERY_ADDRESS);
  const [pendingOrderId, setPendingOrderId] = useState("");
  const [deliveryType, setDeliveryType] = useState<DeliveryType>("HOME_DELIVERY");
  const [pickupTickets, setPickupTickets] = useState<PickupTicket[]>([]);
  // Un plan par boutique : retrait ou livraison, adresse enregistrée et option de zone choisie.
  const [shopPlans, setShopPlans] = useState<Record<number, ShopPlan>>({});
  const [addresses, setAddresses] = useState<SavedAddress[]>([]);
  const [addressSheetShop, setAddressSheetShop] = useState<number | null>(null);

  const loadAddresses = useCallback(async () => {
    if (!user || !sessionId) { setAddresses([]); return; }
    const res = await fetchAddresses(sessionId);
    if (res.ok && res.data?.success) setAddresses(res.data.addresses ?? []);
  }, [user, sessionId]);

  useEffect(() => { void loadAddresses(); }, [loadAddresses]);

  // Montants affichés dans LEUR devise : celle de l'article, et celle de la commande pour les totaux (= ce qui est
  // réellement débité). Avant : tout était converti dans la devise d'affichage, différente du montant payé.
  const formatPrice = useCallback(
    (amount: number, sourceCurrency?: string | null) => {
      const source = normalizeDisplayCurrency(sourceCurrency || cartCurrency);
      return formatInCurrency(toUsdAmount(Number(amount) || 0, source), source);
    },
    [cartCurrency]
  );
  /** Équivalent indicatif dans la devise choisie par le client (même taux que le serveur). */
  const approxInDisplay = useCallback(
    (amount: number) => {
      const source = normalizeDisplayCurrency(cartCurrency);
      if (source === displayCurrency || !Number(amount)) return "";
      return `≈ ${formatInCurrency(toUsdAmount(Number(amount) || 0, source), displayCurrency)}`;
    },
    [cartCurrency, displayCurrency]
  );

  const loadQuote = useCallback(async (nextCouponCode?: string, nextLoyaltyPoints?: string, nextLoyaltyBoutiqueId?: number) => {
    if (!user) {
      setQuote(null);
      return;
    }
    const deliveryQuery = [
      ["delivery_type", deliveryType],
      ["shipping_country", deliveryAddress.country],
      ["shipping_province", deliveryAddress.province],
      ["shipping_city", deliveryAddress.city],
      ["shipping_commune", deliveryAddress.commune],
      ["shipping_quartier", deliveryAddress.quartier],
      ["shipping_address", deliveryAddress.address],
      ["pickup_point", deliveryAddress.pickupPoint],
    ].map(([key, value]) => key + "=" + encodeURIComponent(value)).join("&");
    const quote = await apiGetJson<CartQuotePayload>(
      endpoints.products.mobileOrders.path + "?action=cart_quote&coupon_code=" + encodeURIComponent((nextCouponCode ?? couponCode).trim().toUpperCase()) + "&loyalty_points=" + encodeURIComponent(String(Number(nextLoyaltyPoints ?? loyaltyPoints) || 0)) + "&loyalty_boutique_id=" + encodeURIComponent(String((nextLoyaltyBoutiqueId ?? loyaltyBoutiqueId) || 0)) + "&shipping_rule_ids=" + encodeURIComponent(JSON.stringify(shippingRuleSelections)) + "&shop_plans=" + encodeURIComponent(JSON.stringify(shopPlans)) + "&" + deliveryQuery,
      { sessionId, timeoutMs: 8000 }
    );
    if (quote.ok && quote.data?.success) {
      setQuote(quote.data);
      const remoteLocation = quote.data.shipping?.location;
      if (remoteLocation) {
        setDeliveryAddress((current) => {
          const next = {
            country: current.country || remoteLocation.country || "",
            province: current.province || remoteLocation.province || "",
            city: current.city || remoteLocation.city || "",
            commune: current.commune || remoteLocation.commune || "",
            quartier: current.quartier || remoteLocation.quartier || "",
            address: current.address || remoteLocation.address || "",
            pickupPoint: current.pickupPoint || remoteLocation.pickup_point || "",
          };
          return JSON.stringify(next) === JSON.stringify(current) ? current : next;
        });
      }
      setShippingAmount(Number(quote.data.shipping_amount ?? quote.data.shipping?.amount) || 0);
      setShippingReady(quote.data.shipping?.ready === true);
      setShippingError(quote.data.shipping?.error || null);
      setCartCurrency(quote.data.currency || "CDF");
      setQuoteError(null);
      const nextSelections: Record<number, number> = { ...shippingRuleSelections };
      for (const shop of quote.data.shipping?.shops || []) {
        if (shop.boutique_id && shop.rule_id !== undefined && !Object.prototype.hasOwnProperty.call(nextSelections, shop.boutique_id)) {
          nextSelections[shop.boutique_id] = shop.rule_id;
        }
      }
      if (JSON.stringify(nextSelections) !== JSON.stringify(shippingRuleSelections)) {
        setShippingRuleSelections(nextSelections);
      }
      if ((quote.data.loyalty_options?.length ?? 0) > 0 && !(nextLoyaltyBoutiqueId ?? loyaltyBoutiqueId)) {
        const eligible = (quote.data.loyalty_options || []).find((option) => Number(option.available_points || 0) > 0);
        if (eligible) setLoyaltyBoutiqueId(eligible.boutique_id);
      }
      return;
    }
    const calculationError = quote.ok ? quote.data?.error || "Impossible de recalculer le total." : quote.error;
    setQuoteError(calculationError);
    setShippingError((current) => current || calculationError);
    // Conserve le dernier devis valide lors d'une erreur coupon ou d'une coupure réseau brève.
    setShippingReady((current) => current);
  }, [couponCode, deliveryAddress, deliveryType, loyaltyBoutiqueId, loyaltyPoints, sessionId, shippingRuleSelections, shopPlans, user]);

  const load = useCallback(async () => {
    if (!user) {
      setLines([]);
      return;
    }
    setLoading(true);
    const [res, pickups] = await Promise.all([
      apiGetJson<CartListPayload>(endpoints.products.cartList.path, { sessionId, timeoutMs: 8000 }),
      // Les QR de retrait encore valables restent affichés, quels que soient les produits ajoutés ensuite au panier.
      apiGetJson<{ success: boolean; pickups?: PickupTicket[] }>(endpoints.commerce.storePickup.path + "?action=my_pickups", { sessionId, timeoutMs: 8000 }),
    ]);
    setLoading(false);
    if (pickups.ok && pickups.data?.success) {
      setPickupTickets((pickups.data.pickups ?? []).filter((t) => ACTIVE_PICKUP_STATUSES.has(String(t.status || "").toLowerCase()) && t.qr_payload && !(t.expires_at && Date.parse(t.expires_at.replace(" ", "T")) < Date.now())));
    }
    if (res.ok && res.data?.success) {
      const mapped: CartLine[] = (res.data.items ?? []).map((it) => ({
        id: `p-${it.product_id}`,
        productId: it.product_id,
        title: it.name,
        shop: it.boutique_name || "",
        price: Number(it.price) || 0,
        // Prix négocié : l'ancien prix affiché est le prix catalogue.
        oldPrice: it.offer ? Number(it.list_price) || 0 : Number(it.old_price) || 0,
        currency: it.currency || "CDF",
        qty: Math.max(1, Number(it.qty) || 1),
        selected: true,
        image: resolveMediaUri(it.image_url),
        sizeName: it.size_name,
        colorName: it.color_name,
        boutiqueId: Number(it.boutique_id || 0),
        offer: it.offer ?? null,
      }));
      setLines(mapped);
      await loadQuote();
    } else {
      setLines([]);
      setShippingAmount(0);
      setShippingReady(false);
      setShippingError(null);
      setQuote(null);
    }
  }, [user, sessionId, loadQuote]);

  useEffect(() => { void load(); }, [user, sessionId]);
  useEffect(() => {
    if (!user || lines.length === 0) return;
    const timer = setInterval(() => { if (AppState.currentState === "active") void load(); }, 15000);
    return () => clearInterval(timer);
  }, [user, lines.length, load]);


  // L'onglet reste monté : un ajout fait ailleurs (fiche produit, live) recharge le panier et ses QR de retrait.
  const lastCartCount = useRef(_cartCount);
  useEffect(() => {
    if (lastCartCount.current === _cartCount) return;
    lastCartCount.current = _cartCount;
    void load();
  }, [_cartCount, load]);

  useEffect(() => {
    if (!user || lines.length === 0) return;
    const timer = setTimeout(() => {
      void loadQuote();
    }, 250);
    return () => clearTimeout(timer);
  }, [couponCode, loyaltyBoutiqueId, loyaltyPoints, lines.length, loadQuote, shippingRuleSelections, shopPlans, user]);

  // Plan par défaut pour chaque boutique du panier : livraison à l'adresse par défaut.
  useEffect(() => {
    const shops = quote?.shipping?.shops ?? [];
    if (shops.length === 0) return;
    const fallback = addresses.find((a) => a.is_default) ?? addresses[0];
    setShopPlans((current) => {
      let changed = false;
      const next = { ...current };
      for (const shop of shops) {
        if (!shop.boutique_id) continue;
        const existing = next[shop.boutique_id];
        if (!existing) {
          next[shop.boutique_id] = { mode: "delivery", address_id: fallback?.id };
          changed = true;
        } else if (existing.mode === "delivery" && !existing.address_id && fallback) {
          next[shop.boutique_id] = { ...existing, address_id: fallback.id };
          changed = true;
        } else if (existing.address_id && !addresses.some((a) => a.id === existing.address_id) && addresses.length > 0) {
          next[shop.boutique_id] = { ...existing, address_id: fallback?.id, rule_id: undefined };
          changed = true;
        }
      }
      return changed ? next : current;
    });
  }, [quote?.shipping?.shops, addresses]);

  const updatePlan = (boutiqueId: number, patch: Partial<ShopPlan>) => {
    setShopPlans((current) => ({ ...current, [boutiqueId]: { ...(current[boutiqueId] ?? { mode: "delivery" as const }), ...patch } }));
  };

  const onRefresh = useCallback(async () => {
    setRefreshing(true);
    await load();
    setRefreshing(false);
  }, [load]);

  const fallbackSubtotal = useMemo(
    () => lines
      .filter((line) => line.selected)
      .reduce((sum, line) => sum + convertCurrencyAmount(line.price * line.qty, normalizeDisplayCurrency(line.currency), normalizeDisplayCurrency(cartCurrency)), 0),
    [cartCurrency, lines]
  );
  const subtotal = useMemo(() => Number(quote?.subtotal ?? fallbackSubtotal), [fallbackSubtotal, quote?.subtotal]);
  const totalDiscount = Number(quote?.discount_total ?? DISCOUNT);
  const total = Math.max(0, Number(quote?.total ?? subtotal + shippingAmount - totalDiscount));
  const allSelected = lines.length > 0 && lines.every((l) => l.selected);

  const setQty = async (id: string, delta: number) => {
    const line = lines.find((l) => l.id === id);
    if (!line) return;
    const nextQty = Math.max(1, line.qty + delta);
    if (nextQty === line.qty) return;
    setLines((prev) => prev.map((l) => (l.id === id ? { ...l, qty: nextQty } : l)));
    await apiPostForm(
      endpoints.products.cartList.path,
      { action: "update_qty", p_id: line.productId, qty: nextQty },
      { sessionId, timeoutMs: 8000 }
    );
    refreshCart();
    await load();
  };
  const toggle = (id: string) => setLines((prev) => prev.map((l) => (l.id === id ? { ...l, selected: !l.selected } : l)));
  const toggleAll = () => setLines((prev) => prev.map((l) => ({ ...l, selected: !allSelected })));
  const removeLine = async (id: string) => {
    const line = lines.find((l) => l.id === id);
    setLines((prev) => prev.filter((l) => l.id !== id));
    if (line) {
      await apiPostForm(
        endpoints.products.cartList.path,
        { action: "remove", p_id: line.productId },
        { sessionId, timeoutMs: 8000 }
      );
      refreshCart();
      await load();
    }
  };
  const loadPickupTicketsForOrder = useCallback(async (orderId: string) => {
    if (!orderId) return [] as PickupTicket[];
    const res = await apiGetJson<{ success: boolean; pickups?: PickupTicket[]; error?: string }>(
      endpoints.commerce.storePickup.path + "?action=my_pickups&payment_id=" + encodeURIComponent(orderId),
      { sessionId, timeoutMs: 9000 }
    );
    if (res.ok && res.data?.success) {
      const tickets = res.data.pickups || [];
      setPickupTickets(tickets);
      return tickets;
    }
    return [] as PickupTicket[];
  }, [sessionId]);
  const openPaymentForOrder = async (orderId: string) => {
    const intent = await createPaymentIntent(
      {
        payment_id: orderId,
        provider: paymentProvider === "flutterwave" ? "flutterwave" : "maxicash",
        payment_method: paymentProvider === "flutterwave" ? "card" : mobileMethod,
        phone: paymentPhone,
        currency: cartCurrency,
      },
      { sessionId, timeoutMs: 25000 }
    );
    setCheckoutLoading(false);
    if (!intent.ok || !intent.data?.success || !intent.data.intent?.checkout_url) {
      setPendingOrderId(orderId);
      setCheckoutMessage("Commande " + orderId + " créée. " + (intent.ok ? intent.data?.error || "Paiement indisponible." : intent.error));
      return;
    }
    setPendingOrderId(orderId);
    setCheckoutMessage("Commande " + orderId + " prête. Vérifiez le récapitulatif puis confirmez dans MaxiCash.");
    try {
      if (Platform.OS === "web") {
        await Linking.openURL(intent.data.intent.checkout_url);
      } else {
        setPaymentReloadKey((value) => value + 1);
        setPaymentModal({ url: intent.data.intent.checkout_url, orderId });
      }
    } catch {
      setCheckoutMessage("Le paiement " + orderId + " n'a pas pu être ouvert. Appuyez de nouveau sur le bouton pour reprendre.");
    }
  };

  const handleCheckout = async () => {
    if (!user) {
      onLogin?.();
      return;
    }
    if (user.type_user === "fournisseur" && user.buyer_mode !== true) {
      setCheckoutMessage("Activez le mode achat dans votre profil fournisseur avant de passer une commande.");
      return;
    }
    if (lines.length === 0) {
      setCheckoutMessage("Votre panier est vide.");
      return;
    }
    const blocking = quote?.shipping?.blocking ?? [];
    if (blocking.length > 0 || (!shippingReady && !isPickup)) {
      setCheckoutMessage(blocking.length > 0 ? blocking.map((b) => `${b.name} : ${b.reason}`).join("\n") : (shippingError || quoteError || "Choisissez une zone de livraison disponible."));
      return;
    }
    if (paymentProvider === "points" && Number(quote?.loyalty?.points_to_use || 0) <= 0) {
      setCheckoutMessage("Sélectionnez une boutique et les points de fidélité à utiliser.");
      return;
    }
    setCheckoutMessage(null);
    setPaySheet({ step: "form" });
  };

  const finishPaidOrder = async (orderId: string, details: PaymentReceipt) => {
    setPendingOrderId("");
    setLines([]);
    setNote("");
    refreshCart();
    onClearCart();
    const tickets = await loadPickupTicketsForOrder(orderId);
    setPaySheet({ step: "success", receipt: { ...details, pickup: tickets.length > 0 } });
    setCheckoutMessage(
      tickets.length > 0
        ? "Commande " + orderId + " payée. Présentez votre QR Code en boutique pour récupérer vos articles."
        : "Commande " + orderId + " payée. La boutique prépare votre colis."
    );
  };

  const submitPayment = async () => {
    const remainderNeedsMobile = paymentProvider === "points" && total > 0.001;
    const method: "mobile_money" | "card" | "wallet" | "points" =
      paymentProvider === "card" ? "card"
        : paymentProvider === "wallet" ? "wallet"
          : paymentProvider === "points" && !remainderNeedsMobile ? "points"
            : "mobile_money";

    // Validation locale des informations saisies
    const phoneDigits = paymentPhone.replace(/^\+?243/, "").replace(/\D/g, "");
    const cardDigits = cardForm.number.replace(/\D/g, "");
    const [expMonthRaw, expYearRaw] = cardForm.exp.split("/");
    const expMonth = Number(expMonthRaw);
    const expYear = 2000 + Number(expYearRaw || 0);
    if (method === "mobile_money") {
      if (phoneDigits.length !== 9) {
        setPaySheet({ step: "form", fieldError: "Entrez les 9 chiffres de votre numéro Mobile Money." });
        return;
      }
    } else if (method === "card") {
      if (!luhnValid(cardDigits)) {
        setPaySheet({ step: "form", fieldError: "Le numéro de carte n'est pas valide." });
        return;
      }
      if (cardForm.name.trim().length < 3) {
        setPaySheet({ step: "form", fieldError: "Indiquez le nom tel qu'il figure sur la carte." });
        return;
      }
      const now = new Date();
      if (!(expMonth >= 1 && expMonth <= 12) || expYear < now.getFullYear() || (expYear === now.getFullYear() && expMonth < now.getMonth() + 1)) {
        setPaySheet({ step: "form", fieldError: "La date d'expiration n'est pas valide." });
        return;
      }
      if (!/^\d{3,4}$/.test(cardForm.cvv)) {
        setPaySheet({ step: "form", fieldError: "Le code de sécurité (CVV) doit contenir 3 chiffres." });
        return;
      }
    }

    const amountLabel = formatPrice(total, cartCurrency);
    const methodLabel = method === "card"
      ? `${cardBrand(cardDigits)} •••• ${cardDigits.slice(-4)}`
      : method === "wallet"
        ? "Wallet Nourú"
        : method === "points"
          ? "Points de fidélité"
          : `${MOBILE_OPERATORS.find((o) => o.key === mmOperator)?.label ?? "Mobile Money"} · +243 ${phoneDigits}`;

    setPaySheet({ step: "processing", method });
    setCheckoutLoading(true);

    let orderId = pendingOrderId;
    if (!orderId) {
      const res = await apiPostJson<CreateOrderPayload>(
        endpoints.products.mobileOrders.path,
        {
          action: "create_order",
          note,
          payment_method: method === "wallet" ? "Wallet NOURU" : method === "points" ? "Points fidélité" : method === "card" ? "Carte Visa" : "Mobile Money",
          coupon_code: couponCode.trim().toUpperCase(),
          loyalty_points: Number(loyaltyPoints) || 0,
          loyalty_boutique_id: loyaltyBoutiqueId || 0,
          delivery_type: effectiveType,
          shop_plans: shopPlans,
          shipping_rule_ids: shippingRuleSelections,
          shipping_country: deliveryAddress.country,
          shipping_province: deliveryAddress.province,
          shipping_city: deliveryAddress.city,
          shipping_commune: deliveryAddress.commune,
          shipping_quartier: deliveryAddress.quartier,
          shipping_address: deliveryAddress.address,
          pickup_point: deliveryAddress.pickupPoint,
          transaction_info: note || "Commande mobile NOURU",
        },
        { sessionId, timeoutMs: 16000 }
      );
      if (!res.ok || !res.data.success || !res.data.order?.payment_id) {
        setCheckoutLoading(false);
        const error = res.ok ? res.data.error : res.error;
        setPaySheet({ step: "failure", error: error || "La commande n'a pas pu être créée. Réessayez dans un instant.", retryable: true });
        return;
      }
      orderId = res.data.order.payment_id;
      if (res.data.order.requires_online_payment === false || method === "wallet" || method === "points") {
        setCheckoutLoading(false);
        await finishPaidOrder(orderId, {
          orderId,
          amount: amountLabel,
          method: methodLabel,
          reference: orderId,
          date: new Date().toLocaleString("fr-FR", { dateStyle: "medium", timeStyle: "short" }),
        });
        return;
      }
      setPendingOrderId(orderId);
    }

    // Délai réaliste : confirmation opérateur / vérification bancaire
    await new Promise((resolve) => setTimeout(resolve, method === "mobile_money" ? 2600 : 1800));

    const sim = await apiPostJson<{ success: boolean; error?: string; code?: string; reference?: string; paid_at?: string }>(
      endpoints.commerce.paymentGateway.path,
      method === "card"
        ? { action: "simulate_payment", payment_id: orderId, method: "card", card_last4: cardDigits.slice(-4), card_brand: cardBrand(cardDigits), exp_month: expMonth, exp_year: expYear }
        : { action: "simulate_payment", payment_id: orderId, method: "mobile_money", operator: mmOperator, phone: "+243" + phoneDigits },
      { sessionId, timeoutMs: 20000 }
    );
    setCheckoutLoading(false);
    if (sim.ok && sim.data?.success) {
      setCardForm((current) => ({ ...current, number: "", cvv: "" }));
      await finishPaidOrder(orderId, {
        orderId,
        amount: amountLabel,
        method: methodLabel,
        reference: sim.data.reference || orderId,
        date: new Date().toLocaleString("fr-FR", { dateStyle: "medium", timeStyle: "short" }),
        notified: true,
      });
      return;
    }
    setPaySheet({
      step: "failure",
      error: sim.ok ? sim.data?.error || "Le paiement n'a pas abouti." : sim.error || "Connexion interrompue pendant le paiement.",
      code: sim.ok ? sim.data?.code : "network",
      retryable: true,
    });
  };

  const verifyPaymentStatus = async (orderId: string) => {
    for (let attempt = 0; attempt < 6; attempt += 1) {
      const status = await apiGetJson<{ success: boolean; intent?: { status?: string } }>(
        endpoints.commerce.paymentGateway.path + "?action=status&payment_id=" + encodeURIComponent(orderId),
        { sessionId, timeoutMs: 8000 }
      );
      const value = status.ok ? String(status.data.intent?.status || "").toLowerCase() : "";
      if (status.ok && ["successful", "paid", "completed"].includes(value)) {
        setPendingOrderId("");
        setLines([]);
        setNote("");
        refreshCart();
        onClearCart();
        const tickets = await loadPickupTicketsForOrder(orderId);
        setCheckoutMessage(tickets.length > 0 ? "Paiement confirme. Presentez votre QR Code au vendeur pour le retrait." : "Paiement confirme. La commande " + orderId + " est maintenant en traitement.");        return;
      }
      if (status.ok && ["failed", "cancelled", "expired"].includes(value)) return;
      await new Promise((resolve) => setTimeout(resolve, 1800));
    }
    setCheckoutMessage("Paiement reçu pour la commande " + orderId + ". La confirmation MaxiCash est encore en cours.");
  };

  const restoreCancelledOrder = async (orderId: string, message: string) => {
    await apiPostJson(
      endpoints.products.mobileOrders.path,
      { action: "restore_order", payment_id: orderId },
      { sessionId, timeoutMs: 10000 }
    );
    setPendingOrderId("");
    setCheckoutMessage(message);
    await load();
    refreshCart();
  };

  const handlePaymentNavigation = useCallback((url: string) => {
    if (!paymentModal) return;
    const normalized = String(url || "").toLowerCase();
    if (!normalized.includes("api_payment_gateway.php") || !normalized.includes("provider=maxicash")) return;
    if (normalized.includes("result=success")) {
      const orderId = paymentModal.orderId;
      setCheckoutMessage("Paiement reçu. Vérification sécurisée MaxiCash en cours...");
      setPaymentModal(null);
      void verifyPaymentStatus(orderId);
    } else if (normalized.includes("result=cancel")) {
      const orderId = paymentModal.orderId;
      setPaymentModal(null);
      void restoreCancelledOrder(orderId, "Paiement annulé. Les articles ont été replacés dans votre panier.");
    } else if (normalized.includes("result=decline")) {
      const orderId = paymentModal.orderId;
      setPaymentModal(null);
      void restoreCancelledOrder(orderId, "Paiement refusé. Les articles ont été replacés dans votre panier.");
    }
  }, [paymentModal, sessionId, loadPickupTicketsForOrder]);

  const effectiveType: DeliveryType = ((quote?.shipping?.delivery_type as DeliveryType | undefined) ?? deliveryType);
  const isPickup = effectiveType === "STORE_PICKUP" || effectiveType === "VENDOR_PICKUP";
  const blockingShops = quote?.shipping?.blocking ?? [];
  const payMethod: "mobile" | "card" | "wallet" | "points" =
    paymentProvider === "wallet" ? "wallet" : paymentProvider === "points" ? "points" : paymentProvider === "card" ? "card" : "mobile";
  const loyaltyChoices = (quote?.loyalty_options || []).filter((opt) => Number(opt.available_points || 0) > 0);
  const couponDiscount = Number(quote?.coupon?.discount_amount || 0);
  const loyaltyDiscount = Number(quote?.loyalty?.discount_amount || 0);
  const shippingShops = quote?.shipping?.shops || [];
  const pendingShops = shippingShops.filter((s: any) => s.amount_pending);
  const unavailableShops = shippingShops.filter((s: any) => s.status === "unavailable");
  const needsPhone = payMethod === "mobile" || (payMethod === "points" && total > 0.001);

  const updateAddress = (key: keyof DeliveryAddress, value: string) => {
    setDeliveryAddress((current) => ({ ...current, [key]: value }));
    if (key !== "address" && key !== "pickupPoint") setShippingRuleSelections({});
  };

  const selectPayMethod = (method: "mobile" | "card" | "wallet" | "points") => {
    if (method === "mobile") {
      setPaymentProvider("maxicash");
      setMobileMethod("mobile_money");
      setLoyaltyPoints("");
    } else if (method === "card") {
      setPaymentProvider("card");
      setLoyaltyPoints("");
    } else if (method === "wallet") {
      setPaymentProvider("wallet");
      setLoyaltyPoints("");
    } else {
      setPaymentProvider("points");
      setMobileMethod("mobile_money");
      const opt = loyaltyChoices.find((o) => o.boutique_id === loyaltyBoutiqueId) ?? loyaltyChoices[0];
      if (opt) {
        setLoyaltyBoutiqueId(opt.boutique_id);
        setLoyaltyPoints(String(opt.available_points));
      }
    }
  };

  const shopGroups = useMemo(() => {
    const groups: Array<{ key: string; name: string; lines: CartLine[]; shipping?: (typeof shippingShops)[number] }> = [];
    for (const line of lines) {
      const key = (line.shop || "Nourú").trim().toLowerCase();
      let group = groups.find((g) => g.key === key);
      if (!group) {
        group = {
          key,
          name: line.shop || "Nourú",
          lines: [],
          shipping: shippingShops.find((s) => (s.name || "").trim().toLowerCase() === key) ?? undefined,
        };
        groups.push(group);
      }
      group.lines.push(line);
    }
    if (shippingShops.length === 1 && groups.length === 1 && !groups[0].shipping) groups[0].shipping = shippingShops[0];
    return groups;
  }, [lines, shippingShops]);

  const shippingSummary = isPickup
    ? "Gratuit"
    : unavailableShops.length > 0
      ? "Indisponible"
      : shippingReady
        ? (shippingAmount > 0 ? formatPrice(shippingAmount, cartCurrency) : pendingShops.length > 0 ? "À confirmer" : "Gratuite")
        : "—";

  return (
    <View style={styles.root}>
      <AddressSheet
        visible={addressSheetShop !== null}
        shopName={shippingShops.find((x) => x.boutique_id === addressSheetShop)?.name ?? ""}
        covered={shippingShops.find((x) => x.boutique_id === addressSheetShop)?.covered}
        addresses={addresses}
        selectedId={addressSheetShop !== null ? shopPlans[addressSheetShop]?.address_id : undefined}
        onClose={() => setAddressSheetShop(null)}
        onChanged={loadAddresses}
        onSelect={(address) => {
          if (addressSheetShop !== null) updatePlan(addressSheetShop, { mode: "delivery", address_id: address.id, rule_id: undefined });
          setAddressSheetShop(null);
        }}
      />
      <View style={styles.topBar}>
        <Pressable accessibilityRole="button" accessibilityLabel="Retour" onPress={onBack} hitSlop={8} style={styles.backBtn}>
          <Text style={styles.backText}>‹</Text>
        </Pressable>
        <Text style={styles.topTitle}>Panier</Text>
        <Text style={styles.topCount}>{lines.length > 0 ? `${lines.reduce((sum, l) => sum + l.qty, 0)} article${lines.reduce((sum, l) => sum + l.qty, 0) > 1 ? "s" : ""}` : ""}</Text>
      </View>

      <KeyboardAvoidingView behavior={Platform.OS === "ios" ? "padding" : undefined} style={{ flex: 1 }}>
        {!user ? (
          <View style={styles.centerState}>
            <Text style={styles.stateTitle}>Connectez-vous pour voir votre panier</Text>
            <Text style={styles.stateText}>Vos articles sont conservés sur tous vos appareils.</Text>
            <Pressable accessibilityRole="button" onPress={onLogin} style={styles.primaryBtn}>
              <Text style={styles.primaryBtnText}>Se connecter</Text>
            </Pressable>
          </View>
        ) : loading && lines.length === 0 ? (
          <SkeletonList rows={4} avatar={72} style={{ padding: 16 }} />
        ) : lines.length === 0 && pickupTickets.length === 0 ? (
          <View style={styles.centerState}>
            <Text style={styles.stateTitle}>{t("cart.empty")}</Text>
            <Text style={styles.stateText}>{t("cart.emptyHint")}</Text>
            {checkoutMessage ? <Text style={[styles.stateText, { color: styles._accent }]}>{checkoutMessage}</Text> : null}
          </View>
        ) : (
          <>
            <ScrollView
              style={{ flex: 1 }}
              contentContainerStyle={styles.scroll}
              showsVerticalScrollIndicator={false}
              keyboardShouldPersistTaps="handled"
              refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor={styles._accent} />}
            >
              {pickupTickets.length > 0 ? (
                <View style={styles.card}>
                  <Text style={styles.cardTitle}>Retrait en boutique</Text>
                  <Text style={styles.muted}>Présentez ce QR Code au vendeur. Il n'est valable qu'une seule fois.</Text>
                  {pickupTickets.map((ticket) => (
                    <View key={`pickup-${ticket.public_id || ticket.id}`} style={styles.ticket}>
                      <View style={styles.ticketQr}>
                        {ticket.qr_payload ? <QRCode value={ticket.qr_payload} size={116} backgroundColor="#FFFFFF" color="#141414" quietZone={6} /> : null}
                      </View>
                      <View style={{ flex: 1, gap: 4 }}>
                        <Text style={styles.strong}>{ticket.store?.name || "Boutique Nourú"}</Text>
                        <Text style={styles.muted}>{ticket.store?.address || "Adresse communiquée par la boutique"}</Text>
                        {ticket.store?.phone ? <Text style={styles.muted}>{`Tél. ${ticket.store.phone}`}</Text> : null}
                        <View style={styles.codePill}><Text style={styles.codeText}>{ticket.code || "------"}</Text></View>
                        <Text style={styles.small}>{`Expire le ${ticket.expires_at || "bientôt"}`}</Text>
                      </View>
                    </View>
                  ))}
                </View>
              ) : null}

              {lines.length > 0 ? (
                <>
                  {/* Articles groupés par boutique */}
                  {shopGroups.map((group) => {
                    const ship = group.shipping as (ShopShippingDetail & { amount_pending?: boolean }) | undefined;
                    const plan = ship ? shopPlans[ship.boutique_id] : undefined;
                    const savedAddr = plan?.address_id ? addresses.find((x) => x.id === plan.address_id) : undefined;
                    return (
                      <View key={group.key} style={styles.card}>
                        <View style={styles.shopHead}>
                          <Ionicons name="storefront-outline" size={14} color={styles._text} />
                          <Text style={styles.shopName} numberOfLines={1}>{group.name}</Text>
                          <Text style={styles.shopShip} numberOfLines={1}>{`${group.lines.reduce((n, l) => n + l.qty, 0)} article${group.lines.reduce((n, l) => n + l.qty, 0) > 1 ? "s" : ""}`}</Text>
                        </View>

                        {group.lines.map((l, index) => (
                          <View key={l.id} style={[styles.line, index > 0 ? styles.lineDivider : null]}>
                            <CartProductImage uri={l.image} styles={styles} />
                            <View style={{ flex: 1, gap: 4 }}>
                              <Text style={styles.lineTitle} numberOfLines={2}>{l.title}</Text>
                              {l.sizeName || l.colorName ? (
                                <Text style={styles.small}>{[l.sizeName ? `Taille ${l.sizeName}` : "", l.colorName || ""].filter(Boolean).join(" · ")}</Text>
                              ) : null}
                              <View style={styles.linePriceRow}>
                                <Text style={[styles.linePrice, l.offer ? { color: styles._accent } : null]}>{formatPrice(l.price, l.currency)}</Text>
                                {l.oldPrice > l.price ? <Text style={styles.lineOld}>{formatPrice(l.oldPrice, l.currency)}</Text> : null}
                              </View>
                              {l.offer ? (
                                <View style={styles.offerBadge}>
                                  <Ionicons name="pricetag" size={11} color={styles._accent} />
                                  <Text style={styles.offerBadgeText} numberOfLines={1}>{`Prix négocié ${l.offer.label} · accordé par la boutique`}</Text>
                                </View>
                              ) : null}
                              <View style={styles.lineFoot}>
                                <View style={styles.stepper}>
                                  <Pressable accessibilityRole="button" accessibilityLabel="Diminuer" onPress={() => setQty(l.id, -1)} style={styles.stepBtn} hitSlop={4}>
                                    <Text style={[styles.stepGlyph, l.qty <= 1 ? { color: styles._muted } : null]}>−</Text>
                                  </Pressable>
                                  <Text style={styles.stepValue}>{l.qty}</Text>
                                  <Pressable accessibilityRole="button" accessibilityLabel="Augmenter" onPress={() => setQty(l.id, +1)} style={styles.stepBtn} hitSlop={4}>
                                    <Text style={styles.stepGlyph}>+</Text>
                                  </Pressable>
                                </View>
                                {l.qty > 1 ? <Text style={styles.lineTotal}>{formatPrice(l.price * l.qty, l.currency)}</Text> : <View style={{ flex: 1 }} />}
                                <Pressable accessibilityRole="button" accessibilityLabel="Retirer du panier" onPress={() => void removeLine(l.id)} hitSlop={8} style={styles.removeBtn}>
                                  <Ionicons name="trash-outline" size={15} color={styles._muted} />
                                </Pressable>
                              </View>
                            </View>
                          </View>
                        ))}

                        {ship ? (
                          <ShopShipping
                            shop={ship}
                            savedAddressLabel={savedAddr?.label}
                            format={(amount, currency) => formatPrice(amount, currency || ship.currency)}
                            onMode={(m) => updatePlan(ship.boutique_id, { mode: m, rule_id: undefined })}
                            onPickAddress={() => setAddressSheetShop(ship.boutique_id)}
                            onSelectRule={(ruleId) => updatePlan(ship.boutique_id, { rule_id: ruleId })}
                          />
                        ) : null}
                      </View>
                    );
                  })}

                  {/* Récapitulatif */}
                  <View style={styles.card}>
                    <Text style={styles.cardTitle}>{t("cart.summary")}</Text>
                    <View style={styles.couponRow}>
                      <TextInput
                        value={couponCode}
                        onChangeText={(v) => setCouponCode(v.toUpperCase().replace(/[^A-Z0-9_-]/g, ""))}
                        autoCapitalize="characters"
                        placeholder={t("cart.promoCode")}
                        placeholderTextColor={styles._muted}
                        style={[styles.input, { flex: 1 }]}
                      />
                      <Pressable accessibilityRole="button" onPress={() => void loadQuote(couponCode)} style={styles.couponBtn}>
                        <Text style={styles.couponBtnText}>{t("cart.apply")}</Text>
                      </Pressable>
                    </View>
                    {quote?.coupon?.code ? (
                      <Text style={styles.success}>{(quote.coupon as any).automatic ? `Réduction de la boutique appliquée automatiquement · −${formatPrice(couponDiscount, cartCurrency)}` : `Code ${quote.coupon.code} appliqué · −${formatPrice(couponDiscount, cartCurrency)}`}</Text>
                    ) : couponCode && quoteError ? (
                      <Text style={styles.warning}>{quoteError}</Text>
                    ) : null}

                    <SummaryRow label={t("cart.subtotal")} value={formatPrice(subtotal, cartCurrency)} styles={styles} />
                    {shippingShops.length > 1 && !isPickup ? (
                      shippingShops.map((sh) => (
                        <SummaryRow
                          key={`ship-${sh.boutique_id}`}
                          label={`${sh.mode === "pickup" ? "Retrait" : "Livraison"} · ${sh.name}`}
                          value={sh.status === "unavailable" || sh.status === "address_required" ? "—" : sh.status === "to_confirm" ? "À confirmer" : Number(sh.amount) > 0 ? formatPrice(Number(sh.amount), sh.currency) : sh.mode === "pickup" ? "Gratuit" : "Offerte"}
                          styles={styles}
                        />
                      ))
                    ) : (
                      <SummaryRow label={isPickup ? "Retrait en boutique" : "Livraison"} value={shippingSummary} styles={styles} />
                    )}
                    {couponDiscount > 0 ? <SummaryRow label={(quote?.coupon as any)?.automatic ? "Réduction boutique" : "Code promo"} value={`−${formatPrice(couponDiscount, cartCurrency)}`} styles={styles} positive /> : null}
                    {loyaltyDiscount > 0 ? <SummaryRow label="Points de fidélité" value={`−${formatPrice(loyaltyDiscount, cartCurrency)}`} styles={styles} positive /> : null}
                    <View style={styles.summaryTotal}>
                      <Text style={styles.totalLabel}>{t("cart.total")}</Text>
                      <View style={{ alignItems: "flex-end" }}>
                        <Text style={styles.totalValue}>{formatPrice(total, cartCurrency)}</Text>
                        {approxInDisplay(total) ? <Text style={styles.small}>{approxInDisplay(total)}</Text> : null}
                      </View>
                    </View>
                    {pendingShops.length > 0 && !isPickup ? (
                      <Text style={styles.small}>Hors frais de livraison à confirmer par la boutique.</Text>
                    ) : null}

                    <TextInput
                      value={note}
                      onChangeText={setNote}
                      placeholder={t("cart.note")}
                      placeholderTextColor={styles._muted}
                      style={[styles.input, { minHeight: 44 }]}
                      multiline
                    />
                  </View>

                  {checkoutMessage ? (
                    <View style={styles.notice}><Text style={styles.noticeText}>{checkoutMessage}</Text></View>
                  ) : null}
                </>
              ) : null}

              <View style={{ height: 110 }} />
            </ScrollView>

            {lines.length > 0 ? (
              <View style={styles.checkoutBar}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.small}>Total</Text>
                  <Text style={styles.checkoutTotal} numberOfLines={1}>{formatPrice(total, cartCurrency)}</Text>
                </View>
                <Pressable
                  accessibilityRole="button"
                  disabled={checkoutLoading || blockingShops.length > 0}
                  onPress={handleCheckout}
                  style={[styles.checkoutBtn, checkoutLoading || (!isPickup && unavailableShops.length > 0) ? { opacity: 0.55 } : null]}
                >
                  {checkoutLoading ? <ActivityIndicator color="#FFFFFF" size="small" /> : null}
                  <Text style={styles.checkoutText}>
                    {checkoutLoading ? "Traitement…" : pendingOrderId ? "Finaliser le paiement" : "Passer au paiement"}
                  </Text>
                </Pressable>
              </View>
            ) : null}
          </>
        )}
      </KeyboardAvoidingView>

      <Modal visible={!!paySheet} animationType="slide" transparent statusBarTranslucent navigationBarTranslucent onRequestClose={() => { if (paySheet?.step !== "processing") setPaySheet(null); }}>
        {paySheet?.step === "form" ? (
          <KeyboardAvoidingView behavior={Platform.OS === "ios" ? "padding" : undefined} style={styles.payPage}>
            <View style={[styles.payTopBar, { paddingTop: insets.top }]}>
              <Pressable accessibilityRole="button" accessibilityLabel="Retour au panier" onPress={() => setPaySheet(null)} style={styles.payBackBtn} hitSlop={8}>
                <Text style={styles.payBackText}>‹</Text>
              </Pressable>
              <Text style={styles.payTopTitle}>Paiement</Text>
              <View style={styles.payBackBtn} />
            </View>

            <ScrollView keyboardShouldPersistTaps="handled" contentContainerStyle={styles.payPageContent} showsVerticalScrollIndicator={false}>
              {/* Moyen de paiement */}
              <Text style={styles.paySectionTitle}>Moyen de paiement</Text>
              <View style={styles.paySegment}>
                {([
                  ["card", "Carte"],
                  ["mobile", "Mobile"],
                  ["wallet", "Wallet"],
                  ["points", "Points"],
                ] as const).map(([key, label]) => {
                  const active = payMethod === key;
                  const disabled = (key === "points" && loyaltyChoices.length === 0) || (!!pendingOrderId && (key === "wallet" || key === "points"));
                  return (
                    <Pressable
                      key={key}
                      accessibilityRole="tab"
                      accessibilityState={{ selected: active, disabled }}
                      disabled={disabled}
                      onPress={() => { selectPayMethod(key); setPaySheet({ step: "form" }); }}
                      style={[styles.paySegmentItem, active ? styles.paySegmentItemActive : null, disabled ? { opacity: 0.4 } : null]}
                    >
                      <Text style={[styles.paySegmentText, active ? styles.paySegmentTextActive : null]}>{label}</Text>
                    </Pressable>
                  );
                })}
              </View>

                    {payMethod === "points" && loyaltyChoices.length > 1 ? (
                      <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.chipRow}>
                        {loyaltyChoices.map((opt) => {
                          const active = loyaltyBoutiqueId === opt.boutique_id;
                          return (
                            <Pressable
                              key={`loy-${opt.boutique_id}`}
                              onPress={() => { setLoyaltyBoutiqueId(opt.boutique_id); setLoyaltyPoints(String(opt.available_points)); }}
                              style={[styles.chip, active ? styles.chipActive : null]}
                            >
                              <Text style={[styles.chipText, active ? styles.chipTextActive : null]}>{`${opt.name} · ${opt.available_points.toLocaleString("fr-FR")} pts`}</Text>
                            </Pressable>
                          );
                        })}
                      </ScrollView>
                    ) : null}
                    {payMethod === "points" && Number(quote?.loyalty?.points_to_use || 0) > 0 ? (
                      <Text style={styles.success}>
                        {`${Number(quote?.loyalty?.points_to_use).toLocaleString("fr-FR")} points utilisés · −${formatPrice(loyaltyDiscount, cartCurrency)}${total > 0.001 ? ` · reste ${formatPrice(total, cartCurrency)} en Mobile Money` : ""}`}
                      </Text>
                    ) : null}

              {/* Moyen sélectionné */}
              <View style={styles.paySelected}>
                <Text style={styles.paySelectedBrand}>
                  {payMethod === "card"
                    ? (cardForm.number.replace(/\D/g, "").length >= 2 ? cardBrand(cardForm.number.replace(/\D/g, "")).toUpperCase() : "CARTE")
                    : payMethod === "wallet"
                      ? "WALLET"
                      : payMethod === "points" && total <= 0.001
                        ? "POINTS"
                        : (MOBILE_OPERATORS.find((o) => o.key === mmOperator)?.label ?? "Mobile Money").toUpperCase()}
                </Text>
                <Text style={styles.paySelectedText} numberOfLines={1}>
                  {payMethod === "card"
                    ? (cardForm.number.replace(/\D/g, "").length >= 4 ? `•••• ${cardForm.number.replace(/\D/g, "").slice(-4)}` : "Visa, Mastercard")
                    : payMethod === "wallet"
                      ? "Solde Nourú"
                      : payMethod === "points" && total <= 0.001
                        ? `${Number(quote?.loyalty?.points_to_use || 0).toLocaleString("fr-FR")} points`
                        : (paymentPhone.replace(/^\+?243/, "").length ? `+243 ${paymentPhone.replace(/^\+?243/, "")}` : "Numéro à saisir")}
                </Text>
              </View>

              {payMethod === "mobile" || (payMethod === "points" && total > 0.001) ? (
                <View style={{ gap: 10 }}>
                  {payMethod === "points" ? (
                    <Text style={styles.small}>{`Vos points couvrent ${formatPrice(loyaltyDiscount, cartCurrency)}. Le reste est payé en Mobile Money.`}</Text>
                  ) : null}
                  <Text style={styles.fieldLabel}>Opérateur</Text>
                  <View style={styles.operatorGrid}>
                    {MOBILE_OPERATORS.map((op) => {
                      const active = mmOperator === op.key;
                      return (
                        <Pressable
                          key={op.key}
                          accessibilityRole="radio"
                          accessibilityState={{ selected: active }}
                          onPress={() => setMmOperator(op.key)}
                          style={[styles.operatorItem, active ? styles.operatorItemActive : null]}
                        >
                          <Text style={[styles.operatorText, active ? styles.operatorTextActive : null]}>{op.label}</Text>
                        </Pressable>
                      );
                    })}
                  </View>
                  <Text style={styles.fieldLabel}>Numéro de téléphone</Text>
                  <View style={styles.phoneRow}>
                    <Text style={styles.phonePrefix}>+243</Text>
                    <TextInput
                      value={paymentPhone.replace(/^\+?243/, "")}
                      onChangeText={(v) => setPaymentPhone("+243" + v.replace(/\D/g, ""))}
                      keyboardType="phone-pad"
                      placeholder={`${MOBILE_OPERATORS.find((o) => o.key === mmOperator)?.prefixes[0] ?? "81"}X XXX XXX`}
                      placeholderTextColor={styles._muted}
                      style={styles.phoneInput}
                      maxLength={9}
                    />
                  </View>
                  <Text style={styles.small}>
                    {`Vous recevrez une demande de confirmation sur ce numéro. Validez-la avec votre code secret ${MOBILE_OPERATORS.find((o) => o.key === mmOperator)?.label ?? ""}.`}
                  </Text>
                </View>
              ) : payMethod === "card" ? (
                <View style={{ gap: 10 }}>
                  <Text style={styles.fieldLabel}>Numéro de carte</Text>
                  <View style={styles.phoneRow}>
                    <TextInput
                      value={cardForm.number}
                      onChangeText={(v) => setCardForm((c) => ({ ...c, number: formatCardNumber(v) }))}
                      keyboardType="number-pad"
                      placeholder="1234 5678 9012 3456"
                      placeholderTextColor={styles._muted}
                      style={styles.phoneInput}
                      autoComplete="cc-number"
                    />
                    {cardForm.number.replace(/\D/g, "").length >= 2 ? (
                      <Text style={styles.cardBrand}>{cardBrand(cardForm.number.replace(/\D/g, ""))}</Text>
                    ) : null}
                  </View>
                  <Text style={styles.fieldLabel}>Nom sur la carte</Text>
                  <TextInput
                    value={cardForm.name}
                    onChangeText={(v) => setCardForm((c) => ({ ...c, name: v.toUpperCase() }))}
                    autoCapitalize="characters"
                    placeholder="JEAN MUKENDI"
                    placeholderTextColor={styles._muted}
                    style={styles.input}
                    autoComplete="cc-name"
                  />
                  <View style={styles.inputRow}>
                    <View style={{ flex: 1, gap: 6 }}>
                      <Text style={styles.fieldLabel}>Expiration</Text>
                      <TextInput
                        value={cardForm.exp}
                        onChangeText={(v) => setCardForm((c) => ({ ...c, exp: formatExpiry(v) }))}
                        keyboardType="number-pad"
                        placeholder="MM/AA"
                        placeholderTextColor={styles._muted}
                        style={styles.input}
                        maxLength={5}
                      />
                    </View>
                    <View style={{ flex: 1, gap: 6 }}>
                      <Text style={styles.fieldLabel}>CVV</Text>
                      <TextInput
                        value={cardForm.cvv}
                        onChangeText={(v) => setCardForm((c) => ({ ...c, cvv: v.replace(/\D/g, "").slice(0, 4) }))}
                        keyboardType="number-pad"
                        placeholder="123"
                        placeholderTextColor={styles._muted}
                        style={styles.input}
                        secureTextEntry
                        maxLength={4}
                      />
                    </View>
                  </View>
                  <Text style={styles.small}>Les données de votre carte ne sont pas enregistrées par Nourú.</Text>
                </View>
              ) : payMethod === "wallet" ? (
                <View style={styles.infoBox}>
                  <Text style={styles.strong}>Paiement depuis votre Wallet Nourú</Text>
                  <Text style={styles.muted}>Le montant est débité immédiatement de votre solde. Si le solde est insuffisant, aucun débit n'est effectué.</Text>
                </View>
              ) : (
                <View style={styles.infoBox}>
                  <Text style={styles.strong}>{`${Number(quote?.loyalty?.points_to_use || 0).toLocaleString("fr-FR")} points utilisés`}</Text>
                  <Text style={styles.muted}>Vos points couvrent la totalité de la commande. Aucun autre paiement n'est nécessaire.</Text>
                </View>
              )}

              {/* Adresse */}
              <View style={styles.paySectionHead}>
                <Text style={styles.paySectionTitle}>{isPickup ? "Retrait" : "Adresse de livraison"}</Text>
                <Pressable accessibilityRole="button" onPress={() => setPaySheet(null)} hitSlop={8}>
                  <Text style={styles.payLink}>Modifier</Text>
                </Pressable>
              </View>
              <View style={styles.payAddress}>
                <Text style={styles.payAddressLabel}>{isPickup ? "Retrait en boutique" : "Domicile"}</Text>
                <Text style={styles.payAddressLine} numberOfLines={2}>
                  {isPickup
                    ? (deliveryAddress.pickupPoint || shopGroups.map((g) => g.name).join(", ") || "Boutique du vendeur")
                    : ([deliveryAddress.address, deliveryAddress.commune, deliveryAddress.city].filter(Boolean).join(", ") || "Adresse à compléter dans le panier")}
                </Text>
              </View>

              {/* Récapitulatif */}
              <Text style={styles.paySectionTitle}>Récapitulatif</Text>
              <View style={styles.paySummary}>
                <SummaryRow label={t("cart.subtotal")} value={formatPrice(subtotal, cartCurrency)} styles={styles} />
                <SummaryRow label={isPickup ? "Retrait en boutique" : "Livraison"} value={shippingSummary} styles={styles} />
                {couponDiscount > 0 ? <SummaryRow label="Code promo" value={`−${formatPrice(couponDiscount, cartCurrency)}`} styles={styles} positive /> : null}
                {loyaltyDiscount > 0 ? <SummaryRow label="Points de fidélité" value={`−${formatPrice(loyaltyDiscount, cartCurrency)}`} styles={styles} positive /> : null}
                <View style={styles.summaryTotal}>
                  <Text style={styles.totalLabel}>Total</Text>
                  <Text style={styles.totalValue}>{formatPrice(total, cartCurrency)}</Text>
                </View>
              </View>

              <View style={styles.testBanner}>
                <Text style={styles.testBannerText}>Mode test : aucun montant réel n'est débité.</Text>
              </View>
            </ScrollView>

            <View style={[styles.payFooter, { paddingBottom: Math.max(insets.bottom, 10) + 6 }]}>
              {paySheet.fieldError ? <Text style={styles.warning}>{paySheet.fieldError}</Text> : null}
              <Pressable accessibilityRole="button" onPress={() => void submitPayment()} style={({ pressed }) => [styles.placeOrderBtn, pressed ? { opacity: 0.9 } : null]}>
                <Text style={styles.placeOrderText}>{`Payer ${formatPrice(total, cartCurrency)}`}</Text>
              </Pressable>
            </View>
          </KeyboardAvoidingView>
        ) : (
        <KeyboardAvoidingView behavior={Platform.OS === "ios" ? "padding" : undefined} style={styles.sheetBackdrop}>
          <View style={[styles.sheet, { paddingBottom: insets.bottom }]}>
            {paySheet?.step === "processing" ? (
              <View style={styles.sheetState}>
                <ActivityIndicator size="large" color={styles._accent} />
                <Text style={styles.sheetTitle}>
                  {paySheet.method === "mobile_money" ? "En attente de confirmation" : paySheet.method === "card" ? "Vérification de la carte" : "Traitement du paiement"}
                </Text>
                <Text style={styles.stateText}>
                  {paySheet.method === "mobile_money"
                    ? `Validez la demande envoyée au +243 ${paymentPhone.replace(/^\+?243/, "")} avec votre code secret.`
                    : paySheet.method === "card"
                      ? "Nous vérifions le paiement auprès de votre banque. Ne fermez pas l'application."
                      : "Merci de patienter quelques secondes."}
                </Text>
              </View>
            ) : paySheet?.step === "success" ? (
              <ScrollView contentContainerStyle={styles.sheetContent}>
                <View style={styles.resultMark}><Text style={styles.resultMarkText}>✓</Text></View>
                <Text style={[styles.sheetTitle, { textAlign: "center" }]}>Paiement confirmé</Text>
                <Text style={[styles.stateText, { alignSelf: "center" }]}>
                  {`Merci${user?.name ? " " + String(user.name).split(" ")[0] : ""}. Votre commande ${paySheet.receipt.orderId} est confirmée. ` +
                    (paySheet.receipt.pickup
                      ? "Votre QR Code de retrait est disponible dans le panier : présentez-le en boutique."
                      : "La boutique prépare votre colis et vous serez notifié à chaque étape de la livraison.")}
                </Text>
                <View style={styles.receipt}>
                  <SummaryRow label="Montant payé" value={paySheet.receipt.amount} styles={styles} />
                  <SummaryRow label="Moyen de paiement" value={paySheet.receipt.method} styles={styles} />
                  <SummaryRow label="Référence" value={paySheet.receipt.reference} styles={styles} />
                  <SummaryRow label="Date" value={paySheet.receipt.date} styles={styles} />
                </View>
                {paySheet.receipt.notified ? <Text style={[styles.small, { textAlign: "center" }]}>Une confirmation vous a été envoyée dans vos notifications.</Text> : null}
                <Pressable accessibilityRole="button" onPress={() => setPaySheet(null)} style={styles.payBtn}>
                  <Text style={styles.payBtnText}>Terminer</Text>
                </Pressable>
              </ScrollView>
            ) : paySheet?.step === "failure" ? (
              <ScrollView contentContainerStyle={styles.sheetContent}>
                <View style={[styles.resultMark, styles.resultMarkFail]}><Text style={styles.resultMarkText}>!</Text></View>
                <Text style={[styles.sheetTitle, { textAlign: "center" }]}>Paiement non abouti</Text>
                <Text style={[styles.stateText, { alignSelf: "center" }]}>{paySheet.error}</Text>
                <View style={styles.infoBox}>
                  <Text style={styles.muted}>
                    {pendingOrderId
                      ? `Aucun montant n'a été débité. Votre commande ${pendingOrderId} reste réservée 30 minutes : vous pouvez réessayer ou choisir un autre moyen de paiement.`
                      : "Aucun montant n'a été débité. Vos articles sont toujours dans votre panier."}
                  </Text>
                </View>
                {paySheet.retryable ? (
                  <Pressable accessibilityRole="button" onPress={() => setPaySheet({ step: "form" })} style={styles.payBtn}>
                    <Text style={styles.payBtnText}>Réessayer</Text>
                  </Pressable>
                ) : null}
                <Pressable accessibilityRole="button" onPress={() => setPaySheet(null)} style={styles.secondaryBtn}>
                  <Text style={styles.secondaryBtnText}>Changer de moyen de paiement</Text>
                </Pressable>
              </ScrollView>
            ) : null}
          </View>
        </KeyboardAvoidingView>
        )}
      </Modal>
    </View>
  );
}

function SummaryRow({ label, value, styles, positive }: { label: string; value: string; styles: ReturnType<typeof makeStyles>; positive?: boolean }) {
  return (
    <View style={styles.summaryRow}>
      <Text style={styles.summaryLabel}>{label}</Text>
      <Text style={[styles.summaryValue, positive ? { color: styles._success } : null]}>{value}</Text>
    </View>
  );
}

function CartProductImage({ uri, styles }: { uri: string; styles: ReturnType<typeof makeStyles> }) {
  const [failed, setFailed] = useState(false);
  useEffect(() => setFailed(false), [uri]);
  return (
    <View style={styles.thumb}>
      {uri && !failed ? <Image source={{ uri }} style={StyleSheet.absoluteFillObject} resizeMode="cover" onError={() => setFailed(true)} /> : null}
    </View>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0E0E10" : "#F6F5F2";
  const card = isDark ? "#151517" : "#FFFFFF";
  const surface = isDark ? "#1B1B1E" : "#F1F0ED";
  const border = isDark ? "#2A2A2F" : "#E7E5E0";
  const text = isDark ? "#F4F4F5" : "#141414";
  const muted = isDark ? "#A1A1AA" : "#6B6B6B";
  const accent = "#C8441A";
  const ink = isDark ? "#F4F4F5" : "#141414";
  const onInk = isDark ? "#141414" : "#FFFFFF";
  const success = "#15803D";
  const danger = "#B91C1C";

  return {
    _text: text,
    _muted: muted,
    _accent: accent,
    _success: success,
    _danger: danger,
    ...StyleSheet.create({
      root: { flex: 1, backgroundColor: bg },
      topBar: { flexDirection: "row", alignItems: "center", gap: 10, paddingHorizontal: 12, paddingVertical: 10, backgroundColor: card, borderBottomWidth: StyleSheet.hairlineWidth, borderBottomColor: border },
      backBtn: { width: 36, height: 36, borderRadius: 18, alignItems: "center", justifyContent: "center", backgroundColor: surface },
      backText: { color: text, fontSize: 24, lineHeight: 26, fontWeight: "600", marginTop: -2 },
      topTitle: { flex: 1, color: text, fontSize: 16, fontWeight: "900", letterSpacing: -0.2 },
      topCount: { color: muted, fontSize: 13 },
      scroll: { padding: 12, gap: 10, width: "100%", maxWidth: 760, alignSelf: "center" },

      centerState: { flex: 1, alignItems: "center", justifyContent: "center", padding: 28, gap: 10 },
      stateTitle: { color: text, fontSize: 17, fontWeight: "800", textAlign: "center" },
      stateText: { color: muted, fontSize: 13.5, lineHeight: 19, textAlign: "center" },
      primaryBtn: { marginTop: 6, backgroundColor: ink, borderRadius: 12, paddingHorizontal: 26, paddingVertical: 12 },
      primaryBtnText: { color: onInk, fontSize: 14, fontWeight: "800" },

      card: { backgroundColor: card, borderRadius: 14, borderWidth: 1, borderColor: border, padding: 12, gap: 10 },
      cardTitle: { color: text, fontSize: 14.5, fontWeight: "900" },
      muted: { color: muted, fontSize: 12, lineHeight: 17 },
      small: { color: muted, fontSize: 11.5, lineHeight: 15 },
      strong: { color: text, fontSize: 14, fontWeight: "800" },
      warning: { color: danger, fontSize: 12.5, lineHeight: 17, fontWeight: "600" },
      success: { color: success, fontSize: 12.5, fontWeight: "700" },

      segment: { flexDirection: "row", gap: 8 },
      segmentItem: { flex: 1, borderRadius: 12, borderWidth: 1.5, borderColor: border, paddingVertical: 10, paddingHorizontal: 12, gap: 2 },
      segmentItemActive: { borderColor: ink, backgroundColor: surface },
      segmentTitle: { color: text, fontSize: 14, fontWeight: "700" },
      segmentTitleActive: { fontWeight: "900" },
      segmentSub: { color: muted, fontSize: 12 },
      segmentSubActive: { color: text },

      input: { borderRadius: 10, borderWidth: 1, borderColor: border, backgroundColor: card, color: text, fontSize: 13, paddingHorizontal: 11, paddingVertical: 8 },
      inputRow: { flexDirection: "row", gap: 8 },
      chipRow: { gap: 6 },
      chip: { borderRadius: 999, borderWidth: 1, borderColor: border, paddingHorizontal: 12, paddingVertical: 6 },
      chipActive: { backgroundColor: ink, borderColor: ink },
      chipText: { color: text, fontSize: 12.5, fontWeight: "600" },
      chipTextActive: { color: onInk },
      zoneChip: { borderRadius: 10, borderWidth: 1, borderColor: border, paddingHorizontal: 10, paddingVertical: 7, maxWidth: 220, gap: 1 },
      zoneAmount: { color: muted, fontSize: 11.5, fontWeight: "700" },

      shopHead: { flexDirection: "row", alignItems: "center", gap: 6 },
      shopName: { flex: 1, color: text, fontSize: 13.5, fontWeight: "900" },
      shopShip: { color: muted, fontSize: 11.5 },
      freeHint: { color: accent, fontSize: 12, fontWeight: "600" },
      line: { flexDirection: "row", gap: 9 },
      lineDivider: { borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: border, paddingTop: 10 },
      thumb: { width: 60, height: 60, borderRadius: 10, backgroundColor: surface, overflow: "hidden" },
      lineTitle: { color: text, fontSize: 12.5, lineHeight: 16, fontWeight: "600" },
      linePriceRow: { flexDirection: "row", alignItems: "baseline", gap: 8 },
      linePrice: { color: text, fontSize: 13.5, fontWeight: "900" },
      offerBadge: { flexDirection: "row", alignItems: "center", gap: 4, alignSelf: "flex-start", backgroundColor: "rgba(200,68,26,0.1)", borderRadius: 6, paddingHorizontal: 6, paddingVertical: 2 },
      offerBadgeText: { color: accent, fontSize: 10.5, fontWeight: "800" },
      discussBtn: { flexDirection: "row", alignItems: "center", gap: 4, alignSelf: "flex-start" },
      discussText: { color: accent, fontSize: 11, fontWeight: "800" },
      lineOld: { color: muted, fontSize: 11.5, textDecorationLine: "line-through" },
      lineTotal: { flex: 1, color: muted, fontSize: 11.5, fontWeight: "700", textAlign: "right", marginRight: 8 },
      removeBtn: { width: 28, height: 28, borderRadius: 14, alignItems: "center", justifyContent: "center", backgroundColor: surface },
      lineFoot: { flexDirection: "row", alignItems: "center", gap: 6, marginTop: 1 },
      stepper: { flexDirection: "row", alignItems: "center", borderRadius: 10, borderWidth: 1, borderColor: border },
      stepBtn: { width: 28, height: 26, alignItems: "center", justifyContent: "center" },
      stepGlyph: { color: text, fontSize: 16, fontWeight: "700" },
      stepValue: { minWidth: 22, textAlign: "center", color: text, fontSize: 13, fontWeight: "800" },
      removeText: { color: muted, fontSize: 12.5, fontWeight: "600", textDecorationLine: "underline" },

      payList: { gap: 8 },
      payItem: { flexDirection: "row", alignItems: "center", gap: 10, borderRadius: 12, borderWidth: 1.5, borderColor: border, paddingHorizontal: 11, paddingVertical: 9 },
      payItemActive: { borderColor: ink, backgroundColor: surface },
      radio: { width: 20, height: 20, borderRadius: 10, borderWidth: 2, borderColor: border, alignItems: "center", justifyContent: "center" },
      radioActive: { borderColor: accent },
      radioDot: { width: 10, height: 10, borderRadius: 5, backgroundColor: accent },
      payTitle: { color: text, fontSize: 13, fontWeight: "800" },
      phoneRow: { flexDirection: "row", alignItems: "center", borderRadius: 10, borderWidth: 1, borderColor: border, overflow: "hidden" },
      phonePrefix: { color: text, fontSize: 14, fontWeight: "700", paddingHorizontal: 12, paddingVertical: 10, backgroundColor: surface },
      phoneInput: { flex: 1, color: text, fontSize: 14, paddingHorizontal: 12, paddingVertical: 10 },
      couponRow: { flexDirection: "row", gap: 8 },
      couponBtn: { borderRadius: 10, backgroundColor: ink, paddingHorizontal: 16, alignItems: "center", justifyContent: "center" },
      couponBtnText: { color: onInk, fontSize: 13, fontWeight: "800" },

      summaryRow: { flexDirection: "row", justifyContent: "space-between", gap: 12 },
      summaryLabel: { color: muted, fontSize: 12.5 },
      summaryValue: { color: text, fontSize: 12.5, fontWeight: "800" },
      summaryTotal: { flexDirection: "row", justifyContent: "space-between", alignItems: "baseline", borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: border, paddingTop: 10 },
      totalLabel: { color: text, fontSize: 13.5, fontWeight: "900" },
      totalValue: { color: text, fontSize: 17, fontWeight: "900", letterSpacing: -0.3 },

      notice: { borderRadius: 12, backgroundColor: surface, padding: 12 },
      noticeText: { color: text, fontSize: 13, lineHeight: 18 },

      ticket: { flexDirection: "row", gap: 12, borderRadius: 12, borderWidth: 1, borderColor: border, padding: 12 },
      ticketQr: { width: 132, height: 132, alignItems: "center", justifyContent: "center", backgroundColor: "#FFFFFF", borderRadius: 10 },
      codePill: { alignSelf: "flex-start", borderRadius: 8, backgroundColor: ink, paddingHorizontal: 10, paddingVertical: 5, marginTop: 4 },
      codeText: { color: onInk, fontSize: 15, fontWeight: "900", letterSpacing: 2 },

      checkoutBar: { flexDirection: "row", alignItems: "center", gap: 12, paddingHorizontal: 16, paddingTop: 10, paddingBottom: 14, backgroundColor: card, borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: border },
      checkoutTotal: { color: text, fontSize: 17, fontWeight: "900", letterSpacing: -0.3 },
      checkoutBtn: { flexDirection: "row", alignItems: "center", gap: 8, borderRadius: 22, backgroundColor: accent, paddingHorizontal: 20, height: 44, justifyContent: "center" },
      checkoutText: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },

      modalRoot: { flex: 1, backgroundColor: card },
      sheetBackdrop: { flex: 1, backgroundColor: "rgba(0,0,0,0.45)", justifyContent: "flex-end" },
      sheet: { backgroundColor: card, borderTopLeftRadius: 22, borderTopRightRadius: 22, maxHeight: "92%", minHeight: 320 },
      sheetContent: { padding: 20, paddingBottom: 30, gap: 14 },
      sheetHead: { flexDirection: "row", alignItems: "flex-start", gap: 12 },
      sheetTitle: { color: text, fontSize: 19, fontWeight: "800", letterSpacing: -0.3 },
      sheetAmount: { color: text, fontSize: 26, fontWeight: "900", letterSpacing: -0.6, marginTop: 2 },
      sheetState: { alignItems: "center", justifyContent: "center", gap: 14, padding: 32, minHeight: 300 },
      fieldLabel: { color: text, fontSize: 13, fontWeight: "700" },
      operatorGrid: { flexDirection: "row", flexWrap: "wrap", gap: 8 },
      operatorItem: { width: "48%", flexGrow: 1, borderRadius: 12, borderWidth: 1.5, borderColor: border, paddingVertical: 12, alignItems: "center" },
      operatorItemActive: { borderColor: ink, backgroundColor: surface },
      operatorText: { color: text, fontSize: 14, fontWeight: "600" },
      operatorTextActive: { fontWeight: "900" },
      cardBrand: { color: text, fontSize: 12.5, fontWeight: "900", paddingHorizontal: 12 },
      infoBox: { borderRadius: 12, backgroundColor: surface, padding: 14, gap: 4 },
      testBanner: { borderRadius: 10, borderWidth: 1, borderStyle: "dashed", borderColor: accent, paddingVertical: 8, paddingHorizontal: 12 },
      testBannerText: { color: accent, fontSize: 12, fontWeight: "700", textAlign: "center" },
      payBtn: { borderRadius: 14, backgroundColor: accent, height: 52, alignItems: "center", justifyContent: "center" },
      payBtnText: { color: "#FFFFFF", fontSize: 16, fontWeight: "900" },
      secondaryBtn: { borderRadius: 14, borderWidth: 1.5, borderColor: border, height: 48, alignItems: "center", justifyContent: "center" },
      secondaryBtnText: { color: text, fontSize: 14, fontWeight: "800" },
      resultMark: { alignSelf: "center", width: 64, height: 64, borderRadius: 32, backgroundColor: success, alignItems: "center", justifyContent: "center", marginTop: 6 },
      resultMarkFail: { backgroundColor: danger },
      resultMarkText: { color: "#FFFFFF", fontSize: 30, fontWeight: "900" },
      receipt: { borderRadius: 12, borderWidth: 1, borderColor: border, padding: 14, gap: 10 },
      modalHeader: { flexDirection: "row", alignItems: "center", gap: 10, paddingHorizontal: 12, paddingTop: 44, paddingBottom: 10, borderBottomWidth: StyleSheet.hairlineWidth, borderBottomColor: border },

      // Page Paiement (checkout)
      payPage: { flex: 1, backgroundColor: card },
      payTopBar: { flexDirection: "row", alignItems: "center", paddingHorizontal: 12, paddingBottom: 8, borderBottomWidth: StyleSheet.hairlineWidth, borderBottomColor: border },
      payBackBtn: { width: 40, height: 40, alignItems: "center", justifyContent: "center" },
      payBackText: { color: text, fontSize: 32, lineHeight: 34, fontWeight: "400" },
      payTopTitle: { flex: 1, textAlign: "center", color: text, fontSize: 17, fontWeight: "800" },
      payPageContent: { padding: 16, paddingBottom: 24, gap: 12 },
      paySectionHead: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
      paySectionTitle: { color: text, fontSize: 15, fontWeight: "800", marginTop: 4 },
      payLink: { color: accent, fontSize: 13, fontWeight: "800" },
      payAddress: { borderRadius: 14, backgroundColor: surface, padding: 14, gap: 3 },
      payAddressLabel: { color: text, fontSize: 14, fontWeight: "800" },
      payAddressLine: { color: muted, fontSize: 13, lineHeight: 18 },
      paySegment: { flexDirection: "row", backgroundColor: surface, borderRadius: 14, padding: 4, gap: 4 },
      paySegmentItem: { flex: 1, height: 40, borderRadius: 11, alignItems: "center", justifyContent: "center" },
      paySegmentItemActive: { backgroundColor: ink },
      paySegmentText: { color: text, fontSize: 13, fontWeight: "700" },
      paySegmentTextActive: { color: onInk, fontWeight: "900" },
      paySelected: { flexDirection: "row", alignItems: "center", gap: 12, borderRadius: 14, borderWidth: 1, borderColor: border, paddingHorizontal: 14, paddingVertical: 14 },
      paySelectedBrand: { color: text, fontSize: 13, fontWeight: "900", letterSpacing: 0.6 },
      paySelectedText: { flex: 1, color: muted, fontSize: 13.5, fontWeight: "600" },
      paySummary: { borderRadius: 14, borderWidth: 1, borderColor: border, padding: 14, gap: 10 },
      payFooter: { paddingHorizontal: 16, paddingTop: 10, gap: 8, backgroundColor: card, borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: border },
      placeOrderBtn: { height: 54, borderRadius: 16, backgroundColor: ink, alignItems: "center", justifyContent: "center" },
      placeOrderText: { color: onInk, fontSize: 16, fontWeight: "900" },
    }),
  };
}
