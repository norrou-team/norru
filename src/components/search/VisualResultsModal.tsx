import { Ionicons } from "@expo/vector-icons";
import React, { useEffect, useMemo, useRef } from "react";
import { ActivityIndicator, Animated, Easing, Image, Modal, Pressable, ScrollView, StyleSheet, Text, View, useWindowDimensions } from "react-native";
import { useSafeAreaInsets } from "react-native-safe-area-context";

import { resolvePublicMediaUrl } from "../../config/api";
import { useCurrency, type DisplayCurrency } from "../../context/CurrencyContext";
import { nouruUi, tileColor, type NouruUi } from "../../theme/nouruUi";
import type { Product } from "../../types/Product";

type Props = {
  visible: boolean;
  isDark: boolean;
  /** Photo choisie par le client (affichée tout de suite). */
  imageUri: string | null;
  /** « loading » : analyse en cours ; « starting » : moteur photo en démarrage ; « done » ; « error ». */
  status: "loading" | "starting" | "done" | "error";
  products: Product[];
  onClose: () => void;
  onOpenProduct: (p: Product) => void;
  onRetake: () => void;
  onAskAi: () => void;
};

/** Page de résultats de la recherche par photo (séparée de l'accueil). */
export default function VisualResultsModal({ visible, isDark, imageUri, status, products, onClose, onOpenProduct, onRetake, onAskAi }: Props) {
  const ui = useMemo(() => nouruUi(isDark), [isDark]);
  const styles = useMemo(() => makeStyles(ui), [ui]);
  const insets = useSafeAreaInsets();
  const { width } = useWindowDimensions();
  const { formatPriceFromRaw } = useCurrency();
  const cardW = Math.floor((Math.min(width, 640) - 16 * 2 - 10) / 2);

  // Ligne de balayage sur la photo pendant l'analyse : on voit que « ça travaille ».
  const scan = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    if (status !== "loading" && status !== "starting") return;
    const loop = Animated.loop(Animated.timing(scan, { toValue: 1, duration: 1200, easing: Easing.inOut(Easing.quad), useNativeDriver: true }));
    loop.start();
    return () => loop.stop();
  }, [scan, status]);

  const busy = status === "loading" || status === "starting";
  const title = busy
    ? status === "starting" ? "Préparation du moteur photo…" : "Analyse de votre photo…"
    : status === "error"
      ? "La recherche n'a pas abouti"
      : products.length > 0
        ? `${products.length} produit${products.length > 1 ? "s" : ""} similaire${products.length > 1 ? "s" : ""}`
        : "Aucun produit similaire";
  const sub = busy
    ? "Je compare votre photo aux produits des boutiques."
    : status === "error"
      ? "Réessayez dans un instant ou décrivez le produit avec des mots."
      : products.length > 0
        ? "Du plus ressemblant au moins ressemblant."
        : "Essayez une photo plus nette, sur fond clair, ou décrivez-le à Nourú IA.";

  return (
    <Modal visible={visible} animationType="slide" presentationStyle="fullScreen" onRequestClose={onClose} statusBarTranslucent>
      <View style={[styles.root, { paddingTop: insets.top + 6 }]}>
        <View style={styles.header}>
          <Pressable accessibilityRole="button" accessibilityLabel="Retour" onPress={onClose} hitSlop={8} style={styles.back}>
            <Ionicons name="chevron-back" size={20} color={ui.ink} />
          </Pressable>
          <Text style={styles.headerTitle}>Recherche par photo</Text>
        </View>

        <ScrollView contentContainerStyle={{ paddingBottom: insets.bottom + 24 }} showsVerticalScrollIndicator={false}>
          <View style={styles.summary}>
            <View style={styles.thumb}>
              {imageUri ? <Image source={{ uri: imageUri }} style={StyleSheet.absoluteFill} resizeMode="cover" /> : null}
              {busy ? (
                <Animated.View style={[styles.scanLine, { transform: [{ translateY: scan.interpolate({ inputRange: [0, 1], outputRange: [0, 70] }) }] }]} />
              ) : null}
            </View>
            <View style={{ flex: 1, minWidth: 0 }}>
              <View style={{ flexDirection: "row", alignItems: "center", gap: 6 }}>
                {busy ? <ActivityIndicator size="small" color={ui.accent} /> : null}
                <Text style={styles.title} numberOfLines={1}>{title}</Text>
              </View>
              <Text style={styles.sub} numberOfLines={2}>{sub}</Text>
            </View>
          </View>

          <View style={styles.actions}>
            <Pressable accessibilityRole="button" onPress={onRetake} style={styles.action}>
              <Ionicons name="camera-outline" size={15} color={ui.ink} />
              <Text style={styles.actionText}>Autre photo</Text>
            </Pressable>
            <Pressable accessibilityRole="button" onPress={onAskAi} style={[styles.action, styles.actionInk]}>
              <Ionicons name="sparkles-outline" size={14} color={ui.onInk} />
              <Text style={[styles.actionText, { color: ui.onInk }]}>Décrire à Nourú IA</Text>
            </Pressable>
          </View>

          <View style={styles.grid}>
            {busy
              ? [0, 1, 2, 3].map((i) => <View key={i} style={[styles.skeleton, { width: cardW, height: cardW + 52 }]} />)
              : products.map((p, __k) => {
                  const img = resolvePublicMediaUrl(p.images?.[0] || p.image || "");
                  return (
                    <Pressable key={`${p.id}-${__k}`} accessibilityRole="button" accessibilityLabel={p.title} onPress={() => onOpenProduct(p)} style={{ width: cardW }}>
                      <View style={[styles.cardImage, { width: cardW, height: cardW, backgroundColor: tileColor(ui, p.id) }]}>
                        {img ? <Image source={{ uri: img }} style={StyleSheet.absoluteFill} resizeMode="cover" /> : null}
                      </View>
                      <Text style={styles.cardTitle} numberOfLines={2}>{p.title}</Text>
                      <Text style={styles.cardPrice} numberOfLines={1}>
                        {p.priceValue != null ? formatPriceFromRaw(p.priceValue, (p.currency as DisplayCurrency) || "CDF") : formatPriceFromRaw(p.price)}
                      </Text>
                      {p.boutiqueName ? <Text style={styles.cardShop} numberOfLines={1}>{p.boutiqueName}</Text> : null}
                    </Pressable>
                  );
                })}
          </View>
        </ScrollView>
      </View>
    </Modal>
  );
}

