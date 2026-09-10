import React, { useMemo, useState } from "react";
import { Ionicons } from "@expo/vector-icons";
import {
  Modal,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from "react-native";
import { SafeAreaView, useSafeAreaInsets } from "react-native-safe-area-context";

import { useTheme } from "../context/ThemeContext";
import type { AppColors } from "../theme/colors";

type IconName = keyof typeof Ionicons.glyphMap;

export type CategoryGroup = {
  id: string;
  title: string;
  icon: IconName;
  accent: string;
  subs: { id: string; label: string; icon: IconName }[];
};

const CATEGORIES: CategoryGroup[] = [
  {
    id: "beaute",
    title: "Beauté & Soins",
    icon: "flower-outline",
    accent: "#EC4899",
    subs: [
      { id: "ongles", label: "Ongles & Nail Art", icon: "color-palette-outline" },
      { id: "maquillage", label: "Maquillage", icon: "brush-outline" },
      { id: "visage", label: "Soins Visage", icon: "happy-outline" },
      { id: "corps", label: "Soins Corps", icon: "body-outline" },
      { id: "cheveux", label: "Cheveux", icon: "cut-outline" },
    ],
  },
  {
    id: "mode",
    title: "Mode & Accessoires",
    icon: "bag-handle-outline",
    accent: "#F59E0B",
    subs: [
      { id: "femme", label: "Vêtements Femme", icon: "shirt-outline" },
      { id: "homme", label: "Vêtements Homme", icon: "shirt-outline" },
      { id: "chaussures", label: "Chaussures", icon: "footsteps-outline" },
      { id: "sacs", label: "Sacs & Bagages", icon: "briefcase-outline" },
      { id: "bijoux", label: "Bijoux & Montres", icon: "watch-outline" },
    ],
  },
  {
    id: "maison",
    title: "Maison & Déco",
    icon: "home-outline",
    accent: "#22C55E",
    subs: [
      { id: "mobilier", label: "Mobilier", icon: "bed-outline" },
      { id: "deco", label: "Décoration", icon: "color-wand-outline" },
      { id: "cuisine", label: "Cuisine", icon: "restaurant-outline" },
      { id: "electromenager", label: "Électroménager", icon: "snow-outline" },
      { id: "eclairage", label: "Éclairage", icon: "bulb-outline" },
    ],
  },
  {
    id: "tech",
    title: "Électronique & Tech",
    icon: "phone-portrait-outline",
    accent: "#3B82F6",
    subs: [
      { id: "smartphones", label: "Smartphones", icon: "phone-portrait-outline" },
      { id: "ordinateurs", label: "Ordinateurs", icon: "laptop-outline" },
      { id: "accessoires", label: "Accessoires", icon: "headset-outline" },
      { id: "audio", label: "Audio", icon: "musical-notes-outline" },
      { id: "gadgets", label: "Gadgets", icon: "game-controller-outline" },
    ],
  },
  {
    id: "sante",
    title: "Santé & Bien-être",
    icon: "heart-outline",
    accent: "#10B981",
    subs: [
      { id: "sante", label: "Santé", icon: "medkit-outline" },
      { id: "vitamines", label: "Vitamines", icon: "leaf-outline" },
      { id: "complements", label: "Compléments", icon: "fitness-outline" },
      { id: "perso", label: "Soins Personnels", icon: "happy-outline" },
      { id: "medical", label: "Matériel Médical", icon: "pulse-outline" },
    ],
  },
  {
    id: "sport",
    title: "Sport & Fitness",
    icon: "barbell-outline",
    accent: "#F97316",
    subs: [
      { id: "fitness", label: "Fitness", icon: "barbell-outline" },
      { id: "vetsport", label: "Vêtements Sport", icon: "shirt-outline" },
      { id: "chausssport", label: "Chaussures Sport", icon: "footsteps-outline" },
      { id: "nutrition", label: "Nutrition", icon: "nutrition-outline" },
      { id: "equipements", label: "Équipements", icon: "tennisball-outline" },
    ],
  },
  {
    id: "auto",
    title: "Auto & Moto",
    icon: "car-sport-outline",
    accent: "#EF4444",
    subs: [
      { id: "pieces", label: "Pièces Auto", icon: "settings-outline" },
      { id: "accauto", label: "Accessoires Auto", icon: "construct-outline" },
      { id: "entretien", label: "Entretien", icon: "build-outline" },
      { id: "equipauto", label: "Équipement Auto", icon: "shield-outline" },
      { id: "moto", label: "Moto", icon: "bicycle-outline" },
    ],
  },
  {
    id: "enfants",
    title: "Enfants & Bébés",
    icon: "happy-outline",
    accent: "#A855F7",
    subs: [
      { id: "vetbb", label: "Vêtements Bébé", icon: "shirt-outline" },
      { id: "poussettes", label: "Poussettes", icon: "cart-outline" },
      { id: "jouets", label: "Jouets", icon: "balloon-outline" },
      { id: "siege", label: "Siège Auto", icon: "car-outline" },
      { id: "soinbb", label: "Soins Bébé", icon: "water-outline" },
    ],
  },
  {
    id: "alim",
    title: "Alimentation",
    icon: "fast-food-outline",
    accent: "#FACC15",
    subs: [
      { id: "epicerie", label: "Épicerie", icon: "storefront-outline" },
      { id: "boissons", label: "Boissons", icon: "wine-outline" },
      { id: "frais", label: "Produits Frais", icon: "leaf-outline" },
      { id: "snacks", label: "Snacks", icon: "ice-cream-outline" },
      { id: "bio", label: "Bio & Naturel", icon: "leaf-outline" },
    ],
  },
  {
    id: "services",
    title: "Services & Solutions",
    icon: "briefcase-outline",
    accent: "#06B6D4",
    subs: [
      { id: "marketing", label: "Marketing Digital", icon: "megaphone-outline" },
      { id: "design", label: "Design & Création", icon: "color-palette-outline" },
      { id: "dev", label: "Développement", icon: "code-slash-outline" },
      { id: "compta", label: "Comptabilité", icon: "calculator-outline" },
      { id: "formation", label: "Formation", icon: "school-outline" },
    ],
  },
  {
    id: "bureau",
    title: "Bureau & Fournitures",
    icon: "document-text-outline",
    accent: "#14B8A6",
    subs: [
      { id: "fournitures", label: "Fournitures", icon: "document-outline" },
      { id: "papeterie", label: "Papeterie", icon: "create-outline" },
      { id: "imprim", label: "Imprimantes", icon: "print-outline" },
      { id: "classement", label: "Classement", icon: "folder-outline" },
      { id: "bureautique", label: "Bureautique", icon: "desktop-outline" },
    ],
  },
  {
    id: "indus",
    title: "Industrie & B2B",
    icon: "business-outline",
    accent: "#7C3AED",
    subs: [
      { id: "fournind", label: "Fournitures Industrielles", icon: "cube-outline" },
      { id: "machines", label: "Machines", icon: "settings-outline" },
      { id: "secu", label: "Sécurité", icon: "shield-checkmark-outline" },
      { id: "emballage", label: "Emballage", icon: "cube-outline" },
      { id: "logistique", label: "Logistique", icon: "boat-outline" },
    ],
  },
  {
    id: "agri",
    title: "Agriculture & Jardin",
    icon: "leaf-outline",
    accent: "#16A34A",
    subs: [
      { id: "outils", label: "Outillage Jardin", icon: "construct-outline" },
      { id: "plantes", label: "Plantes", icon: "flower-outline" },
      { id: "semences", label: "Semences", icon: "leaf-outline" },
      { id: "arrosage", label: "Arrosage", icon: "water-outline" },
      { id: "elevage", label: "Élevage", icon: "paw-outline" },
    ],
  },
  {
    id: "art",
    title: "Art & Loisirs",
    icon: "color-palette-outline",
    accent: "#F472B6",
    subs: [
      { id: "peinture", label: "Peinture", icon: "brush-outline" },
      { id: "musique", label: "Musique", icon: "musical-notes-outline" },
      { id: "livres", label: "Livres", icon: "book-outline" },
      { id: "collec", label: "Collections", icon: "trophy-outline" },
      { id: "jeuxv", label: "Jeux Vidéo", icon: "game-controller-outline" },
    ],
  },
  {
    id: "immo",
    title: "Immobilier",
    icon: "home-outline",
    accent: "#F59E0B",
    subs: [
      { id: "vente", label: "Vente", icon: "key-outline" },
      { id: "location", label: "Location", icon: "home-outline" },
      { id: "bureaux", label: "Bureaux", icon: "business-outline" },
      { id: "terrains", label: "Terrains", icon: "map-outline" },
      { id: "commerces", label: "Commerces", icon: "storefront-outline" },
    ],
  },
];

type Props = {
  visible: boolean;
  onClose: () => void;
  onSelectSubcategory?: (group: CategoryGroup, subId: string) => void;
  onOpenVendor?: () => void;
  cartCount?: number;
};

export default function CategoriesPanel({ visible, onClose, onSelectSubcategory, onOpenVendor }: Props) {
  const { colors, mode } = useTheme();
  const isDark = mode === "dark";
  const insets = useSafeAreaInsets();
  const styles = useMemo(() => makeStyles(colors, isDark), [colors, isDark]);
  const [query, setQuery] = useState("");

  const filtered = useMemo(() => {
    const q = query.trim().toLowerCase();
    if (!q) return CATEGORIES;
    return CATEGORIES
      .map((g) => ({
        ...g,
        subs: g.subs.filter((s) => s.label.toLowerCase().includes(q) || g.title.toLowerCase().includes(q)),
      }))
      .filter((g) => g.subs.length > 0);
  }, [query]);

  return (
    <Modal visible={visible} animationType="slide" transparent onRequestClose={onClose}>
      <SafeAreaView edges={["top", "left", "right"]} style={styles.safe}>
        {/* Header */}
        <View style={styles.header}>
          <View style={styles.brandPill}>
            <Text style={styles.brandText}>nour</Text>
            <Ionicons name="ellipse" size={6} color="#EC4899" />
            <Text style={styles.brandText}>ú</Text>
          </View>
          <View style={styles.searchBox}>
            <Ionicons name="search" size={13} color={styles._muted} />
            <TextInput
              value={query}
              onChangeText={setQuery}
              placeholder="Rechercher un produit, une boutique..."
              placeholderTextColor={styles._muted}
              style={styles.searchInput}
            />
            <View style={styles.searchSubmit}>
              <Ionicons name="search" size={11} color="#FFFFFF" />
            </View>
          </View>
          <Pressable accessibilityRole="button" onPress={onClose} style={styles.iconBtn}>
            <Ionicons name="close" size={18} color={styles._text} />
          </Pressable>
        </View>

        <View style={styles.titleRow}>
          <View style={styles.titleIcon}>
            <Ionicons name="apps" size={14} color="#A855F7" />
          </View>
          <Text style={styles.titleText}>Toutes les catégories</Text>
        </View>

        <ScrollView
          style={{ flex: 1 }}
          contentContainerStyle={[styles.scroll, { paddingBottom: 140 + insets.bottom }]}
          showsVerticalScrollIndicator={false}
        >
          {filtered.map((g) => (
            <View key={g.id} style={styles.row}>
              {/* Left main group card */}
              <Pressable
                accessibilityRole="button"
                onPress={() => onSelectSubcategory?.(g, g.subs[0]?.id ?? "")}
                style={styles.groupCard}
              >
                <View style={[styles.groupIcon, { backgroundColor: hexAlpha(g.accent, 0.18) }]}>
                  <Ionicons name={g.icon} size={18} color={g.accent} />
                </View>
                <View style={{ flex: 1 }}>
                  <Text numberOfLines={1} style={styles.groupTitle}>{g.title}</Text>
                  <Text style={styles.groupCount}>{g.subs.length} sous-catégories</Text>
                </View>
                <Ionicons name="chevron-forward" size={14} color={styles._muted} />
              </Pressable>

              {/* Right subs strip */}
              <View style={styles.subsCard}>
                {g.subs.slice(0, 5).map((s) => (
                  <Pressable
                    key={s.id}
                    accessibilityRole="button"
                    onPress={() => onSelectSubcategory?.(g, s.id)}
                    style={styles.subItem}
                  >
                    <View style={[styles.subIconBubble, { borderColor: hexAlpha(g.accent, 0.45) }]}>
                      <Ionicons name={s.icon} size={13} color={g.accent} />
                    </View>
                    <Text numberOfLines={2} style={styles.subLabel}>{s.label}</Text>
                  </Pressable>
                ))}
                <Pressable
                  accessibilityRole="button"
                  onPress={() => onSelectSubcategory?.(g, "all")}
                  style={styles.subSeeAll}
                >
                  <Text style={styles.subSeeAllText}>Voir tout</Text>
                  <Ionicons name="chevron-forward" size={11} color={styles._muted} />
                </Pressable>
              </View>
            </View>
          ))}

          {/* Vendor banner */}
          <Pressable accessibilityRole="button" onPress={onOpenVendor} style={styles.vendorBanner}>
            <View style={styles.vendorIcon}>
              <Ionicons name="sparkles" size={14} color="#FFFFFF" />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.vendorTitle}>Vous êtes fournisseur ?</Text>
              <Text style={styles.vendorHint} numberOfLines={2}>
                Ouvrez votre boutique et développez votre activité sur Nourú.
              </Text>
            </View>
            <View style={styles.vendorCta}>
              <Ionicons name="storefront-outline" size={13} color="#7C3AED" />
              <Text style={styles.vendorCtaText}>Ouvrir ma boutique</Text>
            </View>
          </Pressable>
        </ScrollView>
      </SafeAreaView>
    </Modal>
  );
}

