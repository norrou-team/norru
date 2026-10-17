import React, { useMemo } from "react";
import { Pressable, StyleSheet, Text, View } from "react-native";

import { useTheme } from "../../context/ThemeContext";

export type ShipChoice = {
  rule_id: number;
  label: string;
  delivery_scope?: string;
  delivery_mode?: string;
  amount: number;
  currency?: string;
  is_free?: boolean;
  free_threshold?: number | null;
  free_remaining?: number | null;
  estimated_label?: string;
  eta?: { date_label?: string; label?: string; estimated?: boolean } | null;
};

export type ShopShippingDetail = {
  boutique_id: number;
  name: string;
  subtotal?: number;
  currency: string;
  amount: number;
  mode?: "delivery" | "pickup";
  status?: "ok" | "pickup" | "unavailable" | "address_required" | "to_confirm" | string;
  zone_label?: string;
  delivery_scope?: string;
  delivery_mode?: string;
  rule_id?: number;
  is_free?: boolean;
  free_reason?: string | null;
  free_shipping_min?: number | null;
  free_remaining?: number | null;
  estimated_label?: string;
  eta?: { date_label?: string; label?: string; estimated?: boolean } | null;
  choices?: ShipChoice[];
  reason?: string;
  covered?: string[];
  pickup_available?: boolean;
  delivery_available?: boolean;
  store?: { name?: string; address?: string; phone?: string };
  address?: { label?: string; recipient_name?: string; phone?: string; country?: string; province?: string; city?: string; commune?: string; quartier?: string; avenue?: string; number?: string; landmark?: string };
};

type Props = {
  shop: ShopShippingDetail;
  savedAddressLabel?: string;
  format: (amount: number, currency?: string) => string;
  onMode: (mode: "delivery" | "pickup") => void;
  onPickAddress: () => void;
  onSelectRule: (ruleId: number) => void;
};

function addressLine(a?: ShopShippingDetail["address"]) {
  if (!a) return "";
  return [[a.number, a.avenue].filter(Boolean).join(" "), a.quartier, a.commune, a.city, a.country].filter(Boolean).join(", ");
}

const SCOPE_TEXT: Record<string, string> = {
  quartier: "Quartier",
  commune: "Commune",
  city: "Ville",
  province: "Province",
  country: "National",
  international: "International",
};