function makeStyles(ui: NouruUi) {
  return StyleSheet.create({
    root: { flex: 1, backgroundColor: ui.bg },
    header: { flexDirection: "row", alignItems: "center", gap: 10, paddingHorizontal: 14, paddingBottom: 10, borderBottomWidth: 1, borderBottomColor: ui.border },
    back: { width: 36, height: 36, borderRadius: 12, borderWidth: 1, borderColor: ui.border, alignItems: "center", justifyContent: "center" },
    headerTitle: { fontSize: 16, fontWeight: "800", color: ui.ink },
    summary: { flexDirection: "row", alignItems: "center", gap: 12, paddingHorizontal: 16, paddingTop: 14 },
    thumb: { width: 72, height: 72, borderRadius: 12, overflow: "hidden", backgroundColor: ui.soft },
    scanLine: { position: "absolute", left: 0, right: 0, height: 2, backgroundColor: ui.accent, opacity: 0.85 },
    title: { fontSize: 15.5, fontWeight: "800", color: ui.ink, flexShrink: 1 },
    sub: { fontSize: 12.5, color: ui.muted, marginTop: 2 },
    actions: { flexDirection: "row", gap: 8, paddingHorizontal: 16, paddingTop: 12 },
    action: { flexDirection: "row", alignItems: "center", gap: 6, height: 34, paddingHorizontal: 12, borderRadius: 17, borderWidth: 1, borderColor: ui.border, backgroundColor: ui.card },
    actionInk: { backgroundColor: ui.ink, borderColor: ui.ink },
    actionText: { fontSize: 13, fontWeight: "700", color: ui.ink },
    grid: { flexDirection: "row", flexWrap: "wrap", gap: 10, paddingHorizontal: 16, paddingTop: 16 },
    skeleton: { borderRadius: 12, backgroundColor: ui.soft },
    cardImage: { borderRadius: 12, overflow: "hidden" },
    cardTitle: { fontSize: 13, color: ui.ink, marginTop: 6, lineHeight: 17 },
    cardPrice: { fontSize: 14, fontWeight: "800", color: ui.ink, marginTop: 2 },
    cardShop: { fontSize: 11.5, color: ui.muted, marginTop: 1 },
  });
}
