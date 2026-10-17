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
import { useSafeAreaInsets } from "react-native-safe-area-context";

import { apiPostJson } from "../../api/http";
import { endpoints } from "../../api/endpoints";
import { useAuth } from "../../auth/AuthContext";
import { useTheme } from "../../context/ThemeContext";

/**
 * Avis vérifiés : seuls les articles achetés ET dont la réception est confirmée peuvent être notés.
 * Utilisé depuis le suivi de commande (profil) et depuis la notification « Donnez votre avis ».
 */

type ReviewableItem = {
  product_id: number;
  name: string;
  boutique: string;
  photo?: string;
  reviewed: boolean;
  rating: number;
  comment: string;
};

const LABELS = ["", "Décevant", "Moyen", "Correct", "Très bien", "Excellent"];

export function OrderReviewSheet({ orderId, onClose, onDone }: { orderId: string | null; onClose: () => void; onDone?: () => void }) {
  const { sessionId } = useAuth();
  const { mode } = useTheme();
  const insets = useSafeAreaInsets();
  const styles = useMemo(() => makeStyles(mode === "dark"), [mode]);
  const [items, setItems] = useState<ReviewableItem[]>([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [drafts, setDrafts] = useState<Record<number, { rating: number; comment: string }>>({});
  const [busyId, setBusyId] = useState<number | null>(null);
  const [savedIds, setSavedIds] = useState<number[]>([]);

  useEffect(() => {
    if (!orderId) return;
    let active = true;
    setLoading(true);
    setError(null);
    setSavedIds([]);
    void apiPostJson<{ success?: boolean; error?: string; items?: ReviewableItem[] }>(
      endpoints.products.mobileOrders.path,
      { action: "reviewable", payment_id: orderId },
      { sessionId, timeoutMs: 10000 }
    ).then((res) => {
      if (!active) return;
      setLoading(false);
      if (res.ok && res.data?.success) {
        const list = res.data.items ?? [];
        setItems(list);
        setDrafts(Object.fromEntries(list.map((i) => [i.product_id, { rating: i.rating || 0, comment: i.comment || "" }])));
        if (!list.length) setError("Vous pourrez donner votre avis dès que la réception de la commande sera confirmée.");
      } else {
        setError((res.ok ? res.data?.error : res.error) || "Avis indisponibles pour le moment.");
      }
    });
    return () => { active = false; };
  }, [orderId, sessionId]);

  const submit = async (item: ReviewableItem) => {
    const draft = drafts[item.product_id];
    if (!draft || draft.rating < 1) {
      setError("Choisissez une note de 1 à 5 étoiles.");
      return;
    }
    setBusyId(item.product_id);
    setError(null);
    const res = await apiPostJson<{ success?: boolean; error?: string }>(
      endpoints.products.mobileOrders.path,
      { action: "submit_review", payment_id: orderId, product_id: item.product_id, rating: draft.rating, comment: draft.comment },
      { sessionId, timeoutMs: 10000 }
    );
    setBusyId(null);
    if (res.ok && res.data?.success) {
      setSavedIds((ids) => [...ids, item.product_id]);
      setItems((list) => list.map((i) => (i.product_id === item.product_id ? { ...i, reviewed: true, rating: draft.rating, comment: draft.comment } : i)));
      onDone?.();
    } else {
      setError((res.ok ? res.data?.error : res.error) || "Avis non enregistré.");
    }
  };

  return (
    <Modal visible={!!orderId} animationType="slide" transparent statusBarTranslucent navigationBarTranslucent onRequestClose={onClose}>
      <KeyboardAvoidingView behavior={Platform.OS === "ios" ? "padding" : undefined} style={styles.backdrop}>
        <View style={[styles.sheet, { paddingBottom: insets.bottom + 12 }]}>
          <View style={styles.handle} />
          <View style={styles.head}>
            <View style={{ flex: 1 }}>
              <Text style={styles.title}>Donner mon avis</Text>
              <Text style={styles.sub}>{`Commande #${orderId ?? ""} · Achat vérifié`}</Text>
            </View>
            <Pressable accessibilityRole="button" accessibilityLabel="Fermer" onPress={onClose} style={styles.close} hitSlop={8}>
              <Text style={styles.closeText}>×</Text>
            </Pressable>
          </View>

          {loading ? <ActivityIndicator color={styles._text} style={{ marginVertical: 30 }} /> : null}
          {error ? <Text style={styles.error}>{error}</Text> : null}

          <ScrollView contentContainerStyle={{ gap: 12, paddingBottom: 12 }} keyboardShouldPersistTaps="handled" showsVerticalScrollIndicator={false}>
            {items.map((item) => {
              const draft = drafts[item.product_id] ?? { rating: 0, comment: "" };
              const saved = savedIds.includes(item.product_id);
              return (
                <View key={item.product_id} style={styles.card}>
                  <View style={styles.itemRow}>
                    {item.photo ? <Image source={{ uri: item.photo }} style={styles.thumb} /> : <View style={styles.thumb} />}
                    <View style={{ flex: 1, gap: 2 }}>
                      <Text style={styles.itemName} numberOfLines={2}>{item.name}</Text>
                      <Text style={styles.sub}>{item.boutique}</Text>
                    </View>
                  </View>
                  <View style={styles.starsRow}>
                    {[1, 2, 3, 4, 5].map((n) => (
                      <Pressable
                        key={n}
                        accessibilityRole="button"
                        accessibilityLabel={`${n} étoile${n > 1 ? "s" : ""}`}
                        onPress={() => setDrafts((d) => ({ ...d, [item.product_id]: { ...draft, rating: n } }))}
                        hitSlop={4}
                      >
                        <Text style={[styles.star, n <= draft.rating && styles.starOn]}>★</Text>
                      </Pressable>
                    ))}
                    <Text style={styles.starLabel}>{LABELS[draft.rating] ?? ""}</Text>
                  </View>
                  <TextInput
                    value={draft.comment}
                    onChangeText={(v) => setDrafts((d) => ({ ...d, [item.product_id]: { ...draft, comment: v } }))}
                    placeholder="Qualité, taille, conformité, délai… (optionnel)"
                    placeholderTextColor={styles._muted}
                    style={styles.input}
                    multiline
                    maxLength={1000}
                  />
                  <Pressable accessibilityRole="button" disabled={busyId === item.product_id} onPress={() => void submit(item)} style={[styles.btn, saved && styles.btnDone]}>
                    {busyId === item.product_id
                      ? <ActivityIndicator color={styles._onInk} />
                      : <Text style={[styles.btnText, saved && styles.btnTextDone]}>{saved ? "Avis publié" : item.reviewed ? "Mettre à jour mon avis" : "Publier mon avis"}</Text>}
                  </Pressable>
                </View>
              );
            })}
          </ScrollView>
        </View>
      </KeyboardAvoidingView>
    </Modal>
  );
}

function makeStyles(isDark: boolean) {
  const card = isDark ? "#181818" : "#FFFFFF";
  const border = isDark ? "rgba(255,255,255,0.09)" : "#E5E3DE";
  const surface = isDark ? "rgba(255,255,255,0.05)" : "#F1F0ED";
  const text = isDark ? "#F5F5F4" : "#141414";
  const muted = isDark ? "rgba(255,255,255,0.58)" : "#6B6B6B";
  const onInk = isDark ? "#141414" : "#FFFFFF";
  return {
    _text: text,
    _muted: muted,
    _onInk: onInk,
    ...StyleSheet.create({
      backdrop: { flex: 1, backgroundColor: "rgba(0,0,0,0.45)", justifyContent: "flex-end" },
      sheet: { backgroundColor: card, borderTopLeftRadius: 22, borderTopRightRadius: 22, paddingHorizontal: 16, paddingTop: 10, maxHeight: "90%", gap: 12 },
      handle: { width: 40, height: 4, borderRadius: 2, backgroundColor: border, alignSelf: "center" },
      head: { flexDirection: "row", alignItems: "center" },
      title: { color: text, fontSize: 18, fontWeight: "900" },
      sub: { color: muted, fontSize: 12 },
      close: { width: 36, height: 36, alignItems: "center", justifyContent: "center" },
      closeText: { color: text, fontSize: 26, lineHeight: 28 },
      error: { color: muted, fontSize: 12.5, lineHeight: 18, backgroundColor: surface, padding: 12, borderRadius: 12 },
      card: { borderRadius: 16, borderWidth: 1, borderColor: border, padding: 14, gap: 12 },
      itemRow: { flexDirection: "row", alignItems: "center", gap: 12 },
      thumb: { width: 52, height: 52, borderRadius: 10, backgroundColor: surface },
      itemName: { color: text, fontSize: 13.5, fontWeight: "800" },
      starsRow: { flexDirection: "row", alignItems: "center", gap: 6 },
      star: { fontSize: 30, color: isDark ? "rgba(255,255,255,0.18)" : "#D6D3CC" },
      starOn: { color: "#C8441A" },
      starLabel: { color: muted, fontSize: 12.5, fontWeight: "700", marginLeft: 6 },
      input: { minHeight: 70, textAlignVertical: "top", borderRadius: 12, backgroundColor: surface, color: text, fontSize: 13, padding: 12 },
      btn: { height: 46, borderRadius: 13, backgroundColor: text, alignItems: "center", justifyContent: "center" },
      btnDone: { backgroundColor: surface },
      btnText: { color: onInk, fontSize: 14, fontWeight: "900" },
      btnTextDone: { color: "#15803D" },
    }),
  };
}
