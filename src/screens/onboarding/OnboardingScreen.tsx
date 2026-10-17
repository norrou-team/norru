import { Ionicons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";
import React, { useCallback, useEffect, useRef, useState } from "react";
import { Animated, Easing, FlatList, Image, Pressable, StatusBar, StyleSheet, Text, useWindowDimensions, View } from "react-native";
import Svg, { Defs, RadialGradient, Rect, Stop } from "react-native-svg";
import { useSafeAreaInsets } from "react-native-safe-area-context";

import { Reveal, useFloat, useLoop } from "./anim";
import { BG, DeliveryVisual, DiscoverVisual, ORANGE, ORANGE_DEEP, TrustVisual } from "./visuals";

const LOGO = require("../../../assets/footer_logo.png");

type Line = { text: string; accent?: boolean };
type PageDef = { key: string; title: Line[]; body: string; reserveBottom: number };

const PAGES: PageDef[] = [
  {
    key: "discover",
    title: [{ text: "Tout ce que vous" }, { text: "cherchez, au même", accent: true }, { text: "endroit", accent: true }],
    body: "Mode, high-tech, beauté, maison, alimentation et bien plus encore. Découvrez des milliers de produits et de boutiques à Kinshasa et partout en RDC.",
    reserveBottom: 0,
  },
  {
    key: "trust",
    title: [{ text: "Des boutiques" }, { text: "de confiance", accent: true }],
    body: "Des vendeurs vérifiés, des produits authentiques et un service sécurisé. Achetez en toute sérénité.",
    reserveBottom: 110,
  },
  {
    key: "delivery",
    title: [{ text: "Votre shopping" }, { text: "plus simple,", accent: true }, { text: "plus proche", accent: true }],
    body: "Commandez en quelques clics, suivez votre colis en temps réel et recevez vos produits où vous voulez.",
    reserveBottom: 110,
  },
];

/* ───────────── Fond : lueurs orange en parallaxe + particules ───────────── */

function Glow({ size, opacity = 0.5 }: { size: number; opacity?: number }) {
  return (
    <Svg width={size} height={size}>
      <Defs>
        <RadialGradient id="g" cx="50%" cy="50%" r="50%">
          <Stop offset="0" stopColor={ORANGE} stopOpacity={opacity} />
          <Stop offset="0.55" stopColor={ORANGE_DEEP} stopOpacity={opacity * 0.28} />
          <Stop offset="1" stopColor={ORANGE_DEEP} stopOpacity={0} />
        </RadialGradient>
      </Defs>
      <Rect width={size} height={size} fill="url(#g)" />
    </Svg>
  );
}

function Particle({ x, y, size, duration, delay }: { x: number; y: number; size: number; duration: number; delay: number }) {
  const t = useLoop(duration, true, delay, Easing.inOut(Easing.quad));
  return (
    <Animated.View
      pointerEvents="none"
      style={{
        position: "absolute",
        left: x,
        top: y,
        width: size,
        height: size,
        borderRadius: size / 2,
        backgroundColor: ORANGE,
        opacity: t.interpolate({ inputRange: [0, 0.3, 0.7, 1], outputRange: [0, 0.55, 0.35, 0] }),
        transform: [{ translateY: t.interpolate({ inputRange: [0, 1], outputRange: [0, -90] }) }],
      }}
    />
  );
}

function Background({ scrollX, W, H }: { scrollX: Animated.Value; W: number; H: number }) {
  const span = (PAGES.length - 1) * W;
  const layerX = scrollX.interpolate({ inputRange: [0, span], outputRange: [0, -span * 0.55], extrapolate: "clamp" });
  const glowSize = W * 1.45;
  return (
    <View pointerEvents="none" style={StyleSheet.absoluteFill}>
      <LinearGradient colors={["#101012", BG, "#080809"]} style={StyleSheet.absoluteFill} />
      <Animated.View style={{ position: "absolute", width: W * PAGES.length, height: H, transform: [{ translateX: layerX }] }}>
        <View style={{ position: "absolute", left: -W * 0.35, top: H * 0.5 }}>
          <Glow size={glowSize} opacity={0.5} />
        </View>
        <View style={{ position: "absolute", left: W * 0.95, top: H * 0.38 }}>
          <Glow size={glowSize} opacity={0.38} />
        </View>
        <View style={{ position: "absolute", left: W * 1.7, top: H * 0.46 }}>
          <Glow size={glowSize} opacity={0.46} />
        </View>
      </Animated.View>
      {[
        { x: 0.12, y: 0.62, s: 4, d: 5200, t: 0 },
        { x: 0.82, y: 0.7, s: 3, d: 6400, t: 900 },
        { x: 0.5, y: 0.78, s: 5, d: 7000, t: 1800 },
        { x: 0.28, y: 0.86, s: 3, d: 5600, t: 2600 },
        { x: 0.92, y: 0.5, s: 3, d: 6000, t: 3300 },
        { x: 0.66, y: 0.9, s: 4, d: 6800, t: 400 },
      ].map((p, i) => (
        <Particle key={i} x={p.x * W} y={p.y * H} size={p.s} duration={p.d} delay={p.t} />
      ))}
    </View>
  );
}

/* ───────────── Page ───────────── */

function Page({
  def,
  index,
  active,
  scrollX,
  W,
  H,
  topInset,
  phoneScale,
}: {
  def: PageDef;
  index: number;
  active: boolean;
  scrollX: Animated.Value;
  W: number;
  H: number;
  topInset: number;
  phoneScale: number;
}) {
  const range = [(index - 1) * W, index * W, (index + 1) * W];
  const textX = scrollX.interpolate({ inputRange: range, outputRange: [W * 0.28, 0, -W * 0.28], extrapolate: "clamp" });
  const textOpacity = scrollX.interpolate({ inputRange: [(index - 0.7) * W, index * W, (index + 0.7) * W], outputRange: [0, 1, 0], extrapolate: "clamp" });
  const artX = scrollX.interpolate({ inputRange: range, outputRange: [W * 0.55, 0, -W * 0.55], extrapolate: "clamp" });
  const artScale = scrollX.interpolate({ inputRange: range, outputRange: [0.88, 1, 0.88], extrapolate: "clamp" });
  const artOpacity = scrollX.interpolate({ inputRange: [(index - 0.8) * W, index * W, (index + 0.8) * W], outputRange: [0, 1, 0], extrapolate: "clamp" });

  const titleSize = Math.max(26, Math.min(36, Math.round(W * 0.079)));

  return (
    <View style={{ width: W, height: H, overflow: "hidden" }}>
      <Animated.View style={{ paddingHorizontal: 28, marginTop: topInset + 98, opacity: textOpacity, transform: [{ translateX: textX }] }}>
        {def.title.map((l, i) => (
          <Reveal key={i} active={active} delay={120 + i * 120} dy={22}>
            <Text style={[styles.title, { fontSize: titleSize, lineHeight: Math.round(titleSize * 1.18) }, l.accent ? styles.titleAccent : null]}>
              {l.text}
            </Text>
          </Reveal>
        ))}
        <Reveal active={active} delay={120 + def.title.length * 120 + 80} dy={16}>
          <Text style={styles.body}>{def.body}</Text>
        </Reveal>
      </Animated.View>

      <Animated.View
        style={{
          flex: 1,
          marginBottom: def.reserveBottom,
          marginTop: 8,
          opacity: artOpacity,
          transform: [{ translateX: artX }, { scale: artScale }],
        }}
      >
        {index === 0 ? <DiscoverVisual active={active} scale={phoneScale} /> : null}
        {index === 1 ? <TrustVisual active={active} /> : null}
        {index === 2 ? <DeliveryVisual active={active} scale={phoneScale} /> : null}
      </Animated.View>
    </View>
  );
}

/* ───────────── Écran principal ───────────── */

export default function OnboardingScreen({ onDone }: { onDone: () => void }) {
  const { width: W, height: H } = useWindowDimensions();
  const insets = useSafeAreaInsets();
  const scrollX = useRef(new Animated.Value(0)).current;
  const listRef = useRef<FlatList<PageDef>>(null);
  const [index, setIndex] = useState(0);
  const indexRef = useRef(0);
  const leave = useRef(new Animated.Value(1)).current;
  const finishing = useRef(false);

  const last = PAGES.length - 1;
  const phoneScale = Math.max(0.72, Math.min(1.05, Math.min(W / 390, H / 820)));

  const finish = useCallback(() => {
    if (finishing.current) return;
    finishing.current = true;
    Animated.timing(leave, { toValue: 0, duration: 380, easing: Easing.out(Easing.quad), useNativeDriver: true }).start(() => onDone());
  }, [leave, onDone]);

  const goNext = useCallback(() => {
    if (indexRef.current >= last) {
      finish();
      return;
    }
    listRef.current?.scrollToOffset({ offset: (indexRef.current + 1) * W, animated: true });
  }, [W, finish, last]);

  const onScroll = Animated.event([{ nativeEvent: { contentOffset: { x: scrollX } } }], {
    useNativeDriver: true,
    listener: (e: any) => {
      const i = Math.max(0, Math.min(last, Math.round(e.nativeEvent.contentOffset.x / W)));
      if (i !== indexRef.current) {
        indexRef.current = i;
        setIndex(i);
      }
    },
  });

  // Entrée : logo + contrôles
  const intro = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    Animated.timing(intro, { toValue: 1, duration: 900, delay: 120, easing: Easing.out(Easing.cubic), useNativeDriver: true }).start();
  }, [intro]);

  const pulse = useLoop(2000, true, 0, Easing.out(Easing.quad));
  const arrowNudge = useFloat(3, 700);

  const lastP = scrollX.interpolate({ inputRange: [(last - 1) * W, last * W], outputRange: [0, 1], extrapolate: "clamp" });

  return (
    <Animated.View style={[styles.root, { opacity: leave }]}>
      <StatusBar barStyle="light-content" backgroundColor={BG} />
      <Background scrollX={scrollX} W={W} H={H} />

      <Animated.FlatList
        ref={listRef as any}
        data={PAGES}
        keyExtractor={(p: PageDef) => p.key}
        horizontal
        pagingEnabled
        bounces={false}
        showsHorizontalScrollIndicator={false}
        scrollEventThrottle={16}
        onScroll={onScroll}
        getItemLayout={(_: unknown, i: number) => ({ length: W, offset: W * i, index: i })}
        renderItem={({ item, index: i }: { item: PageDef; index: number }) => (
          <Page def={item} index={i} active={i === index} scrollX={scrollX} W={W} H={H} topInset={insets.top} phoneScale={phoneScale} />
        )}
      />

      {/* Logo fixe */}
      <Animated.View
        pointerEvents="none"
        style={[
          styles.logoWrap,
          { top: insets.top + 16, opacity: intro, transform: [{ translateY: intro.interpolate({ inputRange: [0, 1], outputRange: [-14, 0] }) }, { scale: intro.interpolate({ inputRange: [0, 1], outputRange: [0.9, 1] }) }] },
        ]}
      >
        <Image source={LOGO} style={styles.logo} resizeMode="contain" />
      </Animated.View>

      {/* Passer */}
      <Animated.View style={[styles.skipWrap, { top: insets.top + 22, opacity: Animated.multiply(intro, Animated.subtract(1, lastP)) }]} pointerEvents={index === last ? "none" : "auto"}>
        <Pressable onPress={finish} hitSlop={14} accessibilityRole="button" accessibilityLabel="Passer l'introduction">
          <Text style={styles.skip}>Passer</Text>
        </Pressable>
      </Animated.View>

      {/* Contrôles */}
      <Animated.View style={[styles.controls, { bottom: Math.max(insets.bottom, 12) + 22, opacity: intro }]}>
        <View style={styles.dots}>
          {PAGES.map((p, i) => {
            const r = [(i - 1) * W, i * W, (i + 1) * W];
            return (
              <Animated.View
                key={p.key}
                style={[
                  styles.dot,
                  {
                    opacity: scrollX.interpolate({ inputRange: r, outputRange: [0.35, 1, 0.35], extrapolate: "clamp" }),
                    transform: [{ scaleX: scrollX.interpolate({ inputRange: r, outputRange: [1, 3.2, 1], extrapolate: "clamp" }) }],
                    backgroundColor: ORANGE,
                  },
                ]}
              />
            );
          })}
        </View>

        <View style={styles.ctaZone}>
          {/* « Commencer » apparaît sur la dernière page */}
          <Animated.View
            pointerEvents={index === last ? "auto" : "none"}
            style={[
              StyleSheet.absoluteFillObject,
              { alignItems: "flex-end", justifyContent: "center", opacity: lastP, transform: [{ translateX: lastP.interpolate({ inputRange: [0, 1], outputRange: [28, 0] }) }] },
            ]}
          >
            <Pressable onPress={finish} accessibilityRole="button" accessibilityLabel="Commencer">
              <LinearGradient colors={["#FF8A3D", ORANGE, ORANGE_DEEP]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.startBtn}>
                <Text style={styles.startText}>Commencer</Text>
                <Ionicons name="arrow-forward" size={18} color="#fff" />
              </LinearGradient>
            </Pressable>
          </Animated.View>

          {/* Flèche ronde (pages 1 et 2) */}
          <Animated.View
            pointerEvents={index === last ? "none" : "auto"}
            style={[
              StyleSheet.absoluteFillObject,
              { alignItems: "flex-end", justifyContent: "center", opacity: Animated.subtract(1, lastP), transform: [{ scale: Animated.subtract(1, Animated.multiply(lastP, 0.4)) }] },
            ]}
          >
            <View style={styles.arrowBox}>
              <Animated.View
                pointerEvents="none"
                style={[
                  styles.pulse,
                  {
                    opacity: pulse.interpolate({ inputRange: [0, 0.2, 1], outputRange: [0, 0.45, 0] }),
                    transform: [{ scale: pulse.interpolate({ inputRange: [0, 1], outputRange: [1, 1.7] }) }],
                  },
                ]}
              />
              <Pressable onPress={goNext} accessibilityRole="button" accessibilityLabel="Suivant">
                <LinearGradient colors={["#FF8A3D", ORANGE, ORANGE_DEEP]} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.arrowBtn}>
                  <Animated.View style={{ transform: [{ translateX: arrowNudge }] }}>
                    <Ionicons name="arrow-forward" size={26} color="#fff" />
                  </Animated.View>
                </LinearGradient>
              </Pressable>
            </View>
          </Animated.View>
        </View>
      </Animated.View>
    </Animated.View>
  );
}

