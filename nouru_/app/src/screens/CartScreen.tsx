import React, { useCallback, useEffect, useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
  ActivityIndicator,
  Alert,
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

import { useTheme } from "../context/ThemeContext";
import { useAuth } from "../auth/AuthContext";
import { useCart } from "../context/CartContext";
import { apiGetJson, apiPostForm, apiPostJson } from "../api/http";
import { endpoints } from "../api/endpoints";
import { createPaymentIntent } from "../api/affiliateWallet";
import { resolveMediaUri } from "../utils/mediaUrl";
import { DisplayCurrency, convertCurrencyAmount, formatInCurrency, toUsdAmount, useCurrency } from "../context/CurrencyContext";

type Props = {
  cartCount: number;
  onClearCart: () => void;
  onBack?: () => void;
  onLogin?: () => void;
};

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
};

type CartListPayload = {
  success: boolean;
  items?: CartItemPayload[];
  count?: number;
};

type DeliveryType = "HOME_DELIVERY" | "EXPRESS_DELIVERY" | "STORE_PICKUP" | "VENDOR_PICKUP";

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
    shops?: Array<{
      boutique_id: number;
      name: string;
      amount: number;
      currency: string;
      rule_id?: number;
      zone_label?: string;
      delivery_scope?: string;
      selected_manually?: boolean;
      store?: { name?: string; address?: string; phone?: string };
      available_immediately?: boolean;
      estimated_label?: string;
      choices?: Array<{ rule_id: number; label: string; amount: number; currency: string; delivery_scope?: string; country?: string; province?: string; city?: string; commune?: string; quartier?: string; pickup_point?: string }>;
    }>;
  };
  shipping_amount?: number;
  discount_total?: number;
  coupon?: { id?: number; code?: string; discount_amount?: number; boutique_id?: number; target_group?: string };
  loyalty?: { boutique_id?: number; points_to_use?: number; available_points?: number; discount_amount?: number; points_per_currency?: number };
  loyalty_options?: Array<{ boutique_id: number; name: string; currency: string; subtotal: number; available_points: number; points_per_currency: number; max_discount: number }>;
  shop_subtotals?: Array<{ boutique_id: number; name: string; currency: string; subtotal: number }>;
};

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

function normalizeDisplayCurrency(value?: string | null): DisplayCurrency {
  const upper = String(value || "").toUpperCase();
  return upper === "USD" || upper === "EUR" || upper === "CDF" ? upper : "CDF";
}

