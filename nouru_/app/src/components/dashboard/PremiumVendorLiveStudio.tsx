import React, { useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";
import {
  Image,
  Pressable,
  StyleSheet,
  Text,
  View,
} from "react-native";

const palette = {
  page: "#070B14",
  surface: "#111827",
  surfaceSoft: "#0E1422",
  accent: "#7C3AED",
  premium: "#EC4899",
  gold: "#D4A017",
  text: "#F8FAFC",
  muted: "#94A3B8",
  border: "rgba(124,58,237,0.18)",
  success: "#22C55E",
};

type VendorLiveEmoji = "fire" | "sparkles" | "heart";

type VendorLiveChatMessage = {
  id: string;
  role: string;
  user: string;
  text: string;
  emoji?: VendorLiveEmoji;
};

type VendorLiveProduct = {
  id: string;
  title: string;
  price: string;
  promoPrice: string;
  stock: string;
  image: string;
  active: boolean;
};

const metrics = [
  { label: "Ventes", value: "1,245EUR", delta: "+18%" },
  { label: "Commandes", value: "48", delta: "+12%" },
  { label: "Spectateurs", value: "1.2K", delta: "+23%" },
  { label: "Likes", value: "2.5K", delta: "+31%" },
] as const;

const chatMessages: VendorLiveChatMessage[] = [
  { id: "c1", role: "VIP", user: "Sophie", text: "Super produit", emoji: "fire" as const },
  { id: "c2", role: "Client", user: "Julien", text: "Est-ce que c'est longue tenue ?" },
  { id: "c3", role: "VIP", user: "Emma", text: "Je viens de commander", emoji: "sparkles" as const },
  { id: "c4", role: "Client", user: "Laura", text: "Vous faites des reductions ?" },
  { id: "c5", role: "Moderateur", user: "GlowTeam", text: "Merci pour vos messages", emoji: "heart" as const },
] as const;

const initialProducts: VendorLiveProduct[] = [
  {
    id: "p1",
    title: "Serum Eclat Premium",
    price: "29.99EUR",
    promoPrice: "19.99EUR",
    stock: "38",
    image: "https://images.unsplash.com/photo-1620916566398-39f1143ab7be?auto=format&fit=crop&w=320&q=80",
    active: true,
  },
  {
    id: "p2",
    title: "Palette Ombres Luxe",
    price: "35.99EUR",
    promoPrice: "24.99EUR",
    stock: "18",
    image: "https://images.unsplash.com/photo-1512496015851-a90fb38ba796?auto=format&fit=crop&w=320&q=80",
    active: true,
  },
  {
    id: "p3",
    title: "Pinceaux Pro Set",
    price: "22.99EUR",
    promoPrice: "15.99EUR",
    stock: "42",
    image: "https://images.unsplash.com/photo-1596462502278-27bfdc403348?auto=format&fit=crop&w=320&q=80",
    active: true,
  },
];

const quickActions = [
  { icon: "add-outline", label: "Ajouter un produit", accent: "rgba(124,58,237,0.12)" },
  { icon: "cart-outline", label: "Voir le panier (5)", accent: "rgba(236,72,153,0.10)" },
  { icon: "gift-outline", label: "Coupon / Promotion", accent: "rgba(212,160,23,0.08)" },
  { icon: "stats-chart-outline", label: "Statistiques en direct", accent: "rgba(124,58,237,0.10)" },
  { icon: "settings-outline", label: "Parametres du live", accent: "rgba(148,163,184,0.08)" },
] as const;

const footerActions = [
  { icon: "camera-outline", label: "Camera" },
  { icon: "mic-outline", label: "Micro" },
  { icon: "share-social-outline", label: "Partager" },
  { icon: "person-add-outline", label: "Inviter" },
  { icon: "ellipsis-horizontal", label: "Plus" },
] as const;

type Props = {
  boutiqueName?: string;
  liveTitle?: string;
};

export default function PremiumVendorLiveStudio({ boutiqueName, liveTitle }: Props) {
  const [products, setProducts] = useState<VendorLiveProduct[]>(initialProducts);

  return (
    <View style={styles.root}>
      <View style={styles.phoneShell}>
        <View style={styles.statusRow}>
          <Text style={styles.statusTime}>9:41</Text>
          <View style={styles.statusIcons}>
            <Ionicons name="cellular" size={12} color={palette.text} />
            <Ionicons name="wifi" size={12} color={palette.text} />
            <Ionicons name="battery-full" size={15} color={palette.text} />
          </View>
        </View>

        <View style={styles.liveRow}>
          <View style={styles.liveLeftRow}>
            <Text style={styles.liveLabel}>Live en cours</Text>
            <View style={styles.greenDot} />
            <Text style={styles.liveTimer}>00:32:45</Text>
          </View>

          <View style={styles.liveRightRow}>
            <View style={styles.viewerPill}>
              <Ionicons name="eye-outline" size={14} color={palette.text} />
              <Text style={styles.viewerText}>1.2K</Text>
            </View>
            <Pressable accessibilityRole="button" style={styles.powerBtn}>
              <Ionicons name="power-outline" size={18} color={palette.text} />
            </Pressable>
          </View>
        </View>

        <View style={styles.metricGrid}>
          {metrics.map((metric) => (
            <View key={metric.label} style={styles.metricCard}>
              <Text style={styles.metricLabel}>{metric.label}</Text>
              <Text style={styles.metricValue}>{metric.value}</Text>
              <Text style={styles.metricDelta}>{metric.delta}</Text>
            </View>
          ))}
        </View>

        <View style={styles.mainRow}>
          <View style={styles.mediaColumn}>
            <View style={styles.mediaCard}>
              <Image
                source={{ uri: "https://images.unsplash.com/photo-1487412720507-e7ab37603c6f?auto=format&fit=crop&w=900&q=80" }}
                style={styles.mediaImage}
              />
              <LinearGradient
                colors={["rgba(0,0,0,0.02)", "rgba(0,0,0,0.18)"]}
                start={{ x: 0, y: 0 }}
                end={{ x: 0, y: 1 }}
                style={styles.mediaScrim}
              />

              <View style={styles.liveBadge}><Text style={styles.liveBadgeText}>LIVE</Text></View>
              <View style={styles.editBadge}><Ionicons name="create-outline" size={14} color={palette.text} /></View>
            </View>

            <View style={styles.focusCard}>
              <View style={styles.focusTopRow}>
                <View style={styles.focusItemRow}>
                  <Image
                    source={{ uri: "https://images.unsplash.com/photo-1586495777744-4413f21062fa?auto=format&fit=crop&w=240&q=80" }}
                    style={styles.focusThumb}
                  />
                  <View style={styles.focusCopy}>
                    <Text style={styles.focusTitle}>{liveTitle || "Rouge a levres Glow Matte"}</Text>
                    <View style={styles.focusPriceRow}>
                      <Text style={styles.focusPrice}>18.99EUR</Text>
                      <Text style={styles.focusOldPrice}>32.00EUR</Text>
                    </View>
                    <Text style={styles.focusStock}>Stock: 28</Text>
                  </View>
                </View>
                <Ionicons name="create-outline" size={15} color={palette.text} />
              </View>

              <Pressable accessibilityRole="button" style={styles.highlightBtn}>
                <Text style={styles.highlightBtnText}>Mettre en avant</Text>
              </Pressable>
            </View>
          </View>

          <View style={styles.sideColumn}>
            <View style={styles.chatCard}>
              <Text style={styles.panelTitle}>Chat en direct</Text>

              <View style={styles.chatList}>
                {chatMessages.map((message) => (
                  <View key={message.id} style={styles.chatItem}>
                    <Image
                      source={{ uri: "https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&w=120&q=80" }}
                      style={styles.chatAvatar}
                    />
                    <View style={styles.chatCopy}>
                      <View style={styles.chatMetaRow}>
                        <View style={styles.chatRolePill}><Text style={styles.chatRoleText}>{message.role}</Text></View>
                        <Text style={styles.chatUser}>{message.user}</Text>
                      </View>
                      <View style={styles.chatMessageRow}>
                        <Text style={styles.chatMessage}>{message.text}</Text>
                        {message.emoji ? (
                          <Ionicons
                            name={message.emoji === "fire" ? "flame" : message.emoji === "sparkles" ? "sparkles" : "heart"}
                            size={12}
                            color={message.emoji === "heart" ? "#FB7185" : "#F59E0B"}
                          />
                        ) : null}
                      </View>
                    </View>
                  </View>
                ))}
              </View>

              <View style={styles.replyBar}>
                <Text style={styles.replyPlaceholder}>Repondre...</Text>
                <Ionicons name="paper-plane-outline" size={15} color={palette.text} />
              </View>
            </View>
          </View>
        </View>

        <View style={styles.bottomRow}>
          <View style={styles.productsCard}>
            <View style={styles.panelHeadRow}>
              <Text style={styles.panelTitle}>Produits ({products.length})</Text>
              <Text style={styles.manageText}>Gerer</Text>
            </View>

            <View style={styles.productsList}>
              {products.map((product) => (
                <View key={product.id} style={styles.productRow}>
                  <Ionicons name="reorder-three-outline" size={16} color={palette.muted} />
                  <Image source={{ uri: product.image }} style={styles.productImage} />
                  <View style={styles.productCopy}>
                    <Text numberOfLines={1} style={styles.productTitle}>{product.title}</Text>
                    <View style={styles.productPriceRow}>
                      <Text style={styles.productPrice}>{product.price}</Text>
                      <Text style={styles.productPromoPrice}>{product.promoPrice}</Text>
                    </View>
                    <Text style={styles.productStock}>Stock: {product.stock}</Text>
                  </View>
                  <Pressable
                    accessibilityRole="switch"
                    accessibilityState={{ checked: product.active }}
                    onPress={() =>
                      setProducts((current) =>
                        current.map((item) =>
                          item.id === product.id ? { ...item, active: !item.active } : item
                        )
                      )
                    }
                    style={[styles.toggleTrack, product.active ? styles.toggleTrackActive : null]}
                  >
                    <View style={[styles.toggleThumb, product.active ? styles.toggleThumbActive : null]} />
                  </Pressable>
                </View>
              ))}
            </View>
          </View>

          <View style={styles.actionsColumn}>
            <View style={styles.quickActionsCard}>
              <Text style={styles.panelTitle}>Actions rapides</Text>
              <View style={styles.quickActionsList}>
                {quickActions.map((action) => (
                  <Pressable key={action.label} accessibilityRole="button" style={[styles.quickActionRow, { backgroundColor: action.accent }]}>
                    <Ionicons name={action.icon} size={16} color={palette.text} />
                    <Text style={styles.quickActionLabel}>{action.label}</Text>
                  </Pressable>
                ))}
              </View>
            </View>

            <Pressable accessibilityRole="button" style={styles.endLiveBtn}>
              <Text style={styles.endLiveText}>Terminer le live</Text>
            </Pressable>
          </View>
        </View>

        <View style={styles.footerBar}>
          {footerActions.map((action) => (
            <View key={action.label} style={styles.footerAction}>
              <Ionicons name={action.icon} size={20} color={palette.text} />
              <Text style={styles.footerLabel}>{action.label}</Text>
            </View>
          ))}
        </View>
      </View>

      <Text style={styles.footerHint}>@{(boutiqueName || "GlowTeam").replace(/^@/, "")}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  root: {
    gap: 10,
  },
  phoneShell: {
    borderRadius: 28,
    borderWidth: 1,
    borderColor: "rgba(248,250,252,0.07)",
    backgroundColor: palette.page,
    paddingHorizontal: 12,
    paddingTop: 12,
    paddingBottom: 10,
    gap: 10,
    shadowColor: "#000",
    shadowOffset: { width: 0, height: 12 },
    shadowOpacity: 0.28,
    shadowRadius: 24,
    elevation: 16,
  },
  statusRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
  },
  statusTime: {
    color: palette.text,
    fontSize: 12,
    fontWeight: "900",
  },
  statusIcons: {
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
  },
  liveRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 8,
  },
  liveLeftRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 7,
  },
  liveLabel: {
    color: palette.text,
    fontSize: 13,
    fontWeight: "900",
  },
  greenDot: {
    width: 8,
    height: 8,
    borderRadius: 4,
    backgroundColor: palette.success,
  },
  liveTimer: {
    color: palette.text,
    fontSize: 12,
    fontWeight: "700",
  },
  liveRightRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
  },
  viewerPill: {
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
    height: 28,
    borderRadius: 14,
    paddingHorizontal: 10,
    backgroundColor: "rgba(255,255,255,0.05)",
  },
  viewerText: {
    color: palette.text,
    fontSize: 12,
    fontWeight: "800",
  },
  powerBtn: {
    width: 28,
    height: 28,
    borderRadius: 14,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(255,255,255,0.05)",
  },
  metricGrid: {
    flexDirection: "row",
    justifyContent: "space-between",
    gap: 8,
  },
  metricCard: {
    flex: 1,
    borderRadius: 16,
    paddingHorizontal: 10,
    paddingVertical: 10,
    backgroundColor: palette.surface,
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.08)",
    gap: 4,
  },
  metricLabel: {
    color: palette.muted,
    fontSize: 10,
    fontWeight: "700",
  },
  metricValue: {
    color: palette.text,
    fontSize: 13,
    fontWeight: "900",
  },
  metricDelta: {
    color: palette.success,
    fontSize: 11,
    fontWeight: "900",
  },
  mainRow: {
    flexDirection: "row",
    gap: 10,
  },
  mediaColumn: {
    flex: 1.05,
    gap: 8,
  },
  sideColumn: {
    flex: 0.95,
  },
  mediaCard: {
    borderRadius: 18,
    overflow: "hidden",
    backgroundColor: palette.surface,
    minHeight: 214,
  },
  mediaImage: {
    width: "100%",
    height: 214,
  },
  mediaScrim: {
    ...StyleSheet.absoluteFillObject,
  },
  liveBadge: {
    position: "absolute",
    top: 10,
    left: 10,
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 10,
    backgroundColor: palette.premium,
  },
  liveBadgeText: {
    color: palette.text,
    fontSize: 11,
    fontWeight: "900",
  },
  editBadge: {
    position: "absolute",
    top: 10,
    right: 10,
    width: 28,
    height: 28,
    borderRadius: 12,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(124,58,237,0.92)",
  },
  focusCard: {
    borderRadius: 16,
    padding: 10,
    backgroundColor: palette.surface,
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.08)",
    gap: 10,
  },
  focusTopRow: {
    flexDirection: "row",
    alignItems: "flex-start",
    justifyContent: "space-between",
    gap: 8,
  },
  focusItemRow: {
    flex: 1,
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
  },
  focusThumb: {
    width: 36,
    height: 44,
    borderRadius: 10,
  },
  focusCopy: {
    flex: 1,
    gap: 3,
  },
  focusTitle: {
    color: palette.text,
    fontSize: 12,
    fontWeight: "900",
  },
  focusPriceRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
  },
  focusPrice: {
    color: palette.text,
    fontSize: 11,
    fontWeight: "900",
  },
  focusOldPrice: {
    color: palette.muted,
    fontSize: 10,
    fontWeight: "700",
    textDecorationLine: "line-through",
  },
  focusStock: {
    color: palette.muted,
    fontSize: 10,
    fontWeight: "700",
  },
  highlightBtn: {
    borderRadius: 12,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: palette.premium,
    paddingVertical: 11,
  },
  highlightBtnText: {
    color: palette.text,
    fontSize: 12,
    fontWeight: "900",
  },
  chatCard: {
    height: "100%",
    borderRadius: 18,
    padding: 10,
    backgroundColor: palette.surface,
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.08)",
    gap: 10,
  },
  panelTitle: {
    color: palette.text,
    fontSize: 13,
    fontWeight: "900",
  },
  chatList: {
    gap: 10,
  },
  chatItem: {
    flexDirection: "row",
    alignItems: "flex-start",
    gap: 8,
  },
  chatAvatar: {
    width: 28,
    height: 28,
    borderRadius: 14,
  },
  chatCopy: {
    flex: 1,
    gap: 2,
  },
  chatMetaRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
  },
  chatRolePill: {
    paddingHorizontal: 6,
    paddingVertical: 1,
    borderRadius: 999,
    backgroundColor: "rgba(124,58,237,0.26)",
  },
  chatRoleText: {
    color: palette.text,
    fontSize: 8,
    fontWeight: "900",
  },
  chatUser: {
    color: palette.text,
    fontSize: 11,
    fontWeight: "700",
  },
  chatMessageRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
    flexWrap: "wrap",
  },
  chatMessage: {
    color: palette.text,
    fontSize: 11,
    lineHeight: 15,
    fontWeight: "600",
  },
  replyBar: {
    marginTop: "auto",
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    borderRadius: 12,
    paddingHorizontal: 10,
    paddingVertical: 9,
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.12)",
    backgroundColor: "rgba(7,11,20,0.55)",
  },
  replyPlaceholder: {
    color: palette.muted,
    fontSize: 11,
    fontWeight: "600",
  },
  bottomRow: {
    flexDirection: "row",
    gap: 10,
  },
  productsCard: {
    flex: 1.12,
    borderRadius: 18,
    padding: 10,
    backgroundColor: palette.surface,
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.08)",
    gap: 10,
  },
  panelHeadRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
  },
  manageText: {
    color: palette.premium,
    fontSize: 11,
    fontWeight: "900",
  },
  productsList: {
    gap: 8,
  },
  productRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
    borderRadius: 14,
    paddingHorizontal: 8,
    paddingVertical: 8,
    backgroundColor: palette.surfaceSoft,
  },
  productImage: {
    width: 42,
    height: 42,
    borderRadius: 10,
  },
  productCopy: {
    flex: 1,
    gap: 3,
  },
  productTitle: {
    color: palette.text,
    fontSize: 11,
    fontWeight: "800",
  },
  productPriceRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
  },
  productPrice: {
    color: palette.text,
    fontSize: 11,
    fontWeight: "900",
  },
  productPromoPrice: {
    color: palette.text,
    fontSize: 11,
    fontWeight: "900",
  },
  productStock: {
    color: palette.muted,
    fontSize: 9.5,
    fontWeight: "700",
  },
  toggleTrack: {
    width: 44,
    height: 24,
    borderRadius: 12,
    paddingHorizontal: 3,
    justifyContent: "center",
    backgroundColor: "rgba(148,163,184,0.24)",
  },
  toggleTrackActive: {
    backgroundColor: "rgba(124,58,237,0.92)",
  },
  toggleThumb: {
    width: 18,
    height: 18,
    borderRadius: 9,
    backgroundColor: "#FFFFFF",
  },
  toggleThumbActive: {
    marginLeft: "auto",
  },
  actionsColumn: {
    flex: 0.88,
    gap: 10,
  },
  quickActionsCard: {
    borderRadius: 18,
    padding: 10,
    backgroundColor: palette.surface,
    borderWidth: 1,
    borderColor: "rgba(148,163,184,0.08)",
    gap: 10,
  },
  quickActionsList: {
    gap: 8,
  },
  quickActionRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
    minHeight: 38,
    borderRadius: 12,
    paddingHorizontal: 10,
  },
  quickActionLabel: {
    color: palette.text,
    fontSize: 11,
    fontWeight: "700",
  },
  endLiveBtn: {
    minHeight: 48,
    borderRadius: 14,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: palette.premium,
  },
  endLiveText: {
    color: palette.text,
    fontSize: 13,
    fontWeight: "900",
  },
  footerBar: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    borderTopWidth: 1,
    borderTopColor: "rgba(148,163,184,0.12)",
    paddingTop: 10,
    paddingHorizontal: 8,
  },
  footerAction: {
    alignItems: "center",
    gap: 5,
  },
  footerLabel: {
    color: palette.text,
    fontSize: 10,
    fontWeight: "700",
  },
  footerHint: {
    alignSelf: "flex-end",
    color: palette.muted,
    fontSize: 10,
    fontWeight: "700",
  },
});