/** Bloc « Expédition » d'une boutique : mode, adresse, zone, prix, délai et livraison offerte. */
export default function ShopShipping({ shop, savedAddressLabel, format, onMode, onPickAddress, onSelectRule }: Props) {
  const { mode: themeMode } = useTheme();
  const isDark = themeMode === "dark";
  const s = useMemo(() => makeStyles(isDark), [isDark]);
  const mode = shop.mode === "pickup" ? "pickup" : "delivery";
  const status = shop.status || "ok";
  const pickupOk = shop.pickup_available !== false;
  const deliveryOk = shop.delivery_available !== false;
  const choices = shop.choices || [];
  const addr = shop.address;
  const hasAddr = !!(addr && (addr.city || addr.commune || addr.country));
  const fee = Number(shop.amount) || 0;

  return (
    <View style={s.wrap}>
      <Text style={s.heading}>Expédition</Text>

      <View style={s.segment}>
        {([["delivery", "Livraison", deliveryOk], ["pickup", "Retrait en boutique", pickupOk]] as const).map(([key, label, enabled]) => {
          const active = mode === key;
          return (
            <Pressable
              key={key}
              accessibilityRole="radio"
              accessibilityState={{ selected: active, disabled: !enabled }}
              disabled={!enabled}
              onPress={() => onMode(key)}
              style={[s.segItem, active && s.segActive, !enabled && { opacity: 0.4 }]}
            >
              <Text style={[s.segText, active && s.segTextActive]}>{label}</Text>
              <Text style={[s.segSub, active && s.segSubActive]}>{key === "pickup" ? "Gratuit" : "À votre adresse"}</Text>
            </Pressable>
          );
        })}
      </View>

      {mode === "pickup" ? (
        <View style={s.panel}>
          <Text style={s.panelTitle}>Retrait gratuit</Text>
          <Text style={s.line}>{shop.store?.address || "Adresse communiquée par la boutique après la commande."}</Text>
          {shop.store?.phone ? <Text style={s.line}>{`Tél. ${shop.store.phone}`}</Text> : null}
          <Text style={s.hint}>Après paiement, vous recevez un QR code à usage unique à présenter en boutique.</Text>
        </View>
      ) : (
        <>
          <Pressable accessibilityRole="button" onPress={onPickAddress} style={s.addrBox}>
            <View style={{ flex: 1, gap: 3 }}>
              {hasAddr ? (
                <>
                  <Text style={s.addrTitle}>{savedAddressLabel || addr?.label || "Adresse de livraison"}{addr?.recipient_name ? ` · ${addr.recipient_name}` : ""}</Text>
                  <Text style={s.line} numberOfLines={2}>{addressLine(addr)}</Text>
                  {addr?.landmark ? <Text style={s.hint}>Repère : {addr.landmark}</Text> : null}
                </>
              ) : (
                <Text style={s.addrTitle}>Choisir une adresse de livraison</Text>
              )}
            </View>
            <View style={s.linkBtn}><Text style={s.linkText}>{hasAddr ? "Modifier" : "Ajouter"}</Text></View>
          </Pressable>

          {status === "ok" ? (
            <View style={s.panel}>
              <View style={s.okRow}>
                <View style={s.okDot} />
                <Text style={s.okText}>Livraison disponible</Text>
                {shop.zone_label ? (
                  <View style={s.scopeBadge}><Text style={s.scopeText}>{SCOPE_TEXT[shop.delivery_scope || ""] || "Zone"}</Text></View>
                ) : null}
              </View>
              <View style={s.priceRow}>
                <Text style={s.price}>{shop.is_free || fee <= 0 ? "Offerte" : format(fee, shop.currency)}</Text>
                {shop.is_free && shop.free_reason === "threshold" ? <Text style={s.freeNote}>seuil atteint</Text> : null}
              </View>
              {shop.eta?.date_label || shop.estimated_label ? (
                <Text style={s.eta}>
                  {`Livraison estimée ${shop.eta?.date_label ?? ""}`.trim()}
                  {shop.estimated_label ? ` · ${shop.estimated_label}` : ""}
                </Text>
              ) : null}
              {shop.zone_label ? <Text style={s.hint}>{shop.zone_label}</Text> : null}

              {!shop.is_free && Number(shop.free_remaining) > 0 ? (
                <View style={s.freeBox}>
                  <Text style={s.freeText}>{`Plus que ${format(Number(shop.free_remaining), shop.currency)} pour la livraison offerte`}</Text>
                  {Number(shop.free_shipping_min) > 0 ? (
                    <View style={s.track}><View style={[s.fill, { width: `${Math.max(6, Math.min(100, ((Number(shop.free_shipping_min) - Number(shop.free_remaining)) / Number(shop.free_shipping_min)) * 100))}%` }]} /></View>
                  ) : null}
                </View>
              ) : null}

              {choices.length > 1 ? (
                <View style={{ gap: 8, marginTop: 4 }}>
                  <Text style={s.hint}>Choisissez votre option</Text>
                  {choices.map((c) => {
                    const active = Number(c.rule_id) === Number(shop.rule_id);
                    return (
                      <Pressable key={c.rule_id} accessibilityRole="radio" accessibilityState={{ selected: active }} onPress={() => onSelectRule(c.rule_id)} style={[s.choice, active && s.choiceOn]}>
                        <View style={[s.radio, active && s.radioOn]}>{active ? <View style={s.radioDot} /> : null}</View>
                        <View style={{ flex: 1 }}>
                          <Text style={s.choiceTitle}>{c.label}</Text>
                          <Text style={s.hint}>{c.eta?.date_label || c.estimated_label || ""}</Text>
                        </View>
                        <Text style={s.choicePrice}>{c.is_free || Number(c.amount) <= 0 ? "Offerte" : format(Number(c.amount), c.currency || shop.currency)}</Text>
                      </Pressable>
                    );
                  })}
                </View>
              ) : null}
            </View>
          ) : null}

          {status === "unavailable" ? (
            <View style={[s.panel, s.panelBad]}>
              <Text style={s.badTitle}>Cette boutique ne livre pas à cette adresse.</Text>
              {shop.reason ? <Text style={s.line}>{shop.reason}</Text> : null}
              {shop.covered && shop.covered.length > 0 ? <Text style={s.hint}>{`Elle livre : ${shop.covered.join(", ")}`}</Text> : null}
              <View style={s.actionsRow}>
                <Pressable accessibilityRole="button" onPress={onPickAddress} style={s.actionBtn}><Text style={s.actionText}>Changer d'adresse</Text></Pressable>
                {pickupOk ? <Pressable accessibilityRole="button" onPress={() => onMode("pickup")} style={s.actionBtn}><Text style={s.actionText}>Retrait en boutique</Text></Pressable> : null}
              </View>
            </View>
          ) : null}

          {status === "address_required" ? (
            <View style={s.panel}>
              <Text style={s.panelTitle}>Adresse requise</Text>
              <Text style={s.line}>Choisissez une adresse pour connaître le prix et le délai de livraison.</Text>
            </View>
          ) : null}

          {status === "to_confirm" ? (
            <View style={s.panel}>
              <Text style={s.panelTitle}>Tarif confirmé par la boutique</Text>
              <Text style={s.line}>{shop.reason || "La boutique vous communique le tarif après la commande."}</Text>
            </View>
          ) : null}
        </>
      )}
    </View>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0A0A0A" : "#FFFFFF";
  const card = isDark ? "#1B1B1B" : "#F6F6F6";
  const border = isDark ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.08)";
  const text = isDark ? "#FAFAFA" : "#141414";
  const muted = isDark ? "#A3A3A3" : "#6B6B6B";
  const ink = isDark ? "#FAFAFA" : "#141414";
  const onInk = isDark ? "#141414" : "#FFFFFF";
  return StyleSheet.create({
    wrap: { gap: 12, paddingTop: 14, marginTop: 6, borderTopWidth: 1, borderTopColor: border },
    heading: { color: text, fontSize: 16.5, fontWeight: "900" },
    segment: { flexDirection: "row", gap: 10 },
    segItem: { flex: 1, minHeight: 62, borderRadius: 16, borderWidth: 1.5, borderColor: border, backgroundColor: card, alignItems: "center", justifyContent: "center", paddingHorizontal: 8, gap: 2 },
    segActive: { backgroundColor: ink, borderColor: ink },
    segText: { color: text, fontSize: 15, fontWeight: "900", textAlign: "center" },
    segTextActive: { color: onInk },
    segSub: { color: muted, fontSize: 12 },
    segSubActive: { color: isDark ? "#4A4A4A" : "#D4D4D4" },
    addrBox: { flexDirection: "row", alignItems: "center", gap: 12, backgroundColor: card, borderRadius: 16, padding: 14, borderWidth: 1, borderColor: border, minHeight: 64 },
    addrTitle: { color: text, fontSize: 15, fontWeight: "800" },
    linkBtn: { height: 38, paddingHorizontal: 14, borderRadius: 19, borderWidth: 1, borderColor: ink, alignItems: "center", justifyContent: "center" },
    linkText: { color: text, fontSize: 13.5, fontWeight: "800" },
    panel: { backgroundColor: card, borderRadius: 16, padding: 16, gap: 8, borderWidth: 1, borderColor: border },
    panelBad: { borderColor: "#B91C1C", backgroundColor: isDark ? "rgba(185,28,28,0.12)" : "rgba(185,28,28,0.06)" },
    panelTitle: { color: text, fontSize: 15.5, fontWeight: "900" },
    badTitle: { color: "#B91C1C", fontSize: 15.5, fontWeight: "900" },
    okRow: { flexDirection: "row", alignItems: "center", gap: 8 },
    okDot: { width: 9, height: 9, borderRadius: 5, backgroundColor: "#16A34A" },
    okText: { color: text, fontSize: 14.5, fontWeight: "800", flex: 1 },
    scopeBadge: { backgroundColor: ink, borderRadius: 8, paddingHorizontal: 9, paddingVertical: 3 },
    scopeText: { color: onInk, fontSize: 11.5, fontWeight: "900" },
    priceRow: { flexDirection: "row", alignItems: "baseline", gap: 8 },
    price: { color: text, fontSize: 26, fontWeight: "900", letterSpacing: -0.5 },
    freeNote: { color: "#16A34A", fontSize: 13, fontWeight: "800" },
    eta: { color: text, fontSize: 14, fontWeight: "700", lineHeight: 20 },
    line: { color: muted, fontSize: 13.5, lineHeight: 19 },
    hint: { color: muted, fontSize: 12.5, lineHeight: 17 },
    freeBox: { gap: 8, backgroundColor: bg, borderRadius: 12, padding: 12, borderWidth: 1, borderColor: border },
    freeText: { color: text, fontSize: 13.5, fontWeight: "700" },
    track: { height: 7, borderRadius: 4, backgroundColor: border, overflow: "hidden" },
    fill: { height: 7, borderRadius: 4, backgroundColor: "#C8441A" },
    choice: { flexDirection: "row", alignItems: "center", gap: 12, backgroundColor: bg, borderRadius: 14, padding: 14, borderWidth: 1.5, borderColor: border, minHeight: 60 },
    choiceOn: { borderColor: "#C8441A" },
    choiceTitle: { color: text, fontSize: 14.5, fontWeight: "800" },
    choicePrice: { color: text, fontSize: 15, fontWeight: "900" },
    radio: { width: 22, height: 22, borderRadius: 11, borderWidth: 2, borderColor: muted, alignItems: "center", justifyContent: "center" },
    radioOn: { borderColor: "#C8441A" },
    radioDot: { width: 11, height: 11, borderRadius: 6, backgroundColor: "#C8441A" },
    actionsRow: { flexDirection: "row", flexWrap: "wrap", gap: 10, marginTop: 4 },
    actionBtn: { height: 46, paddingHorizontal: 16, borderRadius: 23, borderWidth: 1, borderColor: ink, alignItems: "center", justifyContent: "center" },
    actionText: { color: text, fontSize: 14, fontWeight: "800" },
  });
}
