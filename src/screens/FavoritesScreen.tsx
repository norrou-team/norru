import React, { useCallback, useEffect, useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
  ActivityIndicator,
  Alert,
  Image,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from "react-native";

import { useTheme } from "../context/ThemeContext";
import { useAuth } from "../auth/AuthContext";
import { useCart } from "../context/CartContext";
import { apiGetJson, apiPostForm } from "../api/http";
import { dropHidden, useCatalogSync } from "../context/CatalogSyncContext";
import { endpoints } from "../api/endpoints";
import type { Product } from "../types/Product";
import { useFavorites } from "../context/FavoritesContext";

type Props = {
  onBack?: () => void;
  onLogin?: () => void;
  onOpenProduct?: (p: Product) => void;
  onAddToCart?: () => void;
};

type WishlistItem = {
  product_id: number;
  name: string;
  price: number;
  old_price: number;
  currency?: string;
  qty: number;
  boutique_name: string;
  image_url: string;
};

type WishlistPayload = {
  success: boolean;
  items?: WishlistItem[];
  count?: number;
  error?: string;
};

export default function FavoritesScreen({ onBack, onLogin, onOpenProduct, onAddToCart }: Props) {
  const { mode } = useTheme();
  const isDark = mode === "dark";
  const styles = useMemo(() => makeStyles(isDark), [isDark]);
  const { user, sessionId } = useAuth();
  const { refresh: refreshCart } = useCart();
  const favorites = useFavorites();

  const { hidden: hiddenProducts } = useCatalogSync();
  const [rawItems, setItems] = useState<WishlistItem[]>([]);
  const items = useMemo(() => rawItems.filter((it) => !hiddenProducts.has(Number(it.product_id))), [rawItems, hiddenProducts]);
  const [loading, setLoading] = useState(false);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const load = useCallback(async () => {
    if (!user) {
      setItems([]);
      setError("not_logged_in");
      return;
    }
    setLoading(true);
    setError(null);
    const res = await apiGetJson<WishlistPayload>(endpoints.products.wishlistList.path, { sessionId, timeoutMs: 8000 });
    setLoading(false);
    if (res.ok && res.data?.success) {
      setItems(res.data.items ?? []);
    } else {
      setError(res.ok ? (res.data?.error || "error") : res.error);
    }
  }, [user, sessionId]);

  useEffect(() => { load(); }, [load]);

  const onRefresh = useCallback(async () => {
    setRefreshing(true);
    await load();
    setRefreshing(false);
  }, [load]);

  const removeFavorite = async (pid: number) => {
    const removed = items.find((it) => it.product_id === pid);
    setItems((prev) => prev.filter((it) => it.product_id !== pid));
    const result = await favorites.remove(pid);
    if (!result.ok) {
      // Le serveur a refusé : on remet le produit dans la liste et on explique pourquoi
      if (removed) setItems((prev) => (prev.some((it) => it.product_id === pid) ? prev : [removed, ...prev]));
      Alert.alert("Favoris", result.message || "Impossible de retirer ce produit pour le moment.");
    }
  };

  const addToCart = async (it: WishlistItem) => {
    if (!user) {
      onLogin?.();
      return;
    }
    if (user.type_user === "fournisseur" && user.buyer_mode !== true) {
      Alert.alert("Mode d'achat requis", "Activez le mode achat dans votre profil fournisseur pour commander ce produit.");
      return;
    }
    const res = await apiPostForm<{ status?: string; message?: string }>(
      endpoints.products.addToCart.path,
      { form_add_to_cart: 1, id: it.product_id, boutique: it.boutique_name, p_qty: 1 },
      { sessionId, timeoutMs: 8000 }
    );
    if (!res.ok || res.data?.status !== "success") {
      Alert.alert("Panier", (res.ok ? res.data?.message : res.error) || "Le produit n'a pas pu etre ajoute.");
      return;
    }
    refreshCart();
    onAddToCart?.();
  };

  const openProduct = (it: WishlistItem) => {
    if (!onOpenProduct) return;
    const pid = Number(it.product_id) || 0;
    if (pid <= 0) {
      Alert.alert("Favoris", "Ce produit n'est plus disponible.");
      return;
    }
    const priceValue = Number(it.price) || 0;
    const oldPriceValue = Number(it.old_price) || 0;
    const currency = it.currency || "CDF";
    const fmt = (n: number) => `${n.toFixed(2).replace(".00", "").replace(".", ",")} ${currency}`;
    // Objet complet : la fiche produit recharge ensuite les données réelles via product_id.
    onOpenProduct({
      id: String(pid),
      product_id: pid,
      name: it.name || "Produit",
      title: it.name || "Produit",
      price: fmt(priceValue),
      oldPrice: oldPriceValue > priceValue ? fmt(oldPriceValue) : undefined,
      priceValue,
      oldPriceValue: oldPriceValue > priceValue ? oldPriceValue : undefined,
      currency,
      image: it.image_url || undefined,
      images: it.image_url ? [it.image_url] : [],
      boutiqueName: it.boutique_name || undefined,
      rating: 0,
      ratingCount: 0,
    } as Product);
  };

  return (
    <View style={styles.root}>
      <View style={styles.topBar}>
        <Pressable accessibilityRole="button" onPress={onBack} style={styles.iconBtn}>
          <Ionicons name="chevron-back" size={18} color={styles._text} />
        </Pressable>
        <Text style={styles.topTitle}>Mes favoris</Text>
        <View style={styles.iconBtn}>
          <Ionicons name="heart" size={16} color="#C8441A" />
        </View>
      </View>

      {!user ? (
        <View style={styles.empty}>
          <Ionicons name="heart-outline" size={42} color={styles._muted} />
          <Text style={styles.emptyTitle}>Connectez-vous pour voir vos favoris</Text>
          <Text style={styles.emptyText}>Sauvegardez vos produits préférés dans votre liste de favoris.</Text>
          <Pressable accessibilityRole="button" onPress={onLogin} style={styles.cta}>
            <Text style={styles.ctaText}>Se connecter</Text>
          </Pressable>
        </View>
      ) : loading && items.length === 0 ? (
        <View style={styles.empty}>
          <ActivityIndicator color="#C8441A" />
        </View>
      ) : items.length === 0 ? (
        <View style={styles.empty}>
          <View style={styles.emptyIconWrap}>
            <Ionicons name="heart-outline" size={24} color="#C8441A" />
          </View>
          <Text style={styles.emptyTitle}>Aucun favori</Text>
          <Text style={styles.emptyText}>Ajoutez des produits à vos favoris depuis leur page détail.</Text>
          {error && error !== "not_logged_in" ? (
            <Text style={[styles.emptyText, { color: "#EF4444" }]}>{error}</Text>
          ) : null}
        </View>
      ) : (
        <ScrollView
          style={{ flex: 1 }}
          contentContainerStyle={styles.scroll}
          refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor="#C8441A" />}
          showsVerticalScrollIndicator={false}
        >
          <Text style={styles.countLabel}>{items.length} produit{items.length > 1 ? "s" : ""}</Text>
          <View style={{ gap: 8 }}>
            {items.map((it) => {
              const price = Number(it.price) || 0;
              const oldPrice = Number(it.old_price) || 0;
              const hasOffer = oldPrice > price && price > 0;
              return (
                <View key={it.product_id} style={styles.card}>
                  <Pressable accessibilityRole="button" onPress={() => openProduct(it)} style={styles.thumb}>
                    {it.image_url ? (
                      <Image source={{ uri: it.image_url }} style={StyleSheet.absoluteFillObject} />
                    ) : (
                      <View style={styles.thumbPh}>
                        <Ionicons name="image-outline" size={20} color={styles._muted} />
                      </View>
                    )}
                  </Pressable>
                  <View style={styles.body}>
                    <Pressable accessibilityRole="button" onPress={() => openProduct(it)}>
                      <Text style={styles.title} numberOfLines={2}>{it.name}</Text>
                    </Pressable>
                    {it.boutique_name ? <Text style={styles.shop} numberOfLines={1}>{it.boutique_name}</Text> : null}
                    <View style={styles.priceRow}>
                      <Text style={styles.price}>{price.toFixed(2).replace(".00", "").replace(".", ",")} {it.currency || "CDF"}</Text>
                      {hasOffer ? (
                        <Text style={styles.oldPrice}>{oldPrice.toFixed(2).replace(".00", "").replace(".", ",")} {it.currency || "CDF"}</Text>
                      ) : null}
                    </View>
                    <View style={styles.actionsRow}>
                      <Pressable accessibilityRole="button" onPress={() => removeFavorite(it.product_id)} style={styles.removeBtn}>
                        <Ionicons name="trash-outline" size={12} color={styles._muted} />
                        <Text style={styles.removeText}>Retirer</Text>
                      </Pressable>
                      <Pressable accessibilityRole="button" onPress={() => addToCart(it)} style={styles.addBtn}>
                        <Ionicons name="cart-outline" size={12} color="#FFFFFF" />
                        <Text style={styles.addText}>Ajouter</Text>
                      </Pressable>
                    </View>
                  </View>
                </View>
              );
            })}
          </View>
          <View style={{ height: 60 }} />
        </ScrollView>
      )}
    </View>
  );
}