const styles = StyleSheet.create({
  root: { ...StyleSheet.absoluteFillObject, backgroundColor: BG },
  logoWrap: { position: "absolute", left: 0, right: 0, alignItems: "center" },
  logo: { width: 176, height: 52 },
  skipWrap: { position: "absolute", right: 22, alignItems: "flex-end" },
  skip: { color: "rgba(255,255,255,0.65)", fontSize: 14, fontWeight: "700" },

  title: { color: "#FFFFFF", fontWeight: "800", letterSpacing: -0.6 },
  titleAccent: { color: ORANGE },
  body: { color: "rgba(255,255,255,0.82)", fontSize: 15.5, lineHeight: 22, marginTop: 16, maxWidth: 420 },

  controls: { position: "absolute", left: 28, right: 28, flexDirection: "row", alignItems: "center", justifyContent: "space-between" },
  dots: { flexDirection: "row", alignItems: "center", gap: 10, paddingLeft: 8 },
  dot: { width: 8, height: 8, borderRadius: 4 },
  ctaZone: { width: 170, height: 64 },
  arrowBox: { width: 64, height: 64, alignItems: "center", justifyContent: "center" },
  pulse: { position: "absolute", width: 64, height: 64, borderRadius: 32, backgroundColor: ORANGE },
  arrowBtn: {
    width: 64,
    height: 64,
    borderRadius: 32,
    alignItems: "center",
    justifyContent: "center",
    shadowColor: ORANGE,
    shadowOpacity: 0.55,
    shadowRadius: 16,
    shadowOffset: { width: 0, height: 6 },
    elevation: 10,
  },
  startBtn: {
    height: 58,
    paddingHorizontal: 24,
    borderRadius: 29,
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    shadowColor: ORANGE,
    shadowOpacity: 0.55,
    shadowRadius: 16,
    shadowOffset: { width: 0, height: 6 },
    elevation: 10,
  },
  startText: { color: "#fff", fontSize: 16, fontWeight: "800" },
});
