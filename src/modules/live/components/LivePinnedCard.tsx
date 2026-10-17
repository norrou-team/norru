import React, { memo, useEffect, useRef } from "react";
import { Ionicons } from "@expo/vector-icons";
import { Animated, Easing, Image, Pressable, StyleSheet, Text, View, type StyleProp, type ViewStyle } from "react-native";

const ACCENT = "#C8441A";

type Props = {
  title: string;
  price: string;
  oldPrice?: string;
  /** Remise en % (affichée sur la photo). */
  discount?: number;
  image?: string;
  stock?: number;
  soldOut?: boolean;
  /** Nombre de variantes : au-delà d'une, les boutons ouvrent le choix (couleur, taille) au lieu d'ajouter directement. */
  variantsCount?: number;
  onView: () => void;
  onAdd: () => void;
  onBuy?: () => void;
  style?: StyleProp<ViewStyle>;
};

/**
 * Produit présenté par le vendeur : carte compacte (photo, remise, prix du live, état du stock en mots),
 * qui se remplace en douceur quand le vendeur présente un autre produit.
 */
function LivePinnedCardBase({ title, price, oldPrice, discount = 0, image, stock, soldOut, variantsCount = 0, onView, onAdd, onBuy, style }: Props) {
  const appear = useRef(new Animated.Value(0)).current;
  const dot = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    appear.setValue(0);
    Animated.timing(appear, { toValue: 1, duration: 280, easing: Easing.out(Easing.cubic), useNativeDriver: true }).start();
  }, [title, price, appear]);
  useEffect(() => {
    const loop = Animated.loop(Animated.sequence([
      Animated.timing(dot, { toValue: 1, duration: 650, useNativeDriver: true }),
      Animated.timing(dot, { toValue: 0, duration: 650, useNativeDriver: true }),
    ]));
    loop.start();
    return () => loop.stop();
  }, [dot]);

  const choose = variantsCount > 1;
  const stockText = soldOut ? "Épuisé" : typeof stock === "number" ? (stock <= 3 ? "Derniers articles" : stock <= 10 ? "Stock limité" : "") : "";

  return (
    <Animated.View
      style={[
        styles.card,
        style,
        { opacity: appear, transform: [{ translateY: appear.interpolate({ inputRange: [0, 1], outputRange: [12, 0] }) }] },
      ]}
    >
      <Pressable accessibilityRole="button" accessibilityLabel={`Voir ${title}`} onPress={onView} style={styles.main}>
        <View style={styles.thumb}>
          {image ? <Image source={{ uri: image }} style={StyleSheet.absoluteFillObject} resizeMode="cover" /> : <Ionicons name="image-outline" size={18} color="rgba(255,255,255,0.5)" />}
          {discount > 0 ? <View style={styles.badge}><Text style={styles.badgeText}>{`-${discount}%`}</Text></View> : null}
        </View>
        <View style={{ flex: 1, minWidth: 0 }}>
          <View style={styles.kickerRow}>
            <Animated.View style={[styles.dot, { opacity: dot.interpolate({ inputRange: [0, 1], outputRange: [1, 0.3] }) }]} />
            <Text style={styles.kicker}>PRÉSENTÉ MAINTENANT</Text>
          </View>
          <Text numberOfLines={1} style={styles.title}>{title}</Text>
          <View style={styles.priceRow}>
            <Text style={styles.price}>{price}</Text>
            {oldPrice ? <Text style={styles.old}>{oldPrice}</Text> : null}
            {stockText ? <Text style={[styles.stock, soldOut && { color: "#FCA5A5" }]}>{`· ${stockText}`}</Text> : null}
          </View>
        </View>
      </Pressable>
      <View style={styles.actions}>
        <Pressable accessibilityRole="button" accessibilityLabel={choose ? "Choisir la variante" : "Ajouter au panier"} disabled={soldOut} onPress={onAdd} style={[styles.add, soldOut && { opacity: 0.4 }]}>
          <Ionicons name={choose ? "options-outline" : "bag-add-outline"} size={17} color="#FFFFFF" />
        </Pressable>
        <Pressable accessibilityRole="button" accessibilityLabel={choose ? "Choisir puis acheter" : "Acheter"} disabled={soldOut} onPress={onBuy ?? onView} style={[styles.buy, soldOut && { opacity: 0.4 }]}>
          <Text style={styles.buyText}>{soldOut ? "Épuisé" : choose ? "Choisir" : "Acheter"}</Text>
        </Pressable>
      </View>
    </Animated.View>
  );
}

export const LivePinnedCard = memo(LivePinnedCardBase);

const styles = StyleSheet.create({
  card: { flexDirection: "row", alignItems: "center", gap: 8, padding: 6, paddingRight: 7, borderRadius: 16, backgroundColor: "rgba(16,16,18,0.78)", borderWidth: 1, borderColor: "rgba(255,255,255,0.12)" },
  main: { flex: 1, flexDirection: "row", alignItems: "center", gap: 9, minWidth: 0 },
  thumb: { width: 48, height: 48, borderRadius: 11, overflow: "hidden", alignItems: "center", justifyContent: "center", backgroundColor: "rgba(255,255,255,0.08)" },
  badge: { position: "absolute", left: 0, bottom: 0, paddingHorizontal: 4, paddingVertical: 1, borderTopRightRadius: 6, backgroundColor: "#E5322D" },
  badgeText: { color: "#FFFFFF", fontSize: 9.5, fontWeight: "900" },
  kickerRow: { flexDirection: "row", alignItems: "center", gap: 4 },
  dot: { width: 5, height: 5, borderRadius: 3, backgroundColor: "#E5322D" },
  kicker: { color: "#FDBA9B", fontSize: 9, fontWeight: "900", letterSpacing: 0.8 },
  title: { color: "#FFFFFF", fontSize: 12.5, fontWeight: "700", marginTop: 1 },
  priceRow: { flexDirection: "row", alignItems: "baseline", gap: 5, marginTop: 1 },
  price: { color: "#FFFFFF", fontSize: 13.5, fontWeight: "900" },
  old: { color: "rgba(255,255,255,0.5)", fontSize: 10.5, textDecorationLine: "line-through" },
  stock: { color: "#FDE68A", fontSize: 10.5, fontWeight: "800" },
  actions: { flexDirection: "row", alignItems: "center", gap: 6 },
  add: { width: 34, height: 34, borderRadius: 17, backgroundColor: "rgba(255,255,255,0.12)", borderWidth: 1, borderColor: "rgba(255,255,255,0.2)", alignItems: "center", justifyContent: "center" },
  buy: { height: 34, paddingHorizontal: 13, borderRadius: 17, backgroundColor: ACCENT, alignItems: "center", justifyContent: "center" },
  buyText: { color: "#FFFFFF", fontSize: 12.5, fontWeight: "900" },
});