function hexAlpha(hex: string, alpha: number): string {
  const m = hex.replace("#", "");
  const r = parseInt(m.slice(0, 2), 16);
  const g = parseInt(m.slice(2, 4), 16);
  const b = parseInt(m.slice(4, 6), 16);
  return `rgba(${r},${g},${b},${alpha})`;
}

function makeStyles(colors: AppColors, isDark: boolean) {
  const bg = isDark ? "#08070D" : "#F4F4F8";
  const cardBg = isDark ? "#13101C" : "#FFFFFF";
  const subsBg = isDark ? "#0F0E18" : "#FFFFFF";
  const cardBorder = isDark ? "rgba(255,255,255,0.06)" : "#EAEAF0";
  const text = isDark ? "#FFFFFF" : "#1A1A2E";
  const muted = isDark ? "rgba(255,255,255,0.55)" : "#7A7A8A";

  return Object.assign(
    StyleSheet.create({
      safe: { flex: 1, backgroundColor: bg },
      header: {
        flexDirection: "row",
        alignItems: "center",
        gap: 8,
        paddingHorizontal: 12,
        paddingVertical: 8,
      },
      brandPill: {
        flexDirection: "row",
        alignItems: "center",
        gap: 2,
        paddingHorizontal: 10,
        paddingVertical: 6,
        borderRadius: 12,
        backgroundColor: cardBg,
        borderWidth: 1,
        borderColor: cardBorder,
      },
      brandText: { color: text, fontSize: 12, fontWeight: "900" },
      searchBox: {
        flex: 1,
        flexDirection: "row",
        alignItems: "center",
        gap: 6,
        backgroundColor: cardBg,
        borderRadius: 999,
        paddingHorizontal: 10,
        paddingVertical: 6,
        borderWidth: 1,
        borderColor: cardBorder,
      },
      searchInput: { flex: 1, color: text, fontSize: 11, paddingVertical: 0 },
      searchSubmit: {
        width: 24,
        height: 24,
        borderRadius: 12,
        alignItems: "center",
        justifyContent: "center",
        backgroundColor: "#7C3AED",
      },
      iconBtn: {
        width: 32,
        height: 32,
        borderRadius: 10,
        alignItems: "center",
        justifyContent: "center",
        backgroundColor: cardBg,
        borderWidth: 1,
        borderColor: cardBorder,
      },
      titleRow: {
        flexDirection: "row",
        alignItems: "center",
        gap: 8,
        paddingHorizontal: 14,
        paddingTop: 4,
        paddingBottom: 8,
      },
      titleIcon: {
        width: 22,
        height: 22,
        borderRadius: 7,
        alignItems: "center",
        justifyContent: "center",
        backgroundColor: "rgba(168,85,247,0.18)",
      },
      titleText: { color: text, fontSize: 14, fontWeight: "900" },
      scroll: { paddingHorizontal: 10, gap: 8 },
      row: {
        flexDirection: "row",
        alignItems: "stretch",
        gap: 8,
        marginBottom: 6,
      },
      groupCard: {
        width: 140,
        flexDirection: "row",
        alignItems: "center",
        gap: 8,
        backgroundColor: cardBg,
        borderRadius: 14,
        paddingHorizontal: 10,
        paddingVertical: 10,
        borderWidth: 1,
        borderColor: cardBorder,
      },
      groupIcon: {
        width: 32,
        height: 32,
        borderRadius: 10,
        alignItems: "center",
        justifyContent: "center",
      },
      groupTitle: { color: text, fontSize: 11.5, fontWeight: "900" },
      groupCount: { color: muted, fontSize: 9.5, fontWeight: "700", marginTop: 2 },
      subsCard: {
        flex: 1,
        flexDirection: "row",
        alignItems: "center",
        gap: 4,
        backgroundColor: subsBg,
        borderRadius: 14,
        paddingHorizontal: 6,
        paddingVertical: 8,
        borderWidth: 1,
        borderColor: cardBorder,
      },
      subItem: {
        flex: 1,
        alignItems: "center",
        justifyContent: "flex-start",
        gap: 4,
        paddingHorizontal: 2,
      },
      subIconBubble: {
        width: 28,
        height: 28,
        borderRadius: 14,
        alignItems: "center",
        justifyContent: "center",
        borderWidth: 1.2,
        backgroundColor: "transparent",
      },
      subLabel: {
        color: text,
        fontSize: 8.5,
        fontWeight: "700",
        textAlign: "center",
        lineHeight: 10,
      },
      subSeeAll: {
        alignItems: "center",
        justifyContent: "center",
        paddingHorizontal: 4,
        gap: 2,
      },
      subSeeAllText: { color: muted, fontSize: 8.5, fontWeight: "800" },
      vendorBanner: {
        marginTop: 10,
        flexDirection: "row",
        alignItems: "center",
        gap: 10,
        backgroundColor: "#7C3AED",
        borderRadius: 16,
        padding: 12,
      },
      vendorIcon: {
        width: 32,
        height: 32,
        borderRadius: 10,
        alignItems: "center",
        justifyContent: "center",
        backgroundColor: "rgba(255,255,255,0.18)",
      },
      vendorTitle: { color: "#FFFFFF", fontSize: 12, fontWeight: "900" },
      vendorHint: { color: "rgba(255,255,255,0.85)", fontSize: 9.5, fontWeight: "600", marginTop: 2 },
      vendorCta: {
        flexDirection: "row",
        alignItems: "center",
        gap: 4,
        backgroundColor: "#FFFFFF",
        paddingHorizontal: 10,
        paddingVertical: 8,
        borderRadius: 999,
      },
      vendorCtaText: { color: "#7C3AED", fontSize: 10.5, fontWeight: "900" },
    }),
    { _muted: muted, _text: text }
  );
}
