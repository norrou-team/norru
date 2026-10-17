import React, { useCallback, useEffect, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { ActivityIndicator, Image, Modal, Pressable, ScrollView, StyleSheet, Text, View } from "react-native";

import { getAnimatorBrief, pinLiveProduct, type AnimatorBrief } from "../../../api/liveCommerce";

/**
 * Studio de l'animateur : la personne nommée par le vendeur comprend à quoi sert son rôle, sait quoi faire,
 * et a sous la main ce qu'il faut pour animer — les produits à montrer, les questions du chat à traiter et
 * les chiffres du live. Rafraîchi toutes les 6 s tant qu'il est ouvert.
 */
const STEPS: Array<{ title: string; text: string }> = [
  { title: "Montrez un produit", text: "Touchez « Montrer » : le produit s'affiche aussitôt chez tous les spectateurs, avec son prix et le bouton d'achat." },
  { title: "Présentez-le à la caméra", text: "Tenez-le, montrez la matière, la taille, la couleur. Dites le prix, le stock restant et le coupon s'il y en a un." },
  { title: "Répondez aux questions", text: "L'onglet Questions regroupe ce que les clients demandent dans le chat. Répondez à voix haute, puis touchez « Répondre »." },
  { title: "Gardez le chat agréable", text: "Avec « Modération », vous pouvez supprimer un message déplacé ou exclure quelqu'un qui dérange." },
];

function money(value: number, currency?: string) {
  const cur = String(currency || "CDF").toUpperCase();
  return cur === "USD" ? `${value.toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} USD` : `${Math.round(value).toLocaleString("fr-FR")} FC`;
}

export default function AnimatorStudio({ visible, liveId, sessionId, firstTime, onClose, onReply, onOpenModeration, onToast }: {
  visible: boolean;
  liveId: number;
  sessionId?: string | null;
  /** Première ouverture après la nomination : l'explication du rôle est dépliée. */
  firstTime?: boolean;
  onClose: () => void;
  onReply: (prefill: string) => void;
  onOpenModeration: () => void;
  onToast?: (text: string) => void;
}) {
  const [brief, setBrief] = useState<AnimatorBrief | null>(null);
  const [tab, setTab] = useState<"products" | "questions">("products");
  const [showGuide, setShowGuide] = useState(!!firstTime);
  const [busy, setBusy] = useState<number | null>(null);
  const [answered, setAnswered] = useState<Record<string, true>>({});

  useEffect(() => { if (visible && firstTime) setShowGuide(true); }, [visible, firstTime]);

  const load = useCallback(async () => {
    const res = await getAnimatorBrief(liveId, { sessionId, timeoutMs: 8000 });
    if (res.ok && res.data.success) setBrief(res.data);
  }, [liveId, sessionId]);

  useEffect(() => {
    if (!visible) return;
    void load();
    const t = setInterval(() => void load(), 6000);
    return () => clearInterval(t);
  }, [visible, load]);

  const present = async (productId: number, title: string) => {
    setBusy(productId);
    const res = await pinLiveProduct(liveId, productId, { sessionId, timeoutMs: 8000 });
    setBusy(null);
    if (res.ok && res.data.success) { onToast?.(`« ${title} » est affiché chez tous les spectateurs`); void load(); }
    else onToast?.("Impossible d'afficher ce produit pour le moment");
  };

  const questions = (brief?.questions ?? []).filter((q) => !answered[q.id]);
  const stats = brief?.stats;

  return (
    <Modal hardwareAccelerated visible={visible} transparent animationType="slide" onRequestClose={onClose}>
      <View style={st.backdrop}>
        <Pressable style={{ flex: 1 }} onPress={onClose} />
        <View style={st.sheet}>
          <View style={st.handle} />
          <View style={st.head}>
            <View style={st.badge}><Ionicons name="mic" size={16} color="#FFFFFF" /></View>
            <View style={{ flex: 1 }}>
              <Text style={st.title}>Studio animateur</Text>
              <Text style={st.sub}>Vous présentez ce live avec le vendeur</Text>
            </View>
            <Pressable accessibilityRole="button" onPress={onClose} style={st.close}><Ionicons name="close" size={16} color="#FFFFFF" /></Pressable>
          </View>

          <ScrollView style={{ maxHeight: 520 }} contentContainerStyle={{ gap: 10, paddingBottom: 8 }} showsVerticalScrollIndicator={false}>
            {/* À quoi sert le rôle, et quoi faire */}
            <Pressable accessibilityRole="button" onPress={() => setShowGuide((v) => !v)} style={st.guide}>
              <View style={st.guideHead}>
                <Text style={st.guideTitle}>À quoi sert l'animateur ?</Text>
                <Ionicons name={showGuide ? "chevron-up" : "chevron-down"} size={16} color="#FFFFFF" />
              </View>
              {showGuide ? (
                <>
                  <Text style={st.guideText}>
                    Le vendeur vous a choisi pour l'aider à vendre en direct. Vous êtes à l'écran : votre caméra et votre micro
                    sont vus et entendus par tous. Votre mission : faire découvrir les produits, répondre aux clients et leur donner envie d'acheter.
                  </Text>
                  {STEPS.map((step, i) => (
                    <View key={step.title} style={st.step}>
                      <View style={st.stepNum}><Text style={st.stepNumText}>{i + 1}</Text></View>
                      <View style={{ flex: 1 }}>
                        <Text style={st.stepTitle}>{step.title}</Text>
                        <Text style={st.stepText}>{step.text}</Text>
                      </View>
                    </View>
                  ))}
                  <Text style={st.guideNote}>Seul le vendeur peut arrêter votre rôle. Pour couper votre caméra un instant, utilisez les boutons de votre vignette.</Text>
                </>
              ) : null}
            </Pressable>

            {/* Chiffres en direct */}
            <View style={st.stats}>
              <Stat value={stats?.viewers ?? 0} label="spectateurs" />
              <Stat value={stats?.cart_adds ?? 0} label="ajouts panier" />
              <Stat value={stats?.orders ?? 0} label="commandes" />
            </View>

            <View style={st.tabs}>
              {([["products", "Produits"], ["questions", `Questions${questions.length ? ` (${questions.length})` : ""}`]] as const).map(([k, label]) => (
                <Pressable key={k} accessibilityRole="button" onPress={() => setTab(k)} style={[st.tab, tab === k && st.tabOn]}>
                  <Text style={[st.tabText, tab === k && st.tabTextOn]}>{label}</Text>
                  {k === "questions" && questions.length > 0 && tab !== "questions" ? <View style={st.dot} /> : null}
                </Pressable>
              ))}
            </View>

            {!brief ? <ActivityIndicator color="#FFFFFF" style={{ marginVertical: 24 }} /> : null}

            {brief && tab === "products" ? (
              (brief.products ?? []).length === 0 ? <Text style={st.empty}>Le vendeur n'a pas encore ajouté de produit au live.</Text> : (brief.products ?? []).map((p) => {
                const onScreen = brief.pinned_product_id === p.id;
                const price = Number(p.promo_price ?? p.price_live ?? p.price) || 0;
                const stock = Number(p.stock_live ?? p.stock ?? 0);
                return (
                  <View key={p.id} style={[st.prod, onScreen && st.prodOn]}>
                    {p.image_url ? <Image source={{ uri: p.image_url }} style={st.prodImg} /> : <View style={st.prodImg} />}
                    <View style={{ flex: 1, gap: 2 }}>
                      <Text style={st.prodName} numberOfLines={2}>{p.title}</Text>
                      <Text style={st.prodMeta}>{`${money(price, p.currency)} · ${stock > 0 ? `${stock} en stock` : "épuisé"}`}</Text>
                      <Text style={st.prodMeta}>{`${p.live_stats?.carts ?? 0} au panier · ${p.live_stats?.orders ?? 0} commande(s)${p.coupon ? ` · coupon ${p.coupon.code} ${p.coupon.label}` : ""}`}</Text>
                    </View>
                    {onScreen ? (
                      <View style={st.live}><View style={st.liveDot} /><Text style={st.liveText}>À l'écran</Text></View>
                    ) : (
                      <Pressable accessibilityRole="button" disabled={busy === p.id} onPress={() => void present(p.id, p.title)} style={st.showBtn}>
                        {busy === p.id ? <ActivityIndicator size="small" color="#FFFFFF" /> : <Text style={st.showText}>Montrer</Text>}
                      </Pressable>
                    )}
                  </View>
                );
              })
            ) : null}

            {brief && tab === "questions" ? (
              questions.length === 0 ? (
                <Text style={st.empty}>Aucune question en attente. Invitez les spectateurs à demander le prix, les tailles ou la livraison.</Text>
              ) : questions.map((q) => (
                <View key={q.id} style={st.question}>
                  <Text style={st.qUser}>{q.user}</Text>
                  <Text style={st.qText}>{q.message}</Text>
                  <View style={{ flexDirection: "row", gap: 6, marginTop: 4 }}>
                    <Pressable accessibilityRole="button" onPress={() => { onReply(`@${q.user} `); setAnswered((a) => ({ ...a, [q.id]: true })); }} style={st.showBtn}><Text style={st.showText}>Répondre</Text></Pressable>
                    <Pressable accessibilityRole="button" onPress={() => setAnswered((a) => ({ ...a, [q.id]: true }))} style={[st.showBtn, st.ghost]}><Text style={st.showText}>Traitée</Text></Pressable>
                  </View>
                </View>
              ))
            ) : null}

            <Pressable accessibilityRole="button" onPress={onOpenModeration} style={st.modBtn}>
              <Ionicons name="shield-checkmark-outline" size={15} color="#FFFFFF" />
              <Text style={st.showText}>Modération du chat</Text>
            </Pressable>
          </ScrollView>
        </View>
      </View>
    </Modal>
  );
}

