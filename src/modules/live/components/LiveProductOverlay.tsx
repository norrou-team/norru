import React from "react";
import { Ionicons } from "@expo/vector-icons";
import { Image, Pressable, ScrollView, StyleSheet, Text, View } from "react-native";
import type { LiveCommerceProduct } from "../../../api/liveCommerce";

type Props = {
  products: LiveCommerceProduct[];
  onAddToCart: (product: LiveCommerceProduct) => void;
  onProductPress?: (product: LiveCommerceProduct) => void;
};

export default function LiveProductOverlay({ products, onAddToCart, onProductPress }: Props) {
  if (!products.length) return null;

  return (
    <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.row}>
      {products.map((product, index) => (
        <Pressable
          key={`${product.live_product_id ?? product.id}-${index}`}
          onPress={() => onProductPress?.(product)}
          style={styles.card}
        >
          {product.image_url ? <Image source={{ uri: product.image_url }} style={styles.image} /> : <View style={styles.imageFallback} />}
          <View style={styles.info}>
            <Text numberOfLines={1} style={styles.title}>{product.title}</Text>
            <Text style={styles.price}>{Number(product.promo_price ?? product.price ?? 0).toLocaleString("fr-FR")} FC</Text>
          </View>
          <Pressable onPress={() => onAddToCart(product)} style={styles.cartButton}>
            <Ionicons name="bag-add" size={15} color="#FFFFFF" />
          </Pressable>
        </Pressable>
      ))}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  row: { gap: 10, paddingHorizontal: 12 },
  card: {
    alignItems: "center",
    backgroundColor: "rgba(255,255,255,0.14)",
    borderColor: "rgba(255,255,255,0.18)",
    borderRadius: 18,
    borderWidth: 1,
    flexDirection: "row",
    gap: 8,
    minWidth: 210,
    padding: 8,
  },
  cartButton: {
    alignItems: "center",
    backgroundColor: "#C8441A",
    borderRadius: 16,
    height: 32,
    justifyContent: "center",
    width: 32,
  },
  image: { backgroundColor: "rgba(255,255,255,0.12)", borderRadius: 12, height: 44, width: 44 },
  imageFallback: { backgroundColor: "rgba(255,255,255,0.12)", borderRadius: 12, height: 44, width: 44 },
  info: { flex: 1, minWidth: 0 },
  price: { color: "#FDE68A", fontSize: 12, fontWeight: "900" },
  title: { color: "#FFFFFF", fontSize: 12, fontWeight: "900" },
});
