import React, { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { ActivityIndicator, AppState, Image, KeyboardAvoidingView, Modal, Platform, Pressable, RefreshControl, ScrollView, StyleSheet, Text, TextInput, View } from "react-native";

import { useAuth } from "../../auth/AuthContext";
import { grantCartOffer, listVendorCarts, offerMoney, previewOfferPrice, revokeCartOffer, type VendorCartCustomer, type VendorCartItem } from "../../api/cartOffers";
import { SkeletonList } from "../../components/common/SkeletonBlocks";
import type { ConversationLaunchTarget } from "../ConversationsScreen";
import { useVendorPalette, type VendorPalette } from "./vendorUi";

/**
 * Paniers clients : la boutique voit, presque en direct, quels clients ont ses produits en panier et peut
 * accorder une réduction personnelle (pourcentage ou montant fixe, durée limitée). Le client la voit aussitôt
 * dans son panier et dans la conversation ; le serveur l'applique au paiement.
 */
const POLL_MS = 10000;
const DURATIONS = [{ h: 2, label: "2 h" }, { h: 24, label: "24 h" }, { h: 48, label: "2 jours" }, { h: 168, label: "7 jours" }];

function timeAgo(date: string) {
  const t = new Date(String(date).replace(" ", "T")).getTime();
  if (!t) return "";
  const min = Math.max(0, Math.round((Date.now() - t) / 60000));
  if (min < 1) return "à l'instant";
  if (min < 60) return `il y a ${min} min`;
  const h = Math.round(min / 60);
  return h < 24 ? `il y a ${h} h` : `il y a ${Math.round(h / 24)} j`;
}

export default function VendorCartsScreen({ onOpenConversation }: { onOpenConversation?: (target: ConversationLaunchTarget) => void }) {
  const { sessionId } = useAuth();
  const p = useVendorPalette();
  const s = useMemo(() => makeStyles(p), [p]);
  const [customers, setCustomers] = useState<VendorCartCustomer[] | null>(null);
  const [boutiqueId, setBoutiqueId] = useState(0);
  const [error, setError] = useState<string | null>(null);
  const [refreshing, setRefreshing] = useState(false);
  const [target, setTarget] = useState<{ customer: VendorCartCustomer; item: VendorCartItem } | null>(null);
  const [lastSync, setLastSync] = useState(0);

  const load = useCallback(async () => {
    const res = await listVendorCarts({ sessionId });
    if (res.ok && res.data?.success) {
      setCustomers(res.data.customers ?? []);
      setBoutiqueId(Number(res.data.boutique_id || 0));
      setError(null);
      setLastSync(Date.now());
    } else if (!customers) setError(res.ok ? res.data?.error || "Paniers indisponibles." : res.error);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [sessionId]);

  // Rafraîchi toutes les 10 s quand l'app est au premier plan.
  useEffect(() => {
    void load();
    const timer = setInterval(() => { if (AppState.currentState === "active") void load(); }, POLL_MS);
    return () => clearInterval(timer);
  }, [load]);

  const revoke = async (offerId: number) => {
    await revokeCartOffer(offerId, { sessionId });
    void load();
  };

  const withOffers = (customers ?? []).reduce((n, c) => n + c.items.filter((i) => i.offer).length, 0);

  return (
    <View style={{ flex: 1 }}>
      <ScrollView contentContainerStyle={s.scroll} refreshControl={<RefreshControl refreshing={refreshing} onRefresh={async () => { setRefreshing(true); await load(); setRefreshing(false); }} tintColor={p.text} />}>
        <View style={s.head}>
          <View style={{ flex: 1 }}>
            <Text style={s.title}>Paniers clients</Text>
            <Text style={s.sub}>Accordez une réduction personnelle : le client la voit aussitôt dans son panier.</Text>
          </View>
          <View style={s.live}><View style={s.liveDot} /><Text style={s.liveText}>En direct</Text></View>
        </View>

        {customers ? (
          <View style={s.stats}>
            <Stat s={s} value={String(customers.length)} label="clients" />
            <Stat s={s} value={String(customers.reduce((n, c) => n + c.items.length, 0))} label="produits en panier" />
            <Stat s={s} value={String(withOffers)} label="réductions actives" />
          </View>
        ) : null}

        {!customers && !error ? <SkeletonList rows={5} avatar={44} round /> : null}
        {error ? <Text style={s.error}>{error}</Text> : null}
        {customers && customers.length === 0 ? (
          <View style={s.empty}>
            <Ionicons name="cart-outline" size={26} color={p.muted} />
            <Text style={s.emptyTitle}>Aucun panier pour le moment</Text>
            <Text style={s.sub}>Dès qu'un client ajoute un de vos produits, il apparaît ici.</Text>
          </View>
        ) : null}

        {(customers ?? []).map((c) => (
          <View key={c.customer_id} style={s.card}>
            <View style={s.customerRow}>
              <View style={s.avatar}>
                {c.photo ? <Image source={{ uri: c.photo }} style={StyleSheet.absoluteFillObject} /> : <Text style={s.avatarText}>{c.name.charAt(0).toUpperCase()}</Text>}
                {c.online ? <View style={s.onlineDot} /> : null}
              </View>
              <View style={{ flex: 1 }}>
                <Text style={s.customerName} numberOfLines={1}>{c.name}</Text>
                <Text style={s.meta}>{`${c.online ? "En ligne · " : ""}panier ${timeAgo(c.updated_at)} · ${Object.entries(c.total).map(([cur, v]) => offerMoney(v, cur)).join(" + ")}`}</Text>
              </View>
              {boutiqueId > 0 && onOpenConversation ? (
                <Pressable accessibilityRole="button" accessibilityLabel={`Écrire à ${c.name}`} onPress={() => onOpenConversation({ boutiqueId, peerId: c.customer_id, perspective: "vendor", name: c.name, avatarUri: c.photo ?? null })} style={s.iconBtn}>
                  <Ionicons name="chatbubble-ellipses-outline" size={17} color={p.text} />
                </Pressable>
              ) : null}
            </View>

            {c.items.map((it) => (
              <View key={`${it.product_id}-${it.size}-${it.color}`} style={s.item}>
                <View style={s.thumb}>{it.image ? <Image source={{ uri: it.image }} style={StyleSheet.absoluteFillObject} /> : <Ionicons name="cube-outline" size={16} color={p.muted} />}</View>
                <View style={{ flex: 1, gap: 2 }}>
                  <Text style={s.itemName} numberOfLines={1}>{it.name}</Text>
                  <Text style={s.meta} numberOfLines={1}>{[`× ${it.qty}`, it.size, it.color, `stock ${it.stock}`].filter(Boolean).join(" · ")}</Text>
                  {it.offer ? (
                    <View style={s.priceRow}>
                      <Text style={s.priceNew}>{offerMoney(it.final_price, it.currency)}</Text>
                      <Text style={s.priceOld}>{offerMoney(it.price, it.currency)}</Text>
                      <View style={s.offerChip}><Text style={s.offerChipText}>{it.offer.label}</Text></View>
                    </View>
                  ) : (
                    <Text style={s.price}>{offerMoney(it.price, it.currency)}</Text>
                  )}
                </View>
                {it.offer ? (
                  <Pressable accessibilityRole="button" onPress={() => void revoke(it.offer!.id)} style={[s.actionBtn, s.actionGhost]}>
                    <Text style={[s.actionText, { color: p.text }]}>Retirer</Text>
                  </Pressable>
                ) : (
                  <Pressable accessibilityRole="button" onPress={() => setTarget({ customer: c, item: it })} style={s.actionBtn}>
                    <Ionicons name="pricetag-outline" size={13} color="#FFFFFF" />
                    <Text style={s.actionText}>Réduction</Text>
                  </Pressable>
                )}
              </View>
            ))}
          </View>
        ))}
        {lastSync ? <Text style={s.sync}>{`Mis à jour ${timeAgo(new Date(lastSync).toISOString())}`}</Text> : null}
      </ScrollView>

      <GrantSheet target={target} p={p} s={s} sessionId={sessionId} onClose={() => setTarget(null)} onDone={() => { setTarget(null); void load(); }} />
    </View>
  );
}

function Stat({ s, value, label }: { s: Styles; value: string; label: string }) {
  return (
    <View style={s.stat}>
      <Text style={s.statValue}>{value}</Text>
      <Text style={s.statLabel}>{label}</Text>
    </View>
  );
}

function GrantSheet({ target, p, s, sessionId, onClose, onDone }: {
  target: { customer: VendorCartCustomer; item: VendorCartItem } | null;
  p: VendorPalette; s: Styles; sessionId?: string | null; onClose: () => void; onDone: () => void;
}) {
  const [type, setType] = useState<"percent" | "fixed">("percent");
  const [value, setValue] = useState("10");
  const [hours, setHours] = useState(48);
  const [note, setNote] = useState("");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const openedFor = useRef<number | null>(null);

  useEffect(() => {
    if (target && openedFor.current !== target.item.product_id) {
      openedFor.current = target.item.product_id;
      setType("percent"); setValue("10"); setHours(48); setNote(""); setError(null);
    }
    if (!target) openedFor.current = null;
  }, [target]);

  if (!target) return null;
  const { item, customer } = target;
  const num = Number(String(value).replace(",", ".")) || 0;
  const newPrice = previewOfferPrice(item.price, type, num);
  const invalid = num <= 0 || (type === "percent" ? num > 90 : num >= item.price);

  const submit = async () => {
    if (invalid) return;
    setBusy(true);
    setError(null);
    const res = await grantCartOffer({ customer_id: customer.customer_id, product_id: item.product_id, type, value: num, hours, note: note.trim() || undefined }, { sessionId });
    setBusy(false);
    if (res.ok && res.data?.success) onDone();
    else setError(res.ok ? res.data?.error || "Réduction impossible." : res.error);
  };

  return (
    <Modal visible transparent animationType="slide" onRequestClose={onClose}>
      <KeyboardAvoidingView behavior={Platform.OS === "ios" ? "padding" : undefined} style={s.sheetBackdrop}>
        <Pressable style={{ flex: 1 }} onPress={onClose} />
        <View style={s.sheet}>
          <View style={s.grabber} />
          <Text style={s.sheetTitle}>{`Réduction pour ${customer.name}`}</Text>
          <View style={s.item}>
            <View style={s.thumb}>{item.image ? <Image source={{ uri: item.image }} style={StyleSheet.absoluteFillObject} /> : null}</View>
            <View style={{ flex: 1 }}>
              <Text style={s.itemName} numberOfLines={1}>{item.name}</Text>
              <Text style={s.meta}>{`Prix actuel ${offerMoney(item.price, item.currency)} · × ${item.qty}`}</Text>
            </View>
          </View>

          <View style={s.segment}>
            {(["percent", "fixed"] as const).map((k) => (
              <Pressable key={k} accessibilityRole="button" onPress={() => { setType(k); setValue(k === "percent" ? "10" : ""); }} style={[s.segBtn, type === k && s.segOn]}>
                <Text style={[s.segText, type === k && s.segTextOn]}>{k === "percent" ? "Pourcentage" : `Montant (${item.currency === "USD" ? "USD" : "FC"})`}</Text>
              </Pressable>
            ))}
          </View>
          {type === "percent" ? (
            <View style={s.quickRow}>
              {[5, 10, 15, 20, 30].map((v) => (
                <Pressable key={v} accessibilityRole="button" onPress={() => setValue(String(v))} style={[s.quick, num === v && s.quickOn]}>
                  <Text style={[s.quickText, num === v && s.segTextOn]}>{`-${v} %`}</Text>
                </Pressable>
              ))}
            </View>
          ) : null}
          <TextInput value={value} onChangeText={setValue} keyboardType="decimal-pad" placeholder={type === "percent" ? "Pourcentage" : "Montant de la réduction"} placeholderTextColor={p.muted} style={s.input} />

          <View style={s.preview}>
            <Text style={s.meta}>Le client paiera</Text>
            <Text style={s.previewPrice}>{offerMoney(newPrice, item.currency)}</Text>
            <Text style={s.priceOld}>{offerMoney(item.price, item.currency)}</Text>
          </View>

          <Text style={s.label}>Valable</Text>
          <View style={s.quickRow}>
            {DURATIONS.map((d) => (
              <Pressable key={d.h} accessibilityRole="button" onPress={() => setHours(d.h)} style={[s.quick, hours === d.h && s.quickOn]}>
                <Text style={[s.quickText, hours === d.h && s.segTextOn]}>{d.label}</Text>
              </Pressable>
            ))}
          </View>
          <TextInput value={note} onChangeText={setNote} placeholder="Message au client (facultatif)" placeholderTextColor={p.muted} style={s.input} maxLength={200} />

          {error ? <Text style={s.error}>{error}</Text> : null}
          {invalid && value !== "" ? <Text style={s.error}>{type === "percent" ? "Entre 1 et 90 %." : "Le montant doit être inférieur au prix."}</Text> : null}
          <Pressable accessibilityRole="button" disabled={busy || invalid} onPress={() => void submit()} style={[s.cta, (busy || invalid) && { opacity: 0.45 }]}>
            {busy ? <ActivityIndicator color="#FFFFFF" /> : <Text style={s.ctaText}>Accorder la réduction</Text>}
          </Pressable>
        </View>
      </KeyboardAvoidingView>
    </Modal>
  );
}

type Styles = ReturnType<typeof makeStyles>;

function makeStyles(p: VendorPalette) {
  return StyleSheet.create({
    scroll: { padding: 14, gap: 10, paddingBottom: 120 },
    head: { flexDirection: "row", alignItems: "flex-start", gap: 10 },
    title: { color: p.text, fontSize: 17, fontWeight: "900" },
    sub: { color: p.muted, fontSize: 12, lineHeight: 16, marginTop: 2 },
    live: { flexDirection: "row", alignItems: "center", gap: 5, paddingHorizontal: 9, height: 24, borderRadius: 12, backgroundColor: p.card },
    liveDot: { width: 7, height: 7, borderRadius: 4, backgroundColor: "#22C55E" },
    liveText: { color: p.text, fontSize: 11, fontWeight: "800" },
    stats: { flexDirection: "row", gap: 8 },
    stat: { flex: 1, backgroundColor: p.card, borderRadius: 12, padding: 10, borderWidth: 1, borderColor: p.border },
    statValue: { color: p.text, fontSize: 18, fontWeight: "900" },
    statLabel: { color: p.muted, fontSize: 10.5, fontWeight: "700" },
    card: { backgroundColor: p.card, borderRadius: 14, borderWidth: 1, borderColor: p.border, padding: 12, gap: 8 },
    customerRow: { flexDirection: "row", alignItems: "center", gap: 10 },
    avatar: { width: 40, height: 40, borderRadius: 20, backgroundColor: p.raised, alignItems: "center", justifyContent: "center", overflow: "hidden" },
    avatarText: { color: p.text, fontSize: 15, fontWeight: "900" },
    onlineDot: { position: "absolute", right: 1, bottom: 1, width: 10, height: 10, borderRadius: 5, backgroundColor: "#22C55E", borderWidth: 2, borderColor: p.card },
    customerName: { color: p.text, fontSize: 14, fontWeight: "800" },
    meta: { color: p.muted, fontSize: 11.5 },
    iconBtn: { width: 34, height: 34, borderRadius: 17, borderWidth: 1, borderColor: p.border, alignItems: "center", justifyContent: "center" },
    item: { flexDirection: "row", alignItems: "center", gap: 10, paddingTop: 8, borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: p.border },
    thumb: { width: 48, height: 48, borderRadius: 10, backgroundColor: p.raised, overflow: "hidden", alignItems: "center", justifyContent: "center" },
    itemName: { color: p.text, fontSize: 13, fontWeight: "700" },
    price: { color: p.text, fontSize: 13, fontWeight: "900" },
    priceRow: { flexDirection: "row", alignItems: "center", gap: 6 },
    priceNew: { color: p.accent, fontSize: 13, fontWeight: "900" },
    priceOld: { color: p.muted, fontSize: 11.5, textDecorationLine: "line-through" },
    offerChip: { backgroundColor: "rgba(200,68,26,0.12)", borderRadius: 6, paddingHorizontal: 6, paddingVertical: 1 },
    offerChipText: { color: p.accent, fontSize: 10.5, fontWeight: "900" },
    actionBtn: { flexDirection: "row", alignItems: "center", gap: 4, height: 30, paddingHorizontal: 10, borderRadius: 15, backgroundColor: p.accent },
    actionGhost: { backgroundColor: "transparent", borderWidth: 1, borderColor: p.border },
    actionText: { color: "#FFFFFF", fontSize: 11.5, fontWeight: "800" },
    empty: { alignItems: "center", gap: 6, paddingVertical: 40 },
    emptyTitle: { color: p.text, fontSize: 14, fontWeight: "800" },
    error: { color: p.danger, fontSize: 12, fontWeight: "700" },
    sync: { color: p.muted, fontSize: 10.5, textAlign: "center" },
    sheetBackdrop: { flex: 1, backgroundColor: "rgba(0,0,0,0.45)" },
    sheet: { backgroundColor: p.bg, borderTopLeftRadius: 20, borderTopRightRadius: 20, padding: 16, paddingBottom: 28, gap: 10 },
    grabber: { alignSelf: "center", width: 38, height: 4, borderRadius: 2, backgroundColor: p.border },
    sheetTitle: { color: p.text, fontSize: 16, fontWeight: "900" },
    segment: { flexDirection: "row", backgroundColor: p.card, borderRadius: 12, padding: 3, borderWidth: 1, borderColor: p.border },
    segBtn: { flex: 1, height: 34, borderRadius: 9, alignItems: "center", justifyContent: "center" },
    segOn: { backgroundColor: p.ink },
    segText: { color: p.text, fontSize: 12, fontWeight: "800" },
    segTextOn: { color: p.onInk },
    quickRow: { flexDirection: "row", flexWrap: "wrap", gap: 6 },
    quick: { height: 30, paddingHorizontal: 12, borderRadius: 15, borderWidth: 1, borderColor: p.border, alignItems: "center", justifyContent: "center" },
    quickOn: { backgroundColor: p.ink, borderColor: p.ink },
    quickText: { color: p.text, fontSize: 12, fontWeight: "800" },
    input: { height: 42, borderRadius: 10, borderWidth: 1, borderColor: p.border, backgroundColor: p.card, color: p.text, paddingHorizontal: 12, fontSize: 14 },
    preview: { flexDirection: "row", alignItems: "baseline", gap: 8, padding: 12, borderRadius: 12, backgroundColor: "rgba(200,68,26,0.08)" },
    previewPrice: { color: p.accent, fontSize: 20, fontWeight: "900" },
    label: { color: p.text, fontSize: 12, fontWeight: "800" },
    cta: { height: 46, borderRadius: 23, backgroundColor: p.accent, alignItems: "center", justifyContent: "center", marginTop: 4 },
    ctaText: { color: "#FFFFFF", fontSize: 14, fontWeight: "900" },
  });
}