function Stat({ value, label }: { value: number; label: string }) {
  return (
    <View style={st.stat}>
      <Text style={st.statValue}>{value.toLocaleString("fr-FR")}</Text>
      <Text style={st.statLabel}>{label}</Text>
    </View>
  );
}

const st = StyleSheet.create({
  backdrop: { flex: 1, backgroundColor: "rgba(0,0,0,0.5)" },
  sheet: { backgroundColor: "#121212", borderTopLeftRadius: 20, borderTopRightRadius: 20, padding: 14, paddingBottom: 26, gap: 10 },
  handle: { alignSelf: "center", width: 38, height: 4, borderRadius: 2, backgroundColor: "rgba(255,255,255,0.2)" },
  head: { flexDirection: "row", alignItems: "center", gap: 10 },
  badge: { width: 34, height: 34, borderRadius: 17, backgroundColor: "#C8441A", alignItems: "center", justifyContent: "center" },
  title: { color: "#FFFFFF", fontSize: 15.5, fontWeight: "900" },
  sub: { color: "rgba(255,255,255,0.6)", fontSize: 11.5 },
  close: { width: 30, height: 30, borderRadius: 15, backgroundColor: "rgba(255,255,255,0.12)", alignItems: "center", justifyContent: "center" },
  guide: { backgroundColor: "rgba(200,68,26,0.16)", borderRadius: 14, padding: 12, gap: 8, borderWidth: 1, borderColor: "rgba(200,68,26,0.45)" },
  guideHead: { flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
  guideTitle: { color: "#FFFFFF", fontSize: 13.5, fontWeight: "900" },
  guideText: { color: "rgba(255,255,255,0.88)", fontSize: 12.5, lineHeight: 18 },
  guideNote: { color: "rgba(255,255,255,0.6)", fontSize: 11, lineHeight: 15 },
  step: { flexDirection: "row", gap: 10, alignItems: "flex-start" },
  stepNum: { width: 22, height: 22, borderRadius: 11, backgroundColor: "#C8441A", alignItems: "center", justifyContent: "center", marginTop: 1 },
  stepNumText: { color: "#FFFFFF", fontSize: 11.5, fontWeight: "900" },
  stepTitle: { color: "#FFFFFF", fontSize: 12.5, fontWeight: "800" },
  stepText: { color: "rgba(255,255,255,0.75)", fontSize: 11.5, lineHeight: 16 },
  stats: { flexDirection: "row", gap: 8 },
  stat: { flex: 1, backgroundColor: "rgba(255,255,255,0.06)", borderRadius: 12, padding: 10 },
  statValue: { color: "#FFFFFF", fontSize: 17, fontWeight: "900" },
  statLabel: { color: "rgba(255,255,255,0.6)", fontSize: 10.5, fontWeight: "700" },
  tabs: { flexDirection: "row", backgroundColor: "rgba(255,255,255,0.08)", borderRadius: 11, padding: 3 },
  tab: { flex: 1, height: 32, borderRadius: 8, alignItems: "center", justifyContent: "center", flexDirection: "row", gap: 5 },
  tabOn: { backgroundColor: "#FFFFFF" },
  tabText: { color: "#FFFFFF", fontSize: 12, fontWeight: "800" },
  tabTextOn: { color: "#141414" },
  dot: { width: 7, height: 7, borderRadius: 4, backgroundColor: "#C8441A" },
  empty: { color: "rgba(255,255,255,0.6)", fontSize: 12, textAlign: "center", paddingVertical: 18, lineHeight: 17 },
  prod: { flexDirection: "row", alignItems: "center", gap: 10, backgroundColor: "rgba(255,255,255,0.06)", borderRadius: 12, padding: 8, borderWidth: 1, borderColor: "transparent" },
  prodOn: { borderColor: "#C8441A" },
  prodImg: { width: 52, height: 52, borderRadius: 9, backgroundColor: "rgba(255,255,255,0.1)" },
  prodName: { color: "#FFFFFF", fontSize: 12.5, fontWeight: "800" },
  prodMeta: { color: "rgba(255,255,255,0.65)", fontSize: 11 },
  showBtn: { height: 30, paddingHorizontal: 12, borderRadius: 15, backgroundColor: "#C8441A", alignItems: "center", justifyContent: "center" },
  ghost: { backgroundColor: "rgba(255,255,255,0.14)" },
  showText: { color: "#FFFFFF", fontSize: 12, fontWeight: "800" },
  live: { flexDirection: "row", alignItems: "center", gap: 5, paddingHorizontal: 9, height: 26, borderRadius: 13, backgroundColor: "rgba(200,68,26,0.25)" },
  liveDot: { width: 7, height: 7, borderRadius: 4, backgroundColor: "#C8441A" },
  liveText: { color: "#FDBA9B", fontSize: 11, fontWeight: "900" },
  question: { backgroundColor: "rgba(255,255,255,0.06)", borderRadius: 12, padding: 10, gap: 3 },
  qUser: { color: "#FDBA9B", fontSize: 11.5, fontWeight: "900" },
  qText: { color: "#FFFFFF", fontSize: 13.5, lineHeight: 19 },
  modBtn: { flexDirection: "row", gap: 6, height: 40, borderRadius: 20, backgroundColor: "rgba(255,255,255,0.12)", alignItems: "center", justifyContent: "center", marginTop: 4 },
});
