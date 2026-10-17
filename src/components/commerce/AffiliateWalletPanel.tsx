import React, { useCallback, useEffect, useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
  ActivityIndicator,
  Modal,
  Pressable,
  ScrollView,
  Share,
  Switch,
  StyleSheet,
  Text,
  TextInput,
  View,
} from "react-native";
import QRCode from "react-native-qrcode-svg";

import { activateAffiliate, fetchAffiliateWallet, fetchCommerceRealtimeToken, type AffiliateWalletDashboard } from "../../api/affiliateWallet";
import { apiPostJson } from "../../api/http";
import { endpoints } from "../../api/endpoints";
import { useAuth } from "../../auth/AuthContext";
import { useTheme } from "../../context/ThemeContext";
import { getLiveSocket } from "../../realtime/socketClient";

const PROVIDERS = [
  { key: "mpesa", label: "M-Pesa", color: "#16A34A" },
  { key: "airtel_money", label: "Airtel Money", color: "#EF4444" },
  { key: "orange_money", label: "Orange Money", color: "#F97316" },
] as const;

export function AffiliateWalletPanel() {
  const { sessionId } = useAuth();
  const { mode } = useTheme();
  const styles = useMemo(() => makeStyles(mode === "dark"), [mode]);
  const [data, setData] = useState<AffiliateWalletDashboard | null>(null);
  const [loading, setLoading] = useState(false);
  const [message, setMessage] = useState<string | null>(null);
  const [qrOpen, setQrOpen] = useState(false);
  const [withdrawOpen, setWithdrawOpen] = useState(false);
  const [provider, setProvider] = useState<(typeof PROVIDERS)[number]["key"]>("mpesa");
  const [phone, setPhone] = useState("");
  const [amount, setAmount] = useState("");
  const [walletBusy, setWalletBusy] = useState(false);
  const [affiliateBusy, setAffiliateBusy] = useState(false);

  const load = useCallback(async () => {
    if (!sessionId) return;
    setLoading(true);
    const res = await fetchAffiliateWallet({ sessionId, timeoutMs: 9000 });
    setLoading(false);
    if (res.ok && res.data?.success) setData(res.data);
    else setMessage(res.ok ? res.data?.error || "Wallet indisponible." : res.error);
  }, [sessionId]);

  useEffect(() => { void load(); }, [load]);

  useEffect(() => {
    if (!sessionId) return;
    let active = true;
    let socket: ReturnType<typeof getLiveSocket> = null;
    const refresh = () => { if (active) void load(); };
    void fetchCommerceRealtimeToken({ sessionId, timeoutMs: 7000 }).then((res) => {
      if (!active || !res.ok || !res.data?.success || !res.data.token) return;
      socket = getLiveSocket(sessionId);
      socket?.emit("commerce:subscribe", { token: res.data.token });
      ["affiliate:new_shop_member", "affiliate:status_updated", "affiliate:commission_pending", "wallet:updated", "payment:status", "order:status"].forEach((event) => socket?.on(event, refresh));
    });
    return () => {
      active = false;
      ["affiliate:new_shop_member", "affiliate:status_updated", "affiliate:commission_pending", "wallet:updated", "payment:status", "order:status"].forEach((event) => socket?.off(event, refresh));
    };
  }, [load, sessionId]);

  const activate = async () => {
    if (!sessionId || loading) return;
    setLoading(true);
    setMessage(null);
    const res = await activateAffiliate({ sessionId, timeoutMs: 9000 });
    setLoading(false);
    if (res.ok && res.data?.success) {
      await load();
      setMessage("Affiliation activée. Votre lien personnel est prêt.");
    } else setMessage(res.ok ? res.data?.error || "Activation impossible." : res.error);
  };

  const shareUrl = data?.affiliate?.share_url || "";
  const share = async () => {
    if (!shareUrl) return;
    if (!affiliateEnabled) { setMessage("Réactivez votre affiliation pour partager votre lien."); return; }
    await Share.share({
      title: "Partager et gagner avec NOURU",
      message: `Découvrez NOURU avec mon lien affilié : ${shareUrl}`,
      url: shareUrl,
    });
  };

  const requestWithdrawal = async () => {
    if (!sessionId) return;
    const numericAmount = Number(amount.replace(",", "."));
    if (!phone.trim() || !Number.isFinite(numericAmount) || numericAmount <= 0) {
      setMessage("Saisissez un numéro et un montant valides.");
      return;
    }
    setLoading(true);
    const res = await apiPostJson<AffiliateWalletDashboard & { message?: string }>(
      endpoints.commerce.affiliateWallet.path,
      { action: "request_withdrawal", provider, phone, amount: numericAmount, currency: "CDF" },
      { sessionId, timeoutMs: 10000 }
    );
    setLoading(false);
    if (res.ok && res.data?.success) {
      setWithdrawOpen(false);
      setAmount("");
      setMessage(res.data.message || "Retrait enregistré.");
      await load();
    } else setMessage(res.ok ? res.data?.error || "Retrait impossible." : res.error);
  };

  const walletEnabled = data?.wallet_enabled !== false;
  const toggleWallet = async (next: boolean) => {
    if (!sessionId || walletBusy) return;
    setWalletBusy(true);
    setMessage(null);
    const res = await apiPostJson<AffiliateWalletDashboard & { message?: string }>(
      endpoints.commerce.affiliateWallet.path,
      { action: "set_wallet_status", enabled: next },
      { sessionId, timeoutMs: 10000 }
    );
    setWalletBusy(false);
    if (res.ok && res.data?.success) {
      setData((prev) => (prev ? { ...prev, ...res.data, wallet_enabled: next } : res.data));
      setMessage(res.data.message || (next ? "Wallet activé." : "Wallet désactivé."));
    } else {
      setMessage(res.ok ? res.data?.error || "Réglage impossible." : res.error);
    }
  };
  const affiliateEnabled = data?.affiliate ? data?.affiliate_enabled !== false : false;
  const affiliateSuspended = data?.affiliate_suspended === true;
  const toggleAffiliate = async (next: boolean) => {
    if (!sessionId || affiliateBusy) return;
    if (affiliateSuspended) {
      setMessage("Votre affiliation est suspendue par NOURU. Contactez le support.");
      return;
    }
    setAffiliateBusy(true);
    setMessage(null);
    const res = await apiPostJson<AffiliateWalletDashboard & { message?: string }>(
      endpoints.commerce.affiliateWallet.path,
      { action: "set_affiliate_status", enabled: next },
      { sessionId, timeoutMs: 10000 }
    );
    setAffiliateBusy(false);
    if (res.ok && res.data?.success) {
      setData((prev) => (prev ? { ...prev, ...res.data, affiliate_enabled: next } : res.data));
      setMessage(res.data.message || (next ? "Affiliation activée." : "Affiliation désactivée."));
    } else {
      setMessage(res.ok ? res.data?.error || "Réglage impossible." : res.error);
    }
  };
  const wallet = data?.wallets?.find((item) => item.currency === "CDF") || data?.wallets?.[0];
  const stats = data?.stats;

  return (
    <View style={styles.card}>
      <View style={styles.head}>
        <View style={styles.icon}><Ionicons name="wallet-outline" size={18} color="#FFFFFF" /></View>
        <View style={{ flex: 1 }}>
          <Text style={styles.title}>Wallet & affiliation</Text>
          <Text style={styles.sub}>Partagez des produits, suivez vos ventes et recevez vos commissions après livraison.</Text>
        </View>
        {loading ? <ActivityIndicator color="#C8441A" /> : null}
      </View>

      <View style={styles.walletToggle}>
        <View style={{ flex: 1, gap: 2 }}>
          <Text style={styles.walletToggleTitle}>{walletEnabled ? "Wallet actif" : "Wallet désactivé"}</Text>
          <Text style={styles.walletToggleHint}>
            {walletEnabled
              ? "Payez vos commandes et retirez vos gains depuis votre solde."
              : "Paiements et retraits bloqués. Vos commissions continuent d'être créditées."}
          </Text>
        </View>
        {walletBusy ? <ActivityIndicator color={styles._text} /> : (
          <Switch value={walletEnabled} onValueChange={(v) => void toggleWallet(v)} trackColor={{ false: "#D6D3CC", true: "#C8441A" }} thumbColor="#FFFFFF" />
        )}
      </View>
      {!data?.affiliate ? (
        <Pressable accessibilityRole="button" onPress={activate} style={styles.primary} disabled={loading}>
          <Ionicons name="flash-outline" size={15} color="#FFFFFF" />
          <Text style={styles.primaryText}>Activer l'affiliation</Text>
        </Pressable>
      ) : (
        <>
          <View style={styles.walletToggle}>
            <View style={{ flex: 1, gap: 2 }}>
              <Text style={styles.walletToggleTitle}>{affiliateSuspended ? "Affiliation suspendue" : affiliateEnabled ? "Affiliation active" : "Affiliation désactivée"}</Text>
              <Text style={styles.walletToggleHint}>
                {affiliateSuspended
                  ? "Suspendue par NOURU. Contactez le support pour la réactiver."
                  : affiliateEnabled
                    ? "Vos liens partagés génèrent des commissions après livraison."
                    : "Vos liens ne génèrent plus de commission. Vos gains acquis restent intacts."}
              </Text>
            </View>
            {affiliateBusy ? <ActivityIndicator color={styles._text} /> : (
              <Switch value={affiliateEnabled} disabled={affiliateSuspended} onValueChange={(v) => void toggleAffiliate(v)} trackColor={{ false: "#D6D3CC", true: "#C8441A" }} thumbColor="#FFFFFF" />
            )}
          </View>
          <View style={styles.levelRow}>
            <View style={styles.levelChip}><Text style={styles.levelText}>{levelLabel(data.affiliate.level)}</Text></View>
            <Text style={styles.code}>{data.affiliate.affiliate_code}</Text>
          </View>
          <View style={styles.balanceRow}>
            <Balance label="Disponible" value={money(wallet?.available_balance, wallet?.currency)} tone="#22C55E" styles={styles} />
            <Balance label="En attente" value={money(wallet?.pending_balance, wallet?.currency)} tone="#F59E0B" styles={styles} />
          </View>
          <View style={styles.metrics}>
            <Metric icon="eye-outline" label="Clics" value={String(stats?.clicks || 0)} styles={styles} />
            <Metric icon="cart-outline" label="Ventes" value={String(stats?.sales || 0)} styles={styles} />
            <Metric icon="analytics-outline" label="Conversion" value={`${Number(stats?.conversion_rate || 0).toFixed(1)}%`} styles={styles} />
          </View>
          <View style={styles.actions}>
            <Pressable onPress={share} style={[styles.action, !affiliateEnabled && { opacity: 0.45 }]}><Ionicons name="share-social-outline" size={15} color="#C8441A" /><Text style={styles.actionText}>Partager</Text></Pressable>
            <Pressable onPress={() => (affiliateEnabled ? setQrOpen(true) : setMessage("Réactivez votre affiliation pour afficher votre QR code."))} style={[styles.action, !affiliateEnabled && { opacity: 0.45 }]}><Ionicons name="qr-code-outline" size={15} color="#C8441A" /><Text style={styles.actionText}>QR Code</Text></Pressable>
            <Pressable onPress={() => (walletEnabled ? setWithdrawOpen(true) : setMessage("Réactivez votre Wallet pour retirer vos gains."))} style={[styles.action, !walletEnabled && { opacity: 0.45 }]}><Ionicons name="cash-outline" size={15} color="#C8441A" /><Text style={styles.actionText}>Retirer</Text></Pressable>
          </View>
          {(data.affiliated_shops || []).length > 0 ? (
            <View style={styles.shopsBlock}>
              <Text style={styles.sectionTitle}>Mes boutiques affiliées</Text>
              {(data.affiliated_shops || []).map((shop) => (
                <View key={shop.boutique_id} style={styles.shopRow}>
                  <View style={styles.shopIcon}><Ionicons name="storefront-outline" size={14} color="#C8441A" /></View>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.shopName}>{shop.nom_boutique}</Text>
                    <Text style={styles.shopMeta}>{Number(shop.products_promoted || 0)} produit(s) · {Number(shop.sales || 0)} vente(s)</Text>
                  </View>
                  <View style={styles.shopStatus}><Text style={styles.shopStatusText}>{shop.role === "ambassador" ? "Ambassadeur" : "Affilié"}</Text></View>
                </View>
              ))}
            </View>
          ) : null}
          {(data.transactions || []).slice(0, 3).map((item, __k) => (
            <View key={`${item.id}-${__k}`} style={styles.txRow}>
              <View style={styles.txIcon}><Ionicons name={item.status === "pending" ? "time-outline" : "checkmark-circle-outline"} size={14} color={item.status === "pending" ? "#F59E0B" : "#22C55E"} /></View>
              <View style={{ flex: 1 }}>
                <Text style={styles.txTitle}>{item.description || transactionLabel(item.transaction_type)}</Text>
                <Text style={styles.txDate}>{formatDate(item.created_at)}</Text>
              </View>
              <Text style={styles.txAmount}>{transactionAmount(item)}</Text>
            </View>
          ))}
        </>
      )}
      {message ? <Text style={styles.message}>{message}</Text> : null}

      <Modal visible={qrOpen} transparent animationType="fade" onRequestClose={() => setQrOpen(false)}>
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <View style={styles.modalTop}><Text style={styles.modalTitle}>Votre QR affilié</Text><Pressable onPress={() => setQrOpen(false)}><Ionicons name="close" size={20} color={styles._text} /></Pressable></View>
            {shareUrl ? <View style={styles.qrWrap}><QRCode value={shareUrl} size={210} backgroundColor="#FFFFFF" color="#111111" /></View> : null}
            <Text style={styles.modalHint}>Les ventes attribuées à ce QR suivent les mêmes règles anti-fraude que votre lien.</Text>
            <Pressable style={styles.primary} onPress={share}><Ionicons name="share-social-outline" size={15} color="#FFFFFF" /><Text style={styles.primaryText}>Partager le lien</Text></Pressable>
          </View>
        </View>
      </Modal>

      <Modal visible={withdrawOpen} transparent animationType="slide" onRequestClose={() => setWithdrawOpen(false)}>
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <View style={styles.modalTop}><Text style={styles.modalTitle}>Retirer mes gains</Text><Pressable onPress={() => setWithdrawOpen(false)}><Ionicons name="close" size={20} color={styles._text} /></Pressable></View>
            <View style={styles.providerRow}>{PROVIDERS.map((item) => <Pressable key={item.key} onPress={() => setProvider(item.key)} style={[styles.provider, provider === item.key && { borderColor: item.color, backgroundColor: `${item.color}18` }]}><Text style={[styles.providerText, provider === item.key && { color: item.color }]}>{item.label}</Text></Pressable>)}</View>
            <TextInput value={phone} onChangeText={setPhone} keyboardType="phone-pad" placeholder="Numéro Mobile Money" placeholderTextColor={styles._muted} style={styles.input} />
            <TextInput value={amount} onChangeText={setAmount} keyboardType="decimal-pad" placeholder="Montant en CDF" placeholderTextColor={styles._muted} style={styles.input} />
            <Text style={styles.modalHint}>Le retrait utilise uniquement le solde disponible. Les commissions en attente restent bloquées jusqu'à la livraison.</Text>
            <Pressable onPress={requestWithdrawal} style={styles.primary} disabled={loading}>{loading ? <ActivityIndicator color="#FFFFFF" /> : <Ionicons name="arrow-forward" size={15} color="#FFFFFF" />}<Text style={styles.primaryText}>Demander le retrait</Text></Pressable>
          </View>
        </View>
      </Modal>
    </View>
  );
}

