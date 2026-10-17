import React, { useMemo, useState } from "react";
import {
  Dimensions,
  Image,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from "react-native";
import { Ionicons } from "@expo/vector-icons";
import { useSafeAreaInsets } from "react-native-safe-area-context";
import type { Product } from "../types/Product";
import type { BoutiqueRef } from "./BoutiqueScreen";

type Props = {
  product?: Product | null;
  cartCount?: number;
  onBack?: () => void;
  onNavigateTab?: (tab: string) => void;
  onAddToCart?: () => void;
  onOpenCart?: () => void;
  onOpenProduct?: (p: Product) => void;
  onOpenBoutique?: (b: BoutiqueRef) => void;
  onContactSeller?: (b: { id: number; name: string }) => void;
  onLogin?: () => void;
  onOpenNotifications?: () => void;
};

const SIZES = ["XS", "S", "M", "L", "XL", "XXL"];

const PAL = {
  page: "#0B0B0F",
  surface: "#101018",
  surface2: "#181822",
  border: "#22222C",
  text: "#FFFFFF",
  textMid: "#C8C8D2",
  textMuted: "#8A8A96",
};

const { width: SW } = Dimensions.get("window");
const GALLERY_H = Math.round(SW * 1.05);

export default function NouruProductScreen({
  product,
  cartCount,
  onBack,
  onAddToCart,
  onOpenCart,
  onOpenBoutique,
  onContactSeller,
}: Props) {
  const insets = useSafeAreaInsets();
  const [selectedSize, setSelectedSize] = useState<string | null>(null);
  const [activeImage, setActiveImage] = useState(0);

  const images = useMemo<string[]>(() => {
    if (product?.images?.length) return product.images;
    if (product?.image) return [product.image];
    return ["https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=800&q=80"];
  }, [product]);

  const title = product?.title ?? product?.name ?? "Produit";
  const boutiqueName = product?.boutiqueName ?? "Boutique";
  const priceNum =
    product?.priceValue ??
    parseFloat((product?.price ?? "0").replace(/[^\d.]/g, "")) ??
    0;
  const oldPriceNum =
    product?.oldPriceValue ??
    (product?.oldPrice ? parseFloat(product.oldPrice.replace(/[^\d.]/g, "")) : 0);
  const discount =
    product?.discountPercent ??
    (oldPriceNum > 0 ? Math.round((1 - priceNum / oldPriceNum) * 100) : 0);
  const currency = product?.currency ?? "FC";

  const styles = useMemo(() => makeStyles(insets.top, insets.bottom), [insets.top, insets.bottom]);

  return (
    <View style={styles.root}>
      <ScrollView
        showsVerticalScrollIndicator={false}
        contentContainerStyle={{ paddingBottom: insets.bottom + 92 }}
      >
        {/* Gallery */}
        <View style={[styles.gallery, { height: GALLERY_H }]}>
          <Image
            source={{ uri: images[activeImage] }}
            style={{ width: SW, height: GALLERY_H }}
            resizeMode="cover"
          />

          {/* Back */}
          <Pressable
            onPress={onBack}
            style={styles.galleryBtn}
            accessibilityRole="button"
            accessibilityLabel="Retour"
          >
            <Ionicons name="arrow-back" size={20} color="#FFFFFF" />
          </Pressable>

          {/* Cart */}
          <Pressable
            onPress={onOpenCart}
            style={[styles.galleryBtn, styles.galleryBtnRight]}
            accessibilityRole="button"
            accessibilityLabel="Panier"
          >
            <Ionicons name="bag-handle-outline" size={20} color="#FFFFFF" />
            {(cartCount ?? 0) > 0 ? (
              <View style={styles.galleryBadge}>
                <Text style={styles.galleryBadgeTxt}>{String(cartCount)}</Text>
              </View>
            ) : null}
          </Pressable>

          {/* Dot indicators */}
          {images.length > 1 ? (
            <View style={styles.dots}>
              {images.map((_, i) => (
                <Pressable
                  key={i}
                  onPress={() => setActiveImage(i)}
                  style={[styles.dot, i === activeImage && styles.dotActive]}
                />
              ))}
            </View>
          ) : null}
        </View>

        {/* Info block */}
        <View style={styles.info}>
          {/* Title */}
          <Text style={styles.title}>{title}</Text>

          {/* Seller */}
          <Pressable
            onPress={() =>
              product?.boutiqueId
                ? onOpenBoutique?.({
                    id: String(product.boutiqueId),
                    name: boutiqueName,
                    rating: product.rating ?? 0,
                    category: product.category ?? "Boutique",
                    city: product.shopCity ?? "",
                    products: 0,
                  })
                : undefined
            }
            style={styles.sellerRow}
            accessibilityRole="button"
            accessibilityLabel={`Voir la boutique ${boutiqueName}`}
          >
            <Ionicons name="storefront-outline" size={14} color={PAL.textMuted} />
            <Text style={styles.sellerName}>{boutiqueName}</Text>
          </Pressable>

          {/* Price row */}
          <View style={styles.priceRow}>
            <Text style={styles.price}>
              {priceNum.toLocaleString("fr-CD")} {currency}
            </Text>
            {oldPriceNum > 0 ? (
              <Text style={styles.oldPrice}>
                {oldPriceNum.toLocaleString("fr-CD")} {currency}
              </Text>
            ) : null}
            {discount > 0 ? (
              <View style={styles.discountBadge}>
                <Text style={styles.discountBadgeTxt}>-{discount}%</Text>
              </View>
            ) : null}
          </View>

          {/* Size selector */}
          <View style={styles.sizeBlock}>
            <Text style={styles.sizeLabel}>
              Taille{selectedSize ? ` : ${selectedSize}` : ""}
            </Text>
            <ScrollView
              horizontal
              showsHorizontalScrollIndicator={false}
              contentContainerStyle={{ gap: 8 }}
            >
              {SIZES.map((sz) => {
                const isActive = sz === selectedSize;
                return (
                  <Pressable
                    key={sz}
                    onPress={() => setSelectedSize(isActive ? null : sz)}
                    style={[styles.sizeChip, isActive && styles.sizeChipActive]}
                    accessibilityRole="button"
                    accessibilityLabel={`Taille ${sz}`}
                    accessibilityState={{ selected: isActive }}
                  >
                    <Text style={[styles.sizeChipTxt, isActive && styles.sizeChipTxtActive]}>
                      {sz}
                    </Text>
                  </Pressable>
                );
              })}
            </ScrollView>
          </View>

          {/* Delivery block */}
          <View style={styles.deliveryBlock}>
            <View style={styles.deliveryRow}>
              <Ionicons name="bicycle-outline" size={20} color={PAL.textMid} />
              <View style={{ flex: 1 }}>
                <Text style={styles.deliveryTitle}>Livraison disponible</Text>
                <Text style={styles.deliverySub}>Livré en 2-5 jours ouvrables</Text>
              </View>
            </View>
            <View style={styles.divider} />
            <View style={styles.deliveryRow}>
              <Ionicons name="shield-checkmark-outline" size={20} color={PAL.textMid} />
              <View style={{ flex: 1 }}>
                <Text style={styles.deliveryTitle}>Retour sous 7 jours</Text>
                <Text style={styles.deliverySub}>Retour gratuit si défaut du produit</Text>
              </View>
            </View>
          </View>

          {/* Description */}
          {product?.description ? (
            <View style={{ marginTop: 4 }}>
              <Text style={styles.descLabel}>Description</Text>
              <Text style={styles.descText}>{product.description}</Text>
            </View>
          ) : null}
        </View>
      </ScrollView>

      {/* Fixed action bar */}
      <View style={[styles.actionBar, { paddingBottom: insets.bottom + 8 }]}>
        <Pressable
          style={styles.actionBtnSecondary}
          onPress={() =>
            product?.boutiqueId
              ? onContactSeller?.({ id: product.boutiqueId, name: boutiqueName })
              : undefined
          }
          accessibilityRole="button"
          accessibilityLabel="Contacter le vendeur"
        >
          <Ionicons name="chatbubble-outline" size={20} color={PAL.textMid} />
        </Pressable>
        <Pressable
          style={styles.actionBtnOutline}
          onPress={onAddToCart}
          accessibilityRole="button"
          accessibilityLabel="Ajouter au panier"
        >
          <Text style={styles.actionBtnOutlineTxt}>Ajouter au panier</Text>
        </Pressable>
        <Pressable
          style={styles.actionBtnPrimary}
          onPress={onAddToCart}
          accessibilityRole="button"
          accessibilityLabel="Acheter maintenant"
        >
          <Text style={styles.actionBtnPrimaryTxt}>Acheter</Text>
        </Pressable>
      </View>
    </View>
  );
}

function makeStyles(topInset: number, _bottomInset: number) {
  return StyleSheet.create({
    root: { flex: 1, backgroundColor: PAL.page },

    // Gallery
    gallery: { width: SW, backgroundColor: PAL.surface2 },
    galleryBtn: {
      position: "absolute",
      top: topInset + 12,
      left: 16,
      width: 38,
      height: 38,
      borderRadius: 10,
      backgroundColor: "rgba(0,0,0,0.56)",
      borderWidth: 1,
      borderColor: "rgba(255,255,255,0.12)",
      alignItems: "center",
      justifyContent: "center",
    },
    galleryBtnRight: { left: undefined, right: 16 },
    galleryBadge: {
      position: "absolute",
      top: -4,
      right: -4,
      width: 16,
      height: 16,
      borderRadius: 8,
      backgroundColor: "#E4572E",
      alignItems: "center",
      justifyContent: "center",
    },
    galleryBadgeTxt: { color: "#FFFFFF", fontSize: 9, fontWeight: "500" },
    dots: {
      position: "absolute",
      bottom: 14,
      left: 0,
      right: 0,
      flexDirection: "row",
      justifyContent: "center",
      gap: 6,
    },
    dot: { width: 6, height: 6, borderRadius: 3, backgroundColor: "rgba(255,255,255,0.4)" },
    dotActive: { width: 16, backgroundColor: "#E4572E" },

    // Info block
    info: { padding: 16 },
    title: {
      color: PAL.text,
      fontSize: 20,
      fontWeight: "500",
      lineHeight: 26,
      marginBottom: 8,
    },
    sellerRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 6,
      marginBottom: 16,
    },
    sellerName: { color: "#E4572E", fontSize: 13, fontWeight: "400" },

    priceRow: {
      flexDirection: "row",
      alignItems: "center",
      gap: 10,
      marginBottom: 20,
    },
    price: { color: PAL.text, fontSize: 22, fontWeight: "500" },
    oldPrice: {
      color: PAL.textMuted,
      fontSize: 15,
      fontWeight: "400",
      textDecorationLine: "line-through",
    },
    discountBadge: {
      backgroundColor: "#E4572E",
      borderRadius: 6,
      paddingHorizontal: 7,
      paddingVertical: 3,
    },
    discountBadgeTxt: { color: "#FFFFFF", fontSize: 12, fontWeight: "500" },

    // Size
    sizeBlock: { marginBottom: 20 },
    sizeLabel: {
      color: PAL.textMid,
      fontSize: 13,
      fontWeight: "500",
      marginBottom: 10,
    },
    sizeChip: {
      minWidth: 44,
      height: 44,
      borderRadius: 10,
      borderWidth: 1,
      borderColor: PAL.border,
      backgroundColor: PAL.surface,
      alignItems: "center",
      justifyContent: "center",
      paddingHorizontal: 12,
    },
    sizeChipActive: {
      borderColor: "#E4572E",
      backgroundColor: "rgba(228,87,46,0.10)",
    },
    sizeChipTxt: { color: PAL.textMid, fontSize: 14, fontWeight: "400" },
    sizeChipTxtActive: { color: "#E4572E" },

    // Delivery
    deliveryBlock: {
      backgroundColor: PAL.surface,
      borderRadius: 12,
      borderWidth: 1,
      borderColor: PAL.border,
      padding: 14,
      gap: 10,
      marginBottom: 20,
    },
    deliveryRow: { flexDirection: "row", alignItems: "center", gap: 10 },
    deliveryTitle: { color: PAL.text, fontSize: 13, fontWeight: "500" },
    deliverySub: { color: PAL.textMuted, fontSize: 12, fontWeight: "400", marginTop: 1 },
    divider: { height: 1, backgroundColor: PAL.border },

    // Description
    descLabel: {
      color: PAL.textMid,
      fontSize: 13,
      fontWeight: "500",
      marginBottom: 8,
    },
    descText: {
      color: PAL.textMuted,
      fontSize: 13,
      fontWeight: "400",
      lineHeight: 20,
    },

    // Action bar
    actionBar: {
      position: "absolute",
      bottom: 0,
      left: 0,
      right: 0,
      paddingTop: 12,
      paddingHorizontal: 16,
      backgroundColor: PAL.surface,
      borderTopWidth: 1,
      borderTopColor: PAL.border,
      flexDirection: "row",
      gap: 10,
    },
    actionBtnSecondary: {
      width: 44,
      height: 44,
      borderRadius: 10,
      borderWidth: 1,
      borderColor: PAL.border,
      backgroundColor: PAL.surface2,
      alignItems: "center",
      justifyContent: "center",
    },
    actionBtnOutline: {
      flex: 1,
      height: 44,
      borderRadius: 10,
      borderWidth: 1,
      borderColor: PAL.border,
      backgroundColor: PAL.surface2,
      alignItems: "center",
      justifyContent: "center",
    },
    actionBtnOutlineTxt: { color: PAL.text, fontSize: 14, fontWeight: "500" },
    actionBtnPrimary: {
      flex: 1,
      height: 44,
      borderRadius: 10,
      backgroundColor: "#E4572E",
      alignItems: "center",
      justifyContent: "center",
    },
    actionBtnPrimaryTxt: { color: "#FFFFFF", fontSize: 14, fontWeight: "500" },
  });
}
