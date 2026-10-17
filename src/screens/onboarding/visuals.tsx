import { Ionicons, MaterialCommunityIcons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";
import React from "react";
import { Animated, Easing, Image, StyleSheet, Text, View } from "react-native";

import { Reveal, useFloat, useLoop } from "./anim";

export const ORANGE = "#FF6B1A";
export const ORANGE_DEEP = "#E24E08";
export const BG = "#0B0B0D";
const PANEL = "#151518";

const LOGO = require("../../../assets/footer_logo.png");

/* ───────────────────────── Briques communes ───────────────────────── */

/** Reflet qui balaie son parent (parent en overflow hidden). */
function Shimmer({ running, width, duration = 2600 }: { running: boolean; width: number; duration?: number }) {
  const t = useLoop(duration, running, 600, Easing.inOut(Easing.quad));
  return (
    <Animated.View
      pointerEvents="none"
      style={[
        StyleSheet.absoluteFill,
        { transform: [{ translateX: t.interpolate({ inputRange: [0, 1], outputRange: [-width, width * 1.4] }) }, { rotate: "18deg" }] },
      ]}
    >
      <LinearGradient
        colors={["transparent", "rgba(255,255,255,0.22)", "transparent"]}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 0 }}
        style={{ width: width * 0.45, height: "180%", marginTop: "-30%" }}
      />
    </Animated.View>
  );
}

const PHONE_W = 224;
const PHONE_H = 470;

/** Téléphone dessiné en code. `scale` adapte la taille aux petits écrans. */
export function Phone({ children, scale = 1, fade = false }: { children: React.ReactNode; scale?: number; fade?: boolean }) {
  return (
    <View style={{ width: PHONE_W * scale, height: PHONE_H * scale }}>
      <View style={[styles.phone, { transform: [{ scale }], transformOrigin: "top left" }]}>
        <View style={styles.phoneScreen}>{children}</View>
        <View style={styles.notch} />
        <LinearGradient
          pointerEvents="none"
          colors={["rgba(255,255,255,0.10)", "transparent", "transparent"]}
          start={{ x: 0, y: 0 }}
          end={{ x: 1, y: 1 }}
          style={styles.glass}
        />
        {fade ? (
          <LinearGradient
            pointerEvents="none"
            colors={["rgba(11,11,13,0)", "rgba(11,11,13,0.92)", BG]}
            style={styles.phoneFade}
          />
        ) : null}
      </View>
    </View>
  );
}

function GlassCard({ children, style }: { children: React.ReactNode; style?: object }) {
  return <View style={[styles.glassCard, style]}>{children}</View>;
}

/* ───────────────────────── Écran 1 : tout au même endroit ───────────────────────── */