function levelLabel(level?: string) {
  if (level === "influencer") return "Influenceur vérifié";
  if (level === "ambassador") return "Ambassadeur boutique";
  return "Affilié NOURU";
}

function money(value: unknown, currency = "CDF") {
  return `${Number(value || 0).toLocaleString("fr-FR", { maximumFractionDigits: 2 })} ${currency || "CDF"}`;
}

function formatDate(value: string) {
  const date = new Date(value);
  return Number.isNaN(date.getTime()) ? value : date.toLocaleDateString("fr-FR", { day: "2-digit", month: "short" });
}

function transactionLabel(type: string) {
  return type === "affiliate_commission" ? "Commission affiliation" : type === "withdrawal" ? "Retrait" : "Mouvement Wallet";
}

function transactionAmount(item: { available_delta: number | string; pending_delta: number | string; currency: string }) {
  const value = Number(item.available_delta || 0) || Number(item.pending_delta || 0);
  return `${value > 0 ? "+" : ""}${value.toLocaleString("fr-FR")} ${item.currency}`;
}

function Balance({ label, value, tone, styles }: { label: string; value: string; tone: string; styles: ReturnType<typeof makeStyles> }) {
  return <View style={styles.balance}><Text style={[styles.balanceValue, { color: tone }]}>{value}</Text><Text style={styles.balanceLabel}>{label}</Text></View>;
}