export default function CartScreen({ cartCount: _cartCount, onClearCart, onBack, onLogin }: Props) {
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);
  const { user, sessionId } = useAuth();
  const { refresh: refreshCart } = useCart();
  const { displayCurrency } = useCurrency();

  const [lines, setLines] = useState<CartLine[]>([]);
  const [note, setNote] = useState("");
  const [loading, setLoading] = useState(false);
  const [checkoutLoading, setCheckoutLoading] = useState(false);
  const [checkoutMessage, setCheckoutMessage] = useState<string | null>(null);
  const [refreshing, setRefreshing] = useState(false);
  const [paymentProvider, setPaymentProvider] = useState<"maxicash" | "wallet" | "points" | "flutterwave" | "cod">("maxicash");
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

  const formatPrice = useCallback(
    (amount: number, sourceCurrency?: string | null) => {
      const source = normalizeDisplayCurrency(sourceCurrency || cartCurrency);
      return formatInCurrency(toUsdAmount(Number(amount) || 0, source), displayCurrency);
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
      endpoints.products.mobileOrders.path + "?action=cart_quote&coupon_code=" + encodeURIComponent((nextCouponCode ?? couponCode).trim().toUpperCase()) + "&loyalty_points=" + encodeURIComponent(String(Number(nextLoyaltyPoints ?? loyaltyPoints) || 0)) + "&loyalty_boutique_id=" + encodeURIComponent(String((nextLoyaltyBoutiqueId ?? loyaltyBoutiqueId) || 0)) + "&shipping_rule_ids=" + encodeURIComponent(JSON.stringify(shippingRuleSelections)) + "&" + deliveryQuery,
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
  }, [couponCode, deliveryAddress, deliveryType, loyaltyBoutiqueId, loyaltyPoints, sessionId, shippingRuleSelections, user]);

  const load = useCallback(async () => {
    if (!user) {
      setLines([]);
      return;
    }
    setLoading(true);
    const [res] = await Promise.all([
      apiGetJson<CartListPayload>(endpoints.products.cartList.path, { sessionId, timeoutMs: 8000 }),
    ]);
    setLoading(false);
    if (res.ok && res.data?.success) {
      const mapped: CartLine[] = (res.data.items ?? []).map((it) => ({
        id: `p-${it.product_id}`,
        productId: it.product_id,
        title: it.name,
        shop: it.boutique_name || "",
        price: Number(it.price) || 0,
        oldPrice: Number(it.old_price) || 0,
        currency: it.currency || "CDF",
        qty: Math.max(1, Number(it.qty) || 1),
        selected: true,
        image: resolveMediaUri(it.image_url),
        sizeName: it.size_name,
        colorName: it.color_name,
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
    const timer = setTimeout(() => {
      void loadQuote();
    }, 250);
    return () => clearTimeout(timer);
  }, [couponCode, loyaltyBoutiqueId, loyaltyPoints, lines.length, loadQuote, shippingRuleSelections, user]);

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
    if (lines.filter((line) => line.selected).length === 0) {
      setCheckoutMessage("Sélectionnez au moins un article.");
      return;
    }
    if (!shippingReady && deliveryType !== "STORE_PICKUP" && deliveryType !== "VENDOR_PICKUP") {
      await loadQuote();
      if (!quote?.shipping?.ready) {
        setCheckoutMessage(shippingError || quoteError || "Choisissez une zone de livraison disponible.");
        return;
      }
    }
    if (paymentProvider === "points" && Number(quote?.loyalty?.points_to_use || 0) <= 0) {
      setCheckoutMessage("Sélectionnez une boutique et saisissez les points de fidélité à utiliser avant de payer avec vos points.");
      return;
    }
    setCheckoutLoading(true);
    setCheckoutMessage(null);
    if (pendingOrderId) {
      await openPaymentForOrder(pendingOrderId);
      return;
    }
    const orderPaymentMethod =
      paymentProvider === "cod"
        ? "COD"
        : paymentProvider === "wallet"
          ? "Wallet NOURU"
          : paymentProvider === "flutterwave"
            ? "Flutterwave"
            : paymentProvider === "points" && total <= 0.001
              ? "Points fidélité"
              : "MaxiCash";
    const res = await apiPostJson<CreateOrderPayload>(
      endpoints.products.mobileOrders.path,
      {
        action: "create_order",
        note,
        payment_method: orderPaymentMethod,
        coupon_code: couponCode.trim().toUpperCase(),
        loyalty_points: Number(loyaltyPoints) || 0,
        loyalty_boutique_id: loyaltyBoutiqueId || 0,
        delivery_type: deliveryType,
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
    if (!res.ok || !res.data.success) {
      setCheckoutLoading(false);
      const error = res.ok ? res.data.error : res.error;
      setCheckoutMessage(error || "Commande impossible pour le moment.");
      return;
    }
    const orderId = res.data.order?.payment_id || "";
    if (!orderId) {
      setCheckoutLoading(false);
      setCheckoutMessage("Commande créée, mais référence de paiement absente.");
      return;
    }
    if (paymentProvider === "cod" || res.data.order?.requires_online_payment === false) {
      const tickets = res.data.order?.pickup_tickets || [];
      const settledProvider = res.data.order?.payment_provider || paymentProvider;
      setPickupTickets(tickets);
      setPendingOrderId("");
      setLines([]);
      setNote("");
      refreshCart();
      onClearCart();
      setCheckoutLoading(false);
      setCheckoutMessage(
        tickets.length > 0
          ? "Commande confirmée. Présentez votre QR Code en boutique."
          : settledProvider === "wallet"
            ? "Commande " + orderId + " payée avec Wallet NOURU."
            : settledProvider === "points"
              ? "Commande " + orderId + " réglée avec vos points de fidélité."
              : "Commande " + orderId + " confirmée. Paiement à la livraison enregistré."
      );
      return;
    }
    setPendingOrderId(orderId);
    await openPaymentForOrder(orderId);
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

  return (
    <View style={styles.root}>
      {/* Top bar */}
      <View style={styles.topBar}>
        <Pressable accessibilityRole="button" onPress={onBack} style={styles.iconBtn}>
          <Ionicons name="chevron-back" size={18} color={styles._text} />
        </Pressable>
        <Text style={styles.topTitle}>Mon panier</Text>
        <View style={styles.topBarRight}>
          <Pressable accessibilityRole="button" style={styles.iconBtn}>
            <Ionicons name="heart-outline" size={16} color={styles._text} />
          </Pressable>
          <Pressable accessibilityRole="button" style={styles.iconBtn}>
            <Ionicons name="ellipsis-horizontal" size={16} color={styles._text} />
          </Pressable>
        </View>
      </View>

      <KeyboardAvoidingView behavior={Platform.OS === "ios" ? "padding" : undefined} style={{ flex: 1 }}>
        {!user ? (
          <View style={{ flex: 1, alignItems: "center", justifyContent: "center", padding: 24, gap: 8 }}>
            <Ionicons name="bag-outline" size={42} color={styles._muted} />
            <Text style={{ color: styles._text, fontSize: 14, fontWeight: "800", marginTop: 8 }}>Connectez-vous pour voir votre panier</Text>
            <Pressable accessibilityRole="button" onPress={onLogin} style={[styles.checkoutBtn, { paddingHorizontal: 28, paddingVertical: 12, marginTop: 8 }]}>
              <Text style={styles.checkoutText}>Se connecter</Text>
            </Pressable>
          </View>
        ) : loading && lines.length === 0 ? (
          <View style={{ flex: 1, alignItems: "center", justifyContent: "center" }}>
            <ActivityIndicator color="#A855F7" />
          </View>
        ) : lines.length === 0 ? (
          <View style={styles.emptyState}>
            <View style={styles.emptyStateIcon}>
              <Ionicons name="bag-outline" size={24} color="#A855F7" />
            </View>
            <Text style={styles.emptyStateTitle}>Votre panier est vide</Text>
            <Text style={styles.emptyStateText}>Parcourez les produits et ajoutez-les ici.</Text>
          </View>
        ) : (
        <ScrollView
          style={{ flex: 1 }}
          contentContainerStyle={styles.scroll}
          showsVerticalScrollIndicator={false}
          keyboardShouldPersistTaps="handled"
          refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor="#A855F7" />}
        >
          {/* Delivery mode */}
          <View style={styles.shipCard}>
            <View style={styles.shipRow}>
              <View style={styles.shipIcon}>
                <Ionicons name={deliveryType === "STORE_PICKUP" || deliveryType === "VENDOR_PICKUP" ? "storefront" : "bicycle"} size={14} color="#A855F7" />
              </View>
              <View style={{ flex: 1 }}>
                <Text style={styles.shipTitle}>Comment souhaitez-vous recevoir votre commande ?</Text>
                <Text style={styles.shipText}>
                  Choisissez entre livraison classique, express ou retrait gratuit directement chez le vendeur.
                </Text>
              </View>
            </View>

            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.deliveryModeGrid}>
              {([
                ["HOME_DELIVERY", "Livraison", "À domicile", "bicycle-outline"],
                ["EXPRESS_DELIVERY", "Express", "Si disponible", "flash-outline"],
                ["STORE_PICKUP", "Retrait", "Gratuit", "storefront-outline"],
                ["VENDOR_PICKUP", "Retrait vendeur", "Gratuit", "handshake-outline"],
              ] as const).map(([key, title, sub, icon]) => {
                const active = deliveryType === key;
                return (
                  <Pressable key={key} accessibilityRole="button" onPress={() => setDeliveryType(key)} style={[styles.deliveryModeCard, active && styles.deliveryModeCardActive]}>
                    <Ionicons name={icon as keyof typeof Ionicons.glyphMap} size={16} color={active ? "#FFFFFF" : "#A855F7"} />
                    <Text style={[styles.deliveryModeTitle, active && styles.deliveryModeTextActive]}>{title}</Text>
                    <Text style={[styles.deliveryModeSub, active && styles.deliveryModeTextActive]}>{sub}</Text>
                  </Pressable>
                );
              })}
            </ScrollView>

            {deliveryType !== "STORE_PICKUP" && deliveryType !== "VENDOR_PICKUP" ? (
              <View style={styles.deliveryForm}>
                {/* Header */}
                <View style={styles.deliveryFormHead}>
                  <View style={{ flexDirection: "row", alignItems: "center", gap: 6 }}>
                    <Ionicons name="location-outline" size={13} color="#A855F7" />
                    <Text style={styles.deliveryFormLabel}>Adresse de livraison</Text>
                  </View>
                  <Pressable>
                    <Text style={styles.deliveryAddLink}>+ Ajouter un point de livraison</Text>
                  </Pressable>
                </View>

                {/* Address summary row */}
                <View style={styles.addressSummaryRow}>
                  <Text style={styles.addressSummaryText} numberOfLines={1}>
                    {[deliveryAddress.city, deliveryAddress.commune, deliveryAddress.quartier].filter(Boolean).join(", ") || "Entrez votre adresse de livraison"}
                  </Text>
                  <Ionicons name="chevron-forward" size={13} color="#A855F7" />
                </View>

                {/* Country quick-chips */}
                <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.deliverySuggestions}>
                  {(quote?.shipping?.available_locations?.countries?.length
                    ? quote.shipping.available_locations.countries
                    : ["RDC", "USA", "Angola"]
                  ).map((country) => (
                    <Pressable
                      key={"country-" + country}
                      onPress={() => setDeliveryAddress((current) => ({ ...current, country }))}
                      style={[styles.deliverySuggestion, deliveryAddress.country === country && styles.deliverySuggestionActive]}
                    >
                      <Text style={[styles.deliverySuggestionText, deliveryAddress.country === country && styles.shippingChoiceTextActive]}>{country}</Text>
                    </Pressable>
                  ))}
                </ScrollView>

                {/* Detailed fields */}
                {(["province", "city", "commune", "quartier"] as const).map((key) => {
                  const labelMap = { province: "Province / État", city: "Ville", commune: "Commune", quartier: "Quartier / zone" };
                  const optionsKeyMap = { province: "provinces", city: "cities", commune: "communes", quartier: "quartiers" } as const;
                  const options = quote?.shipping?.available_locations?.[optionsKeyMap[key]] || [];
                  return (
                    <View key={key} style={styles.deliveryFieldWrap}>
                      <TextInput
                        value={deliveryAddress[key]}
                        onChangeText={(value) => setDeliveryAddress((current) => ({ ...current, [key]: value }))}
                        placeholder={labelMap[key]}
                        placeholderTextColor={styles._muted}
                        style={styles.deliveryInput}
                      />
                      {options.length > 0 ? (
                        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.deliverySuggestions}>
                          {options.map((option) => (
                            <Pressable
                              key={key + "-" + option}
                              onPress={() => setDeliveryAddress((current) => ({ ...current, [key]: option }))}
                              style={[styles.deliverySuggestion, deliveryAddress[key] === option && styles.deliverySuggestionActive]}
                            >
                              <Text style={[styles.deliverySuggestionText, deliveryAddress[key] === option && styles.shippingChoiceTextActive]}>{option}</Text>
                            </Pressable>
                          ))}
                        </ScrollView>
                      ) : null}
                    </View>
                  );
                })}
                <TextInput
                  value={deliveryAddress.address}
                  onChangeText={(value) => setDeliveryAddress((current) => ({ ...current, address: value }))}
                  placeholder="Adresse précise, avenue et numéro"
                  placeholderTextColor={styles._muted}
                  style={styles.deliveryInput}
                />
                <TextInput
                  value={deliveryAddress.pickupPoint}
                  onChangeText={(value) => setDeliveryAddress((current) => ({ ...current, pickupPoint: value }))}
                  placeholder="Point de retrait ou repère (optionnel)"
                  placeholderTextColor={styles._muted}
                  style={styles.deliveryInput}
                />
              </View>
            ) : (
              <View style={styles.pickupInfoCard}>
                <Ionicons name="checkmark-circle" size={18} color="#22C55E" />
                <View style={{ flex: 1 }}>
                  <Text style={styles.pickupInfoTitle}>Retrait en boutique gratuit</Text>
                  <Text style={styles.pickupInfoText}>Frais de livraison: {formatPrice(0, cartCurrency)}. Après paiement, NOURU génère un QR Code unique et un code de retrait valable une seule fois.</Text>
                </View>
              </View>
            )}

            <Text style={[styles.shipText, { color: shippingReady ? "#22C55E" : "#F59E0B", marginTop: 8 }]}>
              {(deliveryType === "STORE_PICKUP" || deliveryType === "VENDOR_PICKUP") ? "Disponible immédiatement chez la boutique" : (shippingReady ? `${formatPrice(shippingAmount, cartCurrency)} calculés pour votre commande` : shippingError || "Configuration livraison requise")}
            </Text>

            {(quote?.shipping?.shops?.length ?? 0) > 0 ? (
              <View style={styles.shippingZonesWrap}>
                {(quote?.shipping?.shops || []).map((shop) => (
                  <View key={`ship-shop-${shop.boutique_id}`} style={styles.shippingZoneCard}>
                    <View style={styles.shippingZoneHead}>
                      <Text style={styles.shippingZoneShop}>{shop.name}</Text>
                      <Text style={styles.shippingZoneAmount}>{(deliveryType === "STORE_PICKUP" || deliveryType === "VENDOR_PICKUP") ? formatPrice(0, shop.currency) : formatPrice(Number(shop.amount || 0), shop.currency)}</Text>
                    </View>
                    <Text style={styles.shippingZoneSelected}>{(deliveryType === "STORE_PICKUP" || deliveryType === "VENDOR_PICKUP") ? (shop.store?.address || "Retrait gratuit en boutique") : (shop.zone_label || "Zone présélectionnée")}</Text>
                    {deliveryType !== "STORE_PICKUP" && deliveryType !== "VENDOR_PICKUP" && (shop.choices?.length ?? 0) > 0 ? (
                      <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.shippingChoiceRow}>
                        {(shop.choices || []).map((choice) => {
                          const selectedRuleId = Object.prototype.hasOwnProperty.call(shippingRuleSelections, shop.boutique_id) ? shippingRuleSelections[shop.boutique_id] : Number(shop.rule_id ?? 0);
                          const active = Number(selectedRuleId) === Number(choice.rule_id);
                          return (
                            <Pressable
                              key={`ship-choice-${shop.boutique_id}-${choice.rule_id}`}
                              onPress={() => setShippingRuleSelections((prev) => ({ ...prev, [shop.boutique_id]: choice.rule_id }))}
                              style={[styles.shippingChoiceChip, active && styles.shippingChoiceChipActive]}
                            >
                              <Text style={[styles.shippingChoiceText, active && styles.shippingChoiceTextActive]}>{choice.label}</Text>
                              <Text style={[styles.shippingChoiceSub, active && styles.shippingChoiceTextActive]}>{formatPrice(Number(choice.amount || 0), choice.currency || shop.currency)}</Text>
                            </Pressable>
                          );
                        })}
                      </ScrollView>
                    ) : null}
                  </View>
                ))}
              </View>
            ) : null}
          </View>

          {pickupTickets.length > 0 ? (
            <View style={styles.pickupReceiptCard}>
              <View style={styles.pickupReceiptHead}>
                <Ionicons name="qr-code-outline" size={18} color="#A855F7" />
                <View style={{ flex: 1 }}>
                  <Text style={styles.sectionTitle}>Retrait en boutique</Text>
                  <Text style={styles.paymentHint}>Presentez ce QR Code au vendeur. Le code est valable une seule fois.</Text>
                </View>
              </View>
              {pickupTickets.map((ticket) => (
                <View key={`pickup-${ticket.public_id || ticket.id}`} style={styles.pickupTicketCard}>
                  <View style={styles.pickupQrBox}>
                    {ticket.qr_payload ? <QRCode value={ticket.qr_payload} size={132} backgroundColor="transparent" color={isDark ? "#FFFFFF" : "#111827"} /> : <Ionicons name="qr-code" size={72} color="#A855F7" />}
                  </View>
                  <View style={{ flex: 1, gap: 4 }}>
                    <Text style={styles.pickupInfoTitle}>{ticket.store?.name || "Boutique NOURU"}</Text>
                    <Text style={styles.pickupInfoText}>{ticket.store?.address || "Adresse boutique a confirmer"}</Text>
                    {ticket.store?.phone ? <Text style={styles.pickupInfoText}>Tel: {ticket.store.phone}</Text> : null}
                    <View style={styles.pickupCodePill}><Text style={styles.pickupCodeText}>{ticket.code || "------"}</Text></View>
                    <Text style={styles.paymentHint}>Expire le {ticket.expires_at || "bientot"}</Text>
                  </View>
                </View>
              ))}
            </View>
          ) : null}

          {/* Articles header */}
          <View style={styles.sectionHead}>
            <Text style={styles.sectionTitle}>{lines.length} articles</Text>
            <Pressable accessibilityRole="button" onPress={toggleAll} style={styles.selectAllRow}>
              <Text style={styles.selectAllText}>Tout sélectionner</Text>
              <View style={[styles.checkbox, allSelected && styles.checkboxOn]}>
                {allSelected ? <Ionicons name="checkmark" size={11} color="#FFFFFF" /> : null}
              </View>
            </Pressable>
          </View>

          {/* Cart lines */}
          <View style={{ gap: 8 }}>
            {lines.map((l) => (
              <View key={l.id} style={styles.lineCard}>
                <Pressable accessibilityRole="button" onPress={() => toggle(l.id)} style={[styles.checkbox, l.selected && styles.checkboxOn]}>
                  {l.selected ? <Ionicons name="checkmark" size={11} color="#FFFFFF" /> : null}
                </Pressable>
                <CartProductImage uri={l.image} styles={styles} />
                <View style={styles.lineBody}>
                  <Text style={styles.lineTitle} numberOfLines={2}>{l.title}</Text>
                  <Text style={styles.lineShop}>Vendu par @{l.shop || "nouru"}</Text>
                  <View style={styles.inStockRow}>
                    <View style={styles.inStockDot} />
                    <Text style={styles.inStockText}>En stock</Text>
                  </View>
                  <Text style={styles.linePrice}>{formatPrice(l.price, l.currency)}</Text>
                  <Text style={styles.lineMeta}>Sous-total: {formatPrice(l.price * l.qty, l.currency)}</Text>
                  <View style={styles.lineFootRow}>
                    <View style={styles.qtyControl}>
                      <Pressable accessibilityRole="button" onPress={() => setQty(l.id, -1)} style={styles.qtyBtn}>
                        <Ionicons name="remove" size={11} color={styles._text} />
                      </Pressable>
                      <Text style={styles.qtyVal}>{l.qty}</Text>
                      <Pressable accessibilityRole="button" onPress={() => setQty(l.id, +1)} style={styles.qtyBtn}>
                        <Ionicons name="add" size={11} color={styles._text} />
                      </Pressable>
                    </View>
                    <Pressable accessibilityRole="button" onPress={() => removeLine(l.id)} style={styles.trashBtn}>
                      <Ionicons name="trash-outline" size={13} color={styles._muted} />
                    </Pressable>
                  </View>
                </View>
              </View>
            ))}
          </View>

          {/* Note */}
          <View style={styles.noteCard}>
            <Ionicons name="create-outline" size={13} color={styles._muted} />
            <TextInput
              value={note}
              onChangeText={setNote}
              placeholder="Ajouter une note à votre commande..."
              placeholderTextColor={styles._muted}
              style={styles.noteInput}
              multiline
            />
          </View>

          {/* Paiement + Totaux côte à côte */}
          <View style={styles.paymentTotalsRow}>

            {/* COLONNE GAUCHE — options de paiement */}
            <View style={styles.paymentLeft}>
              <View style={styles.paymentHead}>
                <Ionicons name="shield-checkmark-outline" size={14} color="#A855F7" />
                <View style={{ flex: 1 }}>
                  <Text style={styles.sectionTitle}>Paiement sécurisé</Text>
                  <Text style={styles.paymentHint}>Choisissez votre moyen de paiement préféré</Text>
                </View>
              </View>

              <View style={styles.paymentOptions}>
                {(
                  [
                    { prov: "maxicash", label: "MaxiCash",    icon: "wallet-outline"          },
                    { prov: "maxicash", label: "Mobile Money", icon: "phone-portrait-outline", mob: "mobile_money" },
                    { prov: "wallet",   label: "Wallet",       icon: "cash-outline"            },
                    { prov: "points",   label: "Points",       icon: "gift-outline"            },
                    { prov: "flutterwave", label: "Flutterwave", icon: "card-outline"          },
                  ] as Array<{ prov: typeof paymentProvider; label: string; icon: string; mob?: typeof mobileMethod }>
                ).map(({ prov, label, icon, mob }) => {
                  const isActive = paymentProvider === prov && (!mob || mobileMethod === mob);
                  return (
                    <Pressable
                      key={label}
                      onPress={() => { setPaymentProvider(prov); if (mob) setMobileMethod(mob); }}
                      style={[styles.paymentOption, isActive && styles.paymentOptionActive]}
                    >
                      <Ionicons name={icon as keyof typeof Ionicons.glyphMap} size={13} color={isActive ? "#FFFFFF" : "#A855F7"} />
                      <Text style={[styles.paymentOptionText, isActive && styles.paymentOptionTextActive]}>{label}</Text>
                    </Pressable>
                  );
                })}
              </View>

              {paymentProvider === "maxicash" || paymentProvider === "points" ? (
                <View style={styles.operatorRow}>
                  {([
                    ["mobile_money", "Mobile Money"],
                    ["mpesa", "M-Pesa"],
                    ["airtel_money", "Airtel"],
                    ["orange_money", "Orange"],
                    ["africell_money", "Africell"],
                    ["maxicash_wallet", "Wallet"],
                    ["card", "Visa / MC"],
                  ] as const).map(([k, lbl]) => (
                    <Pressable key={k} onPress={() => setMobileMethod(k)} style={[styles.operatorChip, mobileMethod === k && styles.operatorChipActive]}>
                      <Text style={[styles.operatorText, mobileMethod === k && styles.operatorTextActive]}>{lbl}</Text>
                    </Pressable>
                  ))}
                </View>
              ) : null}

              {/* Téléphone + coupon */}
              <View style={styles.phoneAndCouponRow}>
                {!["maxicash_wallet", "card"].includes(mobileMethod) && (paymentProvider === "maxicash" || paymentProvider === "points") ? (
                  <View style={styles.phoneInputWrap}>
                    <Text style={styles.phoneFlag}>🇨🇩</Text>
                    <Text style={styles.phonePrefix}>+243</Text>
                    <View style={styles.phoneDivider} />
                    <TextInput
                      value={paymentPhone.replace(/^\+?243/, "")}
                      onChangeText={(v) => setPaymentPhone("+243" + v.replace(/\D/g, ""))}
                      keyboardType="phone-pad"
                      placeholderTextColor={styles._muted}
                      placeholder="8XXXXXXXX"
                      style={styles.phoneNumberInput}
                    />
                    {paymentPhone.length >= 9 ? <Ionicons name="checkmark-circle" size={13} color="#22C55E" /> : null}
                  </View>
                ) : null}
                <View style={styles.couponInputWrap}>
                  <TextInput
                    value={couponCode}
                    onChangeText={(v) => setCouponCode(v.toUpperCase().replace(/[^A-Z0-9_-]/g, ""))}
                    autoCapitalize="characters"
                    placeholder="Code coupon (optionnel)"
                    placeholderTextColor={styles._muted}
                    style={styles.couponInput}
                  />
                  <Ionicons name="gift-outline" size={13} color="#A855F7" />
                </View>
              </View>

              {/* Hints mode paiement */}
              {paymentProvider === "wallet" ? (
                <Text style={[styles.paymentHint, { color: "#F59E0B" }]}>Wallet NOURU débite votre solde sans quitter l'app.</Text>
              ) : paymentProvider === "points" ? (
                <Text style={[styles.paymentHint, { color: "#22C55E" }]}>Les points réduisent le total selon les règles de fidélité de la boutique.</Text>
              ) : paymentProvider === "cod" ? (
                <Text style={[styles.paymentHint, { color: "#22C55E" }]}>Paiement à la livraison — stock réservé jusqu'à remise du colis.</Text>
              ) : null}

              {/* Points de fidélité */}
              {(quote?.loyalty_options?.length ?? 0) > 0 ? (
                <>
                  <View style={styles.loyaltyRow}>
                    <Text style={styles.loyaltyText}>
                      Points de fidélité disponibles:{" "}
                      <Text style={styles.loyaltyPts}>
                        {(quote?.loyalty_options?.[0]?.available_points ?? 0).toLocaleString()} pts
                      </Text>
                    </Text>
                    <View style={styles.loyaltyToggleWrap}>
                      <Text style={styles.loyaltyUseLabel}>Utiliser des points</Text>
                      <Switch
                        value={!!Number(loyaltyPoints)}
                        onValueChange={(val) => {
                          const opt = quote?.loyalty_options?.[0];
                          setLoyaltyPoints(val && opt ? String(opt.available_points) : "");
                          if (val && opt) setLoyaltyBoutiqueId(opt.boutique_id);
                        }}
                        trackColor={{ false: "rgba(255,255,255,0.12)", true: "#A855F7" }}
                        thumbColor="#FFFFFF"
                      />
                    </View>
                  </View>
                  {(quote?.loyalty_options || []).length > 1 ? (
                    <View style={styles.operatorRow}>
                      {(quote?.loyalty_options || []).map((opt) => (
                        <Pressable key={`loy-${opt.boutique_id}`} onPress={() => setLoyaltyBoutiqueId(opt.boutique_id)} style={[styles.operatorChip, loyaltyBoutiqueId === opt.boutique_id && styles.operatorChipActive]}>
                          <Text style={[styles.operatorText, loyaltyBoutiqueId === opt.boutique_id && styles.operatorTextActive]}>{opt.name} · {opt.available_points} pts</Text>
                        </Pressable>
                      ))}
                    </View>
                  ) : null}
                </>
              ) : null}

              {/* Hints appliqués */}
              {quote?.coupon?.code ? (
                <Text style={[styles.paymentHint, { color: "#22C55E" }]}>Coupon {quote.coupon.code} : - {formatPrice(Number(quote.coupon.discount_amount || 0), cartCurrency)}</Text>
              ) : null}
              {Number(quote?.loyalty?.points_to_use || 0) > 0 ? (
                <Text style={[styles.paymentHint, { color: "#22C55E" }]}>Fidélité : {quote?.loyalty?.points_to_use} pts · - {formatPrice(Number(quote?.loyalty?.discount_amount || 0), cartCurrency)}</Text>
              ) : null}
              {quoteError ? <Text style={[styles.paymentHint, { color: "#F97316" }]}>{quoteError}</Text> : null}
            </View>

            {/* COLONNE DROITE — totaux + bouton */}
            <View style={styles.paymentRight}>
              <Row label="Sous-total" value={formatPrice(subtotal, cartCurrency)} styles={styles} />
              {(quote?.shipping?.shops || []).map((shop) => (
                <Row key={`st-${shop.boutique_id}`} label={`Livraison · ${shop.name}`} value={formatPrice(Number(shop.amount || 0), shop.currency || cartCurrency)} styles={styles} />
              ))}
              <Row label="Frais de livraison" value={shippingReady ? formatPrice(shippingAmount, cartCurrency) : "—"} styles={styles} />
              <Row label="Réduction" value={`-${formatPrice(totalDiscount, cartCurrency)}`} styles={styles} valueStyle={{ color: "#22C55E" }} />
              <View style={styles.totalsDivider} />
              <View style={styles.totalRow}>
                <Text style={styles.totalLabel}>Total</Text>
                <Text style={styles.totalValueAccent}>{formatPrice(total, cartCurrency)}</Text>
              </View>
              {totalDiscount > 0 ? <Text style={styles.savingsText}>Économisez {formatPrice(totalDiscount, cartCurrency)}</Text> : null}

              {checkoutMessage ? (
                <View style={styles.checkoutNotice}>
                  <Ionicons name="information-circle-outline" size={13} color="#A855F7" />
                  <Text style={styles.checkoutNoticeText}>{checkoutMessage}</Text>
                </View>
              ) : null}

              <Pressable accessibilityRole="button" disabled={checkoutLoading} onPress={handleCheckout} style={[styles.checkoutBtn, checkoutLoading && { opacity: 0.65 }]}>
                {checkoutLoading ? <ActivityIndicator color="#FFFFFF" size="small" /> : null}
                <Text style={styles.checkoutText}>{checkoutLoading ? "Préparation..." : pendingOrderId ? "Reprendre le paiement" : "Commander et payer"}</Text>
                {!checkoutLoading ? <Ionicons name="arrow-forward" size={14} color="#FFFFFF" /> : null}
              </Pressable>
            </View>

          </View>

          {/* Suggestions */}
          {SUGGESTED.length > 0 ? (
            <>
              <Text style={styles.sectionTitle}>Vous allez aussi aimer</Text>
              <View style={styles.suggestRow}>
                {SUGGESTED.map((s) => (
                  <View key={s.id} style={styles.suggestCard}>
                    <View style={styles.suggestImageWrap}>
                      <Image source={{ uri: s.image }} style={StyleSheet.absoluteFillObject} />
                      {s.discount ? <View style={styles.discountChip}><Text style={styles.discountText}>{s.discount}</Text></View> : null}
                    </View>
                    <Text style={styles.suggestTitle} numberOfLines={2}>{s.title}</Text>
                    <View style={styles.suggestFootRow}>
                      <View>
                        <Text style={styles.suggestPrice}>{formatPrice(s.price, cartCurrency)}</Text>
                        {s.oldPrice ? <Text style={styles.suggestOldPrice}>{formatPrice(s.oldPrice, cartCurrency)}</Text> : null}
                      </View>
                      <Pressable accessibilityRole="button" style={styles.suggestAddBtn}>
                        <Ionicons name="add" size={13} color="#FFFFFF" />
                      </Pressable>
                    </View>
                  </View>
                ))}
              </View>
            </>
          ) : null}

          {/* Trust strip */}
          <View style={styles.trustCard}>
            <TrustItem icon="shield-checkmark-outline" title="Paiement sécurisé" text="Transactions 100% protégées" styles={styles} />
            <TrustItem icon="refresh-outline" title="Retour facile" text="30 jours pour changer d'avis" styles={styles} />
            <TrustItem icon="headset-outline" title="Support 7/7" text="Nous sommes là pour vous" styles={styles} />
          </View>

          <View style={{ height: 80 }} />
        </ScrollView>
        )}
      </KeyboardAvoidingView>
      <Modal
        visible={!!paymentModal}
        animationType="slide"
        presentationStyle="fullScreen"
        statusBarTranslucent
        onRequestClose={() => setPaymentModal(null)}
      >
        <View style={styles.paymentModalRoot}>
          <View style={styles.paymentModalHeader}>
            <Pressable accessibilityRole="button" accessibilityLabel="Fermer le paiement" onPress={() => setPaymentModal(null)} style={styles.iconBtn}>
              <Ionicons name="close" size={18} color={styles._text} />
            </Pressable>
            <View style={{ flex: 1 }}>
              <Text style={styles.paymentModalTitle}>Paiement MaxiCash</Text>
              <Text style={styles.paymentModalSubtitle}>{paymentModal?.orderId || "Paiement sécurisé"}</Text>
            </View>
            <Ionicons name="shield-checkmark" size={20} color="#22C55E" />
          </View>
          {paymentModal ? (
            <WebView
              key={paymentReloadKey}
              source={{ uri: paymentModal.url }}
              style={styles.paymentWebView}
              startInLoadingState
              sharedCookiesEnabled
              thirdPartyCookiesEnabled
              javaScriptEnabled
              domStorageEnabled
              onNavigationStateChange={(state) => handlePaymentNavigation(state.url)}
              onError={() => {
                setCheckoutMessage(`Le paiement ${paymentModal.orderId} n'a pas pu etre charge. Verifiez votre connexion puis reessayez.`);
              }}
              renderError={() => (
                <View style={styles.paymentModalLoader}>
                  <Ionicons name="cloud-offline-outline" size={34} color="#A855F7" />
                  <Text style={styles.paymentModalTitle}>Connexion interrompue</Text>
                  <Text style={[styles.paymentModalSubtitle, { textAlign: "center", paddingHorizontal: 20 }]}>
                    Gardez la commande ouverte. Reconnectez le réseau puis relancez MaxiCash.
                  </Text>
                  <Pressable accessibilityRole="button" onPress={() => setPaymentReloadKey((value) => value + 1)} style={styles.retryPaymentButton}>
                    <Text style={styles.retryPaymentText}>Réessayer</Text>
                  </Pressable>
                </View>
              )}
              renderLoading={() => (
                <View style={styles.paymentModalLoader}>
                  <ActivityIndicator color="#7C3AED" />
                  <Text style={styles.paymentModalSubtitle}>Connexion sécurisée à MaxiCash...</Text>
                </View>
              )}
            />
          ) : null}
        </View>
      </Modal>
    </View>
  );
}