function MiniHome({ active }: { active: boolean }) {
  const cats: { icon: keyof typeof Ionicons.glyphMap; label: string }[] = [
    { icon: "shirt-outline", label: "Mode" },
    { icon: "phone-portrait-outline", label: "Téléphones" },
    { icon: "desktop-outline", label: "Électronique" },
    { icon: "home-outline", label: "Maison" },
  ];
  return (
    <View style={styles.miniWrap}>
      <View style={styles.miniStatus}>
        <Text style={styles.miniTime}>9:41</Text>
      </View>
      <View style={styles.miniHeader}>
        <Image source={LOGO} style={styles.miniLogo} resizeMode="contain" />
        <Ionicons name="notifications-outline" size={14} color="#fff" />
      </View>
      <View style={styles.miniRow}>
        <Ionicons name="location-outline" size={10} color={ORANGE} />
        <Text style={styles.miniLoc}>Kinshasa, RDC</Text>
      </View>
      <View style={styles.miniSearch}>
        <Ionicons name="search" size={11} color="#9A9AA2" />
        <Text style={styles.miniSearchText} numberOfLines={1}>Rechercher un produit ou une boutique</Text>
      </View>
      <View style={styles.miniCats}>
        {cats.map((c) => (
          <View key={c.label} style={styles.miniCat}>
            <View style={styles.miniCatIcon}>
              <Ionicons name={c.icon} size={15} color={ORANGE} />
            </View>
            <Text style={styles.miniCatLabel} numberOfLines={1}>{c.label}</Text>
          </View>
        ))}
      </View>
      <View style={styles.banner}>
        <LinearGradient colors={["#8A400F", "#3A1D0A", "#1D1209"]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={StyleSheet.absoluteFill} />
        <View style={{ flex: 1 }}>
          <Text style={styles.bannerTitle}>Livraison rapide{"\n"}à Kinshasa</Text>
          <Text style={styles.bannerSub}>Découvrez les boutiques près de vous</Text>
        </View>
        <MaterialCommunityIcons name="truck-fast-outline" size={44} color="#FFB27A" />
        <Shimmer running={active} width={190} />
      </View>
      <Text style={styles.miniSection}>Catégories populaires</Text>
      <View style={styles.tiles}>
        {(["tshirt-crew-outline", "shoe-sneaker", "cellphone"] as const).map((n) => (
          <View key={n} style={styles.tile}>
            <MaterialCommunityIcons name={n} size={28} color="#E9E9EE" />
          </View>
        ))}
      </View>
    </View>
  );
}

export function DiscoverVisual({ active, scale }: { active: boolean; scale: number }) {
  const floatA = useFloat(7, 2300);
  const floatB = useFloat(9, 2900, 400);
  const phoneFloat = useFloat(5, 3400);
  return (
    <View style={styles.visualFill}>
      <Reveal active={active} delay={250} dy={90} from={0.94} duration={900} style={{ alignItems: "center", marginLeft: -30 * scale }}>
        <Animated.View style={{ transform: [{ translateY: phoneFloat }, { rotate: "-6deg" }] }}>
          <Phone scale={scale} fade>
            <MiniHome active={active} />
          </Phone>
        </Animated.View>
      </Reveal>

      {/* pastilles flottantes */}
      <Reveal active={active} delay={800} dx={30} dy={0} from={0.6} style={{ position: "absolute", right: 22, top: 18 }}>
        <Animated.View style={[styles.floatBadge, { transform: [{ translateY: floatA }] }]}>
          <Ionicons name="heart" size={18} color="#fff" />
        </Animated.View>
      </Reveal>
      <Reveal active={active} delay={1000} dx={30} dy={0} from={0.6} style={{ position: "absolute", right: 14, top: 300 }}>
        <Animated.View style={[styles.floatChip, { transform: [{ translateY: floatB }] }]}>
          <Ionicons name="bag-handle" size={14} color={ORANGE} />
          <Text style={styles.floatChipText}>Boutiques près de vous</Text>
        </Animated.View>
      </Reveal>
    </View>
  );
}

/* ───────────────────────── Écran 2 : boutiques de confiance ───────────────────────── */

function Ring({ running, delay, size }: { running: boolean; delay: number; size: number }) {
  const t = useLoop(3200, running, delay, Easing.out(Easing.quad));
  return (
    <Animated.View
      pointerEvents="none"
      style={{
        position: "absolute",
        width: size,
        height: size,
        borderRadius: size / 2,
        borderWidth: 1.5,
        borderColor: ORANGE,
        opacity: t.interpolate({ inputRange: [0, 0.15, 1], outputRange: [0, 0.55, 0] }),
        transform: [{ scale: t.interpolate({ inputRange: [0, 1], outputRange: [0.55, 1.5] }) }],
      }}
    />
  );
}

function TrustEmblem({ active }: { active: boolean }) {
  const spin = useLoop(16000, active);
  const bob = useFloat(6, 2600);
  return (
    <View style={styles.emblem}>
      <Ring running={active} delay={0} size={96} />
      <Ring running={active} delay={1000} size={96} />
      <Ring running={active} delay={2000} size={96} />
      <Animated.View style={[styles.orbit, { transform: [{ rotate: spin.interpolate({ inputRange: [0, 1], outputRange: ["0deg", "360deg"] }) }] }]}>
        <View style={[styles.orbitDot, { top: -4, left: 66 }]} />
        <View style={[styles.orbitDot, { top: 96, left: -4, opacity: 0.6 }]} />
        <View style={[styles.orbitDot, { top: 124, left: 128, opacity: 0.4, width: 6, height: 6 }]} />
      </Animated.View>
      <Animated.View style={{ transform: [{ translateY: bob }] }}>
        <LinearGradient colors={["#FF8A3D", ORANGE, ORANGE_DEEP]} start={{ x: 0.2, y: 0 }} end={{ x: 0.8, y: 1 }} style={styles.emblemDisc}>
          <Ionicons name="shield-checkmark" size={50} color="#fff" />
        </LinearGradient>
      </Animated.View>
    </View>
  );
}

export function TrustVisual({ active }: { active: boolean }) {
  const items: { icon: keyof typeof Ionicons.glyphMap | "truck"; title: string; sub: string }[] = [
    { icon: "shield-checkmark", title: "Vendeurs vérifiés", sub: "Boutiques fiables" },
    { icon: "lock-closed", title: "Paiement sécurisé", sub: "Vos transactions protégées" },
    { icon: "truck", title: "Livraison fiable", sub: "À Kinshasa et partout en RDC" },
  ];
  return (
    <View style={[styles.visualFill, { flexDirection: "row", alignItems: "center", paddingHorizontal: 22 }]}>
      <Reveal active={active} delay={200} from={0.5} dy={0} duration={900} style={{ width: 112, alignItems: "center", justifyContent: "center" }}>
        <View style={{ transform: [{ scale: 0.74 }] }}>
          <TrustEmblem active={active} />
        </View>
      </Reveal>
      <View style={{ flex: 1, gap: 10, marginLeft: 6 }}>
        {items.map((it, i) => (
          <Reveal key={it.title} active={active} delay={450 + i * 170} dx={60} dy={0}>
            <GlassCard>
              <View style={styles.cardIcon}>
                {it.icon === "truck" ? (
                  <MaterialCommunityIcons name="truck-fast-outline" size={20} color={ORANGE} />
                ) : (
                  <Ionicons name={it.icon} size={19} color={ORANGE} />
                )}
              </View>
              <View style={{ flex: 1 }}>
                <Text style={styles.cardTitle} numberOfLines={1}>{it.title}</Text>
                <Text style={styles.cardSub} numberOfLines={2}>{it.sub}</Text>
              </View>
            </GlassCard>
          </Reveal>
        ))}
      </View>
    </View>
  );
}

/* ───────────────────────── Écran 3 : commande et livraison ───────────────────────── */

function OrderConfirmed({ active }: { active: boolean }) {
  const ripple = useLoop(2400, active, 900, Easing.out(Easing.quad));
  const pop = React.useRef(new Animated.Value(0)).current;
  React.useEffect(() => {
    if (!active) {
      pop.setValue(0);
      return;
    }
    const a = Animated.spring(pop, { toValue: 1, delay: 700, friction: 5, tension: 90, useNativeDriver: true });
    a.start();
    return () => a.stop();
  }, [active, pop]);
  return (
    <View style={[styles.miniWrap, { alignItems: "center", paddingTop: 44 }]}>
      <View style={{ width: 120, height: 120, alignItems: "center", justifyContent: "center" }}>
        <Animated.View
          style={[
            styles.checkRipple,
            {
              opacity: ripple.interpolate({ inputRange: [0, 0.2, 1], outputRange: [0, 0.5, 0] }),
              transform: [{ scale: ripple.interpolate({ inputRange: [0, 1], outputRange: [0.7, 1.6] }) }],
            },
          ]}
        />
        <Animated.View style={{ transform: [{ scale: pop }] }}>
          <LinearGradient colors={["#FF8A3D", ORANGE_DEEP]} style={styles.checkDisc}>
            <Ionicons name="checkmark" size={38} color="#fff" />
          </LinearGradient>
        </Animated.View>
      </View>
      <Image source={LOGO} style={[styles.miniLogo, { marginTop: 4, marginBottom: 14, width: 64 }]} resizeMode="contain" />
      <Text style={styles.confTitle}>Commande confirmée !</Text>
      <Text style={styles.confSub}>Votre commande est en cours{"\n"}de préparation.</Text>
      <View style={styles.confButton}>
        <Text style={styles.confButtonText}>Suivre ma commande</Text>
        <Shimmer running={active} width={170} duration={2200} />
      </View>
    </View>
  );
}

function TrackingCard({ active }: { active: boolean }) {
  const steps = ["Préparée", "En route", "Livrée"];
  const t = useLoop(5200, active, 1200, Easing.inOut(Easing.cubic));
  const H = 78; // hauteur de la ligne de progression
  return (
    <GlassCard style={styles.trackCard}>
      <Text style={styles.trackTitle}>Suivi en temps réel</Text>
      <View style={{ flexDirection: "row", marginTop: 10 }}>
        <View style={{ width: 14, alignItems: "center" }}>
          <View style={[styles.trackLine, { height: H }]}>
            <Animated.View
              style={[
                styles.trackFill,
                { height: H, transform: [{ translateY: t.interpolate({ inputRange: [0, 0.75, 1], outputRange: [-H, 0, 0] }) }] },
              ]}
            />
          </View>
          {steps.map((_, i) => (
            <Animated.View
              key={i}
              style={[
                styles.trackDot,
                { top: i * (H / 2) },
                {
                  backgroundColor: ORANGE,
                  opacity: t.interpolate({ inputRange: [0, i * 0.35 + 0.02, i * 0.35 + 0.1, 1], outputRange: [0.25, 0.25, 1, 1] }),
                },
              ]}
            />
          ))}
        </View>
        <View style={{ marginLeft: 10, height: H + 10, justifyContent: "space-between" }}>
          {steps.map((s) => (
            <Text key={s} style={styles.trackStep}>{s}</Text>
          ))}
        </View>
      </View>
    </GlassCard>
  );
}

export function DeliveryVisual({ active, scale }: { active: boolean; scale: number }) {
  const float = useFloat(7, 2600);
  const phoneFloat = useFloat(4, 3600);
  const feats: { icon: React.ReactNode; label: string }[] = [
    { icon: <MaterialCommunityIcons name="truck-fast-outline" size={22} color={ORANGE} />, label: "Livraison\nrapide" },
    { icon: <Ionicons name="location-outline" size={22} color={ORANGE} />, label: "Partout\nen RDC" },
    { icon: <Ionicons name="heart-outline" size={22} color={ORANGE} />, label: "Une expérience\nunique" },
  ];
  return (
    <View style={styles.visualFill}>
      <Reveal active={active} delay={250} dy={80} from={0.94} duration={900} style={{ alignItems: "center", marginLeft: -70 * scale }}>
        <Animated.View style={{ transform: [{ translateY: phoneFloat }, { rotate: "5deg" }] }}>
          <Phone scale={scale} fade>
            <OrderConfirmed active={active} />
          </Phone>
        </Animated.View>
      </Reveal>

      <Reveal active={active} delay={700} dx={50} dy={0} style={{ position: "absolute", right: 18, top: 16 }}>
        <Animated.View style={{ transform: [{ translateY: float }] }}>
          <TrackingCard active={active} />
        </Animated.View>
      </Reveal>
      <Reveal active={active} delay={1000} dx={40} dy={0} from={0.6} style={{ position: "absolute", right: 36, top: 168 }}>
        <Animated.View style={[styles.floatBadge, { transform: [{ translateY: float }] }]}>
          <Ionicons name="cube" size={20} color="#fff" />
        </Animated.View>
      </Reveal>

      <View style={styles.feats}>
        {feats.map((f, i) => (
          <Reveal key={i} active={active} delay={900 + i * 140} dy={16} style={styles.feat}>
            {f.icon}
            <Text style={styles.featLabel}>{f.label}</Text>
          </Reveal>
        ))}
      </View>
    </View>
  );
}

/* ───────────────────────── Styles ───────────────────────── */

const styles = StyleSheet.create({
  visualFill: { flex: 1, overflow: "hidden" },

  phone: {
    width: PHONE_W,
    height: PHONE_H,
    borderRadius: 38,
    backgroundColor: "#050506",
    borderWidth: 2.5,
    borderColor: "#3B3B42",
    padding: 5,
    shadowColor: ORANGE,
    shadowOpacity: 0.35,
    shadowRadius: 26,
    shadowOffset: { width: 0, height: 10 },
  },
  phoneScreen: { flex: 1, borderRadius: 32, overflow: "hidden", backgroundColor: "#0C0C0E" },
  notch: { position: "absolute", top: 12, alignSelf: "center", width: 66, height: 19, borderRadius: 10, backgroundColor: "#000" },
  glass: { ...StyleSheet.absoluteFillObject, borderRadius: 36 },
  phoneFade: { position: "absolute", left: -4, right: -4, bottom: -4, height: 190, borderBottomLeftRadius: 38, borderBottomRightRadius: 38 },

  miniWrap: { flex: 1, paddingHorizontal: 11, paddingTop: 10 },
  miniStatus: { height: 20, justifyContent: "center", paddingLeft: 6 },
  miniTime: { color: "#fff", fontSize: 9, fontWeight: "800" },
  miniHeader: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", marginTop: 8 },
  miniLogo: { width: 70, height: 22 },
  miniRow: { flexDirection: "row", alignItems: "center", gap: 4, marginTop: 6 },
  miniLoc: { color: "#E5E5EA", fontSize: 9, fontWeight: "700" },
  miniSearch: { flexDirection: "row", alignItems: "center", gap: 6, height: 26, borderRadius: 13, backgroundColor: "#1B1B1F", paddingHorizontal: 9, marginTop: 8 },
  miniSearchText: { color: "#8E8E96", fontSize: 8, flex: 1 },
  miniCats: { flexDirection: "row", justifyContent: "space-between", marginTop: 12 },
  miniCat: { alignItems: "center", width: 44 },
  miniCatIcon: { width: 34, height: 34, borderRadius: 17, backgroundColor: "#1B1B1F", borderWidth: 1, borderColor: "rgba(255,107,26,0.35)", alignItems: "center", justifyContent: "center" },
  miniCatLabel: { color: "#C9C9D0", fontSize: 7.5, marginTop: 4, fontWeight: "600" },
  banner: { flexDirection: "row", alignItems: "center", height: 74, borderRadius: 13, marginTop: 12, paddingHorizontal: 11, overflow: "hidden" },
  bannerTitle: { color: "#fff", fontSize: 12, fontWeight: "800", lineHeight: 14 },
  bannerSub: { color: "#D9B79C", fontSize: 7.5, marginTop: 3 },
  miniSection: { color: "#fff", fontSize: 10, fontWeight: "800", marginTop: 12 },
  tiles: { flexDirection: "row", gap: 7, marginTop: 7 },
  tile: { flex: 1, height: 74, borderRadius: 11, backgroundColor: "#18181C", alignItems: "center", justifyContent: "center" },

  floatBadge: {
    width: 44,
    height: 44,
    borderRadius: 22,
    backgroundColor: ORANGE,
    alignItems: "center",
    justifyContent: "center",
    shadowColor: ORANGE,
    shadowOpacity: 0.6,
    shadowRadius: 14,
    shadowOffset: { width: 0, height: 4 },
    elevation: 8,
  },
  floatChip: {
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 18,
    backgroundColor: "rgba(28,28,32,0.92)",
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.1)",
  },
  floatChipText: { color: "#fff", fontSize: 12, fontWeight: "700" },

  glassCard: {
    flexDirection: "row",
    alignItems: "center",
    gap: 11,
    paddingVertical: 11,
    paddingHorizontal: 12,
    borderRadius: 16,
    backgroundColor: "rgba(32,32,36,0.88)",
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.09)",
  },
  cardIcon: { width: 36, height: 36, borderRadius: 11, backgroundColor: "rgba(255,107,26,0.14)", alignItems: "center", justifyContent: "center" },
  cardTitle: { color: "#fff", fontSize: 14, fontWeight: "800" },
  cardSub: { color: "#A8A8B0", fontSize: 11, marginTop: 1 },

  emblem: { width: 150, height: 150, alignItems: "center", justifyContent: "center" },
  emblemDisc: {
    width: 96,
    height: 96,
    borderRadius: 48,
    alignItems: "center",
    justifyContent: "center",
    shadowColor: ORANGE,
    shadowOpacity: 0.7,
    shadowRadius: 22,
    shadowOffset: { width: 0, height: 6 },
    elevation: 12,
  },
  orbit: { position: "absolute", width: 134, height: 134, borderRadius: 67, borderWidth: 1, borderColor: "rgba(255,255,255,0.12)", borderStyle: "dashed" },
  orbitDot: { position: "absolute", width: 8, height: 8, borderRadius: 4, backgroundColor: ORANGE },

  checkRipple: { position: "absolute", width: 78, height: 78, borderRadius: 39, borderWidth: 2, borderColor: ORANGE },
  checkDisc: { width: 74, height: 74, borderRadius: 37, alignItems: "center", justifyContent: "center" },
  confTitle: { color: "#fff", fontSize: 14, fontWeight: "800" },
  confSub: { color: "#A8A8B0", fontSize: 9, textAlign: "center", marginTop: 5, lineHeight: 12 },
  confButton: { marginTop: 16, alignSelf: "stretch", height: 30, borderRadius: 15, backgroundColor: ORANGE, alignItems: "center", justifyContent: "center", overflow: "hidden" },
  confButtonText: { color: "#fff", fontSize: 10, fontWeight: "800" },

  trackCard: { flexDirection: "column", alignItems: "flex-start", gap: 0, width: 142, paddingVertical: 12 },
  trackTitle: { color: "#fff", fontSize: 11, fontWeight: "800" },
  trackLine: { position: "absolute", top: 6, width: 3, borderRadius: 2, backgroundColor: "rgba(255,255,255,0.14)", overflow: "hidden" },
  trackFill: { width: 3, backgroundColor: ORANGE },
  trackDot: { position: "absolute", width: 12, height: 12, borderRadius: 6, marginTop: 0, borderWidth: 2, borderColor: "#1B1B1F" },
  trackStep: { color: "#D6D6DC", fontSize: 11, fontWeight: "700" },

  feats: { position: "absolute", left: 0, right: 0, bottom: 14, flexDirection: "row", justifyContent: "space-around", paddingHorizontal: 18 },
  feat: { alignItems: "center", flex: 1, gap: 6 },
  featLabel: { color: "#D6D6DC", fontSize: 11.5, fontWeight: "600", textAlign: "center", lineHeight: 15 },
});
