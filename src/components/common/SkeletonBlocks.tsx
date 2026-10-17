import React, { createContext, memo, useContext, useEffect, useRef } from "react";
import { Animated, Easing, StyleSheet, View, type StyleProp, type ViewStyle } from "react-native";

import { useTheme } from "../../context/ThemeContext";

/**
 * Squelettes de chargement : des blocs à la forme du contenu qui « respirent » doucement.
 * Une seule animation partagée par écran (pas une par bloc) : léger même avec 30 blocs.
 */
const PulseContext = createContext<Animated.Value | null>(null);

export function SkeletonProvider({ children }: { children: React.ReactNode }) {
  const pulse = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    const loop = Animated.loop(Animated.sequence([
      Animated.timing(pulse, { toValue: 1, duration: 750, easing: Easing.inOut(Easing.quad), useNativeDriver: true }),
      Animated.timing(pulse, { toValue: 0, duration: 750, easing: Easing.inOut(Easing.quad), useNativeDriver: true }),
    ]));
    loop.start();
    return () => loop.stop();
  }, [pulse]);
  return <PulseContext.Provider value={pulse}>{children}</PulseContext.Provider>;
}

export const SkeletonBlock = memo(function SkeletonBlock({ style, color }: { style?: StyleProp<ViewStyle>; color: string }) {
  const pulse = useContext(PulseContext);
  return (
    <Animated.View
      style={[
        { backgroundColor: color, borderRadius: 10 },
        style,
        pulse ? { opacity: pulse.interpolate({ inputRange: [0, 1], outputRange: [1, 0.45] }) } : null,
      ]}
    />
  );
});

/** Grille de cartes produit en attente (image carrée, deux lignes de texte, prix). */
export const SkeletonProductGrid = memo(function SkeletonProductGrid({ count, cardWidth, color, gap = 12 }: { count: number; cardWidth: number; color: string; gap?: number }) {
  return (
    <View style={[styles.grid, { gap }]}>
      {Array.from({ length: count }, (_, i) => (
        <View key={i} style={{ width: cardWidth, gap: 7 }}>
          <SkeletonBlock color={color} style={{ width: cardWidth, height: cardWidth, borderRadius: 14 }} />
          <SkeletonBlock color={color} style={{ width: "85%", height: 11, borderRadius: 6 }} />
          <SkeletonBlock color={color} style={{ width: "55%", height: 11, borderRadius: 6 }} />
          <SkeletonBlock color={color} style={{ width: "40%", height: 14, borderRadius: 6 }} />
        </View>
      ))}
    </View>
  );
});

/** Couleur des blocs selon le thème (clair / sombre). */
function useSkeletonColor() {
  const { mode } = useTheme();
  return mode === "dark" ? "rgba(255,255,255,0.08)" : "#ECEAE5";
}

/** Liste en attente : vignette + deux lignes (commandes, messages, notifications, produits). */
export const SkeletonList = memo(function SkeletonList({ rows = 6, avatar = 44, round = false, style }: { rows?: number; avatar?: number; round?: boolean; style?: StyleProp<ViewStyle> }) {
  const color = useSkeletonColor();
  return (
    <SkeletonProvider>
      <View style={[{ gap: 14, paddingVertical: 8 }, style]}>
        {Array.from({ length: rows }, (_, i) => (
          <View key={i} style={{ flexDirection: "row", alignItems: "center", gap: 12 }}>
            <SkeletonBlock color={color} style={{ width: avatar, height: avatar, borderRadius: round ? avatar / 2 : 10 }} />
            <View style={{ flex: 1, gap: 7 }}>
              <SkeletonBlock color={color} style={{ width: `${70 - (i % 3) * 12}%`, height: 12, borderRadius: 6 }} />
              <SkeletonBlock color={color} style={{ width: `${45 - (i % 2) * 10}%`, height: 10, borderRadius: 6 }} />
            </View>
          </View>
        ))}
      </View>
    </SkeletonProvider>
  );
});

/** Page en attente : en-tête, chiffres clés et cartes (profil, rapports, tableaux de bord). */
export const SkeletonPage = memo(function SkeletonPage({ cards = 3, style }: { cards?: number; style?: StyleProp<ViewStyle> }) {
  const color = useSkeletonColor();
  return (
    <SkeletonProvider>
      <View style={[{ gap: 14, padding: 16 }, style]}>
        <View style={{ flexDirection: "row", alignItems: "center", gap: 12 }}>
          <SkeletonBlock color={color} style={{ width: 56, height: 56, borderRadius: 28 }} />
          <View style={{ flex: 1, gap: 8 }}>
            <SkeletonBlock color={color} style={{ width: "55%", height: 14, borderRadius: 7 }} />
            <SkeletonBlock color={color} style={{ width: "35%", height: 11, borderRadius: 6 }} />
          </View>
        </View>
        <View style={{ flexDirection: "row", gap: 10 }}>
          {[0, 1, 2].map((k) => <SkeletonBlock key={k} color={color} style={{ flex: 1, height: 64, borderRadius: 14 }} />)}
        </View>
        {Array.from({ length: cards }, (_, k) => <SkeletonBlock key={k} color={color} style={{ height: 110, borderRadius: 16 }} />)}
      </View>
    </SkeletonProvider>
  );
});

const styles = StyleSheet.create({
  grid: { flexDirection: "row", flexWrap: "wrap" },
});