function makeStyles(isDark: boolean) {
  const bg = isDark ? "#0F0F0F" : "#FFFFFF";
  const cardBg = isDark ? "#181818" : "#FFFFFF";
  const cardBorder = isDark ? "rgba(255,255,255,0.06)" : "#E5E3DE";
  const text = isDark ? "#FFFFFF" : "#141414";
  const muted = isDark ? "#A1A1AA" : "#6B7280";
  return StyleSheet.create({
    root: { flex: 1, backgroundColor: bg },
    topBar: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", paddingHorizontal: 12, paddingTop: 14, paddingBottom: 8, backgroundColor: cardBg, borderBottomWidth: 1, borderBottomColor: cardBorder },
    iconBtn: { width: 32, height: 32, borderRadius: 16, alignItems: "center", justifyContent: "center", backgroundColor: isDark ? "rgba(255,255,255,0.05)" : "#F3F4F6" },
    topTitle: { color: text, fontSize: 14, fontWeight: "700" },
    scroll: { padding: 12, gap: 8 },
    countLabel: { color: muted, fontSize: 11, marginBottom: 4 },
    card: { flexDirection: "row", gap: 10, padding: 10, backgroundColor: cardBg, borderRadius: 12, borderWidth: 1, borderColor: cardBorder },
    thumb: { width: 84, height: 84, borderRadius: 10, overflow: "hidden", backgroundColor: isDark ? "#1F1530" : "#F3F4F6" },
    thumbPh: { ...StyleSheet.absoluteFillObject, alignItems: "center", justifyContent: "center" } as any,
    body: { flex: 1, gap: 4 },
    title: { color: text, fontSize: 12, fontWeight: "600", lineHeight: 16 },
    shop: { color: muted, fontSize: 10 },
    priceRow: { flexDirection: "row", alignItems: "center", gap: 6, marginTop: 2 },
    price: { color: "#C8441A", fontSize: 13, fontWeight: "800" },
    oldPrice: { color: muted, fontSize: 10, textDecorationLine: "line-through" },
    actionsRow: { flexDirection: "row", alignItems: "center", gap: 6, marginTop: 6 },
    removeBtn: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 8, paddingVertical: 5, borderRadius: 8, borderWidth: 1, borderColor: cardBorder },
    removeText: { color: muted, fontSize: 10, fontWeight: "600" },
    addBtn: { flexDirection: "row", alignItems: "center", gap: 4, paddingHorizontal: 10, paddingVertical: 5, borderRadius: 8, backgroundColor: "#C8441A" },
    addText: { color: "#FFFFFF", fontSize: 10, fontWeight: "700" },
    empty: { flex: 1, alignItems: "center", justifyContent: "center", paddingHorizontal: 24, gap: 6 },
    emptyIconWrap: { width: 56, height: 56, borderRadius: 28, alignItems: "center", justifyContent: "center", backgroundColor: isDark ? "rgba(200,68,26,0.16)" : "#FCE7F3" },
    emptyTitle: { color: text, fontSize: 14, fontWeight: "900", marginTop: 8 },
    emptyText: { color: muted, fontSize: 11, fontWeight: "700", textAlign: "center", lineHeight: 16 },
    cta: { marginTop: 10, paddingHorizontal: 20, paddingVertical: 10, borderRadius: 10, backgroundColor: "#C8441A" },
    ctaText: { color: "#FFFFFF", fontSize: 12, fontWeight: "700" },
    _text: text as any,
    _muted: muted as any,
  } as any);
}