function Row({ label, value, styles, valueStyle }: { label: string; value: string; styles: ReturnType<typeof makeStyles>; valueStyle?: any }) {
  return (
    <View style={styles.totalsLine}>
      <Text style={styles.totalsLabel}>{label}</Text>
      <Text style={[styles.totalsValue, valueStyle]}>{value}</Text>
    </View>
  );
}

function CartProductImage({ uri, styles }: { uri: string; styles: ReturnType<typeof makeStyles> }) {
  const [failed, setFailed] = useState(false);
  useEffect(() => setFailed(false), [uri]);
  return (
    <View style={styles.lineThumb}>
      {!uri || failed ? (
        <Ionicons name="image-outline" size={24} color={styles._muted} />
      ) : (
        <Image source={{ uri }} style={StyleSheet.absoluteFillObject} resizeMode="cover" onError={() => setFailed(true)} />
      )}
    </View>
  );
}

function TrustItem({
  icon,
  title,
  text,
  styles,
}: {
  icon: keyof typeof Ionicons.glyphMap;
  title: string;
  text: string;
  styles: ReturnType<typeof makeStyles>;
}) {
  return (
    <View style={styles.trustItem}>
      <Ionicons name={icon} size={14} color="#A855F7" />
      <Text style={styles.trustTitle}>{title}</Text>
      <Text style={styles.trustText} numberOfLines={2}>{text}</Text>
    </View>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0B0814" : "#F4F4F8";
  const cardBg = isDark ? "#15101F" : "#FFFFFF";
  const cardBorder = isDark ? "rgba(255,255,255,0.06)" : "#EAEAF0";
  const text = isDark ? "#FFFFFF" : "#1A1A2E";
  const muted = isDark ? "rgba(255,255,255,0.55)" : "#7A7A8A";
  const subtleBg = isDark ? "rgba(255,255,255,0.04)" : "#F1F1F6";

  return StyleSheet.create({
    _muted: muted as any,
    _text: text as any,
    root: { flex: 1, backgroundColor: bg },

    topBar: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "space-between",
      paddingHorizontal: 12,
      paddingTop: 8,
      paddingBottom: 10,
      backgroundColor: isDark ? "#0F0A1B" : "#FFFFFF",
      borderBottomWidth: 1,
      borderBottomColor: cardBorder,
    },
    iconBtn: { width: 30, height: 30, borderRadius: 15, alignItems: "center", justifyContent: "center", backgroundColor: subtleBg },
    topTitle: { color: text, fontSize: 14, fontWeight: "900" },

    scroll: { padding: 12, gap: 12 },

    shipCard: {
      backgroundColor: cardBg,
      borderRadius: 12,
      borderWidth: 1,
      borderColor: cardBorder,
      paddingHorizontal: 10,
      paddingVertical: 10,
      gap: 8,
    },
    shipRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    shipIcon: { width: 30, height: 30, borderRadius: 10, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(168,85,247,0.18)" },
    shipTitle: { color: text, fontSize: 11.5, fontWeight: "900" },
    shipText: { color: muted, fontSize: 10, fontWeight: "600", marginTop: 1 },
    shippingZonesWrap: { gap: 8, marginTop: 4 },
    shippingZoneCard: { borderRadius: 11, padding: 9, backgroundColor: subtleBg, borderWidth: 1, borderColor: cardBorder, gap: 6 },
    shippingZoneHead: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", gap: 8 },
    shippingZoneShop: { color: text, fontSize: 10.5, fontWeight: "900", flex: 1 },
    shippingZoneAmount: { color: "#A855F7", fontSize: 10.5, fontWeight: "900" },
    shippingZoneSelected: { color: muted, fontSize: 9.5, fontWeight: "700" },
    shippingChoiceRow: { gap: 7, paddingRight: 8 },
    shippingChoiceChip: { minWidth: 132, borderRadius: 10, paddingHorizontal: 10, paddingVertical: 8, backgroundColor: cardBg, borderWidth: 1, borderColor: cardBorder },
    shippingChoiceChipActive: { borderColor: "#A855F7", backgroundColor: "rgba(168,85,247,0.12)" },
    shippingChoiceText: { color: text, fontSize: 9.5, fontWeight: "800" },
    shippingChoiceTextActive: { color: "#A855F7" },
    shippingChoiceSub: { color: muted, fontSize: 8.8, fontWeight: "700", marginTop: 3 },
    deliveryForm: { gap: 7, marginTop: 3, paddingTop: 9, borderTopWidth: 1, borderTopColor: cardBorder },
    deliveryFormHead: { flexDirection: "row", alignItems: "center", gap: 6 },
    deliveryFieldWrap: { gap: 5 },
    deliveryInput: { minHeight: 39, borderRadius: 10, borderWidth: 1, borderColor: cardBorder, backgroundColor: subtleBg, color: text, paddingHorizontal: 10, fontSize: 10.5, fontWeight: "700" },
    deliverySuggestions: { gap: 6, paddingRight: 8 },
    deliverySuggestion: { borderRadius: 9, borderWidth: 1, borderColor: cardBorder, paddingHorizontal: 9, paddingVertical: 6, backgroundColor: cardBg },
    deliverySuggestionActive: { borderColor: "#A855F7", backgroundColor: "rgba(168,85,247,0.12)" },
    deliverySuggestionText: { color: muted, fontSize: 9, fontWeight: "800" },
    shipAmount: { color: "#A855F7", fontWeight: "900" },
    progressBg: { width: "100%", height: 4, borderRadius: 2, backgroundColor: subtleBg, overflow: "hidden" },
    progressFill: { height: "100%", backgroundColor: "#7C3AED" },

    sectionHead: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    sectionTitle: { color: text, fontSize: 13, fontWeight: "900" },
    selectAllRow: { flexDirection: "row", alignItems: "center", gap: 6 },
    selectAllText: { color: "#A855F7", fontSize: 10.5, fontWeight: "800" },
    checkbox: {
      width: 18,
      height: 18,
      borderRadius: 5,
      borderWidth: 1.5,
      borderColor: "rgba(124,58,237,0.50)",
      alignItems: "center",
      justifyContent: "center",
      backgroundColor: "transparent",
    },
    checkboxOn: { backgroundColor: "#7C3AED", borderColor: "#7C3AED" },

    lineCard: {
      flexDirection: "row",
      alignItems: "center",
      gap: 10,
      backgroundColor: cardBg,
      borderRadius: 14,
      borderWidth: 1,
      borderColor: cardBorder,
      paddingHorizontal: 10,
      paddingVertical: 10,
    },
    lineThumb: { width: 64, height: 64, borderRadius: 10, overflow: "hidden", backgroundColor: subtleBg, alignItems: "center", justifyContent: "center" },
    lineBody: { flex: 1, gap: 2 },
    lineTitle: { color: text, fontSize: 11.5, fontWeight: "800", lineHeight: 14 },
    lineShop: { color: muted, fontSize: 9.5, fontWeight: "600" },
    linePrice: { color: text, fontSize: 13, fontWeight: "900", marginTop: 2 },
    lineMeta: { color: muted, fontSize: 9.2, fontWeight: "700", marginTop: 1 },
    lineFootRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", marginTop: 4 },
    qtyControl: { flexDirection: "row", alignItems: "center", gap: 4 },
    qtyBtn: { width: 22, height: 22, borderRadius: 6, alignItems: "center", justifyContent: "center", backgroundColor: subtleBg, borderWidth: 1, borderColor: cardBorder },
    qtyVal: { color: text, fontSize: 11, fontWeight: "900", minWidth: 18, textAlign: "center" },
    trashBtn: { width: 26, height: 26, borderRadius: 7, alignItems: "center", justifyContent: "center", backgroundColor: subtleBg },

    noteCard: {
      flexDirection: "row",
      alignItems: "flex-start",
      gap: 8,
      backgroundColor: cardBg,
      borderRadius: 12,
      borderWidth: 1,
      borderColor: cardBorder,
      paddingHorizontal: 10,
      paddingVertical: 10,
    },
    noteInput: { flex: 1, minHeight: 18, maxHeight: 80, color: text, fontSize: 11, fontWeight: "600", paddingVertical: 0 },
    paymentCard: { backgroundColor: cardBg, borderRadius: 14, borderWidth: 1, borderColor: cardBorder, padding: 11, gap: 9 },
    paymentHead: { flexDirection: "row", alignItems: "center", gap: 8 },
    paymentHint: { color: muted, fontSize: 9.2, fontWeight: "600", lineHeight: 13, marginTop: 2 },
    paymentOptions: { flexDirection: "row", flexWrap: "wrap", gap: 7 },
    paymentOption: { minWidth: 104, flexGrow: 1, minHeight: 38, borderRadius: 11, borderWidth: 1, borderColor: cardBorder, backgroundColor: subtleBg, flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 6 },
    paymentOptionActive: { backgroundColor: "#7C3AED", borderColor: "#7C3AED" },
    paymentOptionText: { color: text, fontSize: 10, fontWeight: "900" },
    paymentOptionTextActive: { color: "#FFFFFF" },
    operatorRow: { flexDirection: "row", flexWrap: "wrap", gap: 6 },
    operatorChip: { minWidth: 92, flexGrow: 1, minHeight: 34, paddingHorizontal: 8, borderRadius: 9, alignItems: "center", justifyContent: "center", borderWidth: 1, borderColor: cardBorder, backgroundColor: subtleBg },
    operatorChipActive: { borderColor: "#A855F7", backgroundColor: "rgba(168,85,247,0.15)" },
    operatorText: { color: muted, fontSize: 9, fontWeight: "800" },
    operatorTextActive: { color: "#A855F7" },
    paymentInput: { minHeight: 39, borderRadius: 10, borderWidth: 1, borderColor: cardBorder, backgroundColor: subtleBg, color: text, paddingHorizontal: 10, fontSize: 10.5, fontWeight: "700" },

    suggestRow: { flexDirection: "row", gap: 10 },
    suggestCard: { flex: 1, backgroundColor: cardBg, borderRadius: 12, borderWidth: 1, borderColor: cardBorder, padding: 8, gap: 6 },
    suggestImageWrap: { width: "100%", height: 110, borderRadius: 10, overflow: "hidden", backgroundColor: subtleBg, position: "relative" },
    discountChip: { position: "absolute", top: 6, left: 6, paddingHorizontal: 6, paddingVertical: 2, borderRadius: 999, backgroundColor: "#7C3AED" },
    discountText: { color: "#FFFFFF", fontSize: 9, fontWeight: "900" },
    suggestTitle: { color: text, fontSize: 10.5, fontWeight: "800", lineHeight: 13 },
    suggestFootRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    suggestPrice: { color: text, fontSize: 12, fontWeight: "900" },
    suggestOldPrice: { color: muted, fontSize: 9.5, fontWeight: "700", textDecorationLine: "line-through" },
    suggestAddBtn: { width: 28, height: 28, borderRadius: 8, backgroundColor: "#7C3AED", alignItems: "center", justifyContent: "center" },

    totalsCard: { backgroundColor: cardBg, borderRadius: 14, borderWidth: 1, borderColor: cardBorder, paddingHorizontal: 12, paddingVertical: 10, gap: 6 },
    totalsLine: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    totalsLabel: { color: muted, fontSize: 11, fontWeight: "700" },
    totalsValue: { color: text, fontSize: 11, fontWeight: "800" },
    totalsDivider: { height: 1, backgroundColor: cardBorder, marginVertical: 4 },
    totalRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    totalLabel: { color: text, fontSize: 14, fontWeight: "900" },
    totalValue: { color: text, fontSize: 16, fontWeight: "900" },
    savingsText: { color: "#A855F7", fontSize: 10, fontWeight: "800" },

    checkoutBtn: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "center",
      gap: 8,
      paddingVertical: 14,
      borderRadius: 14,
      backgroundColor: "#7C3AED",
    },
    checkoutText: { color: "#FFFFFF", fontSize: 13, fontWeight: "900" },
    checkoutNotice: { flexDirection: "row", alignItems: "center", gap: 6, backgroundColor: cardBg, borderColor: "rgba(168,85,247,0.30)", borderWidth: 1, borderRadius: 12, padding: 10 },
    checkoutNoticeText: { color: text, flex: 1, fontSize: 11, fontWeight: "800" },

    trustCard: {
      flexDirection: "row",
      backgroundColor: cardBg,
      borderRadius: 12,
      borderWidth: 1,
      borderColor: cardBorder,
      paddingVertical: 10,
      paddingHorizontal: 6,
    },
    trustItem: { flex: 1, alignItems: "center", gap: 3, paddingHorizontal: 4 },
    trustTitle: { color: text, fontSize: 10, fontWeight: "900", textAlign: "center" },
    trustText: { color: muted, fontSize: 8.5, fontWeight: "600", textAlign: "center", lineHeight: 11 },
    emptyState: { flex: 1, alignItems: "center", justifyContent: "center", paddingHorizontal: 24, gap: 8 },
    emptyStateIcon: { width: 56, height: 56, borderRadius: 28, alignItems: "center", justifyContent: "center", backgroundColor: isDark ? "rgba(168,85,247,0.16)" : "#F3E8FF" },
    emptyStateTitle: { color: text, fontSize: 14, fontWeight: "800", marginTop: 8 },
    emptyStateText: { color: muted, fontSize: 11, textAlign: "center", lineHeight: 16 },
    paymentModalRoot: { flex: 1, backgroundColor: bg },
    paymentModalHeader: { minHeight: 70, paddingTop: Platform.OS === "android" ? 24 : 10, paddingHorizontal: 12, paddingBottom: 10, flexDirection: "row", alignItems: "center", gap: 10, backgroundColor: cardBg, borderBottomWidth: 1, borderBottomColor: cardBorder },
    paymentModalTitle: { color: text, fontSize: 13, fontWeight: "900" },
    paymentModalSubtitle: { color: muted, fontSize: 9.5, fontWeight: "700", marginTop: 2 },
    paymentWebView: { flex: 1, backgroundColor: bg },
    paymentModalLoader: { ...StyleSheet.absoluteFillObject, alignItems: "center", justifyContent: "center", gap: 10, backgroundColor: bg },
    retryPaymentButton: { minHeight: 42, paddingHorizontal: 18, borderRadius: 14, alignItems: "center", justifyContent: "center", backgroundColor: "#7C3AED" },
    retryPaymentText: { color: "#FFFFFF", fontSize: 12, fontWeight: "900" },

    // Header
    topBarRight: { flexDirection: "row", alignItems: "center", gap: 6 },

    // Delivery mode grid
    deliveryModeGrid: { gap: 8, paddingBottom: 2 },
    deliveryModeCard: {
      width: 82,
      borderRadius: 12,
      borderWidth: 1,
      borderColor: cardBorder,
      backgroundColor: subtleBg,
      alignItems: "center",
      justifyContent: "center",
      gap: 4,
      paddingHorizontal: 6,
      paddingVertical: 10,
    },
    deliveryModeCardActive: { backgroundColor: "#7C3AED", borderColor: "#7C3AED" },
    deliveryModeTitle: { color: text, fontSize: 10, fontWeight: "800", textAlign: "center" },
    deliveryModeSub: { color: muted, fontSize: 8.5, fontWeight: "600", textAlign: "center" },
    deliveryModeTextActive: { color: "#FFFFFF" },

    // Address section
    deliveryFormLabel: { color: text, fontSize: 11, fontWeight: "800" },
    deliveryAddLink: { color: "#A855F7", fontSize: 9, fontWeight: "700" },
    addressSummaryRow: {
      flexDirection: "row",
      alignItems: "center",
      justifyContent: "space-between",
      borderRadius: 10,
      borderWidth: 1,
      borderColor: cardBorder,
      backgroundColor: subtleBg,
      paddingHorizontal: 10,
      paddingVertical: 11,
    },
    addressSummaryText: { color: text, fontSize: 10.5, fontWeight: "700", flex: 1 },

    // En stock
    inStockRow: { flexDirection: "row", alignItems: "center", gap: 4, marginTop: 1 },
    inStockDot: { width: 6, height: 6, borderRadius: 3, backgroundColor: "#22C55E" },
    inStockText: { color: "#22C55E", fontSize: 9, fontWeight: "700" },

    // Payment + totals 2-column
    paymentTotalsRow: {
      flexDirection: "row",
      gap: 10,
      backgroundColor: cardBg,
      borderRadius: 14,
      borderWidth: 1,
      borderColor: cardBorder,
      padding: 11,
    },
    paymentLeft: { flex: 1.3, gap: 8 },
    paymentRight: { flex: 1, gap: 6 },

    // Phone input with flag
    phoneAndCouponRow: { gap: 6 },
    phoneInputWrap: {
      flexDirection: "row",
      alignItems: "center",
      gap: 5,
      minHeight: 39,
      borderRadius: 10,
      borderWidth: 1,
      borderColor: cardBorder,
      backgroundColor: subtleBg,
      paddingHorizontal: 8,
    },
    phoneFlag: { fontSize: 13 },
    phonePrefix: { color: text, fontSize: 10, fontWeight: "700" },
    phoneDivider: { width: 1, height: 14, backgroundColor: cardBorder, marginHorizontal: 2 },
    phoneNumberInput: { flex: 1, color: text, fontSize: 10.5, fontWeight: "700", paddingVertical: 0 },

    // Coupon input with icon
    couponInputWrap: {
      flexDirection: "row",
      alignItems: "center",
      gap: 6,
      minHeight: 39,
      borderRadius: 10,
      borderWidth: 1,
      borderColor: cardBorder,
      backgroundColor: subtleBg,
      paddingHorizontal: 10,
    },
    couponInput: { flex: 1, color: text, fontSize: 10.5, fontWeight: "700", paddingVertical: 0 },

    // Loyalty toggle
    loyaltyRow: { gap: 4 },
    loyaltyText: { color: muted, fontSize: 9, fontWeight: "600", lineHeight: 12 },
    loyaltyPts: { color: "#22C55E", fontWeight: "800" },
    loyaltyToggleWrap: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    loyaltyUseLabel: { color: text, fontSize: 9.5, fontWeight: "700" },

    // Total accent
    totalValueAccent: { color: "#A855F7", fontSize: 16, fontWeight: "900" },

    // Pickup
    pickupInfoCard: {
      flexDirection: "row",
      alignItems: "flex-start",
      gap: 10,
      backgroundColor: subtleBg,
      borderRadius: 12,
      borderWidth: 1,
      borderColor: cardBorder,
      padding: 10,
    },
    pickupInfoTitle: { color: text, fontSize: 11, fontWeight: "800" },
    pickupInfoText: { color: muted, fontSize: 9.5, fontWeight: "600", marginTop: 2 },
    pickupReceiptCard: { backgroundColor: cardBg, borderRadius: 14, borderWidth: 1, borderColor: cardBorder, padding: 12, gap: 10 },
    pickupReceiptHead: { flexDirection: "row", alignItems: "flex-start", gap: 8 },
    pickupQrBox: { alignItems: "center", justifyContent: "center", width: 140, height: 140, borderRadius: 14, backgroundColor: subtleBg, overflow: "hidden" },
    pickupCodePill: { alignSelf: "flex-start", borderRadius: 8, paddingHorizontal: 10, paddingVertical: 5, backgroundColor: "rgba(168,85,247,0.16)" },
    pickupCodeText: { color: "#A855F7", fontSize: 14, fontWeight: "900", letterSpacing: 2 },
  } as any) as any;
}