function Metric({ icon, label, value, styles }: { icon: keyof typeof Ionicons.glyphMap; label: string; value: string; styles: ReturnType<typeof makeStyles> }) {
  return <View style={styles.metric}><Ionicons name={icon} size={14} color="#C8441A" /><Text style={styles.metricValue}>{value}</Text><Text style={styles.metricLabel}>{label}</Text></View>;
}

function makeStyles(isDark: boolean) {
  const text = isDark ? "#F8FAFC" : "#111827";
  const muted = isDark ? "#9CA3AF" : "#6B7280";
  const card = isDark ? "#161020" : "#FFFFFF";
  const subtle = isDark ? "rgba(255,255,255,0.05)" : "#F5F3FF";
  const border = isDark ? "rgba(255,255,255,0.09)" : "#E9E5F3";
  return Object.assign(StyleSheet.create({
    card: { padding: 13, borderRadius: 14, backgroundColor: card, borderWidth: 1, borderColor: border, gap: 11 },
    head: { flexDirection: "row", alignItems: "center", gap: 10 },
    icon: { width: 38, height: 38, borderRadius: 12, alignItems: "center", justifyContent: "center", backgroundColor: "#C8441A" },
    title: { color: text, fontSize: 13, fontWeight: "900" },
    sub: { color: muted, fontSize: 9.5, fontWeight: "600", lineHeight: 13, marginTop: 2 },
    primary: { minHeight: 40, borderRadius: 12, backgroundColor: "#C8441A", flexDirection: "row", alignItems: "center", justifyContent: "center", gap: 7, paddingHorizontal: 12 },
    primaryText: { color: "#FFFFFF", fontSize: 11, fontWeight: "900" },
    levelRow: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    levelChip: { paddingHorizontal: 9, paddingVertical: 5, borderRadius: 999, backgroundColor: "rgba(250,204,21,0.14)" },
    levelText: { color: "#EAB308", fontSize: 9.5, fontWeight: "900" },
    code: { color: text, fontSize: 11, fontWeight: "900" },
    walletToggle: { flexDirection: "row", alignItems: "center", gap: 12, padding: 12, borderRadius: 14, backgroundColor: subtle, borderWidth: 1, borderColor: border },
    walletToggleTitle: { color: text, fontSize: 14, fontWeight: "900" },
    walletToggleHint: { color: muted, fontSize: 12, lineHeight: 17 },
    balanceRow: { flexDirection: "row", gap: 8 },
    balance: { flex: 1, padding: 10, borderRadius: 11, backgroundColor: subtle, borderWidth: 1, borderColor: border },
    balanceValue: { fontSize: 14, fontWeight: "900" },
    balanceLabel: { color: muted, fontSize: 9, fontWeight: "800", marginTop: 2 },
    metrics: { flexDirection: "row", gap: 6 },
    metric: { flex: 1, alignItems: "center", gap: 3, paddingVertical: 8, borderRadius: 10, backgroundColor: subtle },
    metricValue: { color: text, fontSize: 12, fontWeight: "900" },
    metricLabel: { color: muted, fontSize: 8.5, fontWeight: "700" },
    actions: { flexDirection: "row", gap: 6 },
    action: { flex: 1, minHeight: 34, borderRadius: 10, borderWidth: 1, borderColor: border, backgroundColor: subtle, alignItems: "center", justifyContent: "center", flexDirection: "row", gap: 5 },
    actionText: { color: text, fontSize: 9.5, fontWeight: "800" },
    shopsBlock: { gap: 7, paddingTop: 3 },
    sectionTitle: { color: text, fontSize: 11, fontWeight: "900" },
    shopRow: { flexDirection: "row", alignItems: "center", gap: 8, padding: 8, borderRadius: 11, backgroundColor: subtle, borderWidth: 1, borderColor: border },
    shopIcon: { width: 30, height: 30, borderRadius: 9, alignItems: "center", justifyContent: "center", backgroundColor: "rgba(200,68,26,0.12)" },
    shopName: { color: text, fontSize: 10.5, fontWeight: "900" },
    shopMeta: { color: muted, fontSize: 8.5, fontWeight: "700", marginTop: 1 },
    shopStatus: { paddingHorizontal: 7, paddingVertical: 4, borderRadius: 999, backgroundColor: "rgba(250,204,21,0.14)" },
    shopStatusText: { color: "#EAB308", fontSize: 8, fontWeight: "900" },
    txRow: { flexDirection: "row", alignItems: "center", gap: 8, paddingTop: 8, borderTopWidth: 1, borderTopColor: border },
    txIcon: { width: 28, height: 28, borderRadius: 9, alignItems: "center", justifyContent: "center", backgroundColor: subtle },
    txTitle: { color: text, fontSize: 10, fontWeight: "800" },
    txDate: { color: muted, fontSize: 8.5, fontWeight: "600" },
    txAmount: { color: text, fontSize: 10, fontWeight: "900" },
    message: { color: "#C8441A", fontSize: 9.5, fontWeight: "800", lineHeight: 13 },
    modalBackdrop: { flex: 1, backgroundColor: "rgba(0,0,0,0.65)", justifyContent: "center", padding: 18 },
    modalCard: { borderRadius: 16, padding: 15, backgroundColor: card, borderWidth: 1, borderColor: border, gap: 12 },
    modalTop: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
    modalTitle: { color: text, fontSize: 15, fontWeight: "900" },
    modalHint: { color: muted, fontSize: 10, lineHeight: 15, fontWeight: "600" },
    qrWrap: { alignSelf: "center", padding: 12, borderRadius: 12, backgroundColor: "#FFFFFF" },
    providerRow: { flexDirection: "row", gap: 6 },
    provider: { flex: 1, minHeight: 34, alignItems: "center", justifyContent: "center", borderRadius: 10, borderWidth: 1, borderColor: border, backgroundColor: subtle },
    providerText: { color: muted, fontSize: 9, fontWeight: "900" },
    input: { minHeight: 42, borderRadius: 11, borderWidth: 1, borderColor: border, backgroundColor: subtle, color: text, paddingHorizontal: 11, fontSize: 11, fontWeight: "700" },
  }), { _text: text, _muted: muted });
}
