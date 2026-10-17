import React, { useCallback, useEffect, useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { ActivityIndicator, Pressable, RefreshControl, ScrollView, StyleSheet, Text, View } from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";

import { apiGetJson } from "../../api/http";
import { endpoints } from "../../api/endpoints";
import { useAuth } from "../../auth/AuthContext";
import { useTheme } from "../../context/ThemeContext";

/**
 * Aide et support du vendeur, branchés sur l'app :
 *  - l'état RÉEL de la boutique (commandes à préparer, messages, catalogue, livraison), chaque point ouvre la bonne section ;
 *  - des guides exacts sur ce que l'app sait faire.
 * Avant : écran de façade (numéro de téléphone, e-mail, délais et taux inventés).
 */
type Props = { onClose: () => void; onNavigate?: (section: string) => void };

type Check = { key: string; icon: keyof typeof Ionicons.glyphMap; title: string; detail: string; tone: "ok" | "todo" | "info"; section?: string; action?: string };

const GUIDES: Array<{ q: string; a: string; section?: string }> = [
  { q: "Ajouter un produit", a: "Produits › bouton +. Photos, prix (franc ou dollar), stock et catégorie. La référence (SKU) est créée automatiquement et ne change jamais.", section: "products" },
  { q: "Mettre un produit en ligne ou le masquer", a: "Produits › interrupteur sur la ligne du produit. Un produit masqué n'apparaît ni dans la boutique, ni dans les lives, et ne peut pas être acheté.", section: "products" },
  { q: "Lancer un live shopping", a: "Live shopping › Préparer : titre, produits, puis « Prix et stock du live » avant le démarrage. Pendant le live, touchez un produit pour le présenter à tous les spectateurs.", section: "live" },
  { q: "Programme ambassadeur (live)", a: "Dans le live › Actions › Programme ambassadeur : vous fixez la réduction des acheteurs et la commission de ceux qui partagent leur code. La commission est versée après livraison.", section: "live" },
  { q: "Promotions et coupons", a: "Promotions : réductions, coupons et ventes flash. Un coupon du live doit exister dans Promotions pour s'appliquer au paiement.", section: "promos" },
  { q: "Zones et tarifs de livraison", a: "Livraison : ajoutez les villes ou zones que vous desservez et leurs tarifs. Sans zone, les clients d'une autre ville ne peuvent pas commander.", section: "delivery" },
  { q: "Traiter une commande", a: "Commandes : préparez, expédiez puis remettez. Le client est prévenu à chaque étape.", section: "orders" },
  { q: "Écrire à mes clients", a: "Diffuser une annonce envoie un message à vos abonnés, aux nouveaux clients ou aux anniversaires du jour. Les réponses arrivent dans vos messages.", section: "announce" },
];

export default function SupportScreen({ onClose, onNavigate }: Props) {
  const { mode } = useTheme();
  const { sessionId, user } = useAuth();
  const s = useMemo(() => makeStyles(mode === "dark"), [mode]);
  const [metrics, setMetrics] = useState<Record<string, number> | null>(null);
  const [loading, setLoading] = useState(true);
  const [openGuide, setOpenGuide] = useState<number | null>(null);

  const load = useCallback(async () => {
    setLoading(true);
    const qs = new URLSearchParams();
    if (user?.boutique_id) qs.set("boutique_id", String(user.boutique_id));
    if (user?.nom_boutique) qs.set("boutique", String(user.nom_boutique));
    const res = await apiGetJson<{ success?: boolean; data?: Record<string, number> }>(`${endpoints.dashboard.headerMetrics.path}?${qs.toString()}`, { sessionId, timeoutMs: 10000 });
    if (res.ok && res.data?.success !== false) setMetrics(res.data?.data || {});
    setLoading(false);
  }, [sessionId, user?.boutique_id, user?.nom_boutique]);

  useEffect(() => { void load(); }, [load]);

  const n = (k: string) => Number(metrics?.[k] ?? 0) || 0;
  const checks: Check[] = metrics ? [
    n("orders_pending") > 0
      ? { key: "orders", icon: "bag-handle-outline", title: `${n("orders_pending")} commande${n("orders_pending") > 1 ? "s" : ""} à traiter`, detail: "Préparez-les : le client est prévenu à chaque étape.", tone: "todo", section: "orders", action: "Traiter" }
      : { key: "orders", icon: "bag-check-outline", title: "Aucune commande en attente", detail: "Tout est à jour.", tone: "ok" },
    n("unread_messages") > 0
      ? { key: "messages", icon: "chatbubbles-outline", title: `${n("unread_messages")} message${n("unread_messages") > 1 ? "s" : ""} non lu${n("unread_messages") > 1 ? "s" : ""}`, detail: "Une réponse rapide rassure et fait vendre.", tone: "todo" }
      : { key: "messages", icon: "chatbubble-ellipses-outline", title: "Messages à jour", detail: "Aucun message en attente.", tone: "ok" },
    n("products_count") === 0
      ? { key: "catalog", icon: "cube-outline", title: "Aucun produit", detail: "Ajoutez votre premier produit pour être visible.", tone: "todo", section: "products", action: "Ajouter" }
      : { key: "catalog", icon: "cube-outline", title: `${n("products_count")} produit${n("products_count") > 1 ? "s" : ""} au catalogue`, detail: "Gardez des photos nettes et un stock à jour.", tone: "info", section: "products", action: "Voir" },
    n("shipping_zones") === 0
      ? { key: "delivery", icon: "car-outline", title: "Livraison à configurer", detail: "Sans zone de livraison, seuls les clients de votre ville peuvent commander.", tone: "todo", section: "delivery", action: "Configurer" }
      : { key: "delivery", icon: "car-outline", title: "Livraison configurée", detail: `${n("shipping_zones")} zone${n("shipping_zones") > 1 ? "s" : ""} desservie${n("shipping_zones") > 1 ? "s" : ""}.`, tone: "ok", section: "delivery", action: "Voir" },
  ] : [];
  const todo = checks.filter((c) => c.tone === "todo").length;

  const go = (section?: string) => { if (!section || !onNavigate) return; onClose(); setTimeout(() => onNavigate(section), 250); };

  return (
    <SafeAreaView edges={["top", "left", "right"]} style={s.safe}>
      <View style={s.header}>
        <Pressable accessibilityRole="button" accessibilityLabel="Retour" onPress={onClose} style={s.iconBtn}>
          <Ionicons name="chevron-back" size={18} color={s._text} />
        </Pressable>
        <View style={{ flex: 1 }}>
          <Text style={s.headerTitle}>Aide et support</Text>
          <Text style={s.headerSub}>{metrics ? (todo > 0 ? `${todo} point${todo > 1 ? "s" : ""} à traiter` : "Tout est en ordre") : "Votre boutique en un coup d'œil"}</Text>
        </View>
      </View>

      <ScrollView style={{ flex: 1 }} contentContainerStyle={{ padding: 12, gap: 10, paddingBottom: 40 }} showsVerticalScrollIndicator={false}
        refreshControl={<RefreshControl refreshing={loading && !!metrics} onRefresh={() => void load()} tintColor="#C8441A" />}>
        <Text style={s.section}>VOTRE BOUTIQUE AUJOURD'HUI</Text>
        <View style={s.card}>
          {loading && !metrics ? <ActivityIndicator color="#C8441A" style={{ paddingVertical: 14 }} /> : null}
          {!loading && !metrics ? <Text style={s.muted}>Impossible de charger l'état de la boutique. Tirez pour réessayer.</Text> : null}
          {checks.map((c, i) => (
            <Pressable key={c.key} accessibilityRole="button" disabled={!c.section || !onNavigate} onPress={() => go(c.section)} style={[s.check, i > 0 && s.divider]}>
              <View style={[s.checkIcon, c.tone === "todo" && s.checkIconTodo, c.tone === "ok" && s.checkIconOk]}>
                <Ionicons name={c.tone === "ok" ? "checkmark" : c.icon} size={15} color={c.tone === "info" ? s._text : "#FFFFFF"} />
              </View>
              <View style={{ flex: 1 }}>
                <Text style={s.checkTitle}>{c.title}</Text>
                <Text style={s.muted}>{c.detail}</Text>
              </View>
              {c.action && c.section && onNavigate ? <Text style={s.link}>{c.action}</Text> : null}
            </Pressable>
          ))}
        </View>

        <Text style={s.section}>GUIDES</Text>
        <View style={s.card}>
          {GUIDES.map((g, i) => {
            const open = openGuide === i;
            return (
              <View key={g.q} style={i > 0 ? s.divider : undefined}>
                <Pressable accessibilityRole="button" accessibilityState={{ expanded: open }} onPress={() => setOpenGuide(open ? null : i)} style={s.guideHead}>
                  <Text style={s.guideQ}>{g.q}</Text>
                  <Ionicons name={open ? "chevron-up" : "chevron-down"} size={15} color={s._muted} />
                </Pressable>
                {open ? (
                  <View style={{ gap: 8, paddingBottom: 10 }}>
                    <Text style={s.guideA}>{g.a}</Text>
                    {g.section && onNavigate ? (
                      <Pressable accessibilityRole="button" onPress={() => go(g.section)} style={s.guideBtn}>
                        <Text style={s.guideBtnText}>Y aller</Text>
                        <Ionicons name="arrow-forward" size={13} color="#FFFFFF" />
                      </Pressable>
                    ) : null}
                  </View>
                ) : null}
              </View>
            );
          })}
        </View>
      </ScrollView>
    </SafeAreaView>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0A0A0A" : "#FFFFFF";
  const card = isDark ? "#161616" : "#F6F6F4";
  const border = isDark ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.08)";
  const text = isDark ? "#FAFAFA" : "#141414";
  const muted = isDark ? "#A3A3A3" : "#6B6B6B";
  return StyleSheet.create({
    _text: text as any, _muted: muted as any,
    safe: { flex: 1, backgroundColor: bg },
    header: { flexDirection: "row", alignItems: "center", gap: 10, paddingHorizontal: 10, paddingVertical: 8, borderBottomWidth: StyleSheet.hairlineWidth, borderBottomColor: border },
    iconBtn: { width: 32, height: 32, borderRadius: 16, alignItems: "center", justifyContent: "center", backgroundColor: card },
    headerTitle: { color: text, fontSize: 15, fontWeight: "900" },
    headerSub: { color: muted, fontSize: 11.5 },
    section: { color: muted, fontSize: 10.5, fontWeight: "900", letterSpacing: 1, marginTop: 4 },
    card: { backgroundColor: card, borderRadius: 14, paddingHorizontal: 12, paddingVertical: 4, borderWidth: 1, borderColor: border },
    divider: { borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: border },
    check: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 10 },
    checkIcon: { width: 30, height: 30, borderRadius: 15, alignItems: "center", justifyContent: "center", backgroundColor: isDark ? "rgba(255,255,255,0.1)" : "#E7E5E0" },
    checkIconTodo: { backgroundColor: "#C8441A" },
    checkIconOk: { backgroundColor: "#15803D" },
    checkTitle: { color: text, fontSize: 13, fontWeight: "800" },
    muted: { color: muted, fontSize: 11.5, lineHeight: 16 },
    link: { color: "#C8441A", fontSize: 12.5, fontWeight: "900" },
    guideHead: { flexDirection: "row", alignItems: "center", gap: 8, paddingVertical: 11 },
    guideQ: { flex: 1, color: text, fontSize: 13, fontWeight: "800" },
    guideA: { color: text, fontSize: 12.5, lineHeight: 18 },
    guideBtn: { alignSelf: "flex-start", flexDirection: "row", alignItems: "center", gap: 5, height: 30, paddingHorizontal: 12, borderRadius: 15, backgroundColor: "#C8441A" },
    guideBtnText: { color: "#FFFFFF", fontSize: 12, fontWeight: "800" },
  });
}
